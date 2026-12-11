<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('billing_visit_states')) {
            Schema::create('billing_visit_states', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->bigIncrements('id');
                $table->integer('id_visit')->unique('billing_visit_states_visit_unique');
                $table->integer('id_billing')->nullable()->index('billing_visit_states_billing_idx');
                $table->string('bill_status', 30)->default('open');
                $table->dateTime('confirmed_at')->nullable();
                $table->integer('confirmed_by')->nullable();
                $table->string('guarantor_claim_status', 30)->default('not_required');
                $table->dateTime('guarantor_verified_at')->nullable();
                $table->integer('guarantor_verified_by')->nullable();
                $table->text('guarantor_notes')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->integer('cancelled_by')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('billing_item_links')) {
            Schema::create('billing_item_links', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->bigIncrements('id');
                $table->integer('id_visit')->index('billing_item_links_visit_idx');
                $table->integer('id_billing')->index('billing_item_links_billing_idx');
                $table->bigInteger('id_billing_detail')->unique('billing_item_links_detail_unique');
                $table->string('source_table', 40);
                $table->integer('source_id')->nullable();
                $table->integer('source_group_id')->nullable();
                $table->boolean('excluded_from_bill')->default(false);
                $table->text('charge_reason')->nullable();
                $table->dateTime('confirmed_at')->nullable();
                $table->integer('created_by')->nullable();
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();

                $table->index(['id_visit', 'source_table', 'source_id', 'source_group_id'], 'billing_item_links_source_lookup_idx');
            });
        }

        if (! Schema::hasTable('billing_payments')) {
            Schema::create('billing_payments', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->bigIncrements('id');
                $table->integer('id_visit')->index('billing_payments_visit_idx');
                $table->integer('id_billing')->index('billing_payments_billing_idx');
                $table->integer('id_discount_record')->nullable();
                $table->string('payment_number', 50)->unique('billing_payments_number_unique');
                $table->string('receipt_number', 50)->unique('billing_payments_receipt_unique');
                $table->string('payment_method', 30);
                $table->integer('payment_method_code');
                $table->string('reference_number', 100)->nullable();
                $table->bigInteger('bill_total_snapshot');
                $table->bigInteger('remaining_before');
                $table->bigInteger('amount');
                $table->bigInteger('tendered_amount');
                $table->bigInteger('change_amount');
                $table->bigInteger('remaining_after');
                $table->dateTime('payment_date');
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('posted')->index('billing_payments_status_idx');
                $table->integer('id_user');
                $table->string('cashier_name', 255);
                $table->dateTime('reversed_at')->nullable();
                $table->integer('reversed_by')->nullable();
                $table->text('reversal_reason')->nullable();
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('billing_audit_logs')) {
            Schema::create('billing_audit_logs', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->bigIncrements('id');
                $table->integer('id_visit')->index('billing_audit_logs_visit_idx');
                $table->integer('id_billing')->nullable()->index('billing_audit_logs_billing_idx');
                $table->string('entity_type', 40);
                $table->bigInteger('entity_id')->nullable();
                $table->string('action', 50);
                $table->text('reason')->nullable();
                $table->longText('before_values')->nullable();
                $table->longText('after_values')->nullable();
                $table->integer('id_user')->nullable();
                $table->string('actor_name', 255)->nullable();
                $table->dateTime('created_at');
            });
        }

        if (! Schema::hasTable('billing_idempotencies')) {
            Schema::create('billing_idempotencies', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->bigIncrements('id');
                $table->integer('id_user');
                $table->string('scope', 40);
                $table->integer('id_visit');
                $table->char('key_hash', 64);
                $table->char('request_hash', 64);
                $table->longText('response_payload');
                $table->dateTime('created_at');

                $table->unique(['id_user', 'scope', 'id_visit', 'key_hash'], 'billing_idempotencies_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_idempotencies');
        Schema::dropIfExists('billing_audit_logs');
        Schema::dropIfExists('billing_payments');
        Schema::dropIfExists('billing_item_links');
        Schema::dropIfExists('billing_visit_states');
    }
};
