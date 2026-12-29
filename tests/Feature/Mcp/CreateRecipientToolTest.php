<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Tools\CreateRecipientTool;
use App\Models\Recipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateRecipientToolTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = [
        'company_name' => 'Alfa s.r.o.',
        'street' => 'Hlavná',
        'street_num' => '1',
        'city' => 'Bratislava',
        'zip' => '81101',
        'state' => 'SK',
        'ico' => '12345678',
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function create(array $changes = []): TestResponse
    {
        return InvoiciusServer::actingAs($this->user)->tool(CreateRecipientTool::class, [...self::VALID, ...$changes]);
    }

    public function test_it_creates_a_client_of_the_user(): void
    {
        $this->create()
            ->assertOk()
            ->assertStructuredContentPath('created', true)
            ->assertStructuredContentPath('recipient.company_name', 'Alfa s.r.o.');

        $this->assertDatabaseHas('recipients', ['user_id' => $this->user->id, ...self::VALID]);
    }

    public function test_it_ignores_a_foreign_user_id(): void
    {
        $this->create(['user_id' => User::factory()->create()->id])->assertOk();

        $this->assertSame($this->user->id, Recipient::sole()->user_id);
    }

    public function test_it_removes_spaces_from_numbers_and_stores_blanks_as_null(): void
    {
        $this->create(['ico' => '12 345 678', 'iban' => 'SK31 1200 0000 1987 4263 7541', 'dic' => ' ', 'email' => ''])->assertOk();

        $this->assertDatabaseHas('recipients', [
            'ico' => '12345678',
            'iban' => 'SK3112000000198742637541',
            'dic' => null,
            'email' => null,
        ]);
    }

    public function test_it_returns_the_existing_client_with_the_same_company_id(): void
    {
        $existing = Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Pôvodná', 'ico' => '12 345 678']);

        $this->create()
            ->assertOk()
            ->assertStructuredContentPath('created', false)
            ->assertStructuredContentPath('recipient.id', $existing->id)
            ->assertStructuredContentPath('recipient.company_name', 'Pôvodná');

        $this->assertDatabaseCount('recipients', 1);
    }

    public function test_a_client_of_another_user_is_not_a_duplicate(): void
    {
        Recipient::factory()->create(['ico' => '12345678']);

        $this->create()->assertStructuredContentPath('created', true);
    }

    public function test_clients_without_a_company_id_are_not_duplicates(): void
    {
        Recipient::factory()->create(['user_id' => $this->user->id, 'ico' => null]);

        $this->create(['ico' => null])->assertStructuredContentPath('created', true);
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalid')]
    public function test_it_rejects_invalid_details(array $changes): void
    {
        $this->create($changes)->assertHasErrors();

        $this->assertDatabaseCount('recipients', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalid(): array
    {
        return [
            'no name at all' => [['company_name' => ' ']],
            'no street' => [['street' => null]],
            'no postal code' => [['zip' => '']],
            'company ID too long for an invoice' => [['ico' => str_repeat('1', 21)]],
            'country name instead of its code' => [['state' => 'Slovensko']],
            'bad e-mail' => [['email' => 'alfa']],
        ];
    }
}
