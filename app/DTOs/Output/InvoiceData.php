<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class InvoiceData
{
    public function __construct(
        public int $id,
        public string $number,
        public ?string $variable_symbol,
        public ?string $recipient_name,
        public ?string $recipient_street,
        public ?string $recipient_street_num,
        public ?string $recipient_city,
        public ?string $recipient_zip,
        public ?string $recipient_state,
        public ?string $recipient_ico,
        public ?string $recipient_dic,
        public ?string $recipient_ic_dph,
        public ?string $iban,
        public float $total_price,
        public ?string $issue_date,
        public ?string $due_date,
        public ?int $currency_id,
        public string $currency_symbol,
        public ?int $recipient_id,
        public ?int $invoice_status_id,
        /** Null also when the relation is not loaded. */
        public ?InvoiceStatusData $invoice_status,
        /** @var array<int, InvoiceLineData>|null Null when the relation is not loaded. */
        public ?array $items,
        public ?string $created_at,
    ) {
    }

    public static function fromModel(Invoice $invoice): self
    {
        $status = $invoice->relationLoaded('invoiceStatus') ? $invoice->invoiceStatus : null;

        return new self(
            id: $invoice->id,
            number: $invoice->number,
            variable_symbol: $invoice->varsym,
            recipient_name: $invoice->recipient_name,
            recipient_street: $invoice->recipient_street,
            recipient_street_num: $invoice->recipient_street_num,
            recipient_city: $invoice->recipient_city,
            recipient_zip: $invoice->recipient_zip,
            recipient_state: $invoice->recipient_state,
            recipient_ico: $invoice->recipient_ico,
            recipient_dic: $invoice->recipient_dic,
            recipient_ic_dph: $invoice->recipient_ic_dph,
            iban: $invoice->iban,
            total_price: (float) $invoice->total_price,
            issue_date: $invoice->issue_date?->toDateString(),
            due_date: $invoice->due_date?->toDateString(),
            currency_id: $invoice->currency_id,
            currency_symbol: $invoice->currency->symbol ?? '€',
            recipient_id: $invoice->recipient_id,
            invoice_status_id: $invoice->invoice_status_id,
            invoice_status: $status ? InvoiceStatusData::fromModel($status) : null,
            items: $invoice->relationLoaded('items')
                ? $invoice->items->map(fn (InvoiceItem $item): InvoiceLineData => InvoiceLineData::fromModel($item))->all()
                : null,
            created_at: $invoice->created_at?->toDateString(),
        );
    }
}
