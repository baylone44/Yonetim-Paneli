<?php /** $satirlar, $sayfa, $adet */ $bas = ($sayfa - 1) * $adet; ?>
<div class="panel panel-buyuk">
  <div class="panel-heading"><center>Oyuncu Sıralaması</center></div>
  <div class="panel-body no-padding">
    <table class="portal-table table table-monster siralama">
      <thead><tr><th>#</th><th>Karakter</th><th>Sınıf</th><th>Seviye</th><th>Krallık</th><th>Lonca</th></tr></thead>
      <tbody>
<?php foreach ($satirlar as $i => $o): ?>
        <tr><td><?= $bas + $i + 1 ?></td><td><?= esc($o['name']) ?></td><td><?= esc(\App\Models\Portal_model::JobName($o['job'])) ?></td><td><?= (int) $o['level'] ?></td><td><?= esc(\App\Models\Portal_model::EmpireName($o['empire'])) ?></td><td><?= esc($o['guild_name'] ?: '—') ?></td></tr>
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
