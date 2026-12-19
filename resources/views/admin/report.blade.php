@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $in = 'rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-sm text-ink transition-all duration-200 placeholder:text-ink/35 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $ddTrigger = 'flex w-full items-center justify-between gap-2 rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-left text-sm text-ink transition-all duration-200 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $ddMenu = 'absolute left-0 z-30 mt-1.5 hidden max-h-60 w-full overflow-y-auto rounded-2xl border border-spruce/15 bg-white p-1.5 shadow-[0_12px_30px_rgb(0,0,0,0.08)]';
  $kpis = [
    ['Pemasukan bersih', $m($s['revenue']), 'text-emerald-700'], ['Pengeluaran', $m($s['expenses']), 'text-amber-700'],
    [$s['profit'] >= 0 ? 'Laba' : 'Rugi', $m($s['profit']), $s['profit'] >= 0 ? 'text-spruce' : 'text-red-700'], ['Unit dipesan bulan ini', $s['units_reserved'], 'text-ink'],
  ];
  $months = collect(range(1, 12))->mapWithKeys(fn ($i) => [$i => \Illuminate\Support\Carbon::create(null, $i, 1)->locale('id')->translatedFormat('F')]);
  $firstCat = $categories->first();
@endphp

<div class="print:hidden">
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Laporan</h1>
  <p class="mt-1 text-sm text-ink/60">Untung rugi dan rekapitulasi penjualan per bulan.</p>
  <form method="get" action="{{ route('admin.report') }}" class="mt-5 flex flex-wrap items-end gap-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm">
    <div data-dd class="relative min-w-[10rem] flex-1 sm:flex-none">
      <input type="hidden" name="month" value="{{ $month }}">
      <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
        <span data-dd-label class="truncate">{{ $months[$month] ?? $month }}</span>
        <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
      </button>
      <div data-dd-menu class="{{ $ddMenu }}">
        @foreach($months as $i => $mName)
          <button type="button" data-dd-option data-value="{{ $i }}" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ (int) $i === (int) $month ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $mName }}</button>
        @endforeach
      </div>
    </div>
    <input type="number" name="year" value="{{ $year }}" class="{{ $in }} w-28">
    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">Tampilkan</button>
    <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-amber-400 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 transition hover:bg-amber-100 sm:ml-auto">
      <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>Cetak rekapitulasi penjualan
    </button>
  </form>
</div>

<div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  @foreach($kpis as [$l, $v, $c])
  <div class="rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm print:shadow-none"><p class="text-sm text-ink/60">{{ $l }}</p><p class="mt-2 font-display text-2xl font-semibold tracking-tight sm:text-3xl {{ $c }}">{{ $v }}</p></div>
  @endforeach
</div>

<h2 class="mt-8 font-display text-2xl font-semibold sm:text-3xl">Rekapitulasi penjualan {{ $s['period'] }}</h2>
<div class="mt-3 overflow-x-auto rounded-2xl border border-spruce/10 bg-white shadow-sm print:shadow-none">
  <table class="w-full min-w-[40rem] text-left text-sm">
    <thead class="bg-mist text-xs uppercase tracking-wide text-ink/60"><tr><th class="px-4 py-3 font-semibold">Tanggal</th><th class="px-4 py-3 font-semibold">Kode</th><th class="px-4 py-3 font-semibold">Unit</th><th class="px-4 py-3 font-semibold">Pembeli</th><th class="px-4 py-3 font-semibold">Tagihan</th><th class="px-4 py-3 font-semibold">Metode</th><th class="px-4 py-3 text-right font-semibold">Jumlah</th></tr></thead>
    <tbody class="divide-y divide-spruce/10">
    @forelse($recap as $r)<tr class="hover:bg-mist/70"><td class="px-4 py-3">{{ $r['tanggal'] }}</td><td class="px-4 py-3 font-medium">{{ $r['kode'] }}</td><td class="px-4 py-3">{{ $r['unit'] }}</td><td class="px-4 py-3">{{ $r['pembeli'] }}</td><td class="px-4 py-3">{{ $r['tagihan'] }}</td><td class="px-4 py-3">{{ $r['metode'] }}</td><td class="px-4 py-3 text-right">{{ $m($r['jumlah']) }}</td></tr>
    @empty<tr><td colspan="7" class="px-4 py-12 text-center text-ink/50">Belum ada pembayaran masuk.</td></tr>@endforelse
    </tbody>
    <tfoot class="border-t-2 border-spruce/20 bg-spruce-100/60"><tr class="font-semibold"><td colspan="6" class="px-4 py-3 text-right">Total pembayaran masuk</td><td class="px-4 py-3 text-right">{{ $m($recap->sum('jumlah')) }}</td></tr></tfoot>
  </table>
