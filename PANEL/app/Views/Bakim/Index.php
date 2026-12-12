<?=view('Static/Header')?>
<?php
  $canEdit   = !empty($canEdit);
  $state     = $state ?? [];
  $bakim     = $bakim ?? [];
  $whitelist = $whitelist ?? [];
  $aktif     = (int)($state['aktif'] ?? 0) === 1;
  $planKalan = (int)($state['plan_kalan'] ?? 0);
  $planli    = !$aktif && $planKalan > 0;
  $bitisVal  = !empty($bakim['bitis_ts']) ? date('Y-m-d\TH:i', (int)$bakim['bitis_ts']) : '';
  $ilerleme  = (int)($bakim['ilerleme'] ?? 0);
  $apiOk     = !empty($state['api_ok']);
  $pubUrl    = base_url('BakimApi/Durum');
?>
<style>
  .bk-grid{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:1rem}
  @media (max-width:991px){.bk-grid{grid-template-columns:1fr}}
  .bk-card{border:1px solid #e6e8ec;border-radius:12px;background:#fff;margin-bottom:1rem;overflow:hidden}
  .bk-card .bk-head{padding:12px 18px;border-bottom:1px solid #eef0f3;background:linear-gradient(180deg,#fbfcfd,#f3f5f8);display:flex;align-items:center;justify-content:space-between;gap:.5rem}
  .bk-card .bk-head h3{margin:0;font-size:.98rem;font-weight:700}
  .bk-card .bk-body{padding:16px 18px}
  .bk-status{border-radius:12px;padding:1.1rem 1.25rem;margin-bottom:1rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;border:1px solid}
  .bk-status.on{background:#fef2f2;border-color:#fecaca;color:#991b1b}
  .bk-status.off{background:#f0fdf4;border-color:#bbf7d0;color:#166534}
  .bk-status.plan{background:#fffbeb;border-color:#fde68a;color:#92400e}
  .bk-status .bk-dot{width:14px;height:14px;border-radius:50%;background:currentColor;flex:0 0 auto;box-shadow:0 0 0 4px rgba(0,0,0,.06)}
  .bk-status .bk-big{font-size:1.15rem;font-weight:800;line-height:1.2}
  .bk-status .bk-sub{font-size:.85rem;opacity:.85}
  .bk-count{margin-left:auto;font-variant-numeric:tabular-nums;font-size:1.8rem;font-weight:800}
  .bk-bar{height:10px;border-radius:999px;background:#e5e7eb;overflow:hidden}
  .bk-bar>div{height:100%;background:linear-gradient(90deg,#d4a017,#f5c542);transition:width .4s}
  .bk-rozet{font-size:.72rem;font-weight:700;padding:.15rem .55rem;border-radius:999px;border:1px solid #86d3a3;background:#e6f6ec;color:#166534;white-space:nowrap}
  .bk-wl td,.bk-wl th{padding:.4rem .6rem;font-size:.88rem}
  .bk-mono{font-family:ui-monospace,Consolas,monospace;font-size:.82rem;word-break:break-all}
  body.theme-dark .bk-card{background:#111a26;border-color:#1f2a37}
  body.theme-dark .bk-card .bk-head{background:#0f1722;border-color:#1f2a37}
  body.theme-dark .bk-status.on{background:rgba(239,68,68,.12);border-color:rgba(239,68,68,.4);color:#fca5a5}
  body.theme-dark .bk-status.off{background:rgba(34,197,94,.12);border-color:rgba(34,197,94,.4);color:#86efac}
  body.theme-dark .bk-status.plan{background:rgba(245,158,11,.12);border-color:rgba(245,158,11,.4);color:#fcd34d}
  body.theme-dark .bk-bar{background:#1f2a37}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Yönetim</div>
        <h1 class="page-title">Bakım Komuta Merkezi</h1>
      </div>
      <div class="col-auto"><span class="bk-rozet" title="Oyun yeniden başlatılmadan, anında devreye girer">⚡ Anlık Çalışır (Rebootsuz)</span></div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'bakim',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Bakımı tek tıkla başlatın/bitirin, zamanlayın; oyun ve oyuncu sitesi birlikte güncellenir.',
  'nkAdimlar' => [
    'Bakım **mesajını, sebebini, tahmini bitişi** ve ilerlemeyi girin; **Kaydet** ile oyun ve siteye iletin.',
    '**Bakımı Başlat** ile hemen açın ya da **Zamanla** ile geri sayım başlatın (her dakika oyuna duyuru geçer, süre dolunca otomatik açılır).',
    'GM hesapları ve **beyaz listedeki** hesap/IP\'ler bakımda içeride kalır; diğer oyuncular düşürülür, yeni giriş engellenir.',
    'İş bitince **Bakımı Bitir** ile girişi açın.',
  ],
  'nkIpucu'   => 'Oyuncu sitesi bakım ekranı panelden girdiğiniz bilgileri canlı gösterir.',
])?>

  <?php if (!$apiOk): ?>
  <div class="alert alert-warning mb-3">Oyun sunucusu kontrol API'sine ulaşılamadı: <?=esc($state['api_error'] ?? '')?> — gösterilen durum panel kaydıdır.</div>
  <?php endif; ?>

  <div id="bkStatus" class="bk-status <?= $aktif ? 'on' : ($planli ? 'plan' : 'off') ?>">
    <span class="bk-dot"></span>
    <div>
      <div class="bk-big" id="bkBig"><?= $aktif ? 'BAKIM AÇIK' : ($planli ? 'BAKIM PLANLANDI' : 'Bakım kapalı — sunucu açık') ?></div>
      <div class="bk-sub" id="bkSub"><?= $aktif ? 'Yetkisiz oyuncular giriş yapamaz.' : ($planli ? 'Geri sayım bitince otomatik başlayacak.' : 'Oyuncular normal giriş yapabilir.') ?></div>
    </div>
    <div class="bk-count" id="bkCount" <?= $planli ? '' : 'style="display:none"' ?>></div>
  </div>

  <div class="bk-grid">
    <div>
      <div class="bk-card">
        <div class="bk-head"><h3>Bakım Bilgileri</h3></div>
        <div class="bk-body">
          <form id="bkForm" onsubmit="return false">
            <div class="mb-3">
              <label class="form-label">Bakım mesajı <span class="text-muted">(oyun içi duyuru ve giriş engeli)</span></label>
              <input type="text" class="form-control" name="mesaj" maxlength="200" value="<?=esc($bakim['mesaj'] ?? '')?>" placeholder="Sunucu bakımda, kısa süre sonra açılacak." <?=$canEdit?'':'readonly'?>>
            </div>
            <div class="mb-3">
              <label class="form-label">Bakım sebebi <span class="text-muted">(sitede gösterilir)</span></label>
              <input type="text" class="form-control" name="sebep" maxlength="250" value="<?=esc($bakim['sebep'] ?? '')?>" placeholder="Örn. Yeni sezon güncellemesi ve hata düzeltmeleri" <?=$canEdit?'':'readonly'?>>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Tahmini bitiş saati</label>
                <input type="datetime-local" class="form-control" name="bitis" value="<?=esc($bitisVal)?>" <?=$canEdit?'':'readonly'?>>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">İlerleme durumu: <b id="bkIlerTxt"><?=$ilerleme?></b>%</label>
                <input type="range" class="form-range" name="ilerleme" id="bkIler" min="0" max="100" step="5" value="<?=$ilerleme?>" <?=$canEdit?'':'disabled'?>>
                <label class="form-check mt-1">
                  <input type="checkbox" class="form-check-input" name="ilerleme_oto" value="1" <?= (int)($bakim['ilerleme_oto'] ?? 1) === 1 ? 'checked' : '' ?> <?=$canEdit?'':'disabled'?>>
                  <span class="form-check-label small">Sayaca göre otomatik ilerle <span class="text-muted">(bakım başlangıcından tahmini bitişe)</span></span>
                </label>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Discord bağlantısı</label>
                <input type="url" class="form-control" name="discord" value="<?=esc($bakim['discord_link'] ?? '')?>" placeholder="https://discord.gg/..." <?=$canEdit?'':'readonly'?>>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Sosyal medya bağlantısı</label>
                <input type="url" class="form-control" name="sosyal" value="<?=esc($bakim['sosyal_link'] ?? '')?>" placeholder="https://instagram.com/..." <?=$canEdit?'':'readonly'?>>
              </div>
            </div>
            <label class="form-check mb-3">
              <input type="checkbox" class="form-check-input" name="auth_kilit" value="1" <?= !empty($bakim['auth_kilit']) ? 'checked' : '' ?> <?=$canEdit?'':'disabled'?>>
              <span class="form-check-label">Ek güvenlik: bakımda <b>auth sürecini de durdur</b> <span class="text-muted">(GM dahil kimse giremez; yalnızca oyun yaması kurulu değilse gerekir)</span></span>
            </label>
            <?php if ($canEdit): ?>
            <button type="button" class="btn btn-primary" id="bkKaydet">Kaydet</button>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>

    <div>
      <?php if ($canEdit): ?>
      <div class="bk-card">
        <div class="bk-head"><h3>Bakım Kontrolü</h3></div>
        <div class="bk-body">
          <div class="d-flex gap-2 mb-3 flex-wrap">
            <button type="button" class="btn btn-danger" id="bkAc">Bakımı Başlat</button>
            <button type="button" class="btn btn-success" id="bkKapat">Bakımı Bitir</button>
          </div>
          <hr class="my-3">
          <label class="form-label">Geri sayımla otomatik bakım</label>
          <div class="input-group mb-2">
            <select class="form-select" id="bkDk">
              <?php foreach ([1,5,10,15,30,60,120] as $m): ?>
              <option value="<?=$m?>" <?=$m===10?'selected':''?>><?=$m?> dakika içinde</option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-warning" id="bkPlanla">Zamanla</button>
            <button type="button" class="btn btn-outline-secondary" id="bkIptal">Planı İptal Et</button>
          </div>
          <div class="text-muted small">Her dakika oyuna duyuru geçer (son dakikada 30/10/5…1 sn). Süre dolunca bakım açılır, GM dışındaki oyuncular güvenle düşürülür. Panel kapalı olsa da sunucu zamanlayıcısı çalışır.</div>
        </div>
      </div>
      <?php endif; ?>

      <div class="bk-card">
        <div class="bk-head"><h3>GM / Test Beyaz Listesi</h3><span class="text-muted small"><?= (int)($gmSayisi ?? 0) ?> GM hesabı otomatik içeride</span></div>
        <div class="bk-body">
          <?php if ($canEdit): ?>
          <div class="row g-2 mb-3">
            <div class="col-4"><select id="wlTip" class="form-select"><option value="hesap">Hesap</option><option value="ip">IP</option></select></div>
            <div class="col-8"><input type="text" id="wlDeger" class="form-control" placeholder="hesap adı veya IP" maxlength="45"></div>
            <div class="col-8"><input type="text" id="wlNot" class="form-control" placeholder="Açıklama (isteğe bağlı)" maxlength="100"></div>
            <div class="col-4"><button type="button" class="btn btn-outline-primary w-100" id="wlEkle">Ekle</button></div>
          </div>
          <?php endif; ?>
          <table class="table table-sm bk-wl mb-0">
            <thead><tr><th>Tür</th><th>Değer</th><th>Açıklama</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($whitelist as $w): ?>
              <tr>
                <td><?= $w['tip']==='ip' ? 'IP' : 'Hesap' ?></td>
                <td class="bk-mono"><?=esc($w['deger'])?></td>
                <td><?=esc($w['aciklama'])?></td>
                <td class="text-end"><?php if ($canEdit): ?><button type="button" class="btn btn-sm btn-outline-danger wl-sil" data-id="<?=(int)$w['id']?>">Sil</button><?php endif; ?></td>
              </tr>
            <?php endforeach; if (!$whitelist): ?>
              <tr><td colspan="4" class="text-muted">Henüz ek kayıt yok (GM hesapları zaten serbest).</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
          <div class="text-muted small mt-2">Beyaz listedeki hesap/IP bakımda oyuna girebilir; IP'ler oyuncu sitesi bakım ekranını da atlar.</div>
        </div>
      </div>

      <div class="bk-card">
        <div class="bk-head"><h3>Oyuncu Sitesi Entegrasyonu</h3></div>
        <div class="bk-body small">
          <div class="mb-2">Durum adresi (herkese açık JSON):<div class="bk-mono"><?=esc($pubUrl)?></div></div>
          <div class="mb-2">Site anahtarı (guard için):<div class="bk-mono"><?=esc($siteKey ?? '')?></div></div>
          <div class="text-muted">Site dosyaları: <code>site_bakim/bakim.php</code> ve <code>bakim_guard.php</code> (kurulum için <code>OKU.txt</code>). Panel ayrıca site <code>settings</code> tablosuna <code>bakim_*</code> anahtarlarını yazar.</div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  var CSRF_NAME='<?=csrf_token()?>', CSRF_HASH='<?=csrf_hash()?>';
  var BASE='<?=base_url('Bakim')?>';
  var left=<?= (int)$planKalan ?>, tickStart=Date.now(), planAktif=<?= $planli ? 'true' : 'false' ?>;
  function popup(ok,msg,cb){ if(window.Swal){Swal.fire({icon:ok?'success':'error',title:ok?'Tamam':'Hata',html:msg||''}).then(function(){cb&&cb();});return;} alert((msg||'').replace(/<[^>]+>/g,'')); cb&&cb(); }
  function form(){ var o={}; jQuery('#bkForm').serializeArray().forEach(function(x){o[x.name]=x.value;}); if(!jQuery('[name=auth_kilit]').is(':checked')) o.auth_kilit=0; if(!jQuery('[name=ilerleme_oto]').is(':checked')) o.ilerleme_oto=0; return o; }
  function post(path,data,reload){
    data=data||{}; data[CSRF_NAME]=CSRF_HASH;
    jQuery.ajax({url:BASE+'/'+path,type:'POST',data:data,dataType:'json'}).done(function(res){
      if(!res||!res.success){popup(false,(res&&res.error)||'Hata',function(){ if(res&&res.state) location.reload(); });return;}
      popup(true,res.success,function(){ if(reload!==false) location.reload(); });
    }).fail(function(){popup(false,'İstek başarısız (oturum süresi dolmuş olabilir, sayfayı yenileyin).');});
  }
  function fmt(s){ var m=Math.floor(s/60), r=s%60; return (m<10?'0':'')+m+':'+(r<10?'0':'')+r; }
  function render(st){
    var box=document.getElementById('bkStatus'), c=document.getElementById('bkCount');
    var aktif=+st.aktif===1, kalan=+st.plan_kalan||0, planli=!aktif&&kalan>0;
    box.className='bk-status '+(aktif?'on':(planli?'plan':'off'));
    document.getElementById('bkBig').textContent=aktif?'BAKIM AÇIK':(planli?'BAKIM PLANLANDI':'Bakım kapalı — sunucu açık');
    document.getElementById('bkSub').textContent=aktif?'Yetkisiz oyuncular giriş yapamaz.':(planli?'Geri sayım bitince otomatik başlayacak.':'Oyuncular normal giriş yapabilir.');
    left=kalan; tickStart=Date.now(); planAktif=planli; c.style.display=planli?'':'none'; if(planli) c.textContent=fmt(left);
  }
  function poll(){ jQuery.getJSON(BASE+'/Durum').done(function(r){ if(r&&r.state) render(r.state); }); }
  function boot(){ if(!window.jQuery){setTimeout(boot,80);return;}
    jQuery('#bkIler').on('input',function(){ jQuery('#bkIlerTxt').text(this.value); });
    jQuery('#bkKaydet').on('click',function(){ post('Ayarla',form()); });
    jQuery('#bkAc').on('click',function(){ if(confirm('Bakım HEMEN açılsın mı? GM dışındaki oyuncular oyundan düşürülecek.')){ post('Ac',form()); } });
    jQuery('#bkKapat').on('click',function(){ post('Kapat',{}); });
    jQuery('#bkPlanla').on('click',function(){ var d=form(); d.dakika=jQuery('#bkDk').val(); post('Planla',d); });
    jQuery('#bkIptal').on('click',function(){ post('Iptal',{}); });
    jQuery('#wlEkle').on('click',function(){ post('BeyazEkle',{tip:jQuery('#wlTip').val(),deger:jQuery('#wlDeger').val(),aciklama:jQuery('#wlNot').val()}); });
    jQuery('.wl-sil').on('click',function(){ if(confirm('Listeden çıkarılsın mı?')) post('BeyazSil',{id:jQuery(this).data('id')}); });
    setInterval(function(){ if(planAktif){ var l=Math.max(0,left-Math.floor((Date.now()-tickStart)/1000)); document.getElementById('bkCount').textContent=fmt(l); if(l===0) setTimeout(poll,1500); } },500);
    setInterval(poll,5000);
  } boot();
})();
</script>
<?=view('Static/Footer')?>
