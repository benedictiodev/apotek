<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_plan_id');
            $table->foreignId('product_id')->nullable();
            $table->string('product_name'); // snapshot / manual name
            $table->string('product_code')->nullable();
            $table->string('uom')->nullable();
            $table->decimal('quantity', 15, 2)->default(0);
            $table->foreignId('supplier_id')->nullable();
            $table->string('supplier_name')->nullable(); // snapshot / manual
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('purchase_plan_id');
            $table->foreign('purchase_plan_id')->references('id')->on('purchase_plans')->onDelete('cascade');
            $table->index('product_id');
            $table->foreign('product_id')->references('id')->on('products');
            $table->index('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('master_suppliers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_plan_items');
    }
};
