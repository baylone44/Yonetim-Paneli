<?php
/** Ayarlar > Sistem Doktoru: "Otonom Files Tanima & Uyum Durumu" ust karti (veri: writable/files_kesif.json) */
$k   = \App\Controllers\OtonomFiles::ozet();
$cfg = \ServerConfig::load();
$var = !empty($k['ok']);
$my  = (array) ($k['mysql'] ?? []);
$mods = (array) ($k['moduller'] ?? []);
$ekT = (array) ($k['ekstra_tablolar'] ?? []);
$ekD = (array) ($k['ekstra_dosyalar'] ?? []);
$wd  = (array) ($k['watchdog'] ?? []);
$gy  = (array) ($k['gece_yedek'] ?? []);
$satir = function ($ad, $deger, $durum = 'ok') {
  $renk = ['ok' => 'bg-green-lt', 'warn' => 'bg-yellow-lt', 'bad' => 'bg-red-lt'][$durum] ?? 'bg-secondary-lt';
  return '<div class="col-md-6 col-xl-4"><div class="d-flex justify-content-between align-items-center border rounded px-3 py-2 h-100"><span class="text-muted me-2">' . esc($ad) . '</span><span class="badge ' . $renk . ' text-wrap text-end">' . esc($deger) . '</span></div></div>';
};
?>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'otonom_files',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Panel, VDS’teki oyun dosyalarınızı kendisi tanır; dil, kanallar, veritabanı türü, Türkçe karakter ayarı ve özel sistemler otomatik uyarlanır.',
  'nkAdimlar' => [
    '**Filesi Yeniden Tara** düğmesi oyun klasörünü, veritabanını ve ekstra sistemleri yeniden tarar; değişen ayarlar (karakter seti, bakiye sütunu, kaynak kod yolları) önce yedek alınarak otomatik güncellenir.',
    '**Bekçi** açıkken çöken MySQL, Kontrol API ya da oyun çekirdekleri dakikada bir kontrol edilip yeniden başlatılır (30 dakikada en fazla 3 deneme).',
    '**Gece Yedeği** her gece 04:00’te ayar dosyalarını ve veritabanını yedekler; son 5 yedek saklanır.',
    '**Yedekler** listesinden bir yedeği seçip **Tek Tıkla Eski Haline Dön** ile geri dönebilirsiniz; dönmeden önce mevcut hal de yedeklenir.',
    '**Keşfedilen Ekstra Sistemler** bölümünde standart dışı tabloları ve ayar dosyalarını doğrudan düzenleyebilirsiniz; her kayıttan önce eski hali saklanır.',
  ],
  'nkIpucu'   => 'Kurulu olmayan özel modüller (Bot Oyuncu, Battle Pass, Pazar, Çark, Biyolog…) sol menüde otomatik gizlenir; istemezseniz aşağıdan kapatabilirsiniz.',
])?>

