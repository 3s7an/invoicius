<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\McpServerTool;
use Laravel\Ai\Tools\Request;
use RuntimeException;
use Throwable;

/**
 * A tool of the MCP server used by the chat. The original message of an error may contain SQL with data of a client,
 * so it goes neither to the model and the saved conversation, nor to the log and Sentry.
 */
class SafeMcpTool extends McpServerTool
{
    public const ERROR = 'The app could not load the data. Tell the user to try it again later.';

    public function handle(Request $request): string
    {
        try {
            return parent::handle($request);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->reportSafely($exception);

            throw new RuntimeException(static::ERROR);
        }
    }

    protected function reportSafely(Throwable $exception): void
    {
        report(new RuntimeException(sprintf(
            'The chat tool %s failed: %s at %s:%d',
            $this->name(),
            $exception::class,
            basename($exception->getFile()),
            $exception->getLine(),
        )));
    }
}
