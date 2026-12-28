<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceStatus;
use App\Models\Recipient;
use App\Models\User;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\InvoiceStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecipientControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_recipients(): void
    {
        $response = $this->get(route('recipients.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_can_view_recipients(): void
    {
        $response = $this->actingAs($this->user)->get(route('recipients.index'));
        $response->assertOk();
    }

    public function test_recipient_list_includes_the_overdue_amount(): void
    {
        $this->seed(CurrencySeeder::class);
        $this->seed(InvoiceStatusSeeder::class);
        $recipient = Recipient::factory()->create(['user_id' => $this->user->id]);

        foreach (['sent' => 100, 'overdue' => 50, 'paid' => 900] as $status => $total) {
            Invoice::factory()->create([
                'user_id' => $this->user->id,
                'recipient_id' => $recipient->id,
                'currency_id' => Currency::first()->id,
                'invoice_status_id' => InvoiceStatus::where('code', $status)->firstOrFail()->id,
                'due_date' => today()->subDay(),
                'total_price' => $total,
            ]);
        }

        $this->actingAs($this->user)->get(route('recipients.index'))
            ->assertInertia(fn ($page) => $page->where('recipients.0.overdue.0.amount', 150));
    }

    public function test_user_can_view_create_recipient_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('recipients.create'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Recipients/Index')
            ->where('creating', true));
    }

    public function test_user_can_create_recipient(): void
    {
        $response = $this->actingAs($this->user)->post(route('recipients.store'), [
            'name' => 'John Doe',
            'company_name' => 'ACME Corp',
            'street' => 'Main Street',
            'street_num' => '42',
            'city' => 'Bratislava',
            'zip' => '81101',
            'state' => 'SK',
            'ico' => '12345678',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('recipients', [
            'name' => 'John Doe',
            'company_name' => 'ACME Corp',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_store_from_invoice_redirects_to_invoice_create(): void
    {
        $response = $this->actingAs($this->user)->post(route('recipients.store'), [
            'from_invoice' => '1',
            'name' => 'Invoice Client',
            'company_name' => 'Client Corp',
            'street' => 'Main Street',
            'street_num' => '42',
            'city' => 'Bratislava',
            'zip' => '81101',
            'state' => 'SK',
        ]);

        $recipient = Recipient::query()->where('user_id', $this->user->id)->first();

        $response->assertRedirect(route('invoices.create', ['created_recipient_id' => $recipient->id]));
    }

    public function test_store_from_first_steps_returns_to_the_dashboard(): void
    {
        $this->actingAs($this->user)->post(route('recipients.store'), [
            'from_first_steps' => true,
            'company_name' => 'Client Corp',
            'street' => 'Main Street',
            'street_num' => '42',
            'city' => 'Bratislava',
            'zip' => '81101',
            'state' => 'SK',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_store_rejects_client_without_any_name(): void
    {
        $this->actingAs($this->user)->post(route('recipients.store'), [])
            ->assertSessionHasErrors('company_name');
    }

    public function test_store_rejects_missing_required_address_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('recipients.store'), [
            'name' => 'John Doe',
        ]);

        $response->assertSessionHasErrors(['street', 'street_num', 'city', 'zip', 'state']);
    }

    public function test_user_can_edit_own_recipient(): void
    {
        $recipient = Recipient::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)->get(route('recipients.edit', $recipient));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Recipients/Index'));
    }

    public function test_user_can_update_recipient(): void
    {
        $recipient = Recipient::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->put(route('recipients.update', $recipient), [
                'name' => 'Updated Name',
                'company_name' => 'Updated Corp',
                'street' => $recipient->street,
                'street_num' => $recipient->street_num,
                'city' => $recipient->city,
                'zip' => $recipient->zip,
                'state' => $recipient->state,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('recipients', [
            'id' => $recipient->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_user_can_delete_recipient(): void
    {
        $recipient = Recipient::factory()->create(['user_id' => $this->user->id]);

        $response = $this->actingAs($this->user)
            ->delete(route('recipients.destroy', $recipient));

        $response->assertRedirect();
        $this->assertSoftDeleted('recipients', ['id' => $recipient->id]);
    }

    public function test_user_cannot_update_other_users_recipient(): void
    {
        $otherUser = User::factory()->create();
        $recipient = Recipient::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($this->user)
            ->put(route('recipients.update', $recipient), [
                'name' => 'Hacker',
                'street' => $recipient->street,
                'street_num' => $recipient->street_num,
                'city' => $recipient->city,
                'zip' => $recipient->zip,
                'state' => $recipient->state,
            ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_edit_other_users_recipient(): void
    {
        $otherUser = User::factory()->create();
        $recipient = Recipient::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($this->user)->get(route('recipients.edit', $recipient));

        $response->assertForbidden();
    }

    public function test_user_cannot_delete_other_users_recipient(): void
    {
        $otherUser = User::factory()->create();
        $recipient = Recipient::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($this->user)->delete(route('recipients.destroy', $recipient));

        $response->assertForbidden();
    }
}
