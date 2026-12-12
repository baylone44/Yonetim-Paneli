<?=view('Static/Header')?>
<link rel="stylesheet" href="<?=base_url('assets/css/sistem-kontrol.css')?>?v=1">
<?php
  $ikonHarita = [
    'sm_depo' => 'depo', 'sm_efsun' => 'efsun_botu', 'sm_biyolog' => 'biyolog',
    'sm_guvenlik' => 'guvenlik_sistemi', 'stonesell' => 'taslari_sat', 'sm_zindan' => 'zindan_takip',
    'sm_kenv' => 'k_envanteri', 'sm_poly' => 'donusum_iptali', 'market_block' => 'uzak_npc',
    'sm_bpass' => 'battlepass', 'sm_toplu' => 'toplu_islem',
    'sm_antiexp' => 'anti_exp', 'sm_otoav' => 'otomatik_av', 'sm_otobagir' => 'otomatik_bagirma', 'sm_balik' => 'balik_botu',
    'enable_opportunity' => 'firsat_yakala', 'deal_or_no_deal' => 'var_misin_yok_musun', 'whell_event' => 'cark',
  ];
  $toplam = 0; $aktif = 0; $kapali = 0;
  foreach ($groups as $g) {
    foreach ($g['items'] as $f => $it) {
      $toplam++;
      if (isset($state[$f])) { if ($state[$f]['open']) { $aktif++; } else { $kapali++; } }
    }
  }
