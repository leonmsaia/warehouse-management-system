<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('brand_id')->nullable()->after('category_id')->constrained('product_brands')->nullOnDelete();
            $t->string('short_description')->nullable()->after('description');
            $t->decimal('weight',8,2)->nullable(); $t->decimal('length',8,2)->nullable();
            $t->decimal('width',8,2)->nullable(); $t->decimal('height',8,2)->nullable();
        });
    }
    public function down(): void {
        Schema::table('products',function (Blueprint $t) { $t->dropConstrainedForeignId('brand_id'); $t->dropColumn(['short_description','weight','length','width','height']); });
    }
};
