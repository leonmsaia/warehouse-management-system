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

class GlobalFefoTest extends TestCase
{
    use RefreshDatabase;
    public function test_global_fefo_and_expired_stock_cannot_be_reserved_or_dispatched(): void
    {
        $t=['created_at'=>now(),'updated_at'=>now()];
        $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Supplier']+$t);
        $customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Customer']+$t);
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);
        $a=DB::table('locations')->insertGetId(['code'=>'A','warehouse_id'=>$warehouse]+$t);
        $b=DB::table('locations')->insertGetId(['code'=>'B','warehouse_id'=>$warehouse]+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Product']+$t);
        $service=app(ReceiptService::class); $lots=[];
        foreach ([[$a,40],[$a,10],[$b,20],[$b,-1]] as $idx=>[$location,$days]) {
            $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO'.$idx,'supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);
            DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>'1.00']+$t);
            $receipt=$service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po)); $id=$receipt->items->first()->id;
            $service->receive($receipt,[$id=>'1.00'],[$id=>now()->addDays($days)->toDateString()]);
            $lots[$days]=DB::table('lots')->where('receipt_id',$receipt->id)->value('id');
        }
        $order=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT']+$t);
        DB::table('sales_order_items')->insert(['order_id'=>$order,'product_id'=>$product,'quantity'=>'2.00']+$t);
        $orders=app(SalesOrderService::class); $confirmed=$orders->confirm(SalesOrder::findOrFail($order));
        foreach ([10,20] as $days) $this->assertDatabaseHas('lot_balances',['lot_id'=>$lots[$days],'reserved'=>'1.00']);
        foreach ([40,-1] as $days) $this->assertDatabaseHas('lot_balances',['lot_id'=>$lots[$days],'reserved'=>'0.00']);
        $this->preparePicking($order);
        DB::table('lots')->where('id',$lots[10])->update(['expiry_date'=>now()->subDay()->toDateString()]);
        try { $orders->complete($confirmed); $this->fail('Expired reserved lot was shipped'); } catch (\RuntimeException $e) { $this->assertStringContainsString('vencido',$e->getMessage()); }
        $this->assertDatabaseCount('shipments',0);
        $this->assertDatabaseHas('sales_orders',['id'=>$order,'status'=>'CONFIRMED']);
        $orders->cancel($confirmed);
        $tooMany=DB::table('sales_orders')->insertGetId(['order_number'=>'SO2','customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT']+$t);
        DB::table('sales_order_items')->insert(['order_id'=>$tooMany,'product_id'=>$product,'quantity'=>'3.00']+$t);
        try { $orders->confirm(SalesOrder::findOrFail($tooMany)); $this->fail('Expired stock counted as available'); } catch (\RuntimeException $e) { $this->assertStringContainsString('insuficiente',$e->getMessage()); }
        $this->assertDatabaseHas('sales_orders',['id'=>$tooMany,'status'=>'DRAFT']);
    }
    public function test_scanned_receiving_and_dispatch_reject_wrong_product(): void
    {
        $this->seed(RolePermissionSeeder::class);$user=User::factory()->create();$user->assignRole('admin');$this->actingAs($user);
        $t=['created_at'=>now(),'updated_at'=>now()];
        $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Supplier']+$t);$customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Customer']+$t);
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P','barcode'=>'123456','name'=>'Product']+$t);
        $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO','supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);
        DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>'1.00']+$t);
        $receipt=app(ReceiptService::class)->createFromPurchaseOrder(PurchaseOrder::findOrFail($po)); $item=$receipt->items->first();
        $payload=['quantities'=>[$item->id=>'1.00'],'scan_mode'=>'1','scan_codes'=>[$item->id=>'wrong']];
        $this->post(route('purchases.receipts.receive',$receipt),$payload)->assertSessionHasErrors('scan_codes');
        $this->assertDatabaseHas('receipts',['id'=>$receipt->id,'status'=>'DRAFT']);
        $payload['scan_codes'][$item->id]='123456'; $this->post(route('purchases.receipts.receive',$receipt),$payload)->assertSessionHas('success');
        $so=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT']+$t);
        $soItem=DB::table('sales_order_items')->insertGetId(['order_id'=>$so,'product_id'=>$product,'quantity'=>'1.00']+$t);
        app(SalesOrderService::class)->confirm(SalesOrder::findOrFail($so));
        $this->post(route('sales.orders.complete',$so),['scan_mode'=>'1','scan_codes'=>[$soItem=>'wrong']])->assertSessionHasErrors('scan_codes');
        $this->assertDatabaseHas('sales_orders',['id'=>$so,'status'=>'CONFIRMED']);
        $this->preparePicking($so);
        $this->post(route('sales.orders.complete',$so),['scan_mode'=>'1','scan_codes'=>[$soItem=>'123456']])->assertSessionHas('success');
        $this->assertDatabaseHas('sales_orders',['id'=>$so,'status'=>'SHIPPED']);
    }
}
