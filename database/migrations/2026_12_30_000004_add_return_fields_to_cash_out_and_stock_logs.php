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
        Schema::table('cash_out', function (Blueprint $table) {
            $table->foreignId('order_return_id')->nullable()->after('purchase_id');
        });

        Schema::table('cash_out', function (Blueprint $table) {
            $table->index('order_return_id');
            $table->foreign('order_return_id')->references('id')->on('order_returns');
        });

        Schema::table('stock_logs', function (Blueprint $table) {
            $table->enum('type', [
                'SALE',
                'PURCHASE',
                'OPNAME',
                'MANUAL_ADJUSTMENT',
                'RETURN',
                'EXCHANGE'
            ])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_logs', function (Blueprint $table) {
            $table->enum('type', [
                'SALE',
                'PURCHASE',
                'OPNAME',
                'MANUAL_ADJUSTMENT'
            ])->change();
        });

        Schema::table('cash_out', function (Blueprint $table) {
            $table->dropForeign(['order_return_id']);
            $table->dropIndex(['order_return_id']);
            $table->dropColumn('order_return_id');
        });
    }
};
