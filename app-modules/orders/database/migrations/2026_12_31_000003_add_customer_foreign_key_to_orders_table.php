<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The constraint the orders table could not have when it was created, because `customers` came later. Customers are
     * soft deleted, so the restrict never fires in practice. Postgres only, like the CHECKs: SQLite would rebuild the table.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('orders', static function (Blueprint $table): void {
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('orders', static function (Blueprint $table): void {
            $table->dropForeign(['customer_id']);
        });
    }
};
