<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_examination_states')) {
            Schema::create('pharmacy_examination_states', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->bigIncrements('id');
                $table->integer('id_resep')->unique('pharmacy_exam_states_resep_unique');
                $table->unsignedInteger('version')->default(1);
                $table->dateTime('last_saved_at')->nullable();
                $table->integer('last_saved_by')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->integer('completed_by')->nullable();
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Pertahankan status versi pemeriksaan Farmasi yang sudah tercatat.
    }
};
