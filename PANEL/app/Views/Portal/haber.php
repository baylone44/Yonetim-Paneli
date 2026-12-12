<?php /** Haber detayi: $haber (icerik yonetici tarafindan CKEditor ile girilir; yalnizca guvenli etiketler gosterilir) */
$izinli = '<p><br><b><strong><i><em><u><ul><ol><li><a><img><h1><h2><h3><h4><blockquote><span><div><table><thead><tbody><tr><td><th>';
$icerik = strip_tags((string) ($haber['content'] ?? ''), $izinli);
// olay isleyicilerini ve javascript: adreslerini kaldir
$icerik = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $icerik);
$icerik = preg_replace('/(href|src)\s*=\s*("|\')\s*javascript:[^"\']*\2/i', '$1=$2#$2', $icerik);
?>
<div class="panel panel-buyuk">
  <div class="panel-heading"><center><?= esc($haber['title']) ?></center></div>
  <div class="panel-body">
    <p><small><?= esc(substr((string) ($haber['tarih'] ?? ''), 0, 16)) ?></small></p>
    <div><?= $icerik ?></div>
    <p><a href="<?= base_url('portal') ?>">&larr; Anasayfa</a></p>
  </div>
</div>
