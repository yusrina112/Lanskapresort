@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $in = 'w-full rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-sm text-ink transition-all duration-200 placeholder:text-ink/35 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $ddTrigger = 'flex w-full items-center justify-between gap-2 rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-left text-sm text-ink transition-all duration-200 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $ddMenu = 'absolute left-0 z-30 mt-1.5 hidden max-h-60 w-full overflow-y-auto rounded-2xl border border-spruce/15 bg-white p-1.5 shadow-[0_12px_30px_rgb(0,0,0,0.08)]';
  $pill = fn ($v) => match ($v) {
    'pending' => 'bg-amber-50 text-amber-700 ring-amber-200', 'reserved' => 'bg-sky-50 text-sky-700 ring-sky-200',
    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
    default => 'bg-spruce-100 text-spruce ring-spruce/20',
  };
  $curMode = $mode ?? request('mode', '');
  $curStatus = request('status', '');
  $curStatusLabel = collect($statuses)->firstWhere('value', $curStatus)?->label() ?? 'Semua status';
@endphp

<div>
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Transaksi</h1>
  <p class="mt-1 text-sm text-ink/60">Dipisahkan antara pengajuan Beli Villa dan Ikut Bagi Hasil beserta status pembayarannya.</p>
</div>

{{-- Tab pemisah jalur di admin --}}
<div class="mt-4 flex flex-wrap gap-2">
  <a href="{{ route('admin.bookings', array_filter(['q' => request('q'), 'status' => $curStatus])) }}"
     class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $curMode === '' ? 'bg-spruce text-white' : 'border border-spruce/15 bg-white text-ink hover:bg-mist/70' }}">
    <span>Semua</span>
    <span class="rounded-full px-2 py-0.5 text-[11px] {{ $curMode === '' ? 'bg-white/20 text-white' : 'bg-mist text-ink/70' }}">{{ $countsByMode['all'] ?? 0 }}</span>
  </a>
  <a href="{{ route('admin.bookings', array_filter(['mode' => 'buy', 'q' => request('q'), 'status' => $curStatus])) }}"
     class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $curMode === 'buy' ? 'bg-spruce text-white' : 'border border-spruce/15 bg-white text-ink hover:bg-mist/70' }}">
    <span>Beli Villa</span>
    <span class="rounded-full px-2 py-0.5 text-[11px] {{ $curMode === 'buy' ? 'bg-white/20 text-white' : 'bg-mist text-ink/70' }}">{{ $countsByMode['buy'] ?? 0 }}</span>
  </a>
  <a href="{{ route('admin.bookings', array_filter(['mode' => 'revenue_share', 'q' => request('q'), 'status' => $curStatus])) }}"
     class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $curMode === 'revenue_share' ? 'bg-spruce text-white' : 'border border-spruce/15 bg-white text-ink hover:bg-mist/70' }}">
    <span>Bagi Hasil</span>
    <span class="rounded-full px-2 py-0.5 text-[11px] {{ $curMode === 'revenue_share' ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-800' }}">{{ $countsByMode['revenue_share'] ?? 0 }}</span>
  </a>
</div>

<form method="get" action="{{ route('admin.bookings') }}" class="mt-4 grid gap-3 rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:grid-cols-[1fr_14rem_auto]">
  @if($curMode !== '')
    <input type="hidden" name="mode" value="{{ $curMode }}">
  @endif
  <input name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, atau no. HP" class="{{ $in }}">
  <div data-dd class="relative">
    <input type="hidden" name="status" value="{{ $curStatus }}">
    <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
      <span data-dd-label class="truncate">{{ $curStatusLabel }}</span>
      <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </button>
    <div data-dd-menu class="{{ $ddMenu }}">
      <button type="button" data-dd-option data-value="" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $curStatus === '' ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">Semua status</button>
      @foreach($statuses as $s)
        <button type="button" data-dd-option data-value="{{ $s->value }}" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $curStatus === $s->value ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $s->label() }}</button>
      @endforeach
    </div>
  </div>
  <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">Cari</button>
</form>

