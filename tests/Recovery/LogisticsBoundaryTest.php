<?php

namespace Tests\Recovery;

use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\Shipment;
use App\Modules\Sales\Services\SalesOrderService;
use App\Modules\Sales\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LogisticsBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_completion_does_not_invoke_invoicing(): void
    {
        $customer = DB::table('customers')->insertGetId(['code' => 'C-1', 'name' => 'Cliente demo']);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W-1', 'name' => 'Depósito demo']);
        $order = SalesOrder::create(['order_number' => 'ORDER-1', 'customer_id' => $customer, 'warehouse_id' => $warehouse, 'status' => 'CONFIRMED']);

        $product = DB::table('products')->insertGetId(['sku'=>'P-1', 'name'=>'Artículo', 'track_inventory'=>false]);
        DB::table('sales_order_items')->insert(['order_id'=>$order->id, 'product_id'=>$product, 'quantity'=>1]);

        $this->mock(ShipmentService::class, function ($mock) {
            $mock->shouldReceive('ship')->once()->withArgs(function (Shipment $shipment) {
                $shipment->update(['status' => 'SHIPPED']);
                return true;
            });
        });

        app(SalesOrderService::class)->complete($order);

        $this->assertDatabaseHas('shipments', ['sales_order_id' => $order->id, 'status' => 'SHIPPED']);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('invoices')); 
    }
}
