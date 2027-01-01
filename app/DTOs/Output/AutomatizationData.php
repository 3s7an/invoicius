<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Enums\AutomatizationType;
use App\Models\Automatization;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class AutomatizationData
{
    public function __construct(
        public int $id,
        public AutomatizationType $type,
        public string $type_label,
        public ?int $recipient_id,
        /** Null also when the relation is not loaded. */
        public ?RecipientData $recipient,
        public ?string $date_trigger,
        public bool $is_active,
        /** @var array<int, array{name: string, quantity: float, unit: string, unit_price: float, vat_type_id: int|null}>|null */
        public ?array $items,
    ) {
    }

    public static function fromModel(Automatization $automatization): self
    {
        $recipient = $automatization->relationLoaded('recipient') ? $automatization->recipient : null;

        return new self(
            id: $automatization->id,
            type: $automatization->type,
            type_label: $automatization->type_label,
            recipient_id: $automatization->recipient_id,
            recipient: $recipient ? RecipientData::fromModel($recipient) : null,
            date_trigger: $automatization->date_trigger?->toDateString(),
            is_active: $automatization->is_active,
            items: $automatization->items,
        );
    }
}