?>
<div class="container-xl sk">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Sistemler</div>
        <h1 class="page-title">Sistem Aç / Kapa</h1>
      </div>
      <div class="col-auto">
        <button type="button" class="btn btn-primary" id="skApply" disabled>Sunucuya Gönder</button>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'sistem_kontrol',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyundaki sistemleri, zindan girişlerini ve Hızlı Menü kutularını reboot atmadan açıp kapatın.',
  'nkAdimlar' => ['**Oyun İçi Sistemler** grubundan Fırsatı Yakala, Var mısın Yok musun? ve Çark butonlarını ayrı ayrı açıp kapatabilirsiniz; kapatılan sistemin minimap yanındaki butonu oyunda anında gizlenir, kalan butonlar boşluk kalmadan yeniden dizilir.', 'İstediğiniz sistemin **anahtarını** açın veya kapatın; değişen kartlar turuncu çerçeveyle işaretlenir.', '**Sunucuya Gönder** düğmesine basın; değişiklikler canlı oyuna anında uygulanır.', '**Hızlı Menü (Tümü)** ana anahtarı kapatılırsa envanter yanındaki Hızlı Menü butonu ve F5 devre dışı kalır; tek tek kutuları da kapatabilirsiniz. Kapatılan sistemin kutusu anında gizlenir, kalanlar 2 sütunda boşluksuz yeniden dizilir.', '**Oyun İçi Balık Botu** anahtarı kapatılırsa Hızlı Menü Balık Botu kutusu oyuncularda anında gizlenir, açık olan bot durdurulur ve diğer kutular boşluksuz yeniden dizilir. Açıkken oyuncular kutuya tıklayıp botu kullanabilir (olta kuşanıp envanterinde Solucan/Hamur bulundurması yeterlidir).', '**Anti-EXP (EXP Kilidi Butonu)** anahtarı kapatılırsa oyun içi görev çubuğunda (EXP küresinin sağındaki) Tecrübe Yüzüğü butonu oyuncularda anında gizlenir ve EXP kilidi devre dışı kalır; açıkken oyuncu butona tıklayarak EXP kazanımını açıp kapatabilir (reboot gerekmez).', '**Render Target (Item Önizleme)** kapatılırsa eşya üstüne gelince çıkan 3D model kutusu, **Kostüm Gizleme** kapatılırsa kostüm penceresindeki Gizle düğmeleri oyuncularda anında kalkar (reboot gerekmez).'],
  'nkIpucu'   => 'Hızlı Menü, Render Target ve Kostüm Gizleme sistemlerinin anlık çalışması için sunucuda güncel game dosyası ve istemcide güncel pack gerekir.',
])?>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?=esc($error)?></div>
  <?php endif; ?>

  <input type="hidden" id="skCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">

  <div class="sk-top">
    <span class="sk-pill">Toplam <b id="skCntAll"><?=$toplam?></b></span>
    <span class="sk-pill ok">Aktif <b id="skCntOn"><?=$aktif?></b></span>
    <span class="sk-pill bad">Kapalı <b id="skCntOff"><?=$kapali?></b></span>
  </div>

  <div class="sk-tools d-print-none">
    <input type="search" class="sk-search" id="skSearch" placeholder="Sistem Ara..." autocomplete="off">
    <div class="sk-tabs" id="skTabs">
      <button type="button" class="sk-tab on" data-f="all">Tümü</button>
      <button type="button" class="sk-tab" data-f="on">Aktifler</button>
      <button type="button" class="sk-tab" data-f="off">Kapalılar</button>
    </div>
    <div class="sk-apply-wrap"><span class="sk-pending" id="skPending"></span></div>
  </div>

  <?php foreach ($groups as $group): ?>
    <section class="sk-cat">
      <h3 class="sk-cat-h"><?=esc($group['title'])?> <small>(<?=count($group['items'])?>)</small></h3>
      <div class="sk-grid">
        <?php foreach ($group['items'] as $flag => $item): ?>
          <?php
            $ikon = $ikonHarita[$flag] ?? '';
            $known = isset($state[$flag]);
            $open = $known && $state[$flag]['open'];
          ?>
          <div class="sk-card" data-flag="<?=esc($flag)?>" data-open="<?=$open ? '1' : '0'?>" data-orig="<?=$open ? '1' : '0'?>" data-known="<?=$known ? '1' : '0'?>" data-name="<?=esc(mb_strtolower($item[1] . ' ' . $item[2]))?>">
            <div class="sk-ico">
              <?php if ($ikon !== ''): ?>
                <img src="<?=base_url('assets/img/sistem_ikonlari/' . $ikon . '.png')?>" width="32" height="32" alt="">
              <?php else: ?>
                <span>⚙</span>
              <?php endif; ?>
            </div>
            <div class="sk-info">
              <div class="sk-name"><?=esc($item[1])?></div>
              <?php if ($item[2] !== ''): ?><div class="sk-desc"><?=esc($item[2])?></div><?php endif; ?>
              <span class="sk-badge <?=!$known ? 'unk' : ($open ? 'on' : 'off')?>"><?=!$known ? 'Bilinmiyor' : ($open ? 'Açık' : 'Kapalı')?></span>
            </div>
            <button type="button" class="sk-sw <?=$open ? 'on' : ''?>" role="switch" aria-checked="<?=$open ? 'true' : 'false'?>" aria-label="<?=esc($item[1])?>" <?=$known ? '' : 'disabled'?>></button>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
  <div class="sk-empty" id="skEmpty">Eşleşen sistem bulunamadı.</div>
</div>

