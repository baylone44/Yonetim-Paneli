<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div>
        <h1 class="page-title">Market Kategorileri</h1>
      </div>
      <div class="col-auto">
        <?php if ($can['add']): ?><button type="button" class="btn btn-primary" id="katYeni">Kategori Ekle</button><?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'webmarket_kategoriler',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu sitesindeki web market ürünlerini yönetin.',
  'nkAdimlar' => ['Ürün/kutu/kategori ekleyin ve düzenleyin.', 'Değişiklik site veritabanına yazılır, hemen görünür.'],
])?>
  <div id="wmAlert" class="alert" style="display:none"></div>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead><tr><th>Kategori</th><th>Sıra</th><th>Tür</th><th class="w-1"></th></tr></thead>
        <tbody>
        <?php
        $rows = [];
        foreach ($tree as $main) { $rows[] = [$main, false]; foreach ($main['children'] as $sub) { $rows[] = [$sub, true]; } }
        foreach ($rows as [$c, $isSub]): ?>
          <tr>
            <td><?=$isSub ? '<span class="text-muted ms-4">└</span> ' : '<strong>'?><?=esc($c['name'])?><?=$isSub ? '' : '</strong>'?></td>
            <td><?=(int) $c['owner']?></td>
            <td><?=$isSub ? 'Alt kategori' : ((int) $c['alone'] ? 'Tek başına' : 'Ana kategori')?></td>
            <td class="text-nowrap">
              <?php if ($can['edit']): ?><button type="button" class="btn btn-sm btn-primary katDuzenle" data-row="<?=esc(json_encode($c, JSON_UNESCAPED_UNICODE), 'attr')?>">Düzenle</button><?php endif; ?>
              <?php if ($can['delete']): ?><button type="button" class="btn btn-sm btn-danger katSil" data-id="<?=$c['id']?>" data-main="<?=$isSub ? 0 : 1?>">Sil</button><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4">Henüz kategori yok.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal modal-blur fade" id="katModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="katForm">
      <div class="modal-header"><h5 class="modal-title" id="katBaslik">Kategori</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id" data-def="0">
        <div class="mb-2"><label class="form-label">Kategori adı</label><input class="form-control" name="name" required maxlength="150"></div>
        <div class="mb-2"><label class="form-label">Üst kategori</label>
          <select class="form-select" name="mainmenu" data-def="0">
            <option value="0">Ana kategori</option>
            <?php foreach ($tree as $m): ?><option value="<?=$m['id']?>"><?=esc($m['name'])?></option><?php endforeach; ?>
          </select></div>
        <div class="row">
          <div class="col-6 mb-2"><label class="form-label">Sıra (0 = otomatik)</label><input type="number" class="form-control" name="owner" min="0" data-def="0"></div>
          <div class="col-6 mb-2"><label class="form-label">İkon adresi (ana kategori)</label><input class="form-control" name="icon" maxlength="150" placeholder="https://... veya ikon yolu"></div>
        </div>
        <label class="form-check"><input type="checkbox" class="form-check-input" name="alone" value="1" data-def="0"><span class="form-check-label">Tek başına (alt kategorisiz ana kategori)</span></label>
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
  var form = document.getElementById('katForm');
  function openModal(row, title) {
    WM.fill(form, row || {});
    document.getElementById('katBaslik').textContent = title;
    WM.modal('katModal').show();
  }
  var yeni = document.getElementById('katYeni');
  if (yeni) { yeni.addEventListener('click', function () { openModal(null, 'Kategori Ekle'); }); }
  document.querySelectorAll('.katDuzenle').forEach(function (b) {
    b.addEventListener('click', function () { openModal(JSON.parse(b.dataset.row), 'Kategori Düzenle'); });
  });
  document.querySelectorAll('.katSil').forEach(function (b) {
    b.addEventListener('click', function () {
      WM.del('<?=base_url('WebMarket/KategoriSil')?>', { id: b.dataset.id }, b.dataset.main === '1' ? 'Kategori ve tüm alt kategorileri silinecek. Emin misiniz?' : null);
    });
  });
  WM.submitForm(form, '<?=base_url('WebMarket/KategoriKaydet')?>', 'katModal');
});
</script>
<?=view('Static/Footer')?>
