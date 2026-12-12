<?php
namespace App\Libraries;

/**
 * Esya Yonetimi yardimcilari: Turkce etiket haritalari, filtre gruplari, bekleyen
 * degisiklik (panel_item_dirty) ve sunucu esleme (freebsd_control_api /proto_apply).
 *
 * Oyun sunucusu TXT_STARTUP=1 ile item_proto.txt / item_names.txt'den okur; panel MySQL'e yazar,
 * "Sunucuya Gonder" bekleyen degisiklikleri txt'ye isler ve RELOAD p gonderir.
 */
class EsyaPro
{
  /** DB'de bulunan, txt'ye de yazilan alanlar (diff icin) */
  const TXT_FIELDS = [
    'type','subtype','antiflag','flag','wearflag','gold','shop_buy_price','refined_vnum','refine_set','magic_pct',
    'limittype0','limitvalue0','limittype1','limitvalue1',
    'applytype0','applyvalue0','applytype1','applyvalue1','applytype2','applyvalue2',
    'value0','value1','value2','value3','value4','value5','specular','socket_pct','addon_type',
  ];
  /** Yalniz DB'de duran (txt'de karsiligi olmayan) alanlar */
  const DB_ONLY_FIELDS = ['weight','socket0','socket1','socket2','socket3','socket4','socket5'];

  public static function types(): array
  {
    return [
      0 => 'Yok', 1 => 'Silah', 2 => 'Zırh', 3 => 'Kullanım', 4 => 'Otomatik Kullanım', 5 => 'Materyal',
      6 => 'Özel', 7 => 'Alet', 8 => 'Piyango', 9 => 'Yang', 10 => 'Metin Taşı', 11 => 'Sandık (Container)',
      12 => 'Balık', 13 => 'Olta', 14 => 'Kaynak', 15 => 'Kamp Ateşi', 16 => 'Unique / Özel', 17 => 'Beceri Kitabı',
      18 => 'Görev Eşyası', 19 => 'Dönüştürme', 20 => 'Hazine Sandığı', 21 => 'Hazine Anahtarı', 22 => 'Beceri Unutma',
      23 => 'Hediye Kutusu', 24 => 'Kazma', 25 => 'Saç', 26 => 'Totem', 27 => 'Karışım (Blend)', 28 => 'Kostüm',
      29 => 'Ejderha Ruhu', 30 => 'Özel Ejderha Ruhu', 31 => 'Çıkarma', 32 => 'İkincil Para', 33 => 'Yüzük', 34 => 'Kemer',
    ];
  }

  /** type => [subtype id => Turkce etiket] ; kodla ayni sirada (ProtoReader.cpp) */
  public static function subtypes(): array
  {
    return [
      1  => ['Kılıç','Hançer','Yay','Çift El Kılıç','Çan','Yelpaze','Ok','Binek Mızrağı','Pençe','Sınırsız Ok'],
      2  => ['Gövde','Kask','Kalkan','Bilezik','Ayakkabı','Kolye','Küpe','Element','Eldiven','Zırh (Sayaç)'],
      3  => ['İksir','Tılsım','Güçlendirme','Hareket','Hazine Kutusu','Yang Çantası','Yem','Yetenek Artırma','Etki (Affect)','Taş Oluştur',
             'Özel','İksir (Gecikmesiz)','Temizle','Görünmezlik','Sökme','Kova','İksir (Devam)','Soket Temizle',
             'Bonus Değiştir','Bonus Ekle','Aksesuar Soketi Aç','Aksesuara Taş Koy',
             'Bonus Ekle 2','Tarif','Bonus Değiştir 2','Bağla','Bağı Çöz','Süre Şarjı (%)','Süre Şarjı (Sabit)','Kemer Soketine Koy','Yüzük Soketine Koy','Kostüm Büyüsü',
             'Kostüm Dönüşümü','Element Bonus Değiştir','Element Bonus Ekle','Pet','Binek Bonus Değiştir','Binek Bonus Ekle'],
      4  => ['İksir','Yetenek Artırma','Bomba','Yang','Yang Çantası','Hazine Kutusu'],
      5  => ['Deri','Kan','Kök','İğne','Mücevher','Ruh Taşı İyileştirme (Normal)','Ruh Taşı İyileştirme (Kutsal)','Ruh Taşı İyileştirme (Efsanevi)'],
      6  => ['Harita','Anahtar','Belge','Ruh'],
      7  => ['Olta'],
      8  => ['Bilet','Anlık Bilet'],
      10 => ['Normal','Altın'],
      12 => ['Canlı','Ölü'],
      14 => ['Balık Kılçığı','Su Taşı Parçası','Su Taşı','Kan İncisi','Mavi İnci','Beyaz İnci','Kova','Kristal','Mücevher','Taş','Metin','Maden'],
      16 => ['Yok','Kitap','Özel Binek','Unique 3','Unique 4','Unique 5','Unique 6','Unique 7','Unique 8','Unique 9','Özel Kullanım',
             'Unique 11','Unique 12','Unique 13','Unique 14','Unique 15','Unique 16','Unique 17','Unique 18','Unique 19','Unique 20',
             'Unique 21','Unique 22','Unique 23','Unique 24','Unique 25','Unique 26','Unique 27','Unique 28','Unique 29','Unique 30',
             'Unique 31','Unique 32','Unique 33','Unique 34','Pet'],
      28 => ['Kostüm Gövde','Kostüm Saç','Kuşak (Sash)','Kostüm Silah','Binek Kostümü'],
      29 => ['Slot 1','Slot 2','Slot 3','Slot 4','Slot 5','Slot 6'],
      30 => ['Slot 1','Slot 2','Slot 3','Slot 4','Slot 5','Slot 6'],
      31 => ['Ejderha Ruhu Çıkar','Ejderha Kalbi Çıkar'],
    ];
  }

