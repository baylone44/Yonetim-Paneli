<?=view('Static/Header')?>
<?php $canEdit = IsAllowedViewModule('canavarDuzenleyebilsin'); ?>
<link rel="stylesheet" href="<?= base_url('assets/css/esya-pro.css') ?>?v=<?= @filemtime(FCPATH.'assets/css/esya-pro.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/canavar-pro.css') ?>?v=<?= @filemtime(FCPATH.'assets/css/canavar-pro.css') ?>">

<div class="container-xl ep-page">
  <div class="page-header d-print-none">
    <div class="row align-items-center g-2">
      <div class="col">
        <ol class="breadcrumb breadcrumb-alternate mb-1" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Canavar.sayfa.canavar')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Canavar/Index')?>"><?=lang('Canavar.sayfa.canavarlar')?></a></li>
        </ol>
        <h2 class="page-title ep-title">Canavar Yönetim Merkezi</h2>
        <div class="ep-sub">Sunucudaki <code>mob_proto.txt</code> / <code>mob_names.txt</code> ile uyumlu canavar düzenleme · değişiklikler “Sunucuya Gönder” ile yedeklenerek yazılır ve oyuna <code>RELOAD p</code> gönderilir</div>
      </div>
      <?php if ($canEdit): ?>
      <div class="col-auto ep-actions">
        <button type="button" class="btn ep-btn-ghost" id="btnBekleyenler" title="Sunucuya henüz gönderilmemiş değişiklikler">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          Bekleyenler <span class="ep-count" id="bekleyenSayi">0</span>
        </button>
        <button type="button" class="btn ep-btn-ghost" id="btnToplu">
          <svg class="ep-ic" viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg>
          Toplu Dengeleme
        </button>
        <button type="button" class="btn ep-btn-ghost" id="btnYeni">
          <svg class="ep-ic" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
          Yeni Canavar / Boss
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
  'nkKey'     => 'canavar',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Canavar özelliklerini ve drop listelerini düzenleyin; Sunucuya Gönder ile oyuna işleyin.',
  'nkAdimlar' => ['Listeden bir canavar seçin; **Genel / Beden / Savunma** sekmelerinde değerleri değiştirin.', '**Drop** sekmesinde eşya ekleyin/silin: kayıt veritabanına yazılır ve **mob_drop_item.txt** otomatik yeniden üretilir (birkaç saniye içinde oyun okur).', 'HP, hasar, EXP gibi özellikleri değiştirdiyseniz **Sunucuya Gönder** düğmesine basın; dosyalar yedeklenip **RELOAD p** gönderilir.'],
  'nkIpucu'   => 'Drop görünmüyorsa FreeBSD tarafında panel_drop_sync servisinin çalıştığını kontrol edin.',
])?>

  <div class="ep-card ep-filters">
    <div class="row g-2 align-items-end">
      <div class="col-lg-4">
        <label class="ep-lbl">Canavar adı / VNUM</label>
        <div class="ep-search">
          <svg class="ep-ic" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M21 21l-6-6"/></svg>
          <input type="text" id="fQ" class="form-control" placeholder="Örn: kurt, 101, metin ..." autocomplete="off">
        </div>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Rank</label>
        <select id="fRank" class="form-select"></select>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Tür (Type)</label>
        <select id="fType" class="form-select"></select>
      </div>
      <div class="col-lg-2 col-md-6">
        <label class="ep-lbl">Seviye aralığı</label>
        <div class="input-group">
          <input type="number" id="fLvMin" class="form-control" placeholder="Min" min="0" max="255">
          <span class="input-group-text">–</span>
          <input type="number" id="fLvMax" class="form-control" placeholder="Max" min="0" max="255">
        </div>
      </div>
      <div class="col-lg-2 col-md-6 d-flex gap-1">
        <select id="fSort" class="form-select">
          <option value="vnum:asc">VNUM (artan)</option>
          <option value="vnum:desc">VNUM (azalan)</option>
          <option value="ad:asc">Ad (A–Z)</option>
          <option value="seviye:desc">Seviye (yüksek)</option>
          <option value="seviye:asc">Seviye (düşük)</option>
          <option value="hp:desc">HP (yüksek)</option>
          <option value="exp:desc">EXP (yüksek)</option>
          <option value="yang:desc">Yang (yüksek)</option>
          <option value="rank:desc">Rank (yüksek)</option>
        </select>
        <button type="button" class="btn ep-btn-ghost" id="fReset" title="Filtreleri temizle">Sıfırla</button>
      </div>
    </div>
    <div class="ep-chips" id="chips"></div>
    <div class="ep-meta">
      <div><b id="mToplam">0</b> canavar bulundu <span class="ep-sel" id="mSecili" style="display:none"></span></div>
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
            <th class="sortable" data-s="vnum">Canavar</th>
            <th class="sortable" data-s="rank">Rank</th>
            <th class="sortable" data-s="tur">Tür</th>
            <th class="sortable" data-s="seviye">Lv</th>
            <th class="sortable text-end" data-s="hp">HP</th>
            <th class="sortable text-end" data-s="yang">Yang (Min–Max)</th>
            <th class="sortable text-end" data-s="exp">EXP</th>
            <th>Sabit Drop</th>
            <th class="text-end">İşlem</th>
          </tr>
        </thead>
        <tbody id="epBody"><tr><td colspan="10" class="ep-empty">Yükleniyor…</td></tr></tbody>
      </table>
    </div>
    <div class="ep-pager">
      <div class="ep-pinfo" id="pInfo"></div>
      <div class="ep-pbtns" id="pBtns"></div>
    </div>
  </div>
