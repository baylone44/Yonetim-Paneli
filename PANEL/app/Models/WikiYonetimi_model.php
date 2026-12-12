<?php
namespace App\Models;

/**
 * Oyun ici wiki ayarlari.
 * Dosya: writable/wiki/wiki_config.txt  ->  Otopack ile istemcilere "wiki/wiki_config.txt" olarak dagitilir.
 * Bicim (satir satir):
 *   chest <boss|dungeon|other|event> <sandik_vnum> <canavar_vnum>
 *   eventboss|hideitem|hidemonster|showmonster <vnum>
 */
class WikiYonetimi_model
{
  const CHEST_TYPES = ['boss' => 'Boss Sandıkları', 'dungeon' => 'Zindan Sandıkları', 'other' => 'Diğer Sandıklar', 'event' => 'Etkinlik Sandıkları'];
  const LIST_KEYS = ['eventboss', 'hideitem', 'hidemonster', 'showmonster'];
  const REL = 'wiki/wiki_config.txt';

  public function Dir(): string
  {
    $d = WRITEPATH . 'wiki';
    if (!is_dir($d)) { @mkdir($d, 0777, true); }
    if (!is_dir($d . DIRECTORY_SEPARATOR . 'yedek')) { @mkdir($d . DIRECTORY_SEPARATOR . 'yedek', 0777, true); }
    return $d;
  }

  public function File(): string
  {
    return $this->Dir() . DIRECTORY_SEPARATOR . 'wiki_config.txt';
  }

  public function Empty(): array
  {
    $o = ['chests' => [], 'lists' => [], 'pages' => []];
    foreach (array_keys(self::CHEST_TYPES) as $t) { $o['chests'][$t] = []; }
    foreach (self::LIST_KEYS as $k) { $o['lists'][$k] = []; }
    return $o;
  }

  public function Parse(string $text): array
  {
    $o = $this->Empty();
    foreach (preg_split('/\r?\n/', $text) as $line) {
      $line = trim($line);
      if ($line === '' || $line[0] === '#' || $line[0] === '/') { continue; }
      $p = preg_split('/\s+/', $line);
      if ($p[0] === 'chest' && count($p) >= 4 && isset($o['chests'][$p[1]])) {
        $o['chests'][$p[1]][] = [(int) $p[2], (int) $p[3]];
      } elseif ($p[0] === 'hidepage' && count($p) >= 2 && preg_match('/^[A-Za-z]+#\d*$/', $p[1])) {
        $o['pages'][] = $p[1];
      } elseif (in_array($p[0], self::LIST_KEYS, true) && count($p) >= 2) {
        $o['lists'][$p[0]][] = (int) $p[1];
      }
    }
    return $o;
  }

  public function Load(): array
  {
    $f = $this->File();
    return $this->Parse(is_file($f) ? (string) file_get_contents($f) : '');
  }

  /** Istemciden gelen veriyi temizle: yalniz pozitif tamsayilar, tekrarlar atilir. */
  public function Sanitize($in): array
  {
    $o = $this->Empty();
    if (!is_array($in)) { return $o; }
    foreach (array_keys(self::CHEST_TYPES) as $t) {
      $seen = [];
      foreach (($in['chests'][$t] ?? []) as $row) {
        if (!is_array($row) || count($row) < 2) { continue; }
        $c = (int) $row[0]; $b = max(0, (int) $row[1]);
        if ($c <= 0 || $c > 4294967295 || $b > 4294967295) { continue; }
        $k = $c . ':' . $b;
        if (isset($seen[$k])) { continue; }
        $seen[$k] = 1;
        $o['chests'][$t][] = [$c, $b];
      }
    }
    foreach (self::LIST_KEYS as $k) {
      $seen = [];
      foreach (($in['lists'][$k] ?? []) as $v) {
        $v = (int) $v;
        if ($v <= 0 || $v > 4294967295 || isset($seen[$v])) { continue; }
        $seen[$v] = 1;
        $o['lists'][$k][] = $v;
      }
    }
    if (isset($in['pages']) && is_array($in['pages'])) {
      foreach ($in['pages'] as $v) {
        $v = (string) $v;
        if (preg_match('/^[A-Za-z]+#\d*$/', $v) && !in_array($v, $o['pages'], true)) { $o['pages'][] = $v; }
      }
    }
    return $o;
  }

  public function Render(array $d): string
  {
    $t = "# Wiki ayarlari - Panel > Wiki Yonetimi tarafindan olusturuldu (elle degistirmeyin)\n";
    foreach ($d['chests'] as $type => $rows) {
      foreach ($rows as $r) { $t .= 'chest ' . $type . ' ' . $r[0] . ' ' . $r[1] . "\n"; }
    }
    foreach ($d['lists'] as $k => $vals) {
      foreach ($vals as $v) { $t .= $k . ' ' . $v . "\n"; }
    }
    foreach (($d['pages'] ?? []) as $v) { $t .= 'hidepage ' . $v . "\n"; }
    return $t;
  }

  public function Save(array $d): array
  {
    $f = $this->File();
    $this->Backup();
    if (!empty($d['lists']['hideitem'])) { $d['lists']['hideitem'] = $this->ExpandChain($d['lists']['hideitem']); }
    $text = $this->Render($d);
    $tmp = $f . '.tmp';
    if (@file_put_contents($tmp, $text) === false || !@rename($tmp, $f)) {
      @unlink($tmp);
      return ['ok' => false, 'msg' => 'Dosya yazilamadi'];
    }
    return ['ok' => true, 'msg' => 'Kaydedildi'];
  }

