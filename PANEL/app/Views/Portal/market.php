<?php /** $hazir, $kategoriler, $aktif, $urunler, $kutular, $bakiye, $giris, $kategori? */
$resim = function ($u) {
  $img = trim((string) ($u['item_image'] ?? ''));
  if ($img === '') { return ''; }
  if (preg_match('#^https?://#i', $img)) { return $img; }
  return preg_match('#^[A-Za-z0-9_./-]+$#', $img) && strpos($img, '..') === false ? base_url('assets/portal/hira/' . ltrim($img, '/')) : '';
};
?>
<style>
.mk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;margin-top:10px}
.mk-card{background:rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.12);border-radius:6px;padding:12px;display:flex;flex-direction:column;gap:6px}
.mk-card h5{margin:0;font-size:14px}.mk-card img{max-width:48px;max-height:96px}
.mk-fiyat{font-weight:700;color:#f0c14b}.mk-eski{text-decoration:line-through;opacity:.6;font-weight:400;margin-right:6px}
.mk-menu a{display:inline-block;margin:2px 6px 2px 0;padding:4px 10px;border:1px solid rgba(255,255,255,.2);border-radius:14px}
.mk-menu a.on{background:#b8860b;color:#fff}.mk-alt{margin:2px 0 8px}
.mk-card select,.mk-card button{width:100%;padding:6px}
.mk-bos{padding:20px;text-align:center;opacity:.8}
</style>
<div class="panel panel-buyuk">
  <div class="panel-heading"><center>Market</center></div>
  <div class="panel-body">
<?php if (!$hazir): ?>
    <p class="mk-bos">Market şu an kullanılamıyor.</p>
<?php else: ?>
    <p>
<?php if ($giris): ?>Bakiyeniz: <b><?= (int) $bakiye ?> EP</b><?php else: ?><a href="<?= base_url('portal/giris') ?>">Satın almak için giriş yapın</a><?php endif; ?>
    </p>
    <div class="mk-menu">
      <a href="<?= base_url('portal/market') ?>" class="<?= $aktif === 0 ? 'on' : '' ?>">Paketler</a>
<?php foreach ($kategoriler as $k): ?>
      <a href="<?= base_url('portal/market/' . (int) $k['id']) ?>" class="<?= $aktif === (int) $k['id'] ? 'on' : '' ?>"><?= esc($k['name']) ?></a>
<?php endforeach; ?>
    </div>
<?php foreach ($kategoriler as $k): if ($aktif > 0 && ($aktif === (int) $k['id'] || in_array($aktif, array_column($k['alt'], 'id'), true)) && $k['alt']): ?>
    <div class="mk-menu mk-alt">
<?php foreach ($k['alt'] as $a): ?>
      <a href="<?= base_url('portal/market/' . (int) $a['id']) ?>" class="<?= $aktif === (int) $a['id'] ? 'on' : '' ?>"><?= esc($a['name']) ?></a>
<?php endforeach; ?>
    </div>
<?php endif; endforeach; ?>

<?php if ($aktif === 0): ?>
<?php if (!$kutular): ?>
    <p class="mk-bos">Şu an satışta paket yok.</p>
<?php else: ?>
    <div class="mk-grid">
<?php foreach ($kutular as $b): ?>
      <div class="mk-card">
        <h5><?= esc($b['name']) ?></h5>
        <div class="mk-fiyat"><?php if ((int) $b['indirim'] > 0 && (int) $b['indirim'] < (int) $b['normal']): ?><span class="mk-eski"><?= (int) $b['normal'] ?></span><?php endif; ?><?= (int) $b['fiyat'] ?> EP</div>
        <small><?= $b['tarihli'] ? 'Bitiş: ' . esc(substr((string) $b['finish'], 0, 16)) : 'Stok: ' . (int) $b['stock'] ?> · <?= (int) $b['icerik_say'] ?> eşya</small>
        <a class="button button-bg" style="text-align:center" href="<?= base_url('portal/market/paket/' . (int) $b['id']) ?>">İncele</a>
      </div>
<?php endforeach; ?>
    </div>
<?php endif; ?>
<?php else: ?>
<?php if (empty($kategori)): ?>
    <p class="mk-bos">Kategori bulunamadı.</p>
<?php elseif (!$urunler): ?>
    <p class="mk-bos">Bu kategoride ürün yok.</p>
<?php else: ?>
    <div class="mk-grid">
<?php foreach ($urunler as $u): $img = $resim($u); ?>
      <div class="mk-card">
<?php if ($img): ?><img src="<?= esc($img) ?>" alt=""><?php endif; ?>
        <h5><?= esc($u['item_name']) ?></h5>
<?php if (trim((string) $u['description']) !== ''): ?><small><?= esc(mb_substr($u['description'], 0, 140)) ?></small><?php endif; ?>
<?php if (!$u['secenekler']): ?>
        <small>Satışa kapalı.</small>
<?php elseif (!$giris): ?>
        <div class="mk-fiyat"><?= (int) $u['secenekler'][0]['fiyat'] ?> EP <small>(<?= (int) $u['secenekler'][0]['adet'] ?> adet)</small></div>
        <a class="button" style="text-align:center" href="<?= base_url('portal/giris') ?>">Giriş yap</a>
<?php else: ?>
        <form method="post" action="<?= base_url('portal/market/al') ?>" onsubmit="return confirm('Satın almayı onaylıyor musunuz?')">
          <?= csrf_field() ?>
          <input type="hidden" name="tur" value="urun">
          <input type="hidden" name="id" value="<?= (int) $u['item_id'] ?>">
          <select name="secenek">
<?php foreach ($u['secenekler'] as $s): ?>
            <option value="<?= (int) $s['no'] ?>"><?= (int) $s['adet'] ?> adet — <?= (int) $s['fiyat'] ?> EP<?= $s['indirim'] ? ' (%' . (int) $s['indirim'] . ' indirim)' : '' ?></option>
<?php endforeach; ?>
          </select>
          <button class="button button-bg" type="submit" style="margin-top:6px">Satın Al</button>
        </form>
<?php endif; ?>
      </div>
<?php endforeach; ?>
    </div>
<?php endif; endif; ?>
<?php endif; ?>
  </div>
</div>
