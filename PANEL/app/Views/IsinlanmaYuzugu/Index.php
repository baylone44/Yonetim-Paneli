<?=view('Static/Header')?>
<link rel="stylesheet" href="<?=base_url('assets/css/esya-pro.css')?>?v=<?=@filemtime(FCPATH.'assets/css/esya-pro.css')?>">
<link rel="stylesheet" href="<?=base_url('assets/css/isinlanma-yuzugu.css')?>?v=<?=@filemtime(FCPATH.'assets/css/isinlanma-yuzugu.css')?>">
<?php
  $canEdit = !empty($canEdit);
  $ic = function ($d) { return '<svg class="ep-ic" viewBox="0 0 24 24">' . $d . '</svg>'; };
?>
<div class="container-xl ep-page iy-page">
  <div class="page-header d-print-none">
    <div class="row align-items-center g-2">
      <div class="col">
        <ol class="breadcrumb breadcrumb-alternate mb-1" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>">Sistemler</a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('IsinlanmaYuzugu/Index')?>">Işınlanma Yüzüğü</a></li>
        </ol>
        <h2 class="page-title ep-title">Işınlanma Yüzüğü Yönetimi</h2>
        <div class="ep-sub">Eşya <code id="iyVnumTxt">40001</code> · <code>turkey/quest/teleport.lua</code> (quest <code>tpring</code>) · “Sunucuya Gönder” dosyayı yedekleyip yazar, <code>qc</code> ile derler ve açık tüm core’lara <code>RELOAD q</code> yollar (reboot gerekmez)</div>
      </div>
      <?php if ($canEdit): ?>
      <div class="col-auto ep-actions">
        <button type="button" class="btn ep-btn-ghost" id="iyCatNew"><?=$ic('<path d="M12 5v14M5 12h14"/>')?>Yeni Kategori</button>
        <button type="button" class="btn ep-btn-ghost" id="iyPtNew"><?=$ic('<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>')?>Yeni Işınlanma Noktası</button>
        <div class="dropdown">
          <button type="button" class="btn ep-btn-ghost" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Diğer işlemler"><?=$ic('<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>')?></button>
          <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="#" id="iyPreview">Quest bloğu önizleme</a>
            <a class="dropdown-item" href="#" id="iyBackups">Sunucu yedekleri / geri dön</a>
            <a class="dropdown-item" href="<?=base_url('IsinlanmaYuzugu/QuestIndir')?>">Quest bloğunu indir</a>
            <a class="dropdown-item" href="#" id="iyMapsRefresh">Harita listesini yenile</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="#" id="iySeed">Sunucudaki mevcut menüyü yükle (sıfırlar)</a>
          </div>
        </div>
        <button type="button" class="btn btn-primary ep-send" id="iySend">
          <?=$ic('<rect x="3" y="4" width="18" height="8" rx="3"/><path d="M12 20h-6a3 3 0 0 1 -3 -3v-2a3 3 0 0 1 3 -3h10.5M7 8v.01M7 16v.01M18 14v7M15 18l3 3 3-3"/>')?>
          Sunucuya Gönder <span class="ep-count ep-count-light" id="iyDirty" style="display:none">!</span>
        </button>
      </div>
      <?php endif; ?>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'isinlanma',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Işınlanma yüzüğü noktalarını düzenleyin.',
  'nkAdimlar' => ['Nokta ekleyin/düzenleyin.', '**Uygula** ile quest yazılıp derlenir ve **RELOAD q** ile canlı yüklenir.'],
])?>

  <div class="iy-stats">
    <div class="iy-stat"><small>Kategori</small><b id="stCat">—</b> <span id="stCatOff"></span></div>
    <div class="iy-stat ok"><small>Aktif nokta</small><b id="stOn">—</b> <span id="stAll"></span></div>
    <div class="iy-stat warn"><small>Bakımda (pasif)</small><b id="stOff">—</b></div>
    <div class="iy-stat" id="stSrvBox"><small>Sunucu</small><b id="stSrv" style="font-size:1.05rem">—</b> <span id="stSrvSub"></span></div>
  </div>

  <div class="iy-alert warn d-none" id="iyMapsErr"></div>
  <div class="iy-alert dirty d-none" id="iyDirtyBar">Kaydedilmiş değişiklikler henüz oyuna gönderilmedi. <b>Sunucuya Gönder</b> ile yayınlayın.</div>

  <div class="ep-card iy-filters ep-filters">
    <div class="iy-row">
      <div style="flex:1 1 260px;max-width:420px">
        <label class="ep-lbl" for="iyQ">Hızlı arama</label>
        <div class="ep-search">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M21 21l-6-6"/></svg>
          <input type="text" id="iyQ" class="form-control" placeholder="Nokta, harita veya eşya adı…" autocomplete="off">
        </div>
      </div>
      <div>
        <label class="ep-lbl">Durum</label>
        <div class="iy-seg" id="iyStatus">
          <button type="button" data-v="all" class="on">Hepsi</button>
          <button type="button" data-v="on">Aktif</button>
          <button type="button" data-v="off">Bakımda</button>
        </div>
      </div>
      <?php if ($canEdit): ?>
      <div class="iy-ring">
        <div class="ep-icon" id="iyRingIcon"></div>
        <div>
          <label class="ep-lbl mb-1" for="iyVnum">Yüzük eşya kodu</label>
          <div class="d-flex gap-1"><input type="number" id="iyVnum" class="form-control form-control-sm" min="1"><button type="button" class="btn btn-sm ep-btn-ghost" id="iyVnumSave">Kaydet</button></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="iy-chips" id="iyChips"></div>
  </div>

  <div id="iyCats"></div>
