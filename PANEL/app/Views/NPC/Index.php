<link rel="stylesheet" href="<?= base_url('assets/css/npc-bas-style.css') ?>?v=20261202komuta3">
<?=view('Static/Header')?>
<?php
  $npcCanAdd    = IsAllowedViewModule('npcEkleyebilsin');
  $npcCanEdit   = IsAllowedViewModule('npcDuzenleyebilsin');
  $npcCanDelete = IsAllowedViewModule('npcSilebilsin');
  $npcCanSend   = ($npcCanAdd || $npcCanEdit) && p2pStatus == 1;
?>
<div class="container-xl" id="npcPage"
     data-can-add="<?= $npcCanAdd ? 1 : 0 ?>"
     data-can-edit="<?= $npcCanEdit ? 1 : 0 ?>"
     data-can-delete="<?= $npcCanDelete ? 1 : 0 ?>">
  <input type="hidden" id="npcCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col">
        <div class="page-pretitle">NPC Mağazalar</div>
        <h1 class="page-title"><?=lang('NPC.sayfa.npc')?></h1>
      </div>
      <div class="col-auto">
        <div class="btn-list align-items-center">
          <span class="npc-dirty" id="npcDirtyBadge" style="display:none" title="Yapılan değişiklikler oyuna henüz gönderilmedi"></span>
          <?php if ($npcCanEdit): ?>
            <button type="button" class="btn btn-outline-secondary" id="npcGeriAlBtn" style="display:none">Geri Al</button>
          <?php endif; ?>
          <button type="button" class="btn btn-outline-secondary" id="npcTaraBtn">Veri Kontrolü</button>
          <?php if ($npcCanAdd): ?>
            <button type="button" class="btn btn-dark" id="npcYeniBtn">+ Yeni NPC Ekle</button>
          <?php endif; ?>
          <?php if ($npcCanSend): ?>
            <button type="button" class="btn btn-primary npcSunucuyaGonder">Sunucuya Gönder</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?=view('partials/nasil_kullanilir', [
    'nkKey'     => 'npc',
    'nkDurum'   => 'anlik',
    'nkOzet'    => 'Oyundaki NPC mağazalarının satış listesini (eşya, adet, fiyat) buradan düzenlersiniz.',
    'nkAdimlar' => [
      'Listeden bir NPC kartına tıklayın; açılan pencerede mağazanın kategorileri ve eşyaları görünür. Üstteki **Ara / filtre düğmeleri** ile NPC’yi hızlıca bulun.',
      '**Eşya ekle**: eşya adı veya VNUM ile seçin, adet ve fiyatı (Yang veya takas eşyası) girip **Ekle**ye basın. Çok eşya için **VNUM listesi** ile toplu ekleyin.',
      'Birden fazla eşyayı işaretleyip **Yang ata / Fiyat % değiştir / Kopyala / Taşı / Sil** toplu işlemlerini kullanabilirsiniz. Bir mağaza en fazla 40 eşya alır.',
      '**Yeni NPC Ekle** ile yeni mağaza açılır. Yanlış yaptıysanız **Geri Al** son değişikliği döndürür.',
      'Değişiklikler önce panele kaydedilir; oyunda görünmesi için üstteki **Sunucuya Gönder** düğmesine basın (kaydedilmemiş değişiklik varsa uyarı rozeti çıkar).',
    ],
    'nkIpucu'   => '"Veri Kontrolü" kayıtlardaki hatalı/eksik girdileri tarar. Gönderme hata verirse sağ alt köşedeki AI Sistem Doktoru ile API ve port durumunu denetleyin.',
  ])?>

  <div class="row g-2 mb-3" id="npcStats"></div>

  <div class="row g-2 mb-3 align-items-center">
    <div class="col-12 col-lg">
      <div class="npc-chips" id="npcFiltre">
        <button type="button" class="npc-chip active" data-f="all">Tümü</button>
        <button type="button" class="npc-chip" data-f="items">Eşyalı</button>
        <button type="button" class="npc-chip" data-f="empty">Boş</button>
        <button type="button" class="npc-chip" data-f="near">Dolmak üzere (36+)</button>
        <button type="button" class="npc-chip" data-f="full">Dolu (40)</button>
      </div>
    </div>
    <div class="col-md-5 col-lg-4">
      <input type="text" class="form-control" id="npcAra" autocomplete="off" placeholder="Ara: NPC adı, mağaza adı veya ID" aria-label="<?=lang('Genel.arama')?>">
    </div>
    <div class="col-md-3 col-lg-2">
      <select class="form-select" id="npcSirala" aria-label="Sıralama">
        <option value="npc">NPC ID'ye göre</option>
        <option value="shop">Mağaza ID'ye göre</option>
        <option value="name">Ada göre</option>
        <option value="items">Eşya sayısına göre</option>
      </select>
    </div>
  </div>
  <div class="row g-3 mb-3" id="npcBasCards"><div class="col-12 text-muted">NPC kartları yükleniyor...</div></div>
