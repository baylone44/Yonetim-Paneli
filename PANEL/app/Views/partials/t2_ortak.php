<?php
/** 2. tur sayfalari icin ortak stil + JS yardimcilari (bir kez eklenir). */
if (!empty($GLOBALS['__t2_ortak'])) { return; }
$GLOBALS['__t2_ortak'] = true;
?>
<style>
  .t2-kart{border:1px solid var(--tblr-border-color,#e6e8ec);border-radius:12px;background:var(--tblr-bg-surface,#fff);margin-bottom:1rem;overflow:hidden}
  .t2-kart>.t2-bas{padding:.75rem 1.1rem;border-bottom:1px solid var(--tblr-border-color,#e6e8ec);display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
  .t2-kart>.t2-bas h3{margin:0;font-size:.98rem;font-weight:700;flex:1 1 auto}
  .t2-kart>.t2-ic{padding:1rem 1.1rem}
  .t2-ikon{width:32px;height:32px;object-fit:contain;image-rendering:pixelated;background:rgba(127,127,127,.1);border-radius:6px;border:1px solid var(--tblr-border-color,#e6e8ec)}
  .t2-chip{display:inline-flex;align-items:center;gap:.35rem;padding:.15rem .6rem;border-radius:999px;font-size:.78rem;font-weight:600;color:#fff}
  .t2-not{border-radius:10px;padding:.7rem .95rem;font-size:.88rem;border:1px solid;margin-bottom:1rem}
  .t2-not.uyari{background:#fffbeb;border-color:#fde68a;color:#92400e}
  .t2-not.tehlike{background:#fef2f2;border-color:#fecaca;color:#991b1b}
  .t2-not.bilgi{background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a}
  .t2-not.ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
  body.theme-dark .t2-not.uyari{background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.35);color:#fbbf6a}
  body.theme-dark .t2-not.tehlike{background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.35);color:#fca5a5}
  body.theme-dark .t2-not.bilgi{background:rgba(59,130,246,.1);border-color:rgba(59,130,246,.35);color:#93c5fd}
  body.theme-dark .t2-not.ok{background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.35);color:#6ee7b7}
  .t2-tablo td,.t2-tablo th{vertical-align:middle}
  .t2-mono{font-family:ui-monospace,Consolas,monospace;font-size:.82rem}
  .t2-arac{display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.8rem;font-size:.85rem}
  .t2-arac select,.t2-arac input{display:inline-block;width:auto;min-width:64px}
  .t2-tablo thead th{font-size:.72rem;letter-spacing:.04em;text-transform:uppercase;color:var(--tblr-secondary,#6b7686);white-space:nowrap}
  .t2-tablo td{padding:.45rem .75rem}
  .t2-tablo td strong{white-space:nowrap}
  .t2-tablo th:first-child,.t2-tablo td:first-child{text-align:left}
  .t2-sil{width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:6px}
  .t2-alt{display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;font-size:.82rem;color:var(--tblr-secondary,#6b7686);margin-top:.6rem}
  .t2-sayfa{display:flex;gap:.2rem;flex-wrap:wrap}
  .t2-sayfa button{border:1px solid var(--tblr-border-color,#e6e8ec);background:transparent;color:inherit;border-radius:4px;min-width:28px;height:26px;font-size:.78rem;padding:0 .4rem;cursor:pointer}
  .t2-sayfa button.on{background:#206bc4;border-color:#206bc4;color:#fff}
  .t2-sayfa button:disabled{opacity:.4;cursor:default}
  /* ---- koyu tema: panelin theme-dark paleti ---- */
  body.theme-dark .t2-kart{background:#0f1722;border-color:#1f2a37;color:#e6edf3;box-shadow:0 6px 18px rgba(0,0,0,.25)}
  body.theme-dark .t2-kart>.t2-bas{border-bottom-color:#1f2a37;background:linear-gradient(180deg,#131e2b,#0f1722)}
  body.theme-dark .t2-kart>.t2-bas h3{color:#f2f4f7}
  body.theme-dark .t2-tablo,body.theme-dark .t2-tablo>:not(caption)>*>*{--tblr-table-bg:transparent;color:#e6edf3;border-color:#1f2a37;background-color:transparent}
  body.theme-dark .t2-tablo thead th{background:#131e2b!important;color:#98a8bb}
  body.theme-dark .t2-tablo tbody tr:hover>*{background:rgba(34,211,238,.06)!important}
  body.theme-dark .t2-kart .form-control,body.theme-dark .t2-kart .form-select,body.theme-dark .t2-kart textarea,
  body.theme-dark .modal-content .form-control,body.theme-dark .modal-content .form-select{background-color:#0a121c!important;border-color:#2b3a4b!important;color:#f2f4f7!important}
  body.theme-dark .t2-kart .form-control::placeholder,body.theme-dark .modal-content .form-control::placeholder{color:#64748b!important}
  body.theme-dark .t2-kart .form-control:focus,body.theme-dark .t2-kart .form-select:focus,body.theme-dark .modal-content .form-control:focus{border-color:#22d3ee!important;box-shadow:0 0 0 .15rem rgba(34,211,238,.18)}
  body.theme-dark .t2-kart .input-group-text{background:#131e2b;border-color:#2b3a4b;color:#98a8bb}
  body.theme-dark .t2-kart .btn-outline-primary,body.theme-dark .t2-kart .btn-outline-secondary{color:#22d3ee;border-color:#2b3a4b;background:transparent}
  body.theme-dark .t2-kart .btn-outline-primary:hover,body.theme-dark .t2-kart .btn-outline-secondary:hover{background:rgba(34,211,238,.12);border-color:#22d3ee}
  body.theme-dark .t2-kart .btn-outline-danger{color:#f87171;border-color:rgba(248,113,113,.45)}
  body.theme-dark .t2-kart .btn-primary{background:#22d3ee;border-color:#22d3ee;color:#06202a}
  body.theme-dark .t2-kart .form-check-input{background-color:#0a121c;border-color:#2b3a4b}
  body.theme-dark .t2-kart .form-check-input:checked{background-color:#22d3ee;border-color:#22d3ee}
  body.theme-dark .t2-arac,body.theme-dark .t2-alt{color:#98a8bb}
  body.theme-dark .t2-sayfa button{border-color:#2b3a4b;color:#cbd5e1}
  body.theme-dark .t2-sayfa button.on{background:#22d3ee;border-color:#22d3ee;color:#06202a;font-weight:700}
  body.theme-dark .t2-ikon{background:#0a121c;border-color:#1f2a37}
  body.theme-dark .text-muted{color:#98a8bb!important}
  body.theme-dark .modal-content{background:#0f1722;color:#f2f4f7;border:1px solid #1f2a37}
  body.theme-dark .modal-header{border-bottom-color:#1f2a37}
  body.theme-dark .modal-header .btn-close{filter:invert(1) grayscale(1)}
  body.theme-dark .t2-kart code,body.theme-dark .t2-mono{color:#cbd5e1}
  body.theme-dark .t2-kart .badge.bg-blue-lt,body.theme-dark .t2-kart .badge.bg-green-lt,body.theme-dark .t2-kart .badge.bg-azure-lt{background:rgba(34,211,238,.14)!important;color:#67e8f9!important}
</style>
<script>
window.T2 = (function(){
  var csrfName = '<?=csrf_token()?>', csrfHash = '<?=csrf_hash()?>';
  function esc(s){ return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function bildir(ok, msg){
    if (window.Swal) { Swal.fire({icon: ok?'success':'error', title: ok?'Başarılı':'Hata', text: msg||'', timer: ok?1800:undefined}); return; }
    if (window.iziToast) { (ok?iziToast.success:iziToast.error)({message: msg||'', position:'topRight'}); return; }
    alert(msg||'');
  }
  function post(url, data, cb){
    data = data || {}; data[csrfName] = csrfHash;
    jQuery.ajax({url:url, type:'POST', data:data, dataType:'json'}).done(function(r){
      if (r && r.csrf) csrfHash = r.csrf; cb(null, r||{});
    }).fail(function(x){
      var m='İstek başarısız ('+x.status+')'; try{var j=JSON.parse(x.responseText); m=j.mesaj||m; if(j.csrf) csrfHash=j.csrf;}catch(e){}
      cb(m, null);
    });
  }
  function get(url, data, cb){
    jQuery.ajax({url:url, type:'GET', data:data||{}, dataType:'json'}).done(function(r){ cb(null,r||{}); })
      .fail(function(x){ var m='İstek başarısız ('+x.status+')'; try{m=JSON.parse(x.responseText).mesaj||m;}catch(e){} cb(m,null); });
  }
  function hazir(fn){ (function w(){ if (window.jQuery) { jQuery(fn); } else { setTimeout(w, 60); } })(); }
  var SIL_IKON='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3h6v3"/></svg>';
  /* Ortak liste: kok icinde .t2-boy (select), .t2-q (arama), .t2-govde (tbody), .t2-bilgi, .t2-sayfa bulunur */
  function tablo(kok, o){
    var K=jQuery(kok), veri=[], st={s:1,boy:+(K.find('.t2-boy').val()||10),q:''}, zam;
    function ciz(){
      var q=st.q.toLowerCase(), f=veri.filter(function(x){ return !q||o.ara(x,q); });
      var topl=f.length, sayfa=Math.max(1,Math.ceil(topl/st.boy)); if(st.s>sayfa) st.s=sayfa;
      var bas=(st.s-1)*st.boy, dilim=f.slice(bas,bas+st.boy), h='';
      dilim.forEach(function(x){ h+=o.satir(x); });
      K.find('.t2-govde').html(h||'<tr><td colspan="'+(o.kolon||3)+'" class="text-center text-muted py-3">'+(o.bos||'Kayıt yok')+'</td></tr>');
      K.find('.t2-bilgi').text(topl?(topl+' kayıttan '+(bas+1)+'–'+(bas+dilim.length)+' arası gösteriliyor'):'0 kayıt');
      var p='<button data-s="'+(st.s-1)+'"'+(st.s<=1?' disabled':'')+'>Önceki</button>', ilk=Math.max(1,st.s-2), son=Math.min(sayfa,ilk+4); ilk=Math.max(1,son-4);
      for(var i=ilk;i<=son;i++) p+='<button data-s="'+i+'"'+(i===st.s?' class="on"':'')+'>'+i+'</button>';
      p+='<button data-s="'+(st.s+1)+'"'+(st.s>=sayfa?' disabled':'')+'>Sonraki</button>';
      K.find('.t2-sayfa').html(p);
    }
    K.on('change','.t2-boy',function(){ st.boy=+this.value; st.s=1; ciz(); });
    K.on('input','.t2-q',function(){ var v=this.value; clearTimeout(zam); zam=setTimeout(function(){ st.q=v.trim(); st.s=1; ciz(); },200); });
    K.on('click','.t2-sayfa button',function(){ if(this.disabled) return; st.s=+jQuery(this).data('s'); ciz(); });
    return {ver:function(a){ veri=a||[]; ciz(); }, yenile:ciz, veri:function(){ return veri; }};
  }
  /* Modal: bootstrap global varsa onu, yoksa jQuery eklentisini, yoksa elle ac/kapat */
  var bd=null;
  function modalAc(el){
    if(typeof el==='string') el=document.querySelector(el); if(!el) return;
    if(el.parentNode!==document.body) document.body.appendChild(el);
    var B=window.bootstrap;
    if(B&&B.Modal){ (B.Modal.getOrCreateInstance?B.Modal.getOrCreateInstance(el):new B.Modal(el)).show(); return; }
    if(jQuery.fn&&typeof jQuery.fn.modal==='function'){ jQuery(el).modal('show'); return; }
    el.style.display='block'; el.classList.add('show'); el.removeAttribute('aria-hidden'); document.body.classList.add('modal-open');
    if(!bd){ bd=document.createElement('div'); bd.className='modal-backdrop fade show'; }
    document.body.appendChild(bd); el.__t2=true;
  }
  function modalKapat(el){
    if(typeof el==='string') el=document.querySelector(el); if(!el) return;
    var B=window.bootstrap;
    if(B&&B.Modal){ var i=B.Modal.getInstance&&B.Modal.getInstance(el); if(i){ i.hide(); return; } }
    if(jQuery.fn&&typeof jQuery.fn.modal==='function'&&!el.__t2){ jQuery(el).modal('hide'); return; }
    el.style.display='none'; el.classList.remove('show'); el.setAttribute('aria-hidden','true'); document.body.classList.remove('modal-open'); if(bd&&bd.parentNode) bd.parentNode.removeChild(bd); el.__t2=false;
  }
  document.addEventListener('click',function(e){
    var k=e.target.closest&&e.target.closest('[data-bs-dismiss="modal"]'); if(!k) return;
    var m=k.closest('.modal'); if(m&&m.__t2) modalKapat(m);
  });
  document.addEventListener('click',function(e){
    var b=e.target.closest&&e.target.closest('.t2-uygula'); if(!b) return;
    if(b.disabled) return; b.disabled=true; var t=b.textContent; b.textContent='Yazılıyor…';
    post(b.getAttribute('data-url'),{},function(err,r){ b.disabled=false; b.textContent=t; bildir(!err&&r.ok, err||r.mesaj); });
  });
  return {esc:esc, bildir:bildir, post:post, get:get, hazir:hazir, tablo:tablo, silIkon:SIL_IKON, modalAc:modalAc, modalKapat:modalKapat, token:function(){return {ad:csrfName, deger:csrfHash};}};
})();
</script>
