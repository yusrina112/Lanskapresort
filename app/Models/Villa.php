<?php

namespace App\Models;

use App\Enums\VillaStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Villa extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'available', 'shape_type' => 'rect'];

    protected function casts(): array
    {
        return ['status' => VillaStatus::class, 'shape' => 'array'];
    }

    public function siteplan(): BelongsTo
    {
        return $this->belongsTo(Siteplan::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(VillaType::class, 'villa_type_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function price(): int
    {
        return (int) ($this->type?->base_price ?? 0);
    }
}
