<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('billing_item_links') && ! Schema::hasColumn('billing_item_links', 'exclusion_scope')) {
            Schema::table('billing_item_links', function (Blueprint $table): void {
                $table->string('exclusion_scope', 20)->nullable()->after('excluded_from_bill');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('billing_item_links') && Schema::hasColumn('billing_item_links', 'exclusion_scope')) {
            Schema::table('billing_item_links', function (Blueprint $table): void {
                $table->dropColumn('exclusion_scope');
            });
        }
    }
};
