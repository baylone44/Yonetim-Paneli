<?php
/** 3. tur: eşya / canavar arama kutusu (sonuçlarda ikon). Bir kez eklenir. */
if (!empty($GLOBALS['__t3_ortak'])) { return; }
$GLOBALS['__t3_ortak'] = true;
?>
<style>
  .t3-ara{position:relative}
  .t3-sonuc{position:absolute;z-index:1060;left:0;right:0;top:100%;max-height:260px;overflow:auto;background:var(--tblr-bg-surface,#fff);border:1px solid var(--tblr-border-color,#e6e8ec);border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.18);display:none}
  .t3-sonuc.ac{display:block}
  .t3-sonuc div{display:flex;align-items:center;gap:.5rem;padding:.3rem .6rem;cursor:pointer;font-size:.85rem}
  .t3-sonuc div:hover{background:rgba(32,107,196,.1)}
  .t3-sonuc img{width:28px;height:28px;object-fit:contain;image-rendering:pixelated}
  .t3-slot{display:inline-flex;align-items:center;gap:.4rem;padding:.25rem .5rem;border:1px solid var(--tblr-border-color,#e6e8ec);border-radius:8px;margin:.15rem;font-size:.82rem}
  .t3-slot img{width:32px;height:32px;object-fit:contain;image-rendering:pixelated}
  .t3-slot button{border:0;background:none;color:#dc2626;font-weight:700;cursor:pointer;padding:0 .2rem}
  .t3-tas{display:inline-flex;flex-direction:column;align-items:center;width:74px;padding:.35rem;margin:.15rem;border:1px solid var(--tblr-border-color,#e6e8ec);border-radius:8px;cursor:pointer;font-size:.68rem;text-align:center;line-height:1.15}
  .t3-tas img{width:32px;height:32px;object-fit:contain;image-rendering:pixelated}
  .t3-tas:hover{border-color:#206bc4;background:rgba(32,107,196,.08)}
  .t3-tas.sec{opacity:.4;cursor:default}
  body.theme-dark .t3-sonuc{background:#0f1722;border-color:#1f2a37;color:#e6edf3}
  body.theme-dark .t3-sonuc div:hover,body.theme-dark .t3-tas:hover{background:rgba(34,211,238,.1);border-color:#22d3ee}
  body.theme-dark .t3-slot,body.theme-dark .t3-tas{border-color:#1f2a37;background:#0a121c;color:#e6edf3}
  .t3-sekme{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.8rem}
  .t3-sekme button{border:1px solid var(--tblr-border-color,#e6e8ec);background:transparent;color:inherit;border-radius:999px;padding:.25rem .9rem;font-weight:600;font-size:.85rem;cursor:pointer}
  .t3-sekme button.on{background:#206bc4;border-color:#206bc4;color:#fff}
  body.theme-dark .t3-sekme button{border-color:#2b3a4b;color:#cbd5e1}
  body.theme-dark .t3-sekme button.on{background:#22d3ee;border-color:#22d3ee;color:#06202a}
  .t3-sayi{width:92px}
</style>
<script>
window.T3 = (function(){
  /* kutu: <input>; url(q) -> sorgu nesnesi; sec(x) -> secim geri cagrisi. Sonuc: {vnum, ad, ikon?} */
  function ara(input, url, params, sec){
    var $=jQuery, $i=$(input), kutu=$('<div class="t3-sonuc"></div>'), zam;
    $i.parent().addClass('t3-ara').append(kutu);
    function git(){
      var q=$.trim($i.val()); if(q.length<1){ kutu.removeClass('ac').empty(); return; }
      T2.get(url, $.extend({q:q}, params&&params()), function(e,r){
        if(e||!r.ok){ kutu.html('<div>'+T2.esc(e||r.mesaj)+'</div>').addClass('ac'); return; }
        var h=''; (r.sonuc||[]).forEach(function(x,k){ h+='<div data-k="'+k+'">'+(x.ikon?'<img src="'+T2.esc(x.ikon)+'" onerror="this.style.visibility=\'hidden\'">':'')+'<span><b>'+x.vnum+'</b> · '+T2.esc(x.ad)+(x.seviye?' (Lv '+x.seviye+')':'')+'</span></div>'; });
        kutu.data('s', r.sonuc||[]).html(h||'<div class="text-muted">Sonuç yok</div>').addClass('ac');
      });
    }
    $i.on('input',function(){ clearTimeout(zam); zam=setTimeout(git,220); });
    kutu.on('mousedown','div[data-k]',function(e){ e.preventDefault(); var x=kutu.data('s')[$(this).data('k')]; kutu.removeClass('ac'); $i.val(''); sec(x); });
    $i.on('blur',function(){ setTimeout(function(){ kutu.removeClass('ac'); },150); });
  }
  return {ara:ara};
})();
</script>
