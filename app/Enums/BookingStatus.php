<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';       // menunggu booking fee, unit ditahan sementara
    case Reserved = 'reserved';     // booking fee masuk, unit dipesan
    case Paid = 'paid';             // seluruh kewajiban lunas
    case Ppjb = 'ppjb';             // PPJB sudah ditandatangani di hadapan notaris
    case Cancelled = 'cancelled';
    case Expired = 'expired';       // hold habis sebelum booking fee dibayar

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu booking fee',
            self::Reserved => 'Unit dipesan',
            self::Paid => 'Lunas',
            self::Ppjb => 'PPJB ditandatangani',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    /** Status yang pasti mengunci unit. Pending dicek terpisah lewat hold_expires_at. */
    public static function lockingValues(): array
    {
        return [self::Reserved->value, self::Paid->value, self::Ppjb->value];
    }

    public static function activeValues(): array
    {
        return [self::Pending->value, self::Reserved->value, self::Paid->value];
    }
}
