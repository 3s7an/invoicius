<?php

declare(strict_types=1);

use App\Http\Controllers\SignedInvoicePdfController;
use App\Http\Middleware\RequireVerifiedEmailToConnect;
use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Servers\LocalInvoiciusServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;
use Laravel\Passport\Http\Middleware\CheckToken;

// Started by Claude Code with "php artisan mcp:start invoicius". It skips the login, so it must never run in production.
if (app()->environment('local')) {
    Mcp::local('invoicius', LocalInvoiciusServer::class);
}

// The public server. Clients sign in with OAuth.
if (config('invoicius.mcp_web_enabled')) {
    Mcp::web('/mcp', InvoiciusServer::class)
        ->middleware(['auth:api', CheckToken::using(Registrar::OAUTH_SCOPE), 'throttle:mcp'])
        ->name('mcp');

    Mcp::oauthRoutes(registration: false);
    Route::post('/oauth/register', OAuthRegisterController::class)
        ->middleware('throttle:oauth-register')
        ->name('mcp.oauth.register');

    // Only the routes of Passport that signing in needs; its own ones are turned off in AppServiceProvider.
    Route::post('/oauth/token', [AccessTokenController::class, 'issueToken'])
        ->middleware('throttle:oauth-token')
        ->name('passport.token');
    Route::get('/oauth/authorize', [AuthorizationController::class, 'authorize'])
        ->middleware(['web', RequireVerifiedEmailToConnect::class])
        ->name('passport.authorizations.authorize');
    Route::middleware(['web', 'auth:web', RequireVerifiedEmailToConnect::class])->group(function (): void {
        Route::post('/oauth/authorize', [ApproveAuthorizationController::class, 'approve'])->name('passport.authorizations.approve');
        Route::delete('/oauth/authorize', [DenyAuthorizationController::class, 'deny'])->name('passport.authorizations.deny');
    });

    Route::get('/invoices/{invoiceId}/pdf/shared', SignedInvoicePdfController::class)
        ->middleware(['web', 'signed', 'throttle:30,1'])
        ->whereNumber('invoiceId')
        ->name('invoices.shared-pdf');
}
