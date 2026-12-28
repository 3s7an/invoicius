<?php

declare(strict_types=1);

namespace App\Enums;

/** Look of the invoice PDF, chosen in the profile. Each case has its own template in views/pdf/invoice. */
enum InvoiceDesign: string
{
    case Clean = 'clean';
    case Header = 'header';
    case Receipt = 'receipt';
    case Panel = 'panel';
    case Classic = 'classic';
    case BigTotal = 'big_total';

    public function view(): string
    {
        return "pdf.invoice.{$this->value}";
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
