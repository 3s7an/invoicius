<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Models\VatType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class VatTypeData
{
    public function __construct(
        public int $id,
        public string $code,
        public float $rate,
    ) {
    }

    public static function fromModel(VatType $vatType): self
    {
        return new self(
            id: $vatType->id,
            code: $vatType->code,
            rate: (float) $vatType->rate,
        );
    }
}
