<?=view('Static/Header')?>
<?php
  $canEdit = !empty($canEdit);
  $p2pOk = !empty($p2pOk);
  $p2pHost = $p2pHost ?? '-';
  $p2pPortsList = $p2pPortsList ?? [];
  $channelMap = $channelMap ?? ['ch1'=>12002,'ch2'=>12102,'ch3'=>12202,'ch4'=>12302];
  $intervals = $intervals ?? [0=>'Kapalı', 900=>'15 Dakika', 1800=>'30 Dakika', 3600=>'1 Saat', 21600=>'6 Saat'];
  $initialState = $initialState ?? ['ok'=>true,'rows'=>[],'logs'=>[],'stats'=>[],'ayar'=>[]];
  $cronUrl = $cronUrl ?? base_url('Duyuru/CronTick');
  $ver = function ($rel) { return is_file(FCPATH.$rel) ? filemtime(FCPATH.$rel) : 1; };
?>
<link rel="stylesheet" href="<?=base_url('assets/css/duyuru.css')?>?v=<?=$ver('assets/css/duyuru.css')?>">

<div class="container-xl dy" id="dyRoot"
     data-base="<?=rtrim(base_url('Duyuru'), '/')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>"
     data-can-edit="<?=$canEdit ? '1' : '0'?>">

  <!-- UST BASLIK & CANLI DURUM ROZETLERI -->
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Yönetim · Komuta Merkezi</div>
        <h1 class="page-title">Oyun İçi Duyuru</h1>
        <div class="dy-sub">Canlı Metin2 HUD önizleme, kanal bazlı P2P yayın ve zamanlanmış oto-duyuru motoru.</div>
      </div>
      <div class="col-12 col-md-auto dy-headright">
        <span class="dy-pill <?=$p2pOk ? 'ok' : 'bad'?>" title="<?=esc($p2pHost.' · '.implode(', ', $p2pPortsList))?>">
          <i class="dy-dot"></i>
          <span><?=$p2pOk ? ('P2P Açık · '.esc($p2pHost)) : 'P2P Kapalı'?></span>
        </span>
        <span class="dy-pill ok" id="dyAutoPill">
          <i class="dy-dot"></i>
          <span>Oto-Duyuru Yükleniyor…</span>
        </span>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="dyBtnRefresh">Yenile</button>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'duyuru_index',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuna duyuru gönderin ve zamanlanmış duyuruları yönetin.',
  'nkAdimlar' => ['Mesajı yazıp hedef kanalları seçin.', '**Gönder** ile oyun içine anında iletilir; zamanlı duyuru için süre belirleyin.'],
  'nkIpucu'   => 'Mesaj uzunluğu sınırlıdır; Türkçe karakterler oyun kodlamasına çevrilir.',
])?>

  <!-- OZET KPI SERIDI -->
  <div class="dy-kpis">
    <section class="dy-kpi">
      <span class="dy-kpi-label">Kayıtlı Şablon</span>
      <strong class="dy-kpi-val" id="kpiTemplates">0</strong>
      <div class="dy-kpi-foot">Tek tıkla tekrar yayınlanabilir</div>
    </section>
    <section class="dy-kpi is-ok">
      <span class="dy-kpi-label">Aktif Oto-Duyuru</span>
      <strong class="dy-kpi-val" id="kpiAuto">0</strong>
      <div class="dy-kpi-foot" id="kpiAutoFoot">Motor durumu kontrol ediliyor</div>
    </section>
    <section class="dy-kpi is-big">
      <span class="dy-kpi-label">Toplam Yayın</span>
      <strong class="dy-kpi-val" id="kpiSent">0</strong>
      <div class="dy-kpi-foot">Şablonlardan yapılan gönderim</div>
    </section>
    <section class="dy-kpi is-warn">
      <span class="dy-kpi-label">Sıradaki Oto-Yayın</span>
      <strong class="dy-kpi-val dy-mono" id="kpiNext">—</strong>
      <div class="dy-kpi-foot" id="kpiNextFoot">Zamanlayıcı bekleniyor</div>
    </section>
  </div>

  <!-- BOLUM 1: DUYURU OLUSTUR & CANLI HUD ONIZLEMESI -->
  <div class="dy-main-grid">
    <!-- SOL: DUYURU KOMPOZITORU -->
    <section class="dy-card">
      <div class="dy-card-head">
        <div>
          <h3>Duyuru Oluştur &amp; Yayınla</h3>
          <p>Duyuru tipini, hedef kanalı ve isteğe bağlı oto-tekrar aralığını belirleyin.</p>
        </div>
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="dyBtnClear">Temizle</button>
        <?php endif; ?>
      </div>

      <div class="dy-card-body">
        <?php if (!$canEdit): ?>
          <div class="alert alert-warning mb-0">Bu sayfada yalnızca görüntüleme yetkiniz var. Duyuru yayınlamak için <code>duyuruDuzenleyebilsin</code> yetkisi gerekir.</div>
        <?php else: ?>
        <!-- Tip Secimi (/n vs /b) -->
        <div class="dy-sec-label">
          <span>1. Duyuru Tipi</span>
          <span class="dy-mono">P2P Protokolü</span>
        </div>
        <div class="dy-type-grid">
          <button type="button" class="dy-type-btn active" data-tip="notice">
            <div class="dy-type-top">
              <strong>Küçük Duyuru</strong>
              <code>/n · NOTICE</code>
            </div>
            <small>Chat üstü ince altın şerit + sohbet satırı</small>
          </button>
          <button type="button" class="dy-type-btn" data-tip="big">
            <div class="dy-type-top">
              <strong>Büyük Duyuru</strong>
              <code>/b · BIG_NOTICE</code>
            </div>
            <small>Üstten inen çerçeveli büyük duyuru kutusu</small>
          </button>
        </div>

        <!-- Kanal Secimi -->
        <div class="dy-sec-label">
          <span>2. Hedef Kanal</span>
          <span>Canlı port durumu otomatik yoklanır</span>
        </div>
        <div class="dy-ch-group">
          <button type="button" class="dy-ch-btn active" data-kanal="all">
            <i class="dy-ch-dot"></i>
            <span>Tüm Kanallar</span>
            <span class="dy-ch-port">ALL</span>
          </button>
          <?php foreach (['ch1','ch2','ch3','ch4'] as $chKey): ?>
            <button type="button" class="dy-ch-btn" data-kanal="<?=$chKey?>">
              <i class="dy-ch-dot"></i>
              <span><?=strtoupper($chKey)?></span>
              <span class="dy-ch-port">:<?=(int)($channelMap[$chKey] ?? 0)?></span>
            </button>
          <?php endforeach; ?>
        </div>

        <!-- Hizli Sembol & Kisayol Butonlari -->
        <div class="dy-sec-label">
          <span>3. Hızlı Sembol &amp; Kısayollar</span>
          <span>İmleç konumuna ekler</span>
        </div>
        <div class="dy-sym-wrap">
          <div class="dy-sym-row">
            <span class="dy-sym-tag">Ön Ek</span>
            <?php foreach (['[DUYURU] ', '[ETKİNLİK] ', '[BAKIM] ', '[OX] ', '[BOSS] ', '[UYARI] ', '[GM] '] as $tag): ?>
              <button type="button" class="dy-chip-btn dy-sym-insert" data-insert="<?=esc($tag, 'attr')?>"><?=esc(trim($tag))?></button>
            <?php endforeach; ?>
          </div>
          <div class="dy-sym-row">
            <span class="dy-sym-tag">Sembol</span>
            <?php foreach (['« ', ' »', ' • ', ' | ', ' - ', ' ★ ', ' ! '] as $sym): ?>
              <button type="button" class="dy-chip-btn dy-sym-insert" data-insert="<?=esc($sym, 'attr')?>"><?=esc(trim($sym))?></button>
            <?php endforeach; ?>
          </div>
          <div class="dy-sym-row">
            <span class="dy-sym-tag">Hazır</span>
            <button type="button" class="dy-chip-btn is-preset dy-preset-btn"
                    data-tip="big"
                    data-title="Bakım Uyarısı"
                    data-msg="[BAKIM] Sunucumuz 10 dakika içinde kısa süreli bakıma alınacaktır. Lütfen güvenli çıkış yapınız.">Bakım (10 dk)</button>
            <button type="button" class="dy-chip-btn is-preset dy-preset-btn"
                    data-tip="big"
                    data-title="OX Etkinliği"
                    data-msg="[OX] OX Yarışması 5 dakika içinde başlıyor! Katılmak için Uriel'e gidin.">OX Başlıyor</button>
            <button type="button" class="dy-chip-btn is-preset dy-preset-btn"
                    data-tip="notice"
                    data-title="Drop Etkinliği"
                    data-msg="[ETKİNLİK] %50 Ekstra EXP ve Eşya Düşürme etkinliği aktif edildi! İyi oyunlar.">Drop Event</button>
            <button type="button" class="dy-chip-btn is-preset dy-preset-btn"
                    data-tip="notice"
                    data-title="Discord Davet"
                    data-msg="[DUYURU] Güncel duyurular, çekilişler ve destek için Discord sunucumuza katılmayı unutmayın!">Discord</button>
          </div>
        </div>

        <!-- Baslik & Mesaj -->
        <div class="mb-2">
          <label class="form-label mb-1" for="dyBaslik" style="font-size:.82rem;font-weight:700">Şablon Başlığı <span class="dy-muted fw-normal">(isteğe bağlı — sadece panelde görünür)</span></label>
          <input type="text" class="form-control form-control-sm" id="dyBaslik" maxlength="80" placeholder="Örn: Saatlik Discord Hatırlatma">
        </div>

        <div class="mb-3">
          <label class="form-label mb-1" for="dyMesaj" style="font-size:.82rem;font-weight:700">Duyuru Metni</label>
          <textarea class="form-control dy-textarea" id="dyMesaj" maxlength="120" rows="3" placeholder="Oyun içinde yayınlanacak duyuru metnini yazın…"></textarea>
          <div class="dy-meter-bar"><div class="dy-meter-fill" id="dyCharFill"></div></div>
          <div class="dy-char-meta">
            <span>Türkçe karakterler otomatik CP1254 (latin5) olarak kodlanır · Önerilen: ≤100 krk</span>
            <span class="dy-mono" id="dyCharCount">0 / 120 karakter</span>
          </div>
        </div>

        <!-- Oto-Duyuru Araligi (Kaydederken) -->
        <div class="dy-sec-label">
          <span>4. Oto-Duyuru Zamanlayıcı (Şablon Kaydederken)</span>
        </div>
        <div class="dy-int-group">
          <button type="button" class="dy-int-btn active" data-sec="0">Kapalı (Sadece Şablon)</button>
          <button type="button" class="dy-int-btn" data-sec="900">15 dk</button>
          <button type="button" class="dy-int-btn" data-sec="1800">30 dk</button>
          <button type="button" class="dy-int-btn" data-sec="3600">1 saat</button>
          <button type="button" class="dy-int-btn" data-sec="21600">6 saat</button>
        </div>
        <?php endif; ?>
      </div>

      <?php if ($canEdit): ?>
      <div class="dy-card-foot">
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-primary" id="dyBtnAnlik">
            <span class="dy-send-lbl">Hemen Yayınla (/n)</span>
          </button>
          <button type="button" class="btn btn-outline-primary" id="dyBtnKaydetYayinla">Kaydet ve Yayınla</button>
          <button type="button" class="btn btn-outline-secondary" id="dyBtnKaydet">Sadece Şablon Kaydet</button>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <!-- SAG: CANLI METIN2 HUD ONIZLEME KUTUSU -->
    <section class="dy-card">
      <div class="dy-card-head">
        <div>
          <h3>Canlı Oyun İçi HUD Önizlemesi</h3>
          <p>Yazdığınız duyurunun oyuncuların ekranında nasıl görüneceğini canlı izleyin.</p>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="dyHudReplay">Önizlemeyi Oynat</button>
      </div>

      <div class="dy-card-body d-flex flex-column justify-content-between">
        <div class="dy-hud-stage">
          <div class="dy-hud-topbar">
            <div class="dy-hud-server" id="dyHudServerTag">METİN2 · TÜM KANALLAR</div>
            <div class="dy-hud-minimap" title="Mini Harita Simülasyonu">MAP</div>
          </div>

          <div class="dy-hud-center">
            <!-- /n Kucuk Duyuru -->
            <div class="dy-hud-notice is-empty" id="dyHudNotice">
              Chat üstü ince duyuru satırınız burada görünecek...
            </div>
            <!-- /b Buyuk Duyuru -->
            <div class="dy-hud-big d-none" id="dyHudBig">
              <div class="dy-hud-big-text is-empty" id="dyHudBigText">
                Üstten inen büyük duyuru metniniz burada görünecek...
              </div>
            </div>
          </div>

          <div class="dy-hud-chat">
            <div class="dy-hud-chat-line">[Bağırma] Savaşçı: +9 Dolunay Kılıcı satılır pm!</div>
            <div class="dy-hud-chat-line">[Sistem] Oyun içi bağlantınız stabil.</div>
            <div class="dy-hud-chat-notice" id="dyHudChatNotice">[DUYURU] Örnek duyuru metni...</div>
          </div>
        </div>

        <div class="dy-hud-meta">
          <div class="dy-hist-stack">
            <span class="dy-b dy-b-n" id="dyHudCmdBadge">/n · P2P NOTICE</span>
            <span class="dy-b dy-b-ch" id="dyHudChBadge">Hedef: Tüm Kanallar</span>
          </div>
          <span class="dy-muted">Büyük duyuru (/b) asla /n'ye düşmez</span>
        </div>
      </div>
    </section>
  </div>

  <!-- BOLUM 2: ZAMANLANMIS OTOMATIK DUYURULAR (OTO-DUYURU) -->
  <section class="dy-card">
    <div class="dy-card-head">
      <div>
        <h3>Zamanlanmış Otomatik Duyurular (Oto-Duyuru)</h3>
        <p>Kayıtlı şablonları 15 dk, 30 dk, 1 saat veya 6 saat aralıklarla otomatik yayınlayın.</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-sm btn-outline-primary" id="dyBtnTickNow">Şimdi Kontrol Et</button>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="dyBtnCronToggle">Cron / API Entegrasyonu</button>
      </div>
    </div>

    <div class="dy-auto-bar">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <label class="dy-switch-wrap">
          <span class="dy-switch">
            <input type="checkbox" id="dyMasterToggle" <?=$canEdit ? '' : 'disabled'?>>
            <span class="dy-switch-slider"></span>
          </span>
          <span>
            <strong style="font-size:.9rem">Oto-Duyuru Motoru: <span id="dyMasterStateText">AKTİF</span></strong>
            <span class="d-block dy-muted" id="dyLastTickMeta">Kontrol bekleniyor…</span>
          </span>
        </label>
      </div>
      <div class="dy-muted">
        Sayfa açıkken her 30 sn'de bir otomatik kontrol edilir · 7/24 arka plan için Cron/API uç noktası hazırdır.
      </div>
    </div>

    <div class="dy-card-body">
      <div class="dy-auto-grid" id="dyAutoGrid"></div>

      <!-- Acilir Cron / FreeBSD Kontrol API Entegrasyon Kutusu -->
      <div class="dy-cron-box d-none" id="dyCronBox">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
          <strong>7/24 Arka Plan Döngüsü (FreeBSD Cron / Windows Görev Zamanlayıcı)</strong>
          <span class="dy-b dy-b-ok">Token Korumalı: X-Control-Token</span>
        </div>
        <div class="dy-muted mb-2">
          Aşağıdaki uç nokta <code>Settings.php</code> içindeki <code>SERVER_CONTROL_TOKEN</code> ile doğrulanır ve vadesi gelen aktif oto-duyuruları otomatik yayınlar. Paneli kapatsanız bile duyurular eksiksiz devam eder.
        </div>

        <div class="d-flex align-items-center justify-content-between">
          <span class="dy-muted"><strong>FreeBSD / Linux Crontab (Her 1 dakikada bir):</strong></span>
          <button type="button" class="dy-chip-btn dy-copy-btn" data-target="#dyCronLinux">Kopyala</button>
        </div>
        <code class="dy-cron-code" id="dyCronLinux">* * * * * curl -fsS -H "X-Control-Token: YOUR_SERVER_CONTROL_TOKEN" "<?=esc($cronUrl)?>" >/dev/null 2>&1</code>

        <div class="d-flex align-items-center justify-content-between mt-2">
          <span class="dy-muted"><strong>Windows PowerShell / Görev Zamanlayıcı:</strong></span>
          <button type="button" class="dy-chip-btn dy-copy-btn" data-target="#dyCronWin">Kopyala</button>
        </div>
        <code class="dy-cron-code" id="dyCronWin">Invoke-RestMethod -Uri "<?=esc($cronUrl)?>" -Headers @{"X-Control-Token"="YOUR_SERVER_CONTROL_TOKEN"}</code>
      </div>
    </div>
  </section>

  <!-- BOLUM 3: GELISMIS SABLON VE GONDERIM GECMISI TABLOSU -->
  <section class="dy-card">
    <div class="dy-tabs" role="tablist">
      <button type="button" class="dy-tab active" data-tab="templates">
        <span>Kayıtlı Şablonlar</span>
        <span class="dy-tab-count" id="dyTabTemplatesCnt">0</span>
      </button>
      <button type="button" class="dy-tab" data-tab="logs">
        <span>Gönderim Geçmişi</span>
        <span class="dy-tab-count" id="dyTabLogsCnt">0</span>
      </button>
    </div>

    <!-- SEKME 1: SABLONLAR -->
    <div id="dyPaneTemplates">
      <div class="dy-toolbar">
        <div class="dy-search-box">
          <span class="dy-search-ico">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </span>
          <input type="text" class="form-control form-control-sm" id="dySearch" placeholder="Mesaj, başlık, admin veya ID ara…">
        </div>

        <div class="dy-filter-pills">
          <button type="button" class="dy-fpill active" data-ftip="all">Tüm Tipler</button>
          <button type="button" class="dy-fpill" data-ftip="notice">/n Küçük</button>
          <button type="button" class="dy-fpill" data-ftip="big">/b Büyük</button>
        </div>

        <div class="dy-filter-pills">
          <button type="button" class="dy-fpill active" data-fmode="all">Tümü</button>
          <button type="button" class="dy-fpill" data-fmode="auto">Oto Aktif</button>
          <button type="button" class="dy-fpill" data-fmode="manual">Tek Seferlik</button>
        </div>

        <select class="form-select form-select-sm" id="dyFilterKanal" style="width:auto">
          <option value="">Tüm Hedefler</option>
          <option value="all">Tüm Kanallar (ALL)</option>
          <option value="ch1">CH1</option>
          <option value="ch2">CH2</option>
          <option value="ch3">CH3</option>
          <option value="ch4">CH4</option>
        </select>

        <span class="dy-muted ms-auto dy-mono" id="dyFilterCount">0 kayıt</span>
      </div>

      <div class="table-responsive">
        <table class="dy-table">
          <thead>
            <tr>
              <th style="width:62px">ID</th>
              <th>Şablon / Mesaj</th>
              <th>Tip &amp; Kanal</th>
              <th>Oto-Duyuru</th>
              <th>Gönderim Geçmişi</th>
              <th class="text-end">İşlemler</th>
            </tr>
          </thead>
          <tbody id="dyTableBody"></tbody>
        </table>
      </div>
    </div>

    <!-- SEKME 2: GONDERIM GECMISI -->
    <div id="dyPaneLogs" class="d-none">
      <div class="dy-toolbar justify-content-between">
        <span class="dy-muted">Son 60 manuel ve otomatik oyun içi duyuru kaydı listelenir.</span>
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-sm btn-outline-danger" id="dyBtnClearLogs">Geçmişi Temizle</button>
        <?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="dy-table">
          <thead>
            <tr>
              <th>Zaman</th>
              <th>Kaynak</th>
              <th>Tip &amp; Kanal</th>
              <th>Mesaj &amp; Gönderen</th>
              <th>Durum / P2P Detayı</th>
              <th class="text-end">İşlem</th>
            </tr>
          </thead>
          <tbody id="dyLogBody"></tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<!-- SABLON DUZENLEME MODALI -->
