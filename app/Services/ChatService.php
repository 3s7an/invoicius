<?php

declare(strict_types=1);

namespace App\Services;

use App\Ai\Agents\BobAgent;
use App\Ai\ChatEventPresenter;
use App\Ai\Middleware\WatchStep;
use App\Ai\Tools\ConfirmedMcpTool;
use App\DTOs\Chat\ChatStateData;
use App\Enums\ChatActionStatus;
use App\Enums\ChatErrorCode;
use App\Exceptions\AnswerInterruptedException;
use App\Exceptions\ChatUnavailableException;
use App\Models\ChatAction;
use App\Models\ChatUsage;
use App\Models\User;
use Generator;
use Illuminate\Cache\Lock as RefreshableLock;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Approvals\PendingApproval;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Exceptions\StreamErrorException;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolResult;
use Laravel\Ai\Storage\DatabaseConversationStore;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Conversations with Bob. Every user has at most one, and only one answer runs at a time.
 *
 * @phpstan-import-type ChatEvent from ChatEventPresenter
 */
class ChatService
{
    /** If the server dies, the user can write again after this time. Longer than one call of the model. */
    private const LOCK_SECONDS = 120;

    /** A running answer keeps extending its lock. */
    private const LOCK_REFRESH_SECONDS = 20;

    private const LOCK_ATTEMPTS = 4;

    private const MAX_RUN_SECONDS = 240;

    private const STOP_SECONDS = 300;

    public function __construct(
        private readonly ChatUsageService $usage,
        private readonly ChatEventPresenter $presenter,
        private readonly DatabaseConversationStore $store,
    ) {
    }

    public function state(User $user): ChatStateData
    {
        $conversationId = $this->conversationId($user);
        $lock = $this->lock($user->id);
        $busy = ! $this->acquire($lock);

        if (! $busy) {
            try {
                $this->settleInterruptedActions($conversationId);
            } finally {
                $lock->release();
            }
        }

        $messages = $conversationId === null ? collect() : ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get();
        $lastId = $messages->last()?->id;

        return new ChatStateData(
            conversationId: $conversationId,
            messages: array_values($messages
                ->map(fn (ConversationMessage $message) => $this->presenter->message($message, $message->id === $lastId))
                ->all()),
            cards: $busy ? [] : array_map(fn (PendingApproval $approval) => $this->presenter->card($approval, $user), $this->pending($conversationId)),
            busy: $busy,
            blocked: $this->usage->blockedReason($user),
        );
    }

    /**
     * Everything that can be refused is refused before the first event, so the browser gets a proper HTTP status.
     *
     * @return Generator<int, ChatEvent>
     */
    public function ask(User $user, ?string $conversationId, string $message): Generator
    {
        $this->ensureOwned($user, $conversationId);

        return $this->locked($user, function (Lock $lock) use ($user, $conversationId, $message): Generator {
            $this->ensureAvailable($user);

            if ($conversationId === null && $this->conversationId($user) !== null) {
                throw new ChatUnavailableException(ChatErrorCode::OtherConversation);
            }

            if ($conversationId !== null && ConversationMessage::where('conversation_id', $conversationId)->count() >= config('invoicius.chat.max_messages')) {
                throw new ChatUnavailableException(ChatErrorCode::ConversationFull);
            }

            $this->settleInterruptedActions($conversationId);

            return $this->run($user, $lock, BobAgent::make()->continueOrStart($conversationId, as: $user), $message);
        });
    }

    /**
     * @param array<string, bool> $answers by the ID of the card; only these come from the browser, never the details
     * @param array<string, string> $versions what the user saw on the cards, see ChatCardData
     * @return Generator<int, ChatEvent>
     */
    public function decide(User $user, string $conversationId, array $answers, array $versions): Generator
    {
        $this->ensureOwned($user, $conversationId);

        return $this->locked($user, function (Lock $lock) use ($user, $conversationId, $answers, $versions): Generator {
            $this->settleInterruptedActions($conversationId);

            $pending = $this->pending($conversationId);
            $waiting = array_map(fn (PendingApproval $approval): string => $approval->id, $pending);
            $answered = array_map(strval(...), array_keys($answers));

            if ($waiting === [] || array_diff($waiting, $answered) !== [] || array_diff($answered, $waiting) !== []) {
                throw new ChatUnavailableException(ChatErrorCode::NothingToConfirm);
            }

            // Asked again before each change runs, because the previous one may have altered it.
            $isAsShown = function (string $callId) use ($pending, $user, $versions): bool {
                foreach ($pending as $approval) {
                    if ($approval->id === $callId) {
                        $card = $this->presenter->card($approval, $user);

                        return ! $card->outdated && $card->version === $versions[$callId];
                    }
                }

                return false;
            };

            foreach ($waiting as $callId) {
                if ($answers[$callId] && ! $isAsShown($callId)) {
                    throw new ChatUnavailableException(ChatErrorCode::CardChanged);
                }
            }

            // Cancelling ends the answer without calling the model; the user says what should be different.
            $decisions = array_map(fn (bool $approved): Decision => $approved ? Decision::approve() : Decision::reject(), $answers);

            return $this->run(
                $user,
                $lock,
                BobAgent::make()->continue($conversationId, as: $user)->answering($waiting, $isAsShown),
                Decisions::from($decisions),
                $waiting,
            );
        });
    }

