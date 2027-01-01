<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Models\InvoiceStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class InvoiceStatusData
{
    public function __construct(
        public int $id,
        public string $code,
        public ?string $name,
    ) {
    }

    public static function fromModel(InvoiceStatus $status): self
    {
        return new self(
            id: $status->id,
            code: $status->code,
            name: $status->name,
        );
    }
}
