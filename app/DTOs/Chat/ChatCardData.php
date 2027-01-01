<?php

declare(strict_types=1);

namespace App\DTOs\Chat;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A change that waits for the user to confirm it. */
#[TypeScript]
final readonly class ChatCardData
{
    public function __construct(
        public string $id,
        public string $tool,
        /** @var array<int, ChatCardFieldData> */
        public array $fields,
        /** @var array<int, ChatCardItemData> */
        public array $items = [],
        public ?ChatCardTotalsData $totals = null,
        /** The invoice will lack details of the supplier. */
        public bool $incompleteProfile = false,
        /** The data has changed since, so there is nothing to confirm any more. */
        public bool $outdated = false,
        /** Stands for everything on the card. The browser returns it, so nobody confirms something they have not seen. */
        public string $version = '',
    ) {
    }

    public function sealed(bool $outdated): self
    {
        $shown = [...get_object_vars($this), 'outdated' => $outdated];

        return new self(...[...$shown, 'version' => hash('xxh128', (string) json_encode($shown))]);
    }
}