</div>

<?php if ($canEdit): ?>
<!-- ======================= CANAVAR DÜZENLE ======================= -->
<div class="modal modal-blur fade ep-modal" id="duzenle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width:1140px">
    <div class="modal-content ep-mc">
      <form class="Duzenle" autocomplete="off" onsubmit="return false">
        <div class="ep-mhead">
          <div class="ep-hero">
            <div class="ep-bigicon" id="hIkon"><span>👹</span></div>
            <div class="ep-hinfo">
              <div class="ep-hname" id="hAd">—</div>
              <div class="ep-hbadges">
                <span class="ep-badge ep-b-vnum" id="hVnum">VNUM</span>
                <span id="hRank"></span><span id="hType"></span>
                <span class="ep-badge ep-b-lv" id="hLv" style="display:none"></span>
                <span class="ep-badge ep-b-pend" id="hBekliyor" style="display:none">Gönderilmeyi bekliyor</span>
                <span class="ep-badge cp-b-warn" id="hTxtYok" style="display:none" title="Bu canavar yalnızca veritabanında var; Sunucuya Gönder ile txt'ye eklenir">txt'de yok</span>
              </div>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
        </div>
        <div class="modal-body ep-mbody">
          <ul class="nav ep-tabs" role="tablist">
            <li class="nav-item"><a href="#genel" class="nav-link active" data-ep-tab="genel"><?=lang('Canavar.sayfa.genel')?></a></li>
            <li class="nav-item"><a href="#beden" class="nav-link" data-ep-tab="beden"><?=lang('Canavar.sayfa.beden')?></a></li>
            <li class="nav-item"><a href="#yetenek" class="nav-link" data-ep-tab="yetenek"><?=lang('Canavar.sayfa.yetenek')?></a></li>
            <li class="nav-item"><a href="#savunma" class="nav-link" data-ep-tab="savunma"><?=lang('Canavar.sayfa.savunma')?></a></li>
            <li class="nav-item"><a href="#drop" class="nav-link" data-ep-tab="drop"><?=lang('Canavar.sayfa.drop')?></a></li>
            <li class="nav-item"><a href="#drop_level" class="nav-link" data-ep-tab="drop_level"><?=lang('Canavar.sayfa.dropLevel')?></a></li>
            <li class="nav-item"><a href="#drop_kill" class="nav-link" data-ep-tab="drop_kill"><?=lang('Canavar.sayfa.dropKill')?></a></li>
          </ul>
          <div class="ep-panes">
            <!-- GENEL -->
            <div class="ep-pane active" id="genel">
              <div class="row g-3">
                <div class="col-12">
                  <label class="ep-lbl">Canavar adı <span class="ep-hint">(oyunda görünen · en fazla 24 karakter)</span></label>
                  <input type="text" name="locale_name" class="form-control form-control-lg" maxlength="24">
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Rank</label>
                  <select name="rank" class="form-select"></select>
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Tür (Type)</label>
                  <select name="type" class="form-select"></select>
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Savaş tipi (battle_type)</label>
                  <select name="battle_type" class="form-select"></select>
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Boyut</label>
                  <select name="size" class="form-select"></select>
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Seviye</label>
                  <input type="number" name="level" class="form-control" min="0" max="255">
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">EXP</label>
                  <input type="number" name="exp" class="form-control" min="0">
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Min Yang</label>
                  <input type="number" name="gold_min" class="form-control" min="0">
                </div>
                <div class="col-md-3">
                  <label class="ep-lbl">Max Yang</label>
                  <input type="number" name="gold_max" class="form-control" min="0">
                </div>
                <div class="col-lg-6">
                  <label class="ep-lbl">Sabit drop eşyası <span class="ep-hint">(drop_item · öldüğünde mutlaka düşer)</span></label>
                  <div class="cp-picker" id="dropPicker">
                    <input type="hidden" name="drop_item" value="0">
                    <div class="cp-picked" id="dropPicked"></div>
                    <input type="text" class="form-control" id="dropSearch" placeholder="Eşya adı veya VNUM ile ara…" autocomplete="off">
                    <div class="cp-results" id="dropResults" style="display:none"></div>
                  </div>
                </div>
                <div class="col-lg-6">
                  <div class="ep-box h-100">
                    <div class="ep-boxh">Hızlı bağlantılar</div>
                    <div class="ep-hint">Drop kayıtları bu pencerenin <b>Drop</b>, <b>Drop Level</b> ve <b>Drop Kill</b> sekmelerinde yönetilir.</div>
                  </div>
                </div>
                <div class="col-12">
                  <div class="ep-box">
                    <div class="ep-boxh">Davranış (ai_flag)</div>
                    <div class="row g-2" id="aiBox"></div>
                  </div>
                </div>
                <div class="col-12">
                  <div class="ep-box">
                    <div class="ep-boxh">Bu Canavarın Doğduğu Haritalar <span class="ep-hint" id="spawnMeta">regen.txt · boss.txt · stone.txt · npc.txt taraması</span></div>
                    <div id="spawnBox" class="cp-spawn"><span class="ep-hint">Taranıyor…</span></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- BEDEN -->
            <div class="ep-pane" id="beden">
              <div class="row g-3">
                <div class="col-md-4"><label class="ep-lbl">Maksimum HP</label><input type="number" name="max_hp" class="form-control" min="0"></div>
                <div class="col-md-4"><label class="ep-lbl">Min hasar</label><input type="number" name="damage_min" class="form-control" min="0"></div>
                <div class="col-md-4"><label class="ep-lbl">Max hasar</label><input type="number" name="damage_max" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">ST (Güç)</label><input type="number" name="st" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">DX (Çeviklik)</label><input type="number" name="dx" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">HT (Canlılık)</label><input type="number" name="ht" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">IQ (Zeka)</label><input type="number" name="iq" class="form-control" min="0"></div>
                <div class="col-md-6"><label class="ep-lbl">Yenilenme döngüsü <span class="ep-hint">(regen_cycle)</span></label><input type="number" name="regen_cycle" class="form-control" min="0" max="255"></div>
                <div class="col-md-6"><label class="ep-lbl">Yenilenme yüzdesi <span class="ep-hint">(regen_percent)</span></label><input type="number" name="regen_percent" class="form-control" min="0" max="255"></div>
                <div class="col-md-3"><label class="ep-lbl">Savunma (def)</label><input type="number" name="def" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">Saldırı hızı</label><input type="number" name="attack_speed" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">Hareket hızı</label><input type="number" name="move_speed" class="form-control" min="0"></div>
                <div class="col-md-3"><label class="ep-lbl">Saldırı menzili</label><input type="number" name="attack_range" class="form-control" min="0"></div>
                <div class="col-12">
                  <div class="ep-box">
                    <div class="ep-boxh">Irk / Element (setRaceFlag)</div>
                    <div class="row g-2" id="raceBox"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- YETENEK -->
            <div class="ep-pane" id="yetenek">
              <div class="ep-boxh">Yetenekler</div>
              <div class="row g-3 mb-3">
                <?php for ($i = 0; $i < 5; $i++): ?>
                <div class="col-md-6">
                  <div class="ep-efrow" style="grid-template-columns:44px 1fr 1fr">
                    <div class="ep-efnum"><?=$i + 1?></div>
                    <div><label class="ep-lbl"><?=lang('Canavar.sayfa.skill_vnum')?></label><input type="number" name="skill_vnum<?=$i?>" class="form-control"></div>
                    <div><label class="ep-lbl"><?=lang('Canavar.sayfa.skill_level')?></label><input type="number" name="skill_level<?=$i?>" class="form-control"></div>
                  </div>
                </div>
                <?php endfor; ?>
              </div>
              <div class="ep-boxh">Saldırı etkileri <span class="ep-hint">(vurunca oyuncuya uygulama şansı %)</span></div>
              <div class="row g-3">
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.enchant_curse')?></label><input type="number" name="enchant_curse" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.enchant_slow')?></label><input type="number" name="enchant_slow" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.enchant_poison')?></label><input type="number" name="enchant_poison" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.enchant_stun')?></label><input type="number" name="enchant_stun" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.enchant_critical')?></label><input type="number" name="enchant_critical" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.enchant_penetrate')?></label><input type="number" name="enchant_penetrate" class="form-control"></div>
              </div>
            </div>

            <!-- SAVUNMA -->
            <div class="ep-pane" id="savunma">
              <div class="ep-note">Direnç değerleri (%) negatifse canavar o saldırı türüne karşı daha savunmasızdır.</div>
              <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_sword')?></label><input type="number" name="resist_sword" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_twohand')?></label><input type="number" name="resist_twohand" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_dagger')?></label><input type="number" name="resist_dagger" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_bell')?></label><input type="number" name="resist_bell" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_fan')?></label><input type="number" name="resist_fan" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_bow')?></label><input type="number" name="resist_bow" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_fire')?></label><input type="number" name="resist_fire" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_elect')?></label><input type="number" name="resist_elect" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_magic')?></label><input type="number" name="resist_magic" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_wind')?></label><input type="number" name="resist_wind" class="form-control"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.resist_poison')?></label><input type="number" name="resist_poison" class="form-control"></div>
              </div>
              <div class="ep-box">
                <div class="ep-boxh">Bağışıklıklar (setImmuneFlag)</div>
                <div class="row g-2" id="immuneBox"></div>
              </div>
            </div>

            <!-- DROP (drop_default) -->
            <div class="ep-pane" id="drop">
              <div class="row g-2 align-items-end">
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Genel.esya')?></label><select class="form-select Esyalar" name="item_vnum" style="width:100%"></select></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="count" class="form-control" value="1"></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="prob" class="form-control" value="0"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100 DropEkleButton"><?=lang('Canavar.sayfa.dropEkle')?></button></div>
              </div>
              <hr>
              <div class="table-responsive">
                <table class="table ep-table w-100" id="drop-datatable">
                  <thead><tr>
                    <th><?=lang('Genel.esya')?></th><th><?=lang('Genel.adet')?></th><th><?=lang('Genel.sans')?></th>
                    <th data-orderable="false" class="text-center"><?=lang('Genel.islemler')?></th>
                  </tr></thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>

            <!-- DROP LEVEL -->
            <div class="ep-pane" id="drop_level">
              <div class="row g-2 align-items-end">
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.group_id')?></label><input type="number" name="level_group_id" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.levelBaslangic')?></label><input type="number" name="level_start" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Canavar.sayfa.levelBitis')?></label><input type="number" name="level_end" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Genel.esya')?></label><select class="form-select Esyalar" name="level_item_vnum" style="width:100%"></select></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="level_count" class="form-control" value="1"></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="level_prob" class="form-control" value="0"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100 DropLevelEkleButton"><?=lang('Canavar.sayfa.dropEkle')?></button></div>
              </div>
              <hr>
              <div class="table-responsive">
                <table class="table ep-table w-100" id="drop-level-datatable">
                  <thead><tr>
                    <th>#</th><th><?=lang('Canavar.sayfa.levelBaslangic')?></th><th><?=lang('Canavar.sayfa.levelBitis')?></th>
                    <th><?=lang('Genel.esya')?></th><th><?=lang('Genel.adet')?></th><th><?=lang('Genel.sans')?></th>
                    <th data-orderable="false" class="text-center"><?=lang('Genel.islemler')?></th>
                  </tr></thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>

            <!-- DROP KILL -->
            <div class="ep-pane" id="drop_kill">
              <div class="row g-2 align-items-end">
                <div class="col-md-6"><label class="ep-lbl"><?=lang('Canavar.sayfa.group_id')?></label><input type="number" name="kill_group_id" class="form-control" value="0"></div>
                <div class="col-md-6"><label class="ep-lbl"><?=lang('Canavar.sayfa.killSayisi')?></label><input type="number" name="kill_kill_per_drop" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="ep-lbl"><?=lang('Genel.esya')?></label><select class="form-select Esyalar" name="kill_item_vnum" style="width:100%"></select></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="kill_count" class="form-control" value="1"></div>
                <div class="col-md-3"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="kill_part_prob" class="form-control" value="0"></div>
                <div class="col-md-2"><button type="button" class="btn btn-primary w-100 DropKillEkleButton"><?=lang('Canavar.sayfa.dropEkle')?></button></div>
              </div>
              <hr>
              <div class="table-responsive">
                <table class="table ep-table w-100" id="drop-kill-datatable">
                  <thead><tr>
                    <th>#</th><th><?=lang('Canavar.sayfa.killSayisi')?></th><th><?=lang('Genel.esya')?></th>
                    <th><?=lang('Genel.adet')?></th><th><?=lang('Genel.sans')?></th>
                    <th data-orderable="false" class="text-center"><?=lang('Genel.islemler')?></th>
                  </tr></thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>
          </div>
          <input type="hidden" name="vnum" value="">
        </div>
        <div class="modal-footer ep-mfoot">
          <div class="me-auto ep-hint">Kaydedince değişiklik panel veritabanına işlenir; oyuna yansıması için <b>Sunucuya Gönder</b> gerekir.</div>
          <button type="button" class="btn ep-btn-ghost" id="btnKopyaBu">Bu canavarı kopyala</button>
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
          <div class="col-12"><label class="ep-lbl"><?=lang('Genel.esya')?></label><input type="text" name="locale_name" class="form-control" disabled></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="newCount" class="form-control"></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="newProb" class="form-control"></div>
        </div>
        <input type="hidden" name="drop_item_vnum" value=""><input type="hidden" name="drop_count" value=""><input type="hidden" name="drop_prob" value=""><input type="hidden" name="drop_mob_vnum" value="">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal"><?=lang('Genel.iptal')?></button>
        <button type="button" class="btn btn-primary DropGuncelleButon"><?=lang('Canavar.sayfa.dropDuzenle')?></button>
      </div>
    </div>
  </div>
