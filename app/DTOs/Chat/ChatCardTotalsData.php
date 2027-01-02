<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class ChatCardTotalsData
{
    public function __construct(
        public float $withoutVat,
        public float $vat,
        public float $total,
        public string $currency,
    ) {
    }
}
