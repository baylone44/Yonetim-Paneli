<?php
namespace App\Controllers;

use App\Libraries\OyunKonsept;
use App\Libraries\Tur2;

/**
 * Oyun Yapisi & Akilli Drop Donusturucu (1-99 / 1-105 / 1-120 / Ozel). Canli oyunu etkiledigi icin yalnizca tam yetkili yonetici.
 */
class OyunKonsepti extends Tur2Base
{
  protected function gorebilir(): bool
  {
    return Tur2::yonetici();
  }

  protected function duzenleyebilir(): bool
  {
    return Tur2::yonetici();
  }

  public function Index()
  {
    if ($r = $this->sayfaKapisi()) { return $r; }
    return $this->sayfa('OyunKonsepti', []);
  }

  public function Veri()
  {
    if ($r = $this->ajaxKapisi(false, false)) { return $r; }
    try {
      $pr = OyunKonsept::profiller();
      $pr['ozel'] = OyunKonsept::ozel();
      $kat = [];
      foreach (OyunKonsept::kategoriler() as $k => $d) {
        $kat[$k] = ['ad' => $d['ad'], 'prob' => $d['prob']];
      }
      return $this->js(['ok' => true, 'profiller' => $pr, 'kategoriler' => $kat, 'bayraklar' => OyunKonsept::bayrakAdlari(),
        'hedefler' => OyunKonsept::hedefler(), 'durum' => OyunKonsept::durum(), 'gecmis' => OyunKonsept::gecmis()]);
    } catch (\Throwable $e) {
      return $this->hata('Veri okunamadı: ' . $e->getMessage(), 500);
    }
  }

  private function secenek(): array
  {
    $h = $this->request->getPost('hedef');
    $hedef = [];
    foreach (array_keys(OyunKonsept::hedefler()) as $t) {
      $hedef[$t] = is_array($h) && !empty($h[$t]) ? 1 : 0;
    }
    $p = $this->request->getPost('prob');
    $hx = $this->request->getPost('haric');
    return [
      'hedef' => $hedef,
      'prob' => is_array($p) ? array_map('floatval', $p) : [],
      'haric' => is_array($hx) ? array_map('intval', $hx) : [],
      'special' => $this->request->getPost('special') ? 1 : 0,
    ];
  }

  private function konseptAnahtari(): string
  {
    $k = (string) $this->request->getPost('konsept');
    return in_array($k, ['99', '105', '120', 'ozel'], true) ? $k : '';
  }

  public function Onizle()
  {
    if ($r = $this->ajaxKapisi(false)) { return $r; }
    $k = $this->konseptAnahtari();
    if ($k === '') { return $this->hata('Geçersiz konsept'); }
    try {
      return $this->js(OyunKonsept::onizle($k, $this->secenek()));
    } catch (\Throwable $e) {
      return $this->hata('Önizleme hazırlanamadı: ' . $e->getMessage(), 500);
    }
  }

  public function Uygula()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $k = $this->konseptAnahtari();
    if ($k === '') { return $this->hata('Geçersiz konsept'); }
    try {
      $s = OyunKonsept::uygula($k, $this->secenek());
    } catch (\Throwable $e) {
      return $this->hata('Uygulama başarısız: ' . $e->getMessage(), 500);
    }
    return $this->js($s, !empty($s['ok']) ? 200 : 500);
  }

  public function GeriDon()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    try {
      $s = OyunKonsept::geriDon((int) $this->request->getPost('id'));
    } catch (\Throwable $e) {
      return $this->hata('Geri dönüş başarısız: ' . $e->getMessage(), 500);
    }
    return $this->js($s, !empty($s['ok']) ? 200 : 500);
  }

  public function OzelKaydet()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $s = OyunKonsept::ozelKaydet([
      'ad' => $this->request->getPost('ad'),
      'max' => $this->request->getPost('max'),
      'bayrak' => $this->request->getPost('bayrak') ?: [],
      'oran' => $this->request->getPost('oran') ?: [],
      'kat' => $this->request->getPost('kat') ?: [],
      'prob' => $this->request->getPost('prob') ?: [],
    ]);
    if (!empty($s['ok'])) { LogAdd('Özel oyun konsepti şablonu kaydedildi', 'OyunKonsepti', session('user_id')); }
    return $this->js($s, !empty($s['ok']) ? 200 : 400);
  }
}
