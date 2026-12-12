<?=view('Static/Header')?>
<?=view('partials/t2_ortak')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Canavar</div>
    <h1 class="page-title">Boss Duyuru Yönetimi</h1>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'boss_duyuru',
  'nkDurum'   => 'reboot',
  'nkOzet'    => 'Boss doğduğunda ve kesildiğinde oyunda geçecek duyuruları özelleştirin.',
  'nkAdimlar' => [
    'Önce **varsayılan şablonu** düzenleyin; özel şablonu olmayan tüm bosslar bunu kullanır.',
    'Bir boss için farklı metin istiyorsanız satırdaki **Özel şablon**a basın.',
    'Yer tutucular: **{boss}**, **{oyuncu}**, **{harita}**, **{kanal}**. **Önizle** ile örnek çıktıyı görün.',
    '**Sunucuya uygula** boss_notice.txt dosyasını otomatik yazar (eskisi yedeklenir); çekirdek dosyayı açılışta okur, bu yüzden **reboot gerekir**.',
  ],
  'nkIpucu'   => '"Test gönder" düğmesi metni oyuna GERÇEK duyuru olarak atar (başına [TEST] eklenir). Şablonlar panelde anında kaydolur; otomatik duyuru için sunucu tarafının dosyayı okuması gerekir.',
])?>

  <div class="t2-kart">
    <div class="t2-bas"><h3>Varsayılan şablon</h3></div>
    <div class="t2-ic" id="dVarsayilan"></div>
  </div>

  <div class="t2-kart" id="dKart" style="border-top:3px solid #dc2626">
    <div class="t2-bas"><h3>Boss'a özel şablonlar</h3>
      <?php if ($canEdit ?? false): ?><button type="button" class="btn btn-sm btn-success t2-uygula" data-url="<?=base_url('BossDuyuru/Uygula')?>">Sunucuya uygula</button><?php endif; ?></div>
    <div class="t2-ic">
      <div class="t2-arac"><span>Her sayfada <select class="form-select form-select-sm t2-boy"><option>10</option><option>25</option><option>50</option><option>100</option></select> kayıt gösteriliyor</span><span>Ara: <input type="text" class="form-control form-control-sm t2-q"></span></div>
      <div class="table-responsive"><table class="table t2-tablo table-vcenter mb-0"><thead><tr><th>Boss</th><th>Boss Kodu</th><th>Doğma</th><th>Ölüm</th><th style="width:190px">İşlemler</th></tr></thead><tbody class="t2-govde"></tbody></table></div>
      <div class="t2-alt"><span class="t2-bilgi"></span><div class="t2-sayfa"></div></div>
    </div>
  </div>
</div>

