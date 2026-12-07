<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['payment_status', 'created_at'], 'orders_payment_status_created_at_idx');
            $table->index(['customer_id', 'payment_status', 'created_at'], 'orders_customer_payment_created_idx');
            $table->index('shipping_status', 'orders_shipping_status_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'qr_expiration_at'], 'payments_status_expiration_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'is_best_seller', 'created_at'], 'products_active_bestseller_created_idx');
            $table->index(['is_active', 'category_id'], 'products_active_category_idx');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->index(['product_id', 'is_active', 'stock_qty'], 'product_variants_product_active_stock_idx');
        });

        Schema::table('order_addresses', function (Blueprint $table) {
            $table->index(['order_id', 'hidden_from_checkout'], 'order_addresses_order_hidden_idx');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->index('sort_order', 'banners_sort_order_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_payment_status_created_at_idx');
            $table->dropIndex('orders_customer_payment_created_idx');
            $table->dropIndex('orders_shipping_status_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_status_expiration_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_active_bestseller_created_idx');
            $table->dropIndex('products_active_category_idx');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex('product_variants_product_active_stock_idx');
        });

        Schema::table('order_addresses', function (Blueprint $table) {
            $table->dropIndex('order_addresses_order_hidden_idx');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex('banners_sort_order_idx');
        });
    }
};