    /** The running answer ends before its next step. */
    public function stop(User $user): void
    {
        Cache::put($this->stopKey($user), true, self::STOP_SECONDS);
    }

    /** Forgets the conversation. The record of confirmed changes and the cost stay. */
    public function startOver(User $user): void
    {
        $this->locked($user, function (Lock $lock) use ($user): void {
            $this->deleteConversations($user);
            $lock->release();
        });
    }

    public function deleteInactive(): int
    {
        $limit = now()->subHours(config('invoicius.chat.keep_hours'));
        $inactive = fn (): Builder => Conversation::query()->where('updated_at', '<', $limit);
        $deleted = 0;

        foreach ($inactive()->distinct()->pluck('participant_id') as $userId) {
            $lock = $this->lock((int) $userId);

            // The user is just writing, so the conversation is not old any more.
            if (! $lock->get()) {
                continue;
            }

            try {
                $deleted += $this->deleteMatching($inactive()->where('participant_id', $userId));
            } finally {
                $lock->release();
            }
        }

        // Should not exist, but nobody would ever see them or delete them.
        ConversationMessage::query()
            ->where('updated_at', '<', $limit)
            ->whereNotIn('conversation_id', Conversation::query()->select('id'))
            ->delete();

        return $deleted;
    }

    /** For a deleted account. The cost stays without the user, it counts towards the monthly limit. */
    public function deleteEverything(User $user): void
    {
        // An answer that is still running ends and cleans up after itself.
        $this->stop($user);
        $this->deleteConversations($user);
        ChatAction::where('user_id', $user->id)->delete();
        ChatUsage::where('user_id', $user->id)->update(['user_id' => null]);
    }

    /**
     * Has to be read to the end even if the browser is gone, otherwise the answer is not saved.
     *
     * @param list<string> $answeredCallIds
     * @return Generator<int, ChatEvent>
     */
    private function run(User $user, Lock $lock, BobAgent $agent, string|Decisions $input, array $answeredCallIds = []): Generator
    {
        $error = null;
        $stopped = false;
        $hasOutput = false;
        $messagesBefore = 0;

        try {
            $messagesBefore = $this->userMessageCount($user);
            $deadline = now()->addSeconds(self::MAX_RUN_SECONDS);
            $refreshAt = now()->addSeconds(self::LOCK_REFRESH_SECONDS);
            // The hourly cleaning must not take a conversation that has just been continued.
            $this->conversations($user)->update(['updated_at' => now()]);

            $agent->watchedBy(new WatchStep(
                function () use ($user, $lock, $deadline, &$refreshAt, &$error, &$stopped): bool {
                    if ($refreshAt->isPast() && $lock instanceof RefreshableLock) {
                        $lock->refresh(self::LOCK_SECONDS);
                        $refreshAt = now()->addSeconds(self::LOCK_REFRESH_SECONDS);
                    }

                    $stopped = Cache::has($this->stopKey($user));
                    $error = $stopped ? null : $this->usage->blockedReason($user) ?? ($deadline->isPast() ? ChatErrorCode::CutOff : null);

                    return $stopped || $error !== null;
                },
                fn (string $model, TextUsage $usage) => $this->usage->charge($user, $model, $usage),
            ));

            foreach ($agent->stream($input, model: config('invoicius.chat.model')) as $event) {
                if ($event instanceof StreamEnd && $event->reason === FinishReason::Length->value) {
                    $error ??= ChatErrorCode::CutOff;
                }

                foreach ($this->presenter->events($event, $user, $answeredCallIds) as $shown) {
                    $hasOutput = $hasOutput || $shown['type'] !== 'tool';

                    yield $shown;
                }
            }

        } catch (AnswerInterruptedException) {
            // What happened is already in the variables above.
        } catch (Throwable $exception) {
            // The user did not wait for the answer, so it does not matter to them that it has failed.
            $stopped = Cache::has($this->stopKey($user));
            $error = $stopped ? null : $this->errorCode($exception);
            $this->logFailure($exception);
        } finally {
            if (User::whereKey($user->id)->doesntExist()) {
                $this->deleteEverything($user);
            }

            $lock->release();
        }

        if (! $hasOutput && ! $stopped && ($error === null || $error === ChatErrorCode::CutOff)) {
            $error = ChatErrorCode::Failed;
        }

        if ($error !== null) {
            yield ['type' => 'error', 'code' => $error];
        }

        yield [
            'type' => 'done',
            'conversation_id' => $this->conversationId($user),
            // If not, the panel returns the text to the field, so the user does not have to write it again.
            'saved' => $input instanceof Decisions || $this->userMessageCount($user) > $messagesBefore,
        ];
    }

