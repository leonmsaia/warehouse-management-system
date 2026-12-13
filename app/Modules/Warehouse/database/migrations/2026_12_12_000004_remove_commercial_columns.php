<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $columns = [
        'products' => ['cost','price','tax_rate','sale_price','sale_start_date','sale_end_date','meta_description','meta_keywords','featured_image','gallery_images','is_featured','is_virtual','is_downloadable','stock_quantity','manage_stock','stock_status'],
        'customers' => ['billing_address','payment_terms'],
        'sales_orders' => ['payment_terms','currency'],
        'sales_order_items' => ['quantity_invoiced','unit_price','discount_percent','tax_rate','line_total'],
        'purchase_order_items' => ['unit_cost','tax_rate','line_total'],
        'receipt_items' => ['unit_cost','total'],
        'lots' => ['unit_cost','total_cost','payment_status','paid_amount','paid_date'],
    ];
    public function up(): void {
        // Migration intentionally refuses any populated source: historical commercial values need explicit export.
        foreach ($this->columns as $table => $cols) {
            $present = array_filter($cols, fn ($col) => Schema::hasColumn($table, $col));
            if ($present && DB::table($table)->exists()) throw new RuntimeException("Cannot remove commercial columns from populated {$table}; export and reconcile first.");
        }
        foreach ($this->columns as $table => $cols) {
            $present = array_values(array_filter($cols, fn ($col) => Schema::hasColumn($table, $col)));
            if ($present) Schema::table($table, fn (Blueprint $t) => $t->dropColumn($present));
        }
    }
    public function down(): void { throw new RuntimeException('Restore a verified backup to revert this migration.'); }
};
