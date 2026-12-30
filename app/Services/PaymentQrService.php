<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Throwable;

class PaymentQrService
{
    public function __construct(
        private readonly IbanService $ibanService,
        private readonly PayBySquareEncoder $payBySquare,
    ) {}

    /**
     * PNG of the payment QR code for the PDF. Null when the invoice cannot be paid by one; a failure is
     * only reported, because the invoice is complete without the code.
     */
    public function dataUri(Invoice $invoice): ?string
    {
        try {
            $payload = $this->payload($invoice);

            return $payload === null
                ? null
                : (new PngWriter)->write(new QrCode(data: $payload, size: 400, margin: 16))->getDataUri();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** PAY by square for Slovak accounts, the European EPC code for others. Neither carries a payment date. */
    public function payload(Invoice $invoice): ?string
    {
        $iban = $this->ibanService->normalizeIban($invoice->user->iban);
        $currency = $this->currencyCode($invoice);
        $amount = round((float) $invoice->total_price, 2);

        if ($iban === null || $currency === null || $amount <= 0) {
            return null;
        }

        $payee = (string) ($invoice->user->company_name ?: $invoice->user->name);
        $note = __('invoice.title') . ' ' . $invoice->number;

        if (str_starts_with($iban, 'SK')) {
            return $this->payBySquare->encode($iban, $amount, $currency, $this->variableSymbol($invoice), $note, $payee);
        }

        return $currency === 'EUR' ? $this->epc($iban, $amount, $note, $payee) : null;
    }

    private function epc(string $iban, float $amount, string $note, string $payee): string
    {
        return implode("\n", [
            'BCD',
            '002',
            '1', // UTF-8
            'SCT',
            '', // BIC
            mb_substr($payee, 0, 70),
            $iban,
            'EUR' . number_format($amount, 2, '.', ''),
            '', // purpose
            '', // structured reference
            mb_substr($note, 0, 140),
        ]);
    }

    /** The standard allows ten digits at most. A longer symbol is left out rather than cut to a wrong one. */
    private function variableSymbol(Invoice $invoice): string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $invoice->varsym);

        return strlen($digits) <= 10 ? $digits : '';
    }

    private function currencyCode(Invoice $invoice): ?string
    {
        // An invoice without a currency is printed in euros.
        return match ($invoice->currency->symbol ?? '€') {
            '€' => 'EUR',
            'Kč' => 'CZK',
            '$' => 'USD',
            default => null,
        };
    }
}