  /** wearflag bit sirasi (ProtoReader.cpp arWearrFlag) */
  public static function wearBits(): array
  {
    return [
      0 => 'Gövde', 1 => 'Kask', 2 => 'Ayakkabı', 3 => 'Bilezik', 4 => 'Silah', 5 => 'Kolye', 6 => 'Küpe', 7 => 'Kalkan',
      8 => 'Unique Slot', 9 => 'Ok', 10 => 'Saç', 11 => 'Element', 12 => 'Eldiven', 13 => 'Yetenek (Ability)',
      14 => 'Kostüm Gövde', 15 => 'Kostüm Saç', 16 => 'Kuşak (Sash)', 17 => 'Kostüm Silah', 18 => 'Kostüm Binek',
      19 => 'Yüzük 1', 20 => 'Yüzük 2', 21 => 'Kemer',
    ];
  }

  /** antiflag bit sirasi (arAntiFlag) -> [etiket, ana grup mu] */
  public static function antiBits(): array
  {
    return [
      0 => ['Kadın Giyemez', 0], 1 => ['Erkek Giyemez', 0], 2 => ['Savaşçı Giyemez', 1], 3 => ['Ninja Giyemez', 1],
      4 => ['Sura Giyemez', 1], 5 => ['Şaman Giyemez', 1], 6 => ['Alınamaz', 0], 7 => ['Yere Atılmaz', 1], 8 => ['Satılamaz (NPC)', 0],
      9 => ['Shinsoo Kullanamaz', 0], 10 => ['Chunjo Kullanamaz', 0], 11 => ['Jinno Kullanamaz', 0], 12 => ['Kaydedilemez', 0],
      13 => ['Ticaret Yok', 1], 14 => ['PK\'da Düşmez Engeli', 0], 15 => ['İstiflenemez', 1], 16 => ['Pazar Yok', 1],
      17 => ['Depolanamaz', 1], 18 => ['Lycan Giyemez', 0], 19 => ['Taşlıyken Satılamaz', 0],
    ];
  }

  /** flag sutunu bit sirasi (arFlag) */
  public static function flagBits(): array
  {
    return [
      0 => 'Basılabilir (Tunable)', 1 => 'Kaydedilir', 2 => 'İstiflenebilir', 3 => '1 Yang Başına Adet', 4 => 'Yavaş Sorgu',
      5 => 'Unique', 6 => 'Adet Yap', 7 => 'Çıkarılamaz', 8 => 'Kullanırken Onay', 9 => 'Görevle Kullanılır',
      10 => 'Görevle Çoklu Kullanım', 11 => 'Görev Verir', 12 => 'Görev Eşyası', 13 => 'Log', 14 => 'İstiflenebilir (2)',
      15 => 'Yavaş Sorgu (2)', 16 => 'Rafine Edilebilir', 17 => 'Çıkarılamaz (2)', 18 => 'Uygulanabilir',
    ];
  }

