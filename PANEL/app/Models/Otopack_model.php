<?php
namespace App\Models;

/**
 * Oto Yama (Otopack) modeli.
 * - Ayar + durum (state) dosyalari writable/otopack/ altinda tutulur (web'den erisilemez).
 * - Yayin dosyalari ve uretilen listeler "otopack" dizinine (ayarlanabilir) yazilir.
 */
class Otopack_model
{
  const ALLOWED_EXT = ['eix','epk','exe','dll','txt','cfg','ini','zip','lz','gz','dat','bin','xml','json','mix','flt','tga','dds','jpg','jpeg','png','bmp','pyc','py','msm','mse','mdatr','mdc','msa','gr2','wav','mp3','ogg','mp4','html','css','js','inf','sf','ttf'];

  public function dataDir()
  {
    $d = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'otopack';
    foreach ([$d, $d . DIRECTORY_SEPARATOR . 'history', $d . DIRECTORY_SEPARATOR . 'tmp'] as $x) {
      if (!is_dir($x)) {
        @mkdir($x, 0777, true);
      }
    }
    return $d;
  }

  public function defaults()
  {
    return [
      'dir' => 'otopack',
      'version' => '1.0.0',
      'maintenance' => false,
      'maintenance_msg' => 'Sunucumuz bakimdadir. Lutfen daha sonra tekrar deneyin.',
      'notes' => "Oto yama sistemi aktif.\nYeni surumler otomatik indirilir.",
      'links' => [
        ['key' => 'play', 'label' => 'Oyna', 'url' => ''],
        ['key' => 'register', 'label' => 'Kayit Ol', 'url' => ''],
        ['key' => 'discord', 'label' => 'Discord', 'url' => ''],
        ['key' => 'site', 'label' => 'Site', 'url' => ''],
      ],
      'count_downloads' => true,
      'keep_history' => 10,
      // Torrent/CRC patcher (Otopack.exe) uyumu
      'torrent' => true,
      'run_path' => 'Metin2Distribute.exe',
      'patcher_name' => 'Otopack.exe',
      'patcher_crc32' => 'aa827499',
      'public_url' => '',
      'notice_ver' => '1',
      'launcher_lock' => false,
      'site_name' => 'LOTUS',
      'site_name2' => 'METIN2',
      'hero_img' => '',
      'box_img' => '',
      'banner_tag' => '',
      'banner_title' => '',
      'banner_text' => '',
      'news' => [],
    ];
  }

  public function loadConfig()
  {
    $f = $this->dataDir() . DIRECTORY_SEPARATOR . 'config.json';
    $c = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    $d = $this->defaults();
    if (!is_array($c)) {
      return $d;
    }
    $c = array_merge($d, $c);
    if (!is_array($c['links'])) {
      $c['links'] = $d['links'];
    }
    return $c;
  }

