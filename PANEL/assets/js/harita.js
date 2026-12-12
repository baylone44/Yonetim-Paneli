/* Harita Yonetimi: 1 gorsel pikseli = 1 oyun koordinati (MapSize x 256). */
(function () {
  'use strict';
  var root = document.getElementById('hyRoot');
  if (!root) return;

  var $ = function (id) { return document.getElementById(id); };
  var canvas = $('hyCanvas'), ctx = canvas.getContext('2d'), stage = $('hyStage');
  var LAYERS = ['regen', 'stone', 'boss', 'npc'];
  var KIND_FILE = { mob: 'regen', group: 'regen', groupset: 'regen', metin: 'stone', boss: 'boss', npc: 'npc' };
  var KIND_HINT = {
    mob: 'regen.txt dosyasına "m" satırı olarak yazılır.',
    group: 'regen.txt dosyasına "g" satırı olarak yazılır (group.txt).',
    groupset: 'regen.txt dosyasına "r" satırı yazılır; her doğuşta gruplardan biri rastgele gelir.',
    metin: 'stone.txt dosyasına yazılır.', boss: 'boss.txt dosyasına yazılır.', npc: 'npc.txt dosyasına yazılır.'
  };
  // Oyun kodu: acisi (yon - 1) x 45 derece; 0 = guney (+Y), 90 = dogu (+X)
  var DIRS = { 1: 'Güney', 2: 'Güneydoğu', 3: 'Doğu', 4: 'Kuzeydoğu', 5: 'Kuzey', 6: 'Kuzeybatı', 7: 'Batı', 8: 'Güneybatı' };
  var NPC_TYPES = { NPC: 'NPC', WARP: 'Işınlayıcı', GOTO: 'Geçiş noktası' };
  var PENDING_KEY = 'hyPendingRestart';

  var maps = [], current = null, data = null, image = null;
  var view = { scale: 1, x: 0, y: 0 }, fitted = true;
  var pinned = null, near = [], highlight = null, chosen = null;
  var cores = {}, busy = false, restarting = null, loadSeq = 0, searchSeq = 0, searchTimer = null;

  // ---------------------------------------------------------------- yardimcilar

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  function request(url, options) {
    options = options || {};
    options.credentials = 'same-origin';
    options.headers = { 'X-Requested-With': 'XMLHttpRequest' };
    return fetch(url, options).then(function (r) {
      return r.text().then(function (t) { return normalize(r.status, t); });
    }).catch(function () { return { ok: false, unsure: true, error: 'Panele ulaşılamadı' }; });
  }

  /**
   * Her yanıtı { ok, error } biçimine getirir. Panel çatısının hata yanıtında
   * "ok/error" yoktur; { title, message, code } gelir.
   * unsure: istek sunucuda yarıda kalmış olabilir (işlem yapılmış olabilir).
   */
  function normalize(status, text) {
    var body = null;
    try { body = JSON.parse(text); } catch (e) { /* JSON degil */ }
    if (body && typeof body.ok === 'boolean') {
      if (!body.ok && !body.error) body.error = 'İşlem başarısız (HTTP ' + status + '), ayrıntı bildirilmedi';
      return body;
    }
    var detail = body && (body.message || body.title);
    var error;
    if (status === 403) {
      error = 'Güvenlik anahtarı (CSRF) geçersiz veya süresi dolmuş. Sayfayı yenileyip tekrar deneyin.';
    } else if (detail) {
      error = (/database|mysql/i.test(detail + ' ' + (body.type || '')) ? 'Panel veritabanı (MySQL) hatası: ' : 'Panel hatası: ') + detail;
    } else {
      error = 'Panel beklenmeyen yanıt verdi (HTTP ' + status + '). Oturum süresi dolmuş olabilir; sayfayı yenileyin.';
    }
    return { ok: false, unsure: status >= 500, error: error };
  }

  function get(key, params) {
    var url = root.getAttribute('data-' + key);
    if (params) url += (url.indexOf('?') < 0 ? '?' : '&') + new URLSearchParams(params).toString();
    return request(url);
  }

  function post(key, fields) {
    var form = new FormData();
    form.set(root.getAttribute('data-csrf-name'), root.getAttribute('data-csrf-hash'));
    Object.keys(fields).forEach(function (k) { form.set(k, fields[k]); });
    return request(root.getAttribute('data-' + key), { method: 'POST', body: form });
  }

  function showError(message) {
    var box = $('hyError');
    box.textContent = message || '';
    box.classList.toggle('d-none', !message);
  }

  function notify(type, message) {
    if (window.toastr) window.toastr[type](esc(message));
    else if (type === 'error') showError(message);
  }

  /** Ekleme / silme sonucu: gercek mesaji gosterir. */
  function report(res, success) {
    if (res.ok) {
      notify('success', success);
      if (res.warning) notify('warning', res.warning);
      return;
    }
    notify('error', res.error);
  }

  function failureText(res) {
    return res.error + (res.unsure ? ' İşlem sunucuda yapılmış olabilir; tekrar denemeden önce haritadaki kayıtları kontrol edin.' : '');
  }

  function esc(text) {
    return String(text).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; });
  }

  function confirmBox(title, text, button) {
    if (!window.Swal) return Promise.resolve(window.confirm(title + '\n\n' + text));
    return window.Swal.fire({
      title: title, text: text, icon: 'warning', showCancelButton: true,
      confirmButtonText: button, cancelButtonText: 'Vazgeç', confirmButtonColor: '#d63939'
    }).then(function (r) { return !!(r.isConfirmed || r.value === true); });
  }

  function duration(entry) {
    var s = entry.seconds;
    if (s === null || s === undefined) return '';
    if (s === 0) return 'tekrar doğmaz';
    if (s % 3600 === 0) return (s / 3600) + ' saat';
    if (s % 60 === 0) return (s / 60) + ' dk';
    return s + ' sn';
  }

  // ---------------------------------------------------------------- harita listesi

  /** Arama icin: buyuk/kucuk harf ve Turkce karakter farkini yok sayar. */
  function fold(text) {
    return String(text).replace(/İ/g, 'i').toLowerCase().replace(/[çğıöşü]/g, function (c) {
      return 'cgiosu'.charAt('çğıöşü'.indexOf(c));
    });
  }

  /** "Yongan Bölgesi (metin2_map_a1)"; adi bilinmeyen haritada yalnizca klasor adi. */
  function label(m) { return m.title ? m.title + ' (' + m.name + ')' : m.name; }

  function renderList() {
    var q = fold($('hyMapQ').value.trim());
    var onlyActive = $('hyOnlyActive').checked;
    var list = $('hyMapList');
    list.textContent = '';
    var shown = maps.filter(function (m) {
      if (onlyActive && !m.cores.length) return false;
      return !q || fold(label(m)).indexOf(q) >= 0 || String(m.index) === q;
    });
    shown.forEach(function (m) {
      var button = el('button', 'hy-map' + (current && current.name === m.name ? ' active' : ''));
      button.type = 'button';
      button.dataset.map = m.name;
      var heading = el('strong', '', m.title || m.name);
      if (m.title) {
        heading.appendChild(document.createTextNode(' '));
        heading.appendChild(el('span', 'hy-folder', '(' + m.name + ')'));
      }
      button.appendChild(heading);
      var info = el('small');
      info.appendChild(el('span', '', m.index === null ? 'indexsiz' : '#' + m.index));
      info.appendChild(el('span', '', m.size[0] + '×' + m.size[1]));
      info.appendChild(el('span', '', LAYERS.map(function (k) { return m.counts[k] || 0; }).join(' / ')));
      if (!m.image) info.appendChild(el('span', 'hy-noimg', 'görsel yok'));
      button.appendChild(info);
      button.addEventListener('click', function () { openMap(m.name); });
      list.appendChild(button);
    });
    $('hyMapCount').textContent = shown.length + ' harita (sayılar: mob / metin / boss / npc)';
  }

  function loadList() {
    return get('list').then(function (res) {
      if (!res.ok) { showError(res.error); $('hyMapCount').textContent = 'Liste alınamadı'; return false; }
      maps = res.maps;
      renderList();
      return true;
    });
  }

  // ---------------------------------------------------------------- harita yukleme

  function openMap(name, keepView) {
    var meta = maps.filter(function (m) { return m.name === name; })[0];
    if (!meta) return Promise.resolve();
    var seq = ++loadSeq;
    var changed = !current || current.name !== name;
    showError('');
    if (changed) {
      current = meta;
      data = null; image = null; pinned = null; near = []; highlight = null;
      resetExtras();
      history.replaceState(null, '', '#' + encodeURIComponent(name));
      renderList();
      syncPanels();
      overlay('Harita yükleniyor...');
      draw();
    }
    $('hyReload').disabled = true;
    var picture = (!changed && image) ? Promise.resolve(image) : new Promise(function (resolve) {
      if (!meta.image) return resolve(null);
      var img = new Image();
      img.onload = function () { resolve(img); };
      img.onerror = function () { resolve(null); };
      img.src = meta.image;
    });
    return Promise.all([get('map', { map: name }), picture]).then(function (out) {
      if (seq !== loadSeq) return;
      $('hyReload').disabled = false;
      var res = out[0];
      if (!res.ok) { overlay('Harita okunamadı'); showError(res.error); return; }
      data = res;
      image = out[1];
      current.width = res.map.width;
      current.height = res.map.height;
      current.cores = res.map.cores;
      LAYERS.forEach(function (k) { current.counts[k] = res.files[k].entries.length; });
      var problems = LAYERS.filter(function (k) { return res.files[k].problem; })
        .map(function (k) { return k + '.txt: ' + res.files[k].problem + ' (bu dosyaya panelden yazılamaz)'; });
      showError(problems.join(' • '));
      overlay('');
      if (changed && !keepView) fit();
      refreshNear();
      renderList();
      syncPanels();
      afterLoad();
      draw();
      loadStatus();
    });
  }

  function overlay(text) {
    $('hyOverlay').textContent = text;
    $('hyOverlay').classList.toggle('d-none', !text);
  }

  // ---------------------------------------------------------------- cizim

  function resize() {
    var ratio = window.devicePixelRatio || 1;
    var w = stage.clientWidth, h = stage.clientHeight;
    if (!w || !h) return;
    canvas.width = Math.round(w * ratio);
    canvas.height = Math.round(h * ratio);
    if (fitted && current) fit();
    draw();
  }

  function fit() {
    if (!current) return;
    var w = stage.clientWidth, h = stage.clientHeight;
    view.scale = Math.min((w - 16) / current.width, (h - 16) / current.height);
    view.x = (w - current.width * view.scale) / 2;
    view.y = (h - current.height * view.scale) / 2;
    fitted = true;
    draw();
  }

  function zoomAt(factor, sx, sy) {
    if (!current) return;
    var min = Math.min(stage.clientWidth / current.width, stage.clientHeight / current.height) * 0.5;
    var next = Math.max(min, Math.min(16, view.scale * factor));
    view.x = sx - (sx - view.x) * next / view.scale;
    view.y = sy - (sy - view.y) * next / view.scale;
    view.scale = next;
    fitted = false;
    draw();
  }

  function toScreen(x, y) { return { x: view.x + x * view.scale, y: view.y + y * view.scale }; }
  function toMap(sx, sy) { return { x: (sx - view.x) / view.scale, y: (sy - view.y) / view.scale }; }

  function layerOn(k) { return root.querySelector('[data-layer="' + k + '"]').checked; }

  function eachEntry(fn) {
    if (!data) return;
    LAYERS.forEach(function (k) {
      if (!layerOn(k)) return;
      data.files[k].entries.forEach(function (e) { fn(k, e); });
    });
  }

  function shape(kind, x, y, r) {
    ctx.beginPath();
    if (kind === 'npc') {
      ctx.rect(x - r, y - r, r * 2, r * 2);
    } else if (kind === 'stone') {
      ctx.moveTo(x, y - r * 1.35); ctx.lineTo(x + r * 1.35, y); ctx.lineTo(x, y + r * 1.35); ctx.lineTo(x - r * 1.35, y);
      ctx.closePath();
    } else if (kind === 'boss') {
      for (var i = 0; i < 10; i++) {
        var a = -Math.PI / 2 + i * Math.PI / 5, d = i % 2 ? r * 0.75 : r * 1.75;
        ctx[i ? 'lineTo' : 'moveTo'](x + Math.cos(a) * d, y + Math.sin(a) * d);
      }
      ctx.closePath();
    } else {
      ctx.arc(x, y, r, 0, Math.PI * 2);
    }
  }

  function area(x, y, rx, ry, stroke, fill) {
    var a = toScreen(x - rx, y - ry);
    ctx.fillStyle = fill;
    ctx.strokeStyle = stroke;
    ctx.lineWidth = 1.5;
    ctx.fillRect(a.x, a.y, rx * 2 * view.scale, ry * 2 * view.scale);
    ctx.strokeRect(a.x, a.y, rx * 2 * view.scale, ry * 2 * view.scale);
  }

  /** Bakis yonu oku (ekranda yukarisi kuzey). */
  function arrow(x, y, dir, length, color) {
    var a = (dir - 1) * Math.PI / 4, dx = Math.sin(a), dy = Math.cos(a);
    var tx = x + dx * length, ty = y + dy * length, head = Math.max(5, length * 0.4);
    [['#000', 4.5], [color, 2]].forEach(function (s) {
      ctx.strokeStyle = s[0]; ctx.lineWidth = s[1]; ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(x, y); ctx.lineTo(tx, ty);
      [2.6, -2.6].forEach(function (turn) {
        ctx.moveTo(tx, ty);
        ctx.lineTo(tx + Math.sin(a + turn) * head, ty + Math.cos(a + turn) * head);
      });
      ctx.stroke();
    });
  }

  function chosenDir() {
    var box = root.querySelector('input[name="hyDir"]:checked');
    return box ? Number(box.value) : 0;
  }

  function draw() {
    var ratio = window.devicePixelRatio || 1;
    var w = canvas.width / ratio, h = canvas.height / ratio;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, w, h);
    if (!current || !current.width) return;
    var mw = current.width * view.scale, mh = current.height * view.scale;
    if (image) {
      ctx.imageSmoothingEnabled = view.scale < 2;
      ctx.drawImage(image, view.x, view.y, mw, mh);
    } else {
      ctx.fillStyle = '#1b2632';
      ctx.fillRect(view.x, view.y, mw, mh);
      ctx.strokeStyle = '#34465a';
      ctx.lineWidth = 1;
      for (var gx = 0; gx <= current.width; gx += 128) {
        ctx.beginPath(); ctx.moveTo(view.x + gx * view.scale, view.y); ctx.lineTo(view.x + gx * view.scale, view.y + mh); ctx.stroke();
      }
      for (var gy = 0; gy <= current.height; gy += 128) {
        ctx.beginPath(); ctx.moveTo(view.x, view.y + gy * view.scale); ctx.lineTo(view.x + mw, view.y + gy * view.scale); ctx.stroke();
      }
    }
    drawHeat();
    var styles = getComputedStyle(root);
    var colors = {};
    LAYERS.forEach(function (k) { colors[k] = styles.getPropertyValue('--hy-' + k).trim(); });
    var radius = Math.max(2.5, Math.min(7, 2.5 + view.scale * 1.6));
    eachEntry(function (k, e) {
      var p = toScreen(e.x, e.y);
      if (e.type.charAt(0) === 'e') {
        area(e.x, e.y, e.rx, e.ry, '#cbd5e1', 'rgba(148,163,184,.15)');
        return;
      }
      if (p.x < -30 || p.y < -30 || p.x > w + 30 || p.y > h + 30) return;
      if (k === 'npc' && DIRS[e.dir]) arrow(p.x, p.y, e.dir, radius * 3.2, colors.npc);
      shape(k, p.x, p.y, k === 'regen' ? radius : radius * 1.1);
      ctx.fillStyle = colors[k];
      ctx.fill();
      ctx.lineWidth = 1.2;
      ctx.strokeStyle = '#000';
      ctx.stroke();
      if (/^[gr]/.test(e.type)) {  // grup kayitlari: ortasi beyaz
        ctx.beginPath(); ctx.arc(p.x, p.y, radius * 0.38, 0, Math.PI * 2);
        ctx.fillStyle = '#fff'; ctx.fill();
      }
    });
    drawOverlays();
    if (highlight) {
      var e = highlight.entry, hp = toScreen(e.x, e.y);
      area(e.x, e.y, e.rx, e.ry, '#fff', 'rgba(255,255,255,.2)');
      ctx.beginPath(); ctx.arc(hp.x, hp.y, radius + 6, 0, Math.PI * 2);
      ctx.lineWidth = 3; ctx.strokeStyle = '#fff'; ctx.stroke();
    }
    if (pinned) {
      var q = toScreen(pinned.x, pinned.y);
      var npc = kind() === 'npc';
      var rx = npc ? 0 : Number($('hyRx').value) || 0, ry = npc ? 0 : Number($('hyRy').value) || 0;
      if (rx || ry) area(pinned.x, pinned.y, rx, ry, '#22d3ee', 'rgba(34,211,238,.18)');
      if (npc && chosenDir()) arrow(q.x, q.y, chosenDir(), 34, '#22d3ee');
      [['#000', 4], ['#22d3ee', 2]].forEach(function (s) {
        ctx.strokeStyle = s[0]; ctx.lineWidth = s[1];
        ctx.beginPath();
        ctx.moveTo(q.x - 14, q.y); ctx.lineTo(q.x - 4, q.y); ctx.moveTo(q.x + 4, q.y); ctx.lineTo(q.x + 14, q.y);
        ctx.moveTo(q.x, q.y - 14); ctx.lineTo(q.x, q.y - 4); ctx.moveTo(q.x, q.y + 4); ctx.lineTo(q.x, q.y + 14);
        ctx.stroke();
      });
    }
  }

  // ---------------------------------------------------------------- secim

  function hitTest(sx, sy) {
    var hits = [];
    eachEntry(function (k, e) {
      var p = toScreen(e.x, e.y), d = Math.hypot(p.x - sx, p.y - sy);
      if (d <= 10) hits.push({ file: k, entry: e, d: d });
    });
    return hits.sort(function (a, b) { return a.d - b.d; });
  }

  function mapPoint(sx, sy) {
    if (!current || !current.width) return null;
    var m = toMap(sx, sy), x = Math.round(m.x), y = Math.round(m.y);
    return (x >= 0 && y >= 0 && x <= current.width && y <= current.height) ? { x: x, y: y } : null;
  }

  function setPinned(point, hits) {
    pinned = point;
    near = hits || [];
    highlight = near[0] || null;
    syncPanels();
    draw();
  }

  /** Dosya yeniden okununca secili noktadaki kayit listesini tazeler. */
  function refreshNear() {
    highlight = null;
    if (!pinned) { near = []; return; }
    var p = toScreen(pinned.x, pinned.y);
    near = hitTest(p.x, p.y);
  }

  function syncPanels() {
    $('hyName').textContent = current ? label(current) : 'Harita seçin';
    var meta = '';
    if (current && current.width) {
      meta = (current.index === null ? 'indexsiz' : '#' + current.index) + ' • ' + current.width + '×' + current.height +
        ' koordinat • ' + (current.cores.length ? 'aktif' : 'hiçbir core yüklemiyor');
      if (current.source) meta += ' • görsel: ' + current.source;
    }
    $('hyMeta').textContent = meta;
    LAYERS.forEach(function (k) {
      root.querySelector('[data-count="' + k + '"]').textContent = data ? data.files[k].entries.length : 0;
    });
    if (document.activeElement !== $('hyX')) $('hyX').value = pinned ? pinned.x : '';
    if (document.activeElement !== $('hyY')) $('hyY').value = pinned ? pinned.y : '';
    $('hyX').max = current && current.width ? current.width - 1 : '';
    $('hyY').max = current && current.height ? current.height - 1 : '';
    $('hyCopy').disabled = !pinned;
    $('hyWorld').textContent = pinned && data
      ? 'Dünya koordinatı: ' + (data.map.base[0] + pinned.x * 100) + ', ' + (data.map.base[1] + pinned.y * 100)
      : 'Haritaya tıklayın.';
    renderNear();
    renderCores();
    syncSave();
  }

  function direction(entry) {
    if (entry.dir === 0) return 'Bakış yönü: rastgele';
    var dir = (entry.dir - 1) % 8 + 1;
    return DIRS[dir] ? 'Bakış yönü: ' + entry.dir + ' (' + DIRS[dir] + ')' : '';
  }

  /** Grup / grup kumesi kaydinin icindeki canavarlar (satir satir). */
  function groupLines(entry) {
    var letter = entry.type.charAt(0);
    var view = data && data.groups[letter] && data.groups[letter][entry.vnum];
    if (!view) return [];
    if (!view.defined) return [letter === 'g' ? 'group.txt dosyasında bu numara yok; oyunda doğmaz.' : 'group_group.txt dosyasında bu numara yok; oyunda doğmaz.'];
    if (letter === 'g') {
      return view.members.map(function (m) {
        return m.count + 'x ' + m.name + (m.level ? ' (Sv ' + m.level + ')' : '') + ' • vnum ' + m.vnum;
      });
    }
    return view.groups.map(function (g) {
      return 'Grup #' + g.vnum + (g.times > 1 ? ' (' + g.times + ' pay)' : '') + ': ' + g.summary;
    });
  }

  function renderNear() {
    var box = $('hyNear');
    box.textContent = '';
    $('hyNearCard').classList.toggle('d-none', !near.length);
    near.forEach(function (hit) {
      var e = hit.entry, letter = e.type.charAt(0);
      var row = el('div', 'hy-rec');
      row.appendChild(el('i', 'hy-dot hy-' + hit.file + ' mt-1'));
      var info = el('div');
      var title = letter === 'g' ? 'Grup Mob #' + e.vnum : letter === 'r' ? 'Grup Kümesi #' + e.vnum : e.name + (e.level ? ' (Sv ' + e.level + ')' : '');
      info.appendChild(el('strong', '', title));
      if (letter === 'e') {
        info.appendChild(el('small', '', 'X ' + e.x + ', Y ' + e.y));
      } else if (hit.file === 'npc') {
        info.appendChild(el('small', '', (NPC_TYPES[e.mob_type] ? NPC_TYPES[e.mob_type] + ' • ' : '') + 'vnum ' + e.vnum + ' • X ' + e.x + ', Y ' + e.y));
        info.appendChild(el('small', '', direction(e)));
        info.appendChild(el('small', '', 'npc.txt satır ' + e.line));
      } else {
        info.appendChild(el('small', '', (letter === 'g' || letter === 'r' ? e.type + ' satırı' : 'vnum ' + e.vnum) +
          ' • X ' + e.x + ', Y ' + e.y + ' • yarıçap ' + e.rx + '×' + e.ry));
        info.appendChild(el('small', '', duration(e) + ' • adet ' + e.count + ' • ' + hit.file + '.txt satır ' + e.line));
      }
      if (letter === 's') info.appendChild(el('small', '', 'Haritanın rastgele bir yerinde doğar.'));
      if (letter === 'g' || letter === 'r') {
        if (letter === 'r') info.appendChild(el('small', '', 'Her doğuşta aşağıdaki gruplardan biri gelir:'));
        var list = el('ul', 'hy-members');
        groupLines(e).forEach(function (line) { list.appendChild(el('li', '', line)); });
        info.appendChild(list);
      }
      row.appendChild(info);
      var remove = el('button', 'btn btn-outline-danger btn-sm', 'Sil');
      remove.type = 'button';
      remove.disabled = busy || !!data.files[hit.file].problem;
      remove.addEventListener('click', function () { removeEntry(hit); });
      var edit = el('button', 'btn btn-outline-primary btn-sm', 'Düzenle');
      edit.type = 'button';
      edit.disabled = remove.disabled || letter === 'e';
      edit.addEventListener('click', function () { openEdit(hit); });
      var actions = el('div', 'hy-actions');
      actions.appendChild(edit);
      actions.appendChild(remove);
      row.appendChild(actions);
      row.addEventListener('mouseenter', function () { highlight = hit; draw(); });
      box.appendChild(row);
    });
  }

  function removeEntry(hit) {
    if (busy || !data) return;
    var e = hit.entry, name = current.name, rev = data.files[hit.file].rev;
    highlight = hit;
    draw();
    confirmBox('Kayıt silinsin mi?',
      e.name + ' — X ' + e.x + ', Y ' + e.y + ' (' + hit.file + '.txt, satır ' + e.line + '). Dosyanın yedeği alınır.', 'Sil')
      .then(function (yes) {
        if (!yes || busy) return;
        busy = true;
        renderNear(); syncSave();
        post('delete', { map: name, file: hit.file, rev: rev, no: e.no, raw: e.raw }).then(function (res) {
          busy = false;
          report(res, 'Silindi: ' + e.name);
          if (res.ok) markPending();
          openMap(name, true).then(function () { if (!res.ok) showError(failureText(res)); });
        });
      });
  }

  // ---------------------------------------------------------------- ekleme

  function kind() { return root.querySelector('input[name="hyKind"]:checked').value; }

  function validPoint() {
    return !!(pinned && current && pinned.x >= 1 && pinned.y >= 1 && pinned.x < current.width && pinned.y < current.height);
  }

  function syncSave() {
    var file = KIND_FILE[kind()];
    var reason = '';
    if (!data) reason = 'Harita seçin.';
    else if (data.files[file].problem) reason = file + '.txt bozuk; panelden yazılamaz.';
    else if (!pinned) reason = 'Haritada bir noktaya tıklayın.';
    else if (!validPoint()) reason = 'Koordinat harita sınırının içinde olmalı.';
    else if (!chosen) reason = { group: 'Listeden grup seçin.', groupset: 'Listeden grup kümesi seçin.', npc: 'Listeden NPC seçin.' }[kind()] || 'Listeden yaratık seçin.';
    else if (kind() === 'npc' && !chosenDir()) reason = 'Bakış yönünü seçin.';
    $('hySave').disabled = busy || !!reason;
    $('hySaveHint').textContent = reason || (current.cores.length ? file + '.txt • X ' + pinned.x + ', Y ' + pinned.y
      : 'Dikkat: bu haritayı hiçbir core yüklemiyor.');
  }

  function setChosen(item) {
    chosen = item;
    var box = $('hyChosen');
    box.textContent = '';
    box.classList.toggle('d-none', !item);
    if (item) {
      box.appendChild(el('span', '', item.summary ? item.name + ' • ' + item.summary
        : item.name + ' • vnum ' + item.vnum + (item.level && kind() !== 'npc' ? ' • Sv ' + item.level : '')));
      var clear = el('button', 'btn-close');
      clear.type = 'button';
      clear.setAttribute('aria-label', 'Seçimi kaldır');
      clear.addEventListener('click', function () { setChosen(null); });
      box.appendChild(clear);
      $('hyResults').classList.add('d-none');
    }
    syncSave();
  }

  function search() {
    var seq = ++searchSeq;
    get('search', { kind: kind(), q: $('hyMobQ').value.trim() }).then(function (res) {
      if (seq !== searchSeq) return;
      var box = $('hyResults');
      box.textContent = '';
      box.classList.remove('d-none');
      if (!res.ok) { box.appendChild(el('div', 'hy-result', res.error)); return; }
      if (!res.items.length) { box.appendChild(el('div', 'hy-result', 'Sonuç yok')); return; }
      res.items.forEach(function (item) {
        var button = el('button', 'hy-result', item.name + ' ');
        button.type = 'button';
        var note = item.detail ? item.detail
          : 'vnum ' + item.vnum + (kind() === 'npc' ? '' : ' • Sv ' + item.level + (item.type === 'STONE' ? '' : ' • ' + item.rank));
        if (item.detail) button.appendChild(el('br'));
        if (note.length > 220) { button.title = note; note = note.slice(0, 220) + '…'; }
        button.appendChild(el('small', '', note));
        button.addEventListener('click', function () { setChosen(item); $('hyMobQ').value = ''; });
        box.appendChild(button);
      });
      if (res.total > res.items.length) box.appendChild(el('div', 'hy-result', (res.total - res.items.length) + ' sonuç daha var; aramayı daraltın.'));
    });
  }

  $('hyForm').addEventListener('submit', function (event) {
    event.preventDefault();
    if (busy || !data || !validPoint() || !chosen) return;
    var name = current.name;
    busy = true;
    syncSave();
    post('add', {
      map: name, kind: kind(), vnum: chosen.vnum, x: pinned.x, y: pinned.y,
      rx: $('hyRx').value, ry: $('hyRy').value, count: $('hyCount').value, fixed: $('hyFixed').checked ? '1' : '0',
      time_value: $('hyTime').value, time_unit: $('hyUnit').value, dir: chosenDir() || ''
    }).then(function (res) {
      busy = false;
      report(res, res.name + ' ' + res.file + '.txt dosyasına eklendi');
      if (res.ok) {
        root.querySelector('[data-layer="' + res.file + '"]').checked = true;
        markPending();
      }
      // Basarisizlikta da yeniden okunur: dosyanin gercek hali gorunsun
      openMap(name, true).then(function () { if (!res.ok) showError(failureText(res)); });
    });
  });

  // ---------------------------------------------------------------- core durumu

  function readPending() {
    try { return JSON.parse(localStorage.getItem(PENDING_KEY)) || {}; } catch (e) { return {}; }
  }

  function writePending(pending) {
    try { localStorage.setItem(PENDING_KEY, JSON.stringify(pending)); } catch (e) { /* depolama kapali */ }
    renderPending();
  }

  /** Degisiklik yapildiginda acik core'larin pid'ini hatirlar; pid degisince uyari kalkar. */
  function markPending() {
    var map = current;
    get('status').then(function (res) {
      if (!res.ok) return;
      cores = res.cores;
      var pending = readPending();
      map.cores.forEach(function (c) {
        if (cores[c] && cores[c].running) pending[c] = cores[c].pid;
      });
      writePending(pending);
      renderCores();
    });
  }

  function renderPending() {
    var names = Object.keys(readPending()).sort();
    var box = $('hyPending');
    box.classList.toggle('d-none', !names.length);
    box.textContent = names.length ? 'Henüz oyuna yansımayan harita değişikliği var. Yeniden başlatılması gereken core: ' + names.join(', ') : '';
  }

  function loadStatus() {
    return get('status').then(function (res) {
      if (!res.ok) return;
      cores = res.cores;
      var pending = readPending();
      Object.keys(pending).forEach(function (c) {
        if (!cores[c] || !cores[c].running || cores[c].pid !== pending[c]) delete pending[c];
      });
      writePending(pending);
      renderCores();
    });
  }

  function renderCores() {
    var list = current && current.cores ? current.cores : [];
    $('hyCoreCard').classList.toggle('d-none', !list.length);
    var box = $('hyCores');
    box.textContent = '';
    var pending = readPending();
    list.forEach(function (c) {
      var state = cores[c];
      var row = el('div', 'hy-core');
      var label = el('span');
      label.appendChild(el('i', 'hy-state' + (state && state.running ? ' on' : '')));
      label.appendChild(document.createTextNode(c + (!state ? '' : state.running ? ' açık' : ' kapalı') + (pending[c] ? ' • bekliyor' : '')));
      row.appendChild(label);
      var button = el('button', 'btn btn-sm ' + (pending[c] ? 'btn-warning' : 'btn-outline-secondary'),
        restarting === c ? 'Başlatılıyor...' : 'Yeniden başlat');
      button.type = 'button';
      button.disabled = !!restarting || !state || !state.running;
      button.addEventListener('click', function () { restart(c); });
      row.appendChild(button);
      box.appendChild(row);
    });
  }

  function restart(core) {
    if (restarting) return;
    confirmBox(core + ' yeniden başlatılsın mı?',
      'Bu core üzerindeki tüm oyuncular oyundan düşer. İşlem bir dakika kadar sürebilir.', 'Yeniden başlat')
      .then(function (yes) {
        if (!yes || restarting) return;
        restarting = core;
        renderCores();
        post('restart', { core: core }).then(function (res) {
          restarting = null;
          report(res, core + ' yeniden başlatıldı');
          showError(res.ok ? '' : res.error);
          loadStatus().then(renderCores);
        });
      });
  }

  // ---------------------------------------------------------------- olaylar

  var drag = null;

  function local(event) {
    var box = canvas.getBoundingClientRect();
    return { x: event.clientX - box.left, y: event.clientY - box.top };
  }

  canvas.addEventListener('pointerdown', function (event) {
    if (event.button !== 0 || !data) return;
    var p = local(event);
    drag = { x: p.x, y: p.y, vx: view.x, vy: view.y, moved: false, select: selecting };
    canvas.setPointerCapture(event.pointerId);
  });

  canvas.addEventListener('pointermove', function (event) {
    var p = local(event);
    if (drag) {
      if (!drag.moved && Math.hypot(p.x - drag.x, p.y - drag.y) > 4) { drag.moved = true; canvas.classList.add('dragging'); }
      if (drag.moved && drag.select) {
        areaSel = areaFromDrag(drag, p); preview = null; syncTools(); draw();
      } else if (drag.moved) {
        view.x = drag.vx + p.x - drag.x;
        view.y = drag.vy + p.y - drag.y;
        fitted = false;
        draw();
      }
    }
    var point = mapPoint(p.x, p.y);
    var out = $('hyReadout').querySelectorAll('b');
    out[0].textContent = point ? point.x : '—';
    out[1].textContent = point ? point.y : '—';
    var tip = $('hyTip');
    var hits = (!drag || !drag.moved) && data ? hitTest(p.x, p.y) : [];
    tip.classList.toggle('d-none', !hits.length);
    if (hits.length) {
      var lines = hits.slice(0, 5).map(function (h) {
        var e = h.entry;
        if (h.file === 'npc') return e.name + ' — ' + direction(e);
        var text = e.name + (e.type === 'e' ? '' : ' — ' + duration(e) + ', adet ' + e.count);
        if (e.type.charAt(0) === 'r') {
          var inner = groupLines(e);
          text += '\n  ' + inner.slice(0, 4).join('\n  ') + (inner.length > 4 ? '\n  +' + (inner.length - 4) + ' grup daha (tıklayın)' : '');
        }
        return text;
      });
      if (hits.length > 5) lines.push('+' + (hits.length - 5) + ' kayıt daha');
      tip.textContent = lines.join('\n');
      tip.style.left = Math.max(4, Math.min(p.x + 14, stage.clientWidth - tip.offsetWidth - 4)) + 'px';
      tip.style.top = Math.max(4, Math.min(p.y + 14, stage.clientHeight - tip.offsetHeight - 4)) + 'px';
    }
  });

  canvas.addEventListener('pointerup', function (event) {
    if (!drag) return;
    var moved = drag.moved, p = local(event);
    drag = null;
    canvas.classList.remove('dragging');
    if (moved) {
      if (selecting) { selecting = false; $('hyAreaBtn').classList.remove('active'); canvas.style.cursor = ''; syncTools(); draw(); }
      return;
    }
    var point = mapPoint(p.x, p.y);
    if (point) setPinned(point, hitTest(p.x, p.y));
  });

  canvas.addEventListener('pointercancel', function () { drag = null; canvas.classList.remove('dragging'); });

  canvas.addEventListener('pointerleave', function () {
    $('hyTip').classList.add('d-none');
    var out = $('hyReadout').querySelectorAll('b');
    out[0].textContent = out[1].textContent = '—';
  });

  canvas.addEventListener('wheel', function (event) {
    if (!data) return;
    event.preventDefault();
    var p = local(event);
    zoomAt(event.deltaY < 0 ? 1.2 : 1 / 1.2, p.x, p.y);
  }, { passive: false });

  $('hyZoomIn').addEventListener('click', function () { zoomAt(1.4, stage.clientWidth / 2, stage.clientHeight / 2); });
  $('hyZoomOut').addEventListener('click', function () { zoomAt(1 / 1.4, stage.clientWidth / 2, stage.clientHeight / 2); });
  $('hyFit').addEventListener('click', fit);
  $('hyReload').addEventListener('click', function () { if (current) openMap(current.name, true); });
  $('hyMapQ').addEventListener('input', renderList);
  $('hyOnlyActive').addEventListener('change', renderList);

  root.querySelectorAll('[data-layer]').forEach(function (box) {
    box.addEventListener('change', function () { refreshNear(); renderNear(); draw(); });
  });

  ['hyX', 'hyY'].forEach(function (id) {
    $(id).addEventListener('input', function () {
      var x = parseInt($('hyX').value, 10), y = parseInt($('hyY').value, 10);
      if (!data || isNaN(x) || isNaN(y)) { pinned = null; near = []; highlight = null; syncSave(); draw(); return; }
      pinned = { x: x, y: y };
      refreshNear();
      syncPanels();
      draw();
    });
  });
  ['hyRx', 'hyRy'].forEach(function (id) { $(id).addEventListener('input', draw); });

  $('hyCopy').addEventListener('click', function () {
    if (!pinned) return;
    var text = pinned.x + ' ' + pinned.y;
    // HTTP uzerinden (localhost disinda) pano API'si yoktur
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () { notify('success', 'Kopyalandı: ' + text); });
    else window.prompt('Koordinat', text);
  });

  function syncKind() {
    var k = kind(), npc = k === 'npc';
    $('hyFileHint').textContent = KIND_HINT[k];
    $('hyMobQLabel').textContent = k === 'group' || k === 'groupset' ? 'Grup numarası, grup adı veya canavar adı' : 'Ad veya vnum';
    $('hyDirBox').classList.toggle('d-none', !npc);
    $('hySpawnBox').classList.toggle('d-none', npc);
    // Gizli alanlar form dogrulamasina girmesin
    $('hySpawnBox').querySelectorAll('input,select').forEach(function (field) { field.disabled = npc; });
  }

  root.querySelectorAll('input[name="hyKind"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      syncKind();
      $('hyMobQ').value = '';
      setChosen(null);
      draw();
      search();
    });
  });
  root.querySelectorAll('input[name="hyDir"]').forEach(function (radio) {
    radio.addEventListener('change', function () { syncSave(); draw(); });
  });
  $('hyMobQ').addEventListener('focus', function () { if (!chosen || this.value) search(); });
  $('hyMobQ').addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(search, 250);
  });
  $('hyMobQ').addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); search(); } });

  if (window.ResizeObserver) new ResizeObserver(resize).observe(stage);
  window.addEventListener('resize', resize);

  // ================================================================ v2 araclar
  // Duzenle/tasi, alan secimi, toplu dagitim, haritalar arasi kopyalama, geri al,
  // yogunluk isi haritasi, ust uste kayit uyarisi, yurunebilirlik denetimi, sabit konum.
  var editing = null, areaSel = null, selecting = false, preview = null, heat = null;
  var ACTION_NAMES = { add: 'Eklendi', delete: 'Silindi', update: 'Düzenlendi', bulk: 'Toplu dağıtım', copy: 'Kopyalandı' };

  function resetExtras() {
    editing = null; areaSel = null; selecting = false; preview = null; heat = null;
    $('hyAreaBtn').classList.remove('active');
    $('hyEditCard').classList.add('d-none');
    syncTools();
  }

  function pointOk(x, y) {
    return current && x >= 1 && y >= 1 && x < current.width && y < current.height;
  }

  // ---------------------------------------------------------------- yogunluk isi haritasi

  function buildHeat() {
    heat = null;
    if (!data || !current || !current.width) return;
    var cell = 32, gw = Math.ceil(current.width / cell), gh = Math.ceil(current.height / cell);
    var grid = new Float32Array(gw * gh), max = 0, total = 0;
    ['regen', 'stone', 'boss'].forEach(function (k) {
      if (!layerOn(k)) return;
      data.files[k].entries.forEach(function (e) {
        if (e.type.charAt(0) === 'e' || !e.count) return;
        var x0 = Math.max(0, Math.floor((e.x - e.rx) / cell)), x1 = Math.min(gw - 1, Math.floor((e.x + e.rx) / cell));
        var y0 = Math.max(0, Math.floor((e.y - e.ry) / cell)), y1 = Math.min(gh - 1, Math.floor((e.y + e.ry) / cell));
        var w = e.count / ((x1 - x0 + 1) * (y1 - y0 + 1));
        total += e.count;
        for (var y = y0; y <= y1; y++) for (var x = x0; x <= x1; x++) grid[y * gw + x] += w;
      });
    });
    for (var i = 0; i < grid.length; i++) if (grid[i] > max) max = grid[i];
    var c = document.createElement('canvas');
    c.width = gw; c.height = gh;
    var img = c.getContext('2d').createImageData(gw, gh);
    for (var j = 0; j < grid.length; j++) {
      if (!grid[j]) continue;
      var t = Math.sqrt(grid[j] / max);
      img.data[j * 4] = Math.round(255 * Math.min(1, t * 2));
      img.data[j * 4 + 1] = Math.round(255 * Math.max(0, 1 - Math.abs(t - 0.55) * 2.2));
      img.data[j * 4 + 2] = Math.round(255 * Math.max(0, 1 - t * 2));
      img.data[j * 4 + 3] = Math.round(80 + 150 * t);
    }
    c.getContext('2d').putImageData(img, 0, 0);
    heat = { canvas: c, cell: cell, max: max, total: total };
    $('hyHeatInfo').textContent = total ? 'Toplam ' + total + ' slot • en yoğun ' + cell + '×' + cell + ' alanda ' + Math.round(max) + ' slot' : 'Slot yok';
  }

  function drawHeat() {
    if (!heat || !$('hyHeat').checked) return;
    ctx.save();
    ctx.imageSmoothingEnabled = true;
    ctx.globalAlpha = 0.7;
    ctx.drawImage(heat.canvas, view.x, view.y, heat.canvas.width * heat.cell * view.scale, heat.canvas.height * heat.cell * view.scale);
    ctx.restore();
  }

  // ---------------------------------------------------------------- ust uste kayit uyarisi

  function renderDuplicates() {
    var list = (data && data.duplicates) || [];
    var box = $('hyDup');
    box.textContent = '';
    box.classList.toggle('d-none', !list.length);
    if (!list.length) return;
    box.appendChild(el('strong', '', 'Üst üste ' + list.length + (list.length >= 200 ? '+' : '') + ' kayıt çifti var'));
    box.appendChild(el('span', 'hy-muted', ' — aynı yaratık 1 birimden yakın ya da iki boss aynı noktada. Oyunda aynı yerde yığılırlar.'));
    var ul = el('ul', 'hy-dup-list');
    list.slice(0, 8).forEach(function (d) {
      var li = el('li');
      var b = el('button', 'btn btn-link btn-sm p-0', d.a.name + ' (' + d.a.file + ') ↔ ' + d.b.name + ' (' + d.b.file + ') • ' + d.distance + ' birim • X ' + d.a.x + ', Y ' + d.a.y);
      b.type = 'button';
      b.addEventListener('click', function () {
        var p = toScreen(d.a.x, d.a.y);
        if (view.scale < 4) zoomAt(4 / view.scale, p.x, p.y);
        var q = toScreen(d.a.x, d.a.y);
        view.x += stage.clientWidth / 2 - q.x; view.y += stage.clientHeight / 2 - q.y;
        setPinned({ x: d.a.x, y: d.a.y }, hitTest(stage.clientWidth / 2, stage.clientHeight / 2));
      });
      li.appendChild(b);
      ul.appendChild(li);
    });
    if (list.length > 8) ul.appendChild(el('li', 'hy-muted', '+' + (list.length - 8) + ' çift daha'));
    box.appendChild(ul);
  }

  // ---------------------------------------------------------------- ek cizimler

  function drawOverlays() {
    if (!data) return;
    var i;
    (data.duplicates || []).forEach(function (d) {
      [d.a, d.b].forEach(function (s) {
        if (!layerOn(s.file)) return;
        var p = toScreen(s.x, s.y);
        ctx.beginPath(); ctx.arc(p.x, p.y, 11, 0, Math.PI * 2);
        ctx.lineWidth = 2; ctx.strokeStyle = '#fb923c'; ctx.setLineDash([4, 3]); ctx.stroke(); ctx.setLineDash([]);
      });
    });
    if (areaSel) {
      var a = toScreen(areaSel.x1, areaSel.y1), b = toScreen(areaSel.x2, areaSel.y2);
      ctx.fillStyle = 'rgba(250,204,21,.14)'; ctx.strokeStyle = '#facc15'; ctx.lineWidth = 2;
      ctx.setLineDash([6, 4]);
      ctx.fillRect(a.x, a.y, b.x - a.x, b.y - a.y); ctx.strokeRect(a.x, a.y, b.x - a.x, b.y - a.y);
      ctx.setLineDash([]);
    }
    if (preview && preview.points) {
      for (i = 0; i < preview.points.length; i++) {
        var p = toScreen(preview.points[i].x, preview.points[i].y);
        ctx.beginPath(); ctx.arc(p.x, p.y, 5, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(34,211,238,.85)'; ctx.fill(); ctx.lineWidth = 1.5; ctx.strokeStyle = '#000'; ctx.stroke();
      }
    }
    if (editing) {
      var ex = Number($('hyEdX').value), ey = Number($('hyEdY').value);
      var q = toScreen(editing.hit.entry.x, editing.hit.entry.y);
      ctx.beginPath(); ctx.arc(q.x, q.y, 11, 0, Math.PI * 2); ctx.lineWidth = 3; ctx.strokeStyle = '#fff'; ctx.stroke();
      if (!isNaN(ex) && !isNaN(ey)) {
        var n = toScreen(ex, ey);
        if (!$('hyEdFixed').checked && editing.hit.file !== 'npc') {
          area(ex, ey, Number($('hyEdRx').value) || 0, Number($('hyEdRy').value) || 0, '#a3e635', 'rgba(163,230,53,.16)');
        }
        ctx.beginPath(); ctx.moveTo(q.x, q.y); ctx.lineTo(n.x, n.y); ctx.setLineDash([5, 4]); ctx.lineWidth = 1.5; ctx.strokeStyle = '#a3e635'; ctx.stroke(); ctx.setLineDash([]);
        ctx.beginPath(); ctx.arc(n.x, n.y, 7, 0, Math.PI * 2); ctx.fillStyle = '#a3e635'; ctx.fill(); ctx.lineWidth = 2; ctx.strokeStyle = '#000'; ctx.stroke();
      }
    }
  }

  // ---------------------------------------------------------------- yurunebilirlik

  /** Nokta yurunemezse onerilen noktayi / vazgecmeyi sorar. null = vazgec. */
  function walkGuard(pt) {
    return post('walk', { map: current.name, 'x[]': pt.x, 'y[]': pt.y, snap: '1' }).then(function (res) {
      var r = res.ok && res.results && res.results[0];
      if (!r || r.walkable === true || r.walkable === null) return pt;  // denetim yapilamadiysa engelleme
      var msg = r.inside === false ? 'Bu nokta haritanın oyuna açık alanı dışında.' : 'Bu nokta oyunda yürünemeyen bir yere (engel, bina, dağ) denk geliyor.';
      var snap = r.snapped && pointOk(r.snapped.x, r.snapped.y) ? r.snapped : null;
      if (!window.Swal) return window.confirm(msg + ' Yine de kaydedilsin mi?') ? pt : null;
      return window.Swal.fire({
        title: 'Nokta yürünemez görünüyor', icon: 'warning', showCancelButton: true, showDenyButton: !!snap,
        text: msg + (snap ? ' En yakın yürünebilir nokta: X ' + snap.x + ', Y ' + snap.y + '.' : ''),
        confirmButtonText: snap ? 'Önerilen noktayı kullan' : 'Yine de kaydet', denyButtonText: 'Yine de kaydet', cancelButtonText: 'Vazgeç'
      }).then(function (r2) {
        if (r2.isConfirmed) return snap || pt;
        if (r2.isDenied) return pt;
        return null;
      });
    });
  }

  var submitChecked = false;
  $('hyForm').addEventListener('submit', function (event) {
    if (submitChecked) { submitChecked = false; return; }
    event.preventDefault();
    event.stopImmediatePropagation();
    if (busy || !data || !validPoint() || !chosen) return;
    busy = true; syncSave();
    walkGuard(pinned).then(function (pt) {
      busy = false;
      if (!pt) { syncSave(); return; }
      if (pt.x !== pinned.x || pt.y !== pinned.y) { pinned = { x: pt.x, y: pt.y }; refreshNear(); syncPanels(); draw(); }
      submitChecked = true;
      $('hyForm').requestSubmit();
    });
  }, true);

  // ---------------------------------------------------------------- sabit konum (gezmesin)

  var savedRadius = null;
  $('hyFixed').addEventListener('change', function () {
    var on = this.checked;
    if (on) { savedRadius = [$('hyRx').value, $('hyRy').value]; $('hyRx').value = 0; $('hyRy').value = 0; }
    else if (savedRadius) { $('hyRx').value = savedRadius[0]; $('hyRy').value = savedRadius[1]; }
    $('hyRx').disabled = $('hyRy').disabled = on;
    draw();
  });

  // ---------------------------------------------------------------- duzenle / tasi

  function openEdit(hit) {
    if (!data) return;
    var e = hit.entry, npc = hit.file === 'npc';
    editing = { hit: hit, file: hit.file, rev: data.files[hit.file].rev, time: e.seconds };
    $('hyEditCard').classList.remove('d-none');
    $('hyEditName').textContent = e.name + ' — ' + hit.file + '.txt satır ' + e.line;
    $('hyEdX').value = e.x; $('hyEdY').value = e.y;
    $('hyEdRx').value = e.rx; $('hyEdRy').value = e.ry; $('hyEdCount').value = e.count;
    var s = e.seconds || 0, minutes = s > 0 && s % 60 === 0;
    $('hyEdTime').value = minutes ? s / 60 : s; $('hyEdUnit').value = minutes ? 'm' : 's';
    editing.timeInit = $('hyEdTime').value + $('hyEdUnit').value;
    $('hyEdFixed').checked = !!e.fixed;
    $('hyEdDir').value = npc ? (e.dir || 1) : 1;
    $('hyEdDirMob').value = e.dir || 0;
    $('hyEdMob').classList.toggle('d-none', npc);
    $('hyEdDirBox').classList.toggle('d-none', !npc);
    $('hyEdMob').querySelectorAll('input,select').forEach(function (f) { f.disabled = npc; });
    syncEditFixed();
    draw();
    $('hyEditCard').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  function closeEdit() { editing = null; $('hyEditCard').classList.add('d-none'); draw(); }

  function syncEditFixed() {
    var on = $('hyEdFixed').checked;
    if (on) { $('hyEdRx').value = 0; $('hyEdRy').value = 0; }
    $('hyEdRx').disabled = $('hyEdRy').disabled = on || (editing && editing.file === 'npc');
  }

  $('hyEdFixed').addEventListener('change', function () {
    if (!this.checked && !Number($('hyEdRx').value) && !Number($('hyEdRy').value)) { $('hyEdRx').value = 5; $('hyEdRy').value = 5; }
    syncEditFixed(); draw();
  });
  ['hyEdX', 'hyEdY', 'hyEdRx', 'hyEdRy'].forEach(function (id) { $(id).addEventListener('input', draw); });
  $('hyEdPin').addEventListener('click', function () {
    if (!pinned) { notify('warning', 'Önce haritaya tıklayarak yeni konumu seçin.'); return; }
    $('hyEdX').value = pinned.x; $('hyEdY').value = pinned.y; draw();
  });
  $('hyEdCancel').addEventListener('click', closeEdit);

  $('hyEdSave').addEventListener('click', function () {
    if (!editing || busy || !data) return;
    var hit = editing.hit, e = hit.entry, name = current.name, npc = hit.file === 'npc';
    var x = parseInt($('hyEdX').value, 10), y = parseInt($('hyEdY').value, 10);
    if (isNaN(x) || isNaN(y) || !pointOk(x, y)) { notify('error', 'Koordinat harita sınırının içinde olmalı.'); return; }
    var moved = x !== e.x || y !== e.y;
    busy = true;
    (moved ? walkGuard({ x: x, y: y }) : Promise.resolve({ x: x, y: y })).then(function (pt) {
      if (!pt) { busy = false; return; }
      var fields = { map: name, file: hit.file, rev: editing.rev, no: e.no, raw: e.raw, x: pt.x, y: pt.y };
      if (npc) {
        fields.dir = $('hyEdDir').value;
      } else {
        fields.fixed = $('hyEdFixed').checked ? '1' : '0';
        fields.rx = $('hyEdRx').value; fields.ry = $('hyEdRy').value; fields.count = $('hyEdCount').value;
        if ($('hyEdTime').value + $('hyEdUnit').value !== editing.timeInit) {
          fields.time_value = $('hyEdTime').value; fields.time_unit = $('hyEdUnit').value;
        }
        fields.dir = $('hyEdDirMob').value;
      }
      return post('update', fields).then(function (res) {
        busy = false;
        report(res, (moved ? 'Taşındı: ' : 'Güncellendi: ') + e.name);
        if (res.ok) { markPending(); closeEdit(); }
        openMap(name, true).then(function () { if (!res.ok) showError(failureText(res)); });
      });
    });
  });

  // ---------------------------------------------------------------- alan secimi

  function syncTools() {
    var has = !!areaSel;
    $('hyAreaInfo').textContent = has
      ? 'Alan: X ' + areaSel.x1 + '–' + areaSel.x2 + ', Y ' + areaSel.y1 + '–' + areaSel.y2 + ' (' + (areaSel.x2 - areaSel.x1) + '×' + (areaSel.y2 - areaSel.y1) + ')'
      : 'Alan seçilmedi. “Alan seç” düğmesine basıp harita üzerinde sürükleyin.';
    $('hyAreaClear').disabled = !has;
    $('hyBulkApply').disabled = busy || !preview || !!preview.stale;
    $('hyCopyApply').disabled = busy || !data;
  }

  $('hyAreaBtn').addEventListener('click', function () {
    selecting = !selecting;
    this.classList.toggle('active', selecting);
    canvas.style.cursor = selecting ? 'cell' : '';
  });
  $('hyAreaClear').addEventListener('click', function () { areaSel = null; preview = null; syncTools(); draw(); });

  function areaFromDrag(a, b) {
    var p1 = toMap(a.x, a.y), p2 = toMap(b.x, b.y);
    var cx = function (v) { return Math.max(1, Math.min(current.width - 1, Math.round(v))); };
    var cy = function (v) { return Math.max(1, Math.min(current.height - 1, Math.round(v))); };
    return { x1: Math.min(cx(p1.x), cx(p2.x)), x2: Math.max(cx(p1.x), cx(p2.x)), y1: Math.min(cy(p1.y), cy(p2.y)), y2: Math.max(cy(p1.y), cy(p2.y)) };
  }

  // ---------------------------------------------------------------- toplu dagitim

  function bulkFields(dry) {
    var f = {
      map: current.name, kind: kind(), vnum: chosen.vnum, n: $('hyBulkN').value, gap: $('hyBulkGap').value,
      x1: areaSel.x1, y1: areaSel.y1, x2: areaSel.x2, y2: areaSel.y2,
      count: $('hyCount').value, rx: $('hyRx').value, ry: $('hyRy').value, fixed: $('hyFixed').checked ? '1' : '0',
      time_value: $('hyTime').value, time_unit: $('hyUnit').value, only_walkable: $('hyBulkWalk').checked ? '1' : '0',
      dry: dry ? '1' : '0'
    };
    if (preview && !dry) f.seed = preview.seed;
    return f;
  }

  function bulkReady() {
    if (!data || !current) return 'Önce bir harita seçin.';
    if (kind() === 'npc') return 'NPC için toplu dağıtım yapılamaz.';
    if (!areaSel) return 'Önce “Alan seç” ile bir bölge işaretleyin.';
    if (!chosen) return 'Yukarıdaki “Yeni kayıt ekle” bölümünden yaratığı seçin (tür, süre, adet, yarıçap oradan alınır).';
    return '';
  }

  $('hyBulkPreview').addEventListener('click', function () {
    var problem = bulkReady();
    if (problem) { notify('warning', problem); return; }
    busy = true; syncTools();
    post('bulk', bulkFields(true)).then(function (res) {
      busy = false;
      if (!res.ok) { preview = null; notify('error', res.error); syncTools(); draw(); return; }
      preview = { points: res.points, seed: res.seed, stale: false };
      $('hyBulkInfo').textContent = res.placed + ' / ' + res.requested + ' nokta yerleşti' +
        (res.rejected.engel ? ' • ' + res.rejected.engel + ' engelli nokta elendi' : '') +
        (res.rejected.aralik ? ' • ' + res.rejected.aralik + ' aralık kuralı' : '') + '. Cyan noktalar önizlemedir.';
      syncTools(); draw();
    });
  });

  $('hyBulkApply').addEventListener('click', function () {
    var problem = bulkReady();
    if (problem || !preview || preview.stale || busy) { if (problem) notify('warning', problem); return; }
    var name = current.name;
    confirmBox('Toplu dağıtım uygulansın mı?', chosen.name + ' için ' + preview.points.length + ' kayıt eklenecek. Dosyanın yedeği alınır; “Son Değişikliği Geri Al” ile döndürebilirsiniz.', 'Uygula')
      .then(function (yes) {
        if (!yes) return;
        busy = true; syncTools();
        post('bulk', bulkFields(false)).then(function (res) {
          busy = false;
          report(res, res.placed + ' kayıt eklendi (' + res.file + '.txt)');
          if (res.ok) { markPending(); preview = null; $('hyBulkInfo').textContent = ''; }
          openMap(name, true).then(function () { if (!res.ok) showError(failureText(res)); });
        });
      });
  });

  // ---------------------------------------------------------------- haritalar arasi kopyalama

  function fillCopyTargets() {
    var sel = $('hyCopyDst'), old = sel.value;
    sel.textContent = '';
    maps.forEach(function (m) {
      var o = el('option', '', label(m) + (m.index === null ? '' : ' #' + m.index));
      o.value = m.name;
      sel.appendChild(o);
    });
    if (old) sel.value = old;
  }

  function copyFields(dry) {
    var f = { src: current.name, dst: $('hyCopyDst').value, dx: $('hyCopyDx').value || '0', dy: $('hyCopyDy').value || '0',
      only_walkable: $('hyCopyWalk').checked ? '1' : '0', dry: dry ? '1' : '0' };
    if ($('hyCopyArea').checked && areaSel) { f.x1 = areaSel.x1; f.y1 = areaSel.y1; f.x2 = areaSel.x2; f.y2 = areaSel.y2; }
    return f;
  }

  function copyPost(dry) {
    var form = new FormData();
    var fields = copyFields(dry);
    form.set(root.getAttribute('data-csrf-name'), root.getAttribute('data-csrf-hash'));
    Object.keys(fields).forEach(function (k) { form.set(k, fields[k]); });
    root.querySelectorAll('input[name="hyCopyFile"]:checked').forEach(function (b) { form.append('files[]', b.value); });
    return request(root.getAttribute('data-copy'), { method: 'POST', body: form });
  }

  function copyReady() {
    if (!data || !current) return 'Önce bir harita seçin.';
    if (!$('hyCopyDst').value) return 'Hedef harita seçin.';
    if (!root.querySelector('input[name="hyCopyFile"]:checked')) return 'En az bir dosya türü seçin.';
    if ($('hyCopyArea').checked && !areaSel) return '“Yalnızca seçili alan” açık ama alan seçilmedi.';
    return '';
  }

  function copyReportText(res) {
    var names = { regen: 'Mob', stone: 'Metin', boss: 'Boss', npc: 'NPC' };
    return Object.keys(res.report).map(function (k) {
      var s = res.report[k], bits = [s.kopyalanan + ' kopyalanır'];
      if (s.alan_disi) bits.push(s.alan_disi + ' alan dışı');
      if (s.harita_disi) bits.push(s.harita_disi + ' hedef harita dışı');
      if (s.engel) bits.push(s.engel + ' engelli');
      if (s.zaten_var) bits.push(s.zaten_var + ' zaten var');
      return names[k] + ': ' + bits.join(', ');
    }).join(' | ');
  }

  $('hyCopyPreview').addEventListener('click', function () {
    var problem = copyReady();
    if (problem) { notify('warning', problem); return; }
    busy = true; syncTools();
    copyPost(true).then(function (res) {
      busy = false; syncTools();
      $('hyCopyInfo').textContent = res.ok ? copyReportText(res) + ' — toplam ' + res.total : res.error;
      if (!res.ok) notify('error', res.error);
    });
  });

  $('hyCopyApply').addEventListener('click', function () {
    var problem = copyReady();
    if (problem) { notify('warning', problem); return; }
    if (busy) return;
    var dst = $('hyCopyDst').value;
    confirmBox('Kayıtlar kopyalansın mı?', current.name + ' → ' + dst + '. Hedef dosyaların yedeği alınır; geri alınabilir. Aynı kayıt hedefte varsa atlanır.', 'Kopyala')
      .then(function (yes) {
        if (!yes) return;
        busy = true; syncTools();
        copyPost(false).then(function (res) {
          busy = false;
          report(res, res.total + ' kayıt kopyalandı');
          if (res.ok) { markPending(); $('hyCopyInfo').textContent = copyReportText(res); }
          else $('hyCopyInfo').textContent = res.error;
          syncTools();
          loadList().then(function () { fillCopyTargets(); });
          if (res.ok && dst === current.name) openMap(current.name, true);
        });
      });
  });

  // ---------------------------------------------------------------- geri al + gecmis

  function renderHistory() {
    var h = data && data.history;
    var box = $('hyHistory');
    box.textContent = '';
    var last = h && h.last;
    $('hyUndo').disabled = busy || !(h && h.can_undo);
    $('hyUndo2').disabled = $('hyUndo').disabled;
    $('hyUndo').title = last ? (h.can_undo ? 'Geri al: ' + last.desc : h.reason) : 'Geri alınacak değişiklik yok';
    $('hyUndoHint').textContent = !last ? 'Bu haritada geri alınacak değişiklik yok.' : (h.can_undo ? 'Son: ' + last.desc : h.reason);
    if (!h || !h.recent.length) { box.appendChild(el('div', 'hy-muted p-2', 'Henüz değişiklik yok.')); return; }
    h.recent.forEach(function (r) {
      var row = el('div', 'hy-hist' + (r.undone ? ' undone' : ''));
      row.appendChild(el('strong', '', (ACTION_NAMES[r.action] || r.action) + (r.undone ? ' (geri alındı)' : '')));
      row.appendChild(el('small', '', new Date(r.ts * 1000).toLocaleString('tr-TR') + ' — ' + r.desc));
      box.appendChild(row);
    });
  }

  function undo() {
    var h = data && data.history;
    if (!h || !h.can_undo || busy) return;
    var name = current.name;
    confirmBox('Son değişiklik geri alınsın mı?', h.last.desc, 'Geri Al').then(function (yes) {
      if (!yes) return;
      busy = true; renderHistory();
      post('undo', { map: name, group: h.last.group }).then(function (res) {
        busy = false;
        report(res, 'Geri alındı: ' + (res.desc || ''));
        if (res.ok) markPending();
        openMap(name, true).then(function () { if (!res.ok) showError(failureText(res)); });
      });
    });
  }
  $('hyUndo').addEventListener('click', undo);
  $('hyUndo2').addEventListener('click', undo);

  // ---------------------------------------------------------------- yukleme sonrasi

  function afterLoad() {
    buildHeat();
    renderDuplicates();
    renderHistory();
    fillCopyTargets();
    if (editing) {
      // dosya yeniden okundu: duzenlenen kayit artik ayni olmayabilir
      var still = data.files[editing.file].entries.filter(function (e) { return e.raw === editing.hit.entry.raw; })[0];
      if (!still) closeEdit();
    }
    syncTools();
  }

  $('hyHeat').addEventListener('change', draw);
  root.querySelectorAll('[data-layer]').forEach(function (box) {
    box.addEventListener('change', function () { buildHeat(); draw(); });
  });
  // onizleme eskidi: form degisince yeniden onizleme gerekir
  ['hyForm', 'hyTools'].forEach(function (id) {
    $(id).addEventListener('input', function () { if (preview) { preview.stale = true; syncTools(); } });
    $(id).addEventListener('change', function () { if (preview) { preview.stale = true; syncTools(); } });
  });
  syncTools();


  syncKind();
  resize();
  renderPending();
  loadList().then(function (ok) {
    if (!ok) return;
    var wanted = decodeURIComponent(location.hash.slice(1));
    if (wanted) openMap(wanted);
    loadStatus();
  });
})();
