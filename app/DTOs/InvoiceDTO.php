<?php

declare(strict_types=1);

namespace App\DTOs;

use App\DTOs\Forms\InvoiceFormData;
use App\DTOs\Forms\InvoiceItemData;
use App\Models\Automatization;
use App\Models\Recipient;
use App\Models\User;
use App\Services\InvoiceService;
use Carbon\Carbon;

final readonly class InvoiceDTO
{
    public function __construct(
        public int $userId,
        public string $number,
        public string $variableSymbol,
        public Carbon $issueDate,
        public Carbon $dueDate,
        public int $currencyId,
        public ?int $recipientId,
        public InvoiceRecipientDTO $recipient,
        /** @var array<int, InvoiceItemDTO> */
        public array $items,
    ) {
    }

    public static function fromAutomatization(
        Automatization $automatization,
        User $user,
        Recipient $recipient,
        string $suggestedNumber,
    ): self {
        $defaultCurrencyId = $user->mainCurrency()?->id;

        return new self(
            userId: $automatization->user_id,
            number: $suggestedNumber,
            variableSymbol: InvoiceService::variableSymbolFrom($suggestedNumber),
            issueDate: \Illuminate\Support\Facades\Date::today(),
            dueDate: \Illuminate\Support\Facades\Date::today()->addDays(14),
            currencyId: $defaultCurrencyId,
            recipientId: $automatization->recipient_id,
            recipient: InvoiceRecipientDTO::fromModel($recipient),
            items: array_map(InvoiceItemDTO::fromArray(...), $automatization->items ?? []),
        );
    }

    public static function fromFormData(InvoiceFormData $data, int $userId): self
    {
        return new self(
            userId:         $userId,
            number:         $data->number,
            variableSymbol: $data->variable_symbol,
            issueDate:      \Illuminate\Support\Facades\Date::parse($data->issue_date),
            dueDate:        \Illuminate\Support\Facades\Date::parse($data->due_date),
            currencyId:     $data->currency_id,
            recipientId:    $data->recipient_id,
            recipient:      InvoiceRecipientDTO::fromFormData($data->recipient),
            items:          array_map(
                                InvoiceItemDTO::fromFormData(...),
                                $data->items,
                            ),
        );
    }

    /**
     * @param array<string, mixed> $validated
     */
    public static function fromValidated(array $validated, int $userId): self
    {
        return new self(
            userId: $userId,
            number: $validated['number'],
            variableSymbol: $validated['variable_symbol'],
            issueDate: \Illuminate\Support\Facades\Date::parse($validated['issue_date']),
            dueDate: \Illuminate\Support\Facades\Date::parse($validated['due_date']),
            currencyId: (int) $validated['currency_id'],
            recipientId: $validated['recipient_id'] === null ? null : (int) $validated['recipient_id'],
            recipient: InvoiceRecipientDTO::fromArray($validated['recipient']),
            items: array_map(
                InvoiceItemDTO::fromArray(...),
                $validated['items'],
            ),
        );
    }
}
