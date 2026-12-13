<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check if columns exist before modifying
        $columns = DB::select("SHOW COLUMNS FROM sales_order_items");
        $columnNames = array_column($columns, 'Field');
        
        // Rename quantity_ordered to quantity if it exists
        if (in_array('quantity_ordered', $columnNames) && !in_array('quantity', $columnNames)) {
            DB::statement('ALTER TABLE sales_order_items CHANGE quantity_ordered quantity DECIMAL(10, 2) NOT NULL');
        }
        
        // Modify quantity_shipped and quantity_invoiced to decimal if they're integer
        if (in_array('quantity_shipped', $columnNames)) {
            $col = collect($columns)->firstWhere('Field', 'quantity_shipped');
            if ($col && strpos($col->Type, 'int') !== false) {
                DB::statement('ALTER TABLE sales_order_items MODIFY quantity_shipped DECIMAL(10, 2) NOT NULL DEFAULT 0');
            }
        }
        
        if (in_array('quantity_invoiced', $columnNames)) {
            $col = collect($columns)->firstWhere('Field', 'quantity_invoiced');
            if ($col && strpos($col->Type, 'int') !== false) {
                DB::statement('ALTER TABLE sales_order_items MODIFY quantity_invoiced DECIMAL(10, 2) NOT NULL DEFAULT 0');
            }
        }
        
        // Add quantity_reserved if it doesn't exist
        if (!in_array('quantity_reserved', $columnNames)) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->decimal('quantity_reserved', 10, 2)->default(0)->after('quantity_invoiced');
            });
        }
        
        // Rename discount to discount_percent if it exists
        if (in_array('discount', $columnNames) && !in_array('discount_percent', $columnNames)) {
            DB::statement('ALTER TABLE sales_order_items CHANGE discount discount_percent DECIMAL(5, 2) NOT NULL DEFAULT 0');
        }
        
        // Rename total to line_total if it exists
        if (in_array('total', $columnNames) && !in_array('line_total', $columnNames)) {
            DB::statement('ALTER TABLE sales_order_items CHANGE total line_total DECIMAL(10, 2) NOT NULL');
        }
    }

    public function down(): void
    {
        // Reverse changes if needed
        $columns = DB::select("SHOW COLUMNS FROM sales_order_items");
        $columnNames = array_column($columns, 'Field');
        
        if (in_array('quantity', $columnNames) && !in_array('quantity_ordered', $columnNames)) {
            DB::statement('ALTER TABLE sales_order_items CHANGE quantity quantity_ordered INTEGER NOT NULL');
        }
        
        if (in_array('discount_percent', $columnNames) && !in_array('discount', $columnNames)) {
            DB::statement('ALTER TABLE sales_order_items CHANGE discount_percent discount DECIMAL(5, 2) NOT NULL DEFAULT 0');
        }
        
        if (in_array('line_total', $columnNames) && !in_array('total', $columnNames)) {
            DB::statement('ALTER TABLE sales_order_items CHANGE line_total total DECIMAL(10, 2) NOT NULL');
        }
        
        if (in_array('quantity_reserved', $columnNames)) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->dropColumn('quantity_reserved');
            });
        }
    }
};