</div>

<?php if ($canEdit): ?>
<!-- nokta düzenleme -->
<div class="modal modal-blur fade ep-modal iy-modal" id="iyPtModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <div class="ep-mhead">
        <div><h3 class="mb-0" id="iyPtTitle">Işınlanma noktası</h3><div class="ep-sub">Haritayı seçin, görsele tıklayarak koordinatı otomatik doldurun.</div></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body ep-mbody">
        <div class="iy-form">
          <div>
            <input type="hidden" id="fLink" value="0">
            <div class="iy-f"><label class="ep-lbl" for="fTitle">Menüde görünen ad</label><input class="form-control" id="fTitle" maxlength="64" placeholder="Örn: Yongan"></div>
            <div class="iy-f"><label class="ep-lbl" for="fCat">Kategori</label><select class="form-select" id="fCat"></select></div>
            <div class="iy-g2">
              <div class="iy-f"><label class="ep-lbl" for="fMin">Min. seviye</label><input type="number" class="form-control" id="fMin" min="1" max="250" value="1"></div>
              <div class="iy-f"><label class="ep-lbl" for="fMax">Maks. seviye</label><input type="number" class="form-control" id="fMax" min="1" max="250" value="120"></div>
            </div>
            <div class="iy-f"><label class="ep-lbl" for="fYang">Geçiş ücreti (Yang)</label><input type="number" class="form-control" id="fYang" min="0" value="0"><div class="iy-hint">0 = ücretsiz. Işınlanırken oyuncudan düşülür.</div></div>
            <div class="iy-f iy-combo">
              <label class="ep-lbl" for="fItemQ">Gerekli eşya <span class="ep-hint">(isteğe bağlı, kullanımda düşer)</span></label>
              <div class="iy-g2" style="grid-template-columns:1fr 90px">
                <input class="form-control" id="fItemQ" placeholder="Eşya adı veya vnum ara…" autocomplete="off">
                <input type="number" class="form-control" id="fItemN" min="1" max="200" value="1" title="Adet">
              </div>
              <div class="iy-combo-list" id="fItemList"></div>
              <div class="iy-chosen d-none" id="fItemChosen"></div>
              <input type="hidden" id="fItem" value="0">
            </div>
          </div>
          <div class="iy-right">
            <div class="iy-f iy-combo">
              <label class="ep-lbl" for="fMapQ">Harita</label>
              <input class="form-control" id="fMapQ" placeholder="Harita ara (örn. Yongan, Sohan, zindan)…" autocomplete="off">
              <div class="iy-combo-list" id="fMapList"></div>
              <input type="hidden" id="fMap" value="">
            </div>
            <div class="iy-pick" id="fPick"><div class="iy-pick-ph">Önce yukarıdan bir harita seçin.</div></div>
            <div class="iy-g2 mt-2">
              <div><label class="ep-lbl" for="fX">X</label><input type="number" class="form-control" id="fX" min="0" value="0"></div>
              <div><label class="ep-lbl" for="fY">Y</label><input type="number" class="form-control" id="fY" min="0" value="0"></div>
            </div>
            <div class="iy-hint" id="fCoordHint">Koordinatlar oyundaki haritada görünen X/Y değerleridir.</div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Vazgeç</button><button type="button" class="btn btn-primary" id="fSave">Kaydet</button></div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="modal modal-blur fade ep-modal" id="iyPreModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content ep-mc">
    <div class="ep-mhead"><div><h3 class="mb-0">Quest bloğu önizleme</h3><div class="ep-sub"><code>teleport.lua</code> içinde panelin yönettiği blok (yalnızca aktif kategori ve noktalar)</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
    <div class="p-3"><div class="iy-pre" id="iyPre">…</div></div>
  </div></div>