  /** Gizlenen esyanin +0..+9 tum hallerini de ekler (wiki sadece +9 halini listeler). */
  private function ExpandChain(array $vnums): array
  {
    $out = [];
    try {
      $db = \Config\Database::connect('metin2');
      foreach ($vnums as $v) {
        $v = (int) $v; $out[] = $v;
        $r = $db->table('player.item_proto')->select('vnum, locale_name')->where('vnum', $v)->get()->getRowArray();
        if (!$r) { continue; }
        $n = $this->Utf8((string) $r['locale_name']);
        if (!preg_match('/^(.*?)\s*\+\d+$/u', $n, $m)) { continue; }
        $rows = $db->table('player.item_proto')->select('vnum, locale_name')->where('vnum >=', $v - 9)->where('vnum <=', $v + 9)->get()->getResultArray();
        foreach ($rows as $x) {
          $xn = $this->Utf8((string) $x['locale_name']);
          if (preg_match('/^(.*?)\s*\+\d+$/u', $xn, $mm) && $mm[1] === $m[1]) { $out[] = (int) $x['vnum']; }
        }
      }
    } catch (\Throwable $e) { return $vnums; }
    return array_values(array_unique($out));
  }

  public function Backup(): void
  {
    $f = $this->File();
    if (!is_file($f)) { return; }
    $dir = $this->Dir() . DIRECTORY_SEPARATOR . 'yedek';
    @copy($f, $dir . DIRECTORY_SEPARATOR . 'wiki_config_' . date('Ymd_His') . '.txt');
    $all = glob($dir . DIRECTORY_SEPARATOR . 'wiki_config_*.txt') ?: [];
    rsort($all);
    foreach (array_slice($all, 40) as $old) { @unlink($old); }
  }

  public function Backups(): array
  {
    $dir = $this->Dir() . DIRECTORY_SEPARATOR . 'yedek';
    $all = glob($dir . DIRECTORY_SEPARATOR . 'wiki_config_*.txt') ?: [];
    rsort($all);
    $out = [];
    foreach (array_slice($all, 0, 40) as $p) {
      $b = basename($p);
      $out[] = ['name' => $b, 'time' => date('d.m.Y H:i:s', filemtime($p)), 'size' => filesize($p)];
    }
    return $out;
  }

  public function Restore(string $name): array
  {
    if (!preg_match('/^wiki_config_\d{8}_\d{6}\.txt$/', $name)) { return ['ok' => false, 'msg' => 'Gecersiz yedek adi']; }
    $p = $this->Dir() . DIRECTORY_SEPARATOR . 'yedek' . DIRECTORY_SEPARATOR . $name;
    if (!is_file($p)) { return ['ok' => false, 'msg' => 'Yedek bulunamadi']; }
    $this->Backup();
    if (!@copy($p, $this->File())) { return ['ok' => false, 'msg' => 'Geri yuklenemedi']; }
    return ['ok' => true, 'msg' => 'Yedek geri yuklendi'];
  }

  /** Oyunculara dagit: Otopack yayin dizinine wiki/wiki_config.txt olarak koy ve surumu artir. */
  public function Publish(): array
  {
    $f = $this->File();
    if (!is_file($f)) { return ['ok' => false, 'msg' => 'Once kaydedin']; }
    $tmp = tempnam(sys_get_temp_dir(), 'wk');
    if (!@copy($f, $tmp)) { return ['ok' => false, 'msg' => 'Gecici dosya olusturulamadi']; }
    $r = model('Otopack_model')->addFile($tmp, self::REL, true);
    if (is_file($tmp)) { @unlink($tmp); }
    return ['ok' => !empty($r['ok']), 'msg' => $r['msg'] ?? '', 'version' => $r['version'] ?? ''];
  }

  /** Veritabani adlari cp1254 olabilir; JSON icin UTF-8'e cevir. */
  private function Utf8(string $s): string
  {
    if ($s === '' || mb_check_encoding($s, 'UTF-8')) { return $s; }
    $c = @iconv('CP1254', 'UTF-8//IGNORE', $s);
    return $c === false ? '' : $c;
  }

  /** vnum -> ad ($type: item|mob). Bulunamayan vnum dizide yoktur. */
  public function Names(string $type, array $vnums): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums))));
    if (!$vnums) { return []; }
    $db = \Config\Database::connect('metin2');
    $tbl = $type === 'mob' ? 'player.mob_proto' : 'player.item_proto';
    $out = [];
    foreach ($db->table($tbl)->select('vnum, locale_name')->whereIn('vnum', $vnums)->get()->getResultArray() as $r) {
      $out[(int) $r['vnum']] = $this->Utf8((string) $r['locale_name']);
    }
    return $out;
  }

  /** Arama: ad veya vnum parcasi */
  public function Search(string $type, string $q, int $limit = 15): array
  {
    $q = trim($q);
    if ($q === '') { return []; }
    $db = \Config\Database::connect('metin2');
    $tbl = $type === 'mob' ? 'player.mob_proto' : 'player.item_proto';
    $b = $db->table($tbl)->select('vnum, locale_name');
    if (ctype_digit($q)) { $b->like('vnum', $q, 'after'); } else { $b->like('locale_name', $q); }
    $rows = $b->orderBy('vnum')->limit($limit)->get()->getResultArray();
    return array_map(function ($r) { return ['vnum' => (int) $r['vnum'], 'name' => $this->Utf8((string) $r['locale_name'])]; }, $rows);
  }
}
