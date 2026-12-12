<?=view('Static/Header')?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/xterm@5.3.0/css/xterm.min.css">
<style>
  .ft{--ft-bg:#0a0f1a;--ft-bg2:#0f1626;--ft-line:#1e2a3f;--ft-txt:#dbe4f0;--ft-mut:#7f8da3;--ft-acc:#38bdf8;--ft-ok:#22c55e;--ft-warn:#f59e0b;--ft-bad:#ef4444}
  .ft-top{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-bottom:.8rem}
  .ft-badge{display:inline-flex;align-items:center;gap:.45rem;font-size:.8rem;font-weight:600;padding:.28rem .7rem;border-radius:999px;border:1px solid #cbd5e1;background:#f1f5f9;color:#475569;white-space:nowrap}
  .ft-badge i{width:8px;height:8px;border-radius:50%;background:#94a3b8;display:inline-block}
  .ft-badge.on{background:#e6f6ec;border-color:#86d3a3;color:#166534}.ft-badge.on i{background:var(--ft-ok);box-shadow:0 0 0 3px rgba(34,197,94,.25)}
  .ft-badge.mid{background:#fff5e0;border-color:#f0c36b;color:#8a5a00}.ft-badge.mid i{background:var(--ft-warn)}
  .ft-badge.off{background:#fde8e8;border-color:#f3a5a5;color:#991b1b}.ft-badge.off i{background:var(--ft-bad)}
  .ft-res{display:flex;gap:.6rem;flex-wrap:wrap}
  .ft-meter{display:flex;align-items:center;gap:.45rem;font-size:.78rem;color:#475569;border:1px solid #dbe3ee;border-radius:8px;padding:.25rem .55rem;background:#fff;min-width:150px}
  .ft-meter b{font-weight:700;color:#0f172a}
  .ft-bar{flex:1;height:6px;border-radius:4px;background:#e2e8f0;overflow:hidden;min-width:44px}
  .ft-bar span{display:block;height:100%;width:0;background:var(--ft-ok);transition:width .4s,background .4s}
  .ft-actions{margin-left:auto;display:flex;gap:.4rem;flex-wrap:wrap}
  .ft-grid{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:.9rem;align-items:start}
  @media (max-width:1100px){.ft-grid{grid-template-columns:minmax(0,1fr)}}
  .ft-screen{border:1px solid var(--ft-line);border-radius:12px;background:var(--ft-bg);overflow:hidden;box-shadow:0 6px 24px rgba(2,8,23,.25)}
  .ft-titlebar{display:flex;align-items:center;gap:.5rem;padding:.45rem .8rem;background:var(--ft-bg2);border-bottom:1px solid var(--ft-line);color:var(--ft-mut);font-size:.78rem;font-family:Consolas,"Courier New",monospace}
  .ft-titlebar .d{width:10px;height:10px;border-radius:50%}
  .ft-term{height:min(62vh,640px);min-height:380px;padding:8px 6px 4px 10px}
  .ft-term .xterm-viewport{background:transparent!important}
  .ft-input{display:flex;gap:.4rem;align-items:center;padding:.5rem .6rem;background:var(--ft-bg2);border-top:1px solid var(--ft-line)}
  .ft-input .pr{color:var(--ft-acc);font-family:Consolas,"Courier New",monospace;font-weight:700}
  .ft-input input{flex:1;min-width:0;background:#070b14;border:1px solid var(--ft-line);color:var(--ft-txt);border-radius:8px;padding:.42rem .65rem;font:14px Consolas,"Courier New",monospace}
  .ft-input input:focus{outline:none;border-color:var(--ft-acc);box-shadow:0 0 0 2px rgba(56,189,248,.2)}
  .ft-input input.fav{max-width:150px;flex:0 1 150px;font-size:12.5px}
  .ft-side{display:flex;flex-direction:column;gap:.7rem}
  .ft-card{border:1px solid #dbe3ee;border-radius:12px;background:#fff;overflow:hidden}
  .ft-card h4{margin:0;padding:.55rem .8rem;font-size:.82rem;letter-spacing:.02em;text-transform:uppercase;color:#334155;background:#f8fafc;border-bottom:1px solid #e5eaf2}
  .ft-card .b{padding:.55rem .6rem;display:flex;flex-direction:column;gap:.35rem}
  .ft-sc{display:flex;align-items:center;gap:.5rem;width:100%;text-align:left;border:1px solid #cbd5e1;background:#fff;color:#0f172a;border-radius:8px;padding:.42rem .6rem;font-size:.83rem;line-height:1.25;cursor:pointer}
  .ft-sc small{display:block;color:#64748b;font-size:.72rem;font-family:Consolas,"Courier New",monospace}
  .ft-sc:hover{border-color:#38bdf8;background:#f0f9ff}
  .ft-sc:disabled{opacity:.45;cursor:not-allowed}
  .ft-sc.warn{border-color:#fdba74;background:#fff7ed;color:#9a3412}.ft-sc.warn:hover{background:#ffedd5;border-color:#f97316}
  .ft-sc.danger{border-color:#fca5a5;background:#fef2f2;color:#991b1b}.ft-sc.danger:hover{background:#fee2e2;border-color:#ef4444}
  .ft-sc.fav{border-color:#a5b4fc;background:#eef2ff;color:#3730a3}
  .ft-sc .ic{flex:0 0 auto;width:20px;text-align:center}
  .ft-row{display:flex;gap:.35rem;align-items:center}
  .ft-row select{flex:1;min-width:0;border:1px solid #cbd5e1;border-radius:7px;padding:.3rem .4rem;font-size:.8rem;background:#fff}
  .ft-chip{display:inline-flex;align-items:center;max-width:100%}
  .ft-chip .ft-sc{padding:.25rem .5rem;width:auto;font-size:.76rem}
  .ft-chip .x{border:0;background:transparent;color:#94a3b8;cursor:pointer;padding:0 .3rem}.ft-chip .x:hover{color:#dc2626}
  .ft-chips{display:flex;flex-wrap:wrap;gap:.3rem}
  .ft-empty{font-size:.76rem;color:#94a3b8}
  body.theme-dark .ft-card,body.theme-dark .ft-meter{background:#0f1722;border-color:#1f2a37;color:#e6edf3}
  body.theme-dark .ft-card h4{background:#0b121c;border-color:#1f2a37;color:#9fb0c4}
  body.theme-dark .ft-sc{background:#111b29;border-color:#243246;color:#e6edf3}
  body.theme-dark .ft-sc:hover{background:#13263a}
  body.theme-dark .ft-meter b{color:#e6edf3}
  body.theme-dark .ft-bar{background:#243246}
</style>

<div class="container-xl ft">
  <div class="page-header d-print-none mb-2">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Yönetim</div>
        <h1 class="page-title">FreeBSD Terminal</h1>
      </div>
    </div>
  </div>

<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'terminal',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'FreeBSD sunucuda komut çalıştırın (root yetkisi; yalnızca Süper Admin).',
  'nkAdimlar' => [
    'Sayfa açılınca terminal **otomatik bağlanır**; üstteki rozet “**Terminal Portu Aktif · Bağlı**” yazmalıdır. Ek kurulum gerekmez.',
    'Sağdaki **Hızlı Oyun & Sunucu Kısayolları**’na tıklayın ya da alttaki komut satırına yazıp **Enter**’a basın. **↑ / ↓** ile eski komutlara dönersiniz.',
    '**Kopyala** / **.txt indir** düğmeleri ekrandaki çıktıyı alır. Sık kullandığınız komutu **Favori** ile saklayın. Canlı takibi **Ctrl+C** durdurur.',
  ],
  'nkIpucu'   => 'Her komut sunucuda anında, root olarak çalışır. “Yeniden Başlat” ve “Temizle” gibi işlemler onay ister; silme/durdurma komutlarını göndermeden önce iki kez kontrol edin.',
])?>

  <div class="ft-top">
    <span class="ft-badge" id="ftBadge"><i></i><span id="ftBadgeTxt"><?=(int) $termPort?> Portu kontrol ediliyor…</span></span>
    <div class="ft-res">
      <div class="ft-meter" title="Yük ortalaması / çekirdek">CPU <b id="ftCpu">–</b><div class="ft-bar"><span id="ftCpuBar"></span></div></div>
      <div class="ft-meter" title="Kullanılan bellek">RAM <b id="ftRam">–</b><div class="ft-bar"><span id="ftRamBar"></span></div></div>
    </div>
    <div class="ft-actions">
      <label class="btn btn-sm btn-outline-secondary mb-0" title="error / warning / success gibi kelimeleri renklendir" style="cursor:pointer"><input type="checkbox" id="ftHl" checked style="vertical-align:-1px"> Renklendir</label>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="ftReconnect">Yeniden bağlan</button>
      <button type="button" class="btn btn-sm btn-outline-primary" id="ftCopy">Çıktıyı kopyala</button>
      <button type="button" class="btn btn-sm btn-outline-primary" id="ftDownload">.txt indir</button>
      <button type="button" class="btn btn-sm btn-outline-danger" id="ftClear">Ekranı temizle</button>
    </div>
  </div>

  <div class="ft-grid">
    <div>
      <div class="ft-screen">
        <div class="ft-titlebar">
          <span class="d" style="background:#ef4444"></span><span class="d" style="background:#f59e0b"></span><span class="d" style="background:#22c55e"></span>
          <span style="margin-left:.4rem">root@<?=esc($termHost)?> — sh · <span id="ftStatus">Hazır…</span></span>
        </div>
        <div class="ft-term" id="ftTerm"></div>
        <div class="ft-input">
          <span class="pr">$</span>
          <input type="text" id="ftCustomCmd" placeholder="komut yazın · Enter gönderir · ↑/↓ geçmiş" autocomplete="off" spellcheck="false">
          <input type="text" class="fav" id="ftFavName" placeholder="favori adı (ops.)" autocomplete="off">
          <button type="button" class="btn btn-sm btn-primary" id="ftSendCustom">Gönder</button>
          <button type="button" class="btn btn-sm btn-outline-primary" id="ftAddFav" title="Komutu favorilere kaydet">★ Favori</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="ftCtrlC" title="Çalışan komutu durdur">Ctrl+C</button>
        </div>
      </div>
    </div>

    <div class="ft-side" id="ftShortcuts">
      <div class="ft-card">
        <h4>Hızlı Oyun &amp; Sunucu Kısayolları</h4>
        <div class="b">
          <button type="button" class="ft-sc" data-cmd="ps aux | egrep 'game|db|auth' | egrep -v egrep"><span class="ic">🎮</span><span>Oyun Durumunu Gör<small>ps aux</small></span></button>
          <button type="button" class="ft-sc" data-cmd="sockstat -4l | egrep 'game|db|auth|mysql|python'"><span class="ic">🔌</span><span>Açık Portları Kontrol Et<small>sockstat</small></span></button>
          <div class="ft-row">
            <select id="ftLog" title="Syserr hedefi">
              <option value="/usr/game/channel1/syserr">CH1 syserr</option>
              <option value="/usr/game/channel1/core1/syserr">CH1 core1 syserr</option>
              <option value="/usr/game/channel2/syserr">CH2 syserr</option>
              <option value="/usr/game/channel2/core1/syserr">CH2 core1 syserr</option>
              <option value="/usr/game/channel3/syserr">CH3 syserr</option>
              <option value="/usr/game/channel3/core1/syserr">CH3 core1 syserr</option>
              <option value="/usr/game/channel4/syserr">CH4 syserr</option>
              <option value="/usr/game/channel4/core1/syserr">CH4 core1 syserr</option>
              <option value="/usr/game/game99/syserr">game99 syserr</option>
              <option value="/usr/game/db/syserr">DB syserr</option>
              <option value="/usr/game/auth/syserr">Auth syserr</option>
            </select>
          </div>
          <button type="button" class="ft-sc warn" id="ftSyserrLive" title="Durdurmak için Ctrl+C"><span class="ic">📜</span><span>Canlı Syserr Hatalarını Oku<small>tail -f · seçili dosya</small></span></button>
          <button type="button" class="ft-sc" id="ftSyserrLast"><span class="ic">🔎</span><span>Son 100 Syserr Satırı<small>tail -n 100</small></span></button>
          <button type="button" class="ft-sc" id="ftQuest"><span class="ic">♻️</span><span>Quest’leri Yenile<small>RELOAD q · tüm açık core’lar</small></span></button>
          <button type="button" class="ft-sc" data-cmd="df -h; echo; ps aux | sort -nrk3 | head -8"><span class="ic">💾</span><span>Disk &amp; En Yoğun Süreçler<small>df -h · ps</small></span></button>
          <button type="button" class="ft-sc warn" data-cmd="find /usr/game -maxdepth 4 -type f -name '*.core' -print -delete; find /usr/game/*/log /usr/game/*/core*/log -type f -mtime +2 -print -delete 2>/dev/null; echo '--- temizlik bitti ---'" data-confirm="*.core dosyaları ve 2 günden eski oyun logları SİLİNECEK (veritabanına dokunulmaz). Devam?"><span class="ic">🧹</span><span>Log ve Core Temizle<small>*.core + eski log (güvenli)</small></span></button>
          <button type="button" class="ft-sc" id="ftClearCmd"><span class="ic">🧽</span><span>Ekranı Temizle<small>clear</small></span></button>
          <button type="button" class="ft-sc danger" id="ftRestart"><span class="ic">⚠️</span><span>Oyunu Yeniden Başlat<small>kanallar + game99 (db/auth’a dokunmaz)</small></span></button>
        </div>
      </div>
      <div class="ft-card">
        <h4>Favori komutlarım</h4>
        <div class="b">
          <span class="ft-empty" id="ftFavEmpty">Henüz yok — komut yazıp “★ Favori”ye basın.</span>
          <div class="ft-chips" id="ftFavList"></div>
        </div>
      </div>
      <div class="ft-card">
        <h4>Son komutlar</h4>
        <div class="b">
          <span class="ft-empty" id="ftRecentEmpty">Henüz yok</span>
          <div class="ft-chips" id="ftRecentList"></div>
          <button type="button" class="ft-sc" id="ftRecentClear" style="display:none;justify-content:center">Geçmişi temizle</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/xterm@5.3.0/lib/xterm.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xterm-addon-fit@0.8.0/lib/xterm-addon-fit.min.js"></script>
<script>
(function(){
  var U = {
    open: <?=json_encode($urlOpen)?>, inn: <?=json_encode($urlIn)?>, out: <?=json_encode($urlOut)?>,
    resize: <?=json_encode($urlResize)?>, close: <?=json_encode($urlClose)?>, health: <?=json_encode($urlHealth)?>,
    stats: <?=json_encode(base_url('FreebsdTerminal/Stats'))?>,
    quest: <?=json_encode(base_url('FreebsdTerminal/QuestYenile'))?>,
    restart: <?=json_encode(base_url('FreebsdTerminal/OyunYeniden'))?>
  };
  var TERM_PORT = <?=json_encode((int) $termPort)?>;
  var CSRF_NAME = '<?=csrf_token()?>';
  var CSRF_HASH = '<?=csrf_hash()?>';
  var LS_RECENT = 'freebsdTerm.recent.v1', LS_FAV = 'freebsdTerm.fav.v1', LS_LOG = 'freebsdTerm.log.v2';
  var RECENT_MAX = 15;
  var sid = null, pollTimer = null, alive = false, daemonUp = null;

  var term = new Terminal({
    cursorBlink: true, fontSize: 14, lineHeight: 1.15,
    fontFamily: '"Cascadia Mono", Consolas, "Courier New", monospace',
    theme: { background:'#0a0f1a', foreground:'#dbe4f0', cursor:'#38bdf8', selectionBackground:'#274060',
             black:'#1b2436', red:'#f87171', green:'#4ade80', yellow:'#fbbf24', blue:'#60a5fa', magenta:'#c084fc', cyan:'#22d3ee', white:'#e2e8f0' },
    scrollback: 8000, convertEol: true
  });
  var fit = new FitAddon.FitAddon();
  term.loadAddon(fit);
  term.open(document.getElementById('ftTerm'));
  fit.fit();

  var $ = function(id){ return document.getElementById(id); };
  var badge = $('ftBadge'), badgeTxt = $('ftBadgeTxt'), st = $('ftStatus');

  function renderBadge(){
    if(daemonUp === null){ badge.className='ft-badge'; badgeTxt.textContent = TERM_PORT+' Portu kontrol ediliyor…'; }
    else if(!daemonUp){ badge.className='ft-badge off'; badgeTxt.textContent = TERM_PORT+' Portu Kapalı / Ulaşılamıyor'; }
    else if(alive){ badge.className='ft-badge on'; badgeTxt.textContent = TERM_PORT+' Portu Aktif · Bağlı'; }
    else { badge.className='ft-badge mid'; badgeTxt.textContent = TERM_PORT+' Portu Aktif · Oturum yok'; }
  }
  function setStatus(msg){ st.textContent = msg; }

  function setShortcutEnabled(on){
    var n = document.querySelectorAll('#ftShortcuts .ft-sc, #ftSendCustom, #ftCustomCmd, #ftAddFav, #ftFavName, #ftCtrlC, #ftLog');
    for (var i=0;i<n.length;i++) n[i].disabled = !on;
  }
  setShortcutEnabled(false);

  function lsGet(k, d){ try { var r = localStorage.getItem(k); return r ? JSON.parse(r) : d; } catch(e){ return d; } }
  function lsSet(k, v){ try { localStorage.setItem(k, JSON.stringify(v)); } catch(e){} }

  function b64encode(s){ var b = new TextEncoder().encode(s), r=''; for (var i=0;i<b.length;i++) r += String.fromCharCode(b[i]); return btoa(r); }
  function b64dec(b64){ if(!b64) return new Uint8Array(0); var bin = atob(b64), o = new Uint8Array(bin.length); for (var i=0;i<bin.length;i++) o[i]=bin.charCodeAt(i); return o; }

  function postJson(url, obj){
    var body = Object.assign({}, obj||{}); body[CSRF_NAME] = CSRF_HASH;
    return fetch(url, { method:'POST', credentials:'same-origin',
      headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify(body)
    }).then(function(r){ return r.json(); });
  }

  /* ---------- çıktı renklendirme (error=kırmızı, warning=sarı, success=yeşil) ---------- */
  var LS_HL = 'freebsdTerm.hl.v1';
  var hlOn = lsGet(LS_HL, true) !== false;
  var utf8 = new TextDecoder('utf-8');
  var RE_ESC = /(\x1b(?:\[[0-9;?]*[ -\/]*[@-~]|\][^\x07\x1b]*(?:\x07|\x1b\\)|[()][A-Za-z0-9]|[@-Z\\-_]))/;
  var RE_BAD  = /\b(SYSERR|errors?|failed|failure|fatal|crash(?:ed)?|segfault|segmentation fault|panic|core dumped|permission denied|connection refused|cannot|can't|unable to|no such file)\b/gi;
  var RE_WARN = /\b(warn(?:ing)?s?|deprecated|timed? ?out|not found|unknown|skipped|retry(?:ing)?)\b/gi;
  var RE_GOOD = /\b(success(?:ful(?:ly)?)?|started|running|listening|done|completed?|OK)\b/g;
  function colorText(t){
    return t.replace(RE_BAD,  '\x1b[1;31m$1\x1b[0m')
            .replace(RE_WARN, '\x1b[1;33m$1\x1b[0m')
            .replace(RE_GOOD, '\x1b[1;32m$1\x1b[0m');
  }
  function highlight(bytes){
    var s = utf8.decode(bytes, {stream:true});
    if(!hlOn) return s;
    // ANSI kaçış dizilerine dokunma: yalnızca düz metin parçalarını boya
    var parts = s.split(RE_ESC);
    for(var i=0;i<parts.length;i+=2) parts[i] = colorText(parts[i]);
    return parts.join('');
  }
  $('ftHl').checked = hlOn;
  $('ftHl').addEventListener('change', function(){ hlOn = this.checked; lsSet(LS_HL, hlOn); setStatus('Renklendirme ' + (hlOn ? 'açık' : 'kapalı')); });

  function stopPoll(){ if(pollTimer){ clearInterval(pollTimer); pollTimer=null; } }
  function startPoll(){
    stopPoll();
    pollTimer = setInterval(function(){
      if(!sid) return;
      fetch(U.out + '?id=' + encodeURIComponent(sid), {credentials:'same-origin'})
        .then(function(r){ return r.json(); })
        .then(function(j){
          if(!j || !j.ok){ if(j && j.error) setStatus(j.error); return; }
          if(j.b64) term.write(highlight(b64dec(j.b64)));
          if(j.alive === false){ setStatus('Oturum kapandı'); alive=false; setShortcutEnabled(false); stopPoll(); renderBadge(); }
        }).catch(function(){});
    }, 80);
  }

  function disconnect(){
    stopPoll();
    if(sid){ postJson(U.close, {id:sid}).catch(function(){}); }
    sid = null; alive = false; setShortcutEnabled(false);
  }

  function connect(){
    disconnect(); fit.fit(); renderBadge();
    setStatus('Bağlanıyor…');
    term.writeln('\r\n\x1b[36m[panel]\x1b[0m FreeBSD terminal açılıyor…');
    fetch(U.health, {credentials:'same-origin'}).then(function(r){ return r.json(); })
      .then(function(h){
        if(!h || !h.ok){
          daemonUp = false; renderBadge();
          var err = (h && h.error) ? h.error : 'terminal servisi yok';
          setStatus(err); term.writeln('\x1b[31m[hata]\x1b[0m ' + err);
          term.writeln('\x1b[33mFreeBSD:\x1b[0m service m2control restart   (terminal servisi kontrol API ile birlikte açılır)');
          return null;
        }
        daemonUp = true; renderBadge();
        return postJson(U.open, {rows: term.rows, cols: term.cols});
      })
      .then(function(j){
        if(!j) return;
        if(!j.ok || !j.id){ setStatus((j && j.error) || 'oturum açılamadı'); term.writeln('\x1b[31m[hata]\x1b[0m ' + ((j && j.error) || 'oturum açılamadı')); return; }
        sid = j.id; alive = true; setShortcutEnabled(true); renderBadge(); setStatus('Bağlı');
        term.writeln('\x1b[32m[panel]\x1b[0m Bağlandı.\r\n');
        startPoll(); term.focus();
        postJson(U.resize, {id:sid, rows:term.rows, cols:term.cols}).catch(function(){});
      })
      .catch(function(e){ daemonUp = false; renderBadge(); setStatus('Bağlantı hatası'); term.writeln('\x1b[31m[hata]\x1b[0m ' + e); });
  }

  var sendBuf = '', sendTimer = null;
  function flushSend(){ if(!sid || !sendBuf) return; var d = sendBuf; sendBuf=''; postJson(U.inn, {id:sid, b64:b64encode(d)}).catch(function(){}); }
  function queueSend(d){ if(!sid) return; sendBuf += d; if(sendTimer) clearTimeout(sendTimer); sendTimer = setTimeout(flushSend, 8); }
  term.onData(queueSend);

  /* ---------- son komutlar ---------- */
  var histIdx = -1, draft = '';
  function getRecent(){ var a = lsGet(LS_RECENT, []); return Array.isArray(a) ? a : []; }
  function pushRecent(cmd){
    cmd = (cmd||'').trim(); if(!cmd || cmd === 'clear') return;
    var a = getRecent().filter(function(c){ return c !== cmd; }); a.unshift(cmd);
    lsSet(LS_RECENT, a.slice(0, RECENT_MAX)); histIdx = -1; renderRecent();
  }
  function chip(label, title, onClick, cls, onDel){
    var w = document.createElement('span'); w.className = 'ft-chip';
    var b = document.createElement('button'); b.type='button'; b.className = 'ft-sc ' + (cls||''); b.title = title; b.textContent = label;
    b.addEventListener('click', onClick); w.appendChild(b);
    if(onDel){ var x = document.createElement('button'); x.type='button'; x.className='x'; x.title='Sil'; x.textContent='×'; x.addEventListener('click', function(e){ e.stopPropagation(); onDel(); }); w.appendChild(x); }
    return w;
  }
  function renderRecent(){
    var a = getRecent(), box = $('ftRecentList'); box.innerHTML = '';
    $('ftRecentEmpty').style.display = a.length ? 'none' : '';
    $('ftRecentClear').style.display = a.length ? '' : 'none';
    a.forEach(function(c){ box.appendChild(chip(c.length>30 ? c.slice(0,28)+'…' : c, c, function(){ runCommand(c, {skipRecent:true}); })); });
  }
  $('ftRecentClear').addEventListener('click', function(){ lsSet(LS_RECENT, []); renderRecent(); });

  /* ---------- favoriler ---------- */
  function getFavs(){ var a = lsGet(LS_FAV, []); return Array.isArray(a) ? a : []; }
  function saveFavs(a){ lsSet(LS_FAV, a); renderFavs(); }
  function renderFavs(){
    var a = getFavs(), box = $('ftFavList'); box.innerHTML = '';
    $('ftFavEmpty').style.display = a.length ? 'none' : '';
    a.forEach(function(f, i){
      box.appendChild(chip(f.name || f.cmd, f.cmd, function(){ runCommand(f.cmd); }, 'fav', function(){ var n = getFavs(); n.splice(i,1); saveFavs(n); }));
    });
  }
  function addFavorite(){
    var cmd = ($('ftCustomCmd').value||'').trim(), name = ($('ftFavName').value||'').trim();
    if(!cmd){ setStatus('Favori için önce komut yazın'); return; }
    if(!name) name = cmd.length > 26 ? cmd.slice(0,24)+'…' : cmd;
    var a = getFavs().filter(function(f){ return f.cmd !== cmd; }); a.unshift({name:name, cmd:cmd});
    saveFavs(a.slice(0, 30)); $('ftFavName').value=''; setStatus('Favori kaydedildi: ' + name);
  }

  /* ---------- komut çalıştırma ---------- */
  function runCommand(cmd, opts){
    opts = opts || {};
    if(!sid || !alive){ setStatus('Önce bağlanın'); return; }
    if(opts.confirm && !window.confirm(opts.confirm)) return;
    if(opts.raw === 'ctrlc'){ queueSend('\x03'); term.focus(); return; }
    if(!cmd) return;
    if(cmd === 'clear') term.clear();
    queueSend(cmd + '\n');
    if(!opts.skipRecent) pushRecent(cmd);
    term.focus();
  }
  function say(msg, color){ term.writeln('\r\n\x1b['+(color||'36')+'m[panel]\x1b[0m ' + msg); }

  $('ftShortcuts').addEventListener('click', function(ev){
    var b = ev.target.closest('.ft-sc[data-cmd]');
    if(!b || b.disabled) return;
    runCommand(b.getAttribute('data-cmd'), { confirm: b.getAttribute('data-confirm') || null });
  });
  $('ftClearCmd').addEventListener('click', function(){ runCommand('clear', {skipRecent:true}); });
  $('ftSyserrLive').addEventListener('click', function(){ lsSet(LS_LOG, $('ftLog').value); runCommand('tail -n 60 -f ' + $('ftLog').value); });
  $('ftSyserrLast').addEventListener('click', function(){ lsSet(LS_LOG, $('ftLog').value); runCommand('tail -n 100 ' + $('ftLog').value); });
  $('ftCtrlC').addEventListener('click', function(){ runCommand('', {raw:'ctrlc'}); });

  $('ftQuest').addEventListener('click', function(){
    if(!alive) return setStatus('Önce bağlanın');
    say('Quest’ler yenileniyor (RELOAD q)…');
    postJson(U.quest, {}).then(function(j){
      if(j && j.ok) say('Quest yenileme komutu gönderildi' + (j.msg ? ': ' + j.msg : '') + '.', '32');
      else say('Quest yenilenemedi: ' + ((j && (j.msg || j.error)) || 'yanıt yok'), '31');
    }).catch(function(e){ say('Hata: ' + e, '31'); });
  });
  $('ftRestart').addEventListener('click', function(){
    if(!alive) return setStatus('Önce bağlanın');
    if(!window.confirm('Oyun kanalları YENİDEN BAŞLATILACAK: oyuncular düşer (db/auth açık kalır).\n\nDevam edilsin mi?')) return;
    say('Oyun kanalları yeniden başlatılıyor… (1-2 dk sürebilir)', '33');
    postJson(U.restart, {}).then(function(j){
      if(j && j.ok) say('Yeniden başlatma tamam. “Oyun Durumunu Gör” ile kontrol edin.', '32');
      else say('Yeniden başlatma başarısız: ' + ((j && (j.error || j.msg)) || 'yanıt yok'), '31');
    }).catch(function(e){ say('Hata: ' + e, '31'); });
  });

  /* ---------- komut satırı + geçmiş (↑/↓) ---------- */
  function sendCustom(){
    var inp = $('ftCustomCmd'), v = (inp.value||'').trim(); if(!v) return;
    runCommand(v); inp.value=''; histIdx = -1; draft = '';
  }
  $('ftSendCustom').addEventListener('click', sendCustom);
  $('ftCustomCmd').addEventListener('keydown', function(ev){
    var inp = ev.target, h = getRecent();
    if(ev.key === 'Enter'){ ev.preventDefault(); sendCustom(); }
    else if(ev.key === 'ArrowUp'){ ev.preventDefault(); if(!h.length) return; if(histIdx === -1) draft = inp.value; if(histIdx < h.length-1) histIdx++; inp.value = h[histIdx]; }
    else if(ev.key === 'ArrowDown'){ ev.preventDefault(); if(histIdx === -1) return; histIdx--; inp.value = histIdx === -1 ? draft : h[histIdx]; }
    else if(ev.key === 'c' && ev.ctrlKey && !window.getSelection().toString()){ ev.preventDefault(); runCommand('', {raw:'ctrlc'}); }
  });
  $('ftAddFav').addEventListener('click', addFavorite);
  $('ftFavName').addEventListener('keydown', function(ev){ if(ev.key === 'Enter'){ ev.preventDefault(); addFavorite(); } });

  /* ---------- çıktıyı kopyala / indir ---------- */
  function screenText(){
    var b = term.buffer.active, out = [];
    for(var i=0;i<b.length;i++){ var l = b.getLine(i); if(l) out.push(l.translateToString(true)); }
    while(out.length && out[out.length-1] === '') out.pop();
    return out.join('\n');
  }
  $('ftCopy').addEventListener('click', function(){
    var t = screenText();
    function ok(){ setStatus('Çıktı panoya kopyalandı (' + t.length + ' karakter)'); }
    function fallback(){ var ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select(); try{ document.execCommand('copy'); ok(); }catch(e){ setStatus('Kopyalanamadı'); } document.body.removeChild(ta); }
    if(navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(t).then(ok, fallback); } else { fallback(); }
  });
  $('ftDownload').addEventListener('click', function(){
    var d = new Date(), p = function(n){ return (n<10?'0':'')+n; };
    var name = 'terminal_' + d.getFullYear() + p(d.getMonth()+1) + p(d.getDate()) + '_' + p(d.getHours()) + p(d.getMinutes()) + p(d.getSeconds()) + '.txt';
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([screenText() + '\n'], {type:'text/plain;charset=utf-8'}));
    a.download = name; document.body.appendChild(a); a.click(); document.body.removeChild(a);
    setTimeout(function(){ URL.revokeObjectURL(a.href); }, 2000); setStatus('İndirildi: ' + name);
  });

  /* ---------- CPU / RAM ---------- */
  function meter(valId, barId, pct, label){
    $(valId).textContent = label; var b = $(barId); b.style.width = pct + '%';
    b.style.background = pct >= 90 ? '#ef4444' : (pct >= 70 ? '#f59e0b' : '#22c55e');
  }
  function loadStats(){
    fetch(U.stats, {credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(j){
      if(!j || !j.ok){ return; }
      meter('ftCpu','ftCpuBar', j.cpu_pct || 0, '%' + (j.cpu_pct || 0) + (j.load ? ' · yük ' + j.load[0] : ''));
      if(j.mem_total_mb) meter('ftRam','ftRamBar', j.mem_pct || 0, '%' + j.mem_pct + ' · ' + j.mem_used_mb + '/' + j.mem_total_mb + ' MB');
      if(daemonUp === null){ daemonUp = true; renderBadge(); }
    }).catch(function(){});
  }

  window.addEventListener('resize', function(){ fit.fit(); if(sid) postJson(U.resize, {id:sid, rows:term.rows, cols:term.cols}).catch(function(){}); });
  window.addEventListener('beforeunload', disconnect);
  $('ftReconnect').addEventListener('click', connect);
  $('ftClear').addEventListener('click', function(){ term.clear(); });

  var savedLog = lsGet(LS_LOG, null); if(savedLog) $('ftLog').value = savedLog;
  renderFavs(); renderRecent(); loadStats(); setInterval(loadStats, 6000);
  connect();
})();
</script>
<?=view('Static/Footer')?>
