<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    // `role` sengaja TIDAK fillable: harus di-set eksplisit.
    protected $fillable = ['name', 'email', 'google_id', 'avatar', 'phone', 'is_active'];
protected $attributes = ['is_active' => true, 'role' => 'customer'];
    protected function casts(): array
    {
        return ['role' => Role::class, 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    /** Admin = role admin DAN email sama persis dengan ADMIN_EMAIL. */
    public function isAdmin(): bool
    {
        return $this->role === Role::Admin
            && strtolower((string) $this->email) === strtolower((string) config('lanskap.admin_email'));
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
