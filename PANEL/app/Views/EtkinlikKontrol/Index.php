<?=view('Static/Header')?>
<?php
  /** @var array $events */
  /** @var array|null $focus */
  /** @var array $state */
  /** @var bool $canEdit */
  /** @var bool $showOpp */
  /** @var array $oppRows */
  /** @var int $oppNext */
  /** @var bool $showBp */
  /** @var array $bpRows */
  /** @var array $bpTypes */
  /** @var array $bpApply */
  $canEdit = !empty($canEdit);
  $showOpp = !empty($showOpp);
  $oppRows = $oppRows ?? [];
  $oppNext = (int)($oppNext ?? 1);
  $showBp = !empty($showBp);
  $bpRows = $bpRows ?? [];
  $bpTypes = $bpTypes ?? [];
  $bpApply = $bpApply ?? [];
  $focus = $focus ?? null;
  $title = $focus ? ($focus['label'] ?? 'Etkinlik') : 'Etkinlik Yonetimi';
  $list = $focus ? [$focus] : $events;
?>
<style>
  .ek-card{border:1px solid #e6e8ec;border-radius:12px;background:#fff;margin-bottom:1rem;overflow:hidden}
  .ek-card .ek-head{padding:12px 18px;border-bottom:1px solid #eef0f3;background:linear-gradient(180deg,#fbfcfd,#f3f5f8);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
  .ek-card .ek-head h3{margin:0;font-size:.98rem;font-weight:700}
  .ek-card .ek-body{padding:16px 18px}
  .ek-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 0;border-top:1px solid #eef0f3}
  .ek-row:first-child{border-top:0;padding-top:0}
  .ek-meta strong{display:block;font-size:1rem}
  .ek-badge{display:inline-block;font-size:.72rem;padding:.15rem .5rem;border-radius:999px;font-weight:600;margin-top:.35rem}
  .ek-badge.on{background:#dcfce7;color:#166534}
  .ek-badge.off{background:#fee2e2;color:#991b1b}
  .ek-tog{position:relative;width:52px;height:28px;flex-shrink:0}
  .ek-tog input{opacity:0;width:0;height:0}
  .ek-tog span{position:absolute;inset:0;background:#cbd5e1;border-radius:28px;cursor:pointer;transition:.2s}
  .ek-tog span:before{content:"";position:absolute;width:22px;height:22px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 2px rgba(0,0,0,.15)}
  .ek-tog input:checked + span{background:#206bc4}
  .ek-tog input:checked + span:before{transform:translateX(24px)}
  .ek-tog input:disabled + span{opacity:.5;cursor:not-allowed}
  .ek-nav a{margin-right:.35rem;margin-bottom:.35rem}
  .ek-msg{font-size:.88rem;color:#6b7280}
  .ek-msg.ok{color:#166534}
  .ek-msg.err{color:#b91c1c}
  .ek-table{width:100%;border-collapse:collapse;font-size:.85rem}
  .ek-table th,.ek-table td{border-bottom:1px solid #eef0f3;padding:.45rem .35rem;text-align:left;vertical-align:middle}
  .ek-table th{color:#6b7280;font-weight:600;white-space:nowrap}
  .ek-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:.65rem}
  .ek-grid label{display:block;font-size:.75rem;color:#6b7280;margin-bottom:.2rem}
  .ek-grid input,.ek-grid select{width:100%;padding:.35rem .5rem;border:1px solid #d1d5db;border-radius:6px;background:#fff;color:#111827}
  .ek-actions{display:flex;gap:.35rem;flex-wrap:wrap;align-items:center}
  .ek-empty{color:#6b7280;font-size:.9rem;padding:.5rem 0}
  .btn-ek-orange{background:#ea580c;border-color:#ea580c;color:#fff}
  .btn-ek-orange:hover,.btn-ek-orange:focus{background:#c2410c;border-color:#c2410c;color:#fff}
  #ekOppFormWrap,#ekBpFormWrap{display:none;margin-top:1rem}
  #ekOppFormWrap.open,#ekBpFormWrap.open{display:block}
  .ek-note{font-size:.82rem;color:#6b7280;margin:.25rem 0 .75rem}
  .ek-item-cell{display:flex;align-items:center;gap:8px;min-width:120px}
  .ek-item-ico{width:32px;height:32px;object-fit:contain;image-rendering:pixelated;background:#f1f5f9;border-radius:6px;padding:2px;flex:0 0 32px}
  .ek-item-meta{line-height:1.2}
  .ek-item-meta .ek-vn{display:block;font-size:.72rem;color:#6b7280}
  .ek-item-meta .ek-nm{display:block;font-size:.8rem;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .ek-reward-row{display:grid;grid-template-columns:minmax(220px,1fr) 90px;gap:.65rem;margin-bottom:.65rem}
  .ek-reward-row label{display:block;font-size:.75rem;color:#6b7280;margin-bottom:.2rem}
  .ek-reward-row input{width:100%;padding:.35rem .5rem;border:1px solid #d1d5db;border-radius:6px;background:#fff;color:#111827}
  .select2-container{width:100%!important}
  .select2-container .select2-selection--single{height:38px;padding:4px 8px;border:1px solid #d1d5db}
  .select2-container--default .select2-selection--single .select2-selection__rendered{line-height:28px;padding-left:0}
  .select2-container--default .select2-selection--single .select2-selection__arrow{height:36px}
  .select2-ek-ico{width:28px;height:28px;object-fit:contain;margin-right:8px;vertical-align:middle;image-rendering:pixelated}
</style>

<div class="container-xl">
  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center">
      <div class="col">
        <div class="page-pretitle">Etkinlik Yonetimi</div>
        <h1 class="page-title"><?= esc($title) ?></h1>
      </div>
    </div>
  </div>
<?php
  $nkFocusCol = $focus['col'] ?? '';
  if ($nkFocusCol === 'ev_opportunity') {
    $nk = [
      'nkKey'     => 'firsat_yakala',
      'nkDurum'   => 'anlik',
      'nkOzet'    => 'Fırsatı Yakala teklifleri: eşyaları, EP fiyatını ve süreyi buradan düzenleyin.',
      'nkAdimlar' => [
        'Üstteki anahtarla Fırsatı Yakala sistemini **Aç / Kapat**; kapatınca oyundaki minimap yanı butonu anında gizlenir.',
        'Aşağıdan teklif ekleyin veya düzenleyin: **en fazla 3 eşya** (ikonuyla), **EP fiyatı**, **eski fiyat** ve **süre** (1-24 saat ya da 1-30 gün).',
        'Satırı **Aktif** yaptığınız anda süre başlar; süre bitince teklif oyunda otomatik kapanır.',
        'Kaydedilen teklifler oyuna en geç 3 saniyede, reboot atmadan yansır (oyuncu pencereyi açtığında liste tazelenir).',
      ],
      'nkIpucu'   => 'Oyuncu fiyat kadar EP ödeyip 3 eşyanın hepsini birden alır. Eşya kodunu girince ikon ve ad otomatik gelir.',
    ];
  } elseif ($nkFocusCol === 'ev_whell') {
    $nk = [
      'nkKey'     => 'cark_etkinlik',
      'nkDurum'   => 'anlik',
      'nkOzet'    => 'Oyun içi Çark (Wheel of Destiny) sistemini açıp kapatın; ödülleri Çark sayfasından düzenleyin.',
      'nkAdimlar' => [
        'Çark sistemini **Aç / Kapat**; kapatınca oyundaki minimap yanı butonu anında gizlenir.',
        'Bronz, Gümüş, Altın, Zümrüt ve Premium çarkların ödüllerini ve olasılıklarını **Çark** sayfasından düzenleyin.',
        'Oyuncu çarkı çevirmek için ilgili çark anahtar eşyasını harcar.',
      ],
      'nkIpucu'   => 'Çark ödül listesi her çevirmede veritabanından tazelenir; kayıt sonrası reboot gerekmez.',
    ];
  } else {
    $nk = [
      'nkKey'     => 'etkinlik',
      'nkDurum'   => 'anlik',
      'nkOzet'    => 'Oyun etkinliklerini (event flag) açıp kapatın.',
      'nkAdimlar' => ['Etkinliği seçip **Aç / Kapat** deyin.', 'Komut core’lara canlı gider; süreli etkinlikte bitiş zamanını ayarlayın.'],
    ];
  }
?>
<?=view('partials/nasil_kullanilir', $nk)?>

  <div class="ek-nav mb-3">
    <a class="btn btn-sm <?= !$focus ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= base_url('EtkinlikKontrol/Index') ?>">Tumu</a>
    <a class="btn btn-sm btn-outline-success" href="<?= base_url('EtkinlikKontrol/Sezon') ?>">Sezon Etkinlikleri</a>
    <?php foreach ($events as $ev): ?>
      <a class="btn btn-sm <?= ($focus && $focus['col'] === $ev['col']) ? 'btn-primary' : 'btn-outline-secondary' ?>"
         href="<?= base_url($ev['route']) ?>"><?= esc($ev['short']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="ek-card">
    <div class="ek-head">
      <h3><?= $focus ? 'Durum' : 'Etkinlikler' ?></h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" id="ekSave">Uygula</button>
      <?php endif; ?>
    </div>
    <div class="ek-body">
      <form id="ekForm">
        <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>" id="ekCsrf">
        <?php foreach ($list as $ev):
          $col = $ev['col'];
          $on = !empty($state[$col]);
        ?>
        <div class="ek-row">
          <div class="ek-meta">
            <strong><?= esc($ev['label']) ?></strong>
            <span class="ek-badge <?= $on ? 'on' : 'off' ?>" data-badge="<?= esc($col) ?>"><?= $on ? 'AKTIF' : 'PASIF' ?></span>
          </div>
          <label class="ek-tog" title="Aktif / Pasif">
            <input type="checkbox" name="<?= esc($col) ?>" value="1" <?= $on ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
            <span></span>
          </label>
        </div>
        <?php endforeach; ?>
      </form>
      <div class="mt-3"><span class="ek-msg" id="ekMsg"></span></div>
    </div>
  </div>

  <?php if ($showOpp): ?>
  <div class="ek-card" id="ekOppCard">
    <div class="ek-head">
      <h3>Firsat Icerigi</h3>
      <div class="ek-actions">
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-primary btn-sm" id="ekOppReload">Sunucuya Gonder</button>
          <button type="button" class="btn btn-ek-orange btn-sm" id="ekOppNew">Yeni Firsat Ekle</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="ek-body">
      <div class="table-responsive mb-3">
        <table class="ek-table" id="ekOppTable">
          <thead>
            <tr>
              <th>ID</th>
              <th title="Dragon Coin / EJ fiyati">EJ fiyati</th>
              <th title="Ikinci para birimi (genelde 0)">2. fiyat</th>
              <th title="1. odul">Odul 1</th>
              <th title="1. odul adedi">Adet1</th>
              <th title="2. odul">Odul 2</th>
              <th title="2. odul adedi">Adet2</th>
              <th title="3. odul">Odul 3</th>
              <th title="3. odul adedi">Adet3</th>
              <th>Sure</th><th>Durum</th><th></th>
            </tr>
          </thead>
          <tbody id="ekOppBody">
            <?php if (!$oppRows): ?>
              <tr><td colspan="12" class="ek-empty">Kayit yok.</td></tr>
            <?php else: foreach ($oppRows as $r):
              $en = !empty($r['enabled']);
              $live = !empty($r['is_active']);
              $badge = !$en ? 'PASIF' : ($live ? 'AKTIF' : 'BITMIS');
              $badgeCls = ($en && $live) ? 'on' : 'off';
            ?>
              <tr data-id="<?= (int)$r['id'] ?>">
                <td><?= (int)$r['id'] ?></td>
                <td><?= (int)$r['price'] ?></td>
                <td><?= (int)$r['price2'] ?></td>
                <?php for ($si = 1; $si <= 3; $si++):
                  $sv = (int)($r['vnum'.$si] ?? 0);
                  $sn = (string)($r['name'.$si] ?? '');
                  $sic = (string)($r['icon'.$si] ?? '');
                ?>
                <td>
                  <?php if ($sv > 0): ?>
                    <div class="ek-item-cell">
                      <?php if ($sic !== ''): ?>
                        <img class="ek-item-ico" src="<?= esc($sic) ?>" alt="" onerror="this.style.visibility='hidden'">
                      <?php else: ?>
                        <span class="ek-item-ico"></span>
                      <?php endif; ?>
                      <span class="ek-item-meta">
                        <span class="ek-vn"><?= $sv ?></span>
                        <span class="ek-nm" title="<?= esc($sn) ?>"><?= esc($sn !== '' ? $sn : '-') ?></span>
                      </span>
                    </div>
                  <?php else: ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td><?= (int)$r['count'.$si] ?></td>
                <?php endfor; ?>
                <td><?= esc($r['duration_label'] ?? '') ?></td>
                <td>
                  <span class="ek-badge <?= $badgeCls ?>" data-opp-badge="<?= (int)$r['id'] ?>"><?= $badge ?></span>
                  <?php if ($canEdit): ?>
                  <label class="ek-tog" title="Aktif / Pasif" style="display:inline-block;vertical-align:middle;margin-left:.35rem">
                    <input type="checkbox" class="ek-opp-tog" data-id="<?= (int)$r['id'] ?>" <?= $en ? 'checked' : '' ?>>
                    <span></span>
                  </label>
                  <?php endif; ?>
                </td>
                <td class="ek-actions">
                  <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary ek-opp-edit">Duzenle</button>
                    <button type="button" class="btn btn-sm btn-outline-danger ek-opp-del">Sil</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($canEdit): ?>
      <div id="ekOppFormWrap">
      <form id="ekOppForm" class="ek-card" style="border-style:dashed;margin:0">
        <div class="ek-head">
          <h3 id="ekOppFormTitle">Yeni Firsat</h3>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="ekOppClose">Kapat</button>
        </div>
        <div class="ek-body">
          <input type="hidden" name="is_new" id="oppIsNew" value="1">
          <div class="ek-grid mb-2">
            <div><label>ID <small style="color:#6b7280">(kayit no)</small></label><input type="number" name="id" id="oppId" value="<?= (int)$oppNext ?>" min="1"></div>
            <div><label>EJ fiyati <small style="color:#6b7280">(Dragon Coin / EJ)</small></label><input type="number" name="price" id="oppPrice" value="50" min="0"></div>
            <div><label>2. fiyat <small style="color:#6b7280">(price2, genelde 0)</small></label><input type="number" name="price2" id="oppPrice2" value="0" min="0"></div>
            <div>
              <label>Sure tipi</label>
              <select name="duration_mode" id="oppMode">
                <option value="hour" selected>Saat</option>
                <option value="day">Gun</option>
              </select>
            </div>
            <div>
              <label>Sure</label>
              <select name="duration_value" id="oppDur"></select>
            </div>
            <div>
              <label>Durum <small style="color:#6b7280">(aktif/pasif)</small></label>
              <label class="ek-tog" style="margin-top:.35rem">
                <input type="checkbox" id="oppEnabled" checked>
                <span></span>
              </label>
            </div>
          </div>
          <div class="mb-2">
            <div class="ek-reward-row">
              <div>
                <label>Odul 1 <small style="color:#6b7280">(isim veya vnum ara)</small></label>
                <select id="oppV1" class="opp-item-select" data-slot="1"></select>
              </div>
              <div>
                <label>Adet</label>
                <input type="number" name="count1" id="oppC1" value="1" min="0">
              </div>
            </div>
            <div class="ek-reward-row">
              <div>
                <label>Odul 2 <small style="color:#6b7280">(isim veya vnum ara)</small></label>
                <select id="oppV2" class="opp-item-select" data-slot="2"></select>
              </div>
              <div>
                <label>Adet</label>
                <input type="number" name="count2" id="oppC2" value="0" min="0">
              </div>
            </div>
            <div class="ek-reward-row">
              <div>
                <label>Odul 3 <small style="color:#6b7280">(isim veya vnum ara)</small></label>
                <select id="oppV3" class="opp-item-select" data-slot="3"></select>
              </div>
              <div>
                <label>Adet</label>
                <input type="number" name="count3" id="oppC3" value="0" min="0">
              </div>
            </div>
          </div>
          <p style="font-size:.82rem;color:#6b7280;margin:.25rem 0 .75rem">Kaydet / Sil / Aktif-Pasif sadece panele yazar. Oyunda gormek icin <b>Sunucuya Gonder</b>.</p>
          <div class="ek-actions">
            <button type="button" class="btn btn-primary btn-sm" id="ekOppSave">Kaydet</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="ekOppReset">Temizle</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="ekOppCancel">Iptal</button>
            <span class="ek-msg" id="ekOppMsg"></span>
          </div>
        </div>
      </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($showBp): ?>
  <div class="ek-card" id="ekBpCard">
    <div class="ek-head">
      <h3>Battle Pass Gorevleri</h3>
      <div class="ek-actions">
        <?php if ($canEdit): ?>
          <button type="button" class="btn btn-primary btn-sm" id="ekBpReload">Sunucuya Gonder</button>
          <button type="button" class="btn btn-ek-orange btn-sm" id="ekBpNew">Yeni Gorev Ekle</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="ek-body">
      <p class="ek-note">Kaydet / Sil sadece panele yazar. Oyunda gormek icin <b>Sunucuya Gonder</b> (JSON + reload). Sira = oyundaki gorev indeksi; silmek oyuncu ilerlemesini bozabilir.</p>
      <div class="table-responsive mb-3">
        <table class="ek-table" id="ekBpTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Tip</th>
              <th>Hedef</th>
              <th>Vnum</th>
              <th>Aciklama</th>
              <th>Affect</th>
              <th>Oduller</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="ekBpBody">
            <?php if (!$bpRows): ?>
              <tr><td colspan="8" class="ek-empty">Gorev yok.</td></tr>
            <?php else: foreach ($bpRows as $i => $r): ?>
              <tr data-id="<?= (int)$r['id'] ?>">
                <td><?= (int)$i ?></td>
                <td><?= esc($r['type_label'] ?? '') ?></td>
                <td><?= (int)$r['target_value'] ?></td>
                <td>
                  <?php if ((int)$r['target_vnum'] > 0): ?>
                    <div class="ek-item-cell">
                      <?php if (!empty($r['target_icon'])): ?>
                        <img class="ek-item-ico" src="<?= esc($r['target_icon']) ?>" alt="" onerror="this.style.visibility='hidden'">
                      <?php endif; ?>
                      <span class="ek-item-meta">
                        <span class="ek-vn"><?= (int)$r['target_vnum'] ?></span>
                        <span class="ek-nm"><?= esc($r['target_name'] ?? '') ?></span>
                      </span>
                    </div>
                  <?php else: ?>-<?php endif; ?>
                </td>
                <td><?= esc($r['desc_display'] ?? '') ?></td>
                <td>
                  <span class="ek-vn"><?= (int)($r['aff_type'] ?? 0) ?></span>
                  <div class="ek-nm" title="<?= esc($r['aff_label'] ?? '') ?>"><?= esc($r['aff_label'] ?? '') ?> +<?= (int)($r['aff_value'] ?? 0) ?></div>
                </td>
                <td>
                  <?php for ($n = 1; $n <= 3; $n++):
                    $iv = (int)($r['item'.$n.'_vnum'] ?? 0);
                    if ($iv < 1) continue;
                    $ic = (int)($r['item'.$n.'_count'] ?? 0);
                    $inm = (string)($r['item'.$n.'_name'] ?? '');
                    $iico = (string)($r['item'.$n.'_icon'] ?? '');
                  ?>
                    <div class="ek-item-cell" style="margin-bottom:4px">
                      <?php if ($iico !== ''): ?>
                        <img class="ek-item-ico" src="<?= esc($iico) ?>" alt="" onerror="this.style.visibility='hidden'">
                      <?php else: ?><span class="ek-item-ico"></span><?php endif; ?>
                      <span class="ek-item-meta">
                        <span class="ek-vn">x<?= $ic ?> · <?= $iv ?></span>
                        <span class="ek-nm"><?= esc($inm) ?></span>
                      </span>
                    </div>
                  <?php endfor; ?>
                </td>
                <td class="ek-actions">
                  <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary ek-bp-edit">Duzenle</button>
                    <button type="button" class="btn btn-sm btn-outline-danger ek-bp-del">Sil</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($canEdit): ?>
      <div id="ekBpFormWrap">
      <form id="ekBpForm" class="ek-card" style="border-style:dashed;margin:0">
        <div class="ek-head">
          <h3 id="ekBpFormTitle">Yeni Gorev</h3>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="ekBpClose">Kapat</button>
        </div>
        <div class="ek-body">
          <input type="hidden" id="bpIsNew" value="1">
          <input type="hidden" id="bpId" value="0">
          <div class="ek-grid mb-2">
            <div>
              <label>Gorev tipi</label>
              <select id="bpType">
                <?php foreach ($bpTypes as $tk => $tl): ?>
                  <option value="<?= (int)$tk ?>"><?= (int)$tk ?> — <?= esc($tl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div><label>Hedef deger</label><input type="number" id="bpTargetVal" value="100" min="1"></div>
            <div><label>Affect deger</label><input type="number" id="bpAffVal" value="100" min="1"></div>
          </div>
          <div class="mb-2">
            <label>Affect / bonus <small style="color:#6b7280">(isim veya numara ara — ornek: canavar, 63)</small></label>
            <select id="bpAffType" class="bp-aff-select"></select>
          </div>
          <div class="mb-2" id="bpTargetWrap">
            <label>Hedef vnum <small style="color:#6b7280">(mob veya item — tipe gore)</small></label>
            <select id="bpTargetVnum" class="bp-target-select"></select>
          </div>
          <div class="mb-2">
            <label>Aciklama <small style="color:#6b7280">(bosluklar oyunda # olur)</small></label>
            <input type="text" id="bpDesc" value="" style="width:100%;padding:.4rem .5rem;border:1px solid #d1d5db;border-radius:6px" placeholder="ornek: 500 adet Karanlik metini kir">
          </div>
          <div class="mb-2">
            <div class="ek-reward-row">
              <div>
                <label>Odul 1 <small style="color:#6b7280">(isim veya vnum)</small></label>
                <select id="bpI1" class="bp-item-select"></select>
              </div>
              <div><label>Adet</label><input type="number" id="bpC1" value="1" min="0"></div>
            </div>
            <div class="ek-reward-row">
              <div>
                <label>Odul 2</label>
                <select id="bpI2" class="bp-item-select"></select>
              </div>
              <div><label>Adet</label><input type="number" id="bpC2" value="0" min="0"></div>
            </div>
            <div class="ek-reward-row">
              <div>
                <label>Odul 3</label>
                <select id="bpI3" class="bp-item-select"></select>
              </div>
              <div><label>Adet</label><input type="number" id="bpC3" value="0" min="0"></div>
            </div>
          </div>
          <div class="ek-actions">
            <button type="button" class="btn btn-primary btn-sm" id="ekBpSave">Kaydet</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="ekBpCancel">Iptal</button>
            <span class="ek-msg" id="ekBpMsg"></span>
          </div>
        </div>
      </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function(){
  var form = document.getElementById('ekForm');
  var msg = document.getElementById('ekMsg');
  var btn = document.getElementById('ekSave');
  var URL = '<?= base_url('EtkinlikKontrol/Kaydet') ?>';
  var CSRF_NAME = '<?= csrf_token() ?>';
  var CSRF_HASH = '<?= csrf_hash() ?>';
  var SHOW_OPP = <?= $showOpp ? 'true' : 'false' ?>;
  var OPP_LIST = <?= json_encode($oppRows, JSON_UNESCAPED_UNICODE) ?>;
  var OPP_NEXT = <?= (int)$oppNext ?>;
  var URL_OPP_SAVE = '<?= base_url('EtkinlikKontrol/OppKaydet') ?>';
  var URL_OPP_DEL = '<?= base_url('EtkinlikKontrol/OppSil') ?>';
  var URL_OPP_RELOAD = '<?= base_url('EtkinlikKontrol/OppReload') ?>';
  var URL_OPP_DURUM = '<?= base_url('EtkinlikKontrol/OppDurum') ?>';
  var URL_ITEM = '<?= base_url('EtkinlikKontrol/ItemAra') ?>';
  var URL_MOB = '<?= base_url('EtkinlikKontrol/MobAra') ?>';
  var SHOW_BP = <?= $showBp ? 'true' : 'false' ?>;
  var BP_LIST = <?= json_encode($bpRows, JSON_UNESCAPED_UNICODE) ?>;
  var BP_APPLY = <?= json_encode($bpApply, JSON_UNESCAPED_UNICODE) ?>;
  var URL_BP_SAVE = '<?= base_url('EtkinlikKontrol/BpKaydet') ?>';
  var URL_BP_DEL = '<?= base_url('EtkinlikKontrol/BpSil') ?>';
  var URL_BP_RELOAD = '<?= base_url('EtkinlikKontrol/BpReload') ?>';

  function csrfData(extra){
    var data = extra || {};
    data[CSRF_NAME] = CSRF_HASH;
    var csrfEl = document.getElementById('ekCsrf');
    if (csrfEl && csrfEl.name) data[csrfEl.name] = csrfEl.value;
    return data;
  }

  function refreshBadges(){
    if (!form) return;
    form.querySelectorAll('input[type=checkbox]').forEach(function(el){
      var b = document.querySelector('[data-badge="'+el.name+'"]');
      if(!b) return;
      if(el.checked){ b.textContent='AKTIF'; b.className='ek-badge on'; }
      else { b.textContent='PASIF'; b.className='ek-badge off'; }
    });
  }

  function popup(ok, text){
    if (window.Swal) {
      Swal.fire({icon: ok ? 'success' : 'error', title: ok ? 'OK' : 'Hata', text: text || '', timer: ok ? 1600 : undefined, showConfirmButton: !ok});
      return;
    }
    alert(text || '');
  }

  function save(e){
    if (e) e.preventDefault();
    if (!btn || !form) return;
    msg.className = 'ek-msg';
    msg.textContent = 'Kaydediliyor...';
    btn.disabled = true;

    var data = csrfData({});
    form.querySelectorAll('input[type=checkbox]').forEach(function(el){
      data[el.name] = el.checked ? '1' : '0';
    });

    function done(j){
      btn.disabled = false;
      var ok = !!(j && j.ok);
      msg.className = 'ek-msg ' + (ok ? 'ok' : 'err');
      msg.textContent = (j && j.msg) ? j.msg : (ok ? 'OK' : 'Hata');
      popup(ok, msg.textContent);
    }

    jQuery.ajax({url: URL, type: 'POST', data: data, dataType: 'json'})
      .done(done)
      .fail(function(xhr){
        btn.disabled = false;
        var t = (xhr && xhr.responseText) ? xhr.responseText.substring(0, 180) : 'Istek basarisiz';
        msg.className = 'ek-msg err';
        msg.textContent = 'HTTP ' + (xhr && xhr.status ? xhr.status : '?') + ': ' + t;
        popup(false, msg.textContent);
      });
  }

  function findOpp(id){
    id = parseInt(id,10);
    for (var i=0;i<(OPP_LIST||[]).length;i++){
      if (parseInt(OPP_LIST[i].id,10) === id) return OPP_LIST[i];
    }
    return null;
  }

  function fillDurOptions(mode, selected){
    var sel = document.getElementById('oppDur');
    if (!sel) return;
    var max = mode === 'day' ? 30 : 24;
    var unit = mode === 'day' ? 'gun' : 'saat';
    var cur = parseInt(selected, 10);
    if (!cur || cur < 1) cur = mode === 'day' ? 7 : 6;
    if (cur > max) cur = max;
    sel.innerHTML = '';
    for (var i = 1; i <= max; i++){
      var opt = document.createElement('option');
      opt.value = String(i);
      opt.textContent = i + ' ' + unit;
      if (i === cur) opt.selected = true;
      sel.appendChild(opt);
    }
  }

  function escHtml(s){
    return String(s||'').replace(/[&<>"']/g, function(c){
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
  }

  function formatItem(item){
    if (!item || item.id === undefined || item.id === null || item.id === '') return item && item.text ? item.text : '';
    if (item.id === 0 || item.id === '0') return item.text || 'Yok';
    var ico = item.icon
      ? ('<img class="select2-ek-ico" src="'+escHtml(item.icon)+'" onerror="this.style.display=\'none\'">')
      : '';
    return jQuery('<span>'+ico+escHtml(item.text||'')+'</span>');
  }

  function initOppItemSelects(){
    if (!window.jQuery || !jQuery.fn.select2) return;
    jQuery('.opp-item-select').each(function(){
      var $el = jQuery(this);
      if ($el.hasClass('select2-hidden-accessible')) return;
      $el.select2({
        placeholder: 'Isim veya vnum ara...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        templateResult: formatItem,
        templateSelection: formatItem,
        ajax: {
          url: URL_ITEM,
          dataType: 'json',
          delay: 250,
          data: function(params){ return { q: params.term || '' }; },
          processResults: function(data){
            var rows = (data && data.results) ? data.results.slice() : [];
            rows.unshift({ id: 0, text: 'Yok', icon: '', name: '' });
            return { results: rows };
          }
        }
      });
    });
  }

  function setOppItem(slot, vnum, name, icon){
    var $el = jQuery('#oppV'+slot);
    if (!$el.length) return;
    vnum = parseInt(vnum, 10) || 0;
    var text = vnum > 0 ? (vnum + (name ? (' - ' + name) : '')) : 'Yok';
    $el.empty();
    var opt = new Option(text, vnum, true, true);
    $el.append(opt);
    if ($el.hasClass('select2-hidden-accessible')) {
      $el.val(String(vnum)).trigger('change');
      var sel = $el.select2('data');
      if (sel && sel[0]) {
        sel[0].icon = icon || '';
        sel[0].name = name || '';
        sel[0].vnum = vnum;
        sel[0].text = text;
        $el.trigger('change');
      }
    }
  }

  function getOppItemVal(slot){
    var $el = jQuery('#oppV'+slot);
    if (!$el.length) return 0;
    return parseInt($el.val(), 10) || 0;
  }

  function fillOppForm(row, isNew){
    document.getElementById('oppIsNew').value = isNew ? '1' : '0';
    document.getElementById('ekOppFormTitle').textContent = isNew ? 'Yeni Firsat Ekle' : ('Duzenle #'+row.id);
    document.getElementById('oppId').value = row.id;
    document.getElementById('oppId').readOnly = !isNew;
    document.getElementById('oppPrice').value = row.price||0;
    document.getElementById('oppPrice2').value = row.price2||0;
    document.getElementById('oppC1').value = row.count1||0;
    document.getElementById('oppC2').value = row.count2||0;
    document.getElementById('oppC3').value = row.count3||0;
    setOppItem(1, row.vnum1||0, row.name1||'', row.icon1||'');
    setOppItem(2, row.vnum2||0, row.name2||'', row.icon2||'');
    setOppItem(3, row.vnum3||0, row.name3||'', row.icon3||'');
    var mode = (row.duration_mode === 'day') ? 'day' : 'hour';
    document.getElementById('oppMode').value = mode;
    fillDurOptions(mode, row.duration_value);
    document.getElementById('oppEnabled').checked = row.enabled === undefined ? true : !!parseInt(row.enabled,10);
  }

  function showOppForm(){
    var w = document.getElementById('ekOppFormWrap');
    if (w) w.classList.add('open');
  }
  function hideOppForm(){
    var w = document.getElementById('ekOppFormWrap');
    if (w) w.classList.remove('open');
  }

  function resetOppForm(){
    fillOppForm({
      id: OPP_NEXT, price:50, price2:0,
      vnum1:0, count1:1, vnum2:0, count2:0, vnum3:0, count3:0,
      duration_mode: 'hour', duration_value: 6, enabled: 1
    }, true);
  }

  function reloadOppPage(){
    location.reload();
  }

  function bootOpp(){
    if (!SHOW_OPP || !window.jQuery) return;
    var omsg = document.getElementById('ekOppMsg');
    initOppItemSelects();
    fillDurOptions('hour', 6);
    resetOppForm();
    jQuery('#oppMode').on('change', function(){
      fillDurOptions(this.value === 'day' ? 'day' : 'hour', 1);
    });
    jQuery('#ekOppNew').on('click', function(){
      resetOppForm();
      showOppForm();
      var f = document.getElementById('ekOppFormWrap');
      if (f) f.scrollIntoView({behavior:'smooth', block:'nearest'});
    });
    jQuery('#ekOppReset').on('click', function(){ resetOppForm(); });
    jQuery('#ekOppClose, #ekOppCancel').on('click', function(){ hideOppForm(); });
    jQuery('#ekOppBody').on('click', '.ek-opp-edit', function(){
      var id = jQuery(this).closest('tr').data('id');
      var row = findOpp(id);
      if (!row) return;
      fillOppForm(row, false);
      showOppForm();
      var f = document.getElementById('ekOppFormWrap');
      if (f) f.scrollIntoView({behavior:'smooth', block:'nearest'});
    });
    jQuery('#ekOppBody').on('click', '.ek-opp-del', function(){
      var id = jQuery(this).closest('tr').data('id');
      jQuery.ajax({url:URL_OPP_DEL, type:'POST', data:csrfData({id:id}), dataType:'json'})
        .done(function(j){ if (j && j.ok) reloadOppPage(); })
        .fail(function(){});
    });
    jQuery('#ekOppSave').on('click', function(){
      var data = csrfData({
        id: document.getElementById('oppId').value,
        is_new: document.getElementById('oppIsNew').value,
        price: document.getElementById('oppPrice').value,
        price2: document.getElementById('oppPrice2').value,
        vnum1: getOppItemVal(1),
        count1: document.getElementById('oppC1').value,
        vnum2: getOppItemVal(2),
        count2: document.getElementById('oppC2').value,
        vnum3: getOppItemVal(3),
        count3: document.getElementById('oppC3').value,
        duration_mode: document.getElementById('oppMode').value,
        duration_value: document.getElementById('oppDur').value,
        enabled: document.getElementById('oppEnabled').checked ? '1' : '0'
      });
      omsg.className='ek-msg'; omsg.textContent='Kaydediliyor...';
      jQuery.ajax({url:URL_OPP_SAVE, type:'POST', data:data, dataType:'json'})
        .done(function(j){
          var ok=!!(j&&j.ok);
          omsg.className='ek-msg '+(ok?'ok':'err');
          omsg.textContent=(j&&j.msg)|| (ok?'OK':'Hata');
          if (ok) reloadOppPage();
        })
        .fail(function(xhr){
          omsg.className='ek-msg err';
          omsg.textContent='HTTP '+(xhr.status||'?');
        });
    });
    jQuery('#ekOppBody').on('change', '.ek-opp-tog', function(){
      var el = this;
      var id = jQuery(el).data('id');
      var on = el.checked ? 1 : 0;
      el.disabled = true;
      jQuery.ajax({url:URL_OPP_DURUM, type:'POST', data:csrfData({id:id, enabled:on}), dataType:'json'})
        .done(function(j){
          el.disabled = false;
          if (j && j.ok) reloadOppPage();
          else el.checked = !on;
        })
        .fail(function(){
          el.disabled = false;
          el.checked = !on;
        });
    });
    jQuery('#ekOppReload').on('click', function(){
      jQuery.ajax({url:URL_OPP_RELOAD, type:'POST', data:csrfData({}), dataType:'json'})
        .done(function(j){
          var ok = !!(j&&j.ok);
          popup(ok, ok ? 'Sunucuya gonderildi' : ((j&&j.msg)||'Sunucuya gonderilemedi'));
        })
        .fail(function(){ popup(false, 'Sunucuya gonderilemedi'); });
    });
  }

  function findBp(id){
    id = parseInt(id,10);
    for (var i=0;i<(BP_LIST||[]).length;i++){
      if (parseInt(BP_LIST[i].id,10) === id) return BP_LIST[i];
    }
    return null;
  }
  function bpNeedsTarget(mt){
    mt = parseInt(mt,10)||0;
    return mt===1 || mt===3 || mt===6;
  }
  function bpTargetUrl(mt){
    mt = parseInt(mt,10)||0;
    return (mt===1 || mt===3) ? URL_MOB : URL_ITEM;
  }
  function initBpSelect($el, url, allowEmpty){
    if (!$el.length || !jQuery.fn.select2) return;
    if ($el.hasClass('select2-hidden-accessible')) {
      try { $el.select2('destroy'); } catch(e){}
    }
    $el.select2({
      placeholder: 'Isim veya vnum ara...',
      allowClear: true,
      width: '100%',
      minimumInputLength: 0,
      templateResult: formatItem,
      templateSelection: formatItem,
      ajax: {
        url: url,
        dataType: 'json',
        delay: 250,
        data: function(params){ return { q: params.term || '' }; },
        processResults: function(data){
          var rows = (data && data.results) ? data.results.slice() : [];
          if (allowEmpty) rows.unshift({ id: 0, text: 'Yok', icon: '', name: '' });
          return { results: rows };
        }
      }
    });
  }
  function setSelectVal($el, vnum, name, icon){
    if (!$el.length) return;
    vnum = parseInt(vnum,10)||0;
    var text = vnum > 0 ? (vnum + (name ? (' - ' + name) : '')) : 'Yok';
    $el.empty();
    $el.append(new Option(text, vnum, true, true));
    if ($el.hasClass('select2-hidden-accessible')) {
      $el.val(String(vnum)).trigger('change');
      var sel = $el.select2('data');
      if (sel && sel[0]) {
        sel[0].icon = icon || '';
        sel[0].name = name || '';
        sel[0].vnum = vnum;
        sel[0].text = text;
        $el.trigger('change');
      }
    }
  }
  function showBpForm(){ var w=document.getElementById('ekBpFormWrap'); if(w) w.classList.add('open'); }
  function hideBpForm(){ var w=document.getElementById('ekBpFormWrap'); if(w) w.classList.remove('open'); }
  function bpApplyData(){
    var rows = [];
    Object.keys(BP_APPLY || {}).forEach(function(k){
      var id = parseInt(k,10);
      var name = BP_APPLY[k] || '';
      rows.push({ id: id, text: id + ' - ' + name, name: name });
    });
    rows.sort(function(a,b){ return a.id - b.id; });
    return rows;
  }
  function initBpAffSelect(){
    var $el = jQuery('#bpAffType');
    if (!$el.length || !jQuery.fn.select2) return;
    if ($el.hasClass('select2-hidden-accessible')) {
      try { $el.select2('destroy'); } catch(e){}
    }
    $el.empty();
    bpApplyData().forEach(function(r){
      $el.append(new Option(r.text, r.id, false, false));
    });
    $el.select2({
      placeholder: 'Bonus ara (canavar, kritik, 63...)',
      allowClear: false,
      width: '100%',
      matcher: function(params, data){
        if (!params.term || !params.term.trim()) return data;
        var q = params.term.toLocaleLowerCase('tr');
        var t = String(data.text || '').toLocaleLowerCase('tr');
        if (t.indexOf(q) !== -1) return data;
        if (String(data.id) === String(params.term).trim()) return data;
        return null;
      }
    });
  }
  function setBpAff(type){
    type = parseInt(type,10) || 63;
    var $el = jQuery('#bpAffType');
    if (!$el.length) return;
    if (!$el.find('option[value="'+type+'"]').length) {
      var name = (BP_APPLY && BP_APPLY[type]) ? BP_APPLY[type] : ('Affect '+type);
      $el.append(new Option(type + ' - ' + name, type, true, true));
    }
    $el.val(String(type)).trigger('change');
  }
  function refreshBpTargetUi(){
    var mt = document.getElementById('bpType').value;
    var wrap = document.getElementById('bpTargetWrap');
    if (wrap) wrap.style.display = bpNeedsTarget(mt) ? 'block' : 'none';
    initBpSelect(jQuery('#bpTargetVnum'), bpTargetUrl(mt), true);
  }
  function fillBpForm(row, isNew){
    document.getElementById('bpIsNew').value = isNew ? '1' : '0';
    document.getElementById('bpId').value = row.id || 0;
    document.getElementById('ekBpFormTitle').textContent = isNew ? 'Yeni Gorev Ekle' : ('Duzenle #'+row.id);
    document.getElementById('bpType').value = row.mission_type || 1;
    document.getElementById('bpTargetVal').value = row.target_value || 100;
    setBpAff(row.aff_type || 63);
    document.getElementById('bpAffVal').value = row.aff_value || 100;
    document.getElementById('bpDesc').value = row.desc_display || String(row.mission_desc||'').replace(/#/g,' ');
    document.getElementById('bpC1').value = row.item1_count || 1;
    document.getElementById('bpC2').value = row.item2_count || 0;
    document.getElementById('bpC3').value = row.item3_count || 0;
    refreshBpTargetUi();
    setSelectVal(jQuery('#bpTargetVnum'), row.target_vnum||0, row.target_name||'', row.target_icon||'');
    setSelectVal(jQuery('#bpI1'), row.item1_vnum||0, row.item1_name||'', row.item1_icon||'');
    setSelectVal(jQuery('#bpI2'), row.item2_vnum||0, row.item2_name||'', row.item2_icon||'');
    setSelectVal(jQuery('#bpI3'), row.item3_vnum||0, row.item3_name||'', row.item3_icon||'');
  }
  function resetBpForm(){
    fillBpForm({
      id:0, mission_type:1, target_value:100, target_vnum:0, mission_desc:'',
      item1_vnum:0, item1_count:1, item2_vnum:0, item2_count:0, item3_vnum:0, item3_count:0,
      aff_type:63, aff_value:100
    }, true);
  }
  function bootBp(){
    if (!SHOW_BP || !window.jQuery) return;
    var omsg = document.getElementById('ekBpMsg');
    initBpAffSelect();
    initBpSelect(jQuery('#bpI1'), URL_ITEM, true);
    initBpSelect(jQuery('#bpI2'), URL_ITEM, true);
    initBpSelect(jQuery('#bpI3'), URL_ITEM, true);
    refreshBpTargetUi();
    resetBpForm();
    jQuery('#bpType').on('change', function(){
      refreshBpTargetUi();
      setSelectVal(jQuery('#bpTargetVnum'), 0, '', '');
    });
    jQuery('#ekBpNew').on('click', function(){
      resetBpForm(); showBpForm();
      var f=document.getElementById('ekBpFormWrap');
      if(f) f.scrollIntoView({behavior:'smooth', block:'nearest'});
    });
    jQuery('#ekBpClose, #ekBpCancel').on('click', function(){ hideBpForm(); });
    jQuery('#ekBpBody').on('click', '.ek-bp-edit', function(){
      var id = jQuery(this).closest('tr').data('id');
      var row = findBp(id);
      if (!row) return;
      fillBpForm(row, false); showBpForm();
      var f=document.getElementById('ekBpFormWrap');
      if(f) f.scrollIntoView({behavior:'smooth', block:'nearest'});
    });
    jQuery('#ekBpBody').on('click', '.ek-bp-del', function(){
      var id = jQuery(this).closest('tr').data('id');
      jQuery.ajax({url:URL_BP_DEL, type:'POST', data:csrfData({id:id}), dataType:'json'})
        .done(function(j){ if (j && j.ok) location.reload(); });
    });
    jQuery('#ekBpSave').on('click', function(){
      var mt = document.getElementById('bpType').value;
      var data = csrfData({
        id: document.getElementById('bpId').value,
        is_new: document.getElementById('bpIsNew').value,
        mission_type: mt,
        target_value: document.getElementById('bpTargetVal').value,
        target_vnum: bpNeedsTarget(mt) ? (parseInt(jQuery('#bpTargetVnum').val(),10)||0) : 0,
        mission_desc: document.getElementById('bpDesc').value,
        item1_vnum: parseInt(jQuery('#bpI1').val(),10)||0,
        item1_count: document.getElementById('bpC1').value,
        item2_vnum: parseInt(jQuery('#bpI2').val(),10)||0,
        item2_count: document.getElementById('bpC2').value,
        item3_vnum: parseInt(jQuery('#bpI3').val(),10)||0,
        item3_count: document.getElementById('bpC3').value,
        aff_type: parseInt(jQuery('#bpAffType').val(),10)||63,
        aff_value: document.getElementById('bpAffVal').value
      });
      if (omsg){ omsg.className='ek-msg'; omsg.textContent='Kaydediliyor...'; }
      jQuery.ajax({url:URL_BP_SAVE, type:'POST', data:data, dataType:'json'})
        .done(function(j){
          if (omsg){
            omsg.className='ek-msg '+(j&&j.ok?'ok':'err');
            omsg.textContent=(j&&j.msg)|| (j&&j.ok?'OK':'Hata');
          }
          if (j && j.ok) location.reload();
        })
        .fail(function(xhr){
          if (omsg){ omsg.className='ek-msg err'; omsg.textContent='HTTP '+(xhr.status||'?'); }
        });
    });
    jQuery('#ekBpReload').on('click', function(){
      jQuery.ajax({url:URL_BP_RELOAD, type:'POST', data:csrfData({}), dataType:'json'})
        .done(function(j){
          var ok=!!(j&&j.ok);
          popup(ok, ok ? 'Sunucuya gonderildi' : ((j&&j.msg)||'Sunucuya gonderilemedi'));
        })
        .fail(function(){ popup(false, 'Sunucuya gonderilemedi'); });
    });
  }

  function boot(){
    if (!window.jQuery) { setTimeout(boot, 80); return; }
    if ((SHOW_OPP || SHOW_BP) && !jQuery.fn.select2) { setTimeout(boot, 80); return; }
    if (form) form.addEventListener('change', refreshBadges);
    if (btn) jQuery(btn).on('click', save);
    bootOpp();
    bootBp();
  }
  boot();
})();
</script>
<?=view('Static/Footer')?>
