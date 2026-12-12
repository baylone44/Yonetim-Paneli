<?php
namespace App\Libraries;

/**
 * Oyun Yapisi & Akilli Drop Donusturucu (1-99 / 1-105 / 1-120 / Ozel).
 *
 * Kaynaklar (yeni uydurma anahtar yok, mevcut panel mekanizmalari kullanilir):
 *   - CONFIG MAX_LEVEL      : Kontrol API config_set (yedekli); gecerli olmasi icin kanallar yeniden baslar.
 *   - Sistem bayraklari     : SistemKontrol_model (EVENT bayragi, rebootsuz) -> Oto Av, Battle Pass, Efsun Botu ...
 *   - EXP/Yang/Drop oranlari: GenelAyarlar_model RateFlags (mob_exp, mob_item, mob_gold; rebootsuz)
 *   - Drop                  : player.drop_default (Mob Drop / Metin Yonetimi ile ayni tablo) + panel_reload_flag
 *                             -> panel_drop_sync mob_drop_item.txt'yi uretir, oyun rebootsuz okur.
 *   - special_item_group.txt: Kontrol API konsept_special (yalniz silme; bayt-guvenli, yedekli, canli okunur)
 *   - Yedek/geri donus      : Kontrol API konsept_yedek/konsept_geri (CONFIG + txt dosyalari) +
 *                             player.panel_konsept_drop_yedek (drop_default anlik goruntusu) + bayrak degerleri.
 */
class OyunKonsept
{
  const YEDEK_TUTMA = 30;

  /** Hedef moblar */
  public static function hedefler(): array
  {
    return ['metin' => 'Metin Taşları', 'boss' => 'Bosslar', 'slot' => 'Normal Yaratıklar (Slot)'];
  }

  /**
   * Drop kategorileri.
   *  k      : her mob icin en fazla kac farkli esya yazilsin (esyalar mobler arasinda dagitilir)
   *  minlv  : seviyesiz esyalarda hedef mobun en az seviyesi
   *  prob   : varsayilan sans (drop_default.prob: 10000 = %100)
   *  durum  : konsept => aktif mi
   */
  public static function kategoriler(): array
  {
    return [
      'bk'      => ['ad' => 'Beceri Kitabı (BK)', 'k' => 1, 'minlv' => 30, 'prob' => 200, 'durum' => ['99' => 1, '105' => 1, '120' => 1]],
      'ruh'     => ['ad' => 'Ruh Taşı', 'k' => 2, 'minlv' => 30, 'prob' => 150, 'durum' => ['99' => 1, '105' => 1, '120' => 1]],
      'arti'    => ['ad' => 'Artı Basma Malzemeleri', 'k' => 2, 'minlv' => 20, 'prob' => 300, 'durum' => ['99' => 1, '105' => 1, '120' => 1]],
      'donusum' => ['ad' => 'Dönüşüm Malzemeleri', 'k' => 2, 'minlv' => 60, 'prob' => 120, 'durum' => ['99' => 0, '105' => 1, '120' => 1]],
      'sandik'  => ['ad' => 'Sandıklar', 'k' => 2, 'minlv' => 40, 'prob' => 100, 'durum' => ['99' => 1, '105' => 1, '120' => 1]],
      'beta'    => ['ad' => 'Beta / Kyanit (90+ seviye)', 'k' => 2, 'minlv' => 90, 'prob' => 25, 'durum' => ['99' => 0, '105' => 1, '120' => 1]],
      'cor'     => ['ad' => 'Cor Draconis', 'k' => 2, 'minlv' => 90, 'prob' => 80, 'durum' => ['99' => 0, '105' => 0, '120' => 1]],
      'simya'   => ['ad' => 'Simya (Ejderha Taşı Simyası)', 'k' => 3, 'minlv' => 75, 'prob' => 100, 'durum' => ['99' => 0, '105' => 0, '120' => 1]],
      'tilsim'  => ['ad' => 'Tılsım', 'k' => 1, 'minlv' => 75, 'prob' => 60, 'durum' => ['99' => 0, '105' => 0, '120' => 1]],
      'kusak'   => ['ad' => 'Kuşak', 'k' => 2, 'minlv' => 30, 'prob' => 40, 'durum' => ['99' => 0, '105' => 1, '120' => 1]],
    ];
  }

  /** Sistem bayraklari (SistemKontrol_model). deger 1 = acik, 0 = kapali */
  public static function bayrakAdlari(): array
  {
    return [
      'sm_otoav'    => 'Otomatik Av (Oto Av)',
      'sm_bpass'    => 'Battle Pass',
      'sm_efsun'    => 'Efsun Botu',
      'sm_balik'    => 'Oyun İçi Balık Botu',
      'sm_otobagir' => 'Otomatik Bağırma',
    ];
  }

