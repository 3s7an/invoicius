<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceService;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-invoice-stats')]
#[IsReadOnly]
#[Description('Returns all-time totals including VAT: invoiced (with drafts), paid, awaiting payment, overdue and draft. Covers only the main currency of the user; "invoices_in_other_currencies" says how many invoices are left out. For one period or client use "amounts" from list-invoices.')]
class GetInvoiceStatsTool extends Tool
{
    public function handle(Request $request, InvoiceService $invoiceService): ResponseFactory
    {
        /** @var User $user */
        $user = $request->user();
        $currency = $user->mainCurrency();

        return Response::structured([
            'currency' => $currency?->symbol,
            ...$invoiceService->getInvoiceStats($user->id),
            'invoices_in_other_currencies' => $currency === null
                ? 0
                : Invoice::forUser($user->id)->where('currency_id', '!=', $currency->id)->count(),
        ]);
    }
}
