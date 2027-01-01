<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\SentryDataScrubber;
use Exception;
use Illuminate\Database\QueryException;
use PDOException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sentry\Event;
use Sentry\ExceptionDataBag;

class SentryDataScrubberTest extends TestCase
{
    public function test_database_errors_lose_their_values(): void
    {
        $event = Event::createEvent();
        $event->setExceptions([
            new ExceptionDataBag(new QueryException('mysql', 'select ?', ['SK99'], new PDOException('SQLSTATE[23000]: Duplicate entry SK99'))),
            new ExceptionDataBag(new QueryException('mysql', 'select ?', ['SK99'], new Exception('SK99'))),
            new ExceptionDataBag(new RuntimeException('Something else')),
        ]);

        $scrubbed = (new SentryDataScrubber())($event);

        $this->assertSame(
            ['SQLSTATE[23000]', '[Filtered]', 'Something else'],
            array_map(fn (ExceptionDataBag $exception): string => $exception->getValue(), $scrubbed?->getExceptions() ?? []),
        );
    }
}
