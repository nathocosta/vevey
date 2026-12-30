<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock held for an order between checkout and payment (ADR 2). Never touches the ledger: the payment turns it into
     * a sale (fulfilled), a cancellation or the expiry frees it (released). Expiry is lazy: an active reservation past
     * `expires_at` no longer holds stock, and a scheduled job only tidies the status up.
     * Postgres only: CHECKs on the quantity and on `resolved_at` following the status, and a partial unique so an order
     * holds at most one active reservation per product.
     */
    public function up(): void
    {
        Schema::create('stock_reservations', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->integer('qty');
            $table->string('status');
            $table->timestampTz('expires_at');
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->index('order_id');
            $table->index(['status', 'expires_at']);
            $table->index(['product_id', 'status', 'expires_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table stock_reservations add constraint stock_reservations_qty_check check (qty > 0)');
            DB::statement("alter table stock_reservations add constraint stock_reservations_resolved_at_check check ((status = 'active') = (resolved_at is null))");
            DB::statement("create unique index stock_reservations_active_unique on stock_reservations (order_id, product_id) where status = 'active'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
    }
};
