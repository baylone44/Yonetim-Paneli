<?=view('Static/Header')?>
<?php
$m = function ($v) { return number_format((float) $v, 2, ',', '.'); };
$tabs = ['ilanlar' => 'Tezgâhtakiler', 'cekim' => 'Para Çekme', 'satis' => 'Satışlar', 'rapor' => 'Satış Raporu', 'kural' => 'Yasaklı / Sınırlı', 'sikayet' => 'Bildirimler', 'karakter' => 'Karakter İlanları', 'oyuncu' => 'Cüzdanlar', 'kayit' => 'Hareketler', 'ayar' => 'Ayarlar'];
$tab = $tab ?? 'ilanlar';
if (!isset($tabs[$tab])) { $tab = 'ilanlar'; }
?>
<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col"><div class="page-pretitle">Web Market <?php if (!empty($dbName)): ?><span class="badge bg-azure-lt ms-1">DB: <?=esc($dbName)?></span><?php endif; ?></div><h1 class="page-title">Oyuncu Pazarı</h1></div>
      <div class="col-auto"><a class="btn btn-dark" target="_blank" rel="noopener" href="<?=base_url('oyun/pazar/')?>">Pazarı aç</a></div>
    </div>
  </div>
  <div id="wmAlert" class="alert" style="display:none"></div>
<?php if (!$ready): ?>
  <div class="alert alert-warning">Pazar tabloları henüz oluşturulmamış. <a href="<?=base_url('oyun/pazar/')?>" target="_blank">Oyuncu pazarı sayfasını</a> bir kez açın; tablolar otomatik kurulur, sonra bu sayfayı yenileyin.</div>
<?php else: ?>
  <div class="row row-cards mb-3">
    <div class="col-6 col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-muted">Aktif ilan</div><div class="h2 mb-0"><?=(int) $stats['aktif']?></div><small class="text-muted"><?=$m($stats['aktif_tutar'])?> PP</small></div></div></div>
    <div class="col-6 col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-muted">Satılan / ciro</div><div class="h2 mb-0"><?=(int) $stats['satilan']?></div><small class="text-muted"><?=$m($stats['ciro'])?> PP</small></div></div></div>
    <div class="col-6 col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-muted">Bekleyen çekim</div><div class="h2 mb-0 <?=(int) $stats['bekleyen'] > 0 ? 'text-orange' : ''?>"><?=(int) $stats['bekleyen']?></div><small class="text-muted"><?=$m($stats['bekleyen_tutar'])?> PP net</small></div></div></div>
    <div class="col-6 col-md-3"><div class="card card-sm"><div class="card-body"><div class="text-muted">Oyuncu bakiyeleri toplamı</div><div class="h2 mb-0"><?=$m($stats['toplam_bakiye'])?></div><small class="text-muted">PP · öne çıkarma geliri: <?=$m($stats['one_gelir'])?> PP</small></div></div></div>
  </div>
  <ul class="nav nav-tabs mb-3">
    <?php foreach ($tabs as $k => $label): ?><li class="nav-item"><a class="nav-link <?=$k === $tab ? 'active' : ''?>" href="<?=base_url('Pazar/Index?tab=' . $k)?>"><?=$label?><?=$k === 'cekim' && (int) $stats['bekleyen'] > 0 ? ' <span class="badge bg-orange ms-1">' . (int) $stats['bekleyen'] . '</span>' : ''?><?php if ($k === 'sikayet'): $oc = count(array_filter($reports ?? [], function ($x) { return (int) $x['status'] === 0; })); if ($oc > 0): ?> <span class="badge bg-red ms-1"><?=$oc?></span><?php endif; endif; ?></a></li><?php endforeach; ?>
  </ul>

