<?php
/**
 * Kurulum ve Tasima Sihirbazi V2 yardimcilari (CodeIgniter'dan bagimsiz; install.php ve panel kullanir).
 * PHP 7.4+ uyumlu. Sifre / token hicbir zaman log'a yazilmaz.
 */
class WizardTools
{
  // ------------------------------------------------------------------ yollar / genel
  public static function root(): string { return dirname(__DIR__, 2); }

  public static function dir(string $sub = ''): string
  {
    $d = self::root() . '/writable/wizard' . ($sub !== '' ? '/' . $sub : '');
    if (!is_dir($d)) { @mkdir($d, 0770, true); }
    if (!is_file(self::root() . '/writable/wizard/.htaccess')) {
      @file_put_contents(self::root() . '/writable/wizard/.htaccess', "Require all denied\nDeny from all\n");
    }
    return $d;
  }

  public static function strongPassword(int $len = 20): string
  {
    $a = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $p = '';
    for ($i = 0; $i < $len; $i++) { $p .= $a[random_int(0, strlen($a) - 1)]; }
    return $p;
  }

  public static function isWeak(string $p): bool
  {
    if (strlen($p) < 10) { return true; }
    $common = ['123456', 'password', 'admin', 'qwerty', 'metin2', '111111', 'changeme', 'change_me', 'test'];
    $l = strtolower($p);
    foreach ($common as $c) { if (strpos($l, $c) !== false) { return true; } }
    return !(preg_match('/[a-z]/', $p) && preg_match('/[A-Z]/', $p) && preg_match('/\d/', $p));
  }

