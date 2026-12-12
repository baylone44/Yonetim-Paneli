$(document).ready(function(){
  const url = $('body').data('url');
  const pid = $('[name="id"]').val();
  $(".KarakterKurtar").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/KarakterKurtar",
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
  $(".KarakterDusur").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/KarakterDusur",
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
  /* ===== Yonetim Merkezi: envanter / depo / mudahale araclari ===== */
  var kf        = $('#opyKonfig');
  var accountId = kf.data('account');
  OPY.tipInit();
  $(document).on('click','.opy-copy',function(){ OPY.copy($(this).data('copy')); });

  OPY.lazyOnce('#envanter',function(){
    $.ajax({url:url+'/Oyuncu/EnvanterGorunum/'+pid,dataType:'json',cache:false}).done(function(d){
      if (d.error) { $('.opy-env').html('<div class="opy-empty">'+OPY.esc(d.error)+'</div>'); return; }
      OPY.renderEnvanter($('.opy-env'),d);
    });
  });
  OPY.lazyOnce('#depoVeNesneMarket',function(){
    $.ajax({url:url+'/Oyuncu/DepoGorunum/'+pid,dataType:'json',cache:false}).done(function(d){
      if (d.error) { $('.opy-depo').html('<div class="opy-empty">'+OPY.esc(d.error)+'</div>'); return; }
      OPY.renderDepo($('.opy-depo'),d);
    });
  });
  // esya arama: eslesmeyenleri soluklastir
  $('#opyEsyaAra').on('keyup',function(){
    var q = this.value.toLowerCase().trim();
    $('.opy-env .opy-slot.has').each(function(){
      var idx = $(this).data('tip');
      var html = (window.OPY_TIPS && OPY_TIPS[idx]) || '';
      var txt = $('<div>').html(html).text().toLowerCase();
      $(this).toggleClass('dim', q !== '' && txt.indexOf(q) === -1);
    });
  });

  OPY.lazyOnce('#ticaret',function(){ OPY.ticaretTablosu('#ajax-ticaret',$('#ajax-ticaret').data('url'),'#ticaretAra'); });
  OPY.lazyOnce('#banGecmisi',function(){ OPY.banGecmisi($('.opy-bg'),accountId); });
  OPY.lazyOnce('#yanHesaplar',function(){ OPY.yanHesaplar($('.opy-yh'),accountId); });

  $('#opyYangUygula').on('click',function(){
    var islem = $('#opyYangIslem').val(), miktar = parseInt($('#opyYangMiktar').val(),10), btn = this;
    if (isNaN(miktar) || miktar < 0) { toastr.error('Geçerli bir miktar girin'); return; }
    var ad = {ekle:'eklenecek',cikar:'çıkarılacak',ayarla:'olarak ayarlanacak'}[islem];
    OPY.confirmThen(OPY.fmt(miktar)+' Yang '+ad+'. Karakter oyundaysa önce oyundan atılır.',function(){
      OPY.post('KarakterYang',{id:pid,islem:islem,miktar:miktar},function(r){ $('#opyYang').text(OPY.fmt(r.yeni)); $('#opyYangMiktar').val(''); },btn);
    });
  });
  $('#opyIsinUygula').on('click',function(){
    var hedef = $('#opyIsinHedef').val(), ad = $('#opyIsinHedef option:selected').text(), btn = this;
    if (!hedef) { return; }
    OPY.confirmThen('Karakter "'+ad+'" noktasına ışınlanacak. Oyundaysa önce oyundan atılır.',function(){
      OPY.post('KarakterIsinla',{id:pid,hedef:hedef},null,btn);
    });
  });
  $('#opyGmYanina').on('click',function(){
    var gm = $.trim($('#opyGmAd').val()), btn = this;
    if (gm.length < 2) { toastr.error('GM karakter adını yazın'); return; }
    OPY.confirmThen('Karakter, "'+gm+'" adlı GM karakterinin bulunduğu noktaya ışınlanacak.',function(){
      OPY.post('KarakterGmYanina',{id:pid,gm:gm},null,btn);
    });
  });
  // Oyundaki gercek durum (WHERE komutu): rozet ve konum
  $.getJSON(url+'/Oyuncu/KarakterDurum/'+pid,function(r){
    if (!r || r.error || !r.durum) { return; }
    var kutu = $('#opyDurumKutu');
    if (r.durum === 'LOCAL' || r.durum === 'REMOTE') {
      var ek = 'Kanal '+r.kanal+' · '+(r.haritaAd || 'Harita '+r.harita);
      kutu.html('<span class="opy-b on" title="Oyun sunucusundan alındı"><span class="opy-dot"></span>Oyunda · '+OPY.esc(ek)+'</span>');
    } else if (r.durum === 'OFFLINE') {
      kutu.html('<span class="opy-b off" title="Oyun sunucusundan alındı"><span class="opy-dot"></span>Çevrimdışı</span>');
    }
  });
  $('#opyMuteUygula').on('click',function(){
    OPY.post('KarakterSustur',{id:pid,sure:$('#opyMuteSure').val(),sebep:$('#opyMuteSebep').val()},function(){ setTimeout(function(){ location.reload(); },900); },this);
  });
  $('#opyMuteAc').on('click',function(){
    OPY.post('KarakterSusturAc',{id:pid},function(){ setTimeout(function(){ location.reload(); },900); },this);
  });
  $('#opyBanUygula').on('click',function(){
    var btn = this;
    OPY.confirmThen('Hesap banlanacak ve oyundan düşürülecek. Hesabın tüm karakterleri etkilenir.',function(){
      OPY.post('HesabiBanla',{id:accountId,ban_sure:$('#opyBanSure').val(),ban_sebebi:$('#opyBanSebep').val()},function(){ setTimeout(function(){ location.reload(); },900); },btn);
    });
  });
  $('#opyBanAc').on('click',function(){
    OPY.post('HesabiAc',{id:accountId,acilis_sebebi:$('#opyBanAcSebep').val()},function(){ setTimeout(function(){ location.reload(); },900); },this);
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
  var dataTablePazar = false;
  $('[href="#pazar"]').on('show.bs.tab',function(e) {
    if (dataTablePazar==false) {
      dataTablePazar = $('#ajax-pazar-market').DataTable({
        "processing":true,
        "serverSide":true,
        "dom": 'tpl',
        "sPaginationType": "simple",
        "language": {
          "url":url+"/assets/js/tr.json"
        },
        "searching": false,
        "ajax":{
          url:$('#ajax-pazar-market').data('url'),
          data: function ( d ) {
            d.search = {
              value : $('[name="pazarSearch"]').val()
            }
          },
          type:"POST"
        },
      });
      $('[name="pazarSearch"]').on('keyup',function(){
        dataTablePazar.ajax.reload();
      });
    }
  });
  var dataTableGenel = false;
  $('[href="#genel"]').on('show.bs.tab',function(e) {
    if (dataTableGenel==false) {
      dataTableGenel = $('#ajax-genel').DataTable({
        "processing":true,
        "serverSide":true,
        "dom": 'tpl',
        "sPaginationType": "simple",
        "language": {
          "url":url+"/assets/js/tr.json"
        },
        "searching": false,
        "ajax":{
          url:$('#ajax-genel').data('url'),
          data: function ( d ) {
            d.searchType  = $('[name="searchType"]').val(),
            d.searchWhere = $('[name="searchWhere"]').val(),
            d.genelSearch = $('[name="genelSearch"]').val()
          },
          type:"POST"
        },
      });
      $(".GenelAra").on("submit", function(e){
        dataTableGenel.ajax.reload();
        e.preventDefault();
      });
    }
  });
  $(".EsyaGonder").on("submit", function(e){
    var data = new FormData(this);
    $.ajax({
      type: "post",
      url: url+"/Oyuncu/EsyaGonder",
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
          $('[data-bs-dismiss="modal"]').click();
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
  $('.Esyalar').select2({
    ajax: {
      url: url+'/Esya/Esyalar',
      dataType: 'json',
      delay : 250,
      processResults: function (data) {
        return {
          results: data
        };
      },
      cache : true
    }
  });
});
