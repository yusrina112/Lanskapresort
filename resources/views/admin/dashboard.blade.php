@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $totalUnit = max(1, ($counts['available'] ?? 0) + ($counts['reserved'] ?? 0) + ($counts['sold'] ?? 0));
  $kpis = [
    ['Pemasukan bersih', $m($r['revenue']), 'M12 6v12m-3-2.5c0 1 1.3 1.5 3 1.5s3-.6 3-1.8c0-3-6-1.4-6-4.4 0-1.2 1.3-1.8 3-1.8s3 .6 3 1.6', 'emerald'],
    ['Pengeluaran', $m($r['expenses']), 'M2.25 6 9 12.75l4.3-4.3 8.45 8.45M21.75 17v-5.5m0 5.5h-5.5', 'amber'],
    [$r['profit'] >= 0 ? 'Laba' : 'Rugi', $m($r['profit']), 'M3 13.5 9 7.5l4 4 8-8M21 3.5v5.5m0-5.5h-5.5', $r['profit'] >= 0 ? 'spruce' : 'red'],
    ['Sisa tagihan pembeli', $m($r['receivables']), 'M12 6v6l4 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'slate'],
  ];
  $tones = [
    'emerald' => 'bg-emerald-50 text-emerald-700', 'amber' => 'bg-amber-50 text-amber-700',
    'spruce' => 'bg-spruce-100 text-spruce', 'red' => 'bg-red-50 text-red-700', 'slate' => 'bg-slate-100 text-slate-600',
  ];
  $units = [
    ['Tersedia', $counts['available'] ?? 0, 'bg-emerald-500'],
    ['Dipesan', $counts['reserved'] ?? 0, 'bg-amber-400'],
    ['Terjual', $counts['sold'] ?? 0, 'bg-spruce'],
  ];
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
  <div>
    <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Dashboard</h1>
    <p class="mt-1 text-sm text-ink/60">Ringkasan penjualan dan tagihan.</p>
  </div>
  <span class="inline-flex items-center gap-2 rounded-full border border-spruce/15 bg-white px-3.5 py-1.5 text-sm font-medium shadow-sm">
    <span class="h-2 w-2 rounded-full bg-amber-400"></span>{{ $r['period'] }}
  </span>
</div>

<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  @foreach($kpis as [$l, $v, $ico, $tone])
  <div class="rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between">
      <p class="text-sm text-ink/60">{{ $l }}</p>
      <span class="grid h-9 w-9 place-items-center rounded-xl {{ $tones[$tone] }}">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ico }}"/></svg>
      </span>
    </div>
    <p class="mt-3 font-display text-2xl font-semibold tracking-tight sm:text-3xl">{{ $v }}</p>
  </div>
  @endforeach
</div>

<div class="mt-4 rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm">
  <div class="flex items-center justify-between">
    <h2 class="font-display text-xl font-semibold">Status unit</h2>
    <span class="text-sm text-ink/60">{{ $totalUnit }} unit</span>
  </div>
  <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-mist">
    @foreach($units as [$l, $v, $bar])<div class="{{ $bar }}" style="width: {{ round($v / $totalUnit * 100) }}%"></div>@endforeach
  </div>
  <div class="mt-4 grid grid-cols-3 gap-3">
    @foreach($units as [$l, $v, $bar])
    <div><p class="flex items-center gap-2 text-sm text-ink/60"><span class="h-2.5 w-2.5 rounded-full {{ $bar }}"></span>{{ $l }}</p><p class="mt-1 font-display text-2xl font-semibold sm:text-3xl">{{ $v }}</p></div>
    @endforeach
  </div>
</div>

<div class="mt-4 grid gap-4 lg:grid-cols-3">
  <section class="rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between"><h2 class="font-display text-xl font-semibold">Menunggu booking fee</h2><span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">{{ count($pending) }}</span></div>
    <div class="mt-3 divide-y divide-spruce/10">
    @forelse($pending as $b)
      <a href="{{ route('admin.booking', $b) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-mist">
        <span class="min-w-0"><span class="block truncate font-medium">{{ $b->villa->name }}</span><span class="block truncate text-ink/60">{{ $b->buyer_name }}</span></span>
        <span class="shrink-0 text-xs text-ink/60">{{ $b->hold_expires_at?->format('d/m H:i') }}</span>
      </a>
    @empty
      <p class="py-6 text-center text-sm text-ink/50">Tidak ada yang menunggu.</p>
    @endforelse
    </div>
  </section>

  <section class="rounded-2xl border border-spruce/10 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between"><h2 class="font-display text-xl font-semibold">Jatuh tempo 7 hari</h2><span class="rounded-full bg-spruce-100 px-2.5 py-0.5 text-xs font-semibold text-spruce">{{ count($due) }}</span></div>
    <div class="mt-3 divide-y divide-spruce/10">
    @forelse($due as $i)
      <a href="{{ route('admin.booking', $i->booking) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-mist">
        <span class="min-w-0"><span class="block truncate font-medium">{{ $i->booking->buyer_name }}</span><span class="block truncate text-ink/60">{{ $i->label }}</span></span>
        <span class="shrink-0 text-right"><span class="block font-medium">{{ $m($i->remaining()) }}</span><span class="block text-xs text-ink/60">{{ $i->due_date->format('d/m') }}</span></span>
      </a>
    @empty
      <p class="py-6 text-center text-sm text-ink/50">Tidak ada tagihan dekat.</p>
    @endforelse
    </div>
  </section>

  <section class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between"><h2 class="font-display text-xl font-semibold">Terlambat</h2><span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">{{ count($overdue) }}</span></div>
    <div class="mt-3 divide-y divide-spruce/10">
    @forelse($overdue as $i)
      <a href="{{ route('admin.booking', $i->booking) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-red-50/60">
        <span class="min-w-0"><span class="block truncate font-medium">{{ $i->booking->buyer_name }}</span><span class="block truncate text-ink/60">{{ $i->label }}</span></span>
        <span class="shrink-0 text-right"><span class="block font-medium text-red-700">{{ $m($i->remaining()) }}</span><span class="block text-xs text-ink/60">{{ $i->due_date->format('d/m') }}</span></span>
      </a>
    @empty
      <p class="py-6 text-center text-sm text-ink/50">Tidak ada yang terlambat.</p>
    @endforelse
    </div>
  </section>
</div>
@endsection
