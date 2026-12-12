<?=view('Static/Header')?>
<?php
$maske = function ($v) { $v = (string)$v; return $v === '' ? '<span class="text-muted">(boş)</span>' : str_repeat('•', min(8, strlen($v))); };
?>
<div class="container-xl">
  <div class="page-header d-print-none mb-2">
    <ol class="breadcrumb breadcrumb-alternate">
      <li class="breadcrumb-item"><a href="<?=base_url()?>">Ayarlar</a></li>
      <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/Tasima')?>">Taşıma ve Kurulum</a></li>
    </ol>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'ayar_tasima',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Paneli ve oyun sunucusunu tek paketle, 3 bölümlük kurulum sihirbazıyla yeni bir yere taşıyın.',
  'nkAdimlar' => ['**Hazır Dağıtım Paketi Oluştur** düğmesiyle panel ZIP’ini indirin.', 'ZIP’i hostingin ana dizinine açın; **vds_hepsi.tar.gz** paketini aynı klasöre koyun (ya da kurulum ekranından seçin).', '**/install.php** adresinde kurulum türünü seçin: **Hazır Paket**, **Kendi Dosyalarım** (game + veritabanı + isteğe bağlı source) ya da **Kurulu Oyuna Bağla**; 3 bölümü doldurup **Kurulumu Başlat**’a basın.', 'Yeni sürüm çıktığında **Paneli Güncelle** bölümünden ZIP’i yükleyin: ayarlarınız korunur, sorun olursa **Güncellemeyi Geri Al** ile dönersiniz.'],
  'nkIpucu'   => 'Hazır dağıtım paketi temiz kurulum içindir; indirdiğiniz ZIP dosyalarını yine de kimseyle paylaşmayın.',
])?>
<style>
.m2t .st{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:6px 0 18px}@media(max-width:820px){.m2t .st{grid-template-columns:1fr}}
.m2t .sc{border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:14px;padding:16px 18px;background:rgba(127,127,127,.07);color:inherit;position:relative}
.m2t .sc h4{color:inherit}.m2t .sc p{color:inherit;opacity:.75}
.m2t .sc .n{width:30px;height:30px;border-radius:9px;background:var(--tblr-primary,#206bc4);color:#fff;display:grid;place-items:center;font-weight:700;margin-bottom:10px}
.m2t .sc h4{font-size:15px;margin:0 0 4px}.m2t .sc p{margin:0 0 10px;font-size:13px;color:var(--tblr-secondary,#667382)}
.m2t .sc.ok .n{background:#2fb344}.m2t .sc.warn .n{background:#f59f00}
.m2t .tip{display:inline-grid;place-items:center;width:16px;height:16px;border-radius:50%;background:rgba(32,107,196,.12);color:#206bc4;font-size:11px;font-weight:700;cursor:help}
.m2t .fl{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:10px 14px;border:1px solid var(--tblr-border-color,#e6e7e9);border-radius:12px;margin-bottom:10px;background:rgba(127,127,127,.05)}
.m2t .fl code{font-size:12px}
</style>
  <div class="row row-cards">
    <div class="col-md-12">
      <div class="card">
        <?=view('Ayarlar/TabMenu')?>
        <div class="card-body">

          <div class="m2t">
          <h3 class="mb-1">🚀 Tek Paketli Kurulum Dağıtımı
            <?php if ($dagitim['durum'] === 'guncel'): ?><span class="badge bg-green-lt">✔ Panel ZIP’i hazır · güncel</span>
            <?php elseif ($dagitim['durum'] === 'eski'): ?><span class="badge bg-yellow-lt">⚠ Panel ZIP’i yenilenmeli (dosyalar değişti)</span>
            <?php else: ?><span class="badge bg-red-lt">✖ Panel ZIP’i henüz oluşturulmadı</span><?php endif; ?></h3>
          <p class="text-muted">Taşıma iki parçadan oluşur: <b>(1) Panel ZIP’i</b> (web hosting’e) ve <b>(2) <code>vds_hepsi.tar.gz</code></b> (oyun sunucusuna: temiz <code>/usr/game</code>, temiz SQL dökümü, 32 bit kütüphaneler, Kontrol API ve 8080 tüneli). Kurulum sihirbazı (<code>install.php</code>) önce kurulum türünü (Hazır Paket / Kendi Dosyalarım / Kurulu Oyuna Bağla), sonra 3 bölüm sorar: Site Veritabanı, Oyun Sunucusu, Yönetici.</p>
          <div class="st">
            <div class="sc <?=$dagitim['durum']==='guncel'?'ok':($dagitim['durum']==='eski'?'warn':'')?>"><div class="n">1</div><h4>Panel ZIP’ini hazırla <span class="tip" title="Panel dosyalarını, install.php sihirbazını ve baslangic_freebsd/ (kur_vds.sh dahil) klasörünü tek ZIP yapar. Yedekler, loglar, şifreler ve server_config.php pakete girmez.">?</span></h4>
              <p>Güncel panel + sihirbaz tek ZIP olur. Şifre ve ayar dosyaları pakete alınmaz.</p>
              <?php if (!$zipVar): ?><div class="alert alert-danger py-1 mb-2">PHP zip eklentisi yüklü değil.</div><?php endif; ?>
              <div class="btn-list">
                <button class="btn btn-success btn-sm" id="dgOlustur" <?=$zipVar?'':'disabled'?>>Hazır Dağıtım Paketi Oluştur</button>
                <?php if ($dagitim['durum'] !== 'yok'): ?><a class="btn btn-outline-success btn-sm" href="<?=base_url('Ayarlar/DagitimIndir')?>">⬇ ZIP (<?=number_format($dagitim['boyut']/1048576,1,',','.')?> MB)</a><?php endif; ?>
              </div></div>
            <div class="sc <?=$vdsPaket?'ok':'warn'?>"><div class="n">2</div><h4>Oyun paketi (VDS) <span class="tip" title="vds_hepsi.tar.gz yerel FreeBSD sunucudan üretilir (Masaüstündeki yedek klasörü). Hostinge FTP ile ya da kurulum ekranından 5 MB’lık parçalarla yüklenir.">?</span></h4>
              <p><code>vds_hepsi.tar.gz</code> (~400 MB) hosting’e FTP ile konabilir ya da kurulum ekranından seçilir.</p>
              <?php if ($vdsPaket): ?><span class="badge bg-green-lt">✔ Bu hostingte hazır: <?=number_format($vdsPaket['size']/1048576,0,',','.')?> MB (<?=esc($vdsPaket['kaynak'])?>)</span>
              <?php else: ?><span class="badge bg-yellow-lt">Bu hostingte paket yok — kurulum ekranından seçilir</span><?php endif; ?></div>
            <div class="sc"><div class="n">3</div><h4>Kurulumu başlat <span class="tip" title="Ön kontrol (site veritabanı + VDS SSH) yapılır; hata varsa hiçbir şey başlamaz. Sonra paket 5 MB’lık parçalarla aktarılır ve VDS’te arka planda kurulur.">?</span></h4>
              <p>Yeni hostingte <code>alan-adiniz/install.php</code> adresini açın, 3 bölümü doldurun, <b>Kurulumu Başlat</b>’a basın.</p>
              <span class="badge bg-blue-lt">Canlı ilerleme çubuğu · kurulum günlüğü indirilebilir</span></div>
          </div>
          <div class="alert alert-info mb-3"><b>İpucu:</b> Oyununuz VDS’te zaten kuruluysa kurulum ekranında <b>Kurulu Oyuna Bağla</b> kartını seçin: oyun dosyalarınız silinmez, önce tam yedek alınır ve oyun birkaç saniyede otomatik tanınır. Gereksinimlerin tam listesi pakettaki <code>GEREKLI_SISTEM_GEREKSINIMLERI.txt</code> dosyasındadır.</div>
          <div id="dgSonuc" class="mt-3"></div>
          </div>

          <hr class="my-4">
          <h3 class="mb-1">⬆️ Paneli Güncelle (ayarlar korunur)</h3>
          <p class="text-muted">Yeni sürüm panel ZIP’ini (Hazır Dağıtım Paketi ya da yalnızca değişen dosyaları içeren bir ZIP) seçin. Dosyalar yenilenir; <b>ayarlarınız, şifreleriniz, yedekleriniz ve Otopack içeriğiniz</b> (<code>writable/</code>, <code>otopack/</code>) korunur. Uygulamadan önce değişecek dosyaların yedeği otomatik alınır.</p>
          <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
            <input type="file" class="form-control w-auto" id="gnDosya" accept=".zip">
            <button class="btn btn-primary" id="gnYukle" <?=$zipVar?'':'disabled'?>>Güncellemeyi Yükle ve Uygula</button>
          </div>
          <div class="progress mb-2" id="gnBar" style="display:none;height:8px"><div class="progress-bar" style="width:0"></div></div>
          <div id="gnSonuc"></div>
          <?php if (!empty($guncellemeYedekleri)): ?>
          <div class="d-flex gap-2 align-items-center flex-wrap mb-2">
            <b>Önceki güncellemeler:</b>
            <select class="form-select w-auto" id="gnYedekSel"><?php foreach ($guncellemeYedekleri as $g): ?><option value="<?=esc($g)?>"><?=esc(preg_replace('/^once_(\d{4})(\d\d)(\d\d)_(\d\d)(\d\d)(\d\d)\.zip$/', '$3.$2.$1 $4:$5 güncellemesinden önceki hal', $g))?></option><?php endforeach; ?></select>
            <button class="btn btn-outline-warning" id="gnGeri">Güncellemeyi Geri Al</button>
          </div>
          <?php endif; ?>

          <hr class="my-4">
          <h3 class="mb-1">🧙 Kurulum Sihirbazı</h3>
          <p class="text-muted">Durum: <?=$kilitli ? '<span class="badge bg-green-lt">🔒 Kilitli</span>' : '<span class="badge bg-red-lt">🔓 AÇIK — kurulum ekranına herkes erişebilir, işiniz bitince kilitleyin</span>'?>
          Yapılandırma dosyası: <code>writable/server_config.php</code></p>
          <?php if ($kilitli): ?>
            <button class="btn btn-outline-warning" id="tsAc">Kurulum sihirbazını yeniden aç</button>
          <?php else: ?>
            <button class="btn btn-outline-success" id="tsKilitle">Şimdi kilitle</button>
          <?php endif; ?>
          <div id="tsAcSonuc" class="mt-3"></div>

          <hr class="my-4">
          <h3 class="mb-1">🛠 Sihirbaz V2 Araçları</h3>
          <p class="text-muted">phpMyAdmin için hazır SQL, hazır serverinfo.py / client pack, VDS ile senkronlama ve yapılandırma yedeği/geri alma.</p>
          <div class="btn-list mb-3">
            <a class="btn btn-outline-primary" href="<?=base_url('Ayarlar/KurulumSql/panel')?>">⬇ Panel Veritabanı SQL İndir (panel_kurulum.sql)</a>
            <a class="btn btn-outline-primary" href="<?=base_url('Ayarlar/KurulumSql/oyun')?>">⬇ Oyun Yardımcı Tablolar SQL İndir (oyun_yardimci.sql)</a>
            <a class="btn btn-outline-dark" href="<?=base_url('Ayarlar/BaglantiKasasi')?>">🔐 Bağlantı Kasası (şifreler)</a>
            <a class="btn btn-outline-secondary" href="<?=base_url('Ayarlar/KurulumServerinfo')?>">⬇ Hazır serverinfo.py</a>
            <a class="btn btn-outline-secondary" href="<?=base_url('Ayarlar/KurulumServerinfo/zip')?>">⬇ Client Pack (serverinfo.py + .bat)</a>
            <button class="btn btn-success" id="tsSenkron">🔄 VDS ile senkronla (kanal/port/şifre/saat)</button>
            <button class="btn btn-outline-warning" id="tsYedek">💾 Şimdi yapılandırma yedeği al</button>
          </div>
          <div id="tsAraSonuc" class="mb-2"></div>
          <?php if (!empty($yedekler)): ?>
          <div class="d-flex gap-2 align-items-center flex-wrap mb-3">
            <b>↩ Rollback:</b>
            <select class="form-select w-auto" id="tsRbSel"><?php foreach ($yedekler as $y): ?><option value="<?=esc($y['ts'])?>"><?=esc(preg_replace('/^(\d{4})(\d\d)(\d\d)_(\d\d)(\d\d)(\d\d)$/', '$3.$2.$1 $4:$5:$6', $y['ts']))?><?=$y['db']?' (+veritabanı)':''?></option><?php endforeach; ?></select>
            <label class="form-check mb-0"><input class="form-check-input" type="checkbox" id="tsRbDb"><span class="form-check-label">panel veritabanını da geri yükle</span></label>
            <button class="btn btn-warning btn-sm" id="tsRb">Geri al</button>
          </div>
          <?php endif; ?>

          <hr class="my-4">
          <h3 class="mb-2">⚙️ Geçerli merkezi yapılandırma</h3>
          <div class="table-responsive"><table class="table table-sm">
            <tr><td>Panel adresi</td><td><?=esc($cfg['SiteUrl'])?></td></tr>
            <tr><td>Panel MySQL</td><td><?=esc($cfg['SqlUser'])?>@<?=esc($cfg['SqlHost'])?>:<?=(int)$cfg['SqlPort']?>/<?=esc($cfg['SqlTable'])?> &nbsp; <?=$maske($cfg['SqlPassword'])?></td></tr>
            <tr><td>Oyun MySQL (FreeBSD)</td><td><?=esc($cfg['Metin2User'])?>@<?=esc($cfg['Metin2Host'])?>:<?=(int)$cfg['Metin2DbPort']?>/<?=esc($cfg['Metin2DbName'])?> &nbsp; <?=$maske($cfg['Metin2Password'])?></td></tr>
            <tr><td>Kontrol API</td><td><?=esc(SERVER_CONTROL_URL)?> &nbsp; token <?=$maske($cfg['SERVER_CONTROL_TOKEN'])?></td></tr>
            <tr><td>P2P</td><td><?=esc($cfg['p2pHost'])?> — <?=esc(implode(', ',(array)$cfg['p2pPorts']))?></td></tr>
          </table></div>
          <div class="text-muted small">Bu değerleri değiştirmek için sihirbazı yeniden açın (P2P değerleri P2P Ayarları sayfasından da değişir).</div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  const csrfName = <?=json_encode(csrf_token())?>, csrfVal = <?=json_encode(csrf_hash())?>;
  const post = (u, extra) => { const fd = new FormData(); fd.append(csrfName, csrfVal); for (const k in (extra||{})) fd.append(k, extra[k]); return fetch(u, {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r => r.json()); };
  const $ = s => document.querySelector(s);
  const esc = s => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  $('#dgOlustur')?.addEventListener('click', async e => {
    const b = e.target; b.disabled = true; b.textContent = 'Paket hazırlanıyor… (birkaç dakika sürebilir)';
    try {
      const j = await post('<?=base_url('Ayarlar/DagitimPaketiOlustur')?>');
      $('#dgSonuc').innerHTML = j.ok
        ? '<div class="alert alert-success"><b>Panel ZIP’i hazır:</b> '+esc(j.dosya)+' ('+(j.boyut/1048576).toFixed(1)+' MB, '+j.adet+' dosya, '+j.tablo+' panel tablosu)<br>Sıradaki adım: ZIP’i hostinge açın, <code>vds_hepsi.tar.gz</code> paketini hazır tutun ve <code>/install.php</code> adresini açın.<br><a class="btn btn-sm btn-success mt-2" href="'+esc(j.url)+'">⬇ İndir</a> <a href="" class="btn btn-sm btn-link mt-2">Sayfayı yenile</a></div>'
        : '<div class="alert alert-danger">'+esc(j.msg||'Hata')+'</div>';
    } catch(err) { $('#dgSonuc').innerHTML = '<div class="alert alert-danger">İstek hatası: '+esc(err)+'</div>'; }
    b.disabled = false; b.textContent = '🚀 Hazır Dağıtım Paketi Oluştur';
  });
  $('#tsAc')?.addEventListener('click', async () => {
    if (!confirm('Kurulum sihirbazı herkese açılacak ve tamamlanınca ayarlar yeniden yazılabilecek. Devam?')) return;
    const j = await post('<?=base_url('Ayarlar/KurulumuAc')?>');
    $('#tsAcSonuc').innerHTML = j.ok ? '<div class="alert alert-warning">Sihirbaz açıldı: <a href="'+esc(j.url)+'">'+esc(j.url)+'</a><br>İşiniz bitince “Şimdi kilitle” düğmesini kullanın.</div>' : '<div class="alert alert-danger">'+esc(j.msg||'Hata')+'</div>';
  });
  $('#tsSenkron')?.addEventListener('click', async e => {
    const b = e.target; b.disabled = true;
    try { const j = await post('<?=base_url('Ayarlar/VdsSenkron')?>');
      $('#tsAraSonuc').innerHTML = '<div class="alert alert-'+(j.ok?'success':'danger')+'">'+esc(j.msg||'')+(j.degisen&&j.degisen.length?'<br>Değişen: '+j.degisen.map(esc).join(', '):'')+(j.kanallar?'<br>Açık kanallar: '+j.kanallar.map(esc).join(', '):'')+((j.notlar||[]).map(n=>'<br>ℹ '+esc(n)).join(''))+'</div>';
    } catch(x) { $('#tsAraSonuc').innerHTML = '<div class="alert alert-danger">İstek hatası</div>'; }
    b.disabled = false;
  });
  $('#tsYedek')?.addEventListener('click', async () => {
    const j = await post('<?=base_url('Ayarlar/KurulumYedekAl')?>');
    $('#tsAraSonuc').innerHTML = j.ok ? '<div class="alert alert-success">Yedek alındı: '+esc(j.ts)+(j.db?' (veritabanı dahil)':'')+' <a href="">Listeyi yenile</a></div>' : '<div class="alert alert-danger">Yedek alınamadı</div>';
  });
  $('#tsRb')?.addEventListener('click', async () => {
    if (!confirm('Seçili yedeğe geri dönülsün mü? Mevcut yapılandırma önce yedeklenir.')) return;
    const j = await post('<?=base_url('Ayarlar/KurulumGeriAl')?>', {ts: $('#tsRbSel').value, db: $('#tsRbDb').checked ? 1 : 0});
    $('#tsAraSonuc').innerHTML = '<div class="alert alert-'+(j.ok?'success':'danger')+'">'+esc(j.msg||'')+'<br>'+(j.log||[]).map(esc).join('<br>')+'</div>';
  });
  // Paneli guncelle: 4 MB'lik parcalarla yukle (hosting limiti sorun olmaz), sonra uygula
  $('#gnYukle')?.addEventListener('click', async e => {
    const b = e.target, f = $('#gnDosya').files[0];
    if (!f) { $('#gnSonuc').innerHTML = '<div class="alert alert-warning">Önce güncelleme ZIP’ini seçin.</div>'; return; }
    if (!confirm('Panel dosyaları “' + f.name + '” ile güncellensin mi? Ayarlarınız korunur ve önce yedek alınır.')) return;
    b.disabled = true; $('#gnBar').style.display = ''; const bar = $('#gnBar .progress-bar'); const P = 4 * 1048576; let off = 0;
    try {
      while (off < f.size) {
        const fd = new FormData(); fd.append(csrfName, csrfVal); fd.append('offset', off); fd.append('parca', f.slice(off, Math.min(off + P, f.size)), 'parca.bin');
        const j = await fetch('<?=base_url('Ayarlar/GuncellemeParca')?>', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r => r.json());
        if (j.ok) off = Math.min(off + P, f.size); else if (j.beklenen !== undefined) off = j.beklenen; else throw new Error(j.msg || 'Yükleme hatası');
        bar.style.width = Math.round(off / f.size * 90) + '%'; b.textContent = 'Yükleniyor… %' + Math.round(off / f.size * 100);
      }
      b.textContent = 'Uygulanıyor…';
      const j = await post('<?=base_url('Ayarlar/GuncellemeUygula')?>', {toplam: f.size});
      bar.style.width = '100%';
      $('#gnSonuc').innerHTML = '<div class="alert alert-' + (j.ok ? 'success' : 'danger') + '">' + esc(j.msg || 'Hata') + (j.ok ? ' <a href="">Sayfayı yenile</a>' : '') + '</div>';
    } catch (x) { $('#gnSonuc').innerHTML = '<div class="alert alert-danger">' + esc(x.message || x) + '</div>'; }
    b.disabled = false; b.textContent = 'Güncellemeyi Yükle ve Uygula';
  });
  $('#gnGeri')?.addEventListener('click', async () => {
    if (!confirm('Seçilen güncelleme geri alınsın mı? Panel dosyaları o güncellemeden önceki haline döner.')) return;
    const j = await post('<?=base_url('Ayarlar/GuncellemeGeriAl')?>', {yedek: $('#gnYedekSel').value});
    $('#gnSonuc').innerHTML = '<div class="alert alert-' + (j.ok ? 'success' : 'danger') + '">' + esc(j.msg || 'Hata') + '</div>';
  });
  $('#tsKilitle')?.addEventListener('click', async () => { const j = await post('<?=base_url('Ayarlar/KurulumuKilitle')?>'); if (j.ok) location.reload(); });
})();
</script>
<?=view('Static/Footer')?>
