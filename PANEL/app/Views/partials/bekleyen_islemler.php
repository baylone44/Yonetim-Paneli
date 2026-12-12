<?php
/**
 * Anasayfa "Bekleyen Islemler" karti (yalnizca tam yetkili yonetici).
 * Veri: Bekleyen/Liste, toplu gonderim: Bekleyen/Gonder, tek satir: Bekleyen/Cikar.
 */
$bekBase = rtrim(base_url('Bekleyen'), '/');
?>
<style>
  .bk-card{scroll-margin-top:80px;padding:0!important;overflow:hidden}
  .bk-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;padding:1.1rem 1.3rem;border-bottom:1px solid var(--cc-line,#dbe5ec);background:linear-gradient(135deg,rgba(180,83,9,.09),rgba(180,83,9,0) 60%)}
  .bk-card.bk-temiz .bk-top{background:linear-gradient(135deg,rgba(18,183,106,.10),rgba(18,183,106,0) 60%)}
  .bk-baslik{display:flex;align-items:center;gap:.9rem;min-width:0}
  .bk-ikon{flex:0 0 46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;background:#b45309;color:#fff;box-shadow:0 4px 12px rgba(180,83,9,.3);transition:.2s}
  .bk-card.bk-temiz .bk-ikon{background:#12b76a;box-shadow:0 4px 12px rgba(18,183,106,.3)}
  .bk-baslik h3{margin:0;font-size:1.1rem;font-weight:800;display:flex;align-items:center;gap:.55rem}
  .bk-baslik p{margin:.15rem 0 0;color:var(--cc-muted,#667085);font-size:.83rem}
  .bk-count{display:inline-flex;min-width:1.7rem;height:1.7rem;padding:0 .5rem;align-items:center;justify-content:center;border-radius:999px;background:#b45309;color:#fff;font-size:.82rem;font-weight:800}
  .bk-count.bk-sifir{background:#12b76a}
  .bk-aksiyon{display:flex;align-items:center;gap:.7rem}
  .bk-durum{display:inline-flex;align-items:center;gap:.4rem;padding:.3rem .7rem;border-radius:999px;font-size:.78rem;font-weight:700;background:rgba(180,83,9,.12);color:#b45309}
  .bk-durum:before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor;animation:bkNabiz 1.6s infinite}
  .bk-card.bk-temiz .bk-durum{background:rgba(18,183,106,.13);color:#067647}
  .bk-card.bk-temiz .bk-durum:before{animation:none}
  @keyframes bkNabiz{0%,100%{opacity:1}50%{opacity:.25}}
  #bkGonder{font-weight:700;padding:.55rem 1.2rem;display:inline-flex;align-items:center;gap:.45rem}
  .bk-ozet{display:flex;flex-wrap:wrap;gap:.45rem;padding:.8rem 1.3rem 0}
  .bk-ozet:empty{display:none}
  .bk-chip{display:inline-flex;align-items:center;gap:.4rem;padding:.25rem .65rem;border-radius:999px;border:1px solid var(--cc-line,#dbe5ec);font-size:.78rem;font-weight:600}
  .bk-chip b{display:inline-flex;min-width:1.2rem;height:1.2rem;align-items:center;justify-content:center;border-radius:99px;background:#0e7490;color:#fff;font-size:.7rem;padding:0 .3rem}
  .bk-liste{padding:.6rem 1.3rem 1rem}
  .bk-satir{display:flex;align-items:center;gap:.9rem;padding:.7rem .2rem;border-bottom:1px solid var(--cc-line,#e4ecf1)}
  .bk-satir:last-child{border-bottom:0}
  .bk-nokta{flex:0 0 12px;height:12px;border-radius:50%;background:#b45309;box-shadow:0 0 0 4px rgba(180,83,9,.15)}
  .bk-ana{min-width:0;flex:1}
  .bk-ust{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
  .bk-mod{display:inline-block;padding:.12rem .55rem;border-radius:7px;background:rgba(14,116,144,.12);color:#0e7490;font-weight:800;font-size:.75rem;white-space:nowrap}
  .bk-reload{font:600 .68rem/1 ui-monospace,Consolas,monospace;padding:.2rem .4rem;border-radius:5px;background:rgba(100,116,139,.14);color:#475569}
  body.theme-dark .bk-mod{background:rgba(34,211,238,.14);color:#22d3ee}
  body.theme-dark .bk-reload{background:rgba(148,163,184,.16);color:#a9b8c8}
  .bk-txt{margin-top:.2rem;font-size:.9rem;word-break:break-word}
  .bk-yon{display:flex;align-items:center;gap:.45rem;flex:0 0 auto;font-size:.8rem;color:var(--cc-muted,#667085)}
  .bk-av{width:26px;height:26px;border-radius:50%;background:#206bc4;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:800;text-transform:uppercase}
  .bk-zaman{flex:0 0 auto;white-space:nowrap;color:var(--cc-muted,#667085);font-size:.78rem;min-width:70px;text-align:right}
  .bk-cikar{flex:0 0 auto;border:1px solid var(--cc-line,#dbe5ec);background:none;color:var(--cc-muted,#667085);width:30px;height:30px;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.15s}
  .bk-cikar:hover{color:#b42318;border-color:#f0a3a3;background:rgba(214,57,57,.08)}
  .bk-bos{padding:2.2rem 1rem;color:var(--cc-muted,#667085);text-align:center}
  .bk-bos svg{color:#12b76a;margin-bottom:.4rem}
  .bk-bos b{display:block;color:inherit;font-size:.98rem}
  .bk-sonuc{display:none;margin:0 1.3rem 1.1rem;border:1px solid var(--cc-line,#dbe5ec);border-radius:12px;padding:.75rem .95rem;font-size:.86rem;background:rgba(100,116,139,.06)}
  .bk-sonuc.bk-goster{display:block}
  .bk-sonuc ul{margin:.4rem 0 0;padding-left:0;list-style:none}
  .bk-sonuc li{padding:.2rem 0}
  .bk-ok{color:#067647;font-weight:700}.bk-hata{color:#b42318;font-weight:700}
  .bk-alt{display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;padding:.55rem 1.3rem;border-top:1px solid var(--cc-line,#dbe5ec);font-size:.74rem;color:var(--cc-muted,#667085)}
  @media(max-width:640px){.bk-yon span,.bk-zaman{display:none}.bk-top{padding:.9rem}}
  /* minimalist */
  .bk-top{background:none!important;padding:.85rem 1.1rem}
  .bk-ikon{flex-basis:36px;height:36px;border-radius:10px;box-shadow:none!important}
  .bk-ikon svg{width:20px;height:20px}
  .bk-baslik h3{font-size:.95rem;font-weight:650}
  .bk-baslik p{font-size:.78rem}
  .bk-card.bk-temiz .bk-top{border-bottom:0}
  .bk-card.bk-temiz .bk-liste{padding:0 1.1rem .5rem}
  .bk-card.bk-temiz .bk-bos{padding:.2rem 0 .5rem;text-align:left;font-size:.82rem}
  .bk-card.bk-temiz .bk-bos svg,.bk-card.bk-temiz .bk-bos b,.bk-card.bk-temiz .bk-alt,.bk-card.bk-temiz #bkGonder{display:none}
  .bk-card.bk-temiz .bk-baslik p{display:none}
  .bk-nokta{box-shadow:none}
  .bk-alt{border-top:0;padding-top:0}
</style>

<section class="cc-card bk-card bk-temiz" id="bekleyenKart"
         data-base="<?=$bekBase?>" data-csrf-name="<?=csrf_token()?>" data-csrf-hash="<?=csrf_hash()?>">
  <div class="bk-top">
    <div class="bk-baslik">
      <div class="bk-ikon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
      <div>
        <h3>Bekleyen İşlemler <span class="bk-count bk-sifir" id="bkSayi">0</span></h3>
        <p>Panelde yapılan ama henüz sunucuya uygulanmamış değişiklikler burada toplanır.</p>
      </div>
    </div>
    <div class="bk-aksiyon">
      <span class="bk-durum" id="bkDurum">Güncel</span>
      <button type="button" class="btn btn-primary" id="bkGonder" disabled>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg>
        <span id="bkGonderYazi">Sunucuya Gönder</span>
      </button>
    </div>
  </div>
  <div class="bk-ozet" id="bkOzet"></div>
  <div class="bk-liste" id="bkGovde"><div class="bk-bos">Yükleniyor…</div></div>
  <div class="bk-sonuc" id="bkSonuc" aria-live="polite"></div>
  <div class="bk-alt"><span>Gönderim sırasında modüller sırayla uygulanır ve gerekli reload otomatik yapılır.</span><span>Liste 30 sn'de bir yenilenir</span></div>
</section>

<script>
(function(){
  var kart=document.getElementById('bekleyenKart'); if(!kart) return;
  var base=kart.dataset.base, cn=kart.dataset.csrfName, ch=kart.dataset.csrfHash;
  var govde=document.getElementById('bkGovde'), sayi=document.getElementById('bkSayi'), ozet=document.getElementById('bkOzet'),
      durum=document.getElementById('bkDurum'), yazi=document.getElementById('bkGonderYazi'),
      btn=document.getElementById('bkGonder'), sonuc=document.getElementById('bkSonuc'), mesgul=false;
  function esc(s){var d=document.createElement('div');d.textContent=s==null?'':String(s);return d.innerHTML;}
  function saat(t){ if(!t) return ''; var d=new Date(t.replace(' ','T')); if(isNaN(d)) return esc(t);
    var b=new Date(), ayni=d.toDateString()===b.toDateString(), p=function(n){return (n<10?'0':'')+n;};
    return (ayni?'Bugün ':p(d.getDate())+'.'+p(d.getMonth()+1)+' ')+p(d.getHours())+':'+p(d.getMinutes()); }
  function sayiYaz(n){
    sayi.textContent=n; sayi.classList.toggle('bk-sifir',!n); btn.disabled=mesgul||!n;
    kart.classList.toggle('bk-temiz',!n);
    durum.textContent=n?(n+' işlem bekliyor'):'Güncel';
    window.dispatchEvent(new CustomEvent('bekleyen:sayi',{detail:n}));
  }
  function jar(url,post,id){
    var o={credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}};
    if(post){ var fd=new FormData(); fd.append(cn,ch); if(id) fd.append('id',id); o.method='POST'; o.body=fd; }
    return fetch(base+url,o).then(function(r){return r.json();}).then(function(j){ if(j&&j.csrf_hash) ch=j.csrf_hash; return j; });
  }
  var BOS_TEMIZ='<div class="bk-bos"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><b>Her şey güncel</b>Bekleyen işlem yok; tüm değişiklikler sunucuya uygulanmış durumda.</div>';
  function ciz(liste){
    if(!liste.length){ govde.innerHTML=BOS_TEMIZ; ozet.innerHTML=''; return; }
    var grup={}; liste.forEach(function(r){ grup[r.modul_adi]=(grup[r.modul_adi]||0)+1; });
    ozet.innerHTML=Object.keys(grup).map(function(k){ return '<span class="bk-chip">'+esc(k)+' <b>'+grup[k]+'</b></span>'; }).join('');
    govde.innerHTML=liste.map(function(r){
      var bas=(r.yonetici_adi||'?').trim().charAt(0);
      return '<div class="bk-satir"><span class="bk-nokta"></span>'
        +'<div class="bk-ana"><div class="bk-ust"><span class="bk-mod">'+esc(r.modul_adi)+'</span>'+(r.reload_turu?'<span class="bk-reload">'+esc(r.reload_turu)+'</span>':'')+'</div>'
        +'<div class="bk-txt">'+esc(r.ozet)+'</div></div>'
        +'<div class="bk-yon"><span class="bk-av">'+esc(bas)+'</span><span>'+esc(r.yonetici_adi)+'</span></div>'
        +'<div class="bk-zaman">'+saat(r.olusma)+'</div>'
        +'<button type="button" class="bk-cikar" data-id="'+r.id+'" title="Sunucuya göndermeden listeden çıkarır" aria-label="Listeden çıkar"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>';
    }).join('');
  }
  function hataGoster(){ govde.innerHTML='<div class="bk-bos">Liste okunamadı.</div>'; }
  function yukle(){
    return jar('/Liste').then(function(j){
      if(!j||!j.ok){ hataGoster(); return; }
      ciz(j.liste); sayiYaz(j.sayi);
    }).catch(hataGoster);
  }
  govde.addEventListener('click',function(e){
    var b=e.target.closest('.bk-cikar'); if(!b) return;
    if(!confirm('Bu kayıt listeden çıkarılsın mı? Değişiklik sunucuya GÖNDERİLMEZ, yalnızca hatırlatma silinir.')) return;
    b.disabled=true; jar('/Cikar',true,b.dataset.id).then(yukle);
  });
  btn.addEventListener('click',function(){
    if(mesgul) return;
    mesgul=true; btn.disabled=true; var eski=yazi.textContent; yazi.textContent='Gönderiliyor…';
    sonuc.className='bk-sonuc bk-goster'; sonuc.textContent='Modüller sırayla sunucuya uygulanıyor, lütfen bekleyin…';
    jar('/Gonder',true).then(function(j){
      var h='<div class="'+(j.ok?'bk-ok':'bk-hata')+'">'+esc(j.msg||j.error||'Tamamlandı')+'</div>';
      if(j.sonuclar&&j.sonuclar.length){ h+='<ul>'+j.sonuclar.map(function(s){
        return '<li><span class="'+(s.ok?'bk-ok':'bk-hata')+'">'+(s.ok?'✔':'✖')+'</span> <b>'+esc(s.ad)+'</b> ('+s.adet+' işlem)'+(s.msg?' — '+esc(s.msg):'')+'</li>'; }).join('')+'</ul>'; }
      sonuc.innerHTML=h;
    }).catch(function(){ sonuc.innerHTML='<div class="bk-hata">Gönderim sırasında bağlantı hatası oluştu.</div>'; })
      .then(function(){ mesgul=false; yazi.textContent=eski; return yukle(); });
  });
  yukle();
  setInterval(function(){ if(!mesgul&&!document.hidden) yukle(); },30000);
})();
</script>
