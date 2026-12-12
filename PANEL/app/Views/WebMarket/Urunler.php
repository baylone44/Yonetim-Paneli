<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div>
        <h1 class="page-title">Ürünler</h1>
      </div>
      <div class="col-auto d-flex gap-2">
        <?php if (is_file(FCPATH . 'oyun/index.php')): ?><a class="btn btn-dark" target="_blank" rel="noopener" href="<?=base_url('oyun/shop')?>">Marketi aç</a><?php endif; ?>
        <?php if ($can['add']): ?><button type="button" class="btn btn-primary" id="urunYeni">Ürün Ekle</button><?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'webmarket_urunler',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu sitesindeki market ürünlerini (fiyat, adet seçenekleri, indirim, süre, efsun) yönetin.',
  'nkAdimlar' => ['Önce Kategoriler sayfasında alt kategori oluşturun.', 'Ürün ekleyin; değişiklik markete anında yansır.', 'Durum: Satışta / Kapalı / Marka (Ejderha Markası ile satılır).'],
])?>
  <div id="wmAlert" class="alert" style="display:none"></div>
  <form class="card card-body mb-3" method="get">
    <div class="row g-2">
      <div class="col-md-5"><select class="form-select" name="kat"><option value="0">Tüm kategoriler</option>
        <?php foreach ($cats as $cid => $cname): ?><option value="<?=$cid?>" <?=$kat === $cid ? 'selected' : ''?>><?=esc($cname)?></option><?php endforeach; ?>
      </select></div>
      <div class="col-md-5"><input class="form-control" name="q" value="<?=esc($q)?>" placeholder="Ürün adı veya vnum"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Filtrele</button></div>
    </div>
  </form>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead><tr><th>#</th><th>Ürün</th><th>Vnum</th><th>Kategori</th><th>Fiyat</th><th>Paket</th><th>Seçenek</th><th>Durum</th><th>Satış</th><th class="w-1"></th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): $durum = (string) $p['durum']; ?>
          <tr>
            <td><?=$p['id']?></td>
            <td><?=esc($p['item_name'])?></td>
            <td><?=$p['vnum']?></td>
            <td class="text-muted small"><?=esc($cats[(int) $p['kategori_id']] ?? '—')?></td>
            <td><?=(int) $p['coins']?> <?=$durum === '3' ? 'EM' : 'EP'?></td>
            <td>x<?=(int) $p['unit_price']?></td>
            <td><?=max(1, (int) $p['multi_count'])?></td>
            <td><?php if ($durum === '1'): ?><span class="badge bg-green-lt">Satışta</span><?php elseif ($durum === '3'): ?><span class="badge bg-purple-lt">Marka</span><?php else: ?><span class="badge bg-secondary-lt">Kapalı</span><?php endif; ?></td>
            <td><?=(int) $p['buy_count']?></td>
            <td class="text-nowrap">
              <?php if ($can['edit']): ?><button type="button" class="btn btn-sm btn-primary urunDuzenle" data-row="<?=esc(json_encode($p, JSON_UNESCAPED_UNICODE), 'attr')?>">Düzenle</button><?php endif; ?>
              <?php if ($can['delete']): ?><button type="button" class="btn btn-sm btn-danger urunSil" data-id="<?=$p['id']?>">Sil</button><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="10" class="text-center text-muted py-4">Ürün bulunamadı.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal modal-blur fade" id="urunModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" id="urunForm">
      <div class="modal-header"><h5 class="modal-title" id="urunBaslik">Ürün</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id" data-def="0">
        <div class="mb-2">
          <label class="form-label">Eşya ara (ad veya vnum)</label>
          <input class="form-control" id="urunAra" placeholder="Aramak için yazın" autocomplete="off">
          <div class="list-group mt-1" id="urunSonuc" style="max-height:180px;overflow:auto"></div>
        </div>
        <div class="row">
          <div class="col-4 mb-2"><label class="form-label">Vnum</label><input type="number" class="form-control" name="vnum" min="1" required></div>
          <div class="col-8 mb-2"><label class="form-label">Ürün adı</label><input class="form-control" name="item_name" maxlength="250"></div>
          <div class="col-md-6 mb-2"><label class="form-label">Kategori</label><select class="form-select" name="kategori_id" required>
            <?php foreach ($cats as $cid => $cname): ?><option value="<?=$cid?>"><?=esc($cname)?></option><?php endforeach; ?>
          </select></div>
          <div class="col-md-6 mb-2"><label class="form-label">Durum</label><select class="form-select" name="durum" data-def="1">
            <option value="1">Satışta (EP)</option><option value="3">Marka ürünü (Ejderha Markası)</option><option value="0">Kapalı</option>
          </select></div>
          <div class="col-4 mb-2"><label class="form-label">Birim fiyat</label><input type="number" class="form-control" name="coins" min="0" data-def="0"></div>
          <div class="col-4 mb-2"><label class="form-label">Pakette adet</label><input type="number" class="form-control" name="unit_price" min="1" max="2000" data-def="1"></div>
          <div class="col-4 mb-2"><label class="form-label">Süre (sn, 0 = süresiz)</label><input type="number" class="form-control" name="time" min="0" data-def="0"></div>
          <div class="col-12 mb-2"><label class="form-label">İkon yolu (boş = otomatik: data/items/&lt;vnum&gt;.png)</label><input class="form-control" name="item_image" maxlength="250"></div>
        </div>
        <div class="form-label mt-1">Adet seçenekleri ve indirimleri</div>
        <div class="row g-2 mb-2">
          <div class="col-md-3"><select class="form-select" name="multi_count" data-def="1"><?php for ($i = 1; $i <= 5; $i++): ?><option value="<?=$i?>"><?=$i?> seçenek</option><?php endfor; ?></select></div>
          <div class="col-md-4"><label class="form-check mt-1"><input type="checkbox" class="form-check-input" name="discount_status" value="1" data-def="0"><span class="form-check-label">İndirimi göster/uygula</span></label></div>
          <div class="col-md-5"><label class="form-check mt-1"><input type="checkbox" class="form-check-input" name="popularite" value="1" data-def="0"><span class="form-check-label">Mağaza anasayfasında öne çıkar</span></label></div>
        </div>
        <div class="row g-2 mb-2">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <div class="col-6 col-md-4"><div class="input-group">
              <input type="number" class="form-control" name="count_<?=$i?>" data-def="<?=$i === 1 ? 1 : 0?>" placeholder="Adet <?=$i?>" min="0">
              <input type="number" class="form-control" name="discount_<?=$i?>" data-def="0" placeholder="% indirim" min="0" max="100">
            </div></div>
          <?php endfor; ?>
        </div>
        <div class="form-label">Efsunlar (tip / değer)</div>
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
  var form = document.getElementById('urunForm');
  function openModal(row, title) {
    if (row) { row.time = String(row.item_time) === '1' ? row.socket0 : 0; }
    WM.fill(form, row || {});
    document.getElementById('urunSonuc').innerHTML = '';
    document.getElementById('urunAra').value = '';
    document.getElementById('urunBaslik').textContent = title;
    WM.modal('urunModal').show();
  }
  var yeni = document.getElementById('urunYeni');
  if (yeni) { yeni.addEventListener('click', function () { openModal(null, 'Ürün Ekle'); }); }
  document.querySelectorAll('.urunDuzenle').forEach(function (b) {
    b.addEventListener('click', function () { openModal(JSON.parse(b.dataset.row), 'Ürün Düzenle'); });
  });
  document.querySelectorAll('.urunSil').forEach(function (b) {
    b.addEventListener('click', function () { WM.del('<?=base_url('WebMarket/UrunSil')?>', { id: b.dataset.id }); });
  });
  WM.submitForm(form, '<?=base_url('WebMarket/UrunKaydet')?>', 'urunModal');

  var timer = null, input = document.getElementById('urunAra'), list = document.getElementById('urunSonuc');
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
