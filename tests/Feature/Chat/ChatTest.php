<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Ai\Agents\BobAgent;
use App\Ai\Tools\ConfirmedMcpTool;
use App\Mcp\Servers\InvoiciusServer;
use App\Models\ChatAction;
use App\Models\ChatUsage;
use App\Models\Invoice;
use App\Services\ChatService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\TextResponse;
use RuntimeException;

class ChatTest extends ChatTestCase
{
    private function expensiveAnswer(int $inputTokens): TextResponse
    {
        return new TextResponse('Drahá odpoveď', new TextUsage($inputTokens, 0), new Meta('openrouter', 'anthropic/claude-haiku-5.5'));
    }

    public function test_it_answers_and_remembers_the_conversation(): void
    {
        $this->bobAnswers([new ToolCall('call_1', 'list-recipients', []), 'Máš jedného klienta.', 'Volá sa Alfa.']);

        $events = $this->say('Koľko mám klientov?');
        $conversationId = $this->conversationId($events);

        $this->assertSame(['type' => 'tool', 'tool' => 'list-recipients'], $events[0]);
        $this->assertSame('Máš jedného klienta.', $this->text($events));
        $this->assertSame($conversationId, $this->conversationId($this->say('Ako sa volá?', $conversationId)));
        $this->getJson(route('chat.show'))
            ->assertOk()
            ->assertJsonPath('conversationId', $conversationId)
            ->assertJsonPath('messages.*.text', ['Koľko mám klientov?', 'Máš jedného klienta.', 'Ako sa volá?', 'Volá sa Alfa.'])
            ->assertJsonPath('blocked', null);
    }

