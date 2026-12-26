<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Enums\AutomatizationType;
use App\Models\Automatization;
use Illuminate\Validation\Rule;

trait HasAutomatizationRules
{
    use ResolvesAutomatizationType;

    /**
     * Rules shared by the store and update requests.
     *
     * @return array<string, mixed>
     */
    protected function automatizationRules(): array
    {
        $isAutoGen = $this->automatizationType() === AutomatizationType::InvoiceAutoGen;

        return [
            'recipient_id' => [
                Rule::requiredIf($isAutoGen),
                Rule::excludeIf(! $isAutoGen),
                'nullable',
                'integer',
                Rule::exists('recipients', 'id')->where('user_id', $this->user()?->id),
            ],
            'is_active' => ['nullable', 'boolean'],
            'item_names' => [
                Rule::requiredIf($isAutoGen),
                Rule::excludeIf(! $isAutoGen),
                'nullable',
                'array',
                'min:1',
                'max:20',
            ],
            'item_names.*' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The overdue reminder is a single on/off switch, so a user can have only one.
     *
     * @return list<mixed>
     */
    protected function typeRules(): array
    {
        $rules = [Rule::enum(AutomatizationType::class)];

        if ($this->automatizationType() === AutomatizationType::InvoiceDueReminder) {
            $unique = Rule::unique('automatizations', 'type')
                ->where('user_id', $this->user()?->id)
                ->withoutTrashed();

            $automatization = $this->route('automatization');

            $rules[] = $automatization instanceof Automatization ? $unique->ignore($automatization) : $unique;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.unique' => __('messages.automatization_reminder_exists'),
        ];
    }
}
