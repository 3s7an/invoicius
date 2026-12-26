<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InvoiceStatusCode;
use App\Models\Automatization;
use App\Models\Invoice;

class InvoiceDueReminderService
{
    /**
     * Invoices that became overdue since the last run, so each one is reported once.
     * The first run reports everything that is overdue at that moment.
     *
     * @return array{user_email: string, invoices: array<int, array<string, mixed>>}
     */
    public function buildReminderData(Automatization $automatization): array
    {
        $invoices = Invoice::forUser($automatization->user_id)
            ->with(['invoiceStatus', 'currency'])
            ->whereDate('due_date', '<', today())
            ->when(
                $automatization->last_run_at,
                fn ($query, $lastRunAt) => $query->whereDate('due_date', '>=', $lastRunAt),
            )
            ->whereHas('invoiceStatus', fn ($query) => $query->whereIn('code', [
                InvoiceStatusCode::Sent->value,
                InvoiceStatusCode::Overdue->value,
            ]))
            ->orderBy('due_date')
            ->get();

        return [
            'user_email' => $automatization->user->email,
            'invoices' => $invoices->map(fn (Invoice $invoice): array => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'recipient_name' => $invoice->recipient_name,
                'due_date' => $invoice->due_date?->toDateString(),
                'total_price' => (float) $invoice->total_price,
                'currency' => $invoice->currency?->symbol,
            ])->all(),
        ];
    }
}
