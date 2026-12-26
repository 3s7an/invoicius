<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasAutomatizationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAutomatizationRequest extends FormRequest
{
    use HasAutomatizationRules;

    public function rules(): array
    {
        return [
            'type' => ['required', ...$this->typeRules()],
            'date_trigger' => [Rule::requiredIf(! $this->automatizationType()?->usesDailySchedule()), 'nullable', 'date', 'after_or_equal:today'],
            ...$this->automatizationRules(),
        ];
    }
}
