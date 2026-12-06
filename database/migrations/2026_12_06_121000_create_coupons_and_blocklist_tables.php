<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('type', 20)->default('fixed'); // fixed, percent, free_delivery
                $table->decimal('value', 10, 2)->default(0);
                $table->decimal('min_order_amount', 10, 2)->default(0);
                $table->decimal('max_discount', 10, 2)->nullable();
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('blocked_customers')) {
            Schema::create('blocked_customers', function (Blueprint $table): void {
                $table->id();
                $table->string('type', 20)->index(); // phone, ip
                $table->string('value', 64)->index();
                $table->string('reason', 255)->nullable();
                $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('hits_count')->default(0);
                $table->timestamp('last_blocked_at')->nullable();
                $table->timestamps();

                $table->unique(['type', 'value']);
            });
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'coupon_code')) {
                $table->string('coupon_code', 50)->nullable()->after('discount');
            }
            if (! Schema::hasColumn('orders', 'customer_ip')) {
                $table->string('customer_ip', 45)->nullable()->after('customer_email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'coupon_code')) {
                $table->dropColumn('coupon_code');
            }
            if (Schema::hasColumn('orders', 'customer_ip')) {
                $table->dropColumn('customer_ip');
            }
        });

        Schema::dropIfExists('blocked_customers');
        Schema::dropIfExists('coupons');
    }
};