  public static function profiller(): array
  {
    return [
      '99' => [
        'ad' => '1-99 Oldschool (Klasik Emek)', 'max' => 99,
        'bayrak' => ['sm_otoav' => 0, 'sm_bpass' => 0, 'sm_efsun' => 0, 'sm_balik' => 0, 'sm_otobagir' => 0],
        'oran' => ['mob_exp' => 70, 'mob_item' => 80, 'mob_gold' => 80],
        'aciklama' => 'Simya, Kuşak, Tılsım, Cor Draconis, Beta/Kyanit droplarını temizler; Oto Av, Battle Pass ve botları kapatır; klasik emek oranları.',
      ],
      '105' => [
        'ad' => '1-105 Orta Emek', 'max' => 105,
        'bayrak' => ['sm_otoav' => 1, 'sm_bpass' => 0, 'sm_efsun' => 1, 'sm_balik' => 1, 'sm_otobagir' => 1],
        'oran' => ['mob_exp' => 120, 'mob_item' => 100, 'mob_gold' => 100],
        'aciklama' => 'Beta/Kyanit ve Kuşak droplarını ekler; Simya/Tılsım/Cor Draconis kapalı; dengeli orta emek oranları.',
      ],
      '120' => [
        'ad' => '1-120 Yeni Nesil Farm', 'max' => 120,
        'bayrak' => ['sm_otoav' => 1, 'sm_bpass' => 1, 'sm_efsun' => 1, 'sm_balik' => 1, 'sm_otobagir' => 1],
        'oran' => ['mob_exp' => 250, 'mob_item' => 150, 'mob_gold' => 150],
        'aciklama' => 'Simya, Kuşak, Tılsım, Cor Draconis, Beta/Kyanit droplarının tamamını ekler; Oto Av ve Battle Pass dahil tüm sistemler açık.',
      ],
    ];
  }

  /** Kayitli ozel sablon (yoksa 1-120 kopyasi) */
  public static function ozel(): array
  {
    $v = self::ayarOku('ozel', '');
    $j = $v !== '' ? json_decode($v, true) : null;
    $p = self::profiller()['120'];
    $kat = [];
    foreach (self::kategoriler() as $k => $d) {
      $kat[$k] = (int) $d['durum']['120'];
    }
    $varsayilan = ['ad' => 'Özel Konsept', 'max' => 120, 'bayrak' => $p['bayrak'], 'oran' => $p['oran'], 'kat' => $kat, 'prob' => [], 'aciklama' => 'Yöneticinin kaydettiği özel seviye, oran ve drop şablonu.'];
    return is_array($j) ? array_replace_recursive($varsayilan, $j) : $varsayilan;
  }

  public static function ozelKaydet(array $in): array
  {
    $o = self::ozel();
    $max = (int) ($in['max'] ?? 120);
    if ($max < 1 || $max > 120) {
      return ['ok' => false, 'mesaj' => 'Maksimum seviye 1-120 arasında olmalı'];
    }
    $o['max'] = $max;
    $ad = trim((string) ($in['ad'] ?? ''));
    $o['ad'] = $ad !== '' ? mb_substr($ad, 0, 60) : 'Özel Konsept';
    foreach (self::bayrakAdlari() as $f => $_) {
      $o['bayrak'][$f] = !empty($in['bayrak'][$f]) ? 1 : 0;
    }
    foreach (['mob_exp', 'mob_item', 'mob_gold'] as $f) {
      $d = (int) ($in['oran'][$f] ?? 100);
      if ($d < 0 || $d > 1000) {
        return ['ok' => false, 'mesaj' => 'Oranlar 0-1000 arasında olmalı'];
      }
      $o['oran'][$f] = $d;
    }
    foreach (self::kategoriler() as $k => $_) {
      $o['kat'][$k] = !empty($in['kat'][$k]) ? 1 : 0;
      $p = (float) ($in['prob'][$k] ?? 0);
      if ($p > 0 && $p <= 10000) {
        $o['prob'][$k] = $p;
      }
    }
    self::ayarYaz('ozel', json_encode($o, JSON_UNESCAPED_UNICODE));
    return ['ok' => true, 'mesaj' => 'Özel konsept şablonu kaydedildi', 'ozel' => $o];
  }

  /** Konsept -> normalize profil: ad,max,bayrak,oran,kat[kategori=>0/1],prob[kategori=>deger] */
  public static function profil(string $key): ?array
  {
    $kats = self::kategoriler();
    if ($key === 'ozel') {
      $o = self::ozel();
      $o['anahtar'] = 'ozel';
      foreach ($kats as $k => $d) {
        $o['prob'][$k] = $o['prob'][$k] ?? $d['prob'];
      }
      return $o;
    }
    $pr = self::profiller();
    if (!isset($pr[$key])) {
      return null;
    }
    $p = $pr[$key];
    $p['anahtar'] = $key;
    $p['kat'] = [];
    $p['prob'] = [];
    foreach ($kats as $k => $d) {
      $p['kat'][$k] = (int) $d['durum'][$key];
      $p['prob'][$k] = $d['prob'];
    }
    return $p;
  }

  /* ------------------------------------------------------------------ tablolar / ayar */

