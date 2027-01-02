<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class ChatMessageData
{
    public function __construct(
        public string $id,
        #[LiteralTypeScriptType("'user' | 'assistant'")]
        public string $role,
        public string $text,
        /** @var array<int, ChatActionData> */
        public array $actions = [],
    ) {
    }
}
