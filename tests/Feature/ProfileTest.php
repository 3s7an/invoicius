<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InvoiceDesign;
use App\Models\Currency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $this->seed(\Database\Seeders\VatTypeSeeder::class);
    }

    public function test_guest_cannot_access_profile(): void
    {
        $response = $this->get('/profile');

        $response->assertRedirect(route('login'));
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('currencies')
            ->has('vat_types'));
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_saving_the_profile_does_not_use_up_the_limit_of_the_verification_link(): void
    {
        $user = User::factory()->unverified()->create();

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)->patch(route('profile.update'), ['name' => "Meno {$attempt}", 'email' => $user->email])->assertSessionHasNoErrors();
        }

        $this->patch(route('profile.update'), ['name' => 'Meno', 'email' => $user->email])->assertTooManyRequests();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]))->assertRedirect();
        $this->assertTrue($user->fresh()?->hasVerifiedEmail());
    }

    public function test_user_can_update_profile_details(): void
    {
        $user = User::factory()->create();
        $currency = Currency::first();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.details.update'), [
                'street' => 'Hlavná',
                'street_num' => '12',
                'city' => 'Bratislava',
                'zip' => '81101',
                'state' => 'SK',
                'iban' => 'SK3112000000198742637541',
                'currency_id' => $currency->id,
            ]);

        $response->assertRedirect(route('profile.edit'));
        $user->refresh();

        $this->assertSame('Hlavná', $user->street);
        $this->assertSame('Bratislava', $user->city);
        $this->assertSame($currency->id, $user->currency_id);
    }

    public function test_user_can_upload_company_logo_via_profile_details(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.details.update'), [
                'company_logo' => UploadedFile::fake()->image('logo.png'),
            ]);

        $response->assertRedirect(route('profile.edit'));
        $user->refresh();

        $this->assertNotNull($user->companyLogo);
        Storage::disk('public')->assertExists($user->companyLogo->link);
    }

    public function test_profile_details_rejects_invalid_company_logo(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.details.update'), [
                'company_logo' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors(['company_logo']);
    }

    public function test_user_can_update_invoice_settings_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.invoice-settings.update'), [
                'company_logo' => UploadedFile::fake()->image('invoice-logo.png'),
            ]);

        $response->assertRedirect(route('profile.edit'));
        $user->refresh();

        $this->assertNotNull($user->companyLogo);
    }

    public function test_user_can_choose_the_invoice_design(): void
    {
        $user = User::factory()->create();
        $this->assertSame(InvoiceDesign::Clean, $user->fresh()->invoice_design);

        $this->actingAs($user)
            ->patch(route('profile.invoice-settings.update'), ['invoice_design' => 'receipt'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');
        $this->assertSame(InvoiceDesign::Receipt, $user->fresh()->invoice_design);

        $this->actingAs($user)
            ->patch(route('profile.invoice-settings.update'), ['invoice_design' => 'unknown'])
            ->assertSessionHasErrors('invoice_design');
        $this->assertSame(InvoiceDesign::Receipt, $user->fresh()->invoice_design);

        $this->actingAs($user)->get('/profile')
            ->assertInertia(fn ($page) => $page->where('auth.user.invoice_design', 'receipt'));
    }
}
