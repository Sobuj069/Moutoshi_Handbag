<?php

use App\Services\BarcodeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'barcode')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('barcode', 64)->nullable()->unique()->after('sku');
            });
        }

        $products = DB::table('products')
            ->where(function ($q) {
                $q->whereNull('barcode')->orWhere('barcode', '');
            })
            ->select('id')
            ->orderBy('id')
            ->get();

        foreach ($products as $product) {
            DB::table('products')
                ->where('id', $product->id)
                ->update(['barcode' => BarcodeService::formatProductCode((int) $product->id)]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('products', 'barcode')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique(['barcode']);
                $table->dropColumn('barcode');
            });
        }
    }
};
