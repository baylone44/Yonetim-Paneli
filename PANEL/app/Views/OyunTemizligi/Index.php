<?=view('Static/Header')?>
<?=view('partials/t2_ortak')?>
<style>
  @keyframes wpBlink{0%,100%{opacity:1;box-shadow:0 0 0 0 rgba(214,57,57,.55);background:#fdeaea}50%{opacity:.35;box-shadow:0 0 0 8px rgba(214,57,57,0);background:#f5b5b5}}
  .wp-warn{display:inline-flex;align-items:center;gap:.6rem;font-size:1.15rem;font-weight:800;letter-spacing:.02em;padding:.85rem 1.4rem;border-radius:12px}
  .wp-blink{animation:wpBlink 1.1s ease-in-out infinite;color:#b02a2a!important;border:1px solid #d63939}
  @media(prefers-reduced-motion:reduce){.wp-blink{animation:none}}
  .wp-bk{display:flex;gap:.8rem;align-items:center;padding:.65rem .75rem;margin-bottom:.55rem;border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:12px;transition:.15s}
  .wp-bk:hover{border-color:#206bc4;transform:translateY(-1px);box-shadow:0 4px 12px rgba(32,107,196,.12)}
  .wp-bk.en-yeni{border-color:rgba(47,179,68,.55);background:rgba(47,179,68,.05)}
  .wp-bk-ic{flex:0 0 42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:rgba(32,107,196,.12);color:#206bc4}
  .wp-bk.en-yeni .wp-bk-ic{background:rgba(47,179,68,.15);color:#2fb344}
  .wp-bk-m{min-width:0;flex:1}.wp-bk-ad{font-weight:600;font-size:.84rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .wp-bk-alt{display:flex;gap:.9rem;flex-wrap:wrap;font-size:.76rem;color:#6c757d;margin-top:.1rem}
  .wp-steps{display:flex;gap:.75rem;margin-bottom:1rem;flex-wrap:wrap}
  .wp-step{flex:1 1 180px;display:flex;align-items:center;gap:.7rem;padding:.7rem .9rem;border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:12px;background:var(--tblr-bg-surface,#fff);opacity:.6;transition:.2s}
  .wp-step .wp-n{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;background:#e9ecef;color:#495057;flex:0 0 auto}
  .wp-step b{display:block;font-size:.9rem;line-height:1.1}.wp-step small{color:#6c757d}
  .wp-step.on{opacity:1;border-color:#206bc4;box-shadow:0 0 0 3px rgba(32,107,196,.12)}
  .wp-step.on .wp-n{background:#206bc4;color:#fff}
  .wp-step.done{opacity:1}.wp-step.done .wp-n{background:#2fb344;color:#fff}
  .wp-card{border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:14px;background:var(--tblr-bg-surface,#fff);margin-bottom:1rem;overflow:hidden}
  .wp-card>.wp-h{display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.85rem 1.1rem;border-bottom:1px solid var(--tblr-border-color,#e6e7e9)}
  .wp-card>.wp-h h3{margin:0;font-size:1rem;font-weight:700}
  .wp-card>.wp-b{padding:1.1rem}
  .wp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:.75rem}
  .wp-tile{position:relative;display:block;cursor:pointer;margin:0;min-width:0}
  .wp-tile input{display:none!important}
  .wp-tile .wp-t{display:block;box-sizing:border-box;height:100%;min-height:76px;padding:.8rem .9rem .8rem 2.6rem;border:1.5px solid var(--tblr-border-color,#dfe3e8);border-radius:12px;transition:.15s;position:relative}
  .wp-tile .wp-t:before{content:"";position:absolute;left:.85rem;top:.95rem;width:18px;height:18px;border-radius:5px;border:2px solid #aab4c0;background:#fff;transition:.15s}
  .wp-tile .wp-t:after{content:"";position:absolute;left:1.18rem;top:1.04rem;width:5px;height:10px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg) scale(0);transition:.15s}
  .wp-tile input:checked+.wp-t{border-color:#d63939;background:rgba(214,57,57,.06)}
  .wp-tile input:checked+.wp-t:before{background:#d63939;border-color:#d63939}
  .wp-tile input:checked+.wp-t:after{transform:rotate(45deg) scale(1)}
  .wp-tile:hover .wp-t{border-color:#d63939}
  .wp-tile strong{display:block;font-size:.92rem}.wp-tile span.wp-d{display:block;font-size:.8rem;color:#6c757d;margin-top:.15rem;line-height:1.35}
  .wp-gm{display:flex;gap:.8rem;align-items:flex-start;margin-top:1rem;padding:.85rem 1rem;border-radius:12px;background:rgba(47,179,68,.08);border:1px solid rgba(47,179,68,.35)}
  .wp-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem;margin-bottom:1rem}
  .wp-stat{padding:.7rem .9rem;border-radius:12px;background:var(--tblr-bg-surface-secondary,#f6f8fb);text-align:center}
  .wp-stat b{display:block;font-size:1.35rem;line-height:1.2}.wp-stat small{color:#6c757d;text-transform:uppercase;letter-spacing:.04em;font-size:.68rem}
  .wp-grp{border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:12px;margin-bottom:.6rem;overflow:hidden}
  .wp-grp>.wp-gh{display:flex;justify-content:space-between;gap:.5rem;padding:.55rem .85rem;background:var(--tblr-bg-surface-secondary,#f6f8fb);font-weight:600;font-size:.9rem}
  .wp-row{display:flex;align-items:center;gap:.7rem;padding:.4rem .85rem;font-size:.84rem;border-top:1px solid var(--tblr-border-color,#eef0f3)}
  .wp-row code{flex:0 0 38%;min-width:0;overflow:hidden;text-overflow:ellipsis}
  .wp-bar{flex:1;height:6px;border-radius:99px;background:#eef0f3;overflow:hidden}.wp-bar i{display:block;height:100%;background:#d63939;border-radius:99px}
  .wp-num{flex:0 0 90px;text-align:right;font-variant-numeric:tabular-nums}
  .wp-empty{text-align:center;color:#6c757d;padding:1.6rem 1rem}
  .wp-chip{display:inline-flex;gap:.35rem;align-items:center;padding:.3rem .65rem;margin:0 .35rem .45rem 0;border-radius:99px;background:rgba(47,179,68,.1);color:#237a35;font-size:.8rem;font-weight:600}
  .wp-danger{border:1.5px solid rgba(214,57,57,.45)}
  .wp-danger>.wp-h{background:rgba(214,57,57,.07);color:#b02a2a}
  .wp-list .wp-li{display:flex;justify-content:space-between;gap:.6rem;padding:.45rem 0;border-bottom:1px dashed var(--tblr-border-color,#e6e7e9);font-size:.82rem}
  .wp-list .wp-li:last-child{border-bottom:0}.wp-li small{color:#6c757d}
  .wp-alert{padding:.7rem .9rem;border-radius:10px;font-size:.88rem;margin-bottom:.8rem;border:1px solid}
  .wp-alert.bilgi{background:#eef6fb;border-color:#b9d7ea;color:#1d4f73}
  .wp-alert.ok{background:#e6f6ec;border-color:#86d3a3;color:#166534}
  .wp-alert.uyari{background:#fff6e0;border-color:#f0c36b;color:#8a5a00}
  .wp-alert.tehlike{background:#fdeaea;border-color:#f0a3a3;color:#9b1c1c}
  .wp-srv{padding:.8rem;border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:12px;margin-bottom:.9rem}
  .wp-srv-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:.55rem}
  .wp-log{margin-top:.6rem;max-height:150px;overflow:auto;padding:.5rem .6rem;border-radius:8px;background:#0f1722;color:#cfe3f5;font:12px/1.5 ui-monospace,Consolas,monospace}
  .wp-log .bad{color:#ff8b8b}
  body.theme-dark .wp-step,body.theme-dark .wp-card{background:#111a26;border-color:#1f2a37}
  body.theme-dark .wp-tile .wp-t:before{background:#0f1722}
  body.theme-dark .wp-stat,body.theme-dark .wp-grp>.wp-gh{background:#0f1722}
  body.theme-dark .wp-bar{background:#1f2a37}
  @media(max-width:576px){.wp-stats{grid-template-columns:1fr}}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Sunucu</div>
        <h1 class="page-title">Oyun Temizliği (Wipe)</h1>
      </div>
      <div class="col-auto"><span class="badge bg-red-lt wp-blink wp-warn"><svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4"/><path d="M12 17.5v.01"/></svg>GERİ ALINAMAZ İŞLEM — ÖNCE OTOMATİK YEDEK ALINIR</span></div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'oyun_temizligi',
  'nkDurum'   => 'reboot',
  'nkOzet'    => 'Kanallar kapalıyken seçtiğiniz oyun verilerini yedek alarak temizler.',
  'nkAdimlar' => [
    'Önce **sunucuyu durdurun** (tüm kanallar ve db çekirdeği kapalı olmalı).',
    'Silinecek kategorileri seçip **Önizle**ye basın; tablo ve satır sayıları listelenir.',
    '**Yalnız Yedek Al** ile isteğe bağlı olarak önceden yedekleyin (temizlik sırasında yedek zaten otomatik alınır).',
    'Onay kutusuna elle **TEMIZLE** yazıp **Yedekle ve Temizle**ye basın; yedek başarısızsa temizlik yapılmaz.',
    'İşlem bitince sunucuyu yeniden başlatın.',
  ],
  'nkIpucu'   => 'MAC/HWID banları, global rank, oyun tanımları ve panel ayarları asla silinmez. Yedekler writable/yedek_wipe klasörüne yazılır.',
])?>

  <div class="wp-steps">
    <div class="wp-step on" id="wpS1"><span class="wp-n">1</span><span><b>Veri seç</b><small>Neyin silineceğini belirleyin</small></span></div>
    <div class="wp-step" id="wpS2"><span class="wp-n">2</span><span><b>Önizle</b><small>Etkilenecek satırları görün</small></span></div>
    <div class="wp-step" id="wpS3"><span class="wp-n">3</span><span><b>Onayla</b><small>Yedekle ve temizle</small></span></div>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="wp-card">
        <div class="wp-h"><h3>1 · Silinecek veriler <span class="badge bg-red-lt ms-1" id="wSecSay"></span></h3>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="wTumu">Tümünü seç / kaldır</button></div>
        <div class="wp-b">
          <div class="wp-grid">
            <?php foreach ($kategoriler as $k => $c): ?>
              <label class="wp-tile">
                <input class="w-kat" type="checkbox" value="<?=esc($k)?>" checked>
                <span class="wp-t"><strong><?=esc($c[0])?></strong><span class="wp-d"><?=esc($c[1])?></span></span>
              </label>
            <?php endforeach; ?>
          </div>
          <label class="wp-gm">
            <input class="form-check-input mt-1" type="checkbox" id="wGm" checked>
            <span><strong>GM hesaplarını koru</strong><br><span class="text-muted small"><code>common.gmlist</code>'teki hesaplar silinmez (karakterleri yine silinir).</span></span>
          </label>
          <button type="button" class="btn btn-primary mt-3" id="wOnizle">Önizle →</button>
        </div>
      </div>

      <div class="wp-card" id="wPlanKart" style="display:none">
        <div class="wp-h"><h3>2 · Temizlik planı</h3></div>
        <div class="wp-b" id="wPlan"></div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="wp-card wp-danger">
        <div class="wp-h"><h3>3 · Çalıştır</h3></div>
        <div class="wp-b">
          <div class="wp-srv">
            <div class="wp-srv-h"><b>Sunucu</b><span id="wSrvDurum" class="text-muted small">Önizleyince durum okunur</span></div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-danger btn-lg flex-fill" id="wSrvDur">■ Sunucuyu durdur</button>
              <button type="button" class="btn btn-outline-success btn-lg flex-fill" id="wSrvBasla">▶ Sunucuyu başlat</button>
            </div>
            <div id="wSrvLog" class="wp-log" style="display:none"></div>
          </div>
          <div id="wKanal" class="wp-alert bilgi">Kanal durumu için <strong>Önizle</strong>ye basın.</div>
          <label class="form-check d-flex gap-2 mb-3" id="wKanalOnayKutu" style="display:none!important">
            <input type="checkbox" class="form-check-input" id="wKanalOnay"><span class="small">Kanalların kapalı olduğunu doğruluyorum (durum okunamadı)</span>
          </label>
          <label class="form-label">Onay için <code>TEMIZLE</code> yazın</label>
          <input type="text" class="form-control form-control-lg mb-3" id="wOnay" autocomplete="off" placeholder="TEMIZLE">
          <div class="d-grid gap-2">
            <button type="button" class="btn btn-danger btn-lg" id="wCalistir" disabled>Yedekle ve Temizle</button>
            <button type="button" class="btn btn-outline-primary" id="wYedek">Yalnız Yedek Al</button>
          </div>
          <div id="wSonuc" class="mt-3"></div>
        </div>
      </div>

      <div class="wp-card">
        <div class="wp-h"><h3>Korunan veriler</h3><span class="badge bg-green-lt">Asla silinmez</span></div>
        <div class="wp-b">
          <?php foreach ($korunanlar as $k): ?><span class="wp-chip" title="<?=esc($k[1])?>">✓ <?=esc($k[0])?></span><?php endforeach; ?>
          <div class="text-muted small mt-1">Üzerine gelince ayrıntı görünür.</div>
        </div>
      </div>

      <div class="wp-card">
        <div class="wp-h"><h3>Sunucu yedek dosyaları</h3><span class="badge bg-azure-lt"><?=count($yedekler)?> dosya</span></div>
        <div class="wp-b">
          <?php if (!$yedekler): ?>
            <div class="wp-empty"><svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg><div class="mt-2">Henüz yedek yok</div><small>Temizlikten önce otomatik oluşturulur</small></div>
          <?php else: $mx = max(array_column($yedekler, 'boyut')) ?: 1; ?>
            <?php foreach ($yedekler as $i => $y): ?>
              <div class="wp-bk<?=$i === 0 ? ' en-yeni' : ''?>">
                <div class="wp-bk-ic"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg></div>
                <div class="wp-bk-m">
                  <div class="wp-bk-ad" title="<?=esc($y['ad'])?>"><?=esc($y['ad'])?><?php if ($i === 0): ?> <span class="badge bg-green-lt ms-1">En yeni</span><?php endif; ?></div>
                  <div class="wp-bk-alt"><span>🕒 <?=esc($y['tarih'])?></span><span>💾 <?=number_format($y['boyut'] / 1048576, 2, ',', '.')?> MB</span></div>
                  <div class="wp-bar mt-1"><i style="width:<?=max(4, (int) round($y['boyut'] / $mx * 100))?>%;background:#206bc4"></i></div>
                </div>
              </div>
            <?php endforeach; ?>
            <div class="text-muted small mt-2">Konum: <code>writable/yedek_wipe</code> · en yeni 8 yedek gösterilir</div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($gecmis): ?>
      <div class="wp-card">
        <div class="wp-h"><h3>Temizlik geçmişi</h3></div>
        <div class="wp-b wp-list">
          <?php foreach ($gecmis as $g): ?>
            <div class="wp-li"><span><strong><?=esc($g->kullanici)?></strong><br><small><?=esc($g->ozet)?></small></span><small class="text-nowrap"><?=esc($g->tarih)?></small></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
T2.hazir(function(){
  var $=jQuery, U={onizle:'<?=base_url('OyunTemizligi/Onizle')?>',yedek:'<?=base_url('OyunTemizligi/Yedek')?>',calistir:'<?=base_url('OyunTemizligi/Calistir')?>'};
  var hazir=false, kanalDurum='';
  function adim(n){ $('.wp-step').each(function(i){ $(this).toggleClass('on', i+1===n).toggleClass('done', i+1<n); }); }
  function veri(){ return {secili:$('.w-kat:checked').map(function(){return this.value;}).get(), gm_koru:$('#wGm').is(':checked')?1:0}; }
  function sayac(){ $('#wSecSay').text($('.w-kat:checked').length+' / '+$('.w-kat').length+' seçili'); }
  function kontrol(){
    var ok = hazir && $('#wOnay').val()==='TEMIZLE' && kanalDurum!=='acik';
    $('#wCalistir').prop('disabled', !ok);
    if (hazir) adim(ok ? 3 : 3);
  }
  function sifirla(){ hazir=false; $('#wPlanKart').hide(); adim(1); kontrol(); }
  sayac();

  /* ---- sunucu durdur / başlat (Anasayfa komuta merkezi uçlarını kullanır) ---- */
  var SU={komut:'<?=base_url('Anasayfa/Komut')?>',durum:'<?=base_url('Anasayfa/Sunucu')?>'}, srvBeklet=false;
  function logYaz(is){
    var h=''; ((is&&is.log)||[]).forEach(function(l){ h+='<div class="'+(l.ok===false?'bad':'')+'">'+T2.esc(l.msg)+'</div>'; });
    var el=$('#wSrvLog').show().html(h||'<div>İşlem başlatıldı…</div>'); el.scrollTop(el[0].scrollHeight);
  }
  function srvKilit(k){ $('#wSrvDur,#wSrvBasla').prop('disabled',k); }
  function izle(baslik){
    srvBeklet=true; srvKilit(true); $('#wSrvDurum').text(baslik+' sürüyor…');
    (function tur(){
      $.getJSON(SU.durum).done(function(r){
        var is=r&&r.is; logYaz(is);
        if(is&&is.state==='running'){ setTimeout(tur,2000); return; }
        srvBeklet=false; srvKilit(false);
        var basarili=!is||is.state==='done';
        $('#wSrvDurum').text(basarili?baslik+' tamamlandı':baslik+' hata ile bitti');
        if(hazir||$('#wPlanKart').is(':visible')){ $('#wOnizle').trigger('click'); }
      }).fail(function(){ setTimeout(tur,3000); });
    })();
  }
  function srvKomut(action,baslik,uyari){
    if(srvBeklet) return;
    if(!confirm(uyari)) return;
    srvKilit(true);
    T2.post(SU.komut,{action:action,targets:'all'},function(e,r){
      if(e||!r||!r.ok){ srvKilit(false); T2.bildir(false,e||(r&&(r.error||r.msg))||'Komut gönderilemedi'); return; }
      logYaz(r.job||null); izle(baslik);
    });
  }
  $('#wSrvDur').on('click',function(){ srvKomut('stop','Durdurma','Tüm oyun çekirdekleri (kanallar, auth, db) durdurulacak. Oyundaki oyuncular düşer. Devam edilsin mi?'); });
  $('#wSrvBasla').on('click',function(){ srvKomut('start','Başlatma','Sunucu başlatılsın mı?'); });
  $.getJSON(SU.durum).done(function(r){ if(r&&r.is&&r.is.state==='running'){ izle('İşlem'); } });

  $('#wTumu').on('click',function(){ var h=$('.w-kat:checked').length!==$('.w-kat').length; $('.w-kat').prop('checked',h); sayac(); sifirla(); });
  $('.w-kat,#wGm').on('change',function(){ sayac(); sifirla(); });
  $('#wOnay').on('input',kontrol);
  $('#wOnizle').on('click',function(){
    var d=veri(); if(!d.secili.length){ T2.bildir(false,'En az bir kategori seçin'); return; }
    T2.post(U.onizle,d,function(e,r){
      if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; }
      var top=0, tab=0, maks=1, h='';
      $.each(r.plan,function(k,c){ c.tablolar.forEach(function(t){ if(t.satir>maks) maks=t.satir; }); });
      $.each(r.plan,function(k,c){
        var alt=0; var rows='';
        c.tablolar.forEach(function(t){
          tab++; if(t.satir>0){ top+=t.satir; alt+=t.satir; }
          var w = t.satir>0 ? Math.max(2, Math.round(t.satir/maks*100)) : 0;
          rows+='<div class="wp-row"><code>'+T2.esc(t.tablo)+'</code><div class="wp-bar"><i style="width:'+w+'%"></i></div><span class="wp-num">'+(t.satir<0?'?':t.satir.toLocaleString('tr-TR'))+'</span>'+(t.filtre?'<span class="badge bg-azure-lt">GM hariç</span>':'')+'</div>';
        });
        h+='<div class="wp-grp"><div class="wp-gh"><span>'+T2.esc(c.baslik)+' <span class="text-muted fw-normal small">'+T2.esc(c.aciklama)+'</span></span><span>'+alt.toLocaleString('tr-TR')+' satır</span></div>'+rows+'</div>';
      });
      $('#wPlan').html('<div class="wp-stats"><div class="wp-stat"><b>'+Object.keys(r.plan).length+'</b><small>Kategori</small></div><div class="wp-stat"><b>'+tab+'</b><small>Tablo</small></div><div class="wp-stat"><b style="color:#d63939">'+top.toLocaleString('tr-TR')+'</b><small>Silinecek satır</small></div></div>'+h);
      $('#wPlanKart').show();
      kanalDurum=r.kanal.durum; var cls=r.kanal.durum==='kapali'?'ok':(r.kanal.durum==='acik'?'tehlike':'uyari');
      $('#wKanal').attr('class','wp-alert '+cls).text(r.kanal.mesaj);
      $('#wKanalOnayKutu').attr('style', r.kanal.durum==='bilinmiyor'?'':'display:none!important');
      hazir=true; adim(2); kontrol();
      $('#wOnay').trigger('focus');
    });
  });
  $('#wYedek').on('click',function(){
    var d=veri(); if(!d.secili.length){ T2.bildir(false,'En az bir kategori seçin'); return; }
    var b=$(this).prop('disabled',true).text('Yedekleniyor…');
    T2.post(U.yedek,d,function(e,r){ b.prop('disabled',false).text('Yalnız Yedek Al'); T2.bildir(!e&&r.ok, e||(r.mesaj+(r.dosya?' — '+r.dosya:''))); });
  });
  $('#wCalistir').on('click',function(){
    if(!confirm('Seçili oyun verileri KALICI olarak silinecek. Önce yedek alınır. Devam edilsin mi?')) return;
    var d=veri(); d.onay=$('#wOnay').val(); d.kanal_onay=$('#wKanalOnay').is(':checked')?1:0;
    var b=$(this).prop('disabled',true).text('Çalışıyor…');
    T2.post(U.calistir,d,function(e,r){
      b.text('Yedekle ve Temizle'); kontrol();
      var ok=!e&&r.ok, h='';
      (r&&r.sonuc||[]).forEach(function(s){ h+='<div class="small t2-mono">'+(s.ok?'✔ ':'✘ ')+T2.esc(s.tablo)+(s.hata?' — '+T2.esc(s.hata):'')+'</div>'; });
      $('#wSonuc').html('<div class="wp-alert '+(ok?'ok':'tehlike')+'">'+T2.esc(e||r.mesaj)+'</div>'+h);
      if(ok){ hazir=false; $('#wOnay').val(''); adim(1); kontrol(); }
    });
  });
});
</script>
<?=view('Static/Footer')?>
