<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Models\InvoiceItem;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A saved invoice item. What the form sends is App\DTOs\Forms\InvoiceItemData. */
#[TypeScript]
final readonly class InvoiceLineData
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $unit,
        public float $quantity,
        public float $unit_price,
        public ?int $vat_type_id,
        public float $line_total,
    ) {
    }

    public static function fromModel(InvoiceItem $item): self
    {
        return new self(
            id: $item->id,
            name: $item->name,
            unit: $item->unit,
            quantity: (float) $item->quantity,
            unit_price: (float) $item->unit_price,
            vat_type_id: $item->vat_type_id,
            line_total: (float) $item->line_total,
        );
    }
}
