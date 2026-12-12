<?=view('Static/Header')?>
<?=view('WikiYonetimi/Stil')?>
<div class="container-xl">
  <div class="wy-hero">
    <div>
      <h1>Wiki Yönetimi</h1>
      <p>Oyundaki ansiklopedinin (wiki) listelerini buradan düzenlersiniz.</p>
    </div>
    <?=view('WikiYonetimi/Nav', ['aktif' => 'liste'])?>
  </div>

  <div class="wy-steps">
    <div class="wy-step"><b class="n">1</b><div><strong>Düzenle</strong>Soldan bir bölüm seçin, listeye ekleme veya silme yapın.</div></div>
    <div class="wy-step"><b class="n">2</b><div><strong>Kaydet</strong>Alttaki çubuktan <i>Sadece Kaydet</i> ile panelde saklayın. Oyunculara gitmez.</div></div>
    <div class="wy-step"><b class="n">3</b><div><strong>Yayınla</strong><i>Kaydet ve Yayınla</i> ile oyunculara gönderin. Oyunu yeniden açınca görürler.</div></div>
  </div>
  <div class="alert alert-success d-flex gap-2 align-items-center"><span style="font-size:1.3rem">📦</span><div><b>Yayınlanan dosya Otopack'e otomatik eklenir.</b> Elle yükleme yapmanız gerekmez; oyuncular oyunu Otopack ile açtıklarında yeni dosyayı kendiliğinden indirir.</div></div>

  <?php if ($error !== ''): ?><div class="alert alert-warning"><?=esc($error)?></div><?php endif; ?>
  <input type="hidden" id="wyCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">

  <div class="row g-3">
    <div class="col-lg-3">
      <div class="card"><div class="card-body p-2 wy-side"><div class="list-group list-group-flush" id="wyTabs"></div></div></div>
    </div>
    <div class="col-lg-9">
      <div class="card"><div class="card-body" id="wyBody"></div></div>
    </div>
  </div>

  <div class="wy-bar">
    <div class="wy-state" id="wyState"><span class="wy-dot"></span><span id="wyStateTxt">Tüm değişiklikler kayıtlı</span></div>
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn" href="<?=base_url('WikiYonetimi/Indir')?>" title="Oyunculara giden dosyayı bilgisayarınıza indirir">⬇ Dosyayı indir</a>
      <button type="button" class="btn" id="wySave" disabled>💾 Sadece Kaydet</button>
      <button type="button" class="btn btn-primary" id="wyPub" disabled>🚀 Kaydet ve Oyunculara Yayınla</button>
    </div>
  </div>
