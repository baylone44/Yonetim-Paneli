<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class SistemKontrol extends BaseController
{
  public $viewFolder = 'SistemKontrol';
  public $model = null;

  public function __construct()
  {
    $this->model = model('SistemKontrol_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  /** Canli oyunu etkiledigi icin yalnizca tam yetkili yonetici. */
  private function isAdmin()
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  public function Index()
  {
    $header = ConstantHeader();
    if (!$this->isAdmin()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $state = [];
    $error = '';
    try {
      $state = $this->model->State(\Config\Database::connect('metin2'));
    } catch (\Throwable $e) {
      log_message('error', 'SistemKontrol okuma: ' . $e->getMessage());
      $error = 'Oyun veritabani okunamadi. Durumlar gosterilemiyor.';
    }
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'groups' => $this->model->Groups(),
      'state' => $state,
      'error' => $error,
    ]));
  }

  public function Degistir()
  {
    if (!$this->isAdmin()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->response->setStatusCode(405)->setJSON(['ok' => false, 'msg' => 'Yalnizca POST']);
    }
    $flag = (string) $this->request->getPost('flag');
    $open = (string) $this->request->getPost('open');
    if (!$this->model->Find($flag) || ($open !== '0' && $open !== '1')) {
      return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'msg' => 'Gecersiz istek']);
    }
    try {
      $db = \Config\Database::connect('metin2');
      // Once okuma dene: veritabani erisilemiyorsa canli oyuna komut gonderme.
      $this->model->ReadValues($db);
      $res = $this->model->SetSystem($db, $flag, $open === '1');
      $res['state'] = $this->model->State($db);
    } catch (\Throwable $e) {
      log_message('error', 'SistemKontrol degistir: ' . $e->getMessage());
      return $this->response->setJSON(['ok' => false, 'msg' => 'Veritabani hatasi. Durumu sayfayi yenileyerek kontrol edin.']);
    }
    if ($res['ok'] && function_exists('LogAdd')) {
      LogAdd('Sistem Ac/Kapat: ' . $flag . ' -> ' . ($open === '1' ? 'acik' : 'kapali'), 'SistemKontrol/Index', session('user_id'));
    }
    return $this->response->setJSON($res);
  }
}
