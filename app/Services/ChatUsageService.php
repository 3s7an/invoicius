<?php

declare(strict_types=1);

namespace App\Services;

use App\Ai\Agents\BobAgent;
use App\Enums\ChatErrorCode;
use App\Models\ChatUsage;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Ai\Responses\Data\TextUsage;

/**
 * What Bob costs, and who may still use him. Paid plans will be decided here.
 */
class ChatUsageService
{
    /** Writing to the cache costs a quarter more than usual input. */
    private const CACHE_WRITE_SURCHARGE = 0.25;

    /** Whether the user can see Bob at all. */
    public function isOpenTo(?User $user): bool
    {
        $onlyFor = config('invoicius.chat.only_for');

        return config('invoicius.chat.enabled')
            && $user !== null
            && $user->hasVerifiedEmail()
            && ($onlyFor === [] || in_array(mb_strtolower($user->email), $onlyFor, true));
    }

    public function blockedReason(User $user): ?ChatErrorCode
    {
        $model = config('invoicius.chat.model');

        if (! is_array(config('invoicius.chat.prices')[$model] ?? null)) {
            Log::error('The chat model has no price in config/invoicius.php.', ['model' => $model]);

            return ChatErrorCode::Unavailable;
        }

        if (blank(config('ai.providers.openrouter.key')) && ! BobAgent::isFaked()) {
            return ChatErrorCode::Unavailable;
        }

        if ($this->micros((float) config('invoicius.chat.user_credit')) <= (int) ChatUsage::where('user_id', $user->id)->sum('cost_micros')) {
            return ChatErrorCode::CreditUsed;
        }

        $thisMonth = (int) ChatUsage::where('created_at', '>=', now()->startOfMonth())->sum('cost_micros');

        return $thisMonth >= $this->micros((float) config('invoicius.chat.monthly_limit'))
            ? ChatErrorCode::Unavailable
            : null;
    }

    /** Listens to every finished call of a model. */
    public function record(StepCompleted $event): void
    {
        if (! $event->agent instanceof BobAgent) {
            return;
        }

        $user = $event->agent->conversationParticipant();

        $this->charge($user instanceof User ? $user : null, $event->model, $event->response->usage);
    }

    public function charge(?User $user, string $model, TextUsage $usage): void
    {
        $price = config('invoicius.chat.prices')[config('invoicius.chat.model')];

        $cached = $usage->cacheReadInputTokens ?? 0;

        ChatUsage::create([
            // The account may have been deleted while Bob was answering.
            'user_id' => $user === null ? null : User::whereKey($user->id)->value('id'),
            'model' => $model,
            'input_tokens' => $usage->inputTokens,
            'cached_tokens' => $cached,
            'output_tokens' => $usage->outputTokens,
            // Dollars per million tokens are the same number as millionths of a dollar per token.
            'cost_micros' => (int) ceil(
                ($usage->inputTokens - $cached + self::CACHE_WRITE_SURCHARGE * ($usage->cacheWriteInputTokens ?? 0)) * $price['input']
                + $cached * $price['cached']
                + $usage->outputTokens * $price['output'],
            ),
        ]);
    }

    private function micros(float $dollars): int
    {
        return (int) round($dollars * 1_000_000);
    }
}
