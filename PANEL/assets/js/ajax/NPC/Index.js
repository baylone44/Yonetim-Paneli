// NPC Komuta Merkezi: kartlar + özet, kategori penceresi, 5x8 slot ızgarası, toplu işlemler, şablonlar, veri kontrolü
$(function(){
  var base = $('body').data('url') || '';
  var $page = $('#npcPage');
  var can = {
    add: String($page.data('can-add')) === '1',
    edit: String($page.data('can-edit')) === '1',
    del: String($page.data('can-delete')) === '1'
  };
  var LIMIT = 40;
  var npcs = [];           // /NPC/NpcKartlar
  var stats = {};
  var undoInfo = null;
  var current = null;      // penceresi açık NPC
  var currentCat = null;   // seçili kategori (mağaza)
  var items = [];          // seçili kategorinin eşyaları (oyundaki slot sırasıyla)
  var sel = {};            // seçili satırlar: 'vnum|adet' => true
  var itemSort = { key: 'slot', dir: 1 };
  var npcFilter = 'all';
  var itemRequest = null;
  var dragKey = null;
  var pendingReturn = null; // alt pencere kapanınca dönülecek NPC/kategori

  // ---------------------------------------------------------------- yardımcılar
  function num(v){ return parseInt(v || 0, 10) || 0; }
  function fmt(v){ return Number(v || 0).toLocaleString('tr-TR'); }
  function lower(s){ return String(s || '').toLocaleLowerCase('tr-TR'); }
  function esc(s){ return $('<div></div>').text(s === undefined || s === null ? '' : s).html(); }
  function keyOf(it){ return num(it.item_vnum) + '|' + num(it.count); }
  function csrf(data){
    var $t = $('#npcCsrf');
    data[$t.attr('name')] = $t.val();
    return data;
  }
  function failMsg(path, xhr){
    var m = xhr && xhr.responseJSON && xhr.responseJSON.message;
    return m || (path + ' isteği başarısız. Sayfayı yenileyip tekrar deneyin (oturum/güvenlik anahtarı dolmuş ya da yetkiniz yok olabilir).');
  }
  // Sunucu yanıtı: {type:'success'|'error', success|error:'mesaj', ...}
  function post(path, data, onSuccess, quiet){
    $('.site_loading').show();
    return $.ajax({ url: base + '/NPC/' + path, method: 'POST', data: csrf(data || {}), dataType: 'json' })
      .done(function(res){
        if (!res || res.error) { toastr['error']((res && res.error) || 'İşlem başarısız'); return; }
        if (!quiet) toastr['success'](res.success || 'Tamam');
        if (onSuccess) onSuccess(res);
      })
      .fail(function(xhr){ toastr['error'](failMsg(path, xhr)); })
      .always(function(){ $('.site_loading').hide(); });
  }
  function selectSearch($s, url, parent, placeholder, withIcons){
    if (!$s.length || $s.data('select2')) return;
    var opt = {
      width: '100%', dropdownParent: parent, placeholder: placeholder, allowClear: true,
      ajax: { url: base + url, dataType: 'json', delay: 250,
        data: function(p){ return { q: p.term || '' }; },
        processResults: function(d){ return { results: d }; }, cache: true }
    };
    if (withIcons) {
      opt.templateResult = function(d){
        if (!d.id) return d.text;
        var $o = $('<span class="npc-opt"><img class="npc-opt-ico" alt=""><span></span></span>');
        $o.find('span').last().text(d.text);
        var $im = $o.find('img');
        iconFor(d.id, function(u){ if (u) $im.attr('src', u).css('visibility', 'visible'); });
        return $o;
      };
    }
    $s.select2(opt);
  }
  function setSelect($s, vnum, text){
    $s.empty();
    if (num(vnum) > 0) $s.append(new Option(text || String(vnum), String(vnum), true, true));
    $s.trigger('change');
  }

  // Toplu (toplu istekle) ikon çözümleyici
  var iconCache = {}, iconQ = {}, iconTimer = null;
  function iconFor(v, cb){
    v = num(v);
    if (!v) { cb(''); return; }
    if (iconCache[v] !== undefined) { cb(iconCache[v]); return; }
    (iconQ[v] = iconQ[v] || []).push(cb);
    if (!iconTimer) iconTimer = setTimeout(flushIcons, 40);
  }
  function flushIcons(){
    iconTimer = null;
    var local = iconQ; iconQ = {};
    var ids = Object.keys(local);
    for (var i = 0; i < ids.length; i += 100) (function(chunk){
      $.getJSON(base + '/NPC/EsyaBilgi', { v: chunk.join(',') }).done(function(r){
        var m = (r && r.items) || {};
        chunk.forEach(function(id){
          var u = (m[id] && m[id].icon) || '';
          iconCache[id] = u;
          local[id].forEach(function(cb){ cb(u); });
        });
      }).fail(function(){ chunk.forEach(function(id){ local[id].forEach(function(cb){ cb(''); }); }); });
    })(ids.slice(i, i + 100));
  }
  function setIcon($img, url, vnum){
    function apply(u){
      if (!u) { $img.css('visibility', 'hidden').removeAttr('src'); return; }
      $img.off('error').on('error', function(){ $img.css('visibility', 'hidden'); }).attr('src', u).css('visibility', 'visible');
    }
    if (url) { iconCache[num(vnum)] = url; apply(url); return; }
    iconFor(vnum, apply);
  }

  function swalOk(opts){
    // onay penceresi (B10)
    return Swal.fire($.extend({
      icon: 'warning', showCancelButton: true, confirmButtonColor: '#DD6B55',
      confirmButtonText: 'Evet', cancelButtonText: 'Vazgeç'
    }, opts));
  }

  // ---------------------------------------------------------------- alt pencere yönetimi
  function openChild(sel){
    pendingReturn = (current && currentCat && $('#npcBasModal').hasClass('show')) ? { npc: current.npc_vnum, shop: currentCat.shop_vnum } : null;
    if ($('#npcBasModal').hasClass('show')) {
      $('#npcBasModal').one('hidden.bs.modal', function(){ $(sel).modal('show'); }).modal('hide');
    } else {
      $(sel).modal('show');
    }
  }
  function backToNpc(){
    if (!pendingReturn) return;
    var back = pendingReturn; pendingReturn = null;
    loadCards(function(){
      var npc = findByShop(back.shop) || findNpc(back.npc);
      if (npc) openNpc(npc, back.shop);
    });
  }
  function closeChild(sel, then){
    pendingReturn = null;
    $(sel).one('hidden.bs.modal', function(){ if (then) then(); }).modal('hide');
  }
  $('.npc-child').on('hidden.bs.modal', backToNpc);

  // ---------------------------------------------------------------- kartlar + özet (B9)
  function findNpc(npcVnum){
    for (var i = 0; i < npcs.length; i++) if (num(npcs[i].npc_vnum) === num(npcVnum)) return npcs[i];
    return null;
  }
  function findByShop(shopVnum){
    for (var i = 0; i < npcs.length; i++) {
      var cats = npcs[i].categories || [];
      for (var j = 0; j < cats.length; j++) if (num(cats[j].shop_vnum) === num(shopVnum)) return npcs[i];
    }
    return null;
  }
  function loadCards(then){
    $.getJSON(base + '/NPC/NpcKartlar').done(function(r){
      if (!r || !r.ok) { $('#npcBasCards').html('<div class="col-12 text-danger">Kartlar yüklenemedi' + (r && r.error ? ': ' + esc(r.error) : '') + '</div>'); return; }
      npcs = r.npcs || [];
      stats = r.stats || {};
      LIMIT = num(r.limit) || 40;
      undoInfo = r.undo || null;
      renderStats(r.dirty || 0);
      renderCards();
      if (then) then();
    }).fail(function(){ $('#npcBasCards').html('<div class="col-12 text-danger">/NPC/NpcKartlar hatası</div>'); });
  }
  function renderStats(dirty){
    var defs = [
      ['NPC', stats.npc || 0, ''], ['Kategori', stats.categories || 0, ''], ['Toplam eşya', stats.items || 0, ''],
      ['Boş kategori', stats.empty || 0, (stats.empty ? 'warn' : '')],
      ['Dolu kategori (' + LIMIT + ')', stats.full || 0, (stats.over ? 'danger' : (stats.full ? 'warn' : ''))],
      ['Gönderilmemiş değişiklik', dirty, (dirty ? 'accent' : '')]
    ];
    var $s = $('#npcStats').empty();
    defs.forEach(function(d){
      $s.append($('<div class="col-6 col-md-4 col-xl-2"></div>').append(
        $('<div class="npc-stat"></div>').addClass(d[2]).append($('<div class="v"></div>').text(fmt(d[1]))).append($('<div class="l"></div>').text(d[0]))));
    });
    var $b = $('#npcDirtyBadge');
    if (dirty > 0) $b.text(dirty + ' değişiklik gönderilmedi').show(); else $b.hide();
    var $u = $('#npcGeriAlBtn, #npcGeriAlModalBtn');
    if (undoInfo) $u.attr('title', 'Geri al: ' + undoInfo.action).show(); else $u.hide();
  }
  function matches(npc, q){
    if (!q) return true;
    var hay = [npc.name, npc.npc_vnum];
    (npc.categories || []).forEach(function(c){ hay.push(c.name, c.shop_vnum); });
    return lower(hay.join(' | ')).indexOf(q) >= 0;
  }
  function passFilter(n){
    var f = npcFilter, mx = num(n.max_fill);
    if (f === 'items') return num(n.item_count) > 0;
    if (f === 'empty') return num(n.item_count) === 0 || (n.categories || []).some(function(c){ return num(c.item_count) === 0; });
    if (f === 'near') return mx >= LIMIT - 4;
    if (f === 'full') return mx >= LIMIT;
    return true;
  }
  function minShop(npc){
    return Math.min.apply(null, (npc.categories || []).map(function(c){ return num(c.shop_vnum); }));
  }
  function renderCards(){
    var q = lower($.trim($('#npcAra').val()));
    var sort = $('#npcSirala').val();
    var list = npcs.filter(function(n){ return matches(n, q) && passFilter(n); });
    list.sort(function(a, b){
      if (sort === 'name') return String(a.name).localeCompare(String(b.name), 'tr');
      if (sort === 'shop') return minShop(a) - minShop(b);
      if (sort === 'items') return num(b.item_count) - num(a.item_count);
      return (num(a.npc_vnum) || Number.MAX_VALUE) - (num(b.npc_vnum) || Number.MAX_VALUE);
    });
    var $c = $('#npcBasCards').empty();
    if (!list.length) { $c.html('<div class="col-12 text-muted">' + (q || npcFilter !== 'all' ? 'Filtreyle eşleşen NPC yok' : 'NPC yok') + '</div>'); return; }
    list.forEach(function(npc){
      var $col = $('<div class="col-sm-6 col-lg-3"></div>');
      var $card = $('<div class="npc-bas-card h-100"></div>');
      var $img = $('<div class="npc-bas-img"></div>');
      // Resmi olmayan NPC: adin bas harfi + vnum'a gore sabit renkli zemin
      var harf = String(npc.name || 'N').replace(/^[^A-Za-zÇĞİÖŞÜçğıöşü0-9]+/, '').charAt(0).toLocaleUpperCase('tr-TR') || 'N';
      var ton = (num(npc.npc_vnum) * 47) % 360;
      var $placeholder = $('<div class="npc-bas-noimg npc-bas-harf"></div>').text(harf).css('background', 'linear-gradient(145deg,hsl(' + ton + ',55%,42%),hsl(' + ((ton + 40) % 360) + ',60%,28%))');
      if (npc.face) {
        var $im = $('<img>').attr('alt', npc.name).on('error', function(){ $(this).replaceWith($placeholder); }).attr('src', npc.face);
        $img.append($im);
      } else {
        $img.append($placeholder);
      }
      var mx = num(npc.max_fill);
      var cls = mx > LIMIT ? 'full' : (mx >= LIMIT ? 'full' : (mx >= LIMIT - 4 ? 'near' : ''));
      if (mx > LIMIT) $card.append($('<span class="npc-card-tag"></span>').text('Sınır aşıldı'));
      else if (num(npc.item_count) === 0) $card.append($('<span class="npc-card-tag warn"></span>').text('Boş'));
      var $body = $('<div class="npc-bas-body"></div>');
      $body.append($('<h3 class="npc-bas-title"></h3>').text(npc.name));
      $body.append($('<div class="npc-bas-sub"></div>').text(
        (num(npc.npc_vnum) ? '#' + npc.npc_vnum + ' · ' : '') + (npc.category_count || 0) + ' KATEGORİ · ' + (npc.item_count || 0) + ' EŞYA'));
      $body.append($('<div class="npc-card-fill"></div>').addClass(cls).attr('title', 'En dolu kategori: ' + mx + '/' + LIMIT)
        .append($('<i></i>').css('width', Math.min(100, Math.round(mx / LIMIT * 100)) + '%')));
      $body.append($('<button type="button" class="btn btn-primary w-100">Aç</button>').on('click', function(){ openNpc(npc); }));
      $col.append($card.append($img).append($body));
      $c.append($col);
    });
  }

  // ---------------------------------------------------------------- NPC penceresi
  function renderNpc(npc, preferShop){
    current = npc;
    $('#npcBasModalTitle, #npcBasName').text(npc.name);
    $('#npcBasMeta').text((npc.category_count || 0) + ' kategori · ' + (npc.item_count || 0) + ' eşya' + (num(npc.npc_vnum) ? ' · #' + npc.npc_vnum : ''));
    if (npc.face) $('#npcBasFace').css('visibility', 'visible').off('error').on('error', function(){ $(this).css('visibility', 'hidden'); }).attr('src', npc.face);
    else $('#npcBasFace').css('visibility', 'hidden').removeAttr('src');
    var cats = npc.categories || [];
    var selected = cats.filter(function(c){ return num(c.shop_vnum) === num(preferShop); })[0] || cats[0];
    var $w = $('#npcBasCats').empty();
    cats.forEach(function(cat){
      var $b = $('<button type="button" class="npc-bas-cat"></button>').toggleClass('active', cat === selected).attr('data-shop', cat.shop_vnum);
      var $img = $('<img alt="">');
      setIcon($img, '', cat.icon_item);
      $b.append($img);
      $b.append($('<span></span>').text(cat.name || ('Shop ' + cat.shop_vnum)));
      $b.append($('<span class="n"></span>').text(cat.item_count || 0));
      $b.on('click', function(){
        $w.find('.npc-bas-cat').removeClass('active'); $b.addClass('active');
        setShop(cat);
      });
      // sürükle-bırak: eşyayı bu kategoriye taşı/kopyala
      if (can.edit) {
        $b.on('dragover', function(e){
          if (dragKey === null || num(cat.shop_vnum) === num(currentCat && currentCat.shop_vnum)) return;
          e.preventDefault(); $b.addClass('drop');
        }).on('dragleave', function(){ $b.removeClass('drop'); })
          .on('drop', function(e){
            e.preventDefault(); $b.removeClass('drop');
            if (dragKey === null || num(cat.shop_vnum) === num(currentCat && currentCat.shop_vnum)) return;
            var k = dragKey; dragKey = null;
            var keys = sel[k] ? Object.keys(sel) : [k];
            openTransfer(keys, cat.shop_vnum, 'copy');
          });
      }
      $w.append($b);
    });
    if (selected) setShop(selected, true);
  }
  function openNpc(npc, preferShop){
    renderNpc(npc, preferShop);
    $('#npcBasModal').modal('show');
  }
  function setShop(cat, force){
    var changed = !currentCat || num(currentCat.shop_vnum) !== num(cat.shop_vnum);
    currentCat = cat;
    $('#npcBasActiveShop').val(num(cat.shop_vnum));
    $('#npcBasActiveLabel').html('<strong>Kategori:</strong> ' + esc(cat.name || cat.shop_vnum) + ' <span class="text-muted">#' + num(cat.shop_vnum) + '</span>');
    $('#npcBasEditBox').hide();
    if (changed) { resetAddForm(); sel = {}; $('#npcItemAra').val(''); $('#npcItemFiltre').val('all'); $('#npcTopluMetin').val(''); $('#npcTopluOnizleme').empty(); $('#npcTopluEkleBtn').prop('disabled', true); }
    updateMeter(num(cat.item_count));
    loadItems(cat.shop_vnum);
  }
  function updateMeter(n){
    var cls = n > LIMIT ? 'full' : (n >= LIMIT ? 'full' : (n >= LIMIT - 4 ? 'near' : ''));
    $('#npcSlotCount').text(n + '/' + LIMIT).removeClass('near full').addClass(cls);
    $('#npcMeterFill').removeClass('near full').addClass(cls).css('width', Math.min(100, Math.round(n / LIMIT * 100)) + '%');
    $('#npcTabN').text(n);
  }
  // Ekleme/silme sonrası kart sayıları, rozetler ve rozetler tazelensin
  function refreshCurrent(){
    var shop = currentCat ? currentCat.shop_vnum : 0;
    loadCards(function(){
      var npc = findByShop(shop) || (current && findNpc(current.npc_vnum));
      if (npc) { currentCat = null; renderNpc(npc, shop); }
      else $('#npcBasModal').modal('hide');
    });
  }

  // ---------------------------------------------------------------- eşyalar
  function loadItems(shop){
    items = [];
    if (itemRequest) itemRequest.abort();
    var cols = can.edit ? 8 : 7;
    $('#npcBasItemTbody').html('<tr><td colspan="' + cols + '" class="text-muted">Yükleniyor...</td></tr>');
    renderGrid();
    itemRequest = $.getJSON(base + '/NPC/NpcEsyaListe', { shop_vnum: num(shop) }).done(function(r){
      if (!r || !r.ok) { $('#npcBasItemTbody').html('<tr><td colspan="' + cols + '" class="text-danger">Liste alınamadı</td></tr>'); return; }
      items = r.items || [];
      items.forEach(function(it){ if (it.icon) iconCache[num(it.item_vnum)] = it.icon; });
      // seçili ama artık olmayan satırlar temizlensin
      var valid = {}; items.forEach(function(it){ valid[keyOf(it)] = true; });
      Object.keys(sel).forEach(function(k){ if (!valid[k]) delete sel[k]; });
      updateMeter(items.length);
      renderGrid(); renderItems();
    }).fail(function(xhr, status){
      if (status !== 'abort') $('#npcBasItemTbody').html('<tr><td colspan="' + cols + '" class="text-danger">API hatası</td></tr>');
    });
  }
  function payChip(p){
    var $pc = $('<span class="pay-chip"></span>');
    var $ph = $('<span class="pay-ph" title="ikon yok">?</span>');
    if (p.icon) $pc.append($('<img alt="">').on('error', function(){ $(this).replaceWith($ph); }).attr('src', p.icon));
    else $pc.append($ph);
    var $txt = $('<span></span>');
    $txt.append($('<b></b>').text(p.name)).append($('<span class="text-muted small"></span>').text(' #' + p.vnum));
    $txt.append('<br>').append($('<span class="small"></span>').text('Gereken: ' + fmt(p.count) + ' adet'));
    return $pc.append($txt);
  }
  function itemTip(it){
    var t = (it.name || ('#' + it.item_vnum)) + '\nVNUM ' + it.item_vnum + ' · Adet ' + it.count + '\n';
    var pays = (it.pay && it.pay.items) || [];
    if (it.price > 0 && !pays.length) t += 'Fiyat: ' + fmt(it.price) + ' Yang';
    else if (it.default_price) t += 'Fiyat: varsayılan (item_proto)';
    else t += 'Fiyat: ' + (it.pay ? fmt(it.pay.yang) + ' Yang + ' : '') + pays.map(function(p){ return p.count + 'x ' + p.name; }).join(' + ');
    return t;
  }
  function sortedItems(){
    return items.slice().sort(function(a, b){
      var d = (num(a[itemSort.key]) - num(b[itemSort.key])) * itemSort.dir;
      return d || (num(a.slot) - num(b.slot));
    });
  }
  function visibleItems(){
    var q = lower($.trim($('#npcItemAra').val())), f = $('#npcItemFiltre').val();
    return sortedItems().filter(function(it){
      var hasPay = !!(it.pay && it.pay.items && it.pay.items.length);
      if (f === 'yang' && (hasPay || it.default_price)) return false;
      if (f === 'ek' && !hasPay) return false;
      if (f === 'default' && !it.default_price) return false;
      if (!q) return true;
      return lower((it.name || '') + ' ' + it.item_vnum).indexOf(q) >= 0;
    });
  }

  // B1: 5x8 canlı slot ızgarası (slot sırası = oyundaki yükleme sırası)
  function renderGrid(){
    var $g = $('#npcGrid').empty();
    var list = items.slice().sort(function(a, b){ return num(a.slot) - num(b.slot); });
    var total = Math.max(LIMIT, list.length);
    total = Math.ceil(total / 5) * 5;
    for (var i = 0; i < total; i++) (function(i){
      var it = list[i];
      var $c = $('<div class="npc-slot"></div>');
      if (!it) {
        if (i < LIMIT) {
          $c.addClass('empty').text('+').attr('title', 'Boş slot ' + (i + 1));
          if (can.edit) $c.on('click', function(){ $('#npcTabEkleLink').trigger('click'); setTimeout(function(){ $('#npcBasAddItem').select2('open'); }, 200); });
        } else { $c.css('visibility', 'hidden'); }
        $g.append($c); return;
      }
      $c.addClass('has').attr('title', itemTip(it)).toggleClass('over', i >= LIMIT).toggleClass('sel', !!sel[keyOf(it)]);
      $c.append($('<span class="no"></span>').text(i + 1));
      var $im = $('<img alt="">');
      var $ph = $('<span class="ph"></span>').text(it.item_vnum).hide();
      $im.on('error', function(){ $im.hide(); $ph.show(); });
      setIcon($im, it.icon, it.item_vnum);
      $c.append($im).append($ph);
      if (it.count > 1) $c.append($('<span class="ct"></span>').text(it.count));
      if (it.pay && it.pay.items && it.pay.items.length) $c.append('<span class="pay" title="Ek item ile satılır"></span>');
      $c.on('click', function(e){
        if (!can.edit) return;
        if (e.ctrlKey || e.metaKey) { toggleSel(it); return; }
        openEdit(it);
      });
      if (can.edit) {
        $c.attr('draggable', 'true')
          .on('dragstart', function(e){ dragKey = keyOf(it); $c.addClass('dragging'); try { e.originalEvent.dataTransfer.setData('text/plain', dragKey); e.originalEvent.dataTransfer.effectAllowed = 'copyMove'; } catch (x) {} })
          .on('dragend', function(){ dragKey = null; $c.removeClass('dragging'); $('#npcBasCats .npc-bas-cat').removeClass('drop'); });
      }
      $g.append($c);
    })(i);
  }

  function renderItems(){
    var cols = can.edit ? 8 : 7;
    var $tb = $('#npcBasItemTbody').empty();
    if (!items.length) { $tb.html('<tr><td colspan="' + cols + '" class="text-muted">Bu kategoride eşya yok</td></tr>'); updateBulk(); return; }
    var list = visibleItems();
    if (!list.length) { $tb.html('<tr><td colspan="' + cols + '" class="text-muted">Filtreyle eşleşen eşya yok</td></tr>'); updateBulk(); return; }
    list.forEach(function(it){
      var k = keyOf(it);
      var $tr = $('<tr></tr>').toggleClass('sel', !!sel[k]).toggleClass('over-limit', num(it.slot) > LIMIT);
      if (can.edit) {
        $tr.append($('<td></td>').append($('<input type="checkbox" class="form-check-input">').prop('checked', !!sel[k]).on('change', function(){ toggleSel(it, this.checked); })));
      }
      $tr.append($('<td class="text-muted"></td>').text(it.slot));
      var $ico = $('<img class="npc-bas-ico" alt="">');
      setIcon($ico, it.icon, it.item_vnum);
      $tr.append($('<td></td>').append($ico));
      $tr.append($('<td></td>').html('<div class="fw-semibold">' + esc(it.name || ('#' + it.item_vnum)) + '</div><div class="text-muted small">vnum ' + num(it.item_vnum) + '</div>'));
      $tr.append($('<td></td>').text(it.count));
      var pays = (it.pay && it.pay.items) || [];
      var yangTxt = pays.length ? (it.pay.yang > 0 ? fmt(it.pay.yang) : '-') : (it.default_price ? fmt(it.price) + ' (varsayılan)' : fmt(it.price));
      $tr.append($('<td></td>').text(it.price > 0 || it.default_price || (pays.length && it.pay.yang > 0) ? yangTxt : '-'));
      var $ex = $('<td></td>');
      pays.forEach(function(p){ $ex.append(payChip(p)); });
      if (!pays.length) $ex.append($('<span class="text-muted">-</span>'));
      $tr.append($ex);
      var $act = $('<td class="text-end text-nowrap"></td>');
      if (can.edit) {
        $act.append($('<button type="button" class="btn btn-primary btn-sm me-1">Düzenle</button>').on('click', function(){ openEdit(it); }));
        $act.append($('<button type="button" class="btn btn-danger btn-sm">Sil</button>').on('click', function(){ deleteItem(it); }));
      }
      $tb.append($tr.append($act));
    });
    updateBulk();
  }
  function toggleSel(it, on){
    var k = keyOf(it);
    if (on === undefined) on = !sel[k];
    if (on) sel[k] = true; else delete sel[k];
    renderItems(); renderGrid();
  }
  function updateBulk(){
    var n = Object.keys(sel).length;
    $('#npcBulkN').text(n);
    $('#npcBulkBar').toggle(n > 0);
    var vis = visibleItems();
    $('#npcSelAll').prop('checked', vis.length > 0 && vis.every(function(it){ return sel[keyOf(it)]; }));
  }

  function bootItemSelects(){
    $('#npcBasModal .NpcBasItemSel').each(function(){ selectSearch($(this), '/Esya/Esyalar', $('#npcBasModal'), 'Item seç', true); });
  }
  function readExtras(prefix, outPrefix){
    var o = {};
    for (var i = 1; i <= 3; i++) {
      var v = num($('#' + prefix + i).val()), c = num($('#' + prefix + i + 'c').val());
      if (v > 0 && c <= 0) c = 1;
      if (v <= 0) { v = 0; c = 0; }
      o[outPrefix + i + '_vnum'] = v;
      o[outPrefix + i + '_count'] = c;
    }
    return o;
  }
  function resetAddForm(){
    $('#npcBasAddItem').val(null).trigger('change');
    $('#npcBasAddCount').val(1); $('#npcBasAddPrice').val(0); $('#npcBasAddHint').text('');
    for (var i = 1; i <= 3; i++) { $('#npcBasAddEx' + i).val(null).trigger('change'); $('#npcBasAddEx' + i + 'c').val(0); }
  }
  // Seçilen eşyanın varsayılan (item_proto) fiyatını bilgi olarak göster; alana yazma (0 = varsayılan)
  function priceHint(itemSel, countSel, hintSel){
    var v = num($(itemSel).val());
    $(hintSel).text('');
    if (!v) return;
    $.getJSON(base + '/NPC/ItemFiyat/' + v).done(function(r){
      if (num($(itemSel).val()) !== v) return;
      var gold = num(r && r.gold), count = Math.max(1, num($(countSel).val()));
      $(hintSel).text('item_proto fiyatı: ' + (gold ? fmt(gold * count) + ' Yang' : 'yok'));
    });
  }
  function addHint(){ priceHint('#npcBasAddItem', '#npcBasAddCount', '#npcBasAddHint'); }
  function editHint(){ priceHint('#npcBasEditItem', '#npcBasEditCount', '#npcBasEditHint'); }
  function addItem(){
    var shop = num($('#npcBasActiveShop').val());
    var item = num($('#npcBasAddItem').val());
    if (!shop) return toastr['error']('Önce kategori seçin');
    if (!item) return toastr['error']('Eşya seçin');
    if (items.length >= LIMIT) return toastr['error']('Bu kategori dolu (en fazla ' + LIMIT + ' eşya)');
    var data = $.extend({
      shop_vnum: shop, item_vnum: item,
      count: Math.max(1, num($('#npcBasAddCount').val())),
      price: num($('#npcBasAddPrice').val())
    }, readExtras('npcBasAddEx', 'extra'));
    var $btn = $('#npcBasAddBtn').prop('disabled', true);
    post('EsyaEkle', data, function(){ resetAddForm(); refreshCurrent(); })
      .always(function(){ $btn.prop('disabled', false); });
  }
  function openEdit(it){
    bootItemSelects();
    $('#npcBasEditBox').show();
    $('#npcBasEditOldItem').val(it.item_vnum);
    $('#npcBasEditOldCount').val(it.count);
    setSelect($('#npcBasEditItem'), it.item_vnum, it.name ? (it.item_vnum + ' - ' + it.name) : String(it.item_vnum));
    $('#npcBasEditCount').val(it.count);
    // Varsayılan fiyatlı satır 0 gösterilir; adet değişince eski toplam fiyat sabit kalmasın
    $('#npcBasEditPrice').val(it.default_price ? 0 : (it.pay ? it.pay.yang : it.price));
    $('#npcBasEditHint').text(it.default_price ? 'Şu an varsayılan fiyat: ' + fmt(it.price) + ' Yang (0 bırakın)' : '');
    var names = {};
    (it.extras || []).forEach(function(e){ names[e.vnum] = e.name; });
    for (var i = 1; i <= 3; i++) {
      var v = num(it['extra' + i + '_vnum']);
      setSelect($('#npcBasEditEx' + i), v, names[v] ? (v + ' - ' + names[v]) : '');
      $('#npcBasEditEx' + i + 'c').val(num(it['extra' + i + '_count']));
    }
    var box = document.getElementById('npcBasEditBox');
    if (box) box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
  function saveEdit(){
    var shop = num($('#npcBasActiveShop').val());
    if (!shop) return;
    var data = $.extend({
      shop_vnum: shop,
      edit_item_vnum: num($('#npcBasEditOldItem').val()),
      edit_count: num($('#npcBasEditOldCount').val()),
      new_item_vnum: num($('#npcBasEditItem').val()),
      new_count: Math.max(1, num($('#npcBasEditCount').val())),
      price: num($('#npcBasEditPrice').val())
    }, readExtras('npcBasEditEx', 'edit_extra'));
    if (!data.new_item_vnum) return toastr['error']('Eşya seçin');
    var $btn = $('#npcBasEditSave').prop('disabled', true);
    post('EsyaGuncelle', data, function(){ $('#npcBasEditBox').hide(); refreshCurrent(); })
      .always(function(){ $btn.prop('disabled', false); });
  }
  // B10: SweetAlert silme onayı
  function deleteItem(it){
    swalOk({
      title: 'Eşya silinsin mi?',
      html: esc((it.name || it.item_vnum) + ' × ' + it.count) + '<br><small>Silme "Geri Al" ile geri alınabilir.</small>'
    }).then(function(result){
      if (!result.value) return;
      post('EsyaSil', { shop_vnum: it.shop_vnum, item_vnum: it.item_vnum, count: it.count }, refreshCurrent);
    });
  }

  // ---------------------------------------------------------------- B4: toplu işlemler
  function selItems(){
    return Object.keys(sel).map(function(k){ var p = k.split('|'); return { i: num(p[0]), c: num(p[1]) }; });
  }
  function bulkPost(action, value, okText){
    post('Toplu', { shop_vnum: num(currentCat.shop_vnum), action: action, value: value, items: JSON.stringify(selItems()) }, function(){ sel = {}; refreshCurrent(); });
  }
  function bulkInput(title, label, attrs, cb){
    Swal.fire({
      title: title, input: 'number', inputLabel: label, inputAttributes: attrs, showCancelButton: true,
      confirmButtonText: 'Uygula', cancelButtonText: 'Vazgeç',
      inputValidator: function(v){ if (v === '' || v === undefined || v === null) return 'Bir değer girin'; }
    }).then(function(r){ if (r.value !== undefined && r.value !== '' && r.value !== false && !r.dismiss) cb(r.value); });
  }
  function onBulk(){
    if (!currentCat) return;
    var a = $(this).data('bulk'), n = Object.keys(sel).length;
    if (a === 'temizle') { sel = {}; renderItems(); renderGrid(); return; }
    if (!n) return toastr['error']('Önce eşya seçin');
    if (a === 'yang') bulkInput(n + ' eşyaya yang ata', 'Toplam yang (0 = item_proto fiyatı)', { min: 0 }, function(v){ bulkPost('yang', v); });
    else if (a === 'yuzde') bulkInput(n + ' eşyanın fiyatını değiştir', 'Yüzde (örn. 10 = %10 zam, -20 = %20 indirim)', { min: -99, max: 1000, step: 1 }, function(v){ bulkPost('yuzde', v); });
    else if (a === 'adet') bulkInput(n + ' eşyanın adedi', 'Yeni adet (1-200)', { min: 1, max: 200 }, function(v){ bulkPost('adet', v); });
    else if (a === 'kopyala') openTransfer(Object.keys(sel), 0, 'copy');
    else if (a === 'tasi') openTransfer(Object.keys(sel), 0, 'move');
    else if (a === 'sil') {
      swalOk({ title: n + ' eşya silinsin mi?', html: 'Seçili eşyalar bu kategoriden silinecek.<br><small>"Geri Al" ile geri alınabilir.</small>' }).then(function(r){
        if (r.value) bulkPost('delete', 0);
      });
    }
  }

  // ---------------------------------------------------------------- B5: eşya kopyala / taşı
  var transferKeys = [];
  function openTransfer(keys, targetShop, mode){
    if (!currentCat) return;
    transferKeys = keys;
    var $t = $('#npcTasiHedef').empty();
    npcs.forEach(function(n){
      var $g = $('<optgroup></optgroup>').attr('label', n.name + (num(n.npc_vnum) ? ' #' + n.npc_vnum : ''));
      (n.categories || []).forEach(function(c){
        if (num(c.shop_vnum) === num(currentCat.shop_vnum)) return;
        $g.append($('<option></option>').val(c.shop_vnum).text((c.name || 'Shop') + ' #' + c.shop_vnum + ' (' + c.item_count + '/' + LIMIT + ')'));
      });
      if ($g.children().length) $t.append($g);
    });
    if (targetShop) $t.val(String(targetShop));
    $('#npcTasi' + (mode === 'move' ? 'Tasi' : 'Kopya')).prop('checked', true);
    $('#npcTasiOzet').text(keys.length + ' eşya · kaynak: ' + (currentCat.name || '') + ' #' + currentCat.shop_vnum);
    openChild('#npcTasiModal');
  }
  function doTransfer(){
    var to = num($('#npcTasiHedef').val());
    if (!to) return toastr['error']('Hedef kategori seçin');
    var mode = $('input[name=npcTasiMod]:checked').val();
    var payload = transferKeys.map(function(k){ var p = k.split('|'); return { i: num(p[0]), c: num(p[1]) }; });
    var from = num(currentCat.shop_vnum);
    var $b = $('#npcTasiOnay').prop('disabled', true);
    post('Tasi', { from_shop: from, to_shop: to, mode: mode, items: JSON.stringify(payload) }, function(){
      sel = {};
      var back = { npc: current.npc_vnum, shop: from };
      pendingReturn = null;
      $('#npcTasiModal').one('hidden.bs.modal', function(){
        loadCards(function(){ var npc = findByShop(to) || findByShop(back.shop); if (npc) openNpc(npc, (mode === 'move' ? back.shop : to)); });
      }).modal('hide');
    }).always(function(){ $b.prop('disabled', false); });
  }

  // ---------------------------------------------------------------- B5: kategori kopyala
  function openKopya(){
    if (!currentCat) return;
    $('#npcKopyaId').val(''); $('#npcKopyaAd').val(((currentCat.name || '') + ' (kopya)').slice(0, 32));
    var $n = $('#npcKopyaNpc'); $n.empty().trigger('change');
    selectSearch($n, '/Canavar/Canavarlar', $('#npcKopyaModal'), 'NPC seç (boş = aynı)');
    openChild('#npcKopyaModal');
  }
  function doKopya(){
    var from = num(currentCat.shop_vnum);
    var data = { from_shop: from, new_vnum: $('#npcKopyaId').val(), name: $('#npcKopyaAd').val(), npc_vnum: $('#npcKopyaNpc').val() || '' };
    var $b = $('#npcKopyaOnay').prop('disabled', true);
    post('KategoriKopyala', data, function(r){
      pendingReturn = null;
      $('#npcKopyaModal').one('hidden.bs.modal', function(){
        loadCards(function(){ var npc = findByShop(r.shop_vnum); if (npc) openNpc(npc, r.shop_vnum); });
      }).modal('hide');
    }).always(function(){ $b.prop('disabled', false); });
  }

  // ---------------------------------------------------------------- B6: şablonlar
  function openSablon(){
    if (!currentCat) return;
    $('#npcSablonKaynak').text((currentCat.name || '') + ' #' + currentCat.shop_vnum);
    $('#npcSablonAd').val(''); $('#npcSablonNot').val('');
    loadSablonlar();
    openChild('#npcSablonModal');
  }
  function loadSablonlar(){
    var $l = $('#npcSablonListe').html('<div class="text-muted">Yükleniyor...</div>');
    $.getJSON(base + '/NPC/SablonListe').done(function(r){
      $l.empty();
      var list = (r && r.templates) || [];
      if (!list.length) { $l.html('<div class="text-muted">Kayıtlı şablon yok. Yukarıdan mevcut kategoriyi şablon olarak kaydedebilirsiniz.</div>'); return; }
      list.forEach(function(t){
        var $r = $('<div class="row-tpl"></div>');
        $r.append($('<div class="t"></div>').append($('<div class="fw-semibold"></div>').text(t.name)).append($('<div class="small text-muted"></div>').text(t.item_count + ' eşya' + (t.note ? ' · ' + t.note : ''))));
        $r.append($('<button type="button" class="btn btn-sm btn-primary">Uygula</button>').on('click', function(){ applySablon(t); }));
        if (can.del) $r.append($('<button type="button" class="btn btn-sm btn-outline-danger">Sil</button>').on('click', function(){
          swalOk({ title: 'Şablon silinsin mi?', text: t.name }).then(function(x){ if (x.value) post('SablonSil', { template_id: t.id }, loadSablonlar); });
        }));
        $l.append($r);
      });
    }).fail(function(){ $l.html('<div class="text-danger">Şablonlar alınamadı</div>'); });
  }
  function saveSablon(){
    var name = $.trim($('#npcSablonAd').val());
    if (!name) return toastr['error']('Şablon adı girin');
    post('SablonKaydet', { shop_vnum: num(currentCat.shop_vnum), name: name, note: $('#npcSablonNot').val() }, function(){ $('#npcSablonAd').val(''); $('#npcSablonNot').val(''); loadSablonlar(); });
  }
  function applySablon(t){
    Swal.fire({
      title: '"' + t.name + '" uygulansın mı?', input: 'radio',
      inputOptions: { append: 'Mevcut eşyaların yanına ekle', replace: 'Kategoriyi şablonla değiştir (mevcut eşyalar silinir)' },
      inputValue: 'append', showCancelButton: true, confirmButtonText: 'Uygula', cancelButtonText: 'Vazgeç'
    }).then(function(r){
      if (!r.value || r.dismiss) return;
      var shop = num(currentCat.shop_vnum);
      post('SablonUygula', { template_id: t.id, shop_vnum: shop, mode: r.value }, function(){
        pendingReturn = null;
        $('#npcSablonModal').one('hidden.bs.modal', function(){
          loadCards(function(){ var npc = findByShop(shop); if (npc) openNpc(npc, shop); });
        }).modal('hide');
      });
    });
  }

  // ---------------------------------------------------------------- B7: toplu VNUM
  var topluTimer = null, topluOk = 0;
  function topluOnizle(){
    var txt = $('#npcTopluMetin').val();
    var $tb = $('#npcTopluOnizleme');
    if (!$.trim(txt)) { $tb.empty(); $('#npcTopluEkleBtn').prop('disabled', true); $('#npcTopluOzet').text('Önizleme listeyi yazdıkça otomatik güncellenir.'); return; }
    $.ajax({ url: base + '/NPC/TopluEkle', method: 'POST', dataType: 'json', data: csrf({ shop_vnum: num(currentCat.shop_vnum), lines: txt, onizleme: 1 }) })
      .done(function(r){
        $tb.empty();
        if (!r || r.error) { $('#npcTopluOzet').text((r && r.error) || 'Önizleme hatası'); topluOk = 0; $('#npcTopluEkleBtn').prop('disabled', true); return; }
        topluOk = 0;
        (r.rows || []).forEach(function(x){
          if (x.status === 'ok') topluOk++;
          var $tr = $('<tr></tr>');
          var $im = $('<img class="npc-bas-ico" alt="" style="width:32px;height:32px">');
          setIcon($im, x.icon, x.vnum);
          $tr.append($('<td style="width:44px"></td>').append($im));
          $tr.append($('<td></td>').html('<div class="fw-semibold">' + esc(x.name || ('#' + x.vnum)) + '</div><div class="small text-muted">vnum ' + num(x.vnum) + '</div>'));
          $tr.append($('<td></td>').text('× ' + x.count));
          $tr.append($('<td></td>').text(x.yang > 0 ? fmt(x.yang) + ' Yang' : 'varsayılan'));
          var $st = $('<span class="badge"></span>').text(x.status === 'ok' ? 'eklenecek' : x.message).addClass(x.status === 'ok' ? 'bg-success' : (x.status === 'atla' ? 'bg-secondary' : 'bg-danger'));
          $tr.append($('<td class="text-end"></td>').append($st));
          $tb.append($tr);
        });
        $('#npcTopluOzet').text(topluOk + ' eşya eklenecek · boş slot: ' + (r.free || 0));
        $('#npcTopluEkleBtn').prop('disabled', topluOk === 0);
      });
  }
  function topluEkle(){
    var $b = $('#npcTopluEkleBtn').prop('disabled', true);
    post('TopluEkle', { shop_vnum: num(currentCat.shop_vnum), lines: $('#npcTopluMetin').val() }, function(){
      $('#npcTopluMetin').val(''); $('#npcTopluOnizleme').empty(); refreshCurrent();
      $('a[href="#npcTabListe"]').trigger('click');
    }).always(function(){ $b.prop('disabled', false); });
  }

  // ---------------------------------------------------------------- mağaza (NPC) ekle / düzenle / sil
  function showShopModal(){ openChild('#npcMagazaModal'); }
  function fillShopForm(mode, shop){
    var $title = $('#npcMagazaBaslik');
    var label = $title.data(mode);
    $title.text(label);
    $('#npcMagazaKaydet').text(label).prop('disabled', false);
    $('#npcMagazaForm').data('mode', mode);
    $('#npcMagazaId').val(shop.vnum);
    $('#npcMagazaEskiId').val(mode === 'duzenle' ? shop.vnum : '');
    $('#npcMagazaIdNot').text(mode === 'duzenle' && num(shop.items) ? 'ID değişirse ' + shop.items + ' eşya da yeni ID\'ye taşınır.' : '');
    var $npc = $('#npcMagazaNpc').empty();
    if (shop.npc) $npc.append(new Option(shop.npc.vnum + ' - ' + (shop.npc.name || (num(shop.npc.vnum) ? '' : 'NPC bağlı değil')), shop.npc.vnum, true, true));
    $npc.trigger('change.select2');
    $('#npcMagazaAd').val(shop.name);
  }
  function newShop(npc){
    var bound = npc && num(npc.npc_vnum) ? { vnum: npc.npc_vnum, name: npc.name } : null;
    $.getJSON(base + '/NPC/NpcKartlar').done(function(r){
      var mx = 0; ((r && r.npcs) || []).forEach(function(n){ (n.categories || []).forEach(function(c){ mx = Math.max(mx, num(c.shop_vnum)); }); });
      fillShopForm('ekle', { vnum: mx + 1, npc: bound, name: bound ? bound.name : '' });
      showShopModal();
    }).fail(function(){ fillShopForm('ekle', { vnum: 0, npc: bound, name: '' }); showShopModal(); });
  }
  function editShop(){
    if (!currentCat) return;
    $('.site_loading').show();
    $.getJSON(base + '/NPC/Detay/' + num(currentCat.shop_vnum)).done(function(r){
      if (!r || r.error) { toastr['error']((r && r.error) || 'NPC bilgisi alınamadı'); return; }
      fillShopForm('duzenle', { vnum: r.vnum, npc: r.npc_vnum, name: r.name, items: r.item_count });
      showShopModal();
    }).fail(function(){ toastr['error']('NPC bilgisi alınamadı'); })
      .always(function(){ $('.site_loading').hide(); });
  }
  function saveShop(e){
    e.preventDefault();
    var mode = $('#npcMagazaForm').data('mode');
    var id = $('#npcMagazaId').val();
    var data = { name: $('#npcMagazaAd').val(), npc_vnum: $('#npcMagazaNpc').val() || '0' };
    if (mode === 'duzenle') { data.vnum = $('#npcMagazaEskiId').val(); data.newVnum = id; }
    else data.vnum = id;
    var $btn = $('#npcMagazaKaydet').prop('disabled', true);
    post(mode === 'duzenle' ? 'Duzenle' : 'Ekle', data, function(){
      pendingReturn = null;
      $('#npcMagazaModal').one('hidden.bs.modal', function(){
        $('#npcAra').val('');
        loadCards(function(){
          var npc = findByShop(id);
          if (npc) openNpc(npc, id);
        });
      }).modal('hide');
    }).always(function(){ $btn.prop('disabled', false); });
  }
  function deleteShop(){
    if (!currentCat) return;
    var shop = currentCat.shop_vnum, n = num(currentCat.item_count);
    swalOk({
      title: 'Kategori silinsin mi?',
      html: '<b>' + esc((currentCat.name || '') + ' #' + shop) + '</b><br>' +
        (n ? esc(n + ' eşya da silinecek.') + '<br>' : '') + '<small>"Geri Al" ile geri alınabilir.</small>'
    }).then(function(result){
      if (!result.value) return;
      post('Sil', { vnum: shop }, function(){ currentCat = null; refreshAfterDelete(); });
    });
  }
  function refreshAfterDelete(){
    var npcVnum = current ? current.npc_vnum : null;
    loadCards(function(){
      var npc = findNpc(npcVnum);
      if (npc) renderNpc(npc);
      else $('#npcBasModal').modal('hide');
    });
  }

  // ---------------------------------------------------------------- B8: geri al
  function doUndo(){
    if (!undoInfo) return;
    swalOk({ title: 'Son değişiklik geri alınsın mı?', html: esc(undoInfo.action), confirmButtonText: 'Geri Al' }).then(function(r){
      if (!r.value) return;
      post('GeriAl', {}, function(){
        if ($('#npcBasModal').hasClass('show')) refreshCurrent(); else loadCards();
      });
    });
  }

  // ---------------------------------------------------------------- A4: veri kontrolü
  function scanSection(cls, title, count, body, fixBtn){
    var $s = $('<div class="npc-scan-sec"></div>').addClass(cls);
    var $h = $('<div class="h"></div>').append($('<span></span>').text(title)).append($('<span class="badge bg-secondary ms-1"></span>').text(count));
    if (fixBtn) $h.append($('<span class="ms-auto"></span>').append(fixBtn));
    $s.append($h);
    if (body) $s.append($('<div class="b"></div>').append(body));
    return $s;
  }
  function openShopLink(shop, label){
    return $('<a href="#" class="me-2"></a>').text(label).on('click', function(e){
      e.preventDefault();
      var npc = findByShop(shop);
      if (!npc) return;
      $('#npcTaraModal').one('hidden.bs.modal', function(){ openNpc(npc, shop); }).modal('hide');
    });
  }
  function runScan(){
    var $b = $('#npcTaraIcerik').html('Taranıyor...');
    $.getJSON(base + '/NPC/Tara').done(function(r){
      if (!r || !r.ok) { $b.html('<div class="text-danger">Tarama başarısız' + (r && r.error ? ': ' + esc(r.error) : '') + '</div>'); return; }
      $b.empty();
      var conn = r.connection || {};
      var $c = $('<div class="small mb-3"></div>');
      $c.append($('<span class="badge me-1"></span>').addClass(conn.p2p ? 'bg-success' : 'bg-danger').text('Oyun bağlantısı: ' + (conn.p2p ? 'açık' : 'kapalı')));
      $c.append($('<span class="badge me-1"></span>').addClass(conn.url ? 'bg-success' : 'bg-danger').text('Kontrol API adresi: ' + (conn.url ? 'tanımlı' : 'yok')));
      $c.append($('<span class="badge"></span>').addClass(conn.token ? 'bg-success' : 'bg-danger').text('Token: ' + (conn.token ? 'tanımlı' : 'boş')));
      $b.append($c);

      var $fix1 = (r.can_fix && r.orphans.length) ? $('<button type="button" class="btn btn-sm btn-danger">Öksüz eşyaları sil</button>').on('click', function(){ fix('orphans', r.orphans.length + ' mağazaya bağlı öksüz eşyalar silinsin mi?'); }) : null;
      var $o = $('<div></div>');
      r.orphans.forEach(function(o){ $o.append($('<div></div>').text('Mağaza #' + o.shop_vnum + ' yok · ' + o.n + ' eşya satırı kalmış')); });
      $b.append(scanSection(r.orphans.length ? 'bad' : 'ok', 'Öksüz eşya satırları (mağazası olmayan)', r.orphans.length, r.orphans.length ? $o : null, $fix1));

      var $fix2 = (r.can_fix && r.bad_items.length) ? $('<button type="button" class="btn btn-sm btn-danger">Geçersiz eşyaları sil</button>').on('click', function(){ fix('bad_items', r.bad_items.length + ' geçersiz eşya satırı silinsin mi?'); }) : null;
      var $bi = $('<div></div>');
      r.bad_items.forEach(function(o){ $bi.append($('<div></div>').text('Mağaza #' + o.shop_vnum + ' · item #' + o.item_vnum + ' × ' + o.count + ' item_proto içinde yok')); });
      $b.append(scanSection(r.bad_items.length ? 'bad' : 'ok', 'item_proto\'da olmayan eşyalar', r.bad_items.length, r.bad_items.length ? $bi : null, $fix2));

      var $be = $('<div></div>');
      r.bad_extras.forEach(function(o){ var ids = [o.bad_pay, o.bad1, o.bad2, o.bad3].filter(function(x){ return num(x) > 0; }); $be.append($('<div></div>').text('Mağaza #' + o.shop_vnum + ' · item #' + o.item_vnum + ' × ' + o.count + ' → ödeme eşyası yok: ' + ids.join(', '))); });
      $b.append(scanSection(r.bad_extras.length ? 'bad' : 'ok', 'Geçersiz ödeme (ek item) eşyaları', r.bad_extras.length, r.bad_extras.length ? $be : null));

      var $bn = $('<div></div>');
      r.bad_npc.forEach(function(o){ $bn.append($('<div></div>').append(openShopLink(o.shop_vnum, '#' + o.shop_vnum + ' ' + o.name)).append(document.createTextNode('NPC #' + o.npc_vnum + ' mob_proto içinde yok'))); });
      $b.append(scanSection(r.bad_npc.length ? 'bad' : 'ok', 'Olmayan NPC\'ye bağlı mağazalar', r.bad_npc.length, r.bad_npc.length ? $bn : null));

      var $ov = $('<div></div>');
      r.over.forEach(function(o){ $ov.append($('<div></div>').append(openShopLink(o.shop_vnum, '#' + o.shop_vnum + ' ' + o.name)).append(document.createTextNode(o.count + ' eşya (sınır ' + r.limit + '; fazlası oyunda görünmez)'))); });
      $b.append(scanSection(r.over.length ? 'bad' : 'ok', 'Slot sınırını aşan kategoriler', r.over.length, r.over.length ? $ov : null));

      var $em = $('<div></div>');
      r.empty.forEach(function(o){ $em.append($('<span class="me-2"></span>').append(openShopLink(o.shop_vnum, '#' + o.shop_vnum + ' ' + o.name))); });
      $b.append(scanSection(r.empty.length ? 'warn' : 'ok', 'Boş kategoriler', r.empty.length, r.empty.length ? $em : null));
    }).fail(function(){ $b.html('<div class="text-danger">/NPC/Tara hatası</div>'); });
  }
  function fix(action, question){
    swalOk({ title: 'Düzeltme', text: question + ' (Geri Al ile geri alınabilir)' }).then(function(r){
      if (r.value) post('TaraDuzelt', { action: action }, function(){ runScan(); loadCards(); });
    });
  }

  // ---------------------------------------------------------------- sunucuya gönder
  function sendToServer(){
    var $btns = $('.npcSunucuyaGonder').prop('disabled', true);
    post('SunucuyaGonder', {}, function(){ loadCards(); }).always(function(){ $btns.prop('disabled', false); });
  }

  // ---------------------------------------------------------------- olaylar
  $('#npcAra').on('input', renderCards);
  $('#npcSirala').on('change', renderCards);
  $('#npcFiltre').on('click', '.npc-chip', function(){
    npcFilter = $(this).data('f');
    $('#npcFiltre .npc-chip').removeClass('active'); $(this).addClass('active');
    renderCards();
  });
  $('.npcSunucuyaGonder').on('click', sendToServer);
  $('#npcGeriAlBtn, #npcGeriAlModalBtn').on('click', doUndo);
  $('#npcTaraBtn').on('click', function(){ $('#npcTaraModal').modal('show'); runScan(); });
  $('#npcTaraYenile').on('click', runScan);

  $('#npcItemAra').on('input', renderItems);
  $('#npcItemFiltre').on('change', renderItems);
  $('#npcSelAll').on('change', function(){
    var on = this.checked;
    visibleItems().forEach(function(it){ if (on) sel[keyOf(it)] = true; else delete sel[keyOf(it)]; });
    renderItems(); renderGrid();
  });
  $('#npcBulkBar').on('click', '[data-bulk]', onBulk);
  $('.npc-bas-sort').on('click', function(){
    var key = $(this).data('sort');
    itemSort = { key: key, dir: itemSort.key === key ? -itemSort.dir : 1 };
    renderItems();
  });

  $('#npcBasModal').on('shown.bs.modal', bootItemSelects);
  bootItemSelects();
  $('#npcBasAddBtn').on('click', addItem);
  $('#npcBasAddItem').on('select2:select select2:clear', addHint);
  $('#npcBasAddCount').on('input', addHint);
  $('#npcBasEditSave').on('click', saveEdit);
  $('#npcBasEditCancel').on('click', function(){ $('#npcBasEditBox').hide(); });
  $('#npcBasEditItem').on('select2:select select2:clear', editHint);
  $('#npcBasEditCount').on('input', editHint);
  // Ek item seçilince adet boş kalmasın
  $('#npcBasModal').on('select2:select', '.NpcBasItemSel', function(){
    var $count = $('#' + this.id + 'c');
    if ($count.length && num($(this).val()) > 0 && num($count.val()) <= 0) $count.val(1);
  });
  $('#npcTopluMetin').on('input', function(){ clearTimeout(topluTimer); topluTimer = setTimeout(topluOnizle, 450); });
  $('#npcTopluEkleBtn').on('click', topluEkle);
  $('#npcTasiOnay').on('click', doTransfer);
  $('#npcKopyaOnay').on('click', doKopya);
  $('#npcKategoriKopyalaBtn').on('click', openKopya);
  $('#npcSablonBtn').on('click', openSablon);
  $('#npcSablonKaydet').on('click', saveSablon);

  if (can.add || can.edit) {
    selectSearch($('#npcMagazaNpc'), '/Canavar/Canavarlar', $('#npcMagazaModal'), 'NPC seç');
    // NPC seçilince ad alanı NPC adıyla dolsun
    $('#npcMagazaNpc').on('select2:select', function(e){
      var parts = String(e.params.data.text || '').split(' - ');
      if (parts.length > 1 && $.trim(parts.slice(1).join(' - '))) $('#npcMagazaAd').val($.trim(parts.slice(1).join(' - ')).slice(0, 32));
    });
    $('#npcMagazaForm').on('submit', saveShop);
  }
  $('#npcYeniBtn').on('click', function(){ newShop(null); });
  $('#npcKategoriYeniBtn').on('click', function(){ newShop(current); });
  $('#npcMagazaDuzenleBtn').on('click', editShop);
  $('#npcMagazaSilBtn').on('click', deleteShop);

  loadCards();
});
