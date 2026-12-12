<?=view('Static/Header')?>
<?=view('partials/t2_ortak')?>
<?=view('partials/t3_ortak')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Oyun İşlemleri</div>
    <h1 class="page-title">Metin Yönetimi</h1>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'metin_yonetimi',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Metin taşlarının genel düşme şansını, +0…+4 dağılımını ve metinlerden düşecek taşları belirleyin.',
  'nkAdimlar' => [
    '**Genel düşme şansı** metin başına her taş için toplam şanstır (Mob Drop sayfasındaki şans birimiyle aynı).',
    'Tablodan +0 / +1 / +2 / +3 / +4 taşın **düşme oranını (%)** girin; toplam %100 olmalıdır. Sağdaki sütunda her satırın gerçek şansı görünür.',
    'Sağ taraftaki listeden **düşecek taşları ikonlarına tıklayarak ekleyin**, ×  ile çıkarın.',
    '**Kaydet** yalnız panele yazar; **Oyuna Uygula** seçili metinlerin taş düşmelerini yeniden yazar (öncesinde otomatik yedek alınır).',
  ],
  'nkIpucu'   => 'Uygulama sırasında metinlerin yalnız taş (METIN_NORMAL) satırları değişir, diğer ödülleri korunur. Hata olursa "Son Uygulamayı Geri Al" düğmesi önceki taş satırlarını yükler. Değişiklik drop yenileme bayrağıyla oyuna rebootsuz yansır.',
])?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="t2-kart" style="border-top:3px solid #7c3aed">
        <div class="t2-bas"><h3>Düşme Oranları</h3><span class="badge bg-blue-lt" id="mOzet"></span></div>
        <div class="t2-ic">
          <div class="row g-2 mb-3 align-items-end">
            <div class="col-sm-6"><label class="form-label">Genel düşme şansı</label><input type="number" step="0.0001" min="0" class="form-control" id="mSans"></div>
            <div class="col-sm-6 text-muted small">Her metin için, her seçili taşın toplam şansı. Kademe oranları bu değeri paylaştırır.</div>
          </div>
          <div class="table-responsive"><table class="table t2-tablo table-vcenter mb-0">
            <thead><tr><th>Kademe</th><th style="width:170px">Dağılım (%)</th><th>Gerçek şans</th></tr></thead>
            <tbody id="mTablo"></tbody>
            <tfoot><tr><th>Toplam</th><th id="mToplam"></th><th></th></tr></tfoot>
          </table></div>
        </div>
      </div>
      <div class="t2-kart">
        <div class="t2-bas"><h3>Uygulanacak Metinler</h3><span class="badge bg-blue-lt" id="mMetinSay"></span>
          <button class="btn btn-sm btn-outline-secondary" id="mHepsi">Tümünü seç / bırak</button></div>
        <div class="t2-ic"><div id="mMetinler" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:.2rem .8rem;max-height:240px;overflow:auto"></div></div>
      </div>
      <?php if ($canEdit): ?>
      <div class="d-flex gap-2 flex-wrap mb-3">
        <button class="btn btn-primary" id="mKaydet">Kaydet</button>
        <button class="btn btn-success" id="mUygula">Oyuna Uygula</button>
        <button class="btn btn-outline-danger" id="mGeri">Son Uygulamayı Geri Al</button>
      </div>
      <?php endif; ?>
    </div>
    <div class="col-lg-5">
      <div class="t2-kart" style="border-top:3px solid #059669">
        <div class="t2-bas"><h3>Metinlerden Düşecek Taşlar</h3><span class="badge bg-blue-lt" id="mTasSay"></span></div>
        <div class="t2-ic">
          <div id="mSecili" class="mb-3"></div>
          <?php if ($canEdit): ?>
          <div class="form-label">Taş ekle (+0 taşlar)</div>
          <div id="mAday"></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
