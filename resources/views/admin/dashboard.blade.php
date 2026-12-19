@extends('layouts.admin')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah($n);
  $available = (int) ($counts['available'] ?? 0);
  $reserved = (int) ($counts['reserved'] ?? 0);
  $sold = (int) ($counts['sold'] ?? 0);
  $totalUnit = max(1, $available + $reserved + $sold);

  $kpis = [
    ['Pemasukan', $m($r['revenue']), 'M12 6v12m-3-2.5c0 1 1.3 1.5 3 1.5s3-.6 3-1.8c0-3-6-1.4-6-4.4 0-1.2 1.3-1.8 3-1.8s3 .6 3 1.6', 'emerald'],
    ['Pengeluaran', $m($r['expenses']), 'M2.25 6 9 12.75l4.3-4.3 8.45 8.45M21.75 17v-5.5m0 5.5h-5.5', 'amber'],
    [$r['profit'] >= 0 ? 'Laba' : 'Rugi', $m($r['profit']), 'M3 13.5 9 7.5l4 4 8-8M21 3.5v5.5m0-5.5h-5.5', $r['profit'] >= 0 ? 'spruce' : 'red'],
    ['Sisa tagihan', $m($r['receivables']), 'M12 6v6l4 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'slate'],
  ];
  $tones = [
    'emerald' => 'bg-emerald-50 text-emerald-700', 'amber' => 'bg-amber-50 text-amber-700',
    'spruce' => 'bg-spruce-100 text-spruce', 'red' => 'bg-red-50 text-red-700', 'slate' => 'bg-slate-100 text-slate-600',
  ];
  $units = [
    ['Tersedia', $available, 'bg-emerald-500'],
    ['Dipesan', $reserved, 'bg-amber-400'],
    ['Terjual', $sold, 'bg-spruce'],
  ];
@endphp

<div class="flex flex-wrap items-end justify-between gap-2.5">
  <div>
    <h1 class="font-display text-2xl font-semibold tracking-tight sm:text-4xl">Dashboard</h1>
    <p class="mt-0.5 text-xs text-ink/60 sm:text-sm">Ringkasan penjualan dan tagihan.</p>
  </div>
  <span class="inline-flex items-center gap-2 rounded-full border border-spruce/15 bg-white px-3 py-1 text-xs font-medium shadow-sm sm:px-3.5 sm:py-1.5 sm:text-sm">
    <span class="h-2 w-2 rounded-full bg-amber-400"></span>{{ $r['period'] }}
  </span>
</div>

{{-- KPI: 2x2 di HP biar ringkas, 4 kolom di desktop --}}
<div class="mt-4 grid grid-cols-2 gap-3 sm:mt-6 sm:gap-4 xl:grid-cols-4">
  @foreach($kpis as [$l, $v, $ico, $tone])
  <div class="rounded-2xl border border-spruce/10 bg-white p-3.5 shadow-sm sm:p-5">
    <div class="flex items-center justify-between gap-2">
      <p class="truncate text-xs text-ink/60 sm:text-sm">{{ $l }}</p>
      <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg sm:h-9 sm:w-9 sm:rounded-xl {{ $tones[$tone] }}">
        <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $ico }}"/></svg>
      </span>
    </div>
    <p class="mt-2 truncate font-display text-base font-semibold tracking-tight sm:mt-3 sm:text-2xl xl:text-3xl" title="{{ $v }}">{{ $v }}</p>
  </div>
  @endforeach
</div>

