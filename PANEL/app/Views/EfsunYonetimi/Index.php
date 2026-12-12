<?=view('Static/Header')?>
<?=view('partials/t2_ortak')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Oyun İşlemleri</div>
    <h1 class="page-title">Efsun Yönetimi</h1>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'efsun_yonetimi',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Efsun kademe değerlerini (1-5) ve silah, zırh, kask, kalkan, küpe, bilezik, kolye, ayakkabı, kostüm gibi türlere gelme şanslarını düzenleyin.',
  'nkAdimlar' => [
    'Tabloda efsun satırındaki **Şans** (genel gelme ağırlığı), **1-5. kademe değerleri** ve **eşya türü şanslarını** değiştirip satırın **Kaydet** düğmesine basın.',
    'Toplu ayar için **Emek / Orta / Vslik** hazır şablonlarını kullanın; **Önizle** değişecek değerleri uygulamadan gösterir.',
    'Her kayıt/şablon işleminden önce oranlar **otomatik yedeklenir**; **Eski Oranlara Geri Dön** son yedeği yükler.',
    'Değişiklikten sonra oyuna **RELOAD p** otomatik gönderilir; yeni efsunlanan eşyalarda reboot gerekmeden geçerli olur.',
  ],
  'nkIpucu'   => 'Şablonlar her zaman ilk alınan orijinal oranlar üzerinden hesaplanır (üst üste çarpılmaz). Emek: şans ×0.80, kademe ×0.75 · Orta: orijinal ×1.00 · Vslik: şans ×1.20, kademe ×1.30. Eşya türü sütunları şablondan etkilenmez. Boş / 0 değer o türde efsunun gelmeyeceği anlamına gelir.',
])?>
  <?php if ($canEdit): ?>
  <div class="t2-kart" style="border-top:3px solid #dc2626">
    <div class="t2-bas"><h3>Hazır Şablonlar ve Yedek</h3><span class="badge bg-blue-lt" id="fYedek"></span></div>
    <div class="t2-ic">
      <div class="d-flex gap-2 flex-wrap mb-2">
        <?php foreach ($sablonlar as $k => $s): ?>
          <div class="btn-group"><button class="btn btn-outline-primary f-onizle" data-k="<?=$k?>" title="<?=esc($s[1])?>">Önizle</button><button class="btn btn-primary f-sablon" data-k="<?=$k?>" title="<?=esc($s[1])?>"><?=esc($s[0])?> Hazır Efsun Şablonu Yükle</button></div>
        <?php endforeach; ?>
        <button class="btn btn-outline-danger ms-auto" id="fGeri">Eski Oranlara Geri Dön</button>
      </div>
      <div class="small text-muted"><?php foreach ($sablonlar as $s): ?><b><?=esc($s[0])?></b>: <?=esc($s[1])?> &nbsp;·&nbsp; <?php endforeach; ?></div>
      <div id="fOnizle" class="mt-3" style="display:none"></div>
    </div>
  </div>
  <?php endif; ?>
  <div class="t2-kart" id="fKart">
    <div class="t2-bas"><h3>Efsun Oranları <span class="badge bg-blue-lt" id="fOzet"></span></h3></div>
    <div class="t2-ic">
      <div class="t2-arac"><span>Her sayfada <select class="form-select form-select-sm t2-boy"><option>10</option><option selected>25</option><option>70</option></select> kayıt</span><span>Ara: <input class="form-control form-control-sm t2-q" placeholder="efsun adı"></span></div>
      <div class="table-responsive"><table class="table t2-tablo table-vcenter mb-0">
        <thead><tr><th>Efsun</th><th>Şans</th><?php for ($i = 1; $i <= 5; $i++): ?><th><?=$i?>. Kademe</th><?php endfor; ?><?php foreach ($slotlar as $ad): ?><th><?=esc($ad)?></th><?php endforeach; ?><th></th></tr></thead>
        <tbody class="t2-govde"></tbody></table></div>
      <div class="t2-alt"><span class="t2-bilgi"></span><div class="t2-sayfa"></div></div>
    </div>
  </div>
