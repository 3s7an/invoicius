<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class ChatCardItemData
{
    public function __construct(
        public string $name,
        public float $quantity,
        public string $unit,
        public float $unitPrice,
        public ?string $vatCode,
        public float $totalWithVat,
    ) {
    }
}
