<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A charge of an order (ADR 1): one order has many, because a Pix expires and another is generated, a declined card
     * is tried again and a refund can be partial. The status is only ever written from what the provider answers to a
     * query (golden rule), except for a manual payment at the counter, which has no provider.
     *
     * The row is written before the provider is called (decided 2026-12-30), so a charge with no answer yet is pending
     * with no provider id; a charge the provider refused, or one never answered and closed past its deadline (failed or
     * expired), may also have none. `cancel_requested_at` records that the
     * order asked to cancel a charge, so one with no answer is cancelled as soon as it opens. The provider's id is unique per provider,
     * not globally. On Postgres CHECKs keep the amount positive, demand a provider id from every provider but `manual`
     * once a charge is paid, refunded or cancelled, and a payment date on every paid or refunded charge.
     */
    public function up(): void
    {
        Schema::create('payments', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('method');
            $table->string('provider');
            $table->string('provider_id')->nullable();
            $table->string('status');
            $table->text('pix_code')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('cancel_requested_at')->nullable();
            $table->timestampsTz();

            $table->index('order_id');
            $table->unique(['provider', 'provider_id']);
            $table->index(['status', 'expires_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table payments add constraint payments_amount_check check (amount_cents > 0)');
            DB::statement("alter table payments add constraint payments_provider_id_check check (provider = 'manual' or provider_id is not null or status in ('pending', 'failed', 'expired'))");
            DB::statement("alter table payments add constraint payments_paid_at_check check (status not in ('paid', 'partially_refunded', 'refunded') or paid_at is not null)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
