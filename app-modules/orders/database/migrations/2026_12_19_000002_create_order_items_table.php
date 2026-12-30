<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An order line with a snapshot of what was sold (ADR 3): SKU, name and prices are copied at the time of the sale.
     * `product_id` only links back to the catalog; products are soft deleted, so the restrict never fires in practice.
     * On Postgres a CHECK keeps the quantity positive and the line total consistent.
     */
    public function up(): void
    {
        Schema::create('order_items', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->string('sku');
            $table->string('name');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->jsonb('product_snapshot')->nullable();
            $table->timestampsTz();

            $table->index('order_id');
            $table->index('product_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table order_items add constraint order_items_totals_check check (quantity > 0 and discount_cents <= unit_price_cents * quantity and total_cents = unit_price_cents * quantity - discount_cents)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
