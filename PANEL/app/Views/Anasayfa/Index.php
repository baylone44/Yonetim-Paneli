<?=view('Static/Header')?>
<?php
  $yetki = $yetki ?? ['yonetici' => false, 'istatistik' => false, 'duyuru' => false];
  $admin = !empty($yetki['yonetici']);
  $stat = !empty($yetki['istatistik']);
  $duyuru = !empty($yetki['duyuru']);
  $ver = function ($rel) { return is_file(FCPATH . $rel) ? filemtime(FCPATH . $rel) : 1; };
?>
<link rel="stylesheet" href="<?=base_url('assets/css/anasayfa.css')?>?v=<?=$ver('assets/css/anasayfa.css')?>">

<div class="container-xl cc" id="ccRoot"
     data-base="<?=rtrim(base_url('Anasayfa'), '/')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>"
     data-admin="<?=$admin ? '1' : '0'?>"
     data-stat="<?=$stat ? '1' : '0'?>">

  <!-- HERO / OZET SERIDI -->
  <section class="cc-hero">
    <div class="page-header d-print-none">
      <div class="cc-hero-top">
        <div class="cc-hero-title">
          <h1 class="page-title">Anasayfa</h1>
        </div>
        <div class="cc-hero-side">
          <?php if ($admin || $stat): ?>
          <div class="cc-pills">
            <?php if ($admin): ?>
            <span class="cc-pill"><i>İşlemci</i><b id="hCpu">—</b></span>
            <span class="cc-pill"><i>Bellek</i><b id="hRam">—</b></span>
            <span class="cc-pill"><i>Disk</i><b id="hDisk">—</b></span>
            <span class="cc-pill"><i>Süre</i><b id="hUp">—</b></span>
            <?php endif; ?>
            <?php if ($stat): ?>
            <a class="cc-pill cc-pill-bakim" id="kBakimCard" data-state="idle" href="<?=base_url('Bakim/Index')?>" title="Bakım sayfasını aç"><i>Bakım</i><b id="kBakim">—</b><small id="kBakimText"></small></a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="cc-headright">
            <?php if ($admin): ?><span class="cc-badge" id="ccSysBadge" data-state="idle"><i></i><span>Sunucu denetleniyor…</span></span><?php endif; ?>
            <span class="cc-stamp" id="ccStamp"></span>
            <button type="button" class="btn btn-outline-secondary" id="ccRefresh">Yenile</button>
          </div>
        </div>
      </div>
    </div>

    <?php if ($admin): ?>
    <?=view('partials/nasil_kullanilir', [
      'nkKey'     => 'anasayfa-bekleyen',
      'nkDurum'   => 'anlik',
      'nkOzet'    => 'Panelde yaptığınız değişiklikler burada toplanır; tek tuşla sunucuya uygulanır.',
      'nkAdimlar' => [
        'NPC, Canavar Drop, Eşya/Proto, Biyolog, GM, Etkinlik gibi menülerde bir şeyi **ekleyin, düzenleyin veya silin**; değişiklik otomatik olarak aşağıdaki **Bekleyen İşlemler** kartına düşer ve üst menüdeki **turuncu rozet** sayıyı gösterir.',
        'Dilerseniz ilgili sayfanın kendi **Sunucuya Gönder** düğmesini kullanın: o modülün kayıtları listeden kendiliğinden düşer.',
        'Tüm modülleri tek seferde uygulamak için karttaki **Sunucuya Gönder** düğmesine basın. Her modül kendi yenileme komutuyla sırayla çalışır, başarılı olanlar listeden temizlenir, hata alanlar bekler ve sonuç kartın altında gösterilir.',
        'Göndermeden vazgeçtiğiniz bir kaydı **Listeden Çıkar** ile silebilirsiniz (veritabanındaki değişiklik geri alınmaz, yalnızca hatırlatma kalkar).',
      ],
      'nkIpucu'   => 'Değişiklikler sunucuya gönderilene kadar oyunda görünmez. Oyuncuların olduğu saatlerde toplu göndermeden önce listeyi kontrol edin.',
    ])?>
    <?php endif; ?>
  </section>

  <div id="ccAlerts" aria-live="polite"></div>

  <?php if ($admin): ?>
  <!-- BEKLEYEN ISLEMLER (sayfanin ustunde) -->
  <div class="cc-bekleyen-top"><?=view('partials/bekleyen_islemler')?></div>
  <?php endif; ?>

  <?php if ($admin): ?>
  <!-- SUREN IS / GERI SAYIM -->
  <section class="cc-card cc-job d-none" id="ccJob" aria-live="polite">
    <div class="cc-job-top">
      <div>
        <div class="cc-job-title" id="ccJobTitle"></div>
        <div class="cc-job-phase" id="ccJobPhase"></div>
      </div>
      <div class="cc-job-count d-none" id="ccJobCount"></div>
      <div class="cc-job-btns">
        <button type="button" class="btn btn-outline-danger d-none" id="ccJobCancel">Geri sayımı iptal et</button>
        <button type="button" class="btn btn-outline-secondary d-none" id="ccJobClose">Kapat</button>
      </div>
    </div>
    <ol class="cc-log" id="ccJobLog"></ol>
  </section>
  <?php endif; ?>

  <?php if ($stat): ?>
  <!-- OZET KARTLARI -->
  <div class="cc-kpis">
    <section class="cc-kpi" style="--k:var(--cc-ok)">
      <div class="cc-kpi-top"><span class="cc-kpi-label">Çevrimiçi oyuncu</span><span class="cc-kpi-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/></svg></span></div>
      <strong class="cc-kpi-value" id="kOnline">—</strong>
      <div class="cc-stack" id="kOnlineBar" aria-hidden="true"></div>
      <div class="cc-legend">
        <span><i class="cc-dot e-red"></i>Kırmızı <b id="kRed">—</b></span>
        <span><i class="cc-dot e-yellow"></i>Sarı <b id="kYellow">—</b></span>
        <span><i class="cc-dot e-blue"></i>Mavi <b id="kBlue">—</b></span>
      </div>
      <div class="cc-kpi-foot">Aktif bot <b id="kBot">—</b><span id="kBotDetail"></span></div>
    </section>

    <section class="cc-kpi" style="--k:var(--cc-accent)">
      <div class="cc-kpi-top"><span class="cc-kpi-label">Toplam hesap</span><span class="cc-kpi-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18M7 15h4"/></svg></span></div>
      <strong class="cc-kpi-value" id="kAcc">—</strong>
      <dl class="cc-mini">
        <div><dt>Engelli hesap</dt><dd id="kBan">—</dd></div>
        <div><dt>Bugün açılan</dt><dd id="kToday">—</dd></div>
        <div><dt>Son 7 gün</dt><dd id="kWeek">—</dd></div>
      </dl>
    </section>

    <section class="cc-kpi" style="--k:var(--cc-violet)">
      <div class="cc-kpi-top"><span class="cc-kpi-label">Toplam karakter</span><span class="cc-kpi-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.4 5.9.9-4.3 4.1 1 5.9L12 16.6 6.8 19.3l1-5.9L3.5 9.3l5.9-.9z"/></svg></span></div>
      <strong class="cc-kpi-value" id="kChar">—</strong>
      <dl class="cc-mini">
        <div><dt>Bugün giren karakter</dt><dd id="kLogin">—</dd></div>
      </dl>
    </section>

    <section class="cc-kpi" style="--k:var(--cc-warn)">
      <div class="cc-kpi-top"><span class="cc-kpi-label">Aktif lonca</span><span class="cc-kpi-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9.5 12l2 2 3.5-4"/></svg></span></div>
      <strong class="cc-kpi-value" id="kGuild">—</strong>
      <div class="cc-kpi-foot">Kayıtlı lonca sayısı</div>
    </section>
  </div>

  <!-- ORAN VE ETKINLIK SERIDI -->
  <section class="cc-strip" aria-label="Aktif oranlar ve etkinlikler">
    <div class="cc-strip-block">
      <span class="cc-strip-title">Oranlar</span>
      <div class="cc-chips" id="ccRates"><span class="cc-muted">Yükleniyor…</span></div>
    </div>
    <div class="cc-strip-block grow">
      <span class="cc-strip-title">Aktif etkinlikler</span>
      <div class="cc-chips" id="ccEvents"></div>
    </div>
    <div class="cc-strip-links">
      <a href="<?=base_url('GenelAyarlar/Index')?>">Oranlar</a>
      <a href="<?=base_url('EtkinlikKontrol/Index')?>">Etkinlikler</a>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($admin): ?>
  <!-- SUNUCU YONETIMI -->
  <section class="cc-card">
    <div class="cc-head">
      <div>
        <h3>Sunucu yönetimi</h3>
        <p>İşlemler sunucuda arka planda yürür; sayfayı kapatsanız da tamamlanır.</p>
      </div>
      <div class="cc-actions">
        <button type="button" class="btn btn-sm btn-outline-success cc-act" data-act="start" data-target="all">Tümünü başlat</button>
        <button type="button" class="btn btn-sm btn-outline-danger cc-act" data-act="stop" data-target="all">Tümünü durdur</button>
        <button type="button" class="btn btn-sm btn-outline-warning cc-act" data-act="restart" data-target="all">Tümünü yeniden başlat</button>
        <button type="button" class="btn btn-sm btn-primary" id="ccReboot">Güvenli Reboot…</button>
      </div>
    </div>
    <div class="cc-svc-top">
      <div class="cc-svc-summary" id="ccSvcSummary"></div>
      <div class="cc-svc-tools">
        <label class="cc-selall"><input type="checkbox" class="form-check-input m-0" id="ccAll"><span>Tümünü seç</span></label>
        <span class="cc-foot-note" id="ccSelNote">Toplu işlem için servis seçin</span>
        <button type="button" class="btn btn-sm btn-outline-success cc-act" data-act="start" data-target="selected" disabled>Seçilenleri başlat</button>
        <button type="button" class="btn btn-sm btn-outline-danger cc-act" data-act="stop" data-target="selected" disabled>Seçilenleri durdur</button>
        <button type="button" class="btn btn-sm btn-outline-warning cc-act" data-act="restart" data-target="selected" disabled>Seçilenleri yeniden başlat</button>
      </div>
    </div>
    <div class="cc-svc-wrap" id="ccSvcBody"><div class="cc-muted">Sunucu durumu alınıyor…</div></div>
  </section>
  <?php endif; ?>

  <?php if ($admin || $duyuru): ?>
  <!-- HIZLI EYLEMLER + HIZLI GM DUYURUSU -->
  <div class="cc-trio">
    <?php if ($admin): ?>
    <section class="cc-card cc-quick">
      <div class="cc-head"><div><h3>Hızlı eylemler</h3><p>En sık kullanılan yönetim kısayolları.</p></div></div>
      <div class="cc-qa-grid">
        <a class="cc-qa" href="<?=base_url('Duyuru/Index')?>"><span class="cc-qa-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10v4l9 4V6z"/><path d="M13 9a3 3 0 0 1 0 6M7 14v4"/></svg></span><b>Duyuru Gönder</b><small>Oyun içi bildirim</small></a>
        <a class="cc-qa" href="<?=base_url('EtkinlikKontrol/Index')?>"><span class="cc-qa-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13 3L5 14h6l-1 7 8-11h-6z"/></svg></span><b>Etkinlik Başlat</b><small>Oran ve etkinlikler</small></a>
        <a class="cc-qa" href="<?=base_url('Bakim/Index')?>"><span class="cc-qa-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 6.5a4 4 0 0 0-5 5L4 17l3 3 5.5-5.5a4 4 0 0 0 5-5l-2.5 2.5-2.5-.5-.5-2.5z"/></svg></span><b>Bakım Modu</b><small>Giriş kontrolü</small></a>
        <a class="cc-qa" href="<?=base_url('NesneMarket/Index')?>"><span class="cc-qa-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16l-1.5 11a2 2 0 0 1-2 1.7H7.5a2 2 0 0 1-2-1.7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg></span><b>Nesne Market</b><small>Mağaza ürünleri</small></a>
        <a class="cc-qa" href="<?=base_url('Otopack/Index')?>"><span class="cc-qa-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11"/><path d="M7.5 10.5L12 15l4.5-4.5"/><path d="M5 19h14"/></svg></span><b>Otopack</b><small>Oto yama paketi</small></a>
      </div>
    </section>
    <?php endif; ?>
    <?php if ($duyuru): ?>
    <section class="cc-card">
      <div class="cc-head"><div><h3>Hızlı GM duyurusu</h3><p>Tüm kanallara oyun içi bildirim (/n).</p></div></div>
      <div class="cc-body">
        <textarea class="form-control" id="ccMsg" rows="2" maxlength="100" placeholder="Duyuru metni…" aria-label="Duyuru metni"></textarea>
        <div class="cc-row between">
          <label class="form-check m-0"><input type="checkbox" class="form-check-input" id="ccMsgBig"><span class="form-check-label">Büyük kutu (/b)</span></label>
          <span class="cc-muted" id="ccMsgCount">0/100</span>
        </div>
        <button type="button" class="btn btn-primary w-100" id="ccMsgSend">Duyuruyu gönder</button>
      </div>
    </section>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($admin): ?>
  <!-- SUNUCU SAGLIGI + CANLI SYSERR -->
  <div class="cc-pair">
    <section class="cc-card">
      <div class="cc-head"><div><h3>Sunucu sağlığı</h3></div></div>
      <div class="cc-body">
        <div id="ccMeters"><span class="cc-muted">Yükleniyor…</span></div>
        <dl class="cc-kv" id="ccSysKv"></dl>
        <div class="cc-mysql" id="ccMysql"></div>
      </div>
    </section>
    <section class="cc-card" id="ccSyserrCard">
      <div class="cc-head">
        <div><h3>Canlı syserr uyarıları</h3><p>Her core'un son açılışından bu yana yazılan hatalar. Kritikler önde.</p></div>
        <div class="cc-actions">
          <button type="button" class="btn btn-sm btn-outline-secondary" id="ccErrClear" title="Seçili core'un syserr dosyasını arşivleyip sıfırlar">Bu core'un uyarılarını temizle</button>
          <button type="button" class="btn btn-sm btn-outline-danger" id="ccErrClearAll" title="Tüm core'ların syserr dosyalarını arşivleyip sıfırlar">Tümünü temizle</button>
          <span class="cc-badge" id="ccErrBadge" data-state="idle"><i></i><span>Okunuyor…</span></span>
        </div>
      </div>
      <div class="cc-body">
        <div class="cc-errtabs" id="ccErrTabs" role="tablist"></div>
        <div id="ccErrList"></div>
      </div>
    </section>
  </div>
  <?php endif; ?>

  <?php if ($admin || $stat): ?>
  <!-- ACILIR KARTLAR (yedek, radar, dagilimlar) -->
  <div class="cc-grid cols-2 cc-acc">
    <?php if ($admin): ?>
    <section class="cc-card" data-collapse="yedek">
      <div class="cc-head">
        <div><h3>Veritabanı yedeği</h3><p><code>account</code> ve <code>player</code>, sunucuda sıkıştırılmış.</p></div>
      </div>
      <div class="cc-body">
        <div class="cc-backup-last" id="ccBackupLast" data-state="idle">
          <span>Son başarılı yedek</span>
          <strong>—</strong>
          <small></small>
        </div>
        <button type="button" class="btn btn-primary w-100" id="ccBackupBtn">Anlık DB Yedeği Al</button>
        <div class="cc-divider">Sunucu dosya yedeği</div>
        <div class="cc-row" style="gap:.5rem">
          <button type="button" class="btn btn-outline-primary flex-fill" id="ccGameBackupBtn" data-tur="game">Game Yedeği Al (game.tar.gz)</button>
          <button type="button" class="btn btn-outline-primary flex-fill" id="ccMysqlBackupBtn" data-tur="mysql">MySQL Yedeği Al (mysql.tar.gz)</button>
        </div>
        <div class="cc-note" id="ccFileBackupMsg"></div>
        <ul class="cc-list" id="ccFileBackupList"></ul>
        <div class="cc-note" id="ccBackupMsg"></div>
        <ul class="cc-list" id="ccBackupList"></ul>
      </div>
    </section>
    <section class="cc-card" data-collapse="radar">
      <div class="cc-head">
        <div><h3>Güvenlik / ekonomi radarı</h3><p>En zengin 5 karakter ve en çok EP'li 5 hesap (olası bug kontrolü).</p></div>
        <div class="cc-seg" role="tablist">
          <button type="button" class="active" data-radar="yang">Yang</button>
          <button type="button" data-radar="ep">EP</button>
        </div>
      </div>
      <div class="table-responsive">
        <table class="cc-table">
          <thead id="ccRadarHead"></thead>
          <tbody id="ccRadarBody"><tr><td class="cc-muted">Yükleniyor…</td></tr></tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>
    <?php if ($stat): ?>
    <section class="cc-card" data-collapse="bayrak">
      <div class="cc-head"><div><h3>Karakter bayrak dağılımı</h3></div></div>
      <div class="cc-body" id="ccEmpireDist"></div>
    </section>
    <section class="cc-card" data-collapse="sinif">
      <div class="cc-head"><div><h3>Sınıf dağılımı</h3></div></div>
      <div class="cc-body" id="ccJobDist"></div>
    </section>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (!$stat && !$admin && !$duyuru): ?>
    <div class="alert alert-info">Hoş geldiniz. Anasayfa bilgilerini görmek için yetkiniz bulunmuyor.</div>
  <?php endif; ?>
</div>

<script>
(function(){
  /* ikincil kartlar varsayılan kapalı; durum tarayıcıda hatırlanır */
  document.querySelectorAll('.cc-card[data-collapse]').forEach(function(card){
    var k='cc-acik-'+card.getAttribute('data-collapse'), head=card.querySelector(':scope > .cc-head');
    if(localStorage.getItem(k)!=='1') card.classList.add('cc-collapsed');
    if(!head) return;
    head.addEventListener('click',function(e){
      if(e.target.closest('button,a,input,select,textarea,.cc-seg')) return;
      var kapali=card.classList.toggle('cc-collapsed'); localStorage.setItem(k,kapali?'0':'1');
    });
  });
})();
</script>
<script src="<?=base_url('assets/js/syserr-aciklama.js')?>?v=<?=$ver('assets/js/syserr-aciklama.js')?>"></script>
<script src="<?=base_url('assets/js/anasayfa.js')?>?v=<?=$ver('assets/js/anasayfa.js')?>"></script>
<?=view('Static/Footer')?>
