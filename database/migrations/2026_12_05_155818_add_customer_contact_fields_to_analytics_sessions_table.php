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
        Schema::table('analytics_sessions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('session_id')->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120)->nullable()->after('user_id');
            $table->string('customer_phone', 30)->nullable()->index()->after('customer_name');
            $table->string('customer_email', 150)->nullable()->after('customer_phone');
            $table->text('delivery_address')->nullable()->after('customer_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('analytics_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['customer_name', 'customer_phone', 'customer_email', 'delivery_address']);
        });
    }
};
