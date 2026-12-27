<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('plan_date');
            $table->string('status')->default('DRAFT'); // DRAFT, SUPPLIER_SELECTION, DONE
            $table->foreignId('company_id');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();

            $table->index('company_id');
            $table->foreign('company_id')->references('id')->on('companies');
            $table->index('created_by');
            $table->foreign('created_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_plans');
    }
};
