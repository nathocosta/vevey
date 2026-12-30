<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per refund of a payment, partial or full (decided 2026-12-20): how much, why, who asked and what the
     * provider says about it. A refund made at the provider outside the system shows up here too, with no user, when
     * the payment is next synchronised. A refund whose request got no answer stays pending, keeping its amount, and is
     * sent again with the same id at `next_attempt_at` when the provider is idempotent (`attempts` counts the sends). On
     * Postgres a CHECK keeps the amount positive.
     */
    public function up(): void
    {
        Schema::create('payment_refunds', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained('payments')->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('status');
            $table->string('provider_refund_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('refunded_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestampTz('next_attempt_at')->nullable();
            $table->timestampsTz();

            $table->unique(['payment_id', 'provider_refund_id']);
            $table->index(['status', 'next_attempt_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table payment_refunds add constraint payment_refunds_amount_check check (amount_cents > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
    }
};
