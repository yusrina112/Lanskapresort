@extends('layouts.admin')
@section('content')
@php
  $in = 'w-full rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-sm text-ink transition-all duration-200 placeholder:text-ink/35 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $inDisabled = 'w-full cursor-not-allowed rounded-xl border border-spruce/10 bg-mist/60 px-3.5 py-2 text-sm text-ink/60 opacity-85';
  $btn = 'inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-medium tracking-wide text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 hover:shadow-md active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60';
  $btnDanger = 'inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200/90 bg-rose-50/70 px-3.5 py-2 text-xs font-semibold tracking-wide text-rose-700 transition-all duration-200 hover:border-rose-300 hover:bg-rose-600 hover:text-white active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60';
  $ddTrigger = 'flex w-full items-center justify-between gap-2 rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-left text-sm transition-all duration-200 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $ddMenu = 'absolute left-0 z-30 mt-1.5 hidden max-h-60 w-full overflow-y-auto rounded-2xl border border-spruce/15 bg-white p-1.5 shadow-[0_12px_30px_rgb(0,0,0,0.08)]';
  $lbl = 'mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.08em] text-ink/55';

  $stateLabel = [
    'available' => 'Tersedia',
    'reserved' => 'Dipesan',
    'sold' => 'Terjual',
    'hidden' => 'Tersembunyi',
  ];
  $stateCls = [
    'available' => 'border-emerald-200/80 bg-emerald-50/80 text-emerald-800',
    'reserved' => 'border-amber-200/80 bg-amber-50/80 text-amber-800',
    'sold' => 'border-spruce/20 bg-spruce/10 text-spruce',
    'hidden' => 'border-slate-200 bg-slate-100/80 text-slate-600',
  ];
  $dotCls = [
    'available' => 'bg-emerald-500',
    'reserved' => 'bg-amber-500',
    'sold' => 'bg-spruce',
    'hidden' => 'bg-slate-400',
  ];
@endphp

{{-- Header Halaman --}}
<div id="page-header" class="flex flex-wrap items-end justify-between gap-4 border-b border-spruce/10 pb-6">
  <div>
    <span class="text-[11px] font-bold uppercase tracking-[0.22em] text-spruce/65">Estate & Master Layout</span>
    <h1 class="mt-1 font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Unit & siteplan</h1>
    <p class="mt-1.5 text-sm text-ink/60">Kelola gambar siteplan, import massal, dan data unit.</p>
  </div>
  <div id="canvas-badge" class="rounded-2xl border border-spruce/10 bg-white px-4 py-2.5 text-right shadow-[0_4px_20px_rgb(0,0,0,0.025)]">
    <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-ink/45">Kanvas Aktif</span>
    <span class="font-mono text-xs font-semibold tabular-nums text-ink">{{ $plan->width }} × {{ $plan->height }} px</span>
  </div>
</div>

{{-- Notifikasi Live AJAX --}}
<div id="live-alert" class="mt-5 hidden rounded-2xl border px-4 py-3 text-sm font-medium shadow-sm"></div>

