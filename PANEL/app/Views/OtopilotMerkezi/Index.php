<?=view('Static/Header')?>
<link rel="stylesheet" href="<?=base_url('assets/css/otopilot.css')?>?v=1">
<div class="container-xl op">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Sunucu</div>
        <h1 class="page-title">Otopilot &amp; Hata Merkezi</h1>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'otopilot_merkezi',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Çöken kanalı otomatik yeniden başlatın, nedenini canlı syserr kayıtlarından okuyun.',
  'nkAdimlar' => [
    '**Otopilot Kurtarıcı** anahtarını açın: sunucu, sizin açtığınız çekirdekleri (auth, kanallar, game99) 10 saniyede bir denetler.',
    'Panelden **Durdur** yapmadığınız halde bir çekirdek çökerse, syserr dosyasının son 15 satırı **Otomatik Kurtarma Geçmişi**\'ne kaydedilir ve çekirdek yaklaşık 5 saniye içinde yeniden başlatılır.',
    'Aynı çekirdek 10 dakikada 3 kez çökerse döngüyü önlemek için otomatik açma durdurulur; syserr\'i inceleyip elle açın.',
    '**Canlı syserr** bölümünde kanala göre filtreleyin; tekrar eden hatalar sayılarak birleştirilir ve bilinen hatalar için Türkçe çözüm önerisi gösterilir.',
    '**Tüm syserr Loglarını Temizle** dosyaları önce sunucuda arşivler (`/root/panel_backups/syserr`), sonra sıfırlar.',
  ],
  'nkIpucu'   => 'Panelden Durdur/Yeniden Başlat/Bakım ile kapatılan çekirdeğe otopilot dokunmaz.',
])?>

  <input type="hidden" id="opCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
  <div class="op-err" id="opErr"></div>

  <div class="op-hero off" id="opHero">
    <span class="op-dot"></span>
    <div>
      <div class="op-big" id="opBig">Otopilot Kurtarıcı yükleniyor…</div>
      <div class="op-sub" id="opSub"></div>
    </div>
    <div class="op-sw-wrap">
      <span class="op-badge unk" id="opSwTxt">—</span>
      <button type="button" class="op-sw" id="opSw" role="switch" aria-checked="false" aria-label="Otopilot Kurtarıcı" disabled></button>
    </div>
  </div>

  <div class="op-top">
    <span class="op-pill">İzlenen çekirdek <b id="opCntWatch">0</b></span>
    <span class="op-pill ok">Kurtarılan <b id="opCntOk">0</b></span>
    <span class="op-pill bad">Başarısız <b id="opCntBad">0</b></span>
    <span class="op-pill">Son denetim <b id="opLast">—</b></span>
  </div>

  <section class="op-cat">
    <h3 class="op-cat-h">Çekirdek Durumu <small id="opCoresSub"></small></h3>
    <div class="op-cores" id="opCores"></div>
  </section>

  <section class="op-cat">
    <h3 class="op-cat-h">Otomatik Kurtarma Geçmişi
      <span class="op-right"><button type="button" class="op-btn" id="opHistClear">Geçmişi Temizle</button></span>
    </h3>
    <div class="op-table-wrap">
      <table class="op-table">
        <thead><tr><th>Kanal / Çekirdek</th><th>Çöktü</th><th>Yeniden Başlatıldı</th><th>Sonuç</th><th>Sebep (syserr son 15 satır)</th></tr></thead>
        <tbody id="opHist"><tr><td colspan="5" class="op-empty">Yükleniyor…</td></tr></tbody>
      </table>
    </div>
  </section>

  <section class="op-cat">
    <h3 class="op-cat-h">Canlı syserr Hata Çözümleyici <small id="opSysSub"></small>
      <span class="op-right">
        <button type="button" class="op-btn" id="opSysClearOne" style="display:none">Bu Kanalın Logunu Temizle</button>
        <button type="button" class="op-btn danger" id="opSysClearAll">Tüm syserr Loglarını Temizle</button>
      </span>
    </h3>
    <div class="op-tools">
      <div class="op-tabs" id="opTabs"><button type="button" class="op-tab on" data-t="all">Tümü</button></div>
      <input type="search" class="op-search" id="opQ" placeholder="Hatalarda ara…" autocomplete="off">
      <select class="op-select" id="opLines" aria-label="Satır sayısı">
        <option value="50">Son 50</option><option value="150" selected>Son 150</option><option value="300">Son 300</option><option value="500">Son 500</option>
      </select>
      <label class="form-check m-0"><input type="checkbox" class="form-check-input" id="opAuto" checked> <span class="form-check-label small">Canlı yenile (5 sn)</span></label>
      <button type="button" class="op-btn" id="opRefresh">Yenile</button>
    </div>
    <div id="opSys"><div class="op-empty">Yükleniyor…</div></div>
  </section>
