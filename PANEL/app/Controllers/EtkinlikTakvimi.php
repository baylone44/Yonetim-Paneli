<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class EtkinlikTakvimi extends BaseController
{
  public $viewFolder = 'EtkinlikTakvimi';
  public $model = null;

  public function __construct()
  {
    $this->model = model('EtkinlikTakvimi_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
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
      || IsAllowedViewModule('etkinlikTakvimGorebilsin');
  }

  private function canEdit()
  {
    return $this->isAdmin()
      || IsAllowedViewModule('etkinlikDuzenleyebilsin')
      || IsAllowedViewModule('etkinlikTakvimDuzenleyebilsin');
  }

  public function Index()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = \Config\Database::connect('metin2');
    $this->model->EnsureTables($db);
    $req = \Config\Services::request();
    $year = (int)($req->getGet('y') ?: date('Y'));
    $month = (int)($req->getGet('m') ?: date('n'));
    $year = max(2020, min(2100, $year));
    $month = max(1, min(12, $month));

    $viewData = array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'canEdit' => $this->canEdit(),
      'year' => $year,
      'month' => $month,
      'rows' => $this->model->ListMonth($year, $month, $db, false),
      'allRows' => $this->model->ListAll($db),
      'icons' => $this->model->IconKeys(),
      'eventTypes' => $this->model->EventTypes(),
      'payloadPreview' => $this->model->BuildExportPayload($db, $year, $month),
    ]);
    return view($this->viewFolder.'/Index', $viewData);
  }

  public function Kaydet()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz');
    $req = \Config\Services::request();
    $db = \Config\Database::connect('metin2');
    $id = (int)$req->getPost('id');
    $data = [
      'title' => $req->getPost('title'),
      'event_day' => $req->getPost('event_day'),
      'event_month' => $req->getPost('event_month'),
      'event_year' => $req->getPost('event_year'),
      'icon_key' => $req->getPost('icon_key'),
      'tag' => $req->getPost('tag'),
      'is_x2' => $req->getPost('is_x2'),
      'status' => $req->getPost('status'),
      'note' => $req->getPost('note'),
      'event_type' => $req->getPost('event_type'),
      'start_at' => $req->getPost('start_at'),
      'end_at' => $req->getPost('end_at'),
      'empire_flag' => $req->getPost('empire_flag'),
      'channel_flag' => $req->getPost('channel_flag'),
      'value0' => $req->getPost('value0'),
      'value1' => $req->getPost('value1'),
      'value2' => $req->getPost('value2'),
      'value3' => $req->getPost('value3'),
    ];
    if (trim((string)$data['title']) === '') {
      responseResult('error', 'Baslik gerekli');
    }
    $newId = $this->model->SaveRow($data, $db, $id);
    $sync = $this->model->SyncToGame($this->model->Get($newId, $db), $db);
    LogAdd('EtkinlikTakvimi kaydet id='.$newId.' oyun='.$sync['game_id'].' '.($sync['ok'] ? 'ok' : 'HATA'), 'EtkinlikTakvimi/Index', session('user_id'));
    if (!$sync['ok']) {
      responseResult('error', 'Panelde kaydedildi ama oyuna yazılamadı: '.$sync['msg']);
    }
    responseResult('success', 'Kaydedildi. '.$sync['msg'], ['id' => $newId, 'game_id' => $sync['game_id']]);
  }

  public function Sil()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz');
    $id = (int)\Config\Services::request()->getPost('id');
    $db = \Config\Database::connect('metin2');
    $this->model->DeleteRow($id, $db);
    LogAdd('EtkinlikTakvimi sil id='.$id, 'EtkinlikTakvimi/Index', session('user_id'));
    responseResult('success', 'Silindi', ['id' => $id]);
  }

  public function SunucuyaGonder()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz');
    $db = \Config\Database::connect('metin2');
    $req = \Config\Services::request();
    $year = (int)($req->getPost('year') ?: date('Y'));
    $month = (int)($req->getPost('month') ?: date('n'));
    // Ay icindeki tum kayitlari oyun tablosuyla yeniden esitle
    $okCnt = 0; $errCnt = 0; $errMsg = '';
    foreach ($this->model->ListMonth($year, $month, $db, false) as $r) {
      if ((int)$r['event_type'] <= 0 && (int)$r['game_id'] <= 0) continue;
      $s = $this->model->SyncToGame($r, $db);
      if ($s['ok']) $okCnt++; else { $errCnt++; $errMsg = $s['msg']; }
    }
    $rev = $this->model->BumpExport($db);
    $payload = $this->model->BuildExportPayload($db, $year, $month);

    // Panel writable + opsiyonel client path
    $paths = [];
    $writable = rtrim(WRITEPATH, '/\\').DIRECTORY_SEPARATOR.'event_calendar.json';
    if ($this->model->WriteExportFile($payload, $writable)) $paths[] = $writable;

    // Public assets (client sync ceker)
    $public = rtrim(FCPATH, '/\\').DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'event_calendar.json';
    if ($this->model->WriteExportFile($payload, $public)) $paths[] = $public;

    LogAdd('EtkinlikTakvimi export rev='.$rev.' y='.$year.' m='.$month, 'EtkinlikTakvimi/SunucuyaGonder', session('user_id'));
    if ($errCnt > 0) responseResult('error', 'Oyuna '.$okCnt.' kayıt yazıldı, '.$errCnt.' kayıt hatalı: '.$errMsg);
    responseResult('success', 'Sunucuya gonderildi: '.$okCnt.' etkinlik oyuna eşitlendi (rev '.$rev.').', [
      'rev' => $rev,
      'paths' => $paths,
      'payload' => $payload,
    ]);
  }

  /** Client / harici: aktif ay JSON */
  public function ExportJson()
  {
    $db = \Config\Database::connect('metin2');
    $req = \Config\Services::request();
    $year = (int)($req->getGet('y') ?: date('Y'));
    $month = (int)($req->getGet('m') ?: date('n'));
    $payload = $this->model->BuildExportPayload($db, $year, $month);
    return $this->response->setJSON($payload);
  }
}