<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The last order number used in each year (ADR 4, VV-2026-000123). A row and not a sequence, so the count starts over
     * every year and an order that is rolled back gives its number back.
     */
    public function up(): void
    {
        Schema::create('order_number_counters', static function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_number_counters');
    }
};
