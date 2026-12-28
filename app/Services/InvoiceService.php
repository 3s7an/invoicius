<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\InvoiceDTO;
use App\Enums\InvoiceStatusCode;
use App\Exceptions\DuplicateInvoiceNumberException;
use App\Models\Invoice;
use App\Models\InvoiceStatus;
use App\Models\User;
use App\Models\VatType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private readonly InvoiceStatsCalculator $invoiceStatsCalculator,
        private readonly RecipientService $recipientService,
    ) {
    }

    /**
     * @return EloquentCollection<int, Invoice>
     */
    public function getInvoices(int $userId): EloquentCollection
    {
        return Invoice::forUser($userId)
            ->with(['invoiceStatus', 'currency'])->latest()
            ->get();
    }

    /**
     * Totals in the user's main currency.
     *
     * @return array{total_invoiced: float, paid: float, awaiting: float, overdue: float, draft: float}
     */
    public function getInvoiceStats(int $userId): array
    {
        $currencyId = User::find($userId)?->mainCurrency()?->id;

        return $this->invoiceStatsCalculator->calculateForCollection(
            Invoice::forUser($userId)->inCurrency($currencyId)->with('invoiceStatus')->get(),
            today(),
        );
    }

    /**
     * Marks sent invoices past their due date as overdue, for all users.
     */
    public function markOverdueInvoices(): int
    {
        return Invoice::query()
            ->whereDate('due_date', '<', today())
            ->whereRelation('invoiceStatus', 'code', InvoiceStatusCode::Sent->value)
            ->update(['invoice_status_id' => InvoiceStatus::where('code', InvoiceStatusCode::Overdue->value)->valueOrFail('id')]);
    }

    public function createInvoice(InvoiceDTO $data): Invoice
    {
        $this->ensureRecipientBelongsToUser($data);

        try {
            return DB::transaction(function () use ($data) {
                $draftStatus = InvoiceStatus::getByCode(InvoiceStatusCode::Draft);
                $payload = $this->buildInvoicePayload($data);

                $invoice = Invoice::create([
                    'user_id' => $data->userId,
                    ...$payload['attributes'],
                    'invoice_status_id' => $draftStatus?->id,
                ]);

                $this->persistInvoiceItems($invoice, $payload['item_rows']);

                return $invoice;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DuplicateInvoiceNumberException($data->number);
        }
    }

    public function updateInvoice(Invoice $invoice, InvoiceDTO $data): Invoice
    {
        $this->ensureRecipientBelongsToUser($data);

        try {
            return DB::transaction(function () use ($invoice, $data) {
                $payload = $this->buildInvoicePayload($data);

                $invoice->update($payload['attributes']);

                $this->persistInvoiceItems($invoice, $payload['item_rows'], replace: true);

                return $invoice->fresh('items');
            });
        } catch (UniqueConstraintViolationException) {
            throw new DuplicateInvoiceNumberException($data->number);
        }
    }

    public function updateStatus(Invoice $invoice, int $invoiceStatusId): void
    {
        $invoice->update(['invoice_status_id' => $invoiceStatusId]);
    }

    public function delete(Invoice $invoice): void
    {
        $invoice->delete();
    }

    /**
     * @return array{
     *   item_rows: array<int, array<string, mixed>>,
     *   attributes: array<string, mixed>,
     * }
     */
    private function buildInvoicePayload(InvoiceDTO $data): array
    {
        $woVatTotal = 0.0;
        $vatTotal = 0.0;
        $itemRows = [];

        foreach ($data->items as $position => $item) {
            $lineWoVat = $this->toCents($item->quantity * $item->unitPrice);
            $lineVat = $this->toCents($this->calculateLineVat($lineWoVat, $item->vatTypeId));
            $lineTotalWithVat = round($lineWoVat + $lineVat, 2);

            $woVatTotal += $lineWoVat;
            $vatTotal += $lineVat;

            $itemRows[] = [
                'vat_type_id' => $item->vatTypeId,
                'name' => $item->name,
                'unit' => $item->unit,
                'quantity' => $item->quantity,
                'unit_price' => $item->unitPrice,
                'unit_wo_vat' => $item->unitPrice,
                'position' => $position,
                'line_wo_vat' => $lineWoVat,
                'vat' => $lineVat,
                'line_total' => $lineTotalWithVat,
            ];
        }

        return [
            'item_rows' => $itemRows,
            'attributes' => [
                'recipient_id' => $data->recipientId,
                'number' => $data->number,
                'varsym' => $data->variableSymbol,
                'issue_date' => $data->issueDate,
                'due_date' => $data->dueDate,
                'currency_id' => $data->currencyId,
                'recipient_name' => $data->recipient->recipientName,
                'recipient_street' => $data->recipient->recipientStreet,
                'recipient_street_num' => $data->recipient->recipientStreetNum,
                'recipient_city' => $data->recipient->recipientCity,
                'recipient_zip' => $data->recipient->recipientZip,
                'recipient_state' => $data->recipient->recipientState,
                'recipient_ico' => $data->recipient->recipientIco,
                'recipient_dic' => $data->recipient->recipientDic,
                'recipient_ic_dph' => $data->recipient->recipientIcDph,
                'iban' => $data->recipient->recipientIban,
                'wo_vat_price' => round($woVatTotal, 2),
                'vat_price' => round($vatTotal, 2),
                'total_price' => round($woVatTotal + $vatTotal, 2),
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $itemRows
     */
    private function persistInvoiceItems(Invoice $invoice, array $itemRows, bool $replace = false): void
    {
        if ($replace) {
            $invoice->items()->delete();
        }

        foreach ($itemRows as $row) {
            $invoice->items()->create($row);
        }
    }

    private function calculateLineVat(float $lineWoVat, ?int $vatTypeId): float
    {
        $vatType = VatType::find($vatTypeId);

        if ($vatType === null || in_array(strtoupper((string) $vatType->code), ['MIMO', 'OSVO'], true)) {
            return 0.0;
        }

        return $lineWoVat * ($vatType->rate / 100);
    }

    private function ensureRecipientBelongsToUser(InvoiceDTO $data): void
    {
        if ($data->recipientId === null) {
            return;
        }

        $this->recipientService->findForUserOrFail($data->userId, $data->recipientId);
    }

    /** Banks accept only digits here, at most ten. */
    public static function variableSymbolFrom(string $number): string
    {
        return substr((string) preg_replace('/\D/', '', $number), -10);
    }

    /** round() alone gives 57.47 for 2.5 × 22.99, because the product is stored as 57.47499…; same as toCents() in invoiceTotals.ts. */
    private function toCents(float $value): float
    {
        return round(round($value * 100, 6)) / 100;
    }

    /**
     * Today's date, with a suffix from the second invoice of the day. Deleted invoices keep their numbers.
     */
    public function getSuggestedNumber(int $userId): string
    {
        $today = now()->format('Ymd');

        $lastOfDay = Invoice::withTrashed()
            ->forUser($userId)
            ->where(fn (Builder $query) => $query->where('number', $today)->orWhere('number', 'like', $today . '-%'))
            ->pluck('number')
            ->map(fn (string $number): int => $number === $today ? 1 : (int) substr($number, strlen($today) + 1))
            ->max();

        return $lastOfDay === null ? $today : $today . '-' . ($lastOfDay + 1);
    }
}
