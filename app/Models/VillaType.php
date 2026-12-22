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

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        // Jika dari seeder (disimpan di public/image/...)
        if (str_starts_with($this->cover_path, 'image/')) {
            return asset($this->cover_path);
        }

        // Jika dari upload admin (disimpan di storage/app/public/...)
        return asset('storage/' . $this->cover_path);
    }
}