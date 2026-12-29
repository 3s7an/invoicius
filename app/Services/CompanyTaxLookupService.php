<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Finds tax numbers of Slovak companies: DIČ in the Register of Financial Statements, IČ DPH in the EU system VIES.
 *
 * @phpstan-type TaxNumbers array{dic: ?string, ic_dph: ?string, tax_checked: bool}
 */
class CompanyTaxLookupService
{
    /** "tax_checked" is false until both sources have answered. */
    public const NOT_CHECKED = ['dic' => null, 'ic_dph' => null, 'tax_checked' => false];

    private const STATEMENTS_URL = 'https://www.registeruz.sk/cruz-public/api';

    private const VIES_URL = 'https://ec.europa.eu/taxation_customs/vies/rest-api/ms/SK/vat';

    /** One company can have several records, usually deleted duplicates. */
    private const MAX_RECORDS = 5;

    private const TIMEOUT = 5;

    /**
     * Never throws when a source is unavailable or the deadline passes; returns what was found until then.
     *
     * @return TaxNumbers
     */
    public function findByCompanyId(string $companyId, ?CarbonInterface $deadline = null): array
    {
        $companyId = str_pad($companyId, 8, '0', STR_PAD_LEFT);
        $cacheKey = 'company-tax-lookup:' . $companyId;
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $numbers = $this->lookUp($companyId, $deadline);

        if ($numbers['tax_checked']) {
            Cache::put($cacheKey, $numbers, now()->addDay());
        }

        return $numbers;
    }

    /**
     * @return TaxNumbers
     */
    private function lookUp(string $companyId, ?CarbonInterface $deadline): array
    {
        $numbers = self::NOT_CHECKED;

        try {
            $numbers['dic'] = $this->taxId($companyId, $deadline);

            if ($numbers['dic'] !== null) {
                $valid = $this->isValidVatId($numbers['dic'], $deadline);

                if ($valid === null) {
                    return $numbers;
                }

                $numbers['ic_dph'] = $valid ? 'SK'.$numbers['dic'] : null;
            }

            $numbers['tax_checked'] = true;
        } catch (HttpClientException $e) {
            Log::warning('The company tax numbers lookup failed.', ['error' => $e->getMessage()]);
        }

        return $numbers;
    }

    private function taxId(string $companyId, ?CarbonInterface $deadline): ?string
    {
        $ids = $this->http($deadline)
            ->get(self::STATEMENTS_URL.'/uctovne-jednotky', ['zmenene-od' => '2000-01-01', 'ico' => $companyId])
            ->throw()
            ->json('id');

        $taxIds = [];

        foreach (array_slice($ids ?? [], 0, self::MAX_RECORDS) as $id) {
            $record = $this->http($deadline)->get(self::STATEMENTS_URL.'/uctovna-jednotka', ['id' => $id])->throw()->json();

            // Deleted records have neither of the numbers.
            if (($record['ico'] ?? null) === $companyId && filled($record['dic'] ?? null)) {
                $taxIds[] = (string) $record['dic'];
            }
        }

        $taxIds = array_unique($taxIds);

        // With different numbers there is no telling which one is right.
        return count($taxIds) === 1 ? $taxIds[0] : null;
    }

    /**
     * @return bool|null null if VIES could not verify the number
     */
    private function isValidVatId(string $taxId, ?CarbonInterface $deadline): ?bool
    {
        // VIES reports its outages with the status 200 too.
        return match ($this->http($deadline)->get(self::VIES_URL.'/'.$taxId)->throw()->json('userError')) {
            'VALID' => true,
            'INVALID' => false,
            default => null,
        };
    }

    /**
     * @throws ConnectionException
     */
    private function http(?CarbonInterface $deadline): PendingRequest
    {
        $secondsLeft = $deadline === null ? self::TIMEOUT : (int) ceil(now()->diffInSeconds($deadline));

        if ($secondsLeft <= 0) {
            throw new ConnectionException('No time was left for the lookup.');
        }

        return Http::acceptJson()
            ->withOptions(['verify' => config('invoicius.company_register_ca_bundle') ?: true])
            ->connectTimeout(2)
            ->timeout(min(self::TIMEOUT, $secondsLeft));
    }
}
