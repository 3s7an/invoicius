<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChatActionStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * A change confirmed in the chat. It guards against running the same one twice, so it holds no data of the change.
 *
 * @property int $id
 * @property int $user_id
 * @property string $conversation_id
 * @property string $tool_call_id
 * @property string $tool
 * @property ChatActionStatus $status
 */
class ChatAction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => ChatActionStatus::class];
    }
}
