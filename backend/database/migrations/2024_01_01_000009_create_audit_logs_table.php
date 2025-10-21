<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignUuid('merchant_id')->nullable()->constrained('merchants')->onDelete('cascade');
            $table->string('action'); // created, updated, deleted, status_changed
            $table->string('entity_type'); // Product, Order, Payment
            $table->uuid('entity_id')->nullable();
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('signature')->nullable(); // HMAC for tamper detection
            $table->timestamp('created_at');

            $table->index(['user_id', 'created_at']);
            $table->index(['merchant_id', 'entity_type', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
