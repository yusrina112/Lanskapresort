@extends('layouts.base')
@section('body')
<header class="bg-spruce text-white">
  <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4">
    <a href="{{ route('home') }}" class="font-display text-xl font-bold">Lanskap Resort</a>

    {{-- Navigasi Desktop (di layar HP link menu utama disembunyikan karena pindah ke bawah) --}}
    <nav class="flex items-center gap-5 text-sm">
      <a href="{{ route('home') }}#vila" class="hidden hover:underline md:inline">Pilihan vila</a>
      <a href="{{ route('home') }}#pembayaran" class="hidden hover:underline md:inline">Pembayaran</a>
      <a href="{{ route('home') }}#bagi-hasil" class="hidden hover:underline md:inline">Bagi hasil</a>
      <a href="{{ route('home') }}#kontak" class="hidden hover:underline md:inline">Kontak</a>

      @auth
        @if(auth()->user()->isAdmin())
          <a href="{{ route('admin.dashboard') }}" class="rounded border border-white/40 px-3 py-1.5 hover:bg-white/10">Admin</a>
        @endif
        <a href="{{ route('bookings.mine') }}" class="hidden hover:underline md:inline">Pesanan saya</a>
        <form method="post" action="{{ route('logout') }}">
          @csrf
          <button class="rounded bg-white/10 px-3 py-1.5 hover:bg-white/20">Keluar</button>
        </form>
      @else
        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded bg-lantern px-3 py-1.5 font-semibold text-ink">
          <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M45.1 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h11.8c-.5 2.7-2 5-4.3 6.5v5.4h6.9c4-3.7 6.7-9.2 6.7-15.9z"/><path fill="#34A853" d="M24 46c5.9 0 10.9-2 14.5-5.3l-6.9-5.4c-2 1.3-4.5 2.1-7.6 2.1-5.8 0-10.8-3.9-12.5-9.2H4.4v5.6C8 41.1 15.4 46 24 46z"/><path fill="#FBBC05" d="M11.5 28.2c-.5-1.3-.7-2.7-.7-4.2s.3-2.9.7-4.2v-5.6H4.4C2.9 17.1 2 20.4 2 24s.9 6.9 2.4 9.8l7.1-5.6z"/><path fill="#EA4335" d="M24 10.6c3.3 0 6.2 1.1 8.5 3.3l6.4-6.4C34.9 3.9 29.9 2 24 2 15.4 2 8 6.9 4.4 14.2l7.1 5.6c1.7-5.3 6.7-9.2 12.5-9.2z"/></svg>
          <span class="hidden sm:inline">Masuk dengan Google</span>
          <span class="sm:hidden">Masuk</span>
        </a>
      @endauth
    </nav>
  </div>
</header>

@if(session('ok'))<div class="bg-spruce-100 px-5 py-3 text-center text-sm text-spruce">{{ session('ok') }}</div>@endif
@if(session('err'))<div class="bg-red-100 px-5 py-3 text-center text-sm text-red-800">{{ session('err') }}</div>@endif
@if($errors->any())<div class="bg-red-100 px-5 py-3 text-center text-sm text-red-800">{{ $errors->first() }}</div>@endif

@yield('content')

{{-- Ditambahkan pb-24 md:pb-8 supaya footer tidak ketutupan bottom navbar di layar HP --}}
<footer class="mt-16 bg-spruce-700 px-5 pt-8 pb-24 text-center text-sm text-white/70 md:pb-8">
  <p class="font-display text-lg font-bold text-white">Lanskap Resort</p>
  <p>Own The Villa, Own The Future</p>
  <p class="mt-3">© {{ date('Y') }} Lanskap Resort. Seluruh pembayaran mengikuti jadwal dan ketentuan dalam dokumen transaksi resmi.</p>
</footer>

{{-- Bottom Navigation Bar (Hanya muncul di layar HP / di bawah md) --}}
<nav class="fixed inset-x-0 bottom-0 z-50 border-t border-white/10 bg-white/95 text-spruce shadow-[0_-4px_20px_rgba(0,0,0,0.08)] backdrop-blur-md md:hidden">
  <div class="mx-auto flex max-w-md items-center justify-around px-2 py-2">
    {{-- 1. Pilihan Vila --}}
    <a href="{{ route('home') }}#vila" class="flex flex-col items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition hover:bg-spruce/5">
      <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V19a1 1 0 001 1h4v-5h4v5h4a1 1 0 001-1V9.5"/>
      </svg>
      <span>Vila</span>
    </a>

    {{-- 2. Pembayaran --}}
    <a href="{{ route('home') }}#pembayaran" class="flex flex-col items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition hover:bg-spruce/5">
      <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 015.5 5h13A2.5 2.5 0 0121 7.5v9a2.5 2.5 0 01-2.5 2.5h-13A2.5 2.5 0 013 16.5v-9zM3 10h18M7 15h3"/>
      </svg>
      <span>Bayar</span>
    </a>

    {{-- 3. Tombol Tengah Menonjol (seperti contoh gambar 2) --}}
    <a href="{{ route('home') }}#bagi-hasil" class="flex -mt-6 flex-col items-center">
      <div class="flex h-12 w-12 items-center justify-center rounded-full border-4 border-white bg-spruce text-white shadow-lg">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2M4 12a8 8 0 1116 0 8 8 0 01-16 0z"/>
        </svg>
      </div>
      <span class="mt-0.5 text-[11px] font-semibold text-spruce">Bagi Hasil</span>
    </a>

    {{-- 4. Kontak --}}
    <a href="{{ route('home') }}#kontak" class="flex flex-col items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition hover:bg-spruce/5">
      <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
      </svg>
      <span>Kontak</span>
    </a>

    {{-- 5. Pesanan Saya / Akun --}}
    @auth
      <a href="{{ route('bookings.mine') }}" class="flex flex-col items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition hover:bg-spruce/5">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
        <span>Pesanan</span>
      </a>
    @else
      <a href="{{ route('login') }}" class="flex flex-col items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium transition hover:bg-spruce/5">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
        </svg>
        <span>Akun</span>
      </a>
    @endauth
  </div>
</nav>
@endsection