</div>

<!-- NPC penceresi: kategoriler (mağazalar) + slot ızgarası + eşyalar -->
<div class="modal modal-blur fade" id="npcBasModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-scrollable modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="npcBasModalTitle">NPC</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <div class="npc-bas-hero">
          <img id="npcBasFace" src="" alt="">
          <div>
            <div class="fw-bold fs-4" id="npcBasName">-</div>
            <div class="text-muted" id="npcBasMeta"></div>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="text-uppercase text-muted npc-bas-caption">Kategoriler <span class="text-lowercase">(eşyayı sürükleyip kategoriye bırakın: taşı / kopyala)</span></div>
          <?php if ($npcCanAdd): ?>
            <button type="button" class="btn btn-sm btn-outline-primary" id="npcKategoriYeniBtn">+ Yeni kategori (mağaza)</button>
          <?php endif; ?>
        </div>
        <div id="npcBasCats"></div>

        <div id="npcBasEsyaPanel">
          <input type="hidden" id="npcBasActiveShop" value="0">
          <div class="npc-cat-bar">
            <div class="flex-grow-1">
              <div id="npcBasActiveLabel">Kategori seçin</div>
              <div class="npc-meter mt-1" title="Slot doluluğu"><div class="npc-meter-fill" id="npcMeterFill"></div></div>
            </div>
            <div class="npc-slot-count" id="npcSlotCount">0/40</div>
            <div class="btn-list">
              <?php if ($npcCanEdit): ?>
                <button type="button" class="btn btn-sm btn-primary" id="npcMagazaDuzenleBtn"><?=lang('NPC.sayfa.duzenle')?></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="npcSablonBtn">Şablonlar</button>
              <?php endif; ?>
              <?php if ($npcCanAdd && $npcCanEdit): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="npcKategoriKopyalaBtn">Kategoriyi Kopyala</button>
              <?php endif; ?>
              <?php if ($npcCanDelete): ?>
                <button type="button" class="btn btn-sm btn-danger" id="npcMagazaSilBtn">NPC Sil</button>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($npcCanEdit): ?>
          <div id="npcBasEditBox">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <strong><?=lang('NPC.sayfa.esyaDuzenle')?></strong>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="npcBasEditCancel"><?=lang('Genel.iptal')?></button>
            </div>
            <div class="row g-2 align-items-start">
              <div class="col-md-4"><div class="form-label">Eşya</div><select id="npcBasEditItem" class="form-control NpcBasItemSel" style="width:100%"></select></div>
              <div class="col-md-2"><div class="form-label">Adet</div><input type="number" id="npcBasEditCount" class="form-control" value="1" min="1" max="200"></div>
              <div class="col-md-3"><div class="form-label">Yang (toplam)</div><input type="number" id="npcBasEditPrice" class="form-control" value="0" min="0"><div class="small text-muted mt-1" id="npcBasEditHint"></div></div>
              <div class="col-md-3"><div class="form-label">&nbsp;</div><button type="button" class="btn btn-primary w-100" id="npcBasEditSave">Kaydet</button></div>
            </div>
            <div class="row g-2 mt-2"><div class="col-12 small text-muted">Yang ve en fazla 3 ek item <b>birlikte</b> girilebilir. <b>Yang</b> = bu satırın toplam fiyatı (0 ve ek item yoksa item_proto fiyatı). <b>Ek item adedi</b> = gereken toplam adet.</div></div>
            <div class="row g-2 mt-2">
              <?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="col-md-4"><div class="form-label">Ek item <?=$i?></div><select id="npcBasEditEx<?=$i?>" class="form-control NpcBasItemSel" style="width:100%"></select><input type="number" id="npcBasEditEx<?=$i?>c" class="form-control form-control-sm mt-1" value="0" min="0" placeholder="Adet"></div>
              <?php endfor; ?>
            </div>
            <input type="hidden" id="npcBasEditOldItem" value="0"><input type="hidden" id="npcBasEditOldCount" value="0">
          </div>
          <?php endif; ?>

          <div class="row g-3">
            <!-- B1: canlı 5x8 slot ızgarası -->
            <div class="col-12 col-xl-4">
              <div class="npc-grid-wrap">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <strong>Slot önizleme</strong>
                  <span class="small text-muted">5 × 8</span>
                </div>
                <div id="npcGrid" class="npc-grid"></div>
                <div class="small text-muted mt-2">Oyun, mağaza satırlarını <b>eşya VNUM sırasına</b> göre yükler; bu ızgara oyundaki gerçek slot sırasını gösterir. Eşyayı tıklayın: düzenle · sürükleyin: başka kategoriye taşı/kopyala.</div>
              </div>
            </div>
            <div class="col-12 col-xl-8">
              <ul class="nav nav-tabs mb-3" id="npcTabs" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#npcTabListe" role="tab">Eşyalar <span class="badge bg-secondary ms-1" id="npcTabN">0</span></a></li>
                <?php if ($npcCanEdit): ?>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#npcTabEkle" role="tab" id="npcTabEkleLink">Eşya Ekle</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#npcTabToplu" role="tab">Toplu VNUM Ekle</a></li>
                <?php endif; ?>
              </ul>
              <div class="tab-content">
                <div class="tab-pane fade show active" id="npcTabListe" role="tabpanel">
                  <div class="row g-2 mb-2">
                    <div class="col-md-6"><input type="text" class="form-control form-control-sm" id="npcItemAra" autocomplete="off" placeholder="Eşya adı veya VNUM ara"></div>
                    <div class="col-md-6">
                      <select class="form-select form-select-sm" id="npcItemFiltre">
                        <option value="all">Tüm eşyalar</option>
                        <option value="yang">Yang ile satılan</option>
                        <option value="ek">Ek item ile satılan</option>
                        <option value="default">Varsayılan fiyatlı</option>
                      </select>
                    </div>
                  </div>
                  <?php if ($npcCanEdit): ?>
                  <div class="npc-bulk" id="npcBulkBar" style="display:none">
                    <span class="me-2"><b id="npcBulkN">0</b> seçili</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bulk="yang">Yang ata</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bulk="yuzde">Fiyat % değiştir</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bulk="adet">Adet ata</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="kopyala">Kopyala…</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="tasi">Taşı…</button>
                    <button type="button" class="btn btn-sm btn-danger" data-bulk="sil">Seçilenleri sil</button>
                    <button type="button" class="btn btn-sm btn-link" data-bulk="temizle">Seçimi kaldır</button>
                  </div>
                  <?php endif; ?>
                  <div class="table-responsive">
                    <table class="table table-vcenter npc-table" id="npcBasItemTable">
                      <thead>
                        <tr>
                          <?php if ($npcCanEdit): ?><th style="width:34px"><input type="checkbox" class="form-check-input" id="npcSelAll" aria-label="Tümünü seç"></th><?php endif; ?>
                          <th style="width:44px"><button type="button" class="npc-bas-sort" data-sort="slot">#</button></th>
                          <th style="width:52px"></th>
                          <th><button type="button" class="npc-bas-sort" data-sort="item_vnum">Eşya</button></th>
                          <th><button type="button" class="npc-bas-sort" data-sort="count">Adet</button></th>
                          <th><button type="button" class="npc-bas-sort" data-sort="price">Yang</button></th>
                          <th>Ek item</th>
                          <th style="width:130px"></th>
                        </tr>
                      </thead>
                      <tbody id="npcBasItemTbody"><tr><td colspan="8" class="text-muted">Kategori seçin</td></tr></tbody>
                    </table>
                  </div>
                </div>

                <?php if ($npcCanEdit): ?>
                <div class="tab-pane fade" id="npcTabEkle" role="tabpanel">
                  <div id="npcBasAddForm" class="mb-3">
                    <div class="row g-2 align-items-start">
                      <div class="col-md-5"><div class="form-label">Eşya</div><select id="npcBasAddItem" class="form-control NpcBasItemSel" style="width:100%"></select></div>
                      <div class="col-md-2"><div class="form-label">Adet</div><input type="number" id="npcBasAddCount" class="form-control" value="1" min="1" max="200"></div>
                      <div class="col-md-3"><div class="form-label">Yang (toplam)</div><input type="number" id="npcBasAddPrice" class="form-control" value="0" min="0"><div class="small text-muted mt-1" id="npcBasAddHint"></div></div>
                      <div class="col-md-2"><div class="form-label">&nbsp;</div><button type="button" class="btn btn-primary w-100" id="npcBasAddBtn">Ekle</button></div>
                    </div>
                    <div class="row g-2 mt-2"><div class="col-12 small text-muted">Yang ve en fazla 3 ek item <b>birlikte</b> girilebilir. <b>Yang</b> = bu satırın toplam fiyatı (0 ve ek item yoksa item_proto fiyatı). <b>Ek item adedi</b> = gereken toplam adet.</div></div>
                    <div class="row g-2 mt-2">
                      <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="col-md-4"><div class="form-label">Ek item <?=$i?></div><select id="npcBasAddEx<?=$i?>" class="form-control NpcBasItemSel" style="width:100%"></select><input type="number" id="npcBasAddEx<?=$i?>c" class="form-control form-control-sm mt-1" value="0" min="0" placeholder="Adet"></div>
                      <?php endfor; ?>
                    </div>
                  </div>
                </div>

                <!-- B7: toplu VNUM ekleme -->
                <div class="tab-pane fade" id="npcTabToplu" role="tabpanel">
                  <div class="form-label">VNUM listesi <span class="text-muted small">(her satır: <code>vnum</code> · <code>vnum adet</code> · <code>vnum adet yang</code>)</span></div>
                  <textarea id="npcTopluMetin" class="form-control font-monospace" rows="6" placeholder="19&#10;27001 200&#10;70038 1 5000000"></textarea>
                  <div class="d-flex gap-2 mt-2 align-items-center">
                    <button type="button" class="btn btn-primary" id="npcTopluEkleBtn" disabled>Listeyi Ekle</button>
                    <span class="small text-muted" id="npcTopluOzet">Önizleme listeyi yazdıkça otomatik güncellenir.</span>
                  </div>
                  <div class="table-responsive mt-2"><table class="table table-sm table-vcenter npc-table"><tbody id="npcTopluOnizleme"></tbody></table></div>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <?php if ($npcCanEdit): ?>
          <button type="button" class="btn btn-outline-secondary me-auto" id="npcGeriAlModalBtn" style="display:none">Son değişikliği geri al</button>
        <?php endif; ?>
        <?php if ($npcCanSend): ?>
          <button type="button" class="btn btn-primary npcSunucuyaGonder">Sunucuya Gönder</button>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
      </div>
    </div>
  </div>
