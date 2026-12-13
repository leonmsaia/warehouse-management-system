<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void { DB::statement('ALTER TABLE shipment_items MODIFY location_id BIGINT UNSIGNED NULL'); }
    public function down(): void { throw new RuntimeException('Restore a verified backup instead of discarding untracked shipment data.'); }
};
