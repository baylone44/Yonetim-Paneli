<?php
/** AI Sistem Doktoru: sol alt kosede acilir/kapanir tani penceresi. Yalniz tam yetkili yonetici (Footer.php'den cagrilir). */
if (!session('user_id') || !(session('is_admin') === true || session('is_admin') === 1 || session('is_admin') === '1')) { return; }
$sdDurumRenk = ['ok' => '#2fb344', 'warn' => '#f59f00', 'bad' => '#d63939', 'info' => '#667085'];
?>
<style id="sd-css">
  #sdBtn{position:fixed;left:18px;bottom:18px;z-index:10070;display:flex;align-items:center;gap:.5rem;padding:.6rem 1rem;border:0;border-radius:999px;background:#206bc4;color:#fff;font-weight:600;font-size:.9rem;box-shadow:0 6px 20px rgba(16,24,40,.28);cursor:pointer}
  #sdBtn:hover{background:#1a5aa5}
  #sdBtn svg{width:20px;height:20px}
  #sdBtn .sd-nokta{display:none;width:10px;height:10px;border-radius:50%;background:#d63939;box-shadow:0 0 0 2px #fff}
  #sdPanel{position:fixed;left:18px;bottom:72px;z-index:10071;width:440px;max-width:calc(100vw - 24px);height:600px;max-height:calc(100vh - 96px);display:none;flex-direction:column;background:#fff;color:#1d2b3a;border:1px solid #d7e3ea;border-radius:14px;box-shadow:0 18px 50px rgba(16,24,40,.30);overflow:hidden;font-size:.88rem}
  #sdPanel.sd-acik{display:flex}
  .sd-baslik{display:flex;align-items:center;gap:.5rem;padding:.7rem .9rem;background:#206bc4;color:#fff}
  .sd-baslik b{flex:1 1 auto;font-size:.95rem}
  .sd-baslik button{background:none;border:0;color:#fff;font-size:1.3rem;line-height:1;cursor:pointer;opacity:.85}
  .sd-sekme{display:flex;border-bottom:1px solid #e3ebf1}
  .sd-sekme button{flex:1;padding:.55rem;border:0;background:none;color:inherit;font-weight:600;cursor:pointer;border-bottom:2px solid transparent;opacity:.7}
  .sd-sekme button.sd-on{border-bottom-color:#206bc4;opacity:1}
  .sd-sayfa{display:none;flex:1 1 auto;min-height:0;flex-direction:column}
  .sd-sayfa.sd-on{display:flex}
  .sd-kaydir{flex:1 1 auto;overflow:auto;padding:.7rem .8rem}
  .sd-tarabtn{width:100%;padding:.6rem;border:0;border-radius:8px;background:#206bc4;color:#fff;font-weight:600;cursor:pointer}
  .sd-tarabtn[disabled]{opacity:.6;cursor:wait}
  .sd-ozet{margin:.6rem 0;font-size:.82rem;color:#4a5b6c}
  .sd-bolum{border:1px solid #e3ebf1;border-radius:10px;margin-bottom:.6rem;overflow:hidden}
  .sd-bolum>h6{margin:0;padding:.45rem .7rem;background:#f4f8fb;font-size:.82rem;font-weight:700}
  .sd-it{padding:.5rem .7rem;border-top:1px solid #edf2f6}
  .sd-it .sd-ust{display:flex;gap:.45rem;align-items:flex-start}
  .sd-it .sd-led{flex:0 0 auto;width:10px;height:10px;border-radius:50%;margin-top:.3rem}
  .sd-it .sd-bas{font-weight:600}
  .sd-it .sd-msj{color:#4a5b6c;white-space:pre-wrap;word-break:break-word;margin-top:.1rem}
  .sd-coz{margin-top:.35rem;position:relative}
  .sd-coz pre,.sd-md pre{margin:.3rem 0;padding:.5rem .6rem;background:#0f1722;color:#d6e6f2;border-radius:8px;font-size:.78rem;white-space:pre-wrap;word-break:break-word;position:relative}
  .sd-kop{position:absolute;top:4px;right:4px;border:0;border-radius:6px;padding:1px 7px;font-size:.7rem;background:rgba(255,255,255,.16);color:#fff;cursor:pointer}
  .sd-onar{margin-top:.4rem;padding:.3rem .7rem;border:0;border-radius:7px;background:#2fb344;color:#fff;font-weight:600;font-size:.8rem;cursor:pointer}
  .sd-onar[disabled]{opacity:.6}
  .sd-sonuc{margin-top:.35rem;padding:.3rem .5rem;border-radius:6px;font-size:.8rem;background:#eaf7ee;color:#1f6b33}
  .sd-sonuc.sd-hata{background:#fdecec;color:#962727}
  .sd-sohbet{flex:1 1 auto;overflow:auto;padding:.7rem .8rem;display:flex;flex-direction:column;gap:.5rem}
  .sd-m{max-width:92%;padding:.5rem .7rem;border-radius:10px;white-space:normal;word-break:break-word}
  .sd-m.sd-ben{align-self:flex-end;background:#206bc4;color:#fff;white-space:pre-wrap}
  .sd-m.sd-doktor{align-self:flex-start;background:#f0f5f9}
  .sd-md h6{margin:.2rem 0;font-size:.85rem;font-weight:700}
  .sd-md p{margin:.2rem 0;white-space:pre-wrap}
  .sd-md hr{margin:.5rem 0}
  .sd-form{display:flex;gap:.4rem;padding:.6rem;border-top:1px solid #e3ebf1}
  .sd-form textarea{flex:1;resize:none;height:46px;padding:.4rem .5rem;border:1px solid #cfd9e1;border-radius:8px;background:#fff;color:inherit;font:inherit}
  .sd-form button{padding:0 .9rem;border:0;border-radius:8px;background:#206bc4;color:#fff;font-weight:600;cursor:pointer}
  .sd-oneri{display:flex;flex-wrap:wrap;gap:.3rem;padding:0 .8rem .5rem}
  .sd-oneri button{border:1px solid #cfd9e1;background:none;border-radius:999px;padding:.15rem .6rem;font-size:.75rem;color:inherit;cursor:pointer}
  .sd-alt{padding:.35rem .8rem;border-top:1px solid #e3ebf1;font-size:.72rem;color:#667085;display:flex;justify-content:space-between}
  .sd-alt a{color:inherit;text-decoration:underline}
  body.theme-dark #sdPanel{background:#0f1722;color:#e6edf3;border-color:#1f2a37}
  body.theme-dark .sd-baslik{background:#0e2a35}
  body.theme-dark #sdBtn{background:#0e7490}
  body.theme-dark .sd-sekme{border-color:#1f2a37}
  body.theme-dark .sd-sekme button.sd-on{border-bottom-color:#22d3ee}
  body.theme-dark .sd-bolum,body.theme-dark .sd-it,body.theme-dark .sd-form,body.theme-dark .sd-alt{border-color:#1f2a37}
  body.theme-dark .sd-bolum>h6{background:#131d2a}
  body.theme-dark .sd-it .sd-msj,body.theme-dark .sd-ozet{color:#98a6b8}
  body.theme-dark .sd-m.sd-doktor{background:#16212f}
  body.theme-dark .sd-m.sd-ben,body.theme-dark .sd-tarabtn,body.theme-dark .sd-form button{background:#0e7490}
  body.theme-dark .sd-form textarea{background:#0a1018;border-color:#1f2a37}
  body.theme-dark .sd-oneri button{border-color:#1f2a37}
  /* Sol menu (256px, sabit) ile cakismasin */
  /* Sol menunun en altina oturur (menu z-index 10100 oldugu icin ustte) */
  @media (min-width:768px){body.saas #sdBtn{left:14px;bottom:12px;z-index:10120;width:calc(var(--s-w,256px) - 28px);justify-content:center;border-radius:12px}body.saas #sdPanel{left:14px;bottom:64px;z-index:10121}body.saas #navbar-menu{padding-bottom:70px!important}}
  @media (max-width:560px){#sdPanel{left:8px;bottom:68px;width:calc(100vw - 16px)}#sdBtn .sd-yazi{display:none}}
</style>

<button type="button" id="sdBtn" aria-expanded="false" aria-controls="sdPanel" title="AI Sistem Doktoru">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 12.6l-7.5 7.4-7.5-7.4a5 5 0 0 1 7.5-6.6a5 5 0 0 1 7.5 6.6z"/><path d="M5 12h3l2-3 3 6 2-3h4"/></svg>
  <span class="sd-yazi">AI Sistem Doktoru</span><span class="sd-nokta" id="sdNokta"></span>
</button>

<div id="sdPanel" role="dialog" aria-label="AI Sistem Doktoru">
  <div class="sd-baslik"><b>🩺 AI Sistem Doktoru</b><button type="button" id="sdKapat" aria-label="Kapat">×</button></div>
  <div class="sd-sekme"><button type="button" class="sd-on" data-sd="tara">Tarama</button><button type="button" data-sd="sohbet">Çözüm Sohbeti</button></div>

  <div class="sd-sayfa sd-on" id="sdSayfaTara">
    <div class="sd-kaydir" id="sdSonuclar">
      <button type="button" class="sd-tarabtn" id="sdTaraBtn">Sistemi Tara ve Hataları Bul</button>
      <div class="sd-ozet" id="sdOzet">Sunucu, veritabanları, oyun API/tüneli ve son loglar gerçek zamanlı denetlenir. Hiçbir şey kendiliğinden değiştirilmez; düzeltmeyi siz onaylarsınız.</div>
      <div id="sdListe"></div>
    </div>
  </div>

  <div class="sd-sayfa" id="sdSayfaSohbet">
    <div class="sd-sohbet" id="sdMesajlar"></div>
    <div class="sd-oneri" id="sdOneri">
      <button type="button">Oyun sunucusuna bağlanamıyorum</button>
      <button type="button">API token reddediliyor</button>
      <button type="button">Sistemde sorun var mı?</button>
      <button type="button">Yazma izni hatası</button>
    </div>
    <form class="sd-form" id="sdForm"><textarea id="sdSoru" placeholder="Sorunuzu veya hata mesajını yazın/yapıştırın…" maxlength="2000"></textarea><button type="submit">Gönder</button></form>
  </div>

  <div class="sd-alt"><span>Yerleşik kural motoru + canlı tanı</span><a href="<?=base_url('Ayarlar/AiDoktor')?>">AI ayarları</a></div>
</div>

<script>
(function(){
  var URL_ = <?=json_encode(rtrim(base_url(), '/'))?>;
  var TOKEN_ADI = <?=json_encode(csrf_token())?>, TOKEN = <?=json_encode(csrf_hash())?>;
  var BOLUMLER = ['sunucu','panel_db','oyun_db','api','log'];
  var RENK = <?=json_encode($sdDurumRenk)?>;
  var $ = function(id){return document.getElementById(id);};
  var panel=$('sdPanel'), btn=$('sdBtn');

  function el(tag, cls, txt){var e=document.createElement(tag); if(cls) e.className=cls; if(txt!==undefined) e.textContent=txt; return e;}
  function kopya(metin, dugme){
    var bitti=function(){var o=dugme.textContent; dugme.textContent='Kopyalandı'; setTimeout(function(){dugme.textContent=o;},1200);};
    if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(metin).then(bitti);return;}
    var t=document.createElement('textarea'); t.value=metin; document.body.appendChild(t); t.select(); try{document.execCommand('copy');bitti();}catch(x){} document.body.removeChild(t);
  }
  function kodKutusu(metin){
    var pre=el('pre'); pre.appendChild(document.createTextNode(metin.replace(/\n+$/,'')));
    var b=el('button','sd-kop','Kopyala'); b.type='button'; b.onclick=function(){kopya(metin.replace(/\n+$/,''),b);}; pre.appendChild(b); return pre;
  }
  function satir(kap, s){
    s.split(/(\*\*[^*]+\*\*|`[^`]+`)/).forEach(function(p){
      if(/^\*\*[^*]+\*\*$/.test(p)){kap.appendChild(el('strong','',p.slice(2,-2)));}
      else if(/^`[^`]+`$/.test(p)){kap.appendChild(el('code','',p.slice(1,-1)));}
      else if(p){kap.appendChild(document.createTextNode(p));}
    });
  }
  function md(kap, metin){
    kap.className+=' sd-md';
    metin.split(/```[a-z]*\n?/).forEach(function(parca, i){
      if(i%2===1){ kap.appendChild(kodKutusu(parca)); return; }
      parca.split('\n').forEach(function(l){
        if(/^###\s/.test(l)){var h=el('h6'); satir(h,l.replace(/^###\s/,'')); kap.appendChild(h);}
        else if(/^---+$/.test(l.trim())){kap.appendChild(el('hr'));}
        else if(l.trim()!==''){var p=el('p'); satir(p,l); kap.appendChild(p);}
      });
    });
  }
  function istek(yol, veri){
    var f=new URLSearchParams(); f.append(TOKEN_ADI, TOKEN);
    Object.keys(veri||{}).forEach(function(k){f.append(k,veri[k]);});
    var ac=new AbortController(), zt=setTimeout(function(){ac.abort();},70000);
    return fetch(URL_+'/SistemDoktoru/'+yol,{method:'POST',body:f,credentials:'same-origin',signal:ac.signal,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
      .then(function(r){clearTimeout(zt); return r.text().then(function(t){var j=null; try{j=JSON.parse(t);}catch(x){} if(!j){throw new Error(r.status===403||r.status===200?'Oturum/güvenlik belirteci süresi dolmuş olabilir: sayfayı yenileyin (Ctrl+F5).':'Sunucu beklenmeyen yanıt verdi (HTTP '+r.status+').');} if(r.status>=400||j.ok===false&&!j.sonuc&&j.mesaj&&yol!=='Onar'){throw new Error(j.mesaj||('HTTP '+r.status));} return j;});})
      .catch(function(e){clearTimeout(zt); throw (e.name==='AbortError'?new Error('Zaman aşımı: sunucu 70 sn içinde yanıt vermedi.'):e);});
  }

  // ---------- tarama
  var sayac={bad:0,warn:0};
  function bolumCiz(s){
    var id='sdB_'+s.bolum, eski=$(id), kap=el('div','sd-bolum'); kap.id=id;
    kap.appendChild(el('h6','',s.baslik));
    s.items.forEach(function(it){
      var d=el('div','sd-it'), u=el('div','sd-ust'), led=el('span','sd-led'); led.style.background=RENK[it.durum]||RENK.info; led.setAttribute('data-d',it.durum);
      var g=el('div'); g.appendChild(el('div','sd-bas',it.baslik)); g.appendChild(el('div','sd-msj',it.mesaj));
      u.appendChild(led); u.appendChild(g); d.appendChild(u);
      if(it.cozum && it.durum!=='ok'){var c=el('div','sd-coz'); c.appendChild(kodKutusu(it.cozum)); g.appendChild(c);}
      if(it.onar){
        var ob=el('button','sd-onar','🔧 Otomatik Onar: '+it.onar_etiket); ob.type='button';
        ob.onclick=function(){
          if(!confirm('"'+it.onar_etiket+'" işlemi uygulanacak. Yapılandırma değişirse önce otomatik yedeği alınır. Devam edilsin mi?')) return;
          ob.disabled=true; ob.textContent='Onarılıyor…';
          istek('Onar',{id:it.onar}).then(function(j){
            var sn=el('div','sd-sonuc'+(j.ok?'':' sd-hata'),(j.ok?'✔ ':'✖ ')+j.mesaj);
            if(j.sonuc){bolumCiz(j.sonuc); var yd=$('sdB_'+j.sonuc.bolum); if(yd){var son=el('div','sd-it'); son.appendChild(sn); yd.appendChild(son);} ozetGuncelle();}
            else{g.appendChild(sn); ob.disabled=false; ob.textContent='🔧 Tekrar dene';}
          }).catch(function(e){g.appendChild(el('div','sd-sonuc sd-hata','✖ '+e.message)); ob.disabled=false; ob.textContent='🔧 Tekrar dene';});
        };
        g.appendChild(ob);
      }
      kap.appendChild(d);
    });
    if(eski) eski.replaceWith(kap); else $('sdListe').appendChild(kap);
  }
  function ozetGuncelle(){
    var bad=document.querySelectorAll('#sdListe .sd-led[data-d="bad"]').length, warn=document.querySelectorAll('#sdListe .sd-led[data-d="warn"]').length;
    $('sdOzet').textContent = (bad+warn===0)?'✅ Taramada sorun bulunmadı.':('Sonuç: '+bad+' kritik, '+warn+' uyarı. Onarılabilen sorunların yanındaki yeşil düğmeyi kullanın.');
    $('sdNokta').style.display = bad?'inline-block':'none';
  }
  function tara(){
    var b=$('sdTaraBtn'); b.disabled=true; $('sdListe').innerHTML='';
    var i=0;
    (function sonraki(){
      if(i>=BOLUMLER.length){b.disabled=false;b.textContent='Yeniden Tara';ozetGuncelle();return;}
      b.textContent='Taranıyor… ('+(i+1)+'/'+BOLUMLER.length+')';
      var bolum=BOLUMLER[i++];
      istek('Tara',{bolum:bolum}).then(function(j){bolumCiz(j.sonuc);}).catch(function(e){
        bolumCiz({bolum:bolum,baslik:bolum,items:[{id:'hata',baslik:'Bölüm taranamadı',durum:'bad',mesaj:e.message,cozum:'',onar:'',onar_etiket:''}]});
      }).then(sonraki);
    })();
  }
  $('sdTaraBtn').onclick=tara;

  // ---------- sohbet
  var mesajlar=$('sdMesajlar');
  function mesajEkle(kim, metin, not){
    var m=el('div','sd-m '+(kim==='ben'?'sd-ben':'sd-doktor'));
    if(kim==='ben'){m.textContent=metin;} else {md(m,metin); if(not){m.appendChild(el('div','sd-ozet',not));}}
    mesajlar.appendChild(m); mesajlar.scrollTop=mesajlar.scrollHeight; return m;
  }
  function sor(metin){
    metin=(metin||'').trim(); if(!metin) return;
    mesajEkle('ben',metin); $('sdSoru').value='';
    var bekle=mesajEkle('doktor','Düşünüyorum…');
    istek('Sohbet',{mesaj:metin}).then(function(j){bekle.remove(); mesajEkle('doktor',j.cevap,j.not);})
      .catch(function(e){bekle.remove(); mesajEkle('doktor','Yanıt alınamadı: '+e.message);});
  }
  $('sdForm').onsubmit=function(e){e.preventDefault(); sor($('sdSoru').value);};
  $('sdSoru').addEventListener('keydown',function(e){if(e.key==='Enter'&&!e.shiftKey){e.preventDefault(); sor(this.value);}});
  document.querySelectorAll('#sdOneri button').forEach(function(b){b.onclick=function(){sor(b.textContent);};});
  mesajEkle('doktor','Merhaba! Ben sistem doktorunuzum. Sorununuzu Türkçe yazın ya da hata mesajını yapıştırın; mevcut sistem durumuna bakıp adım adım, kopyalanabilir komutlarla çözüm vereyim.');

  // ---------- ac/kapa
  function ac(v){
    panel.classList.toggle('sd-acik',v); btn.setAttribute('aria-expanded',v?'true':'false');
    try{localStorage.setItem('sd_acik',v?'1':'0');}catch(x){}
  }
  btn.onclick=function(){ac(!panel.classList.contains('sd-acik'));};
  $('sdKapat').onclick=function(){ac(false);};
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&panel.classList.contains('sd-acik')&&!document.querySelector('.modal.show'))ac(false);});
  document.querySelectorAll('.sd-sekme button').forEach(function(b){b.onclick=function(){
    document.querySelectorAll('.sd-sekme button').forEach(function(x){x.classList.toggle('sd-on',x===b);});
    $('sdSayfaTara').classList.toggle('sd-on',b.dataset.sd==='tara'); $('sdSayfaSohbet').classList.toggle('sd-on',b.dataset.sd==='sohbet');
  };});
  try{ if(localStorage.getItem('sd_acik')==='1') ac(true); }catch(x){}
})();
</script>
