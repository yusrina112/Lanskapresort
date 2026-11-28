<?php

namespace App\Enums;

/** Skema pembayaran: tunai, bertahap 3 bulan, bertahap 6 bulan. */
enum Scheme: string
{
    case Cash = 'cash';
    case ThreeMonths = '3_months';
    case SixMonths = '6_months';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Pembayaran tunai (cash)',
            self::ThreeMonths => 'Bertahap 3 bulan',
            self::SixMonths => 'Bertahap 6 bulan',
        };
    }

    public function months(): int
    {
        return match ($this) { self::Cash => 0, self::ThreeMonths => 3, self::SixMonths => 6 };
    }

    /** Jumlah tahap pelunasan setelah DP. */
    public function stages(): int
    {
        return match ($this) { self::Cash => 0, self::ThreeMonths => 2, self::SixMonths => 5 };
    }

    public function defaultMarkup(): int
    {
        return match ($this) { self::Cash => 0, self::ThreeMonths => 10, self::SixMonths => 20 };
    }

    public function isCash(): bool
    {
        return $this === self::Cash;
    }
}
