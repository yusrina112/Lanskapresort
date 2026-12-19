@extends('layouts.admin')
@section('content')
@php
  $in = 'w-full rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2 text-sm text-ink transition-all duration-200 placeholder:text-ink/35 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10';
  $btn = 'inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-medium tracking-wide text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 hover:shadow-md active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60';
  $btnDanger = 'inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200/90 bg-rose-50/70 px-3.5 py-2 text-xs font-semibold tracking-wide text-rose-700 transition-all duration-200 hover:border-rose-300 hover:bg-rose-600 hover:text-white active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60';
  $lbl = 'mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.08em] text-ink/55';
@endphp

<div id="page-header" class="flex flex-wrap items-end justify-between gap-4 border-b border-spruce/10 pb-6">
  <div>
    <span class="text-[11px] font-bold uppercase tracking-[0.22em] text-spruce/65">Catalog & Pricing</span>
    <h1 class="mt-1 font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Tipe & harga</h1>
    <p class="mt-1.5 text-sm text-ink/60">Tambah, ubah, atau hapus tipe vila. Perubahan berlaku untuk pemesanan baru.</p>
  </div>
  <span id="types-total-badge" class="rounded-full border border-spruce/15 bg-white px-3.5 py-1 text-xs font-semibold tabular-nums text-spruce shadow-sm">
    {{ method_exists($types, 'total') ? $types->total() : count($types) }} tipe
  </span>
</div>

<div id="live-alert" class="mt-5 hidden rounded-2xl border px-4 py-3 text-sm font-medium shadow-sm"></div>

{{-- Form Tambah Tipe Baru --}}
<section id="create-type-section" class="mt-7">
  <div class="mb-3">
    <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Tambah tipe vila</h2>
    <p class="mt-0.5 text-xs text-ink/55">Buat kategori tipe baru beserta harga dasar dan spesifikasinya.</p>
  </div>

  <form data-ajax-form data-reset-on-success="1" method="post" action="{{ route('admin.type.store') }}" enctype="multipart/form-data" class="rounded-3xl border border-spruce/10 bg-white p-5 text-sm shadow-[0_8px_30px_rgb(0,0,0,0.03)] sm:p-6">
    @csrf
    <div class="grid gap-4 md:grid-cols-2">
      <label>
        <span class="{{ $lbl }}">Nama tipe</span>
        <input name="name" required placeholder="Mis. Kayu Senja" class="{{ $in }}">
      </label>
      <label>
        <span class="{{ $lbl }}">Sub-judul</span>
        <input name="subtitle" placeholder="Mis. Villa Kayu Minimalis" class="{{ $in }}">
      </label>
      <label>
        <span class="{{ $lbl }}">Harga dasar (Rp)</span>
        <input type="number" name="base_price" min="1" required placeholder="Mis. 350000000" class="{{ $in }} font-mono tabular-nums">
      </label>
      <div>
        <span class="{{ $lbl }}">Visualisasi tipe vila</span>
        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-spruce/25 bg-mist/30 px-3 py-2 transition hover:border-spruce/45 hover:bg-mist/50">
          <span class="shrink-0 rounded-lg bg-spruce px-3 py-1.5 text-xs font-semibold text-white">Pilih File</span>
          <span data-file-name data-default="Belum ada file dipilih" class="truncate text-xs text-ink/60">Belum ada file dipilih</span>
          <input type="file" name="cover" accept="image/*" class="sr-only">
        </label>
      </div>
      <label class="md:col-span-2">
        <span class="{{ $lbl }}">Deskripsi</span>
        <textarea name="description" rows="2" placeholder="Deskripsi singkat tipe vila..." class="{{ $in }}"></textarea>
      </label>
      <label class="md:col-span-2">
        <span class="{{ $lbl }}">Spesifikasi <span class="font-normal normal-case tracking-normal text-ink/45">(satu baris per item, format <code class="rounded bg-mist px-1 py-0.5 font-mono text-[11px]">Label: nilai</code>)</span></span>
        <textarea name="specs" rows="3" placeholder="Luas Bangunan: 36 m²
