<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasAutomatizationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAutomatizationRequest extends FormRequest
{
    use HasAutomatizationRules;

    public function rules(): array
    {
        return [
            'type' => ['sometimes', ...$this->typeRules()],
            'date_trigger' => ['nullable', 'date'],
            ...$this->automatizationRules(),
        ];
    }
}
