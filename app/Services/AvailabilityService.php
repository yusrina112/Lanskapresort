<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\VillaStatus;
use App\Models\Booking;
use App\Models\Siteplan;
use App\Models\Villa;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function isAvailable(Villa $villa): bool
    {
        return $villa->status === VillaStatus::Available
            && ! Booking::query()->where('villa_id', $villa->id)->blocking()->exists();
    }

    /** @return Collection<int,string> villa_id => available | reserved | sold (unit tersembunyi tidak ikut) */
    public function states(): Collection
    {
        $blocking = Booking::query()->blocking()->get(['villa_id', 'status'])->keyBy('villa_id');

        return Villa::query()->where('status', '!=', VillaStatus::Hidden->value)->get(['id', 'status'])
            ->mapWithKeys(fn (Villa $v) => [$v->id => match (true) {
                $v->status === VillaStatus::Sold => 'sold',
                isset($blocking[$v->id]) => in_array($blocking[$v->id]->status, [BookingStatus::Paid, BookingStatus::Ppjb], true) ? 'sold' : 'reserved',
                default => 'available',
            }]);
    }

    /** Data untuk mewarnai siteplan. */
    public function siteplanMap(Siteplan $siteplan): Collection
    {
        $states = $this->states();

        return $siteplan->villas()->with('type')->get()
            ->filter(fn (Villa $v) => $states->has($v->id))
            ->map(fn (Villa $v) => [
                'id' => $v->id, 'code' => $v->code, 'name' => $v->name, 'slug' => $v->slug,
                'type' => $v->type?->name, 'view' => $v->view, 'price' => $v->price(),
                'shape_type' => $v->shape_type, 'shape' => $v->shape, 'state' => $states[$v->id],
            ])->values();
    }
}
