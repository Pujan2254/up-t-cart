<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('merchant_id')->constrained('merchants')->onDelete('cascade');
            $table->string('code')->unique();
            $table->enum('discount_type', ['percentage', 'fixed', 'free_shipping']);
            $table->decimal('discount_value', 12, 2);
            $table->decimal('min_purchase_amount', 12, 2)->default(0);
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_count')->default(0);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->json('conditions')->nullable(); // {"product_ids": [], "category_ids": []}
            $table->timestamps();

            $table->index(['merchant_id', 'valid_from', 'valid_until']);
        });

        Schema::create('coupon_order', function (Blueprint $table) {
            $table->foreignUuid('coupon_id')->constrained('coupons')->onDelete('cascade');
            $table->foreignUuid('order_id')->constrained('orders')->onDelete('cascade');
            $table->decimal('discount_applied', 12, 2);
            $table->timestamps();

            $table->primary(['coupon_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_order');
        Schema::dropIfExists('coupons');
    }
};
