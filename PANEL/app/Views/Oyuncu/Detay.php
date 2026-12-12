<?=view('Static/Header')?>
<?php
  $hesaplar   = (!empty($hesaplar) && is_array($hesaplar)) ? $hesaplar : [];
  $sayilar    = $sayilar ?? [];
  $toplamYang = 0; $enYuksek = null;
  foreach ($hesaplar as $h) {
    $toplamYang += (int)$h->gold;
    if ($enYuksek===null || $h->level > $enYuksek->level) { $enYuksek = $h; }
  }
  $simdi      = time();
  $vip        = (strtotime((string)$oyuncuDetay->gold_expire) > $simdi) || (strtotime((string)$oyuncuDetay->silver_expire) > $simdi);
  $sonIp      = (!empty($oyuncuDetay->ip) && $oyuncuDetay->ip!='0') ? $oyuncuDetay->ip : ($enYuksek->ip ?? '-');
  $hwid       = trim((string)($oyuncuDetay->mac ?? ''));
  $yasakli    = !empty($hesapYasakli);
  $sayi = function($k) use ($sayilar){ return (int)($sayilar[$k] ?? 0); };
  $rozet = function($n){ return '<span class="rozet'.($n>0?'':' z').'">'.number_format($n,0,',','.').'</span>'; };
  $svg = function($yol){ return '<svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/>'.$yol.'</svg>'; };
  $ikUsers   = '<circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/>';
  $ikBan     = '<circle cx="12" cy="12" r="9"/><path d="M5.7 5.7l12.6 12.6"/>';
  $ikBox     = '<path d="M3 9l9 -6l9 6v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z"/><path d="M9 21v-8h6v8"/>';
  $ikCart    = '<circle cx="6" cy="19" r="2"/><circle cx="17" cy="19" r="2"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/>';
  $ikSwap    = '<path d="M7 10h14l-4 -4"/><path d="M17 14h-14l4 4"/>';
  $ikHist    = '<path d="M12 8l0 4l2 2"/><path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"/>';
  $ikLink    = '<path d="M10 14a3.5 3.5 0 0 0 5 0l4 -4a3.5 3.5 0 0 0 -5 -5l-.5 .5"/><path d="M14 10a3.5 3.5 0 0 0 -5 0l-4 4a3.5 3.5 0 0 0 5 5l.5 -.5"/>';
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
          <li class="breadcrumb-item active"><a href="<?=base_url('Oyuncu/Detay/'.$oyuncuDetay->id)?>"><?=lang('Oyuncu.sayfa.oyuncuDetay',['login' => $oyuncuDetay->login])?></a></li>
        </ol>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'oyuncu_detay',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyuncu ve karakter bilgilerini görüntüleyin/düzenleyin.',
  'nkAdimlar' => ['Oyuncuyu bulun, değeri düzenleyin ve kaydedin.', 'Veritabanı doğrudan güncellenir.'],
  'nkIpucu'   => 'Oyuncu çevrimiçiyken yapılan değişiklik çıkışta ezilebilir; çevrimdışıyken değiştirin.',
])?>

  <!-- ===== Ozet baslik karti ===== -->
  <div class="opy-card opy-hero">
    <div class="opy-hero-main">
      <div class="opy-avatar">
        <?=OyuncuSinifIkon($enYuksek->job ?? 0,34)?>
        <?php if ($enYuksek): ?><span class="opy-lv"><?=$enYuksek->level?></span><?php endif; ?>
      </div>
      <div>
        <h1 class="opy-title"><?=esc($oyuncuDetay->login)?> <small>#<?=$oyuncuDetay->id?></small></h1>
        <div class="opy-badges">
          <?php if (!empty($cevrimici)): ?>
            <span class="opy-b on" title="Son kayıt: <?=esc($sonOyun)?> (tahmini)"><span class="opy-dot"></span>Çevrimiçi</span>
          <?php else: ?>
            <span class="opy-b off" title="Son kayıt: <?=esc($sonOyun ?: '-')?>"><span class="opy-dot"></span>Çevrimdışı</span>
          <?php endif; ?>
          <?php if ($vip): ?><span class="opy-b vip">★ VIP / Premium</span><?php endif; ?>
          <?php if ($yasakli): ?><span class="opy-b ban">⛔ Banlı</span><?php else: ?><span class="opy-b info">Hesap Aktif</span><?php endif; ?>
          <?php if (!empty($oyuncuDetay->web_admin)): ?><span class="opy-b mute">Web Yöneticisi</span><?php endif; ?>
        </div>
      </div>
      <div class="opy-actions">
        <a class="btn btn-opy-soft" href="<?=base_url('Oyuncu/Detay/'.$oyuncuDetay->id)?>"><?=$svg('<path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/>')?> Yenile</a>
      </div>
    </div>
    <div class="opy-meta">
      <span class="opy-chip"><b>Son IP</b> <code><?=esc($sonIp)?></code><button class="opy-copy" type="button" data-copy="<?=esc($sonIp)?>" title="Kopyala">⧉</button></span>
      <span class="opy-chip"><b>HWID</b> <code><?=$hwid!=='' ? esc($hwid) : '-'?></code><?php if ($hwid!==''): ?><button class="opy-copy" type="button" data-copy="<?=esc($hwid)?>" title="Kopyala">⧉</button><?php endif; ?></span>
      <span class="opy-chip"><b>E-posta</b> <?=esc($oyuncuDetay->email ?: '-')?></span>
      <span class="opy-chip"><b>Kayıt</b> <?=!empty($oyuncuDetay->create_time) && strpos($oyuncuDetay->create_time,'0000')!==0 ? DateDMYHMS($oyuncuDetay->create_time) : '-'?></span>
      <span class="opy-chip"><b>Son Oyun</b> <?=$sonOyun && strpos($sonOyun,'0000')!==0 ? DateDMYHMS($sonOyun) : '-'?></span>
    </div>
  </div>

  <!-- ===== Bakiye kartlari ===== -->
  <div class="opy-stats">
    <div class="opy-card opy-stat"><div class="ic ep">EP</div><div><div class="lb">Ejderha Parası</div><div class="vl" id="opyEp"><?=number_format((int)$oyuncuDetay->cash,0,',','.')?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic em">EM</div><div><div class="lb">Ejderha Markası</div><div class="vl" id="opyEm"><?=number_format((int)$oyuncuDetay->mileage,0,',','.')?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic yang">Y</div><div><div class="lb">Toplam Yang</div><div class="vl"><?=number_format($toplamYang,0,',','.')?></div></div></div>
    <div class="opy-card opy-stat"><div class="ic kar"><?=count($hesaplar)?></div><div><div class="lb">Karakter</div><div class="vl"><?=$enYuksek ? 'Lv. '.$enYuksek->level : '-'?></div></div></div>
  </div>

  <div class="row row-cards">
    <!-- ===== Hesap bilgileri ===== -->
    <div class="col-lg-7">
      <div class="opy-card opy-sec h-100">
        <h4><?=$svg('<circle cx="12" cy="7" r="4"/><path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/>')?> <?=lang('Oyuncu.sayfa.hesapBilgileri')?></h4>
        <div class="opy-row"><span><?=lang('Genel.hesapAdi')?></span><span><b><?=esc($oyuncuDetay->login)?></b> <small class="opy-muted">(<?=$oyuncuDetay->id?>)</small></span></div>
        <div class="opy-row"><span><?=lang('Genel.eposta')?></span>
          <form class="EPostaDegistir">
            <input type="email" name="email" class="form-control form-control-sm" value="<?=esc($oyuncuDetay->email)?>">
            <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>">
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <?php if (IsAllowedViewModule('oyuncuEpostaDegistirebilsin')): ?><button type="submit" class="btn btn-primary btn-sm"><?=lang('Genel.degistir')?></button><?php endif; ?>
          </form></div>
        <div class="opy-row"><span><?=lang('Genel.telefon')?></span>
          <form class="TelefonDegistir">
            <input type="number" name="phone1" class="form-control form-control-sm" value="<?=esc($oyuncuDetay->phone1 ?? "")?>">
            <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>">
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <?php if (IsAllowedViewModule('oyuncuTelefonDegistirebilsin')): ?><button type="submit" class="btn btn-primary btn-sm"><?=lang('Genel.degistir')?></button><?php endif; ?>
          </form></div>
        <div class="opy-row"><span><?=lang('Genel.sifre')?></span>
          <form class="SifreDegistir">
            <input type="text" name="password" class="form-control form-control-sm" placeholder="<?=lang('Oyuncu.sayfa.yeniSifre')?>">
            <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>">
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <?php if (IsAllowedViewModule('oyuncuSifreDegistirebilsin')): ?><button type="submit" class="btn btn-primary btn-sm"><?=lang('Genel.degistir')?></button><?php endif; ?>
          </form></div>
        <div class="opy-row"><span><?=lang('Oyuncu.sayfa.bayrak')?></span>
          <form class="BayrakDegistir">
            <select class="form-select form-select-sm" name="empire">
              <option value="1" <?=(isset($bayrak->empire) && $bayrak->empire=="1"?'selected':'')?>><?=lang('Oyuncu.sayfa.kirmizi')?></option>
              <option value="2" <?=(isset($bayrak->empire) && $bayrak->empire=="2"?'selected':'')?>><?=lang('Oyuncu.sayfa.sari')?></option>
              <option value="3" <?=(isset($bayrak->empire) && $bayrak->empire=="3"?'selected':'')?>><?=lang('Oyuncu.sayfa.mavi')?></option>
            </select>
            <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>">
            <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
            <?php if (IsAllowedViewModule('oyuncuBayrakDegistirebilsin')): ?><button type="submit" class="btn btn-primary btn-sm"><?=lang('Genel.degistir')?></button><?php endif; ?>
          </form></div>
        <div class="opy-row"><span><?=lang('Genel.durum')?></span><span><?=$yasakli ? lang('Genel.pasif') : lang('Genel.aktif')?></span></div>
      </div>
    </div>

    <!-- ===== Hizli islemler: EP/EM + silme kodu ===== -->
    <div class="col-lg-5">
      <?php if (IsAllowedViewModule('oyuncuEpEmDegistirebilsin')): ?>
      <div class="opy-card opy-sec mb-3">
        <h4><?=$svg('<path d="M13 3l0 7l6 0l-8 11l0 -7l-6 0l8 -11"/>')?> Hızlı EP / EM İşlemi</h4>
        <form class="opy-quick" id="opyEpEmForm" onsubmit="return false">
          <div class="d-flex gap-2 flex-wrap">
            <div class="opy-seg">
              <label><input type="radio" name="tur" value="ep" checked><span>EP</span></label>
              <label><input type="radio" name="tur" value="em"><span>EM</span></label>
            </div>
            <div class="opy-seg">
              <label><input type="radio" name="islem" value="artir" checked><span>+ Artır</span></label>
              <label><input type="radio" name="islem" value="azalt"><span>− Azalt</span></label>
            </div>
          </div>
          <div class="d-flex gap-2">
            <input type="number" name="miktar" class="form-control" min="1" max="100000000" placeholder="Miktar">
            <button type="button" class="btn btn-primary" id="opyEpEmUygula">Uygula</button>
          </div>
          <div class="opy-btnrow">
            <?php foreach ([50,100,500,1000,5000] as $p): ?><button type="button" class="btn btn-sm btn-opy-soft opy-preset" data-v="<?=$p?>"><?=number_format($p,0,',','.')?></button><?php endforeach; ?>
          </div>
        </form>
      </div>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('oyuncuSilmeKoduGorebilsin') || IsAllowedViewModule('oyuncuSilmeKoduDegistirebilsin')): ?>
      <div class="opy-card opy-sec">
        <h4><?=$svg('<rect x="5" y="11" width="14" height="10" rx="2"/><circle cx="12" cy="16" r="1"/><path d="M8 11v-4a4 4 0 0 1 8 0v4"/>')?> Karakter Silme Kodu</h4>
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <?php if (IsAllowedViewModule('oyuncuSilmeKoduGorebilsin')): ?>
            <span class="opy-kod" id="opySilmeKodu" data-kod="<?=esc($oyuncuDetay->social_id)?>">•••••••</span>
            <button type="button" class="btn btn-sm btn-opy-soft" id="opyKodGoster">Göster</button>
          <?php endif; ?>
          <?php if (IsAllowedViewModule('oyuncuSilmeKoduDegistirebilsin')): ?>
            <button type="button" class="btn btn-sm btn-warning ms-auto" id="opyKodUret">Yeni 7 haneli kod üret</button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ===== Sekmeler ===== -->
  <div class="opy-card opy-sec mt-3">
    <ul class="nav nav-tabs opy-tabs" data-bs-toggle="tabs">
      <li class="nav-item"><a href="#karakterler" class="nav-link active" data-bs-toggle="tab"><?=$svg($ikUsers)?> Karakterler <?=$rozet(count($hesaplar))?></a></li>
      <?php if (IsAllowedViewModule('oyuncuBanlayabilsin') || IsAllowedViewModule('oyuncuAcabilsin')): ?>
        <li class="nav-item"><a href="#ban" class="nav-link" data-bs-toggle="tab"><?=$svg($ikBan)?> <?=lang('Oyuncu.sayfa.banIslemleri')?></a></li>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('envanterGorebilsin') && !empty($hesaplar)): ?>
        <li class="nav-item"><a href="#depo" class="nav-link" data-bs-toggle="tab"><?=$svg($ikBox)?> Depo &amp; Nesne Market <?=$rozet($sayi('depo'))?></a></li>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin')): ?>
        <li class="nav-item"><a href="#nesneMarket" class="nav-link" data-bs-toggle="tab"><?=$svg($ikCart)?> Market Geçmişi <?=$rozet($sayi('market'))?></a></li>
      <?php endif; ?>
      <?php if (IsAllowedViewModule('oyuncuPazarKayitGorebilsin')): ?>
        <li class="nav-item"><a href="#ticaret" class="nav-link" data-bs-toggle="tab"><?=$svg($ikSwap)?> Pazar &amp; Ticaret <?=$rozet($sayi('pazar'))?></a></li>
      <?php endif; ?>
      <li class="nav-item"><a href="#banGecmisi" class="nav-link" data-bs-toggle="tab"><?=$svg($ikHist)?> Ban Geçmişi <?=$rozet($sayi('ban'))?></a></li>
      <li class="nav-item"><a href="#yanHesaplar" class="nav-link" data-bs-toggle="tab"><?=$svg($ikLink)?> Yan Hesaplar <?=$rozet($sayi('yan'))?></a></li>
    </ul>
    <div class="tab-content p-1">
      <div class="tab-pane active show" id="karakterler">
        <div class="table-responsive">
          <table class="table table-vcenter">
            <thead><tr><th><?=lang('Genel.karakter')?></th><th><?=lang('Genel.seviye')?></th><th><?=lang('Genel.tur')?></th><th>Yang</th><th>Son Oyun</th><th>IP</th></tr></thead>
            <tbody>
              <?php if ($hesaplar): foreach ($hesaplar as $value): ?>
                <tr>
                  <td>
                    <?php if (IsAllowedViewModule('karakterDetayGorebilsin')): ?><a href="<?=base_url('Oyuncu/Karakter/'.$value->id)?>" class="opy-kar-link"><?php else: ?><span class="opy-kar-link"><?php endif; ?>
                      <span class="ik"><?=OyuncuSinifIkon($value->job,18)?></span>
                      <span><?=esc($value->name)?> <small class="opy-muted">(<?=$value->id?>)</small></span>
                    <?=IsAllowedViewModule('karakterDetayGorebilsin') ? '</a>' : '</span>'?>
                  </td>
                  <td><span class="opy-pill">Lv. <?=$value->level?></span></td>
                  <td><?=KarakterTipi($value->job)?></td>
                  <td><?=number_format($value->gold,0,',','.')?></td>
                  <td><?=(((isset($cevrimiciKar) ? $cevrimiciKar : [])[(int)$value->id] ?? null) === null ? OyuncuCevrimici($value->last_play) : $cevrimiciKar[(int)$value->id]) ? '<span class="opy-pill ok">Çevrimiçi</span>' : (strpos((string)$value->last_play,'0000')===0 ? '-' : DateDMYHMS($value->last_play))?></td>
                  <td><code><?=esc($value->ip)?></code></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="6" class="opy-empty"><?=lang('Oyuncu.sayfa.karakterYok')?></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if (IsAllowedViewModule('oyuncuBanlayabilsin') || IsAllowedViewModule('oyuncuAcabilsin')): ?>
        <div class="tab-pane" id="ban">
          <div class="row">
            <div class="col-lg-6">
              <div class="mb-2"><div class="form-label"><?=lang('Oyuncu.sayfa.banSebebi')?></div><textarea name="ban_sebebi" class="form-control" rows="4"></textarea></div>
              <div class="mb-2"><div class="form-label"><?=lang('Oyuncu.sayfa.acilisSebebi')?></div><textarea name="acilis_sebebi" class="form-control" rows="4"></textarea></div>
            </div>
            <div class="col-lg-6">
              <div class="opy-row"><span><?=lang('Genel.banTarihi')?></span><span><?=$oyuncuDetay->availDt!=0 ? DateDMYHMS($oyuncuDetay->availDt) : '-'?></span></div>
              <?php if ($yasakli): ?>
                <form class="HesabiAc">
                  <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>">
                  <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
                  <div class="opy-row"><button type="submit" class="btn btn-primary w-100"><?=lang('Oyuncu.sayfa.hesabiAc')?></button></div>
                </form>
              <?php else: ?>
                <form class="HesabiBanla">
                  <div class="opy-row"><span><?=lang('Genel.banSuresi')?></span>
                    <select class="form-select" name="ban_sure" style="max-width:260px">
                      <option value=""><?=lang('Genel.seciniz')?></option>
                      <?php foreach ([[3600,1,'saat'],[10800,3,'saat'],[18000,5,'saat'],[25200,7,'saat'],[86400,1,'gun'],[259200,3,'gun'],[432000,5,'gun'],[604800,7,'gun'],[1209600,14,'gun'],[2592000,30,'gun']] as $o): ?>
                        <option value="<?=$o[0]?>"><?=$o[1]?> <?=lang('Genel.'.$o[2])?></option>
                      <?php endforeach; ?>
                      <option value="86313600"><?=lang('Genel.sinirsiz')?></option>
                    </select>
                  </div>
                  <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>">
                  <input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
                  <div class="opy-row"><button type="submit" class="btn btn-primary w-100"><?=lang('Oyuncu.sayfa.hesabiBanla')?></button></div>
                </form>
              <?php endif; ?>
              <form class="EPostaGonder">
                <input type="hidden" name="ban_sebebi" value=""><input type="hidden" name="type" value="ban">
                <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>"><input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
                <div class="opy-row"><button type="submit" class="btn btn-opy-soft w-100"><?=lang('Oyuncu.sayfa.hesabiBanMail')?></button></div>
              </form>
              <form class="EPostaGonder">
                <input type="hidden" name="acilis_sebebi" value=""><input type="hidden" name="type" value="ac">
                <input type="hidden" name="id" value="<?=$oyuncuDetay->id?>"><input type="hidden" name="<?=csrf_token()?>" value="<?=csrf_hash()?>">
                <div class="opy-row"><button type="submit" class="btn btn-opy-soft w-100"><?=lang('Oyuncu.sayfa.hesabiAcilisMail')?></button></div>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (IsAllowedViewModule('envanterGorebilsin') && !empty($hesaplar)): ?>
        <div class="tab-pane" id="depo"><div class="opy-depo" data-pid="<?=$hesaplar[0]->id?>"><div class="opy-empty">Yükleniyor...</div></div></div>
      <?php endif; ?>

      <?php if (IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin')): ?>
        <div class="tab-pane" id="nesneMarket">
          <div class="row">
            <div class="col-lg-3 pb-2 ms-lg-auto"><input type="text" class="form-control" autocomplete="off" name="nesneMarketSearch" placeholder="<?=lang('Genel.arama')?>"></div>
            <div class="table-responsive">
              <table class="table table-vcenter" data-order='[[3,"desc"]]' data-page-length='10' id="ajax-nesne-market" data-url="<?=base_url('Oyuncu/AjaxNesneMarket/'.$oyuncuDetay->id)?>">
                <thead><tr><th><?=lang('Genel.esya')?></th><th><?=lang('Genel.karakterAdi')?></th><th><?=lang('Genel.fiyat')?></th><th><?=lang('Genel.tarih')?></th></tr></thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (IsAllowedViewModule('oyuncuPazarKayitGorebilsin')): ?>
        <div class="tab-pane" id="ticaret">
          <div class="row">
            <div class="col-lg-3 pb-2 ms-lg-auto"><input type="text" class="form-control" autocomplete="off" id="ticaretAra" placeholder="Eşya adı / vnum ara"></div>
            <div class="table-responsive">
              <table class="table table-vcenter" id="ajax-ticaret" data-url="<?=base_url('Oyuncu/AjaxTicaret/hesap/'.$oyuncuDetay->id)?>">
                <thead><tr><th>Tarih</th><th>İşlem</th><th><?=lang('Genel.esya')?></th><th>Adet</th><th>Fiyat</th><th>Karşı Taraf</th></tr></thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="tab-pane" id="banGecmisi"><div class="opy-bg"><div class="opy-empty">Yükleniyor...</div></div></div>
      <div class="tab-pane" id="yanHesaplar"><div class="opy-yh"><div class="opy-empty">Yükleniyor...</div></div></div>
    </div>
  </div>
</div>
<div class="d-none" id="opyKonfig" data-account="<?=$oyuncuDetay->id?>" data-pid="<?=!empty($hesaplar) ? $hesaplar[0]->id : 0?>"></div>
<?=view('Static/Footer')?>