<div class="card mb-3" id="ofKart">
  <div class="card-header">
    <h3 class="card-title">Otonom Files Tanıma &amp; Uyum Durumu</h3>
    <div class="card-actions">
      <button type="button" class="btn btn-primary" data-of="Tara">Filesi Yeniden Tara</button>
    </div>
  </div>
  <div class="card-body">
    <div id="ofSonuc" class="mb-2"></div>
    <?php if (!$var): ?>
      <div class="alert alert-info mb-0">Henüz tarama yapılmadı. <b>Filesi Yeniden Tara</b> düğmesine basın: oyununuz birkaç saniyede tanınır.</div>
    <?php else: ?>
      <div class="text-muted small mb-2">Son tarama: <?=esc(date('d.m.Y H:i', (int) ($k['zaman'] ?? 0)))?></div>
      <div class="row g-2 mb-3">
        <?=$satir('Oyun klasörü', (string) $k['oyun_dizini'])?>
        <?=$satir('Dil (locale)', (string) ($k['locale']['ad'] ?? '') ?: 'bulunamadı', !empty($k['locale']['ad']) ? 'ok' : 'warn')?>
        <?=$satir('Proto modu', (string) ($k['proto_modu'] ?? ''))?>
        <?=$satir('Kanal sayısı', count((array) ($k['kanallar'] ?? [])) . ' kanal')?>
        <?=$satir('Veritabanı', !empty($my['erisim']) ? trim(($my['tur'] ?? '') . ' ' . ($my['ana'] ?? '')) : 'bağlanılamadı', !empty($my['erisim']) ? 'ok' : 'bad')?>
        <?=$satir('Türkçe karakter kalkanı', (string) ($cfg['GameCharset'] ?? 'latin5'))?>
        <?=$satir('Nesne Market bakiyesi', (string) ($cfg['BakiyeSutunu'] ?? 'cash'))?>
        <?=$satir('HWID sütunu', (string) ($k['hesap']['hwid'] ?? '') ?: 'yok', !empty($k['hesap']['hwid']) ? 'ok' : 'warn')?>
        <?=$satir('Kaynak kod', !empty($k['kaynak_kod']['kok']) ? 'bulundu' : 'yok', !empty($k['kaynak_kod']['kok']) ? 'ok' : 'warn')?>
      </div>
      <?php if (empty($k['hesap']['hwid']) && !empty($my['erisim'])): ?>
        <div class="alert alert-warning d-flex align-items-center justify-content-between gap-2">
          <span>Hesap tablosunda HWID sütunu yok: donanım banı ve çoklu hesap kontrolü için eklenmesi önerilir.</span>
          <button type="button" class="btn btn-warning" data-of="HwidEkle">HWID Sütununu Ekle</button>
        </div>
      <?php endif; ?>

      <h4 class="mt-2">Özel modüller</h4>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($mods as $m): ?>
          <span class="badge <?=!empty($m['kurulu']) ? 'bg-green-lt' : 'bg-secondary-lt'?>"><?=esc($m['ad'] ?? '')?> · <?=!empty($m['kurulu']) ? 'kurulu' : 'yok'?></span>
        <?php endforeach; ?>
      </div>
      <label class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" id="ofMenu" <?=!empty($cfg['MenuModulGizle']) ? 'checked' : ''?>>
        <span class="form-check-label">Kurulu olmayan modülleri sol menüde gizle</span>
      </label>
    <?php endif; ?>

    <div class="row g-2 mb-3">
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <div class="d-flex justify-content-between align-items-center">
            <b>Bekçi (otomatik yeniden başlatma)</b>
            <label class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" id="ofBekci" <?=!empty($wd['acik']) ? 'checked' : ''?>></label>
          </div>
          <div class="text-muted small mt-1" id="ofBekciNot"><?=!empty($wd['son']) ? 'Son işlem: ' . esc(is_array($wd['son']) ? json_encode($wd['son'], JSON_UNESCAPED_UNICODE) : (string) $wd['son']) : 'Çöken servisleri dakikada bir kontrol eder.'?></div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <div class="d-flex justify-content-between align-items-center">
            <b>Gece yedeği (04:00, son 5)</b>
            <label class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" id="ofGece" <?=!empty($gy['acik']) ? 'checked' : ''?>></label>
          </div>
          <div class="text-muted small mt-1">Ayar dosyaları ve oyun veritabanı her gece yedeklenir.</div>
        </div>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-2">
      <button type="button" class="btn btn-outline-primary" data-of="YedekAl">Şimdi Yedek Al</button>
      <button type="button" class="btn btn-outline-secondary" id="ofYedekListe">Yedekler ve Geri Dönüş</button>
      <a class="btn btn-outline-secondary" href="<?=base_url('OtonomFiles/BaglantiPaketi')?>">Hazır Oyun Bağlantı Paketi İndir (.zip)</a>
      <a class="btn btn-outline-secondary" href="<?=base_url('OtonomFiles/BilgiTxt')?>">Tüm Bilgileri .txt Olarak İndir</a>
    </div>
    <div id="ofYedekler"></div>

    <?php if ($var && ($ekT || $ekD)): ?>
      <h4 class="mt-3">Keşfedilen Ekstra Sistemler (Dinamik Düzenleyici)</h4>
      <p class="text-muted small">Standart oyun dosyalarında olmayan tablolar ve ayar dosyaları. Düzenlemek istediğinizi seçin; kaydetmeden önce eski hali otomatik saklanır.</p>
      <div class="row g-2">
        <div class="col-lg-4">
          <div class="list-group list-group-flush border rounded" style="max-height:340px;overflow:auto">
            <?php foreach ($ekT as $t): ?>
              <a href="#" class="list-group-item list-group-item-action py-2" data-tablo="<?=esc($t['tablo'])?>" data-db="<?=esc($t['db'])?>">🗄️ <?=esc($t['db'] . '.' . $t['tablo'])?> <span class="text-muted small">(<?=(int) ($t['satir'] ?? 0)?> satır)</span></a>
            <?php endforeach; ?>
            <?php foreach ($ekD as $d): ?>
              <a href="#" class="list-group-item list-group-item-action py-2" data-dosya="<?=esc($d['yol'])?>">📄 <?=esc($d['ad'])?> <span class="text-muted small">(<?=number_format(((int) ($d['boyut'] ?? 0)) / 1024, 1, ',', '.')?> KB)</span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="col-lg-8"><div id="ofEditor" class="border rounded p-2 text-muted small" style="min-height:340px">Soldan bir tablo ya da dosya seçin.</div></div>
      </div>
    <?php endif; ?>
  </div>
