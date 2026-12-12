<?php
/**
 * Merkezi sunucu yapilandirmasi (writable/server_config.php) okuyucu / yazici.
 * CodeIgniter'dan bagimsizdir: Settings.php, install.php ve panel ayni sinifi kullanir.
 */
class ServerConfig
{
  /** Yapilandirma dosyasinin yolu */
  public static function path(): string
  {
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'server_config.php';
  }

  public static function exists(): bool
  {
    return is_file(self::path());
  }

  /** Dosya yokken kullanilan tarafsiz (bos) varsayilanlar */
  public static function defaults(): array
  {
    return [
      'SiteUrl'              => 'http://localhost',
      'ENVIRONMENT'          => 'production',
      // Saat dilimi: bos = PHP varsayilani / MySQL sunucu saati. Sihirbaz hosting-VDS farkini olcup doldurur.
      'TimeZone'             => '',
      'DbTimeZone'           => '',
      // Panel (hosting) MySQL
      'SqlHost'              => 'localhost',
      'SqlPort'              => 3306,
      'SqlTable'             => 'metin2_panel',
      'SqlUser'              => 'root',
      'SqlPassword'          => '',
      // Web Market (Hira oyuncu sitesi) MySQL - bos birakilirsa panel DB kullanilir
      'WebshopDbHost'        => '',
      'WebshopDbPort'        => '',
      'WebshopDbName'        => '',
      'WebshopDbUser'        => '',
      'WebshopDbPass'        => '',
      // Oyun sunucusu (FreeBSD) MySQL
      'Metin2Host'           => '127.0.0.1',
      'Metin2DbPort'         => 3306,
      'Metin2DbName'         => 'player',
      'Metin2User'           => 'root',
      'Metin2Password'       => '',
      // FreeBSD Kontrol API ve terminal
      'GameDir'              => '/usr/game',
      'SERVER_CONTROL_PORT'  => 19501,
      'SERVER_CONTROL_TOKEN' => '',
      'FREEBSD_TERM_PORT'    => 19502,
      'FREEBSD_TERM_TOKEN'   => '',
      'FREEBSD_TERM_ENABLED' => 1,      // FreeBSD Terminal yetkisi (1 = acik; sihirbaz yeni kurulumlarda 1 yazar)
      // P2P
      'p2pStatus'            => 1,
      'p2pHost'              => '127.0.0.1',
      'p2pPassword'          => '',
      'p2pPorts'             => ['13099', '12002', '12102', '12202', '12302'],
      'p2pStatistics'        => 1,
      'p2pChannel'           => ['12002', '12102', '12202', '12302'],
      // Otonom files kesfi (kurulum sihirbazi / Sistem Doktoru > Filesi Yeniden Tara yazar)
      'GameCharset'          => 'latin5',      // oyun veritabani baglanti karakter seti (Turkce karakter kalkani)
      'BakiyeSutunu'         => 'cash',        // account.account bakiye sutunu (Nesne Market): cash | coins | ep | dragon_coin
      'HwidSutunu'           => 'mac',         // account.account HWID sutunu: mac | hwid | hdd_serial
      'ApiMod'               => 'tcp',         // tcp | ssh (SSH yedek tuneli)
      'SshPort'              => 22,
      'SunucuAdi'            => 'Sunucu',
      // Source / Derleme yollari
      'SrcDir'               => '',
      'SrcGameDir'           => '',
      'SrcDbDir'             => '',
      'MenuModulGizle'       => 1,         // kesifte kurulu bulunmayan ozel moduller sol menude gizlenir
    ];
  }

  /** Varsayilanlarin ustune dosyadaki degerleri bindirir */
  public static function load(): array
  {
    $cfg = self::defaults();
    if (self::exists()) {
      $file = @include self::path();
      if (is_array($file)) {
        foreach ($file as $k => $v) {
          $cfg[$k] = $v;
        }
      }
    }
    return $cfg;
  }

  /** Verilen anahtarlari mevcut yapilandirmayla birlestirip atomik olarak yazar */
  public static function update(array $changes): bool
  {
    return self::save(array_merge(self::load(), $changes));
  }

  public static function save(array $cfg): bool
  {
    $path = self::path();
    $dir  = dirname($path);
    if (!is_dir($dir) || !is_writable($dir)) {
      return false;
    }
    $known = self::defaults();
    $out = [];
    foreach ($known as $k => $def) {
      $out[$k] = array_key_exists($k, $cfg) ? $cfg[$k] : $def;
    }
    $code  = "<?php\n";
    $code .= "// Panel merkezi sunucu yapilandirmasi. Kurulum sihirbazi ve panel ayarlari tarafindan yazilir.\n";
    $code .= "// Bu dosya sifre ve token icerir: web'den erisime kapali writable/ klasorunde kalmalidir.\n";
    $code .= "return " . var_export($out, true) . ";\n";
    $tmp = $path . '.tmp' . getmypid();
    if (file_put_contents($tmp, $code, LOCK_EX) === false) {
      return false;
    }
    @chmod($tmp, 0640);
    if (!@rename($tmp, $path)) {
      // Windows'ta hedef varken rename basarisiz olabilir
      $ok = @copy($tmp, $path);
      @unlink($tmp);
      return $ok;
    }
    if (function_exists('opcache_invalidate')) {
      @opcache_invalidate($path, true);
    }
    return true;
  }

  public static function controlUrl(array $cfg): string
  {
    return 'http://' . $cfg['Metin2Host'] . ':' . (int) $cfg['SERVER_CONTROL_PORT'];
  }
}
