<?=view('Static/Header')?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col"><div class="page-pretitle">Oyuncu Sitesi</div><h1 class="page-title">Destek Talepleri</h1></div>
      <div class="col-auto"><a class="btn btn-dark" target="_blank" rel="noopener" href="<?=base_url('oyun/destek')?>">Destek sayfasını aç</a></div>
    </div>
  </div>
  <ul class="nav nav-tabs mb-3">
    <?php foreach (['1' => 'Cevap bekleyen', '0' => 'Cevaplanan', '2' => 'Kapalı'] as $k => $ad): ?>
      <li class="nav-item"><a class="nav-link <?=$durum === (string) $k ? 'active' : ''?>" href="<?=base_url('DestekTalepleri?durum=' . $k)?>"><?=$ad?> <span class="badge bg-secondary-lt ms-1"><?=(int) ($sayi[(string) $k] ?? 0)?></span></a></li>
    <?php endforeach; ?>
  </ul>
  <div class="card"><div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead><tr><th>No</th><th>Konu</th><th>Oyuncu</th><th>Son mesaj</th><th>Tarih</th><th class="w-1"></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td>#<?=esc($r['ticketid'])?></td>
          <td><?=esc($r['title'])?></td>
          <td><?=esc($r['username'])?></td>
          <td class="text-muted"><?=esc(mb_substr((string) $r['message'], 0, 80))?></td>
          <td><?=esc($r['tarih'])?></td>
          <td><a class="btn btn-sm btn-primary" href="<?=base_url('DestekTalepleri/Goster/' . rawurlencode($r['ticketid']))?>">Aç</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Bu durumda destek talebi yok.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div></div>
</div>
<?=view('Static/Footer')?>
