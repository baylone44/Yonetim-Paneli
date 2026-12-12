<?=view('Static/Header')?>
<?php $canEdit = IsAllowedViewModule('esyaDuzenleyebilsin'); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/esya-pro.css') ?>?v=<?= @filemtime(FCPATH.'assets/css/esya-pro.css') ?>">

<div class="container-xl ep-page">
  <div class="page-header d-print-none">
    <div class="row align-items-center g-2">
      <div class="col">
        <ol class="breadcrumb breadcrumb-alternate mb-1" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Esya.sayfa.esyaYonetimi')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Esya/Index')?>"><?=lang('Esya.sayfa.esyalar')?></a></li>
        </ol>
        <h2 class="page-title ep-title">Eşya Yönetim Merkezi</h2>
      </div>
      <?php if ($canEdit): ?>
      <div class="col-auto ep-actions">
        <button type="button" class="btn ep-btn-ghost" id="btnBekleyenler" title="Sunucuya henüz gönderilmemiş değişiklikler">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          Bekleyenler <span class="ep-count" id="bekleyenSayi">0</span>
        </button>
        <button type="button" class="btn ep-btn-ghost" id="btnKirikIkon" title="İkonu eksik/kırık eşyaları bul">
          <svg class="ep-ic" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M3 15l5-5 4 4 3-3 6 6M9 8h.01"/><path d="M4 4l16 16"/></svg>
          Kırık İkonlar
        </button>
        <button type="button" class="btn ep-btn-ghost" id="btnTopluFiyat">
          <svg class="ep-ic" viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
          Toplu Fiyat
        </button>
        <button type="button" class="btn ep-btn-ghost" id="btnYeni">
          <svg class="ep-ic" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Yeni Eşya
        </button>
        <?php if (p2pStatus==1): ?>
        <form class="SunucuyaGonder d-inline">
          <button type="submit" class="btn btn-primary ep-send" id="btnGonder">
            <svg class="ep-ic" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="8" rx="3"/><path d="M12 20h-6a3 3 0 0 1 -3 -3v-2a3 3 0 0 1 3 -3h10.5M7 8v.01M7 16v.01M18 14v7M15 18l3 3 3-3"/></svg>
            <?=lang('Genel.sunucuyaGonder')?> <span class="ep-count ep-count-light" id="gonderSayi" style="display:none">0</span>
          </button>
        </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'esya',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Eşya (item_proto) özelliklerini düzenleyin, yeni eşya ekleyin.',
  'nkAdimlar' => ['Listeden eşyayı seçip değerleri değiştirin.', '**Sunucuya Gönder** ile item_proto.txt yedeklenip yazılır ve RELOAD p gönderilir.'],
  'nkIpucu'   => 'Yeni vnum eklediyseniz istemci tarafında da (item_list/proto) tanımlı olmalıdır.',
])?>

  <div class="ep-card ep-filters">
    <div class="row g-2 align-items-end">
      <div class="col-lg-4">
        <label class="ep-lbl">Eşya adı / VNUM</label>
        <div class="ep-search">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M21 21l-6-6"/></svg>
          <input type="text" id="fQ" class="form-control" placeholder="Örn: kılıç, 11200 ..." autocomplete="off">
        </div>
      </div>
      <div class="col-lg-3 col-md-6">
        <label class="ep-lbl">Eşya türü</label>
        <select id="fTur" class="form-select"></select>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Seviye aralığı</label>
        <div class="input-group">
          <input type="number" id="fLvMin" class="form-control" placeholder="Min" min="0" max="250">
          <span class="input-group-text">–</span>
          <input type="number" id="fLvMax" class="form-control" placeholder="Max" min="0" max="250">
        </div>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Sıralama</label>
        <select id="fSort" class="form-select">
          <option value="vnum:asc">VNUM (artan)</option>
          <option value="vnum:desc">VNUM (azalan)</option>
          <option value="ad:asc">Ad (A–Z)</option>
          <option value="seviye:desc">Seviye (yüksek)</option>
          <option value="seviye:asc">Seviye (düşük)</option>
          <option value="alis:desc">Alış fiyatı (yüksek)</option>
          <option value="satis:desc">Satış fiyatı (yüksek)</option>
        </select>
      </div>
      <div class="col-lg-1 col-md-6 d-flex gap-1">
        <button type="button" class="btn ep-btn-ghost w-100" id="fReset" title="Filtreleri temizle">Sıfırla</button>
      </div>
    </div>
    <div class="ep-chips" id="chips"></div>
    <div class="ep-meta">
      <div><b id="mToplam">0</b> eşya bulundu <span class="ep-sel" id="mSecili" style="display:none"></span></div>
      <div class="d-flex align-items-center gap-2">
        <label class="ep-check ep-check-sm"><input type="checkbox" id="fBekleyen"> Yalnız bekleyenler</label>
        <select id="fLen" class="form-select form-select-sm" style="width:auto">
          <option>25</option><option>50</option><option>100</option>
        </select>
      </div>
    </div>
  </div>

  <div class="ep-card ep-tablecard">
    <div class="table-responsive">
      <table class="table ep-table" id="epTable">
        <thead>
          <tr>
            <?php if ($canEdit): ?><th style="width:34px"><input type="checkbox" id="chkAll" title="Sayfadakileri seç"></th><?php endif; ?>
            <th class="sortable" data-s="vnum">Eşya</th>
            <th>Tür • Alt tür</th>
            <th class="sortable" data-s="seviye">Seviye</th>
            <th class="sortable text-end" data-s="alis" title="Oyuncunun NPC'den satın alma fiyatı (gold)">Alış (Yang)</th>
            <th class="sortable text-end" data-s="satis" title="Oyuncunun NPC'ye satış fiyatı (shop_buy_price)">Satış (Yang)</th>
            <th>Sonraki +Basma</th>
            <th class="text-center">İstif</th>
            <th class="text-end">İşlem</th>
          </tr>
        </thead>
        <tbody id="epBody"><tr><td colspan="9" class="ep-empty">Yükleniyor…</td></tr></tbody>
      </table>
    </div>
    <div class="ep-pager">
      <div class="ep-pinfo" id="pInfo"></div>
      <div class="ep-pbtns" id="pBtns"></div>
    </div>
  </div>