  public static function limitTypes(): array
  {
    return [0 => 'Yok', 1 => 'Seviye', 2 => 'STR', 3 => 'DEX', 4 => 'INT', 5 => 'CON', 6 => 'PC Bang', 7 => 'Gerçek Süre',
            8 => 'Süre (İlk Kullanımdan)', 9 => 'Süre (Takılıyken)'];
  }

  public static function addonTypes(): array
  {
    return [0 => 'Yok (0)', -1 => 'Efsun eklenemez (-1)'];
  }

  /** applytype etiketleri: bilinenler Turkce, digerleri kodun okunur hali */
  public static function applyTypes(): array
  {
    $codes = ['NONE','MAX_HP','MAX_SP','CON','INT','STR','DEX','ATT_SPEED','MOV_SPEED','CAST_SPEED','HP_REGEN','SP_REGEN','POISON_PCT',
      'STUN_PCT','SLOW_PCT','CRITICAL_PCT','PENETRATE_PCT','ATTBONUS_HUMAN','ATTBONUS_ANIMAL','ATTBONUS_ORC','ATTBONUS_MILGYO',
      'ATTBONUS_UNDEAD','ATTBONUS_DEVIL','STEAL_HP','STEAL_SP','MANA_BURN_PCT','DAMAGE_SP_RECOVER','BLOCK','DODGE','RESIST_SWORD',
      'RESIST_TWOHAND','RESIST_DAGGER','RESIST_BELL','RESIST_FAN','RESIST_BOW','RESIST_FIRE','RESIST_ELEC','RESIST_MAGIC','RESIST_WIND',
      'REFLECT_MELEE','REFLECT_CURSE','POISON_REDUCE','KILL_SP_RECOVER','EXP_DOUBLE_BONUS','GOLD_DOUBLE_BONUS','ITEM_DROP_BONUS',
      'POTION_BONUS','KILL_HP_RECOVER','IMMUNE_STUN','IMMUNE_SLOW','IMMUNE_FALL','SKILL','BOW_DISTANCE','ATT_GRADE_BONUS','DEF_GRADE_BONUS',
      'MAGIC_ATT_GRADE','MAGIC_DEF_GRADE','CURSE_PCT','MAX_STAMINA','ATTBONUS_WARRIOR','ATTBONUS_ASSASSIN','ATTBONUS_SURA','ATTBONUS_SHAMAN',
      'ATTBONUS_MONSTER','MALL_ATTBONUS','MALL_DEFBONUS','MALL_EXPBONUS','MALL_ITEMBONUS','MALL_GOLDBONUS','MAX_HP_PCT','MAX_SP_PCT',
      'SKILL_DAMAGE_BONUS','NORMAL_HIT_DAMAGE_BONUS','SKILL_DEFEND_BONUS','NORMAL_HIT_DEFEND_BONUS','PC_BANG_EXP_BONUS','PC_BANG_DROP_BONUS',
      'EXTRACT_HP_PCT','RESIST_WARRIOR','RESIST_ASSASSIN','RESIST_SURA','RESIST_SHAMAN','ENERGY','DEF_GRADE','COSTUME_ATTR_BONUS',
      'MAGIC_ATTBONUS_PER','MELEE_MAGIC_ATTBONUS_PER','RESIST_ICE','RESIST_EARTH','RESIST_DARK','ANTI_CRITICAL_PCT','ANTI_PENETRATE_PCT',
      'ATTBONUS_WOLFMAN','RESIST_WOLFMAN','RESIST_CLAW','ANTI_RESIST_MAGIC','ATTBONUS_METIN','RESIST_MONSTER','ATTBONUS_ELECT',
      'ATTBONUS_FIRE','ATTBONUS_ICE','ATTBONUS_WIND','ATTBONUS_EARTH','ATTBONUS_DARK','ANTI_SWORD','ANTI_TWOHAND','ANTI_DAGGER','ANTI_BELL',
      'ANTI_FAN','ANTI_BOW','ANTI_HUMAN','ATT_MONSTER_NEW','ATT_BOSS','ATTBONUS_ELEMENT','PVM_NORM_HIT_BONUS'];
    $tr = [
      'NONE' => 'Yok', 'MAX_HP' => 'Maksimum HP', 'MAX_SP' => 'Maksimum SP', 'CON' => 'Canlılık (CON)', 'INT' => 'Zeka (INT)',
      'STR' => 'Güç (STR)', 'DEX' => 'Çeviklik (DEX)', 'ATT_SPEED' => 'Saldırı Hızı', 'MOV_SPEED' => 'Hareket Hızı',
      'CAST_SPEED' => 'Büyü Hızı', 'HP_REGEN' => 'HP Yenilenme', 'SP_REGEN' => 'SP Yenilenme', 'POISON_PCT' => 'Zehirleme %',
      'STUN_PCT' => 'Sersemletme %', 'SLOW_PCT' => 'Yavaşlatma %', 'CRITICAL_PCT' => 'Kritik Vuruş %', 'PENETRATE_PCT' => 'Delici Vuruş %',
      'ATTBONUS_HUMAN' => 'İnsanlara Karşı Saldırı', 'ATTBONUS_ANIMAL' => 'Hayvanlara Karşı Saldırı', 'ATTBONUS_ORC' => 'Orklara Karşı Saldırı',
      'ATTBONUS_MILGYO' => 'Mistiklere Karşı Saldırı', 'ATTBONUS_UNDEAD' => 'Ölümsüzlere Karşı Saldırı', 'ATTBONUS_DEVIL' => 'Şeytanlara Karşı Saldırı',
      'STEAL_HP' => 'HP Çalma', 'STEAL_SP' => 'SP Çalma', 'MANA_BURN_PCT' => 'Mana Yakma %', 'DAMAGE_SP_RECOVER' => 'Hasarda SP Kazanma',
      'BLOCK' => 'Blok', 'DODGE' => 'Kaçınma', 'RESIST_SWORD' => 'Kılıç Savunması', 'RESIST_TWOHAND' => 'Çift El Savunması',
      'RESIST_DAGGER' => 'Hançer Savunması', 'RESIST_BELL' => 'Çan Savunması', 'RESIST_FAN' => 'Yelpaze Savunması', 'RESIST_BOW' => 'Ok Savunması',
      'RESIST_FIRE' => 'Ateş Direnci', 'RESIST_ELEC' => 'Şimşek Direnci', 'RESIST_MAGIC' => 'Büyü Direnci', 'RESIST_WIND' => 'Rüzgar Direnci',
      'REFLECT_MELEE' => 'Yakın Saldırı Yansıtma', 'REFLECT_CURSE' => 'Lanet Yansıtma', 'POISON_REDUCE' => 'Zehir Direnci',
      'KILL_SP_RECOVER' => 'Öldürünce SP Kazanma', 'EXP_DOUBLE_BONUS' => 'EXP 2 Kat Şansı', 'GOLD_DOUBLE_BONUS' => 'Yang 2 Kat Şansı',
      'ITEM_DROP_BONUS' => 'Eşya Düşme Şansı', 'POTION_BONUS' => 'İksir Etkisi', 'KILL_HP_RECOVER' => 'Öldürünce HP Kazanma',
      'IMMUNE_STUN' => 'Sersemlemeye Bağışıklık', 'IMMUNE_SLOW' => 'Yavaşlamaya Bağışıklık', 'IMMUNE_FALL' => 'Düşmeye Bağışıklık',
      'SKILL' => 'Yetenek', 'BOW_DISTANCE' => 'Ok Menzili', 'ATT_GRADE_BONUS' => 'Saldırı Değeri', 'DEF_GRADE_BONUS' => 'Savunma Değeri',
      'MAGIC_ATT_GRADE' => 'Büyü Saldırı Değeri', 'MAGIC_DEF_GRADE' => 'Büyü Savunma Değeri', 'CURSE_PCT' => 'Lanet %',
      'MAX_STAMINA' => 'Maksimum Dayanıklılık', 'ATTBONUS_WARRIOR' => 'Savaşçılara Karşı Saldırı', 'ATTBONUS_ASSASSIN' => 'Ninjalara Karşı Saldırı',
      'ATTBONUS_SURA' => 'Suralara Karşı Saldırı', 'ATTBONUS_SHAMAN' => 'Şamanlara Karşı Saldırı', 'ATTBONUS_MONSTER' => 'Canavarlara Karşı Saldırı',
      'MAX_HP_PCT' => 'Maksimum HP %', 'MAX_SP_PCT' => 'Maksimum SP %', 'SKILL_DAMAGE_BONUS' => 'Yetenek Hasarı',
      'NORMAL_HIT_DAMAGE_BONUS' => 'Normal Vuruş Hasarı', 'SKILL_DEFEND_BONUS' => 'Yetenek Hasarına Savunma',
      'NORMAL_HIT_DEFEND_BONUS' => 'Normal Vuruşa Savunma', 'RESIST_WARRIOR' => 'Savaşçı Savunması', 'RESIST_ASSASSIN' => 'Ninja Savunması',
      'RESIST_SURA' => 'Sura Savunması', 'RESIST_SHAMAN' => 'Şaman Savunması', 'ENERGY' => 'Enerji', 'DEF_GRADE' => 'Savunma Derecesi',
      'COSTUME_ATTR_BONUS' => 'Kostüm Bonus Oranı', 'RESIST_ICE' => 'Buz Direnci', 'RESIST_EARTH' => 'Toprak Direnci', 'RESIST_DARK' => 'Karanlık Direnci',
      'ANTI_CRITICAL_PCT' => 'Kritik Vuruş Direnci', 'ANTI_PENETRATE_PCT' => 'Delici Vuruş Direnci', 'ATTBONUS_WOLFMAN' => 'Lycanlara Karşı Saldırı',
      'RESIST_WOLFMAN' => 'Lycan Savunması', 'RESIST_CLAW' => 'Pençe Savunması', 'ANTI_RESIST_MAGIC' => 'Büyü Direnci Delme',
      'ATTBONUS_METIN' => 'Metin Taşlarına Karşı Saldırı', 'RESIST_MONSTER' => 'Canavar Savunması', 'ATTBONUS_ELECT' => 'Şimşek Saldırısı',
      'ATTBONUS_FIRE' => 'Ateş Saldırısı', 'ATTBONUS_ICE' => 'Buz Saldırısı', 'ATTBONUS_WIND' => 'Rüzgar Saldırısı', 'ATTBONUS_EARTH' => 'Toprak Saldırısı',
      'ATTBONUS_DARK' => 'Karanlık Saldırısı', 'ATT_BOSS' => 'Boss Saldırısı', 'ATTBONUS_ELEMENT' => 'Element Saldırısı',
    ];
    $out = [];
    foreach ($codes as $i => $c) {
      $out[$i] = $tr[$c] ?? ucwords(strtolower(str_replace('_', ' ', $c)));
    }
    return $out;
  }

