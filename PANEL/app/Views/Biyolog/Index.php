<?= view('Static/Header') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/biyolog-pro.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/biyolog-pro.css') ?>">

<?php
$applyOptsHtml = '';
foreach ($applyTypes as $ak => $al) {
  $applyOptsHtml .= '<option value="' . (int)$ak . '">' . (int)$ak . ' - ' . htmlspecialchars((string)$al, ENT_QUOTES, 'UTF-8') . '</option>';
}
?>

<div class="container-xl bio-page">
  <!-- Sayfa Basligi -->
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col">
        <h2 class="page-title m-0">Biyolog Ayarları</h2>
      </div>
      <div class="col-auto d-flex align-items-center gap-2">
        <?php if (!empty($can['ekle'])): ?>
          <button type="button" class="btn btn-dark" id="btnYeniGorev">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="12" y1="5" x2="12" y2="19" /><line x1="5" y1="12" x2="19" y2="12" /></svg>
            Yeni Görev Ekle
          </button>
        <?php endif; ?>
        <?php if (!empty($can['gonder'])): ?>
          <button type="button" class="btn btn-primary" id="btnSunucuyaGonder">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-server-cog" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><rect x="3" y="4" width="18" height="8" rx="3"></rect><path d="M12 20h-6a3 3 0 0 1 -3 -3v-2a3 3 0 0 1 3 -3h10.5"></path><circle cx="18.001" cy="18" r="2"></circle><path d="M18.001 14.5v1.5"></path><path d="M18.001 20v1.5"></path><path d="M21.032 16.25l-1.299 .75"></path><path d="M16.27 19l-1.3 .75"></path><path d="M14.97 16.25l1.3 .75"></path><path d="M19.733 19l1.3 .75"></path><path d="M7 8v.01"></path><path d="M7 16v.01"></path></svg>
            Sunucuya Gönder
          </button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'biyolog',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Biyolog görevlerini ve ödüllerini düzenleyin.',
  'nkAdimlar' => ['Görev satırını düzenleyip kaydedin.', 'Kayıt sonrası otomatik **rebootsuz yenileme** tüm core’lara gönderilir.'],
])?>

  <!-- Ozet Kartlar -->
  <div class="bio-stats">
    <div class="bio-stat">
      <div>
        <small>Toplam Biyolog Görevi</small>
        <b id="stTotal"><?= (int)($stats['total_missions'] ?? 0) ?></b>
      </div>
      <div class="bio-stat-ico">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 9h4"/><path d="M10 3v6l-4 11a1 1 0 0 0 .93 1.37h10.14a1 1 0 0 0 .93 -1.37l-4 -11v-6"/></svg>
      </div>
    </div>
    <div class="bio-stat">
      <div>
        <small>Seçmeli Ödül Görevleri</small>
        <b id="stSelectable"><?= (int)($stats['selectable_count'] ?? 0) ?></b>
      </div>
      <div class="bio-stat-ico purple">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17.75l-6.172 3.245l1.179 -6.873l-5 -4.867l6.9 -1l3.086 -6.253l3.086 6.253l6.9 1l-5 4.867l1.179 6.873z"/></svg>
      </div>
    </div>
    <div class="bio-stat">
      <div>
        <small>Görevde Aktif Oyuncu</small>
        <b id="stPlayersActive"><?= (int)($stats['players_active'] ?? 0) ?></b>
      </div>
      <div class="bio-stat-ico warn">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg>
      </div>
    </div>
    <div class="bio-stat">
      <div>
        <small>Biyoloğu Bitiren Oyuncu</small>
        <b id="stPlayersDone"><?= (int)($stats['players_done'] ?? 0) ?></b>
      </div>
      <div class="bio-stat-ico ok">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9 12l2 2l4 -4"/></svg>
      </div>
    </div>
  </div>

  <!-- Sekmeler -->
  <div class="bio-tabs-wrap">
    <div class="bio-tabs" id="bioTabs">
      <button type="button" class="bio-tab active" data-tab="gorevler">
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/><path d="M9 12h6"/><path d="M9 16h6"/></svg>
        Görev Listesi
      </button>
      <button type="button" class="bio-tab" data-tab="ayarlar">
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06 .06a2 2 0 0 1 -2.83 2.83l-.06 -.06a1.65 1.65 0 0 0 -1.82 -.33a1.65 1.65 0 0 0 -1 1.51v.09a2 2 0 0 1 -4 0v-.09a1.65 1.65 0 0 0 -1 -1.51a1.65 1.65 0 0 0 -1.82 .33l-.06 .06a2 2 0 0 1 -2.83 -2.83l.06 -.06a1.65 1.65 0 0 0 .33 -1.82a1.65 1.65 0 0 0 -1.51 -1h-.09a2 2 0 0 1 0 -4h.09a1.65 1.65 0 0 0 1.51 -1a1.65 1.65 0 0 0 -.33 -1.82l-.06 -.06a2 2 0 0 1 2.83 -2.83l.06 .06a1.65 1.65 0 0 0 1.82 .33h.08a1.65 1.65 0 0 0 1 -1.51v-.09a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51a1.65 1.65 0 0 0 1.82 -.33l.06 -.06a2 2 0 0 1 2.83 2.83l-.06 .06a1.65 1.65 0 0 0 -.33 1.82v.08a1.65 1.65 0 0 0 1.51 1h.09a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0 -1.51 1z"/></svg>
        Özüt &amp; Süre Ayarları
      </button>
      <button type="button" class="bio-tab" data-tab="oyuncular">
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7" r="4"/><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/></svg>
        Oyuncu Biyolog Takibi
      </button>
    </div>
    <div class="pe-2 d-none d-md-block">
      <span class="text-muted small" id="bioStatusHint">Yapılan değişiklikler Sunucuya Gönder ile oyuna anlık yansır.</span>
    </div>
  </div>

  <!-- ===================== SEKME 1: GOREV LISTESI ===================== -->
  <div id="tab-gorevler" class="bio-tab-pane">
    <div class="bio-bar">
      <div class="bio-bar-left">
        <input type="text" class="form-control" id="mSearch" placeholder="Görev adı, seviye veya nesne ara..." style="width:260px">
        <select class="form-select" id="mFilter" style="width:auto">
          <option value="all">Tüm Görevler</option>
          <option value="classic">Klasik (Lv.30 – Lv.94)</option>
          <option value="selectable">Seçmeli Ödül (92-94 vb.)</option>
          <option value="soul">Ruh Taşı İsteyenler</option>
          <option value="timed">Bekleme Süreli Olanlar</option>
        </select>
      </div>
      <div class="bio-bar-right">
        <div class="bio-seg" id="mViewMode">
          <button type="button" data-mode="cards" class="on">Kartlar</button>
          <button type="button" data-mode="table">Tablo</button>
        </div>
      </div>
    </div>

    <div id="missionsContainer">
      <div class="text-center py-5 text-muted">Görevler yükleniyor...</div>
    </div>
  </div>

  <!-- ===================== SEKME 2: OZUT & SURE AYARLARI ===================== -->
  <div id="tab-ayarlar" class="bio-tab-pane" style="display:none">
    <form id="settingsForm">
      <div class="bio-set-grid">
        <!-- Genel & Sure Sifirlama -->
        <div class="card">
          <div class="card-header"><h3 class="card-title m-0">Sistem &amp; Süre Sıfırlama</h3></div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="setEnabled" checked>
                <span class="form-check-label fw-bold">Biyolog Sistemi Aktif</span>
              </label>
              <small class="text-muted">Kapatıldığında oyuncular geçici olarak biyolog teslimatı yapamaz.</small>
            </div>
            <div class="mb-3">
              <label class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="setInstantReset" checked>
                <span class="form-check-label fw-bold">Tek Tıkla Süre Sıfırlama / Özüt Kullanımı Aktif</span>
              </label>
              <small class="text-muted">Oyundaki biyolog penceresinden süre özütü veya biyolog özütü seçiliyse tek tıkla süre sıfırlanıp teslim edilir.</small>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold">Özüt Şans Artışı (+%)</label>
                <input type="number" class="form-control" id="setChanceBonus" min="0" max="100" value="100">
                <small class="text-muted">Araştırmacının Özütü / Biyolog Özütü geçme şansına bu oranı ekler.</small>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold">VIP Süre İndirimi (Saniye)</label>
                <input type="number" class="form-control" id="setVipReduce" min="0" value="900">
                <small class="text-muted">VIP etkisi olan oyuncularda bekleme süresinden düşülür (900 sn = 15 dk).</small>
              </div>
            </div>
          </div>
        </div>

        <!-- Ozut Esyalari -->
        <div class="card">
          <div class="card-header"><h3 class="card-title m-0">Özüt Eşyaları (İkonlu Seçici)</h3></div>
          <div class="card-body d-flex flex-column gap-3">
            <div>
              <label class="form-label fw-bold mb-1">1. Araştırmacının Özütü (Şans Artırıcı — Pencere Slot 1)</label>
              <div class="bio-picker" data-picker="setChanceItem">
                <div class="bio-ico-box"><img id="ico_setChanceItem" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_setChanceItem">Seçilmedi</div>
                  <div class="bio-picker-vnum" id="vnumLbl_setChanceItem">VNUM: 0</div>
                </div>
                <input type="hidden" id="setChanceItem" value="39023">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="setChanceItem">Seç</button>
              </div>
            </div>

            <div>
              <label class="form-label fw-bold mb-1">Alternatif Şans Özütü (Envanter Sağ Tık Uyumlu)</label>
              <div class="bio-picker" data-picker="setChanceItemAlt">
                <div class="bio-ico-box"><img id="ico_setChanceItemAlt" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_setChanceItemAlt">Seçilmedi</div>
                  <div class="bio-picker-vnum" id="vnumLbl_setChanceItemAlt">VNUM: 0</div>
                </div>
                <input type="hidden" id="setChanceItemAlt" value="71035">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="setChanceItemAlt">Seç</button>
              </div>
            </div>

            <div>
              <label class="form-label fw-bold mb-1">2. Süre Sıfırlama Özütü (Pencere Slot 2)</label>
              <div class="bio-picker" data-picker="setTimeItem">
                <div class="bio-ico-box"><img id="ico_setTimeItem" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_setTimeItem">Seçilmedi</div>
                  <div class="bio-picker-vnum" id="vnumLbl_setTimeItem">VNUM: 0</div>
                </div>
                <input type="hidden" id="setTimeItem" value="96053">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="setTimeItem">Seç</button>
              </div>
            </div>

            <div>
              <label class="form-label fw-bold mb-1">3. Biyolog Özütü — Süre + Şans (Pencere Slot 3)</label>
              <div class="bio-picker" data-picker="setFullItem">
                <div class="bio-ico-box"><img id="ico_setFullItem" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_setFullItem">Seçilmedi</div>
                  <div class="bio-picker-vnum" id="vnumLbl_setFullItem">VNUM: 0</div>
                </div>
                <input type="hidden" id="setFullItem" value="96054">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="setFullItem">Seç</button>
              </div>
            </div>
          </div>
          <?php if (!empty($can['duzenle'])): ?>
          <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary" id="btnAyarKaydet">Ayarları Kaydet</button>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>

  <!-- ===================== SEKME 3: OYUNCU BIYOLOG TAKIBI ===================== -->
  <div id="tab-oyuncular" class="bio-tab-pane" style="display:none">
    <div class="bio-bar">
      <div class="bio-bar-left">
        <input type="text" class="form-control" id="pSearch" placeholder="Karakter adı veya PID ara..." style="width:240px">
        <select class="form-select" id="pFilter" style="width:auto">
          <option value="all">Tüm Oyuncular</option>
          <option value="active">Aktif Görevdekiler</option>
          <option value="waiting">Seviye Bekleyenler</option>
          <option value="done">Tümünü Bitirenler</option>
          <option value="not_started">Başlamayanlar</option>
        </select>
        <button type="button" class="btn btn-outline-secondary" id="pRefresh">Yenile</button>
      </div>
      <div class="bio-bar-right">
        <span class="text-muted small" id="pSummary">0 oyuncu</span>
      </div>
    </div>

    <div class="bio-table-card">
      <div class="table-responsive">
        <table class="table bio-table table-hover">
          <thead>
            <tr>
              <th>Karakter</th>
              <th>Seviye</th>
              <th>Kaldığı Görev</th>
              <th>İlerleme</th>
              <th>Kalan Süre</th>
              <th>Durum</th>
              <?php if (!empty($can['duzenle'])): ?>
              <th class="text-end">Hızlı İşlemler</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody id="playersTbody">
            <tr><td colspan="7" class="text-center py-4 text-muted">Yükleniyor...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="p-3 d-flex align-items-center justify-content-between border-top" style="border-color:var(--bio-line)!important">
        <span class="small text-muted" id="pPageInfo"></span>
        <div class="btn-group" id="pPager"></div>
      </div>
    </div>
  </div>
