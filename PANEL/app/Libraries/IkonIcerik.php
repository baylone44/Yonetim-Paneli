<?php
namespace App\Libraries;

/**
 * item_list.txt -> item_icon eslemesi.
 * Her satirdaki ikon adini assets/img/icon altinda GERCEKTEN var olan PNG dosyasina cozer
 * (item/ alt klasoru, kok, diger alt klasorler). Dosya yoksa vnum.png / dummy yedegi kullanilir.
 */
class IkonIcerik
{
  /** assets/img/icon altindaki tum png'ler: kucuk harf ad => goreli yol (item/ ve kok oncelikli) */
  public static function dosyaIndeksi(string $kok): array
  {
    $idx = [];
    if (!is_dir($kok)) { return $idx; }
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($kok, \FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
      if (!$f->isFile() || strtolower($f->getExtension()) !== 'png') { continue; }
      $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($kok))), '/');
      $key = strtolower($f->getFilename());
      $oncelik = (strpos($rel, '/') === false) ? 1 : ((strpos($rel, 'item/') === 0 && substr_count($rel, '/') === 1) ? 0 : 2);
      if (!isset($idx[$key]) || $oncelik < $idx[$key][0]) { $idx[$key] = [$oncelik, $rel]; }
    }
    return array_map(function ($v) { return $v[1]; }, $idx);
  }

  /** Dosya iceriginin kodlamasini UTF-8'e cevirir (item_list cp1254/latin5 olabilir) */
  public static function utf8($raw): string
  {
    if (substr($raw, 0, 3) === "\xEF\xBB\xBF") { $raw = substr($raw, 3); }
    if (!mb_check_encoding($raw, 'UTF-8')) { $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1254'); }
    return $raw;
  }

  /**
   * @return array ['kayit'=>[vnum=>icon], 'listede'=>n, 'dosyaYok'=>n, 'ornek'=>[...]]
   */
  public static function coz(string $metin, string $kok, array $protoVnums = []): array
  {
    $idx = self::dosyaIndeksi($kok);
    $kayit = []; $listede = 0; $dosyaYok = 0; $ornek = [];
    foreach (preg_split('/\r\n|\n|\r/', self::utf8($metin)) as $satir) {
      $p = explode("\t", $satir);
      if (count($p) < 3 || !ctype_digit(trim($p[0]))) { continue; }
      $vnum = (int) trim($p[0]);
      $listede++;
      $yol = str_replace('\\', '/', trim($p[2]));
      $ad  = strtolower(preg_replace('/\.[A-Za-z0-9]+$/', '', basename($yol))) . '.png';
      if ($ad === '.png') { continue; }
      if (isset($idx[$ad])) {
        $kayit[$vnum] = $idx[$ad];
      } elseif (isset($idx[sprintf('%05d', $vnum) . '.png'])) {
        $kayit[$vnum] = $idx[sprintf('%05d', $vnum) . '.png'];
      } elseif (isset($idx[$vnum . '.png'])) {
        $kayit[$vnum] = $idx[$vnum . '.png'];
      } else {
        $dosyaYok++;
        if (count($ornek) < 10) { $ornek[] = $vnum . ':' . $ad; }
        $kayit[$vnum] = 'item/' . $ad; // dosya sonradan ikon.zip ile gelirse eslesir
      }
    }
    foreach ($protoVnums as $v) {
      $v = (int) $v;
      if (isset($kayit[$v])) { continue; }
      $kayit[$v] = $idx[sprintf('%05d', $v) . '.png'] ?? ($idx[$v . '.png'] ?? ($idx['dummy.png'] ?? ('item/' . $v . '.png')));
    }
    return ['kayit' => $kayit, 'listede' => $listede, 'dosyaYok' => $dosyaYok, 'ornek' => $ornek];
  }

  /** item_icon tablosunu yeniden yazar (toplu insert) */
  public static function yaz($db, array $kayit): int
  {
    $db->table('item_icon')->truncate();
    $buf = []; $n = 0;
    foreach ($kayit as $vnum => $icon) {
      $buf[] = ['vnum' => $vnum, 'icon' => $icon];
      if (count($buf) >= 500) { $db->table('item_icon')->insertBatch($buf); $n += count($buf); $buf = []; }
    }
    if ($buf) { $db->table('item_icon')->insertBatch($buf); $n += count($buf); }
    return $n;
  }
}