  /**
   * Tur filtre gruplari -> SQL kosulu (tablo alanlari kullanilir).
   * Anahtar => [etiket, kosul]
   */
  public static function filterGroups(): array
  {
    return [
      'silah'  => ['Silah',           'type=1'],
      'zirh'   => ['Zırh',            'type=2 AND subtype NOT IN (3,5,6)'],
      'taki'   => ['Takı (Bilezik/Kolye/Küpe/Yüzük)', '((type=2 AND subtype IN (3,5,6)) OR type=33)'],
      'sandik' => ['Sandık / Kutu',   '(type IN (11,20,23) OR (type=3 AND subtype=4) OR (type=4 AND subtype=5))'],
      'basma'  => ['+Basma Eşyaları', 'refined_vnum>0'],
      'kostum' => ['Kostüm',          'type=28 AND subtype IN (0,1,3)'],
      'kemer'  => ['Kemer',           'type=34'],
      'kusak'  => ['Kuşak (Sash)',    'type=28 AND subtype=2'],
      'pet'    => ['Pet',             '((type=16 AND subtype=35) OR (type=3 AND subtype=35))'],
      'binek'  => ['Binek',           '((type=28 AND subtype=4) OR (type=16 AND subtype=2))'],
      'metin'  => ['Metin Taşı',      'type=10'],
      'ruh'    => ['Ejderha Ruhu',    'type IN (29,30,31)'],
      'kullanim' => ['Kullanım / Materyal', 'type IN (3,4,5)'],
    ];
  }

