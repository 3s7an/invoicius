<?php 

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase {
    use RefreshDatabase;

    public function test_authentificated_user_can_view_dashboard(): void {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void {

        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));

    }

    public function test_dashboard_returns_invoice_stats_for_authenticated_user(): void {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $this->seed(\Database\Seeders\InvoiceStatusSeeder::class);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard/Dashboard')
            ->has('invoice_stats')
            ->has('todo')
            ->has('recent_invoices')
            ->has('automatizations', 3)
        );
    }

    public function test_new_account_gets_first_steps_until_the_first_invoice(): void {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $this->seed(\Database\Seeders\InvoiceStatusSeeder::class);

        $user = User::factory()->create(['iban' => null]);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('currency_symbol', '€')
            ->where('first_steps', ['billing' => false, 'client' => false])
        );

        \App\Models\Invoice::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('first_steps', null));
    }

    public function test_totals_leave_out_other_currencies(): void {
        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $this->seed(\Database\Seeders\InvoiceStatusSeeder::class);

        $user = User::factory()->create();
        $status = \App\Models\InvoiceStatus::where('code', 'draft')->value('id');

        foreach (['€' => 100, '$' => 40] as $symbol => $total) {
            \App\Models\Invoice::factory()->create([
                'user_id' => $user->id,
                'currency_id' => \App\Models\Currency::where('symbol', $symbol)->value('id'),
                'invoice_status_id' => $status,
                'total_price' => $total,
            ]);
        }

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
            ->where('other_currency_count', 1)
            ->where('todo.drafts.count', 2)
            ->where('todo.drafts.amounts', fn ($amounts) => collect($amounts)->pluck('amount', 'symbol')->map(fn ($amount) => (float) $amount)->all() === ['€' => 100.0, '$' => 40.0])
            ->where('invoice_stats.draft', fn ($amount) => (float) $amount === 100.0)
        );
    }
}
