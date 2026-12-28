<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property float|string $rate
 */
class VatType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'rate',
    ];

    /** Standard rate first, because the first rate is the default one. */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function standardFirst(Builder $query): Builder
    {
        return $query->orderByDesc('rate')->orderBy('code');
    }

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\InvoiceItem, $this>
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'vat_type_id');
    }
}