    public function test_it_is_hidden_when_switched_off_and_closed_to_guests(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('chat_enabled', true));
        config(['invoicius.chat.enabled' => false]);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('chat_enabled', false));
        $this->getJson(route('chat.show'))->assertNotFound();
        $this->postJson(route('chat.messages'), ['message' => 'Ahoj'])->assertNotFound();

        config(['invoicius.chat.enabled' => true]);
        Auth::logout();
        $this->getJson(route('chat.show'))->assertUnauthorized();
        $this->postJson(route('chat.messages'), ['message' => 'Ahoj'])->assertUnauthorized();
    }

    public function test_instructions_are_shared_with_the_mcp_server_except_asking_in_the_text(): void
    {
        $instructions = BobAgent::make()->instructions();

        $this->assertStringContainsString(InvoiciusServer::INSTRUCTIONS, $instructions);
        $this->assertStringNotContainsString('wait for the user to agree', $instructions);
        $this->assertStringContainsString(today()->toDateString(), $instructions);

        foreach (BobAgent::make()->tools() as $tool) {
            $this->assertSame($tool instanceof ConfirmedMcpTool, str_contains($tool->description(), 'call the tool right away'), $tool->name());
        }
    }

    public function test_the_pdf_link_needs_a_signed_in_user(): void
    {
        $invoice = Invoice::factory()->create(['user_id' => $this->user->id, 'number' => '2027/1']);
        $this->bobAnswers([new ToolCall('call_1', 'get-invoice-pdf', ['id' => $invoice->id]), 'Nech sa páči.']);

        $action = $this->ofType($this->say('Daj mi PDF'), 'action')[0]['action'];

        $this->assertSame([['type' => 'pdf', 'url' => route('invoices.pdf', $invoice)]], $action['links']);
    }

    public function test_a_long_message_is_refused(): void
    {
        $this->bobAnswers([]);

        $this->postJson(route('chat.messages'), ['message' => str_repeat('a', 2001)])->assertJsonValidationErrors('message');
        $this->postJson(route('chat.messages'), ['message' => '   '])->assertJsonValidationErrors('message');
        BobAgent::assertNeverPrompted();
    }

    public function test_it_limits_messages_per_minute(): void
    {
        config(['invoicius.chat.messages_per_minute' => 2]);
        $this->bobAnswers(['1', '2']);
        $conversationId = $this->conversationId($this->say('a'));
        $this->say('b', $conversationId);

        $this->postJson(route('chat.messages'), ['message' => 'c'])->assertTooManyRequests();
    }

    public function test_a_long_conversation_has_to_start_over(): void
    {
        config(['invoicius.chat.max_messages' => 2]);
        $this->bobAnswers(['Ahoj', 'Znova ahoj']);
        $conversationId = $this->conversationId($this->say('a'));

        $this->postJson(route('chat.messages'), ['message' => 'b', 'conversation_id' => $conversationId])
            ->assertStatus(409)->assertJson(['code' => 'conversation_full']);

        $this->deleteJson(route('chat.destroy'))->assertNoContent();
        $this->assertNotSame($conversationId, $this->conversationId($this->say('b')));
        $this->assertSame(1, DB::table('agent_conversations')->count());
        $this->assertSame(2, DB::table('agent_conversation_messages')->count());
    }

    public function test_used_credit_stays_used_after_the_conversation_is_deleted(): void
    {
        // $0.10 per million tokens, so this is $0.60.
        $this->bobAnswers([$this->expensiveAnswer(6_000_000)]);
        $conversationId = $this->conversationId($this->say('Ahoj'));
        $this->assertSame(600_000, ChatUsage::sole()->cost_micros);

        $this->postJson(route('chat.messages'), ['message' => 'b', 'conversation_id' => $conversationId])
            ->assertStatus(402)->assertJson(['code' => 'credit_used']);
        $this->deleteJson(route('chat.destroy'))->assertNoContent();
        $this->postJson(route('chat.messages'), ['message' => 'b'])->assertStatus(402);
        $this->getJson(route('chat.show'))->assertJsonPath('blocked', 'credit_used')->assertJsonPath('messages', []);
    }

    public function test_text_read_from_the_cache_is_counted_cheaper(): void
    {
        $usage = new TextUsage(inputTokens: 1_000_000, outputTokens: 100_000, cacheReadInputTokens: 600_000, cacheWriteInputTokens: 200_000);
        $this->bobAnswers([new TextResponse('Ahoj', $usage, new Meta('openrouter', 'anthropic/claude-haiku-5.5'))]);
        $this->say('Ahoj');

        // 400 000 usual and 600 000 cached tokens, the surcharge for writing 200 000 of them, and the answer.
        $this->assertSame(40_000 + 6_000 + 5_000 + 50_000, ChatUsage::sole()->cost_micros);
    }

    public function test_a_waiting_card_can_be_confirmed_after_the_credit_is_used(): void
    {
        $this->bobAnswers([$this->createInvoiceCall()]);
        $conversationId = $this->conversationId($this->say('Vystav faktúru'));
        ChatUsage::create(['user_id' => $this->user->id, 'model' => 'x', 'input_tokens' => 0, 'cached_tokens' => 0, 'output_tokens' => 0, 'cost_micros' => 500_000]);

        $events = $this->events($this->answer($conversationId, ['call_1' => true]));

        $this->assertSame(['action', 'error', 'done'], array_column($events, 'type'));
        $this->assertSame('credit_used', $events[1]['code']);
        $this->assertSame(1, Invoice::count());
    }

    public function test_the_credit_is_checked_before_every_call_of_the_model(): void
    {
        $this->bobAnswers([function (): ToolCall {
            ChatUsage::create(['user_id' => $this->user->id, 'model' => 'x', 'input_tokens' => 0, 'cached_tokens' => 0, 'output_tokens' => 0, 'cost_micros' => 500_000]);

            return new ToolCall('call_1', 'list-recipients', []);
        }]);

        $events = $this->say('Akých mám klientov?');

        $this->assertSame(['tool', 'error', 'done'], array_column($events, 'type'));
        $this->assertSame('credit_used', $events[1]['code']);
    }

    public function test_the_monthly_limit_of_the_app_blocks_everyone(): void
    {
        ChatUsage::create(['user_id' => null, 'model' => 'x', 'input_tokens' => 0, 'cached_tokens' => 0, 'output_tokens' => 0, 'cost_micros' => 15_000_000]);
        $this->bobAnswers([]);

        $this->postJson(route('chat.messages'), ['message' => 'a'])->assertStatus(503)->assertJson(['code' => 'unavailable']);
        BobAgent::assertNeverPrompted();
    }

    public function test_a_model_without_a_price_or_a_missing_key_is_not_used(): void
    {
        $this->postJson(route('chat.messages'), ['message' => 'a'])->assertStatus(503);

        config(['invoicius.chat.model' => 'unknown/model']);
        $this->bobAnswers([]);
        $this->postJson(route('chat.messages'), ['message' => 'a'])->assertStatus(503);
        BobAgent::assertNeverPrompted();
    }

    public function test_a_failure_is_reported_without_the_content(): void
    {
        $this->bobAnswers([fn () => throw new RuntimeException('tajný obsah správy')]);
        $log = Log::spy();
        Exceptions::fake();

        $events = $this->say('Ahoj');

        $this->assertSame([['type' => 'error', 'code' => 'failed'], ['type' => 'done', 'conversation_id' => null, 'saved' => false]], $events);
        $log->shouldHaveReceived('error')->withArgs(fn (string $message, array $context): bool => ! str_contains($message . json_encode($context, JSON_UNESCAPED_UNICODE), 'tajný'));
        Exceptions::assertNothingReported();
        $this->assertTrue(Cache::lock("chat:{$this->user->id}", 5)->get());
    }

    public function test_an_overloaded_model_has_its_own_message(): void
    {
        $this->bobAnswers([fn () => throw new ProviderOverloadedException('overloaded')]);

        $this->assertSame('overloaded', $this->say('Ahoj')[0]['code']);
    }

    public function test_only_one_answer_runs_at_a_time_and_it_is_saved_after_the_page_is_closed(): void
    {
        $this->bobAnswers(['Dlhá odpoveď Boba']);
        $events = resolve(ChatService::class)->ask($this->user, null, 'Ahoj');
        $events->current();

        $this->postJson(route('chat.messages'), ['message' => 'b'])->assertStatus(409)->assertJson(['code' => 'busy']);
        $this->deleteJson(route('chat.destroy'))->assertStatus(409);
        $this->getJson(route('chat.show'))->assertJsonPath('busy', true);

        // The controller reads the rest even if nobody listens.
        while ($events->valid()) {
            $events->next();
        }
        $this->getJson(route('chat.show'))->assertJsonPath('busy', false)->assertJsonPath('messages.1.text', 'Dlhá odpoveď Boba');
    }

    public function test_a_window_without_the_conversation_does_not_delete_it(): void
    {
        $this->bobAnswers(['Ahoj']);
        $conversationId = $this->conversationId($this->say('Ahoj'));

        $this->postJson(route('chat.messages'), ['message' => 'Som iné okno'])->assertStatus(409)->assertJson(['code' => 'other_conversation']);

        $this->getJson(route('chat.show'))->assertJsonPath('conversationId', $conversationId)->assertJsonCount(2, 'messages');
    }

    public function test_it_is_open_only_to_verified_and_chosen_users(): void
    {
        config(['invoicius.chat.only_for' => ['niekto@example.com']]);
        $this->getJson(route('chat.show'))->assertNotFound();
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('chat_enabled', false));

        config(['invoicius.chat.only_for' => [$this->user->email]]);
        $this->getJson(route('chat.show'))->assertOk();

        $this->user->forceFill(['email_verified_at' => null])->save();
        $this->getJson(route('chat.show'))->assertNotFound();
        $this->get(route('profile.edit'))->assertInertia(fn (AssertableInertia $page) => $page->where('chat_enabled', false));
    }

    public function test_cleaning_leaves_a_conversation_that_is_just_being_continued(): void
    {
        $this->bobAnswers(['Ahoj', 'Som tu']);
        $conversationId = $this->conversationId($this->say('Ahoj'));
        DB::table('agent_conversation_messages')->insert([...(array) DB::table('agent_conversation_messages')->first(), 'id' => 'orphan', 'conversation_id' => 'gone']);
        $this->travel(25)->hours();

        $lock = Cache::lock("chat:{$this->user->id}", 60);
        $lock->get();
        $this->artisan('chat:prune')->assertSuccessful();
        $lock->release();
        $this->assertSame(1, DB::table('agent_conversations')->count());
        $this->assertSame(2, DB::table('agent_conversation_messages')->count());

        $events = resolve(ChatService::class)->ask($this->user, $conversationId, 'Si tu?');
        $events->current();
        $this->assertTrue(now()->isSameHour(DB::table('agent_conversations')->value('updated_at')));
    }

    public function test_an_answer_running_while_the_account_is_deleted_leaves_nothing_behind(): void
    {
        $this->bobAnswers(['Dlhá odpoveď']);
        $events = resolve(ChatService::class)->ask($this->user, null, 'Ahoj');
        $events->current();
        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        while ($events->valid()) {
            $events->next();
        }

        $this->assertSame(0, DB::table('agent_conversations')->count());
        $this->assertSame(0, DB::table('agent_conversation_messages')->count());
        $this->assertSame([null], ChatUsage::pluck('user_id')->all());
    }

    public function test_an_empty_answer_returns_the_message_and_is_still_paid(): void
    {
        $this->bobAnswers(['']);

        $events = $this->say('Ahoj');

        $this->assertSame([['type' => 'error', 'code' => 'failed'], ['type' => 'done', 'conversation_id' => null, 'saved' => false]], $events);
        $this->assertSame(1, ChatUsage::count());
    }

    public function test_old_conversations_are_deleted(): void
    {
        $this->bobAnswers(['Ahoj']);
        $this->say('Ahoj');
        $this->travel(23)->hours();
        $this->artisan('chat:prune')->assertSuccessful();
        $this->assertSame(1, DB::table('agent_conversations')->count());

        $this->travel(2)->hours();
        $this->artisan('chat:prune')->assertSuccessful();

        $this->assertSame(0, DB::table('agent_conversations')->count());
        $this->assertSame(0, DB::table('agent_conversation_messages')->count());
        $this->assertSame(1, ChatUsage::count());
    }

    public function test_deleting_the_account_deletes_the_conversation(): void
    {
        $this->bobAnswers([$this->createInvoiceCall(), 'Hotovo.']);
        $this->events($this->answer($this->conversationId($this->say('Vystav faktúru')), ['call_1' => true]));

        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertSame(0, DB::table('agent_conversations')->count());
        $this->assertSame(0, DB::table('agent_conversation_messages')->count());
        $this->assertSame(0, ChatAction::count());
        $this->assertSame([null, null], ChatUsage::pluck('user_id')->all());
    }
}
