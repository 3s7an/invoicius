<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Models\Currency;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class CurrencyData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $symbol,
    ) {
    }

    public static function fromModel(Currency $currency): self
    {
        return new self(
            id: $currency->id,
            name: $currency->name,
            symbol: $currency->symbol,
        );
    }
}
