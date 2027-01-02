<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Ai\Agents\BobAgent;
use App\Models\Recipient;
use App\Models\User;
use App\Models\VatType;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\InvoiceStatusSeeder;
use Database\Seeders\VatTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Ai\Responses\Data\ToolCall;
use Tests\TestCase;

abstract class ChatTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Recipient $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CurrencySeeder::class, InvoiceStatusSeeder::class, VatTypeSeeder::class]);
        $this->user = User::factory()->create(['default_vat_type_id' => VatType::where('code', '23')->value('id')]);
        $this->recipient = Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Alfa', 'ico' => '12345678', 'state' => 'SK']);
        $this->actingAs($this->user);
    }

    /**
     * @param array<int, mixed> $answers what the model does, one entry per call
     */
    protected function bobAnswers(array $answers): void
    {
        BobAgent::fake($answers)->preventStrayPrompts();
    }

    /**
     * @param array<string, mixed> $changes
     */
    protected function createInvoiceCall(string $id = 'call_1', array $changes = []): ToolCall
    {
        return new ToolCall($id, 'create-invoice', [
            'recipient_id' => $this->recipient->id,
            'items' => [['name' => 'Vývoj', 'quantity' => 10, 'unit' => 'hrs', 'unit_price' => 40]],
            ...$changes,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function say(string $message, ?string $conversationId = null): array
    {
        return $this->events($this->postJson(route('chat.messages'), ['message' => $message, 'conversation_id' => $conversationId]));
    }

    /**
     * @param array<string, bool> $answers
     * @param array<string, string>|null $versions what the user saw; the current cards if left out
     */
    protected function answer(string $conversationId, array $answers, ?array $versions = null): TestResponse
    {
        $versions ??= array_column($this->getJson(route('chat.show'))->json('cards') ?? [], 'version', 'id');

        return $this->postJson(route('chat.decisions', $conversationId), [
            'decisions' => array_map(
                fn (string $id, bool $approved): array => ['id' => $id, 'approved' => $approved, 'version' => $versions[$id] ?? null],
                array_keys($answers),
                $answers,
            ),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function events(TestResponse $response): array
    {
        $response->assertOk();
        $lines = array_filter(explode("\n\n", $response->streamedContent()));
        $this->assertSame('data: </stream>', array_pop($lines));

        return array_values(array_map(fn (string $line): array => json_decode(substr($line, 6), true, flags: JSON_THROW_ON_ERROR), $lines));
    }

    /**
     * @param list<array<string, mixed>> $events
     * @return list<array<string, mixed>>
     */
    protected function ofType(array $events, string $type): array
    {
        return array_values(array_filter($events, fn (array $event): bool => $event['type'] === $type));
    }

    /**
     * @param list<array<string, mixed>> $events
     */
    protected function text(array $events): string
    {
        return implode('', array_column($this->ofType($events, 'text'), 'delta'));
    }

    /**
     * @param list<array<string, mixed>> $events
     */
    protected function conversationId(array $events): string
    {
        $done = end($events);
        $this->assertSame('done', $done['type']);

        return $done['conversation_id'];
    }
}
