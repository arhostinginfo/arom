<?php

namespace App\Services\Amc;

use App\Http\Requests\Amc\AmcContractRequest;
use App\Models\Amc\AmcClient;
use App\Models\Amc\AmcContract;
use App\Models\Amc\AmcEmployee;
use App\Models\Amc\AmcType;
use App\Models\User;
use App\Support\Dates;
use Illuminate\Support\Facades\Validator;

/**
 * AMC Tracker import (29/12/2026): one CSV row per contract, checked with the rules of the page (AmcContractRequest).
 * A right row is added even when others fail; each failed row is reported with its row number and reasons. A contract
 * already there (same customer, AMC type, start date and end date), also one added by an earlier row of the file, is
 * skipped and never changed, so a corrected file can be imported again as a whole.
 */
class AmcContractImport
{
    /** Field => column title, in the order of the page. */
    public const COLUMNS = [
        'client' => 'Customer',
        'client_poc_name' => 'Client POC Name',
        'client_poc_number' => 'Client POC Number',
        'start_date' => 'AMC start date',
        'end_date' => 'AMC end date',
        'type' => 'AMC type',
        'billing_cycle' => 'Billing cycle',
        'amount' => 'AMC amount',
        'status' => 'AMC status',
        'visit_plan' => 'Visit plan',
        'operation_manager' => 'Operation manager',
        'gardener' => 'Gardener',
    ];

    /** Columns the file must have (their cells are mandatory on the page too). */
    public const REQUIRED = ['Customer', 'AMC start date', 'AMC end date', 'AMC type', 'Billing cycle', 'AMC amount', 'AMC status'];

    public const SAMPLE = [
        ['Smart Work', 'Rahul Patil', '+91 98220 00001', '01/04/2026', '31/03/2027', 'Indoor maintenance', 'Monthly', '12000', 'Active', 'Weekly visit every Monday', '', ''],
        ['Rich Next', '', '', '01/07/2026', '30/06/2027', 'Outdoor maintenance', 'Quarterly', '45000.50', 'Active', '', '', ''],
    ];

    public function __construct(private readonly AmcContractService $contracts)
    {
    }

    /** @return array{total: int, added: int, failed: list<array{row: int, customer: ?string, reasons: list<string>}>, skipped: list<array{row: int, customer: ?string, reason: string}>} */
    public function run(array $rows, User $actor): array
    {
        $key = fn ($v) => mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $v)));
        $clients = AmcClient::query()->get(['id', 'name'])->keyBy(fn ($c) => $key($c->name));
        $types = AmcType::query()->where('is_active', true)->get(['id', 'name'])->keyBy(fn ($t) => $key($t->name));
        $people = AmcEmployee::active()->get(['id', 'name', 'code', 'role']);
        $request = new AmcContractRequest();
        $out = ['total' => count($rows), 'added' => 0, 'failed' => [], 'skipped' => []];

        foreach ($rows as $row) {
            $cell = fn (string $f) => ($v = preg_replace('/\s+/', ' ', trim((string) ($row[mb_strtolower(self::COLUMNS[$f])] ?? '')))) === '' ? null : $v;
            $reasons = [];
            $bad = [];
            // A name that is not found is reported once here, not again by the field's own rule.
            $fail = function (string $field, string $msg) use (&$reasons, &$bad) {
                $reasons[] = $msg;
                $bad[] = $field;

                return null;
            };
            $find = fn (string $f, string $field, $list, string $where) => ($v = $cell($f)) === null ? null
                : ($list->get($key($v))?->id ?? $fail($field, self::COLUMNS[$f].' "'.$v.'" is not in the '.$where.'.'));
            $person = function (string $f, string $field, string $role) use ($cell, $people, $key, $fail) {
                if (($v = $cell($f)) === null) {
                    return null;
                }
                $of = $people->where('role', $role);
                // by code, "name (code)" as the page shows it, or name (names do not repeat in the master)
                $found = $of->first(fn ($e) => $key($e->code) === $key($v)) ?? $of->first(fn ($e) => in_array($key($v), [$key($e->name), $key($e->label())], true));

                return $found?->id ?? $fail($field, self::COLUMNS[$f].' "'.$v.'" is not an active AMC employee whose role is '.$role.'.');
            };
            // "monthly" or "ACTIVE" is taken as the page's own word; anything else is left for the rules to refuse.
            $word = fn (string $f, array $list) => collect($list)->first(fn ($o) => $key($o) === $key($cell($f))) ?? $cell($f);

            $data = AmcContractRequest::normalise([
                'amc_client_id' => $find('client', 'amc_client_id', $clients, 'AMC Client Inventory'),
                'client_poc_name' => $cell('client_poc_name'),
                'client_poc_number' => $cell('client_poc_number'),
                'amc_type_id' => $find('type', 'amc_type_id', $types, 'AMC type master (active types)'),
                'start_date' => $cell('start_date'),
                'end_date' => $cell('end_date'),
                'billing_cycle' => $word('billing_cycle', config('amc.billing_cycles')),
                'amount' => $cell('amount'),
                'status' => $word('status', [AmcContract::ACTIVE, AmcContract::INACTIVE]),
                'visit_plan' => $cell('visit_plan'),
                'operation_manager_id' => $person('operation_manager', 'operation_manager_id', AmcEmployee::OPERATION_MANAGER),
                'gardener_id' => $person('gardener', 'gardener_id', AmcEmployee::GARDENER),
            ]);
            $v = Validator::make($data, $request->rules(), $request->messages(), $request->attributes() + [
                'start_date' => 'AMC start date', 'end_date' => 'AMC end date', 'billing_cycle' => 'billing cycle', 'status' => 'AMC status']);
            foreach ($v->errors()->messages() as $field => $messages) {
                if (! in_array($field, $bad, true)) {
                    // the page shows the date message under its own box; here it names the column
                    $reasons[] = str_ends_with($field, '_date') && $data[$field] !== null
                        ? self::COLUMNS[$field].' "'.$data[$field].'" is not a valid date: use dd/mm/yyyy.' : $messages[0];
                }
            }
            if (! $v->errors()->hasAny(['start_date', 'end_date']) && ($msg = AmcContractRequest::dateError($data['start_date'], $data['end_date']))) {
                $reasons[] = $msg;
            }
            if ($reasons) {
                $out['failed'][] = ['row' => $row['_row'], 'customer' => $cell('client'), 'reasons' => $reasons];

                continue;
            }

            $d = $v->validated();
            $d['start_date'] = Dates::toDb($d['start_date']);
            $d['end_date'] = Dates::toDb($d['end_date']);
            $same = AmcContract::where('amc_client_id', $d['amc_client_id'])->where('amc_type_id', $d['amc_type_id'])
                ->whereDate('start_date', $d['start_date'])->whereDate('end_date', $d['end_date'])->orderBy('id')->first();
            if ($same) {
                $out['skipped'][] = ['row' => $row['_row'], 'customer' => $cell('client'), 'reason' => 'Already there as '.$same->number().'; not changed.'];

                continue;
            }
            $this->contracts->save(null, $d, $actor);
            $out['added']++;
        }

        return $out;
    }
}