<?php if ($tab === 'ilanlar'): ?>
  <?php if ($can['delete']): ?><div class="d-flex gap-2 mb-3 flex-wrap">
    <button class="btn btn-danger" id="pzTopluBtn" disabled>Seçilenleri kaldır</button>
    <div class="input-group" style="max-width:360px"><input class="form-control" id="pzSatici" placeholder="Satıcı hesabı (tüm ilanlarını kaldır)"><button class="btn btn-outline-danger" id="pzSaticiBtn">Satıcının tümünü kaldır</button></div>
  </div><?php endif; ?>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th class="w-1"><input type="checkbox" class="form-check-input" id="pzHepsi"></th><th>#</th><th>Eşya</th><th>Satıcı</th><th>Fiyat</th><th>İlan tarihi</th><th>Öne çıkarma</th><th class="w-1"></th></tr></thead><tbody>
    <?php foreach ($listings as $i): $ft = !empty($i['featured_until']) && strtotime($i['featured_until']) > time(); ?><tr><td><input type="checkbox" class="form-check-input pzSec" value="<?=$i['id']?>"></td><td><?=$i['id']?></td><td class="fw-bold"><?=esc($i['name'])?><?=(int) $i['cnt'] > 1 ? ' x' . (int) $i['cnt'] : ''?></td><td><?=esc($i['owner_login'])?></td><td><?=$m($i['price'])?> PP</td><td><?=esc($i['listed_at'])?></td>
      <td><?=$ft ? '<span class="badge bg-yellow">★ ' . esc(date('d.m.Y H:i', strtotime($i['featured_until']))) . '</span>' : '<span class="text-muted">-</span>'?></td>
      <td class="text-nowrap"><?php if ($can['edit']): ?><button class="btn btn-sm btn-warning pzOne" data-id="<?=$i['id']?>">★ Öne çıkar</button> <?php if ($ft): ?><button class="btn btn-sm btn-outline-secondary pzOneKaldir" data-id="<?=$i['id']?>">Kaldır</button> <?php endif; endif; ?><?php if ($can['delete']): ?><button class="btn btn-sm btn-danger pzKaldir" data-id="<?=$i['id']?>">Yayından kaldır</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$listings): ?><tr><td colspan="8" class="text-center text-muted py-4">Aktif ilan yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'cekim'): ?>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>#</th><th>Oyuncu</th><th>Tarih</th><th>Tutar</th><th>Net ödeme</th><th>Hesap sahibi / IBAN</th><th>Durum</th><th class="w-1"></th></tr></thead><tbody>
    <?php foreach ($withdrawals as $w): ?><tr><td><?=$w['id']?></td><td><?=esc($w['login'])?></td><td><?=esc($w['created'])?></td><td><?=$m($w['amount'])?></td><td class="fw-bold"><?=$m($w['net'])?></td>
      <td><?=esc($w['holder'])?><br><code><?=esc($w['iban'])?></code></td>
      <td><?=['<span class="badge bg-orange">Bekliyor</span>', '<span class="badge bg-green">Ödendi</span>', '<span class="badge bg-red">Reddedildi</span>'][(int) $w['status']]?><?=$w['note'] !== '' ? '<br><small class="text-muted">' . esc($w['note']) . '</small>' : ''?></td>
      <td class="text-nowrap"><?php if ((int) $w['status'] === 0 && $can['edit']): ?><button class="btn btn-sm btn-success pzCekim" data-id="<?=$w['id']?>" data-st="1">Ödendi</button> <button class="btn btn-sm btn-outline-danger pzCekim" data-id="<?=$w['id']?>" data-st="2">Reddet</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$withdrawals): ?><tr><td colspan="8" class="text-center text-muted py-4">Çekim talebi yok.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="text-muted mt-2">"Ödendi" demeden önce parayı IBAN'a kendiniz göndermelisiniz. "Reddet" tutarı oyuncunun pazar bakiyesine iade eder.</div>

