<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\OyunKomut;
use App\Models\GM_model;

class GM extends BaseController
{
  public $viewFolder = 'GM';
  public $gmModel;

  public function __construct()
  {
    $this->viewFolder = 'GM';
    $this->gmModel    = model('GM_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  private function readConst(string $name, $default = null)
  {
    return defined($name) ? constant($name) : $default;
  }

  private function canSee(): bool
  {
    return (bool)session('is_admin') || IsAllowedViewModule('gmGorebilsin');
  }

  private function canAdd(): bool
  {
    return (bool)session('is_admin') || IsAllowedViewModule('gmEkleyebilsin');
  }

  private function canEdit(): bool
  {
    return (bool)session('is_admin') || IsAllowedViewModule('gmDuzenleyebilsin');
  }

  private function canDelete(): bool
  {
    return (bool)session('is_admin') || IsAllowedViewModule('gmSilebilsin');
  }

  /** Kullanicinin gorunen IP adresi + yerel IPv6 (::1) duzenlemesi */
  private function detectClientIp(): string
  {
    $ip = trim((string)GetRealIpAddress());
    if ($ip === '::1' || $ip === '0:0:0:0:0:0:0:1') return '127.0.0.1';
    return $ip;
  }

  /** Panel + tablo icin tum guncel GM durumu */
  private function buildState($db): array
  {
    $gms   = $this->gmModel->ListGms($db);
    $hosts = $this->gmModel->ListGmHosts($db);
    $stats = $this->gmModel->GetStats($gms, $hosts, $db);

    // En sik gorulen son oyuncu IP'si (localhost'tan giren admin icin hizli oneri)
    $suggestedIp = $this->detectClientIp();
    if ($suggestedIp === '127.0.0.1' || $suggestedIp === 'UNKNOWN' || $suggestedIp === '') {
      foreach ($gms as $g) {
        if (!empty($g['last_ip']) && $g['last_ip'] !== '-' && filter_var($g['last_ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
          $suggestedIp = $g['last_ip'];
          break;
        }
      }
    }

    return [
      'ok'           => true,
      'server_time'  => time(),
      'stats'        => $stats,
      'gms'          => $gms,
      'hosts'        => $hosts,
      'client_ip'    => $this->detectClientIp(),
      'suggested_ip' => $suggestedIp,
    ];
  }

  /** Acik olan tum oyun core'larina gercek RELOAD a gonderir */
  private function executeReloadA($db): array
  {
    // Geriye uyumlu DB bayragi
    try {
      $db->query('INSERT IGNORE INTO player.panel_reload_flag (id) VALUES (1)');
      $col = $db->query("SHOW COLUMNS FROM player.panel_reload_flag LIKE 'reload_gm'")->getResult();
      if (!$col) {
        $db->query('ALTER TABLE player.panel_reload_flag ADD COLUMN reload_gm TINYINT(1) NOT NULL DEFAULT 0');
      }
      $db->query('UPDATE player.panel_reload_flag SET reload_gm=1 WHERE id=1');
    } catch (\Throwable $e) {}

    $oyun = new OyunKomut();
    return $oyun->ReloadEach('a');
  }

  public function Index()
  {
    if (!$this->canSee()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }

    $db = \Config\Database::connect('metin2');
    $state = $this->buildState($db);
    $p2pOk = (new OyunKomut())->Enabled();

    $viewData = array_merge(ConstantHeader(), [
      'viewFolder'   => $this->viewFolder,
      'canAdd'       => $this->canAdd(),
      'canEdit'      => $this->canEdit(),
      'canDelete'    => $this->canDelete(),
      'p2pOk'        => $p2pOk,
      'p2pHost'      => (string)$this->readConst('p2pHost', '-'),
      'authorities'  => GM_model::AUTHORITIES,
      'initialState' => $state,
    ]);
    return view("{$this->viewFolder}/Index", $viewData);
  }

  /** Tum GM listesi, ozet istatistikler ve gmhost listesi (JSON) */
  public function Veri()
  {
    if (!$this->canSee()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Yetkiniz yok']);
    }
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON($this->buildState($db));
  }

  /** Karakter adi / hesap adi canli arama (Akilli GM Ekle/Duzenle) */
  public function KarakterAra()
  {
    if (!$this->canSee()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Yetkiniz yok']);
    }
    $q = trim((string)$this->request->getGet('q'));
    $db = \Config\Database::connect('metin2');
    $items = $this->gmModel->SearchPlayers($q, $db, 15);
    return $this->response->setJSON(['ok' => true, 'items' => $items]);
  }

  /** Geriye uyumlu DataTables uc noktasi */
  public function Ajax()
  {
    if (!$this->canSee()) {
      return $this->response->setStatusCode(403)->setJSON(['error' => 'Yetkisiz']);
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $siralama = ['mID', 'mAccount', 'mName', 'mAuthority'];
    $colIdx   = (int)($request->getPost('order[0][column]') ?? 0);
    $orderCol = $siralama[$colIdx] ?? 'mID';
    $orderDir = strtolower((string)($request->getPost('order[0][dir]') ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
    $start    = max(0, (int)($request->getPost('start') ?? 0));
    $length   = max(1, min(200, (int)($request->getPost('length') ?? 50)));
    $search   = (string)($request->getPost('search[value]') ?? '');

    $yaz = $search !== ''
      ? $this->gmModel->AjaxAra($search, $start, $length, $orderCol, $orderDir, $db)
      : $this->gmModel->Ajax($start, $length, $orderCol, $orderDir, $db);

    $data = [];
    foreach ($yaz as $value) {
      $data[] = [$value->mID, $value->mAccount, $value->mName, $value->mAuthority];
    }
    return $this->response->setJSON([
      'draw'            => (int)($request->getPost('draw') ?? 0),
      'recordsFiltered' => count($yaz),
      'data'            => $data,
    ]);
  }

  public function Ekle()
  {
    if (!$this->canAdd()) {
      responseResult('error', 'GM ekleme yetkiniz yok');
    }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'mAccount'   => ['label' => 'Kullanıcı Adı', 'rules' => 'required|max_length[32]'],
      'mName'      => ['label' => 'Karakter Adı',  'rules' => 'required|max_length[32]'],
      'mAuthority' => ['label' => 'Yetki',         'rules' => 'required|in_list[PLAYER,LOW_WIZARD,GOD,HIGH_WIZARD,IMPLEMENTOR]'],
    ]);
    if (!$validation->withRequest($this->request)->run()) {
      responseResult('error', $validation->getErrors());
    }

    $mAccount   = trim((string)$request->getPost('mAccount'));
    $mName      = trim((string)$request->getPost('mName'));
    $mAuthority = trim((string)$request->getPost('mAuthority'));
    $mContactIP = trim((string)($request->getPost('mContactIP') ?? ''));
    $mServerIP  = trim((string)($request->getPost('mServerIP') ?? 'ALL')) ?: 'ALL';
    $autoReload = (int)($request->getPost('auto_reload') ?? 0) === 1;

    if ($mContactIP !== '' && strlen($mContactIP) > 16) {
      responseResult('error', 'İletişim IP adresi en fazla 16 karakter olabilir');
    }

    $db = \Config\Database::connect('metin2');
    $oyuncuKontrol = $this->gmModel->OyuncuKontrol($mAccount, $mName, $db);
    if (!$oyuncuKontrol) {
      responseResult('error', "Veritabanında '{$mAccount}' hesabına bağlı '{$mName}' karakteri bulunamadı. Lütfen arama listesinden seçin.");
    }

    $kontrol = $this->gmModel->Kontrol($mAccount, $mName, $db);
    if ($kontrol) {
      responseResult('error', "'{$mName}' karakteri zaten GM listesinde kayıtlı (#{$kontrol->mID}).");
    }

    $data = [
      'mAccount'        => $this->gmModel->ToDbStr($mAccount),
      'mName'           => $this->gmModel->ToDbStr($mName),
      'mContactIP'      => $mContactIP,
      'mServerIP'       => substr($mServerIP, 0, 16),
      'mAuthority'      => $mAuthority,
      'mIDAccount'      => (int)$oyuncuKontrol->account_id,
      'mLanguage'       => 'TR',
      'mSecondLanguage' => 'CLEAR',
    ];

    $result = $this->gmModel->Ekle($data, $db);
    if (!$result) {
      responseResult('error', 'GM kaydı eklenemedi');
    }

    LogAdd("GM eklendi: {$mAccount} / {$mName} ({$mAuthority})", 'GM/Index', session('user_id'));

    $reload = null;
    $msg = "GM eklendi: {$mName} ({$mAuthority})";
    if ($autoReload) {
      $reload = $this->executeReloadA($db);
      $msg .= $reload['ok']
        ? ' · Sunucuya Gönderildi'
        : ' · Kaydedildi fakat sunucuya gönderilemedi';
    }

    responseResult('success', $msg, [
      'state'  => $this->buildState($db),
      'reload' => $reload,
    ]);
  }

  public function Detay($id = 0)
  {
    if (!$this->canEdit()) {
      responseResult('error', 'Yetkiniz yok');
    }
    $db = \Config\Database::connect('metin2');
    $kontrol = $this->gmModel->KontrolID((int)$id, $db);
    if (!$kontrol) {
      responseResult('error', 'GM kaydı bulunamadı');
    }
    return $this->response->setJSON([
      'mID'        => (int)$kontrol->mID,
      'mAccount'   => $this->gmModel->LocName($kontrol->mAccount ?? ''),
      'mName'      => $this->gmModel->LocName($kontrol->mName ?? ''),
      'mContactIP' => trim((string)($kontrol->mContactIP ?? '')),
      'mServerIP'  => trim((string)($kontrol->mServerIP ?? 'ALL')) ?: 'ALL',
      'mAuthority' => (string)$kontrol->mAuthority,
    ]);
  }

  public function Duzenle()
  {
    if (!$this->canEdit()) {
      responseResult('error', 'GM düzenleme yetkiniz yok');
    }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'mID'        => ['label' => 'GM ID',         'rules' => 'required|integer'],
      'mAccount'   => ['label' => 'Kullanıcı Adı', 'rules' => 'required|max_length[32]'],
      'mName'      => ['label' => 'Karakter Adı',  'rules' => 'required|max_length[32]'],
      'mAuthority' => ['label' => 'Yetki',         'rules' => 'required|in_list[PLAYER,LOW_WIZARD,GOD,HIGH_WIZARD,IMPLEMENTOR]'],
    ]);
    if (!$validation->withRequest($this->request)->run()) {
      responseResult('error', $validation->getErrors());
    }

    $mID        = (int)$request->getPost('mID');
    $mAccount   = trim((string)$request->getPost('mAccount'));
    $mName      = trim((string)$request->getPost('mName'));
    $mAuthority = trim((string)$request->getPost('mAuthority'));
    $mContactIP = trim((string)($request->getPost('mContactIP') ?? ''));
    $mServerIP  = trim((string)($request->getPost('mServerIP') ?? 'ALL')) ?: 'ALL';
    $autoReload = (int)($request->getPost('auto_reload') ?? 0) === 1;

    $db = \Config\Database::connect('metin2');
    $kontrol = $this->gmModel->KontrolID($mID, $db);
    if (!$kontrol) {
      responseResult('error', 'GM kaydı bulunamadı');
    }

    $oyuncuKontrol = $this->gmModel->OyuncuKontrol($mAccount, $mName, $db);
    if (!$oyuncuKontrol) {
      responseResult('error', "'{$mAccount}' hesabına bağlı '{$mName}' karakteri veritabanında bulunamadı.");
    }

    $dup = $this->gmModel->Kontrol($mAccount, $mName, $db, $mID);
    if ($dup) {
      responseResult('error', "'{$mName}' karakteri başka bir GM kaydında (#{$dup->mID}) zaten var.");
    }

    // PLAYER'a dusuruluyorsa onceki yetkiyi sakla
    if ($mAuthority === 'PLAYER' && (string)$kontrol->mAuthority !== 'PLAYER') {
      $this->gmModel->SavePrevAuthority($mID, (string)$kontrol->mAuthority, $db);
    }

    $data = [
      'mAccount'        => $this->gmModel->ToDbStr($mAccount),
      'mName'           => $this->gmModel->ToDbStr($mName),
      'mContactIP'      => substr($mContactIP, 0, 16),
      'mServerIP'       => substr($mServerIP, 0, 16),
      'mAuthority'      => $mAuthority,
      'mIDAccount'      => (int)$oyuncuKontrol->account_id,
      'mLanguage'       => 'TR',
      'mSecondLanguage' => 'CLEAR',
    ];

    $result = $this->gmModel->Guncelle($data, $mID, $db);
    if (!$result) {
      responseResult('error', 'GM kaydı güncellenemedi');
    }

    LogAdd("GM düzenlendi (#{$mID}): {$mAccount} / {$mName} -> {$mAuthority}", 'GM/Index', session('user_id'));

    $reload = null;
    $msg = "GM güncellendi: {$mName} ({$mAuthority})";
    if ($autoReload) {
      $reload = $this->executeReloadA($db);
      $msg .= $reload['ok']
        ? ' · Sunucuya Gönderildi'
        : ' · Güncellendi fakat sunucuya gönderilemedi';
    }

    responseResult('success', $msg, [
      'state'  => $this->buildState($db),
      'reload' => $reload,
    ]);
  }

  /** Tek tikla Yetkiyi Askiya Al (PLAYER) / Aktiflestir */
  public function YetkiDurum()
  {
    if (!$this->canEdit()) {
      responseResult('error', 'Yetki düzenleme izniniz yok');
    }
    $mID = (int)$this->request->getPost('mID');
    $action = strtolower(trim((string)$this->request->getPost('action')));
    if ($mID <= 0 || !in_array($action, ['suspend', 'activate'], true)) {
      responseResult('error', 'Geçersiz işlem parametresi');
    }

    $db = \Config\Database::connect('metin2');
    $row = $this->gmModel->KontrolID($mID, $db);
    if (!$row) {
      responseResult('error', 'GM kaydı bulunamadı');
    }

    $curAuth = strtoupper(trim((string)$row->mAuthority));
    if ($action === 'suspend') {
      if ($curAuth !== 'PLAYER') {
        $this->gmModel->SavePrevAuthority($mID, $curAuth, $db);
      }
      $nextAuth = 'PLAYER';
      $label = 'askıya alındı (PLAYER)';
    } else {
      $nextAuth = $this->gmModel->GetPrevAuthority($mID, $db);
      $label = "aktifleştirildi ({$nextAuth})";
    }

    $ok = $this->gmModel->Guncelle(['mAuthority' => $nextAuth], $mID, $db);
    if (!$ok) {
      responseResult('error', 'Yetki güncellenemedi');
    }

    $name = $this->gmModel->LocName($row->mName ?? '');
    LogAdd("GM #{$mID} ({$name}) {$label}", 'GM/Index', session('user_id'));
    responseResult('success', "{$name} {$label}. Oyunda aktif olması için 'Sunucuya Gönder' butonuna basın.", [
      'mAuthority' => $nextAuth,
      'state'      => $this->buildState($db),
    ]);
  }

  public function Sil()
  {
    if (!$this->canDelete()) {
      responseResult('error', 'GM silme yetkiniz yok');
    }
    $mID = (int)$this->request->getPost('mID');
    if ($mID <= 0) {
      responseResult('error', 'Geçersiz GM ID');
    }
    $db = \Config\Database::connect('metin2');
    $kontrol = $this->gmModel->KontrolID($mID, $db);
    if (!$kontrol) {
      responseResult('error', 'GM kaydı bulunamadı');
    }

    $result = $this->gmModel->Sil($kontrol->mID, $db);
    if (!$result) {
      responseResult('error', 'GM silinemedi');
    }

    $name = $this->gmModel->LocName($kontrol->mName ?? '');
    $acc  = $this->gmModel->LocName($kontrol->mAccount ?? '');
    LogAdd("GM silindi (#{$mID}): {$acc} / {$name}", 'GM/Index', session('user_id'));
    responseResult('success', "{$name} GM listesinden silindi.", [
      'state' => $this->buildState($db),
    ]);
  }

  /** Acik tum oyun kanallarina gercek RELOAD a komutu gonderir */
  public function SunucuyaGonder()
  {
    if (!$this->canAdd() && !$this->canEdit()) {
      responseResult('error', 'Sunucuya komut gönderme yetkiniz yok');
    }

    $db = \Config\Database::connect('metin2');
    $res = $this->executeReloadA($db);
    $doneCount = count($res['done'] ?? []);
    $failCount = count($res['failed'] ?? []);

    LogAdd('GM RELOAD a: '.$res['msg'], 'GM/Index', session('user_id'));

    if (empty($res['ok'])) {
      responseResult('error', 'Sunucuya gönderilemedi', ['reload' => $res]);
    }

    responseResult('success', 'Sunucuya Gönderildi', ['reload' => $res]);
  }

  /* ==================== IZINLI GM IP (common.gmhost) ==================== */

  public function HostEkle()
  {
    if (!$this->canAdd() && !$this->canEdit()) {
      responseResult('error', 'GM IP ekleme yetkiniz yok');
    }
    $ip = trim((string)$this->request->getPost('mIP'));
    $db = \Config\Database::connect('metin2');
    $res = $this->gmModel->AddGmHost($ip, $db);
    if (!$res['ok']) {
      responseResult('error', $res['msg']);
    }
    LogAdd("GM Host IP eklendi: {$ip}", 'GM/Index', session('user_id'));
    responseResult('success', $res['msg'], ['state' => $this->buildState($db)]);
  }

  public function HostSil()
  {
    if (!$this->canDelete() && !$this->canEdit()) {
      responseResult('error', 'GM IP silme yetkiniz yok');
    }
    $ip = trim((string)$this->request->getPost('mIP'));
    $db = \Config\Database::connect('metin2');
    $res = $this->gmModel->DeleteGmHost($ip, $db);
    if (!$res['ok']) {
      responseResult('error', $res['msg']);
    }
    LogAdd("GM Host IP silindi: {$ip}", 'GM/Index', session('user_id'));
    responseResult('success', $res['msg'], ['state' => $this->buildState($db)]);
  }

  /* ==================== GM KOMUT GECMISI (log.command_log) ==================== */

  public function KomutGecmisi()
  {
    if (!$this->canSee()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Yetkiniz yok']);
    }
    $r = $this->request;
    $filters = [
      'username'  => (string)($r->getGet('username') ?? ''),
      'q'         => (string)($r->getGet('q') ?? ''),
      'cat'       => (string)($r->getGet('cat') ?? ''),
      'date_from' => (string)($r->getGet('date_from') ?? ''),
      'date_to'   => (string)($r->getGet('date_to') ?? ''),
      'limit'     => (int)($r->getGet('limit') ?? 100),
      'offset'    => (int)($r->getGet('offset') ?? 0),
    ];
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON($this->gmModel->ListCommandLogs($filters, $db));
  }
}
