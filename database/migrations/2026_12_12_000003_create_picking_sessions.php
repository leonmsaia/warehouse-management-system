<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('picking_sessions',function(Blueprint $t){$t->id();$t->foreignId('sales_order_id')->unique()->constrained('sales_orders')->restrictOnDelete();$t->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();$t->unsignedBigInteger('revision')->default(0);$t->timestamps();});
  Schema::create('picking_lines',function(Blueprint $t){$t->id();$t->foreignId('picking_session_id')->constrained('picking_sessions')->restrictOnDelete();$t->foreignId('allocation_id')->unique()->constrained('lot_allocations')->restrictOnDelete();$t->decimal('picked',12,2)->default(0);$t->string('note',255)->nullable();$t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamps();});
  Schema::table('shipment_items',function(Blueprint $t){$t->foreignId('picking_balance_id')->nullable()->constrained('lot_balances')->restrictOnDelete();});
  Schema::create('picking_events',function(Blueprint $t){$t->id();$t->foreignId('picking_session_id')->constrained('picking_sessions')->restrictOnDelete();$t->foreignId('allocation_id')->nullable()->constrained('lot_allocations')->restrictOnDelete();$t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();$t->string('action',30);$t->decimal('quantity',12,2)->nullable();$t->string('note',255)->nullable();$t->timestamps();});
 }
 public function down(): void { Schema::table('shipment_items',function(Blueprint $t){$t->dropConstrainedForeignId('picking_balance_id');});Schema::dropIfExists('picking_events');Schema::dropIfExists('picking_lines');Schema::dropIfExists('picking_sessions'); }
};
