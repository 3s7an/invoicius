<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets guests through, so that Passport can send them to the login and back.
 */
class RequireVerifiedEmailToConnect
{
    public function __construct(
        private readonly EnsureEmailIsVerified $ensureEmailIsVerified,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $request->user() === null
            ? $next($request)
            : $this->ensureEmailIsVerified->handle($request, $next);
    }
}
