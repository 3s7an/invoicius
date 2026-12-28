<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $symbol
 */
class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'symbol',
    ];

    /** Euro first, because the first currency is the default one. */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function mainFirst(Builder $query): Builder
    {
        return $query->orderByRaw("CASE WHEN symbol = '€' THEN 0 ELSE 1 END")->orderBy('name');
    }
}
