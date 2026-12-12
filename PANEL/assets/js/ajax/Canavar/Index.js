/* Canavar Yönetim Merkezi — Canavar/Index
   Sunucu: mob_proto.txt + mob_names.txt (TXT_STARTUP=1). Bkz. app/Controllers/Canavar.php */
(function ($) {
  'use strict';
  var BASE = String($('body').data('url') || '').replace(/\/+$/, '');
  var M = window.MobMaps || {};
  var CSRF = window.MobCSRF || {};
  var CAN = !!(window.MobCan && window.MobCan.edit);

  var st = { start: 0, len: 25, sort: 'vnum', dir: 'asc', q: '', kat: 'tum', rank: '', type: '', lvmin: '', lvmax: '', bekleyen: 0, total: 0, rows: [] };
  var selected = {};
  var cur = null;            // düzenlenen canavar
  var dtDrop = null, dtLevel = null, dtKill = null;

  // ------------------------------------------------------------------ yardımcılar
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmt(n) { return Number(n || 0).toLocaleString('tr-TR'); }
  function busy(on) { $('.site_loading')[on ? 'show' : 'hide'](); }
  function ok(msg) { if (window.toastr) toastr.success(msg); }
  function bad(msg) { if (window.toastr) toastr.error(msg); else alert(msg); }
  function post(path, data) {
    var d = $.extend({}, data || {});
    d[CSRF.name] = CSRF.hash;
    return $.ajax({ type: 'POST', url: BASE + '/Canavar/' + path, data: d, dataType: 'json' });
  }
  function get(path, data) { return $.ajax({ type: 'GET', url: BASE + '/Canavar/' + path, data: data || {}, dataType: 'json', cache: false }); }
  function failMsg(xhr) {
    var m = 'Sunucu hatası';
    try { var j = xhr.responseJSON; if (j && (j.message || j.error)) m = j.message || j.error; } catch (e) { }
    if (xhr && xhr.status === 403) m = 'Oturum/CSRF doğrulaması başarısız. Sayfayı yenileyin.';
    return m;
  }
  function call(promise, onOk, quiet) {
    busy(true);
    return promise.done(function (r) {
      if (r && r.ok === false) { bad(r.error || 'İşlem başarısız'); return; }
      onOk && onOk(r);
    }).fail(function (x) { if (!quiet) bad(failMsg(x)); }).always(function () { busy(false); });
  }
  function setPending(n) {
    n = parseInt(n, 10) || 0;
    $('#bekleyenSayi').text(n);
    var $g = $('#gonderSayi');
    if (n > 0) { $g.text(n).show(); $('#btnGonder').addClass('pulse'); } else { $g.hide(); $('#btnGonder').removeClass('pulse'); }
  }
  function showModal(sel) { var el = $(sel)[0]; if (window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(el).show(); else $(el).modal('show'); }
  function hideModal(sel) { var el = $(sel)[0]; if (window.bootstrap && bootstrap.Modal) { var m = bootstrap.Modal.getInstance(el); if (m) m.hide(); } else $(el).modal('hide'); }

  // ------------------------------------------------------------------ rozetler
  function rankBadge(r) {
    var i = (M.ranks || {})[r] || { t: 'Rank ' + r, c: 'r0' };
    return '<span class="ep-badge cp-' + i.c + '">' + esc(i.t) + '</span>';
  }
  function typeBadge(t) {
    var i = (M.types || {})[t] || { t: 'Tür ' + t, c: 't4' };
    return '<span class="ep-badge cp-' + i.c + '">' + esc(i.t) + '</span>';
  }
  function dropHtml(d) {
    if (!d) return '<span class="ep-ivnum">—</span>';
    var img = d.ikon ? '<img src="' + esc(d.ikon) + '" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">' : '';
    return '<span class="cp-drop ' + (d.var ? '' : 'miss') + '" title="VNUM ' + d.vnum + '">' + img + '<span>' + (d.var ? esc(d.ad) : d.vnum + ' (eşya yok)') + '</span></span>';
  }

  // ------------------------------------------------------------------ liste
  function rowHtml(r) {
    var tr = '<tr data-v="' + r.vnum + '">';
    if (CAN) tr += '<td><input type="checkbox" class="chkRow" ' + (selected[r.vnum] ? 'checked' : '') + '></td>';
    tr += '<td><div class="ep-iname act-edit">' + esc(r.ad) +
      (r.bekliyor ? '<span class="ep-pendmark" title="Sunucuya gönderilmeyi bekliyor"></span>' : '') +
      (r.txtYok ? '<span class="cp-b-warn cp-mini" title="Yalnızca veritabanında var; Sunucuya Gönder ile txt\'ye eklenir">txt\'de yok</span>' : '') +
      '</div><div class="ep-ivnum">VNUM ' + r.vnum + '</div></td>';
    tr += '<td>' + rankBadge(r.rank) + '</td>';
    tr += '<td>' + typeBadge(r.tur) + '</td>';
    tr += '<td>' + (r.lv > 0 ? '<span class="ep-badge ep-b-lv">Lv ' + r.lv + '</span>' : '<span class="ep-ivnum">—</span>') + '</td>';
    tr += '<td class="text-end"><span class="ep-yang">' + fmt(r.hp) + '</span></td>';
    tr += '<td class="text-end"><span class="ep-yang">' + fmt(r.gmin) + ' <small>–</small> ' + fmt(r.gmax) + '</span></td>';
    tr += '<td class="text-end"><span class="ep-yang">' + fmt(r.exp) + '</span></td>';
    tr += '<td>' + dropHtml(r.drop) + '</td>';
    tr += '<td class="text-end" style="white-space:nowrap">';
    if (CAN) {
      tr += '<span class="ep-rowbtn act-edit" title="Düzenle"><svg class="ep-ic" viewBox="0 0 24 24"><path d="M9 7h-3a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2v-3M9 15h3l8.5-8.5a1.5 1.5 0 0 0-3-3L9 12v3"/></svg></span>';
      tr += '<span class="ep-rowbtn act-copy" title="Kopyala"><svg class="ep-ic" viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg></span>';
    }
    return tr + '</td></tr>';
  }
  function renderList() {
    var $b = $('#epBody'), cols = CAN ? 10 : 9;
    if (!st.rows.length) $b.html('<tr><td colspan="' + cols + '" class="ep-empty">Bu filtreye uyan canavar bulunamadı.</td></tr>');
    else $b.html(st.rows.map(rowHtml).join(''));
    $('#mToplam').text(fmt(st.total));
    var from = st.total ? st.start + 1 : 0, to = Math.min(st.total, st.start + st.len);
    $('#pInfo').text(fmt(from) + ' – ' + fmt(to) + ' / ' + fmt(st.total));
    renderPager(); refreshSel();
    $('#epTable thead th.sortable').each(function () {
      var s = $(this).data('s');
      $(this).find('.arr').remove();
      if (s === st.sort) $(this).append('<span class="arr"> ' + (st.dir === 'asc' ? '▲' : '▼') + '</span>');
    });
  }
  function renderPager() {
    var pages = Math.max(1, Math.ceil(st.total / st.len)), page = Math.floor(st.start / st.len) + 1;
    var h = '<button data-p="1" ' + (page === 1 ? 'disabled' : '') + '>«</button><button data-p="' + (page - 1) + '" ' + (page === 1 ? 'disabled' : '') + '>‹</button>';
    var a = Math.max(1, page - 2), b = Math.min(pages, page + 2);
    if (a > 1) h += '<button data-p="1">1</button>' + (a > 2 ? '<button disabled>…</button>' : '');
    for (var i = a; i <= b; i++) h += '<button data-p="' + i + '" class="' + (i === page ? 'on' : '') + '">' + i + '</button>';
    if (b < pages) h += (b < pages - 1 ? '<button disabled>…</button>' : '') + '<button data-p="' + pages + '">' + pages + '</button>';
    h += '<button data-p="' + (page + 1) + '" ' + (page === pages ? 'disabled' : '') + '>›</button><button data-p="' + pages + '" ' + (page === pages ? 'disabled' : '') + '>»</button>';
    $('#pBtns').html(h);
  }
  var reqId = 0;
  function filterParams() {
    return { q: st.q, kat: st.kat, rank: st.rank, type: st.type, lvmin: st.lvmin, lvmax: st.lvmax, bekleyen: st.bekleyen ? 1 : '' };
  }
  function load() {
    var my = ++reqId;
    var p = $.extend({ start: st.start, length: st.len, sort: st.sort, dir: st.dir }, filterParams());
    $('#epBody').css('opacity', .55);
    post('Liste', p).done(function (r) {
      if (my !== reqId) return;
      if (r.ok === false) { bad(r.error); return; }
      st.total = r.toplam; st.rows = r.veri; setPending(r.bekleyen); renderList();
    }).fail(function (x) { $('#epBody').html('<tr><td colspan="10" class="ep-empty">' + esc(failMsg(x)) + '</td></tr>'); })
      .always(function () { $('#epBody').css('opacity', 1); });
  }
  function resetPage() { st.start = 0; load(); }
  function refreshSel() {
    var n = Object.keys(selected).length, $s = $('#mSecili');
    if (n) $s.text(n + ' seçili · temizle').show(); else $s.hide();
    var allOn = st.rows.length && st.rows.every(function (r) { return selected[r.vnum]; });
    $('#chkAll').prop('checked', !!allOn);
  }

  // ------------------------------------------------------------------ filtreler
  function optList(map, firstLabel, keyFn) {
    var h = '<option value="">' + firstLabel + '</option>';
    Object.keys(map).forEach(function (k) { h += '<option value="' + k + '">' + esc(keyFn(map[k], k)) + '</option>'; });
    return h;
  }
  function buildFilters() {
    var chips = '';
    Object.keys(M.cats || {}).forEach(function (k) { chips += '<button type="button" class="ep-chip' + (k === 'tum' ? ' on' : '') + '" data-k="' + k + '">' + esc(M.cats[k]) + '</button>'; });
    $('#chips').html(chips);
    $('#fRank,#tpRank').html(optList(M.ranks || {}, 'Tümü', function (v, k) { return k + ' · ' + v.t; }));
    $('#fType,#tpType').html(optList(M.types || {}, 'Tümü', function (v, k) { return k + ' · ' + v.t; }));
    $('#tpKat').html(Object.keys(M.cats || {}).map(function (k) { return '<option value="' + k + '">' + esc(M.cats[k]) + '</option>'; }).join(''));
  }
  function setKat(k) {
    st.kat = k;
    $('#chips .ep-chip').removeClass('on').filter(function () { return $(this).data('k') === k; }).addClass('on');
    resetPage();
  }
  var qTimer = null;
  function bindFilters() {
    $('#fQ').on('input', function () { var v = $(this).val(); clearTimeout(qTimer); qTimer = setTimeout(function () { st.q = v.trim(); resetPage(); }, 280); });
    $('#chips').on('click', '.ep-chip', function () { setKat(String($(this).data('k'))); });
    $('#fRank').on('change', function () { st.rank = $(this).val(); resetPage(); });
    $('#fType').on('change', function () { st.type = $(this).val(); resetPage(); });
    $('#fLvMin,#fLvMax').on('input', function () { clearTimeout(qTimer); qTimer = setTimeout(function () { st.lvmin = $('#fLvMin').val(); st.lvmax = $('#fLvMax').val(); resetPage(); }, 350); });
    $('#fSort').on('change', function () { var p = $(this).val().split(':'); st.sort = p[0]; st.dir = p[1]; resetPage(); });
    $('#fLen').on('change', function () { st.len = parseInt($(this).val(), 10); resetPage(); });
    $('#fBekleyen').on('change', function () { st.bekleyen = $(this).is(':checked') ? 1 : 0; resetPage(); });
    $('#fReset').on('click', function () {
      $('#fQ,#fLvMin,#fLvMax').val(''); $('#fRank,#fType').val(''); $('#fSort').val('vnum:asc'); $('#fBekleyen').prop('checked', false);
      st.q = ''; st.rank = ''; st.type = ''; st.lvmin = ''; st.lvmax = ''; st.sort = 'vnum'; st.dir = 'asc'; st.bekleyen = 0; selected = {}; setKat('tum');
    });
    $('#epTable thead').on('click', 'th.sortable', function () {
      var s = $(this).data('s');
      if (st.sort === s) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = s; st.dir = (s === 'vnum' || s === 'ad') ? 'asc' : 'desc'; }
      resetPage();
    });
    $('#pBtns').on('click', 'button[data-p]', function () { var p = parseInt($(this).data('p'), 10); st.start = (p - 1) * st.len; load(); $('html,body').animate({ scrollTop: $('.ep-filters').offset().top - 80 }, 150); });
    $('#epBody').on('change', '.chkRow', function () { var v = $(this).closest('tr').data('v'); if (this.checked) selected[v] = true; else delete selected[v]; refreshSel(); });
    $('#chkAll').on('change', function () {
      var on = this.checked; st.rows.forEach(function (r) { if (on) selected[r.vnum] = true; else delete selected[r.vnum]; });
      $('#epBody .chkRow').prop('checked', on); refreshSel();
    });
    $('#mSecili').on('click', function () { selected = {}; $('#epBody .chkRow').prop('checked', false); refreshSel(); });
    $('#epBody').on('click', '.act-edit', function () { openEdit($(this).closest('tr').data('v')); });
    $('#epBody').on('click', '.act-copy', function () {
      var v = $(this).closest('tr').data('v'), r = st.rows.filter(function (x) { return x.vnum === v; })[0];
      openKopya(v, r ? r.ad : '');
    });
  }

  // ------------------------------------------------------------------ düzenleme formu
  function checkGrid(sel, map, name, withDesc) {
    var h = '';
    Object.keys(map).forEach(function (k) {
      var v = map[k], t = typeof v === 'string' ? v : v.t, d = (typeof v === 'object' && v.d) ? v.d : '';
      h += '<div class="col-lg-3 col-md-4 col-6"><label class="ep-tick" data-k="' + k + '" title="' + esc(d || k) + '"><input type="checkbox" name="' + name + '[]" value="' + k + '"> <span>' + esc(t) + '</span></label></div>';
    });
    $(sel).html(h);
  }
  function buildEditForm() {
    var $f = $('.Duzenle');
    $f.find('[name="rank"]').html(Object.keys(M.ranks || {}).map(function (k) { return '<option value="' + k + '">' + k + ' · ' + esc(M.ranks[k].t) + '</option>'; }).join(''));
    $f.find('[name="type"]').html(Object.keys(M.types || {}).map(function (k) { return '<option value="' + k + '">' + k + ' · ' + esc(M.types[k].t) + '</option>'; }).join(''));
    $f.find('[name="battle_type"]').html(Object.keys(M.battle || {}).map(function (k) { return '<option value="' + k + '">' + k + ' · ' + esc(M.battle[k]) + '</option>'; }).join(''));
    $f.find('[name="size"]').html('<option value="">— (varsayılan)</option>' + Object.keys(M.sizes || {}).map(function (k) { return '<option value="' + k + '">' + esc(M.sizes[k]) + '</option>'; }).join(''));
    checkGrid('#aiBox', M.ai || {}, 'ai_flag');
    checkGrid('#raceBox', M.race || {}, 'setRaceFlag');
    checkGrid('#immuneBox', M.immune || {}, 'setImmuneFlag');
    $f.on('change', '.ep-tick input', function () { $(this).closest('.ep-tick').toggleClass('on', this.checked); });
  }
  function setChecks(name, arr) {
    arr = arr || [];
    $('.Duzenle [name="' + name + '[]"]').each(function () { var on = arr.indexOf(this.value) >= 0; this.checked = on; $(this).closest('.ep-tick').toggleClass('on', on); });
  }
  function activateTab(id) {
    $('.ep-tabs .nav-link').removeClass('active').filter('[data-ep-tab=' + id + ']').addClass('active');
    $('.ep-panes .ep-pane').removeClass('active').filter('#' + id).addClass('active');
    if (id === 'drop' || id === 'drop_level' || id === 'drop_kill') initDropTable(id);
  }
  function headerFill(m) {
    $('#hAd').text(m.locale_name || '—');
    $('#hVnum').text('VNUM ' + m.vnum);
    $('#hRank').html(rankBadge(m.rank)); $('#hType').html(typeBadge(m.type));
    if (m.level > 0) $('#hLv').text('Lv ' + m.level).show(); else $('#hLv').hide();
    $('#hBekliyor')[m.bekliyor ? 'show' : 'hide']();
    $('#hTxtYok')[m.txtYok ? 'show' : 'hide']();
    var di = m.drop_item_info;
    $('#hIkon').html(di && di.ikon ? '<img src="' + esc(di.ikon) + '" alt="">' : '<span>👹</span>');
  }
  function fillForm(m) {
    var $f = $('.Duzenle');
    $f.find('input[type=number],input[type=text],input[type=hidden],select').not('.Esyalar,#dropSearch,[name^="level_"],[name^="kill_"],[name="count"],[name="prob"]').each(function () {
      var n = this.name; if (!n || !(n in m) || $.isArray(m[n])) return;
      $(this).val(m[n]);
    });
    $f.find('[name="vnum"]').val(m.vnum);
    setChecks('ai_flag', m.ai_flag); setChecks('setRaceFlag', m.setRaceFlag); setChecks('setImmuneFlag', m.setImmuneFlag);
    setDropItem(m.drop_item_info, m.drop_item);
  }
  function openEdit(vnum) {
    call(get('Detay/' + vnum), function (r) {
      cur = r.mob; fillForm(cur); headerFill(cur); activateTab('genel');
      $('#spawnBox').html('<span class="ep-hint">Taranıyor…</span>');
      showModal('#duzenle');
      get('Spawns/' + vnum).done(function (s) {
        if (!cur || cur.vnum !== vnum) return;
        if (s.ok === false) { $('#spawnBox').html('<span class="ep-hint">' + esc(s.error || 'Harita taraması yapılamadı') + '</span>'); return; }
        var list = s.spawns || [];
        if (!list.length) { $('#spawnBox').html('<span class="ep-hint">Bu canavar hiçbir harita dosyasında (regen/boss/stone/npc) bulunamadı.</span>'); return; }
        $('#spawnBox').html(list.map(function (x) {
          return '<div class="cp-map"><b>' + esc(x.map) + '</b><small>' + esc(x.file) + ' · ' + x.records + ' kayıt</small><span class="cp-via">' + esc((x.via || []).join(', ')) + '</span></div>';
        }).join(''));
      }).fail(function () { $('#spawnBox').html('<span class="ep-hint">Harita taraması yapılamadı.</span>'); });
    });
  }

  // ------------------------------------------------------------------ eşya seçici (drop_item)
  function pickedHtml(it, vnum) {
    if (!vnum || vnum <= 0) return '<span class="ep-hint">Sabit drop yok</span>';
    var img = it && it.ikon ? '<img src="' + esc(it.ikon) + '" alt="">' : '';
    var name = it && it.var ? esc(it.ad) : '<span style="color:var(--ep-bad)">Tanımsız eşya</span>';
    return img + '<div>' + name + '<br><small>VNUM ' + vnum + '</small></div><span class="cp-x" title="Kaldır">✕</span>';
  }
  function setDropItem(it, vnum) {
    $('#dropPicker [name="drop_item"]').val(vnum || 0);
    $('#dropPicked').html(pickedHtml(it, vnum));
    $('#dropSearch').val(''); $('#dropResults').hide();
  }
  function bindPicker(cfg) {
    var tm = null, rid = 0, $res = $(cfg.results), $in = $(cfg.input);
    function run() {
      var q = $in.val().trim(), my = ++rid;
      get(cfg.url, { q: q }).done(function (r) {
        if (my !== rid) return;
        var list = r.veri || [];
        if (!list.length) { $res.html('<div class="cp-none">Sonuç yok</div>').show(); return; }
        $res.html(list.map(function (x) {
          return '<div class="cp-res" data-v="' + x.vnum + '" data-n="' + esc(x.ad) + '" data-i="' + esc(x.ikon || '') + '">' +
            (x.ikon ? '<img src="' + esc(x.ikon) + '" alt="" onerror="this.style.visibility=\'hidden\'">' : '<span class="cp-noimg"></span>') +
            '<b>' + esc(x.ad) + '</b><small>' + x.vnum + '</small></div>';
        }).join('')).show();
      });
    }
    $in.on('input focus', function () { clearTimeout(tm); tm = setTimeout(run, 220); });
    $res.on('mousedown', '.cp-res', function (e) {
      e.preventDefault();
      var $r = $(this); cfg.onPick({ vnum: parseInt($r.data('v'), 10), ad: String($r.data('n')), ikon: String($r.data('i') || ''), var: true });
      $res.hide(); $in.val('');
    });
    $in.on('blur', function () { setTimeout(function () { $res.hide(); }, 150); });
  }

  // ------------------------------------------------------------------ kaydet / kopyala
  function bindEdit() {
    $('.ep-tabs').on('click', '.nav-link', function (e) { e.preventDefault(); activateTab($(this).data('ep-tab')); });
    $('.Duzenle').on('submit', function (e) {
      e.preventDefault();
      var data = {};
      $.each($(this).serializeArray(), function (_, f) {
        if (/\[\]$/.test(f.name)) { (data[f.name] = data[f.name] || []).push(f.value); } else data[f.name] = f.value;
      });
      // yalnız canavar alanları (drop sekmelerindeki yardımcı alanları gönderme)
      var send = {};
      Object.keys(data).forEach(function (k) {
        if (/^(level_|kill_|item_vnum|count$|prob$)/.test(k) && k !== 'level') return;
        send[k.replace(/\[\]$/, '')] = data[k];
      });
      ['ai_flag', 'setRaceFlag', 'setImmuneFlag'].forEach(function (k) { if (!send[k]) send[k] = ''; });
      call(post('Duzenle', send), function (r) {
        ok(r.msg); setPending(r.bekleyen);
        if (r.degisen && r.degisen.length) { $('#hBekliyor').show(); }
        load();
      });
    });
    $('#btnKopyaBu').on('click', function () { if (cur) openKopya(cur.vnum, cur.locale_name); });
    $('#dropPicked').on('click', '.cp-x', function () { setDropItem(null, 0); });
    bindPicker({ input: '#dropSearch', results: '#dropResults', url: 'EsyaAra', onPick: function (x) { setDropItem(x, x.vnum); } });
  }

  // ------------------------------------------------------------------ kopyala / yeni
  function setKopyaKaynak(x) {
    $('#kopyaKaynak').val(x ? x.vnum : '');
    $('#kopyaPicked').html(x ? '<div>' + esc(x.ad) + '<br><small>VNUM ' + x.vnum + '</small></div><span class="cp-x" title="Kaldır">✕</span>' : '<span class="ep-hint">Kaynak seçilmedi</span>');
  }
  function openKopya(vnum, ad) {
    $('#kopyaBaslik').text(vnum ? 'Canavarı kopyala' : 'Yeni canavar / boss (kopyadan)');
    setKopyaKaynak(vnum ? { vnum: vnum, ad: ad } : null);
    $('#kopyaAd').val(ad ? String(ad).substring(0, 20) + ' 2' : '').attr('maxlength', 24);
    $('#kopyaVnum').val('');
    showModal('#kopyaModal');
  }
  function bindKopya() {
    $('#btnYeni').on('click', function () { openKopya(0, ''); });
    $('#kopyaPicked').on('click', '.cp-x', function () { setKopyaKaynak(null); });
    bindPicker({ input: '#kopyaAra', results: '#kopyaResults', url: 'CanavarAra', onPick: function (x) { setKopyaKaynak(x); if (!$('#kopyaAd').val()) $('#kopyaAd').val(x.ad.substring(0, 20) + ' 2'); } });
    $('#kopyaBos').on('click', function () {
      var src = parseInt($('#kopyaKaynak').val(), 10) || 0;
      get('BosVnum', { from: src > 0 ? src + 1 : 20000 }).done(function (r) { if (r.ok) $('#kopyaVnum').val(r.vnum); else bad(r.error); });
    });
    $('#kopyaOlustur').on('click', function () {
      var src = parseInt($('#kopyaKaynak').val(), 10) || 0;
      if (!src) { bad('Önce kopyalanacak bir canavar seçin.'); return; }
      call(post('Kopyala', { kaynak: src, yeni_vnum: $('#kopyaVnum').val(), ad: $('#kopyaAd').val() }), function (r) {
        ok(r.msg); setPending(r.bekleyen); hideModal('#kopyaModal'); hideModal('#duzenle'); load();
        setTimeout(function () { openEdit(r.vnum); }, 450);
      });
    });
  }

  // ------------------------------------------------------------------ toplu dengeleme
  function topluParams() {
    var p = { p_hp: $('#tpHp').val(), p_hasar: $('#tpHasar').val(), p_exp: $('#tpExp').val(), p_yang: $('#tpYang').val() };
    if ($('[name=tpKapsam]:checked').val() === 'secili') p.ids = Object.keys(selected);
    else p = $.extend(p, { kat: $('#tpKat').val(), rank: $('#tpRank').val(), type: $('#tpType').val(), lvmin: $('#tpLvMin').val(), lvmax: $('#tpLvMax').val(), q: $('#tpQ').val() });
    return p;
  }
  function pctCell(a, b) {
    var cls = b > a ? 'cp-up' : (b < a ? 'cp-down' : '');
    return fmt(a) + ' <span class="ep-arrow">→</span> <span class="' + cls + '">' + fmt(b) + '</span>';
  }
  function bindToplu() {
    $('#btnToplu').on('click', function () {
      var n = Object.keys(selected).length;
      $('#tpSeciliSayi').text(n ? '(' + n + ')' : '(yok)');
      $('[name=tpKapsam][value=secili]').prop('disabled', !n);
      $('[name=tpKapsam][value=' + (n ? 'secili' : 'filtre') + ']').prop('checked', true).trigger('change');
      // mevcut ana filtreleri başlangıç değeri yap
      $('#tpKat').val(st.kat); $('#tpRank').val(st.rank); $('#tpType').val(st.type); $('#tpLvMin').val(st.lvmin); $('#tpLvMax').val(st.lvmax); $('#tpQ').val(st.q);
      $('#tpOnizleme').empty(); $('#tpUygula').prop('disabled', true);
      showModal('#topluModal');
    });
    $('[name=tpKapsam]').on('change', function () {
      $('[name=tpKapsam]').each(function () { $(this).closest('.ep-tick').toggleClass('on', this.checked); });
      $('#tpFiltre').toggle($('[name=tpKapsam]:checked').val() === 'filtre');
      $('#tpUygula').prop('disabled', true);
    });
    $('#topluModal').on('input change', 'input,select', function () { $('#tpUygula').prop('disabled', true); });
    $('#tpOnizle').on('click', function () {
      call(post('TopluOnizle', topluParams()), function (r) {
        var h = '<div class="cp-sum"><span>' + fmt(r.toplam) + ' canavar kapsamda</span><span>' + fmt(r.degisen) + ' canavar değişecek</span></div>';
        h += '<div class="cp-prevwrap"><table><thead><tr><th>VNUM</th><th>Canavar</th><th>Lv</th><th>HP</th><th>Hasar min</th><th>Hasar max</th><th>EXP</th><th>Yang min</th><th>Yang max</th></tr></thead><tbody>';
        (r.ornek || []).forEach(function (x) {
          function c(k) { return x.fark[k] ? pctCell(x.fark[k][0], x.fark[k][1]) : '<span class="ep-ivnum">—</span>'; }
          h += '<tr><td>' + x.vnum + '</td><td>' + esc(x.ad) + '</td><td>' + x.lv + '</td><td>' + c('max_hp') + '</td><td>' + c('damage_min') + '</td><td>' + c('damage_max') + '</td><td>' + c('exp') + '</td><td>' + c('gold_min') + '</td><td>' + c('gold_max') + '</td></tr>';
        });
        h += '</tbody></table></div>';
        if (r.toplam > (r.ornek || []).length) h += '<div class="ep-hint mt-2">İlk ' + (r.ornek || []).length + ' canavar gösteriliyor; değişiklik kapsamdaki tüm canavarlara uygulanır.</div>';
        $('#tpOnizleme').html(h);
        $('#tpUygula').prop('disabled', !r.degisen);
        if (!r.degisen) bad('Bu değerlerle hiçbir canavar değişmiyor.');
      });
    });
    $('#tpUygula').on('click', function () {
      function run() {
        call(post('TopluUygula', topluParams()), function (r) {
          ok(r.msg); setPending(r.bekleyen); hideModal('#topluModal'); load();
        });
      }
      if (window.Swal) {
        Swal.fire({ title: 'Toplu güncelleme uygulansın mı?', text: 'Değişiklik veritabanına işlenir (otomatik yedek tablo oluşturulur) ve “Sunucuya Gönder” ile oyuna aktarılır.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Uygula', cancelButtonText: 'Vazgeç' }).then(function (res) { if (res.isConfirmed) run(); });
      } else if (confirm('Toplu güncelleme uygulansın mı?')) run();
    });
  }

  // ------------------------------------------------------------------ bekleyenler + gönder
  function bindPending() {
    $('#btnBekleyenler').on('click', function () {
      call(get('Bekleyenler'), function (r) {
        $('#bekOzet').text(r.toplam + ' canavar bekliyor');
        var h = '';
        (r.veri || []).forEach(function (x) {
          h += '<tr><td style="width:90px"><span class="ep-badge ep-b-vnum">' + x.vnum + '</span></td><td><b>' + esc(x.ad || '?') + '</b>' + (x.yeni ? ' <span class="ep-badge ep-b-pend">yeni</span>' : '') +
            '<div class="ep-ivnum">' + esc((x.alanlar || []).join(', ')) + '</div></td><td class="text-end"><span class="ep-rowbtn bek-edit" data-v="' + x.vnum + '" title="Düzenle">✎</span></td></tr>';
        });
        $('#bekBody').html(h || '<tr><td class="ep-empty">Bekleyen değişiklik yok.</td></tr>');
        showModal('#bekModal');
      });
    });
    $('#bekBody').on('click', '.bek-edit', function () { var v = $(this).data('v'); hideModal('#bekModal'); setTimeout(function () { openEdit(v); }, 350); });
    $('#bekTemizle').on('click', function () {
      function run() { call(post('BekleyenTemizle', {}), function (r) { ok(r.msg); setPending(r.bekleyen); hideModal('#bekModal'); load(); }); }
      if (window.Swal) Swal.fire({ title: 'Bekleyenler temizlensin mi?', text: 'Bu canavarlar sunucuya GÖNDERİLMEYECEK. Veritabanındaki değerler değişmez; sonraki RELOAD’da txt değerleri geri yazılabilir.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Temizle', cancelButtonText: 'Vazgeç' }).then(function (res) { if (res.isConfirmed) run(); });
      else if (confirm('Bekleyenler temizlensin mi?')) run();
    });
    $('.SunucuyaGonder').on('submit', function (e) {
      e.preventDefault();
      busy(true);
      post('SunucuyaGonder', {}).done(function (r) {
        if (r.ok === false && !r.msg) { bad(r.error || 'Gönderilemedi'); return; }
        var skipped = r.atlanan ? Object.keys(r.atlanan) : [];
        var html = '<div style="text-align:left">' + esc(r.msg || r.error || '');
        if (r.yedek) html += '<hr><small>Yedek: ' + esc(r.yedek) + '</small>';
        html += '</div>';
        if (window.Swal) Swal.fire({ icon: r.ok ? (skipped.length ? 'warning' : 'success') : 'error', title: r.ok ? 'Sunucuya gönderildi' : 'Gönderilemedi', html: html });
        else (r.ok ? ok : bad)(r.msg);
        setPending(r.bekleyen); load();
      }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
    });
  }

  // ------------------------------------------------------------------ drop sekmeleri (drop_default / level / kill)
  function dtOpts(path, vnum) {
    return { pagingType: 'full_numbers', processing: true, serverSide: true, dom: '', sPaginationType: 'simple', language: { url: BASE + '/assets/js/tr.json' }, searching: false, ajax: { url: BASE + '/Canavar/' + path + '/' + vnum, type: 'POST' } };
  }
  function initDropTable(id) {
    var vnum = parseInt($('.Duzenle [name="vnum"]').val(), 10);
    if (!(vnum > 0)) return;
    if (id === 'drop') { if (dtDrop) dtDrop.destroy(); dtDrop = $('#drop-datatable').DataTable(dtOpts('Droplar', vnum)); }
    if (id === 'drop_level') { if (dtLevel) dtLevel.destroy(); dtLevel = $('#drop-level-datatable').DataTable(dtOpts('DropLevel', vnum)); }
    if (id === 'drop_kill') { if (dtKill) dtKill.destroy(); dtKill = $('#drop-kill-datatable').DataTable(dtOpts('DropKill', vnum)); }
  }
  function ajaxPost(path, data, onOk) {
    $.ajax({ type: 'post', url: BASE + '/Canavar/' + path, data: data, dataType: 'json', beforeSend: function () { busy(true); }, complete: function () { busy(false); } })
      .done(function (r) { if (r.error) bad(r.error); else { ok(r.success); onOk && onOk(r); } })
      .fail(function (x) { bad(failMsg(x)); });
  }
  function v(sel) { return $(sel).val(); }
  function bindDrop() {
    $('.Esyalar').each(function () {
      $(this).select2({ dropdownParent: $('#duzenle'), ajax: { url: BASE + '/Esya/Esyalar', dataType: 'json', delay: 250, processResults: function (d) { return { results: d }; }, cache: true } });
    });
    $('.DropEkleButton').on('click', function () {
      ajaxPost('DropEkle', { vnum: v('.Duzenle [name="vnum"]'), item_vnum: v('.Duzenle [name="item_vnum"]'), count: v('.Duzenle [name="count"]'), prob: v('.Duzenle [name="prob"]') }, function () { dtDrop && dtDrop.ajax.reload(); });
    });
    $(document).on('click', '[data-bs-target="#dropDuzenle"]', function () {
      var $t = $(this);
      $('#dropDuzenle [name="locale_name"]').val($t.data('locale_name')); $('#dropDuzenle [name="newCount"]').val($t.data('count')); $('#dropDuzenle [name="newProb"]').val($t.data('prob'));
      $('#dropDuzenle [name="drop_item_vnum"]').val($t.data('item_vnum')); $('#dropDuzenle [name="drop_count"]').val($t.data('count')); $('#dropDuzenle [name="drop_prob"]').val($t.data('prob')); $('#dropDuzenle [name="drop_mob_vnum"]').val($t.data('mob_vnum'));
    });
    $('.DropGuncelleButon').on('click', function () {
      var m = '#dropDuzenle ';
      ajaxPost('DropGuncelle', { drop_mob_vnum: v(m + '[name="drop_mob_vnum"]'), drop_item_vnum: v(m + '[name="drop_item_vnum"]'), drop_count: v(m + '[name="drop_count"]'), drop_prob: v(m + '[name="drop_prob"]'), newCount: v(m + '[name="newCount"]'), newProb: v(m + '[name="newProb"]') }, function () { dtDrop && dtDrop.ajax.reload(); hideModal('#dropDuzenle'); });
    });
    $(document).on('click', '.dropSil', function (e) {
      e.preventDefault(); var $t = $(this);
      ajaxPost('DropSil', { mob_vnum: $t.data('mob_vnum'), item_vnum: $t.data('item_vnum'), count: $t.data('count'), prob: $t.data('prob') }, function () { dtDrop && dtDrop.ajax.reload(); });
    });

    $('.DropLevelEkleButton').on('click', function () {
      var f = '.Duzenle ';
      ajaxPost('DropLevelEkle', { level_group_id: v(f + '[name="level_group_id"]'), level_start: v(f + '[name="level_start"]'), level_end: v(f + '[name="level_end"]'), level_item_vnum: v(f + '[name="level_item_vnum"]'), level_count: v(f + '[name="level_count"]'), level_prob: v(f + '[name="level_prob"]'), vnum: v(f + '[name="vnum"]') }, function () { dtLevel && dtLevel.ajax.reload(); });
    });
    $(document).on('click', '[data-bs-target="#dropLevelDuzenle"]', function () {
      var $t = $(this), m = '#dropLevelDuzenle ';
      $(m + '[name="level_start"]').val($t.data('level_start')); $(m + '[name="level_end"]').val($t.data('level_end')); $(m + '[name="locale_name"]').val($t.data('locale_name'));
      $(m + '[name="levelNewCount"]').val($t.data('count')); $(m + '[name="levelNewProb"]').val($t.data('prob'));
      $(m + '[name="drop_level_item_vnum"]').val($t.data('item_vnum')); $(m + '[name="drop_level_count"]').val($t.data('count')); $(m + '[name="drop_level_prob"]').val($t.data('prob')); $(m + '[name="drop_level_group_id"]').val($t.data('group_id'));
    });
    $('.DropLevelGuncelleButon').on('click', function () {
      var m = '#dropLevelDuzenle ';
      ajaxPost('DropLevelGuncelle', { drop_level_item_vnum: v(m + '[name="drop_level_item_vnum"]'), drop_level_count: v(m + '[name="drop_level_count"]'), drop_level_prob: v(m + '[name="drop_level_prob"]'), drop_level_group_id: v(m + '[name="drop_level_group_id"]'), levelNewCount: v(m + '[name="levelNewCount"]'), levelNewProb: v(m + '[name="levelNewProb"]') }, function () { dtLevel && dtLevel.ajax.reload(); hideModal('#dropLevelDuzenle'); });
    });
    $(document).on('click', '.dropLevelSil', function (e) {
      e.preventDefault(); var $t = $(this);
      ajaxPost('DropLevelSil', { group_id: $t.data('group_id'), item_vnum: $t.data('item_vnum'), count: $t.data('count'), prob: $t.data('prob') }, function () { dtLevel && dtLevel.ajax.reload(); });
    });

    $('.DropKillEkleButton').on('click', function () {
      var f = '.Duzenle ';
      ajaxPost('DropKillEkle', { kill_group_id: v(f + '[name="kill_group_id"]'), kill_kill_per_drop: v(f + '[name="kill_kill_per_drop"]'), kill_item_vnum: v(f + '[name="kill_item_vnum"]'), kill_count: v(f + '[name="kill_count"]'), kill_part_prob: v(f + '[name="kill_part_prob"]'), vnum: v(f + '[name="vnum"]') }, function () { dtKill && dtKill.ajax.reload(); });
    });
    $(document).on('click', '[data-bs-target="#dropKillDuzenle"]', function () {
      var $t = $(this), m = '#dropKillDuzenle ';
      $(m + '[name="kill_per_drop"]').val($t.data('kill_per_drop')); $(m + '[name="locale_name"]').val($t.data('locale_name'));
      $(m + '[name="killNewCount"]').val($t.data('count')); $(m + '[name="killNewPartProb"]').val($t.data('part_prob'));
      $(m + '[name="drop_kill_item_vnum"]').val($t.data('item_vnum')); $(m + '[name="drop_kill_count"]').val($t.data('count')); $(m + '[name="drop_kill_part_prob"]').val($t.data('part_prob')); $(m + '[name="drop_kill_group_id"]').val($t.data('group_id'));
    });
    $('.DropKillGuncelleButon').on('click', function () {
      var m = '#dropKillDuzenle ';
      ajaxPost('DropKillGuncelle', { drop_kill_item_vnum: v(m + '[name="drop_kill_item_vnum"]'), drop_kill_count: v(m + '[name="drop_kill_count"]'), drop_kill_part_prob: v(m + '[name="drop_kill_part_prob"]'), drop_kill_group_id: v(m + '[name="drop_kill_group_id"]'), killNewCount: v(m + '[name="killNewCount"]'), killNewPartProb: v(m + '[name="killNewPartProb"]') }, function () { dtKill && dtKill.ajax.reload(); hideModal('#dropKillDuzenle'); });
    });
    $(document).on('click', '.dropKillSil', function (e) {
      e.preventDefault(); var $t = $(this);
      ajaxPost('DropKillSil', { group_id: $t.data('group_id'), item_vnum: $t.data('item_vnum'), count: $t.data('count'), part_prob: $t.data('part_prob') }, function () { dtKill && dtKill.ajax.reload(); });
    });
  }

  // ------------------------------------------------------------------ başlat
  $(function () {
    buildFilters(); bindFilters(); load();
    if (!CAN) return;
    buildEditForm(); bindEdit(); bindKopya(); bindToplu(); bindPending(); bindDrop();
    // Ortak Drop / Rank sayfasından kısayol: Canavar/Index?ac=VNUM
    try { var ac = parseInt(new URLSearchParams(window.location.search).get('ac'), 10); if (ac > 0) openEdit(ac); } catch (e) { }
  });
})(jQuery);
