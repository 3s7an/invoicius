<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Enums\AutomatizationType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class AutomatizationTypeData
{
    public function __construct(
        public AutomatizationType $value,
        public string $label,
        public string $description,
        public bool $requires_recipient,
        public bool $requires_items,
        public bool $uses_daily_schedule,
    ) {
    }

    public static function fromType(AutomatizationType $type): self
    {
        return new self(
            value: $type,
            label: $type->label(),
            description: $type->description(),
            requires_recipient: $type->requiresRecipient(),
            requires_items: $type->requiresItems(),
            uses_daily_schedule: $type->usesDailySchedule(),
        );
    }
}
