<x-layouts.app title="Catat Latihan">
@push('styles')
<style>
  .split { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
  form.workout-form { display: flex; flex-direction: column; gap: 0; }
  fieldset { border: none; display: flex; flex-direction: column; gap: 12px; padding: 24px 0; border-bottom: 1px solid var(--border); min-width: 0; }
  fieldset:first-of-type { padding-top: 0; }
  fieldset:last-of-type { border-bottom: none; padding-bottom: 0; }
  legend { font-weight: 600; font-size: 14px; display: flex; justify-content: space-between; align-items: baseline; gap: 12px; width: 100%; float: left; margin-bottom: 12px; }
  legend + * { clear: both; }

  .sports { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; }
  .sport-chip input, .rpe-cell input { position: absolute; opacity: 0; pointer-events: none; }
  .sport-chip span { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 14px 8px; border: 1px solid var(--border); border-radius: 10px; cursor: pointer; font-weight: 500; color: var(--muted); text-align: center; transition: border-color .15s, background .15s, color .15s; }
  .sport-chip svg { width: 22px; height: 22px; }
  .sport-chip span:hover { border-color: #C7D2E6; color: var(--text); }
  .sport-chip input:checked + span { border-color: var(--primary); background: #EEF2FA; color: var(--primary); box-shadow: inset 0 0 0 1px var(--primary); }
  .sport-chip input:focus-visible + span { outline: 2px solid var(--primary); outline-offset: 2px; }

  .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .stepper { display: flex; align-items: stretch; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; }
  .stepper:focus-within { border-color: var(--primary); box-shadow: 0 0 0 3px #DCE4F3; }
  .stepper button { width: 42px; border: none; background: #F8FAFC; color: var(--text); font: inherit; font-size: 18px; cursor: pointer; }
  .stepper button:hover { background: var(--bg); }
  .stepper input { border: none; flex: 1; min-width: 0; text-align: center; font-size: 16px; font-weight: 600; padding: 10px 4px; background: var(--card); color: var(--text); }
  .stepper input:focus { outline: none; }
  .stepper .unit { display: grid; place-items: center; padding: 0 10px 0 0; color: var(--muted); font-size: 13px; background: var(--card); }
  .presets { display: flex; gap: 6px; flex-wrap: wrap; }
  .presets button { font: inherit; font-size: 12px; padding: 4px 10px; border-radius: 99px; border: 1px solid var(--border); background: var(--card); color: var(--muted); cursor: pointer; }
  .presets button:hover { color: var(--primary); border-color: #C7D2E6; }

  .rpe-scale { display: grid; grid-template-columns: repeat(10, 1fr); gap: 4px; }
  .rpe-cell span { display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 6px; cursor: pointer; padding-top: 4px; }
  .rpe-cell i { display: block; width: 100%; border-radius: 4px; background: var(--border); transition: background .15s, transform .15s; }
  .rpe-cell b { font-family: "IBM Plex Mono", monospace; font-size: 13px; font-weight: 500; color: var(--muted); }
  .rpe-cell span:hover i { transform: translateY(-2px); }
  .rpe-cell.on i { background: var(--tone); }
  .rpe-cell input:checked + span b { color: var(--text); font-weight: 600; }
  .rpe-cell input:checked + span i { box-shadow: 0 0 0 2px var(--card), 0 0 0 3px var(--tone); }
  .rpe-ends { display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); }
  .rpe-readout { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: 10px; background: #F8FAFC; border: 1px solid var(--border); }
  .rpe-readout .mono { font-size: 20px; font-weight: 600; }
  .rpe-readout p { font-size: 13px; color: var(--muted); }
  .rpe-readout strong { color: var(--text); display: block; font-size: 14px; }

  .range-wrap { display: flex; align-items: center; gap: 14px; }
  input[type="range"] { flex: 1; accent-color: var(--primary); height: 24px; }
  .range-val { min-width: 56px; text-align: right; font-weight: 600; font-size: 16px; }
  textarea.input { resize: vertical; min-height: 84px; line-height: 1.5; }
  .form-actions { display: flex; justify-content: flex-end; gap: 10px; padding-top: 24px; margin-top: 24px; border-top: 1px solid var(--border); flex-wrap: wrap; }

  .preview { position: sticky; top: 24px; display: flex; flex-direction: column; gap: 20px; }
  .load-big { display: flex; align-items: baseline; gap: 6px; }
  .load-big b { font-size: 48px; font-weight: 600; letter-spacing: -0.03em; line-height: 1; }
  .load-big span { font-size: 16px; color: var(--muted); }
  .formula { font-size: 13px; color: var(--muted); }
  .stat-list { list-style: none; display: flex; flex-direction: column; border-top: 1px solid var(--border); }
  .stat-list li { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--border); }
  .stat-list li:last-child { border-bottom: none; padding-bottom: 0; }
  .stat-list .label { font-size: 13px; color: var(--muted); }
  .stat-list .value { font-weight: 600; display: flex; align-items: center; gap: 8px; }
  .delta { font-size: 12px; color: var(--muted); font-weight: 500; }
  .note { font-size: 13px; line-height: 1.6; padding: 14px; border-radius: 10px; background: #F8FAFC; border: 1px solid var(--border); text-wrap: pretty; }
  .note.warn { background: #FFFBF3; border-color: #F3DDB8; }
  .note.danger { background: #FDF5F5; border-color: #F0CFCF; }

  .mobile-sticky-preview {
    display: none; position: fixed; bottom: 0; left: 0; right: 0; z-index: 40;
    background: var(--card); border-top: 1px solid var(--border);
    box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.08);
    padding: 10px 16px; align-items: center; justify-content: space-between; gap: 12px;
  }
  .mobile-sticky-preview strong { font-size: 15px; }
  .mobile-sticky-preview span.lbl { display: block; font-size: 11px; color: var(--muted); }

  @media (max-width: 900px) {
    .mobile-sticky-preview { display: flex; }
    main { padding-bottom: 84px; }
  }

  .table-wrap { margin-bottom: -24px; }
  tbody tr:last-child td { border-bottom: none; }
  tr.new td { animation: flash 1.8s ease; }
  @keyframes flash { from { background: #EEF2FA; } to { background: transparent; } }
  .tag-new { font-size: 11px; font-weight: 600; color: var(--primary); background: #EEF2FA; padding: 2px 6px; border-radius: 4px; margin-left: 6px; }

  @media (max-width: 1080px) { .split { grid-template-columns: 1fr; } .preview { position: static; } }
  @media (max-width: 600px) {
    .sports { grid-template-columns: repeat(3, 1fr); }
    .row-2 { grid-template-columns: 1fr; }
    .form-actions .btn { flex: 1; }
    header.top .btn { width: 100%; }
  }
</style>
@endpush

@php
  $icons = [
    'Lari' => '<path d="M13 4a1.5 1.5 0 1 0 0-.01M7 21l3-6 3 2v4M10 15l1-5 4 2 3-1M8 10l3-1"/>',
    'Gym' => '<path d="M6 7v10M18 7v10M3 10v4M21 10v4M6 12h12"/>',
    'Sepeda' => '<circle cx="6" cy="16" r="3.5"/><circle cx="18" cy="16" r="3.5"/><path d="M6 16l4-7h5l3 7M10 9l2 7M9 6h3"/>',
    'Renang' => '<path d="M3 17c2 0 2-1.5 4.5-1.5S9.5 17 12 17s2-1.5 4.5-1.5S18.5 17 21 17M7 13l4-5 4 3M16 7.5a1.5 1.5 0 1 0 0-.01"/>',
    'Futsal' => '<circle cx="12" cy="12" r="9"/><path d="M12 7l4 3-1.5 4.5h-5L8 10z"/>',
    'Lainnya' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
  ];
  $selectedSport = old('sport_type', 'Lari');
  $selectedRpe = (int) old('rpe', 7);
  $newWorkoutId = session('new_workout_id');
@endphp

<header class="top reveal">
  <div>
    <div class="crumb"><a href="{{ route('dashboard') }}">Dashboard AI</a><span aria-hidden="true">/</span><span>Catat Latihan</span></div>
    <h1>Catat Latihan</h1>
    <p>Masukkan sesi latihanmu, AI akan menghitung ulang kesiapan tubuh untuk besok.</p>
  </div>
  <a class="btn btn-ghost" href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
</header>

<div class="split">
  <section class="card reveal" style="animation-delay:.05s" aria-labelledby="form-title">
    <div class="card-head">
      <h2 id="form-title">Detail Sesi</h2>
      <span class="hint">Semua kolom wajib kecuali catatan</span>
    </div>

    <form class="workout-form" id="logForm" method="POST" action="{{ route('workouts.store') }}" data-preview-url="{{ route('workouts.preview') }}" novalidate>
      @csrf
      <fieldset>
        <legend>Jenis Olahraga</legend>
        <div class="sports">
          @foreach ($sportTypes as $sport)
            <label class="sport-chip">
              <input type="radio" name="sport_type" value="{{ $sport }}" {{ $selectedSport === $sport ? 'checked' : '' }} />
              <span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$sport] !!}</svg>
                {{ $sport }}
              </span>
            </label>
          @endforeach
        </div>
        @error('sport_type') <span class="error">{{ $message }}</span> @enderror
      </fieldset>

      <fieldset>
        <legend class="sr-only">Waktu dan durasi</legend>
        <div class="row-2">
          <div class="field">
            <label class="field-label" for="workout_date">Tanggal</label>
            <input class="input mono @error('workout_date') is-invalid @enderror" type="date" id="workout_date" name="workout_date" value="{{ old('workout_date', $todayIso) }}" max="{{ $todayIso }}" required />
            <span class="error" id="dateErr" aria-live="polite">@error('workout_date'){{ $message }}@enderror</span>
          </div>
          <div class="field">
            <label class="field-label" for="duration_min">Durasi <span class="hint">5–300 menit</span></label>
            <div class="stepper">
              <button type="button" data-step="-5" aria-label="Kurangi 5 menit">−</button>
              <input class="mono" type="number" id="duration_min" name="duration_min" value="{{ old('duration_min', 45) }}" min="5" max="300" step="5" inputmode="numeric" required aria-describedby="durErr" />
              <span class="unit">mnt</span>
              <button type="button" data-step="5" aria-label="Tambah 5 menit">+</button>
            </div>
            <div class="presets" aria-label="Pilihan cepat durasi">
              <button type="button" data-preset="30">30 mnt</button>
              <button type="button" data-preset="45">45 mnt</button>
              <button type="button" data-preset="60">60 mnt</button>
              <button type="button" data-preset="90">90 mnt</button>
            </div>
            <span class="error" id="durErr" aria-live="polite">@error('duration_min'){{ $message }}@enderror</span>
          </div>
        </div>
      </fieldset>

      <fieldset>
        <legend>Seberapa Berat Sesi Ini? <span class="hint">Skala 1 (sangat ringan) sampai 10 (maksimal)</span></legend>
        <div class="rpe-scale" id="rpeScale" data-initial="{{ $selectedRpe }}"></div>
        <div class="rpe-ends"><span>Sangat ringan</span><span>Maksimal</span></div>
        <div class="rpe-readout" aria-live="polite">
          <span class="mono" id="rpeNum">{{ $selectedRpe }}</span>
          <p><strong id="rpeName">Sangat berat</strong><span id="rpeDesc">Napas berat, sulit bicara lebih dari beberapa kata.</span></p>
        </div>
        @error('rpe') <span class="error">{{ $message }}</span> @enderror
      </fieldset>

      <fieldset>
        <legend class="sr-only">Pemulihan</legend>
        <div class="field">
          <label class="field-label" for="sleep_quality">Kualitas Tidur Semalam <span class="hint" id="sleepHint">Cukup nyenyak</span></label>
          <div class="range-wrap">
            <input type="range" id="sleep_quality" name="sleep_quality" min="1" max="10" value="{{ old('sleep_quality', 7) }}" aria-describedby="sleepHint" />
            <span class="range-val mono"><span id="sleepVal">{{ old('sleep_quality', 7) }}</span>/10</span>
          </div>
          @error('sleep_quality') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
          <label class="field-label" for="notes">Catatan <span class="hint"><span id="noteCount" class="mono">{{ mb_strlen((string) old('notes', '')) }}</span>/200</span></label>
          <textarea class="input" id="notes" name="notes" maxlength="200" placeholder="Contoh: interval 6×400 m, betis kanan agak kencang">{{ old('notes') }}</textarea>
          @error('notes') <span class="error">{{ $message }}</span> @enderror
        </div>
      </fieldset>

      <div class="form-actions">
        <button type="reset" class="btn btn-ghost">Reset</button>
        <button type="submit" class="btn btn-primary">Simpan &amp; Hitung Ulang</button>
      </div>
    </form>
  </section>

  <aside class="card preview reveal" style="animation-delay:.1s" aria-labelledby="preview-title" aria-live="polite">
    <div class="card-head" style="margin-bottom:0">
      <h2 id="preview-title">Perkiraan Dampak Sesi</h2>
      <span class="hint">Langsung</span>
    </div>

    <div>
      <span class="card-title">Beban Sesi</span>
      <div class="load-big mono" style="margin-top:8px"><b id="pvLoad">315</b><span>poin</span></div>
      <p class="formula mono" id="pvFormula">45 mnt × intensitas 7</p>
    </div>

    <ul class="stat-list">
      <li>
        <span class="label">Total beban 7 hari</span>
        <span class="value mono"><span id="pv7d">{{ number_format($initialPreview['acute_load_7d'], 0, ',', '.') }}</span><span class="delta" id="pv7dDelta">{{ $initialPreview['delta_7d'] >= 0 ? '+' : '' }}{{ number_format($initialPreview['delta_7d'], 0, ',', '.') }}</span></span>
      </li>
      <li>
        <span class="label">Rasio lonjakan beban</span>
        <span class="value"><span class="mono" id="pvAcwr">{{ $initialPreview['acwr_ready'] ? number_format($initialPreview['acwr'], 2) : 'Data belum cukup' }}</span><span class="badge badge-safe" id="pvBadge">Aman</span></span>
      </li>
      <li>
        <span class="label">Prediksi kesiapan</span>
        <span class="value"><span class="mono" id="pvScore">{{ number_format($initialPreview['readiness_score'], 1) }}</span><span class="badge {{ $initialPreview['zone_badge'] }}" id="pvZone">{{ $initialPreview['zone_label'] }}</span></span>
      </li>
    </ul>

    <div id="pvAcwrTrackWrap" class="acwr-meter-wrap">
      <div class="acwr-track" aria-hidden="true"><i id="pvMarker" style="left:50%"></i></div>
      <div class="acwr-labels mono" aria-hidden="true">
        <span>0.40</span>
        <span style="left:22.2%">0.80</span>
        <span style="left:50%">1.30</span>
        <span style="left:61.1%">1.50</span>
        <span>2.20</span>
      </div>
    </div>

    <p class="note" id="pvNote">{{ $initialPreview['prescription_text'] }}</p>
  </aside>
</div>

<div class="mobile-sticky-preview" aria-live="polite">
  <div>
    <span class="lbl">Beban Sesi</span>
    <strong class="mono"><span id="mobLoad">{{ number_format($initialPreview['session_load'], 0, ',', '.') }}</span> poin</strong>
  </div>
  <div style="text-align:right">
    <span class="lbl">Prediksi Kesiapan</span>
    <span style="display:inline-flex;align-items:center;gap:6px">
      <strong class="mono" id="mobScore">{{ number_format($initialPreview['readiness_score'], 1) }}</strong>
      <span class="badge {{ $initialPreview['zone_badge'] }}" id="mobZone">{{ $initialPreview['zone_label'] }}</span>
    </span>
  </div>
</div>

<script id="initialPreviewData" type="application/json">@json($initialPreview)</script>

<section class="card reveal" style="animation-delay:.15s" aria-labelledby="week-title">
  <div class="card-head">
    <h3 id="week-title">Sesi Tercatat Minggu Ini</h3>
    <span class="hint mono">{{ $weekRangeLabel }} · {{ number_format($base7d, 0, ',', '.') }} poin</span>
  </div>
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
        </tr>
      </thead>
      <tbody>
        @forelse ($weekSessions as $s)
          <tr @if($newWorkoutId && $s->id === $newWorkoutId) class="new" @endif>
            <td class="mono">{{ $s->workout_date->locale('id')->translatedFormat('j M Y') }}</td>
            <td>
              <span class="sport"><i aria-hidden="true"></i><span>{{ $s->sport_type }}</span></span>
              @if ($newWorkoutId && $s->id === $newWorkoutId)
                <span class="tag-new">Baru</span>
              @endif
            </td>
            <td class="num mono">{{ $s->duration_min }} mnt</td>
            <td class="num mono">{{ $s->rpe }}/10</td>
            <td class="num mono">{{ $s->sleep_quality }}/10</td>
            <td class="num mono"><strong>{{ number_format($s->session_load, 0, ',', '.') }}</strong></td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="muted" style="text-align:center;padding:24px">Belum ada sesi dalam 7 hari terakhir.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>

@push('scripts')
<script src="{{ asset('js/workout-form.js') }}"></script>
@endpush
</x-layouts.app>
