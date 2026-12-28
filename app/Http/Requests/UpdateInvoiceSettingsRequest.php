<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\InvoiceDesign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'invoice_design' => ['sometimes', 'required', Rule::enum(InvoiceDesign::class)],
            'company_logo' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
