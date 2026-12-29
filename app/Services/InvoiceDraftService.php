<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\InvoiceDTO;
use App\DTOs\InvoiceItemDTO;
use App\DTOs\InvoiceRecipientDTO;
use App\Models\Invoice;
use App\Models\User;
use App\Models\VatType;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Creates a draft invoice from the few details a person would say; the rest comes from the profile and the client.
 *
 * @phpstan-type DraftItem array{name: string, quantity: float|int, unit: string, unit_price: float|int, vat_code?: ?string}
 */
class InvoiceDraftService
{
    public const DEFAULT_DUE_DAYS = 14;

    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly RecipientService $recipientService,
    ) {
    }

    /**
     * @param list<DraftItem> $items
     */
    public function create(User $user, int $recipientId, array $items, ?Carbon $issueDate = null, ?int $dueDays = null): Invoice
    {
        $recipient = $this->recipientService->findForUserOrFail($user->id, $recipientId);
        $number = $this->invoiceService->getSuggestedNumber($user->id);
        $issueDate ??= today();

        return $this->invoiceService->createInvoice(new InvoiceDTO(
            userId: $user->id,
            number: $number,
            variableSymbol: InvoiceService::variableSymbolFrom($number),
            issueDate: $issueDate,
            dueDate: $issueDate->copy()->addDays($dueDays ?? self::DEFAULT_DUE_DAYS),
            currencyId: $user->mainCurrency()->id ?? throw new \LogicException('There are no currencies.'),
            recipientId: $recipient->id,
            recipient: InvoiceRecipientDTO::fromModel($recipient),
            items: $this->items($user, $items),
        ));
    }

    /**
     * @param list<DraftItem> $items
     * @return list<InvoiceItemDTO>
     */
    private function items(User $user, array $items): array
    {
        $vatTypeIds = VatType::pluck('id', 'code');

        return array_map(function (array $item) use ($user, $vatTypeIds): InvoiceItemDTO {
            $code = $item['vat_code'] ?? null;
            $vatTypeId = $code === null ? $user->default_vat_type_id : $vatTypeIds->get($code);

            // Without a rate the invoice would silently be without VAT.
            if ($vatTypeId === null) {
                throw ValidationException::withMessages([
                    'items' => __('messages.invoice_vat_rate_missing', ['item' => $item['name']]),
                ]);
            }

            return new InvoiceItemDTO(
                name: $item['name'],
                quantity: (float) $item['quantity'],
                unitPrice: (float) $item['unit_price'],
                unit: $item['unit'],
                vatTypeId: $vatTypeId,
            );
        }, $items);
    }
}
