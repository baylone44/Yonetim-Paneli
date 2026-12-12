<?=view('Static/Header')?>
<?php
  $hesap      = $hesap ?? null;
  $sayilar    = $sayilar ?? [];
  $simdi      = time();
  $vip        = $hesap && ((strtotime((string)$hesap->gold_expire) > $simdi) || (strtotime((string)$hesap->silver_expire) > $simdi));
  $hwid       = $hesap ? trim((string)($hesap->mac ?? '')) : '';
  $yasakli    = !empty($hesapYasakli);
  $susturma   = (int)($susturma ?? 0);
  $sayi = function($k) use ($sayilar){ return (int)($sayilar[$k] ?? 0); };
  $rozet = function($n){ return '<span class="rozet'.($n>0?'':' z').'">'.number_format($n,0,',','.').'</span>'; };
  $svg = function($yol){ return '<svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/>'.$yol.'</svg>'; };
  $ikBag   = '<path d="M5 8h14l1 12h-16z"/><path d="M9 8v-2a3 3 0 0 1 6 0v2"/>';
  $ikBox   = '<path d="M3 9l9 -6l9 6v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z"/><path d="M9 21v-8h6v8"/>';
  $ikCart  = '<circle cx="6" cy="19" r="2"/><circle cx="17" cy="19" r="2"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/>';
  $ikShop  = '<path d="M3 21l18 0"/><path d="M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4"/><path d="M5 21l0 -10.15"/><path d="M19 21l0 -10.15"/>';
  $ikSwap  = '<path d="M7 10h14l-4 -4"/><path d="M17 14h-14l4 4"/>';
  $ikLog   = '<path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/><path d="M9 9l1 0"/><path d="M9 13l6 0"/><path d="M9 17l6 0"/>';
  $ikHist  = '<path d="M12 8l0 4l2 2"/><path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"/>';
  $ikLink  = '<path d="M10 14a3.5 3.5 0 0 0 5 0l4 -4a3.5 3.5 0 0 0 -5 -5l-.5 .5"/><path d="M14 10a3.5 3.5 0 0 0 -5 0l-4 4a3.5 3.5 0 0 0 5 5l.5 -.5"/>';
  $konum   = isset($mapIndex->name) ? $mapIndex->name.' ('.$karakterDetay->map_index.')' : (string)$karakterDetay->map_index;
