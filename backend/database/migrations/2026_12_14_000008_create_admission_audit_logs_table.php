<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trx_admisi_audit_logs')) {
            return;
        }

        Schema::create('trx_admisi_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('id_admisi')->index();
            $table->unsignedInteger('id_visit')->default(0)->index();
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('action', 64);
            $table->text('reason')->nullable();
            $table->json('changes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trx_admisi_audit_logs');
    }
};