<?php elseif ($tab === 'satis'): ?>
  <div class="mb-3 d-flex gap-2"><a class="btn btn-outline-success" href="<?=base_url('Pazar/Disari?tip=satis')?>">⬇ Satışlar (CSV)</a><a class="btn btn-outline-secondary" href="<?=base_url('Pazar/Disari?tip=hareket')?>">⬇ Hareketler (CSV)</a><a class="btn btn-outline-secondary" href="<?=base_url('Pazar/Disari?tip=cekim')?>">⬇ Çekimler (CSV)</a></div>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>#</th><th>Eşya</th><th>Satıcı</th><th>Alıcı</th><th>Fiyat</th><th>Tarih</th></tr></thead><tbody>
    <?php foreach ($sales as $i): ?><tr><td><?=$i['id']?></td><td class="fw-bold"><?=esc($i['name'])?></td><td><?=esc($i['owner_login'])?></td><td><?=esc($i['buyer_login'])?></td><td><?=$m($i['price'])?> PP</td><td><?=esc($i['sold_at'])?></td></tr><?php endforeach; ?>
    <?php if (!$sales): ?><tr><td colspan="6" class="text-center text-muted py-4">Satış yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'rapor'): ?>
  <div class="mb-3 d-flex gap-2"><a class="btn btn-outline-success" href="<?=base_url('Pazar/Disari?tip=satis')?>">⬇ Satışlar (CSV)</a><a class="btn btn-outline-secondary" href="<?=base_url('Pazar/Disari?tip=hareket')?>">⬇ Hareketler (CSV)</a><a class="btn btn-outline-secondary" href="<?=base_url('Pazar/Disari?tip=cekim')?>">⬇ Çekimler (CSV)</a></div>
  <?php if (empty($report['ready'])): ?><div class="alert alert-warning">Rapor için oyuncu sitesinin bir kez açılıp tabloların güncellenmesi gerekir (oyun/pazar/).</div><?php else: $pl = ['bugun' => 'Bugün', 'hafta' => 'Son 7 gün', 'ay' => 'Son 30 gün', 'tum' => 'Tüm zamanlar']; ?>
  <div class="row row-cards mb-3">
    <?php foreach ($pl as $k => $label): $r = $report['periods'][$k]; ?>
    <div class="col-sm-6 col-lg-3"><div class="card"><div class="card-body">
      <div class="subheader"><?=$label?></div>
      <div class="h2 mb-1"><?=$m($r['ciro'])?> PP</div>
      <div class="text-muted"><?=(int) $r['adet']?> satış · komisyon geliri <b class="text-success"><?=$m($r['komisyon'])?> PP</b></div>
    </div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card mb-3"><div class="card-header"><h3 class="card-title">Son 14 gün ciro (PP)</h3></div><div class="card-body">
    <?php $mx = 1; foreach ($report['series'] as $d) { $mx = max($mx, (float) $d['ciro']); } ?>
    <div class="d-flex align-items-end gap-1" style="height:150px">
    <?php foreach ($report['series'] as $d): $h = (float) $d['ciro'] > 0 ? max(4, round(130 * (float) $d['ciro'] / $mx)) : 2; ?>
      <div class="flex-fill text-center" title="<?=esc($d['gun'])?>: <?=$m($d['ciro'])?> PP · <?=(int) $d['adet']?> satış · komisyon <?=$m($d['komisyon'])?>"><div class="small text-muted" style="font-size:10px"><?=(int) $d['adet'] ?: ''?></div><div style="height:<?=$h?>px;background:#206bc4;border-radius:4px 4px 0 0"></div><div class="small text-muted" style="font-size:10px"><?=esc(date('d.m', strtotime($d['gun'])))?></div></div>
    <?php endforeach; ?></div>
    <div class="text-muted small mt-2">Çubuğun üstündeki sayı o günkü satış adedidir. Geçmiş satışların komisyonu, kayıt tutulmadığı için bugünkü orana göre tahmindir.</div>
  </div></div>
  <div class="row row-cards">
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">En çok satanlar</h3></div><div class="table-responsive"><table class="table card-table table-vcenter">
      <thead><tr><th>Ürün</th><th>Tür</th><th>Adet</th><th>Ciro</th></tr></thead><tbody>
      <?php foreach ($report['top'] as $t): ?><tr><td class="fw-bold"><?=esc($t['name'])?></td><td><?=esc($t['tur'])?></td><td><?=(int) $t['adet']?></td><td><?=$m($t['ciro'])?> PP</td></tr><?php endforeach; ?>
      <?php if (!$report['top']): ?><tr><td colspan="4" class="text-center text-muted py-4">Henüz satış yok.</td></tr><?php endif; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">En çok kazanan satıcılar</h3></div><div class="table-responsive"><table class="table card-table table-vcenter">
      <thead><tr><th>Satıcı</th><th>Satış</th><th>Ciro</th></tr></thead><tbody>
      <?php foreach ($report['sellers'] as $t): ?><tr><td class="fw-bold"><?=esc($t['satici'])?></td><td><?=(int) $t['adet']?></td><td><?=$m($t['ciro'])?> PP</td></tr><?php endforeach; ?>
      <?php if (!$report['sellers']): ?><tr><td colspan="3" class="text-center text-muted py-4">Henüz satış yok.</td></tr><?php endif; ?></tbody></table></div></div>
      <div class="card mt-3"><div class="card-body">
        <div class="subheader">Öne çıkarma geliri</div><div class="h3"><?=$m($report['feat']['gelir'] ?? 0)?> PP <span class="text-muted fs-5">(<?=(int) ($report['feat']['adet'] ?? 0)?> işlem)</span></div>
        <div class="subheader mt-2">Teklifler</div><div><?=(int) ($report['offers']['toplam'] ?? 0)?> teklif · <?=(int) ($report['offers']['kabul'] ?? 0)?> kabul · <?=(int) ($report['offers']['tamam'] ?? 0)?> satışa döndü</div>
      </div></div></div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'kural'): ?>
  <div class="alert alert-info">Yasaklanan eşya pazarda <b>ilana konulamaz</b> (oyuncu yine de depoya alabilir, oyuna geri gönderebilir). Fiyat sınırı olan eşya, belirlediğiniz tutarın üstünde ilana konulamaz.</div>
  <div class="card mb-3"><div class="card-body">
    <form id="pzKural" class="row g-2 align-items-end">
      <div class="col-md-3"><label class="form-label">Eşya (ad ya da numara)</label><input class="form-control" id="pzEsyaQ" placeholder="Ara..." autocomplete="off"><select class="form-select mt-1" id="pzEsyaSec" size="1" style="display:none"></select><input type="hidden" name="vnum" id="pzVnum"><div class="small text-muted mt-1" id="pzSecili"></div></div>
      <div class="col-md-2"><label class="form-label">Kural</label><select class="form-select" name="mode" id="pzMode"><option value="ban">Satılamaz (yasak)</option><option value="cap">En yüksek fiyat</option></select></div>
      <div class="col-md-2"><label class="form-label">En yüksek fiyat (PP)</label><input class="form-control" name="max" id="pzMax" type="number" step="0.01" min="0" disabled></div>
      <div class="col-md-3"><label class="form-label">Not (oyuncuya görünür)</label><input class="form-control" name="note" maxlength="190" placeholder="Etkinlik eşyası vb."></div>
      <div class="col-md-2"><label class="form-check"><input type="checkbox" class="form-check-input" name="unlist" value="1" checked><span class="form-check-label">Yayındaki ilanları da kaldır</span></label><button class="btn btn-primary w-100 mt-1">Kaydet</button></div>
    </form>
  </div></div>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>Eşya</th><th>Kural</th><th>Not</th><th>Tarih</th><th class="w-1"></th></tr></thead><tbody>
    <?php foreach ($rules as $r): ?><tr><td class="fw-bold"><?=esc($r['name'] ?? '')?> <span class="text-muted">#<?=(int) $r['vnum']?></span></td><td><?=$r['mode'] === 'ban' ? '<span class="badge bg-red">Satılamaz</span>' : '<span class="badge bg-orange">En çok ' . $m($r['max_price']) . ' PP</span>'?></td><td><?=esc($r['note'])?></td><td><?=esc($r['created'])?></td>
      <td><?php if ($can['delete']): ?><button class="btn btn-sm btn-outline-danger pzKuralSil" data-vnum="<?=(int) $r['vnum']?>">Sil</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$rules): ?><tr><td colspan="5" class="text-center text-muted py-4">Kural yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'sikayet'): ?>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>#</th><th>Tarih</th><th>Bildiren</th><th>Ürün</th><th>Satıcı</th><th>Mesaj</th><th>Durum</th><th class="w-1"></th></tr></thead><tbody>
    <?php foreach ($reports as $r): ?><tr><td><?=$r['id']?></td><td><?=esc($r['created'])?></td><td><?=esc($r['login'])?></td><td class="fw-bold"><?=$r['kind'] === 'c' ? '<span class="badge bg-purple-lt">Karakter</span> ' : ''?><?=esc($r['title'])?></td><td><?=esc($r['other_login'])?></td><td style="max-width:320px;white-space:normal"><?=esc($r['message'])?></td>
      <td><?=(int) $r['status'] === 0 ? '<span class="badge bg-orange">Açık</span>' : '<span class="badge bg-green">Kapalı</span>' . ($r['admin_note'] !== '' ? '<br><small class="text-muted">' . esc($r['admin_note']) . '</small>' : '')?></td>
      <td><?php if ((int) $r['status'] === 0 && $can['edit']): ?><button class="btn btn-sm btn-success pzSikayet" data-id="<?=$r['id']?>">Yanıtla / Kapat</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$reports): ?><tr><td colspan="8" class="text-center text-muted py-4">Bildirim yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'karakter'): ?>
  <div class="alert alert-warning">Karakter satışı emanet modeliyle çalışır: ilan verilen karakter <code>pzemanet_*</code> hesaplarına taşınır. <b>İptal</b> karakteri satıcıya iade eder (satıcı ve hesaplarındaki karakterler son <?=(int) ($settings['pazar_kar_bekleme'] ?? 30)?> dakikadır oyunda olmamalı).</div>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>#</th><th>Karakter</th><th>Sv</th><th>Satıcı</th><th>Fiyat</th><th>Durum</th><th>Alıcı</th><th class="w-1"></th></tr></thead><tbody>
    <?php foreach ($chars as $ch): ?><tr><td><?=$ch['id']?></td><td class="fw-bold"><?=esc($ch['name'])?></td><td><?=(int) $ch['level']?></td><td><?=esc($ch['seller_login'])?></td><td><?=$m($ch['price'])?> PP</td>
      <td><?=[1 => '<span class="badge bg-orange">İlanda</span>', 2 => '<span class="badge bg-green">Satıldı</span>', 3 => '<span class="badge bg-secondary">İptal</span>', 4 => '<span class="badge bg-red">Süresi doldu</span>'][(int) $ch['status']] ?? ''?></td><td><?=esc($ch['buyer_login'])?></td>
      <td><?php if (in_array((int) $ch['status'], [1, 4], true) && $can['delete']): ?><button class="btn btn-sm btn-danger pzKarIptal" data-id="<?=$ch['id']?>">İptal / İade</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$chars): ?><tr><td colspan="8" class="text-center text-muted py-4">Karakter ilanı yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'oyuncu'): ?>
  <form class="mb-3 d-flex gap-2" method="get"><input type="hidden" name="tab" value="oyuncu"><input class="form-control" name="q" value="<?=esc($q)?>" placeholder="Hesap adı ara..." style="max-width:300px"><button class="btn btn-primary">Ara</button></form>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>Hesap #</th><th>Hesap adı</th><th>Toplam bakiye (PP)</th><th>Çekilebilir (satış kazancı)</th><th>Son işlem</th><th class="w-1"></th></tr></thead><tbody>
    <?php foreach ($wallets as $w): ?><tr><td><?=$w['account_id']?></td><td class="fw-bold"><?=esc($w['login'])?></td><td><?=$m($w['lp'])?></td><td><?=$m($w['earn'])?></td><td><?=esc($w['updated'])?></td>
      <td><?php if ($can['edit']): ?><button class="btn btn-sm btn-primary pzBakiye" data-id="<?=$w['account_id']?>" data-login="<?=esc($w['login'], 'attr')?>">Bakiye düzelt</button><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$wallets): ?><tr><td colspan="6" class="text-center text-muted py-4">Kayıt yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'kayit'): ?>
  <div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">
    <thead><tr><th>Tarih</th><th>Oyuncu</th><th>Tür</th><th>Açıklama</th><th>Tutar</th><th>IP</th></tr></thead><tbody>
    <?php foreach ($logs as $l): ?><tr><td><?=esc($l['created'])?></td><td><?=esc($l['login'])?></td><td><span class="badge bg-secondary-lt"><?=esc($l['type'])?></span></td><td><?=esc($l['message'])?></td><td class="<?=(float) $l['amount'] < 0 ? 'text-danger' : 'text-success'?>"><?=(float) $l['amount'] != 0 ? $m($l['amount']) : ''?></td><td class="text-muted"><?=esc($l['ip'])?></td></tr><?php endforeach; ?>
    <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted py-4">Kayıt yok.</td></tr><?php endif; ?></tbody></table></div></div>

