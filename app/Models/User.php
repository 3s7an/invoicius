<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceDesign;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * @property int $id
 * @property string|null $company_name
 * @property string $email
 * @property string|null $iban
 * @property string|null $ico
 * @property int|null $currency_id
 * @property int|null $company_logo_id
 * @property int|null $default_vat_type_id
 * @property InvoiceDesign $invoice_design
 * @property string|null $street
 * @property string|null $city
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property-read Currency|null $currency
 * @property-read UserCompanyLogo|null $companyLogo
 */
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'company_name',
        'email',
        'password',
        'street',
        'street_num',
        'city',
        'zip',
        'state',
        'ico',
        'dic',
        'ic_dph',
        'iban',
        'currency_id',
        'company_logo_id',
        'invoice_color_id',
        'invoice_design',
        'default_vat_type_id',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'invoice_design' => InvoiceDesign::Clean->value,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'invoice_design' => InvoiceDesign::class,
        ];
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** Currency of new invoices and of all totals: the one from the profile, otherwise euro. */
    public function mainCurrency(): ?Currency
    {
        return $this->currency ?? Currency::mainFirst()->first();
    }

    /** Whether the user's invoices carry everything a supplier has to state, and the account to pay to. */
    public function hasBillingDetails(): bool
    {
        return filled($this->ico) && filled($this->street) && filled($this->city) && filled($this->iban);
    }

    /** @return BelongsTo<UserCompanyLogo, $this> */
    public function companyLogo(): BelongsTo
    {
        return $this->belongsTo(UserCompanyLogo::class, 'company_logo_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\InvoiceColor, $this>
     */
    public function invoiceColor(): BelongsTo
    {
        return $this->belongsTo(InvoiceColor::class, 'invoice_color_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Recipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(Recipient::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\VatType, $this>
     */
    public function defaultVatType(): BelongsTo
    {
        return $this->belongsTo(VatType::class, 'default_vat_type_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Automatization, $this>
     */
    public function automatizations(): HasMany
    {
        return $this->hasMany(Automatization::class);
    }
}
