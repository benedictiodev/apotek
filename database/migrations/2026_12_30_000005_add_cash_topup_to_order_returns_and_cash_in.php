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
        Schema::table('order_returns', function (Blueprint $table) {
            $table->bigInteger('cash_topup')->default(0)->after('cash_refund');
        });

        Schema::table('cash_in', function (Blueprint $table) {
            $table->foreignId('order_return_id')->nullable()->after('order_id');
        });

        Schema::table('cash_in', function (Blueprint $table) {
            $table->index('order_return_id');
            $table->foreign('order_return_id')->references('id')->on('order_returns');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_in', function (Blueprint $table) {
            $table->dropForeign(['order_return_id']);
            $table->dropIndex(['order_return_id']);
            $table->dropColumn('order_return_id');
        });

        Schema::table('order_returns', function (Blueprint $table) {
            $table->dropColumn('cash_topup');
        });
    }
};
