<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trx_admisi_idempotency')) {
            Schema::create('trx_admisi_idempotency', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->bigIncrements('id');
                $table->integer('id_user');
                $table->char('key_hash', 64);
                $table->char('request_hash', 64);
                $table->integer('id_admisi');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['id_user', 'key_hash'], 'trx_admisi_idempotency_user_key_unique');
                $table->index('id_admisi', 'trx_admisi_idempotency_admisi_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trx_admisi_idempotency');
    }
};