    /**
     * @template T
     * @param callable(Lock): T $callback releases the lock itself, unless it throws
     * @return T
     */
    private function locked(User $user, callable $callback): mixed
    {
        $lock = $this->lock($user->id);

        if (! $this->acquire($lock)) {
            throw new ChatUnavailableException(ChatErrorCode::Busy);
        }

        try {
            // Left from the previous answer. Cleared this early, so that stopping the new one right away is not lost.
            Cache::forget($this->stopKey($user));

            return $callback($lock);
        } catch (Throwable $exception) {
            $lock->release();

            throw $exception;
        }
    }

    /** Loading the panel holds the lock for a moment too, and that must not look like a running answer. */
    private function acquire(Lock $lock): bool
    {
        for ($attempt = 1; ! $lock->get(); $attempt++) {
            if ($attempt === self::LOCK_ATTEMPTS) {
                return false;
            }

            Sleep::for(100)->milliseconds();
        }

        return true;
    }

    private function lock(int $userId): Lock
    {
        return Cache::lock("chat:{$userId}", self::LOCK_SECONDS);
    }

    private function stopKey(User $user): string
    {
        return "chat-stop:{$user->id}";
    }

    private function ensureAvailable(User $user): void
    {
        $reason = $this->usage->blockedReason($user);

        if ($reason !== null) {
            throw new ChatUnavailableException($reason);
        }
    }

    private function ensureOwned(User $user, ?string $conversationId): void
    {
        if ($conversationId !== null && ! $this->store->conversationBelongsTo($conversationId, $user->getMorphClass(), $user->id)) {
            throw new NotFoundHttpException();
        }
    }

    private function conversationId(User $user): ?string
    {
        return $this->conversations($user)->latest('id')->value('id');
    }

    /**
     * @return Builder<Conversation>
     */
    private function conversations(User $user): Builder
    {
        return Conversation::query()
            ->where('participant_type', $user->getMorphClass())
            ->where('participant_id', $user->id);
    }

    private function userMessageCount(User $user): int
    {
        return ConversationMessage::query()
            ->whereIn('conversation_id', $this->conversations($user)->select('id'))
            ->where('role', 'user')
            ->count();
    }

    /**
     * @return list<PendingApproval>
     */
    private function pending(?string $conversationId): array
    {
        return $conversationId === null ? [] : $this->store->pendingApprovalsFor($conversationId);
    }

    /**
     * The server stopped after a change was confirmed but before its result was saved. Without this the card
     * would come back, or Bob would think that the change was not made and offer it again.
     */
    private function settleInterruptedActions(?string $conversationId): void
    {
        $pending = $this->pending($conversationId);

        if ($conversationId === null || $pending === []) {
            return;
        }

        $statuses = ChatAction::query()
            ->where('conversation_id', $conversationId)
            ->whereIn('tool_call_id', array_map(fn (PendingApproval $approval): string => $approval->id, $pending))
            ->get()
            ->mapWithKeys(fn (ChatAction $action): array => [$action->tool_call_id => $action->status])
            ->all();

        $results = [];

        foreach ($pending as $approval) {
            $result = match ($statuses[$approval->id] ?? null) {
                null => null,
                ChatActionStatus::Done => ConfirmedMcpTool::LOST_RESULT,
                ChatActionStatus::Failed => ConfirmedMcpTool::ERROR,
                default => ConfirmedMcpTool::UNKNOWN_RESULT,
            };

            if ($result !== null) {
                $results[] = new ToolResult($approval->id, $approval->tool, $approval->arguments, $result);
            }
        }

        $this->store->storeApprovalResults($conversationId, $results);
    }

    private function deleteConversations(User $user): void
    {
        $this->deleteMatching($this->conversations($user));
    }

    /**
     * @param Builder<Conversation> $conversations
     */
    private function deleteMatching(Builder $conversations): int
    {
        $ids = $conversations->pluck('id');

        DB::transaction(function () use ($ids): void {
            foreach ($ids->chunk(500) as $chunk) {
                ConversationMessage::whereIn('conversation_id', $chunk)->delete();
                Conversation::whereIn('id', $chunk)->delete();
            }
        });

        return $ids->count();
    }

    private function errorCode(Throwable $exception): ChatErrorCode
    {
        return match (true) {
            $exception instanceof RateLimitedException,
            $exception instanceof ProviderOverloadedException,
            $exception instanceof ProviderConnectionException => ChatErrorCode::Overloaded,
            $exception instanceof InsufficientCreditsException,
            $exception instanceof InvalidApiKeyException => ChatErrorCode::Unavailable,
            // The provider can also refuse after it has started to answer.
            $exception instanceof StreamErrorException => match ($exception->error?->type) {
                '429', '502', '503', '529' => ChatErrorCode::Overloaded,
                '401', '402' => ChatErrorCode::Unavailable,
                default => ChatErrorCode::Failed,
            },
            default => ChatErrorCode::Failed,
        };
    }

    /** Without the message: it can contain a part of the conversation or data of a client. */
    private function logFailure(Throwable $exception): void
    {
        Log::error('Bob could not answer.', [
            'error' => $exception::class,
            'cause' => $exception->getPrevious() === null ? null : $exception->getPrevious()::class,
            'at' => basename($exception->getFile()) . ':' . $exception->getLine(),
        ]);
    }
}
