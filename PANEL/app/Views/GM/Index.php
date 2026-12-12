<?=view('Static/Header')?>
<?php
  $canAdd = !empty($canAdd);
  $canEdit = !empty($canEdit);
  $canDelete = !empty($canDelete);
  $p2pOk = !empty($p2pOk);
  $p2pHost = $p2pHost ?? '-';
  $authorities = $authorities ?? [];
  $initialState = $initialState ?? ['ok'=>true,'stats'=>[],'gms'=>[],'hosts'=>[],'client_ip'=>'','suggested_ip'=>''];
  $ver = function ($rel) { return is_file(FCPATH.$rel) ? filemtime(FCPATH.$rel) : 1; };
  $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<link rel="stylesheet" href="<?=base_url('assets/css/gm.css')?>?v=<?=$ver('assets/css/gm.css')?>">

<div class="container-xl gm" id="gmRoot"
     data-base="<?=rtrim(base_url('GM'), '/')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>"
     data-can-add="<?=$canAdd ? '1' : '0'?>"
     data-can-edit="<?=$canEdit ? '1' : '0'?>"
     data-can-delete="<?=$canDelete ? '1' : '0'?>">

  <!-- UST BASLIK & HIZLI AKSIYONLAR -->
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Yönetim · Yetki Komuta Merkezi</div>
        <h1 class="page-title">GM Yönetimi</h1>
        <div class="gm-sub">Yetkili kadrosu, izinli GM IP listesi (<code>common.gmhost</code>) ve canlı komut denetimi tek ekranda.</div>
      </div>
      <div class="col-12 col-md-auto gm-headright">
        <?php if ($canAdd): ?>
          <button type="button" class="btn btn-dark" id="gmBtnOpenAdd">
            <svg xmlns="http://www.w3.org/2000/svg" class="icon me-1" width="18" height="18" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Yeni GM Ekle
          </button>
        <?php endif; ?>
        <?php if ($canAdd || $canEdit): ?>
          <button type="button" class="btn btn-primary" id="gmBtnReload" <?=$p2pOk ? '' : 'disabled'?>>
            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-server-cog" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><rect x="3" y="4" width="18" height="8" rx="3"></rect><path d="M12 20h-6a3 3 0 0 1 -3 -3v-2a3 3 0 0 1 3 -3h10.5"></path><circle cx="18.001" cy="18" r="2"></circle><path d="M18.001 14.5v1.5"></path><path d="M18.001 20v1.5"></path><path d="M21.032 16.25l-1.299 .75"></path><path d="M16.27 19l-1.3 .75"></path><path d="M14.97 16.25l1.3 .75"></path><path d="M19.733 19l1.3 .75"></path><path d="M7 8v.01"></path><path d="M7 16v.01"></path></svg>
            Sunucuya Gönder
          </button>
        <?php endif; ?>
        <button type="button" class="btn btn-outline-secondary" id="gmBtnRefresh">Yenile</button>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'gm',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'GM hesaplarını ve yetkilerini yönetin.',
  'nkAdimlar' => ['GM ekleyin/düzenleyin ve yetki seviyesini seçin.', 'Kayıtta **RELOAD a** gönderilir; oyuncu yeniden girince yetkisi geçerli olur.'],
])?>

  <!-- BEKLEYEN RELOAD a UYARI SERIDI -->
  <div class="gm-pending d-none" id="gmPendingBanner">
    <div>
      <strong>Sunucuya aktarılmamış GM değişikliği var!</strong>
      <span class="ms-1">Değişikliklerin reboot atmadan oyun içinde anlık aktif olması için <strong>Sunucuya Gönder</strong> butonuna basın.</span>
    </div>
    <?php if ($canAdd || $canEdit): ?>
      <button type="button" class="btn btn-sm btn-primary gm-trigger-reload">Sunucuya Gönder</button>
    <?php endif; ?>
  </div>

  <!-- 4 OZET KPI KARTI -->
  <div class="gm-kpis">
    <section class="gm-kpi">
      <span class="gm-kpi-label">Toplam GM</span>
      <strong class="gm-kpi-val" id="kpiTotalGm">0</strong>
      <div class="gm-kpi-foot" id="kpiTotalSub">Aktif / Askıda dağılımı</div>
    </section>
    <section class="gm-kpi is-ok">
      <span class="gm-kpi-label">Oyunda Aktif GM</span>
      <strong class="gm-kpi-val" id="kpiOnlineGm">0</strong>
      <div class="gm-kpi-foot">Son 15 dakikada oyunda aktif</div>
    </section>
    <section class="gm-kpi is-impl">
      <span class="gm-kpi-label">Tam Yetkili (IMPLEMENTOR)</span>
      <strong class="gm-kpi-val" id="kpiImplGm">0</strong>
      <div class="gm-kpi-foot">En yüksek yetki düzeyine sahip</div>
    </section>
    <section class="gm-kpi is-host">
      <span class="gm-kpi-label">İzinli GM IP (gmhost)</span>
      <strong class="gm-kpi-val" id="kpiHostCnt">0</strong>
      <div class="gm-kpi-foot" id="kpiTodayCmd">Bugünkü GM komutu: 0</div>
    </section>
  </div>

  <!-- ANA SEKME KARTI -->
  <section class="gm-card">
    <div class="gm-tabs" role="tablist">
      <button type="button" class="gm-tab active" data-tab="list">
        <span>GM Listesi</span>
        <span class="gm-tab-cnt" id="tabCntGm">0</span>
      </button>
      <button type="button" class="gm-tab" data-tab="hosts">
        <span>İzinli GM IP (gmhost)</span>
        <span class="gm-tab-cnt" id="tabCntHost">0</span>
      </button>
      <button type="button" class="gm-tab" data-tab="logs">
        <span>GM Komut Geçmişi</span>
        <span class="gm-tab-cnt" id="tabCntLog">—</span>
      </button>
    </div>

    <!-- ==================== SEKME 1: GM LISTESI ==================== -->
    <div id="gmPaneList">
      <div class="gm-toolbar">
        <div class="gm-search-wrap">
          <span class="gm-search-ico">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </span>
          <input type="text" class="form-control form-control-sm" id="gmSearch" placeholder="Karakter adı, kullanıcı adı, IP veya ID ara…">
        </div>

        <div class="gm-fpills">
          <button type="button" class="gm-fpill active" data-fauth="">Tüm Yetkiler</button>
          <button type="button" class="gm-fpill" data-fauth="IMPLEMENTOR">IMPLEMENTOR</button>
          <button type="button" class="gm-fpill" data-fauth="HIGH_WIZARD">HIGH_WIZARD</button>
          <button type="button" class="gm-fpill" data-fauth="GOD">GOD</button>
          <button type="button" class="gm-fpill" data-fauth="LOW_WIZARD">LOW_WIZARD</button>
          <button type="button" class="gm-fpill" data-fauth="PLAYER">Askıda (PLAYER)</button>
        </div>

        <div class="gm-fpills">
          <button type="button" class="gm-fpill active" data-fonline="">Tümü</button>
          <button type="button" class="gm-fpill" data-fonline="1">Çevrimiçi</button>
        </div>

        <span class="gm-muted gm-mono ms-auto" id="gmFilterCount">0 kayıt</span>
      </div>

      <div class="table-responsive">
        <table class="gm-table">
          <thead>
            <tr>
              <th style="width:60px">#ID</th>
              <th>Karakter &amp; Seviye</th>
              <th>Kullanıcı Adı</th>
              <th>Yetki</th>
              <th>Oyun Durumu</th>
              <th>Son IP Adresi</th>
              <?php if ($canEdit || $canDelete): ?>
                <th class="text-end">İşlemler</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody id="gmTableBody"></tbody>
        </table>
      </div>
    </div>

    <!-- ==================== SEKME 2: IZINLI GM IP (common.gmhost) ==================== -->
    <div id="gmPaneHosts" class="d-none">
      <div class="gm-host-wrap">
        <div class="gm-host-note">
          <strong>common.gmhost nedir?</strong> Bazı Metin2 core yapılandırmalarında GM yetkilerinin geçerli olması için bağlanılan IP adresinin <code>common.gmhost</code> tablosunda tanımlı olması gerekir. Liste boşsa tüm IP'lerden GM girişi serbest olabilir veya kısıtlıysa yalnızca aşağıdaki IP'ler GM olabilir. Değişiklik sonrası <strong>Sunucuya Gönder</strong> butonuna basın.
        </div>

        <?php if ($canAdd || $canEdit): ?>
        <form class="gm-host-form" id="gmHostForm">
          <div style="flex:1 1 220px;max-width:300px">
            <input type="text" class="form-control form-control-sm gm-mono" id="gmHostInput" maxlength="16" placeholder="Örn: 203.0.113.107 veya 203.0.113.%" required>
          </div>
          <button type="submit" class="btn btn-sm btn-primary" id="gmHostAddBtn">IP Ekle</button>
          <button type="button" class="btn btn-sm btn-outline-success" id="gmHostAddMyIp">
            Kendi IP'mi Ekle (<span class="gm-mono" id="gmMyIpLabel">—</span>)
          </button>
          <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="gmHostAddSuggestedIp">
            Son GM IP'sini Ekle (<span class="gm-mono" id="gmSuggestedIpLabel"></span>)
          </button>
        </form>
        <?php endif; ?>

        <div class="gm-host-grid" id="gmHostGrid"></div>
      </div>
    </div>

    <!-- ==================== SEKME 3: GM KOMUT GECMISI (log.command_log) ==================== -->
    <div id="gmPaneLogs" class="d-none">
      <div class="gm-toolbar">
        <select class="form-select form-select-sm" id="gmLogUser" style="width:auto;min-width:150px">
          <option value="">Tüm GM'ler</option>
        </select>

        <div class="gm-search-wrap" style="max-width:240px">
          <span class="gm-search-ico">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </span>
          <input type="text" class="form-control form-control-sm" id="gmLogSearch" placeholder="Komut (/i, /m, /ban) veya IP…">
        </div>

        <input type="date" class="form-control form-control-sm" id="gmLogFrom" style="width:auto" title="Başlangıç tarihi">
        <input type="date" class="form-control form-control-sm" id="gmLogTo" style="width:auto" title="Bitiş tarihi">

        <button type="button" class="btn btn-sm btn-primary" id="gmLogFilterBtn">Filtrele</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="gmLogResetBtn">Sıfırla</button>
      </div>

      <div class="gm-toolbar" style="padding-top:.55rem;padding-bottom:.55rem">
        <span class="gm-muted" style="font-weight:700;font-size:.73rem;text-transform:uppercase">Hızlı Kategori:</span>
        <div class="gm-fpills">
          <button type="button" class="gm-fpill active" data-lcat="">Tümü</button>
          <button type="button" class="gm-fpill" data-lcat="item">/item · Eşya</button>
          <button type="button" class="gm-fpill" data-lcat="mob">/m · Canavar/Boss</button>
          <button type="button" class="gm-fpill" data-lcat="ban">/ban · /dc · Sustur</button>
          <button type="button" class="gm-fpill" data-lcat="notice">/n · /b Duyuru</button>
          <button type="button" class="gm-fpill" data-lcat="reload">/reload · Sistem</button>
          <button type="button" class="gm-fpill" data-lcat="level">/level · /warp · /set</button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="gm-table">
          <thead>
            <tr>
              <th>Tarih / Saat</th>
              <th>GM Karakter</th>
              <th>Kategori</th>
              <th>Kullanılan Komut</th>
              <th>IP Adresi</th>
              <th>Sunucu / Port</th>
            </tr>
          </thead>
          <tbody id="gmLogBody">
            <tr><td colspan="6" class="text-center gm-muted py-4">Komut geçmişini görüntülemek için sekme yükleniyor…</td></tr>
          </tbody>
        </table>
      </div>

      <div class="gm-pager">
        <span class="gm-muted gm-mono" id="gmLogInfo">0 kayıt</span>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" id="gmLogPrev" disabled>← Önceki</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="gmLogNext" disabled>Sonraki →</button>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- ==================== AKILLI GM EKLE / DUZENLE MODALI ==================== -->