<script>
(function(){
  var url = <?=json_encode(base_url('SistemKontrol/Degistir'))?>;
  var busy = false, filt = 'all';
  var cards = [].slice.call(document.querySelectorAll('.sk-card'));
  var apply = document.getElementById('skApply');

  function notify(icon, msg){
    if (window.Swal) {
      Swal.fire({ icon: icon, title: msg, timer: icon === 'success' ? 1800 : undefined, showConfirmButton: icon !== 'success' });
      return;
    }
    alert(msg);
  }

  function paintCard(c, open, known){
    var sw = c.querySelector('.sk-sw'), b = c.querySelector('.sk-badge');
    c.setAttribute('data-open', open ? '1' : '0');
    sw.className = 'sk-sw' + (open ? ' on' : '');
    sw.setAttribute('aria-checked', open ? 'true' : 'false');
    if (known !== false) {
      b.className = 'sk-badge ' + (open ? 'on' : 'off');
      b.textContent = open ? 'Açık' : 'Kapalı';
    }
  }

  function refresh(){
    var on = 0, off = 0, chg = 0, shown = 0, q = document.getElementById('skSearch').value.toLowerCase().trim();
    cards.forEach(function(c){
      var known = c.getAttribute('data-known') === '1', open = c.getAttribute('data-orig') === '1';
      if (known) { if (open) on++; else off++; }
      var changed = c.getAttribute('data-open') !== c.getAttribute('data-orig');
      if (changed) chg++;
      c.classList.toggle('changed', changed);
      var ok = (filt === 'all' || (filt === 'on' && known && open) || (filt === 'off' && known && !open))
            && (q === '' || c.getAttribute('data-name').indexOf(q) !== -1);
      c.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    document.getElementById('skCntOn').textContent = on;
    document.getElementById('skCntOff').textContent = off;
    document.querySelectorAll('.sk-cat').forEach(function(s){
      s.style.display = s.querySelector('.sk-card:not([style*="none"])') ? '' : 'none';
    });
    document.getElementById('skEmpty').style.display = shown ? 'none' : 'block';
    var pe = document.getElementById('skPending');
    pe.textContent = chg ? chg + ' değişiklik bekliyor' : '';
    pe.style.display = chg ? 'inline-flex' : 'none';
    apply.disabled = busy || !chg;
  }

  cards.forEach(function(c){
    c.querySelector('.sk-sw').addEventListener('click', function(){
      if (busy) return;
      paintCard(c, c.getAttribute('data-open') !== '1', false);
      refresh();
    });
  });
  document.getElementById('skSearch').addEventListener('input', refresh);
  document.getElementById('skTabs').addEventListener('click', function(e){
    var t = e.target.closest('.sk-tab'); if (!t) return;
    filt = t.getAttribute('data-f');
    document.querySelectorAll('.sk-tab').forEach(function(x){ x.classList.toggle('on', x === t); });
    refresh();
  });

  function send(flag, open){
    var csrf = document.getElementById('skCsrf');
    var fd = new FormData();
    fd.set('flag', flag);
    fd.set('open', open);
    fd.set(csrf.name, csrf.value);
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function(r){ return r.json(); });
  }

  apply.addEventListener('click', function(){
    if (busy) return;
    var todo = cards.filter(function(c){ return c.getAttribute('data-open') !== c.getAttribute('data-orig'); });
    if (!todo.length) return;
    busy = true; apply.disabled = true; apply.textContent = 'Gönderiliyor...';
    var last = null, fail = null, warn = false;
    todo.reduce(function(p, c){
      return p.then(function(){
        if (fail) return;
        return send(c.getAttribute('data-flag'), c.getAttribute('data-open')).then(function(j){
          if (j.state) last = j.state;
          if (!j.ok) { fail = j.msg; return; }
          if (!j.confirmed) warn = true;
          c.setAttribute('data-orig', c.getAttribute('data-open'));
        });
      });
    }, Promise.resolve()).catch(function(){
      fail = 'Yanıt alınamadı. Oturum veya güvenlik anahtarı süresi dolmuş olabilir; sayfayı yenileyin.';
    }).then(function(){
      if (last) {
        cards.forEach(function(c){
          var s = last[c.getAttribute('data-flag')];
          if (s) { paintCard(c, s.open); c.setAttribute('data-orig', s.open ? '1' : '0'); }
        });
      }
      busy = false; apply.textContent = 'Sunucuya Gönder';
      refresh();
      if (fail) notify('error', fail);
      else notify(warn ? 'warning' : 'success', warn ? 'Komut gönderildi; durum henüz doğrulanamadı.' : 'Değişiklikler canlı oyuna uygulandı.');
    });
  });

  refresh();
})();
</script>
<?=view('Static/Footer')?>
