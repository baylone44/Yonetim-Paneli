/* Hesap Kayit - Footer.php bu dosyayi jQuery'den sonra otomatik yukler */
(function ($) {
  'use strict';

  var $root = $('#hkRoot');
  if (!$root.length) return;

  var URLS = {
    ekle: $root.data('ekle'),
    toplu: $root.data('toplu'),
    kontrol: $root.data('kontrol'),
    liste: $root.data('liste'),
    durum: $root.data('durum')
  };
  var CSRF_NAME = $root.attr('data-csrf-name');
  var CSRF_HASH = $root.attr('data-csrf-hash');

  var $form = $('#hkForm');
  var mode = 'single';
  var created = [];      // bu oturumda acilan hesaplar (en yeni basta)
  var current = null;    // kartta gosterilen hesap
  var unsaved = false;   // kopyalanmamis / indirilmemis sifre var mi

  /* ---------- yardimcilar ---------- */
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function num(n) { return Number(n || 0).toLocaleString('tr-TR'); }

  function notify(type, msg) {
    if (window.toastr) { toastr[type](esc(msg)); return; }
    alert(msg);
  }

  function errorBox(msg) {
    if (window.Swal) { Swal.fire({ icon: 'error', title: 'Hata', text: msg }); return; }
    alert(msg);
  }

  function post(url, data, done, fail, timeout) {
    data = data || {};
    data[CSRF_NAME] = CSRF_HASH;
    return $.ajax({ url: url, type: 'POST', data: data, dataType: 'json', timeout: timeout || 30000 })
      .done(function (res) {
        if (res && res.success) { done(res); return; }
        fail((res && res.error) || 'İşlem başarısız');
      })
      .fail(function (xhr, status) {
        if (status === 'abort') return;
        fail('Sunucudan geçerli yanıt alınamadı. Oturum süresi dolmuş olabilir; sayfayı yenileyip listeyi kontrol edin.');
      });
  }

  /* panel http uzerinden IP ile acilirsa navigator.clipboard yoktur */
  function copy(text, okMsg, onDone) {
    function done() { notify('success', okMsg || 'Kopyalandı'); if (onDone) onDone(); }
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
      document.body.appendChild(ta);
      ta.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(ta);
      if (ok) done(); else window.prompt('Ctrl+C ile kopyalayın:', text);
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, fallback);
    } else {
      fallback();
    }
  }

  function randInt(max) {
    var buf = new Uint32Array(1);
    var limit = Math.floor(4294967296 / max) * max;
    do { window.crypto.getRandomValues(buf); } while (buf[0] >= limit);
    return buf[0] % max;
  }

  function randomFrom(chars, len) {
    var out = '';
    for (var i = 0; i < len; i++) out += chars.charAt(randInt(chars.length));
    return out;
  }

  function randomPassword() {
    var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    var p;
    do { p = randomFrom(chars, 10); } while (!/[A-Za-z]/.test(p) || !/\d/.test(p));
    return p;
  }

  /* ---------- son hesaplar ---------- */
  function copyBtn(value) {
    if (!value) return '<span class="text-muted">—</span>';
    return '<button type="button" class="hk-copy" data-copy="' + esc(value) + '" title="Kopyala">' + esc(value) + '</button>';
  }

  function renderRows(rows) {
    var $tb = $('#hkTbody');
    if (!rows || !rows.length) {
      $tb.html('<tr><td colspan="9" class="text-muted text-center py-4">Hesap bulunamadı.</td></tr>');
      return;
    }
    $tb.html(rows.map(function (r) {
      var label = r.banned ? 'SÜRELİ BAN' : (r.status || '—');
      return '<tr>'
        + '<td>' + (r.id || 0) + '</td>'
        + '<td><strong>' + copyBtn(r.login) + '</strong></td>'
        + '<td>' + esc(r.email) + '</td>'
        + '<td class="hk-mono">' + copyBtn(r.social_id) + '</td>'
        + '<td class="text-end">' + num(r.cash) + '</td>'
        + '<td class="text-end">' + num(r.mileage) + '</td>'
        + '<td>' + (r.premium ? '<span class="hk-pill vip">' + r.premium + ' aktif</span>' : '<span class="text-muted">—</span>') + '</td>'
        + '<td><span class="hk-pill ' + (r.active ? 'ok' : 'off') + '">' + esc(label) + '</span></td>'
        + '<td class="text-nowrap">' + esc(r.create_time) + '</td>'
        + '</tr>';
    }).join(''));
  }

  var listRequest = null;
  function reloadList() {
    var q = $.trim($('#hkSearch').val());
    if (listRequest) listRequest.abort();
    listRequest = post(URLS.liste, { q: q }, function (res) {
      renderRows(res.rows);
      $('#hkListInfo').text(q ? 'Arama sonucu (en fazla 30)' : 'En son eklenen 30 hesap');
      if (res.stats) {
        $.each(res.stats, function (key, val) { $('[data-stat="' + key + '"]').text(num(val)); });
      }
    }, errorBox);
  }

  try { renderRows(JSON.parse($('#hkRecent').text() || '[]')); } catch (e) { renderRows([]); }

  $('#hkYenile').on('click', reloadList);

  var searchTimer;
  $('#hkSearch').on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(reloadList, 400);
  });

  $root.on('click', '[data-copy]', function () { copy($(this).attr('data-copy')); });

  $('#hkDurumDuzelt').on('click', function () {
    var $b = $(this).prop('disabled', true);
    post(URLS.durum, {}, function (res) {
      $b.prop('disabled', false);
      notify('success', res.success);
      reloadList();
    }, function (msg) { $b.prop('disabled', false); errorBox(msg); });
  });

  if (!$form.length) return; // ekleme yetkisi yok

  /* ---------- hesap karti ve oturum listesi ---------- */
  function accountLines(a) {
    var lines = [
      ['Kullanıcı adı', a.login],
      ['Şifre', a.password],
      ['Karakter silme kodu', a.social_id],
      ['E-posta', a.email]
    ];
    if (a.status !== 'OK') lines.push(['Durum', a.status]);
    if (a.cash > 0) lines.push(['Ejderha Parası', num(a.cash)]);
    if (a.mileage > 0) lines.push(['Ejderha Markası', num(a.mileage)]);
    if (a.premium_days > 0) lines.push(['Premium', a.premium_days + ' gün (' + a.premiums.join(', ') + ')']);
    return lines;
  }

  function accountText(a) {
    return accountLines(a).map(function (l) { return l[0] + ': ' + l[1]; }).join('\n');
  }

  function showCard(a) {
    current = a;
    $('#hkCardList').html(accountLines(a).map(function (l, i) {
      var btn = i < 4 ? '<button type="button" class="hk-chip" data-copy="' + esc(l[1]) + '">Kopyala</button>' : '<span></span>';
      return '<div><dt>' + esc(l[0]) + '</dt><dd>' + esc(l[1]) + '</dd>' + btn + '</div>';
    }).join(''));
    $('#hkCardEmpty').addClass('d-none');
    $('#hkCard').removeClass('d-none');
  }

  function addCreated(list) {
    created = list.concat(created);
    unsaved = true;
    showCard(list[0]);
    $('#hkSessionCount').text(created.length);
    $('#hkSessionBody').html(created.map(function (a, i) {
      return '<tr>'
        + '<td><strong>' + esc(a.login) + '</strong></td>'
        + '<td class="hk-mono">' + esc(a.password) + '</td>'
        + '<td class="hk-mono">' + esc(a.social_id) + '</td>'
        + '<td class="text-end"><button type="button" class="hk-chip" data-show="' + i + '">Kart</button></td>'
        + '</tr>';
    }).join(''));
    $('#hkSession').removeClass('d-none');
  }

  $('#hkSessionBody').on('click', '[data-show]', function () { showCard(created[+$(this).data('show')]); });

  $('#hkCopyCard').on('click', function () {
    if (!current) return;
    copy(accountText(current), 'Hesap bilgileri kopyalandı', function () {
      if (created.length === 1) unsaved = false;
    });
  });

  $('#hkCopyAll').on('click', function () {
    copy(created.map(accountText).join('\n\n'), created.length + ' hesap kopyalandı', function () { unsaved = false; });
  });

  $('#hkCsv').on('click', function () {
    function cell(v) { return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"'; }
    var rows = [['Kullanıcı adı', 'Şifre', 'Silme kodu', 'E-posta', 'Durum', 'EP', 'EM', 'Premium gün']];
    created.forEach(function (a) {
      rows.push([a.login, a.password, a.social_id, a.email, a.status, a.cash, a.mileage, a.premium_days]);
    });
    var csv = '﻿' + rows.map(function (r) { return r.map(cell).join(';'); }).join('\r\n');
    var url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    var a = document.createElement('a');
    a.href = url;
    a.download = 'hesaplar-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    unsaved = false;
  });

  window.addEventListener('beforeunload', function (e) {
    if (!unsaved) return;
    e.preventDefault();
    e.returnValue = '';
  });

  /* ---------- sifre alanlari ---------- */
  function setPassVisible(visible) {
    $('#hkPass, #hkPass2').attr('type', visible ? 'text' : 'password');
    $('[data-toggle-pass]').text(visible ? 'Gizle' : 'Göster');
  }

  $('[data-toggle-pass]').on('click', function () { setPassVisible($('#hkPass').attr('type') === 'password'); });

  function updatePassHints() {
    var p = $('#hkPass').val(), p2 = $('#hkPass2').val();
    var score = 0;
    if (p.length >= 4) score++;
    if (p.length >= 8) score++;
    if (/[a-z]/.test(p) && /[A-Z]/.test(p)) score++;
    if (/\d/.test(p) && /[A-Za-z]/.test(p)) score++;
    $('#hkMeter').css({
      width: (p ? Math.max(score, 1) * 25 : 0) + '%',
      background: score >= 4 ? 'var(--hk-ok)' : (score >= 2 ? 'var(--hk-warn)' : 'var(--hk-bad)')
    });

    var $h = $('#hkPassHint').removeClass('is-ok is-bad');
    if (p && !/^[\x21-\x7E]*$/.test(p)) $h.addClass('is-bad').text('Boşluk / Türkçe karakter kullanılamaz');
    else if (!p2) $h.html('&nbsp;');
    else if (p === p2) $h.addClass('is-ok').text('Şifreler eşleşiyor');
    else $h.addClass('is-bad').text('Şifreler eşleşmiyor');
  }
  $('#hkPass, #hkPass2').on('input', updatePassHints);

  /* ---------- kullanici adi kontrolu ---------- */
  var loginTimer, loginRequest;
  var LOGIN_HINT = '2–30 karakter · harf ve rakam önerilir';

  function loginHint(cls, text) {
    $('#hkLoginHint').removeClass('is-ok is-bad is-warn').addClass(cls).text(text);
  }

  function checkLogin() {
    clearTimeout(loginTimer);
    if (loginRequest) loginRequest.abort();
    var login = $.trim($('#hkLogin').val());
    if (!login) { loginHint('', LOGIN_HINT); return; }
    if (!/^[A-Za-z0-9_]{2,30}$/.test(login)) { loginHint('is-bad', 'Yalnızca harf, rakam ve _ (en az 2 karakter)'); return; }
    loginHint('', 'Kontrol ediliyor…');
    loginTimer = setTimeout(function () {
      loginRequest = post(URLS.kontrol, { login: login }, function (res) {
        if (res.login !== $.trim($('#hkLogin').val())) return;
        if (!res.available) loginHint('is-bad', 'Bu kullanıcı adı kayıtlı');
        else if (login.indexOf('_') !== -1) loginHint('is-warn', 'Boşta — ancak bazı oyun sunucuları _ içeren girişi reddeder');
        else loginHint('is-ok', 'Kullanıcı adı boşta');
      }, function (msg) { loginHint('is-warn', msg); });
    }, 450);
  }
  $('#hkLogin').on('input', checkLogin);

  $('#hkSocial').on('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 7); });

  /* ---------- ureticiler ---------- */
  $form.on('click', '[data-gen]', function () {
    var what = $(this).data('gen');
    if (what === 'login') {
      $('#hkLogin').val('oyuncu' + randomFrom('0123456789', 6));
      checkLogin();
    } else if (what === 'password') {
      var p = randomPassword();
      $('#hkPass, #hkPass2').val(p);
      setPassVisible(true);
      updatePassHints();
    } else if (what === 'social') {
      $('#hkSocial').val(String(1 + randInt(9)) + randomFrom('0123456789', 6));
    } else if (what === 'bulkpass') {
      $('#hkBulkPass').val(randomPassword());
    }
  });

  /* ---------- mod ve toplu onizleme ---------- */
  function bulkNames() {
    var prefix = $.trim($('#hkPrefix').val());
    var start = parseInt($('#hkStart').val(), 10);
    var count = parseInt($('#hkCount').val(), 10);
    var digits = parseInt($('#hkDigits').val(), 10);
    var max = +$('#hkCount').attr('max');
    if (!/^[A-Za-z0-9]{2,24}$/.test(prefix)) return { error: 'Ön ek 2–24 karakter olmalı (harf ve rakam)' };
    if (!(start >= 0 && start <= 99999)) return { error: 'İlk numara 0–99999 olmalı' };
    if (!(count >= 1 && count <= max)) return { error: 'Adet 1–' + max + ' olmalı' };
    if (!(digits >= 1 && digits <= 5)) return { error: 'Hane 1–5 olmalı' };
    function name(n) {
      var s = String(n);
      while (s.length < digits) s = '0' + s;
      return prefix + s;
    }
    var last = name(start + count - 1);
    if (last.length > 30) return { error: 'Kullanıcı adı 30 karakteri aşıyor' };
    return { first: name(start), last: last, count: count };
  }

  function updateBulk() {
    var b = bulkNames();
    $('#hkBulkPreview').html(b.error
      ? esc(b.error)
      : '<strong>' + esc(b.first) + '</strong>' + (b.count > 1 ? ' … <strong>' + esc(b.last) + '</strong>' : '') + ' · ' + b.count + ' hesap');
    if (mode === 'bulk') $('#hkKaydet').text(b.error ? 'Toplu oluştur' : b.count + ' hesap oluştur');
  }
  $('#hkPrefix, #hkStart, #hkCount, #hkDigits').on('input', updateBulk);

  $('#hkPassMode').on('change', function () { $('#hkBulkPassWrap').toggleClass('d-none', this.value !== 'same'); });

  function setMode(next) {
    mode = next;
    $('.hk-seg button').removeClass('active').filter('[data-mode="' + next + '"]').addClass('active');
    $form.find('[data-pane]').each(function () { $(this).toggleClass('d-none', $(this).data('pane') !== next); });
    $form.find('[data-step]').text(next === 'single' ? '3' : '2');
    $('#hkKaydet').text('Hesabı oluştur');
    updateBulk();
  }
  $('.hk-seg button').on('click', function () { setMode($(this).data('mode')); });
  updateBulk();

  /* ---------- paket ---------- */
  function syncPremiums() {
    var $boxes = $form.find('[name="premiums[]"]');
    $boxes.each(function () { $(this).closest('label').toggleClass('on', this.checked); });
    $('#hkPremiumAll').text($boxes.length && $boxes.not(':checked').length === 0 ? 'Seçimi kaldır' : 'Tümünü seç');
  }
  $form.on('change', '[name="premiums[]"]', syncPremiums);

  function setAllPremiums(on) {
    $form.find('[name="premiums[]"]').prop('checked', on);
    syncPremiums();
  }

  $('#hkPremiumAll').on('click', function () {
    setAllPremiums($form.find('[name="premiums[]"]').not(':checked').length > 0);
  });

  $form.on('click', '[data-days]', function () {
    $('#hkDays').val($(this).data('days'));
    if (!$form.find('[name="premiums[]"]:checked').length) setAllPremiums(true);
  });

  $form.on('click', '[data-add]', function () {
    var $i = $('#hk_' + $(this).data('add'));
    var next = (parseInt($i.val(), 10) || 0) + (+$(this).data('value'));
    $i.val(Math.min(next, +$i.attr('max')));
  });

  $form.on('click', '[data-clear]', function () { $('#hk_' + $(this).data('clear')).val(''); });

  function resetPackage() {
    $form.find('[name=status][value=OK]').prop('checked', true);
    $('#hk_cash, #hk_mileage, #hkDays').val('');
    setAllPremiums(false);
  }

  $form.on('click', '[data-preset]', function () {
    var days = +$(this).data('preset');
    resetPackage();
    if (days > 0) {
      $('#hkDays').val(days);
      setAllPremiums(true);
    }
  });

  function resetIdentity() {
    $('#hkLogin, #hkPass, #hkPass2, #hkSocial, #hkEmail').val('');
    setPassVisible(false);
    updatePassHints();
    checkLogin();
  }

  $('#hkTemizle').on('click', function () {
    resetIdentity();
    resetPackage();
    $('#hkPrefix').val('test');
    $('#hkStart').val(1);
    $('#hkCount').val(10);
    $('#hkDigits').val(3);
    $('#hkBulkPass').val('');
    $('#hkPassMode').val('random').trigger('change');
    updateBulk();
  });

  /* ---------- gonderim ---------- */
  function packageData() {
    var data = { status: $form.find('[name=status]:checked').val() };
    if ($('#hkDays').length) {
      data.cash = $('#hk_cash').val();
      data.mileage = $('#hk_mileage').val();
      data.premium_days = $('#hkDays').val();
      data.premiums = $form.find('[name="premiums[]"]:checked').map(function () { return this.value; }).get();
    }
    return data;
  }

  function packageError(d) {
    var days = parseInt(d.premium_days, 10) || 0;
    var selected = (d.premiums || []).length;
    // type=number alaninda gecersiz giris bos deger dondurur
    if ($form.find('input[type=number]:visible').filter(function () { return this.validity && this.validity.badInput; }).length) {
      return 'Sayı alanlarında geçersiz değer var';
    }
    if (days > 0 && !selected) return 'Premium süresi girdiniz; en az bir premium türü seçin';
    if (!days && selected) return 'Premium türü seçtiniz; süre (gün) girin';
    return null;
  }

  var busy = false;
  function setBusy(on) {
    busy = on;
    $('#hkKaydet').prop('disabled', on).toggleClass('btn-loading', on);
  }

  function packageSummary(d) {
    var parts = ['Durum: ' + d.status];
    if (+d.cash > 0) parts.push('EP: ' + num(d.cash));
    if (+d.mileage > 0) parts.push('EM: ' + num(d.mileage));
    if (+d.premium_days > 0) parts.push('Premium: ' + d.premium_days + ' gün');
    return parts.join(' · ');
  }

  function submitSingle() {
    var data = packageData();
    data.login = $.trim($('#hkLogin').val());
    data.password = $('#hkPass').val();
    data.password2 = $('#hkPass2').val();
    data.social_id = $('#hkSocial').val();
    data.email = $.trim($('#hkEmail').val());

    if (!/^[A-Za-z0-9_]{2,30}$/.test(data.login)) { errorBox('Kullanıcı adı 2–30 karakter olmalı (harf, rakam, _)'); return; }
    if (!/^[\x21-\x7E]{4,16}$/.test(data.password)) { errorBox('Şifre 4–16 karakter olmalı; boşluk ve Türkçe karakter kullanılamaz'); return; }
    if (data.password !== data.password2) { errorBox('Şifreler eşleşmiyor'); return; }
    if (data.social_id && !/^\d{7}$/.test(data.social_id)) { errorBox('Karakter silme kodu tam 7 rakam olmalı'); return; }
    var err = packageError(data);
    if (err) { errorBox(err); return; }

    setBusy(true);
    post(URLS.ekle, data, function (res) {
      setBusy(false);
      notify('success', res.success);
      addCreated([res.account]);
      resetIdentity();
      if (!$('#hkKeep').prop('checked')) resetPackage();
      reloadList();
    }, function (msg) { setBusy(false); errorBox(msg); });
  }

  function submitBulk() {
    var b = bulkNames();
    if (b.error) { errorBox(b.error); return; }
    var data = packageData();
    data.prefix = $.trim($('#hkPrefix').val());
    data.start = $('#hkStart').val();
    data.count = $('#hkCount').val();
    data.digits = $('#hkDigits').val();
    data.password_mode = $('#hkPassMode').val();
    data.password = data.password_mode === 'same' ? $('#hkBulkPass').val() : '';
    if (data.password_mode === 'same' && !/^[\x21-\x7E]{4,16}$/.test(data.password)) {
      errorBox('Ortak şifre 4–16 karakter olmalı; boşluk ve Türkçe karakter kullanılamaz'); return;
    }
    var err = packageError(data);
    if (err) { errorBox(err); return; }

    function run() {
      setBusy(true);
      post(URLS.toplu, data, function (res) {
        setBusy(false);
        addCreated(res.accounts);
        var note = res.success;
        if (res.skipped && res.skipped.length) note += '\nKayıtlı olduğu için atlanan: ' + res.skipped.join(', ');
        if (res.warning) note += '\nİşlem yarıda kaldı: ' + res.warning;
        if (window.Swal) {
          Swal.fire({ icon: res.warning ? 'warning' : 'success', title: 'Toplu kayıt', text: note });
        } else {
          alert(note);
        }
        if (!$('#hkKeep').prop('checked')) resetPackage();
        reloadList();
      }, function (msg) { setBusy(false); errorBox(msg); reloadList(); }, 120000);
    }

    var text = b.first + ' – ' + b.last + ' (' + b.count + ' hesap)\n' + packageSummary(data);
    if (!window.Swal) { if (window.confirm(text)) run(); return; }
    Swal.fire({
      icon: 'question',
      title: 'Toplu hesap açılsın mı?',
      text: text,
      showCancelButton: true,
      confirmButtonText: 'Oluştur',
      cancelButtonText: 'İptal'
    }).then(function (r) { if (r.value || r.isConfirmed) run(); });
  }

  $form.on('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    if (mode === 'bulk') submitBulk(); else submitSingle();
  });
})(jQuery);
