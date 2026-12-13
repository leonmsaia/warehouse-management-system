<?php

namespace Tests\Recovery;

use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Services\ReceiptService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PartialReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_receipts_record_lot_expiry_and_reject_stale_quantities(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(); $user->assignRole('admin'); $this->actingAs($user);
        $t = ['created_at'=>now(), 'updated_at'=>now()];
        $supplier = DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor'] + $t);
        $warehouse = DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito'] + $t);
        $location = DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse] + $t);
        $product = DB::table('products')->insertGetId(['sku'=>'P','name'=>'Producto'] + $t);
        $po = DB::table('purchase_orders')->insertGetId(['po_number'=>'PO','supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED'] + $t);
        DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>'4.00'] + $t);
        $service = app(ReceiptService::class);
        $first = $service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));
        $stale = $service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));
        $item = $first->items->first();
        $this->post(route('purchases.receipts.receive', $first), ['quantities'=>[$item->id=>'1.25'], 'expiry_dates'=>[$item->id=>'2030-01-01']])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseHas('lots', ['receipt_id'=>$first->id,'quantity'=>'1.25','expiry_date'=>'2030-01-01']);
        $this->assertDatabaseHas('purchase_orders', ['id'=>$po,'status'=>'PARTIALLY_RECEIVED']);
        $staleItem = $stale->items->first();
        $this->post(route('purchases.receipts.receive', $stale), ['quantities'=>[$staleItem->id=>'4.00']])->assertSessionHas('error');
        $this->assertDatabaseHas('receipts', ['id'=>$stale->id,'status'=>'DRAFT']);
        $second = $service->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));
        $secondItem = $second->items->first();
        $this->post(route('purchases.receipts.receive', $second), ['quantities'=>[$secondItem->id=>'2.75']])->assertSessionHas('success');
        $this->assertDatabaseHas('purchase_orders', ['id'=>$po,'status'=>'RECEIVED']);
        $this->assertDatabaseHas('stocks', ['product_id'=>$product,'qty_on_hand'=>'4.00']);
    }
    public function test_stock_movements_require_permission_and_record_reason(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(); $admin->assignRole('admin');
        $outsider = User::factory()->create();
        $t = ['created_at'=>now(), 'updated_at'=>now()];
        $warehouse = DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito'] + $t);
        $location = DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse] + $t);
        $product = DB::table('products')->insertGetId(['sku'=>'P','name'=>'Producto'] + $t);
        $payload = ['type'=>'ADJUSTMENT_IN','product_id'=>$product,'location_id'=>$location,'quantity'=>'1.25','reason'=>'Conteo inicial'];
        $this->actingAs($outsider)->post(route('stock.movements.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('stock_movements', 0);
        $this->actingAs($admin)->get(route('stock.movements.create'))->assertOk();
        $this->post(route('stock.movements.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('stock.index'));
        $this->assertDatabaseHas('stock_movements', ['type'=>'ADJUSTMENT_IN','product_id'=>$product,'quantity'=>'1.25','notes'=>'Conteo inicial']);
        $this->assertDatabaseHas('stocks', ['product_id'=>$product,'qty_on_hand'=>'1.25']);
    }
}
