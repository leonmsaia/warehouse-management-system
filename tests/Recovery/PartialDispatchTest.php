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

class PartialDispatchTest extends TestCase
{
    use RefreshDatabase;
    public function test_partial_dispatch_preserves_reservation_and_completes_later(): void
    {
        $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->assignRole('admin');$this->actingAs($u);
        $t=['created_at'=>now(),'updated_at'=>now()];$supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor']+$t);$customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);$warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);$location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);$product=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Producto','barcode'=>'123']+$t);
        $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO','supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>'2.50']+$t);
        $receipts=app(ReceiptService::class);$r=$receipts->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));$receipts->receive($r);
        $order=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT','requested_ship_date'=>now()->toDateString()]+$t);$line=DB::table('sales_order_items')->insertGetId(['order_id'=>$order,'product_id'=>$product,'quantity'=>'2.50']+$t);app(SalesOrderService::class)->confirm(SalesOrder::findOrFail($order));
        $this->preparePicking($order);
        $this->get(route('sales.orders.show',$order))->assertOk()->assertSee('Cantidad a despachar');
        $this->post(route('sales.orders.complete',$order),['expected_shipped'=>[$line=>'0.00'],'quantities'=>[$line=>'0.75'],'scan_mode'=>1,'scan_codes'=>[$line=>'123']])->assertSessionHas('success');
        $this->post(route('sales.orders.complete',$order),['expected_shipped'=>[$line=>'0.00'],'quantities'=>[$line=>'0.75']])->assertSessionHas('error');
        $this->assertDatabaseHas('sales_orders',['id'=>$order,'status'=>'PARTIALLY_SHIPPED']);$this->assertDatabaseHas('sales_order_items',['id'=>$line,'quantity_reserved'=>'1.75','quantity_shipped'=>'0.75']);$this->assertDatabaseHas('stocks',['product_id'=>$product,'qty_on_hand'=>'1.75','qty_reserved'=>'1.75']);
        $this->post(route('sales.orders.complete',$order),['expected_shipped'=>[$line=>'0.75'],'quantities'=>[$line=>'2.00']])->assertSessionHas('error');$this->assertDatabaseCount('shipments',1);
        $this->post(route('sales.orders.complete',$order),['expected_shipped'=>[$line=>'0.75'],'quantities'=>[$line=>'1.75']])->assertSessionHas('success');
        $this->assertDatabaseHas('sales_orders',['id'=>$order,'status'=>'SHIPPED']);$this->assertDatabaseHas('stocks',['product_id'=>$product,'qty_on_hand'=>'0.00','qty_reserved'=>'0.00']);$this->assertDatabaseCount('shipments',2);
    }
    public function test_availability_excludes_expired_and_reserved_lot_stock(): void
    {
        $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->assignRole('admin');$this->actingAs($u);$t=['created_at'=>now(),'updated_at'=>now()];
        $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor']+$t);$warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);$location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);$product=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Producto']+$t);$r=app(ReceiptService::class);
        foreach ([[-1,'3.00'],[30,'5.00']] as $i=>[$days,$qty]) {$po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO'.$i,'supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>$qty]+$t);$receipt=$r->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));$id=$receipt->items->first()->id;$r->receive($receipt,[$id=>$qty],[$id=>now()->addDays($days)->toDateString()]);}
        $response=$this->get(route('stock.index'));$response->assertOk()->assertSee('Vencido (incluye reservado)')->assertSee('Habilitado para reservar');$stock=$response->viewData('stocks')->first();$this->assertEquals(3,$stock->expired_quantity);$this->assertEquals(5,$stock->eligible_quantity);
        $this->get(route('stock.show',$stock->id))->assertOk()->assertSee('3.00')->assertSee('5.00');
    }
}
