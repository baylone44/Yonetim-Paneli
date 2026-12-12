<?=view('Static/Header')?>
<?php
  $meta = $meta ?? [];
  $ver = function ($rel) { return is_file(FCPATH . $rel) ? filemtime(FCPATH . $rel) : 1; };
  $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<link rel="stylesheet" href="<?=base_url('assets/css/bot.css')?>?v=<?=$ver('assets/css/bot.css')?>">

<div class="container-xl bp" id="bpRoot"
     data-list="<?=base_url('Bot/Veri')?>"
     data-maps="<?=base_url('Bot/Haritalar')?>"
     data-items="<?=base_url('Bot/Esya')?>"
     data-shop="<?=base_url('Bot/Magaza')?>"
     data-shopfind="<?=base_url('Bot/MagazaAra')?>"
     data-shopsave="<?=base_url('Bot/MagazaKaydet')?>"
     data-mobs="<?=base_url('Bot/Mob')?>"
     data-save="<?=base_url('Bot/Kaydet')?>"
     data-mode="<?=base_url('Bot/Mod')?>"
     data-toggle="<?=base_url('Bot/Durum')?>"
     data-delete="<?=base_url('Bot/Sil')?>"
     data-reload="<?=base_url('Bot/Yenile')?>"
     data-setting="<?=base_url('Bot/Anahtar')?>"
     data-flag="<?=base_url('Bot/KartAnahtar')?>"
     data-tune="<?=base_url('Bot/Ayar')?>"
     data-stats="<?=base_url('Bot/Istatistik')?>"
     data-history="<?=base_url('Bot/Gecmis')?>"
     data-backup="<?=base_url('Bot/Yedek')?>"
     data-restore="<?=base_url('Bot/YedekYukle')?>"
     data-tpl="<?=base_url('Bot/SablonListe')?>"
     data-tplsave="<?=base_url('Bot/SablonKaydet')?>"
     data-tpldel="<?=base_url('Bot/SablonSil')?>"
     data-copy="<?=base_url('Bot/Kopyala')?>"
     data-bulk="<?=base_url('Bot/Toplu')?>"
     data-chat="<?=base_url('Bot/Sohbet')?>"
     data-chatsave="<?=base_url('Bot/SohbetKaydet')?>"
     data-replies="<?=base_url('Bot/Yanitlar')?>"
     data-replysave="<?=base_url('Bot/YanitKaydet')?>"
     data-replydelete="<?=base_url('Bot/YanitSil')?>"
     data-csrf-name="<?=csrf_token()?>"
     data-csrf-hash="<?=csrf_hash()?>">

  <div class="page-header d-print-none mb-3">
    <div class="row align-items-center g-2">
      <div class="col-12 col-md">
        <div class="page-pretitle">Oyun İşlemleri</div>
        <h1 class="page-title">Bot Oyuncu</h1>
        <div class="bp-sub">Savaşan, beceri kullanan, pazar kuran ve konuşan botları sunucuyu yeniden başlatmadan yönetin.</div>
      </div>
      <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
        <span class="bp-server" id="bpServer">Sunucu sorgulanıyor…</span>
        <?php if (!empty($meta['canEdit'])): ?>
        <button type="button" class="btn btn-outline-secondary" id="bpReload" title="Core'lar bot tablosunu, anahtarları ve sohbet satırlarını yeniden okur">Tümünü yeniden yükle</button>
        <?php endif; ?>
        <?php if (!empty($meta['canAdd'])): ?>
        <button type="button" class="btn btn-primary" id="bpNew">+ Yeni bot</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?=view('partials/nasil_kullanilir', [
  'nkKey'     => 'bot',
  'nkDurum'   => 'anlik',
  'nkOzet'    => 'Oyun içi botları yeniden başlatmadan yönetin.',
  'nkAdimlar' => ['Bot listesinden ekleyin/silin veya sohbet ayarlarını düzenleyin.', 'Değişiklik **RELOAD g** ile canlı uygulanır.'],
])?>

  <div class="alert alert-danger d-none" id="bpError" role="alert"></div>
  <div class="alert alert-danger mb-3 bp-loadnote" role="note" id="bpLoadNote">
    <div class="bp-loadnote-title"><span class="bp-warn-ico" aria-hidden="true">!</span> Sunucu yükü hakkında önemli bilgi</div>
     Botlar oyun sürecinin içinde yaşayan karakterlerdir; gerçek oyuncudan çok daha hafiftir
    (bağlantı ve veritabanı kaydı yoktur) ama sistem kaynağı kullanmaz değildir. Her bot küçük bir miktar bellek ve işlemci kullanır;
    asıl yük, <b>aynı yerde çok bot</b> toplandığında yakındaki oyunculara giden hareket/saldırı paketlerinden gelir.
    Sağ üstteki <b>"döngü … ms"</b> değeri bot hesaplarının süresini gösterir; yükselirse sistem botları otomatik yavaşlatır (⚠).
    Bot sayısını artırırken bu değeri izleyin ve botları tek noktada toplamak yerine haritalara dağıtın.
  </div>


  <section class="bp-card">
    <div class="bp-head"><h3>Ana anahtarlar</h3><span class="bp-muted">Tüm botlar için geçerli, anında uygulanır</span></div>
    <div class="bp-body bp-flags" id="bpFlags"></div>
  </section>

  <section class="bp-card">
    <div class="bp-head"><h3>Davranış ince ayarı</h3><span class="bp-muted">Bırakınca kaydedilir, sunucu yeniden başlamadan uygulanır</span></div>
    <div class="bp-body bp-tunes" id="bpTunes"></div>
  </section>

  <div class="bp-tabs" role="tablist">
    <button type="button" role="tab" class="active" aria-selected="true" data-tab="bots">Botlar</button>
    <button type="button" role="tab" aria-selected="false" data-tab="chat">Sohbet Mesajları</button>
    <button type="button" role="tab" aria-selected="false" data-tab="reply">Akıllı Yanıtlar</button>
  </div>

  <div data-panel="bots">
    <div class="bp-stats">
      <div class="bp-stat bp-stat-live"><span>Oyunda</span><strong data-stat="live">—</strong></div>
      <div class="bp-stat"><span>Tanımlı bot</span><strong data-stat="total">—</strong></div>
      <div class="bp-stat bp-stat-off"><span>Kapalı</span><strong data-stat="off">—</strong></div>
      <div class="bp-stat bp-stat-warn"><span>Açık ama oyunda değil</span><strong data-stat="missing">—</strong></div>
    </div>

    <div class="bp-duo">
      <section class="bp-card">
        <div class="bp-head"><h3>Harita dağılımı</h3></div>
        <div class="bp-body" id="bpMapDist"></div>
      </section>
      <section class="bp-card">
        <div class="bp-head"><h3>Aksiyon durumu</h3></div>
        <div class="bp-body" id="bpActionDist"></div>
      </section>
    </div>

    <section class="bp-card" id="bpAlertCard">
      <div class="bp-head"><h3>Uyarılar</h3><span class="bp-muted">Ölü ya da takılmış görünen botlar (canlı)</span></div>
      <div class="bp-body" id="bpAlerts"></div>
    </section>

    <section class="bp-card" id="bpLiveCard">
      <div class="bp-head"><h3>Canlı harita</h3>
        <button type="button" class="btn btn-primary" id="bpLiveToggle" aria-expanded="false">Haritayı aç</button></div>
      <div class="bp-body d-none" id="bpLiveBody">
        <p class="bp-muted mb-2">Bu harita, oyunda şu an bulunan botların <b>gerçek konumlarını</b> gösterir. Bir haritayı seçip <b>Güncelle</b>'ye basınca her bot o anki yerinde renkli bir nokta olarak çizilir; noktanın üzerine gelince botun adı, durumu ve koordinatı görünür. Botların nerede toplandığını, bir bölgenin boş ya da kalabalık olup olmadığını ve takılı kalan botları görmek için kullanılır. Bot ekleme/düzenleme penceresindeki haritadan farklıdır: orada nokta <i>seçersiniz</i>, burada yalnızca <i>izlersiniz</i>. Harita kendiliğinden yenilenmez; güncel hali için düğmeye basın.</p>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
          <select class="form-select" id="bpLiveMapSel" aria-label="Harita seç" style="max-width:240px"></select>
          <button type="button" class="btn btn-success" id="bpLiveRefresh">Güncelle</button>
        </div>
        <div class="bp-map bp-livemap d-none" id="bpLiveMap"><img alt="Canlı harita"></div>
        <div class="bp-muted mt-2" id="bpLiveNote"></div>
      </div>
    </section>

    <?php if (!empty($meta['canEdit'])): ?>
    <div class="bp-card bp-toolbar bp-bulk">
      <strong>Toplu işlemler</strong>
      <button type="button" class="btn btn-outline-success" id="bpAllOn">Tüm botları aç</button>
      <button type="button" class="btn btn-outline-danger" id="bpAllOff">Tüm botları kapat</button>
      <span class="bp-bulk-gap"></span>
      <select class="form-select" id="bpAllMode" aria-label="Tümünün modu"><option value="">Mod seçin…</option></select>
      <button type="button" class="btn btn-outline-primary" id="bpAllModeApply">Tümünün modunu değiştir</button>
    </div>
    <?php endif; ?>

    <div class="bp-card bp-toolbar">
      <input type="search" class="form-control" id="bpSearch" placeholder="Nick, lonca veya not ara" aria-label="Bot ara">
      <select class="form-select" id="bpFilterMap" aria-label="Haritaya göre süz"><option value="">Tüm haritalar</option></select>
      <select class="form-select" id="bpFilterAction" aria-label="Aksiyona göre süz"><option value="">Tüm aksiyonlar</option></select>
      <span class="bp-muted" id="bpCount"></span>
    </div>

    <div class="bp-list" id="bpList"><div class="bp-empty">Yükleniyor…</div></div>
  </div>

  <div data-panel="chat" class="d-none">
    <section class="bp-card">
      <div class="bp-head"><h3>Sohbet mesajları</h3><span class="bp-muted" id="bpChatCount"></span></div>
      <div class="bp-body">
        <div class="bp-muted mb-2">Sunucudaki <code>bot_player_chat.txt</code> dosyası. Botlar bu satırlardan rastgele seçip yakın sohbet veya bağırma yapar. Her değişiklik yedeklenir ve açık core'lara hemen uygulanır. Oyuncunun sözüne verilen cevaplar <b>Akıllı Yanıtlar</b> sekmesindedir.</div>
        <?php if (!empty($meta['canEdit'])): ?>
        <form class="bp-chat-add" id="bpChatForm" autocomplete="off">
          <input type="text" class="form-control" id="bpChatNew" maxlength="200" placeholder="Yeni cümle yazın (en fazla 200 karakter)" aria-label="Yeni sohbet cümlesi">
          <button type="submit" class="btn btn-primary">Ekle</button>
        </form>
        <?php endif; ?>
        <div class="bp-chat-tools">
          <input type="search" class="form-control" id="bpChatSearch" placeholder="Mesajlarda ara" aria-label="Mesajlarda ara">
          <button type="button" class="btn btn-outline-secondary" id="bpChatRefresh">Yenile</button>
        </div>
        <div class="bp-chat-list" id="bpChatList"></div>
      </div>
    </section>
  </div>

  <div data-panel="reply" class="d-none">
    <section class="bp-card">
      <div class="bp-head">
        <h3>Akıllı yanıtlar</h3>
        <?php if (!empty($meta['canEdit'])): ?>
        <button type="button" class="btn btn-primary btn-sm" id="bpReplyNew">+ Yeni kural</button>
        <?php endif; ?>
      </div>
      <div class="bp-body">
        <div class="bp-muted mb-2">Yakındaki (yaklaşık 20 m) bir oyuncu yazdığı mesajda soldaki sözlerden birini kullanırsa, en yakın bot 2-3 saniye sonra sağdaki cümlelerden rastgele biriyle cevap verir. Büyük/küçük harf, noktalama ve Türkçe harf farkı önemsizdir. 12 kelimeden uzun mesajlara karışılmaz. “Sohbet ve akıllı yanıt” anahtarı kapalıysa cevap verilmez.</div>
        <div class="bp-reply-list" id="bpReplyList"></div>
      </div>
    </section>
  </div>

  <!-- düzenleyici -->
  <div class="bp-drawer d-none" id="bpDrawer" role="dialog" aria-modal="true" aria-labelledby="bpDrawerTitle">
    <form class="bp-sheet" id="bpForm" autocomplete="off" novalidate>
      <div class="bp-head">
        <h3 id="bpDrawerTitle">Yeni bot</h3>
        <button type="button" class="btn-close" data-close aria-label="Kapat"></button>
      </div>
      <div class="bp-scroll">
        <input type="hidden" name="id" value="0">

        <div class="bp-tplbar d-flex flex-wrap gap-2 align-items-center mb-2">
          <select class="form-select form-select-sm" id="bpTplSel" style="max-width:220px" aria-label="Şablon"><option value="">Şablondan başla…</option></select>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="bpTplApply">Uygula</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="bpTplSave">Şablon olarak kaydet</button>
        </div>
        <div class="bp-title"><b>1</b> Kimlik</div>
        <div class="row g-2">
          <label class="col-8"><span class="bp-label">Nick</span><input type="text" class="form-control" name="name" maxlength="24" required></label>
          <label class="col-4"><span class="bp-label">Seviye</span><input type="number" class="form-control" name="level" min="1" max="120" value="75"></label>
        </div>
        <span class="bp-label">Sınıf</span><div class="bp-seg" data-seg="job"></div>
        <span class="bp-label">Cinsiyet</span><div class="bp-seg" data-seg="sex"></div>
        <span class="bp-label">Bayrak</span><div class="bp-seg" data-seg="empire"></div>
        <div class="row g-2">
          <label class="col-6"><span class="bp-label">Derece unvanı</span><select class="form-select" id="bpAlignPreset"></select></label>
          <label class="col-6"><span class="bp-label">Derece puanı (-20000 … 20000)</span><input type="number" class="form-control" name="alignment" min="-20000" max="20000" value="0"></label>
          <label class="col-12"><span class="bp-label">Lonca / etiket (karakter üstünde, en çok 12 karakter)</span><input type="text" class="form-control" name="guild_tag" maxlength="12" placeholder="Boş = etiketsiz"></label>
        </div>

        <div class="bp-title"><b>2</b> Görünüm</div>
        <div class="bp-slots" id="bpSlots"></div>
        <label class="form-check form-switch mt-2"><input type="checkbox" class="form-check-input" name="acce_glow" checked><span class="form-check-label">Kuşak parlaması (emiş %19+)</span></label>
        <div class="bp-muted">Silah ve zırh parlaması eşyanın artı seviyesinden gelir; +7, +8 veya +9 seçin.</div>
        <div class="bp-picker d-none" id="bpPicker">
          <div class="bp-picker-head">
            <strong id="bpPickerTitle"></strong>
            <input type="search" class="form-control form-control-sm" id="bpPickerQ" placeholder="Ad veya vnum">
            <label class="form-check mb-0" id="bpPlus9Box"><input type="checkbox" class="form-check-input" id="bpPlus9" checked><span class="form-check-label">Yalnız +9</span></label>
            <button type="button" class="btn-close" id="bpPickerClose" aria-label="Seçiciyi kapat"></button>
          </div>
          <div class="bp-picker-list" id="bpPickerList"></div>
        </div>

        <div class="bp-title"><b>3</b> Binek ve pet</div>
        <div class="bp-mobrow">
          <label><span class="bp-label">Binek vnum (0 = yok)</span><input type="number" class="form-control" name="mount_vnum" min="0" value="0"></label>
          <button type="button" class="btn btn-outline-secondary" data-mob="mount">Listeden seç</button>
          <span class="bp-muted" data-mobname="mount"></span>
        </div>
        <div class="bp-mobrow">
          <label><span class="bp-label">Pet vnum (0 = yok)</span><input type="number" class="form-control" name="pet_vnum" min="0" value="0"></label>
          <button type="button" class="btn btn-outline-secondary" data-mob="pet">Listeden seç</button>
          <span class="bp-muted" data-mobname="pet"></span>
        </div>
        <div class="bp-picker d-none" id="bpMobPicker">
          <div class="bp-picker-head">
            <strong id="bpMobTitle"></strong>
            <input type="search" class="form-control form-control-sm" id="bpMobQ" placeholder="Ad veya vnum">
            <button type="button" class="btn-close" id="bpMobClose" aria-label="Seçiciyi kapat"></button>
          </div>
          <div class="bp-picker-list" id="bpMobList"></div>
        </div>

        <div class="bp-title"><b>4</b> Konum</div>
        <div class="row g-2">
          <label class="col-8"><span class="bp-label">Harita</span><select class="form-select" name="map_index"></select></label>
          <label class="col-4"><span class="bp-label">Kanal</span><select class="form-select" name="channel"><option>1</option><option>2</option><option>3</option><option>4</option><option value="99">99</option></select></label>
        </div>
        <div class="bp-muted" id="bpMapNote"></div>
        <div class="bp-routebar d-flex flex-wrap gap-2 align-items-center mt-2" id="bpRouteBar">
          <button type="button" class="btn btn-sm btn-outline-primary" id="bpRouteDraw">Rota çiz</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="bpRouteUndo">Son noktayı sil</button>
          <button type="button" class="btn btn-sm btn-outline-danger" id="bpRouteClear">Rotayı temizle</button>
          <span class="bp-muted" id="bpRouteNote"></span>
        </div>
        <input type="hidden" name="route" value="">
        <div class="bp-map d-none" id="bpMap"><img alt="Harita görseli"><svg class="bp-routesvg" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"></svg><i class="bp-plaza d-none"></i><i class="bp-radius d-none"></i><i class="bp-radius-core d-none"></i><i class="bp-pin d-none"></i></div>
        <div class="row g-2 align-items-end">
          <label class="col-4"><span class="bp-label">X</span><input type="number" class="form-control" name="x" min="0" value="0"></label>
          <label class="col-4"><span class="bp-label">Y</span><input type="number" class="form-control" name="y" min="0" value="0"></label>
          <div class="col-4"><button type="button" class="btn btn-outline-secondary w-100" id="bpTown">Köy noktası</button></div>
        </div>

        <div class="bp-title"><b>5</b> Davranış</div>
        <div class="bp-seg bp-seg-wrap" data-seg="action"></div>
        <div class="bp-muted" id="bpActionHint"></div>
        <div class="bp-shop d-none" id="bpShopBox">
          <label class="d-block"><span class="bp-label">Pazar başlığı (en çok 32 karakter)</span><input type="text" class="form-control" name="shop_title" maxlength="32" placeholder="Örn. Ucuz taşlar burada"></label>
          <div class="bp-shopitems mt-3" id="bpShopItems">
            <div class="alert alert-danger bp-loadnote mb-2" role="note">
              <div class="bp-loadnote-title"><span class="bp-warn-ico" aria-hidden="true">!</span> Pazar ve sunucu yükü</div>
              Pazar botu neredeyse yük oluşturmaz. Yalnızca oyuncu listeyi açınca, tıklayınca veya satın alınca küçük bir sorgu gider (alışta kayıt da yazılır). <b>Onlarca pazar botu</b> açmayın.<br>Örnek: 100 oyunculu, 4 GB RAM'li bir sunucuda <b>5–10 pazar botu</b> uygundur (en fazla 15–20). 5 ile başlayın, oyun yoğunken sunucu yükünü izleyin, rahatsa artırın.<br><b>Unutmayın:</b> botlar da oyuncu gibi yük bindirir. 4 GB RAM'li bir sunucu tahminen 150–300 eşzamanlı kişi kaldırır; oyuncu + bot toplamı bunu aşmamalı. RAM'in yanında asıl sınır işlemcidir: <code>top</code> ile bir çekirdek sürekli %100 olursa veya boş RAM 500 MB'nin altına inerse bot sayısını azaltın.
            </div>
            <span class="bp-label">Satılık eşyalar</span>
            <div class="bp-muted" id="bpShopItemsNote"></div>
            <div id="bpShopRows"></div>
            <div class="bp-shopadd">
              <input type="text" class="form-control form-control-sm" id="bpShopQ" autocomplete="off" placeholder="Eşya adı veya vnum ara, sonra listeden seç">
              <div class="bp-shoplist d-none" id="bpShopList"></div>
            </div>
            <button type="button" class="btn btn-success btn-sm mt-2" id="bpShopSave">Eşyaları kaydet</button>
            <small class="bp-muted d-block mt-1">Oyuncu bota tıklayınca oyundaki offline shop penceresi açılır. Fiyat yang, adet tek alışta verilen miktar, stok kaç kez satın alınabileceği. Yang oyundan silinir; stok bitince eşya listeden kalkar. Kayıt anında oyunda geçerli olur (yenileme gerekmez).</small>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="bpPlazaBtn">Köy meydanına yerleştir</button>
            <span class="bp-muted" id="bpShopNote"></span>
          </div>
        </div>
        <div class="row g-2">
          <label class="col-6"><span class="bp-label">Yarıçap (koordinat)</span><input type="number" class="form-control" name="radius" min="5" max="300" value="30"></label>
          <label class="col-6"><span class="bp-label">Hedef vnum (0 = hepsi)</span><input type="number" class="form-control" name="action_target" min="0" value="0"></label>
          <div class="col-12 bp-muted" id="bpRadiusNote"></div>
          <label class="col-6"><span class="bp-label">Sohbet</span><select class="form-select" name="chat_mode"><option value="0">Konuşmasın</option><option value="1">Bağırma</option><option value="2">Yakın sohbet</option><option value="3">İkisi de</option></select></label>
          <label class="col-6"><span class="bp-label">Sohbet aralığı (sn)</span><input type="number" class="form-control" name="chat_sec" min="30" max="3600" value="120"></label>
          <div class="col-12"><span class="bp-label">Çalışma saatleri</span>
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <select class="form-select" name="sched_on" style="max-width:150px"><option value="0">Her zaman açık</option><option value="1">Saat sınırlı</option></select>
              <input type="time" class="form-control" name="sched_from" value="09:00" style="max-width:120px" aria-label="Başlangıç">
              <span>–</span>
              <input type="time" class="form-control" name="sched_to" value="23:00" style="max-width:120px" aria-label="Bitiş">
              <select class="form-select" name="sched_days" style="max-width:160px"><option value="127">Her gün</option><option value="62">Hafta içi</option><option value="65">Hafta sonu</option></select>
            </div>
            <small class="bp-muted">Saat sınırlıysa bot yalnızca bu aralıkta (sunucu saati) oyunda görünür; dışında çıkar. Gece yarısını aşan aralık (örn. 20:00–02:00) desteklenir.</small>
          </div>
          <div class="col-12"><span class="bp-label">Günlük akış (isteğe bağlı)</span>
            <div id="bpFlowRows"></div>
            <button type="button" class="btn btn-success mt-2" id="bpFlowAdd">+ Saat ekle</button>
            <input type="hidden" name="flow" value="">
            <small class="bp-muted d-block">Her satır, o saatten itibaren botun hangi modda olacağını belirler (örn. 09:00 Metin kes, 13:00 Serbest dolaş, 20:00 Sohbet et). Saatler sunucu saatidir; son satır ertesi güne kadar sürer. Boş bırakırsanız bot hep seçili modda çalışır. Pazar kurma akışa eklenemez.</small>
          </div>
          <label class="col-12"><span class="bp-label">Test botu</span>
            <select class="form-select" name="test_min" style="max-width:260px"><option value="0">Kalıcı bot</option><option value="10">Test: 10 dk sonra silinsin</option><option value="30">Test: 30 dk sonra silinsin</option><option value="60">Test: 60 dk sonra silinsin</option><option value="-1">Mevcut süreyi koru</option></select>
            <small class="bp-muted">Test botu, davranışı denemek içindir: süre dolunca sunucu botu kendiliğinden siler.</small>
          </label>
          <label class="col-12"><span class="bp-label">Bot grubu</span>
            <select class="form-select" name="grp" style="max-width:200px"><option value="0">Grupsuz</option><option value="1">Grup 1</option><option value="2">Grup 2</option><option value="3">Grup 3</option><option value="4">Grup 4</option><option value="5">Grup 5</option><option value="6">Grup 6</option><option value="7">Grup 7</option><option value="8">Grup 8</option><option value="9">Grup 9</option></select>
            <small class="bp-muted">Aynı gruptaki "Serbest dolaş" botları aynı haritada birlikte gezer (en küçük numaralı bot lider); yakındayken birbirleriyle kısa sohbet ederler.</small>
          </label>
          <label class="col-12"><span class="bp-label">Kişilik</span><select class="form-select" name="personality" id="bpPersona"></select><small class="bp-muted" id="bpPersonaHint"></small></label>
        </div>

        <div class="bp-title"><b>6</b> Savaş</div>
        <label class="d-block"><span class="bp-label">Azami can (Max HP)</span><input type="number" class="form-control" name="max_hp" min="100" max="2000000" step="100" value="5000"></label>
        <span class="bp-label">Beceri grubu</span><div class="bp-seg" data-seg="skill_group"></div>
        <span class="bp-label">Beceri kademesi</span><div class="bp-seg" data-seg="skill_grade"></div>
        <div class="bp-muted" id="bpSkillNote"></div>

        <div class="bp-title"><b>7</b> Bu botta açık özellikler</div>
        <div class="bp-checks" id="bpFeatureChecks"></div>
        <label class="d-block"><span class="bp-label">Not (yalnız panelde)</span><input type="text" class="form-control" name="note" maxlength="64"></label>
        <label class="form-check form-switch mt-3"><input type="checkbox" class="form-check-input" name="enabled" checked><span class="form-check-label">Bot açık</span></label>
      </div>
      <div class="bp-foot">
        <span class="bp-muted" id="bpFormNote"></span>
        <button type="button" class="btn btn-link" data-close>Vazgeç</button>
        <button type="submit" class="btn btn-primary" id="bpSave">Kaydet ve oyuna uygula</button>
      </div>
    </form>
  </div>
</div>

<script type="application/json" id="bpMeta"><?=json_encode($meta, $jsonFlags)?></script>
<script>window.addEventListener('DOMContentLoaded', function () {
  var s = document.createElement('script');
  s.src = '<?=base_url('assets/js/bot.js')?>?v=<?=$ver('assets/js/bot.js')?>';
  document.body.appendChild(s);
});</script>
<?=view('Static/Footer')?>
