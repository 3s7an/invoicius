<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\ChatUsageService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureChatIsEnabled
{
    public function __construct(
        private readonly ChatUsageService $usage,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->usage->isOpenTo($request->user()), 404);

        return $next($request);
    }
}
