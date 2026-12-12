<?php
namespace App\Libraries;

/**
 * 3. tur modulleri icin ortak yardimcilar:
 *   - Metin Yonetimi (metin tasi dusme sansi + +0..+4 dagilimi + dusecek taslar)
 *   - Balik Oranlari (fishing.txt) ve Balikcilik Etkinligi (duyuru + odul esyalari)
 *   - Gorev Kitaplari
 *   - Efsun Yonetimi (item_attr: sablon + otomatik yedek + geri alma)
 */
class Tur3
{
  /* ------------------------------------------------------------ ortak */

  public static function oyunDb()
  {
    return Tur2::oyunDb();
  }

  public static function panelDb()
  {
    return Tur2::panelDb();
  }

  public static function tablolariHazirla($db = null): void
  {
    static $yapildi = false;
    if ($yapildi) {
      return;
    }
    $db = $db ?: self::panelDb();
    $db->query('CREATE TABLE IF NOT EXISTS `panel_metin_ayar` (
      `anahtar` VARCHAR(32) NOT NULL, `deger` VARCHAR(64) NOT NULL DEFAULT "", PRIMARY KEY (`anahtar`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_metin_tas` (
      `vnum` INT UNSIGNED NOT NULL, `sira` INT NOT NULL DEFAULT 0, PRIMARY KEY (`vnum`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_balik_ayar` (
      `anahtar` VARCHAR(32) NOT NULL, `deger` TEXT NULL, PRIMARY KEY (`anahtar`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_balik_odul` (
      `vnum` INT UNSIGNED NOT NULL, `sans` INT UNSIGNED NOT NULL DEFAULT 0, `adet` INT UNSIGNED NOT NULL DEFAULT 1, PRIMARY KEY (`vnum`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_balik` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `sira` INT NOT NULL DEFAULT 0,
      `ad_raw` VARBINARY(96) NOT NULL,
      `vnum` INT UNSIGNED NOT NULL DEFAULT 0,
      `olu_vnum` INT UNSIGNED NOT NULL DEFAULT 0,
      `ek_vnum` INT UNSIGNED NOT NULL DEFAULT 0,
      `p1` INT UNSIGNED NOT NULL DEFAULT 0, `p2` INT UNSIGNED NOT NULL DEFAULT 0,
      `p3` INT UNSIGNED NOT NULL DEFAULT 0, `p4` INT UNSIGNED NOT NULL DEFAULT 0,
      `zorluk` INT NOT NULL DEFAULT 0, `sure` INT NOT NULL DEFAULT 0,
      `b1` INT NOT NULL DEFAULT 0, `b2` INT NOT NULL DEFAULT 0, `b3` INT NOT NULL DEFAULT 0,
      `kalan` VARCHAR(255) NOT NULL DEFAULT "",
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->query('CREATE TABLE IF NOT EXISTS `panel_gorev_kitap` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `zorluk` VARCHAR(8) NOT NULL DEFAULT "kolay",
      `ad` VARCHAR(80) NOT NULL DEFAULT "",
      `hedef_tip` VARCHAR(8) NOT NULL DEFAULT "yaratik",
      `hedef_vnum` INT UNSIGNED NOT NULL DEFAULT 0,
      `hedef_adet` INT UNSIGNED NOT NULL DEFAULT 1,
      `seviye_fark` SMALLINT NOT NULL DEFAULT 5,
      `sure_dk` INT UNSIGNED NOT NULL DEFAULT 0,
      `yang` BIGINT UNSIGNED NOT NULL DEFAULT 0,
      `exp` BIGINT UNSIGNED NOT NULL DEFAULT 0,
      `oduller` TEXT NULL,
      `aktif` TINYINT(1) NOT NULL DEFAULT 1,
      `guncelleme` DATETIME NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $yapildi = true;
  }

  public static function ayarOku(string $tablo, string $anahtar, string $varsayilan = ''): string
  {
    $r = self::panelDb()->query('SELECT deger FROM `' . $tablo . '` WHERE anahtar = ?', [$anahtar])->getRow();
    return $r ? (string) $r->deger : $varsayilan;
  }

  public static function ayarYaz(string $tablo, string $anahtar, string $deger): void
  {
    self::panelDb()->query('INSERT INTO `' . $tablo . '` (anahtar,deger) VALUES (?,?) ON DUPLICATE KEY UPDATE deger=VALUES(deger)', [$anahtar, $deger]);
  }

  /** Oyun cekirdegine "drop yeniden uret" bayragi (panel_drop_sync -> txt -> canli okuma) */
  public static function dropYenile($db = null): void
  {
    $db = $db ?: self::oyunDb();
    $db->query('CREATE TABLE IF NOT EXISTS player.panel_reload_flag (id TINYINT NOT NULL PRIMARY KEY DEFAULT 1, reload_drop TINYINT(1) NOT NULL DEFAULT 0)');
    $db->query('INSERT IGNORE INTO player.panel_reload_flag (id, reload_drop) VALUES (1, 0)');
    $db->query('UPDATE player.panel_reload_flag SET reload_drop=1 WHERE id=1');
  }

  /** vnum listesi -> [vnum => [ad, ikon]] */
  public static function esyaBilgi(array $vnumlar, $db = null): array
  {
    $vnumlar = array_values(array_unique(array_filter(array_map('intval', $vnumlar))));
    if (!$vnumlar) {
      return [];
    }
    $db = $db ?: self::oyunDb();
    $out = [];
    foreach ($db->query('SELECT vnum, locale_name FROM player.item_proto WHERE vnum IN (' . implode(',', $vnumlar) . ')')->getResult() as $r) {
      $out[(int) $r->vnum] = ['ad' => Tur2::utf8($r->locale_name), 'ikon' => Tur2::ikonUrl((int) $r->vnum)];
    }
    return $out;
  }

  /** Eşya arama (vnum veya isim) */
  public static function esyaAra(string $q, int $limit = 30, $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $q = trim($q);
    if ($q === '') {
      return [];
    }
    if (ctype_digit($q)) {
      $rows = $db->query('SELECT vnum, locale_name FROM player.item_proto WHERE CAST(vnum AS CHAR) LIKE ? ORDER BY vnum LIMIT ' . (int) $limit, [$q . '%'])->getResult();
    } else {
      $rows = $db->query('SELECT vnum, locale_name FROM player.item_proto WHERE CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE ? ORDER BY vnum LIMIT ' . (int) $limit, ['%' . Tur2::latin5($q) . '%'])->getResult();
    }
    $out = [];
    foreach ($rows as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => Tur2::utf8($r->locale_name), 'ikon' => Tur2::ikonUrl((int) $r->vnum)];
    }
    return $out;
  }

  /** Canavar arama; $tip: yaratik (type 0 + 1) | metin (type 2) */
  public static function mobAra(string $q, string $tip, int $limit = 30, $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $kos = $tip === 'metin' ? 'type = 2' : 'type IN (0,1)';
    $par = [];
    $q = trim($q);
    if ($q !== '') {
      if (ctype_digit($q)) {
        $kos .= ' AND CAST(vnum AS CHAR) LIKE ?';
        $par[] = $q . '%';
      } else {
        $kos .= ' AND CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE ?';
        $par[] = '%' . Tur2::latin5($q) . '%';
      }
    }
    $out = [];
    foreach ($db->query('SELECT vnum, locale_name, level FROM player.mob_proto WHERE ' . $kos . ' ORDER BY vnum LIMIT ' . (int) $limit, $par)->getResult() as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => Tur2::utf8($r->locale_name), 'seviye' => (int) $r->level];
    }
    return $out;
  }

  public static function mobAdi(int $vnum, $db = null): string
  {
    $db = $db ?: self::oyunDb();
    $r = $db->query('SELECT locale_name FROM player.mob_proto WHERE vnum = ?', [$vnum])->getRow();
    return $r ? Tur2::utf8($r->locale_name) : '';
  }

  /* ------------------------------------------------------------ METIN */

  const METIN_TAS_MIN = 28030;
  const METIN_TAS_MAX = 28099;
  const METIN_ADIM = 100;           // +1 = +100, +2 = +200 ...
  const METIN_VARSAYILAN_DAGILIM = [50, 25, 15, 7, 3];

  /** Panelde kayitli metin ayarlari */
  public static function metinAyar(): array
  {
    self::tablolariHazirla();
    $sans = (float) self::ayarOku('panel_metin_ayar', 'genel_sans', '100');
    $g = [];
    for ($i = 0; $i <= 4; $i++) {
      $g[$i] = (float) self::ayarOku('panel_metin_ayar', 'g' . $i, (string) self::METIN_VARSAYILAN_DAGILIM[$i]);
    }
    $tas = [];
    foreach (self::panelDb()->query('SELECT vnum FROM panel_metin_tas ORDER BY sira, vnum')->getResult() as $r) {
      $tas[] = (int) $r->vnum;
    }
    return ['sans' => $sans, 'dagilim' => $g, 'tas' => $tas];
  }

  /** Oyundaki +0 metin taslari (secilebilir liste) */
  public static function metinTasAdaylari($db = null): array
  {
    $db = $db ?: self::oyunDb();
    $out = [];
    foreach ($db->query('SELECT vnum, locale_name FROM player.item_proto WHERE type=10 AND subtype=0 AND vnum BETWEEN ' . self::METIN_TAS_MIN . ' AND ' . self::METIN_TAS_MAX . ' ORDER BY vnum')->getResult() as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => Tur2::utf8($r->locale_name), 'ikon' => Tur2::ikonUrl((int) $r->vnum)];
    }
    return $out;
  }

  /** Tum metin (type=2) canavarlari */
  public static function metinler($db = null): array
  {
    $db = $db ?: self::oyunDb();
    $out = [];
    foreach ($db->query('SELECT vnum, locale_name, level FROM player.mob_proto WHERE type=2 ORDER BY vnum')->getResult() as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => Tur2::utf8($r->locale_name), 'seviye' => (int) $r->level];
    }
    return $out;
  }

  /** Dagilim yuzdelerini kontrol eder; hata metni veya '' */
  public static function metinDogrula(float $sans, array $g, array $tas): string
  {
    if ($sans < 0 || $sans > 100000) {
      return 'Genel düşme şansı 0 ile 100000 arasında olmalı';
    }
    $t = 0;
    foreach ($g as $d) {
      if ($d < 0 || $d > 100) {
        return 'Taş dağılım oranları 0 ile 100 arasında olmalı';
      }
      $t += $d;
    }
    if (abs($t - 100) > 0.01) {
      return 'Dağılım oranlarının toplamı %100 olmalı (şu an %' . round($t, 2) . ')';
    }
    foreach ($tas as $v) {
      if ($v < self::METIN_TAS_MIN || $v > self::METIN_TAS_MAX) {
        return 'Geçersiz taş vnum: ' . $v;
      }
    }
    return '';
  }

  /**
   * Uygulama plani: her metin x her tas x her kademe icin drop_default satiri.
   * prob = genel_sans * kademe_yuzdesi / 100 (drop_default.prob birimi, Mob Drop sayfasiyla ayni)
   * @return list<array{mob:int,item:int,prob:float}>
   */
  public static function metinSatirlar(array $ayar, array $metinVnumlar): array
  {
    $satir = [];
    foreach ($metinVnumlar as $m) {
      foreach ($ayar['tas'] as $t) {
        for ($k = 0; $k <= 4; $k++) {
          $p = round($ayar['sans'] * $ayar['dagilim'][$k] / 100, 4);
          if ($p > 0) {
            $satir[] = ['mob' => (int) $m, 'item' => $t + $k * self::METIN_ADIM, 'prob' => $p];
          }
        }
      }
    }
    return $satir;
  }

  /**
   * drop tablosuna uygular. Once o metinlerin tas satirlarini yedekler (yedek tablosu), sonra siler ve yazar.
   * @param string $hedef   yazilacak tablo (testte kopya tablo verilir)
   * @param string $yedek   yedek tablosu
   */
  public static function metinUygula(array $ayar, array $metinVnumlar, string $hedef = 'player.drop_default', string $yedek = 'player.panel_bak_metin_drop', $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $metinVnumlar = array_values(array_unique(array_map('intval', $metinVnumlar)));
    if (!$metinVnumlar) {
      return ['ok' => false, 'mesaj' => 'Metin seçilmedi'];
    }
    if (!$ayar['tas']) {
      return ['ok' => false, 'mesaj' => 'Düşecek taş listesi boş'];
    }
    $mIn = implode(',', $metinVnumlar);
    $tasKosul = 'item_vnum IN (SELECT vnum FROM player.item_proto WHERE type=10 AND subtype=0)';
    $db->query('DROP TABLE IF EXISTS ' . $yedek);
    $db->query('CREATE TABLE ' . $yedek . ' AS SELECT * FROM ' . $hedef . ' WHERE mob_vnum IN (' . $mIn . ') AND ' . $tasKosul);
    $yedekAdet = (int) $db->query('SELECT COUNT(*) n FROM ' . $yedek)->getRow()->n;
    $db->query('DELETE FROM ' . $hedef . ' WHERE mob_vnum IN (' . $mIn . ') AND ' . $tasKosul);
    self::ayarYaz('panel_metin_ayar', 'son_metinler', implode(',', $metinVnumlar));
    $satir = self::metinSatirlar($ayar, $metinVnumlar);
    foreach (array_chunk($satir, 400) as $parca) {
      $v = [];
      foreach ($parca as $s) {
        $v[] = '(' . (int) $s['mob'] . ',' . (int) $s['item'] . ',1,' . number_format($s['prob'], 4, '.', '') . ')';
      }
      $db->query('INSERT INTO ' . $hedef . ' (mob_vnum,item_vnum,count,prob) VALUES ' . implode(',', $v));
    }
    if ($hedef === 'player.drop_default') {
      self::dropYenile($db);
    }
    return ['ok' => true, 'mesaj' => count($metinVnumlar) . ' metin için ' . count($satir) . ' taş satırı yazıldı (' . $yedekAdet . ' eski satır yedeklendi)', 'yazilan' => count($satir), 'yedeklenen' => $yedekAdet];
  }

  public static function metinGeriAl(string $hedef = 'player.drop_default', string $yedek = 'player.panel_bak_metin_drop', $db = null): array
  {
    $db = $db ?: self::oyunDb();
    $var = (int) $db->query("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema='player' AND table_name = ?", [substr($yedek, strpos($yedek, '.') + 1)])->getRow()->n;
    if (!$var) {
      return ['ok' => false, 'mesaj' => 'Geri alınacak yedek yok'];
    }
    $tasKosul = 'item_vnum IN (SELECT vnum FROM player.item_proto WHERE type=10 AND subtype=0)';
    $son = array_values(array_filter(array_map('intval', explode(',', self::ayarOku('panel_metin_ayar', 'son_metinler', '')))));
    if (!$son) {
      return ['ok' => false, 'mesaj' => 'Geri alınacak uygulama kaydı yok'];
    }
    $db->query('DELETE FROM ' . $hedef . ' WHERE mob_vnum IN (' . implode(',', $son) . ') AND ' . $tasKosul);
    $db->query('INSERT INTO ' . $hedef . ' (mob_vnum,item_vnum,count,prob) SELECT mob_vnum,item_vnum,count,prob FROM ' . $yedek);
    $n = (int) $db->query('SELECT COUNT(*) n FROM ' . $yedek)->getRow()->n;
    if ($hedef === 'player.drop_default') {
      self::dropYenile($db);
    }
    return ['ok' => true, 'mesaj' => 'Önceki metin taş düşmeleri geri yüklendi (' . $n . ' satır)'];
  }

  /* ------------------------------------------------------------ BALIK (fishing.txt) */

  public static function balikKaynakDosyasi(): string
  {
    return WRITEPATH . 'client_pack' . DIRECTORY_SEPARATOR . 'fishing_kaynak.txt';
  }

  /** fishing.txt ham icerigini panel tablosuna aktarir (adlar ham bayt olarak korunur) */
  public static function balikIceAktar(string $ham): array
  {
    self::tablolariHazirla();
    $satirlar = preg_split('/\r?\n/', $ham);
    $esin = strpos($ham, "\r\n") !== false ? "\r\n" : "\n";
    $ust = [];
    $alt = [];
    $kayit = [];
    $toplamGordu = false;
    $toplamSon = '';
    foreach ($satirlar as $i => $s) {
      if ($s === '' && $i === count($satirlar) - 1) {
        continue;
      }
      $c = explode("\t", $s);
      if ($s !== '' && $s[0] === '#') {
        if (!$kayit && !$toplamGordu) { $ust[] = $s; } else { $alt[] = $s; }
        continue;
      }
      if (count($c) < 13) {
        if (!$kayit) { $ust[] = $s; } else { $alt[] = $s; }
        continue;
      }
      if ($c[0] === '' && $c[1] === '' && $c[2] === '') { // toplam satiri
        $toplamGordu = true;
        $toplamSon = count($c) > 8 ? "\t" . implode("\t", array_slice($c, 8)) : '';
        continue;
      }
      if ($toplamGordu) {
        $alt[] = $s;
        continue;
      }
      $kayit[] = $c;
    }
    if (!$kayit) {
      return ['ok' => false, 'mesaj' => 'Dosyada geçerli balık satırı bulunamadı'];
    }
    $db = self::panelDb();
    $db->query('TRUNCATE TABLE panel_balik');
    $sira = 0;
    foreach ($kayit as $c) {
      $db->query('INSERT INTO panel_balik (sira,ad_raw,vnum,olu_vnum,ek_vnum,p1,p2,p3,p4,zorluk,sure,b1,b2,b3,kalan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [++$sira, $c[0], (int) $c[1], (int) $c[2], (int) $c[3], (int) $c[4], (int) $c[5], (int) $c[6], (int) $c[7], (int) $c[8], (int) $c[9], (int) $c[10], (int) $c[11], (int) $c[12], implode("\t", array_slice($c, 13))]);
    }
    self::ayarYaz('panel_balik_ayar', 'dosya_ust', base64_encode(implode($esin, $ust)));
    self::ayarYaz('panel_balik_ayar', 'dosya_alt', base64_encode(implode($esin, $alt)));
    self::ayarYaz('panel_balik_ayar', 'dosya_satir_sonu', base64_encode($esin));
    self::ayarYaz('panel_balik_ayar', 'dosya_toplam_son', base64_encode($toplamSon));
    return ['ok' => true, 'mesaj' => count($kayit) . ' satır içe aktarıldı', 'adet' => count($kayit)];
  }

  /** Panel tablosundan fishing.txt ham icerigi (toplam satiri yeniden hesaplanir) */
  public static function balikDisaAktar(): string
  {
    self::tablolariHazirla();
    $esin = base64_decode(self::ayarOku('panel_balik_ayar', 'dosya_satir_sonu', base64_encode("\r\n"))) ?: "\n";
    $ust = base64_decode(self::ayarOku('panel_balik_ayar', 'dosya_ust', ''));
    $alt = base64_decode(self::ayarOku('panel_balik_ayar', 'dosya_alt', ''));
    $cikti = $ust !== '' ? $ust . $esin : '';
    $top = [0, 0, 0, 0];
    foreach (self::panelDb()->query('SELECT * FROM panel_balik ORDER BY sira, id')->getResult() as $r) {
      $c = [$r->ad_raw, $r->vnum, $r->olu_vnum, $r->ek_vnum, $r->p1, $r->p2, $r->p3, $r->p4, $r->zorluk, $r->sure, $r->b1, $r->b2, $r->b3];
      $cikti .= implode("\t", $c) . ($r->kalan !== '' ? "\t" . $r->kalan : '') . $esin;
      $top[0] += (int) $r->p1;
      $top[1] += (int) $r->p2;
      $top[2] += (int) $r->p3;
      $top[3] += (int) $r->p4;
    }
    $cikti .= "\t\t\t\t" . implode("\t", $top) . base64_decode(self::ayarOku('panel_balik_ayar', 'dosya_toplam_son', '')) . $esin;
    if ($alt !== '') {
      $cikti .= $alt . $esin;
    }
    return $cikti;
  }

  public static function balikAdi(string $raw): string
  {
    $s = @mb_convert_encoding($raw, 'UTF-8', 'EUC-KR');
    if ($s === false || $s === '' || preg_match('/[\x{FFFD}]/u', $s)) {
      return Tur2::utf8($raw);
    }
    return $s;
  }

  /** satir kategorisi: bos | balik | nadir */
  public static function balikTur(int $vnum): string
  {
    if ($vnum === 0) {
      return 'bos';
    }
    return ($vnum >= 27802 && $vnum <= 27823) ? 'balik' : 'nadir';
  }

  /* ------------------------------------------------------------ BALIK ETKINLIGI */

  public static function balikEtkinlik(): array
  {
    self::tablolariHazirla();
    return [
      'aktif' => (int) self::ayarOku('panel_balik_ayar', 'ev_aktif', '0'),
      'duyuru_baslat' => self::ayarOku('panel_balik_ayar', 'ev_duyuru_baslat', 'Balıkçılık etkinliği başladı! Olta atın, özel ödülleri kazanın!'),
      'duyuru_bitir' => self::ayarOku('panel_balik_ayar', 'ev_duyuru_bitir', 'Balıkçılık etkinliği sona erdi. Katılan herkese teşekkürler!'),
      'baslangic' => self::ayarOku('panel_balik_ayar', 'ev_baslangic', ''),
    ];
  }

  public static function balikOduller(): array
  {
    self::tablolariHazirla();
    $rows = self::panelDb()->query('SELECT vnum, sans, adet FROM panel_balik_odul ORDER BY vnum')->getResult();
    $bilgi = self::esyaBilgi(array_map(function ($r) { return $r->vnum; }, $rows));
    $out = [];
    foreach ($rows as $r) {
      $b = $bilgi[(int) $r->vnum] ?? ['ad' => '(bilinmeyen eşya)', 'ikon' => Tur2::ikonUrl((int) $r->vnum)];
      $out[] = ['vnum' => (int) $r->vnum, 'sans' => (int) $r->sans, 'adet' => (int) $r->adet, 'ad' => $b['ad'], 'ikon' => $b['ikon']];
    }
    return $out;
  }

  /** Odulleri oyun tablosuna (fishevent_items) yazar; tablo yoksa olusturur */
  public static function balikOdulSenkron($db = null, string $tablo = 'player.fishevent_items'): int
  {
    $db = $db ?: self::oyunDb();
    $db->query('CREATE TABLE IF NOT EXISTS ' . $tablo . ' (vnum INT UNSIGNED NOT NULL DEFAULT 0, chance INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=latin5');
    $db->query('DELETE FROM ' . $tablo);
    $n = 0;
    foreach (self::panelDb()->query('SELECT vnum, sans FROM panel_balik_odul WHERE sans > 0')->getResult() as $r) {
      $db->query('INSERT INTO ' . $tablo . ' (vnum, chance) VALUES (?, ?)', [(int) $r->vnum, (int) $r->sans]);
      $n++;
    }
    return $n;
  }

  /* ------------------------------------------------------------ GOREV KITAPLARI */

  const GOREV_ZORLUK = ['kolay' => 'Kolay', 'normal' => 'Normal', 'zor' => 'Zor'];
  const GOREV_ODUL_SAYISI = 6;

  public static function gorevOduller(string $json): array
  {
    $d = json_decode($json, true);
    $d = is_array($d) ? $d : [];
    $out = [];
    for ($i = 0; $i < self::GOREV_ODUL_SAYISI; $i++) {
      $o = $d[$i] ?? [];
      $out[] = ['vnum' => (int) ($o['vnum'] ?? 0), 'adet' => max(1, (int) ($o['adet'] ?? 1))];
    }
    return $out;
  }

  public static function gorevListe(): array
  {
    self::tablolariHazirla();
    $rows = self::panelDb()->query('SELECT * FROM panel_gorev_kitap ORDER BY FIELD(zorluk,"kolay","normal","zor"), id')->getResult();
    $vn = [];
    foreach ($rows as $r) {
      foreach (self::gorevOduller((string) $r->oduller) as $o) {
        $vn[] = $o['vnum'];
      }
    }
    $bilgi = self::esyaBilgi($vn);
    $out = [];
    foreach ($rows as $r) {
      $od = self::gorevOduller((string) $r->oduller);
      foreach ($od as &$o) {
        $o['ikon'] = $o['vnum'] ? ($bilgi[$o['vnum']]['ikon'] ?? '') : '';
        $o['ad'] = $o['vnum'] ? ($bilgi[$o['vnum']]['ad'] ?? '') : '';
      }
      unset($o);
      $out[] = [
        'id' => (int) $r->id, 'zorluk' => $r->zorluk, 'ad' => $r->ad, 'hedef_tip' => $r->hedef_tip,
        'hedef_vnum' => (int) $r->hedef_vnum, 'hedef_ad' => $r->hedef_vnum ? self::mobAdi((int) $r->hedef_vnum) : '',
        'hedef_adet' => (int) $r->hedef_adet, 'seviye_fark' => (int) $r->seviye_fark, 'sure_dk' => (int) $r->sure_dk,
        'yang' => (int) $r->yang, 'exp' => (int) $r->exp, 'oduller' => $od, 'aktif' => (int) $r->aktif,
      ];
    }
    return $out;
  }

  /** Gorev kitaplari dosya icerigi: kitap_id TAB zorluk TAB tip TAB hedef TAB adet TAB fark TAB sure TAB yang TAB exp TAB (vnum:adet x6) */
  public static function gorevDisaAktar(): string
  {
    $o = "# gorev_kitaplari.txt - id<TAB>zorluk<TAB>hedef_tip<TAB>hedef_vnum<TAB>hedef_adet<TAB>seviye_fark<TAB>sure_dk<TAB>yang<TAB>exp<TAB>odul1..odul6 (vnum:adet)\r\n";
    foreach (self::gorevListe() as $k) {
      if (!$k['aktif']) {
        continue;
      }
      $od = [];
      foreach ($k['oduller'] as $x) {
        $od[] = $x['vnum'] . ':' . $x['adet'];
      }
      $o .= implode("\t", [$k['id'], $k['zorluk'], $k['hedef_tip'], $k['hedef_vnum'], $k['hedef_adet'], $k['seviye_fark'], $k['sure_dk'], $k['yang'], $k['exp']]) . "\t" . implode("\t", $od) . "\r\n";
    }
    return $o;
  }

  /** Quest dosyasinin okuyabilecegi Lua tablosu */
  public static function gorevLua(): string
  {
    $o = "-- gorev_kitap_data.lua (panelden uretilir)\r\ngorev_kitaplari = {\r\n";
    foreach (self::gorevListe() as $k) {
      if (!$k['aktif']) {
        continue;
      }
      $od = [];
      foreach ($k['oduller'] as $x) {
        if ($x['vnum']) {
          $od[] = '{' . $x['vnum'] . ',' . $x['adet'] . '}';
        }
      }
      $o .= '  [' . $k['id'] . '] = { zorluk="' . $k['zorluk'] . '", tip="' . $k['hedef_tip'] . '", hedef=' . $k['hedef_vnum'] . ', adet=' . $k['hedef_adet']
        . ', fark=' . $k['seviye_fark'] . ', sure=' . $k['sure_dk'] . ', yang=' . $k['yang'] . ', exp=' . $k['exp'] . ', oduller={' . implode(',', $od) . "} },\r\n";
    }
    return $o . "}\r\n";
  }

  /* ------------------------------------------------------------ EFSUN (item_attr) */

  const EFSUN_SLOTLAR = [
    'weapon' => 'Silah', 'body' => 'Zırh', 'head' => 'Kask', 'shield' => 'Kalkan', 'ear' => 'Küpe',
    'wrist' => 'Bilezik', 'neck' => 'Kolye', 'foots' => 'Ayakkabı',
    'costume_body' => 'Kostüm (Zırh)', 'costume_hair' => 'Kostüm (Saç)', 'costume_weapon' => 'Kostüm (Silah)',
    'element' => 'Element', 'binek' => 'Binek',
  ];
  const EFSUN_KADEME = ['lv1', 'lv2', 'lv3', 'lv4', 'lv5'];

  /** item_attr.apply kodu => Turkce gorunen ad */
  const EFSUN_TR = [
    'MAX_HP' => 'Maksimum HP', 'MAX_SP' => 'Maksimum SP', 'CON' => 'Canlılık (CON)', 'INT' => 'Zekâ (INT)', 'STR' => 'Güç (STR)', 'DEX' => 'Çeviklik (DEX)',
    'ATT_SPEED' => 'Saldırı Hızı', 'MOV_SPEED' => 'Hareket Hızı', 'CAST_SPEED' => 'Büyü Hızı', 'HP_REGEN' => 'HP Yenilenmesi', 'SP_REGEN' => 'SP Yenilenmesi',
    'POISON_PCT' => 'Zehirleme Şansı', 'STUN_PCT' => 'Sersemletme Şansı', 'SLOW_PCT' => 'Yavaşlatma Şansı', 'CRITICAL_PCT' => 'Kritik Vuruş Şansı', 'PENETRATE_PCT' => 'Delici Vuruş Şansı',
    'ATTBONUS_HUMAN' => 'İnsanlara Karşı Güç', 'ATTBONUS_ANIMAL' => 'Hayvanlara Karşı Güç', 'ATTBONUS_ORC' => 'Orklara Karşı Güç', 'ATTBONUS_MILGYO' => 'Mistiklere (Milgyo) Karşı Güç',
    'ATTBONUS_UNDEAD' => 'Ölümsüzlere Karşı Güç', 'ATTBONUS_DEVIL' => 'Şeytanlara Karşı Güç',
    'STEAL_HP' => 'HP Çalma', 'STEAL_SP' => 'SP Çalma', 'MANA_BURN_PCT' => 'Mana Yakma Şansı', 'DAMAGE_SP_RECOVER' => 'Hasar Alınca SP Kazanma', 'BLOCK' => 'Blok Şansı', 'DODGE' => 'Kaçınma Şansı',
    'RESIST_SWORD' => 'Kılıç Savunması', 'RESIST_TWOHAND' => 'Çift El Savunması', 'RESIST_DAGGER' => 'Hançer Savunması', 'RESIST_BELL' => 'Çan Savunması', 'RESIST_FAN' => 'Yelpaze Savunması', 'RESIST_BOW' => 'Ok Savunması',
    'RESIST_FIRE' => 'Ateş Direnci', 'RESIST_ELEC' => 'Şimşek Direnci', 'RESIST_MAGIC' => 'Büyü Direnci', 'RESIST_WIND' => 'Rüzgâr Direnci',
    'REFLECT_MELEE' => 'Yakın Vuruş Yansıtma', 'REFLECT_CURSE' => 'Lanet Yansıtma', 'POISON_REDUCE' => 'Zehir Direnci', 'KILL_SP_RECOVER' => 'Öldürünce SP Kazanma',
    'EXP_DOUBLE_BONUS' => 'Çifte Tecrübe Şansı', 'GOLD_DOUBLE_BONUS' => 'Çifte Yang Şansı', 'ITEM_DROP_BONUS' => 'Çifte Eşya Düşme Şansı', 'POTION_BONUS' => 'İksir Etkisi Bonusu', 'KILL_HP_RECOVER' => 'Öldürünce HP Kazanma',
    'IMMUNE_STUN' => 'Sersemlemeye Bağışıklık', 'IMMUNE_SLOW' => 'Yavaşlamaya Bağışıklık', 'IMMUNE_FALL' => 'Düşmeye Bağışıklık', 'SKILL' => 'Beceri', 'BOW_DISTANCE' => 'Ok Menzili',
    'ATT_GRADE_BONUS' => 'Saldırı Değeri', 'DEF_GRADE_BONUS' => 'Savunma Değeri', 'MAGIC_ATT_GRADE' => 'Büyü Saldırı Değeri', 'MAGIC_DEF_GRADE' => 'Büyü Savunma Değeri',
    'CURSE_PCT' => 'Lanet Şansı', 'MAX_STAMINA' => 'Maksimum Dayanıklılık',
    'ATTBONUS_WARRIOR' => 'Savaşçılara Karşı Güç', 'ATTBONUS_ASSASSIN' => 'Ninjalara Karşı Güç', 'ATTBONUS_SURA' => 'Suralara Karşı Güç', 'ATTBONUS_SHAMAN' => 'Şamanlara Karşı Güç',
    'ATT_BONUS_TO_MOB' => 'Canavarlara Karşı Saldırı', 'MALL_ATTBONUS' => 'Market Saldırı Bonusu', 'MALL_DEFBONUS' => 'Market Savunma Bonusu', 'MALL_EXPBONUS' => 'Market Tecrübe Bonusu',
    'MALL_ITEMBONUS' => 'Market Eşya Bonusu', 'MALL_GOLDBONUS' => 'Market Yang Bonusu', 'MAX_HP_PCT' => 'Maksimum HP %', 'MAX_SP_PCT' => 'Maksimum SP %',
    'SKILL_DAMAGE_BONUS' => 'Beceri Hasarı', 'NORMAL_HIT_DAMAGE_BONUS' => 'Normal Vuruş Hasarı', 'SKILL_DEFEND_BONUS' => 'Beceri Hasarına Karşı Savunma', 'NORMAL_HIT_DEFEND_BONUS' => 'Normal Vuruşa Karşı Savunma',
    'PC_BANG_EXP_BONUS' => 'İnternet Kafe Tecrübe Bonusu', 'PC_BANG_DROP_BONUS' => 'İnternet Kafe Düşme Bonusu', 'EXTRACT_HP_PCT' => 'HP Çekme %',
    'RESIST_WARRIOR' => 'Savaşçı Saldırısına Direnç', 'RESIST_ASSASSIN' => 'Ninja Saldırısına Direnç', 'RESIST_SURA' => 'Sura Saldırısına Direnç', 'RESIST_SHAMAN' => 'Şaman Saldırısına Direnç',
    'ENERGY' => 'Enerji', 'DEF_GRADE' => 'Savunma Değeri (Toplam)', 'COSTUME_ATTR_BONUS' => 'Kostüm Efsun Bonusu', 'MAGIC_ATTBONUS_PER' => 'Büyü Saldırı %', 'MELEE_MAGIC_ATTBONUS_PER' => 'Yakın ve Büyü Saldırı %',
    'RESIST_ICE' => 'Buz Direnci', 'RESIST_EARTH' => 'Toprak Direnci', 'RESIST_DARK' => 'Karanlık Direnci', 'ANTI_CRITICAL_PCT' => 'Kritik Vuruşa Direnç', 'ANTI_PENETRATE_PCT' => 'Delici Vuruşa Direnç',
    'ATTBONUS_WOLFMAN' => 'Kurtadamlara Karşı Güç', 'RESIST_WOLFMAN' => 'Kurtadam Saldırısına Direnç', 'RESIST_CLAW' => 'Pençe Savunması', 'ANTI_RESIST_MAGIC' => 'Büyü Direncini Delme',
    'ATT_METIN' => 'Metinlere Karşı Güç', 'RESIST_MONSTER' => 'Canavar Saldırısına Direnç',
    'ATTBONUS_ELEC' => 'Şimşek Elementine Karşı Güç', 'ATTBONUS_FIRE' => 'Ateş Elementine Karşı Güç', 'ATTBONUS_ICE' => 'Buz Elementine Karşı Güç', 'ATTBONUS_WIND' => 'Rüzgâr Elementine Karşı Güç',
    'ATTBONUS_EARTH' => 'Toprak Elementine Karşı Güç', 'ATTBONUS_DARK' => 'Karanlık Elementine Karşı Güç',
    'ANTI_SWORD' => 'Kılıç Saldırısına Direnç', 'ANTI_TWOHAND' => 'Çift El Saldırısına Direnç', 'ANTI_DAGGER' => 'Hançer Saldırısına Direnç', 'ANTI_BELL' => 'Çan Saldırısına Direnç',
    'ANTI_FAN' => 'Yelpaze Saldırısına Direnç', 'ANTI_BOW' => 'Ok Saldırısına Direnç', 'ANTI_HUMAN' => 'İnsan Saldırısına Direnç',
    'ATT_MONSTER_NEW' => 'Canavarlara Karşı Güç (Yeni)', 'ATT_BOSS' => 'Boss\'lara Karşı Güç',
  ];
  const EFSUN_YEDEK_SON = 'player.panel_bak_item_attr_son';
  const EFSUN_YEDEK_ORIJINAL = 'player.panel_bak_item_attr_orijinal';
  const EFSUN_YEDEK_GERI = 'player.panel_bak_item_attr_geri';

  /** Hazir sablonlar: [ad, aciklama, prob carpani, kademe carpani] */
  public static function efsunSablonlar(): array
  {
    return [
      'emek'  => ['Emek', 'Zorlu sunucu: efsun gelme şansı ×0.80, kademe değerleri ×0.75', 0.80, 0.75],
      'orta'  => ['Orta', 'Dengeli: ilk alınan orijinal oranlar (×1.00)', 1.00, 1.00],
      'vslik' => ['Vslik', 'Cömert sunucu: efsun gelme şansı ×1.20, kademe değerleri ×1.30', 1.20, 1.30],
    ];
  }

  public static function efsunSatirlar($db = null, string $tablo = 'player.item_attr'): array
  {
    $db = $db ?: self::oyunDb();
    return $db->query('SELECT * FROM ' . $tablo)->getResultArray();
  }

  private static function tabloVar(string $tam, $db): bool
  {
    $ad = substr($tam, strpos($tam, '.') + 1);
    return (int) $db->query("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema='player' AND table_name = ?", [$ad])->getRow()->n > 0;
  }

  public static function efsunYedekDurumu($db = null): array
  {
    $db = $db ?: self::oyunDb();
    $d = [];
    foreach (['son' => self::EFSUN_YEDEK_SON, 'orijinal' => self::EFSUN_YEDEK_ORIJINAL] as $k => $t) {
      $d[$k] = self::tabloVar($t, $db) ? (int) $db->query('SELECT COUNT(*) n FROM ' . $t)->getRow()->n : -1;
    }
    return $d;
  }

  /** item_attr'in anlik kopyasi: ilk kez orijinal, her seferinde "son" yedek */
  public static function efsunYedekAl($db = null, string $kaynak = 'player.item_attr', string $son = self::EFSUN_YEDEK_SON, string $orijinal = self::EFSUN_YEDEK_ORIJINAL): void
  {
    $db = $db ?: self::oyunDb();
    if (!self::tabloVar($orijinal, $db)) {
      $db->query('CREATE TABLE ' . $orijinal . ' AS SELECT * FROM ' . $kaynak);
    }
    $db->query('DROP TABLE IF EXISTS ' . $son);
    $db->query('CREATE TABLE ' . $son . ' AS SELECT * FROM ' . $kaynak);
  }

  private static function carp($deger, float $k): string
  {
    $v = trim((string) $deger);
    if ($v === '' || !is_numeric($v)) {
      return (string) $deger;
    }
    $n = (float) $v;
    if ($n <= 0) {
      return (string) $deger;
    }
    return (string) max(1, (int) round($n * $k));
  }

  /** Sablon uygulanmis satirlar (orijinal yedekten hesaplanir) */
  public static function efsunSablonHesapla(string $anahtar, $db = null, string $orijinal = self::EFSUN_YEDEK_ORIJINAL, string $kaynak = 'player.item_attr'): array
  {
    $s = self::efsunSablonlar();
    if (!isset($s[$anahtar])) {
      return [];
    }
    $db = $db ?: self::oyunDb();
    $taban = self::tabloVar($orijinal, $db) ? $orijinal : $kaynak;
    $rows = $db->query('SELECT * FROM ' . $taban)->getResultArray();
    foreach ($rows as &$r) {
      $r['prob'] = self::carp($r['prob'], $s[$anahtar][2]);
      foreach (self::EFSUN_KADEME as $lv) {
        $r[$lv] = self::carp($r[$lv], $s[$anahtar][3]);
      }
    }
    unset($r);
    return $rows;
  }

  /** Satir listesini tabloya yazar (MyISAM: islem yok; once yedek alinmis olmali) */
  public static function efsunYaz(array $rows, $db = null, string $tablo = 'player.item_attr'): void
  {
    $db = $db ?: self::oyunDb();
    $db->query('DELETE FROM ' . $tablo);
    foreach ($rows as $r) {
      $db->table($tablo)->insert($r);
    }
  }

  public static function efsunSablonUygula(string $anahtar, $db = null, string $kaynak = 'player.item_attr', string $son = self::EFSUN_YEDEK_SON, string $orijinal = self::EFSUN_YEDEK_ORIJINAL): array
  {
    $db = $db ?: self::oyunDb();
    $rows = self::efsunSablonHesapla($anahtar, $db, $orijinal, $kaynak);
    if (!$rows) {
      return ['ok' => false, 'mesaj' => 'Şablon bulunamadı'];
    }
    self::efsunYedekAl($db, $kaynak, $son, $orijinal);
    // sablon, orijinal yedekten hesaplandigi icin orijinal ilk kez simdi olustuysa o da mevcut hali
    self::efsunYaz($rows, $db, $kaynak);
    return ['ok' => true, 'mesaj' => self::efsunSablonlar()[$anahtar][0] . ' şablonu yüklendi (' . count($rows) . ' efsun satırı; önceki oranlar yedeklendi)', 'adet' => count($rows)];
  }

  /** "Eski oranlara geri don": son yedegi yukler; geri alinan mevcut hal "geri" tablosuna saklanir */
  public static function efsunGeriAl($db = null, string $kaynak = 'player.item_attr', string $son = self::EFSUN_YEDEK_SON, string $geri = self::EFSUN_YEDEK_GERI): array
  {
    $db = $db ?: self::oyunDb();
    if (!self::tabloVar($son, $db)) {
      return ['ok' => false, 'mesaj' => 'Geri dönülecek otomatik yedek yok'];
    }
    $db->query('DROP TABLE IF EXISTS ' . $geri);
    $db->query('CREATE TABLE ' . $geri . ' AS SELECT * FROM ' . $kaynak);
    $rows = $db->query('SELECT * FROM ' . $son)->getResultArray();
    self::efsunYaz($rows, $db, $kaynak);
    return ['ok' => true, 'mesaj' => 'Eski oranlara dönüldü (' . count($rows) . ' satır)', 'adet' => count($rows)];
  }
}
