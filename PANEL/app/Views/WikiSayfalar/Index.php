<?=view('Static/Header')?>
<?=view('WikiYonetimi/Stil')?>
<?php
  $groups = [];
  foreach ($pages as $id => $p) {
    $parts = explode(': ', $p[0], 2);
    $g = count($parts) === 2 ? $parts[0] : 'Diğer';
    $groups[$g][$id] = count($parts) === 2 ? $parts[1] : $parts[0];
  }
  $menuGroups = [];
  foreach ($menu as $arg => $label) {
    $parts = explode(': ', $label, 2);
    $g = count($parts) === 2 ? $parts[0] : 'Diğer';
    $menuGroups[$g][$arg] = count($parts) === 2 ? $parts[1] : $parts[0];
  }
  $selTitle = $sel ? $pages[$sel][0] : '';
?>
<div class="container-xl">
  <div class="wy-hero">
    <div>
      <h1>Wiki Sayfaları ve Menü</h1>
      <p>Wiki'deki yazı sayfalarını düzenleyin, menüdeki başlıkları açıp kapatın.</p>
    </div>
    <?=view('WikiYonetimi/Nav', ['aktif' => 'sayfa'])?>
  </div>

  <?php if ($msg !== ''): list($mt, $mm) = explode('|', $msg, 2) + ['', '']; ?>
    <div class="alert alert-<?=$mt === 'OK' ? 'success' : 'danger'?>"><?=esc($mm)?></div>
  <?php endif; ?>

  <div class="alert alert-success d-flex gap-2 align-items-center"><span style="font-size:1.3rem">📦</span><div><b>Yayınlanan yazı, afiş ve menü ayarı Otopack'e otomatik eklenir.</b> Elle yükleme yapmanız gerekmez; oyuncular oyunu Otopack ile açtıklarında kendiliğinden indirir.</div></div>

  <div class="row g-3">
    <div class="col-lg-3">
      <div class="card"><div class="card-body p-3">
        <div class="wy-title mb-2" style="font-size:1rem">Sayfa seçin</div>
        <?php foreach ($groups as $gname => $items): ?>
          <div class="wy-menu-grp mb-3"><h4><?=esc($gname)?></h4>
            <div class="d-flex flex-column gap-1">
              <?php foreach ($items as $id => $label): ?>
                <a class="btn btn-sm w-100 justify-content-start text-start <?=$sel === $id ? 'btn-primary' : 'btn-ghost-secondary'?>" href="<?=base_url('WikiSayfalar/Index?s=' . $id)?>">
                  <?=!empty($status[$id]) ? '● ' : '○ '?><?=esc($label)?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <div class="text-muted" style="font-size:.78rem">● yazısı girilmiş &nbsp; ○ henüz boş</div>
      </div></div>
    </div>

    <div class="col-lg-9">
      <div class="card mb-3">
        <div class="card-body">
        <?php if ($sel): ?>
          <form method="post" action="<?=base_url('WikiSayfalar/SayfaKaydet')?>" id="wsForm">
            <?=csrf_field()?>
            <input type="hidden" name="id" value="<?=$sel?>">
            <h3 class="wy-title"><?=esc($selTitle)?></h3>
            <p class="wy-help">Oyunda wiki'deki bu sayfada görünecek yazıyı düzenliyorsunuz. Boş bırakırsanız sayfa boş görünür.</p>

            <div class="wy-add" style="margin-top:0">
              <h4>🖼️ Sayfa afişi (üstteki başlık resmi)</h4>
              <?php if ($hasBanner): ?><img class="wy-ban mb-2" src="<?=base_url('WikiSayfalar/Afis?s=' . $sel)?>?t=<?=time()?>" alt="Afiş"><?php endif; ?>
              <input type="text" class="form-control" name="banner" maxlength="40" placeholder="Afişte yazacak başlık (örn: <?=esc($pages[$sel][0] === 'Sunucu Kuralları' ? 'Sunucu Kuralları' : explode(': ', $pages[$sel][0])[count(explode(': ', $pages[$sel][0])) - 1])?>)">
              <div class="text-muted mt-1" style="font-size:.8rem">Bir başlık yazarsanız kaydedince afiş bu yazıyla kendiliğinden üretilir. Boş bırakırsanız afiş değişmez.</div>
            </div>

            <div class="mt-3">
              <label class="form-label fw-bold">Sayfa yazısı</label>
              <div class="wy-tags">
                <span class="text-muted align-self-center" style="font-size:.8rem">Hızlı ekle:</span>
                <button type="button" class="btn btn-sm" data-ins="[color=ffd700;center_align]Başlık yazısı">Ortalı sarı başlık</button>
                <button type="button" class="btn btn-sm" data-ins="[font_size=16]Büyük yazı">Büyük yazı</button>
                <button type="button" class="btn btn-sm" data-ins="[color=ff5555]Kırmızı uyarı">Kırmızı yazı</button>
                <button type="button" class="btn btn-sm" data-ins="* Madde işareti ile satır">Madde</button>
                <button type="button" class="btn btn-sm" data-ins="[item=19;x=30;y=0]">Eşya ikonu</button>
                <button type="button" class="btn btn-sm" data-ins="[rendertarget=691;width=100;height=140]">Canavar modeli</button>
              </div>
              <textarea class="form-control" id="wsText" name="text" rows="16" style="font-family:Consolas,monospace"><?=esc($text)?></textarea>
              <details class="mt-2"><summary class="text-muted" style="cursor:pointer">Yazı nasıl yazılır? (yardım)</summary>
                <div class="mt-2" style="font-size:.88rem;line-height:1.7">
                  Her satır oyunda bir satırdır. Satırın başına köşeli parantez içinde ayar koyabilirsiniz:<br>
                  <span class="wy-code">[color=ffd700]</span> renk (altın) · <span class="wy-code">center_align</span> ortala · <span class="wy-code">[font_size=16]</span> yazı boyutu<br>
                  <span class="wy-code">[item=19;x=30;y=0]</span> eşya ikonu (19 = eşya numarası) · <span class="wy-code">[rendertarget=691;width=100;height=140]</span> canavar modeli<br>
                  Yazının içinde <span class="wy-code">I19</span> yazarsanız eşyanın adı, <span class="wy-code">M691</span> yazarsanız canavarın adı çıkar. <span class="wy-code">*</span> yıldız simgesi olur.
                </div>
              </details>
            </div>

            <div class="wy-bar" style="position:static;box-shadow:none;margin:16px 0 0">
              <div class="text-muted" style="font-size:.85rem">Kaydetmeden önce eski sürüm kendiliğinden yedeklenir.</div>
              <div class="d-flex gap-2 flex-wrap">
                <button class="btn" type="submit">💾 Sadece Kaydet</button>
                <button class="btn btn-primary" type="submit" name="yayinla" value="1">🚀 Kaydet ve Oyunculara Yayınla</button>
              </div>
            </div>
          </form>
          <?php if ($backups): ?>
            <hr>
            <form class="d-flex gap-2 flex-wrap align-items-center" method="post" action="<?=base_url('WikiSayfalar/GeriYukle')?>">
              <?=csrf_field()?>
              <input type="hidden" name="id" value="<?=$sel?>">
              <span class="fw-bold">🕘 Eski sürüme dön:</span>
              <select class="form-select w-auto" name="name">
                <?php foreach ($backups as $b): ?><option value="<?=esc($b)?>"><?=esc(preg_replace('/^\d+_(\d{4})(\d\d)(\d\d)_(\d\d)(\d\d)(\d\d)\.txt$/', '$3.$2.$1 $4:$5:$6', $b))?></option><?php endforeach; ?>
              </select>
              <button class="btn" type="submit">Editöre yükle</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <div class="wy-empty">👈 Düzenlemek için soldan bir sayfa seçin.</div>
        <?php endif; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <h3 class="wy-title">Wiki menüsü</h3>
          <p class="wy-help">Açık olanlar oyuncuya görünür. Kapattığınız başlık wiki menüsünden kalkar. Bir grubun hepsi kapanırsa üst başlık da kalkar.</p>
          <form method="post" action="<?=base_url('WikiSayfalar/MenuKaydet')?>">
            <?=csrf_field()?>
            <?php foreach ($menuGroups as $gname => $items): ?>
              <div class="wy-menu-grp">
                <h4><?=esc($gname)?></h4>
                <div class="wy-menu-grid">
                  <?php foreach ($items as $arg => $label): $on = !in_array($arg, $hidden, true); ?>
                    <label class="wy-sw <?=$on ? '' : 'off'?>">
                      <span class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" name="goster[]" value="<?=esc($arg)?>" <?=$on ? 'checked' : ''?> onchange="this.closest('.wy-sw').classList.toggle('off', !this.checked)"></span>
                      <span><?=esc($label)?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
            <div class="wy-bar" style="position:static;box-shadow:none;margin:8px 0 0">
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm" onclick="document.querySelectorAll('[name=&quot;goster[]&quot;]').forEach(function(c){c.checked=true;c.dispatchEvent(new Event('change'))})">Hepsini aç</button>
                <button type="button" class="btn btn-sm" onclick="document.querySelectorAll('[name=&quot;goster[]&quot;]').forEach(function(c){c.checked=false;c.dispatchEvent(new Event('change'))})">Hepsini kapat</button>
              </div>
              <div class="d-flex gap-2 flex-wrap">
                <button class="btn" type="submit">💾 Sadece Kaydet</button>
                <button class="btn btn-primary" type="submit" name="yayinla" value="1">🚀 Kaydet ve Oyunculara Yayınla</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  (function(){
    var ta = document.getElementById('wsText');
    if (!ta) return;
    Array.prototype.forEach.call(document.querySelectorAll('[data-ins]'), function(b){
      b.addEventListener('click', function(){
        var t = b.getAttribute('data-ins');
        var v = ta.value;
        if (v && v.charAt(v.length - 1) !== '\n') v += '\n';
        ta.value = v + t + '\n';
        ta.focus(); ta.scrollTop = ta.scrollHeight;
      });
    });
  })();
</script>
<?=view('Static/Footer')?>
