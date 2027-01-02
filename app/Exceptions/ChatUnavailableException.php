<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ChatErrorCode;
use Exception;
use Illuminate\Http\JsonResponse;

class ChatUnavailableException extends Exception
{
    public function __construct(public readonly ChatErrorCode $reason)
    {
        parent::__construct("The chat is not available: {$reason->value}");
    }

    public function report(): bool
    {
        // An expected state, not an error.
        return true;
    }

    public function render(): JsonResponse
    {
        return response()->json(['code' => $this->reason->value], $this->reason->httpStatus());
    }
}
