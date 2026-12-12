<?php
/**
 * Ortak "Nasil Kullanilir?" bilgilendirme seridi (acilir/kapanir, durumu tarayicida hatirlanir).
 * Kullanim (sayfanin ustunde, page-header'dan sonra):
 *   <?=view('partials/nasil_kullanilir', [
 *     'nkKey'     => 'otopack',                 // benzersiz anahtar (kapali/acik durumu icin)
 *     'nkOzet'    => 'Bu sayfa ne ise yarar (tek cumle)',
 *     'nkAdimlar' => ['1. adim', '2. adim', ...],   // **kalin** desteklenir
 *     'nkIpucu'   => 'Istege bagli kisa ipucu / uyari',
 *   ])?>
 */
$nkKey     = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($nkKey ?? 'sayfa'));
$nkOzet    = (string) ($nkOzet ?? '');
$nkAdimlar = (array) ($nkAdimlar ?? []);
$nkIpucu   = (string) ($nkIpucu ?? '');
$nkDurum   = (string) ($nkDurum ?? '');   // anlik | reboot (rozet)
$nkBicim   = function ($t) { return preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', esc((string) $t)); };
?>
<?php if (empty($GLOBALS['__nk_css'])): $GLOBALS['__nk_css'] = true; ?>
<style>
  .nk-box{border:1px solid #b9d7ea;border-left:4px solid #206bc4;background:#eef6fb;border-radius:10px;margin-bottom:1rem;color:#1d2b3a}
  .nk-head{display:flex;align-items:center;gap:.6rem;width:100%;padding:.6rem .9rem;background:none;border:0;text-align:left;color:inherit;cursor:pointer;font:inherit}
  .nk-head .nk-ic{flex:0 0 auto;width:22px;height:22px;border-radius:50%;background:#206bc4;color:#fff;font-weight:700;font-size:.8rem;display:inline-flex;align-items:center;justify-content:center}
  .nk-head .nk-t{font-weight:600}
  .nk-head .nk-s{flex:1 1 auto;color:#4a5b6c;font-size:.88rem;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .nk-head .nk-ch{flex:0 0 auto;transition:transform .15s;opacity:.7}
  .nk-box.nk-acik .nk-ch{transform:rotate(180deg)}
  .nk-body{display:none;padding:0 .9rem .8rem 2.9rem;font-size:.9rem}
  .nk-box.nk-acik .nk-body{display:block}
  .nk-box.nk-acik .nk-s{white-space:normal}
  .nk-body ol{margin:.2rem 0 .4rem;padding-left:1.1rem}
  .nk-body li{margin:.15rem 0}
  .nk-body .nk-ip{margin-top:.4rem;padding:.4rem .6rem;border-radius:8px;background:rgba(32,107,196,.09);font-size:.85rem}
  body.theme-dark .nk-box{background:#0f1722;border-color:#1f2a37;border-left-color:#22d3ee;color:#e6edf3}
  body.theme-dark .nk-head .nk-ic{background:#22d3ee;color:#06202a}
  body.theme-dark .nk-head .nk-s{color:#98a6b8}
  body.theme-dark .nk-body .nk-ip{background:rgba(34,211,238,.10)}
  .nk-rozet{flex:0 0 auto;font-size:.72rem;font-weight:700;padding:.15rem .55rem;border-radius:999px;border:1px solid;white-space:nowrap}
  .nk-rozet.nk-anlik{background:#e6f6ec;color:#166534;border-color:#86d3a3}
  .nk-rozet.nk-reboot{background:#fff1e0;color:#9a4a00;border-color:#f0b36b}
  body.theme-dark .nk-rozet.nk-anlik{background:rgba(34,197,94,.14);color:#6ee7a0;border-color:rgba(34,197,94,.4)}
  body.theme-dark .nk-rozet.nk-reboot{background:rgba(245,158,11,.14);color:#fbbf6a;border-color:rgba(245,158,11,.4)}
  @media (max-width:640px){.nk-body{padding-left:.9rem}.nk-head .nk-s{display:none}}
</style>
<script>
(function(){
  document.addEventListener('click',function(e){
    var b=e.target.closest&&e.target.closest('.nk-head'); if(!b) return;
    var box=b.parentNode, ac=box.classList.toggle('nk-acik');
    b.setAttribute('aria-expanded',ac?'true':'false');
    try{localStorage.setItem('nk_'+box.getAttribute('data-nk'),ac?'1':'0');}catch(x){}
  });
  document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.nk-box').forEach(function(box){
      var v=null; try{v=localStorage.getItem('nk_'+box.getAttribute('data-nk'));}catch(x){}
      if(v===null?box.hasAttribute('data-nk-ilk'):v==='1'){box.classList.add('nk-acik');box.querySelector('.nk-head').setAttribute('aria-expanded','true');}
    });
  });
})();
</script>
<?php endif; ?>
<div class="nk-box d-print-none" data-nk="<?=$nkKey?>" data-nk-ilk="1">
  <button type="button" class="nk-head" aria-expanded="false">
    <span class="nk-ic">?</span>
    <span class="nk-t">Nasıl Kullanılır?</span>
    <span class="nk-s"><?=esc($nkOzet)?></span>
    <?php if ($nkDurum === 'anlik'): ?><span class="nk-rozet nk-anlik"><?=esc($nkAnlikYazi ?? 'Anlık Çalışır (Rebootsuz)')?></span><?php elseif ($nkDurum === 'reboot'): ?><span class="nk-rozet nk-reboot">Reboot Gerekir</span><?php endif; ?>
    <svg class="nk-ch" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
  </button>
  <div class="nk-body">
    <?php if ($nkAdimlar): ?>
      <ol>
        <?php foreach ($nkAdimlar as $a): ?><li><?=$nkBicim($a)?></li><?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <?php if ($nkIpucu !== ''): ?><div class="nk-ip">💡 <?=$nkBicim($nkIpucu)?></div><?php endif; ?>
  </div>
</div>
