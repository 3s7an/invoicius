<?php

declare(strict_types=1);

namespace App\Enums;

enum AutomatizationType: string
{
    case InvoiceAutoGen = 'invoice_auto_gen';
    case InvoiceReport = 'invoice_report';
    case InvoiceDueReminder = 'invoice_due_reminder';

    public function label(): string
    {
        return __("automatization.types.{$this->value}.label");
    }

    public function description(): string
    {
        return __("automatization.types.{$this->value}.description");
    }

    public function requiresRecipient(): bool
    {
        return $this === self::InvoiceAutoGen;
    }

    public function requiresItems(): bool
    {
        return $this === self::InvoiceAutoGen;
    }

    public function usesDailySchedule(): bool
    {
        return $this === self::InvoiceDueReminder;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
