<?php /** $satirlar, $sayfa, $adet */ $bas = ($sayfa - 1) * $adet; ?>
<div class="panel panel-buyuk">
  <div class="panel-heading"><center>Lonca Sıralaması</center></div>
  <div class="panel-body no-padding">
    <table class="portal-table table table-monster siralama">
      <thead><tr><th>#</th><th>Lonca</th><th>Lider</th><th>Seviye</th><th>G / B / M</th><th>Puan</th></tr></thead>
      <tbody>
<?php foreach ($satirlar as $i => $l): ?>
        <tr><td><?= $bas + $i + 1 ?></td><td><?= esc($l['name']) ?></td><td><?= esc($l['master_name'] ?: '—') ?></td><td><?= (int) $l['level'] ?></td><td><?= (int) $l['win'] ?> / <?= (int) $l['draw'] ?> / <?= (int) $l['loss'] ?></td><td><?= (int) $l['ladder_point'] ?></td></tr>
<?php endforeach; ?>
<?php if (!$satirlar): ?><tr><td colspan="6">Kayıt bulunamadı.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <div class="portal-pager">
<?php if ($sayfa > 1): ?><a class="button" href="?s=<?= $sayfa - 1 ?>">&larr; Önceki</a><?php endif; ?>
<?php if (count($satirlar) === $adet && $sayfa < 50): ?><a class="button" href="?s=<?= $sayfa + 1 ?>">Sonraki &rarr;</a><?php endif; ?>
    </div>
  </div>
</div>
