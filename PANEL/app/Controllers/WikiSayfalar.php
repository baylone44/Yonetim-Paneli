<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class WikiSayfalar extends BaseController
{
  public $viewFolder = 'WikiSayfalar';
  private $m;
  private $wy;

  public function __construct()
  {
    $this->m = model('WikiSayfalar_model');
    $this->wy = model('WikiYonetimi_model');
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

  private function back(string $msg, bool $ok, int $id = 0)
  {
    session()->setFlashdata('wsMsg', ($ok ? 'OK|' : 'ERR|') . $msg);
    return redirect()->to(base_url('WikiSayfalar/Index') . ($id ? '?s=' . $id : ''));
  }

  private function guard()
  {
    if (!$this->isAdmin()) { return redirect()->to(base_url('YetkisizErisim')); }
    return null;
  }

  public function Index()
  {
    $header = ConstantHeader();
    if ($r = $this->guard()) { return $r; }
    $sel = (int) $this->request->getGet('s');
    if (!$this->m->Has($sel)) { $sel = 0; }
    $cfg = $this->wy->Load();
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'pages' => \App\Models\WikiSayfalar_model::PAGES,
      'menu' => \App\Models\WikiSayfalar_model::MENU,
      'status' => $this->m->Status(),
      'hidden' => $cfg['pages'],
      'sel' => $sel,
      'text' => $sel ? $this->m->Read($sel) : '',
      'backups' => $sel ? $this->m->Backups($sel) : [],
      'msg' => (string) session()->getFlashdata('wsMsg'),
      'hasBanner' => $sel ? is_file(WRITEPATH . 'wiki/banners/sayfa' . $sel . '.tga') : false,
    ]));
  }

  /** Menude gorunecek/gizlenecek sayfalar */
  public function MenuKaydet()
  {
    if ($r = $this->guard()) { return $r; }
    if (strtolower($this->request->getMethod()) !== 'post') { return $this->back('Yalnızca POST', false); }
    $shown = (array) $this->request->getPost('goster');
    $hide = [];
    foreach (array_keys(\App\Models\WikiSayfalar_model::MENU) as $k) {
      if (!in_array($k, $shown, true)) { $hide[] = $k; }
    }
    $d = $this->wy->Load();
    $d['pages'] = $hide;
    $res = $this->wy->Save($d);
    if (!$res['ok']) { return $this->back($res['msg'], false); }
    $msg = 'Menü kaydedildi.';
    if ($this->request->getPost('yayinla')) {
      $p = $this->wy->Publish();
      $msg .= $p['ok'] ? ' Oyunculara yayınlandı.' : ' Yayın hatası: ' . $p['msg'];
      if (!$p['ok']) { return $this->back($msg, false); }
    }
    if (function_exists('LogAdd')) { LogAdd('Wiki menusu guncellendi', 'WikiSayfalar/Index', session('user_id')); }
    return $this->back($msg, true);
  }

  /** Sayfa metnini kaydet (+ afis, + yayin) */
  public function SayfaKaydet()
  {
    if ($r = $this->guard()) { return $r; }
    if (strtolower($this->request->getMethod()) !== 'post') { return $this->back('Yalnızca POST', false); }
    $id = (int) $this->request->getPost('id');
    if (!$this->m->Has($id)) { return $this->back('Geçersiz sayfa', false); }
    $text = (string) $this->request->getPost('text');
    $banner = trim((string) $this->request->getPost('banner'));
    $msg = '';
    if ($banner !== '') {
      $b = $this->m->Banner($id, $banner);
      if (!$b['ok']) { return $this->back($b['msg'], false, $id); }
      $lines = preg_split('/\r?\n/', $text);
      if ($lines && stripos($lines[0], '[banner_img=') === 0) { array_shift($lines); }
      array_unshift($lines, $b['token']);
      $text = implode("\n", $lines);
      $msg .= 'Afiş üretildi ve yayınlandı. ';
    }
    if (!$this->m->SaveText($id, $text)) { return $this->back('Dosya yazılamadı', false, $id); }
    $msg .= 'Metin kaydedildi.';
    if ($this->request->getPost('yayinla')) {
      $p = $this->m->Publish($id, str_replace(["\r\n", "\r"], "\n", $text));
      if (!$p['ok']) { return $this->back($msg . ' Yayın hatası: ' . $p['msg'], false, $id); }
      $msg .= ' Oyunculara yayınlandı.';
    }
    if (function_exists('LogAdd')) { LogAdd('Wiki sayfasi guncellendi: ' . $id, 'WikiSayfalar/Index', session('user_id')); }
    return $this->back($msg, true, $id);
  }

  /** Uretilmis afis onizlemesi */
  public function Afis()
  {
    if (!$this->isAdmin()) { return $this->response->setStatusCode(403); }
    $id = (int) $this->request->getGet('s');
    $f = WRITEPATH . 'wiki/banners/sayfa' . $id . '.tga';
    if (!$this->m->Has($id) || !is_file($f)) { return $this->response->setStatusCode(404); }
    return $this->response->setContentType('image/jpeg')->setBody((string) file_get_contents($f));
  }

  public function GeriYukle()
  {
    if ($r = $this->guard()) { return $r; }
    if (strtolower($this->request->getMethod()) !== 'post') { return $this->back('Yalnızca POST', false); }
    $id = (int) $this->request->getPost('id');
    $ok = $this->m->Has($id) && $this->m->Restore($id, (string) $this->request->getPost('name'));
    return $this->back($ok ? 'Yedek editöre yüklendi (yayınlamak için tekrar Kaydet ve Yayınla deyin).' : 'Yedek geri yüklenemedi', $ok, $id);
  }
}
