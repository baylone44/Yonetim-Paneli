<?=view('Static/Header')?>
<?php
  $jobs = $jobs ?? [];
  $jobData = $jobData ?? [];
  $applyTypes = $applyTypes ?? model('Baslangic_model')->ApplyTypes();
  $baslangicModel = model('Baslangic_model');
  $attrOpts = '';
  foreach ($applyTypes as $ak => $al) {
    $attrOpts .= '<option value="'.(int)$ak.'">'.esc((string)$al).'</option>';
  }
?>
<style>
  .bas-card { border:1px solid #e6e7e9; border-radius:12px; overflow:hidden; background:#fff; }
  .bas-card .bas-img { height:180px; display:flex; align-items:center; justify-content:center; background:linear-gradient(180deg,#f8fafc,#eef1f4); }
  .bas-card .bas-img img { max-height:150px; max-width:100%; object-fit:contain; }
  .bas-card .bas-body { padding:16px; text-align:center; }
  .bas-card .bas-title { font-weight:700; font-size:1.05rem; margin:0; line-height:1.25; }
  .bas-card .bas-sub { color:#6c7a91; letter-spacing:.08em; font-size:.75rem; margin-bottom:12px; }
  .bas-card-general { border-color:#94a3b8; }
  .bas-card-general .bas-img { background:linear-gradient(180deg,#eef6ff,#e2e8f0); }
  .select2-container { width:100% !important; }
  .select2-container .select2-selection--single {
    height:38px !important;
    padding:0 28px 0 10px !important;
    border:1px solid #c9cbce !important;
    display:flex !important;
    align-items:center !important;
  }
  .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height:36px !important;
    padding-left:0 !important;
    padding-right:0 !important;
    color:#495057;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
    width:100%;
  }
  .select2-container--default .select2-selection--single .select2-selection__placeholder {
    color:#6c7a91;
    line-height:36px !important;
  }
  .select2-container--default .select2-selection--single .select2-selection__arrow {
    height:36px !important;
    top:1px !important;
  }
  .select2-container--default .select2-selection--single .select2-selection__clear {
    margin-right:4px;
  }
  .form-switch-lg .form-check-input { width:2.5em; height:1.3em; }
  .bas-extra { background:#f8fafc; border:1px solid #e6e7e9; border-radius:8px; padding:12px; margin-top:8px; }
  .bas-extra h6 { font-size:.8rem; text-transform:uppercase; letter-spacing:.04em; color:#6c7a91; margin:0 0 8px; }
  .bas-chip { display:inline-block; background:#eef2ff; color:#3730a3; border-radius:4px; padding:1px 6px; margin:1px; font-size:.75rem; }
  .bas-item-ico { width:64px; height:64px; object-fit:contain; vertical-align:middle; margin-right:10px; image-rendering:pixelated; background:#f1f5f9; border-radius:8px; padding:4px; flex:0 0 64px; }
  .bas-item-cell { display:flex; align-items:center; gap:10px; min-height:68px; }
  .select2-bas-ico { width:40px; height:40px; object-fit:contain; margin-right:8px; vertical-align:middle; image-rendering:pixelated; }
  .bas-list-wrap { max-height:min(52vh, 480px); overflow:auto; border:1px solid #e6e7e9; border-radius:8px; }
  .bas-list-wrap thead th { position:sticky; top:0; background:#fff; z-index:1; box-shadow:0 1px 0 #e6e7e9; }
  .bas-count { font-weight:600; color:#206bc4; }
  .bas-job0 { background:#ecfdf5; color:#047857; border-radius:4px; padding:1px 6px; font-size:.7rem; margin-left:6px; }
  /* koyu tema uyumu */
  body.theme-dark .bas-card { border-color:rgba(148,163,184,.22); background:#1a2332; }
  body.theme-dark .bas-card .bas-img { background:linear-gradient(180deg,#222d40,#172033); }
  body.theme-dark .bas-card-general .bas-img { background:linear-gradient(180deg,#25334d,#1b2638); }
  body.theme-dark .bas-extra { background:#1f2a3b; border-color:rgba(148,163,184,.22); }
  body.theme-dark .bas-chip { background:rgba(99,102,241,.22); color:#c7d2fe; }
  body.theme-dark .bas-item-ico { background:#243044; }
  body.theme-dark .bas-list-wrap { border-color:rgba(148,163,184,.22); }
  body.theme-dark .bas-list-wrap thead th { background:#1a2332; box-shadow:0 1px 0 rgba(148,163,184,.22); }
  body.theme-dark .bas-job0 { background:rgba(16,185,129,.18); color:#6ee7b7; }
  body.theme-dark .bas-item-ico[style*="background:#eef1f4"] { background:#243044!important; }
</style>

<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Başlangıç Ayarları</div>
        <h1 class="page-title">Karakter Ayarları</h1>
      </div>
      <div class="col-auto">
        <?php if (IsAllowedViewModule('baslangicDuzenleyebilsin')): ?>
        <button type="button" id="basSunucuyaGonder" class="btn btn-primary">Sunucuya Gönder</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'baslangic',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Yeni karakterlerin başlangıç eşyası, sınıf ve yeteneklerini ayarlayın.',
  'nkAdimlar' => ['Sınıf ve seviye seçip verilecek eşya/yetenekleri düzenleyin.', '**Sunucuya uygula** ile quest dosyaları yazılıp derlenir ve canlı yüklenir.'],
  'nkIpucu'   => 'Yeni açılan karakterlerde geçerlidir; mevcut karakterleri etkilemez.',
])?>

  <?php if (!empty($pending)): ?>
    <div class="alert alert-warning py-2" id="basDurum">
      Oyuna henüz gönderilmemiş değişiklikler var. <strong>Sunucuya Gönder</strong>'e basana kadar oyun eski ayarları kullanır.
    </div>
  <?php else: ?>
    <div class="alert alert-success py-2" id="basDurum">Panel ile oyun aynı. Son gönderim: <?=esc($publishedAt)?></div>
  <?php endif; ?>

  <div class="row g-3">
    <?php foreach ($jobs as $jid => $meta): ?>
      <?php
        $nItems = count($jobData[$jid]['items'] ?? []);
        $isShared = !empty($meta['shared']) || (int)$jid === 0;
      ?>
      <div class="col-sm-6 col-lg-4 col-xl">
        <div class="bas-card h-100<?=$isShared?' bas-card-general':''?>">
          <div class="bas-img">
            <?php if ($isShared): ?>
              <div style="font-size:64px;opacity:.45;line-height:1">🎁</div>
            <?php else: ?>
              <?php $localImg = base_url('assets/baslangic/'.$meta['img'].'.png'); ?>
              <img src="<?=$localImg?>" alt="<?=esc($meta['tr'])?>"
                   onerror="this.style.display='none'; this.parentNode.insertAdjacentHTML('beforeend','<div style=font-size:48px;opacity:.35>👤</div>');">
            <?php endif; ?>
          </div>
          <div class="bas-body">
            <h3 class="bas-title"><?=esc($meta['tr'])?></h3>
            <div class="bas-sub"><?=esc($meta['en'])?></div>
            <div class="text-muted mb-2" style="font-size:.85rem"><span class="bas-count"><?=(int)$nItems?></span> item</div>
            <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#jobModal<?=(int)$jid?>">Ayarla</button>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php
  if (!function_exists('bas_extra_html')) {
    function bas_extra_html($it, $applyTypes) {
      $bits = [];
      for ($s = 0; $s <= 2; $s++) {
        $sv = (int)($it->{'socket'.$s} ?? 0);
        if ($sv > 0) {
          $sn = (string)($it->{'socket'.$s.'_name'} ?? '');
          $bits[] = '<span class="bas-chip">Taş'.($s+1).': '.$sv.($sn!==''?' · '.esc($sn):'').'</span>';
        }
      }
      for ($a = 0; $a <= 6; $a++) {
        $t = (int)($it->{'attrtype'.$a} ?? 0);
        $v = (int)($it->{'attrvalue'.$a} ?? 0);
        if ($t > 0) {
          $lab = $applyTypes[$t] ?? ('#'.$t);
          $bits[] = '<span class="bas-chip">'.esc($lab).' +'.$v.'</span>';
        }
      }
      return $bits ? implode(' ', $bits) : '<span class="text-muted">-</span>';
    }
  }
?>

<?php foreach ($jobs as $jid => $meta): ?>
  <?php
    $st = $jobData[$jid]['settings'] ?? (object)['start_level'=>1,'start_yang'=>0,'start_gold'=>0];
    $items = $jobData[$jid]['items'] ?? [];
    $itemCount = count($items);
    $skills = $jobData[$jid]['skills'] ?? [];
    $skillOpts = [];
    foreach ($skillCatalog as $sv => $sk) {
      if ($sk['job'] === 0 || $sk['job'] === (int)$jid) $skillOpts[$sv] = $sk;
    }
    $isShared = !empty($meta['shared']) || (int)$jid === 0;
  ?>
  <div class="modal modal-blur fade" id="jobModal<?=(int)$jid?>" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><?=esc($meta['tr'])?><?=$isShared?' — tüm karakterler':(' — '.esc($meta['en']))?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <ul class="nav nav-tabs" role="tablist">
            <?php if (!$isShared): ?>
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#genel<?=(int)$jid?>">Genel</a></li>
            <?php endif; ?>
            <li class="nav-item">
              <a class="nav-link <?=$isShared?'active':''?>" data-bs-toggle="tab" href="#itemler<?=(int)$jid?>">
                İtemler <span class="bas-count bas-tab-count" data-job="<?=(int)$jid?>">(<?=(int)$itemCount?>)</span>
              </a>
            </li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#beceri<?=(int)$jid?>">Beceriler</a></li>
          </ul>
          <div class="tab-content pt-3">
            <?php if (!$isShared): ?>
            <div class="tab-pane active show" id="genel<?=(int)$jid?>">
              <form class="bas-job-form" id="basJobForm<?=(int)$jid?>" data-job="<?=(int)$jid?>">
                <input type="hidden" name="job" value="<?=(int)$jid?>">
                <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
                <div class="mb-3">
                  <label class="form-label">Başlangıç Yang</label>
                  <input type="number" class="form-control" name="start_yang" value="<?=(int)$st->start_yang?>" min="0">
                </div>
                <div class="mb-3">
                  <label class="form-label">Seviye (en fazla 99)</label>
                  <input type="number" class="form-control" name="start_level" value="<?=(int)$st->start_level?>" min="1" max="99">
                </div>
                <div class="mb-3">
                  <label class="form-label">Başlangıç EP (Dragon Coin / cash)</label>
                  <input type="number" class="form-control" name="start_gold" value="<?=(int)($st->start_gold ?? 0)?>" min="0">
                  <div class="form-hint">Hesaba eklenir; aynı hesapta açılan her yeni karakter tekrar ekler.</div>
                </div>
                <div class="mb-3">
                  <label class="form-label">At Seviyesi Başlangıcı</label>
                  <?php
                    $hl = (int)($st->horse_level ?? 0);
                    $hlBase = $hl > 0 ? intdiv($hl - 1, 10) * 10 + 1 : 0;
                  ?>
                  <select class="form-select" name="horse_level">
                    <?php foreach ($baslangicModel::HORSE_STARTS as $hv => $hn): ?>
                      <?php $sel = $hv === $hlBase; $val = $sel ? $hl : $hv; ?>
                      <option value="<?=(int)$val?>"<?=$sel?' selected':''?>><?=esc($hn)?><?=($val>0)?' (seviye '.(int)$val.')':''?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="form-hint">At seçilirse uygun at resmi / kitabı da envantere verilir.</div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Skill Grubu</label>
                  <?php $sg = (int)($st->skill_group ?? 0); ?>
                  <select class="form-select" name="skill_group">
                    <option value="0"<?=$sg===0?' selected':''?>>Oyuncu oyunda seçsin</option>
                    <option value="1"<?=$sg===1?' selected':''?>>1. grup</option>
                    <?php if ((int)$jid !== 5): ?><option value="2"<?=$sg===2?' selected':''?>>2. grup</option><?php endif; ?>
                  </select>
                  <div class="form-hint">"Oyuncu oyunda seçsin" seçiliyken at ve pasifler karakter açılışında verilir. Grup atanırsa oyun bunu 5. seviyede uygular.</div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Skill (Beceri) Başlangıcı</label>
                  <?php $grade = (int)($st->skill_grade ?? 0); ?>
                  <select class="form-select" name="skill_grade">
                    <?php foreach ($baslangicModel::SKILL_GRADES as $gv => $gn): ?>
                      <option value="<?=(int)$gv?>"<?=$grade===$gv?' selected':''?>><?=esc($gn)?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="form-hint">Oyuncunun sınıfı (grubu) belli olduğu anda o grubun 6 becerisi bu seviyede açılır. Beceriler sekmesindeki satırlar bunun üstüne yazar.</div>
                </div>
                <label class="form-label">Pasif Beceriler</label>
                <div class="row g-2 mb-3">
                  <?php foreach ($baslangicModel::PASSIVES as $pk => $p): ?>
                    <?php $pv = (int)($jobData[$jid]['passives'][$pk] ?? 0); ?>
                    <div class="col-sm-6 col-md-4">
                      <label class="form-label small mb-1"><?=esc($p['name'])?></label>
                      <select class="form-select" name="passive_<?=esc($pk)?>">
                        <?php foreach ($p['levels'] as $lv => $ln): ?>
                          <option value="<?=(int)$lv?>"<?=$pv===$lv?' selected':''?>><?=esc($ln)?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  <?php endforeach; ?>
                </div>
                <?php /* Kaydet butonu modalin alt cubugunda (Kapat'in yaninda) sabit durur: form="basJobForm<jid>" */ ?>
              </form>
            </div>
            <?php endif; ?>

            <div class="tab-pane <?=$isShared?'active show':''?>" id="itemler<?=(int)$jid?>">
              <?php if ($isShared): ?>
                <div class="alert alert-info py-2 mb-3" style="font-size:.9rem">
                  Buraya eklenen eşyalar <strong>tüm karakter sınıflarına</strong> (Savaşçı / Ninja / Sura / Şaman) verilir.
                </div>
              <?php endif; ?>

              <?php if (IsAllowedViewModule('baslangicEkleyebilsin')): ?>
              <form class="bas-item-ekle mb-3" data-job="<?=(int)$jid?>">
                <input type="hidden" name="job" value="<?=(int)$jid?>">
                <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
                <div class="row g-2 align-items-end">
                  <div class="col-md-5">
                    <label class="form-label">Eşya</label>
                    <select name="vnum" class="item-select form-control" required></select>
                  </div>
                  <div class="col-md-2">
                    <label class="form-label">Adet</label>
                    <input type="number" name="count" class="form-control" value="1" min="1" max="200">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label d-block">Otomatik Kuşan</label>
                    <div class="form-check form-switch form-switch-lg mt-2">
                      <input class="form-check-input" type="checkbox" name="auto_equip" value="1" disabled>
                    </div>
                    <div class="form-hint">Silah, zırh, takı ve kostüm</div>
                  </div>
                  <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Item Ekle</button>
                  </div>
                </div>

                <details class="bas-extra mt-3">
                  <summary style="cursor:pointer;font-weight:600">Taş / Efsun (opsiyonel) — tıkla aç</summary>
                  <div class="pt-2">
                    <h6>Taş (isimle ara)</h6>
                    <div class="row g-2 mb-3">
                      <?php for ($s = 0; $s <= 2; $s++): ?>
                      <div class="col-md-4">
                        <label class="form-label">Taş <?=($s+1)?></label>
                        <select name="socket<?=$s?>" class="stone-select form-control">
                          <option value="0">Yok</option>
                        </select>
                      </div>
                      <?php endfor; ?>
                    </div>
                    <h6>Efsun (bonus) — değer yazmayı unutma</h6>
                    <?php for ($a = 0; $a <= 6; $a++): ?>
                    <div class="row g-2 mb-1 align-items-end">
                      <div class="col-md-7">
                        <?php if ($a === 0): ?><label class="form-label">Tip</label><?php endif; ?>
                        <select name="attrtype<?=$a?>" class="form-select form-select-sm">
                          <?=$attrOpts?>
                        </select>
                      </div>
                      <div class="col-md-5">
                        <?php if ($a === 0): ?><label class="form-label">Değer</label><?php endif; ?>
                        <input type="number" name="attrvalue<?=$a?>" class="form-control form-control-sm" value="0" min="0">
                      </div>
                    </div>
                    <?php endfor; ?>
                  </div>
                </details>
              </form>
              <?php endif; ?>

              <div class="d-flex justify-content-between align-items-center mb-2">
                <div>Kayıtlı itemler: <span class="bas-count bas-tab-count" data-job="<?=(int)$jid?>"><?=(int)$itemCount?></span></div>
                <div class="text-muted" style="font-size:.8rem">Listeyi kaydırarak hepsini gör</div>
              </div>

              <div class="bas-list-wrap">
                <table class="table table-vcenter mb-0">
                  <thead>
                    <tr>
                      <th>EŞYA</th>
                      <th>ADET</th>
                      <th title="Seviyesi, sınıfı veya cinsiyeti uymayan ya da yuvası dolu olan eşya envanterde kalır">OTOMATİK KUŞAN</th>
                      <th>EFSUN / TAŞ</th>
                      <th>İŞLEMLER</th>
                    </tr>
                  </thead>
                  <tbody class="bas-item-tbody" data-job="<?=(int)$jid?>">
                    <?php if (empty($items)): ?>
                      <tr class="bas-empty"><td colspan="5" class="text-muted">Henüz item yok.</td></tr>
                    <?php else: ?>
                      <?php foreach ($items as $it): ?>
                        <?php
                          $iname = (string)($it->name ?? '');
                          $iconUrl = (string)($it->icon ?? '');
                        ?>
                        <tr data-id="<?=(int)$it->id?>">
                          <td>
                            <div class="bas-item-cell">
                              <?php if ($iconUrl !== ''): ?>
                                <img class="bas-item-ico" src="<?=esc($iconUrl)?>" alt="" onerror="this.style.visibility='hidden'">
                              <?php else: ?>
                                <span class="bas-item-ico" style="display:inline-block;background:#eef1f4;border-radius:4px"></span>
                              <?php endif; ?>
                              <span>
                                <?=(int)$it->vnum?><?=$iname!==''?' - '.esc($iname):''?>
                                <?php if ($isShared): ?><span class="bas-job0">Tüm sınıflar</span><?php endif; ?>
                              </span>
                            </div>
                          </td>
                          <td><?=(int)$it->count?></td>
                          <td>
                            <?php if (!empty($it->can_equip)): ?>
                            <div class="form-check form-switch m-0">
                              <input class="form-check-input bas-kusan" type="checkbox" data-id="<?=(int)$it->id?>"<?=!empty($it->auto_equip)?' checked':''?><?=IsAllowedViewModule('baslangicDuzenleyebilsin')?'':' disabled'?>>
                            </div>
                            <?php else: ?>
                              <span class="text-muted" title="Yalnızca silah, zırh, takı ve kostüm">-</span>
                            <?php endif; ?>
                          </td>
                          <td><?=bas_extra_html($it, $applyTypes)?></td>
                          <td>
                            <?php if (IsAllowedViewModule('baslangicSilebilsin')): ?>
                            <button type="button" class="btn btn-danger btn-sm bas-item-sil" data-id="<?=(int)$it->id?>" data-job="<?=(int)$jid?>">Sil</button>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="tab-pane" id="beceri<?=(int)$jid?>">
              <?php if (IsAllowedViewModule('baslangicEkleyebilsin')): ?>
              <form class="bas-skill-ekle row g-2 align-items-end mb-3">
                <input type="hidden" name="job" value="<?=(int)$jid?>">
                <div class="col-md-6">
                  <label class="form-label">Beceri</label>
                  <select name="skill_vnum" class="form-select">
                    <?php foreach ($skillOpts as $sv => $sk): ?>
                      <option value="<?=(int)$sv?>"><?=(int)$sv?> - <?=esc($sk['name'])?><?=$sk['group']?' ('.(int)$sk['group'].'. grup)':''?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Seviye (20=M1, 30=G1, 40=P)</label>
                  <input type="number" name="skill_level" class="form-control" value="20" min="1" max="40">
                </div>
                <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Ekle / Güncelle</button></div>
              </form>
              <?php endif; ?>
              <div class="bas-list-wrap">
                <table class="table table-vcenter mb-0">
                  <thead><tr><th>BECERİ</th><th>SEVİYE</th><th>İŞLEMLER</th></tr></thead>
                  <tbody class="bas-skill-tbody" data-job="<?=(int)$jid?>">
                    <?php foreach ($skills as $sk): ?>
                    <tr data-id="<?=(int)$sk->id?>">
                      <td><?=(int)$sk->skill_vnum?> - <?=esc($skillCatalog[(int)$sk->skill_vnum]['name'] ?? '?')?></td>
                      <td><?=(int)$sk->skill_level?></td>
                      <td><?php if (IsAllowedViewModule('baslangicSilebilsin')): ?>
                        <button type="button" class="btn btn-danger btn-sm bas-skill-sil" data-id="<?=(int)$sk->id?>">Sil</button>
                      <?php endif; ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn flex-fill" data-bs-dismiss="modal">Kapat</button>
          <?php if (!$isShared && IsAllowedViewModule('baslangicDuzenleyebilsin')): ?>
            <button type="submit" form="basJobForm<?=(int)$jid?>" class="btn btn-primary flex-fill bas-footer-kaydet">Kaydet</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function(){
  var CSRF_NAME = '<?=csrf_token()?>';
  var CSRF_HASH = '<?=csrf_hash()?>';
  var URL_EKLE = '<?=base_url('Baslangic/Ekle')?>';
  var URL_SIL = '<?=base_url('Baslangic/Sil')?>';
  var URL_SKILL = '<?=base_url('Baslangic/SkillKaydet')?>';
  var URL_SKILL_SIL = '<?=base_url('Baslangic/SkillSil')?>';
  var URL_KUSAN = '<?=base_url('Baslangic/KusanDegistir')?>';
  var CAN_EDIT = <?= IsAllowedViewModule('baslangicDuzenleyebilsin') ? 'true' : 'false' ?>;
  var URL_JOB = '<?=base_url('Baslangic/JobAyarKaydet')?>';
  var URL_SEND = '<?=base_url('Baslangic/SunucuyaGonder')?>';
  var URL_ARA = '<?=base_url('Baslangic/ItemAra')?>';
  var CAN_SIL = <?= IsAllowedViewModule('baslangicSilebilsin') ? 'true' : 'false' ?>;
  var APPLY = <?= json_encode($applyTypes, JSON_UNESCAPED_UNICODE) ?>;

  function popup(ok, msg){
    msg = msg || '';
    if (window.Swal && typeof Swal.fire === 'function') {
      Swal.fire({ icon: ok ? 'success' : 'error', title: ok ? 'Başarılı' : 'Hata', text: msg });
      return;
    }
    if (window.iziToast) {
      if (ok) iziToast.success({ title: 'OK', message: msg, position: 'topRight' });
      else iziToast.error({ title: 'Hata', message: msg, position: 'topRight' });
      return;
    }
    alert(msg);
  }

  function post(url, data, cb){
    data = data || {};
    data[CSRF_NAME] = CSRF_HASH;
    jQuery.ajax({ url: url, type: 'POST', data: data, dataType: 'json' })
      .done(function(res){ cb(null, res || {}); })
      .fail(function(xhr){
        var msg = 'Istek basarisiz';
        try { var j = JSON.parse(xhr.responseText); msg = j.error || j.success || msg; } catch(e) {}
        cb(msg);
      });
  }

  function extraHtml(it){
    var bits = [];
    for (var s=0;s<=2;s++){
      var sv = parseInt(it['socket'+s],10)||0;
      if (sv>0) {
        var sn = it['socket'+s+'_name'] || '';
        bits.push('<span class="bas-chip">Taş'+(s+1)+': '+sv+(sn?(' · '+sn):'')+'</span>');
      }
    }
    for (var a=0;a<=6;a++){
      var t = parseInt(it['attrtype'+a],10)||0;
      var v = parseInt(it['attrvalue'+a],10)||0;
      if (t>0) bits.push('<span class="bas-chip">'+(APPLY[t]||('#'+t))+' +'+v+'</span>');
    }
    return bits.length ? bits.join(' ') : '<span class="text-muted">-</span>';
  }

  function escHtml(s){
    return String(s||'').replace(/[&<>"']/g, function(c){
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
  }
  function itemLabelHtml(it){
    var label = escHtml((it.vnum||'') + (it.name ? (' - ' + it.name) : ''));
    if (parseInt(it.job,10) === 0) label += ' <span class="bas-job0">Tüm sınıflar</span>';
    var ico = it.icon
      ? ('<img class="bas-item-ico" src="'+escHtml(it.icon)+'" alt="" onerror="this.style.visibility=\'hidden\'">')
      : '<span class="bas-item-ico" style="display:inline-block;background:#eef1f4;border-radius:4px"></span>';
    return '<div class="bas-item-cell">'+ico+'<span>'+label+'</span></div>';
  }
  function rowHtml(it){
    var sil = CAN_SIL
      ? ('<button type="button" class="btn btn-danger btn-sm bas-item-sil" data-id="'+it.id+'" data-job="'+it._viewJob+'">Sil</button>')
      : '';
    return '<tr data-id="'+it.id+'">'
      + '<td>'+itemLabelHtml(it)+'</td>'
      + '<td>'+(it.count||1)+'</td>'
      + '<td>' + (it.can_equip
        ? ('<div class="form-check form-switch m-0"><input class="form-check-input bas-kusan" type="checkbox" data-id="'+it.id+'"'
          + (parseInt(it.auto_equip,10) ? ' checked' : '') + (CAN_EDIT ? '' : ' disabled') + '></div>')
        : '<span class="text-muted">-</span>') + '</td>'
      + '<td>'+extraHtml(it)+'</td>'
      + '<td>'+sil+'</td>'
      + '</tr>';
  }

  function skillRowHtml(k){
    var sil = CAN_SIL ? '<button type="button" class="btn btn-danger btn-sm bas-skill-sil" data-id="'+k.id+'">Sil</button>' : '';
    return '<tr data-id="'+k.id+'"><td>'+escHtml(k.skill_vnum+' - '+k.name)+'</td><td>'+k.skill_level+'</td><td>'+sil+'</td></tr>';
  }

  function refreshCount(job){
    var n = jQuery('.bas-item-tbody[data-job="'+job+'"] tr').not('.bas-empty').length;
    jQuery('.bas-tab-count[data-job="'+job+'"]').each(function(){
      var $el = jQuery(this);
      if ($el.text().indexOf('(') === 0) $el.text('('+n+')');
      else $el.text(String(n));
    });
  }

  function dirty(){
    jQuery('#basDurum').removeClass('alert-success').addClass('alert-warning')
      .html('Oyuna henüz gönderilmemiş değişiklikler var. <strong>Sunucuya Gönder</strong>\'e basana kadar oyun eski ayarları kullanır.');
  }

  function boot(){
    if (!window.jQuery) { setTimeout(boot, 100); return; }
    var $ = jQuery;

    function formatItem(item){
      if (!item || !item.id) return item && item.text ? item.text : '';
      if (item.id === 0 || item.id === '0') return item.text || 'Yok';
      var ico = item.icon
        ? ('<img class="select2-bas-ico" src="'+escHtml(item.icon)+'" onerror="this.style.display=\'none\'">')
        : '';
      return $('<span>'+ico+escHtml(item.text||'')+'</span>');
    }
    function initSelect($el, placeholder, allowEmpty, stoneOnly){
      if (!$el.length || $el.hasClass('select2-hidden-accessible')) return;
      $el.select2({
        dropdownParent: $el.closest('.modal'),
        placeholder: placeholder || 'Ara...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        templateResult: formatItem,
        templateSelection: formatItem,
        ajax: {
          url: URL_ARA,
          dataType: 'json',
          delay: 250,
          data: function(params){
            var d = { q: params.term || '' };
            if (stoneOnly) d.stone = 1;
            return d;
          },
          processResults: function(data){
            var rows = (data && data.results) ? data.results.slice() : [];
            if (allowEmpty) rows.unshift({ id: 0, text: 'Yok', icon: '' });
            return { results: rows };
          }
        }
      });
    }

    $('.modal').on('shown.bs.modal', function(){
      initSelect($(this).find('.item-select'), 'Eşya adı veya vnum...', false, false);
      $(this).find('.stone-select').each(function(){
        initSelect($(this), 'Taş ara...', true, true);
      });
    });

    $(document).on('submit', 'form.bas-item-ekle', function(e){
      e.preventDefault();
      e.stopImmediatePropagation();
      var $f = $(this);
      var job = parseInt($f.data('job'), 10);
      var payload = $f.serializeArray();
      var data = { job: job };
      payload.forEach(function(p){ data[p.name] = p.value; });
      data.job = job;
      data.auto_equip = $f.find('[name=auto_equip]').is(':checked') ? 1 : 0;
      data.vnum = parseInt(data.vnum, 10) || 0;
      data.count = parseInt(data.count, 10) || 1;
      if (!data.vnum) { popup(false, 'Eşya seç'); return; }
      post(URL_EKLE, data, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        var it = res.item || data;
        it.job = job;
        it._viewJob = job;
        var $tb = $('.bas-item-tbody[data-job="'+job+'"]');
        $tb.find('tr.bas-empty').remove();
        if (!$tb.find('tr[data-id="'+it.id+'"]').length) $tb.append(rowHtml(it));
        refreshCount(job);
        dirty();
        $f.find('[name=count]').val(1);
        $f.find('[name=auto_equip]').prop('checked', false);
        $f.find('[name^=attrtype]').val(0);
        $f.find('[name^=attrvalue]').val(0);
        $f.find('.stone-select').each(function(){
          if ($(this).data('select2')) $(this).val('0').trigger('change');
          else $(this).val('0');
        });
        if ($f.find('.item-select').data('select2')) $f.find('.item-select').val(null).trigger('change');
        popup(true, res.success);
      });
    });

    // Ekleme formunda anahtar yalnizca silah/zirh/taki secilince acilir
    $(document).on('change', 'form.bas-item-ekle .item-select', function(){
      var d = $(this).data('select2') ? $(this).select2('data')[0] : null;
      var ok = !!(d && d.can_equip);
      var $c = $(this).closest('form').find('[name=auto_equip]');
      $c.prop('disabled', !ok);
      if (!ok) $c.prop('checked', false);
    });

    $(document).on('change', '.bas-kusan', function(){
      var $c = $(this);
      var on = $c.is(':checked');
      $c.prop('disabled', true);
      post(URL_KUSAN, { id: $c.data('id'), auto_equip: on ? 1 : 0 }, function(err, res){
        $c.prop('disabled', false);
        if (err || !res.success) { $c.prop('checked', !on); popup(false, err || res.error || 'Hata'); return; }
        dirty();
      });
    });

    $(document).on('click', '.bas-item-sil', function(e){
      e.preventDefault();
      var id = parseInt($(this).data('id'), 10);
      var job = parseInt($(this).data('job'), 10);
      if (!confirm('Silinsin mi?')) return;
      post(URL_SIL, { id: id, job: job }, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        var $tb = $('.bas-item-tbody[data-job="'+job+'"]');
        $tb.find('tr[data-id="'+id+'"]').remove();
        if (!$tb.find('tr').not('.bas-empty').length) {
          $tb.find('tr.bas-empty').remove();
          $tb.append('<tr class="bas-empty"><td colspan="5" class="text-muted">Henüz item yok.</td></tr>');
        }
        refreshCount(job);
        dirty();
        popup(true, res.success);
      });
    });

    // Alt cubuktaki Kaydet yalnizca "Genel" sekmesi acikken gorunur (Itemler/Beceriler kendi butonlarini kullanir)
    $(document).on('shown.bs.tab', '.modal a[data-bs-toggle="tab"]', function(){
      var $m = $(this).closest('.modal');
      $m.find('.bas-footer-kaydet').toggle(String($(this).attr('href') || '').indexOf('#genel') === 0);
    });

    $(document).on('submit', 'form.bas-job-form', function(e){
      e.preventDefault();
      e.stopImmediatePropagation();
      var $f = $(this);
      var data = {};
      $f.serializeArray().forEach(function(p){ data[p.name] = p.value; });
      post(URL_JOB, data, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        ['start_level','start_yang','start_gold','skill_group','skill_grade'].forEach(function(k){
          if (res[k] !== undefined) $f.find('[name='+k+']').val(res[k]);
        });
        $.each(res.passives || {}, function(k, v){ $f.find('[name=passive_'+k+']').val(String(v)); });
        var $tb = $('.bas-skill-tbody[data-job="'+res.job+'"]').empty();
        (res.skills || []).forEach(function(k){ $tb.append(skillRowHtml(k)); });
        dirty();
        popup(true, res.success);
        // Kaydedilince acik ayar penceresi kapanir (Kapat dugmesine basilmis gibi)
        $f.closest('.modal').find('[data-bs-dismiss="modal"]').first().trigger('click');
      });
    });

    $(document).on('submit', 'form.bas-skill-ekle', function(e){
      e.preventDefault();
      var data = {};
      $(this).serializeArray().forEach(function(p){ data[p.name] = p.value; });
      post(URL_SKILL, data, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        var k = res.skill;
        var $tb = $('.bas-skill-tbody[data-job="'+k.job+'"]');
        var row = skillRowHtml(k);
        var $old = $tb.find('tr[data-id="'+k.id+'"]');
        if ($old.length) $old.replaceWith(row); else $tb.append(row);
        dirty();
        popup(true, res.success);
      });
    });

    $(document).on('click', '.bas-skill-sil', function(e){
      e.preventDefault();
      var $tr = $(this).closest('tr');
      if (!confirm('Silinsin mi?')) return;
      post(URL_SKILL_SIL, { id: $(this).data('id') }, function(err, res){
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        $tr.remove();
        dirty();
        popup(true, res.success);
      });
    });

    $('#basSunucuyaGonder').on('click', function(e){
      e.preventDefault();
      var $btn = $(this).prop('disabled', true);
      post(URL_SEND, {}, function(err, res){
        $btn.prop('disabled', false);
        if (err || !res.success) { popup(false, err || res.error || 'Hata'); return; }
        $('#basDurum').removeClass('alert-warning').addClass('alert-success').text('Panel ile oyun aynı. Az önce gönderildi.');
        popup(true, res.success);
      });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
</script>
<?=view('Static/Footer')?>
