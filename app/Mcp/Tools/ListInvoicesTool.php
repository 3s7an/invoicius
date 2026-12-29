<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\InvoiceStatusCode;
use App\Mcp\InvoicePresenter;
use App\Models\Invoice;
use App\Models\User;
use App\Services\CurrencyTotals;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-invoices')]
#[IsReadOnly]
#[Description('Lists the invoices of the user, newest first, optionally filtered. Returns at most 20 invoices; "total" says how many match and "amounts" is the sum of all of them per currency, including VAT.')]
class ListInvoicesTool extends Tool
{
    private const LIMIT = 20;

    public function handle(Request $request, CurrencyTotals $currencyTotals): ResponseFactory
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(InvoiceStatusCode::class)],
            'recipient_id' => ['nullable', 'integer'],
            'issued_from' => ['nullable', 'date_format:Y-m-d'],
            'issued_to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $query = Invoice::forUser($user->id)
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $pattern = '%' . addcslashes($search, '%_\\') . '%';

                $query->where(fn (Builder $match) => $match
                    ->where('number', 'like', $pattern)
                    ->orWhere('recipient_name', 'like', $pattern));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $status === InvoiceStatusCode::Overdue->value
                ? $query->pastDue()
                : $query->whereRelation('invoiceStatus', 'code', $status))
            ->when($filters['recipient_id'] ?? null, fn (Builder $query, int $id) => $query->where('recipient_id', $id))
            ->when($filters['issued_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('issue_date', '>=', $date))
            ->when($filters['issued_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('issue_date', '<=', $date));

        return Response::structured([
            'total' => $query->count(),
            'amounts' => $currencyTotals->sum($query->clone(), $user),
            'invoices' => $query->clone()
                ->with(['invoiceStatus', 'currency'])
                ->orderByDesc('issue_date')
                ->orderByDesc('id')
                ->limit(self::LIMIT)
                ->get()
                ->map(InvoicePresenter::summary(...))
                ->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Part of the invoice number or of the client name.'),
            'status' => $schema->string()
                ->enum(array_column(InvoiceStatusCode::cases(), 'value'))
                ->description('"overdue" finds all unpaid invoices past their due date. "sent" finds unpaid invoices not yet marked as overdue.'),
            'recipient_id' => $schema->integer()
                ->description('ID of the client from list-recipients.'),
            'issued_from' => $schema->string()
                ->description('First issue date, YYYY-MM-DD.'),
            'issued_to' => $schema->string()
                ->description('Last issue date, YYYY-MM-DD.'),
        ];
    }
}
