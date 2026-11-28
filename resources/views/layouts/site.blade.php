@extends('layouts.base')
@section('body')
<header class="bg-spruce text-white">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4">
    <a href="{{ route('home') }}" class="font-display text-xl font-bold">Lanskap Resort</a>
    <nav class="flex items-center gap-5 text-sm">
      <a href="{{ route('home') }}#vila" class="hidden hover:underline sm:inline">Pilihan vila</a>
      <a href="{{ route('home') }}#pembayaran" class="hidden hover:underline sm:inline">Pembayaran</a>
      <a href="{{ route('home') }}#bagi-hasil" class="hidden hover:underline md:inline">Bagi hasil</a>
      <a href="{{ route('home') }}#kontak" class="hidden hover:underline md:inline">Kontak</a>
      @auth
        @if(auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}" class="rounded border border-white/40 px-3 py-1.5 hover:bg-white/10">Admin</a>@endif
        <a href="{{ route('bookings.mine') }}" class="hover:underline">Pesanan saya</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded bg-white/10 px-3 py-1.5 hover:bg-white/20">Keluar</button></form>
      @else
        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded bg-lantern px-3 py-1.5 font-semibold text-ink">
          <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M45.1 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h11.8c-.5 2.7-2 5-4.3 6.5v5.4h6.9c4-3.7 6.7-9.2 6.7-15.9z"/><path fill="#34A853" d="M24 46c5.9 0 10.9-2 14.5-5.3l-6.9-5.4c-2 1.3-4.5 2.1-7.6 2.1-5.8 0-10.8-3.9-12.5-9.2H4.4v5.6C8 41.1 15.4 46 24 46z"/><path fill="#FBBC05" d="M11.5 28.2c-.5-1.3-.7-2.7-.7-4.2s.3-2.9.7-4.2v-5.6H4.4C2.9 17.1 2 20.4 2 24s.9 6.9 2.4 9.8l7.1-5.6z"/><path fill="#EA4335" d="M24 10.6c3.3 0 6.2 1.1 8.5 3.3l6.4-6.4C34.9 3.9 29.9 2 24 2 15.4 2 8 6.9 4.4 14.2l7.1 5.6c1.7-5.3 6.7-9.2 12.5-9.2z"/></svg>
          Masuk dengan Google</a>
      @endauth
    </nav>
  </div>
</header>
@if(session('ok'))<div class="bg-spruce-100 px-5 py-3 text-center text-sm text-spruce">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="bg-red-100 px-5 py-3 text-center text-sm text-red-800">{{ session('err') }}</div>@endif
@if($errors->any())<div class="bg-red-100 px-5 py-3 text-center text-sm text-red-800">{{ $errors->first() }}</div>@endif
@yield('content')
<footer class="mt-16 bg-spruce-700 px-5 py-8 text-center text-sm text-white/70">
  <p class="font-display text-lg font-bold text-white">Lanskap Resort</p>
  <p>Own The Villa, Own The Future</p>
  <p class="mt-3">© {{ date('Y') }} Lanskap Resort. Seluruh pembayaran mengikuti jadwal dan ketentuan dalam dokumen transaksi resmi.</p>
</footer>
@endsection