  public static function isPublicHost(string $host): bool
  {
    $h = strtolower($host);
    if ($h === '' || $h === 'localhost' || substr($h, -6) === '.local' || substr($h, -5) === '.test') { return false; }
    $ip = filter_var($h, FILTER_VALIDATE_IP) ? $h : gethostbyname($h);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) { return false; }
    return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
  }

  // ------------------------------------------------------------------ 6) On kontrol (pre-flight)
  /** @return array{checks:array,baseUrl:string} ; her kontrol: [id,label,status(ok|warn|bad),msg] */
  public static function preflight(): array
  {
    $c = [];
    $add = function ($id, $label, $st, $msg) use (&$c) { $c[] = ['id' => $id, 'label' => $label, 'status' => $st, 'msg' => $msg]; };
    $root = self::root();

    $v = PHP_VERSION;
    $add('php', 'PHP sürümü', version_compare($v, '8.1.0', '>=') ? 'ok' : (version_compare($v, '7.4.0', '>=') ? 'warn' : 'bad'),
      $v . (version_compare($v, '8.1.0', '>=') ? '' : (version_compare($v, '7.4.0', '>=') ? ' — çalışır; hosting panelinden PHP 8.1+ seçmeniz önerilir' : ' — en az 7.4 gerekli')));

    foreach (['mysqli' => true, 'mbstring' => true, 'json' => true, 'openssl' => true, 'zip' => false, 'curl' => false, 'intl' => false, 'ssh2' => false, 'sockets' => false] as $ext => $must) {
      $ok = extension_loaded($ext);
      if ($ext === 'ssh2' && !$ok && self::phpseclibLoad()) { $add('ext_ssh2', 'SSH (tek tık VDS kurulumu)', 'ok', 'ssh2 eklentisi yok; gömülü phpseclib (saf PHP) kullanılacak'); continue; }
      $note = ['zip' => 'taşıma paketi / tam paket ZIP için', 'ssh2' => 'tek tık SSH kurulumu için (yoksa manuel komut sunulur)', 'intl' => 'tarih/saat sınıfları için önerilir', 'curl' => 'webhook bildirimleri için önerilir'][$ext] ?? '';
      $add('ext_' . $ext, 'PHP eklentisi: ' . $ext, $ok ? 'ok' : ($must ? 'bad' : 'warn'), $ok ? 'yüklü' : ('yüklü değil' . ($note ? ' — ' . $note : '')));
    }

    foreach (['writable', 'writable/cache', 'writable/session', 'writable/logs', 'writable/wizard', 'writable/tasima'] as $d) {
      $p = $root . '/' . $d;
      if (!is_dir($p)) { @mkdir($p, 0775, true); }
      $w = is_dir($p) && is_writable($p);
      $add('w_' . $d, 'Yazma izni: ' . $d, $w ? 'ok' : 'bad', $w ? 'yazılabilir' : 'yazılamıyor — chmod 775 ve sahibi web kullanıcısı olmalı');
    }
    $cfgW = is_file($root . '/writable/server_config.php') ? is_writable($root . '/writable/server_config.php') : is_writable($root . '/writable');
    $add('w_cfg', 'server_config.php yazılabilir', $cfgW ? 'ok' : 'bad', $cfgW ? 'evet' : 'dosya salt-okunur');
    $add('sql', 'Kurulum SQL dosyaları', is_file($root . '/sql/panel_schema.sql') ? 'ok' : 'bad', is_file($root . '/sql/panel_schema.sql') ? 'sql/panel_schema.sql mevcut' : 'sql/panel_schema.sql eksik — ZIP tam çıkarılmamış');
    $add('opcache', 'OPcache', 'ok', function_exists('opcache_get_status') && ini_get('opcache.enable') ? 'açık (config yazılınca otomatik temizlenir; sorun olursa hosting panelinden OPcache sıfırlayın)' : 'kapalı/yok');

    // alan adi / DNS / SSL
    $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $public = self::isPublicHost($host);
    $baseScheme = $isHttps ? 'https' : 'http';
    if (!$public) {
      $add('dns', 'Alan adı / DNS', 'warn', $host . ' — yerel/özel adres (DNS ve SSL denetimi atlandı)');
    } else {
      $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
      $srv = (string) ($_SERVER['SERVER_ADDR'] ?? '');
      $same = $srv === '' || $srv === $ip;
      $add('dns', 'Alan adı / DNS', 'ok', $host . ' → ' . $ip . ($same ? ' (bu sunucuya yönleniyor)' : ' (sunucu IP: ' . $srv . ' — farklıysa CDN/proxy veya yanlış A kaydı olabilir)'));
      $ssl = self::sslInfo($host);
      if ($ssl['ok']) {
        $add('ssl', 'HTTPS / SSL sertifikası', $isHttps ? 'ok' : 'warn', 'sertifika geçerli (bitiş ' . $ssl['until'] . ', ' . $ssl['days'] . ' gün)' . ($isHttps ? '' : ' — site HTTPS ile de açılabiliyor, adresi https yapın'));
        $baseScheme = 'https';
      } else {
        $add('ssl', 'HTTPS / SSL sertifikası', $isHttps ? 'warn' : 'warn', $ssl['msg'] . ' — hosting panelinden ücretsiz SSL (AutoSSL / Let\'s Encrypt) etkinleştirin');
      }
    }
    $base = $baseScheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ['checks' => $c, 'baseUrl' => $base];
  }

  private static function sslInfo(string $host): array
  {
    if (!extension_loaded('openssl')) { return ['ok' => false, 'msg' => 'openssl eklentisi yok']; }
    $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client('ssl://' . $host . ':443', $en, $es, 4, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { return ['ok' => false, 'msg' => 'HTTPS (443) doğrulanamadı: ' . ($es ?: 'bağlantı yok')]; }
    $p = stream_context_get_params($fp);
    fclose($fp);
    $x = isset($p['options']['ssl']['peer_certificate']) ? openssl_x509_parse($p['options']['ssl']['peer_certificate']) : null;
    if (!$x) { return ['ok' => true, 'until' => '?', 'days' => '?']; }
    return ['ok' => true, 'until' => date('d.m.Y', $x['validTo_time_t']), 'days' => (int) floor(($x['validTo_time_t'] - time()) / 86400)];
  }

  // ------------------------------------------------------------------ 3/7) Kontrol API, port algilama, ping
  /** FreeBSD kontrol API'ye GET. @return array{ok:bool,ms:?int,json:?array,http:int,err:string} */
  public static function api(string $host, int $port, string $token, string $path, int $timeout = 6): array
  {
    $t0 = microtime(true);
    $fp = @fsockopen($host, $port, $en, $es, min(4, $timeout));
    if (!$fp) { return ['ok' => false, 'ms' => null, 'json' => null, 'http' => 0, 'err' => 'bağlanılamadı (' . ($es ?: 'zaman aşımı') . ')']; }
    stream_set_timeout($fp, $timeout);
    $token = preg_replace('/[\r\n]/', '', $token);
    fwrite($fp, "GET $path HTTP/1.0\r\nHost: $host\r\nX-Control-Token: $token\r\nConnection: close\r\n\r\n");
    $raw = '';
    while (!feof($fp)) {
      $ch = fread($fp, 8192);
      if ($ch === false || $ch === '') { break; }
      $raw .= $ch;
      if (strlen($raw) > 1000000) { break; }
    }
    fclose($fp);
    $ms = (int) round((microtime(true) - $t0) * 1000);
    $pos = strpos($raw, "\r\n\r\n");
    $http = (int) (preg_match('#^HTTP/\d\.\d (\d+)#', $raw, $m) ? $m[1] : 0);
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) { return ['ok' => false, 'ms' => $ms, 'json' => null, 'http' => $http, 'err' => 'API geçerli yanıt vermedi']; }
    $err = '';
    if ($http === 401) { $err = 'token reddedildi'; }
    elseif (empty($json['ok']) && isset($json['error'])) { $err = (string) $json['error']; }
    return ['ok' => $http === 200 && $err === '', 'ms' => $ms, 'json' => $json, 'http' => $http, 'err' => $err];
  }

  public static function tcpOpen(string $host, int $port, int $timeout = 2): bool
  {
    $fp = @fsockopen($host, $port, $en, $es, $timeout);
    if ($fp) { fclose($fp); return true; }
    return false;
  }

  /** Birden fazla portu paralel dener (filtrelenmis portlarda toplam bekleme tek zaman asimi kadar). @return int[] acik portlar */
  public static function tcpOpenMany(string $host, array $ports, int $timeout = 2): array
  {
    $socks = [];
    foreach ($ports as $p) {
      $p = (int) $p;
      if ($p < 1 || $p > 65535) { continue; }
      $s = @stream_socket_client("tcp://$host:$p", $en, $es, $timeout, STREAM_CLIENT_ASYNC_CONNECT | STREAM_CLIENT_CONNECT);
      if ($s) { $socks[$p] = $s; }
    }
    $open = [];
    $deadline = microtime(true) + $timeout;
    while ($socks && microtime(true) < $deadline) {
      $w = array_values($socks); $r = null; $e = array_values($socks);
      if (@stream_select($r, $w, $e, 0, 200000) === false) { break; }
      foreach ($w ?: [] as $sock) {
        $p = array_search($sock, $socks, true);
        // yazilabilir ama hata (RST) olabilir: 1 bayt okuma denemesi ile ayir
        $peer = @stream_socket_get_name($sock, true);
        if ($p !== false && $peer !== false) { $open[] = $p; fclose($sock); unset($socks[$p]); }
      }
      foreach ($e ?: [] as $sock) { $p = array_search($sock, $socks, true); if ($p !== false) { fclose($sock); unset($socks[$p]); } }
    }
    foreach ($socks as $s) { fclose($s); }
    sort($open);
    return $open;
  }

  /** /tunnel ucunun gercekten HTTP 200 verip veri tasidigini dener */
  public static function tunnelTest(string $host, int $apiPort, string $token, int $gamePort): bool
  {
    $fp = @fsockopen($host, $apiPort, $en, $es, 3);
    if (!$fp) { return false; }
    stream_set_timeout($fp, 3);
    fwrite($fp, "GET /tunnel?port=$gamePort HTTP/1.0\r\nX-Control-Token: " . preg_replace('/[\r\n]/', '', $token) . "\r\n\r\n");
    $head = '';
    while (substr($head, -4) !== "\r\n\r\n" && strlen($head) < 4096) {
      $b = fread($fp, 1);
      if ($b === false || $b === '') { break; }
      $head .= $b;
    }
    fclose($fp);
    return substr($head, -4) === "\r\n\r\n" && strpos((string) strtok($head, "\r\n"), ' 200 ') !== false;
  }

  /**
   * Oyun portlari kapaliysa otomatik 8080 HTTP tuneli moduna gecer, acik kanallari VDS'ten sorgular.
   * @return array rapor (applied: server_config'e yazilacak alanlar)
   */
  public static function autoDetect(array $c): array
  {
    $host = $c['Metin2Host'];
    $ports = array_values(array_unique(array_map('intval', array_merge((array) $c['p2pChannel'], (array) $c['p2pPorts']))));
    $direct = [];
    $direct = self::tcpOpenMany($host, $ports, 2);
    $rep = ['direct_open' => $direct, 'tested' => $ports, 'tunnel' => false, 'control_port' => (int) $c['SERVER_CONTROL_PORT'],
            'channels' => [], 'applied' => [], 'notes' => []];
    $gameClosed = count($direct) === 0;

    // kontrol API: yapilandirilan port, kapaliysa 8080
    $apiPort = (int) $c['SERVER_CONTROL_PORT'];
    $r = self::api($host, $apiPort, $c['SERVER_CONTROL_TOKEN'], '/status', 6);
    if (!$r['ok'] && $r['http'] === 0 && $apiPort !== 8080) {
      $r2 = self::api($host, 8080, $c['SERVER_CONTROL_TOKEN'], '/status', 6);
      if ($r2['http'] > 0) { $apiPort = 8080; $r = $r2; $rep['notes'][] = 'Kontrol API 8080 portunda bulundu'; }
    }
    $rep['control_port'] = $apiPort;
    $rep['api'] = ['ok' => $r['ok'], 'msg' => $r['ok'] ? 'erişilebilir (' . $r['ms'] . ' ms)' : ($r['err'] ?: 'ulaşılamadı')];
    if ($apiPort !== (int) $c['SERVER_CONTROL_PORT'] && $r['http'] > 0) { $rep['applied']['SERVER_CONTROL_PORT'] = $apiPort; }

    if ($r['ok']) {
      $wz = self::api($host, $apiPort, $c['SERVER_CONTROL_TOKEN'], '/wz_ports', 8);
      $chs = [];
      if ($wz['ok'] && !empty($wz['json']['channels'])) {
        foreach ($wz['json']['channels'] as $ch) {
          if (!empty($ch['running']) && !empty($ch['port'])) { $chs[] = ['name' => $ch['name'], 'port' => (int) $ch['port']]; }
        }
      } elseif (!empty($r['json']['services'])) {
        foreach ($r['json']['services'] as $s) {
          if (preg_match('/^ch\d+$/', (string) ($s['name'] ?? '')) && !empty($s['running']) && !empty($s['port'])) { $chs[] = ['name' => $s['name'], 'port' => (int) $s['port']]; }
        }
      } else { $rep['notes'][] = 'Kanal listesi alınamadı'; }
      $rep['channels'] = $chs;
      foreach ((array) ($r['json']['services'] ?? []) as $sv) {
        if (($sv['name'] ?? '') === 'auth' && !empty($sv['port'])) { $rep['auth_port'] = (int) $sv['port']; }
      }
      if ($chs) {
        $rep['applied']['p2pChannel'] = array_map('strval', array_column($chs, 'port'));
        $extra = array_diff(array_map('intval', (array) $c['p2pPorts']), array_column($chs, 'port'));
        $rep['applied']['p2pPorts'] = array_values(array_unique(array_merge(['13099'], array_map('strval', array_column($chs, 'port')))));
      }
      if ($gameClosed) {
        $probe = $chs ? $chs[0]['port'] : ((int) ($ports[0] ?? 12002));
        $ok = self::tunnelTest($host, $apiPort, $c['SERVER_CONTROL_TOKEN'], $probe);
        $rep['tunnel'] = $ok;
        $rep['notes'][] = $ok
          ? 'Oyun portları doğrudan kapalı → ' . $apiPort . ' HTTP Tüneli (TunnelConnect) çalışıyor ve otomatik aktif edildi'
          : 'Oyun portları doğrudan kapalı ve tünel yanıt vermedi: VDS’te güncel panel_wizard.py (setup_vds.sh) kurulu mu? Aşama 2’ye bakın';
      } else {
        $rep['notes'][] = 'Oyun portları doğrudan erişilebilir (' . implode(', ', $direct) . '); tünel gerekmedi';
      }
    } else {
      $rep['notes'][] = $gameClosed ? 'Oyun portları kapalı ve Kontrol API’ye ulaşılamadı: önce VDS’te setup_vds.sh kurulumunu yapın (Aşama 2)' : 'Kontrol API’ye ulaşılamadı';
    }
    return $rep;
  }

  /** Hosting <-> VDS gecikmesi ve VDS kapasitesi, uygunluk puani */
  public static function capacity(array $c, int $n = 5): array
  {
    $host = $c['Metin2Host']; $port = (int) $c['SERVER_CONTROL_PORT']; $tok = $c['SERVER_CONTROL_TOKEN'];
    $ms = []; $sys = [];
    for ($i = 0; $i < $n; $i++) {
      $r = self::api($host, $port, $tok, '/wz_ping', 5);
      if ($r['http'] === 404 || ($r['http'] === 200 && !isset($r['json']['t']))) { $r = self::api($host, $port, $tok, '/status', 6); }
      if ($r['ok'] && $r['ms'] !== null) {
        $ms[] = $r['ms'];
        $sys = isset($r['json']['system']) ? $r['json']['system'] : $sys;
      } elseif ($i === 0 && !$r['ok']) { return ['ok' => false, 'msg' => 'Kontrol API’ye ulaşılamadı: ' . $r['err']]; }
      usleep(120000);
    }
    if (!$ms) { return ['ok' => false, 'msg' => 'Ölçüm yapılamadı']; }
    $avg = (int) round(array_sum($ms) / count($ms));
    $score = 100; $why = [];
    $pen = function ($cond, $pts, $msg) use (&$score, &$why) { if ($cond) { $score -= $pts; $why[] = $msg; } };
    $pen($avg > 150, 30, 'Ping çok yüksek (' . $avg . ' ms): hosting ile VDS farklı kıtada olabilir');
    $pen($avg > 80 && $avg <= 150, 15, 'Ping orta-yüksek (' . $avg . ' ms)');
    $pen($avg > 40 && $avg <= 80, 5, 'Ping kabul edilebilir (' . $avg . ' ms)');
    $cpu = $sys['cpu_pct'] ?? null; $ram = $sys['ram_pct'] ?? null; $disk = $sys['disk_pct'] ?? null; $ncpu = $sys['ncpu'] ?? null;
    $pen($cpu !== null && $cpu > 85, 20, 'CPU yükü çok yüksek (%' . $cpu . ')');
    $pen($cpu !== null && $cpu > 60 && $cpu <= 85, 10, 'CPU yükü yüksek (%' . $cpu . ')');
    $pen($ram !== null && $ram > 90, 25, 'RAM dolu (%' . $ram . ')');
    $pen($ram !== null && $ram > 75 && $ram <= 90, 10, 'RAM yüksek (%' . $ram . ')');
    $pen($disk !== null && $disk > 90, 25, 'Disk dolu (%' . $disk . ')');
    $pen($disk !== null && $disk > 80 && $disk <= 90, 10, 'Disk yüksek (%' . $disk . ')');
    $pen($ncpu !== null && $ncpu < 2, 10, 'Tek çekirdekli VDS: çok kanal için yetersiz kalabilir');
    $score = max(0, $score);
    return ['ok' => true, 'ping_avg' => $avg, 'ping_min' => min($ms), 'ping_max' => max($ms), 'system' => $sys, 'score' => $score,
            'label' => $score >= 80 ? 'Çok uygun' : ($score >= 55 ? 'Uygun (iyileştirme önerilir)' : 'Zayıf'), 'why' => $why];
  }

  /** Kanal/core baslat-durdur (kontrol API /start /stop /restart) */
  public static function channelControl(array $c, string $act, string $target): array
  {
    if (!in_array($act, ['start', 'stop', 'restart'], true) || !preg_match('/^(all|game|db|auth|ch\d+|ch\d+-core\d+|ch99)(,(all|game|db|auth|ch\d+|ch\d+-core\d+|ch99))*$/', $target)) {
      return ['ok' => false, 'msg' => 'Geçersiz işlem/hedef'];
    }
    $r = self::api($c['Metin2Host'], (int) $c['SERVER_CONTROL_PORT'], $c['SERVER_CONTROL_TOKEN'], '/' . $act . '?target=' . rawurlencode($target), 90);
    return ['ok' => $r['ok'], 'msg' => $r['ok'] ? 'Komut gönderildi: ' . $act . ' ' . $target : ($r['err'] ?: 'Başarısız'), 'result' => $r['json']];
  }

  /** Guclu sifreyi VDS'teki tum kanal CONFIG dosyalarina yazar (panel_wizard.py /wz_pass_set) */
  public static function pushAdminPass(array $c, string $pass, bool $dry = false): array
  {
    if (!preg_match('/^[A-Za-z0-9_\-]{10,40}$/', $pass)) { return ['ok' => false, 'msg' => 'Şifre 10-40 karakter, yalnız harf/rakam/_/- olmalı']; }
    $r = self::api($c['Metin2Host'], (int) $c['SERVER_CONTROL_PORT'], $c['SERVER_CONTROL_TOKEN'], '/wz_pass_set?pass=' . rawurlencode($pass) . ($dry ? '&dry=1' : ''), 20);
    if ($r['http'] === 404) { return ['ok' => false, 'msg' => 'VDS’teki Kontrol API eski: setup_vds.sh’ı yeniden çalıştırarak panel_wizard.py’yi kurun']; }
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['err'] ?: 'API hatası']; }
    return ['ok' => true, 'files' => $r['json']['files'] ?? [], 'backup' => $r['json']['backup'] ?? null,
            'msg' => count($r['json']['files'] ?? []) . ' CONFIG dosyası ' . ($dry ? 'değişecek (deneme)' : 'güncellendi') . '. Etkili olması için kanalları yeniden başlatın.'];
  }

  // ------------------------------------------------------------------ 4) Saat senkronu
  public static function timeProbe(mysqli $g): array
  {
    $r = @$g->query('SELECT UNIX_TIMESTAMP() u, TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW()) o, @@global.time_zone gz, @@session.time_zone sz');
    $row = $r ? $r->fetch_assoc() : null;
    if (!$row) { return ['ok' => false, 'msg' => 'MySQL saati okunamadı']; }
    $php = (int) date('Z');
    $dbOff = (int) $row['o'];
    $skew = (int) $row['u'] - time();
    return ['ok' => true, 'php_offset' => $php, 'db_offset' => $dbOff, 'skew_sec' => $skew, 'db_tz' => $row['sz'], 'php_tz' => date_default_timezone_get(),
            'same_offset' => $php === $dbOff, 'msg' => 'PHP ' . self::fmtOff($php) . ' / MySQL ' . self::fmtOff($dbOff) . ', saat farkı ' . $skew . ' sn'];
  }

  public static function fmtOff(int $sec): string
  {
    $s = $sec < 0 ? '-' : '+'; $a = abs($sec);
    return sprintf('%s%02d:%02d', $s, intdiv($a, 3600), intdiv($a % 3600, 60));
  }

  /** Oyun sunucusunun UTC farkina gore PHP saat dilimi ve DB oturum saat dilimi yapilandirmasi */
  public static function timeFix(array $probe): array
  {
    if (empty($probe['ok'])) { return []; }
    $off = $probe['db_offset'];
    $name = $off === 10800 ? 'Europe/Istanbul' : ($off % 3600 === 0 ? 'Etc/GMT' . ($off > 0 ? '-' : '+') . abs(intdiv($off, 3600)) : 'UTC');
    if ($off === 0) { $name = 'UTC'; }
    return ['TimeZone' => $name, 'DbTimeZone' => self::fmtOff($off)];
  }

  // ------------------------------------------------------------------ 4) Sema / collation onarici
  /** Oyun DB'sinde panelin bekledigi sutunlar: [db => [tablo => [sutun => DDL]]]; db '' = oyuncu veritabani */
  public static function columnSpec(): array
  {
    return [
      'account' => ['account' => [
        'cash'    => 'INT(11) NOT NULL DEFAULT 0',
        'mileage' => 'INT(11) NOT NULL DEFAULT 0',
        'mac'     => "VARCHAR(64) NOT NULL DEFAULT ''",
        'status'  => "VARCHAR(8) NOT NULL DEFAULT 'OK'",
        'availDt' => 'DATETIME NULL DEFAULT NULL',
      ]],
    ];
  }

  public static function biologDdl(): array
  {
    return [
      "CREATE TABLE IF NOT EXISTS `%DB%`.`biolog_info` (id INT NOT NULL AUTO_INCREMENT, mission_order INT NOT NULL DEFAULT 1, title VARCHAR(80) NOT NULL DEFAULT '', level INT NOT NULL DEFAULT 30, item_vnum INT UNSIGNED NOT NULL DEFAULT 0, req_count INT NOT NULL DEFAULT 10, cool_time INT NOT NULL DEFAULT 0, chance INT NOT NULL DEFAULT 100, soul_vnum INT UNSIGNED NOT NULL DEFAULT 0, soul_drop_chance INT NOT NULL DEFAULT 0, reward_item_vnum INT UNSIGNED NOT NULL DEFAULT 0, is_selectable TINYINT(1) NOT NULL DEFAULT 0, aff_type INT NOT NULL DEFAULT 0, aff_value INT NOT NULL DEFAULT 0, aff_type2 INT NOT NULL DEFAULT 0, aff_value2 INT NOT NULL DEFAULT 0, aff_type3 INT NOT NULL DEFAULT 0, aff_value3 INT NOT NULL DEFAULT 0, aff_type4 INT NOT NULL DEFAULT 0, aff_value4 INT NOT NULL DEFAULT 0, aff_type5 INT NOT NULL DEFAULT 0, aff_value5 INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (id), UNIQUE KEY uq_mission_order (mission_order)) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS `%DB%`.`biolog_settings` (id INT NOT NULL PRIMARY KEY, enabled TINYINT(1) NOT NULL DEFAULT 1, chance_item_vnum INT UNSIGNED NOT NULL DEFAULT 39023, chance_item_alt_vnum INT UNSIGNED NOT NULL DEFAULT 71035, chance_bonus_pct INT NOT NULL DEFAULT 100, time_reset_item_vnum INT UNSIGNED NOT NULL DEFAULT 96053, full_elixir_item_vnum INT UNSIGNED NOT NULL DEFAULT 96054, allow_instant_reset TINYINT(1) NOT NULL DEFAULT 1, vip_cooldown_reduce_sec INT NOT NULL DEFAULT 900, shop_npc INT NOT NULL DEFAULT 20084) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
    ];
  }

  private static function q(string $id): string { return '`' . str_replace('`', '``', $id) . '`'; }

  /**
   * Oyun DB'sini tara ve onar. Veri silmez/degistirmez: eksik sutun ekler, panel_/biolog_ tablolarinin collation'ini latin5'e cevirir.
   * Panelin kendisinin olusturmadigi (oyun cekirdegine ait) tablolarda collation farki yalniz RAPORLANIR.
   */
  public static function repairSchema(mysqli $g, string $playerDb, bool $apply = true): array
  {
    mysqli_report(MYSQLI_REPORT_OFF);
    $log = []; $warn = []; $fixed = 0;
    $ver = $g->server_info;
    $log[] = 'MySQL ' . $ver;
    $hasTable = function ($db, $t) use ($g) {
      $r = $g->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $g->real_escape_string($db) . "' AND TABLE_NAME='" . $g->real_escape_string($t) . "'");
      return $r && $r->num_rows > 0;
    };
    // biolog tablolari
    foreach (self::biologDdl() as $ddl) {
      $sql = str_replace('%DB%', $playerDb, $ddl);
      if ($apply) {
        if (!$g->query($sql)) { $warn[] = 'biolog tablosu oluşturulamadı: ' . $g->error; }
      }
    }
    // eksik sutunlar
    foreach (self::columnSpec() as $db => $tables) {
      foreach ($tables as $t => $cols) {
        if (!$hasTable($db, $t)) { $warn[] = "$db.$t tablosu yok (oyun veritabanı eksik kurulmuş olabilir)"; continue; }
        foreach ($cols as $col => $ddl) {
          $r = $g->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . $g->real_escape_string($db) . "' AND TABLE_NAME='" . $g->real_escape_string($t) . "' AND COLUMN_NAME='" . $g->real_escape_string($col) . "'");
          if ($r && $r->num_rows === 0) {
            if ($apply && $g->query('ALTER TABLE ' . self::q($db) . '.' . self::q($t) . ' ADD COLUMN ' . self::q($col) . ' ' . $ddl)) {
              $log[] = "Eksik sütun eklendi: $db.$t.$col"; $fixed++;
            } else {
              $warn[] = "Eksik sütun: $db.$t.$col" . ($apply ? ' (eklenemedi: ' . $g->error . ')' : '');
            }
          }
        }
      }
    }
    // collation
    $res = $g->query("SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $g->real_escape_string($playerDb) . "' AND TABLE_TYPE='BASE TABLE' AND TABLE_COLLATION IS NOT NULL");
    $foreign = [];
    while ($res && ($row = $res->fetch_assoc())) {
      $t = $row['TABLE_NAME']; $col = $row['TABLE_COLLATION'];
      if (preg_match('/^(latin5_|)/', $col) && strpos($col, 'latin5_') === 0) { continue; }
      if (strpos($t, 'panel_') === 0 || strpos($t, 'biolog_') === 0) {
        if ($apply && $g->query('ALTER TABLE ' . self::q($playerDb) . '.' . self::q($t) . ' CONVERT TO CHARACTER SET latin5 COLLATE latin5_turkish_ci')) {
          $log[] = "Collation düzeltildi: $t ($col → latin5_turkish_ci)"; $fixed++;
        } else { $warn[] = "Collation uyumsuz: $t ($col)" . ($apply ? ' — çevrilemedi: ' . $g->error : ''); }
      } else { $foreign[$col] = ($foreign[$col] ?? 0) + 1; }
    }
    foreach ($foreign as $col => $n) {
      $warn[] = "Oyun çekirdeğine ait $n tablo $col collation’ında (big5/latin1 vb.). Güvenlik için otomatik DEĞİŞTİRİLMEDİ; panel bağlantısı latin5 olduğundan sorun çıkarmaz.";
    }
    if ($fixed === 0 && !$warn) { $log[] = 'Şema ve collation uyumlu, düzeltme gerekmedi'; }
    return ['ok' => true, 'fixed' => $fixed, 'log' => $log, 'warn' => $warn];
  }

  /** phpMyAdmin icin oyun_yardimci.sql (oyuncu/hesap yardimci tablolari + eksik sutun tamamlama) */
  public static function gameHelperSql(string $playerDb): string
  {
    $root = self::root();
    $o  = "-- Oyun Yardimci Tablolar (oyun_yardimci.sql) — " . date('Y-m-d H:i:s') . "\n";
    $o .= "-- phpMyAdmin'de '$playerDb' (oyuncu) veritabanini secip Iceri Aktar. Mevcut veri silinmez, tekrar calistirmak guvenlidir.\n";
    $o .= "SET FOREIGN_KEY_CHECKS=0;\nUSE " . self::q($playerDb) . ";\n";
    foreach (['/sql/yonetim_install.sql', '/writable/etkinlik_takvim_install.sql'] as $f) {
      if (is_file($root . $f)) { $o .= "\n-- ==== " . basename($f) . " ====\n" . trim((string) file_get_contents($root . $f)) . "\n"; }
    }
    $o .= "\n-- ==== Biyolog tablolari ====\n";
    foreach (self::biologDdl() as $ddl) { $o .= str_replace('%DB%', $playerDb, $ddl) . ";\n"; }
    $o .= "\n-- ==== Eksik sutunlari tamamla (varsa dokunmaz) ====\n";
    foreach (self::columnSpec() as $db => $tables) {
      foreach ($tables as $t => $cols) {
        foreach ($cols as $col => $ddl) {
          $alter = 'ALTER TABLE ' . self::q($db) . '.' . self::q($t) . ' ADD COLUMN ' . self::q($col) . ' ' . $ddl;
          $o .= "SET @s := (SELECT IF(COUNT(*)=0, '" . str_replace("'", "''", $alter) . "', 'SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$t' AND COLUMN_NAME='$col');\nPREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;\n";
        }
      }
    }
    return $o . "SET FOREIGN_KEY_CHECKS=1;\n";
  }

  public static function panelSqlPath(): string { return self::root() . '/sql/panel_schema.sql'; }

  // ------------------------------------------------------------------ 2) Yeni sezon temiz baslangic
  /** Silinecek (TRUNCATE) tablolar: hesap, karakter, lonca, log ... Esya/mob/NPC/biyolog ayarlari KORUNUR. */
  public static function wipeTables(): array
  {
    return [
      'player' => ['player', 'player_index', 'player_deleted', 'item', 'item_award', 'quest', 'affect', 'messenger_list', 'safebox', 'mall',
                   'guild', 'guild_grade', 'guild_member', 'guild_comment', 'guild_war', 'guild_war_bet', 'guild_war_reservation', 'guild_skill', 'guild_land',
                   'marriage', 'wedding', 'myshop_pricelist', 'horse_name', 'sms_pool', 'reserved_name', 'player_gift', 'player_shop', 'offline_shop',
                   'biolog_player', 'player_biolog', 'ranking', 'event_ranking', 'panel_char_trash', 'panel_ban_ip', 'panel_ban_hwid', 'panel_ban_extra'],
      'account' => ['account', 'block_exception', 'iplist', 'ipcafe', 'account_login_log'],
      'log'     => ['*'],
    ];
  }
  // Korunanlar (bilgi amacli): item_proto, mob_proto, shop, shop_item, refine_proto, skill_proto, banword, object_proto, land, biolog_info, biolog_settings, panel_* ayar tablolari

  /** @return array{ok:bool,log:array} */
  public static function wipe(mysqli $g, string $playerDb): array
  {
    mysqli_report(MYSQLI_REPORT_OFF);
    $log = [];
    $g->query('SET FOREIGN_KEY_CHECKS=0');
    foreach (self::wipeTables() as $db => $tables) {
      $real = $db === 'player' ? $playerDb : $db;
      $ex = [];
      $r = $g->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $g->real_escape_string($real) . "' AND TABLE_TYPE='BASE TABLE'");
      while ($r && ($row = $r->fetch_row())) { $ex[] = $row[0]; }
      if (!$ex) { $log[] = "$real: veritabanı/tablo yok, atlandı"; continue; }
      $list = $tables === ['*'] ? $ex : array_values(array_intersect($tables, $ex));
      $n = 0;
      foreach ($list as $t) {
        if ($g->query('TRUNCATE TABLE ' . self::q($real) . '.' . self::q($t))) { $n++; }
        else { $log[] = "UYARI: $real.$t temizlenemedi: " . $g->error; }
      }
      $log[] = "$real: $n tablo temizlendi";
    }
    $g->query('SET FOREIGN_KEY_CHECKS=1');
    $log[] = 'Korunanlar: eşya (item_proto), mob (mob_proto), NPC/mağaza (shop*), biyolog ayarları, harita/yapılandırma tabloları';
    return ['ok' => true, 'log' => $log];
  }

  // ------------------------------------------------------------------ 5) Profil (sifreli JSON)
  public static function profileKeys(): array
  {
    return ['SiteUrl', 'SqlHost', 'SqlPort', 'SqlTable', 'SqlUser', 'SqlPassword', 'Metin2Host', 'Metin2DbPort', 'Metin2DbName', 'Metin2User', 'Metin2Password',
            'SERVER_CONTROL_PORT', 'SERVER_CONTROL_TOKEN', 'FREEBSD_TERM_PORT', 'FREEBSD_TERM_TOKEN', 'FREEBSD_TERM_ENABLED', 'p2pHost', 'p2pPassword', 'p2pPorts', 'p2pChannel', 'p2pStatus'];
  }

  public static function profileEncrypt(array $cfg, string $pass): string
  {
    if (strlen($pass) < 6) { throw new RuntimeException('Profil parolası en az 6 karakter olmalı'); }
    $data = [];
    foreach (self::profileKeys() as $k) { if (array_key_exists($k, $cfg)) { $data[$k] = $cfg[$k]; } }
    $salt = random_bytes(16); $iv = random_bytes(12); $iter = 120000;
    $key = hash_pbkdf2('sha256', $pass, $salt, $iter, 32, true);
    $tag = '';
    $ct = openssl_encrypt(json_encode(['v' => 2, 'created' => date('c'), 'config' => $data], JSON_UNESCAPED_UNICODE), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'm2profil');
    if ($ct === false) { throw new RuntimeException('Şifreleme başarısız'); }
    return json_encode(['format' => 'm2profil', 'v' => 2, 'kdf' => 'pbkdf2-sha256', 'iter' => $iter, 'salt' => base64_encode($salt), 'iv' => base64_encode($iv),
                        'tag' => base64_encode($tag), 'ct' => base64_encode($ct)], JSON_PRETTY_PRINT);
  }

  public static function profileDecrypt(string $json, string $pass): ?array
  {
    $j = json_decode($json, true);
    if (!is_array($j) || ($j['format'] ?? '') !== 'm2profil') { return null; }
    $key = hash_pbkdf2('sha256', $pass, (string) base64_decode($j['salt']), min(500000, (int) $j['iter']), 32, true);
    $pt = openssl_decrypt((string) base64_decode($j['ct']), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, (string) base64_decode($j['iv']), (string) base64_decode($j['tag']), 'm2profil');
    if ($pt === false) { return null; }
    $d = json_decode($pt, true);
    if (!is_array($d) || !isset($d['config'])) { return null; }
    return array_intersect_key($d['config'], array_flip(self::profileKeys()));
  }

  // ------------------------------------------------------------------ 5) serverinfo.py / client pack
  public static function serverinfoPy(string $ip, array $channels, int $authPort = 11002, string $name = 'Metin2'): string
  {
    $ip = preg_replace('/[^0-9A-Za-z\.\-:]/', '', $ip);
    $name = preg_replace('/[^A-Za-z0-9 _\-]/', '', $name) ?: 'Metin2';
    $chan = ''; $i = 1;
    foreach ($channels as $p) {
      $chan .= sprintf("\t\t\t%d : {\"key\":%d, \"name\":\"CH%d\", \"ip\":\"%s\", \"tcp_port\":%d, \"udp_port\":%d, \"state\":STATE_NONE},\n", $i, 10 + $i, $i, $ip, (int) $p, (int) $p);
      $i++;
    }
    $first = (int) (reset($channels) ?: 12002);
    return "# -*- coding: utf-8 -*-\n# Panel Kurulum Sihirbazi V2 tarafindan uretildi (" . date('Y-m-d H:i') . ")\n"
      . "# NOT: Kendi client pack'inizdeki serverinfo.py bicimiyle karsilastirin; alan adlari ayniysa dogrudan kopyalayin.\n"
      . "import app\n\napp.ServerName = None\n\nSTATE_NONE = \"...\"\nSTATE_DICT = {\n\t0 : \"....\",\n\t1 : \"NORM\",\n\t2 : \"BUSY\",\n\t3 : \"FULL\"\n}\n\n"
      . "SERVER_NAME = \"$name\"\nSERVER_IP = \"$ip\"\nAUTH_PORT = $authPort\n\n"
      . "REGION_NAME_DICT = {\n\t0 : \"$name\",\n}\n\n"
      . "REGION_AUTH_SERVER_DICT = {\n\t0 : {\n\t\t1 : { \"ip\":\"$ip\", \"port\":$authPort, },\n\t},\n}\n\n"
      . "REGION_DICT = {\n\t0 : {\n\t\t1 : { \"name\" :\"$name\",\n\t\t\t\"channel\" : {\n" . $chan . "\t\t\t},\n\t\t},\n\t},\n}\n\n"
      . "MARKADDR_DICT = {\n\t10 : { \"ip\" : \"$ip\", \"tcp_port\" : $first, \"mark\" : \"10.tga\", \"symbol_path\" : \"10\", },\n}\n\n"
      . "TESTADDR = { \"ip\" : \"$ip\", \"tcp_port\" : $first, \"udp_port\" : $first, }\n";
  }

  public static function rootPackBat(): string
  {
    return "@echo off\r\nchcp 65001 >nul\r\ntitle Root pack olustur\r\n"
      . "echo 1) Client klasorunuzdeki 'root' pack kaynak klasorunu bu dosyanin yanina 'root' adiyla koyun.\r\n"
      . "echo 2) PackMakerLite.exe dosyasini bu klasore koyun.\r\n"
      . "if not exist root\\ (echo HATA: root klasoru yok & pause & exit /b 1)\r\n"
      . "copy /Y serverinfo.py root\\serverinfo.py >nul\r\n"
      . "echo serverinfo.py root\\ icine kopyalandi.\r\n"
      . "if exist PackMakerLite.exe (start \"\" PackMakerLite.exe) else (echo PackMakerLite.exe bulunamadi - elle acip 'root' klasorunu paketleyin)\r\n"
      . "echo PackMakerLite'ta: root klasorunu secin, ciktiyi root.eix + root.epk olarak kaydedip client\\pack\\ icine koyun.\r\npause\r\n";
  }

  // ------------------------------------------------------------------ 3) SSH ile tek tik VDS kurulumu
  /** Eklenti yoksa gomulu phpseclib 2 (saf PHP) kullanilir */
  public static function phpseclibLoad(): bool
  {
    static $ok = null;
    if ($ok !== null) { return $ok; }
    $base = self::root() . '/app/ThirdParty/phpseclib2';
    if (!is_file($base . '/phpseclib/Net/SSH2.php')) { return $ok = false; }
    spl_autoload_register(function ($c) use ($base) {
      if (strpos($c, 'phpseclib\\') === 0) {
        $f = $base . '/' . str_replace('\\', '/', $c) . '.php';
        if (is_file($f)) { require_once $f; }
      }
    });
    if (is_file($base . '/phpseclib/bootstrap.php')) { require_once $base . '/phpseclib/bootstrap.php'; }
    return $ok = class_exists('phpseclib\\Net\\SSH2');
  }

  public static function sshBackend(): string
  {
    if (function_exists('ssh2_connect')) { return 'ssh2'; }
    return self::phpseclibLoad() ? 'phpseclib' : '';
  }

  public static function sshAvailable(): bool { return self::sshBackend() !== ''; }

  public static function manualSshCommand(string $vdsIp, string $allowIp = '', bool $tunnel = true): string
  {
    $ip = preg_replace('/[^0-9A-Za-z\.\-:]/', '', $vdsIp) ?: 'VDS_IP';
    $opt = ($tunnel ? ' --tunnel' : '') . ($allowIp !== '' ? ' --allow ' . preg_replace('/[^0-9A-Za-z\.\-:]/', '', $allowIp) : '');
    return 'scp -r baslangic_freebsd root@' . $ip . ':/root/ && ssh root@' . $ip . ' "cd /root/baslangic_freebsd && sh setup_vds.sh' . $opt . '"';
  }

  /** baslangic_freebsd/ dosyalarini yukleyip setup_vds.sh calistirir; token'i geri dondurur. Parola saklanmaz. */
  public static function sshInstall(string $host, int $sshPort, string $user, string $pass, array $opt = []): array
  {
    $backend = self::sshBackend();
    if ($backend === '') {
      $f = self::root() . '/app/ThirdParty/phpseclib2/phpseclib/Net/SSH2.php';
      $why = !is_file($f) ? 'dosya yok: app/ThirdParty/phpseclib2/phpseclib/Net/SSH2.php (klasörü hostinge yükleyin)' : 'dosya var ama yüklenemedi (PHP ' . PHP_VERSION . ', openssl: ' . (extension_loaded('openssl') ? 'var' : 'YOK') . ')';
      return ['ok' => false, 'manual' => true, 'why' => $why, 'msg' => 'Gömülü SSH (phpseclib) kullanılamıyor — ' . $why];
    }
    $src = self::root() . '/baslangic_freebsd';
    if (!is_dir($src)) { return ['ok' => false, 'msg' => 'baslangic_freebsd klasörü pakette yok']; }
    $sshPort = $sshPort ?: 22;
    $stage = '/root/baslangic_freebsd';
    $files = [];
    foreach (new DirectoryIterator($src) as $f) {
      if ($f->isFile() && !preg_match('/\.(bak|pyc)|\.bak_|^\./i', $f->getFilename())) { $files[$f->getFilename()] = $f->getPathname(); }
    }
    $pk = [];
    foreach (glob($src . '/pkg/*.pkg') ?: [] as $x) { $pk['pkg/' . basename($x)] = $x; }
    $args = '';
    if (!empty($opt['newtoken'])) { $args .= ' --new-token'; }
    if (!empty($opt['tunnel'])) { $args .= ' --tunnel'; }
    elseif (!empty($opt['port'])) { $args .= ' --port ' . (int) $opt['port']; }
    if (!empty($opt['allow']) && filter_var($opt['allow'], FILTER_VALIDATE_IP)) { $args .= ' --allow ' . $opt['allow']; }
    if (!empty($opt['game_dir']) && preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $opt['game_dir']) && $opt['game_dir'] !== '/usr/game') { $args .= ' --game-dir ' . $opt['game_dir']; }
    if (!empty($opt['ip']) && filter_var($opt['ip'], FILTER_VALIDATE_IP)) { $args .= ' --ip ' . $opt['ip']; }   // panel_control IP'si = forma girilen VDS IP'si
    $cmd = 'cd ' . $stage . ' && sh setup_vds.sh' . $args;
    $sent = 0; $out = ''; $fp = '';

    if ($backend === 'ssh2') {
      $con = @ssh2_connect($host, $sshPort);
      if (!$con) { return ['ok' => false, 'msg' => 'SSH bağlantısı kurulamadı (' . $host . ':' . $sshPort . ')']; }
      $fp = ssh2_fingerprint($con, SSH2_FINGERPRINT_SHA1 | SSH2_FINGERPRINT_HEX);
      if (!@ssh2_auth_password($con, $user, $pass)) { return ['ok' => false, 'msg' => 'SSH kimlik doğrulaması reddedildi', 'fingerprint' => $fp]; }
      $run = function ($c) use ($con) {
        $s = ssh2_exec($con, $c);   // csh uyumlu: yonlendirme/$? yok
        stream_set_blocking($s, true); stream_set_timeout($s, 280);
        return stream_get_contents($s);
      };
      $run('mkdir -p ' . $stage . '/pkg');
      foreach (array_merge($files, $pk) as $rel => $path) { if (@ssh2_scp_send($con, $path, $stage . '/' . $rel, 0644)) { $sent++; } }
      $out = '';   // kurulum betigi asagida vdsSh() ile (csh-uyumlu) calistirilir
    } else {
      try {
        $ssh = new \phpseclib\Net\SSH2($host, $sshPort, 15);
        $hk = (string) @$ssh->getServerPublicHostKey();
        if ($hk === '') { return ['ok' => false, 'msg' => 'SSH bağlantısı kurulamadı (' . $host . ':' . $sshPort . ') — IP/port/güvenlik duvarını kontrol edin']; }
        $fp = $hk !== '' ? 'SHA256:' . rtrim(base64_encode(hash('sha256', base64_decode(explode(' ', $hk)[1] ?? '') ?: $hk, true)), '=') : '';
        if (!@$ssh->login($user, $pass)) { return ['ok' => false, 'msg' => 'SSH kimlik doğrulaması reddedildi', 'fingerprint' => $fp]; }
        $ssh->setTimeout(280);
        $ssh->exec('mkdir -p ' . $stage . '/pkg');
        $scp = new \phpseclib\Net\SCP($ssh);
        foreach (array_merge($files, $pk) as $rel => $path) { if (@$scp->put($stage . '/' . $rel, $path, \phpseclib\Net\SCP::SOURCE_LOCAL_FILE)) { $sent++; } }
        $out = '';
        $ssh->disconnect();
      } catch (\Throwable $e) {
        return ['ok' => false, 'msg' => 'SSH bağlantısı kurulamadı (' . $host . ':' . $sshPort . '): ' . substr($e->getMessage(), 0, 120)];
      }
    }
    if ($sent === 0) { return ['ok' => false, 'fingerprint' => $fp, 'sent' => 0, 'backend' => $backend, 'msg' => 'Kurulum dosyaları VDS’e yüklenemedi (SCP/SFTP kapalı ya da /root yazılamıyor)']; }
    $rr = self::vdsSh($host, $sshPort, $pass, $cmd, 280);   // cd + setup_vds.sh; stderr stdout'a alinir
    $out = (string) $rr['out'];
    if (!$rr['ok'] && trim($out) === '') { return ['ok' => false, 'fingerprint' => $fp, 'sent' => $sent, 'backend' => $backend, 'msg' => $rr['msg']]; }
    $res = ['ok' => false, 'fingerprint' => $fp, 'sent' => $sent, 'backend' => $backend];
    if (preg_match('/PANEL_RESULT_TOKEN=([0-9A-Za-z]{16,})/', $out, $m)) { $res['token'] = $m[1]; }
    if (preg_match('/PANEL_RESULT_PORT=(\d+)/', $out, $m)) { $res['port'] = (int) $m[1]; }
    if (preg_match('/PANEL_RESULT_IP=([0-9\.]+)/', $out, $m)) { $res['ip'] = $m[1]; }
    $res['ok'] = isset($res['token']);
    $tail = preg_replace('/(TOKEN|token)[=:]\s*\S+/', '$1=***', $out);
    $res['log'] = implode("\n", array_slice(explode("\n", trim($tail)), -12));
    $res['msg'] = $res['ok'] ? 'VDS kurulumu tamam, token alındı' : 'Kurulum çıktısında token bulunamadı (log’a bakın)';
    return $res;
  }

  // ------------------------------------------------------------------ Tek ekran sihirbaz yardimcilari

  /** Kurulum oncesi hizli gereksinim kontrolu. @return array{checks:array,blocked:bool} ; her kontrol: [label,status(ok|warn|bad),msg] */
  public static function requirements(): array
  {
    $c = []; $root = self::root();
    $add = function ($label, $st, $msg) use (&$c) { $c[] = ['label' => $label, 'status' => $st, 'msg' => $msg]; };
    $v = PHP_VERSION;
    $add('PHP sürümü', version_compare($v, '7.4.0', '>=') ? 'ok' : 'bad', $v . (version_compare($v, '7.4.0', '>=') ? '' : ' — en az 7.4 gerekli (hosting panelinden PHP sürümünü yükseltin)'));
    foreach (['mysqli' => true, 'curl' => true, 'zip' => true, 'mbstring' => true, 'json' => true, 'openssl' => true, 'ssh2' => false] as $ext => $must) {
      $ok = extension_loaded($ext);
      if ($ext === 'ssh2' && !$ok) {
        if (self::phpseclibLoad()) { $add('ssh2 eklentisi', 'ok', 'yüklü değil ama gömülü SSH (phpseclib) kullanılacak'); }
        else { $add('ssh2 eklentisi', 'bad', 'ne ssh2 ne de gömülü SSH bulunamadı (app/ThirdParty klasörü eksik)'); }
        continue;
      }
      $add($ext . ' eklentisi', $ok ? 'ok' : ($must ? 'bad' : 'warn'), $ok ? 'yüklü' : 'yüklü değil — hosting panelinden “PHP Eklentileri / Select PHP Version” bölümünden açın');
    }
    $toB = function ($x) { $x = trim((string) $x); $n = (float) $x; $u = strtolower(substr($x, -1)); return $u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)); };
    $up = $toB(ini_get('upload_max_filesize')); $po = $toB(ini_get('post_max_size'));
    $upOk = $up >= 64 * 1048576 && ($po >= 64 * 1048576 || $po == 0);
    $add('Dosya yükleme limiti (64M)', $upOk ? 'ok' : 'warn', 'upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ($upOk ? '' : ' — Otopack yamaları için hosting panelinden en az 64M yapın (kurulumu engellemez)'));
    foreach (['writable', 'writable/cache', 'writable/session', 'otopack'] as $d) {
      $p = $root . '/' . $d;
      if (!is_dir($p)) { @mkdir($p, 0775, true); }
      $w = is_dir($p) && is_writable($p);
      $add('Klasör izni: ' . $d . '/', $w ? 'ok' : 'bad', $w ? 'yazılabilir' : 'yazılamıyor — dosya yöneticisinden izni 775 yapın');
    }
    $sql = is_file($root . '/sql/panel_schema.sql');
    $add('Kurulum dosyaları', $sql && is_file($root . '/baslangic_freebsd/kur_vds.sh') ? 'ok' : 'bad', $sql && is_file($root . '/baslangic_freebsd/kur_vds.sh') ? 'eksiksiz' : 'sql/ veya baslangic_freebsd/kur_vds.sh eksik — ZIP tam açılmamış');
    $blocked = false;
    foreach ($c as $x) { if ($x['status'] === 'bad') { $blocked = true; } }
    return ['checks' => $c, 'blocked' => $blocked];
  }

  /** VDS'te komut calistirir (ssh2 veya phpseclib). @return array{ok:bool,out:string,msg:string,fingerprint:string} */
  public static function sshExec(string $host, int $port, string $user, string $pass, string $cmd, int $timeout = 30): array
  {
    $backend = self::sshBackend();
    $port = $port ?: 22;
    if ($backend === '') { return ['ok' => false, 'out' => '', 'fingerprint' => '', 'msg' => 'Gömülü SSH (phpseclib) kullanılamıyor']; }
    if (!self::tcpOpen($host, $port, 4)) { return ['ok' => false, 'out' => '', 'fingerprint' => '', 'msg' => "SSH portuna ($host:$port) ulaşılamıyor: IP adresi doğru mu, VDS açık mı?"]; }
    try {
      if ($backend === 'ssh2') {
        $con = @ssh2_connect($host, $port);
        if (!$con) { return ['ok' => false, 'out' => '', 'fingerprint' => '', 'msg' => 'SSH bağlantısı kurulamadı']; }
        $fp = ssh2_fingerprint($con, SSH2_FINGERPRINT_SHA1 | SSH2_FINGERPRINT_HEX);
        if (!@ssh2_auth_password($con, $user, $pass)) { return ['ok' => false, 'out' => '', 'fingerprint' => $fp, 'msg' => 'SSH root şifresi yanlış']; }
        $s = ssh2_exec($con, $cmd . ' 2>&1');
        stream_set_blocking($s, true); stream_set_timeout($s, $timeout);
        return ['ok' => true, 'out' => (string) stream_get_contents($s), 'fingerprint' => $fp, 'msg' => ''];
      }
      $ssh = new \phpseclib\Net\SSH2($host, $port, 15);
      if (!@$ssh->login($user, $pass)) { return ['ok' => false, 'out' => '', 'fingerprint' => '', 'msg' => 'SSH root şifresi yanlış (ya da root girişi kapalı)']; }
      $ssh->setTimeout($timeout);
      $out = (string) $ssh->exec($cmd . ' 2>&1');
      $ssh->disconnect();
      return ['ok' => true, 'out' => $out, 'fingerprint' => '', 'msg' => ''];
    } catch (\Throwable $e) {
      return ['ok' => false, 'out' => '', 'fingerprint' => '', 'msg' => 'SSH hatası: ' . substr($e->getMessage(), 0, 120)];
    }
  }

  /** VDS'te oyun dizinini bulur. @return array{ok:bool,dir:string,os:string,msg:string} */
  public static function detectGameDir(string $host, int $port, string $user, string $pass): array
  {
    $cmd = 'uname -s; for d in /usr/game /home/game /home/metin2 /usr/home/game /srv/game /game; do if [ -d "$d" ] && { [ -e "$d/db" ] || [ -e "$d/auth" ] || [ -d "$d/channel1" ] || [ -d "$d/ch1" ] || [ -d "$d/share" ]; }; then echo "GAMEDIR=$d"; break; fi; done';
    $r = self::sshExec($host, $port, $user, $pass, $cmd, 20);
    if (!$r['ok']) { return ['ok' => false, 'dir' => '', 'os' => '', 'msg' => $r['msg'], 'fingerprint' => $r['fingerprint']]; }
    $os = trim((string) strtok($r['out'], "\n"));
    $dir = preg_match('/^GAMEDIR=(\/[A-Za-z0-9_.\/\-]+)/m', $r['out'], $m) ? $m[1] : '';
    return ['ok' => true, 'dir' => $dir, 'os' => $os, 'msg' => '', 'fingerprint' => $r['fingerprint']];
  }

  // ------------------------------------------------------------------ Bos VDS: Game + MySQL arsivlerini otomatik kurma

  /** Arsiv indirme URL'si: yalniz http/https; bosluk, kontrol karakteri, tirnak ve ters egik cizgi yok. */
  public static function archiveUrlOk(string $u): bool
  {
    return strlen($u) <= 600 && (bool) preg_match('#^https?://[^\s\x00-\x1f\'"`\\\\<>]+$#i', $u) && filter_var($u, FILTER_VALIDATE_URL) !== false;
  }

  /** Betigi base64 ile tasiyip VDS'te `sh` ile calistirir (root kabugu csh olsa da calisir; tirnak sorunu olmaz). */
  public static function vdsSh(string $host, int $port, string $pass, string $script, int $timeout = 60): array
  {
    // Betik SCP/SFTP ile dosya olarak yuklenir (uzun komut satiri/b64decode gerekmez), sonra `sh dosya` calisir ve silinir.
    $backend = self::sshBackend();
    $port = $port ?: 22;
    $fail = function ($m) { return ['ok' => false, 'out' => '', 'fingerprint' => '', 'msg' => $m]; };
    if ($backend === '') { return $fail('Gömülü SSH (phpseclib) kullanılamıyor'); }
    if (!self::tcpOpen($host, $port, 4)) { return $fail("SSH portuna ($host:$port) ulaşılamıyor"); }
    $remote = '/root/.mekan2_' . bin2hex(random_bytes(4)) . '.sh';
    // Betik kendi stderr'ini stdout'a alir ve kendini siler: uzak kabuk csh olsa bile komut satiri duz kalir (yonlendirme/$? yok).
    $body = "exec 2>&1\nrm -f \"\$0\"\n" . $script . "\necho M2_SH_END\n";
    $run = 'sh ' . $remote;
    $out = ''; $diag = '';
    try {
      if ($backend === 'ssh2') {
        $con = @ssh2_connect($host, $port);
        if (!$con) { return $fail('SSH bağlantısı kurulamadı'); }
        if (!@ssh2_auth_password($con, 'root', $pass)) { return $fail('SSH root şifresi yanlış'); }
        $tmp = tempnam(sys_get_temp_dir(), 'm2'); file_put_contents($tmp, $body);
        $up = @ssh2_scp_send($con, $tmp, $remote, 0600); @unlink($tmp);
        if (!$up) { return $fail('Betik VDS’e yüklenemedi (SCP reddedildi)'); }
        $s = ssh2_exec($con, $run);
        stream_set_blocking($s, true); stream_set_timeout($s, $timeout);
        $out = (string) stream_get_contents($s);
      } else {
        $ssh = new \phpseclib\Net\SSH2($host, $port, 15);
        if (!@$ssh->login('root', $pass)) { return $fail('SSH root şifresi yanlış (ya da root girişi kapalı)'); }
        $ssh->setTimeout($timeout);
        $up = false;
        try { $up = (bool) @(new \phpseclib\Net\SCP($ssh))->put($remote, $body); } catch (\Throwable $e) { $diag = 'SCP: ' . substr($e->getMessage(), 0, 80); }
        if (!$up) {
          try { $sf = new \phpseclib\Net\SFTP($host, $port, 15); if (@$sf->login('root', $pass)) { $up = (bool) @$sf->put($remote, $body); $sf->disconnect(); } }
          catch (\Throwable $e) { $diag .= ' SFTP: ' . substr($e->getMessage(), 0, 80); }
        }
        if (!$up) { return $fail('Betik VDS’e yüklenemedi (SCP ve SFTP başarısız; sshd’de sftp/scp kapalı olabilir) ' . $diag); }
        $out = (string) $ssh->exec($run);
        $diag = 'çıkış kodu: ' . var_export($ssh->getExitStatus(), true) . ($ssh->isTimeout() ? ', zaman aşımı' : '');
        if (strpos($out, 'M2_SH_END') === false) {   // tani: uzak kabuk ve dosya durumu
          $ssh->setTimeout(15);
          $dg = trim((string) $ssh->exec('echo SHELL=$SHELL; uname -sr; ls -l ' . $remote));
          $diag .= ' | tani: ' . substr(str_replace("\n", ' ; ', $dg), 0, 200);
        }
        $ssh->disconnect();
      }
    } catch (\Throwable $e) {
      return $fail('SSH hatası: ' . substr($e->getMessage(), 0, 120));
    }
    $ok = strpos($out, 'M2_SH_END') !== false || (bool) preg_match('/^HATA=/m', $out);
    $clean = trim(preg_replace('/M2_SH_END/', '', $out));
    return ['ok' => $ok, 'out' => $out, 'fingerprint' => '', 'msg' => $ok ? '' : 'VDS’te betik çalıştırılamadı' . ($clean !== '' ? ': ' . substr($clean, -200) : ' (çıktı boş)') . ($diag !== '' ? ' [' . $diag . ']' : '')];
  }

  /**
   * Veri tasimadan/indirmeden ONCE: VDS'te Python 3 kurulabilecek mi? FreeBSD 13 ve eski surumlerin pkg depolari kapatildi (404);
   * python3 yoksa ve yerel baslangic_freebsd/pkg/*.pkg paketi de yoksa kurulum bastan durdurulur.
   * @return array{ok:bool,msg:string,rel:string}
   */
  public static function vdsOnKontrol(string $host, int $port, string $pass): array
  {
    $sh = <<<'SH'
echo "VDS_REL=$(uname -r)"
echo "VDS_ARCH=$(uname -m)"
if command -v python3 >/dev/null 2>&1; then echo "VDS_PY=var"; else echo "VDS_PY=yok"; fi
if [ -x /libexec/ld-elf32.so.1 ]; then echo "VDS_L32=var"; else echo "VDS_L32=yok"; fi
SH;
    $r = self::vdsSh($host, $port, $pass, $sh, 30);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg'], 'rel' => '']; }
    $rel = preg_match('/VDS_REL=(\S+)/', $r['out'], $m) ? $m[1] : '';
    $major = (int) $rel;
    $py = strpos($r['out'], 'VDS_PY=var') !== false;
    $pk = glob(self::root() . '/baslangic_freebsd/pkg/*.pkg') ?: [];
    $arch = preg_match('/VDS_ARCH=(\S+)/', $r['out'], $m) ? $m[1] : '';
    if ($arch === 'amd64' && strpos($r['out'], 'VDS_L32=yok') !== false) {
      return ['ok' => false, 'rel' => $rel, 'msg' => 'VDS amd64 ama 32 bit çalıştırma desteği (lib32, /libexec/ld-elf32.so.1) yok. Oyun dosyaları 32 bit olduğu için çalışmaz. Çözüm: FreeBSD kurulumunda “lib32” bileşenini seçtirin ya da VDS’i lib32 dahil yeniden kurdurun. (Hiçbir veri taşınmadı/indirilmedi.)'];
    }
    if ($major > 0 && $major < 14 && !$py && !$pk) {
      return ['ok' => false, 'rel' => $rel, 'msg' => 'VDS’te FreeBSD ' . $rel . ' var ve Python 3 kurulu değil. FreeBSD 13 ve eski sürümlerin paket depoları kapatıldığı (pkg.freebsd.org 404) için Kontrol API’nin gerektirdiği Python 3 internetten kurulamaz. Çözüm: VDS’i FreeBSD 14.x (amd64) ile yeniden kurdurun; ya da bu sürüme uygun python3 .pkg dosyalarını baslangic_freebsd/pkg/ klasörüne koyun. (Hiçbir veri taşınmadı/indirilmedi.)'];
    }
    return ['ok' => true, 'rel' => $rel, 'msg' => 'FreeBSD ' . $rel . ($py ? ', Python 3 kurulu' : ', Python 3 pkg ile kurulacak')];
  }
  /**
   * Oyunun ihtiyac duydugu eski 32 bit kutuphaneleri (libIL, libtiff.so.4, libmysqlclient.so.18, GNU libstdc++ ...) kurar.
   * $url bos ise yalniz denetim yapar. amd64'te /usr/lib32, i386'da /usr/lib; var olan farkli dosya /root/mekan2_lib_yedek'e alinir.
   * Sonunda oyun binary'lerinde eksik kutuphane ("not found") var mi kontrol eder.
   * @return array{ok:bool,msg:string,eksik:string[]}
   */
  public static function vdsLibKur(string $host, int $port, string $pass, string $url, string $gameDir = '/usr/game'): array
  {
    if ($url !== '' && !self::archiveUrlOk($url)) { return ['ok' => false, 'msg' => 'Kütüphane paketi adresi geçersiz', 'eksik' => []]; }
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    $sh = <<<'SH'
URL=__URL__
G=__GAMEDIR__
ARCH=$(uname -m)
if [ "$ARCH" = "amd64" ]; then DST=/usr/lib32; LDC="ldconfig -32 -m"; else DST=/usr/lib; LDC="ldconfig -m"; fi
N=0
if [ -n "$URL" ]; then
  [ "$ARCH" != "amd64" ] || [ -x /libexec/ld-elf32.so.1 ] || { echo "HATA=lib32 (ld-elf32.so.1) yok"; exit 1; }
  W=/root/mekan2_dl; mkdir -p "$W" /root/mekan2_lib_yedek "$DST"; cd "$W" || exit 1
  rm -rf libs.tar.gz m2libs_x; mkdir m2libs_x
  fetch -q -o libs.tar.gz "$URL" || curl -fsSL -o libs.tar.gz "$URL"
  [ -s libs.tar.gz ] || { echo "HATA=kutuphane paketi indirilemedi"; exit 1; }
  gzip -t libs.tar.gz; [ $? -le 2 ] || { echo "HATA=kutuphane paketi bozuk (gzip degil)"; exit 1; }
  tar -xzf libs.tar.gz -C m2libs_x || { echo "HATA=kutuphane paketi acilamadi"; exit 1; }
  [ -d m2libs_x/m2libs ] || { echo "HATA=pakette m2libs/ klasoru yok"; exit 1; }
  for f in m2libs_x/m2libs/*; do
    b=$(basename "$f")
    if [ -f "$DST/$b" ] && ! cmp -s "$f" "$DST/$b"; then cp -p "$DST/$b" "/root/mekan2_lib_yedek/$b.orig"; fi
    cp "$f" "$DST/$b" && chmod 755 "$DST/$b" && N=$((N+1))
  done
  $LDC "$DST"
  rm -rf libs.tar.gz m2libs_x
fi
echo "LIB_KURULAN=$N"
MISS=""
for b in "$G/channel1/game" "$G/auth/game" "$G/db/db" "$G/game99/game"; do
  [ -e "$b" ] || continue
  m=$(ldd "$b" 2>&1 | grep -i "not found" | awk '{print $1}' | tr '\n' ' ')
  [ -z "$m" ] || MISS="$MISS $m"
  v=$(cd "$(dirname "$b")" && timeout 3 "$b" 2>&1 < /dev/null | grep -i "version" | grep -i "not found" | head -2 | tr ' ' '_' | tr '\n' ' ')
  [ -z "$v" ] || MISS="$MISS SURUM:$v"
done
echo "LIB_EKSIK=$(echo $MISS | tr ' ' '\n' | sort -u | tr '\n' ' ')"
SH;
    $sh = strtr($sh, ['__URL__' => escapeshellarg($url), '__GAMEDIR__' => escapeshellarg($gameDir)]);
    $r = self::vdsSh($host, $port, $pass, $sh, 120);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg'], 'eksik' => []]; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'Kütüphane kurulumu başarısız: ' . trim($m[1]), 'eksik' => []]; }
    $n = preg_match('/LIB_KURULAN=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $eksik = preg_match('/LIB_EKSIK=(.*)/', $r['out'], $m) ? array_values(array_filter(preg_split('/\s+/', trim($m[1])))) : [];
    $msg = ($url !== '' ? $n . ' eski 32 bit kütüphane kuruldu (var olanlar /root/mekan2_lib_yedek’e alındı)' : 'Kütüphane paketi adresi verilmedi: yalnız denetim yapıldı') . ($eksik ? ' · EKSİK: ' . implode(', ', $eksik) : ' · oyun binary’lerinde eksik kütüphane yok');
    return ['ok' => true, 'msg' => $msg, 'eksik' => $eksik];
  }

  /** /usr/game ve /var/db/mysql doluysa MySQL'i durdurup /root/mekan2_yedek_TS altina TASIR (silmez). */
  public static function vdsYedekle(string $host, int $port, string $pass, string $ts): array
  {
    $ts = preg_replace('/[^0-9_]/', '', $ts);
    $sh = <<<'SH'
B=/root/mekan2_yedek___TS__
[ "$(uname -s)" = "FreeBSD" ] || { echo "HATA=FreeBSD degil"; exit 1; }
echo "BOS_MB=$(df -k /root | awk 'NR==2{print int($4/1024)}')"
mkdir -p "$B" || { echo "HATA=yedek klasoru olusturulamadi"; exit 1; }
service mysql-server onestop >/dev/null 2>&1 || service mysql-server stop >/dev/null 2>&1
sleep 2
MOVED=""
for pair in /usr/game:game /var/db/mysql:mysql; do
  src=${pair%%:*}; name=${pair##*:}
  if [ -d "$src" ] && [ -n "$(ls -A "$src" 2>/dev/null)" ]; then
    mv "$src" "$B/$name" || { echo "HATA=$src yedege tasinamadi"; exit 1; }
    MOVED="$MOVED $name"
  fi
done
[ -n "$MOVED" ] || rmdir "$B" 2>/dev/null
echo "YEDEK_DIR=$B"
echo "YEDEK_TASINAN=$MOVED"
SH;
    $r = self::vdsSh($host, $port, $pass, str_replace('__TS__', $ts, $sh), 120);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'VDS yedekleme hatası: ' . trim($m[1])]; }
    $mb = preg_match('/BOS_MB=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $moved = preg_match('/YEDEK_TASINAN=(.*)/', $r['out'], $m) ? trim($m[1]) : '';
    $dir = preg_match('/YEDEK_DIR=(\S+)/', $r['out'], $m) ? $m[1] : '';
    $msg = $moved !== '' ? 'Mevcut veri (' . $moved . ') güvenlik için ' . $dir . ' klasörüne taşındı' : 'VDS’te mevcut oyun/MySQL verisi yok, yedek gerekmedi';
    return ['ok' => true, 'msg' => $msg . ' · boş disk: ' . $mb . ' MB', 'free_mb' => $mb];
  }

  /** game.tar.gz / mysql.tar.gz indirip acan arka plan isini baslatir. $tur: game|mysql */
  public static function vdsArsivBaslat(string $host, int $port, string $pass, string $tur, string $url): array
  {
    if (!self::archiveUrlOk($url) || !in_array($tur, ['game', 'mysql'], true)) { return ['ok' => false, 'msg' => 'Geçersiz indirme adresi']; }
    $head = "URL=" . escapeshellarg($url) . "\nTUR=$tur\n";
    $body = <<<'SH'
DL=/root/mekan2_dl; mkdir -p "$DL"; cd "$DL" || exit 11
F="$TUR.tar.gz"; rm -f "$F"
echo "[$TUR] indiriliyor"
if command -v fetch >/dev/null 2>&1; then fetch -q -o "$F" "$URL" || rm -f "$F"; fi
if [ ! -s "$F" ] && command -v curl >/dev/null 2>&1; then curl -fsSL -o "$F" "$URL" || rm -f "$F"; fi
[ -s "$F" ] || { echo "HATA: $F indirilemedi (adres dogrudan indirme baglantisi olmali, VDS internete cikabilmeli)"; exit 12; }
gzip -t "$F"; [ $? -le 2 ] || { echo "HATA: $F bozuk ya da gzip degil (HTML sayfasi indirilmis olabilir)"; exit 13; }
echo "[$TUR] indirildi, aciliyor"
LIST="$DL/$TUR.list"; tar -tzf "$F" > "$LIST" 2>/dev/null || { echo "HATA: arsiv listelenemedi"; exit 14; }
if [ "$TUR" = "game" ]; then
  mkdir -p /usr
  if grep -qE '^(\./)?usr/game(/|$)' "$LIST"; then T=/
  elif grep -qE '^(\./)?game(/|$)' "$LIST"; then T=/usr
  else mkdir -p /usr/game; T=/usr/game; fi
  tar -xzf "$F" -C "$T" || { echo "HATA: game arsivi acilamadi"; exit 15; }
  [ -d /usr/game ] || { echo "HATA: /usr/game olusmadi"; exit 16; }
  chown -R root:wheel /usr/game 2>/dev/null
  find /usr/game -type d -exec chmod 755 {} +
  find /usr/game -type f \( -name db -o -name game -o -name auth -o -name '*.sh' -o -name '*.py' \) -exec chmod 755 {} +
else
  # mysql.tar.gz gecici klasore acilir; oyun veritabanlari sonraki adimda (temiz MariaDB sistem tablolariyla) kopyalanir
  ST=/root/mekan2_mysql_staging; rm -rf "$ST"; mkdir -p "$ST"
  tar -xzf "$F" -C "$ST" || { echo "HATA: mysql arsivi acilamadi"; exit 15; }
  [ -n "$(ls -A "$ST" 2>/dev/null)" ] || { echo "HATA: mysql arsivi bos"; exit 16; }
fi
rm -f "$F" "$LIST"
echo "[$TUR] kuruldu"
SH;
    $d = '/root/mekan2_kurulum';
    $cmd = "mkdir -p $d && cat > $d/$tur.sh <<'M2_EOF'\n" . $head . $body . "\nM2_EOF\n"
      . "rm -f $d/$tur.done $d/$tur.rc\n"
      . "nohup sh -c 'sh $d/$tur.sh > $d/$tur.log 2>&1 < /dev/null; echo \$? > $d/$tur.rc; touch $d/$tur.done' > /dev/null 2>&1 < /dev/null &\n"
      . "echo JOB_STARTED\n";
    $r = self::vdsSh($host, $port, $pass, $cmd, 30);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    return strpos($r['out'], 'JOB_STARTED') !== false ? ['ok' => true, 'msg' => 'İndirme başlatıldı'] : ['ok' => false, 'msg' => 'İndirme işi başlatılamadı: ' . substr(trim($r['out']), -160)];
  }

  /** Arka plan isini en cok $maxSec sn bekler. @return array{ok:bool,done:bool,rc:int,tail:string,msg:string} */
  public static function vdsJobWait(string $host, int $port, string $pass, string $tur, int $maxSec = 170): array
  {
    $d = '/root/mekan2_kurulum';
    $cmd = "i=0; while [ ! -f $d/$tur.done ] && [ \$i -lt " . max(1, (int) ($maxSec / 3)) . " ]; do sleep 3; i=\$((i+1)); done\n"
      . "if [ -f $d/$tur.done ]; then echo \"JOB_DONE rc=\$(cat $d/$tur.rc)\"; else echo JOB_RUNNING; fi\n"
      . "ls -l /root/mekan2_dl/$tur.tar.gz 2>/dev/null | awk '{printf \"SIZE_MB=%d\\n\", \$5/1048576}'\n"
      . "tail -n 4 $d/$tur.log 2>/dev/null\n";
    $r = self::vdsSh($host, $port, $pass, $cmd, $maxSec + 40);
    if (!$r['ok']) { return ['ok' => false, 'done' => false, 'rc' => -1, 'tail' => '', 'msg' => $r['msg']]; }
    $done = (bool) preg_match('/JOB_DONE rc=(\d+)/', $r['out'], $m);
    $tail = trim(preg_replace('/JOB_(DONE rc=\d+|RUNNING)\s*/', '', $r['out']));
    if (!$done && strpos($r['out'], 'JOB_RUNNING') === false) { return ['ok' => false, 'done' => false, 'rc' => -1, 'tail' => '', 'msg' => 'VDS’ten iş durumu okunamadı: ' . substr(trim($r['out']), -160)]; }
    return ['ok' => true, 'done' => $done, 'rc' => $done ? (int) $m[1] : -1, 'tail' => substr(str_replace("\n", ' | ', $tail), -260), 'msg' => ''];
  }

  /** MySQL'i hazirlar: kurulu degilse kurar, izin/uzaktan erisim ayari, yeniden baslatma, GRANT ALL PRIVILEGES. */
  public static function vdsMysqlHazirla(string $host, int $port, string $pass, string $myUser, string $myPass, string $myDb, string $grantHost = '%'): array
  {
    if (!preg_match('/^[A-Za-z0-9_.\-]{1,32}$/', $myUser)) { return ['ok' => false, 'msg' => 'Oyun MySQL kullanıcı adı yalnız harf, rakam, _ . - içerebilir']; }
    if ($myPass === '' || strpbrk($myPass, "\r\n\0") !== false) { return ['ok' => false, 'msg' => 'Oyun MySQL şifresi boş olamaz ve satır sonu içeremez']; }
    if (!preg_match('/^[0-9A-Za-z.%_:\-]{1,64}$/', $grantHost)) { return ['ok' => false, 'msg' => 'Uzaktan erişim IP’si geçersiz']; }
    $myDb = preg_replace('/[^A-Za-z0-9_]/', '', $myDb) ?: 'player';
    $u = addslashes($myUser); $p = addslashes($myPass); $h = addslashes($grantHost);
    $targets = $myUser === 'root' ? ['*.*'] : array_map(function ($x) { return '`' . $x . '`.*'; }, array_values(array_unique(['account', 'player', 'common', 'log', $myDb])));
    $opt = $myUser === 'root' ? ' WITH GRANT OPTION' : '';
    $a = ''; $b = '';
    foreach (array_values(array_unique([$grantHost, 'localhost'])) as $hh) {   // uzaktan host + yerel giris ayni sifreyle
      $h = addslashes($hh);
      $b .= $hh === 'localhost'
        ? "CREATE USER IF NOT EXISTS '$u'@'$h' IDENTIFIED BY '$p';\nALTER USER '$u'@'$h' IDENTIFIED BY '$p';\n"   // oturumun kullanicisi (root@localhost) DROP edilmez
        : "DROP USER IF EXISTS '$u'@'$h';\nCREATE USER '$u'@'$h' IDENTIFIED BY '$p';\n";
      foreach ($targets as $t) {
        $a .= "GRANT ALL PRIVILEGES ON $t TO '$u'@'$h' IDENTIFIED BY '$p'$opt;\n";
        $b .= "GRANT ALL PRIVILEGES ON $t TO '$u'@'$h'$opt;\n";
      }
    }
    $a .= "FLUSH PRIVILEGES;\n"; $b .= "FLUSH PRIVILEGES;\n";
    $cnfPass = str_replace(['\\', '"'], ['\\\\', '\\"'], $myPass);
    $sh = <<<'SH'
CNF=/root/.mekan2_my.cnf; SQA=/root/.mekan2_a.sql; SQB=/root/.mekan2_b.sql
GL=/root/.mekan2_g.log; ST=/root/mekan2_mysql_staging; OLD=/root/mekan2_mysql_eski_log; TSN=$(date +%Y%m%d_%H%M%S)
trap 'rm -f "$CNF" "$SQA" "$SQB"' EXIT
umask 077
cat > "$CNF" <<'M2_CNF'
[client]
user=__USER__
password="__CNFPASS__"
M2_CNF
cat > "$SQA" <<'M2_A'
__SQLA__
M2_A
cat > "$SQB" <<'M2_B'
__SQLB__
M2_B
mysql_up() { i=0; while [ $i -lt 45 ]; do mysqladmin ping >/dev/null 2>&1 && return 0; sleep 2; i=$((i+1)); done; return 1; }
mysql_down() { i=0; while mysqladmin ping >/dev/null 2>&1 && [ $i -lt 30 ]; do sleep 1; i=$((i+1)); done; }
# Servis betigi durduramazsa (pid dosyasi adi uyusmazligi vb.) sureci dogrudan sonlandirir
mysql_stop() {
  service mysql-server onestop >/dev/null 2>&1; mysql_down
  if mysqladmin ping >/dev/null 2>&1; then pkill -x mysqld_safe; pkill -x mariadbd-safe; pkill -TERM -x mariadbd; pkill -TERM -x mysqld; mysql_down; fi
  if mysqladmin ping >/dev/null 2>&1; then pkill -KILL -x mariadbd; pkill -KILL -x mysqld; sleep 3; fi
}
__HAMLIB__
D=/root/mekan2_kurulum; mkdir -p "$D"; LOGF="$D/ham_kurtar.log"
log() { echo "[$(date +%H:%M:%S)] $*" >> "$LOGF"; }
mysql_stop_all() { mysql_stop; }
m2_zt() { _zs="$1"; shift; if command -v timeout >/dev/null 2>&1; then timeout "$_zs" "$@"; else "$@"; fi; }
# 0) Arsiv icerigi (mysql.tar.gz) gecici klasore acilmis olmali
{ [ -d "$ST" ] && [ -n "$(ls -A "$ST" 2>/dev/null)" ]; } || { echo "HATA=mysql.tar.gz icerigi bulunamadi ($ST bos); onceki adim tekrar calistirilmali"; exit 23; }
# 1) MariaDB/MySQL sunucusu
if [ ! -x /usr/local/libexec/mysqld ] && [ ! -x /usr/local/libexec/mariadbd ]; then
  echo "NOT=MySQL/MariaDB sunucu paketi VDS'te yoktu, pkg ile kuruluyor"
  pkg -N >/dev/null 2>&1 || m2_zt 300 env ASSUME_ALWAYS_YES=yes pkg bootstrap -f >/dev/null 2>&1
  m2_zt 1500 env ASSUME_ALWAYS_YES=yes pkg install -y mariadb1011-server mariadb1011-client >/dev/null 2>&1
fi
{ [ -x /usr/local/libexec/mysqld ] || [ -x /usr/local/libexec/mariadbd ]; } || { echo "HATA=mysql-server kurulamadi (pkg deposuna erisilemiyor olabilir)"; exit 21; }
id mysql >/dev/null 2>&1 || { echo "HATA=mysql sistem kullanicisi yok"; exit 22; }
sysrc mysql_enable=YES >/dev/null 2>&1
# MariaDB 10.11 ayari. Dosya adi zz_: paketin conf.d/server.cnf'i (bind-address=127.0.0.1) ezmesin.
# db/game ikilileri /tmp/mysql.sock'a baglanir; sql_mode eski Metin2 sorgulari/verisi icin gerekli.
mkdir -p /usr/local/etc/mysql/conf.d /var/log/mysql
chown mysql:mysql /var/log/mysql
rm -f /usr/local/etc/mysql/conf.d/mekan2.cnf
cat > /usr/local/etc/mysql/conf.d/zz_mekan2.cnf <<'M2_ZZ'
[client]
socket=/tmp/mysql.sock

[mysqld]
socket=/tmp/mysql.sock
bind-address=0.0.0.0
sql_mode="NO_ENGINE_SUBSTITUTION"
character-set-server=latin1
collation-server=latin1_swedish_ci
max_connections=600
max_allowed_packet=64M
M2_ZZ
chmod 644 /usr/local/etc/mysql/conf.d/zz_mekan2.cnf
[ -f /usr/local/etc/mysql/my.cnf ] || printf '[mysqld]\n' > /usr/local/etc/mysql/my.cnf
grep -q 'includedir' /usr/local/etc/mysql/my.cnf || printf '\n!includedir /usr/local/etc/mysql/conf.d/\n' >> /usr/local/etc/mysql/my.cnf
for f in /usr/local/etc/mysql/my.cnf /usr/local/etc/mysql/conf.d/*.cnf /usr/local/etc/my.cnf /etc/my.cnf; do
  [ -f "$f" ] && sed -i '' -e 's/^[[:space:]]*bind-address.*/bind-address = 0.0.0.0/' -e 's/^[[:space:]]*skip-networking/#skip-networking/' "$f"
done
# MariaDB servis betigi su eski dosyalar dururken baslamaz: silinmez, yedege tasinir
if [ -x /usr/local/libexec/mariadbd ]; then
  for f in /etc/my.cnf /usr/local/etc/my.cnf; do
    [ -f "$f" ] && mkdir -p "$OLD" && mv "$f" "$OLD/$(echo "$f" | tr / _)_$TSN"
  done
fi
# 2) Arsivdeki oyun veritabani klasorlerini bul (eski mysql/ sistem klasoru ve InnoDB loglari ASLA kopyalanmaz)
SRC=""
for c in "$ST/var/db/mysql" "$ST/mysql" "$ST"; do
  if [ -d "$c/player" ] || [ -d "$c/account" ] || [ -f "$c/ibdata1" ]; then SRC="$c"; break; fi
done
[ -n "$SRC" ] || { echo "HATA=arsivde oyun veritabani klasorleri (account/player/common/log) bulunamadi"; exit 23; }
DBS=""
for d in "$SRC"/*/; do
  n=$(basename "$d")
  case "$n" in mysql|performance_schema|information_schema|sys|test|lost+found) continue ;; esac
  [ -n "$(ls -A "$d" 2>/dev/null)" ] && DBS="$DBS $n"
done
[ -n "$DBS" ] || { echo "HATA=arsivde kopyalanacak oyun veritabani klasoru yok"; exit 23; }
IBD=$(find "$SRC" -mindepth 2 -name '*.ibd' 2>/dev/null | head -n 1)
# 3) Calisan sunucuyu durdur, mevcut veri dizinini kenara al, MariaDB'nin KENDI temiz sistem tablolarini olustursun
mysql_stop
if mysqladmin ping >/dev/null 2>&1; then echo "HATA=calisan MySQL/MariaDB sureci kapatilamadi"; exit 29; fi
if [ -d /var/db/mysql ] && [ -n "$(ls -A /var/db/mysql 2>/dev/null)" ]; then
  mkdir -p "$OLD"; mv /var/db/mysql "$OLD/mysql_$TSN" || { echo "HATA=mevcut /var/db/mysql kenara alinamadi"; exit 24; }
fi
mkdir -p /var/db/mysql; chown mysql:mysql /var/db/mysql; chmod 750 /var/db/mysql
IDB=$(command -v mariadb-install-db || command -v mysql_install_db)
[ -n "$IDB" ] || { echo "HATA=mariadb-install-db / mysql_install_db bulunamadi"; exit 21; }
"$IDB" --user=mysql --basedir=/usr/local --datadir=/var/db/mysql >/root/.mekan2_init.log 2>&1 || { echo "HATA=temiz sistem tablolari olusturulamadi: $(tail -n 5 /root/.mekan2_init.log | tr '\n' ' ' | cut -c1-400)"; exit 24; }
[ -d /var/db/mysql/mysql ] || { echo "HATA=sistem tablolari olusmadi (/var/db/mysql/mysql yok)"; exit 24; }
# 4) YALNIZ oyun veritabanlarini kopyala
for n in $DBS; do cp -Rp "$SRC/$n" /var/db/mysql/ || { echo "HATA=$n veritabani kopyalanamadi"; exit 24; }; done
chown -R mysql:mysql /var/db/mysql; chmod 750 /var/db/mysql
echo "DB_KOPYALANAN=$(echo $DBS)"
# 5) Normal baslat, sistem tablolarini/oyun tablolarini yukselt (yeni kurulumda root yerel soketten sifresiz girer)
service mysql-server onestart >/dev/null 2>&1 || service mysql-server start >/dev/null 2>&1
mysql_up || { echo "HATA=mysql-server baslamadi: $(tail -n 6 /var/db/mysql/*.err 2>/dev/null | tr '\n' ' ' | cut -c1-450)"; exit 27; }
: > "$GL"
(mariadb-upgrade --force || mysql_upgrade --force) >>"$GL" 2>&1
# 5b) Tablolar okunamiyorsa (eski MySQL 5.5/5.6 InnoDB/ibdata1): ham veri kopyasi gecici sunucuyla .sql dokumune cevrilip temiz MariaDB'ye aktarilir
BOZUK=0
for t in $(mysql -N -e "SELECT CONCAT(table_schema,'.',table_name) FROM information_schema.tables WHERE table_type='BASE TABLE' AND table_schema NOT IN ('mysql','information_schema','performance_schema','sys')" 2>/dev/null); do
  mysql -N -e "SELECT 1 FROM \`${t%%.*}\`.\`${t#*.}\` LIMIT 1" >/dev/null 2>&1 || { BOZUK=1; break; }
done
if [ "$BOZUK" = 1 ]; then
  echo "NOT=Oyun tablolari MariaDB ile okunamadi; otomatik .sql dokumu kurtarma deneniyor"
  ham_kopya_al "$SRC"
  if ham_dokum_kurtar; then
    mysql_stop
    mkdir -p "$OLD"; mv /var/db/mysql "$OLD/mysql_bozuk_$TSN"
    mkdir -p /var/db/mysql; chown mysql:mysql /var/db/mysql; chmod 750 /var/db/mysql
    "$IDB" --user=mysql --basedir=/usr/local --datadir=/var/db/mysql >/root/.mekan2_init.log 2>&1
    service mysql-server onestart >/dev/null 2>&1 || service mysql-server start >/dev/null 2>&1
    mysql_up || { echo "HATA=temiz MariaDB kurtarma sonrasi baslamadi: $(tail -n 6 /var/db/mysql/*.err 2>/dev/null | tr '
' ' ' | cut -c1-300)"; exit 27; }
    mysql --default-character-set=latin1 < "$HAMOUT" >>"$GL" 2>&1 || { echo "HATA=kurtarilan .sql dokumu aktarilamadi: $(tail -n 3 "$GL" | tr '
' ' ' | cut -c1-300)"; exit 25; }
    echo "NOT=Eski MySQL verisi otomatik .sql dokumune cevrilip MariaDB'ye aktarildi (kurtarma basarili)"
    BOZUK=0
  else
    echo "NOT=Otomatik dokum kurtarma basarisiz (ayrinti: $LOGF); mevcut veritabaniyla devam ediliyor"
    service mysql-server onestart >/dev/null 2>&1; mysql_up
  fi
fi
# 6) Oyun kullanicisi + GRANT (MariaDB: DROP/CREATE USER; eski MySQL: GRANT ... IDENTIFIED BY)
if mysql --version 2>&1 | grep -qi mariadb; then SQX="$SQB"; else SQX="$SQA"; fi
mysql < "$SQX" >>"$GL" 2>&1 || { echo "HATA=GRANT basarisiz (mysql istemci hatasi): $(tail -n 4 "$GL" | tr '\n' ' ' | cut -c1-450)"; exit 26; }
NIDB=$(mysql --defaults-extra-file="$CNF" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE engine='InnoDB' AND table_schema NOT IN ('mysql','information_schema','performance_schema','sys')" 2>/dev/null)
if [ "$BOZUK" = 1 ] && { [ -n "$IBD" ] || { [ -n "$NIDB" ] && [ "$NIDB" -gt 0 ] 2>/dev/null; }; }; then echo "NOT=Oyun veritabaninda InnoDB tablo var ($NIDB): InnoDB verisi ibdata1 icinde oldugundan yalniz klasor kopyasiyla tasinmaz; bu tablolar bos/hatali olabilir. Oyun tablolari MyISAM ise sorun yok"; fi
AUTH=temiz
echo "MYSQL_AUTH=$AUTH"
PUB=$(ifconfig 2>/dev/null | awk '/inet /{if ($2!="127.0.0.1"){print $2; exit}}')
echo "DIAG_PUB=$PUB"
echo "DIAG_LOGIN=$(mysql --defaults-extra-file="$CNF" --protocol=TCP -h "$PUB" -e 'SELECT 1' 2>&1 | tr '\n' ' ' | cut -c1-140)"
echo "DIAG_USERS=$(mysql --defaults-extra-file="$CNF" -N -e "SELECT CONCAT(user,'@',host) FROM mysql.user WHERE user='__USER__' OR user=''" 2>&1 | tr '\n' ' ' | cut -c1-200)"
echo "DIAG_LISTEN=$(sockstat -4l 2>/dev/null | awk '$6 ~ /:3306$/{print $6}' | tr '\n' ' ')"
echo "DIAG_VER=$(mysql --version 2>&1 | cut -c1-70)"
case "$(mysql --defaults-extra-file="$CNF" --protocol=TCP -h "$PUB" -e 'SELECT 1' 2>&1)" in *ERROR*) echo "HATA=sifreyle giris dogrulanamadi ($(mysql --defaults-extra-file="$CNF" --protocol=TCP -h "$PUB" -e 'SELECT 1' 2>&1 | tr '
' ' ' | cut -c1-140)) GRANT kaydi: $(grep -i -E 'error|warn' "$GL" | tail -n 2 | tr '
' ' ' | cut -c1-200)"; exit 28 ;; esac
echo "MYSQL_TAMAM=1"
SH;
    $sh = strtr($sh, ['__USER__' => $myUser, '__CNFPASS__' => $cnfPass, '__SQLA__' => rtrim($a), '__SQLB__' => rtrim($b)]);
    $sh = str_replace('__HAMLIB__', self::hamMysqlLib(), $sh);
    $r = self::vdsSh($host, $port, $pass, $sh, 1800);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'VDS MySQL hazırlığı başarısız: ' . trim($m[1])]; }
    if (strpos($r['out'], 'MYSQL_TAMAM=1') === false) { return ['ok' => false, 'msg' => 'VDS MySQL hazırlığı tamamlanamadı: ' . substr(trim($r['out']), -200)]; }
    $msg = 'MySQL izinleri düzenlendi, servis yeniden başlatıldı, “' . $myUser . '”@“' . $grantHost . '” kullanıcısına ' . ($myUser === 'root' ? 'tüm' : 'oyun veritabanları için') . ' ALL PRIVILEGES verildi';
    if (strpos($r['out'], 'MYSQL_AUTH=skipgrant') !== false) { $msg .= ' (arşivdeki eski şifre/tablo biçimi bilinmediği için yetkiler güvenli kurtarma modunda yeniden tanımlandı)'; }
    if (preg_match('/NOT=(.+)/', $r['out'], $m)) { $msg .= ' · ' . trim($m[1]); }
    $dg = [];
    foreach (['VER' => 'sürüm', 'LISTEN' => '3306 dinleme', 'PUB' => 'VDS IP', 'LOGIN' => 'VDS IP’sinden giriş testi', 'USERS' => 'kullanıcı kayıtları'] as $k => $ad) {
      if (preg_match('/DIAG_' . $k . '=(.*)/', $r['out'], $mm)) { $dg[] = $ad . ': ' . (trim($mm[1]) === '' ? '(boş)' : trim($mm[1])); }
    }
    return ['ok' => true, 'msg' => $msg, 'diag' => implode(' · ', $dg)];
  }

  /**
   * Oyun dizinindeki CONFIG, db/conf.txt ve panel_control/*.conf dosyalarinda BIND_IP / PUBLIC_IP / PROXY_IP satirlarini
   * ve bu satirlardan bulunan eski IP'leri (ornegin 203.0.113.146) yeni VDS IP'siyle degistirir. Once yedek alinir.
   * 0.0.0.0 / 127.0.0.1 / localhost degerlerine dokunmaz. Oyun sureclerini yeniden BASLATMAZ.
   * @return array{ok:bool,msg:string,old:string[],changed:int,backup:string}
   */
  public static function vdsIpScript(string $gameDir, string $newIp, string $ts): string
  {
    $sh = <<<'SH'
G='__GAMEDIR__'; NEW='__NEWIP__'; B="/root/mekan2_config_yedek___TS__"
[ -d "$G" ] || { echo "IP_YOK=oyun dizini yok ($G)"; exit 0; }
T=$(mktemp -d /tmp/m2ip.XXXXXX) || { echo "HATA=gecici klasor olusturulamadi"; exit 1; }
FL="$T/files"
find "$G" -maxdepth 3 -type f -size -300k \( -name CONFIG -o -name conf.txt -o -path "$G/panel_control/*.conf" \) ! -path "$G/share/*" ! -path "$G/yedek_*" ! -path "$G/panel_backups/*" > "$FL" 2>/dev/null
N=$(wc -l < "$FL" | tr -d ' ')
[ "$N" -gt 0 ] || { echo "IP_YOK=CONFIG dosyasi bulunamadi"; rm -rf "$T"; exit 0; }
mkdir -p "$B" || { echo "HATA=yedek klasoru olusturulamadi"; exit 1; }
tar -cf "$B/config_dosyalari.tar" -T "$FL" 2>/dev/null || { echo "HATA=CONFIG yedegi alinamadi"; exit 1; }
cat > "$T/keys.awk" <<'M2_AWK'
function skip(v) { return (v == "0.0.0.0" || v == "127.0.0.1" || v == "localhost" || v == "::1" || v == NEW) }
{
  if (match($0, /^[ \t]*(BIND_IP|PUBLIC_IP|PROXY_IP)[ \t]*[:=]?[ \t]*/)) {
    pre = substr($0, 1, RLENGTH); rest = substr($0, RLENGTH + 1)
    if (match(rest, /^[^ \t\r]+/)) {
      v = substr(rest, RSTART, RLENGTH); tail = substr(rest, RLENGTH + 1)
      if (!skip(v)) { if (MODE == "list") { print v } else { print pre NEW tail; next } }
    }
  }
  if (MODE != "list") print
}
M2_AWK
OLDS=$(while read -r f; do awk -v MODE=list -v NEW="$NEW" -f "$T/keys.awk" "$f"; done < "$FL" | grep -E '^[0-9A-Fa-f.:]+$' | sort -u)
CH=0
while read -r f; do
  awk -v MODE=write -v NEW="$NEW" -f "$T/keys.awk" "$f" > "$T/w1"
  cp "$T/w1" "$T/w2"
  for o in $OLDS; do
    oe=$(echo "$o" | sed 's/\./\\./g')
    sed -E "s/(^|[^0-9A-Za-z.])$oe(\$|[^0-9A-Za-z.])/\1$NEW\2/g" "$T/w2" > "$T/w3" && cp "$T/w3" "$T/w2"
  done
  if ! cmp -s "$f" "$T/w2"; then cat "$T/w2" > "$f" && { CH=$((CH+1)); echo "IP_DOSYA=$f"; }; fi
done < "$FL"
rm -rf "$T"
echo "IP_ESKI=$(echo $OLDS | tr ' ' ',')"
echo "IP_TARANAN=$N"
echo "IP_DEGISEN=$CH"
echo "IP_YEDEK=$B"
SH;
    return strtr($sh, ['__GAMEDIR__' => $gameDir, '__NEWIP__' => $newIp, '__TS__' => preg_replace('/[^0-9_]/', '', $ts)]);
  }

  /** player InnoDB tablolari dokumunu (.sql / .sql.gz) VDS'e indirir ve MariaDB'ye aktarir (dokumdeki DROP TABLE IF EXISTS bozuk tablolari yeniler). */
  public static function vdsInnoDbAktar(string $host, int $port, string $pass, string $url, string $myUser, string $myPass, string $db = 'player'): array
  {
    if (!self::archiveUrlOk($url)) { return ['ok' => false, 'msg' => 'InnoDB döküm adresi geçersiz']; }
    if (!preg_match('/^[A-Za-z0-9_.\-]{1,32}$/', $myUser) || $myPass === '' || strpbrk($myPass, "\r\n\0") !== false) {
      return ['ok' => false, 'msg' => 'InnoDB aktarımı için MySQL kullanıcı/şifre uygun değil'];
    }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db)) { $db = 'player'; }
    $sh = <<<'SH'
URL=__URL__
D=/root/mekan2_dl; mkdir -p "$D"; cd "$D" || { echo "HATA=indirme klasoru yok"; exit 21; }
rm -f innodb.sql innodb.sql.gz
case "$URL" in *.gz) F=innodb.sql.gz;; *) F=innodb.sql;; esac
if command -v fetch >/dev/null 2>&1; then fetch -q -o "$F" "$URL" || rm -f "$F"; fi
if [ ! -s "$F" ] && command -v curl >/dev/null 2>&1; then curl -fsSL -o "$F" "$URL" || rm -f "$F"; fi
[ -s "$F" ] || { echo "HATA=dokum indirilemedi"; exit 22; }
if [ "$F" = innodb.sql.gz ]; then gzip -dc innodb.sql.gz > innodb.sql || { echo "HATA=dokum acilamadi (gzip)"; exit 23; }; fi
grep -q -E '^CREATE TABLE' innodb.sql || { echo "HATA=dosya bir MySQL dokumu degil (CREATE TABLE yok)"; head -c 200 innodb.sql | tr -c '[:print:]\n' ' '; echo; exit 24; }
export MYSQL_PWD=__PASS__
mysql -u __USER__ --default-character-set=binary __DB__ < innodb.sql 2> innodb.err
RC=$?
if [ "$RC" -ne 0 ]; then echo "HATA=aktarma basarisiz: $(head -c 300 innodb.err | tr -c '[:print:]\n' ' ')"; exit 25; fi
T=$(mysql -u __USER__ -N -e "select count(*) from information_schema.tables where table_schema='__DB__' and engine='InnoDB'" 2>/dev/null)
B=$(mysql -u __USER__ -N -e "select count(*) from information_schema.tables where table_schema='__DB__' and engine is null" 2>/dev/null)
echo "INNO_TABLO=$T"
echo "INNO_BOZUK=$B"
rm -f innodb.sql innodb.sql.gz innodb.err
SH;
    $sh = strtr($sh, ['__URL__' => escapeshellarg($url), '__PASS__' => escapeshellarg($myPass), '__USER__' => escapeshellarg($myUser), '__DB__' => $db]);
    $r = self::vdsSh($host, $port, $pass, $sh, 150);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'InnoDB aktarımı başarısız: ' . trim($m[1])]; }
    $t = preg_match('/INNO_TABLO=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $b = preg_match('/INNO_BOZUK=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    return ['ok' => true, 'msg' => $db . ' veritabanına InnoDB döküm aktarıldı: ' . $t . ' InnoDB tablosu hazır' . ($b > 0 ? ' · ' . $b . ' tablo hâlâ okunamıyor' : '')];
  }

  /** db/conf.txt icindeki SQL_ACCOUNT/PLAYER/COMMON/HOTBACKUP satirlarinin kullanici+sifresini yeni MySQL bilgileriyle degistirir (once yedek). */
  public static function vdsDbConfGuncelle(string $host, int $port, string $pass, string $gameDir, string $myUser, string $myPass, string $ts): array
  {
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    if (!preg_match('/^[A-Za-z0-9_.\-]{1,32}$/', $myUser) || $myPass === '' || strpbrk($myPass, "\r\n\0\"") !== false) {
      return ['ok' => false, 'msg' => 'db/conf.txt için MySQL kullanıcı/şifre uygun değil (şifrede çift tırnak ve satır sonu olamaz)'];
    }
    $ts = preg_replace('/[^0-9_]/', '', $ts) ?: date('Ymd_His');
    $sh = <<<'SH'
G=__GAMEDIR__
F="$G/db/conf.txt"
if [ ! -f "$F" ]; then echo "CONF_YOK=$F bulunamadi"; exit 0; fi
B=/root/mekan2_config_yedek___TS__
mkdir -p "$B" || { echo "HATA=yedek klasoru olusturulamadi"; exit 21; }
FL="$B/sql_liste.txt"
{ echo "$F"; find "$G" -maxdepth 3 -type f -name CONFIG ! -path "$G/share/*" ! -path "$G/yedek_*" ! -path "$G/panel_backups/*" 2>/dev/null; } > "$FL"
tar -cf "$B/sql_dosyalari.tar" -T "$FL" 2>/dev/null || { echo "HATA=yedek alinamadi"; exit 22; }
# db/conf.txt bicimi: SQL_X = "host VERITABANI KULLANICI SIFRE port"
T="$F.m2new"
M2U=__USER__ M2P=__PASS__ awk '
BEGIN{u=ENVIRON["M2U"]; p=ENVIRON["M2P"]}
/^[ \t]*SQL_(ACCOUNT|PLAYER|COMMON|HOTBACKUP)[ \t]*[:=]?[ \t]*"/ {
  key=$1; sub(/^SQL_/,"",key); db=tolower(key);
  i=index($0,"\""); pre=substr($0,1,i); rest=substr($0,i+1);
  j=index(rest,"\""); if(j>0){inner=substr(rest,1,j-1); post=substr(rest,j)} else {inner=rest; post=""}
  n=split(inner,a," "); port=(n>=5 ? a[5] : "0");
  print pre "localhost " db " " u " " p " " port post; next
}
{print}' "$F" > "$T"
if [ ! -s "$T" ]; then rm -f "$T"; echo "HATA=conf.txt yeniden yazilamadi"; exit 23; fi
N=$(grep -c -E '^[ 	]*SQL_(ACCOUNT|PLAYER|COMMON|HOTBACKUP)' "$T")
cat "$T" > "$F" || { echo "HATA=conf.txt yazilamadi"; exit 24; }
rm -f "$T"
# CONFIG bicimi: PLAYER_SQL: host KULLANICI SIFRE veritabani
sed 1d "$FL" | while read f; do
  [ -f "$f" ] || continue
  M2U=__USER__ M2P=__PASS__ awk '
  BEGIN{u=ENVIRON["M2U"]; p=ENVIRON["M2P"]}
  /^[ \t]*[A-Z_]+_SQL[ \t]*:/ && NF>=5 { print $1 " localhost " u " " p " " $5; next }
  {print}' "$f" > "$f.m2new" && [ -s "$f.m2new" ] && cat "$f.m2new" > "$f"
  rm -f "$f.m2new"
