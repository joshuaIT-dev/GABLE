/* Learning analytics — mounts into #xp-progress-root (Reports tab). Data: XP-Progress.php 
for ADMIN reports Analytics*/
(function() {
        const API = '../assets/php/XP-Progress.php';
        const PASS = 75,
            AVERAGE = 60; // score >= 75 passed, 60–74 average, below 60 failed
        const FIELD = { college: 'College', program: 'Program', section: 'Section', subject: 'Subject', student: 'Student', instructor: 'Instructor' };
        const MODES = {
            student: {
                label: 'Student',
                fields: ['college', 'program', 'section', 'subject', 'student'],
                metrics: [
                    ['xp_earned', 'XP earned'],
                    ['xp_spent', 'XP spent'],
                    ['completed', 'Completed quiz'],
                    ['score', 'Student avg score']
                ]
            },
            instructor: {
                label: 'Instructors',
                fields: ['college', 'program', 'instructor', 'subject', 'section'],
                needs: { subject: 'instructor', section: 'instructor' },
                metrics: [
                    ['teach_xp', 'XP earned'],
                    ['xp_given', 'XP given'],
                    ['quizzes', 'Quiz created'],
                    ['score', 'Avg quiz score']
                ]
            },
            overall: {
                label: 'Overall',
                fields: ['college', 'program'],
                metrics: [
                    ['xp_earned', 'XP earned'],
                    ['xp_spent', 'XP spent'],
                    ['completed', 'Completed quizzes'],
                    ['score', 'Avg score'],
                    ['year_avg', 'Avg score of year levels'],
                    ['program_xp', 'Per program XP'],
                    ['subject_avg', 'Avg score by subject'],
                    ['section_avg', 'Avg score per section'],
                    ['instructor_xp', 'Per instructor XP']
                ]
            }
        };
        const NS = 'http://www.w3.org/2000/svg';
        const root = document.getElementById('xp-progress-root');
        if (!root) return;
        const st = { mode: 'student', metric: 'xp_earned', f: {} };
        let reqId = 0,
            fieldReq = {};

        const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const fmt = n => Number(n).toLocaleString(undefined, { maximumFractionDigits: 1 });
        const compact = n => Math.abs(n) >= 1000 ? (n / 1000).toFixed(n % 1000 ? 1 : 0).replace('.0', '') + 'k' : String(Math.round(n * 10) / 10);
        const get = async params => {
            const res = await fetch(API + '?' + new URLSearchParams(params), { credentials: 'same-origin' });
            const json = await res.json();
            if (!res.ok || json.error) throw new Error(json.error || 'Request failed');
            return json;
        };

        root.innerHTML = `
    <div class="xpp-head">
      <div><h3 class="xpp-title">Admin insights</h3>
      <p class="xpp-sub" id="xpp-subcaption"></p></div>
      <span class="xpp-pill" id="xpp-sem">&nbsp;</span>
    </div>
    <div class="xpp-filters">
      <div class="xpp-top">
        <label class="xpp-f"><span>View</span><select class="xpp-select" id="xpp-mode" aria-label="View">
          ${Object.entries(MODES).map(([k, v]) => `<option value="${k}">${v.label}</option>`).join('')}</select></label>
        <label class="xpp-f"><span>Metric</span><select class="xpp-select" id="xpp-metric" aria-label="Metric"></select></label>
        <div class="xpp-search">
          <input type="search" id="xpp-q" placeholder="Search student, instructor, college, program" aria-label="Search analytics" autocomplete="off">
          <button type="button" id="xpp-go">Search</button>
          <ul class="xpp-results" id="xpp-results" hidden></ul>
        </div>
      </div>
      <div class="xpp-fields" id="xpp-fields"></div>
    </div>
    <div class="xpp-body" id="xpp-body" aria-live="polite"></div>
    <div class="xpp-foot"><span id="xpp-scope">Live data from the database</span><span id="xpp-foot-r">Reporting period: current semester</span></div>`;

  const $ = id => root.querySelector('#' + id);
  const selMode = $('xpp-mode'), selMetric = $('xpp-metric'), fieldsEl = $('xpp-fields'), body = $('xpp-body');
  const msg = (t, retry) => body.innerHTML = `<div class="xpp-empty"><p>${esc(t)}</p>${retry ? '<button type="button" class="xpp-retry">Try again</button>' : ''}</div>`;
  const selFor = f => fieldsEl.querySelector(`select[data-f="${f}"]`);

  function fillMetrics() {
    const m = MODES[st.mode].metrics;
    if (!m.some(x => x[0] === st.metric)) st.metric = m[0][0];
    selMetric.innerHTML = m.map(([k, l]) => `<option value="${k}">${l}</option>`).join('');
    selMetric.value = st.metric;
    updateSub();
  }
  function updateSub() {   // sub-caption = chosen view + chosen metric, e.g. "Student · XP earned"
    const m = MODES[st.mode].metrics.find(x => x[0] === st.metric);
    $('xpp-subcaption').textContent = MODES[st.mode].label + ' · ' + (m ? m[1] : '');
  }

  function buildFilters() {
    fieldsEl.innerHTML = MODES[st.mode].fields.map(f =>
      `<label class="xpp-f"><span>${FIELD[f]}</span><select class="xpp-select" data-f="${f}" aria-label="${FIELD[f]}"><option value="">All</option></select></label>`).join('');
  }

  const locked = f => { const n = (MODES[st.mode].needs || {})[f]; return n && !st.f[n]; };   // e.g. subject/section wait for an instructor

  async function loadField(f) {
    const sel = selFor(f); if (!sel) return;
    if (locked(f)) { sel.innerHTML = '<option value="">All</option>'; sel.disabled = true; st.f[f] = ''; return; }
    sel.disabled = false;
    const my = fieldReq[f] = (fieldReq[f] || 0) + 1;
    try {
      const { options } = await get({ action: 'options', mode: st.mode, field: f, ...st.f });
      if (my !== fieldReq[f]) return;
      sel.innerHTML = '<option value="">All</option>' + options.map(o => `<option value="${esc(o.value)}">${esc(o.label)}</option>`).join('');
      if (st.f[f] && !options.some(o => String(o.value) === String(st.f[f]))) st.f[f] = '';
      sel.value = st.f[f] || '';
    } catch (e) { sel.innerHTML = '<option value="">Unavailable</option>'; }
  }
  const loadFields = from => Promise.all(MODES[st.mode].fields.slice(from).map(loadField));

  async function loadChart() {
    const my = ++reqId;
    msg('Loading analytics…');
    try {
      const d = await get({ action: 'data', mode: st.mode, metric: st.metric, ...st.f });
      if (my !== reqId) return;
      $('xpp-sem').textContent = d.semester;
      $('xpp-foot-r').textContent = 'Reporting period: ' + d.semester;
      $('xpp-scope').textContent = 'Scope: ' + scopeText();
      render(d);
    } catch (e) { if (my === reqId) msg('Could not load analytics.', true); }
  }
  function scopeText() {
    const parts = MODES[st.mode].fields.map(f => { const s = selFor(f); return s && s.value ? s.options[s.selectedIndex].text : null; }).filter(Boolean);
    return parts.length ? parts.join(' · ') : (st.mode === 'overall' ? 'Whole university' : 'All ' + MODES[st.mode].label.toLowerCase());
  }

  /* ── stats ── */
  function buckets(scores) {
    const p = scores.filter(x => x >= PASS).length, a = scores.filter(x => x >= AVERAGE && x < PASS).length;
    return [{ label: 'Passed', v: p, cls: 'pass' }, { label: 'Average', v: a, cls: 'avg' }, { label: 'Failed', v: scores.length - p - a, cls: 'fail' }];
  }
  function stats(d, pts) {
    if (d.kind === 'score') {
      const n = d.scores.length, pc = v => n ? Math.round(v / n * 100) + '%' : '0%';
      return pts.map(b => [b.label, pc(b.v), b.v + ' of ' + n + ' quizzes']);
    }
    const vals = pts.map(p => p.v), sum = vals.reduce((a, b) => a + b, 0), n = vals.length || 1;
    const hi = pts.reduce((a, p) => (!a || p.v > a.v ? p : a), null), lo = pts.reduce((a, p) => (!a || p.v < a.v ? p : a), null);
    if (d.unit === '%') return [['Overall average', fmt(sum / n) + '%', 'Across ' + pts.length + ' groups'], ['Highest', hi ? fmt(hi.v) + '%' : '—', hi ? hi.label : ''], ['Lowest', lo ? fmt(lo.v) + '%' : '—', lo ? lo.label : '']];
    const unit = d.unit === 'quizzes' ? ' quizzes' : ' XP', grp = d.kind === 'bar' && d.unit === 'XP';
    return [['Total', fmt(sum) + unit, grp ? 'All groups' : 'This semester'], ['Average', fmt(sum / n) + unit, grp ? 'Per group' : 'Per month'], ['Highest', hi ? fmt(hi.v) + unit : '—', hi ? hi.label : '']];
  }

  /* ── svg helpers ── */
  const el = (name, attrs, parent) => { const e = document.createElementNS(NS, name); for (const k in attrs) e.setAttribute(k, attrs[k]); if (parent) parent.appendChild(e); return e; };

  function xyChart(kind, pts, unit) {
    const W = 680, H = 250, L = 46, R = 16, T = 26, B = 34;
    const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', class: 'xpp-svg' });
    const max = Math.max(...pts.map(p => p.v), 1), raw = max / 4, pw = Math.pow(10, Math.floor(Math.log10(raw))), fr = raw / pw;
    const step = Math.max(1, (fr <= 1 ? 1 : fr <= 2 ? 2 : fr <= 5 ? 5 : 10) * pw);   // whole-number ticks
    const top = step * 4, y = v => T + (H - T - B) * (1 - v / top);
    for (let i = 0; i <= 4; i++) {
      const v = top * i / 4;
      el('line', { x1: L, x2: W - R, y1: y(v), y2: y(v), class: 'xpp-grid' }, svg);
      el('text', { x: L - 8, y: y(v) + 4, class: 'xpp-axis', 'text-anchor': 'end' }, svg).textContent = compact(v);
    }
    const slot = (W - L - R) / pts.length, cx = i => L + slot * (i + .5), tip = p => `${p.label}: ${fmt(p.v)}${unit === '%' ? '%' : unit === 'quizzes' ? ' quizzes' : ' XP'}`;
    if (kind === 'bar') {
      const bw = Math.min(46, slot * .55);
      pts.forEach((p, i) => el('title', {}, el('rect', { x: cx(i) - bw / 2, y: y(p.v), width: bw, height: Math.max(0, y(0) - y(p.v)), rx: 4, class: 'xpp-bar' }, svg)).textContent = tip(p));
    } else {
      const d = pts.map((p, i) => `${i ? 'L' : 'M'}${cx(i)},${y(p.v)}`).join(' ');
      el('path', { d: `${d} L${cx(pts.length - 1)},${y(0)} L${cx(0)},${y(0)} Z`, class: 'xpp-area' }, svg);
      el('path', { d, class: 'xpp-line' }, svg);
      pts.forEach((p, i) => el('title', {}, el('circle', { cx: cx(i), cy: y(p.v), r: 4, class: 'xpp-dot' }, svg)).textContent = tip(p));
    }
    pts.forEach((p, i) => {
      el('text', { x: cx(i), y: y(p.v) - 9, class: 'xpp-val', 'text-anchor': 'middle' }, svg).textContent = compact(p.v);
      el('text', { x: cx(i), y: H - 12, class: 'xpp-axis', 'text-anchor': 'middle' }, svg).textContent = p.label.length > 14 ? p.label.slice(0, 13) + '…' : p.label;
    });
    return svg;
  }

  function pieChart(pts, byCount) {
    const wrap = document.createElement('div'); wrap.className = 'xpp-pie';
    const total = pts.reduce((a, p) => a + p.v, 0);
    if (!total) { wrap.innerHTML = '<p class="xpp-nodata">No data to chart yet.</p>'; return wrap; }
    const svg = el('svg', { viewBox: '-110 -110 220 220', role: 'img', class: 'xpp-pie-svg' }, wrap);
    let a0 = -Math.PI / 2;
    const cls = (p, i) => 'xpp-slice ' + (p.cls ? 'xpp-c-' + p.cls : 'xpp-c' + (i % 5));
    pts.forEach((p, i) => {
      if (!p.v) return;
      const frac = p.v / total, a1 = a0 + frac * Math.PI * 2, R = 100;
      const t = frac === 1 ? el('circle', { r: R, class: cls(p, i) }, svg)
        : el('path', { d: `M0,0 L${R * Math.cos(a0)},${R * Math.sin(a0)} A${R},${R} 0 ${frac > .5 ? 1 : 0} 1 ${R * Math.cos(a1)},${R * Math.sin(a1)} Z`, class: cls(p, i) }, svg);
      el('title', {}, t).textContent = `${p.label}: ${byCount ? p.v + ' (' + Math.round(frac * 100) + '%)' : fmt(p.v) + '%'}`;
      a0 = a1;
    });
    const ul = document.createElement('ul'); ul.className = 'xpp-legend';
    ul.innerHTML = pts.map((p, i) => `<li><i class="${cls(p, i)}"></i><span>${esc(p.label)}</span><b>${byCount ? Math.round(p.v / total * 100) + '%' : fmt(p.v) + '%'}</b></li>`).join('');
    wrap.appendChild(ul);
    return wrap;
  }

  const statHtml = s => `<div class="xpp-stat"><span class="xpp-k">${esc(s[0])}</span><strong class="xpp-v">${esc(s[1])}</strong><span class="xpp-n">${esc(s[2])}</span></div>`;

  function render(d) {
    const isScore = d.kind === 'score', pts = isScore ? buckets(d.scores) : d.points;
    if (isScore ? !d.scores.length : !pts.length) return msg('No data recorded for this selection in the current semester.');
    if (!isScore && d.kind !== 'pie' && pts.length > 1 && pts.every(p => !p.v)) return msg('Nothing recorded for this selection in the current semester. Try another filter or metric.');
    if (d.kind === 'line' && pts.length < 2) {
      body.innerHTML = `<div class="xpp-stats">${stats(d, pts).slice(0, 1).map(statHtml).join('')}</div><div class="xpp-empty"><p>${esc(d.note || 'Not enough data to draw a line yet.')}</p></div>`;
      return;
    }
    body.innerHTML = `<div class="xpp-stats">${stats(d, pts).map(statHtml).join('')}</div>
      <div class="xpp-chart"><div class="xpp-ctitle">${esc(d.title)}</div><div class="xpp-plot"></div></div>`;
    body.querySelector('.xpp-plot').appendChild(isScore || d.kind === 'pie' ? pieChart(pts, isScore) : xyChart(d.kind, pts, d.unit));
  }

  /* ── events ── */
  async function changeMode(mode, preset) {
    st.mode = mode; st.f = preset || {}; selMode.value = mode;
    fillMetrics(); buildFilters(); await loadFields(0); loadChart();
  }
  selMode.addEventListener('change', () => changeMode(selMode.value));
  selMetric.addEventListener('change', () => { st.metric = selMetric.value; updateSub(); loadChart(); });
  fieldsEl.addEventListener('change', async e => {
    const f = e.target.dataset.f; if (!f) return;
    const fields = MODES[st.mode].fields, i = fields.indexOf(f);
    st.f[f] = e.target.value;
    fields.slice(i + 1).forEach(x => { st.f[x] = ''; });   // later dropdowns depend on this one: reset and reload
    await loadFields(i + 1); loadChart();
  });
  body.addEventListener('click', e => { if (e.target.closest('.xpp-retry')) loadChart(); });

  const resultsEl = $('xpp-results'), qEl = $('xpp-q');
  async function search() {
    const q = qEl.value.trim(); if (!q) { resultsEl.hidden = true; return; }
    try {
      const { results } = await get({ action: 'search', q });
      resultsEl.innerHTML = results.length
        ? results.map((r, i) => `<li><button type="button" data-i="${i}"><strong>${esc(r.label)}</strong><small>${esc(r.sub)}</small></button></li>`).join('')
        : '<li class="xpp-none">No matches found</li>';
      resultsEl._r = results; resultsEl.hidden = false;
      if (results.length === 1) pick(results[0]);
    } catch (e) { resultsEl.innerHTML = '<li class="xpp-none">Search is unavailable</li>'; resultsEl.hidden = false; }
  }
  function pick(r) {
    resultsEl.hidden = true; qEl.value = r.label;
    const map = { student: ['student', { student: String(r.value) }], instructor: ['instructor', { instructor: String(r.value) }], college: ['overall', { college: r.value }], program: ['overall', { program: r.value }] };
    changeMode(...map[r.view]);
  }
  $('xpp-go').addEventListener('click', search);
  qEl.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(); } if (e.key === 'Escape') resultsEl.hidden = true; });
  resultsEl.addEventListener('click', e => { const b = e.target.closest('button[data-i]'); if (b) pick(resultsEl._r[+b.dataset.i]); });
  document.addEventListener('click', e => { if (!e.target.closest('.xpp-search')) resultsEl.hidden = true; });

  changeMode('student');
})();