  public function saveConfig(array $c)
  {
    return $this->atomicWrite($this->dataDir() . DIRECTORY_SEPARATOR . 'config.json', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
  }

  public function loadState()
  {
    $f = $this->dataDir() . DIRECTORY_SEPARATOR . 'state.json';
    $s = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    if (!is_array($s)) {
      $s = [];
    }
    $s += ['files' => [], 'history' => [], 'releases' => []];
    return $s;
  }

  public function saveState(array $s)
  {
    return $this->atomicWrite($this->dataDir() . DIRECTORY_SEPARATOR . 'state.json', json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
  }

  private function atomicWrite($path, $data)
  {
    $tmp = $path . '.tmp' . getmypid();
    if (file_put_contents($tmp, $data, LOCK_EX) === false) {
      return false;
    }
    if (!@rename($tmp, $path)) {
      $ok = @copy($tmp, $path);
      @unlink($tmp);
      return $ok;
    }
    return true;
  }

  /** Yayin dizininin tam yolu */
  public function packDir($cfg = null)
  {
    $cfg = $cfg ?: $this->loadConfig();
    $dir = trim(str_replace('\\', '/', (string) $cfg['dir']));
    $abs = (bool) preg_match('#^([A-Za-z]:/|/)#', $dir);
    $full = $abs ? $dir : rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . trim($dir, '/');
    return rtrim(str_replace('/', DIRECTORY_SEPARATOR, $full), '\\/');
  }

  /** Dizin adi dogrula (kok disina cikmasin) */
  public function validDir($dir)
  {
    $dir = trim(str_replace('\\', '/', (string) $dir));
    if ($dir === '' || strpos($dir, '..') !== false || !preg_match('#^[A-Za-z0-9_:./\- ]+$#', $dir)) {
      return false;
    }
    $abs = (bool) preg_match('#^([A-Za-z]:/|/)#', $dir);
    if (!$abs) {
      $top = strtolower(explode('/', trim($dir, '/'))[0]);
      if (in_array($top, ['app', 'system', 'writable', 'sql', 'assets', 'baslangic_freebsd', '.well-known', 'cgi-bin'], true)) {
        return false;
      }
    }
    return true;
  }

  public function ensurePackDir($cfg = null)
  {
    $p = $this->packDir($cfg);
    if (!is_dir($p) && !@mkdir($p, 0777, true)) {
      return false;
    }
    return is_writable($p);
  }

  public function cleanRel($rel)
  {
    $rel = trim(str_replace('\\', '/', (string) $rel), '/ ');
    if ($rel === '' || strlen($rel) > 180) {
      return '';
    }
    $parts = explode('/', $rel);
    foreach ($parts as $p) {
      if ($p === '' || $p === '.' || $p === '..' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._() \-]{0,99}$/', $p)) {
        return '';
      }
    }
    $ext = strtolower(pathinfo(end($parts), PATHINFO_EXTENSION));
    if ($ext === '' || !in_array($ext, self::ALLOWED_EXT, true)) {
      return '';
    }
    return implode('/', $parts);
  }

  private function filePath($rel, $cfg = null)
  {
    return $this->packDir($cfg) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
  }

  private function historyDir($rel)
  {
    $d = $this->dataDir() . DIRECTORY_SEPARATOR . 'history' . DIRECTORY_SEPARATOR . sha1($rel);
    if (!is_dir($d)) {
      @mkdir($d, 0777, true);
    }
    return $d;
  }

  private function meta($path)
  {
    clearstatcache(true, $path);
    return [
      'size' => filesize($path),
      'md5' => md5_file($path),
      'crc32' => hash_file('crc32b', $path),
    ];
  }

  /** Dosyayi yayina al (yeni veya guncelleme). $src gecici dosya yolu. */
  public function addFile($src, $rel, $bump = false)
  {
    $rel = $this->cleanRel($rel);
    if ($rel === '') {
      return ['ok' => false, 'msg' => 'Gecersiz dosya adi veya uzanti. Izinli: eix, epk, exe, dll, txt, cfg, zip, lz ...'];
    }
    if (!is_file($src) || filesize($src) === 0) {
      return ['ok' => false, 'msg' => 'Dosya bos veya okunamadi'];
    }
    $cfg = $this->loadConfig();
    if (!$this->ensurePackDir($cfg)) {
      return ['ok' => false, 'msg' => 'Yayin dizini yazilabilir degil: ' . $this->packDir($cfg)];
    }
    $st = $this->loadState();
    $dest = $this->filePath($rel, $cfg);
    $parent = dirname($dest);
    if (!is_dir($parent) && !@mkdir($parent, 0777, true)) {
      return ['ok' => false, 'msg' => 'Klasor olusturulamadi'];
    }
    $this->archiveCurrent($st, $rel, $dest, $cfg);
    if (!@rename($src, $dest) && !@copy($src, $dest)) {
      return ['ok' => false, 'msg' => 'Dosya yayin dizinine yazilamadi'];
    }
    @unlink($src);
    $m = $this->meta($dest);
    $old = $st['files'][$rel] ?? [];
    $st['files'][$rel] = [
      'size' => $m['size'], 'md5' => $m['md5'], 'crc32' => $m['crc32'],
      'updated' => date('Y-m-d H:i:s'),
      'downloads' => (int) ($old['downloads'] ?? 0),
      'last_download' => $old['last_download'] ?? null,
    ];
    if ($bump) {
      $cfg['version'] = $this->bumpVersion($cfg['version']);
      $this->saveConfig($cfg);
      $st['releases'][] = ['version' => $cfg['version'], 'time' => date('Y-m-d H:i:s'), 'note' => $rel];
      $st['releases'] = array_slice($st['releases'], -50);
    }
    $this->saveState($st);
    $this->regenerate();
    return ['ok' => true, 'msg' => $rel . ' yayinlandi', 'file' => $st['files'][$rel], 'version' => $cfg['version']];
  }

  private function archiveCurrent(array &$st, $rel, $path, $cfg)
  {
    if (!is_file($path)) {
      return;
    }
    $m = $this->meta($path);
    $id = date('Ymd_His') . '_' . substr($m['md5'], 0, 8);
    $hd = $this->historyDir($rel);
    if (!@copy($path, $hd . DIRECTORY_SEPARATOR . $id . '.bak')) {
      return;
    }
    $st['history'][$rel] = $st['history'][$rel] ?? [];
    $st['history'][$rel][] = [
      'id' => $id, 'size' => $m['size'], 'md5' => $m['md5'], 'crc32' => $m['crc32'],
      'saved' => date('Y-m-d H:i:s'), 'version' => $cfg['version'],
    ];
    $keep = max(1, (int) $cfg['keep_history']);
    while (count($st['history'][$rel]) > $keep) {
      $o = array_shift($st['history'][$rel]);
      @unlink($hd . DIRECTORY_SEPARATOR . $o['id'] . '.bak');
    }
  }

  public function rollback($rel, $id)
  {
    $rel = $this->cleanRel($rel);
    $st = $this->loadState();
    if ($rel === '' || empty($st['history'][$rel])) {
      return ['ok' => false, 'msg' => 'Bu dosya icin gecmis yok'];
    }
    $found = null;
    foreach ($st['history'][$rel] as $i => $h) {
      if ($h['id'] === $id) {
        $found = $i;
        break;
      }
    }
    if ($found === null) {
      return ['ok' => false, 'msg' => 'Gecmis kaydi bulunamadi'];
    }
    $hd = $this->historyDir($rel);
    $bak = $hd . DIRECTORY_SEPARATOR . $id . '.bak';
    if (!is_file($bak)) {
      return ['ok' => false, 'msg' => 'Yedek dosya diskte yok'];
    }
    $cfg = $this->loadConfig();
    $dest = $this->filePath($rel, $cfg);
    $tmp = $this->dataDir() . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR . 'rb_' . $id;
    if (!@copy($bak, $tmp)) {
      return ['ok' => false, 'msg' => 'Yedek okunamadi'];
    }
    $this->archiveCurrent($st, $rel, $dest, $cfg);   // hatali mevcut surum de geri alinabilir kalsin
    if (!is_dir(dirname($dest))) {
      @mkdir(dirname($dest), 0777, true);
    }
    if (!@rename($tmp, $dest) && !@copy($tmp, $dest)) {
      return ['ok' => false, 'msg' => 'Dosya geri yazilamadi'];
    }
    @unlink($tmp);
    $m = $this->meta($dest);
    $old = $st['files'][$rel] ?? [];
    $st['files'][$rel] = [
      'size' => $m['size'], 'md5' => $m['md5'], 'crc32' => $m['crc32'],
      'updated' => date('Y-m-d H:i:s'),
      'downloads' => (int) ($old['downloads'] ?? 0),
      'last_download' => $old['last_download'] ?? null,
    ];
    $this->saveState($st);
    $this->regenerate();
    return ['ok' => true, 'msg' => $rel . ' onceki surume geri alindi'];
  }

  public function removeFile($rel)
  {
    $rel = $this->cleanRel($rel);
    $st = $this->loadState();
    if ($rel === '' || !isset($st['files'][$rel])) {
      return ['ok' => false, 'msg' => 'Dosya listede yok'];
    }
    $cfg = $this->loadConfig();
    $path = $this->filePath($rel, $cfg);
    $this->archiveCurrent($st, $rel, $path, $cfg);
    if (is_file($path)) {
      @unlink($path);
    }
    unset($st['files'][$rel]);
    $this->saveState($st);
    $this->regenerate();
    return ['ok' => true, 'msg' => $rel . ' yayindan kaldirildi (gecmisten geri alinabilir)'];
  }

  public function bumpVersion($v)
  {
    $p = explode('.', (string) $v);
    if (count($p) < 2 || !ctype_digit(implode('', $p))) {
      return '1.0.1';
    }
    $p[count($p) - 1] = (string) ((int) end($p) + 1);
    return implode('.', $p);
  }

  public function validVersion($v)
  {
    return (bool) preg_match('/^v?[0-9]+(\.[0-9]+){1,3}$/', (string) $v);
  }

  /** Tam yayin dizinindeki, durumda olmayan dosyalari (elle atilanlar) listeye al */
  public function scanUntracked()
  {
    $cfg = $this->loadConfig();
    $base = $this->packDir($cfg);
    $st = $this->loadState();
    $added = 0;
    if (!is_dir($base)) {
      return 0;
    }
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
    foreach ($it as $fi) {
      if (!$fi->isFile()) {
        continue;
      }
      $rel = str_replace('\\', '/', substr($fi->getPathname(), strlen($base) + 1));
      if ($this->isGenerated($rel) || isset($st['files'][$rel]) || $this->cleanRel($rel) === '') {
        continue;
      }
      if ($rel === $cfg['patcher_name'] && md5_file($fi->getPathname()) === ($st['patcher_md5'] ?? '')) {
        continue;   // panelin urettigi patcher yama dosyasi sayilmaz
      }
      $m = $this->meta($fi->getPathname());
      $st['files'][$rel] = $m + ['updated' => date('Y-m-d H:i:s', $fi->getMTime()), 'downloads' => 0, 'last_download' => null];
      $added++;
    }
    if ($added) {
      $this->saveState($st);
      $this->regenerate();
    }
    return $added;
  }

  public function generatedNames()
  {
    return ['patchlist.txt', 'version.txt', 'crclist', 'md5list.txt', 'durum.txt', 'patch.json', 'duyuru.html', 'index.html', 'metin2torrent.config.xml', '.htaccess'];
  }

  private function isGenerated($rel)
  {
    return in_array($rel, $this->generatedNames(), true)
      || (bool) preg_match('#^(\d+\.\d+\.\d+\.\d+|css|images|kurallar)/#', $rel);
  }

  public function downloadBase($cfg = null)
  {
    $cfg = $cfg ?: $this->loadConfig();
    $dir = trim(str_replace('\\', '/', (string) $cfg['dir']), '/');
    $abs = (bool) preg_match('#^([A-Za-z]:/|/)#', (string) $cfg['dir']);
    if (!empty($cfg['count_downloads']) || $abs) {
      return rtrim(base_url('Otopack/Indir'), '/') . '/';
    }
    return rtrim(base_url($dir), '/') . '/';
  }

  /** Tum liste dosyalarini yeniden uret */
  public function regenerate()
  {
    $cfg = $this->loadConfig();
    if (!$this->ensurePackDir($cfg)) {
      return false;
    }
    $st = $this->loadState();
    $base = $this->packDir($cfg);
    $files = $st['files'];
    ksort($files, SORT_NATURAL | SORT_FLAG_CASE);
    $nl = "\r\n";
    $ver = ltrim($cfg['version'], 'vV');

    $pl = '# otopack patchlist | surum ' . $ver . ' | ' . date('Y-m-d H:i:s') . $nl . '# ad|boyut|md5|crc32' . $nl;
    $crc = '';
    $md5 = '';
    $jsonFiles = [];
    $dlBase = $this->downloadBase($cfg);
    foreach ($files as $name => $f) {
      $pl .= $name . '|' . $f['size'] . '|' . $f['md5'] . '|' . $f['crc32'] . $nl;
      $crc .= $this->crcRow($f['crc32'], $f['size']) . $name . $nl;
      $md5 .= $f['md5'] . '  ' . $name . $nl;
      $jsonFiles[] = ['name' => $name, 'size' => (int) $f['size'], 'md5' => $f['md5'], 'crc32' => $f['crc32'], 'url' => $dlBase . implode('/', array_map('rawurlencode', explode('/', $name)))];
    }
    $links = [];
    foreach ($cfg['links'] as $l) {
      if (!empty($l['url'])) {
        $links[$l['key']] = ['label' => $l['label'], 'url' => $l['url']];
      }
    }
    $notes = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', (string) $cfg['notes']))));
    $durum = 'bakim=' . ($cfg['maintenance'] ? 1 : 0) . $nl . 'mesaj=' . str_replace(["\r", "\n"], ' ', $cfg['maintenance_msg']) . $nl . 'surum=' . $ver . $nl;
    $json = [
      'version' => $ver,
      'maintenance' => (bool) $cfg['maintenance'],
      'maintenance_message' => $cfg['maintenance_msg'],
      'generated' => date('c'),
      'download_base' => $dlBase,
      'notes' => $notes,
      'links' => $links,
      'files' => $jsonFiles,
    ];

    $ok = true;
    $w = function ($name, $data) use ($base, &$ok) {
      if (@file_put_contents($base . DIRECTORY_SEPARATOR . $name, $data, LOCK_EX) === false) {
        $ok = false;
      }
    };
    $w('patchlist.txt', $pl);
    $w('version.txt', $ver . $nl);
    $w('crclist', $crc);
    $w('md5list.txt', $md5);
    $w('durum.txt', $durum);
    $w('patch.json', json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    $w('duyuru.html', $this->noticeHtml($cfg, $notes, $links));
    if (!empty($cfg['torrent'])) {
      $ok = $this->writeTorrent($cfg, $notes, $links) && $ok;
    }
    return $ok;
  }

  private function noticeHtml($cfg, $notes, $links)
  {
    $e = function ($s) {
      return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    };
    $h = "<!DOCTYPE html>\r\n<html lang=\"tr\"><head><meta charset=\"utf-8\"><meta http-equiv=\"Cache-Control\" content=\"no-cache, no-store\">\r\n<title>Guncelleme Notlari</title>\r\n"
      . "<style>body{font-family:Segoe UI,Arial,sans-serif;background:#0f1722;color:#e6edf3;margin:0;padding:18px}h2{margin:0 0 4px}small{color:#8b9bb0}"
      . "li{margin:6px 0}.bk{background:#7f1d1d;color:#fff;padding:10px 14px;border-radius:8px;margin:12px 0}"
      . "a.b{display:inline-block;margin:6px 6px 0 0;padding:8px 16px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px}</style></head><body>\r\n"
      . '<h2>Surum ' . $e(ltrim($cfg['version'], 'vV')) . "</h2><small>Guncelleme notlari</small>\r\n";
    if (!empty($cfg['maintenance'])) {
      $h .= '<div class="bk">' . $e($cfg['maintenance_msg']) . "</div>\r\n";
    }
    $h .= '<ul>';
    foreach ($notes as $n) {
      $h .= '<li>' . $e($n) . '</li>';
    }
    $h .= "</ul>\r\n<div>";
    foreach ($links as $l) {
      $h .= '<a class="b" href="' . $e($l['url']) . '" target="_blank" rel="noopener">' . $e($l['label']) . '</a>';
    }
    return $h . "</div></body></html>\r\n";
  }


  /** Patcher'in okudugu halka acik adres (sonunda /) */
  public function publicUrl($cfg = null)
  {
    $cfg = $cfg ?: $this->loadConfig();
    $u = trim((string) $cfg['public_url']);
    if ($u === '') {
      $u = base_url(trim(str_replace('\\', '/', (string) $cfg['dir']), '/'));
    }
    // Eski torrent patcher sadece http:// kabul eder (https:// 'Sentaks taninmadi' hatasi verir)
    $u = preg_replace('#^https://#i', 'http://', $u);
    return rtrim($u, '/') . '/';
  }

  /**
   * crclist satir basi: crc boyut tarih_yuksek tarih_dusuk.
   * Patcher dogruladigi dosyaya bu tarihi basar; sonra boyut+tarih ayniysa icerige BAKMAZ.
   * Tarih sabit olursa ayni boyutlu degisiklik oyuncuya hic inmez; bu yuzden tarih = CRC.
   */
  private function crcRow($crc32, $size)
  {
    return $crc32 . ' ' . $size . ' 0 ' . hexdec($crc32) . ' ';
  }

  /** 1.0.4 -> 1.0.4.0 (patcher crcversion klasoru 4 parcali) */
  public function crcVersion($v)
  {
    $p = explode('.', ltrim((string) $v, 'vV'));
    while (count($p) < 4) {
      $p[] = '0';
    }
    return implode('.', array_slice($p, 0, 4));
  }

  /** Torrent patcher: metin2torrent.config.xml + <surum>/crclist + <surum>/<dosya>.lz + index.html */
  public function writeTorrent($cfg, $notes, $links)
  {
    $base = $this->packDir($cfg);
    $st = $this->loadState();
    $ver = $this->crcVersion($cfg['version']);
    $dir = $base . DIRECTORY_SEPARATOR . $ver;
    $prev = $st['crc_dir'] ?? '';
    if ($prev !== '' && $prev !== $ver && is_dir($base . DIRECTORY_SEPARATOR . $prev) && !is_dir($dir)) {
      @rename($base . DIRECTORY_SEPARATOR . $prev, $dir);   // eski surum klasorunu tasi, sadece degisenler yeniden yazilir
    }
    if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
      return false;
    }
    $ok = true;
    $lz = $st['lz'] ?? [];
    $names = array_keys($st['files']);
    // Liste hicbir zaman bos olmasin: patcher 0 baytlik crclist'i 'baglanti kesildi' diye yorumlar (Anka2'deki anka2.ok gibi)
    $mark = 'otopack';
    $markLz = pack('V', strlen($mark)) . chr(strlen($mark) + 17) . $mark . "  ";
    file_put_contents($dir . DIRECTORY_SEPARATOR . 'otopack.ok.lz', $markLz);
    $markRow = $this->crcRow(hash('crc32b', $mark), strlen($mark));
    $crc = $markRow . "otopack.ok\r\n";
    // Patcher tek seferde yalniz bir klasor seviyesi acabiliyor: derin yollarin ust klasorlerine sirayla isaret dosyasi koy
    $parents = [];
    foreach ($names as $name) {
      $parts = explode('/', $name);
      for ($i = 1; $i < count($parts) - 1; $i++) {
        $parents[implode('/', array_slice($parts, 0, $i))] = $i;
      }
    }
    asort($parents);
    foreach (array_keys($parents) as $p) {
      $pd = $dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $p);
      if ((is_dir($pd) || @mkdir($pd, 0777, true)) && file_put_contents($pd . DIRECTORY_SEPARATOR . 'otopack.ok.lz', $markLz) !== false) {
        $crc .= $markRow . $p . "/otopack.ok\r\n";
      } else {
        $ok = false;
      }
    }
    foreach ($st['files'] as $name => $f) {
      $src = $this->filePath($name, $cfg);
      $dst = $dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name) . '.lz';
      if (!is_file($src) || $name === (string) $cfg['patcher_name']) {
        continue;
      }
      if (!(isset($lz[$name]) && $lz[$name] === $f['md5'] && is_file($dst))) {
        @mkdir(dirname($dst), 0777, true);
        if ($this->packLzFile($src, $dst)) {
          $lz[$name] = $f['md5'];
        } else {
          $ok = false;
          continue;
        }
      }
      $crc .= $this->crcRow($f['crc32'], $f['size']) . $name . "\r\n";
    }
    // "Oyun yalniz Otopack ile acilsin": ayar dosyasi her zaman yayinda (kapatinca oyuncuya "serbest" iner)
    $baslatici = $this->dataDir() . DIRECTORY_SEPARATOR . 'istemci' . DIRECTORY_SEPARATOR . 'OyunBaslat.exe';
    // Bakimda da oyun exe'si kilitlenir: dogrudan tiklayinca acilmaz, Otopack ise BAKIM_VAR.exe calistirir
    $kilit = (!empty($cfg['launcher_lock']) || !empty($cfg['maintenance'])) && is_file($baslatici);
    // Bakim uyarisi: BAKIM_VAR.exe + mesaji her zaman yayinda durur, boylece bakim acildiginda oyuncuda hazirdir
    $bexe = $this->dataDir() . DIRECTORY_SEPARATOR . 'istemci' . DIRECTORY_SEPARATOR . 'BAKIM_VAR.exe';
    if (is_file($bexe)) {
      $msg = trim((string) $cfg['maintenance_msg']);
      $extra = ['BAKIM_VAR.exe' => (string) file_get_contents($bexe), 'bakim.txt' => $msg !== '' ? $msg : 'Sunucumuz bakimdadir.'];
      if (is_file($baslatici)) {
        $extra['OyunBaslat.exe'] = (string) file_get_contents($baslatici);
        $extra['giris_ayari.dat'] = ($kilit ? 'kilitli' : 'serbest') . "\r\n" . $cfg['run_path'] . "\r\n";
      }
      foreach ($extra as $name => $data) {
        if (isset($st['files'][$name])) {
          continue;
        }
        $tmp = $this->tmpPath('bakim' . getmypid());
        if (file_put_contents($tmp, $data) !== false && $this->packLzFile($tmp, $dir . DIRECTORY_SEPARATOR . $name . '.lz')) {
          $crc .= $this->crcRow(hash('crc32b', $data), strlen($data)) . $name . "\r\n";
        } else {
          $ok = false;
        }
        @unlink($tmp);
      }
    }
    foreach ($lz as $name => $md5) {   // yayindan kalkan dosyalarin .lz'sini temizle
      if (!in_array($name, $names, true)) {
        @unlink($dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name) . '.lz');
        unset($lz[$name]);
      }
    }
    file_put_contents($dir . DIRECTORY_SEPARATOR . 'crclist', $crc, LOCK_EX);

    $url = $this->publicUrl($cfg);
    $patcherCrc = '';
    $pn = (string) $cfg['patcher_name'];
    // Panelden/elle yuklenmis bir patcher varsa ona dokunma; yoksa istemci exe'sini bu adrese ayarlayip yayinla
    $pub = $base . DIRECTORY_SEPARATOR . $pn;
    $manual = is_file($pub) && (isset($st['files'][$pn]) || md5_file($pub) !== ($st['patcher_md5'] ?? ''));
    $built = (!$manual && strtolower(substr($pn, -4)) === '.exe') ? $this->buildPatcher($cfg) : null;
    if ($built !== null && $this->atomicWrite($pub, $built)) {
      $st['patcher_md5'] = md5($built);
      $patcherCrc = hash('crc32b', $built);
    } elseif ($pn !== '' && isset($st['files'][$pn])) {
      $patcherCrc = $st['files'][$pn]['crc32'];
    } elseif ($manual) {
      $patcherCrc = hash_file('crc32b', $pub);
    } elseif (preg_match('/^(0x)?([0-9a-fA-F]{8})$/', (string) $cfg['patcher_crc32'], $m)) {
      $patcherCrc = strtolower($m[2]);
    }
    $run = !empty($cfg['maintenance']) ? 'BAKIM_VAR.exe' : ($kilit ? 'OyunBaslat.exe' : (string) $cfg['run_path']);
    $a = [
      'notice_ver' => (string) $cfg['notice_ver'],
      'notice_url' => $url . 'kurallar/',
      'notice_width' => '0',
      'notice_height' => '500',
      'port_range' => '6881~6891',
      'bandwidth_range' => '5:10:25:50:75:100:150:200:250:500:1000',
      'foreground_speed' => '0',
      'background_speed' => '10',
      'run_path' => $run,
      'max_uploads_per_session' => '16',
      'max_connections_per_session' => '200',
      'max_uploads_per_torrent' => '4',
      'max_connections_per_torrent' => '50',
      'seeding_duration' => '21600',
      'cur_patcher_path' => $pn,
      'new_patcher_path' => $pn,
    ];
    if ($patcherCrc !== '') {
      $a['new_patcher_crc32'] = '0x' . $patcherCrc;
    }
    $bits = [];
    foreach ($a as $k => $v) {
      $bits[] = $k . '="' . htmlspecialchars($v, ENT_QUOTES, 'UTF-8') . '"';
    }
    $xml = '<torrent_config ' . implode(' ', $bits) . ">\r\n\t<foreground_patch crcpatch_url=\"" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
      . '" crcversion="' . $ver . "\"/>\r\n</torrent_config>\r\n";
    file_put_contents($base . DIRECTORY_SEPARATOR . 'metin2torrent.config.xml', $xml, LOCK_EX);
    $ht = $base . DIRECTORY_SEPARATOR . '.htaccess';
    $htBody = "# otopack: config/liste dosyalari onbellege alinmasin
