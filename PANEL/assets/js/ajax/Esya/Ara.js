$(document).ready(function(){
  const url = $('body').data('url');
  var dataTable = "";
  $(".EsyaAra").on("submit", function(e){
    if (dataTable==="") {
      dataTable = $('#ajax-datatable').DataTable({
		pagingType: 'full_numbers', /* PANEL_PG2 */
        "processing":true,
        "serverSide":true,
        "dom": 'tp',
        "sPaginationType": "simple",
        "language": {
          "url":url+"/assets/js/tr.json"
        },
        "searching": false,
        "ajax":{
          url:$('#ajax-datatable').data('url'),
          data: function ( d ) {
            d.vnum        = $('[name="vnum"]').val(),
            d.countStart  = $('[name="countStart"]').val(),
            d.countFinish = $('[name="countFinish"]').val(),
            d.socket0     = $('[name="socket0"]').val(),
            d.socket1     = $('[name="socket1"]').val(),
            d.socket2     = $('[name="socket2"]').val(),
            d.socket3     = $('[name="socket3"]').val(),
            d.socket4     = $('[name="socket4"]').val(),
            d.socket5     = $('[name="socket5"]').val(),
            d.window      = $('[name="window"]').val(),
            d.limit       = $('[name="limit"]').val(),
            d.attrtype0   = $('[name="attrtype0"]').val(),
            d.attrvalue0  = $('[name="attrvalue0"]').val(),
            d.attrequal0  = $('[name="attrequal0"]').val(),
            d.attrtype1   = $('[name="attrtype1"]').val(),
            d.attrvalue1  = $('[name="attrvalue1"]').val(),
            d.attrequal1  = $('[name="attrequal1"]').val(),
            d.attrtype2   = $('[name="attrtype2"]').val(),
            d.attrvalue2  = $('[name="attrvalue2"]').val(),
            d.attrequal2  = $('[name="attrequal2"]').val(),
            d.attrtype3   = $('[name="attrtype3"]').val(),
            d.attrvalue3  = $('[name="attrvalue3"]').val(),
            d.attrequal3  = $('[name="attrequal3"]').val(),
            d.attrtype4   = $('[name="attrtype4"]').val(),
            d.attrvalue4  = $('[name="attrvalue4"]').val(),
            d.attrequal4  = $('[name="attrequal4"]').val()
          },
          type:"POST"
        },
      });
    }else {
      dataTable.ajax.reload();
    }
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
  $('.EfsunSec').select2();
});
// PANEL_PAGINATE_NUMBERS2
(function(){
  if (document.getElementById('panel-pg2-css')) return;
  function add(){
    if (document.getElementById('panel-pg2-css')) return;
    var l=document.createElement('link');
    l.id='panel-pg2-css'; l.rel='stylesheet';
    var b='';
    if (typeof url!=='undefined'&&url) b=String(url).replace(/\/+$/,'');
    l.href=(b?b+'/':'/')+'assets/css/panel-paginate-numbers.css?v=pg2';
    (document.head||document.documentElement).appendChild(l);
  }
  if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',add); else add();
})();
// /PANEL_PAGINATE_NUMBERS2

// PANEL_PAGINATE_FIRSTLAST
(function(){
  function labelFirstLast(){
    if (!window.jQuery || !jQuery.fn || !jQuery.fn.dataTable) return;
    try {
      jQuery.extend(true, jQuery.fn.dataTable.defaults, {
        pagingType: 'full_numbers',
        language: {
          paginate: {
            first: '«',
            last: '»',
            previous: '',
            next: ''
          }
        }
      });
    } catch(e){}
    // existing tables: rewrite button text
    jQuery('.dataTables_paginate .paginate_button.first').each(function(){
      if (!jQuery(this).children().length) jQuery(this).text('«');
      else jQuery(this).html('«');
    });
    jQuery('.dataTables_paginate .paginate_button.last').each(function(){
      if (!jQuery(this).children().length) jQuery(this).text('»');
      else jQuery(this).html('»');
    });
  }
  function boot(){
    if (!window.jQuery) { setTimeout(boot, 40); return; }
    labelFirstLast();
    jQuery(document).on('draw.dt init.dt', function(){
      setTimeout(labelFirstLast, 0);
    });
  }
  boot();
})();
// /PANEL_PAGINATE_FIRSTLAST
