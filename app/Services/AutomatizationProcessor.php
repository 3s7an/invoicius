<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AutomatizationHandlerInterface;
use App\DTOs\AutomatizationResultDTO;
use App\Enums\AutomatizationType;
use App\Exceptions\Automatization\AutomatizationException;
use App\Models\Automatization;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutomatizationProcessor
{
    /** @var array<string, AutomatizationHandlerInterface> */
    private array $handlers = [];

    public function registerHandler(AutomatizationHandlerInterface $handler): void
    {
        $this->handlers[$handler->type()->value] = $handler;
    }

    public function processDueAutomatizations(): array
    {
        $due = Automatization::due()->with(['user', 'recipient'])->get();

        Log::info('Automatization processing started', ['due_count' => $due->count()]);

        $results = [];

        foreach ($due as $automatization) {
            if (! $this->ensureUserOrAppendError($automatization, $results)) {
                continue;
            }

            if (
                $automatization->type === AutomatizationType::InvoiceAutoGen
                && ! $this->ensureRecipientOrAppendError($automatization, $results)
            ) {
                continue;
            }

            try {
                $handler = $this->resolveHandler($automatization->type);

                $result = DB::transaction(function () use ($automatization, $handler): \App\DTOs\AutomatizationResultDTO {
                    $locked = Automatization::query()
                        ->with(['user', 'recipient'])
                        ->whereKey($automatization->id)
                        ->due()
                        ->lockForUpdate()
                        ->first();

                    if ($locked === null) {
                        return AutomatizationResultDTO::failure(__('messages.automatization_already_processed'));
                    }

                    $result = $this->runHandler($handler, $locked);

                    if ($result->success) {
                        $this->scheduleNextRun($locked, $result);
                    }

                    return $result;
                });

                Log::info('Automatization processed', [
                    'automatization_id' => $automatization->id,
                    'type' => $automatization->type->value,
                    'success' => $result->success,
                ]);

                $results[] = [
                    'automatization_id' => $automatization->id,
                    'type' => $automatization->type->value,
                    'success' => $result->success,
                    'data' => $result->data,
                    'error' => $result->error,
                    'next_trigger' => Automatization::find($automatization->id)?->date_trigger?->toDateString(),
                ];
            } catch (\InvalidArgumentException $e) {
                $this->appendFailureResult($results, $automatization, $e->getMessage());
            } catch (\Throwable $e) {
                Log::error('Automatization failed', [
                    'automatization_id' => $automatization->id,
                    'type' => $automatization->type->value,
                    'exception' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                $this->appendFailureResult($results, $automatization, $e->getMessage());
            }
        }

        Log::info('Automatization processing finished', [
            'total' => count($results),
            'successful' => collect($results)->where('success', true)->count(),
        ]);

        return $results;
    }

    private function resolveHandler(AutomatizationType $type): AutomatizationHandlerInterface
    {
        return $this->handlers[$type->value]
            ?? throw new \InvalidArgumentException("No handler registered for type: {$type->value}");
    }

    private function runHandler(
        AutomatizationHandlerInterface $handler,
        Automatization $automatization,
    ): AutomatizationResultDTO {
        try {
            return $handler->handle($automatization);
        } catch (AutomatizationException $e) {
            Log::warning('Automatization business failure', [
                'automatization_id' => $automatization->id,
                'type' => $automatization->type->value,
                'error' => $e->getMessage(),
            ]);

            return AutomatizationResultDTO::failure($e->getMessage());
        }
    }

    private function scheduleNextRun(Automatization $automatization, AutomatizationResultDTO $result): void
    {
        $nextTrigger = $automatization->type->usesDailySchedule()
            ? today()->addDay()
            : $this->nextMonthlyTrigger($automatization);

        $automatization->update([
            'last_run_at' => now(),
            'date_trigger' => $nextTrigger,
            'result_data' => $result->data,
        ]);
    }

    /**
     * Keeps the original day of the month even when the run was late,
     * and skips missed months instead of running once for each of them.
     */
    private function nextMonthlyTrigger(Automatization $automatization): Carbon
    {
        $start = $automatization->date_trigger ?? today();
        $months = 1;

        while ($start->copy()->addMonthsNoOverflow($months)->lte(today())) {
            $months++;
        }

        return $start->copy()->addMonthsNoOverflow($months);
    }

    /**
     * @param array<int, array<string, mixed>> $results
     */
    private function ensureUserOrAppendError(Automatization $automatization, array &$results): bool
    {
        if ($automatization->user_id && $automatization->user) {
            return true;
        }

        $this->appendFailureResult(
            $results,
            $automatization,
            __('messages.automatization_missing_user'),
        );

        return false;
    }

    /**
     * @param array<int, array<string, mixed>> $results
     */
    private function ensureRecipientOrAppendError(Automatization $automatization, array &$results): bool
    {
        if ($automatization->recipient_id && $automatization->recipient) {
            return true;
        }

        $this->appendFailureResult(
            $results,
            $automatization,
            __('messages.automatization_missing_recipient'),
        );

        return false;
    }

    /**
     * @param array<int, array<string, mixed>> $results
     */
    private function appendFailureResult(
        array &$results,
        Automatization $automatization,
        string $error,
    ): void {
        $results[] = [
            'automatization_id' => $automatization->id,
            'type' => $automatization->type->value,
            'success' => false,
            'data' => [],
            'error' => $error,
            'next_trigger' => null,
        ];
    }
}