  public static function tabloHazirla($pdb = null, $gdb = null): void
  {
    static $yapildi = false;
    if ($yapildi) {
      return;
    }
    $pdb = $pdb ?: Tur2::panelDb();
    $gdb = $gdb ?: Tur2::oyunDb();
    $pdb->query('CREATE TABLE IF NOT EXISTS `panel_konsept_ayar` (`anahtar` VARCHAR(40) NOT NULL PRIMARY KEY, `deger` MEDIUMTEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pdb->query('CREATE TABLE IF NOT EXISTS `panel_konsept_gecmis` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `yedek_id` VARCHAR(20) NOT NULL DEFAULT "",
      `tur` VARCHAR(10) NOT NULL DEFAULT "uygula",
      `konsept` VARCHAR(12) NOT NULL DEFAULT "",
      `ad` VARCHAR(120) NOT NULL DEFAULT "",
      `kullanici` VARCHAR(60) NOT NULL DEFAULT "",
      `tarih` DATETIME NOT NULL,
      `onceki` MEDIUMTEXT NULL,
      `ozet` MEDIUMTEXT NULL,
      `geri_alindi` TINYINT(1) NOT NULL DEFAULT 0,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $gdb->query('CREATE TABLE IF NOT EXISTS player.panel_konsept_drop_yedek (
      `yedek_id` VARCHAR(20) NOT NULL,
      `mob_vnum` INT UNSIGNED NOT NULL DEFAULT 0,
      `item_vnum` INT UNSIGNED NOT NULL DEFAULT 0,
      `count` INT UNSIGNED NOT NULL DEFAULT 0,
      `prob` DECIMAL(10,4) UNSIGNED NOT NULL DEFAULT 0,
      KEY `idx_yedek` (`yedek_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5');
    $yapildi = true;
  }

  private static function ayarOku(string $k, string $v = ''): string
  {
    self::tabloHazirla();
    $r = Tur2::panelDb()->query('SELECT deger FROM panel_konsept_ayar WHERE anahtar=?', [$k])->getRow();
    return $r ? (string) $r->deger : $v;
  }

  private static function ayarYaz(string $k, string $v): void
  {
    self::tabloHazirla();
    Tur2::panelDb()->query('INSERT INTO panel_konsept_ayar (anahtar,deger) VALUES (?,?) ON DUPLICATE KEY UPDATE deger=VALUES(deger)', [$k, $v]);
  }

  /* ------------------------------------------------------------------ tarama */

  private static function seviye(array $r): int
  {
    foreach ([0, 1] as $i) {
      if ((int) $r['limittype' . $i] === 1) {
        return (int) $r['limitvalue' . $i];
      }
    }
    return 0;
  }

  /** item_proto taramasi -> kategori => [vnum => [vnum,ad,lv]] */
  public static function esyaTara($gdb = null): array
  {
    $gdb = $gdb ?: Tur2::oyunDb();
    $rows = $gdb->query('SELECT vnum, locale_name, type, subtype, limittype0, limitvalue0, limittype1, limitvalue1 FROM player.item_proto')->getResultArray();
    $out = array_fill_keys(array_keys(self::kategoriler()), []);
    foreach ($rows as $r) {
      $vnum = (int) $r['vnum'];
      $t = (int) $r['type'];
      $ad = Tur2::utf8($r['locale_name']);
      if ($ad === '' || stripos($ad, 'test') === 0) {
        continue;
      }
      $ekip = in_array($t, [1, 2, 28], true);
      $lv = self::seviye($r);
      $k = [];
      if ($t === 34 || (!$ekip && preg_match('/Kuşak/u', $ad))) {
        $k[] = 'kusak';
      }
      if (!$ekip && preg_match('/Tılsım|Tilsim/u', $ad)) {
        $k[] = 'tilsim';
      }
      if (in_array($t, [29, 31], true) || (!$ekip && preg_match('/Simya/u', $ad))) {
        $k[] = 'simya';
      }
      if (preg_match('/Cor Draconis/u', $ad)) {
        $k[] = 'cor';
      }
      if (($t === 1 || $t === 2) && preg_match('/Kyanit|Beta/u', $ad) && preg_match('/\+0$/', trim($ad))) {
        $k[] = 'beta';
      } elseif (!$ekip && preg_match('/Beta|Kyanit/u', $ad)) {
        $k[] = 'beta';
      }
      if ($t === 17 && preg_match('/Beceri Kitabı/u', $ad)) {
        $k[] = 'bk';
      }
      if (!$ekip && $t !== 10 && preg_match('/Ruh Taşı|Ruhu Taşı/u', $ad) && !preg_match('/Kağıd|Kese/u', $ad)) {
        $k[] = 'ruh';
      }
      if (!$ekip && in_array($t, [3, 5, 6, 18], true) && preg_match('/Kutsama Parşömeni|Büyülü Demir|Demirci Taşı|Artı Basma|Yükseltme Taşı/u', $ad) && !in_array('simya', $k, true)) {
        $k[] = 'arti';
      }
      if (!$ekip && preg_match('/Dönüşüm|Dönüştür/u', $ad) && !in_array($t, [17], true)) {
        $k[] = 'donusum';
      }
      if ($t === 23 && preg_match('/Sandı[kğ]|Hazne/u', $ad) && !in_array('cor', $k, true)) {
        $k[] = 'sandik';
      }
      foreach (array_unique($k) as $kat) {
        $out[$kat][$vnum] = ['vnum' => $vnum, 'ad' => $ad, 'lv' => $lv];
      }
    }
    foreach ($out as $k => $l) {
      ksort($out[$k]);
    }
    return $out;
  }

  /** hedef mob listesi: tur => [[vnum,ad,lv]] */
  public static function mobTara(array $hedef, $gdb = null): array
  {
    $gdb = $gdb ?: Tur2::oyunDb();
    $out = ['metin' => [], 'boss' => [], 'slot' => []];
    $sorgu = [
      'metin' => 'type=2',
      'boss'  => 'type=0 AND rank>=4 AND level>0',
      'slot'  => 'type=0 AND rank<4 AND level>0',
    ];
    foreach ($sorgu as $t => $kosul) {
      if (empty($hedef[$t])) {
        continue;
      }
      foreach ($gdb->query('SELECT vnum, locale_name, level FROM player.mob_proto WHERE ' . $kosul . ' ORDER BY vnum')->getResultArray() as $r) {
        $ad = Tur2::utf8($r['locale_name']);
        if (preg_match('/Heykel|Statue|Test/u', $ad)) {
          continue;
        }
        $out[$t][] = ['vnum' => (int) $r['vnum'], 'ad' => $ad, 'lv' => (int) $r['level']];
      }
    }
    return $out;
  }

  /**
   * Plan: neyin silinecegi / yazilacagi. Hem onizleme hem uygulama bunu kullanir.
   * @param array $o hedef[metin|boss|slot]=>bool, prob[kat]=>sayi, haric[]=vnum, special=>bool
   */
  public static function plan(array $profil, array $o, $gdb = null): array
  {
    $gdb = $gdb ?: Tur2::oyunDb();
    $hedef = $o['hedef'] ?? ['metin' => 1, 'boss' => 1, 'slot' => 0];
    $haric = array_flip(array_map('intval', (array) ($o['haric'] ?? [])));
    $esya = self::esyaTara($gdb);
    $moblar = self::mobTara($hedef, $gdb);
    $tumMob = [];
    foreach ($moblar as $t => $liste) {
      foreach ($liste as $m) {
        $tumMob[$m['vnum']] = $t;
      }
    }
    $mevcut = [];
    if ($tumMob) {
      foreach (array_chunk(array_keys($tumMob), 500) as $c) {
        foreach ($gdb->query('SELECT mob_vnum, item_vnum FROM player.drop_default WHERE mob_vnum IN (' . implode(',', $c) . ')')->getResultArray() as $r) {
          $mevcut[(int) $r['mob_vnum']][(int) $r['item_vnum']] = true;
        }
      }
    }
    $kats = self::kategoriler();
    $katlar = [];
    $yaz = [];
    $sil = [];
    foreach ($kats as $key => $kd) {
      $aktif = !empty($profil['kat'][$key]);
      $prob = (float) ($o['prob'][$key] ?? ($profil['prob'][$key] ?? $kd['prob']));
      $prob = max(0.0001, min(10000.0, $prob));
      $aday = $esya[$key];
      $secili = array_filter($aday, function ($e) use ($haric) { return !isset($haric[$e['vnum']]); });
      $say = ['yazilacak' => 0, 'silinecek' => 0];
      if ($aktif) {
        $liste = array_values($secili);
        foreach ($moblar as $t => $ml) {
          foreach (array_values($ml) as $j => $m) {
            $uygun = [];
            foreach ($liste as $e) {
              if ($e['lv'] > 0 ? ($m['lv'] >= $e['lv'] - 10 && $m['lv'] <= $e['lv'] + 30) : ($m['lv'] >= $kd['minlv'])) {
                $uygun[] = $e;
              }
            }
            $n = count($uygun);
            for ($a = 0, $kk = min($kd['k'], $n); $a < $kk; $a++) {
              $e = $uygun[($j * $kd['k'] + $a) % $n];
              if (!isset($mevcut[$m['vnum']][$e['vnum']]) && !isset($yaz[$m['vnum'] . ':' . $e['vnum']])) {
                $yaz[$m['vnum'] . ':' . $e['vnum']] = [$m['vnum'], $e['vnum'], $prob, $key];
                $say['yazilacak']++;
              }
            }
          }
        }
      } else {
        foreach ($aday as $e) {
          foreach ($tumMob as $mv => $_) {
            if (isset($mevcut[$mv][$e['vnum']])) {
              $sil[$mv . ':' . $e['vnum']] = [$mv, $e['vnum'], $key];
              $say['silinecek']++;
            }
          }
        }
      }
      $katlar[$key] = [
        'ad' => $kd['ad'], 'aktif' => $aktif ? 1 : 0, 'prob' => $prob, 'aday' => count($aday), 'secili' => count($secili),
        'yazilacak' => $say['yazilacak'], 'silinecek' => $say['silinecek'],
        'esyalar' => array_slice(array_values($aday), 0, 400),
      ];
    }
    $pasifVnum = [];
    foreach ($kats as $key => $_) {
      if (empty($profil['kat'][$key])) {
        foreach ($esya[$key] as $e) {
          $pasifVnum[$e['vnum']] = true;
        }
      }
    }
    return [
      'kat' => $katlar, 'yaz' => array_values($yaz), 'sil' => array_values($sil),
      'mob_say' => ['metin' => count($moblar['metin']), 'boss' => count($moblar['boss']), 'slot' => count($moblar['slot'])],
      'pasif_vnum' => array_keys($pasifVnum),
    ];
  }

  /* ------------------------------------------------------------------ mevcut durum */

  /** CONFIG (kanal => MAX_LEVEL), bayraklar ve oranlarin su anki degerleri */
  public static function durum(): array
  {
    $gdb = Tur2::oyunDb();
    $out = ['config' => ['ok' => false, 'max' => []], 'bayrak' => [], 'oran' => []];
    try {
      $r = (new ControlApi())->Get('/config_get', 8);
      if (!empty($r['ok'])) {
        $out['config'] = ['ok' => true, 'max' => $r['values']['MAX_LEVEL'] ?? []];
      } else {
        $out['config']['hata'] = $r['error'] ?? '';
      }
    } catch (\Throwable $e) {
      $out['config']['hata'] = $e->getMessage();
    }
    try {
      $sk = model('SistemKontrol_model');
      $val = $sk->ReadValues($gdb);
      foreach (self::bayrakAdlari() as $f => $ad) {
        $it = $sk->Find($f);
        $out['bayrak'][$f] = isset($val[$f]) && $it ? ($sk->IsOpen($it['type'], (int) $val[$f]) ? 1 : 0) : null;
      }
      $ga = model('GenelAyarlar_model');
      $fl = $ga->ReadFlags($gdb, ['mob_exp', 'mob_item', 'mob_gold']);
      foreach (['mob_exp', 'mob_item', 'mob_gold'] as $f) {
        $out['oran'][$f] = $fl[$f]['value'] ?? 100;
      }
    } catch (\Throwable $e) {
      $out['hata'] = $e->getMessage();
    }
    return $out;
  }

  /* ------------------------------------------------------------------ onizleme */

  public static function onizle(string $key, array $o): array
  {
    self::tabloHazirla();
    $profil = self::profil($key);
    if (!$profil) {
      return ['ok' => false, 'mesaj' => 'Bilinmeyen konsept'];
    }
    $plan = self::plan($profil, $o);
    $durum = self::durum();
    $deg = ['config' => [], 'bayrak' => [], 'oran' => []];
    foreach ($durum['config']['max'] as $kanal => $v) {
      $deg['config'][] = ['kanal' => $kanal, 'eski' => $v, 'yeni' => (string) $profil['max'], 'fark' => (string) $v !== (string) $profil['max']];
    }
    foreach (self::bayrakAdlari() as $f => $ad) {
      if (array_key_exists($f, $profil['bayrak'])) {
        $eski = $durum['bayrak'][$f] ?? null;
        $deg['bayrak'][] = ['bayrak' => $f, 'ad' => $ad, 'eski' => $eski, 'yeni' => (int) $profil['bayrak'][$f], 'fark' => $eski === null || (int) $eski !== (int) $profil['bayrak'][$f]];
      }
    }
    foreach (['mob_exp' => 'EXP oranı', 'mob_item' => 'Eşya düşme oranı', 'mob_gold' => 'Yang oranı'] as $f => $ad) {
      $eski = $durum['oran'][$f] ?? null;
      $yeni = (int) ($profil['oran'][$f] ?? 100);
      $deg['oran'][] = ['bayrak' => $f, 'ad' => $ad, 'eski' => $eski, 'yeni' => $yeni, 'fark' => $eski === null || (int) $eski !== $yeni];
    }
    $special = null;
    if (!empty($o['special']) && $plan['pasif_vnum']) {
      $r = (new ControlApi())->Post('/konsept_special', ['sil' => $plan['pasif_vnum'], 'dry' => 1], 20);
      $special = !empty($r['ok']) ? ['silinecek' => (int) $r['silinecek'], 'grup' => (int) $r['grup']] : ['hata' => $r['error'] ?? 'okunamadı'];
    }
    $topYaz = count($plan['yaz']);
    $topSil = count($plan['sil']);
    unset($plan['yaz'], $plan['sil']);
    return ['ok' => true, 'profil' => ['ad' => $profil['ad'], 'max' => $profil['max'], 'aciklama' => $profil['aciklama'] ?? ''],
      'plan' => $plan, 'toplam_yaz' => $topYaz, 'toplam_sil' => $topSil, 'degisim' => $deg, 'special' => $special];
  }

  /* ------------------------------------------------------------------ uygulama */

  private static function kullanici(): string
  {
    return mb_substr((string) (session('user_name') ?: session('username') ?: session('user_id')), 0, 60);
  }

  private static function gecmisBudama($pdb, $gdb): void
  {
    $eski = $pdb->query('SELECT id, yedek_id FROM panel_konsept_gecmis ORDER BY id DESC LIMIT 1000 OFFSET ' . self::YEDEK_TUTMA)->getResultArray();
    foreach ($eski as $e) {
      $gdb->query('DELETE FROM player.panel_konsept_drop_yedek WHERE yedek_id=?', [$e['yedek_id']]);
      $pdb->query('DELETE FROM panel_konsept_gecmis WHERE id=?', [$e['id']]);
      (new ControlApi())->Get('/konsept_sil?id=' . rawurlencode($e['yedek_id']), 8);
    }
  }

  /**
   * Tam yedek: sunucu dosyalari + drop_default goruntusu + bayrak/oran degerleri. Gecmis kaydi acar.
   * @return array{ok:bool,id?:string,mesaj?:string}
   */
  public static function yedekAl(string $etiket, string $tur, string $konsept, $pdb, $gdb): array
  {
    $api = new ControlApi();
    $r = $api->Get('/konsept_yedek?etiket=' . rawurlencode($etiket), 30);
    if (empty($r['ok']) || empty($r['yedek']['id'])) {
      return ['ok' => false, 'mesaj' => 'Sunucu dosya yedeği alınamadı: ' . ($r['error'] ?? '?')];
    }
    $id = $r['yedek']['id'];
    $gdb->query('DELETE FROM player.panel_konsept_drop_yedek WHERE yedek_id=?', [$id]);
    $gdb->query('INSERT INTO player.panel_konsept_drop_yedek (yedek_id,mob_vnum,item_vnum,`count`,prob) SELECT ?,mob_vnum,item_vnum,`count`,prob FROM player.drop_default', [$id]);
    $adet = (int) $gdb->query('SELECT COUNT(*) n FROM player.panel_konsept_drop_yedek WHERE yedek_id=?', [$id])->getRow()->n;
    $d = self::durum();
    $onceki = ['bayrak_ham' => [], 'oran' => $d['oran'], 'config' => $d['config']['max'] ?? [], 'drop_adet' => $adet];
    try {
      $sk = model('SistemKontrol_model');
      $onceki['bayrak_ham'] = $sk->ReadValues($gdb);
    } catch (\Throwable $e) {
    }
    // yalniz bu modulun dokundugu bayraklar
    $onceki['bayrak_ham'] = array_intersect_key($onceki['bayrak_ham'], self::bayrakAdlari());
    $pdb->query('INSERT INTO panel_konsept_gecmis (yedek_id,tur,konsept,ad,kullanici,tarih,onceki) VALUES (?,?,?,?,?,NOW(),?)',
      [$id, $tur, $konsept, mb_substr($etiket, 0, 120), self::kullanici(), json_encode($onceki)]);
    return ['ok' => true, 'id' => $id, 'gecmis_id' => (int) $pdb->insertID(), 'drop_adet' => $adet];
  }

  public static function uygula(string $key, array $o): array
  {
    @set_time_limit(180);
    self::tabloHazirla();
    $profil = self::profil($key);
    if (!$profil) {
      return ['ok' => false, 'mesaj' => 'Bilinmeyen konsept'];
    }
    $pdb = Tur2::panelDb();
    $gdb = Tur2::oyunDb();
    $adimlar = [];
    $api = new ControlApi();

    // 1) tam yedek (hicbir sey degismeden once)
    $y = self::yedekAl('Konsept: ' . $profil['ad'], 'uygula', (string) $key, $pdb, $gdb);
    if (empty($y['ok'])) {
      return $y;
    }
    $adimlar[] = 'Tam yedek alındı (' . $y['id'] . '; CONFIG + mob_drop_item.txt + special_item_group.txt + ' . $y['drop_adet'] . ' drop satırı)';
    $uyari = [];

    // 2) plan
    $plan = self::plan($profil, $o, $gdb);
    $yaz = $plan['yaz'];
    $sil = $plan['sil'];

    // 3) CONFIG MAX_LEVEL
    $c = $api->Get('/config_set?set=' . rawurlencode('MAX_LEVEL=' . (int) $profil['max']), 25);
    if (empty($c['ok'])) {
      return ['ok' => false, 'mesaj' => 'CONFIG yazılamadı, hiçbir drop değişmedi: ' . ($c['error'] ?? '?'), 'adimlar' => $adimlar, 'yedek' => $y['id']];
    }
    $adimlar[] = empty($c['changed']) ? 'CONFIG MAX_LEVEL zaten ' . $profil['max'] : 'CONFIG MAX_LEVEL: ' . $profil['max'] . ' (' . count($c['files']) . ' kanal dosyası)';

    // 4) drop_default (tek islem)
    try {
      $gdb->transStart();
      foreach (array_chunk($sil, 400) as $parca) {
        $kosul = [];
        foreach ($parca as $s) {
          $kosul[] = '(mob_vnum=' . (int) $s[0] . ' AND item_vnum=' . (int) $s[1] . ')';
        }
        $gdb->query('DELETE FROM player.drop_default WHERE ' . implode(' OR ', $kosul));
      }
      foreach (array_chunk($yaz, 400) as $parca) {
        $v = [];
        foreach ($parca as $s) {
          $v[] = '(' . (int) $s[0] . ',' . (int) $s[1] . ',1,' . number_format((float) $s[2], 4, '.', '') . ')';
        }
        $gdb->query('INSERT INTO player.drop_default (mob_vnum,item_vnum,`count`,prob) VALUES ' . implode(',', $v));
      }
      $gdb->transComplete();
      if (!$gdb->transStatus()) {
        throw new \RuntimeException('işlem geri alındı');
      }
    } catch (\Throwable $e) {
      return ['ok' => false, 'mesaj' => 'Drop yazılamadı (veritabanı değişmedi): ' . $e->getMessage(), 'adimlar' => $adimlar, 'yedek' => $y['id']];
    }
    Tur3::dropYenile($gdb);
    $adimlar[] = 'Drop: ' . count($sil) . ' satır temizlendi, ' . count($yaz) . ' satır eklendi (drop yenileme bayrağı gönderildi)';

    // 5) special_item_group.txt
    if (!empty($o['special']) && $plan['pasif_vnum']) {
      $s = $api->Post('/konsept_special', ['sil' => $plan['pasif_vnum']], 30);
      if (!empty($s['ok'])) {
        $adimlar[] = 'special_item_group.txt: ' . (int) ($s['silinen'] ?? 0) . ' eşya satırı temizlendi (' . (int) ($s['grup'] ?? 0) . ' grup)';
      } else {
        $uyari[] = 'special_item_group.txt temizlenemedi: ' . ($s['error'] ?? '?');
      }
    }

    // 6) bayraklar + oranlar (rebootsuz)
    try {
      $sk = model('SistemKontrol_model');
      $pairs = [];
      foreach ($profil['bayrak'] as $f => $acik) {
        $it = $sk->Find($f);
        if ($it) {
          $pairs[] = [$f, $sk->ValueFor($it['type'], (bool) $acik)];
        }
      }
      $bayrakSay = 0;
      if ($pairs) {
        $r = (new OyunKomut())->EventFlags($pairs);
        $bayrakSay = (int) ($r['sent'] ?? 0);
        if (empty($r['ok']) && !$bayrakSay) {
          $uyari[] = 'Sistem bayrakları gönderilemedi: ' . ($r['detail'] ?? '?');
        }
      }
      $ga = model('GenelAyarlar_model');
      $or = $ga->ApplyFlags($gdb, array_map('intval', $profil['oran']));
      if (empty($or['ok'])) {
        $uyari[] = 'Oranlar uygulanamadı: ' . $or['msg'];
      }
      $adimlar[] = 'Sistem bayrakları: ' . $bayrakSay . ' bayrak gönderildi; oranlar: ' . (!empty($or['ok']) ? $or['msg'] : 'uygulanamadı');
    } catch (\Throwable $e) {
      $uyari[] = 'Bayrak/oran uygulanamadı: ' . $e->getMessage();
    }

    // 7) drop senkronu dogrula
    $senk = false;
    for ($i = 0; $i < 12; $i++) {
      $b = $gdb->query('SELECT reload_drop FROM player.panel_reload_flag WHERE id=1')->getRow();
      if ($b && (int) $b->reload_drop === 0) {
        $senk = true;
        break;
      }
      usleep(500000);
    }
    $adimlar[] = $senk ? 'mob_drop_item.txt yeniden üretildi, oyun rebootsuz okudu' : 'Drop senkron servisi henüz işlemedi (bayrak bekliyor)';
    if (!$senk) {
      $uyari[] = 'Drop senkron servisi (panel_drop_sync) yanıt vermedi; çalıştığını kontrol edin.';
    }

    $ozet = ['adimlar' => $adimlar, 'uyari' => $uyari];
    $pdb->query('UPDATE panel_konsept_gecmis SET ozet=? WHERE id=?', [json_encode($ozet, JSON_UNESCAPED_UNICODE), $y['gecmis_id']]);
    self::gecmisBudama($pdb, $gdb);
    LogAdd('Oyun konsepti uygulandı: ' . $profil['ad'], 'OyunKonsepti', session('user_id'));
    return ['ok' => true, 'mesaj' => $profil['ad'] . ' uygulandı. Seviye sınırının (CONFIG) geçerli olması için kanallar yeniden başlatılmalıdır.', 'adimlar' => $adimlar, 'uyari' => $uyari, 'yedek' => $y['id'], 'yeniden_baslat' => true];
  }

  /* ------------------------------------------------------------------ gecmis / geri donus */

  public static function gecmis(): array
  {
    self::tabloHazirla();
    $rows = Tur2::panelDb()->query('SELECT id,yedek_id,tur,konsept,ad,kullanici,tarih,ozet,geri_alindi FROM panel_konsept_gecmis ORDER BY id DESC LIMIT ' . self::YEDEK_TUTMA)->getResultArray();
    foreach ($rows as &$r) {
      $z = $r['ozet'] ? json_decode($r['ozet'], true) : null;
      $r['adimlar'] = $z['adimlar'] ?? [];
      unset($r['ozet']);
    }
    return $rows;
  }

  public static function geriDon(int $gecmisId): array
  {
    @set_time_limit(180);
    self::tabloHazirla();
    $pdb = Tur2::panelDb();
    $gdb = Tur2::oyunDb();
    $g = $pdb->query('SELECT * FROM panel_konsept_gecmis WHERE id=?', [$gecmisId])->getRowArray();
    if (!$g) {
      return ['ok' => false, 'mesaj' => 'Kayıt bulunamadı'];
    }
    $id = $g['yedek_id'];
    $adet = (int) $gdb->query('SELECT COUNT(*) n FROM player.panel_konsept_drop_yedek WHERE yedek_id=?', [$id])->getRow()->n;
    if ($adet < 1) {
      return ['ok' => false, 'mesaj' => 'Bu kaydın drop yedeği bulunamadı'];
    }
    $onceki = json_decode((string) $g['onceki'], true) ?: [];
    // geri donusten once mevcut hali de yedekle (geri donus da geri alinabilsin)
    $y = self::yedekAl('Geri dönüş öncesi (' . $id . ')', 'geri', 'geri', $pdb, $gdb);
    if (empty($y['ok'])) {
      return $y;
    }
    $adimlar = ['Geri dönüş öncesi güvenlik yedeği alındı (' . $y['id'] . ')'];
    $uyari = [];
    $api = new ControlApi();
    $r = $api->Get('/konsept_geri?id=' . rawurlencode($id), 30);
    if (empty($r['ok'])) {
      return ['ok' => false, 'mesaj' => 'Sunucu dosyaları geri yüklenemedi: ' . ($r['error'] ?? '?'), 'adimlar' => $adimlar];
    }
    $adimlar[] = 'CONFIG ve special_item_group.txt geri yüklendi (' . (int) $r['geri_yuklenen'] . ' dosya)';
    try {
      $gdb->transStart();
      $gdb->query('DELETE FROM player.drop_default');
      $gdb->query('INSERT INTO player.drop_default (mob_vnum,item_vnum,`count`,prob) SELECT mob_vnum,item_vnum,`count`,prob FROM player.panel_konsept_drop_yedek WHERE yedek_id=?', [$id]);
      $gdb->transComplete();
      if (!$gdb->transStatus()) {
        throw new \RuntimeException('işlem geri alındı');
      }
    } catch (\Throwable $e) {
      return ['ok' => false, 'mesaj' => 'Drop geri yüklenemedi: ' . $e->getMessage(), 'adimlar' => $adimlar];
    }
    Tur3::dropYenile($gdb);
    $adimlar[] = 'Drop tablosu geri yüklendi (' . $adet . ' satır); drop yenileme bayrağı gönderildi';
    try {
      $sk = model('SistemKontrol_model');
      $pairs = [];
      foreach (($onceki['bayrak_ham'] ?? []) as $f => $v) {
        $pairs[] = [$f, (int) $v];
      }
      if ($pairs) {
        $x = (new OyunKomut())->EventFlags($pairs);
        $adimlar[] = 'Sistem bayrakları geri yüklendi (' . (int) ($x['sent'] ?? 0) . ')';
      }
      if (!empty($onceki['oran'])) {
        $or = model('GenelAyarlar_model')->ApplyFlags($gdb, array_map('intval', $onceki['oran']));
        $adimlar[] = 'Oranlar: ' . $or['msg'];
      }
    } catch (\Throwable $e) {
      $uyari[] = 'Bayrak/oran geri yüklenemedi: ' . $e->getMessage();
    }
    $pdb->query('UPDATE panel_konsept_gecmis SET geri_alindi=1 WHERE id=?', [$gecmisId]);
    $pdb->query('UPDATE panel_konsept_gecmis SET ozet=? WHERE id=?', [json_encode(['adimlar' => $adimlar, 'uyari' => $uyari], JSON_UNESCAPED_UNICODE), $y['gecmis_id']]);
    LogAdd('Oyun konsepti geri alındı: kayıt #' . $gecmisId . ' (' . $g['ad'] . ')', 'OyunKonsepti', session('user_id'));
    return ['ok' => true, 'mesaj' => 'Eski yapıya dönüldü. CONFIG seviye sınırı için kanallar yeniden başlatılmalıdır.', 'adimlar' => $adimlar, 'uyari' => $uyari];
  }
}
