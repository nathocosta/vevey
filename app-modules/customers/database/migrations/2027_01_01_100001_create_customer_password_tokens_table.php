<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The links that let a customer set the store password (ADR 7), in the format of Laravel's password broker. Apart from
     * the staff's, because the same email may be of a customer and of someone in the team.
     */
    public function up(): void
    {
        Schema::create('customer_password_tokens', static function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_tokens');
    }
};
