<?php
namespace App\Models;

/**
 * Oyundaki mevcut event flag'leri reboot atmadan ac / kapat.
 *
 * Yazma : game core admin soketi "EVENT <flag> <deger>" -> db sunucusu -> tum core'lar.
 * Okuma : player.quest (dwPID=0). Bu tabloyu yalnizca db sunucusu yazar; panel dogrudan
 *         yazmaz, boylece "dogrulandi" bilgisi komutun gercekten islendigini gosterir.
 */
class SistemKontrol_model
{
  /**
   * type:
   *   kapatma : bayrak 1 ise sistem KAPALI (oyun kodu "== 1" kontrol ediyor)
   *   acma    : bayrak 0 ise sistem KAPALI, 1 ise ACIK
   */
  public function Groups(): array
  {
    return [
      'sistem' => [
        'title' => 'Sistemler',
        'items' => [
          'ruhoku_disable'         => ['kapatma', 'Hizli Ruh Tasi Okuma', ''],
          'lonca_liderler_disable' => ['kapatma', 'Aktif Lonca Liderleri Penceresi', ''],
          'chat_shout_disable'     => ['kapatma', 'Dusuk Seviye Bagirma', 'Kapaliyken yalnizca dusuk seviyeli oyuncular bagiramaz.'],
          'render_target_disable'  => ['kapatma', 'Render Target (Item Onizleme)', 'Esyanin uzerine gelince cikan 3D model onizleme kutusu. Kapaliyken oyunda aninda gizlenir (rebootsuz).'],
          'sm_antiexp'             => ['kapatma', 'Anti-EXP (EXP Kilidi Butonu)', 'Gorev cubugunda EXP kuresinin sagindaki Tecrube Yuzugu butonu. Kapaliyken buton oyunda aninda gizlenir (rebootsuz) ve EXP kilidi devre disi kalir; acikken oyuncu butonla EXP kazanimini acip kapatabilir.'],
          'costume_hide_disable'   => ['kapatma', 'Kostum Gizleme', 'Kostum penceresindeki Gizle dugmeleri. Kapaliyken dugmeler aninda kalkar ve gizlenmis kostumler herkese tekrar gorunur.'],
        ],
      ],
      'yanmenu' => [
        'title' => 'Hızlı Menü (Envanter Yanı Buton / F5)',
        'items' => [
          'sm_all'       => ['kapatma', 'Hızlı Menü (Tümü)', 'Ana anahtar: kapaliyken Hızlı Menü butonu ve F5 kısayolu devre dışı kalır, tüm kutular gizlenir.'],
          'sm_depo'      => ['kapatma', 'Depo', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_efsun'     => ['kapatma', 'Efsun Botu', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'market_block' => ['kapatma', 'NPC (Uzaktan Market)', 'Hem Hızlı Menü kutusu gizlenir hem komutla market acma kapanir. Pazar sistemini etkilemez.'],
          'sm_guvenlik'  => ['kapatma', 'Guvenlik', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_biyolog'   => ['kapatma', 'Biyolog', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'stonesell'    => ['kapatma', 'Tas Sat', 'Hem Hızlı Menü kutusu gizlenir hem uzaktan tas satisi kapanir.'],
          'sm_zindan'    => ['kapatma', 'Zindan Takip', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_kenv'      => ['kapatma', 'K Envanter (Ozel Envanter)', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_poly'      => ['kapatma', 'Donusum Kaldir', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_bpass'     => ['kapatma', 'Battle Pass', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_toplu'     => ['kapatma', 'Toplu Islem (Esya Sil)', 'Hızlı Menü kutusu gizlenir, kalanlar boşluksuz yeniden dizilir.'],
          'sm_otoav'     => ['kapatma', 'Otomatik Av (Auto Hunt)', 'Hızlı Menü kutusu gizlenir; acik olan otomatik av durdurulur.'],
          'sm_otobagir'  => ['kapatma', 'Otomatik Bagirma', 'Hızlı Menü kutusu gizlenir; acik olan otomatik bagirma durdurulur.'],
          'sm_wiki'      => ['kapatma', 'Wiki (Ansiklopedi)', 'Hızlı Menü kutusu gizlenir ve acik olan wiki penceresi kapanir. F10 kisayolu da calismaz.'],
          'sm_balik'     => ['kapatma', 'Oyun İçi Balık Botu', 'Hızlı Menü Balık Botu kutusu gizlenir; açık olan bot anında durdurulur ve pencere kapanır (rebootsuz).'],
        ],
      ],
      'oyunici' => [
        'title' => 'Oyun Ici Sistemler (Minimap Yani Butonlari)',
        'items' => [
          'enable_opportunity' => ['acma', 'Firsati Yakala', 'Minimap yanindaki Firsati Yakala butonu. Kapaliyken buton aninda gizlenir (rebootsuz), acik pencere kapanir.'],
          'deal_or_no_deal'    => ['acma', 'Var misin Yok musun? (24 Kutulu Oyun)', 'Minimap yanindaki Var misin Yok musun butonu. Kapaliyken buton aninda gizlenir ve yeni oyun baslatilamaz.'],
          'whell_event'        => ['acma', 'Oyun Ici Cark (Wheel of Destiny)', 'Minimap yanindaki Cark butonu (Bronz / Gumus / Altin / Zumrut). Kapaliyken buton aninda gizlenir.'],
        ],
      ],
      'zindan' => [
        'title' => 'Zindan Girisleri',
        'items' => [
          'barones_open'  => ['acma', 'Orumcek Barones', ''],
          'ejder_open'    => ['acma', 'Ejderha Odasi', ''],
          'catacomb_open' => ['acma', 'Seytan Katakombu', ''],
          'nemere_open'   => ['acma', 'Nemere Gozetleme Kulesi', ''],
          'razador_open'  => ['acma', 'Razador (Kirmizi Ejderha Kalesi)', ''],
          'meley_open'    => ['acma', "Meley'in Ini", ''],
          'hidra_open'    => ['acma', 'Hydra Gemi Savunmasi', ''],
          'jotun_open'    => ['acma', 'Jotun Tapinagi', ''],
          'orc_maze_open' => ['acma', 'Ork Labirenti', 'Oyun ici GM menusunde bu bayrak yok.'],
        ],
      ],
      'etkinlik' => [
        'title' => 'Etkinlikler',
        'items' => [
          'drop_moon'   => ['acma', 'Ay Isigi Define Sandigi', ''],
          'drop_futbol' => ['acma', 'Futbol Topu', ''],
          'cards_event' => ['acma', 'Okey Kart', 'Kart simgesi oyuncuya tekrar giriste yansir.'],
          'xmas_sock'   => ['acma', 'Yilbasi Corabi Dususu', ''],
          'fishevent'   => ['acma', 'Balik Etkinligi', ''],
          'c_e'         => ['acma', 'Imparatorluk Degistirme NPC', ''],
          'boss_iade'   => ['acma', 'Zindan Boss Ek Odulu', ''],
        ],
      ],
    ];
  }

  /** @return array{type:string,label:string,note:string}|null */
  public function Find(string $flag)
  {
    foreach ($this->Groups() as $group) {
      if (isset($group['items'][$flag])) {
        list($type, $label, $note) = $group['items'][$flag];
        return ['type' => $type, 'label' => $label, 'note' => $note];
      }
    }
    return null;
  }

  public function IsOpen(string $type, int $value): bool
  {
    return $type === 'kapatma' ? $value !== 1 : $value !== 0;
  }

  public function ValueFor(string $type, bool $open): int
  {
    if ($type === 'kapatma') {
      return $open ? 0 : 1;
    }
    return $open ? 1 : 0;
  }

  /** @return array<string,int> kayitli bayraklar; kaydi olmayan bayrak oyunda 0 sayilir */
  public function ReadValues($db): array
  {
    $names = [];
    foreach ($this->Groups() as $group) {
      $names = array_merge($names, array_keys($group['items']));
    }
    $query = $db->table('quest')
      ->select('szName, lValue')
      ->where('dwPID', 0)
      ->whereIn('szName', $names)
      ->get();
    if ($query === false) {
      throw new \RuntimeException('quest tablosu okunamadi');
    }
    $out = array_fill_keys($names, 0);
    foreach ($query->getResultArray() as $row) {
      $out[$row['szName']] = (int) $row['lValue'];
    }
    return $out;
  }

  /** @return array<string,array{value:int,open:bool}> */
  public function State($db): array
  {
    $values = $this->ReadValues($db);
    $out = [];
    foreach ($values as $flag => $value) {
      $item = $this->Find($flag);
      $out[$flag] = ['value' => $value, 'open' => $this->IsOpen($item['type'], $value)];
    }
    return $out;
  }

  /**
   * @return array{ok:bool,confirmed:bool,msg:string}
   */
  public function SetSystem($db, string $flag, bool $open): array
  {
    $item = $this->Find($flag);
    if (!$item) {
      return ['ok' => false, 'confirmed' => false, 'msg' => 'Bilinmeyen sistem'];
    }
    $value = $this->ValueFor($item['type'], $open);
    $send = $this->SendEventFlag($flag, $value);
    if (!$send['ok']) {
      return ['ok' => false, 'confirmed' => false, 'msg' => 'Sunucuya gonderilemedi: ' . $send['detail']];
    }

    $label = $item['label'] . ($open ? ' acildi' : ' kapatildi');
    // db sunucusu kaydi asenkron yazar; en fazla ~3 sn bekle.
    for ($i = 0; $i < 12; $i++) {
      $values = $this->ReadValues($db);
      if ($values[$flag] === $value) {
        return ['ok' => true, 'confirmed' => true, 'msg' => $label . ' (dogrulandi)'];
      }
      usleep(250000);
    }
    return [
      'ok' => true,
      'confirmed' => false,
      'msg' => $item['label'] . ': komut core tarafindan alindi ancak veritabaninda dogrulanamadi. db sunucusunu kontrol edin.',
    ];
  }

  /**
   * Tek core'a gondermek yeterli: db sunucusu bayragi tum core'lara dagitir.
   * Ilk yanit veren porttan sonra durur.
   *
   * @return array{ok:bool,detail:string}
   */
  public function SendEventFlag(string $flag, int $value): array
  {
    // Merkezi OyunKomut: 8080 HTTP tuneli (TunnelConnect) + guncel acik kanallar
    return (new \App\Libraries\OyunKomut())->EventFlag($flag, $value);
  }
}
