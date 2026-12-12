<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class EtkinlikKontrol extends BaseController
{
  public $viewFolder = 'EtkinlikKontrol';
  public $model = null;

  public function __construct()
  {
    $this->model = model('EtkinlikKontrol_model');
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
    return $this->isAdmin()
      || IsAllowedViewModule('etkinlikDuzenleyebilsin')
      || IsAllowedViewModule('etkinlikGorebilsin');
  }

  private function page(string $focusCol = '')
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = \Config\Database::connect('metin2');
    $events = $this->model->Events();
    $focus = null;
    if ($focusCol !== '') {
      $focus = $this->model->EventByCol($focusCol);
      if (!$focus) {
        return redirect()->to(base_url('EtkinlikKontrol/Index'));
      }
    }
    $oppRows = [];
    $oppNext = 1;
    $showOpp = $focus && ($focus['col'] ?? '') === 'ev_opportunity';
    if ($showOpp) {
      $oppRows = $this->model->OppList($db);
      $oppNext = $this->model->OppNextId($db);
    }
    $showBp = false; // Battle Pass artik BattlePass() + BattlePass_model ile ayri sayfada
    $bpRows = $bpTypes = $bpApply = [];
    $viewData = array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'events' => $events,
      'focus' => $focus,
      'state' => $this->model->Read($db),
      'canEdit' => $this->canEdit(),
      'showOpp' => $showOpp,
      'oppRows' => $oppRows,
      'oppNext' => $oppNext,
      'showBp' => $showBp,
      'bpRows' => $bpRows,
      'bpTypes' => $bpTypes,
      'bpApply' => $bpApply,
    ]);
    return view($this->viewFolder . '/Index', $viewData);
  }

  public function Index()
  {
    return $this->page('');
  }

  // ---- Sezon etkinlikleri (Paskalya / Noel / Cadilar Bayrami / Ramazan) ----

  public function Sezon()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = \Config\Database::connect('metin2');
    $sezon = model('Sezon_model');
    $viewData = array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'canEdit' => $this->canEdit(),
      'rows' => $sezon->Rows($db),
      'npcRows' => $sezon->NpcRows($db),
      'villages' => $sezon->Villages(),
    ]);
    return view($this->viewFolder . '/Sezon', $viewData);
  }

  /** POST: key, action(baslat|bitir|kaydet), duyuru_baslat, duyuru_bitir, drop_pct, drop2_pct, duyuru(0/1) */
  public function SezonUygula()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $sezon = model('Sezon_model');
    $key = (string)$this->request->getPost('key');
    $action = (string)$this->request->getPost('action');
    if (!in_array($action, ['baslat', 'bitir', 'kaydet'], true)) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Geçersiz işlem']);
    }
    $in = [
      'duyuru_baslat' => $this->request->getPost('duyuru_baslat'),
      'duyuru_bitir' => $this->request->getPost('duyuru_bitir'),
      'drop_pct' => $this->request->getPost('drop_pct'),
      'drop2_pct' => $this->request->getPost('drop2_pct'),
    ];
    $announce = $this->request->getPost('duyuru') !== '0';
    $res = $sezon->Apply($db, $key, $action, $in, $announce);
    LogAdd('Sezon etkinliği ' . $key . ' ' . $action . ' ' . (!empty($res['ok']) ? 'ok' : 'HATA'), 'EtkinlikKontrol/Sezon', session('user_id'));
    $res['rows'] = $sezon->Rows($db);
    return $this->response->setJSON($res);
  }

  /** POST: key, pos[vnum][map][x|y], reset(0/1) */
  public function SezonKonumKaydet()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $sezon = model('Sezon_model');
    $pos = $this->request->getPost('pos');
    $res = $sezon->NpcSave($db, (string)$this->request->getPost('key'), is_array($pos) ? $pos : [], $this->request->getPost('reset') === '1');
    LogAdd('Sezon NPC konumu ' . $this->request->getPost('key') . ' ' . (!empty($res['ok']) ? 'ok' : 'HATA'), 'EtkinlikKontrol/Sezon', session('user_id'));
    $res['npc'] = $sezon->NpcRows($db);
    return $this->response->setJSON($res);
  }

  public function SezonKonumAl()
  {
    if (!$this->canView()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON(model('Sezon_model')->CharPos($db, (string)$this->request->getPost('name')));
  }

  public function SezonQuestYenile()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $oyun = new \App\Libraries\OyunKomut();
    $r = $oyun->Reload('q');
    return $this->response->setJSON(['ok' => !empty($r['ok']), 'msg' => $r['msg'] ?? '']);
  }

  public function SezonDurum()
  {
    if (!$this->canView()) {
      return $this->response->setJSON(['ok' => false]);
    }
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON(['ok' => true, 'rows' => model('Sezon_model')->Rows($db)]);
  }

  public function Cark()
  {
    return $this->page('ev_whell');
  }

  public function Firsat()
  {
    return $this->page('ev_opportunity');
  }

  public function BattlePass()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = \Config\Database::connect('metin2');
    $bp = model('BattlePass_model');
    $uyari = $bp->EnsureImported($db);
    $viewData = array_merge(ConstantHeader(), [
      'canEdit' => $this->canEdit(),
      'bpTypes' => $bp->Types(),
      'bpApply' => model('EtkinlikKontrol_model')->BpApplyTypes(),
      'bpRows' => $bp->Missions($db),
      'bpFinal' => $bp->Final($db),
      'bpSet' => $bp->Settings($db),
      'bpEnabled' => (int)(model('EtkinlikKontrol_model')->Read($db)['ev_battlepass'] ?? 0),
      'bpUyari' => $uyari,
    ]);
    return view('EtkinlikKontrol/BattlePass', $viewData);
  }

  public function Kaydet()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $vals = [];
    foreach (['ev_whell', 'ev_opportunity', 'ev_battlepass'] as $col) {
      $raw = $this->request->getPost($col);
      if ($raw !== null && $raw !== '') {
        $vals[$col] = (int)$raw;
      }
    }
    if (!$vals) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Deger yok']);
    }
    $res = $this->model->Apply($db, $vals);
    return $this->response->setJSON($res);
  }

  public function Durum()
  {
    if (!$this->canView()) {
      return $this->response->setJSON(['ok' => false]);
    }
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON(['ok' => true, 'state' => $this->model->Read($db)]);
  }

  public function OppListe()
  {
    if (!$this->canView()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON([
      'ok' => true,
      'rows' => $this->model->OppList($db),
      'next_id' => $this->model->OppNextId($db),
    ]);
  }

  public function OppKaydet()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $in = [
      'id' => $this->request->getPost('id'),
      'is_new' => $this->request->getPost('is_new'),
      'price' => $this->request->getPost('price'),
      'price2' => $this->request->getPost('price2'),
      'vnum1' => $this->request->getPost('vnum1'),
      'count1' => $this->request->getPost('count1'),
      'vnum2' => $this->request->getPost('vnum2'),
      'count2' => $this->request->getPost('count2'),
      'vnum3' => $this->request->getPost('vnum3'),
      'count3' => $this->request->getPost('count3'),
      'duration_mode' => $this->request->getPost('duration_mode'),
      'duration_value' => $this->request->getPost('duration_value'),
      'enabled' => $this->request->getPost('enabled'),
    ];
    return $this->response->setJSON($this->model->OppSave($db, $in));
  }

  public function OppSil()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $id = (int)$this->request->getPost('id');
    return $this->response->setJSON($this->model->OppDelete($db, $id));
  }

  public function OppDurum()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $id = (int)$this->request->getPost('id');
    $on = !empty($this->request->getPost('enabled'));
    return $this->response->setJSON($this->model->OppSetEnabled($db, $id, $on));
  }

  public function OppReload()
  {
    if (!$this->canEdit()) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    $r = $this->model->ReloadOpportunityNow($db);
    return $this->response->setJSON([
      'ok' => !empty($r['ok']),
      'msg' => !empty($r['ok']) ? 'Sunucuya gonderildi' : 'Sunucuya gonderilemedi',
    ]);
  }

  /** Item ara (isim veya vnum) — Baslangic / MobDrop ile ayni */
  public function ItemAra()
  {
    if (!$this->canView()) {
      return $this->response->setJSON(['results' => []]);
    }
    $db = \Config\Database::connect('metin2');
    $q = (string)($this->request->getGet('q') ?: $this->request->getPost('q') ?: '');
    $rows = $this->model->SearchItemProto($q, $db, 40);
    $out = [];
    foreach ($rows as $r) {
      $vnum = (int)$r->vnum;
      $name = $this->model->LocName($r->locale_name ?? '');
      $out[] = [
        'id' => $vnum,
        'text' => $vnum.($name !== '' ? ' - '.$name : ''),
        'vnum' => $vnum,
        'name' => $name,
        'icon' => $this->model->ItemIconUrl($vnum),
      ];
    }
    return $this->response->setJSON(['results' => $out]);
  }

  public function MobAra()
  {
    if (!$this->canView()) {
      return $this->response->setJSON(['results' => []]);
    }
    $db = \Config\Database::connect('metin2');
    $q = (string)($this->request->getGet('q') ?: $this->request->getPost('q') ?: '');
    $rows = $this->model->SearchMobProto($q, $db, 40);
    $out = [];
    foreach ($rows as $r) {
      $vnum = (int)$r->vnum;
      $name = $this->model->LocName($r->locale_name ?? '');
      $out[] = [
        'id' => $vnum,
        'text' => $vnum.($name !== '' ? ' - '.$name : ''),
        'vnum' => $vnum,
        'name' => $name,
        'icon' => '',
      ];
    }
    return $this->response->setJSON(['results' => $out]);
  }

  // ---- Battle Pass (oyunun gercek config + oyuncu dosyalari yapisi; bkz. BattlePass_model) ----

  private function bpJson(array $d)
  {
    $d['csrf'] = csrf_hash();
    return $this->response->setJSON($d);
  }

  private function bpEdit()
  {
    return $this->canEdit() ? null : $this->bpJson(['ok' => false, 'msg' => 'Yetki yok']);
  }

  public function BpMenu()
  {
    return redirect()->to(base_url('EtkinlikKontrol/BattlePass'));
  }

  public function BpSezonKaydet()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    $in = [];
    foreach (['season_month', 'season_name', 'start_date', 'end_date', 'f1_vnum', 'f1_count', 'f2_vnum', 'f2_count', 'f3_vnum', 'f3_count'] as $k) {
      $in[$k] = $this->request->getPost($k);
    }
    return $this->bpJson(model('BattlePass_model')->SaveSettings($db, $in));
  }

  public function BpKaydet()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    $in = [];
    foreach (['id', 'mtype', 'target_vnum', 'target_count', 'name', 'i1_vnum', 'i1_count', 'i2_vnum', 'i2_count', 'i3_vnum', 'i3_count', 'affect_id', 'efsun_type', 'efsun_value', 'efsun_text'] as $k) {
      $in[$k] = $this->request->getPost($k);
    }
    return $this->bpJson(model('BattlePass_model')->SaveMission($db, $in));
  }

  public function BpSil()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    return $this->bpJson(model('BattlePass_model')->DeleteMission($db, (int)$this->request->getPost('id')));
  }

  public function BpTasi()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    return $this->bpJson(model('BattlePass_model')->Move($db, (int)$this->request->getPost('id'), (int)$this->request->getPost('dir')));
  }

  /** "Kaydet ve Oyuna Uygula": config dosyasi + oyuncu dosyalari + rebootsuz core yenileme */
  public function BpReload()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    $res = model('BattlePass_model')->Apply($db);
    if (!empty($res['ok'])) {
      LogAdd('Battle Pass oyuna uygulandi', 'EtkinlikKontrol/BattlePass', session('user_id'));
    }
    return $this->bpJson($res);
  }

  /** Sunucudaki gercek config'i panele yeniden alir (panel verisinin uzerine yazar). */
  public function BpSunucudanAl()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    return $this->bpJson(model('BattlePass_model')->ImportFromServer($db));
  }

  public function BpOyuncular()
  {
    if (!$this->canView()) {
      return $this->bpJson(['ok' => false, 'msg' => 'Yetki yok']);
    }
    $db = \Config\Database::connect('metin2');
    return $this->bpJson(model('BattlePass_model')->Players($db));
  }

  public function BpSifirla()
  {
    if ($r = $this->bpEdit()) return $r;
    $db = \Config\Database::connect('metin2');
    $name = (string)$this->request->getPost('name');
    if ($name === '*' && (string)$this->request->getPost('onay') !== 'SIFIRLA') {
      return $this->bpJson(['ok' => false, 'msg' => 'Toplu sifirlama onaylanmadi']);
    }
    $res = model('BattlePass_model')->Reset($db, $name);
    if (!empty($res['ok'])) {
      LogAdd('Battle Pass ilerleme sifirlandi: '.$name, 'EtkinlikKontrol/BattlePass', session('user_id'));
    }
    return $this->bpJson($res);
  }
}
