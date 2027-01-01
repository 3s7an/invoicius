<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class ChatLinkData
{
    public function __construct(
        #[LiteralTypeScriptType("'invoice' | 'pdf' | 'recipient'")]
        public string $type,
        public string $url,
    ) {
    }
}
