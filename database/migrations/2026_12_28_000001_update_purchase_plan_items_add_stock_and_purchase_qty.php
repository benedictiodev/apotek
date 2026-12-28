<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_plan_items', function (Blueprint $table) {
            $table->decimal('stock_available', 15, 2)->nullable()->after('uom');
            $table->decimal('purchase_quantity', 15, 2)->nullable()->after('stock_available');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_plan_items', function (Blueprint $table) {
            $table->dropColumn(['stock_available', 'purchase_quantity']);
        });
    }
};
