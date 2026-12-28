<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** @mixin \App\Models\Recipient */
#[TypeScript]
#[LiteralTypeScriptType([
    'id'             => 'number',
    'name'           => 'string | null',
    'company_name'   => 'string | null',
    'email'          => 'string | null',
    'street'         => 'string | null',
    'street_num'     => 'string | null',
    'city'           => 'string | null',
    'zip'            => 'string | null',
    'state'          => 'string | null',
    'ico'            => 'string | null',
    'dic'            => 'string | null',
    'ic_dph'         => 'string | null',
    'iban'           => 'string | null',
    'invoice_count'  => 'number',
    'invoiced'       => '{ amount: number, symbol: string }[]',
    'overdue'        => '{ amount: number, symbol: string }[]',
])]
class RecipientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'company_name'   => $this->company_name,
            'email'          => $this->email,
            'street'         => $this->street,
            'street_num'     => $this->street_num,
            'city'           => $this->city,
            'zip'            => $this->zip,
            'state'          => $this->state,
            'ico'            => $this->ico,
            'dic'            => $this->dic,
            'ic_dph'         => $this->ic_dph,
            'iban'           => $this->iban,
            'invoice_count'  => (int) ($this->invoices_count ?? 0),
            'invoiced'       => $this->invoicedAmounts,
            'overdue'        => $this->overdueAmounts,
        ];
    }
}