T2.hazir(function(){
  var $=jQuery, CAN=<?=$canEdit ? 'true' : 'false'?>, B='<?=base_url('MetinYonetimi')?>/', D=null, TAS=[], METIN={};
  var ETK=['+0','+1','+2','+3','+4'];
  function hesapla(){
    var s=parseFloat($('#mSans').val())||0, t=0, h='';
    $('.m-g').each(function(i){ var g=parseFloat(this.value)||0; t+=g; $('.m-gs').eq(i).text((s*g/100).toFixed(4)); });
    $('#mToplam').html('%'+(Math.round(t*100)/100)+(Math.abs(t-100)<0.01?' <span class="badge bg-green-lt">tamam</span>':' <span class="badge bg-red-lt">%100 olmalı</span>'));
  }
  function ciz(){
    var h=''; for(var i=0;i<5;i++) h+='<tr><td><strong>'+ETK[i]+' taş</strong></td><td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm m-g" value="'+D.ayar.dagilim[i]+'"'+(CAN?'':' disabled')+'></td><td class="t2-mono m-gs"></td></tr>';
    $('#mTablo').html(h); $('#mSans').val(D.ayar.sans).prop('disabled',!CAN); hesapla();
    var s=''; TAS.forEach(function(x){ s+='<span class="t3-slot"><img src="'+T2.esc(x.ikon)+'" onerror="this.style.visibility=\'hidden\'"><span><b>'+x.vnum+'</b><br>'+T2.esc(x.ad)+'</span>'+(CAN?'<button data-v="'+x.vnum+'" class="m-cik" title="Çıkar">×</button>':'')+'</span>'; });
    $('#mSecili').html(s||'<span class="text-muted">Henüz taş eklenmedi</span>'); $('#mTasSay').text(TAS.length+' taş');
    var a=''; D.aday.forEach(function(x){ var on=TAS.some(function(t){return t.vnum===x.vnum;}); a+='<div class="t3-tas'+(on?' sec':'')+'" data-v="'+x.vnum+'" title="'+T2.esc(x.ad)+'"><img src="'+T2.esc(x.ikon)+'" onerror="this.style.visibility=\'hidden\'"><span>'+T2.esc(x.ad.replace(/\+0$/,''))+'</span></div>'; });
    $('#mAday').html(a);
    var m=''; D.metinler.forEach(function(x){ m+='<label class="form-check"><input type="checkbox" class="form-check-input m-met" value="'+x.vnum+'" checked><span class="form-check-label">'+x.vnum+' · '+T2.esc(x.ad)+'</span></label>'; });
    $('#mMetinler').html(m); $('#mMetinSay').text(D.metinler.length+' metin'); $('#mOzet').text('Oyunda mevcut taş satırı: '+D.mevcut_satir);
  }
  function yukle(){ T2.get(B+'Veri',{},function(e,r){ if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; } D=r; TAS=r.secili.slice(); ciz(); }); }
  yukle();
  $(document).on('input','#mSans,.m-g',hesapla);
  $(document).on('click','.t3-tas:not(.sec)',function(){ var v=+$(this).data('v'); TAS.push(D.aday.filter(function(x){return x.vnum===v;})[0]); ciz(); });
  $(document).on('click','.m-cik',function(){ var v=+$(this).data('v'); TAS=TAS.filter(function(x){return x.vnum!==v;}); ciz(); });
  $('#mHepsi').on('click',function(){ var k=$('.m-met:checked').length===$('.m-met').length; $('.m-met').prop('checked',!k); });
  function veri(){ var o={sans:$('#mSans').val(),tas:TAS.map(function(x){return x.vnum;})}; $('.m-g').each(function(i){ o['g'+i]=this.value; }); return o; }
  $('#mKaydet').on('click',function(){ T2.post(B+'Kaydet',veri(),function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); }); });
  $('#mUygula').on('click',function(){
    var m=$('.m-met:checked').map(function(){return this.value;}).get(); if(!m.length){ T2.bildir(false,'Metin seçilmedi'); return; }
    if(!confirm(m.length+' metin için taş düşmeleri oyuna yazılacak (önce otomatik yedek alınır). Devam edilsin mi?')) return;
    var o=veri(); T2.post(B+'Kaydet',o,function(e,r){ if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; }
      T2.post(B+'Uygula',{metin:m},function(e2,r2){ T2.bildir(!e2&&r2.ok,e2||r2.mesaj); yukle(); }); });
  });
  $('#mGeri').on('click',function(){ if(!confirm('Son uygulamadan önceki taş satırları geri yüklensin mi?')) return; T2.post(B+'GeriAl',{},function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); yukle(); }); });
});
</script>
<?=view('Static/Footer')?>
