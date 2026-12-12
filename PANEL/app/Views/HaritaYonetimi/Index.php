<?=view('Static/Header')?>
<?php $ver = function ($rel) { return is_file(FCPATH . $rel) ? filemtime(FCPATH . $rel) : 1; }; ?>
<link rel="stylesheet" href="<?=base_url('assets/css/harita.css')?>?v=<?=$ver('assets/css/harita.css')?>">

<div class="container-fluid hy" id="hyRoot"
     data-list="<?=base_url('HaritaYonetimi/Liste')?>"
     data-map="<?=base_url('HaritaYonetimi/Harita')?>"
     data-search="<?=base_url('HaritaYonetimi/Ara')?>"
     data-add="<?=base_url('HaritaYonetimi/Ekle')?>"
     data-delete="<?=base_url('HaritaYonetimi/Sil')?>"
     data-status="<?=base_url('HaritaYonetimi/Durum')?>"
     data-restart="<?=base_url('HaritaYonetimi/YenidenBaslat')?>"
     data-update="<?=base_url('HaritaYonetimi/Guncelle')?>"
     data-bulk="<?=base_url('HaritaYonetimi/Toplu')?>"
     data-copy="<?=base_url('HaritaYonetimi/Kopyala')?>"
     data-undo="<?=base_url('HaritaYonetimi/GeriAl')?>"
     data-walk="<?=base_url('HaritaYonetimi/Yurunebilir')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>">

  <div class="page-header d-print-none mb-3">
    <div class="page-pretitle">Sistemler</div>
    <h1 class="page-title">Harita Yönetimi</h1>
    <div class="hy-sub">Oyunun okuduğu <code>regen.txt</code>, <code>stone.txt</code>, <code>boss.txt</code> ve <code>npc.txt</code> dosyaları. Haritaya tıklayıp ekleyin, bir noktaya tıklayıp silin.</div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'harita',
  'nkDurum'   => 'reboot',
  'nkOzet'    => 'Harita regen, boss, taş ve NPC kayıtlarını düzenleyin.',
  'nkAdimlar' => ['Haritayı seçip kaydı ekleyin/silin.', 'Değişiklik ilgili core yeniden başlayınca oyuna yansır.'],
  'nkIpucu'   => 'Core’u yeniden başlatmak o kanaldaki oyuncuları düşürür; uygun saatte yapın.',
])?>

  <div class="alert alert-danger d-none" id="hyError" role="alert"></div>
  <div class="alert alert-warning d-none hy-pending" id="hyPending" role="status"></div>
  <div class="alert alert-warning d-none hy-dupbox" id="hyDup" role="status"></div>

  <div class="hy-layout">
    <!-- harita listesi -->
    <aside class="hy-card hy-maps">
      <div class="hy-card-head">
        <input type="search" class="form-control" id="hyMapQ" placeholder="Harita adı veya numarası" autocomplete="off" aria-label="Harita ara">
        <label class="form-check form-switch mb-0 mt-2">
          <input type="checkbox" class="form-check-input" id="hyOnlyActive" checked>
          <span class="form-check-label">Yalnızca aktif haritalar</span>
        </label>
        <div class="hy-muted mt-1" id="hyMapCount">Yükleniyor...</div>
      </div>
      <div class="hy-map-list" id="hyMapList"></div>
    </aside>

    <!-- harita -->
    <section class="hy-card hy-main">
      <div class="hy-toolbar">
        <div class="hy-title">
          <strong id="hyName">Harita seçin</strong>
          <span class="hy-muted" id="hyMeta"></span>
        </div>
        <div class="hy-layers" role="group" aria-label="Katmanlar">
          <label class="hy-layer"><input type="checkbox" data-layer="regen" checked><i class="hy-dot hy-regen"></i>Mob <b data-count="regen">0</b></label>
          <label class="hy-layer"><input type="checkbox" data-layer="stone" checked><i class="hy-dot hy-stone"></i>Metin <b data-count="stone">0</b></label>
          <label class="hy-layer"><input type="checkbox" data-layer="boss" checked><i class="hy-dot hy-boss"></i>Boss <b data-count="boss">0</b></label>
          <label class="hy-layer"><input type="checkbox" data-layer="npc" checked><i class="hy-dot hy-npc"></i>NPC <b data-count="npc">0</b></label>
          <label class="hy-layer" title="Slot yoğunluğu ısı haritası"><input type="checkbox" id="hyHeat"><i class="hy-dot hy-heat"></i>Yoğunluk</label>
        </div>
        <div class="hy-zoom">
          <button type="button" class="btn btn-outline-secondary btn-sm" id="hyZoomOut" aria-label="Uzaklaştır">&minus;</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="hyZoomIn" aria-label="Yakınlaştır">+</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="hyFit">Sığdır</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="hyReload" disabled>Yenile</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="hyAreaBtn" title="Haritada sürükleyerek bölge seçin (toplu dağıtım ve kopyalama için)">Alan seç</button>
          <button type="button" class="btn btn-outline-warning btn-sm" id="hyUndo" disabled>Son Değişikliği Geri Al</button>
        </div>
      </div>
      <div class="hy-stage" id="hyStage">
        <canvas id="hyCanvas" aria-label="Harita"></canvas>
        <div class="hy-readout" id="hyReadout">X: <b>—</b> &nbsp; Y: <b>—</b></div>
        <div class="hy-tip d-none" id="hyTip"></div>
        <div class="hy-overlay" id="hyOverlay">Soldaki listeden bir harita seçin.</div>
      </div>
      <div class="hy-help">Sürükle: kaydır &middot; Tekerlek: yakınlaştır &middot; Tıkla: koordinatı sabitle veya noktayı seç &middot; <span id="hyHeatInfo"></span></div>
      <details class="hy-legend">
        <summary>Simge rehberi: haritadaki işaretler ne demek?</summary>
        <div class="hy-legend-grid">
          <div><i class="hy-dot hy-regen"></i><span><b>Mavi daire</b> — mob (tekli). Doğma noktası.</span></div>
          <div><i class="hy-dot hy-regen hy-grp"></i><span><b>Ortası beyaz daire</b> — grup mob (<code>g</code>) veya grup kümesi (<code>r</code>). Birden fazla yaratık birlikte doğar.</span></div>
          <div><i class="hy-dot hy-stone"></i><span><b>Kırmızı eşkenar dörtgen</b> — metin taşı.</span></div>
          <div><i class="hy-dot hy-boss"></i><span><b>Sarı yıldız</b> — boss.</span></div>
          <div><i class="hy-dot hy-npc"></i><span><b>Mor kare</b> — sabit NPC. Yanındaki ok, baktığı yönü gösterir (yukarısı kuzey).</span></div>
          <div><i class="hy-sw hy-sw-ex"></i><span><b>Gri dikdörtgen</b> — doğma yasağı alanı (<code>e</code>): burada hiçbir şey doğmaz.</span></div>
          <div><i class="hy-sw hy-sw-area"></i><span><b>Dikdörtgen çerçeve</b> — seçili kaydın doğma yarıçapı. Yaratık bu alanın içinde rastgele bir yerde doğar. “Sabit Konum”da çerçeve yoktur.</span></div>
          <div><i class="hy-sw hy-sw-ring"></i><span><b>Beyaz halka</b> — üzerine geldiğiniz veya seçtiğiniz kayıt.</span></div>
          <div><i class="hy-sw hy-sw-dup"></i><span><b>Turuncu kesikli halka</b> — üst üste binen kayıt (aynı yaratık aynı noktada). Oyunda yığılırlar.</span></div>
          <div><i class="hy-sw hy-sw-cross"></i><span><b>Cyan artı ve cyan kutu</b> — tıkladığınız koordinat ve yeni kaydın doğacağı alan.</span></div>
          <div><i class="hy-sw hy-sw-pre"></i><span><b>Cyan noktalar</b> — toplu dağıtım önizlemesi (henüz yazılmadı).</span></div>
          <div><i class="hy-sw hy-sw-new"></i><span><b>Yeşil nokta ve kesikli çizgi</b> — düzenlerken kaydın taşınacağı yeni konum.</span></div>
          <div><i class="hy-sw hy-sw-sel"></i><span><b>Sarı kesikli dikdörtgen</b> — “Alan seç” ile işaretlenen bölge (toplu dağıtım ve kopyalama için).</span></div>
          <div><i class="hy-dot hy-heat"></i><span><b>Yoğunluk katmanı</b> — mavi az, yeşil orta, sarı çok, kırmızı en yoğun slot. Toplam slot = kayıtlardaki adetlerin toplamı.</span></div>
        </div>
      </details>
    </section>

    <!-- islemler -->
    <aside class="hy-side">
      <div class="hy-card">
        <div class="hy-card-head"><strong>Seçili koordinat</strong></div>
        <div class="hy-body">
          <div class="hy-coords">
            <label>X<input type="number" class="form-control" id="hyX" min="1" placeholder="—"></label>
            <label>Y<input type="number" class="form-control" id="hyY" min="1" placeholder="—"></label>
          </div>
          <div class="hy-muted mt-2" id="hyWorld">Haritaya tıklayın.</div>
          <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="hyCopy" disabled>X Y kopyala</button>
        </div>
      </div>

      <div class="hy-card d-none" id="hyNearCard">
        <div class="hy-card-head"><strong>Bu noktadaki kayıtlar</strong></div>
        <div class="hy-near" id="hyNear"></div>
      </div>

      <div class="hy-card d-none" id="hyEditCard">
        <div class="hy-card-head"><strong>Kaydı düzenle / taşı</strong><div class="hy-muted" id="hyEditName"></div></div>
        <div class="hy-body">
          <div class="hy-coords">
            <label>X<input type="number" class="form-control" id="hyEdX" min="1"></label>
            <label>Y<input type="number" class="form-control" id="hyEdY" min="1"></label>
          </div>
          <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="hyEdPin">Haritada seçili noktayı al (taşı)</button>
          <div id="hyEdMob">
            <div class="hy-grid">
              <label>Doğma süresi<input type="number" class="form-control" id="hyEdTime" min="1"></label>
              <label>Birim<select class="form-select" id="hyEdUnit"><option value="s">saniye</option><option value="m">dakika</option></select></label>
              <label>Adet<input type="number" class="form-control" id="hyEdCount" min="1" max="100"></label>
              <label>Bakış yönü<select class="form-select" id="hyEdDirMob"><option value="0">Rastgele</option><?php foreach ([1=>'Güney',2=>'Güneydoğu',3=>'Doğu',4=>'Kuzeydoğu',5=>'Kuzey',6=>'Kuzeybatı',7=>'Batı',8=>'Güneybatı'] as $k => $v): ?><option value="<?=$k?>"><?=$v?></option><?php endforeach; ?></select></label>
              <label>Yarıçap X<input type="number" class="form-control" id="hyEdRx" min="0" max="500"></label>
              <label>Yarıçap Y<input type="number" class="form-control" id="hyEdRy" min="0" max="500"></label>
            </div>
            <label class="form-check mt-2 hy-fixed"><input type="checkbox" class="form-check-input" id="hyEdFixed"><span class="form-check-label">Sabit Konum (yarıçap 0, tam noktada doğar)</span></label>
          </div>
          <div class="d-none" id="hyEdDirBox">
            <label class="hy-label" for="hyEdDir">NPC bakış yönü</label>
            <select class="form-select" id="hyEdDir"><?php foreach ([1=>'Güney',2=>'Güneydoğu',3=>'Doğu',4=>'Kuzeydoğu',5=>'Kuzey',6=>'Kuzeybatı',7=>'Batı',8=>'Güneybatı'] as $k => $v): ?><option value="<?=$k?>"><?=$v?></option><?php endforeach; ?></select>
          </div>
          <div class="d-flex gap-2 mt-3">
            <button type="button" class="btn btn-primary flex-fill" id="hyEdSave">Değişikliği kaydet</button>
            <button type="button" class="btn btn-outline-secondary" id="hyEdCancel">Vazgeç</button>
          </div>
          <div class="hy-muted mt-1">Yeni konum için haritaya tıklayıp “seçili noktayı al”a basın veya X/Y yazın. Dosyanın yedeği alınır.</div>
        </div>
      </div>

      <form class="hy-card" id="hyForm" autocomplete="off">
        <div class="hy-card-head"><strong>Yeni kayıt ekle</strong></div>
        <div class="hy-body">
          <div class="hy-kinds" role="group" aria-label="Tür">
            <input type="radio" class="btn-check" name="hyKind" id="hyKindMob" value="mob" checked>
            <label class="btn btn-outline-secondary btn-sm" for="hyKindMob">Tekli Mob (m)</label>
            <input type="radio" class="btn-check" name="hyKind" id="hyKindGroup" value="group">
            <label class="btn btn-outline-secondary btn-sm" for="hyKindGroup">Grup Mob (g)</label>
            <input type="radio" class="btn-check" name="hyKind" id="hyKindSet" value="groupset">
            <label class="btn btn-outline-secondary btn-sm" for="hyKindSet">Grup Kümesi (r)</label>
            <input type="radio" class="btn-check" name="hyKind" id="hyKindMetin" value="metin">
            <label class="btn btn-outline-secondary btn-sm" for="hyKindMetin">Metin Taşı</label>
            <input type="radio" class="btn-check" name="hyKind" id="hyKindBoss" value="boss">
            <label class="btn btn-outline-secondary btn-sm" for="hyKindBoss">Boss</label>
            <input type="radio" class="btn-check" name="hyKind" id="hyKindNpc" value="npc">
            <label class="btn btn-outline-secondary btn-sm" for="hyKindNpc">NPC (npc.txt)</label>
          </div>
          <div class="hy-muted mt-1" id="hyFileHint">regen.txt dosyasına yazılır.</div>

          <label class="hy-label" for="hyMobQ" id="hyMobQLabel">Ad veya vnum</label>
          <input type="search" class="form-control" id="hyMobQ" placeholder="Aramak için yazın">
          <div class="hy-results d-none" id="hyResults"></div>
          <div class="hy-chosen d-none" id="hyChosen"></div>

          <div class="d-none" id="hyDirBox">
            <span class="hy-label">Bakış yönü (zorunlu)</span>
            <div class="hy-compass" role="radiogroup" aria-label="Bakış yönü">
