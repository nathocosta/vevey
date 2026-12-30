<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every webhook a provider sent (ADR 1): `raw_body` and `headers` exactly as they arrived, so the signature can be
     * checked again in an audit, and `payload`, what was read from it. The unique `(provider, event_id)` is the idempotency key: a repeated
     * notice stops at the insert. A notice only triggers a query to the provider and never sets a status by itself.
     * `payment_id` stays null when the charge it talks about is not found; `processed_at` null means still to process.
     */
    public function up(): void
    {
        Schema::create('payment_events', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->nullable()->constrained('payments')->restrictOnDelete();
            $table->string('provider');
            $table->string('event_id');
            $table->string('provider_charge_id')->index();
            $table->string('type');
            $table->jsonb('payload');
            $table->text('raw_body');
            $table->jsonb('headers');
            $table->timestampTz('processed_at')->nullable();
            $table->timestampsTz();

            $table->index('payment_id');
            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};
