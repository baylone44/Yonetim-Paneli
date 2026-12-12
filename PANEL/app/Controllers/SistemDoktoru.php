<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\SistemDoktoru as Doktor;

/**
 * AI Sistem Doktoru AJAX uc noktalari. Yalniz tam yetkili yonetici (is_admin); yalniz POST + CSRF.
 *   POST SistemDoktoru/Tara   bolum=sunucu|panel_db|oyun_db|api|log
 *   POST SistemDoktoru/Onar   id=<onarim>
 *   POST SistemDoktoru/Sohbet mesaj=<metin>
 */
class SistemDoktoru extends BaseController
{
  public function __construct()
  {
    if (!session('user_id')) {
      header('Content-Type: application/json; charset=utf-8', true, 401);
      echo json_encode(['ok' => false, 'mesaj' => 'Oturum yok']);
      exit;
    }
  }

  private function isAdmin(): bool
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  private function reddet(): ?\CodeIgniter\HTTP\ResponseInterface
  {
    if (!$this->isAdmin()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'mesaj' => 'Yetki yok']);
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->response->setStatusCode(405)->setJSON(['ok' => false, 'mesaj' => 'Yalnızca POST']);
    }
    return null;
  }

  private function ctx(): array
  {
    return [
      'host'   => (string) $this->request->getServer('HTTP_HOST'),
      'https'  => $this->request->isSecure(),
      'script' => (string) $this->request->getServer('SCRIPT_NAME'),
    ];
  }

  public function Tara()
  {
    if ($r = $this->reddet()) { return $r; }
    $bolum = (string) $this->request->getPost('bolum');
    if (!isset(Doktor::BOLUMLER[$bolum])) {
      return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'mesaj' => 'Geçersiz bölüm']);
    }
    $d = Doktor::olustur($this->ctx());
    $sonuc = $d->tara($bolum);
    $d->onbellegeYaz($sonuc);
    return $this->response->setJSON(['ok' => true, 'sonuc' => $sonuc]);
  }

  public function Onar()
  {
    if ($r = $this->reddet()) { return $r; }
    $id = (string) $this->request->getPost('id');
    $d = Doktor::olustur($this->ctx());
    $sonuc = $d->onar($id);
    if (function_exists('LogAdd')) {
      LogAdd('AI Sistem Doktoru onarım: ' . $id . ' -> ' . ($sonuc['ok'] ? 'başarılı' : 'başarısız'), 'Ayarlar/AiDoktor', session('user_id'));
    }
    $yeni = null;
    if (!empty($sonuc['yenile']) && isset(Doktor::BOLUMLER[$sonuc['yenile']])) {
      $yeni = $d->tara($sonuc['yenile']);
      $d->onbellegeYaz($yeni);
    }
    return $this->response->setJSON(['ok' => (bool) $sonuc['ok'], 'mesaj' => $sonuc['mesaj'], 'sonuc' => $yeni]);
  }

  public function Sohbet()
  {
    if ($r = $this->reddet()) { return $r; }
    $mesaj = (string) $this->request->getPost('mesaj');
    $res = Doktor::olustur($this->ctx())->sohbet($mesaj);
    return $this->response->setJSON(['ok' => true, 'cevap' => $res['cevap'], 'kaynak' => $res['kaynak'], 'not' => $res['not']]);
  }
}
