<?php
namespace App\Libraries;

/**
 * 2. tur modulleri icin ortak yardimcilar:
 *   - Oyun Temizligi (plan / yedek / calistirma)
 *   - K Envanteri sekme kurallari (oyun cekirdegindeki CItem::IsUpgradeItem/IsBook/IsStone/IsChest/IsAttr ile birebir)
 *   - Loading ipuclari, Boss boyut ve Boss duyuru tablolari + disa aktarma
 */
class Tur2
{
  /* ------------------------------------------------------------------ ortak */

  public static function panelDb()
  {
    return \Config\Database::connect();
  }

  public static function oyunDb()
  {
    return \Config\Database::connect('metin2');
  }

  public static function utf8($s): string
  {
    $s = (string) $s;
    if ($s === '' || mb_check_encoding($s, 'UTF-8')) {
      return $s;
    }
    return @mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9') ?: $s;
  }

  public static function latin5($s): string
  {
    return @mb_convert_encoding((string) $s, 'ISO-8859-9', 'UTF-8') ?: (string) $s;
  }

  public static function yonetici(): bool
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  public static function yetki(string $anahtar): bool
  {
    return self::yonetici() || IsAllowedViewModule($anahtar);
  }

  public static function ikonUrl(int $vnum): string
  {
    static $m = null;
    if ($m === null) {
      $m = model('Biyolog_model');
    }
    return $m->ItemIconUrl($vnum);
  }

  /* ------------------------------------------------------------ panel tablolari */