</div>
<script>
T2.hazir(function(){
  var $=jQuery, CAN=<?=$canEdit ? 'true' : 'false'?>, B='<?=base_url('EfsunYonetimi')?>/';
  var ALAN=['prob','lv1','lv2','lv3','lv4','lv5'].concat(<?=json_encode(array_keys($slotlar))?>), ADI={};
  var TB=T2.tablo('#fKart',{kolon:<?=count($slotlar) + 8?>,ara:function(x,q){ return String(x.ad).toLowerCase().indexOf(q)>-1||x.apply.toLowerCase().indexOf(q)>-1; },
    satir:function(x){ var h='<tr data-a="'+T2.esc(x.apply)+'"><td><strong>'+T2.esc(x.ad)+'</strong><div class="text-muted t2-mono" style="font-size:.7rem">'+T2.esc(x.apply)+'</div></td>'; ALAN.forEach(function(a){ h+='<td><input class="form-control form-control-sm t3-sayi f-a" style="width:74px" data-a="'+a+'" value="'+T2.esc(x[a])+'"'+(CAN?'':' disabled')+'></td>'; }); return h+'<td>'+(CAN?'<button class="btn btn-sm btn-primary f-kaydet">Kaydet</button>':'')+'</td></tr>'; }});
  function yukle(){ T2.get(B+'Liste',{},function(e,r){ if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; } TB.ver(r.liste); $('#fOzet').text(r.liste.length+' efsun'); r.liste.forEach(function(x){ ADI[x.apply]=x.ad; });
    var y=r.yedek; $('#fYedek').text('Orijinal yedek: '+(y.orijinal<0?'henüz yok':y.orijinal+' satır')+' · Son yedek: '+(y.son<0?'henüz yok':y.son+' satır')); }); }
  yukle();
  $(document).on('click','.f-kaydet',function(){ var tr=$(this).closest('tr'), o={apply:tr.data('a')}; tr.find('.f-a').each(function(){ o[$(this).data('a')]=this.value; }); T2.post(B+'Kaydet',o,function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); yukle(); }); });
  $(document).on('click','.f-sablon',function(){ var k=$(this).data('k'); if(!confirm('Tüm efsun oranları şablona göre değiştirilecek (önce otomatik yedek alınır). Devam edilsin mi?')) return; T2.post(B+'Sablon',{anahtar:k},function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); yukle(); }); });
  $('#fGeri').on('click',function(){ if(!confirm('Son yedekteki eski oranlar yüklensin mi?')) return; T2.post(B+'GeriAl',{},function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); yukle(); }); });
  $(document).on('click','.f-onizle',function(){ T2.post(B+'Sablon',{anahtar:$(this).data('k'),onizle:1},function(e,r){ if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; }
    var mevcut={}; TB.veri().forEach(function(x){ mevcut[x.apply]=x; }); var h='<div class="table-responsive" style="max-height:260px;overflow:auto"><table class="table t2-tablo table-sm"><thead><tr><th>Efsun</th><th>Şans</th><th>1</th><th>2</th><th>3</th><th>4</th><th>5</th></tr></thead><tbody>';
    r.liste.forEach(function(x){ var m=mevcut[x.apply]||{}; h+='<tr><td>'+T2.esc(ADI[x.apply]||x.apply)+'</td>'; ['prob','lv1','lv2','lv3','lv4','lv5'].forEach(function(a){ h+='<td>'+(m[a]!==x[a]?'<s class="text-muted">'+T2.esc(m[a])+'</s> → <b>'+T2.esc(x[a])+'</b>':T2.esc(x[a]))+'</td>'; }); h+='</tr>'; });
    $('#fOnizle').html(h+'</tbody></table></div><div class="small text-muted mt-1">Önizleme: henüz hiçbir şey değişmedi.</div>').show(); }); });
});
</script>
<?=view('Static/Footer')?>
