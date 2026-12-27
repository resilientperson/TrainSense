<x-layouts.guest title="Asisten Pelatih Pribadi Berbasis AI">
@push('styles')
<style>
  .hero-land { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr); gap: 32px; align-items: center; padding: 20px 0 40px; }
  .hero-land h1 { font-size: 40px; line-height: 1.15; letter-spacing: -0.03em; margin: 12px 0 16px; }
  .hero-land p.lead { font-size: 16px; color: var(--muted); max-width: 540px; margin-bottom: 24px; }
  .hero-cta { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
  .preview-card { display: flex; flex-direction: column; gap: 16px; transition: background .3s ease, border-color .3s ease; }
  .preview-card.tone-warn { background: linear-gradient(155deg, #FFFFFF 55%, #FFFBF3 100%); border-color: #F3DDB8; }
  .preview-card.tone-safe { background: linear-gradient(155deg, #FFFFFF 55%, #F2FAF8 100%); border-color: #CDE7E2; }
  .preview-card.tone-primary { background: linear-gradient(155deg, #FFFFFF 55%, #F2F5FC 100%); border-color: #C7D2E6; }
  .preview-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
  .preview-tabs button {
    font: inherit; font-size: 12px; font-weight: 500; padding: 5px 11px; border-radius: 99px;
    border: 1px solid var(--border); background: var(--card); color: var(--muted); cursor: pointer;
    transition: all .15s ease;
  }
  .preview-tabs button:hover { color: var(--text); border-color: #C7D2E6; }
  .preview-tabs button[aria-pressed="true"] {
    background: var(--primary); color: #FFFFFF; border-color: var(--primary); font-weight: 600;
  }
  .preview-body { display: flex; align-items: center; gap: 20px; }
  .preview-info { display: flex; flex-direction: column; gap: 10px; flex: 1; min-width: 0; }
  .reco-mini { background: #FFFBF3; border: 1px solid #F3DDB8; border-radius: 10px; padding: 12px 14px; font-size: 13px; line-height: 1.6; transition: background .25s, border-color .25s; }
  .reco-mini.safe { background: #F3FAF8; border-color: #CDE7E2; }
  .reco-mini.primary { background: #F3F6FC; border-color: #C7D2E6; }
  .mini-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; border-top: 1px solid var(--border); padding-top: 14px; }
  .mini-stats span { display: block; font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; }
  .mini-stats b { font-size: 17px; }
  @media (max-width: 520px) { .preview-body { flex-direction: column; text-align: center; } .preview-info { align-items: center; } }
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
          <a class="btn btn-primary" href="{{ route('register') }}">Buat Akun Baru</a>
          <a class="btn btn-ghost" href="{{ route('login') }}">Masuk</a>
        @endauth
      </div>
    </div>

    <div class="card preview-card tone-warn reveal" id="landPreviewCard" style="animation-delay:.08s">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <span class="card-title">Coba Simulasi Cepat</span>
        <div class="preview-tabs" role="group" aria-label="Pilih contoh kondisi latihan">
          <button type="button" data-demo-case="heavy" aria-pressed="true">Habis Lari Berat</button>
          <button type="button" data-demo-case="rest" aria-pressed="false">Istirahat 2 Hari</button>
          <button type="button" data-demo-case="light" aria-pressed="false">Minggu Ringan</button>
        </div>
      </div>

      <div class="preview-body">
        <div class="ring-wrap" style="width:120px;height:120px">
          <svg class="ring-svg" style="width:120px;height:120px" viewBox="0 0 136 136" aria-hidden="true">
            <circle class="ring-bg" cx="68" cy="68" r="56" />
            <circle
              class="ring-fg"
              id="landRing"
              cx="68"
              cy="68"
              r="56"
              stroke="#B45309"
              stroke-dasharray="351.86"
              stroke-dashoffset="179.8"
            />
          </svg>
          <div class="ring-center mono">
            <b id="landScore" style="font-size:30px">48.9</b>
            <span>dari 100</span>
          </div>
        </div>
        <div class="preview-info">
          <span class="badge badge-warn" id="landBadge">ZONA EASY</span>
          <div class="reco-mini" id="landReco">
            Pasca sesi Lari terakhir, beban 7 hari cukup padat (1.560 poin). Besok lakukan pemulihan aktif 25–30 menit dengan usaha ringan.
          </div>
        </div>
      </div>

      <div class="mini-stats">
        <div><span>Beban 7 Hari</span><b class="mono" id="landLoad">1.560</b></div>
        <div><span>Rasio Beban</span><b class="mono" id="landAcwr" style="color:var(--safe)">1.28</b></div>
        <div><span>Kelelahan</span><b class="mono" id="landFat">7.0/10</b></div>
      </div>
    </div>
  </section>

  <section style="margin-top:32px" class="reveal" style="animation-delay:.12s">
    <span class="eyebrow">Tiga Pilar TrainSense</span>
    <h2 style="font-size:22px;margin-top:4px">Dirancang khusus untuk atlet &amp; pegiat olahraga mandiri</h2>
    <div class="features">
      <article class="card card-interactive feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
        </div>
        <h3>Pelacakan Multi-Olahraga</h3>
        <p>Cukup masukkan lama latihan dan seberapa berat rasanya (skala 1–10), TrainSense otomatis menyamakan beban lari, gym, sepeda, renang, dan futsal ke satu angka yang mudah dipantau.</p>
      </article>
      <article class="card card-interactive feat">
        <div class="feat-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h3>Pantau Lonjakan Beban Lebih Awal</h3>
        <p>Membandingkan beban latihanmu minggu ini dengan kebiasaan 4 minggu terakhir agar lonjakan beban terpantau lebih awal sebelum tubuh kelelahan.</p>
      </article>
      <article class="card card-interactive feat">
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
@push('scripts')
<script>
  (() => {
    const CASES = {
      heavy: {
        score: 48.9, tone: 'warn', stroke: '#B45309', badgeCls: 'badge-warn', badge: 'ZONA EASY',
        load: '1.560', acwr: '1.28', fat: '7.0/10', recoCls: '',
        reco: 'Pasca sesi Lari terakhir, beban 7 hari cukup padat (1.560 poin). Besok lakukan pemulihan aktif 25–30 menit dengan usaha ringan.',
      },
      rest: {
        score: 74.2, tone: 'safe', stroke: '#0F766E', badgeCls: 'badge-safe', badge: 'ZONA NORMAL',
        load: '1.200', acwr: '1.02', fat: '4.0/10', recoCls: 'safe',
        reco: 'Kondisi tubuh stabil setelah istirahat (1.200 poin). Cocok untuk sesi latihan normal 45–60 menit dengan usaha sedang.',
      },
      light: {
        score: 86.5, tone: 'primary', stroke: '#1E3A8A', badgeCls: 'badge-primary', badge: 'ZONA INTENSIF',
        load: '900', acwr: '0.85', fat: '2.5/10', recoCls: 'primary',
        reco: 'Kesiapan tubuh tinggi (900 poin). Cocok untuk sesi interval atau latihan intensif selama beban mingguan tetap terkendali.',
      },
    };
    const CIRC = 351.86;
    const card = document.getElementById('landPreviewCard');
    const ring = document.getElementById('landRing');
    const scoreEl = document.getElementById('landScore');
    const badgeEl = document.getElementById('landBadge');
    const recoEl = document.getElementById('landReco');
    const loadEl = document.getElementById('landLoad');
    const acwrEl = document.getElementById('landAcwr');
    const fatEl = document.getElementById('landFat');
    const btns = document.querySelectorAll('[data-demo-case]');
    if (!card || !ring || !btns.length) return;

    function apply(key) {
      const c = CASES[key];
      if (!c) return;
      card.className = 'card preview-card tone-' + c.tone;
      ring.setAttribute('stroke', c.stroke);
      ring.style.strokeDashoffset = (CIRC * (1 - c.score / 100)).toFixed(2);
      scoreEl.textContent = c.score.toFixed(1);
      badgeEl.className = 'badge ' + c.badgeCls;
      badgeEl.textContent = c.badge;
      recoEl.className = 'reco-mini' + (c.recoCls ? ' ' + c.recoCls : '');
      recoEl.textContent = c.reco;
      loadEl.textContent = c.load;
      acwrEl.textContent = c.acwr;
      fatEl.textContent = c.fat;
    }

    btns.forEach((btn) => {
      btn.addEventListener('click', () => {
        btns.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        apply(btn.dataset.demoCase);
      });
    });
  })();
</script>
@endpush
</x-layouts.guest>
