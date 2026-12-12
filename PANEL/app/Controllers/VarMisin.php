<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class VarMisin extends BaseController
{
  public $viewFolder = 'VarMisin';
  public $model = null;

  public function __construct()
  {
    $this->model = model('VarMisin_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function isAdmin()
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  private function canView()
  {
    return $this->isAdmin()
      || IsAllowedViewModule('etkinlikGorebilsin')
      || IsAllowedViewModule('etkinlikDuzenleyebilsin');
  }

  private function canEdit()
  {
    return $this->isAdmin() || IsAllowedViewModule('etkinlikDuzenleyebilsin');
  }

  public function Index()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $error = '';
    $data = ['prizes' => \App\Models\VarMisin_model::DEFAULT_PRIZES, 'min' => 50, 'max' => 500];
    $open = null;
    try {
      $db = \Config\Database::connect('metin2');
      $data = $this->model->Get($db);
      $sk = model('SistemKontrol_model');
      $st = $sk->State($db);
      $open = isset($st['deal_or_no_deal']) ? (bool) $st['deal_or_no_deal']['open'] : null;
    } catch (\Throwable $e) {
      log_message('error', 'VarMisin okuma: ' . $e->getMessage());
      $error = 'Oyun veritabani okunamadi.';
    }
    return view($this->viewFolder . '/Index', array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'data' => $data,
      'open' => $open,
      'canEdit' => $this->canEdit(),
      'isAdmin' => $this->isAdmin(),
      'error' => $error,
    ]));
  }

  public function Kaydet()
  {
    if (!$this->canEdit()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->response->setStatusCode(405)->setJSON(['ok' => false, 'msg' => 'Yalnizca POST']);
    }
    $raw = $this->request->getPost('prizes');
    $prizes = [];
    if (is_array($raw)) {
      foreach ($raw as $v) {
        $prizes[] = (int) $v;
      }
    }
    $min = (int) $this->request->getPost('min');
    $max = (int) $this->request->getPost('max');
    try {
      $db = \Config\Database::connect('metin2');
      $res = $this->model->Save($db, $prizes, $min, $max);
    } catch (\Throwable $e) {
      log_message('error', 'VarMisin kaydet: ' . $e->getMessage());
      return $this->response->setJSON(['ok' => false, 'msg' => 'Veritabani hatasi.']);
    }
    if ($res['ok'] && function_exists('LogAdd')) {
      LogAdd('Var misin Yok musun ayarlari guncellendi', 'VarMisin/Index', session('user_id'));
    }
    return $this->response->setJSON($res);
  }
}
