<?php

declare(strict_types=1);

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Why Bob cannot answer. The panel has a message for each. */
#[TypeScript]
enum ChatErrorCode: string
{
    /** The user has spent the trial credit. */
    case CreditUsed = 'credit_used';
    /** The whole app has reached its monthly limit, or the service is not set up. */
    case Unavailable = 'unavailable';
    /** Too many requests at the provider; worth trying again in a while. */
    case Overloaded = 'overloaded';
    /** The previous answer is still running. */
    case Busy = 'busy';
    /** The conversation is too long, a new one has to be started. */
    case ConversationFull = 'conversation_full';
    /** The card was already answered, for example in another window. */
    case NothingToConfirm = 'nothing_to_confirm';
    /** The data changed since the card was shown, so the user has to look at it again. */
    case CardChanged = 'card_changed';
    /** The user has a conversation this window does not know about. */
    case OtherConversation = 'other_conversation';
    /** The answer is too long or took too long, so its end is missing. */
    case CutOff = 'cut_off';
    case Failed = 'failed';

    public function httpStatus(): int
    {
        return match ($this) {
            self::CreditUsed => 402,
            self::Busy, self::ConversationFull, self::NothingToConfirm, self::CardChanged, self::OtherConversation => 409,
            default => 503,
        };
    }
}
