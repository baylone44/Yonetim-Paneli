<?php
namespace App\Models;

use CodeIgniter\Model;

/**
 * Wiki sayfa metinleri, menu gorunurlugu ve afis uretimi.
 * Metinler: writable/wiki/pages/<id>.txt (UTF-8). Oyuncuya cp1254 olarak
 * "locale/tr/wiki/<yol>" adiyla Otopack uzerinden gider.
 */
class WikiSayfalar_model extends Model
{
  /** sayfa id => [etiket, wiki altindaki dosya yolu] */
  const PAGES = [
    2  => ['Sistemler: Biyolog', 'systems/biologist.txt'],
    3  => ['Sistemler: Simya', 'systems/alchemy.txt'],
    4  => ['Sistemler: Nadir Bonus', 'systems/bonus67.txt'],
    5  => ['Sistemler: Kostüm', 'systems/costume.txt'],
    6  => ['Sistemler: Petler', 'systems/pets.txt'],
    8  => ['Sistemler: Güçlendirici', 'systems/boosters.txt'],
    9  => ['Zindan: Şeytan Kulesi', 'dungeon/devil.txt'],
    10 => ['Zindan: Örümcek Baronesi', 'dungeon/spider.txt'],
    11 => ['Zindan: Beran-Setaou', 'dungeon/dragon.txt'],
    12 => ['Zindan: Katakomb', 'dungeon/catacomb.txt'],
    13 => ['Zindan: Kar Zindanı', 'dungeon/nemere.txt'],
    14 => ['Zindan: Alev Zindanı', 'dungeon/razador.txt'],
    15 => ['Zindan: Jotun', 'dungeon/jotun.txt'],
    16 => ['Zindan: Hydra', 'dungeon/hydra.txt'],
    18 => ['Zindan: Meley', 'dungeon/meley.txt'],
    19 => ['Zindan: Akzadur', 'dungeon/akzadur.txt'],
    21 => ['Etkinlikler', 'events.txt'],
    23 => ['Sunucu Kuralları', 'gamerules.txt'],
  ];

  /** menu argumani => etiket (gizlenebilir girdiler) */
  const MENU = [
    'Equipment#0' => 'Eşyalar: Silahlar', 'Equipment#1' => 'Eşyalar: Zırhlar', 'Equipment#2' => 'Eşyalar: Miğferler',
    'Equipment#3' => 'Eşyalar: Kalkanlar', 'Equipment#4' => 'Eşyalar: Küpeler', 'Equipment#5' => 'Eşyalar: Bilezikler',
    'Equipment#6' => 'Eşyalar: Kolyeler', 'Equipment#7' => 'Eşyalar: Ayakkabılar',
    'Costume#0' => 'Kostüm: Silah Görünümü', 'Costume#1' => 'Kostüm: Vücut', 'Costume#2' => 'Kostüm: Saç', 'Costume#3' => 'Kostüm: Kuşak',
    'Mount#5' => 'Binek',
    'Chests#1' => 'Sandıklar: Zindan', 'Chests#2' => 'Sandıklar: Diğer',
    'Bosses#0' => 'Boss\'lar', 'Monster#0' => 'Canavarlar', 'Metinstone#0' => 'Metin Taşları',
    'System#2' => 'Sistemler: Biyolog', 'System#3' => 'Sistemler: Simya', 'System#4' => 'Sistemler: Nadir Bonus',
    'System#5' => 'Sistemler: Kostüm', 'System#6' => 'Sistemler: Petler', 'System#8' => 'Sistemler: Güçlendirici',
    'System#9' => 'Zindan: Şeytan Kulesi', 'System#10' => 'Zindan: Örümcek Baronesi', 'System#11' => 'Zindan: Beran-Setaou',
    'System#12' => 'Zindan: Katakomb', 'System#13' => 'Zindan: Kar Zindanı', 'System#14' => 'Zindan: Alev Zindanı',
    'System#15' => 'Zindan: Jotun', 'System#16' => 'Zindan: Hydra', 'System#18' => 'Zindan: Meley', 'System#19' => 'Zindan: Akzadur',
    'System#21' => 'Etkinlikler', 'System#23' => 'Sunucu Kuralları',
  ];

  private function Base(): string
  {
    $d = WRITEPATH . 'wiki';
    foreach ([$d, $d . '/pages', $d . '/pages/yedek', $d . '/banners'] as $x) { if (!is_dir($x)) { @mkdir($x, 0777, true); } }
    return $d;
  }

  public function Has(int $id): bool { return isset(self::PAGES[$id]); }

  private function PageFile(int $id): string { return $this->Base() . '/pages/' . $id . '.txt'; }

  public function Read(int $id): string
  {
    $f = $this->PageFile($id);
    return is_file($f) ? (string) file_get_contents($f) : '';
  }

  public function Status(): array
  {
    $o = [];
    foreach (self::PAGES as $id => $_) { $o[$id] = is_file($this->PageFile($id)); }
    return $o;
  }

  public function SaveText(int $id, string $text): bool
  {
    $f = $this->PageFile($id);
    if (is_file($f)) {
      @copy($f, $this->Base() . '/pages/yedek/' . $id . '_' . date('Ymd_His') . '.txt');
      $all = glob($this->Base() . '/pages/yedek/' . $id . '_*.txt') ?: [];
      rsort($all);
      foreach (array_slice($all, 20) as $old) { @unlink($old); }
    }
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    return @file_put_contents($f, $text) !== false;
  }