</div>

<?php if ($npcCanAdd || $npcCanEdit): ?>
<!-- NPC (mağaza) ekleme / düzenleme -->
<div class="modal modal-blur fade npc-child" id="npcMagazaModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="npcMagazaBaslik"
            data-ekle="<?=esc(lang('NPC.sayfa.ekle'), 'attr')?>"
            data-duzenle="<?=esc(lang('NPC.sayfa.duzenle'), 'attr')?>"><?=lang('NPC.sayfa.ekle')?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <form id="npcMagazaForm">
        <div class="modal-body pb-1">
          <div class="row">
            <div class="col-lg-6 mb-2">
              <div class="form-label">ID</div>
              <input type="number" id="npcMagazaId" class="form-control" value="0" min="0">
              <div class="small text-muted mt-1" id="npcMagazaIdNot"></div>
            </div>
            <div class="col-lg-6 mb-2">
              <div class="form-label">NPC</div>
              <select class="form-select" id="npcMagazaNpc" name="npc_vnum" style="width:100%"></select>
            </div>
            <div class="col-lg-12 mb-2">
              <div class="form-label"><?=lang('Genel.adi')?> <span class="small text-muted">(en fazla 32 karakter)</span></div>
              <input type="text" id="npcMagazaAd" name="name" class="form-control" maxlength="32">
            </div>
          </div>
          <input type="hidden" id="npcMagazaEskiId" value="">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn" data-bs-dismiss="modal"><?=lang('Genel.iptal')?></button>
          <button type="submit" class="btn btn-primary" id="npcMagazaKaydet"><?=lang('NPC.sayfa.ekle')?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- B5: eşya kopyala / taşı -->
