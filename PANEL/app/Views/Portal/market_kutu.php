<?php /** $kutu, $giris, $bakiye */ ?>
<div class="panel panel-buyuk">
  <div class="panel-heading"><center><?= esc($kutu['name']) ?></center></div>
  <div class="panel-body">
    <p><a href="<?= base_url('portal/market') ?>">&laquo; Markete dön</a></p>
<?php if (trim((string) $kutu['description']) !== ''): ?><p><?= nl2br(esc($kutu['description'])) ?></p><?php endif; ?>
    <h4 style="margin:12px 0 6px">Paket içeriği</h4>
<?php if (!$kutu['icerik']): ?>
    <p>İçerik tanımlanmamış.</p>
<?php else: ?>
    <table class="portal-table">
      <thead><tr><th>Eşya</th><th>Adet</th><th>Süre</th></tr></thead>
      <tbody>
<?php foreach ($kutu['icerik'] as $i): ?>
        <tr><td><?= esc($i['item_name'] !== '' ? $i['item_name'] : ('#' . (int) $i['vnum'])) ?></td><td><?= max(1, (int) $i['unit_price']) ?></td><td><?= (int) $i['item_time'] === 1 && (int) $i['socket0'] > 0 ? round($i['socket0'] / 86400, 1) . ' gün' : '—' ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
<?php endif; ?>
    <p style="margin-top:14px">Fiyat: <b><?= (int) $kutu['fiyat'] ?> EP</b>
<?php if ((int) $kutu['indirim'] > 0 && (int) $kutu['indirim'] < (int) $kutu['normal']): ?> <s style="opacity:.6"><?= (int) $kutu['normal'] ?></s><?php endif; ?>
      &nbsp;|&nbsp; <?= $kutu['tarihli'] ? 'Bitiş: ' . esc(substr((string) $kutu['finish'], 0, 16)) : 'Stok: ' . (int) $kutu['stock'] ?></p>
<?php if (!$giris): ?>
    <a class="button button-bg" href="<?= base_url('portal/giris') ?>">Satın almak için giriş yapın</a>
<?php else: ?>
    <p>Bakiyeniz: <b><?= (int) $bakiye ?> EP</b></p>
    <form method="post" action="<?= base_url('portal/market/al') ?>" onsubmit="return confirm('Satın almayı onaylıyor musunuz?')">
      <?= csrf_field() ?>
      <input type="hidden" name="tur" value="kutu">
      <input type="hidden" name="id" value="<?= (int) $kutu['id'] ?>">
      <button class="button button-bg" type="submit">Satın Al</button>
    </form>
<?php endif; ?>
  </div>
</div>