<div class="modal modal-blur fade" id="dModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="dBaslik"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body" id="dForm"></div>
</div></div></div>
<script>
T2.hazir(function(){
  var $=jQuery, CAN=<?=$canEdit ? 'true' : 'false'?>, B='<?=base_url('BossDuyuru')?>/', V=null, L=[];
  function form(vnum,ad,s){
    s=s||{dogma_msg:'',olum_msg:'',tip:'notice',dogma_aktif:1,olum_aktif:1};
    return '<input type="hidden" class="d-vnum" value="'+vnum+'">'
     +'<div class="mb-3"><label class="form-check form-switch"><input type="checkbox" class="form-check-input d-da"'+(+s.dogma_aktif?' checked':'')+'><span class="form-check-label fw-bold">Doğma duyurusu</span></label>'
     +'<input type="text" class="form-control d-dm" maxlength="120" value="'+T2.esc(s.dogma_msg)+'" placeholder="{boss} doğdu! Harita: {harita}"><div class="small text-muted mt-1 d-on" data-k="dm"></div></div>'
     +'<div class="mb-3"><label class="form-check form-switch"><input type="checkbox" class="form-check-input d-oa"'+(+s.olum_aktif?' checked':'')+'><span class="form-check-label fw-bold">Kesilme duyurusu</span></label>'
     +'<input type="text" class="form-control d-om" maxlength="120" value="'+T2.esc(s.olum_msg)+'" placeholder="{boss} {oyuncu} tarafından yok edildi!"><div class="small text-muted mt-1 d-on" data-k="om"></div></div>'
     +'<div class="mb-3"><label class="form-label">Duyuru türü</label><select class="form-select d-tip" style="max-width:260px"><option value="notice"'+(s.tip==='notice'?' selected':'')+'>Küçük duyuru (sohbet)</option><option value="big"'+(s.tip==='big'?' selected':'')+'>Büyük duyuru (ekran ortası)</option></select></div>'
     +'<div class="d-flex flex-wrap gap-2">'+(CAN?'<button class="btn btn-primary d-kaydet">Kaydet</button>':'')+'<button class="btn btn-outline-secondary d-onizle" data-ad="'+T2.esc(ad)+'">Önizle</button>'+(CAN?'<button class="btn btn-outline-danger d-test" data-ad="'+T2.esc(ad)+'" title="Oyuna gerçek duyuru atar">Test gönder (doğma)</button>':'')+'</div>';
  }
  function kok(el){ return $(el).closest('.d-kok'); }
  function veri(k){ return {vnum:k.find('.d-vnum').val(),dogma_msg:k.find('.d-dm').val(),olum_msg:k.find('.d-om').val(),tip:k.find('.d-tip').val(),dogma_aktif:k.find('.d-da').is(':checked')?1:0,olum_aktif:k.find('.d-oa').is(':checked')?1:0}; }
  function onizle(k,ad,gonder,metinAlan,bitti){
    T2.post(B+'Test',{metin:k.find(metinAlan).val(),boss:ad,tip:k.find('.d-tip').val(),gonder:gonder?1:0},function(e,r){ bitti(e,r); });
  }
  var TB=T2.tablo('#dKart',{kolon:5,bos:'Boss bulunamadı',ara:function(x,q){ return String(x.vnum).indexOf(q)===0||x.ad.toLowerCase().indexOf(q)>-1; },
    satir:function(x){ var s=x.sablon, i=L.indexOf(x);
      return '<tr><td><img class="t2-ikon" loading="lazy" src="'+T2.esc(x.ikon)+'" onerror="this.style.visibility=\'hidden\'"> <strong class="ms-1">'+T2.esc(x.ad)+'</strong></td><td class="t2-mono">'+x.vnum+'</td>'
       +'<td class="small">'+(s?(+s.dogma_aktif?T2.esc(s.dogma_msg):'<em class="text-muted">kapalı</em>'):'<span class="text-muted">varsayılan</span>')+'</td>'
       +'<td class="small">'+(s?(+s.olum_aktif?T2.esc(s.olum_msg):'<em class="text-muted">kapalı</em>'):'<span class="text-muted">varsayılan</span>')+'</td>'
       +'<td class="text-nowrap"><button class="btn btn-sm btn-outline-primary d-ac" data-i="'+i+'">'+(s?'Düzenle':'Özel şablon')+'</button>'+(CAN&&s?' <button class="btn btn-danger t2-sil d-sil" data-v="'+x.vnum+'" title="Özel şablonu sil">'+T2.silIkon+'</button>':'')+'</td></tr>'; }});
  function ciz(){ $('#dVarsayilan').html('<div class="d-kok">'+form(0,'Örnek Boss',V)+'</div>'); TB.ver(L); }
  function yukle(){ T2.get(B+'Liste',{},function(e,r){ if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; } V=r.varsayilan; L=r.liste; ciz(); }); }
  yukle();
  $(document).on('click','.d-ac',function(){ var x=L[$(this).data('i')]; $('#dBaslik').text(x.ad+' (#'+x.vnum+') duyuruları'); $('#dForm').html('<div class="d-kok">'+form(x.vnum,x.ad,x.sablon||V)+'</div>'); T2.modalAc('#dModal'); });
  $(document).on('click','.d-kaydet',function(){ var k=kok(this); T2.post(B+'Kaydet',veri(k),function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); if(!e&&r.ok){ yukle(); } }); });
  $(document).on('click','.d-sil',function(){ if(!confirm('Özel şablon silinsin mi?')) return; T2.post(B+'Sil',{vnum:$(this).data('v')},function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); yukle(); }); });
  $(document).on('click','.d-onizle',function(){ var k=kok(this),ad=$(this).data('ad'); [['.d-dm','dm'],['.d-om','om']].forEach(function(p){ onizle(k,ad,false,p[0],function(e,r){ k.find('.d-on[data-k='+p[1]+']').text(e?e:'Önizleme: '+r.onizleme); }); }); });
  $(document).on('click','.d-test',function(){ if(!confirm('Metin oyundaki tüm oyunculara GERÇEK duyuru olarak gönderilecek. Devam?')) return; var k=kok(this); onizle(k,$(this).data('ad'),true,'.d-dm',function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); }); });
});
</script>
<?=view('Static/Footer')?>
