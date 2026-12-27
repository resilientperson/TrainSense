(() => {
  const root = document.getElementById('fuzzyApp');
  if (!root) return;

  const C = {
    muted: '#94A3B8', primary: '#1E3A8A', warn: '#B45309',
    safe: '#0F766E', danger: '#991B1B', border: '#E2E8F0',
    text: '#0F172A', sub: '#64748B',
  };

  const LO = parseFloat(root.dataset.lo || '1200');
  const HI = parseFloat(root.dataset.hi || '1800');
  const TODAY = {
    load: Math.min(3000, Math.max(0, parseFloat(root.dataset.load || '1560'))),
    acwr: Math.min(2.0, Math.max(0.4, parseFloat(root.dataset.acwr || '1.28'))),
    fat: Math.min(10.0, Math.max(0.0, parseFloat(root.dataset.fat || '7.0'))),
  };

  const down = (x, a, b) => (x <= a ? 1 : x >= b ? 0 : (b - x) / (b - a));
  const up = (x, a, b) => (x <= a ? 0 : x >= b ? 1 : (x - a) / (b - a));
  const trap = (x, a, b, c, d) => Math.max(0, Math.min((x - a) / (b - a), 1, (d - x) / (d - c)));
  const tri = (x, a, b, c) => Math.max(0, Math.min((x - a) / (b - a), (c - x) / (c - b)));

  const VARS = [
    {
      key: 'load', name: 'Beban 7 Hari', unit: 'AU', min: 0, max: 3000,
      fmt: (v) => Math.round(v).toLocaleString('id-ID'),
      ticks: [0, 1000, 2000, 3000],
      sets: [
        { name: 'Rendah', fn: (x) => down(x, LO - 400, LO + 200), color: C.muted },
        { name: 'Menengah', fn: (x) => trap(x, LO - 300, LO, HI, HI + 300), color: C.primary },
        { name: 'Tinggi', fn: (x) => up(x, HI, HI + 600), color: C.warn },
      ],
    },
    {
      key: 'acwr', name: 'Rasio Beban', unit: '', min: 0.4, max: 2,
      fmt: (v) => v.toFixed(2),
      ticks: [0.4, 0.8, 1.2, 1.6, 2.0],
      sets: [
        { name: 'Rendah', fn: (x) => down(x, 0.6, 0.9), color: C.muted },
        { name: 'Aman', fn: (x) => trap(x, 0.7, 0.8, 1.2, 1.4), color: C.primary },
        { name: 'Tinggi', fn: (x) => up(x, 1.2, 1.5), color: C.warn },
      ],
    },
    {
      key: 'fat', name: 'Kelelahan', unit: '/10', min: 0, max: 10,
      fmt: (v) => v.toFixed(1),
      ticks: [0, 2.5, 5, 7.5, 10],
      sets: [
        { name: 'Rendah', fn: (x) => down(x, 3, 5), color: C.muted },
        { name: 'Sedang', fn: (x) => tri(x, 3, 5.5, 8), color: C.primary },
        { name: 'Tinggi', fn: (x) => up(x, 6, 9), color: C.warn },
      ],
    },
  ];

  const OUT = {
    R: { name: 'Rendah', color: C.danger, z: (a) => 60 - 40 * a, fn: (z) => down(z, 20, 60) },
    S: { name: 'Sedang', color: C.warn, z: (a) => 38 + 30.5 * a, fn: (z) => up(z, 38, 68.5) },
    T: { name: 'Tinggi', color: C.safe, z: (a) => 60 + 35 * a, fn: (z) => up(z, 60, 95) },
  };
  const RULES = [
    ['TTS', 'TSS', 'SSR'],
    ['TSR', 'TSR', 'SRR'],
    ['SSR', 'SRR', 'RRR'],
  ];

  const ZONES = [
    { max: 35, label: 'ZONA ISTIRAHAT', cls: 'danger', title: 'Istirahat total disarankan', text: 'Tubuh butuh pemulihan penuh. Hindari latihan berat, prioritaskan tidur 8 jam, hidrasi, dan peregangan ringan bila perlu.' },
    { max: 60, label: 'ZONA EASY', cls: 'warn', title: 'Pemulihan aktif', text: 'Lakukan pemulihan aktif 25–30 menit seperti jalan santai atau stretching dengan usaha ringan (skala 1–4).' },
    { max: 80, label: 'ZONA NORMAL', cls: 'safe', title: 'Latihan normal', text: 'Kondisi baik untuk sesi biasa 45–60 menit dengan usaha sedang (skala 5–7). Tetap jaga pemanasan.' },
    { max: 101, label: 'ZONA INTENSIF', cls: 'primary', title: 'Siap sesi berat', text: 'Kesiapan tinggi. Cocok untuk sesi interval atau latihan intensif (skala 8) selama beban mingguan tetap terkendali.' },
  ];
  const zoneOf = (s) => ZONES.find((z) => s < z.max);

  const SCENARIOS = [
    { id: 'today', label: 'Data hari ini', v: TODAY },
    { id: 'rest', label: 'Setelah istirahat 2 hari', v: { load: Math.max(0, Math.round(LO)), acwr: 1.02, fat: 4.0 } },
    { id: 'hard', label: 'Tambah 1 sesi keras', v: { load: Math.min(3000, Math.round(HI + 180)), acwr: 1.52, fat: 8.4 } },
    { id: 'light', label: 'Minggu ringan', v: { load: Math.max(0, Math.round(LO - 300)), acwr: 0.85, fat: 2.5 } },
  ];

  function compute(inp) {
    const mu = VARS.map((v) => v.sets.map((s) => s.fn(inp[v.key])));
    const rules = [];
    let n = 0;
    for (let i = 0; i < 3; i++) {
      for (let j = 0; j < 3; j++) {
        for (let k = 0; k < 3; k++) {
          const out = RULES[i][j][k];
          const a = Math.min(mu[0][i], mu[1][j], mu[2][k]);
          rules.push({ id: ++n, i, j, k, out, a, z: a > 0 ? OUT[out].z(a) : null });
        }
      }
    }
    const act = rules.filter((r) => r.a > 0);
    const num = act.reduce((s, r) => s + r.a * r.z, 0);
    const den = act.reduce((s, r) => s + r.a, 0);
    return { mu, rules, act, num, den, score: den ? num / den : 0 };
  }

  const $ = (id) => document.getElementById(id);
  const f2 = (v) => v.toFixed(2);
  const f3 = (v) => v.toFixed(3);
  const state = { ...TODAY };
  const todayScore = compute(TODAY).score;
  const els = { load: $('inLoad'), acwr: $('inAcwr'), fat: $('inFat') };

  const scenariosEl = $('scenarios');
  scenariosEl.innerHTML = SCENARIOS.map(
    (s) => `<button type="button" data-id="${s.id}" aria-pressed="${s.id === 'today'}">${s.label}</button>`
  ).join('');

  $('mfGrid').innerHTML = VARS.map(
    (v, vi) => `
    <div class="mf">
      <h3><span>${v.name}</span><span class="mono" id="mfVal${vi}"></span></h3>
      <svg viewBox="0 0 300 130" role="img" aria-label="Kurva keanggotaan ${v.name}" id="mfSvg${vi}"></svg>
      <ul class="degrees" id="mfDeg${vi}"></ul>
    </div>`
  ).join('');

  const LOAD_NAMES = VARS[0].sets.map((s) => s.name);
  const ACWR_NAMES = VARS[1].sets.map((s) => s.name);
  const FAT_NAMES = VARS[2].sets.map((s) => s.name);

  $('matrices').innerHTML = LOAD_NAMES.map(
    (ln, i) => `
    <div class="matrix" id="mx${i}">
      <div class="matrix-title"><span>Beban ${ln}</span><span class="mono" id="mxMu${i}"></span></div>
      <div class="grid" role="table" aria-label="Aturan untuk beban ${ln}">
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

  function mfSvg(v, val, mu) {
    const W = 300, H = 130, pl = 4, pr = 4, pt = 8, pb = 22, iw = W - pl - pr, ih = H - pt - pb;
    const X = (x) => pl + ((x - v.min) / (v.max - v.min)) * iw;
    const Y = (m) => pt + (1 - m) * ih;
    let s = `<line x1="${pl}" x2="${W - pr}" y1="${Y(0)}" y2="${Y(0)}" stroke="${C.border}"/><line x1="${pl}" x2="${W - pr}" y1="${Y(1)}" y2="${Y(1)}" stroke="${C.border}" stroke-dasharray="3 3"/>`;
    v.ticks.forEach((t) => {
      s += `<text x="${X(t)}" y="${H - 4}" font-size="10" fill="${C.sub}" text-anchor="${t === v.min ? 'start' : t === v.max ? 'end' : 'middle'}" font-family="IBM Plex Mono">${v.fmt(t)}</text>`;
    });
    v.sets.forEach((set, si) => {
      let d = '';
      for (let p = 0; p <= 150; p++) {
        const x = v.min + ((v.max - v.min) * p) / 150;
        d += (p ? 'L' : 'M') + X(x).toFixed(1) + ' ' + Y(set.fn(x)).toFixed(1);
      }
      const on = mu[si] > 0;
      s += `<path d="${d}" fill="none" stroke="${set.color}" stroke-width="${on ? 2.2 : 1.4}" opacity="${on ? 1 : 0.45}" stroke-linejoin="round"/>`;
    });
    const xv = X(val);
    s += `<line x1="${xv}" x2="${xv}" y1="${pt - 4}" y2="${Y(0)}" stroke="${C.text}" stroke-width="1.5"/>`;
    v.sets.forEach((set, si) => {
      if (mu[si] > 0) {
        s += `<line x1="${pl}" x2="${xv}" y1="${Y(mu[si])}" y2="${Y(mu[si])}" stroke="${set.color}" stroke-dasharray="2 3" opacity=".7"/><circle cx="${xv}" cy="${Y(mu[si])}" r="4" fill="#fff" stroke="${set.color}" stroke-width="2"/>`;
      }
    });
    return s;
  }

  function outSvg(res) {
    const W = 420, H = 190, pl = 6, pr = 6, pt = 12, pb = 26, iw = W - pl - pr, ih = H - pt - pb;
    const X = (z) => pl + (z / 100) * iw;
    const Y = (m) => pt + (1 - m) * ih;
    let s = `<title>Kurva himpunan output kesiapan dan posisi nilai z tiap aturan</title>`;
    [[0, 35, '#FDF5F5'], [35, 60, '#FFFBF3'], [60, 80, '#F3FAF8'], [80, 100, '#F3F6FC']].forEach(([a, b, f]) => {
      s += `<rect x="${X(a)}" y="${pt}" width="${X(b) - X(a)}" height="${ih}" fill="${f}"/>`;
    });
    s += `<line x1="${pl}" x2="${W - pr}" y1="${Y(0)}" y2="${Y(0)}" stroke="${C.border}"/>`;
    [0, 20, 40, 60, 80, 100].forEach((t) => {
      s += `<text x="${X(t)}" y="${H - 8}" font-size="10" fill="${C.sub}" text-anchor="${t === 0 ? 'start' : t === 100 ? 'end' : 'middle'}" font-family="IBM Plex Mono">${t}</text>`;
    });
    Object.values(OUT).forEach((o) => {
      let d = '';
      for (let p = 0; p <= 200; p++) {
        const z = p / 2;
        d += (p ? 'L' : 'M') + X(z).toFixed(1) + ' ' + Y(o.fn(z)).toFixed(1);
      }
      s += `<path d="${d}" fill="none" stroke="${o.color}" stroke-width="1.8" opacity=".85"/>`;
    });
    res.act.forEach((r) => {
      const o = OUT[r.out];
      s += `<line x1="${X(r.z)}" x2="${X(r.z)}" y1="${Y(r.a)}" y2="${Y(0)}" stroke="${o.color}" stroke-dasharray="2 3"/><circle cx="${X(r.z)}" cy="${Y(r.a)}" r="4" fill="#fff" stroke="${o.color}" stroke-width="2"/>`;
    });
    const xz = X(res.score);
    s += `<line x1="${xz}" x2="${xz}" y1="${pt - 6}" y2="${Y(0)}" stroke="${C.primary}" stroke-width="2.5"/><rect x="${Math.min(Math.max(xz - 38, 0), W - 76)}" y="${pt - 2}" width="76" height="20" rx="4" fill="${C.primary}"/><text x="${Math.min(Math.max(xz, 38), W - 38)}" y="${pt + 12}" text-anchor="middle" font-size="11" font-weight="600" fill="#fff" font-family="IBM Plex Mono">Skor ${res.score.toFixed(1)}</text>`;
    return s;
  }

  function cond(r) {
    return `<span class="cond">Beban <b>${LOAD_NAMES[r.i]}</b> · Rasio <b>${ACWR_NAMES[r.j]}</b> · Lelah <b>${FAT_NAMES[r.k]}</b></span>`;
  }

  function render() {
    const res = compute(state);
    $('vLoad').textContent = Math.round(state.load);
    $('vAcwr').textContent = f2(state.acwr);
    $('vFat').textContent = state.fat.toFixed(1);

    VARS.forEach((v, vi) => {
      const val = state[v.key], mu = res.mu[vi];
      $('mfVal' + vi).textContent = v.fmt(val) + (v.unit ? ' ' + v.unit : '');
      $('mfSvg' + vi).innerHTML = mfSvg(v, val, mu);
      $('mfDeg' + vi).innerHTML = v.sets.map(
        (s, si) => `
        <li class="${mu[si] ? '' : 'zero'}"><i class="sw" style="background:${s.color}"></i><span>${s.name}</span>
        <span class="bar"><i style="width:${mu[si] * 100}%;background:${s.color}"></i></span><span class="mono">${f2(mu[si])}</span></li>`
      ).join('');
    });

    res.rules.forEach((r) => {
      const el = $(`c${r.i}${r.j}${r.k}`), o = OUT[r.out];
      el.querySelector('.out').textContent = 'R' + r.id + ' · ' + o.name.slice(0, 3).toUpperCase();
      el.querySelector('.a').textContent = r.a > 0 ? Math.round(r.a * 100) + '%' : '—';
      el.classList.toggle('on', r.a > 0);
      el.style.setProperty('--c', o.color);
      el.style.background = r.a > 0 ? `color-mix(in srgb, ${o.color} ${Math.round(6 + r.a * 22)}%, #fff)` : '';
    });

    LOAD_NAMES.forEach((_, i) => {
      $('mxMu' + i).textContent = Math.round(res.mu[0][i] * 100) + '% cocok';
      $('mx' + i).classList.toggle('dim', res.mu[0][i] === 0);
    });

    $('activeRows').innerHTML = res.act.slice().sort((a, b) => b.a - a.a).map(
      (r) => `
      <tr><td class="mono">R${r.id}</td><td>${cond(r)}</td>
      <td><span class="badge badge-${r.out === 'R' ? 'danger' : r.out === 'S' ? 'warn' : 'safe'}">Kesiapan ${OUT[r.out].name}</span></td>
      <td class="num mono">${f3(r.a)}</td><td class="num mono">${f2(r.z)}</td><td class="num mono">${f2(r.a * r.z)}</td></tr>`
    ).join('');

    $('num').textContent = f2(res.num);
    $('den').textContent = f3(res.den);
    $('zStar').textContent = res.score.toFixed(1);
    $('expanded').textContent = '= (' + res.act.map((r) => `${f3(r.a)}×${f2(r.z)}`).join(' + ') + ') / (' + res.act.map((r) => f3(r.a)).join(' + ') + ')';
    $('outSvg').innerHTML = outSvg(res);

    const sc = res.score, z = zoneOf(sc);
    $('score').textContent = sc.toFixed(1);
    $('zoneBadge').className = 'badge badge-' + z.cls;
    $('zoneBadge').textContent = z.label;
    $('mark').style.left = Math.min(100, Math.max(0, sc)) + '%';
    $('ghostMark').style.left = todayScore + '%';

    const d = sc - todayScore;
    $('delta').innerHTML = Math.abs(d) < 0.05
      ? `Sama dengan data hari ini <span class="mono">(${todayScore.toFixed(1)})</span>.`
      : `<b class="mono ${d > 0 ? 'up' : 'down'}">${d > 0 ? '+' : '−'}${Math.abs(d).toFixed(1)}</b> dibanding hari ini <span class="mono">(${todayScore.toFixed(1)})</span>. Garis tipis = posisi hari ini.`;

    const reco = $('reco');
    reco.className = 'note ' + (z.cls === 'primary' ? '' : z.cls);
    reco.innerHTML = `<strong>${z.title}</strong>${z.text}`;

    const top = res.act.reduce((m, r) => (r.a > m.a ? r : m), res.act[0]);
    $('kvRules').textContent = `${res.act.length} dari 27`;
    $('kvTop').textContent = top ? `Skenario #${top.id} (${Math.round(top.a * 100)}%)` : '—';
  }

  function setState(v, id) {
    Object.assign(state, v);
    Object.keys(els).forEach((k) => { els[k].value = state[k]; });
    scenariosEl.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.id === id)));
    render();
  }

  Object.keys(els).forEach((k) =>
    els[k].addEventListener('input', (e) => {
      state[k] = parseFloat(e.target.value);
      const match = SCENARIOS.find((s) => Object.keys(s.v).every((key) => Math.abs(s.v[key] - state[key]) < 1e-6));
      scenariosEl.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(match ? b.dataset.id === match.id : false)));
      render();
    })
  );

  scenariosEl.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const s = SCENARIOS.find((x) => x.id === b.dataset.id);
    if (s) setState(s.v, s.id);
  });

  $('resetBtn').addEventListener('click', () => setState(TODAY, 'today'));

  render();
})();
