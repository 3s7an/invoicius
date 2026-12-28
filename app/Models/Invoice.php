<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatusCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $recipient_id
 * @property string|null $number
 * @property string|null $varsym
 * @property string|null $recipient_name
 * @property string|null $recipient_street
 * @property string|null $recipient_street_num
 * @property string|null $recipient_city
 * @property string|null $recipient_zip
 * @property string|null $recipient_state
 * @property string|null $recipient_ico
 * @property string|null $recipient_dic
 * @property string|null $recipient_ic_dph
 * @property string|null $iban
 * @property float|string|null $total_price
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 * @property int|null $invoice_status_id
 * @property int|null $currency_id
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read Currency|null $currency
 * @property-read InvoiceStatus|null $invoiceStatus
 * @property-read Recipient|null $recipient
 */
class Invoice extends Model
{
    /** @use HasFactory<\Database\Factories\InvoiceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Unpaid invoices past their due date, also those not yet marked as overdue.
     */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function pastDue(Builder $query): Builder
    {
        return $query->whereDate('due_date', '<', today())
            ->whereHas('invoiceStatus', fn (Builder $status) => $status->whereIn('code', [
                InvoiceStatusCode::Sent->value,
                InvoiceStatusCode::Overdue->value,
            ]));
    }

    /**
     * Unpaid invoices due today or in the next days.
     */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function dueWithin(Builder $query, int $days): Builder
    {
        return $query->whereDate('due_date', '>=', today())
            ->whereDate('due_date', '<=', today()->addDays($days))
            ->whereRelation('invoiceStatus', 'code', InvoiceStatusCode::Sent->value);
    }

    /**
     * Amounts in different currencies must not be added up.
     */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function inCurrency(Builder $query, ?int $currencyId): Builder
    {
        return $query->when($currencyId, fn (Builder $q) => $q->where('currency_id', $currencyId));
    }

    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function forUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    protected $fillable = [
        'user_id',
        'recipient_id',
        'varsym',
        'number',
        'payment_type',
        'recipient_name',
        'recipient_street',
        'recipient_street_num',
        'recipient_city',
        'recipient_zip',
        'recipient_state',
        'recipient_ico',
        'recipient_dic',
        'recipient_ic_dph',
        'issue_date',
        'due_date',
        'iban',
        'total_price',
        'vat_price',
        'wo_vat_price',
        'invoice_status_id',
        'currency_id',
        'notes',
        'sequence_number',
        'year',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'total_price' => 'decimal:2',
            'vat_price' => 'decimal:2',
            'wo_vat_price' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    /** @return BelongsTo<Recipient, $this> */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** @return BelongsTo<InvoiceStatus, $this> */
    public function invoiceStatus(): BelongsTo
    {
        return $this->belongsTo(InvoiceStatus::class, 'invoice_status_id');
    }
}
