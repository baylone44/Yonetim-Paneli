<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col"><div class="page-pretitle">Destek Talebi #<?=esc($ticket['ticketid'])?></div><h1 class="page-title"><?=esc($ticket['title'])?></h1></div>
      <div class="col-auto"><a class="btn btn-dark" href="<?=base_url('DestekTalepleri')?>">Listeye dön</a></div>
    </div>
  </div>
  <div id="dtAlert" class="alert" style="display:none"></div>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3"><div class="card-body">
        <?php foreach ($mesajlar as $m): $admin = ($m['divs'] ?? '') === 'admin'; ?>
          <div class="mb-3 p-3 rounded <?=$admin ? 'bg-azure-lt' : 'bg-secondary-lt'?>">
            <div class="d-flex justify-content-between"><strong><?=esc($m['username'])?> <?=$admin ? '<span class="badge bg-blue">Yönetim</span>' : ''?></strong><small class="text-muted"><?=esc($m['tarih'])?></small></div>
            <div style="white-space:pre-wrap"><?=esc($m['message'])?></div>
          </div>
        <?php endforeach; ?>
      </div></div>
      <?php if ($can['edit'] && (string) $ticket['status'] !== '2'): ?>
      <form class="card card-body" id="dtForm">
        <input type="hidden" name="id" value="<?=esc($ticket['ticketid'])?>">
        <label class="form-label">Cevabınız</label>
        <textarea class="form-control mb-2" name="message" rows="4" maxlength="4000" required></textarea>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Cevapla</button>
        <button class="btn btn-danger" type="button" id="dtKapat">Talebi kapat</button></div>
      </form>
      <?php endif; ?>
    </div>
    <div class="col-lg-4">
      <div class="card mb-3"><div class="card-body">
        <h4 class="card-title">Oyuncu</h4>
        <?php if ($hesap): ?>
          <div><strong><?=esc($hesap['login'])?></strong> (#<?=(int) $hesap['id']?>)</div>
          <div class="text-muted small"><?=esc($hesap['email'])?></div>
          <div class="mt-2">EP: <b><?=(int) $hesap['cash']?></b> · Marka: <b><?=(int) $hesap['mileage']?></b></div>
          <?php $ban = (string) $hesap['ticket_ban'] === '1'; ?>
          <div class="mt-2">Ticket yasağı: <?=$ban ? '<span class="badge bg-red">Var</span>' : '<span class="badge bg-green-lt">Yok</span>'?></div>
          <?php if ($can['edit']): ?><button class="btn btn-sm <?=$ban ? 'btn-success' : 'btn-warning'?> mt-2" id="dtBan" data-aid="<?=(int) $hesap['id']?>" data-type="<?=$ban ? 'unban' : 'ban'?>"><?=$ban ? 'Yasağı kaldır' : 'Ticket yasağı ver'?></button><?php endif; ?>
        <?php else: ?><div class="text-muted">Hesap bulunamadı.</div><?php endif; ?>
      </div></div>
      <?php if ($diger): ?><div class="card"><div class="card-body"><h4 class="card-title">Diğer talepleri</h4>
        <?php foreach ($diger as $d): ?><div><a href="<?=base_url('DestekTalepleri/Goster/' . rawurlencode($d['ticketid']))?>">#<?=esc($d['ticketid'])?> <?=esc($d['title'])?></a></div><?php endforeach; ?>
      </div></div><?php endif; ?>
    </div>
  </div>
</div>
<div id="dtCfg" data-csrf-name="<?=csrf_token()?>" data-csrf-hash="<?=csrf_hash()?>" hidden></div>
<script>
(function () {
  var cfg = document.getElementById('dtCfg');
  function post(url, data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    fd.set(cfg.dataset.csrfName, cfg.dataset.csrfHash);
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': cfg.dataset.csrfHash } })
      .then(function (r) { return r.json(); }).then(function (j) { if (j && j.csrf_hash) { cfg.dataset.csrfHash = j.csrf_hash; } return j; });
  }
  function done(j) {
    var b = document.getElementById('dtAlert'), ok = j && j.type === 'success';
    b.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger'); b.style.display = 'block';
    b.textContent = (j && (j.success || j.error)) || 'İşlem tamamlanamadı';
    if (ok) { setTimeout(function () { location.reload(); }, 700); }
  }
  var f = document.getElementById('dtForm');
  if (f) { f.addEventListener('submit', function (e) { e.preventDefault(); post('<?=base_url('DestekTalepleri/Cevapla')?>', { id: f.elements.id.value, message: f.elements.message.value }).then(done).catch(function () { done(null); }); }); }
  var k = document.getElementById('dtKapat');
  if (k) { k.addEventListener('click', function () { if (confirm('Talep kapatılsın mı?')) { post('<?=base_url('DestekTalepleri/Kapat')?>', { id: '<?=esc($ticket['ticketid'], 'js')?>' }).then(done).catch(function () { done(null); }); } }); }
  var b = document.getElementById('dtBan');
  if (b) { b.addEventListener('click', function () { post('<?=base_url('DestekTalepleri/Yasakla')?>', { id: b.dataset.aid, type: b.dataset.type }).then(done).catch(function () { done(null); }); }); }
})();
</script>
<?=view('Static/Footer')?>
