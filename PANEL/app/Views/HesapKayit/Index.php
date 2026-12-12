<?=view('Static/Header')?>
<?php
  $recent = $recent ?? [];
  $repaired = (int) ($repaired ?? 0);
  $isAdmin = (bool) session('is_admin');
  $canAdd = $isAdmin || IsAllowedViewModule('hesapKayitEkleyebilsin');
  $cssFile = FCPATH . 'assets/css/hesap-kayit.css';
  $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<link rel="stylesheet" href="<?=base_url('assets/css/hesap-kayit.css')?>?v=<?=file_exists($cssFile) ? filemtime($cssFile) : 1?>">

<div class="container-xl hk" id="hkRoot"
     data-ekle="<?=base_url('HesapKayit/Ekle')?>"
     data-toplu="<?=base_url('HesapKayit/TopluEkle')?>"
     data-kontrol="<?=base_url('HesapKayit/LoginKontrol')?>"
     data-liste="<?=base_url('HesapKayit/Liste')?>"
     data-durum="<?=base_url('HesapKayit/DurumDuzelt')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>">

  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Oyun İşlemleri</div>
        <h1 class="page-title">Hesap Kayıt</h1>
        <div class="hk-sub">Oyuncu veya test hesabı açın, başlangıç paketini tanımlayın, bilgileri tek tıkla paylaşın.</div>
      </div>
      <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
        <?php if ($canAdd): ?>
        <button type="button" id="hkDurumDuzelt" class="btn btn-outline-warning" title="status değeri 1 / true / yes olan hesapları OK yapar">Durumları düzelt</button>
        <?php endif; ?>
        <button type="button" id="hkYenile" class="btn btn-outline-secondary">Yenile</button>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'hesap_kayit',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyun hesabı oluşturun ve mevcut hesapları yönetin.',
  'nkAdimlar' => ['Kullanıcı adı ve şifreyi girip hesabı oluşturun.', 'Hesap hemen giriş yapabilir.'],
])?>

  <?php if ($repaired > 0): ?>
    <div class="alert alert-success">Önceki yanlış kayıtlar düzeltildi: <strong><?=$repaired?></strong> hesabın durumu <code>OK</code> yapıldı.</div>
  <?php endif; ?>
  <?php if (empty($listOk)): ?>
    <div class="alert alert-danger">Oyun veritabanındaki <code>account.account</code> tablosu okunamadı. Sunucunun açık olduğunu kontrol edin.</div>
  <?php endif; ?>

  <div class="hk-stats">
    <?php foreach (['total' => 'Toplam hesap', 'active' => 'Aktif', 'blocked' => 'Engelli', 'today' => 'Bugün açılan'] as $key => $label): ?>
      <div class="hk-stat hk-stat-<?=$key?>">
        <span><?=$label?></span>
        <strong data-stat="<?=$key?>"><?=isset($stats[$key]) ? number_format($stats[$key], 0, ',', '.') : '—'?></strong>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (!$canAdd): ?>
    <div class="alert alert-warning">Hesap ekleme yetkiniz yok. Aşağıdaki listeyi görüntüleyebilirsiniz.</div>
  <?php else: ?>
  <div class="row g-3 mb-3">
    <div class="col-lg-7">
      <form id="hkForm" class="hk-card" autocomplete="off" novalidate>
        <div class="hk-head">
          <div class="hk-seg" role="tablist">
            <button type="button" class="active" data-mode="single">Tek hesap</button>
            <button type="button" data-mode="bulk">Toplu test hesabı</button>
          </div>
          <div class="hk-presets">
            <span>Hazır paket:</span>
            <button type="button" class="hk-chip" data-preset="0">Standart</button>
            <?php if ($isAdmin): ?>
              <button type="button" class="hk-chip hk-chip-vip" data-preset="7">VIP 7 gün</button>
              <button type="button" class="hk-chip hk-chip-vip" data-preset="30">VIP 30 gün</button>
            <?php endif; ?>
          </div>
        </div>

        <!-- TEK HESAP -->
        <div class="hk-section" data-pane="single">
          <div class="hk-title"><b>1</b> Giriş bilgileri</div>
          <div class="mb-3">
            <label class="form-label" for="hkLogin">Kullanıcı adı</label>
            <div class="input-group">
              <input type="text" class="form-control" id="hkLogin" name="login" maxlength="30" placeholder="ornekoyuncu" autocomplete="off" spellcheck="false">
              <button type="button" class="btn btn-outline-secondary" data-gen="login">Rastgele</button>
            </div>
            <div class="hk-hint" id="hkLoginHint">2–30 karakter · harf ve rakam önerilir</div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="hkPass">Şifre</label>
              <div class="input-group">
                <input type="password" class="form-control hk-mono" id="hkPass" name="password" maxlength="16" placeholder="4–16 karakter" autocomplete="new-password">
                <button type="button" class="btn btn-outline-secondary" data-toggle-pass>Göster</button>
              </div>
              <div class="hk-meter"><i id="hkMeter"></i></div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="hkPass2">Şifre tekrar</label>
              <input type="password" class="form-control hk-mono" id="hkPass2" name="password2" maxlength="16" placeholder="tekrar yazın" autocomplete="new-password">
              <div class="hk-hint" id="hkPassHint">&nbsp;</div>
            </div>
          </div>
          <button type="button" class="btn btn-outline-primary btn-sm mt-1" data-gen="password">Güçlü şifre üret</button>

          <div class="hk-title mt-4"><b>2</b> Kurtarma ve iletişim</div>
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label" for="hkSocial">Karakter silme kodu</label>
              <div class="input-group">
                <input type="text" class="form-control hk-mono" id="hkSocial" name="social_id" maxlength="7" inputmode="numeric" placeholder="otomatik">
                <button type="button" class="btn btn-outline-secondary" data-gen="social">Üret</button>
              </div>
              <div class="hk-hint">7 rakam · boşsa rastgele atanır</div>
            </div>
            <div class="col-md-7">
              <label class="form-label" for="hkEmail">E-posta</label>
              <input type="email" class="form-control" id="hkEmail" name="email" maxlength="64" placeholder="boşsa kullaniciadi@local.game">
            </div>
          </div>
        </div>

        <!-- TOPLU -->
        <div class="hk-section d-none" data-pane="bulk">
          <div class="hk-title"><b>1</b> Seri hesap tanımı</div>
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label" for="hkPrefix">Ön ek</label>
              <input type="text" class="form-control" id="hkPrefix" name="prefix" maxlength="24" value="test" spellcheck="false">
            </div>
            <div class="col-4 col-md-3">
              <label class="form-label" for="hkStart">İlk numara</label>
              <input type="number" class="form-control" id="hkStart" name="start" min="0" max="99999" value="1">
            </div>
            <div class="col-4 col-md-2">
              <label class="form-label" for="hkCount">Adet</label>
              <input type="number" class="form-control" id="hkCount" name="count" min="1" max="<?=(int)$maxBulk?>" value="10">
            </div>
            <div class="col-4 col-md-2">
              <label class="form-label" for="hkDigits">Hane</label>
              <input type="number" class="form-control" id="hkDigits" name="digits" min="1" max="5" value="3">
            </div>
          </div>
          <div class="hk-preview-line" id="hkBulkPreview"></div>

          <div class="row g-3 mt-0">
            <div class="col-md-6">
              <label class="form-label" for="hkPassMode">Şifreler</label>
              <select class="form-select" id="hkPassMode" name="password_mode">
                <option value="random" selected>Her hesaba ayrı rastgele şifre</option>
                <option value="same">Hepsine aynı şifre</option>
              </select>
            </div>
            <div class="col-md-6 d-none" id="hkBulkPassWrap">
              <label class="form-label" for="hkBulkPass">Ortak şifre</label>
              <div class="input-group">
                <input type="text" class="form-control hk-mono" id="hkBulkPass" maxlength="16" placeholder="4–16 karakter" autocomplete="off">
                <button type="button" class="btn btn-outline-secondary" data-gen="bulkpass">Üret</button>
              </div>
            </div>
          </div>
          <div class="hk-hint">En fazla <?=(int)$maxBulk?> hesap. Silme kodları rastgele atanır; kayıtlı adlar atlanır.</div>
        </div>

        <!-- ORTAK PAKET -->
        <div class="hk-section">
          <div class="hk-title"><b data-step>3</b> Durum ve başlangıç paketi</div>
          <label class="form-label">Hesap durumu</label>
          <div class="hk-status">
            <label><input type="radio" name="status" value="OK" checked><span class="ok">Aktif (OK)</span></label>
            <label><input type="radio" name="status" value="BLOCK"><span class="off">Engelli (BLOCK)</span></label>
          </div>

          <?php if ($isAdmin): ?>
          <div class="row g-3 mt-1">
            <?php foreach (['cash' => ['Ejderha Parası (EP)', [100, 1000, 10000]], 'mileage' => ['Ejderha Markası (EM)', [100, 500, 1000]]] as $field => $meta): ?>
              <div class="col-md-6">
                <label class="form-label" for="hk_<?=$field?>"><?=$meta[0]?></label>
                <input type="number" class="form-control" id="hk_<?=$field?>" name="<?=$field?>" min="0" max="<?=(int)$maxCoin?>" step="1" placeholder="0">
                <div class="hk-chips">
                  <?php foreach ($meta[1] as $amount): ?>
                    <button type="button" class="hk-chip" data-add="<?=$field?>" data-value="<?=$amount?>">+<?=number_format($amount, 0, ',', '.')?></button>
                  <?php endforeach; ?>
                  <button type="button" class="hk-chip" data-clear="<?=$field?>">Sıfırla</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="hk-vip">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <label class="form-label mb-0" for="hkDays">VIP / Premium süresi (gün)</label>
              <button type="button" class="hk-chip" id="hkPremiumAll">Tümünü seç</button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
              <input type="number" class="form-control hk-days" id="hkDays" name="premium_days" min="0" max="<?=(int)$maxDays?>" placeholder="0">
              <?php foreach ([7, 30, 90, 365] as $d): ?>
                <button type="button" class="hk-chip" data-days="<?=$d?>"><?=$d?> gün</button>
              <?php endforeach; ?>
            </div>
            <div class="hk-premiums">
              <?php foreach ($premiums as $col => $label): ?>
                <label title="account.<?=esc($col)?>">
                  <input type="checkbox" name="premiums[]" value="<?=esc($col)?>">
                  <span><?=esc($label)?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
          <?php else: ?>
            <div class="hk-hint mt-2">EP, Ejderha Markası ve premium tanımlama yalnızca tam yetkili yöneticiye açıktır.</div>
          <?php endif; ?>
        </div>

        <div class="hk-foot">
          <label class="form-check mb-0">
            <input type="checkbox" class="form-check-input" id="hkKeep">
            <span class="form-check-label">Kayıttan sonra paket ayarlarını koru</span>
          </label>
          <div class="d-flex gap-2 ms-auto">
            <button type="button" class="btn btn-outline-secondary" id="hkTemizle">Temizle</button>
            <button type="submit" class="btn btn-primary" id="hkKaydet">Hesabı oluştur</button>
          </div>
        </div>
      </form>
    </div>

    <div class="col-lg-5">
      <div class="hk-side">
        <div class="hk-card">
          <div class="hk-head">
            <div>
              <h3>Hesap kartı</h3>
              <p>Son açılan hesabın bilgileri</p>
            </div>
          </div>
          <div class="hk-section">
            <div id="hkCardEmpty" class="hk-empty">
              Hesap oluşturduğunuzda giriş bilgileri burada görünür.<br>
              Tek tıkla kopyalayıp oyuncuya gönderebilirsiniz.
            </div>
            <div id="hkCard" class="d-none">
              <dl class="hk-account" id="hkCardList"></dl>
              <button type="button" class="btn btn-primary w-100" id="hkCopyCard">Tüm bilgileri kopyala</button>
            </div>
          </div>
        </div>

        <div class="hk-card d-none" id="hkSession">
          <div class="hk-head">
            <div>
              <h3>Bu oturumda açılanlar <span class="hk-count" id="hkSessionCount">0</span></h3>
              <p>Şifreler veritabanında yalnızca hash olarak durur. Sayfadan çıkmadan kaydedin.</p>
            </div>
          </div>
          <div class="hk-session-list">
            <table class="table table-vcenter mb-0">
              <thead><tr><th>Kullanıcı</th><th>Şifre</th><th>Silme kodu</th><th></th></tr></thead>
              <tbody id="hkSessionBody"></tbody>
            </table>
          </div>
          <div class="hk-foot">
            <button type="button" class="btn btn-outline-primary btn-sm" id="hkCopyAll">Listeyi kopyala</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="hkCsv">CSV indir</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="hk-card">
    <div class="hk-head">
      <div>
        <h3>Son hesaplar</h3>
        <p id="hkListInfo">En son eklenen 30 hesap</p>
      </div>
      <input type="search" class="form-control hk-search" id="hkSearch" maxlength="64" placeholder="Kullanıcı adı veya e-posta ara" autocomplete="off">
    </div>
    <div class="table-responsive">
      <table class="table table-vcenter table-hover mb-0">
        <thead>
          <tr>
            <th>ID</th>
            <th>Kullanıcı</th>
            <th>E-posta</th>
            <th>Silme kodu</th>
            <th class="text-end">EP</th>
            <th class="text-end">EM</th>
            <th>Premium</th>
            <th>Durum</th>
            <th>Tarih</th>
          </tr>
        </thead>
        <tbody id="hkTbody"></tbody>
      </table>
    </div>
  </div>

  <script type="application/json" id="hkRecent"><?=json_encode($recent, $jsonFlags) ?: '[]'?></script>
</div>
<?=view('Static/Footer')?>