<?php if ($canAdd || $canEdit): ?>
<div class="modal fade gm-modal" id="gmModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="gmForm" autocomplete="off">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="gmModalTitle">Yeni GM Ekle</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="gmFormMode" value="add">
        <input type="hidden" id="gmFormId" value="0">

        <!-- Akilli Karakter Arama -->
        <div class="mb-3 gm-ac-wrap">
          <label class="form-label fw-bold" for="gmInputName">Karakter Adı <span class="gm-muted fw-normal">(yazdıkça veritabanından arar)</span></label>
          <input type="text" class="form-control" id="gmInputName" name="mName" maxlength="32" placeholder="Karakter adını yazın veya seçin…" required>
          <div class="gm-ac-list d-none" id="gmAcList"></div>
          <div class="gm-ac-picked d-none" id="gmPickedCard"></div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold" for="gmInputAccount">Kullanıcı Adı (Account Login)</label>
          <input type="text" class="form-control gm-mono" id="gmInputAccount" name="mAccount" maxlength="32" placeholder="Karakter seçildiğinde otomatik dolar" required>
          <div class="gm-muted mt-1" style="font-size:.74rem">Yukarıdan karakter seçtiğinizde bağlı hesap adı ve seviye bilgisi otomatik doğrulanır.</div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-bold" for="gmInputAuth">Yetki Düzeyi</label>
          <select class="form-select" id="gmInputAuth" name="mAuthority" required>
            <?php foreach ($authorities as $code => $desc): ?>
              <option value="<?=esc($code)?>"><?=esc($code.' — '.$desc)?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label" for="gmInputContactIp">İletişim / Kısıtlı IP <span class="gm-muted">(opsiyonel)</span></label>
            <input type="text" class="form-control form-control-sm gm-mono" id="gmInputContactIp" name="mContactIP" maxlength="16" placeholder="Boş bırakılabilir">
          </div>
          <div class="col-6">
            <label class="form-label" for="gmInputServerIp">Sunucu IP</label>
            <input type="text" class="form-control form-control-sm gm-mono" id="gmInputServerIp" name="mServerIP" maxlength="16" value="ALL">
          </div>
        </div>

        <?php if ($p2pOk): ?>
        <label class="form-check m-0">
          <input type="checkbox" class="form-check-input" id="gmAutoReload" checked>
          <span class="form-check-label fw-semibold">Kaydettikten hemen sonra sunucuya gönder</span>
        </label>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">İptal</button>
        <button type="submit" class="btn btn-primary" id="gmFormSubmit">Kaydet</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script type="application/json" id="gmInitialState"><?=json_encode($initialState, $jsonFlags)?></script>
<script src="<?=base_url('assets/js/ajax/GM/Index.js')?>?v=<?=$ver('assets/js/ajax/GM/Index.js')?>"></script>
<?=view('Static/Footer')?>
