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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('cash')->after('payment_method');
            $table->date('delivery_date')->nullable()->after('due_date');
            $table->foreignId('payment_term_id')
                ->nullable()
                ->after('delivery_date')
                ->constrained('master_payment_terms')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_term_id');
            $table->dropColumn(['payment_type', 'delivery_date']);
        });
    }
};
