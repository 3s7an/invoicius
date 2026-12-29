<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Http\Requests\StoreRecipientRequest;
use App\Models\Recipient;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * Details of a client shared by the tools that create and update clients.
 */
class RecipientFields
{
    public const ALL = ['company_name', 'name', 'street', 'street_num', 'city', 'zip', 'state', 'ico', 'dic', 'ic_dph', 'iban', 'email'];

    public const MESSAGES = [
        'state.regex' => 'The state must be a two-letter country code, for example SK.',
    ];

    /** Written with spaces by people, but not a part of the number. */
    private const WITHOUT_SPACES = ['ico', 'dic', 'ic_dph', 'iban'];

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            ...(new StoreRecipientRequest)->rules(),
            // Clients allow 50 characters, but invoices have room for 20 only.
            'ico' => ['nullable', 'string', 'max:20'],
            'dic' => ['nullable', 'string', 'max:20'],
            'ic_dph' => ['nullable', 'string', 'max:20'],
            // The forms in the app offer countries by their code.
            'state' => ['required', 'string', 'regex:/^[A-Z]{2}$/'],
        ];
    }

    /**
     * Web forms get this from the middleware, tools do not.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        foreach ($input as $field => $value) {
            if (! is_string($value)) {
                continue;
            }

            $value = in_array($field, self::WITHOUT_SPACES, true)
                ? (string) preg_replace('/\s+/u', '', $value)
                : trim($value);

            $input[$field] = $value === '' ? null : $value;
        }

        return $input;
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Recipient $recipient): array
    {
        return ['id' => $recipient->id, ...$recipient->only(self::ALL)];
    }

    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'company_name' => $schema->string()->description('Company name. Required if "name" is missing.'),
            'name' => $schema->string()->description('Name of the person. Required if "company_name" is missing.'),
            'street' => $schema->string()->description('Street without the number. Use the name of the village if it has no streets.'),
            'street_num' => $schema->string()->description('House number, for example 28 or 12/A.'),
            'city' => $schema->string(),
            'zip' => $schema->string()->description('Postal code.'),
            'state' => $schema->string()->description('Two-letter country code, for example SK or CZ.'),
            'ico' => $schema->string()->description('Company ID (IČO).'),
            'dic' => $schema->string()->description('Tax ID (DIČ).'),
            'ic_dph' => $schema->string()->description('VAT ID (IČ DPH), for example SK2020273893.'),
            'iban' => $schema->string()->description('Bank account of the client.'),
            'email' => $schema->string(),
        ];
    }
}
