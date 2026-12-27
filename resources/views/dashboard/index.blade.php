<x-layouts.app title="Dashboard Pelatih AI">
@push('styles')
<style>
  .hero { display: grid; grid-template-columns: auto 1fr; gap: 32px; align-items: stretch; }
  .hero-score { display: flex; flex-direction: column; gap: 12px; padding-right: 32px; border-right: 1px solid var(--border); }
  .score { display: flex; align-items: baseline; gap: 6px; }
  .score b { font-size: 56px; font-weight: 600; line-height: 1; letter-spacing: -0.03em; }
  .score span { font-size: 18px; color: var(--muted); }
  .meter { height: 6px; background: var(--bg); border-radius: 99px; overflow: hidden; width: 220px; }
  .meter i { display: block; height: 100%; border-radius: 99px; }
  .meter-danger i { background: var(--danger); }
  .meter-warn i { background: var(--warn); }
  .meter-safe i { background: var(--safe); }
  .meter-primary i { background: var(--primary); }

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
  .chart { display: grid; grid-template-columns: 44px 1fr; gap: 8px; height: 240px; }
  .y-axis { display: flex; flex-direction: column; justify-content: space-between; font-size: 11px; color: var(--muted); text-align: right; padding-bottom: 24px; }
  .plot { position: relative; display: flex; flex-direction: column; }
  .grid-lines { position: absolute; inset: 0 0 24px 0; display: flex; flex-direction: column; justify-content: space-between; pointer-events: none; }
  .grid-lines span { border-top: 1px dashed var(--border); }
  .bars { position: relative; flex: 1; display: flex; align-items: flex-end; justify-content: space-around; gap: 8px; }
  .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 6px; max-width: 56px; }
  .bar-col .val { font-size: 11px; color: var(--text); font-weight: 500; }
  .bar { width: 100%; background: var(--primary); border-radius: 6px 6px 0 0; transform-origin: bottom; animation: grow 0.6s cubic-bezier(.2,.8,.2,1) both; }
  .bar.zero { background: var(--border); height: 3px !important; border-radius: 2px; }
  .bar-col.today .bar { box-shadow: 0 0 0 2px var(--card), 0 0 0 3px var(--primary); }
  @keyframes grow { from { transform: scaleY(0); } to { transform: scaleY(1); } }
  .x-axis { display: flex; justify-content: space-around; gap: 8px; height: 24px; align-items: flex-end; font-size: 12px; color: var(--muted); }
  .x-axis span { flex: 1; text-align: center; max-width: 56px; }
  .x-axis span.today { color: var(--primary); font-weight: 600; }
  .chart-tabs { display: inline-flex; border: 1px solid var(--border); border-radius: 8px; padding: 2px; background: #F8FAFC; gap: 2px; }
  .chart-tabs button { font: inherit; font-size: 12px; font-weight: 500; padding: 4px 10px; border: none; border-radius: 6px; background: transparent; color: var(--muted); cursor: pointer; }
  .chart-tabs button[aria-pressed="true"] { background: var(--card); color: var(--primary); font-weight: 600; box-shadow: 0 1px 2px rgba(15,23,42,.08); }
  .chart-panel[hidden] { display: none; }
  .bar-col.wide { max-width: 88px; }
  .x-axis span.wide { max-width: 88px; }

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

  @media (max-width: 1080px) { .split { grid-template-columns: 1fr; } }
  @media (max-width: 900px) {
    .metrics { grid-template-columns: 1fr; }
    .hero { grid-template-columns: 1fr; gap: 20px; }
    .hero-score { border-right: none; padding-right: 0; padding-bottom: 20px; border-bottom: 1px solid var(--border); }
    .meter { width: 100%; }
  }
  @media (max-width: 520px) {
    header.top .btn-primary { width: 100%; }
    .score b { font-size: 48px; }
  }
</style>
@endpush

@php
  $zoneTone = match ($rec->zone) {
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
@endphp

<header class="top reveal">
  <div>
    <h1>Dashboard Pelatih AI</h1>
    <p><time datetime="{{ $todayIso }}">{{ $todayLabel }}</time></p>
  </div>
  <a class="btn-primary" href="{{ route('workouts.create') }}">+ Catat Latihan</a>
</header>

<section class="card hero reveal" style="animation-delay:.05s" aria-labelledby="hero-title">
  <div class="hero-score">
    <span class="card-title">Skor Kesiapan</span>
    <div class="score mono" aria-label="Skor kesiapan {{ number_format($rec->readiness_score, 1) }} dari 100">
      <b>{{ number_format($rec->readiness_score, 1) }}</b><span>/ 100</span>
    </div>
    <div class="meter meter-{{ $zoneTone }}" role="presentation">
      <i style="width: {{ min(100, max(0, $rec->readiness_score)) }}%"></i>
    </div>
    <span class="badge {{ $rec->zone_badge_class }}">{{ $rec->zone_label }}</span>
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
  <article class="card metric reveal" style="animation-delay:.1s">
    <h3 class="card-title">Beban Latihan 7 Hari</h3>
    <div class="metric-value">
      <b class="mono">{{ number_format($rec->acute_load_7d, 0, ',', '.') }}</b>
      <small class="mono">AU</small>
    </div>
    <p>Rentang {{ strtolower($user->level) }}: <span class="mono">{{ number_format($levelRange[0], 0, ',', '.') }}–{{ number_format($levelRange[1], 0, ',', '.') }}</span> AU</p>
  </article>
  <article class="card metric reveal" style="animation-delay:.15s">
    <h3 class="card-title">Keseimbangan Beban</h3>
    @if ($acwrReady)
      <div class="metric-value">
        <b class="mono">{{ number_format($rec->acwr, 2) }}</b>
        <span class="badge {{ $acwrBadgeClass }}">{{ $acwrBadgeLabel }}</span>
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
  <article class="card metric reveal" style="animation-delay:.2s">
    <h3 class="card-title">Tingkat Kelelahan</h3>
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

    <div class="chart chart-panel" id="chart-7d" role="img" aria-label="Diagram batang beban latihan 7 hari terakhir">
      <div class="y-axis mono" aria-hidden="true">
        <span>{{ $chartMax }}</span>
        <span>{{ (int) ($chartMax * 0.75) }}</span>
        <span>{{ (int) ($chartMax * 0.5) }}</span>
        <span>{{ (int) ($chartMax * 0.25) }}</span>
        <span>0</span>
      </div>
      <div class="plot" aria-hidden="true">
        <div class="grid-lines"><span></span><span></span><span></span><span></span><span></span></div>
        <div class="bars">
          @foreach ($weekBars as $idx => $bar)
            <div class="bar-col{{ $bar['today'] ? ' today' : '' }}">
              <span class="val mono">{{ $bar['value'] ?: '–' }}</span>
              <div class="bar{{ $bar['value'] ? '' : ' zero' }}" style="height:{{ $bar['value'] ? ($bar['value'] / $chartMax) * 100 : 0 }}%;animation-delay:{{ 0.35 + $idx * 0.06 }}s"></div>
            </div>
          @endforeach
        </div>
        <div class="x-axis">
          @foreach ($weekBars as $bar)
            <span class="{{ $bar['today'] ? 'today' : '' }}">{{ $bar['day'] }}</span>
          @endforeach
        </div>
      </div>
    </div>

    <div class="chart chart-panel" id="chart-28d" hidden role="img" aria-label="Diagram batang beban latihan mingguan 28 hari terakhir">
      <div class="y-axis mono" aria-hidden="true">
        <span>{{ $monthChartMax }}</span>
        <span>{{ (int) ($monthChartMax * 0.75) }}</span>
        <span>{{ (int) ($monthChartMax * 0.5) }}</span>
        <span>{{ (int) ($monthChartMax * 0.25) }}</span>
        <span>0</span>
      </div>
      <div class="plot" aria-hidden="true">
        <div class="grid-lines"><span></span><span></span><span></span><span></span><span></span></div>
        <div class="bars">
          @foreach ($monthBars as $idx => $bar)
            <div class="bar-col wide{{ $bar['current'] ? ' today' : '' }}">
              <span class="val mono">{{ $bar['value'] ? number_format($bar['value'], 0, ',', '.') : '–' }}</span>
              <div class="bar{{ $bar['value'] ? '' : ' zero' }}" style="height:{{ $bar['value'] ? ($bar['value'] / $monthChartMax) * 100 : 0 }}%;animation-delay:{{ 0.1 + $idx * 0.06 }}s"></div>
            </div>
          @endforeach
        </div>
        <div class="x-axis">
          @foreach ($monthBars as $bar)
            <span class="wide{{ $bar['current'] ? ' today' : '' }}">{{ $bar['label'] }}</span>
          @endforeach
        </div>
      </div>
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
  <div class="card-head"><h3 id="history-title">Riwayat Latihan Terakhir</h3></div>
  <div class="table-wrap">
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
          <tr>
            <td class="mono">{{ $s->workout_date->locale('id')->translatedFormat('j M Y') }}</td>
            <td><span class="sport"><i aria-hidden="true"></i>{{ $s->sport_type }}</span></td>
            <td class="num mono">{{ $s->duration_min }} mnt</td>
            <td class="num mono">{{ $s->rpe }}/10</td>
            <td class="num mono">{{ $s->sleep_quality }}/10</td>
            <td class="num mono"><strong>{{ number_format($s->session_load, 0, ',', '.') }}</strong></td>
            <td class="num">
              <form method="POST" action="{{ route('workouts.destroy', $s) }}" style="display:inline" onsubmit="return confirm('Hapus sesi {{ $s->sport_type }} pada {{ $s->workout_date->locale('id')->translatedFormat('j M Y') }}?')">
                @csrf
                @method('DELETE')
                <button class="icon-btn" type="submit" aria-label="Hapus sesi {{ $s->sport_type }} {{ $s->workout_date->toDateString() }}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></svg>
                </button>
              </form>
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

  @if ($sessions->total() > 0)
    <div class="pagination">
      <p>Menampilkan {{ $sessions->firstItem() }}–{{ $sessions->lastItem() }} dari {{ $sessions->total() }} sesi</p>
      <nav class="pages" aria-label="Paginasi">
        @if ($sessions->onFirstPage())
          <span class="disabled" aria-disabled="true">‹</span>
        @else
          <a href="{{ $sessions->previousPageUrl() }}" aria-label="Sebelumnya">‹</a>
        @endif

        @for ($page = 1; $page <= $sessions->lastPage(); $page++)
          @if ($page === $sessions->currentPage())
            <span aria-current="page">{{ $page }}</span>
          @else
            <a href="{{ $sessions->url($page) }}">{{ $page }}</a>
          @endif
        @endfor

        @if ($sessions->hasMorePages())
          <a href="{{ $sessions->nextPageUrl() }}" aria-label="Berikutnya">›</a>
        @else
          <span class="disabled" aria-disabled="true">›</span>
        @endif
      </nav>
    </div>
  @endif
</section>
@push('scripts')
<script>
  (() => {
    const btns = document.querySelectorAll('[data-chart-tab]');
    const sub = document.getElementById('chartSubtitle');
    btns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.chartTab;
        btns.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
        document.getElementById('chart-7d').hidden = target !== '7d';
        document.getElementById('chart-28d').hidden = target !== '28d';
        if (sub && btn.dataset.subtitle) sub.textContent = btn.dataset.subtitle;
      });
    });
  })();
</script>
@endpush
</x-layouts.app>