</div>

<!-- ===================== GOREV EKLE / DUZENLE MODALI ===================== -->
<div class="modal modal-blur fade bio-modal" id="missionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="missionModalTitle">Biyolog Görevi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <form id="missionForm">
        <input type="hidden" id="fId" value="0">
        <div class="modal-body">
          <!-- Temel Bilgiler -->
          <div class="row g-3 mb-3">
            <div class="col-md-2">
              <label class="form-label fw-bold">Sıra No</label>
              <input type="number" class="form-control" id="fOrder" min="1" required>
            </div>
            <div class="col-md-5">
              <label class="form-label fw-bold">Görev Adı</label>
              <input type="text" class="form-control" id="fTitle" placeholder="Örn: Ork Dişi" required>
            </div>
            <div class="col-md-2">
              <label class="form-label fw-bold">Görev Seviyesi</label>
              <input type="number" class="form-control" id="fLevel" min="1" max="250" value="30" required>
            </div>
            <div class="col-md-3 d-flex flex-column justify-content-end gap-1">
              <label class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" id="fSelectable">
                <span class="form-check-label fw-bold">Seçmeli Ödül (92-94 tipi)</span>
              </label>
              <label class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" id="fActive" checked>
                <span class="form-check-label">Görev Aktif</span>
              </label>
            </div>
          </div>

          <hr class="my-3">

          <!-- Istenen Nesne, Ruh Tasi ve Hediye Esya -->
          <div class="row g-3 mb-3">
            <div class="col-lg-4">
              <label class="form-label fw-bold">İstenen Nesne *</label>
              <div class="bio-picker">
                <div class="bio-ico-box"><img id="ico_fItem" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_fItem">Nesne seçilmedi</div>
                  <div class="bio-picker-vnum" id="vnumLbl_fItem">VNUM: 0</div>
                </div>
                <input type="hidden" id="fItem" value="0">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="fItem">Seç</button>
              </div>
            </div>

            <div class="col-lg-4">
              <label class="form-label fw-bold">Ruh Taşı VNUM (Opsiyonel)</label>
              <div class="bio-picker">
                <div class="bio-ico-box"><img id="ico_fSoul" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_fSoul">Ruh taşı yok</div>
                  <div class="bio-picker-vnum" id="vnumLbl_fSoul">VNUM: 0</div>
                </div>
                <input type="hidden" id="fSoul" value="0">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="fSoul">Seç</button>
                <button type="button" class="btn btn-sm btn-outline-danger bio-clear-btn" data-target="fSoul" title="Temizle">×</button>
              </div>
            </div>

            <div class="col-lg-4">
              <label class="form-label fw-bold">Hediye Kutu / Eşya (Opsiyonel)</label>
              <div class="bio-picker">
                <div class="bio-ico-box"><img id="ico_fRewardItem" src="" alt="" style="visibility:hidden" onerror="this.style.visibility='hidden'"></div>
                <div class="bio-picker-info">
                  <div class="bio-picker-name" id="name_fRewardItem">Hediye eşya yok</div>
                  <div class="bio-picker-vnum" id="vnumLbl_fRewardItem">VNUM: 0</div>
                </div>
                <input type="hidden" id="fRewardItem" value="0">
                <button type="button" class="btn btn-sm btn-outline-primary bio-pick-btn" data-target="fRewardItem">Seç</button>
                <button type="button" class="btn btn-sm btn-outline-danger bio-clear-btn" data-target="fRewardItem" title="Temizle">×</button>
              </div>
            </div>
          </div>

          <!-- Adet, Bekleme Suresi, Gecme Sansi, Ruh Tasi Dusme Sansi -->
          <div class="row g-3 mb-3">
            <div class="col-md-2">
              <label class="form-label fw-bold">İstenen Adet</label>
              <input type="number" class="form-control" id="fCount" min="1" max="10000" value="10" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold">Bekleme Süresi</label>
              <div class="input-group">
                <select class="form-select" id="fCoolMode" style="max-width:130px">
                  <option value="none">Süresiz</option>
                  <option value="min">Dakika</option>
                  <option value="sec">Saniye</option>
                </select>
                <input type="number" class="form-control" id="fCoolVal" min="0" value="0" disabled>
              </div>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold">Geçme Şansı (%)</label>
              <input type="number" class="form-control" id="fChance" min="0" max="100" value="100" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold">Ruh Taşı Düşme Şansı (%)</label>
              <input type="number" class="form-control" id="fSoulDrop" min="0" max="100" value="15">
            </div>
          </div>

          <hr class="my-3">

          <!-- Odul Efsunlari -->
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h4 class="m-0 fw-bold">Kalıcı Ödül Efsunları</h4>
            <small class="text-muted" id="fBonusHint">Görev tamamlandığında tanımlı tüm bonuslar karaktere kalıcı olarak eklenir.</small>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-bold">1. Kalıcı Bonus</label>
              <div class="input-group">
                <select class="form-select" id="fAffType1"><?= $applyOptsHtml ?></select>
                <input type="number" class="form-control" id="fAffVal1" value="0" style="max-width:110px" placeholder="Değer">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">2. Kalıcı Bonus</label>
              <div class="input-group">
                <select class="form-select" id="fAffType2"><?= $applyOptsHtml ?></select>
                <input type="number" class="form-control" id="fAffVal2" value="0" style="max-width:110px" placeholder="Değer">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">3. Kalıcı Bonus</label>
              <div class="input-group">
                <select class="form-select" id="fAffType3"><?= $applyOptsHtml ?></select>
                <input type="number" class="form-control" id="fAffVal3" value="0" style="max-width:110px" placeholder="Değer">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold">4. Kalıcı Bonus (Opsiyonel — örn. Lv.85 4. Sınıf)</label>
              <div class="input-group">
                <select class="form-select" id="fAffType4"><?= $applyOptsHtml ?></select>
                <input type="number" class="form-control" id="fAffVal4" value="0" style="max-width:110px" placeholder="Değer">
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn" data-bs-dismiss="modal">İptal</button>
          <button type="submit" class="btn btn-primary" id="btnMissionSave">Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ===================== IKONLU ESYA SECICI MODALI ===================== -->
