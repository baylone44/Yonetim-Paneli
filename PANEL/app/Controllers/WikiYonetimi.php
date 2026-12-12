<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class WikiYonetimi extends BaseController
{
  public $viewFolder = 'WikiYonetimi';
  public $model = null;

  public function __construct()
  {
    $this->model = model('WikiYonetimi_model');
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

  private function json($ok, $msg, array $extra = [])
  {
    return $this->response->setJSON(['ok' => $ok, 'msg' => $msg, 'csrf' => csrf_hash()] + $extra);
  }

  private function guardPost()
  {
    if (!$this->isAdmin()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetki yok']); }
    if (strtolower($this->request->getMethod()) !== 'post') { return $this->response->setStatusCode(405)->setJSON(['ok' => false, 'msg' => 'Yalnizca POST']); }
    return null;
  }

  public function Index()
  {
    $header = ConstantHeader();
    if (!$this->isAdmin()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $data = $this->model->Load();
    $names = ['item' => [], 'mob' => []];
    $err = '';
    try {
      $ci = []; $cm = [];
      foreach ($data['chests'] as $rows) { foreach ($rows as $r) { $ci[] = $r[0]; $cm[] = $r[1]; } }
      $names['item'] = $this->model->Names('item', array_merge($ci, $data['lists']['hideitem']));
      $names['mob'] = $this->model->Names('mob', array_merge($cm, $data['lists']['eventboss'], $data['lists']['hidemonster'], $data['lists']['showmonster']));
    } catch (\Throwable $e) {
      log_message('error', 'WikiYonetimi isimler: ' . $e->getMessage());
      $err = 'Eşya/canavar adları okunamadı; yalnızca numaralar gösterilecek.';
    }
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'data' => $data,
      'names' => $names,
      'chestTypes' => \App\Models\WikiYonetimi_model::CHEST_TYPES,
      'backups' => $this->model->Backups(),
      'error' => $err,
    ]));
  }

  /** Kaydet (ve istenirse oyunculara yayinla) */
  public function Kaydet()
  {
    if ($r = $this->guardPost()) { return $r; }
    $raw = (string) $this->request->getPost('data');
    $in = json_decode($raw, true);
    if (!is_array($in)) { return $this->json(false, 'Veri okunamadi'); }
    $clean = $this->model->Sanitize($in);
    if (!isset($in['pages'])) { $clean['pages'] = $this->model->Load()['pages']; }
    $res = $this->model->Save($clean);
    if (!$res['ok']) { return $this->json(false, $res['msg']); }
    $msg = 'Kaydedildi.';
    $version = '';
    if ((string) $this->request->getPost('publish') === '1') {
      $p = $this->model->Publish();
      if (!$p['ok']) { return $this->json(false, 'Kaydedildi ama oyunculara yayınlanamadı: ' . $p['msg']); }
      $msg = 'Kaydedildi ve oyunculara yayınlandı (sürüm ' . $p['version'] . ').';
      $version = $p['version'];
    }
    if (function_exists('LogAdd')) { LogAdd('Wiki ayarlari kaydedildi' . ($version ? ' + yayinlandi ' . $version : ''), 'WikiYonetimi/Index', session('user_id')); }
    return $this->json(true, $msg, ['version' => $version]);
  }

  /** Oyunculara yayinlanan (Otopack) wiki_config.txt dosyasini indirir; yoksa kayitli olani. */
  public function Indir()
  {
    if (!$this->isAdmin()) { return $this->response->setStatusCode(403)->setBody('Yetkisiz'); }
    $f = FCPATH . 'otopack' . DIRECTORY_SEPARATOR . 'wiki' . DIRECTORY_SEPARATOR . 'wiki_config.txt';
    if (!is_file($f)) { $f = $this->model->File(); }
    if (!is_file($f)) { return $this->response->setStatusCode(404)->setBody('Dosya yok'); }
    return $this->response->download($f, null)->setFileName('wiki_config.txt');
  }

  public function GeriYukle()
  {
    if ($r = $this->guardPost()) { return $r; }
    $res = $this->model->Restore((string) $this->request->getPost('name'));
    if ($res['ok'] && function_exists('LogAdd')) { LogAdd('Wiki yedegi geri yuklendi', 'WikiYonetimi/Index', session('user_id')); }
    return $this->json($res['ok'], $res['msg']);
  }

  /** Ad/vnum arama (ac-kapa yok, yalniz okuma) */
  public function Ara()
  {
    if (!$this->isAdmin()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false]); }
    $type = $this->request->getGet('t') === 'mob' ? 'mob' : 'item';
    try {
      $rows = $this->model->Search($type, (string) $this->request->getGet('q'));
    } catch (\Throwable $e) {
      return $this->response->setJSON(['ok' => false, 'rows' => []]);
    }
    return $this->response->setJSON(['ok' => true, 'rows' => $rows], true);
  }
}
