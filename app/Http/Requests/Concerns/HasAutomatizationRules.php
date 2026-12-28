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
            'items' => [
                Rule::requiredIf($isAutoGen),
                Rule::excludeIf(! $isAutoGen),
                'nullable',
                'array',
                'min:1',
                'max:20',
            ],
            'items.*' => [Rule::excludeIf(! $isAutoGen), 'array'],
            'items.*.name' => [Rule::excludeIf(! $isAutoGen), 'required', 'string', 'max:255'],
            'items.*.quantity' => [Rule::excludeIf(! $isAutoGen), 'required', 'numeric', 'min:0', 'max:9999999'],
            'items.*.unit' => [Rule::excludeIf(! $isAutoGen), 'required', 'string', 'max:20'],
            'items.*.unit_price' => [Rule::excludeIf(! $isAutoGen), 'required', 'numeric', 'min:0', 'max:9999999'],
            'items.*.vat_type_id' => [Rule::excludeIf(! $isAutoGen), 'nullable', 'integer', 'exists:vat_types,id'],
        ];
    }

    /**
     * The report and the overdue reminder cover all invoices, so a second one would only send the same e-mail twice.
     *
     * @return list<mixed>
     */
    protected function typeRules(): array
    {
        $rules = [Rule::enum(AutomatizationType::class)];

        if (in_array($this->automatizationType(), [AutomatizationType::InvoiceDueReminder, AutomatizationType::InvoiceReport], true)) {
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
            'type.unique' => $this->automatizationType() === AutomatizationType::InvoiceReport
                ? __('messages.automatization_report_exists')
                : __('messages.automatization_reminder_exists'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.name' => __('automatization.item_attributes.name'),
            'items.*.quantity' => __('automatization.item_attributes.quantity'),
            'items.*.unit' => __('automatization.item_attributes.unit'),
            'items.*.unit_price' => __('automatization.item_attributes.unit_price'),
        ];
    }
}
