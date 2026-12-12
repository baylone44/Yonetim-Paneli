/* Sandik Icerikleri: liste, duzenleme penceresi ve sunucuya kayit. */
(function () {
  'use strict';
  var root = document.getElementById('sxRoot');
  if (!root) return;

  var PAGE = 60, MAX_ROWS = 255, MAX_COUNT = 2000, MAX_SPECIAL = 2000000000, MAX_WEIGHT = 1000000;
  var canEdit = root.getAttribute('data-can-edit') === '1';
  var url = {
    list: root.getAttribute('data-list'), detail: root.getAttribute('data-detail'),
    search: root.getAttribute('data-search'), save: root.getAttribute('data-save')
  };

  var chests = [], icons = {}, filter = 'all', shown = PAGE;
  var cur = null;   // acik sandik: {chest, rev, original, rows}
  var openSeq = 0, searchSeq = 0, searchTimer = null, results = [], resultIndex = -1, saving = false;

  var overlay = document.getElementById('sxOverlay');
  document.body.appendChild(overlay); // sayfa kapsayicisinin z-index'inden cikar

  function $(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function fold(s) {
    var map = { 'ş': 's', 'Ş': 's', 'ı': 'i', 'İ': 'i', 'I': 'i', 'ğ': 'g', 'Ğ': 'g', 'ü': 'u', 'Ü': 'u', 'ö': 'o', 'Ö': 'o', 'ç': 'c', 'Ç': 'c', 'â': 'a', 'î': 'i', 'û': 'u' };
    return String(s).replace(/[şŞıİIğĞüÜöÖçÇâîû]/g, function (c) { return map[c]; }).toLowerCase();
  }
  function icon(vnum, cls) {
    var src = vnum ? icons[vnum] : '';
    return '<span class="sx-ico ' + (cls || '') + '">' +
      (src ? '<img src="' + esc(src) + '" alt="" loading="lazy">' : (vnum ? '?' : '★')) + '</span>';
  }
  function mergeIcons(more) { Object.keys(more || {}).forEach(function (k) { icons[k] = more[k]; }); }

  function request(target, options) {
    options = options || {};
    options.credentials = 'same-origin';
    options.headers = { 'X-Requested-With': 'XMLHttpRequest' };
    return fetch(target, options).then(function (r) {
      return r.text().then(function (t) {
        try { return JSON.parse(t); } catch (e) {
          return { ok: false, error: 'Panel beklenmeyen yanıt verdi (HTTP ' + r.status + '). Oturum süresi dolmuş olabilir; sayfayı yenileyin.' };
        }
      });
    }).catch(function () { return { ok: false, error: 'Panele ulaşılamadı' }; });
  }

  function alertBox(type, title, html) {
    if (window.Swal) return Swal.fire({ icon: type, title: title, html: html, confirmButtonText: 'Tamam' });
    window.alert(title + '\n' + String(html || '').replace(/<[^>]+>/g, ' '));
    return Promise.resolve();
  }
  function ask(title, html, yes) {
    if (window.Swal) {
      return Swal.fire({ icon: 'question', title: title, html: html, showCancelButton: true, confirmButtonText: yes, cancelButtonText: 'Vazgeç' })
        .then(function (r) { return !!(r.isConfirmed || r.value === true); });
    }
    return Promise.resolve(window.confirm(title));
  }

  /* ---------- liste ---------- */
  function loadList() {
    $('sxReload').disabled = true;
    return request(url.list).then(function (res) {
      $('sxReload').disabled = false;
      var err = $('sxError');
      err.classList.toggle('d-none', !!res.ok);
      if (!res.ok) {
        err.textContent = 'Sandıklar okunamadı: ' + res.error;
        if (!chests.length) { $('sxGrid').innerHTML = '<div class="sx-empty">Liste alınamadı.</div>'; $('sxShown').textContent = '—'; }
        return;
      }
      chests = res.chests;
      mergeIcons(res.icons);
      chests.forEach(function (c) { c.search = fold(c.vnum + ' ' + c.name); });
      if (res.file.errors && res.file.errors.length) {
        err.classList.remove('d-none');
        err.textContent = 'Sunucu dosyasında bozuk satır var, kayıt yapılamaz: ' + res.file.errors.join(' | ');
      }
      paintEngine(res.engine);
      paintStats();
      paintGrid();
    });
  }

  function paintEngine(cores) {
    var box = $('sxEngine');
    var by = function (s) { return cores.filter(function (c) { return c.state === s; }).map(function (c) { return c.core; }); };
    var old = by('destek_yok'), restart = by('restart_gerekli'), html, warn = true;
    if (!cores.length) {
      html = '<b>Çalışan oyun core\'u yok.</b> Kaydedilen içerik sunucu açılırken okunur.';
    } else if (old.length) {
      html = '<b>Canlı yenileme motorda henüz etkin değil.</b> Kayıtlar dosyaya yazılır ama oyuna core\'lar güncel motorla yeniden başlatılınca yansır. (' + esc(old.join(', ')) + ')';
    } else if (restart.length) {
      html = '<b>Motor güncellendi, core\'ların bir kez yeniden başlatılması gerekiyor.</b> Sonrasında kayıtlar rebootsuz yansır. (' + esc(restart.join(', ')) + ')';
    } else {
      warn = false;
      html = '<b>Canlı yenileme aktif.</b> ' + cores.length + ' core dosyayı izliyor; kayıtlar yaklaşık 5 saniyede, oyuncular düşmeden yansır.';
    }
    box.innerHTML = '<div>' + html + '</div>';
    box.classList.toggle('is-warn', warn);
    box.classList.remove('d-none');
  }

  var FILTERS = {
    all: function () { return true; },
    full: function (c) { return c.count > 0; },
    empty: function (c) { return c.count === 0; },
    pct: function (c) { return c.group_type === 'pct'; }
  };

  function paintStats() {
    Object.keys(FILTERS).forEach(function (k) {
      root.querySelector('[data-stat="' + k + '"]').textContent = chests.filter(FILTERS[k]).length;
    });
  }

  function typeBadge(type) {
    if (type === 'pct') return '<span class="sx-badge pct">Yüzde</span>';
    if (type === 'normal') return '<span class="sx-badge normal">Tek ödül</span>';
    if (type) return '<span class="sx-badge">' + esc(type) + '</span>';
    return '<span class="sx-badge">İçerik yok</span>';
  }

  function paintGrid() {
    var q = fold($('sxQ').value.trim()), sort = $('sxSort').value;
    var list = chests.filter(function (c) { return FILTERS[filter](c) && (!q || c.search.indexOf(q) !== -1); });
    list.sort(function (a, b) {
      if (sort === 'name') return a.name.localeCompare(b.name, 'tr') || a.vnum - b.vnum;
      if (sort === 'count') return b.count - a.count || a.vnum - b.vnum;
      return a.vnum - b.vnum;
    });
    $('sxShown').textContent = list.length + ' sandık' + (list.length > shown ? ' · ilk ' + shown + ' gösteriliyor' : '');
    $('sxGrid').innerHTML = list.length ? list.slice(0, shown).map(function (c) {
      var preview = c.preview.map(function (v) { return icon(v, 'sx-ico-sm'); }).join('');
      if (c.count > c.preview.length) preview += '<span>+' + (c.count - c.preview.length) + '</span>';
      return '<button type="button" class="sx-chest' + (c.count ? '' : ' is-empty') + '" data-vnum="' + c.vnum + '">' +
        '<span class="sx-chest-top">' + icon(c.vnum) + '<span class="sx-chest-title"><b title="' + esc(c.name) + '">' + esc(c.name || 'İsimsiz') + '</b><span>#' + c.vnum + ' · ' + c.count + ' satır</span></span></span>' +
        '<span class="sx-preview">' + (c.count ? preview : 'Açıldığında ödül vermez') + '</span>' +
        '<span class="sx-badges">' + typeBadge(c.group_type) + (c.ignored ? '<span class="sx-badge warn" title="Oyunun okumadığı satırlar var">' + c.ignored + ' okunmayan satır</span>' : '') + '</span>' +
        '</button>';
    }).join('') : '<div class="sx-empty">Eşleşen sandık yok.</div>';
    $('sxMoreBox').classList.toggle('d-none', list.length <= shown);
  }

  root.addEventListener('error', hideBroken, true);
  overlay.addEventListener('error', hideBroken, true);
  function hideBroken(e) { if (e.target.tagName === 'IMG') e.target.replaceWith(document.createTextNode('?')); }

  $('sxReload').addEventListener('click', loadList);
  $('sxQ').addEventListener('input', function () { shown = PAGE; paintGrid(); });
  $('sxSort').addEventListener('change', paintGrid);
  $('sxMore').addEventListener('click', function () { shown += PAGE; paintGrid(); });
  Array.prototype.forEach.call(root.querySelectorAll('[data-filter]'), function (b) {
    b.addEventListener('click', function () {
      filter = b.getAttribute('data-filter');
      shown = PAGE;
      Array.prototype.forEach.call(root.querySelectorAll('[data-filter]'), function (x) { x.classList.toggle('active', x === b); });
      paintGrid();
    });
  });
  $('sxGrid').addEventListener('click', function (e) {
    var card = e.target.closest('[data-vnum]');
    if (card) openChest(parseInt(card.getAttribute('data-vnum'), 10));
  });

  /* ---------- duzenleme penceresi ---------- */
  function copyRow(r) {
    return { item: r.item, vnum: r.vnum, name: r.name, special: r.special, missing: r.missing, count: String(r.count), prob: String(r.prob), rare: r.rare === null ? null : String(r.rare) };
  }

  function openChest(vnum) {
    var seq = ++openSeq;
    var summary = chests.filter(function (c) { return c.vnum === vnum; })[0] || { vnum: vnum, name: '' };
    cur = null;
    $('sxName').textContent = summary.name || 'Sandık';
    $('sxMeta').innerHTML = '#' + vnum;
    $('sxIcon').innerHTML = icons[vnum] ? '<img src="' + esc(icons[vnum]) + '" alt="">' : '?';
    $('sxEditor').classList.add('d-none');
    $('sxLoading').classList.remove('d-none');
    $('sxLoading').textContent = 'İçerik sunucudan okunuyor...';
    overlay.classList.remove('d-none');
    document.body.classList.add('sx-lock');
    paintState();
    request(url.detail + '?vnum=' + vnum).then(function (res) {
      if (seq !== openSeq) return;
      if (!res.ok) { $('sxLoading').textContent = 'Okunamadı: ' + res.error; return; }
      mergeIcons(res.icons);
      showChest(res);
    });
  }

  function showChest(res) {
    var c = res.chest;
    cur = { chest: c, rev: res.rev, original: res.rows.map(copyRow), rows: res.rows.map(function (r, i) { var x = copyRow(r); x.from = i; return x; }) };
    $('sxName').textContent = c.name || 'İsimsiz sandık';
    $('sxIcon').innerHTML = icons[c.vnum] ? '<img src="' + esc(icons[c.vnum]) + '" alt="">' : '?';
    $('sxMeta').innerHTML = '<span>#' + c.vnum + '</span>' + typeBadge(c.group_type) + '<code>' + esc(c.item_type) + '</code>';
    $('sxLoading').classList.add('d-none');
    $('sxEditor').classList.remove('d-none');
    $('sxTypeBox').classList.toggle('d-none', !!c.group_type || !canEdit);
    var normalRadio = overlay.querySelector('input[name="sxType"][value="normal"]');
    if (normalRadio) normalRadio.checked = true;
    var warn = $('sxWarn'), messages = [];
    if (c.ignored) messages.push('Bu sandıkta oyunun <b>okumadığı ' + c.ignored + ' satır</b> var (255 sınırı, atlanan veya tekrarlanan sıra numarası). Aşağıda yalnızca oyunda geçerli satırlar gösterilir. Kaydederseniz okunmayan satırlar silinmez, dosyada # ile kapatılır.');
    if (!c.editable) messages.push('Bu grup tipi panelden düzenlenemez.');
    warn.classList.toggle('d-none', !messages.length);
    warn.innerHTML = messages.join('<br>');
    if ($('sxAdd')) $('sxAdd').classList.toggle('d-none', !c.editable);
    clearSearch();
    if ($('sxItemQ')) $('sxItemQ').value = '';
    paintRows();
  }

  function kind() {
    if (cur.chest.group_type) return cur.chest.group_type;
    var r = overlay.querySelector('input[name="sxType"]:checked');
    return r ? r.value : 'normal';
  }

  function countLimit(row) {
    if (row.item === 'mob' || row.item === 'group') return { min: 0, max: MAX_SPECIAL, label: 'No' };
    if (row.special) return { min: row.vnum ? 1 : 0, max: MAX_SPECIAL, label: 'Miktar' };
    return { min: 1, max: MAX_COUNT, label: 'Adet' };
  }

  function paintRows() {
    var editable = canEdit && cur.chest.editable;
    $('sxProbTitle').textContent = kind() === 'pct' ? 'Yüzde (%)' : 'Şans (ağırlık)';
    $('sxHint').innerHTML = kind() === 'pct'
      ? '<b>Yüzde sandığı:</b> her satır ayrı ayrı denenir. 100 = her açılışta kesin çıkar, 25 = %25 ihtimal.'
      : '<b>Tek ödül sandığı:</b> her açılışta bir satır çıkar. Çıkma oranı = satırın şansı ÷ tüm şansların toplamı.';
    $('sxRows').innerHTML = cur.rows.length ? cur.rows.map(function (r, i) {
      var dis = editable ? '' : ' disabled';
      var code = r.vnum ? '#' + r.vnum : 'özel: ' + r.item;
      var rare = r.rare === null ? '' : '<label class="sx-rare">Ek değer <input type="number" class="form-control" step="1" min="0" data-i="' + i + '" data-k="rare" value="' + esc(r.rare) + '" title="Dosyadaki 4. sütun (nadirlik; beceri kitabında beceri no)"' + dis + '></label>';
      return '<div class="sx-row" data-row="' + i + '">' +
        '<div class="sx-item">' + icon(r.vnum) + '<div><b>' + esc(r.name || r.item) + '</b><small class="' + (r.missing ? 'bad' : '') + '">' + esc(code) + (r.missing ? ' · item_proto\'da yok' : '') + '</small>' + rare + '</div></div>' +
        '<div><span class="sx-cell-label">' + countLimit(r).label + '</span><input type="number" class="form-control" step="1" data-i="' + i + '" data-k="count" value="' + esc(r.count) + '" aria-label="' + countLimit(r).label + '"' + dis + '></div>' +
        '<div><span class="sx-cell-label">Şans</span><input type="number" class="form-control" step="1" min="1" data-i="' + i + '" data-k="prob" value="' + esc(r.prob) + '" aria-label="Şans"' + dis + '></div>' +
        '<div class="sx-rate"><b></b><div class="sx-bar"><i></i></div></div>' +
        (editable ? '<button type="button" class="sx-del" data-del="' + i + '" title="Satırı sil" aria-label="Satırı sil"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg></button>' : '<span class="sx-del-ph"></span>') +
        '</div>';
    }).join('') : '<div class="sx-row"><div class="sx-empty">Henüz satır yok. Yukarıdan eşya ekleyin.</div></div>';
    paintState();
  }

  function isInt(s) { return /^-?\d{1,10}$/.test(s); }
  function sameRow(a, b) { return a.item === b.item && a.count === b.count && a.prob === b.prob && a.rare === b.rare; }

  function invalidFields(row) {
    var bad = [], old = row.from === undefined ? null : cur.original[row.from];
    var untouched = old && sameRow(old, row); // dosyadaki satir degismediyse oldugu gibi kabul
    var lim = countLimit(row), count = Number(row.count), prob = Number(row.prob);
    if (!isInt(row.count) || (!untouched && (count < lim.min || count > lim.max))) bad.push('count');
    if (!isInt(row.prob) || prob < 1 || (!untouched && (prob > MAX_WEIGHT || (kind() === 'pct' && prob > 100)))) bad.push('prob');
    if (row.rare !== null && (!isInt(row.rare) || (!untouched && (Number(row.rare) < 0 || Number(row.rare) > MAX_WEIGHT)))) bad.push('rare');
    return bad;
  }

  function diff() {
    var d = { added: 0, changed: 0, removed: 0 }, kept = {};
    cur.rows.forEach(function (r) {
      if (r.from === undefined) { d.added++; return; }
      kept[r.from] = true;
      if (!sameRow(cur.original[r.from], r)) d.changed++;
    });
    d.removed = cur.original.filter(function (r, i) { return !kept[i]; }).length;
    d.total = d.added + d.changed + d.removed;
    return d;
  }

  function percent(p) {
    return '%' + p.toLocaleString('tr-TR', { maximumFractionDigits: p < 1 ? 3 : 2 });
  }

  function paintState() {
    var note = $('sxNote'), save = $('sxSave'), undo = $('sxUndo');
    note.className = 'sx-foot-note';
    if (!cur) { note.textContent = ''; if (save) { save.disabled = true; undo.disabled = true; } return; }
    var pct = kind() === 'pct';
    var sum = cur.rows.reduce(function (s, r) { return s + Math.max(0, Number(r.prob) || 0); }, 0);
    var invalid = 0;
    cur.rows.forEach(function (r, i) {
      var el = $('sxRows').querySelector('[data-row="' + i + '"]');
      var bad = canEdit ? invalidFields(r) : [];
      if (bad.length) invalid++;
      el.classList.toggle('is-new', r.from === undefined);
      el.classList.toggle('is-changed', r.from !== undefined && !sameRow(cur.original[r.from], r));
      Array.prototype.forEach.call(el.querySelectorAll('input[data-k]'), function (input) {
        input.classList.toggle('is-invalid', bad.indexOf(input.getAttribute('data-k')) !== -1);
      });
      var p = Math.max(0, Number(r.prob) || 0);
      var rate = pct ? Math.min(100, p) : (sum ? p * 100 / sum : 0);
      el.querySelector('.sx-rate b').textContent = percent(rate);
      el.querySelector('.sx-bar i').style.width = Math.min(100, rate) + '%';
    });
    var d = diff();
    var summary = cur.rows.length + ' satır' + (pct ? '' : ' · toplam şans ' + sum.toLocaleString('tr-TR'));
    var problem = '';
    if (invalid) problem = invalid + ' satırda geçersiz değer var';
    else if (d.total && !cur.rows.length) problem = 'Sandık boş bırakılamaz (en az 1 satır)';
    else if (cur.rows.length > MAX_ROWS) problem = 'En fazla ' + MAX_ROWS + ' satır olabilir';
    if (problem) { note.textContent = problem; note.classList.add('is-bad'); }
    else if (d.total) { note.textContent = summary + ' · kaydedilmemiş: ' + describe(d); note.classList.add('is-dirty'); }
    else note.textContent = summary;
    if (save) {
      save.disabled = saving || !d.total || !!problem || !cur.chest.editable;
      undo.disabled = saving || !d.total;
    }
  }

  function describe(d) {
    var out = [];
    if (d.added) out.push(d.added + ' eklendi');
    if (d.changed) out.push(d.changed + ' değişti');
    if (d.removed) out.push(d.removed + ' silindi');
    return out.join(', ');
  }

  function isDirty() { return !!cur && diff().total > 0; }

  function closeDrawer() {
    if (saving) return;
    var done = function () {
      openSeq++;
      cur = null;
      clearSearch();
      overlay.classList.add('d-none');
      document.body.classList.remove('sx-lock');
    };
    if (!isDirty()) return done();
    ask('Kaydedilmemiş değişiklikler var', 'Kapatırsanız değişiklikler kaybolur.', 'Kapat').then(function (yes) { if (yes) done(); });
  }
  $('sxClose').addEventListener('click', closeDrawer);
  overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) closeDrawer(); });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || overlay.classList.contains('d-none') || document.querySelector('.swal2-container')) return;
    if (!$('sxResults') || $('sxResults').classList.contains('d-none')) closeDrawer(); else clearSearch();
  });
  window.addEventListener('beforeunload', function (e) { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });

  $('sxRows').addEventListener('input', function (e) {
    var k = e.target.getAttribute('data-k');
    if (!k || !cur || saving) return;
    cur.rows[Number(e.target.getAttribute('data-i'))][k] = e.target.value.trim();
    paintState();
  });
  $('sxRows').addEventListener('click', function (e) {
    var b = e.target.closest('[data-del]');
    if (!b || !cur || saving) return;
    cur.rows.splice(Number(b.getAttribute('data-del')), 1);
    paintRows();
  });
  Array.prototype.forEach.call(overlay.querySelectorAll('input[name="sxType"]'), function (r) {
    r.addEventListener('change', function () { if (cur) paintRows(); });
  });

  /* ---------- esya arama / ekleme ---------- */
  function clearSearch() {
    searchSeq++;
    clearTimeout(searchTimer);
    results = [];
    resultIndex = -1;
    if ($('sxResults')) $('sxResults').classList.add('d-none');
  }

  function paintResults() {
    var box = $('sxResults');
    box.innerHTML = results.length ? results.map(function (r, i) {
      return '<button type="button" class="sx-result' + (i === resultIndex ? ' active' : '') + '" data-r="' + i + '">' +
        icon(r.vnum, 'sx-ico-sm') + '<span>' + esc(r.name) + '</span><span>' + (r.vnum ? '#' + r.vnum : 'özel') + '</span></button>';
    }).join('') : '<div class="sx-result-none">Eşya bulunamadı.</div>';
    box.classList.remove('d-none');
    var active = box.querySelector('.active');
    if (active) active.scrollIntoView({ block: 'nearest' });
  }

  function addResult(r) {
    if (!r || !cur || saving) return;
    if (cur.rows.length >= MAX_ROWS) { alertBox('warning', 'Satır sınırı', 'Bir sandıkta en fazla ' + MAX_ROWS + ' satır olabilir.'); return; }
    var probs = cur.rows.map(function (x) { return Number(x.prob) || 0; }).sort(function (a, b) { return a - b; });
    var prob = probs.length ? Math.max(1, probs[Math.floor(probs.length / 2)]) : 10; // ortanca sans
    if (kind() === 'pct') prob = Math.min(100, prob);
    cur.rows.push({ item: r.item, vnum: r.vnum, name: r.name, special: r.special, missing: false, count: '1', prob: String(prob), rare: null });
    clearSearch();
    $('sxItemQ').value = '';
    paintRows();
    var input = $('sxRows').querySelector('[data-row="' + (cur.rows.length - 1) + '"] input[data-k="count"]');
    input.focus();
    input.select();
  }

  var itemQ = $('sxItemQ');
  if (itemQ) {
    itemQ.addEventListener('input', function () {
      clearSearch();
      var q = itemQ.value.trim();
      if (!q) return;
      var seq = searchSeq;
      searchTimer = setTimeout(function () {
        request(url.search + '?q=' + encodeURIComponent(q)).then(function (res) {
          if (seq !== searchSeq) return;
          if (!res.ok) { $('sxResults').innerHTML = '<div class="sx-result-none">' + esc(res.error) + '</div>'; $('sxResults').classList.remove('d-none'); return; }
          mergeIcons(res.icons);
          results = res.items;
          resultIndex = results.length ? 0 : -1;
          paintResults();
        });
      }, 250);
    });
    itemQ.addEventListener('keydown', function (e) {
      if (!results.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        resultIndex = (resultIndex + (e.key === 'ArrowDown' ? 1 : -1) + results.length) % results.length;
        paintResults();
      } else if (e.key === 'Enter') {
        e.preventDefault();
        addResult(results[resultIndex]);
      }
    });
    $('sxResults').addEventListener('click', function (e) {
      var b = e.target.closest('[data-r]');
      if (b) addResult(results[Number(b.getAttribute('data-r'))]);
    });
    overlay.addEventListener('click', function (e) { if (!e.target.closest('#sxAdd')) clearSearch(); });
  }

  /* ---------- kaydet ---------- */
  var STATES = {
    yuklendi: 'yeniden yükledi',
    hata: 'YÜKLEYEMEDİ (eski içerik geçerli)',
    yanit_yok: 'yanıt vermedi',
    restart_gerekli: 'yeniden başlatılmalı',
    destek_yok: 'canlı yenilemeyi desteklemiyor'
  };

  function report(res) {
    if (!res.changed) return alertBox('info', 'Değişiklik yok', 'Sunucudaki içerik zaten aynı.');
    var cores = res.engine || [];
    var loaded = cores.filter(function (c) { return c.state === 'yuklendi'; }).length;
    var list = cores.map(function (c) { return '<div><code>' + esc(c.core) + '</code> ' + esc(STATES[c.state] || c.state) + '</div>'; }).join('');
    var backup = '<div class="mt-2"><small>Sunucu yedeği:<br><code>' + esc(res.backup) + '</code></small></div>';
    if (cores.length && loaded === cores.length) {
      return alertBox('success', 'Kaydedildi ve oyuna yansıdı', loaded + ' core yeni içeriği rebootsuz yükledi.' + backup);
    }
    if (!cores.length) return alertBox('success', 'Dosyaya kaydedildi', 'Çalışan core yok; içerik sunucu açılırken okunur.' + backup);
    return alertBox('warning', 'Dosyaya kaydedildi, oyunda henüz tam yansımadı', list + backup);
  }

  function save() {
    if (!cur || saving) return;
    var d = diff(), snapshot = cur, type = kind();
    ask('Sunucuya gönderilsin mi?', '<b>' + esc(cur.chest.name) + '</b> (#' + cur.chest.vnum + ')<br>' + esc(describe(d)), 'Kaydet ve Gönder').then(function (yes) {
      if (!yes || cur !== snapshot) return;
      saving = true;
      $('sxSave').textContent = 'Gönderiliyor...';
      paintState();
      $('sxRows').style.pointerEvents = 'none';
      var form = new FormData();
      form.set(root.getAttribute('data-csrf-name'), root.getAttribute('data-csrf-hash'));
      form.set('vnum', cur.chest.vnum);
      form.set('rev', cur.rev);
      form.set('group_type', type);
      form.set('rows', JSON.stringify(cur.rows.map(function (r) {
        return { item: r.item, count: Number(r.count), prob: Number(r.prob), rare: r.rare === null ? null : Number(r.rare) };
      })));
      request(url.save, { method: 'POST', body: form }).then(function (res) {
        saving = false;
        $('sxSave').textContent = 'Kaydet ve Sunucuya Gönder';
        $('sxRows').style.pointerEvents = '';
        if (!res.ok) {
          paintState();
          alertBox('error', 'Kaydedilemedi', esc(res.error));
          return;
        }
        var vnum = cur.chest.vnum;
        cur = null; // artik kaydedildi
        report(res);
        openChest(vnum);
        loadList();
      });
    });
  }

  if ($('sxSave')) {
    $('sxSave').addEventListener('click', save);
    $('sxUndo').addEventListener('click', function () {
      if (!cur) return;
      cur.rows = cur.original.map(function (r, i) { var x = copyRow(r); x.from = i; return x; });
      paintRows();
    });
  }

  loadList();
})();
