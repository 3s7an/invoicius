<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Tools\ListRecipientsTool;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListRecipientsToolTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_it_lists_only_the_users_own_clients(): void
    {
        Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Moja Firma']);
        Recipient::factory()->create(['company_name' => 'Cudzia Firma', 'user_id' => User::factory()]);

        InvoiciusServer::actingAs($this->user)
            ->tool(ListRecipientsTool::class)
            ->assertOk()
            ->assertSee(['Moja Firma', '"total":1'])
            ->assertDontSee('Cudzia Firma');
    }

    public function test_it_searches_by_name_and_company_id(): void
    {
        Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Alfa', 'name' => 'Jana', 'ico' => '11111111']);
        Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Beta', 'name' => 'Peter', 'ico' => '22222222']);

        foreach (['alf', 'Jana', '1111'] as $search) {
            InvoiciusServer::actingAs($this->user)
                ->tool(ListRecipientsTool::class, ['search' => $search])
                ->assertOk()
                ->assertSee('Alfa')
                ->assertDontSee('Beta');
        }
    }

    public function test_it_treats_wildcards_in_the_search_as_text(): void
    {
        Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Alfa']);

        InvoiciusServer::actingAs($this->user)
            ->tool(ListRecipientsTool::class, ['search' => '%'])
            ->assertSee('"total":0');
    }

    public function test_it_limits_the_list_and_returns_the_total(): void
    {
        Recipient::factory()->count(21)->create(['user_id' => $this->user->id, 'company_name' => 'Firma']);

        $response = InvoiciusServer::actingAs($this->user)->tool(ListRecipientsTool::class);

        $response->assertSee('"total":21');
        $response->assertStructuredContent(fn ($json) => $json->has('recipients', 20)->etc());
    }

    public function test_it_rejects_an_invalid_search(): void
    {
        InvoiciusServer::actingAs($this->user)
            ->tool(ListRecipientsTool::class, ['search' => ['Alfa']])
            ->assertHasErrors();
    }
}
