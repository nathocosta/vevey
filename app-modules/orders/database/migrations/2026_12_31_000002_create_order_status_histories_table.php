<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every change of an order's payment or fulfillment status and who made it (ADR 4, RNF011). Written by the
     * application, never by a trigger, and never changed. `user_id` is null when nobody on the staff did it: the
     * customer's checkout or a payment notice.
     */
    public function up(): void
    {
        Schema::create('order_status_histories', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('kind');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestampTz('created_at');

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
