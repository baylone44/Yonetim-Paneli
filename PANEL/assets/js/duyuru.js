/* Oyun Ici Duyuru Komuta Merkezi - Canli HUD, Oto-Duyuru Motoru, Arama/Filtreleme */
(function () {
  'use strict';

  function boot() {
    if (!window.jQuery) {
      setTimeout(boot, 60);
      return;
    }
    var $ = window.jQuery;
    var root = document.getElementById('dyRoot');
    if (!root) return;

    var BASE = (root.getAttribute('data-base') || '').replace(/\/+$/, '');
    var CSRF_NAME = root.getAttribute('data-csrf-name') || 'csrf_token';
    var CSRF_HASH = root.getAttribute('data-csrf-hash') || '';
    var CAN_EDIT = root.getAttribute('data-can-edit') === '1';

    var state = null;
    try {
      var initEl = document.getElementById('dyInitialState');
      if (initEl) state = JSON.parse(initEl.textContent || '{}');
    } catch (e) {
      state = null;
    }
    if (!state || !Array.isArray(state.rows)) {
      state = {
        ok: true,
        server_time: Math.floor(Date.now() / 1000),
        ayar: { oto_aktif: 1, last_tick_at: '', last_tick_ago: 'Henüz çalışmadı', last_tick_source: '' },
        stats: { total_templates: 0, active_auto: 0, total_sent: 0, next_due_sec: null },
        rows: [],
        logs: []
      };
    }

    var stateLoadedAt = Date.now();
    var composer = { tip: 'notice', kanal: 'all', tekrar_sn: 0 };
    var filters = { q: '', tip: 'all', mode: 'all', kanal: '' };
    var tickInFlight = false;
    var lastTickAt = 0;

    function esc(s) {
      return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function notify(ok, msg) {
      var text = msg || (ok ? 'İşlem tamamlandı' : 'Bir hata oluştu');
      if (window.toastr) {
        window.toastr[ok ? 'success' : 'error'](text);
        return;
      }
      if (window.Swal) {
        window.Swal.fire({ icon: ok ? 'success' : 'error', title: ok ? 'Başarılı' : 'Hata', text: text, timer: ok ? 2200 : undefined });
        return;
      }
      alert(text);
    }

    function post(ep, data, cb) {
      var payload = $.extend({}, data || {});
      payload[CSRF_NAME] = CSRF_HASH;
      $.ajax({
        url: BASE + '/' + ep,
        type: 'POST',
        data: payload,
        dataType: 'json'
      }).done(function (res) {
        cb(null, res || {});
      }).fail(function (xhr) {
        var msg = 'İstek başarısız (' + (xhr.status || 'ağ') + ')';
        if (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) {
          msg = xhr.responseJSON.error || xhr.responseJSON.message;
        }
        cb(msg, null);
      });
    }

    function fmtCountdown(sec) {
      if (sec === null || sec === undefined) return '—';
      sec = Math.max(0, Math.floor(sec));
      if (sec === 0) return 'Sıraya hazır';
      var h = Math.floor(sec / 3600);
      var m = Math.floor((sec % 3600) / 60);
      var s = sec % 60;
      var pad = function (n) { return (n < 10 ? '0' : '') + n; };
      if (h > 0) return h + ' sa ' + pad(m) + ':' + pad(s);
      return pad(m) + ':' + pad(s);
    }

    function currentRemaining(origSec) {
      if (origSec === null || origSec === undefined) return null;
      var elapsed = Math.floor((Date.now() - stateLoadedAt) / 1000);
      return Math.max(0, origSec - elapsed);
    }

    function kanalLabel(k) {
      k = String(k || 'all').toLowerCase();
      return k === 'all' ? 'Tüm Kanallar' : k.toUpperCase();
    }

    /* ==================== CANLI HUD ONIZLEME ==================== */
    function updateHud(playAnim) {
      var msg = ($('#dyMesaj').val() || '').trim();
      var rawLen = ($('#dyMesaj').val() || '').length;
      var isBig = composer.tip === 'big';

      // Karakter sayaci ve cubugu
      var pct = Math.min(100, Math.round((rawLen / 120) * 100));
      var $fill = $('#dyCharFill');
      var $cnt = $('#dyCharCount');
      $fill.css('width', pct + '%').removeClass('warn bad');
      $cnt.removeClass('warn bad');
      if (rawLen > 100) {
        $fill.addClass('bad');
        $cnt.addClass('bad');
      } else if (rawLen > 75) {
        $fill.addClass('warn');
        $cnt.addClass('warn');
      }
      $cnt.text(rawLen + ' / 120 karakter');

      // HUD gorunumu
      var placeholder = isBig
        ? 'Üstten inen büyük duyuru metniniz burada görünecek...'
        : 'Chat üstü ince duyuru satırınız burada görünecek...';

      var $hudN = $('#dyHudNotice');
      var $hudB = $('#dyHudBig');
      var $hudBText = $('#dyHudBigText');
      var $hudChat = $('#dyHudChatNotice');

      if (isBig) {
        $hudN.addClass('d-none');
        $hudB.removeClass('d-none');
        $hudBText.text(msg || placeholder).toggleClass('is-empty', !msg);
        $hudChat.text('[BÜYÜK DUYURU] ' + (msg || 'Örnek duyuru metni...')).addClass('is-big');
      } else {
        $hudB.addClass('d-none');
        $hudN.removeClass('d-none');
        $hudN.text(msg || placeholder).toggleClass('is-empty', !msg);
        $hudChat.text('[DUYURU] ' + (msg || 'Örnek duyuru metni...')).removeClass('is-big');
      }

      $('#dyHudCmdBadge').text(isBig ? '/b · P2P BIG_NOTICE' : '/n · P2P NOTICE')
        .toggleClass('dy-b-b', isBig).toggleClass('dy-b-n', !isBig);
      $('#dyHudChBadge').text('Hedef: ' + kanalLabel(composer.kanal));
      $('#dyHudServerTag').text('METİN2 · ' + (composer.kanal === 'all' ? 'TÜM KANALLAR' : composer.kanal.toUpperCase()));

      // Ana gonder butonunun rengini secili tipe gore uyarla
      var $sendBtn = $('#dyBtnAnlik');
      if ($sendBtn.length) {
        $sendBtn.toggleClass('dy-btn-big', isBig).toggleClass('btn-primary', !isBig);
        $sendBtn.find('.dy-send-lbl').text(isBig ? 'Hemen Yayınla (/b)' : 'Hemen Yayınla (/n)');
      }

      if (playAnim) {
        var target = isBig ? $hudB[0] : $hudN[0];
        if (target) {
          target.classList.remove('dy-anim-play');
          void target.offsetWidth;
          target.classList.add('dy-anim-play');
        }
      }
    }

    function insertAtCursor(el, text) {
      if (!el) return;
      el.focus();
      var start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
      var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;
      var before = el.value.substring(0, start);
      var after = el.value.substring(end);
      var nextVal = (before + text + after).slice(0, 120);
      el.value = nextVal;
      var pos = Math.min(nextVal.length, start + text.length);
      if (typeof el.setSelectionRange === 'function') {
        el.setSelectionRange(pos, pos);
      }
      updateHud(false);
    }

    /* ==================== STATE & RENDER ==================== */
    function applyState(nextState) {
      if (!nextState || !Array.isArray(nextState.rows)) return;
      state = nextState;
      stateLoadedAt = Date.now();
      renderAll();
    }

    function renderKpis() {
      var st = state.stats || {};
      var otoOn = !!(state.ayar && Number(state.ayar.oto_aktif) === 1);

      $('#kpiTemplates').text(st.total_templates || 0);
      $('#kpiAuto').text(st.active_auto || 0);
      $('#kpiAutoFoot').text(otoOn ? 'Motor aktif · otomatik yayın açık' : 'Motor duraklatıldı');
      $('#kpiSent').text(st.total_sent || 0);

      // Ust durum rozeti
      var $autoPill = $('#dyAutoPill');
      $autoPill.toggleClass('ok', otoOn).toggleClass('warn', !otoOn);
      $autoPill.find('span').text(otoOn ? ('Oto-Duyuru Aktif (' + (st.active_auto || 0) + ')') : 'Oto-Duyuru Duraklatıldı');

      // Master switch
      $('#dyMasterToggle').prop('checked', otoOn);
      $('#dyMasterStateText').text(otoOn ? 'AKTİF' : 'DURAKLATILDI')
        .css('color', otoOn ? 'var(--dy-ok)' : 'var(--dy-warn)');

      var tickMeta = state.ayar && state.ayar.last_tick_at
        ? ('Son kontrol: ' + state.ayar.last_tick_ago + (state.ayar.last_tick_source ? ' (' + state.ayar.last_tick_source + ')' : ''))
        : 'Henüz tetiklenmedi';
      $('#dyLastTickMeta').text(tickMeta);

      $('#dyTabTemplatesCnt').text((state.rows || []).length);
      $('#dyTabLogsCnt').text((state.logs || []).length);

      updateCountdowns();
    }

    function updateCountdowns() {
      var otoOn = !!(state.ayar && Number(state.ayar.oto_aktif) === 1);
      var rows = state.rows || [];
      var minDue = null;
      var anyDueNow = false;

      rows.forEach(function (r) {
        var rem = currentRemaining(r.next_in_sec);
        if (otoOn && Number(r.aktif) === 1 && Number(r.tekrar_sn) > 0 && rem !== null) {
          if (minDue === null || rem < minDue) minDue = rem;
          if (rem <= 0) anyDueNow = true;
        }
        $('[data-cd-id="' + r.id + '"]').text(
          (!otoOn || !Number(r.aktif) || !Number(r.tekrar_sn)) ? 'Kapalı' : fmtCountdown(rem)
        );
      });

      if (!otoOn) {
        $('#kpiNext').text('Duraklatıldı');
        $('#kpiNextFoot').text('Tek tıkla yeniden başlatılabilir');
      } else if (minDue === null) {
        $('#kpiNext').text('Yok');
        $('#kpiNextFoot').text('Aktif zamanlanmış şablon yok');
      } else {
        $('#kpiNext').text(fmtCountdown(minDue));
        $('#kpiNextFoot').text(minDue === 0 ? 'Yayın için kontrol ediliyor…' : 'Sıradaki otomatik yayın');
      }

      // Panel acikken suresi dolan varsa otomatik tick tetikle (min 20sn aralikla)
      if (CAN_EDIT && otoOn && anyDueNow && !tickInFlight && (Date.now() - lastTickAt > 20000)) {
        runTick(0, true);
      }
    }

    function renderAutoSection() {
      var $grid = $('#dyAutoGrid');
      var scheduled = (state.rows || []).filter(function (r) { return Number(r.tekrar_sn) > 0; });
      if (!scheduled.length) {
        $grid.html(
          '<div class="dy-muted" style="grid-column:1/-1;padding:.85rem;text-align:center;border:1px dashed var(--dy-line);border-radius:10px">' +
          'Henüz zamanlanmış otomatik duyuru yok. Yukarıdan bir tekrar aralığı (15 dk, 30 dk, 1 saat, 6 saat) seçip şablon kaydedebilir veya aşağıdaki tablodan mevcut bir şablonu düzenleyebilirsiniz.' +
          '</div>'
        );
        return;
      }

      var otoOn = !!(state.ayar && Number(state.ayar.oto_aktif) === 1);
      var html = '';
      scheduled.forEach(function (r) {
        var isOn = Number(r.aktif) === 1;
        var isBig = r.tip === 'big';
        var rem = currentRemaining(r.next_in_sec);
        var cdTxt = (!otoOn || !isOn) ? 'Pasif' : fmtCountdown(rem);

        html += '<div class="dy-auto-item ' + (isOn && otoOn ? 'is-on' : 'is-off') + '">';
        html += '  <div class="dy-auto-top">';
        html += '    <div class="dy-hist-stack">';
        html += '      <span class="dy-b ' + (isBig ? 'dy-b-b' : 'dy-b-n') + '">' + (isBig ? '/b Büyük' : '/n Küçük') + '</span>';
        html += '      <span class="dy-b dy-b-ch">' + esc(r.kanal_label) + '</span>';
        html += '      <span class="dy-b dy-b-ok">Her ' + esc(r.tekrar_label) + '</span>';
        html += '    </div>';
        if (CAN_EDIT) {
          html += '  <label class="dy-switch sm" title="Tek tıkla aç/kapat">' +
                  '    <input type="checkbox" class="dy-act-toggle" data-id="' + r.id + '" ' + (isOn ? 'checked' : '') + '>' +
                  '    <span class="dy-switch-slider"></span>' +
                  '  </label>';
        }
        html += '  </div>';

        if (r.baslik) {
          html += '  <div class="dy-msg-title">' + esc(r.baslik) + '</div>';
        }
        html += '  <div class="dy-auto-msg">' + esc(r.mesaj) + '</div>';

        html += '  <div class="dy-auto-foot">';
        html += '    <span class="dy-muted">Sonraki: <strong class="dy-mono" data-cd-id="' + r.id + '">' + esc(cdTxt) + '</strong></span>';
        if (CAN_EDIT) {
          html += '  <div class="d-flex gap-1 align-items-center">';
          html += '    <select class="form-select form-select-sm dy-act-interval" data-id="' + r.id + '" style="width:auto;padding:.15rem 1.7rem .15rem .5rem;font-size:.74rem">';
          [900, 1800, 3600, 21600, 0].forEach(function (sec) {
            var lbl = sec === 0 ? 'Kapat' : (sec === 900 ? '15 dk' : sec === 1800 ? '30 dk' : sec === 3600 ? '1 saat' : '6 saat');
            html += '    <option value="' + sec + '"' + (Number(r.tekrar_sn) === sec ? ' selected' : '') + '>' + lbl + '</option>';
          });
          html += '    </select>';
          html += '    <button type="button" class="dy-icon-btn send dy-act-force" data-id="' + r.id + '" title="Şimdi yayınla">Yayınla</button>';
          html += '  </div>';
        }
        html += '  </div>';
        html += '</div>';
      });
      $grid.html(html);
    }

    function statusBadgeHtml(r) {
      var out = [];
      var cnt = Number(r.send_count || 0);
      out.push('<span class="dy-b ' + (cnt > 0 ? 'dy-b-ch' : 'dy-b-muted') + '" title="Toplam gönderim sayısı">' + cnt + ' yayın</span>');

      if (r.last_sent_at) {
        out.push('<span class="dy-b dy-b-muted" title="Son gönderim: ' + esc(r.last_sent_at) + '">' + esc(r.last_sent_ago) + '</span>');
      } else {
        out.push('<span class="dy-b dy-b-muted">Henüz gönderilmedi</span>');
      }

      var st = String(r.last_status || '');
      if (st === 'ok') {
        out.push('<span class="dy-b dy-b-ok" title="' + esc(r.last_result) + '">Başarılı</span>');
      } else if (st === 'auto_ok') {
        out.push('<span class="dy-b dy-b-ok" title="' + esc(r.last_result) + '">Oto · OK</span>');
      } else if (st === 'error') {
        out.push('<span class="dy-b dy-b-err" title="' + esc(r.last_result) + '">Hata</span>');
      } else if (st === 'ready') {
        out.push('<span class="dy-b dy-b-warn">Hazır</span>');
      }
      return '<div class="dy-hist-stack">' + out.join('') + '</div>';
    }

    function renderTable() {
      var q = (filters.q || '').toLowerCase().trim();
      var rows = (state.rows || []).filter(function (r) {
        if (filters.tip !== 'all' && r.tip !== filters.tip) return false;
        if (filters.kanal !== '' && r.kanal !== filters.kanal) return false;
        if (filters.mode === 'auto' && !(Number(r.tekrar_sn) > 0 && Number(r.aktif) === 1)) return false;
        if (filters.mode === 'manual' && Number(r.tekrar_sn) > 0) return false;
        if (q) {
          var hay = (String(r.id) + ' ' + (r.baslik || '') + ' ' + (r.mesaj || '') + ' ' + (r.admin || '') + ' ' + (r.kanal_label || '')).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });

      $('#dyFilterCount').text(rows.length + ' / ' + (state.rows || []).length + ' kayıt');

      var $tb = $('#dyTableBody');
      if (!rows.length) {
        $tb.html('<tr><td colspan="6" class="text-center dy-muted py-4">Eşleşen duyuru şablonu bulunamadı.</td></tr>');
        return;
      }

      var otoOn = !!(state.ayar && Number(state.ayar.oto_aktif) === 1);
      var html = '';
      rows.forEach(function (r) {
        var isBig = r.tip === 'big';
        var isScheduled = Number(r.tekrar_sn) > 0;
        var isOn = Number(r.aktif) === 1;
        var rem = currentRemaining(r.next_in_sec);

        html += '<tr>';
        html += '  <td class="dy-mono dy-muted">#' + r.id + '</td>';
        html += '  <td>';
        if (r.baslik) html += '<div class="dy-msg-title">' + esc(r.baslik) + '</div>';
        html += '    <div class="dy-msg-text">' + esc(r.mesaj) + '</div>';
        html += '    <div class="dy-msg-admin">Ekleyen: ' + esc(r.admin || '-') + (r.last_result ? ' · <span class="dy-mono">' + esc(r.last_result) + '</span>' : '') + '</div>';
        html += '  </td>';
        html += '  <td>';
        html += '    <div class="dy-hist-stack">';
        html += '      <span class="dy-b ' + (isBig ? 'dy-b-b' : 'dy-b-n') + '">' + (isBig ? '/b Büyük' : '/n Küçük') + '</span>';
        html += '      <span class="dy-b dy-b-ch">' + esc(r.kanal_label) + '</span>';
        html += '    </div>';
        html += '  </td>';
        html += '  <td>';
        if (isScheduled) {
          html += '  <div class="d-flex align-items-center gap-2">';
          if (CAN_EDIT) {
            html += '  <label class="dy-switch sm" title="Oto-duyuru aç/kapat">' +
                    '    <input type="checkbox" class="dy-act-toggle" data-id="' + r.id + '" ' + (isOn ? 'checked' : '') + '>' +
                    '    <span class="dy-switch-slider"></span>' +
                    '  </label>';
          }
          html += '    <div>';
          html += '      <div><span class="dy-b ' + (isOn && otoOn ? 'dy-b-ok' : 'dy-b-muted') + '">Her ' + esc(r.tekrar_label) + '</span></div>';
          html += '      <div class="dy-muted dy-mono" style="font-size:.71rem;margin-top:2px" data-cd-id="' + r.id + '">' +
                  esc((isOn && otoOn) ? fmtCountdown(rem) : 'Pasif') + '</div>';
          html += '    </div>';
          html += '  </div>';
        } else {
          html += '  <span class="dy-b dy-b-muted">Tek Seferlik</span>';
        }
        html += '  </td>';
        html += '  <td>' + statusBadgeHtml(r) + '</td>';
        html += '  <td>';
        if (CAN_EDIT) {
          html += '  <div class="dy-row-actions">';
          html += '    <button type="button" class="dy-icon-btn send dy-act-resend" data-id="' + r.id + '" title="Tek tıkla oyuna tekrar gönder">Gönder</button>';
          html += '    <button type="button" class="dy-icon-btn dy-act-load" data-id="' + r.id + '" title="Komuta editörüne yükle">Editöre Al</button>';
          html += '    <button type="button" class="dy-icon-btn dy-act-edit" data-id="' + r.id + '" title="Şablonu düzenle">Düzenle</button>';
          html += '    <button type="button" class="dy-icon-btn del dy-act-del" data-id="' + r.id + '" title="Şablonu sil">Sil</button>';
          html += '  </div>';
        }
        html += '  </td>';
        html += '</tr>';
      });
      $tb.html(html);
    }

    function renderLogs() {
      var logs = state.logs || [];
      var $tb = $('#dyLogBody');
      if (!logs.length) {
        $tb.html('<tr><td colspan="6" class="text-center dy-muted py-4">Henüz gönderim geçmişi kaydı yok.</td></tr>');
        return;
      }

      var kaynakMap = {
        anlik: ['Anlık', 'dy-b-n'],
        sablon: ['Şablon', 'dy-b-ch'],
        'kaydet+gonder': ['Kaydet+Yayınla', 'dy-b-n'],
        panel_oto: ['Oto (Panel)', 'dy-b-ok'],
        oto_manuel: ['Oto (Test)', 'dy-b-warn'],
        cron: ['Oto (Cron)', 'dy-b-ok']
      };

      var html = '';
      logs.forEach(function (l) {
        var isBig = l.tip === 'big';
        var isOk = l.durum === 'ok';
        var km = kaynakMap[l.kaynak] || [l.kaynak || 'Manuel', 'dy-b-muted'];

        html += '<tr>';
        html += '  <td style="white-space:nowrap">';
        html += '    <div style="font-weight:700;font-size:.82rem">' + esc(l.ago || '-') + '</div>';
        html += '    <div class="dy-muted dy-mono" style="font-size:.7rem">' + esc(l.created_at) + '</div>';
        html += '  </td>';
        html += '  <td><span class="dy-b ' + km[1] + '">' + esc(km[0]) + '</span></td>';
        html += '  <td>';
        html += '    <div class="dy-hist-stack">';
        html += '      <span class="dy-b ' + (isBig ? 'dy-b-b' : 'dy-b-n') + '">' + (isBig ? '/b' : '/n') + '</span>';
        html += '      <span class="dy-b dy-b-ch">' + esc(l.kanal_label) + '</span>';
        html += '    </div>';
        html += '  </td>';
        html += '  <td>';
        html += '    <div class="dy-msg-text">' + esc(l.mesaj) + '</div>';
        html += '    <div class="dy-msg-admin">' + esc(l.admin || '-') + '</div>';
        html += '  </td>';
        html += '  <td>';
        html += '    <span class="dy-b ' + (isOk ? 'dy-b-ok' : 'dy-b-err') + '">' + (isOk ? 'Başarılı' : 'Hata') + '</span>';
        html += '    <div class="dy-muted dy-mono" style="font-size:.71rem;margin-top:2px">' + esc(l.detay) + '</div>';
        html += '  </td>';
        html += '  <td class="text-end">';
        if (CAN_EDIT) {
          html += '  <button type="button" class="dy-icon-btn send dy-act-log-resend" data-msg="' + esc(l.mesaj) + '" data-tip="' + esc(l.tip) + '" data-kanal="' + esc(l.kanal) + '">Tekrar Gönder</button>';
        }
        html += '  </td>';
        html += '</tr>';
      });
      $tb.html(html);
    }

    function renderAll() {
      renderKpis();
      renderAutoSection();
      renderTable();
      renderLogs();
    }

    function findRow(id) {
      id = Number(id);
      var rows = state.rows || [];
      for (var i = 0; i < rows.length; i++) {
        if (Number(rows[i].id) === id) return rows[i];
      }
      return null;
    }

    /* ==================== CANLI KANAL DURUMU ==================== */
    function loadChannelStatus() {
      $.getJSON(BASE + '/KanalDurum').done(function (res) {
        if (!res || !res.ok || !res.channels) return;
        var onlineCount = 0;
        Object.keys(res.channels).forEach(function (ch) {
          var info = res.channels[ch];
          if (info.online) onlineCount++;
          var $dot = $('.dy-ch-btn[data-kanal="' + ch + '"] .dy-ch-dot');
          $dot.removeClass('on off').addClass(info.online ? 'on' : 'off');
        });
        var $allDot = $('.dy-ch-btn[data-kanal="all"] .dy-ch-dot');
        $allDot.removeClass('on off').addClass(onlineCount > 0 ? 'on' : 'off');
      });
    }

    /* ==================== OTO-DUYURU TICK ==================== */
    function runTick(forceId, silent) {
      if (tickInFlight) return;
      tickInFlight = true;
      lastTickAt = Date.now();
      post('Tick', forceId ? { force_id: forceId } : {}, function (err, res) {
        tickInFlight = false;
        if (err || !res || !res.ok) {
          if (!silent) notify(false, err || (res && res.error) || 'Zamanlayıcı kontrolü başarısız');
          return;
        }
        if (res.state) applyState(res.state);
        var sentN = (res.sent || []).length;
        var failN = (res.failed || []).length;
        if (sentN > 0) {
          notify(true, sentN + ' otomatik duyuru oyuna yayınlandı.');
        } else if (failN > 0) {
          notify(false, failN + ' otomatik duyuru gönderilemedi: ' + ((res.failed[0] && res.failed[0].error) || 'P2P'));
        } else if (!silent) {
          notify(true, res.skipped === 'oto_kapali' ? 'Oto-Duyuru motoru duraklatılmış.' : 'Şu an vadesi gelmiş duyuru yok.');
        }
      });
    }

    function refreshData(silent) {
      $.getJSON(BASE + '/Veri').done(function (res) {
        if (res && res.ok) {
          applyState(res);
          if (!silent) notify(true, 'Veriler güncellendi');
        }
      }).fail(function () {
        if (!silent) notify(false, 'Veriler alınamadı');
      });
    }

    /* ==================== EVENT HANDLERS ==================== */
    // Tip secici
    $(document).on('click', '.dy-type-btn', function () {
      var tip = $(this).data('tip') === 'big' ? 'big' : 'notice';
      composer.tip = tip;
      $('.dy-type-btn').removeClass('active');
      $(this).addClass('active');
      updateHud(true);
    });

    // Kanal secici
    $(document).on('click', '.dy-ch-btn', function () {
      composer.kanal = String($(this).data('kanal') || 'all');
      $('.dy-ch-btn').removeClass('active');
      $(this).addClass('active');
      updateHud(false);
    });

    // Tekrar araligi secici
    $(document).on('click', '.dy-int-btn', function () {
      composer.tekrar_sn = Number($(this).data('sec') || 0);
      $('.dy-int-btn').removeClass('active');
      $(this).addClass('active');
    });

    // Mesaj yazarken canli HUD
    $('#dyMesaj').on('input', function () {
      updateHud(false);
    });

    // Hizli sembol & kisayol butonlari
    $(document).on('click', '.dy-sym-insert', function () {
      var txt = $(this).attr('data-insert') || '';
      insertAtCursor(document.getElementById('dyMesaj'), txt);
    });

    // Hazir sablon doldurma
    $(document).on('click', '.dy-preset-btn', function () {
      var msg = $(this).attr('data-msg') || '';
      var tip = $(this).attr('data-tip') || 'notice';
      var title = $(this).attr('data-title') || '';
      $('#dyMesaj').val(msg);
      $('#dyBaslik').val(title);
      composer.tip = tip;
      $('.dy-type-btn').removeClass('active');
      $('.dy-type-btn[data-tip="' + tip + '"]').addClass('active');
      updateHud(true);
    });

    // HUD animasyon oynat
    $('#dyHudReplay').on('click', function () {
      updateHud(true);
    });

    // Temizle
    $('#dyBtnClear').on('click', function () {
      $('#dyBaslik').val('');
      $('#dyMesaj').val('');
      updateHud(false);
    });

    // Hemen Yayinla (anlik)
    $('#dyBtnAnlik').on('click', function () {
      var mesaj = ($('#dyMesaj').val() || '').trim();
      if (!mesaj) { notify(false, 'Lütfen bir duyuru metni yazın'); return; }
      var $btn = $(this).prop('disabled', true);
      post('AnlikGonder', { mesaj: mesaj, tip: composer.tip, kanal: composer.kanal }, function (err, res) {
        $btn.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Gönderilemedi');
          return;
        }
        notify(true, res.success);
        updateHud(true);
      });
    });

    // Kaydet ve Yayinla / Sadece Sablon Kaydet
    function saveTemplate(andSend, $btn) {
      var mesaj = ($('#dyMesaj').val() || '').trim();
      if (!mesaj) { notify(false, 'Lütfen bir duyuru metni yazın'); return; }
      var baslik = ($('#dyBaslik').val() || '').trim();
      $btn.prop('disabled', true);
      post('Ekle', {
        baslik: baslik,
        mesaj: mesaj,
        tip: composer.tip,
        kanal: composer.kanal,
        tekrar_sn: composer.tekrar_sn,
        aktif: 1,
        gonder: andSend ? 1 : 0
      }, function (err, res) {
        $btn.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Kaydedilemedi');
          return;
        }
        notify(true, res.success);
        $('#dyBaslik').val('');
        $('#dyMesaj').val('');
        updateHud(false);
      });
    }

    $('#dyBtnKaydetYayinla').on('click', function () { saveTemplate(true, $(this)); });
    $('#dyBtnKaydet').on('click', function () { saveTemplate(false, $(this)); });

    // Master Oto-Duyuru Switch
    $('#dyMasterToggle').on('change', function () {
      var on = $(this).is(':checked') ? 1 : 0;
      post('OtoMaster', { on: on }, function (err, res) {
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Güncellenemedi');
          refreshData(true);
          return;
        }
        notify(true, res.success);
      });
    });

    // Simdi Kontrol Et
    $('#dyBtnTickNow').on('click', function () { runTick(0, false); });

    // Yenile
    $('#dyBtnRefresh').on('click', function () {
      refreshData(false);
      loadChannelStatus();
    });

    // Cron bilgi kutusu ac/kapat + kopyala
    $('#dyBtnCronToggle').on('click', function () {
      $('#dyCronBox').toggleClass('d-none');
    });
    $(document).on('click', '.dy-copy-btn', function () {
      var target = $($(this).data('target')).text().trim();
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(target).then(function () {
          notify(true, 'Komut panoya kopyalandı');
        });
      } else {
        notify(true, 'Komutu seçip kopyalayabilirsiniz');
      }
    });

    // Tekil sablon toggle
    $(document).on('change', '.dy-act-toggle', function () {
      var id = Number($(this).data('id'));
      var on = $(this).is(':checked') ? 1 : 0;
      post('Toggle', { id: id, on: on }, function (err, res) {
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Durum değiştirilemedi');
          return;
        }
        notify(true, res.success);
      });
    });

    // Oto-duyuru kartindan hizli aralik degistirme
    $(document).on('change', '.dy-act-interval', function () {
      var id = Number($(this).data('id'));
      var sec = Number($(this).val() || 0);
      post('Toggle', { id: id, on: sec > 0 ? 1 : 0, tekrar_sn: sec }, function (err, res) {
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Aralık güncellenemedi');
          return;
        }
        notify(true, sec > 0 ? 'Tekrar aralığı güncellendi' : 'Oto-duyuru kapatıldı');
      });
    });

    // Oto kartindan hemen tetikle
    $(document).on('click', '.dy-act-force', function () {
      var id = Number($(this).data('id'));
      runTick(id, false);
    });

    // Tablodan tek tikla tekrar gonder
    $(document).on('click', '.dy-act-resend', function () {
      var id = Number($(this).data('id'));
      var r = findRow(id);
      if (!r) return;
      var $btn = $(this).prop('disabled', true);
      post('AnlikGonder', { id: r.id, mesaj: r.mesaj, tip: r.tip, kanal: r.kanal }, function (err, res) {
        $btn.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Gönderilemedi');
          return;
        }
        notify(true, res.success);
      });
    });

    // Logdan tekrar gonder
    $(document).on('click', '.dy-act-log-resend', function () {
      var $btn = $(this).prop('disabled', true);
      post('AnlikGonder', {
        mesaj: $btn.attr('data-msg') || '',
        tip: $btn.attr('data-tip') || 'notice',
        kanal: $btn.attr('data-kanal') || 'all'
      }, function (err, res) {
        $btn.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Gönderilemedi');
          return;
        }
        notify(true, res.success);
      });
    });

    // Editore Yukle
    $(document).on('click', '.dy-act-load', function () {
      var r = findRow($(this).data('id'));
      if (!r) return;
      $('#dyBaslik').val(r.baslik || '');
      $('#dyMesaj').val(r.mesaj || '');
      composer.tip = r.tip === 'big' ? 'big' : 'notice';
      composer.kanal = r.kanal || 'all';
      composer.tekrar_sn = Number(r.tekrar_sn || 0);

      $('.dy-type-btn').removeClass('active');
      $('.dy-type-btn[data-tip="' + composer.tip + '"]').addClass('active');
      $('.dy-ch-btn').removeClass('active');
      $('.dy-ch-btn[data-kanal="' + composer.kanal + '"]').addClass('active');
      $('.dy-int-btn').removeClass('active');
      $('.dy-int-btn[data-sec="' + composer.tekrar_sn + '"]').addClass('active');

      updateHud(true);
      window.scrollTo({ top: 0, behavior: 'smooth' });
      notify(true, 'Şablon komuta editörüne yüklendi');
    });

    // Sablon Sil
    $(document).on('click', '.dy-act-del', function () {
      var id = Number($(this).data('id'));
      var doDelete = function () {
        post('Sil', { id: id }, function (err, res) {
          if (res && res.state) applyState(res.state);
          if (err || !res.success) {
            notify(false, err || (res && res.error) || 'Silinemedi');
            return;
          }
          notify(true, res.success);
        });
      };
      if (window.Swal) {
        window.Swal.fire({
          title: 'Şablon silinsin mi?',
          text: '#' + id + ' numaralı kayıtlı duyuru silinecek.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#c0352b',
          confirmButtonText: 'Evet, sil',
          cancelButtonText: 'İptal'
        }).then(function (ans) {
          if (ans.isConfirmed || ans.value) doDelete();
        });
      } else if (confirm('#' + id + ' numaralı şablon silinsin mi?')) {
        doDelete();
      }
    });

    // Duzenleme Modali
    var editModalInst = null;
    function openEditModal(r) {
      $('#dyEditId').val(r.id);
      $('#dyEditBaslik').val(r.baslik || '');
      $('#dyEditMesaj').val(r.mesaj || '');
      $('#dyEditTip').val(r.tip === 'big' ? 'big' : 'notice');
      $('#dyEditKanal').val(r.kanal || 'all');
      $('#dyEditTekrar').val(String(r.tekrar_sn || 0));
      $('#dyEditAktif').prop('checked', Number(r.aktif) === 1);
      updateEditPreview();

      var modalEl = document.getElementById('dyEditModal');
      if (window.bootstrap && window.bootstrap.Modal) {
        editModalInst = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        editModalInst.show();
      } else {
        $(modalEl).modal('show');
      }
    }

    function closeEditModal() {
      var modalEl = document.getElementById('dyEditModal');
      if (editModalInst) {
        editModalInst.hide();
      } else if (window.bootstrap && window.bootstrap.Modal) {
        var inst = window.bootstrap.Modal.getInstance(modalEl);
        if (inst) inst.hide();
      } else {
        $(modalEl).modal('hide');
      }
    }

    function updateEditPreview() {
      var msg = ($('#dyEditMesaj').val() || '').trim();
      var tip = $('#dyEditTip').val();
      $('#dyEditLen').text(($('#dyEditMesaj').val() || '').length + ' / 120');
      var $prev = $('#dyEditMiniPreview');
      $prev.text((tip === 'big' ? '[/b BÜYÜK] ' : '[/n] ') + (msg || 'Önizleme metni...'));
      $prev.css('borderColor', tip === 'big' ? '#c99a3e' : 'rgba(255,214,102,.35)');
    }

    $(document).on('click', '.dy-act-edit', function () {
      var r = findRow($(this).data('id'));
      if (r) openEditModal(r);
    });

    $('#dyEditMesaj, #dyEditTip').on('input change', updateEditPreview);

    $('#dyEditForm').on('submit', function (e) {
      e.preventDefault();
      var $btn = $('#dyEditSaveBtn').prop('disabled', true);
      post('Guncelle', {
        id: $('#dyEditId').val(),
        baslik: $('#dyEditBaslik').val(),
        mesaj: $('#dyEditMesaj').val(),
        tip: $('#dyEditTip').val(),
        kanal: $('#dyEditKanal').val(),
        tekrar_sn: $('#dyEditTekrar').val(),
        aktif: $('#dyEditAktif').is(':checked') ? 1 : 0
      }, function (err, res) {
        $btn.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Güncellenemedi');
          return;
        }
        closeEditModal();
        notify(true, res.success);
      });
    });

    // Sekmeler (Sablonlar vs Gonderim Gecmisi)
    $(document).on('click', '.dy-tab', function () {
      var tab = $(this).data('tab');
      $('.dy-tab').removeClass('active');
      $(this).addClass('active');
      if (tab === 'logs') {
        $('#dyPaneTemplates').addClass('d-none');
        $('#dyPaneLogs').removeClass('d-none');
      } else {
        $('#dyPaneLogs').addClass('d-none');
        $('#dyPaneTemplates').removeClass('d-none');
      }
    });

    // Arama & Filtreler
    $('#dySearch').on('input', function () {
      filters.q = $(this).val() || '';
      renderTable();
    });
    $(document).on('click', '.dy-fpill[data-ftip]', function () {
      filters.tip = String($(this).data('ftip') || 'all');
      $('.dy-fpill[data-ftip]').removeClass('active');
      $(this).addClass('active');
      renderTable();
    });
    $(document).on('click', '.dy-fpill[data-fmode]', function () {
      filters.mode = String($(this).data('fmode') || 'all');
      $('.dy-fpill[data-fmode]').removeClass('active');
      $(this).addClass('active');
      renderTable();
    });
    $('#dyFilterKanal').on('change', function () {
      filters.kanal = $(this).val() || '';
      renderTable();
    });

    // Gecmisi Temizle
    $('#dyBtnClearLogs').on('click', function () {
      if (!confirm('Tüm gönderim geçmişi kayıtları temizlensin mi?')) return;
      post('LogTemizle', {}, function (err, res) {
        if (res && res.state) applyState(res.state);
        if (err || !res.success) { notify(false, err || (res && res.error) || 'Temizlenemedi'); return; }
        notify(true, res.success);
      });
    });

    // Ilk calistirma
    updateHud(false);
    renderAll();
    loadChannelStatus();

    // 1 sn yerel geri sayim + 30 sn periyodik oto-duyuru kontrolu
    setInterval(updateCountdowns, 1000);
    setInterval(function () {
      var otoOn = !!(state.ayar && Number(state.ayar.oto_aktif) === 1);
      if (CAN_EDIT && otoOn && (state.stats && state.stats.active_auto > 0)) {
        runTick(0, true);
      }
    }, 30000);
  }

  boot();
})();
