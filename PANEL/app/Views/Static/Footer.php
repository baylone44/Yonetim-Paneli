<footer class="footer footer-transparent d-print-none">
  <div class="container">
    <div class="row text-center align-items-center flex-row-reverse">
      <div class="col-12 mt-3 mt-lg-0">
        <ul class="list-inline list-inline-dots mb-0">
          <li class="list-inline-item">
            <?=$ayarFooterYazisi->setting_content?>
          </li>
        </ul>
      </div>
    </div>
  </div>
</footer>
</div>
</div>
<div class="site_loading">
  <div class="sk-chase">
    <div class="sk-chase-dot"></div>
    <div class="sk-chase-dot"></div>
    <div class="sk-chase-dot"></div>
    <div class="sk-chase-dot"></div>
    <div class="sk-chase-dot"></div>
    <div class="sk-chase-dot"></div>
  </div>
</div>
<script src="<?=base_url('assets/js/jquery.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/jquery.dataTables.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/dataTables.bootstrap5.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/tabler.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/toastr.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/sweetalert2.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/select2.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/jquery.fancybox.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/js/jquery.nestable.min.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/libs/choices.js/public/assets/scripts/choices.js').'?'.versionKey?>"></script>
<script src="<?=base_url('assets/libs/ckeditor/ckeditor.js').'?'.versionKey?>"></script>
<script type="text/javascript">
$(document).ready(function() {
  const url = $('body').data('url');
  IslemKayitiSayisi();
  setInterval(IslemKayitiSayisi,30000);
  function IslemKayitiSayisi() {
    $.ajax({
      type: "get",
      url: url+"/IslemKayitlari/IslemKayitiSayisi",
      success: function(response){
        if (response.error) {
          toastr["error"](response.error);
        }else {
          if (response.islemKayitiSayisi) {
            $('.islemKayitiSayisi').text(response.islemKayitiSayisi);
            $('.islemKayitiSayisi').removeClass('d-none');
          }else {
            $('.islemKayitiSayisi').addClass('d-none');
          }
        }
      },
      dataType: "json"
    });
  }
  $('.sonIslemKayitlariGetir').on('show.bs.dropdown',function(e){
    $.ajax({
      type: "get",
      url: url+"/IslemKayitlari/SonIslemKayitlari",
      success: function(response){
        if (response.sonIslemKayitlari==null) {
          $('.islemKayitlari').html('<div class="card-body text-center"><?=lang('Genel.henuzIslemKaydiYok')?></div>');
        }else {
          $('.islemKayitlari').html('');
          $.each(response.sonIslemKayitlari, function(index, val) {
            $('.islemKayitlari').append('<div class="card-body p-3 pb-2 pt-2"> \
            <a class="text-dark text-decoration-none" href="'+val.link+'" target="_blank">'+val.text+'</a> \
            <br><small class="text-secondary mt-2 mb-0" style="font-size:11px">'+val.time+'</small> \
            </div>');
          });
          $('.islemKayitiSayisi').addClass('d-none');
        }
      },
      dataType: "json"
    });
  });
  $('.OnBellekleriTemizle').on('click',function(e) {
    Swal.fire({
      title: "<?=lang('Genel.onBellekleriTemizle')?>",
      text:"<?=lang('Genel.onBellekleriTemizleNot')?>",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#DD6B55",
      confirmButtonText: "<?=lang('Genel.temizle')?>",
      cancelButtonText: "<?=lang('Genel.iptal')?>",
      closeOnConfirm: !1,
      closeOnCancel: !1
    })
    .then((result) => {
      if (result.value) {
        window.location.href = $(this).attr('href');
      }
    });
    e.preventDefault();
  });
  $(".OyuncuAra").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/Ara",
      contentType: false,
      processData: false,
      data: data,
      beforeSend: function(){
        $(".site_loading").show();
      },
      success: function(response){
        if (response.error) {
          toastr["error"](response.error);
        }else {
          window.location.href = response.link;
        }
      },
      complete: function(){
        $(".site_loading").hide();
      },
      dataType: "json"
    })
    .fail(function(response) {
      toastr["error"](response.responseJSON.message);
    });
    e.preventDefault();
  });
});
<?php $alert = session()->getFlashdata('alert')  ?>
<?php if ($alert): ?>
toastr["<?=$alert['type']?>"]("<?=$alert['text']?>");
<?php endif; ?>
</script>
<?php if (isset($viewFolder)): ?>
  <?php $uri = 'assets/js/ajax/'.$viewFolder.'/'.service('router')->methodName().'.js'; ?>
  <?php if (file_exists(FCPATH.'/'.$uri)): ?>
    <script src="<?=base_url($uri).'?'.versionKey.'.'.(int)@filemtime(FCPATH.'/'.$uri)?>"></script>
  <?php endif; ?>
