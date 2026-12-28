<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Resources\CurrencyResource;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\InvoiceStatusResource;
use App\Http\Resources\RecipientResource;
use App\Http\Resources\VatTypeResource;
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
            'invoices'         => InvoiceResource::collection(
                // The edit panel opens straight from the list, so it needs the items too.
                $this->invoiceService->getInvoices($userId)->load('items')
            ),
            'invoice_stats'    => $this->invoiceService->getInvoiceStats($userId),
            'invoice_statuses' => InvoiceStatusResource::collection(
                InvoiceStatus::orderBy('id')->get()
            ),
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
                ? RecipientResource::make($preselectedRecipient)
                : null,
        ];
    }

    public function forEdit(Invoice $invoice, int $userId): array
    {
        $invoice->load(['items', 'invoiceStatus', 'currency']);

        return [
            ...$this->sharedFormReferenceData($userId),
            'invoice'             => InvoiceResource::make($invoice),
            'default_currency_id' => $invoice->currency_id,
        ];
    }

    /**
     * @return array{recipients: mixed, currencies: mixed, vat_types: mixed}
     */
    private function sharedFormReferenceData(int $userId): array
    {
        return [
            'recipients' => RecipientResource::collection(
                $this->recipientService->listForUser($userId)
            ),
            'currencies' => CurrencyResource::collection(
                Currency::mainFirst()->get()
            ),
            'vat_types'  => VatTypeResource::collection(
                VatType::standardFirst()->get()
            ),
        ];
    }
}
