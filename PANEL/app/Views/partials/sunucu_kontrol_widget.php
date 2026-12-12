<?php
/**
 * Anasayfa:
 *   <?= $this->include('partials/sunucu_kontrol_widget') ?>
 * Surum: sk-v3 (AbortController YOK — dogrudan FreeBSD API)
 */
$skCsrfName = function_exists('csrf_token') ? csrf_token() : '';
$skCsrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
$skApi = defined('SERVER_CONTROL_URL') ? rtrim(SERVER_CONTROL_URL, '/') : '';
$skTok = defined('SERVER_CONTROL_TOKEN') ? SERVER_CONTROL_TOKEN : '';
if ($skApi === '' && defined('Metin2Host')) {
    $skApi = 'http://' . Metin2Host . ':19501';
}
if ($skApi === '') {
    $skApi = 'http://127.0.0.1:19501';
}
if ($skTok === '') {
    $skTok = '';
}
?>
<style>
#sk-panel{
  --bg:#10151c;--panel:#18212b;--line:rgba(255,255,255,.08);--text:#edf2f7;--muted:#93a4b8;
  --ok:#3ecf8e;--bad:#e35d5d;--warn:#d6a219;
  border:1px solid var(--line);border-radius:14px;overflow:hidden;margin:0 0 1.25rem;
  background:radial-gradient(900px 280px at 0% 0%,rgba(69,194,168,.14),transparent 55%),var(--bg);
  color:var(--text);font-family:"Segoe UI","IBM Plex Sans",system-ui,sans-serif;
  box-shadow:0 14px 34px rgba(0,0,0,.25);
}
#sk-panel *{box-sizing:border-box}
#sk-panel .sk-head{display:flex;justify-content:space-between;align-items:center;gap:.8rem;padding:.95rem 1.1rem;border-bottom:1px solid var(--line)}
#sk-panel .sk-head strong{display:block;font-size:1rem}
#sk-panel .sk-head small{color:var(--muted);font-size:.75rem}
#sk-panel .sk-topbtns{display:flex;flex-wrap:wrap;gap:.4rem}
#sk-panel .sk-btn{border:1px solid var(--line);background:rgba(255,255,255,.04);color:var(--text);border-radius:8px;padding:.38rem .7rem;font-size:.75rem;font-weight:650;cursor:pointer}
#sk-panel .sk-btn:hover{background:rgba(255,255,255,.08)}
#sk-panel .sk-btn-ok{border-color:rgba(62,207,142,.35);color:#baf5d7}
#sk-panel .sk-btn-bad{border-color:rgba(227,93,93,.4);color:#ffc7c7}
#sk-panel .sk-btn-warn{border-color:rgba(214,162,25,.4);color:#ffe2a0}
#sk-panel .sk-body{padding:1rem 1.1rem 1.15rem}
#sk-panel .sk-msg{display:none;margin:0 0 .8rem;padding:.55rem .75rem;border-radius:8px;font-size:.78rem;border:1px solid var(--line);color:var(--muted)}
#sk-panel .sk-msg.on{display:block}
#sk-panel .sk-msg.ok{color:#c9f5df;border-color:rgba(62,207,142,.35)}
#sk-panel .sk-msg.err{color:#ffd0d0;border-color:rgba(227,93,93,.4)}
#sk-panel .sk-grid{display:grid;grid-template-columns:1fr;gap:.75rem}
@media(min-width:980px){#sk-panel .sk-grid{grid-template-columns:1.1fr 1fr 1fr 1fr}}
#sk-panel .sk-card{background:var(--panel);border:1px solid var(--line);border-radius:11px;padding:.85rem .9rem;min-height:148px}
#sk-panel .sk-card h4{margin:0 0 .7rem;font-size:.72rem;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);display:flex;justify-content:space-between;align-items:center}
#sk-panel .sk-pill{display:inline-flex;align-items:center;gap:.35rem;font-size:.7rem;color:var(--muted)}
#sk-panel .sk-dot{width:8px;height:8px;border-radius:50%;background:#6a7380}
#sk-panel .sk-dot.on{background:var(--ok);box-shadow:0 0 0 3px rgba(62,207,142,.16)}
#sk-panel .sk-row{display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.48rem .55rem;border-radius:8px;background:rgba(255,255,255,.03);margin-bottom:.35rem}
#sk-panel .sk-row:last-child{margin-bottom:0}
#sk-panel .sk-lab{font-size:.84rem;font-weight:650}
#sk-panel .sk-sub{display:block;font-size:.68rem;color:var(--muted);font-weight:500}
#sk-panel .sk-mini{display:flex;gap:.28rem}
#sk-panel .sk-mini .sk-btn{padding:.25rem .45rem;font-size:.68rem}
#sk-panel .sk-empty{color:var(--muted);font-size:.82rem;padding:.35rem 0}
#sk-panel .sk-foot{margin-top:.75rem;color:var(--muted);font-size:.7rem}
</style>

<div id="sk-panel"
  data-ver="sk-v3"
  data-api="<?= htmlspecialchars($skApi, ENT_QUOTES, 'UTF-8') ?>"
  data-token="<?= htmlspecialchars($skTok, ENT_QUOTES, 'UTF-8') ?>"
  data-status="<?= site_url('SunucuKontrol/Status') ?>"
  data-action="<?= site_url('SunucuKontrol/Action') ?>"
  data-csrf-name="<?= htmlspecialchars($skCsrfName, ENT_QUOTES, 'UTF-8') ?>"
  data-csrf-hash="<?= htmlspecialchars($skCsrfHash, ENT_QUOTES, 'UTF-8') ?>">
  <div class="sk-head">
    <div>
      <strong>Sunucu Durumu</strong>
      <small id="sk-stamp">Bağlanıyor…</small>
    </div>
    <div class="sk-topbtns">
      <button type="button" class="sk-btn" id="sk-refresh">Yenile</button>
      <button type="button" class="sk-btn sk-btn-ok sk-act" data-action="start" data-target="all">Tümünü Aç</button>
      <button type="button" class="sk-btn sk-btn-bad sk-act" data-action="stop" data-target="all">Tümünü Kapat</button>
      <button type="button" class="sk-btn sk-btn-warn sk-act" data-action="restart" data-target="all">Restart</button>
    </div>
  </div>
  <div class="sk-body">
    <div class="sk-msg" id="sk-msg"></div>
    <div class="sk-grid" id="sk-grid"><div class="sk-card"><div class="sk-empty">Durum alınıyor…</div></div></div>
    <div class="sk-foot">sk-v3 · Kanallar sunucudan otomatik okunur.</div>
  </div>
</div>

<script>
(function(){
  const root = document.getElementById('sk-panel');
  if (!root) return;
  const apiBase = (root.dataset.api || 'http://127.0.0.1:19501').replace(/\/$/, '');
  const token = root.dataset.token || '';
  const statusPhp = root.dataset.status;
  const actionPhp = root.dataset.action;
  const csrfName = root.dataset.csrfName || '';
  const csrfHash = root.dataset.csrfHash || '';
  const grid = document.getElementById('sk-grid');
  const msg = document.getElementById('sk-msg');
  const stamp = document.getElementById('sk-stamp');
  let lastServices = null;
  let loading = false;

  function showMsg(t, ok){
    msg.className = 'sk-msg on ' + (ok ? 'ok' : 'err');
    msg.textContent = t;
  }
  function find(services, name){
    for (let i=0;i<services.length;i++) if (services[i].name===name) return services[i];
    return null;
  }
  function channelIds(services){
    const set = {};
    services.forEach(function(s){
      const m = String(s.name).match(/^ch(\d+)(?:-|$)/);
      if (m) set[m[1]] = true;
    });
    return Object.keys(set).sort(function(a,b){ return parseInt(a,10)-parseInt(b,10); });
  }
  function cores(services, id){
    const prefix = 'ch'+id+'-';
    return services.filter(function(s){ return s.name.indexOf(prefix)===0; })
      .sort(function(a,b){ return a.name.localeCompare(b.name); });
  }
  function prettyCore(name){
    const m = String(name).match(/core(\d+)/i);
    return m ? ('Oyun ' + m[1]) : name;
  }
  function btns(target){
    return '<div class="sk-mini">'
      + '<button type="button" class="sk-btn sk-btn-ok sk-act" data-action="start" data-target="'+target+'">Aç</button>'
      + '<button type="button" class="sk-btn sk-btn-bad sk-act" data-action="stop" data-target="'+target+'">Kapat</button>'
      + '</div>';
  }
  function row(label, sub, svc){
    if (!svc) return '';
    return '<div class="sk-row">'
      + '<div><span class="sk-lab">'+label+'</span><span class="sk-sub">'+sub+(svc.pid?(' · PID '+svc.pid):'')+'</span></div>'
      + btns(svc.name)
      + '</div>';
  }
  function render(services){
    lastServices = services;
    const db = find(services,'db');
    const auth = find(services,'auth');
    const dbOn = !!(db && db.running);
    const authOn = !!(auth && auth.running);
    let sysLabel = 'Kapalı', sysOn = false;
    if (dbOn && authOn) { sysLabel='Hazır'; sysOn=true; }
    else if (dbOn || authOn) sysLabel='Kısmi';

    let html = '<section class="sk-card"><h4>Altyapı <span class="sk-pill"><span class="sk-dot '+(sysOn?'on':'')+'"></span>'+sysLabel+'</span></h4>'
      + row('Veritabanı', dbOn?'Açık':'Kapalı', db)
      + row('Giriş (Auth)', authOn?'Açık':'Kapalı', auth)
      + '</section>';

    const chans = channelIds(services);
    if (!chans.length) {
      html += '<section class="sk-card"><h4>Kanallar</h4><div class="sk-empty">Kanal yok</div></section>';
    } else {
      chans.forEach(function(id){
        const list = cores(services, id);
        const any = list.some(function(c){ return c.running; });
        const title = (id === '99') ? 'CH99' : ('Kanal ' + id);
        html += '<section class="sk-card"><h4>'+title+' <span class="sk-pill"><span class="sk-dot '+(any?'on':'')+'"></span>'+(any?'Aktif':'Kapalı')+'</span></h4>';
        if (!list.length) {
          html += row(title, '', find(services,'ch'+id) || {name:'ch'+id,running:false});
        } else {
          list.forEach(function(c){
            html += row(prettyCore(c.name), c.running?'Açık':'Kapalı', c);
          });
          html += '<div style="margin-top:.45rem">'+btns('ch'+id)+'</div>';
        }
        html += '</section>';
      });
    }
    grid.innerHTML = html;
  }

  async function fetchJson(url, opt){
    const r = await fetch(url, Object.assign({cache:'no-store'}, opt || {}));
    const text = await r.text();
    let j; try { j = JSON.parse(text); } catch(e) {
      throw new Error('JSON değil HTTP '+r.status+' '+text.slice(0,80));
    }
    return j;
  }

  async function loadStatus(force){
    if (loading && !force) return;
    loading = true;
    if (!lastServices) stamp.textContent = 'sk-v3 durum…';
    const errors = [];
    try {
      let j = null;
      // 1) panel PHP proxy (fsockopen — CORS yok)
      try {
        j = await fetchJson(statusPhp + (statusPhp.indexOf('?')>=0?'&':'?') + '_=' + Date.now(), {
          credentials:'same-origin',
          headers:{'X-Requested-With':'XMLHttpRequest'}
        });
      } catch (e1) {
        errors.push('php: ' + e1.message);
        j = null;
      }
      // 2) dogrudan FreeBSD API
      if (!j || !j.ok) {
        try {
          j = await fetchJson(apiBase + '/status?token=' + encodeURIComponent(token), { mode:'cors' });
        } catch (e2) {
          errors.push('api: ' + e2.message);
          j = null;
        }
      }
      if (!j || !j.ok) throw new Error((j && j.error) ? j.error : errors.join(' | '));
      render(j.services || []);
      stamp.textContent = 'sk-v3 · ' + (new Date()).toLocaleTimeString();
    } catch (e) {
      stamp.textContent = 'Bağlantı sorunu';
      if (!lastServices) {
        grid.innerHTML = '<div class="sk-card"><div class="sk-empty">Durum alınamadı (sk-v3).<br><small>'+String(e.message||e)+'</small><br><small>API: '+apiBase+'</small></div></div>';
      }
    } finally {
      loading = false;
    }
  }

  async function doAction(action, target){
    if (!confirm(target + ' → ' + action + ' ?')) return;
    showMsg('İşlem: ' + action + ' / ' + target, true);
    try {
      let j = null;
      try {
        const fd = new FormData();
        fd.append('action', action);
        fd.append('target', target);
        if (csrfName && csrfHash) fd.append(csrfName, csrfHash);
        j = await fetchJson(actionPhp, {
          method:'POST', body:fd, credentials:'same-origin',
          headers:{'X-Requested-With':'XMLHttpRequest'}
        });
      } catch (e) { j = null; }

      if ((!j || j.ok === false) && apiBase && token) {
        j = await fetchJson(apiBase + '/' + encodeURIComponent(action) + '?target=' + encodeURIComponent(target) + '&token=' + encodeURIComponent(token), { mode:'cors' });
      }
      if (!j) throw new Error('yanıt yok');
      showMsg((j.ok?'Tamam — ':'Hata — ') + JSON.stringify(j).slice(0,360), !!j.ok);
      setTimeout(function(){ loadStatus(true); }, 700);
      setTimeout(function(){ loadStatus(true); }, 2200);
    } catch (e) {
      showMsg('İstek hatası: ' + e, false);
    }
  }

  document.getElementById('sk-refresh').addEventListener('click', function(){ loadStatus(true); });
  root.addEventListener('click', function(ev){
    const b = ev.target.closest('.sk-act'); if(!b) return;
    doAction(b.dataset.action, b.dataset.target);
  });

  loadStatus(true);
  setInterval(function(){ loadStatus(false); }, 10000);
})();
</script>
