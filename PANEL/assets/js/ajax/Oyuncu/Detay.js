$(document).ready(function(){
  const url = $('body').data('url');
  $(".EPostaDegistir").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/EPostaDegistir",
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
          toastr["success"](response.success);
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
  $(".TelefonDegistir").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/TelefonDegistir",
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
          toastr["success"](response.success);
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
  $(".SifreDegistir").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/SifreDegistir",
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
          toastr["success"](response.success);
          $('[name="password"]').val('');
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
  $(".BayrakDegistir").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/BayrakDegistir",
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
          toastr["success"](response.success);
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
  $(".HesabiBanla").on("submit", function(e){
    var data = new FormData(this);
    data.append('ban_sebebi', $('textarea[name="ban_sebebi"]').val() || '');
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/HesabiBanla",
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
          location.reload();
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
  $(".HesabiAc").on("submit", function(e){
    var data = new FormData(this);
    data.append('acilis_sebebi', $('textarea[name="acilis_sebebi"]').val() || '');
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/HesabiAc",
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
          location.reload();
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
  $(".EPostaGonder").on("submit", function(e){
    var ban_sebebi = $('[name="ban_sebebi"]').val();
    var acilis_sebebi = $('[name="acilis_sebebi"]').val();
    $('.EPostaGonder [name="ban_sebebi"]').val(ban_sebebi);
    $('.EPostaGonder [name="acilis_sebebi"]').val(acilis_sebebi);
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/EPostaGonder",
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
          toastr["success"](response.success);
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
  var dataTableNesneMarket = false;
  $('[href="#nesneMarket"]').on('show.bs.tab',function(e) {
    if (dataTableNesneMarket==false) {
      dataTableNesneMarket = $('#ajax-nesne-market').DataTable({
        "processing":true,
        "serverSide":true,
        "dom": 'tpl',
        "sPaginationType": "simple",
        "language": {
          "url":url+"/assets/js/tr.json"
        },
        "searching": false,
        "ajax":{
          url:$('#ajax-nesne-market').data('url'),
          data: function ( d ) {
            d.search = {
              value : $('[name="nesneMarketSearch"]').val()
            }
          },
          type:"POST"
        },
      });
      $('[name="nesneMarketSearch"]').on('keyup',function(){
        dataTableNesneMarket.ajax.reload();
      });
    }
  });
});

/* ===== Oyuncu & Karakter Yonetim Merkezi - hesap sayfasi eklemeleri ===== */
$(document).ready(function(){
  if (typeof OPY === 'undefined') { return; }
  var kf  = $('#opyKonfig');
  var aid = kf.data('account');
  var pid = kf.data('pid');
  OPY.tipInit();

  // kopyala
  $(document).on('click','.opy-copy',function(){ OPY.copy($(this).data('copy')); });

  // EP / EM hizli islem
  $('.opy-preset').on('click',function(){ $('#opyEpEmForm [name="miktar"]').val($(this).data('v')); });
  $('#opyEpEmUygula').on('click',function(){
    var f = $('#opyEpEmForm');
    var tur = f.find('[name="tur"]:checked').val(), islem = f.find('[name="islem"]:checked').val(), miktar = parseInt(f.find('[name="miktar"]').val(),10);
    if (!miktar || miktar < 1) { toastr.error('Geçerli bir miktar girin'); return; }
    var btn = this;
    OPY.confirmThen(tur.toUpperCase()+' bakiyesi '+OPY.fmt(miktar)+' '+(islem==='artir'?'artırılacak':'azaltılacak')+'.',function(){
      OPY.post('EpEmDegistir',{id:aid,tur:tur,islem:islem,miktar:miktar},function(r){
        $(tur==='ep' ? '#opyEp' : '#opyEm').text(OPY.fmt(r.yeni));
        f.find('[name="miktar"]').val('');
      },btn);
    });
  });

  // silme kodu
  $('#opyKodGoster').on('click',function(){
    var el = $('#opySilmeKodu'), gizli = el.text().indexOf('•')===0;
    el.text(gizli ? el.data('kod') : '•••••••');
    $(this).text(gizli ? 'Gizle' : 'Göster');
  });
  $('#opyKodUret').on('click',function(){
    var btn = this;
    OPY.confirmThen('Hesabın karakter silme kodu yenilenecek. Eski kod geçersiz olur.',function(){
      OPY.post('SilmeKoduUret',{id:aid},function(r){
        $('#opySilmeKodu').data('kod',r.kod).text(r.kod);
        $('#opyKodGoster').text('Gizle');
      },btn);
    });
  });

  // depo & nesne market (hesap deposu)
  OPY.lazyOnce('#depo',function(){
    $.getJSON($('body').data('url')+'/Oyuncu/DepoGorunum/'+pid,function(d){
      if (d.error) { $('.opy-depo').html('<div class="opy-empty">'+OPY.esc(d.error)+'</div>'); return; }
      OPY.renderDepo($('.opy-depo'),d);
    });
  });

  // pazar & ticaret
  if ($('#ajax-ticaret').length) {
    OPY.lazyOnce('#ticaret',function(){ OPY.ticaretTablosu('#ajax-ticaret',$('#ajax-ticaret').data('url'),'#ticaretAra'); });
  }
  OPY.lazyOnce('#banGecmisi',function(){ OPY.banGecmisi($('.opy-bg'),aid); });
  OPY.lazyOnce('#yanHesaplar',function(){ OPY.yanHesaplar($('.opy-yh'),aid); });
});
