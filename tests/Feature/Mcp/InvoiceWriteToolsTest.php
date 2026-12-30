<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Enums\InvoiceDesign;
use App\Mcp\Servers\InvoiciusServer;
use App\Mcp\Servers\LocalInvoiciusServer;
use App\Mcp\Tools\CreateInvoiceTool;
use App\Mcp\Tools\GetInvoicePdfLinkTool;
use App\Mcp\Tools\GetInvoicePdfTool;
use App\Mcp\Tools\SetInvoiceDesignTool;
use App\Mcp\Tools\UpdateInvoiceStatusTool;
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
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceWriteToolsTest extends TestCase
{
    use RefreshDatabase;

    private const ITEM = ['name' => 'Vývoj', 'quantity' => 12, 'unit' => 'hrs', 'unit_price' => 40];

    private User $user;

    private Recipient $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CurrencySeeder::class, InvoiceStatusSeeder::class, VatTypeSeeder::class]);
        $this->user = User::factory()->create([
            'default_vat_type_id' => VatType::where('code', '23')->value('id'),
            'currency_id' => Currency::where('symbol', 'Kč')->value('id'),
        ]);
        $this->recipient = Recipient::factory()->create(['user_id' => $this->user->id, 'company_name' => 'Alfa']);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function create(array $changes = []): TestResponse
    {
        return InvoiciusServer::actingAs($this->user)->tool(CreateInvoiceTool::class, [
            'recipient_id' => $this->recipient->id,
            'items' => [self::ITEM],
            ...$changes,
        ]);
    }

    private function invoice(string $status = 'draft'): Invoice
    {
        return Invoice::factory()->create([
            'user_id' => $this->user->id,
            'number' => '2026/1',
            'invoice_status_id' => InvoiceStatus::where('code', $status)->value('id'),
        ]);
    }

    public function test_create_invoice_fills_in_the_rest(): void
    {
        $this->create()
            ->assertOk()
            ->assertStructuredContentFragment([
                'number' => today()->format('Ymd'),
                'status' => 'draft',
                'recipient_name' => 'Alfa',
                'issue_date' => today()->toDateString(),
                'due_date' => today()->addDays(14)->toDateString(),
                'currency' => 'Kč',
                'total_without_vat' => 480,
                'vat' => 110.4,
                'total' => 590.4,
            ]);

        $this->assertDatabaseHas('invoices', ['user_id' => $this->user->id, 'recipient_id' => $this->recipient->id]);
    }

    public function test_create_invoice_uses_the_given_dates_and_rate(): void
    {
        $this->create(['issue_date' => '2026-01-31', 'due_days' => 0, 'items' => [[...self::ITEM, 'vat_code' => '5']]])
            ->assertStructuredContentPath('issue_date', '2026-01-31')
            ->assertStructuredContentPath('due_date', '2026-01-31')
            ->assertStructuredContentPath('items.0.vat_code', '5')
            ->assertStructuredContentPath('vat', 24);
    }

    public function test_create_invoice_needs_a_vat_rate(): void
    {
        $this->user->update(['default_vat_type_id' => null]);

        $this->create()->assertHasErrors(['Vývoj']);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_create_invoice_warns_about_an_incomplete_profile(): void
    {
        $this->create()->assertStructuredContentCount(1, 'warnings');

        $this->user->update(['ico' => '1', 'street' => 'Hlavná', 'city' => 'Bratislava', 'iban' => 'SK3112000000198742637541']);

        $this->create()->assertStructuredContentCount(0, 'warnings');
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalidInvoices')]
    public function test_create_invoice_rejects_invalid_details(array $changes): void
    {
        $this->create($changes)->assertHasErrors();

        $this->assertDatabaseCount('invoices', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidInvoices(): array
    {
        return [
            'no items' => [['items' => []]],
            'no price' => [['items' => [['name' => 'Vývoj', 'quantity' => 1, 'unit' => 'hrs']]]],
            'zero quantity' => [['items' => [[...self::ITEM, 'quantity' => 0]]]],
            'unknown unit' => [['items' => [[...self::ITEM, 'unit' => 'hodín']]]],
            'unknown rate' => [['items' => [[...self::ITEM, 'vat_code' => '20']]]],
            'negative due days' => [['due_days' => -1]],
        ];
    }

    public function test_create_invoice_rejects_a_client_of_another_user(): void
    {
        $this->create(['recipient_id' => Recipient::factory()->create()->id])->assertHasErrors(['Client not found']);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_local_get_invoice_pdf_saves_the_file(): void
    {
        Storage::fake('local');
        config(['invoicius.mcp_local_user' => $this->user->email]);

        LocalInvoiciusServer::tool(GetInvoicePdfTool::class, ['id' => $this->invoice()->id])
            ->assertOk()
            ->assertSee('invoice-2026-1.pdf');

        $this->assertStringStartsWith('%PDF', (string) Storage::disk('local')->get("mcp/{$this->user->id}/invoice-2026-1.pdf"));
    }

    public function test_update_invoice_status_marks_as_sent_and_paid(): void
    {
        $invoice = $this->invoice();

        foreach (['draft' => 'sent', 'sent' => 'paid', 'paid' => 'sent'] as $previous => $status) {
            InvoiciusServer::actingAs($this->user)
                ->tool(UpdateInvoiceStatusTool::class, ['id' => $invoice->id, 'status' => $status])
                ->assertOk()
                ->assertStructuredContentPath('previous_status', $previous)
                ->assertStructuredContentPath('invoice.status', $status);

            $this->assertSame($status, $invoice->fresh()->invoiceStatus->code);
        }
    }

    public function test_update_invoice_status_rejects_draft_and_overdue(): void
    {
        $invoice = $this->invoice('sent');

        foreach (['draft', 'overdue'] as $status) {
            InvoiciusServer::actingAs($this->user)
                ->tool(UpdateInvoiceStatusTool::class, ['id' => $invoice->id, 'status' => $status])
                ->assertHasErrors();
        }

        $this->assertSame('sent', $invoice->fresh()->invoiceStatus->code);
    }

    public function test_set_invoice_design_changes_only_the_users_profile(): void
    {
        $other = User::factory()->create();

        InvoiciusServer::actingAs($this->user)
            ->tool(SetInvoiceDesignTool::class, ['design' => 'classic'])
            ->assertOk()
            ->assertStructuredContent(['previous_design' => 'clean', 'design' => 'classic']);

        $this->assertSame(InvoiceDesign::Classic, $this->user->fresh()->invoice_design);
        $this->assertSame(InvoiceDesign::Clean, $other->fresh()->invoice_design);
    }

    public function test_set_invoice_design_rejects_an_unknown_design(): void
    {
        InvoiciusServer::actingAs($this->user)->tool(SetInvoiceDesignTool::class, ['design' => 'fancy'])->assertHasErrors();
    }

    public function test_invoices_of_other_users_are_not_accessible(): void
    {
        Storage::fake('local');
        $invoice = $this->invoice();
        $stranger = InvoiciusServer::actingAs(User::factory()->create());

        $stranger->tool(GetInvoicePdfLinkTool::class, ['id' => $invoice->id])->assertHasErrors(['Invoice not found']);
        $stranger->tool(UpdateInvoiceStatusTool::class, ['id' => $invoice->id, 'status' => 'paid'])->assertHasErrors(['Invoice not found']);

        $this->assertSame('draft', $invoice->fresh()->invoiceStatus->code);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
