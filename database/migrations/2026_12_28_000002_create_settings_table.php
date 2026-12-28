<?php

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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_auto_print')->default(true);
            $table->timestamps();
        });

        // Isi setting default untuk company yang sudah ada sebelum migration ini dijalankan.
        $now = now();
        DB::table('companies')
            ->whereNull('deleted_at')
            ->pluck('id')
            ->each(function ($companyId) use ($now) {
                DB::table('settings')->insertOrIgnore([
                    'company_id' => $companyId,
                    'is_auto_print' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
