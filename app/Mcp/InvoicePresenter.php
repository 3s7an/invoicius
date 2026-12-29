<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Enums\InvoiceStatusCode;
use App\Models\Invoice;
use App\Models\InvoiceItem;

/**
 * Invoice data as the MCP tools return it, so that all of them use the same field names.
 */
class InvoicePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Invoice $invoice): array
    {
        $status = $invoice->invoiceStatus?->code;

        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'recipient_name' => $invoice->recipient_name,
            'status' => $status,
            // The daily job marks invoices as overdue with a delay, so the status alone is not enough.
            'past_due' => in_array($status, [InvoiceStatusCode::Sent->value, InvoiceStatusCode::Overdue->value], true)
                && $invoice->due_date?->lt(today()) === true,
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'total' => (float) $invoice->total_price,
            'currency' => $invoice->currency?->symbol,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Invoice $invoice): array
    {
        $invoice->loadMissing(['invoiceStatus', 'currency', 'items.vatType']);

        return [
            ...self::summary($invoice),
            'variable_symbol' => $invoice->varsym,
            'total_without_vat' => (float) $invoice->wo_vat_price,
            'vat' => (float) $invoice->vat_price,
            'recipient' => [
                'id' => $invoice->recipient_id,
                'name' => $invoice->recipient_name,
                'street' => $invoice->recipient_street,
                'street_num' => $invoice->recipient_street_num,
                'city' => $invoice->recipient_city,
                'zip' => $invoice->recipient_zip,
                'state' => $invoice->recipient_state,
                'ico' => $invoice->recipient_ico,
                'dic' => $invoice->recipient_dic,
                'ic_dph' => $invoice->recipient_ic_dph,
            ],
            'items' => $invoice->items->map(fn (InvoiceItem $item): array => [
                'name' => $item->name,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'unit_price_without_vat' => (float) $item->unit_price,
                'vat_code' => $item->vatType?->code,
                'total_with_vat' => (float) $item->line_total,
            ])->all(),
            'edit_url' => route('invoices.edit', $invoice),
            'pdf_url' => route('invoices.pdf', $invoice),
        ];
    }
}
