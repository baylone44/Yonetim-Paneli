<?php $isCark = $kind === 'cark'; $boxId = $box ? (int) $box['id'] : 0; ?>
<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div>
        <h1 class="page-title"><?=$isCark ? 'Web Çark Eşyaları' : esc($box['name']) . ' - Kutu Eşyaları'?></h1>
      </div>
      <div class="col-auto d-flex gap-2">
        <?php if (!$isCark): ?><a class="btn btn-dark" href="<?=base_url('WebMarket/Kutular')?>">Kutulara dön</a><?php endif; ?>
        <?php if ($can['add']): ?><button type="button" class="btn btn-primary" id="esyaYeni">Eşya Ekle</button><?php endif; ?>
        <?php if ($isCark && $can['delete'] && $items): ?><button type="button" class="btn btn-danger" id="carkTemizle">Tümünü Sil</button><?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'webmarket_esyalar',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu sitesindeki web market ürünlerini yönetin.',
  'nkAdimlar' => ['Ürün/kutu/kategori ekleyin ve düzenleyin.', 'Değişiklik site veritabanına yazılır, hemen görünür.'],
])?>
  <div id="wmAlert" class="alert" style="display:none"></div>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead><tr><th>#</th><th>Vnum</th><th>Eşya</th><th>Adet</th><th>Süre (sn)</th><th>Efsun</th><th>Soket</th><th class="w-1"></th></tr></thead>
        <tbody>
        <?php foreach ($items as $it):
          $attrs = 0; $socks = 0;
          for ($i = 0; $i < 7; $i++) { if ((int) $it['attrtype' . $i] > 0) { $attrs++; } }
          for ($i = 0; $i < 6; $i++) { if ((int) $it['socket' . $i] > 0) { $socks++; } } ?>
          <tr>
            <td><?=$it['id']?></td>
            <td><?=$it['vnum']?></td>
            <td><?=esc($it['item_name'])?></td>
            <td><?=$it['count']?></td>
            <td><?=(int) $it['time'] ?: '-'?></td>
            <td><?=$attrs ?: '-'?></td>
            <td><?=$socks ?: '-'?></td>
            <td class="text-nowrap">
              <?php if ($can['edit']): ?><button type="button" class="btn btn-sm btn-primary esyaDuzenle" data-row="<?=esc(json_encode($it, JSON_UNESCAPED_UNICODE), 'attr')?>">Düzenle</button><?php endif; ?>
              <?php if ($can['delete']): ?><button type="button" class="btn btn-sm btn-danger esyaSil" data-id="<?=$it['id']?>">Sil</button><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?><tr><td colspan="8" class="text-center text-muted py-4">Henüz eşya yok.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal modal-blur fade" id="esyaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" id="esyaForm">
      <div class="modal-header"><h5 class="modal-title" id="esyaBaslik">Eşya</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id" data-def="0">
        <input type="hidden" name="kind" value="<?=$kind?>">
        <input type="hidden" name="box_id" value="<?=$boxId?>">
        <div class="mb-2">
          <label class="form-label">Eşya ara (ad veya vnum)</label>
          <input class="form-control" id="esyaAra" placeholder="Aramak için yazın" autocomplete="off">
          <div class="list-group mt-1" id="esyaSonuc" style="max-height:180px;overflow:auto"></div>
        </div>
        <div class="row">
          <div class="col-4 mb-2"><label class="form-label">Vnum</label><input type="number" class="form-control" name="vnum" min="1" required></div>
          <div class="col-8 mb-2"><label class="form-label">Eşya adı</label><input class="form-control" name="item_name" maxlength="150"></div>
          <div class="col-12 mb-2"><label class="form-label">İkon yolu (boş = otomatik: data/items/&lt;vnum&gt;.png)</label><input class="form-control" name="item_image" maxlength="150"></div>
          <div class="col-6 mb-2"><label class="form-label">Adet</label><input type="number" class="form-control" name="count" min="1" max="2000" data-def="1"></div>
          <div class="col-6 mb-2"><label class="form-label">Süre (saniye, 0 = süresiz)</label><input type="number" class="form-control" name="time" min="0" data-def="0"></div>
        </div>
        <div class="form-label mt-2">Efsunlar (tip / değer)</div>
        <div class="row g-2 mb-2">
          <?php for ($i = 0; $i < 7; $i++): ?>
            <div class="col-6 col-md-3"><div class="input-group">
              <input type="number" class="form-control" name="attrtype<?=$i?>" data-def="0" placeholder="Tip <?=$i + 1?>">
              <input type="number" class="form-control" name="attrvalue<?=$i?>" data-def="0" placeholder="Değer">
            </div></div>
          <?php endfor; ?>
        </div>
        <div class="form-label">Soketler</div>
        <div class="row g-2 mb-2">
          <?php for ($i = 0; $i < 6; $i++): ?>
            <div class="col-4 col-md-2"><input type="number" class="form-control" name="socket<?=$i?>" data-def="0" placeholder="Soket <?=$i + 1?>"></div>
          <?php endfor; ?>
        </div>
        <div class="mb-2"><label class="form-label">Açıklama</label><textarea class="form-control" name="description" rows="2"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" data-bs-dismiss="modal">İptal</button>
        <button type="submit" class="btn btn-primary">Kaydet</button>
      </div>
    </form>
  </div>
</div>
<?=view('WebMarket/_ortak')?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('esyaForm');
  var kind = '<?=$kind?>';
  function openModal(row, title) {
    WM.fill(form, row || {});
    form.elements.kind.value = kind;
    form.elements.box_id.value = '<?=$boxId?>';
    document.getElementById('esyaSonuc').innerHTML = '';
    document.getElementById('esyaAra').value = '';
    document.getElementById('esyaBaslik').textContent = title;
    WM.modal('esyaModal').show();
  }
  var yeni = document.getElementById('esyaYeni');
  if (yeni) { yeni.addEventListener('click', function () { openModal(null, 'Eşya Ekle'); }); }
  document.querySelectorAll('.esyaDuzenle').forEach(function (b) {
    b.addEventListener('click', function () { openModal(JSON.parse(b.dataset.row), 'Eşya Düzenle'); });
  });
  document.querySelectorAll('.esyaSil').forEach(function (b) {
    b.addEventListener('click', function () { WM.del('<?=base_url('WebMarket/EsyaSil')?>', { id: b.dataset.id, kind: kind }); });
  });
  var clr = document.getElementById('carkTemizle');
  if (clr) { clr.addEventListener('click', function () { WM.del('<?=base_url('WebMarket/CarkTemizle')?>', {}, 'Çarktaki TÜM eşyalar silinecek. Emin misiniz?'); }); }
  WM.submitForm(form, '<?=base_url('WebMarket/EsyaKaydet')?>', 'esyaModal');

  var timer = null, input = document.getElementById('esyaAra'), list = document.getElementById('esyaSonuc');
  input.addEventListener('input', function () {
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) { list.innerHTML = ''; return; }
    timer = setTimeout(function () {
      WM.post('<?=base_url('WebMarket/EsyaAra')?>', { q: q }).then(function (r) {
        list.innerHTML = '';
        (r.rows || []).forEach(function (p) {
          var a = document.createElement('button');
          a.type = 'button'; a.className = 'list-group-item list-group-item-action';
          a.textContent = p.vnum + ' - ' + p.name;
          a.addEventListener('click', function () {
            form.elements.vnum.value = p.vnum; form.elements.item_name.value = p.name; list.innerHTML = '';
          });
          list.appendChild(a);
        });
      });
    }, 300);
  });
});
</script>
<?=view('Static/Footer')?>
