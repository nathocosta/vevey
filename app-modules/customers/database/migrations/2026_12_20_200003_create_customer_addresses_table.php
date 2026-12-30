<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Addresses a customer saved for later orders. The order keeps its own snapshot of the shipping address (ADR 4), so
     * no order points here and an address can be deleted for good. Same fields as the order's `shipping_*` snapshot.
     *
     * Postgres only: at most one default address per customer, the zip code as 8 digits and the state as a Brazilian UF
     * (the same rules as AddressNormalizer).
     */
    public function up(): void
    {
        Schema::create('customer_addresses', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('customer_id')->index()->constrained('customers')->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->string('zip_code', 8);
            $table->string('street');
            $table->string('number');
            $table->string('complement')->nullable();
            $table->string('district');
            $table->string('city');
            $table->string('state', 2);
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('create unique index customer_addresses_default_unique on customer_addresses (customer_id) where is_default');
            DB::statement("alter table customer_addresses add constraint customer_addresses_zip_code_check check (zip_code ~ '^[0-9]{8}$')");
            DB::statement("alter table customer_addresses add constraint customer_addresses_state_check check (state in ('AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
