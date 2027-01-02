<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ChatActionStatus: string
{
    /** Running; after a crash it stays like this and nobody knows whether the change was made. */
    case Started = 'started';
    case Done = 'done';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
}