done
M=$(sed 1d "$FL" | wc -l)
# oyunun kullandigi giris (yerel soket) dosyalara yazilan sifreyle calismali
MYSQL_PWD=__PASS__ mysql -u __USER__ -e 'SELECT 1' >/dev/null 2>&1 || { echo "HATA=dosyalara yazilan sifreyle MySQL girisi yapilamadi (oyun yanlis sifre der)"; exit 25; }
echo "CONF_SATIR=$N"
echo "CONF_CONFIG=$M"
echo "CONF_YEDEK=$B/sql_dosyalari.tar"
SH;
    $sh = strtr($sh, ['__GAMEDIR__' => escapeshellarg($gameDir), '__USER__' => escapeshellarg($myUser), '__PASS__' => escapeshellarg($myPass), '__TS__' => $ts]);
    $r = self::vdsSh($host, $port, $pass, $sh, 60);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'db/conf.txt güncelleme hatası: ' . trim($m[1])]; }
    if (preg_match('/CONF_YOK=(.+)/', $r['out'], $m)) { return ['ok' => true, 'msg' => 'db/conf.txt güncellemesi atlandı: ' . trim($m[1])]; }
    $n = preg_match('/CONF_SATIR=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $c = preg_match('/CONF_CONFIG=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $bk = preg_match('/CONF_YEDEK=(\S+)/', $r['out'], $m) ? $m[1] : '';
    return ['ok' => true, 'msg' => 'db/conf.txt: ' . $n . ' SQL_* satırı ve ' . $c . ' CONFIG dosyasındaki *_SQL satırları yeni MySQL kullanıcı/şifresiyle yazıldı' . ($bk !== '' ? ' · yedek: ' . $bk : '')];
  }

  public static function vdsIpGuncelle(string $host, int $port, string $pass, string $gameDir, string $newIp, string $ts): array
  {
    if (!filter_var($newIp, FILTER_VALIDATE_IP)) { return ['ok' => true, 'msg' => 'VDS adresi IP değil (' . $newIp . '): CONFIG IP güncellemesi atlandı', 'old' => [], 'changed' => 0, 'backup' => '']; }
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    $r = self::vdsSh($host, $port, $pass, self::vdsIpScript($gameDir, $newIp, $ts), 90);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg'], 'old' => [], 'changed' => 0, 'backup' => '']; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'CONFIG IP güncelleme hatası: ' . trim($m[1]), 'old' => [], 'changed' => 0, 'backup' => '']; }
    if (preg_match('/IP_YOK=(.+)/', $r['out'], $m)) { return ['ok' => true, 'msg' => 'CONFIG IP güncellemesi atlandı: ' . trim($m[1]), 'old' => [], 'changed' => 0, 'backup' => '']; }
    $old = preg_match('/IP_ESKI=(.*)/', $r['out'], $m) ? array_values(array_filter(explode(',', trim($m[1])))) : [];
    $n = preg_match('/IP_DEGISEN=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $tar = preg_match('/IP_TARANAN=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    $bk = preg_match('/IP_YEDEK=(\S+)/', $r['out'], $m) ? $m[1] : '';
    $msg = $tar . ' CONFIG/conf dosyası tarandı, ' . $n . ' dosyada ' . ($old ? 'eski IP (' . implode(', ', $old) . ') ' : 'BIND/PUBLIC/PROXY_IP ') . '→ ' . $newIp . ' yapıldı' . ($bk !== '' ? ' · yedek: ' . $bk . '/config_dosyalari.tar' : '');
    return ['ok' => true, 'msg' => $msg, 'old' => $old, 'changed' => $n, 'backup' => $bk];
  }

  /** Hosting tarafi: klasor izinleri + Otopack .htaccess. @return string[] yapilan islemler */
  public static function hostingPrepare(string $siteUrl = ''): array
  {
    $root = self::root(); $log = [];
    foreach (['writable', 'writable/cache', 'writable/session', 'writable/logs', 'writable/wizard', 'writable/tasima', 'writable/otopack', 'otopack'] as $d) {
      $p = $root . '/' . $d;
      if (!is_dir($p)) { @mkdir($p, 0775, true); }
      if (is_dir($p) && !is_writable($p)) { @chmod($p, 0775); }
    }
    $log[] = 'writable/ ve otopack/ klasör izinleri hazırlandı';
    $ht = $root . '/otopack/.htaccess';
    if (!is_file($ht)) {
      @file_put_contents($ht, "# otopack: config/liste dosyalari onbellege alinmasin (Otopack.exe her zaman guncel listeyi gormeli)\n<IfModule mod_headers.c>\n  <FilesMatch \"\\.(html|xml|txt|json)\$|^crclist\$\">\n    Header set Cache-Control \"no-cache, no-store, must-revalidate\"\n  </FilesMatch>\n</IfModule>\n");
      $log[] = 'otopack/.htaccess (Otopack.exe uyumlu) oluşturuldu';
    } else { $log[] = 'otopack/.htaccess zaten hazır'; }
    // Kok .htaccess: Otopack.exe yollari HTTPS zorlamasina / yonlendirmeye takilmasin
    $rh = $root . '/.htaccess';
    if (is_file($rh) && is_writable($rh)) {
      $t = (string) file_get_contents($rh);
      if (strpos($t, 'OTOPACK_HTTPS_HARIC') === false && preg_match('/^([ \t]*)RewriteEngine[ \t]+On[ \t]*\r?$/mi', $t, $mm, PREG_OFFSET_CAPTURE)) {
        $nl = strpos($t, "\r\n") !== false ? "\r\n" : "\n";
        $blk = $nl . "\t# OTOPACK_HTTPS_HARIC: Otopack.exe (eski patcher) https/yonlendirme kabul etmez" . $nl
          . "\tRewriteRule ^[Oo]topack/(Indir|Durum)(/.*)?\$ index.php/Otopack/\$1\$2 [L,QSA]" . $nl
          . "\tRewriteCond %{REQUEST_FILENAME} -f" . $nl
          . "\tRewriteRule ^[Oo]topack/ - [L]" . $nl;
        $pos = $mm[0][1] + strlen($mm[0][0]);
        @file_put_contents($rh, substr($t, 0, $pos) . $blk . substr($t, $pos));
        $log[] = '.htaccess: /otopack/ yolu HTTPS zorlamasından hariç tutuldu';
      } else { $log[] = '.htaccess: otopack istisnası zaten var'; }
    }
    // Yama sunucu adresi: bu kurulumun domaini/klasoru (eski localhost / onceki domain kalintisi temizlenir)
    $siteUrl = rtrim($siteUrl, '/');
    if ($siteUrl !== '') {
      $yama = preg_replace('#^https://#i', 'http://', $siteUrl) . '/otopack/';
      $cf = $root . '/writable/otopack/config.json';
      $cfg = is_file($cf) ? json_decode((string) file_get_contents($cf), true) : null;
      if (is_array($cfg)) {
        $cfg['public_url'] = $yama;
        if (!isset($cfg['dir']) || trim((string) $cfg['dir'], '/') === '') { $cfg['dir'] = 'otopack'; }
        @file_put_contents($cf, json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
      } else {
        @mkdir($root . '/writable/otopack', 0775, true);
        @file_put_contents($cf, json_encode(['dir' => 'otopack', 'public_url' => $yama], JSON_UNESCAPED_SLASHES));
      }
      // uretilmis liste dosyalarindaki eski adresleri yeni adresle degistir
      $yeniOrigin = $siteUrl; $yeniHttp = preg_replace('#^https://#i', 'http://', $siteUrl);
      $say = 0;
      foreach (['patch.json', 'metin2torrent.config.xml', 'duyuru.html', 'index.html', 'patchlist.txt'] as $fn) {
        $fp = $root . '/otopack/' . $fn;
        if (!is_file($fp) || !is_writable($fp)) { continue; }
        $t = (string) file_get_contents($fp);
        $hedef = (substr($fn, -4) === '.xml' || substr($fn, -5) === '.html') ? $yeniHttp : $yeniOrigin;
        $n = preg_replace_callback('#https?://[^/"\'\s<>]+/(?=(?:[Oo]topack)/)#', function ($m2) use ($hedef) { return $hedef . '/'; }, $t, -1, $c2);
        if ($c2 && $n !== $t) { @file_put_contents($fp, $n); $say++; }
      }
      $log[] = 'Otopack yama adresi ' . $yama . ' olarak yazıldı' . ($say ? ' (' . $say . ' liste dosyasındaki eski adres güncellendi)' : '');
      $log[] = self::otopackGenerate($siteUrl)
        ? 'Otopack dosyaları (XML, duyuru, crclist, patch.json, Otopack.exe) bu adrese göre üretildi'
        : 'UYARI: Otopack dosyaları üretilemedi, panelde Oto Yama > Listeleri Yenile deyin';
    }
    $wh = $root . '/writable/.htaccess';
    if (!is_file($wh)) { @file_put_contents($wh, "<IfModule authz_core_module>\n    Require all denied\n</IfModule>\n<IfModule !authz_core_module>\n    Deny from all\n</IfModule>\n"); $log[] = 'writable/.htaccess (dışarıdan erişim kapalı) oluşturuldu'; }
    return $log;
  }

  /** Yama dosyalarini panel modeliyle uretir; install.php gibi CodeIgniter yuklu olmayan yerden de calisir */
  private static function otopackGenerate(string $siteUrl): bool
  {
    $root = self::root();
    try {
      if (!defined('FCPATH')) { define('FCPATH', $root . '/'); }
      if (!defined('WRITEPATH')) { define('WRITEPATH', $root . '/writable/'); }
      if (!function_exists('base_url')) {
        $GLOBALS['otopack_site_url'] = rtrim($siteUrl, '/');
        function base_url($yol = '') { return $GLOBALS['otopack_site_url'] . '/' . ltrim((string) $yol, '/'); }
      }
      require_once $root . '/app/Models/Otopack_model.php';
      $m = new \App\Models\Otopack_model();
      return (bool) $m->regenerate();
    } catch (\Throwable $e) {
      return false;
    }
  }

  /** Otopack saglik kontrolu (dosya duzeyi). @return array{status:string,msg:string} */
  public static function otopackHealth(): array
  {
    $root = self::root() . '/otopack';
    if (!is_dir($root)) { return ['status' => 'bad', 'msg' => 'otopack/ klasörü yok']; }
    if (!is_writable($root)) { return ['status' => 'bad', 'msg' => 'otopack/ yazılamıyor (izin 775 olmalı)']; }
    $eksik = [];
    foreach (['.htaccess', 'patch.json', 'version.txt', 'metin2torrent.config.xml', 'duyuru.html', 'crclist'] as $f) { if (!is_file($root . '/' . $f)) { $eksik[] = $f; } }
    if ($eksik) { return ['status' => 'warn', 'msg' => 'Klasör hazır; eksik dosya: ' . implode(', ', $eksik) . ' (ilk yamayı yüklediğinizde oluşur)']; }
    return ['status' => 'ok', 'msg' => 'Otopack klasörü, .htaccess ve sürüm dosyaları hazır'];
  }

  // ------------------------------------------------------------------ 7) Yedek / rollback / bildirim
  public static function backup(): array
  {
    $d = self::dir('backups');
    $ts = date('Ymd_His');
    for ($i = 1; is_file("$d/server_config_$ts.php") || is_file("$d/panel_db_$ts.sql"); $i++) { $ts = date('Ymd_His', time() + $i); } // ayni saniyede mevcut yedegi ezme
    $info = ['ts' => $ts, 'config' => false];
    $cfg = self::root() . '/writable/server_config.php';
    if (is_file($cfg) && @copy($cfg, "$d/server_config_$ts.php")) { $info['config'] = true; }
    // eski yedekleri temizle (son 10)
    $all = glob($d . '/server_config_*.php') ?: [];
    sort($all);
    foreach (array_slice($all, 0, max(0, count($all) - 10)) as $old) { @unlink($old); @unlink(str_replace(['server_config_', '.php'], ['panel_db_', '.sql'], $old)); }
    return $info;
  }

  public static function backupDb(mysqli $m, string $ts): bool
  {
    try {
      MigrationTools::dumpDatabase($m, self::dir('backups') . "/panel_db_$ts.sql", ['logs', 'login_attempts']);
      return true;
    } catch (Throwable $e) { return false; }
  }

  public static function listBackups(): array
  {
    $out = [];
    foreach (glob(self::dir('backups') . '/server_config_*.php') ?: [] as $f) {
      if (preg_match('/server_config_(\d{8}_\d{6})\.php$/', $f, $m)) {
        $out[] = ['ts' => $m[1], 'db' => is_file(self::dir('backups') . "/panel_db_{$m[1]}.sql")];
      }
    }
    rsort($out);
    return $out;
  }

  public static function rollback(string $ts, bool $restoreDb = false, ?array $cfgForDb = null): array
  {
    if (!preg_match('/^\d{8}_\d{6}$/', $ts)) { return ['ok' => false, 'msg' => 'Geçersiz yedek']; }
    $d = self::dir('backups');
    $f = "$d/server_config_$ts.php";
    if (!is_file($f)) { return ['ok' => false, 'msg' => 'Yedek bulunamadı']; }
    $log = [];
    $pre = self::backup(); // geri almadan once mevcut hali de yedekle
    if (!@copy($f, self::root() . '/writable/server_config.php')) { return ['ok' => false, 'msg' => 'server_config.php geri yazılamadı']; }
    if (function_exists('opcache_invalidate')) { @opcache_invalidate(self::root() . '/writable/server_config.php', true); }
    $log[] = 'server_config.php yedekten geri yüklendi (' . $ts . '); önceki hali ' . $pre['ts'] . ' olarak saklandı';
    if ($restoreDb) {
      $sql = "$d/panel_db_$ts.sql";
      if (!is_file($sql)) { $log[] = 'Bu yedekte veritabanı dökümü yok, DB geri alınmadı'; }
      else {
        $c = $cfgForDb ?: ServerConfig::load();
        mysqli_report(MYSQLI_REPORT_OFF);
        $m = mysqli_init();
        if (@$m->real_connect($c['SqlHost'], $c['SqlUser'], $c['SqlPassword'], $c['SqlTable'], (int) $c['SqlPort'])) {
          $m->set_charset('utf8mb4');
          $r = MigrationTools::importFile($m, $sql);
          $log[] = $r['ok'] ? 'Panel veritabanı yedekten geri yüklendi' : 'DB geri yükleme hatası: ' . $r['error'];
          $m->close();
        } else { $log[] = 'DB geri yükleme için bağlanılamadı'; }
      }
    }
    return ['ok' => true, 'log' => $log, 'msg' => 'Geri alma tamamlandı'];
  }

  /** Discord / Telegram / genel webhook. Mesajda sifre/token bulunmaz. */
  public static function notify(string $target, string $text): array
  {
    $target = trim($target);
    if ($target === '') { return ['ok' => false, 'msg' => 'boş']; }
    $url = ''; $body = ''; $ctype = 'application/json';
    if (preg_match('#^https://(discord(app)?\.com)/api/webhooks/#i', $target)) {
      $url = $target; $body = json_encode(['content' => mb_substr($text, 0, 1900)], JSON_UNESCAPED_UNICODE);
    } elseif (preg_match('#^telegram://([0-9]{5,}:[A-Za-z0-9_\-]{20,})@(-?\d+)$#', $target, $m)) {
      $url = 'https://api.telegram.org/bot' . $m[1] . '/sendMessage'; $body = json_encode(['chat_id' => $m[2], 'text' => mb_substr($text, 0, 3900)]);
    } elseif (preg_match('#^https://#i', $target)) {
      $h = parse_url($target, PHP_URL_HOST);
      if (!$h || !self::isPublicHost($h)) { return ['ok' => false, 'msg' => 'Webhook adresi genel bir HTTPS adresi olmalı']; }
      $url = $target; $body = json_encode(['text' => $text, 'content' => $text], JSON_UNESCAPED_UNICODE);
    } else { return ['ok' => false, 'msg' => 'Desteklenmeyen webhook (Discord/Telegram/https)']; }
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: $ctype\r\nContent-Length: " . strlen($body) . "\r\n", 'content' => $body, 'timeout' => 6, 'ignore_errors' => true]]);
    $r = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (isset($http_response_header[0]) && preg_match('/ (\d{3}) /', $http_response_header[0], $mm)) { $code = (int) $mm[1]; }
    return ['ok' => $code >= 200 && $code < 300, 'msg' => $code ? 'HTTP ' . $code : 'gönderilemedi'];
  }

  // ------------------------------------------------------------------ 7) Tam paket ZIP + tek kullanimlik indirme
  /**
   * Kurulum sonu teslimatlari: tam paket ZIP, serverinfo.py, client pack ZIP. 30 dk gecerli rastgele anahtarla indirilir
   * (kilit sonrasi da calisir). @return array{token:string,files:array}|null
   */
  public static function buildDeliverables(array $c, array $channels, int $authPort, array $summary): ?array
  {
    $d = self::dir('paket');
    foreach (glob($d . '/*') ?: [] as $old) { if (is_file($old) && filemtime($old) < time() - 3600) { @unlink($old); } }
    $ports = $channels ?: array_map('intval', (array) $c['p2pChannel']);
    $stamp = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
    $files = [];
    $si = self::serverinfoPy($c['Metin2Host'], $ports, $authPort);
    file_put_contents("$d/serverinfo_$stamp.py", $si);
    $files['serverinfo'] = ["serverinfo_$stamp.py", 'serverinfo.py'];
    if (class_exists('ZipArchive')) {
      $z = new ZipArchive();
      if ($z->open("$d/clientpack_$stamp.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $z->addFromString('serverinfo.py', $si);
        $z->addFromString('ROOT_PAKETLEME.bat', self::rootPackBat());
        $z->addFromString('OKU.txt', "root.eix/root.epk dogrudan uretilemez (PackMakerLite Windows araci ve istemciye ozel anahtar gerekir).
ROOT_PAKETLEME.bat serverinfo.py'yi root\\ klasorune koyup PackMakerLite'i acar.
");
        $z->close();
        $files['rootpack'] = ["clientpack_$stamp.zip", 'client_pack.zip'];
      }
      $path = "$d/paket_$stamp.zip";
      $z = new ZipArchive();
      if ($z->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $root = self::root();
        $z->addFile($root . '/writable/server_config.php', 'panel/server_config.php');
        $z->addFromString('client/serverinfo.py', $si);
        $z->addFromString('client/ROOT_PAKETLEME.bat', self::rootPackBat());
        if (is_file(self::panelSqlPath())) { $z->addFile(self::panelSqlPath(), 'sql/panel_kurulum.sql'); }
        $z->addFromString('sql/oyun_yardimci.sql', self::gameHelperSql($c['Metin2DbName']));
        $vds = $root . '/baslangic_freebsd';
        if (is_dir($vds)) {
          foreach (new DirectoryIterator($vds) as $f) {
            if ($f->isFile() && !preg_match('/\.(bak|pyc)|\.bak_|^\./i', $f->getFilename())) { $z->addFile($f->getPathname(), 'vds/baslangic_freebsd/' . $f->getFilename()); }
          }
        }
        $z->addFromString('KURULUM_OZETI.txt', self::summaryText($c, $summary, true));
        $z->close();
        $files['paket'] = ["paket_$stamp.zip", 'kurulum_paketi.zip'];
      }
    }
    $tok = bin2hex(random_bytes(16));
    file_put_contents("$d/token.json", json_encode(['t' => hash('sha256', $tok), 'exp' => time() + 1800, 'files' => $files]), LOCK_EX);
    return ['token' => $tok, 'files' => array_map(function ($x) { return $x[1]; }, $files)];
  }

  /** @return array{0:string,1:string}|null [yol, indirme adi] */
  public static function resolveDownload(string $tok, string $key): ?array
  {
    $j = json_decode((string) @file_get_contents(self::dir('paket') . '/token.json'), true);
    if (!is_array($j) || $j['exp'] < time() || !hash_equals($j['t'], hash('sha256', $tok)) || !isset($j['files'][$key])) { return null; }
    $p = self::dir('paket') . '/' . basename($j['files'][$key][0]);
    return is_file($p) ? [$p, $j['files'][$key][1]] : null;
  }

  /** Hata metnine gore "Nasil cozulur" asistani: [baslik, aciklama, onar(kod|null), komut|null] */
  public static function explain(string $msg, array $c = []): array
  {
    $m = strtolower($msg);
    if (strpos($m, 'access denied') !== false || strpos($m, 'not allowed to connect') !== false) {
      $ip = preg_match("/@'?([0-9a-f\.:]+)'?/i", $msg, $mm) ? $mm[1] : 'HOSTING_IP';
      $u = $c['Metin2User'] ?? 'panel';
      return ['MySQL erişim izni yok', 'Kullanıcı/şifre yanlış olabilir ya da MySQL bu IP’den bağlantıya izin vermiyor. VDS’te şu GRANT komutunu çalıştırın (şifreyi kendinize göre yazın):', null,
              'mysql -uroot -p -e "GRANT ALL PRIVILEGES ON *.* TO \'' . $u . '\'@\'' . $ip . '\' IDENTIFIED BY \'SIFRENIZ\'; FLUSH PRIVILEGES;"'];
    }
    if (strpos($m, 'connection refused') !== false || strpos($m, 'timed out') !== false || strpos($m, 'bağlanılamadı') !== false || strpos($m, 'bağlanılamadı') !== false) {
      return ['Sunucuya ulaşılamıyor', 'Port kapalı, pf kuralı engelliyor veya hosting giden bağlantıyı kısıtlıyor. Otomatik tünel algılama deneyin (8080 HTTP Tüneli).', 'tunel', null];
    }
    if (strpos($m, 'collat') !== false || strpos($m, 'illegal mix') !== false || strpos($m, 'unknown column') !== false) {
      return ['Şema / collation uyumsuzluğu', 'Eksik sütunlar eklenir, panel tabloları latin5’e çevrilir; oyun verisi silinmez.', 'sema', null];
    }
    if (strpos($m, "unknown database") !== false || strpos($m, 'yok ve oluşturulamadı') !== false) {
      return ['Veritabanı yok', 'Veritabanını hosting panelinden (cPanel → MySQL Veritabanları) oluşturup kullanıcıyı “tüm yetkiler”le ekleyin; sonra tekrar deneyin. Yetkiniz varsa otomatik oluşturmayı deneyebiliriz.', 'dbolustur', null];
    }
    if (strpos($m, 'yazılamadı') !== false || strpos($m, 'writable') !== false || strpos($m, 'izin') !== false) {
      return ['Yazma izni sorunu', 'writable/ klasörü ve içindeki dosyalar web kullanıcısınca yazılabilir olmalı. Otomatik chmod 775 denenebilir.', 'yazma', 'chmod -R 775 writable'];
    }
    if (strpos($m, 'token') !== false || strpos($m, 'unauthorized') !== false) {
      return ['Kontrol API token uyuşmuyor', 'VDS’te cat /usr/game/panel_control/control.conf ile token’ı okuyun veya “Tek tıkla VDS kurulumu”nu (yeni token) çalıştırın.', null, 'cat /usr/game/panel_control/control.conf'];
    }
    if (strpos($m, 'key too long') !== false) {
      return ['MySQL 5.5/5.6 indeks uzunluğu', 'Sihirbaz utf8’e düşürerek otomatik yeniden dener; hâlâ hata veriyorsa MySQL’i 5.7+ yapın.', null, null];
    }
    return ['Hata', 'Ayrıntı için aşağıdaki mesaja ve rehberin “Sık karşılaşılan hatalar” tablosuna bakın.', null, null];
  }

  public static function summaryText(array $c, array $s, bool $withSecrets = false): string
  {
    $m = function ($v) use ($withSecrets) { $v = (string) $v; return $v === '' ? '(boş)' : ($withSecrets ? $v : substr($v, 0, 3) . '***'); };
    $t  = "=== KURULUM TAMAMLANDI — " . date('d.m.Y H:i') . " ===\n";
    $t .= "Panel adresi      : " . $c['SiteUrl'] . "/\n";
    $t .= "Yönetici          : " . ($s['admin'] ?? '(mevcut kullanıcılar korundu)') . " (süper yönetici, tüm modüllere tam yetki)\n";
    $t .= "Panel MySQL       : " . $c['SqlUser'] . '@' . $c['SqlHost'] . ':' . $c['SqlPort'] . '/' . $c['SqlTable'] . "  şifre: " . $m($c['SqlPassword']) . "\n";
    $t .= "Oyun MySQL        : " . $c['Metin2User'] . '@' . $c['Metin2Host'] . ':' . $c['Metin2DbPort'] . '/' . $c['Metin2DbName'] . "  şifre: " . $m($c['Metin2Password']) . "\n";
    $t .= "Kontrol API      : http://" . $c['Metin2Host'] . ':' . $c['SERVER_CONTROL_PORT'] . ((int) $c['SERVER_CONTROL_PORT'] === 8080 ? '  (8080 HTTP Tüneli modu)' : '') . "  token: " . $m($c['SERVER_CONTROL_TOKEN']) . "\n";
    $t .= "Kanal portları   : " . implode(', ', (array) $c['p2pChannel']) . "\n";
    $t .= "P2P              : " . $c['p2pHost'] . '  şifre: ' . $m($c['p2pPassword']) . "\n";
    foreach (['Saat/TZ' => 'tz', 'Şema onarımı' => 'schema', 'Uygunluk' => 'capacity', 'Temiz başlangıç' => 'wipe', 'Geri alma yedeği' => 'backup'] as $lbl => $k) {
      if (!empty($s[$k])) { $t .= str_pad($lbl, 18) . ': ' . $s[$k] . "\n"; }
    }
    $t .= "\nSonraki adımlar: client/serverinfo.py'yi root pack'e koyup PackMakerLite ile root.eix/epk üretin; kanalları panelden başlatın.\n";
    $t .= "GÜVENLİK: Bu özeti ve paketi güvenli saklayın; kurulum ekranı kilitlendi (writable/install.lock).\n";
    return $t;
  }

  // ------------------------------------------------------------------ Sade kurulum: VDS'ten otomatik bilgi cekme
  /** Ham teknik hata metnini tek cumlelik Turkce aciklamaya cevirir */
  public static function friendly(string $raw, string $ctx = ''): string
  {
    $m = strtolower($raw);
    if (strpos($m, 'access denied') !== false) {
      return $ctx === 'vds' ? 'VDS MySQL kullanıcı adı/şifresi yanlış ya da bu hosting IP’sine MySQL izni (GRANT) verilmemiş.' : 'Hosting veritabanı kullanıcı adı veya şifresi yanlış.';
    }
    if (strpos($m, 'unknown database') !== false) { return 'Hosting veritabanı bulunamadı: cPanel’den veritabanını ve kullanıcıyı oluşturup “tüm yetkiler” verin.'; }
    if (strpos($m, 'timed out') !== false || strpos($m, 'connection refused') !== false || strpos($m, 'bağlanılamadı') !== false || strpos($m, "can't connect") !== false || strpos($m, 'reddet') !== false || strpos($m, 'php_network') !== false) {
      return $ctx === 'vds' ? 'VDS MySQL’ine (3306) ulaşılamıyor: güvenlik duvarında 3306 portu hosting IP’sine açık mı?' : 'Hosting veritabanı sunucusuna bağlanılamıyor: sunucu adresini (genelde localhost) kontrol edin.';
    }
    if (strpos($m, 'key too long') !== false) { return 'Veritabanı sürümü eski; tablolar otomatik uyarlanamadı, MySQL 5.7+ kullanın.'; }
    if (strpos($m, 'yazılamadı') !== false || strpos($m, 'writable') !== false) { return 'writable klasörü yazılamıyor: klasör iznini 775 yapın.'; }
    return 'Beklenmeyen bir sorun oluştu: ' . substr(preg_replace('/\s+/', ' ', strip_tags($raw)), 0, 110);
  }

  /**
   * VDS'teki 8080 (veya 19501) kopru API'sine baglanip kurulum icin gereken her seyi CANLI ceker.
   * @return array{ok:bool,err:string,cfg:array,notes:array,info:array}
   */
  public static function pullFromVds(string $host, string $token, string $myUser, string $myPass, int $myPort = 3306, string $dbName = 'player', int $apiPort = 0, string $apiMod = 'tcp', int $sshPort = 22): array
  {
    $r = ['ok' => false, 'err' => '', 'cfg' => [], 'notes' => [], 'info' => []];
    $host = trim($host);
    if (!filter_var($host, FILTER_VALIDATE_IP) && !preg_match('/^[A-Za-z0-9.\-]+$/', $host)) { $r['err'] = 'VDS IP adresi geçersiz görünüyor.'; return $r; }
    if ($token === '') { $r['err'] = 'VDS köprü anahtarını (token) girin.'; return $r; }
    $port = 0; $res = null; $reached = false;
    if ($apiMod === 'ssh') {
      // SSH yedek tuneli: Kontrol API portu disaridan kapali; istek SSH uzerinden yerel API'ye aktarilir
      $t = self::sshTunelIstek($host, $sshPort, 'GET', '/wz_info', null, 30);
      if (empty($t['channels'])) { $r['err'] = 'SSH tüneli üzerinden kanal bilgisi alınamadı: ' . ($t['error'] ?? 'yanıt yok'); return $r; }
      $port = (int) $apiPort; $res = $t; $reached = true;
    }
    foreach ($apiMod === 'ssh' ? [] : array_values(array_unique(array_filter([$apiPort, 8080, 19501]))) as $p) {
      $x = self::api($host, $p, $token, '/wz_info', 8);
      if ($x['http'] === 0) { continue; }
      $reached = true;
      if ($x['http'] === 401) { $r['err'] = 'VDS köprü anahtarı (token) yanlış.'; return $r; }
      if ($x['http'] === 200 && !empty($x['json']['channels'])) { $port = $p; $res = $x['json']; break; }
      if ($x['http'] === 200 || $x['http'] === 404) {
        // eski kopru: /status ile devam et
        $st = self::api($host, $p, $token, '/status', 8);
        if ($st['ok']) {
          $port = $p; $res = ['channels' => [], 'p2p_ports' => [], 'adminpage_password' => null, 'legacy' => true];
          foreach ((array) ($st['json']['services'] ?? []) as $sv) {
            if (preg_match('/^ch\d+$/', (string) ($sv['name'] ?? '')) && !empty($sv['port'])) { $res['channels'][] = ['name' => $sv['name'], 'port' => (int) $sv['port'], 'running' => !empty($sv['running'])]; }
            if (($sv['name'] ?? '') === 'auth' && !empty($sv['port'])) { $res['auth_port'] = (int) $sv['port']; }
          }
          $r['notes'][] = 'VDS’teki köprü eski sürüm: adminpage şifresi otomatik alınamadı (setup_vds.sh’ı güncelleyin).';
          break;
        }
      }
    }
    if (!$port && !$res) {
      $dbg = isset($x) && is_array($x) ? ' [wz_info: HTTP ' . (int) $x['http'] . ($x['err'] !== '' ? ', ' . substr((string) $x['err'], 0, 80) : '') . (isset($st) && is_array($st) ? '; /status: HTTP ' . (int) $st['http'] . ($st['err'] !== '' ? ', ' . substr((string) $st['err'], 0, 80) : '') : '') . ']' : '';
      $r['err'] = $reached ? 'VDS köprüsü yanıt verdi ama kanal bilgisi alınamadı: VDS’te /var/log/m2control.log (ya da m2control günlüğü) dosyasına bakın; setup_vds.sh’ı güncel dosyalarla yeniden çalıştırın.' . $dbg
                           : 'VDS’teki 8080 köprüsüne ulaşılamıyor: setup_vds.sh çalıştı mı ve 8080 portu bu hostinge açık mı?';
      return $r;
    }
    $r['info'] = $res;
    $chs = array_values(array_filter($res['channels'] ?? [], function ($c) { return !empty($c['port']); }));
    if (!$chs) { $r['err'] = 'VDS’te hiç kanal bulunamadı (CONFIG dosyaları /usr/game altında mı?).'; return $r; }
    $ports = array_map('strval', array_column($chs, 'port'));
    $p2p = array_map('strval', (array) ($res['p2p_ports'] ?? []));
    $direct = self::tcpOpenMany($host, array_map('intval', $ports), 2);
    $r['notes'][] = $direct ? 'Oyun portları doğrudan erişilebilir.' : 'Oyun portları hostinge kapalı: 8080 tüneli otomatik kullanılacak.';
    if (!$direct && $apiMod !== 'ssh') {
      if (!self::tunnelTest($host, $port, $token, (int) $ports[0])) { $r['notes'][] = 'Tünel denemesi başarısız: VDS’te güncel panel_wizard.py kurulu olmalı.'; }
    }
    $mysql = MigrationTools::testMysql($host, $myPort, $myUser, $myPass, $dbName);
    if (!$mysql['ok']) { $r['err'] = self::friendly($mysql['msg'], 'vds'); return $r; }
    $cfg = [
      'Metin2Host' => $host, 'Metin2DbPort' => $myPort, 'Metin2DbName' => $dbName, 'Metin2User' => $myUser, 'Metin2Password' => $myPass,
      'SERVER_CONTROL_PORT' => $port, 'SERVER_CONTROL_TOKEN' => $token, 'FREEBSD_TERM_TOKEN' => $token, 'FREEBSD_TERM_PORT' => 19502, 'FREEBSD_TERM_ENABLED' => 1,
      'p2pHost' => $host, 'p2pStatus' => 1, 'p2pChannel' => $ports,
      'p2pPorts' => array_values(array_unique(array_merge(['13099'], $ports, $p2p))),
      'ApiMod' => $apiMod === 'ssh' ? 'ssh' : 'tcp', 'SshPort' => $sshPort,
    ];
    if (!empty($res['adminpage_password'])) { $cfg['p2pPassword'] = (string) $res['adminpage_password']; }
    elseif (!empty($res['adminpage_password_conflict'])) { $r['notes'][] = 'Kanalların adminpage şifreleri birbirinden farklı: hepsini aynı yapmak için panelde “VDS ile senkronla” öncesi şifreyi birleştirin.'; }
    if (isset($res['utc_offset'])) { $cfg = array_merge($cfg, self::timeFix(['ok' => true, 'db_offset' => (int) $res['utc_offset']])); }
    $r['cfg'] = $cfg; $r['ok'] = true;
    $r['auth_port'] = (int) ($res['auth_port'] ?? 11002) ?: 11002;
    $r['channels'] = array_map('intval', $ports);
    return $r;
  }

  // ================================================================== TEK PAKET MIMARISI (vds_hepsi.tar.gz)
  const PAKET_ADI = 'vds_hepsi.tar.gz';
  const VDS_DIZIN = '/root/mekan2_kurulum';

  /** Kurulum gunlugu (saatli); "Kurulum Gunlugunu Indir" bu dosyayi verir. Sifre/token YAZILMAZ. */
  public static function gunlukYolu(): string { return self::root() . '/writable/kurulum_gunlugu.txt'; }

  public static function gunluk(string $m): void
  {
    $m = preg_replace('/(sifre|şifre|password|token)(\s*[=:]\s*)\S+/iu', '$1$2***', $m);
    @file_put_contents(self::gunlukYolu(), '[' . date('Y-m-d H:i:s') . '] ' . $m . "\n", FILE_APPEND | LOCK_EX);
  }

  /** Parcali yukleme klasoru (writable/wizard/paket) ve nihai paket yolu */
  public static function paketYolu(): string { return self::dir('paket') . '/' . self::PAKET_ADI; }
  public static function parcaYolu(): string { return self::dir('paket') . '/yukleniyor.part'; }

  private static function gzipMi(string $f): bool
  {
    $h = @fopen($f, 'rb'); if (!$h) { return false; }
    $b = (string) fread($h, 2); fclose($h);
    return $b === "\x1f\x8b";
  }

  /** Kullanici paketi FTP/cPanel ile kurulum klasorune koyduysa bulur. @return array{path:string,size:int,kaynak:string}|null */
  public static function paketBul(): ?array
  {
    $root = self::root();
    $adaylar = [$root . '/' . self::PAKET_ADI => 'kurulum klasörü', self::paketYolu() => 'daha önce yüklenen',
                $root . '/paket/' . self::PAKET_ADI => 'paket/ klasörü', $root . '/writable/' . self::PAKET_ADI => 'writable/ klasörü',
                dirname($root) . '/' . self::PAKET_ADI => 'bir üst klasör'];
    // adi farkli olsa da *vds_hepsi*.tar.gz desenindeki paketler de taninir (eski adli paketler dahil)
    foreach ([$root => 'kurulum klasörü', $root . '/paket' => 'paket/ klasörü', $root . '/writable' => 'writable/ klasörü', dirname($root) => 'bir üst klasör'] as $dz => $kk) {
      foreach (glob($dz . '/*vds_hepsi*.tar.gz') ?: [] as $gp) { $adaylar[$gp] = $kk; }
    }
    foreach ($adaylar as $p => $k) {
      if (is_file($p) && filesize($p) > 1048576 && self::gzipMi($p)) { return ['path' => $p, 'size' => (int) filesize($p), 'kaynak' => $k]; }
    }
    return null;
  }

  /** Tarayicidan gelen 5 MB'lik parcayi sirayla ekler. Sira uyusmazsa beklenen konumu bildirir (kaldigi yerden devam). */
  public static function parcaYaz(string $tmp, int $offset): array
  {
    $part = self::parcaYolu();
    clearstatcache(true, $part);
    $cur = is_file($part) ? (int) filesize($part) : 0;
    if ($offset === 0 && $cur > 0) { @unlink($part); $cur = 0; }
    if ($offset !== $cur) { return ['ok' => false, 'beklenen' => $cur, 'msg' => 'Parça sırası uyuşmadı']; }
    $in = @fopen($tmp, 'rb'); $out = @fopen($part, 'ab');
    if (!$in || !$out) { return ['ok' => false, 'msg' => 'Parça yazılamadı: writable/wizard/paket klasörü yazılabilir olmalı']; }
    $n = stream_copy_to_stream($in, $out);
    fclose($in); fclose($out);
    if ($n === false || $n !== filesize($tmp)) { return ['ok' => false, 'msg' => 'Parça eksik yazıldı: hosting diskinde yeterli boş yer (kota) yok']; }
    clearstatcache(true, $part);
    return ['ok' => true, 'boyut' => (int) filesize($part)];
  }

  public static function parcaBitir(int $toplam): array
  {
    $part = self::parcaYolu();
    clearstatcache(true, $part);
    if (!is_file($part)) { return ['ok' => false, 'msg' => 'Yüklenen parça bulunamadı']; }
    if ($toplam > 0 && filesize($part) !== $toplam) { return ['ok' => false, 'msg' => 'Yükleme eksik (' . filesize($part) . ' / ' . $toplam . ' bayt). Yeniden başlatırsanız kaldığı yerden devam eder.']; }
    if (!self::gzipMi($part)) { @unlink($part); return ['ok' => false, 'msg' => 'Seçilen dosya geçerli bir .tar.gz paketi değil']; }
    @unlink(self::paketYolu());
    if (!@rename($part, self::paketYolu())) { return ['ok' => false, 'msg' => 'Paket son konumuna taşınamadı']; }
    return ['ok' => true, 'size' => (int) filesize(self::paketYolu())];
  }

  /** phpseclib SFTP baglantisi (root). */
  public static function sftpAc(string $host, int $port, string $pass, &$err = null)
  {
    $port = $port ?: 22;
    if (!self::phpseclibLoad()) { $err = 'Gömülü SSH (phpseclib) kullanılamıyor: app/ThirdParty/phpseclib2 klasörü eksik'; return null; }
    if (!self::tcpOpen($host, $port, 5)) { $err = "SSH portuna ($host:$port) ulaşılamıyor: IP adresi doğru mu, VDS açık mı, 22. port açık mı?"; return null; }
    try {
      $s = new \phpseclib\Net\SFTP($host, $port, 20);
      if (!@$s->login('root', $pass)) { $err = 'SSH root şifresi yanlış (ya da VDS root girişine şifreyle izin vermiyor)'; return null; }
      $s->setTimeout(120);
      return $s;
    } catch (\Throwable $e) { $err = 'SSH hatası: ' . substr($e->getMessage(), 0, 120); return null; }
  }

  /** VDS ön kontrolü (paket kurulumu için): FreeBSD mi, mimari, boş disk, internet. @return array{ok:bool,msg:string,notes:string[],os:string} */
  public static function vdsOnKontrolPaket(string $host, int $port, string $pass): array
  {
    $sh = <<<'SH'
echo "OS=$(uname -s)"
echo "REL=$(uname -r)"
echo "ARCH=$(uname -m)"
echo "DISK_MB=$(df -k /root | awk 'NR==2{print int($4/1024)}')"
if fetch -q -T 8 -o /dev/null http://pkg.freebsd.org/ >/dev/null 2>&1 || fetch -q -T 8 -o /dev/null https://pkg.freebsd.org/ >/dev/null 2>&1; then echo "NET=var"; else echo "NET=yok"; fi
SH;
    $r = self::vdsSh($host, $port, $pass, $sh, 40);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg'], 'notes' => [], 'os' => '']; }
    $g = function ($k) use ($r) { return preg_match('/^' . $k . '=(.*)$/m', $r['out'], $m) ? trim($m[1]) : ''; };
    $os = $g('OS'); $rel = $g('REL'); $disk = (int) $g('DISK_MB'); $notes = [];
    if ($os !== 'FreeBSD') { return ['ok' => false, 'msg' => 'Bu sunucu FreeBSD değil (' . ($os ?: 'bilinmiyor') . '). Oyun sunucusu FreeBSD VDS olmalıdır.', 'notes' => [], 'os' => $os]; }
    if ($disk < 2500) { return ['ok' => false, 'msg' => 'VDS’te yeterli boş disk yok (' . $disk . ' MB). Paketin açılması için en az 2500 MB boş yer gerekir.', 'notes' => [], 'os' => $os]; }
    if ($g('NET') !== 'var') { $notes[] = 'VDS internete (pkg.freebsd.org) çıkamıyor görünüyor: python3 ve MariaDB paketleri kurulamayabilir. VDS sağlayıcınızda dış bağlantıyı açtırın.'; }
    if ((int) $rel > 0 && (int) $rel < 14) { $notes[] = 'FreeBSD ' . $rel . ' eski: paket depoları kapatıldığı için kurulum başarısız olabilir. FreeBSD 14.x önerilir.'; }
    return ['ok' => true, 'msg' => 'FreeBSD ' . $rel . ' ' . $g('ARCH') . ', boş disk ' . $disk . ' MB', 'notes' => $notes, 'os' => $os];
  }

  /**
   * Paketi VDS'e PARCA PARCA gonderir (her istekte en fazla $maxBytes). Kaldigi yerden devam eder (uzak dosya boyutuna bakar).
   * @return array{ok:bool,msg:string,gonderilen:int,toplam:int,bitti:bool}
   */
  public static function vdsParcaGonder(string $host, int $port, string $pass, string $local, int $maxBytes = 16777216): array
  {
    $f = function ($m) { return ['ok' => false, 'msg' => $m, 'gonderilen' => 0, 'toplam' => 0, 'bitti' => false]; };
    $total = is_file($local) ? (int) filesize($local) : 0;
    if ($total < 1) { return $f('Paket dosyası hosting’te bulunamadı'); }
    $err = null; $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return $f((string) $err); }
    $d = self::VDS_DIZIN; $remote = $d . '/' . self::PAKET_ADI;
    try {
      if (!$sf->is_dir($d)) { $sf->mkdir($d, 0700, true); }
      $have = $sf->size($remote); $have = $have === false ? 0 : (int) $have;
      if ($have > $total) { $sf->delete($remote); $have = 0; }
      $fh = fopen($local, 'rb');
      if (!$fh) { return $f('Paket dosyası okunamadı'); }
      fseek($fh, $have);
      $sent = 0; $t0 = time();
      while ($have < $total && $sent < $maxBytes && time() - $t0 < 20) {   // hosting PHP zaman asimina takilmamak icin ~20 sn'lik dilimler
        $buf = fread($fh, 2097152);
        if ($buf === '' || $buf === false) { break; }
        if (!$sf->put($remote, $buf, \phpseclib\Net\SFTP::SOURCE_STRING, $have)) { fclose($fh); return $f('VDS’e yazılamadı (disk dolu ya da SFTP kapalı olabilir)'); }
        $have += strlen($buf); $sent += strlen($buf);
      }
      fclose($fh);
      $now = $sf->size($remote); $now = $now === false ? 0 : (int) $now;
      $sf->disconnect();
      return ['ok' => true, 'msg' => '', 'gonderilen' => $now, 'toplam' => $total, 'bitti' => $now >= $total];
    } catch (\Throwable $e) { return $f('VDS aktarım hatası: ' . substr($e->getMessage(), 0, 120)); }
  }

  /**
   * "Tekrar dene": hostingte paket yoksa VDS'teki /root/mekan2_kurulum/vds_hepsi.tar.gz hazir mi (gzip basligi + >50 MB)?
   * Varsa paket yeniden yuklenmez, kurulum kaldigi yerden (kur_vds.sh) devam eder.
   * @return array{var:bool,size:int}
   */
  public static function vdsPaketVarMi(string $host, int $port, string $pass): array
  {
    $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ['var' => false, 'size' => 0]; }
    try {
      $remote = self::VDS_DIZIN . '/' . self::PAKET_ADI;
      $sz = $sf->size($remote); $sz = $sz === false ? 0 : (int) $sz;
      $ok = false;
      if ($sz > 52428800) { $h = $sf->get($remote, false, 0, 2); $ok = is_string($h) && $h === "\x1f\x8b"; }
      $sf->disconnect();
      return ['var' => $ok, 'size' => $ok ? $sz : 0];
    } catch (\Throwable $e) { return ['var' => false, 'size' => 0]; }
  }

  /** kur_vds.sh'i VDS'e yukleyip arka planda (nohup) baslatir. */
  public static function vdsKurBaslat(string $host, int $port, string $pass, string $ip, string $panelIp = ''): array
  {
    if (!filter_var($ip, FILTER_VALIDATE_IP)) { return ['ok' => false, 'msg' => 'Otomatik kurulum için VDS adresi bir IP adresi olmalı (alan adı değil)']; }
    $src = self::root() . '/baslangic_freebsd/kur_vds.sh';
    if (!is_file($src)) { return ['ok' => false, 'msg' => 'baslangic_freebsd/kur_vds.sh dosyası pakette yok']; }
    $sh = str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($src));
    $err = null; $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ['ok' => false, 'msg' => (string) $err]; }
    $d = self::VDS_DIZIN;
    try {
      if (!$sf->is_dir($d)) { $sf->mkdir($d, 0700, true); }
      if (!$sf->put($d . '/kur_vds.sh', $sh)) { return ['ok' => false, 'msg' => 'kur_vds.sh VDS’e yüklenemedi']; }
      // Mob drop canli senkron servisi dosyalari (kur_vds.sh bunlari kurar; yoksa VDS'te drop ekleme calismaz)
      foreach (['kur_drop_sync.sh' => 'baslangic_freebsd/kur_drop_sync.sh', 'panel_drop_sync.py' => 'baslangic_freebsd/panel_sync/panel_drop_sync.py',
                'sql_drop_to_txt.py' => 'baslangic_freebsd/panel_sync/sql_drop_to_txt.py', 'panel_drop_sync.rc' => 'baslangic_freebsd/panel_drop_sync.rc'] as $uzak => $yerel) {
        $f = self::root() . '/' . $yerel;
        if (!is_file($f)) { return ['ok' => false, 'msg' => $yerel . ' dosyası pakette yok (drop senkron servisi için gerekli)']; }
        if (!$sf->put($d . '/' . $uzak, str_replace(["
", ""], "
", (string) file_get_contents($f)))) { return ['ok' => false, 'msg' => $uzak . ' VDS’e yüklenemedi']; }
      }
      $sf->disconnect();
    } catch (\Throwable $e) { return ['ok' => false, 'msg' => 'SFTP hatası: ' . substr($e->getMessage(), 0, 120)]; }
    $cmd = "D=$d\nrm -f \$D/bitti.txt \$D/sonuc.txt\n"
         . "nohup sh \$D/kur_vds.sh --paket \$D/" . self::PAKET_ADI . ' --ip ' . escapeshellarg($ip) . (filter_var($panelIp, FILTER_VALIDATE_IP) ? ' --panel-ip ' . escapeshellarg($panelIp) : '') . " --durum \$D > \$D/nohup.out 2>&1 < /dev/null &\n"
         . "sleep 3\ncat \$D/durum.txt 2>/dev/null\necho M2_BASLADI\n";
    $r = self::vdsSh($host, $port, $pass, $cmd, 40);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    return strpos($r['out'], 'M2_BASLADI') !== false ? ['ok' => true, 'msg' => 'VDS kurulumu arka planda başlatıldı'] : ['ok' => false, 'msg' => 'VDS kurulumu başlatılamadı: ' . substr(trim($r['out']), -160)];
  }

  /** VDS kurulum durumu (SFTP ile dosya okur; kabuk calistirmaz). @return array{ok:bool,pct:int,msg:string,bitti:string,bitti_msg:string,yas:int} */
  public static function vdsDurum(string $host, int $port, string $pass): array
  {
    $err = null; $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ['ok' => false, 'pct' => 0, 'msg' => (string) $err, 'bitti' => '', 'bitti_msg' => '', 'yas' => 0]; }
    $d = self::VDS_DIZIN; $out = ['ok' => true, 'pct' => 0, 'msg' => '', 'bitti' => '', 'bitti_msg' => '', 'yas' => 0];
    try {
      $du = $sf->get($d . '/durum.txt');
      if (is_string($du) && trim($du) !== '') { $p = explode('|', trim($du), 2); $out['pct'] = (int) $p[0]; $out['msg'] = (string) ($p[1] ?? ''); }
      $st = $sf->stat($d . '/durum.txt');
      if (is_array($st) && isset($st['mtime'])) { $out['yas'] = max(0, time() - (int) $st['mtime']); }
      $bi = $sf->get($d . '/bitti.txt');
      if (is_string($bi) && trim($bi) !== '') { $p = explode('|', trim($bi), 2); $out['bitti'] = $p[0] === 'OK' ? 'OK' : 'HATA'; $out['bitti_msg'] = (string) ($p[1] ?? ''); }
      // canli alt islem gunlugu (mini konsol) ve indirme hizi / tahmini kalan sure
      $out['canli'] = []; $out['indirme'] = null;
      $cl = $sf->get($d . '/canli_log.txt');
      if (is_string($cl) && trim($cl) !== '') { $out['canli'] = array_slice(array_map(fn($x) => mb_substr(trim($x), 0, 240), array_filter(explode("
", str_replace("", '', $cl)), 'strlen')), -8); }
      $ind = $sf->get($d . '/indirme.txt');
      if (is_string($ind) && preg_match('/^(\d+)\|(\d+)\|(\d+)\|(\d+)/', trim($ind), $m)) { $out['indirme'] = ['kb' => (int) $m[1], 'hiz' => (int) $m[2], 'toplam' => (int) $m[3], 'kalan' => (int) $m[4]]; }
      $sf->disconnect();
    } catch (\Throwable $e) { return ['ok' => false, 'pct' => 0, 'msg' => 'Durum okunamadı: ' . substr($e->getMessage(), 0, 100), 'bitti' => '', 'bitti_msg' => '', 'yas' => 0]; }
    return $out;
  }

  /** VDS kurulum gunlugunu (kurulum.log) okur. */
  public static function vdsGunluk(string $host, int $port, string $pass): string
  {
    $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ''; }
    try { $l = $sf->get(self::VDS_DIZIN . '/kurulum.log'); $sf->disconnect(); return is_string($l) ? $l : ''; } catch (\Throwable $e) { return ''; }
  }

  /** sonuc.txt (token, MySQL kullanicisi) okunur ve VDS'ten SILINIR. @return array<string,string> */
  public static function vdsSonuc(string $host, int $port, string $pass): array
  {
    $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return []; }
    $res = [];
    try {
      $t = $sf->get(self::VDS_DIZIN . '/sonuc.txt');
      if (is_string($t)) {
        foreach (explode("\n", $t) as $ln) { if (preg_match('/^PANEL_RESULT_([A-Z_]+)=(.*)$/', trim($ln), $m)) { $res[$m[1]] = $m[2]; } }
        // sonuc.txt silinmez (/root yalniz root okur): tarayici kapanip kurulum kaldigi yerden devam ederse yeniden okunabilir
      }
      $sf->disconnect();
    } catch (\Throwable $e) { }
    return $res;
  }

  /** Paketsiz mod (mevcut VDS): db/conf.txt icinden oyun MySQL kullanici/sifresini okur. @return array{ok:bool,user:string,pass:string,msg:string} */
  public static function vdsDbBilgisi(string $host, int $port, string $pass, string $gameDir): array
  {
    $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ['ok' => false, 'user' => '', 'pass' => '', 'msg' => (string) $err]; }
    try { $t = $sf->get(rtrim($gameDir, '/') . '/db/conf.txt'); $sf->disconnect(); } catch (\Throwable $e) { $t = false; }
    if (!is_string($t) || $t === '') { return ['ok' => false, 'user' => '', 'pass' => '', 'msg' => $gameDir . '/db/conf.txt okunamadı: oyun dosyaları VDS’te kurulu mu?']; }
    if (preg_match('/^\s*SQL_PLAYER\s*[:=]?\s*"\s*(\S+)\s+(\S+)\s+(\S+)\s+(\S+)/m', $t, $m)) { return ['ok' => true, 'user' => $m[3], 'pass' => $m[4], 'msg' => '']; }
    return ['ok' => false, 'user' => '', 'pass' => '', 'msg' => 'db/conf.txt içinde SQL_PLAYER satırı bulunamadı'];
  }

  /** Paketsiz mod: oyun MySQL kullanicisina hosting'ten baglanma izni vermeyi dener (en iyi caba). */
  public static function vdsUzakIzin(string $host, int $port, string $pass, string $myUser, string $myPass): array
  {
    if (!preg_match('/^[A-Za-z0-9_.\-]{1,32}$/', $myUser) || $myPass === '' || strpbrk($myPass, "\r\n\0'\\") !== false) { return ['ok' => false, 'msg' => 'MySQL kullanıcı/şifre uzaktan izin için uygun değil']; }
    $sh = <<<'SH'
U=__U__; P=__P__
SQ=/root/.m2_uzak.sql; umask 077
: > "$SQ"
for DB in account player common log hotbackup; do echo "GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$U'@'%' IDENTIFIED BY '$P';" >> "$SQ"; done
echo "FLUSH PRIVILEGES;" >> "$SQ"
if mysql < "$SQ" >/dev/null 2>&1 || MYSQL_PWD="$P" mysql -u "$U" < "$SQ" >/dev/null 2>&1; then echo "UZAK_IZIN=tamam"; else echo "UZAK_IZIN=olmadi"; fi
rm -f "$SQ"
SH;
    $r = self::vdsSh($host, $port, $pass, strtr($sh, ['__U__' => escapeshellarg($myUser), '__P__' => escapeshellarg($myPass)]), 40);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    return strpos($r['out'], 'UZAK_IZIN=tamam') !== false ? ['ok' => true, 'msg' => 'MySQL kullanıcısına hosting’ten bağlanma izni verildi'] : ['ok' => false, 'msg' => 'MySQL uzaktan bağlanma izni otomatik verilemedi'];
  }

  /** FreeBSD Terminal (panel_terminal.py) icin denenecek portlar: ilki varsayilan, gerisi yaygin acik alternatifler */
  const TERM_PORT_ADAYLARI = [19502, 8443, 8888, 2083, 2087, 9090, 9443, 10000];

  /** kur_vds.sh icindeki port/guvenlik duvari kutuphanesini (sh fonksiyonlari) okur; SSH betiklerine eklenir. */
  private static function vdsPortLib(): string
  {
    $f = self::root() . '/baslangic_freebsd/kur_vds.sh';
    $s = is_file($f) ? str_replace("\r", '', (string) file_get_contents($f)) : '';
    $a = strpos($s, '# ---- 19502 terminal servisi');
    $b = strpos($s, '# ---- /guvenlik duvari ve port kutuphanesi ----');
    if ($a === false || $b === false || $b < $a) { return ''; }
    return substr($s, $a, $b - $a) . "\n";
  }

  /**
   * FreeBSD Terminal icin hosting'ten ERISILEBILEN ilk portu bulur (19502, sonra 8443, 8888, 2083, 2087, 9090, 9443, 10000):
   * VDS'te pf/ipfw izinlerini acar, bos aday portlara gecici dinleyici koyar, hosting'ten dener, bulunan portta panel_terminal.py'yi
   * baslatir ve control.conf'a (TERM_PORT) yazar. Hicbiri acik degilse HATA VERMEZ: 'kapali' => true, terminal 19502'de calisir kalir.
   * @return array{ok:bool,port:int,kapali:bool,denenen:array<int,bool>,msg:string,notes:string[]}
   */
  public static function vdsTerminalPortBul(string $host, int $sshPort, string $pass, string $gameDir = '/usr/game'): array
  {
    $r = ['ok' => false, 'port' => 19502, 'kapali' => true, 'denenen' => [], 'msg' => '', 'notes' => []];
    $adaylar = self::TERM_PORT_ADAYLARI;
    $lib = self::vdsPortLib();
    if ($lib === '') { $r['msg'] = 'Terminal port seçimi atlandı: kur_vds.sh port kütüphanesi okunamadı'; $r['notes'][] = $r['msg']; return $r; }
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    $liste = implode(' ', $adaylar);
    $dig = implode(' ', array_slice($adaylar, 1));
    $rep = ['__G__' => escapeshellarg($gameDir), '__ALL__' => $liste, '__DIG__' => $dig];

    // 1) VDS: terminal 19502'de calissin, ic guvenlik duvari acilsin, bos aday portlara gecici dinleyici konsun
    $sh1 = $lib . <<<'SH'
M2LOG=echo; G=__G__
m2_term_garanti "$G" 19502 >/dev/null 2>&1
BASE="3306 8080 $(m2_oyun_portlari "$G")"
m2_fw_ac __ALL__ $BASE >/dev/null 2>&1
for p in __DIG__; do if m2_probe_basla $p; then echo "PROBE=$p"; else echo "BUSY=$p"; fi; done
if m2_dinliyor 19502; then echo "T19502=1"; else echo "T19502=0"; fi
SH;
    $a = self::vdsSh($host, $sshPort, $pass, strtr($sh1, $rep), 90);
    if (!$a['ok']) { $r['msg'] = 'Terminal port seçimi atlandı: ' . $a['msg']; $r['notes'][] = $r['msg']; return $r; }
    preg_match_all('/^PROBE=(\d+)/m', $a['out'], $mm);
    $probe = array_map('intval', $mm[1] ?? []);
    $t19502 = strpos($a['out'], 'T19502=1') !== false;

    // 2) Hosting'ten dis erisim testi
    $secilen = 0;
    if ($t19502) {
      for ($i = 0; $i < 3 && !$secilen; $i++) { if (self::tcpOpen($host, 19502, 3)) { $secilen = 19502; } else { sleep(1); } }
    }
    $r['denenen'][19502] = $secilen === 19502;
    if (!$secilen && $probe) {
      $acik = self::tcpOpenMany($host, $probe, 4);
      if (!$acik) { sleep(2); $acik = self::tcpOpenMany($host, $probe, 4); }
      foreach ($adaylar as $p) {
        if ($p === 19502) { continue; }
        if (in_array($p, $probe, true)) { $r['denenen'][$p] = in_array($p, $acik, true); if (!$secilen && $r['denenen'][$p]) { $secilen = $p; } }
      }
    }

    // 3) VDS: gecici dinleyicileri kapat; secilen portta terminali kur; guvenlik duvarini son listeye indir
    $sh2 = <<<'SH'
M2LOG=echo; G=__G__; CH=__CH__
for p in __ALL__; do m2_probe_durdur $p; done
if [ "$CH" != 19502 ]; then
  if m2_term_port_ayarla "$G" "$CH"; then echo "TERM_OK=1"; else echo "TERM_OK=0"; m2_term_port_ayarla "$G" 19502 >/dev/null 2>&1; CH=19502; fi
fi
m2_fw_ac $CH 8080 3306 $(m2_oyun_portlari "$G") >/dev/null 2>&1
if m2_dinliyor $CH; then echo "SON_PORT=$CH"; else echo "SON_PORT=0"; fi
SH;
    $b = self::vdsSh($host, $sshPort, $pass, $lib . strtr($sh2, $rep + ['__CH__' => (string) ($secilen ?: 19502)]), 90);
    if (!$b['ok']) {
      $r['notes'][] = 'Terminal port ayarı tamamlanamadı: ' . $b['msg'];
      return $r;
    }
    $son = preg_match('/SON_PORT=(\d+)/', $b['out'], $m) ? (int) $m[1] : 0;
    $durdu = strpos($b['out'], 'TERM_OK=0') !== false;
    if ($secilen && $secilen !== 19502 && !$durdu && $son === $secilen && self::tcpOpen($host, $secilen, 4)) {
      $r['ok'] = true; $r['kapali'] = false; $r['port'] = $secilen;
      $r['msg'] = 'FreeBSD Terminal portu: ' . $secilen . ' (19502 dışarıdan kapalı olduğu için açık port otomatik seçildi)';
      return $r;
    }
    if ($secilen === 19502 && $son === 19502) {
      $r['ok'] = true; $r['kapali'] = false; $r['port'] = 19502; $r['msg'] = 'FreeBSD Terminal (19502) hosting’ten erişilebilir';
      return $r;
    }
    // Hicbir aday disaridan acik degil: kurulum BLOKE EDILMEZ, terminal 19502'de calisir
    $r['port'] = 19502;
    $r['msg'] = 'FreeBSD Terminal için denenen hiçbir port dışarıdan erişilebilir değil';
    $r['notes'][] = 'VDS sağlayıcınızın müşteri panelindeki güvenlik duvarından 19502/tcp portuna izin verin (terminal VDS’te 19502’de çalışıyor). 19502 açılamıyorsa şu portlardan birini açıp ' . implode(', ', array_slice($adaylar, 1)) . ' — sonra panelde Ayarlar’daki FREEBSD_TERM_PORT değerini ve VDS’te control.conf içindeki TERM_PORT değerini o porta çevirin.';
    return $r;
  }

  /** Hosting'ten VDS portlarini dener. @return array<int,array{port:int,ad:string,acik:bool}> */
  public static function portRapor(string $host, array $oyunPortlari = []): array
  {
    $list = [[8080, 'Panel Kontrol API / tünel'], [19502, 'FreeBSD Terminal'], [3306, 'Oyun veritabanı (MySQL)']];
    foreach (array_values(array_unique(array_map('intval', $oyunPortlari))) as $p) { if ($p > 0) { $list[] = [$p, 'Oyun portu']; } }
    $out = [];
    foreach ($list as $x) { $out[] = ['port' => $x[0], 'ad' => $x[1], 'acik' => self::tcpOpen($host, $x[0], 3)]; }
    return $out;
  }

  // ------------------------------------------------------------------ Otomatik oyun MySQL sifresi + adminpage_ip (mevcut VDS modu)

  /** Panelin (hosting) IP'si: genel SERVER_ADDR, yoksa alan adinin cozumlenen IP'si. */
  public static function panelIp(): string
  {
    $sa = (string) ($_SERVER['SERVER_ADDR'] ?? '');
    if ($sa !== '' && filter_var($sa, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return $sa; }
    $h = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($h !== '') {
      $ip = filter_var($h, FILTER_VALIDATE_IP) ? $h : gethostbyname($h);
      if (filter_var($ip, FILTER_VALIDATE_IP) && $ip !== '127.0.0.1' && $ip !== '::1') { return $ip; }
    }
    return filter_var($sa, FILTER_VALIDATE_IP) ? $sa : '';
  }

  /**
   * Eski sifreyi BILMEDEN yeni guclu oyun MySQL sifresi atar (root soketi -> conf.txt bilgileri -> skip-grant kurtarma sirasiyla dener).
   * mt2 (conf.txt'teki kullanici) ve root'a atanir; db/conf.txt ve tum CONFIG dosyalari yeniden yazilir. @return array{ok:bool,msg:string,user:string,pass:string}
   */
  public static function vdsMysqlSifreYenile(string $host, int $port, string $pass, string $gameDir, string $ts): array
  {
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    $new = self::strongPassword(20);
    $sh = <<<'SH'
G=__GAMEDIR__; NP=__NEWPASS__
F="$G/db/conf.txt"
[ -f "$F" ] || { echo "HATA=$F bulunamadi (oyun dosyalari kurulu mu?)"; exit 1; }
U=$(awk -F'"' '/^[ \t]*SQL_PLAYER/{split($2,a," "); print a[3]; exit}' "$F"); OP=$(awk -F'"' '/^[ \t]*SQL_PLAYER/{split($2,a," "); print a[4]; exit}' "$F")
[ -n "$U" ] || U=mt2
SQ=/root/.m2_yeni.sql; umask 077
if mysql --version 2>&1 | grep -qi mariadb; then MA=1; else MA=0; fi
mk() {
  : > "$SQ"
  for H in localhost '%'; do
    for DB in account player common log hotbackup; do echo "GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$U'@'$H' IDENTIFIED BY '$NP';" >> "$SQ"; done
  done
  if [ "$MA" = 1 ]; then echo "ALTER USER 'root'@'localhost' IDENTIFIED VIA unix_socket OR mysql_native_password USING PASSWORD('$NP');" >> "$SQ"
  else echo "SET PASSWORD FOR 'root'@'localhost' = PASSWORD('$NP');" >> "$SQ"; fi
  echo "FLUSH PRIVILEGES;" >> "$SQ"
}
mk
OK=0
if mysql -e "SELECT 1" >/dev/null 2>&1; then mysql < "$SQ" >/dev/null 2>&1 && OK=1; WAY=root-soket; fi
if [ $OK = 0 ] && [ -n "$OP" ] && MYSQL_PWD="$OP" mysql -u "$U" -e "SELECT 1" >/dev/null 2>&1; then MYSQL_PWD="$OP" mysql -u "$U" < "$SQ" >/dev/null 2>&1 && OK=1; WAY=eski-sifre; fi
if [ $OK = 0 ]; then
  # kurtarma: sunucuyu yetkisiz modda ac, sifreleri ata, normal ac
  WAY=kurtarma
  service mysql-server onestop >/dev/null 2>&1; sleep 3; pkill -x mysqld_safe; pkill -x mariadbd-safe; pkill -TERM -x mysqld; pkill -TERM -x mariadbd; sleep 4
  SB=$(command -v mariadbd-safe || command -v mysqld_safe)
  [ -n "$SB" ] || { echo "HATA=mysqld_safe bulunamadi"; exit 2; }
  ( nohup "$SB" --skip-grant-tables --skip-networking > /dev/null 2>&1 < /dev/null & )
  i=0; while [ $i -lt 30 ]; do mysqladmin ping >/dev/null 2>&1 && break; sleep 2; i=$((i+1)); done
  mysqladmin ping >/dev/null 2>&1 || { echo "HATA=kurtarma modunda MySQL acilamadi"; exit 3; }
  ( echo "FLUSH PRIVILEGES;"; cat "$SQ" ) > "$SQ.2"
  mysql < "$SQ.2" >/dev/null 2>&1 && OK=1
  rm -f "$SQ.2"
  mysqladmin shutdown >/dev/null 2>&1; sleep 4; pkill -x mysqld_safe; pkill -x mariadbd-safe; pkill -TERM -x mysqld; pkill -TERM -x mariadbd; sleep 3
  service mysql-server onestart >/dev/null 2>&1 || service mysql-server start >/dev/null 2>&1
  i=0; while [ $i -lt 30 ]; do mysqladmin ping >/dev/null 2>&1 && break; sleep 2; i=$((i+1)); done
fi
rm -f "$SQ"
[ $OK = 1 ] || { echo "HATA=yeni MySQL sifresi atanamadi"; exit 4; }
# veritabani sifresi degisti: giris testi basarisiz olsa da dosyalar yazilmali, yoksa ikisi ayrisir
echo "SIFRE_ATANDI=1"
if MYSQL_PWD="$NP" mysql -u "$U" -h 127.0.0.1 -e "SELECT 1" >/dev/null 2>&1; then echo "SIFRE_DOGRULANDI=1"; fi
echo "SIFRE_YOLU=$WAY"
echo "SIFRE_KULLANICI=$U"
SH;
    $sh = strtr($sh, ['__GAMEDIR__' => escapeshellarg($gameDir), '__NEWPASS__' => escapeshellarg($new)]);
    $r = self::vdsSh($host, $port, $pass, $sh, 200);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg'], 'user' => '', 'pass' => '']; }
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'msg' => 'MySQL şifresi yenilenemedi: ' . trim($m[1]), 'user' => '', 'pass' => '']; }
    if (strpos($r['out'], 'SIFRE_ATANDI=1') === false) { return ['ok' => false, 'msg' => 'MySQL şifre yenileme tamamlanamadı: ' . substr(trim($r['out']), -160), 'user' => '', 'pass' => '']; }
    $user = preg_match('/SIFRE_KULLANICI=(\S+)/', $r['out'], $m) ? $m[1] : 'mt2';
    $way = preg_match('/SIFRE_YOLU=(\S+)/', $r['out'], $m) ? $m[1] : '';
    $c = self::vdsDbConfGuncelle($host, $port, $pass, $gameDir, $user, $new, $ts);
    if (empty($c['ok'])) { return ['ok' => false, 'msg' => 'MySQL şifresi atandı ama dosyalara yazılamadı: ' . $c['msg'], 'user' => $user, 'pass' => $new]; }
    $yol = ['root-soket' => 'root oturumuyla', 'eski-sifre' => 'mevcut kullanıcı oturumuyla', 'kurtarma' => 'MySQL kurtarma modu üzerinden'][$way] ?? $way;
    return ['ok' => true, 'msg' => 'Yeni güçlü oyun MySQL şifresi üretildi ve ' . $yol . ' “' . $user . '” ve root kullanıcılarına atandı · ' . $c['msg'], 'user' => $user, 'pass' => $new];
  }

  /** Mevcut VDS modu: CONFIG'lerdeki adminpage_ip satirini VDS IP'si + panel (hosting) IP'siyle yazar; ozel agdaki eski adresleri cikarir. */
  public static function vdsAdminIpGuncelle(string $host, int $port, string $pass, string $gameDir, string $vdsIp, string $panelIp): array
  {
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    if (!filter_var($panelIp, FILTER_VALIDATE_IP)) { return ['ok' => true, 'msg' => 'adminpage_ip güncellemesi atlandı (panel IP’si belirlenemedi)']; }
    $sh = <<<'SH'
G=__GAMEDIR__; IP=__VDSIP__; PANELIP=__PANELIP__
SSHC=${SSH_CLIENT%% *}
case "$SSHC" in [0-9]*.[0-9]*.[0-9]*.[0-9]*) : ;; *) SSHC="" ;; esac
T=$(mktemp -d /tmp/m2ap.XXXXXX) || { echo "HATA=gecici klasor yok"; exit 1; }
cat > "$T/a.awk" <<'M2_AWK2'
function priv(v) { return (v ~ /^10\./ || v ~ /^192\.168\./ || v ~ /^172\.(1[6-9]|2[0-9]|3[01])\./ || v ~ /^127\./) }
function add(v) { if (v != "" && !(v in seen)) { seen[v] = 1; out = (out == "" ? v : out " " v) } }
{
  if (tolower($0) ~ /^[ \t]*adminpage_ip[ \t]*[:=]/) {
    n = split($0, a, /[ \t:=]+/); out = ""; delete seen
    add(VDS); add(PANEL); add(SSHC)
    for (i = 2; i <= n; i++) { if (a[i] ~ /^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$/ && !priv(a[i])) add(a[i]) }
    print "adminpage_ip: " out; next
  }
  print
}
M2_AWK2
N=0
for f in $(find "$G" -maxdepth 3 -type f -name CONFIG ! -path "$G/share/*" ! -path "$G/panel_*"); do
  grep -qi '^[[:space:]]*adminpage_ip' "$f" || continue
  awk -v VDS="$IP" -v PANEL="$PANELIP" -v SSHC="$SSHC" -f "$T/a.awk" "$f" > "$T/w" && [ -s "$T/w" ] && cat "$T/w" > "$f" && N=$((N+1))
done
rm -rf "$T"
echo "ADMINIP_DOSYA=$N"
SH;
    $r = self::vdsSh($host, $port, $pass, strtr($sh, ['__GAMEDIR__' => escapeshellarg($gameDir), '__VDSIP__' => escapeshellarg($vdsIp), '__PANELIP__' => escapeshellarg($panelIp)]), 60);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    $n = preg_match('/ADMINIP_DOSYA=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
    return ['ok' => true, 'msg' => 'adminpage_ip satırı ' . $n . ' CONFIG dosyasında ' . $vdsIp . ' + ' . $panelIp . ' (panel/hosting) olarak güncellendi'];
  }

  /**
   * Oyun sureclerini sirayla baslatir: once db + auth, birkac sn sonra game99 + channel1. Portu zaten dinleniyorsa tekrar ACMAZ.
   * @return array{ok:bool,msg:string,surecler:array<int,array{ad:string,port:int,vds:bool,erisim:bool,aktif:bool,yeni:bool}>}
   */
  public static function vdsOyunBaslat(string $host, int $port, string $pass, string $gameDir): array
  {
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    $sh = <<<'SH'
G=__GAMEDIR__
rp() { # $1=dizin $2=db|cfg
  if [ "$2" = db ]; then awk '/^[ \t]*BIND_PORT/{print $NF; exit}' "$G/$1/conf.txt" 2>/dev/null | tr -d '\r'
  else awk '/^PORT[ \t]*:/{print $2; exit}' "$G/$1/CONFIG" 2>/dev/null | tr -d '\r'; fi
}
lis() { [ -n "$1" ] && sockstat -4l 2>/dev/null | awk '{print $6}' | grep -q ":$1\$"; }
st() { # $1=dizin $2=port
  if lis "$2"; then echo "YENI_$3=0"; return 0; fi
  [ -f "$G/$1/run.sh" ] || { echo "YENI_$3=-1"; return 0; }
  ( cd "$G/$1" && TERM=${TERM:-xterm} nohup sh run.sh > /dev/null 2>&1 < /dev/null & )
  echo "YENI_$3=1"
}
PDB=$(rp db db); PAU=$(rp auth cfg); PG9=$(rp game99 cfg); PC1=$(rp channel1 cfg)
echo "PORT_DB=$PDB"; echo "PORT_AUTH=$PAU"; echo "PORT_GAME99=$PG9"; echo "PORT_CH1=$PC1"
st db "$PDB" DB; sleep 3
st auth "$PAU" AUTH
sleep 6
st game99 "$PG9" GAME99; sleep 2
st channel1 "$PC1" CH1
i=0; while [ $i -lt 12 ]; do
  ok=0; for p in $PDB $PAU $PG9 $PC1; do lis "$p" && ok=$((ok+1)); done
  [ $ok -ge 4 ] && break; sleep 2; i=$((i+1))
done
lis "$PDB" && echo "AKTIF_DB=1" || echo "AKTIF_DB=0"
lis "$PAU" && echo "AKTIF_AUTH=1" || echo "AKTIF_AUTH=0"
lis "$PG9" && echo "AKTIF_GAME99=1" || echo "AKTIF_GAME99=0"
lis "$PC1" && echo "AKTIF_CH1=1" || echo "AKTIF_CH1=0"
SH;
    $r = self::vdsSh($host, $port, $pass, str_replace('__GAMEDIR__', escapeshellarg($gameDir), $sh), 90);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg'], 'surecler' => []]; }
    $out = [];
    foreach (['DB' => 'DB', 'AUTH' => 'Auth', 'GAME99' => 'Game99', 'CH1' => 'CH1'] as $k => $ad) {
      $p = preg_match('/PORT_' . $k . '=(\d+)/', $r['out'], $m) ? (int) $m[1] : 0;
      $vds = strpos($r['out'], 'AKTIF_' . $k . '=1') !== false;
      $er = $p > 0 ? self::tcpOpen($host, $p, 3) : false;     // hosting'ten port kontrolu
      $out[] = ['ad' => $ad, 'port' => $p, 'vds' => $vds, 'erisim' => $er, 'aktif' => $vds || $er, 'yeni' => strpos($r['out'], 'YENI_' . $k . '=1') !== false];
    }
    return ['ok' => true, 'msg' => '', 'surecler' => $out];
  }

  // ==================================================================================================
  // OTONOM KURULUM: 3 kartli sihirbaz (Hazir Paket / Kendi Arsivlerim / Mevcut Oyuna Bagla)
  // ==================================================================================================

  /** Kopyala-yapistir artiklarini temizler: bas/son bosluk, NBSP, sifir genislikli karakterler, satir sonlari. */
  public static function temiz($v, int $max = 255): string
  {
    $v = (string) $v;
    $v = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $v) ?? $v;
    $v = str_replace(["\r", "\n", "\t", "\0"], '', $v);
    return substr(trim($v), 0, $max);
  }

  /**
   * Hosting (site) veritabanina baglanir. 'localhost' calismazsa otomatik 127.0.0.1 dener ve basarili sunucuyu $c'ye yazar.
   * @return mysqli|null
   */
  public static function siteDbBaglan(array &$c, &$err = null, bool $dbSec = false)
  {
    mysqli_report(MYSQLI_REPORT_OFF);
    $hostlar = [$c['SqlHost'] ?: 'localhost'];
    if (in_array(strtolower($hostlar[0]), ['localhost', ''], true)) { $hostlar[] = '127.0.0.1'; }
    elseif ($hostlar[0] === '127.0.0.1') { $hostlar[] = 'localhost'; }
    $err = '';
    foreach ($hostlar as $h) {
      $m = mysqli_init();
      $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
      if (@$m->real_connect($h, $c['SqlUser'], $c['SqlPassword'], $dbSec ? $c['SqlTable'] : null, (int) ($c['SqlPort'] ?: 3306))) {
        $c['SqlHost'] = $h;
        return $m;
      }
      $err = (string) $m->connect_error;
    }
    return null;
  }

  // ------------------------------------------------------------------ Akilli On Test (Dry-Run)

  /** VDS'ten salt-okunur sistem bilgisi (hicbir sey degistirmez). @return array<string,string> */
  public static function vdsSistemBilgi(string $host, int $port, string $pass): array
  {
    $sh = <<<'SH'
echo "OS=$(uname -s)"; echo "REL=$(uname -r)"; echo "ARCH=$(uname -m)"
echo "RAM_MB=$(( $(sysctl -n hw.physmem 2>/dev/null || echo 0) / 1048576 ))"
echo "SWAP_MB=$(swapinfo -k 2>/dev/null | awk 'NR>1{a+=$2} END{print int(a/1024)}')"
echo "CPU=$(sysctl -n hw.ncpu 2>/dev/null)"
echo "DISK_ROOT_MB=$(df -k / | awk 'NR==2{print int($4/1024)}')"
echo "DISK_USR_MB=$(df -k /usr | awk 'NR==2{print int($4/1024)}')"
echo "PY=$(command -v python3 || ls /usr/local/bin/python3.* 2>/dev/null | grep -v config | head -n 1)"
echo "MYSQLD=$( [ -x /usr/local/libexec/mysqld ] || [ -x /usr/local/libexec/mariadbd ] && echo var || echo yok)"
echo "MYSQLV=$(mysql --version 2>/dev/null | head -n 1)"
echo "DINLENEN=$(sockstat -4l 2>/dev/null | awk 'NR>1{n=split($6,a,":"); print a[n]}' | sort -un | tr '\n' ' ')"
for d in /usr/game /usr/home/game /home/game /srv/game; do [ -f "$d/db/conf.txt" ] && { echo "OYUN=$d"; break; }; done
if fetch -q -T 8 -o /dev/null http://pkg.freebsd.org/ >/dev/null 2>&1; then echo "NET=var"; else echo "NET=yok"; fi
SH;
    $r = self::vdsSh($host, $port, $pass, $sh, 45);
    if (!$r['ok']) { return ['HATA' => $r['msg']]; }
    $o = [];
    foreach (explode("\n", $r['out']) as $ln) { if (preg_match('/^([A-Z_]+)=(.*)$/', trim($ln), $m)) { $o[$m[1]] = trim($m[2]); } }
    return $o;
  }

  /**
   * Akilli On Test: kurulum BASLAMADAN once hosting + site veritabani + VDS RAM/disk/port durumu. Hicbir sey degistirmez
   * (site veritabaninda yalniz gecici bir test tablosu olusturup siler). @return array{ok:bool,rows:array,vds:array}
   */
  public static function onTest(array &$c, string $vdsIp, int $sshPort, string $sshPass, string $mod, int $yuklenecek = 0): array
  {
    $rows = []; $bad = false;
    $add = function ($ad, $st, $msg) use (&$rows, &$bad) { $rows[] = ['ad' => $ad, 'durum' => $st, 'msg' => $msg]; if ($st === 'bad') { $bad = true; } };
    // Site veritabani: baglanti + yazma yetkisi (localhost -> 127.0.0.1 otomatik)
    $ilkHost = $c['SqlHost'];
    $m = self::siteDbBaglan($c, $e);
    if (!$m) { $add('Site veritabanı', 'bad', self::friendly((string) $e)); }
    else {
      $notH = $ilkHost !== $c['SqlHost'] ? ' · “' . $ilkHost . '” çalışmadı, otomatik “' . $c['SqlHost'] . '” kullanıldı' : '';
      $has = $m->select_db($c['SqlTable']);
      if (!$has) { $dbq = '`' . str_replace('`', '``', $c['SqlTable']) . '`'; $has = $m->query("CREATE DATABASE IF NOT EXISTS $dbq CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci") && $m->select_db($c['SqlTable']); }
      if (!$has) { $add('Site veritabanı', 'bad', 'Bağlanıldı ama “' . $c['SqlTable'] . '” veritabanı yok/oluşturulamadı: hosting panelinden veritabanını oluşturup kullanıcıya tüm yetkileri verin.'); }
      else {
        $w = $m->query('CREATE TABLE IF NOT EXISTS `_m2_on_test` (i INT, t VARCHAR(20)) DEFAULT CHARSET=utf8mb4') && $m->query("INSERT INTO `_m2_on_test` VALUES (1,'ğüşıöç')");
        $okT = false;
        if ($w && ($q = $m->query('SELECT t FROM `_m2_on_test` LIMIT 1'))) { $okT = (($q->fetch_row()[0] ?? '') === 'ğüşıöç'); }
        $m->query('DROP TABLE IF EXISTS `_m2_on_test`');
        $add('Site veritabanı yazma izni', $w ? 'ok' : 'bad', $w ? 'Tablo oluşturma/yazma/silme izni tamam' . ($okT ? ' · Türkçe karakter testi (ğüşıöç) geçti' : '') . $notH . ' (' . $m->server_info . ')' : 'Bağlanıldı ama yazma izni yok: kullanıcıya veritabanında “Tüm yetkiler” verin.');
      }
      $m->close();
    }
    // Hosting disk alani
    $free = @disk_free_space(self::root() . '/writable');
    if ($yuklenecek > 0 && $free !== false) {
      $add('Hosting disk alanı', $free > $yuklenecek + 52428800 ? 'ok' : 'bad', number_format($free / 1048576, 0, ',', '.') . ' MB boş · yüklenecek ' . number_format($yuklenecek / 1048576, 0, ',', '.') . ' MB' . ($free > $yuklenecek + 52428800 ? '' : ' — yetersiz: hosting kotanızda yer açın'));
    }
    // VDS
    $v = self::vdsSistemBilgi($vdsIp, $sshPort, $sshPass);
    if (isset($v['HATA'])) { $add('VDS bağlantısı (SSH)', 'bad', $v['HATA']); return ['ok' => false, 'rows' => $rows, 'vds' => []]; }
    $add('VDS bağlantısı (SSH)', ($v['OS'] ?? '') === 'FreeBSD' ? 'ok' : 'bad', ($v['OS'] ?? '') === 'FreeBSD' ? 'SSH root girişi başarılı · FreeBSD ' . ($v['REL'] ?? '') . ' ' . ($v['ARCH'] ?? '') . ' · ' . ($v['CPU'] ?? '?') . ' çekirdek' : 'Sunucu FreeBSD değil (' . ($v['OS'] ?? '?') . ')');
    $ram = (int) ($v['RAM_MB'] ?? 0); $sw = (int) ($v['SWAP_MB'] ?? 0);
    $add('VDS bellek (RAM)', $ram >= 3500 ? 'ok' : ($ram >= 1900 ? 'warn' : 'bad'), number_format($ram, 0, ',', '.') . ' MB RAM + ' . number_format($sw, 0, ',', '.') . ' MB swap' . ($ram >= 3500 ? '' : ($ram >= 1900 ? ' — düşük: yalnız 1 kanal rahat çalışır, 4 GB önerilir' : ' — çok düşük: oyun çekirdekleri açılmayabilir (en az 2 GB)')));
    $disk = min((int) ($v['DISK_ROOT_MB'] ?? 0), (int) ($v['DISK_USR_MB'] ?? 0) ?: PHP_INT_MAX);
    $gerek = $mod === 'bagla' ? 300 : 2500;
    $add('VDS disk alanı', $disk >= $gerek ? 'ok' : 'bad', number_format($disk, 0, ',', '.') . ' MB boş' . ($disk >= $gerek ? '' : ' — en az ' . $gerek . ' MB gerekli'));
    if ($mod !== 'bagla') { $add('VDS internet erişimi', ($v['NET'] ?? '') === 'var' ? 'ok' : 'warn', ($v['NET'] ?? '') === 'var' ? 'Paket deposuna (pkg) erişim var' : 'pkg.freebsd.org’a erişilemedi: Python/MariaDB kurulamayabilir'); }
    $din = array_filter(array_map('intval', preg_split('/\s+/', (string) ($v['DINLENEN'] ?? ''))));
    if ($mod === 'bagla') {
      $add('Kurulu oyun', !empty($v['OYUN']) ? 'ok' : 'warn', !empty($v['OYUN']) ? 'Oyun bulundu: ' . $v['OYUN'] . ' (tam keşif kurulum sırasında yapılır)' : 'Bilinen yollarda oyun yok; kurulum sırasında tüm disk taranacak');
      $add('MySQL', !empty($v['MYSQLV']) ? 'ok' : 'bad', !empty($v['MYSQLV']) ? $v['MYSQLV'] : 'MySQL/MariaDB istemcisi bulunamadı');
    } else {
      $mesgul = array_values(array_intersect($din, [11002, 12002, 13099, 15000]));
      $add('VDS port durumu', $mesgul ? 'warn' : 'ok', $mesgul ? 'Şu oyun portları şu an kullanımda: ' . implode(', ', $mesgul) . ' — mevcut oyun yedeğe alınıp durdurulacak' : 'Oyun portları boş');
    }
    // Hosting -> VDS portlari (panel kontrol + MySQL)
    $p3306 = self::tcpOpen($vdsIp, 3306, 3);
    $add('Panel kontrol portu', 'ok', self::tcpOpen($vdsIp, 8080, 3) ? '8080 hosting’ten erişilebilir' : '8080 şu an kapalı/boş: kurulumda açılacak; açılamazsa 8443/8888/2083/2087/9090 denenir, hiçbiri olmazsa otomatik SSH yedek tüneli kullanılır');
    $add('Oyun veritabanı portu (3306)', $p3306 ? 'ok' : 'warn', $p3306 ? 'Hosting’ten erişilebilir' : 'Şu an erişilemiyor (MySQL henüz kurulu/açık değil olabilir); kurulum sonunda yeniden denenir');
    return ['ok' => !$bad, 'rows' => $rows, 'vds' => $v];
  }

  // ------------------------------------------------------------------ Coklu arsiv yukleme (game / mysql / source / paket)

  const ARSIV_TURLERI = ['paket', 'game', 'mysql', 'source'];

  private static function arsivTur(string $t): string { return in_array($t, self::ARSIV_TURLERI, true) ? $t : 'paket'; }

  public static function arsivParcaYolu(string $tur): string
  {
    $tur = self::arsivTur($tur);
    return $tur === 'paket' ? self::parcaYolu() : self::dir('paket') . '/' . $tur . '.part';
  }

  /** Yuklenen dosyanin uzantisi (tar.gz | tgz | tar | zip | sql | sql.gz) */
  public static function arsivUzanti(string $ad): string
  {
    $ad = strtolower($ad);
    foreach (['.tar.gz', '.sql.gz', '.tgz', '.tar.bz2', '.tbz', '.tar.xz', '.txz', '.tar', '.zip', '.sql'] as $u) { if (substr($ad, -strlen($u)) === $u) { return ltrim($u, '.'); } }
    return '';
  }

  /** @return array{path:string,size:int,ad:string,uzanti:string}|null */
  public static function arsivBul(string $tur): ?array
  {
    $tur = self::arsivTur($tur);
    if ($tur === 'paket') { $p = self::paketBul(); return $p ? ['path' => $p['path'], 'size' => $p['size'], 'ad' => self::PAKET_ADI, 'uzanti' => 'tar.gz'] : null; }
    $meta = self::dir('paket') . '/' . $tur . '.json';
    if (!is_file($meta)) { return null; }
    $j = json_decode((string) file_get_contents($meta), true);
    if (!is_array($j) || empty($j['path']) || !is_file($j['path'])) { return null; }
    return ['path' => $j['path'], 'size' => (int) filesize($j['path']), 'ad' => (string) $j['ad'], 'uzanti' => (string) $j['uzanti']];
  }

  public static function arsivParcaYaz(string $tur, string $tmp, int $offset): array
  {
    if (self::arsivTur($tur) === 'paket') { return self::parcaYaz($tmp, $offset); }
    $part = self::arsivParcaYolu($tur);
    clearstatcache(true, $part);
    $cur = is_file($part) ? (int) filesize($part) : 0;
    if ($offset === 0 && $cur > 0) { @unlink($part); $cur = 0; }
    if ($offset !== $cur) { return ['ok' => false, 'beklenen' => $cur, 'msg' => 'Parça sırası uyuşmadı']; }
    $in = @fopen($tmp, 'rb'); $out = @fopen($part, 'ab');
    if (!$in || !$out) { return ['ok' => false, 'msg' => 'Parça yazılamadı: writable/wizard/paket klasörü yazılabilir olmalı']; }
    $n = stream_copy_to_stream($in, $out); fclose($in); fclose($out);
    if ($n === false || $n !== filesize($tmp)) { return ['ok' => false, 'msg' => 'Parça eksik yazıldı: hosting diskinde yeterli yer yok']; }
    clearstatcache(true, $part);
    return ['ok' => true, 'boyut' => (int) filesize($part)];
  }

  public static function arsivBitir(string $tur, int $toplam, string $ad): array
  {
    $tur = self::arsivTur($tur);
    if ($tur === 'paket') { return self::parcaBitir($toplam); }
    $uz = self::arsivUzanti($ad);
    if ($uz === '') { return ['ok' => false, 'msg' => 'Desteklenmeyen dosya türü: .tar.gz, .tgz, .tar, .zip' . ($tur === 'mysql' ? ', .sql veya .sql.gz' : '') . ' olmalı']; }
    if ($tur !== 'mysql' && in_array($uz, ['sql', 'sql.gz'], true)) { return ['ok' => false, 'msg' => ucfirst($tur) . ' için .sql dosyası seçilemez (arşiv olmalı)']; }
    $part = self::arsivParcaYolu($tur);
    clearstatcache(true, $part);
    if (!is_file($part)) { return ['ok' => false, 'msg' => 'Yüklenen parça bulunamadı']; }
    if ($toplam > 0 && filesize($part) !== $toplam) { return ['ok' => false, 'msg' => 'Yükleme eksik (' . filesize($part) . ' / ' . $toplam . ' bayt); yeniden başlatırsanız kaldığı yerden devam eder.']; }
    $h = @fopen($part, 'rb'); $bas = $h ? (string) fread($h, 4) : ''; if ($h) { fclose($h); }
    $gz = substr($bas, 0, 2) === "\x1f\x8b"; $zip = $bas === "PK\x03\x04";
    if (in_array($uz, ['tar.gz', 'tgz', 'sql.gz'], true) && !$gz) { @unlink($part); return ['ok' => false, 'msg' => 'Dosya adı .gz ama içerik gzip değil (bozuk/eksik dosya)']; }
    if ($uz === 'zip' && !$zip) { @unlink($part); return ['ok' => false, 'msg' => 'Dosya adı .zip ama içerik ZIP değil']; }
    $son = self::dir('paket') . '/' . $tur . '.' . $uz;
    foreach (glob(self::dir('paket') . '/' . $tur . '.*') ?: [] as $eski) { if ($eski !== $part && !preg_match('/\.json$/', $eski)) { @unlink($eski); } }
    if (!@rename($part, $son)) { return ['ok' => false, 'msg' => 'Arşiv son konumuna taşınamadı']; }
    file_put_contents(self::dir('paket') . '/' . $tur . '.json', json_encode(['path' => $son, 'ad' => basename($ad), 'uzanti' => $uz, 'zaman' => time()], JSON_UNESCAPED_UNICODE));
    return ['ok' => true, 'size' => (int) filesize($son), 'uzanti' => $uz];
  }

  /** Herhangi bir dosyayi VDS'e parca parca (kaldigi yerden) gonderir. */
  public static function vdsDosyaGonder(string $host, int $port, string $pass, string $local, string $remote, int $maxBytes = 16777216): array
  {
    $f = function ($m) { return ['ok' => false, 'msg' => $m, 'gonderilen' => 0, 'toplam' => 0, 'bitti' => false]; };
    $total = is_file($local) ? (int) filesize($local) : 0;
    if ($total < 1) { return $f('Dosya hosting’te bulunamadı: ' . basename($local)); }
    $err = null; $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return $f((string) $err); }
    try {
      $d = dirname($remote);
      if (!$sf->is_dir($d)) { $sf->mkdir($d, 0700, true); }
      $have = $sf->size($remote); $have = $have === false ? 0 : (int) $have;
      if ($have > $total) { $sf->delete($remote); $have = 0; }
      $fh = fopen($local, 'rb'); fseek($fh, $have);
      $sent = 0; $t0 = time();
      while ($have < $total && $sent < $maxBytes && time() - $t0 < 20) {
        $buf = fread($fh, 2097152);
        if ($buf === '' || $buf === false) { break; }
        if (!$sf->put($remote, $buf, \phpseclib\Net\SFTP::SOURCE_STRING, $have)) { fclose($fh); return $f('VDS’e yazılamadı (disk dolu ya da SFTP kapalı olabilir)'); }
        $have += strlen($buf); $sent += strlen($buf);
      }
      fclose($fh);
      $now = $sf->size($remote); $now = $now === false ? 0 : (int) $now;
      $sf->disconnect();
      return ['ok' => true, 'msg' => '', 'gonderilen' => $now, 'toplam' => $total, 'bitti' => $now >= $total];
    } catch (\Throwable $e) { return $f('VDS aktarım hatası: ' . substr($e->getMessage(), 0, 120)); }
  }

  /** baslangic_freebsd/ dosyalarini (kontrol API, kesif, kurulum betikleri) VDS'teki hedef klasore SFTP ile yukler. */
  public static function vdsKontrolDosyalari(string $host, int $port, string $pass, string $hedef): array
  {
    $src = self::root() . '/baslangic_freebsd';
    $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ['ok' => false, 'msg' => (string) $err, 'adet' => 0]; }
    $n = 0;
    try {
      if (!$sf->is_dir($hedef)) { $sf->mkdir($hedef, 0700, true); }
      foreach (new DirectoryIterator($src) as $fi) {
        if (!$fi->isFile() || preg_match('/\.(bak|pyc|pyo)|\.bak_|^\.|\.ps1$/i', $fi->getFilename())) { continue; }
        $icerik = (string) file_get_contents($fi->getPathname());
        if (preg_match('/\.(sh|py|rc|quest)$/', $fi->getFilename())) { $icerik = str_replace("\r\n", "\n", $icerik); }
        if ($sf->put($hedef . '/' . $fi->getFilename(), $icerik)) { $n++; }
      }
      foreach (['panel_drop_sync.py', 'sql_drop_to_txt.py'] as $ek) {
        $p = $src . '/panel_sync/' . $ek;
        if (is_file($p) && $sf->put($hedef . '/' . $ek, str_replace("\r\n", "\n", (string) file_get_contents($p)))) { $n++; }
      }
      $sf->disconnect();
    } catch (\Throwable $e) { return ['ok' => false, 'msg' => 'SFTP hatası: ' . substr($e->getMessage(), 0, 120), 'adet' => $n]; }
    return ['ok' => $n > 5, 'msg' => $n > 5 ? '' : 'Kontrol dosyaları VDS’e yüklenemedi', 'adet' => $n];
  }

  /** Kart 2: game / mysql / source arsivleriyle kur_vds.sh'i arka planda baslatir. $uzak: ['game'=>'/root/...', 'mysql'=>..., 'source'=>...] */
  public static function vdsArsivKurBaslat(string $host, int $port, string $pass, string $ip, string $panelIp, array $uzak, bool $derle): array
  {
    if (!filter_var($ip, FILTER_VALIDATE_IP)) { return ['ok' => false, 'msg' => 'Otomatik kurulum için VDS adresi bir IP adresi olmalı']; }
    if (empty($uzak['game'])) { return ['ok' => false, 'msg' => 'Game arşivi VDS’e aktarılmamış']; }
    $d = self::VDS_DIZIN;
    $k = self::vdsKontrolDosyalari($host, $port, $pass, $d . '/control');
    if (!$k['ok']) { return ['ok' => false, 'msg' => $k['msg']]; }
    $kopya = "cp $d/control/kur_vds.sh $d/kur_vds.sh; for f in kur_drop_sync.sh panel_drop_sync.py sql_drop_to_txt.py panel_drop_sync.rc; do [ -f $d/control/\$f ] && cp $d/control/\$f $d/\$f; done\n";
    $arg = ' --game ' . escapeshellarg($uzak['game']);
    if (!empty($uzak['mysql'])) { $arg .= ' --mysql ' . escapeshellarg($uzak['mysql']); }
    if (!empty($uzak['source'])) { $arg .= ' --source ' . escapeshellarg($uzak['source']); }
    if ($derle) { $arg .= ' --derle'; }
    $cmd = "D=$d\n" . $kopya . "rm -f \$D/bitti.txt \$D/sonuc.txt\n"
         . "nohup sh \$D/kur_vds.sh" . $arg . ' --ip ' . escapeshellarg($ip) . (filter_var($panelIp, FILTER_VALIDATE_IP) ? ' --panel-ip ' . escapeshellarg($panelIp) : '') . " --durum \$D > \$D/nohup.out 2>&1 < /dev/null &\n"
         . "sleep 3\ncat \$D/durum.txt 2>/dev/null\necho M2_BASLADI\n";
    $r = self::vdsSh($host, $port, $pass, $cmd, 40);
    if (!$r['ok']) { return ['ok' => false, 'msg' => $r['msg']]; }
    return strpos($r['out'], 'M2_BASLADI') !== false ? ['ok' => true, 'msg' => 'VDS arşiv kurulumu arka planda başlatıldı'] : ['ok' => false, 'msg' => 'VDS kurulumu başlatılamadı: ' . substr(trim($r['out']), -160)];
  }

  // ------------------------------------------------------------------ Uzak files kesfi / yedek / rollback / sifre esitleme (files_kesif.py)

  /** VDS'te files_kesif.py komutunu calistirir (dosya yoksa yukler; python3 yoksa kurar). @return array JSON sonucu */
  public static function vdsKesifKomut(string $host, int $port, string $pass, string $args, int $timeout = 120): array
  {
    $src = self::root() . '/baslangic_freebsd/files_kesif.py';
    if (!is_file($src)) { return ['ok' => false, 'hata' => 'baslangic_freebsd/files_kesif.py pakette yok']; }
    $sf = self::sftpAc($host, $port, $pass, $err);
    if (!$sf) { return ['ok' => false, 'hata' => (string) $err]; }
    try { $sf->put('/root/.m2_files_kesif.py', str_replace("\r\n", "\n", (string) file_get_contents($src))); $sf->disconnect(); }
    catch (\Throwable $e) { return ['ok' => false, 'hata' => 'files_kesif.py yüklenemedi: ' . substr($e->getMessage(), 0, 100)]; }
    $sh = "PY=\$(command -v python3 || ls /usr/local/bin/python3.[0-9]* 2>/dev/null | grep -v config | tail -n 1)\n"
        . "if [ -z \"\$PY\" ]; then env ASSUME_ALWAYS_YES=yes pkg install -y python3 >/dev/null 2>&1; PY=\$(command -v python3 || ls /usr/local/bin/python3.[0-9]* 2>/dev/null | grep -v config | tail -n 1); fi\n"
        . "[ -n \"\$PY\" ] || { echo 'HATA=python3 bulunamadi ve kurulamadi'; exit 1; }\n"
        . "echo M2_JSON_BAS\n\"\$PY\" /root/.m2_files_kesif.py " . $args . "\necho M2_JSON_SON\n";
    $r = self::vdsSh($host, $port, $pass, $sh, $timeout);
    if (preg_match('/HATA=(.+)/', $r['out'], $m)) { return ['ok' => false, 'hata' => trim($m[1])]; }
    if (!$r['ok'] && strpos($r['out'], 'M2_JSON_BAS') === false) { return ['ok' => false, 'hata' => $r['msg']]; }
    $a = strpos($r['out'], 'M2_JSON_BAS'); $b = strpos($r['out'], 'M2_JSON_SON');
    $j = ($a !== false && $b !== false) ? json_decode(trim(substr($r['out'], $a + 11, $b - $a - 11)), true) : null;
    return is_array($j) ? $j : ['ok' => false, 'hata' => 'Keşif çıktısı okunamadı: ' . substr(trim($r['out']), -200)];
  }

  public static function vdsKesif(string $host, int $port, string $pass): array { return self::vdsKesifKomut($host, $port, $pass, 'kesif', 120); }

  public static function vdsYedekAl(string $host, int $port, string $pass, string $neden, bool $db = true): array
  {
    return self::vdsKesifKomut($host, $port, $pass, 'yedek --neden ' . escapeshellarg(preg_replace('/[^A-Za-z0-9_]/', '', $neden) ?: 'panel') . ' --db ' . ($db ? '1' : '0'), 1800);
  }

  public static function vdsGeriDon(string $host, int $port, string $pass, string $id, bool $db = false): array
  {
    if (!preg_match('/^\d{8}_\d{6}_[A-Za-z0-9_]+$/', $id)) { return ['ok' => false, 'hata' => 'Geçersiz yedek kimliği']; }
    return self::vdsKesifKomut($host, $port, $pass, 'geri-don ' . $id . ' --db ' . ($db ? '1' : '0'), 3600);
  }

  /** Oyun MySQL sifresini tum CONFIG + db/conf.txt + GRANT (localhost, %, hosting IP) ile esitler. */
  public static function vdsSifreEsitle(string $host, int $port, string $pass, string $user, string $yeni, string $hostingIp): array
  {
    $a = 'sifre-esitle --pass ' . escapeshellarg($yeni) . ($user !== '' ? ' --user ' . escapeshellarg($user) : '')
       . (filter_var($hostingIp, FILTER_VALIDATE_IP) ? ' --hosting-ip ' . escapeshellarg($hostingIp) : '') . ' --kurtarma';
    return self::vdsKesifKomut($host, $port, $pass, $a, 300);
  }

  // ------------------------------------------------------------------ Akilli port / SSH yedek tuneli (Kontrol API)

  const API_PORT_ADAYLARI = [8080, 8443, 8888, 2083, 2087, 9090];

  /**
   * Kontrol API icin hosting'ten ERISILEBILEN portu bulur: 8080, sonra 8443/8888/2083/2087/9090 (terminal portu haric).
   * Bulunan portu control.conf'a yazip servisi yeniden baslatir. Hicbiri acik degilse SSH yedek tuneli kurar.
   * @return array{ok:bool,port:int,mod:string,msg:string}
   */
  public static function vdsApiPortBul(string $host, int $sshPort, string $pass, string $gameDir, int $termPort = 19502): array
  {
    if (self::tcpOpen($host, 8080, 4)) { return ['ok' => true, 'port' => 8080, 'mod' => 'tcp', 'msg' => '8080 hosting’ten erişilebilir']; }
    $lib = self::vdsPortLibAc();
    if (!preg_match('#^/[A-Za-z0-9_./\-]{1,100}$#', $gameDir)) { $gameDir = '/usr/game'; }
    $aday = array_values(array_diff(self::API_PORT_ADAYLARI, [8080, $termPort]));
    if ($lib !== '') {
      $sh = $lib . "M2LOG=echo\nfor p in " . implode(' ', $aday) . "; do if m2_probe_basla \$p; then echo PROBE=\$p; fi; done\nm2_fw_ac " . implode(' ', $aday) . " >/dev/null 2>&1\n";
      $a = self::vdsSh($host, $sshPort, $pass, $sh, 60);
      preg_match_all('/^PROBE=(\d+)/m', (string) $a['out'], $mm);
      $probe = array_map('intval', $mm[1] ?? []);
      $acik = $probe ? self::tcpOpenMany($host, $probe, 4) : [];
      self::vdsSh($host, $sshPort, $pass, $lib . "for p in " . implode(' ', $aday) . "; do m2_probe_durdur \$p; done\n", 30);
      foreach ($aday as $p) {
        if (!in_array($p, $acik, true)) { continue; }
        $cf = escapeshellarg(rtrim($gameDir, '/') . '/panel_control/control.conf');
        $r = self::vdsSh($host, $sshPort, $pass, "CF=$cf\n[ -f \"\$CF\" ] && { sed -i '' -e 's/^PORT=.*/PORT=$p/' \"\$CF\"; grep -q '^PORT=' \"\$CF\" || echo PORT=$p >> \"\$CF\"; }\nservice m2control restart >/dev/null 2>&1\nsleep 4\nsockstat -4l | grep -q \":$p \" && echo API_PORT_OK\n", 60);
        if (strpos((string) $r['out'], 'API_PORT_OK') !== false && self::tcpOpen($host, $p, 5)) {
          return ['ok' => true, 'port' => $p, 'mod' => 'tcp', 'msg' => '8080 kapalı olduğu için Kontrol API otomatik ' . $p . ' portuna taşındı'];
        }
      }
    }
    $t = self::sshTunelKur($host, $sshPort, $pass, $gameDir);
    return $t['ok'] ? ['ok' => true, 'port' => 0, 'mod' => 'ssh', 'msg' => 'Hiçbir alternatif port dışarıdan açık değil: Kontrol API güvenli SSH yedek tüneli moduna alındı']
                    : ['ok' => false, 'port' => 0, 'mod' => '', 'msg' => 'Kontrol API portu (8080, 8443, 8888, 2083, 2087, 9090) dışarıdan kapalı ve SSH tüneli kurulamadı: ' . $t['msg']];
  }

  /** kur_vds.sh icindeki ham MySQL (5.5/5.6) -> .sql dokumu kurtarma kutuphanesini okur; SSH betiklerine eklenir. */
  private static function hamMysqlLib(): string
  {
    $f = self::root() . '/baslangic_freebsd/kur_vds.sh';
    $s = is_file($f) ? str_replace("", '', (string) file_get_contents($f)) : '';
    $a = strpos($s, '# ---- M2 HAM MYSQL KURTARMA KUTUPHANESI BASLA');
    $b = strpos($s, '# ---- M2 HAM MYSQL KURTARMA KUTUPHANESI BITIS ----');
    return ($a !== false && $b !== false && $b > $a) ? substr($s, $a, $b - $a) . "
" : "ham_kopya_al() { return 1; }
ham_dokum_kurtar() { return 1; }
";
  }

  private static function vdsPortLibAc(): string
  {
    $f = self::root() . '/baslangic_freebsd/kur_vds.sh';
    $s = is_file($f) ? str_replace("\r", '', (string) file_get_contents($f)) : '';
    $a = strpos($s, '# ---- 19502 terminal servisi'); $b = strpos($s, '# ---- /guvenlik duvari ve port kutuphanesi ----');
    return ($a !== false && $b !== false && $b > $a) ? substr($s, $a, $b - $a) . "\n" : '';
  }

  public static function tunelAnahtarYolu(): string { return self::dir() . '/ssh_tunel_anahtari'; }

  /**
   * SSH yedek tuneli: panel icin bir anahtar cifti uretir; acik anahtar VDS'te root authorized_keys'e YALNIZ yerel Kontrol API'ye
   * istek aktaran zorunlu komutla (files_kesif.py relay) eklenir: kabuk, port yonlendirme ve pty kapalidir.
   */
  public static function sshTunelKur(string $host, int $sshPort, string $pass, string $gameDir): array
  {
    if (!self::phpseclibLoad() || !class_exists('\\phpseclib\\Crypt\\RSA')) { return ['ok' => false, 'msg' => 'Gömülü SSH anahtar üretici kullanılamıyor']; }
    $rsa = new \phpseclib\Crypt\RSA();
    $rsa->setPublicKeyFormat(\phpseclib\Crypt\RSA::PUBLIC_FORMAT_OPENSSH);
    $k = $rsa->createKey(3072);
    if (empty($k['privatekey']) || empty($k['publickey'])) { return ['ok' => false, 'msg' => 'Anahtar üretilemedi']; }
    $pub = trim(preg_replace('/\s+\S*$/', '', trim($k['publickey']))) . ' mekan2-panel-tunel';
    $ctl = rtrim($gameDir, '/') . '/panel_control/files_kesif.py';
    $satir = 'command="/bin/sh -c \'PY=$(command -v python3 || ls /usr/local/bin/python3.[0-9]* | head -n 1); exec $PY ' . $ctl . ' relay\'",no-port-forwarding,no-X11-forwarding,no-agent-forwarding,no-pty ' . $pub;
    $sh = "mkdir -p /root/.ssh && chmod 700 /root/.ssh\ntouch /root/.ssh/authorized_keys && chmod 600 /root/.ssh/authorized_keys\n"
        . "grep -v 'mekan2-panel-tunel' /root/.ssh/authorized_keys > /root/.ssh/ak.m2 ; cat /root/.ssh/ak.m2 > /root/.ssh/authorized_keys ; rm -f /root/.ssh/ak.m2\n"
        . "cat >> /root/.ssh/authorized_keys <<'M2_AK'\n" . $satir . "\nM2_AK\n"
        . "grep -q '^PubkeyAuthentication no' /etc/ssh/sshd_config && { sed -i '' -e 's/^PubkeyAuthentication no/PubkeyAuthentication yes/' /etc/ssh/sshd_config; service sshd reload >/dev/null 2>&1; }\n"
        . "[ -f " . escapeshellarg($ctl) . " ] && echo TUNEL_OK || echo 'HATA=files_kesif.py yok'\n";
    $r = self::vdsSh($host, $sshPort, $pass, $sh, 40);
    if (strpos((string) $r['out'], 'TUNEL_OK') === false) { return ['ok' => false, 'msg' => trim((string) ($r['msg'] ?: $r['out']))]; }
    file_put_contents(self::tunelAnahtarYolu(), $k['privatekey'], LOCK_EX);
    @chmod(self::tunelAnahtarYolu(), 0600);
    $t = self::sshTunelIstek($host, $sshPort, 'GET', '/status', null, 30);
    return !empty($t['ok']) || isset($t['services']) ? ['ok' => true, 'msg' => 'SSH tüneli çalışıyor'] : ['ok' => false, 'msg' => 'Tünel kuruldu ama API yanıt vermedi: ' . ($t['error'] ?? '')];
  }

  /** SSH yedek tuneli uzerinden Kontrol API istegi (ControlApi bu yolu API_MODE=ssh iken kullanir). */
  public static function sshTunelIstek(string $host, int $sshPort, string $method, string $pathQuery, ?string $body, int $timeout = 30): array
  {
    $kf = self::tunelAnahtarYolu();
    if (!is_file($kf) || !self::phpseclibLoad()) { return ['ok' => false, 'unreachable' => true, 'error' => 'SSH tünel anahtarı yok']; }
    if (!preg_match('#^/[A-Za-z0-9_/\-]*(\?[A-Za-z0-9_=&%.,:+\-]*)?$#', $pathQuery)) { return ['ok' => false, 'error' => 'Geçersiz istek yolu']; }
    try {
      $key = new \phpseclib\Crypt\RSA();
      if (!$key->loadKey((string) file_get_contents($kf))) { return ['ok' => false, 'error' => 'Tünel anahtarı okunamadı']; }
      $ssh = new \phpseclib\Net\SSH2($host, $sshPort ?: 22, 10);
      if (!@$ssh->login('root', $key)) { return ['ok' => false, 'unreachable' => true, 'error' => 'SSH tüneli reddedildi (anahtar VDS’te kayıtlı değil)']; }
      $ssh->setTimeout($timeout);
      $cmd = strtoupper($method) === 'POST' ? 'POST ' . $pathQuery . ' ' . base64_encode($body ?? '') : 'GET ' . $pathQuery;
      $out = (string) $ssh->exec($cmd);
      $ssh->disconnect();
      $j = json_decode(trim($out), true);
      return is_array($j) ? $j : ['ok' => false, 'error' => 'Tünel yanıtı okunamadı'];
    } catch (\Throwable $e) { return ['ok' => false, 'unreachable' => true, 'error' => 'SSH tünel hatası: ' . substr($e->getMessage(), 0, 100)]; }
  }

  // ------------------------------------------------------------------ Kaldigi yerden devam (tarayici kapansa da)

  public static function durumYolu(): string { return self::dir() . '/kurulum_durum.json'; }

  /** Gizli alanlar (sifreler) yalniz tarayicidaki cerezdeki anahtarla acilabilen AES-256 ile saklanir. */
  public static function durumKaydet(array $acik, array $gizli, string $anahtarHex): bool
  {
    if (!preg_match('/^[0-9a-f]{64}$/', $anahtarHex)) { return false; }
    $iv = random_bytes(16);
    $sifreli = openssl_encrypt(json_encode($gizli), 'aes-256-cbc', hex2bin($anahtarHex), OPENSSL_RAW_DATA, $iv);
    $mac = hash_hmac('sha256', $iv . $sifreli, hex2bin($anahtarHex));
    $acik['gizli'] = base64_encode($iv . $sifreli); $acik['mac'] = $mac; $acik['guncel'] = time();
    return file_put_contents(self::durumYolu(), json_encode($acik, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
  }

  /** @return array{acik:array,gizli:array}|null */
  public static function durumOku(string $anahtarHex): ?array
  {
    $f = self::durumYolu();
    if (!is_file($f) || !preg_match('/^[0-9a-f]{64}$/', $anahtarHex)) { return null; }
    $j = json_decode((string) file_get_contents($f), true);
    if (!is_array($j) || empty($j['gizli']) || time() - (int) ($j['guncel'] ?? 0) > 172800) { return null; }
    $ham = base64_decode((string) $j['gizli']);
    if (!hash_equals((string) $j['mac'], hash_hmac('sha256', $ham, hex2bin($anahtarHex)))) { return null; }
    $g = json_decode((string) openssl_decrypt(substr($ham, 16), 'aes-256-cbc', hex2bin($anahtarHex), OPENSSL_RAW_DATA, substr($ham, 0, 16)), true);
    unset($j['gizli'], $j['mac']);
    return ['acik' => $j, 'gizli' => is_array($g) ? $g : []];
  }

  /** Mevcut durum dosyasinin yalniz acik kismini gunceller (adim ilerlemesi). */
  public static function durumAdim(string $adim, array $ek = []): void
  {
    $f = self::durumYolu();
    if (!is_file($f)) { return; }
    $j = json_decode((string) file_get_contents($f), true);
    if (!is_array($j)) { return; }
    $j['tamam'] = array_values(array_unique(array_merge((array) ($j['tamam'] ?? []), [$adim])));
    foreach ($ek as $k => $v) { $j[$k] = $v; }
    $j['guncel'] = time();
    @file_put_contents($f, json_encode($j, JSON_UNESCAPED_UNICODE), LOCK_EX);
  }

  // ------------------------------------------------------------------ %100: temizlik + guvenlik kalkani

  /** writable/ icin .htaccess guvenlik kalkani (Apache 2.2 ve 2.4 uyumlu). */
  public static function writableKalkan(): bool
  {
    $h = self::root() . '/writable/.htaccess';
    $icerik = "# Guvenlik kalkani: writable/ klasoru disaridan HIC okunamaz (ayarlar, sifreler, yedekler)\n"
            . "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order deny,allow\n  Deny from all\n</IfModule>\n"
            . "Options -Indexes\n<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n<IfModule mod_php7.c>\n  php_flag engine off\n</IfModule>\n";
    return @file_put_contents($h, $icerik, LOCK_EX) !== false;
  }

  /** Kurulum %100 bitince: arsiv/parca artiklari, durum dosyasi ve gecici dosyalar silinir. @return string[] */
  public static function kurulumTemizle(): array
  {
    $log = []; $n = 0; $boy = 0;
    foreach (glob(self::dir('paket') . '/*') ?: [] as $f) {
      if (is_file($f) && !preg_match('/token\.json$|baslangic_.*\.zip$|bilgiler_.*\.txt$/', $f)) { $boy += (int) @filesize($f); if (@unlink($f)) { $n++; } }
    }
    foreach ([self::root() . '/' . self::PAKET_ADI, self::durumYolu()] as $f) { if (is_file($f)) { $boy += (int) @filesize($f); if (@unlink($f)) { $n++; } } }
    $log[] = $n . ' geçici kurulum dosyası silindi (' . number_format($boy / 1048576, 1, ',', '.') . ' MB yer açıldı)';
    $log[] = self::writableKalkan() ? 'writable/.htaccess güvenlik kalkanı yazıldı' : 'UYARI: writable/.htaccess yazılamadı';
    return $log;
  }

  // ------------------------------------------------------------------ Baslangic Karti: hazir client baglanti paketi ve bilgi dosyasi

  /** Oyun istemcisinin kullandigi serverinfo.py bicimi (SERVER_IP / CH_n / AUTH sabitleri). */
  public static function serverinfoIstemci(string $ip, array $kanallar, int $auth, string $ad = 'Sunucu'): string
  {
    $ip = preg_replace('/[^0-9A-Za-z.\-]/', '', $ip);
    $ad = preg_replace('/[^A-Za-z0-9 _.\-]/', '', $ad) ?: 'Sunucu';
    $kanallar = array_values(array_filter(array_map('intval', $kanallar))) ?: [12002];
    $s = "SERVER_1\t= \"$ad\"\nSERVER_IP\t= \"$ip\"\n";
    foreach ($kanallar as $i => $p) { $s .= 'CH_' . ($i + 1) . "_NAME\t= \"CH" . ($i + 1) . "\"\n"; }
    foreach ($kanallar as $i => $p) { $s .= 'CH_' . ($i + 1) . "\t\t= $p\n"; }
    $s .= "AUTH \t\t= $auth\nMARKADDR\t= {$kanallar[0]}\n\n\nSTATE_NONE = \"...\"\n\nSTATE_DICT = {\n\t0 : \"....\",\n\t1 : \"NORM\",\n\t2 : \"BUSY\",\n\t3 : \"FULL\"\n}\n\nSERVER01_CHANNEL_DICT = {\n";
    foreach ($kanallar as $i => $p) { $n = $i + 1; $s .= "\t$n:{\"key\":" . (10 + $n) . ",\"name\":CH_{$n}_NAME,\"ip\":SERVER_IP,\"tcp_port\":CH_$n,\"udp_port\":CH_$n,\"state\":STATE_NONE,},\n"; }
    $s .= "\n}\n\nREGION_NAME_DICT = {\n\t0 : \"\",\n}\n\nREGION_AUTH_SERVER_DICT = {\n\t0 : {\n\t\t1 : { \"ip\":SERVER_IP, \"port\":AUTH, },\n\n\t}\n}\n\n"
        . "REGION_DICT = {\n\t0 : {\n\t\t1 : { \"name\" :SERVER_1, \"channel\" : SERVER01_CHANNEL_DICT, },\n\t},\n}\n\n"
        . "MARKADDR_DICT = {\n\t10 : { \"ip\" : SERVER_IP, \"tcp_port\" : MARKADDR, \"mark\" : \"10.tga\", \"symbol_path\" : \"10\", },\n}\n";
    return $s;
  }

  /** Hazir Oyun Baglanti Paketi (.zip): serverinfo.py + Otopack.exe + metin2torrent.config.xml + kisa talimat. */
  public static function baglantiPaketi(array $c, array $kanallar, int $auth): ?string
  {
    if (!class_exists('ZipArchive')) { return null; }
    $root = self::root();
    $ip = (string) $c['Metin2Host'];
    $site = rtrim((string) ($c['SiteUrl'] ?? ''), '/');
    $yama = preg_replace('#^https://#i', 'http://', $site) . '/otopack/';
    $yol = self::dir('paket') . '/baslangic_baglanti_paketi.zip';
    $z = new ZipArchive();
    if ($z->open($yol, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { return null; }
    $z->addFromString('root/serverinfo.py', self::serverinfoIstemci($ip, $kanallar, $auth, (string) ($c['SunucuAdi'] ?? 'Sunucu')));
    foreach (array_merge(['Otopack.exe'], array_map('basename', glob("$root/otopack/*.exe") ?: [])) as $exe) { if (is_file("$root/otopack/$exe")) { $z->addFile("$root/otopack/$exe", 'Otopack.exe'); break; } }
    $xml = is_file("$root/otopack/metin2torrent.config.xml") ? (string) file_get_contents("$root/otopack/metin2torrent.config.xml") : '';
    if ($xml === '') {
      $xml = '<torrent_config notice_ver="1" notice_url="' . $yama . 'kurallar/" notice_width="0" notice_height="500" port_range="6881~6891" foreground_speed="0" background_speed="10" run_path="OyunBaslat.exe">' . "\n\t<foreground_patch crcpatch_url=\"$yama\" crcversion=\"1.0.0.0\"/>\n</torrent_config>\n";
    } else {
      $xml = preg_replace('#(crcpatch_url|notice_url)="https?://[^"]*?/otopack/#i', '$1="' . $yama, $xml);
    }
    $z->addFromString('metin2torrent.config.xml', $xml);
    $z->addFromString('OKU_BENI.txt', (string) ($c['SunucuAdi'] ?? 'Sunucu') . " Hazir Oyun Baglanti Paketi (" . date('Y-m-d H:i') . ")\r\n\r\n"
      . "Sunucu IP: $ip\r\nKanal portlari: " . implode(', ', $kanallar) . "\r\nAuth portu: $auth\r\nOto yama (Auto Pack) adresi: $yama\r\n\r\n"
      . "1) root/serverinfo.py dosyasini istemcinizin root paketine koyun (pack/root icine) ve root paketini yeniden paketleyin.\r\n"
      . "2) Otopack.exe ve metin2torrent.config.xml dosyalarini istemci ana klasorune kopyalayin.\r\n"
      . "3) Oyuncular Otopack.exe ile girdiginde guncellemeler otomatik iner.\r\n");
    $z->close();
    return is_file($yol) ? $yol : null;
  }

  /** "Tum Bilgileri .txt Olarak Indir" icerigi (sifreler dahil; yalniz kurulumu yapan oturuma verilir). */
  public static function bilgilerTxt(array $c, array $k, string $adminU): string
  {
    $s = mb_strtoupper((string) ($c['SunucuAdi'] ?? 'Sunucu')) . " KURULUM BILGILERI - " . date('Y-m-d H:i') . "\r\n" . str_repeat('=', 60) . "\r\n"
       . "Panel adresi        : " . rtrim((string) $c['SiteUrl'], '/') . "/\r\nPanel yoneticisi    : $adminU\r\n\r\n"
       . "VDS IP              : {$c['Metin2Host']}\r\nOyun dizini         : " . ($c['GameDir'] ?? '') . "\r\n"
       . "Kanal portlari      : " . implode(', ', (array) ($k['kanal_portlari'] ?? $c['p2pChannel'] ?? [])) . "\r\nAuth portu          : " . ($k['auth_port'] ?? '') . "\r\n"
       . "Locale              : " . ($k['locale']['ad'] ?? '') . " (" . ($k['locale']['yol'] ?? '') . ")\r\nProto modu          : " . ($k['proto_modu'] ?? '') . "\r\n"
       . "MySQL               : " . ($k['mysql']['tur'] ?? '') . ' ' . ($k['mysql']['surum'] ?? '') . " · karakter kalkani: " . ($c['GameCharset'] ?? 'latin5') . "\r\n"
       . "Oyun MySQL kullanici: {$c['Metin2User']}\r\nOyun MySQL sifresi  : {$c['Metin2Password']}\r\n"
       . "Kontrol API         : " . (($c['ApiMod'] ?? '') === 'ssh' ? 'SSH yedek tuneli' : $c['Metin2Host'] . ':' . $c['SERVER_CONTROL_PORT']) . "\r\nKontrol API token   : {$c['SERVER_CONTROL_TOKEN']}\r\n"
       . "Site veritabani     : {$c['SqlUser']}@{$c['SqlHost']}/{$c['SqlTable']}\r\n"
       . "Oto yama adresi     : " . preg_replace('#^https://#i', 'http://', rtrim((string) $c['SiteUrl'], '/')) . "/otopack/\r\n"
       . (!empty($c['SrcDir']) ? "Kaynak kod          : {$c['SrcDir']} (game: {$c['SrcGameDir']}, db: {$c['SrcDbDir']})\r\n" : '')
       . "\r\nBu dosya sifre icerir: guvenli bir yerde saklayin, kimseyle paylasmayin.\r\n";
    return $s;
  }

  /** Kesif sonucunu panelin kullanacagi ozet dosyaya (writable/files_kesif.json) ve ayarlara yansitir. */
  public static function kesifKaydet(array $k): array
  {
    if (empty($k['ok'])) { return []; }
    @file_put_contents(self::root() . '/writable/files_kesif.json', json_encode($k, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
    $deg = [];
    $cs = (string) ($k['mysql']['panel_charset'] ?? '');
    if (in_array($cs, ['latin5', 'utf8', 'utf8mb4', 'latin1', 'euckr'], true)) { $deg['GameCharset'] = $cs; }
    if (!empty($k['hesap']['bakiye']) && preg_match('/^[A-Za-z0-9_]{1,32}$/', $k['hesap']['bakiye'])) { $deg['BakiyeSutunu'] = $k['hesap']['bakiye']; }
    if (!empty($k['hesap']['hwid']) && preg_match('/^[A-Za-z0-9_]{1,32}$/', $k['hesap']['hwid'])) { $deg['HwidSutunu'] = $k['hesap']['hwid']; }
    if (!empty($k['oyun_dizini'])) { $deg['GameDir'] = $k['oyun_dizini']; }
    if (!empty($k['kaynak_kod']['kok'])) { $deg['SrcDir'] = $k['kaynak_kod']['kok']; $deg['SrcGameDir'] = $k['kaynak_kod']['game_src']; $deg['SrcDbDir'] = $k['kaynak_kod']['db_src']; }
    if (!empty($k['kanal_portlari'])) { $deg['p2pChannel'] = array_map('strval', $k['kanal_portlari']); }
    return $deg;
  }
}
