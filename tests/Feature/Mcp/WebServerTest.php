<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Models\Invoice;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The public MCP server with its whole sign-in, over HTTP like Claude uses it.
 */
class WebServerTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = 'https://claude.ai/api/mcp/auth_callback';

    private const VERIFIER = 'a-long-enough-code-verifier-for-the-tests-1234567890';

    /** @var array{private: string, public: string}|null */
    private static ?array $keys = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (self::$keys === null) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $private);
            self::$keys = ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
        }

        config(['passport.private_key' => self::$keys['private'], 'passport.public_key' => self::$keys['public']]);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function callTool(?string $token, string $tool = 'list-recipients', array $arguments = []): TestResponse
    {
        // Each request signs in again, as it would on the server.
        $this->app['auth']->forgetGuards();

        return $this->withHeaders($token === null ? [] : ['Authorization' => "Bearer {$token}"])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => $tool, 'arguments' => (object) $arguments],
        ]);
    }

    private function registerClient(string $callback = self::CALLBACK): string
    {
        return $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => [$callback]])
            ->assertCreated()
            ->json('client_id');
    }

    /**
     * @param array<string, string> $extra
     */
    private function authorizeUrl(string $clientId, array $extra = []): string
    {
        $query = [
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => self::CALLBACK,
            'scope' => 'mcp:use',
            'state' => 'the-state',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', self::VERIFIER, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            ...$extra,
        ];
        // Laravel remembers the address with sorted parameters.
        ksort($query);

        return '/oauth/authorize?' . http_build_query($query);
    }

    /**
     * Allows the app on the consent page and exchanges the code.
     *
     * @return array{access_token: string, refresh_token: string}
     */
    private function allow(string $clientId, string $url): array
    {
        $authToken = $this->get($url)->assertOk()->inertiaProps('auth_token');
        $location = $this->post('/oauth/authorize', ['auth_token' => $authToken])->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK . '?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('the-state', $query['state']);

        return $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => self::VERIFIER,
            'code' => $query['code'],
        ])->assertOk()->json();
    }

    /**
     * @return array{access_token: string, refresh_token: string}
     */
    private function connect(User $user, ?string $clientId = null): array
    {
        $clientId ??= $this->registerClient();

        return $this->actingAs($user, 'web')->allow($clientId, $this->authorizeUrl($clientId));
    }

    /**
     * @param array{refresh_token: string} $tokens
     */
    private function refresh(string $clientId, array $tokens): TestResponse
    {
        return $this->postJson('/oauth/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $clientId,
            'refresh_token' => $tokens['refresh_token'],
        ]);
    }

    public function test_nothing_is_public_when_it_is_turned_off(): void
    {
        $_ENV['MCP_WEB_ENABLED'] = $_SERVER['MCP_WEB_ENABLED'] = 'false';
        putenv('MCP_WEB_ENABLED=false');

        try {
            $this->refreshApplication();
            $this->withoutVite();

            $this->postJson('/mcp')->assertNotFound();
            $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertNotFound();
            $this->getJson('/.well-known/oauth-authorization-server')->assertNotFound();
            $this->getJson('/oauth/authorize')->assertNotFound();
            $this->postJson('/oauth/token')->assertNotFound();
            $this->postJson('/oauth/register')->assertNotFound();
            $this->get('/invoices/1/pdf/shared')->assertNotFound();
            $this->get('/ai')->assertNotFound();
        } finally {
            $_ENV['MCP_WEB_ENABLED'] = $_SERVER['MCP_WEB_ENABLED'] = 'true';
            putenv('MCP_WEB_ENABLED=true');
        }
    }

    public function test_profile_does_not_offer_connecting_when_it_is_turned_off(): void
    {
        config(['invoicius.mcp_web_enabled' => false]);

        $this->actingAs(User::factory()->create(), 'web')
            ->get('/profile')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('mcp', null));
    }

    public function test_without_a_valid_token_it_points_to_the_sign_in(): void
    {
        foreach ([null, 'nonsense'] as $token) {
            $header = $this->callTool($token)->assertUnauthorized()->headers->get('WWW-Authenticate');
            $this->assertStringContainsString('/.well-known/oauth-protected-resource/mcp', (string) $header);
        }

        // Even without asking for JSON it must not redirect to the login page.
        $this->post('/mcp')->assertUnauthorized();

        $server = $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->json('authorization_servers.0');
        $this->assertSame(url('/'), $server);
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('registration_endpoint', url('/oauth/register'))
            ->assertJsonPath('token_endpoint', url('/oauth/token'));
    }

    public function test_session_of_the_web_app_is_not_enough(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
    }

    public function test_user_connects_after_signing_in_and_sees_only_own_data(): void
    {
        $user = User::factory()->create();
        $stranger = User::factory()->create();
        Recipient::factory()->create(['user_id' => $user->id, 'company_name' => 'Moja Firma']);
        $foreign = Recipient::factory()->create(['user_id' => $stranger->id, 'company_name' => 'Cudzia Firma']);
        $clientId = $this->registerClient();
        $url = $this->authorizeUrl($clientId);

        $this->get($url)->assertRedirect(route('login'));
        // Inertia has to leave for a full page load.
        $this->post('/login', ['email' => $user->email, 'password' => 'password'], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', url($url));
        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Auth/ConnectApp')
            ->where('app_name', 'Claude')
            ->where('app_host', 'claude.ai')
            ->where('email', $user->email));

        $token = $this->allow($clientId, $url)['access_token'];

        $this->callTool($token)->assertOk()->assertSee('Moja Firma')->assertDontSee('Cudzia Firma');
        $this->callTool($token, 'update-recipient', ['id' => $foreign->id, 'city' => 'Hack'])->assertJsonPath('result.isError', true);
        $this->assertNotSame('Hack', $foreign->fresh()->city);
    }

    public function test_new_user_verifies_the_email_and_continues_connecting(): void
    {
        Notification::fake();
        $clientId = $this->registerClient();
        $url = $this->authorizeUrl($clientId);
        $this->get($url)->assertRedirect(route('login'));

        $this->post('/register', [
            'name' => 'Nový',
            'email' => 'novy@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location', url($url));

        $this->get($url)->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'novy@example.com')->sole();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertRedirect(url($url));

        $this->callTool($this->allow($clientId, $url)['access_token'])->assertOk();
    }

    public function test_user_can_refuse(): void
    {
        $url = $this->authorizeUrl($this->registerClient());
        $authToken = $this->actingAs(User::factory()->create(), 'web')->get($url)->inertiaProps('auth_token');

        $location = $this->delete('/oauth/authorize', ['auth_token' => $authToken])->assertRedirect()->headers->get('Location');

        $this->assertStringContainsString('error=access_denied', (string) $location);
        $this->assertSame(0, Passport::token()->count());
    }

    public function test_code_is_useless_without_the_verifier(): void
    {
        $clientId = $this->registerClient();
        $authToken = $this->actingAs(User::factory()->create(), 'web')->get($this->authorizeUrl($clientId))->inertiaProps('auth_token');
        parse_str((string) parse_url((string) $this->post('/oauth/authorize', ['auth_token' => $authToken])->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'redirect_uri' => self::CALLBACK,
            'code_verifier' => str_repeat('x', 50),
            'code' => $query['code'],
        ])->assertStatus(400);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function callbacks(): array
    {
        return [
            'Claude' => ['https://claude.ai/api/mcp/auth_callback', true],
            'Claude, the other domain' => ['https://claude.com/api/mcp/auth_callback', true],
            'Claude Code' => ['http://localhost:54321/callback', true],
            'another website' => ['https://evil.example/callback', false],
            'a similar domain' => ['https://claude.ai.evil.example/callback', false],
            'a user name in front' => ['https://claude.ai@evil.example/callback', false],
            'without encryption' => ['http://claude.ai/callback', false],
        ];
    }

    #[DataProvider('callbacks')]
    public function test_only_claude_can_register(string $callback, bool $allowed): void
    {
        $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => [$callback]])
            ->assertStatus($allowed ? 201 : 400);
    }

    public function test_token_without_the_scope_is_refused(): void
    {
        Passport::actingAs(User::factory()->create(), []);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertForbidden();
    }

    public function test_access_token_expires_in_an_hour_and_can_be_refreshed_for_thirty_days(): void
    {
        $clientId = $this->registerClient();
        $tokens = $this->connect(User::factory()->create(), $clientId);

        $this->travel(61)->minutes();
        $this->assertTrue(Passport::token()->sole()->expires_at->isPast());

        $newTokens = $this->refresh($clientId, $tokens)->assertOk()->json();
        $this->callTool($newTokens['access_token'])->assertOk();
        $this->refresh($clientId, $tokens)->assertStatus(400);
        $this->assertEqualsWithDelta(30, now()->diffInDays(Passport::refreshToken()->where('revoked', false)->sole()->expires_at), 0.1);
    }

    public function test_user_sees_and_disconnects_the_app(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        $tokens = $this->connect($user, $clientId);
        $strangerToken = $this->connect(User::factory()->create(), $clientId)['access_token'];

        $this->actingAs($user, 'web')->get('/profile')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mcp.url', url('/mcp'))
            ->has('mcp.apps', 1)
            ->where('mcp.apps.0.id', $clientId)
            ->where('mcp.apps.0.name', 'Claude'));

        $this->delete("/profile/connected-apps/{$clientId}")->assertRedirect('/profile');

        $this->get('/profile')->assertInertia(fn (AssertableInertia $page) => $page->has('mcp.apps', 0));
        $this->callTool($tokens['access_token'])->assertUnauthorized();
        $this->refresh($clientId, $tokens)->assertStatus(400);
        $this->callTool($strangerToken)->assertOk();
    }

    public function test_password_change_and_account_deletion_disconnect_all_apps(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();

        $tokens = $this->connect($user, $clientId);
        $this->actingAs($user, 'web')->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();
        $this->callTool($tokens['access_token'])->assertUnauthorized();
        $this->refresh($clientId, $tokens)->assertStatus(400);

        $tokens = $this->connect($user, $clientId);
        $this->actingAs($user, 'web')->delete('/profile', ['password' => 'new-password'])->assertRedirect('/');
        $this->callTool($tokens['access_token'])->assertUnauthorized();
        $this->refresh($clientId, $tokens)->assertStatus(400);
    }

    public function test_password_reset_disconnects_all_apps(): void
    {
        $user = User::factory()->create();
        $tokens = $this->connect($user);
        $this->app['auth']->guard('web')->logout();

        $this->post('/reset-password', [
            'token' => $this->app['auth.password.broker']->createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $this->callTool($tokens['access_token'])->assertUnauthorized();
    }

    public function test_invoice_pdf_link_works_without_signing_in_until_it_expires(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create(['user_id' => $user->id]);
        $foreign = Invoice::factory()->create();
        $token = $this->connect($user)['access_token'];

        $this->callTool($token, 'get-invoice-pdf', ['id' => $foreign->id])->assertJsonPath('result.isError', true);
        $url = $this->callTool($token, 'get-invoice-pdf', ['id' => $invoice->id])->json('result.structuredContent.url');

        $this->flushHeaders();
        $this->app['auth']->guard('web')->logout();
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(str_replace("/{$invoice->id}/", "/{$foreign->id}/", $url))->assertForbidden();
        $this->travel(11)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_requests_are_limited_per_user(): void
    {
        $token = $this->connect(User::factory()->create())['access_token'];
        $strangerToken = $this->connect(User::factory()->create())['access_token'];

        for ($i = 0; $i < 60; $i++) {
            $this->callTool($token)->assertOk();
        }

        $this->callTool($token)->assertTooManyRequests();
        $this->callTool($strangerToken)->assertOk();
    }

    public function test_address_and_https_are_taken_only_from_the_proxy(): void
    {
        $headers = ['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'evil.example'];
        $url = fn (string $proxy): string => $this->withServerVariables(['REMOTE_ADDR' => $proxy])
            ->withHeaders($headers)
            ->getJson('http://invoicius.test/.well-known/oauth-protected-resource/mcp')
            ->json('resource');

        $this->assertSame('https://invoicius.test/mcp', $url('172.18.0.2'));
        $this->assertSame('203.0.113.7', request()->ip());
        $this->assertSame('http://invoicius.test/mcp', $url('198.51.100.1'));
        $this->assertSame('198.51.100.1', request()->ip());
    }
}
