<?php
namespace App\Libraries;

/**
 * AI Sistem Doktoru cekirdegi.
 * - Tarama bolumleri: sunucu, panel_db, oyun_db, api, log   (her biri bagimsiz calisir)
 * - Onarim: onar($id)  (her onarim yapilandirmayi once yedekler)
 * - Kural motoru: sohbet() ; API anahtari varsa Gemini/OpenAI yanitiyla desteklenir, yoksa tamamen yerel calisir.
 * CodeIgniter'a bagimli degildir (CLI'dan da test edilebilir). PHP 7.4 uyumlu.
 */
class SistemDoktoru
{
  const BOLUMLER = [
    'sunucu'   => 'Sunucu ve PHP ortamı',
    'panel_db' => 'Panel veritabanı (MySQL)',
    'oyun_db'  => 'Oyun veritabanı (MySQL)',
    'api'      => 'Oyun Kontrol API, HTTP tüneli ve portlar',
    'log'      => 'Son hata kayıtları (writable/logs)',
  ];

  /** @var array */ private $cfg;
  /** @var array */ private $ai;
  /** @var array */ private $ctx;
  /** @var string */ private $root;

  public function __construct(?array $cfg = null, ?array $ai = null, array $ctx = [])
  {
    $this->root = dirname(__DIR__, 2);
    require_once $this->root . '/app/Config/ServerConfig.php';
    if (!class_exists('WizardTools', false)) {
      require_once $this->root . '/app/Config/WizardTools.php';
    }
    $this->cfg = $cfg ?? \ServerConfig::load();
    $this->ai  = $ai ?? ['saglayici' => 'yok', 'anahtar' => '', 'model' => ''];
    $this->ctx = $ctx;
  }

  /** AI ayarlari (settings tablosu; yalniz CodeIgniter icinde). Anahtar tarayiciya asla geri verilmez. */
  public static function ayarOku(): array
  {
    $out = ['saglayici' => 'yok', 'anahtar' => '', 'model' => ''];
    try {
      $db = \Config\Database::connect();
      $m = model('Ayar_model');
      $s = $m->AyarCek('aiSaglayici', $db);
      $k = $m->AyarCek('aiApiKey', $db);
      $o = $m->AyarCek('aiModel', $db);
      $out['saglayici'] = in_array($s->setting_content ?? '', ['gemini', 'openai'], true) ? $s->setting_content : 'yok';
      $out['anahtar'] = (string) ($k->setting_content ?? '');
      $out['model'] = (string) ($o->setting_content ?? '');
    } catch (\Throwable $e) {
      log_message('error', 'SistemDoktoru ayarOku: ' . $e->getMessage());
    }
    return $out;
  }

  public static function olustur(array $ctx = []): self
  {
    return new self(null, self::ayarOku(), $ctx);
  }

  // ======================================================================= yardimcilar
  private function it(string $id, string $baslik, string $durum, string $mesaj, string $cozum = '', string $onar = '', string $onarEtiket = ''): array
  {
    return ['id' => $id, 'baslik' => $baslik, 'durum' => $durum, 'mesaj' => $mesaj, 'cozum' => $cozum, 'onar' => $onar, 'onar_etiket' => $onarEtiket];
  }

  /** Sifre/token/anahtar benzeri degerleri maskeler (ekrana ve AI'a gitmeden once). */
  public static function maske(string $s): string
  {
    $s = preg_replace('/("?(?:password|passwd|pass|pwd|token|secret|api[_-]?key|SqlPassword|Metin2Password)"?\s*[:=>]+\s*)(["\']?)[^"\',\s}\)]+/i', '$1$2***', $s);
    $s = preg_replace('/using password: (YES|NO)/i', 'using password: $1', $s);
    return $s;
  }

  private function ms2(): float { return microtime(true); }

  /** Zaman asimli mysqli baglantisi. @return array [mysqli|null, hata_no, hata_metni, ms] */
  private function baglan(string $host, int $port, string $user, string $pass, string $db = ''): array
  {
    mysqli_report(MYSQLI_REPORT_OFF);
    $t0 = $this->ms2();
    $m = mysqli_init();
    $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
    @$m->real_connect($host, $user, $pass, $db === '' ? null : $db, $port);
    $ms = (int) round(($this->ms2() - $t0) * 1000);
    if ($m->connect_errno) {
      return [null, (int) $m->connect_errno, (string) $m->connect_error, $ms];
    }
    $m->set_charset('utf8mb4');
    return [$m, 0, '', $ms];
  }

  private function dbHataAciklama(int $no, string $err, string $kim): array
  {
    // [mesaj, cozum]
    if ($no === 1045) {
      return ["Kullanıcı adı/şifre reddedildi ($kim).", "Şifre yanlış ya da kullanıcının bu adresten girişi kapalı. Ayarlar > Taşıma ve Kurulum'dan şifreyi güncelleyin veya MySQL'de yetki verin:\nGRANT ALL ON *.* TO 'kullanici'@'%' IDENTIFIED BY 'sifre'; FLUSH PRIVILEGES;"];
    }
    if ($no === 1049) {
      return ["Veritabanı bulunamadı ($kim).", 'Veritabanı adı yanlış olabilir ya da kurulum yapılmamış. Adı kontrol edin; panel veritabanı için "Otomatik Onar" sihirbaz şemasını yükler.'];
    }
    if ($no === 2002 || $no === 2003 || $no === 2006) {
      return ["MySQL sunucusuna ulaşılamıyor ($kim): $err", "MySQL kapalı, adres/port yanlış ya da güvenlik duvarı engelliyor olabilir.\nYerelde XAMPP: C:\\xampp\\xampp-control.exe > MySQL > Start.\nUzak (FreeBSD) sunucuda: service mysql-server status ; sockstat -4 -l | grep 3306 ; my.cnf içinde bind-address=0.0.0.0 olmalı."];
    }
    return [$kim . ': ' . self::maske($err), 'Hata metnini Sohbet bölümüne yapıştırın, adım adım çözüm sunulur.'];
  }

  private function yapilandirmaYedekle(): string
  {
    $dir = $this->root . '/writable/backups/ai_doktor';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $dst = $dir . '/server_config_' . date('Ymd_His') . '_' . substr(str_replace('.', '', (string) microtime(true)), -4) . '.php';
    @copy(\ServerConfig::path(), $dst);
    return is_file($dst) ? $dst : '';
  }

  private function yapilandirmaGuncelle(array $deg): bool
  {
    $this->yapilandirmaYedekle();
    $ok = \ServerConfig::update($deg);
    if ($ok) { $this->cfg = \ServerConfig::load(); }
    return $ok;
  }

  private function yazilabilirMi(string $dir): bool
  {
    if (!is_dir($dir)) { return false; }
    $f = $dir . '/.sd_test_' . getmypid();
    $ok = @file_put_contents($f, '1') !== false;
    if ($ok) { @unlink($f); }
    return $ok;
  }

  // ======================================================================= tarama
  public function tara(string $bolum): array
  {
    if (!isset(self::BOLUMLER[$bolum])) {
      return ['bolum' => $bolum, 'baslik' => $bolum, 'items' => [$this->it('bilinmeyen', 'Bilinmeyen bölüm', 'bad', 'Geçersiz tarama bölümü.')]];
    }
    $fn = 'tara_' . $bolum;
    try {
      $items = $this->$fn();
    } catch (\Throwable $e) {
      $items = [$this->it($bolum . '_istisna', 'Tarama hatası', 'bad', 'Bu bölüm taranırken beklenmeyen hata: ' . self::maske($e->getMessage()))];
    }
    return ['bolum' => $bolum, 'baslik' => self::BOLUMLER[$bolum], 'items' => $items];
  }

