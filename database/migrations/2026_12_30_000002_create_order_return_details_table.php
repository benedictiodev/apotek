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
        Schema::create('order_return_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_return_id');
            $table->foreignId('order_detail_id');
            $table->foreignId('product_id');
            $table->foreignId('product_detail_id');
            $table->foreignId('product_stok_id');
            $table->string('uom');
            $table->integer('quantity');
            $table->integer('quantity_on_base_uom');
            $table->bigInteger('refund_amount');
            $table->bigInteger('profit_reversed');
            $table->timestamps();

            $table->index('order_detail_id');
        });

        Schema::table('order_return_details', function (Blueprint $table) {
            $table->foreign('order_return_id')->references('id')->on('order_returns');
            $table->foreign('order_detail_id')->references('id')->on('order_details');
            $table->foreign('product_id')->references('id')->on('products');
            $table->foreign('product_detail_id')->references('id')->on('product_details');
            $table->foreign('product_stok_id')->references('id')->on('product_stocks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_return_details');
    }
};
