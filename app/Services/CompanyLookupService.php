<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Finds Slovak companies in the public Register of Legal Entities (RPO) of the Statistical Office.
 * It rejects parallel requests, so callers have to expect Illuminate\Http\Client\HttpClientException.
 *
 * @phpstan-type Company array{company_name: string, ico: ?string, street: ?string, street_num: ?string, city: ?string, zip: ?string, state: ?string, terminated: bool}
 */
class CompanyLookupService
{
    private const URL = 'https://api.statistics.sk/rpo/v1/search';

    private const SLOVAKIA = '703';

    /**
     * Also returns a closed company, marked as terminated.
     *
     * @return list<Company>
     */
    public function findByCompanyId(string $companyId): array
    {
        return $this->search(['identifier' => str_pad($companyId, 8, '0', STR_PAD_LEFT)]);
    }

    /**
     * @return list<Company>
     */
    public function findActiveByName(string $name): array
    {
        return $this->search(['fullName' => $name, 'onlyActive' => 'true']);
    }

    /**
     * @param array<string, string> $query
     * @return list<Company>
     */
    private function search(array $query): array
    {
        $cacheKey = 'company-lookup:' . md5((string) json_encode($query));
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $results = Http::acceptJson()
            ->withOptions(['verify' => config('invoicius.company_register_ca_bundle') ?: true])
            ->connectTimeout(3)
            ->timeout(8)
            ->get(self::URL, $query)
            ->throw()
            ->json('results');

        $companies = array_map($this->company(...), array_values($results ?? []));

        // A company that is not there yet can be added any time.
        if ($companies !== []) {
            Cache::put($cacheKey, $companies, now()->addDay());
        }

        return $companies;
    }

    /**
     * @param array<string, mixed> $result
     * @return Company
     */
    private function company(array $result): array
    {
        $address = $this->current($result['addresses'] ?? []);
        $city = $address['municipality']['value'] ?? null;
        $zip = $address['postalCodes'][0] ?? null;

        return [
            'company_name' => $this->current($result['fullNames'] ?? [])['value'] ?? '',
            'ico' => $this->current($result['identifiers'] ?? [])['value'] ?? null,
            // Villages without streets have only house numbers.
            'street' => $address['street'] ?? $city,
            'street_num' => $this->houseNumber($address),
            'city' => $city,
            'zip' => preg_match('/^\d{5}$/', (string) $zip) ? $zip : null,
            'state' => ($address['country']['code'] ?? null) === self::SLOVAKIA ? 'SK' : null,
            'terminated' => isset($result['termination']),
        ];
    }

    /**
     * The register keeps former names and addresses too; those have an end date.
     *
     * @param list<array<string, mixed>> $history
     * @return array<string, mixed>
     */
    private function current(array $history): array
    {
        return collect($history)->first(fn (array $entry): bool => ! isset($entry['validTo']))
            ?? collect($history)->sortByDesc('validTo')->first()
            ?? [];
    }

    /**
     * @param array<string, mixed> $address
     */
    private function houseNumber(array $address): ?string
    {
        // A missing number is 0 in the register.
        $numbers = array_filter([$address['regNumber'] ?? null, $address['buildingNumber'] ?? null]);

        return $numbers === [] ? null : implode('/', $numbers);
    }
}
