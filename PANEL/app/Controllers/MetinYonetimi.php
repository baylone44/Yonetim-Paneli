<?php
namespace App\Controllers;

use App\Libraries\Tur2;
use App\Libraries\Tur3;

/**
 * Metin Yonetimi: metin tasi genel dusme sansi, +0/+1/+2/+3/+4 dagilimi ve metinlerden dusecek taslar.
 * Uygulama: player.drop_default (Mob Drop ile ayni tablo) + drop yenileme bayragi -> oyun rebootsuz okur.
 */
class MetinYonetimi extends Tur2Base
{
  protected $yetkiGor = 'metinYonetimiGorebilsin';
  protected $yetkiDuz = 'metinYonetimiDuzenleyebilsin';

  public function Index()
  {
    if ($r = $this->sayfaKapisi()) { return $r; }
    return $this->sayfa('MetinYonetimi', ['canEdit' => $this->duzenleyebilir()]);
  }

  public function Veri()
  {
    if ($r = $this->ajaxKapisi(false, false)) { return $r; }
    try {
      $ayar = Tur3::metinAyar();
      $aday = Tur3::metinTasAdaylari();
      $metin = Tur3::metinler();
      $adMap = array_column($aday, null, 'vnum');
      $sec = [];
      foreach ($ayar['tas'] as $v) {
        $sec[] = $adMap[$v] ?? ['vnum' => $v, 'ad' => '(bilinmeyen taş)', 'ikon' => Tur2::ikonUrl($v)];
      }
      $db = Tur2::oyunDb();
      $mevcut = (int) $db->query('SELECT COUNT(*) n FROM player.drop_default d JOIN player.mob_proto m ON m.vnum=d.mob_vnum JOIN player.item_proto i ON i.vnum=d.item_vnum WHERE m.type=2 AND i.type=10 AND i.subtype=0')->getRow()->n;
    } catch (\Throwable $e) {
      return $this->hata('Oyun veritabanına erişilemedi: ' . $e->getMessage(), 500);
    }
    return $this->js(['ok' => true, 'ayar' => $ayar, 'aday' => $aday, 'secili' => $sec, 'metinler' => $metin, 'mevcut_satir' => $mevcut]);
  }

  private function girdi(): array
  {
    $g = [];
    for ($i = 0; $i <= 4; $i++) {
      $g[$i] = (float) str_replace(',', '.', (string) $this->request->getPost('g' . $i));
    }
    $tas = $this->request->getPost('tas');
    $tas = array_values(array_unique(array_map('intval', is_array($tas) ? $tas : [])));
    return [(float) str_replace(',', '.', (string) $this->request->getPost('sans')), $g, $tas];
  }

  public function Kaydet()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    [$sans, $g, $tas] = $this->girdi();
    if ($h = Tur3::metinDogrula($sans, $g, $tas)) { return $this->hata($h); }
    Tur3::ayarYaz('panel_metin_ayar', 'genel_sans', (string) $sans);
    for ($i = 0; $i <= 4; $i++) { Tur3::ayarYaz('panel_metin_ayar', 'g' . $i, (string) $g[$i]); }
    $db = Tur2::panelDb();
    $db->query('DELETE FROM panel_metin_tas');
    foreach ($tas as $s => $v) { $db->query('INSERT INTO panel_metin_tas (vnum,sira) VALUES (?,?)', [$v, $s]); }
    LogAdd('Metin yönetimi ayarları kaydedildi', 'MetinYonetimi', session('user_id'));
    return $this->js(['ok' => true, 'mesaj' => 'Ayarlar kaydedildi (oyuna yazmak için "Oyuna Uygula" kullanın)']);
  }

  /** POST metin[] (bos = tum metinler) */
  public function Uygula()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $ayar = Tur3::metinAyar();
    if ($h = Tur3::metinDogrula($ayar['sans'], $ayar['dagilim'], $ayar['tas'])) { return $this->hata($h); }
    $m = $this->request->getPost('metin');
    $m = is_array($m) ? array_map('intval', $m) : [];
    $tum = array_column(Tur3::metinler(), 'vnum');
    $m = $m ? array_values(array_intersect($m, $tum)) : $tum;
    try {
      $s = Tur3::metinUygula($ayar, $m);
    } catch (\Throwable $e) {
      return $this->hata('Uygulama başarısız: ' . $e->getMessage(), 500);
    }
    LogAdd('Metin taş düşmeleri oyuna uygulandı: ' . $s['mesaj'], 'MetinYonetimi', session('user_id'));
    return $this->js($s);
  }

  public function GeriAl()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    try {
      $s = Tur3::metinGeriAl();
    } catch (\Throwable $e) {
      return $this->hata('Geri alma başarısız: ' . $e->getMessage(), 500);
    }
    LogAdd('Metin taş düşmeleri geri alındı', 'MetinYonetimi', session('user_id'));
    return $this->js($s);
  }
}