<?php if ($canEdit): ?>
<div class="modal fade dy-modal" id="dyEditModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="dyEditForm">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Duyuru Şablonunu Düzenle</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="dyEditId">
        <div class="mb-3">
          <label class="form-label" for="dyEditBaslik">Şablon Başlığı</label>
          <input type="text" class="form-control" id="dyEditBaslik" maxlength="80" placeholder="İsteğe bağlı kısa ad">
        </div>
        <div class="mb-3">
          <div class="d-flex justify-content-between">
            <label class="form-label" for="dyEditMesaj">Mesaj</label>
            <span class="dy-muted dy-mono" id="dyEditLen">0 / 120</span>
          </div>
          <textarea class="form-control" id="dyEditMesaj" rows="3" maxlength="120" required></textarea>
          <div id="dyEditMiniPreview" class="mt-2 p-2 rounded dy-mono" style="background:#0c141f;color:#ffd966;border:1px solid rgba(255,214,102,.35);font-size:.78rem"></div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label" for="dyEditTip">Tip</label>
            <select class="form-select" id="dyEditTip">
              <option value="notice">Küçük (/n · NOTICE)</option>
              <option value="big">Büyük (/b · BIG_NOTICE)</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label" for="dyEditKanal">Hedef Kanal</label>
            <select class="form-select" id="dyEditKanal">
              <option value="all">Tüm Kanallar (ALL)</option>
              <option value="ch1">CH1 (:<?=(int)($channelMap['ch1'] ?? 12002)?>)</option>
              <option value="ch2">CH2 (:<?=(int)($channelMap['ch2'] ?? 12102)?>)</option>
              <option value="ch3">CH3 (:<?=(int)($channelMap['ch3'] ?? 12202)?>)</option>
              <option value="ch4">CH4 (:<?=(int)($channelMap['ch4'] ?? 12302)?>)</option>
            </select>
          </div>
        </div>
        <div class="row g-2 align-items-center">
          <div class="col-7">
            <label class="form-label" for="dyEditTekrar">Oto-Duyuru Aralığı</label>
            <select class="form-select" id="dyEditTekrar">
              <?php foreach ($intervals as $sec => $lbl): ?>
                <option value="<?=(int)$sec?>"><?=esc($lbl)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-5 pt-3">
            <label class="form-check form-switch m-0">
              <input class="form-check-input" type="checkbox" id="dyEditAktif" checked>
              <span class="form-check-label fw-bold">Oto Aktif</span>
            </label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">İptal</button>
        <button type="submit" class="btn btn-primary" id="dyEditSaveBtn">Değişiklikleri Kaydet</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script type="application/json" id="dyInitialState"><?=json_encode($initialState, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?></script>
<script src="<?=base_url('assets/js/duyuru.js')?>?v=<?=$ver('assets/js/duyuru.js')?>"></script>
<?=view('Static/Footer')?>