  public static function tablolariHazirla($db = null): void
  {
    static $yapildi = false;
    if ($yapildi) {
      return;
    }
    $db = $db ?: self::panelDb();
    $db->query('CREATE TABLE IF NOT EXISTS `panel_loading_ipucu` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `metin` VARCHAR(255) NOT NULL,
      `min_lv` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
      `max_lv` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
      `sira` INT NOT NULL DEFAULT 0,
      `aktif` TINYINT(1) NOT NULL DEFAULT 1,
      `guncelleme` DATETIME NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_k_envanter_ek` (
      `sekme` VARCHAR(12) NOT NULL,
      `vnum` INT UNSIGNED NOT NULL,
      `guncelleme` DATETIME NULL,
      PRIMARY KEY (`sekme`,`vnum`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_boss_boyut` (
      `vnum` INT UNSIGNED NOT NULL,
      `ad` VARCHAR(64) NOT NULL DEFAULT "",
      `olcek` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
      `aktif` TINYINT(1) NOT NULL DEFAULT 1,
      `guncelleme` DATETIME NULL,
      PRIMARY KEY (`vnum`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_boss_duyuru` (
      `vnum` INT UNSIGNED NOT NULL,
      `ad` VARCHAR(64) NOT NULL DEFAULT "",
      `dogma_msg` VARCHAR(200) NOT NULL DEFAULT "",
      `olum_msg` VARCHAR(200) NOT NULL DEFAULT "",
      `tip` VARCHAR(8) NOT NULL DEFAULT "notice",
      `dogma_aktif` TINYINT(1) NOT NULL DEFAULT 1,
      `olum_aktif` TINYINT(1) NOT NULL DEFAULT 1,
      `guncelleme` DATETIME NULL,
      PRIMARY KEY (`vnum`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_wipe_log` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `tarih` DATETIME NOT NULL,
      `kullanici` VARCHAR(64) NOT NULL DEFAULT "",
      `yedek` VARCHAR(255) NOT NULL DEFAULT "",
      `ozet` TEXT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // vnum = 0 -> tum bosslar icin varsayilan sablon
    $db->query('INSERT IGNORE INTO panel_boss_duyuru (vnum,ad,dogma_msg,olum_msg,tip,guncelleme)
      VALUES (0,"Varsayılan","{boss} doğdu! Harita: {harita}","{boss} {oyuncu} tarafından yok edildi!","notice",NOW())');
    Tur3::tablolariHazirla($db);
    $yapildi = true;
  }

  /* ------------------------------------------------------------ OYUN TEMIZLIGI */

  /** Silinecek kategoriler: anahtar => [baslik, aciklama, [sema.tablo ...]] */
  public static function wipeKategorileri(): array
  {
    return [
      'hesap' => ['Hesaplar', 'Oyuncu hesapları ve oyun süresi kayıtları',
        ['account.account', 'account.gametime', 'account.gametimeip', 'account.gametimelog', 'account.ban_log', 'account.psc_log']],
      'karakter' => ['Karakterler', 'Karakterler, etkiler (affect), görevler (quest), arkadaş listesi, evlilik, pet',
        ['player.player', 'player.player_index', 'player.player_deleted', 'player.player_deleted_bk', 'player.panel_char_trash',
         'player.affect', 'player.quest', 'player.horse_name', 'player.messenger_list', 'player.change_empire',
         'player.new_petsystem', 'player.marriage', 'player.event071115_name', 'player.card']],
      'esya' => ['Eşyalar', 'Envanter / ekipman / ejderha ruhu eşyaları ve eşya ödülleri',
        ['player.item', 'player.dragonsoul_items', 'player.item_award', 'player.item_award_old', 'player.item_offer']],
      'depo' => ['Depo', 'Depo (safebox) kayıtları (depo eşyaları "Eşyalar" ile silinir)',
        ['player.safebox']],
      'pazar' => ['Pazar', 'Offline pazar, kişisel dükkan fiyatları, takas ve pazar kayıtları',
        ['player.offlineshop_auctions', 'player.offlineshop_auction_offers', 'player.offlineshop_offers',
         'player.offlineshop_safebox_items', 'player.offlineshop_safebox_valutes', 'player.offlineshop_shops',
         'player.offlineshop_shop_items', 'player.offline_shop_item', 'player.offline_shop_npc', 'player.offline_shop_sales',
         'player.myshop_pricelist', 'player.exchange_yang', 'player.log_market']],
      'lonca' => ['Loncalar', 'Loncalar, üyeler, rütbeler, savaşlar, yorumlar (arazi sahipliği sıfırlanır)',
        ['player.guild', 'player.guild_member', 'player.guild_grade', 'player.guild_comment', 'player.guild_war',
         'player.guild_war_bet', 'player.guild_war_reservation', 'player.guild_tournement', 'player.object']],
      'diger' => ['Diğer oyun verileri', 'Hükümdar (monarch), piyango, kader çarkı sonuçları',
        ['player.monarch', 'player.monarch_candidacy', 'player.monarch_election', 'player.lotto_list', 'player.fateroulette']],
      'log' => ['Oyun logları', 'log veritabanındaki tüm kayıt tabloları (ban kayıtları hariç)', ['log.*']],
    ];
  }

  /** Log semasinda dokunulmayacak tablolar */
  const LOG_KORUNAN = ['gmhost', 'gmlist', 'locale', 'locale_bug', 'ingame_ban_log'];

  /** Korunan veriler (kullaniciya listelenir, plana ASLA girmez) */
  public static function wipeKorunanlar(): array
  {
    return [
      ['MAC / HWID banları', 'account.yasaklimac, player.panel_ban_hwid, panel_ban_ip, panel_ban_extra, panel_ban_log'],
      ['Global rank / skor', 'player.highscore ve adında "rank" geçen tüm tablolar'],
      ['Oyun tanımları', 'item_proto, mob_proto, refine_proto, skill_proto, drop_*, shop*, item_attr*, banword, locale'],
      ['Panel ayarları', 'Tüm panel_* yapılandırma tabloları (başlangıç, biyolog, ışınlanma, bot, duyuru vb.)'],
      ['GM listesi', 'common.gmlist, common.gmhost (yetkili tanımları)'],
      ['Panel yönetici hesapları', 'metin2_panel veritabanı (bu panelin kullanıcıları) hiç değişmez'],
    ];
  }

  /** @return array<string,array{baslik:string,aciklama:string,tablolar:array}> mevcut tablo + satir sayisi */
  public static function wipePlani(array $secili, bool $gmKoru, $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $mevcut = [];
    foreach ($db->query("SELECT table_schema AS s, table_name AS t FROM information_schema.tables
      WHERE table_schema IN ('account','player','log','common') AND table_type='BASE TABLE'")->getResult() as $r) {
      $mevcut[strtolower($r->s . '.' . $r->t)] = true;
    }
    $plan = [];
    foreach (self::wipeKategorileri() as $k => [$baslik, $aciklama, $tablolar]) {
      if (!in_array($k, $secili, true)) {
        continue;
      }
      $liste = [];
      foreach ($tablolar as $t) {
        if ($t === 'log.*') {
          foreach (array_keys($mevcut) as $m) {
            if (strpos($m, 'log.') === 0 && !in_array(substr($m, 4), self::LOG_KORUNAN, true)) {
              $liste[] = $m;
            }
          }
          continue;
        }
        if (isset($mevcut[strtolower($t)])) {
          $liste[] = $t;
        }
      }
      $satirlar = [];
      foreach ($liste as $t) {
        if (self::korunmusTablo($t)) {
          continue;
        }
        [$sema, $tablo] = explode('.', $t, 2);
        $where = '';
        if ($t === 'account.account' && $gmKoru) {
          $where = ' WHERE CONVERT(`login` USING latin1) COLLATE latin1_swedish_ci NOT IN (SELECT `mAccount` FROM `common`.`gmlist`)';
        }
        try {
          $n = (int) $db->query('SELECT COUNT(*) AS n FROM `' . $sema . '`.`' . $tablo . '`' . $where)->getRow()->n;
        } catch (\Throwable $e) {
          $n = -1;
        }
        $satirlar[] = ['tablo' => $t, 'satir' => $n, 'filtre' => $where !== ''];
      }
      $plan[$k] = ['baslik' => $baslik, 'aciklama' => $aciklama, 'tablolar' => $satirlar];
    }
    return $plan;
  }

  public static function korunmusTablo(string $t): bool
  {
    $t = strtolower($t);
    return $t === 'account.yasaklimac' || $t === 'player.highscore'
      || strpos($t, 'panel_ban') !== false || strpos($t, 'rank') !== false
      || strpos($t, 'common.') === 0;
  }

  /** Kanallar / db cekirdegi kapali mi? @return array{durum:string,acik:array,mesaj:string} durum: kapali|acik|bilinmiyor */
  public static function kanalDurumu(): array
  {
    $api = (new ControlApi())->Get('/status', 8);
    if (empty($api['ok'])) {
      return ['durum' => 'bilinmiyor', 'acik' => [], 'mesaj' => (string) ($api['error'] ?? 'Kontrol API yanıt vermedi')];
    }
    $acik = [];
    foreach ((array) ($api['services'] ?? []) as $s) {
      $ad = (string) ($s['name'] ?? '');
      if (!empty($s['running']) && (preg_match('/^ch\d+(-|$)/', $ad) || $ad === 'db')) {
        $acik[] = $ad;
      }
    }
    return $acik
      ? ['durum' => 'acik', 'acik' => $acik, 'mesaj' => 'Açık çekirdekler: ' . implode(', ', $acik)]
      : ['durum' => 'kapali', 'acik' => [], 'mesaj' => 'Tüm kanallar ve db çekirdeği kapalı'];
  }

  public static function yedekKlasoru(): string
  {
    $d = WRITEPATH . 'yedek_wipe';
    if (!is_dir($d)) {
      @mkdir($d, 0775, true);
    }
    return $d;
  }

  /**
   * Plandaki tablolarin mysqldump yedegi. Parola komut satirina yazilmaz (MYSQL_PWD).
   * @return array{ok:bool,dosya:string,mesaj:string,boyut:int}
   */
  public static function yedekAl(array $plan): array
  {
    $dump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
    if (!is_file($dump)) {
      $dump = 'mysqldump';
    }
    $gruplar = [];
    foreach ($plan as $k) {
      foreach ($k['tablolar'] as $t) {
        [$sema, $tablo] = explode('.', $t['tablo'], 2);
        $gruplar[$sema][] = $tablo;
      }
    }
    // Hesap tablosunda GM filtresi olsa da tam yedek alinir
    $dosya = self::yedekKlasoru() . DIRECTORY_SEPARATOR . 'wipe_' . date('Ymd_His') . '.sql';
    $out = @fopen($dosya, 'wb');
    if (!$out) {
      return ['ok' => false, 'dosya' => '', 'mesaj' => 'Yedek dosyası oluşturulamadı', 'boyut' => 0];
    }
    $env = array_merge(getenv() ?: [], ['MYSQL_PWD' => (string) Metin2Password]);
    foreach ($gruplar as $sema => $tablolar) {
      $cmd = [$dump, '--host=' . Metin2Host, '--port=' . Metin2DbPort, '--user=' . Metin2User,
        '--single-transaction', '--skip-lock-tables', '--hex-blob', '--default-character-set=latin5', '--no-tablespaces',
        $sema];
      foreach ($tablolar as $t) {
        $cmd[] = $t;
      }
      $p = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
      if (!is_resource($p)) {
        fclose($out);
        return ['ok' => false, 'dosya' => $dosya, 'mesaj' => 'mysqldump başlatılamadı', 'boyut' => 0];
      }
      fwrite($out, "\n-- ===== SEMA: {$sema} =====\nUSE `{$sema}`;\n");
      $sonSatir = '';
      while (!feof($pipes[1])) {
        $c = fread($pipes[1], 65536);
        if ($c === false || $c === '') {
          break;
        }
        fwrite($out, $c);
        $sonSatir = substr($sonSatir . $c, -200);
      }
      $err = stream_get_contents($pipes[2]);
      fclose($pipes[1]);
      fclose($pipes[2]);
      $kod = proc_close($p);
      if ($kod !== 0 || strpos($sonSatir, 'Dump completed') === false) {
        fclose($out);
        return ['ok' => false, 'dosya' => $dosya, 'mesaj' => 'Yedek başarısız (' . $sema . '): ' . trim(substr(preg_replace('/\s+/', ' ', $err), 0, 200)), 'boyut' => 0];
      }
    }
    fclose($out);
    $boyut = (int) @filesize($dosya);
    return ['ok' => $boyut > 0, 'dosya' => $dosya, 'mesaj' => $boyut > 0 ? 'Yedek alındı' : 'Yedek boş', 'boyut' => $boyut];
  }

  /** @return array{ok:bool,sonuc:array,mesaj:string} */
  public static function wipeCalistir(array $plan, bool $gmKoru, $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $sonuc = [];
    $hata = 0;
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($plan as $k) {
      foreach ($k['tablolar'] as $t) {
        [$sema, $tablo] = explode('.', $t['tablo'], 2);
        $tam = '`' . $sema . '`.`' . $tablo . '`';
        try {
          if ($t['tablo'] === 'account.account' && $gmKoru) {
            $db->query('DELETE FROM ' . $tam . ' WHERE CONVERT(`login` USING latin1) COLLATE latin1_swedish_ci NOT IN (SELECT `mAccount` FROM `common`.`gmlist`)');
          } else {
            $db->query('TRUNCATE TABLE ' . $tam);
          }
          $sonuc[] = ['tablo' => $t['tablo'], 'ok' => true];
        } catch (\Throwable $e) {
          $hata++;
          $sonuc[] = ['tablo' => $t['tablo'], 'ok' => false, 'hata' => substr($e->getMessage(), 0, 160)];
        }
      }
    }
    if (isset($plan['lonca'])) {
      try {
        $db->query('UPDATE `player`.`land` SET `guild_id`=0');
        $sonuc[] = ['tablo' => 'player.land (guild_id=0)', 'ok' => true];
      } catch (\Throwable $e) {
        $hata++;
        $sonuc[] = ['tablo' => 'player.land', 'ok' => false, 'hata' => substr($e->getMessage(), 0, 160)];
      }
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    return ['ok' => $hata === 0, 'sonuc' => $sonuc, 'mesaj' => $hata === 0 ? 'Temizlik tamamlandı' : $hata . ' tabloda hata oluştu'];
  }

  /* ------------------------------------------------------------ K ENVANTERI */

  /** Sekme tanimlari (sira = oyun cekirdeginin kontrol sirasi: char.cpp AddSpecialItem) */
  public static function kSekmeler(): array
  {
    return [
      'upgrade' => ['ad' => 'Yükseltme Eşyaları', 'sunucu' => 'UPGRADE_INVENTORY', 'renk' => '#d97706',
        'kural' => 'Tür MATERIAL (5) + alt tür LEATHER, veya özel vnum listesi'],
      'book'    => ['ad' => 'Beceri Kitapları', 'sunucu' => 'BOOK_INVENTORY', 'renk' => '#2563eb',
        'kural' => 'Tür SKILLBOOK (17), veya özel vnum listesi'],
      'stone'   => ['ad' => 'Taşlar', 'sunucu' => 'STONE_INVENTORY', 'renk' => '#7c3aed',
        'kural' => 'Tür METIN (10) + alt tür METIN_NORMAL (0)'],
      'chest'   => ['ad' => 'Sandıklar', 'sunucu' => 'CHEST_INVENTORY', 'renk' => '#059669',
        'kural' => 'Tür GIFTBOX (23), veya vnum 30300'],
      'attr'    => ['ad' => 'Efsun Eşyaları', 'sunucu' => 'ATTR_INVENTORY', 'renk' => '#dc2626',
        'kural' => 'Yalnız özel vnum listesi (71084)'],
    ];
  }

  const K_UPGRADE_VNUM = [27992, 27993, 27994, 71520, 71521, 71522, 27987, 51001];
  const K_BOOK_VNUM = [78201, 50331, 50332, 50333, 50334, 50335, 50336, 50337, 50338, 50339, 50340, 50513,
    55010, 55011, 55012, 55013, 55014, 55015, 55016, 55017, 55018, 55019, 55020, 55021, 55022, 55023, 55024,
    55025, 55026, 55027, 55028, 55029, 55031, 30131, 50314, 50315, 50316, 50301, 50302, 50303, 50600];
  const K_CHEST_VNUM = [30300];
  const K_ATTR_VNUM = [71084];

  /** @return array{sekme:string,neden:string}  sekme '' ise normal envanter */
  public static function kSekmeBul(int $vnum, int $tur, int $altTur, bool $ekDahil = true): array
  {
    $r = self::kSekmeKural($vnum, $tur, $altTur);
    if ($r['sekme'] === '' && $ekDahil) {
      foreach (array_keys(self::kSekmeler()) as $k) {
        if (in_array($vnum, self::kEkVnumlar($k), true)) {
          return ['sekme' => $k, 'neden' => 'Panelden eklenen özel eşya'];
        }
      }
    }
    return $r;
  }

  private static function kSekmeKural(int $vnum, int $tur, int $altTur): array
  {
    if ($tur === 5 && $altTur === self::MATERIAL_LEATHER) {
      return ['sekme' => 'upgrade', 'neden' => 'Tür MATERIAL + alt tür LEATHER'];
    }
    if (in_array($vnum, self::K_UPGRADE_VNUM, true)) {
      return ['sekme' => 'upgrade', 'neden' => 'Özel vnum listesi'];
    }
    if ($tur === 17) {
      return ['sekme' => 'book', 'neden' => 'Tür SKILLBOOK'];
    }
    if (in_array($vnum, self::K_BOOK_VNUM, true)) {
      return ['sekme' => 'book', 'neden' => 'Özel vnum listesi'];
    }
    if ($tur === 10 && $altTur === 0) {
      return ['sekme' => 'stone', 'neden' => 'Tür METIN + alt tür METIN_NORMAL'];
    }
    if ($tur === 23) {
      return ['sekme' => 'chest', 'neden' => 'Tür GIFTBOX'];
    }
    if (in_array($vnum, self::K_CHEST_VNUM, true)) {
      return ['sekme' => 'chest', 'neden' => 'Özel vnum (30300)'];
    }
    if (in_array($vnum, self::K_ATTR_VNUM, true)) {
      return ['sekme' => 'attr', 'neden' => 'Özel vnum (71084)'];
    }
    return ['sekme' => '', 'neden' => 'K envanteri kuralına uymuyor (normal envanter)'];
  }

  /** item_length.h EMaterialSubTypes ilk eleman MATERIAL_LEATHER = 0 */
  const MATERIAL_LEATHER = 0;

  /** item_proto'dan K envanterine giren eslesen satirlar (sekme basina ilk N) */
  public static function kEsyalar(string $sekme, string $q, int $limit, $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $kosul = [];
    $ids = function (array $a) { return implode(',', array_map('intval', $a)); };
    switch ($sekme) {
      case 'upgrade':
        $kosul[] = '(type=5 AND subtype=' . self::MATERIAL_LEATHER . ') OR vnum IN (' . $ids(self::K_UPGRADE_VNUM) . ')';
        break;
      case 'book':
        $kosul[] = 'type=17 OR vnum IN (' . $ids(self::K_BOOK_VNUM) . ')';
        break;
      case 'stone':
        $kosul[] = 'type=10 AND subtype=0';
        break;
      case 'chest':
        $kosul[] = 'type=23 OR vnum IN (' . $ids(self::K_CHEST_VNUM) . ')';
        break;
      case 'attr':
        $kosul[] = 'vnum IN (' . $ids(self::K_ATTR_VNUM) . ')';
        break;
      default:
        return ['toplam' => 0, 'satirlar' => []];
    }
    $ek = self::kEkVnumlar($sekme);
    if ($ek) {
      $kosul[] = 'OR vnum IN (' . implode(',', $ek) . ')';
    }
    $where = '(' . implode(' ', $kosul) . ')';
    $params = [];
    $q = trim($q);
    if ($q !== '') {
      if (ctype_digit($q)) {
        $where .= ' AND CAST(vnum AS CHAR) LIKE ?';
        $params[] = $q . '%';
      } else {
        $where .= ' AND CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE ?';
        $params[] = '%' . self::latin5($q) . '%';
      }
    }
    $toplam = (int) $db->query('SELECT COUNT(*) AS n FROM player.item_proto WHERE ' . $where, $params)->getRow()->n;
    $rows = $db->query('SELECT vnum, locale_name, type, subtype FROM player.item_proto WHERE ' . $where . ' ORDER BY vnum LIMIT ' . (int) $limit, $params)->getResult();
    $satirlar = [];
    foreach ($rows as $r) {
      $satirlar[] = ['vnum' => (int) $r->vnum, 'ad' => self::utf8($r->locale_name), 'tur' => (int) $r->type, 'alt' => (int) $r->subtype, 'ikon' => self::ikonUrl((int) $r->vnum), 'ozel' => in_array((int) $r->vnum, $ek, true) && !self::kuralaUyar((int) $r->vnum, (int) $r->type, (int) $r->subtype, $sekme) ? 1 : 0];
    }
    return ['toplam' => $toplam, 'satirlar' => $satirlar];
  }

  /** Panelden eklenen (kural disi) vnumlar */
  public static function kEkVnumlar(string $sekme): array
  {
    try {
      self::tablolariHazirla();
      $rows = self::panelDb()->query('SELECT vnum FROM panel_k_envanter_ek WHERE sekme = ?', [$sekme])->getResult();
    } catch (\Throwable $e) {
      return [];
    }
    return array_map(function ($r) { return (int) $r->vnum; }, $rows);
  }

  /** Cekirdek kuralina (tur/vnum listesi) gore bu eşya bu sekmeye zaten girer mi? */
  public static function kuralaUyar(int $vnum, int $tur, int $alt, string $sekme): bool
  {
    return self::kSekmeBul($vnum, $tur, $alt, false)['sekme'] === $sekme;
  }

  /** Eşya ara (isim veya vnum) -> hangi sekmeye gider */
  public static function kAra(string $q, int $limit = 40, $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $q = trim($q);
    if ($q === '') {
      return [];
    }
    if (ctype_digit($q)) {
      $rows = $db->query('SELECT vnum, locale_name, type, subtype FROM player.item_proto WHERE CAST(vnum AS CHAR) LIKE ? ORDER BY vnum LIMIT ' . (int) $limit, [$q . '%'])->getResult();
    } else {
      $rows = $db->query('SELECT vnum, locale_name, type, subtype FROM player.item_proto WHERE CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE ? ORDER BY vnum LIMIT ' . (int) $limit, ['%' . self::latin5($q) . '%'])->getResult();
    }
    $sekmeler = self::kSekmeler();
    $out = [];
    foreach ($rows as $r) {
      $b = self::kSekmeBul((int) $r->vnum, (int) $r->type, (int) $r->subtype);
      $out[] = [
        'vnum' => (int) $r->vnum, 'ad' => self::utf8($r->locale_name), 'tur' => (int) $r->type, 'alt' => (int) $r->subtype,
        'ikon' => self::ikonUrl((int) $r->vnum), 'sekme' => $b['sekme'],
        'sekme_ad' => $b['sekme'] !== '' ? $sekmeler[$b['sekme']]['ad'] : 'Normal envanter', 'neden' => $b['neden'],
      ];
    }
    return $out;
  }

  /* ------------------------------------------------------------ BOSS */

  /** Boss/Kral rutbeli canavarlar (mob_proto.rank >= 4, type=0) */
  public static function bossListe(string $q = '', $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $where = 'type=0 AND `rank`>=4';
    $params = [];
    $q = trim($q);
    if ($q !== '') {
      if (ctype_digit($q)) {
        $where .= ' AND CAST(vnum AS CHAR) LIKE ?';
        $params[] = $q . '%';
      } else {
        $where .= ' AND CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE ?';
        $params[] = '%' . self::latin5($q) . '%';
      }
    }
    $rows = $db->query('SELECT vnum, locale_name, `rank`, level FROM player.mob_proto WHERE ' . $where . ' ORDER BY vnum', $params)->getResult();
    $out = [];
    foreach ($rows as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => self::utf8($r->locale_name), 'rutbe' => (int) $r->rank, 'seviye' => (int) $r->level];
    }
    return $out;
  }

  public static function sablonDoldur(string $sablon, array $d): string
  {
    $map = ['{boss}' => $d['boss'] ?? '', '{oyuncu}' => $d['oyuncu'] ?? '', '{harita}' => $d['harita'] ?? '', '{kanal}' => $d['kanal'] ?? ''];
    return trim(strtr($sablon, $map));
  }

  /* ------------------------------------------------------------ DISA AKTARMA */

  public static function disaAktarKlasoru(): string
  {
    $d = WRITEPATH . 'client_pack';
    if (!is_dir($d)) {
      @mkdir($d, 0775, true);
    }
    return $d;
  }

  /** Dosyayi client paketi klasorune yazar (cp1254) ve indirme icin ham icerigi dondurur */
  public static function dosyaYaz(string $ad, string $utf8Icerik): string
  {
    $ham = self::latin5($utf8Icerik);
    @file_put_contents(self::disaAktarKlasoru() . DIRECTORY_SEPARATOR . $ad, $ham);
    return $ham;
  }
}
