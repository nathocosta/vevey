<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The person behind the orders (ADR 7). Contacts live in `customer_identities`; `email` and `password` are the store
     * login (guard `customers`) and both are nullable, so a WhatsApp customer exists without an account and activates it
     * later. Soft deleted: orders keep pointing at the customer.
     *
     * Postgres only: CPF and email are unique when present, including soft deleted customers (the staff restores the
     * customer instead of registering a duplicate), and a CHECK keeps the CPF as its 11 digits.
     */
    public function up(): void
    {
        Schema::create('customers', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('cpf', 11)->nullable();
            $table->string('email')->nullable();
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('create unique index customers_cpf_unique on customers (cpf) where cpf is not null');
            DB::statement('create unique index customers_email_unique on customers (email) where email is not null');
            DB::statement("alter table customers add constraint customers_cpf_check check (cpf ~ '^[0-9]{11}$')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
