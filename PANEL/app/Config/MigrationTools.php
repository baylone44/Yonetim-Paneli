<?php
/**
 * Tasima ve kurulum yardimcilari: baglanti testleri, SQL ice/disa aktarma, kilit/anahtar yonetimi.
 * CodeIgniter'dan bagimsiz (install.php de kullanir).
 */
class MigrationTools
{
  public static function root(): string
  {
    return dirname(__DIR__, 2);
  }

  public static function lockFile(): string { return self::root() . '/writable/install.lock'; }
  public static function keyFile(): string  { return self::root() . '/writable/install.key'; }

  public static function isLocked(): bool { return is_file(self::lockFile()); }

  public static function newKey(): string
  {
    $key = bin2hex(random_bytes(12));
    file_put_contents(self::keyFile(), $key, LOCK_EX);
    @chmod(self::keyFile(), 0640);
    return $key;
  }

  /** Kurulum ekranini kilitle ve anahtari sil */
  public static function lock(): void
  {
    file_put_contents(self::lockFile(), date('c') . "\n", LOCK_EX);
    @unlink(self::keyFile());
  }

  /** Admin panelinden kilidi ac; yeni kurulum anahtari uretir ve dondurur */
  public static function unlock(): string
  {
    @unlink(self::lockFile());
    return self::newKey();
  }

  // ------------------------------------------------------------------ Baglanti testleri

  /** @return array{ok:bool,msg:string} */
  public static function testMysql(string $host, int $port, string $user, string $pass, string $db = '', int $timeout = 5): array
  {
    if (!class_exists('mysqli')) {
      return ['ok' => false, 'msg' => 'PHP mysqli eklentisi yüklü değil'];
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init();
    $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, $timeout);
    if (!@$m->real_connect($host, $user, $pass, $db !== '' ? $db : null, $port)) {
      return ['ok' => false, 'msg' => 'Bağlanılamadı: ' . $m->connect_error];
    }
    $ver = $m->server_info;
    $m->close();
    return ['ok' => true, 'msg' => 'Bağlantı başarılı (MySQL ' . $ver . ')'];
  }