  public static function jsMaps(): array
  {
    $anti = [];
    foreach (self::antiBits() as $bit => $v) {
      $anti[] = ['bit' => $bit, 'label' => $v[0], 'main' => (bool) $v[1]];
    }
    $groups = [];
    foreach (self::filterGroups() as $k => $v) {
      $groups[] = ['key' => $k, 'label' => $v[0]];
    }
    return [
      'types'    => self::types(),
      'subtypes' => self::subtypes(),
      'wear'     => self::wearBits(),
      'anti'     => $anti,
      'flags'    => self::flagBits(),
      'limits'   => self::limitTypes(),
      'applies'  => self::applyTypes(),
      'addon'    => self::addonTypes(),
      'groups'   => $groups,
    ];
  }

  // ------------------------------------------------------------------ veritabani yardimcilari

  /** panel_item_dirty tablosunu olusturur */
  public static function ensureDirty($db): void
  {
    static $done = false;
    if ($done) {
      return;
    }
    $db->query("CREATE TABLE IF NOT EXISTS panel_item_dirty (
      vnum INT UNSIGNED NOT NULL PRIMARY KEY,
      is_new TINYINT(1) NOT NULL DEFAULT 0,
      patch MEDIUMTEXT NOT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
  }

  /**
   * Bekleyen degisiklikleri isaretler (txt'ye gonderilecek).
   * $changes: [vnum => ['alan' => deger, ...]] ; locale_name UTF-8 metin olarak verilir.
   */
  public static function markDirty($db, array $changes, bool $isNew = false): void
  {
    if (!$changes) {
      return;
    }
    self::ensureDirty($db);
    $ids = array_map('intval', array_keys($changes));
    $existing = [];
    $res = $db->query('SELECT vnum, is_new, patch FROM panel_item_dirty WHERE vnum IN (' . implode(',', $ids) . ')')->getResult();
    foreach ($res as $r) {
      $existing[(int) $r->vnum] = ['new' => (int) $r->is_new, 'patch' => json_decode($r->patch, true) ?: []];
    }
    foreach ($changes as $vnum => $fields) {
      $vnum = (int) $vnum;
      $cur = $existing[$vnum]['patch'] ?? [];
      $new = (int) ($existing[$vnum]['new'] ?? 0) || $isNew ? 1 : 0;
      $merged = array_merge($cur, $fields);
      $json = json_encode($merged, JSON_UNESCAPED_UNICODE);
      $db->query('REPLACE INTO panel_item_dirty (vnum, is_new, patch) VALUES (?,?,?)', [$vnum, $new, $json]);
    }
  }

  public static function dirtyCount($db): int
  {
    self::ensureDirty($db);
    return (int) $db->query('SELECT COUNT(*) c FROM panel_item_dirty')->getRow()->c;
  }

  /** item_proto satiri (metin2 baglantisi, player veritabani) */
  private static function row($db, int $vnum)
  {
    return $db->query('SELECT * FROM item_proto WHERE vnum=' . $vnum . ' LIMIT 1')->getRow();
  }

  /**
   * Bekleyen esya degisikliklerini sunucudaki item_proto.txt / item_names.txt'ye yazar ve RELOAD p gonderir.
   * Esya Yonetimi ve Yukseltme ekranlari bu tek yolu kullanir.
   */
  public static function push($db): array
  {
    @set_time_limit(90);
    self::ensureDirty($db);
    $dirty = $db->query('SELECT vnum, is_new, patch FROM panel_item_dirty ORDER BY vnum LIMIT 3000')->getResult();
    $patches = []; $expected = [];
    foreach ($dirty as $d) {
      $vnum = (int) $d->vnum;
      $fields = json_decode($d->patch, true) ?: [];
      if ($d->is_new) {
        $cur = self::row($db, $vnum);
        if (!$cur) { continue; }
        $fields = ['locale_name' => self::fromDb($cur->locale_name), 'size' => (int) $cur->size];
        foreach (self::TXT_FIELDS as $k) { $fields[$k] = (int) $cur->$k; }
        if (isset($d->patch)) { $p = json_decode($d->patch, true) ?: []; if (isset($p['specular'])) { $fields['specular'] = (int) $p['specular']; } }
      }
      if (!$fields) { continue; }
      $patches[] = ['vnum' => $vnum, 'new' => (bool) $d->is_new, 'fields' => $fields];
      $expected[$vnum] = $fields;
    }
    $api = (new ControlApi());
    $res = null;
    if ($patches) {
      $res = $api->Post('/proto_apply', ['patches' => $patches], 40);
      if (empty($res['ok'])) {
        return ['ok' => false, 'msg' => 'Sunucu dosyalarına yazılamadı: ' . ($res['error'] ?? 'bilinmeyen hata'), 'reload' => false];
      }
    }
    $done = array_merge($res['applied'] ?? [], $res['added'] ?? []);
    $skipped = $res['skipped'] ?? [];
    if ($done) { $db->query('DELETE FROM panel_item_dirty WHERE vnum IN (' . implode(',', array_map('intval', $done)) . ')'); }

    // dogrulama isareti: reload'dan once socket5=-77 yaz; db txt'den satiri yeniden yazinca (replace into) silinir
    $check = array_slice(array_values(array_intersect(array_keys($expected), $done)), 0, 40);
    if ($check) { $db->query('UPDATE item_proto SET socket5=-77 WHERE vnum IN (' . implode(',', array_map('intval', $check)) . ')'); }

    // RELOAD p : db txt'yi yeniden okur, tum core'lara dagitir
    $reloaded = false; $port = null; $reply = '';
    if (defined('p2pStatus') && p2pStatus == 1 && defined('p2pPorts')) {
      foreach (p2pPorts as $pp) {
        $r = SendServer('P', 'RELOAD', $pp);
        if ($r !== false) { $reloaded = true; $port = $pp; $reply = trim((string) $r); break; }
      }
    }
    if (!$reloaded && $check) { $db->query('UPDATE item_proto SET socket5=-1 WHERE vnum IN (' . implode(',', array_map('intval', $check)) . ') AND socket5=-77'); }
    // dogrulama: db'nin MySQL aynasi txt'den geri yazilinca degerler eslesmeli
    $dogrulanan = 0; $kontrol = 0;
    if ($reloaded && $done) {
      $kontrol = count($check);
      for ($t = 0; $t < 8; $t++) {
        sleep(1);
        $dogrulanan = 0;
        foreach ($check as $vnum) {
          $row = self::row($db, (int) $vnum);
          if (!$row) { continue; }
          $ok = ((int) $row->socket5 !== -77);   // satir txt'den yeniden yazilmis mi
          foreach ($expected[$vnum] as $k => $v) {
            if ($k === 'locale_name') { if (self::fromDb($row->locale_name) !== $v) { $ok = false; } }
            elseif (in_array($k, ['specular', 'size'], true)) { continue; }
            elseif ((string) $row->$k !== (string) $v) { $ok = false; }
          }
          if ($ok) { $dogrulanan++; }
        }
        if ($dogrulanan === $kontrol) { break; }
      }
    }
    LogAdd('Esya sunucuya gonderildi: ' . count($done) . ' esya, reload=' . ($reloaded ? 'ok' : 'yok'), 'Esya/Index', session('user_id'));
    $msg = count($done) . ' eşya txt dosyalarına işlendi';
    if (!$patches) { $msg = 'Bekleyen değişiklik yok'; }
    $msg .= $reloaded ? '; sunucuya RELOAD p gönderildi (port ' . $port . ').' : '; RELOAD gönderilemedi (P2P kapalı veya sunucuya ulaşılamadı).';
    if ($reloaded && $kontrol) { $msg .= " Doğrulama: $dogrulanan/$kontrol eşya oyun veritabanında eşleşti."; }
    if ($skipped) { $msg .= ' Atlanan: ' . count($skipped) . ' eşya.'; }
    return [
      'ok' => $reloaded || !$patches, 'msg' => $msg, 'reload' => $reloaded, 'atlanan' => $skipped,
      'dogrulanan' => $dogrulanan, 'kontrol' => $kontrol, 'bekleyen' => self::dirtyCount($db),
      'yedek' => $res['backup'] ?? null,
    ];
  }

  /**
   * Yukseltme baglantisi denetimi. Sorun varsa hata metni, yoksa null.
   * Hedefi olan silah/zirh/kemerin gecerli bir yukseltme kurali olmali; aksi halde oyunda hicbir sey olmaz.
   */
  public static function refineError($db, int $vnum, int $type, int $hedef, int $set): ?string
  {
    if ($hedef > 0) {
      if ($hedef === $vnum) { return 'Sonraki +Basma eşyası eşyanın kendisi olamaz.'; }
      if (!self::row($db, $hedef)) { return "Sonraki +Basma eşyası ($hedef) item_proto'da yok."; }
      if ($set === 0 && in_array($type, [1, 2, 34], true)) { return 'Yükseltme ID (refine_set) 0 olamaz: kural olmadan oyunda yükseltme gerçekleşmez.'; }
    }
    if ($set > 0 && !$db->query('SELECT id FROM refine_proto WHERE id=' . $set)->getRow()) {
      return "Yükseltme kuralı #$set yok. Önce Yükseltme ekranından oluşturun.";
    }
    return null;
  }

  /** Koy demircisinin kabul etmedigi set numaralari icin uyari metni (cekirdek: refine_set >= 500) */
  public static function refineNote(int $hedef, int $set): string
  {
    return ($hedef > 0 && $set >= 500)
      ? " Not: Yükseltme ID $set (500 ve üzeri) köy demircisinde basılmaz; Seon-Pyeong veya lonca silah/zırh ustası gerekir."
      : '';
  }

  /** latin5 (DB) -> UTF-8 */
  public static function fromDb($s): string
  {
    return mb_convert_encoding(rtrim((string) $s), 'UTF-8', 'ISO-8859-9');
  }

  /** UTF-8 -> latin5 (DB) */
  public static function toDb(string $s): string
  {
    return mb_convert_encoding($s, 'ISO-8859-9', 'UTF-8');
  }

  /** Esya adi dogrulamasi (txt/oyun limiti 24 bayt); hata metni veya null */
  public static function nameError(string $name): ?string
  {
    $name = trim($name);
    if ($name === '') {
      return 'Eşya adı boş olamaz.';
    }
    if (preg_match('/[\t\r\n]/', $name)) {
      return 'Eşya adında sekme veya satır sonu olamaz.';
    }
    $conv = @mb_convert_encoding($name, 'ISO-8859-9', 'UTF-8');
    if ($conv === false || @mb_convert_encoding($conv, 'UTF-8', 'ISO-8859-9') !== $name) {
      return 'Eşya adında desteklenmeyen karakter var (yalnız Türkçe/Latin harfler).';
    }
    if (strlen($conv) > 24) {
      return 'Eşya adı en fazla 24 karakter olabilir.';
    }
    return null;
  }

  /** Esyanin ikon URL'si (dosya varsa) */
  public static function iconUrl(string $icon): string
  {
    $icon = ltrim($icon, '/');
    if ($icon !== '' && is_file(FCPATH . 'assets/img/icon/' . $icon)) {
      $u = base_url('assets/img/icon/' . $icon);
      // yer tutucu (dummy) degisince tarayici eski resmi onbellekten gostermesin
      if (stripos($icon, 'dummy') !== false) { $u .= '?v=' . @filemtime(FCPATH . 'assets/img/icon/' . $icon); }
      return $u;
    }
    return '';
  }

  /** vnum -> icon (panel DB item_icon) toplu */
  public static function iconMap(array $vnums): array
  {
    $vnums = array_values(array_unique(array_map('intval', $vnums)));
    if (!$vnums) {
      return [];
    }
    $db = \Config\Database::connect();
    $rows = $db->query('SELECT vnum, icon FROM item_icon WHERE vnum IN (' . implode(',', $vnums) . ')')->getResult();
    $out = [];
    foreach ($rows as $r) {
      $out[(int) $r->vnum] = $out[(int) $r->vnum] ?? self::iconUrl((string) $r->icon);
    }
    return $out;
  }
}
