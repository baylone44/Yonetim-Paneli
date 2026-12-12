<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col"><div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div><h1 class="page-title">Vitrin Bannerları</h1></div>
      <div class="col-auto d-flex gap-2">
        <?php if (is_file(FCPATH . 'oyun/index.php')): ?><a class="btn btn-dark" target="_blank" rel="noopener" href="<?=base_url('oyun/shop')?>">Marketi aç</a><?php endif; ?>
        <?php if ($can['add']): ?><button type="button" class="btn btn-primary" id="bnYeni">Banner Ekle</button><?php endif; ?>
      </div>
    </div>
  </div>
  <div id="wmAlert" class="alert" style="display:none"></div>
  <div class="alert alert-info">Ana slider (tür: <b>Ana slider</b>) mağaza anasayfasındaki dönen büyük görsellerdir. <b>Alt banner</b> sağdaki küçük tanıtım alanıdır (ilk kayıt kullanılır, yoksa varsayılan görsel gösterilir). Görsel adresi tam adres (https://...) veya site içi yol olabilir (örn. <code>data/upload/banner.jpg</code>).</div>
  <div class="card"><div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead><tr><th style="width:90px">Önizleme</th><th>Başlık</th><th>Açıklama</th><th>Tür</th><th class="w-1"></th></tr></thead>
      <tbody>
      <?php foreach ($banners as $b): $src = preg_match('#^(https?:)?//#i', $b['image']) ? $b['image'] : base_url('oyun/' . ltrim($b['image'], '/')); ?>
        <tr>
          <td><img src="<?=esc($src)?>" alt="" style="width:80px;height:46px;object-fit:cover;border-radius:6px;background:#e9ecef" onerror="this.style.visibility='hidden'"></td>
          <td class="fw-bold"><?=esc($b['title'])?></td>
          <td class="text-muted"><?=esc($b['content'])?></td>
          <td><?=(string) $b['type'] === '1' ? '<span class="badge bg-purple-lt">Alt banner</span>' : '<span class="badge bg-blue-lt">Ana slider</span>'?></td>
          <td class="text-nowrap">
            <?php if ($can['edit']): ?><button type="button" class="btn btn-sm btn-primary bnDuzenle" data-row="<?=esc(json_encode($b, JSON_UNESCAPED_UNICODE), 'attr')?>">Düzenle</button><?php endif; ?>
            <?php if ($can['delete']): ?><button type="button" class="btn btn-sm btn-danger bnSil" data-id="<?=$b['id']?>">Sil</button><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$banners): ?><tr><td colspan="5" class="text-center text-muted py-4">Banner yok. Eklemezseniz mağaza varsayılan görselleri kullanır.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div></div>
</div>
<div class="modal modal-blur fade" id="bnModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="bnForm">
      <div class="modal-header"><h5 class="modal-title" id="bnBaslik">Banner</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id" data-def="0">
        <div class="mb-2"><label class="form-label">Başlık</label><input class="form-control" name="title" maxlength="150" required></div>
        <div class="mb-2"><label class="form-label">Açıklama</label><input class="form-control" name="content" maxlength="250"></div>
        <div class="mb-2"><label class="form-label">Görsel adresi</label><input class="form-control" name="image" maxlength="250" required placeholder="https://... veya data/upload/banner.jpg"></div>
        <div class="mb-2"><label class="form-label">Tür</label><select class="form-select" name="type" data-def="0"><option value="0">Ana slider</option><option value="1">Alt banner</option></select></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">İptal</button><button type="submit" class="btn btn-primary">Kaydet</button></div>
    </form>
  </div>
</div>
<?=view('WebMarket/_ortak')?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('bnForm');
  function openModal(row, t) { WM.fill(form, row || {}); document.getElementById('bnBaslik').textContent = t; WM.modal('bnModal').show(); }
  var y = document.getElementById('bnYeni'); if (y) { y.addEventListener('click', function () { openModal(null, 'Banner Ekle'); }); }
  document.querySelectorAll('.bnDuzenle').forEach(function (b) { b.addEventListener('click', function () { openModal(JSON.parse(b.dataset.row), 'Banner Düzenle'); }); });
  document.querySelectorAll('.bnSil').forEach(function (b) { b.addEventListener('click', function () { WM.del('<?=base_url('WebMarket/BannerSil')?>', { id: b.dataset.id }); }); });
  WM.submitForm(form, '<?=base_url('WebMarket/BannerKaydet')?>', 'bnModal');
});
</script>
<?=view('Static/Footer')?>
