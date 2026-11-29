<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (29/11/2026) Tax invoice PDF "Bill from" box, set up in Admin > Masters > Company: its own name, address and GSTIN.
 * Each one left blank prints the company's own (so existing data prints as before).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'bill_from_name')) {
            Schema::table('companies', function (Blueprint $t) {
                $t->string('bill_from_name', 150)->nullable()->after('email');
                $t->text('bill_from_address')->nullable()->after('bill_from_name');
                $t->string('bill_from_gstin', 15)->nullable()->after('bill_from_address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'bill_from_name')) {
            Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['bill_from_name', 'bill_from_address', 'bill_from_gstin']));
        }
    }
};
