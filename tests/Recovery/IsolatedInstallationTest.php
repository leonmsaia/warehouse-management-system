<?php

namespace Tests\Recovery;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IsolatedInstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_database_has_core_and_module_tables(): void
    {
        $this->assertSame('wms_isolated_test', DB::connection()->getDatabaseName());
        foreach (['users', 'products', 'warehouses', 'locations', 'stocks', 'stock_movements'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
        foreach (['invoices', 'invoice_items', 'bills', 'bill_items', 'ar_ledger', 'ap_ledger', 'sales_quotes'] as $table) $this->assertFalse(Schema::hasTable($table), "Unexpected table: {$table}");
        foreach (['cost', 'price', 'tax_rate', 'sale_price', 'meta_keywords', 'is_virtual', 'is_downloadable'] as $column) $this->assertFalse(Schema::hasColumn('products', $column), "Unexpected product field: {$column}");
        foreach (['sales_order_items'=>['unit_price','quantity_invoiced'], 'purchase_order_items'=>['unit_cost'], 'receipt_items'=>['unit_cost'], 'lots'=>['unit_cost','payment_status'], 'customers'=>['payment_terms']] as $table=>$cols) foreach ($cols as $column) $this->assertFalse(Schema::hasColumn($table,$column));
    }

    public function test_login_and_restricted_registration_in_isolated_database(): void
    {
        $user = User::factory()->create();
        $this->get('/login')->assertOk()->assertDontSee('Demo Credentials')->assertDontSee('admin@minerva-wms.com');
        $this->get('/register')->assertNotFound();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
