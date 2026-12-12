/* Anasayfa / komuta merkezi. Sunucudan gelen tum metinler esc() ile basilir. */
(function () {
  'use strict';
  var root = document.getElementById('ccRoot');
  if (!root) return;

  var BASE = root.dataset.base;
  var ADMIN = root.dataset.admin === '1';
  var STAT = root.dataset.stat === '1';
  var $ = function (id) { return document.getElementById(id); };

  var state = {
    server: null,      // son /Sunucu yaniti
    online: null,      // son /Ozet online bolumu
    selected: {},      // toplu islem secimi
    syserr: null, errCore: null,
    radar: null, radarTab: 'yang',
    sending: false,
    closedJob: sessionGet('ccClosedJob')
  };

  var SERVICES = [
    { key: 'db', label: 'DB' }, { key: 'auth', label: 'AUTH' },
    { key: 'ch1', label: 'CH1' }, { key: 'ch2', label: 'CH2' }, { key: 'ch3', label: 'CH3' }, { key: 'ch4', label: 'CH4' },
    { key: 'ch99', label: 'GAME99' }
  ];
  var ACT = { start: 'Başlat', stop: 'Durdur', restart: 'Yeniden başlat' };

  /* ------------------------------------------------------------ yardimcilar */
  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function num(v) { return v == null || v === '' ? '—' : Number(v).toLocaleString('tr-TR'); }
  function text(id, v) { var el = $(id); if (el) el.textContent = v == null ? '—' : v; }
  function html(id, v) {
    var el = $(id);
    // degismeyen icerigi yeniden basma: secim ve odak korunur
    if (el && el._html !== v) { el.innerHTML = v; el._html = v; }
  }
  function sessionGet(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
  function sessionSet(k, v) { try { sessionStorage.setItem(k, v); } catch (e) { /* yok say */ } }
  function duration(sec) {
    sec = Math.max(0, Math.floor(sec || 0));
    var d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
    if (d) return d + ' gün ' + h + ' sa';
    if (h) return h + ' sa ' + m + ' dk';
    return m ? m + ' dk' : sec + ' sn';
  }
  function size(bytes) {
    if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(1) + ' GB';
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
    return Math.max(1, Math.round(bytes / 1024)) + ' KB';
  }
  /* zaman damgalari sunucu saatine goredir */
  function stamp(ts) {
    if (!ts) return '—';
    return new Date(ts * 1000).toLocaleString('tr-TR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
  }
  function clock(ts) { return new Date(ts * 1000).toLocaleTimeString('tr-TR'); }

  function request(path, data) {
    var opt = { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } };
    if (data) {
      var fd = new FormData();
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
      fd.append(root.dataset.csrfName, root.dataset.csrfHash);
      opt.method = 'POST';
      opt.body = fd;
    }
    return fetch(BASE + '/' + path, opt).then(function (r) {
      return r.text().then(function (body) {
        try { return JSON.parse(body); } catch (e) {
          throw new Error(data
            ? 'Sunucu beklenmeyen yanıt döndü. Oturum veya güvenlik anahtarı süresi dolmuş olabilir: sayfayı yenileyin.'
            : 'Yanıt okunamadı (HTTP ' + r.status + '). Oturum kapanmış olabilir.');
        }
      });
    });
  }

  /* tek seferde bir istek; biten istek sonrakini planlar */
  function poller(fn, delay) {
    var timer = null, running = false, again = false;
    function run() {
      clearTimeout(timer);
      if (running) { again = true; return; }
      running = true;
      fn().catch(function () { /* fn kendi hatasini gosterir */ }).then(function () {
        running = false;
        timer = setTimeout(run, again ? 0 : (typeof delay === 'function' ? delay() : delay));
        again = false;
      });
    }
    return run;
  }

  function toast(ok, msg) {
    if (window.toastr) window.toastr[ok ? 'success' : 'error'](esc(msg));
    else window.alert(msg);
  }
  function ask(title, bodyHtml, button, danger, onConfirm) {
    if (window.Swal) {
      return window.Swal.fire({
        preConfirm: function () { if (onConfirm) onConfirm(); return true; },
        title: title, html: bodyHtml, icon: danger ? 'warning' : 'question', showCancelButton: true,
        confirmButtonText: button, cancelButtonText: 'Vazgeç', reverseButtons: true,
        confirmButtonColor: danger ? '#c0352b' : '#0e7490'
      }).then(function (r) { return !!(r.isConfirmed || r.value); });
    }
    return Promise.resolve(window.confirm(title));
  }

  var alerts = {};
  function setAlert(key, type, msg) {
    if (msg) alerts[key] = '<div class="alert alert-' + type + ' mb-3">' + esc(msg) + '</div>';
    else delete alerts[key];
    html('ccAlerts', Object.keys(alerts).map(function (k) { return alerts[k]; }).join(''));
  }

  /* ------------------------------------------------------------ ozet kartlari */
  function loadSummary() {
    return request('Ozet').then(function (j) {
      if (!j.ok) throw new Error(j.error);
      setAlert('ozet', 'warning', j.hatalar.length ? 'Bazı veriler okunamadı: ' + j.hatalar.join(', ') : '');
      if (j.online) { state.online = j.online; renderOnline(j.online); renderServices(); }
      if (j.sayilar) renderCounts(j.sayilar);
      if (j.bakim) state.bakim = j.bakim;
      renderMaintenance();
      if (j.canli) renderLive(j.canli);
    }).catch(function (e) { setAlert('ozet', 'danger', 'Özet alınamadı: ' + e.message); });
  }

  function renderOnline(o) {
    if (!o.erisim) {
      ['kOnline', 'kRed', 'kYellow', 'kBlue', 'kBot'].forEach(function (id) { text(id, 0); });
      text('kBotDetail', ' · açık kanal yok');
      html('kOnlineBar', '');
      return;
    }
    text('kOnline', num(o.toplam));
    text('kRed', num(o.bayrak.kirmizi)); text('kYellow', num(o.bayrak.sari)); text('kBlue', num(o.bayrak.mavi));
    text('kBot', num(o.bot));
    var b = o.bot_bayrak;
    text('kBotDetail', o.bot ? ' · K ' + b.kirmizi + ' / S ' + b.sari + ' / M ' + b.mavi : '');
    var total = o.bayrak.kirmizi + o.bayrak.sari + o.bayrak.mavi;
    html('kOnlineBar', [['e-red', o.bayrak.kirmizi], ['e-yellow', o.bayrak.sari], ['e-blue', o.bayrak.mavi]]
      .filter(function (x) { return x[1] > 0; })
      .map(function (x) { return '<span class="' + x[0] + '" style="width:' + (x[1] * 100 / total) + '%"></span>'; }).join(''));
  }

  function renderCounts(s) {
    text('kAcc', num(s.hesap)); text('kChar', num(s.karakter)); text('kBan', num(s.engelli)); text('kGuild', num(s.lonca));
    text('kToday', num(s.bugun_hesap)); text('kWeek', num(s.hafta_hesap)); text('kLogin', num(s.bugun_giren));
    var e = s.karakter_bayrak;
    dist('ccEmpireDist', [['Kırmızı', e.kirmizi, 'e-red'], ['Sarı', e.sari, 'e-yellow'], ['Mavi', e.mavi, 'e-blue']]);
    dist('ccJobDist', Object.keys(s.sinif).map(function (k) { return [k, s.sinif[k], '']; }));
  }

  function dist(id, rows) {
    var max = Math.max.apply(null, rows.map(function (r) { return r[1]; }).concat(1));
    html(id, rows.map(function (r) {
      return '<div class="cc-dist" title="' + esc(r[0]) + ': ' + num(r[1]) + '"><span>' + esc(r[0]) + '</span><div class="track"><span class="fill ' + r[2] +
        '" style="width:' + (r[1] * 100 / max) + '%"></span></div><b>' + num(r[1]) + '</b></div>';
    }).join(''));
  }

  function renderMaintenance() {
    var card = $('kBakimCard');
    if (!card) return;
    var b = state.bakim, auth = null;
    if (state.server && state.server.ok) auth = findService('auth');
    var on = !!(b && b.aktif), authDown = auth && !auth.running;
    if (!b && !auth) return;
    card.dataset.state = on || authDown ? 'warn' : 'ok';
    text('kBakim', on ? 'Bakımda' : (authDown ? 'Giriş kapalı' : 'Açık'));
    text('kBakimText', on ? (b.mesaj || 'Sunucu bakımda') : (authDown ? 'Bakım işaretli değil ama auth çalışmıyor.' : 'Oyuncular giriş yapabilir.'));
  }

  function renderLive(c) {
    html('ccRates', c.oranlar.map(function (r) {
      var boost = r.normal !== 100 || (r.premium !== null && r.premium !== 100);
      return '<span class="cc-chip' + (boost ? ' boost' : '') + '">' + esc(r.ad) + ' <b>%' + num(r.normal) + '</b>' +
        (r.premium !== null && r.premium !== r.normal ? '<span class="cc-muted">premium %' + num(r.premium) + '</span>' : '') + '</span>';
    }).join(''));
    html('ccEvents', c.etkinlikler.length
      ? c.etkinlikler.map(function (n) { return '<span class="cc-chip boost">' + esc(n) + '</span>'; }).join('')
      : '<span class="cc-muted">Şu an açık etkinlik yok</span>');
  }

  /* ------------------------------------------------------------ sunucu */
  function findService(name) {
    var list = (state.server && state.server.servis) || [];
    for (var i = 0; i < list.length; i++) if (list[i].name === name) return list[i];
    return null;
  }
  function coresOf(key) {
    var list = (state.server && state.server.servis) || [];
    if (key === 'db' || key === 'auth') return list.filter(function (s) { return s.name === key; });
    return list.filter(function (s) { return s.name.indexOf(key + '-') === 0; });
  }
  function jobRunning() { return !!(state.server && state.server.is && state.server.is.state === 'running'); }
  function canControl() {
    var s = state.server;
    return !!(s && s.ok && s.surum >= 2 && !s.mesgul && !jobRunning() && !state.sending);
  }

  function loadServer() {
    return request('Sunucu').then(function (j) {
      if (j.servis === undefined) throw new Error(j.error);
      state.server = j;
      setAlert('api', 'danger', !j.ok ? j.error : '');
      setAlert('surum', 'warning', j.ok && j.surum < 2
        ? 'Sunucudaki kontrol API eski sürüm: başlat/durdur, güvenli reboot, syserr ve yedek için yükleme betiğini çalıştırın (baslangic_freebsd/yukle_komuta_merkezi.ps1).' : '');
      var skew = j.saat_farki;
      setAlert('saat', 'warning', skew !== null && Math.abs(skew) > 300
        ? 'Sunucu saati panel bilgisayarından ' + duration(Math.abs(skew)) + (skew < 0 ? ' geride' : ' ileride') +
          '. Etkinlik saatleri ve "bugün" sayıları bundan etkilenir; sunucuda saati / ntpd ayarını kontrol edin.' : '');
      renderMemoryAlert(j);
      renderBadge(); renderJob(); renderServices(); renderHealth(); renderEvents(); renderMaintenance();
      text('ccStamp', 'Güncellendi ' + new Date().toLocaleTimeString('tr-TR'));
    }).catch(function (e) {
      state.server = null;
      setAlert('api', 'danger', 'Sunucu durumu alınamadı: ' + e.message);
      renderBadge(); renderServices();
    });
  }

  /* ------------------------------------------------------------ bellek korumasi */
  function mb(v) { return num(Math.round(v)) + ' MB'; }

  /* verilen hedeflerdeki kapali oyun kanallari ve tahmini ihtiyaclari */
  function stoppedChannels(targets) {
    var m = state.server && state.server.bellek;
    return SERVICES.filter(function (s) {
      return s.key.indexOf('ch') === 0 && (targets[0] === 'all' || targets.indexOf(s.key) >= 0);
    }).map(function (s) {
      var cores = coresOf(s.key).filter(function (c) { return !c.running; });
      return { label: s.label, count: cores.length, need: cores.reduce(function (n, c) { return n + ((m && m.need_mb[c.name]) || 0); }, 0) };
    }).filter(function (c) { return c.count; });
  }

  /* sunucudaki kuralin aynisi; son karar sunucudadir */
  function memoryRisk(targets) {
    var m = state.server && state.server.bellek;
    var list = m ? stoppedChannels(targets) : [];
    if (!list.length) return null;
    if (m.swap_full) return 'Swap %' + num(m.swap_pct) + ' dolu (sınır %' + num(m.swap_max_pct) + ').';
    var need = list.reduce(function (n, c) { return n + c.need; }, 0);
    return need > m.usable_mb
      ? list.map(function (c) { return c.label; }).join(', ') + ' için yaklaşık ' + mb(need) + ' gerekiyor, kullanılabilir ' + mb(m.usable_mb) + '.' : null;
  }

  function renderMemoryAlert(j) {
    var m = j.bellek, msg = '', type = 'danger';
    if (j.ok && j.surum >= 2 && !j.bellek_destek) {
      type = 'warning';
      msg = 'Bellek koruması sunucuda henüz yüklü değil: baslangic_freebsd/yukle_komuta_merkezi.ps1 betiğini çalıştırın.';
    } else if (j.ok && j.bellek_destek && !m) {
      type = 'warning';
      msg = 'Sunucu belleği ölçülemiyor; bellek koruması şu an devre dışı.';
    } else if (m) {
      var closed = stoppedChannels(['all']);
      var smallest = closed.length ? Math.min.apply(null, closed.map(function (c) { return c.need; })) : 0;
      if (m.swap_full) {
        msg = 'Bellek koruması etkin: swap %' + num(m.swap_pct) + ' dolu (sınır %' + num(m.swap_max_pct) + '). Yeni kanal açılmaz; açık kanalları durdurabilirsiniz.';
      } else if (closed.length && smallest > m.usable_mb) {
        type = 'warning';
        msg = 'Bellek koruması: kapalı kanalların hiçbiri için yeterli bellek yok (kullanılabilir ' + mb(m.usable_mb) + ').';
      }
    }
    setAlert('bellek', type, msg);
  }

  function renderBadge() {
    var el = $('ccSysBadge');
    if (!el) return;
    var s = state.server, st = 'bad', label = 'Bağlantı yok';
    if (s && s.ok) {
      var db = findService('db'), auth = findService('auth');
      var open = ['ch1', 'ch2', 'ch3', 'ch4', 'ch99'].filter(function (k) { return coresOf(k).some(function (c) { return c.running; }); }).length;
      var crash = s.servis.some(function (x) { return x.crashed; });
      if (crash) { label = 'Beklenmedik kapanma'; }
      else if (db && db.running && auth && auth.running && open) { st = 'ok'; label = 'Sunucu açık · ' + open + ' kanal'; }
      else if (db && !db.running && !open && !(auth && auth.running)) { label = 'Sunucu kapalı'; }
      else { st = 'warn'; label = 'Kısmen açık · ' + open + ' kanal'; }
    }
    el.dataset.state = st;
    el.lastElementChild.textContent = label;
  }

  /* ------------------------------------------------------------ servis kartlari */
  function svg(inner, size) {
    return '<svg viewBox="0 0 24 24" width="' + (size || 18) + '" height="' + (size || 18) + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + inner + '</svg>';
  }
  var ICON = {
    db: '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
    auth: '<path d="M12 3 4 6v6c0 4.5 3.2 8 8 9 4.8-1 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    ch: '<rect x="3" y="4" width="18" height="6" rx="1.5"/><rect x="3" y="14" width="18" height="6" rx="1.5"/><path d="M7 7h.01M7 17h.01"/>',
    map: '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
    start: '<path d="M7 4v16l13-8z"/>',
    stop: '<rect x="6" y="6" width="12" height="12" rx="1.5"/>',
    restart: '<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>'
  };
  var SVC_INFO = {
    db: { icon: 'db', sub: 'Veritabanı sunucusu' }, auth: { icon: 'auth', sub: 'Giriş sunucusu' },
    ch1: { icon: 'ch', sub: 'Oyun kanalı 1' }, ch2: { icon: 'ch', sub: 'Oyun kanalı 2' },
    ch3: { icon: 'ch', sub: 'Oyun kanalı 3' }, ch4: { icon: 'ch', sub: 'Oyun kanalı 4' },
    ch99: { icon: 'map', sub: 'Ek harita sunucusu' }
  };

  function renderServices() {
    var body = $('ccSvcBody');
    if (!body) return;
    var s = state.server;
    if (!s || !s.ok) {
      html('ccSvcSummary', '');
      html('ccSvcBody', '<div class="cc-muted">Kontrol API\'ye ulaşılamıyor.</div>');
      updateButtons();
      return;
    }
    var online = state.online && state.online.erisim ? state.online.core : null;
    var off = canControl() ? '' : ' disabled';
    var sum = { ok: 0, idle: 0, bad: 0, players: 0, bots: 0, counted: false };
    var hostSys = s.sistem || {}, hostCpu = hostSys.cpu_pct != null ? hostSys.cpu_pct : null,
        hostRam = hostSys.ram_pct != null ? hostSys.ram_pct : textPct(hostSys.ram);

    function card(svc) {
      var cores = coresOf(svc.key), info = SVC_INFO[svc.key];
      var up = cores.filter(function (c) { return c.running; }).length;
      var crashed = cores.some(function (c) { return c.crashed; });
      var st = !cores.length ? ['idle', 'Dizin yok'] : crashed ? ['bad', 'Beklenmedik kapanma'] :
        up === cores.length ? ['ok', 'Açık'] : up ? ['warn', 'Kısmen açık'] : ['idle', 'Kapalı'];
      sum[st[0] === 'warn' ? 'bad' : st[0]]++;
      var isGame = svc.key.indexOf('ch') === 0;
      var players = 0, bots = 0, counted = false;
      if (online) cores.forEach(function (c) {
        var o = c.running && online[c.port];
        if (o) { players += o.oyuncu; bots += o.bot; counted = true; }
      });
      if (counted) { sum.players += players; sum.bots += bots; sum.counted = true; }

      var load = isGame && counted ? '<span class="cc-svc-load" title="Oyuncu / bot">' + num(players) + (bots ? ' <small>+' + num(bots) + ' bot</small>' : '') + '</span>' : '';
      var mem = '';
      if (isGame && up < cores.length && s.bellek) {
        var closed = stoppedChannels([svc.key])[0], risk = memoryRisk([svc.key]);
        if (closed && risk) mem = '<div class="cc-memchip warn" title="' + esc(risk) + '">▲ Bellek yetersiz · ≈ ' + mb(closed.need) + '</div>';
        else if (closed) mem = '<div class="cc-memchip" title="Tahmini bellek ihtiyacı">≈ ' + mb(closed.need) + '</div>';
      }

      var canStart = cores.length && up < cores.length;
      function btn(act, disabled, primary) {
        return '<button type="button" class="cc-btn ' + act + (primary ? ' primary' : '') + ' cc-act" data-act="' + act + '" data-target="' + svc.key + '" title="' + esc(svc.label + ' · ' + ACT[act]) + '"' +
          (disabled ? ' disabled' : off) + '>' + svg(ICON[act], 14) + ACT[act].replace('Yeniden başlat', 'Yeniden') + '</button>';
      }
      return '<article class="cc-svccard st-' + st[0] + (state.selected[svc.key] ? ' sel' : '') + '">' +
        '<header><span class="cc-svc-ico">' + svg(ICON[info.icon], 18) + '</span>' +
        '<div class="cc-svc-title"><b>' + svc.label + '</b><small>' + esc(info.sub) + '</small></div>' +
        '<label class="cc-svc-sel" title="Toplu işlem için seç"><input type="checkbox" class="form-check-input cc-sel" value="' + svc.key + '"' +
        (state.selected[svc.key] ? ' checked' : '') + ' aria-label="' + svc.label + ' seç"></label></header>' +
        '<div class="cc-svc-state"><span class="cc-pulse"></span><strong>' + esc(st[1]) + (st[0] === 'warn' ? ' ' + up + '/' + cores.length : '') + '</strong>' + load + '</div>' +
        mem +
        '<div class="cc-svc-meta"><span>Çekirdek <b>' + up + '/' + cores.length + '</b></span>' +
        (isGame ? '<span>Oyuncu <b>' + (counted ? num(players) : '—') + '</b></span>'
                : '<span>CPU <b>' + (hostCpu != null ? '%' + num(hostCpu) : '—') + '</b></span><span>RAM <b>' + (hostRam != null ? '%' + num(hostRam) : '—') + '</b></span>') + '</div>' +
        '<div class="cc-svc-btns">' + btn('start', !canStart, canStart && !up) + btn('stop', !up) + btn('restart', !up) + '</div></article>';
    }

    var infra = SERVICES.filter(function (x) { return x.key.indexOf('ch') !== 0; }).map(card).join('');
    var games = SERVICES.filter(function (x) { return x.key.indexOf('ch') === 0; }).map(card).join('');
    html('ccSvcSummary',
      '<span class="cc-sum ok"><i></i>' + sum.ok + ' açık</span><span class="cc-sum off"><i></i>' + sum.idle + ' kapalı</span>' +
      (sum.bad ? '<span class="cc-sum bad"><i></i>' + sum.bad + ' sorunlu</span>' : '') +
      (sum.counted ? '<span class="cc-sum plain">' + num(sum.players) + ' oyuncu · ' + num(sum.bots) + ' bot</span>' : ''));
    html('ccSvcBody', '<div class="cc-svcgrid">' + infra + games + '</div>');
    updateButtons();
  }

  function selectedList() { return SERVICES.map(function (s) { return s.key; }).filter(function (k) { return state.selected[k]; }); }

  function updateButtons() {
    var ok = canControl(), n = selectedList().length;
    root.querySelectorAll('.cc-act[data-target="all"]').forEach(function (b) { b.disabled = !ok; });
    root.querySelectorAll('.cc-act[data-target="selected"]').forEach(function (b) { b.disabled = !ok || !n; });
    if ($('ccReboot')) $('ccReboot').disabled = !ok;
    text('ccSelNote', n ? n + ' servis seçili' : 'Toplu işlem için servis seçin');
    if ($('ccAll')) $('ccAll').checked = n === SERVICES.length;
  }

  function playerWarning() {
    var o = state.online;
    return o && o.erisim && o.toplam > 0
      ? '<p><b>Şu an ' + num(o.toplam) + ' oyuncu çevrimiçi.</b> Bu işlem duyurusuz uygulanır; uyarılı kapatma için “Güvenli Reboot” kullanın.</p>' : '';
  }

  function runAction(act, target) {
    var targets = target === 'selected' ? selectedList() : [target];
    if (!targets.length || !canControl()) return;
    var label = targets[0] === 'all' ? 'Tüm servisler' : targets.map(function (k) {
      return SERVICES.filter(function (s) { return s.key === k; })[0].label;
    }).join(', ');
    var body = '<p>' + esc(label) + '</p>';
    if (act !== 'start') {
      body += playerWarning();
      if (targets.indexOf('db') >= 0 || targets[0] === 'all') {
        body += '<p>DB kapatılacağı için açık tüm kanallar ve auth önce kapatılır' + (act === 'restart' ? ', ardından geri açılır' : '') + '.</p>';
      }
    } else if (targets.indexOf('db') < 0 && targets[0] !== 'all') {
      body += '<p class="text-muted">DB kapalıysa önce DB açılır.</p>';
    }
    var risk = act === 'stop' ? null : memoryRisk(targets), force = false;
    if (risk) {
      body += '<div class="cc-memwarn"><b>▲ Bellek yetersiz.</b> ' + esc(risk) +
        '<br>Koruma açıkken sığmayan kanallar açılmaz.' +
        '<label class="form-check"><input type="checkbox" class="form-check-input" id="ccForce">' +
        '<span class="form-check-label">Korumayı bu işlem için atla (sunucu süreçleri, DB ve MySQL dahil, öldürebilir)</span></label></div>';
    }
    ask(ACT[act] + '?', body, ACT[act], act !== 'start' || !!risk, function () {
      var box = $('ccForce');
      force = !!(box && box.checked);
    }).then(function (yes) {
      if (!yes) return;
      post('Komut', { action: act, targets: targets.join(','), mem_force: force ? '1' : '0' }, true);
    });
  }

  function post(path, data, isJob) {
    state.sending = true;
    updateButtons();
    return request(path, data).then(function (j) {
      if (!j.ok) throw new Error(j.error || j.msg || 'İşlem başarısız');
      if (isJob) {
        state.closedJob = null;
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      return j;
    }).catch(function (e) { toast(false, e.message); return null; }).then(function (j) {
      state.sending = false;
      refreshServer();
      return j;
    });
  }

  function renderJob() {
    var box = $('ccJob');
    if (!box) return;
    var s = state.server, job = s && s.is;
    var recent = job && (job.state === 'running' || (s.sunucu_saati - job.finished < 900 && state.closedJob !== job.id));
    box.classList.toggle('d-none', !recent);
    if (!recent) return;
    box.classList.toggle('done', job.state === 'done');
    box.classList.toggle('failed', job.state === 'failed');
    var phases = { countdown: 'Geri sayım: oyuncular uyarılıyor', stopping: 'Süreçler kapatılıyor', starting: 'Süreçler açılıyor', cancelling: 'İptal ediliyor', working: 'Çalışıyor…' };
    var results = { done: 'Tamamlandı', failed: 'Hata ile bitti — ayrıntılar aşağıda', cancelled: 'İptal edildi' };
    text('ccJobTitle', job.title);
    text('ccJobPhase', job.state === 'running' ? (phases[job.phase] || job.phase) : (results[job.state] || job.state));
    var count = $('ccJobCount');
    count.classList.toggle('d-none', job.remaining === null || job.remaining === undefined);
    if (job.remaining !== null && job.remaining !== undefined) {
      count.textContent = Math.floor(job.remaining / 60) + ':' + ('0' + job.remaining % 60).slice(-2);
    }
    $('ccJobCancel').classList.toggle('d-none', !job.cancellable);
    $('ccJobClose').classList.toggle('d-none', job.state === 'running');
    var log = $('ccJobLog'), before = log._html;
    html('ccJobLog', job.log.map(function (l) {
      return '<li class="' + (l.ok ? '' : 'bad') + '"><time>' + clock(l.ts) + '</time>' + esc(l.msg) + '</li>';
    }).join(''));
    if (before !== log._html) log.scrollTop = log.scrollHeight;
  }

  function meter(label, pct, note) {
    if (pct === null || pct === undefined) {
      return '<div class="cc-meter"><div class="cc-meter-top"><span>' + label + '</span><b>—</b></div><div class="cc-meter-track"></div></div>';
    }
    var level = pct >= 90 ? 'bad' : pct >= 75 ? 'warn' : '';
    var word = level === 'bad' ? 'Kritik' : level === 'warn' ? 'Yüksek' : '';
    return '<div class="cc-meter ' + level + '"><div class="cc-meter-top"><span>' + label + (word ? '<em>▲ ' + word + '</em>' : '') +
      '</span><b>%' + num(pct) + '</b></div><div class="cc-meter-track" role="progressbar" aria-valuenow="' + pct + '" aria-valuemin="0" aria-valuemax="100" aria-label="' + label + '">' +
      '<div class="cc-meter-fill" style="width:' + Math.min(100, pct) + '%"></div></div>' + (note ? '<small>' + esc(note) + '</small>' : '') + '</div>';
  }

  /* eski API yalnizca metin dondurur: "3.0 GB / 3.5 GB (%86)" */
  function textPct(str) {
    var m = /%\s*(\d+)/.exec(str || '');
    if (m) return Number(m[1]);
    m = /([\d.]+)\s*GB\s*\/\s*([\d.]+)\s*GB/.exec(str || '');
    return m ? Math.round(m[1] * 100 / m[2]) : null;
  }

  function renderHealth() {
    var s = state.server;
    if (!s || !$('ccMeters')) return;
    var sys = s.sistem || {};
    /* sunucu adi ve IP bilgisi arayuzde gosterilmez */
    html('ccMeters', s.ok
      ? meter('CPU', sys.cpu_pct, sys.ncpu ? sys.ncpu + ' çekirdek' : '') +
        meter('RAM', sys.ram_pct != null ? sys.ram_pct : textPct(sys.ram), (sys.ram || '') + (sys.arc ? ' · ZFS önbelleği ' + sys.arc + ' hariç' : '')) +
        meter('Disk', sys.disk_pct != null ? sys.disk_pct : textPct(sys.disk), sys.disk) +
        (sys.swap_pct != null ? meter('Swap', sys.swap_pct) : '')
      : '<span class="cc-muted">Sunucu verisi yok</span>');
    text('hCpu', s.ok && sys.cpu_pct != null ? '%' + num(sys.cpu_pct) : '—');
    var _r = sys.ram_pct != null ? sys.ram_pct : textPct(sys.ram), _d = sys.disk_pct != null ? sys.disk_pct : textPct(sys.disk);
    text('hRam', s.ok && _r != null ? '%' + num(_r) : '—');
    text('hDisk', s.ok && _d != null ? '%' + num(_d) : '—');
    text('hUp', s.ok && sys.uptime ? sys.uptime : '—');
    html('ccSysKv', s.ok
      ? '<dt>Uptime</dt><dd>' + esc(sys.uptime || '—') + '</dd><dt>Yük (1 / 5 / 15 dk)</dt><dd>' + esc((sys.load || []).join(' / ') || '—') + '</dd>' +
        (s.bellek ? '<dt title="Boş RAM + boş swap − ayrılan pay">Yeni kanal için bellek</dt><dd>' + (s.bellek.swap_full ? 'Kapalı (swap dolu)' : mb(s.bellek.usable_mb)) + '</dd>' : '')
      : '');
    var m = s.mysql || {};
    html('ccMysql', m.ok
      ? '<div class="cc-row between"><span class="cc-badge" data-state="ok"><i></i>MySQL çalışıyor</span><span class="cc-muted">' + esc(m.surum) + ' · ' + num(m.gecikme_ms) + ' ms</span></div>' +
        meter('Bağlantı ' + num(m.baglanti) + ' / ' + num(m.max_baglanti), m.max_baglanti ? Math.round(m.baglanti * 100 / m.max_baglanti) : null) +
        '<dl class="cc-kv"><dt>MySQL uptime</dt><dd>' + duration(m.uptime) + '</dd><dt>Aktif sorgu</dt><dd>' + num(m.calisan) + '</dd><dt>Yavaş sorgu</dt><dd>' + num(m.yavas) + '</dd></dl>'
      : '<span class="cc-badge" data-state="bad"><i></i>MySQL\'e ulaşılamıyor</span>');
  }

  function renderEvents() {
    var s = state.server;
    if (!s || !$('ccCrash')) return;
    var crashed = (s.servis || []).filter(function (c) { return c.crashed && !/^ch\d+$/.test(c.name); });
    var dumps = [];
    ((state.syserr && state.syserr.cores) || []).forEach(function (c) {
      c.dumps.forEach(function (d) { dumps.push({ core: c.core, file: d.file, size: d.size, mtime: d.mtime }); });
    });
    dumps.sort(function (a, b) { return b.mtime - a.mtime; });
    html('ccCrash', (crashed.length
      ? crashed.map(function (c) {
        return '<div class="cc-crash"><span><b>' + esc(c.name) + '</b> panelden durdurulmadan kapandı. Syserr kartına bakın.</span>' +
          '<button type="button" class="btn btn-sm btn-outline-secondary" data-ack="' + esc(c.name) + '">Gördüm</button></div>';
      }).join('')
      : (s.ok && s.surum >= 2 ? '<div class="cc-allgood">✓ Beklenmedik kapanma yok</div>' : '')) +
      (dumps.length ? '<div class="cc-note" style="margin-top:.5rem">Core dump: ' + dumps.slice(0, 5).map(function (d) {
        return esc(d.core + '/' + d.file) + ' (' + size(d.size) + ', ' + stamp(d.mtime) + ')';
      }).join(' · ') + '</div>' : ''));
    html('ccEventList', (s.olaylar || []).length
      ? s.olaylar.map(function (e) { return '<li><span>' + esc(e.message) + '</span><span>' + stamp(e.ts) + '</span></li>'; }).join('')
      : '<li><span class="cc-muted">Henüz kayıt yok</span></li>');
  }

  /* ------------------------------------------------------------ syserr */
  function loadSyserr() {
    return request('Syserr').then(function (j) {
      if (!j.ok) throw new Error(j.error);
      state.syserr = j;
      renderSyserr(); renderEvents();
    }).catch(function (e) {
      var b = $('ccErrBadge');
      b.dataset.state = 'idle'; b.lastElementChild.textContent = 'Okunamadı';
      html('ccErrList', '<span class="cc-muted">' + esc(e.message) + '</span>');
    });
  }

  function renderSyserr() {
    var cores = state.syserr.cores;
    var crit = cores.reduce(function (n, c) { return n + c.critical; }, 0);
    var all = cores.reduce(function (n, c) { return n + c.total; }, 0);
    var b = $('ccErrBadge');
    b.dataset.state = crit ? 'bad' : all ? 'warn' : 'ok';
    b.lastElementChild.textContent = crit ? crit + ' kritik hata' : all ? all + ' uyarı, kritik yok' : 'Hata yok';
    if (!state.errCore || !cores.some(function (c) { return c.core === state.errCore; })) {
      var worst = cores.slice().sort(function (a, b) { return b.critical - a.critical || b.running - a.running || b.total - a.total; })[0];
      state.errAuto = worst && worst.core;
    }
    var current = state.errCore || state.errAuto;
    html('ccErrTabs', cores.map(function (c) {
      return '<button type="button" role="tab" class="cc-errtab ' + (c.critical ? 'crit' : c.total ? 'warn' : '') + (c.core === current ? ' active' : '') +
        '" data-core="' + esc(c.core) + '" aria-selected="' + (c.core === current) + '">' + esc(c.core) +
        '<b>' + (c.critical ? '▲' + num(c.critical) : num(c.total)) + '</b></button>';
    }).join(''));
    var row = cores.filter(function (c) { return c.core === current; })[0];
    if (!row) { html('ccErrList', ''); return; }
    var head = '<div class="cc-muted">' + esc(row.core) + (row.running ? ' · çalışıyor' : ' · kapalı') + ' · son yazım ' + stamp(row.mtime) +
      ' · toplam ' + num(row.total) + ' satır' + (row.error ? ' · ' + esc(row.error) : '') + '</div>';
    html('ccErrList', head + (row.items.length
      ? '<div class="cc-err cc-errhead"><span>Seviye</span><span>Zaman</span><span>Teknik hata</span><span>Türkçe açıklama ve çözüm</span><span></span></div>' + row.items.map(function (i) {
        var ac = window.SyserrAciklama ? window.SyserrAciklama(i.msg) : null;
        var acHtml = ac
          ? '<span class="exp"><b>Anlamı:</b> ' + esc(ac.anlam) + '<br><b>Çözüm:</b> ' + esc(ac.cozum) + '</span>'
          : '<span class="exp none">Bu satır için hazır açıklama yok; mesajı olduğu gibi arayın.</span>';
        return '<div class="cc-err' + (i.critical ? ' crit' : '') + '"><span class="lvl">' + (i.critical ? '▲ Kritik' : 'Uyarı') + '</span><time>' + esc(i.time) +
          '</time><span class="msg">' + esc(i.msg) + '</span>' + acHtml + '<span class="cnt">' + (i.count > 1 ? '×' + num(i.count) : '') + '</span></div>';
      }).join('')
      : '<div class="cc-allgood">✓ Son açılıştan bu yana hata yok</div>'));
  }

  /* ------------------------------------------------------------ radar */
  function loadRadar() {
    return request('Radar').then(function (j) {
      if (!j.ok) throw new Error(j.error);
      state.radar = j;
      renderRadar();
    }).catch(function (e) { html('ccRadarBody', '<tr><td class="cc-muted">' + esc(e.message) + '</td></tr>'); });
  }

  function renderRadar() {
    var r = state.radar;
    if (!r) return;
    var yang = state.radarTab === 'yang';
    html('ccRadarHead', yang
      ? '<tr><th>#</th><th>Karakter</th><th class="num">Seviye</th><th class="num">Cepte</th><th class="num">Pazarda</th><th class="num">Toplam Yang</th></tr>'
      : '<tr><th>#</th><th>Hesap</th><th class="num">EP</th><th class="num">EM</th></tr>');
    var rows = yang ? r.yang : r.ep;
    html('ccRadarBody', rows.map(function (p, i) {
      var tags = (p.gm ? '<span class="cc-tag gm">GM</span>' : '') +
        (yang && p.sinir_ustu ? '<span class="cc-tag over" title="' + num(r.sinir) + ' Yang ve üstü">▲ Sınır üstü</span>' : '');
      if (yang) {
        return '<tr><td>' + (i + 1) + '</td><td><b>' + esc(p.ad) + '</b>' + tags + '<span class="sub">' + esc(p.hesap) + (p.won ? ' · ' + num(p.won) + ' won' : '') +
          '</span></td><td class="num">' + num(p.seviye) + '</td><td class="num">' + num(p.cepte) + '</td><td class="num">' + num(p.pazarda) +
          '</td><td class="num"><b>' + num(p.toplam) + '</b></td></tr>';
      }
      return '<tr><td>' + (i + 1) + '</td><td><b>' + esc(p.hesap) + '</b>' + tags + '<span class="sub">' + esc(p.ad || 'karakter yok') +
        '</span></td><td class="num"><b>' + num(p.ep) + '</b></td><td class="num">' + num(p.em) + '</td></tr>';
    }).join('') || '<tr><td colspan="6" class="cc-muted">Kayıt yok</td></tr>');
  }

  /* ------------------------------------------------------------ yedek */
  var backupRunning = false;
  function loadBackups() {
    return request('Yedekler').then(function (j) {
      if (!j.ok) throw new Error(j.error);
      var wasRunning = backupRunning;
      backupRunning = j.state.running;
      var box = $('ccBackupLast'), last = j.last_ok;
      var age = last ? j.time - last.time : null;
      box.dataset.state = !last || age > 86400 ? 'warn' : 'ok';
      box.querySelector('strong').textContent = last ? stamp(last.time) : 'Henüz yedek yok';
      box.querySelector('small').textContent = last
        ? duration(age) + ' önce · ' + last.files.map(function (f) { return f.db + ' ' + size(f.size); }).join(' · ') : '';
      $('ccBackupBtn').disabled = backupRunning;
      $('ccBackupBtn').textContent = backupRunning ? 'Yedek alınıyor…' : 'Anlık DB Yedeği Al';
      var msg = $('ccBackupMsg');
      msg.className = 'cc-note' + (j.state.ok === false ? ' bad' : '');
      msg.textContent = j.state.message || '';
      html('ccBackupList', j.items.slice(0, 5).map(function (b) {
        return '<li title="' + esc(b.folder) + '"><span>' + (b.ok ? '✓ ' : '✗ Hatalı: ') + esc(b.folder.split('/').pop()) + '</span><span>' +
          size(b.files.reduce(function (n, f) { return n + f.size; }, 0)) + '</span></li>';
      }).join(''));
      if (wasRunning && !backupRunning) toast(j.state.ok, j.state.message);
    }).catch(function (e) {
      $('ccBackupMsg').className = 'cc-note bad';
      $('ccBackupMsg').textContent = e.message;
    });
  }

  /* ------------------------------------------------------------ guvenli reboot */
  function openReboot() {
    var o = state.online, players = o && o.erisim ? o.toplam : 0;
    var form = '<div class="cc-form">' +
      '<div>Çevrimiçi oyuncu: <b>' + num(players) + '</b></div>' +
      '<label>İşlem<select class="form-select" id="rbMode"><option value="reboot">Güvenli reboot (kapat ve yeniden aç)</option><option value="shutdown">Bakıma al (güvenli kapat, açma)</option></select></label>' +
      '<label>Geri sayım<select class="form-select" id="rbSec"><option value="30">30 saniye</option><option value="60">1 dakika</option><option value="120">2 dakika</option>' +
      '<option value="180" selected>3 dakika</option><option value="300">5 dakika</option><option value="600">10 dakika</option><option value="0">Hemen (duyurusuz)</option></select></label>' +
      '<label>Reboot sonrası<select class="form-select" id="rbBring"><option value="running">Yalnızca şu an açık olanları aç</option><option value="all">Tüm servisleri aç (CH1-4 + game99)</option></select></label>' +
      '<div class="text-muted small">Bellek koruması: önceden açık olanlar geri açılır; fazladan kanallar ancak bellek yeterse açılır.</div>' +
      '<label class="form-check"><input type="checkbox" class="form-check-input" id="rbLock" checked><span class="form-check-label">Son 60 saniyede yeni girişleri kilitle (auth kapanır)</span></label>' +
      '<label class="form-check"><input type="checkbox" class="form-check-input" id="rbForce"><span class="form-check-label">Duyuru gönderilemese de devam et</span></label>' +
      '</div>';
    function values() {
      return {
        mode: $('rbMode').value, seconds: $('rbSec').value, bring: $('rbBring').value,
        lock: $('rbLock').checked ? '1' : '0', force: $('rbForce').checked ? '1' : '0'
      };
    }
    if (!window.Swal) { toast(false, 'Pencere bileşeni yüklenemedi, sayfayı yenileyin'); return; }
    var picked = null;
    window.Swal.fire({
      title: 'Güvenli Reboot', html: form, showCancelButton: true, confirmButtonText: 'Geri sayımı başlat',
      cancelButtonText: 'Vazgeç', reverseButtons: true, confirmButtonColor: '#c0352b',
      preConfirm: function () { picked = values(); return true; }
    }).then(function (r) {
      if ((r.isConfirmed || r.value) && picked) post('GuvenliReboot', picked, true);
    });
  }

  /* ------------------------------------------------------------ olaylar */
  root.addEventListener('click', function (ev) {
    var b = ev.target.closest('button');
    if (!b) return;
    if (b.classList.contains('cc-act')) runAction(b.dataset.act, b.dataset.target);
    else if (b.dataset.core) { state.errCore = b.dataset.core; renderSyserr(); }
    else if (b.dataset.ack) post('CokmeOnay', { target: b.dataset.ack });
    else if (b.dataset.radar) {
      state.radarTab = b.dataset.radar;
      root.querySelectorAll('[data-radar]').forEach(function (x) { x.classList.toggle('active', x === b); });
      renderRadar();
    } else if (b.dataset.reload) reload(b);
  });

  root.addEventListener('change', function (ev) {
    var t = ev.target;
    if (t.classList.contains('cc-sel')) state.selected[t.value] = t.checked;
    else if (t.id === 'ccAll') SERVICES.forEach(function (s) { state.selected[s.key] = t.checked; });
    else return;
    var body = $('ccSvcBody');
    body._html = null;
    renderServices();
  });

  function reload(button) {
    var t = button.dataset.reload;
    var notes = {
      p: 'Eşya ve canavar proto tabloları yeniden okunur.', m: 'NPC marketleri yeniden okunur.',
      q: 'Quest dosyaları açık tüm core\'larda yeniden yüklenir.', n: 'Nesne market listesi yeniden okunur.'
    };
    ask('RELOAD ' + t + '?', '<p>' + esc(notes[t]) + '</p>', 'Gönder', false).then(function (yes) {
      if (!yes) return;
      button.disabled = true;
      request('Yenile', { tur: t }).then(function (j) { toast(j.ok, j.msg || j.error); })
        .catch(function (e) { toast(false, e.message); })
        .then(function () { button.disabled = false; });
    });
  }

  if ($('ccMsg')) {
    $('ccMsg').addEventListener('input', function () { text('ccMsgCount', this.value.length + '/100'); });
    $('ccMsgSend').addEventListener('click', function () {
      var btn = this, msg = $('ccMsg').value.trim();
      if (!msg) { toast(false, 'Duyuru metni boş'); return; }
      var big = $('ccMsgBig').checked;
      ask('Duyuru gönderilsin mi?', '<p>' + esc(msg) + '</p>', 'Gönder', false).then(function (yes) {
        if (!yes) return;
        btn.disabled = true;
        request('Duyuru', { mesaj: msg, buyuk: big ? '1' : '0' }).then(function (j) {
          toast(j.ok, j.msg || j.error);
          if (j.ok) { $('ccMsg').value = ''; text('ccMsgCount', '0/100'); }
        }).catch(function (e) { toast(false, e.message); }).then(function () { btn.disabled = false; });
      });
    });
  }

  var refreshSummary = STAT ? poller(loadSummary, 15000) : function () {};
  /* game.tar.gz / mysql.tar.gz */
  var fileBackupRunning = false;
  function loadFileBackups() {
    return request('DosyaYedekler').then(function (j) {
      if (!j.ok) throw new Error(j.error);
      var was = fileBackupRunning;
      fileBackupRunning = !!(j.state && j.state.running);
      ['ccGameBackupBtn', 'ccMysqlBackupBtn'].forEach(function (id) { var b = $(id); if (b) b.disabled = fileBackupRunning; });
      var msg = $('ccFileBackupMsg');
      if (msg) { msg.className = 'cc-note' + (j.state && j.state.ok === false ? ' bad' : ''); msg.textContent = (j.state && j.state.message) || ''; }
      html('ccFileBackupList', (j.items || []).slice(0, 4).map(function (b) {
        return '<li title="' + esc(b.folder) + '"><span>' + esc(b.file) + ' · ' + stamp(b.time) + '</span><span>' + size(b.size) + '</span></li>';
      }).join(''));
      if (was && !fileBackupRunning && j.state) toast(j.state.ok, j.state.message);
    }).catch(function (e) {
      var m = $('ccFileBackupMsg'); if (m) { m.className = 'cc-note bad'; m.textContent = /unknown action/.test(e.message) ? 'Sunucudaki kontrol API eski sürüm: panel_ops.py dosyasını güncelleyin.' : e.message; }
    });
  }
  var refreshFileBackups = function () {};

  var refreshServer = function () {}, refreshSyserr = refreshServer, refreshRadar = refreshServer, refreshBackups = refreshServer;
  if (ADMIN) {
    refreshServer = poller(loadServer, function () { return jobRunning() ? 1000 : 5000; });
    refreshSyserr = poller(loadSyserr, 30000);
    refreshRadar = poller(loadRadar, 60000);
    refreshBackups = poller(loadBackups, function () { return backupRunning ? 3000 : 30000; });
    refreshFileBackups = poller(loadFileBackups, function () { return fileBackupRunning ? 3000 : 30000; });
    ['ccGameBackupBtn', 'ccMysqlBackupBtn'].forEach(function (id) {
      var b = $(id); if (!b) return;
      b.addEventListener('click', function () {
        var tur = this.dataset.tur;
        if (!window.confirm((tur === 'game' ? 'game.tar.gz' : 'mysql.tar.gz') + ' yedeği sunucuda alınacak (büyük olabilir, birkaç dakika sürer). Devam edilsin mi?')) return;
        fileBackupRunning = true;
        post('DosyaYedek', { tur: tur }).then(function () { refreshFileBackups(); });
      });
    });

    $('ccReboot').addEventListener('click', openReboot);
    [['ccErrClear', false], ['ccErrClearAll', true]].forEach(function (x) {
      var b = $(x[0]); if (!b) return;
      b.addEventListener('click', function () {
        var core = state.errCore || state.errAuto, hedef = x[1] ? 'all' : core;
        if (!hedef) return;
        if (!window.confirm((x[1] ? 'TÜM core' : core) + ' syserr uyarıları temizlenecek (dosya önce sunucuda arşivlenir). Devam edilsin mi?')) return;
        post('SyserrTemizle', { target: hedef }).then(function (r) {
          if (r) toast(true, 'Syserr temizlendi' + (r.cleared && r.cleared.length ? ': ' + r.cleared.join(', ') : ' (temizlenecek kayıt yoktu)'));
          refreshSyserr();
        });
      });
    });
    $('ccBackupBtn').addEventListener('click', function () {
      this.disabled = true;
      backupRunning = true;
      post('Yedek', {}).then(function () { refreshBackups(); });
    });
    $('ccJobCancel').addEventListener('click', function () { post('RebootIptal', {}); });
    $('ccJobClose').addEventListener('click', function () {
      state.closedJob = state.server && state.server.is && state.server.is.id;
      sessionSet('ccClosedJob', state.closedJob);
      $('ccJob').classList.add('d-none');
    });
    updateButtons();
  }

  function refreshAll() { refreshServer(); refreshSummary(); refreshSyserr(); refreshRadar(); refreshBackups(); refreshFileBackups(); }
  $('ccRefresh').addEventListener('click', refreshAll);
  refreshAll();
})();
