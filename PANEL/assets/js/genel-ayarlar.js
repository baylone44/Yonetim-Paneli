/* Genel Ayarlar: yalnizca degisen ayarlar gonderilir. */
(function () {
  'use strict';
  var root = document.getElementById('gaRoot');
  if (!root) return;

  var data = JSON.parse(document.getElementById('gaData').textContent);
  var flags = data.flags || {};
  var config = data.config || { ok: false };
  var busy = false;
  var TABS = ['oranlar', 'bonuslar', 'kurallar', 'sunucu'];

  function all(sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); }
  function one(sel, ctx) { return (ctx || root).querySelector(sel); }
  function pane(tab) { return one('[data-pane="' + tab + '"]'); }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /* ---------- sekmeler ---------- */
  function showTab(tab) {
    if (TABS.indexOf(tab) === -1) tab = TABS[0];
    all('[data-tab]').forEach(function (b) {
      var on = b.getAttribute('data-tab') === tab;
      b.classList.toggle('active', on);
      b.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    all('[data-pane]').forEach(function (p) { p.classList.toggle('d-none', p.getAttribute('data-pane') !== tab); });
  }
  all('[data-tab]').forEach(function (b) {
    b.addEventListener('click', function () {
      var tab = b.getAttribute('data-tab');
      showTab(tab);
      history.replaceState(null, '', '#' + tab);
    });
  });

  /* ---------- canli ayarlar ---------- */
  var sync = one('#gaSync');

  function flagInput(name) { return one('input[data-flag="' + name + '"]'); }

  function paintFlags(tab) {
    all('[data-flag]', pane(tab)).forEach(function (el) {
      var name = el.getAttribute('data-flag');
      // kaydi olmayan harita bayragi 0 sayilir
      if (!flags[name] && name.indexOf('map_') === 0 && Object.keys(flags).length) flags[name] = { value: 0, saved: false };
      var f = flags[name];
      el.value = f ? f.value : '';
      if (!f) el.disabled = true;
    });
  }

  function premiumsEqual() {
    return all('input[data-premium-of]').every(function (el) {
      var p = flags[el.getAttribute('data-flag')];
      var n = flags[el.getAttribute('data-premium-of')];
      return p && n && p.value === n.value;
    });
  }

  function applySync() {
    if (!sync) return;
    all('input[data-premium-of]').forEach(function (el) {
      var f = flags[el.getAttribute('data-flag')];
      if (sync.checked) el.value = flagInput(el.getAttribute('data-premium-of')).value;
      el.disabled = sync.checked || sync.disabled || !f;
    });
  }

  function resetSync() {
    if (!sync) return;
    var known = Object.keys(flags).length > 0;
    sync.checked = known && premiumsEqual();
    one('#gaSyncNote').classList.toggle('d-none', !known || sync.checked);
  }

  function paintRanges() {
    all('[data-range]').forEach(function (r) {
      var name = r.getAttribute('data-range');
      var v = flagInput(name).value;
      r.value = v === '' ? 0 : v;
      one('[data-mult="' + name + '"]').textContent =
        v === '' ? '—' : (Number(v) / 100).toLocaleString('tr-TR', { maximumFractionDigits: 2 }) + '×';
    });
  }

  function validNumber(el) {
    var v = el.value;
    if (el.tagName === 'SELECT') return v !== '';
    return /^\d{1,6}$/.test(v) && Number(v) >= Number(el.min) && Number(v) <= Number(el.max);
  }

  function flagChanges(tab) {
    var changes = [];
    var invalid = false;
    all('[data-flag]', pane(tab)).forEach(function (el) {
      var name = el.getAttribute('data-flag');
      var f = flags[name];
      el.classList.remove('is-dirty', 'is-invalid');
      if (!f) return;
      if (el.value === String(f.value)) return;
      if (!validNumber(el)) {
        el.classList.add('is-invalid');
        invalid = true;
        return;
      }
      el.classList.add('is-dirty');
      changes.push({ key: name, label: el.getAttribute('data-label'), old: optionText(el, String(f.value)), value: String(Number(el.value)),
        shown: el.tagName === 'SELECT' ? el.options[el.selectedIndex].text : '' });
    });
    return { changes: changes, invalid: invalid };
  }

  /* ---------- CONFIG ---------- */
  function coreSummary(key, def) {
    var perCore = (config.values && config.values[key]) || {};
    var groups = [];
    var index = {};
    var unset = 0;
    var total = 0;
    (config.cores || []).forEach(function (core) {
      var raw = perCore[core];
      var isUnset = raw === null || raw === undefined;
      var value = isUnset ? def : raw;
      total++;
      if (isUnset) unset++;
      if (!Object.prototype.hasOwnProperty.call(index, '$' + value)) {
        index['$' + value] = groups.length;
        groups.push({ value: value, cores: [] });
      }
      groups[index['$' + value]].cores.push(core);
    });
    return { groups: groups, mixed: groups.length > 1, unset: unset, total: total };
  }

  function paintConfig() {
    if (!config.ok) return;
    all('[data-key]').forEach(function (el) {
      var key = el.getAttribute('data-key');
      var info = coreSummary(key, el.getAttribute('data-default'));
      var note = one('[data-cores="' + key + '"]');
      var current = info.mixed || !info.groups.length ? '' : info.groups[0].value;
      el.setAttribute('data-current', current);
      el.setAttribute('data-mixed', info.mixed ? '1' : '0');
      el.value = current;
      if (el.tagName === 'INPUT') el.placeholder = info.mixed ? 'Core\'larda farklı: boş bırakırsanız değişmez' : '';
      note.classList.toggle('is-mixed', info.mixed);
      if (info.mixed) {
        note.innerHTML = info.groups.map(function (g) {
          return '<span>' + esc(g.value) + ' → ' + esc(g.cores.join(', ')) + '</span>';
        }).join('');
      } else if (info.unset === info.total) {
        note.textContent = 'CONFIG\'de yazılı değil; oyunun varsayılanı gösteriliyor.';
      } else {
        note.textContent = '';
      }
    });
  }

  function configChanges() {
    var changes = [];
    var invalid = false;
    all('[data-key]').forEach(function (el) {
      var value = el.value.trim();
      var current = el.getAttribute('data-current') || '';
      var box = el.closest('.ga-field');
      el.classList.remove('is-dirty', 'is-invalid');
      box.classList.remove('is-dirty');
      var badNumber = el.type === 'number' && el.validity.badInput;
      if (!badNumber && (value === '' || value === current)) return;
      if (badNumber || (el.type === 'number' && !validNumber(el))) {
        el.classList.add('is-invalid');
        invalid = true;
        return;
      }
      el.classList.add('is-dirty');
      box.classList.add('is-dirty');
      var shown = el.tagName === 'SELECT' ? el.options[el.selectedIndex].text : value;
      changes.push({
        key: el.getAttribute('data-key'),
        label: el.getAttribute('data-label'),
        old: el.getAttribute('data-mixed') === '1' ? 'farklı' : optionText(el, current),
        value: value,
        shown: shown
      });
    });
    return { changes: changes, invalid: invalid };
  }

  function optionText(el, value) {
    if (el.tagName !== 'SELECT') return value;
    var found = Array.prototype.filter.call(el.options, function (o) { return o.value === value; })[0];
    return found ? found.text : value;
  }

  /* ---------- ortak ---------- */
  function changesFor(tab) { return tab === 'sunucu' ? configChanges() : flagChanges(tab); }

  /* ---------- kaydirma cubuklari ---------- */
  // Sayi kutusu degeri tutmaya devam eder (gizli); kullanici yalnizca cubugu kullanir.
  // ad => [cubugun ust siniri, adim]
  var SLIDER = {
    guild_withdraw_delay: [60, 1], guild_disband_delay: [60, 1], fish_miss_pct: [200, 5],
    return_days: [90, 1], return_hours: [168, 1], crowd_count: [1000, 5],
    user_limit: [32768, 128], CHANNEL_BUSY_MAX: [3000, 10], CHANNEL_FULL_MAX: [3000, 10],
    VIEW_RANGE: [50000, 500], pc_max_movement_speed: [600, 10], mob_max_movement_speed: [600, 10]
  };

  function sliderSpec(el) {
    var name = el.getAttribute('data-flag') || el.getAttribute('data-key') || el.id;
    var max = Number(el.max);
    var spec = SLIDER[name] || [max, max > 150 ? 5 : 1];
    return { min: Number(el.min) || 0, max: spec[0], step: spec[1] };
  }

  function buildSlider(el) {
    var group = el.closest('.input-group');
    var unit = group ? Array.prototype.map.call(group.querySelectorAll('.input-group-text'), function (s) {
      return s.textContent.trim();
    }).join(' ') : '';
    // "Ek EXP +%" gibi on yazilar cubugun ustunde kalsin
    var caption = /^Ek /.test(unit) ? unit.replace(/\s*\+%$/, '') : '';
    if (caption) unit = '+%';
    var spec = sliderSpec(el);
    var box = document.createElement('div');
    box.className = 'ga-slider';
    box.innerHTML = (caption ? '<span class="ga-slider-cap">' + esc(caption) + '</span>' : '') +
      '<button type="button" class="ga-step" data-dir="-1" aria-label="Azalt">−</button>' +
      '<input type="range" class="form-range" min="' + spec.min + '" max="' + spec.max + '" step="' + spec.step + '">' +
      '<button type="button" class="ga-step" data-dir="1" aria-label="Artır">+</button>' +
      '<output></output>';
    var anchor = group || el;
    anchor.parentNode.insertBefore(box, anchor.nextSibling);
    anchor.classList.add('d-none');

    var range = box.querySelector('input[type="range"]');
    range.setAttribute('aria-label', el.getAttribute('data-label') || el.getAttribute('aria-label') || 'Değer');
    range.addEventListener('input', function () { el.value = range.value; });
    all('.ga-step', box).forEach(function (b) {
      b.addEventListener('click', function () {
        var from = el.value === '' ? Number(el.getAttribute('data-default') || spec.min) : Number(el.value);
        var next = from + Number(b.getAttribute('data-dir')) * spec.step;
        el.value = Math.min(Number(el.max), Math.max(spec.min, next));
        el.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
    el.gaSlider = { box: box, range: range, unit: unit, spec: spec };
  }

  function paintSliders() {
    all('input[type="number"]').forEach(function (el) {
      if (!el.gaSlider) buildSlider(el);
      var s = el.gaSlider;
      var value = el.value === '' ? null : Number(el.value);
      var shown = value === null ? Number(el.getAttribute('data-default') || s.spec.min) : value;
      s.range.max = Math.max(s.spec.max, shown);
      s.range.value = shown;
      s.range.disabled = el.disabled;
      all('.ga-step', s.box).forEach(function (b) { b.disabled = el.disabled; });
      var text;
      if (value === null) text = el.getAttribute('data-mixed') === '1' ? 'farklı' : '—';
      else if (value === 0 && el.getAttribute('data-zero')) text = el.getAttribute('data-zero');
      else if (s.unit === '%' || s.unit === '+%') text = s.unit + value.toLocaleString('tr-TR');
      else text = value.toLocaleString('tr-TR') + (s.unit ? ' ' + s.unit : '');
      s.box.querySelector('output').textContent = text;
      ['is-dirty', 'is-invalid'].forEach(function (c) { s.box.classList.toggle(c, el.classList.contains(c)); });
    });
  }

  /* ---------- iki secenekli dugmeler (deger gizli select'te) ---------- */
  function paintChoices() {
    all('[data-choice]').forEach(function (box) {
      var select = one('select[data-flag="' + box.getAttribute('data-choice') + '"]');
      all('button', box).forEach(function (b) {
        var on = b.getAttribute('data-value') === select.value;
        b.classList.toggle('active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      box.classList.toggle('is-dirty', select.classList.contains('is-dirty'));
    });
  }
  all('[data-choice] button').forEach(function (b) {
    b.addEventListener('click', function () {
      var select = one('select[data-flag="' + b.parentNode.getAttribute('data-choice') + '"]');
      select.value = b.getAttribute('data-value');
      select.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });

  /* ---------- su an aktif olanlar ---------- */
  var defaults = data.defaults || {};
  var NEUTRAL_100 = ['metin_gold', 'metin_item', 'gold10_rate', 'fish_miss_pct'];
  var lastActive = null;

  function normalValue(name) { return defaults[name] === undefined ? 0 : defaults[name]; }

  function activeFlags() {
    return Object.keys(flags).filter(function (name) {
      var value = flags[name].value;
      if (name.indexOf('boost_') === 0) return false;
      if (value === 100 && NEUTRAL_100.indexOf(name) !== -1) return false;
      return value !== normalValue(name);
    });
  }

  function boostLeft() {
    var until = flags.boost_until ? flags.boost_until.value : 0;
    return until - (Math.floor(Date.now() / 1000) + ((data.now || 0) - pageLoaded));
  }
  var pageLoaded = Math.floor(Date.now() / 1000);

  function describe(name) {
    var el = one('[data-flag="' + name + '"]');
    var value = flags[name].value;
    if (!el) return { label: name, text: String(value) };
    var label = el.getAttribute('data-label');
    if (el.tagName === 'SELECT') return { label: label, text: optionText(el, String(value)) };
    var unit = el.gaSlider ? el.gaSlider.unit : '';
    var text = value.toLocaleString('tr-TR');
    if (unit === '%' || unit === '+%') text = unit + text;
    else if (unit) text += ' ' + unit;
    else if (el.closest('[data-pane="oranlar"]')) text = '%' + text;
    return { label: label, text: text };
  }

  function paintActive() {
    var box = one('#gaActive');
    var items = activeFlags().map(function (name) {
      var d = describe(name);
      return '<span class="ga-pill"><b>' + esc(d.label) + '</b> ' + esc(d.text) + '</span>';
    });
    if (boostLeft() > 0) {
      var parts = [['boost_exp', 'EXP'], ['boost_item', 'eşya'], ['boost_gold', 'yang']].filter(function (p) {
        return flags[p[0]] && flags[p[0]].value;
      }).map(function (p) { return p[1] + ' +%' + flags[p[0]].value; });
      items.unshift('<span class="ga-pill is-boost"><b>Süreli bonus</b> ' + esc(parts.join(', ')) + '</span>');
    }
    var html = Object.keys(flags).length
      ? (items.join('') || '<span class="ga-hint">Her şey normal.</span>')
      : '<span class="ga-hint">Ayarlar okunamadı.</span>';
    if (html !== lastActive) {
      box.innerHTML = html;
      lastActive = html;
    }
    var reset = one('#gaResetAll');
    if (reset) {
      reset.classList.toggle('d-none', items.length === 0);
      reset.disabled = busy;
    }
  }

  function resetAll() {
    if (busy) return;
    var changes = activeFlags().map(function (name) {
      var d = describe(name);
      return { key: name, label: d.label, old: d.text, value: String(normalValue(name)) };
    });
    var boosting = boostLeft() > 0;
    var html = '<ul class="text-start">' + (boosting ? '<li><b>Süreli bonus</b> bitirilecek</li>' : '') +
      changes.map(function (c) { return '<li><b>' + esc(c.label) + '</b>: ' + esc(c.old) + ' → normal</li>'; }).join('') +
      '</ul><p class="text-warning mb-1">Değişiklik şu an oyunda olan herkesi anında etkiler. CONFIG ayarlarına dokunulmaz.</p>';
    ask('Hepsi normale dönsün mü?', html, 'Normale döndür').then(function (yes) {
      if (!yes) return;
      busy = true;
      refresh();
      var chain = Promise.resolve({ ok: true, confirmed: true, msg: '' });
      if (boosting) {
        chain = post(root.getAttribute('data-boost'), 'flags', [], { bitir: '1', duyur: '0' });
      }
      chain.then(function (first) {
        if (first.flags) flags = first.flags;
        if (!first.ok || !changes.length) return first;
        return post(root.getAttribute('data-live'), 'flags', changes);
      }).then(function (j) {
        if (j.flags) flags = j.flags;
        notify(j.ok ? (j.confirmed ? 'success' : 'warning') : 'error', j.ok && j.confirmed ? 'Ayarlar normale döndürüldü.' : j.msg);
      }).catch(function () {
        notify('error', 'Yanıt alınamadı. Sayfayı yenileyip kontrol edin.');
      }).then(function () {
        busy = false;
        ['oranlar', 'bonuslar', 'kurallar'].forEach(paintFlags);
        resetSync();
        applySync();
        paintBoost();
        refresh();
      });
    });
  }
  if (one('#gaResetAll')) one('#gaResetAll').addEventListener('click', resetAll);

  /* ---------- CONFIG: kaydet ve yeniden baslat ---------- */
  function paintRebootButton() {
    var b = one('#gaSaveReboot');
    if (!b) return;
    var result = configChanges();
    b.disabled = busy || result.invalid || !result.changes.length;
  }

  function saveAndReboot() {
    if (busy) return;
    var result = configChanges();
    if (result.invalid || !result.changes.length) return;
    var seconds = '60';
    var html = confirmHtml('sunucu', result.changes) +
      '<label class="d-block text-start mt-2">Oyunculara geri sayım<select class="form-select" id="gaRebootSec">' +
      '<option value="30">30 saniye</option><option value="60" selected>1 dakika</option><option value="180">3 dakika</option>' +
      '<option value="300">5 dakika</option></select></label>';
    var onPick = function (e) { if (e.target.id === 'gaRebootSec') seconds = e.target.value; };
    document.addEventListener('change', onPick);
    ask('Kaydedilip sunucu yeniden başlatılsın mı?', html, 'Kaydet ve yeniden başlat').then(function (yes) {
      document.removeEventListener('change', onPick);
      if (!yes) return;
      busy = true;
      refresh();
      post(root.getAttribute('data-config'), 'config', result.changes).then(function (saved) {
        if (saved.config && saved.config.ok) { config = saved.config; paintConfig(); }
        if (!saved.ok) { notify('error', saved.msg); return; }
        return post(root.getAttribute('data-reboot'), 'flags', [],
          { seconds: seconds, mode: 'reboot', bring: 'running', lock: '1', force: '0' }).then(function (r) {
          if (!r.ok) {
            notify('error', 'CONFIG kaydedildi ancak yeniden başlatma başlamadı: ' + (r.error || r.msg || 'bilinmeyen hata'));
            return;
          }
          offerCancel(seconds);
        });
      }).catch(function () {
        notify('error', 'Yanıt alınamadı. Anasayfa\'dan sunucu durumunu kontrol edin.');
      }).then(function () { busy = false; refresh(); });
    });
  }

  function offerCancel(seconds) {
    var text = 'CONFIG kaydedildi. Sunucu ' + seconds + ' saniye sonra yeniden başlayacak.';
    if (!window.Swal) { alert(text); return; }
    Swal.fire({ icon: 'success', text: text, showCancelButton: true, confirmButtonText: 'Tamam', cancelButtonText: 'Geri sayımı iptal et' })
      .then(function (r) {
        if (r.dismiss !== 'cancel' && !(Swal.DismissReason && r.dismiss === Swal.DismissReason.cancel)) return;
        post(root.getAttribute('data-reboot-cancel'), 'flags', []).then(function (j) {
          notify(j.ok ? 'success' : 'error', j.ok ? 'Yeniden başlatma iptal edildi. CONFIG kayıtlı kaldı.' : (j.error || j.msg || 'İptal edilemedi'));
        });
      });
  }
  if (one('#gaSaveReboot')) one('#gaSaveReboot').addEventListener('click', saveAndReboot);

  function refresh() {
    paintRanges();
    TABS.forEach(function (tab) {
      var result = changesFor(tab);
      var n = result.changes.length;
      var count = one('[data-count="' + tab + '"]');
      count.textContent = n;
      count.classList.toggle('d-none', n === 0);
      var note = one('[data-note="' + tab + '"]');
      if (!note) return;
      note.textContent = result.invalid ? 'Geçersiz değer var' : (n ? n + ' değişiklik bekliyor' : 'Değişiklik yok');
      note.classList.toggle('is-dirty', n > 0 || result.invalid);
      one('[data-save="' + tab + '"]').disabled = busy || result.invalid || n === 0;
      one('[data-reset="' + tab + '"]').disabled = busy || (!result.invalid && n === 0);
    });
    paintStats();
    paintSliders();
    paintChoices();
    paintActive();
    paintRebootButton();
  }

  function paintStats() {
    ['mob_exp', 'mob_item', 'mob_gold'].forEach(function (name) {
      one('[data-stat="' + name + '"]').textContent = flags[name] ? '%' + flags[name].value : '—';
    });
    var level = '—';
    var input = one('[data-key="MAX_LEVEL"]');
    if (config.ok && input) {
      var info = coreSummary('MAX_LEVEL', input.getAttribute('data-default'));
      level = info.groups.map(function (g) { return g.value; }).join(' / ') || '—';
    }
    one('[data-stat="MAX_LEVEL"]').textContent = level;
  }

  function notify(icon, msg) {
    if (window.Swal) {
      Swal.fire({ icon: icon, text: msg, timer: icon === 'success' ? 3500 : undefined, showConfirmButton: icon !== 'success' });
      return;
    }
    alert(msg);
  }

  function ask(title, html, button) {
    if (window.Swal) {
      return Swal.fire({
        icon: 'question', title: title, html: html, showCancelButton: true,
        confirmButtonText: button, cancelButtonText: 'Vazgeç'
      }).then(function (r) { return !!r.value; });
    }
    var tmp = document.createElement('div');
    tmp.innerHTML = html.replace(/<\/(li|p)>/g, '\n</$1>');
    return Promise.resolve(window.confirm(title + '\n\n' + tmp.textContent));
  }

  function confirmHtml(tab, changes) {
    var html = '<ul class="text-start">' + changes.map(function (c) {
      return '<li><b>' + esc(c.label) + '</b>: ' + esc(c.old) + ' → ' + esc(c.shown || c.value) + '</li>';
    }).join('') + '</ul>';
    var warnings = [];
    if (tab === 'oranlar' && changes.some(function (c) { return c.value === '0'; })) {
      warnings.push('0 yazılan oran oyunda tamamen kapanır (o kazanç veya hasar sıfır olur).');
    }
    if (tab === 'sunucu') {
      var busyEl = one('[data-key="CHANNEL_BUSY_MAX"]');
      var fullEl = one('[data-key="CHANNEL_FULL_MAX"]');
      if (busyEl.value && fullEl.value && Number(fullEl.value) <= Number(busyEl.value)) {
        warnings.push('"Dolu" eşiği "Yoğun" eşiğinden büyük olmalı.');
      }
      warnings.push('Tüm oyun core\'larının CONFIG dosyası güncellenir. Etkisi yeniden başlatmadan sonra görülür.');
    } else {
      warnings.push('Değişiklik şu an oyunda olan herkesi anında etkiler.');
    }
    return html + warnings.map(function (w) { return '<p class="text-warning mb-1">' + esc(w) + '</p>'; }).join('');
  }

  function post(url, field, changes, extra) {
    var fd = new FormData();
    Object.keys(extra || {}).forEach(function (k) { fd.set(k, extra[k]); });
    fd.set(root.getAttribute('data-csrf-name'), root.getAttribute('data-csrf-hash'));
    changes.forEach(function (c) { fd.set(field + '[' + c.key + ']', c.value); });
    return fetch(url, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); });
  }

  function save(tab) {
    if (busy) return;
    var result = changesFor(tab);
    if (result.invalid || !result.changes.length) return;
    var isConfig = tab === 'sunucu';
    var button = one('[data-save="' + tab + '"]');
    var label = button.textContent;

    ask(isConfig ? 'CONFIG dosyalarına yazılsın mı?' : 'Canlı oyuna uygulansın mı?',
      confirmHtml(tab, result.changes), isConfig ? 'Yaz' : 'Uygula').then(function (yes) {
      if (!yes) return;
      busy = true;
      refresh();
      button.textContent = 'Gönderiliyor…';
      var url = root.getAttribute(isConfig ? 'data-config' : 'data-live');
      var announce = tab === 'oranlar' && one('#gaAnnounce') && one('#gaAnnounce').checked;
      post(url, isConfig ? 'config' : 'flags', result.changes, announce ? { duyur: '1' } : {}).then(function (j) {
        if (isConfig) {
          if (j.config) {
            if (j.config.ok) { config = j.config; paintConfig(); }
          }
          notify(j.ok ? 'success' : 'error', j.msg);
        } else {
          if (j.flags) {
            flags = j.flags;
            paintFlags(tab);
            if (tab === 'oranlar') { resetSync(); applySync(); }
          }
          notify(j.ok ? (j.confirmed ? 'success' : 'warning') : 'error', j.msg);
        }
      }).catch(function () {
        notify('error', 'Yanıt alınamadı. Oturum süresi dolmuş olabilir; sayfayı yenileyip değerleri kontrol edin.');
      }).then(function () {
        busy = false;
        button.textContent = label;
        refresh();
      });
    });
  }

  function reset(tab) {
    if (tab === 'sunucu') {
      paintConfig();
    } else {
      paintFlags(tab);
      if (tab === 'bonuslar') loadMaps();
      if (tab === 'oranlar') { resetSync(); applySync(); }
    }
    refresh();
  }

  /* ---------- olaylar ---------- */
  root.addEventListener('input', function (e) {
    var el = e.target;
    if (el.hasAttribute('data-range')) {
      flagInput(el.getAttribute('data-range')).value = el.value;
    }
    if (el !== sync) applySync();
    refresh();
  });
  if (sync) {
    sync.addEventListener('change', function () {
      one('#gaSyncNote').classList.add('d-none');
      applySync();
      refresh();
    });
  }
  all('[data-preset]').forEach(function (b) {
    b.addEventListener('click', function () {
      all('[data-range]').forEach(function (r) {
        var input = flagInput(r.getAttribute('data-range'));
        // Canavar hasari "oran artir" paketine dahil degil: 2x paket oyunu zorlastirmamali.
        if (!input.disabled && r.getAttribute('data-range') !== 'mob_dam') input.value = b.getAttribute('data-preset');
      });
      applySync();
      refresh();
    });
  });
  all('[data-save]').forEach(function (b) { b.addEventListener('click', function () { save(b.getAttribute('data-save')); }); });
  all('[data-reset]').forEach(function (b) { b.addEventListener('click', function () { reset(b.getAttribute('data-reset')); }); });

  /* ---------- harita bonusu ---------- */
  var MAPS = {};
  all('#gaMapIndex option').forEach(function (o) { if (o.value) MAPS[o.value] = o.textContent; });

  function addMap(index) {
    var box = one('#gaMaps');
    if (one('[data-map="' + index + '"]')) return;
    var div = document.createElement('div');
    div.className = 'ga-field';
    div.setAttribute('data-map', index);
    var title = 'Harita ' + index + (MAPS[index] ? ' - ' + MAPS[index] : '');
    div.innerHTML = '<div class="ga-name">' + esc(title) + '</div>' + ['exp', 'item'].map(function (kind) {
      var flag = 'map_' + kind + '_' + index;
      var label = kind === 'exp' ? 'Ek EXP' : 'Ek eşya';
      if (!flags[flag]) flags[flag] = { value: 0, saved: false };
      return '<div class="input-group mb-1"><span class="input-group-text">' + label + ' +%</span>' +
        '<input type="number" class="form-control" min="0" max="1000" step="1" data-flag="' + flag + '" data-label="' +
        esc(title + ' ' + label) + '" value="' + flags[flag].value + '"' +
        (root.getAttribute('data-can-edit') === '1' ? '' : ' disabled') + '></div>';
    }).join('');
    box.appendChild(div);
  }

  function loadMaps() {
    Object.keys(flags).forEach(function (name) {
      var m = /^map_(exp|item)_(\d+)$/.exec(name);
      if (m && flags[name].value > 0) addMap(Number(m[2]));
    });
  }

  if (one('#gaMapAdd')) {
    one('#gaMapAdd').addEventListener('click', function () {
      var n = Number(one('#gaMapIndex').value);
      if (n) { addMap(n); one('#gaMapIndex').value = ''; refresh(); }
    });
  }

  /* ---------- sureli bonus ---------- */
  var clockSkew = (data.now || 0) - Math.floor(Date.now() / 1000);

  function paintBoost() {
    var el = one('#gaBoostState');
    var until = flags.boost_until ? flags.boost_until.value : 0;
    var left = until - (Math.floor(Date.now() / 1000) + clockSkew);
    if (left <= 0) { el.textContent = 'Aktif bonus yok'; return; }
    var parts = [];
    [['boost_exp', 'EXP'], ['boost_item', 'Eşya'], ['boost_gold', 'Yang']].forEach(function (p) {
      if (flags[p[0]] && flags[p[0]].value) parts.push(p[1] + ' +%' + flags[p[0]].value);
    });
    var h = Math.floor(left / 3600), m = Math.floor(left / 60) % 60, s = left % 60;
    el.textContent = parts.join(', ') + ' · kalan ' + h + ' sa ' + m + ' dk ' + s + ' sn';
  }
  setInterval(function () { paintBoost(); paintActive(); }, 1000);

  function boost(stop) {
    if (busy) return;
    var extra = { duyur: one('#gaBoostAnnounce').checked ? '1' : '0' };
    var html;
    if (stop) {
      extra.bitir = '1';
      html = '<p>Süreli bonus hemen sona erer.</p>';
    } else {
      ['exp', 'item', 'gold'].forEach(function (k) { extra[k] = one('#gaBoost-' + k).value || '0'; });
      var sel = one('#gaBoostMinutes');
      extra.dakika = sel.value;
      html = '<p>EXP +%' + esc(extra.exp) + ', eşya +%' + esc(extra.item) + ', yang +%' + esc(extra.gold) +
        ' · ' + esc(sel.options[sel.selectedIndex].text) + '</p>';
    }
    ask(stop ? 'Bonus bitirilsin mi?' : 'Bonus başlatılsın mı?', html, 'Evet').then(function (yes) {
      if (!yes) return;
      busy = true;
      post(root.getAttribute('data-boost'), 'flags', [], extra).then(function (j) {
        if (j.flags) { flags = j.flags; loadMaps(); }
        notify(j.ok ? (j.confirmed ? 'success' : 'warning') : 'error', j.msg);
      }).catch(function () {
        notify('error', 'Yanıt alınamadı. Sayfayı yenileyip kontrol edin.');
      }).then(function () { busy = false; paintBoost(); refresh(); });
    });
  }
  if (one('#gaBoostStart')) {
    one('#gaBoostStart').addEventListener('click', function () { boost(false); });
    one('#gaBoostStop').addEventListener('click', function () { boost(true); });
  }

  /* ---------- oran profilleri ---------- */
  var profiles = data.profiles || {};

  function fill(values) {
    Object.keys(values).forEach(function (name) {
      var m = /^map_(exp|item)_(\d+)$/.exec(name);
      if (m) addMap(Number(m[2]));
      var el = one('[data-flag="' + name + '"]');
      if (el) el.value = values[name];
    });
    if (sync) { sync.checked = false; applySync(); }
    refresh();
  }

  function paintProfiles() {
    var box = one('#gaProfiles');
    if (!box) return;
    box.innerHTML = Object.keys(profiles).map(function (name) {
      return '<button type="button" class="ga-chip" data-name="' + esc(name) + '">' + esc(name) + '</button>';
    }).join('') || '<small>henüz yok</small>';
    all('[data-name]', box).forEach(function (b) {
      b.addEventListener('click', function () {
        var name = b.getAttribute('data-name');
        one('#gaProfileName').value = name;
        fill(profiles[name]);
      });
    });
  }

  function profileRequest(remove) {
    var name = one('#gaProfileName').value.trim();
    if (!name) { notify('error', 'Önce profil adı yazın.'); return; }
    var list = [];
    if (!remove) {
      all('input[data-flag]', pane('oranlar')).forEach(function (el) {
        if (validNumber(el)) list.push({ key: el.getAttribute('data-flag'), value: el.value });
      });
    }
    post(root.getAttribute('data-profile'), 'flags', list, remove ? { ad: name, sil: '1' } : { ad: name }).then(function (j) {
      if (!j.ok) { notify('error', j.msg); return; }
      profiles = j.profiles;
      paintProfiles();
      notify('success', remove ? 'Profil silindi.' : 'Profil kaydedildi. Uygulamak için profile tıklayıp "Canlıya uygula" deyin.');
    }).catch(function () { notify('error', 'Yanıt alınamadı.'); });
  }
  if (one('#gaProfileSave')) {
    one('#gaProfileSave').addEventListener('click', function () { profileRequest(false); });
    one('#gaProfileDelete').addEventListener('click', function () { profileRequest(true); });
  }

  all('[data-revert]').forEach(function (b) {
    b.addEventListener('click', function () {
      var values = JSON.parse(b.getAttribute('data-revert'));
      fill(values);
      var el = one('[data-flag="' + Object.keys(values)[0] + '"]');
      if (el) {
        var tab = el.closest('[data-pane]').getAttribute('data-pane');
        showTab(tab);
        el.scrollIntoView({ block: 'center' });
      }
    });
  });

  paintFlags('oranlar');
  paintFlags('kurallar');
  paintFlags('bonuslar');
  loadMaps();
  paintBoost();
  paintProfiles();
  resetSync();
  applySync();
  paintConfig();
  showTab(location.hash.replace('#', ''));
  refresh();
})();
