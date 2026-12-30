<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The header of a receipt or a count posted from the panel: the ledger lines of that post reference it (ADR 2,
     * decided 2026-12-20). Its id is generated when the form opens, so a double submit is recognized and recorded once.
     * Append-only, like the ledger: only `created_at`.
     */
    public function up(): void
    {
        Schema::create('stock_operations', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('document')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_operations');
    }
};
