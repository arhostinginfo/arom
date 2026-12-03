<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** (02/12/2026) Party master: an email address, where the tax invoice page's Email button sends the invoice by default. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('parties', 'email')) {
            Schema::table('parties', fn (Blueprint $t) => $t->string('email', 191)->nullable()->after('payment_terms'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('parties', 'email')) {
            Schema::table('parties', fn (Blueprint $t) => $t->dropColumn('email'));
        }
    }
};
