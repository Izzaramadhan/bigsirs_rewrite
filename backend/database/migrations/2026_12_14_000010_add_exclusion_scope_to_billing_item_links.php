<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        if (
            Schema::hasTable('billing_item_links')
            && Schema::hasColumn('billing_item_links', 'exclusion_scope')
            && Schema::hasTable('billing_audit_logs')
        ) {
            $itemCancelledIds = DB::table('billing_item_links')
                ->where('excluded_from_bill', true)
                ->whereNull('exclusion_scope')
                ->whereExists(static function ($sub): void {
                    $sub->selectRaw('1')
                        ->from('billing_audit_logs')
                        ->whereColumn('billing_audit_logs.id_visit', 'billing_item_links.id_visit')
                        ->where('billing_audit_logs.action', 'cancel_item')
                        ->whereColumn('billing_audit_logs.entity_id', 'billing_item_links.id_billing_detail');
                })
                ->pluck('id')
                ->all();

            if ($itemCancelledIds !== []) {
                DB::table('billing_item_links')
                    ->whereIn('id', $itemCancelledIds)
                    ->update(['exclusion_scope' => 'item']);
            }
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
