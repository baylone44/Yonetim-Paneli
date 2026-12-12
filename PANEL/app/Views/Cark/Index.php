<?=view('Static/Header')?>
<style>
  .ck-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .9rem;border-radius:999px;border:1px solid #cfe3ea;background:#fff;font-size:.85rem;font-weight:600}
  body.theme-dark .ck-pill{background:#0f1722;border-color:#1f2a37}
  .ck-dot{width:10px;height:10px;border-radius:50%;background:#c0352b}
  .ck-state.on .ck-dot{background:#0f8a5f}
  .ck-top{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem;margin-bottom:1rem}
  .ck-ico{width:44px;height:44px;object-fit:contain;margin-right:.6rem;vertical-align:middle}
  .ck-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.75rem;margin-bottom:1rem}
  .ck-tab{border:2px solid #d5e3ea;border-radius:12px;padding:.7rem .8rem;background:#fff;cursor:pointer;text-align:left;display:flex;align-items:center;gap:.7rem;transition:.15s}
  body.theme-dark .ck-tab{background:#0f1722;border-color:#1f2a37}
  .ck-tab:hover{transform:translateY(-1px)}
  .ck-tab.active{border-color:var(--ck-c);box-shadow:0 0 0 3px rgba(32,107,196,.18)}
  .ck-tab img{width:36px;height:36px;object-fit:contain}
  .ck-tab b{display:block;font-size:1rem}
  .ck-tab small{color:#667085}
  .ck-item{display:flex;align-items:center;gap:.7rem}
  .ck-item img{width:36px;height:36px;object-fit:contain;background:#0001;border-radius:8px;padding:2px}
  .ck-bar{height:8px;border-radius:6px;background:#e7eef2;overflow:hidden;min-width:90px}
  body.theme-dark .ck-bar{background:#1f2a37}
  .ck-bar i{display:block;height:100%;background:var(--ck-c,#206bc4)}
  .ck-num{width:90px;text-align:center;font-weight:700}
  .ck-empty{padding:2rem;text-align:center;color:#667085}
  .ck-warn{font-size:.85rem}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Etkinlik Yönetimi</div>
        <h1 class="page-title"><img class="ck-ico" src="<?=base_url('assets/img/sistem_ikonlari/cark.png')?>" alt="">Kader Çarkı (Oyun İçi Çark)</h1>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'cark',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Çarkların ödüllerini ve çıkma şanslarını buradan yönetin. Değişiklikler oyuna reboot atmadan yansır.',
  'nkAdimlar' => [
    'Üstteki kutulardan **çarkı seçin** (Bronz, Gümüş, Altın, Zümrüt, Premium). Her çarkın kendi bileti vardır; oyuncu bileti envanterinde taşır.',
    '**Ödül ekle** bölümünde eşyayı adından veya kodundan aratıp seçin, **adet** ve **şans** yazın, Ekle\'ye basın.',
    '**Şans** göreceli bir ağırlıktır: sayı büyüdükçe ödül daha sık çıkar. Yanındaki çubuk gerçek çıkma yüzdesini gösterir.',
    'Her çarkta en az **10 farklı ödül** bulundurun; az ödül varsa çark tekrar eden ödüllerle dolar.',
    'Satırdaki adet / şansı değiştirip **Kaydet**, ya da **Sil** ile kaldırın. Oyuna en geç 3 saniyede yansır.',
    'Çarkı tamamen kapatmak için üstteki **Sistemi Kapat** düğmesini veya **Sistem Aç / Kapa** sayfasını kullanın; oyundaki buton anında gizlenir.',
  ],
  'nkIpucu'   => 'Bilet vermek için oyunda GM komutu: /item <bilet kodu> <adet>. Bilet kodları aşağıdaki çark kutularında yazar.',
])?>

  <input type="hidden" id="ckCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">

  <div class="ck-top">
    <span class="ck-pill ck-state <?=$open ? 'on' : ''?>" id="ckState"><span class="ck-dot"></span><span id="ckStateTxt"><?=$open === null ? 'Durum bilinmiyor' : ($open ? 'Oyunda AÇIK' : 'Oyunda KAPALI')?></span></span>
    <?php if ($isAdmin && $open !== null): ?>
      <button type="button" class="btn btn-sm <?=$open ? 'btn-outline-danger' : 'btn-outline-success'?>" id="ckToggle" data-open="<?=$open ? '1' : '0'?>"><?=$open ? 'Sistemi Kapat' : 'Sistemi Aç'?></button>
    <?php endif; ?>
    <span class="ck-pill">Seçili çark <b id="ckSelName">-</b></span>
    <span class="ck-pill">Ödül sayısı <b id="ckCnt">0</b></span>
    <span class="ck-pill">Toplam şans <b id="ckSum">0</b></span>
    <span class="ck-pill">Bilet kodu <b id="ckTicket">-</b></span>
  </div>

  <div class="ck-tabs" id="ckTabs">
    <?php foreach ($wheels as $i => $w): ?>
      <div class="ck-tab <?=$i === 0 ? 'active' : ''?>" data-type="<?=$w['type']?>" data-name="<?=esc($w['name'])?>" data-ticket="<?=$w['ticket']?>" data-color="<?=$w['color']?>" style="--ck-c:<?=$w['color']?>">
        <img src="<?=base_url('assets/img/icon/' . $w['ticket'] . '.png')?>" alt="">
        <div><b><?=esc($w['name'])?> Çark</b><small>Bilet: <?=$w['ticket']?></small></div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($canAdd): ?>
  <div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Ödül Ekle <span class="text-muted fw-normal">— <span id="ckAddFor">Bronz</span> çark</span></h3></div>
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-lg-6">
          <label class="form-label">Eşya (ad veya kod ile arayın)</label>
          <select class="form-control" id="ckEsya" style="width:100%"></select>
        </div>
        <div class="col-6 col-lg-2">
          <label class="form-label">Adet</label>
          <input type="number" class="form-control" id="ckAdet" value="1" min="1" max="65535">
        </div>
        <div class="col-6 col-lg-2">
          <label class="form-label">Şans (1-100)</label>
          <input type="number" class="form-control" id="ckSans" value="10" min="1" max="100">
        </div>
        <div class="col-lg-2">
          <button type="button" class="btn btn-primary w-100" id="ckEkle">Ekle</button>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Ödüller</h3>
      <div class="card-actions"><input type="text" class="form-control form-control-sm" id="ckAra" placeholder="Listede ara" autocomplete="off"></div>
    </div>
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead><tr><th>Eşya</th><th style="width:130px">Adet</th><th style="width:130px">Şans</th><th style="width:200px">Çıkma oranı</th><?php if ($canEdit || $canDel): ?><th style="width:170px"></th><?php endif; ?></tr></thead>
        <tbody id="ckBody"><tr><td colspan="5" class="ck-empty">Yükleniyor…</td></tr></tbody>
      </table>
    </div>
    <div class="card-footer ck-warn text-muted" id="ckWarn"></div>
  </div>
</div>
<?=view('Static/Footer')?>
<script>
(function(){
  var URL_LISTE = <?=json_encode(base_url('Cark/Liste'))?>;
  var URL_ADD   = <?=json_encode(base_url('Cark/Kaydet'))?>;
  var URL_UPD   = <?=json_encode(base_url('Cark/Guncelle'))?>;
  var URL_DEL   = <?=json_encode(base_url('Cark/Kaldir'))?>;
  var URL_ICON  = <?=json_encode(base_url('assets/img/icon/'))?>;
  var URL_ESYA  = <?=json_encode(base_url('Esya/Esyalar'))?>;
  var URL_TOGGLE= <?=json_encode(base_url('SistemKontrol/Degistir'))?>;
  var CAN_EDIT = <?=$canEdit ? 'true' : 'false'?>, CAN_DEL = <?=$canDel ? 'true' : 'false'?>;
  var csrf = document.getElementById('ckCsrf');
  var cur = { type: '<?=$wheels[0]['type']?>', name: '<?=$wheels[0]['name']?>', ticket: '<?=$wheels[0]['ticket']?>', color: '<?=$wheels[0]['color']?>' };
  var rows = [];

  function esc(s){ return String(s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function notify(icon, msg){
    if (window.Swal) { Swal.fire({ icon: icon, title: msg, timer: icon === 'success' ? 1800 : undefined, showConfirmButton: icon !== 'success' }); return; }
    alert(msg);
  }
  function icon(v){ var s = String(v); while (s.length < 5) s = '0' + s; return URL_ICON + s + '.png'; }
  function post(url, data){
    var fd = new FormData();
    Object.keys(data).forEach(function(k){ fd.set(k, data[k]); });
    fd.set(csrf.name, csrf.value);
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function(r){ return r.json(); })
      .then(function(j){ if (j && j.csrf) csrf.value = j.csrf; return j; });
  }

  function render(){
    var q = (document.getElementById('ckAra').value || '').toLowerCase();
    var sum = rows.reduce(function(a, r){ return a + r.pct; }, 0);
    document.getElementById('ckCnt').textContent = rows.length;
    document.getElementById('ckSum').textContent = sum;
    var body = document.getElementById('ckBody');
    var list = rows.filter(function(r){ return !q || (r.name + ' ' + r.vnum).toLowerCase().indexOf(q) > -1; });
    if (!list.length) {
      body.innerHTML = '<tr><td colspan="5" class="ck-empty">' + (rows.length ? 'Aramaya uyan ödül yok.' : 'Bu çarkta henüz ödül yok. Yukarıdan ekleyin.') + '</td></tr>';
    } else {
      body.innerHTML = list.map(function(r){
        var share = sum ? (r.pct * 100 / sum) : 0;
        return '<tr data-id="' + r.id + '">'
          + '<td><div class="ck-item"><img src="' + (r.icon || icon(r.vnum)) + '" onerror="this.onerror=null;this.src=\'' + URL_ICON + '90001.png\'" alt=""><div><b>' + esc(r.name || 'Bilinmeyen eşya') + '</b><div class="text-muted small">Kod ' + r.vnum + '</div></div></div></td>'
          + '<td><input type="number" class="form-control form-control-sm ck-num ck-count" min="1" max="65535" value="' + r.count + '"' + (CAN_EDIT ? '' : ' disabled') + '></td>'
          + '<td><input type="number" class="form-control form-control-sm ck-num ck-pct" min="1" max="100" value="' + r.pct + '"' + (CAN_EDIT ? '' : ' disabled') + '></td>'
          + '<td><div class="small mb-1">%' + share.toFixed(1) + '</div><div class="ck-bar" style="--ck-c:' + cur.color + '"><i style="width:' + Math.min(100, share * 2.5) + '%"></i></div></td>'
          + (CAN_EDIT || CAN_DEL ? '<td class="text-end text-nowrap">'
            + (CAN_EDIT ? '<button type="button" class="btn btn-sm btn-primary ck-save">Kaydet</button> ' : '')
            + (CAN_DEL ? '<button type="button" class="btn btn-sm btn-outline-danger ck-del">Sil</button>' : '') + '</td>' : '')
          + '</tr>';
      }).join('');
    }
    var w = document.getElementById('ckWarn');
    w.textContent = rows.length && rows.length < 10 ? 'Dikkat: Bu çarkta ' + rows.length + ' ödül var. İyi sonuç için en az 10 farklı ödül ekleyin.' : '';
  }

  function load(){
    document.getElementById('ckBody').innerHTML = '<tr><td colspan="5" class="ck-empty">Yükleniyor…</td></tr>';
    post(URL_LISTE, { wheel_type: cur.type }).then(function(j){
      rows = (j && j.rows) || [];
      render();
    }).catch(function(){ document.getElementById('ckBody').innerHTML = '<tr><td colspan="5" class="ck-empty">Liste alınamadı. Sayfayı yenileyin.</td></tr>'; });
  }

  function selectTab(el){
    [].forEach.call(document.querySelectorAll('.ck-tab'), function(t){ t.classList.remove('active'); });
    el.classList.add('active');
    cur = { type: el.getAttribute('data-type'), name: el.getAttribute('data-name'), ticket: el.getAttribute('data-ticket'), color: el.getAttribute('data-color') };
    document.getElementById('ckSelName').textContent = cur.name;
    document.getElementById('ckTicket').textContent = cur.ticket;
    var f = document.getElementById('ckAddFor'); if (f) f.textContent = cur.name;
    load();
  }
  [].forEach.call(document.querySelectorAll('.ck-tab'), function(t){ t.addEventListener('click', function(){ selectTab(t); }); });
  document.getElementById('ckAra').addEventListener('input', render);

  document.getElementById('ckBody').addEventListener('click', function(e){
    var tr = e.target.closest('tr[data-id]'); if (!tr) return;
    var id = tr.getAttribute('data-id');
    if (e.target.classList.contains('ck-save')) {
      post(URL_UPD, { id: id, count: tr.querySelector('.ck-count').value, pct: tr.querySelector('.ck-pct').value })
        .then(function(j){ notify(j.ok ? 'success' : 'error', j.msg); if (j.ok) load(); })
        .catch(function(){ notify('error', 'Yanıt alınamadı.'); });
    } else if (e.target.classList.contains('ck-del')) {
      var go = function(){ post(URL_DEL, { id: id }).then(function(j){ notify(j.ok ? 'success' : 'error', j.msg); if (j.ok) load(); }).catch(function(){ notify('error', 'Yanıt alınamadı.'); }); };
      if (window.Swal) Swal.fire({ title: 'Ödül silinsin mi?', text: 'Bu işlem geri alınamaz.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Evet, sil', cancelButtonText: 'Vazgeç' }).then(function(r){ if (r.isConfirmed || r.value) go(); });
      else if (confirm('Ödül silinsin mi?')) go();
    }
  });

  var ekle = document.getElementById('ckEkle');
  if (ekle) {
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#ckEsya').select2({ placeholder: 'Eşya adı veya kodu yazın…', ajax: { url: URL_ESYA, dataType: 'json', delay: 250, processResults: function(d){ return { results: d }; }, cache: true } });
    }
    ekle.addEventListener('click', function(){
      var vnum = (window.jQuery ? jQuery('#ckEsya').val() : document.getElementById('ckEsya').value) || '';
      if (!vnum) { notify('error', 'Önce bir eşya seçin.'); return; }
      ekle.disabled = true;
      post(URL_ADD, { vnum: vnum, count: document.getElementById('ckAdet').value, pct: document.getElementById('ckSans').value, type: cur.type })
        .then(function(j){ notify(j.ok ? 'success' : 'error', j.msg); if (j.ok) { if (window.jQuery) jQuery('#ckEsya').val(null).trigger('change'); load(); } })
        .catch(function(){ notify('error', 'Yanıt alınamadı.'); })
        .then(function(){ ekle.disabled = false; });
    });
  }

  var tg = document.getElementById('ckToggle');
  if (tg) tg.addEventListener('click', function(){
    var yeni = tg.getAttribute('data-open') === '1' ? '0' : '1';
    tg.disabled = true;
    post(URL_TOGGLE, { flag: 'whell_event', open: yeni }).then(function(j){
      if (!j.ok) { notify('error', j.msg); return; }
      var on = yeni === '1';
      tg.setAttribute('data-open', yeni);
      tg.textContent = on ? 'Sistemi Kapat' : 'Sistemi Aç';
      tg.className = 'btn btn-sm ' + (on ? 'btn-outline-danger' : 'btn-outline-success');
      document.getElementById('ckState').classList.toggle('on', on);
      document.getElementById('ckStateTxt').textContent = on ? 'Oyunda AÇIK' : 'Oyunda KAPALI';
      notify('success', j.msg);
    }).catch(function(){ notify('error', 'Yanıt alınamadı.'); }).then(function(){ tg.disabled = false; });
  });

  selectTab(document.querySelector('.ck-tab.active'));
})();
</script>