</div>

<div class="modal modal-blur fade ep-modal" id="iyBkModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content ep-mc">
    <div class="ep-mhead"><div><h3 class="mb-0">Sunucu yedekleri</h3><div class="ep-sub">Her gönderimden önce eski dosya <code>/root/panel_backups/tring</code> altına alınır.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
    <div class="p-3" id="iyBkBody">…</div>
  </div></div>
</div>

<script>
window.IY = {
  state: <?=json_encode($state, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP)?>,
  canEdit: <?=json_encode($canEdit)?>,
  csrf: {name: <?=json_encode(csrf_token())?>, hash: <?=json_encode(csrf_hash())?>},
  url: <?=json_encode([
    'durum' => base_url('IsinlanmaYuzugu/Durum'),
    'sunucuDurum' => base_url('IsinlanmaYuzugu/SunucuDurum'),
    'catEkle' => base_url('IsinlanmaYuzugu/CatEkle'),
    'catRename' => base_url('IsinlanmaYuzugu/CatRename'),
    'catSil' => base_url('IsinlanmaYuzugu/CatSil'),
    'catReorder' => base_url('IsinlanmaYuzugu/CatReorder'),
    'catToggle' => base_url('IsinlanmaYuzugu/CatToggle'),
    'ptSave' => base_url('IsinlanmaYuzugu/NoktaKaydet'),
    'ptCopy' => base_url('IsinlanmaYuzugu/NoktaKopyala'),
    'ptDel' => base_url('IsinlanmaYuzugu/NoktaSil'),
    'ptToggle' => base_url('IsinlanmaYuzugu/NoktaToggle'),
    'ptOrder' => base_url('IsinlanmaYuzugu/NoktaSirala'),
    'seed' => base_url('IsinlanmaYuzugu/SeedClassic'),
    'ayar' => base_url('IsinlanmaYuzugu/AyarKaydet'),
    'esyaAra' => base_url('IsinlanmaYuzugu/EsyaAra'),
    'kontrol' => base_url('IsinlanmaYuzugu/NoktaKontrol'),
    'send' => base_url('IsinlanmaYuzugu/SunucuyaGonder'),
    'restore' => base_url('IsinlanmaYuzugu/YedegeDon'),
    'preview' => base_url('IsinlanmaYuzugu/QuestOnizleme'),
    'maps' => base_url('IsinlanmaYuzugu/HaritaYenile'),
  ])?>
};
</script>
<?=view('Static/Footer')?>