</div>

<div class="modal modal-blur fade ep-modal ep-top" id="dropLevelDuzenle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content ep-mc">
      <div class="modal-header"><h5 class="modal-title"><?=lang('Canavar.sayfa.dropDuzenle')?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-6"><label class="ep-lbl"><?=lang('Canavar.sayfa.levelBaslangic')?></label><input type="number" name="level_start" class="form-control" disabled></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Canavar.sayfa.levelBitis')?></label><input type="number" name="level_end" class="form-control" disabled></div>
          <div class="col-12"><label class="ep-lbl"><?=lang('Genel.esya')?></label><input type="text" name="locale_name" class="form-control" disabled></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="levelNewCount" class="form-control"></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="levelNewProb" class="form-control"></div>
        </div>
        <input type="hidden" name="drop_level_item_vnum" value=""><input type="hidden" name="drop_level_count" value=""><input type="hidden" name="drop_level_prob" value=""><input type="hidden" name="drop_level_group_id" value="">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal"><?=lang('Genel.iptal')?></button>
        <button type="button" class="btn btn-primary DropLevelGuncelleButon"><?=lang('Canavar.sayfa.dropDuzenle')?></button>
      </div>
    </div>
  </div>
</div>

<div class="modal modal-blur fade ep-modal ep-top" id="dropKillDuzenle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content ep-mc">
      <div class="modal-header"><h5 class="modal-title"><?=lang('Canavar.sayfa.dropDuzenle')?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12"><label class="ep-lbl"><?=lang('Canavar.sayfa.killSayisi')?></label><input type="number" name="kill_per_drop" class="form-control" disabled></div>
          <div class="col-12"><label class="ep-lbl"><?=lang('Genel.esya')?></label><input type="text" name="locale_name" class="form-control" disabled></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.adet')?></label><input type="number" name="killNewCount" class="form-control"></div>
          <div class="col-6"><label class="ep-lbl"><?=lang('Genel.sans')?></label><input type="text" name="killNewPartProb" class="form-control"></div>
        </div>
        <input type="hidden" name="drop_kill_item_vnum" value=""><input type="hidden" name="drop_kill_count" value=""><input type="hidden" name="drop_kill_part_prob" value=""><input type="hidden" name="drop_kill_group_id" value="">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal"><?=lang('Genel.iptal')?></button>
        <button type="button" class="btn btn-primary DropKillGuncelleButon"><?=lang('Canavar.sayfa.dropDuzenle')?></button>
      </div>
    </div>
  </div>
