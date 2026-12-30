<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\LocalInvoiciusServer;
use App\Mcp\Tools\ListRecipientsTool;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Facades\Mcp;
use RuntimeException;
use Tests\TestCase;

class LocalInvoiciusServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_acts_as_the_configured_user(): void
    {
        $user = User::factory()->create();
        Recipient::factory()->create(['user_id' => $user->id, 'company_name' => 'Moja Firma']);
        config(['invoicius.mcp_local_user' => $user->email]);

        LocalInvoiciusServer::tool(ListRecipientsTool::class)
            ->assertOk()
            ->assertSee('Moja Firma');
    }

    public function test_it_does_not_start_without_an_existing_user(): void
    {
        config(['invoicius.mcp_local_user' => 'nobody@example.com']);

        $this->expectException(RuntimeException::class);

        LocalInvoiciusServer::tool(ListRecipientsTool::class);
    }

    public function test_it_is_registered_only_in_the_local_environment(): void
    {
        $this->assertNull(Mcp::getLocalServer('invoicius'));
    }
}
