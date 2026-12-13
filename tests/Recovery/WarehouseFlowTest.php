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

class WarehouseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_receive_reserve_and_ship_fractional_stock(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(); $user->assignRole('admin'); $this->actingAs($user);
        $t = ['created_at' => now(), 'updated_at' => now()];
        $customer = DB::table('customers')->insertGetId(['code' => 'C1', 'name' => 'Cliente'] + $t);
        $supplier = DB::table('suppliers')->insertGetId(['code' => 'S1', 'name' => 'Proveedor'] + $t);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W1', 'name' => 'Depósito'] + $t);
        $location = DB::table('locations')->insertGetId(['code' => 'L1', 'warehouse_id' => $warehouse] + $t);
        $product = DB::table('products')->insertGetId(['sku' => 'P1', 'name' => 'Producto'] + $t);
        $po = DB::table('purchase_orders')->insertGetId(['po_number' => 'PO1', 'supplier_id' => $supplier, 'warehouse_id' => $warehouse, 'status' => 'CONFIRMED'] + $t);
        DB::table('purchase_order_items')->insert(['purchase_order_id' => $po, 'product_id' => $product, 'location_id' => $location, 'quantity' => '2.50'] + $t);
        $receiptService = app(ReceiptService::class);
        $receipt = $receiptService->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));
        $receiptService->receive($receipt);
        $this->assertDatabaseHas('stocks', ['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => '2.50', 'qty_reserved' => '0.00']);
        $so = DB::table('sales_orders')->insertGetId(['order_number' => 'SO1', 'customer_id' => $customer, 'warehouse_id' => $warehouse, 'status' => 'DRAFT'] + $t);
        DB::table('sales_order_items')->insert(['order_id' => $so, 'product_id' => $product, 'quantity' => '2.50'] + $t);
        $service = app(SalesOrderService::class);
        $order = $service->confirm(SalesOrder::findOrFail($so));
        $this->assertDatabaseHas('stocks', ['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => '2.50', 'qty_reserved' => '2.50']);
        $this->preparePicking($order->id);
        $order = $service->complete($order);
        $this->assertSame('SHIPPED', $order->status);
        $this->assertDatabaseHas('stocks', ['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => '0.00', 'qty_reserved' => '0.00']);
        foreach (['RECEIPT', 'RESERVATION', 'SHIPMENT'] as $type) $this->assertDatabaseHas('stock_movements', ['type' => $type, 'product_id' => $product, 'quantity' => '2.50']);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('invoices')); 

        // Two orders must not consume each other's reservations.
        $po2 = DB::table('purchase_orders')->insertGetId(['po_number' => 'PO2', 'supplier_id' => $supplier, 'warehouse_id' => $warehouse, 'status' => 'CONFIRMED'] + $t);
        DB::table('purchase_order_items')->insert(['purchase_order_id' => $po2, 'product_id' => $product, 'location_id' => $location, 'quantity' => '2.50'] + $t);
        $receiptService->receive($receiptService->createFromPurchaseOrder(PurchaseOrder::findOrFail($po2)));
        $orders = [];
        foreach (['SO2' => '1.50', 'SO3' => '1.00'] as $number => $quantity) {
            $id = DB::table('sales_orders')->insertGetId(['order_number' => $number, 'customer_id' => $customer, 'warehouse_id' => $warehouse, 'status' => 'DRAFT'] + $t);
            DB::table('sales_order_items')->insert(['order_id' => $id, 'product_id' => $product, 'quantity' => $quantity] + $t);
            $orders[] = $service->confirm(SalesOrder::findOrFail($id));
        }
        $this->preparePicking($orders[0]->id);
        $service->complete($orders[0]);
        $this->assertDatabaseHas('stocks', ['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => '1.00', 'qty_reserved' => '1.00']);
        $this->preparePicking($orders[1]->id);
        $service->complete($orders[1]);
        $this->assertDatabaseHas('stocks', ['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => '0.00', 'qty_reserved' => '0.00']);
    }
    public function test_multiple_receipts_at_same_location_keep_separate_lots(): void
    {
        $t = ['created_at' => now(), 'updated_at' => now()];
        $supplier = DB::table('suppliers')->insertGetId(['code' => 'S1', 'name' => 'Proveedor'] + $t);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W1', 'name' => 'Depósito'] + $t);
        $location = DB::table('locations')->insertGetId(['code' => 'L1', 'warehouse_id' => $warehouse] + $t);
        $product = DB::table('products')->insertGetId(['sku' => 'P1', 'name' => 'Producto'] + $t);
        $service = app(ReceiptService::class);
        foreach (['PO1' => '1.25', 'PO2' => '2.50'] as $number => $quantity) {
            $po = DB::table('purchase_orders')->insertGetId(['po_number' => $number, 'supplier_id' => $supplier, 'warehouse_id' => $warehouse, 'status' => 'CONFIRMED'] + $t);
            DB::table('purchase_order_items')->insert(['purchase_order_id' => $po, 'product_id' => $product, 'location_id' => $location, 'quantity' => $quantity] + $t);
            $service->receive($service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po)));
        }
        $this->assertDatabaseCount('lots', 2);
        $this->assertDatabaseHas('stocks', ['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => '3.75']);
        $this->assertEqualsCanonicalizing(['1.25', '2.50'], DB::table('lots')->orderBy('id')->pluck('quantity')->all());
        $balances = DB::table('lot_balances')->whereNotNull('lot_id')->orderBy('id')->get();
        $this->assertCount(2, $balances);
        $this->assertEquals('1.25', $balances[0]->on_hand);
        $this->assertEquals('2.50', $balances[1]->on_hand);
        $customer = DB::table('customers')->insertGetId(['code' => 'C1', 'name' => 'Cliente'] + $t);
        $so = DB::table('sales_orders')->insertGetId(['order_number' => 'SO1', 'customer_id' => $customer, 'warehouse_id' => $warehouse, 'status' => 'DRAFT'] + $t);
        DB::table('sales_order_items')->insert(['order_id' => $so, 'product_id' => $product, 'quantity' => '2.00'] + $t);
        $orders = app(SalesOrderService::class);
        $first = $orders->confirm(SalesOrder::findOrFail($so));
        $other = DB::table('sales_orders')->insertGetId(['order_number' => 'SO2', 'customer_id' => $customer, 'warehouse_id' => $warehouse, 'status' => 'DRAFT'] + $t);
        DB::table('sales_order_items')->insert(['order_id' => $other, 'product_id' => $product, 'quantity' => '0.50'] + $t);
        $otherOrder = $orders->confirm(SalesOrder::findOrFail($other));
        $orders->cancel($otherOrder);
        $this->assertDatabaseHas('lot_balances', ['id' => $balances[1]->id, 'on_hand' => '2.50', 'reserved' => '0.75']);
        $this->preparePicking($first->id);
        $orders->complete($first);
        $this->assertDatabaseHas('lot_balances', ['id' => $balances[0]->id, 'on_hand' => '0.00', 'reserved' => '0.00']);
        $this->assertDatabaseHas('lot_balances', ['id' => $balances[1]->id, 'on_hand' => '1.75', 'reserved' => '0.00']);
        $shipmentIds = DB::table('stock_movements')->where('type', 'SHIPMENT')->pluck('id');
        $this->assertEqualsCanonicalizing(['1.25', '0.75'], DB::table('lot_movement_lines')->whereIn('movement_id', $shipmentIds)->orderBy('id')->pluck('quantity')->all());
    }

    public function test_receipt_preserves_existing_unknown_stock_and_rejects_duplicate_processing(): void
    {
        $t = ['created_at' => now(), 'updated_at' => now()];
        $supplier = DB::table('suppliers')->insertGetId(['code' => 'S1', 'name' => 'Proveedor'] + $t);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W1', 'name' => 'Depósito'] + $t);
        $location = DB::table('locations')->insertGetId(['code' => 'L1', 'warehouse_id' => $warehouse] + $t);
        $product = DB::table('products')->insertGetId(['sku' => 'P1', 'name' => 'Producto'] + $t);
        $stock = DB::table('stocks')->insertGetId(['product_id' => $product, 'location_id' => $location, 'qty_on_hand' => 5, 'qty_reserved' => 0] + $t);
        DB::table('lot_balances')->insert(['stock_id' => $stock, 'lot_id' => null, 'on_hand' => 5, 'reserved' => 0] + $t);
        $po = DB::table('purchase_orders')->insertGetId(['po_number' => 'PO1', 'supplier_id' => $supplier, 'warehouse_id' => $warehouse, 'status' => 'CONFIRMED'] + $t);
        DB::table('purchase_order_items')->insert(['purchase_order_id' => $po, 'product_id' => $product, 'location_id' => $location, 'quantity' => '1.25'] + $t);
        $service = app(ReceiptService::class); $receipt = $service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));
        $service->receive($receipt);
        $this->assertDatabaseHas('stocks', ['id' => $stock, 'lot_id' => null, 'qty_on_hand' => '6.25']);
        $this->assertDatabaseHas('lot_balances', ['stock_id' => $stock, 'lot_id' => null, 'on_hand' => '5.00']);
        $this->assertDatabaseHas('lot_balances', ['stock_id' => $stock, 'on_hand' => '1.25']);
        try { $service->receive($receipt); $this->fail('Duplicate receipt accepted'); } catch (\RuntimeException $e) { $this->assertStringContainsString('already processed', $e->getMessage()); }
        $this->assertDatabaseCount('lots', 1);
    }

    public function test_transfer_and_adjustment_preserve_lot_and_unknown_origin(): void
    {
        $t=['created_at'=>now(),'updated_at'=>now()];
        $supplier=DB::table('suppliers')->insertGetId(['code'=>'S1','name'=>'Proveedor']+$t);
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W1','name'=>'Depósito']+$t);
        $from=DB::table('locations')->insertGetId(['code'=>'L1','warehouse_id'=>$warehouse]+$t);
        $to=DB::table('locations')->insertGetId(['code'=>'L2','warehouse_id'=>$warehouse]+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P1','name'=>'Producto']+$t);
        $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO1','supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);
        DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$from,'quantity'=>'2.50']+$t);
        $receipts=app(ReceiptService::class); $receipts->receive($receipts->createFromPurchaseOrder(PurchaseOrder::findOrFail($po)));
        $inventory=app(\App\Modules\Warehouse\Services\InventoryService::class);
        $p=\App\Modules\Catalog\Models\Product::findOrFail($product); $l1=\App\Modules\Warehouse\Models\Location::findOrFail($from); $l2=\App\Modules\Warehouse\Models\Location::findOrFail($to);
        $inventory->transferStock($p,$l1,$l2,1.5);
        $lot=DB::table('lots')->first(); $fromStock=DB::table('stocks')->where('location_id',$from)->first(); $toStock=DB::table('stocks')->where('location_id',$to)->first();
        $this->assertDatabaseHas('lot_balances',['stock_id'=>$fromStock->id,'lot_id'=>$lot->id,'on_hand'=>'1.00']);
        $this->assertDatabaseHas('lot_balances',['stock_id'=>$toStock->id,'lot_id'=>$lot->id,'on_hand'=>'1.50']);
        $inventory->adjustStock($p,$l2,0.5,'ADJUSTMENT_OUT');
        $inventory->adjustStock($p,$l2,0.25,'ADJUSTMENT_IN');
        $this->assertDatabaseHas('lot_balances',['stock_id'=>$toStock->id,'lot_id'=>$lot->id,'on_hand'=>'1.00']);
        $this->assertDatabaseHas('lot_balances',['stock_id'=>$toStock->id,'lot_id'=>null,'on_hand'=>'0.25']);
        $this->assertDatabaseHas('stocks',['id'=>$toStock->id,'qty_on_hand'=>'1.25']);
    }

    public function test_repeated_product_lines_dispatch_across_locations(): void
    {
        $t=['created_at'=>now(),'updated_at'=>now()];
        $customer=DB::table('customers')->insertGetId(['code'=>'C1','name'=>'Cliente']+$t);
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W1','name'=>'Depósito']+$t);
        $l1=DB::table('locations')->insertGetId(['code'=>'L1','warehouse_id'=>$warehouse]+$t);
        $l2=DB::table('locations')->insertGetId(['code'=>'L2','warehouse_id'=>$warehouse]+$t);
        $id=DB::table('products')->insertGetId(['sku'=>'P1','name'=>'Producto']+$t);
        $inventory=app(\App\Modules\Warehouse\Services\InventoryService::class);
        $p=\App\Modules\Catalog\Models\Product::findOrFail($id);
        foreach ([$l1,$l2] as $l) $inventory->receiveStock($p,\App\Modules\Warehouse\Models\Location::findOrFail($l),1.0);
        $so=DB::table('sales_orders')->insertGetId(['order_number'=>'SO1','customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT']+$t);
        foreach (['1.25','0.75'] as $qty) DB::table('sales_order_items')->insert(['order_id'=>$so,'product_id'=>$id,'quantity'=>$qty]+$t);
        $orders=app(SalesOrderService::class); $order=$orders->confirm(SalesOrder::findOrFail($so)); $this->preparePicking($so); $order=$orders->complete($order);
        $this->assertSame('SHIPPED',$order->status);
        $this->assertEquals(0,DB::table('stocks')->where('product_id',$id)->sum('qty_on_hand'));
        $this->assertEquals(0,DB::table('lot_balances')->sum('reserved'));
    }

    public function test_untracked_product_can_be_dispatched_without_stock(): void
    {
        $t=['created_at'=>now(),'updated_at'=>now()];
        $customer=DB::table('customers')->insertGetId(['code'=>'C1','name'=>'Cliente']+$t);
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W1','name'=>'Depósito']+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P1','name'=>'Artículo','track_inventory'=>false]+$t);
        $id=DB::table('sales_orders')->insertGetId(['order_number'=>'SO1','customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT']+$t);
        DB::table('sales_order_items')->insert(['order_id'=>$id,'product_id'=>$product,'quantity'=>'1.25']+$t);
        $service=app(SalesOrderService::class); $order=$service->complete($service->confirm(SalesOrder::findOrFail($id)));
        $this->assertSame('SHIPPED',$order->status);
        $this->assertDatabaseHas('shipment_items',['product_id'=>$product,'quantity'=>'1.25','location_id'=>null]);
        $this->assertDatabaseCount('stock_movements',0);
        $user=User::factory()->create(); $this->seed(RolePermissionSeeder::class); $user->assignRole('admin');
        $shipment=DB::table('shipments')->where('sales_order_id',$id)->first();
        $this->actingAs($user)->get('/sales/shipments/'.$shipment->id)->assertOk()->assertSee('Sin seguimiento');
    }

}
