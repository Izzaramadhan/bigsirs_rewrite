<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_mutasi_idempotency')) {
            Schema::create('lgs_mutasi_idempotency', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->bigIncrements('id');
                $table->integer('id_user');
                $table->char('key_hash', 64);
                $table->char('request_hash', 64);
                $table->integer('id_mutasi');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['id_user', 'key_hash'], 'lgs_mutasi_idempotency_user_key_unique');
                $table->index('id_mutasi', 'lgs_mutasi_idempotency_mutasi_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lgs_mutasi_idempotency');
    }
};
