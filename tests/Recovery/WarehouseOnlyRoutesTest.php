<?php

namespace Tests\Recovery;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WarehouseOnlyRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_mode_hides_commercial_routes_and_keeps_logistics(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        foreach (['sales.invoices.index', 'purchases.bills.index', 'purchases.lots.payment', 'purchases.receipts.create-bill', 'purchases.orders.create-bill', 'reports.index'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }
        foreach (['products.index', 'warehouses.index', 'stock.index', 'sales.orders.index', 'purchases.receipts.index'] as $name) {
            $this->assertTrue(Route::has($name), $name);
        }
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('Facturas');
        $this->actingAs($user)->get('/products')->assertOk();
        $this->actingAs($user)->get('/purchases/lots')->assertOk();
        $this->actingAs($user)->get('/sales/invoices')->assertNotFound();
        $this->actingAs($user)->get('/purchases/bills')->assertNotFound();
    }
    public function test_logistics_details_render_with_existing_records(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $supplier = DB::table('suppliers')->insertGetId(['code' => 'S1', 'name' => 'Proveedor'] + $timestamps);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W1', 'name' => 'Depósito'] + $timestamps);
        $location = DB::table('locations')->insertGetId(['code' => 'L1', 'warehouse_id' => $warehouse] + $timestamps);
        $product = DB::table('products')->insertGetId(['sku' => 'P1', 'name' => 'Producto'] + $timestamps);
        $order = DB::table('purchase_orders')->insertGetId(['po_number' => 'PO1', 'supplier_id' => $supplier, 'warehouse_id' => $warehouse, 'status' => 'RECEIVED'] + $timestamps);
        $receipt = DB::table('receipts')->insertGetId(['receipt_number' => 'R1', 'purchase_order_id' => $order, 'warehouse_id' => $warehouse, 'receipt_date' => now(), 'status' => 'RECEIVED'] + $timestamps);
        $lot = DB::table('lots')->insertGetId(['lot_number' => 'LOT1', 'purchase_order_id' => $order, 'receipt_id' => $receipt, 'product_id' => $product, 'warehouse_id' => $warehouse, 'location_id' => $location, 'quantity' => 2, 'received_date' => now()] + $timestamps);
        foreach (["/purchases/orders/$order", "/purchases/receipts/$receipt", "/purchases/lots/$lot", "/products/$product", "/products/$product/edit"] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_logistics_can_be_created_without_commercial_values(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $customer = DB::table('customers')->insertGetId(['code' => 'C1', 'name' => 'Cliente'] + $timestamps);
        $supplier = DB::table('suppliers')->insertGetId(['code' => 'S1', 'name' => 'Proveedor'] + $timestamps);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W1', 'name' => 'Depósito'] + $timestamps);
        $location = DB::table('locations')->insertGetId(['code' => 'L1', 'warehouse_id' => $warehouse] + $timestamps);
        $this->actingAs($user)->post('/products', ['sku' => 'P1', 'name' => 'Producto', 'unit_of_measure' => 'UN'])->assertSessionHasNoErrors()->assertRedirect();
        $product = DB::table('products')->where('sku', 'P1')->first();
        $this->assertNotNull($product);
        $this->actingAs($user)->put('/products/'.$product->id, ['sku' => 'P1', 'name' => 'Producto', 'unit_of_measure' => 'UN', 'cost' => 1, 'price' => 2])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($user)->post('/sales/orders', ['customer_id' => $customer, 'warehouse_id' => $warehouse, 'requested_ship_date' => now()->toDateString(), 'items' => [['product_id' => $product->id, 'quantity' => '1.50']]])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($user)->post('/purchases/orders', ['supplier_id' => $supplier, 'warehouse_id' => $warehouse, 'expected_date' => now()->toDateString(), 'items' => [['product_id' => $product->id, 'location_id' => $location, 'quantity' => '1.50']]])->assertSessionHasNoErrors()->assertRedirect();
        $salesOrder = DB::table('sales_orders')->first();
        $this->actingAs($user)->get('/sales/orders/'.$salesOrder->id)->assertOk()->assertDontSee('Payment Terms')->assertDontSee('Unit Price')->assertDontSee('Invoiced');
        $this->assertDatabaseHas('sales_order_items', ['product_id' => $product->id, 'quantity' => '1.50']);
        $this->assertDatabaseHas('purchase_order_items', ['product_id' => $product->id, 'quantity' => '1.50']);
        $this->actingAs($user)->get('/sales/orders/create')->assertOk()->assertDontSee('name="payment_terms"', false)->assertDontSee('name="items[0][unit_price]"', false);
        $this->actingAs($user)->get('/purchases/orders/create')->assertOk()->assertDontSee('name="items[0][unit_cost]"', false);
        $this->actingAs($user)->get('/products/create')->assertOk()->assertDontSee('name="price"', false)->assertDontSee('name="cost"', false)->assertDontSee('name="meta_description"', false)->assertDontSee('name="is_virtual"', false);
    }

    public function test_customer_logistics_does_not_require_or_overwrite_commercial_fields(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(); $user->assignRole('admin');
        $this->actingAs($user)->post('/customers', ['name' => 'Destinatario', 'status' => 'active'])->assertSessionHasNoErrors()->assertRedirect();
        $customer = DB::table('customers')->where('name', 'Destinatario')->first();
        $this->actingAs($user)->put('/customers/'.$customer->id, ['name' => 'Destinatario', 'status' => 'active', 'payment_terms' => 'cash', 'billing_address' => 'Cambio'])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($user)->get('/customers/create')->assertOk()->assertDontSee('name="payment_terms"', false)->assertDontSee('name="billing_address"', false);
        $this->actingAs($user)->get('/customers/'.$customer->id)->assertOk();
        foreach (['/products/help', '/customers/help', '/suppliers/help', '/sales/orders/help', '/purchases/orders/help'] as $url) $this->actingAs($user)->get($url)->assertOk();
    }

}
