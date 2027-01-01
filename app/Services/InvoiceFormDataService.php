<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Output\CurrencyData;
use App\DTOs\Output\InvoiceData;
use App\DTOs\Output\InvoiceStatusData;
use App\DTOs\Output\RecipientData;
use App\DTOs\Output\VatTypeData;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceStatus;
use App\Models\Recipient;
use App\Models\User;
use App\Models\VatType;

class InvoiceFormDataService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly RecipientService $recipientService,
    ) {
    }

    public function forIndex(int $userId): array
    {
        return [
            // The edit panel opens straight from the list, so it needs the items too.
            'invoices'         => $this->invoiceService->getInvoices($userId)->load('items')->map(InvoiceData::fromModel(...))->all(),
            'invoice_stats'    => $this->invoiceService->getInvoiceStats($userId),
            'invoice_statuses' => InvoiceStatus::orderBy('id')->get()->map(InvoiceStatusData::fromModel(...))->all(),
        ];
    }

    public function forIndexWithFormDeps(int $userId): array
    {
        $user = User::find($userId);

        return [
            ...$this->forIndex($userId),
            ...$this->sharedFormReferenceData($userId),
            'suggested_number'    => $this->invoiceService->getSuggestedNumber($userId),
            'default_currency_id' => $user?->mainCurrency()?->id,
        ];
    }

    public function forCreate(int $userId, ?int $createdRecipientId): array
    {
        $preselectedRecipient = null;

        if ($createdRecipientId) {
            $preselectedRecipient = Recipient::forUser($userId)->find($createdRecipientId);
        }

        return [
            ...$this->forIndexWithFormDeps($userId),
            'creating'              => true,
            'preselected_recipient' => $preselectedRecipient
                ? RecipientData::fromModel($preselectedRecipient)
                : null,
        ];
    }

    public function forEdit(Invoice $invoice, int $userId): array
    {
        $invoice->load(['items', 'invoiceStatus', 'currency']);

        return [
            ...$this->sharedFormReferenceData($userId),
            'invoice'             => InvoiceData::fromModel($invoice),
            'default_currency_id' => $invoice->currency_id,
        ];
    }

    /**
     * @return array{recipients: array<int, RecipientData>, currencies: array<int, CurrencyData>, vat_types: array<int, VatTypeData>}
     */
    private function sharedFormReferenceData(int $userId): array
    {
        return [
            'recipients' => $this->recipientService->listForUser($userId)->map(RecipientData::fromModel(...))->all(),
            'currencies' => Currency::mainFirst()->get()->map(CurrencyData::fromModel(...))->all(),
            'vat_types'  => VatType::standardFirst()->get()->map(VatTypeData::fromModel(...))->all(),
        ];
    }
}
