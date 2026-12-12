<?php /** $hesap, $karakterler */
$ta = function ($t) { return $t && strpos((string) $t, '0000-00-00') !== 0 ? esc(substr((string) $t, 0, 16)) : '—'; };
$sure = function ($dk) { $dk = (int) $dk; return intdiv($dk, 60) . ' sa ' . ($dk % 60) . ' dk'; };
?>
<div class="panel panel-buyuk">
  <div class="panel-heading"><center>Hesabım</center></div>
  <div class="panel-body">
    <div class="portal-stat">
      <div><b><?= esc($hesap['login']) ?></b>Kullanıcı adı</div>
      <div><b><?= (int) $hesap['cash'] ?></b>EP</div>
      <div><b><?= (int) $hesap['mileage'] ?></b>Ejderha Markası</div>
      <div><b><?= strtoupper($hesap['status']) === 'OK' ? 'Aktif' : 'Engelli' ?></b>Durum</div>
    </div>
    <p>E-posta: <?= esc($hesap['email']) ?> &nbsp;|&nbsp; Kayıt: <?= $ta($hesap['create_time']) ?> &nbsp;|&nbsp; Son giriş: <?= $ta($hesap['last_play']) ?></p>
    <h4 style="margin:18px 0 8px">Karakterlerim</h4>
<?php if (!$karakterler): ?>
    <p>Bu hesapta henüz karakter yok.</p>
<?php else: ?>
    <table class="portal-table">
      <thead><tr><th>Karakter</th><th>Sınıf</th><th>Seviye</th><th>Lonca</th><th>Oynama süresi</th></tr></thead>
      <tbody>
<?php foreach ($karakterler as $k): ?>
        <tr><td><?= esc($k['name']) ?></td><td><?= esc(\App\Models\Portal_model::JobName($k['job'])) ?></td><td><?= (int) $k['level'] ?></td><td><?= esc($k['guild_name'] ?: '—') ?></td><td><?= $sure($k['playtime']) ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
<?php endif; ?>
  </div>
</div>
