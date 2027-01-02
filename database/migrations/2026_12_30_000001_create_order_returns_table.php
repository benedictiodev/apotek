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
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique();
            $table->unsignedInteger('sequence');
            $table->foreignId('order_id');
            $table->foreignId('company_id');
            $table->foreignId('user_id');
            $table->dateTime('date_time');
            $table->enum('return_type', ['cash', 'exchange'])->default('cash');
            $table->string('refund_method')->nullable();
            $table->bigInteger('total_refund');
            $table->bigInteger('exchange_total')->default(0);
            $table->bigInteger('cash_refund')->default(0);
            $table->text('reason');
            $table->string('status')->default('done');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'date_time']);
            $table->index('order_id');
        });

        Schema::table('order_returns', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders');
            $table->foreign('company_id')->references('id')->on('companies');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_returns');
    }
};
