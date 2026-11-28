@extends('layouts.admin')
@section('content')
<div>
  <h1 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Pengaturan</h1>
  <p class="mt-1 text-sm text-ink/60">Aturan pemesanan dan pembayaran.</p>
</div>
<form method="post" action="{{ route('admin.settings.save') }}" class="mt-5 max-w-2xl space-y-4 rounded-2xl border border-spruce/10 bg-white p-5 text-sm shadow-sm sm:p-6">@csrf
  @foreach($fields as $key => [$label, $type])
  <label class="block font-medium">{{ $label }}<input name="{{ $key }}" type="{{ $type === 'number' ? 'number' : 'text' }}" value="{{ $values[$key] }}" class="mt-1.5 w-full rounded-xl border border-spruce/20 bg-white px-3.5 py-2.5 text-sm font-normal shadow-sm focus:border-spruce focus:outline-none focus:ring-2 focus:ring-spruce/20"></label>
  @endforeach
  <button class="rounded-xl bg-spruce px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110">Simpan pengaturan</button>
</form>
<div class="mt-4 flex max-w-2xl items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
  <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
  <p>Akses admin hanya untuk akun Google <b>{{ config('lanskap.admin_email') }}</b> (diatur lewat <code class="rounded bg-white/70 px-1">ADMIN_EMAIL</code> di .env).</p>
</div>
@endsection
