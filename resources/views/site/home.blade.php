@extends('layouts.site')
@section('content')
@php
  $img = fn ($f) => file_exists(public_path('image/'.$f)) ? asset('image/'.$f) : null;
  $banners = collect(['banner1.png', 'banner2.png'])->filter(fn ($f) => $img($f))->values();
  $fotoTipe = ['kayu' => 'kayusenja.png', 'nara' => 'naracabin.png', 'dome' => 'dome.png'];

  $daftar = $types->map(function ($t) use ($fotoTipe, $img, $available) {
    $key = collect(array_keys($fotoTipe))->first(fn ($k) => str_contains(strtolower($t->name), $k));
    $foto = $key ? $img($fotoTipe[$key]) : null;
    return (object) [
      't' => $t,
      'img' => $foto ?: ($t->cover_path ? asset('storage/'.$t->cover_path) : null),
      'sisa' => $available[$t->id] ?? 0,
    ];
  })->values();

  $m = fn ($n) => \App\Support\Money::rupiah((int) $n);
  $wa = $contact ? 'https://wa.me/'.preg_replace('/\D+/', '', $contact) : null;
  $termurah = (int) ($types->min('base_price') ?? 0);

  $u = auth()->user();
  $isAdmin = (bool) ($u && (
    (method_exists($u, 'isAdmin') && $u->isAdmin())
    || (($u->role ?? null) === 'admin')
    || (($u->is_admin ?? false) === true)
  ));
  $hasSaveRoute = \Illuminate\Support\Facades\Route::has('api.map.positions');
  $savePositionsUrl = $hasSaveRoute ? route('api.map.positions') : '';
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
  [x-cloak]{display:none!important}
  .lr{--g:#0f2e22;--g2:#16402f;--g3:#0a2118;--gold:#b8924a;--gold2:#ecd49a;--cream:#f6f0e1;--paper:#fbf8f0;--ink:#12241c;--mute:rgba(18,36,28,.68);--hair:rgba(18,36,28,.14);font-family:'Jost',sans-serif;color:var(--ink);background:var(--paper)}
  .lr h1,.lr h2,.lr h3,.lr .serif{font-family:'Cormorant Garamond',serif;font-weight:700;line-height:1.08}
  .wrap{max-width:72rem;margin:0 auto;padding:0 20px}
  .blk{padding:96px 0;scroll-margin-top:8px}
  .blk-cream{background:var(--cream)}
  .blk-dark{background:var(--g);color:var(--cream)}
  .eyebrow{color:var(--gold);font-size:12px;font-weight:500;letter-spacing:.3em;text-transform:uppercase}
  .blk-dark .eyebrow{color:var(--gold2)}
  .h2{font-size:clamp(34px,5vw,54px);margin-top:10px}
  .lead{margin-top:16px;font-weight:300;font-size:18px;line-height:1.7;color:var(--mute);max-width:40rem}
  .blk-dark .lead,.blk-dark .txt{color:rgba(246,240,225,.8)}
  .txt{font-weight:300;line-height:1.75;color:var(--mute);margin-top:12px}
  .center{text-align:center}.center .lead{margin-left:auto;margin-right:auto}
  .btn{display:inline-flex;align-items:center;justify-content:center;text-align:center;padding:14px 30px;border-radius:999px;font-weight:500;font-size:14px;letter-spacing:.04em;transition:.25s;cursor:pointer;border:1px solid var(--gold)}
  .btn-gold{background:linear-gradient(135deg,var(--gold2),#c9a45c);color:var(--g3);border-color:transparent}
  .btn-gold:hover{transform:translateY(-2px);box-shadow:0 10px 26px rgba(184,146,74,.4)}
  .btn-line{color:var(--gold2);background:transparent;border-color:rgba(236,212,154,.6)}
  .btn-line:hover{background:var(--gold2);color:var(--g3)}
  .btn-dark{background:var(--g);color:var(--cream);border-color:var(--g)}
  .btn-dark:hover{background:var(--g2)}
  .btn-ghost{color:var(--g);border-color:var(--g)}
  .btn-ghost:hover{background:var(--g);color:var(--cream)}
  .row{display:flex;flex-wrap:wrap;gap:12px}

  /* BANNER */
  .band{background:var(--g);padding-bottom:40px}
  .slides{display:grid}
  .slide{grid-area:1/1;width:100%;height:auto;display:block;opacity:0;transition:opacity 1s ease}
  .slide.is-on{opacity:1}
  .dots{display:flex;justify-content:center;gap:10px;margin-top:-18px;position:relative;z-index:2}
  .dots button{width:28px;height:3px;border:0;background:rgba(255,255,255,.35);cursor:pointer;transition:.3s}
  .dots button.is-on{width:52px;background:var(--gold2)}
  .band-cta{display:flex;justify-content:center;flex-wrap:wrap;gap:12px;margin-top:34px;padding:0 20px}
  .fallback{padding:110px 20px 70px;text-align:center;color:var(--cream)}
  .fallback h1{font-size:clamp(44px,8vw,86px);max-width:14ch;margin:14px auto 0}
  .fallback p.sub{max-width:36rem;margin:18px auto 0;font-weight:300;font-size:18px;opacity:.85}

  /* Fakta singkat */
  .facts{display:grid;grid-template-columns:repeat(4,1fr);background:#fff;border:1px solid var(--hair);border-radius:18px;margin-top:-1px;box-shadow:0 20px 50px rgba(15,46,34,.08)}
  .fact{padding:26px 22px;text-align:center;border-left:1px solid var(--hair)}
  .fact:first-child{border-left:0}
  .fact b{display:block;font-family:'Cormorant Garamond',serif;font-size:32px;color:var(--g);line-height:1.1}
  .fact span{display:block;margin-top:6px;font-size:13px;color:var(--mute)}
  @media(max-width:760px){.facts{grid-template-columns:1fr 1fr}.fact:nth-child(3){border-left:0}.fact:nth-child(n+3){border-top:1px solid var(--hair)}}
  .facts-wrap{margin-top:-1px;padding:44px 0 0;background:var(--paper)}

  /* Panorama */
  .split{display:grid;gap:44px;align-items:start}
  @media(min-width:900px){.split{grid-template-columns:1fr 1fr}}
  .views{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .view{padding:22px;border-radius:16px;background:#fff;border:1px solid var(--hair)}
  .view .serif{font-size:25px;color:var(--g)}
  .view p{margin-top:8px;font-size:14px;font-weight:300;line-height:1.6;color:var(--mute)}
  @media(max-width:520px){.views{grid-template-columns:1fr}}

  /* Kartu vila */
  .vgrid{display:grid;gap:26px;margin-top:48px;grid-template-columns:repeat(auto-fit,minmax(290px,1fr))}
  .vcard{display:flex;flex-direction:column;background:#fff;border:1px solid var(--hair);border-radius:20px;overflow:hidden;transition:.3s}
  .vcard:hover{box-shadow:0 26px 60px rgba(15,46,34,.16);transform:translateY(-6px)}
  .vimg{position:relative;aspect-ratio:4/3;background:linear-gradient(135deg,var(--g2),var(--g3));overflow:hidden}
  .vimg img{width:100%;height:100%;object-fit:cover;transition:transform .8s}
  .vcard:hover .vimg img{transform:scale(1.06)}
  .pill{position:absolute;top:14px;left:14px;padding:6px 13px;border-radius:999px;background:rgba(255,255,255,.94);font-size:12px;font-weight:500;color:var(--g)}
  .vbody{padding:24px;display:flex;flex-direction:column;flex:1}
  .vbody .tag{font-size:12px;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);font-weight:500}
  .vbody h3{font-size:34px;margin-top:6px;color:var(--g)}
  .vspec{list-style:none;padding:0;margin:16px 0 0;font-size:14px;color:var(--mute)}
  .vspec li{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-top:1px solid var(--hair)}
  .vspec b{font-weight:500;color:var(--ink)}
  .vprice{margin-top:auto;padding-top:20px}
  .vprice small{display:block;font-size:12px;color:var(--mute)}
  .vprice strong{font-family:'Cormorant Garamond',serif;font-size:32px;color:var(--g)}
  .vbody .row{margin-top:16px}
  .vbody .btn{padding:11px 22px}

  /* Modal */
  .modal{position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(4,14,10,.82);backdrop-filter:blur(6px)}
  .box{position:relative;width:100%;max-width:940px;max-height:90vh;overflow:auto;display:grid;background:var(--paper);border-radius:20px}
  @media(min-width:800px){.box{grid-template-columns:1fr 1fr}}
  .box-img{width:100%;height:100%;min-height:260px;max-height:90vh;object-fit:cover}
  .box-ph{min-height:260px;background:linear-gradient(135deg,var(--g2),var(--g3))}
  .box-body{padding:34px 30px}
  .box-body h3{font-size:42px;margin-top:6px;color:var(--g)}
  .close{position:fixed;top:18px;right:18px;z-index:101;width:44px;height:44px;border-radius:50%;border:0;background:#fff;color:var(--g);font-size:24px;line-height:1;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,.3)}

  /* Siteplan */
  .plan-grid{display:grid;gap:28px;margin-top:44px}
  @media(min-width:900px){.plan-grid{grid-template-columns:5fr 7fr}}
  .legend{display:flex;flex-wrap:wrap;gap:18px;margin-top:20px;font-size:14px;color:rgba(246,240,225,.85)}
  .legend i{display:inline-block;width:12px;height:12px;border-radius:50%;margin-right:7px;vertical-align:-1px}
  .picked{margin-top:26px;padding:24px;border-radius:16px;background:var(--cream);color:var(--g3)}
  .picked .serif{font-size:32px}
  .mapbox{padding:14px;border-radius:20px;background:var(--g2);border:1px solid rgba(236,212,154,.25)}
  .map{width:100%;display:block;border-radius:12px;background:var(--g3)}
  .admin-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;padding:10px 14px;border-radius:12px;background:rgba(10,33,24,.75);border:1px solid rgba(236,212,154,.3);font-size:13px;color:var(--gold2)}
  .admin-status{font-size:13px;margin-top:10px;color:var(--gold2)}

  /* Fasilitas */
  .fac{list-style:none;padding:0;margin:0}
  .fac li{display:grid;grid-template-columns:54px 1fr;gap:6px;padding:20px 0;border-top:1px solid var(--hair)}
  .fac li:last-child{border-bottom:1px solid var(--hair)}
  .fac .n{font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:700;color:var(--gold);line-height:1}
  .fac b{font-size:17px;font-weight:500}
  .fac p{margin-top:3px;font-size:14px;font-weight:300;color:var(--mute)}
  @media(min-width:900px){.sticky{position:sticky;top:96px}}

  /* Legalitas */
  .big20{font-family:'Cormorant Garamond',serif;font-weight:700;font-size:clamp(110px,18vw,200px);line-height:.85;color:var(--gold2)}
  .legal-item{padding:24px 0;border-top:1px solid rgba(236,212,154,.25)}
  .legal-item h3{font-size:30px;color:var(--gold2)}

  /* Pembayaran */
  .steps{display:grid;gap:18px;margin-top:48px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}
  .step{padding:26px;border-radius:18px;background:#fff;border:1px solid var(--hair)}
  .step .n{font-family:'Cormorant Garamond',serif;font-size:44px;font-weight:700;color:var(--gold);line-height:1}
  .step h3{font-size:27px;margin-top:10px;color:var(--g)}
  .schemes{display:grid;gap:18px;margin-top:18px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}
  .scheme{padding:28px;border-radius:18px;background:var(--g);color:var(--cream)}
  .scheme .eyebrow{color:var(--gold2)}
  .scheme .pct{font-family:'Cormorant Garamond',serif;font-size:64px;font-weight:700;line-height:1;color:var(--gold2);margin-top:10px}
  .scheme .pct small{font-size:16px;font-family:'Jost',sans-serif;font-weight:300;color:rgba(246,240,225,.75);margin-left:6px}
  .scheme p.txt{color:rgba(246,240,225,.82);font-size:15px}
  .sim{margin-top:26px;padding:30px;border-radius:20px;background:#fff;border:1px solid var(--hair)}
  .sel{padding:11px 16px;border-radius:12px;border:1px solid var(--hair);background:var(--paper);color:var(--ink);font-family:'Jost',sans-serif;font-size:14px}
  .tbl{width:100%;border-collapse:collapse;margin-top:14px;font-size:14px}
  .tbl td{padding:12px 8px;border-top:1px solid var(--hair)}
  .tbl td:last-child{text-align:right;font-weight:500}
  .tbl td:nth-child(2){color:var(--mute)}
  .total{font-family:'Cormorant Garamond',serif;font-size:48px;font-weight:700;color:var(--g);line-height:1.1}

  /* Bagi hasil vs Beli Villa */
  .mode-compare{display:grid;gap:20px;margin-top:36px}
  @media(min-width:860px){.mode-compare{grid-template-columns:1fr 1fr}}
  .mode-card{display:flex;flex-direction:column;padding:28px;border-radius:22px;border:1px solid var(--hair);background:#fff}
  .mode-card.is-share{background:var(--cream);border-color:rgba(15,46,34,.22)}
  .mode-card h3{font-size:32px;margin-top:6px;color:var(--g)}
  .mode-list{list-style:none;padding:0;margin:16px 0 22px;font-size:14px;color:var(--mute)}
  .mode-list li{padding:8px 0;border-top:1px solid var(--hair);display:flex;gap:8px}
  .mode-card .mode-foot{margin-top:auto;display:flex;flex-wrap:wrap;gap:10px}

  .share{margin-top:34px}
  .share .rowt{display:flex;justify-content:space-between;align-items:baseline;margin-top:22px;font-size:15px}
  .share .rowt b{font-weight:500}
  .bar{display:flex;height:58px;margin-top:8px;border-radius:14px;overflow:hidden;font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:700}
  .bar span{display:flex;align-items:center;padding:0 20px}
  .bar .inv{background:var(--g);color:var(--cream)}
  .bar .op{background:var(--gold2);color:var(--g3);justify-content:flex-end}
  .bar-legend{display:flex;gap:20px;margin-top:14px;font-size:13px;color:var(--mute)}
  .bar-legend i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:6px;vertical-align:-1px}
  .notes{display:grid;gap:0 44px;margin-top:44px}
  @media(min-width:800px){.notes{grid-template-columns:1fr 1fr}}
  .note{padding:24px 0;border-top:1px solid var(--hair)}
  .note h3{font-size:28px;color:var(--g)}
  .cost{margin-top:36px;padding:26px;border-radius:16px;background:#fff;border:1px solid var(--hair)}

  .flow-box{margin-top:40px;padding:32px;border-radius:22px;background:var(--cream);border:1px solid var(--hair)}
  .flow-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px}
  .flow-head h3{font-size:clamp(28px,4vw,38px);margin-top:6px;color:var(--g)}
  .flow-grid{display:grid;grid-template-columns:1fr;gap:14px;margin-top:24px}
  @media(min-width:640px){.flow-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}}
  @media(min-width:1024px){.flow-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}}
  .flow-item{display:flex;flex-direction:column;padding:20px;border-radius:16px;background:#fff;border:1px solid var(--hair)}
  .flow-top{display:flex;align-items:center;gap:10px}
  .flow-num{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:999px;background:var(--g);color:var(--gold2);font-family:'Cormorant Garamond',serif;font-size:18px;font-weight:700;flex-shrink:0}
  .flow-item h4{font-family:'Cormorant Garamond',serif;font-size:23px;font-weight:700;color:var(--g);line-height:1.15;margin:0}
  .flow-item p{margin-top:10px;font-size:14px;font-weight:300;line-height:1.65;color:var(--mute)}
  .flow-cta{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:24px;padding-top:20px;border-top:1px solid var(--hair)}
  .flow-cta .flow-note{font-size:13px;color:var(--mute);margin-right:auto}
  @media(max-width:639px){
    .blk{padding:68px 0}
    .flow-box,.mode-card{padding:22px 18px;border-radius:18px}
    .flow-cta,.mode-card .mode-foot{flex-direction:column;align-items:stretch}
    .flow-cta .flow-note{margin-right:0;margin-bottom:4px}
    .flow-cta .btn,.mode-card .mode-foot .btn{width:100%}
    .bar{height:48px;font-size:24px}
    .bar span{padding:0 14px}
  }

  .cta{text-align:center;padding:72px 24px;border-radius:26px;background:radial-gradient(circle at 20% 0,var(--g2),var(--g3));color:var(--cream)}
  .cta .row{justify-content:center;margin-top:28px}
</style>

<div class="lr" x-data @lr-select-mode.window="window.dispatchEvent(new CustomEvent('lr-mode-changed', { detail: $event.detail }))">

  {{-- BANNER --}}
  <section class="band">
    @if($banners->isNotEmpty())
      <div x-data="{ i: 0, n: {{ $banners->count() }}, t: null,
            start() { clearInterval(this.t); if (this.n > 1) this.t = setInterval(() => this.i = (this.i + 1) % this.n, 5500) },
            go(x) { this.i = x; this.start() } }" x-init="start()">
        <div class="slides">
          @foreach($banners as $b)
            <img class="slide {{ $loop->first ? 'is-on' : '' }}" :class="{ 'is-on': i === {{ $loop->index }} }" src="{{ $img($b) }}" alt="Lanskap Resort, suasana kawasan {{ $loop->iteration }}">
          @endforeach
        </div>
        @if($banners->count() > 1)
        <div class="dots">
          @foreach($banners as $b)
            <button type="button" aria-label="Banner {{ $loop->iteration }}" :class="{ 'is-on': i === {{ $loop->index }} }" x-on:click="go({{ $loop->index }})"></button>
          @endforeach
        </div>
        @endif
      </div>
    @else
      <div class="fallback">
        <p class="eyebrow" style="color:var(--gold2)">Lanskap Resort · Leasehold 20 tahun</p>
        <h1>Own The Villa, Own The Future</h1>
        <p class="sub">Kawasan resor eksklusif yang memadukan keindahan alam, kenyamanan modern, dan peluang investasi dalam satu destinasi istimewa.</p>
      </div>
    @endif

    <div class="band-cta">
      <a href="#vila" class="btn btn-gold">Pilih Villa</a>
      <a href="#siteplan" class="btn btn-line">Lihat Siteplan</a>
      @if($wa)<a href="{{ $wa }}?text={{ rawurlencode('Halo Lanskap Resort, saya ingin menjadwalkan survei kawasan.') }}" class="btn btn-line">Jadwalkan Survei</a>@endif
    </div>
  </section>

  {{-- FAKTA SINGKAT --}}
  <div class="facts-wrap">
    <div class="wrap">
      <div class="facts">
        <div class="fact"><b>20 tahun</b><span>Skema kepemilikan leasehold</span></div>
        <div class="fact"><b>{{ $m($fee) }}</b><span>Booking fee</span></div>
        <div class="fact"><b>{{ $m($termurah) }}</b><span>Harga vila mulai dari</span></div>
        <div class="fact"><b>3 skema</b><span>Tunai, bertahap 3 & 6 bulan</span></div>
      </div>
    </div>
  </div>

  {{-- TENTANG & PANORAMA --}}
  <section class="blk">
    <div class="wrap split">
      <div>
        <p class="eyebrow">Lanskap Resort</p>
        <h2 class="h2">Alam, kenyamanan, dan peluang dalam satu kawasan.</h2>
        <p class="lead">Lanskap Resort adalah kawasan resor eksklusif yang memadukan keindahan alam, kenyamanan modern, dan peluang investasi dalam satu destinasi istimewa.</p>
        <p class="txt" style="max-width:40rem">Berlokasi di kawasan pegunungan, Lanskap Resort menghadirkan pengalaman menginap yang berkesan serta peluang kepemilikan vila melalui skema leasehold selama 20 tahun.</p>
      </div>
      <div class="views">
        @foreach($views as $v)
          <div class="view"><p class="serif">{{ $v->name }}</p><p>{{ $v->description }}</p></div>
        @endforeach
      </div>
    </div>
  </section>

  {{-- PILIHAN VILA --}}
  <section id="vila" class="blk blk-cream" x-data="{ open: null }"
    x-effect="document.body.style.overflow = open === null ? '' : 'hidden'"
    x-on:keydown.escape.window="open = null">
    <div class="wrap">
      <div class="center">
        <p class="eyebrow">Pilihan vila</p>
        <h2 class="h2">Pilih tipe sesuai rencana Anda</h2>
        <p class="lead">Pilih tipe vila sesuai preferensi dan rencana investasi Anda.</p>
      </div>

      <div class="vgrid">
        @foreach($daftar as $item)
          <article class="vcard">
            <div class="vimg">
              @if($item->img)<img src="{{ $item->img }}" alt="Visualisasi {{ $item->t->name }}" loading="lazy">@endif
              <span class="pill">{{ $item->sisa }} unit tersedia</span>
            </div>
            <div class="vbody">
              <p class="tag">Tipe {{ chr(65 + $loop->index) }} · {{ $item->t->subtitle }}</p>
              <h3>{{ $item->t->name }}</h3>
              <ul class="vspec">
                @foreach(array_slice($item->t->specs ?? [], 0, 3) as [$judul, $isi])
                  <li><span>{{ $judul }}</span><b>{{ $isi }}</b></li>
                @endforeach
              </ul>
              <div class="vprice"><small>Harga vila</small><strong>{{ $m($item->t->base_price) }}</strong></div>
              <div class="row">
                <button type="button" class="btn btn-dark" x-on:click="open = {{ $loop->index }}">Lihat detail</button>
                <a href="#siteplan" class="btn btn-ghost">Pilih unit</a>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    </div>

    @foreach($daftar as $item)
      <div class="modal" x-show="open === {{ $loop->index }}" x-cloak x-transition.opacity x-on:click.self="open = null" role="dialog" aria-modal="true" aria-label="Detail {{ $item->t->name }}">
        <button type="button" class="close" aria-label="Tutup" x-on:click="open = null">×</button>
        <div class="box">
          @if($item->img)<img class="box-img" src="{{ $item->img }}" alt="Visualisasi {{ $item->t->name }}">@else<div class="box-ph"></div>@endif
          <div class="box-body">
            <p class="eyebrow">Tipe {{ chr(65 + $loop->index) }} · {{ $item->t->subtitle }}</p>
            <h3>{{ $item->t->name }}</h3>
            <p class="txt">{{ $item->t->description }}</p>
            <ul class="vspec" style="margin-top:20px">
              @foreach($item->t->specs ?? [] as [$judul, $isi])
                <li><span>{{ $judul }}</span><b>{{ $isi }}</b></li>
              @endforeach
              <li><span>Harga vila</span><b>{{ $m($item->t->base_price) }}</b></li>
              <li><span>Unit tersedia</span><b>{{ $item->sisa }}</b></li>
            </ul>
            <div class="row" style="margin-top:24px">
              <a href="#siteplan" x-on:click="open = null" class="btn btn-dark">Pilih unit</a>
              @if($wa)<a href="{{ $wa }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang '.$item->t->name) }}" class="btn btn-ghost">Tanya via WhatsApp</a>@endif
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </section>

  {{-- SITEPLAN --}}
  <section id="siteplan" class="blk blk-dark" x-data="plan()" x-init="load()">
    <div class="wrap">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <p class="eyebrow">Pilih posisi unit</p>
          <h2 class="h2">Siteplan</h2>
        </div>
        <div class="inline-flex rounded-full border border-amber-200/30 bg-black/25 p-1 text-xs">
          <button type="button" @click="setMode('buy')"
                  :class="mode === 'buy' ? 'bg-amber-200 text-[#0a2118] font-semibold' : 'text-amber-100/80 hover:text-white'"
                  class="rounded-full px-3.5 py-1.5 transition">
            Jalur: Beli Villa
          </button>
          <button type="button" @click="setMode('revenue_share')"
                  :class="mode === 'revenue_share' ? 'bg-amber-200 text-[#0a2118] font-semibold' : 'text-amber-100/80 hover:text-white'"
                  class="rounded-full px-3.5 py-1.5 transition">
            Jalur: Ikut Bagi Hasil
          </button>
        </div>
      </div>

      <div class="plan-grid">
        <div>
          <p class="txt" style="margin-top:0;font-size:17px" x-text="isAdmin ? 'Mode Admin aktif: seret kotak unit untuk menyesuaikan posisi dengan bangunan di siteplan, tarik sudut kanan bawah untuk ubah ukuran, lalu klik Simpan Posisi.' : (mode === 'revenue_share' ? 'Jalur Ikut Bagi Hasil aktif: pilih unit tersedia, lalu lanjutkan ke persetujuan surat kerja sama & tanda tangan.' : 'Jalur Beli Villa aktif: pilih unit tersedia untuk melihat skema pembayaran leasehold 20 tahun.')"></p>
          <div class="legend">
            <span><i style="background:#3fa56c"></i>Tersedia</span>
            <span><i style="background:#d9a21b"></i>Dipesan</span>
            <span><i style="background:#b8433a"></i>Terjual</span>
          </div>
          <div class="picked" x-show="sel" x-cloak>
            <p class="serif" x-text="sel?.name"></p>
            <p style="font-size:14px;margin-top:2px" x-text="`${sel?.type ?? ''}${sel?.view ? ' · ' + sel.view : ''}`"></p>
            <p class="serif" style="font-size:30px;margin-top:10px" x-text="'Rp ' + Number(sel?.price || 0).toLocaleString('id-ID')"></p>
            <template x-if="sel?.state === 'available'">
              <a :href="unitUrl(sel.slug)" class="btn btn-dark" style="margin-top:16px"
                 x-text="mode === 'revenue_share' ? 'Lanjut ke Bagi Hasil' : 'Lihat & pesan unit'"></a>
            </template>
            <template x-if="sel && sel.state !== 'available'"><p style="margin-top:12px;color:#a3281f;font-weight:500" x-text="sel.state === 'reserved' ? 'Unit ini sedang dipesan.' : 'Unit ini sudah terjual.'"></p></template>
          </div>
          <p class="admin-status" x-show="statusMsg" x-cloak x-text="statusMsg"></p>
        </div>
        <div class="mapbox">
          @if($isAdmin)
            <div class="admin-bar">
              <span x-text="sel ? `${sel.type || 'Unit'} (${sel.code}): x=${Math.round(sel.shape?.x||0)}, y=${Math.round(sel.shape?.y||0)}, w=${Math.round(sel.shape?.w||130)}, h=${Math.round(sel.shape?.h||75)}` : 'Geser kotak unit ke posisi bangunan'"></span>
              <button type="button" class="btn btn-gold" style="padding:8px 18px;font-size:12px" x-on:click="savePositions()" :disabled="saving" x-text="saving ? 'Menyimpan...' : 'Simpan Posisi'"></button>
            </div>
          @endif
          <svg
            x-ref="svg"
            class="map"
            x-bind:view-box.camel="`0 0 ${w} ${h}`"
            viewBox="0 0 1000 700"
            style="touch-action:none;user-select:none"
            x-on:pointermove="onDrag($event)"
            x-on:pointerup="endDrag()"
            x-on:pointercancel="endDrag()"
          >
            <image x-show="img" :href="img" :width="w" :height="h" preserveAspectRatio="none" opacity=".92"/>
            <g x-html="shapes()" x-on:pointerdown="onBoxDown($event)" x-on:click="onBoxClick($event)"></g>
          </svg>
        </div>
      </div>
    </div>
  </section>

  {{-- FASILITAS KAWASAN --}}
  <section id="fasilitas" class="blk">
    <div class="wrap split">
      <div class="sticky">
        <p class="eyebrow">Fasilitas kawasan</p>
        <h2 class="h2">Menyatu dengan alam.</h2>
        <p class="lead">Rekreasi, olahraga, dan kuliner dalam suasana pegunungan.</p>
        <p class="txt" style="max-width:34rem">Fasilitas dirancang untuk meningkatkan kenyamanan pengunjung sekaligus memperkuat daya tarik destinasi.</p>
      </div>
      <ol class="fac">
        @foreach($facilities as $f)
          <li><span class="n">{{ sprintf('%02d', $loop->iteration) }}</span><div><b>{{ $f->name }}</b><p>{{ $f->description }}</p></div></li>
        @endforeach
      </ol>
    </div>
  </section>

  {{-- LEGALITAS --}}
  <section id="legalitas" class="blk blk-dark">
    <div class="wrap split" style="align-items:center">
      <div>
        <p class="eyebrow">Legalitas & dokumen</p>
        <div class="big20">20</div>
        <h2 class="h2" style="margin-top:6px">Leasehold selama 20 tahun.</h2>
        <p class="txt">Perjanjian dibuat di hadapan notaris sebagai dasar tertulis yang mengatur hak dan kewajiban para pihak, jangka waktu kepemilikan, serta ketentuan transaksi dan pengelolaan vila.</p>
      </div>
      <div>
        <div class="legal-item"><h3>Pengelolaan profesional</h3><p class="txt">Pengelolaan vila direncanakan bersama mitra hospitality terpercaya untuk mendukung kualitas pelayanan dan mengoptimalkan potensi pendapatan penyewaan.</p></div>
        <div class="legal-item"><h3>Apa bukti yang diterima investor?</h3>
          <p class="txt">Investor menerima kuitansi sebagai bukti pembayaran booking fee. Setelah seluruh kewajiban pembayaran diselesaikan, transaksi dituangkan dalam Perjanjian Pengikatan Jual Beli (PPJB) di hadapan notaris, sesuai struktur transaksi dan ketentuan hukum yang berlaku.</p>
          <p class="txt">Perjanjian tersebut mengatur hak dan kewajiban investor serta ketentuan kepemilikan vila berdasarkan skema leasehold.</p></div>
      </div>
    </div>
  </section>

  {{-- SKEMA PEMBAYARAN --}}
  <section id="pembayaran" class="blk blk-cream">
    <div class="wrap">
      <div class="center">
        <p class="eyebrow">Skema pembayaran</p>
        <h2 class="h2">Mulai dari pilihan Anda.</h2>
        <p class="lead">Tersedia pembayaran tunai, bertahap 3 bulan, atau bertahap 6 bulan.</p>
      </div>

      <div class="steps">
        <div class="step"><span class="n">01</span><h3>Survei kawasan</h3><p class="txt">Lakukan survei secara online atau offline.</p></div>
        <div class="step"><span class="n">02</span><h3>Pilih unit</h3><p class="txt">Tentukan tipe vila dan posisi unit yang tersedia.</p></div>
        <div class="step"><span class="n">03</span><h3>Booking fee {{ $m($fee) }}</h3><p class="txt">Diperhitungkan sebagai bagian dari pembayaran; untuk skema bertahap, sebagai pengurang DP.</p></div>
      </div>

      <div class="schemes">
        <div class="scheme"><p class="eyebrow">A · Pembayaran tunai</p><div class="pct">0%<small>penyesuaian</small></div><p class="txt">Pelunasan paling lambat H+7 setelah pembayaran booking fee, sesuai ketentuan yang disepakati.</p></div>
        <div class="scheme"><p class="eyebrow">B · Bertahap 3 bulan</p><div class="pct">+10%<small>dari harga dasar</small></div><p class="txt">Bayar booking fee {{ $m($fee) }} sebagai pengurang DP. DP sebesar 50% dari harga setelah penyesuaian dibayar paling lambat H+7. Sisa kewajiban dilunasi dalam 2 tahap selama periode pembayaran 3 bulan.</p></div>
        <div class="scheme"><p class="eyebrow">C · Bertahap 6 bulan</p><div class="pct">+20%<small>dari harga dasar</small></div><p class="txt">Bayar booking fee {{ $m($fee) }} sebagai pengurang DP. DP sebesar 50% dari harga setelah penyesuaian dibayar paling lambat H+7. Sisa kewajiban dilunasi dalam 5 tahap selama periode pembayaran 6 bulan.</p></div>
      </div>

      <div class="sim" x-data='{ plans: @json($plans), t: {{ $types->first()?->id ?? 0 }}, s: "cash" }'>
        <p class="eyebrow">Simulasi</p>
        <h3 class="serif" style="font-size:34px;margin-top:6px;color:var(--g)">Simulasi pembayaran</h3>
        <div class="row" style="margin-top:18px">
          <select x-model="t" class="sel">@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
          <select x-model="s" class="sel"><option value="cash">Tunai</option><option value="3_months">Bertahap 3 bulan</option><option value="6_months">Bertahap 6 bulan</option></select>
        </div>
        <template x-if="plans[t] && plans[t][s]">
          <div style="margin-top:22px">
            <p class="txt" style="margin-top:0">Total harga <span x-show="plans[t][s].markup > 0" x-text="`(termasuk penyesuaian +${plans[t][s].markup}%)`"></span></p>
            <p class="total" x-text="'Rp ' + plans[t][s].total.toLocaleString('id-ID')"></p>
            <table class="tbl"><tbody>
              <template x-for="r in plans[t][s].rows" :key="r.label">
                <tr><td x-text="r.label"></td><td x-text="r.when"></td><td x-text="'Rp ' + r.amount.toLocaleString('id-ID')"></td></tr>
              </template>
            </tbody></table>
            <p class="txt" style="font-size:12px">Simulasi bersifat indikatif. Seluruh pembayaran mengikuti jadwal dan ketentuan dalam dokumen transaksi resmi.</p>
          </div>
        </template>
      </div>
    </div>
  </section>

  {{-- BAGI HASIL VS BELI VILLA --}}
  <section id="bagi-hasil" class="blk">
    <div class="wrap">
      <div class="split">
        <div>
          <p class="eyebrow">Bagi hasil & kepemilikan</p>
          <h2 class="h2">Bedanya Beli Villa dan Ikut Bagi Hasil.</h2>
          <p class="lead">Pengajuan Beli Villa dan Ikut Bagi Hasil diproses terpisah di sisi admin. Untuk program Bagi Hasil, pembeli menyetujui surat kerja sama dan melampirkan tanda tangan saat pemesanan.</p>
        </div>
        <div class="share" style="margin-top:0">
          @foreach([['Tahun 1–5', 70, 30], ['Tahun 6–10', 65, 35], ['Tahun 11–20', 60, 40]] as [$y, $inv, $op])
            <div class="rowt" style="{{ $loop->first ? 'margin-top:0' : '' }}"><b>{{ $y }}</b></div>
            <div class="bar"><span class="inv" style="width:{{ $inv }}%">{{ $inv }}%</span><span class="op" style="width:{{ $op }}%">{{ $op }}%</span></div>
          @endforeach
          <div class="bar-legend"><span><i style="background:var(--g)"></i>Investor</span><span><i style="background:var(--gold2)"></i>Operator</span></div>
        </div>
      </div>

      <div class="mode-compare">
        <div class="mode-card">
          <p class="eyebrow">Jalur 01 · Kepemilikan</p>
          <h3>Beli Villa</h3>
          <p class="txt" style="margin-top:8px">Fokus pada pengambilalihan unit vila leasehold 20 tahun dengan PPJB di hadapan notaris.</p>
          <ul class="mode-list">
            <li><span>•</span><span>Tidak wajib menandatangani surat kerja sama bagi hasil saat pemesanan</span></li>
            <li><span>•</span><span>Jadwal pembayaran tunai, 3 bulan, atau 6 bulan</span></li>
            <li><span>•</span><span>Masuk ke antrean transaksi <b>Beli Villa</b> di panel admin</span></li>
          </ul>
          <div class="mode-foot">
            <a href="#siteplan" @click="window.dispatchEvent(new CustomEvent('lr-select-mode', { detail: 'buy' }))" class="btn btn-ghost">Pilih Unit (Beli Villa)</a>
          </div>
        </div>

        <div class="mode-card is-share">
          <p class="eyebrow">Jalur 02 · Pengelolaan & Bagi Hasil</p>
          <h3>Ikut Bagi Hasil</h3>
          <p class="txt" style="margin-top:8px">Kepemilikan unit yang dikelola bersama operator hospitality untuk pembagian hasil bersih berkala.</p>
          <ul class="mode-list">
            <li><span>•</span><span>Wajib menyetujui <b>Surat Kerja Sama Bagi Hasil</b> + tanda tangan (gambar langsung / upload file)</span></li>
            <li><span>•</span><span>Porsi net profit: 70/30 (Th 1–5), 65/35 (Th 6–10), 60/40 (Th 11–20)</span></li>
            <li><span>•</span><span>Masuk ke daftar pengajuan <b>Bagi Hasil</b> terpisah di panel admin</span></li>
          </ul>
          <div class="mode-foot">
            <a href="#siteplan" @click="window.dispatchEvent(new CustomEvent('lr-select-mode', { detail: 'revenue_share' }))" class="btn btn-dark">Pilih Unit (Bagi Hasil)</a>
            @if($wa)
              <a href="{{ $wa }}?text={{ rawurlencode('Halo Lanskap Resort, saya ingin tanya alur & surat kerja sama program Bagi Hasil vila.') }}" class="btn btn-ghost">Tanya via WhatsApp</a>
            @endif
          </div>
        </div>
      </div>

      <div class="flow-box">
        <div class="flow-head">
          <div>
            <p class="eyebrow">Langkah bergabung</p>
            <h3>Alur ikut program bagi hasil</h3>
          </div>
          <p class="txt" style="margin-top:0;max-width:30rem">Bagi hasil aktif setelah unit lunas, surat kerja sama ditandatangani, dan unit mulai disewakan.</p>
        </div>

        <div class="flow-grid">
          <div class="flow-item">
            <div class="flow-top"><span class="flow-num">1</span><h4>Pilih unit di siteplan</h4></div>
            <p>Tentukan tipe vila dan posisi unit tersedia pada denah kawasan.</p>
          </div>
          <div class="flow-item">
            <div class="flow-top"><span class="flow-num">2</span><h4>Setujui surat & TTD</h4></div>
            <p>Centang persetujuan kerja sama lalu gambar TTD di kertas TTD atau pilih file TTD.</p>
          </div>
          <div class="flow-item">
            <div class="flow-top"><span class="flow-num">3</span><h4>Bayar booking fee & lunasi</h4></div>
            <p>Bayar booking fee {{ $m($fee) }} dan selesaikan pelunasan sesuai skema.</p>
          </div>
          <div class="flow-item">
            <div class="flow-top"><span class="flow-num">4</span><h4>PPJB & kerja sama resmi</h4></div>
            <p>Pengesahan dokumen transaksi serta perjanjian kerja sama pengelolaan unit.</p>
          </div>
          <div class="flow-item">
            <div class="flow-top"><span class="flow-num">5</span><h4>Unit mulai disewakan</h4></div>
            <p>Operasional dan pemasaran sewa dikelola sesuai ketentuan operator.</p>
          </div>
          <div class="flow-item">
            <div class="flow-top"><span class="flow-num">6</span><h4>Laporan & bagi hasil</h4></div>
            <p>Rekap pendapatan bersih dan pembagian hasil diproses sesuai kesepakatan.</p>
          </div>
        </div>

        <div class="flow-cta">
          <span class="flow-note">Siap ajukan unit bagi hasil atau masih mau diskusi dulu?</span>
          <a href="#siteplan" @click="window.dispatchEvent(new CustomEvent('lr-select-mode', { detail: 'revenue_share' }))" class="btn btn-dark">Mulai Bagi Hasil</a>
          @if($wa)
            <a href="{{ $wa }}?text={{ rawurlencode('Halo Lanskap Resort, saya mau tanya tentang surat kerja sama & bagi hasil.') }}" class="btn btn-ghost">Tanya via WhatsApp</a>
          @endif
        </div>
      </div>

      <div class="cost">
        <p class="eyebrow">Biaya yang diperhitungkan</p>
        <p class="txt">Gaji staf dan tenaga operasional; listrik dan air; laundry dan kebutuhan tamu; maintenance dan perawatan vila; pemasaran dan promosi; komisi platform pemesanan atau pemasaran; pajak terkait kegiatan operasional; serta biaya operasional dan pengeluaran terkait lainnya.</p>
      </div>

      <div class="notes">
        <div class="note"><h3>Kapan bagi hasil mulai diterima?</h3><p class="txt">Investor mulai berhak menerima bagi hasil setelah seluruh kewajiban pembayaran diselesaikan dan unit vila telah mulai disewakan, sesuai ketentuan dalam perjanjian kerja sama.</p></div>
        <div class="note"><h3>Dasar perhitungan</h3><p class="txt">Pendapatan bersih setelah dikurangi biaya operasional, biaya pengelolaan, pajak, komisi platform, serta pengeluaran terkait lainnya sesuai ketentuan yang disepakati.</p></div>
        <div class="note"><h3>Realisasi penyewaan</h3><p class="txt">Pembayaran bagi hasil mengikuti realisasi penyewaan unit vila.</p></div>
        <div class="note"><h3>Pelaporan dan pembayaran</h3><p class="txt">Mekanisme pelaporan serta pembayaran ditetapkan dalam perjanjian kerja sama.</p></div>
      </div>
    </div>
  </section>

  {{-- PENUTUP --}}
  <section id="kontak" class="blk" style="padding-top:0">
    <div class="wrap">
      <div class="cta">
        <p class="eyebrow" style="color:var(--gold2)">Lanskap Resort</p>
        <h2 class="h2">Miliki vilanya. Nikmati potensinya.</h2>
        <p class="lead" style="color:rgba(246,240,225,.85)">Jadilah bagian dari destinasi wisata alam yang istimewa.</p>
        <p class="txt" style="color:rgba(246,240,225,.7);max-width:36rem;margin-left:auto;margin-right:auto">Lanskap Resort memadukan keindahan alam, kenyamanan menginap, dan peluang bisnis hospitality dalam satu kawasan.</p>
        <div class="row">
          <a href="#siteplan" class="btn btn-gold">Pilih Unit</a>
          @if($wa)<a href="{{ $wa }}?text={{ rawurlencode('Halo Lanskap Resort, saya ingin menjadwalkan survei kawasan.') }}" class="btn btn-line">Jadwalkan Survei</a>@endif
        </div>
      </div>
    </div>
  </section>
</div>

<script>
function plan() {
  return {
    w: 1000,
    h: 700,
    img: null,
    units: [],
    sel: null,
    mode: 'buy',
    isAdmin: {{ $isAdmin ? 'true' : 'false' }},
    saveUrl: @json($savePositionsUrl),
    drag: null,
    moved: false,
    saving: false,
    statusMsg: '',

    resolveMode() {
      const q = new URLSearchParams(window.location.search).get('mode');
      return (q === 'buy' || q === 'revenue_share') ? q : 'buy';
    },

    setMode(nextMode) {
      if (nextMode !== 'buy' && nextMode !== 'revenue_share') return;
      this.mode = nextMode;
      const url = new URL(window.location.href);
      url.searchParams.set('mode', nextMode);
      window.history.replaceState({}, '', url.toString());
    },

    unitUrl(slug) {
      return `{{ url('/unit') }}/${slug}?mode=${encodeURIComponent(this.mode)}`;
    },

    async load() {
      this.mode = this.resolveMode();
      window.addEventListener('lr-mode-changed', (ev) => {
        if (ev.detail === 'buy' || ev.detail === 'revenue_share') {
          this.setMode(ev.detail);
        }
      });
      try {
        const r = await fetch('{{ route('api.map') }}');
        if (!r.ok) return;
        const j = await r.json();
        Object.assign(this, { w: j.width || 1000, h: j.height || 700, img: j.image, units: j.units || [] });
        this.arrange();
        if (this.sel) this.sel = this.units.find(u => u.id === this.sel.id) ?? null;
      } catch (e) {}
    },

    arrange() {
      const gapHit = (a, b) => Math.max(0, Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x))
        * Math.max(0, Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y));
      const placed = [], pending = [];
      this.units.filter(u => u.shape_type !== 'polygon').forEach(u => {
        const s = u.shape;
        if (s && s.x != null && s.y != null) {
          const r = { x: Number(s.x), y: Number(s.y), w: Number(s.w) || 130, h: Number(s.h) || 75 };
          if (!placed.some(p => gapHit(r, p) > 0.5 * Math.min(r.w * r.h, p.w * p.h))) {
            u.shape = r; placed.push(r); return;
          }
        }
        pending.push(u);
      });
      let w = 130, h = 75, gap = 12, slots = [];
      while (true) {
        slots = [];
        for (let y = gap; y + h <= this.h - gap; y += h + gap) {
          for (let x = gap; x + w <= this.w - gap; x += w + gap) {
            const r = { x, y, w, h };
            if (!placed.some(p => gapHit(r, p) > 0)) slots.push(r);
          }
        }
        if (slots.length >= pending.length || w <= 40) break;
        w = Math.floor(w * 0.9); h = Math.floor(h * 0.9); gap = Math.max(4, Math.floor(gap * 0.9));
      }
      pending.forEach((u, i) => { u.shape = { ...(slots[i] || { x: gap, y: gap, w, h }) }; });
    },

    fill(u) {
      return u.state === 'available' ? '#3fa56c' : u.state === 'reserved' ? '#d9a21b' : '#b8433a';
    },

    esc(t) {
      return String(t ?? '').replace(/[&<>"]/g, c => ({ '&': '&', '<': '<', '>': '>', '"': '"' }[c]));
    },

    svgPt(e) {
      const svg = this.$refs.svg;
      const pt = svg.createSVGPoint();
      pt.x = e.clientX;
      pt.y = e.clientY;
      const ctm = svg.getScreenCTM();
      return ctm ? pt.matrixTransform(ctm.inverse()) : { x: 0, y: 0 };
    },

    shapes() {
      return this.units.map((u, i) => {
        const on = this.sel?.id === u.id;
        const s = u.shape || { x: 20, y: 20, w: 130, h: 75 };
        const rx = Number(s.x || 0);
        const ry = Number(s.y || 0);
        const rw = Math.max(20, Number(s.w || 130));
        const rh = Math.max(20, Number(s.h || 75));
        const cx = rx + rw / 2;
        const cy = ry + rh / 2;
        const handleSize = Math.max(14, Math.min(26, Math.min(rw, rh) * 0.28));

        const typeName = this.esc(u.type || u.name || 'Unit');
        const codeLabel = this.esc(`(${u.code || ''})`);
        const typeFont = Math.max(11, Math.min(22, Math.min(rw / Math.max(6, (u.type || '').length * 0.62), rh * 0.32)));
        const codeFont = Math.max(10, Math.min(18, typeFont * 0.82));

        const resizeHandle = this.isAdmin
          ? `<rect data-i="${i}" data-role="resize" x="${rx + rw - handleSize}" y="${ry + rh - handleSize}" width="${handleSize}" height="${handleSize}" rx="3" fill="#ecd49a" stroke="#0a2118" stroke-width="1.5" style="cursor:nwse-resize"/>`
          : '';

        return `<g data-i="${i}" style="cursor:${this.isAdmin ? 'grab' : 'pointer'}">
          <polygon points="${this.esc(this.pts(u))}" fill="${this.fill(u)}" fill-opacity=".85" stroke="${on ? '#ecd49a' : '#fff'}" stroke-width="${on ? 6 : 2}"/>
          <text x="${Number(cx)}" y="${Number(cy - codeFont * 0.45)}" text-anchor="middle" dominant-baseline="middle" fill="#fff" font-size="${typeFont}" font-weight="700" pointer-events="none">${typeName}</text>
          <text x="${Number(cx)}" y="${Number(cy + typeFont * 0.65)}" text-anchor="middle" dominant-baseline="middle" fill="#fff" font-size="${codeFont}" font-weight="600" pointer-events="none">${codeLabel}</text>
          ${resizeHandle}
        </g>`;
      }).join('');
    },

    onBoxDown(e) {
      if (!this.isAdmin) return;
      const target = e.target.closest('[data-i]');
      if (!target) return;
      const u = this.units[Number(target.dataset.i)];
      if (!u) return;

      e.preventDefault();
      this.sel = u;
      this.moved = false;
      u.shape = u.shape || { x: 0, y: 0, w: 130, h: 75 };
      const p = this.svgPt(e);

      this.drag = {
        unit: u,
        role: target.dataset.role === 'resize' ? 'resize' : 'move',
        startPt: p,
        orig: {
          x: Number(u.shape.x || 0),
          y: Number(u.shape.y || 0),
          w: Math.max(20, Number(u.shape.w || 130)),
          h: Math.max(20, Number(u.shape.h || 75)),
        },
      };
    },

    onDrag(e) {
      if (!this.isAdmin || !this.drag) return;
      const p = this.svgPt(e);
      const dx = Math.round(p.x - this.drag.startPt.x);
      const dy = Math.round(p.y - this.drag.startPt.y);
      if (Math.abs(dx) > 1 || Math.abs(dy) > 1) this.moved = true;

      const s = this.drag.unit.shape;
      if (this.drag.role === 'move') {
        s.x = Math.max(0, Math.min(this.w - this.drag.orig.w, this.drag.orig.x + dx));
        s.y = Math.max(0, Math.min(this.h - this.drag.orig.h, this.drag.orig.y + dy));
      } else {
        s.w = Math.max(24, Math.min(this.w - this.drag.orig.x, this.drag.orig.w + dx));
        s.h = Math.max(24, Math.min(this.h - this.drag.orig.y, this.drag.orig.h + dy));
      }
    },

    endDrag() {
      this.drag = null;
    },

    onBoxClick(e) {
      if (this.moved) {
        this.moved = false;
        return;
      }
      const g = e.target.closest('[data-i]');
      if (g) this.sel = this.units[Number(g.dataset.i)];
    },

    async savePositions() {
      if (!this.isAdmin || !this.units.length || this.saving) return;
      if (!this.saveUrl) {
        this.statusMsg = 'Route api.map.positions belum ditambahkan di routes/web.php.';
        return;
      }

      this.saving = true;
      this.statusMsg = '';

      try {
        const items = this.units.map(u => {
          const s = u.shape || {};
          return {
            id: u.id,
            x: Math.max(0, Math.round(Number(s.x || 0))),
            y: Math.max(0, Math.round(Number(s.y || 0))),
            w: Math.max(20, Math.round(Number(s.w || 130))),
            h: Math.max(20, Math.round(Number(s.h || 75))),
          };
        });

        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const res = await fetch(this.saveUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json',
          },
          credentials: 'same-origin',
          body: JSON.stringify({ items }),
        });

        if (!res.ok) {
          const txt = await res.text().catch(() => '');
          let msg = `Error ${res.status}`;
          try {
            const j = JSON.parse(txt);
            msg = j.message || msg;
          } catch (_) {
            const m = txt.match(/<title>(.*?)<\/title>/i);
            if (m && m[1]) msg = `${res.status}: ${m[1].trim()}`;
          }
          throw new Error(msg);
        }

        this.statusMsg = 'Posisi kotak unit pada siteplan berhasil disimpan.';
      } catch (err) {
        this.statusMsg = `Gagal menyimpan (${err.message || 'server error'}). Cek storage/logs/laravel.log.`;
      } finally {
        this.saving = false;
      }
    },

    pts(u) {
      const s = u.shape || {};
      if (u.shape_type === 'polygon') return (s.points || []).map(p => p.join(',')).join(' ');
      return `${s.x},${s.y} ${s.x + s.w},${s.y} ${s.x + s.w},${s.y + s.h} ${s.x},${s.y + s.h}`;
    },

    cx(u) {
      const s = u.shape || {};
      return u.shape_type === 'polygon' ? (s.points || []).reduce((a, p) => a + p[0], 0) / Math.max(1, (s.points || []).length) : s.x + s.w / 2;
    },

    cy(u) {
      const s = u.shape || {};
      return u.shape_type === 'polygon' ? (s.points || []).reduce((a, p) => a + p[1], 0) / Math.max(1, (s.points || []).length) : s.y + s.h / 2;
    },
  };
}
</script>
@endsection