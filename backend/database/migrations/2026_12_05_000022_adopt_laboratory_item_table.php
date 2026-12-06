<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_item_lab')) {
            return;
        }

        $isMysql = DB::connection()->getDriverName() === 'mysql';

        Schema::create('ref_item_lab', function (Blueprint $table) use ($isMysql) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id', true);
            $table->string('nama')->nullable();
            $standarNormal = $table->string('standar_normal', 255)->nullable();
            if ($isMysql) {
                $standarNormal->charset('utf8')->collation('utf8_unicode_ci');
            }
            $table->string('satuan')->nullable();
            $table->enum('status', ['0', '1', '2'])->nullable()->default('1');
            $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
            $table->string('id_user', 25)->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->string('lionic_code', 10)->nullable();
            $table->string('lionic_name')->nullable();
            $table->text('lionic_link')->nullable();
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