  /** FreeBSD kontrol API (/status) testi */
  public static function testControlApi(string $host, int $port, string $token): array
  {
    $fp = @fsockopen($host, $port, $errno, $errstr, 4);
    if (!$fp) {
      return ['ok' => false, 'msg' => "Kontrol API'ye ulaşılamadı ($host:$port) — $errstr"];
    }
    stream_set_timeout($fp, 8);
    fwrite($fp, "GET /status HTTP/1.0\r\nHost: {$host}\r\nX-Control-Token: {$token}\r\nConnection: close\r\n\r\n");
    $raw = '';
    while (!feof($fp)) {
      $c = fread($fp, 8192);
      if ($c === false || $c === '') { break; }
      $raw .= $c;
      if (strlen($raw) > 500000) { break; }
    }
    fclose($fp);
    $pos  = strpos($raw, "\r\n\r\n");
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) {
      return ['ok' => false, 'msg' => 'Port açık ama API geçerli yanıt vermedi'];
    }
    if (empty($json['ok']) && isset($json['error'])) {
      $e = (string) $json['error'];
      if (stripos($e, 'token') !== false || stripos($e, 'unauthor') !== false || stripos($e, 'yetki') !== false) {
        return ['ok' => false, 'msg' => 'API erişilebilir fakat token reddedildi'];
      }
      return ['ok' => false, 'msg' => 'API hatası: ' . $e];
    }
    return ['ok' => true, 'msg' => 'Kontrol API erişilebilir, token doğru'];
  }

  // ------------------------------------------------------------------ SQL ice aktarma

  /**
   * mysqldump / dump() ciktisi gibi "her ifade satir sonunda ;" bicimli dosyayi calistirir.
   * @return array{ok:bool,count:int,error:string}
   */
  public static function importFile(mysqli $m, string $file): array
  {
    $h = @fopen($file, 'rb');
    if (!$h) {
      return ['ok' => false, 'count' => 0, 'error' => 'SQL dosyası okunamadı: ' . basename($file)];
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    $buf = '';
    $n = 0;
    while (($line = fgets($h)) !== false) {
      $t = rtrim($line);
      if ($buf === '' && ($t === '' || strncmp($t, '--', 2) === 0 || strncmp($t, '#', 1) === 0)) {
        continue;
      }
      $buf .= $line;
      if (substr($t, -1) === ';') {
        $ok = $m->query($buf);
        if (!$ok && in_array($m->errno, [1071, 1115, 1273, 1366], true) && stripos($buf, 'utf8mb4') !== false) {
          // MySQL 5.5/5.6 (eski InnoDB): "key too long" / utf8mb4 yok -> utf8'e dus
          $ok = $m->query(str_ireplace(['utf8mb4_general_ci', 'utf8mb4_unicode_ci', 'utf8mb4'], ['utf8_general_ci', 'utf8_unicode_ci', 'utf8'], $buf));
        }
        if (!$ok) {
          $err = $m->error;
          fclose($h);
          return ['ok' => false, 'count' => $n, 'error' => $err . ' | ' . substr(trim($buf), 0, 120)];
        }
        $n++;
        $buf = '';
      }
    }
    fclose($h);
    return ['ok' => true, 'count' => $n, 'error' => ''];
  }

  // ------------------------------------------------------------------ Temiz kurulum semasi

  /**
   * Yeni kurulum icin TEMIZ sema uretir: butun tablolar "CREATE TABLE IF NOT EXISTS" (tek satir),
   * yalniz $dataTables icindeki tablolarin verisi "INSERT IGNORE" ile yazilir. Kullanici/log/sifre verisi tasinmaz.
   * Cikti, SistemDoktoru::panelTablolari() ve onar_tablo_olustur() ile uyumludur (her ifade satir basinda).
   * @param array $dataTables  veri de yazilacak tablolar
   * @param array $skipTables  hic yazilmayacak tablolar (desen: * jokeri)
   * @param array $settingsKeep settings tablosundan tasinacak setting_name degerleri
   * @return array{tables:int,rows:int}
   */
  public static function schemaDump(mysqli $m, string $outFile, array $dataTables, array $skipTables = [], array $settingsKeep = []): array
  {
    $out = fopen($outFile, 'wb');
    if (!$out) { throw new RuntimeException('Şema dosyası yazılamadı'); }
    $m->set_charset('utf8mb4');
    fwrite($out, "-- Panel veritabani temiz kurulum semasi " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $res = $m->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
    $tables = [];
    while ($r = $res->fetch_row()) { $tables[] = $r[0]; }
    $res->free();
    $nT = 0; $nR = 0;
    foreach ($tables as $t) {
      foreach ($skipTables as $pat) {
        if (fnmatch($pat, $t)) { continue 2; }
      }
      $q = '`' . str_replace('`', '``', $t) . '`';
      $row = $m->query('SHOW CREATE TABLE ' . $q)->fetch_row();
      $create = preg_replace('/\s*\n\s*/', ' ', $row[1]);
      $create = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $create);
      $create = preg_replace('/ AUTO_INCREMENT=\d+/', '', $create);
      fwrite($out, $create . ";\n");
      $nT++;
      if (!in_array($t, $dataTables, true)) { continue; }
      $sql = 'SELECT * FROM ' . $q;
      if ($t === 'settings') {
        $keep = array_map(function ($x) use ($m) { return "'" . $m->real_escape_string($x) . "'"; }, $settingsKeep);
        $sql .= $keep ? ' WHERE setting_name IN (' . implode(',', $keep) . ')' : ' WHERE 1=0';
      }
      $rs = $m->query($sql, MYSQLI_USE_RESULT);
      $cols = null; $batch = []; $len = 0;
      while ($r = $rs->fetch_assoc()) {
        if ($cols === null) {
          $cols = '(' . implode(',', array_map(function ($c) { return '`' . str_replace('`', '``', $c) . '`'; }, array_keys($r))) . ')';
        }
        $vals = [];
        foreach ($r as $v) { $vals[] = $v === null ? 'NULL' : "'" . $m->real_escape_string((string) $v) . "'"; }
        $batch[] = '(' . implode(',', $vals) . ')'; $len += strlen(end($batch)); $nR++;
        if (count($batch) >= 200 || $len > 200000) {
          fwrite($out, "INSERT IGNORE INTO $q $cols VALUES " . implode(',', $batch) . ";\n");
          $batch = []; $len = 0;
        }
      }
      $rs->free();
      if ($batch) { fwrite($out, "INSERT IGNORE INTO $q $cols VALUES " . implode(',', $batch) . ";\n"); }
    }
    fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($out);
    return ['tables' => $nT, 'rows' => $nR];
  }

  // ------------------------------------------------------------------ SQL disa aktarma

  /**
   * Saf PHP dokumu (mysqldump gerektirmez). Her INSERT tek satirdir; import ile uyumludur.
   * @param array $skipData  Verisi atlanacak tablolar (yalniz yapi)
   */
  public static function dumpDatabase(mysqli $m, string $outFile, array $skipData = []): int
  {
    $out = fopen($outFile, 'wb');
    if (!$out) { throw new RuntimeException('Dump dosyası yazılamadı'); }
    $m->set_charset('utf8mb4');
    fwrite($out, "-- Panel veritabani dokumu " . date('Y-m-d H:i:s') . "\n");
    fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $tables = [];
    $res = $m->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
    while ($r = $res->fetch_row()) { $tables[] = $r[0]; }
    $res->free();
    $total = 0;
    foreach ($tables as $t) {
      $q = '`' . str_replace('`', '``', $t) . '`';
      $row = $m->query('SHOW CREATE TABLE ' . $q)->fetch_row();
      $create = preg_replace('/\s*\n\s*/', ' ', $row[1]);
      fwrite($out, "DROP TABLE IF EXISTS $q;\n" . $create . ";\n");
      if (in_array($t, $skipData, true)) { continue; }
      $res = $m->query('SELECT * FROM ' . $q, MYSQLI_USE_RESULT);
      $cols = null; $batch = []; $len = 0;
      while ($r = $res->fetch_assoc()) {
        if ($cols === null) {
          $cols = '(' . implode(',', array_map(function ($c) { return '`' . str_replace('`', '``', $c) . '`'; }, array_keys($r))) . ')';
        }
        $vals = [];
        foreach ($r as $v) {
          $vals[] = $v === null ? 'NULL' : "'" . $m->real_escape_string((string) $v) . "'";
        }
        $one = '(' . implode(',', $vals) . ')';
        $batch[] = $one; $len += strlen($one); $total++;
        if (count($batch) >= 200 || $len > 200000) {
          fwrite($out, "INSERT INTO $q $cols VALUES " . implode(',', $batch) . ";\n");
          $batch = []; $len = 0;
        }
      }
      $res->free();
      if ($batch) {
        fwrite($out, "INSERT INTO $q $cols VALUES " . implode(',', $batch) . ";\n");
      }
    }
    fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($out);
    return $total;
  }
}