<div class="modal modal-blur fade npc-child" id="npcTasiModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="npcTasiBaslik">Eşyaları aktar</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
      <div class="modal-body">
        <div class="mb-2 small text-muted" id="npcTasiOzet"></div>
        <div class="form-label">Hedef kategori</div>
        <select id="npcTasiHedef" class="form-select"></select>
        <div class="btn-group w-100 mt-3" role="group">
          <input type="radio" class="btn-check" name="npcTasiMod" id="npcTasiKopya" value="copy" checked><label class="btn btn-outline-primary" for="npcTasiKopya">Kopyala</label>
          <input type="radio" class="btn-check" name="npcTasiMod" id="npcTasiTasi" value="move"><label class="btn btn-outline-primary" for="npcTasiTasi">Taşı</label>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">İptal</button><button type="button" class="btn btn-primary" id="npcTasiOnay">Uygula</button></div>
    </div>
  </div>
</div>

<!-- B5: kategori kopyala -->
<div class="modal modal-blur fade npc-child" id="npcKopyaModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Kategoriyi kopyala</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
      <div class="modal-body">
        <div class="mb-2"><div class="form-label">Yeni mağaza ID <span class="small text-muted">(boş = otomatik)</span></div><input type="number" id="npcKopyaId" class="form-control" min="0"></div>
        <div class="mb-2"><div class="form-label">Ad</div><input type="text" id="npcKopyaAd" class="form-control" maxlength="32"></div>
        <div class="mb-2"><div class="form-label">NPC <span class="small text-muted">(boş = aynı NPC)</span></div><select class="form-select" id="npcKopyaNpc" style="width:100%"></select></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">İptal</button><button type="button" class="btn btn-primary" id="npcKopyaOnay">Kopyala</button></div>
    </div>
  </div>
