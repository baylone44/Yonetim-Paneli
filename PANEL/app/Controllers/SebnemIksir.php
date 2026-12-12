<?php

namespace App\Controllers;

use App\Libraries\Tur2;

/**
 * Sebnem & Iksir Yonetimi: liste, deger/sure/fiyat duzenleme (item_proto + txt + RELOAD p, blend.txt)
 * ve oyuncunun deposuna tam set gonderme. Ayrintilar: SebnemIksir_model.
 */
class SebnemIksir extends Tur2Base
{
  protected $yetkiGor = 'esyaGorebilsin';
  protected $yetkiDuz = 'esyaDuzenleyebilsin';

  private function gonderebilir(): bool
  {
    return Tur2::yetki('karakterEsyaGonderebilsin');
  }

  private function model()
  {
    return model('SebnemIksir_model');
  }

  public function Index()
  {
    if ($r = $this->sayfaKapisi()) { return $r; }
    $m = \App\Models\SebnemIksir_model::class;
    return $this->sayfa('SebnemIksir', [
      'canEdit' => $this->duzenleyebilir(),
      'canSend' => $this->gonderebilir(),
      'gruplar' => $m::gruplar(),
      'setler'  => $m::setler(),
    ]);
  }

  public function Liste()
  {
    if ($r = $this->ajaxKapisi(false, false)) { return $r; }
    try {
      return $this->js(['ok' => true] + $this->model()->liste());
    } catch (\Throwable $e) {
      return $this->hata('Oyun veritabanına erişilemedi: ' . $e->getMessage(), 500);
    }
  }

  public function Kaydet()
  {
    if ($r = $this->ajaxKapisi(true)) { return $r; }
    $vnum = (int) $this->request->getPost('vnum');
    try {
      $s = $this->model()->kaydet($vnum, (array) $this->request->getPost());
    } catch (\Throwable $e) {
      return $this->hata('Kaydedilemedi: ' . $e->getMessage(), 500);
    }
    if ($s['ok']) { LogAdd('Şebnem/İksir kaydedildi: ' . $vnum, 'SebnemIksir/Index', session('user_id')); }
    return $this->js($s);
  }

  public function KarakterAra()
  {
    if (!$this->gonderebilir()) { return $this->hata('Yetkiniz yok', 403); }
    $q = trim((string) $this->request->getGet('q'));
    return $this->js(['ok' => true, 'liste' => $q === '' ? [] : $this->model()->karakterAra($q)]);
  }

  public function SetGonder()
  {
    if (!$this->gonderebilir()) { return $this->hata('Yetkiniz yok', 403); }
    if (strtolower($this->request->getMethod()) !== 'post') { return $this->hata('Yalnızca POST', 405); }
    $p = $this->request;
    try {
      $s = $this->model()->setGonder(trim((string) $p->getPost('karakter')), (string) $p->getPost('set'),
        (string) $p->getPost('hedef'), (int) $p->getPost('kademe'), (int) $p->getPost('adet'));
    } catch (\Throwable $e) {
      return $this->hata('Gönderilemedi: ' . $e->getMessage(), 500);
    }
    return $this->js($s);
  }
}