<?php else: ?>
  <form id="pzAyar" class="card"><div class="card-body"><div class="row g-3">
    <?php foreach ($defs as $key => $def): ?>
      <div class="col-md-6">
      <?php if ($def[1] === 'bool'): ?>
        <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="<?=$key?>" value="1" <?=($settings[$key] ?? '0') === '1' ? 'checked' : ''?>><span class="form-check-label"><?=esc($def[0])?></span></label>
      <?php else: ?>
        <label class="form-label"><?=esc($def[0])?></label><input class="form-control" name="<?=$key?>" value="<?=esc($settings[$key] ?? '')?>">
      <?php endif; ?></div>
    <?php endforeach; ?></div></div>
    <?php if ($can['edit']): ?><div class="card-footer text-end"><button class="btn btn-primary">Kaydet</button></div><?php endif; ?></form>
<?php endif; ?>
<?php endif; ?>
</div>

<div class="modal modal-blur fade" id="pzBakModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="pzBakForm">
  <div class="modal-header"><h5 class="modal-title">Bakiye düzelt: <span id="pzBakAd"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="account_id"><div class="mb-2"><label class="form-label">Tutar (PP) — eksi değer düşer</label><input class="form-control" name="amount" required placeholder="örn. 100 veya -50"></div>
  <div class="mb-2"><label class="form-label">Not</label><input class="form-control" name="note" maxlength="150" required></div></div>
  <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">İptal</button><button class="btn btn-primary">Uygula</button></div></form></div></div>

