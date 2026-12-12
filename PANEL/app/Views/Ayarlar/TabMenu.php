<?=view('Ayarlar/_stil')?>
<?php
$ayIk = [
  'logo' => '<line x1="15" y1="8" x2="15.01" y2="8"/><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M4 15l4 -4a3 5 0 0 1 3 0l5 5"/><path d="M14 14l1 -1a3 5 0 0 1 3 0l2 2"/>',
  'ayar' => '<circle cx="12" cy="12" r="3"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z"/>',
  'js' => '<polyline points="7 8 3 12 7 16"/><polyline points="17 8 21 12 17 16"/><line x1="14" y1="4" x2="10" y2="20"/>',
  'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/>',
  'p2p' => '<path d="M7 12l5 5l-1.5 1.5a3.536 3.536 0 1 1 -5 -5l1.5 -1.5z"/><path d="M17 12l-5 -5l1.5 -1.5a3.536 3.536 0 1 1 5 5l-1.5 1.5z"/><path d="M3 21l2.5 -2.5"/><path d="M18.5 5.5l2.5 -2.5"/>',
  'box' => '<path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9l8 -4.5"/><path d="M12 12l8 -4.5"/><path d="M12 12v9"/><path d="M12 12l-8 -4.5"/>',
  'heart' => '<path d="M19.5 12.572l-7.5 7.428l-7.5 -7.428a5 5 0 1 1 7.5 -6.566a5 5 0 1 1 7.5 6.572"/>',
  'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><circle cx="12" cy="16" r="1"/><path d="M8 11v-4a4 4 0 0 1 8 0v4"/>',
];
$ayGruplar = [
  'Genel Site & Oyun Ayarları' => [
    ['logoyuGuncelleyebilsin','LogoYukle','logo','Ayarlar.sayfa.logoYukle',''],
    ['faviconGuncelleyebilsin','FaviconYukle','logo','Ayarlar.sayfa.faviconYukle',''],
    ['siteAyarlariniGuncelleyebilsin','Site','ayar','Ayarlar.sayfa.siteAyarlari',''],
    ['javascriptKodlariniGuncelleyebilsin','Javascript','js','Ayarlar.sayfa.javascriptKodlari',''],
    ['ikonAyarlariGuncelleyebilsin','Ikon','logo','Ayarlar.sayfa.ikonAyarlari',''],
  ],
  'Sunucu & Bağlantı' => [
    ['p2pAyarlariGuncelleyebilsin','P2P','p2p','Ayarlar.sayfa.p2pAyarlari',''],
    ['smtpAyarlariniGuncelleyebilsin','SMTP','mail','Ayarlar.sayfa.smtpAyarlari',''],
  ],
  'Güvenlik & Sistem Araçları' => [
    ['@admin','Tasima','box','','Taşıma ve Kurulum'],
    ['@admin','AiDoktor','heart','','AI Sistem Doktoru'],
    ['@admin','BaglantiKasasi','lock','','Bağlantı Kasası'],
  ],
];
?>
<div class="ay-sekmeler">
  <?php foreach ($ayGruplar as $ayGrupAd => $ayOgeler):
    $ayGoster = [];
    foreach ($ayOgeler as $o) {
      $izin = ($o[0] === '@admin') ? (bool) session('is_admin') : IsAllowedViewModule($o[0]);
      if ($izin) $ayGoster[] = $o;
    }
    if (!$ayGoster) continue; ?>
    <div class="ay-grup">
      <div class="ay-grup-baslik"><?=esc($ayGrupAd)?></div>
      <div class="ay-pills">
        <?php foreach ($ayGoster as $o): ?>
          <a href="<?=base_url('Ayarlar/'.$o[1])?>" class="<?=WebTitle($o[1])?'active':''?>">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><?=$ayIk[$o[2]]?></svg>
            <?=$o[3] !== '' ? lang($o[3]) : esc($o[4])?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