{{-- Siteplan & Import CSV --}}
<section id="siteplan-import-section" class="mt-7 grid gap-6 xl:grid-cols-2">
  @if($plan->image_path)
    <form id="delete-siteplan-form" data-ajax-form data-confirm="Hapus gambar siteplan saat ini?" method="post" action="{{ route('admin.siteplan.destroy') }}">
      @csrf
      @method('DELETE')
    </form>
  @endif

  <form id="save-siteplan-form" data-ajax-form data-busy-target="#siteplan-edit-btn" method="post" action="{{ route('admin.siteplan.save') }}" enctype="multipart/form-data" class="flex flex-col justify-between rounded-3xl border border-spruce/10 bg-white p-6 shadow-[0_8px_30px_rgb(0,0,0,0.03)] sm:p-7">
    @csrf
    <div>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <h2 class="font-display text-xl font-semibold tracking-tight text-ink">Gambar siteplan</h2>
          <span class="rounded-full border border-spruce/10 bg-mist/60 px-2.5 py-0.5 font-mono text-[11px] tabular-nums text-ink/70">{{ $plan->width }} × {{ $plan->height }} px</span>
        </div>

        @if($plan->image_path)
          <div class="flex items-center gap-2">
            <label id="siteplan-edit-btn" for="siteplan-file-input" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-spruce/20 bg-mist/40 px-3 py-1.5 text-xs font-semibold text-spruce transition hover:border-spruce hover:bg-spruce hover:text-white">
              Edit
            </label>
            <button type="submit" form="delete-siteplan-form" class="{{ $btnDanger }} !px-3 !py-1.5">
              Hapus
            </button>
          </div>
        @endif
      </div>

      @if($plan->image_path)
        <div class="mt-4 overflow-hidden rounded-2xl border border-spruce/10 bg-mist/35 p-2.5">
          <img src="{{ asset('storage/'.$plan->image_path) }}" alt="Siteplan" class="max-h-52 w-full rounded-xl object-contain">
        </div>
        <input id="siteplan-file-input" type="file" name="image" accept="image/*" onchange="if(this.files.length) this.form.requestSubmit()" class="hidden">
        <p class="mt-3 text-xs leading-relaxed text-ink/55">Kanvas saat ini <b>{{ $plan->width }} × {{ $plan->height }} px</b>. Klik <b>Edit</b> untuk mengganti gambar atau <b>Hapus</b> untuk mengosongkan.</p>
      @else
        <div class="mt-4">
          <label class="{{ $lbl }}">File Siteplan</label>
          <input id="siteplan-file-input" type="file" name="image" accept="image/*" required class="block w-full cursor-pointer rounded-2xl border border-dashed border-spruce/25 bg-mist/30 p-3 text-sm text-ink/70 transition hover:border-spruce/45 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-spruce file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-spruce/90">
        </div>
        <p class="mt-3 text-xs leading-relaxed text-ink/55">Kanvas saat ini <b>{{ $plan->width }} × {{ $plan->height }} px</b>. Mengunggah gambar baru mengatur ukuran kanvas otomatis.</p>
      @endif
    </div>

    @if(! $plan->image_path)
      <div class="mt-6 flex justify-end border-t border-spruce/10 pt-4">
        <button type="submit" class="{{ $btn }} w-full sm:w-auto">Simpan siteplan</button>
      </div>
    @endif
  </form>

  <form data-ajax-form method="post" action="{{ route('admin.unit.import') }}" enctype="multipart/form-data" class="flex flex-col justify-between rounded-3xl border border-spruce/10 bg-white p-6 shadow-[0_8px_30px_rgb(0,0,0,0.03)] sm:p-7">
    @csrf
    <div>
      <div class="flex items-center justify-between gap-2">
        <h2 class="font-display text-xl font-semibold tracking-tight text-ink">Import unit (CSV)</h2>
        <span class="rounded-full border border-amber-200/80 bg-amber-50/80 px-3 py-1 text-[11px] font-semibold text-amber-800">Bulk CSV</span>
      </div>
      <p class="mt-2.5 text-xs leading-relaxed text-ink/60">
        Header: <code class="rounded-md bg-mist px-1.5 py-0.5 font-mono text-[11px] text-ink">code,name,type,view</code>. Kolom <code class="rounded-md bg-mist px-1.5 py-0.5 font-mono text-[11px] text-ink">type</code> berisi nama tipe (mis. Kayu Senja). Posisi awal diatur otomatis.
      </p>
      <pre class="mt-3.5 overflow-x-auto rounded-2xl border border-ink/10 bg-ink p-4 font-mono text-xs leading-relaxed text-amber-100/95">code,name,type,view
K1,Kayu Senja K1,Kayu Senja,Mountain View</pre>

      <div class="mt-4">
        <label class="{{ $lbl }}">Berkas CSV</label>
        <input type="file" name="file" accept=".csv,text/csv,text/plain" required class="block w-full cursor-pointer rounded-2xl border border-dashed border-spruce/25 bg-mist/30 p-3 text-sm text-ink/70 transition hover:border-spruce/45 file:mr-4 file:cursor-pointer file:rounded-xl file:border-0 file:bg-spruce file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-spruce/90">
      </div>
    </div>

    <div class="mt-6 flex justify-end border-t border-spruce/10 pt-4">
      <button type="submit" class="{{ $btn }} w-full sm:w-auto">Import</button>
    </div>
  </form>
</section>

