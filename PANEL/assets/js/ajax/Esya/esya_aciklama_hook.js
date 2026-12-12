// PANEL_ESYA_ACIKLAMA
(function(){
  function esyaUrl(action){
    action = String(action||'').replace(/^\/+/, '');
    // Prefer same global as rest of Esya/Index.js
    if (typeof url !== 'undefined' && url) {
      var b = String(url);
      if (b.slice(-1) !== '/' && b.slice(-1) !== '\\') {
        // Silverius often: url + 'Esya/Detay'  (no slash between if url ends with /)
      }
      if (b.slice(-1) !== '/') b += '/';
      return b + 'Esya/' + action;
    }
    if (typeof base_url === 'function') {
      try { return base_url('Esya/' + action); } catch(e){}
    }
    if (typeof base_url === 'string' && base_url) {
      var b2 = base_url;
      if (b2.slice(-1) !== '/') b2 += '/';
      return b2 + 'Esya/' + action;
    }
    // fallback from current path
    var p = (window.location.pathname||'');
    var idx = p.toLowerCase().lastIndexOf('/esya');
    var prefix = idx >= 0 ? p.substring(0, idx+1) : '/';
    return prefix + 'Esya/' + action;
  }
  function csrfData(extra){
    extra = extra || {};
    var name=null, hash=null;
    try { if (typeof csrf_token === 'function') name = csrf_token(); } catch(e){}
    try { if (typeof csrf_hash === 'function') hash = csrf_hash(); } catch(e){}
    if (typeof csrf_token === 'string') name = name || csrf_token;
    if (typeof csrf_hash === 'string') hash = hash || csrf_hash;
    var $h = window.jQuery ? jQuery('input[name^="csrf"]').first() : null;
    if ($h && $h.length) { name = name || $h.attr('name'); hash = hash || $h.val(); }
    if (name && hash) extra[name] = hash;
    if (hash) extra['csrf_test_name'] = hash;
    return extra;
  }
  function toast(ok, msg){
    msg = msg || '';
    if (window.Swal) { Swal.fire({icon: ok?'success':'error', title: msg, timer:2200, showConfirmButton:false}); return; }
    if (window.iziToast) { (ok?iziToast.success:iziToast.error)({title:ok?'OK':'Hata', message:msg, position:'topRight'}); return; }
    alert(msg);
  }
  function parseRes(res){
    if (!res) return {ok:false,msg:'Bos'};
    if (typeof res === 'string') {
      try { res = JSON.parse(res); } catch(e){ return {ok:false,msg:res.substring(0,120)}; }
    }
    var st = res.status || res.type || '';
    var ok = res.ok === true || st === 'success';
    var msg = res.msg || res.message || res.success || res.error || '';
    var data = res.data;
    if (data && typeof data === 'object') {
      if (res.name == null && data.name != null) res.name = data.name;
      if (res.description == null && data.description != null) res.description = data.description;
      if (res.vnum == null && data.vnum != null) res.vnum = data.vnum;
      if (data.ok != null) ok = ok || !!data.ok;
      if (!msg && data.msg) msg = data.msg;
    }
    return {ok:!!ok, msg:msg, raw:res};
  }
  function currentVnum(){
    var $m = jQuery('#duzenle');
    if (!$m.length) return 0;
    return parseInt($m.find('input[name="vnum"]').val() || $m.find('[name="vnum"]').val() || 0, 10) || 0;
  }
  function setStatus(msg, ok){
    var $s = jQuery('#aciklamaStatus');
    if (!$s.length) return;
    $s.removeClass('text-success text-danger text-muted')
      .addClass(ok===true?'text-success':(ok===false?'text-danger':'text-muted'))
      .text(msg||'');
  }
  function loadAciklama(){
    var vnum = currentVnum();
    jQuery('#aciklamaMeta').text('vnum: '+(vnum||'—'));
    if (!vnum) { setStatus('Once esya secip Duzenle ac.', false); return; }
    var u = esyaUrl('AciklamaGet');
    setStatus('Yukleniyor... '+u, null);
    jQuery.ajax({
      url: u, type: 'GET', dataType: 'json', cache: false,
      data: csrfData({vnum:vnum})
    }).done(function(res){
      var p = parseRes(res);
      if (!p.ok) { setStatus(p.msg||'Okunamadi', false); return; }
      var r = p.raw||{};
      jQuery('#aciklamaName').val(r.name||'');
      jQuery('#aciklamaDesc').val(String(r.description||'').replace(/\\n/g,'\n'));
      setStatus('Yuklendi', true);
    }).fail(function(xhr){
      setStatus('API hatasi HTTP '+(xhr.status||'?')+' url='+u+' body='+String(xhr.responseText||'').substring(0,100), false);
    });
  }
  function saveAciklama(){
    var vnum = currentVnum();
    if (!vnum) return toast(false,'vnum yok');
    var u = esyaUrl('AciklamaKaydet');
    jQuery.ajax({
      url:u, type:'POST', dataType:'json',
      data: csrfData({ vnum:vnum, name:jQuery('#aciklamaName').val()||'', description:jQuery('#aciklamaDesc').val()||'' })
    }).done(function(res){
      var p=parseRes(res); toast(p.ok,p.msg||''); setStatus(p.msg||'',p.ok);
    }).fail(function(xhr){
      setStatus('API HTTP '+(xhr.status||'?')+' url='+u, false);
    });
  }
  function cekToplu(){
    var u = esyaUrl('AciklamaCek');
    setStatus('Cekiliyor... '+u, null);
    jQuery.ajax({
      url:u, type:'POST', dataType:'json', data: csrfData({})
    }).done(function(res){
      var p=parseRes(res); toast(p.ok,p.msg||''); setStatus(p.msg||'',p.ok); if(p.ok) loadAciklama();
    }).fail(function(xhr){
      setStatus('API HTTP '+(xhr.status||'?')+' url='+u, false);
    });
  }
  jQuery(function($){
    $(document).on('shown.bs.tab', 'a[href="#aciklamalar"]', loadAciklama);
    $(document).on('shown.bs.modal', '#duzenle', function(){
      if ($('#aciklamalar').hasClass('active')||$('#aciklamalar').hasClass('show')) loadAciklama();
    });
    $(document).on('click', '#aciklamaKaydetBtn', function(e){ e.preventDefault(); saveAciklama(); });
    $(document).on('click', '#aciklamaYenileBtn', function(e){ e.preventDefault(); loadAciklama(); });
    $(document).on('click', '#aciklamaCekBtn', function(e){ e.preventDefault(); cekToplu(); });
  });
})();