{{-- Grafik Keuangan & Status Unit --}}
<div class="mt-4 grid gap-4 lg:grid-cols-3">
  <div class="rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:p-5 lg:col-span-2">
    <div class="flex items-center justify-between gap-2">
      <h2 class="font-display text-lg font-semibold sm:text-xl">Grafik keuangan</h2>
      <span class="text-xs text-ink/50">{{ $r['period'] }}</span>
    </div>
    <div class="relative mt-3 h-52 sm:h-64">
      <canvas id="financeChart"></canvas>
    </div>
  </div>

  <div class="rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:p-5">
    <div class="flex items-center justify-between">
      <h2 class="font-display text-lg font-semibold sm:text-xl">Status unit</h2>
      <span class="text-xs text-ink/60 sm:text-sm">{{ $totalUnit }} unit</span>
    </div>
    <div class="relative mx-auto mt-3 h-40 max-w-[180px] sm:h-44">
      <canvas id="unitChart"></canvas>
    </div>
    <div class="mt-3 grid grid-cols-3 gap-2 border-t border-spruce/10 pt-3 text-center">
      @foreach($units as [$l, $v, $bar])
      <div>
        <p class="inline-flex items-center gap-1.5 text-[11px] text-ink/60 sm:text-xs">
          <span class="h-2 w-2 rounded-full {{ $bar }}"></span>{{ $l }}
        </p>
        <p class="mt-0.5 font-display text-lg font-semibold sm:text-xl">{{ $v }}</p>
      </div>
      @endforeach
    </div>
  </div>
</div>

{{-- Tab khusus HP untuk 3 daftar tagihan biar tidak scroll panjang --}}
<div class="mt-4 flex gap-1.5 rounded-xl bg-white p-1 shadow-sm border border-spruce/10 lg:hidden" id="listTabs">
  <button type="button" data-tab="pending" class="tab-btn flex-1 rounded-lg bg-spruce px-2 py-2 text-xs font-semibold text-white transition">
    Menunggu ({{ count($pending) }})
  </button>
  <button type="button" data-tab="due" class="tab-btn flex-1 rounded-lg px-2 py-2 text-xs font-medium text-ink/60 transition hover:bg-mist">
    Jatuh tempo ({{ count($due) }})
  </button>
  <button type="button" data-tab="overdue" class="tab-btn flex-1 rounded-lg px-2 py-2 text-xs font-medium text-ink/60 transition hover:bg-mist">
    Telat ({{ count($overdue) }})
  </button>
</div>

