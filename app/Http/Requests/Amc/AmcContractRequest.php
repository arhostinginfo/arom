<?php

namespace App\Http\Requests\Amc;

use App\Http\Requests\Crm\ProspectRequest;
use App\Models\Amc\AmcEmployee;
use App\Support\Dates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Add / edit a Customer PO / AMC contract. Dates dd/mm/yyyy, end date on or after the start date. The operation manager
 * and gardener must be active AMC employees of that role; one already on the contract may stay after a change in the master.
 * (29/12/2026) The import checks each row with the same rules (normalise, rules, dateError).
 */
class AmcContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('contract') ? 'amc-contract.edit' : 'amc-contract.add');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalise($this->only(['amount', 'visit_plan', 'client_poc_name', 'client_poc_number'])));
    }

    /** "1,250.50" or "₹ 120" is saved as an amount; empty texts as null. */
    public static function normalise(array $data): array
    {
        $text = fn ($f) => ($v = trim((string) ($data[$f] ?? ''))) === '' ? null : $v;

        return array_merge($data, [
            'amount' => ($a = str_replace([',', '₹', ' '], '', (string) ($data['amount'] ?? ''))) === '' ? null : $a,
            'visit_plan' => $text('visit_plan'), 'client_poc_name' => $text('client_poc_name'), 'client_poc_number' => $text('client_poc_number'),
        ]);
    }

    public function rules(): array
    {
        $c = $this->route('contract');
        $person = fn (string $role, ?int $keep) => Rule::exists('amc_employees', 'id')->where(fn ($q) => $q->where('role', $role)->where('status', 'Active')
            ->when($keep, fn ($k) => $k->orWhere('id', $keep)));

        return [
            'amc_client_id' => ['required', 'integer', Rule::exists('amc_clients', 'id')],
            // (29/12/2026) the client's point of contact, typed here
            'client_poc_name' => ['nullable', 'string', 'max:150'],
            'client_poc_number' => ['nullable', 'regex:'.ProspectRequest::PHONE],
            'amc_type_id' => ['required', 'integer', Rule::exists('amc_types', 'id')],
            'start_date' => ['required', 'date_format:d/m/Y'],
            'end_date' => ['required', 'date_format:d/m/Y'],
            'billing_cycle' => ['required', Rule::in(config('amc.billing_cycles'))],
            'visit_plan' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999999', 'decimal:0,2'],
            'operation_manager_id' => ['nullable', 'integer', $person(AmcEmployee::OPERATION_MANAGER, $c?->operation_manager_id)],
            'gardener_id' => ['nullable', 'integer', $person(AmcEmployee::GARDENER, $c?->gardener_id)],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['start_date', 'end_date'])) {
                return;
            }
            if ($msg = self::dateError($this->input('start_date'), $this->input('end_date'))) {
                $v->errors()->add('end_date', $msg);
            }
        }];
    }

    /** Both as valid dd/mm/yyyy dates. */
    public static function dateError(string $start, string $end): ?string
    {
        return Dates::toDb($end) < Dates::toDb($start) ? 'The end date must be on or after the start date.' : null;
    }

    /** Validated values with the dates as Y-m-d for the database. */
    public function forDb(): array
    {
        $d = $this->validated();
        $d['start_date'] = Dates::toDb($d['start_date']);
        $d['end_date'] = Dates::toDb($d['end_date']);

        return $d;
    }

    public function messages(): array
    {
        return [
            '*.date_format' => 'Enter the date as dd/mm/yyyy.',
            'client_poc_number.regex' => 'Enter the Client POC Number as a phone number of 6 to 20 digits, for example +91 98220 00001.',
            'operation_manager_id.exists' => 'Choose an active AMC employee whose role is Operation Manager.',
            'gardener_id.exists' => 'Choose an active AMC employee whose role is Gardener.',
            'amount.decimal' => 'The AMC amount can have at most 2 decimals.',
        ];
    }

    public function attributes(): array
    {
        return ['amc_client_id' => 'customer', 'amc_type_id' => 'AMC type', 'amount' => 'AMC amount', 'visit_plan' => 'visit plan', 'client_poc_name' => 'Client POC Name', 'client_poc_number' => 'Client POC Number'];
    }
}
