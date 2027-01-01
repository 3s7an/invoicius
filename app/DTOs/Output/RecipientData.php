<?php

declare(strict_types=1);

namespace App\DTOs\Output;

use App\Models\Recipient;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final readonly class RecipientData
{
    public function __construct(
        public int $id,
        public ?string $name,
        public ?string $company_name,
        public ?string $email,
        public ?string $street,
        public ?string $street_num,
        public ?string $city,
        public ?string $zip,
        public ?string $state,
        public ?string $ico,
        public ?string $dic,
        public ?string $ic_dph,
        public ?string $iban,
        public int $invoice_count,
        /** @var array<int, array{amount: float, symbol: string}> */
        public array $invoiced,
        /** @var array<int, array{amount: float, symbol: string}> */
        public array $overdue,
    ) {
    }

    /** The count and the amounts are filled in only by RecipientService::listForUser(). */
    public static function fromModel(Recipient $recipient): self
    {
        return new self(
            id: $recipient->id,
            name: $recipient->name,
            company_name: $recipient->company_name,
            email: $recipient->email,
            street: $recipient->street,
            street_num: $recipient->street_num,
            city: $recipient->city,
            zip: $recipient->zip,
            state: $recipient->state,
            ico: $recipient->ico,
            dic: $recipient->dic,
            ic_dph: $recipient->ic_dph,
            iban: $recipient->iban,
            invoice_count: (int) ($recipient->invoices_count ?? 0),
            invoiced: $recipient->invoicedAmounts,
            overdue: $recipient->overdueAmounts,
        );
    }
}
