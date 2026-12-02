<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'property_id',
        'start_date',
        'end_date',
        'guests',
        'total_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => DateOnly::class,
            'end_date' => DateOnly::class,
            'guests' => 'integer',
            'total_price' => 'decimal:2',
            'status' => BookingStatus::class,
        ];
    }

    /**
     * Le prix total est un instantané : il est figé à la création et ne
     * bouge plus, même si le tarif du bien évolue ensuite.
     */
    protected static function booted(): void
    {
        static::creating(function (self $booking) {
            if ($booking->total_price === null) {
                $booking->total_price = $booking->computeTotalPrice();
            }
        });
    }

    /**
     * Nombre de nuits d'un séjour en intervalle semi-ouvert [début, fin).
     */
    public function nightsCount(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 0;
        }

        return max(0, (int) $this->start_date->diffInDays($this->end_date));
    }

    public function computeTotalPrice(): float
    {
        $pricePerNight = $this->relationLoaded('property') && $this->property
            ? (float) $this->property->price_per_night
            : (float) Property::whereKey($this->property_id)->value('price_per_night');

        return $this->nightsCount() * $pricePerNight;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function nights(): HasMany
    {
        return $this->hasMany(BookingNight::class);
    }

    /**
     * Réservations qui occupent réellement le bien.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', BookingStatus::blocking());
    }

    /**
     * Chevauchement d'intervalles semi-ouverts :
     * existant.start < nouveau.end ET existant.end > nouveau.start.
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query
            ->where('start_date', '<', $end->toDateString())
            ->where('end_date', '>', $start->toDateString());
    }

    public function isCancelled(): bool
    {
        return $this->status === BookingStatus::Cancelled;
    }

    public function canBeCancelledBy(User $user): bool
    {
        return $this->user_id === $user->id
            && ! $this->isCancelled()
            && $this->start_date !== null
            && $this->start_date->isFuture();
    }

    public function nightsAsCarbon(): array
    {
        $dates = [];
        $cursor = CarbonImmutable::parse($this->start_date);

        while ($cursor->lessThan($this->end_date)) {
            $dates[] = $cursor->toDateString();
            $cursor = $cursor->addDay();
        }

        return $dates;
    }
}