{{-- Desktop: tabel --}}
<div class="mt-4 hidden overflow-hidden rounded-2xl border border-spruce/10 bg-white shadow-sm md:block">
  <table class="w-full text-left text-sm">
    <thead class="bg-mist text-xs uppercase tracking-wide text-ink/60">
      <tr>
        <th class="px-4 py-3 font-semibold">Kode</th>
        <th class="px-4 py-3 font-semibold">Jalur</th>
        <th class="px-4 py-3 font-semibold">Pembeli</th>
        <th class="px-4 py-3 font-semibold">Unit</th>
        <th class="px-4 py-3 font-semibold">Skema</th>
        <th class="px-4 py-3 text-right font-semibold">Total</th>
        <th class="px-4 py-3 text-right font-semibold">Sisa</th>
        <th class="px-4 py-3 font-semibold">Status</th>
        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-spruce/10">
    @forelse($bookings as $b)
      @php $isShare = ($b->ownership_mode ?? 'buy') === 'revenue_share'; @endphp
      <tr class="transition hover:bg-mist/70">
        <td class="px-4 py-3"><a class="font-semibold text-spruce hover:underline" href="{{ route('admin.booking', $b) }}">{{ $b->code }}</a></td>
        <td class="px-4 py-3">
          @if($isShare)
            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Bagi Hasil</span>
          @else
            <span class="inline-flex rounded-full bg-spruce-100 px-2.5 py-0.5 text-xs font-semibold text-spruce">Beli Villa</span>
          @endif
        </td>
        <td class="px-4 py-3">{{ $b->buyer_name }}</td>
        <td class="px-4 py-3">{{ $b->villa->code }}</td>
        <td class="px-4 py-3 text-ink/70">{{ $b->scheme->label() }}</td>
        <td class="px-4 py-3 text-right">{{ $m($b->total_price) }}</td>
        <td class="px-4 py-3 text-right font-medium">{{ $m($b->outstanding()) }}</td>
        <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $pill($b->status->value) }}">{{ $b->status->label() }}</span></td>
        <td class="px-4 py-3 text-right">
          <a href="{{ $waListUrls[$b->id] ?? '#' }}" target="_blank" rel="noopener"
             class="inline-flex items-center rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white transition hover:bg-emerald-700">
            WA
          </a>
        </td>
      </tr>
    @empty
      <tr><td colspan="9" class="px-4 py-12 text-center text-ink/50">Tidak ada transaksi.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

{{-- Mobile: kartu --}}
<div class="mt-4 space-y-3 md:hidden">
  @forelse($bookings as $b)
  @php $isShare = ($b->ownership_mode ?? 'buy') === 'revenue_share'; @endphp
  <div class="rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm">
    <a href="{{ route('admin.booking', $b) }}" class="block active:bg-mist">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-1.5">
            <p class="font-semibold text-spruce">{{ $b->code }}</p>
            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isShare ? 'bg-amber-100 text-amber-900' : 'bg-spruce-100 text-spruce' }}">{{ $isShare ? 'Bagi Hasil' : 'Beli Villa' }}</span>
          </div>
          <p class="truncate text-sm">{{ $b->buyer_name }}</p>
        </div>
        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $pill($b->status->value) }}">{{ $b->status->label() }}</span>
      </div>
      <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
        <div><p class="text-xs text-ink/50">Unit · Skema</p><p>{{ $b->villa->code }} · {{ $b->scheme->label() }}</p></div>
        <div class="text-right"><p class="text-xs text-ink/50">Sisa tagihan</p><p class="font-semibold">{{ $m($b->outstanding()) }}</p></div>
      </div>
    </a>
    <div class="mt-3 border-t border-spruce/10 pt-3 text-right">
      <a href="{{ $waListUrls[$b->id] ?? '#' }}" target="_blank" rel="noopener"
         class="inline-flex items-center rounded-full bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
        Chat WA Customer
      </a>
    </div>
  </div>
  @empty
  <p class="rounded-2xl border border-spruce/10 bg-white p-8 text-center text-sm text-ink/50">Tidak ada transaksi.</p>
  @endforelse
</div>
<div class="mt-5">{{ $bookings->links() }}</div>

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
