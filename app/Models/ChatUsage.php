<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One paid call of the model.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $model
 * @property int $input_tokens
 * @property int $cached_tokens
 * @property int $output_tokens
 * @property int $cost_micros millionths of a dollar
 */
class ChatUsage extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'chat_usage';

    protected $guarded = [];
}
