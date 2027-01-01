<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the order's units left the stock. A paid order without it was confirmed after its reservation expired (ADR 2):
     * nobody prepares it until the owner decides to deliver or refund.
     */
    public function up(): void
    {
        Schema::table('orders', static function (Blueprint $table): void {
            $table->timestampTz('stock_taken_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', static function (Blueprint $table): void {
            $table->dropColumn('stock_taken_at');
        });
    }
};
