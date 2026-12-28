<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\AutomatizationType;
use App\Models\Automatization;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceStatus;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private DashboardService $service;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\CurrencySeeder::class);
        $this->seed(\Database\Seeders\InvoiceStatusSeeder::class);

        $this->user = User::factory()->create();
        $this->service = $this->app->make(DashboardService::class);
    }

    public function test_get_todo_is_empty_for_new_user(): void
    {
        $empty = ['count' => 0, 'amounts' => []];

        $this->assertSame(
            ['overdue' => $empty, 'due_soon' => $empty, 'drafts' => $empty],
            $this->service->getTodo($this->user->id),
        );
    }

    public function test_get_todo_sorts_invoices_by_status_and_due_date(): void
    {
        $make = fn (string $status, int $dueInDays, ?User $user = null): Invoice => Invoice::factory()->create([
            'user_id' => ($user ?? $this->user)->id,
            'currency_id' => Currency::first()->id,
            'invoice_status_id' => InvoiceStatus::where('code', $status)->firstOrFail()->id,
            'due_date' => today()->addDays($dueInDays),
            'total_price' => 100,
        ]);

        $make('sent', -1);
        $make('overdue', -10);
        $make('sent', 0);
        $make('sent', 7);
        $make('sent', 8);
        $make('paid', -10);
        $make('paid', 2);
        $make('draft', -10);
        $make('sent', -1, User::factory()->create());

        $symbol = Currency::first()->symbol;
        $this->assertSame([
            'overdue' => ['count' => 2, 'amounts' => [['amount' => 200.0, 'symbol' => $symbol]]],
            'due_soon' => ['count' => 2, 'amounts' => [['amount' => 200.0, 'symbol' => $symbol]]],
            'drafts' => ['count' => 1, 'amounts' => [['amount' => 100.0, 'symbol' => $symbol]]],
        ], $this->service->getTodo($this->user->id));
    }

    public function test_get_recent_invoices_returns_max_six_ordered_by_created_at(): void
    {
        $currency = \App\Models\Currency::first();
        $status = \App\Models\InvoiceStatus::first();

        for ($i = 1; $i <= 8; $i++) {
            Invoice::factory()->create([
                'user_id' => $this->user->id,
                'number' => "INV-{$i}",
                'currency_id' => $currency->id,
                'invoice_status_id' => $status->id,
                'created_at' => now()->subDays(8 - $i),
            ]);
        }

        $recent = $this->service->getRecentInvoices($this->user->id, 6);

        $this->assertCount(6, $recent);
        $this->assertSame('INV-8', $recent[0]['number']);
    }

    public function test_get_automatization_overview_lists_every_type_even_when_turned_off(): void
    {
        $overview = $this->service->getAutomatizationOverview($this->user->id);

        $this->assertSame(
            array_column(AutomatizationType::cases(), 'value'),
            array_column($overview, 'type'),
        );
        $this->assertSame([0, 0, 0], array_column($overview, 'active_count'));
    }

    public function test_get_automatization_overview_counts_active_ones_of_the_user_and_finds_the_next_run(): void
    {
        $attributes = ['user_id' => $this->user->id, 'type' => AutomatizationType::InvoiceAutoGen];

        Automatization::factory()->create([...$attributes, 'date_trigger' => today()->addDays(9)]);
        Automatization::factory()->create([...$attributes, 'date_trigger' => today()->addDays(4)]);
        Automatization::factory()->inactive()->create([...$attributes, 'date_trigger' => today()->addDay()]);
        Automatization::factory()->create([
            'user_id' => User::factory()->create()->id,
            'type' => AutomatizationType::InvoiceAutoGen,
            'date_trigger' => today()->addDay(),
        ]);

        $overview = array_column($this->service->getAutomatizationOverview($this->user->id), null, 'type');

        $this->assertSame(2, $overview['invoice_auto_gen']['active_count']);
        $this->assertSame(today()->addDays(4)->toDateString(), $overview['invoice_auto_gen']['next_run']);
        $this->assertSame(0, $overview['invoice_report']['active_count']);
    }
}
