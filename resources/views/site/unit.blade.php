@extends('layouts.site')
@section('title', $villa->name.' · Lanskap Resort')
@section('content')
@php
  $m = fn ($n) => \App\Support\Money::rupiah((int) $n);
  $t = $villa->type;
  $holdHours = (int) \App\Models\Setting::get('hold_hours', 24);
  $wa = $contact ? 'https://wa.me/'.preg_replace('/\D+/', '', $contact) : null;
  $initialMode = in_array(request('mode'), ['buy', 'revenue_share'], true) ? request('mode') : 'buy';
  $config = [
    'initialMode' => old('ownership_mode', $initialMode),
    'initialScheme' => old('scheme', 'cash'),
    'initialSigSource' => old('signature_source', 'draw'),
    'agreed' => old('ownership_mode', $initialMode) === 'revenue_share' ? (bool) old('agreement_accepted') : false,
    'plans' => $plans,
  ];
@endphp

<style>
.u{--g:#173f37;--t:#14211d;--m:#66736e;--l:#e3e9e6;--s:#f3f6f4;max-width:1160px;margin:0 auto;padding:24px 20px 64px;color:var(--t)}
.u *{box-sizing:border-box}
.u [x-cloak]{display:none!important}
.u h1,.u h2,.u p,.u ul,.u dl,.u dd{margin:0}
.u-back{display:inline-block;font-size:14px;color:var(--m);margin-bottom:20px}
.u-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:12px;margin-bottom:20px}
.u-head h1{font-size:clamp(28px,4vw,42px);font-weight:700;line-height:1.15}
.u-sub{font-size:14px;color:var(--m);margin-top:6px!important}
.u-status{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--l);background:#fff;border-radius:99px;padding:8px 14px;font-size:13px;font-weight:600}
.u-status i{width:8px;height:8px;border-radius:50%;background:#10b981}
.u-status.off i{background:#f59e0b}
.u-alert{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:14px;padding:14px 18px;margin-bottom:20px;font-size:14px}
.u-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:24px;align-items:start}
@media(min-width:960px){.u-grid{grid-template-columns:minmax(0,1fr) 400px;gap:32px}}
.u-col{display:flex;flex-direction:column;gap:20px;min-width:0}
.u-photo{display:block;width:100%;aspect-ratio:16/10;object-fit:cover;border-radius:20px;background:#e6ece9}
div.u-photo{display:grid;place-items:center;color:var(--m);font-size:14px}
.u-card{background:#fff;border:1px solid var(--l);border-radius:20px;padding:24px;min-width:0}
.u-card h2{font-size:18px;font-weight:700;margin-bottom:14px}
.u-text{font-size:15px;line-height:1.75;color:#44524d}
.u-specs{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.u-specs div{background:var(--s);border-radius:14px;padding:14px 16px}
.u-specs dt{font-size:12px;color:var(--m)}
.u-specs dd{font-size:15px;font-weight:700;margin-top:4px}
.u-steps{display:flex;flex-direction:column;gap:16px}
.u-step{display:flex;gap:14px}
.u-num{flex:0 0 32px;height:32px;border-radius:50%;background:var(--g);color:#fff;display:grid;place-items:center;font-size:13px;font-weight:700}
.u-step b{display:block;font-size:14px}
.u-step span.d{display:block;font-size:13px;line-height:1.6;color:var(--m);margin-top:2px}
.u-price{font-size:32px;font-weight:700;line-height:1.2}
.u-muted{font-size:12px;color:var(--m)}
.u-label{font-size:13px;font-weight:700;margin:20px 0 8px!important}
.u-tabs{display:grid;grid-template-columns:1fr 1fr;gap:4px;background:var(--s);border-radius:12px;padding:4px;margin-top:18px}
.u-tabs button{border:0;background:transparent;border-radius:9px;padding:10px;font-size:13px;font-weight:600;color:var(--m);cursor:pointer}
.u-tabs button.on{background:var(--g);color:#fff}
.u-schemes{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.u-schemes button{border:1px solid var(--l);background:#fff;border-radius:12px;padding:10px 6px;font-size:12px;font-weight:600;line-height:1.35;cursor:pointer}
.u-schemes button.on{border-color:var(--g);background:var(--s);box-shadow:inset 0 0 0 1px var(--g);color:var(--g)}
.u-sum{border:1px solid var(--l);border-radius:14px;margin-top:10px;padding:4px 16px}
.u-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--l);font-size:13px}
.u-row:last-child{border-bottom:0}
.u-row strong{white-space:nowrap}
.u-form{border-top:1px solid var(--l);margin-top:22px;padding-top:4px}
.u-field{display:block;margin-top:14px;font-size:13px;font-weight:600}
.u-field input,.u-field textarea{display:block;width:100%;margin-top:6px;border:1px solid var(--l);border-radius:12px;padding:11px 14px;font-size:14px;font-weight:400;background:#fff;outline:0}
.u-field input:focus,.u-field textarea:focus{border-color:var(--g);box-shadow:0 0 0 3px rgba(23,63,55,.12)}
.u-mou{background:var(--s);border-radius:14px;padding:16px;margin-top:16px;font-size:13px}
.u-mou ul{list-style:disc;padding-left:18px;margin-top:8px;line-height:1.6;color:#44524d}
.u-shares{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px;text-align:center}
.u-shares div{background:#fff;border-radius:10px;padding:8px}
.u-shares b{display:block;font-size:15px;color:var(--g)}
.u-check{display:flex;gap:10px;align-items:flex-start;margin-top:14px;cursor:pointer;line-height:1.5}
.u-check input{width:16px;height:16px;margin-top:2px;flex:0 0 16px;accent-color:var(--g)}
.u-sighead{display:flex;justify-content:space-between;align-items:center;margin:14px 0 8px}
.u-toggle{display:flex;gap:2px;background:#fff;border-radius:99px;padding:3px}
.u-toggle button{border:0;background:transparent;border-radius:99px;padding:5px 12px;font-size:12px;cursor:pointer}
.u-toggle button.on{background:var(--g);color:#fff}
.u-pad{display:block;width:100%;height:140px;background:#fff;border:1px dashed #a9bab3;border-radius:12px;cursor:crosshair;touch-action:none}
.u-file{display:block;width:100%;background:#fff;border-radius:12px;padding:10px;font-size:12px}
.u-link{border:0;background:none;color:var(--g);font-size:12px;font-weight:700;cursor:pointer;padding:0}
.u-btn{display:block;width:100%;text-align:center;border:1px solid var(--g);background:var(--g);color:#fff;border-radius:12px;padding:14px;font-size:14px;font-weight:700;cursor:pointer;margin-top:12px}
.u-btn:hover{opacity:.92}
.u-btn:disabled{opacity:.4;cursor:not-allowed}
.u-btn.ghost{background:#fff;color:var(--g)}
.u-fee{display:flex;justify-content:space-between;align-items:center;margin-top:18px;font-size:14px}
@media(max-width:480px){.u-card{padding:18px}.u-schemes{grid-template-columns:1fr}}
</style>

<div class="u" x-data="unitPage({{ \Illuminate\Support\Js::from($config) }})">
  <a href="{{ route('home') }}#siteplan" class="u-back">← Kembali ke siteplan</a>

  <div class="u-head">
    <div>
      <h1 class="font-display">{{ $villa->name }}</h1>
      <p class="u-sub">{{ implode(' · ', array_filter(['Unit '.$villa->code, $t?->subtitle, $villa->view])) }}</p>
    </div>
    <span class="u-status {{ $available ? '' : 'off' }}"><i></i>{{ $available ? 'Unit tersedia' : 'Sedang dipesan / terjual' }}</span>
  </div>

  @if ($errors->any())
    <div role="alert" class="u-alert">
      <b>Periksa kembali data pemesanan:</b>
      <ul>
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="u-grid">
    <div class="u-col">
      @if($t?->cover_path)
        <img class="u-photo" src="{{ asset('storage/'.$t->cover_path) }}" alt="Visualisasi {{ $t->name }}">
      @else
        <div class="u-photo">Visualisasi tipe vila</div>
      @endif

      @if($t?->description)
        <section class="u-card">
          <h2>Tentang unit ini</h2>
          <p class="u-text">{{ $t->description }}</p>
        </section>
      @endif

      @if(!empty($t?->specs))
        <section class="u-card">
          <h2>Spesifikasi</h2>
          <dl class="u-specs">
            @foreach($t->specs as [$k, $v])
              <div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>
            @endforeach
          </dl>
        </section>
      @endif

      <section class="u-card">
        <h2>Jaminan & alur aman</h2>
        <div class="u-steps">
          <div class="u-step"><span class="u-num">1</span><div><b>Hold {{ $holdHours }} jam</b><span class="d">Unit dikunci sementara saat pesanan dibuat sebelum booking fee dibayar.</span></div></div>
          <div class="u-step"><span class="u-num">2</span><div><b>Dokumen resmi</b><span class="d">Kuitansi booking fee dan PPJB notaris sesuai struktur transaksi.</span></div></div>
          <div class="u-step"><span class="u-num">3</span><div><b>Alur terpisah</b><span class="d">Beli Villa dan Bagi Hasil diproses terpisah di panel admin.</span></div></div>
        </div>
      </section>
    </div>

    <aside class="u-card">
      <p class="u-muted">Harga dasar · Leasehold 20 tahun</p>
      <p class="u-price font-display">{{ $m($villa->price()) }}</p>

      @if(! $available)
        <p class="u-label">Unit ini tidak tersedia</p>
        <p class="u-muted">Unit sedang dalam proses pemesanan atau sudah terjual.</p>
        <a href="{{ route('home') }}#siteplan" class="u-btn">Lihat unit tersedia</a>
      @else
        <div class="u-tabs">
          <button type="button" @click="setMode('buy')" :class="{ on: mode === 'buy' }">Beli Villa</button>
          <button type="button" @click="setMode('revenue_share')" :class="{ on: mode === 'revenue_share' }">Ikut Bagi Hasil</button>
        </div>
        <p class="u-muted" style="margin-top:10px" x-text="mode === 'buy'
          ? 'Kepemilikan unit leasehold 20 tahun dengan PPJB notaris.'
          : 'Harga sama dengan Beli Villa. Unit dikelola untuk disewakan, keuntungan bersihnya dibagi.'"></p>

        <p class="u-label">Skema pembayaran</p>
        <div class="u-schemes">
          @foreach(\App\Enums\Scheme::cases() as $sc)
            <button type="button" @click="scheme = '{{ $sc->value }}'" :class="{ on: scheme === '{{ $sc->value }}' }">{{ $sc->label() }}</button>
          @endforeach
        </div>

        <template x-if="plans[scheme]">
          <div class="u-sum">
            <div class="u-row">
              <span>Total pembayaran <span x-show="plans[scheme].markup > 0" x-text="`(+${plans[scheme].markup}%)`"></span></span>
              <strong style="font-size:18px" x-text="rupiah(plans[scheme].total)"></strong>
            </div>
            <template x-for="r in plans[scheme].rows" :key="r.label">
              <div class="u-row">
                <div><div x-text="r.label"></div><div class="u-muted" x-text="r.when"></div></div>
                <strong x-text="rupiah(r.amount)"></strong>
              </div>
            </template>
          </div>
        </template>

        @auth
          <form method="post" action="{{ route('booking.store', $villa) }}" enctype="multipart/form-data" class="u-form" @submit="onSubmit($event)">
            @csrf
            <input type="hidden" name="ownership_mode" :value="mode">
            <input type="hidden" name="scheme" :value="scheme">

            <p class="u-label">Data pemesan</p>
            <p class="u-muted">{{ auth()->user()->email }}</p>

            <label class="u-field">Nama lengkap
              <input name="buyer_name" value="{{ old('buyer_name', auth()->user()->name) }}" required autocomplete="name">
            </label>
            <label class="u-field">Nomor WhatsApp
              <input name="buyer_phone" type="tel" value="{{ old('buyer_phone', auth()->user()->phone) }}" required autocomplete="tel" placeholder="0812…">
            </label>

            {{-- Hanya aktif & terkirim saat mode = revenue_share --}}
            <div class="u-mou" x-show="mode === 'revenue_share'" x-cloak>
              <input type="hidden" name="signature_source" :value="sigSource" :disabled="mode !== 'revenue_share'">
              <input type="hidden" name="signature_canvas" x-ref="sigInput" value="{{ old('signature_canvas') }}" :disabled="mode !== 'revenue_share'">

              <b>Surat Kerja Sama Bagi Hasil ({{ $villa->code }})</b>
              <ul>
                <li>Skema kepemilikan leasehold 20 tahun dengan pengelolaan sewa unit.</li>
                <li>Bagi hasil dari pendapatan bersih (net profit) setelah biaya operasional, pengelolaan, pajak, komisi platform, dan pengeluaran terkait.</li>
                <li>Bagi hasil diterima setelah seluruh pembayaran lunas dan unit mulai disewakan, mengikuti realisasi sewa.</li>
                <li>Mekanisme pelaporan dan pembayaran diatur dalam perjanjian kerja sama.</li>
              </ul>
              <p style="margin-top:12px"><b>Porsi Investor (Anda) / Operator</b></p>
              <div class="u-shares">
                <div><b>70/30</b><span class="u-muted">Th 1–5</span></div>
                <div><b>65/35</b><span class="u-muted">Th 6–10</span></div>
                <div><b>60/40</b><span class="u-muted">Th 11–20</span></div>
              </div>

              <label class="u-check">
                <input type="checkbox" name="agreement_accepted" value="1" x-model="agreed" :disabled="mode !== 'revenue_share'">
                <span>Saya menyetujui surat kerja sama dan ketentuan bagi hasil vila.</span>
              </label>

              <div class="u-sighead">
                <b>Tanda tangan</b>
                <div class="u-toggle">
                  <button type="button" @click="sigSource = 'draw'" :class="{ on: sigSource === 'draw' }">Gambar</button>
                  <button type="button" @click="sigSource = 'upload'" :class="{ on: sigSource === 'upload' }">Upload</button>
                </div>
              </div>
              <div x-show="sigSource === 'draw'">
                <canvas x-ref="pad" class="u-pad"
                        @pointerdown="startDraw($event)" @pointermove="moveDraw($event)"
                        @pointerup="stopDraw()" @pointerleave="stopDraw()" @pointercancel="stopDraw()"></canvas>
                <button type="button" class="u-link" @click="clearPad()">Bersihkan</button>
              </div>
              <div x-show="sigSource === 'upload'" x-cloak>
                <input type="file" name="signature_file" x-ref="sigFile" class="u-file" accept="image/png,image/jpeg,image/webp" :disabled="mode !== 'revenue_share' || sigSource !== 'upload'">
              </div>
            </div>

            <label class="u-field">Catatan (opsional)
              <textarea name="buyer_notes" rows="2">{{ old('buyer_notes') }}</textarea>
            </label>

            <div class="u-fee"><span>Booking fee</span><b>{{ $m($fee) }}</b></div>
            <button type="submit" class="u-btn" :disabled="mode === 'revenue_share' && !agreed"
                    x-text="mode === 'revenue_share' ? 'Setujui & Pesan Sekarang' : 'Pesan Unit Sekarang'">Pesan Unit Sekarang</button>
            <p class="u-muted" style="text-align:center;margin-top:10px">Unit ditahan {{ $holdHours }} jam hingga booking fee dibayar.</p>
          </form>
        @else
          <a href="{{ route('login') }}" class="u-btn">Masuk dengan Google untuk memesan</a>
        @endauth
      @endif

      @if($wa)
        <a href="{{ $wa }}?text={{ rawurlencode('Halo Lanskap Resort, saya ingin bertanya tentang unit '.$villa->name.' ('.$villa->code.')') }}"
           target="_blank" rel="noopener" class="u-btn ghost">Tanya via WhatsApp ↗</a>
      @endif
    </aside>
  </div>
</div>

<script>
function unitPage(cfg) {
  return {
    mode: cfg.initialMode || 'buy',
    scheme: cfg.initialScheme || 'cash',
    sigSource: cfg.initialSigSource || 'draw',
    agreed: !!cfg.agreed,
    plans: cfg.plans || {},
    drawing: false,
    hasStroke: false,

    init() {
      const redraw = () => this.$nextTick(() => requestAnimationFrame(() => this.setupCanvas()));
      this.hasStroke = !!this.$refs.sigInput?.value;
      this.$watch('mode', redraw);
      this.$watch('sigSource', redraw);
      redraw();
    },

    setMode(newMode) {
      this.mode = newMode;
      if (newMode === 'buy') {
        this.agreed = false;
      }
    },

    onSubmit(e) {
      if (this.mode === 'revenue_share') {
        if (!this.agreed) {
          e.preventDefault();
          alert('Centang persetujuan surat kerja sama terlebih dahulu.');
          return;
        }
        if (this.sigSource === 'draw' && !this.hasStroke) {
          e.preventDefault();
          alert('Silakan gambar tanda tangan terlebih dahulu.');
          return;
        }
        if (this.sigSource === 'upload' && (!this.$refs.sigFile || !this.$refs.sigFile.files.length)) {
          e.preventDefault();
          alert('Silakan pilih file gambar tanda tangan terlebih dahulu.');
          return;
        }
      }
    },

    rupiah(n) {
      return 'Rp ' + Number(n).toLocaleString('id-ID');
    },

    setupCanvas() {
      const canvas = this.$refs.pad;
      if (!canvas) return;
      const rect = canvas.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      const dpr = window.devicePixelRatio || 1;
      const snapshot = this.hasStroke ? this.$refs.sigInput.value : null;
      canvas.width = Math.round(rect.width * dpr);
      canvas.height = Math.round(rect.height * dpr);
      const ctx = canvas.getContext('2d');
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.lineWidth = 2.4;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.strokeStyle = '#0f2e22';
      if (snapshot) {
        const img = new Image();
        img.onload = () => ctx.drawImage(img, 0, 0, rect.width, rect.height);
        img.src = snapshot;
      }
    },

    pt(e) {
      const rect = this.$refs.pad.getBoundingClientRect();
      return { x: e.clientX - rect.left, y: e.clientY - rect.top };
    },

    startDraw(e) {
      const canvas = this.$refs.pad;
      canvas.setPointerCapture?.(e.pointerId);
      const ctx = canvas.getContext('2d');
      const p = this.pt(e);
      ctx.beginPath();
      ctx.moveTo(p.x, p.y);
      this.drawing = true;
    },

    moveDraw(e) {
      if (!this.drawing) return;
      const ctx = this.$refs.pad.getContext('2d');
      const p = this.pt(e);
      ctx.lineTo(p.x, p.y);
      ctx.stroke();
      this.hasStroke = true;
    },

    stopDraw() {
      if (!this.drawing) return;
      this.drawing = false;
      if (this.hasStroke) this.$refs.sigInput.value = this.$refs.pad.toDataURL('image/png');
    },

    clearPad() {
      const canvas = this.$refs.pad;
      canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
      this.hasStroke = false;
      this.$refs.sigInput.value = '';
    },
  };
}
</script>
@endsection