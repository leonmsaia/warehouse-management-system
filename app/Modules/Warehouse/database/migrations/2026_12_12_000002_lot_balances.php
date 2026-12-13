<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        if (DB::table('stocks')->where('qty_reserved', '>', 0)->exists()) throw new RuntimeException('Existing reservations require reconciliation before migrating lot balances.');
        Schema::create('lot_balances', function (Blueprint $t) {
            $t->id(); $t->foreignId('stock_id')->constrained('stocks')->restrictOnDelete();
            $t->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $t->decimal('on_hand',12,2); $t->decimal('reserved',12,2)->default(0); $t->timestamps();
            $t->unique(['stock_id','lot_id']);
        });
        Schema::create('lot_allocations', function (Blueprint $t) {
            $t->id(); $t->foreignId('balance_id')->constrained('lot_balances')->restrictOnDelete();
            $t->foreignId('sales_order_id')->constrained('sales_orders')->restrictOnDelete();
            $t->decimal('reserved',12,2); $t->timestamps();
            $t->unique(['balance_id','sales_order_id']);
        });
        Schema::create('lot_movement_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('movement_id')->constrained('stock_movements')->restrictOnDelete();
            $t->foreignId('balance_id')->constrained('lot_balances')->restrictOnDelete();
            $t->decimal('quantity',12,2); $t->timestamps();
        });
        // Existing stock is deliberately classified as unknown: a legacy lot_id could have been assigned to older stock.
        DB::statement('INSERT INTO lot_balances (stock_id,lot_id,on_hand,reserved,created_at,updated_at) SELECT id,NULL,qty_on_hand,qty_reserved,NOW(),NOW() FROM stocks');
    }
    public function down(): void { throw new RuntimeException('Lot history requires verified backup restoration, not rollback.'); }
};