</div>
<script>
(function(){
  var D = <?=json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)?>;
  var NAMES = <?=json_encode($names, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT | JSON_INVALID_UTF8_SUBSTITUTE)?>;
  var CT = <?=json_encode($chestTypes, JSON_UNESCAPED_UNICODE)?>;
  var BACKUPS = <?=json_encode($backups, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)?>;
  var AraUrl = <?=json_encode(base_url('WikiYonetimi/Ara'))?>;
  var KaydetUrl = <?=json_encode(base_url('WikiYonetimi/Kaydet'))?>;
  var GeriUrl = <?=json_encode(base_url('WikiYonetimi/GeriYukle'))?>;
  var SistemUrl = <?=json_encode(base_url('SistemKontrol/Index'))?>;
  var csrf = document.getElementById('wyCsrf');
  var body = document.getElementById('wyBody');
  var tabsEl = document.getElementById('wyTabs');
  var btnSave = document.getElementById('wySave'), btnPub = document.getElementById('wyPub');
  var stateEl = document.getElementById('wyState'), stateTxt = document.getElementById('wyStateTxt');
  var tab = 'chests', chestType = 'boss', dirty = false;
  var CHEST_HELP = {
    boss: 'Boss canavarlardan düşen sandıklar.',
    dungeon: 'Zindanların sonunda çıkan sandıklar.',
    other: 'Diğer sandıklar (etkinlik dışı, genel).',
    event: 'Etkinliklerde verilen sandıklar.'
  };
  var LISTS = {
    mobs: [['eventboss','Etkinlik Bossları','mob','Bu canavarlar wikide "Etkinlik" bossu olarak gösterilir.'],
           ['showmonster','Her Zaman Gösterilecek Canavarlar','mob','Eşya düşürmese bile wiki canavar listesine girer.'],
           ['hidemonster','Gizlenecek Canavarlar','mob','Eşya düşürse bile wiki listesinde görünmez.']],
    items: [['hideitem','Wikide Gizlenecek Eşyalar','item','Silah, zırh ve takı listelerinde görünmez. Eşyanın +0…+9 hepsi birlikte gizlenir.']]
  };
  var TABS = [
    ['chests','🎁','Sandıklar','Hangi sandık hangi canavardan düşer'],
    ['mobs','👹','Canavarlar','Boss, gizli ve zorla gösterilenler'],
    ['items','🗡️','Eşyalar','Wikide gizlenecek eşyalar'],
    ['menu','📌','Yan Menü İkonu','Wiki ikonunu açıp kapatma'],
    ['backups','🕘','Yedekler','Eski ayarlara geri dön']
  ];

  function esc(s){ return String(s).replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  function nameOf(t, v){ var n = (NAMES[t] || {})[v]; return n ? n : ''; }
  function setDirty(){
    dirty = true; btnSave.disabled = false; btnPub.disabled = false;
    stateEl.classList.add('dirty'); stateTxt.textContent = 'Kaydedilmemiş değişiklikler var';
  }
  function setClean(){
    dirty = false; btnSave.disabled = true; btnPub.disabled = true;
    stateEl.classList.remove('dirty'); stateTxt.textContent = 'Tüm değişiklikler kayıtlı';
  }
  function countOf(k){
    if (k === 'chests') { var n = 0; Object.keys(D.chests).forEach(function(t){ n += D.chests[t].length; }); return n; }
    if (k === 'mobs') return D.lists.eventboss.length + D.lists.showmonster.length + D.lists.hidemonster.length;
    if (k === 'items') return D.lists.hideitem.length;
    if (k === 'backups') return BACKUPS.length;
    return '';
  }

  function lookup(t, v, cb){
    v = parseInt(v, 10);
    if (!v) { cb(''); return; }
    if ((NAMES[t] || {})[v] !== undefined) { cb(NAMES[t][v]); return; }
    fetch(AraUrl + '?t=' + t + '&q=' + v, {credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
      var nm = '';
      (j.rows || []).forEach(function(x){ if (x.vnum === v) nm = x.name; });
      if (!NAMES[t]) NAMES[t] = {};
      NAMES[t][v] = nm;
      cb(nm);
    }).catch(function(){ cb(''); });
  }

  // ad/numara arama kutusu: secince cb(vnum, ad)
  function searchBox(t, placeholder, cb){
    var wrap = document.createElement('div');
    wrap.style.position = 'relative';
    wrap.innerHTML = '<input type="text" class="form-control" placeholder="' + esc(placeholder) + '">';
    var inp = wrap.firstChild, box = null, timer = null;
    function close(){ if (box) { box.remove(); box = null; } }
    inp.addEventListener('input', function(){
      clearTimeout(timer);
      var q = inp.value.trim();
      if (q.length < 1) { close(); return; }
      timer = setTimeout(function(){
        fetch(AraUrl + '?t=' + t + '&q=' + encodeURIComponent(q), {credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
          close();
          if (!j.rows || !j.rows.length) return;
          box = document.createElement('div'); box.className = 'wy-sug';
          j.rows.forEach(function(x){
            var d = document.createElement('div'); d.textContent = x.vnum + ' — ' + x.name;
            d.addEventListener('mousedown', function(e){
              e.preventDefault();
              if (!NAMES[t]) NAMES[t] = {};
              NAMES[t][x.vnum] = x.name;
              cb(x.vnum, x.name); inp.value = ''; close();
            });
            box.appendChild(d);
          });
          wrap.appendChild(box);
        });
      }, 250);
    });
    inp.addEventListener('blur', function(){ setTimeout(close, 150); });
    inp.addEventListener('keydown', function(e){
      if (e.key === 'Enter') {
        var q = inp.value.trim();
        if (/^\d+$/.test(q)) { cb(parseInt(q, 10), nameOf(t, parseInt(q, 10))); inp.value = ''; close(); }
      }
    });
    return wrap;
  }

  function vnumCell(t, val, onChange){
    var row = document.createElement('div'); row.className = 'wy-cell';
    var inp = document.createElement('input'); inp.type = 'number'; inp.min = '0'; inp.className = 'form-control form-control-sm wy-v'; inp.value = val;
    var nm = document.createElement('span'); nm.className = 'wy-n';
    function paint(v){
      if (!parseInt(v, 10)) { nm.textContent = t === 'mob' ? '— canavar yok —' : ''; nm.className = 'wy-n text-muted'; return; }
      lookup(t, v, function(n){ nm.textContent = n || 'bulunamadı'; nm.className = 'wy-n' + (n ? '' : ' wy-bad'); });
    }
    inp.addEventListener('change', function(){ onChange(parseInt(inp.value, 10) || 0); paint(inp.value); setDirty(); });
    row.appendChild(inp); row.appendChild(nm); paint(val);
    return row;
  }

  function delCell(fn){
    var c = document.createElement('div'); c.className = 'wy-cell';
    var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-outline-danger'; b.textContent = 'Sil'; b.title = 'Satırı sil';
    b.addEventListener('click', function(){ fn(); setDirty(); render(); });
    c.appendChild(b); return c;
  }

  function section(title, help){
    return '<h3 class="wy-title">' + esc(title) + '</h3><p class="wy-help">' + help + '</p>';
  }

  function renderChests(){
    var h = section('Sandıklar', 'Her satırda bir <b>sandık eşyası</b> ve o sandığı düşüren <b>canavar</b> vardır. Canavarı yoksa canavar kutusunu 0 bırakın.');
    h += '<div class="wy-chips">';
    Object.keys(CT).forEach(function(k){
      h += '<button type="button" class="wy-chip' + (k === chestType ? ' on' : '') + '" data-ct="' + k + '">' + esc(CT[k]) + '<i>' + D.chests[k].length + '</i></button>';
    });
    h += '</div><div class="text-muted mb-2" style="font-size:.85rem">' + esc(CHEST_HELP[chestType] || '') + '</div>';
    h += '<div id="wyRows"></div>';
    h += '<div class="wy-add"><h4>➕ Yeni sandık ekle</h4><div class="row g-2"><div class="col-md-5" id="wyAddChest"></div><div class="col-md-5" id="wyAddBoss"></div><div class="col-md-2"><button type="button" class="btn btn-success w-100" id="wyAdd">Ekle</button></div></div><div class="text-muted mt-2" style="font-size:.8rem">Kutuya eşya/canavar adı veya numarası yazın, çıkan listeden seçin.</div></div>';
    body.innerHTML = h;
    Array.prototype.forEach.call(body.querySelectorAll('[data-ct]'), function(b){
      b.addEventListener('click', function(){ chestType = b.getAttribute('data-ct'); render(); });
    });
    var rows = document.getElementById('wyRows');
    var arr = D.chests[chestType];
    if (!arr.length) {
      rows.innerHTML = '<div class="wy-empty">Bu grupta henüz sandık yok. Aşağıdan ekleyebilirsiniz.</div>';
    } else {
      var g = document.createElement('div'); g.className = 'wy-grid';
      g.innerHTML = '<div class="wy-head">Sandık eşyası</div><div class="wy-head">Düşüren canavar</div><div class="wy-head"></div>';
      arr.forEach(function(r, i){
        g.appendChild(vnumCell('item', r[0], function(v){ r[0] = v; }));
        g.appendChild(vnumCell('mob', r[1], function(v){ r[1] = v; }));
        g.appendChild(delCell(function(){ arr.splice(i, 1); }));
      });
      rows.appendChild(g);
    }
    var pc = 0, pb = 0;
    document.getElementById('wyAddChest').appendChild(searchBox('item', 'Sandık eşyası ara…', function(v, n){ pc = v; document.getElementById('wyAddChest').firstChild.firstChild.placeholder = '✔ ' + (n || v); }));
    document.getElementById('wyAddBoss').appendChild(searchBox('mob', 'Canavar ara… (boş = canavarsız)', function(v, n){ pb = v; document.getElementById('wyAddBoss').firstChild.firstChild.placeholder = '✔ ' + (n || v); }));
    document.getElementById('wyAdd').addEventListener('click', function(){
      if (!pc) { alert('Önce bir sandık eşyası seçin.'); return; }
      D.chests[chestType].push([pc, pb]); setDirty(); render();
    });
  }

  function renderLists(title, help, cfgs){
    body.innerHTML = section(title, help);
    cfgs.forEach(function(c){
      var key = c[0], arr = D.lists[key];
      var sec = document.createElement('div'); sec.className = 'mb-4';
      sec.innerHTML = '<h4 class="mb-1" style="font-size:1rem">' + esc(c[1]) + ' <span class="wy-cnt">' + arr.length + '</span></h4><div class="text-muted mb-2" style="font-size:.85rem">' + esc(c[3]) + '</div>';
      var rows = document.createElement('div');
      if (!arr.length) {
        rows.innerHTML = '<div class="wy-empty" style="padding:14px">Liste boş.</div>';
      } else {
        var g = document.createElement('div'); g.className = 'wy-grid one';
        arr.forEach(function(v, i){
          g.appendChild(vnumCell(c[2], v, function(nv){ arr[i] = nv; }));
          g.appendChild(delCell(function(){ arr.splice(i, 1); }));
        });
        rows.appendChild(g);
      }
      sec.appendChild(rows);
      var add = document.createElement('div'); add.className = 'wy-add';
      add.innerHTML = '<h4>➕ Listeye ekle</h4>';
      add.appendChild(searchBox(c[2], 'Ad veya numara yazıp listeden seçin…', function(v){
        if (arr.indexOf(v) < 0) { arr.push(v); setDirty(); render(); }
      }));
      sec.appendChild(add);
      body.appendChild(sec);
      if (c !== cfgs[cfgs.length - 1]) { body.appendChild(document.createElement('hr')); }
    });
  }

  function renderMenu(){
    body.innerHTML = section('Yan Menü İkonu', 'Envanterin yanındaki menüden artık wiki ikonu kalktı. Wiki alt çubuktaki butondan ve <b>F10</b> tuşundan açılır.') +
      '<div class="wy-add" style="margin-top:0"><h4>Wiki\'yi tamamen açıp kapatmak</h4><p class="mb-3">Oyuncular için wiki\'yi geçici olarak kapatmak isterseniz <b>Sistemler → Sistem Aç / Kapat</b> sayfasındaki <b>Wiki (Ansiklopedi)</b> anahtarını kullanın. Kapatınca alt çubuk butonu gizlenir ve F10 çalışmaz. Oyunu yeniden başlatmak gerekmez.</p><a class="btn btn-primary" href="' + SistemUrl + '">Sistem Aç / Kapat sayfasına git →</a></div>';
  }

  function renderBackups(){
    var h = section('Yedekler', 'Her kaydetmeden önce eski ayar dosyası kendiliğinden yedeklenir (son 40). Bir yedeği geri yüklerseniz sayfa yenilenir; oyunculara göndermek için tekrar yayınlamanız gerekir.');
    if (!BACKUPS.length) h += '<div class="wy-empty">Henüz yedek yok. İlk kaydetmeden sonra burada görünür.</div>';
    BACKUPS.forEach(function(b){
      h += '<div class="wy-cell"><span class="wy-n">🕘 ' + esc(b.time) + ' <span class="text-muted" style="font-weight:400">(' + esc(b.name) + ')</span></span><button type="button" class="btn btn-sm" data-restore="' + esc(b.name) + '">Geri yükle</button></div>';
    });
    body.innerHTML = h;
    Array.prototype.forEach.call(body.querySelectorAll('[data-restore]'), function(b){
      b.addEventListener('click', function(){
        if (!confirm('Bu yedek geri yüklensin mi? Şu anki ayarlar da yedeklenir.')) return;
        post(GeriUrl, {name: b.getAttribute('data-restore')}, function(j){ if (j.ok) { dirty = false; location.reload(); } });
      });
    });
  }

  function renderTabs(){
    tabsEl.innerHTML = '';
    TABS.forEach(function(t){
      var a = document.createElement('a');
      a.className = 'list-group-item' + (t[0] === tab ? ' active' : '');
      var c = countOf(t[0]);
      a.innerHTML = '<span style="font-size:1.3rem">' + t[1] + '</span><span class="t"><b>' + t[2] + '</b><small>' + t[3] + '</small></span>' + (c !== '' ? '<span class="wy-cnt">' + c + '</span>' : '');
      a.addEventListener('click', function(){ tab = t[0]; render(); });
      tabsEl.appendChild(a);
    });
  }

  function render(){
    renderTabs();
    if (tab === 'chests') renderChests();
    else if (tab === 'mobs') renderLists('Canavarlar', 'Wiki canavar listesinde hangi canavarların görüneceğini belirler.', LISTS.mobs);
    else if (tab === 'items') renderLists('Eşyalar', 'Wiki eşya listelerinde görünmesini istemediğiniz eşyaları buraya ekleyin.', LISTS.items);
    else if (tab === 'menu') renderMenu();
    else renderBackups();
  }

  function notify(kind, msg){
    var d = document.createElement('div');
    d.className = 'alert alert-' + (kind === 'ok' ? 'success' : 'danger');
    d.style.cssText = 'position:fixed;right:20px;top:20px;z-index:9999;max-width:420px;box-shadow:0 6px 24px rgba(0,0,0,.3)';
    d.textContent = msg; document.body.appendChild(d);
    setTimeout(function(){ d.remove(); }, 5000);
  }

  function post(url, obj, cb){
    var fd = new FormData();
    fd.set(csrf.name, csrf.value);
    Object.keys(obj).forEach(function(k){ fd.set(k, obj[k]); });
    fetch(url, {method:'POST', body:fd, credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(j){
      if (j.csrf) csrf.value = j.csrf;
      notify(j.ok ? 'ok' : 'err', j.msg || (j.ok ? 'Tamam' : 'Hata'));
      cb(j);
    }).catch(function(){ notify('err', 'Yanıt alınamadı. Oturum süresi dolmuş olabilir; sayfayı yenileyin.'); });
  }

  function save(publish){
    btnSave.disabled = true; btnPub.disabled = true;
    post(KaydetUrl, {data: JSON.stringify(D), publish: publish ? '1' : '0'}, function(j){
      if (j.ok) { setClean(); } else { setDirty(); }
    });
  }

  btnSave.addEventListener('click', function(){ save(false); });
  btnPub.addEventListener('click', function(){
    if (confirm('Liste oyunculara yayınlansın mı? Oyuncular oyunu bir sonraki açışlarında yeni listeyi alır.')) save(true);
  });
  window.addEventListener('beforeunload', function(e){ if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  try { render(); } catch (e) { body.innerHTML = '<div class="alert alert-danger">Sayfa hatası: ' + e.message + '</div>'; }
})();
</script>
<?=view('Static/Footer')?>
