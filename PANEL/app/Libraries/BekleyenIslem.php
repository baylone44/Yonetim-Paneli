<?php
namespace App\Libraries;

/**
 * Merkezi "Bekleyen Islemler" kuyrugu.
 *
 * Panelde sunucuyu etkileyen bir ekleme/duzenleme/silme yapildiginda (LogAdd uzerinden) kuyruga
 * bir satir dusurulur. Ilgili sayfanin kendi "Sunucuya Gonder" dugmesi basarili olunca (LogAdd'de
 * "gonderildi" kaydi) o modulun satirlari otomatik "gonderildi" olur. Anasayfadaki toplu
 * "Sunucuya Gonder" her modulun kendi SunucuyaGonder ucunu (8080 tuneli / Kontrol API / OyunKomut
 * zinciri aynen kullanilarak) sirayla calistirir.
 *
 * Tablo: bekleyen_islemler (panel veritabani, ilk kullanimda otomatik olusur).
 */
class BekleyenIslem
{
  const TABLO = 'bekleyen_islemler';

  /**
   * modul => ad, LogAdd baglanti oneki, reload turu (bilgi), sayfanin kendi gonder ucu.
   * Sira, toplu gonderimdeki calisma sirasidir (proto -> canavar -> npc ... -> genel reload).
   */
  const MODULLER = [
    'esya'        => ['ad' => 'Eşya / Proto',        'link' => ['Esya/Index'],                'reload' => 'reload p / proto_yaz', 'uc' => 'Esya/SunucuyaGonder'],
    'canavar'     => ['ad' => 'Canavar / Drop',      'link' => ['Canavar/'],                  'reload' => 'reload p / proto_yaz', 'uc' => 'Canavar/SunucuyaGonder'],
    'yukseltme'   => ['ad' => 'Yükseltme (Refine)',  'link' => ['Yukseltme/'],                'reload' => 'reload p',             'uc' => 'Yukseltme/SunucuyaGonder'],
    'efsun'       => ['ad' => 'Efsun',               'link' => ['Efsun/'],                    'reload' => 'reload p',             'uc' => 'Efsun/SunucuyaGonder'],
    'balikcilik'  => ['ad' => 'Balıkçılık',          'link' => ['Balikcilik/'],               'reload' => 'reload p',             'uc' => 'Balikcilik/SunucuyaGonder'],
    'npc'         => ['ad' => 'NPC Yönetimi',        'link' => ['NPC/'],                      'reload' => 'reload m',             'uc' => 'NPC/SunucuyaGonder'],
    'biyolog'     => ['ad' => 'Biyolog',             'link' => ['Biyolog/'],                  'reload' => 'reload q',             'uc' => 'Biyolog/SunucuyaGonder'],
    'isinlanma'   => ['ad' => 'Işınlanma Yüzüğü',    'link' => ['IsinlanmaYuzugu/'],          'reload' => 'reload q',             'uc' => 'IsinlanmaYuzugu/SunucuyaGonder'],
    'nesnemarket' => ['ad' => 'Nesne Market',        'link' => ['NesneMarket/'],              'reload' => 'reload n',             'uc' => 'NesneMarket/SunucuyaGonder'],
    'baslangic'   => ['ad' => 'Başlangıç Ayarları',  'link' => ['Baslangic/'],                'reload' => 'yayınla',              'uc' => 'Baslangic/SunucuyaGonder'],
    'etkinlik'    => ['ad' => 'Etkinlik Takvimi',    'link' => ['EtkinlikTakvimi/'],          'reload' => 'export',               'uc' => 'EtkinlikTakvimi/SunucuyaGonder'],
    'gm'          => ['ad' => 'GM Yönetimi',         'link' => ['GM/'],                       'reload' => 'reload a',             'uc' => 'GM/SunucuyaGonder'],
  ];

  /** Bu kaliplardan biri varsa kayit "sayfa kendi icinden sunucuya gonderildi" demektir. */
  const GONDERILDI_KALIP = '/sunucuya\s+g[öo]nderildi|gonderildi\b.*reload|\bRELOAD\s+[a-z]\b|\bexport\s+rev=|TXT\s+export|Sunucuya\s+Gönderildi/iu';

  /** Kuyruga alinmayan (anlik / salt okuma) kayitlar */
  const YOKSAY_KALIP = '/^Oyuncu\s+Biyolog|aran[dm]|yedeğe\s+dönüldü/iu';

  /** @var bool */
  private static $hazir = false;

  public static function Db()
  {
    return \Config\Database::connect();
  }

