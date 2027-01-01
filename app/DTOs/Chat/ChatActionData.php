<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use App\Enums\ChatActionStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What Bob did, shown under his answer. It comes from the result of the tool, not from his text. */
#[TypeScript]
final readonly class ChatActionData
{
    public function __construct(
        public string $id,
        public string $tool,
        public ChatActionStatus $status,
        /** Number of the invoice or name of the client. */
        public ?string $subject,
        /** @var array<int, ChatLinkData> */
        public array $links,
    ) {
    }
}
