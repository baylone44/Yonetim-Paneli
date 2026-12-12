/* Yasaklar - Footer.php bu dosyayi jQuery'den sonra otomatik yukler */
(function ($) {
  'use strict';

  var $root = $('#ykRoot');
  if (!$root.length) return;

  var BASE = $root.data('base');
  var OYUNCU = $root.data('oyuncu');
  var CAN_EDIT = String($root.data('can-edit')) === '1';
  var CSRF_NAME = $root.attr('data-csrf-name');
  var CSRF_HASH = $root.attr('data-csrf-hash');

  var TYPES = { hesap: 'Hesap', chat: 'Chat', hwid: 'HWID', ip: 'IP' };
  var STATES = { active: ['bad', 'Aktif'], removed: ['ok', 'Kaldırıldı'], expired: ['', 'Süresi doldu'] };

  var account = null;       // acik hesap
  var type = 'hesap';       // uygulanacak yasak turu
  var seconds = null;       // secili sure
  var searchRequest = null;
  var searchTimer = null;
  var detailRequest = null;
  var histTimer = null;
  var busy = false;

  /* ---------- yardimcilar ---------- */
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function pill(cls, text, title) {
    return '<span class="yk-pill ' + cls + '"' + (title ? ' title="' + esc(title) + '"' : '') + '>' + esc(text) + '</span>';
  }

  function span(sec) {
    sec = Math.max(0, parseInt(sec, 10) || 0);
    if (sec >= 315000000) return 'süresiz';
    var d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
    if (d) return d + ' gün' + (h ? ' ' + h + ' sa' : '');
    if (h) return h + ' sa' + (m ? ' ' + m + ' dk' : '');
    return m ? m + ' dk' : sec + ' sn';
  }

  function date(s) {
    s = String(s || '');
    return !s || s.indexOf('0000') === 0 ? '—' : s.slice(0, 16);
  }

  function empty(cols, text) {
    return '<tr><td colspan="' + cols + '" class="yk-none">' + esc(text || 'Kayıt yok') + '</td></tr>';
  }

  function btn(cls, label, data) {
    var attrs = '';
    $.each(data || {}, function (k, v) { attrs += ' data-' + k + '="' + esc(v) + '"'; });
    return '<button type="button" class="btn btn-sm ' + cls + '"' + attrs + '>' + esc(label) + '</button>';
  }

  function accountLink(id, label) {
    return id ? '<a href="#" data-open="' + id + '"><strong>' + esc(label) + '</strong></a>' : esc(label);
  }

  function statePill(row) {
    if (row.state === 'perm') return pill('bad', 'SÜRESİZ BAN');
    if (row.state === 'temp') return pill('warn', 'BAN · ' + span(row.remaining), 'Bitiş: ' + row.until);
    return pill('ok', 'AKTİF');
  }

  function post(url, data, done, fail) {
    data = data || {};
    data[CSRF_NAME] = CSRF_HASH;
    return $.ajax({ url: BASE + '/' + url, type: 'POST', data: data, dataType: 'json', timeout: 70000 })
      .done(function (res) {
        if (res && res.success !== undefined) { done(res); return; }
        (fail || errorBox)((res && res.error) || 'İşlem başarısız', res || {});
      })
      .fail(function (xhr, status) {
        if (status === 'abort') return;
        (fail || errorBox)('Sunucudan geçerli yanıt alınamadı. Oturum süresi dolmuş olabilir; sayfayı yenileyip Geçmiş sekmesini kontrol edin.', {});
      });
  }

  function errorBox(msg) {
    Swal.fire({ icon: 'error', title: 'Hata', text: msg });
  }

  function confirmBox(title, text, button) {
    return Swal.fire({
      icon: 'warning', title: title, text: text, showCancelButton: true,
      confirmButtonColor: '#c0352b', confirmButtonText: button || 'Onayla', cancelButtonText: 'Vazgeç'
    }).then(function (r) { return r.isConfirmed; });
  }

  /* yazma islemi: tek seferde bir tane, sonuc + oyuna iletim bilgisi gosterilir */
  function action(url, data, after) {
    if (busy) return;
    busy = true;
    $('.site_loading').show();
    function end() { busy = false; $('.site_loading').hide(); }
    post(url, data, function (res) {
      end();
      var warn = res.delivery && res.deliveryOk === false;
      Swal.fire({
        icon: warn ? 'warning' : 'success',
        title: res.success,
        text: res.delivery || ''
      });
      refresh();
      if (after) after(res);
    }, function (msg, res) {
      end();
      if (res.needConfirm) {
        confirmBox('GM hesabı uyarısı', msg + ' Yine de devam edilsin mi?', 'Yine de yasakla').then(function (ok) {
          if (ok) action(url, $.extend({}, data, { gm_onay: 1 }), after);
        });
        return;
      }
      errorBox(msg);
      refresh();
    });
  }

  /* kaldirma: istege bagli not ile onay */
  function remove(title, url, data) {
    Swal.fire({
      title: title, input: 'text', inputPlaceholder: 'Kaldırma notu (isteğe bağlı)',
      inputAttributes: { maxlength: 200 }, showCancelButton: true,
      confirmButtonText: 'Kaldır', cancelButtonText: 'Vazgeç'
    }).then(function (r) {
      if (r.isConfirmed) action(url, $.extend({ not: r.value || '' }, data));
    });
  }

  function activeTab() { return $('.yk-tabs button.active').data('tab'); }

  function refresh() {
    var tab = activeTab();
    loadActive();
    if (tab === 'gecmis') loadHistory();
    if (account) openAccount(account.id, true);
  }

  /* ---------- sekmeler ---------- */
  $('.yk-tabs button').on('click', function () {
    var tab = $(this).data('tab');
    $('.yk-tabs button').removeClass('active');
    $(this).addClass('active');
    $root.find('[data-pane]').attr('hidden', true).filter('[data-pane="' + tab + '"]').removeAttr('hidden');
    if (tab === 'aktif' || tab === 'adres') loadActive();
    if (tab === 'gecmis') loadHistory();
  });

  function showTab(tab) { $('.yk-tabs button[data-tab="' + tab + '"]').trigger('click'); }

  /* ---------- arama ---------- */
  function search() {
    var q = $.trim($('#ykQ').val());
    if (searchRequest) searchRequest.abort();
    if (q.length < 2 && !/^\d+$/.test(q)) {
      $('#ykResults').empty();
      $('#ykSearchHint').text('Yazdıkça aranır (en az 2 karakter).');
      return;
    }
    $('#ykSearchHint').text('Aranıyor…');
    searchRequest = post('Ara', { q: q }, function (res) {
      var rows = res.rows || [];
      $('#ykSearchHint').text(rows.length ? rows.length + ' hesap bulundu' : 'Sonuç yok');
      $('#ykResults').html(rows.map(function (r) {
        var chars = r.chars.map(function (c) { return c.name + ' (' + c.level + ')'; }).join(', ');
        return '<button type="button" class="yk-result' + (account && account.id === r.id ? ' active' : '') + '" data-open="' + r.id + '">'
          + '<strong>' + esc(r.login) + '</strong>' + statePill(r)
          + (r.muted ? ' ' + pill('warn', 'CHAT') : '')
          + (r.hwidBanned ? ' ' + pill('bad', 'HWID') : '')
          + (r.gm ? ' ' + pill('info', 'GM') : '')
          + '<small>' + esc(chars || 'Karakter yok') + '</small>'
          + '<small>Eşleşme: ' + esc((r.match || []).join(' · ')) + '</small>'
          + '</button>';
      }).join(''));
    }, function (msg) { $('#ykSearchHint').text(msg); });
  }

  $('#ykQ').on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(search, 350);
  }).on('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(searchTimer); search(); }
  });

  $root.on('click', '[data-open]', function (e) {
    e.preventDefault();
    var id = parseInt($(this).data('open'), 10);
    if (activeTab() !== 'oyuncu') showTab('oyuncu');
    openAccount(id);
  });

  /* ---------- hesap karti ---------- */
  function openAccount(id, silent) {
    if (detailRequest) detailRequest.abort();
    detailRequest = post('Detay', { id: id }, function (res) {
      var changed = !account || account.id !== res.account.id;
      account = res.account;
      renderAccount(changed);
    }, silent ? function () {} : null);
  }

  function renderAccount(changed) {
    var a = account;
    $('#ykEmpty').attr('hidden', true);
    $('#ykAccount').removeAttr('hidden');
    $('.yk-result').removeClass('active').filter('[data-open="' + a.id + '"]').addClass('active');

    $('#ykAccTitle').text(a.login);
    $('#ykAccSub').html('Hesap #' + a.id + ' · <a href="' + esc(OYUNCU + '/' + a.id) + '">Oyuncu detayı</a>');

    var mutedCount = a.characters.filter(function (c) { return c.mute > 0; }).length;
    var bannedIps = a.ips.filter(function (i) { return i.banned; }).length;
    $('#ykAccBadges').html(statePill(a)
      + (mutedCount ? pill('warn', 'CHAT BAN · ' + mutedCount + ' karakter') : '')
      + (a.hwidBanned ? pill('bad', 'HWID YASAKLI') : '')
      + (bannedIps ? pill('warn', 'IP LİSTEDE') : '')
      + (a.gm ? pill('info', 'GM HESABI') : ''));

    var info = [
      ['HWID (son giriş)', a.mac || '—'],
      ['Son IP', a.lastIp || (a.ips[0] ? a.ips[0].ip : '—')],
      ['Kayıt tarihi', date(a.created)],
      ['Ban bitişi', a.state === 'temp' ? date(a.until) + ' (sunucu saati)' : (a.state === 'perm' ? 'Süresiz' : '—')]
    ];
    $('#ykAccInfo').html('<dl class="yk-info">' + info.map(function (i) {
      return '<div><dt>' + esc(i[0]) + '</dt><dd>' + esc(i[1]) + '</dd></div>';
    }).join('') + '</dl>');

    var quick = '';
    if (CAN_EDIT) {
      if (a.state !== 'ok') quick += btn('btn-success', 'Hesap banını kaldır', { quick: 'hesap' });
      if (mutedCount) quick += btn('btn-outline-secondary', 'Tüm sohbet banlarını aç', { quick: 'chat' });
      if (a.hwidBanned) quick += btn('btn-outline-secondary', 'HWID yasağını kaldır', { quick: 'hwid' });
    }
    $('#ykAccQuick').html(quick).attr('hidden', quick ? null : true);

    $('#ykCharCount').text(a.characters.length);
    var jobs = ['Savaşçı', 'Ninja', 'Sura', 'Şaman'];
    $('#ykCharBody').html(a.characters.length ? a.characters.map(function (c) {
      var chat = c.mute > 0 ? pill('warn', 'susturulmuş · ' + span(c.mute)) : pill('ok', 'açık');
      if (CAN_EDIT) chat += ' ' + (c.mute > 0 ? btn('btn-outline-secondary', 'Aç', { unmute: c.id }) : btn('btn-outline-secondary', 'Sustur', { mute: c.id }));
      return '<tr><td><strong>' + esc(c.name) + '</strong></td><td>' + c.level + '</td>'
        + '<td>' + esc(c.job === 8 ? 'Lycan' : jobs[c.job % 4]) + '</td>'
        + '<td class="yk-mono">' + esc(c.ip || '—') + '</td><td>' + esc(date(c.last)) + '</td>'
        + '<td class="text-nowrap">' + chat + '</td></tr>';
    }).join('') : empty(6, 'Bu hesapta karakter yok'));

    $('#ykIpHistory').html(a.ips.length ? a.ips.map(function (i) {
      return '<tr><td class="yk-mono">' + esc(i.ip) + '</td><td>' + (i.count || '—') + '</td><td>' + esc(date(i.last)) + '</td>'
        + '<td>' + (i.banned ? pill('warn', 'yasak listesinde') : pill('ok', 'serbest')) + '</td></tr>';
    }).join('') : empty(4, 'IP kaydı yok'));

    $('#ykAccHistory').html(historyRows(a.history));

    if (CAN_EDIT) {
      var charValue = $('#ykChar').val();
      $('#ykChar').html('<option value="0">Tüm karakterler (' + a.characters.length + ')</option>' + a.characters.map(function (c) {
        return '<option value="' + c.id + '">' + esc(c.name) + '</option>';
      }).join(''));
      $('#ykAccHwid').val(a.mac || 'HWID kaydı yok');
      var ipValue = $('#ykAccIp').val();
      $('#ykAccIp').html(a.ips.length ? a.ips.map(function (i) {
        return '<option value="' + esc(i.ip) + '">' + esc(i.ip) + (i.banned ? ' (listede)' : '') + '</option>';
      }).join('') : '<option value="">IP kaydı yok</option>');
      if (!changed) {
        if (charValue) $('#ykChar').val(charValue);
        if (ipValue) $('#ykAccIp').val(ipValue);
      }
    }

    if (changed) {
      $('#ykRelated').empty();
      $('#ykBulk').attr('hidden', true);
      if (CAN_EDIT) {
        seconds = null;
        $('#ykDurations button').removeClass('active');
        $('#ykReason').val('');
        $('.yk-chip').removeClass('active');
        $('#ykIpAccounts').prop('checked', false);
        setType('hesap');
      }
    }
  }

  /* ---------- uygulama paneli ---------- */
  function needsDuration() {
    return type === 'hesap' || type === 'chat' || (type === 'ip' && $('#ykIpAccounts').is(':checked'));
  }

  function setType(t) {
    type = t;
    $('#ykType button[data-type]').removeClass('active').filter('[data-type="' + t + '"]').addClass('active');
    $('#ykBanCard [data-note]').attr('hidden', true).filter('[data-note="' + t + '"]').removeAttr('hidden');
    $('#ykBanCard [data-only]').attr('hidden', true).filter('[data-only="' + t + '"]').removeAttr('hidden');
    updateApply();
  }

  function updateApply() {
    var labels = { hesap: 'Hesabı banla', chat: 'Sustur', hwid: 'HWID yasakla', ip: 'IP yasakla' };
    $('#ykApply').text(labels[type]);
    $('#ykApplyHint').text(needsDuration()
      ? (seconds === null ? 'Süre seçin' : 'Süre: ' + $('#ykDurations button.active').text())
      : 'Elle kaldırılana kadar sürer');
    // sure kutusu toplu hesap bani icin de kullanildiginda gizlenmez
    $('#ykDurationBox').css('opacity', needsDuration() ? 1 : .55);
  }

  $('#ykType').on('click', 'button[data-type]', function () { setType($(this).data('type')); });
  $('#ykIpAccounts').on('change', updateApply);
  $('#ykDurations').on('click', 'button', function () {
    seconds = parseInt($(this).data('sec'), 10);
    $('#ykDurations button').removeClass('active');
    $(this).addClass('active');
    updateApply();
  });
  $root.on('click', '.yk-chip', function () {
    $('.yk-chip').removeClass('active');
    $(this).addClass('active');
    $($(this).data('reason')).val($.trim($(this).text()));
  });

  function reasonValue() {
    var reason = $.trim($('#ykReason').val());
    if (reason.length < 3) { errorBox('Ban sebebi yazın veya hazır sebeplerden seçin.'); return null; }
    return reason;
  }

  $('#ykApply').on('click', function () {
    if (!account) return;
    var reason = reasonValue();
    if (reason === null) return;
    if (needsDuration() && seconds === null) { errorBox('Süre seçin.'); return; }
    var duration = $('#ykDurations button.active').text();
    var data, url, text;

    if (type === 'hesap') {
      url = 'HesapBan';
      data = { ids: [account.id], sure: seconds, sebep: reason };
      text = account.login + ' hesabı banlanacak (' + duration + ') ve oyundan atılacak.';
      if (account.gm) text = 'DİKKAT, bu bir GM hesabı. ' + text;
    } else if (type === 'chat') {
      var pid = parseInt($('#ykChar').val(), 10) || 0;
      url = 'ChatBan';
      data = { id: account.id, pid: pid, sure: seconds, sebep: reason };
      text = $('#ykChar option:selected').text() + ' susturulacak (' + duration + ').';
    } else if (type === 'hwid') {
      if (!account.mac) { errorBox('Bu hesapta HWID kaydı yok.'); return; }
      url = 'HwidBan';
      data = { hwid: account.mac, account_id: account.id, sebep: reason };
      text = account.mac + ' yasaklanacak. Bu HWID\'yi kullanan hiçbir hesap oyuna giremeyecek.';
    } else {
      var ip = $('#ykAccIp').val();
      if (!ip) { errorBox('Bu hesapta IP kaydı yok.'); return; }
      var withAccounts = $('#ykIpAccounts').is(':checked');
      url = 'IpBan';
      data = { ip: ip, account_id: account.id, sebep: reason, hesaplar: withAccounts ? 1 : 0, sure: withAccounts ? seconds : 0 };
      text = ip + ' IP yasak listesine eklenecek (db ve game yeniden başlatılınca etkin).'
        + (withAccounts ? ' Bu IP\'deki hesaplar şimdi banlanacak (' + duration + ').' : '');
    }
    confirmBox('Yasak uygulansın mı?', text + ' Sebep: ' + reason, 'Uygula').then(function (ok) {
      if (ok) action(url, data);
    });
  });

  /* hizli kaldirma ve karakter butonlari */
  $root.on('click', '[data-quick]', function () {
    var kind = $(this).data('quick');
    if (kind === 'hesap') remove(account.login + ' hesap banı kaldırılsın mı?', 'HesapAc', { id: account.id });
    if (kind === 'chat') remove('Tüm sohbet banları açılsın mı?', 'ChatAc', { id: account.id, pid: 0 });
    if (kind === 'hwid') remove('HWID yasağı kaldırılsın mı?', 'HwidAc', { hwid: account.mac });
  });
  $root.on('click', '[data-mute]', function () {
    setType('chat');
    $('#ykChar').val(String($(this).data('mute')));
    $('#ykBanCard')[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  $root.on('click', '[data-unmute]', function () {
    remove('Sohbet banı açılsın mı?', 'ChatAc', { id: account.id, pid: $(this).data('unmute') });
  });

  /* ---------- yan hesaplar ---------- */
  $('#ykRelatedBtn').on('click', function () {
    if (!account) return;
    var id = account.id;
    $('#ykRelated').html('<div class="yk-none">Aranıyor…</div>');
    post('YanHesaplar', { id: id }, function (res) {
      if (!account || account.id !== id) return;
      var rows = res.rows || [];
      if (!rows.length) {
        $('#ykRelated').html('<div class="yk-none">Aynı HWID veya IP\'yi kullanan başka hesap yok.</div>');
        $('#ykBulk').attr('hidden', true);
        return;
      }
      var head = (CAN_EDIT ? '<th class="w-1"><input type="checkbox" class="form-check-input" id="ykAll" title="Tümünü seç"></th>' : '')
        + '<th>Hesap</th><th>Eşleşme</th><th>Karakterler</th><th>Durum</th>';
      var body = rows.map(function (r) {
        var match = (r.sameHwid ? pill('bad', 'aynı HWID') + ' ' : '')
          + (r.sameIps.length ? pill('warn', r.sameIps.length + ' ortak IP', r.sameIps.join(', ')) + '<small class="yk-mono">' + esc(r.sameIps.slice(0, 3).join(', ')) + (r.sameIps.length > 3 ? '…' : '') + '</small>' : '');
        return '<tr>'
          + (CAN_EDIT ? '<td><input type="checkbox" class="form-check-input yk-pick" value="' + r.id + '" data-login="' + esc(r.login) + '"' + (r.gm ? ' disabled' : '') + '></td>' : '')
          + '<td>' + accountLink(r.id, r.login) + (r.gm ? ' ' + pill('info', 'GM') : '') + '</td>'
          + '<td>' + match + '</td>'
          + '<td>' + esc(r.chars.map(function (c) { return c.name; }).join(', ') || '—') + '</td>'
          + '<td>' + statePill(r) + (r.muted ? ' ' + pill('warn', 'CHAT') : '') + '</td></tr>';
      }).join('');
      $('#ykRelated').html('<div class="table-responsive yk-scroll"><table class="table table-vcenter card-table"><thead><tr>' + head + '</tr></thead><tbody>' + body + '</tbody></table></div>');
      $('#ykBulk').attr('hidden', null);
    }, function (msg) { $('#ykRelated').html('<div class="yk-none">' + esc(msg) + '</div>'); });
  });

  $root.on('change', '#ykAll', function () {
    $('.yk-pick:not(:disabled)').prop('checked', this.checked);
  });

  $('#ykBulkBan').on('click', function () {
    var $picked = $('.yk-pick:checked');
    if (!$picked.length) { errorBox('Önce listeden hesap seçin.'); return; }
    if (seconds === null) { errorBox('Yukarıdaki "Süre" bölümünden süre seçin.'); return; }
    var reason = reasonValue();
    if (reason === null) return;
    var ids = $picked.map(function () { return this.value; }).get();
    var names = $picked.map(function () { return $(this).data('login'); }).get().join(', ');
    confirmBox(ids.length + ' hesap banlansın mı?', names + ' · ' + $('#ykDurations button.active').text() + ' · ' + reason, 'Banla').then(function (ok) {
      if (!ok) return;
      action('HesapBan', { ids: ids, sure: seconds, sebep: reason, toplu: 1 }, function () { $('#ykRelatedBtn').trigger('click'); });
    });
  });

  /* ---------- aktif yasaklar + IP/HWID ---------- */
  function loadActive() {
    post('AktifListe', {}, function (res) {
      var a = res.active;
      $.each(res.stats, function (k, v) { $('[data-stat="' + k + '"]').text(v); });

      $('#ykActiveAcc').html(a.accounts.length ? a.accounts.map(function (r) {
        return '<tr><td>' + accountLink(r.id, r.login) + '</td>'
          + '<td>' + (r.state === 'perm' ? pill('bad', 'süresiz') + (r.status !== 'BLOCK' ? '<small>' + esc(r.status) + '</small>' : '') : pill('warn', 'süreli')) + '</td>'
          + '<td>' + (r.state === 'temp' ? esc(span(r.remaining)) + '<small>' + esc(date(r.until)) + '</small>' : '—') + '</td>'
          + '<td>' + esc(r.reason || '—') + '</td><td>' + esc(r.gm || '—') + '</td><td>' + esc(date(r.date)) + '</td>'
          + '<td class="text-end">' + (CAN_EDIT ? btn('btn-outline-secondary', 'Kaldır', { remove: 'hesap', id: r.id, name: r.login }) : '') + '</td></tr>';
      }).join('') : empty(7, 'Banlı hesap yok'));

      $('#ykActiveChat').html(a.chat.length ? a.chat.map(function (r) {
        return '<tr><td>' + accountLink(r.accountId, r.name) + '</td><td>' + esc(span(r.remaining)) + '</td>'
          + '<td>' + esc(r.reason || '—') + '</td><td>' + esc(r.gm || '—') + '</td><td>' + esc(date(r.date)) + '</td>'
          + '<td class="text-end">' + (CAN_EDIT ? btn('btn-outline-secondary', 'Aç', { remove: 'chat', id: r.accountId, pid: r.pid, name: r.name }) : '') + '</td></tr>';
      }).join('') : empty(6, 'Susturulmuş karakter yok'));

      $('#ykHwidBody').html(a.hwid.length ? a.hwid.map(function (r) {
        return '<tr><td><span class="yk-mono">' + esc(r.hwid) + '</span><small>' + esc(r.accounts.join(', ') || r.note || '—') + '</small></td>'
          + '<td>' + esc(r.reason || '—') + '<small>' + esc(date(r.date)) + '</small></td><td>' + esc(r.gm || '—') + '</td>'
          + '<td class="text-end">' + (CAN_EDIT ? btn('btn-outline-secondary', 'Kaldır', { remove: 'hwid', hwid: r.hwid }) : '') + '</td></tr>';
      }).join('') : empty(4, 'HWID yasağı yok'));

      $('#ykIpBody').html(a.ip.length ? a.ip.map(function (r) {
        return '<tr><td><span class="yk-mono">' + esc(r.label) + '</span>' + (r.note !== 'PANEL' ? '<small>' + esc(r.note) + '</small>' : '') + '</td>'
          + '<td>' + esc(r.reason || '—') + '<small>' + esc(date(r.date)) + '</small></td><td>' + esc(r.gm || '—') + '</td>'
          + '<td class="text-end">' + (CAN_EDIT ? btn('btn-outline-secondary', 'Kaldır', { remove: 'ip', from: r.from, to: r.to, name: r.label }) : '') + '</td></tr>';
      }).join('') : empty(4, 'IP yasağı yok'));
    }, function (msg) {
      $('#ykActiveAcc').html(empty(7, msg));
      $('#ykActiveChat').html(empty(6, msg));
      $('#ykHwidBody, #ykIpBody').html(empty(4, msg));
    });
  }

  $root.on('click', '[data-refresh="aktif"]', loadActive);
  $root.on('click', '[data-remove]', function () {
    var $b = $(this);
    var kind = $b.data('remove');
    // attr(): jQuery data() sayiya cevirmesin
    if (kind === 'hesap') remove($b.attr('data-name') + ' hesap banı kaldırılsın mı?', 'HesapAc', { id: $b.attr('data-id') });
    if (kind === 'chat') remove($b.attr('data-name') + ' sohbet banı açılsın mı?', 'ChatAc', { id: $b.attr('data-id'), pid: $b.attr('data-pid') });
    if (kind === 'hwid') remove($b.attr('data-hwid') + ' HWID yasağı kaldırılsın mı?', 'HwidAc', { hwid: $b.attr('data-hwid') });
    if (kind === 'ip') remove($b.attr('data-name') + ' IP yasağı kaldırılsın mı?', 'IpAc', { from: $b.attr('data-from'), to: $b.attr('data-to') });
  });

  /* elle HWID / IP ekleme */
  $('#ykHwidForm, #ykIpForm').on('submit', function (e) {
    e.preventDefault();
    var $f = $(this);
    var isIp = this.id === 'ykIpForm';
    var target = $.trim($f.find('[name="' + (isIp ? 'ip' : 'hwid') + '"]').val());
    var reason = $.trim($f.find('[name="sebep"]').val());
    if (!target) { errorBox(isIp ? 'IP adresi girin.' : 'HWID girin.'); return; }
    if (reason.length < 3) { errorBox('Ban sebebi yazın.'); return; }
    var data = { sebep: reason };
    data[isIp ? 'ip' : 'hwid'] = target;
    confirmBox('Yasak uygulansın mı?', target + ' · ' + reason, 'Yasakla').then(function (ok) {
      if (ok) action(isIp ? 'IpBan' : 'HwidBan', data, function () { $f[0].reset(); });
    });
  });

  /* ---------- gecmis ---------- */
  function historyRows(rows) {
    if (!rows || !rows.length) return empty(7, 'Geçmiş kaydı yok');
    return rows.map(function (r) {
      var target;
      if (r.type === 'hwid' || r.type === 'ip') {
        target = '<span class="yk-mono">' + esc(r.target) + '</span>' + (r.login ? '<small>' + accountLink(r.accountId, r.login) + '</small>' : '');
      } else {
        target = accountLink(r.accountId, r.character || r.login) + (r.character ? '<small>' + esc(r.login) + '</small>' : '');
      }
      var st = STATES[r.state] || ['', r.state];
      var stateCell = pill(st[0], st[1])
        + (r.removedAt ? '<small>' + esc(r.removedBy) + ' · ' + esc(date(r.removedAt)) + (r.removeNote ? ' · ' + esc(r.removeNote) : '') + '</small>' : '')
        + (r.delivery ? '<small>' + esc(r.delivery) + '</small>' : '');
      return '<tr><td class="text-nowrap">' + esc(date(r.date)) + '</td>'
        + '<td>' + pill('info', TYPES[r.type] || r.type) + '</td>'
        + '<td>' + target + '</td>'
        + '<td>' + esc(r.reason) + '</td>'
        + '<td class="text-nowrap">' + (r.seconds ? esc(span(r.seconds)) : 'Süresiz') + '</td>'
        + '<td>' + esc(r.gm) + (r.source === 'oyuncu' ? '<small>Oyuncu Detay</small>' : '') + '</td>'
        + '<td>' + stateCell + '</td></tr>';
    }).join('');
  }

  function loadHistory() {
    post('Gecmis', { tur: $('#ykHistType').val(), q: $.trim($('#ykHistQ').val()) }, function (res) {
      $('#ykHistBody').html(historyRows(res.rows));
    }, function (msg) { $('#ykHistBody').html(empty(7, msg)); });
  }

  $('#ykHistType').on('change', loadHistory);
  $('#ykHistQ').on('input', function () {
    clearTimeout(histTimer);
    histTimer = setTimeout(loadHistory, 350);
  });

  /* ?hesap=ID ile dogrudan acilis */
  var match = /[?&]hesap=(\d+)/.exec(window.location.search);
  if (match) openAccount(parseInt(match[1], 10));
})(jQuery);
