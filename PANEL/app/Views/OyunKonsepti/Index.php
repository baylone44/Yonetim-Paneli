<?=view('Static/Header')?>
<?=view('partials/t2_ortak')?>
<style>
  .ok-profil{cursor:pointer;border:2px solid var(--tblr-border-color,#e6e8ec);border-radius:12px;padding:.9rem 1rem;height:100%;transition:border-color .15s,box-shadow .15s}
  .ok-profil:hover{border-color:#206bc4}
  .ok-profil.sec{border-color:#206bc4;box-shadow:0 0 0 3px rgba(32,107,196,.15)}
  .ok-profil h4{margin:0 0 .25rem;font-size:1rem}
  .ok-profil .ok-lv{font-size:1.5rem;font-weight:800;line-height:1.1}
  .ok-profil p{margin:.35rem 0 0;font-size:.82rem;color:var(--tblr-secondary,#6b7686)}
  .ok-esya{max-height:210px;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:.1rem .8rem;font-size:.8rem}
  .ok-fark{color:#b45309;font-weight:700}
  body.theme-dark .ok-profil{border-color:#1f2a37}
  body.theme-dark .ok-profil.sec{border-color:#22d3ee;box-shadow:0 0 0 3px rgba(34,211,238,.18)}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Oyun Yönetimi</div>
    <h1 class="page-title">Oyun Yapısı &amp; Akıllı Drop Dönüştürücü <span class="text-muted fs-4">(1-99 / 1-105 / 1-120)</span></h1>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'oyun_konsepti',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Tek tıkla sunucunun konseptini (1-99 / 1-105 / 1-120 / özel) değiştirin; Metin ve Boss droplarını otomatik bulup ekleyin veya temizleyin.',
  'nkAdimlar' => [
    'Bir **konsept kartı** seçin (veya "Özel Konsept"i düzenleyip kaydedin) ve drop uygulanacak hedefleri (Metin / Boss / Normal yaratık) işaretleyin.',
    '**Önizle** oyun veritabanındaki eşya ve canavar tablolarını tarar; hangi kategorilerin eklenip hangilerinin temizleneceğini, satır sayılarını ve değişecek ayarları gösterir. İstemediğiniz eşyanın işaretini kaldırabilirsiniz.',
    '**Uygula** önce CONFIG, mob_drop_item.txt, special_item_group.txt, drop tablosu ve ayarların tam yedeğini alır, sonra değişiklikleri yazar. Drop, bayrak ve oranlar oyuna rebootsuz yansır.',
    'Her işlem aşağıdaki **geçmiş listesine** düşer; **Eski Yapıya Dön** düğmesi o işlemden önceki duruma tek tıkla geri getirir.',
  ],
  'nkIpucu'   => 'Seviye sınırı (CONFIG MAX_LEVEL) oyun çekirdeği açılırken okunur: değişikliğin geçerli olması için kanallar yeniden başlatılmalıdır (Anasayfa › Sunucu Kontrol). Drop, sistem bayrakları ve oranlar ise anında çalışır.',
])?>
  <div id="okDurum" class="t2-not bilgi" style="display:none"></div>
  <div class="row g-3 mb-3" id="okKartlar"></div>

  <div class="t2-kart" id="okOzelKart" style="display:none;border-top:3px solid #7c3aed">
    <div class="t2-bas"><h3>Özel Konsept Şablonu</h3><span class="text-muted small">Kendi seviye, oran, sistem ve drop kategorilerinizi kaydedin</span></div>
    <div class="t2-ic" id="okOzelForm"></div>
  </div>

  <div class="t2-kart">
    <div class="t2-bas"><h3>Drop Hedefleri</h3></div>
    <div class="t2-ic">
      <div class="d-flex flex-wrap gap-4" id="okHedef"></div>
      <label class="form-check mt-3 mb-0"><input type="checkbox" class="form-check-input" id="okSpecial"><span class="form-check-label">Kapatılan sistemlerin eşyalarını <b>special_item_group.txt</b> sandık/grup içeriklerinden de temizle (yedekli)</span></label>
      <div class="d-flex gap-2 flex-wrap mt-3">
        <button class="btn btn-primary" id="okOnizle">Önizle</button>
        <button class="btn btn-success" id="okUygula" disabled>Uygula</button>
      </div>
    </div>
  </div>

  <div id="okOnizSonuc"></div>

  <div class="t2-kart" style="border-top:3px solid #059669">
    <div class="t2-bas"><h3>Yedek &amp; Geçmiş</h3><span class="text-muted small">Son 30 işlem saklanır</span></div>
    <div class="t2-ic">
      <div class="table-responsive"><table class="table t2-tablo table-vcenter mb-0">
        <thead><tr><th>#</th><th>Tarih</th><th>İşlem</th><th>Kullanıcı</th><th>Yedek</th><th style="width:150px"></th></tr></thead>
        <tbody id="okGecmis"></tbody>
      </table></div>
    </div>
  </div>
</div>
<script>
T2.hazir(function(){
  var $=jQuery, B='<?=base_url('OyunKonsepti')?>/', V=null, SEC='99', ONIZ=null, HARIC={};
  var BN={sm_otoav:'Oto Av',sm_bpass:'Battle Pass',sm_efsun:'Efsun Botu',sm_balik:'Balık Botu',sm_otobagir:'Oto Bağırma'};
  function yukle(){ T2.get(B+'Veri',{},function(e,r){ if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; } V=r; ciz(); }); }
  function ciz(){
    var d=V.durum, mx=d.config&&d.config.max?d.config.max:{}, k=Object.keys(mx);
    var t='Mevcut seviye sınırı: '+(k.length?k.map(function(c){return '<b>'+T2.esc(c)+'</b> '+T2.esc(mx[c]);}).join(' · '):'okunamadı'+(d.config&&d.config.hata?' ('+T2.esc(d.config.hata)+')':''));
    $('#okDurum').html(t).show();
    var h=''; ['99','105','120','ozel'].forEach(function(key){
      var p=V.profiller[key], mx2=key==='ozel'?p.max:p.max;
      h+='<div class="col-md-6 col-xl-3"><div class="ok-profil'+(SEC===key?' sec':'')+'" data-k="'+key+'"><div class="ok-lv">'+(key==='ozel'?'Özel':'1-'+mx2)+'</div><h4>'+T2.esc(p.ad)+'</h4>'
        +'<div class="small">EXP %'+p.oran.mob_exp+' · Eşya %'+p.oran.mob_item+' · Yang %'+p.oran.mob_gold+'</div><p>'+T2.esc(p.aciklama||'')+'</p></div></div>';
    });
    $('#okKartlar').html(h);
    var hd=''; Object.keys(V.hedefler).forEach(function(t){ hd+='<label class="form-check mb-0"><input type="checkbox" class="form-check-input ok-hed" value="'+t+'"'+(t!=='slot'?' checked':'')+'><span class="form-check-label">'+T2.esc(V.hedefler[t])+'</span></label>'; });
    if(!$('#okHedef').children().length) $('#okHedef').html(hd);
    ozelCiz();
    var g=''; V.gecmis.forEach(function(x){
      g+='<tr><td>'+x.id+'</td><td class="t2-mono">'+T2.esc(x.tarih)+'</td><td>'+T2.esc(x.ad)+(x.geri_alindi=='1'?' <span class="badge bg-yellow-lt">geri alındı</span>':'')
        +(x.adimlar&&x.adimlar.length?'<div class="text-muted small">'+x.adimlar.map(T2.esc).join('<br>')+'</div>':'')+'</td><td>'+T2.esc(x.kullanici)+'</td><td class="t2-mono">'+T2.esc(x.yedek_id)+'</td>'
        +'<td><button class="btn btn-sm btn-outline-danger ok-geri" data-id="'+x.id+'" data-ad="'+T2.esc(x.ad)+'">Eski Yapıya Dön</button></td></tr>';
    });
    $('#okGecmis').html(g||'<tr><td colspan="6" class="text-muted">Henüz kayıtlı işlem yok</td></tr>');
  }
  function ozelCiz(){
    if(SEC!=='ozel'){ $('#okOzelKart').hide(); return; }
    var o=V.profiller.ozel, h='<div class="row g-3"><div class="col-md-4"><label class="form-label">Şablon adı</label><input class="form-control" id="oAd" value="'+T2.esc(o.ad)+'"></div>'
      +'<div class="col-md-2"><label class="form-label">Maks. seviye (1-120)</label><input type="number" min="1" max="120" class="form-control" id="oMax" value="'+o.max+'"></div>'
      +'<div class="col-md-2"><label class="form-label">EXP %</label><input type="number" class="form-control o-oran" data-f="mob_exp" value="'+o.oran.mob_exp+'"></div>'
      +'<div class="col-md-2"><label class="form-label">Eşya düşme %</label><input type="number" class="form-control o-oran" data-f="mob_item" value="'+o.oran.mob_item+'"></div>'
      +'<div class="col-md-2"><label class="form-label">Yang %</label><input type="number" class="form-control o-oran" data-f="mob_gold" value="'+o.oran.mob_gold+'"></div></div>';
    h+='<div class="form-label mt-3">Sistemler (işaretli = açık)</div><div class="d-flex flex-wrap gap-3">';
    Object.keys(V.bayraklar).forEach(function(f){ h+='<label class="form-check mb-0"><input type="checkbox" class="form-check-input o-bay" data-f="'+f+'"'+(o.bayrak[f]?' checked':'')+'><span class="form-check-label">'+T2.esc(V.bayraklar[f])+'</span></label>'; });
    h+='</div><div class="form-label mt-3">Drop kategorileri (işaretli = eklenir, işaretsiz = temizlenir) ve şans <span class="text-muted">(10000 = %100)</span></div><div class="row g-2">';
    Object.keys(V.kategoriler).forEach(function(c){ var p=(o.prob&&o.prob[c])||V.kategoriler[c].prob;
      h+='<div class="col-md-4 col-xl-3"><div class="input-group input-group-sm"><span class="input-group-text"><input type="checkbox" class="form-check-input mt-0 o-kat" data-c="'+c+'"'+(o.kat[c]?' checked':'')+'></span><span class="input-group-text" style="min-width:150px">'+T2.esc(V.kategoriler[c].ad)+'</span><input type="number" step="0.0001" class="form-control o-prob" data-c="'+c+'" value="'+p+'"></div></div>'; });
    h+='</div><div class="mt-3"><button class="btn btn-outline-primary" id="oKaydet">Şablonu Kaydet</button></div>';
    $('#okOzelForm').html(h); $('#okOzelKart').show();
  }
  function ozelVeri(){ var o={ad:$('#oAd').val(),max:$('#oMax').val(),bayrak:{},oran:{},kat:{},prob:{}};
    $('.o-oran').each(function(){o.oran[$(this).data('f')]=this.value;}); $('.o-bay').each(function(){o.bayrak[$(this).data('f')]=this.checked?1:0;});
    $('.o-kat').each(function(){o.kat[$(this).data('c')]=this.checked?1:0;}); $('.o-prob').each(function(){o.prob[$(this).data('c')]=this.value;}); return o; }
  function secenek(){ var o={konsept:SEC,hedef:{},prob:{},haric:Object.keys(HARIC).filter(function(v){return HARIC[v];}),special:$('#okSpecial').is(':checked')?1:0};
    $('.ok-hed').each(function(){ o.hedef[this.value]=this.checked?1:0; });
    $('.ok-prob').each(function(){ o.prob[$(this).data('c')]=this.value; }); return o; }
  $(document).on('click','.ok-profil',function(){ SEC=$(this).data('k'); ONIZ=null; HARIC={}; $('#okOnizSonuc').empty(); $('#okUygula').prop('disabled',true); ciz(); });
  $(document).on('click','#oKaydet',function(){ T2.post(B+'OzelKaydet',ozelVeri(),function(e,r){ T2.bildir(!e&&r.ok,e||r.mesaj); if(!e&&r.ok){ V.profiller.ozel=r.ozel; ciz(); } }); });
  $('#okOnizle').on('click',function(){
    if(!$('.ok-hed:checked').length){ T2.bildir(false,'En az bir drop hedefi seçin'); return; }
    var btn=$(this).prop('disabled',true).text('Taranıyor...');
    T2.post(B+'Onizle',secenek(),function(e,r){ btn.prop('disabled',false).text('Önizle'); if(e||!r.ok){ T2.bildir(false,e||r.mesaj); return; } ONIZ=r; onizCiz(r); $('#okUygula').prop('disabled',false); });
  });
  function dur(x){ return x===null||x===undefined?'<span class="text-muted">?</span>':(x==1?'Açık':'Kapalı'); }
  function onizCiz(r){
    var h='<div class="t2-kart" style="border-top:3px solid #206bc4"><div class="t2-bas"><h3>Önizleme: '+T2.esc(r.profil.ad)+'</h3><span class="badge bg-green-lt">'+r.toplam_yaz+' satır eklenecek</span><span class="badge bg-red-lt">'+r.toplam_sil+' satır temizlenecek</span></div><div class="t2-ic">';
    h+='<div class="text-muted small mb-2">Taranan hedef: '+r.plan.mob_say.metin+' metin · '+r.plan.mob_say.boss+' boss · '+r.plan.mob_say.slot+' normal yaratık</div>';
    h+='<div class="table-responsive"><table class="table t2-tablo table-vcenter mb-3"><thead><tr><th>Kategori</th><th>Durum</th><th>Bulunan eşya</th><th>Şans</th><th>Yazılacak</th><th>Temizlenecek</th><th></th></tr></thead><tbody>';
    Object.keys(r.plan.kat).forEach(function(c){ var k=r.plan.kat[c];
      h+='<tr><td><strong>'+T2.esc(k.ad)+'</strong></td><td>'+(k.aktif?'<span class="badge bg-green-lt">Eklenir</span>':'<span class="badge bg-red-lt">Temizlenir</span>')+'</td><td>'+k.secili+' / '+k.aday+'</td>'
        +'<td style="width:120px">'+(k.aktif?'<input type="number" step="0.0001" class="form-control form-control-sm ok-prob" data-c="'+c+'" value="'+k.prob+'">':'—')+'</td><td>'+k.yazilacak+'</td><td>'+k.silinecek+'</td>'
        +'<td>'+(k.aday?'<button class="btn btn-sm btn-outline-secondary ok-liste" data-c="'+c+'">Eşyalar</button>':'')+'</td></tr>'
        +'<tr class="ok-satir" id="okS_'+c+'" style="display:none"><td colspan="7"><div class="ok-esya">'+k.esyalar.map(function(e){ return '<label class="form-check mb-0"><input type="checkbox" class="form-check-input ok-haric" value="'+e.vnum+'"'+(HARIC[e.vnum]?'':' checked')+'><span class="form-check-label">'+e.vnum+' · '+T2.esc(e.ad)+(e.lv?' (Lv '+e.lv+')':'')+'</span></label>'; }).join('')+(k.aday>k.esyalar.length?'<span class="text-muted">… ve '+(k.aday-k.esyalar.length)+' eşya daha</span>':'')+'</div></td></tr>'; });
    h+='</tbody></table></div><div class="row g-3"><div class="col-lg-6"><div class="form-label">Ayar değişiklikleri</div><table class="table t2-tablo table-sm mb-0"><thead><tr><th>Ayar</th><th>Şimdi</th><th>Olacak</th></tr></thead><tbody>';
    r.degisim.config.forEach(function(c){ h+='<tr><td>Maks. seviye ('+T2.esc(c.kanal)+')</td><td>'+T2.esc(c.eski)+'</td><td class="'+(c.fark?'ok-fark':'')+'">'+c.yeni+'</td></tr>'; });
    r.degisim.bayrak.forEach(function(b){ h+='<tr><td>'+T2.esc(b.ad)+'</td><td>'+dur(b.eski)+'</td><td class="'+(b.fark?'ok-fark':'')+'">'+dur(b.yeni)+'</td></tr>'; });
    r.degisim.oran.forEach(function(b){ h+='<tr><td>'+T2.esc(b.ad)+'</td><td>%'+(b.eski===null?'?':b.eski)+'</td><td class="'+(b.fark?'ok-fark':'')+'">%'+b.yeni+'</td></tr>'; });
    h+='</tbody></table></div><div class="col-lg-6">';
    if(r.special){ h+= r.special.hata?'<div class="t2-not uyari">special_item_group.txt okunamadı: '+T2.esc(r.special.hata)+'</div>':'<div class="t2-not bilgi">special_item_group.txt: <b>'+r.special.silinecek+'</b> eşya satırı ('+r.special.grup+' grup) temizlenecek</div>'; }
    h+='<div class="t2-not bilgi mb-0">Uygulamadan önce CONFIG, mob_drop_item.txt, special_item_group.txt, drop tablosu ve sistem ayarlarının tam yedeği otomatik alınır.</div></div></div></div></div>';
    $('#okOnizSonuc').html(h);
  }
  $(document).on('click','.ok-liste',function(){ $('#okS_'+$(this).data('c')).toggle(); });
  $(document).on('change','.ok-haric',function(){ HARIC[this.value]=!this.checked; });
  $('#okUygula').on('click',function(){
    if(!ONIZ) return;
    if(!confirm('"'+ONIZ.profil.ad+'" uygulanacak: '+ONIZ.toplam_yaz+' drop satırı eklenecek, '+ONIZ.toplam_sil+' satır temizlenecek, ayarlar değişecek.\n\nÖnce tam yedek alınır; geçmişten geri dönebilirsiniz. Devam edilsin mi?')) return;
    var btn=$(this).prop('disabled',true).text('Uygulanıyor...');
    T2.post(B+'Uygula',secenek(),function(e,r){ btn.text('Uygula');
      var ok=!e&&r&&r.ok, msg=e||r.mesaj;
      var det=(r&&r.adimlar?'\n\n• '+r.adimlar.join('\n• '):'')+(r&&r.uyari&&r.uyari.length?'\n\nUyarı:\n• '+r.uyari.join('\n• '):'');
      T2.bildir(ok,msg+det); ONIZ=null; $('#okOnizSonuc').empty(); yukle(); });
  });
  $(document).on('click','.ok-geri',function(){
    var id=$(this).data('id'); if(!confirm('"'+$(this).data('ad')+'" işleminden ÖNCEKİ yapıya dönülsün mü?\n(CONFIG, special_item_group.txt, drop tablosu, sistem bayrakları ve oranlar geri yüklenir; geri dönüş öncesi mevcut hal de yedeklenir.)')) return;
    T2.post(B+'GeriDon',{id:id},function(e,r){ var ok=!e&&r&&r.ok; T2.bildir(ok,(e||r.mesaj)+(r&&r.adimlar?'\n\n• '+r.adimlar.join('\n• '):'')); yukle(); });
  });
  yukle();
});
</script>
<?=view('Static/Footer')?>