</div>

<!-- B6: şablonlar -->
<div class="modal modal-blur fade npc-child" id="npcSablonModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">NPC şablonları</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
      <div class="modal-body">
        <div class="npc-tpl-save">
          <div class="form-label">Bu kategoriyi şablon olarak kaydet: <b id="npcSablonKaynak"></b></div>
          <div class="row g-2">
            <div class="col-md-4"><input type="text" id="npcSablonAd" class="form-control" maxlength="80" placeholder="Şablon adı"></div>
            <div class="col-md-5"><input type="text" id="npcSablonNot" class="form-control" maxlength="255" placeholder="Not (isteğe bağlı)"></div>
            <div class="col-md-3"><button type="button" class="btn btn-primary w-100" id="npcSablonKaydet">Kaydet</button></div>
          </div>
        </div>
        <div class="form-label mt-3">Kayıtlı şablonlar <span class="small text-muted">(seçili kategoriye uygulanır)</span></div>
        <div id="npcSablonListe" class="npc-tpl-list"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn" data-bs-dismiss="modal">Kapat</button></div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- A4: veri kontrolü -->
<div class="modal modal-blur fade" id="npcTaraModal" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Veri Kontrolü</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button></div>
      <div class="modal-body" id="npcTaraIcerik">Taranıyor...</div>
      <div class="modal-footer"><button type="button" class="btn btn-outline-secondary me-auto" id="npcTaraYenile">Yeniden tara</button><button type="button" class="btn" data-bs-dismiss="modal">Kapat</button></div>
    </div>
  </div>
</div>

<?=view('Static/Footer')?>
