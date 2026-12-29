<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Tools\GetInvoiceStatsTool;
use App\Mcp\Tools\GetInvoiceTool;
use App\Mcp\Tools\ListInvoicesTool;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceStatus;
use App\Models\Recipient;
use App\Models\User;
use App\Models\VatType;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\InvoiceStatusSeeder;
use Database\Seeders\VatTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceReadToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CurrencySeeder::class, InvoiceStatusSeeder::class, VatTypeSeeder::class]);
        $this->user = User::factory()->create();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function invoice(string $number, string $status = 'sent', array $attributes = [], string $currency = '€'): Invoice
    {
        return Invoice::factory()->create([
            'user_id' => $this->user->id,
            'number' => $number,
            'invoice_status_id' => InvoiceStatus::where('code', $status)->value('id'),
            'currency_id' => Currency::where('symbol', $currency)->value('id'),
            ...$attributes,
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     * @param list<string> $expected
     */
    #[DataProvider('filters')]
    public function test_list_invoices_filters(array $filters, array $expected): void
    {
        $this->invoice('A-1', 'draft', ['issue_date' => '2026-01-10', 'recipient_name' => 'Alfa']);
        $this->invoice('A-2', 'sent', ['issue_date' => '2026-02-10', 'due_date' => today()->addDay()]);
        $this->invoice('A-3', 'sent', ['issue_date' => '2026-03-10', 'due_date' => today()->subDay()]);
        $this->invoice('A-4', 'overdue', ['issue_date' => '2026-04-10', 'due_date' => today()->subDays(5)]);
        $this->invoice('A-5', 'paid', ['issue_date' => '2026-05-10', 'due_date' => today()->subDays(5)]);

        InvoiciusServer::actingAs($this->user)
            ->tool(ListInvoicesTool::class, $filters)
            ->assertOk()
            ->assertStructuredContentPath('total', count($expected))
            ->assertStructuredContentPath('invoices.*.number', $expected);
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function filters(): array
    {
        return [
            'none, newest first' => [[], ['A-5', 'A-4', 'A-3', 'A-2', 'A-1']],
            'draft' => [['status' => 'draft'], ['A-1']],
            'paid' => [['status' => 'paid'], ['A-5']],
            'overdue includes those not yet marked' => [['status' => 'overdue'], ['A-4', 'A-3']],
            'client name' => [['search' => 'alf'], ['A-1']],
            'number' => [['search' => 'A-3'], ['A-3']],
            'period, both days included' => [['issued_from' => '2026-02-10', 'issued_to' => '2026-03-10'], ['A-3', 'A-2']],
        ];
    }

    public function test_list_invoices_filters_by_client(): void
    {
        $recipient = Recipient::factory()->create(['user_id' => $this->user->id]);
        $this->invoice('A-1', attributes: ['recipient_id' => $recipient->id]);
        $this->invoice('A-2');

        InvoiciusServer::actingAs($this->user)
            ->tool(ListInvoicesTool::class, ['recipient_id' => $recipient->id])
            ->assertStructuredContentPath('invoices.*.number', ['A-1']);
    }

    public function test_list_invoices_sums_all_matches_per_currency(): void
    {
        foreach (range(1, 21) as $i) {
            $this->invoice("A-{$i}");
        }
        $this->invoice('B-1', currency: '$');

        InvoiciusServer::actingAs($this->user)
            ->tool(ListInvoicesTool::class)
            ->assertStructuredContentPath('total', 22)
            ->assertStructuredContentCount(20, 'invoices')
            ->assertSee(['2100', '"symbol":"$"']);
    }

    public function test_list_invoices_rejects_invalid_filters(): void
    {
        foreach ([['status' => 'lost'], ['issued_from' => '10.2.2026']] as $filters) {
            InvoiciusServer::actingAs($this->user)
                ->tool(ListInvoicesTool::class, $filters)
                ->assertHasErrors();
        }
    }

    public function test_get_invoice_returns_the_detail_by_id_and_number(): void
    {
        $invoice = $this->invoice('A-1', attributes: ['recipient_name' => 'Alfa', 'due_date' => today()->subDay()]);
        $invoice->items()->create([
            'name' => 'Vývoj',
            'quantity' => 12,
            'unit' => 'hrs',
            'unit_price' => 40,
            'unit_wo_vat' => 40,
            'line_wo_vat' => 480,
            'vat' => 110.40,
            'line_total' => 590.40,
            'position' => 0,
            'vat_type_id' => VatType::where('code', '23')->value('id'),
        ]);

        foreach ([['id' => $invoice->id], ['number' => 'A-1']] as $arguments) {
            InvoiciusServer::actingAs($this->user)
                ->tool(GetInvoiceTool::class, $arguments)
                ->assertOk()
                ->assertStructuredContentPath('number', 'A-1')
                ->assertStructuredContentPath('past_due', true)
                ->assertStructuredContentPath('items.0.name', 'Vývoj')
                ->assertStructuredContentPath('items.0.vat_code', '23')
                ->assertStructuredContentPath('edit_url', route('invoices.edit', $invoice));
        }
    }

    public function test_get_invoice_requires_an_id_or_a_number(): void
    {
        InvoiciusServer::actingAs($this->user)->tool(GetInvoiceTool::class)->assertHasErrors();
    }

    public function test_get_invoice_stats_covers_the_main_currency(): void
    {
        $this->invoice('A-1', 'paid');
        $this->invoice('A-2', 'draft');
        $this->invoice('A-3', 'sent', ['due_date' => today()->subDay()]);
        $this->invoice('B-1', 'paid', currency: '$');

        InvoiciusServer::actingAs($this->user)
            ->tool(GetInvoiceStatsTool::class)
            ->assertOk()
            ->assertStructuredContentFragment([
                'currency' => '€',
                'total_invoiced' => 300,
                'paid' => 100,
                'awaiting' => 0,
                'overdue' => 100,
                'draft' => 100,
                'invoices_in_other_currencies' => 1,
            ]);
    }

    public function test_invoices_of_other_users_are_not_accessible(): void
    {
        $invoice = $this->invoice('A-1');
        $stranger = InvoiciusServer::actingAs(User::factory()->create());

        $stranger->tool(ListInvoicesTool::class)->assertStructuredContentPath('total', 0);
        $stranger->tool(GetInvoiceTool::class, ['id' => $invoice->id])->assertHasErrors(['Invoice not found']);
        $stranger->tool(GetInvoiceTool::class, ['number' => 'A-1'])->assertHasErrors(['Invoice not found']);
        $stranger->tool(GetInvoiceStatsTool::class)->assertStructuredContentPath('total_invoiced', 0);
    }
}