{{-- Tambah Unit (Koordinat Otomatis) --}}
<section id="create-unit-section" class="mt-10">
  @php
    $firstType = $types->first();
    $newStatusOptions = ['available' => 'Aktif', 'hidden' => 'Sembunyikan'];
  @endphp
  <div class="mb-4">
    <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Tambah unit</h2>
    <p class="mt-0.5 text-xs text-ink/55">Posisi awal unit ditempatkan otomatis agar tidak saling tindih.</p>
  </div>

  <form data-ajax-form data-reset-on-success="1" method="post" action="{{ route('admin.unit.store') }}" class="rounded-3xl border border-spruce/10 bg-white p-5 shadow-[0_8px_30px_rgb(0,0,0,0.03)] sm:p-6">
    @csrf
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
      <label class="lg:col-span-2">
        <span class="{{ $lbl }}">Kode</span>
        <input name="code" required placeholder="Mis. K1" class="{{ $in }} font-mono">
      </label>
      <label class="lg:col-span-3">
        <span class="{{ $lbl }}">Nama</span>
        <input name="name" required placeholder="Mis. Kayu Senja K1" class="{{ $in }}">
      </label>

      {{-- Custom Dropdown Tipe --}}
      <div data-dd class="relative lg:col-span-3">
        <span class="{{ $lbl }}">Tipe</span>
        <input type="hidden" name="villa_type_id" value="{{ $firstType?->id ?? '' }}">
        <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
          <span data-dd-label class="truncate {{ $firstType ? 'text-ink' : 'text-ink/45' }}">{{ $firstType?->name ?? '-' }}</span>
          <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
        <div data-dd-menu class="{{ $ddMenu }}">
          @foreach($types as $idx => $t)
            <button type="button" data-dd-option data-value="{{ $t->id }}"
              class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $idx === 0 ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $t->name }}</button>
          @endforeach
        </div>
      </div>

      {{-- Custom Dropdown Pemandangan --}}
      <div data-dd class="relative lg:col-span-2">
        <span class="{{ $lbl }}">Pemandangan</span>
        <input type="hidden" name="view" value="">
        <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
          <span data-dd-label class="truncate text-ink/45">-</span>
          <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
        <div data-dd-menu class="{{ $ddMenu }}">
          <button type="button" data-dd-option data-value=""
            class="flex w-full items-center rounded-xl bg-spruce/10 px-3 py-2 text-left text-sm font-semibold text-spruce transition hover:bg-mist/70">-</button>
          @foreach($viewNames as $n)
            <button type="button" data-dd-option data-value="{{ $n }}"
              class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm text-ink transition hover:bg-mist/70">{{ $n }}</button>
          @endforeach
        </div>
      </div>

      {{-- Custom Dropdown Status --}}
      <div data-dd class="relative lg:col-span-2">
        <span class="{{ $lbl }}">Status</span>
        <input type="hidden" name="status" value="available">
        <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
          <span data-dd-label class="truncate text-ink">Aktif</span>
          <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
        <div data-dd-menu class="{{ $ddMenu }}">
          @foreach($newStatusOptions as $k => $l)
            <button type="button" data-dd-option data-value="{{ $k }}"
              class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $k === 'available' ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $l }}</button>
          @endforeach
        </div>
      </div>
    </div>

    <div class="mt-5 flex justify-end border-t border-spruce/10 pt-4">
      <button type="submit" class="{{ $btn }}">Tambah unit</button>
    </div>
  </form>
</section>

