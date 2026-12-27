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
      <span class="badge badge-primary">ASISTEN PELATIH PRIBADI BERBASIS AI</span>
      <h1>Asisten Pelatih AI untuk Membantu Memantau Beban Latihan.</h1>
      <p class="lead">
        TrainSense membantu kamu mencatat berbagai jenis olahraga (Lari, Gym, Sepeda, Renang, Futsal, dan lainnya), memantau keseimbangan beban mingguan, serta memberi saran latihan untuk besok secara otomatis.
      </p>
      <div class="hero-cta">
        @auth
          @if (auth()->user()->onboarding_completed)
            <a class="btn btn-primary" href="{{ route('dashboard') }}">Buka Dashboard AI</a>
          @else
            <a class="btn btn-primary" href="{{ route('onboarding.show') }}">Lanjutkan Pengaturan Awal</a>
          @endif
        @else
          @if (config('app.demo_login_enabled'))
            <form method="POST" action="{{ route('login.demo') }}">
              @csrf
              <button type="submit" class="btn btn-primary">Coba Akun Demo (Raka Pratama)</button>
            </form>
            <a class="btn btn-ghost" href="{{ route('register') }}">Buat Akun Baru</a>
          @else
            <a class="btn btn-primary" href="{{ route('register') }}">Buat Akun Baru</a>
            <a class="btn btn-ghost" href="{{ route('login') }}">Masuk</a>
          @endif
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
        Beban 7 hari cukup padat (<span class="mono">1.560</span> poin). Besok lakukan pemulihan aktif <span class="mono">25–30</span> menit seperti jalan santai atau stretching dengan usaha ringan.
      </div>
      <div class="mini-stats">
        <div><span>Beban 7 Hari</span><b class="mono">1.560</b></div>
        <div><span>Rasio Aman</span><b class="mono" style="color:var(--safe)">1.28</b></div>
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
        <p>Cukup masukkan lama latihan dan seberapa berat rasanya (skala 1–10), TrainSense otomatis menyamakan beban lari, gym, sepeda, renang, dan futsal ke satu angka yang mudah dipantau.</p>
      </article>
      <article class="card feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h3>Pantau Lonjakan Beban Lebih Awal</h3>
        <p>Membandingkan beban latihanmu minggu ini dengan kebiasaan 4 minggu terakhir agar lonjakan beban terpantau lebih awal sebelum tubuh kelelahan.</p>
      </article>
      <article class="card feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20h18M6 16l4-6 4 3 5-8"/></svg>
        </div>
        <h3>Saran Jelas &amp; Bisa Disimulasikan</h3>
        <p>Bukan sekadar angka. Kamu bisa melihat alasan di balik skor kesiapan tubuhmu dan mencoba simulasi rencana latihan besok sebelum benar-benar melakukannya.</p>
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
        <p class="muted">Tentukan level (Pemula, Menengah, atau Lanjut) agar sistem menyesuaikan batas beban mingguan yang pas untuk tubuhmu.</p>
      </div>
      <div class="card">
        <span class="step-num mono">02 · CATAT SESI</span>
        <h3 style="margin:6px 0">Catat Durasi, Intensitas &amp; Tidur</h3>
        <p class="muted">Catat latihan dalam hitungan detik sambil melihat perkiraan beban latihan dan tingkat keamanannya secara langsung.</p>
      </div>
      <div class="card">
        <span class="step-num mono">03 · REKOMENDASI AI</span>
        <h3 style="margin:6px 0">Terima Saran Latihan Besok</h3>
        <p class="muted">Dapatkan skor kesiapan 0–100, zona latihan (Istirahat, Easy, Normal, Intensif), dan panduan pemulihan yang mudah dipahami.</p>
      </div>
    </div>
  </section>
</div>

<footer class="land-foot">
  <p>TrainSense · Asisten Pelatih Pribadi untuk Membantu Memantau Beban Latihan</p>
  <p style="margin-top:6px;font-size:12px">Catatan: TrainSense <strong>bukan saran medis</strong>. Rasio beban (ACWR) adalah indikator pemantauan beban relatif dan memiliki keterbatasan (memerlukan riwayat konsisten minimal 21 hari serta tidak menggantikan evaluasi tenaga medis).</p>
</footer>
</x-layouts.guest>