  public static function Hazirla($db = null): void
  {
    if (self::$hazir) return;
    $db = $db ?: self::Db();
    $db->query('CREATE TABLE IF NOT EXISTS `' . self::TABLO . '` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `modul` VARCHAR(32) NOT NULL,
      `modul_adi` VARCHAR(64) NOT NULL,
      `ozet` VARCHAR(500) NOT NULL,
      `reload_turu` VARCHAR(48) NOT NULL DEFAULT \'\',
      `yonetici_id` INT UNSIGNED NOT NULL DEFAULT 0,
      `yonetici_adi` VARCHAR(64) NOT NULL DEFAULT \'\',
      `durum` VARCHAR(12) NOT NULL DEFAULT \'bekliyor\',
      `yontem` VARCHAR(16) NOT NULL DEFAULT \'\',
      `olusma` DATETIME NOT NULL,
      `kapanma` DATETIME NULL DEFAULT NULL,
      PRIMARY KEY (`id`),
      KEY `durum_modul` (`durum`,`modul`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    self::$hazir = true;
  }

  /** Baglanti yolundan modul anahtarini bulur (yoksa null). */
  public static function ModulBul(string $link): ?string
  {
    foreach (self::MODULLER as $anahtar => $m) {
      foreach ($m['link'] as $onek) {
        if (strpos($link, $onek) === 0) return $anahtar;
      }
    }
    return null;
  }

  /**
   * LogAdd kancasi: islem kaydindan kuyruk satiri uretir veya "gonderildi" ise modulu temizler.
   * Asla istisna firlatmaz; asil islemi bozmamali.
   */
  public static function KayittanIsle(string $icerik, string $link, $kullanici): void
  {
    try {
      $modul = self::ModulBul($link);
      if ($modul === null) return;
      if (preg_match(self::GONDERILDI_KALIP, $icerik)) {
        self::Temizle($modul, 'sayfa');
        return;
      }
      if (preg_match(self::YOKSAY_KALIP, $icerik)) return;
      self::Ekle($modul, self::Ozetle($icerik), (int) $kullanici);
    } catch (\Throwable $e) {
      log_message('error', 'BekleyenIslem kanca: ' . $e->getMessage());
    }
  }

  /** Kuyruga satir ekler. Ayni modul + ayni ozet zaten bekliyorsa yalnizca zamani yeniler. */
  public static function Ekle(string $modul, string $ozet, int $yoneticiId = 0, ?string $yoneticiAdi = null): bool
  {
    if (!isset(self::MODULLER[$modul])) return false;
    $db = self::Db();
    self::Hazirla($db);
    $m = self::MODULLER[$modul];
    $ozet = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($ozet))), 0, 480);
    if ($ozet === '') return false;
    $simdi = date('Y-m-d H:i:s');
    $var = $db->query('SELECT id FROM `' . self::TABLO . '` WHERE durum=? AND modul=? AND ozet=? LIMIT 1', ['bekliyor', $modul, $ozet])->getRow();
    if ($var) {
      $db->query('UPDATE `' . self::TABLO . '` SET olusma=?, yonetici_id=?, yonetici_adi=? WHERE id=?',
        [$simdi, $yoneticiId, $yoneticiAdi ?? self::YoneticiAdi($yoneticiId), (int) $var->id]);
      return true;
    }
    return (bool) $db->table(self::TABLO)->insert([
      'modul'        => $modul,
      'modul_adi'    => $m['ad'],
      'ozet'         => $ozet,
      'reload_turu'  => $m['reload'],
      'yonetici_id'  => $yoneticiId,
      'yonetici_adi' => $yoneticiAdi ?? self::YoneticiAdi($yoneticiId),
      'durum'        => 'bekliyor',
      'olusma'       => $simdi,
    ]);
  }

  /** Bir modulun tum bekleyen satirlarini "gonderildi" yapar; etkilenen satir sayisini dondurur. */
  public static function Temizle(string $modul, string $yontem = 'sayfa'): int
  {
    $db = self::Db();
    self::Hazirla($db);
    $db->query('UPDATE `' . self::TABLO . '` SET durum=?, yontem=?, kapanma=? WHERE durum=? AND modul=?',
      ['gonderildi', $yontem, date('Y-m-d H:i:s'), 'bekliyor', $modul]);
    return (int) $db->affectedRows();
  }

  /** Tek satiri listeden cikarir (sunucuya gonderilmez). */
  public static function Cikar(int $id): bool
  {
    $db = self::Db();
    self::Hazirla($db);
    $db->query('UPDATE `' . self::TABLO . '` SET durum=?, yontem=?, kapanma=? WHERE id=? AND durum=?',
      ['cikarildi', 'elle', date('Y-m-d H:i:s'), $id, 'bekliyor']);
    return $db->affectedRows() > 0;
  }

  public static function Liste(): array
  {
    $db = self::Db();
    self::Hazirla($db);
    return $db->query('SELECT id, modul, modul_adi, ozet, reload_turu, yonetici_adi, olusma FROM `' . self::TABLO
      . '` WHERE durum=? ORDER BY olusma DESC, id DESC LIMIT 500', ['bekliyor'])->getResultArray();
  }

  public static function Say(): int
  {
    try {
      $db = self::Db();
      self::Hazirla($db);
      return (int) $db->query('SELECT COUNT(*) n FROM `' . self::TABLO . '` WHERE durum=?', ['bekliyor'])->getRow()->n;
    } catch (\Throwable $e) {
      return 0;
    }
  }

  /**
   * Toplu gonderim. Bekleyen her modulun kendi SunucuyaGonder ucunu (ayni oturumla, yerel dongu
   * istegi) sirayla cagirir; basarili olanlari kuyruktan dusurur.
   *
   * @param callable|null $cagri  function(string $uc): array{ok:bool,msg:string}  (test icin enjekte edilebilir)
   * @return array{ok:bool,sonuclar:array,msg:string}
   */
  public static function HepsiniGonder(?callable $cagri = null): array
  {
    $db = self::Db();
    self::Hazirla($db);
    @set_time_limit(600);
    $bekleyen = [];
    foreach (self::Liste() as $r) $bekleyen[$r['modul']][] = (int) $r['id'];
    if (!$bekleyen) return ['ok' => true, 'sonuclar' => [], 'msg' => 'Bekleyen işlem yok.'];

    $cagri = $cagri ?: [self::class, 'UcCagir'];
    $sonuclar = [];
    $basarili = 0;
    foreach (self::MODULLER as $anahtar => $m) {
      if (empty($bekleyen[$anahtar])) continue;
      try {
        $r = $cagri($m['uc']);
      } catch (\Throwable $e) {
        $r = ['ok' => false, 'msg' => $e->getMessage()];
      }
      $ok = !empty($r['ok']);
      if ($ok) {
        $basarili++;
        $ids = implode(',', array_map('intval', $bekleyen[$anahtar]));
        // alt istek LogAdd ile zaten kapatmis olabilir; yontemi "toplu" olarak isaretle
        $db->query("UPDATE `" . self::TABLO . "` SET durum='gonderildi', yontem='toplu', kapanma=COALESCE(kapanma, ?) WHERE id IN ($ids)", [date('Y-m-d H:i:s')]);
      }
      $sonuclar[] = [
        'modul' => $anahtar, 'ad' => $m['ad'], 'adet' => count($bekleyen[$anahtar]),
        'ok' => $ok, 'msg' => (string) ($r['msg'] ?? ''),
      ];
    }
    $toplam = count($sonuclar);
    return [
      'ok'       => $basarili === $toplam,
      'sonuclar' => $sonuclar,
      'msg'      => $basarili === $toplam
        ? $toplam . ' modülün tamamı sunucuya gönderildi.'
        : $basarili . '/' . $toplam . ' modül gönderildi; başarısız olanlar listede bekliyor.',
    ];
  }

  /**
   * Modulun kendi SunucuyaGonder ucunu, mevcut yonetici oturumuyla yerel (127.0.0.1) POST olarak
   * cagirir. Uclarin kendi yetki/CSRF/log mantigi aynen calisir.
   * @return array{ok:bool,msg:string}
   */
  public static function UcCagir(string $uc): array
  {
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $port = (int) ($_SERVER['SERVER_PORT'] ?? 80);
    $path = rtrim((string) (parse_url(base_url(), PHP_URL_PATH) ?: '/'), '/') . '/' . $uc;
    $cookies = [];
    foreach ($_COOKIE as $k => $v) $cookies[] = $k . '=' . rawurlencode((string) $v);
    $csrfAd = csrf_token();
    $govde = http_build_query([$csrfAd => csrf_hash()]);
    $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 5);
    if (!$fp) return ['ok' => false, 'msg' => 'Yerel panel bağlantısı kurulamadı (' . $errstr . ')'];
    stream_set_timeout($fp, 240);
    $istek = "POST {$path} HTTP/1.0\r\nHost: " . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "\r\n"
      . "Cookie: " . implode('; ', $cookies) . "\r\n"
      . "X-Requested-With: XMLHttpRequest\r\nAccept: application/json\r\n"
      . "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($govde) . "\r\nConnection: close\r\n\r\n" . $govde;
    fwrite($fp, $istek);
    $ham = '';
    while (!feof($fp)) {
      $c = fread($fp, 8192);
      if ($c === false || $c === '') break;
      $ham .= $c;
    }
    fclose($fp);
    $parca = explode("\r\n\r\n", $ham, 2);
    $kod = preg_match('#^HTTP/\S+\s+(\d{3})#', $parca[0], $mm) ? (int) $mm[1] : 0;
    $json = json_decode(trim($parca[1] ?? ''), true);
    if (!is_array($json)) {
      return ['ok' => false, 'msg' => 'Beklenmeyen yanıt (HTTP ' . $kod . ')'];
    }
    return self::YanitDegerlendir($json);
  }

  /** Modullerin farkli yanit bicimlerini (ok / type / success) ortak sonuca cevirir. */
  public static function YanitDegerlendir(array $j): array
  {
    $ok = (isset($j['ok']) && $j['ok'] === true)
      || (($j['type'] ?? '') === 'success')
      || (($j['status'] ?? '') === 'success')
      || (isset($j['success']) && $j['success'] === true);
    foreach (['msg', 'message', 'success', 'error'] as $k) {
      if (isset($j[$k]) && is_string($j[$k]) && $j[$k] !== '') { $msg = $j[$k]; break; }
    }
    return ['ok' => $ok, 'msg' => trim(strip_tags(str_replace('<br>', ' | ', (string) ($msg ?? ''))))];
  }

  /** Teknik / ASCII log metinlerini daha okunur Turkce ozete cevirir. */
  public static function Ozetle(string $t): string
  {
    $t = trim($t);
    $kural = [
      '/^Baslangic job=(\d+) ayar/i'                        => 'Başlangıç ayarı güncellendi (meslek $1)',
      '/^Baslangic item job=(\d+) vnum=(\d+)/i'             => 'Başlangıç eşyası düzenlendi: meslek $1, eşya ($2)',
      '/^Baslangic item silindi id=(\d+)/i'                 => 'Başlangıç eşyası silindi (kayıt #$1)',
      '/^Baslangic otomatik kusan id=(\d+) => (\S+)/i'      => 'Başlangıç eşyası otomatik kuşanma değişti (kayıt #$1 → $2)',
      '/^Baslangic skill job=(\d+) vnum=(\d+) lv=(\d+)/i'   => 'Başlangıç becerisi düzenlendi: meslek $1, beceri ($2), seviye $3',
      '/^Baslangic skill silindi id=(\d+)/i'                => 'Başlangıç becerisi silindi (kayıt #$1)',
      '/^EtkinlikTakvimi kaydet id=(\d+)/i'                 => 'Etkinlik takvimi kaydı eklendi/güncellendi (#$1)',
      '/^EtkinlikTakvimi sil id=(\d+)/i'                    => 'Etkinlik takvimi kaydı silindi (#$1)',
      '/^Canavar kopyalandi: (\d+) -> (\d+) \((.*)\)/i'     => 'Canavar kopyalandı: ($1) → ($2) $3',
      '/^Esya kopyalandi\/yeni: (\d+) -> (\d+) \((.*)\)/i'  => 'Eşya kopyalandı/yeni eklendi: ($1) → ($2) $3',
      '/^Esya set toplu duzenleme \((\d+) esya\)/i'         => 'Eşya set toplu düzenleme ($1 eşya)',
      '/^Esya toplu fiyat: (\d+) esya/i'                    => 'Eşya toplu fiyat güncellemesi ($1 eşya)',
    ];
    foreach ($kural as $kalip => $yerine) {
      if (preg_match($kalip, $t)) return preg_replace($kalip, $yerine, $t);
    }
    return $t;
  }

  public static function YoneticiAdi(int $id): string
  {
    if ($id <= 0) return 'Sistem';
    try {
      if (function_exists('GetFileCache')) {
        $c = GetFileCache('KullaniciBilgileri-' . $id);
        if ($c && !empty($c->user_name)) return (string) $c->user_name;
      }
      $r = self::Db()->query('SELECT user_name FROM users WHERE user_id=? LIMIT 1', [$id])->getRow();
      if ($r && isset($r->user_name)) return (string) $r->user_name;
    } catch (\Throwable $e) {}
    return 'Yönetici #' . $id;
  }
}
