<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\Scheme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['paid_amount' => 0, 'refund_amount' => 0, 'markup_percent' => 0];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'scheme' => Scheme::class,
            'hold_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'paid_off_at' => 'datetime',
            'ppjb_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function villa(): BelongsTo
    {
        return $this->belongsTo(Villa::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function outstanding(): int
    {
        return max(0, (int) $this->total_price - (int) $this->paid_amount);
    }

    public function isFullyPaid(): bool
    {
        return $this->outstanding() === 0;
    }

    /** Pemesanan yang sedang mengunci unit (hold yang belum kedaluwarsa ikut dihitung). */
    public function scopeBlocking(Builder $q): Builder
    {
        return $q->where(function (Builder $w) {
            $w->whereIn('status', BookingStatus::lockingValues())
                ->orWhere(fn (Builder $p) => $p->where('status', BookingStatus::Pending->value)->where('hold_expires_at', '>', now()));
        });
    }
}
