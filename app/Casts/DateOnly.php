<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Cast de date "pure" : lit et écrit toujours 'Y-m-d'.
 *
 * Le cast natif 'date' sérialise en 'Y-m-d H:i:s', ce qui casse les
 * comparaisons d'intervalles en SQLite (comparaison de chaînes) et rend
 * le comportement dépendant du moteur. Ici, la valeur stockée est
 * strictement identique partout, donc `end_date > start` reste fiable.
 *
 * @implements CastsAttributes<CarbonImmutable, CarbonImmutable|string>
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value)->toDateString();
    }
}
