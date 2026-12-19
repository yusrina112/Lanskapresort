@extends('layouts.admin')
@section('content')
<div>
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Pengaturan</h1>
  <p class="mt-1 text-sm text-ink/60">Aturan pemesanan dan pembayaran.</p>
</div>
<form method="post" action="{{ route('admin.settings.save') }}" class="mt-5 max-w-2xl space-y-4 rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm sm:p-6">@csrf
  @foreach($fields as $key => [$label, $type])
  <label class="block font-medium">{{ $label }}<input name="{{ $key }}" type="{{ $type === 'number' ? 'number' : 'text' }}" value="{{ $values[$key] }}" class="mt-1.5 w-full rounded-xl border border-spruce/15 bg-mist/25 px-3.5 py-2.5 text-sm font-normal text-ink transition-all duration-200 hover:border-spruce/30 focus:border-spruce focus:bg-white focus:outline-none focus:ring-4 focus:ring-spruce/10"></label>
  @endforeach
  <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-spruce/20 transition-all duration-200 hover:bg-spruce/90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60">Simpan pengaturan</button>
</form>
<div class="mt-4 flex max-w-2xl items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
  <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
  <p>Akses admin hanya untuk akun Google <b>{{ config('lanskap.admin_email') }}</b> (diatur lewat <code class="rounded bg-white/70 px-1">ADMIN_EMAIL</code> di .env).</p>
</div>

<script>
(function () {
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