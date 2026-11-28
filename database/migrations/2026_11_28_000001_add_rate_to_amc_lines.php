<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (28/11/2026) AMC Client Inventory: each entry keeps its own Rate (₹), typed on the page and pre-filled from the Plant
 * master. Existing entries keep NULL, which shows the Plant master's rate (as before). Return & Replace rows already
 * store their rate (amc_return_items.rate); it is now typed too, so nothing changes there.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('amc_client_lines', 'rate')) {
            Schema::table('amc_client_lines', function (Blueprint $t) {
                $t->decimal('rate', 12, 2)->nullable()->after('plant_qty');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('amc_client_lines', 'rate')) {
            Schema::table('amc_client_lines', fn (Blueprint $t) => $t->dropColumn('rate'));
        }
    }
};
