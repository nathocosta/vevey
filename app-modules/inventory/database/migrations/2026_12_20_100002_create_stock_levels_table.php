<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cached balance, one row per product (ADR 2): `on_hand` = SUM(stock_movements.qty), written only by the inventory
     * Actions, under a lock, in the same transaction as the ledger line. No CHECK `on_hand >= 0`: a counter sale may take
     * it negative (ADR 5). The row is also the lock every stock change of the product takes.
     * What is reserved is not stored: it depends on the clock, so StockAvailability works it out when it is read
     * (decided 2026-12-20). Postgres only: a CHECK keeps `reorder_point` from going negative.
     */
    public function up(): void
    {
        Schema::create('stock_levels', static function (Blueprint $table): void {
            $table->foreignUuid('product_id')->primary()->constrained('products')->restrictOnDelete();
            $table->integer('on_hand')->default(0);
            $table->integer('reorder_point')->nullable();
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table stock_levels add constraint stock_levels_reorder_point_check check (reorder_point is null or reorder_point >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_levels');
    }
};