<?php foreach ([[6, '↖', 'Kuzeybatı'], [5, '↑', 'Kuzey'], [4, '↗', 'Kuzeydoğu'], [7, '←', 'Batı'], null,
                [3, '→', 'Doğu'], [8, '↙', 'Güneybatı'], [1, '↓', 'Güney'], [2, '↘', 'Güneydoğu']] as $dir): ?>
<?php if ($dir === null): ?>
              <span class="hy-compass-mid" aria-hidden="true">K<br>▲</span>
<?php else: ?>
              <input type="radio" class="btn-check" name="hyDir" id="hyDir<?=$dir[0]?>" value="<?=$dir[0]?>">
              <label class="btn btn-outline-secondary btn-sm" for="hyDir<?=$dir[0]?>"><b><?=$dir[1]?> <?=$dir[0]?></b><small><?=$dir[2]?></small></label>
<?php endif; ?>
<?php endforeach; ?>
            </div>
            <div class="hy-muted mt-1">Harita üzerinde yukarısı kuzeydir. NPC tek adet, 1 dakika yeniden doğma süresiyle yazılır.</div>
          </div>

          <div class="hy-grid" id="hySpawnBox">
            <label>Doğma süresi<input type="number" class="form-control" id="hyTime" min="1" value="60" required></label>
            <label>Birim
              <select class="form-select" id="hyUnit">
                <option value="s">saniye</option>
                <option value="m">dakika</option>
              </select>
            </label>
            <label>Adet<input type="number" class="form-control" id="hyCount" min="1" max="100" value="1" required></label>
            <span></span>
            <label>Yarıçap X<input type="number" class="form-control" id="hyRx" min="0" max="500" value="5" required></label>
            <label>Yarıçap Y<input type="number" class="form-control" id="hyRy" min="0" max="500" value="5" required></label>
            <label class="form-check hy-fixed"><input type="checkbox" class="form-check-input" id="hyFixed"><span class="form-check-label">Sabit Konum (Rastgele Gezmesin): yarıçap 0, tam seçili noktada doğar</span></label>
          </div>
          <button type="submit" class="btn btn-primary w-100 mt-3" id="hySave" disabled>Kaydet</button>
          <div class="hy-muted mt-1" id="hySaveHint">Harita, koordinat ve yaratık seçin.</div>
        </div>
      </form>

      <div class="hy-card" id="hyTools">
        <div class="hy-card-head"><strong>Toplu dağıtım ve kopyalama</strong></div>
        <div class="hy-body">
          <div class="hy-muted" id="hyAreaInfo"></div>
          <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="hyAreaClear" disabled>Alanı temizle</button>

          <span class="hy-label">Toplu dağıtım (seçili alana rastgele)</span>
          <div class="hy-muted">Tür, yaratık, süre, adet ve yarıçap “Yeni kayıt ekle” bölümünden alınır.</div>
          <div class="hy-grid">
            <label>Nokta sayısı<input type="number" class="form-control" id="hyBulkN" min="1" max="200" value="10"></label>
            <label>Asgari aralık<input type="number" class="form-control" id="hyBulkGap" min="0" max="1000" value="8"></label>
          </div>
          <label class="form-check mt-2 hy-fixed"><input type="checkbox" class="form-check-input" id="hyBulkWalk" checked><span class="form-check-label">Yalnızca yürünebilir noktalar</span></label>
          <div class="d-flex gap-2 mt-2">
            <button type="button" class="btn btn-outline-primary btn-sm flex-fill" id="hyBulkPreview">Önizle</button>
            <button type="button" class="btn btn-primary btn-sm flex-fill" id="hyBulkApply" disabled>Uygula</button>
          </div>
          <div class="hy-muted mt-1" id="hyBulkInfo"></div>

          <span class="hy-label">Başka haritaya kopyala</span>
          <select class="form-select" id="hyCopyDst" aria-label="Hedef harita"></select>
          <div class="hy-kinds mt-2">
            <?php foreach (['regen' => 'Mob', 'stone' => 'Metin', 'boss' => 'Boss', 'npc' => 'NPC'] as $k => $v): ?>
            <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="hyCopyFile" value="<?=$k?>" <?=$k !== 'npc' ? 'checked' : ''?>><span class="form-check-label"><?=$v?></span></label>
            <?php endforeach; ?>
          </div>
          <div class="hy-grid">
            <label>Kaydırma X<input type="number" class="form-control" id="hyCopyDx" value="0"></label>
            <label>Kaydırma Y<input type="number" class="form-control" id="hyCopyDy" value="0"></label>
          </div>
          <label class="form-check mt-2 hy-fixed"><input type="checkbox" class="form-check-input" id="hyCopyArea"><span class="form-check-label">Yalnızca seçili alan</span></label>
          <label class="form-check hy-fixed"><input type="checkbox" class="form-check-input" id="hyCopyWalk"><span class="form-check-label">Hedefte yürünemeyen noktaları atla</span></label>
          <div class="d-flex gap-2 mt-2">
            <button type="button" class="btn btn-outline-primary btn-sm flex-fill" id="hyCopyPreview">Önizle</button>
            <button type="button" class="btn btn-primary btn-sm flex-fill" id="hyCopyApply">Kopyala</button>
          </div>
          <div class="hy-muted mt-1" id="hyCopyInfo"></div>
        </div>
      </div>

      <div class="hy-card" id="hyHistCard">
        <div class="hy-card-head d-flex justify-content-between align-items-center gap-2">
          <strong>Değişiklik geçmişi</strong>
          <button type="button" class="btn btn-outline-warning btn-sm" id="hyUndo2" disabled>Geri Al</button>
        </div>
        <div class="hy-muted px-3 pt-2" id="hyUndoHint"></div>
        <div class="hy-near" id="hyHistory"></div>
      </div>

      <div class="hy-card d-none" id="hyCoreCard">
        <div class="hy-card-head"><strong>Haritayı çalıştıran core'lar</strong></div>
        <div class="hy-body">
          <div class="hy-muted mb-2">Eklenen ve silinen kayıtlar (NPC dahil) oyuna core yeniden başlayınca yansır. Yeniden başlatma o core'daki oyuncuları düşürür.</div>
          <div id="hyCores"></div>
        </div>
      </div>
    </aside>
  </div>
</div>

<script src="<?=base_url('assets/js/harita.js')?>?v=<?=$ver('assets/js/harita.js')?>"></script>
<?=view('Static/Footer')?>
