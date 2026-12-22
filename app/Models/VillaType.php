<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VillaType extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['specs' => 'array'];
    }

    public function villas(): HasMany
    {
        return $this->hasMany(Villa::class);
    }
 public function getPhotoUrlAttribute(): string
{
    if (! $this->photo) {
        return asset('image/default.jpg');
    }

    // Jika dari seeder (di simpan di public/image/...)
    if (str_starts_with($this->photo, 'image/')) {
        return asset($this->photo);
    }

    // Jika dari upload admin (di simpan di storage/app/public/...)
    return asset('storage/' . $this->photo);
}
}