</div>
<script>
(function(){
  var base = <?=json_encode(rtrim(base_url(), '/'))?>, tn = <?=json_encode(csrf_token())?>, th = <?=json_encode(csrf_hash())?>;
  var sonuc = document.getElementById('ofSonuc');
  function e(s){ return String(s == null ? '' : s).replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  function yaz(j){ sonuc.innerHTML = '<div class="alert ' + (j.error ? 'alert-danger' : 'alert-success') + ' mb-0">' + e(j.error || j.success) + '</div>'; }
  function post(yol, veri){
    var fd = new FormData(); fd.append(tn, th); for (var k in (veri || {})) fd.append(k, veri[k]);
    return fetch(base + '/OtonomFiles/' + yol, {method:'POST', body:fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
      .then(function(r){ return r.text().then(function(t){ try { return JSON.parse(t); } catch(x) { return {error:'Beklenmeyen yanıt (HTTP ' + r.status + '). Sayfayı yenileyip tekrar deneyin.'}; } }); })
      .catch(function(){ return {error:'Sunucuya ulaşılamadı.'}; });
  }
  function bekle(b, m){ b.disabled = true; b.dataset.eski = b.textContent; b.textContent = m; }
  function birak(b){ b.disabled = false; b.textContent = b.dataset.eski; }
  document.querySelectorAll('#ofKart [data-of]').forEach(function(b){
    b.addEventListener('click', function(){
      var islem = b.dataset.of;
      if (islem === 'YedekAl' && !confirm('Ayar dosyaları ve oyun veritabanı yedeklensin mi? (Büyük veritabanlarında birkaç dakika sürebilir)')) return;
      bekle(b, islem === 'Tara' ? 'Taranıyor…' : 'Bekleyin…');
      post(islem).then(function(j){ birak(b); yaz(j); if (j.yenile) setTimeout(function(){ location.reload(); }, 1200); });
    });
  });
  function anahtar(el, yol){ if (!el) return; el.addEventListener('change', function(){ el.disabled = true; post(yol, {ac: el.checked ? '1' : '0'}).then(function(j){ el.disabled = false; if (j.error) el.checked = !el.checked; yaz(j); if (j.yenile) setTimeout(function(){ location.reload(); }, 1000); }); }); }
  anahtar(document.getElementById('ofBekci'), 'Bekci');
  anahtar(document.getElementById('ofGece'), 'GeceYedek');
  anahtar(document.getElementById('ofMenu'), 'MenuGizle');

  // Yedekler ve tek tikla geri donus
  document.getElementById('ofYedekListe').addEventListener('click', function(){
    var b = this, kutu = document.getElementById('ofYedekler'); bekle(b, 'Yükleniyor…');
    post('Yedekler').then(function(j){
      birak(b);
      if (j.error) { yaz(j); return; }
      var y = (j.veri && j.veri.yedekler) || [];
      if (!y.length) { kutu.innerHTML = '<div class="alert alert-info">Henüz yedek yok.</div>'; return; }
      kutu.innerHTML = '<div class="table-responsive border rounded mb-2"><table class="table table-sm table-vcenter mb-0"><thead><tr><th>Tarih</th><th>Neden</th><th>İçerik</th><th></th></tr></thead><tbody>' + y.map(function(x){
        var t = new Date((x.zaman || 0) * 1000).toLocaleString('tr-TR');
        return '<tr><td>' + e(t) + '</td><td>' + e(x.neden) + '</td><td>' + e((x.dosya_sayisi || 0) + ' dosya' + (x.db ? ' + veritabanı' : '') + ' · ' + ((x.boyut || 0) / 1048576).toFixed(1) + ' MB') + '</td>' +
          '<td class="text-end"><button type="button" class="btn btn-sm btn-warning" data-geri="' + e(x.id) + '" data-dbvar="' + (x.db ? 1 : 0) + '">Tek Tıkla Eski Haline Dön</button></td></tr>';
      }).join('') + '</tbody></table></div>';
      kutu.querySelectorAll('[data-geri]').forEach(function(g){
        g.addEventListener('click', function(){
          var db = g.dataset.dbvar === '1' && confirm('Veritabanı da bu yedekteki haline döndürülsün mü?\n\nTamam: ayarlar + veritabanı (yedekten sonraki oyuncu kayıtları silinir)\nİptal: yalnızca ayar dosyaları');
          if (!confirm('Seçilen yedeğe dönülsün mü? Mevcut hal önce otomatik yedeklenir.')) return;
          bekle(g, 'Geri dönülüyor…');
          post('GeriDon', {id: g.dataset.geri, db: db ? '1' : '0'}).then(function(r){ birak(g); yaz(r); });
        });
      });
    });
  });

  // Dinamik duzenleyici
  var ed = document.getElementById('ofEditor');
  document.querySelectorAll('#ofKart [data-tablo]').forEach(function(a){
    a.addEventListener('click', function(ev){
      ev.preventDefault(); ed.innerHTML = 'Yükleniyor…';
      var db = a.dataset.db, tb = a.dataset.tablo;
      post('TabloOku', {db: db, tablo: tb}).then(function(j){
        if (j.error) { ed.innerHTML = '<div class="text-danger">' + e(j.error) + '</div>'; return; }
        var pk = j.pk || [];
        ed.innerHTML = '<div class="mb-2"><b>' + e(db + '.' + tb) + '</b> · ' + j.satirlar.length + ' satır gösteriliyor' + (pk.length ? ' · hücreye tıklayıp değiştirin, Enter ile kaydedin' : ' · birincil anahtar yok: yalnız görüntüleme') + '</div>' +
          '<div class="table-responsive" style="max-height:300px"><table class="table table-sm table-bordered mb-0"><thead><tr>' + j.kolonlar.map(function(k){ return '<th>' + e(k) + '</th>'; }).join('') + '</tr></thead><tbody>' +
          j.satirlar.map(function(s, i){ return '<tr>' + j.kolonlar.map(function(k){ return '<td' + (pk.length && pk.indexOf(k) < 0 ? ' contenteditable="true" data-i="' + i + '" data-k="' + e(k) + '"' : '') + '>' + e(s[k]) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
        ed.querySelectorAll('td[contenteditable]').forEach(function(td){
          td.addEventListener('keydown', function(k){
            if (k.key !== 'Enter') return; k.preventDefault();
            var s = j.satirlar[+td.dataset.i], an = {}; pk.forEach(function(p){ an[p] = s[p]; });
            td.style.opacity = .5;
            post('TabloKaydet', {db: db, tablo: tb, kolon: td.dataset.k, deger: td.textContent, anahtar: JSON.stringify(an)}).then(function(r){ td.style.opacity = 1; td.style.background = r.error ? '#fde2e2' : '#e3f6e8'; if (!r.error) s[td.dataset.k] = td.textContent; yaz(r); });
          });
        });
      });
    });
  });
  document.querySelectorAll('#ofKart [data-dosya]').forEach(function(a){
    a.addEventListener('click', function(ev){
      ev.preventDefault(); ed.innerHTML = 'Yükleniyor…';
      var yol = a.dataset.dosya;
      post('DosyaOku', {yol: yol}).then(function(j){
        if (j.error) { ed.innerHTML = '<div class="text-danger">' + e(j.error) + '</div>'; return; }
        ed.innerHTML = '<div class="mb-2"><b>' + e(yol.split('/').pop()) + '</b></div><textarea class="form-control font-monospace" rows="13" id="ofMetin"></textarea><div class="mt-2"><button type="button" class="btn btn-primary" id="ofKaydet">Kaydet</button></div>';
        document.getElementById('ofMetin').value = (j.veri && j.veri.icerik) || '';
        document.getElementById('ofKaydet').addEventListener('click', function(){
          var b = this; bekle(b, 'Kaydediliyor…');
          post('DosyaYaz', {yol: yol, icerik: document.getElementById('ofMetin').value, kodlama: (j.veri && j.veri.kodlama) || 'utf8'}).then(function(r){ birak(b); yaz(r); });
        });
      });
    });
  });
})();
</script>