<div class="mt-3 grid gap-4 lg:mt-4 lg:grid-cols-3">
  <section data-panel="pending" class="rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:p-5 lg:block">
    <div class="flex items-center justify-between">
      <h2 class="font-display text-lg font-semibold sm:text-xl">Menunggu booking fee</h2>
      <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">{{ count($pending) }}</span>
    </div>
    <div class="mt-3 divide-y divide-spruce/10">
    @forelse($pending as $b)
      <a href="{{ route('admin.booking', $b) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-mist">
        <span class="min-w-0"><span class="block truncate font-medium">{{ $b->villa->name }}</span><span class="block truncate text-xs text-ink/60">{{ $b->buyer_name }}</span></span>
        <span class="shrink-0 text-xs text-ink/60">{{ $b->hold_expires_at?->format('d/m H:i') }}</span>
      </a>
    @empty
      <p class="py-6 text-center text-sm text-ink/50">Tidak ada yang menunggu.</p>
    @endforelse
    </div>
  </section>

  <section data-panel="due" class="hidden rounded-2xl border border-spruce/10 bg-white p-4 shadow-sm sm:p-5 lg:block">
    <div class="flex items-center justify-between">
      <h2 class="font-display text-lg font-semibold sm:text-xl">Jatuh tempo 7 hari</h2>
      <span class="rounded-full bg-spruce-100 px-2.5 py-0.5 text-xs font-semibold text-spruce">{{ count($due) }}</span>
    </div>
    <div class="mt-3 divide-y divide-spruce/10">
    @forelse($due as $i)
      <a href="{{ route('admin.booking', $i->booking) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-mist">
        <span class="min-w-0"><span class="block truncate font-medium">{{ $i->booking->buyer_name }}</span><span class="block truncate text-xs text-ink/60">{{ $i->label }}</span></span>
        <span class="shrink-0 text-right"><span class="block font-medium">{{ $m($i->remaining()) }}</span><span class="block text-xs text-ink/60">{{ $i->due_date->format('d/m') }}</span></span>
      </a>
    @empty
      <p class="py-6 text-center text-sm text-ink/50">Tidak ada tagihan dekat.</p>
    @endforelse
    </div>
  </section>

  <section data-panel="overdue" class="hidden rounded-2xl border border-red-100 bg-white p-4 shadow-sm sm:p-5 lg:block">
    <div class="flex items-center justify-between">
      <h2 class="font-display text-lg font-semibold sm:text-xl">Terlambat</h2>
      <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">{{ count($overdue) }}</span>
    </div>
    <div class="mt-3 divide-y divide-spruce/10">
    @forelse($overdue as $i)
      <a href="{{ route('admin.booking', $i->booking) }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm transition hover:bg-red-50/60">
        <span class="min-w-0"><span class="block truncate font-medium">{{ $i->booking->buyer_name }}</span><span class="block truncate text-xs text-ink/60">{{ $i->label }}</span></span>
        <span class="shrink-0 text-right"><span class="block font-medium text-red-700">{{ $m($i->remaining()) }}</span><span class="block text-xs text-ink/60">{{ $i->due_date->format('d/m') }}</span></span>
      </a>
    @empty
      <p class="py-6 text-center text-sm text-ink/50">Tidak ada yang terlambat.</p>
    @endforelse
    </div>
  </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
  // Format Rupiah singkat untuk sumbu Y
  const shortRp = (val) => {
    const abs = Math.abs(val);
    const sign = val < 0 ? '-' : '';
    if (abs >= 1e9) return sign + (abs / 1e9).toFixed(1).replace(/\.0$/, '') + 'M';
    if (abs >= 1e6) return sign + (abs / 1e6).toFixed(1).replace(/\.0$/, '') + 'jt';
    if (abs >= 1e3) return sign + Math.round(abs / 1e3) + 'rb';
    return sign + abs;
  };
  const fullRp = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);

  // Grafik Batang Keuangan
  const financeEl = document.getElementById('financeChart');
  if (financeEl && window.Chart) {
    new Chart(financeEl, {
      type: 'bar',
      data: {
        labels: ['Pemasukan', 'Pengeluaran', '{{ $r['profit'] >= 0 ? 'Laba' : 'Rugi' }}', 'Sisa Tagihan'],
        datasets: [{
          data: [{{ (int) $r['revenue'] }}, {{ (int) $r['expenses'] }}, {{ (int) $r['profit'] }}, {{ (int) $r['receivables'] }}],
          backgroundColor: ['#10b981', '#f59e0b', '{{ $r['profit'] >= 0 ? '#1b4332' : '#ef4444' }}', '#94a3b8'],
          borderRadius: 10,
          maxBarThickness: 56,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: { label: (ctx) => fullRp(ctx.raw) }
          }
        },
        scales: {
          x: { grid: { display: false }, ticks: { font: { size: 11 } } },
          y: {
            beginAtZero: true,
            grid: { color: 'rgba(0,0,0,0.05)' },
            ticks: { font: { size: 11 }, callback: (v) => shortRp(v) }
          }
        }
      }
    });
  }

  // Grafik Doughnut Status Unit
  const unitEl = document.getElementById('unitChart');
  if (unitEl && window.Chart) {
    new Chart(unitEl, {
      type: 'doughnut',
      data: {
        labels: ['Tersedia', 'Dipesan', 'Terjual'],
        datasets: [{
          data: [{{ $available }}, {{ $reserved }}, {{ $sold }}],
          backgroundColor: ['#10b981', '#fbbf24', '#1b4332'],
          borderWidth: 2,
          borderColor: '#ffffff',
          hoverOffset: 4,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: { label: (ctx) => ctx.label + ': ' + ctx.raw + ' unit' }
          }
        }
      }
    });
  }

  // Tab switcher khusus HP
  const tabBtns = document.querySelectorAll('.tab-btn');
  const panels = document.querySelectorAll('[data-panel]');
  tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.tab;
      tabBtns.forEach(b => {
        const active = b.dataset.tab === target;
        b.classList.toggle('bg-spruce', active);
        b.classList.toggle('text-white', active);
        b.classList.toggle('font-semibold', active);
        b.classList.toggle('text-ink/60', !active);
      });
      panels.forEach(p => {
        if (p.dataset.panel === target) {
          p.classList.remove('hidden');
        } else {
          p.classList.add('hidden');
        }
      });
    });
  });

  // Loading state submit form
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