<div class="modal modal-blur fade bio-modal bio-top" id="itemPickerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Eşya Seç (İkonlu)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <div class="input-group mb-3">
          <input type="text" class="form-control" id="pickerSearch" placeholder="Eşya adı veya VNUM yazın (örn: 30006, Ork Dişi)...">
          <button type="button" class="btn btn-primary" id="pickerSearchBtn">Ara</button>
        </div>
        <div class="bio-search-results" id="pickerResults">
          <div class="text-center text-muted py-4">Aramak için eşya adı veya VNUM girin.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ===================== OYUNCU GOREVE ATA MODALI ===================== -->
<div class="modal modal-blur fade bio-modal" id="playerAssignModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="paTitle">Oyuncuyu Göreve Ata</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="paPid" value="0">
        <label class="form-label fw-bold">Hedef Biyolog Görevi</label>
        <select class="form-select" id="paMissionSelect"></select>
        <small class="text-muted d-block mt-2">Oyuncu çevrimiçi ise biyolog penceresi anlık güncellenir.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" data-bs-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="paConfirm">Uygula</button>
      </div>
    </div>
  </div>
</div>

<?= view('Static/Footer') ?>

<script>
(function(){
  const BASE = "<?= rtrim(base_url(), '/') ?>/";
  const CAN = <?= json_encode($can) ?>;
  let CSRF_NAME = "<?= csrf_token() ?>";
  let CSRF_HASH = "<?= csrf_hash() ?>";

  let MISSIONS = [];
  let NEXT_ORDER = 1;
  let VIEW_MODE = 'cards';
  let PICKER_TARGET = '';
  let PLAYER_PAGE = 1;

  function esc(s){
    return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  function toast(ok, msg){
    if (window.Swal) {
      Swal.fire({
        icon: ok ? 'success' : 'error',
        title: ok ? 'Başarılı' : 'Hata',
        text: msg,
        confirmButtonText: 'Tamam'
      });
    } else {
      alert(msg);
    }
  }

  async function apiGet(url){
    const r = await fetch(BASE + url, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH }
    });
    const j = await r.json();
    if (j && j.csrf_hash) CSRF_HASH = j.csrf_hash;
    return j;
  }

  async function apiPost(url, obj){
    const fd = new FormData();
    Object.keys(obj || {}).forEach(k => fd.append(k, obj[k]));
    fd.append(CSRF_NAME, CSRF_HASH);
    const r = await fetch(BASE + url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH }
    });
    const j = await r.json();
    if (j && j.csrf_hash) CSRF_HASH = j.csrf_hash;
    return j;
  }

  function fmtDuration(sec){
    sec = parseInt(sec, 10) || 0;
    if (sec <= 0) return 'Süresiz';
    if (sec < 60) return sec + ' sn';
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    let out = [];
    if (h > 0) out.push(h + ' sa');
    if (m > 0) out.push(m + ' dk');
    if (s > 0 && h === 0) out.push(s + ' sn');
    return out.join(' ');
  }

  function setPickerValue(fieldId, vnum, name, icon){
    vnum = parseInt(vnum, 10) || 0;
    const inp = document.getElementById(fieldId);
    const img = document.getElementById('ico_' + fieldId);
    const nm  = document.getElementById('name_' + fieldId);
    const vl  = document.getElementById('vnumLbl_' + fieldId);
    if (inp) inp.value = vnum;
    if (vl) vl.textContent = 'VNUM: ' + vnum;
    if (nm) nm.textContent = vnum > 0 ? (name || ('Eşya #' + vnum)) : 'Seçilmedi';
    if (img) {
      if (vnum > 0 && icon) {
        img.src = icon;
        img.style.visibility = 'visible';
      } else {
        img.removeAttribute('src');
        img.style.visibility = 'hidden';
      }
    }
  }

  // ===================== SEKMELER =====================
  document.querySelectorAll('#bioTabs .bio-tab').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#bioTabs .bio-tab').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const tab = btn.getAttribute('data-tab');
      document.querySelectorAll('.bio-tab-pane').forEach(p => p.style.display = 'none');
      document.getElementById('tab-' + tab).style.display = '';
      if (tab === 'ayarlar') loadSettings();
      if (tab === 'oyuncular') loadPlayers(1);
    });
  });

  // ===================== GOREV LISTESI =====================
  async function loadMissions(){
    try {
      const j = await apiGet('Biyolog/Liste');
      if (!j.ok) {
        document.getElementById('missionsContainer').innerHTML = '<div class="alert alert-danger">' + esc(j.error || 'Hata') + '</div>';
        return;
      }
      MISSIONS = j.missions || [];
      NEXT_ORDER = j.next_order || (MISSIONS.length + 1);
      if (j.stats) {
        document.getElementById('stTotal').textContent = j.stats.total_missions;
        document.getElementById('stSelectable').textContent = j.stats.selectable_count;
        document.getElementById('stPlayersActive').textContent = j.stats.players_active;
        document.getElementById('stPlayersDone').textContent = j.stats.players_done;
      }
      rebuildPlayerFilterMissions();
      renderMissions();
    } catch (e) {
      document.getElementById('missionsContainer').innerHTML = '<div class="alert alert-danger">Görevler yüklenirken hata oluştu.</div>';
    }
  }

  function rebuildPlayerFilterMissions(){
    const pf = document.getElementById('pFilter');
    const curVal = pf.value;
    pf.querySelectorAll('option[data-dyn="1"]').forEach(o => o.remove());
    MISSIONS.forEach(m => {
      const opt = document.createElement('option');
      opt.value = 'order:' + m.mission_order;
      opt.textContent = 'Görev #' + m.mission_order + ' (Lv.' + m.level + ' ' + m.title + ')';
      opt.setAttribute('data-dyn', '1');
      pf.appendChild(opt);
    });
    if ([...pf.options].some(o => o.value === curVal)) pf.value = curVal;

    const sel = document.getElementById('paMissionSelect');
    sel.innerHTML = '';
    MISSIONS.forEach(m => {
      const opt = document.createElement('option');
      opt.value = m.mission_order;
      opt.textContent = '#' + m.mission_order + ' — Lv.' + m.level + ' ' + m.title;
      sel.appendChild(opt);
    });
  }

  function getFilteredMissions(){
    const q = (document.getElementById('mSearch').value || '').trim().toLowerCase();
    const flt = document.getElementById('mFilter').value;
    return MISSIONS.filter(m => {
      if (flt === 'classic' && m.level > 94) return false;
      if (flt === 'selectable' && !m.is_selectable) return false;
      if (flt === 'soul' && m.soul_vnum <= 0) return false;
      if (flt === 'timed' && m.cool_time <= 0) return false;
      if (q) {
        const hay = [m.title, m.level, m.item_vnum, m.item_name, m.soul_name, m.mission_order].join(' ').toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }

  function renderMissions(){
    const list = getFilteredMissions();
    const wrap = document.getElementById('missionsContainer');
    if (!list.length) {
      wrap.innerHTML = '<div class="bio-table-card p-5 text-center text-muted">Filtreye uyan biyolog görevi bulunamadı.</div>';
      return;
    }

    if (VIEW_MODE === 'cards') {
      let html = '<div class="bio-grid">';
      list.forEach(m => {
        const bonusesHtml = m.bonuses.length
          ? m.bonuses.map(b => '<span class="bio-bonus-pill ' + (m.is_selectable ? 'sel' : '') + '">' + (m.is_selectable ? (b.slot + '. ') : '') + esc(b.label) + '</span>').join('')
          : '<span class="text-muted small">Ödül bonusu tanımlanmamış</span>';

        const soulBlock = m.soul_vnum > 0
          ? `<div class="bio-item-row">
               <div class="bio-ico-box"><img src="${esc(m.soul_icon)}" alt="" onerror="this.style.visibility='hidden'"></div>
               <div class="bio-item-meta">
                 <div class="bio-item-name">${esc(m.soul_name || ('Ruh Taşı #' + m.soul_vnum))}</div>
                 <div class="bio-item-sub">Ruh Taşı VNUM: ${m.soul_vnum} · Düşme: %${m.soul_drop_chance}</div>
               </div>
             </div>`
          : `<div class="text-muted small px-1">Ruh taşı aşaması yok</div>`;

        html += `
        <div class="bio-card ${m.active ? '' : 'inactive'}">
          <div class="bio-card-head">
            <div class="bio-card-title-wrap">
              <span class="bio-lv-badge">Lv. ${m.level}</span>
              <div style="min-width:0">
                <div class="bio-card-title">${esc(m.title)}</div>
                <div class="bio-order-tag">Görev #${m.mission_order}${m.active ? '' : ' · Pasif'}</div>
              </div>
            </div>
            ${m.is_selectable ? '<span class="bio-pill bio-pill-sel">Seçmeli Ödül</span>' : '<span class="bio-pill bio-pill-ok">Kalıcı Ödül</span>'}
          </div>
          <div class="bio-card-body">
            <div class="bio-item-row">
              <div class="bio-ico-box"><img src="${esc(m.item_icon)}" alt="" onerror="this.style.visibility='hidden'"></div>
              <div class="bio-item-meta">
                <div class="bio-item-name">${esc(m.item_name || ('Nesne #' + m.item_vnum))}</div>
                <div class="bio-item-sub">İstenen Nesne · VNUM: ${m.item_vnum}</div>
              </div>
            </div>
            ${soulBlock}
            <div class="bio-kv-row">
              <div class="bio-kv"><small>Adet</small><b>${m.req_count}</b></div>
              <div class="bio-kv"><small>Bekleme</small><b>${esc(fmtDuration(m.cool_time))}</b></div>
              <div class="bio-kv"><small>Geçme</small><b>%${m.chance}</b></div>
            </div>
            <div>
              <div class="small fw-bold text-muted mb-1">${m.is_selectable ? 'Seçilebilir Ödüller (Oyuncu 1 tanesini seçer)' : 'Ödül Efsunları'}</div>
              <div class="bio-bonus-list">${bonusesHtml}</div>
            </div>
          </div>
          <div class="bio-card-foot">
            <span class="small text-muted">${m.reward_item_vnum > 0 ? ('Hediye: ' + esc(m.reward_item_name || m.reward_item_vnum)) : ''}</span>
            <div class="d-flex gap-2">
              ${CAN.duzenle ? `<button type="button" class="btn btn-sm btn-primary btn-edit-m" data-id="${m.id}">Düzenle</button>` : ''}
              ${CAN.sil ? `<button type="button" class="btn btn-sm btn-outline-danger btn-del-m" data-id="${m.id}" data-title="${esc(m.title)}">Sil</button>` : ''}
            </div>
          </div>
        </div>`;
      });
      html += '</div>';
      wrap.innerHTML = html;
    } else {
      let html = `<div class="bio-table-card"><div class="table-responsive"><table class="table bio-table table-hover">
        <thead><tr>
          <th>#</th><th>Görev</th><th>İstenen Nesne</th><th>Adet</th><th>Bekleme</th><th>Şans</th><th>Ruh Taşı</th><th>Ödül Efsunları</th><th class="text-end">İşlem</th>
        </tr></thead><tbody>`;
      list.forEach(m => {
        const bStr = m.bonuses.map(b => '<span class="bio-bonus-pill ' + (m.is_selectable ? 'sel' : '') + '">' + esc(b.label) + '</span>').join(' ');
        html += `<tr>
          <td><b>${m.mission_order}</b></td>
          <td><span class="bio-lv-badge me-1">Lv.${m.level}</span> <b>${esc(m.title)}</b> ${m.is_selectable ? '<span class="bio-pill bio-pill-sel ms-1">Seçmeli</span>' : ''}</td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="bio-ico-box" style="width:32px;height:32px"><img src="${esc(m.item_icon)}" style="max-width:26px;max-height:26px" onerror="this.style.visibility='hidden'"></div>
              <span>${esc(m.item_name || m.item_vnum)} <small class="text-muted">(${m.item_vnum})</small></span>
            </div>
          </td>
          <td><b>${m.req_count}</b></td>
          <td>${esc(fmtDuration(m.cool_time))}</td>
          <td><b>%${m.chance}</b></td>
          <td>${m.soul_vnum > 0 ? (esc(m.soul_name || m.soul_vnum) + ' <small class="text-muted">(%' + m.soul_drop_chance + ')</small>') : '<span class="text-muted">—</span>'}</td>
          <td><div class="bio-bonus-list">${bStr || '—'}</div></td>
          <td class="text-end text-nowrap">
            ${CAN.duzenle ? `<button type="button" class="btn btn-sm btn-primary btn-edit-m" data-id="${m.id}">Düzenle</button>` : ''}
            ${CAN.sil ? `<button type="button" class="btn btn-sm btn-outline-danger ms-1 btn-del-m" data-id="${m.id}" data-title="${esc(m.title)}">Sil</button>` : ''}
          </td>
        </tr>`;
      });
      html += '</tbody></table></div></div>';
      wrap.innerHTML = html;
    }

    wrap.querySelectorAll('.btn-edit-m').forEach(b => b.addEventListener('click', () => openMissionModal(parseInt(b.dataset.id, 10))));
    wrap.querySelectorAll('.btn-del-m').forEach(b => b.addEventListener('click', () => deleteMission(parseInt(b.dataset.id, 10), b.dataset.title)));
  }

  document.getElementById('mSearch').addEventListener('input', renderMissions);
  document.getElementById('mFilter').addEventListener('change', renderMissions);
  document.querySelectorAll('#mViewMode button').forEach(b => {
    b.addEventListener('click', () => {
      document.querySelectorAll('#mViewMode button').forEach(x => x.classList.remove('on'));
      b.classList.add('on');
      VIEW_MODE = b.dataset.mode;
      renderMissions();
    });
  });

  // ===================== EVRENSEL MODAL YARDIMCILARI (Tabler / Bootstrap 4-5 uyumlu) =====================
  function openModal(el){
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
      if (typeof window.bootstrap.Modal.getOrCreateInstance === 'function') {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
      } else {
        (window.bootstrap.Modal.getInstance(el) || new window.bootstrap.Modal(el)).show();
      }
      return;
    }
    if (window.jQuery && jQuery.fn && typeof jQuery.fn.modal === 'function') {
      jQuery(el).modal('show');
      return;
    }
    el.classList.add('show');
    el.style.display = 'block';
    el.removeAttribute('aria-hidden');
  }

  function closeModal(el){
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
      var inst = typeof window.bootstrap.Modal.getInstance === 'function' ? window.bootstrap.Modal.getInstance(el) : null;
      if (inst) { inst.hide(); return; }
    }
    if (window.jQuery && jQuery.fn && typeof jQuery.fn.modal === 'function') {
      jQuery(el).modal('hide');
      return;
    }
    el.classList.remove('show');
    el.style.display = 'none';
    el.setAttribute('aria-hidden', 'true');
  }

  function isSwalConfirmed(r){
    return !!(r && (r.isConfirmed === true || (r.value !== undefined && r.value !== false && r.value !== null && !r.dismiss)));
  }

  // ===================== GOREV MODAL =====================
  const missionModalEl = document.getElementById('missionModal');
  const missionModal = () => ({ show: () => openModal(missionModalEl), hide: () => closeModal(missionModalEl) });

  document.getElementById('fCoolMode').addEventListener('change', function(){
    const v = document.getElementById('fCoolVal');
    if (this.value === 'none') {
      v.value = 0;
      v.disabled = true;
    } else {
      v.disabled = false;
      if (parseInt(v.value, 10) <= 0) v.value = this.value === 'min' ? 15 : 60;
    }
  });

  document.getElementById('fSelectable').addEventListener('change', function(){
    document.getElementById('fBonusHint').textContent = this.checked
      ? 'Seçmeli Ödül aktif: Oyuncu görev bitiminde 1., 2. veya 3. bonus seçeneklerinden birini seçer.'
      : 'Görev tamamlandığında tanımlı tüm bonuslar karaktere kalıcı olarak eklenir.';
  });

  function openMissionModal(id){
    const m = id > 0 ? MISSIONS.find(x => x.id === id) : null;
    document.getElementById('missionModalTitle').textContent = m ? ('Görevi Düzenle — Lv.' + m.level + ' ' + m.title) : 'Yeni Biyolog Görevi Ekle';
    document.getElementById('fId').value = m ? m.id : 0;
    document.getElementById('fOrder').value = m ? m.mission_order : NEXT_ORDER;
    document.getElementById('fTitle').value = m ? m.title : '';
    document.getElementById('fLevel').value = m ? m.level : 30;
    document.getElementById('fCount').value = m ? m.req_count : 10;
    document.getElementById('fChance').value = m ? m.chance : 100;
    document.getElementById('fSoulDrop').value = m ? m.soul_drop_chance : 15;
    document.getElementById('fSelectable').checked = m ? !!m.is_selectable : false;
    document.getElementById('fActive').checked = m ? !!m.active : true;
    document.getElementById('fSelectable').dispatchEvent(new Event('change'));

    const ct = m ? (parseInt(m.cool_time, 10) || 0) : 0;
    const cm = document.getElementById('fCoolMode');
    const cv = document.getElementById('fCoolVal');
    if (ct <= 0) {
      cm.value = 'none'; cv.value = 0; cv.disabled = true;
    } else if (ct % 60 === 0) {
      cm.value = 'min'; cv.value = ct / 60; cv.disabled = false;
    } else {
      cm.value = 'sec'; cv.value = ct; cv.disabled = false;
    }

    setPickerValue('fItem', m ? m.item_vnum : 0, m ? m.item_name : '', m ? m.item_icon : '');
    setPickerValue('fSoul', m ? m.soul_vnum : 0, m ? m.soul_name : '', m ? m.soul_icon : '');
    setPickerValue('fRewardItem', m ? m.reward_item_vnum : 0, m ? m.reward_item_name : '', m ? m.reward_item_icon : '');

    document.getElementById('fAffType1').value = m ? m.aff_type : 0;
    document.getElementById('fAffVal1').value  = m ? m.aff_value : 0;
    document.getElementById('fAffType2').value = m ? m.aff_type2 : 0;
    document.getElementById('fAffVal2').value  = m ? m.aff_value2 : 0;
    document.getElementById('fAffType3').value = m ? m.aff_type3 : 0;
    document.getElementById('fAffVal3').value  = m ? m.aff_value3 : 0;
    document.getElementById('fAffType4').value = m ? m.aff_type4 : 0;
    document.getElementById('fAffVal4').value  = m ? m.aff_value4 : 0;

    missionModal().show();
  }

  const btnYeni = document.getElementById('btnYeniGorev');
  if (btnYeni) btnYeni.addEventListener('click', () => openMissionModal(0));

  document.getElementById('missionForm').addEventListener('submit', async function(ev){
    ev.preventDefault();
    const btn = document.getElementById('btnMissionSave');
    btn.disabled = true;
    try {
      const payload = {
        id: document.getElementById('fId').value,
        mission_order: document.getElementById('fOrder').value,
        title: document.getElementById('fTitle').value,
        level: document.getElementById('fLevel').value,
        item_vnum: document.getElementById('fItem').value,
        soul_vnum: document.getElementById('fSoul').value,
        soul_drop_chance: document.getElementById('fSoulDrop').value,
        reward_item_vnum: document.getElementById('fRewardItem').value,
        req_count: document.getElementById('fCount').value,
        cool_mode: document.getElementById('fCoolMode').value,
        cool_val: document.getElementById('fCoolVal').value,
        chance: document.getElementById('fChance').value,
        is_selectable: document.getElementById('fSelectable').checked ? 1 : 0,
        active: document.getElementById('fActive').checked ? 1 : 0,
        aff_type: document.getElementById('fAffType1').value,
        aff_value: document.getElementById('fAffVal1').value,
        aff_type2: document.getElementById('fAffType2').value,
        aff_value2: document.getElementById('fAffVal2').value,
        aff_type3: document.getElementById('fAffType3').value,
        aff_value3: document.getElementById('fAffVal3').value,
        aff_type4: document.getElementById('fAffType4').value,
        aff_value4: document.getElementById('fAffVal4').value,
        aff_type5: 0,
        aff_value5: 0,
      };
      const j = await apiPost('Biyolog/Kaydet', payload);
      if (j.ok) {
        missionModal().hide();
        toast(true, j.message || 'Kaydedildi');
        loadMissions();
      } else {
        toast(false, j.error || 'Kaydedilemedi');
      }
    } catch (e) {
      toast(false, 'İstek hatası');
    } finally {
      btn.disabled = false;
    }
  });

  async function deleteMission(id, title){
    let confirmed = false;
    if (window.Swal) {
      const r = await Swal.fire({
        icon: 'warning',
        title: 'Görevi Sil',
        text: '"' + title + '" görevini silmek istediğinize emin misiniz?',
        showCancelButton: true,
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
      });
      confirmed = isSwalConfirmed(r);
    } else {
      confirmed = confirm('"' + title + '" görevini silmek istediğinize emin misiniz?');
    }
    if (!confirmed) return;
    const j = await apiPost('Biyolog/Sil', { id });
    if (j.ok) {
      toast(true, j.message || 'Silindi');
      loadMissions();
    } else {
      toast(false, j.error || 'Silinemedi');
    }
  }

  // ===================== IKONLU ESYA SECICI =====================
  const pickerModalEl = document.getElementById('itemPickerModal');
  const pickerModal = () => ({ show: () => openModal(pickerModalEl), hide: () => closeModal(pickerModalEl) });

  // Ic ice modal acildiginda backdrop ustte dursun ve kapaninca missionModal scrollu bozulmasin
  if (window.jQuery) {
    jQuery(pickerModalEl).on('shown.bs.modal', function(){
      var bds = document.querySelectorAll('.modal-backdrop');
      if (bds.length > 1) {
        bds[bds.length - 1].style.zIndex = '20070';
      }
    });
    jQuery(pickerModalEl).on('hidden.bs.modal', function(){
      if (missionModalEl && missionModalEl.classList.contains('show')) {
        document.body.classList.add('modal-open');
      }
    });
  }

  document.querySelectorAll('.bio-pick-btn').forEach(b => {
    b.addEventListener('click', () => {
      PICKER_TARGET = b.dataset.target;
      document.getElementById('pickerSearch').value = '';
      pickerModal().show();
      searchPickerItems('');
      setTimeout(() => document.getElementById('pickerSearch').focus(), 250);
    });
  });

  document.querySelectorAll('.bio-clear-btn').forEach(b => {
    b.addEventListener('click', () => setPickerValue(b.dataset.target, 0, '', ''));
  });

  async function searchPickerItems(q){
    const box = document.getElementById('pickerResults');
    box.innerHTML = '<div class="text-center text-muted py-3">Aranıyor...</div>';
    try {
      const j = await apiGet('Biyolog/EsyaAra?q=' + encodeURIComponent(q));
      const items = j.items || [];
      if (!items.length) {
        box.innerHTML = '<div class="text-center text-muted py-3">Eşya bulunamadı.</div>';
        return;
      }
      box.innerHTML = items.map(it => `
        <div class="bio-search-row" data-vnum="${it.vnum}" data-name="${esc(it.name)}" data-icon="${esc(it.icon)}">
          <div class="bio-ico-box"><img src="${esc(it.icon)}" alt="" onerror="this.style.visibility='hidden'"></div>
          <div class="bio-picker-info">
            <div class="bio-picker-name">${esc(it.name || ('Eşya #' + it.vnum))}</div>
            <div class="bio-picker-vnum">VNUM: ${it.vnum}</div>
          </div>
          <span class="btn btn-sm btn-outline-primary">Seç</span>
        </div>
      `).join('');
      box.querySelectorAll('.bio-search-row').forEach(row => {
        row.addEventListener('click', () => {
          setPickerValue(PICKER_TARGET, row.dataset.vnum, row.dataset.name, row.dataset.icon);
          pickerModal().hide();
        });
      });
    } catch (e) {
      box.innerHTML = '<div class="text-danger text-center py-3">Arama hatası.</div>';
    }
  }

  let pickerTimer = null;
  document.getElementById('pickerSearch').addEventListener('input', function(){
    clearTimeout(pickerTimer);
    pickerTimer = setTimeout(() => searchPickerItems(this.value.trim()), 260);
  });
  document.getElementById('pickerSearchBtn').addEventListener('click', () => {
    searchPickerItems(document.getElementById('pickerSearch').value.trim());
  });

  // ===================== OZUT & SURE AYARLARI =====================
  async function loadSettings(){
    try {
      const j = await apiGet('Biyolog/AyarGetir');
      if (!j.ok) return;
      const s = j.settings;
      const it = j.items || {};
      document.getElementById('setEnabled').checked = !!s.enabled;
      document.getElementById('setInstantReset').checked = !!s.allow_instant_reset;
      document.getElementById('setChanceBonus').value = s.chance_bonus_pct;
      document.getElementById('setVipReduce').value = s.vip_cooldown_reduce_sec;

      const c1 = it[s.chance_item_vnum] || {};
      const c2 = it[s.chance_item_alt_vnum] || {};
      const t1 = it[s.time_reset_item_vnum] || {};
      const f1 = it[s.full_elixir_item_vnum] || {};

      setPickerValue('setChanceItem', s.chance_item_vnum, c1.name, c1.icon);
      setPickerValue('setChanceItemAlt', s.chance_item_alt_vnum, c2.name, c2.icon);
      setPickerValue('setTimeItem', s.time_reset_item_vnum, t1.name, t1.icon);
      setPickerValue('setFullItem', s.full_elixir_item_vnum, f1.name, f1.icon);
    } catch (e) {}
  }

  document.getElementById('settingsForm').addEventListener('submit', async function(ev){
    ev.preventDefault();
    const btn = document.getElementById('btnAyarKaydet');
    if (btn) btn.disabled = true;
    try {
      const j = await apiPost('Biyolog/AyarKaydet', {
        enabled: document.getElementById('setEnabled').checked ? 1 : 0,
        allow_instant_reset: document.getElementById('setInstantReset').checked ? 1 : 0,
        chance_bonus_pct: document.getElementById('setChanceBonus').value,
        vip_cooldown_reduce_sec: document.getElementById('setVipReduce').value,
        chance_item_vnum: document.getElementById('setChanceItem').value,
        chance_item_alt_vnum: document.getElementById('setChanceItemAlt').value,
        time_reset_item_vnum: document.getElementById('setTimeItem').value,
        full_elixir_item_vnum: document.getElementById('setFullItem').value,
      });
      toast(!!j.ok, j.ok ? j.message : (j.error || 'Hata'));
    } finally {
      if (btn) btn.disabled = false;
    }
  });

  // ===================== OYUNCU BIYOLOG TAKIBI =====================
  async function loadPlayers(page){
    PLAYER_PAGE = page || 1;
    const q = document.getElementById('pSearch').value.trim();
    const filter = document.getElementById('pFilter').value;
    const tb = document.getElementById('playersTbody');
    tb.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Yükleniyor...</td></tr>';
    try {
      const j = await apiGet('Biyolog/Oyuncular?page=' + PLAYER_PAGE + '&per_page=25&q=' + encodeURIComponent(q) + '&filter=' + encodeURIComponent(filter));
      if (!j.ok) {
        tb.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">' + esc(j.error || 'Hata') + '</td></tr>';
        return;
      }
      document.getElementById('pSummary').textContent = (j.total || 0) + ' oyuncu';
      const rows = j.players || [];
      if (!rows.length) {
        tb.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Kayıt bulunamadı.</td></tr>';
      } else {
        tb.innerHTML = rows.map(p => {
          const pct = p.status_code === 'done' ? 100 : (p.req_count > 0 ? Math.min(100, Math.round((p.verilen / p.req_count) * 100)) : 0);
          const pillCls = p.status_code === 'done' ? 'bio-pill-ok' : (p.status_code === 'active' ? 'bio-pill-warn' : 'bio-pill-mute');
          const progHtml = p.status_code === 'active'
            ? `<div class="small fw-bold">${p.verilen} / ${p.req_count}${p.ruhtasi ? ' · Ruh Taşı' : ''}</div><div class="bio-prog"><span style="width:${pct}%"></span></div>`
            : (p.status_code === 'done' ? '<div class="bio-prog"><span class="done" style="width:100%"></span></div>' : '<span class="text-muted">—</span>');
          const remHtml = p.rem_sec > 0 ? `<span class="bio-pill bio-pill-warn">${esc(fmtDuration(p.rem_sec))}</span>` : '<span class="text-muted">Hazır</span>';

          const actions = CAN.duzenle ? `
            <td class="text-end text-nowrap">
              <button type="button" class="btn btn-sm btn-outline-primary p-act" data-pid="${p.id}" data-name="${esc(p.name)}" data-act="reset_time" title="Bekleme süresini sıfırla">Süre Sıfırla</button>
              <button type="button" class="btn btn-sm btn-outline-success ms-1 p-act" data-pid="${p.id}" data-name="${esc(p.name)}" data-act="complete" data-sel="${p.is_selectable ? 1 : 0}" title="Mevcut görevi tamamla">Görevi Tamamla</button>
              <button type="button" class="btn btn-sm btn-outline-secondary ms-1 p-assign" data-pid="${p.id}" data-name="${esc(p.name)}" title="Belirli göreve ata">Göreve Ata</button>
              <button type="button" class="btn btn-sm btn-outline-danger ms-1 p-act" data-pid="${p.id}" data-name="${esc(p.name)}" data-act="reset_all" title="Tüm biyolog ilerlemesini sıfırla">Sıfırla</button>
            </td>` : '';

          return `<tr>
            <td><b>${esc(p.name)}</b> <small class="text-muted">#${p.id}</small><div class="small text-muted">${esc(p.job)}</div></td>
            <td><span class="bio-lv-badge">Lv.${p.level}</span></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                ${p.mission_icon ? `<div class="bio-ico-box" style="width:30px;height:30px"><img src="${esc(p.mission_icon)}" style="max-width:24px;max-height:24px" onerror="this.style.visibility='hidden'"></div>` : ''}
                <b>${esc(p.mission_title)}</b>
              </div>
            </td>
            <td style="min-width:130px">${progHtml}</td>
            <td>${remHtml}</td>
            <td><span class="bio-pill ${pillCls}">${esc(p.status_text)}</span></td>
            ${actions}
          </tr>`;
        }).join('');

        tb.querySelectorAll('.p-act').forEach(b => b.addEventListener('click', () => handlePlayerAction(b)));
        tb.querySelectorAll('.p-assign').forEach(b => b.addEventListener('click', () => openAssignModal(parseInt(b.dataset.pid, 10), b.dataset.name)));
      }

      const totalPages = Math.max(1, Math.ceil((j.total || 0) / (j.per_page || 25)));
      document.getElementById('pPageInfo').textContent = 'Sayfa ' + PLAYER_PAGE + ' / ' + totalPages;
      const pager = document.getElementById('pPager');
      pager.innerHTML = '';
      if (PLAYER_PAGE > 1) {
        const prev = document.createElement('button');
        prev.className = 'btn btn-sm btn-outline-secondary';
        prev.textContent = 'Önceki';
        prev.onclick = () => loadPlayers(PLAYER_PAGE - 1);
        pager.appendChild(prev);
      }
      if (PLAYER_PAGE < totalPages) {
        const next = document.createElement('button');
        next.className = 'btn btn-sm btn-outline-secondary';
        next.textContent = 'Sonraki';
        next.onclick = () => loadPlayers(PLAYER_PAGE + 1);
        pager.appendChild(next);
      }
    } catch (e) {
      tb.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Liste alınamadı.</td></tr>';
    }
  }

  async function handlePlayerAction(btn){
    const pid = parseInt(btn.dataset.pid, 10);
    const name = btn.dataset.name;
    const action = btn.dataset.act;
    const isSel = btn.dataset.sel === '1';
    let arg = 0;

    if (action === 'complete' && isSel && window.Swal) {
      const r = await Swal.fire({
        title: name + ' — Ödül Seçimi',
        input: 'select',
        inputOptions: { '1': '1. Bonus Seçeneği', '2': '2. Bonus Seçeneği', '3': '3. Bonus Seçeneği' },
        inputValue: '1',
        showCancelButton: true,
        confirmButtonText: 'Tamamla',
        cancelButtonText: 'İptal'
      });
      if (!isSwalConfirmed(r)) return;
      arg = parseInt(r.value, 10) || 1;
    } else if (action === 'reset_all') {
      let ok = false;
      if (window.Swal) {
        const r = await Swal.fire({
          icon: 'warning',
          title: 'Biyolog Sıfırla',
          text: name + ' oyuncusunun tüm biyolog görevleri ve kalıcı bonusları sıfırlansın mı?',
          showCancelButton: true,
          confirmButtonText: 'Evet, Sıfırla',
          cancelButtonText: 'İptal'
        });
        ok = isSwalConfirmed(r);
      } else {
        ok = confirm(name + ' oyuncusunun biyolog görevleri sıfırlansın mı?');
      }
      if (!ok) return;
    }

    btn.disabled = true;
    try {
      const j = await apiPost('Biyolog/OyuncuIslem', { pid, action, arg });
      toast(!!j.ok, j.ok ? j.message : (j.error || 'Hata'));
      if (j.ok) {
        loadPlayers(PLAYER_PAGE);
        loadMissions();
      }
    } finally {
      btn.disabled = false;
    }
  }

  const paModalEl = document.getElementById('playerAssignModal');
  const paModal = () => ({ show: () => openModal(paModalEl), hide: () => closeModal(paModalEl) });

  async function openAssignModal(pid, name){
    if (!MISSIONS.length) {
      await loadMissions();
    }
    document.getElementById('paPid').value = pid;
    document.getElementById('paTitle').textContent = name + ' — Göreve Ata';
    paModal().show();
  }

  document.getElementById('paConfirm').addEventListener('click', async function(){
    const pid = parseInt(document.getElementById('paPid').value, 10);
    const arg = parseInt(document.getElementById('paMissionSelect').value, 10);
    this.disabled = true;
    try {
      const j = await apiPost('Biyolog/OyuncuIslem', { pid, action: 'set_order', arg });
      paModal().hide();
      toast(!!j.ok, j.ok ? j.message : (j.error || 'Hata'));
      if (j.ok) loadPlayers(PLAYER_PAGE);
    } finally {
      this.disabled = false;
    }
  });

  let pTimer = null;
  document.getElementById('pSearch').addEventListener('input', function(){
    clearTimeout(pTimer);
    pTimer = setTimeout(() => loadPlayers(1), 300);
  });
  document.getElementById('pFilter').addEventListener('change', () => loadPlayers(1));
  document.getElementById('pRefresh').addEventListener('click', () => loadPlayers(PLAYER_PAGE));

  // ===================== SUNUCUYA GONDER (REBOOTSUZ ANLIK) =====================
  const btnGonder = document.getElementById('btnSunucuyaGonder');
  if (btnGonder) {
    btnGonder.addEventListener('click', async function(){
      btnGonder.disabled = true;
      try {
        const j = await apiPost('Biyolog/SunucuyaGonder', {});
        toast(!!j.ok, j.message || (j.ok ? 'Sunucuya gönderildi.' : 'Gönderilemedi.'));
      } catch (e) {
        toast(false, 'Sunucuya bağlanılamadı.');
      } finally {
        btnGonder.disabled = false;
      }
    });
  }

  loadMissions();
})();
</script>
