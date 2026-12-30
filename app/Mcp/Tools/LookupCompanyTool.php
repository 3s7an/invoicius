<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Services\CompanyLookupService;
use App\Services\CompanyTaxLookupService;
use App\Services\RecipientService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('lookup-company')]
#[IsReadOnly]
#[Description('Finds a Slovak company with its DIČ and IČ DPH in public registers by company ID (IČO) or name, to prepare a new client. Saves nothing. Returns at most 10 companies; "total" says how many match. "client_id" means the user already has it as a client. If several match, ask the user which one. Show the details to the user and call create-recipient only after they agree. If "tax_checked" is false, the tax numbers were not fully checked; call this again with the "ico" of the chosen company. If it is true and "ic_dph" is null, no VAT ID was found, but a member of a VAT group can still have one. Ask the user in one question for the details that are null and for the e-mail, which the registers do not have; they may skip DIČ, IČ DPH and e-mail. Do not ask for the IBAN. Warn the user if the company is "terminated".')]
class LookupCompanyTool extends Tool
{
    private const LIMIT = 10;

    /** Tax numbers take several requests per company, so only the best matches get them. */
    private const TAX_LIMIT = 3;

    /** A slow register must not keep the web server busy. Then "tax_checked" stays false. */
    private const MAX_SECONDS = 15;

    public function handle(
        Request $request,
        CompanyLookupService $lookup,
        CompanyTaxLookupService $taxLookup,
        RecipientService $recipientService,
    ): Response|ResponseFactory {
        if (is_string($request->get('ico'))) {
            $request->merge(['ico' => preg_replace('/\s+/u', '', $request->get('ico'))]);
        }

        $validated = $request->validate([
            'ico' => ['nullable', 'required_without:name', 'string', 'regex:/^\d{6,8}$/'],
            'name' => ['nullable', 'string', 'min:3', 'max:255'],
        ], [
            'ico.regex' => 'The company ID (IČO) must have 6 to 8 digits.',
        ]);

        $deadline = now()->addSeconds(self::MAX_SECONDS);

        try {
            $companies = filled($validated['ico'] ?? null)
                ? $lookup->findByCompanyId($validated['ico'])
                : $this->bestMatchesFirst($lookup->findActiveByName($validated['name']), $validated['name']);
        } catch (HttpClientException $e) {
            Log::warning('The company register lookup failed.', ['error' => $e->getMessage()]);

            return Response::error('The company register is not available now. Try again later or ask the user for the details.');
        }

        $shown = array_slice($companies, 0, self::LIMIT);
        $clientIds = $recipientService->idsByCompanyId(
            (int) $request->user()->getAuthIdentifier(),
            array_values(array_filter(array_column($shown, 'ico'))),
        );

        return Response::structured([
            'total' => count($companies),
            'companies' => array_map(
                fn (array $company, int $position): array => [
                    ...$company,
                    ...($position < self::TAX_LIMIT && $company['ico'] !== null
                        ? $taxLookup->findByCompanyId($company['ico'], $deadline)
                        : CompanyTaxLookupService::NOT_CHECKED),
                    'client_id' => $clientIds[$company['ico']] ?? null,
                ],
                $shown,
                array_keys($shown),
            ),
        ]);
    }

    /**
     * @template T of array{company_name: string, ...}
     * @param list<T> $companies
     * @return list<T>
     */
    private function bestMatchesFirst(array $companies, string $name): array
    {
        $needle = Str::lower(Str::ascii($name));

        return array_values(collect($companies)
            ->sortBy(fn (array $company): int => str_starts_with(Str::lower(Str::ascii($company['company_name'])), $needle) ? 0 : 1)
            ->all());
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'ico' => $schema->string()->description('Company ID (IČO). More reliable than the name.'),
            'name' => $schema->string()->description('Company name or its part, at least 3 characters. Used only without "ico".'),
        ];
    }
}
