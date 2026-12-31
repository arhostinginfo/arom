<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (29/12/2026) Client change list: planter size / colour / rate, plant ID / colour / category, sizes on the client's and
 * the return's rows, the client's point of contact (POC) on the Party master and the AMC contract, the operation manager
 * of a return, and the rights of the Sales and Purchase dashboards. Every column is empty (NULL) on existing records.
 */
return new class extends Migration
{
    /** table => [column => [length (null = amount), after]] */
    private const COLUMNS = [
        'amc_planters' => ['size' => [50, 'name'], 'colour' => [50, 'size'], 'rate' => [null, 'colour']],
        'amc_plants' => ['plant_code' => [50, 'name'], 'colour' => [50, 'size'], 'category' => [100, 'colour']],
        'amc_client_lines' => ['planter_size' => [50, 'amc_planter_id'], 'plant_size' => [50, 'amc_plant_id']],
        'amc_return_items' => ['planter_size' => [50, 'amc_planter_id']],
        'amc_contracts' => ['client_poc_name' => [150, 'amc_client_id'], 'client_poc_number' => [20, 'client_poc_name']],
        'parties' => ['client_poc_name' => [150, 'email'], 'client_poc_number' => [20, 'client_poc_name']],
    ];

    private const PERMISSIONS = ['sales-dashboard.view', 'purchase-dashboard.view'];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column => [$length, $after]) {
                if (! Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => ($length ? $t->string($column, $length) : $t->decimal($column, 15, 2))->nullable()->after($after));
                }
            }
        }
        if (! Schema::hasColumn('amc_returns', 'operation_manager_id')) {
            Schema::table('amc_returns', fn (Blueprint $t) => $t->foreignId('operation_manager_id')->nullable()->after('amc_type_id')->constrained('amc_employees')->restrictOnDelete());
        }
        foreach (self::PERMISSIONS as $name) {
            DB::table('permissions')->insertOrIgnore(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', self::PERMISSIONS)->delete();
        if (Schema::hasColumn('amc_returns', 'operation_manager_id')) {
            Schema::table('amc_returns', fn (Blueprint $t) => $t->dropConstrainedForeignId('operation_manager_id'));
        }
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_keys($columns)));
        }
    }
};
