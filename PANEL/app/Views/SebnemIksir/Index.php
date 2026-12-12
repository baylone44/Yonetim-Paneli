<?=view('Static/Header')?>
<?=view('partials/t2_ortak')?>
<style>
  .si-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:.8rem}
  .si-item{border:1px solid var(--tblr-border-color,#e6e8ec);border-radius:12px;padding:.85rem;display:flex;flex-direction:column;gap:.55rem}
  .si-ust{display:flex;gap:.65rem;align-items:center;min-width:0}
  .si-ust .t2-ikon{width:40px;height:40px;flex:0 0 auto}
  .si-ad{font-weight:700;line-height:1.2}
  .si-rozet{font-size:.68rem;font-weight:700;border-radius:999px;padding:.15rem .5rem;white-space:nowrap;margin-left:auto}
  .si-rozet.tuk{background:rgba(245,158,11,.16);color:#b45309}
  .si-rozet.sin{background:rgba(16,185,129,.16);color:#047857}
  body.theme-dark .si-rozet.tuk{color:#fbbf24} body.theme-dark .si-rozet.sin{color:#34d399}
  body.theme-dark .si-item{border-color:#1f2a37;background:#0f1722;color:#e6edf3}
  .si-efsun{font-size:.86rem}
  .si-alan{display:grid;grid-template-columns:1fr 1fr;gap:.45rem}
  .si-item label{font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;color:var(--tblr-secondary,#6b7686);margin:0}
  .si-kademe{display:grid;grid-template-columns:64px repeat(5,1fr);gap:.25rem;align-items:center;font-size:.72rem}
  .si-kademe input{padding:.2rem .3rem;text-align:center;min-width:0}
  .si-sekme .btn.active{background:#206bc4;color:#fff;border-color:#206bc4}
  .si-ara-liste{position:absolute;z-index:20;left:0;right:0;max-height:220px;overflow:auto}
  .si-onizle{display:flex;flex-wrap:wrap;gap:.3rem}
  .si-onizle img{width:30px;height:30px}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Oyun Yönetimi</div>
    <h1 class="page-title">Şebnem &amp; İksir Yönetimi</h1>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'sebnem_iksir',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Şebnem ve güçlendirme iksirlerinin adını, efsun türünü, değerini, süresini, seviye sınırını ve NPC fiyatını düzenleyin; oyuncuya tek tıkla set gönderin.',
  'nkAdimlar' => [
    'Kartta **ad / efsun türü / değer / süre / seviye / fiyat** alanlarını değiştirip **Kaydet** deyin. İksirler item_proto ve item_proto.txt dosyasına yazılır, sunucuya **RELOAD p** otomatik gönderilir.',
    '**Süreli şebnemler** (5 kademeli) değerini **blend.txt** dosyasından alır. Oyun çekirdeği bu dosyayı yalnız açılışta okur: değişiklik için kanalların yeniden başlatılması gerekir.',
    '**Tam Set Gönder**: karakter adını yazın, seti ve depoyu seçin. Eşyalar karakterin hesabındaki depoya düşer; oradan envantere alınır.',
  ],
  'nkIpucu'   => 'Şebnem değeri eşya üretilirken eşyanın içine yazılır; daha önce üretilmiş şebnemler eski değerini korur. Sınırsız eşya bir oyuncuda açıkken efsun türü ve değeri değiştirilemez. Ad ve sınırsız eşyaların ipucu yazısı istemci paketinden gelir.',
])?>

  <div id="siUyari" class="t2-not uyari" style="display:none"></div>

  <?php if ($canSend): ?>
  <div class="t2-kart" style="border-top:3px solid #10b981">
    <div class="t2-bas"><h3>Hızlı İşlem: Tam Şebnem &amp; İksir Seti Gönder</h3></div>
    <div class="t2-ic">
      <div class="row g-2 align-items-end">
        <div class="col-md-3 position-relative">
          <label class="form-label">Karakter adı</label>
          <input class="form-control" id="siKar" autocomplete="off">
          <div class="list-group shadow si-ara-liste" id="siKarListe" style="display:none"></div>
        </div>
        <div class="col-md-3"><label class="form-label">Set</label>
          <select class="form-select" id="siSet"><?php foreach ($setler as $k => $s): ?><option value="<?=$k?>"><?=esc($s[0])?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Hedef</label>
          <select class="form-select" id="siHedef"><option value="MALL">Nesne Market deposu</option><option value="SAFEBOX">Depo</option></select></div>
        <div class="col-md-1"><label class="form-label">Kademe</label>
          <select class="form-select" id="siKademe"><?php for ($i = 5; $i >= 1; $i--): ?><option><?=$i?></option><?php endfor; ?></select></div>
        <div class="col-md-1"><label class="form-label">Adet</label><input class="form-control" id="siAdet" type="number" min="1" max="200" value="10"></div>
        <div class="col-md-2"><button class="btn btn-success w-100" id="siGonder">Seti Gönder</button></div>
      </div>
      <div class="small text-muted mt-2">Kademe yalnız süreli şebnemlerin gücünü belirler (5 = en güçlü). Adet yalnız istiflenebilen iksirlere uygulanır.</div>
      <div class="si-onizle mt-2" id="siOnizle"></div>
    </div>
  </div>
  <?php endif; ?>

  <div class="t2-kart">
    <div class="t2-bas">
      <h3>Şebnem &amp; İksir Listesi <span class="badge bg-blue-lt" id="siOzet"></span></h3>
      <div class="btn-group si-sekme">
        <button class="btn btn-sm btn-outline-primary active" data-g="">Tümü</button>
        <?php foreach ($gruplar as $k => $g): ?><button class="btn btn-sm btn-outline-primary" data-g="<?=$k?>"><?=esc($g[0])?></button><?php endforeach; ?>
      </div>
      <select class="form-select form-select-sm" id="siDurum" style="width:auto"><option value="">Her durum</option><option value="0">Tüketilebilir</option><option value="1">Sınırsız</option></select>
      <input class="form-control form-control-sm" id="siAra" placeholder="ad veya VNUM" style="width:170px">
    </div>
    <div class="t2-ic"><div class="si-grid" id="siGrid"><div class="text-muted">Yükleniyor…</div></div></div>
  </div>
</div>
<script>
T2.hazir(function(){
  var $=jQuery, CAN=<?=$canEdit ? 'true' : 'false'?>, B='<?=base_url('SebnemIksir')?>/';
  var SETLER=<?=json_encode(array_map(function ($s) { return $s[1]; }, $setler))?>;
  var VERI=[], grup='', EFSUN=[], ABILITY=[];
  var e=T2.esc;
  function alan(ad, f, v, ek){ return '<div><label>'+ad+'</label><input class="form-control form-control-sm" data-f="'+f+'" value="'+e(v)+'" inputmode="numeric"'+(CAN?'':' disabled')+(ek||'')+'></div>'; }
  /* sure: saniye veya dakika olarak girilir, sunucuya saniye gider */
  function sureAlan(sn){
    var dk = sn>=60 && sn%60===0;
    return '<div><label>Süre</label><div class="input-group input-group-sm"><input class="form-control" data-f="sure" value="'+(dk?sn/60:sn)+'" inputmode="numeric"'+(CAN?'':' disabled')+'>'
      +'<select class="form-select si-birim" style="max-width:74px"'+(CAN?'':' disabled')+'><option value="1">sn</option><option value="60"'+(dk?' selected':'')+'>dk</option></select></div></div>';
  }
  function efsunSec(x){
    var o=EFSUN.filter(function(a){ return x.mod!=='ability'||ABILITY.indexOf(a[0])>-1; }).map(function(a){ return '<option value="'+a[0]+'"'+(a[0]===x.apply?' selected':'')+'>'+e(a[1])+'</option>'; }).join('');
    if(!o.match(/ selected>/)) o='<option value="0" selected>'+e(x.efsun)+'</option>'+o;
    return '<div><label>Efsun türü</label><select class="form-select form-select-sm" data-f="efsun"'+(CAN?'':' disabled')+'>'+o+'</select></div>';
  }
  function kart(x){
    var h='<div class="si-item" data-v="'+x.vnum+'"><div class="si-ust">'
      +(x.ikon?'<img class="t2-ikon" src="'+e(x.ikon)+'" alt="">':'<span class="t2-ikon"></span>')
      +'<div style="min-width:0"><div class="si-ad">'+e(x.ad)+'</div><div class="t2-mono text-muted">VNUM '+x.vnum+'</div></div>'
      +'<span class="si-rozet '+(x.sinirsiz?'sin':'tuk')+'">'+(x.sinirsiz?'SINIRSIZ':'TÜKETİLEBİLİR')+'</span></div>'
      +efsunSec(x)
      +'<div class="si-alan"><div><label>Eşya adı</label><input class="form-control form-control-sm" data-f="ad" maxlength="24" value="'+e(x.ad)+'"'+(CAN?'':' disabled')+'></div>'+alan('Seviye sınırı (0 = yok)','seviye',x.seviye)+'</div>';
    if(x.acik) h+='<div class="small text-warning">'+x.acik+' oyuncuda açık: efsun türü ve değeri şu an değiştirilemez.</div>';
    if(x.mod==='blend'){
      if(x.degerler.length===5){
        h+='<div class="si-kademe"><span></span>'; for(var i=1;i<=5;i++) h+='<span class="text-center text-muted">'+i+'. kd</span>';
        h+='<span>Değer</span>'; x.degerler.forEach(function(v,i){ h+='<input class="form-control form-control-sm" data-k="d" value="'+e(v)+'"'+(CAN?'':' disabled')+'>'; });
        h+='<span>Süre (sn)</span>'; x.sureler.forEach(function(v,i){ h+='<input class="form-control form-control-sm" data-k="s" value="'+e(v)+'"'+(CAN?'':' disabled')+'>'; });
        h+='</div>';
      } else h+='<div class="text-muted small">blend.txt içinde bu şebnemin bölümü okunamadı.</div>';
    } else {
      h+='<div class="si-alan">'+alan('Efsun değeri','deger',x.deger)+(x.sinirsiz?'<div><label>Süre</label><input class="form-control form-control-sm" value="Sınırsız" disabled></div>':sureAlan(x.sure))+'</div>';
    }
    h+='<div class="si-alan">'+alan('NPC satış fiyatı','gold',x.gold)+alan('NPC’ye geri satış','geri',x.geri)+'</div>'
      +'<div class="d-flex justify-content-between align-items-center mt-auto"><span class="small text-muted">'+(x.dukkan.length?'NPC dükkânı: '+x.dukkan.join(', '):'Hiçbir NPC dükkânında satılmıyor')+'</span>'
      +(CAN&&!(x.mod==='blend'&&x.degerler.length!==5)?'<button class="btn btn-sm btn-primary si-kaydet">Kaydet</button>':'')+'</div></div>';
    return h;
  }
  function ciz(){
    var q=$.trim($('#siAra').val()).toLocaleLowerCase('tr'), d=$('#siDurum').val();
    var f=VERI.filter(function(x){ return (!grup||x.grup===grup) && (d===''||(x.sinirsiz?'1':'0')===d) && (!q||x.ad.toLocaleLowerCase('tr').indexOf(q)>-1||String(x.vnum).indexOf(q)>-1); });
    $('#siGrid').html(f.map(kart).join('')||'<div class="text-muted">Kayıt yok</div>');
    $('#siOzet').text(f.length+' eşya');
  }
  function onizle(){
    var ids=SETLER[$('#siSet').val()]||[], m={}; VERI.forEach(function(x){ m[x.vnum]=x; });
    $('#siOnizle').html(ids.map(function(v){ var x=m[v]; if(!x) return ''; return x.ikon?'<img class="t2-ikon" src="'+e(x.ikon)+'" title="'+e(x.ad)+'" alt="'+e(x.ad)+'">':'<span class="badge bg-blue-lt">'+e(x.ad)+'</span>'; }).join(''));
  }
  function yukle(){
    T2.get(B+'Liste',{},function(err,r){
      if(err||!r.ok){ $('#siGrid').html('<div class="text-danger">'+e(err||r.mesaj)+'</div>'); return; }
      VERI=r.liste; EFSUN=r.efsunlar; ABILITY=r.abilityIzin;
      var u=[]; if(r.blendHata) u.push('blend.txt okunamadı: '+r.blendHata); if(r.bekleyen) u.push('Eşya Yönetimi’nde sunucuya gönderilmemiş '+r.bekleyen+' değişiklik var; buradaki bir kayıt onları da gönderir.');
      $('#siUyari').toggle(u.length>0).text(u.join(' '));
      ciz(); onizle();
    });
  }
  yukle();
  $('#siAra').on('input',ciz); $('#siDurum').on('change',ciz); $('#siSet').on('change',onizle);
  $('.si-sekme .btn').on('click',function(){ $('.si-sekme .btn').removeClass('active'); $(this).addClass('active'); grup=$(this).data('g'); ciz(); });
  $(document).on('change','.si-birim',function(){ var i=$(this).siblings('input'), v=parseFloat(i.val())||0; i.val(this.value==='60'?Math.max(1,Math.round(v/60)):Math.round(v*60)); });
  $(document).on('click','.si-kaydet',function(){
    var b=$(this), k=b.closest('.si-item'), o={vnum:k.data('v')};
    k.find('[data-f]').each(function(){ o[$(this).data('f')]=$.trim(this.value); });
    var s=k.find('[data-f="sure"]'); if(s.length && /^\d+$/.test(o.sure)) o.sure=String(Number(o.sure)*Number(k.find('.si-birim').val()));
    if(k.find('[data-k="d"]').length){ o.degerler=k.find('[data-k="d"]').map(function(){ return $.trim(this.value); }).get(); o.sureler=k.find('[data-k="s"]').map(function(){ return $.trim(this.value); }).get(); }
    b.prop('disabled',true).text('Kaydediliyor…');
    T2.post(B+'Kaydet',o,function(err,r){ b.prop('disabled',false).text('Kaydet'); var ok=!err&&r.ok;
      if(window.Swal) Swal.fire({icon:ok?'success':'error',title:ok?'Kaydedildi':'Hata',text:err||r.mesaj}); else alert(err||r.mesaj);
      if(ok) yukle(); });
  });
  var zam;
  $('#siKar').on('input',function(){ var q=$.trim(this.value); clearTimeout(zam); if(!q){ $('#siKarListe').hide(); return; }
    zam=setTimeout(function(){ T2.get(B+'KarakterAra',{q:q},function(err,r){ if(err||!r.ok) return;
      $('#siKarListe').html(r.liste.map(function(x){ return '<button type="button" class="list-group-item list-group-item-action py-1" data-ad="'+e(x.ad)+'">'+e(x.ad)+' <span class="text-muted small">Sv. '+x.seviye+'</span></button>'; }).join('')).toggle(r.liste.length>0); }); },250); });
  $('#siKarListe').on('click','button',function(){ $('#siKar').val($(this).data('ad')); $('#siKarListe').hide(); });
  $(document).on('click',function(ev){ if(!$(ev.target).closest('#siKar,#siKarListe').length) $('#siKarListe').hide(); });
  $('#siGonder').on('click',function(){
    var ad=$.trim($('#siKar').val()), b=$(this); if(!ad){ T2.bildir(false,'Karakter adı yazın.'); return; }
    if(!confirm(ad+' karakterinin hesabına "'+$('#siSet option:selected').text()+'" gönderilsin mi?')) return;
    b.prop('disabled',true);
    T2.post(B+'SetGonder',{karakter:ad,set:$('#siSet').val(),hedef:$('#siHedef').val(),kademe:$('#siKademe').val(),adet:$('#siAdet').val()},function(err,r){
      b.prop('disabled',false); var ok=!err&&r.ok;
      if(window.Swal) Swal.fire({icon:ok?'success':'error',title:ok?'Gönderildi':'Hata',text:err||r.mesaj}); else alert(err||r.mesaj);
    });
  });
});
</script>
<?=view('Static/Footer')?>
