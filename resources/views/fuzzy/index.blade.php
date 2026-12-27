<x-layouts.app title="Analisis & Simulasi Latihan">
@push('styles')
<style>
  .step { font-size: 12px; font-weight: 600; color: var(--primary); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 2px; }
  .split { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 16px; align-items: stretch; }

  .scenarios { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 8px; }
  .scenarios button { font: inherit; font-size: 13px; font-weight: 500; padding: 6px 12px; border-radius: 99px; border: 1px solid var(--border); background: var(--card); color: var(--muted); cursor: pointer; }
  .scenarios button:hover { color: var(--text); border-color: #C7D2E6; }
  .scenarios button[aria-pressed="true"] { color: var(--primary); background: #EEF2FA; border-color: var(--primary); }
  .sliders { display: flex; flex-direction: column; }
  .slider { display: flex; flex-direction: column; gap: 8px; padding: 18px 0; border-bottom: 1px solid var(--border); }
  .slider:last-child { border-bottom: none; padding-bottom: 0; }
  .slider-top { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
  .slider label { font-weight: 600; }
  .slider-val { display: flex; align-items: baseline; gap: 6px; }
  .slider-val b { font-size: 18px; font-weight: 600; }
  .slider-val span { font-size: 12px; color: var(--muted); }
  input[type="range"] { width: 100%; accent-color: var(--primary); height: 24px; }
  .ticks { display: flex; justify-content: space-between; font-size: 11px; color: var(--muted); }

  .result { display: flex; flex-direction: column; gap: 20px; }
  .score { display: flex; align-items: baseline; gap: 8px; }
  .score b { font-size: 56px; font-weight: 600; letter-spacing: -0.03em; line-height: 1; }
  .score span { font-size: 18px; color: var(--muted); }
  .result-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
  .delta { font-size: 13px; color: var(--muted); }
  .delta b { font-weight: 600; }
  .delta .up { color: var(--safe); } .delta .down { color: var(--danger); }
  .zone-track { position: relative; display: flex; height: 8px; border-radius: 99px; overflow: visible; }
  .zone-track span { height: 100%; }
  .zone-track span:first-child { border-radius: 99px 0 0 99px; }
  .zone-track span:nth-child(4) { border-radius: 0 99px 99px 0; }
  .zone-track i { position: absolute; top: 50%; width: 16px; height: 16px; border-radius: 50%; background: var(--card); border: 3px solid var(--text); transform: translate(-50%, -50%); transition: left .3s ease; }
  .zone-track .ghost { width: 2px; height: 16px; border: none; border-radius: 0; background: var(--muted); opacity: .6; }
  .zone-labels { display: grid; grid-template-columns: 35fr 25fr 20fr 20fr; font-size: 11px; color: var(--muted); }
  .note { font-size: 13px; line-height: 1.6; padding: 14px; border-radius: 10px; background: #F8FAFC; border: 1px solid var(--border); text-wrap: pretty; }
  .note strong { display: block; color: var(--text); font-size: 14px; margin-bottom: 4px; }
  .note.warn { background: #FFFBF3; border-color: #F3DDB8; }
  .note.danger { background: #FDF5F5; border-color: #F0CFCF; }
  .note.safe { background: #F3FAF8; border-color: #CDE7E2; }
  .kv { list-style: none; display: flex; flex-direction: column; border-top: 1px solid var(--border); }
  .kv li { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
  .kv li:last-child { border-bottom: none; padding-bottom: 0; }
  .kv span { color: var(--muted); }
  .kv b { font-weight: 600; }

  .mf-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
  .mf { border: 1px solid var(--border); border-radius: 10px; padding: 16px; display: flex; flex-direction: column; gap: 12px; min-width: 0; }
  .mf h3 { font-size: 14px; font-weight: 600; display: flex; justify-content: space-between; gap: 8px; }
  .mf h3 .mono { color: var(--primary); }
  .mf svg { width: 100%; height: auto; display: block; overflow: visible; }
  .degrees { list-style: none; display: flex; flex-direction: column; gap: 6px; }
  .degrees li { display: grid; grid-template-columns: 10px 1fr 56px 44px; align-items: center; gap: 8px; font-size: 13px; }
  .degrees li.zero { color: var(--muted); }
  .degrees .sw { width: 10px; height: 10px; border-radius: 2px; }
  .degrees .bar { height: 6px; background: var(--bg); border-radius: 99px; overflow: hidden; }
  .degrees .bar i { display: block; height: 100%; border-radius: 99px; transition: width .3s ease; }
  .degrees .mono { text-align: right; font-weight: 500; }

  .matrices { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
  .matrix { display: flex; flex-direction: column; gap: 10px; min-width: 0; }
  .matrix-title { display: flex; justify-content: space-between; align-items: baseline; font-size: 13px; font-weight: 600; }
  .matrix-title .mono { font-weight: 500; color: var(--muted); font-size: 12px; }
  .matrix.dim .matrix-title { color: var(--muted); }
  .grid { display: grid; grid-template-columns: 56px repeat(3, minmax(0, 1fr)); gap: 4px; }
  .grid .h { font-size: 11px; color: var(--muted); display: flex; align-items: center; justify-content: center; text-align: center; line-height: 1.2; padding: 2px; }
  .grid .h.row { justify-content: flex-start; text-align: left; }
  .cell { aspect-ratio: 1.15 / 1; border-radius: 8px; border: 1px solid var(--border); display: flex; flex-direction: column; justify-content: space-between; padding: 6px 8px; background: var(--card); transition: background .25s, border-color .25s; min-width: 0; }
  .cell .out { font-size: 11px; font-weight: 600; color: var(--muted); letter-spacing: 0.02em; }
  .cell .a { font-size: 12px; color: var(--muted); align-self: flex-end; }
  .cell.on { border-color: var(--c); }
  .cell.on .out { color: var(--c); }
  .cell.on .a { color: var(--text); font-weight: 600; }
  .legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--muted); margin-top: 20px; }
  .legend span { display: inline-flex; align-items: center; gap: 6px; }
  .legend i { width: 10px; height: 10px; border-radius: 2px; }

  .table-wrap { margin: 20px -24px -24px; }
  tbody tr:last-child td { border-bottom: none; }
  .cond { color: var(--muted); }
  .cond b { color: var(--text); font-weight: 500; }

  .defuzz { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 24px; align-items: center; }
  .formula { border: 1px solid var(--border); border-radius: 10px; padding: 20px; background: #F8FAFC; display: flex; flex-direction: column; gap: 14px; }
  .frac { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 15px; }
  .frac .fr { display: inline-flex; flex-direction: column; align-items: center; }
  .frac .fr span:first-child { border-bottom: 1.5px solid var(--text); padding: 0 6px 4px; }
  .frac .fr span:last-child { padding: 4px 6px 0; }
  .frac .res { font-size: 22px; font-weight: 600; color: var(--primary); }
  .expanded { font-size: 12px; color: var(--muted); line-height: 1.7; word-break: break-word; }
  .defuzz svg { width: 100%; height: auto; display: block; overflow: visible; }
  #calcDetails[hidden] { display: none !important; }

  @media (max-width: 1100px) {
    .split, .defuzz { grid-template-columns: 1fr; }
    .mf-grid, .matrices { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
  }
  @media (max-width: 600px) {
    header.top .btn { width: 100%; }
    .score b { font-size: 48px; }
  }
</style>
@endpush

<div
  id="fuzzyApp"
  data-simulate-url="{{ route('fuzzy.simulate') }}"
  style="display:flex;flex-direction:column;gap:24px"
>
  <header class="top reveal">
    <div>
      <div class="crumb"><a href="{{ route('dashboard') }}">Dashboard AI</a><span aria-hidden="true">/</span><span>Analisis &amp; Simulasi</span></div>
      <h1>Analisis &amp; Simulasi Latihan</h1>
      <p>Lihat bagaimana skor kesiapan <span class="mono">{{ number_format($rec->readiness_score, 1) }}</span> diperoleh untuk level <strong>{{ $user->level }}</strong> ({{ number_format($levelRange[0], 0, ',', '.') }}–{{ number_format($levelRange[1], 0, ',', '.') }} poin/minggu), lalu coba simulasi rencana latihanmu.</p>
    </div>
    <button class="btn btn-ghost" type="button" id="resetBtn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
      Kembalikan ke Data Hari Ini
    </button>
  </header>

  <div class="split">
    <section class="card reveal" style="animation-delay:.05s" aria-labelledby="sim-title">
      <div class="card-head">
        <div>
          <p class="step">Simulasi Rencana</p>
          <h2 id="sim-title">Ubah kondisi, lihat kesiapan berubah</h2>
        </div>
      </div>
      <div class="scenarios" role="group" aria-label="Skenario cepat" id="scenarios"></div>
      <div class="sliders">
        <div class="slider">
          <div class="slider-top">
            <label for="inLoad">Beban Latihan 7 Hari</label>
            <div class="slider-val"><b class="mono" id="vLoad">{{ (int) $rec->acute_load_7d }}</b><span>poin</span></div>
          </div>
          <input type="range" id="inLoad" min="0" max="3000" step="10" value="{{ min(3000, (int) $rec->acute_load_7d) }}" aria-describedby="hLoad" />
          <div class="ticks mono" aria-hidden="true"><span>0</span><span>1.000</span><span>2.000</span><span>3.000</span></div>
          <span class="hint" id="hLoad">Total durasi × intensitas seluruh sesi dalam 7 hari terakhir.</span>
        </div>
        <div class="slider">
          <div class="slider-top">
            <label for="inAcwr">Rasio Lonjakan Beban</label>
            <div class="slider-val"><b class="mono" id="vAcwr">{{ number_format((float) $rec->acwr, 2) }}</b></div>
          </div>
          <input type="range" id="inAcwr" min="0.4" max="2" step="0.01" value="{{ min(2, max(0.4, (float) $rec->acwr)) }}" aria-describedby="hAcwr" />
          <div class="ticks mono" aria-hidden="true"><span>0.40</span><span>0.80</span><span>1.20</span><span>1.60</span><span>2.00</span></div>
          <span class="hint" id="hAcwr">Perbandingan beban minggu ini terhadap rata-rata 4 minggu terakhir. Batas aman 0.80–1.30.</span>
        </div>
        <div class="slider">
          <div class="slider-top">
            <label for="inFat">Tingkat Kelelahan</label>
            <div class="slider-val"><b class="mono" id="vFat">{{ number_format((float) $rec->fatigue_index, 1) }}</b><span>/ 10</span></div>
          </div>
          <input type="range" id="inFat" min="0" max="10" step="0.1" value="{{ min(10, max(0, (float) $rec->fatigue_index)) }}" aria-describedby="hFat" />
          <div class="ticks mono" aria-hidden="true"><span>0</span><span>2.5</span><span>5</span><span>7.5</span><span>10</span></div>
          <span class="hint" id="hFat">Dari beratnya sesi terakhir dan kualitas tidur semalam.</span>
        </div>
      </div>
    </section>

    <section class="card result reveal" style="animation-delay:.1s" aria-labelledby="res-title" aria-live="polite">
      <div>
        <p class="step">Hasil Simulasi</p>
        <h2 id="res-title" style="font-size:16px;font-weight:600">Kesiapan Tubuh Besok</h2>
      </div>
      <div class="result-top">
        <div class="score mono"><b id="score">{{ number_format($rec->readiness_score, 1) }}</b><span>/ 100</span></div>
        <span class="badge {{ $rec->zone_badge_class }}" id="zoneBadge">{{ $rec->zone_label }}</span>
      </div>
      <p class="delta" id="delta">Sama dengan data hari ini.</p>
      <div>
        <div class="zone-track" aria-hidden="true">
          <span style="flex:35;background:#EFC9C9"></span>
          <span style="flex:25;background:#F6DEBB"></span>
          <span style="flex:20;background:#CDE7E2"></span>
          <span style="flex:20;background:#D3DCEE"></span>
          <i class="ghost" id="ghostMark"></i>
          <i id="mark"></i>
        </div>
        <div class="zone-labels" aria-hidden="true" style="margin-top:8px"><span>Istirahat</span><span>Easy</span><span>Normal</span><span>Intensif</span></div>
      </div>
      <div class="note warn" id="reco"></div>
      <ul class="kv">
        <li><span>Skenario cocok</span><b class="mono" id="kvRules">—</b></li>
        <li><span>Faktor utama</span><b class="mono" id="kvTop">—</b></li>
        <li><span>Level Profil</span><b>{{ $user->level }}</b></li>
      </ul>
    </section>
  </div>

  <div style="display:flex;justify-content:center">
    <button type="button" class="btn btn-ghost" id="toggleCalcBtn" aria-expanded="false" aria-controls="calcDetails">
      Lihat perhitungan
    </button>
  </div>

  <div id="calcDetails" hidden style="display:flex;flex-direction:column;gap:24px">
  <section class="card reveal" style="animation-delay:.15s" aria-labelledby="s1-title">
    <div class="card-head">
      <div>
        <p class="step">Langkah 1 · Pembacaan Kondisi Tubuh</p>
        <h2 id="s1-title">Bagaimana kondisimu saat ini dikategorikan</h2>
        <p>Garis vertikal menandai posisimu sekarang. Satu kondisi bisa berada di antara dua kategori sekaligus.</p>
      </div>
    </div>
    <div class="mf-grid" id="mfGrid"></div>
  </section>

  <section class="card reveal" style="animation-delay:.2s" aria-labelledby="s2-title">
    <div class="card-head">
      <div>
        <p class="step">Langkah 2 · Evaluasi Skenario AI</p>
        <h2 id="s2-title">27 Skenario Keputusan Pelatih</h2>
        <p>Kotak berwarna menunjukkan skenario yang sedang cocok dengan kondisi tubuhmu saat ini.</p>
      </div>
    </div>
    <div class="matrices" id="matrices"></div>
    <div class="legend" aria-hidden="true">
      <span><i style="background:var(--danger)"></i>Kesiapan Rendah</span>
      <span><i style="background:var(--warn)"></i>Kesiapan Sedang</span>
      <span><i style="background:var(--safe)"></i>Kesiapan Tinggi</span>
      <span>Baris = Rasio Beban · Kolom = Kelelahan</span>
    </div>
    <div class="table-wrap">
      <table>
        <caption class="sr-only">Skenario yang cocok beserta tingkat kecocokan dan skornya</caption>
        <thead>
          <tr><th>Skenario</th><th>Kondisi Tubuh</th><th>Saran Kesiapan</th><th class="num">Kecocokan</th><th class="num">Skor</th><th class="num">Kontribusi</th></tr>
        </thead>
        <tbody id="activeRows"></tbody>
      </table>
    </div>
  </section>

  <section class="card reveal" style="animation-delay:.25s" aria-labelledby="s3-title">
    <div class="card-head">
      <div>
        <p class="step">Langkah 3 · Skor Kesiapan Akhir</p>
        <h2 id="s3-title">Penggabungan seluruh skenario yang cocok</h2>
        <p>Setiap skenario yang aktif digabungkan sesuai tingkat kecocokannya untuk menghasilkan skor akhir 0–100.</p>
      </div>
    </div>
    <div class="defuzz">
      <div class="formula">
        <div class="frac mono">
          <span>Skor =</span>
          <span class="fr"><span>Total Kontribusi</span><span>Total Kecocokan</span></span>
          <span>=</span>
          <span class="fr"><span id="num">0</span><span id="den">0</span></span>
          <span>=</span>
          <span class="res" id="zStar">{{ number_format($rec->readiness_score, 1) }}</span>
        </div>
        <p class="expanded mono" id="expanded"></p>
      </div>
      <div>
        <svg id="outSvg" viewBox="0 0 420 190" role="img" aria-labelledby="outSvgTitle"><title id="outSvgTitle">Kurva himpunan output kesiapan dan posisi nilai z tiap aturan</title></svg>
      </div>
    </div>
  </section>
  </div>

  <p class="muted" style="font-size:12px;line-height:1.6">
    <strong>Catatan:</strong> Hasil simulasi <strong>bukan saran medis</strong>. Rasio beban (ACWR) memiliki keterbatasan sebagai indikator beban relatif dan tidak menggantikan pemeriksaan dokter atau fisioterapis.
  </p>
</div>

@push('scripts')
@php
  $fuzzyBootstrap = [
      'today' => [
          'load' => (int) $rec->acute_load_7d,
          'acwr' => round((float) $rec->acwr, 2),
          'fat' => round((float) $rec->fatigue_index, 1),
      ],
      'levelRange' => $levelRange,
      'initialResult' => $initialResult,
      'curves' => $curves,
  ];
@endphp
<script id="fuzzyBootstrap" type="application/json">@json($fuzzyBootstrap)</script>
<script src="{{ asset('js/fuzzy-simulator.js') }}"></script>
@endpush
</x-layouts.app>
