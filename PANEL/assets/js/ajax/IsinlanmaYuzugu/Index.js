/* Işınlanma Yüzüğü yönetimi — kartlar, filtre, sürükle-bırak, harita üzerinden koordinat seçimi */
(function () {
  'use strict';
  var C = window.IY; if (!C) return;
  var $ = window.jQuery;
  var S = C.state;
  var F = { q: '', status: 'all', cat: 0 };
  var DND = null;          // {kind:'pt'|'cat', id}
  var server = null;

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function fold(s) { return String(s || '').toLocaleLowerCase('tr').replace(/ı/g, 'i').normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function fmt(n) { return Number(n).toLocaleString('tr-TR'); }
  function $id(i) { return document.getElementById(i); }
  function showModal(sel) { var el = $(sel)[0]; if (window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(el).show(); else $(el).modal('show'); }
  function hideModal(sel) { var el = $(sel)[0]; if (window.bootstrap && bootstrap.Modal) { var m = bootstrap.Modal.getInstance(el); if (m) m.hide(); } else $(el).modal('hide'); }
  function toast(ok, msg) {
    if (window.toastr) { window.toastr[ok ? 'success' : 'error'](esc(msg)); return; }
    if (!ok) alert(msg);
  }
  function mapByName(n) { for (var i = 0; i < S.maps.length; i++) if (S.maps[i].name === n) return S.maps[i]; return null; }
  function catById(id) { for (var i = 0; i < S.cats.length; i++) if (S.cats[i].id === id) return S.cats[i]; return null; }

  var ICO = {
    pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    edit: '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
    copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
    del: '<path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
    up: '<path d="M6 15l6-6 6 6"/>', down: '<path d="M6 9l6 6 6-6"/>',
    plus: '<path d="M12 5v14M5 12h14"/>', ren: '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4z"/>'
  };
  function ib(cls, act, id, icon, title, dis) {
    return '<button type="button" class="iy-ib ' + cls + '" data-act="' + act + '" data-id="' + id + '" title="' + esc(title) + '" aria-label="' + esc(title) + '"' + (dis ? ' disabled' : '') + '><svg viewBox="0 0 24 24">' + icon + '</svg></button>';
  }

  // ------------------------------------------------------------------ istek
  function post(url, data, opt) {
    opt = opt || {};
    var fd = new FormData();
    for (var k in (data || {})) if (data.hasOwnProperty(k) && data[k] != null) fd.append(k, data[k]);
    fd.append(C.csrf.name, C.csrf.hash);
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, msg: r.status === 403 ? 'Oturum/CSRF süresi doldu — sayfayı yenileyin' : 'Sunucu yanıtı okunamadı (HTTP ' + r.status + ') — sunucu günlüğüne bakın' }; }); })
      .then(function (res) {
        if (res.state) { S = res.state; render(); }
        if (!opt.silent) {
          if (res.ok) toast(true, res.msg || 'Tamam'); else toast(false, res.msg || 'Hata');
          if (res.warning) toast(false, res.warning);
        }
        return res;
      })
      .catch(function (e) { var m = 'İstek başarısız: ' + (e && e.message ? e.message : e); if (window.console) console.error('IY post', url, e); toast(false, m); return { ok: false, msg: m }; });
  }

  // ------------------------------------------------------------------ çizim
  function pointMatches(p) {
    if (F.status === 'on' && !p.aktif) return false;
    if (F.status === 'off' && p.aktif) return false;
    if (F.q) {
      var hay = fold(p.title + ' ' + p.map_title + ' ' + (p.item ? p.item.ad + ' ' + p.item.vnum : ''));
      if (hay.indexOf(fold(F.q)) < 0) return false;
    }
    return true;
  }

  function thumb(p) {
    var m = mapByName(p.map_name);
    var st = p.map_image ? ' style="background-image:url(\'' + esc(p.map_image) + '\');background-size:100% 100%"' : '';
    var pin = '';
    if (p.map_image && m && m.w && m.h) {
      pin = '<i class="iy-pin" style="left:' + Math.min(100, Math.max(0, p.x / m.w * 100)).toFixed(2) + '%;top:' + Math.min(100, Math.max(0, p.y / m.h * 100)).toFixed(2) + '%"></i>';
    }
    return '<div class="iy-thumb"' + st + '>' + (p.map_image ? '' : 'görsel yok') + pin + '<span class="iy-xy">' + p.x + ' , ' + p.y + '</span></div>';
  }

  function pointCard(p, dnd) {
    var lv = '<span class="iy-b lv" title="Seviye sınırı">Lv ' + p.min + (p.max < 250 ? '–' + p.max : '+') + '</span>';
    var yang = p.yang > 0 ? '<span class="iy-b yang" title="Geçiş ücreti">' + fmt(p.yang) + ' Yang</span>' : '<span class="iy-b free">Ücretsiz</span>';
    var warn = p.safe === false ? '<span class="iy-b bad" title="Bu koordinat oyunda yürünemeyen bir yere denk geliyor. Düzenleyip başka bir nokta seçin.">⚠ Yürünemez nokta</span>' : '';
    var item = '';
    if (p.item) {
      item = '<span class="iy-b" title="' + esc(p.item.ad || ('#' + p.item.vnum)) + '">' + (p.item.ikon ? '<img src="' + esc(p.item.ikon) + '" alt="">' : '') + esc(p.item.ad || ('#' + p.item.vnum)) + ' ×' + p.item.adet + '</span>';
    }
    var tools = C.canEdit
      ? '<button type="button" class="iy-sw ' + (p.aktif ? 'on' : '') + '" data-act="ptToggle" data-id="' + p.link_id + '" title="' + (p.aktif ? 'Aktif — bakıma al' : 'Bakımda — aktif et') + '" aria-label="Aktif/Pasif"></button>'
        + '<span style="font-size:.74rem;color:var(--ep-mute)">' + (p.aktif ? 'Aktif' : 'Bakımda') + '</span><span class="sp"></span>'
        + ib('', 'ptEdit', p.link_id, ICO.edit, 'Düzenle') + ib('', 'ptCopy', p.link_id, ICO.copy, 'Kopyala') + ib('del', 'ptDel', p.link_id, ICO.del, 'Sil')
      : '';
    return '<div class="iy-pt ' + (p.aktif ? '' : 'pasif') + '" data-pt="' + p.link_id + '"' + (dnd ? ' draggable="true"' : '') + '>'
      + thumb(p)
      + '<div class="iy-pbody"><div class="iy-pname">' + esc(p.title) + '</div>'
      + '<div class="iy-pmap">' + (p.map_title ? esc(p.map_title) : '<i>harita eşleşmedi</i>') + ' · X ' + p.x + ' Y ' + p.y + '</div>'
      + '<div class="iy-badges">' + warn + lv + yang + item + '</div>'
      + '<div class="iy-pfoot">' + tools + '</div></div></div>';
  }

  function render() {
    var filtering = !!F.q || F.status !== 'all';
    var dnd = C.canEdit && !filtering;
    var onCnt = 0, offCnt = 0, catOff = 0;
    S.points.forEach(function (p) { if (p.aktif) onCnt++; else offCnt++; });
    S.cats.forEach(function (c) { if (!c.aktif) catOff++; });
    $id('stCat').textContent = S.cats.length;
    $id('stCatOff').textContent = catOff ? catOff + ' pasif' : '';
    $id('stOn').textContent = onCnt;
    $id('stAll').textContent = '/ ' + S.points.length;
    $id('stOff').textContent = offCnt;
    $id('iyVnumTxt').textContent = S.item_vnum;
    var ri = $id('iyRingIcon'); if (ri) ri.innerHTML = S.ring && S.ring.ikon ? '<img src="' + esc(S.ring.ikon) + '" alt="" title="' + esc(S.ring.ad) + '">' : '<span style="font-size:.7rem;color:var(--ep-mute)">?</span>';
    if ($id('iyVnum') && document.activeElement !== $id('iyVnum')) $id('iyVnum').value = S.item_vnum;
    $id('iyDirtyBar').classList.toggle('d-none', !S.dirty);
    var dc = $id('iySend'); if (dc) { dc.classList.toggle('pulse', !!S.dirty); var db = $id('iyDirty'); if (db) db.style.display = S.dirty ? 'inline-block' : 'none'; }
    var me = $id('iyMapsErr'); me.classList.toggle('d-none', !S.maps_error); me.textContent = S.maps_error || '';

    // sunucu durumu kutusu
    var sv = $id('stSrv'), sub = $id('stSrvSub'), box = $id('stSrvBox');
    box.className = 'iy-stat' + (S.dirty ? ' warn' : ' ok');
    sv.textContent = S.dirty ? 'Gönderilmedi' : 'Güncel';
    sub.textContent = S.pushed_at ? 'son gönderim ' + S.pushed_at.substr(0, 16) : 'hiç gönderilmedi';

    // chip'ler
    var counts = {};
    S.points.forEach(function (p) { counts[p.cat_id] = (counts[p.cat_id] || 0) + 1; });
    var chips = '<button type="button" class="iy-chip ' + (F.cat ? '' : 'on') + '" data-cat="0">Tümü<small>' + S.points.length + '</small></button>';
    S.cats.forEach(function (c) { chips += '<button type="button" class="iy-chip ' + (F.cat === c.id ? 'on' : '') + '" data-cat="' + c.id + '">' + esc(c.title) + '<small>' + (counts[c.id] || 0) + '</small></button>'; });
    $id('iyChips').innerHTML = chips;

    // kategoriler
    var html = '', shown = 0;
    S.cats.forEach(function (c, ci) {
      if (F.cat && F.cat !== c.id) return;
      var pts = S.points.filter(function (p) { return p.cat_id === c.id; });
      var vis = pts.filter(pointMatches);
      if (filtering && !vis.length) return;
      shown++;
      var on = pts.filter(function (p) { return p.aktif; }).length;
      var head = '<div class="iy-cat-head">'
        + (dnd ? '<span class="iy-handle" data-handle="cat" title="Sürükleyerek sırala">⋮⋮</span>' : '')
        + '<div class="iy-cat-title"><span class="iy-cat-ic"><svg viewBox="0 0 24 24">' + ICO.pin + '</svg></span><span>' + esc(c.title) + '</span></div>'
        + '<span class="iy-cat-meta">' + on + '/' + pts.length + ' aktif' + (c.aktif ? '' : ' · <b style="color:var(--ep-warn)">kategori bakımda</b>') + '</span>'
        + (C.canEdit ? '<div class="iy-cat-tools">'
          + '<button type="button" class="iy-sw ' + (c.aktif ? 'on' : '') + '" data-act="catToggle" data-id="' + c.id + '" title="Kategoriyi aktif/pasif yap" aria-label="Kategori aktif/pasif"></button>'
          + ib('', 'ptNew', c.id, ICO.plus, 'Bu kategoriye nokta ekle')
          + ib('', 'catRen', c.id, ICO.ren, 'Yeniden adlandır')
          + ib('', 'catUp', c.id, ICO.up, 'Yukarı taşı', ci === 0 || filtering)
          + ib('', 'catDown', c.id, ICO.down, 'Aşağı taşı', ci === S.cats.length - 1 || filtering)
          + ib('del', 'catDel', c.id, ICO.del, 'Kategoriyi sil') + '</div>' : '')
        + '</div>';
      var body = vis.map(function (p) { return pointCard(p, dnd); }).join('');
      if (C.canEdit && !filtering) body += '<button type="button" class="iy-addcard" data-act="ptNew" data-id="' + c.id + '"><svg class="ep-ic" viewBox="0 0 24 24">' + ICO.plus + '</svg>Nokta ekle</button>';
      if (!vis.length && !C.canEdit) body = '<div class="iy-empty">Bu kategoride nokta yok.</div>';
      html += '<section class="iy-cat ' + (c.aktif ? '' : 'pasif') + '" data-cat="' + c.id + '"' + '>' + head + '<div class="iy-list" data-list="' + c.id + '">' + body + '</div></section>';
    });
    if (!shown) html = '<div class="ep-card"><div class="iy-empty" style="padding:30px">' + (S.cats.length ? 'Filtreye uyan nokta yok.' : 'Henüz kategori yok. “Yeni Kategori” ile başlayın.') + '</div></div>';
    $id('iyCats').innerHTML = html;
  }

  // ------------------------------------------------------------------ filtre
  $('#iyQ').on('input', function () { F.q = this.value.trim(); render(); });
  $('#iyStatus').on('click', 'button', function () { F.status = $(this).data('v'); $('#iyStatus button').removeClass('on'); $(this).addClass('on'); render(); });
  $('#iyChips').on('click', '.iy-chip', function () { F.cat = parseInt($(this).data('cat'), 10) || 0; render(); });

  // ------------------------------------------------------------------ kart işlemleri
  function ask(title, text, okText) {
    if (!window.Swal) return Promise.resolve(confirm(title + (text ? '\n' + text : '')));
    return Swal.fire({ icon: 'question', title: title, text: text || '', showCancelButton: true, confirmButtonText: okText || 'Evet', cancelButtonText: 'Vazgeç' }).then(function (r) { return !!r.isConfirmed; });
  }
  function sendCatOrder(ids) {
    var fd = new FormData(); ids.forEach(function (i) { fd.append('ids[]', i); }); fd.append(C.csrf.name, C.csrf.hash);
    return fetch(C.url.catReorder, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) { if (res.state) { S = res.state; render(); } else toast(false, res.msg || 'Hata'); });
  }

  $(document).on('click', '#iyCats [data-act]', function () {
    var el = $(this), act = el.data('act'), id = parseInt(el.data('id'), 10);
    if (act === 'ptToggle') { var p = S.points.filter(function (x) { return x.link_id === id; })[0]; post(C.url.ptToggle, { link_id: id, on: p && p.aktif ? 0 : 1 }); }
    else if (act === 'catToggle') { var c = catById(id); post(C.url.catToggle, { id: id, on: c && c.aktif ? 0 : 1 }); }
    else if (act === 'ptEdit') openPoint(id, 0);
    else if (act === 'ptNew') openPoint(0, id);
    else if (act === 'ptCopy') post(C.url.ptCopy, { link_id: id });
    else if (act === 'ptDel') { var q = S.points.filter(function (x) { return x.link_id === id; })[0]; ask('Nokta silinsin mi?', q ? q.title : '', 'Sil').then(function (y) { if (y) post(C.url.ptDel, { link_id: id }); }); }
    else if (act === 'catDel') { var cc = catById(id); ask('Kategori silinsin mi?', (cc ? cc.title : '') + ' ve içindeki tüm noktalar silinir.', 'Sil').then(function (y) { if (y) post(C.url.catSil, { id: id }); }); }
    else if (act === 'catRen') { var c2 = catById(id); askText('Kategori adı', c2 ? c2.title : '').then(function (t) { if (t) post(C.url.catRename, { id: id, title: t }); }); }
    else if (act === 'catUp' || act === 'catDown') {
      var ids = S.cats.map(function (x) { return x.id; }), i = ids.indexOf(id), j = i + (act === 'catUp' ? -1 : 1);
      if (j < 0 || j >= ids.length) return; ids.splice(j, 0, ids.splice(i, 1)[0]); sendCatOrder(ids);
    }
  });

  function askText(title, val) {
    if (!window.Swal) return Promise.resolve(prompt(title, val || ''));
    return Swal.fire({ title: title, input: 'text', inputValue: val || '', showCancelButton: true, confirmButtonText: 'Kaydet', cancelButtonText: 'Vazgeç', inputAttributes: { maxlength: 64 } })
      .then(function (r) { return r.isConfirmed ? String(r.value || '').trim() : ''; });
  }

  $('#iyCatNew').on('click', function () { askText('Yeni kategori adı', '').then(function (t) { if (t) post(C.url.catEkle, { title: t }); }); });
  $('#iyPtNew').on('click', function () { if (!S.cats.length) { toast(false, 'Önce bir kategori ekleyin'); return; } openPoint(0, F.cat || S.cats[0].id); });

  // ------------------------------------------------------------------ sürükle-bırak
  document.addEventListener('mousedown', function (e) {
    var h = e.target.closest && e.target.closest('[data-handle="cat"]');
    if (h) h.closest('.iy-cat').setAttribute('draggable', 'true');
  });
  document.addEventListener('mouseup', function () { $('.iy-cat[draggable]').removeAttr('draggable'); });
  document.addEventListener('dragstart', function (e) {
    var pt = e.target.closest && e.target.closest('.iy-pt');
    var ct = e.target.closest && e.target.closest('.iy-cat');
    if (pt && e.target === pt) { DND = { kind: 'pt', id: pt.getAttribute('data-pt') }; pt.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'pt'); } catch (x) {} }
    else if (ct && e.target === ct) { DND = { kind: 'cat', id: ct.getAttribute('data-cat') }; ct.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', 'cat'); } catch (x) {} }
  });
  document.addEventListener('dragend', function () {
    DND = null; $('.drag').removeClass('drag'); $('.over').removeClass('over'); $('.iy-cat[draggable]').removeAttr('draggable');
  });
  document.addEventListener('dragover', function (e) {
    if (!DND) return;
    var list = e.target.closest && e.target.closest('.iy-list');
    var cat = e.target.closest && e.target.closest('.iy-cat');
    if (DND.kind === 'pt' && list) {
      e.preventDefault(); $('.iy-list.over').removeClass('over'); list.classList.add('over');
      var dragEl = document.querySelector('.iy-pt.drag'); if (!dragEl) return;
      var over = e.target.closest('.iy-pt');
      if (over && over !== dragEl) {
        var r = over.getBoundingClientRect();
        var before = (e.clientY < r.top + r.height / 2) && (e.clientX < r.right) || e.clientX < r.left + r.width / 2 && e.clientY < r.bottom;
        list.insertBefore(dragEl, before ? over : over.nextSibling);
      } else if (!over) { var add = list.querySelector('.iy-addcard'); list.insertBefore(dragEl, add); }
    } else if (DND.kind === 'cat' && cat) {
      e.preventDefault();
      var dragCat = document.querySelector('.iy-cat.drag'); if (!dragCat || dragCat === cat) return;
      var rc = cat.getBoundingClientRect();
      cat.parentNode.insertBefore(dragCat, e.clientY < rc.top + rc.height / 2 ? cat : cat.nextSibling);
    }
  });
  document.addEventListener('drop', function (e) {
    if (!DND) return;
    e.preventDefault();
    var kind = DND.kind;
    if (kind === 'pt') {
      var orders = {};
      $('.iy-list').each(function () { var cid = $(this).data('list'); orders[cid] = $(this).find('.iy-pt').map(function () { return $(this).data('pt'); }).get(); });
      DND = null;
      post(C.url.ptOrder, { orders: JSON.stringify(orders) }, { silent: true }).then(function (r) { if (!r.ok) toast(false, r.msg || 'Sıra kaydedilemedi'); });
    } else {
      var ids = $('.iy-cat').map(function () { return parseInt($(this).data('cat'), 10); }).get();
      DND = null; sendCatOrder(ids);
    }
  });

  // ------------------------------------------------------------------ nokta penceresi
  var PM = { map: null };
  function mapOpt(m) {
    return '<button type="button" class="iy-opt" data-map="' + esc(m.name) + '"><i style="' + (m.image ? 'background-image:url(\'' + esc(m.image) + '\');background-size:100% 100%' : '') + '"></i><span>' + esc(m.title) + '<small>' + esc(m.name) + (m.index != null ? ' · #' + m.index : '') + ' · ' + m.w + '×' + m.h + '</small></span></button>';
  }
  function showMapList() {
    var q = fold($id('fMapQ').value), out = [];
    for (var i = 0; i < S.maps.length && out.length < 60; i++) {
      var m = S.maps[i];
      if (!q || fold(m.title + ' ' + m.name + ' ' + (m.index != null ? m.index : '')).indexOf(q) >= 0) out.push(mapOpt(m));
    }
    $id('fMapList').innerHTML = out.join('') || '<div class="iy-empty">Harita bulunamadı</div>';
    $id('fMapList').classList.add('on');
  }
  function selectMap(name, keepXY) {
    var m = name ? mapByName(name) : null;
    PM.map = m; $id('fMap').value = m ? m.name : '';
    $id('fMapQ').value = m ? m.title : '';
    var pick = $id('fPick');
    if (!m) { pick.innerHTML = '<div class="iy-pick-ph">' + (S.maps.length ? 'Önce yukarıdan bir harita seçin.' : 'Harita listesi alınamadı. Koordinatı elle girin (mutlak /100).') + '</div>'; $id('fCoordHint').textContent = 'Haritasız nokta: X/Y mutlak pc.warp koordinatının /100 değeridir.'; return; }
    if (!keepXY) { $id('fX').value = Math.round(m.w / 2); $id('fY').value = Math.round(m.h / 2); }
    $id('fCoordHint').textContent = 'Geçerli aralık: X 0–' + m.w + ', Y 0–' + m.h + ' (oyundaki harita koordinatı).';
    if (m.image) {
      pick.innerHTML = '<div class="iy-vp" id="fVp"><div class="iy-stage" id="fStage"><img src="' + esc(m.image) + '" alt="' + esc(m.title) + '" draggable="false"><div class="iy-mark"><i></i></div></div></div>'
        + '<div class="iy-readout">X <b>—</b> Y <b>—</b></div>'
        + '<div class="iy-zoom"><button type="button" data-z="in" title="Yakınlaştır" aria-label="Yakınlaştır">+</button><button type="button" data-z="out" title="Uzaklaştır" aria-label="Uzaklaştır">−</button><button type="button" data-z="fit" title="Sığdır" aria-label="Sığdır">⤢</button></div>';
      V.s = 1; fitView();
      var im = pick.querySelector('img'); if (im) im.onload = fitView;
      placeMark();
    } else {
      pick.innerHTML = '<div class="iy-pick-ph">Bu harita için görsel yok.<br>X/Y değerlerini elle girin.</div>';
    }
  }
  // ---- yakınlaştırılabilir harita
  var V = { s: 1, x: 0, y: 0, w0: 0, h0: 0 };
  function vpEl() { return $id('fVp'); }
  function applyView() {
    var st = $id('fStage'); if (!st) return;
    st.style.transform = 'translate(' + V.x + 'px,' + V.y + 'px) scale(' + V.s + ')';
    st.style.setProperty('--iy-inv', (1 / V.s).toFixed(4));
  }
  function clampView() {
    var vp = vpEl(); if (!vp) return;
    var vw = vp.clientWidth, vh = vp.clientHeight, sw = V.w0 * V.s, sh = V.h0 * V.s;
    V.x = sw <= vw ? (vw - sw) / 2 : Math.min(0, Math.max(vw - sw, V.x));
    V.y = sh <= vh ? (vh - sh) / 2 : Math.min(0, Math.max(vh - sh, V.y));
  }
  function fitView() {
    var vp = vpEl(), st = $id('fStage'); if (!vp || !st || !PM.map) return;
    var vw = vp.clientWidth, vh = vp.clientHeight; if (!vw || !vh) return;
    var f = Math.min(vw / PM.map.w, vh / PM.map.h);
    V.w0 = PM.map.w * f; V.h0 = PM.map.h * f; V.s = 1;
    st.style.width = V.w0 + 'px'; st.style.height = V.h0 + 'px';
    V.x = (vw - V.w0) / 2; V.y = (vh - V.h0) / 2;
    applyView(); placeMark();
  }
  function zoomAt(factor, cx, cy) {
    var vp = vpEl(); if (!vp) return;
    var ns = Math.min(14, Math.max(1, V.s * factor)); if (ns === V.s) return;
    var k = ns / V.s;
    V.x = cx - (cx - V.x) * k; V.y = cy - (cy - V.y) * k; V.s = ns;
    clampView(); applyView();
  }
  var walkSeq = 0;
  function setWalkHint(msg, bad) {
    var h = $id('fCoordHint'); if (!h) return;
    h.textContent = msg; h.style.color = bad ? 'var(--ep-bad)' : '';
    h.style.fontWeight = bad ? '700' : '';
  }
  // Seçilen nokta oyunda yürünebilir mi? Değilse en yakın güvenli noktaya al.
  function checkWalk() {
    if (!PM.map || !C.url.kontrol) return;
    var x = parseInt($id('fX').value, 10) || 0, y = parseInt($id('fY').value, 10) || 0, seq = ++walkSeq;
    fetch(C.url.kontrol + '?map_name=' + encodeURIComponent(PM.map.name) + '&x=' + x + '&y=' + y, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (seq !== walkSeq) return;
        if (!r.ok) { setWalkHint('Yürünebilirlik kontrolü yapılamadı: ' + (r.msg || ''), false); return; }
        if (r.walkable && r.inside) { setWalkHint('✓ Bu nokta oyunda yürünebilir.', false); return; }
        if (r.snapped) {
          $id('fX').value = r.snapped.x; $id('fY').value = r.snapped.y; placeMark();
          setWalkHint('Seçilen nokta yürünemiyordu; en yakın güvenli noktaya alındı (X ' + r.snapped.x + ', Y ' + r.snapped.y + ').', true);
          toast(false, 'Seçilen nokta yürünemez (engel/bina/dağ). En yakın güvenli noktaya alındı.');
        } else {
          setWalkHint('⚠ Bu nokta yürünemez ve yakında güvenli nokta yok. Başka bir yer seçin; kayıt reddedilecek.', true);
          toast(false, 'Bu nokta yürünemez. Başka bir yer seçin.');
        }
      }).catch(function () {});
  }
  function placeMark() {
    var pick = $id('fPick'), mk = pick.querySelector('.iy-mark'); if (!mk || !PM.map) return;
    var x = parseFloat($id('fX').value), y = parseFloat($id('fY').value);
    if (isNaN(x) || isNaN(y)) { mk.style.display = 'none'; return; }
    mk.style.display = 'block';
    mk.style.left = Math.min(100, Math.max(0, x / PM.map.w * 100)) + '%';
    mk.style.top = Math.min(100, Math.max(0, y / PM.map.h * 100)) + '%';
    var ro = pick.querySelector('.iy-readout'); if (ro) ro.innerHTML = 'X <b>' + Math.round(x) + '</b> Y <b>' + Math.round(y) + '</b>';
  }
  function pickAt(e) {
    var vp = vpEl(); if (!vp || !PM.map || !V.w0) return null;
    var r = vp.getBoundingClientRect();
    var fx = ((e.clientX - r.left - V.x) / V.s) / V.w0, fy = ((e.clientY - r.top - V.y) / V.s) / V.h0;
    if (fx < 0 || fy < 0 || fx > 1 || fy > 1) return null;
    return { x: Math.round(fx * PM.map.w), y: Math.round(fy * PM.map.h) };
  }
  var drag = null;
  $('#fPick').on('mousedown', '#fVp', function (e) {
    if (e.button !== 0) return;
    drag = { x: e.clientX, y: e.clientY, vx: V.x, vy: V.y, moved: false };
  });
  $(document).on('mousemove', function (e) {
    if (drag) {
      var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
      if (!drag.moved && Math.abs(dx) + Math.abs(dy) > 4) { drag.moved = true; $id('fPick').classList.add('dragging'); }
      if (drag.moved) { V.x = drag.vx + dx; V.y = drag.vy + dy; clampView(); applyView(); }
    }
  });
  $(document).on('mouseup', function (e) {
    if (!drag) return;
    var d = drag; drag = null; $id('fPick').classList.remove('dragging');
    if (d.moved) return;
    var vp = vpEl(); if (!vp) return;
    var r = vp.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) return;
    var p = pickAt(e); if (!p) return;
    $id('fX').value = p.x; $id('fY').value = p.y; placeMark();
    if (!$id('fTitle').value.trim() && PM.map) $id('fTitle').value = PM.map.title;
    checkWalk();
  });
  $('#fPick').on('mousemove', '#fVp', function (e) {
    if (drag && drag.moved) return;
    var p = pickAt(e), ro = $id('fPick').querySelector('.iy-readout'); if (ro && p) ro.innerHTML = 'X <b>' + p.x + '</b> Y <b>' + p.y + '</b>';
  });
  $('#fPick').on('mouseleave', function () { if (!drag) placeMark(); });
  $('#fPick').on('wheel', '#fVp', function (e) {
    e.preventDefault();
    var r = this.getBoundingClientRect(), oe = e.originalEvent;
    zoomAt(oe.deltaY < 0 ? 1.25 : 0.8, oe.clientX - r.left, oe.clientY - r.top);
  });
  $('#fPick').on('dblclick', '#fVp', function (e) { var r = this.getBoundingClientRect(); zoomAt(2, e.clientX - r.left, e.clientY - r.top); });
  $('#fPick').on('mousedown click', '.iy-zoom button', function (e) { e.stopPropagation(); });
  $('#fPick').on('click', '.iy-zoom button', function () {
    var vp = vpEl(); if (!vp) return; var z = $(this).data('z');
    if (z === 'fit') fitView(); else zoomAt(z === 'in' ? 1.5 : 1 / 1.5, vp.clientWidth / 2, vp.clientHeight / 2);
  });
  $('#iyPtModal').on('shown.bs.modal', fitView);
  $(window).on('resize', fitView);
  $('#fX,#fY').on('input', placeMark);
  $('#fX,#fY').on('change', function () { checkWalk(); });
  $('#fMapQ').on('focus input', showMapList);
  $('#fMapList').on('click', '.iy-opt', function () { selectMap($(this).data('map'), false); $id('fMapList').classList.remove('on'); if (!$id('fTitle').value.trim() && PM.map) $id('fTitle').value = PM.map.title; });
  $(document).on('click', function (e) { if (!$(e.target).closest('.iy-combo').length) $('.iy-combo-list').removeClass('on'); });

  // eşya araması
  var itemTimer = null;
  function setItem(it) {
    $id('fItem').value = it ? it.vnum : 0;
    var ch = $id('fItemChosen');
    if (!it) { ch.classList.add('d-none'); ch.innerHTML = ''; return; }
    ch.classList.remove('d-none');
    ch.innerHTML = (it.ikon ? '<img src="' + esc(it.ikon) + '" alt="">' : '') + '<span>' + esc(it.ad || ('#' + it.vnum)) + ' <small style="color:var(--ep-mute)">#' + it.vnum + '</small></span><button type="button" class="iy-ib" data-clear="1" aria-label="Eşyayı kaldır" title="Kaldır">✕</button>';
  }
  $('#fItemQ').on('input', function () {
    var q = this.value.trim(); clearTimeout(itemTimer);
    if (q.length < 2) { $id('fItemList').classList.remove('on'); return; }
    itemTimer = setTimeout(function () {
      fetch(C.url.esyaAra + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
        var l = res.veri || [];
        $id('fItemList').innerHTML = l.map(function (i) { return '<button type="button" class="iy-opt" data-it=\'' + esc(JSON.stringify(i)) + '\'>' + (i.ikon ? '<img src="' + esc(i.ikon) + '" alt="">' : '<i></i>') + '<span>' + esc(i.ad) + '<small>#' + i.vnum + '</small></span></button>'; }).join('') || '<div class="iy-empty">Eşya bulunamadı</div>';
        $id('fItemList').classList.add('on');
      });
    }, 250);
  });
  $('#fItemList').on('click', '.iy-opt', function () { var it = JSON.parse($(this).attr('data-it')); setItem(it); $id('fItemList').classList.remove('on'); $id('fItemQ').value = ''; });
  $('#fItemChosen').on('click', '[data-clear]', function () { setItem(null); });

  function openPoint(linkId, catId) {
    var p = linkId ? S.points.filter(function (x) { return x.link_id === linkId; })[0] : null;
    $id('iyPtTitle').textContent = p ? 'Noktayı düzenle' : 'Yeni ışınlanma noktası';
    $id('fLink').value = linkId || 0;
    $id('fCat').innerHTML = S.cats.map(function (c) { return '<option value="' + c.id + '">' + esc(c.title) + '</option>'; }).join('');
    $id('fCat').value = p ? p.cat_id : catId;
    $id('fTitle').value = p ? p.title : '';
    $id('fMin').value = p ? p.min : 1; $id('fMax').value = p ? p.max : 120;
    $id('fYang').value = p ? p.yang : 0;
    $id('fItemN').value = p && p.item ? p.item.adet : 1; $id('fItemQ').value = '';
    setItem(p && p.item ? p.item : null);
    $id('fX').value = p ? p.x : 0; $id('fY').value = p ? p.y : 0;
    selectMap(p && p.map_name ? p.map_name : '', true);
    if (!p || !p.map_name) { $id('fMapQ').value = ''; }
    showModal('#iyPtModal');
  }
  $('#fSave').on('click', function () {
    var btn = this; btn.disabled = true;
    post(C.url.ptSave, {
      link_id: $id('fLink').value, cat_id: $id('fCat').value, title: $id('fTitle').value, map_name: $id('fMap').value,
      x: $id('fX').value, y: $id('fY').value, min_level: $id('fMin').value, max_level: $id('fMax').value,
      yang: $id('fYang').value, item_vnum: $id('fItem').value, item_count: $id('fItemN').value
    }).then(function (r) { btn.disabled = false; if (r.ok) hideModal('#iyPtModal'); });
  });

  // ------------------------------------------------------------------ üst işlemler
  $('#iyVnumSave').on('click', function () { post(C.url.ayar, { item_vnum: $id('iyVnum').value }); });
  $('#iySeed').on('click', function (e) { e.preventDefault(); ask('Sunucudaki mevcut menü yüklensin mi?', 'Panelde kayıtlı kategori ve noktalar silinip (yedek tablolara alınır) oyundaki teleport.lua menüsü yeniden oluşturulur.', 'Sıfırla ve yükle').then(function (y) { if (y) post(C.url.seed, {}); }); });
  $('#iyMapsRefresh').on('click', function (e) { e.preventDefault(); post(C.url.maps, {}); });
  $('#iyPreview').on('click', function (e) {
    e.preventDefault(); $id('iyPre').textContent = 'Yükleniyor…'; showModal('#iyPreModal');
    fetch(C.url.preview, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { $id('iyPre').textContent = r.quest || r.msg || ''; });
  });

  $('#iySend').on('click', function () {
    var btn = this;
    ask('Sunucuya gönderilsin mi?', 'teleport.lua yedeklenip panel bloğu yazılır, derlenir ve açık tüm core’lara RELOAD q gönderilir. Oyuncular reboot olmadan yeni menüyü görür.', 'Gönder').then(function (y) {
      if (!y) return;
      btn.disabled = true; btn.insertAdjacentHTML('afterbegin', '<span class="iy-spin" id="iySpin"></span>');
      post(C.url.send, {}, { silent: true }).then(function (r) {
        btn.disabled = false; var sp = $id('iySpin'); if (sp) sp.remove();
        if (r.ok) {
          if (window.Swal) Swal.fire({ icon: r.warning ? 'warning' : 'success', title: r.warning ? 'Yazıldı, uyarı var' : 'Oyuna gönderildi', text: r.warning || r.msg });
          else toast(true, r.msg);
          loadServer();
        } else {
          if (window.Swal) Swal.fire({ icon: 'error', title: 'Gönderilemedi', text: r.msg || 'Hata' }); else toast(false, r.msg);
        }
      });
    });
  });

  function loadServer() {
    fetch(C.url.sunucuDurum, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { server = r; if (!r.ok) { $id('stSrvSub').textContent = r.error || 'sunucuya ulaşılamadı'; } });
  }
  $('#iyBackups').on('click', function (e) {
    e.preventDefault(); $id('iyBkBody').textContent = 'Yükleniyor…'; showModal('#iyBkModal');
    fetch(C.url.sunucuDurum, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r.ok) { $id('iyBkBody').innerHTML = '<div class="iy-alert warn">' + esc(r.error || 'Sunucuya ulaşılamadı') + '</div>'; return; }
      var h = '<div class="iy-hint mb-2">Sunucudaki dosya: ' + (r.exists ? esc(r.path) + ' · ' + r.size + ' bayt' : 'henüz yok') + '</div>';
      h += (r.backups || []).map(function (b) {
        var d = b.name.replace(/^(\d{4})(\d{2})(\d{2})_(\d{2})(\d{2})(\d{2}).*$/, '$3.$2.$1 $4:$5:$6');
        return '<div class="iy-bk"><div><b>' + esc(d) + '</b><br><small>' + (b.has_quest ? b.size + ' bayt' : 'dosya yoktu') + '</small></div><span class="sp"></span>' + (b.has_quest ? '<button type="button" class="btn btn-sm ep-btn-ghost" data-restore="' + esc(b.name) + '">Bu yedeğe dön</button>' : '') + '</div>';
      }).join('') || '<div class="iy-empty">Henüz yedek yok.</div>';
      $id('iyBkBody').innerHTML = h;
    });
  });
  $('#iyBkBody').on('click', '[data-restore]', function () {
    var name = $(this).data('restore');
    ask('Yedeğe dönülsün mü?', name + ' — sunucudaki quest bu yedekle değişir ve RELOAD q gönderilir. Panel verisi değişmez (tekrar Gönder derseniz panel verisi yazılır).', 'Geri dön').then(function (y) {
      if (!y) return;
      post(C.url.restore, { name: name }).then(function (r) { if (r.ok) hideModal('#iyBkModal'); });
    });
  });

  render();
  loadServer();
})();