</div>

<!-- ======================= KOPYALA / YENİ ======================= -->
<div class="modal modal-blur fade ep-modal ep-top" id="kopyaModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content ep-mc">
      <div class="modal-header"><h5 class="modal-title" id="kopyaBaslik">Canavar kopyala</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12">
            <label class="ep-lbl">Kaynak canavar <span class="ep-hint">kopyalanacak canavarın adı veya VNUM'u</span></label>
            <div class="cp-picker" id="kopyaPicker">
              <input type="hidden" id="kopyaKaynak" value="">
              <div class="cp-picked" id="kopyaPicked"></div>
              <input type="text" class="form-control" id="kopyaAra" placeholder="Canavar ara…" autocomplete="off">
              <div class="cp-results" id="kopyaResults" style="display:none"></div>
            </div>
          </div>
          <div class="col-md-6">
            <label class="ep-lbl">Yeni VNUM</label>
            <div class="input-group"><input type="number" id="kopyaVnum" class="form-control" placeholder="Boş bırak = otomatik"><button class="btn ep-btn-ghost" type="button" id="kopyaBos">Boş bul</button></div>
          </div>
          <div class="col-md-6">
            <label class="ep-lbl">Yeni ad <span class="ep-hint">(en fazla 24 karakter)</span></label>
            <input type="text" id="kopyaAd" class="form-control" maxlength="24">
          </div>
          <div class="col-12 ep-note">Kopya, kaynağın tüm değerlerini (HP, hasar, drop, yetenekler, görünüm klasörü…) taşır. Oyunda doğması için harita dosyalarına (regen/boss) ayrıca eklenmelidir.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Vazgeç</button>
        <button type="button" class="btn btn-primary" id="kopyaOlustur">Oluştur</button>
      </div>
    </div>
  </div>
