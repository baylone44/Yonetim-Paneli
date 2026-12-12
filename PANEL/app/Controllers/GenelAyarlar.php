<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class GenelAyarlar extends BaseController
{
  public $viewFolder = 'GenelAyarlar';
  public $model = null;

  public function __construct()
  {
    $this->model = model('GenelAyarlar_model');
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
    return $this->isAdmin() || IsAllowedViewModule('genelAyarGorebilsin');
  }

  /** Canli oran ve oyun kurallari. */
  private function canEdit()
  {
    return $this->isAdmin() || IsAllowedViewModule('genelAyarDuzenleyebilsin');
  }

  public function Index()
  {
    $header = ConstantHeader();
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $flags = [];
    $flagError = '';
    try {
      $flags = $this->model->ReadFlags(\Config\Database::connect('metin2'));
    } catch (\Throwable $e) {
      log_message('error', 'GenelAyarlar okuma: ' . $e->getMessage());
      $flagError = 'Oyun veritabanı okunamadı. Canlı ayarlar gösterilemiyor.';
    }
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'rates' => $this->model->RateFlags(),
      'rules' => $this->model->RuleFlags(),
      'bonusGroups' => $this->model->BonusGroups(),
      'profiles' => $this->model->Profiles(),
      'history' => $this->model->History(),
      'flags' => $flags,
      'defaults' => array_map(function ($limit) { return $limit[2]; }, $this->model->FlagLimits()),
      'flagError' => $flagError,
      'configGroups' => $this->model->ConfigGroups(),
      'config' => $this->model->ReadConfig(),
      'canEdit' => $this->canEdit(),
      // CONFIG sunucu dosyalarini degistirir: yalnizca tam yetkili yonetici.
      'canConfig' => $this->isAdmin(),
    ]));
  }

  /** Event flag ayarlari: aninda uygulanir. */
  public function CanliKaydet()
  {
    if (!$this->canEdit()) {
      return $this->fail(403, 'Yetki yok');
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->fail(405, 'Yalnızca POST');
    }
    list($values, $errors) = $this->model->ValidateFlags($this->request->getPost('flags'));
    if ($errors) {
      return $this->fail(400, implode(' | ', $errors));
    }
    set_time_limit(90);
    try {
      $db = \Config\Database::connect('metin2');
      $res = $this->model->ApplyFlags($db, $values);
      $res['flags'] = $this->model->ReadFlags($db, array_keys($values));
      if ($this->request->getPost('duyur') === '1' && !empty($res['ok']) && $res['changed']) {
        $parts = [];
        foreach ($this->model->RateFlags() as $flag => $def) {
          if (isset($res['changed'][$flag])) {
            $parts[] = $def['label'] . ' %' . $res['changed'][$flag]['new'];
          }
        }
        if ($parts && !$this->model->Announce('Sunucu oranları güncellendi: ' . implode(', ', $parts))) {
          $res['msg'] .= ' Duyuru gönderilemedi.';
        }
      }
    } catch (\Throwable $e) {
      log_message('error', 'GenelAyarlar canli: ' . $e->getMessage());
      return $this->fail(200, 'Veritabanı hatası. Durumu sayfayı yenileyerek kontrol edin.');
    }
    if ($res['changed']) {
      $parts = [];
      foreach ($res['changed'] as $flag => $change) {
        $parts[] = $flag . ' ' . $change['old'] . '>' . $change['new'];
      }
      $this->log('Genel ayar (canli): ' . implode(', ', $parts));
    }
    return $this->response->setJSON($res);
  }

  /** Sureli bonus: oyun bitis saatini kendisi kontrol eder, geri alma gerekmez. */
  public function BonusKaydet()
  {
    if (!$this->canEdit()) {
      return $this->fail(403, 'Yetki yok');
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->fail(405, 'Yalnızca POST');
    }
    $stop = $this->request->getPost('bitir') === '1';
    $values = [];
    $minutes = 0;
    if ($stop) {
      $values['boost_until'] = 0;
    } else {
      foreach (['exp', 'item', 'gold'] as $kind) {
        $raw = (string) $this->request->getPost($kind);
        if (!preg_match('/\A\d{1,4}\z/', $raw === '' ? '0' : $raw) || (int) $raw > 1000) {
          return $this->fail(400, 'Ek oranlar 0-1000 arasında olmalı');
        }
        $values['boost_' . $kind] = (int) $raw;
      }
      $minutes = (int) $this->request->getPost('dakika');
      if ($minutes < 1 || $minutes > 43200 || !array_sum($values)) {
        return $this->fail(400, 'Süre (1 dakika - 30 gün) ve en az bir ek oran girin');
      }
      $values['boost_until'] = time() + $minutes * 60;
    }
    set_time_limit(90);
    try {
      $db = \Config\Database::connect('metin2');
      $res = $this->model->ApplyFlags($db, $values);
      $res['flags'] = $this->model->ReadFlags($db);
    } catch (\Throwable $e) {
      log_message('error', 'GenelAyarlar bonus: ' . $e->getMessage());
      return $this->fail(200, 'Veritabanı hatası. Durumu sayfayı yenileyerek kontrol edin.');
    }
    if (!empty($res['ok'])) {
      $names = ['exp' => 'EXP', 'item' => 'Eşya düşme', 'gold' => 'Yang'];
      $parts = [];
      foreach ($names as $kind => $label) {
        if (!empty($values['boost_' . $kind])) {
          $parts[] = $label . ' +%' . $values['boost_' . $kind];
        }
      }
      $text = $stop ? 'Süreli bonus sona erdi.'
        : implode(', ', $parts) . ' bonusu ' . ($minutes % 60 ? $minutes . ' dakika' : ($minutes / 60) . ' saat') . ' boyunca aktif!';
      $res['msg'] = $stop ? 'Süreli bonus bitirildi.' : 'Süreli bonus başlatıldı.';
      if ($this->request->getPost('duyur') === '1' && !$this->model->Announce($text)) {
        $res['msg'] .= ' Duyuru gönderilemedi.';
      }
      $this->log('Genel ayar (bonus): ' . $text);
    }
    return $this->response->setJSON($res);
  }

  /** Oran profili kaydet / sil. Oyuna bir sey gondermez. */
  public function Profil()
  {
    if (!$this->canEdit()) {
      return $this->fail(403, 'Yetki yok');
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->fail(405, 'Yalnızca POST');
    }
    $name = trim((string) $this->request->getPost('ad'));
    if ($name === '' || mb_strlen($name) > 30) {
      return $this->fail(400, 'Profil adı 1-30 karakter olmalı');
    }
    $values = null;
    if ($this->request->getPost('sil') !== '1') {
      list($values, $errors) = $this->model->ValidateFlags($this->request->getPost('flags'));
      if ($errors) {
        return $this->fail(400, implode(' | ', $errors));
      }
    }
    if (!$this->model->SaveProfile($name, $values)) {
      return $this->fail(200, 'Profil dosyası yazılamadı');
    }
    return $this->response->setJSON(['ok' => true, 'profiles' => (object) $this->model->Profiles()]);
  }

  /** CONFIG ayarlari: dosyaya yazilir, core yeniden baslayinca gecerli olur. */
  public function ConfigKaydet()
  {
    if (!$this->isAdmin()) {
      return $this->fail(403, 'CONFIG ayarlarını yalnızca tam yetkili yönetici değiştirebilir');
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return $this->fail(405, 'Yalnızca POST');
    }
    list($values, $errors) = $this->model->ValidateConfig($this->request->getPost('config'));
    if ($errors) {
      return $this->fail(400, implode(' | ', $errors));
    }
    set_time_limit(60);
    $res = $this->model->WriteConfig($values);
    if (empty($res['ok'])) {
      return $this->fail(200, 'CONFIG yazılamadı: ' . ($res['error'] ?? 'bilinmeyen hata'));
    }
    $changed = (array) ($res['changed'] ?? []);
    $files = count((array) ($res['files'] ?? []));
    if ($changed) {
      $parts = [];
      foreach ($changed as $key => $cores) {
        $old = array_unique(array_map(function ($c) { return $c['old'] ?? 'yok'; }, $cores));
        $parts[] = $key . ' ' . implode('/', $old) . '>' . $values[$key];
      }
      $this->log('Genel ayar (CONFIG): ' . implode(', ', $parts));
    }
    return $this->response->setJSON([
      'ok' => true,
      'msg' => $files
        ? $files . ' CONFIG dosyası güncellendi. Oyuna yansıması için core\'ları yeniden başlatın.'
        : 'CONFIG dosyaları zaten bu değerlerde.',
      'backup' => $res['backup'] ?? null,
      'config' => $this->model->ReadConfig(),
    ]);
  }

  private function fail(int $code, string $msg)
  {
    return $this->response->setStatusCode($code)->setJSON(['ok' => false, 'msg' => $msg]);
  }

  private function log(string $text)
  {
    if (function_exists('LogAdd')) {
      LogAdd(mb_substr($text, 0, 250), 'GenelAyarlar/Index', session('user_id'));
    }
  }
}