Kamar Tidur: 1" class="{{ $in }} font-mono text-xs"></textarea>
      </label>
    </div>

    <div class="mt-5 flex justify-end border-t border-spruce/10 pt-4">
      <button type="submit" class="{{ $btn }}">Tambah tipe</button>
    </div>
  </form>
</section>

{{-- Daftar Tipe --}}
<section id="types-section" class="mt-10">
  <div class="mb-4 flex items-center justify-between border-b border-spruce/10 pb-3">
    <div>
      <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Daftar tipe</h2>
      <p class="mt-0.5 text-xs text-ink/55">Tipe yang masih dipakai oleh unit villa tidak dapat dihapus.</p>
    </div>
    <span class="rounded-full border border-spruce/15 bg-white px-3.5 py-1 text-xs font-semibold tabular-nums text-spruce shadow-sm">
      {{ method_exists($types, 'total') ? $types->total() : count($types) }} tipe
    </span>
  </div>

  <div class="space-y-4">
    @forelse($types as $t)
      <form id="delete-type-{{ $t->id }}" data-ajax-form data-confirm="Hapus tipe {{ $t->name }}?" method="post" action="{{ route('admin.type.destroy', $t) }}">
        @csrf
        @method('DELETE')
      </form>

      <form data-ajax-form method="post" action="{{ route('admin.type.update', $t) }}" enctype="multipart/form-data" class="rounded-3xl border border-spruce/10 bg-white p-5 text-sm shadow-[0_8px_30px_rgb(0,0,0,0.03)] transition hover:border-spruce/25 sm:p-6">
        @csrf
        @method('PUT')

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-spruce/10 pb-3.5">
          <div class="flex flex-wrap items-center gap-2.5">
            <h2 class="font-display text-xl font-semibold tracking-tight text-ink">{{ $t->name }}</h2>
            <span class="rounded-full border border-amber-200/80 bg-amber-50/80 px-3 py-1 text-xs font-semibold tabular-nums text-amber-800">{{ \App\Support\Money::rupiah($t->base_price) }}</span>
            <span class="rounded-full border border-spruce/10 bg-mist/60 px-2.5 py-0.5 text-[11px] font-medium text-ink/65">{{ $t->villas_count ?? 0 }} unit</span>
          </div>

          <button type="submit" form="delete-type-{{ $t->id }}" class="{{ $btnDanger }}">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            Hapus
          </button>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          <label>
            <span class="{{ $lbl }}">Nama tipe</span>
            <input name="name" value="{{ $t->name }}" required class="{{ $in }}">
          </label>
          <label>
            <span class="{{ $lbl }}">Sub-judul</span>
            <input name="subtitle" value="{{ $t->subtitle }}" class="{{ $in }}">
          </label>
          <label>
            <span class="{{ $lbl }}">Harga dasar (Rp)</span>
            <input type="number" name="base_price" value="{{ $t->base_price }}" min="1" required class="{{ $in }} font-mono tabular-nums">
          </label>
          <div>
            <span class="{{ $lbl }}">Visualisasi tipe vila</span>
            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-spruce/25 bg-mist/30 px-3 py-2 transition hover:border-spruce/45 hover:bg-mist/50">
              <span class="shrink-0 rounded-lg bg-spruce px-3 py-1.5 text-xs font-semibold text-white">Pilih File</span>
              <span data-file-name class="truncate text-xs text-ink/60">{{ $t->cover_path ? basename($t->cover_path) : 'Belum ada file dipilih' }}</span>
              <input type="file" name="cover" accept="image/*" class="sr-only">
            </label>
            @if($t->cover_path)
              <span class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-emerald-700">✔ Sudah ada gambar</span>
            @endif
          </div>
          <label class="md:col-span-2">
            <span class="{{ $lbl }}">Deskripsi</span>
            <textarea name="description" rows="2" class="{{ $in }}">{{ $t->description }}</textarea>
          </label>
          <label class="md:col-span-2">
            <span class="{{ $lbl }}">Spesifikasi <span class="font-normal normal-case tracking-normal text-ink/45">(satu baris per item, format <code class="rounded bg-mist px-1 py-0.5 font-mono text-[11px]">Label: nilai</code>)</span></span>
            <textarea name="specs" rows="3" class="{{ $in }} font-mono text-xs">{{ collect($t->specs ?? [])->map(fn ($p) => $p[0].': '.$p[1])->implode("\n") }}</textarea>
          </label>
        </div>

        <div class="mt-5 flex justify-end border-t border-spruce/10 pt-4">
          <button type="submit" class="{{ $btn }}">Simpan {{ $t->name }}</button>
        </div>
      </form>
    @empty
      <div class="rounded-3xl border border-dashed border-spruce/20 bg-white p-8 text-center text-sm text-ink/60">Belum ada tipe vila.</div>
    @endforelse
  </div>

  @if(method_exists($types, 'hasPages') && $types->hasPages())
    <div data-pager class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-spruce/10 bg-white px-4 py-3 shadow-[0_4px_20px_rgb(0,0,0,0.025)]">
      <p class="text-xs text-ink/60">
        Menampilkan <span class="font-semibold tabular-nums text-ink">{{ $types->firstItem() }}–{{ $types->lastItem() }}</span>
        dari <span class="font-semibold tabular-nums text-ink">{{ $types->total() }}</span> tipe
      </p>

      <div class="flex items-center gap-1.5">
        @if($types->onFirstPage())
          <span class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-xl border border-spruce/10 bg-mist/40 text-ink/30">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
          </span>
        @else
          <a href="{{ $types->previousPageUrl() }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-spruce/15 bg-white text-ink transition hover:border-spruce hover:bg-spruce hover:text-white" title="Sebelumnya">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
          </a>
        @endif

        <div
          data-page-jump
          data-current="{{ $types->currentPage() }}"
          data-last="{{ $types->lastPage() }}"
          data-template="{{ $types->url(999999) }}"
          title="Klik 2x untuk lompat ke halaman tertentu"
          class="flex cursor-pointer select-none items-center gap-1 rounded-xl border border-spruce/10 bg-mist/40 px-3 py-1.5 text-xs transition hover:border-spruce/30 hover:bg-mist/70"
        >
          <span class="text-ink/55">Hal.</span>
          <span data-page-display class="font-mono font-bold tabular-nums text-spruce">{{ $types->currentPage() }}</span>
          <input
            data-page-input
            type="number"
            min="1"
            max="{{ $types->lastPage() }}"
            value="{{ $types->currentPage() }}"
            class="hidden w-12 rounded-md border border-spruce/30 bg-white px-1.5 py-0.5 text-center font-mono text-xs font-bold tabular-nums text-spruce focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/15"
          >
          <span class="text-ink/40">/</span>
          <span class="font-mono font-semibold tabular-nums text-ink/70">{{ $types->lastPage() }}</span>
        </div>

        @if($types->hasMorePages())
          <a href="{{ $types->nextPageUrl() }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-spruce/15 bg-white text-ink transition hover:border-spruce hover:bg-spruce hover:text-white" title="Berikutnya">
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
  document.addEventListener('change', function (e) {
    const input = e.target.closest('input[type="file"]');
    if (!input) return;
    const label = input.closest('label');
    const nameEl = label && label.querySelector('[data-file-name]');
    if (!nameEl) return;

    if (input.files && input.files.length) {
      nameEl.textContent = input.files[0].name;
      nameEl.classList.remove('text-ink/60');
      nameEl.classList.add('font-medium', 'text-ink');
    }
  });

  let alertTimer = null;
  function showAlert(type, message) {
    const el = document.getElementById('live-alert');
    if (!el || !message) return;
    clearTimeout(alertTimer);
    el.className = type === 'ok'
      ? 'mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm'
      : 'mt-5 rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-sm font-medium text-rose-800 shadow-sm';
    el.textContent = message;
    el.classList.remove('hidden');
    alertTimer = setTimeout(() => el.classList.add('hidden'), 4500);
  }

  async function refreshSection(url) {
    const res = await fetch(url || window.location.href, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error('Gagal memuat ulang data.');
    const html = await res.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');

    if (res.url && res.url !== window.location.href) {
      window.history.replaceState({}, '', res.url);
    }

    const cur = document.getElementById('types-section');
    const nxt = doc.getElementById('types-section');
    if (cur && nxt) cur.innerHTML = nxt.innerHTML;

    const badgeCur = document.getElementById('types-total-badge');
    const badgeNxt = doc.getElementById('types-total-badge');
    if (badgeCur && badgeNxt) badgeCur.innerHTML = badgeNxt.innerHTML;

    return doc;
  }

  function setBusy(form, submitter, busy) {
    const spinner = '<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent"></span><span>Memproses...</span>';
    const buttons = new Set();
    if (submitter && (!submitter.form || submitter.form === form)) buttons.add(submitter);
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
      const res = await fetch(form.action, {
        method: (form.getAttribute('method') || 'POST').toUpperCase(),
        body: new FormData(form),
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html, application/json' },
        credentials: 'same-origin',
      });

      if (res.status === 422) {
        const data = await res.json().catch(() => null);
        const firstErr = data && data.errors ? Object.values(data.errors).flat()[0] : (data && data.message) || 'Periksa kembali input.';
        showAlert('err', firstErr);
        return;
      }

      if (!res.ok) throw new Error('Gagal memproses (' + res.status + ').');

      const doc = await refreshSection(window.location.href);

      if (form.dataset.resetOnSuccess === '1') {
        form.reset();
        const fileNameEl = form.querySelector('[data-file-name]');
        if (fileNameEl) {
          fileNameEl.textContent = fileNameEl.dataset.default || 'Belum ada file dipilih';
          fileNameEl.classList.remove('font-medium', 'text-ink');
          fileNameEl.classList.add('text-ink/60');
        }
      }

      const match = ((doc.body && doc.body.innerText) || '').match(/Tipe [^\n]+ (ditambahkan|disimpan|dihapus)\./);
      window.scrollTo(0, scrollY);
      showAlert('ok', match ? match[0].trim() : 'Perubahan tipe berhasil diproses.');
    } catch (err) {
      showAlert('err', err.message || 'Terjadi kesalahan.');
    } finally {
      setBusy(form, submitter, false);
    }
  });

  async function goToPage(url) {
    const box = document.getElementById('types-section');
    if (box) {
      box.style.opacity = '.55';
      box.style.transition = 'opacity .15s';
    }
    try {
      await refreshSection(url);
      window.history.pushState({}, '', url);
    } catch (e) {
      window.location.href = url;
    } finally {
      if (box) box.style.opacity = '';
    }
  }

  document.addEventListener('click', function (e) {
    const a = e.target.closest('[data-pager] a');
    if (!a) return;
    e.preventDefault();
    goToPage(a.href);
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

  function commitJump(input) {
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

    const url = (box.dataset.template || '').replace('999999', String(target));
    if (url) goToPage(url);
  }

  document.addEventListener('keydown', function (e) {
    const input = e.target.closest('[data-page-input]');
    if (!input) return;
    if (e.key === 'Enter') {
      e.preventDefault();
      commitJump(input);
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
    if (input && !input.classList.contains('hidden')) commitJump(input);
  });

  window.addEventListener('popstate', async function () {
    try {
      await refreshSection(window.location.href);
    } catch (e) {
      window.location.reload();
    }
  });
})();
</script>
@endsection