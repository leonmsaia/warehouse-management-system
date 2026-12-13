<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->string('lot_number')->unique(); // Lote único generado automáticamente
            $table->foreignId('purchase_order_id');
            $table->foreignId('receipt_id')->nullable();
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict');
            $table->foreignId('warehouse_id')->constrained()->onDelete('restrict');
            $table->foreignId('location_id')->constrained()->onDelete('restrict');
            $table->decimal('quantity', 10, 2); // Cantidad recibida en este lote
            $table->decimal('unit_cost', 10, 2); // Costo unitario del lote
            $table->decimal('total_cost', 10, 2); // Costo total del lote
            $table->date('received_date'); // Fecha de recepción
            $table->date('expiry_date')->nullable(); // Fecha de expiración (opcional)
            $table->enum('payment_status', ['PENDING', 'PAID', 'PARTIAL'])->default('PENDING');
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->date('paid_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lots');
    }
};

