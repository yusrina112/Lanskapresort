<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Enums\BookingStatus;
use App\Enums\Scheme;
use App\Enums\VillaStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Installment;
use App\Models\Setting;
use App\Models\Siteplan;
use App\Models\Villa;
use App\Models\VillaType;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\InstallmentService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function home(AvailabilityService $a, InstallmentService $inst)
    {
        $types = VillaType::orderBy('sort_order')->get();
        $states = $a->states();
        $villas = Villa::where('status', '!=', VillaStatus::Hidden->value)->get(['id', 'villa_type_id']);

        return view('site.home', [
            'types' => $types,
            'available' => $villas->filter(fn ($v) => ($states[$v->id] ?? null) === 'available')->countBy('villa_type_id'),
            'facilities' => Facility::where('kind', 'facility')->orderBy('sort_order')->get(),
            'views' => Facility::where('kind', 'view')->orderBy('sort_order')->get(),
            'plans' => $this->plans($types, $inst),
            'fee' => $inst->feeAmount(),
            'contact' => Setting::get('contact_phone'),
        ]);
    }

    public function map(AvailabilityService $a)
    {
        $plan = Siteplan::where('is_active', true)->firstOrFail();

        return response()->json([
            'width' => $plan->width, 'height' => $plan->height,
            'image' => $plan->image_path ? asset('storage/'.$plan->image_path) : null,
            'units' => $a->siteplanMap($plan),
        ]);
    }

    public function unit(Villa $villa, AvailabilityService $a, InstallmentService $inst)
    {
        abort_if($villa->status === VillaStatus::Hidden, 404);
        $villa->load('type');

        return view('site.unit', [
            'villa' => $villa,
            'available' => $a->isAvailable($villa),
            'plans' => $villa->type ? $this->plans(collect([$villa->type]), $inst)[$villa->type->id] : [],
            'fee' => $inst->feeAmount(),
            'contact' => Setting::get('contact_phone'),
        ]);
    }

    public function book(Request $r, Villa $villa, BookingService $svc)
    {
        $d = $r->validate([
            'scheme' => 'required|in:'.implode(',', array_column(Scheme::cases(), 'value')),
            'buyer_name' => 'required|string|max:100', 'buyer_phone' => 'required|string|max:20',
            'buyer_notes' => 'nullable|string|max:500',
        ]);
        try {
            $booking = $svc->create($r->user(), $villa, $d);
        } catch (BookingException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }

        return redirect()->route('booking.show', $booking)
            ->with('ok', 'Pemesanan dibuat. Unit ditahan hingga booking fee dibayar.');
    }

    public function mine(Request $r)
    {
        return view('site.mine', ['bookings' => $r->user()->bookings()->with('villa')->latest()->get()]);
    }

    public function booking(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id, 404);

        return view('site.booking', ['booking' => $booking->load(['villa.type', 'installments']), 'contact' => Setting::get('contact_phone')]);
    }

    public function pay(Request $r, Booking $booking, Installment $installment, PaymentService $pay, PaymentGateway $gw)
    {
        abort_unless($booking->user_id === $r->user()->id && $installment->booking_id === $booking->id, 404);
        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Reserved], true)) {
            return back()->with('err', 'Pemesanan ini tidak menerima pembayaran.');
        }
        try {
            $payment = $pay->createPending($installment, 'gateway', 'midtrans');
            $gw->createTransaction($payment);
        } catch (BookingException $e) {
            return back()->with('err', $e->getMessage());
        }

        return redirect()->away($payment->fresh()->payment_url);
    }

    public function notify(Request $r, PaymentGateway $gw, PaymentService $pay)
    {
        try {
            $gw->handleNotification($r->all(), $pay);
        } catch (BookingException $e) {
            return response($e->getMessage(), 403);
        }

        return response('ok');
    }

    /** Simulasi jadwal bayar tiap tipe x skema (satu sumber hitungan dengan saat pemesanan). */
    private function plans($types, InstallmentService $inst): array
    {
        $out = [];
        foreach ($types as $t) {
            foreach (Scheme::cases() as $s) {
                try {
                    $rows = $inst->plan((int) $t->base_price, $s);
                } catch (BookingException) {
                    continue;
                }
                $out[$t->id][$s->value] = [
                    'label' => $s->label(), 'markup' => $inst->markup($s), 'total' => $inst->total((int) $t->base_price, $s),
                    'rows' => array_map(fn ($r) => ['label' => $r['label'], 'amount' => $r['amount'], 'when' => $r['offset'] === 0 ? 'Saat pemesanan' : 'H+'.$r['offset']], $rows),
                ];
            }
        }

        return $out;
    }
}
