<x-layouts.guest title="Asisten Pelatih Pribadi Berbasis AI">
@push('styles')
<style>
  .hero-land { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr); gap: 32px; align-items: center; padding: 20px 0 40px; }
  .hero-land h1 { font-size: 40px; line-height: 1.15; letter-spacing: -0.03em; margin: 12px 0 16px; }
  .hero-land p.lead { font-size: 16px; color: var(--muted); max-width: 540px; margin-bottom: 24px; }
  .hero-cta { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
  .preview-card { display: flex; flex-direction: column; gap: 18px; }
  .preview-score { display: flex; align-items: baseline; gap: 8px; }
  .preview-score b { font-size: 52px; line-height: 1; letter-spacing: -0.03em; }
  .preview-score span { font-size: 18px; color: var(--muted); }
  .meter { height: 6px; background: var(--bg); border-radius: 99px; overflow: hidden; }
  .meter i { display: block; height: 100%; width: 48.9%; background: var(--warn); border-radius: 99px; }
  .reco-mini { background: #FFFBF3; border: 1px solid #F3DDB8; border-radius: 10px; padding: 14px; font-size: 13px; line-height: 1.6; }
  .mini-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; border-top: 1px solid var(--border); padding-top: 16px; }
  .mini-stats span { display: block; font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; }
  .mini-stats b { font-size: 18px; }
  .features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 16px; }
  .feat { display: flex; flex-direction: column; gap: 10px; }
  .feat-icon { width: 40px; height: 40px; border-radius: 10px; background: #EEF2FA; color: var(--primary); display: grid; place-items: center; }
  .feat-icon svg { width: 20px; height: 20px; }
  .feat h3 { font-size: 16px; font-weight: 600; }
  .feat p { font-size: 13px; color: var(--muted); line-height: 1.6; }
  .steps-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 16px; }
  .step-num { font-size: 12px; font-weight: 600; color: var(--primary); }
  footer.land-foot { border-top: 1px solid var(--border); padding: 24px; text-align: center; color: var(--muted); font-size: 13px; margin-top: 40px; }
  @media (max-width: 900px) {
    .hero-land { grid-template-columns: 1fr; }
    .hero-land h1 { font-size: 30px; }
    .features, .steps-grid { grid-template-columns: 1fr; }
  }
</style>
@endpush

<div class="container">
  <section class="hero-land reveal">
    <div>
      <span class="badge badge-primary">FUZZY TSUKAMOTO · ACWR · SESSION-RPE</span>
      <h1>Asisten Pelatih AI untuk Latihan Terukur &amp; Bebas Cedera.</h1>
      <p class="lead">
        TrainSense menyamakan beban latihan multi-olahraga (Lari, Gym, Sepeda, Renang, Futsal), memantau rasio risiko cedera <strong>ACWR</strong>, dan menghitung skor kesiapan tubuh secara transparan dengan <strong>27 aturan Fuzzy Tsukamoto</strong>.
      </p>
      <div class="hero-cta">
        @auth
          <a class="btn btn-primary" href="{{ auth()->user()->onboarding_completed ? route('dashboard') : route('onboarding.show') }}">Buka Dashboard AI</a>
        @else
          <form method="POST" action="{{ route('login.demo') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Coba Akun Demo (Raka Pratama)</button>
          </form>
          <a class="btn btn-ghost" href="{{ route('register') }}">Buat Akun Baru</a>
        @endauth
      </div>
    </div>

    <div class="card preview-card reveal" style="animation-delay:.08s">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
        <span class="card-title">Contoh Analisis Harian</span>
        <span class="badge badge-warn">ZONA EASY</span>
      </div>
      <div class="preview-score mono">
        <b>48.9</b><span>/ 100</span>
      </div>
      <div class="meter" role="presentation"><i></i></div>
      <div class="reco-mini">
        Beban 7 hari cukup padat (<span class="mono">1.560 AU</span>). Lakukan pemulihan aktif <span class="mono">25–30</span> menit seperti jalan santai atau stretching dengan usaha ringan (RPE maks <span class="mono">4</span>).
      </div>
      <div class="mini-stats">
        <div><span>Beban 7 Hari</span><b class="mono">1.560 AU</b></div>
        <div><span>ACWR</span><b class="mono" style="color:var(--safe)">1.28</b></div>
        <div><span>Kelelahan</span><b class="mono">7.0/10</b></div>
      </div>
    </div>
  </section>

  <section style="margin-top:32px" class="reveal" style="animation-delay:.12s">
    <span class="eyebrow">Tiga Pilar TrainSense</span>
    <h2 style="font-size:22px;margin-top:4px">Dirancang khusus untuk atlet &amp; pegiat olahraga mandiri</h2>
    <div class="features">
      <article class="card feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
        </div>
        <h3>Pelacakan Multi-Olahraga</h3>
        <p>Mengonversi durasi dan RPE (1–10) menjadi satuan beban <strong>Arbitrary Units (AU)</strong> agar sesi lari, gym, sepeda, renang, dan futsal bisa dibandingkan secara adil.</p>
      </article>
      <article class="card feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h3>Deteksi Risiko Cedera (ACWR)</h3>
        <p>Membandingkan beban akut 7 hari terhadap rata-rata kronis 28 hari. Zona aman <span class="mono">0.80–1.30</span> dijaga dengan aturan pengaman otomatis saat terjadi lonjakan beban.</p>
      </article>
      <article class="card feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20h18M6 16l4-6 4 3 5-8"/></svg>
        </div>
        <h3>Fuzzy Tsukamoto Transparan</h3>
        <p>Bukan kotak hitam. Setiap skor kesiapan dilengkapi visualisasi kurva fuzzifikasi, 27 aturan IF–THEN aktif, serta simulator <em>What-If</em> secara real-time.</p>
      </article>
    </div>
  </section>

  <section style="margin-top:48px" class="reveal">
    <span class="eyebrow">Cara Kerja</span>
    <h2 style="font-size:22px;margin-top:4px">Mulai dalam 3 langkah sederhana</h2>
    <div class="steps-grid">
      <div class="card">
        <span class="step-num mono">01 · PROFIL AWAL</span>
        <h3 style="margin:6px 0">Pilih Level Kebugaran</h3>
        <p class="muted">Tentukan level (Pemula, Menengah, atau Lanjut) agar sistem menyesuaikan rentang beban normal mingguanmu secara otomatis.</p>
      </div>
      <div class="card">
        <span class="step-num mono">02 · CATAT SESI</span>
        <h3 style="margin:6px 0">Input Durasi, RPE &amp; Tidur</h3>
        <p class="muted">Catat latihan dalam hitungan detik sambil melihat pratinjau beban sesi dan estimasi ACWR secara langsung.</p>
      </div>
      <div class="card">
        <span class="step-num mono">03 · REKOMENDASI AI</span>
        <h3 style="margin:6px 0">Terima Resep Latihan Besok</h3>
        <p class="muted">Dapatkan skor kesiapan 0–100, zona latihan (Istirahat, Easy, Normal, Intensif), dan penjelasan hitung Fuzzy lengkap.</p>
      </div>
    </div>
  </section>
</div>

<footer class="land-foot">
  TrainSense · Sistem Pelacakan Latihan &amp; Rekomendasi Beban Adaptif Berbasis Fuzzy Tsukamoto
</footer>
</x-layouts.guest>
