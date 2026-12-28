<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AutomatizationType;
use App\Enums\InvoiceStatusCode;
use App\Models\Automatization;
use App\Models\Invoice;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class DashboardService
{
    private const DUE_SOON_DAYS = 7;

    public function __construct(
        private readonly CurrencyTotals $currencyTotals,
    ) {
    }

    /**
     * What the user should deal with next. Amounts are separate for every currency.
     *
     * @return array{
     *   overdue:array{count:int, amounts:list<array{amount:float, symbol:string}>},
     *   due_soon:array{count:int, amounts:list<array{amount:float, symbol:string}>},
     *   drafts:array{count:int, amounts:list<array{amount:float, symbol:string}>}
     * }
     */
    public function getTodo(int $userId): array
    {
        $user = User::find($userId);

        return [
            'overdue' => $this->summarize(Invoice::forUser($userId)->pastDue(), $user),
            'due_soon' => $this->summarize(Invoice::forUser($userId)->dueWithin(self::DUE_SOON_DAYS), $user),
            'drafts' => $this->summarize(
                Invoice::forUser($userId)->whereRelation('invoiceStatus', 'code', InvoiceStatusCode::Draft->value),
                $user,
            ),
        ];
    }

    /**
     * @param Builder<Invoice> $query
     * @return array{count:int, amounts:list<array{amount:float, symbol:string}>}
     */
    private function summarize(Builder $query, ?User $user): array
    {
        return [
            'count' => $query->count(),
            'amounts' => $this->currencyTotals->sum($query, $user),
        ];
    }

    /**
     * First steps of a new account; null once there is an invoice.
     *
     * @return array{billing:bool, client:bool}|null
     */
    public function getFirstSteps(User $user): ?array
    {
        if (Invoice::forUser($user->id)->exists()) {
            return null;
        }

        return [
            'billing' => $user->hasBillingDetails(),
            'client' => Recipient::forUser($user->id)->exists(),
        ];
    }

    /** Invoices left out of the totals because they are in another currency. */
    public function countInOtherCurrencies(User $user): int
    {
        $currencyId = $user->mainCurrency()?->id;

        return $currencyId ? Invoice::forUser($user->id)->where('currency_id', '!=', $currencyId)->count() : 0;
    }

    /**
     * @return list<array{
     *   id:int,
     *   number:string|null,
     *   recipient_name:string|null,
     *   total_price:float,
     *   currency_symbol:string,
     *   invoice_status:array{id:int,code:string,name:string}|null,
     *   due_date:string|null,
     *   created_at:string|null
     * }>
     */
    public function getRecentInvoices(int $userId, int $limit = 6): array
    {
        /** @var EloquentCollection<int, Invoice> $invoices */
        $invoices = Invoice::forUser($userId)
            ->with(['invoiceStatus', 'currency'])->latest()
            ->limit($limit)
            ->get([
                'id',
                'number',
                'recipient_name',
                'total_price',
                'currency_id',
                'invoice_status_id',
                'due_date',
                'created_at',
            ]);

        return $invoices->map(fn (Invoice $i): array => [
            'id' => $i->id,
            'number' => $i->number,
            'recipient_name' => $i->recipient_name,
            'total_price' => (float) $i->total_price,
            'currency_symbol' => $i->currency->symbol ?? '€',
            'invoice_status' => $i->invoiceStatus !== null ? [
                'id' => $i->invoiceStatus->id,
                'code' => $i->invoiceStatus->code,
                'name' => $i->invoiceStatus->name,
            ] : null,
            'due_date' => $i->due_date?->toDateString(),
            'created_at' => $i->created_at?->toDateString(),
        ])->values()->all();
    }

    /**
     * Every automatization type, also those the user has not turned on.
     *
     * @return list<array{type:string, label:string, active_count:int, next_run:string|null}>
     */
    public function getAutomatizationOverview(int $userId): array
    {
        $active = Automatization::forUser($userId)
            ->where('is_active', true)
            ->get(['id', 'type', 'date_trigger'])
            ->groupBy(fn (Automatization $a): string => $a->type->value);

        return array_map(function (AutomatizationType $type) use ($active): array {
            /** @var EloquentCollection<int, Automatization> $ofType */
            $ofType = $active->get($type->value, new EloquentCollection());

            return [
                'type' => $type->value,
                'label' => $type->label(),
                'active_count' => $ofType->count(),
                'next_run' => $type->usesDailySchedule()
                    ? null
                    : $ofType->pluck('date_trigger')->filter()->min()?->toDateString(),
            ];
        }, AutomatizationType::cases());
    }
}
