<?php

declare(strict_types=1);

namespace Tests\Unit\DTOs\Output;

use App\DTOs\Output\AutomatizationData;
use App\DTOs\Output\AutomatizationTypeData;
use App\DTOs\Output\InvoiceData;
use App\DTOs\Output\InvoiceLineData;
use App\DTOs\Output\InvoiceStatusData;
use App\DTOs\Output\RecipientData;
use App\DTOs\Output\VatTypeData;
use App\Enums\AutomatizationType;
use App\Models\Automatization;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceStatus;
use App\Models\Recipient;
use App\Models\VatType;
use Tests\TestCase;

class OutputDataTest extends TestCase
{
    public function test_invoice_accepts_empty_nullable_columns_and_relations_that_are_not_loaded(): void
    {
        $invoice = $this->invoice(['invoice_status_id' => 5]);

        $data = InvoiceData::fromModel($invoice);

        $this->assertNull($data->variable_symbol);
        $this->assertNull($data->recipient_name);
        $this->assertNull($data->currency_id);
        $this->assertSame('€', $data->currency_symbol);
        $this->assertSame(5, $data->invoice_status_id);
        $this->assertNull($data->invoice_status);
        $this->assertNull($data->items);
        $this->assertFalse($invoice->relationLoaded('invoiceStatus'));
        $this->assertFalse($invoice->relationLoaded('items'));
    }

    public function test_invoice_includes_loaded_relations_and_formats_values(): void
    {
        $invoice = $this->invoice(['varsym' => '0012', 'total_price' => '123.45']);
        $invoice->setRelation('currency', (new Currency())->forceFill(['id' => 2, 'name' => 'Koruna', 'symbol' => 'Kč']));
        $invoice->setRelation('invoiceStatus', (new InvoiceStatus())->forceFill(['id' => 3, 'code' => 'sent', 'name' => null]));
        $invoice->setRelation('items', $invoice->items()->getRelated()->newCollection([$this->item()]));

        $data = InvoiceData::fromModel($invoice);

        $this->assertSame('0012', $data->variable_symbol);
        $this->assertSame(123.45, $data->total_price);
        $this->assertSame('2026-11-01', $data->issue_date);
        $this->assertSame('Kč', $data->currency_symbol);
        $this->assertEquals(new InvoiceStatusData(3, 'sent', null), $data->invoice_status);
        $this->assertEquals([new InvoiceLineData(7, 'Práca', null, 1.5, 10.1, null, 15.15)], $data->items);
    }

    public function test_invoice_has_no_status_when_the_loaded_relation_is_empty(): void
    {
        $invoice = $this->invoice();
        $invoice->setRelation('invoiceStatus', null);

        $this->assertNull(InvoiceData::fromModel($invoice)->invoice_status);
    }

    public function test_recipient_outside_the_list_has_no_invoices_and_amounts(): void
    {
        $data = RecipientData::fromModel((new Recipient())->forceFill(['id' => 1]));

        $this->assertNull($data->company_name);
        $this->assertSame(0, $data->invoice_count);
        $this->assertSame([], $data->invoiced);
        $this->assertSame([], $data->overdue);
    }

    public function test_recipient_from_the_list_has_the_count_and_amounts(): void
    {
        $recipient = (new Recipient())->forceFill(['id' => 1, 'invoices_count' => 2]);
        $recipient->invoicedAmounts = [['amount' => 50.0, 'symbol' => '€']];

        $data = RecipientData::fromModel($recipient);

        $this->assertSame(2, $data->invoice_count);
        $this->assertSame([['amount' => 50.0, 'symbol' => '€']], $data->invoiced);
    }

    public function test_vat_rate_is_a_number(): void
    {
        $vatType = (new VatType())->forceFill(['id' => 1, 'code' => 'standard', 'rate' => '23.00']);

        $this->assertSame(23.0, VatTypeData::fromModel($vatType)->rate);
    }

    public function test_automatization_includes_the_loaded_recipient_and_only_the_date(): void
    {
        $automatization = (new Automatization())->forceFill([
            'id' => 1,
            'recipient_id' => 4,
            'type' => AutomatizationType::InvoiceAutoGen,
            'date_trigger' => '2026-11-01',
            'is_active' => true,
            'items' => [['name' => 'Práca', 'quantity' => 2, 'unit' => 'hrs', 'unit_price' => 50, 'vat_type_id' => null]],
        ]);

        $this->assertNull(AutomatizationData::fromModel($automatization)->recipient);
        $this->assertFalse($automatization->relationLoaded('recipient'));

        $automatization->setRelation('recipient', (new Recipient())->forceFill(['id' => 4, 'name' => 'Ján']));
        $data = AutomatizationData::fromModel($automatization);

        $this->assertSame('Ján', $data->recipient?->name);
        $this->assertSame('2026-11-01', $data->date_trigger);
        $this->assertSame('Práca', $data->items[0]['name'] ?? null);
    }

    public function test_automatization_type_has_a_label_and_flags(): void
    {
        $autoGen = AutomatizationTypeData::fromType(AutomatizationType::InvoiceAutoGen);
        $reminder = AutomatizationTypeData::fromType(AutomatizationType::InvoiceDueReminder);

        $this->assertSame(AutomatizationType::InvoiceAutoGen, $autoGen->value);
        $this->assertSame(AutomatizationType::InvoiceAutoGen->label(), $autoGen->label);
        $this->assertNotEmpty($autoGen->description);
        $this->assertTrue($autoGen->requires_recipient);
        $this->assertTrue($autoGen->requires_items);
        $this->assertFalse($autoGen->uses_daily_schedule);
        $this->assertFalse($reminder->requires_recipient);
        $this->assertTrue($reminder->uses_daily_schedule);
    }

    /** @param array<string, mixed> $attributes */
    private function invoice(array $attributes = []): Invoice
    {
        return (new Invoice())->forceFill([
            'id' => 1,
            'number' => '2026001',
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-15',
            ...$attributes,
        ]);
    }

    private function item(): InvoiceItem
    {
        return (new InvoiceItem())->forceFill([
            'id' => 7,
            'name' => 'Práca',
            'quantity' => '1.5',
            'unit_price' => '10.10',
            'line_total' => '15.15',
        ]);
    }
}
