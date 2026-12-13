<?php
namespace Tests\Recovery;

use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Services\ReceiptService;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarehouseFeaturesTest extends TestCase
{
    use RefreshDatabase;
    private function fixture(): array
    {
        $this->seed(RolePermissionSeeder::class); $user=User::factory()->create(); $user->assignRole('admin'); $this->actingAs($user);
        $t=['created_at'=>now(),'updated_at'=>now()];
        $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor']+$t);
        $customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);
        $location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P','barcode'=>'123456','name'=>'Producto']+$t);
        $service=app(ReceiptService::class);
        foreach (['2031-01-01','2029-01-01'] as $idx=>$date) {
            $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO'.$idx,'supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);
            DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>'1.00']+$t);
            $receipt=$service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po)); $id=$receipt->items->first()->id;
            $service->receive($receipt,[$id=>'1.00'],[$id=>$date]);
        }
        return compact('user','warehouse','location','product','customer');
    }
    public function test_fefo_reserves_first_expiring_lot(): void
    {
        $x=$this->fixture();$t=['created_at'=>now(),'updated_at'=>now()];
        $id=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$x['customer'],'warehouse_id'=>$x['warehouse'],'status'=>'DRAFT']+$t);
        DB::table('sales_order_items')->insert(['order_id'=>$id,'product_id'=>$x['product'],'quantity'=>'1.00']+$t);
        app(SalesOrderService::class)->confirm(SalesOrder::findOrFail($id));
        $lot=DB::table('lots')->where('expiry_date','2029-01-01')->first();
        $this->assertDatabaseHas('lot_balances',['lot_id'=>$lot->id,'reserved'=>'1.00']);
    }
    public function test_count_rejects_stale_and_below_reserved_and_audits_even_zero_difference(): void
    {
        $x=$this->fixture(); $stock=DB::table('stocks')->where('product_id',$x['product'])->first();
        $base=['expected_movement'=>DB::table('stock_movements')->max('id'), 'expected'=>'2.00','expected_reserved'=>'0.00','counted'=>'2.00','reason'=>'Conteo mensual'];
        $this->post(route('stock.count',$stock->id),$base)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_counts',['stock_id'=>$stock->id,'counted_quantity'=>'2.00']);
        $changed=$base; $changed['expected']='1.00'; $this->post(route('stock.count',$stock->id),$changed)->assertSessionHasErrors('counted');
        $this->assertDatabaseCount('stock_counts',1);
        $changed=$base; $changed['counted']='1.25'; $this->post(route('stock.count',$stock->id),$changed)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stocks',['id'=>$stock->id,'qty_on_hand'=>'1.25']);
        $this->assertDatabaseHas('stock_movements',['type'=>'ADJUSTMENT_OUT','quantity'=>'0.75']);
        DB::table('stocks')->where('id',$stock->id)->update(['qty_reserved'=>'1.00']);
        $changed=['expected_movement'=>DB::table('stock_movements')->max('id'), 'expected'=>'1.25','expected_reserved'=>'1.00','counted'=>'0.50','reason'=>'Conteo'];
        $this->post(route('stock.count',$stock->id),$changed)->assertSessionHasErrors('counted');
    }
    public function test_exact_barcode_and_expiry_alert(): void
    {
        $x=$this->fixture();
        $this->post(route('stock.scan'),['barcode'=>'123456'])->assertRedirect(route('stock.index',['product_id'=>$x['product']]));
        $this->post(route('stock.scan'),['barcode'=>'123'])->assertSessionHas('error');
        DB::table('lots')->where('expiry_date','2029-01-01')->update(['expiry_date'=>now()->addDays(2)->toDateString()]);
        $this->get(route('stock.index'))->assertOk()->assertSee('próximos a vencer')->assertSee('Producto');
    }
}
