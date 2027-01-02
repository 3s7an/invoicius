<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatDecisionsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // More than the model can ask for in one answer.
            'decisions' => ['required', 'array', 'max:200'],
            'decisions.*.id' => ['required', 'string', 'max:191', 'distinct:strict'],
            'decisions.*.approved' => ['required', 'boolean'],
            'decisions.*.version' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function answers(): array
    {
        $answers = [];

        foreach ($this->validated('decisions') as $decision) {
            $answers[$decision['id']] = (bool) $decision['approved'];
        }

        return $answers;
    }

    /**
     * What the user saw on the cards.
     *
     * @return array<string, string>
     */
    public function versions(): array
    {
        $versions = [];

        foreach ($this->validated('decisions') as $decision) {
            $versions[$decision['id']] = (string) ($decision['version'] ?? '');
        }

        return $versions;
    }
}
