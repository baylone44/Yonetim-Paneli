/* Oyuncu & Karakter Yonetim Merkezi - ortak istemci kodu (jQuery, toastr, DataTables gerektirir) */
window.OPY = (function () {
  var tips = [];
  window.OPY_TIPS = tips;
  function base() { return $('body').data('url'); }
  function csrf() { var i = $('#opyCsrf'); return { name: i.attr('name'), value: i.val() }; }
  function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
  function fmt(n) { return Number(n || 0).toLocaleString('tr-TR'); }

  function post(endpoint, data, ok, btn) {
    var c = csrf();
    data = $.extend({}, data); data[c.name] = c.value;
    if (btn) $(btn).prop('disabled', true);
    $('.site_loading').show();
    return $.ajax({ type: 'post', url: base() + '/Oyuncu/' + endpoint, data: data, dataType: 'json' })
      .done(function (r) {
        if (r.error) {
          var m = typeof r.error === 'object' ? Object.values(r.error).join('<br>') : r.error;
          toastr.error(m);
        } else {
          toastr.success(r.success || 'Tamam');
          if (ok) ok(r);
        }
      })
      .fail(function (x) { toastr.error((x.responseJSON && x.responseJSON.message) || 'İstek başarısız'); })
      .always(function () { $('.site_loading').hide(); if (btn) $(btn).prop('disabled', false); });
  }

  function confirmThen(text, fn) {
    if (window.Swal) {
      Swal.fire({ title: 'Emin misiniz?', text: text, icon: 'warning', showCancelButton: true, confirmButtonText: 'Evet, uygula', cancelButtonText: 'İptal' })
        .then(function (r) { if (r.isConfirmed) fn(); });
    } else if (confirm(text)) { fn(); }
  }

  function copy(text) {
    if (navigator.clipboard) { navigator.clipboard.writeText(text).then(function () { toastr.info('Kopyalandı'); }); }
    else { var t = $('<input>').val(text).appendTo('body').select(); document.execCommand('copy'); t.remove(); toastr.info('Kopyalandı'); }
  }

  /* ---------- Tooltip ---------- */
  function tipInit() {
    if (!$('#opyTip').length) $('body').append('<div id="opyTip"></div>');
    var $t = $('#opyTip');
    $(document).on('mouseenter', '[data-tip]', function () { $t.html(tips[$(this).data('tip')]).show(); })
      .on('mousemove', '[data-tip]', function (e) {
        var w = $t.outerWidth(), h = $t.outerHeight(), x = e.clientX + 16, y = e.clientY + 16;
        if (x + w > window.innerWidth - 8) x = e.clientX - w - 16;
        if (y + h > window.innerHeight - 8) y = Math.max(8, window.innerHeight - h - 8);
        $t.css({ left: x, top: y });
      })
      .on('mouseleave', '[data-tip]', function () { $t.hide(); });
  }

  function slotHtml(it, extra) {
    var idx = tips.push(it.tip) - 1;
    return '<div class="opy-slot has' + (it.efsun ? ' efs' : '') + '" ' + (extra || '') + ' data-tip="' + idx + '">' +
      '<img src="' + base() + '/assets/img/icon/' + esc(it.icon) + '" alt="">' +
      (it.count > 1 ? '<span class="ct">' + it.count + '</span>' : '') + '</div>';
  }

  /* Izgara: 5 sutun, sayfa basi 45 slot (9 satir) */
  function gridHtml(items, sayfa, toplamSayfa) {
    var from = sayfa * 45, html = '<div class="opy-grid">';
    for (var i = 0; i < 45; i++) html += '<div class="opy-slot" style="grid-column:' + (i % 5 + 1) + ';grid-row:' + (Math.floor(i / 5) + 1) + '"></div>';
    $.each(items, function (_, it) {
      var p = it.pos - from;
      if (p < 0 || p >= 45) return;
      var c = p % 5, r = Math.floor(p / 5), span = Math.min(it.size, 9 - r);
      html += slotHtml(it, 'style="grid-column:' + (c + 1) + ';grid-row:' + (r + 1) + ' / span ' + span + '"');
    });
    return html + '</div>';
  }

  /* Oyun istemcisindeki zemin gorselleri (155x187) uzerinde mutlak konumlu slotlar; koordinatlar oyun arayuz betiginden */
  var OYUN_EKIPMAN = { // anahtar: [x, y, genislik, yukseklik]
    silah: [6, 6, 32, 96], kask: [42, 5, 32, 32], govde: [42, 40, 32, 64], ayakkabi: [42, 148, 32, 32],
    bilezik: [78, 70, 32, 32], kolye: [117, 70, 32, 32], kupe: [117, 38, 32, 32], unique1: [5, 148, 32, 32],
    unique2: [78, 148, 32, 32], ok: [117, 5, 32, 32], kalkan: [78, 38, 32, 32], kemer: [42, 109, 32, 32],
    yuzuk1: [5, 109, 32, 32], yuzuk2: [78, 109, 32, 32]
  };
  var OYUN_KOSTUM = {
    kgovde: [61, 40, 32, 96], ksac: [111, 14, 32, 32], ksash: [111, 56, 32, 32], ksilah: [111, 98, 32, 32],
    evcil: [111, 140, 32, 32], kbinek: [11, 139, 32, 32]
  };
  var YUVA_AD = { silah: 'Silah', kask: 'Kask', govde: 'Zırh', ayakkabi: 'Ayakkabı', bilezik: 'Bilezik', kolye: 'Kolye', kupe: 'Küpe',
    unique1: 'Özel 1', unique2: 'Özel 2', ok: 'Ok', kalkan: 'Kalkan', kemer: 'Kemer', yuzuk1: 'Yüzük 1', yuzuk2: 'Yüzük 2',
    kgovde: 'Kostüm', ksac: 'Saç', ksash: 'Kuşak', ksilah: 'Silah K.', evcil: 'Evcil', kbinek: 'Binek' };

  function oyunPanel(ek, defs, bg) {
    var S = 1.35, html = '<div class="opy-oyunbg" style="width:' + Math.round(155 * S) + 'px;height:' + Math.round(187 * S) + 'px;background-image:url(' + base() + '/assets/img/oyun/' + bg + ')">';
    $.each(defs, function (k, r) {
      var it = ek[k];
      if (!it) return;
      html += '<div class="opy-os' + (it.efsun ? ' efs' : '') + '" data-tip="' + (tips.push(it.tip) - 1) + '" style="left:' + Math.round(r[0] * S) + 'px;top:' + Math.round(r[1] * S) + 'px;width:' + Math.round(r[2] * S) + 'px;height:' + Math.round(r[3] * S) + 'px">' +
        '<img src="' + base() + '/assets/img/icon/' + esc(it.icon) + '" alt="">' + (it.count > 1 ? '<span class="ct">' + it.count + '</span>' : '') + '</div>';
    });
    return html + '</div>';
  }

  var YUVA = {
    silah: ['Silah'], kask: ['Kask'], kolye: ['Kolye'], kalkan: ['Kalkan'],
    govde: ['Zırh'], kupe: ['Küpe'], bilezik: ['Bilezik'], kemer: ['Kemer'],
    yuzuk1: ['Yüzük 1'], yuzuk2: ['Yüzük 2'],
    unique1: ['Özel 1'], ayakkabi: ['Ayakkabı'], unique2: ['Özel 2']
  };
  var YUVA_KOSTUM = {
    ksash: ['Kuşak'], ksac: ['Saç'], ksilah: ['Silah K.'], kbinek: ['Binek'], kgovde: ['Kostüm'], evcil: ['Evcil']
  };

  function dollHtml(ek, tanim, cls) {
    var html = '<div class="opy-doll ' + cls + '">';
    $.each(tanim, function (k, v) {
      var it = ek[k];
      html += '<div class="opy-slot' + (it ? ' has' + (it.efsun ? ' efs' : '') : '') + '" style="grid-area:' + k + '"' +
        (it ? ' data-tip="' + (tips.push(it.tip) - 1) + '"' : '') + '>' +
        (it ? '<img src="' + base() + '/assets/img/icon/' + esc(it.icon) + '" alt="">' + (it.count > 1 ? '<span class="ct">' + it.count + '</span>' : '')
            : '<span class="ph">' + v[0] + '</span>') + '</div>';
    });
    return html + '</div>';
  }

  var WIN_AD = {
    INVENTORY: 'Envanter', UPGRADE_INVENTORY: 'Yükseltme', BOOK_INVENTORY: 'Kitap', STONE_INVENTORY: 'Taş',
    CHEST_INVENTORY: 'Sandık', ATTR_INVENTORY: 'Efsun', SAFEBOX: 'Depo', MALL: 'Nesne Market'
  };
  var ENV_WINS = ['INVENTORY', 'UPGRADE_INVENTORY', 'BOOK_INVENTORY', 'STONE_INVENTORY', 'CHEST_INVENTORY', 'ATTR_INVENTORY'];
  var ENV_SAYFA = 4; // oyun istemcisi: 5x9 slot x 4 sayfa (INVENTORY_MAX_NUM = 180)

  function tilesHtml(items) {
    if (!items.length) return '<div class="opy-empty" style="color:#8a7a58">Eşya yok</div>';
    var h = '<div class="opy-tiles">';
    $.each(items, function (_, it) { h += slotHtml(it); });
    return h + '</div>';
  }

  /* Envanter + ekipman + kostum yerlesimi (oyundaki pencerelerle ayni duzen) */
  function renderEnvanter($root, d) {
    var pen = d.pencere || {}, diger = d.diger || [], ek = d.ekipman || {};
    var cur = { w: 'INVENTORY', p: 0 };
    var html = '<div class="opy-inv-wrap">' +
      '<div class="opy-panel"><h6>Ekipman</h6>' + oyunPanel(ek, OYUN_EKIPMAN, 'ekipman_bg.png') + '</div>' +
      '<div class="opy-panel opy-canta-panel"><h6>Envanter</h6><div class="opy-canta"></div><div class="opy-pg">';
    for (var i = 0; i < ENV_SAYFA; i++) html += '<button' + (i === 0 ? ' class="on"' : '') + ' data-pg="' + i + '">' + ['I', 'II', 'III', 'IV'][i] + '</button>';
    var WIK = { INVENTORY: 'normal', UPGRADE_INVENTORY: 'refine', BOOK_INVENTORY: 'book', STONE_INVENTORY: 'stone', CHEST_INVENTORY: 'chest', ATTR_INVENTORY: 'efsun' };
    html += '</div><div class="opy-win-tabs">';
    $.each(ENV_WINS, function (_, w) {
      html += '<button data-w="' + w + '" title="' + WIN_AD[w] + ' (' + (pen[w] || []).length + ')"' + (w === cur.w ? ' class="on"' : '') + '><i class="wb wb-' + WIK[w] + '"></i></button>';
    });
    html += '</div>' +
      '<div class="opy-yang"><span class="coin"></span><span class="vl">' + fmt(d.yang || 0) + '</span></div></div>' +
      '<div class="opy-panel"><h6>Kostüm</h6>' + oyunPanel(ek, OYUN_KOSTUM, 'kostum_bg.png') + '</div>';
    if (diger.length) {
      html += '<div class="opy-panel"><h6>Diğer Ekipman</h6><div class="opy-diger">';
      $.each(diger, function (_, it) { html += '<div class="row-i">' + slotHtml(it) + '<span>' + esc(it.name) + '</span></div>'; });
      html += '</div></div>';
    }
    html += '</div>';
    var cel = d.celisan || [];
    if (cel.length) {
      html += '<div class="opy-panel" style="margin-top:12px;border-color:#b45309"><h6 style="color:#fbbf24">Konumu belirsiz eşyalar (' + cel.length + ')</h6>' +
        '<div style="color:#d6c7a3;font-size:.78rem;margin-bottom:8px;max-width:640px">Oyun sunucusu eşya değişikliklerini veritabanına yaklaşık 5 dakika gecikmeyle yazar. Bu eşyaların kayıtlı konumu başka bir eşyayla çakışıyor; oyunda büyük olasılıkla üzerinizdeler ya da taşındılar. Bir süre sonra sayfayı yenileyin.</div>' +
        '<div class="opy-diger">';
      $.each(cel, function (_, it) { html += '<div class="row-i">' + slotHtml(it) + '<span>' + esc(it.name) + ' <small style="opacity:.7">(' + esc(it.window) + ' / ' + it.pos + ')</small></span></div>'; });
      html += '</div></div>';
    }
    // Bilinen pencereler disinda kalan her sey (kemer, ejderha ruhu...) - hicbir esya gorunmez kalmasin
    var DIGER_AD = { BELT_INVENTORY: 'Kemer Envanteri', DRAGON_SOUL_INVENTORY: 'Ejderha Ruhu', GROUND: 'Yerde' };
    $.each(pen, function (w, l) {
      if (ENV_WINS.indexOf(w) !== -1 || !l || !l.length) return;
      html += '<div class="opy-panel" style="margin-top:12px"><h6>' + esc(DIGER_AD[w] || w) + ' (' + l.length + ')</h6>' + tilesHtml(l) + '</div>';
    });
    $root.html(html);
    function ciz() {
      $root.find('.opy-canta').html(gridHtml(pen[cur.w] || [], cur.p));
      $root.find('.opy-pg button').removeClass('on').eq(cur.p).addClass('on');
      $root.find('.opy-win-tabs button').removeClass('on').filter('[data-w="' + cur.w + '"]').addClass('on');
      $root.find('.opy-canta').closest('.opy-panel').find('h6').text(WIN_AD[cur.w]);
    }
    ciz();
    $root.on('click', '.opy-pg button', function () { cur.p = $(this).data('pg'); ciz(); });
    $root.on('click', '.opy-win-tabs button', function () { cur.w = $(this).data('w'); cur.p = 0; ciz(); });
  }

  /* Depo + nesne market */
  function renderDepo($root, d) {
    var pen = d.pencere || {}, html = '';
    $.each(['SAFEBOX', 'MALL'], function (_, w) {
      var l = pen[w] || [];
      html += '<div class="opy-panel" style="margin-bottom:14px"><h6>' + WIN_AD[w] + ' (' + l.length + ')</h6>' + tilesHtml(l) + '</div>';
    });
    $root.html('<div class="opy-inv-wrap">' + html + '</div>');
  }

  function lazyOnce(sel, fn) {
    var done = false;
    function calis() { if (!done) { done = true; fn(); } }
    $('[href="' + sel + '"]').on('show.bs.tab', calis);
    // sayfa #hash ile acildiysa sekme zaten aktif olabilir
    setTimeout(function () { if ($(sel).hasClass('active') || location.hash === sel) { calis(); } }, 0);
  }

  /* ---------- Yan hesaplar / ban gecmisi ---------- */
  function yanHesaplar($root, accountId, onCount) {
    $.getJSON(base() + '/Oyuncu/AjaxYanHesaplar/' + accountId, function (r) {
      if (r.error) { $root.html('<div class="opy-empty">' + esc(r.error) + '</div>'); return; }
      var info = '<div class="opy-meta" style="margin:0 0 14px">' +
        '<span class="opy-chip"><b>Aranan IP</b> ' + (r.ips.length ? esc(r.ips.join(', ')) : '-') + '</span>' +
        '<span class="opy-chip"><b>HWID</b> ' + (r.mac ? '<code>' + esc(r.mac) + '</code>' : '-') + '</span></div>';
      if (!r.hesaplar.length) { $root.html(info + '<div class="opy-empty">Aynı IP veya HWID paylaşan başka hesap bulunamadı.</div>'); return; }
      var h = info + '<div class="table-responsive"><table class="table table-vcenter"><thead><tr><th>Hesap</th><th>Eşleşme</th><th>Karakterler</th><th>IP</th><th>HWID</th><th>Son Oyun</th><th>Durum</th></tr></thead><tbody>';
      $.each(r.hesaplar, function (_, a) {
        h += '<tr><td><a href="' + a.link + '" class="fw-bold">' + esc(a.login) + '</a> <small class="opy-muted">(' + a.id + ')</small></td>' +
          '<td>' + a.neden.map(function (n) { return '<span class="opy-pill ' + (n === 'HWID' ? 'bad' : 'warn') + '">' + esc(n) + '</span>'; }).join('') + '</td>' +
          '<td>' + esc(a.karakterler || '-') + '</td><td>' + esc(a.ip) + '</td><td><code>' + esc(a.mac || '-') + '</code></td><td>' + esc(a.son_oyun) + '</td>' +
          '<td>' + (a.yasakli ? '<span class="opy-pill bad">Banlı</span>' : '<span class="opy-pill ok">Aktif</span>') + '</td></tr>';
      });
      $root.html(h + '</tbody></table></div>');
      if (onCount) onCount(r.hesaplar.length);
    });
  }

  function banGecmisi($root, accountId) {
    $.getJSON(base() + '/Oyuncu/AjaxBanGecmisi/' + accountId, function (r) {
      if (r.error || !r.kayitlar.length) { $root.html('<div class="opy-empty">' + esc(r.error || 'Ban kaydı yok.') + '</div>'); return; }
      var h = '<div class="table-responsive"><table class="table table-vcenter"><thead><tr><th>Tarih</th><th>Tür</th><th>Sebep</th><th>Süre</th><th>Yetkili</th><th>Kaynak</th><th>Durum</th></tr></thead><tbody>';
      $.each(r.kayitlar, function (_, k) {
        h += '<tr><td>' + esc(k.tarih) + '</td><td><span class="opy-pill ' + (k.tur === 'chat' ? 'warn' : 'bad') + '">' + esc(k.tur) + '</span></td><td>' + esc(k.sebep) +
          '</td><td>' + esc(k.sure) + '</td><td>' + esc(k.gm) + '</td><td>' + esc(k.kaynak) + '</td><td>' + esc(k.durum) + '</td></tr>';
      });
      $root.html(h + '</tbody></table></div>');
    });
  }

  /* ---------- Ticaret tablosu (sunucu tarafli) ---------- */
  function ticaretTablosu(sel, url, aramaSel) {
    var c = csrf();
    var dt = $(sel).DataTable({
      processing: true, serverSide: true, dom: 'tpl', sPaginationType: 'simple', searching: false, ordering: false,
      language: { url: base() + '/assets/js/tr.json' }, pageLength: 10,
      ajax: { url: url, type: 'POST', data: function (d) { d.search = { value: $(aramaSel).val() }; d[c.name] = c.value; } }
    });
    var t; $(aramaSel).on('keyup', function () { clearTimeout(t); t = setTimeout(function () { dt.ajax.reload(); }, 300); });
    return dt;
  }

  return {
    post: post, confirmThen: confirmThen, copy: copy, fmt: fmt, esc: esc, tipInit: tipInit, lazyOnce: lazyOnce,
    renderEnvanter: renderEnvanter, renderDepo: renderDepo, yanHesaplar: yanHesaplar, banGecmisi: banGecmisi, ticaretTablosu: ticaretTablosu
  };
})();
