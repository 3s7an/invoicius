<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\AutomatizationType;
use Tests\TestCase;

class AutomatizationTypeTest extends TestCase
{
    public function test_values_match_database_strings(): void
    {
        $this->assertSame('invoice_auto_gen', AutomatizationType::InvoiceAutoGen->value);
        $this->assertSame('invoice_report', AutomatizationType::InvoiceReport->value);
        $this->assertSame('invoice_due_reminder', AutomatizationType::InvoiceDueReminder->value);
    }

    public function test_description_is_defined_for_every_case(): void
    {
        foreach (AutomatizationType::cases() as $type) {
            $this->assertNotEmpty($type->description());
        }
    }
}
