<?php

declare(strict_types=1);

namespace App\Ai\Middleware;

use App\Exceptions\AnswerInterruptedException;
use Closure;
use Generator;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Streaming\Events\Error;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\StreamStart;
use Laravel\Ai\Streaming\Events\TextDelta;
use Throwable;

/**
 * Ends an answer before a call of the model or in the middle of it. The text written so far is kept like any
 * other answer, and a call that did not finish still counts towards the cost, because the provider charges for it.
 */
final readonly class WatchStep
{
    /** The names, descriptions and fields of the tools; they are sent with every call. */
    private const TOOLS_LENGTH = 10_000;

    /** Rather less than in reality, so the estimate is rather higher. */
    private const CHARACTERS_PER_TOKEN = 3;

    /**
     * @param Closure(): bool $shouldEnd
     * @param Closure(string, TextUsage): void $onUnfinished gets the model and an estimate of what was used
     */
    public function __construct(
        private Closure $shouldEnd,
        private Closure $onUnfinished,
        private int $checkEveryMs = 500,
    ) {
    }

    /**
     * @param Closure(PendingStep): StepResult $next
     */
    public function handle(PendingStep $step, Closure $next): StepResult
    {
        if (($this->shouldEnd)()) {
            return StepResult::stop();
        }

        $result = $next($step);

        return $result->streamed()
            ? new StepResult($this->watch($result, $step), $result->step, $result->context, $result->startedAt)
            : $result;
    }

    /**
     * @return Generator<int, StreamEvent, mixed, StepResponse|null>
     */
    private function watch(StepResult $result, PendingStep $step): Generator
    {
        $text = '';
        $answering = false;
        $checkedAt = hrtime(true);

        try {
            foreach ($result as $event) {
                $answering = $answering || ! ($event instanceof StreamStart || $event instanceof Error);
                $text .= $event instanceof TextDelta ? $event->delta : '';

                yield $event;

                if ((hrtime(true) - $checkedAt) / 1_000_000 < $this->checkEveryMs) {
                    continue;
                }

                $checkedAt = hrtime(true);

                if (($this->shouldEnd)()) {
                    // The model has been called, so it costs something even without a word.
                    $answering = true;

                    if (trim($text) === '') {
                        throw new AnswerInterruptedException();
                    }

                    return $this->partial($step, $text);
                }
            }

            $response = $result->response();

            // The model went silent and the connection ended only after the user had stopped it.
            if ($response === null && trim($text) !== '' && ($this->shouldEnd)()) {
                return $this->partial($step, $text);
            }

            // An empty answer would be saved and then sent to the model again, which refuses it.
            if ($response !== null && $response->toolCalls === [] && trim($response->text) === '') {
                $answering = false;
                ($this->onUnfinished)($step->model, $response->usage);

                throw new AnswerInterruptedException();
            }
        } catch (Throwable $exception) {
            // The same, only the connection ended with an error.
            if (trim($text) !== '' && ($this->shouldEnd)()) {
                return $this->partial($step, $text);
            }

            // A call refused right away costs nothing.
            if ($answering) {
                ($this->onUnfinished)($step->model, $this->estimate($step, $text));
            }

            throw $exception;
        }

        if ($response === null && $answering) {
            ($this->onUnfinished)($step->model, $this->estimate($step, $text));
        }

        return $response;
    }

    private function partial(PendingStep $step, string $text): StepResponse
    {
        return new StepResponse($text, [], FinishReason::Cancelled, $this->estimate($step, $text), new Meta($step->provider, $step->model));
    }

    private function estimate(PendingStep $step, string $text): TextUsage
    {
        $sent = mb_strlen((string) $step->instructions) + self::TOOLS_LENGTH + mb_strlen((string) json_encode($step->messages, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        return new TextUsage(intdiv($sent, self::CHARACTERS_PER_TOKEN), (int) ceil(mb_strlen($text) / self::CHARACTERS_PER_TOKEN));
    }
}
