<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The contacts and channels of a customer (ADR 7): phone, email, WhatsApp, Instagram. Not a login credential.
     * `value` is stored normalized (see ContactNormalizer). An identity is never deleted: it is retired, so the staff
     * still recognizes an old number.
     *
     * Postgres only:
     * - an active value belongs to one customer; a retired one may be reassigned later without conflict;
     * - at most one active primary contact per type per customer, and a retired contact is never primary.
     */
    public function up(): void
    {
        Schema::create('customer_identities', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_id')->index()->constrained('customers')->restrictOnDelete();
            $table->string('type');
            $table->string('value')->index();
            $table->string('source');
            $table->boolean('is_primary')->default(false);
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('retired_at')->nullable();
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('create unique index customer_identities_active_value_unique on customer_identities (type, value) where retired_at is null');
            DB::statement('create unique index customer_identities_primary_unique on customer_identities (customer_id, type) where is_primary and retired_at is null');
            DB::statement('alter table customer_identities add constraint customer_identities_retired_not_primary_check check (not (is_primary and retired_at is not null))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_identities');
    }
};