{{-- Daftar Unit (2 per halaman + Hapus di Paling Atas + AJAX di Tempat) --}}
<section id="unit-section" class="mt-10">
  <div class="mb-4 flex items-center justify-between border-b border-spruce/10 pb-3">
    <div>
      <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Daftar unit</h2>
      <p class="mt-0.5 text-xs text-ink/55">Perbarui detail unit, status ketersediaan, atau koordinatnya.</p>
    </div>
    <span class="rounded-full border border-spruce/15 bg-white px-3.5 py-1 text-xs font-semibold tabular-nums text-spruce shadow-sm">
      {{ method_exists($villas, 'total') ? $villas->total() : count($villas) }} unit
    </span>
  </div>

  <div class="space-y-4">
    @forelse($villas as $v)
      @php
        $s = $v->shape ?? [];
        $st = $states[$v->id] ?? 'hidden';
        $currentType = $types->firstWhere('id', $v->villa_type_id);
        $currentView = $v->view ?? '';
        $statusOptions = ['available' => 'Aktif', 'hidden' => 'Sembunyikan', 'sold' => 'Terjual'];
        $currentStatus = $v->status->value ?? 'available';
      @endphp

      <form id="delete-unit-{{ $v->id }}" data-ajax-form data-confirm="Hapus unit {{ $v->code }} ({{ $v->name }})?" method="post" action="{{ route('admin.unit.destroy', $v) }}">
        @csrf
        @method('DELETE')
      </form>

      <form data-ajax-form method="post" action="{{ route('admin.unit.update', $v) }}" class="rounded-3xl border border-spruce/10 bg-white p-5 shadow-[0_8px_30px_rgb(0,0,0,0.03)] transition hover:border-spruce/25 sm:p-6">
        @csrf
        @method('PUT')

        {{-- Baris Paling Atas: Kode, Nama, Status + Hapus & Simpan --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-spruce/10 pb-3.5">
          <div class="flex items-center gap-3">
            <span class="grid h-10 min-w-10 place-items-center rounded-2xl bg-spruce px-2.5 font-display text-sm font-semibold text-white shadow-sm">{{ $v->code }}</span>
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-display text-base font-semibold text-ink">{{ $v->name }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $stateCls[$st] ?? $stateCls['hidden'] }}">
                  <span class="h-1.5 w-1.5 rounded-full {{ $dotCls[$st] ?? $dotCls['hidden'] }}"></span>
                  {{ $stateLabel[$st] ?? $stateLabel['hidden'] }}
                </span>
              </div>
              @if($v->view)
                <p class="mt-0.5 text-xs text-ink/50">{{ $v->view }}</p>
              @endif
            </div>
          </div>

          <div class="flex items-center gap-2">
            <button type="submit" form="delete-unit-{{ $v->id }}" class="{{ $btnDanger }}">
              <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
              Hapus
            </button>
            <button type="submit" class="{{ $btn }} !px-4 !py-2 !text-xs">Simpan</button>
          </div>
        </div>

        {{-- Field Data & Koordinat --}}
        <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-9">
          <label class="col-span-1">
            <span class="{{ $lbl }}">Kode</span>
            <input value="{{ $v->code }}" disabled aria-disabled="true" class="{{ $inDisabled }} font-mono">
          </label>

          <label class="col-span-1 md:col-span-2">
            <span class="{{ $lbl }}">Nama</span>
            <input name="name" value="{{ $v->name }}" required class="{{ $in }}">
          </label>

          {{-- Custom Dropdown Tipe --}}
          <div data-dd class="relative col-span-2">
            <span class="{{ $lbl }}">Tipe</span>
            <input type="hidden" name="villa_type_id" value="{{ $currentType?->id ?? '' }}">
            <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
              <span data-dd-label class="truncate {{ $currentType ? 'text-ink' : 'text-ink/45' }}">{{ $currentType?->name ?? '-' }}</span>
              <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div data-dd-menu class="{{ $ddMenu }}">
              @foreach($types as $t)
                @php $activeType = $t->id === $v->villa_type_id; @endphp
                <button type="button" data-dd-option data-value="{{ $t->id }}"
                  class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $activeType ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $t->name }}</button>
              @endforeach
            </div>
          </div>

          {{-- Custom Dropdown Pemandangan --}}
          <div data-dd class="relative col-span-1 md:col-span-2">
            <span class="{{ $lbl }}">Pemandangan</span>
            <input type="hidden" name="view" value="{{ $currentView }}">
            <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
              <span data-dd-label class="truncate {{ $currentView ? 'text-ink' : 'text-ink/45' }}">{{ $currentView ?: '-' }}</span>
              <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div data-dd-menu class="{{ $ddMenu }}">
              <button type="button" data-dd-option data-value=""
                class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $currentView === '' ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink/60' }}">-</button>
              @foreach($viewNames as $n)
                <button type="button" data-dd-option data-value="{{ $n }}"
                  class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $currentView === $n ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $n }}</button>
              @endforeach
            </div>
          </div>

          {{-- Custom Dropdown Status --}}
          <div data-dd class="relative col-span-1 md:col-span-2">
            <span class="{{ $lbl }}">Status</span>
            <input type="hidden" name="status" value="{{ $currentStatus }}">
            <button type="button" data-dd-trigger class="{{ $ddTrigger }}">
              <span data-dd-label class="truncate text-ink">{{ $statusOptions[$currentStatus] ?? 'Aktif' }}</span>
              <svg class="h-4 w-4 shrink-0 text-ink/45" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div data-dd-menu class="{{ $ddMenu }}">
              @foreach($statusOptions as $k => $l)
                <button type="button" data-dd-option data-value="{{ $k }}"
                  class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition hover:bg-mist/70 {{ $currentStatus === $k ? 'bg-spruce/10 font-semibold text-spruce' : 'text-ink' }}">{{ $l }}</button>
              @endforeach
            </div>
          </div>

          @foreach(['x', 'y', 'w', 'h'] as $c)
            <label>
              <span class="{{ $lbl }}">{{ $c }}</span>
              <input type="number" name="{{ $c }}" value="{{ $s[$c] ?? 0 }}" min="0" class="{{ $in }} font-mono tabular-nums">
            </label>
          @endforeach
        </div>
      </form>
    @empty
      <div class="rounded-3xl border border-dashed border-spruce/20 bg-white p-8 text-center text-sm text-ink/60">Belum ada unit.</div>
    @endforelse
  </div>

  {{-- Pagination Ringkas (Klik 2x pada indikator halaman untuk lompat ke halaman tertentu) --}}
  @if(method_exists($villas, 'hasPages') && $villas->hasPages())
    <div data-pager class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-spruce/10 bg-white px-4 py-3 shadow-[0_4px_20px_rgb(0,0,0,0.025)]">
      <p class="text-xs text-ink/60">
        Menampilkan <span class="font-semibold tabular-nums text-ink">{{ $villas->firstItem() }}–{{ $villas->lastItem() }}</span>
        dari <span class="font-semibold tabular-nums text-ink">{{ $villas->total() }}</span> unit
      </p>

      <div class="flex items-center gap-1.5">
        @if($villas->onFirstPage())
          <span class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-xl border border-spruce/10 bg-mist/40 text-ink/30">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
          </span>
        @else
          <a href="{{ $villas->previousPageUrl() }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-spruce/15 bg-white text-ink transition hover:border-spruce hover:bg-spruce hover:text-white" title="Sebelumnya">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
          </a>
        @endif

        <div
          data-page-jump
          data-current="{{ $villas->currentPage() }}"
          data-last="{{ $villas->lastPage() }}"
          data-template="{{ $villas->url(999999) }}"
          title="Klik 2x untuk lompat ke halaman tertentu"
          class="flex cursor-pointer select-none items-center gap-1 rounded-xl border border-spruce/10 bg-mist/40 px-3 py-1.5 text-xs transition hover:border-spruce/30 hover:bg-mist/70"
        >
          <span class="text-ink/55">Hal.</span>
          <span data-page-display class="font-mono font-bold tabular-nums text-spruce">{{ $villas->currentPage() }}</span>
          <input
            data-page-input
            type="number"
            min="1"
            max="{{ $villas->lastPage() }}"
            value="{{ $villas->currentPage() }}"
            class="hidden w-12 rounded-md border border-spruce/30 bg-white px-1.5 py-0.5 text-center font-mono text-xs font-bold tabular-nums text-spruce focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/15"
          >
          <span class="text-ink/40">/</span>
          <span class="font-mono font-semibold tabular-nums text-ink/70">{{ $villas->lastPage() }}</span>
        </div>

        @if($villas->hasMorePages())
          <a href="{{ $villas->nextPageUrl() }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-spruce/15 bg-white text-ink transition hover:border-spruce hover:bg-spruce hover:text-white" title="Berikutnya">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
          </a>
        @else
          <span class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-xl border border-spruce/10 bg-mist/40 text-ink/30">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
          </span>
        @endif
      </div>
    </div>
  @endif
