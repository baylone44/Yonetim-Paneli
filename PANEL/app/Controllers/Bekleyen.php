<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\BekleyenIslem;

/**
 * Merkezi "Bekleyen Islemler" uclari (yalnizca tam yetkili yonetici).
 *  GET  Bekleyen/Liste  -> {ok, sayi, liste[]}
 *  GET  Bekleyen/Sayi   -> {ok, sayi}
 *  POST Bekleyen/Gonder -> toplu "Sunucuya Gonder"
 *  POST Bekleyen/Cikar  -> id (listeden cikar, sunucuya gonderilmez)
 */
class Bekleyen extends BaseController
{
  public function __construct()
  {
    if (!session('user_id')) {
      header('Content-Type: application/json; charset=utf-8');
      http_response_code(401);
      echo json_encode(['ok' => false, 'error' => 'Oturum yok']);
      exit;
    }
  }

  private function yetkili(): bool
  {
    return (bool) session('is_admin');
  }

  private function json(array $d, int $kod = 200)
  {
    $d['csrf_name'] = csrf_token();
    $d['csrf_hash'] = csrf_hash();
    return $this->response->setStatusCode($kod)->setJSON($d);
  }

  public function Liste()
  {
    if (!$this->yetkili()) return $this->json(['ok' => false, 'error' => 'Yetki yok'], 403);
    try {
      $liste = BekleyenIslem::Liste();
    } catch (\Throwable $e) {
      log_message('error', 'Bekleyen liste: ' . $e->getMessage());
      return $this->json(['ok' => false, 'error' => 'Liste okunamadı'], 500);
    }
    return $this->json(['ok' => true, 'sayi' => count($liste), 'liste' => $liste]);
  }

  public function Sayi()
  {
    if (!$this->yetkili()) return $this->json(['ok' => false, 'sayi' => 0], 403);
    return $this->json(['ok' => true, 'sayi' => BekleyenIslem::Say()]);
  }

  public function Gonder()
  {
    if (!$this->yetkili()) return $this->json(['ok' => false, 'error' => 'Yetki yok'], 403);
    if (strtolower($this->request->getMethod()) !== 'post') return $this->json(['ok' => false, 'error' => 'Yalnızca POST'], 405);
    $uid = (int) session('user_id');
    $sonuc = BekleyenIslem::HepsiniGonder();
    LogAdd('Bekleyen işlemler toplu sunucuya gönderme: ' . $sonuc['msg'], 'Anasayfa/Index', $uid);
    $sonuc['sayi'] = BekleyenIslem::Say();
    $sonuc['error'] = $sonuc['ok'] ? null : $sonuc['msg'];
    return $this->json($sonuc);
  }

  public function Cikar()
  {
    if (!$this->yetkili()) return $this->json(['ok' => false, 'error' => 'Yetki yok'], 403);
    if (strtolower($this->request->getMethod()) !== 'post') return $this->json(['ok' => false, 'error' => 'Yalnızca POST'], 405);
    $id = (int) $this->request->getPost('id');
    $ok = $id > 0 && BekleyenIslem::Cikar($id);
    if ($ok) LogAdd('Bekleyen işlem listeden çıkarıldı (#' . $id . ')', 'Anasayfa/Index', (int) session('user_id'));
    return $this->json(['ok' => $ok, 'sayi' => BekleyenIslem::Say(), 'error' => $ok ? null : 'Kayıt bulunamadı']);
  }
}
