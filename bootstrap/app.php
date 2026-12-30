<?php

use App\Exceptions\DuplicateInvoiceNumberException;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use League\OAuth2\Server\Exception\OAuthServerException;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Caddy reaches the app through a private Docker network. The host is not taken from it.
        $middleware->trustProxies(
            at: 'private_ranges',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An expired token or a wrong request of an app; the app is told about it.
        $exceptions->dontReport(OAuthServerException::class);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('mcp', 'oauth/token', 'oauth/register') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, $request) {
            if (! $request->expectsJson() && $request->isMethod('POST')) {
                if ($e instanceof UniqueConstraintViolationException) {
                    return back()
                        ->withInput()
                        ->with('error', __('messages.invoice_number_taken'));
                }
                if ($e instanceof DuplicateInvoiceNumberException) {
                    return back()
                        ->withInput()
                        ->with('error', $e->getMessage());
                }
            }

            return null;
        });

        Integration::handles($exceptions);
    })->create();
