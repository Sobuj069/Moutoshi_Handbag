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
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'fb_post_id')) {
                $table->string('fb_post_id')->nullable()->unique()->after('primary_image');
            }
            if (!Schema::hasColumn('products', 'fb_permalink')) {
                $table->string('fb_permalink')->nullable()->after('fb_post_id');
            }
        });

        Schema::create('facebook_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('fb_post_id')->unique();
            $table->string('status', 30)->default('imported'); // imported, skipped, failed
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('fb_permalink')->nullable();
            $table->text('caption_excerpt')->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facebook_sync_logs');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'fb_permalink')) {
                $table->dropColumn('fb_permalink');
            }
            if (Schema::hasColumn('products', 'fb_post_id')) {
                $table->dropUnique(['fb_post_id']);
                $table->dropColumn('fb_post_id');
            }
        });
    }
};
