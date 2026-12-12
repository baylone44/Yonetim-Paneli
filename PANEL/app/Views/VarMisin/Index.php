<?=view('Static/Header')?>
<style>
  .vm-top{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem;margin-bottom:1rem}
  .vm-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .9rem;border-radius:999px;border:1px solid #cfe3ea;background:#fff;font-size:.85rem;font-weight:600}
  body.theme-dark .vm-pill{background:#0f1722;border-color:#1f2a37}
  .vm-state{display:inline-flex;align-items:center;gap:.5rem;font-weight:700}
  .vm-dot{width:10px;height:10px;border-radius:50%;background:#c0352b}
  .vm-state.on .vm-dot{background:#0f8a5f}
  .vm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem}
  .vm-box{border:1px solid #d5e3ea;border-radius:12px;padding:.6rem;background:#fff;text-align:center}
  body.theme-dark .vm-box{background:#0f1722;border-color:#1f2a37}
  .vm-box img{width:40px;height:40px;object-fit:contain}
  .vm-box .vm-no{font-size:.75rem;color:#667085;margin:.1rem 0 .3rem}
  .vm-box input{text-align:center;font-weight:700}
  .vm-ico{width:44px;height:44px;object-fit:contain;margin-right:.6rem;vertical-align:middle}
</style>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Etkinlik Yonetimi</div>
        <h1 class="page-title"><img class="vm-ico" src="<?=base_url('assets/img/sistem_ikonlari/var_misin_yok_musun.png')?>" alt="">Var mısın Yok musun? (24 Kutulu Oyun)</h1>
      </div>
      <div class="col-auto">
        <?php if ($canEdit): ?><button type="button" class="btn btn-primary" id="vmKaydet">Kaydet</button><?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'var_misin',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncunun 24 kutudan oynadığı Var mısın Yok musun? oyununun ödüllerini ve giriş ücretini buradan düzenleyin.',
  'nkAdimlar' => [
    '**24 kutunun** her biri için taban ödül değerini yazın (50 birimlik bahis için). Oyuncu daha fazla yatırırsa ödüller orantılı artar (100 yatırırsa 2 katı).',
    '**En az / En çok giriş ücreti** oyuncunun yatırabileceği EP / yang miktarıdır (50 ve katları).',
    '**Kaydet**\'e basın; değişiklik oyuna en geç 3 saniyede, reboot atmadan yansır. Oyunda oynanmakta olan oyunlar eski ödülleriyle biter.',
    'Sistemi tamamen kapatmak için **Sistem Aç / Kapa** sayfasındaki anahtarı veya aşağıdaki düğmeyi kullanın; oyundaki minimap yanı butonu anında gizlenir.',
  ],
  'nkIpucu'   => 'Ortalama ödül yatırılan miktardan yüksekse oyun oyuncu lehine, düşükse sunucu lehine çalışır. Aşağıdaki "Ortalama ödül" değerine bakın.',
])?>

  <?php if ($error !== ''): ?><div class="alert alert-danger"><?=esc($error)?></div><?php endif; ?>
  <input type="hidden" id="vmCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">

  <div class="vm-top">
    <span class="vm-pill vm-state <?=$open ? 'on' : ''?>" id="vmState"><span class="vm-dot"></span><span id="vmStateTxt"><?=$open === null ? 'Durum bilinmiyor' : ($open ? 'Oyunda AÇIK' : 'Oyunda KAPALI')?></span></span>
    <?php if ($isAdmin && $open !== null): ?>
      <button type="button" class="btn btn-sm <?=$open ? 'btn-outline-danger' : 'btn-outline-success'?>" id="vmToggle" data-open="<?=$open ? '1' : '0'?>"><?=$open ? 'Sistemi Kapat' : 'Sistemi Aç'?></button>
    <?php endif; ?>
    <span class="vm-pill">Toplam ödül <b id="vmSum">0</b></span>
    <span class="vm-pill">Ortalama ödül <b id="vmAvg">0</b></span>
    <span class="vm-pill">En küçük <b id="vmMin">0</b></span>
    <span class="vm-pill">En büyük <b id="vmMax">0</b></span>
  </div>

  <div class="card mb-3">
    <div class="card-header"><h3 class="card-title">Giriş Ücreti</h3></div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-sm-4">
          <label class="form-label">En az giriş (EP / M yang)</label>
          <input type="number" class="form-control" id="vmGirisMin" min="50" max="5000" step="50" value="<?=(int)$data['min']?>" <?=$canEdit ? '' : 'disabled'?>>
        </div>
        <div class="col-sm-4">
          <label class="form-label">En çok giriş (EP / M yang)</label>
          <input type="number" class="form-control" id="vmGirisMax" min="50" max="5000" step="50" value="<?=(int)$data['max']?>" <?=$canEdit ? '' : 'disabled'?>>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">24 Kutu Ödülleri (50 birimlik bahis için)</h3></div>
    <div class="card-body">
      <div class="vm-grid">
        <?php foreach ($data['prizes'] as $i => $v): ?>
          <div class="vm-box">
            <img src="<?=base_url('assets/img/varmisin/kutu.png')?>" alt="">
            <div class="vm-no">Kutu <?=$i + 1?></div>
            <input type="number" class="form-control form-control-sm vm-prize" min="1" max="100000" value="<?=(int)$v?>" <?=$canEdit ? '' : 'disabled'?>>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  var csrf = document.getElementById('vmCsrf');
  var inputs = [].slice.call(document.querySelectorAll('.vm-prize'));
  function notify(icon, msg){
    if (window.Swal) { Swal.fire({ icon: icon, title: msg, timer: icon === 'success' ? 2200 : undefined, showConfirmButton: icon !== 'success' }); return; }
    alert(msg);
  }
  function stats(){
    var v = inputs.map(function(i){ return parseInt(i.value, 10) || 0; });
    var s = v.reduce(function(a, b){ return a + b; }, 0);
    document.getElementById('vmSum').textContent = s;
    document.getElementById('vmAvg').textContent = (s / v.length).toFixed(1);
    document.getElementById('vmMin').textContent = Math.min.apply(null, v);
    document.getElementById('vmMax').textContent = Math.max.apply(null, v);
  }
  inputs.forEach(function(i){ i.addEventListener('input', stats); });
  stats();

  function post(url, fd){
    fd.set(csrf.name, csrf.value);
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function(r){ return r.json(); });
  }

  var kaydet = document.getElementById('vmKaydet');
  if (kaydet) kaydet.addEventListener('click', function(){
    var fd = new FormData();
    inputs.forEach(function(i){ fd.append('prizes[]', i.value); });
    fd.set('min', document.getElementById('vmGirisMin').value);
    fd.set('max', document.getElementById('vmGirisMax').value);
    kaydet.disabled = true;
    post(<?=json_encode(base_url('VarMisin/Kaydet'))?>, fd).then(function(j){ notify(j.ok ? 'success' : 'error', j.msg); })
      .catch(function(){ notify('error', 'Yanıt alınamadı. Sayfayı yenileyin.'); })
      .then(function(){ kaydet.disabled = false; });
  });

  var tg = document.getElementById('vmToggle');
  if (tg) tg.addEventListener('click', function(){
    var yeni = tg.getAttribute('data-open') === '1' ? '0' : '1';
    var fd = new FormData();
    fd.set('flag', 'deal_or_no_deal');
    fd.set('open', yeni);
    tg.disabled = true;
    post(<?=json_encode(base_url('SistemKontrol/Degistir'))?>, fd).then(function(j){
      if (!j.ok) { notify('error', j.msg); return; }
      var on = yeni === '1';
      tg.setAttribute('data-open', yeni);
      tg.textContent = on ? 'Sistemi Kapat' : 'Sistemi Aç';
      tg.className = 'btn btn-sm ' + (on ? 'btn-outline-danger' : 'btn-outline-success');
      document.getElementById('vmState').classList.toggle('on', on);
      document.getElementById('vmStateTxt').textContent = on ? 'Oyunda AÇIK' : 'Oyunda KAPALI';
      notify('success', j.msg);
    }).catch(function(){ notify('error', 'Yanıt alınamadı.'); }).then(function(){ tg.disabled = false; });
  });
})();
</script>
<?=view('Static/Footer')?>
