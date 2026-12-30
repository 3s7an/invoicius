<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class InvoicePdfService
{
    private const NBSP = "\u{00A0}";

    public function __construct(
        private readonly IbanService $ibanService,
        private readonly PaymentQrService $paymentQrService,
    ) {}

    public function getPdfDownloadResponse(Invoice $invoice): PdfBuilder
    {
        return $this->pdf($invoice)->name($this->fileName($invoice))->download();
    }

    /**
     * Saves the PDF to the private storage and returns its full path. An older PDF of the invoice is replaced.
     */
    public function saveToDisk(Invoice $invoice, string $directory): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory($directory);
        $path = $disk->path($directory . '/' . $this->fileName($invoice));

        $this->pdf($invoice)->save($path);

        return $path;
    }

    private function pdf(Invoice $invoice): PdfBuilder
    {
        $data = $this->viewData($invoice);

        return Pdf::view($invoice->user->invoice_design->view(), $data);
    }

    private function fileName(Invoice $invoice): string
    {
        return 'invoice-' . preg_replace('/[^a-z0-9-]/i', '-', $invoice->number) . '.pdf';
    }

    /**
     * Everything the templates print, already formatted, so that the designs differ only in layout.
     *
     * @return array<string, mixed>
     */
    public function viewData(Invoice $invoice): array
    {
        $invoice->load(['items.vatType', 'currency', 'recipient', 'user.companyLogo']);
        $issuer = $invoice->user;
        $symbol = $invoice->currency !== null ? $invoice->currency->symbol : '€';
        $money = fn (mixed $amount): string => $this->number((float) $amount, 2) . self::NBSP . $symbol;
        $recap = $this->vatRecap($invoice);
        $iban = $this->ibanService->normalizeIban($issuer->iban);

        return [
            'number' => $invoice->number,
            'issueDate' => $invoice->issue_date?->format('d.m.Y'),
            'dueDate' => $invoice->due_date?->format('d.m.Y'),
            'varsym' => $invoice->varsym,
            'iban' => filled($iban) ? trim(chunk_split($iban, 4, ' ')) : null,
            'qr' => $this->paymentQrService->dataUri($invoice),
            'logo' => $this->logoDataUrl($issuer),
            'issuer' => $this->party(
                $issuer->company_name ?: $issuer->name,
                $issuer->company_name ? $issuer->name : null,
                [$issuer->street, $issuer->street_num, $issuer->zip, $issuer->city, $issuer->state],
                [$issuer->ico, $issuer->dic, $issuer->ic_dph],
            ),
            'buyer' => $this->party(
                $invoice->recipient_name,
                null,
                [
                    $invoice->recipient_street,
                    $invoice->recipient_street_num,
                    $invoice->recipient_zip,
                    $invoice->recipient_city,
                    $invoice->recipient_state,
                ],
                [
                    $invoice->recipient_ico ?? $invoice->recipient?->ico,
                    $invoice->recipient_dic ?? $invoice->recipient?->dic,
                    $invoice->recipient_ic_dph ?? $invoice->recipient?->ic_dph,
                ],
            ),
            'items' => $invoice->items->map(fn (InvoiceItem $item): array => $this->item($item, $money))->all(),
            'sums' => $this->sums($invoice, $recap, $money),
            'vatRecap' => array_map(fn (array $row): array => [
                'rate' => $this->rate($row['rate']),
                'base' => $money($row['base']),
                'vat' => $money($row['vat']),
            ], $recap),
            'base' => $money($invoice->wo_vat_price),
            'vat' => $money($invoice->vat_price),
            'total' => $money($invoice->total_price),
            'notes' => $invoice->notes,
        ];
    }

    /**
     * @param  array{0: ?string, 1: ?string, 2: ?string, 3: ?string, 4: ?string}  $address
     * @param  array{0: ?string, 1: ?string, 2: ?string}  $ids
     * @return array{name: ?string, person: ?string, street: string, city: string, ids: list<string>}
     */
    private function party(?string $name, ?string $person, array $address, array $ids): array
    {
        [$street, $streetNum, $zip, $city, $state] = $address;
        $labels = ['company_reg_no', 'tax_id', 'vat_id'];

        return [
            'name' => $name,
            'person' => $person === $name ? null : $person,
            'street' => trim("{$street} {$streetNum}"),
            'city' => implode(', ', array_filter([trim("{$zip} {$city}"), $state], filled(...))),
            'ids' => collect($ids)
                ->filter(fn (?string $id): bool => filled($id))
                ->map(fn (string $id, int $index): string => str_replace(' ', self::NBSP, __("invoice.{$labels[$index]}") . " {$id}"))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  \Closure(mixed): string  $money
     * @return array<string, string>
     */
    private function item(InvoiceItem $item, \Closure $money): array
    {
        $unit = $item->unit ?? 'pcs';
        $decimals = rtrim(rtrim($this->number((float) $item->quantity, 4), '0'), ',');
        $quantity = $decimals . self::NBSP . (__('invoice.units')[$unit] ?? $unit);
        $unitPrice = $money($item->unit_price);

        return [
            'name' => $item->name,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'quantity_price' => $quantity . ' × ' . $unitPrice,
            'base' => $money($this->itemBase($item)),
            'vat' => $this->rate((float) $item->vatType?->rate),
            'total' => $money($item->line_total),
        ];
    }

    /**
     * VAT base and amount per rate. Empty when the invoice has no VAT, or when an older invoice
     * has totals its items do not add up to; the totals of the invoice are printed then.
     *
     * @return list<array{rate: float, base: float, vat: float}>
     */
    private function vatRecap(Invoice $invoice): array
    {
        $rows = $invoice->items
            ->groupBy(fn (InvoiceItem $item): string => (string) (float) $item->vatType?->rate)
            ->map(function (Collection $items, string|int $rate): array {
                $base = round($items->sum($this->itemBase(...)), 2);

                return [
                    'rate' => (float) $rate,
                    'base' => $base,
                    'vat' => round($items->sum(fn (InvoiceItem $item): float => (float) $item->line_total) - $base, 2),
                ];
            })
            ->sortByDesc('rate')
            ->values();

        $addsUp = abs($rows->sum('base') - (float) $invoice->wo_vat_price) < 0.005
            && abs($rows->sum('vat') - (float) $invoice->vat_price) < 0.005;

        return $addsUp && (float) $invoice->vat_price > 0 ? $rows->all() : [];
    }

    /**
     * Rows above the amount to pay.
     *
     * @param  list<array{rate: float, base: float, vat: float}>  $recap
     * @param  \Closure(mixed): string  $money
     * @return list<array{label: string, value: string}>
     */
    private function sums(Invoice $invoice, array $recap, \Closure $money): array
    {
        if ($recap === []) {
            return [
                ['label' => __('invoice.subtotal_excl_vat'), 'value' => $money($invoice->wo_vat_price)],
                ['label' => __('invoice.vat'), 'value' => $money($invoice->vat_price)],
            ];
        }

        $sums = [];
        foreach ($recap as $row) {
            if ($row['rate'] <= 0) {
                $sums[] = ['label' => __('invoice.without_vat'), 'value' => $money($row['base'])];

                continue;
            }

            $sums[] = ['label' => __('invoice.vat_base') . ' ' . $this->rate($row['rate']), 'value' => $money($row['base'])];
            $sums[] = ['label' => __('invoice.vat') . ' ' . $this->rate($row['rate']), 'value' => $money($row['vat'])];
        }

        return $sums;
    }

    private function itemBase(InvoiceItem $item): float
    {
        return (float) ($item->line_wo_vat ?? (float) $item->quantity * (float) $item->unit_price);
    }

    private function rate(float $rate): string
    {
        return $rate > 0 ? str_replace('.', ',', (string) $rate) . self::NBSP . '%' : '–';
    }

    private function number(float $value, int $decimals): string
    {
        return number_format($value, $decimals, ',', self::NBSP);
    }

    private function logoDataUrl(User $issuer): ?string
    {
        if ($issuer->companyLogo === null) {
            return null;
        }

        $path = Storage::disk('public')->path($issuer->companyLogo->link);
        if (! file_exists($path)) {
            return null;
        }

        return 'data:' . (mime_content_type($path) ?: 'image/png') . ';base64,' . base64_encode((string) file_get_contents($path));
    }
}