<IfModule mod_headers.c>
  <FilesMatch \"\.(html|xml|txt|json)$|^crclist$\">
    Header set Cache-Control \"no-cache, no-store, must-revalidate\"
  </FilesMatch>
</IfModule>
";
    $htOld = is_file($ht) ? (string) file_get_contents($ht) : '';
    if ($htOld === '' || strpos($htOld, 'RewriteEngine') !== false) {   // eski surumdeki RewriteEngine satiri panel rotalarini bozuyordu
      @file_put_contents($ht, $htBody);
    }
    $img = $base . DIRECTORY_SEPARATOR . 'images';
    if (is_dir($img) || @mkdir($img, 0777, true)) {
      foreach ($this->icons() as $key => $png) {
        file_put_contents($img . DIRECTORY_SEPARATOR . 'ic_' . $key . '.png', base64_decode($png), LOCK_EX);
      }
    }
    file_put_contents($base . DIRECTORY_SEPARATOR . 'index.html', $this->launcherHtml($cfg, $notes, $links), LOCK_EX);
    // XML'deki notice_url: kurallar/ sayfasi (elle yazilmis sayfa varsa korunur)
    $kd = $base . DIRECTORY_SEPARATOR . 'kurallar';
    $kf = $kd . DIRECTORY_SEPARATOR . 'index.html';
    if ((is_dir($kd) || @mkdir($kd, 0777, true)) && (!is_file($kf) || strpos((string) file_get_contents($kf), 'otopack-kurallar') !== false)) {
      file_put_contents($kf, $this->noticeHtml($cfg, $notes, $links) . "<!-- otopack-kurallar -->\r\n", LOCK_EX);
    }

    $st['lz'] = $lz;
    $st['crc_dir'] = $ver;
    $this->saveState($st);
    return $ok;
  }

  /** Uretilmis index.html eski sablondan kaldiysa true (kod guncellemesinden sonra otomatik yenilemek icin) */
  /** Uretilmis listelerdeki adres su anki site adresinden farkliysa (tasima/domain degisimi) true */
  public function hostStale($cfg = null)
  {
    $cfg = $cfg ?: $this->loadConfig();
    $f = $this->packDir($cfg) . DIRECTORY_SEPARATOR . 'patch.json';
    if (!is_file($f)) { return true; }
    $j = json_decode((string) file_get_contents($f), true);
    return !is_array($j) || ($j['download_base'] ?? '') !== $this->downloadBase($cfg);
  }

  /** Hazir Otopack istemcisi (Otopack.exe + yapilandirma) icin kaynak exe yolu */
  public function istemciExe()
  {
    $p = $this->dataDir() . DIRECTORY_SEPARATOR . 'istemci' . DIRECTORY_SEPARATOR . 'Otopack.exe';
    return is_file($p) ? $p : null;
  }

  /**
   * Otopack.exe'nin sonuna eklenmis ZIP icindeki gomulu adresleri verilen yama adresine ayarlar.
   * Patcher disaridaki XML'e degil bu gomulu TorrentPatch.url.xml / TorrentPatch.locale.xml'e bakar.
   * Cikti ayni girdi icin her zaman birebir aynidir (CRC32 degismesin). Yapi taninmazsa null doner.
   */
  public function patchExe($data, $url)
  {
    $e = strrpos($data, "PK\x05\x06");
    if ($e === false || strlen($data) < $e + 22) {
      return null;
    }
    $end = unpack('Vsig/vdisk/vcddisk/vhere/vtotal/Vcdsize/Vcdoff', substr($data, $e, 20));
    $start = $e - $end['cdsize'] - $end['cdoff'];
    if ($start <= 0) {
      return null;
    }
    $x = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $site = htmlspecialchars(preg_replace('#[^/]+/$#', '', $url), ENT_QUOTES, 'UTF-8');   // .../panel/otopack/ -> .../panel/
    $body = '';
    $central = '';
    $found = false;
    $p = $start + $end['cdoff'];
    for ($i = 0; $i < $end['total']; $i++) {
      $c = unpack('Vsig/vmade/vneed/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/velen/vclen/vdisk/viattr/Veattr/Vlho', substr($data, $p, 46));
      if ($c['sig'] !== 0x02014b50) {
        return null;
      }
      $name = substr($data, $p + 46, $c['nlen']);
      $p += 46 + $c['nlen'] + $c['elen'] + $c['clen'];
      $l = unpack('vnlen/velen', substr($data, $start + $c['lho'] + 26, 4));
      $raw = substr($data, $start + $c['lho'] + 30 + $l['nlen'] + $l['elen'], $c['csize']);
      if ($name === 'TorrentPatch.url.xml' || $name === 'TorrentPatch.locale.xml') {
        $txt = $c['method'] === 8 ? gzinflate($raw) : $raw;
        if ($txt === false) {
          return null;
        }
        if ($name === 'TorrentPatch.url.xml') {
          $txt = preg_replace_callback('/remoteConfigPath="[^"]*"/', function () use ($x) {
            return 'remoteConfigPath="' . $x . 'metin2torrent.config.xml"';
          }, $txt, -1, $n);
          $found = $n > 0;
        } else {
          $txt = preg_replace_callback('#(<string key="(LAUNCHER_IFRAME|LAUNCHER_NEW_URL|URL_NEW)">)[^<]*(</string>)#', function ($m) use ($x, $site) {
            return $m[1] . ($m[2] === 'LAUNCHER_IFRAME' ? $x : $site) . $m[3];
          }, $txt);
        }
        $raw = $txt;   // sikistirmasiz yazilir: zlib surumunden bagimsiz, sabit cikti
        $c['method'] = 0;
        $c['crc'] = crc32($txt);
        $c['csize'] = $c['usize'] = strlen($txt);
      }
      $flag = $c['flag'] & ~0x08;
      $lho = strlen($body);
      $body .= pack('VvvvvvVVVvv', 0x04034b50, 20, $flag, $c['method'], $c['time'], $c['date'], $c['crc'], $c['csize'], $c['usize'], strlen($name), 0) . $name . $raw;
      $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, $c['made'], 20, $flag, $c['method'], $c['time'], $c['date'], $c['crc'], $c['csize'], $c['usize'], strlen($name), 0, 0, 0, $c['iattr'], $c['eattr'], $lho) . $name;
    }
    if (!$found) {
      return null;
    }
    // crclist satiri %s ile okunuyor ve "ymir work" gibi bosluklu yollar kesiliyor: ayni uzunlukta, satir sonuna kadar okuyan bicim
    $head = str_replace("%8x %u %u %u %s\0", "%8x%u%u%u %[^\n]\0", substr($data, 0, $start));
    return $head . $body . $central
      . pack('VvvvvVVv', 0x06054b50, 0, 0, $end['total'], $end['total'], strlen($central), strlen($body), 0);
  }

  /** Kaynak istemciden bu sitenin adresine ayarli Otopack.exe icerigi (yoksa/taninmazsa null) */
  public function buildPatcher($cfg = null)
  {
    $src = $this->istemciExe();
    return $src ? $this->patchExe((string) file_get_contents($src), $this->publicUrl($cfg)) : null;
  }

  /** ZIP'e konacak exe: yayin dizinindeki (CRC'si XML'e yazilan) dosyanin aynisi */
  public function clientExeData($cfg = null)
  {
    $cfg = $cfg ?: $this->loadConfig();
    $pub = $this->packDir($cfg) . DIRECTORY_SEPARATOR . $cfg['patcher_name'];
    if (is_file($pub)) {
      return (string) file_get_contents($pub);
    }
    return $this->buildPatcher($cfg);
  }

  /** Torrent patcher'in ihtiyac duydugu uretilmis dosyalar eksik veya eskiyse true */
  public function patcherStale($cfg = null)
  {
    $cfg = $cfg ?: $this->loadConfig();
    $base = $this->packDir($cfg) . DIRECTORY_SEPARATOR;
    foreach (['metin2torrent.config.xml', 'duyuru.html', 'crclist', 'kurallar' . DIRECTORY_SEPARATOR . 'index.html'] as $f) {
      if (!is_file($base . $f)) {
        return true;
      }
    }
    if (is_file($this->dataDir() . DIRECTORY_SEPARATOR . 'istemci' . DIRECTORY_SEPARATOR . 'BAKIM_VAR.exe')
        && !is_file($base . $this->crcVersion($cfg['version']) . DIRECTORY_SEPARATOR . 'BAKIM_VAR.exe.lz')) {
      return true;
    }
    if (is_file($this->dataDir() . DIRECTORY_SEPARATOR . 'istemci' . DIRECTORY_SEPARATOR . 'OyunBaslat.exe')
        && !is_file($base . $this->crcVersion($cfg['version']) . DIRECTORY_SEPARATOR . 'giris_ayari.dat.lz')) {
      return true;
    }
    $src = $this->istemciExe();
    return $src !== null && (!is_file($base . $cfg['patcher_name']) || filemtime($src) > filemtime($base . $cfg['patcher_name']));
  }

  public function templateStale($cfg = null)
  {
    $f = $this->packDir($cfg) . DIRECTORY_SEPARATOR . 'index.html';
    return !is_file($f) || strpos((string) file_get_contents($f), 'otopack-tpl:7') === false;
  }

  /** Link alani bos ise kullanilan adresler: oyuncu sitesi bu panelle ayni kokteyse (oyun/) Kayit Ol ve Site ona gider */
  public function autoLinks($cfg = null)
  {
    $root = preg_replace('#[^/]+/$#', '', $this->publicUrl($cfg));
    if (parse_url($root, PHP_URL_PATH) !== '/' || !is_file(FCPATH . 'oyun/index.php')) {
      return [];
    }
    return ['register' => $root . 'oyun/register', 'site' => $root . 'oyun/'];
  }

  /** Yuklenen pencere resmini dogrula (JPG/PNG/GIF, en cok 3 MB). Uygunsa uzantiyi, degilse null doner */
  public function imageExt($path)
  {
    if (!is_file($path) || filesize($path) > 3 * 1048576) {
      return null;
    }
    $i = @getimagesize($path);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    return $i && isset($types[$i[2]]) ? $types[$i[2]] : null;
  }

  /** $slot: hero (banner) | box (kucuk kutu). $src null ise resim kaldirilir. Ayar dizisini gunceller */
  public function setImage(array &$cfg, $slot, $src)
  {
    $dir = $this->packDir($cfg) . DIRECTORY_SEPARATOR . 'images';
    $ext = $src === null ? '' : $this->imageExt($src);
    if ($ext === null || (!is_dir($dir) && !@mkdir($dir, 0777, true))) {
      return false;
    }
    if ($src !== null && !@copy($src, $dir . DIRECTORY_SEPARATOR . $slot . '.' . $ext)) {
      return false;
    }
    foreach (['jpg', 'png', 'gif'] as $x) {
      if ($x !== $ext) {
        @unlink($dir . DIRECTORY_SEPARATOR . $slot . '.' . $x);
      }
    }
    $cfg[$slot . '_img'] = $ext === '' ? '' : $slot . '.' . $ext;
    return true;
  }

  /** Resmi alana bozmadan doldurur (tasan kisim kirpilir). IE7 background-size bilmedigi icin olcu burada hesaplanir */
  private function coverImg($cfg, $name, $w, $h)
  {
    $p = $this->packDir($cfg) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $name;
    if ($name === '' || !is_file($p) || !($i = @getimagesize($p)) || !$i[0] || !$i[1]) {
      return '';
    }
    $k = max($w / $i[0], $h / $i[1]);
    $nw = (int) ceil($i[0] * $k);
    $nh = (int) ceil($i[1] * $k);
    return '<img src="images/' . $name . '?v=' . filemtime($p) . '" width="' . $nw . '" height="' . $nh . '" alt="" style="position:absolute;left:'
      . (int) (($w - $nw) / 2) . 'px;top:' . (int) (($h - $nh) / 2) . 'px">';
  }

  /** Pencere dugme ikonlari (18x18 PNG, base64) */
  private function icons()
  {
    return [
      'play' => 'iVBORw0KGgoAAAANSUhEUgAAABIAAAASCAYAAABWzo5XAAABoUlEQVR42qWUvWsUQRjGf+/s7JpCJE3wPsCzENRNoXhVELSxtE1jkyqdpWBlJyhW2lhY2Qnmb7A4sLIJFllIYZeDYDibSCDszjwWuweX88Kt5oX5gGEe3vm9z7zwd7hmXCiS6Waz3tu/ChjAjQ5reTf7dKub3psTbCfQrLozYLUss4lBMNO7aOWr4oBfzbkDwnlCZ1hEYYIJkJrZM1O6m/fTbUBAaLJzS4UAEB5QFSnBrjmzD3k/+3q74x/s1BnFh+Dn+Z1XHTPwEgqR4OC+S9xovZ99vHn10vURVIBm+S0rsxkkUUQJOWMrSbSbd7PngwErOzPM2vrFAVZFArDqEl5frtLveS/dmtrkf4ynerYuss7PmpX5lpejQImRCKKk9yrTl8XRyWHbp0lQmeG8IxH6Iosbe+PyaXF0ctgKtmqQ5h1e0o8Q9GRvXD4qDqpvUy6zsP2CMgXqZ3jB7yC9Daflm/0Jx413zggszMgZkrjiHCb4HMSwGJcv9iccN1kIiEv/3N0Oa3kvG633ssfTg0UuXhrDIelcS7lYX2rbOmbjD91DlON0l9uvAAAAAElFTkSuQmCC',
      'register' => 'iVBORw0KGgoAAAANSUhEUgAAABIAAAASCAYAAABWzo5XAAADCElEQVR42q1Uz2ucVRQ95733fZnJdL6ZaUyECgqCdSN1paFCTAOWzGQ0FnQG/wAX3ehSd53GjeLOrSvXMwraTiahqFGriFQ3ggutqCgV0iYzkzSTfL/euy7SGTISu/LAg8e79517OfcHcAQi4PB+5+PlvHxfKxxnOw486khC+u1qycvgHRFUACoq+TpyfOPk+fafQx9pNBTOfaFad2akXm/ZcaJGQ92c/c6bVtwoTmXPDvoRACAX+Ljbj39zkjxVWLzWAwAS8u+MFADIxrzhyoqboXqxGEyc7W0dxEkqkqQivW4U5QveoyL6VQBAq6a6nfK8/PhyY2etuiwCSrOm1ZhGxJOgswQVCZIgAY3UWaVwhoSw3rICPoeif9mJe2X4ZsbyE9wElBaRmKQAoIg4aOU7i9+3OuXA5LWWgYjrRimJuN+ullSOmkcrsvXJ8gkvm94oFPzH+/0YEKAYeNgdJLdh7bMO6qrv6QfixGWUZtZZF5MYQEA1Eu8yOH3hyl0kXNrfSz4zGtZoShS5Gy515U3hHwRPaYWSIrPiBErRN1qVjFHFsd6QjXnDhS9TAJBOOUBea86t9u7ZMrth5hEYJTbFxeDB7GuDzfAjOLlEj3qkUbNZ01xopbeuPD85lZNz+4LTLoIOP3/h1zCOrnPhWhfAzwCwvVbZ1VMZI5sHSbG69suoj6RZ06y3bG+98lLG12/7Rj2mjDq0poIosbfiRN4KFlffl4150wtz1dJD2Qu7fw+uB9/OfvDDqbbmkKTbXny9VMq8F0YWYWQtQDkspNA3SufyHnrd+N2TS503/3NEtteXnjkxob+JEmutExDU410hToE2CDxvZyetFyurH0qn7KMym5ArbkTUW698FeS8uZ29xCqOkwzhRNzkhOZBZP8qipxGZT0m78UBoLavnn9CK/X03n5qSVAg7rhDEvuhtZMZ8/AO9RwJkWZtNBnGeP5ivuBPhHsJtLrvpkBiRfmBh4MwLAP4FNO3Rx+Mg9CG9qcwdo6Euh+RAHbywGoh4sOlNSP4v/EPDu6FeZOdxAEAAAAASUVORK5CYII=',
      'discord' => 'iVBORw0KGgoAAAANSUhEUgAAABIAAAASCAYAAABWzo5XAAAC+ElEQVR42p1UTWhcVRg93/3um/feTCY/pUFQKEVwoVtBBYUxUBIzqSjEBAQXLhQRXAilG6FMiktFcJm6V2l2lmaqLQwigoKF7tR2UwpCq21nJk1e3s+997gYx5i0/uCBu7mc7zvfuZfvCB4AEoJ/gAiIfwPPruj/4dh9U2ysGFnd8J1Oy64tP9Ic3hjuI08dmcL1y7/syupGTnYMcJrj6e6zMOguLcQ1+SCQD5cVRYQyEhJGKjRWBt6FU835zc/22SUhWOsInr8yec9V78dW3wGAsgqQAzIEYFVQiwzywn+aheLk4W+fvYm10xT2WlbmvnbDbvvM5EPpm4Nbu26vjoo/25GA+JELcno2jQa/5RdnFjfnyY6R8eP1G9s/1+t6NMs90ppqkih2MofKjT4osoJG3aIoAnYLFyIrrBx2xMvR6ePn+wYA7k5lj9dq5tG88KjHqnnpr/WH1UfOhVu1SBBZgfPhdn+r/DAv3JV6Yk1Vkc2GnfSWTwOAASAawnONhhVS6DwrGFk91N48EQRvqBGoCoTy+qHF7kmbyGJZhbtGxagKDNkaN2KAHGMABNDKsUQWXQcAZXStcoTzBLS8CgATc5s3q8Atq8ZUVQCAOQCQG2efSZvNmZ+Smh7Jy+Am6mqz3J0JQdcFYS1N9EUSyEt3noGnYMwraWzey4vg1Yj6wG0P94Tc6S4sxDbqVs5TRAwApLFit/CIrEFZBUcASc3YsgpMY5W89CCBQPqJxJos929bS52tJ0aynFK64EVEs9xzuhkJSdRTtQDAQKSxytZ2hUCAYFAjJkpUkPtZAYD+hcXlONJPatbMZIXzPtCD8rkIAwkZrYFIAGmAl6yaKatiAlnmhX935vsL62AHBgB+PXfssZ1LS9/w8jIHX7bf+ruFHX611OZ3L3Pn4tKPt8/NP7UvLXq9lgWAqx+/EN+71H5tfMe/nF6vZX9YfzICgDvd9qtbXxw/DAD8o3Zvjzod81/yaOxgxNuruS/QegcVHshb0YNivwMZII2UQd/d2AAAAABJRU5ErkJggg==',
      'site' => 'iVBORw0KGgoAAAANSUhEUgAAABIAAAASCAYAAABWzo5XAAADzElEQVR42l1UTWhcZRQ993vz5r1M5rdJmlQt6UYstbaLpAR0MY42MJMUUdoXii1WBKEbF5ZuzWQEV3ZjEQpFUJpszNuIbWZiG50GIYaSaimNGxFBSUg6mcz/73vfd12MSRrv7t7LPffAvecA/wuetbR9edbyb6XjwX01Tgpm0LM12muCQAABvJ2OnzAM7ZJSeE1JPs4Ej0ZYJY0eCPC078300s4MEXgXaBedgMrdsWuBgPcKXAZ0QrHQug2gHA56L0ABMATqlfZMea19+dB792o7YB2KtiUAoLowbgd6u66USq3PK3VnvVxqLUQSmbciiczFctX5quGqcjHf/Mw0PReDh827a9+f8WEqScwgAdsSNGHLwlz8mv9g19ntjdq4UjwTCHmfc5Wa5CQEz1qaI1XKq4ugRljJ55tDPr/n1W5d3aJUStn/EcFWOn6MH7zDhbn4FwBQyCSmS/NjhWw26gEATiYFAGzPJVYL82O/AMD2nfhH/OgcFzPjpwFAAIBG2uVG3XWF1/yUV4Z0AMOK+TEA8BPLi9fvezkb9QhBy2B+mZesrkj3yI1arpFj4o93gQjqTKPmZkKj3+Vp+KFDRC8Q6NdYbNGl43abYotNii26YLXiMz0BbDWIYim36chbAhzjbNSk7XunQ0Lqf2lC5FzJvxFgkMDbinkVTE8ILACAQQrgI15dG2k7cl4IKoHxIgROwuFjHtEyBHuUFIKeh+QwgzUCgRiDDPQ982ogkCElg4ARMNoA+5hJCZ00ERqfKxKj0WzJHyOJdH+47/AhZm4Q8HUkke4PxdMDoXh6IJJI9xMwaRoCriteCcXTA1LxTQJzo1j7R3Q+kxZMU3uDs5dMGr7pMNOaBB0FANiWwP1oRzbEL9Wbbr1Hk1sAoGnirFJY7p9YrHbuz+KGL2L485WNqwBAxI8FcJKTSQHLVsgdZACQCiPM+IPG5lv52/HzwQHfERCud3bMWhpN2LKQScyE+7ou5NZrQ4auG8ED+lK13DzhL/h/R99TWq8Ewr0hkWs25fuVuvNTT6/5Z7vhLgdH01EgSQKWrZiTIhzyf1irOEsHesyHEupUteJsKIlPaMKWFFt0uw15lcFVqZS/J2KssuK/6xXnHABgKrUnWiLw5pdRf/dR/zfdYeNsu+JA1wVK5fZ1EIpdpmdSANADOuql9s9bm83zg+8urHMyKSiVUvtsZMcSSj8kErpH+8CVfMrrEYOaAJptuSYEPSKmad/onW93pEOplNrnR7t2MpWkneZm1vIHVaW/LTURJN9TGrVLnWMASu0tBoB/AZXk3hfNQHD8AAAAAElFTkSuQmCC',
    ];
  }

  /** Otopack penceresinde (iframe) gorunen karsilama sayfasi (1188x548, eski tarayici uyumlu: sabit olculer, float/absolute) */
  private function launcherHtml($cfg, $notes, $links)
  {
    $e = function ($s) {
      return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    };
    $bk = !empty($cfg['maintenance']);
    $ver = ltrim($cfg['version'], 'vV');
    $st = $this->loadState();
    $last = '';
    foreach ($st['files'] as $f) {
      if ($f['updated'] > $last) {
        $last = $f['updated'];
      }
    }
    $lastTxt = $last !== '' ? date('d.m.Y', strtotime($last)) : date('d.m.Y');
    $count = count($st['files']);

    $auto = $this->autoLinks($cfg);
    $btn = '';
    foreach ($cfg['links'] as $l) {
      $key = (string) $l['key'];
      $url = !empty($l['url']) ? $l['url'] : ($auto[$key] ?? '');
      if ($url === '' && $key === 'play') {
        continue;
      }
      $ic = isset($this->icons()[$key]) ? '<img src="images/ic_' . $key . '.png" width="18" height="18" alt="">' : '';
      $cls = 'class="nb' . ($key === 'play' ? ' hot' : '') . '"';
      $btn .= $url !== ''
        ? '<a ' . $cls . ' href="' . $e($url) . '" target="_blank">' . $ic . $e($l['label']) . '</a>'
        : '<span ' . $cls . '>' . $ic . $e($l['label']) . '</span>';
    }

    $bTag = trim((string) ($cfg['banner_tag'] ?? '')) ?: 'YENİ GÜNCELLEME';
    $bTitle = trim((string) ($cfg['banner_title'] ?? '')) ?: 'Sürüm ' . $ver . ' yayında';
    $bText = trim((string) ($cfg['banner_text'] ?? '')) ?: (isset($notes[0]) ? $notes[0] : '');
    if ($bk) {
      $bTag = 'BAKIM';
      $bTitle = 'Sunucumuz bakımda';
      $bText = (string) $cfg['maintenance_msg'];
    }

    // Banner: resim varsa turuncu susun yerini alir, yazinin arkasina koyu perde gelir
    $heroImg = $this->coverImg($cfg, (string) $cfg['hero_img'], 788, 224);
    $boxImg = $this->coverImg($cfg, (string) $cfg['box_img'], 186, 164);
    $art = $heroImg !== '' ? $heroImg . '<div id="shade"></div>' : '<div id="c1"></div>';
    if ($boxImg !== '' || $heroImg === '') {
      $art .= '<div id="c2">' . $boxImg . '</div>';
    }

    $rows = [];
    foreach ((array) ($cfg['news'] ?? []) as $n) {
      if (!empty($n['title'])) {
        $rows[] = $n;
      }
    }
    if (!$rows) {   // haber girilmediyse guncelleme notlarini haber olarak goster
      foreach (array_slice($notes, 0, 5) as $t) {
        $rows[] = ['cat' => 'GÜNCELLEME', 'date' => $lastTxt, 'title' => $t];
      }
    }
    $news = '';
    foreach (array_slice($rows, 0, 5) as $n) {
      $news .= '<div class="nr"><span class="k">' . $e($n['cat'] ?: 'DUYURU') . '</span><span class="d">' . $e($n['date']) . '</span><span class="tt">' . $e($n['title']) . '</span></div>';
    }

    $css = 'html,body{margin:0;padding:0;overflow:hidden}body{width:1188px;height:548px;background:#100c09;color:#e9dcc4;font-family:"Segoe UI",Tahoma,Arial,sans-serif;position:relative}'
      . 'a{text-decoration:none}'
      . '#top{position:absolute;left:0;top:0;width:1188px;height:62px;background:#18110c;border-bottom:2px solid #4a3722}'
      . '#logo{position:absolute;left:24px;top:14px;font-size:28px;color:#f0b84a;letter-spacing:1px}#logo span{color:#e9dcc4}'
      . '#nav{position:absolute;right:20px;top:15px;white-space:nowrap}.nb img{vertical-align:middle;margin:-3px 7px 0 0;border:0}.nb{display:inline-block;margin-left:8px;padding:8px 18px;font-size:15px;color:#f0b84a;background:#1c1510;border:1px solid #4a3722;border-radius:6px}.nb.hot{background:#f0b84a;color:#2a1a06;border-color:#f0b84a;font-weight:bold}'
      . '#hero{position:absolute;left:20px;top:80px;width:788px;height:224px;background:#3a1d12;border:1px solid #4a3722;border-radius:8px;overflow:hidden}'
      . '#c1{position:absolute;right:0;top:0;width:250px;height:224px;background:#6b2a16}#c2{position:absolute;right:30px;top:28px;width:186px;height:164px;overflow:hidden;border:2px solid #f0b84a}'
      . '#shade{position:absolute;left:0;top:0;width:540px;height:224px;background:#000;opacity:0.5;filter:alpha(opacity=50)}'
      . '#ht{position:absolute;left:26px;top:70px;width:500px}.tag{display:inline-block;font-size:13px;padding:3px 10px;border-radius:4px;background:#f0b84a;color:#2a1a06;font-weight:bold;margin-bottom:10px}'
      . '#ht h2{margin:0 0 8px;font-size:30px;font-weight:normal;color:#fff;line-height:1.15}#ht p{margin:0;font-size:15px;color:#e6d6c2}'
      . '#news{position:absolute;left:20px;top:320px;width:756px;height:206px;background:#1c1510;border:1px solid #4a3722;border-radius:8px;padding:4px 16px}'
      . '.nr{height:40px;line-height:41px;border-bottom:1px solid #2c2118;font-size:16px;overflow:hidden;white-space:nowrap}.nr:last-child{border-bottom:0}'
      . '.k{float:left;width:90px;margin-top:9px;height:20px;line-height:20px;font-size:12px;text-align:center;border:1px solid #f0b84a;color:#f0b84a;border-radius:4px}'
      . '.d{float:right;color:#9a8b72;font-size:14px}.tt{display:block;margin-left:110px;margin-right:100px;overflow:hidden;text-overflow:ellipsis}'
      . '.card{position:absolute;left:826px;width:266px;background:#1c1510;border:1px solid #4a3722;border-radius:8px;padding:14px 16px}'
      . '.hd{font-size:13px;letter-spacing:1.2px;color:#f0b84a;margin:0 0 10px;text-transform:uppercase}'
      . '.stt{font-size:22px}.dot{color:' . ($bk ? '#e24b4a' : '#4fbf7a') . ';margin-right:8px}'
      . '.sub{font-size:14px;color:#9a8b72;margin-top:6px;line-height:1.4}'
      . '.row{height:33px;line-height:33px;font-size:15px;color:#9a8b72;border-top:1px solid #2c2118;overflow:hidden}.hd+.row{border-top:0}.row b{float:right;color:#e9dcc4;font-weight:normal}'
      . '#warn{position:absolute;left:20px;top:80px;width:828px;height:0}';
    return "<!DOCTYPE html>\r\n<html><head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\">"
      . "<meta http-equiv=\"Cache-Control\" content=\"no-cache, no-store, must-revalidate\"><meta http-equiv=\"Pragma\" content=\"no-cache\">"
      . "<!-- otopack-tpl:7 --><title>Otopack</title><style>" . $css . "</style></head><body>\r\n"
      . '<div id="top"><div id="logo">' . $e($cfg['site_name']) . ' <span>' . $e($cfg['site_name2']) . '</span></div><div id="nav">' . $btn . "</div></div>\r\n"
      . '<div id="hero">' . $art . '<div id="ht"><span class="tag">' . $e($bTag) . '</span><h2>' . $e($bTitle) . '</h2><p>' . $e($bText) . "</p></div></div>\r\n"
      . '<div id="news">' . $news . "</div>\r\n"
      . '<div class="card" style="top:80px;height:76px"><div class="hd">Sunucu durumu</div><div class="stt"><span class="dot">&#9679;</span>' . ($bk ? 'Bakımda' : 'Açık') . '</div><div class="sub">' . ($bk ? 'Bakım bitince oyun otomatik güncellenir' : 'Oyun güncel, iyi eğlenceler') . "</div></div>\r\n"
      . '<div class="card" style="top:198px;height:128px"><div class="hd">Sürüm bilgisi</div><div class="row"><b>' . $e($ver) . '</b>Sürüm</div><div class="row"><b>' . $e($lastTxt) . '</b>Son güncelleme</div><div class="row"><b>' . $count . '</b>Yama dosyası</div></div>' . "\r\n"
      . "</body></html>\r\n";
  }

  /** LZO "literal run" paketi, dosyayi bellege almadan akitir (Yama_model::packLz ile ayni cikti) */
  public function packLzFile($src, $dst)
  {
    clearstatcache(true, $src);
    $len = filesize($src);
    $in = fopen($src, 'rb');
    $out = fopen($dst, 'wb');
    if (!$in || !$out) {
      return false;
    }
    fwrite($out, pack('V', $len));
    if ($len <= 238) {
      fwrite($out, chr($len + 17));
    } else {
      $remain = $len - 18;
      $z = '';
      fwrite($out, chr(0));
      while ($remain > 255) {
        $z .= chr(0);
        $remain -= 255;
      }
      fwrite($out, $z . chr($remain));
    }
    $ok = stream_copy_to_stream($in, $out) === $len;
    fwrite($out, "\x11\x00\x00");
    fclose($in);
    fclose($out);
    return $ok;
  }

  public function listFiles()
  {
    $st = $this->loadState();
    $cfg = $this->loadConfig();
    $rows = [];
    foreach ($st['files'] as $name => $f) {
      $f['name'] = $name;
      $f['exists'] = is_file($this->filePath($name, $cfg));
      $f['history_count'] = count($st['history'][$name] ?? []);
      $rows[] = $f;
    }
    usort($rows, function ($a, $b) {
      return strnatcasecmp($a['name'], $b['name']);
    });
    return $rows;
  }

  public function history($rel)
  {
    $st = $this->loadState();
    $rel = $this->cleanRel($rel);
    $list = array_reverse($st['history'][$rel] ?? []);
    $hd = $this->historyDir($rel);
    foreach ($list as &$h) {
      $h['exists'] = is_file($hd . DIRECTORY_SEPARATOR . $h['id'] . '.bak');
    }
    return $list;
  }

  public function totals()
  {
    $st = $this->loadState();
    $size = 0;
    $dl = 0;
    foreach ($st['files'] as $f) {
      $size += (int) $f['size'];
      $dl += (int) $f['downloads'];
    }
    return ['count' => count($st['files']), 'size' => $size, 'downloads' => $dl, 'releases' => array_reverse($st['releases'])];
  }

  public function recordDownload($rel)
  {
    $fp = fopen($this->dataDir() . DIRECTORY_SEPARATOR . 'state.lock', 'c');
    if (!$fp) {
      return;
    }
    flock($fp, LOCK_EX);
    $st = $this->loadState();
    if (isset($st['files'][$rel])) {
      $st['files'][$rel]['downloads'] = (int) $st['files'][$rel]['downloads'] + 1;
      $st['files'][$rel]['last_download'] = date('Y-m-d H:i:s');
      $this->saveState($st);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
  }

  public function fileForDownload($rel)
  {
    $rel = $this->cleanRel($rel);
    $st = $this->loadState();
    if ($rel === '' || !isset($st['files'][$rel])) {
      return null;
    }
    $p = $this->filePath($rel);
    return is_file($p) ? [$rel, $p] : null;
  }

  public function publicStatus()
  {
    $cfg = $this->loadConfig();
    $p = $this->packDir($cfg) . DIRECTORY_SEPARATOR . 'patch.json';
    if (is_file($p)) {
      return (string) file_get_contents($p);
    }
    $this->regenerate();
    return is_file($p) ? (string) file_get_contents($p) : '{}';
  }

  public function setDir($newDir)
  {
    $cfg = $this->loadConfig();
    $old = $this->packDir($cfg);
    $cfg['dir'] = trim(str_replace('\\', '/', $newDir));
    if (!$this->ensurePackDir($cfg)) {
      return 'Yeni dizin olusturulamadi veya yazilabilir degil';
    }
    $new = $this->packDir($cfg);
    if (realpath($old) !== realpath($new) && is_dir($old)) {
      foreach ($this->loadState()['files'] as $name => $f) {
        $src = $old . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
        $dst = $new . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
        if (is_file($src) && !is_file($dst)) {
          @mkdir(dirname($dst), 0777, true);
          @copy($src, $dst);
        }
      }
    }
    $this->saveConfig($cfg);
    $this->regenerate();
    return true;
  }

  public function cleanTmp()
  {
    foreach (glob($this->dataDir() . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
      if (is_file($f) && filemtime($f) < time() - 86400) {
        @unlink($f);
      }
    }
  }

  public function tmpPath($token)
  {
    return $this->dataDir() . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR . $token . '.part';
  }
}
