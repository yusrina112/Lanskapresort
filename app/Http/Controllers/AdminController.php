<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\InstallmentStatus;
use App\Enums\VillaStatus;
use App\Exceptions\BookingException;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Facility;
use App\Models\Installment;
use App\Models\Setting;
use App\Models\Siteplan;
use App\Models\Villa;
use App\Models\VillaType;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    // ---------------- Dashboard ----------------
    public function dashboard(ReportService $reports, AvailabilityService $a)
    {
        return view('admin.dashboard', [
            'r' => $reports->summary((int) now()->year, (int) now()->month),
            'counts' => $a->states()->countBy(),
            'pending' => Booking::with('villa')->where('status', BookingStatus::Pending->value)->latest()->take(8)->get(),
            'overdue' => Installment::with('booking.villa')->where('status', InstallmentStatus::Overdue->value)->orderBy('due_date')->take(8)->get(),
            'due' => Installment::with('booking.villa')->where('status', InstallmentStatus::Unpaid->value)
                ->whereHas('booking', fn ($q) => $q->whereIn('status', BookingStatus::activeValues()))
                ->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])->orderBy('due_date')->take(8)->get(),
        ]);
    }

    // ---------------- Unit & siteplan ----------------
    public function units(AvailabilityService $a)
    {
        return view('admin.units', [
            'plan' => Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']),
            'villas' => Villa::with('type')->orderBy('sort_order')->orderBy('code')->get(),
            'types' => VillaType::orderBy('sort_order')->get(),
            'viewNames' => Facility::where('kind', 'view')->orderBy('sort_order')->pluck('name'),
            'states' => $a->states(),
        ]);
    }

    public function siteplanSave(Request $r)
    {
        $d = $r->validate(['image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120', 'width' => 'nullable|integer|min:100|max:5000', 'height' => 'nullable|integer|min:100|max:5000']);
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);

        if ($r->hasFile('image')) {
            if ($plan->image_path) {
                Storage::disk('public')->delete($plan->image_path);
            }
            $plan->image_path = $r->file('image')->store('siteplans', 'public');
            [$w, $h] = @getimagesize($r->file('image')->getRealPath()) ?: [null, null];
            $plan->width = $w ?: $plan->width;     // koordinat unit = piksel gambar
            $plan->height = $h ?: $plan->height;
        } else {
            $plan->width = $d['width'] ?? $plan->width;
            $plan->height = $d['height'] ?? $plan->height;
        }
        $plan->save();
        $this->log('siteplan.save', $plan);

        return back()->with('ok', 'Siteplan disimpan.');
    }

    private function unitRules(): array
    {
        return [
            'name' => 'required|string|max:100', 'villa_type_id' => 'required|exists:villa_types,id',
            'view' => 'nullable|string|max:50', 'status' => 'required|in:'.implode(',', array_column(VillaStatus::cases(), 'value')),
            'x' => 'required|integer|min:0', 'y' => 'required|integer|min:0', 'w' => 'required|integer|min:10', 'h' => 'required|integer|min:10',
        ];
    }

    public function unitStore(Request $r)
    {
        $d = $r->validate($this->unitRules() + ['code' => 'required|string|max:20|unique:villas,code']);
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);
        $villa = Villa::create([
            'siteplan_id' => $plan->id, 'villa_type_id' => $d['villa_type_id'], 'code' => $d['code'], 'name' => $d['name'],
            'slug' => $this->slug($d['code'], $d['name']), 'status' => $d['status'], 'view' => $d['view'] ?? null,
            'shape' => ['x' => (int) $d['x'], 'y' => (int) $d['y'], 'w' => (int) $d['w'], 'h' => (int) $d['h']],
        ]);
        $this->log('unit.create', $villa);

        return back()->with('ok', 'Unit ditambahkan.');
    }

    public function unitUpdate(Request $r, Villa $villa)
    {
        $d = $r->validate($this->unitRules());
        $villa->update([
            'villa_type_id' => $d['villa_type_id'], 'name' => $d['name'], 'status' => $d['status'], 'view' => $d['view'] ?? null,
            'shape_type' => 'rect', 'shape' => ['x' => (int) $d['x'], 'y' => (int) $d['y'], 'w' => (int) $d['w'], 'h' => (int) $d['h']],
        ]);
        $this->log('unit.update', $villa);

        return back()->with('ok', "Unit {$villa->code} diperbarui.");
    }

    /** CSV dengan header: code,name,type,view,x,y,w,h  (type = nama tipe vila). */
    public function unitImport(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:512']);
        $plan = Siteplan::firstOrCreate(['is_active' => true], ['name' => 'Siteplan Lanskap Resort']);
        $types = VillaType::all()->keyBy(fn ($t) => Str::lower($t->name));

        $fh = fopen($r->file('file')->getRealPath(), 'r');
        $head = array_map(fn ($h) => Str::lower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($fh) ?: []);
        foreach (['code', 'x', 'y', 'w', 'h'] as $need) {
            if (! in_array($need, $head, true)) {
                fclose($fh);

                return back()->with('err', "Kolom '$need' tidak ditemukan di header CSV.");
            }
        }

        $count = 0;
        while (($row = fgetcsv($fh)) !== false && $count < 300) {
            $row = array_combine($head, array_slice(array_pad($row, count($head), null), 0, count($head))) ?: [];
            $code = trim((string) ($row['code'] ?? ''));
            if ($code === '' || ! is_numeric($row['x'] ?? null) || ! is_numeric($row['y'] ?? null) || ! is_numeric($row['w'] ?? null) || ! is_numeric($row['h'] ?? null)) {
                continue;
            }
            $type = $types[Str::lower(trim((string) ($row['type'] ?? '')))] ?? null;
            $villa = Villa::firstOrNew(['code' => $code]);
            $villa->siteplan_id = $plan->id;
            $villa->name = trim((string) ($row['name'] ?? '')) ?: ($villa->name ?: ($type ? "{$type->name} $code" : "Unit $code"));
            $villa->villa_type_id = $type?->id ?? $villa->villa_type_id;
            $villa->view = trim((string) ($row['view'] ?? '')) ?: $villa->view;
            $villa->shape_type = 'rect';
            $villa->shape = ['x' => (int) $row['x'], 'y' => (int) $row['y'], 'w' => (int) $row['w'], 'h' => (int) $row['h']];
            $villa->slug = $villa->slug ?: $this->slug($code, $villa->name);
            $villa->save();
            $count++;
        }
        fclose($fh);
        $this->log('unit.import', null, ['rows' => $count]);

        return back()->with('ok', "$count unit diimpor.");
    }

    // ---------------- Tipe vila ----------------
    public function types()
    {
        return view('admin.types', ['types' => VillaType::orderBy('sort_order')->get()]);
    }

    public function typeUpdate(Request $r, VillaType $type)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100', 'subtitle' => 'nullable|string|max:100', 'description' => 'nullable|string|max:1500',
            'base_price' => 'required|integer|min:1', 'specs' => 'nullable|string|max:1000', 'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $specs = collect(preg_split('/\R/', (string) ($d['specs'] ?? '')))
            ->map(fn ($l) => array_map('trim', array_pad(explode(':', $l, 2), 2, '')))
            ->filter(fn ($p) => $p[0] !== '' && $p[1] !== '')->values()->all();

        $type->fill(['name' => $d['name'], 'subtitle' => $d['subtitle'] ?? null, 'description' => $d['description'] ?? null, 'base_price' => $d['base_price'], 'specs' => $specs]);
        if ($r->hasFile('cover')) {
            if ($type->cover_path) {
                Storage::disk('public')->delete($type->cover_path);
            }
            $type->cover_path = $r->file('cover')->store('types', 'public');
        }
        $type->save();
        $this->log('type.update', $type, ['base_price' => $d['base_price']]);

        return back()->with('ok', "Tipe {$type->name} disimpan.");
    }

    // ---------------- Transaksi ----------------
    public function bookings(Request $r)
    {
        $q = Booking::with('villa')->latest();
        if ($s = $r->query('status')) {
            $q->where('status', $s);
        }
        if ($k = trim((string) $r->query('q'))) {
            $q->where(fn ($w) => $w->where('code', 'like', "%$k%")->orWhere('buyer_name', 'like', "%$k%")->orWhere('buyer_phone', 'like', "%$k%"));
        }

        return view('admin.bookings', ['bookings' => $q->paginate(20)->withQueryString(), 'statuses' => BookingStatus::cases()]);
    }

    public function booking(Booking $booking)
    {
        return view('admin.booking', ['booking' => $booking->load(['villa.type', 'user', 'installments.payments'])]);
    }

    public function cancel(Request $r, Booking $booking, BookingService $svc)
    {
        $d = $r->validate(['reason' => 'required|string|max:200', 'refund' => 'nullable|integer|min:0']);

        return $this->run(fn () => $svc->cancel($booking, $d['reason'], (int) ($d['refund'] ?? 0)), 'booking.cancel', $booking, 'Pemesanan dibatalkan.');
    }

    public function ppjb(Booking $booking, BookingService $svc)
    {
        return $this->run(fn () => $svc->markPpjb($booking), 'booking.ppjb', $booking, 'PPJB dicatat. Unit ditandai terjual.');
    }

    public function pay(Request $r, Installment $installment, PaymentService $pay)
    {
        $d = $r->validate(['amount' => 'required|integer|min:1', 'method' => 'required|in:cash,transfer', 'note' => 'nullable|string|max:200']);
        $booking = $installment->booking;
        if ($installment->status === InstallmentStatus::Cancelled || ! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Reserved], true)) {
            return back()->with('err', 'Pemesanan ini tidak menerima pembayaran lagi.');
        }

        return $this->run(fn () => $pay->recordManual($installment, (int) $d['amount'], $r->user(), $d['method'], $d['note'] ?? null),
            'payment.manual', $booking, 'Pembayaran dicatat.', ['amount' => $d['amount'], 'tagihan' => $installment->label]);
    }

    // ---------------- Laporan ----------------
    public function report(Request $r, ReportService $reports)
    {
        $year = (int) $r->query('year', now()->year);
        $month = (int) $r->query('month', now()->month);
        abort_unless($month >= 1 && $month <= 12 && $year >= 2020 && $year <= 2100, 404);

        return view('admin.report', [
            'year' => $year, 'month' => $month, 's' => $reports->summary($year, $month), 'recap' => $reports->salesRecap($year, $month),
            'expenses' => Expense::with('category')->whereYear('spent_at', $year)->whereMonth('spent_at', $month)->orderBy('spent_at')->get(),
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function expenseStore(Request $r)
    {
        $d = $r->validate(['expense_category_id' => 'required|exists:expense_categories,id', 'spent_at' => 'required|date', 'description' => 'required|string|max:200', 'amount' => 'required|integer|min:1']);
        $this->log('expense.create', Expense::create($d + ['created_by' => $r->user()->id]), ['amount' => $d['amount']]);

        return back()->with('ok', 'Pengeluaran dicatat.');
    }

    public function expenseDelete(Expense $expense)
    {
        $this->log('expense.delete', $expense, ['amount' => $expense->amount, 'description' => $expense->description]);
        $expense->delete();

        return back()->with('ok', 'Pengeluaran dihapus.');
    }

    // ---------------- Pengaturan ----------------
    private const SETTING_FIELDS = [
        'villa_name' => ['Nama kawasan', 'text'], 'contact_phone' => ['WhatsApp kontak (62812…) untuk tombol survei', 'text'],
        'booking_fee' => ['Booking fee (Rp)', 'number'], 'dp_percent' => ['DP skema bertahap (% dari harga setelah penyesuaian)', 'number'],
        'dp_days' => ['Batas bayar DP / pelunasan tunai (H+ hari setelah booking fee)', 'number'], 'hold_hours' => ['Unit ditahan menunggu booking fee (jam)', 'number'],
        'markup_3_months' => ['Penyesuaian harga skema 3 bulan (%)', 'number'], 'markup_6_months' => ['Penyesuaian harga skema 6 bulan (%)', 'number'],
    ];

    public function settings()
    {
        return view('admin.settings', ['fields' => self::SETTING_FIELDS, 'values' => collect(self::SETTING_FIELDS)->map(fn ($f, $k) => Setting::get($k))->all()]);
    }

    public function settingsSave(Request $r)
    {
        foreach (self::SETTING_FIELDS as $k => [$label, $type]) {
            $v = $r->input($k);
            Setting::put($k, match (true) {
                $type === 'number' => max(0, (int) $v),
                $k === 'contact_phone' => Phone::normalize((string) $v),
                default => trim((string) $v),
            });
        }
        $this->log('settings.save');

        return back()->with('ok', 'Pengaturan disimpan. Berlaku untuk pemesanan baru.');
    }

    // ---------------- util ----------------
    private function run(\Closure $fn, string $action, $subject, string $okMsg, array $props = [])
    {
        try {
            $fn();
        } catch (BookingException $e) {
            return back()->with('err', $e->getMessage());
        }
        $this->log($action, $subject, $props);

        return back()->with('ok', $okMsg);
    }

    private function slug(string $code, string $name): string
    {
        $base = Str::slug("$name $code");
        $slug = $base;
        for ($i = 2; Villa::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    private function log(string $action, $subject = null, array $props = []): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'action' => $action,
            'subject_type' => $subject ? $subject::class : null, 'subject_id' => $subject?->getKey(),
            'properties' => $props ?: null, 'ip_address' => request()->ip(),
        ]);
    }
}