?>
<link rel="stylesheet" href="<?=base_url('assets/css/oyuncu-yonetim.css').'?'.versionKey.'-'.@filemtime(FCPATH.'assets/css/oyuncu-yonetim.css')?>">
<script src="<?=base_url('assets/js/oyuncu-yonetim.js').'?'.versionKey.'-'.@filemtime(FCPATH.'assets/js/oyuncu-yonetim.js')?>"></script>
<div class="container-xl opy">
  <input type="hidden" id="opyCsrf" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
  <div class="page-header d-print-none">
    <div class="row align-items-center">
      <div class="col">
        <ol class="breadcrumb breadcrumb-alternate" aria-label="breadcrumbs">
          <li class="breadcrumb-item"><a href="<?=base_url()?>"><?=lang('Oyuncu.sayfa.oyuncuYonetimi')?></a></li>
          <li class="breadcrumb-item active"><a href="<?=base_url('Oyuncu/Karakter/'.$karakterDetay->id)?>"><?=lang('Oyuncu.sayfa.karakterDetay',['name' => $karakterDetay->name])?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'oyuncu_karakter',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu ve karakter bilgilerini görüntüleyin/düzenleyin.',
  'nkAdimlar' => ['Oyuncuyu bulun, değeri düzenleyin ve kaydedin.', 'Veritabanı doğrudan güncellenir.'],
  'nkIpucu'   => 'Oyuncu çevrimiçiyken yapılan değişiklik çıkışta ezilebilir; çevrimdışıyken değiştirin.',
])?>

  <!-- ===== Ozet baslik karti ===== -->
  <div class="opy-card opy-hero">
    <div class="opy-hero-main">
      <div class="opy-avatar"><?=OyuncuSinifIkon($karakterDetay->job,34)?><span class="opy-lv"><?=$karakterDetay->level?></span></div>
      <div>
        <h1 class="opy-title"><?=esc($karakterDetay->name)?> <small>#<?=$karakterDetay->id?> · <?=KarakterTipi($karakterDetay->job)?></small></h1>
        <div class="opy-badges">
          <span id="opyDurumKutu">
          <?php if (!empty($cevrimici)): ?>
            <span class="opy-b on" title="Son kayıt: <?=esc($karakterDetay->last_play)?> (tahmini)"><span class="opy-dot"></span>Çevrimiçi</span>
          <?php else: ?>
            <span class="opy-b off"><span class="opy-dot"></span>Çevrimdışı</span>
          <?php endif; ?>
          </span>
          <?php if ($vip): ?><span class="opy-b vip">★ VIP / Premium</span><?php endif; ?>
          <?php if ($yasakli): ?><span class="opy-b ban">⛔ Hesap Banlı</span><?php endif; ?>
          <?php if ($susturma>0): ?><span class="opy-b mute">🔇 Susturulmuş</span><?php endif; ?>
        </div>
      </div>
      <div class="opy-actions">
        <a class="btn btn-primary" href="<?=base_url('Oyuncu/Detay/'.$karakterDetay->account_id)?>"><?=lang('Oyuncu.sayfa.oyuncuGeriDon')?></a>
      </div>
    </div>
    <div class="opy-meta">
      <span class="opy-chip"><b>Hesap</b> <a href="<?=base_url('Oyuncu/Detay/'.$karakterDetay->account_id)?>"><?=$hesap ? esc($hesap->login) : '#'.$karakterDetay->account_id?></a></span>
      <span class="opy-chip"><b>Son IP</b> <code><?=esc($karakterDetay->ip)?></code><button class="opy-copy" type="button" data-copy="<?=esc($karakterDetay->ip)?>" title="Kopyala">⧉</button></span>
      <span class="opy-chip"><b>HWID</b> <code><?=$hwid!=='' ? esc($hwid) : '-'?></code><?php if ($hwid!==''): ?><button class="opy-copy" type="button" data-copy="<?=esc($hwid)?>" title="Kopyala">⧉</button><?php endif; ?></span>
      <span class="opy-chip"><b>Konum</b> <?=esc($konum)?> <small class="opy-muted">(<?=$karakterDetay->x.','.$karakterDetay->y?>)</small></span>
      <span class="opy-chip"><b>Son Giriş</b> <?=strpos((string)$karakterDetay->last_play,'0000')===0 ? '-' : DateDMYHMS($karakterDetay->last_play)?></span>
    </div>
  </div>

  <!-- ===== Bakiye kartlari ===== -->
  <div class="opy-stats">
    <div class="opy-card opy-stat"><div class="ic yang">Y</div><div><div class="lb">Yang</div><div class="vl" id="opyYang"><?=number_format((int)$karakterDetay->gold,0,',','.')?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic pazar">P</div><div><div class="lb"><?=lang('Oyuncu.sayfa.pazarYang')?></div><div class="vl"><?=number_format((int)($karakterDetay->shop_gold ?? 0),0,',','.')?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic ep">EP</div><div><div class="lb">Ejderha Parası</div><div class="vl"><?=$hesap ? number_format((int)$hesap->cash,0,',','.') : '-'?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic em">EM</div><div><div class="lb">Ejderha Markası</div><div class="vl"><?=$hesap ? number_format((int)$hesap->mileage,0,',','.') : '-'?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic kar"><?=$karakterDetay->level?></div><div><div class="lb"><?=lang('Oyuncu.sayfa.oyunSuresi')?></div><div class="vl"><?=floor($karakterDetay->playtime/60)?> sa <?=$karakterDetay->playtime%60?> dk</div></div></div>
  </div>

  <!-- ===== Hizli mudahale araclari ===== -->
  <div class="opy-tools">
    <?php if (IsAllowedViewModule('karakteKurtarabilsin') || IsAllowedViewModule('karakterOyundanDusursun') || IsAllowedViewModule('karakterEsyaGonderebilsin')): ?>
    <div class="opy-card opy-tool">
      <h5><?=$svg('<path d="M13 3l0 7l6 0l-8 11l0 -7l-6 0l8 -11"/>')?> Hızlı Müdahale</h5>
      <div class="opy-btnrow">
        <?php if (IsAllowedViewModule('karakteKurtarabilsin')): ?>
          <form class="KarakterKurtar"><input type="hidden" name="id" value="<?=$karakterDetay->id?>"><input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>"><button type="submit" class="btn btn-primary"><?=lang('Oyuncu.sayfa.karakterKurtar')?></button></form>
        <?php endif; ?>
        <?php if (IsAllowedViewModule('karakterOyundanDusursun')): ?>
          <form class="KarakterDusur"><input type="hidden" name="id" value="<?=$karakterDetay->id?>"><input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>"><button type="submit" class="btn btn-warning"><?=lang('Oyuncu.sayfa.karakterDusur')?></button></form>
        <?php endif; ?>
        <?php if (IsAllowedViewModule('karakterEsyaGonderebilsin')): ?>
          <button type="button" class="btn btn-opy-soft" data-bs-toggle="modal" data-bs-target="#esyaGonder"><?=lang('Oyuncu.sayfa.esyaGonder')?></button>
        <?php endif; ?>
      </div>
      <div class="hint">Kurtarma, düşürme ve düzenleme işlemleri karakteri önce oyundan atar.</div>
    </div>
    <?php endif; ?>

    <?php if (IsAllowedViewModule('karakterYangDuzenleyebilsin')): ?>
    <div class="opy-card opy-tool">
      <h5><?=$svg('<circle cx="12" cy="12" r="9"/><path d="M14.8 9a2 2 0 0 0 -1.8 -1h-2a2 2 0 1 0 0 4h2a2 2 0 1 1 0 4h-2a2 2 0 0 1 -1.8 -1"/><path d="M12 6v2m0 8v2"/>')?> Yang Düzenle</h5>
      <div class="d-flex gap-2">
        <select class="form-select" id="opyYangIslem" style="max-width:130px"><option value="ekle">Ekle (+)</option><option value="cikar">Çıkar (−)</option><option value="ayarla">Ayarla (=)</option></select>
        <input type="number" class="form-control" id="opyYangMiktar" min="0" max="2000000000" placeholder="Miktar">
        <button type="button" class="btn btn-primary" id="opyYangUygula">Uygula</button>
      </div>
      <div class="hint">Üst sınır 2.000.000.000 Yang. Oyundaki karakterin yangı anında değişir, oyundan atılmaz.</div>
    </div>
    <?php endif; ?>

    <?php if (IsAllowedViewModule('karakterIsinlayabilsin')): ?>
    <div class="opy-card opy-tool">
      <h5><?=$svg('<circle cx="12" cy="11" r="3"/><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z"/>')?> Işınla</h5>
      <div class="d-flex gap-2">
        <select class="form-select" id="opyIsinHedef">
          <?php if (!empty($isinHedefleri)): foreach ($isinHedefleri as $h): ?>
            <option value="<?=$h->id?>"><?=esc($h->title)?></option>
          <?php endforeach; else: ?>
            <option value="">Tanımlı hedef yok</option>
          <?php endif; ?>
        </select>
        <button type="button" class="btn btn-primary" id="opyIsinUygula" <?=empty($isinHedefleri)?'disabled':''?>>Işınla</button>
      </div>
      <div class="hint">Hedefler "Işınlanma Yüzüğü" ayarlarındaki aktif noktalardır. Oyundaki karakter anında ışınlanır, oyundan atılmaz.</div>
      <hr class="my-2">
      <div class="d-flex gap-2">
        <input type="text" class="form-control" id="opyGmAd" maxlength="24" placeholder="GM karakter adı (oyunda olmalı)">
        <button type="button" class="btn btn-outline-primary" id="opyGmYanina">GM yanına çek</button>
      </div>
      <div class="hint">Karakter, adını yazdığınız GM karakterinin şu an bulunduğu noktaya ışınlanır. İkisi de oyunda olmalıdır.</div>
    </div>
    <?php endif; ?>

    <?php if (IsAllowedViewModule('oyuncuBanlayabilsin') || IsAllowedViewModule('oyuncuAcabilsin')): ?>
    <div class="opy-card opy-tool opy-risk">
      <h5><?=$svg('<path d="M3 4h18l-2 13h-14z"/><path d="M12 8v4"/><path d="M12 15v.01"/>')?> Chat Ban</h5>
      <div class="d-flex gap-2 mb-2">
        <select class="form-select" id="opyMuteSure">
          <option value="600">10 dakika</option><option value="1800">30 dakika</option><option value="3600" selected>1 saat</option><option value="10800">3 saat</option>
          <option value="86400">1 gün</option><option value="259200">3 gün</option><option value="604800">7 gün</option><option value="2592000">30 gün</option><option value="0">Süresiz</option>
        </select>
        <input type="text" class="form-control" id="opyMuteSebep" placeholder="Sebep" maxlength="200">
      </div>
      <div class="opy-btnrow">
        <?php if (IsAllowedViewModule('oyuncuBanlayabilsin')): ?><button type="button" class="btn btn-warning" id="opyMuteUygula">Sustur</button><?php endif; ?>
        <?php if (IsAllowedViewModule('oyuncuAcabilsin') && $susturma>0): ?><button type="button" class="btn btn-opy-soft" id="opyMuteAc">Susturmayı Kaldır</button><?php endif; ?>
      </div>
      <?php if ($susturma>0): ?><div class="hint">Aktif susturma — kalan: <?=floor($susturma/60)?> dk</div><?php endif; ?>
    </div>

    <div class="opy-card opy-tool opy-risk">
      <h5><?=$svg('<circle cx="12" cy="12" r="9"/><path d="M5.7 5.7l12.6 12.6"/>')?> Hesap Banı</h5>
      <?php if (!$yasakli && IsAllowedViewModule('oyuncuBanlayabilsin')): ?>
        <div class="d-flex gap-2 mb-2">
          <select class="form-select" id="opyBanSure">
            <?php foreach ([[3600,'1 saat'],[10800,'3 saat'],[86400,'1 gün'],[259200,'3 gün'],[604800,'7 gün'],[1209600,'14 gün'],[2592000,'30 gün'],[86313600,'Süresiz']] as $o): ?>
              <option value="<?=$o[0]?>"><?=$o[1]?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" class="form-control" id="opyBanSebep" placeholder="Sebep" maxlength="200">
        </div>
        <button type="button" class="btn btn-danger" id="opyBanUygula">Hesabı Banla &amp; Oyundan Düşür</button>
      <?php elseif ($yasakli && IsAllowedViewModule('oyuncuAcabilsin')): ?>
        <div class="d-flex gap-2"><input type="text" class="form-control" id="opyBanAcSebep" placeholder="Açılış sebebi" maxlength="200"><button type="button" class="btn btn-primary" id="opyBanAc">Banı Kaldır</button></div>
      <?php else: ?>
        <div class="opy-muted"><?=$yasakli ? 'Hesap şu an banlı.' : 'Hesap aktif.'?></div>
      <?php endif; ?>
      <div class="hint">Ban, hesabın tüm karakterlerini etkiler.</div>
    </div>
    <?php endif; ?>
  </div>

  <?php if (IsAllowedViewModule('karakterEsyaGonderebilsin')): ?>
  <div class="modal modal-blur fade" id="esyaGonder" role="dialog" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><?=lang('Oyuncu.sayfa.esyaGonder')?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <form class="EsyaGonder overflow-auto">
          <div class="modal-body pb-1"><div class="row">
            <div class="col-lg-12 mb-2"><div class="form-label"><?=lang('Genel.esya')?></div><select class="form-select Esyalar" name="vnum"></select></div>
            <div class="col-lg-6 mb-2"><div class="form-label"><?=lang('Genel.adet')?></div><input type="number" name="count" class="form-control" value="1"></div>
            <div class="col-lg-6 mb-2"><div class="form-label"><?=lang('Oyuncu.sayfa.nereye')?></div><select class="form-select" name="mall"><option value="0"><?=lang('Oyuncu.sayfa.depo')?></option><option value="1"><?=lang('Oyuncu.sayfa.nesneMarket')?></option></select></div>
            <div class="col-lg-12 mb-2"><div class="form-label"><?=lang('Oyuncu.sayfa.nedenVerildi')?></div><input type="text" name="why" class="form-control"></div>
          </div>
          <input type="hidden" name="id" value="<?=$karakterDetay->id?>"><input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>"></div>
          <div class="modal-footer"><div class="row w-100">
            <div class="col-6"><button type="button" class="btn w-100" data-bs-dismiss="modal"><?=lang('Genel.iptal')?></button></div>
            <div class="col-6"><button type="submit" class="btn btn-primary w-100"><?=lang('Oyuncu.sayfa.esyaGonder')?></button></div>
          </div></div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ===== Sekmeler ===== -->
  <div class="opy-card opy-sec mt-3">
    <ul class="nav nav-tabs opy-tabs" data-bs-toggle="tabs">
      <?php if (IsAllowedViewModule('envanterGorebilsin')): ?>
        <li class="nav-item"><a href="#envanter" class="nav-link" data-bs-toggle="tab"><?=$svg($ikBag)?> <?=lang('Oyuncu.sayfa.envanter')?> <?=$rozet($sayi('envanter'))?></a></li>
        <li class="nav-item"><a href="#depoVeNesneMarket" class="nav-link" data-bs-toggle="tab"><?=$svg($ikBox)?> Depo &amp; Nesne Market <?=$rozet($sayi('depo'))?></a></li>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin')): ?>
        <li class="nav-item"><a href="#nesneMarket" class="nav-link" data-bs-toggle="tab"><?=$svg($ikCart)?> Market Geçmişi <?=$rozet($sayi('market'))?></a></li>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('oyuncuPazarKayitGorebilsin')): ?>
        <li class="nav-item"><a href="#pazar" class="nav-link" data-bs-toggle="tab"><?=$svg($ikShop)?> Pazar Geçmişi <?=$rozet($sayi('pazar'))?></a></li>
        <li class="nav-item"><a href="#ticaret" class="nav-link" data-bs-toggle="tab"><?=$svg($ikSwap)?> Ticaret Logları <?=$rozet($sayi('ticaret'))?></a></li>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('karakterGenelKayitGorebilsin')): ?>
        <li class="nav-item"><a href="#genel" class="nav-link" data-bs-toggle="tab"><?=$svg($ikLog)?> <?=lang('Oyuncu.sayfa.genelKayitlar')?></a></li>
      <?php endif; ?>
      <li class="nav-item"><a href="#banGecmisi" class="nav-link" data-bs-toggle="tab"><?=$svg($ikHist)?> Ban Geçmişi <?=$rozet($sayi('ban'))?></a></li>
      <li class="nav-item"><a href="#yanHesaplar" class="nav-link" data-bs-toggle="tab"><?=$svg($ikLink)?> Yan Hesaplar</a></li>
    </ul>
    <div class="tab-content p-1">
      <?php if (IsAllowedViewModule('envanterGorebilsin')): ?>
        <div class="tab-pane" id="envanter">
          <input class="form-control mb-3" type="text" id="opyEsyaAra" placeholder="<?=lang('Oyuncu.sayfa.esyaAraNot')?>">
          <div class="opy-env"><div class="opy-empty">Yükleniyor...</div></div>
        </div>
        <div class="tab-pane" id="depoVeNesneMarket">
          <div class="opy-depo"><div class="opy-empty">Yükleniyor...</div></div>
        </div>
      <?php endif; ?>

      <?php if (IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin')): ?>
        <div class="tab-pane" id="nesneMarket">
          <div class="row">
            <div class="col-lg-3 pb-2 ms-lg-auto"><input type="text" class="form-control" autocomplete="off" name="nesneMarketSearch" placeholder="<?=lang('Genel.arama')?>"></div>
            <div class="table-responsive">
              <table class="table table-vcenter" data-order='[[2,"desc"]]' data-page-length='10' id="ajax-nesne-market" data-url="<?=base_url('Oyuncu/AjaxKarakterNesneMarket/'.$karakterDetay->id)?>">
                <thead><tr><th><?=lang('Genel.esya')?></th><th><?=lang('Genel.fiyat')?></th><th><?=lang('Genel.tarih')?></th></tr></thead><tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (IsAllowedViewModule('oyuncuPazarKayitGorebilsin')): ?>
        <div class="tab-pane" id="pazar">
          <div class="row">
            <div class="col-lg-3 pb-2 ms-lg-auto"><input type="text" class="form-control" autocomplete="off" name="pazarSearch" placeholder="<?=lang('Genel.arama')?>"></div>
            <div class="table-responsive">
              <table class="table table-vcenter" data-order='[[0,"desc"]]' data-page-length='10' id="ajax-pazar-market" data-url="<?=base_url('Oyuncu/AjaxKarakterPazar/'.$karakterDetay->id)?>">
                <thead><tr><th>#</th><th><?=lang('Genel.esya')?></th><th><?=lang('Genel.adet')?></th><th><?=lang('Genel.fiyat')?></th><th><?=lang('Genel.tarih')?></th></tr></thead><tbody></tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="tab-pane" id="ticaret">
          <div class="row">
            <div class="col-lg-4 pb-2 ms-lg-auto"><input type="text" class="form-control" autocomplete="off" id="ticaretAra" placeholder="Eşya adı / vnum ara (pazar alım-satım, nesne market, market)"></div>
            <div class="table-responsive">
              <table class="table table-vcenter" id="ajax-ticaret" data-url="<?=base_url('Oyuncu/AjaxTicaret/karakter/'.$karakterDetay->id)?>">
                <thead><tr><th>Tarih</th><th>İşlem</th><th><?=lang('Genel.esya')?></th><th>Adet</th><th>Fiyat</th><th>Karşı Taraf</th></tr></thead><tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (IsAllowedViewModule('karakterGenelKayitGorebilsin')): ?>
        <div class="tab-pane" id="genel">
          <form class="GenelAra">
            <div class="row">
              <div class="col-lg-5"><div class="mb-3"><select class="form-select" name="searchType"><option value="how"><?=lang('Genel.tipi')?></option><option value="hint" selected><?=lang('Genel.icerik')?></option><option value="ip"><?=lang('Genel.ip')?></option></select></div></div>
              <div class="col-lg-1"><div class="mb-3"><select class="form-select" name="searchWhere"><option value="=">=</option><option value="!=">!=</option><option value="%" selected>%%</option></select></div></div>
              <div class="col-lg-4"><input type="text" class="form-control" autocomplete="off" name="genelSearch" placeholder="<?=lang('Genel.arama')?>"></div>
              <div class="col-lg-2"><button type="submit" class="btn btn-primary w-100 mb-2"><?=lang('Oyuncu.sayfa.ara')?></button></div>
            </div>
          </form>
          <div class="table-responsive">
            <table class="table table-vcenter" data-order='[[3,"desc"]]' data-page-length='10' id="ajax-genel" data-url="<?=base_url('Oyuncu/AjaxKarakterGenel/'.$karakterDetay->id)?>">
              <thead><tr><th><?=lang('Genel.tipi')?></th><th><?=lang('Genel.icerik')?></th><th><?=lang('Genel.ip')?></th><th><?=lang('Genel.tarih')?></th></tr></thead><tbody></tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <div class="tab-pane" id="banGecmisi"><div class="opy-bg"><div class="opy-empty">Yükleniyor...</div></div></div>
      <div class="tab-pane" id="yanHesaplar"><div class="opy-yh"><div class="opy-empty">Yükleniyor...</div></div></div>
    </div>
  </div>
</div>
<div class="d-none" id="opyKonfig" data-pid="<?=$karakterDetay->id?>" data-account="<?=$karakterDetay->account_id?>"></div>
<?=view('Static/Footer')?>
