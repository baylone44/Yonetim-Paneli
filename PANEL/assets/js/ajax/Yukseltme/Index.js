/* Yükseltme (Refine) Yönetim Merkezi — Yukseltme/Index
   Tablo: player.refine_proto · eşya bağlantısı: item_proto.refine_set / refined_vnum
   Sunucu: app/Controllers/Yukseltme.php */
(function ($) {
  'use strict';
  var BASE = String($('body').data('url') || '').replace(/\/+$/, '');
  var CSRF = window.YeCSRF || {};
  var CAN = window.YeCan || {};
  var st = { start: 0, len: 24, sort: 'id', dir: 'asc', view: 'kart', total: 0, rows: [] };
  var selected = {};
  var cur = null;              // düzenlenen yükseltme kuralı id (null = yeni)
  var reqId = 0, planReady = false;

  // ------------------------------------------------------------------ yardımcılar
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmt(n) { return Number(n || 0).toLocaleString('tr-TR'); }
  function busy(on) { $('.site_loading')[on ? 'show' : 'hide'](); }
  function ok(m) { if (window.toastr) toastr.success(m); }
  function bad(m) { if (window.toastr) toastr.error(m); else alert(m); }
  function post(path, data) {
    var d = $.extend({}, data || {});
    d[CSRF.name] = CSRF.hash;
    return $.ajax({ type: 'POST', url: BASE + '/Yukseltme/' + path, data: d, dataType: 'json' });
  }
  function get(path, data) { return $.ajax({ type: 'GET', url: BASE + '/Yukseltme/' + path, data: data || {}, dataType: 'json', cache: false }); }
  function failMsg(x) {
    var m = 'Sunucu hatası';
    try { var j = x.responseJSON; if (j && (j.message || j.error)) m = j.message || j.error; } catch (e) { }
    if (x && x.status === 403) m = 'Oturum/CSRF doğrulaması başarısız. Sayfayı yenileyin.';
    return m;
  }
  function showModal(sel) { var el = $(sel)[0]; if (window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(el).show(); else $(el).modal('show'); }
  function hideModal(sel) { var el = $(sel)[0]; if (window.bootstrap && bootstrap.Modal) { var m = bootstrap.Modal.getInstance(el); if (m) m.hide(); } else $(el).modal('hide'); }
  function setPending(n) {
    n = parseInt(n, 10) || 0;
    $('#sBekleyen').text(n);
    var $g = $('#gonderSayi');
    if (n > 0) { $g.text(n).show(); $('#btnGonder').addClass('ye-pulse'); } else { $g.hide(); $('#btnGonder').removeClass('ye-pulse'); }
  }
  function probCls(p) { return p >= 100 ? 'ye-g' : p >= 60 ? 'ye-y' : p >= 30 ? 'ye-o' : 'ye-r'; }
  function ico(url, cls) {
    return '<span class="ye-ico ' + (cls || '') + (url ? '' : ' noimg') + '">' + (url ? '<img src="' + esc(url) + '" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">' : '?') + '</span>';
  }
  function probBar(p) {
    return '<div class="ye-prob ' + probCls(p) + '"><div class="t"><span>' + (p >= 100 ? 'Garanti' : 'Başarı şansı') + '</span><span class="ye-pc">%' + p + '</span></div><div class="ye-bar"><i style="width:' + p + '%"></i></div></div>';
  }
  function matsHtml(mats) {
    if (!mats.length) return '<span class="ye-none">Malzeme gerekmiyor</span>';
    return '<div class="ye-mats">' + mats.map(function (m) {
      return '<div class="ye-mat' + (m.var === false ? ' miss' : '') + '" title="' + m.vnum + '">' + ico(m.ikon, '') +
        '<div><div class="nm">' + esc(m.ad || ('VNUM ' + m.vnum)) + '</div><small>' + m.vnum + '</small></div><span class="ye-qty">x' + m.adet + '</span></div>';
    }).join('') + '</div>';
  }
  function transHtml(o) {
    var to = o.to > 0 ? ico(o.toIkon) + '<span>' + esc(o.toAd || ('VNUM ' + o.to)) + '</span>' : '<span class="ye-none">son seviye</span>';
    return '<div class="ye-trans"><div class="ye-it" title="' + o.vnum + '">' + ico(o.ikon) + '<span>' + esc(o.ad || ('VNUM ' + o.vnum)) + '</span></div><span class="ye-arrow">→</span><div class="ye-it" title="' + o.to + '">' + to + '</div></div>';
  }
  function kulHtml(k, id) {
    var h = '<div class="ye-sect">Bu yükseltme kuralını kullanan eşyalar</div>';
    if (!k.n) return h + '<span class="ye-users-btn none">⚠ Kullanan eşya yok</span>';
    h += k.ornek.map(transHtml).join('');
    h += '<span class="ye-users-btn act-users" data-id="' + id + '">Kullanan Tüm Eşyalar · ' + fmt(k.n) + '</span>';
    return h;
  }
  var SVG = {
    edit: '<svg viewBox="0 0 24 24"><path d="M9 7h-3a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2v-3"/><path d="M9 15h3l8.5-8.5a1.5 1.5 0 0 0-3-3l-8.5 8.5v3"/></svg>',
    copy: '<svg viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>',
    del: '<svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>'
  };
  function actsHtml(id) {
    var h = '<div class="ye-acts">';
    if (CAN.duzenle) h += '<button type="button" class="ye-ib act-edit" title="Düzenle" data-id="' + id + '">' + SVG.edit + '</button>';
    if (CAN.ekle) h += '<button type="button" class="ye-ib cp act-copy" title="Kopyala (yeni boş ID)" data-id="' + id + '">' + SVG.copy + '</button>';
    if (CAN.sil) h += '<button type="button" class="ye-ib del act-del" title="Sil" data-id="' + id + '">' + SVG.del + '</button>';
    if (!CAN.duzenle) h += '<button type="button" class="ye-ib act-edit" title="Görüntüle" data-id="' + id + '">' + SVG.edit + '</button>';
    return h + '</div>';
  }
  function chk(id) { return CAN.duzenle ? '<input type="checkbox" class="ye-card-chk chkRow" data-id="' + id + '"' + (selected[id] ? ' checked' : '') + '>' : ''; }

  // ------------------------------------------------------------------ liste
  function cardHtml(r) {
    return '<div class="ye-card' + (r.prob >= 100 ? ' hot ' + probCls(r.prob) : '') + '" data-id="' + r.id + '">' +
      '<div class="ye-chead"><div class="ye-id">' + chk(r.id) + '<span>YÜKSELTME KURALI</span>#' + r.id + '</div></div>' +
      '<div class="ye-cbody"><div>' + kulHtml(r.kullanan, r.id) + '</div>' +
      '<div><div class="ye-sect">İstenen malzemeler</div>' + matsHtml(r.mats) + '</div></div>' +
      '<div class="ye-foot"><div class="ye-yang">' + fmt(r.cost) + '<small>Yang</small></div>' + probBar(r.prob) + actsHtml(r.id) + '</div></div>';
  }
  function rowHtml(r) {
    return '<tr data-id="' + r.id + '"><td>' + chk(r.id) + '<b class="ye-id">#' + r.id + '</b></td>' +
      '<td class="ye-t-kul">' + (r.kullanan.n ? r.kullanan.ornek.slice(0, 1).map(transHtml).join('') + '<span class="ye-users-btn act-users" data-id="' + r.id + '">' + fmt(r.kullanan.n) + ' eşya</span>' : '<span class="ye-users-btn none">⚠ Kullanan yok</span>') + '</td>' +
      '<td>' + matsHtml(r.mats) + '</td>' +
      '<td class="text-end"><span class="ye-yang">' + fmt(r.cost) + '</span></td>' +
      '<td>' + probBar(r.prob) + '</td><td class="text-end">' + actsHtml(r.id) + '</td></tr>';
  }
  function renderList() {
    var $l = $('#yeList');
    if (!st.rows.length) { $l.html('<div class="ep-card"><div class="ye-empty">Filtrelere uyan yükseltme kuralı bulunamadı.</div></div>'); }
    else if (st.view === 'kart') { $l.html('<div class="ye-grid">' + st.rows.map(cardHtml).join('') + '</div>'); }
    else {
      $l.html('<div class="ep-card ep-tablecard"><div class="table-responsive"><table class="table ep-table ye-tbl"><thead><tr><th>ID</th><th>Kullanan eşya</th><th>Malzemeler</th><th class="text-end">Yang</th><th style="min-width:150px">Başarı şansı</th><th class="text-end">İşlem</th></tr></thead><tbody>' + st.rows.map(rowHtml).join('') + '</tbody></table></div></div>');
    }
    $('#mToplam').text(fmt(st.total));
    var from = st.total ? st.start + 1 : 0, to = Math.min(st.total, st.start + st.len);
    $('#pInfo').text(fmt(from) + ' – ' + fmt(to) + ' / ' + fmt(st.total));
    renderPager(); refreshSel();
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
  function refreshSel() {
    var n = Object.keys(selected).length;
    $('#mSecili').toggle(n > 0).text(n + ' seçili · temizle');
    $('#tSeciliSayi').text('(' + n + ')');
  }
  function filterParams() {
    return { q: $('#fQ').val().trim(), mat: $('#fMat').val().trim(), idMin: $('#fIdMin').val(), idMax: $('#fIdMax').val(), probMin: $('#fPMin').val(), probMax: $('#fPMax').val(), kul: $('#fKul').val() };
  }
  function load() {
    var my = ++reqId;
    var p = $.extend({ start: st.start, len: st.len, sort: st.sort, dir: st.dir }, filterParams());
    $('#yeList').css('opacity', .55);
    get('Liste', p).done(function (r) {
      if (my !== reqId) return;
      if (r.ok === false) { bad(r.error); return; }
      st.total = r.total; st.rows = r.veri; setPending(r.bekleyen); renderList();
    }).fail(function (x) { $('#yeList').html('<div class="ep-card"><div class="ye-empty">' + esc(failMsg(x)) + '</div></div>'); })
      .always(function () { if (my === reqId) $('#yeList').css('opacity', 1); });
  }
  function resetPage() { st.start = 0; load(); }
  function loadOzet() {
    get('Ozet').done(function (r) {
      if (!r.ok) return;
      $('#sToplam').text(fmt(r.toplam)); $('#sAralik').text(r.toplam ? r.min + ' – ' + r.max : '—'); $('#sYetim').text(fmt(r.yetim));
      $('#sYetimBox').toggleClass('warn', r.yetim > 0); setPending(r.bekleyen);
    });
  }
  function afterWrite(r) { if (r && r.bekleyen != null) setPending(r.bekleyen); loadOzet(); load(); }

  // ------------------------------------------------------------------ eşya seçici (slot)
  function slotHtml(i) {
    return '<div class="ye-slot" data-i="' + i + '"><div class="lbl">Eşya ' + (i + 1) + '</div>' +
      '<span class="ye-ico noimg big s-ico">?</span>' +
      '<div class="ye-sp"><input type="hidden" name="vnum' + i + '" value="0"><input type="text" class="form-control ye-sq" placeholder="Eşya adı veya VNUM ile ara…" autocomplete="off">' +
      '<button type="button" class="ye-clear" title="Temizle">×</button><div class="ye-res" style="display:none"></div></div>' +
      '<input type="number" name="count' + i + '" class="form-control" min="0" max="32767" value="0" title="Adet"></div>';
  }
  function slotSet($s, vnum, ad, ikon, adet) {
    $s.find('[name^=vnum]').val(vnum || 0);
    $s.data('label', vnum ? vnum + ' — ' + ad : '');
    $s.find('.ye-sq').val($s.data('label'));
    var $i = $s.find('.s-ico');
    $i.toggleClass('noimg', !ikon).html(ikon ? '<img src="' + esc(ikon) + '" alt="">' : '?');
    var $c = $s.find('[name^=count]');
    if (adet != null) $c.val(adet);
    else if (!vnum) $c.val(0); else if (!parseInt($c.val(), 10)) $c.val(1);
    $s.find('.ye-res').hide();
  }
  var searchT = null;
  function bindSlots() {
    var $w = $('#slots, #baglaSlots');
    $w.on('input', '.ye-sq', function () {
      var $s = $(this).closest('.ye-slot'), q = this.value.trim();
      clearTimeout(searchT);
      var $r = $s.find('.ye-res');
      if (q === '') { $r.hide(); return; }
      searchT = setTimeout(function () {
        get('EsyaAra', { q: q }).done(function (r) {
          var h = (r.veri || []).map(function (e) {
            return '<div class="r" data-v="' + e.vnum + '" data-ad="' + esc(e.ad) + '" data-ik="' + esc(e.ikon) + '">' + ico(e.ikon) + '<span>' + esc(e.ad) + '</span><small>' + e.vnum + '</small></div>';
          }).join('') || '<div class="nn">Eşya bulunamadı</div>';
          $r.html(h).show();
        });
      }, 220);
    });
    $w.on('focus', '.ye-sq', function () { this.select(); });
    $w.on('blur', '.ye-sq', function () {
      var $s = $(this).closest('.ye-slot'), me = this;
      setTimeout(function () { $s.find('.ye-res').hide(); me.value = $s.data('label') || ''; }, 180);
    });
    $w.on('keydown', '.ye-sq', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); $(this).closest('.ye-slot').find('.ye-res .r').first().trigger('mousedown'); }
    });
    $w.on('mousedown', '.ye-res .r', function (e) {
      e.preventDefault();
      var $e = $(this);
      slotSet($e.closest('.ye-slot'), parseInt($e.data('v'), 10), String($e.data('ad')), String($e.data('ik')));
    });
    $w.on('click', '.ye-clear', function () { slotSet($(this).closest('.ye-slot'), 0, '', ''); });
  }

  // ------------------------------------------------------------------ modal
  function setProb(p) {
    p = Math.max(0, Math.min(100, parseInt(p, 10) || 0));
    $('#fProb').val(p); $('#probRange').val(p); $('#probBig').text('%' + p);
    $('#probBar').css('width', p + '%');
    $('#probBox').removeClass('ye-g ye-y ye-o ye-r').addClass(probCls(p));
  }
  function costHint() { var v = parseInt($('#fCost').val(), 10) || 0; $('#costHint').text(v ? fmt(v) + ' Yang' : 'Ücretsiz'); }
  function activateTab(id) {
    $('#receteModal .ep-tabs .nav-link').removeClass('active').filter('[data-ep-tab=' + id + ']').addClass('active');
    $('#receteModal .ep-pane').removeClass('active').filter('#' + id).addClass('active');
  }
  function fillModal(rc) {
    activateTab('tGenel');
    $('#slots').html([0, 1, 2, 3, 4].map(slotHtml).join(''));
    var isNew = !rc;
    cur = isNew ? null : rc.id;
    $('#fId').val(isNew ? '' : rc.id).prop('readonly', !isNew);
    $('#idHint').text(isNew ? 'Boş bırakırsanız en büyük ID + 1 verilir.' : 'Mevcut yükseltme kuralının ID’si değiştirilemez.');
    $('#mBaslik').text(isNew ? 'Yeni Yükseltme Kuralı' : 'Yükseltme Kuralı #' + rc.id);
    $('#mId').text(isNew ? 'YENİ' : 'ID ' + rc.id);
    $('#mKopyala').toggle(!isNew && !!CAN.ekle);
    $('#mKaydet').toggle(isNew ? !!CAN.ekle : !!CAN.duzenle);
    $('#fCost').val(isNew ? 0 : rc.cost); costHint();
    setProb(isNew ? 100 : rc.prob);
    $('#mIkon').html('<span>⚒</span>'); $('#mKul').hide();
    $('#tKulSayi').text(0); $('#kulList').empty();
    $('#kulNot').text(isNew ? 'Yeni yükseltme kuralı kaydedildikten sonra, eşyaların item_proto.refine_set alanına bu ID yazılarak bağlanır (Eşya Yönetimi).' : '');
    if (!isNew) {
      rc.slots.forEach(function (s, i) { if (s.vnum) slotSet($('#slots .ye-slot').eq(i), s.vnum, s.ad || ('VNUM ' + s.vnum), s.ikon, s.adet); });
      var k = rc.kullananlar || [];
      $('#tKulSayi').text(rc.kullananToplam);
      if (k.length) { $('#mIkon').html('<img src="' + esc(k[0].ikon) + '" alt="" onerror="this.outerHTML=\'<span>⚒</span>\'">'); }
      $('#mKul').show().text(rc.kullananToplam ? rc.kullananToplam + ' eşya kullanıyor' : 'Kullanan eşya yok');
      $('#kulNot').html(rc.kullananToplam
        ? 'Bu yükseltme kuralı <b>' + fmt(rc.kullananToplam) + '</b> eşyanın <code>refine_set</code> değeri olarak kullanılıyor; değişiklik hepsini etkiler.' + (rc.kullananToplam > k.length ? ' (İlk ' + k.length + ' tanesi listeleniyor)' : '')
        : 'Hiçbir eşya bu yükseltme kuralını kullanmıyor (<code>item_proto.refine_set</code> = ' + rc.id + ' olan kayıt yok).');
      $('#kulList').html(k.map(function (o) {
        return CAN.duzenle ? '<div class="d-flex align-items-center gap-2">' + transHtml(o) + '<button type="button" class="ye-ib del act-coz" title="Bağlantıyı kaldır" data-v="' + o.vnum + '">' + SVG.del + '</button></div>' : transHtml(o);
      }).join(''));
    }
    $('#bagla').toggle(!isNew);
    $('#baglaSlots').html([['kaynak', 'Kaynak eşya (ör. +9)'], ['hedef', 'Dönüşeceği eşya (ör. yeni +0)']].map(function (x) {
      return '<div class="ye-slot" data-k="' + x[0] + '"><div class="lbl">' + x[1] + '</div><span class="ye-ico noimg big s-ico">?</span>' +
        '<div class="ye-sp"><input type="hidden" name="vnum_' + x[0] + '" value="0"><input type="text" class="form-control ye-sq" placeholder="Eşya adı veya VNUM ile ara…" autocomplete="off">' +
        '<button type="button" class="ye-clear" title="Temizle">×</button><div class="ye-res" style="display:none"></div></div></div>';
    }).join(''));
    showModal('#receteModal');
  }
  function openEdit(id) {
    busy(true);
    get('Detay/' + id).done(function (r) {
      if (!r.ok) { bad(r.error); return; }
      fillModal(r.recete);
    }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
  }
  function saveRecipe() {
    var d = { cost: $('#fCost').val(), prob: $('#fProb').val() };
    $('#slots .ye-slot').each(function () {
      var i = $(this).data('i'), v = parseInt($(this).find('[name^=vnum]').val(), 10) || 0;
      d['vnum' + i] = v; d['count' + i] = v ? $(this).find('[name^=count]').val() : 0;
    });
    var url;
    if (cur) { d.id = cur; url = 'Duzenle'; } else { d.id = $('#fId').val(); url = 'Ekle'; }
    busy(true);
    post(url, d).done(function (r) {
      if (!r.ok) { bad(r.error || 'Kaydedilemedi'); return; }
      ok(r.msg || 'Kaydedildi'); hideModal('#receteModal'); afterWrite(r);
    }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
  }
  function copyRecipe(id, thenEdit) {
    busy(true);
    post('Kopyala', { id: id }).done(function (r) {
      if (!r.ok) { bad(r.error || 'Kopyalanamadı'); return; }
      ok(r.msg); hideModal('#receteModal'); afterWrite(r);
      if (thenEdit) setTimeout(function () { openEdit(r.id); }, 350);
    }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
  }
  function deleteRecipe(id, kullanan, force) {
    var txt = kullanan ? '<b>' + fmt(kullanan) + '</b> eşya bu yükseltme kuralını kullanıyor. Silinirse bu eşyalar yükseltilemez!' : 'Bu işlem geri alınamaz.';
    var run = function () {
      post('Sil', { id: id, force: force ? 1 : 0 }).done(function (r) {
        if (r.ok) { ok(r.msg); afterWrite(r); return; }
        if (r.kullanan) { deleteRecipe(id, r.kullanan, true); return; }
        bad(r.error);
      }).fail(function (x) { bad(failMsg(x)); });
    };
    if (!window.Swal) { if (confirm('#' + id + ' silinsin mi?')) run(); return; }
    Swal.fire({ title: '#' + id + ' yükseltme kuralı silinsin mi?', html: txt, icon: 'warning', showCancelButton: true, confirmButtonColor: '#DD6B55', confirmButtonText: 'Evet, sil', cancelButtonText: 'Vazgeç' })
      .then(function (res) { if (res.isConfirmed || res.value) run(); });
  }
  function bagla(kaynak, hedef) {
    var id = cur;
    busy(true);
    post('Bagla', { id: id, kaynak: kaynak, hedef: hedef }).done(function (r) {
      if (!r.ok) { bad(r.error || 'Kaydedilemedi'); return; }
      ok(r.msg); hideModal('#receteModal'); afterWrite(r);
    }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
  }
  function showUsers(id) { openEdit(id); setTimeout(function () { activateTab('tKul'); }, 400); }

  // ------------------------------------------------------------------ toplu sihirbaz
  function wizData() {
    return {
      kapsam: $('input[name=tKapsam]:checked').val(), idMin: $('#tIdMin').val(), idMax: $('#tIdMax').val(), q: $('#tQ').val().trim(),
      ids: Object.keys(selected).join(','),
      probMod: $('#tProbMod').val(), probVal: $('#tProbVal').val(), costMod: $('#tCostMod').val(), costVal: $('#tCostVal').val()
    };
  }
  function delta(a, b, pre) { pre = pre || ''; return a === b ? '<span>' + pre + fmt(b) + '</span>' : '<span class="' + (b > a ? 'ye-up' : 'ye-dn') + '">' + pre + fmt(b) + '</span>'; }
  function wizPreview() {
    planReady = false; $('#tUygula').prop('disabled', true);
    busy(true);
    post('TopluOnizle', wizData()).done(function (r) {
      if (!r.ok) { bad(r.error); $('#tOnizleme').empty(); return; }
      var h = '<div class="ep-note">Kapsamda <b>' + fmt(r.toplam) + '</b> yükseltme kuralı var; <b>' + fmt(r.degisen) + '</b> tanesi değişecek' + (r.degisen > 400 ? ' (ilk 400 satır gösteriliyor)' : '') + '.</div>';
      h += '<div class="ye-prev"><table><thead><tr><th>ID</th><th>Şans (eski → yeni)</th><th>Yang (eski → yeni)</th></tr></thead><tbody>' +
        r.satirlar.map(function (s) { return '<tr><td>#' + s.id + '</td><td>%' + s.prob + ' → ' + delta(s.prob, s.probYeni, '%') + '</td><td>' + fmt(s.cost) + ' → ' + delta(s.cost, s.costYeni) + '</td></tr>'; }).join('') +
        '</tbody></table></div>';
      $('#tOnizleme').html(h);
      if (r.degisen > 0) { planReady = true; $('#tUygula').prop('disabled', false); }
    }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
  }
  function wizApply() {
    var run = function () {
      busy(true);
      post('TopluUygula', wizData()).done(function (r) {
        if (!r.ok) { bad(r.error); return; }
        ok(r.msg); hideModal('#topluModal'); afterWrite(r);
      }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
    };
    if (!window.Swal) { if (confirm('Toplu güncelleme uygulansın mı?')) run(); return; }
    Swal.fire({ title: 'Toplu güncelleme uygulansın mı?', text: 'Önce refine_proto tablosunun yedeği alınır, sonra değişiklikler veritabanına işlenir. Oyuna yansıması için “Sunucuya Gönder” gerekir.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Uygula', cancelButtonText: 'Vazgeç' })
      .then(function (res) { if (res.isConfirmed || res.value) run(); });
  }

  // ------------------------------------------------------------------ sunucuya gönder
  function sendServer() {
    var $b = $('#btnGonder');
    busy(true); $b.prop('disabled', true);
    post('SunucuyaGonder', {}).done(function (r) {
      setPending(r.bekleyen);
      var chips = '';
      (r.done || []).forEach(function (p) { chips += '<span class="ok">✔ ' + p + '</span>'; });
      (r.failed || []).forEach(function (p) { chips += '<span class="no">✖ ' + p + '</span>'; });
      var html = esc(r.msg || '') + (chips ? '<div class="ye-portchips" style="justify-content:center">' + chips + '</div>' : '');
      if (window.Swal) Swal.fire({ icon: r.ok ? ((r.failed || []).length ? 'warning' : 'success') : 'error', title: r.ok ? 'RELOAD gönderildi' : 'Gönderilemedi', html: html });
      else (r.ok ? ok : bad)(r.msg);
    }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); $b.prop('disabled', false); });
  }

  // ------------------------------------------------------------------ olaylar
  function bind() {
    var t = null;
    $('#fQ,#fMat,#fIdMin,#fIdMax,#fPMin,#fPMax').on('input', function () { clearTimeout(t); t = setTimeout(resetPage, 350); });
    $('#fKul').on('change', resetPage);
    $('#fSort').on('change', function () { var p = this.value.split(':'); st.sort = p[0]; st.dir = p[1]; resetPage(); });
    $('#fLen').on('change', function () { st.len = parseInt(this.value, 10) || 24; resetPage(); });
    $('#fReset').on('click', function () { $('#fQ,#fMat,#fIdMin,#fIdMax,#fPMin,#fPMax').val(''); $('#fKul').val(''); resetPage(); });
    $('#viewSeg').on('click', 'button', function () {
      st.view = $(this).data('v');
      try { localStorage.setItem('yeView', st.view); } catch (e) { }
      $('#viewSeg button').removeClass('on').filter(this).addClass('on'); renderList();
    });
    $('#pBtns').on('click', 'button[data-p]', function () { var p = parseInt($(this).data('p'), 10); st.start = (p - 1) * st.len; load(); $('html,body').animate({ scrollTop: $('.ep-filters').offset().top - 80 }, 150); });
    var $l = $('#yeList');
    $l.on('click', '.act-edit', function () { openEdit($(this).data('id')); });
    $l.on('click', '.act-users', function () { showUsers($(this).data('id')); });
    $l.on('click', '.act-copy', function () {
      var id = $(this).data('id');
      var run = function () { copyRecipe(id, true); };
      if (!window.Swal) { run(); return; }
      Swal.fire({ title: '#' + id + ' kopyalansın mı?', text: 'Aynı içerikle yeni bir boş ID oluşturulur.', icon: 'question', showCancelButton: true, confirmButtonText: 'Kopyala', cancelButtonText: 'Vazgeç' }).then(function (res) { if (res.isConfirmed || res.value) run(); });
    });
    $l.on('click', '.act-del', function () {
      var id = $(this).data('id'), r = st.rows.filter(function (x) { return x.id === id; })[0];
      deleteRecipe(id, r ? r.kullanan.n : 0, false);
    });
    $l.on('change', '.chkRow', function () { var id = $(this).data('id'); if (this.checked) selected[id] = true; else delete selected[id]; refreshSel(); });
    $('#mSecili').on('click', function () { selected = {}; $('.chkRow').prop('checked', false); refreshSel(); });

    $('#btnYeni').on('click', function () { fillModal(null); });
    $('#btnGonder').on('click', sendServer);
    $('#receteModal .ep-tabs').on('click', '.nav-link', function (e) { e.preventDefault(); activateTab($(this).data('ep-tab')); });
    $('#receteForm').on('submit', function (e) { e.preventDefault(); saveRecipe(); });
    $('#mKopyala').on('click', function () { if (cur) copyRecipe(cur, true); });
    $('#fProb').on('input', function () { setProb(this.value); });
    $('#probRange').on('input', function () { setProb(this.value); });
    $('#fCost').on('input', costHint);
    bindSlots();
    $('#btnBagla').on('click', function () {
      var k = parseInt($('[name=vnum_kaynak]').val(), 10) || 0, h = parseInt($('[name=vnum_hedef]').val(), 10) || 0;
      if (!cur || !k || !h) { bad('Kaynak ve hedef eşyayı listeden seçin.'); return; }
      bagla(k, h);
    });
    $('#kulList').on('click', '.act-coz', function () {
      var v = $(this).data('v');
      if (confirm(v + ' numaralı eşyanın yükseltme bağlantısı kaldırılsın mı?')) bagla(v, 0);
    });

    $('#btnToplu').on('click', function () { $('#tOnizleme').empty(); planReady = false; $('#tUygula').prop('disabled', true); refreshSel(); showModal('#topluModal'); });
    $('#tOnizle').on('click', wizPreview);
    $('#tUygula').on('click', function () { if (planReady) wizApply(); });
    // girdiler değişince önizleme geçersiz
    $('#topluModal').on('input change', 'input,select', function () { planReady = false; $('#tUygula').prop('disabled', true); });
  }

  $(function () {
    try { var v = localStorage.getItem('yeView'); if (v === 'tablo') { st.view = 'tablo'; $('#viewSeg button').removeClass('on').filter('[data-v=tablo]').addClass('on'); } } catch (e) { }
    bind(); loadOzet(); load();
  });
})(jQuery);