<?=view('WebMarket/_ortak')?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var base = '<?=base_url('Pazar')?>/';
  document.querySelectorAll('.pzKaldir').forEach(function (b) { b.addEventListener('click', function () { WM.del(base + 'IlanKaldir', { id: b.dataset.id }); }); });
  document.querySelectorAll('.pzOne').forEach(function (b) { b.addEventListener('click', function () {
    var d = prompt('Kaç gün öne çıkarılsın? (ücretsiz, mevcut süreye eklenir)', '3'); if (d === null) { return; }
    d = parseInt(d, 10); if (!(d > 0)) { return; }
    WM.post(base + 'OneCikar', { id: b.dataset.id, days: d }).then(function (r) { WM.notify(r); });
  }); });
  document.querySelectorAll('.pzOneKaldir').forEach(function (b) { b.addEventListener('click', function () {
    WM.post(base + 'OneCikar', { id: b.dataset.id, days: 0 }).then(function (r) { WM.notify(r); });
  }); });
  document.querySelectorAll('.pzKarIptal').forEach(function (b) { b.addEventListener('click', function () {
    if (!confirm('İlan iptal edilip karakter satıcıya iade edilecek. Onaylıyor musunuz?')) { return; }
    WM.post(base + 'KarakterIptal', { id: b.dataset.id }).then(function (r) { WM.notify(r); });
  }); });
  document.querySelectorAll('.pzCekim').forEach(function (b) { b.addEventListener('click', function () {
    var st = b.dataset.st; var note = st === '2' ? (prompt('Ret nedeni (oyuncuya görünür):') || '') : '';
    if (st === '2' && note === '') { return; }
    if (st === '1' && !confirm('Parayı IBAN\'a gönderdiğinizden emin misiniz?')) { return; }
    WM.post(base + 'CekimIsle', { id: b.dataset.id, status: st, note: note }).then(function (r) { WM.notify(r); });
  }); });
  document.querySelectorAll('.pzBakiye').forEach(function (b) { b.addEventListener('click', function () {
    var f = document.getElementById('pzBakForm'); f.account_id.value = b.dataset.id; f.amount.value = ''; f.note.value = '';
    document.getElementById('pzBakAd').textContent = b.dataset.login; WM.modal('pzBakModal').show(); }); });
  var bf = document.getElementById('pzBakForm'); if (bf) { WM.submitForm(bf, base + 'BakiyeDuzelt', 'pzBakModal'); }
  var tb = document.getElementById('pzTopluBtn');
  var secs = [].slice.call(document.querySelectorAll('.pzSec'));
  function refSel() { var n = secs.filter(function (c) { return c.checked; }).length; if (tb) { tb.disabled = n === 0; tb.textContent = 'Seçilenleri kaldır' + (n ? ' (' + n + ')' : ''); } }
  secs.forEach(function (c) { c.addEventListener('change', refSel); });
  var hp = document.getElementById('pzHepsi'); if (hp) { hp.addEventListener('change', function () { secs.forEach(function (c) { c.checked = hp.checked; }); refSel(); }); }
  if (tb) { tb.addEventListener('click', function () {
    var ids = secs.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
    if (!ids.length || !confirm(ids.length + ' ilan yayından kaldırılacak (eşyalar sahiplerinin deposuna döner). Onaylıyor musunuz?')) { return; }
    WM.post(base + 'TopluKaldir', { ids: ids.join(',') }).then(function (r) { WM.notify(r); });
  }); }
  var sb = document.getElementById('pzSaticiBtn'); if (sb) { sb.addEventListener('click', function () {
    var l = document.getElementById('pzSatici').value.trim(); if (!l) { return; }
    if (!confirm(l + ' hesabının yayındaki TÜM ilanları kaldırılacak. Onaylıyor musunuz?')) { return; }
    WM.post(base + 'SaticiKaldir', { login: l }).then(function (r) { WM.notify(r); });
  }); }
  document.querySelectorAll('.pzSikayet').forEach(function (b) { b.addEventListener('click', function () {
    var n = prompt('Oyuncuya görünecek yanıt / not (boş bırakabilirsiniz):'); if (n === null) { return; }
    WM.post(base + 'SikayetKapat', { id: b.dataset.id, note: n }).then(function (r) { WM.notify(r); });
  }); });
  document.querySelectorAll('.pzKuralSil').forEach(function (b) { b.addEventListener('click', function () { WM.del(base + 'KuralSil', { vnum: b.dataset.vnum }); }); });
  var kf = document.getElementById('pzKural'); if (kf) {
    var mode = document.getElementById('pzMode'), mx = document.getElementById('pzMax');
    mode.addEventListener('change', function () { mx.disabled = mode.value !== 'cap'; });
    var q = document.getElementById('pzEsyaQ'), sel = document.getElementById('pzEsyaSec'), tmr = null;
    q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(function () {
      var v = q.value.trim(); if (v.length < 2 && !/^\d+$/.test(v)) { sel.style.display = 'none'; return; }
      fetch(base + 'EsyaAra?q=' + encodeURIComponent(v), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (a) {
        sel.innerHTML = ''; a.forEach(function (x) { var o = document.createElement('option'); o.value = x.vnum; o.textContent = x.name + ' (#' + x.vnum + ')'; sel.appendChild(o); });
        sel.size = Math.min(8, Math.max(2, a.length)); sel.style.display = a.length ? '' : 'none';
      }); }, 250); });
    sel.addEventListener('change', function () { document.getElementById('pzVnum').value = sel.value; document.getElementById('pzSecili').textContent = 'Seçilen: ' + sel.options[sel.selectedIndex].textContent; });
    kf.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!document.getElementById('pzVnum').value) { var v = q.value.trim(); if (/^\d+$/.test(v)) { document.getElementById('pzVnum').value = v; } }
      var d = { vnum: kf.vnum.value, mode: kf.mode.value, max: kf.max.value, note: kf.note.value, unlist: kf.unlist.checked ? '1' : '0' };
      WM.post(base + 'KuralKaydet', d).then(function (r) { WM.notify(r); });
    });
  }
  var af = document.getElementById('pzAyar'); if (af) { WM.submitForm(af, base + 'AyarKaydet'); }
});
</script>
<?=view('Static/Footer')?>