<?php endif; ?>
<script type="text/javascript">
$(document).ready(function() {
  var hash = window.location.hash;
  hash && $('ul.nav a[href="' + hash + '"]').tab('show');

  $('.nav-tabs a').click(function (e) {
    if (
      window.location.pathname.indexOf('Canavar/Index')==-1
      && window.location.pathname.indexOf('Esya/Index')==-1
      && window.location.pathname.indexOf('NPC/Index')==-1
    ) {
      $(this).tab('show');
      var scrollmem = $('body').scrollTop();
      window.location.hash = this.hash;
      $('html,body').scrollTop(scrollmem);
    }
  });
});
</script>
<script id="menu-row-js">
(function(){
  /* sol menu (masaustu): alt menuler menunun SAGINA, asagi dogru acilir */
  function side(menu){
    var nav=document.getElementById("navbar-menu");
    if(!nav||!menu.classList.contains("show")) return;
    var p=menu.parentElement,t=null,kids=p.children;
    for(var i=0;i<kids.length;i++){
      var el=kids[i];
      if(el!==menu&&el.matches&&el.matches("[data-bs-toggle=dropdown],[data-toggle=dropdown],.dropdown-toggle")) t=el;
    }
    if(!t) return;
    var pm=p.closest(".dropdown-menu"), r=t.getBoundingClientRect();
    var left=(pm?pm.getBoundingClientRect().right:nav.getBoundingClientRect().right)+6;
    var h=menu.offsetHeight||80, top=r.top-6;
    if(top+h>window.innerHeight-10) top=Math.max(10,window.innerHeight-10-h);
    menu.style.setProperty("position","fixed","important");
    menu.style.setProperty("top",top+"px","important");
    menu.style.setProperty("left",left+"px","important");
    menu.style.setProperty("right","auto","important");
    menu.style.setProperty("bottom","auto","important");
    menu.style.setProperty("transform","none","important");
    menu.style.setProperty("margin","0","important");
    menu.style.setProperty("z-index","100000","important");
  }
  function sideAktif(menu){ return window.innerWidth>=768 && menu.closest("#navbar-menu"); }
  function place(menu){
    if(!menu.classList.contains("show")) return;
    if(sideAktif(menu)) return;
    var p=menu.parentElement;
    if(!p||!p.closest(".dropdown-menu")) return;
    var t=null,kids=p.children;
    for(var i=0;i<kids.length;i++){
      var el=kids[i];
      if(el!==menu&&el.matches&&el.matches("[data-bs-toggle=dropdown],[data-toggle=dropdown],.dropdown-toggle")) t=el;
    }
    if(!t) return;
    var r=t.getBoundingClientRect(), w=menu.offsetWidth||220, h=menu.offsetHeight||80;
    var left=r.left; if(left+w>window.innerWidth-8) left=Math.max(8,window.innerWidth-w-8);
    var top=r.bottom+2; if(top+h>window.innerHeight-8&&r.top>h+8) top=r.top-h-2;
    menu.style.setProperty("position","fixed","important");
    menu.style.setProperty("top",top+"px","important");
    menu.style.setProperty("left",left+"px","important");
    menu.style.setProperty("right","auto","important");
    menu.style.setProperty("bottom","auto","important");
    menu.style.setProperty("transform","none","important");
    menu.style.setProperty("margin","0","important");
    menu.style.setProperty("z-index","100000","important");
  }
  function scan(){
    var list=document.querySelectorAll(".dropdown-menu .dropdown-menu.show");
    for(var i=0;i<list.length;i++) place(list[i]);
    /* sol menu: alt menuler artik sagda degil, ana menunun hemen altinda (akordeon) acilir */
  }
  document.addEventListener("shown.bs.dropdown",function(){scan();setTimeout(scan,50);setTimeout(scan,200);});
  document.addEventListener("click",function(){setTimeout(scan,0);setTimeout(scan,80);},true);
  var _nv=document.getElementById("navbar-menu"); if(_nv) _nv.addEventListener("scroll",scan,{passive:true});
  window.addEventListener("resize",scan);
})();
</script>
<script id="menu-ikon-js">
/* ikonu olmayan alt menu baglantilarina, adres/metne gore uygun ikon ekler */
(function(){
  var I={
    liste:'<path d="M9 6h11M9 12h11M9 18h11M5 6h.01M5 12h.01M5 18h.01"/>',
    ekle:'<path d="M12 5v14M5 12h14"/>',
    ara:'<circle cx="10" cy="10" r="6"/><path d="m21 21-6-6"/>',
    ayar:'<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
    kayit:'<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
    takvim:'<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>',
    canavar:'<circle cx="12" cy="12" r="8"/><path d="M9 10h.01M15 10h.01M9 15c1 1 5 1 6 0"/>',
    kisi:'<circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/>',
    market:'<path d="M4 7h16l-1.5 11a2 2 0 0 1-2 1.7H7.5a2 2 0 0 1-2-1.7z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
    varsayilan:'<circle cx="12" cy="12" r="9"/><path d="M9 12h6m-3-3 3 3-3 3"/>'
  };
  function sec(k){
    k=k.toLowerCase();
    if(/ekle|yeni|olustur|kayit-ekle/.test(k)) return 'ekle';
    if(/(^|[^a-z])ara([^a-z]|$)|arama|search|bul/.test(k)) return 'ara';
    if(/ayar|setting|tanim|yapilandir/.test(k)) return 'ayar';
    if(/log|kayit|islem|gecmis|rapor/.test(k)) return 'kayit';
    if(/takvim|etkinlik|event|gun/.test(k)) return 'takvim';
    if(/canavar|monster|mob|boss|drop/.test(k)) return 'canavar';
    if(/oyuncu|hesap|karakter|kullanici|player|account|gm|lonca/.test(k)) return 'kisi';
    if(/market|vitrin|magaza|shop|satis/.test(k)) return 'market';
    if(/index|liste|list/.test(k)) return 'liste';
    return 'varsayilan';
  }
  function ekle(){
    var a=document.querySelectorAll("#navbar-menu .dropdown-item");
    for(var i=0;i<a.length;i++){
      var x=a[i]; if(x.querySelector("svg")) continue;
      var h=(x.getAttribute("href")||"")+" "+(x.textContent||"");
      h=h.replace(/İ/g,"i").replace(/ı/g,"i").replace(/ş/g,"s").replace(/ğ/g,"g").replace(/ü/g,"u").replace(/ö/g,"o").replace(/ç/g,"c");
      var sp=document.createElement("span");
      sp.className="nav-link-icon cc-mi d-inline-block";
      sp.innerHTML='<svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">'+I[sec(h)]+'</svg>';
      x.insertBefore(sp,x.firstChild);
    }
  }
  /* sol menu: ic ice alt menuyu ac/kapat (Bootstrap ust menuyu kapattigi icin elle yonetilir) */
  /* Bootstrap 5.0 delege tiklamalari yakalama fazinda dinler; window yakalamasi onlardan once calisir */
  window.addEventListener("click",function(e){
    var t=e.target.closest&&e.target.closest("#navbar-menu .dropdown-menu .dropdown-toggle");
    if(!t) return;
    var m=t.parentElement.querySelector(":scope > .dropdown-menu");
    if(!m) return;
    e.preventDefault(); e.stopImmediatePropagation();
    var acik=m.classList.contains("show");
    var ust=t.closest(".dropdown-menu").querySelectorAll(".dropdown-menu.show");
    for(var i=0;i<ust.length;i++){ ust[i].classList.remove("show"); var tg=ust[i].parentElement.querySelector(":scope > .dropdown-toggle"); if(tg){tg.classList.remove("show");tg.setAttribute("aria-expanded","false");} }
    if(!acik){ m.classList.add("show"); t.classList.add("show"); t.setAttribute("aria-expanded","true"); document.dispatchEvent(new Event("shown.bs.dropdown")); }
  },true);
  if(document.readyState==="loading") document.addEventListener("DOMContentLoaded",ekle); else ekle();
})();
</script>
<?php if (session('user_id') && session('is_admin')) { echo view('partials/ai_doktor_widget'); } ?>
</body>
</html>
