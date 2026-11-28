<?php

namespace App\Models;

use App\Enums\InstallmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Installment extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'unpaid', 'paid_amount' => 0];

    protected function casts(): array
    {
        return ['status' => InstallmentStatus::class, 'due_date' => 'date:Y-m-d', 'paid_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function remaining(): int
    {
        return max(0, (int) $this->amount - (int) $this->paid_amount);
    }
}
