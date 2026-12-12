<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class HesapKayit extends BaseController
{
  public $viewFolder = 'HesapKayit';
  public $model = null;

  public function __construct()
  {
    $this->model = model('HesapKayit_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  public function Index()
  {
    if (!session('is_admin') && !IsAllowedViewModule('hesapKayitGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }

    $repaired = 0;
    $stats = null;
    $list = ['ok' => false, 'rows' => []];
    try {
      $db = \Config\Database::connect('metin2');
      // onceki yanlis kayitlar: status=1 -> OK
      $repair = $this->model->RepairStatuses($db);
      $repaired = (int) ($repair['fixed'] ?? 0);
      $list = $this->model->Recent(30, $db);
      $stats = $this->model->Stats($db);
    } catch (\Throwable $e) {
      log_message('error', 'HesapKayit baglanti: ' . $e->getMessage());
    }

    $viewData = [
      'viewFolder' => $this->viewFolder,
      'recent'     => $list['rows'],
      'listOk'     => $list['ok'],
      'stats'      => $stats,
      'repaired'   => $repaired,
      'premiums'   => $this->model::PREMIUMS,
      'maxBulk'    => $this->model::MAX_BULK,
      'maxCoin'    => $this->model::MAX_COIN,
      'maxDays'    => $this->model::MAX_PREMIUM_DAYS,
    ];
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view($this->viewFolder . '/Index', $viewData);
  }

  public function Ekle()
  {
    $this->RequireAdd();
    $data = $this->PackageInput();
    $pass = (string) $this->request->getPost('password');
    if ($pass !== (string) $this->request->getPost('password2')) {
      ResponseResult('error', 'Şifreler eşleşmiyor');
    }
    $data['login'] = (string) $this->request->getPost('login');
    $data['password'] = $pass;
    $data['email'] = (string) $this->request->getPost('email');
    $data['social_id'] = (string) $this->request->getPost('social_id');

    $res = $this->model->Create($data, $this->Db());
    if (empty($res['ok'])) {
      ResponseResult('error', $res['error'] ?? 'Kayıt başarısız');
    }
    unset($res['ok']);
    $this->Log('Hesap kayit: ' . $res['login'] . $this->PackageNote($res));
    ResponseResult('success', 'Hesap oluşturuldu: ' . $res['login'], ['account' => $res]);
  }

  public function TopluEkle()
  {
    $this->RequireAdd();
    $data = $this->PackageInput();
    foreach (['prefix', 'start', 'count', 'digits', 'password_mode', 'password'] as $key) {
      $data[$key] = (string) $this->request->getPost($key);
    }
    @set_time_limit(120);

    $res = $this->model->CreateBulk($data, $this->Db());
    if (empty($res['ok'])) {
      ResponseResult('error', $res['error'] ?? 'Toplu kayıt başarısız');
    }
    $created = $res['created'];
    $first = $created[0]['login'];
    $last = $created[count($created) - 1]['login'];
    $this->Log('Toplu hesap kayit: ' . count($created) . ' adet (' . $first . ' - ' . $last . ')' . $this->PackageNote($created[0]));
    ResponseResult('success', count($created) . ' hesap oluşturuldu', [
      'accounts' => $created,
      'skipped'  => $res['skipped'],
      'warning'  => $res['warning'],
    ]);
  }

  /** Form doldurulurken kullanici adinin bos olup olmadigini soyler */
  public function LoginKontrol()
  {
    $this->RequireAdd();
    $login = trim((string) $this->request->getPost('login'));
    if (!$this->model->IsValidLogin($login)) {
      ResponseResult('error', 'Geçersiz kullanıcı adı');
    }
    try {
      $exists = $this->model->LoginExists($login, $this->Db());
    } catch (\Throwable $e) {
      ResponseResult('error', 'Kontrol edilemedi');
    }
    ResponseResult('success', 'ok', ['login' => $login, 'available' => !$exists]);
  }

  public function Liste()
  {
    if (!session('is_admin') && !IsAllowedViewModule('hesapKayitGorebilsin')) {
      ResponseResult('error', 'Yetkisiz');
    }
    $this->RequirePost();
    $db = $this->Db();
    $list = $this->model->Recent(30, $db, trim((string) $this->request->getPost('q')));
    if (!$list['ok']) {
      ResponseResult('error', 'Liste okunamadı');
    }
    ResponseResult('success', 'ok', ['rows' => $list['rows'], 'stats' => $this->model->Stats($db)]);
  }

  public function DurumDuzelt()
  {
    $this->RequireAdd();
    $res = $this->model->RepairStatuses($this->Db());
    if (empty($res['ok'])) {
      ResponseResult('error', $res['error'] ?? 'Düzeltme başarısız');
    }
    ResponseResult('success', 'status=OK yapıldı: ' . (int) ($res['fixed'] ?? 0) . ' hesap', $res);
  }

  /** GET ile cagrilirsa CSRF filtresi calismaz; yazma islemleri yalnizca POST */
  private function RequirePost()
  {
    if (strtolower($this->request->getMethod()) !== 'post') {
      ResponseResult('error', 'Geçersiz istek');
    }
  }

  private function RequireAdd()
  {
    if (!session('is_admin') && !IsAllowedViewModule('hesapKayitEkleyebilsin')) {
      ResponseResult('error', 'Yetkisiz');
    }
    $this->RequirePost();
  }

  private function Db()
  {
    try {
      $db = \Config\Database::connect('metin2');
      $db->initialize();
      return $db;
    } catch (\Throwable $e) {
      log_message('error', 'HesapKayit baglanti: ' . $e->getMessage());
      ResponseResult('error', 'Oyun veritabanına bağlanılamadı');
    }
  }

  /** Durum + baslangic paketi. EP / EM / premium yalnizca tam yetkili yoneticiye acik. */
  private function PackageInput(): array
  {
    $data = [
      'status'       => (string) ($this->request->getPost('status') ?? 'OK'),
      'cash'         => (string) $this->request->getPost('cash'),
      'mileage'      => (string) $this->request->getPost('mileage'),
      'premium_days' => (string) $this->request->getPost('premium_days'),
      'premiums'     => (array) ($this->request->getPost('premiums') ?? []),
    ];
    if (!session('is_admin')
        && ((int) $data['cash'] || (int) $data['mileage'] || (int) $data['premium_days'] || $data['premiums'])) {
      ResponseResult('error', 'EP / Ejderha Markası / premium tanımlamak için yönetici yetkisi gerekir');
    }
    return $data;
  }

  private function PackageNote(array $a): string
  {
    $parts = [];
    if ($a['status'] !== 'OK') {
      $parts[] = $a['status'];
    }
    if ($a['cash'] > 0) {
      $parts[] = 'EP ' . $a['cash'];
    }
    if ($a['mileage'] > 0) {
      $parts[] = 'EM ' . $a['mileage'];
    }
    if ($a['premium_days'] > 0) {
      $parts[] = 'premium ' . $a['premium_days'] . ' gun x' . count($a['premiums']);
    }
    return $parts ? ' [' . implode(', ', $parts) . ']' : '';
  }

  /** Sifre ve silme kodu islem kaydina yazilmaz. Log hatasi kaydi bozmamali. */
  private function Log(string $text)
  {
    try {
      LogAdd($text, 'HesapKayit/Index', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'HesapKayit log: ' . $e->getMessage());
    }
  }
}
