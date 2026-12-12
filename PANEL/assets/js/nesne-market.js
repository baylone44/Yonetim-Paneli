/* Nesne Market yonetim sayfasi */
(function () {
  'use strict';
  var root = document.getElementById('nmRoot');
  if (!root) return;

  var boot = JSON.parse(document.getElementById('nmBoot').textContent || '{}');
  var cats = boot.categories || {};
  var can = boot.can || {};
  var state = { items: boot.items || [], stats: boot.stats, proto: null, account: null, salesPage: 1, salesPages: 1 };

  var $ = function (sel, el) { return (el || document).querySelector(sel); };
  var $$ = function (sel, el) { return Array.prototype.slice.call((el || document).querySelectorAll(sel)); };
  var form = $('#nmForm');
  var field = function (name) { return form.elements[name]; };

  function esc(v) {
    return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function num(v) { return Number(v || 0).toLocaleString('tr-TR'); }
  function int(v) { var n = parseInt(v, 10); return isNaN(n) ? 0 : n; }
  function lower(v) { return String(v).toLocaleLowerCase('tr-TR'); }
  function notify(type, text) {
    if (window.toastr) window.toastr[type](text);
    else if (type === 'error') window.alert(String(text).replace(/<br>/g, '\n'));
  }
  function ask(title, html, yes) {
    if (!window.Swal) return Promise.resolve(window.confirm(title));
    return window.Swal.fire({ title: title, html: html, icon: 'warning', showCancelButton: true, confirmButtonText: yes, cancelButtonText: 'Vazgeç' })
      .then(function (r) { return !!r.value; });
  }
  function debounce(fn, ms) { var t; return function () { clearTimeout(t); t = setTimeout(fn, ms); }; }

  function post(action, data) {
    var body = new FormData();
    Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
    body.append(root.dataset.csrfName, root.dataset.csrfHash);
    return fetch(root.dataset.base + '/' + action, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (text) {
        var json;
        try { json = JSON.parse(text); } catch (e) { throw new Error('Sunucudan geçersiz yanıt geldi. Sayfayı yenileyip tekrar deneyin.'); }
        if (json.type !== 'success') throw new Error(json.error || 'İşlem başarısız');
        return json;
      });
  }
  function fail(e) { notify('error', e.message || 'İşlem başarısız'); }

  function iconHtml(url) { return '<span class="nm-icon">' + (url ? '<img src="' + esc(url) + '" alt="">' : 'yok') + '</span>'; }
  function catName(c, s) {
    var cat = cats[c];
    if (!cat) return 'Kategori ' + c + ' / ' + s;
    return cat[0] + ' / ' + (cat[1][s] !== undefined ? cat[1][s] : s);
  }

  /* ------------------------------------------------------------ bekleyen degisiklik */
  function setPending(on) {
    try { on ? localStorage.setItem('nmPending', '1') : localStorage.removeItem('nmPending'); } catch (e) {}
    $('#nmPending').classList.toggle('d-none', !on);
  }

  /* ------------------------------------------------------------ istatistik + liste */
  function renderStats() {
    if (!state.stats) return;
    $$('[data-stat]').forEach(function (el) { el.textContent = num(state.stats[el.dataset.stat]); });
  }

  function segValue(id) { var b = $('#' + id + ' button.active'); return b ? b.dataset.value : ''; }

  function filtered() {
    var q = lower($('#nmSearch').value.trim()), cat = $('#nmCat').value, sub = $('#nmSub').value;
    var cur = segValue('nmCurrency'), st = $('#nmStatus').value, disc = $('#nmOnlyDiscount').checked;
    return state.items.filter(function (i) {
      if (cat !== '' && i.cat !== int(cat)) return false;
      if (sub !== '' && i.sub !== int(sub)) return false;
      if (cur && i.currency !== cur) return false;
      if (st !== '' && i.status !== int(st)) return false;
      if (disc && !i.discount) return false;
      if (q && lower(i.name).indexOf(q) === -1 && String(i.vnum).indexOf(q) === -1 && String(i.id) !== q) return false;
      return true;
    });
  }

  function renderItems() {
    var rows = filtered();
    $('#nmCount').textContent = rows.length + ' / ' + state.items.length + ' ürün';
    if (!rows.length) {
      $('#nmItems').innerHTML = '<tr><td colspan="8" class="nm-empty">Bu filtreye uyan ürün yok.</td></tr>';
      return;
    }
    $('#nmItems').innerHTML = rows.map(function (i) {
      var attrCount = i.attrs.filter(function (a) { return a[0] > 0; }).length;
      var socketCount = i.sockets.filter(function (s) { return s > 1; }).length;
      var tags = [];
      if (attrCount) tags.push(attrCount + ' efsun');
      if (socketCount) tags.push(socketCount + ' dolu soket');
      if (i.duration) tags.push(durationText(i.duration));
      var unit = i.currency.toUpperCase();
      var actions = '';
      if (can.edit) actions += '<button type="button" class="btn btn-outline-primary btn-sm" data-row="edit">Düzenle</button>';
      if (can.add) actions += '<button type="button" class="btn btn-outline-secondary btn-sm" data-row="copy" title="Ürünü pasif olarak çoğaltır">Kopyala</button>';
      if (can['delete']) actions += '<button type="button" class="btn btn-outline-danger btn-sm" data-row="delete">Sil</button>';
      return '<tr data-id="' + i.id + '" class="' + (i.status ? '' : 'nm-passive') + '">' +
        '<td>#' + i.id + '</td>' +
        '<td><div class="nm-item">' + iconHtml(i.icon) + '<div><b>' + esc(i.name) + '</b><small>' + i.vnum + (tags.length ? ' · ' + esc(tags.join(' · ')) : '') + '</small></div></div></td>' +
        '<td>' + esc(catName(i.cat, i.sub)) + '</td>' +
        '<td class="text-end">' + num(i.count) + '</td>' +
        '<td class="text-end">' + (i.discount ? '<span class="nm-old">' + num(i.oldPrice) + '</span>' : '') +
          '<span class="nm-price ' + i.currency + '">' + num(i.price) + ' ' + unit + '</span><br>' +
          (i.discount ? '<span class="nm-badge sale">-%' + i.discount + '</span> ' : '') +
          (i.bonus ? '<span class="nm-badge bonus">+' + num(i.bonus) + ' EM</span>' : '') + '</td>' +
        '<td class="text-end">' + num(i.sales) + '</td>' +
        '<td><button type="button" class="nm-switch ' + (i.status ? 'on' : '') + '" data-row="toggle" aria-pressed="' + (i.status ? 'true' : 'false') + '" title="' + (i.status ? 'Aktif' : 'Pasif') + '"' + (can.edit ? '' : ' disabled') + '></button></td>' +
        '<td><div class="nm-actions">' + actions + '</div></td></tr>';
    }).join('');
  }

  function reload() {
    return post('Liste').then(function (r) {
      state.items = r.items; state.stats = r.stats;
      renderStats(); renderItems();
    });
  }

  function fillSelect(select, options, value) {
    select.innerHTML = options.map(function (o) { return '<option value="' + esc(o[0]) + '">' + esc(o[1]) + '</option>'; }).join('');
    if (value !== undefined) select.value = String(value);
  }
  function catOptions() { return Object.keys(cats).map(function (k) { return [k, cats[k][0]]; }); }
  function subOptions(c) { return cats[c] ? cats[c][1].map(function (n, i) { return [i, n]; }) : []; }

  /* ------------------------------------------------------------ sure */
  function durationText(sec) {
    var d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60), out = [];
    if (d) out.push(d + ' gün');
    if (h) out.push(h + ' saat');
    if (m) out.push(m + ' dk');
    return out.join(' ') || sec + ' sn';
  }
  var durationTouched = false, originalDuration = 0;
  function showDuration(sec) {
    originalDuration = sec; durationTouched = false;
    $('#nmDays').value = sec ? Math.floor(sec / 86400) || '' : '';
    $('#nmHours').value = sec ? Math.floor(sec % 86400 / 3600) || '' : '';
    $('#nmMinutes').value = sec ? Math.floor(sec % 3600 / 60) || '' : '';
  }
  function readDuration() {
    // alanlara dokunulmadiysa saniye kismi kaybolmasin
    if (!durationTouched) return originalDuration;
    return int($('#nmDays').value) * 86400 + int($('#nmHours').value) * 3600 + int($('#nmMinutes').value) * 60;
  }

  /* ------------------------------------------------------------ soket + efsun */
  function buildSockets(values) {
    var stones = boot.stones || [];
    $('#nmSockets').innerHTML = [0, 1, 2, 3, 4, 5].map(function (n) {
      var v = values[n] || 0;
      var known = v === 0 || v === 1 || stones.some(function (s) { return s.vnum === v; });
      var options = '<option value="0">Varsayılan</option><option value="1">Boş açık soket</option>' +
        '<option value="custom">Özel değer…</option><optgroup label="Efsun taşları">' +
        stones.map(function (s) { return '<option value="' + s.vnum + '">' + esc(s.name) + ' (' + s.vnum + ')</option>'; }).join('') + '</optgroup>';
      return '<div class="nm-socket" data-socket="' + n + '"><label>Soket ' + (n + 1) + ' <small>(socket' + n + ')</small></label>' +
        '<select class="form-select form-select-sm">' + options + '</select>' +
        '<input type="number" class="form-control form-control-sm' + (known ? ' d-none' : '') + '" min="0" value="' + v + '"></div>';
    }).join('');
    $$('#nmSockets .nm-socket').forEach(function (box, n) {
      var v = values[n] || 0, select = $('select', box);
      select.value = String(v);
      if (select.value !== String(v)) select.value = 'custom';
      select.addEventListener('change', function () {
        var input = $('input', box);
        input.classList.toggle('d-none', select.value !== 'custom');
        if (select.value !== 'custom') input.value = select.value;
      });
    });
  }
  function buildAttrs(values) {
    var bonuses = boot.bonuses || [];
    var options = '<option value="0">— Yok —</option>' + bonuses.map(function (b) {
      return '<option value="' + b.id + '">' + esc(b.name) + '</option>';
    }).join('');
    $('#nmAttrs').innerHTML = [0, 1, 2, 3, 4, 5, 6].map(function (n) {
      return '<div class="nm-attr' + (n > 4 ? ' rare' : '') + '" data-attr="' + n + '"><b>' + (n + 1) + '</b>' +
        '<select class="form-select form-select-sm" aria-label="Efsun ' + (n + 1) + '">' + options + '</select>' +
        '<input type="number" class="form-control form-control-sm" min="-32768" max="32767" placeholder="değer" aria-label="Efsun değeri ' + (n + 1) + '"></div>';
    }).join('');
    $$('#nmAttrs .nm-attr').forEach(function (box, n) {
      var a = values[n] || [0, 0], select = $('select', box), input = $('input', box);
      if (a[0] && !bonuses.some(function (b) { return b.id === a[0]; })) {
        select.insertAdjacentHTML('beforeend', '<option value="' + a[0] + '">Efsun #' + a[0] + '</option>');
      }
      select.value = String(a[0]);
      input.value = a[0] ? a[1] : '';
      input.disabled = !a[0];
      select.addEventListener('change', function () {
        input.disabled = select.value === '0';
        if (input.disabled) input.value = ''; else input.focus();
        checkDuplicateAttr();
      });
    });
    checkDuplicateAttr();
  }
  function checkDuplicateAttr() {
    var seen = {}, dup = false;
    $$('#nmAttrs select').forEach(function (s) {
      if (s.value !== '0') { if (seen[s.value]) dup = true; seen[s.value] = true; }
    });
    var hint = $('#nmAttrHint');
    hint.classList.toggle('is-warn', dup);
    hint.textContent = dup ? 'Aynı efsun birden fazla sırada seçili.' : 'Hiç efsun seçilmezse eşya normal şekilde oluşturulur. 6 ve 7 nadir efsun sırasıdır.';
  }

  /* ------------------------------------------------------------ urun penceresi */
  function showProto(p) {
    state.proto = p;
    field('vnum').value = p ? p.vnum : '';
    $('#nmPreview').innerHTML = p
      ? iconHtml(p.icon) + '<div><b>' + esc(p.name) + '</b><small>vnum ' + p.vnum + ' · ' + (p.stackable ? 'istiflenebilir' : 'tekli') + '</small><div id="nmPreviewPrice"></div></div>'
      : '<small>Yukarıdan bir eşya arayıp seçin.</small>';
    var count = field('count');
    var stackable = !p || p.stackable;
    count.readOnly = !stackable;
    if (!stackable) count.value = 1;
    $('#nmCountHint').textContent = !p ? '' : (stackable
      ? 'Adet 1 ise oyuncu satın alırken miktar seçebilir (en fazla 200).'
      : 'Bu eşya istiflenemez; adet 1.');
    var timed = p && p.timeLimit !== null && p.timeLimit !== undefined;
    $('#nmTimeHint').textContent = timed
      ? 'Süreli eşya. Boş bırakılırsa oyunun kendi süresi kullanılır' + (p.timeLimit ? ' (' + durationText(p.timeLimit) + ').' : '.')
      : 'Süresiz eşyalarda boş bırakın. Girilirse değer ilk sokete yazılır.';
    updatePricePreview();
  }

  function setCurrency(value) {
    field('currency').value = value;
    $$('#nmFormCurrency button').forEach(function (b) { b.classList.toggle('active', b.dataset.value === value); });
    $('#nmBonusWrap').classList.toggle('d-none', value === 'em');
    updatePricePreview();
  }
  function discountFromPrices() {
    var price = int(field('price').value), old = int(field('oldPrice').value);
    $('#nmDiscount').value = old > price && price > 0 ? Math.floor((old - price) * 100 / old) : '';
    updatePricePreview();
  }
  function priceFromDiscount() {
    var p = Math.min(99, Math.max(0, int($('#nmDiscount').value)));
    var price = int(field('price').value), old = int(field('oldPrice').value);
    if (!p) { updatePricePreview(); return; }
    if (old > 0) {
      field('price').value = Math.max(1, Math.round(old * (100 - p) / 100));
    } else if (price > 0) {
      // eski fiyat yoksa mevcut fiyat eski fiyat olur
      field('oldPrice').value = price;
      field('price').value = Math.max(1, Math.round(price * (100 - p) / 100));
    }
    updatePricePreview();
  }
  function updatePricePreview() {
    var el = $('#nmPreviewPrice');
    if (!el) return;
    var cur = field('currency').value, price = int(field('price').value), old = int(field('oldPrice').value);
    if (!price) { el.innerHTML = ''; return; }
    var discount = old > price ? Math.floor((old - price) * 100 / old) : 0;
    el.innerHTML = (discount ? '<span class="nm-old">' + num(old) + '</span>' : '') +
      '<span class="nm-price ' + cur + '">' + num(price) + ' ' + cur.toUpperCase() + '</span>' +
      (discount ? ' <span class="nm-badge sale">-%' + discount + '</span>' : '');
  }

  function openModal(el) { el.classList.remove('d-none'); document.body.style.overflow = 'hidden'; }
  function closeModals() { $$('.nm-modal').forEach(function (m) { m.classList.add('d-none'); }); document.body.style.overflow = ''; }

  function openEditor(item) {
    form.reset();
    $('#nmEditorTitle').textContent = item ? 'Ürün #' + item.id + ' düzenle' : 'Yeni ürün';
    field('id').value = item ? item.id : 0;
    var cat = item ? item.cat : int($('#nmCat').value || 0);
    var sub = item ? item.sub : int($('#nmSub').value || 0);
    fillSelect(field('cat'), catOptions(), cat);
    fillSelect(field('sub'), subOptions(cat), sub);
    field('price').value = item ? item.price : '';
    field('oldPrice').value = item && item.oldPrice ? item.oldPrice : '';
    field('bonus').value = item && item.bonus ? item.bonus : '';
    field('count').value = item ? item.count : 1;
    field('status').value = item ? item.status : 1;
    showDuration(item ? item.duration : 0);
    buildSockets(item ? item.sockets : []);
    buildAttrs(item ? item.attrs : []);
    $('#nmItemSearch').value = '';
    $('#nmItemResults').classList.add('d-none');
    showProto(item && !item.missing ? { vnum: item.vnum, name: item.name, icon: item.icon, stackable: item.stackable, timeLimit: null } : null);
    setCurrency(item ? item.currency : (segValue('nmCurrency') || 'ep'));
    discountFromPrices();
    openModal($('#nmEditor'));
    if (item && !item.missing) {
      post('EsyaAra', { q: item.vnum }).then(function (r) {
        var p = r.rows.filter(function (x) { return x.vnum === item.vnum; })[0];
        if (p && int(field('id').value) === item.id && int(field('vnum').value) === item.vnum) showProto(p);
      }).catch(function () {});
    } else {
      $('#nmItemSearch').focus();
    }
  }

  var searchSeq = 0, results = [];
  var searchItem = debounce(function () {
    var q = $('#nmItemSearch').value.trim(), box = $('#nmItemResults'), seq = ++searchSeq;
    if (!q) { box.classList.add('d-none'); return; }
    post('EsyaAra', { q: q }).then(function (r) {
      if (seq !== searchSeq) return;
      results = r.rows;
      box.innerHTML = results.length ? results.map(function (p, n) {
        return '<button type="button" class="nm-result' + (n === 0 ? ' active' : '') + '" data-result="' + n + '">' + iconHtml(p.icon) +
          '<span><b>' + esc(p.name) + '</b><small>' + p.vnum + '</small></span></button>';
      }).join('') : '<div class="nm-empty">Eşya bulunamadı.</div>';
      box.classList.remove('d-none');
    }).catch(fail);
  }, 250);

  function pickResult(n) {
    if (!results[n]) return;
    showProto(results[n]);
    $('#nmItemSearch').value = '';
    $('#nmItemResults').classList.add('d-none');
  }

  function save(e) {
    e.preventDefault();
    if (!field('vnum').value) { notify('error', 'Önce bir eşya seçin'); $('#nmItemSearch').focus(); return; }
    if (int(field('price').value) < 1) { notify('error', 'Satış fiyatı yazın'); field('price').focus(); return; }
    field('duration').value = readDuration();
    var data = {};
    ['id', 'vnum', 'cat', 'sub', 'currency', 'price', 'oldPrice', 'bonus', 'count', 'duration', 'status'].forEach(function (k) { data[k] = field(k).value; });
    if (data.currency === 'em') data.bonus = 0;
    $$('#nmSockets .nm-socket').forEach(function (box, n) {
      var v = $('select', box).value;
      data['socket' + n] = v === 'custom' ? int($('input', box).value) : v;
    });
    $$('#nmAttrs .nm-attr').forEach(function (box, n) {
      data['type' + n] = $('select', box).value;
      data['value' + n] = int($('input', box).value);
    });
    var button = $('#nmSave');
    button.disabled = true;
    post('Kaydet', data).then(function (r) {
      notify('success', r.success);
      setPending(true);
      closeModals();
      return reload();
    }).catch(fail).then(function () { button.disabled = false; });
  }

  function rowAction(action, id, button) {
    var item = state.items.filter(function (i) { return i.id === id; })[0];
    if (!item) return;
    if (action === 'edit') { openEditor(item); return; }
    if (action === 'delete') {
      ask('Ürün silinsin mi?', '<b>' + esc(item.name) + '</b> (#' + id + ') kalıcı olarak silinir.', 'Sil').then(function (yes) {
        if (!yes) return;
        post('Sil', { id: id }).then(function (r) { notify('success', r.success); setPending(true); return reload(); }).catch(fail);
      });
      return;
    }
    button.disabled = true;
    if (action === 'toggle') {
      post('Durum', { id: id }).then(function (r) { notify('success', r.success); setPending(true); return reload(); })
        .catch(function (e) { button.disabled = false; fail(e); });
    } else if (action === 'copy') {
      post('Kopyala', { id: id }).then(function (r) {
        notify('success', r.success);
        setPending(true);
        return reload().then(function () {
          var copy = state.items.filter(function (i) { return i.id === r.id; })[0];
          if (copy && can.edit) openEditor(copy);
        });
      }).catch(fail).then(function () { button.disabled = false; });
    }
  }

  /* ------------------------------------------------------------ satis gecmisi */
  var salesSeq = 0;
  function loadSales() {
    var tbody = $('#nmSales');
    if (!tbody) return;
    var seq = ++salesSeq;
    post('Satislar', { q: $('#nmSalesSearch').value, currency: segValue('nmSalesCurrency'), page: state.salesPage }).then(function (r) {
      if (seq !== salesSeq) return;
      state.salesPage = r.page; state.salesPages = r.pages; state.stats = r.stats;
      renderStats();
      $('#nmSalesCount').textContent = num(r.total) + ' kayıt';
      $('#nmPage').textContent = r.page + ' / ' + r.pages;
      $('[data-act="prev"]').disabled = r.page <= 1;
      $('[data-act="next"]').disabled = r.page >= r.pages;
      tbody.innerHTML = r.rows.length ? r.rows.map(function (s) {
        var date = s.date.replace(/^(\d+)-(\d+)-(\d+) /, '$3.$2.$1 ');
        return '<tr><td>' + esc(date) + '</td><td><b>' + esc(s.player) + '</b></td><td>' + esc(s.login || '#' + s.accountId) + '</td>' +
          '<td><div class="nm-item">' + iconHtml(s.icon) + '<div><b>' + esc(s.item) + '</b><small>' + s.vnum + ' · ürün #' + s.shopId + '</small></div></div></td>' +
          '<td class="text-end">' + num(s.count) + '</td>' +
          '<td class="text-end"><span class="nm-price ' + s.currency + '">' + num(s.price) + ' ' + s.currency.toUpperCase() + '</span></td></tr>';
      }).join('') : '<tr><td colspan="6" class="nm-empty">Kayıtlı satış yok.</td></tr>';
    }).catch(function (e) {
      if ($('#nmLive')) $('#nmLive').checked = false;
      fail(e);
    });
  }

  /* ------------------------------------------------------------ ep / em yukleme */
  var accounts = [], accountSeq = 0;
  function selectAccount(a) {
    state.account = a;
    $('#nmLoadFields').classList.toggle('d-none', !a);
    $('#nmLoadSave').disabled = !a;
    if (a) $('#nmSelected').innerHTML = '<b>' + esc(a.login) + '</b> · Mevcut: ' + num(a.ep) + ' EP, ' + num(a.em) + ' EM';
    $$('#nmAccounts .nm-account').forEach(function (b) { b.classList.toggle('active', !!a && int(b.dataset.account) === a.id); });
  }
  var searchAccount = debounce(function () {
    var q = $('#nmAccountSearch').value.trim(), seq = ++accountSeq;
    selectAccount(null);
    if (q.length < 2) { $('#nmAccounts').innerHTML = ''; return; }
    post('OyuncuAra', { q: q }).then(function (r) {
      if (seq !== accountSeq) return;
      accounts = r.rows;
      $('#nmAccounts').innerHTML = accounts.length ? accounts.map(function (a) {
        return '<button type="button" class="nm-account" data-account="' + a.id + '"><span><b>' + esc(a.login) + '</b><small>' + esc(a.chars || 'karakter yok') + '</small></span>' +
          '<span class="text-end">' + num(a.ep) + ' EP<small>' + num(a.em) + ' EM</small></span></button>';
      }).join('') : '<div class="nm-empty">Hesap bulunamadı.</div>';
    }).catch(fail);
  }, 300);

  function submitLoad(e) {
    e.preventDefault();
    var f = e.target, a = state.account;
    if (!a) return;
    var ep = int(f.elements.ep.value), em = int(f.elements.em.value);
    if (ep < 0 || em < 0 || ep + em <= 0) { notify('error', 'Yüklenecek miktarı yazın'); return; }
    var button = $('#nmLoadSave');
    button.disabled = true;
    ask('Yükleme onayı', '<b>' + esc(a.login) + '</b> hesabına <b>' + num(ep) + ' EP</b> ve <b>' + num(em) + ' EM</b> eklenecek.', 'Yükle').then(function (yes) {
      if (!yes) { button.disabled = false; return; }
      post('Yukle', { account_id: a.id, ep: ep, em: em }).then(function (r) {
        notify('success', r.success);
        f.elements.ep.value = ''; f.elements.em.value = '';
        selectAccount(r.account);
      }).catch(function (err) { button.disabled = false; fail(err); });
    });
  }

  /* ------------------------------------------------------------ olaylar */
  fillSelect($('#nmCat'), [['', 'Tüm kategoriler']].concat(catOptions()), '');
  fillSelect($('#nmSub'), [['', 'Tüm alt kategoriler']], '');
  $('#nmSub').disabled = true;

  $('#nmCat').addEventListener('change', function () {
    var c = this.value;
    fillSelect($('#nmSub'), [['', 'Tüm alt kategoriler']].concat(c === '' ? [] : subOptions(c)), '');
    $('#nmSub').disabled = c === '';
    renderItems();
  });
  ['#nmSub', '#nmStatus', '#nmOnlyDiscount'].forEach(function (s) { $(s).addEventListener('change', renderItems); });
  $('#nmSearch').addEventListener('input', renderItems);

  $$('.nm-seg').forEach(function (seg) {
    seg.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) return;
      if (seg.id === 'nmFormCurrency') { setCurrency(b.dataset.value); return; }
      $$('button', seg).forEach(function (x) { x.classList.toggle('active', x === b); });
      if (seg.id === 'nmCurrency') renderItems();
      if (seg.id === 'nmSalesCurrency') { state.salesPage = 1; loadSales(); }
      if (b.dataset.tab) {
        $$('[data-pane]').forEach(function (p) { p.classList.toggle('d-none', p.dataset.pane !== b.dataset.tab); });
        if (b.dataset.tab === 'sales') loadSales();
      }
    });
  });

  root.addEventListener('click', function (e) {
    var t = e.target.closest('[data-act],[data-row],[data-close],[data-result],[data-account],[data-add]');
    if (!t) return;
    if (t.hasAttribute('data-close')) { closeModals(); return; }
    if (t.dataset.row) { rowAction(t.dataset.row, int(t.closest('tr').dataset.id), t); return; }
    if (t.dataset.result !== undefined) { pickResult(int(t.dataset.result)); return; }
    if (t.dataset.account) { selectAccount(accounts.filter(function (a) { return a.id === int(t.dataset.account); })[0]); return; }
    if (t.dataset.add) {
      var input = $('#nmLoadForm').elements[t.dataset.add];
      input.value = int(input.value) + int(t.dataset.value);
      return;
    }
    var act = t.dataset.act;
    if (act === 'new') openEditor(null);
    if (act === 'refresh') { reload().then(function () { notify('success', 'Liste yenilendi'); loadSalesIfOpen(); }).catch(fail); }
    if (act === 'send') {
      t.disabled = true;
      post('SunucuyaGonder').then(function (r) { notify('success', r.success); setPending(false); }).catch(fail).then(function () { t.disabled = false; });
    }
    if (act === 'load') {
      $('#nmLoadForm').reset(); $('#nmAccounts').innerHTML = ''; selectAccount(null);
      openModal($('#nmLoad')); $('#nmAccountSearch').focus();
    }
    if (act === 'prev') { state.salesPage--; loadSales(); }
    if (act === 'next') { state.salesPage++; loadSales(); }
  });

  function salesOpen() { var p = $('[data-pane="sales"]'); return p && !p.classList.contains('d-none'); }
  function loadSalesIfOpen() { if (salesOpen()) loadSales(); }

  form.addEventListener('submit', save);
  field('cat').addEventListener('change', function () { fillSelect(field('sub'), subOptions(this.value), 0); });
  field('price').addEventListener('input', discountFromPrices);
  field('oldPrice').addEventListener('input', discountFromPrices);
  $('#nmDiscount').addEventListener('change', priceFromDiscount);
  ['#nmDays', '#nmHours', '#nmMinutes'].forEach(function (s) { $(s).addEventListener('input', function () { durationTouched = true; }); });
  $('#nmItemSearch').addEventListener('input', searchItem);
  $('#nmItemSearch').addEventListener('keydown', function (e) {
    var list = $$('#nmItemResults .nm-result'), current = list.findIndex(function (x) { return x.classList.contains('active'); });
    if (e.key === 'Enter') { e.preventDefault(); if (list.length) pickResult(current < 0 ? 0 : current); }
    if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && list.length) {
      e.preventDefault();
      var next = (current + (e.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length;
      list.forEach(function (x, n) { x.classList.toggle('active', n === next); });
      list[next].scrollIntoView({ block: 'nearest' });
    }
  });

  if ($('#nmLoadForm')) {
    $('#nmLoadForm').addEventListener('submit', submitLoad);
    $('#nmAccountSearch').addEventListener('input', searchAccount);
    $('#nmAccountSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  }
  if ($('#nmSalesSearch')) {
    $('#nmSalesSearch').addEventListener('input', debounce(function () { state.salesPage = 1; loadSales(); }, 350));
    setInterval(function () {
      if (salesOpen() && $('#nmLive').checked && !document.hidden && state.salesPage === 1) loadSales();
    }, 10000);
  }
  document.addEventListener('keydown', function (e) {
    // onay penceresi acikken Esc yalnizca onu kapatsin
    if (e.key === 'Escape' && !document.querySelector('.swal2-container')) closeModals();
  });

  try { setPending(localStorage.getItem('nmPending') === '1'); } catch (e) {}
  renderStats();
  renderItems();
})();
