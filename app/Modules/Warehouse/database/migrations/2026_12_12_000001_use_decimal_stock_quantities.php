<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE stocks MODIFY qty_on_hand DECIMAL(12,2) NOT NULL DEFAULT 0, MODIFY qty_reserved DECIMAL(12,2) NOT NULL DEFAULT 0, MODIFY qty_available DECIMAL(12,2) GENERATED ALWAYS AS (qty_on_hand - qty_reserved) VIRTUAL');
        DB::statement('ALTER TABLE stock_movements MODIFY quantity DECIMAL(12,2) NOT NULL');
        DB::statement('ALTER TABLE shipment_items MODIFY quantity DECIMAL(12,2) NOT NULL');
    }

    public function down(): void
    {
        throw new RuntimeException('Reverting decimal quantities to integers can lose data; restore a verified backup instead.');
    }
};
