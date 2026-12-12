<?php
/**
 * Oyuncu sitesi bakim ekrani (karanlik / altin Metin2 temasi).
 * Veriler admin panelinden canli gelir: sebep, tahmini bitis geri sayimi, ilerleme %, Discord / sosyal medya.
 * Dogrudan acilabilir (bakim.php) ya da bakim_guard.php tarafindan otomatik gosterilir. ?onizleme=1 = bakim kapaliyken onizleme.
 */
require_once __DIR__ . '/bakim_lib.php';

$d = isset($GLOBALS['BAKIM_DURUM']) ? $GLOBALS['BAKIM_DURUM'] : bakim_durum(bakim_ip());
$onizleme = isset($_GET['onizleme']);
$aktif = $d && !empty($d['aktif']);
if ($aktif) {
    if (!headers_sent()) {
        http_response_code(503);
        header('Retry-After: 600');
        header('Cache-Control: no-store');
    }
}
$g = function ($k, $def = '') use ($d) { return ($d && isset($d[$k]) && $d[$k] !== '') ? $d[$k] : $def; };
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$url = function ($u) { return preg_match('~^https?://~i', (string)$u) ? $u : ''; };

$mesaj = $g('mesaj', 'Sunucumuz kısa süreliğine bakımdadır.');
$sebep = $g('sebep', 'Planlı sistem bakımı ve iyileştirmeler.');
$bitis = (int)$g('bitis', 0);
$ilerleme = max(0, min(100, (int)$g('ilerleme', 0)));
$serverTime = (int)$g('server_time', time());
$planKalan = (int)$g('plan_kalan', 0);
$oto = (int)$g('ilerleme_oto', 0);
$baslangic = (int)$g('baslangic', 0);
$discord = $url($g('discord'));
$sosyal = $url($g('sosyal'));
$acik = !$aktif && !$onizleme;
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $acik ? 'Sunucu Açık' : 'Bakımdayız' ?> · <?= $e(BAKIM_SITE_ADI) ?></title>
<style>
  :root{--gold:#d4a017;--gold2:#f5d36b;--bg:#0b0907;--panel:#15110c;--line:#3a2d14;--txt:#e8dcc0;--mut:#9c8c6a}
  *{box-sizing:border-box}
  html,body{margin:0;min-height:100%}
  body{font-family:Georgia,"Times New Roman",serif;color:var(--txt);background:
    radial-gradient(ellipse at 50% -10%,rgba(212,160,23,.22),transparent 60%),
    radial-gradient(ellipse at 50% 120%,rgba(120,40,10,.25),transparent 55%),var(--bg);
    display:flex;align-items:center;justify-content:center;padding:24px}
  .wrap{width:100%;max-width:720px;text-align:center}
  .logo{letter-spacing:.35em;text-transform:uppercase;color:var(--gold);font-size:.85rem;margin-bottom:10px}
  .card{position:relative;background:linear-gradient(180deg,#1b150d,var(--panel));border:1px solid var(--line);border-radius:14px;padding:34px 28px;
    box-shadow:0 0 0 1px #000,0 18px 60px rgba(0,0,0,.7),inset 0 0 0 1px rgba(212,160,23,.12)}
  .card:before,.card:after{content:"";position:absolute;left:18px;right:18px;height:1px;background:linear-gradient(90deg,transparent,var(--gold),transparent)}
  .card:before{top:8px}.card:after{bottom:8px}
  h1{margin:6px 0 8px;font-size:2.2rem;letter-spacing:.06em;background:linear-gradient(180deg,var(--gold2),var(--gold) 60%,#8a640b);-webkit-background-clip:text;background-clip:text;color:transparent;text-transform:uppercase}
  .msg{color:var(--txt);font-size:1.05rem;margin:0 0 18px}
  .reason{display:inline-block;max-width:100%;border:1px solid var(--line);background:rgba(0,0,0,.35);border-radius:10px;padding:10px 16px;color:var(--mut);font-size:.95rem;margin-bottom:22px}
  .reason b{color:var(--gold2);font-weight:normal;letter-spacing:.08em;text-transform:uppercase;font-size:.75rem;display:block;margin-bottom:3px}
  .count{display:flex;justify-content:center;gap:10px;margin:6px 0 4px}
  .count div{min-width:82px;background:#0d0a06;border:1px solid var(--line);border-radius:10px;padding:12px 6px 8px;box-shadow:inset 0 0 18px rgba(212,160,23,.08)}
  .count span{display:block;font-size:2.1rem;font-weight:bold;color:var(--gold2);font-variant-numeric:tabular-nums;line-height:1}
  .count small{color:var(--mut);font-size:.7rem;letter-spacing:.12em;text-transform:uppercase}
  .eta{color:var(--mut);font-size:.9rem;margin-bottom:22px;min-height:1.3em}
  .prog{margin:0 auto 24px;max-width:520px}
  .prog .lbl{display:flex;justify-content:space-between;color:var(--mut);font-size:.8rem;letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px}
  .prog .lbl b{color:var(--gold2)}
  .bar{height:14px;border-radius:999px;background:#0d0a06;border:1px solid var(--line);overflow:hidden;box-shadow:inset 0 2px 6px #000}
  .bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#8a640b,var(--gold),var(--gold2));box-shadow:0 0 14px rgba(245,211,107,.45);transition:width .8s}
  .links{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
  .btn{display:inline-block;text-decoration:none;color:#1a1204;background:linear-gradient(180deg,var(--gold2),var(--gold));border:1px solid #8a640b;border-radius:8px;padding:10px 20px;font-weight:bold;letter-spacing:.05em;font-size:.9rem;transition:.15s}
  .btn:hover{filter:brightness(1.12);transform:translateY(-1px)}
  .btn.alt{color:var(--gold2);background:transparent;border-color:var(--gold)}
  .foot{margin-top:18px;color:#6f6249;font-size:.78rem}
  .plan{color:var(--gold2);margin-bottom:14px;font-size:.95rem}
  .hide{display:none}
</style>
</head>
<body>
<div class="wrap">
  <div class="logo"><?= $e(BAKIM_SITE_ADI) ?></div>
  <div class="card">
<?php if ($acik): ?>
    <h1>Sunucu Açık</h1>
    <p class="msg">Şu anda planlı bir bakım bulunmuyor. İyi oyunlar!</p>
    <div class="links"><a class="btn" href="/">Ana Sayfaya Dön</a></div>
<?php else: ?>
    <h1 id="baslik">Bakımdayız</h1>
    <p class="msg" id="mesaj"><?= $e($mesaj) ?></p>
    <div class="reason"><b>Bakım Sebebi</b><span id="sebep"><?= $e($sebep) ?></span></div>

    <div id="countBox" class="<?= $bitis > 0 ? '' : 'hide' ?>">
      <div class="count">
        <div><span id="cS">--</span><small>Saat</small></div>
        <div><span id="cD">--</span><small>Dakika</small></div>
        <div><span id="cN">--</span><small>Saniye</small></div>
      </div>
      <div class="eta" id="eta"></div>
    </div>
    <div class="eta <?= $bitis > 0 ? 'hide' : '' ?>" id="etaYok">Tahmini bitiş süresi açıklanacaktır.</div>

    <div class="prog">
      <div class="lbl"><span>Bakım İlerlemesi</span><b id="pct"><?= $ilerleme ?>%</b></div>
      <div class="bar"><i id="bar" style="width:<?= $ilerleme ?>%"></i></div>
    </div>

    <div class="links" id="links">
      <?php if ($discord): ?><a class="btn" id="lDiscord" href="<?= $e($discord) ?>" target="_blank" rel="noopener">Discord'a Katıl</a><?php endif; ?>
      <?php if ($sosyal): ?><a class="btn alt" id="lSosyal" href="<?= $e($sosyal) ?>" target="_blank" rel="noopener">Sosyal Medya</a><?php endif; ?>
    </div>
    <div class="foot">Bu sayfa kendiliğinden güncellenir. Anlayışınız için teşekkür ederiz.</div>
<?php endif; ?>
  </div>
</div>
<?php if (!$acik): ?>
<script>
(function(){
  var cfg={panel:<?= json_encode(BAKIM_PANEL_URL) ?>, bitis:<?= $bitis ?>, baslangic:<?= $baslangic ?>, oto:<?= $oto ?>, ilerleme:<?= $ilerleme ?>, offset:<?= $serverTime ?>-Math.floor(Date.now()/1000), plan:<?= $planKalan ?>};
  function p2(n){return (n<10?'0':'')+n;}
  function $(id){return document.getElementById(id);}
  function setPct(now){
    var pc=cfg.ilerleme;
    if(cfg.oto && cfg.baslangic && cfg.bitis>cfg.baslangic){ pc=Math.round(100*(now-cfg.baslangic)/(cfg.bitis-cfg.baslangic)); }
    pc=Math.max(0,Math.min(100,pc)); $('pct').textContent=pc+'%'; $('bar').style.width=pc+'%';
  }
  function tick(){
    if(!cfg.bitis){ setPct(Math.floor(Date.now()/1000)+cfg.offset); return; }
    var now=Math.floor(Date.now()/1000)+cfg.offset, left=cfg.bitis-now; if(left<0)left=0;
    $('cS').textContent=p2(Math.floor(left/3600)); $('cD').textContent=p2(Math.floor(left%3600/60)); $('cN').textContent=p2(left%60);
    setPct(now);
    var dt=new Date(cfg.bitis*1000);
    $('eta').textContent=left>0?('Tahmini bitiş: '+p2(dt.getHours())+':'+p2(dt.getMinutes())):'Bakım bitmek üzere, birazdan yeniden deneyin.';
  }
  function setLink(id,href,txt,cls){ var a=$(id); if(href){ if(!a){ a=document.createElement('a'); a.id=id; a.target='_blank'; a.rel='noopener'; a.className='btn'+(cls||''); a.textContent=txt; $('links').appendChild(a);} a.href=href; } else if(a){ a.parentNode.removeChild(a); } }
  function safe(u){return /^https?:\/\//i.test(u||'')?u:'';}
  function poll(){
    fetch(cfg.panel+(cfg.panel.indexOf('?')<0?'?':'&')+'t='+Date.now(),{cache:'no-store'}).then(function(r){return r.json();}).then(function(d){
      if(!d) return;
      if(!+d.aktif && !location.search.match(/onizleme/)){ location.reload(); return; }
      $('mesaj').textContent=d.mesaj||''; $('sebep').textContent=d.sebep||'';
      cfg.ilerleme=+d.ilerleme||0; cfg.oto=+d.ilerleme_oto||0; cfg.baslangic=+d.baslangic||0;
      cfg.bitis=+d.bitis||0; cfg.offset=(+d.server_time)-Math.floor(Date.now()/1000);
      $('countBox').className=cfg.bitis?'':'hide'; $('etaYok').className='eta'+(cfg.bitis?' hide':'');
      setLink('lDiscord',safe(d.discord),"Discord'a Katıl",''); setLink('lSosyal',safe(d.sosyal),'Sosyal Medya',' alt');
      tick();
    }).catch(function(){});
  }
  tick(); setInterval(tick,1000); setInterval(poll,10000);
})();
</script>
<?php endif; ?>
</body>
</html>
