<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_mutasi_states')) {
            Schema::create('lgs_mutasi_states', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id_mutasi')->primary();
                $table->string('status', 24);
                $table->dateTime('submitted_at')->nullable();
                $table->integer('submitted_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->integer('approved_by')->nullable();
                $table->dateTime('shipped_at')->nullable();
                $table->integer('shipped_by')->nullable();
                $table->dateTime('received_at')->nullable();
                $table->integer('received_by')->nullable();
                $table->dateTime('rejected_at')->nullable();
                $table->integer('rejected_by')->nullable();
                $table->string('reject_reason', 255)->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->integer('cancelled_by')->nullable();
                $table->string('cancel_reason', 255)->nullable();
                $table->integer('reversed_mutation_id')->nullable()->index();
                $table->integer('reversal_mutation_id')->nullable()->index();
                $table->string('reversal_reason', 255)->nullable();
            });
        }

        if (! Schema::hasTable('lgs_mutasi_status_logs')) {
            Schema::create('lgs_mutasi_status_logs', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->id();
                $table->integer('id_mutasi')->index();
                $table->string('from_status', 24)->nullable();
                $table->string('to_status', 24);
                $table->integer('id_user');
                $table->string('note', 255)->nullable();
                $table->dateTime('created_at');
            });
        }
    }

    public function down(): void
    {
        // Pertahankan status alur dan riwayat mutasi barang yang sudah tercatat.
    }
};
