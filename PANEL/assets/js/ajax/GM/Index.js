/* GM Yonetimi Komuta Merkezi - Akilli Arama, RELOAD a, gmhost, command_log */
(function () {
  'use strict';
  if (window.__gmCommandCenterBooted) return;
  window.__gmCommandCenterBooted = true;

  function boot() {
    if (!window.jQuery) {
      setTimeout(boot, 60);
      return;
    }
    var $ = window.jQuery;
    var root = document.getElementById('gmRoot');
    if (!root) return;

    var BASE = (root.getAttribute('data-base') || '').replace(/\/+$/, '');
    var CSRF_NAME = root.getAttribute('data-csrf-name') || 'csrf_token';
    var CSRF_HASH = root.getAttribute('data-csrf-hash') || '';
    var CAN_ADD = root.getAttribute('data-can-add') === '1';
    var CAN_EDIT = root.getAttribute('data-can-edit') === '1';
    var CAN_DELETE = root.getAttribute('data-can-delete') === '1';

    var AUTH_META = {
      IMPLEMENTOR: { tr: 'Tam Yetkili', cls: 'gm-auth-IMPLEMENTOR' },
      HIGH_WIZARD: { tr: 'Üst GM', cls: 'gm-auth-HIGH_WIZARD' },
      GOD:         { tr: 'GM / Moderatör', cls: 'gm-auth-GOD' },
      LOW_WIZARD:  { tr: 'Yardımcı GM', cls: 'gm-auth-LOW_WIZARD' },
      PLAYER:      { tr: 'Askıda (Oyuncu)', cls: 'gm-auth-PLAYER' }
    };

    var JOB_NAMES = ['Savaşçı (E)', 'Ninja (K)', 'Sura (E)', 'Şaman (K)', 'Savaşçı (K)', 'Ninja (E)', 'Sura (K)', 'Şaman (E)', 'Lycan'];

    var CAT_META = {
      item:   { label: 'Eşya', cls: 'gm-cat-item' },
      mob:    { label: 'Canavar', cls: 'gm-cat-mob' },
      ban:    { label: 'Ceza/DC', cls: 'gm-cat-ban' },
      notice: { label: 'Duyuru', cls: 'gm-cat-notice' },
      reload: { label: 'Sistem', cls: 'gm-cat-reload' },
      level:  { label: 'Karakter', cls: 'gm-cat-level' },
      other:  { label: 'Diğer', cls: 'gm-cat-other' }
    };

    var state = null;
    try {
      var initEl = document.getElementById('gmInitialState');
      if (initEl) state = JSON.parse(initEl.textContent || '{}');
    } catch (e) { state = null; }
    if (!state || !Array.isArray(state.gms)) {
      state = { ok: true, stats: {}, gms: [], hosts: [], client_ip: '', suggested_ip: '' };
    }

    var gmFilters = { q: '', auth: '', online: '' };
    var logState = { loaded: false, username: '', q: '', cat: '', date_from: '', date_to: '', limit: 100, offset: 0, total: 0 };
    var pendingReload = false;
    var acTimer = null;
    var modalInst = null;

    function esc(s) {
      return String(s == null ? '' : s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function notify(ok, msg) {
      var text = msg || (ok ? 'İşlem başarılı' : 'Bir hata oluştu');
      if (window.toastr) {
        window.toastr[ok ? 'success' : 'error'](text);
        return;
      }
      if (window.Swal) {
        window.Swal.fire({ icon: ok ? 'success' : 'error', title: ok ? 'Başarılı' : 'Hata', text: text });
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

    function setPending(on) {
      pendingReload = !!on;
      $('#gmPendingBanner').toggleClass('d-none', !pendingReload);
    }

    function fmtMinsAgo(mins) {
      if (mins === null || mins === undefined) return 'Kayıt yok';
      mins = Number(mins);
      if (mins <= 1) return 'Az önce';
      if (mins < 60) return mins + ' dk önce';
      var h = Math.floor(mins / 60);
      if (h < 24) return h + ' sa önce';
      return Math.floor(h / 24) + ' gün önce';
    }

    function applyState(next) {
      if (!next || !Array.isArray(next.gms)) return;
      state = next;
      renderStats();
      renderGmTable();
      renderHosts();
    }

    /* ==================== KPI & ISTATISTIK ==================== */
    function renderStats() {
      var st = state.stats || {};
      $('#kpiTotalGm').text(st.total_gm || 0);
      $('#kpiTotalSub').text((st.active_gm || 0) + ' aktif yetkili · ' + (st.suspended_gm || 0) + ' askıda');
      $('#kpiOnlineGm').text(st.online_gm || 0);
      $('#kpiImplGm').text(st.implementor_gm || 0);
      $('#kpiHostCnt').text(st.gmhost_count || 0);
      $('#kpiTodayCmd').text('Bugünkü GM komutu: ' + (st.today_commands || 0));

      $('#tabCntGm').text((state.gms || []).length);
      $('#tabCntHost').text((state.hosts || []).length);

      var myIp = state.client_ip || '127.0.0.1';
      $('#gmMyIpLabel').text(myIp);
      var sug = state.suggested_ip || '';
      if (sug && sug !== myIp && sug !== '127.0.0.1') {
        $('#gmSuggestedIpLabel').text(sug);
        $('#gmHostAddSuggestedIp').removeClass('d-none');
      } else {
        $('#gmHostAddSuggestedIp').addClass('d-none');
      }
    }

    /* ==================== GM LISTESI TABLOSU ==================== */
    function renderGmTable() {
      var q = (gmFilters.q || '').toLowerCase().trim();
      var rows = (state.gms || []).filter(function (g) {
        if (gmFilters.auth && g.mAuthority !== gmFilters.auth) return false;
        if (gmFilters.online === '1' && !g.is_online) return false;
        if (q) {
          var hay = (String(g.mID) + ' ' + g.mName + ' ' + g.mAccount + ' ' + g.mAuthority + ' ' + g.last_ip).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });

      $('#gmFilterCount').text(rows.length + ' / ' + (state.gms || []).length + ' GM');
      var $tb = $('#gmTableBody');
      var colSpan = (CAN_EDIT || CAN_DELETE) ? 7 : 6;
      if (!rows.length) {
        $tb.html('<tr><td colspan="' + colSpan + '" class="text-center gm-muted py-4">Eşleşen GM kaydı bulunamadı.</td></tr>');
        return;
      }

      var html = '';
      rows.forEach(function (g) {
        var am = AUTH_META[g.mAuthority] || AUTH_META.PLAYER;
        var jobTxt = (g.job !== null && JOB_NAMES[g.job]) ? JOB_NAMES[g.job] : '';
        var lvlTxt = g.level !== null ? ('Lv.' + g.level) : 'Karakter yok';

        html += '<tr class="' + (g.is_suspended ? 'is-suspended' : '') + '">';
        html += '  <td class="gm-mono gm-muted">#' + g.mID + '</td>';
        html += '  <td>';
        html += '    <div class="gm-char-name">' + esc(g.mName);
        if (g.level !== null) {
          html += '    <span class="gm-b gm-cat-other">' + esc(lvlTxt) + '</span>';
        } else {
          html += '    <span class="gm-b gm-cat-ban" title="player.player tablosunda bu karakter bulunamadı">Eşleşmedi</span>';
        }
        html += '    </div>';
        html += '    <div class="gm-char-sub">' + esc(jobTxt || (g.char_exists ? 'Karakter #' + g.player_id : 'Veritabanında karakter bulunamadı')) + '</div>';
        html += '  </td>';
        html += '  <td>';
        html += '    <div class="gm-mono fw-bold">' + esc(g.mAccount) + '</div>';
        html += '    <div class="gm-char-sub">' + (g.account_status ? ('Hesap: ' + esc(g.account_status)) : 'Server: ' + esc(g.mServerIP)) + '</div>';
        html += '  </td>';
        html += '  <td>';
        html += '    <span class="gm-b ' + am.cls + '">' + esc(g.mAuthority) + '</span>';
        html += '    <div class="gm-char-sub">' + esc(am.tr) + '</div>';
        html += '  </td>';
        html += '  <td>';
        if (g.is_online) {
          html += '  <span class="gm-status on"><i></i>Çevrimiçi</span>';
        } else {
          html += '  <span class="gm-status off"><i></i>Çevrimdışı</span>';
        }
        html += '    <div class="gm-char-sub" title="' + esc(g.last_play || '') + '">' + esc(fmtMinsAgo(g.mins_ago)) + '</div>';
        html += '  </td>';
        html += '  <td>';
        html += '    <span class="gm-mono fw-semibold">' + esc(g.last_ip || '-') + '</span>';
        if (g.mContactIP) {
          html += '  <div class="gm-char-sub">Kısıtlı: <span class="gm-mono">' + esc(g.mContactIP) + '</span></div>';
        }
        html += '  </td>';

        if (CAN_EDIT || CAN_DELETE) {
          html += '<td><div class="gm-actions">';
          if (CAN_EDIT) {
            if (g.is_suspended) {
              var restoreTo = g.prev_authority || 'IMPLEMENTOR';
              html += '<button type="button" class="gm-btn ok gm-act-status" data-id="' + g.mID + '" data-action="activate" title="Yetkiyi geri yükle (' + esc(restoreTo) + ')">Aktifleştir</button>';
            } else {
              html += '<button type="button" class="gm-btn warn gm-act-status" data-id="' + g.mID + '" data-action="suspend" title="Yetkiyi geçici olarak PLAYER yap">Askıya Al</button>';
            }
            html += '<button type="button" class="gm-btn gm-act-edit" data-id="' + g.mID + '">Düzenle</button>';
          }
          if (CAN_DELETE) {
            html += '<button type="button" class="gm-btn del gm-act-del" data-id="' + g.mID + '" data-name="' + esc(g.mName) + '">Sil</button>';
          }
          html += '</div></td>';
        }
        html += '</tr>';
      });
      $tb.html(html);
    }

    /* ==================== IZINLI GM IP (gmhost) ==================== */
    function renderHosts() {
      var hosts = state.hosts || [];
      var $grid = $('#gmHostGrid');
      if (!hosts.length) {
        $grid.html(
          '<div class="gm-muted" style="grid-column:1/-1;padding:1.25rem;text-align:center;border:1px dashed var(--gm-line);border-radius:12px">' +
          '<code>common.gmhost</code> tablosunda henüz kayıtlı IP yok. Yukarıdaki formdan manuel IP ekleyebilir veya <strong>Kendi IP\'mi Ekle</strong> butonunu kullanabilirsiniz.' +
          '</div>'
        );
        return;
      }
      var html = '';
      hosts.forEach(function (h) {
        html += '<div class="gm-host-item">';
        html += '  <div>';
        html += '    <div class="gm-mono fw-bold" style="font-size:.92rem">' + esc(h.mIP) + '</div>';
        html += '    <div class="gm-muted" style="font-size:.72rem">İzinli GM girişi</div>';
        html += '  </div>';
        if (CAN_DELETE || CAN_EDIT) {
          html += '<button type="button" class="gm-btn del gm-act-host-del" data-ip="' + esc(h.mIP) + '">Sil</button>';
        }
        html += '</div>';
      });
      $grid.html(html);
    }

    /* ==================== GM KOMUT GECMISI (command_log) ==================== */
    function loadCommandLogs() {
      var $tb = $('#gmLogBody');
      $tb.html('<tr><td colspan="6" class="text-center gm-muted py-4">Komut geçmişi yükleniyor…</td></tr>');
      $.getJSON(BASE + '/KomutGecmisi', {
        username: logState.username,
        q: logState.q,
        cat: logState.cat,
        date_from: logState.date_from,
        date_to: logState.date_to,
        limit: logState.limit,
        offset: logState.offset
      }).done(function (res) {
        if (!res || !res.ok) {
          $tb.html('<tr><td colspan="6" class="text-center gm-muted py-4"><code>log.command_log</code> tablosu okunamadı.</td></tr>');
          return;
        }
        logState.loaded = true;
        logState.total = Number(res.total || 0);
        $('#tabCntLog').text(logState.total);

        // GM isimleri dropdown (ilk yuklemede doldur)
        var $sel = $('#gmLogUser');
        if ($sel.find('option').length <= 1 && Array.isArray(res.gm_names)) {
          res.gm_names.forEach(function (n) {
            $sel.append('<option value="' + esc(n) + '">' + esc(n) + '</option>');
          });
        }

        var items = res.items || [];
        if (!items.length) {
          $tb.html('<tr><td colspan="6" class="text-center gm-muted py-4">Seçili filtrelere uygun GM komutu bulunamadı.</td></tr>');
        } else {
          var html = '';
          items.forEach(function (it) {
            var cm = CAT_META[it.category] || CAT_META.other;
            html += '<tr>';
            html += '  <td class="gm-mono" style="white-space:nowrap;font-size:.78rem">' + esc(it.date) + '</td>';
            html += '  <td><strong>' + esc(it.username || '-') + '</strong><span class="d-block gm-muted gm-mono" style="font-size:.7rem">UID: ' + it.userid + '</span></td>';
            html += '  <td><span class="gm-b ' + cm.cls + '">' + esc(cm.label) + '</span></td>';
            html += '  <td><span class="gm-cmd-code">/' + esc(it.command) + '</span></td>';
            html += '  <td class="gm-mono" style="font-size:.8rem">' + esc(it.ip || '-') + '</td>';
            html += '  <td class="gm-mono gm-muted" style="font-size:.78rem">S:' + it.server + ' · P:' + it.port + '</td>';
            html += '</tr>';
          });
          $tb.html(html);
        }

        var start = logState.total === 0 ? 0 : (logState.offset + 1);
        var end = Math.min(logState.total, logState.offset + items.length);
        $('#gmLogInfo').text(start + ' – ' + end + ' / toplam ' + logState.total + ' komut');
        $('#gmLogPrev').prop('disabled', logState.offset <= 0);
        $('#gmLogNext').prop('disabled', (logState.offset + logState.limit) >= logState.total);
      }).fail(function () {
        $tb.html('<tr><td colspan="6" class="text-center gm-muted py-4">Komut geçmişi alınamadı.</td></tr>');
      });
    }

    /* ==================== AKILLI MODAL & KARAKTER AUTOCOMPLETE ==================== */
    function showModal() {
      var el = document.getElementById('gmModal');
      if (!el) return;
      if (window.bootstrap && window.bootstrap.Modal) {
        modalInst = window.bootstrap.Modal.getOrCreateInstance(el);
        modalInst.show();
      } else {
        $(el).modal('show');
      }
    }

    function hideModal() {
      var el = document.getElementById('gmModal');
      if (!el) return;
      if (modalInst) {
        modalInst.hide();
      } else if (window.bootstrap && window.bootstrap.Modal) {
        var inst = window.bootstrap.Modal.getInstance(el);
        if (inst) inst.hide();
      } else {
        $(el).modal('hide');
      }
    }

    function setPickedCard(p) {
      var $card = $('#gmPickedCard');
      if (!p) {
        $card.addClass('d-none').empty();
        return;
      }
      var warn = p.gm_id > 0 && Number($('#gmFormId').val()) !== Number(p.gm_id)
        ? '<span class="gm-b gm-cat-ban">Zaten GM (' + esc(p.gm_authority) + ')</span>'
        : '<span class="gm-b gm-auth-LOW_WIZARD">Doğrulandı</span>';
      $card.html(
        '<div><strong>' + esc(p.name) + '</strong> · Lv.' + p.level + ' · Hesap: <code class="gm-mono">' + esc(p.login) + '</code>' +
        (p.ip ? (' · IP: <span class="gm-mono">' + esc(p.ip) + '</span>') : '') + '</div>' + warn
      ).removeClass('d-none');
    }

    function openAddModal() {
      $('#gmModalTitle').text('Yeni GM Ekle');
      $('#gmFormMode').val('add');
      $('#gmFormId').val('0');
      $('#gmInputName').val('');
      $('#gmInputAccount').val('');
      $('#gmInputAuth').val('IMPLEMENTOR');
      $('#gmInputContactIp').val('');
      $('#gmInputServerIp').val('ALL');
      $('#gmAutoReload').prop('checked', true);
      $('#gmAcList').addClass('d-none').empty();
      setPickedCard(null);
      showModal();
      setTimeout(function () { $('#gmInputName').trigger('focus'); }, 180);
    }

    function openEditModal(g) {
      $('#gmModalTitle').text('GM Düzenle · #' + g.mID);
      $('#gmFormMode').val('edit');
      $('#gmFormId').val(g.mID);
      $('#gmInputName').val(g.mName);
      $('#gmInputAccount').val(g.mAccount);
      $('#gmInputAuth').val(g.mAuthority);
      $('#gmInputContactIp').val(g.mContactIP || '');
      $('#gmInputServerIp').val(g.mServerIP || 'ALL');
      $('#gmAutoReload').prop('checked', true);
      $('#gmAcList').addClass('d-none').empty();
      if (g.char_exists) {
        setPickedCard({ name: g.mName, login: g.mAccount, level: g.level || 1, ip: g.last_ip !== '-' ? g.last_ip : '', gm_id: g.mID, gm_authority: g.mAuthority });
      } else {
        setPickedCard(null);
      }
      showModal();
    }

    function searchCharacters(q) {
      $.getJSON(BASE + '/KarakterAra', { q: q }).done(function (res) {
        var $list = $('#gmAcList');
        if (!res || !res.ok || !res.items || !res.items.length) {
          $list.html('<div class="p-3 text-center gm-muted">Veritabanında eşleşen karakter bulunamadı.</div>').removeClass('d-none');
          return;
        }
        var html = '';
        res.items.forEach(function (p) {
          html += '<div class="gm-ac-item" data-json="' + esc(JSON.stringify(p)) + '">';
          html += '  <div>';
          html += '    <strong>' + esc(p.name) + '</strong> <span class="gm-b gm-cat-other">Lv.' + p.level + '</span>';
          html += '    <div class="gm-muted" style="font-size:.74rem">Hesap: <span class="gm-mono">' + esc(p.login) + '</span>' + (p.ip ? (' · ' + esc(p.ip)) : '') + '</div>';
          html += '  </div>';
          html += '  <div class="d-flex align-items-center gap-1">';
          if (p.is_online) html += '<span class="gm-status on"><i></i></span>';
          if (p.gm_id > 0) html += '<span class="gm-b gm-auth-' + esc(p.gm_authority) + '">' + esc(p.gm_authority) + '</span>';
          html += '  </div>';
          html += '</div>';
        });
        $list.html(html).removeClass('d-none');
      });
    }

    /* ==================== SUNUCUYA GONDER (RELOAD a) ==================== */
    function triggerReloadA($btn) {
      if ($btn) $btn.prop('disabled', true);
      post('SunucuyaGonder', {}, function (err, res) {
        if ($btn) $btn.prop('disabled', false);
        if (err || !res || !res.success) {
          notify(false, err || (res && res.error) || 'Sunucuya gönderilemedi');
          return;
        }
        setPending(false);
        notify(true, res.success);
      });
    }

    function refreshAll(silent) {
      $.getJSON(BASE + '/Veri').done(function (res) {
        if (res && res.ok) {
          applyState(res);
          if (!silent) notify(true, 'GM verileri güncellendi');
        }
      }).fail(function () {
        if (!silent) notify(false, 'Veriler alınamadı');
      });
    }

    function findGm(id) {
      id = Number(id);
      var list = state.gms || [];
      for (var i = 0; i < list.length; i++) {
        if (Number(list[i].mID) === id) return list[i];
      }
      return null;
    }

    /* ==================== OLAY DINLEYICILER ==================== */
    // Sekme degisimi
    $(document).on('click', '.gm-tab', function () {
      var tab = $(this).data('tab');
      $('.gm-tab').removeClass('active');
      $(this).addClass('active');
      $('#gmPaneList, #gmPaneHosts, #gmPaneLogs').addClass('d-none');
      if (tab === 'hosts') {
        $('#gmPaneHosts').removeClass('d-none');
      } else if (tab === 'logs') {
        $('#gmPaneLogs').removeClass('d-none');
        if (!logState.loaded) loadCommandLogs();
      } else {
        $('#gmPaneList').removeClass('d-none');
      }
    });

    // Ust butonlar
    $('#gmBtnOpenAdd').on('click', openAddModal);
    $('#gmBtnReload').on('click', function () { triggerReloadA($(this)); });
    $(document).on('click', '.gm-trigger-reload', function () { triggerReloadA($(this)); });
    $('#gmBtnRefresh').on('click', function () {
      refreshAll(false);
      if (logState.loaded) loadCommandLogs();
    });

    // GM Listesi arama & filtreleme
    $('#gmSearch').on('input', function () {
      gmFilters.q = $(this).val() || '';
      renderGmTable();
    });
    $(document).on('click', '.gm-fpill[data-fauth]', function () {
      gmFilters.auth = String($(this).data('fauth') || '');
      $('.gm-fpill[data-fauth]').removeClass('active');
      $(this).addClass('active');
      renderGmTable();
    });
    $(document).on('click', '.gm-fpill[data-fonline]', function () {
      gmFilters.online = String($(this).data('fonline') || '');
      $('.gm-fpill[data-fonline]').removeClass('active');
      $(this).addClass('active');
      renderGmTable();
    });

    // Satir islemleri: Askiya Al / Aktiflestir, Duzenle, Sil
    $(document).on('click', '.gm-act-status', function () {
      var $b = $(this).prop('disabled', true);
      var id = Number($b.data('id'));
      var act = String($b.data('action'));
      post('YetkiDurum', { mID: id, action: act }, function (err, res) {
        $b.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Yetki güncellenemedi');
          return;
        }
        setPending(true);
        notify(true, res.success);
      });
    });

    $(document).on('click', '.gm-act-edit', function () {
      var g = findGm($(this).data('id'));
      if (g) openEditModal(g);
    });

    $(document).on('click', '.gm-act-del', function () {
      var id = Number($(this).data('id'));
      var name = $(this).attr('data-name') || ('#' + id);
      var doDel = function () {
        post('Sil', { mID: id }, function (err, res) {
          if (res && res.state) applyState(res.state);
          if (err || !res.success) {
            notify(false, err || (res && res.error) || 'Silinemedi');
            return;
          }
          setPending(true);
          notify(true, res.success);
        });
      };
      if (window.Swal) {
        window.Swal.fire({
          title: 'GM silinsin mi?',
          text: name + ' GM listesinden kalıcı olarak silinecek.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#c0352b',
          confirmButtonText: 'Evet, sil',
          cancelButtonText: 'İptal'
        }).then(function (ans) {
          if (ans.isConfirmed || ans.value) doDel();
        });
      } else if (confirm(name + ' GM listesinden silinsin mi?')) {
        doDel();
      }
    });

    // Akilli karakter arama
    $('#gmInputName').on('focus input', function () {
      var q = $(this).val() || '';
      clearTimeout(acTimer);
      acTimer = setTimeout(function () { searchCharacters(q); }, 180);
    });
    $(document).on('click', '.gm-ac-item', function () {
      try {
        var p = JSON.parse($(this).attr('data-json') || '{}');
        $('#gmInputName').val(p.name || '');
        $('#gmInputAccount').val(p.login || '');
        setPickedCard(p);
      } catch (e) {}
      $('#gmAcList').addClass('d-none');
    });
    $(document).on('click', function (e) {
      if (!$(e.target).closest('.gm-ac-wrap').length) {
        $('#gmAcList').addClass('d-none');
      }
    });

    // GM Ekle / Duzenle form gonderimi
    $('#gmForm').on('submit', function (e) {
      e.preventDefault();
      var mode = $('#gmFormMode').val();
      var ep = mode === 'edit' ? 'Duzenle' : 'Ekle';
      var autoReload = $('#gmAutoReload').is(':checked') ? 1 : 0;
      var $btn = $('#gmFormSubmit').prop('disabled', true);

      post(ep, {
        mID: $('#gmFormId').val(),
        mName: $('#gmInputName').val(),
        mAccount: $('#gmInputAccount').val(),
        mAuthority: $('#gmInputAuth').val(),
        mContactIP: $('#gmInputContactIp').val(),
        mServerIP: $('#gmInputServerIp').val() || 'ALL',
        auto_reload: autoReload
      }, function (err, res) {
        $btn.prop('disabled', false);
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Kaydedilemedi');
          return;
        }
        hideModal();
        if (!autoReload || (res.reload && !res.reload.ok)) {
          setPending(true);
        } else {
          setPending(false);
        }
        notify(true, res.success);
      });
    });

    // GMHOST (Izinli IP) islemleri
    function addHostIp(ip) {
      ip = String(ip || '').trim();
      if (!ip) { notify(false, 'Lütfen geçerli bir IP adresi girin'); return; }
      post('HostEkle', { mIP: ip }, function (err, res) {
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'IP eklenemedi');
          return;
        }
        $('#gmHostInput').val('');
        setPending(true);
        notify(true, res.success);
      });
    }

    $('#gmHostForm').on('submit', function (e) {
      e.preventDefault();
      addHostIp($('#gmHostInput').val());
    });
    $('#gmHostAddMyIp').on('click', function () {
      addHostIp(state.client_ip || '127.0.0.1');
    });
    $('#gmHostAddSuggestedIp').on('click', function () {
      addHostIp(state.suggested_ip || '');
    });
    $(document).on('click', '.gm-act-host-del', function () {
      var ip = $(this).attr('data-ip') || '';
      if (!confirm(ip + ' adresini izinli GM IP listesinden silmek istiyor musunuz?')) return;
      post('HostSil', { mIP: ip }, function (err, res) {
        if (res && res.state) applyState(res.state);
        if (err || !res.success) {
          notify(false, err || (res && res.error) || 'Silinemedi');
          return;
        }
        setPending(true);
        notify(true, res.success);
      });
    });

    // Komut Gecmisi filtreleri ve sayfalama
    function applyLogFilters() {
      logState.username = $('#gmLogUser').val() || '';
      logState.q = $('#gmLogSearch').val() || '';
      logState.date_from = $('#gmLogFrom').val() || '';
      logState.date_to = $('#gmLogTo').val() || '';
      logState.offset = 0;
      loadCommandLogs();
    }
    $('#gmLogFilterBtn').on('click', applyLogFilters);
    $('#gmLogUser').on('change', applyLogFilters);
    $('#gmLogSearch').on('keydown', function (e) { if (e.key === 'Enter') applyLogFilters(); });
    $(document).on('click', '.gm-fpill[data-lcat]', function () {
      logState.cat = String($(this).data('lcat') || '');
      $('.gm-fpill[data-lcat]').removeClass('active');
      $(this).addClass('active');
      logState.offset = 0;
      loadCommandLogs();
    });
    $('#gmLogResetBtn').on('click', function () {
      $('#gmLogUser').val('');
      $('#gmLogSearch').val('');
      $('#gmLogFrom').val('');
      $('#gmLogTo').val('');
      logState.username = '';
      logState.q = '';
      logState.cat = '';
      logState.date_from = '';
      logState.date_to = '';
      logState.offset = 0;
      $('.gm-fpill[data-lcat]').removeClass('active');
      $('.gm-fpill[data-lcat=""]').addClass('active');
      loadCommandLogs();
    });
    $('#gmLogPrev').on('click', function () {
      logState.offset = Math.max(0, logState.offset - logState.limit);
      loadCommandLogs();
    });
    $('#gmLogNext').on('click', function () {
      logState.offset = logState.offset + logState.limit;
      loadCommandLogs();
    });

    // Ilk cizim
    renderStats();
    renderGmTable();
    renderHosts();
  }

  boot();
})();
