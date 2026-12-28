<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Currency;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sums of invoices, separately for every currency, because different currencies must not be added up.
 *
 * @phpstan-type Amount array{amount: float, symbol: string}
 */
class CurrencyTotals
{
    /**
     * @param Builder<Invoice> $query
     * @return list<Amount> the user's main currency comes first
     */
    public function sum(Builder $query, ?User $user): array
    {
        return $this->amounts(
            $query->toBase()->selectRaw('currency_id, SUM(total_price) as total')->groupBy('currency_id')->get(),
            $user,
        );
    }

    /**
     * @param Builder<Invoice> $query
     * @return Collection<int|string, list<Amount>> amounts by recipient id
     */
    public function sumByRecipient(Builder $query, ?User $user): Collection
    {
        return $query->toBase()
            ->selectRaw('recipient_id, currency_id, SUM(total_price) as total')
            ->whereNotNull('recipient_id')
            ->groupBy('recipient_id', 'currency_id')
            ->get()
            ->groupBy('recipient_id')
            ->map(fn (Collection $rows): array => $this->amounts($rows, $user));
    }

    /**
     * @param Collection<int, \stdClass> $rows
     * @return list<Amount>
     */
    private function amounts(Collection $rows, ?User $user): array
    {
        $mainId = $user?->mainCurrency()?->id;
        $symbols = $this->symbols();

        return array_values($rows
            ->filter(fn (\stdClass $row): bool => (float) $row->total > 0)
            ->sortBy(fn (\stdClass $row): int => $row->currency_id == $mainId ? 0 : 1)
            ->map(fn (\stdClass $row): array => [
                'amount' => (float) $row->total,
                'symbol' => (string) $symbols->get($row->currency_id, '€'),
            ])
            ->all());
    }

    /** @return Collection<int, string> */
    private function symbols(): Collection
    {
        return once(fn (): Collection => Currency::pluck('symbol', 'id'));
    }
}
