<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use App\Enums\ChatErrorCode;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class ChatStateData
{
    public function __construct(
        public ?string $conversationId,
        /** @var array<int, ChatMessageData> */
        public array $messages,
        /** @var array<int, ChatCardData> */
        public array $cards,
        /** An answer is being written, for example in another window. */
        public bool $busy,
        public ?ChatErrorCode $blocked,
    ) {
    }
}
