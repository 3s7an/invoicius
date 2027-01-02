<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/** The answer ended before Bob wrote anything: the user stopped him, the time ran out, or the model returned nothing. */
class AnswerInterruptedException extends Exception
{
}
