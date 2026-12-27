<x-layouts.app title="Dashboard Pelatih AI">
@push('styles')
<style>
  .hero { display: grid; grid-template-columns: auto 1fr; gap: 32px; align-items: center; }
  .hero.tone-warn { background: linear-gradient(135deg, #FFFFFF 55%, #FFFBF3 100%); border-color: #F3DDB8; }
  .hero.tone-safe { background: linear-gradient(135deg, #FFFFFF 55%, #F2FAF8 100%); border-color: #CDE7E2; }
  .hero.tone-primary { background: linear-gradient(135deg, #FFFFFF 55%, #F2F5FC 100%); border-color: #C7D2E6; }
  .hero.tone-danger { background: linear-gradient(135deg, #FFFFFF 55%, #FDF5F5 100%); border-color: #F0CFCF; }
  .hero-score { display: flex; flex-direction: column; align-items: center; gap: 12px; padding-right: 32px; border-right: 1px solid var(--border); min-width: 190px; }

  .greet-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 6px; }
  .target-pill {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 5px 12px; border-radius: 99px; background: var(--card);
    border: 1px solid var(--border); font-size: 12.5px; color: var(--text);
  }
  .target-pill.done { background: #E6F4F1; border-color: #B8DDD5; color: var(--safe); }
  .target-bar { width: 52px; height: 5px; border-radius: 99px; background: var(--border); overflow: hidden; }
  .target-bar i { display: block; height: 100%; background: var(--primary); border-radius: 99px; }
  .target-pill.done .target-bar i { background: var(--safe); }

  .metric-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; }

  .hero-reco { display: flex; flex-direction: column; gap: 12px; justify-content: center; }
  .hero-reco h2 { font-size: 20px; font-weight: 700; letter-spacing: -0.01em; }
  .reco-box {
    background: #FFFBF3; border: 1px solid #F3DDB8; border-radius: 10px;
    padding: 16px; display: flex; gap: 12px; align-items: flex-start;
  }
  .reco-box.danger { background: #FDF5F5; border-color: #F0CFCF; }
  .reco-box.safe { background: #F3FAF8; border-color: #CDE7E2; }
  .reco-box.primary { background: #F3F6FC; border-color: #C7D2E6; }
  .reco-box svg { width: 20px; height: 20px; color: var(--warn); flex-shrink: 0; margin-top: 2px; }
  .reco-box.danger svg { color: var(--danger); }
  .reco-box.safe svg { color: var(--safe); }
  .reco-box.primary svg { color: var(--primary); }
  .reco-box p { font-size: 15px; line-height: 1.6; text-wrap: pretty; }
  .reco-meta { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--muted); }

  .metrics { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
  .metric { display: flex; flex-direction: column; gap: 10px; }
  .metric-value { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
  .metric-value b { font-size: 32px; font-weight: 600; letter-spacing: -0.02em; line-height: 1.1; }
  .metric-value small { font-size: 14px; color: var(--muted); font-weight: 500; }
  .metric p { font-size: 13px; color: var(--muted); }

  .split { display: grid; grid-template-columns: 65fr 35fr; gap: 16px; }
  .chart-canvas-wrap { position: relative; height: 240px; width: 100%; }
  .chart-tabs { display: inline-flex; border: 1px solid var(--border); border-radius: 8px; padding: 2px; background: #F8FAFC; gap: 2px; }
  .chart-tabs button { font: inherit; font-size: 12px; font-weight: 500; padding: 4px 10px; border: none; border-radius: 6px; background: transparent; color: var(--muted); cursor: pointer; }
  .chart-tabs button[aria-pressed="true"] { background: var(--card); color: var(--primary); font-weight: 600; box-shadow: 0 1px 2px rgba(15,23,42,.08); }
  .icon-btn.edit:hover { color: var(--primary); background: #EEF2FA; border-color: #C7D2E6; }

  .checklist { list-style: none; display: flex; flex-direction: column; }
  .checklist li { display: flex; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--border); align-items: flex-start; }
  .checklist li:last-child { border-bottom: none; padding-bottom: 0; }
  .checklist li:first-child { padding-top: 0; }
  .check { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; }
  .check svg { width: 13px; height: 13px; }
  .check.safe { background: #E6F4F1; color: var(--safe); }
  .check.warn { background: #FEF3E2; color: var(--warn); }
  .check.danger { background: #FBEAEA; color: var(--danger); }
  .check.info { background: #EEF2FA; color: var(--primary); }
  .checklist div { display: flex; flex-direction: column; gap: 2px; }
  .checklist .label { font-size: 13px; color: var(--muted); }
  .checklist .value { font-weight: 600; }
  .value.safe { color: var(--safe); } .value.warn { color: var(--warn); } .value.danger { color: var(--danger); } .value.info { color: var(--primary); }

  .icon-btn {
    width: 32px; height: 32px; border-radius: 8px; border: 1px solid transparent;
    background: transparent; color: var(--muted); cursor: pointer; display: inline-grid; place-items: center;
  }
  .icon-btn:hover { color: var(--danger); background: #FBEAEA; border-color: #F3CFCF; }
  .icon-btn svg { width: 16px; height: 16px; }

  .pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding-top: 16px; flex-wrap: wrap; }
  .pagination p { font-size: 13px; color: var(--muted); }
  .pages { display: flex; gap: 6px; flex-wrap: wrap; }
  .pages a, .pages span {
    min-width: 32px; height: 32px; padding: 0 10px; border-radius: 8px;
    border: 1px solid var(--border); background: var(--card); color: var(--text);
    font-size: 13px; text-decoration: none; display: inline-grid; place-items: center;
  }
  .pages a:hover { background: var(--bg); }
  .pages span[aria-current="page"] { background: var(--primary); border-color: var(--primary); color: var(--card); font-weight: 600; }
  .pages span.disabled { color: var(--muted); opacity: 0.5; cursor: not-allowed; }

  .history-cards { display: none; flex-direction: column; gap: 12px; }
  .history-card {
    border: 1px solid var(--border); border-radius: 10px; padding: 14px;
    display: flex; flex-direction: column; gap: 10px; background: #FAFCFF;
  }
  .history-card-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
  .history-card-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; padding-top: 8px; border-top: 1px solid var(--border); }
  .history-card-stats span { display: block; font-size: 11px; color: var(--muted); }
  .history-card-stats b { font-size: 13px; }
  .history-card-actions { display: flex; justify-content: flex-end; gap: 8px; padding-top: 8px; border-top: 1px solid var(--border); }
  .history-card-actions .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 6px; }

  dialog.ts-dialog {
    border: 1px solid var(--border); border-radius: var(--radius); padding: 24px;
    max-width: 420px; width: calc(100% - 32px); margin: auto; color: var(--text);
    background: var(--card); box-shadow: 0 20px 48px rgba(15, 23, 42, 0.18);
  }
  dialog.ts-dialog::backdrop { background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(2px); }
  .ts-dialog-head { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
  .ts-dialog-icon {
    width: 38px; height: 38px; border-radius: 10px; background: #FBEAEA; color: var(--danger);
    display: grid; place-items: center; flex-shrink: 0;
  }
  .ts-dialog-icon svg { width: 18px; height: 18px; }
  .ts-dialog h3 { font-size: 17px; font-weight: 700; }
  .ts-dialog p { color: var(--muted); font-size: 14px; line-height: 1.6; text-wrap: pretty; }
  .ts-dialog-acts { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }

  @media (max-width: 1080px) { .split { grid-template-columns: 1fr; } }
  @media (max-width: 900px) {
    .metrics { grid-template-columns: 1fr; }
    .hero { grid-template-columns: 1fr; gap: 20px; }
    .hero-score { border-right: none; padding-right: 0; padding-bottom: 20px; border-bottom: 1px solid var(--border); }
    .meter { width: 100%; }
  }
  @media (max-width: 680px) {
    .history-table { display: none; }
    .history-cards { display: flex; }
  }
  @media (max-width: 520px) {
    header.top .btn-primary { width: 100%; }
    .score b { font-size: 48px; }
  }
</style>
@endpush

@php
  $noData = (bool) ($safety['no_data'] ?? ($rec->fuzzy_trace_json['inputs']['no_data'] ?? false));
  $zoneTone = $noData ? 'primary' : match ($rec->zone) {
      'ISTIRAHAT' => 'danger',
      'EASY' => 'warn',
      'NORMAL' => 'safe',
      'INTENSIF' => 'primary',
      default => 'safe',
  };
  $acwrReady = (bool) ($safety['acwr_ready'] ?? true);
  $acwrStatus = $safety['acwr_status'] ?? ($rec->acwr > 1.5 ? 'danger' : ($rec->acwr > 1.3 ? 'warn' : 'safe'));
  $acwrBadgeClass = match ($acwrStatus) {
      'danger' => 'badge-danger',
      'warn' => 'badge-warn',
      'info' => 'badge-primary',
      default => 'badge-safe',
  };
  $acwrBadgeLabel = $safety['acwr_label'] ?? ($rec->acwr > 1.5 ? 'Bahaya' : ($rec->acwr > 1.3 ? 'Waspada' : 'Aman'));
  $overrideApplied = (bool) ($safety['override_applied'] ?? false);
  $overrideReason = $safety['override_reason'] ?? null;
  $recoveryLabel = match ($rec->zone) {
      'ISTIRAHAT' => 'Wajib Istirahat',
      'EASY' => 'Disarankan Easy',
      'NORMAL' => 'Siap Normal',
      'INTENSIF' => 'Siap Intensif',
      default => 'Siap Normal',
  };
  $recoveryTone = match ($rec->zone) {
      'ISTIRAHAT' => 'danger',
      'EASY' => 'warn',
      default => 'safe',
  };
  $ringStroke = match ($zoneTone) {
      'danger' => '#991B1B',
      'warn' => '#B45309',
      'safe' => '#0F766E',
      default => '#1E3A8A',
  };
  $ringCircumference = 351.86; // 2 * pi * 56
  $ringPct = $noData ? 0 : min(100, max(0, (float) $rec->readiness_score));
  $ringTargetOffset = round($ringCircumference * (1 - ($ringPct / 100)), 2);
  $targetPct = min(100, (int) round(($sessionsCount7d / max(1, $weeklyTarget)) * 100));
  $targetDone = $sessionsCount7d >= $weeklyTarget;

  $sportMeta = [
      'Lari' => ['cls' => 'sport-lari', 'icon' => '<path d="M13 4a1.5 1.5 0 1 0 0-.01M7 21l3-6 3 2v4M10 15l1-5 4 2 3-1M8 10l3-1"/>'],
      'Gym' => ['cls' => 'sport-gym', 'icon' => '<path d="M6 7v10M18 7v10M3 10v4M21 10v4M6 12h12"/>'],
      'Sepeda' => ['cls' => 'sport-sepeda', 'icon' => '<circle cx="6" cy="16" r="3.5"/><circle cx="18" cy="16" r="3.5"/><path d="M6 16l4-7h5l3 7M10 9l2 7M9 6h3"/>'],
      'Renang' => ['cls' => 'sport-renang', 'icon' => '<path d="M3 17c2 0 2-1.5 4.5-1.5S9.5 17 12 17s2-1.5 4.5-1.5S18.5 17 21 17M7 13l4-5 4 3"/>'],
      'Futsal' => ['cls' => 'sport-futsal', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 7l4 3-1.5 4.5h-5L8 10z"/>'],
      'Lainnya' => ['cls' => 'sport-lainnya', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>'],
  ];
@endphp

<header class="top reveal">
  <div>
    <span class="eyebrow">Dashboard Pelatih AI</span>
    <h1 style="margin-top:2px">{{ $greeting }}, {{ $firstName }}</h1>
    <div class="greet-row">
      <p><time datetime="{{ $todayIso }}">{{ $todayLabel }}</time></p>
      <span class="target-pill{{ $targetDone ? ' done' : '' }}">
        <span class="mono" style="font-weight:600">{{ $sessionsCount7d }}/{{ $weeklyTarget }}</span> sesi minggu ini
        <span class="target-bar" aria-hidden="true"><i style="width:{{ $targetPct }}%"></i></span>
        @if ($targetDone)
          <strong>Target tercapai</strong>
        @endif
      </span>
    </div>
  </div>
  <a class="btn-primary" href="{{ route('workouts.create') }}">+ Catat Latihan</a>
</header>

<section class="card hero tone-{{ $zoneTone }} reveal" style="animation-delay:.05s" aria-labelledby="hero-title">
  <div class="hero-score">
    <span class="card-title">Skor Kesiapan</span>
    @if ($noData)
      <div class="ring-wrap" aria-label="Belum cukup data">
        <svg class="ring-svg" viewBox="0 0 136 136" aria-hidden="true">
          <circle class="ring-bg" cx="68" cy="68" r="56" />
        </svg>
        <div class="ring-center">
          <b style="font-size:15px;color:var(--muted)">Belum cukup data</b>
        </div>
      </div>
      <span class="badge badge-primary">BELUM CUKUP DATA</span>
    @else
      <div class="ring-wrap" aria-label="Skor kesiapan {{ number_format($rec->readiness_score, 1) }} dari 100">
        <svg class="ring-svg" viewBox="0 0 136 136" aria-hidden="true">
          <circle class="ring-bg" cx="68" cy="68" r="56" />
          <circle
            class="ring-fg"
            id="readinessRing"
            cx="68"
            cy="68"
            r="56"
            stroke="{{ $ringStroke }}"
            stroke-dasharray="{{ $ringCircumference }}"
            stroke-dashoffset="{{ $ringCircumference }}"
            data-target-offset="{{ $ringTargetOffset }}"
          />
        </svg>
        <div class="ring-center mono">
          <b id="readinessScoreNum" data-target="{{ number_format($rec->readiness_score, 1, '.', '') }}">{{ number_format($rec->readiness_score, 1) }}</b>
          <span>dari 100</span>
        </div>
      </div>
      <span class="badge {{ $rec->zone_badge_class }}">{{ $rec->zone_label }}</span>
    @endif
  </div>
  <div class="hero-reco">
    <h2 id="hero-title">Kesiapan Tubuh &amp; Saran Besok</h2>
    <div class="reco-box {{ $zoneTone }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
      <div>
        <p>{{ $rec->prescription_text }}</p>
        @if ($overrideApplied && $overrideReason)
          <p class="muted" style="font-size:12px;margin-top:6px"><strong>Catatan keamanan:</strong> {{ $overrideReason }}</p>
        @endif
      </div>
    </div>
    <div class="reco-meta">
      <span>Untuk: {{ $tomorrowLabel }}</span>
      @if ($latestLog)
        <span>Diperbarui setelah sesi {{ $latestLog->sport_type }} ({{ $latestLog->workout_date->locale('id')->translatedFormat('j M Y') }})</span>
      @else
        <span>Belum ada sesi latihan tercatat</span>
      @endif
    </div>
  </div>
</section>

<section class="metrics" aria-label="Metrik utama">
  <article class="card card-interactive metric reveal" style="animation-delay:.1s">
    <div class="metric-head">
      <h3 class="card-title">Beban Latihan 7 Hari</h3>
      <span class="info-tip">
        <button type="button" class="info-tip-btn" aria-expanded="false" aria-controls="tip-load" aria-label="Penjelasan Beban Latihan 7 Hari">?</button>
        <span class="info-tip-pop" id="tip-load" role="tooltip" hidden>Total poin beban (durasi × intensitas) semua latihanmu selama 7 hari terakhir dalam satuan AU.</span>
      </span>
    </div>
    <div class="metric-value">
      <b class="mono">{{ number_format($rec->acute_load_7d, 0, ',', '.') }}</b>
      <small class="mono">AU</small>
    </div>
    <p>Rentang {{ strtolower($user->level) }}: <span class="mono">{{ number_format($levelRange[0], 0, ',', '.') }}–{{ number_format($levelRange[1], 0, ',', '.') }}</span> AU</p>
  </article>
  <article class="card card-interactive metric reveal" style="animation-delay:.15s">
    <div class="metric-head">
      <h3 class="card-title">Keseimbangan Beban</h3>
      <span class="info-tip">
        <button type="button" class="info-tip-btn" aria-expanded="false" aria-controls="tip-acwr" aria-label="Penjelasan Keseimbangan Beban">?</button>
        <span class="info-tip-pop" id="tip-acwr" role="tooltip" hidden>Perbandingan beban minggu ini dengan kebiasaan 4 minggu terakhirmu. Rentang 0.80–1.30 adalah zona paling stabil.</span>
      </span>
    </div>
    @if ($acwrReady)
      @php
        $acwrPct = min(100, max(0, (($rec->acwr - 0.4) / 1.8) * 100));
      @endphp
      <div class="metric-value">
        <b class="mono">{{ number_format($rec->acwr, 2) }}</b>
        <span class="badge {{ $acwrBadgeClass }}">{{ $acwrBadgeLabel }}</span>
      </div>
      <div class="acwr-meter-wrap" aria-hidden="true">
        <div class="acwr-track"><i style="left:{{ number_format($acwrPct, 1, '.', '') }}%"></i></div>
        <div class="acwr-labels mono">
          <span>0.4</span>
          <span style="left:22.2%">0.8</span>
          <span style="left:50%">1.3</span>
          <span style="left:61.1%">1.5</span>
          <span>2.2</span>
        </div>
      </div>
      <p>Batas aman: <span class="mono">0.80–1.30</span></p>
    @else
      <div class="metric-value">
        <b style="font-size:20px">Data belum cukup</b>
        @if ($safety['over_level_limit'] ?? false)
          <span class="badge badge-warn">Melebihi batas level</span>
        @endif
      </div>
      <p>Butuh minimal 21 hari riwayat (saat ini {{ $rec->fuzzy_trace_json['inputs']['data_age_days'] ?? 0 }} hari)</p>
    @endif
  </article>
  <article class="card card-interactive metric reveal" style="animation-delay:.2s">
    <div class="metric-head">
      <h3 class="card-title">Tingkat Kelelahan</h3>
      <span class="info-tip">
        <button type="button" class="info-tip-btn" aria-expanded="false" aria-controls="tip-fat" aria-label="Penjelasan Tingkat Kelelahan">?</button>
        <span class="info-tip-pop" id="tip-fat" role="tooltip" hidden>Dihitung dari rata-rata berat sesi pada hari latihan terakhirmu dan kualitas tidur, lalu otomatis turun setiap hari istirahat.</span>
      </span>
    </div>
    <div class="metric-value">
      <b class="mono">{{ number_format($rec->fatigue_index, 1) }}</b>
      <small class="mono">/ 10</small>
    </div>
    <p>Dari sesi terakhir &amp; kualitas tidur</p>
  </article>
</section>

<section class="split">
  <article class="card reveal" style="animation-delay:.25s" aria-labelledby="chart-title">
    <div class="card-head" style="align-items:center">
      <div>
        <h3 id="chart-title">Tren Beban Latihan</h3>
        <span class="muted" id="chartSubtitle" style="font-size:13px">{{ $weekRangeLabel }} · poin beban (AU)</span>
      </div>
      <div class="chart-tabs" role="group" aria-label="Pilih rentang grafik">
        <button type="button" data-chart-tab="7d" data-subtitle="{{ $weekRangeLabel }} · poin beban (AU)" aria-pressed="true">7 Hari</button>
        <button type="button" data-chart-tab="28d" data-subtitle="{{ $monthRangeLabel }} · total mingguan (AU)" aria-pressed="false">28 Hari</button>
      </div>
    </div>

    <div class="chart-canvas-wrap">
      <canvas id="loadTrendChart" aria-label="Grafik tren beban latihan"></canvas>
    </div>
  </article>

  <article class="card reveal" style="animation-delay:.3s" aria-labelledby="rules-title">
    <div class="card-head"><h3 id="rules-title">Pengecekan Keamanan Tubuh</h3></div>
    <ul class="checklist">
      <li>
        <span class="check {{ $safety['acwr_status'] ?? 'safe' }}" aria-hidden="true">
          @if (($safety['acwr_status'] ?? 'safe') === 'safe')
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
          @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v6M12 17h.01"/></svg>
          @endif
        </span>
        <div>
          <span class="label">Lonjakan Beban</span>
          <span class="value {{ $safety['acwr_status'] ?? 'safe' }}">{{ $safety['acwr_label'] ?? 'Aman' }}</span>
        </div>
      </li>
      <li>
        <span class="check {{ $recoveryTone }}" aria-hidden="true">
          @if ($recoveryTone === 'safe')
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
          @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v6M12 17h.01"/></svg>
          @endif
        </span>
        <div>
          <span class="label">Saran Intensitas Besok</span>
          <span class="value {{ $recoveryTone }}">{{ $recoveryLabel }}</span>
        </div>
      </li>
      <li>
        <span class="check info" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
        </span>
        <div>
          <span class="label">Analisis Kesiapan</span>
          <a href="{{ route('fuzzy.index') }}" class="value info" style="text-decoration:none">Lihat Simulasi →</a>
        </div>
      </li>
    </ul>
  </article>
</section>

<section class="card reveal" style="animation-delay:.35s" aria-labelledby="history-title">
  <div class="card-head" style="align-items:center">
    <h3 id="history-title">Riwayat Latihan Terakhir</h3>
    <form method="GET" action="{{ route('dashboard') }}" style="display:flex;align-items:center;gap:8px">
      <label for="sportFilter" class="sr-only">Filter olahraga</label>
      <select id="sportFilter" name="sport" class="input" style="min-height:34px;padding:4px 10px;width:auto;font-size:13px" onchange="this.form.submit()">
        <option value="">Semua Olahraga</option>
        @foreach ($sportTypes as $sport)
          <option value="{{ $sport }}" {{ $selectedSport === $sport ? 'selected' : '' }}>{{ $sport }}</option>
        @endforeach
      </select>
    </form>
  </div>
  <div class="table-wrap history-table">
    <table>
      <thead>
        <tr>
          <th scope="col">Tanggal</th>
          <th scope="col">Olahraga</th>
          <th scope="col" class="num">Durasi</th>
          <th scope="col" class="num">Intensitas</th>
          <th scope="col" class="num">Tidur</th>
          <th scope="col" class="num">Beban</th>
          <th scope="col" class="num">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($sessions as $s)
          @php $sm = $sportMeta[$s->sport_type] ?? $sportMeta['Lainnya']; @endphp
          <tr>
            <td class="mono">{{ $s->workout_date->locale('id')->translatedFormat('j M Y') }}</td>
            <td>
              <span class="sport-badge {{ $sm['cls'] }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $sm['icon'] !!}</svg>
                {{ $s->sport_type }}
              </span>
            </td>
            <td class="num mono">{{ $s->duration_min }} mnt</td>
            <td class="num mono">{{ $s->rpe }}/10</td>
            <td class="num mono">{{ $s->sleep_quality }}/10</td>
            <td class="num mono"><strong>{{ number_format($s->session_load, 0, ',', '.') }}</strong></td>
            <td class="num">
              <a class="icon-btn edit" href="{{ route('workouts.edit', $s) }}" aria-label="Edit sesi {{ $s->sport_type }} {{ $s->workout_date->toDateString() }}" title="Edit sesi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
              </a>
              <button
                class="icon-btn"
                type="button"
                data-delete-url="{{ route('workouts.destroy', $s) }}"
                data-delete-label="{{ $s->sport_type }} pada {{ $s->workout_date->locale('id')->translatedFormat('j M Y') }} ({{ number_format($s->session_load, 0, ',', '.') }} AU)"
                aria-label="Hapus sesi {{ $s->sport_type }} {{ $s->workout_date->toDateString() }}"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></svg>
              </button>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="muted" style="text-align:center;padding:24px">
              Belum ada sesi latihan tercatat. <a href="{{ route('workouts.create') }}" style="color:var(--primary);font-weight:600;text-decoration:none">Catat sesi pertamamu →</a>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="history-cards" aria-label="Riwayat latihan versi ponsel">
    @forelse ($sessions as $s)
      @php $sm = $sportMeta[$s->sport_type] ?? $sportMeta['Lainnya']; @endphp
      <article class="history-card">
        <div class="history-card-top">
          <span class="sport-badge {{ $sm['cls'] }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $sm['icon'] !!}</svg>
            {{ $s->sport_type }}
          </span>
          <span class="muted mono" style="font-size:12px">{{ $s->workout_date->locale('id')->translatedFormat('j M Y') }}</span>
        </div>
        <div class="history-card-stats">
          <div><span>Durasi</span><b class="mono">{{ $s->duration_min }} mnt</b></div>
          <div><span>Intensitas</span><b class="mono">{{ $s->rpe }}/10</b></div>
          <div><span>Tidur</span><b class="mono">{{ $s->sleep_quality }}/10</b></div>
          <div><span>Beban</span><b class="mono">{{ number_format($s->session_load, 0, ',', '.') }} AU</b></div>
        </div>
        <div class="history-card-actions">
          <a class="btn btn-ghost btn-sm" href="{{ route('workouts.edit', $s) }}">Edit</a>
          <button
            type="button"
            class="btn btn-danger btn-sm"
            data-delete-url="{{ route('workouts.destroy', $s) }}"
            data-delete-label="{{ $s->sport_type }} pada {{ $s->workout_date->locale('id')->translatedFormat('j M Y') }} ({{ number_format($s->session_load, 0, ',', '.') }} AU)"
          >Hapus</button>
        </div>
      </article>
    @empty
      <p class="muted" style="text-align:center;padding:16px">
        Belum ada sesi latihan tercatat. <a href="{{ route('workouts.create') }}" style="color:var(--primary);font-weight:600;text-decoration:none">Catat sesi pertamamu →</a>
      </p>
    @endforelse
  </div>

  @if ($sessions->total() > 0)
    <div class="pagination">
      <p>Menampilkan {{ $sessions->firstItem() }}–{{ $sessions->lastItem() }} dari {{ $sessions->total() }} sesi</p>
      <nav class="pages" aria-label="Paginasi">
        @if ($sessions->onFirstPage())
          <span class="disabled" aria-disabled="true">‹</span>
        @else
          <a href="{{ $sessions->previousPageUrl() }}" aria-label="Sebelumnya">‹</a>
        @endif

        @php
          $cur = $sessions->currentPage();
          $last = $sessions->lastPage();
          $pagesToShow = array_values(array_unique(array_filter([
              1,
              $cur > 2 ? $cur - 1 : null,
              $cur,
              $cur < $last - 1 ? $cur + 1 : null,
              $last,
          ], fn ($p) => $p !== null && $p >= 1 && $p <= $last)));
          sort($pagesToShow);
          $prevPage = null;
        @endphp

        @foreach ($pagesToShow as $page)
          @if ($prevPage !== null && $page - $prevPage > 1)
            <span class="disabled" aria-hidden="true">…</span>
          @endif
          @if ($page === $cur)
            <span aria-current="page">{{ $page }}</span>
          @else
            <a href="{{ $sessions->url($page) }}">{{ $page }}</a>
          @endif
          @php $prevPage = $page; @endphp
        @endforeach

        @if ($sessions->hasMorePages())
          <a href="{{ $sessions->nextPageUrl() }}" aria-label="Berikutnya">›</a>
        @else
          <span class="disabled" aria-disabled="true">›</span>
        @endif
      </nav>
    </div>
  @endif
</section>

<p class="muted" style="font-size:12px;line-height:1.6">
  <strong>Catatan:</strong> Saran di TrainSense <strong>bukan saran medis</strong> dan hanya bertujuan membantu memantau beban latihan. Rasio beban (ACWR) merupakan indikator beban relatif dengan keterbatasan statistik (butuh riwayat konsisten minimal 21 hari); hentikan latihan dan konsultasikan ke tenaga medis jika mengalami nyeri akut atau cedera.
</p>

<dialog class="ts-dialog" id="deleteWorkoutDialog" aria-labelledby="delDialogTitle">
  <div class="ts-dialog-head">
    <span class="ts-dialog-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></svg>
    </span>
    <h3 id="delDialogTitle">Hapus Sesi Latihan?</h3>
  </div>
  <p>Kamu yakin ingin menghapus sesi <strong id="delWorkoutLabel" style="color:var(--text)"></strong>? Skor kesiapan akan langsung dihitung ulang setelah dihapus.</p>
  <form id="deleteWorkoutForm" method="POST" action="">
    @csrf
    @method('DELETE')
    <div class="ts-dialog-acts">
      <button type="button" class="btn btn-ghost" id="delWorkoutCancel">Batal</button>
      <button type="submit" class="btn btn-danger-solid">Hapus Sesi</button>
    </div>
  </form>
</dialog>

@push('scripts')
@php
  $chartPayload = [
      'd7' => [
          'labels' => array_column($weekBars, 'day'),
          'values' => array_column($weekBars, 'value'),
          'max' => $chartMax,
      ],
      'd28' => [
          'labels' => array_column($monthBars, 'label'),
          'values' => array_column($monthBars, 'value'),
          'max' => $monthChartMax,
      ],
  ];
@endphp
<script id="chartData" type="application/json">@json($chartPayload)</script>
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
  (() => {
    const dataEl = document.getElementById('chartData');
    const canvas = document.getElementById('loadTrendChart');
    if (!dataEl || !canvas || typeof Chart === 'undefined') return;

    const payload = JSON.parse(dataEl.textContent);
    const makeColors = (len) => Array.from({ length: len }, (_, i) => (i === len - 1 ? '#1E3A8A' : '#3B5998'));

    const chart = new Chart(canvas, {
      type: 'bar',
      data: {
        labels: payload.d7.labels,
        datasets: [{
          label: 'Beban Latihan (AU)',
          data: payload.d7.values,
          backgroundColor: makeColors(payload.d7.values.length),
          borderRadius: 6,
          maxBarThickness: 48,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => `${Number(ctx.parsed.y).toLocaleString('id-ID')} AU`,
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: '#64748B', font: { family: 'IBM Plex Sans', size: 12 } },
          },
          y: {
            beginAtZero: true,
            suggestedMax: payload.d7.max,
            border: { display: false },
            grid: { color: '#E2E8F0' },
            ticks: { color: '#64748B', font: { family: 'IBM Plex Mono', size: 11 } },
          },
        },
      },
    });

    const btns = document.querySelectorAll('[data-chart-tab]');
    const sub = document.getElementById('chartSubtitle');
    btns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.dataset.chartTab === '28d' ? 'd28' : 'd7';
        const ds = payload[key];
        btns.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        chart.data.labels = ds.labels;
        chart.data.datasets[0].data = ds.values;
        chart.data.datasets[0].backgroundColor = makeColors(ds.values.length);
        chart.options.scales.y.suggestedMax = ds.max;
        chart.update();
        if (sub && btn.dataset.subtitle) sub.textContent = btn.dataset.subtitle;
      });
    });
  })();

  (() => {
    const delDialog = document.getElementById('deleteWorkoutDialog');
    const delForm = document.getElementById('deleteWorkoutForm');
    const delLabel = document.getElementById('delWorkoutLabel');
    const delCancel = document.getElementById('delWorkoutCancel');

    if (!delDialog || !delForm || !delLabel) return;

    document.querySelectorAll('[data-delete-url]').forEach((btn) => {
      btn.addEventListener('click', () => {
        delForm.action = btn.dataset.deleteUrl;
        delLabel.textContent = btn.dataset.deleteLabel || 'ini';
        delDialog.showModal();
      });
    });

    if (delCancel) {
      delCancel.addEventListener('click', () => delDialog.close());
    }

    delDialog.addEventListener('click', (e) => {
      const rect = delDialog.getBoundingClientRect();
      const inside = e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom;
      if (!inside) delDialog.close();
    });
  })();

  (() => {
    const ring = document.getElementById('readinessRing');
    const scoreNum = document.getElementById('readinessScoreNum');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (ring) {
      const targetOffset = ring.dataset.targetOffset;
      if (reduced) {
        ring.style.transition = 'none';
        ring.style.strokeDashoffset = targetOffset;
      } else {
        requestAnimationFrame(() => {
          ring.style.strokeDashoffset = targetOffset;
        });
      }
    }
    if (scoreNum && !reduced) {
      const target = parseFloat(scoreNum.dataset.target || '0');
      const start = performance.now();
      const duration = 650;
      const tick = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        scoreNum.textContent = (target * eased).toFixed(1);
        if (p < 1) requestAnimationFrame(tick);
        else scoreNum.textContent = target.toFixed(1);
      };
      requestAnimationFrame(tick);
    }
  })();
</script>
@endpush
</x-layouts.app>