</div>

<?php if ($canEdit): ?>
<!-- ======================= EŞYA DÜZENLE ======================= -->
<div class="modal modal-blur fade ep-modal" id="duzenle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <form class="Duzenle" autocomplete="off" onsubmit="return false">
        <div class="ep-mhead">
          <div class="ep-hero">
            <div class="ep-bigicon" id="hIkon"><span>?</span></div>
            <div class="ep-hinfo">
              <div class="ep-hname" id="hAd">—</div>
              <div class="ep-hbadges">
                <span class="ep-badge ep-b-vnum" id="hVnum">VNUM</span>
                <span class="ep-badge ep-b-type" id="hTur">—</span>
                <span class="ep-badge ep-b-lv" id="hLv" style="display:none"></span>
                <span class="ep-badge ep-b-pend" id="hBekliyor" style="display:none">Gönderilmeyi bekliyor</span>
              </div>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
        </div>
        <div class="modal-body ep-mbody">
          <ul class="nav ep-tabs" role="tablist">
            <li class="nav-item"><a href="#tGenel" class="nav-link active" data-ep-tab="tGenel"><?=lang('Esya.sayfa.genel')?></a></li>
            <li class="nav-item"><a href="#tYuk" class="nav-link" data-ep-tab="tYuk"><?=lang('Esya.sayfa.yukseltme')?></a></li>
            <li class="nav-item"><a href="#tEfsun" class="nav-link" data-ep-tab="tEfsun"><?=lang('Esya.sayfa.efsun')?></a></li>
            <li class="nav-item"><a href="#tDeger" class="nav-link" data-ep-tab="tDeger"><?=lang('Esya.sayfa.deger')?></a></li>
            <li class="nav-item"><a href="#tSocket" class="nav-link" data-ep-tab="tSocket"><?=lang('Esya.sayfa.socket')?></a></li>
            <li class="nav-item"><a href="#tDrop" class="nav-link" data-ep-tab="tDrop"><?=lang('Canavar.sayfa.drop')?></a></li>
            <li class="nav-item"><a href="#tAcik" class="nav-link" data-ep-tab="tAcik">Açıklamalar</a></li>
          </ul>
          <div class="ep-panes">
            <!-- GENEL -->
            <div class="ep-pane active" id="tGenel">
              <div class="row g-3">
                <div class="col-12">
                  <label class="ep-lbl">Eşya adı <span class="ep-hint">(oyunda görünen · en fazla 24 karakter)</span></label>
                  <input type="text" name="locale_name" class="form-control form-control-lg" maxlength="24">
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">Tür (Type)</label>
                  <select name="type" class="form-select"></select>
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">Alt tür (Subtype)</label>
                  <select name="subtype" class="form-select"></select>
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">Giyilme yeri (Wearflag)</label>
                  <select name="wearflag" class="form-select"></select>
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">Efsun tipi (Addon Type)</label>
                  <select name="addon_type" class="form-select"></select>
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">Seviye sınırı</label>
                  <div class="input-group">
                    <select name="limittype0" class="form-select" style="max-width:48%"></select>
                    <input type="number" name="limitvalue0" class="form-control" placeholder="Değer">
                  </div>
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">İkinci sınır</label>
                  <div class="input-group">
                    <select name="limittype1" class="form-select" style="max-width:48%"></select>
                    <input type="number" name="limitvalue1" class="form-control" placeholder="Değer">
                  </div>
                </div>

                <div class="col-lg-7">
                  <div class="ep-box">
                    <div class="ep-boxh">Kısıtlamalar (Antiflag)
                      <span class="ep-anti-sum">Değer: <b id="antiSum">0</b></span>
                    </div>
                    <div class="row g-2" id="antiMain"></div>
                    <a href="#" class="ep-more" id="antiMoreBtn">Diğer kısıtlamalar ▾</a>
                    <div class="row g-2 mt-1" id="antiMore" style="display:none"></div>
                    <input type="hidden" name="antiflag" value="0">
                  </div>
                </div>
                <div class="col-lg-5">
                  <div class="ep-box">
                    <div class="ep-boxh">Özellikler (Flag) <span class="ep-anti-sum">Değer: <b id="flagSum">0</b></span></div>
                    <div class="row g-2" id="flagMain"></div>
                    <input type="hidden" name="flag" value="0">
                  </div>
                  <div class="ep-box mt-3">
                    <div class="ep-boxh">Parlama (Specular)
                      <span class="ep-anti-sum"><b id="specVal">0</b>%</span>
                    </div>
                    <input type="range" name="specular" class="ep-range" min="0" max="100" step="1" value="0">
                    <div class="ep-rangeticks"><span>%0</span><span>%25</span><span>%50</span><span>%75</span><span>%100</span></div>
                    <input type="hidden" name="specular_orig" value="">
                    <div class="ep-hint" id="specNote"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- YUKSELTME -->
            <div class="ep-pane" id="tYuk">
              <div class="row g-3">
                <div class="col-md-5">
                  <label class="ep-lbl">Sonraki +Basma eşyası (VNUM)</label>
                  <input type="number" name="refined_vnum" class="form-control">
                  <div class="ep-next" id="nextPrev">—</div>
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Yükseltme ID (refine_set)</label>
                  <input type="number" name="refine_set" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="ep-lbl">Efsun açılma şansı %</label>
                  <input type="number" name="magic_pct" class="form-control" min="0" max="100">
                </div>
                <div class="col-12">
                  <button type="button" class="btn ep-btn-ghost" id="btnSetGor">
                    <svg class="ep-ic" viewBox="0 0 24 24"><path d="M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5M3 17l9 5 9-5"/></svg>
                    +0 … +9 Set Görünümünü Aç
                  </button>
                </div>
              </div>
            </div>

            <!-- EFSUN -->
            <div class="ep-pane" id="tEfsun">
              <div class="ep-note">Eşyanın üzerinde sabit olarak gelen bonuslar (applytype/applyvalue). Boş bırakmak için “Yok” seçin ve değeri 0 yapın.</div>
              <div class="row g-3" id="efsunRows"></div>
            </div>

            <!-- DEGER -->
            <div class="ep-pane" id="tDeger">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="ep-lbl">Alış fiyatı <span class="ep-hint">(oyuncu NPC'den alırken · gold)</span></label>
                  <div class="input-group"><input type="number" name="gold" class="form-control"><span class="input-group-text">Yang</span></div>
                </div>
                <div class="col-md-6">
                  <label class="ep-lbl">Satış fiyatı <span class="ep-hint">(oyuncu NPC'ye satarken · shop_buy_price)</span></label>
                  <div class="input-group"><input type="number" name="shop_buy_price" class="form-control"><span class="input-group-text">Yang</span></div>
                </div>
                <div class="col-12"><div class="ep-boxh" style="margin-top:6px">Değerler (value0 – value5)</div><div class="ep-hint" id="valueHint"></div></div>
                <div class="col-md-4" v="0"><label class="ep-lbl" data-vl="0">Değer 0</label><input type="number" name="value0" class="form-control"></div>
                <div class="col-md-4" v="1"><label class="ep-lbl" data-vl="1">Değer 1</label><input type="number" name="value1" class="form-control"></div>
                <div class="col-md-4" v="2"><label class="ep-lbl" data-vl="2">Değer 2</label><input type="number" name="value2" class="form-control"></div>
                <div class="col-md-4" v="3"><label class="ep-lbl" data-vl="3">Değer 3</label><input type="number" name="value3" class="form-control"></div>
                <div class="col-md-4" v="4"><label class="ep-lbl" data-vl="4">Değer 4</label><input type="number" name="value4" class="form-control"></div>
                <div class="col-md-4" v="5"><label class="ep-lbl" data-vl="5">Değer 5</label><input type="number" name="value5" class="form-control"></div>
              </div>
            </div>

            <!-- SOCKET -->
            <div class="ep-pane" id="tSocket">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="ep-lbl">Soket açılma şansı % <span class="ep-hint">(socket_pct)</span></label>
                  <input type="number" name="socket_pct" class="form-control" min="0" max="100">
                </div>
                <div class="col-12">
                  <div class="ep-note ep-note-warn">Socket0–5 yalnızca veritabanında tutulur; sunucu (<code>item_proto.txt</code>) bu alanları içermediği için oyuna yansımaz ve her <code>RELOAD</code>’da sıfırlanır.</div>
                </div>
                <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="col-md-4"><label class="ep-lbl">Socket <?=$i?></label><input type="number" name="socket<?=$i?>" class="form-control"></div>
                <?php endfor; ?>
                <div class="col-md-4"><label class="ep-lbl">Ağırlık (weight)</label><input type="number" name="weight" class="form-control"></div>
              </div>
            </div>

            <!-- DROP -->
            <div class="ep-pane" id="tDrop">
              <div class="row g-2 align-items-end">
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Genel.canavar')?></label><select class="form-select Canavarlar" name="mob_vnum" style="width:100%"></select></div>
                <div class="col-md-2"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="count" class="form-control" value="1"></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="prob" class="form-control" value="0"></div>
                <input type="hidden" name="item_vnum" value="">
                <div class="col-md-3"><button type="button" class="btn btn-primary w-100 DropEkleButton"><?=lang('Canavar.sayfa.dropEkle')?></button></div>
              </div>
              <hr>
              <div class="table-responsive">
                <table class="table ep-table w-100" id="drop-datatable">
                  <thead><tr>
                    <th><?=lang('Genel.canavar')?></th><th><?=lang('Genel.adet')?></th><th><?=lang('Genel.sans')?></th>
                    <th data-orderable="false" class="text-center"><?=lang('Genel.islemler')?></th>
                  </tr></thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>

            <!-- ACIKLAMALAR -->
            <div class="ep-pane" id="tAcik">
              <div class="ep-note">Oyun içi tooltip açıklaması (<code>itemdesc.txt</code>) panelde saklanır ve <code>writable/itemdesc_export.txt</code> olarak dışa aktarılır. Oyunda görünen eşya adı <b>Genel</b> sekmesinden düzenlenir ve sunucuya gönderilir.</div>
              <div class="row g-3">
                <div class="col-12">
                  <label class="ep-lbl">Görünen ad <span class="ep-hint" id="aciklamaMeta"></span></label>
                  <input type="text" class="form-control" id="aciklamaName" maxlength="128">
                </div>
                <div class="col-12">
                  <label class="ep-lbl">Açıklama</label>
                  <textarea class="form-control" id="aciklamaDesc" rows="8" placeholder="Eşya açıklaması… (Enter = yeni satır)"></textarea>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                  <button type="button" class="btn btn-primary" id="aciklamaKaydetBtn">Açıklamayı Kaydet</button>
                  <button type="button" class="btn ep-btn-ghost" id="aciklamaYenileBtn">Yenile</button>
                  <button type="button" class="btn ep-btn-ghost" id="aciklamaCekBtn">Oyundan Toplu Çek</button>
                  <span class="small" id="aciklamaStatus"></span>
                </div>
              </div>
            </div>
          </div>
          <input type="hidden" name="vnum" value="">
        </div>
        <div class="modal-footer ep-mfoot">
          <div class="me-auto ep-hint">Kaydedince değişiklik panel veritabanına işlenir; oyuna yansıması için <b>Sunucuya Gönder</b> gerekir.</div>
          <button type="button" class="btn ep-btn-ghost" id="btnKopyaBu">Bu eşyayı kopyala</button>
          <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button>
          <button type="submit" class="btn btn-primary" id="btnKaydet">Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- drop düzenle (iç içe modal olmaması için ayrı) -->
<div class="modal modal-blur fade ep-modal ep-top" id="dropDuzenle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content ep-mc">
      <div class="modal-header"><h5 class="modal-title"><?=lang('Canavar.sayfa.dropDuzenle')?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12"><label class="ep-lbl"><?=lang('Genel.canavar')?></label><input type="text" name="locale_name" class="form-control" disabled></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="newCount" class="form-control"></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="newProb" class="form-control"></div>
        </div>
        <input type="hidden" name="drop_item_vnum"><input type="hidden" name="drop_count"><input type="hidden" name="drop_prob"><input type="hidden" name="drop_mob_vnum">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal"><?=lang('Genel.iptal')?></button>
        <button type="button" class="btn btn-primary DropGuncelleButon"><?=lang('Canavar.sayfa.dropDuzenle')?></button>
      </div>
    </div>
  </div>
</div>

<!-- ======================= SET GÖRÜNÜMÜ ======================= -->
<div class="modal modal-blur fade ep-modal" id="setModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-fullscreen-xl-down modal-dialog-centered modal-dialog-scrollable" style="max-width:1320px">
    <div class="modal-content ep-mc">
      <div class="modal-header">
        <div>
          <h5 class="modal-title">+0 … +9 Set Görünümü</h5>
          <div class="ep-hint" id="setBaslik"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0">
        <div class="ep-setwrap"><table class="table ep-settable" id="setTable"></table></div>
      </div>
      <div class="modal-footer">
        <div class="me-auto ep-hint">Hücreleri doğrudan düzenleyin · değişen satırlar sarı işaretlenir · <b>Kademe adına</b> tıklayarak tek eşyayı açabilirsiniz.</div>
        <button type="button" class="btn ep-btn-ghost" id="btnSetKopyala">Seti kopyala…</button>
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button>
        <button type="button" class="btn btn-primary" id="btnSetKaydet">Değişiklikleri Kaydet</button>
      </div>
    </div>
  </div>
</div>

<!-- ======================= KOPYALA / YENİ ======================= -->
<div class="modal modal-blur fade ep-modal ep-top" id="kopyaModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content ep-mc">
      <div class="modal-header"><h5 class="modal-title" id="kopyaBaslik">Eşya kopyala</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12" id="kopyaKaynakWrap">
            <label class="ep-lbl">Kaynak eşya (VNUM) <span class="ep-hint">boş/0 = sıfırdan yeni eşya</span></label>
            <input type="number" id="kopyaKaynak" class="form-control" min="0">
          </div>
          <div class="col-md-6">
            <label class="ep-lbl">Yeni VNUM</label>
            <div class="input-group"><input type="number" id="kopyaVnum" class="form-control" placeholder="Boş bırak = otomatik"><button class="btn ep-btn-ghost" type="button" id="kopyaBos">Boş bul</button></div>
          </div>
          <div class="col-md-6">
            <label class="ep-lbl">Yeni ad <span class="ep-hint" id="kopyaAdHint"></span></label>
            <input type="text" id="kopyaAd" class="form-control" maxlength="24">
          </div>
          <div class="col-12 ep-note" id="kopyaSetNot" style="display:none">Tüm kademeler (+0…+N) yeni VNUM bloğuna kopyalanır, “Sonraki +Basma” zinciri yeni vnumlara bağlanır.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Vazgeç</button>
        <button type="button" class="btn btn-primary" id="kopyaOlustur">Oluştur</button>
      </div>
    </div>
  </div>
</div>

<!-- ======================= TOPLU FİYAT ======================= -->
<div class="modal modal-blur fade ep-modal" id="fiyatModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <div class="modal-header"><h5 class="modal-title">Toplu Fiyat Güncelleme</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="ep-note" id="fiyatKapsam">—</div>
        <div class="row g-3">
          <div class="col-md-4"><label class="ep-lbl">Hangi fiyat?</label>
            <select id="fiyatHedef" class="form-select"><option value="ikisi">Alış + Satış</option><option value="alis">Yalnız Alış (gold)</option><option value="satis">Yalnız Satış (shop_buy_price)</option></select></div>
          <div class="col-md-4"><label class="ep-lbl">İşlem</label>
            <select id="fiyatIslem" class="form-select"><option value="yuzde">Yüzde artır/azalt (%)</option><option value="carp">Çarpan (×)</option><option value="ekle">Sabit tutar ekle/çıkar</option><option value="sabit">Sabit değere ayarla</option></select></div>
          <div class="col-md-2"><label class="ep-lbl">Değer</label><input type="number" id="fiyatDeger" class="form-control" step="any" placeholder="10"></div>
          <div class="col-md-2"><label class="ep-lbl">Yuvarla</label>
            <select id="fiyatYuvarla" class="form-select"><option value="1">1</option><option value="10">10</option><option value="100">100</option><option value="1000">1.000</option></select></div>
        </div>
        <div class="mt-3" id="fiyatOnizleme"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button>
        <button type="button" class="btn ep-btn-ghost" id="fiyatOnizle">Önizle</button>
        <button type="button" class="btn btn-primary" id="fiyatUygula" disabled>Uygula</button>
      </div>
    </div>
  </div>
</div>

<!-- ======================= KIRIK İKON ======================= -->
<div class="modal modal-blur fade ep-modal" id="ikonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <div class="modal-header"><div><h5 class="modal-title">Kırık / Eksik İkonlar</h5><div class="ep-hint" id="ikonOzet">Taranıyor…</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body p-0">
        <div class="p-3 pb-2"><input type="text" id="ikonAra" class="form-control" placeholder="Listede ara (vnum / ad)"></div>
        <div class="table-responsive"><table class="table ep-table"><tbody id="ikonBody"></tbody></table></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn ep-btn-ghost" id="ikonYenile">Yeniden tara</button><button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button></div>
    </div>
  </div>
</div>

<!-- ======================= BEKLEYENLER ======================= -->
<div class="modal modal-blur fade ep-modal" id="bekModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <div class="modal-header"><div><h5 class="modal-title">Sunucuya Gönderilmeyi Bekleyenler</h5><div class="ep-hint" id="bekOzet"></div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body p-0"><div class="table-responsive"><table class="table ep-table"><tbody id="bekBody"></tbody></table></div></div>
      <div class="modal-footer"><button type="button" class="btn ep-btn-ghost text-danger" id="bekTemizle">Tümünü bekleyenlerden çıkar</button><button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button></div>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
window.EsyaMaps = <?= json_encode($esyaMaps, JSON_UNESCAPED_UNICODE) ?>;
window.EsyaCSRF = {name: <?= json_encode(csrf_token()) ?>, hash: <?= json_encode(csrf_hash()) ?>};
window.EsyaCan = {edit: <?= $canEdit ? 'true' : 'false' ?>};
</script>
<?=view('Static/Footer')?>
