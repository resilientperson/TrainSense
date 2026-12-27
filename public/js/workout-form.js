(() => {
  const form = document.getElementById('logForm');
  if (!form) return;

  const RPE = [
    ['Sangat ringan', 'Hampir tanpa usaha, seperti jalan santai.'],
    ['Ringan', 'Bisa ngobrol dengan nyaman sepanjang sesi.'],
    ['Sedang', 'Napas mulai terasa, masih bisa bicara lancar.'],
    ['Agak berat', 'Berkeringat, bicara mulai terputus-putus.'],
    ['Berat', 'Butuh fokus untuk mempertahankan tempo.'],
    ['Berat+', 'Napas dalam, hanya bisa bicara kalimat pendek.'],
    ['Sangat berat', 'Napas berat, sulit bicara lebih dari beberapa kata.'],
    ['Sangat berat+', 'Hanya bisa bertahan dalam waktu singkat.'],
    ['Hampir maksimal', 'Di ambang batas, tidak bisa bicara.'],
    ['Maksimal', 'Usaha penuh, tidak mungkin lebih keras lagi.'],
  ];
  const SLEEP = [
    'Sangat buruk', 'Sangat buruk', 'Buruk', 'Buruk', 'Kurang',
    'Cukup', 'Cukup nyenyak', 'Nyenyak', 'Sangat nyenyak', 'Sempurna',
  ];
  const tone = (n) => (n <= 3 ? '#0F766E' : n <= 6 ? '#1E3A8A' : n <= 8 ? '#B45309' : '#991B1B');
  const fmt = (n) => Number(n).toLocaleString('id-ID');
  const $ = (id) => document.getElementById(id);

  const scale = $('rpeScale');
  const initialRpe = parseInt(scale.dataset.initial || '7', 10);
  RPE.forEach(([name], i) => {
    const n = i + 1;
    scale.insertAdjacentHTML(
      'beforeend',
      `<label class="rpe-cell" style="--tone:${tone(n)}"><input type="radio" name="rpe" value="${n}" ${n === initialRpe ? 'checked' : ''} aria-label="Intensitas ${n}, ${name}"/><span><i style="height:${12 + n * 5}px"></i><b>${n}</b></span></label>`
    );
  });

  const dur = $('duration_min');
  const sleep = $('sleep_quality');
  const notes = $('notes');
  const dateInput = $('workout_date');
  const previewUrl = form.dataset.previewUrl;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  function renderUiLabels() {
    const duration = parseInt(dur.value, 10);
    const rpeInput = form.querySelector('input[name="rpe"]:checked');
    const rpe = rpeInput ? parseInt(rpeInput.value, 10) : 7;
    const sleepVal = parseInt(sleep.value, 10);

    const validDur = Number.isInteger(duration) && duration >= 5 && duration <= 300;
    dur.setAttribute('aria-invalid', String(!validDur));
    $('durErr').textContent = validDur ? '' : 'Durasi harus 5–300 menit.';

    document.querySelectorAll('.rpe-cell').forEach((c, i) => c.classList.toggle('on', i < rpe));
    $('rpeNum').textContent = rpe;
    $('rpeNum').style.color = tone(rpe);
    $('rpeName').textContent = RPE[rpe - 1][0];
    $('rpeDesc').textContent = RPE[rpe - 1][1];
    $('sleepVal').textContent = sleepVal;
    $('sleepHint').textContent = SLEEP[sleepVal - 1];

    return { validDur, duration, rpe, sleepVal };
  }

  function applyPreview(data, duration, rpe) {
    $('pvLoad').textContent = fmt(data.session_load);
    $('pvFormula').textContent = `${duration} mnt × intensitas ${rpe}`;
    $('pv7d').textContent = fmt(data.acute_load_7d);
    const delta = data.delta_7d;
    $('pv7dDelta').textContent = delta === 0 ? '+0 (di luar 7 hari)' : `${delta > 0 ? '+' : ''}${fmt(delta)}`;
    $('pvScore').textContent = Number(data.readiness_score).toFixed(1);

    const zoneEl = $('pvZone');
    zoneEl.className = 'badge ' + data.zone_badge;
    zoneEl.textContent = data.zone_label;

    const mobLoad = $('mobLoad');
    const mobScore = $('mobScore');
    const mobZone = $('mobZone');
    if (mobLoad) mobLoad.textContent = fmt(data.session_load);
    if (mobScore) mobScore.textContent = Number(data.readiness_score).toFixed(1);
    if (mobZone) {
      mobZone.className = 'badge ' + data.zone_badge;
      mobZone.textContent = data.zone_label;
    }

    const flags = data.safety_flags || {};
    const badge = $('pvBadge');
    const trackWrap = $('pvAcwrTrackWrap');
    const note = $('pvNote');

    if (data.acwr_ready) {
      $('pvAcwr').textContent = Number(data.acwr).toFixed(2);
      trackWrap.style.display = 'flex';
      $('pvMarker').style.left = Math.min(100, Math.max(0, ((data.acwr - 0.4) / 1.8) * 100)) + '%';

      const status = flags.acwr_status || 'safe';
      badge.className = 'badge badge-' + (status === 'danger' ? 'danger' : status === 'warn' ? 'warn' : 'safe');
      badge.textContent = status === 'danger' ? 'Bahaya' : status === 'warn' ? 'Waspada' : 'Aman';
      note.className = 'note' + (status === 'danger' ? ' danger' : status === 'warn' ? ' warn' : '');
    } else {
      $('pvAcwr').textContent = 'Data belum cukup';
      trackWrap.style.display = 'none';
      if (flags.over_level_limit) {
        badge.className = 'badge badge-warn';
        badge.textContent = 'Melebihi batas';
        note.className = 'note warn';
      } else {
        badge.className = 'badge badge-primary';
        badge.textContent = `${data.data_age_days || 0}/21 hari`;
        note.className = 'note';
      }
    }

    note.textContent = data.prescription_text || '—';
  }

  let debounceTimer = null;
  let controller = null;

  async function fetchPreview() {
    const { validDur, duration, rpe, sleepVal } = renderUiLabels();
    if (!validDur || !dateInput.value || !previewUrl) return;

    const sport = form.querySelector('input[name="sport_type"]:checked')?.value || 'Lari';
    const excludeId = form.dataset.excludeId ? parseInt(form.dataset.excludeId, 10) : null;
    if (controller) controller.abort();
    controller = new AbortController();

    try {
      const payload = {
        sport_type: sport,
        workout_date: dateInput.value,
        duration_min: duration,
        rpe,
        sleep_quality: sleepVal,
      };
      if (excludeId) payload.exclude_id = excludeId;

      const res = await fetch(previewUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify(payload),
        signal: controller.signal,
      });
      if (!res.ok) return;
      const data = await res.json();
      applyPreview(data, duration, rpe);
    } catch (err) {
      if (err.name !== 'AbortError') {
        // biarkan nilai terakhir tetap tampil jika jaringan gagal sementara
      }
    }
  }

  function schedulePreview() {
    renderUiLabels();
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchPreview, 120);
  }

  form.addEventListener('input', schedulePreview);
  form.addEventListener('change', schedulePreview);
  document.querySelectorAll('[data-step]').forEach((b) =>
    b.addEventListener('click', () => {
      const cur = parseInt(dur.value, 10) || 0;
      dur.value = Math.min(300, Math.max(5, cur + parseInt(b.dataset.step, 10)));
      schedulePreview();
    })
  );
  document.querySelectorAll('[data-preset]').forEach((b) =>
    b.addEventListener('click', () => {
      dur.value = b.dataset.preset;
      schedulePreview();
    })
  );
  notes.addEventListener('input', () => {
    $('noteCount').textContent = notes.value.length;
  });
  form.addEventListener('reset', () =>
    setTimeout(() => {
      $('noteCount').textContent = notes.value.length;
      schedulePreview();
    })
  );

  // Render awal langsung dari data server tanpa round-trip tambahan
  const { duration, rpe } = renderUiLabels();
  const initialEl = $('initialPreviewData');
  if (initialEl) {
    try {
      applyPreview(JSON.parse(initialEl.textContent), duration, rpe);
    } catch (_) {
      fetchPreview();
    }
  }
})();
