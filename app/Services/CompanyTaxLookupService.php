<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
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

    /**
     * Never throws when a source is unavailable; returns what was found until then.
     *
     * @return TaxNumbers
     */
    public function findByCompanyId(string $companyId): array
    {
        $numbers = self::NOT_CHECKED;

        try {
            $numbers['dic'] = $this->taxId(str_pad($companyId, 8, '0', STR_PAD_LEFT));

            if ($numbers['dic'] !== null) {
                $valid = $this->isValidVatId($numbers['dic']);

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

    private function taxId(string $companyId): ?string
    {
        $ids = $this->http()
            ->get(self::STATEMENTS_URL.'/uctovne-jednotky', ['zmenene-od' => '2000-01-01', 'ico' => $companyId])
            ->throw()
            ->json('id');

        $taxIds = [];

        foreach (array_slice($ids ?? [], 0, self::MAX_RECORDS) as $id) {
            $record = $this->http()->get(self::STATEMENTS_URL.'/uctovna-jednotka', ['id' => $id])->throw()->json();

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
    private function isValidVatId(string $taxId): ?bool
    {
        // VIES reports its outages with the status 200 too.
        return match ($this->http()->get(self::VIES_URL.'/'.$taxId)->throw()->json('userError')) {
            'VALID' => true,
            'INVALID' => false,
            default => null,
        };
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()
            ->withOptions(['verify' => config('invoicius.company_register_ca_bundle') ?: true])
            ->connectTimeout(2)
            ->timeout(5);
    }
}
