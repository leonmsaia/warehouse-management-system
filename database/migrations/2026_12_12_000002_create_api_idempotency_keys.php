<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('api_idempotency_keys', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('token_id'); $table->string('key', 128); $table->string('fingerprint', 64); $table->unsignedSmallInteger('status')->nullable();
            $table->longText('response')->nullable(); $table->timestamps(); $table->unique(['token_id','key']);
        });
    }
    public function down(): void { Schema::dropIfExists('api_idempotency_keys'); }
};
