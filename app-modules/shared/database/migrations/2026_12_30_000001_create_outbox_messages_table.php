<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Domain events between modules (ADR 10), each written in the transaction of the change it announces and delivered
     * later by the relay. `published_at` null means pending. Rows are never deleted: the partial index covers only the
     * pending ones, so the relay stays fast however large the table gets.
     */
    public function up(): void
    {
        Schema::create('outbox_messages', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->unsignedSmallInteger('version');
            $table->jsonb('payload');
            $table->timestampTz('occurred_at');
            $table->timestampTz('published_at')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('next_attempt_at');
            $table->text('last_error')->nullable();
        });

        DB::statement('create index outbox_messages_pending_index on outbox_messages (next_attempt_at, id) where published_at is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
    }
};
