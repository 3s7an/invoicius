<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class ChatCardFieldData
{
    public function __construct(
        public string $name,
        public ?string $value,
        /** The current value, if the card changes it. */
        public ?string $previous = null,
        public bool $changed = false,
    ) {
    }
}
