<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Enums\BookingStatus;
use App\Enums\InstallmentStatus;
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
            'width' => $plan->width,
            'height' => $plan->height,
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
            'ownership_mode' => 'required|in:buy,revenue_share',
            'scheme' => 'required|in:'.implode(',', array_column(Scheme::cases(), 'value')),
            'buyer_name' => 'required|string|max:100',
            'buyer_phone' => 'required|string|max:20',
            'buyer_notes' => 'nullable|string|max:500',
            'signature_source' => 'nullable|in:draw,upload',
            'signature_canvas' => 'nullable|string|max:2500000',
            'signature_file' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $isShare = $d['ownership_mode'] === 'revenue_share';
        $sigType = null;
        $sigPayload = null;

        if ($isShare) {
            $r->validate([
                'agreement_accepted' => 'accepted',
            ], [
                'agreement_accepted.accepted' => 'Centang persetujuan surat kerja sama bagi hasil terlebih dahulu.',
            ]);

            $source = $d['signature_source'] ?? 'draw';
            if ($source === 'upload') {
                if (! $r->hasFile('signature_file')) {
                    return back()->withInput()->with('err', 'Pilih file gambar tanda tangan terlebih dahulu.');
                }
                $sigType = 'upload';
                $sigPayload = $r->file('signature_file')->store('signatures', 'public');
            } else {
                $canvasData = trim((string) ($d['signature_canvas'] ?? ''));
                if ($canvasData === '' || ! str_starts_with($canvasData, 'data:image/')) {
                    return back()->withInput()->with('err', 'Silakan gambar tanda tangan di kertas TTD atau pilih file gambar TTD.');
                }
                $sigType = 'draw';
                $sigPayload = $canvasData;
            }
        }

        

        try {
            $booking = $svc->create($r->user(), $villa, $d);
            $booking->update([
                'ownership_mode' => $d['ownership_mode'],
                'agreement_accepted' => $isShare,
                'agreement_accepted_at' => $isShare ? now() : null,
                'signature_type' => $sigType,
                'signature_data' => $sigPayload,
            ]);
        } catch (BookingException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }

        return redirect()->route('booking.show', $booking)
            ->with('ok', $isShare
                ? 'Pemesanan Bagi Hasil & surat kerja sama tercatat. Unit ditahan hingga booking fee dibayar.'
                : 'Pemesanan Beli Villa dibuat. Unit ditahan hingga booking fee dibayar.');
    }

    public function mine(Request $r)
    {
        return view('site.mine', ['bookings' => $r->user()->bookings()->with('villa')->latest()->get()]);
    }

    public function booking(Request $r, Booking $booking)
    {
        abort_unless($booking->user_id === $r->user()->id, 404);

        return view('site.booking', [
            'booking' => $booking->load(['villa.type', 'installments']),
            'contact' => Setting::get('contact_phone'),
        ]);
    }

    public function pay(Request $r, Booking $booking, Installment $installment, PaymentService $pay, PaymentGateway $gw)
    {
        abort_unless($booking->user_id === $r->user()->id && $installment->booking_id === $booking->id, 404);

        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Reserved], true)) {
            $msg = 'Pemesanan ini tidak menerima pembayaran.';

            return $r->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('err', $msg);
        }

        if ($installment->status === InstallmentStatus::Cancelled || $installment->remaining() <= 0) {
            $msg = 'Tagihan ini sudah lunas atau dibatalkan.';

            return $r->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('err', $msg);
        }

        try {
            $payment = $pay->createPending($installment, 'gateway', 'midtrans');
            $gw->createTransaction($payment);
            $fresh = $payment->fresh();
        } catch (BookingException $e) {
            return $r->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->with('err', $e->getMessage());
        }

        if ($r->expectsJson()) {
            if (! $fresh?->snap_token) {
                return response()->json(['message' => 'Token pembayaran belum tersedia.'], 422);
            }

            return response()->json([
                'snap_token' => $fresh->snap_token,
                'payment_url' => $fresh->payment_url,
            ]);
        }

        if (! $fresh?->payment_url) {
            return back()->with('err', 'Tautan pembayaran belum tersedia. Silakan coba lagi.');
        }

        return redirect()->away($fresh->payment_url);
    }

    public function notify(Request $r, PaymentGateway $gw, PaymentService $pay)
    {
        try {
            $gw->handleNotification($r->all(), $pay);
        } catch (BookingException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'signature') ? 403 : 422;

            return response($e->getMessage(), $code);
        }

        return response('ok');
    }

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
                    'label' => $s->label(),
                    'markup' => $inst->markup($s),
                    'total' => $inst->total((int) $t->base_price, $s),
                    'rows' => array_map(
                        fn ($r) => [
                            'label' => $r['label'],
                            'amount' => $r['amount'],
                            'when' => $r['offset'] === 0 ? 'Saat pemesanan' : 'H+'.$r['offset'],
                        ],
                        $rows
                    ),
                ];
            }
        }

        return $out;
    }
}