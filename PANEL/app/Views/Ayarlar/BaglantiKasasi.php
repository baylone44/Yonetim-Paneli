<?=view('Static/Header')?>
<style>
.kasa .nk{border:1px solid rgba(127,127,127,.3);border-radius:14px;padding:16px 18px;background:rgba(127,127,127,.07);margin-bottom:16px}
.kasa .grp{border:1px solid rgba(127,127,127,.3);border-radius:14px;padding:16px 18px;margin-bottom:16px}
.kasa .grp h3{font-size:16px;margin:0 0 10px}
.kasa .kv{display:grid;grid-template-columns:170px 1fr auto;gap:8px;align-items:center;margin-bottom:8px}
@media(max-width:700px){.kasa .kv{grid-template-columns:1fr}}
.kasa .kv label{font-size:13px;opacity:.8;margin:0}
.kasa .kv input{font-family:ui-monospace,Consolas,monospace}
.kasa .kv .b{display:flex;gap:6px}
</style>
<div class="container-xl kasa">
  <div class="page-header d-print-none mb-2">
    <ol class="breadcrumb breadcrumb-alternate">
      <li class="breadcrumb-item"><a href="<?=base_url()?>">Ayarlar</a></li>
      <li class="breadcrumb-item active"><a href="<?=base_url('Ayarlar/BaglantiKasasi')?>">Bağlantı Kasası</a></li>
    </ol>
  </div>
  <div class="row row-cards"><div class="col-md-12"><div class="card">
    <?=view('Ayarlar/TabMenu')?>
    <div class="card-body">
      <h3 class="mb-1">🔐 Sunucu &amp; Bağlantı Kasası (Bilgilerim)</h3>
      <p class="text-muted">Oyun MySQL, VDS ve hosting veritabanı bağlantı bilgileriniz tek yerde. Güvenlik için bilgiler yalnızca yönetici şifrenizi tekrar girince, <b>10 dakikalığına</b> görünür.</p>

      <div class="nk"><b>Nasıl kullanılır?</b>
        <ol class="mb-0 mt-1">
          <li><b>Navicat / HeidiSQL (oyun veritabanı):</b> Yeni bağlantı → Sunucu = <i>VDS IP</i>, Port = <i>3306</i>, Kullanıcı ve Şifre = aşağıdaki <i>Oyun MySQL</i> bilgileri. Veritabanları: <code>account</code>, <code>player</code>, <code>common</code>, <code>log</code>.</li>
          <li><b>FileZilla / WinSCP (VDS dosyaları):</b> Protokol = <i>SFTP</i>, Sunucu = <i>VDS IP</i>, Port = <i>22</i>, Kullanıcı = <i>root</i>, Şifre = VDS sağlayıcınızın verdiği root şifresi (panel bunu hiçbir yerde saklamaz). Oyun dosyaları <code>/usr/game</code> altındadır.</li>
          <li><b>Hosting veritabanı:</b> hosting panelinizdeki phpMyAdmin ile aşağıdaki <i>Hosting Veritabanı</i> bilgilerini kullanın.</li>
          <li>Düğmeler: <b>👁 Göster/Gizle</b> değeri açar/kapatır, <b>📋 Kopyala</b> panoya alır. İşiniz bitince <b>Kasayı Kapat</b>’a basın.</li>
        </ol></div>

      <?php if (!$acik): ?>
        <?php if ($hata): ?><div class="alert alert-danger"><?=esc($hata)?></div><?php endif; ?>
        <form method="post" action="<?=base_url('Ayarlar/BaglantiKasasiAc')?>" class="grp" style="max-width:460px" autocomplete="off">
          <?=csrf_field()?>
          <h3>Kasayı aç</h3>
          <label class="form-label">Yönetici şifreniz <span class="text-muted">(şu an giriş yaptığınız hesabın şifresi)</span></label>
          <input type="password" name="kasa_sifre" class="form-control mb-3" required autofocus>
          <button class="btn btn-primary" type="submit">🔓 Kasayı Aç (10 dk)</button>
        </form>
      <?php else:
        $g = function ($k) use ($cfg) { return (string) ($cfg[$k] ?? ''); };
        $gruplar = [
          '🎮 Oyun MySQL (VDS)' => [['Sunucu (VDS IP)', $g('Metin2Host'), 0], ['Port', $g('Metin2DbPort') ?: '3306', 0], ['Kullanıcı', $g('Metin2User'), 0], ['Şifre', $g('Metin2Password'), 1], ['Ana veritabanı', $g('Metin2DbName'), 0]],
          '🖥 VDS / SSH / Tünel' => [['VDS IP adresi', $g('Metin2Host'), 0], ['SSH portu', '22', 0], ['SSH kullanıcısı', 'root', 0], ['SSH şifresi', 'Saklanmaz — VDS sağlayıcınızın verdiği root şifresi', 0], ['Kontrol API / tünel portu', $g('SERVER_CONTROL_PORT') ?: '8080', 0], ['Kontrol API token', $g('SERVER_CONTROL_TOKEN'), 1]],
          '🌐 Hosting Veritabanı (panel)' => [['Sunucu', $g('SqlHost'), 0], ['Port', $g('SqlPort') ?: '3306', 0], ['Veritabanı', $g('SqlTable'), 0], ['Kullanıcı', $g('SqlUser'), 0], ['Şifre', $g('SqlPassword'), 1]],
        ];
        $i = 0; ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="badge bg-green-lt">🔓 Kasa açık — <span id="kalan"><?=(int) $kalan?></span> sn sonra otomatik kapanır</span>
          <a class="btn btn-outline-danger btn-sm" href="<?=base_url('Ayarlar/BaglantiKasasiKapat')?>">Kasayı Kapat</a>
        </div>
        <?php foreach ($gruplar as $baslik => $satirlar): ?>
        <div class="grp"><h3><?=esc($baslik)?></h3>
          <?php foreach ($satirlar as $s): $i++; $gizli = $s[2] === 1; ?>
          <div class="kv"><label for="k<?=$i?>"><?=esc($s[0])?></label>
            <input id="k<?=$i?>" class="form-control" type="<?=$gizli ? 'password' : 'text'?>" value="<?=esc($s[1])?>" readonly>
            <div class="b">
              <?php if ($gizli): ?><button type="button" class="btn btn-sm btn-outline-secondary gg" data-t="k<?=$i?>">👁 Göster</button><?php endif; ?>
              <button type="button" class="btn btn-sm btn-outline-primary kp" data-t="k<?=$i?>">📋 Kopyala</button>
            </div></div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <div class="text-muted small">Şifreler panelin <code>writable/server_config.php</code> dosyasından okunur. Bu sayfaya girişler panel günlüğüne kaydedilir.</div>
      <?php endif; ?>
    </div>
  </div></div></div>
</div>
<script>
(function(){
  document.querySelectorAll('.gg').forEach(b => b.addEventListener('click', () => {
    const i = document.getElementById(b.dataset.t), p = i.type === 'password';
    i.type = p ? 'text' : 'password'; b.textContent = p ? '🙈 Gizle' : '👁 Göster';
  }));
  document.querySelectorAll('.kp').forEach(b => b.addEventListener('click', async () => {
    const i = document.getElementById(b.dataset.t), old = b.textContent;
    try { await navigator.clipboard.writeText(i.value); }
    catch (e) { const t = i.type; i.type = 'text'; i.select(); document.execCommand('copy'); i.type = t; }
    b.textContent = '✔ Kopyalandı'; setTimeout(() => b.textContent = old, 1500);
  }));
  const k = document.getElementById('kalan');
  if (k) { let n = parseInt(k.textContent, 10); const t = setInterval(() => { n--; k.textContent = Math.max(0, n); if (n <= 0) { clearInterval(t); location.reload(); } }, 1000); }
})();
</script>
<?=view('Static/Footer')?>
