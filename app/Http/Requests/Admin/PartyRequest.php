<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Crm\ProspectRequest;
use App\Models\Party;
use App\Services\PageSetupService;
use App\Support\Gst;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add / edit a party (Party master). Always mandatory: Name, Type, Status; Billing address mandatory by default
 * (S4); the rest as set in Admin › Page setup. The same rules check each row of a party import.
 * The GST no is checked for its format; its first two digits are the state that decides CGST + SGST or IGST.
 */
class PartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('party') ? 'masters.edit' : 'masters.add');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalise($this->all()));
    }

    public function rules(): array
    {
        return self::fieldRules($this->route('party')?->id);
    }

    public function messages(): array
    {
        return self::fieldMessages();
    }

    public function attributes(): array
    {
        return self::fieldAttributes();
    }

    public static function normalise(array $data): array
    {
        $out = [];
        foreach (['name', 'gstin', 'billing_address', 'shipping_address', 'payment_terms', 'client_poc_name', 'client_poc_number'] as $f) {
            if (array_key_exists($f, $data)) {
                $v = trim((string) $data[$f]);
                $out[$f] = $f === 'gstin' ? (strtoupper(preg_replace('/\s+/', '', $v)) ?: null) : ($v === '' ? null : $v);
            }
        }
        if (array_key_exists('email', $data)) {
            $out['email'] = mb_strtolower(trim((string) $data['email'])) ?: null;
        }
        if (array_key_exists('opening_balance', $data)) {
            $out['opening_balance'] = str_replace([',', ' '], '', (string) $data['opening_balance']) ?: null;
        }
        foreach (['type', 'status', 'opening_balance_type'] as $f) {
            if (isset($data[$f]) && is_string($data[$f]) && $data[$f] !== '') {
                $out[$f] = $f === 'opening_balance_type' ? strtoupper(trim($data[$f])) : ucfirst(strtolower(trim($data[$f])));
            }
        }

        return $out;
    }

    public static function fieldRules(?int $id): array
    {
        return app(PageSetupService::class)->rules('party', [
            'name' => ['required', 'string', 'max:150'],
            'gstin' => ['nullable', 'regex:'.Gst::GSTIN, Rule::unique('parties', 'gstin')->ignore($id)],
            'type' => ['required', Rule::in(Party::TYPES)],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'payment_terms' => ['nullable', 'string', 'max:100'],
            // (02/12/2026) where the tax invoice page's Email button sends the invoice by default
            'email' => ['nullable', 'email', 'max:191'],
            // (29/12/2026) the client's point of contact
            'client_poc_name' => ['nullable', 'string', 'max:150'],
            'client_poc_number' => ['nullable', 'regex:'.ProspectRequest::PHONE],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'opening_balance_type' => ['nullable', Rule::in(['DR', 'CR'])],
            'currency_id' => ['nullable', 'integer', Rule::exists('currencies', 'id')],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);
    }

    public static function fieldMessages(): array
    {
        return [
            'gstin.regex' => 'Enter a 15 character GST no, for example 27AAACK1234F1Z5.',
            'gstin.unique' => 'Another party has this GST no (a deleted party keeps its GST no).',
            'client_poc_number.regex' => 'Enter a phone number of 6 to 20 digits, for example +91 98220 00001.',
            'type.in' => 'Choose Customer, Supplier or Both.',
            'opening_balance.numeric' => 'Enter the opening balance as a number.',
        ];
    }

    public static function fieldAttributes(): array
    {
        return ['gstin' => 'GST no', 'billing_address' => 'billing address', 'shipping_address' => 'shipping address', 'payment_terms' => 'payment terms', 'email' => 'email',
            'client_poc_name' => 'Client POC Name', 'client_poc_number' => 'Client POC Number',
            'opening_balance' => 'opening balance', 'opening_balance_type' => 'DR / CR', 'currency_id' => 'currency'];
    }
}
