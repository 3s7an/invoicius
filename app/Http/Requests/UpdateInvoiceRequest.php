<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;
        $invoiceId = $this->route('invoice')?->id;

        return [
            'number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('invoices', 'number')->where('user_id', $userId)->ignore($invoiceId),
            ],
            'variable_symbol' => ['required', 'digits_between:1,10'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'issuer' => ['required', 'array'],
            'issuer.name' => ['required', 'string', 'max:255'],
            'recipient_id' => ['nullable', 'integer', Rule::exists('recipients', 'id')->where('user_id', $userId)],
            'recipient' => ['required', 'array'],
            'recipient.recipient_name' => ['required', 'string', 'max:255'],
            'recipient.recipient_street' => ['nullable', 'string', 'max:255'],
            'recipient.recipient_street_num' => ['nullable', 'string', 'max:50'],
            'recipient.recipient_city' => ['nullable', 'string', 'max:255'],
            'recipient.recipient_zip' => ['nullable', 'string', 'max:20'],
            'recipient.recipient_state' => ['nullable', 'string', 'max:255'],
            'recipient.recipient_ico' => ['nullable', 'string', 'max:20'],
            'recipient.recipient_dic' => ['nullable', 'string', 'max:20'],
            'recipient.recipient_ic_dph' => ['nullable', 'string', 'max:20'],
            'recipient.recipient_iban' => ['nullable', 'string', 'max:34'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.vat_type_id' => ['nullable', 'integer', 'exists:vat_types,id'],
        ];
    }
}
