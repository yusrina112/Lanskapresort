<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\SeasonalPrice;
use App\Models\Setting;
use App\Models\Villa;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Hitung harga menginap per malam.
 * Urutan prioritas harga satu malam:
 *   1. Harga musiman (prioritas tertinggi; lebih spesifik menang: unit > tipe > semua)
 *   2. Harga weekend (malam Jumat & Sabtu secara default, bisa diubah di Pengaturan)
 *   3. Harga weekday
 */
class PricingService
{
    /** @return array{nights:int,total:int,average:int,breakdown:array<int,array{date:string,price:int,rule:string}>} */
    public function quote(Villa $villa, CarbonInterface $in, CarbonInterface $out): array
    {
        $start = Carbon::parse($in->toDateString())->startOfDay();
        $end = Carbon::parse($out->toDateString())->startOfDay();
        $nights = (int) round($start->diffInDays($end, false));

        if ($nights < 1) {
            throw new BookingException('Tanggal check-out harus setelah check-in.');
        }

        // Hari dalam seminggu yang dihitung tarif weekend (0=Minggu ... 6=Sabtu). Default: malam Jumat & Sabtu.
        $weekendDays = array_map('intval', (array) Setting::get('weekend_days', [5, 6]));
        $seasons = $this->seasonsFor($villa, $start, $end);

        $breakdown = [];
        $total = 0;

        for ($day = $start->copy(); $day->lt($end); $day->addDay()) {
            $season = $seasons->first(fn (SeasonalPrice $s) => $day->gte($s->start_date) && $day->lte($s->end_date));

            if ($season) {
                [$price, $rule] = [(int) $season->price, 'musiman: '.$season->name];
            } elseif (in_array($day->dayOfWeek, $weekendDays, true)) {
                [$price, $rule] = [$villa->weekendPrice(), 'weekend'];
            } else {
                [$price, $rule] = [$villa->weekdayPrice(), 'weekday'];
            }

            $breakdown[] = ['date' => $day->toDateString(), 'price' => $price, 'rule' => $rule];
            $total += $price;
        }

        return [
            'nights' => $nights,
            'total' => $total,
            'average' => intdiv($total, $nights),
            'breakdown' => $breakdown,
        ];
    }

    /** Harga musiman yang beririsan dengan rentang menginap, diurutkan dari yang paling berhak dipakai. */
    private function seasonsFor(Villa $villa, Carbon $start, Carbon $end): Collection
    {
        return SeasonalPrice::query()
            ->where('is_active', true)
            ->where('start_date', '<=', $end->copy()->subDay()->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->where(function ($q) use ($villa) {
                $q->where('villa_id', $villa->id)
                    ->orWhere(function ($w) use ($villa) {
                        $w->whereNull('villa_id')->whereNotNull('villa_type_id')->where('villa_type_id', $villa->villa_type_id);
                    })
                    ->orWhere(function ($w) {
                        $w->whereNull('villa_id')->whereNull('villa_type_id');
                    });
            })
            ->get()
            ->sortByDesc(fn (SeasonalPrice $s) => sprintf('%03d-%d', $s->priority, $s->villa_id ? 2 : ($s->villa_type_id ? 1 : 0)))
            ->values();
    }
}
