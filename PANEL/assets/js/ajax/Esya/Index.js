/* Eşya Yönetim Merkezi — Esya/Index
   Sunucu: item_proto.txt + item_names.txt (TXT_STARTUP=1). Bkz. app/Controllers/Esya.php */
(function ($) {
  'use strict';
  var BASE = String($('body').data('url') || '').replace(/\/+$/, '');
  var M = window.EsyaMaps || {};
  var CSRF = window.EsyaCSRF || {};
  var CAN = !!(window.EsyaCan && window.EsyaCan.edit);

  var st = { start: 0, len: 25, sort: 'vnum', dir: 'asc', q: '', tur: '', lvmin: '', lvmax: '', bekleyen: 0, total: 0, rows: [] };
  var selected = {};            // vnum -> true
  var cur = null;               // düzenlenen eşya (Detay yanıtı)
  var setState = null;          // set görünümü
  var kopyaMode = 'tek';
  var dropTable = null;

  // ------------------------------------------------------------------ yardımcılar
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmt(n) { return Number(n || 0).toLocaleString('tr-TR'); }
  function busy(on) { $('.site_loading')[on ? 'show' : 'hide'](); }
  function ok(msg) { if (window.toastr) toastr.success(msg); }
  function bad(msg) { if (window.toastr) toastr.error(msg); else alert(msg); }

  function post(path, data) {
    var d = $.extend({}, data || {});
    d[CSRF.name] = CSRF.hash;
    return $.ajax({ type: 'POST', url: BASE + '/Esya/' + path, data: d, dataType: 'json' });
  }
  function get(path, data) {
    return $.ajax({ type: 'GET', url: BASE + '/Esya/' + path, data: data || {}, dataType: 'json', cache: false });
  }
  function failMsg(xhr) {
    var m = 'Sunucu hatası';
    try { var j = xhr.responseJSON; if (j && (j.message || j.error)) m = j.message || j.error; } catch (e) { }
    if (xhr && xhr.status === 403) m = 'Oturum/CSRF doğrulaması başarısız. Sayfayı yenileyin.';
    return m;
  }
  // tüm uçlar {ok:false,error} döner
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

  // ------------------------------------------------------------------ tür / rozet
  function typeInfo(t, a) {
    var map = M.types || {};
    if (t === 1) return ['Silah', 'silah'];
    if (t === 2) return (a === 3 || a === 5 || a === 6) ? ['Takı', 'taki'] : ['Zırh', 'zirh'];
    if (t === 33) return ['Takı', 'taki'];
    if (t === 11 || t === 20 || t === 23 || (t === 3 && a === 4) || (t === 4 && a === 5)) return ['Sandık', 'sandik'];
    if (t === 28) { if (a === 2) return ['Kuşak', 'kemer']; if (a === 4) return ['Binek', 'binek']; return ['Kostüm', 'kostum']; }
    if (t === 34) return ['Kemer', 'kemer'];
    if ((t === 16 || t === 3) && a === 35) return ['Pet', 'pet'];
    if (t === 16 && a === 2) return ['Binek', 'binek'];
    return [map[t] || ('Tür ' + t), 'diger'];
  }
  function subLabel(t, a) {
    var s = (M.subtypes || {})[t];
    return s && s[a] ? s[a] : '';
  }
  function typeBadge(t, a) {
    var i = typeInfo(t, a), sl = subLabel(t, a);
    // Silah • Kılıç, Zırh • Gövde ...
    var txt = i[0];
    if (sl && sl.toLowerCase() !== i[0].toLowerCase()) txt += ' • ' + sl;
    return '<span class="ep-badge ep-t-' + i[1] + '">' + esc(txt) + '</span>';
  }

  // ------------------------------------------------------------------ liste
  function iconHtml(url, cls) {
    return url ? '<div class="ep-icon ' + (cls || '') + '"><img src="' + esc(url) + '" alt="" loading="lazy" onerror="this.parentNode.classList.add(\'noimg\');this.parentNode.textContent=\'yok\'"></div>'
               : '<div class="ep-icon noimg" title="İkon yok">yok</div>';
  }
  function rowHtml(r) {
    var tr = '<tr data-v="' + r.vnum + '">';
    if (CAN) tr += '<td><input type="checkbox" class="chkRow" ' + (selected[r.vnum] ? 'checked' : '') + '></td>';
    tr += '<td><div class="ep-item">' + iconHtml(r.ikon) +
      '<div><div class="ep-iname act-edit">' + esc(r.ad) + (r.bekliyor ? '<span class="ep-pendmark" title="Sunucuya gönderilmeyi bekliyor"></span>' : '') + '</div>' +
      '<div class="ep-ivnum">VNUM ' + r.vnum + '</div></div></div></td>';
    tr += '<td>' + typeBadge(r.tur, r.alt) + '</td>';
    tr += '<td>' + (r.lv > 0 ? '<span class="ep-badge ep-b-lv">Lv ' + r.lv + '</span>' : '<span class="ep-ivnum">—</span>') + '</td>';
    tr += '<td class="text-end"><span class="ep-yang">' + fmt(r.alis) + ' <small>Y</small></span></td>';
    tr += '<td class="text-end"><span class="ep-yang">' + fmt(r.satis) + ' <small>Y</small></span></td>';
    if (r.sonraki) {
      var n = r.sonraki;
      tr += '<td><span class="ep-next ' + (n.var ? '' : 'miss') + '">' + (n.ikon ? '<img src="' + esc(n.ikon) + '" alt="">' : '') +
        '<span>' + (n.var ? esc(n.ad) : n.vnum + ' (bulunamadı)') + '</span></span></td>';
    } else tr += '<td><span class="ep-ivnum">—</span></td>';
    tr += '<td class="text-center">' + (r.istif ? '<span class="ep-yes" title="İstiflenebilir">✔</span>' : '<span class="ep-no" title="İstiflenemez">✖</span>') + '</td>';
    tr += '<td class="text-end" style="white-space:nowrap">';
    if (CAN) {
      tr += '<span class="ep-rowbtn act-edit" title="Düzenle"><svg class="ep-ic" viewBox="0 0 24 24"><path d="M9 7h-3a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2v-3M9 15h3l8.5-8.5a1.5 1.5 0 0 0-3-3L9 12v3"/></svg></span>';
      if (r.sonraki || /\+\d+\s*$/.test(r.ad)) tr += '<span class="ep-rowbtn act-set" title="+0…+9 Set görünümü"><svg class="ep-ic" viewBox="0 0 24 24"><path d="M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5M3 17l9 5 9-5"/></svg></span>';
      tr += '<span class="ep-rowbtn act-copy" title="Kopyala"><svg class="ep-ic" viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg></span>';
    }
    return tr + '</td></tr>';
  }
  function renderList() {
    var $b = $('#epBody');
    if (!st.rows.length) { $b.html('<tr><td colspan="9" class="ep-empty">Bu filtreye uyan eşya bulunamadı.</td></tr>'); }
    else $b.html(st.rows.map(rowHtml).join(''));
    $('#mToplam').text(fmt(st.total));
    var from = st.total ? st.start + 1 : 0, to = Math.min(st.total, st.start + st.len);
    $('#pInfo').text(fmt(from) + ' – ' + fmt(to) + ' / ' + fmt(st.total));
    renderPager();
    refreshSel();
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
  function load() {
    var my = ++reqId;
    var p = { start: st.start, length: st.len, sort: st.sort, dir: st.dir, q: st.q, tur: st.tur, lvmin: st.lvmin, lvmax: st.lvmax, bekleyen: st.bekleyen ? 1 : '' };
    $('#epBody').css('opacity', .55);
    post('Liste', p).done(function (r) {
      if (my !== reqId) return;
      if (r.ok === false) { bad(r.error); return; }
      st.total = r.toplam; st.rows = r.veri; setPending(r.bekleyen); renderList();
    }).fail(function (x) { $('#epBody').html('<tr><td colspan="9" class="ep-empty">' + esc(failMsg(x)) + '</td></tr>'); })
      .always(function () { $('#epBody').css('opacity', 1); });
  }
  function resetPage() { st.start = 0; load(); }

  function refreshSel() {
    var n = Object.keys(selected).length;
    var $s = $('#mSecili');
    if (n) $s.text(n + ' seçili · temizle').show(); else $s.hide();
    var allOn = st.rows.length && st.rows.every(function (r) { return selected[r.vnum]; });
    $('#chkAll').prop('checked', !!allOn);
  }

  // ------------------------------------------------------------------ filtre arayüzü
  function buildFilters() {
    var $sel = $('#fTur'), chips = '<button type="button" class="ep-chip on" data-t="">Tümü</button>';
    $sel.append('<option value="">Tümü</option>');
    (M.groups || []).forEach(function (g) {
      $sel.append('<option value="' + g.key + '">' + esc(g.label) + '</option>');
      chips += '<button type="button" class="ep-chip" data-t="' + g.key + '">' + esc(g.label.replace(/ \(.*\)$/, '')) + '</button>';
    });
    $('#chips').html(chips);
  }
  function setTur(t) {
    st.tur = t; $('#fTur').val(t);
    $('#chips .ep-chip').removeClass('on').filter(function () { return $(this).data('t') === t; }).addClass('on');
    resetPage();
  }
  var qTimer = null;
  function bindFilters() {
    $('#fQ').on('input', function () { var v = $(this).val(); clearTimeout(qTimer); qTimer = setTimeout(function () { st.q = v.trim(); resetPage(); }, 280); });
    $('#fTur').on('change', function () { setTur($(this).val()); });
    $('#chips').on('click', '.ep-chip', function () { setTur(String($(this).data('t'))); });
    $('#fLvMin,#fLvMax').on('input', function () { clearTimeout(qTimer); qTimer = setTimeout(function () { st.lvmin = $('#fLvMin').val(); st.lvmax = $('#fLvMax').val(); resetPage(); }, 350); });
    $('#fSort').on('change', function () { var p = $(this).val().split(':'); st.sort = p[0]; st.dir = p[1]; resetPage(); });
    $('#fLen').on('change', function () { st.len = parseInt($(this).val(), 10); resetPage(); });
    $('#fBekleyen').on('change', function () { st.bekleyen = $(this).is(':checked') ? 1 : 0; resetPage(); });
    $('#fReset').on('click', function () {
      $('#fQ,#fLvMin,#fLvMax').val(''); $('#fSort').val('vnum:asc'); $('#fBekleyen').prop('checked', false);
      st.q = ''; st.lvmin = ''; st.lvmax = ''; st.sort = 'vnum'; st.dir = 'asc'; st.bekleyen = 0; selected = {}; setTur('');
    });
    $('#epTable thead').on('click', 'th.sortable', function () {
      var s = $(this).data('s');
      if (st.sort === s) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = s; st.dir = (s === 'vnum' || s === 'ad') ? 'asc' : 'desc'; }
      resetPage();
    });
    $('#pBtns').on('click', 'button[data-p]', function () { var p = parseInt($(this).data('p'), 10); st.start = (p - 1) * st.len; load(); $('html,body').animate({ scrollTop: $('.ep-filters').offset().top - 80 }, 150); });
    $('#epBody').on('change', '.chkRow', function () {
      var v = $(this).closest('tr').data('v'); if (this.checked) selected[v] = true; else delete selected[v]; refreshSel();
    });
    $('#chkAll').on('change', function () {
      var on = this.checked; st.rows.forEach(function (r) { if (on) selected[r.vnum] = true; else delete selected[r.vnum]; });
      $('#epBody .chkRow').prop('checked', on); refreshSel();
    });
    $('#mSecili').on('click', function () { selected = {}; $('#epBody .chkRow').prop('checked', false); refreshSel(); });
    $('#epBody').on('click', '.act-edit', function () { openEdit($(this).closest('tr').data('v')); });
    $('#epBody').on('click', '.act-set', function () { openSet($(this).closest('tr').data('v')); });
    $('#epBody').on('click', '.act-copy', function () {
      var v = $(this).closest('tr').data('v'), r = st.rows.filter(function (x) { return x.vnum === v; })[0];
      openKopya('tek', v, r ? r.ad : '');
    });
  }

  // ------------------------------------------------------------------ modal yardımcıları
  // panelde Bootstrap global değil, jQuery eklentisi olarak yüklü (tabler.min.js)
  function showModal(id) {
    var el = document.getElementById(id);
    if (window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(el).show(); else $(el).modal('show');
  }
  function hideModal(id) {
    var el = document.getElementById(id);
    if (window.bootstrap && bootstrap.Modal) { var m = bootstrap.Modal.getInstance(el); if (m) m.hide(); } else $(el).modal('hide');
  }
  function initModals() {
    $('.ep-modal').appendTo('body');   // .page-wrapper yığın bağlamından (z-index:1) çıkar → navbar altında kalmasın
    $(document).on('shown.bs.modal', '.ep-modal.ep-top', function () { $('.modal-backdrop').last().addClass('ep-top-bd'); });
  }

  // ------------------------------------------------------------------ düzenle penceresi
  function opt(v, t, sel) { return '<option value="' + v + '"' + (sel ? ' selected' : '') + '>' + esc(t) + '</option>'; }
  function buildEditForm() {
    var $f = $('.Duzenle');
    var h = '';
    $.each(M.types, function (k, v) { h += opt(k, k + ' — ' + v); });
    $f.find('[name=type]').html(h);
    ['limittype0', 'limittype1'].forEach(function (n) {
      var o = ''; $.each(M.limits, function (k, v) { o += opt(k, v); }); $f.find('[name=' + n + ']').html(o);
    });
    // anti
    var am = '', ao = '';
    M.anti.forEach(function (a) {
      var t = '<div class="col-sm-6 col-lg-4"><label class="ep-tick"><input type="checkbox" class="antiBit" data-bit="' + a.bit + '"> ' + esc(a.label) + '</label></div>';
      if (a.main) am += t; else ao += t;
    });
    $('#antiMain').html(am); $('#antiMore').html(ao);
    var fh = '';
    $.each(M.flags, function (b, l) { fh += '<div class="col-12"><label class="ep-tick"><input type="checkbox" class="flagBit" data-bit="' + b + '"> ' + esc(l) + '</label></div>'; });
    $('#flagMain').html(fh).css({ maxHeight: '250px', overflow: 'auto' });
    // efsun satırları
    var ef = '', ao2 = ''; $.each(M.applies, function (k, v) { ao2 += opt(k, v); });
    for (var i = 0; i < 3; i++) {
      ef += '<div class="col-12"><div class="ep-efrow"><div class="ep-efnum">' + (i + 1) + '</div>' +
        '<select name="applytype' + i + '" class="form-select">' + ao2 + '</select>' +
        '<input type="number" name="applyvalue' + i + '" class="form-control ep-efval" placeholder="Değer"></div></div>';
    }
    $('#efsunRows').html(ef);
    // wear
    var wo = opt(0, '0 — Giyilemez / yok');
    $.each(M.wear, function (b, l) { wo += opt(Math.pow(2, b), Math.pow(2, b) + ' — ' + l); });
    $f.find('[name=wearflag]').html(wo);
    // addon
    var ad = ''; $.each(M.addon, function (k, v) { ad += opt(k, v); }); $f.find('[name=addon_type]').html(ad);
  }
  function fillSubtypes(type, val) {
    var s = (M.subtypes || {})[type], h = '';
    if (s) s.forEach(function (l, i) { h += opt(i, i + ' — ' + l); });
    else h = opt(0, '0 — Alt tür yok');
    $('.Duzenle [name=subtype]').html(h).val(String(val || 0));
  }
  function setBits(cls, hiddenName, sumId, val) {
    $('.' + cls).each(function () { var b = parseInt($(this).data('bit'), 10); var on = (val & Math.pow(2, b)) !== 0; $(this).prop('checked', on).closest('.ep-tick').toggleClass('on', on); });
    $('.Duzenle [name=' + hiddenName + ']').val(val); $('#' + sumId).text(val);
  }
  function calcBits(cls, hiddenName, sumId) {
    var v = 0;
    $('.' + cls + ':checked').each(function () { v += Math.pow(2, parseInt($(this).data('bit'), 10)); });
    $('.Duzenle [name=' + hiddenName + ']').val(v); $('#' + sumId).text(v);
  }
  function selectOrAdd($sel, v, label) {
    v = String(v);
    if (!$sel.find('option[value="' + v + '"]').length) $sel.append(opt(v, v + ' — ' + (label || 'Özel değer')));
    $sel.val(v);
  }
  function updateHero() {
    var $f = $('.Duzenle');
    var t = parseInt($f.find('[name=type]').val(), 10) || 0, a = parseInt($f.find('[name=subtype]').val(), 10) || 0;
    var i = typeInfo(t, a), sl = subLabel(t, a);
    $('#hTur').attr('class', 'ep-badge ep-t-' + i[1]).text(i[0] + (sl && sl.toLowerCase() !== i[0].toLowerCase() ? ' • ' + sl : ''));
    $('#hAd').text($f.find('[name=locale_name]').val() || '—');
    var lt = parseInt($f.find('[name=limittype0]').val(), 10), lv = parseInt($f.find('[name=limitvalue0]').val(), 10) || 0;
    var lt1 = parseInt($f.find('[name=limittype1]').val(), 10), lv1 = parseInt($f.find('[name=limitvalue1]').val(), 10) || 0;
    var L = lt === 1 ? lv : (lt1 === 1 ? lv1 : 0);
    if (L > 0) $('#hLv').text('Lv ' + L).show(); else $('#hLv').hide();
  }
  var VALUE_HINTS = {
    1: ['Değer 0', 'Min. Saldırı', 'Maks. Saldırı', 'Büyülü Min. Saldırı', 'Büyülü Maks. Saldırı', 'Değer 5'],
    2: ['Değer 0', 'Değer 1', 'Savunma Değeri', 'Değer 3', 'Değer 4', 'Değer 5']
  };
  function updateValueLabels() {
    var t = parseInt($('.Duzenle [name=type]').val(), 10) || 0, h = VALUE_HINTS[t];
    $('[data-vl]').each(function () { var i = parseInt($(this).data('vl'), 10); $(this).text(h ? h[i] : 'Değer ' + i); });
    $('#valueHint').text(t === 1 ? 'Silah: value3 ve value4 çoğunlukla Min/Maks Büyülü Saldırı, value1/value2 normal saldırı aralığıdır.' : (t === 2 ? 'Zırh: value1/value3 değerleri sunucuya göre savunma ve ek değerler için kullanılır.' : 'Anlamı eşya türüne göre değişir (ör. iksir etkisi, süre, taş tipi).'));
  }
  function fillEdit(r) {
    cur = r;
    var $f = $('.Duzenle');
    $f[0].reset();
    $f.find('[name=vnum]').val(r.vnum);
    $f.find('[name=item_vnum]').val(r.vnum);
    $f.find('[name=locale_name]').val(r.locale_name);
    $f.find('[name=type]').val(String(r.type));
    fillSubtypes(r.type, r.subtype);
    selectOrAdd($f.find('[name=wearflag]'), r.wearflag, 'Birleşik değer');
    selectOrAdd($f.find('[name=addon_type]'), r.addon_type);
    ['limittype0', 'limittype1'].forEach(function (n) { selectOrAdd($f.find('[name=' + n + ']'), r[n]); });
    for (var i = 0; i < 3; i++) selectOrAdd($f.find('[name=applytype' + i + ']'), r['applytype' + i], 'Bilinmeyen bonus');
    ['limitvalue0', 'limitvalue1', 'applyvalue0', 'applyvalue1', 'applyvalue2', 'value0', 'value1', 'value2', 'value3', 'value4', 'value5',
      'gold', 'shop_buy_price', 'refined_vnum', 'refine_set', 'magic_pct', 'socket_pct', 'weight', 'socket0', 'socket1', 'socket2', 'socket3', 'socket4', 'socket5']
      .forEach(function (n) { $f.find('[name=' + n + ']').val(r[n]); });
    setBits('antiBit', 'antiflag', 'antiSum', parseInt(r.antiflag, 10) || 0);
    setBits('flagBit', 'flag', 'flagSum', parseInt(r.flag, 10) || 0);
    // specular
    var $sp = $f.find('[name=specular]');
    $sp.val(r.specular || 0); $('#specVal').text(r.specular || 0);
    if (r.specular_known) { $f.find('[name=specular_orig]').val(r.specular); $sp.prop('disabled', false); $('#specNote').text('txt dosyasındaki gerçek değer okundu.'); }
    else { $f.find('[name=specular_orig]').val(''); $sp.prop('disabled', true); $('#specNote').text('Sunucuya ulaşılamadığı için specular değiştirilemiyor.'); }
    // başlık
    $('#hVnum').text('VNUM ' + r.vnum);
    $('#hIkon').html(r.ikon ? '<img src="' + esc(r.ikon) + '" alt="">' : '<span>?</span>');
    $('#hBekliyor').toggle(!!r.bekliyor);
    updateHero(); updateValueLabels(); refreshNext();
    $('#antiMore').hide(); $('#antiMoreBtn').text('Diğer kısıtlamalar ▾');
    activateTab('tGenel');
    $('#aciklamaStatus').text('').attr('class', 'small'); $('#aciklamaMeta').text('vnum: ' + r.vnum);
  }
  function activateTab(id) {
    $('.ep-tabs .nav-link').removeClass('active').filter('[data-ep-tab=' + id + ']').addClass('active');
    $('.ep-pane').removeClass('active').filter('#' + id).addClass('active');
    if (id === 'tDrop') initDrop();
    if (id === 'tAcik') loadAciklama();
  }
  function openEdit(vnum) {
    call(get('Detay/' + vnum), function (r) { fillEdit(r); showModal('duzenle'); });
  }
  var nextTimer = null;
  function refreshNext() {
    var v = parseInt($('.Duzenle [name=refined_vnum]').val(), 10) || 0, $n = $('#nextPrev');
    if (!v) { $n.html('<span class="ep-ivnum">Sonraki +Basma eşyası yok</span>').removeClass('miss'); return; }
    clearTimeout(nextTimer);
    nextTimer = setTimeout(function () {
      get('Detay/' + v).done(function (r) {
        if (r.ok === false) $n.addClass('miss').html('✖ ' + v + ' numaralı eşya bulunamadı');
        else $n.removeClass('miss').html((r.ikon ? '<img src="' + esc(r.ikon) + '" alt=""> ' : '') + esc(r.locale_name) + ' <span class="ep-ivnum">(' + v + ')</span>');
      });
    }, 250);
  }
  function bindEdit() {
    $('.ep-tabs').on('click', '.nav-link', function (e) { e.preventDefault(); activateTab($(this).data('ep-tab')); });
    $('.Duzenle [name=type]').on('change', function () { fillSubtypes(parseInt($(this).val(), 10), 0); updateHero(); updateValueLabels(); });
    $('.Duzenle [name=subtype],.Duzenle [name=locale_name],.Duzenle [name=limittype0],.Duzenle [name=limitvalue0],.Duzenle [name=limittype1],.Duzenle [name=limitvalue1]').on('input change', updateHero);
    $('.Duzenle [name=refined_vnum]').on('input', refreshNext);
    $(document).on('change', '.antiBit', function () { $(this).closest('.ep-tick').toggleClass('on', this.checked); calcBits('antiBit', 'antiflag', 'antiSum'); });
    $(document).on('change', '.flagBit', function () { $(this).closest('.ep-tick').toggleClass('on', this.checked); calcBits('flagBit', 'flag', 'flagSum'); });
    $('#antiMoreBtn').on('click', function (e) { e.preventDefault(); var $m = $('#antiMore'); $m.slideToggle(120); $(this).text($m.is(':visible') ? 'Diğer kısıtlamalar ▾' : 'Diğer kısıtlamalar ▴'); });
    $('.Duzenle [name=specular]').on('input', function () { $('#specVal').text($(this).val()); });
    $('.Duzenle').on('submit', function (e) {
      e.preventDefault();
      var data = {}; $(this).serializeArray().forEach(function (x) { data[x.name] = x.value; });
      call(post('Duzenle', data), function (r) {
        ok(r.msg); setPending(r.bekleyen); hideModal('duzenle'); load();
      });
    });
    $('#btnKopyaBu').on('click', function () { if (cur) { hideModal('duzenle'); openKopya('tek', cur.vnum, cur.locale_name); } });
    $('#btnSetGor').on('click', function () { if (cur) { var v = cur.vnum; hideModal('duzenle'); setTimeout(function () { openSet(v); }, 250); } });
    $('#duzenle').on('hidden.bs.modal', function () { if (dropTable) { dropTable.destroy(); dropTable = null; } });
  }

  // ------------------------------------------------------------------ drop sekmesi (eski uçlar)
  function initDrop() {
    var vnum = $('.Duzenle [name=vnum]').val();
    if (dropTable) { dropTable.destroy(); dropTable = null; }
    if (!(vnum > 0)) return;
    dropTable = $('#drop-datatable').DataTable({
      pagingType: 'full_numbers', processing: true, serverSide: true, dom: '', searching: false,
      language: { url: BASE + '/assets/js/tr.json' },
      ajax: { url: BASE + '/Esya/Droplar/' + vnum, type: 'POST' }
    });
  }
  function bindDrop() {
    $('.Canavarlar').select2({
      dropdownParent: $('#duzenle'),
      ajax: { url: BASE + '/Canavar/Canavarlar', dataType: 'json', delay: 250, processResults: function (d) { return { results: d }; }, cache: true }
    });
    function legacy(path, data, after) {
      busy(true);
      $.ajax({ type: 'post', url: BASE + '/Esya/' + path, data: data, dataType: 'json' }).done(function (r) {
        if (r.error) bad(r.error); else { ok(r.success); after && after(); }
      }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
    }
    $('.DropEkleButton').on('click', function () {
      legacy('DropEkle', { mob_vnum: $('#duzenle [name=mob_vnum]').val(), item_vnum: $('#duzenle [name=item_vnum]').val(), count: $('#duzenle [name=count]').val(), prob: $('#duzenle [name=prob]').val() }, function () { dropTable && dropTable.ajax.reload(); });
    });
    $(document).on('click', '[data-bs-target="#dropDuzenle"]', function (e) {
      var $b = $(this), $m = $('#dropDuzenle');
      $m.find('[name=locale_name]').val($b.data('locale_name')); $m.find('[name=newCount]').val($b.data('count')); $m.find('[name=newProb]').val($b.data('prob'));
      $m.find('[name=drop_item_vnum]').val($b.data('item_vnum')); $m.find('[name=drop_count]').val($b.data('count'));
      $m.find('[name=drop_prob]').val($b.data('prob')); $m.find('[name=drop_mob_vnum]').val($b.data('mob_vnum'));
      e.preventDefault(); e.stopPropagation(); showModal('dropDuzenle');
    });
    $('.DropGuncelleButon').on('click', function () {
      var $m = $('#dropDuzenle');
      legacy('DropGuncelle', { drop_mob_vnum: $m.find('[name=drop_mob_vnum]').val(), drop_item_vnum: $m.find('[name=drop_item_vnum]').val(), drop_count: $m.find('[name=drop_count]').val(), drop_prob: $m.find('[name=drop_prob]').val(), newCount: $m.find('[name=newCount]').val(), newProb: $m.find('[name=newProb]').val() },
        function () { dropTable && dropTable.ajax.reload(); hideModal('dropDuzenle'); });
    });
    $(document).on('click', '.dropSil', function (e) {
      e.preventDefault(); var $b = $(this);
      legacy('DropSil', { mob_vnum: $b.data('mob_vnum'), item_vnum: $b.data('item_vnum'), count: $b.data('count'), prob: $b.data('prob') }, function () { dropTable && dropTable.ajax.reload(); });
    });
  }

  // ------------------------------------------------------------------ açıklamalar (itemdesc)
  function resP(res) {
    if (typeof res === 'string') { try { res = JSON.parse(res); } catch (e) { return { ok: false, msg: res.substring(0, 120) }; } }
    var d = res && res.data && typeof res.data === 'object' ? res.data : {};
    var ok = res.ok === true || res.status === 'success' || res.type === 'success' || d.ok === true;
    return { ok: !!ok, msg: res.msg || res.message || res.success || res.error || d.msg || '', name: res.name != null ? res.name : d.name, desc: res.description != null ? res.description : d.description };
  }
  function aStatus(t, okv) { $('#aciklamaStatus').attr('class', 'small ' + (okv === true ? 'text-success' : (okv === false ? 'text-danger' : 'text-muted'))).text(t || ''); }
  function loadAciklama() {
    var v = $('.Duzenle [name=vnum]').val(); if (!v) return;
    aStatus('Yükleniyor…', null);
    $.ajax({ url: BASE + '/Esya/AciklamaGet', type: 'GET', dataType: 'json', cache: false, data: { vnum: v } }).done(function (res) {
      var p = resP(res); if (!p.ok) { aStatus(p.msg || 'Okunamadı', false); return; }
      $('#aciklamaName').val(p.name || ''); $('#aciklamaDesc').val(String(p.desc || '').replace(/\\n/g, '\n')); aStatus('Yüklendi', true);
    }).fail(function (x) { aStatus('Hata: HTTP ' + x.status, false); });
  }
  function bindAciklama() {
    $('#aciklamaYenileBtn').on('click', loadAciklama);
    $('#aciklamaKaydetBtn').on('click', function () {
      var v = $('.Duzenle [name=vnum]').val(); var d = { vnum: v, name: $('#aciklamaName').val(), description: $('#aciklamaDesc').val() }; d[CSRF.name] = CSRF.hash;
      $.ajax({ url: BASE + '/Esya/AciklamaKaydet', type: 'POST', dataType: 'json', data: d }).done(function (res) { var p = resP(res); aStatus(p.msg, p.ok); p.ok ? ok(p.msg) : bad(p.msg); }).fail(function (x) { aStatus('Hata: HTTP ' + x.status, false); });
    });
    $('#aciklamaCekBtn').on('click', function () {
      var d = {}; d[CSRF.name] = CSRF.hash; aStatus('Çekiliyor…', null);
      $.ajax({ url: BASE + '/Esya/AciklamaCek', type: 'POST', dataType: 'json', data: d }).done(function (res) { var p = resP(res); aStatus(p.msg, p.ok); if (p.ok) loadAciklama(); }).fail(function (x) { aStatus('Hata: HTTP ' + x.status, false); });
    });
  }

  // ------------------------------------------------------------------ set (+0..+9) görünümü
  var SET_ROWS = [
    ['gold', 'Alış fiyatı'], ['shop_buy_price', 'Satış fiyatı'], ['refined_vnum', 'Sonraki +Basma (VNUM)'], ['refine_set', 'Yükseltme ID'], ['magic_pct', 'Efsun şansı %'],
    ['value0', 'Değer 0'], ['value1', 'Değer 1'], ['value2', 'Değer 2'], ['value3', 'Değer 3'], ['value4', 'Değer 4'], ['value5', 'Değer 5'],
    ['applyvalue0', 'Bonus 1'], ['applyvalue1', 'Bonus 2'], ['applyvalue2', 'Bonus 3']
  ];
  function openSet(vnum) {
    call(get('SetGorunumu/' + vnum), function (r) { setState = r; renderSet(); showModal('setModal'); });
  }
  function renderSet() {
    var z = setState.zincir, first = z[0];
    $('#setBaslik').text(z.length + ' kademe · ' + z[0].ad + (z.length > 1 ? ' … ' + z[z.length - 1].ad : ''));
    var h = '<thead><tr><th>Kademe</th>';
    z.forEach(function (it, i) {
      h += '<th class="' + (it.vnum === setState.secili ? 'cur' : '') + '"><div class="ep-sethead act-open" data-v="' + it.vnum + '">' + iconHtml(it.ikon) + '<b>' + esc(it.ad) + '</b><small>VNUM ' + it.vnum + (it.bekliyor ? ' •' : '') + '</small></div></th>';
    });
    h += '</tr></thead><tbody>';
    h += '<tr><th>Seviye</th>' + z.map(function (it) { return '<td class="' + (it.vnum === setState.secili ? 'cur' : '') + '">' + (it.lv ? 'Lv ' + it.lv : '—') + '</td>'; }).join('') + '</tr>';
    SET_ROWS.forEach(function (rw) {
      var label = rw[1];
      var m = /^applyvalue(\d)$/.exec(rw[0]);
      if (m) { var at = first['applytype' + m[1]]; if (!at) return; label = 'Bonus ' + (parseInt(m[1], 10) + 1) + ': ' + (M.applies[at] || at); }
      h += '<tr><th title="Bu satırda seçili kademenin değerini tüm kademelere uygula">' + esc(label) + (rw[0] === 'refined_vnum' ? '' : ' <a href="#" class="ep-more fillrow" data-f="' + rw[0] + '" style="margin:0 0 0 6px" title="Seçili kademenin değerini tümüne uygula">⇢</a>') + '</th>' +
        z.map(function (it) { return '<td class="' + (it.vnum === setState.secili ? 'cur' : '') + '"><input type="number" class="form-control setin" data-v="' + it.vnum + '" data-f="' + rw[0] + '" data-o="' + it[rw[0]] + '" value="' + it[rw[0]] + '"></td>'; }).join('') + '</tr>';
    });
    h += '</tbody>';
    $('#setTable').html(h);
  }
  function bindSet() {
    $('#setTable').on('input', '.setin', function () { $(this).toggleClass('chg', String($(this).val()) !== String($(this).data('o'))); });
    $('#setTable').on('click', '.fillrow', function (e) {
      e.preventDefault(); var f = $(this).data('f'), src = $('.setin[data-f="' + f + '"][data-v="' + setState.secili + '"]').val();
      $('.setin[data-f="' + f + '"]').val(src).trigger('input');
    });
    $('#setTable').on('click', '.act-open', function () { var v = $(this).data('v'); hideModal('setModal'); setTimeout(function () { openEdit(v); }, 250); });
    $('#btnSetKaydet').on('click', function () {
      var rows = {};
      $('.setin.chg').each(function () { var v = $(this).data('v'); rows[v] = rows[v] || { vnum: v }; rows[v][$(this).data('f')] = $(this).val(); });
      var arr = Object.keys(rows).map(function (k) { return rows[k]; });
      if (!arr.length) { bad('Değişiklik yok.'); return; }
      call(post('SetKaydet', { rows: JSON.stringify(arr) }), function (r) { ok(r.msg); setPending(r.bekleyen); hideModal('setModal'); load(); });
    });
    $('#btnSetKopyala').on('click', function () {
      var z = setState.zincir, base = z[0].ad.replace(/\s*\+\d+$/, '');
      hideModal('setModal'); setTimeout(function () { openKopya('set', setState.secili, base, z.length); }, 250);
    });
  }

  // ------------------------------------------------------------------ kopyala / yeni
  function openKopya(mode, vnum, ad, adet) {
    kopyaMode = mode;
    $('#kopyaKaynak').val(vnum || ''); $('#kopyaVnum').val('');
    var title = { tek: 'Eşyayı kopyala', yeni: 'Yeni eşya oluştur', set: 'Seti kopyala (+0…+N)' }[mode];
    $('#kopyaBaslik').text(title);
    $('#kopyaKaynakWrap').toggle(mode !== 'set'); $('#kopyaSetNot').toggle(mode === 'set');
    $('#kopyaAd').val(mode === 'yeni' ? '' : (ad ? (mode === 'set' ? ad : ad + ' (kopya)').substring(0, 24) : ''));
    $('#kopyaAdHint').text(mode === 'set' ? '(sonuna +0, +1… eklenir)' : '(en fazla 24 karakter)');
    $('#kopyaBos').data('adet', adet || 1);
    var from = mode === 'yeni' ? 90000 : (parseInt(vnum, 10) || 90000) + 1;
    get('BosVnum', { from: from, adet: adet || 1 }).done(function (r) { if (r.ok) $('#kopyaVnum').attr('placeholder', 'Öneri: ' + r.vnum).data('oneri', r.vnum); });
    showModal('kopyaModal');
  }
  function bindKopya() {
    $('#btnYeni').on('click', function () { openKopya('yeni', 0, ''); });
    $('#kopyaBos').on('click', function () {
      var from = mode_from(); get('BosVnum', { from: from, adet: $(this).data('adet') || 1 }).done(function (r) { if (r.ok) $('#kopyaVnum').val(r.vnum); });
    });
    function mode_from() { var s = parseInt($('#kopyaKaynak').val(), 10) || 0; return kopyaMode === 'yeni' ? 90000 : (s || 90000) + 1; }
    $('#kopyaOlustur').on('click', function () {
      var d = { ad: $('#kopyaAd').val(), yeni_vnum: $('#kopyaVnum').val() || 0 };
      var path;
      if (kopyaMode === 'set') { d.vnum = $('#kopyaKaynak').val(); path = 'SetKopyala'; }
      else { d.kaynak = $('#kopyaKaynak').val() || 0; path = 'Kopyala'; }
      call(post(path, d), function (r) { ok(r.msg); setPending(r.bekleyen); hideModal('kopyaModal'); st.q = String(r.vnum); $('#fQ').val(r.vnum); resetPage(); });
    });
  }

  // ------------------------------------------------------------------ toplu fiyat
  function priceScope() {
    var ids = Object.keys(selected);
    var d = {};
    if (ids.length) { d.ids = ids; }
    else { d.q = st.q; d.tur = st.tur; d.lvmin = st.lvmin; d.lvmax = st.lvmax; d.bekleyen = st.bekleyen ? 1 : ''; }
    return { ids: ids.length, data: d, hasFilter: !!(st.q || st.tur || st.lvmin || st.lvmax || st.bekleyen) };
  }
  function priceParams(dry) {
    var sc = priceScope();
    return $.extend({}, sc.data, { hedef: $('#fiyatHedef').val(), islem: $('#fiyatIslem').val(), deger: $('#fiyatDeger').val(), yuvarla: $('#fiyatYuvarla').val(), dry: dry ? 1 : '' });
  }
  function bindPrice() {
    $('#btnTopluFiyat').on('click', function () {
      var sc = priceScope();
      $('#fiyatOnizleme').empty(); $('#fiyatUygula').prop('disabled', true);
      if (sc.ids) $('#fiyatKapsam').html('<b>' + sc.ids + '</b> seçili eşya güncellenecek.');
      else if (sc.hasFilter) $('#fiyatKapsam').html('Şu an filtreye uyan <b>' + fmt(st.total) + '</b> eşya güncellenecek.');
      else $('#fiyatKapsam').html('<b>Önce bir filtre uygulayın veya listeden eşya seçin.</b> Tüm eşyalara toplu işlem yapılamaz.');
      showModal('fiyatModal');
    });
    $('#fiyatModal').on('input change', 'select,input', function () { $('#fiyatUygula').prop('disabled', true); });
    $('#fiyatOnizle').on('click', function () {
      call(post('TopluFiyat', priceParams(true)), function (r) {
        var h = '<div class="ep-note"><b>' + fmt(r.secilen) + '</b> eşya seçildi, <b>' + fmt(r.degisecek) + '</b> eşyanın fiyatı değişecek.</div>';
        if (r.ornek.length) {
          h += '<div class="ep-prev"><table><thead><tr><th>Eşya</th><th>Alış</th><th>Satış</th></tr></thead><tbody>';
          r.ornek.forEach(function (o) {
            function ch(a) { var c = a[1] > a[0] ? 'ep-up' : (a[1] < a[0] ? 'ep-down' : ''); return fmt(a[0]) + '<span class="ep-arrow">→</span><span class="' + c + '">' + fmt(a[1]) + '</span>'; }
            h += '<tr><td>' + esc(o.ad) + ' <span class="ep-ivnum">' + o.vnum + '</span></td><td>' + ch(o.alis) + '</td><td>' + ch(o.satis) + '</td></tr>';
          });
          h += '</tbody></table></div>';
        }
        $('#fiyatOnizleme').html(h); $('#fiyatUygula').prop('disabled', r.degisecek < 1);
      });
    });
    $('#fiyatUygula').on('click', function () {
      Swal.fire({ title: 'Fiyatlar güncellensin mi?', text: 'Değişiklik veritabanına işlenir ve “Sunucuya Gönder” ile oyuna aktarılır.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Uygula', cancelButtonText: 'Vazgeç' }).then(function (res) {
        if (!(res.value || res.isConfirmed)) return;
        call(post('TopluFiyat', priceParams(false)), function (r) { ok(r.msg); setPending(r.bekleyen); hideModal('fiyatModal'); selected = {}; load(); });
      });
    });
  }

  // ------------------------------------------------------------------ kırık ikonlar
  var ikonData = null;
  function renderIkon() {
    if (!ikonData) return;
    var q = $('#ikonAra').val().toLowerCase();
    var rows = ikonData.liste.filter(function (x) { return !q || String(x.vnum).indexOf(q) > -1 || x.ad.toLowerCase().indexOf(q) > -1; });
    $('#ikonOzet').text(fmt(ikonData.toplam) + ' eşyadan ' + fmt(ikonData.kirik) + ' tanesinin ikonu eksik/kırık' + (ikonData.kirik > ikonData.liste.length ? ' (ilk ' + fmt(ikonData.liste.length) + ' gösteriliyor)' : '') + ' · tarama ' + ikonData.zaman);
    $('#ikonBody').html(rows.slice(0, 400).map(function (x) {
      return '<tr><td style="width:90px"><span class="ep-badge ep-b-vnum">' + x.vnum + '</span></td><td>' + esc(x.ad) + '</td><td class="text-danger">' + esc(x.sebep) + '</td><td class="text-end"><span class="ep-rowbtn act-ikonedit" data-v="' + x.vnum + '" title="Düzenle"><svg class="ep-ic" viewBox="0 0 24 24"><path d="M9 7h-3a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2v-3M9 15h3l8.5-8.5a1.5 1.5 0 0 0-3-3L9 12v3"/></svg></span></td></tr>';
    }).join('') || '<tr><td class="ep-empty">Sonuç yok.</td></tr>');
  }
  function loadIkon(fresh) {
    $('#ikonOzet').text('Taranıyor…');
    call(post('KirikIkon', fresh ? { yenile: 1 } : {}), function (r) { ikonData = r; renderIkon(); });
  }
  function bindIkon() {
    $('#btnKirikIkon').on('click', function () { $('#ikonAra').val(''); showModal('ikonModal'); loadIkon(false); });
    $('#ikonYenile').on('click', function () { loadIkon(true); });
    $('#ikonAra').on('input', renderIkon);
    $('#ikonBody').on('click', '.act-ikonedit', function () { var v = $(this).data('v'); hideModal('ikonModal'); setTimeout(function () { openEdit(v); }, 250); });
  }

  // ------------------------------------------------------------------ bekleyenler + sunucuya gönder
  function bindPending() {
    $('#btnBekleyenler').on('click', function () {
      showModal('bekModal');
      call(get('Bekleyenler'), function (r) {
        $('#bekOzet').text(r.toplam + ' eşya sunucuya gönderilmeyi bekliyor');
        $('#bekBody').html(r.liste.map(function (x) {
          return '<tr><td style="width:90px"><span class="ep-badge ep-b-vnum">' + x.vnum + '</span></td><td>' + (x.yeni ? '<span class="ep-badge ep-t-pet">Yeni eşya</span> ' : '') + esc(x.alanlar.join(', ')) + '</td><td class="text-end ep-ivnum">' + esc(x.zaman) + '</td></tr>';
        }).join('') || '<tr><td class="ep-empty">Bekleyen değişiklik yok.</td></tr>');
        setPending(r.toplam);
      });
    });
    $('#bekTemizle').on('click', function () {
      Swal.fire({ title: 'Bekleyenler temizlensin mi?', text: 'Bu eşyalar sunucuya GÖNDERİLMEYECEK. Veritabanındaki değerler değişmez; sonraki RELOAD’da txt değerleri geri yazılabilir.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Temizle', cancelButtonText: 'Vazgeç' }).then(function (res) {
        if (!(res.value || res.isConfirmed)) return;
        call(post('BekleyenTemizle', {}), function (r) { ok(r.msg); setPending(r.bekleyen); hideModal('bekModal'); load(); });
      });
    });
    $('.SunucuyaGonder').on('submit', function (e) {
      e.preventDefault();
      busy(true);
      post('SunucuyaGonder', {}).done(function (r) {
        if (r.ok === false && !r.msg) { bad(r.error || 'Gönderilemedi'); return; }
        var skipped = r.atlanan ? Object.keys(r.atlanan) : [];
        var html = '<div style="text-align:left">' + esc(r.msg || r.error || '');
        if (skipped.length) html += '<hr><b>Atlananlar:</b><br>' + skipped.slice(0, 12).map(function (k) { return k + ': ' + esc(r.atlanan[k]); }).join('<br>');
        html += '</div>';
        if (window.Swal) Swal.fire({ icon: r.ok ? (skipped.length ? 'warning' : 'success') : 'error', title: r.ok ? 'Sunucuya gönderildi' : 'Gönderilemedi', html: html });
        else (r.ok ? ok : bad)(r.msg);
        setPending(r.bekleyen); load();
      }).fail(function (x) { bad(failMsg(x)); }).always(function () { busy(false); });
    });
  }

  // ------------------------------------------------------------------ başlat
  $(function () {
    buildFilters(); bindFilters(); load();
    if (!CAN) return;
    initModals(); buildEditForm(); bindEdit(); bindDrop(); bindAciklama(); bindSet(); bindKopya(); bindPrice(); bindIkon(); bindPending();
  });
})(jQuery);
