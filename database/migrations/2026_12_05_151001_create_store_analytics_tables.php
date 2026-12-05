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
        Schema::create('analytics_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 120)->unique();
            $table->string('landing_path', 500)->nullable();
            $table->text('referrer_url')->nullable();
            $table->string('traffic_source', 60)->default('Direct')->index();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('device_type', 20)->default('desktop');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('cart_items_json')->nullable();
            $table->decimal('cart_subtotal', 10, 2)->default(0);
            $table->string('highest_stage', 30)->default('visit')->index();
            $table->timestamp('reached_checkout_at')->nullable()->index();
            $table->timestamp('purchased_at')->nullable()->index();
            $table->string('last_order_number', 60)->nullable();
            $table->string('last_page_url', 500)->nullable();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 120)->index();
            $table->string('event_type', 40)->index();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('search_query', 255)->nullable()->index();
            $table->string('page_path', 500)->nullable();
            $table->string('traffic_source', 60)->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('analytics_sessions');
    }
};