  public function Backups(int $id): array
  {
    $all = glob($this->Base() . '/pages/yedek/' . $id . '_*.txt') ?: [];
    rsort($all);
    return array_map('basename', $all);
  }

  public function Restore(int $id, string $name): bool
  {
    if (!preg_match('/^' . $id . '_\d{8}_\d{6}\.txt$/', $name)) { return false; }
    $f = $this->Base() . '/pages/yedek/' . $name;
    if (!is_file($f)) { return false; }
    return $this->SaveText($id, (string) file_get_contents($f));
  }

  /** Metni cp1254'e cevirip oyunculara yayinlar. $bannerRel varsa ilk satira banner etiketi eklenir. */
  public function Publish(int $id, string $text): array
  {
    if (!$this->Has($id)) { return ['ok' => false, 'msg' => 'Gecersiz sayfa']; }
    $out = @iconv('UTF-8', 'CP1254//TRANSLIT//IGNORE', str_replace("\n", "\r\n", $text));
    if ($out === false) { return ['ok' => false, 'msg' => 'Karakter donusumu basarisiz']; }
    $tmp = tempnam(sys_get_temp_dir(), 'ws');
    file_put_contents($tmp, $out);
    $r = model('Otopack_model')->addFile($tmp, 'locale/tr/wiki/' . self::PAGES[$id][1], true);
    if (is_file($tmp)) { @unlink($tmp); }
    return ['ok' => !empty($r['ok']), 'msg' => $r['msg'] ?? ''];
  }

  /** Metinden afis uretir (560x71 JPEG, .tga adiyla). Doner: ['ok','token'=>satir] */
  public function Banner(int $id, string $text): array
  {
    $text = trim($text);
    if ($text === '' || mb_strlen($text) > 40) { return ['ok' => false, 'msg' => 'Afiş yazısı 1-40 karakter olmalı']; }
    if (!function_exists('imagettftext')) { return ['ok' => false, 'msg' => 'GD/FreeType yok']; }
    $bgFile = $this->Base() . '/banner_bg.jpg';
    $font = null;
    foreach (['C:/Windows/Fonts/georgia.ttf', 'C:/Windows/Fonts/arial.ttf'] as $c) { if (is_file($c)) { $font = $c; break; } }
    if (!is_file($bgFile) || !$font) { return ['ok' => false, 'msg' => 'Afiş arka planı/yazı tipi bulunamadı']; }
    $W = 560; $H = 71;
    $bg = imagecreatefromjpeg($bgFile);
    $size = 30.0;
    do {
      $bb = imagettfbbox($size, 0, $font, $text);
      $tw = $bb[2] - $bb[0];
      if ($tw <= 500 || $size <= 12) { break; }
      $size -= 1;
    } while (true);
    $x = 34 - $bb[0];
    $y = (int) (($H - ($bb[1] + $bb[7])) / 2 + 0) ;
    $y = (int) ($H / 2 - ($bb[7] + $bb[1]) / 2);
    $mk = function ($ox, $oy) use ($W, $H, $size, $font, $text, $x, $y) {
      $m = imagecreatetruecolor($W, $H);
      imagefill($m, 0, 0, imagecolorallocate($m, 0, 0, 0));
      imagettftext($m, $size, 0, $x + $ox, $y + $oy, imagecolorallocate($m, 255, 255, 255), $font, $text);
      return $m;
    };
    $sh = $mk(2, 3);
    imagefilter($sh, IMG_FILTER_GAUSSIAN_BLUR); imagefilter($sh, IMG_FILTER_GAUSSIAN_BLUR);
    $fg = $mk(0, 0);
    $out = imagecreatetruecolor($W, $H);
    for ($yy = 0; $yy < $H; $yy++) {
      $g = (int) max(110, min(240, 235 - ($yy - 16) * 2.6));
      for ($xx = 0; $xx < $W; $xx++) {
        $c = imagecolorat($bg, $xx, $yy);
        $r = ($c >> 16) & 255; $gg = ($c >> 8) & 255; $b = $c & 255;
        $s = (imagecolorat($sh, $xx, $yy) & 255) / 255 * 0.85;
        $r *= (1 - $s); $gg *= (1 - $s); $b *= (1 - $s);
        $m = (imagecolorat($fg, $xx, $yy) & 255) / 255;
        $r = $r * (1 - $m) + $g * $m; $gg = $gg * (1 - $m) + $g * $m; $b = $b * (1 - $m) + min(255, $g * 1.02) * $m;
        imagesetpixel($out, $xx, $yy, ((int) $r << 16) | ((int) $gg << 8) | (int) $b);
      }
    }
    $slug = 'sayfa' . $id;
    $file = $this->Base() . '/banners/' . $slug . '.tga';
    imagejpeg($out, $file, 95);
    $rel = 'ymir work/ui/game/wiki/custom/' . $slug . '.tga';
    $r = model('Otopack_model')->addFile($file, $rel, true);
    if (empty($r['ok'])) { return ['ok' => false, 'msg' => 'Afiş yayınlanamadı: ' . ($r['msg'] ?? '')]; }
    return ['ok' => true, 'msg' => 'Afiş üretildi', 'token' => '[banner_img=' . $rel . ']'];
  }
}
