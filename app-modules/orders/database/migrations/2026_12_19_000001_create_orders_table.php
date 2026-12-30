<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An order from any channel (ADR 4 and 5). Status split into payment, fulfillment and delivery method; the buyer and
     * the shipping address are snapshots, so a guest or WhatsApp order needs no account and a pickup has no address.
     * Totals are historical facts in integer cents (ADR 1), never recomputed from the current products.
     *
     * `customer_id` has no foreign key yet: the `customers` table does not exist when this runs. A later migration of
     * this module adds the constraint. On Postgres a CHECK keeps the totals consistent even outside the application.
     */
    public function up(): void
    {
        Schema::create('orders', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('number')->unique();
            $table->string('channel')->index();
            $table->string('payment_status')->index();
            $table->string('fulfillment_status')->index();
            $table->string('delivery_method');
            $table->uuid('customer_id')->nullable()->index();
            $table->foreignUuid('seller_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('shipping_zip_code', 8)->nullable();
            $table->string('shipping_street')->nullable();
            $table->string('shipping_number')->nullable();
            $table->string('shipping_complement')->nullable();
            $table->string('shipping_district')->nullable();
            $table->string('shipping_city')->nullable();
            $table->string('shipping_state', 2)->nullable();
            $table->string('shipping_method')->nullable();
            $table->string('tracking_code')->nullable();
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('shipping_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('shipped_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table orders add constraint orders_totals_check check (discount_cents <= subtotal_cents and total_cents = subtotal_cents - discount_cents + shipping_cents)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