</div>

<div class="print:hidden">
  <h2 class="mt-8 font-display text-2xl font-semibold sm:text-3xl">Pengeluaran</h2>
  <form method="post" action="{{ route('admin.expense.store') }}" class="mt-3 grid gap-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[9rem_13rem_1fr_10rem_auto]">@csrf
    <input type="date" name="spent_at" value="{{ today()->toDateString() }}" required class="{{ $in }}">
    <div data-dd class="relative">
      <input type="hidden" name="expense_category_id" value="{{ $firstCat?->id ?? '' }}">
      <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
        <span data-dd-label class="truncate {{ $firstCat ? 'text-ink' : 'text-ink/45' }}">{{ $firstCat?->name ?? '-' }}</span>
        <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
      </button>
      <div data-dd-menu class="{{ $ddMenu }}">
        @foreach($categories as $idx => $c)
          <button type="button" data-dd-option data-value="{{ $c->id }}" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $idx === 0 ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $c->name }}</button>
        @endforeach
      </div>
    </div>
    <input name="description" required placeholder="Keterangan" class="{{ $in }} sm:col-span-2 lg:col-span-1">
    <input type="number" name="amount" min="1" required placeholder="Jumlah (Rp)" class="{{ $in }}">
    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">Tambah</button>
  </form>
  <div class="mt-3 divide-y divide-spruce/10 overflow-hidden rounded-2xl border border-spruce/10 bg-white text-sm shadow-sm">
  @forelse($expenses as $e)
    <div class="flex items-center justify-between gap-3 p-4">
      <div class="min-w-0"><p class="truncate font-medium">{{ $e->description }}</p><p class="text-xs text-ink/60">{{ $e->spent_at->format('d/m') }} · {{ $e->category->name }}</p></div>
      <div class="flex shrink-0 items-center gap-4"><span class="font-semibold">{{ $m($e->amount) }}</span>
        <form method="post" action="{{ route('admin.expense.delete', $e) }}" onsubmit="return confirm('Hapus pengeluaran ini?')">@csrf @method('DELETE')<button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60">Hapus</button></form></div>
    </div>
  @empty
    <p class="p-8 text-center text-ink/50">Belum ada pengeluaran bulan ini.</p>
  @endforelse
  </div>
</div>

<script>
(function () {
  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-dd-trigger]');
    if (trigger) {
      e.preventDefault();
      const menu = trigger.closest('[data-dd]').querySelector('[data-dd-menu]');
      const isOpen = !menu.classList.contains('hidden');
      document.querySelectorAll('[data-dd-menu]').forEach(m => m.classList.add('hidden'));
      if (!isOpen) menu.classList.remove('hidden');
      return;
    }
    const opt = e.target.closest('[data-dd-option]');
    if (opt) {
      const box = opt.closest('[data-dd]');
      box.querySelector('input[type="hidden"]').value = opt.dataset.value ?? '';
      box.querySelector('[data-dd-label]').textContent = opt.textContent.trim();
      box.querySelectorAll('[data-dd-option]').forEach(el => el.classList.remove('bg-spruce/10', 'font-semibold', 'text-spruce'));
      opt.classList.add('bg-spruce/10', 'font-semibold', 'text-spruce');
      box.querySelector('[data-dd-menu]').classList.add('hidden');
      return;
    }
    if (!e.target.closest('[data-dd]')) {
      document.querySelectorAll('[data-dd-menu]').forEach(m => m.classList.add('hidden'));
    }
  });

  document.addEventListener('submit', function (e) {
    const form = e.target.closest('form');
    if (!form) return;
    const btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (btn && !btn.disabled) {
      btn.disabled = true;
      btn.innerHTML = '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent"></span><span>Memproses...</span>';
    }
  });
})();
</script>
@endsection