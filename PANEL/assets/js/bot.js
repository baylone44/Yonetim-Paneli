/* Bot Oyuncu: ana anahtarlar, liste, canli durum, duzenleyici, secim listeleri, sohbet dosyasi. */
(function () {
  'use strict';
  var root = document.getElementById('bpRoot');
  if (!root) return;

  var meta = JSON.parse(document.getElementById('bpMeta').textContent);
  var $ = function (id) { return document.getElementById(id); };
  var form = $('bpForm');
  var SLOTS = { weapon: ['Silah', 'item_weapon'], weaponcos: ['Silah kostümü', 'item_wcos'], armor: ['Zırh', 'item_armor'], armorcos: ['Zırh kostümü', 'item_acos'], hair: ['Saç', 'item_hair'], sash: ['Kuşak', 'item_acce'] };
  var STATES = { 0: 'Oyunda değil', 1: 'Bekliyor', 2: 'Yürüyor', 3: 'Saldırıyor', 4: 'Kazıyor', 5: 'İsim çakışması', 6: 'Öldü, diriliyor', 7: 'Pazarda', 8: 'Balık tutuyor', 9: 'Yoğunluk nedeniyle gizli', 10: 'Çalışma saati dışında', 11: 'Molada', 12: 'Acil durdurma' };
  var JOB_SHORT = ['SV', 'NJ', 'SU', 'ŞM'];
  var FIELDS = ['id', 'name', 'level', 'alignment', 'guild_tag', 'mount_vnum', 'pet_vnum', 'map_index', 'x', 'y', 'channel', 'radius',
    'action_target', 'chat_mode', 'chat_sec', 'personality', 'sched_on', 'sched_days', 'grp', 'route', 'flow', 'shop_title', 'max_hp', 'note'];
  var FEATURES = Object.keys(meta.features);

  var bots = [], settings = {}, tunes = {}, server = { online: false, live: {} }, maps = [], mapByIndex = {};
  var busy = false, timer = null, draft = {}, chosen = {}, pickSlot = null, pickSeq = 0, pickTimer = null;
  var mobKind = null, mobSeq = 0, mobTimer = null;
  var chat = { loaded: false, rev: '', messages: [], editing: null };
  var track = {};

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }
  function clear(node) { while (node.firstChild) node.removeChild(node.firstChild); }
  function button(cls, text, fn) { var b = el('button', cls, text); b.type = 'button'; b.addEventListener('click', fn); return b; }
  function actionLabel(i) { return meta.actions[i] ? meta.actions[i].label : '#' + i; }
  function mapTitle(i) { return mapByIndex[i] ? mapByIndex[i].title : 'Harita ' + i; }
  function number(v) { return Number(v).toLocaleString('tr-TR'); }

  function notify(ok, message) {
    if (window.toastr) window.toastr[ok === true ? 'success' : (ok === 'warn' ? 'warning' : 'error')](message);
    else window.alert(message);
  }
  function ask(title, text, confirmText, fn) {
    if (window.Swal) {
      window.Swal.fire({ title: title, text: text, icon: 'warning', showCancelButton: true,
        confirmButtonText: confirmText, cancelButtonText: 'Vazgeç' }).then(function (r) { if (r.isConfirmed || r.value) fn(); });
    } else if (window.confirm(title + '\n' + text)) {
      fn();
    }
  }

  /* ---------- istekler ---------- */
  function request(url, options) {
    options = options || {};
    options.credentials = 'same-origin';
    options.headers = { 'X-Requested-With': 'XMLHttpRequest' };
    return fetch(url, options).then(function (r) {
      return r.text().then(function (t) {
        var body = null;
        try { body = JSON.parse(t); } catch (e) { /* JSON degil */ }
        if (body && typeof body.ok === 'boolean') return body;
        if (r.status === 403) return { ok: false, error: 'Güvenlik anahtarının süresi dolmuş. Sayfayı yenileyin.' };
        return { ok: false, error: (body && body.message) || 'Panel beklenmeyen yanıt verdi (HTTP ' + r.status + ')' };
      });
    }).catch(function () { return { ok: false, error: 'Panele ulaşılamadı' }; });
  }
  function get(key, params) {
    var url = root.getAttribute('data-' + key);
    if (params) url += '?' + new URLSearchParams(params).toString();
    return request(url);
  }
  function post(key, fields) {
    var data = new FormData();
    data.set(root.getAttribute('data-csrf-name'), root.getAttribute('data-csrf-hash'));
    Object.keys(fields).forEach(function (k) { data.set(k, fields[k]); });
    return request(root.getAttribute('data-' + key), { method: 'POST', body: data });
  }
  function act(key, fields) {
    if (busy) { render(); return Promise.resolve(null); }
    busy = true;
    return post(key, fields).then(function (r) {
      busy = false;
      if (!r.ok) notify(false, r.error);
      else notify(r.applied ? true : 'warn', r.message);
      load();
      return r;
    });
  }

  /* ---------- veri ---------- */
  function load() {
    clearTimeout(timer);
    return get('list').then(function (r) {
      var box = $('bpError');
      if (!r.ok) {
        box.textContent = r.error;
        box.classList.remove('d-none');
      } else {
        box.classList.add('d-none');
        bots = r.bots;
        settings = r.settings;
        tunes = r.tunes || {};
        server = r.server;
        render();
      }
      clearTimeout(timer);
      timer = setTimeout(tick, 5000);
    });
  }
  function tick() {
    if (document.hidden || busy) { timer = setTimeout(tick, 5000); return; }
    load();
  }

  function liveOf(b) {
    var l = server.live[b.id];
    return l && l.state > 0 && l.state !== 5 && l.state !== 9 && l.state !== 10 && l.state !== 11 && l.state !== 12 ? l : null;
  }

  /* ---------- ana anahtarlar ---------- */
  function renderFlags() {
    var box = $('bpFlags');
    clear(box);
    FEATURES.forEach(function (k) {
      var f = meta.features[k];
      var card = el('label', 'bp-flag' + (settings[k] ? ' on' : ''));
      var txt = el('span', 'txt');
      txt.appendChild(el('b', '', f.label));
      txt.appendChild(el('small', '', f.hint));
      var sw = el('span', 'form-check form-switch'), input = el('input', 'form-check-input');
      input.type = 'checkbox';
      input.checked = !!settings[k];
      input.disabled = !meta.canEdit;
      input.setAttribute('aria-label', f.label);
      input.addEventListener('change', function () { act('setting', { key: k, value: input.checked ? 1 : 0 }); });
      sw.appendChild(input);
      card.appendChild(txt);
      card.appendChild(sw);
      box.appendChild(card);
    });
  }

  /* ---------- uyarilar + canli harita ---------- */
  var STUCK_POLLS = 8; // ~40 sn ayni yerde
  function renderAlerts() {
    var box = $('bpAlerts');
    if (!box) return;
    clear(box);
    var seen = {}, items = [];
    bots.forEach(function (b) {
      var l = server.live[b.id];
      if (!b.enabled || !l || l.state <= 0) { delete track[b.id]; return; }
      seen[b.id] = 1;
      var t = track[b.id] || (track[b.id] = { x: l.x, y: l.y, n: 0 });
      if (t.x === l.x && t.y === l.y) t.n++; else { t.x = l.x; t.y = l.y; t.n = 0; }
      if (l.state === 6) items.push(['bad', b.name + ' öldü, diriliyor']);
      else if (t.n >= STUCK_POLLS && [1, 2, 3].indexOf(b.action) !== -1 && l.state !== 3 && l.state !== 4)
        items.push(['warn', b.name + ' takılmış olabilir (' + mapTitle(l.map) + ' ' + l.x + ',' + l.y + ' — ' + (t.n * 5) + ' sn kıpırdamadı)']);
      else if (l.max_hp && l.hp * 4 < l.max_hp) items.push(['warn', b.name + ' canı çok düşük (%' + Math.round(l.hp * 100 / l.max_hp) + ')']);
    });
    Object.keys(track).forEach(function (id) { if (!seen[id]) delete track[id]; });
    if (!server.online) { box.appendChild(el('div', 'bp-muted', 'Sunucuya ulaşılamıyor.')); return; }
    if (!items.length) { box.appendChild(el('div', 'bp-muted', 'Uyarı yok. Tüm botlar normal görünüyor.')); return; }
    items.slice(0, 20).forEach(function (it) { box.appendChild(el('div', 'bp-alert ' + it[0], it[1])); });
  }

  /* ---------- rota cizimi ve gunluk akis ---------- */
  var routeMode = false;
  function routePoints() {
    return (form.elements.route.value || '').split(';').filter(Boolean).map(function (p) { var a = p.split(','); return [Number(a[0]), Number(a[1])]; });
  }
  function setRoute(pts) {
    form.elements.route.value = pts.map(function (p) { return p[0] + ',' + p[1]; }).join(';');
    renderRoute();
  }
  function renderRoute() {
    var box = $('bpMap'), svg = box.querySelector('.bp-routesvg');
    Array.prototype.slice.call(box.querySelectorAll('.bp-wp')).forEach(function (n) { n.remove(); });
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    var m = mapByIndex[Number(form.elements.map_index.value)];
    var pts = routePoints();
    var roam = draft.action === 1;
    $('bpRouteBar').classList.toggle('d-none', !roam);
    $('bpRouteDraw').textContent = routeMode ? 'Çizimi bitir' : 'Rota çiz';
    $('bpRouteDraw').classList.toggle('btn-primary', routeMode);
    box.classList.toggle('is-routing', routeMode);
    $('bpRouteNote').textContent = !pts.length ? 'Rota yok: bot yarıçap içinde rastgele gezer.'
      : pts.length + ' nokta: bot bu noktaları sırayla dolaşıp başa döner (yarıçap yok sayılır).';
    if (!m || !m.width || !pts.length || !roam) return;
    var line = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
    line.setAttribute('points', pts.map(function (p) { return (p[0] * 100 / m.width) + ',' + (p[1] * 100 / m.height); }).join(' '));
    line.setAttribute('fill', 'none');
    line.setAttribute('stroke', '#206bc4');
    line.setAttribute('stroke-width', '0.6');
    line.setAttribute('vector-effect', 'non-scaling-stroke');
    svg.appendChild(line);
    pts.forEach(function (p, i) {
      var d = el('i', 'bp-wp', String(i + 1));
      d.style.left = (p[0] * 100 / m.width) + '%';
      d.style.top = (p[1] * 100 / m.height) + '%';
      box.appendChild(d);
    });
  }
  (function () {
    $('bpRouteDraw').addEventListener('click', function () { routeMode = !routeMode; renderRoute(); });
    $('bpRouteUndo').addEventListener('click', function () { var p = routePoints(); p.pop(); setRoute(p); });
    $('bpRouteClear').addEventListener('click', function () { setRoute([]); });
  })();

  function flowRows() {
    return (form.elements.flow.value || '').split(';').filter(Boolean).map(function (p) { var a = p.split(':'); return [Number(a[0]), Number(a[1])]; });
  }
  function setFlow(rows) {
    form.elements.flow.value = rows.map(function (r) { return r[0] + ':' + r[1]; }).join(';');
  }
  function renderFlow() {
    var box = $('bpFlowRows');
    clear(box);
    var rows = flowRows();
    rows.forEach(function (r, i) {
      var line = el('div', 'd-flex gap-2 align-items-center mb-1');
      var t = el('input', 'form-control'); t.type = 'time'; t.value = minToTime(r[0]); t.style.maxWidth = '120px';
      var s = el('select', 'form-select'); s.style.maxWidth = '200px';
      Object.keys(meta.actions).forEach(function (k) {
        if (Number(k) === meta.shopAction) return;
        s.add(new Option(meta.actions[k].label, k));
      });
      s.value = String(r[1]);
      function save() { var all = flowRows(); all[i] = [timeToMin(t.value, 0), Number(s.value)]; setFlow(all); }
      t.addEventListener('change', save);
      s.addEventListener('change', save);
      var del = button('btn btn-sm btn-outline-danger', '×', function () { var all = flowRows(); all.splice(i, 1); setFlow(all); renderFlow(); });
      line.appendChild(t); line.appendChild(s); line.appendChild(del);
      box.appendChild(line);
    });
    $('bpFlowAdd').classList.toggle('d-none', rows.length >= 8);
  }
  $('bpFlowAdd').addEventListener('click', function () {
    var rows = flowRows();
    var last = rows.length ? rows[rows.length - 1][0] : 480;
    rows.push([Math.min(1439, last + 240), rows.length ? rows[rows.length - 1][1] : 1]);
    setFlow(rows);
    renderFlow();
  });

  /* ---------- yedek, sablon, degisiklik kaydi ---------- */
  var templates = [];
  function loadTemplates() {
    return get('tpl').then(function (r) {
      if (!r.ok) return;
      templates = r.templates;
      var sel = $('bpTplSel'), list = $('bpTplList');
      if (sel) {
        while (sel.options.length > 1) sel.remove(1);
        templates.forEach(function (t, i) { sel.add(new Option(t.name, i)); });
      }
      if (list) {
        clear(list);
        if (!templates.length) list.appendChild(el('div', 'bp-muted', 'Kayıtlı şablon yok.'));
        templates.forEach(function (t) {
          var row = el('div', 'd-flex gap-2 align-items-center mb-1');
          row.appendChild(el('span', '', t.name));
          if (meta.canDelete) row.appendChild(button('btn btn-sm btn-outline-danger', 'Sil', function () {
            ask('Şablon silinsin mi?', t.name, 'Sil', function () { act('tpldel', { id: t.id }).then(loadTemplates); });
          }));
          list.appendChild(row);
        });
      }
    });
  }
  function formSnapshot() {
    var o = {};
    FIELDS.forEach(function (k) { o[k] = form.elements[k].value; });
    Object.assign(o, draft);
    o.sched_start = timeToMin(form.elements.sched_from.value, 540);
    o.sched_end = timeToMin(form.elements.sched_to.value, 1380);
    o.acce_glow = form.elements.acce_glow.checked ? 1 : 0;
    o.enabled = form.elements.enabled.checked ? 1 : 0;
    FEATURES.forEach(function (k) { var col = meta.features[k].col; o[col] = form.elements[col].checked ? 1 : 0; });
    Object.keys(SLOTS).forEach(function (k) { o[SLOTS[k][1]] = chosen[k] ? chosen[k].vnum : 0; });
    o.items = Object.assign({}, chosen);
    o.mount_name = form.elements.mount_vnum ? ($('bpMountName') ? $('bpMountName').textContent : '') : '';
    return o;
  }
  function loadHistory() {
    var box = $('bpHistory');
    box.textContent = 'Yükleniyor…';
    get('history').then(function (r) {
      clear(box);
      if (!r.ok) { box.textContent = r.error; return; }
      if (!r.rows.length) box.appendChild(el('div', 'bp-muted', 'Kayıt yok.'));
      r.rows.forEach(function (x) {
        var row = el('div', 'bp-hrow');
        row.appendChild(el('span', 'when', x.date));
        row.appendChild(el('b', '', x.user));
        row.appendChild(el('span', '', x.text));
        box.appendChild(row);
      });
    });
  }
  (function () {
    var btn = $('bpToolsToggle'), body = $('bpToolsBody');
    if (btn && body) btn.addEventListener('click', function () {
      var open = body.classList.contains('d-none');
      body.classList.toggle('d-none', !open);
      btn.textContent = open ? 'Gizle' : 'Aç';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { loadTemplates(); loadHistory(); }
    });
    var rb = $('bpRestoreBtn'), rf = $('bpRestoreFile');
    if (rb && rf) {
      rb.addEventListener('click', function () { rf.click(); });
      rf.addEventListener('change', function () {
        if (!rf.files.length) return;
        var f = rf.files[0];
        ask('Yedek geri yüklensin mi?', f.name + ' içindeki botlar eklenecek (aynı adlılar atlanır, hepsi kapalı gelir).', 'Geri yükle', function () {
          act('restore', { file: f }).then(function () { rf.value = ''; loadHistory(); });
        });
        rf.value = '';
      });
    }
    var ap = $('bpTplApply'), sv = $('bpTplSave'), sel = $('bpTplSel');
    if (ap) ap.addEventListener('click', function () {
      var t = templates[Number(sel.value)];
      if (sel.value === '' || !t) { notify('warn', 'Önce bir şablon seçin'); return; }
      var cur = formSnapshot();
      var merged = Object.assign({}, cur, t.data);
      merged.items = Object.assign({}, t.data.items || {});
      merged.id = Number(cur.id) || 0;
      merged.name = cur.name; merged.map_index = cur.map_index; merged.x = cur.x; merged.y = cur.y; merged.channel = cur.channel; merged.note = cur.note;
      openForm(merged);
      $('bpTplSel').value = '';
      notify(true, 'Şablon uygulandı: ' + t.name + ' (kaydetmeyi unutmayın)');
    });
    if (sv) sv.addEventListener('click', function () {
      var name = window.prompt('Şablon adı:');
      if (!name) return;
      var o = formSnapshot();
      ['id', 'name', 'map_index', 'x', 'y', 'channel', 'note', 'enabled', 'mount_name', 'pet_name'].forEach(function (k) { delete o[k]; });
      act('tplsave', { name: name, data: JSON.stringify(o) }).then(loadTemplates);
    });
    loadTemplates();
  })();

  function fmtHours(sec) { return (sec / 3600).toFixed(1) + ' sa'; }
  function loadStats() {
    var tbl = $('bpStatTable'), hrs = $('bpStatHours'), sum = $('bpStatSummary');
    sum.textContent = 'Yükleniyor…';
    get('stats').then(function (r) {
      if (!r.ok) { sum.textContent = r.error; return; }
      var tot = { kills: 0, deaths: 0, strikes: 0, online: 0 };
      r.bots.forEach(function (b) { ['kills', 'deaths', 'strikes', 'online'].forEach(function (k) { tot[k] += b[k]; }); });
      sum.textContent = 'Son 24 saat: ' + number(tot.kills) + ' öldürme, ' + number(tot.strikes) + ' vuruş, ' + number(tot.deaths) + ' ölüm, '
        + fmtHours(tot.online) + ' toplam bot süresi. Son 7 gün: ' + number((r.week && r.week.kills) || 0) + ' öldürme, '
        + fmtHours((r.week && r.week.online) || 0) + '.';
      clear(hrs);
      var max = Math.max.apply(null, r.hours.concat([0.01]));
      r.hours.forEach(function (v, i) {
        var col = el('div', 'bp-hcol');
        var bar = el('i');
        bar.style.height = Math.round(v * 100 / max) + '%';
        bar.title = ((r.now_hour - 23 + i + 24) % 24) + ':00 – ' + v + ' bot-saat';
        col.appendChild(bar);
        col.appendChild(el('span', '', String((r.now_hour - 23 + i + 24) % 24)));
        hrs.appendChild(col);
      });
      clear(tbl);
      var head = el('tr');
      ['Bot', 'Oyunda', 'Öldürme', 'Vuruş', 'Ölüm'].forEach(function (h) { head.appendChild(el('th', '', h)); });
      tbl.appendChild(head);
      r.bots.sort(function (a, b) { return b.online - a.online; });
      if (!r.bots.length) { var e = el('tr'), td = el('td', 'bp-muted', 'Henüz kayıt yok. Veri botlar oyundayken 5 dakikada bir yazılır.'); td.colSpan = 5; e.appendChild(td); tbl.appendChild(e); }
      r.bots.forEach(function (b) {
        var tr = el('tr');
        [b.name, fmtHours(b.online), number(b.kills), number(b.strikes), number(b.deaths)].forEach(function (v) { tr.appendChild(el('td', '', v)); });
        tbl.appendChild(tr);
      });
    });
  }
  (function () {
    var btn = $('bpStatToggle'), body = $('bpStatBody');
    if (!btn || !body) return;
    btn.addEventListener('click', function () {
      var open = body.classList.contains('d-none');
      body.classList.toggle('d-none', !open);
      btn.textContent = open ? 'İstatistikleri gizle' : 'İstatistikleri aç';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) loadStats();
    });
    $('bpStatRefresh').addEventListener('click', loadStats);
  })();

  var liveStamp = null;
  (function () {
    var btn = $('bpLiveToggle'), body = $('bpLiveBody');
    if (!btn || !body) return;
    function set(open) {
      body.classList.toggle('d-none', !open);
      btn.textContent = open ? 'Haritayı gizle' : 'Haritayı aç';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      try { localStorage.setItem('bpLiveOpen', open ? '1' : '0'); } catch (e) { /* yok say */ }
    }
    btn.addEventListener('click', function () { set(body.classList.contains('d-none')); });
    var upd = $('bpLiveRefresh'), sel = $('bpLiveMapSel');
    if (upd) upd.addEventListener('click', function () {
      upd.disabled = true;
      load().then(function () { liveStamp = new Date(); renderLiveMap(); upd.disabled = false; });
    });
    if (sel) sel.addEventListener('change', renderLiveMap);
    var saved = null;
    try { saved = localStorage.getItem('bpLiveOpen'); } catch (e) { /* yok say */ }
    set(saved === '1');
  })();
  function renderLiveMap() {
    var sel = $('bpLiveMapSel'), box = $('bpLiveMap');
    if (!sel || !box || $('bpLiveBody').classList.contains('d-none')) return;
    var byMap = {};
    bots.forEach(function (b) {
      var l = liveOf(b);
      if (l) (byMap[l.map] = byMap[l.map] || []).push([b, l]);
    });
    var keys = Object.keys(byMap).sort(function (a, c) { return byMap[c].length - byMap[a].length; });
    var cur = sel.value;
    if (sel.getAttribute('data-keys') !== keys.join(',')) {
      clear(sel);
      keys.forEach(function (k) { sel.add(new Option(mapTitle(Number(k)) + ' (' + byMap[k].length + ')', k)); });
      sel.setAttribute('data-keys', keys.join(','));
      if (keys.indexOf(cur) !== -1) sel.value = cur;
    }
    var note = $('bpLiveNote');
    var k = sel.value, m = mapByIndex[Number(k)];
    Array.prototype.slice.call(box.querySelectorAll('.bp-dot')).forEach(function (d) { d.remove(); });
    if (!k || !m || !m.image) {
      box.classList.add('d-none');
      note.textContent = keys.length ? 'Bu haritanın görseli yok.' : (liveStamp ? 'Oyunda bot yok.' : 'Harita otomatik yenilenmez. “Güncelle” düğmesine basın.');
      return;
    }
    var img = box.querySelector('img');
    if (img.getAttribute('src') !== m.image) img.setAttribute('src', m.image);
    box.classList.remove('d-none');
    byMap[k].forEach(function (pair) {
      var b = pair[0], l = pair[1];
      var d = el('i', 'bp-dot st' + l.state);
      d.style.left = (l.x * 100 / m.width) + '%';
      d.style.top = (l.y * 100 / m.height) + '%';
      d.title = b.name + ' — ' + STATES[l.state] + ' (' + l.x + ',' + l.y + ')';
      box.appendChild(d);
    });
    note.textContent = byMap[k].length + ' bot gösteriliyor (' + (liveStamp ? liveStamp.toLocaleTimeString('tr') : '') + '). Renk: yeşil yürüyor/bekliyor, kırmızı saldırıyor, mavi kazıyor/balık, turuncu pazar, gri ölü.';
  }

  /* ---------- davranis ince ayari ---------- */
  function renderTunes() {
    var box = $('bpTunes');
    if (!box || !meta.tunes) return;
    Object.keys(meta.tunes).forEach(function (k) {
      if (meta.tunes[k].hidden) return;
      var t = meta.tunes[k], v = tunes[k] !== undefined ? tunes[k] : t.def;
      var row = box.querySelector('[data-tune="' + k + '"]');
      if (!row) {
        row = el('div', 'bp-tune');
        row.setAttribute('data-tune', k);
        var head = el('div', 'bp-tune-head');
        head.appendChild(el('b', '', t.label));
        head.appendChild(el('span', 'val'));
        row.appendChild(head);
        if (t.toggle) {
          var wrap = el('div', 'form-check form-switch mb-1');
          var box2 = el('input', 'form-check-input');
          box2.type = 'checkbox';
          box2.disabled = !meta.canEdit;
          box2.setAttribute('aria-label', t.label);
          box2.addEventListener('change', function () {
            row.querySelector('.val').textContent = box2.checked ? 'Açık' : 'Kapalı';
            act('tune', { key: k, value: box2.checked ? 1 : 0 });
          });
          wrap.appendChild(box2);
          row.appendChild(wrap);
          row.appendChild(el('small', '', t.hint));
          box.appendChild(row);
        } else {
        var range = el('input', 'form-range');
        range.type = 'range'; range.min = t.min; range.max = t.max;
        range.step = t.step || ((t.max - t.min) > 100 ? 10 : 1);
        range.disabled = !meta.canEdit;
        range.setAttribute('aria-label', t.label);
        range.addEventListener('input', function () { row.querySelector('.val').textContent = range.value + ' ' + t.unit; });
        range.addEventListener('change', function () { act('tune', { key: k, value: range.value }); });
        row.appendChild(range);
        row.appendChild(el('small', '', t.hint + ' (varsayılan ' + t.def + ')'));
        box.appendChild(row);
        }
      }
      var inp = row.querySelector('input');
      if (document.activeElement !== inp && !busy) {
        if (t.toggle) {
          inp.checked = !!Number(v);
          row.querySelector('.val').textContent = inp.checked ? 'Açık' : 'Kapalı';
        } else {
          inp.value = v;
          row.querySelector('.val').textContent = v + ' ' + t.unit;
        }
      }
    });
  }

  /* ---------- liste ---------- */
  function render() {
    var s = $('bpServer');
    s.textContent = server.online ? server.cores.length + ' core bot komutunu yanıtlıyor' : (server.error || 'Sunucuya ulaşılamıyor');
    s.className = 'bp-server ' + (server.online ? 'ok' : 'bad');
    var pf = server.perf ? Object.keys(server.perf) : [];
    if (server.online && pf.length) {
      var avg = 0, mx = 0, iv = 0;
      pf.forEach(function (k) { var p = server.perf[k]; avg = Math.max(avg, p.avg_us); mx = Math.max(mx, p.max_us); iv = Math.max(iv, p.interval_ms); });
      s.title = 'Bot döngüsü: ortalama ' + (avg / 1000).toFixed(1) + ' ms, en yüksek ' + (mx / 1000).toFixed(1) + ' ms, aralık ' + iv + ' ms'
        + (iv > 120 ? ' (yavaşlatıldı)' : '');
      s.textContent += ' · döngü ' + (avg / 1000).toFixed(1) + ' ms' + (iv > 120 ? ' ⚠' : '');
    } else { s.title = ''; }

    var live = bots.filter(liveOf);
    var off = bots.filter(function (b) { return !b.enabled; });
    var values = { live: server.online ? live.length : '—', total: bots.length, off: off.length,
      missing: server.online ? Math.max(0, bots.length - off.length - live.length - bots.filter(function (b) { var l = server.live[b.id]; return b.enabled && l && (l.state === 9 || l.state === 10 || l.state === 11 || l.state === 12); }).length) : '—' };
    Object.keys(values).forEach(function (k) { root.querySelector('[data-stat="' + k + '"]').textContent = values[k]; });

    renderFlags();
    renderTunes();
    renderAlerts();
    renderDistribution(live);
    renderFilters();
    renderList();
  }

  function renderDistribution(live) {
    var box = $('bpMapDist');
    clear(box);
    var enabled = bots.filter(function (b) { return b.enabled; });
    var count = {};
    enabled.forEach(function (b) {
      var l = liveOf(b), m = l ? l.map : b.map_index;
      count[m] = (count[m] || 0) + 1;
    });
    var keys = Object.keys(count).sort(function (a, b) { return count[b] - count[a]; });
    if (!keys.length) box.appendChild(el('div', 'bp-muted', 'Açık bot yok.'));
    keys.slice(0, 8).forEach(function (k) {
      var row = el('div', 'bp-bar');
      row.appendChild(el('span', '', mapTitle(Number(k))));
      var track = el('i'), fill = el('b');
      fill.style.width = (count[k] * 100 / count[keys[0]]) + '%';
      track.appendChild(fill);
      row.appendChild(track);
      row.appendChild(el('em', '', count[k]));
      box.appendChild(row);
    });

    var dist = $('bpActionDist');
    clear(dist);
    var chips = el('div', 'bp-chips');
    Object.keys(meta.actions).forEach(function (i) {
      var n = enabled.filter(function (b) { return b.action === Number(i); }).length;
      chips.appendChild(el('span', 'bp-badge' + (n ? '' : ' off'), actionLabel(i) + ': ' + n));
    });
    dist.appendChild(chips);
  }

  function fillSelect(select, options) {
    var value = select.value;
    while (select.options.length > 1) select.remove(1);
    options.forEach(function (o) { select.add(new Option(o[1], o[0])); });
    select.value = value;
    if (select.selectedIndex < 0) select.value = '';
  }
  function renderFilters() {
    var used = {};
    bots.forEach(function (b) { used[b.map_index] = mapTitle(b.map_index); });
    fillSelect($('bpFilterMap'), Object.keys(used).map(function (k) { return [k, used[k]]; }));
    [$('bpFilterAction'), $('bpAllMode')].forEach(function (select) {
      if (select && select.options.length === 1) {
        fillSelect(select, Object.keys(meta.actions).map(function (k) { return [k, actionLabel(k)]; }));
      }
    });
  }

  function icon(item, text) {
    var box = el('span', 'bp-ico');
    if (item && item.icon) {
      var img = el('img');
      img.alt = item.name;
      img.src = item.icon;
      img.onerror = function () { box.removeChild(img); box.textContent = item.vnum; };
      box.appendChild(img);
    } else {
      box.textContent = item ? item.vnum : text;
    }
    if (item) box.title = item.name + ' (' + item.vnum + ')';
    return box;
  }

  function renderList() {
    var q = $('bpSearch').value.trim().toLocaleLowerCase('tr');
    var fm = $('bpFilterMap').value, fa = $('bpFilterAction').value;
    var shown = bots.filter(function (b) {
      return (!q || (b.name + ' ' + b.guild_tag + ' ' + b.note).toLocaleLowerCase('tr').indexOf(q) >= 0) &&
        (fm === '' || b.map_index === Number(fm)) && (fa === '' || b.action === Number(fa));
    });
    $('bpCount').textContent = shown.length + ' / ' + bots.length + ' bot';
    var list = $('bpList');
    clear(list);
    if (!shown.length) {
      list.appendChild(el('div', 'bp-empty', bots.length ? 'Süzgece uyan bot yok.' : 'Henüz bot yok. “Yeni bot” ile ilk botu oluşturun.'));
      return;
    }
    shown.forEach(function (b) { list.appendChild(card(b)); });
  }

  function alignTitle(v) {
    if (v >= 12000) return 'Kahraman';
    if (v >= 8000) return 'Soylu';
    if (v >= 4000) return 'İyi';
    if (v >= 1000) return 'Arkadaşça';
    if (v >= 0) return 'Tarafsız';
    if (v > -4000) return 'Agresif';
    if (v > -8000) return 'Hileci';
    if (v > -12000) return 'Kötü niyetli';
    return 'Zalim';
  }

  function card(b) {
    var live = liveOf(b), raw = server.live[b.id];
    var node = el('article', 'bp-bot ' + (!b.enabled ? 'is-off' : (live ? 'is-live' : (server.online ? 'is-missing' : ''))));

    var top = el('div', 'bp-top');
    top.appendChild(el('span', 'bp-avatar', JOB_SHORT[b.job]));
    var who = el('div', 'bp-who');
    who.appendChild(el('strong', '', (b.guild_tag ? '[' + b.guild_tag + '] ' : '') + b.name));
    who.appendChild(el('small', '', 'Sv. ' + b.level + ' • ' + meta.jobs[b.job] + ' • ' + (b.sex ? 'Kadın' : 'Erkek') + ' • ' + alignTitle(b.alignment)));
    top.appendChild(who);
    top.appendChild(el('span', 'bp-badge e' + b.empire, (meta.empires[b.empire] || '').split(' ')[0]));
    node.appendChild(top);

    var where = el('div', 'bp-where');
    var x = live ? live.x : b.x, y = live ? live.y : b.y;
    where.appendChild(el('span', '', mapTitle(live ? live.map : b.map_index) + ' • CH' + b.channel + ' • ' + (x || y ? x + ', ' + y : 'köy noktası')));
    var status = !b.enabled ? ['off', 'Kapalı'] : (live ? [live.state === 6 ? 'warn' : 'ok', STATES[live.state]]
      : ['warn', !server.online ? 'Durum bilinmiyor' : STATES[raw ? raw.state : 0]]);
    where.appendChild(el('span', 'bp-badge ' + status[0], status[1]));
    node.appendChild(where);

    if (live && live.max_hp) {
      var pct = Math.max(0, Math.min(100, live.hp * 100 / live.max_hp));
      var hp = el('div', 'bp-hp' + (pct < 50 ? ' low' : ''));
      var track = el('i'), fill = el('b');
      fill.style.width = pct + '%';
      track.appendChild(fill);
      hp.appendChild(el('span', '', 'Can'));
      hp.appendChild(track);
      hp.appendChild(el('em', '', number(live.hp) + ' / ' + number(live.max_hp)));
      node.appendChild(hp);
    }

    var info = el('div', 'bp-chips');
    var groups = meta.skillGroups[b.job] || {};
    info.appendChild(el('span', 'bp-badge' + (b.skill_group ? '' : ' off'),
      b.skill_group ? groups[b.skill_group] + ' ' + meta.skillGrades[b.skill_grade] : 'Beceri yok'));
    if (b.mount_vnum) info.appendChild(el('span', 'bp-badge', 'Binek: ' + (b.mount_name || b.mount_vnum)));
    if (b.pet_vnum) info.appendChild(el('span', 'bp-badge', 'Pet: ' + (b.pet_name || b.pet_vnum)));
    if (b.action === meta.shopAction) info.appendChild(el('span', 'bp-badge', 'Tezgah: ' + (b.shop_title || b.name + ' Pazari')));
    node.appendChild(info);

    var gear = el('div', 'bp-gear');
    var SHORT = { weapon: 'Silah', weaponcos: 'Silah kost.', armor: 'Zırh', armorcos: 'Zırh kost.', hair: 'Saç', sash: 'Kuşak' };
    Object.keys(SLOTS).forEach(function (k) {
      var ic = icon(b.items[k], SHORT[k] || SLOTS[k][0]);
      if (!b.items[k]) ic.title = SLOTS[k][0] + ': seçilmedi';
      gear.appendChild(ic);
    });
    node.appendChild(gear);

    var modes = el('div', 'bp-modes');
    Object.keys(meta.actions).forEach(function (i) {
      var btn = button(b.action === Number(i) ? 'active' : '', actionLabel(i), function () {
        if (b.action !== Number(i)) act('mode', { id: b.id, action: i });
      });
      btn.title = meta.actions[i].hint;
      btn.disabled = !meta.canEdit;
      modes.appendChild(btn);
    });
    node.appendChild(modes);

    var feats = el('div', 'bp-feats');
    FEATURES.forEach(function (k) {
      var f = meta.features[k], on = !!b[f.col];
      var btn = button((on ? 'on' : '') + (settings[k] ? '' : ' master-off'), f.short, function () {
        act('flag', { id: b.id, key: k, value: on ? 0 : 1 });
      });
      btn.title = f.label + (on ? ': bu botta açık' : ': bu botta kapalı') + (settings[k] ? '' : ' (ana anahtar kapalı)');
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      btn.disabled = !meta.canEdit;
      feats.appendChild(btn);
    });
    node.appendChild(feats);

    var actions = el('div', 'bp-actions');
    var sw = el('label', 'form-check form-switch'), input = el('input', 'form-check-input');
    input.type = 'checkbox';
    input.checked = !!b.enabled;
    input.disabled = !meta.canEdit;
    input.addEventListener('change', function () { act('toggle', { id: b.id, enabled: input.checked ? 1 : 0 }); });
    sw.appendChild(input);
    sw.appendChild(el('span', 'form-check-label', b.enabled ? 'Açık' : 'Kapalı'));
    actions.appendChild(sw);
    if (meta.canEdit) actions.appendChild(button('btn btn-sm btn-primary', 'Düzenle', function () { openForm(b); }));
    if (meta.canAdd) actions.appendChild(button('btn btn-sm btn-outline-secondary', 'Kopyala', function () { copy(b); }));
    if (meta.canDelete) actions.appendChild(button('btn btn-sm btn-outline-danger', 'Sil', function () { remove(b); }));
    node.appendChild(actions);
    return node;
  }

  function remove(b) {
    ask('Bot silinsin mi?', '“' + b.name + '” botu silinecek ve oyundan çıkarılacak.', 'Sil', function () { act('delete', { id: b.id }); });
  }

  function suggestName(name) {
    var base = name.replace(/\d+$/, '') || name;
    var used = {};
    bots.forEach(function (b) { used[b.name.toLocaleLowerCase('tr')] = true; });
    for (var n = 2; n < 1000; n++) {
      var candidate = base.slice(0, 24 - String(n).length) + n;
      if (!used[candidate.toLocaleLowerCase('tr')]) return candidate;
    }
    return '';
  }
  function copy(b) {
    var suggested = suggestName(b.name);
    var send = function (name) { if (name && name.trim()) act('copy', { id: b.id, name: name.trim() }); };
    if (window.Swal) {
      window.Swal.fire({ title: '“' + b.name + '” kopyalansın', text: 'Yeni botun nicki', input: 'text', inputValue: suggested,
        showCancelButton: true, confirmButtonText: 'Kopyala', cancelButtonText: 'Vazgeç' }).then(function (r) { if (r.value) send(r.value); });
    } else {
      send(window.prompt('Yeni botun nicki', suggested));
    }
  }

  /* ---------- duzenleyici ---------- */
  var SEG = {
    job: function () { return meta.jobs; },
    sex: function () { return ['Erkek', 'Kadın']; },
    empire: function () { return meta.empires; },
    action: function () { var o = {}; Object.keys(meta.actions).forEach(function (k) { o[k] = actionLabel(k); }); return o; },
    skill_group: function () { var g = meta.skillGroups[draft.job]; return { 0: 'Yok', 1: g[1], 2: g[2] }; },
    skill_grade: function () { return meta.skillGrades; }
  };

  function renderSeg(name) {
    var box = root.querySelector('[data-seg="' + name + '"]');
    clear(box);
    var options = SEG[name]();
    Object.keys(options).forEach(function (k) {
      box.appendChild(button(draft[name] === Number(k) ? 'active' : '', options[k], function () {
        if (draft[name] === Number(k)) return;
        draft[name] = Number(k);
        renderSeg(name);
        if (name === 'job' || name === 'sex') {
          chosen = {};
          closePicker();
          renderSlots();
          renderSeg('skill_group');
          $('bpFormNote').textContent = 'Sınıf / cinsiyet değişti: eşyaları yeniden seçin.';
        }
        if (name === 'action' && draft.action === meta.shopAction && !inPlaza()) toPlaza();
        syncAction();
        syncSkill();
      }));
    });
  }

  function syncAction() {
    $('bpActionHint').textContent = meta.actions[draft.action].hint;
    if (typeof renderRoute === 'function') renderRoute();
    var shop = draft.action === meta.shopAction;
    $('bpShopBox').classList.toggle('d-none', !shop);
    var note = '';
    if (shop) {
      note = inPlaza() ? 'Seçilen nokta köy meydanının içinde.' : 'Bu nokta meydan dışında: kaydedince kendi bayrağının meydanına taşınır.';
    }
    $('bpShopNote').textContent = note;
    syncPin();
  }
  function syncSkill() {
    var notes = [];
    root.querySelector('[data-seg="skill_grade"]').classList.toggle('is-disabled', !draft.skill_group);
    if (draft.skill_group) {
      if (draft.job === 1 && draft.skill_group === 2) notes.push('Uzak grup için silah olarak yay seçin.');
      if (draft.job !== 1 || draft.skill_group !== 2) notes.push('Beceri animasyonu için sınıfa uygun bir silah seçin.');
      if (Number(form.elements.mount_vnum.value)) notes.push('Bot savaşırken binekten iner, savaş bitince biner (Metin botları binekte kalır, beceri kullanmaz).');
    } else {
      notes.push('Beceri grubu seçilmezse bot yalnız düz vuruş yapar.');
    }
    $('bpSkillNote').textContent = notes.join(' ');
  }

  function inPlaza() {
    var m = Number(form.elements.map_index.value), p = meta.plazas[m];
    if (!p) return false;
    var dx = Number(form.elements.x.value) - p[0], dy = Number(form.elements.y.value) - p[1];
    return dx * dx + dy * dy <= meta.plazaRadius * meta.plazaRadius;
  }
  function toPlaza() {
    var map = meta.villages[draft.empire], p = meta.plazas[map];
    if (!mapByIndex[map] && !form.querySelector('select[name="map_index"] option[value="' + map + '"]')) {
      form.elements.map_index.add(new Option('Harita ' + map, map));
    }
    form.elements.map_index.value = map;
    form.elements.x.value = p[0] + Math.round(Math.random() * 40 - 20);
    form.elements.y.value = p[1] + Math.round(Math.random() * 40 - 20);
    if (form.elements.channel.value === '99') form.elements.channel.value = '1';
    syncMap();
  }

  function renderSlots() {
    var box = $('bpSlots');
    clear(box);
    Object.keys(SLOTS).forEach(function (k) {
      var item = chosen[k];
      var wrap = el('div', 'bp-slot' + (pickSlot === k ? ' active' : ''));
      var pick = button('pick', null, function () { openPicker(k); });
      pick.appendChild(icon(item, '+'));
      var txt = el('span', 'txt');
      txt.appendChild(el('b', '', SLOTS[k][0]));
      txt.appendChild(el('span', '', item ? item.name : 'Seçilmedi'));
      pick.appendChild(txt);
      wrap.appendChild(pick);
      if (item) {
        var x = button('clear', '×', function () { delete chosen[k]; renderSlots(); });
        x.setAttribute('aria-label', SLOTS[k][0] + ' kaldır');
        wrap.appendChild(x);
      }
      box.appendChild(wrap);
    });
  }

  function openPicker(slot) {
    pickSlot = slot;
    $('bpPicker').classList.remove('d-none');
    $('bpPickerTitle').textContent = SLOTS[slot][0] + ' seç';
    $('bpPickerQ').value = '';
    $('bpPlus9Box').classList.toggle('d-none', slot !== 'weapon' && slot !== 'armor');
    renderSlots();
    searchItems();
    $('bpPickerQ').focus();
  }
  function closePicker() {
    pickSlot = null;
    pickSeq++;
    $('bpPicker').classList.add('d-none');
  }
  function searchItems() {
    if (!pickSlot) return;
    var seq = ++pickSeq, slot = pickSlot, list = $('bpPickerList');
    clear(list);
    list.appendChild(el('div', 'bp-muted', 'Aranıyor…'));
    get('items', { slot: slot, job: draft.job, sex: draft.sex, q: $('bpPickerQ').value, plus9: $('bpPlus9').checked ? 1 : 0 }).then(function (r) {
      if (seq !== pickSeq) return;
      clear(list);
      if (!r.ok) { list.appendChild(el('div', 'bp-muted', r.error)); return; }
      if (!r.items.length) list.appendChild(el('div', 'bp-muted', 'Bu sınıf / cinsiyete uyan eşya bulunamadı.'));
      r.items.forEach(function (item) {
        var b = button('bp-item', null, function () { chosen[slot] = item; closePicker(); renderSlots(); });
        b.appendChild(icon(item, ''));
        var txt = el('span', 'txt', item.name);
        txt.appendChild(el('small', '', item.vnum));
        b.appendChild(txt);
        list.appendChild(b);
      });
      if (r.items.length === 120) list.appendChild(el('div', 'bp-muted', 'İlk 120 sonuç gösteriliyor; aramayla daraltın.'));
    });
  }

  /* ---------- pazar esyalari ---------- */
  var shopRows = [], shopSeq = 0, shopTimer = null;
  function shopBotId() { return Number(form.elements.id.value) || 0; }
  function loadShop() {
    shopRows = [];
    $('bpShopQ').value = '';
    $('bpShopList').classList.add('d-none');
    var id = shopBotId();
    if (!id) { renderShop(); return; }
    get('shop', { id: id }).then(function (r) { if (r.ok) shopRows = r.rows; renderShop(); });
  }
  function renderShop() {
    var box = $('bpShopRows');
    clear(box);
    var id = shopBotId();
    $('bpShopItemsNote').textContent = id ? (shopRows.length ? '' : 'Henüz eşya yok. Aşağıdan arayıp ekleyin.') : 'Eşya eklemek için önce botu kaydedin, sonra tekrar açın.';
    $('bpShopSave').disabled = !id;
    $('bpShopQ').disabled = !id;
    shopRows.forEach(function (row, i) {
      var sold = Number(row.stock) === 0;
      var line = el('div', 'bp-shoprow' + (sold ? ' bp-sold' : ' bp-live'));
      line.appendChild(icon(row, ''));
      var nm = el('span', 'bp-shopname', row.name);
      nm.appendChild(el('small', '', '#' + row.vnum + (row.sold ? ' · satılan: ' + row.sold : '')));
      line.appendChild(nm);
      [['count', 'Adet', 1, 200], ['price', 'Fiyat (yang)', 1, 2000000000000], ['stock', 'Stok', 0, 99999]].forEach(function (f) {
        var lab = el('label', 'bp-shopf');
        lab.appendChild(el('span', '', f[1]));
        var inp = document.createElement('input');
        inp.type = 'number'; inp.className = 'form-control form-control-sm';
        inp.min = f[2]; inp.max = f[3]; inp.value = row[f[0]];
        inp.addEventListener('input', function () { row[f[0]] = inp.value; });
        lab.appendChild(inp);
        line.appendChild(lab);
      });
      if (!sold) line.appendChild(el('span', 'bp-livebadge', 'Şu an pazarda'));
      if (sold) {
        line.appendChild(el('span', 'bp-soldbadge', 'SATILDI'));
        line.appendChild(button('btn btn-sm btn-primary', 'Tekrar satışa aç', function () { row.stock = 1; renderShop(); }));
      }
      line.appendChild(button('btn btn-sm btn-outline-danger', 'Sil', function () { shopRows.splice(i, 1); renderShop(); }));
      box.appendChild(line);
    });
  }
  function searchShop() {
    var q = $('bpShopQ').value.trim(), list = $('bpShopList'), seq = ++shopSeq;
    if (!q) { list.classList.add('d-none'); return; }
    get('shopfind', { q: q }).then(function (r) {
      if (seq !== shopSeq) return;
      clear(list);
      list.classList.remove('d-none');
      if (!r.ok) { list.appendChild(el('div', 'bp-muted', r.error)); return; }
      if (!r.items.length) list.appendChild(el('div', 'bp-muted', 'Eşya bulunamadı.'));
      r.items.forEach(function (item) {
        var b = button('bp-item', null, function () {
          if (shopRows.length >= 40) { notify(false, 'Pazara en çok 40 eşya konabilir'); return; }
          shopRows.push({ id: 0, vnum: item.vnum, name: item.name, icon: item.icon, count: 1, price: 1000, stock: 1, sold: 0 });
          $('bpShopQ').value = '';
          list.classList.add('d-none');
          renderShop();
        });
        b.appendChild(icon(item, ''));
        var txt = el('span', 'txt', item.name);
        txt.appendChild(el('small', '', item.vnum));
        b.appendChild(txt);
        list.appendChild(b);
      });
    });
  }
  $('bpShopQ').addEventListener('input', function () { clearTimeout(shopTimer); shopTimer = setTimeout(searchShop, 300); });
  $('bpShopQ').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  $('bpShopSave').addEventListener('click', function () {
    var id = shopBotId();
    if (!id || busy) return;
    busy = true;
    post('shopsave', { id: id, rows: JSON.stringify(shopRows) }).then(function (r) {
      busy = false;
      if (!r.ok) { notify(false, r.error); return; }
      shopRows = r.rows;
      renderShop();
      notify(true, r.message);
    });
  });

  /* ---------- binek / pet secici ---------- */
  function setMobName(kind, text) { root.querySelector('[data-mobname="' + kind + '"]').textContent = text; }
  function openMobPicker(kind) {
    mobKind = kind;
    $('bpMobPicker').classList.remove('d-none');
    $('bpMobTitle').textContent = kind === 'mount' ? 'Binek seç' : 'Pet seç';
    $('bpMobQ').value = '';
    searchMobs();
    $('bpMobQ').focus();
  }
  function closeMobPicker() {
    mobKind = null;
    mobSeq++;
    $('bpMobPicker').classList.add('d-none');
  }
  function pickMob(kind, vnum, name) {
    form.elements[kind + '_vnum'].value = vnum;
    setMobName(kind, name);
    closeMobPicker();
    syncSkill();
  }
  function searchMobs() {
    if (!mobKind) return;
    var seq = ++mobSeq, kind = mobKind, list = $('bpMobList');
    clear(list);
    list.appendChild(el('div', 'bp-muted', 'Aranıyor…'));
    get('mobs', { kind: kind, q: $('bpMobQ').value }).then(function (r) {
      if (seq !== mobSeq) return;
      clear(list);
      if (!r.ok) { list.appendChild(el('div', 'bp-muted', r.error)); return; }
      var none = button('bp-item', null, function () { pickMob(kind, 0, ''); });
      none.appendChild(el('span', 'txt', kind === 'mount' ? 'Binek yok' : 'Pet yok'));
      list.appendChild(none);
      if (!r.mobs.length) list.appendChild(el('div', 'bp-muted', 'Sonuç bulunamadı.'));
      r.mobs.forEach(function (m) {
        var b = button('bp-item', null, function () { pickMob(kind, m.vnum, m.name); });
        var txt = el('span', 'txt', m.name);
        txt.appendChild(el('small', '', m.vnum));
        b.appendChild(txt);
        list.appendChild(b);
      });
    });
  }

  /* ---------- harita ---------- */
  function syncMap() {
    var m = mapByIndex[Number(form.elements.map_index.value)];
    var box = $('bpMap'), img = box.querySelector('img');
    if (m && m.image) {
      if (img.getAttribute('src') !== m.image) img.setAttribute('src', m.image);
      box.classList.remove('d-none');
    } else {
      box.classList.add('d-none');
    }
    $('bpMapNote').textContent = !m ? '' : (m.cores.length
      ? 'Bu haritayı çalıştıran core: ' + m.cores.join(', ') + '. Boyut ' + m.width + ' × ' + m.height + '. Görsele tıklayarak nokta seçin.'
      : 'Hiçbir core bu haritayı yüklemiyor; bot oyunda görünmez.');
    form.elements.x.max = m ? m.width - 1 : '';
    form.elements.y.max = m ? m.height - 1 : '';
    syncPin();
  }
  function syncPin() {
    var index = Number(form.elements.map_index.value), m = mapByIndex[index];
    var pin = root.querySelector('.bp-pin'), plaza = root.querySelector('.bp-plaza');
    var x = Number(form.elements.x.value), y = Number(form.elements.y.value);
    var show = m && m.width && (x || y);
    pin.classList.toggle('d-none', !show);
    if (show) {
      pin.style.left = (x * 100 / m.width) + '%';
      pin.style.top = (y * 100 / m.height) + '%';
    }
    syncRadius(m, index, x, y);
    var p = meta.plazas[index];
    var area = draft.action === meta.shopAction && m && m.width && p;
    plaza.classList.toggle('d-none', !area);
    if (area) {
      plaza.style.left = (p[0] * 100 / m.width) + '%';
      plaza.style.top = (p[1] * 100 / m.height) + '%';
      plaza.style.width = (meta.plazaRadius * 200 / m.width) + '%';
      plaza.style.height = (meta.plazaRadius * 200 / m.height) + '%';
    }
  }

  /* Botun gidebilecegi alan: yaricap (koordinat = metre). Metin botu taslari yaricapin %50 + 5 m fazlasina kadar arar
     (game/src/BotPlayer.cpp FindResource ile ayni); bu yuzden iki daire: kart yaricapi (duz) ve gercek arama alani (kesikli). */
  var ROAMING_ACTIONS = [1, 2, 3, 4];
  var METIN_ACTION = 3;
  function syncRadius(m, index, x, y) {
    var outer = root.querySelector('.bp-radius'), core = root.querySelector('.bp-radius-core');
    var note = $('bpRadiusNote');
    var r = Number(form.elements.radius.value) || 0;
    var moves = ROAMING_ACTIONS.indexOf(draft.action) !== -1;
    var metin = draft.action === METIN_ACTION;
    var cx = x, cy = y, approx = false;
    if (!(x || y)) {
      var p = meta.plazas[index];
      if (p) { cx = p[0]; cy = p[1]; approx = true; }
    }
    var show = !!(m && m.width && m.height && moves && r > 0 && (cx || cy));
    var eff = metin ? Math.round(r * 1.5 + 5) : r;
    outer.classList.toggle('d-none', !show);
    core.classList.toggle('d-none', !(show && metin));
    outer.classList.toggle('is-approx', approx);
    core.classList.toggle('is-approx', approx);
    if (show) {
      [[outer, eff], [core, r]].forEach(function (pair) {
        pair[0].style.left = (cx * 100 / m.width) + '%';
        pair[0].style.top = (cy * 100 / m.height) + '%';
        pair[0].style.width = (pair[1] * 200 / m.width) + '%';
        pair[0].style.height = (pair[1] * 200 / m.height) + '%';
      });
    }
    var text = '';
    if (!moves) {
      text = 'Bu davranışta bot noktasında durur; yarıçap kullanılmaz.';
    } else if (metin) {
      text = 'Bot merkezden en fazla ' + eff + ' koordinat (yaklaşık ' + eff + ' m) uzaktaki Metin\'i arar (kesikli daire). '
        + 'Kart yarıçapı: ' + r + ' (düz daire).';
    } else {
      text = 'Bot merkezden en fazla ' + r + ' koordinat (yaklaşık ' + r + ' m) uzağa gider (mavi daire).';
    }
    if (moves && approx) text += ' Koordinat 0/0 olduğu için daire köy meydanına göre yaklaşık çizilir.';
    if (moves && !show && !approx && !(x || y)) text += ' Daire için haritadan bir nokta seçin.';
    note.textContent = text;
  }

  function fillMaps(selected) {
    var select = form.elements.map_index;
    clear(select);
    maps.slice().sort(function (a, b) {
      return (b.cores.length > 0) - (a.cores.length > 0) || a.index - b.index;
    }).forEach(function (m) {
      select.add(new Option(m.title + ' (#' + m.index + ')' + (m.cores.length ? '' : ' — kapalı'), m.index));
    });
    if (selected && !mapByIndex[selected]) select.add(new Option('Harita ' + selected, selected));
    select.value = selected || 1;
  }

  function minToTime(m) {
    m = Number(m) || 0;
    return ('0' + Math.floor(m / 60)).slice(-2) + ':' + ('0' + (m % 60)).slice(-2);
  }
  function timeToMin(t, def) {
    var p = /^(\d{1,2}):(\d{2})/.exec(t || '');
    return p ? Math.min(1439, Number(p[1]) * 60 + Number(p[2])) : def;
  }
  function fillPersona() {
    var sel = $('bpPersona');
    if (!sel || sel.options.length) return;
    Object.keys(meta.personalities || {}).forEach(function (k) { sel.add(new Option(meta.personalities[k].label, k)); });
    sel.addEventListener('change', function () {
      var p = meta.personalities[sel.value];
      $('bpPersonaHint').textContent = p ? p.hint : '';
    });
  }

  function openForm(b) {
    var d = b || { id: 0, name: '', level: 75, job: 0, sex: 0, empire: 1, alignment: 0, guild_tag: '', mount_vnum: 0, pet_vnum: 0,
      mount_name: '', pet_name: '', map_index: 1, x: 0, y: 0, channel: 1, action: 0, radius: 30, action_target: 0, chat_mode: 0, personality: 0, sched_on: 0, sched_start: 540, sched_end: 1380, sched_days: 127, grp: 0, route: '', flow: '', test_until: 0,
      chat_sec: 120, shop_title: '', max_hp: 5000, skill_group: 0, skill_grade: 1, note: '', enabled: 1, acce_glow: 1, items: {},
      f_damage: 1, f_skill: 1, f_petmount: 1, f_chat: 1, f_shop: 1, f_emote: 1 };
    form.reset();
    fillPersona();
    fillMaps(d.map_index);
    FIELDS.forEach(function (k) { form.elements[k].value = d[k]; });
    $('bpPersonaHint').textContent = (meta.personalities[d.personality] || {}).hint || '';
    form.elements.test_min.value = (d.test_until > 0 && d.id) ? '-1' : '0';
    form.elements.sched_from.value = minToTime(d.sched_start);
    form.elements.sched_to.value = minToTime(d.sched_end);
    form.elements.enabled.checked = !!d.enabled;
    form.elements.acce_glow.checked = !!d.acce_glow;
    draft = { job: d.job, sex: d.sex, empire: d.empire, action: d.action, skill_group: d.skill_group, skill_grade: d.skill_grade };
    chosen = Object.assign({}, d.items);
    ['job', 'sex', 'empire', 'action', 'skill_group', 'skill_grade'].forEach(renderSeg);

    var checks = $('bpFeatureChecks');
    clear(checks);
    FEATURES.forEach(function (k) {
      var f = meta.features[k];
      var label = el('label', 'form-check form-switch'), input = el('input', 'form-check-input');
      input.type = 'checkbox';
      input.name = f.col;
      input.checked = !!d[f.col];
      label.appendChild(input);
      label.appendChild(el('span', 'form-check-label', f.label + (settings[k] ? '' : ' (ana anahtar kapalı)')));
      label.title = f.hint;
      checks.appendChild(label);
    });

    syncAlignPreset();
    setMobName('mount', d.mount_name || '');
    setMobName('pet', d.pet_name || '');
    $('bpDrawerTitle').textContent = d.id ? d.name + ' — düzenle' : 'Yeni bot';
    $('bpFormNote').textContent = '';
    closePicker();
    closeMobPicker();
    renderSlots();
    $('bpDrawer').classList.remove('d-none');
    syncMap();
    syncAction();
    syncSkill();
    routeMode = false;
    renderRoute();
    renderFlow();
    loadShop();
    form.elements.name.focus();
  }
  function closeForm() {
    closePicker();
    closeMobPicker();
    $('bpDrawer').classList.add('d-none');
  }
  function syncAlignPreset() {
    var title = alignTitle(Number(form.elements.alignment.value));
    var select = $('bpAlignPreset');
    meta.alignments.forEach(function (a, i) { if (a.label === title) select.selectedIndex = i; });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    var fields = {};
    FIELDS.forEach(function (k) { fields[k] = form.elements[k].value; });
    Object.assign(fields, draft);
    fields.enabled = form.elements.enabled.checked ? 1 : 0;
    fields.test_min = form.elements.test_min.value;
    fields.sched_start = timeToMin(form.elements.sched_from.value, 540);
    fields.sched_end = timeToMin(form.elements.sched_to.value, 1380);
    fields.acce_glow = form.elements.acce_glow.checked ? 1 : 0;
    FEATURES.forEach(function (k) { var col = meta.features[k].col; fields[col] = form.elements[col].checked ? 1 : 0; });
    Object.keys(SLOTS).forEach(function (k) { fields[SLOTS[k][1]] = chosen[k] ? chosen[k].vnum : 0; });
    busy = true;
    $('bpSave').disabled = true;
    post('save', fields).then(function (r) {
      busy = false;
      $('bpSave').disabled = false;
      if (!r.ok) { $('bpFormNote').textContent = r.error; notify(false, r.error); return; }
      notify(r.applied ? true : 'warn', r.message);
      closeForm();
      load();
    });
  });

  /* ---------- sohbet dosyasi ---------- */
  function chatLoad() {
    var list = $('bpChatList');
    clear(list);
    list.appendChild(el('div', 'bp-muted', 'Sunucudan okunuyor…'));
    get('chat').then(function (r) {
      if (!r.ok) {
        chat.loaded = false;
        clear(list);
        list.appendChild(el('div', 'alert alert-danger', r.error));
        return;
      }
      chat = { loaded: true, rev: r.rev, messages: r.messages, editing: null };
      chatRender();
    });
  }
  function chatRender() {
    var list = $('bpChatList');
    var q = $('bpChatSearch').value.trim().toLocaleLowerCase('tr');
    var shown = chat.messages.filter(function (m) { return !q || m.text.toLocaleLowerCase('tr').indexOf(q) >= 0; });
    $('bpChatCount').textContent = (q ? shown.length + ' / ' : '') + chat.messages.length + ' mesaj';
    clear(list);
    if (!shown.length) list.appendChild(el('div', 'bp-empty', chat.messages.length ? 'Aramaya uyan mesaj yok.' : 'Dosyada mesaj yok.'));
    shown.slice().reverse().forEach(function (m) {
      var row = el('div', 'bp-chat-row');
      if (chat.editing === m.line) {
        var input = el('input', 'form-control');
        input.maxLength = 200;
        input.value = m.text;
        input.setAttribute('aria-label', 'Mesajı düzenle');
        var save = function () { chatSend({ op: 'edit', line: m.line, text: input.value }); };
        input.addEventListener('keydown', function (e) {
          if (e.key === 'Enter') { e.preventDefault(); save(); }
          if (e.key === 'Escape') { chat.editing = null; chatRender(); }
        });
        row.appendChild(input);
        row.appendChild(button('btn btn-sm btn-primary', 'Kaydet', save));
        row.appendChild(button('btn btn-sm btn-link', 'Vazgeç', function () { chat.editing = null; chatRender(); }));
        list.appendChild(row);
        input.focus();
        return;
      }
      row.appendChild(el('span', 'txt', m.text));
      if (meta.canEdit) {
        row.appendChild(button('btn btn-sm btn-outline-secondary', 'Düzenle', function () { chat.editing = m.line; chatRender(); }));
        row.appendChild(button('btn btn-sm btn-outline-danger', 'Sil', function () {
          ask('Mesaj silinsin mi?', m.text, 'Sil', function () { chatSend({ op: 'delete', line: m.line }); });
        }));
      }
      list.appendChild(row);
    });
  }
  function chatSend(fields, done) {
    if (busy) return;
    busy = true;
    fields.rev = chat.rev;
    post('chatsave', fields).then(function (r) {
      busy = false;
      if (!r.ok) {
        notify(false, r.error);
        if (/değişmiş|degismis/.test(r.error)) chatLoad();
        return;
      }
      chat.rev = r.rev;
      chat.messages = r.messages;
      chat.editing = null;
      notify(r.applied ? true : 'warn', r.message);
      chatRender();
      if (done) done();
    });
  }

  /* ---------- akilli yanitlar ---------- */
  var replies = { loaded: false };
  function replyLoad() {
    var list = $('bpReplyList');
    clear(list);
    list.appendChild(el('div', 'bp-muted', 'Yükleniyor…'));
    get('replies').then(function (r) {
      clear(list);
      if (!r.ok) { list.appendChild(el('div', 'alert alert-danger', r.error)); return; }
      replies.loaded = true;
      replyRender(r.rules);
    });
  }
  function replyRender(rules) {
    var list = $('bpReplyList');
    clear(list);
    if (!rules.length) list.appendChild(el('div', 'bp-empty', 'Yanıt kuralı yok: botlar oyunculara cevap vermez.'));
    rules.forEach(function (rule) { list.appendChild(replyCard(rule)); });
  }
  function replyCard(rule) {
    var node = el('div', 'bp-reply');
    var left = el('label'), triggers = el('textarea', 'form-control');
    left.appendChild(el('span', 'bp-label', 'Oyuncu bunlardan birini yazarsa (virgülle ayırın)'));
    triggers.rows = 4;
    triggers.value = rule.triggers;
    triggers.placeholder = 'kaç lv, level kaç';
    left.appendChild(triggers);
    var right = el('label'), answers = el('textarea', 'form-control');
    right.appendChild(el('span', 'bp-label', 'Bot bunlardan birini söyler (her satıra bir cümle)'));
    answers.rows = 4;
    answers.value = rule.replies;
    answers.placeholder = '99 oldum kanka\nfarm yapıyorum daha';
    right.appendChild(answers);
    triggers.readOnly = answers.readOnly = !meta.canEdit;
    node.appendChild(left);
    node.appendChild(right);

    var foot = el('div', 'bp-reply-foot');
    var sw = el('label', 'form-check form-switch'), input = el('input', 'form-check-input');
    input.type = 'checkbox';
    input.checked = !!rule.enabled;
    input.disabled = !meta.canEdit;
    sw.appendChild(input);
    sw.appendChild(el('span', 'form-check-label', 'Kural açık'));
    foot.appendChild(sw);
    if (meta.canEdit) {
      foot.appendChild(button('btn btn-sm btn-primary', 'Kaydet', function () {
        replySend('replysave', { id: rule.id, triggers: triggers.value, replies: answers.value, enabled: input.checked ? 1 : 0 });
      }));
      foot.appendChild(button('btn btn-sm btn-outline-danger', 'Sil', function () {
        if (!rule.id) { node.remove(); return; }
        ask('Kural silinsin mi?', rule.triggers, 'Sil', function () { replySend('replydelete', { id: rule.id }); });
      }));
    }
    node.appendChild(foot);
    return node;
  }
  function replySend(key, fields) {
    if (busy) return;
    busy = true;
    post(key, fields).then(function (r) {
      busy = false;
      if (!r.ok) { notify(false, r.error); return; }
      notify(r.applied ? true : 'warn', r.message);
      replyRender(r.rules);
    });
  }

  /* ---------- olaylar ---------- */
  Array.prototype.forEach.call(root.querySelectorAll('[data-tab]'), function (tab) {
    tab.addEventListener('click', function () {
      var name = tab.getAttribute('data-tab');
      Array.prototype.forEach.call(root.querySelectorAll('[data-tab]'), function (t) {
        t.classList.toggle('active', t === tab);
        t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
      });
      Array.prototype.forEach.call(root.querySelectorAll('[data-panel]'), function (p) {
        p.classList.toggle('d-none', p.getAttribute('data-panel') !== name);
      });
      if (name === 'chat' && !chat.loaded) chatLoad();
      if (name === 'reply' && !replies.loaded) replyLoad();
    });
  });
  if ($('bpReplyNew')) $('bpReplyNew').addEventListener('click', function () {
    if (!replies.loaded) return;
    var list = $('bpReplyList'), card = replyCard({ id: 0, triggers: '', replies: '', enabled: 1 });
    var empty = list.querySelector('.bp-empty');
    if (empty) empty.remove();
    list.insertBefore(card, list.firstChild);
    card.querySelector('textarea').focus();
  });
  $('bpChatSearch').addEventListener('input', function () { if (chat.loaded) chatRender(); });
  $('bpChatRefresh').addEventListener('click', chatLoad);
  if ($('bpChatForm')) $('bpChatForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var input = $('bpChatNew');
    if (!input.value.trim() || !chat.loaded) return;
    chatSend({ op: 'add', text: input.value }, function () { input.value = ''; });
  });

  Array.prototype.forEach.call(root.querySelectorAll('[data-close]'), function (b) { b.addEventListener('click', closeForm); });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || $('bpDrawer').classList.contains('d-none')) return;
    if (pickSlot) { closePicker(); renderSlots(); } else if (mobKind) closeMobPicker(); else closeForm();
  });
  $('bpPickerClose').addEventListener('click', function () { closePicker(); renderSlots(); });
  $('bpPickerQ').addEventListener('input', function () { clearTimeout(pickTimer); pickTimer = setTimeout(searchItems, 300); });
  $('bpPickerQ').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  $('bpPlus9').addEventListener('change', searchItems);
  Array.prototype.forEach.call(root.querySelectorAll('[data-mob]'), function (b) {
    b.addEventListener('click', function () { openMobPicker(b.getAttribute('data-mob')); });
  });
  $('bpMobClose').addEventListener('click', closeMobPicker);
  $('bpMobQ').addEventListener('input', function () { clearTimeout(mobTimer); mobTimer = setTimeout(searchMobs, 300); });
  $('bpMobQ').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  ['mount', 'pet'].forEach(function (kind) {
    form.elements[kind + '_vnum'].addEventListener('input', function () { setMobName(kind, ''); syncSkill(); });
  });

  meta.alignments.forEach(function (a) { $('bpAlignPreset').add(new Option(a.label, a.value)); });
  $('bpAlignPreset').addEventListener('change', function () { form.elements.alignment.value = this.value; });
  form.elements.alignment.addEventListener('input', syncAlignPreset);

  form.elements.map_index.addEventListener('change', function () {
    form.elements.x.value = 0;
    form.elements.y.value = 0;
    syncMap();
    syncAction();
  });
  form.elements.x.addEventListener('input', syncAction);
  form.elements.y.addEventListener('input', syncAction);
  form.elements.radius.addEventListener('input', syncPin);
  $('bpTown').addEventListener('click', function () { form.elements.x.value = 0; form.elements.y.value = 0; syncAction(); });
  $('bpPlazaBtn').addEventListener('click', function () { toPlaza(); syncAction(); });
  $('bpMap').addEventListener('click', function (e) {
    var m = mapByIndex[Number(form.elements.map_index.value)];
    if (!m) return;
    var rect = this.querySelector('img').getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    var cx = Math.max(1, Math.min(m.width - 1, Math.round((e.clientX - rect.left) / rect.width * m.width)));
    var cy = Math.max(1, Math.min(m.height - 1, Math.round((e.clientY - rect.top) / rect.height * m.height)));
    if (routeMode) {
      var pts = routePoints();
      if (pts.length < 20) { pts.push([cx, cy]); setRoute(pts); }
      return;
    }
    form.elements.x.value = cx;
    form.elements.y.value = cy;
    syncAction();
  });

  $('bpSearch').addEventListener('input', renderList);
  $('bpFilterMap').addEventListener('change', renderList);
  $('bpFilterAction').addEventListener('change', renderList);
  if ($('bpNew')) $('bpNew').addEventListener('click', function () { openForm(null); });
  if ($('bpReload')) $('bpReload').addEventListener('click', function () { act('reload', {}); });
  if ($('bpAllOn')) {
    $('bpAllOn').addEventListener('click', function () {
      ask('Tüm botlar açılsın mı?', bots.length + ' tanımlı bot oyuna alınacak.', 'Tümünü aç', function () { act('bulk', { op: 'enable' }); });
    });
    $('bpAllOff').addEventListener('click', function () {
      ask('Tüm botlar kapatılsın mı?', 'Bütün botlar oyundan çıkarılacak.', 'Tümünü kapat', function () { act('bulk', { op: 'disable' }); });
    });
    $('bpAllModeApply').addEventListener('click', function () {
      var value = $('bpAllMode').value;
      if (value === '') { notify('warn', 'Önce bir mod seçin'); return; }
      ask('Tüm botların modu değişsin mi?', bots.length + ' botun modu “' + actionLabel(value) + '” olacak.', 'Değiştir',
        function () { act('bulk', { op: 'mode', action: value }); });
    });
  }

  get('maps').then(function (r) {
    if (!r.ok) notify('warn', r.error);
    maps = r.maps || [];
    maps.forEach(function (m) { mapByIndex[m.index] = m; });
    load();
  });
})();
