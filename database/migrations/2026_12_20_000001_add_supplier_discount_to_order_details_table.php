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
        Schema::table('order_details', function (Blueprint $table) {
            // Diskon per produk khusus order supplier (dalam persen)
            $table->float('supplier_discount')
                ->nullable()
                ->after('discount');

            // Nominal diskon supplier yang sudah dihitung dari total_price
            $table->bigInteger('total_supplier_discount')
                ->nullable()
                ->after('total_discount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->dropColumn([
                'supplier_discount',
                'total_supplier_discount',
            ]);
        });
    }
};
