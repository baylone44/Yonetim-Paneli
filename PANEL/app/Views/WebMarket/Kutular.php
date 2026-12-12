<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div>
        <h1 class="page-title">Ürün Kutuları</h1>
      </div>
      <div class="col-auto d-flex gap-2">
        <a class="btn btn-outline-secondary" href="<?=base_url('SiteVitrin')?>">Site Vitrin Yönetimi</a>
        <?php if ($can['add']): ?>
          <button type="button" class="btn btn-primary" id="kutuYeni">Kutu Ekle</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'webmarket_kutular',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu sitesindeki web market ürünlerini yönetin.',
  'nkAdimlar' => ['Ürün/kutu/kategori ekleyin ve düzenleyin.', 'Değişiklik site veritabanına yazılır, hemen görünür.'],
])?>
  <div id="wmAlert" class="alert" style="display:none"></div>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead><tr><th>#</th><th>Kutu Adı</th><th>Fiyat</th><th>İndirimli</th><th>Limit</th><th>Eşya</th><th class="w-1"></th></tr></thead>
        <tbody>
        <?php foreach ($boxes as $b): ?>
          <tr>
            <td><?=$b['id']?></td>
            <td><?=esc($b['name'])?></td>
            <td><?=number_format((int) $b['normal'], 0, ',', '.')?></td>
            <td><?=(int) $b['indirim'] > 0 ? number_format((int) $b['indirim'], 0, ',', '.') : '-'?></td>
            <td><?=$b['has_date'] ? 'Bitiş: ' . esc(date('d.m.Y', strtotime($b['finish']))) : 'Stok: ' . (int) $b['stock']?></td>
            <td><?=(int) $b['item_count']?></td>
            <td class="text-nowrap">
              <a class="btn btn-sm btn-dark" href="<?=base_url('WebMarket/KutuEsyalar/' . $b['id'])?>">Eşyalar</a>
              <?php if ($can['edit']): ?>
                <button type="button" class="btn btn-sm btn-primary kutuDuzenle" data-row="<?=esc(json_encode($b, JSON_UNESCAPED_UNICODE), 'attr')?>">Düzenle</button>
              <?php endif; ?>
              <?php if ($can['delete']): ?>
                <button type="button" class="btn btn-sm btn-danger kutuSil" data-id="<?=$b['id']?>">Sil</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$boxes): ?><tr><td colspan="7" class="text-center text-muted py-4">Henüz kutu yok.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal modal-blur fade" id="kutuModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="kutuForm">
      <div class="modal-header"><h5 class="modal-title" id="kutuBaslik">Kutu</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id" data-def="0">
        <div class="mb-2"><label class="form-label">Kutu adı</label><input class="form-control" name="name" required maxlength="225"></div>
        <div class="row">
          <div class="col-6 mb-2"><label class="form-label">Normal fiyat</label><input type="number" class="form-control" name="normal" min="1" required></div>
          <div class="col-6 mb-2"><label class="form-label">İndirimli fiyat (0 = yok)</label><input type="number" class="form-control" name="indirim" min="0" data-def="0"></div>
        </div>
        <div class="mb-2"><label class="form-label">Limit türü</label>
          <select class="form-select" name="limit_type" id="limitType"><option value="stock">Stok adedi</option><option value="date">Bitiş tarihi</option></select></div>
        <div class="mb-2" id="boxStock"><label class="form-label">Stok</label><input type="number" class="form-control" name="stock" min="1" data-def="1"></div>
        <div class="mb-2" id="boxFinish" style="display:none"><label class="form-label">Bitiş tarihi</label><input type="date" class="form-control" name="finish"></div>
        <div class="mb-2"><label class="form-label">Açıklama</label><textarea class="form-control" name="description" rows="3"></textarea></div>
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
  var form = document.getElementById('kutuForm');
  var type = document.getElementById('limitType');
  function toggle() {
    document.getElementById('boxStock').style.display = type.value === 'stock' ? '' : 'none';
    document.getElementById('boxFinish').style.display = type.value === 'date' ? '' : 'none';
  }
  type.addEventListener('change', toggle);
  function openModal(row, title) {
    row = row || {};
    row.limit_type = row.has_date ? 'date' : 'stock';
    row.finish = row.has_date ? String(row.finish).substr(0, 10) : '';
    WM.fill(form, row);
    toggle();
    document.getElementById('kutuBaslik').textContent = title;
    WM.modal('kutuModal').show();
  }
  var yeni = document.getElementById('kutuYeni');
  if (yeni) { yeni.addEventListener('click', function () { openModal(null, 'Kutu Ekle'); }); }
  document.querySelectorAll('.kutuDuzenle').forEach(function (b) {
    b.addEventListener('click', function () { openModal(JSON.parse(b.dataset.row), 'Kutu Düzenle'); });
  });
  document.querySelectorAll('.kutuSil').forEach(function (b) {
    b.addEventListener('click', function () { WM.del('<?=base_url('WebMarket/KutuSil')?>', { id: b.dataset.id }, 'Kutu ve içindeki tüm eşyalar silinecek. Emin misiniz?'); });
  });
  WM.submitForm(form, '<?=base_url('WebMarket/KutuKaydet')?>', 'kutuModal');
});
</script>
<?=view('Static/Footer')?>