</div>

<!-- ======================= TOPLU DENGELEME ======================= -->
<div class="modal modal-blur fade ep-modal" id="topluModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content ep-mc">
      <div class="modal-header"><div><h5 class="modal-title">Toplu Dengeleme Aracı</h5><div class="ep-hint">Seçilen kapsamdaki canavarların HP, hasar, EXP ve Yang değerlerini yüzde ile artırın/azaltın</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-lg-5">
            <div class="ep-box">
              <div class="ep-boxh">1 · Kapsam</div>
              <label class="ep-tick mb-2" id="tpSecTick"><input type="radio" name="tpKapsam" value="secili"> <span>Seçili canavarlar <b id="tpSeciliSayi">0</b></span></label>
              <label class="ep-tick mb-2 on"><input type="radio" name="tpKapsam" value="filtre" checked> <span>Aşağıdaki filtreye uyanlar</span></label>
              <div class="row g-2 mt-1" id="tpFiltre">
                <div class="col-12"><label class="ep-lbl">Kategori</label><select id="tpKat" class="form-select"></select></div>
                <div class="col-6"><label class="ep-lbl">Rank</label><select id="tpRank" class="form-select"></select></div>
                <div class="col-6"><label class="ep-lbl">Tür</label><select id="tpType" class="form-select"></select></div>
                <div class="col-12"><label class="ep-lbl">Seviye aralığı</label>
                  <div class="input-group"><input type="number" id="tpLvMin" class="form-control" placeholder="Min" min="0" max="255"><span class="input-group-text">–</span><input type="number" id="tpLvMax" class="form-control" placeholder="Max" min="0" max="255"></div>
                </div>
                <div class="col-12"><label class="ep-lbl">Ad / VNUM içerir</label><input type="text" id="tpQ" class="form-control" placeholder="İsteğe bağlı"></div>
              </div>
            </div>
          </div>
          <div class="col-lg-7">
            <div class="ep-box">
              <div class="ep-boxh">2 · Değişim yüzdesi <span class="ep-hint">+ artırır, − azaltır · boş bırakılan alan değişmez</span></div>
              <div class="row g-2">
                <div class="col-md-6"><label class="ep-lbl">HP (%)</label><div class="input-group"><input type="number" step="any" id="tpHp" class="form-control" placeholder="örn. 20 veya -10"><span class="input-group-text">%</span></div></div>
                <div class="col-md-6"><label class="ep-lbl">Hasar min+max (%)</label><div class="input-group"><input type="number" step="any" id="tpHasar" class="form-control" placeholder="örn. 15"><span class="input-group-text">%</span></div></div>
                <div class="col-md-6"><label class="ep-lbl">EXP (%)</label><div class="input-group"><input type="number" step="any" id="tpExp" class="form-control" placeholder="örn. 50"><span class="input-group-text">%</span></div></div>
                <div class="col-md-6"><label class="ep-lbl">Yang min+max (%)</label><div class="input-group"><input type="number" step="any" id="tpYang" class="form-control" placeholder="örn. -25"><span class="input-group-text">%</span></div></div>
              </div>
              <div class="ep-note ep-note-warn mt-3 mb-0">Uygulamadan önce etkilenecek canavarlar için <b>yedek tablo</b> otomatik oluşturulur. Değişiklikler “Bekleyenler”e düşer; oyuna Sunucuya Gönder ile yansır.</div>
            </div>
          </div>
        </div>
        <div class="mt-3" id="tpOnizleme"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn ep-btn-ghost" data-bs-dismiss="modal">Kapat</button>
        <button type="button" class="btn ep-btn-ghost" id="tpOnizle">Önizle</button>
        <button type="button" class="btn btn-primary" id="tpUygula" disabled>Uygula</button>
      </div>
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
window.MobMaps = <?= json_encode($mobMaps, JSON_UNESCAPED_UNICODE) ?>;
window.MobCSRF = {name: <?= json_encode(csrf_token()) ?>, hash: <?= json_encode(csrf_hash()) ?>};
window.MobCan = {edit: <?= $canEdit ? 'true' : 'false' ?>};
</script>
<?=view('Static/Footer')?>
