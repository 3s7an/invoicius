<?php

declare(strict_types=1);

namespace App\Providers;

use App\Automatizations\Handlers\InvoiceAutoGenerationHandler;
use App\Automatizations\Handlers\InvoiceDueReminderHandler;
use App\Automatizations\Handlers\InvoiceReportHandler;
use App\Models\Automatization;
use App\Models\Invoice;
use App\Models\Recipient;
use App\Models\User;
use App\Policies\AutomatizationPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\RecipientPolicy;
use App\Services\AutomatizationProcessor;
use App\Services\AutomatizationService;
use App\Services\ChatUsageService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Ai\Events\StepCompleted;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(function ($app): \App\Services\AutomatizationProcessor {
            $processor = new AutomatizationProcessor();
            $processor->registerHandler($app->make(InvoiceAutoGenerationHandler::class));
            $processor->registerHandler($app->make(InvoiceReportHandler::class));
            $processor->registerHandler($app->make(InvoiceDueReminderHandler::class));

            return $processor;
        });

        // The few that the MCP server needs are in routes/ai.php.
        Passport::ignoreRoutes();
        Passport::$deviceCodeGrantEnabled = false;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Recipient::class, RecipientPolicy::class);
        Gate::policy(Automatization::class, AutomatizationPolicy::class);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Vite::prefetch(concurrency: 3);

        $this->configureMcpSignIn();
        $this->configureChat();

        // Every new account gets a credit for Bob and an e-mail from us, so nobody should make them in bulk.
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(20)
            ->by((string) $request->ip())
            ->response(fn () => throw ValidationException::withMessages(['email' => __('messages.too_many_registrations')])));
    }

    private function configureChat(): void
    {
        RateLimiter::for('chat', fn (Request $request): Limit => Limit::perMinute(config('invoicius.chat.messages_per_minute'))->by((string) $request->user()?->getAuthIdentifier()));
        // Apart from the messages, so a card can always be answered.
        RateLimiter::for('chat-decisions', fn (Request $request): Limit => Limit::perMinute(config('invoicius.chat.decisions_per_minute'))->by((string) $request->user()?->getAuthIdentifier()));
        Event::listen(StepCompleted::class, [ChatUsageService::class, 'record']);
    }

    private function configureMcpSignIn(): void
    {
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::setDefaultScope(Registrar::OAUTH_SCOPE);
        Passport::authorizationView(fn (array $parameters): Response => $this->connectPage(
            $parameters['request'],
            $parameters['client'],
            $parameters['user'],
            $parameters['authToken'],
        ));

        RateLimiter::for('mcp', fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->user()?->getAuthIdentifier()));
        // Claude signs all its users in from a few shared addresses, so these are high.
        RateLimiter::for('oauth-register', fn (Request $request): Limit => Limit::perHour(200)->by((string) $request->ip()));
        RateLimiter::for('oauth-token', fn (Request $request): Limit => Limit::perMinute(300)->by((string) $request->ip()));
    }

    private function connectPage(Request $request, Client $client, User $user, string $authToken): Response
    {
        $redirectUri = $request->query('redirect_uri') ?? $client->redirect_uris[0] ?? '';

        return Inertia::render('Auth/ConnectApp', [
            'app_name' => $client->name,
            // The app picks its own name, but the address it returns to is checked.
            'app_host' => parse_url((string) $redirectUri, PHP_URL_HOST) ?: '',
            'email' => $user->email,
            'auth_token' => $authToken,
            'csrf_token' => csrf_token(),
        ])->toResponse($request);
    }
}
