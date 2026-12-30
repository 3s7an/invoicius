<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Tools\UpdateRecipientTool;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UpdateRecipientToolTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Recipient $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->recipient = Recipient::factory()->create([
            'user_id' => $this->user->id,
            'company_name' => 'Alfa s.r.o.',
            'name' => null,
            'dic' => null,
            'email' => 'alfa@example.com',
        ]);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function update(array $changes): TestResponse
    {
        return InvoiciusServer::actingAs($this->user)->tool(UpdateRecipientTool::class, ['id' => $this->recipient->id, ...$changes]);
    }

    public function test_it_changes_only_the_given_details(): void
    {
        $before = $this->recipient->fresh()->only(['company_name', 'street', 'city', 'ico', 'email']);

        $this->update(['dic' => '20 2027 3893', 'ic_dph' => 'SK2020273893'])
            ->assertOk()
            ->assertStructuredContentPath('recipient.dic', '2020273893');

        $this->assertDatabaseHas('recipients', [
            'id' => $this->recipient->id,
            ...$before,
            'dic' => '2020273893',
            'ic_dph' => 'SK2020273893',
        ]);
    }

    public function test_an_empty_text_deletes_the_detail(): void
    {
        $this->update(['email' => ''])->assertOk();

        $this->assertNull($this->recipient->fresh()->email);
    }

    public function test_it_does_not_touch_clients_of_others(): void
    {
        $foreign = Recipient::factory()->create(['company_name' => 'Cudzia']);

        $this->update(['id' => $foreign->id, 'company_name' => 'Zmenená'])->assertHasErrors(['not found']);

        $this->assertSame('Cudzia', $foreign->fresh()->company_name);
    }

    public function test_it_ignores_a_foreign_user_id(): void
    {
        $this->update(['user_id' => User::factory()->create()->id, 'city' => 'Nitra'])->assertOk();

        $this->assertSame($this->user->id, $this->recipient->fresh()->user_id);
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalid')]
    public function test_it_rejects_invalid_changes(array $changes): void
    {
        $before = $this->recipient->fresh()->getAttributes();

        $this->update($changes)->assertHasErrors();

        $this->assertSame($before, $this->recipient->fresh()->getAttributes());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalid(): array
    {
        return [
            'nothing to change' => [[]],
            'no name left' => [['company_name' => '']],
            'no street' => [['street' => ' ']],
            'bad e-mail' => [['email' => 'alfa']],
        ];
    }
}
