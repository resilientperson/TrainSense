(() => {
  const root = document.getElementById('fuzzyApp');
  const bootEl = document.getElementById('fuzzyBootstrap');
  if (!root || !bootEl) return;

  const BOOT = JSON.parse(bootEl.textContent);
  const simulateUrl = root.dataset.simulateUrl;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  const C = {
    muted: '#94A3B8', primary: '#1E3A8A', warn: '#B45309',
    safe: '#0F766E', danger: '#991B1B', border: '#E2E8F0',
    text: '#0F172A', sub: '#64748B',
  };
  const SET_COLORS = [C.muted, C.primary, C.warn];
  const OUT_COLORS = { R: C.danger, S: C.warn, T: C.safe };

  const [LO, HI] = BOOT.levelRange || [1200, 1800];
  const TODAY = {
    load: Math.min(3000, Math.max(0, Number(BOOT.today.load || 0))),
    acwr: Math.min(2.0, Math.max(0.4, Number(BOOT.today.acwr || 1.0))),
    fat: Math.min(10.0, Math.max(0.0, Number(BOOT.today.fat || 2.0))),
  };
  const todayScore = Number(BOOT.initialResult.readiness_score || 0);

  const VARS = [
    { key: 'load', muKey: 'load', name: 'Beban 7 Hari', unit: 'poin', fmt: (v) => Math.round(v).toLocaleString('id-ID') },
    { key: 'acwr', muKey: 'acwr', name: 'Rasio Beban', unit: '', fmt: (v) => Number(v).toFixed(2) },
    { key: 'fat', muKey: 'fatigue', name: 'Kelelahan', unit: '/10', fmt: (v) => Number(v).toFixed(1) },
  ];

  const SCENARIOS = [
    { id: 'today', label: 'Data hari ini', v: TODAY },
    { id: 'rest', label: 'Setelah istirahat 2 hari', v: { load: Math.max(0, Math.round(LO)), acwr: 1.02, fat: 4.0 } },
    { id: 'hard', label: 'Tambah 1 sesi keras', v: { load: Math.min(3000, Math.round(HI + 180)), acwr: 1.52, fat: 8.4 } },
    { id: 'light', label: 'Minggu ringan', v: { load: Math.max(0, Math.round(LO - 300)), acwr: 0.85, fat: 2.5 } },
  ];

  const $ = (id) => document.getElementById(id);
  const f2 = (v) => Number(v).toFixed(2);
  const f3 = (v) => Number(v).toFixed(3);
  const state = { ...TODAY };
  const els = { load: $('inLoad'), acwr: $('inAcwr'), fat: $('inFat') };

  const scenariosEl = $('scenarios');
  scenariosEl.innerHTML = SCENARIOS.map(
    (s) => `<button type="button" data-id="${s.id}" aria-pressed="${s.id === 'today'}">${s.label}</button>`
  ).join('');

  $('mfGrid').innerHTML = VARS.map(
    (v, vi) => `
    <div class="mf">
      <h3><span>${v.name}</span><span class="mono" id="mfVal${vi}"></span></h3>
      <svg viewBox="0 0 300 130" role="img" aria-label="Kurva ${v.name}" id="mfSvg${vi}"></svg>
      <ul class="degrees" id="mfDeg${vi}"></ul>
    </div>`
  ).join('');

  const LOAD_NAMES = BOOT.curves.load.sets.map((s) => s.name);
  const ACWR_NAMES = BOOT.curves.acwr.sets.map((s) => s.name);
  const FAT_NAMES = BOOT.curves.fat.sets.map((s) => s.name);

  $('matrices').innerHTML = LOAD_NAMES.map(
    (ln, i) => `
    <div class="matrix" id="mx${i}">
      <div class="matrix-title"><span>Beban ${ln}</span><span class="mono" id="mxMu${i}"></span></div>
      <div class="grid" role="table" aria-label="Skenario untuk beban ${ln}">
        <div role="row" style="display:contents">
          <span class="h" role="columnheader"><span class="sr-only">Rasio Beban / Kelelahan</span></span>
          ${FAT_NAMES.map((f) => `<span class="h" role="columnheader">Lelah ${f}</span>`).join('')}
        </div>
        ${ACWR_NAMES.map(
          (an, j) => `
          <div role="row" style="display:contents">
            <span class="h row" role="rowheader">Rasio ${an}</span>
            ${[0, 1, 2].map((k) => `<div class="cell" role="cell" id="c${i}${j}${k}"><span class="out mono"></span><span class="a mono"></span></div>`).join('')}
          </div>`
        ).join('')}
      </div>
    </div>`
  ).join('');

  function mfSvg(curveDef, val, mu, fmt) {
    const W = 300, H = 130, pl = 4, pr = 4, pt = 8, pb = 22, iw = W - pl - pr, ih = H - pt - pb;
    const X = (x) => pl + ((x - curveDef.min) / (curveDef.max - curveDef.min)) * iw;
    const Y = (m) => pt + (1 - m) * ih;
    let s = `<line x1="${pl}" x2="${W - pr}" y1="${Y(0)}" y2="${Y(0)}" stroke="${C.border}"/><line x1="${pl}" x2="${W - pr}" y1="${Y(1)}" y2="${Y(1)}" stroke="${C.border}" stroke-dasharray="3 3"/>`;
    curveDef.ticks.forEach((t) => {
      s += `<text x="${X(t)}" y="${H - 4}" font-size="10" fill="${C.sub}" text-anchor="${t === curveDef.min ? 'start' : t === curveDef.max ? 'end' : 'middle'}" font-family="IBM Plex Mono">${fmt(t)}</text>`;
    });
    curveDef.sets.forEach((set, si) => {
      const color = SET_COLORS[si] || C.primary;
      const d = set.points.map(([px, py], idx) => `${idx ? 'L' : 'M'}${X(px).toFixed(1)} ${Y(py).toFixed(1)}`).join('');
      const on = mu[si] > 0;
      s += `<path d="${d}" fill="none" stroke="${color}" stroke-width="${on ? 2.2 : 1.4}" opacity="${on ? 1 : 0.45}" stroke-linejoin="round"/>`;
    });
    const xv = X(val);
    s += `<line x1="${xv}" x2="${xv}" y1="${pt - 4}" y2="${Y(0)}" stroke="${C.text}" stroke-width="1.5"/>`;
    curveDef.sets.forEach((_, si) => {
      const color = SET_COLORS[si] || C.primary;
      if (mu[si] > 0) {
        s += `<line x1="${pl}" x2="${xv}" y1="${Y(mu[si])}" y2="${Y(mu[si])}" stroke="${color}" stroke-dasharray="2 3" opacity=".7"/><circle cx="${xv}" cy="${Y(mu[si])}" r="4" fill="#fff" stroke="${color}" stroke-width="2"/>`;
      }
    });
    return s;
  }

  function outSvg(res) {
    const W = 420, H = 190, pl = 6, pr = 6, pt = 12, pb = 26, iw = W - pl - pr, ih = H - pt - pb;
    const X = (z) => pl + (z / 100) * iw;
    const Y = (m) => pt + (1 - m) * ih;
    let s = `<title>Kurva skor kesiapan dan posisi nilai tiap skenario</title>`;
    [[0, 35, '#FDF5F5'], [35, 60, '#FFFBF3'], [60, 80, '#F3FAF8'], [80, 100, '#F3F6FC']].forEach(([a, b, f]) => {
      s += `<rect x="${X(a)}" y="${pt}" width="${X(b) - X(a)}" height="${ih}" fill="${f}"/>`;
    });
    s += `<line x1="${pl}" x2="${W - pr}" y1="${Y(0)}" y2="${Y(0)}" stroke="${C.border}"/>`;
    [0, 20, 40, 60, 80, 100].forEach((t) => {
      s += `<text x="${X(t)}" y="${H - 8}" font-size="10" fill="${C.sub}" text-anchor="${t === 0 ? 'start' : t === 100 ? 'end' : 'middle'}" font-family="IBM Plex Mono">${t}</text>`;
    });
    Object.entries(BOOT.curves.output).forEach(([key, def]) => {
      const color = OUT_COLORS[key] || C.primary;
      const d = def.points.map(([px, py], idx) => `${idx ? 'L' : 'M'}${X(px).toFixed(1)} ${Y(py).toFixed(1)}`).join('');
      s += `<path d="${d}" fill="none" stroke="${color}" stroke-width="1.8" opacity=".85"/>`;
    });
    (res.active_rules || []).forEach((r) => {
      const color = OUT_COLORS[r.output] || C.primary;
      s += `<line x1="${X(r.z)}" x2="${X(r.z)}" y1="${Y(r.alpha)}" y2="${Y(0)}" stroke="${color}" stroke-dasharray="2 3"/><circle cx="${X(r.z)}" cy="${Y(r.alpha)}" r="4" fill="#fff" stroke="${color}" stroke-width="2"/>`;
    });
    const xz = X(res.readiness_score);
    s += `<line x1="${xz}" x2="${xz}" y1="${pt - 6}" y2="${Y(0)}" stroke="${C.primary}" stroke-width="2.5"/><rect x="${Math.min(Math.max(xz - 38, 0), W - 76)}" y="${pt - 2}" width="76" height="20" rx="4" fill="${C.primary}"/><text x="${Math.min(Math.max(xz, 38), W - 38)}" y="${pt + 12}" text-anchor="middle" font-size="11" font-weight="600" fill="#fff" font-family="IBM Plex Mono">Skor ${Number(res.readiness_score).toFixed(1)}</text>`;
    return s;
  }

  function renderResult(res) {
    $('vLoad').textContent = Math.round(state.load);
    $('vAcwr').textContent = f2(state.acwr);
    $('vFat').textContent = state.fat.toFixed(1);

    VARS.forEach((v, vi) => {
      const val = state[v.key];
      const mu = res.mu[v.muKey];
      const curveDef = BOOT.curves[v.key];
      $('mfVal' + vi).textContent = v.fmt(val) + (v.unit ? ' ' + v.unit : '');
      $('mfSvg' + vi).innerHTML = mfSvg(curveDef, val, mu, v.fmt);
      $('mfDeg' + vi).innerHTML = curveDef.sets.map(
        (s, si) => `
        <li class="${mu[si] ? '' : 'zero'}"><i class="sw" style="background:${SET_COLORS[si]}"></i><span>${s.name}</span>
        <span class="bar"><i style="width:${mu[si] * 100}%;background:${SET_COLORS[si]}"></i></span><span class="mono">${Math.round(mu[si] * 100)}%</span></li>`
      ).join('');
    });

    (res.all_rules || []).forEach((r) => {
      const el = $(`c${r.i}${r.j}${r.k}`);
      if (!el) return;
      const color = OUT_COLORS[r.output] || C.primary;
      el.querySelector('.out').textContent = r.code + ' · ' + r.output_name.slice(0, 3).toUpperCase();
      el.querySelector('.a').textContent = r.alpha > 0 ? Math.round(r.alpha * 100) + '%' : '—';
      el.classList.toggle('on', r.alpha > 0);
      el.style.setProperty('--c', color);
      el.style.background = r.alpha > 0 ? `color-mix(in srgb, ${color} ${Math.round(6 + r.alpha * 22)}%, #fff)` : '';
    });

    LOAD_NAMES.forEach((_, i) => {
      $('mxMu' + i).textContent = Math.round(res.mu.load[i] * 100) + '% cocok';
      $('mx' + i).classList.toggle('dim', res.mu.load[i] === 0);
    });

    const act = res.active_rules || [];
    $('activeRows').innerHTML = act.map(
      (r) => `
      <tr><td class="mono">${r.code}</td><td><span class="cond">Beban <b>${r.load_set}</b> · Rasio <b>${r.acwr_set}</b> · Lelah <b>${r.fatigue_set}</b></span></td>
      <td><span class="badge badge-${r.output === 'R' ? 'danger' : r.output === 'S' ? 'warn' : 'safe'}">Kesiapan ${r.output_name}</span></td>
      <td class="num mono">${f3(r.alpha)}</td><td class="num mono">${f2(r.z)}</td><td class="num mono">${f2(r.alpha_z)}</td></tr>`
    ).join('');

    $('num').textContent = f2(res.numerator);
    $('den').textContent = f3(res.denominator);
    $('zStar').textContent = Number(res.readiness_score).toFixed(1);
    $('expanded').textContent = '= (' + act.map((r) => `${f3(r.alpha)}×${f2(r.z)}`).join(' + ') + ') / (' + act.map((r) => f3(r.alpha)).join(' + ') + ')';
    $('outSvg').innerHTML = outSvg(res);

    const sc = Number(res.readiness_score);
    $('score').textContent = sc.toFixed(1);
    $('zoneBadge').className = 'badge ' + res.zone_badge;
    $('zoneBadge').textContent = res.zone_label;
    $('mark').style.left = Math.min(100, Math.max(0, sc)) + '%';
    $('ghostMark').style.left = Math.min(100, Math.max(0, todayScore)) + '%';

    const d = sc - todayScore;
    $('delta').innerHTML = Math.abs(d) < 0.05
      ? `Sama dengan data hari ini <span class="mono">(${todayScore.toFixed(1)})</span>.`
      : `<b class="mono ${d > 0 ? 'up' : 'down'}">${d > 0 ? '+' : '−'}${Math.abs(d).toFixed(1)}</b> dibanding hari ini <span class="mono">(${todayScore.toFixed(1)})</span>. Garis tipis = posisi hari ini.`;

    const toneCls = res.zone === 'ISTIRAHAT' ? 'danger' : res.zone === 'EASY' ? 'warn' : res.zone === 'NORMAL' ? 'safe' : '';
    const reco = $('reco');
    reco.className = 'note ' + toneCls;
    const overrideHtml = res.safety_flags?.override_applied && res.safety_flags?.override_reason
      ? `<p style="margin-top:6px;font-size:12px;color:var(--muted)"><strong>Catatan keamanan:</strong> ${res.safety_flags.override_reason}</p>`
      : '';
    reco.innerHTML = `<strong>${res.zone_label}</strong>${res.prescription_text}${overrideHtml}`;

    const top = act[0];
    $('kvRules').textContent = `${act.length} dari 27`;
    $('kvTop').textContent = top ? `Skenario #${top.id} (${Math.round(top.alpha * 100)}%)` : '—';
  }

  let debounceTimer = null;
  let controller = null;

  async function requestSimulation(applyCurrentGuardrails = false) {
    if (!simulateUrl) return;
    if (controller) controller.abort();
    controller = new AbortController();

    try {
      const res = await fetch(simulateUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify({
          acute_load_7d: state.load,
          acwr: state.acwr,
          fatigue_index: state.fat,
          apply_current_guardrails: applyCurrentGuardrails,
        }),
        signal: controller.signal,
      });
      if (!res.ok) return;
      const data = await res.json();
      renderResult(data);
    } catch (err) {
      if (err.name !== 'AbortError') {
        // biarkan tampilan terakhir tetap aktif
      }
    }
  }

  function scheduleSimulation(applyCurrentGuardrails = false) {
    $('vLoad').textContent = Math.round(state.load);
    $('vAcwr').textContent = f2(state.acwr);
    $('vFat').textContent = state.fat.toFixed(1);
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => requestSimulation(applyCurrentGuardrails), 100);
  }

  function setState(v, id) {
    Object.assign(state, v);
    Object.keys(els).forEach((k) => { els[k].value = state[k]; });
    scenariosEl.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.id === id)));
    if (id === 'today') {
      renderResult(BOOT.initialResult);
      return;
    }
    scheduleSimulation(false);
  }

  Object.keys(els).forEach((k) =>
    els[k].addEventListener('input', (e) => {
      state[k] = parseFloat(e.target.value);
      const match = SCENARIOS.find((s) => Object.keys(s.v).every((key) => Math.abs(s.v[key] - state[key]) < 1e-6));
      scenariosEl.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(match ? b.dataset.id === match.id : false)));
      scheduleSimulation();
    })
  );

  scenariosEl.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const s = SCENARIOS.find((x) => x.id === b.dataset.id);
    if (s) setState(s.v, s.id);
  });

  $('resetBtn').addEventListener('click', () => setState(TODAY, 'today'));

  const toggleCalcBtn = $('toggleCalcBtn');
  const calcDetails = $('calcDetails');
  if (toggleCalcBtn && calcDetails) {
    toggleCalcBtn.addEventListener('click', () => {
      const willShow = calcDetails.hidden;
      calcDetails.hidden = !willShow;
      toggleCalcBtn.setAttribute('aria-expanded', String(willShow));
      toggleCalcBtn.textContent = willShow ? 'Sembunyikan perhitungan' : 'Lihat perhitungan';
    });
  }

  // Render awal langsung dari hasil server
  renderResult(BOOT.initialResult);
})();