</div>

<script>
(function(){
  var U = {
    durum: <?=json_encode(base_url('OtopilotMerkezi/Durum'))?>,
    toggle: <?=json_encode(base_url('OtopilotMerkezi/Toggle'))?>,
    hist: <?=json_encode(base_url('OtopilotMerkezi/GecmisTemizle'))?>,
    sys: <?=json_encode(base_url('OtopilotMerkezi/Syserr'))?>,
    sysClear: <?=json_encode(base_url('OtopilotMerkezi/SyserrTemizle'))?>
  };
  var csrf = document.getElementById('opCsrf');
  var $ = function(id){ return document.getElementById(id); };
  var state = { enabled:false, target:'all', tabsKey:'', busy:false };

  function el(tag, cls, text){ var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function fmt(ts){ if (!ts) return '—'; return new Date(ts*1000).toLocaleString('tr-TR', {day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit'}); }
  function notify(icon, msg){
    if (window.Swal) { Swal.fire({icon:icon, title:msg, timer: icon==='success'?1800:undefined, showConfirmButton: icon!=='success'}); return; }
    alert(msg);
  }
  function ask(msg, ok){
    if (window.Swal) { Swal.fire({icon:'warning', title:msg, showCancelButton:true, confirmButtonText:'Evet', cancelButtonText:'Vazgeç'}).then(function(r){ if (r.isConfirmed) ok(); }); return; }
    if (confirm(msg)) ok();
  }
  function showErr(msg){ var e = $('opErr'); e.textContent = msg || ''; e.style.display = msg ? 'block' : 'none'; }

  function get(url, params){
    var q = Object.keys(params||{}).map(function(k){ return encodeURIComponent(k)+'='+encodeURIComponent(params[k]); }).join('&');
    return fetch(url + (q ? (url.indexOf('?')<0?'?':'&')+q : ''), {credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){ return r.json(); });
  }
  function post(url, data){
    var body = new URLSearchParams(); body.append(csrf.name, csrf.value);
    Object.keys(data||{}).forEach(function(k){ body.append(k, data[k]); });
    return fetch(url, {method:'POST', credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}, body:body}).then(function(r){ return r.json(); });
  }

  /* ---------- otopilot durumu ---------- */
  var STATUS = {
    yeniden_baslatildi:['ok','Yeniden başlatıldı'], kendiliginden_acildi:['ok','Kendiliğinden açıldı'],
    basarisiz:['bad','Başarısız'], vazgecildi:['warn','Vazgeçildi (çökme döngüsü)'],
    ertelendi:['warn','Ertelendi'], kurtariliyor:['warn','Kurtarılıyor…']
  };
  function renderDurum(d){
    state.enabled = !!d.enabled;
    $('opHero').className = 'op-hero ' + (d.enabled ? 'on' : 'off');
    $('opBig').textContent = d.enabled ? 'Otopilot Kurtarıcı AÇIK' : 'Otopilot Kurtarıcı kapalı';
    $('opSub').textContent = d.enabled
      ? ('Her ' + d.interval + ' sn denetlenir; çöken çekirdek ' + d.delay + ' sn içinde yeniden başlatılır (en fazla ' + d.max_tries + ' deneme / ' + d.window_min + ' dk).')
      : 'Çöken kanallar kendiliğinden açılmaz. Açmak için anahtarı kullanın.';
    var sw = $('opSw'); sw.className = 'op-sw' + (d.enabled ? ' on' : ''); sw.setAttribute('aria-checked', d.enabled ? 'true':'false'); sw.disabled = false;
    var t = $('opSwTxt'); t.className = 'op-badge ' + (d.enabled ? 'ok' : 'unk'); t.textContent = d.enabled ? 'Açık' : 'Kapalı';
    var watch = (d.cores||[]).filter(function(c){ return c.watched; }).length;
    $('opCntWatch').textContent = watch; $('opCntOk').textContent = d.recovered; $('opCntBad').textContent = d.failed;
    $('opLast').textContent = d.enabled && d.last_tick ? Math.max(0, d.now - d.last_tick) + ' sn önce' : '—';
    $('opCoresSub').textContent = d.alive ? '' : '(bekçi iş parçacığı çalışmıyor!)';

    var box = $('opCores'); box.textContent = '';
    (d.cores||[]).forEach(function(c){
      var n = el('div', 'op-core' + (c.running ? ' up' : '') + (c.gave_up ? ' giveup' : ''));
      n.appendChild(el('i'));
      var w = el('div'); w.appendChild(document.createTextNode(c.name));
      var sm = el('small', null, (c.running ? 'çalışıyor' : 'kapalı') + (c.watched ? ' · izleniyor' : '') + (c.gave_up ? ' · vazgeçildi' : ''));
      w.appendChild(sm); n.appendChild(w); box.appendChild(n);
    });
    if (!box.children.length) box.appendChild(el('div','op-empty','Çekirdek bulunamadı.'));

    var tb = $('opHist'); tb.textContent = '';
    (d.history||[]).forEach(function(h){
      var tr = el('tr');
      var c1 = el('td'); c1.appendChild(el('b', null, h.core)); c1.appendChild(el('div', 'text-muted small', h.kanal)); tr.appendChild(c1);
      tr.appendChild(el('td', null, fmt(h.crash_ts)));
      tr.appendChild(el('td', null, h.restart_ts ? fmt(h.restart_ts) + (h.crash_ts ? ' (+' + (h.restart_ts - h.crash_ts) + ' sn)' : '') : '—'));
      var c4 = el('td'); var st = STATUS[h.status] || ['unk', h.status || '—'];
      c4.appendChild(el('span', 'op-badge ' + st[0], st[1]));
      if (h.msg) c4.appendChild(el('div', 'text-muted small mt-1', h.msg));
      tr.appendChild(c4);
      var c5 = el('td'); var lines = h.syserr || [];
      c5.appendChild(lines.length ? el('pre', 'op-sebep', lines.join('\n')) : el('span', 'text-muted', 'syserr kaydı yok'));
      tr.appendChild(c5); tb.appendChild(tr);
    });
    if (!tb.children.length) { var er = el('tr'); var ec = el('td','op-empty','Henüz otomatik kurtarma yapılmadı.'); ec.colSpan = 5; er.appendChild(ec); tb.appendChild(er); }

    buildTabs(d.channels || []);
  }
  function buildTabs(chs){
    var list = ['all'].concat(chs.filter(function(c){ return c !== 'db'; }), ['db']);
    var key = list.join('|'); if (key === state.tabsKey) return; state.tabsKey = key;
    var box = $('opTabs'); box.textContent = '';
    list.forEach(function(t){
      var b = el('button', 'op-tab' + (t === state.target ? ' on' : ''), t === 'all' ? 'Tümü' : t);
      b.type = 'button'; b.setAttribute('data-t', t); box.appendChild(b);
    });
  }
  function loadDurum(){
    return get(U.durum).then(function(d){
      if (!d.ok) { showErr('Kontrol API: ' + (d.error || 'hata')); return; }
      showErr(''); renderDurum(d);
    }).catch(function(){ showErr('Sunucuya ulaşılamadı (oturum süresi dolmuş olabilir, sayfayı yenileyin).'); });
  }

  /* ---------- canlı syserr ---------- */
  var SEV = { crit:'crit', warn:'warn', info:'' };
  function renderSys(d){
    var box = $('opSys'); box.textContent = '';
    var t = d.toplam || {};
    $('opSysSub').textContent = '(' + (t.crit||0) + ' kritik · ' + (t.warn||0) + ' uyarı · ' + (t.info||0) + ' bilgi)';
    (d.cores||[]).forEach(function(c){
      var wrap = el('div', 'op-log');
      var hd = el('div', 'op-log-h');
      hd.appendChild(el('span', 'op-badge ' + (c.running ? 'ok' : 'bad'), c.running ? 'açık' : 'kapalı'));
      hd.appendChild(document.createTextNode(c.core));
      hd.appendChild(el('small', null, c.error ? c.error : ((c.size/1024).toFixed(1) + ' KB · son yazım ' + fmt(c.mtime))));
      wrap.appendChild(hd);
      var oz = (c.ozet||[]).filter(function(g){ return g.cozum && g.sev !== 'info'; });
      if (oz.length) {
        var ob = el('div', 'op-ozet');
        oz.forEach(function(g){
          var s = el('div', 'op-sol ' + (SEV[g.sev]||''));
          s.appendChild(el('span', 'x', g.count + '×'));
          var tx = el('div'); tx.appendChild(el('b', null, g.cozum.aciklama));
          tx.appendChild(el('em', null, g.msg));
          tx.appendChild(el('em', null, 'Öneri: ' + g.cozum.oneri));
          s.appendChild(tx); ob.appendChild(s);
        });
        wrap.appendChild(ob);
      }
      var ln = el('div', 'op-lines');
      (c.lines||[]).forEach(function(l){
        var r = el('div', 'op-line ' + (SEV[l.sev]||''));
        r.appendChild(el('span', 't', l.t || ''));
        r.appendChild(el('span', 'm', l.msg));
        ln.appendChild(r);
      });
      if (!(c.lines||[]).length) ln.appendChild(el('div', 'op-empty', 'Kayıt yok.'));
      wrap.appendChild(ln);
      box.appendChild(wrap);
      ln.scrollTop = ln.scrollHeight;
    });
    if (!box.children.length) box.appendChild(el('div', 'op-empty', 'Gösterilecek syserr yok.'));
  }
  function loadSys(){
    if (state.busy) return Promise.resolve();
    state.busy = true;
    return get(U.sys, {target: state.target, lines: $('opLines').value, q: $('opQ').value.trim()}).then(function(d){
      state.busy = false;
      if (!d.ok) { showErr('syserr okunamadı: ' + (d.error || 'hata')); return; }
      renderSys(d);
    }).catch(function(){ state.busy = false; });
  }

  /* ---------- olaylar ---------- */
  $('opSw').addEventListener('click', function(){
    var btn = this; btn.disabled = true;
    post(U.toggle, {on: state.enabled ? '0' : '1'}).then(function(d){
      if (!d.ok) { notify('error', d.error || 'Değiştirilemedi'); btn.disabled = false; return; }
      renderDurum(d); notify('success', d.enabled ? 'Otopilot Kurtarıcı açıldı' : 'Otopilot Kurtarıcı kapatıldı');
    }).catch(function(){ btn.disabled = false; notify('error', 'İstek başarısız'); });
  });
  $('opHistClear').addEventListener('click', function(){
    ask('Otomatik kurtarma geçmişi silinsin mi?', function(){
      post(U.hist, {}).then(function(d){ if (d.ok) { loadDurum(); notify('success', 'Geçmiş temizlendi'); } else notify('error', d.error || 'Hata'); });
    });
  });
  $('opTabs').addEventListener('click', function(e){
    var b = e.target.closest('.op-tab'); if (!b) return;
    state.target = b.getAttribute('data-t');
    [].forEach.call($('opTabs').children, function(x){ x.classList.toggle('on', x === b); });
    $('opSysClearOne').style.display = state.target === 'all' ? 'none' : '';
    $('opSysClearOne').textContent = state.target + ' Logunu Temizle';
    loadSys();
  });
  var qT = null;
  $('opQ').addEventListener('input', function(){ clearTimeout(qT); qT = setTimeout(loadSys, 350); });
  $('opLines').addEventListener('change', loadSys);
  $('opRefresh').addEventListener('click', function(){ loadSys(); loadDurum(); });
  function clearSys(target, label){
    ask(label + ' syserr logları temizlensin mi? (Önce sunucuda arşivlenir)', function(){
      post(U.sysClear, {target: target}).then(function(d){
        if (!d.ok) { notify('error', d.error || 'Temizlenemedi'); return; }
        notify('success', (d.cleared||[]).length + ' log temizlendi'); loadSys();
      }).catch(function(){ notify('error', 'İstek başarısız'); });
    });
  }
  $('opSysClearAll').addEventListener('click', function(){ clearSys('all', 'TÜM'); });
  $('opSysClearOne').addEventListener('click', function(){ clearSys(state.target, state.target); });

  loadDurum(); loadSys();
  setInterval(loadDurum, 5000);
  setInterval(function(){ if ($('opAuto').checked && !document.hidden) loadSys(); }, 5000);
})();
</script>
<?=view('Static/Footer')?>
