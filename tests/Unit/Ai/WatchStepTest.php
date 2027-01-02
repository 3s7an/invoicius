<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use App\Ai\Middleware\WatchStep;
use App\Exceptions\AnswerInterruptedException;
use Generator;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Streaming\Events\Error;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\StreamStart;
use Laravel\Ai\Streaming\Events\TextDelta;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class WatchStepTest extends TestCase
{
    /** @var list<TextUsage> */
    private array $charged = [];

    private bool $shouldEnd = false;

    /**
     * @param Generator<int, StreamEvent, mixed, StepResponse|null> $stream
     */
    private function watch(Generator $stream): StepResult
    {
        $step = new PendingStep(0, false, 'openrouter', 'model', 'Instructions', [new UserMessage('Ahoj')], [], null, null);

        return (new WatchStep(
            fn (): bool => $this->shouldEnd,
            function (string $model, TextUsage $usage): void {
                $this->charged[] = $usage;
            },
            checkEveryMs: 0,
        ))->handle($step, fn (PendingStep $step): StepResult => new StepResult($stream, $step));
    }

    private function text(string $text): TextDelta
    {
        return new TextDelta('1', 'm', $text, 0);
    }

    public function test_a_finished_answer_is_left_alone(): void
    {
        $response = new StepResponse('Ahoj', [], FinishReason::Stop, new TextUsage(10, 5), new Meta('openrouter', 'model'));
        $result = $this->watch((function () use ($response) {
            yield $this->text('Ahoj');

            return $response;
        })());

        $this->assertSame($response, $result->response());
        $this->assertSame([], $this->charged);
    }

    public function test_stopping_in_the_middle_keeps_the_text_and_its_cost(): void
    {
        $result = $this->watch((function () {
            yield $this->text('Prvá časť');
            $this->shouldEnd = true;
            yield $this->text(' a druhá');
            $this->fail('Nothing more should be read.');
        })());

        $response = $result->response();

        $this->assertSame('Prvá časť a druhá', $response?->text);
        $this->assertSame(FinishReason::Cancelled, $response->finishReason);
        $this->assertGreaterThan(3000, $response->usage->inputTokens);
        $this->assertSame(6, $response->usage->outputTokens);
        // The package counts this response itself.
        $this->assertSame([], $this->charged);
    }

    public function test_stopping_before_any_text_saves_nothing_but_counts_the_cost(): void
    {
        $result = $this->watch((function () {
            $this->shouldEnd = true;
            yield new StreamStart('1', 'openrouter', 'model', 0);

            return null;
        })());

        try {
            $result->response();
            $this->fail('An answer without a text should not be saved.');
        } catch (AnswerInterruptedException) {
            $this->assertCount(1, $this->charged);
        }
    }

    public function test_an_answer_that_breaks_off_is_counted(): void
    {
        $result = $this->watch((function () {
            yield $this->text('Začiatok');
            throw new RuntimeException();
        })());

        try {
            $result->response();
        } catch (RuntimeException) {
        }

        $this->assertCount(1, $this->charged);
    }

    public function test_a_connection_that_ends_after_stopping_keeps_the_text(): void
    {
        $result = $this->watch((function () {
            yield $this->text('Začiatok');
            $this->shouldEnd = true;
            throw new RuntimeException();
        })());

        $this->assertSame('Začiatok', $result->response()?->text);

        $this->shouldEnd = false;
        $result = $this->watch((function () {
            yield $this->text('Začiatok');
            $this->shouldEnd = true;

            return null;
        })());

        $this->assertSame('Začiatok', $result->response()?->text);
        $this->assertSame([], $this->charged);
    }

    public function test_an_empty_answer_is_counted_by_its_real_usage(): void
    {
        $usage = new TextUsage(5000, 3000);
        $result = $this->watch((function () use ($usage) {
            yield new StreamStart('1', 'openrouter', 'model', 0);

            return new StepResponse('', [], FinishReason::Length, $usage, new Meta('openrouter', 'model'));
        })());

        try {
            $result->response();
            $this->fail('An empty answer should not be saved.');
        } catch (AnswerInterruptedException) {
            $this->assertSame([$usage], $this->charged);
        }
    }

    public function test_a_refused_call_costs_nothing(): void
    {
        $result = $this->watch((function () {
            yield new StreamStart('1', 'openrouter', 'model', 0);
            yield new Error('1', '429', 'Too many requests', true, 0);

            return null;
        })());

        $this->assertNull($result->response());
        $this->assertSame([], $this->charged);
    }
}
