<?=view('Static/Header')?>
<?php
  $canEdit = !empty($canEdit);
  $stats = $stats ?? null;
  $clock = $clock ?? null;
  $cssFile = FCPATH . 'assets/css/yasaklar.css';
  $durationLong = [3600 => 'bir saat', 86400 => 'bir gün', 604800 => 'bir hafta', 2592000 => 'bir ay', 0 => 'kaldırılana kadar'];
?>
<link rel="stylesheet" href="<?=base_url('assets/css/yasaklar.css')?>?v=<?=file_exists($cssFile) ? filemtime($cssFile) : 1?>">

<div class="container-xl yk" id="ykRoot"
     data-base="<?=base_url('Yasaklar')?>"
     data-oyuncu="<?=base_url('Oyuncu/Detay')?>"
     data-can-edit="<?=$canEdit ? 1 : 0?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>">

  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Yönetim</div>
        <h1 class="page-title">Yasaklar</h1>
        <div class="yk-sub">Hesap, sohbet, HWID ve IP yasaklarını tek yerden yönetin; yan hesapları bulun, geçmişi izleyin.</div>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'yasaklar',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Yasaklı hesap/IP ve kelimeleri yönetin.',
  'nkAdimlar' => ['Ekleyin veya kaldırın.', 'Hesap yasağı sonraki girişte geçerli olur.'],
])?>

  <?php if ($stats === null): ?>
    <div class="alert alert-danger">Oyun veritabanına bağlanılamadı. Sunucunun açık olduğunu kontrol edin.</div>
  <?php endif; ?>
  <?php if ($clock && abs($clock['diff']) > 300): ?>
    <div class="alert alert-warning">
      <strong>Saat farkı:</strong> oyun veritabanı <code><?=esc($clock['db'])?></code>, panel <code><?=esc($clock['panel'])?></code> gösteriyor.
      Ban süreleri veritabanı saatine göre hesaplanır; yine de sunucu saatini eşitlemeniz önerilir.
    </div>
  <?php endif; ?>

  <div class="yk-stats">
    <?php foreach (['perm' => 'Süresiz hesap banı', 'temp' => 'Süreli hesap banı', 'chat' => 'Susturulan karakter', 'hwid' => 'HWID yasağı', 'ip' => 'IP yasağı'] as $key => $label): ?>
      <div class="yk-stat yk-stat-<?=$key?>">
        <span><?=$label?></span>
        <strong data-stat="<?=$key?>"><?=$stats ? (int) $stats[$key] : '—'?></strong>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="yk-tabs" role="tablist">
    <button type="button" role="tab" class="active" data-tab="oyuncu">Oyuncu İşlemleri</button>
    <button type="button" role="tab" data-tab="aktif">Aktif Yasaklar</button>
    <button type="button" role="tab" data-tab="adres">IP &amp; HWID</button>
    <button type="button" role="tab" data-tab="gecmis">Geçmiş</button>
  </div>

  <!-- ================= OYUNCU ================= -->
  <section data-pane="oyuncu">
    <div class="row g-3">
      <div class="col-lg-4">
        <div class="yk-card">
          <div class="yk-head"><h3>Oyuncu bul</h3></div>
          <div class="yk-section">
            <input type="search" class="form-control" id="ykQ" maxlength="60" autocomplete="off" spellcheck="false" placeholder="Karakter, hesap, IP veya HWID">
            <div class="yk-hint" id="ykSearchHint">Yazdıkça aranır (en az 2 karakter).</div>
          </div>
          <div class="yk-results" id="ykResults"></div>
        </div>
      </div>

      <div class="col-lg-8">
        <div id="ykEmpty" class="yk-empty">Soldan bir oyuncu seçin. Hesap bilgileri, karakterler, yan hesaplar ve yasak işlemleri burada açılır.</div>

        <div id="ykAccount" hidden>
          <div class="yk-card">
            <div class="yk-head">
              <div>
                <h3 id="ykAccTitle"></h3>
                <p id="ykAccSub"></p>
              </div>
              <div class="yk-badges" id="ykAccBadges"></div>
            </div>
            <div class="yk-section" id="ykAccInfo"></div>
            <div class="yk-foot" id="ykAccQuick" hidden></div>
          </div>

          <?php if ($canEdit): ?>
          <div class="yk-card" id="ykBanCard">
            <div class="yk-head">
              <h3>Yasak uygula</h3>
              <div class="yk-seg" id="ykType">
                <button type="button" class="active" data-type="hesap">Hesap</button>
                <button type="button" data-type="chat">Chat</button>
                <button type="button" data-type="hwid">HWID</button>
                <button type="button" data-type="ip">IP</button>
                <button type="button" disabled title="Files'te ticaret banını okuyan bir C++ kontrolü yok">Ticaret <small>files desteği yok</small></button>
              </div>
            </div>

            <div class="yk-section">
              <div class="yk-note" data-note="hesap">Giriş engellenir ve oyundaysa anında atılır.</div>
              <div class="yk-note" data-note="chat" hidden>Karakter anında susturulur. Süre yalnızca karakter <strong>oyundayken</strong> azalır.</div>
              <div class="yk-note" data-note="hwid" hidden>Her girişte kontrol edilir; bu HWID'yi kullanan hesaplar oyundan atılır. HWID taklit edilebilir. Elle kaldırılana kadar sürer.</div>
              <div class="yk-note is-warn" data-note="ip" hidden>IP yasağı <strong>db ve game yeniden başlatılınca</strong> etkinleşir ve elle kaldırılana kadar sürer. Hemen etki için aşağıdaki hesap banını işaretleyin.</div>

              <div class="row g-3 mt-0">
                <div class="col-md-6" data-only="chat" hidden>
                  <label class="form-label" for="ykChar">Karakter</label>
                  <select class="form-select" id="ykChar"></select>
                </div>
                <div class="col-md-6" data-only="hwid" hidden>
                  <label class="form-label">HWID (son giriş)</label>
                  <input type="text" class="form-control yk-mono" id="ykAccHwid" readonly>
                </div>
                <div class="col-md-6" data-only="ip" hidden>
                  <label class="form-label" for="ykAccIp">IP adresi</label>
                  <select class="form-select" id="ykAccIp"></select>
                </div>
                <div class="col-md-6 d-flex align-items-end" data-only="ip" hidden>
                  <label class="form-check mb-1">
                    <input type="checkbox" class="form-check-input" id="ykIpAccounts">
                    <span class="form-check-label">Bu IP'deki hesapları da banla ve oyundan at (GM'ler hariç)</span>
                  </label>
                </div>
              </div>
            </div>

            <div class="yk-section" id="ykDurationBox">
              <div class="yk-title">Süre</div>
              <div class="yk-durations" id="ykDurations">
                <?php foreach ($durations as $seconds => $label): ?>
                  <button type="button" data-sec="<?=(int) $seconds?>" title="<?=esc($durationLong[$seconds] ?? '', 'attr')?>"><?=esc($label)?></button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="yk-section">
              <div class="yk-title">Sebep</div>
              <div class="yk-chips">
                <?php foreach ($reasons as $reason): ?>
                  <button type="button" class="yk-chip" data-reason="#ykReason"><?=esc($reason)?></button>
                <?php endforeach; ?>
              </div>
              <input type="text" class="form-control mt-2" id="ykReason" maxlength="200" placeholder="Sebep (geçmişe kaydedilir)">
            </div>

            <div class="yk-foot">
              <button type="button" class="btn btn-danger" id="ykApply">Yasağı uygula</button>
              <span class="yk-hint" id="ykApplyHint"></span>
            </div>
          </div>
          <?php endif; ?>

          <div class="yk-card">
            <div class="yk-head"><h3>Karakterler <span class="yk-count" id="ykCharCount">0</span></h3></div>
            <div class="table-responsive">
              <table class="table table-vcenter card-table">
                <thead><tr><th>Karakter</th><th>Seviye</th><th>Sınıf</th><th>Son IP</th><th>Son oyun</th><th>Sohbet</th></tr></thead>
                <tbody id="ykCharBody"></tbody>
              </table>
            </div>
          </div>

          <div class="yk-card">
            <div class="yk-head">
              <div>
                <h3>Yan hesaplar</h3>
                <p>Aynı HWID'yi veya aynı IP'yi kullanmış hesaplar. Ortak ağlarda (kafe, ev, yerel ağ) IP eşleşmesi tek başına kanıt değildir.</p>
              </div>
              <button type="button" class="btn btn-outline-primary btn-sm" id="ykRelatedBtn">Yan hesapları listele</button>
            </div>
            <div id="ykRelated"></div>
            <?php if ($canEdit): ?>
            <div class="yk-foot" id="ykBulk" hidden>
              <button type="button" class="btn btn-danger btn-sm" id="ykBulkBan">Seçilenlere hesap banı</button>
              <span class="yk-hint">Yukarıdaki süre ve sebep kullanılır. GM hesapları atlanır.</span>
            </div>
            <?php endif; ?>
          </div>

          <div class="yk-card">
            <div class="yk-head">
              <div><h3>IP geçmişi</h3><p>Giriş kayıtlarından (log.loginlog2) ve karakter bilgilerinden.</p></div>
            </div>
            <div class="table-responsive">
              <table class="table table-vcenter card-table">
                <thead><tr><th>IP</th><th>Giriş sayısı</th><th>Son görülme</th><th>Durum</th></tr></thead>
                <tbody id="ykIpHistory"></tbody>
              </table>
            </div>
          </div>

          <div class="yk-card">
            <div class="yk-head"><h3>Bu oyuncunun yasak geçmişi</h3></div>
            <div class="table-responsive">
              <table class="table table-vcenter card-table">
                <thead><tr><th>Tarih</th><th>Tür</th><th>Hedef</th><th>Sebep</th><th>Süre</th><th>GM</th><th>Durum</th></tr></thead>
                <tbody id="ykAccHistory"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= AKTIF ================= -->
  <section data-pane="aktif" hidden>
    <div class="yk-card">
      <div class="yk-head">
        <h3>Hesap banları</h3>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-refresh="aktif">Yenile</button>
      </div>
      <div class="table-responsive yk-scroll">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Hesap</th><th>Tür</th><th>Kalan</th><th>Sebep</th><th>GM</th><th>Tarih</th><th></th></tr></thead>
          <tbody id="ykActiveAcc"></tbody>
        </table>
      </div>
    </div>
    <div class="yk-card">
      <div class="yk-head"><div><h3>Chat banları</h3><p>Kalan süre oyun içi süredir; oyundaki karakter için son kayıttaki değer görünür.</p></div></div>
      <div class="table-responsive yk-scroll">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Karakter</th><th>Kalan</th><th>Sebep</th><th>GM</th><th>Tarih</th><th></th></tr></thead>
          <tbody id="ykActiveChat"></tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ================= IP & HWID ================= -->
  <section data-pane="adres" hidden>
    <div class="row g-3">
      <div class="col-xl-6">
        <div class="yk-card">
          <div class="yk-head">
            <div><h3>HWID yasakları</h3><p><code>account.yasaklimac</code> · her girişte kontrol edilir</p></div>
            <span class="yk-pill ok">anında</span>
          </div>
          <?php if ($canEdit): ?>
          <form class="yk-section" id="ykHwidForm" autocomplete="off">
            <input type="text" class="form-control yk-mono mb-2" name="hwid" maxlength="255" placeholder="HWID (örn. 00:1A:2B:3C:4D:5E)">
            <div class="input-group">
              <input type="text" class="form-control" name="sebep" maxlength="200" placeholder="Sebep" list="ykReasonList">
              <button type="submit" class="btn btn-danger">Yasakla</button>
            </div>
          </form>
          <?php endif; ?>
          <div class="table-responsive yk-scroll">
            <table class="table table-vcenter card-table">
              <thead><tr><th>HWID / hesaplar</th><th>Sebep</th><th>GM</th><th></th></tr></thead>
              <tbody id="ykHwidBody"></tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="col-xl-6">
        <div class="yk-card">
          <div class="yk-head">
            <div><h3>IP yasakları</h3><p><code>account.iptocountry</code> · açılışta okunur</p></div>
            <span class="yk-pill warn">yeniden başlatma gerekir</span>
          </div>
          <?php if ($canEdit): ?>
          <form class="yk-section" id="ykIpForm" autocomplete="off">
            <input type="text" class="form-control yk-mono mb-2" name="ip" maxlength="15" placeholder="IPv4 adresi (örn. 203.0.113.10)">
            <div class="input-group">
              <input type="text" class="form-control" name="sebep" maxlength="200" placeholder="Sebep" list="ykReasonList">
              <button type="submit" class="btn btn-danger">Yasakla</button>
            </div>
            <div class="yk-hint">Ekleme ve kaldırma, db ile game yeniden başlatılınca geçerli olur.</div>
          </form>
          <?php endif; ?>
          <div class="table-responsive yk-scroll">
            <table class="table table-vcenter card-table">
              <thead><tr><th>IP</th><th>Sebep</th><th>GM</th><th></th></tr></thead>
              <tbody id="ykIpBody"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    <datalist id="ykReasonList">
      <?php foreach ($reasons as $reason): ?><option value="<?=esc($reason, 'attr')?>"></option><?php endforeach; ?>
    </datalist>
  </section>

  <!-- ================= GECMIS ================= -->
  <section data-pane="gecmis" hidden>
    <div class="yk-card">
      <div class="yk-head">
        <div><h3>Yasak geçmişi</h3><p>Son 200 kayıt · kim, ne zaman, ne sebeple</p></div>
        <div class="d-flex flex-wrap gap-2">
          <select class="form-select form-select-sm w-auto" id="ykHistType">
            <option value="">Tüm türler</option>
            <option value="hesap">Hesap</option>
            <option value="chat">Chat</option>
            <option value="hwid">HWID</option>
            <option value="ip">IP</option>
          </select>
          <input type="search" class="form-control form-control-sm yk-histq" id="ykHistQ" maxlength="60" placeholder="Hesap, karakter, GM, sebep">
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr><th>Tarih</th><th>Tür</th><th>Hedef</th><th>Sebep</th><th>Süre</th><th>GM</th><th>Durum</th></tr></thead>
          <tbody id="ykHistBody"></tbody>
        </table>
      </div>
    </div>
  </section>
</div>
<?=view('Static/Footer')?>