  // ----------------------------------------------------------------------- 1) sunucu & PHP
  private function tara_sunucu(): array
  {
    $o = [];
    $v = PHP_VERSION;
    $o[] = $this->it('sunucu_php', 'PHP sürümü', version_compare($v, '7.4.0', '>=') ? 'ok' : (version_compare($v, '7.3.0', '>=') ? 'warn' : 'bad'),
      'PHP ' . $v . ' (' . PHP_SAPI . ')', version_compare($v, '7.4.0', '>=') ? '' : 'Panel en az PHP 7.3 ister; 7.4+ önerilir.');

    // eklentiler
    $zorunlu = ['mysqli' => 'MySQL bağlantısı', 'mbstring' => 'Türkçe karakterler', 'json' => 'JSON', 'intl' => 'CodeIgniter 4 (zorunlu)', 'openssl' => 'Şifreleme / HTTPS'];
    $onerilen = ['curl' => 'AI ve webhook istekleri', 'zip' => 'Taşıma paketi / Otopack ZIP', 'gd' => 'Resim/ikon işlemleri', 'fileinfo' => 'Dosya türü denetimi'];
    $eksikZ = array_values(array_filter(array_keys($zorunlu), function ($e) { return !extension_loaded($e); }));
    $eksikO = array_values(array_filter(array_keys($onerilen), function ($e) { return !extension_loaded($e); }));
    $ini = php_ini_loaded_file() ?: 'php.ini';
    $iniCozum = 'php.ini dosyası: ' . $ini . "\n";
    foreach (array_merge($eksikZ, $eksikO) as $e) { $iniCozum .= "extension=$e   (başındaki ; işaretini kaldırın)\n"; }
    $iniCozum .= 'Sonra Apache\'yi yeniden başlatın (XAMPP Control Panel > Apache > Stop/Start).';
    if ($eksikZ) {
      $o[] = $this->it('sunucu_ext_zorunlu', 'PHP eklentileri (zorunlu)', 'bad', 'Eksik: ' . implode(', ', $eksikZ), $iniCozum);
    } else {
      $o[] = $this->it('sunucu_ext_zorunlu', 'PHP eklentileri (zorunlu)', 'ok', 'Hepsi yüklü: ' . implode(', ', array_keys($zorunlu)));
    }
    $o[] = $eksikO
      ? $this->it('sunucu_ext_onerilen', 'PHP eklentileri (önerilen)', 'warn', 'Eksik: ' . implode(', ', $eksikO) . ' — ilgili özellikler çalışmayabilir.', $iniCozum)
      : $this->it('sunucu_ext_onerilen', 'PHP eklentileri (önerilen)', 'ok', 'Hepsi yüklü: ' . implode(', ', array_keys($onerilen)));

    // writable izinleri
    $dizinler = ['writable', 'writable/cache', 'writable/session', 'writable/logs', 'writable/backups', 'writable/otopack', 'writable/tasima', 'writable/wizard', 'writable/panel_backups'];
    $sorunlu = [];
    foreach ($dizinler as $d) {
      $p = $this->root . '/' . $d;
      if (!is_dir($p)) { $sorunlu[] = $d . ' (yok)'; }
      elseif (!$this->yazilabilirMi($p)) { $sorunlu[] = $d . ' (yazılamıyor)'; }
    }
    $o[] = $sorunlu
      ? $this->it('sunucu_yazma', 'writable/ yazma izinleri', 'bad', 'Sorunlu: ' . implode(', ', $sorunlu), "Linux/FreeBSD: chown -R www:www writable && chmod -R 775 writable\nWindows (XAMPP): klasöre sağ tık > Özellikler > Güvenlik > Users için 'Değiştir' izni.", 'dizin_olustur', 'Eksik dizinleri oluştur ve izinleri düzelt')
      : $this->it('sunucu_yazma', 'writable/ yazma izinleri', 'ok', count($dizinler) . ' dizin yazılabilir.');

    $cfgYol = \ServerConfig::path();
    $cfgOk = is_file($cfgYol) && is_writable($cfgYol);
    $o[] = $cfgOk
      ? $this->it('sunucu_cfg', 'server_config.php', 'ok', 'Var ve yazılabilir (Ayarlar değişiklikleri kaydedilebilir).')
      : $this->it('sunucu_cfg', 'server_config.php', is_file($cfgYol) ? 'warn' : 'bad', is_file($cfgYol) ? 'Dosya salt-okunur; Ayarlar üzerinden yapılandırma kaydedilemez.' : 'Dosya yok; kurulum sihirbazı çalıştırılmamış.', 'Dosyaya yazma izni verin veya /install.php sihirbazını çalıştırın.');

    // baseURL uyumu
    $host = (string) ($this->ctx['host'] ?? '');
    if ($host === '') {
      $o[] = $this->it('sunucu_baseurl', 'baseURL uyumu', 'info', 'Komut satırı: tarayıcı adresi bilinmediği için karşılaştırılamadı. Yapılandırma: ' . $this->cfg['SiteUrl']);
    } else {
      $beklenen = $this->beklenenSiteUrl();
      $a = parse_url((string) $this->cfg['SiteUrl']);
      $b = parse_url($beklenen);
      $ah = strtolower((string) ($a['host'] ?? '')); $bh = strtolower((string) ($b['host'] ?? ''));
      $ap = (int) ($a['port'] ?? (($a['scheme'] ?? 'http') === 'https' ? 443 : 80));
      $bp = (int) ($b['port'] ?? (($b['scheme'] ?? 'http') === 'https' ? 443 : 80));
      if ($ah === $bh && $ap === $bp) {
        $sch = ($a['scheme'] ?? '') !== ($b['scheme'] ?? '');
        $o[] = $sch
          ? $this->it('sunucu_baseurl', 'baseURL uyumu', 'warn', 'Adres aynı ama protokol farklı: yapılandırma ' . $this->cfg['SiteUrl'] . ', tarayıcı ' . $beklenen . ' (karışık içerik/yönlendirme döngüsü olabilir).', '', 'baseurl_duzelt', 'baseURL\'yi tarayıcı adresine eşitle')
          : $this->it('sunucu_baseurl', 'baseURL uyumu', 'ok', 'Yapılandırma ile tarayıcı adresi uyumlu: ' . $this->cfg['SiteUrl']);
      } else {
        $o[] = $this->it('sunucu_baseurl', 'baseURL uyumu', 'bad', 'Uyumsuz! Yapılandırmadaki SiteUrl: ' . $this->cfg['SiteUrl'] . ' — şu an girilen adres: ' . $beklenen . '. CSS/JS/AJAX yolları kırılabilir.', '', 'baseurl_duzelt', 'baseURL\'yi tarayıcı adresine eşitle');
      }
    }

    // ortam
    $env = (string) $this->cfg['ENVIRONMENT'];
    $yerel = $host === '' || preg_match('/^(localhost|127\.0\.0\.1|\[::1\]|.*\.(local|test|localhost))(:\d+)?$/i', $host);
    if ($env !== 'production' && !$yerel) {
      $o[] = $this->it('sunucu_ortam', 'Çalışma ortamı', 'warn', "ENVIRONMENT = $env: canlı sitede hata ayrıntıları ziyaretçilere görünebilir.", '', 'ortam_production', 'Ortamı production yap');
    } else {
      $o[] = $this->it('sunucu_ortam', 'Çalışma ortamı', 'ok', "ENVIRONMENT = $env" . ($yerel ? ' (yerel geliştirme)' : ''));
    }

    // OPcache
    if (!function_exists('opcache_get_status') || !ini_get('opcache.enable')) {
      $o[] = $this->it('sunucu_opcache', 'OPcache', 'info', 'Kapalı veya yüklü değil (sorun değil; yalnızca hız farkı yaratır).');
    } else {
      $st = @opcache_get_status(false);
      $vt = (int) ini_get('opcache.validate_timestamps');
      $kul = $st ? round(($st['memory_usage']['used_memory'] ?? 0) / max(1, ($st['memory_usage']['used_memory'] ?? 0) + ($st['memory_usage']['free_memory'] ?? 1)) * 100) : 0;
      $kayip = $st ? round((float) ($st['memory_usage']['current_wasted_percentage'] ?? 0), 1) : 0;
      if (!$vt) {
        $o[] = $this->it('sunucu_opcache', 'OPcache', 'warn', 'validate_timestamps kapalı: dosya değişiklikleri sıfırlanana kadar görünmez.', 'php.ini: opcache.validate_timestamps=1 ve opcache.revalidate_freq=2', 'opcache_sifirla', 'OPcache\'i şimdi sıfırla');
      } elseif ($kul > 90 || $kayip > 10) {
        $o[] = $this->it('sunucu_opcache', 'OPcache', 'warn', "Bellek %$kul dolu, %$kayip boşa harcanmış.", 'php.ini: opcache.memory_consumption=256', 'opcache_sifirla', 'OPcache\'i şimdi sıfırla');
      } else {
        $o[] = $this->it('sunucu_opcache', 'OPcache', 'ok', "Açık, bellek kullanımı %$kul, eski dosya zaman damgası denetimi açık.");
      }
    }

    // limitler
    $bayt = function ($s) { $s = trim((string) $s); $n = (float) $s; $u = strtolower(substr($s, -1)); return $u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)); };
    $zayif = [];
    $ml = $bayt(ini_get('memory_limit'));
    if ($ml > 0 && $ml < 128 * 1048576) { $zayif[] = 'memory_limit=' . ini_get('memory_limit') . ' (en az 128M)'; }
    if ($bayt(ini_get('upload_max_filesize')) < 64 * 1048576) { $zayif[] = 'upload_max_filesize=' . ini_get('upload_max_filesize') . ' (Otopack yüklemeleri için 64M+)'; }
    if ($bayt(ini_get('post_max_size')) < 64 * 1048576) { $zayif[] = 'post_max_size=' . ini_get('post_max_size') . ' (64M+)'; }
    $o[] = $zayif
      ? $this->it('sunucu_limit', 'PHP limitleri', 'warn', implode('; ', $zayif), "php.ini:\nmemory_limit=256M\nupload_max_filesize=256M\npost_max_size=256M\nmax_execution_time=300")
      : $this->it('sunucu_limit', 'PHP limitleri', 'ok', 'memory_limit=' . ini_get('memory_limit') . ', upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size'));

    $bos = @disk_free_space($this->root . '/writable');
    if ($bos !== false) {
      $gb = round($bos / 1073741824, 1);
      $o[] = $this->it('sunucu_disk', 'Disk alanı', $bos < 100 * 1048576 ? 'bad' : ($bos < 1073741824 ? 'warn' : 'ok'), "Boş alan: $gb GB", $bos < 1073741824 ? 'Eski yedekleri (_yedek, writable/backups) ve logları temizleyin.' : '');
    }
    return $o;
  }

  private function beklenenSiteUrl(): string
  {
    $host = (string) ($this->ctx['host'] ?? 'localhost');
    $sch = !empty($this->ctx['https']) ? 'https' : 'http';
    $base = rtrim(str_replace('\\', '/', dirname((string) ($this->ctx['script'] ?? '/index.php'))), '/');
    return $sch . '://' . $host . $base;
  }

  // ----------------------------------------------------------------------- 2) panel DB
  private function tara_panel_db(): array
  {
    $c = $this->cfg;
    $o = [];
    list($m, $no, $err, $ms) = $this->baglan((string) $c['SqlHost'], (int) $c['SqlPort'], (string) $c['SqlUser'], (string) $c['SqlPassword'], (string) $c['SqlTable']);
    if (!$m) {
      list($mesaj, $cozum) = $this->dbHataAciklama($no, $err, 'Panel MySQL ' . $c['SqlHost'] . ':' . $c['SqlPort']);
      $onar = '';
      if ($no === 1049) { $onar = 'panel_db_olustur'; }
      $o[] = $this->it('panel_db_baglanti', 'Panel MySQL bağlantısı', 'bad', $mesaj, $cozum, $onar, $onar ? 'Veritabanını oluştur ve şemayı yükle' : '');
      return $o;
    }
    $o[] = $this->it('panel_db_baglanti', 'Panel MySQL bağlantısı', 'ok', 'MySQL ' . $m->server_info . ' — ' . $c['SqlHost'] . ':' . $c['SqlPort'] . '/' . $c['SqlTable'] . " ($ms ms)");

    // tablolar
    $beklenen = $this->panelTablolari();
    $var = [];
    $r = $m->query('SHOW TABLES');
    while ($r && ($row = $r->fetch_row())) { $var[] = strtolower($row[0]); }
    $eksik = array_values(array_filter($beklenen, function ($t) use ($var) { return !in_array(strtolower($t), $var, true); }));
    $o[] = $eksik
      ? $this->it('panel_db_tablo', 'Panel tabloları', 'bad', 'Eksik tablo: ' . implode(', ', $eksik), 'sql/panel_schema.sql dosyasını phpMyAdmin ile içe aktarın.', is_file(\WizardTools::panelSqlPath()) ? 'tablo_olustur' : '', 'Eksik tabloları oluştur')
      : $this->it('panel_db_tablo', 'Panel tabloları', 'ok', count($beklenen) . ' tablonun tamamı mevcut.');

    $o[] = $this->saatItem($m, 'panel_db_saat', 'Panel');
    $m->close();
    return $o;
  }

  private function panelTablolari(): array
  {
    $t = [];
    $sql = \WizardTools::panelSqlPath();
    if (is_file($sql)) {
      foreach (file($sql) as $satir) {
        if (preg_match('/^CREATE TABLE IF NOT EXISTS `([^`]+)`/', $satir, $mm)) { $t[] = $mm[1]; }
      }
    }
    return $t ?: ['users', 'settings', 'logs', 'login_attempts'];
  }

  private function saatItem(\mysqli $m, string $id, string $kim): array
  {
    $p = \WizardTools::timeProbe($m);
    if (empty($p['ok'])) { return $this->it($id, "$kim saat farkı", 'warn', 'MySQL saati okunamadı.'); }
    $skew = abs((int) $p['skew_sec']);
    if ($skew > 120) {
      return $this->it($id, "$kim saat farkı", 'bad', "Gerçek saat farkı $skew sn: " . $p['msg'], "Sunucu saati yanlış. Linux/FreeBSD: ntpdate -u pool.ntp.org ; sysrc ntpd_enable=YES ; service ntpd start\nWindows: Ayarlar > Saat > Şimdi eşitle.");
    }
    if (!$p['same_offset']) {
      return $this->it($id, "$kim saat farkı", 'warn', 'Saat dilimi farkı var: ' . $p['msg'] . ' — log ve zaman damgaları kayık görünür.', '', 'saat_esitle', 'Saat dilimlerini eşitle');
    }
    return $this->it($id, "$kim saat farkı", 'ok', $p['msg']);
  }

  // ----------------------------------------------------------------------- 3) oyun DB
  private function tara_oyun_db(): array
  {
    $c = $this->cfg;
    $o = [];
    list($m, $no, $err, $ms) = $this->baglan((string) $c['Metin2Host'], (int) $c['Metin2DbPort'], (string) $c['Metin2User'], (string) $c['Metin2Password'], (string) $c['Metin2DbName']);
    if (!$m) {
      list($mesaj, $cozum) = $this->dbHataAciklama($no, $err, 'Oyun MySQL ' . $c['Metin2Host'] . ':' . $c['Metin2DbPort']);
      $o[] = $this->it('oyun_db_baglanti', 'Oyun MySQL bağlantısı', 'bad', $mesaj, $cozum);
      return $o;
    }
    $o[] = $this->it('oyun_db_baglanti', 'Oyun MySQL bağlantısı', 'ok', 'MySQL ' . $m->server_info . ' — ' . $c['Metin2Host'] . ':' . $c['Metin2DbPort'] . '/' . $c['Metin2DbName'] . " ($ms ms)");

    // beklenen oyun tablolari
    $beklenen = ['player' => $c['Metin2DbName'], 'item' => $c['Metin2DbName'], 'account' => 'account'];
    $eksik = [];
    foreach ($beklenen as $t => $db) {
      $q = $m->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $m->real_escape_string($db) . "' AND TABLE_NAME='" . $m->real_escape_string($t) . "'");
      if (!$q || $q->num_rows === 0) { $eksik[] = "$db.$t"; }
    }
    $o[] = $eksik
      ? $this->it('oyun_db_tablo', 'Oyun tabloları', 'bad', 'Bulunamayan: ' . implode(', ', $eksik), 'Veritabanı adı (Ayarlar > Taşıma ve Kurulum) veya oyun kurulumu eksik olabilir.')
      : $this->it('oyun_db_tablo', 'Oyun tabloları', 'ok', implode(', ', array_keys($beklenen)) . ' mevcut.');

    // panelin ekledigi sutun/tablolar
    $rep = \WizardTools::repairSchema($m, (string) $c['Metin2DbName'], false);
    $eksikSutun = array_values(array_filter($rep['warn'], function ($w) { return strpos($w, 'Eksik') === 0 || strpos($w, 'tablosu yok') !== false; }));
    $o[] = $eksikSutun
      ? $this->it('oyun_db_sema', 'Panel için gerekli oyun şeması', 'warn', implode(' | ', $eksikSutun), '', 'oyun_sema_onar', 'Eksik sütunları ekle (veri silmez)')
      : $this->it('oyun_db_sema', 'Panel için gerekli oyun şeması', 'ok', 'Eksik sütun yok.');

    $o[] = $this->saatItem($m, 'oyun_db_saat', 'Oyun');
    $m->close();
    return $o;
  }

  // ----------------------------------------------------------------------- 4) API / tunel / portlar
  private function tara_api(): array
  {
    $c = $this->cfg;
    $o = [];
    $host = (string) $c['Metin2Host'];
    $apiPort = (int) $c['SERVER_CONTROL_PORT'];
    $token = (string) $c['SERVER_CONTROL_TOKEN'];

    if ($token === '') {
      $o[] = $this->it('api_token_bos', 'Kontrol API token', 'bad', 'SERVER_CONTROL_TOKEN boş: panel API\'ye yetkisiz istek gönderir.', "1) Sunucuda freebsd_control_api.py yanındaki control.conf içindeki TOKEN değerini kopyalayın.\n2) Panel: Ayarlar > Taşıma ve Kurulum bölümünden token alanına yapıştırın.");
    }

    $acik = \WizardTools::tcpOpenMany($host, [$apiPort, 8080], 2);
    $api = null;
    $kullanilanPort = $apiPort;
    if (in_array($apiPort, $acik, true)) {
      $api = \WizardTools::api($host, $apiPort, $token, '/status', 6);
    } elseif (in_array(8080, $acik, true)) {
      $api8 = \WizardTools::api($host, 8080, $token, '/status', 6);
      if ($api8['http'] > 0) {
        $kullanilanPort = 8080;
        $api = $api8;
        $o[] = $this->it('api_port', 'Kontrol API portu', 'warn', "Yapılandırılan port $apiPort kapalı, API 8080 portunda yanıt veriyor.", '', 'api_port_esitle', 'API portunu 8080 yap');
      }
    }

    if ($api === null) {
      $o[] = $this->it('api_baglanti', 'Kontrol API / HTTP tüneli', 'bad', "Kontrol API'ye bağlanılamadı ($host:$apiPort).",
        "Sunucuda (FreeBSD) kontrol edin:\nsockstat -4 -l | grep $apiPort\nservice panel_control status   # veya: python3 /root/freebsd_control_api.py &\nsetup scripti: sh baslangic_freebsd/INSTALL_PANEL_START.sh\nGüvenlik duvarında $apiPort/tcp portunu panelin IP'sine açın (ipfw/pf).");
    } else {
      if ($api['http'] === 401) {
        $o[] = $this->it('api_token', 'Kontrol API token doğruluğu', 'bad', 'API ayakta ama token REDDEDİLDİ (HTTP 401): panel ile sunucudaki token aynı değil.',
          "Sunucuda: cat control.conf | grep TOKEN   (freebsd_control_api.py ile aynı klasör)\nÇıkan değeri panelde Ayarlar > Taşıma ve Kurulum > Kontrol API Token alanına yazın.\nToken değiştirdiyseniz API'yi yeniden başlatın.");
      } elseif ($api['ok']) {
        $o[] = $this->it('api_baglanti', 'Kontrol API', 'ok', "$host:$kullanilanPort erişilebilir, token doğru (" . $api['ms'] . ' ms).');
        $o[] = $this->it('api_token', 'Kontrol API token doğruluğu', 'ok', 'Token kabul edildi.');
      } else {
        $o[] = $this->it('api_baglanti', 'Kontrol API', 'warn', 'API yanıt veriyor ama sağlıklı değil: ' . ($api['err'] ?: 'HTTP ' . $api['http']), 'Sunucudaki freebsd_control_api.py sürümü eski olabilir; INSTALL_PANEL_START.sh ile güncelleyin.');
      }
    }

    // terminal portu
    $tp = (int) $c['FREEBSD_TERM_PORT'];
    if ($tp > 0) {
      $tAcik = \WizardTools::tcpOpenMany($host, [$tp], 2);
      $o[] = in_array($tp, $tAcik, true)
        ? $this->it('api_terminal', 'FreeBSD terminal portu', 'ok', "$host:$tp açık.")
        : $this->it('api_terminal', 'FreeBSD terminal portu', 'info', "$host:$tp kapalı (yalnızca Terminal sayfası kullanılıyorsa gerekir).");
    }

    // oyun portlari
    $yapilan = array_values(array_unique(array_map('intval', array_merge((array) $c['p2pChannel'], (array) $c['p2pPorts']))));
    $dogrudan = \WizardTools::tcpOpenMany($host, $yapilan, 2);
    $kapali = array_values(array_diff($yapilan, $dogrudan));

    $tunelOk = false;
    $gercek = null; // API'nin bildirdigi calisan kanal portlari
    if ($api && $api['ok']) {
      $wz = \WizardTools::api($host, $kullanilanPort, $token, '/wz_ports', 8);
      $gercek = [];
      if ($wz['ok'] && !empty($wz['json']['channels'])) {
        foreach ($wz['json']['channels'] as $ch) { if (!empty($ch['running']) && !empty($ch['port'])) { $gercek[] = (int) $ch['port']; } }
      } elseif (!empty($api['json']['services'])) {
        foreach ($api['json']['services'] as $s) { if (preg_match('/^ch\d+$/', (string) ($s['name'] ?? '')) && !empty($s['running']) && !empty($s['port'])) { $gercek[] = (int) $s['port']; } }
      } else { $gercek = null; }
      if (count($dogrudan) === 0 && $yapilan) {
        $tunelOk = \WizardTools::tunnelTest($host, $kullanilanPort, $token, (int) ($gercek[0] ?? $yapilan[0]));
        $o[] = $tunelOk
          ? $this->it('api_tunel', 'HTTP tüneli', 'ok', "Oyun portları doğrudan kapalı; $kullanilanPort üzerinden HTTP tüneli çalışıyor.")
          : $this->it('api_tunel', 'HTTP tüneli', 'bad', 'Oyun portları doğrudan kapalı ve HTTP tüneli yanıt vermedi.', "Sunucuda güncel panel_wizard.py kurulu olmalı:\nsh baslangic_freebsd/INSTALL_PANEL_START.sh\nsonra API'yi yeniden başlatın.");
      }
    }

    if ($yapilan) {
      if (count($kapali) === 0) {
        $o[] = $this->it('port_dogrudan', 'Yapılandırılmış oyun portları', 'ok', 'Tümü doğrudan erişilebilir: ' . implode(', ', $dogrudan));
      } elseif (count($dogrudan) === 0 && $tunelOk) {
        $o[] = $this->it('port_dogrudan', 'Yapılandırılmış oyun portları', 'ok', 'Doğrudan kapalı ama HTTP tüneli ile erişiliyor: ' . implode(', ', $yapilan));
      } else {
        $o[] = $this->it('port_dogrudan', 'Yapılandırılmış oyun portları', 'warn', 'Kapalı/erişilemeyen: ' . implode(', ', $kapali) . ($dogrudan ? ' — açık olanlar: ' . implode(', ', $dogrudan) : ''),
          "Kanal çalışmıyor ya da güvenlik duvarı engelliyor olabilir. Sunucuda:\nsockstat -4 -l | grep -E '" . implode('|', array_map('intval', $kapali)) . "'\nKanalı başlatın: panel Anasayfa > Kanallar veya m2control.rc.");
      }
    }

    // server_config ile gercek kanal uyumu
    if (is_array($gercek)) {
      $yazilanCh = array_values(array_diff(array_map('intval', (array) $c['p2pChannel']), [13099]));
      $fark1 = array_values(array_diff($gercek, $yazilanCh));   // calisiyor ama yazilmamis
      $fark2 = array_values(array_diff($yazilanCh, $gercek));   // yazilmis ama calismiyor
      if (!$fark1 && !$fark2) {
        $o[] = $this->it('port_uyum', 'server_config portları ↔ gerçek kanallar', 'ok', 'Uyumlu: ' . implode(', ', $gercek));
      } else {
        $msg = ($fark1 ? 'Çalışan ama yapılandırmada olmayan: ' . implode(', ', $fark1) . '. ' : '') . ($fark2 ? 'Yapılandırmada olan ama çalışmayan: ' . implode(', ', $fark2) . '.' : '');
        $o[] = $this->it('port_uyum', 'server_config portları ↔ gerçek kanallar', 'warn', $msg, '', 'kanal_senkron', 'Kanal portlarını API\'ye göre güncelle');
      }
    } else {
      $o[] = $this->it('port_uyum', 'server_config portları ↔ gerçek kanallar', 'info', 'Kontrol API ulaşılamadığı için gerçek kanal listesi alınamadı; yalnızca TCP erişimi denendi.');
    }

    if ((string) $c['p2pHost'] !== (string) $c['Metin2Host']) {
      $o[] = $this->it('port_p2phost', 'P2P adresi', 'warn', 'p2pHost (' . $c['p2pHost'] . ') oyun sunucusu adresinden (' . $c['Metin2Host'] . ') farklı.', '', 'p2p_host_esitle', 'p2pHost\'u oyun sunucusuna eşitle');
    }
    return $o;
  }

  // ----------------------------------------------------------------------- 5) log analizi
  private function tara_log(): array
  {
    $dir = $this->root . '/writable/logs';
    $o = [];
    $dosyalar = glob($dir . '/log-*.log') ?: [];
    usort($dosyalar, function ($a, $b) { return filemtime($b) <=> filemtime($a); });
    $toplam = 0;
    foreach ($dosyalar as $f) { $toplam += (int) @filesize($f); }

    if ($toplam > 100 * 1048576) {
      $o[] = $this->it('log_boyut', 'Log klasörü boyutu', 'warn', 'writable/logs ' . round($toplam / 1048576) . ' MB; disk dolabilir.', '', 'log_temizle', '14 günden eski logları sil');
    }
    if (!$dosyalar) {
      $o[] = $this->it('log_yok', 'Hata kayıtları', 'ok', 'Log dosyası yok: kayıtlı hata bulunmuyor.');
      return $o;
    }

    $kayitlar = []; // anahtar => [sayi, son, ornek, onem, desen]
    foreach (array_slice($dosyalar, 0, 3) as $f) {
      $boy = filesize($f);
      $fh = @fopen($f, 'rb');
      if (!$fh) { continue; }
      if ($boy > 400000) { fseek($fh, $boy - 400000); fgets($fh); }
      $icerik = stream_get_contents($fh);
      fclose($fh);
      $parcalar = preg_split('/^(?=(?:ERROR|CRITICAL|ALERT|EMERGENCY) - \d{4}-\d{2}-\d{2} )/m', (string) $icerik);
      foreach ($parcalar as $p) {
        if (!preg_match('/^(ERROR|CRITICAL|ALERT|EMERGENCY) - (\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) --> (.*)/', $p, $m)) { continue; }
        $mesaj = trim($m[3]);
        if (strpos($mesaj, 'DBG ') === 0) { continue; } // gelistirme hata ayiklama satirlari
        $norm = preg_replace('/\d+/', '#', preg_replace('/\'[^\']*\'|"[^"]*"/', '?', substr($mesaj, 0, 160)));
        if (!isset($kayitlar[$norm])) { $kayitlar[$norm] = ['sayi' => 0, 'son' => '', 'ornek' => $mesaj, 'seviye' => $m[1]]; }
        $kayitlar[$norm]['sayi']++;
        if ($m[2] >= $kayitlar[$norm]['son']) { $kayitlar[$norm]['son'] = $m[2]; $kayitlar[$norm]['ornek'] = $mesaj; }
      }
    }
    if (!$kayitlar) {
      $o[] = $this->it('log_temiz', 'Hata kayıtları', 'ok', 'Son log dosyalarında ERROR/CRITICAL kaydı yok.');
      return $o;
    }
    uasort($kayitlar, function ($a, $b) { return strcmp($b['son'], $a['son']); });
    $i = 0;
    foreach (array_slice($kayitlar, 0, 10, true) as $k) {
      $i++;
      $es = $this->logAciklama($k['ornek']);
      $yeni = strtotime($k['son']) > time() - 86400;
      $durum = $yeni ? ($k['seviye'] === 'ERROR' ? 'warn' : 'bad') : 'info';
      $mesaj = $es['aciklama'] . ' (' . $k['sayi'] . '× — son: ' . $k['son'] . ($yeni ? '' : ', eski kayıt') . ')';
      $o[] = $this->it('log_' . $i, $es['baslik'], $durum, $mesaj . "\nTeknik: " . self::maske(mb_substr($k['ornek'], 0, 220)), $es['cozum'], $es['onar'], $es['onar_etiket']);
    }
    return $o;
  }

  /** Teknik hata metnini sade Turkceye cevirir. */
  public function logAciklama(string $m): array
  {
    foreach ($this->hataBilgisi() as $r) {
      if (preg_match($r[0], $m)) {
        return ['baslik' => $r[1], 'aciklama' => $r[2], 'cozum' => $r[3], 'onar' => $r[4] ?? '', 'onar_etiket' => $r[5] ?? ''];
      }
    }
    return ['baslik' => 'Teknik hata', 'aciklama' => 'Tanınmayan bir uygulama hatası kaydedilmiş.', 'cozum' => 'Hata metnini Sohbet kutusuna yapıştırın; durumu inceleyip yorumlarım.', 'onar' => '', 'onar_etiket' => ''];
  }

  private function hataBilgisi(): array
  {
    return [
      ['/Access denied for user/i', 'MySQL kullanıcı/şifre hatası', 'Veritabanı kullanıcı adı veya şifresi yanlış, panel girişi reddedildi.', "Ayarlar > Taşıma ve Kurulum'dan şifreyi düzeltin. Yerelde XAMPP root şifresiz ise SqlPassword boş olmalı.\nMySQL: SET PASSWORD FOR 'root'@'localhost' = PASSWORD('yeni'); FLUSH PRIVILEGES;"],
      ['/Unable to connect to the database|Error connecting to the database|Connection refused|No connection could be made|php_network_getaddresses|Connection timed out/i', 'Veritabanına bağlanılamadı', 'MySQL sunucusuna ulaşılamıyor (kapalı, adres/port yanlış veya güvenlik duvarı).', "XAMPP: MySQL'i Start edin. Uzak sunucu: service mysql-server start ; 3306 portu açık mı: sockstat -4 -l | grep 3306."],
      ['/Unknown database/i', 'Veritabanı bulunamadı', 'Ayarlardaki veritabanı adı sunucuda yok.', 'Adı doğrulayın ya da "Sistemi Tara" > Panel veritabanı bölümünden şemayı yükleyin.'],
      ["/Table '[^']*' doesn't exist|Table .* doesn.t exist/i", 'Eksik tablo', 'Sorgu, veritabanında olmayan bir tabloya erişmeye çalıştı.', 'Tarama sonuçlarında "Panel tabloları" / "Oyun şeması" satırındaki Otomatik Onar düğmesini kullanın.', 'tablo_olustur', 'Eksik panel tablolarını oluştur'],
      ['/Unknown column/i', 'Eksik sütun', 'Tabloda panelin beklediği bir sütun yok (oyun veritabanı sürümü farklı).', 'Oyun veritabanı bölümündeki "Eksik sütunları ekle" onarımını çalıştırın.', 'oyun_sema_onar', 'Eksik sütunları ekle'],
      ['/MySQL server has gone away|Lost connection to MySQL/i', 'MySQL bağlantısı koptu', 'Sorgu sırasında MySQL bağlantıyı kapattı (zaman aşımı veya çok büyük paket).', 'my.cnf: max_allowed_packet=64M ; wait_timeout=600. Sonra MySQL\'i yeniden başlatın.'],
      ['/Too many connections/i', 'MySQL bağlantı sınırı doldu', 'Aynı anda çok fazla bağlantı açık.', 'my.cnf: max_connections=300 ve MySQL yeniden başlatma.'],
      ['/Allowed memory size .* exhausted/i', 'PHP belleği yetmedi', 'Bir işlem PHP\'nin bellek sınırını aştı.', 'php.ini: memory_limit=256M (veya 512M); Apache yeniden başlat.'],
      ['/Maximum execution time/i', 'İşlem çok uzun sürdü', 'PHP çalışma süresi sınırı aşıldı.', 'php.ini: max_execution_time=300; büyük dosya işlemlerini bölün.'],
      ['/Call to undefined function (mb_|intl|idn_|curl_|gd|imagecreate|zip)/i', 'PHP eklentisi eksik', 'Kullanılan bir PHP eklentisi yüklü değil.', 'Sunucu bölümündeki "PHP eklentileri" satırına bakın; php.ini\'de ilgili extension= satırını açıp Apache\'yi yeniden başlatın.'],
      ['/Failed to open stream: Permission denied|failed to open stream.*Permission|Unable to create file|is not writable|Permission denied/i', 'Dosya yazma izni yok', 'PHP bir dosyaya/klasöre yazamadı.', "chown -R www:www writable && chmod -R 775 writable (Windows: klasör > Güvenlik > Users > Değiştir).", 'dizin_olustur', 'Dizinleri oluştur ve izinleri düzelt'],
      ['/Failed to open stream: No such file|No such file or directory/i', 'Dosya veya klasör bulunamadı', 'Kod olmayan bir dosya/klasöre erişmeye çalıştı.', 'Dosya yolunu kontrol edin; writable alt klasörleri için Otomatik Onar kullanılabilir.', 'dizin_olustur', 'Eksik dizinleri oluştur'],
      ['/The action you requested is not allowed|CSRF/i', 'Güvenlik belirteci (CSRF) hatası', 'Form/AJAX isteği geçersiz veya süresi dolmuş güvenlik belirteciyle geldi.', 'Sayfayı yenileyip (Ctrl+F5) tekrar deneyin. Sürekliyse tarayıcı çerezlerini temizleyin ve baseURL uyumunu kontrol edin.'],
      ["/Can't find a route|Controller or its method is not found|PageNotFoundException/i", 'Sayfa bulunamadı (404)', 'İstenen adres için bir sayfa/rota tanımlı değil.', '.htaccess ve mod_rewrite etkin mi kontrol edin; adresteki yazım hatasına bakın.'],
      ['/Class .* not found|Cannot redeclare|Cannot declare class/i', 'Sınıf bulunamadı / çakışma', 'Bir PHP sınıfı yüklenemedi (dosya eksik veya iki kez tanımlı).', 'Son yüklenen dosyaları kontrol edin; yarım kalmış yükleme olabilir. OPcache\'i sıfırlayın.', 'opcache_sifirla', 'OPcache\'i sıfırla'],
      ['/error in your SQL syntax/i', 'SQL sorgu hatası', 'Veritabanına hatalı bir sorgu gönderildi (özel karakter, boş değer veya sürüm farkı).', 'Hangi sayfada oluştuğunu not edin ve bana yazın; ham sorguyu "Teknik" satırında görebilirsiniz.'],
      ['/syntax error|Parse error|unexpected/i', 'PHP söz dizimi hatası', 'Bir PHP dosyasında yazım hatası var (muhtemelen yarım düzenleme).', 'Hatadaki dosyayı son yedeğiyle (.bak) değiştirin: php -l dosya.php ile denetleyin.'],
      ['/Cannot modify header information|headers already sent/i', 'Başlık gönderme hatası', 'Çıktı başlamışken yönlendirme/çerez ayarlanmaya çalışıldı.', 'Dosya başında boşluk/BOM olabilir; dosyayı "UTF-8 (BOM\'suz)" kaydedin.'],
      ['/session|Session/i', 'Oturum hatası', 'Oturum dosyası yazılamadı veya bozuk.', 'writable/session yazılabilir olmalı; eski oturum dosyalarını silin.', 'dizin_olustur', 'Dizinleri oluştur ve izinleri düzelt'],
      ['/SMTP|Unable to send email|mail\(/i', 'E-posta gönderilemedi', 'SMTP ayarları yanlış veya sunucu bağlantıyı reddetti.', 'Ayarlar > SMTP sayfasında host/port/güvenlik değerlerini ve şifreyi kontrol edin.'],
      ['/Kontrol API|control api|19501|unauthorized/i', 'Kontrol API hatası', 'Oyun sunucusundaki Kontrol API\'ye ulaşılamadı veya token reddedildi.', 'Tarama > "Oyun Kontrol API" bölümüne bakın.'],
      ['/Undefined (index|offset|variable|array key)/i', 'Tanımsız değişken/anahtar', 'Kod, olmayan bir veriyi okumaya çalıştı (genelde boş veritabanı kaydı).', 'Genelde kritik değildir; ilgili sayfada veri eksik olabilir. Sayfa/işlem adını bana yazın.'],
    ];
  }

  // ======================================================================= onarim
  public function onar(string $id): array
  {
    $fn = 'onar_' . $id;
    if (!preg_match('/^[a-z0-9_]+$/', $id) || !method_exists($this, $fn)) {
      return ['ok' => false, 'mesaj' => 'Bilinmeyen onarım: ' . $id, 'yenile' => ''];
    }
    try {
      return $this->$fn();
    } catch (\Throwable $e) {
      return ['ok' => false, 'mesaj' => 'Onarım sırasında hata: ' . self::maske($e->getMessage()), 'yenile' => ''];
    }
  }

  private function onar_dizin_olustur(): array
  {
    $log = [];
    foreach (['writable', 'writable/cache', 'writable/session', 'writable/logs', 'writable/backups', 'writable/otopack', 'writable/tasima', 'writable/wizard', 'writable/panel_backups'] as $d) {
      $p = $this->root . '/' . $d;
      if (!is_dir($p)) { if (@mkdir($p, 0775, true)) { $log[] = "$d oluşturuldu"; } else { $log[] = "$d OLUŞTURULAMADI"; } }
      elseif (!$this->yazilabilirMi($p)) {
        @chmod($p, 0775);
        $log[] = $this->yazilabilirMi($p) ? "$d izni düzeltildi" : "$d hâlâ yazılamıyor (izni elle verin)";
      }
    }
    $ok = !preg_grep('/OLUŞTURULAMADI|hâlâ/', $log);
    return ['ok' => $ok, 'mesaj' => $log ? implode('; ', $log) : 'Tüm dizinler zaten yazılabilir.', 'yenile' => 'sunucu'];
  }

  private function onar_baseurl_duzelt(): array
  {
    $host = (string) ($this->ctx['host'] ?? '');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host)) {
      return ['ok' => false, 'mesaj' => 'Tarayıcı adresi güvenli biçimde okunamadı; Ayarlar > Taşıma ve Kurulum\'dan elle girin.', 'yenile' => ''];
    }
    $yeni = $this->beklenenSiteUrl();
    $eski = $this->cfg['SiteUrl'];
    if (!$this->yapilandirmaGuncelle(['SiteUrl' => $yeni])) {
      return ['ok' => false, 'mesaj' => 'server_config.php yazılamadı (izin).', 'yenile' => ''];
    }
    return ['ok' => true, 'mesaj' => "SiteUrl güncellendi: $eski → $yeni (yedek: writable/backups/ai_doktor).", 'yenile' => 'sunucu'];
  }

  private function onar_ortam_production(): array
  {
    $ok = $this->yapilandirmaGuncelle(['ENVIRONMENT' => 'production']);
    return ['ok' => $ok, 'mesaj' => $ok ? 'ENVIRONMENT = production yapıldı.' : 'server_config.php yazılamadı.', 'yenile' => 'sunucu'];
  }

  private function onar_opcache_sifirla(): array
  {
    if (!function_exists('opcache_reset') || !ini_get('opcache.enable')) {
      return ['ok' => false, 'mesaj' => 'OPcache etkin değil veya bu SAPI\'de sıfırlanamıyor.', 'yenile' => 'sunucu'];
    }
    $ok = @opcache_reset();
    return ['ok' => (bool) $ok, 'mesaj' => $ok ? 'OPcache sıfırlandı.' : 'OPcache sıfırlama reddedildi (opcache.restrict_api).', 'yenile' => 'sunucu'];
  }

  private function onar_tablo_olustur(): array
  {
    $c = $this->cfg;
    $sql = \WizardTools::panelSqlPath();
    if (!is_file($sql)) { return ['ok' => false, 'mesaj' => 'sql/panel_schema.sql bulunamadı.', 'yenile' => '']; }
    list($m, $no, $err) = $this->baglan((string) $c['SqlHost'], (int) $c['SqlPort'], (string) $c['SqlUser'], (string) $c['SqlPassword'], (string) $c['SqlTable']);
    if (!$m) { return ['ok' => false, 'mesaj' => 'Panel veritabanına bağlanılamadı: ' . self::maske($err), 'yenile' => 'panel_db']; }
    $var = [];
    $r = $m->query('SHOW TABLES');
    while ($r && ($row = $r->fetch_row())) { $var[] = strtolower($row[0]); }
    $olusan = []; $hata = [];
    $satirlar = file($sql, FILE_IGNORE_NEW_LINES);
    $m->query('SET NAMES utf8mb4');
    foreach ($this->panelTablolari() as $t) {
      if (in_array(strtolower($t), $var, true)) { continue; }
      $tHata = '';
      foreach ($satirlar as $s) {
        if (strpos($s, 'CREATE TABLE IF NOT EXISTS `' . $t . '`') !== 0 && strpos($s, 'INSERT IGNORE INTO `' . $t . '`') !== 0) { continue; }
        if (!$m->query(rtrim(rtrim($s), ';'))) { $tHata = "$t: " . $m->error; break; }
      }
      if ($tHata === '') { $olusan[] = $t; } else { $hata[] = $tHata; }
    }
    $m->close();
    return ['ok' => !$hata, 'mesaj' => ($olusan ? 'Oluşturuldu: ' . implode(', ', $olusan) . '. ' : 'Oluşturulacak tablo yoktu. ') . ($hata ? 'Hata: ' . implode(' | ', $hata) : ''), 'yenile' => 'panel_db'];
  }

  private function onar_panel_db_olustur(): array
  {
    $c = $this->cfg;
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', (string) $c['SqlTable'])) { return ['ok' => false, 'mesaj' => 'Veritabanı adı geçersiz.', 'yenile' => '']; }
    list($m, $no, $err) = $this->baglan((string) $c['SqlHost'], (int) $c['SqlPort'], (string) $c['SqlUser'], (string) $c['SqlPassword'], '');
    if (!$m) { return ['ok' => false, 'mesaj' => 'MySQL\'e bağlanılamadı: ' . self::maske($err), 'yenile' => 'panel_db']; }
    $ok = $m->query('CREATE DATABASE IF NOT EXISTS `' . $c['SqlTable'] . '` CHARACTER SET utf8mb4');
    $m->close();
    if (!$ok) { return ['ok' => false, 'mesaj' => 'Veritabanı oluşturulamadı (yetki?).', 'yenile' => 'panel_db']; }
    $r = $this->onar_tablo_olustur();
    $r['mesaj'] = 'Veritabanı oluşturuldu. ' . $r['mesaj'];
    return $r;
  }

  private function onar_saat_esitle(): array
  {
    $c = $this->cfg;
    $probe = null; $kaynak = '';
    list($g) =$this->baglan((string) $c['Metin2Host'], (int) $c['Metin2DbPort'], (string) $c['Metin2User'], (string) $c['Metin2Password'], '');
    if ($g) { $probe = \WizardTools::timeProbe($g); $g->close(); $kaynak = 'oyun'; }
    if (!$probe || empty($probe['ok'])) {
      list($p) = $this->baglan((string) $c['SqlHost'], (int) $c['SqlPort'], (string) $c['SqlUser'], (string) $c['SqlPassword'], '');
      if ($p) { $probe = \WizardTools::timeProbe($p); $p->close(); $kaynak = 'panel'; }
    }
    if (!$probe || empty($probe['ok'])) { return ['ok' => false, 'mesaj' => 'MySQL saati okunamadı.', 'yenile' => '']; }
    $fix = \WizardTools::timeFix($probe);
    if (!$fix || !$this->yapilandirmaGuncelle($fix)) { return ['ok' => false, 'mesaj' => 'Saat ayarı yazılamadı.', 'yenile' => '']; }
    if (in_array($fix['TimeZone'], timezone_identifiers_list(), true)) { date_default_timezone_set($fix['TimeZone']); }
    return ['ok' => true, 'mesaj' => "Saat dilimi $kaynak MySQL'e göre ayarlandı: TimeZone=" . $fix['TimeZone'] . ', DbTimeZone=' . $fix['DbTimeZone'] . '.', 'yenile' => 'panel_db'];
  }

  private function onar_oyun_sema_onar(): array
  {
    $c = $this->cfg;
    list($m, $no, $err) = $this->baglan((string) $c['Metin2Host'], (int) $c['Metin2DbPort'], (string) $c['Metin2User'], (string) $c['Metin2Password'], (string) $c['Metin2DbName']);
    if (!$m) { return ['ok' => false, 'mesaj' => 'Oyun veritabanına bağlanılamadı: ' . self::maske($err), 'yenile' => 'oyun_db']; }
    $r = \WizardTools::repairSchema($m, (string) $c['Metin2DbName'], true);
    $m->close();
    return ['ok' => true, 'mesaj' => implode('; ', $r['log']) . ($r['warn'] ? ' | Uyarı: ' . implode('; ', array_slice($r['warn'], 0, 3)) : ''), 'yenile' => 'oyun_db'];
  }

  private function onar_api_port_esitle(): array
  {
    $ok = $this->yapilandirmaGuncelle(['SERVER_CONTROL_PORT' => 8080]);
    return ['ok' => $ok, 'mesaj' => $ok ? 'SERVER_CONTROL_PORT = 8080 yapıldı.' : 'server_config.php yazılamadı.', 'yenile' => 'api'];
  }

  private function onar_p2p_host_esitle(): array
  {
    $ok = $this->yapilandirmaGuncelle(['p2pHost' => $this->cfg['Metin2Host']]);
    return ['ok' => $ok, 'mesaj' => $ok ? 'p2pHost = ' . $this->cfg['Metin2Host'] . ' yapıldı.' : 'server_config.php yazılamadı.', 'yenile' => 'api'];
  }

  private function onar_kanal_senkron(): array
  {
    $c = $this->cfg;
    $r = \WizardTools::autoDetect($c);
    if (empty($r['applied']['p2pChannel'])) { return ['ok' => false, 'mesaj' => 'API\'den çalışan kanal listesi alınamadı; önce Kontrol API\'yi düzeltin.', 'yenile' => 'api']; }
    $yeniCh = $r['applied']['p2pChannel'];
    if (in_array('13099', array_map('strval', (array) $c['p2pChannel']), true)) { $yeniCh[] = '13099'; }
    $deg = ['p2pChannel' => array_values(array_unique($yeniCh)), 'p2pPorts' => $r['applied']['p2pPorts']];
    $ok = $this->yapilandirmaGuncelle($deg);
    return ['ok' => $ok, 'mesaj' => $ok ? 'Kanal portları güncellendi: ' . implode(', ', $deg['p2pChannel']) : 'server_config.php yazılamadı.', 'yenile' => 'api'];
  }

  private function onar_log_temizle(): array
  {
    $n = 0; $b = 0;
    foreach (glob($this->root . '/writable/logs/log-*.log') ?: [] as $f) {
      if (filemtime($f) < time() - 14 * 86400) { $b += (int) filesize($f); if (@unlink($f)) { $n++; } }
    }
    return ['ok' => true, 'mesaj' => "$n eski log dosyası silindi (" . round($b / 1048576, 1) . ' MB).', 'yenile' => 'log'];
  }

  // ======================================================================= tarama onbellegi
  private function onbellekYolu(): string { return $this->root . '/writable/cache/sistem_doktoru_son.json'; }

  public function onbellegeYaz(array $bolum): void
  {
    $d = $this->onbellekOku();
    $d['bolumler'][$bolum['bolum']] = ['zaman' => time(), 'items' => array_map(function ($i) { unset($i['onar_istege_bagli']); return $i; }, $bolum['items'])];
    @file_put_contents($this->onbellekYolu(), json_encode($d, JSON_UNESCAPED_UNICODE), LOCK_EX);
  }

  public function onbellekOku(): array
  {
    $j = is_file($this->onbellekYolu()) ? json_decode((string) @file_get_contents($this->onbellekYolu()), true) : null;
    return is_array($j) ? $j : ['bolumler' => []];
  }

  /** Sohbet icin: onbellek yoksa/eskiyse ucuz (uzak sunucuya gitmeyen) bolumleri tazeler. */
  private function durumOzeti(): array
  {
    $d = $this->onbellekOku();
    foreach (['sunucu', 'panel_db', 'log'] as $b) {
      if (empty($d['bolumler'][$b]) || $d['bolumler'][$b]['zaman'] < time() - 600) {
        $this->onbellegeYaz($this->tara($b));
      }
    }
    return $this->onbellekOku()['bolumler'];
  }

  // ======================================================================= sohbet (kural motoru)
  private function sade(string $s): string
  {
    $s = mb_strtolower($s, 'UTF-8');
    return strtr($s, ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
  }

  private function bilgiBankasi(): array
  {
    $c = $this->cfg;
    $h = (string) $c['Metin2Host'];
    $ap = (int) $c['SERVER_CONTROL_PORT'];
    return [
      ['k' => ['mysql', 'veritabani', 'database', 'access denied', 'baglanam', '3306', 'sifre', 'xampp'], 'ilgili' => ['panel_db', 'oyun_db'], 'b' => 'Veritabanı bağlantı sorunu',
        'c' => "Önce hangi veritabanı olduğunu ayıralım:\n**1) Panel (yerel) MySQL:** XAMPP Control Panel'de MySQL'in yeşil (Running) olduğunu doğrulayın. Komutla kontrol:\n```\nC:\\xampp\\mysql\\bin\\mysqladmin.exe -uroot status\n```\n**2) Oyun (FreeBSD) MySQL:** ($h:" . (int) $c['Metin2DbPort'] . ")\n```\nsockstat -4 -l | grep 3306\nservice mysql-server restart\nmysql -uroot -e \"GRANT ALL ON *.* TO 'root'@'%' IDENTIFIED BY 'SIFRE'; FLUSH PRIVILEGES;\"\n```\n**3)** Şifre değiştiyse Ayarlar > Taşıma ve Kurulum bölümünden güncelleyin, sonra \"Sistemi Tara\" ile doğrulayın."],
      ['k' => ['api', '19501', 'token', 'kontrol', 'tunel', 'yetkisiz', 'unauthorized', '401', 'freebsd', 'control'], 'ilgili' => ['api'], 'b' => 'Kontrol API / token / tünel',
        'c' => "Kontrol API ($h:$ap) çalışmıyorsa:\n**1)** Sunucuda süreç var mı:\n```\nsockstat -4 -l | grep $ap\nps aux | grep freebsd_control_api\n```\n**2)** Yoksa kurun/başlatın:\n```\nsh INSTALL_PANEL_START.sh\npython3 freebsd_control_api.py &\n```\n**3)** Token reddediliyorsa (401): sunucudaki `control.conf` içindeki TOKEN ile panelde Ayarlar > Taşıma ve Kurulum'daki token aynı olmalı.\n```\ngrep TOKEN control.conf\n```\n**4)** Oyun portları dışarıdan kapalıysa HTTP tüneli kullanılır; \"Sistemi Tara\" tünel durumunu ayrıca gösterir."],
      ['k' => ['port', 'kanal', 'ch1', 'ch2', 'p2p', 'duyuru', '12002', '13099', 'acik degil', 'kapali'], 'ilgili' => ['port', 'api_tunel'], 'b' => 'Port / kanal uyumu',
        'c' => "Panelin bildiği portlar (server_config.php) ile sunucudaki gerçek kanallar farklıysa duyuru/P2P çalışmaz.\n**1)** Gerçek açık portlar:\n```\nsockstat -4 -l | grep -E '12002|12102|12202|12302|13099'\n```\n**2)** Panelde \"Sistemi Tara\" > API bölümü, uyumsuzluk bulursa **Otomatik Onar** ile server_config.php portlarını API'ye göre eşitler (yedek alır).\n**3)** Ayarlar > P2P Ayarları sayfasından elle de düzenlenebilir."],
      ['k' => ['yazma', 'izin', 'permission', 'writable', 'chmod', 'yazilam', 'denied'], 'ilgili' => ['sunucu_yazma', 'sunucu_cfg'], 'b' => 'Yazma izni sorunu',
        'c' => "writable/ klasörü web sunucusu tarafından yazılabilir olmalı.\n**Linux/FreeBSD:**\n```\nchown -R www:www writable\nchmod -R 775 writable\n```\n**Windows (XAMPP):** writable klasörü > Özellikler > Güvenlik > Users > Değiştir.\nEksik alt klasörler için taramadaki **Otomatik Onar** yeterlidir."],
      ['k' => ['500', 'beyaz sayfa', 'bos sayfa', 'internal server', 'fatal', 'hata veriyor', 'acilmiyor', 'calismiyor'], 'ilgili' => ['sunucu', 'log'], 'b' => '500 / beyaz sayfa',
        'c' => "500 veya boş sayfada sırayla:\n**1)** Son hata kaydına bakın (Sistemi Tara > Son hata kayıtları, sade Türkçe açıklar).\n**2)** Terminalde ham log:\n```\npowershell -c \"Get-ChildItem C:\\xampp\\htdocs\\writable\\logs\\log-*.log | Sort LastWriteTime | Select -Last 1 | Get-Content -Tail 40\"\n```\n**3)** Apache hata günlüğü: `C:\\xampp\\apache\\logs\\error.log`\n**4)** Yeni dosya yüklediyseniz OPcache'i sıfırlayın (Onar > OPcache)."],
      ['k' => ['baseurl', 'site url', 'siteurl', 'yonlendirme', 'css', 'stil bozuk', 'yanlis adres', 'localhost', 'domain', 'alan adi'], 'ilgili' => ['sunucu_baseurl'], 'b' => 'baseURL / adres uyumsuzluğu',
        'c' => "Sitenin yapılandırmadaki adresi (SiteUrl), tarayıcıda girdiğiniz adresle aynı olmalı; aksi halde CSS, JS ve AJAX kırılır.\nTarama > Sunucu bölümünde **baseURL uyumu** satırında **Otomatik Onar** düğmesi SiteUrl'yi tarayıcı adresine eşitler (yedek alır).\nElle: Ayarlar > Taşıma ve Kurulum > Site adresi."],
      ['k' => ['saat', 'zaman', 'timezone', 'saat dilimi', 'kayik', 'farkli saat', 'tarih yanlis'], 'ilgili' => ['panel_db_saat', 'oyun_db_saat'], 'b' => 'Saat farkı',
        'c' => "Loglardaki saatler 1-3 saat kayıksa PHP ile MySQL saat dilimi farklıdır.\n**1)** Tarama > Veritabanı bölümünde \"Saat dilimlerini eşitle\" **Otomatik Onar**.\n**2)** Sunucu saati gerçekten yanlışsa (FreeBSD):\n```\nntpdate -u pool.ntp.org\nsysrc ntpd_enable=YES\nservice ntpd start\n```"],
      ['k' => ['opcache', 'degisiklik gorunmuyor', 'eski kod', 'guncelleme gelmiyor', 'cache'], 'ilgili' => ['sunucu_opcache'], 'b' => 'OPcache / eski kod',
        'c' => "Dosyayı değiştirdiniz ama sayfa eski görünüyorsa OPcache eski kodu tutuyordur.\nTarama > Sunucu > OPcache satırında **Otomatik Onar** (sıfırla) kullanın veya Apache'yi yeniden başlatın.\nKalıcı çözüm: php.ini'de `opcache.validate_timestamps=1`."],
      ['k' => ['eklenti', 'extension', 'intl', 'mbstring', 'zip', 'curl', 'gd', 'php.ini', 'mysqli'], 'ilgili' => ['sunucu_ext'], 'b' => 'PHP eklentisi eksik',
        'c' => "**1)** Yüklü eklentileri görün:\n```\nC:\\xampp\\php\\php.exe -m\n```\n**2)** `C:\\xampp\\php\\php.ini` içinde ilgili satırın başındaki `;` işaretini kaldırın (ör. `extension=intl`).\n**3)** Apache'yi yeniden başlatın. Hangi eklentinin eksik olduğunu Tarama > Sunucu bölümü açıkça listeler."],
      ['k' => ['otopack', 'oto yama', 'yama', 'patch', 'patcher', 'client guncelle', 'torrent'], 'ilgili' => ['sunucu_limit', 'sunucu_yazma'], 'b' => 'Otopack (oto yama)',
        'c' => "Otopack yükleme/yayın sorunlarında kontrol listesi:\n**1)** writable/otopack yazılabilir mi (Tarama > Sunucu > yazma izinleri).\n**2)** Büyük dosya yüklemesi için php.ini: `upload_max_filesize=256M`, `post_max_size=256M`.\n**3)** Oyuncuda güncelleme görünmüyorsa Otopack sayfasında **Listeleri yeniden üret** düğmesini kullanın ve \"Otopack Adresleri\" bölümündeki adresi tarayıcıda açıp test edin.\n**4)** Bakım modu açıksa oyuncular yama indiremez."],
      ['k' => ['npc', 'magaza', 'market', 'esya ekle', 'sunucuya gonder'], 'ilgili' => ['api', 'oyun_db'], 'b' => 'NPC mağazaları',
        'c' => "NPC sayfasında yaptığınız değişiklikler önce veritabanına yazılır, oyuna **Sunucuya Gönder** ile uygulanır.\nGönderme başarısızsa: Kontrol API ve P2P durumunu \"Sistemi Tara\" ile doğrulayın (API hatası, token veya port uyumsuzluğu en sık nedendir).\nYanlış kaydettiyseniz sayfadaki **Geri Al** düğmesi son değişikliği geri alır."],
      ['k' => ['kurulum', 'install', 'sihirbaz', 'yeni sunucu', 'tasima', 'vds', 'freebsd kur', 'ilk kurulum'], 'ilgili' => ['sunucu_cfg', 'panel_db'], 'b' => 'Kurulum ve taşıma',
        'c' => "Yeni kurulum için sıra:\n**1)** Yerelde XAMPP'te Apache + MySQL'i başlatın.\n**2)** Tarayıcıda `http://localhost/install.php` sihirbazını çalıştırın (panel DB, oyun DB, API token).\n**3)** FreeBSD tarafında:\n```\nsh INSTALL_PANEL_START.sh\n```\n**4)** Panelde \"Sistemi Tara\" ile her bölümün yeşil olduğunu doğrulayın.\nTaşıma: Ayarlar > Taşıma ve Kurulum > Taşınabilir Yedek Paketi."],
      ['k' => ['log', 'hata kaydi', 'hata mesaj', 'ne demek'], 'ilgili' => ['log'], 'b' => 'Log / hata mesajı yorumlama',
        'c' => "Hata mesajını buraya aynen yapıştırırsanız sade Türkçe açıklayıp çözüm veririm. Genel yöntem: Tarama > \"Son hata kayıtları\" en yeni 10 benzersiz hatayı sayısı ve saatiyle çözümlü gösterir."],
    ];
  }

  /** @return array ['cevap'=>string, 'kaynak'=>'kural'|'gemini'|'openai', 'not'=>string] */
  public function sohbet(string $mesaj): array
  {
    $mesaj = trim($mesaj);
    if ($mesaj === '') { return ['cevap' => 'Bir soru veya hata mesajı yazın.', 'kaynak' => 'kural', 'not' => '']; }
    $mesaj = mb_substr($mesaj, 0, 2000);
    $durum = $this->durumOzeti();
    $kural = $this->kuralCevabi($mesaj, $durum);

    if ($this->ai['saglayici'] !== 'yok' && $this->ai['anahtar'] !== '') {
      $ai = $this->aiSor($mesaj, $kural, $durum);
      if ($ai['ok']) { return ['cevap' => $ai['metin'], 'kaynak' => $this->ai['saglayici'], 'not' => '']; }
      return ['cevap' => $kural, 'kaynak' => 'kural', 'not' => 'AI sağlayıcısına ulaşılamadı (' . $ai['hata'] . '); yerleşik kural motoru yanıtladı.'];
    }
    return ['cevap' => $kural, 'kaynak' => 'kural', 'not' => ''];
  }

  private function kuralCevabi(string $mesaj, array $durum): string
  {
    $s = $this->sade($mesaj);
    $parca = [];

    // 1) yapistirilan teknik hata metni mi?
    $teshis = false;
    if (mb_strlen($mesaj) > 15) {
      $e = $this->logAciklama($mesaj);
      if ($e['baslik'] !== 'Teknik hata') {
        $t = "**Teşhis: {$e['baslik']}**\n{$e['aciklama']}\n\n**Çözüm:**\n" . $e['cozum'];
        if ($e['onar'] !== '') { $t .= "\n\nTek tıkla düzeltmek için Tarama sekmesinde ilgili satırdaki **Otomatik Onar** düğmesini kullanabilirsiniz (\"" . $e['onar_etiket'] . '").'; }
        $parca[] = $t;
        $teshis = true;
      }
    }

    // 2) genel durum sorusu
    if (preg_match('/(durum|sorun var|hata var|nasil gidiyor|saglik|kontrol et|ozet)/', $s) && count($parca) === 0) {
      $parca[] = $this->durumMetni($durum);
    }

    // 3) konu eslestirme
    $skorlar = [];
    foreach ($this->bilgiBankasi() as $i => $k) {
      $p = 0;
      foreach ($k['k'] as $kw) { if (strpos($s, $kw) !== false) { $p += strlen($kw) > 4 ? 2 : 1; } }
      if ($p > 0) { $skorlar[$i] = $p; }
    }
    arsort($skorlar);
    $kb = $this->bilgiBankasi();
    foreach (array_slice(array_keys($skorlar), 0, $teshis ? 0 : 2) as $i) {
      $k = $kb[$i];
      $t = "### {$k['b']}\n" . $k['c'];
      $dn = $this->ilgiliDurum($durum, $k['ilgili']);
      if ($dn !== '') { $t .= "\n\n**Şu anki durumunuz:**\n" . $dn; }
      $parca[] = $t;
    }

    if (!$parca) {
      $konular = implode(', ', array_map(function ($k) { return mb_strtolower($k['b'], 'UTF-8'); }, $kb));
      return "Bunu tam anlayamadım. Şu konularda adım adım yardımcı olabilirim: $konular.\n\nİpucu: Hata mesajını aynen yapıştırın ya da \"Sistemi Tara ve Hataları Bul\" düğmesine basın; bulunan her sorun için çözüm ve tek tıkla onarım sunulur.\n\n" . $this->durumMetni($durum);
    }
    return implode("\n\n---\n\n", $parca);
  }

  private function ilgiliDurum(array $durum, array $oneki): string
  {
    $s = [];
    foreach ($durum as $b => $d) {
      foreach ($d['items'] as $it) {
        if ($it['durum'] !== 'bad' && $it['durum'] !== 'warn') { continue; }
        foreach ($oneki as $on) {
          if ($it['id'] === $on || strpos($it['id'], $on) === 0 || $b === $on) {
            $s[] = '- ' . ($it['durum'] === 'bad' ? '🔴' : '🟡') . ' ' . $it['baslik'] . ': ' . self::maske(strtok($it['mesaj'], "\n"));
            break;
          }
        }
      }
    }
    return implode("\n", array_slice($s, 0, 6));
  }

  private function durumMetni(array $durum): string
  {
    $bad = 0; $warn = 0; $satir = [];
    foreach ($durum as $b => $d) {
      foreach ($d['items'] as $it) {
        if ($it['durum'] === 'bad') { $bad++; $satir[] = '- 🔴 ' . $it['baslik'] . ': ' . self::maske(strtok($it['mesaj'], "\n")); }
        elseif ($it['durum'] === 'warn') { $warn++; $satir[] = '- 🟡 ' . $it['baslik'] . ': ' . self::maske(strtok($it['mesaj'], "\n")); }
      }
    }
    $eksik = array_diff(array_keys(self::BOLUMLER), array_keys($durum));
    $t = ($bad + $warn === 0) ? "Son taramada sorun görünmüyor ✅" : "Son taramada **$bad kritik, $warn uyarı** var:\n" . implode("\n", array_slice($satir, 0, 8));
    if ($eksik) { $t .= "\n\n_Henüz taranmayan bölümler: " . implode(', ', array_map(function ($b) { return self::BOLUMLER[$b]; }, $eksik)) . '. \"Sistemi Tara\" ile tamamlayın._'; }
    return $t;
  }

  // ======================================================================= opsiyonel AI
  public function aiSor(string $soru, string $kuralCevabi, array $durum): array
  {
    $ozet = [];
    foreach ($durum as $b => $d) {
      foreach ($d['items'] as $it) { if ($it['durum'] === 'bad' || $it['durum'] === 'warn') { $ozet[] = '[' . $it['durum'] . '] ' . $it['baslik'] . ': ' . self::maske(strtok($it['mesaj'], "\n")); } }
    }
    $sistem = "Sen bir Metin2 yönetim paneli (PHP CodeIgniter 4, XAMPP/FreeBSD) için Türkçe sistem doktorusun. Kısa, adım adım, kopyalanabilir komutları ``` bloklarında ver. Sır/şifre/token isteme. Mevcut tarama özeti:\n" . ($ozet ? implode("\n", array_slice($ozet, 0, 15)) : 'Sorun yok.') . "\nYerleşik kural motorunun taslak yanıtı (doğruysa temel al, yanlışsa düzelt):\n" . mb_substr($kuralCevabi, 0, 1500);
    return $this->aiIstek($sistem, self::maske($soru));
  }

  public function aiTest(): array
  {
    $r = $this->aiIstek('Yalnızca tek kelime ile yanıt ver.', 'Merhaba, çalışıyor musun?');
    return $r['ok'] ? ['ok' => true, 'mesaj' => 'Bağlantı başarılı. Örnek yanıt: ' . mb_substr($r['metin'], 0, 80)] : ['ok' => false, 'mesaj' => $r['hata']];
  }

  private function aiIstek(string $sistem, string $kullanici): array
  {
    $sag = $this->ai['saglayici'];
    $key = $this->ai['anahtar'];
    if (($sag !== 'gemini' && $sag !== 'openai') || $key === '') { return ['ok' => false, 'hata' => 'AI sağlayıcı seçili değil']; }
    if ($sag === 'gemini') {
      $model = preg_match('/^[A-Za-z0-9._\-]+$/', (string) $this->ai['model']) && $this->ai['model'] !== '' && $this->ai['model'] !== 'gemini-2.5-flash' ? $this->ai['model'] : 'gemini-3.5-flash-lite';
      $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';
      $hdr = ['Content-Type: application/json', 'x-goog-api-key: ' . $key];
      $body = ['systemInstruction' => ['parts' => [['text' => $sistem]]], 'contents' => [['role' => 'user', 'parts' => [['text' => $kullanici]]]]];
    } else {
      $model = preg_match('/^[A-Za-z0-9._\-]+$/', (string) $this->ai['model']) && $this->ai['model'] !== '' ? $this->ai['model'] : 'gpt-4o-mini';
      $url = 'https://api.openai.com/v1/chat/completions';
      $hdr = ['Content-Type: application/json', 'Authorization: Bearer ' . $key];
      $body = ['model' => $model, 'messages' => [['role' => 'system', 'content' => $sistem], ['role' => 'user', 'content' => $kullanici]]];
    }
    $json = json_encode($body, JSON_UNESCAPED_UNICODE);
    if (function_exists('curl_init')) {
      $ch = curl_init($url);
      curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_HTTPHEADER => $hdr, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 6]);
      $raw = curl_exec($ch);
      $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $cerr = curl_error($ch);
      curl_close($ch);
    } else {
      $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $hdr), 'content' => $json, 'timeout' => 25, 'ignore_errors' => true]]);
      $raw = @file_get_contents($url, false, $ctx);
      $http = 0; $cerr = $raw === false ? 'bağlantı kurulamadı' : '';
      if (isset($http_response_header[0]) && preg_match('/ (\d{3})/', $http_response_header[0], $mm)) { $http = (int) $mm[1]; }
    }
    if ($raw === false || $raw === '' || $raw === null) { return ['ok' => false, 'hata' => 'istek başarısız' . ($cerr ? ': ' . $cerr : '')]; }
    $j = json_decode((string) $raw, true);
    if ($http >= 400 || !is_array($j)) {
      $em = is_array($j) ? ($j['error']['message'] ?? 'HTTP ' . $http) : 'HTTP ' . $http;
      return ['ok' => false, 'hata' => self::maske(mb_substr((string) $em, 0, 160))];
    }
    $metin = $sag === 'gemini' ? ($j['candidates'][0]['content']['parts'][0]['text'] ?? '') : ($j['choices'][0]['message']['content'] ?? '');
    return $metin === '' ? ['ok' => false, 'hata' => 'boş yanıt'] : ['ok' => true, 'metin' => trim($metin)];
  }
}