</section>

<script>
(function () {
  // Custom Dropdown
  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-dd-trigger]');
    if (trigger) {
      e.preventDefault();
      const box = trigger.closest('[data-dd]');
      const menu = box.querySelector('[data-dd-menu]');
      const isOpen = !menu.classList.contains('hidden');

      document.querySelectorAll('[data-dd-menu]').forEach(m => m.classList.add('hidden'));
      if (!isOpen) menu.classList.remove('hidden');
      return;
    }

    const item = e.target.closest('[data-dd-option]');
    if (item) {
      const box = item.closest('[data-dd]');
      const input = box.querySelector('input[type="hidden"]');
      const label = box.querySelector('[data-dd-label]');
      const val = item.dataset.value ?? '';
      const text = item.textContent.trim();

      input.value = val;
      label.textContent = text;
      label.classList.toggle('text-ink/45', val === '');
      label.classList.toggle('text-ink', val !== '');

      box.querySelectorAll('[data-dd-option]').forEach(el => {
        el.classList.remove('bg-spruce/10', 'font-semibold', 'text-spruce');
      });
      item.classList.add('bg-spruce/10', 'font-semibold', 'text-spruce');

      box.querySelector('[data-dd-menu]').classList.add('hidden');
      return;
    }

    if (!e.target.closest('[data-dd]')) {
      document.querySelectorAll('[data-dd-menu]').forEach(m => m.classList.add('hidden'));
    }
  });

  // Alert & Section Swapper
  let alertTimer = null;
  function showAlert(type, message) {
    const el = document.getElementById('live-alert');
    if (!el || !message) return;
    clearTimeout(alertTimer);

    const isOk = type === 'ok';
    el.className = isOk
      ? 'mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm'
      : 'mt-5 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm font-medium text-rose-800 shadow-sm';
    el.textContent = message;
    el.classList.remove('hidden');

    alertTimer = setTimeout(() => {
      el.classList.add('hidden');
    }, 4500);
  }

  function swapSection(doc, id) {
    const current = document.getElementById(id);
    const next = doc.getElementById(id);
    if (current && next) {
      current.innerHTML = next.innerHTML;
    }
  }

  async function refreshFromUrl(url) {
    const targetUrl = url || window.location.href;
    const res = await fetch(targetUrl, {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'text/html',
      },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error('Gagal memuat ulang data.');

    const html = await res.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');

    const finalUrl = res.url || targetUrl;
    if (finalUrl !== window.location.href) {
      window.history.replaceState({}, '', finalUrl);
    }

    swapSection(doc, 'unit-section');
    swapSection(doc, 'canvas-badge');
    swapSection(doc, 'siteplan-import-section');

    return doc;
  }

  function extractFlashFromDoc(doc) {
    const text = (doc.body && doc.body.innerText) || '';
    const okMatch = text.match(/(Siteplan disimpan\.|Gambar siteplan dihapus\.|Unit [^\n]+ ditambahkan[^\n]*|Unit [^\n]+ diperbarui\.|Unit [^\n]+ dihapus\.|\d+ unit diimpor[^\n]*)/);
    if (okMatch) return { type: 'ok', message: okMatch[1].trim() };
    return null;
  }

  function setBusy(form, submitter, busy) {
    const spinner = '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent"></span><span>Memproses...</span>';

    if (form.dataset.busyTarget) {
      const target = document.querySelector(form.dataset.busyTarget);
      if (target) {
        if (!target.dataset.origHtml) target.dataset.origHtml = target.innerHTML;
        target.style.pointerEvents = busy ? 'none' : '';
        target.classList.toggle('opacity-60', busy);
        target.innerHTML = busy ? spinner : target.dataset.origHtml;
      }
      return;
    }

    const buttons = new Set();
    if (submitter && (!submitter.form || submitter.form === form)) {
      buttons.add(submitter);
    }
    if (form.id) {
      document.querySelectorAll('button[form="' + form.id + '"]').forEach(b => buttons.add(b));
    }
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach(b => {
      if (b.form === form) buttons.add(b);
    });

    buttons.forEach(btn => {
      if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
      btn.disabled = busy;
      btn.innerHTML = busy ? spinner : btn.dataset.origHtml;
    });
  }

  // AJAX Form Handler
  document.addEventListener('submit', async function (e) {
    const form = e.target.closest('form[data-ajax-form]');
    if (!form) return;

    const confirmMsg = form.dataset.confirm;
    if (confirmMsg && !window.confirm(confirmMsg)) {
      e.preventDefault();
      return;
    }

    e.preventDefault();
    const submitter = e.submitter || null;
    const scrollY = window.scrollY;
    setBusy(form, submitter, true);

    try {
      const formData = new FormData(form);
      const res = await fetch(form.action, {
        method: (form.getAttribute('method') || 'POST').toUpperCase(),
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'text/html, application/json',
        },
        credentials: 'same-origin',
      });

      if (res.status === 422) {
        const data = await res.json().catch(() => null);
        const firstErr = data && data.errors
          ? Object.values(data.errors).flat()[0]
          : (data && data.message) || 'Periksa kembali input yang diisi.';
        showAlert('err', firstErr);
        return;
      }

      if (!res.ok) {
        throw new Error('Permintaan gagal diproses (' + res.status + ').');
      }

      const nextDoc = await refreshFromUrl(window.location.href);

      if (form.dataset.resetOnSuccess === '1') {
        form.reset();
        form.querySelectorAll('[data-dd]').forEach(dd => {
          const input = dd.querySelector('input[type="hidden"]');
          const label = dd.querySelector('[data-dd-label]');
          const firstOpt = dd.querySelector('[data-dd-option]');
          if (input && label && firstOpt) {
            input.value = firstOpt.dataset.value ?? '';
            label.textContent = firstOpt.textContent.trim();
            label.classList.toggle('text-ink/45', input.value === '');
            label.classList.toggle('text-ink', input.value !== '');
            dd.querySelectorAll('[data-dd-option]').forEach((el, idx) => {
              el.classList.toggle('bg-spruce/10', idx === 0);
              el.classList.toggle('font-semibold', idx === 0);
              el.classList.toggle('text-spruce', idx === 0);
            });
          }
        });
      }

      const fileInput = form.querySelector('input[type="file"]');
      if (fileInput) fileInput.value = '';

      window.scrollTo(0, scrollY);

      const flash = extractFlashFromDoc(nextDoc);
      showAlert(flash ? flash.type : 'ok', flash ? flash.message : 'Perubahan berhasil disimpan.');
    } catch (err) {
      showAlert('err', err.message || 'Terjadi kesalahan saat menyimpan.');
    } finally {
      setBusy(form, submitter, false);
    }
  });

  // Pagination & Double-Click Lompat Halaman
  async function goToPageUrl(url) {
    const box = document.getElementById('unit-section');
    if (box) {
      box.style.opacity = '.55';
      box.style.transition = 'opacity .15s';
    }

    try {
      await refreshFromUrl(url);
      window.history.pushState({}, '', url);
    } catch (err) {
      window.location.href = url;
    } finally {
      if (box) box.style.opacity = '';
    }
  }

  document.addEventListener('click', function (e) {
    const a = e.target.closest('[data-pager] a');
    if (!a) return;
    e.preventDefault();
    goToPageUrl(a.href);
  });

  document.addEventListener('dblclick', function (e) {
    const box = e.target.closest('[data-page-jump]');
    if (!box) return;

    const display = box.querySelector('[data-page-display]');
    const input = box.querySelector('[data-page-input]');
    if (!display || !input) return;

    display.classList.add('hidden');
    input.classList.remove('hidden');
    input.value = box.dataset.current || '1';
    input.focus();
    input.select();
  });

  function commitPageJump(input) {
    const box = input.closest('[data-page-jump]');
    if (!box) return;

    const display = box.querySelector('[data-page-display]');
    const current = parseInt(box.dataset.current || '1', 10);
    const last = parseInt(box.dataset.last || '1', 10);
    let target = parseInt(input.value, 10);

    input.classList.add('hidden');
    if (display) display.classList.remove('hidden');

    if (isNaN(target)) return;
    target = Math.max(1, Math.min(last, target));
    if (target === current) return;

    const template = box.dataset.template || '';
    const targetUrl = template.replace('999999', String(target));
    if (targetUrl) goToPageUrl(targetUrl);
  }

  document.addEventListener('keydown', function (e) {
    const input = e.target.closest('[data-page-input]');
    if (!input) return;

    if (e.key === 'Enter') {
      e.preventDefault();
      commitPageJump(input);
    } else if (e.key === 'Escape') {
      const box = input.closest('[data-page-jump]');
      const display = box && box.querySelector('[data-page-display]');
      input.classList.add('hidden');
      if (display) display.classList.remove('hidden');
      input.value = (box && box.dataset.current) || '1';
    }
  });

  document.addEventListener('focusout', function (e) {
    const input = e.target.closest('[data-page-input]');
    if (input && !input.classList.contains('hidden')) {
      commitPageJump(input);
    }
  });

  window.addEventListener('popstate', async function () {
    try {
      await refreshFromUrl(window.location.href);
    } catch (e) {
      window.location.reload();
    }
  });
})();
</script>
@endsection