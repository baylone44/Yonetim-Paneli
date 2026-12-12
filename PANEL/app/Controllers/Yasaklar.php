<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class Yasaklar extends BaseController
{
  public $viewFolder = 'Yasaklar';
  public $model;

  public function __construct()
  {
    $this->model = model('Yasak_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  private function canSee(): bool
  {
    return session('is_admin') || IsAllowedViewModule('yasaklarGorebilsin');
  }

  private function canEdit(): bool
  {
    return session('is_admin') || IsAllowedViewModule('yasaklarDuzenleyebilsin');
  }

  public function Index()
  {
    if (!$this->canSee()) return redirect()->to(base_url('YetkisizErisim'));

    $stats = null;
    $clock = null;
    try {
      $db = $this->Db();
      $this->model->EnsureLog($db);
      $stats = $this->model->Stats($db);
      $clock = $this->model->DbClock($db);
    } catch (\Throwable $e) {
      log_message('error', 'Yasaklar: ' . $e->getMessage());
    }

    $viewData = array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'canEdit'    => $this->canEdit(),
      'stats'      => $stats,
      'clock'      => $clock,
      'durations'  => $this->model::DURATIONS,
      'reasons'    => $this->model::REASONS,
    ]);
    return view($this->viewFolder.'/Index', $viewData);
  }

  /* ---------- okuma ---------- */

  public function Ara()
  {
    $this->Run(false, function ($db) {
      ResponseResult('success', 'ok', $this->model->Search($db, $this->Post('q', 60)));
    });
  }

  public function Detay()
  {
    $this->Run(false, function ($db) {
      $account = $this->model->Detail($db, (int) $this->Post('id'));
      if (!$account) ResponseResult('error', 'Hesap bulunamadı');
      ResponseResult('success', 'ok', ['account' => $account]);
    });
  }

  public function YanHesaplar()
  {
    $this->Run(false, function ($db) {
      ResponseResult('success', 'ok', ['rows' => $this->model->Related($db, (int) $this->Post('id'))]);
    });
  }

  public function AktifListe()
  {
    $this->Run(false, function ($db) {
      ResponseResult('success', 'ok', ['active' => $this->model->Active($db), 'stats' => $this->model->Stats($db)]);
    });
  }

  public function Gecmis()
  {
    $this->Run(false, function ($db) {
      ResponseResult('success', 'ok', ['rows' => $this->model->History($db, $this->Post('tur', 8), $this->Post('q', 60))]);
    });
  }

  /* ---------- hesap ---------- */

  public function HesapBan()
  {
    $this->Run(true, function ($db) {
      $ids = (array) $this->request->getPost('ids');
      $bulk = $this->Post('toplu') === '1';
      $res = $this->model->BanAccounts($db, $ids, $this->Duration(), $this->Reason(), $this->model->Gm(), 'yasaklar', $bulk);
      if ($res['ok']) $this->Log('hesap ban (' . $this->DurationText() . '): ' . implode(', ', $res['logins']));
      $this->Reply($res);
    });
  }

  public function HesapAc()
  {
    $this->Run(true, function ($db) {
      $res = $this->model->UnbanAccount($db, (int) $this->Post('id'), $this->Post('not', 200), $this->model->Gm());
      if ($res['ok']) $this->Log($res['msg']);
      $this->Reply($res);
    });
  }

  /* ---------- chat ---------- */

  public function ChatBan()
  {
    $this->Run(true, function ($db) {
      $id = (int) $this->Post('id');
      $res = $this->model->Mute($db, $id, (int) $this->Post('pid'), $this->Duration(), $this->Reason(), $this->model->Gm());
      if ($res['ok']) $this->Log('chat ban (' . $this->DurationText() . '), hesap #' . $id . ': ' . $res['msg']);
      $this->Reply($res);
    });
  }

  public function ChatAc()
  {
    $this->Run(true, function ($db) {
      $id = (int) $this->Post('id');
      $res = $this->model->Unmute($db, $id, (int) $this->Post('pid'), $this->Post('not', 200), $this->model->Gm());
      if ($res['ok']) $this->Log('chat ban kaldırma, hesap #' . $id . ': ' . $res['msg']);
      $this->Reply($res);
    });
  }

  /* ---------- HWID ---------- */

  public function HwidBan()
  {
    $this->Run(true, function ($db) {
      $hwid = $this->Post('hwid', 255);
      $res = $this->model->BanHwid($db, $hwid, $this->Reason(), $this->model->Gm(), (int) $this->Post('account_id'), $this->Post('gm_onay') === '1');
      if ($res['ok']) $this->Log('HWID ban: ' . $hwid);
      $this->Reply($res);
    });
  }

  public function HwidAc()
  {
    $this->Run(true, function ($db) {
      $hwid = (string) $this->request->getPost('hwid');
      $res = $this->model->UnbanHwid($db, $hwid, $this->Post('not', 200), $this->model->Gm());
      if ($res['ok']) $this->Log('HWID ban kaldırma: ' . $hwid);
      $this->Reply($res);
    });
  }

  /* ---------- IP ---------- */

  public function IpBan()
  {
    $this->Run(true, function ($db) {
      $ip = $this->Post('ip', 45);
      $withAccounts = $this->Post('hesaplar') === '1';
      $res = $this->model->BanIp(
        $db, $ip, $this->Reason(), $this->model->Gm(), $withAccounts,
        $withAccounts ? $this->Duration() : 0, (int) $this->Post('account_id'), $this->Post('gm_onay') === '1'
      );
      if ($res['ok']) $this->Log('IP ban: ' . $ip . ($withAccounts ? ' (hesaplar dahil)' : ''));
      $this->Reply($res);
    });
  }

  public function IpAc()
  {
    $this->Run(true, function ($db) {
      $res = $this->model->UnbanIp($db, $this->Post('from', 16), $this->Post('to', 16), $this->Post('not', 200), $this->model->Gm());
      if ($res['ok']) $this->Log('IP ban kaldırma: ' . $res['msg']);
      $this->Reply($res);
    });
  }

  /* ---------- ortak ---------- */

  /** Yalnizca POST (CSRF filtresi POST'ta calisir) + yetki + hata yakalama */
  private function Run(bool $write, callable $action)
  {
    if (strtolower($this->request->getMethod()) !== 'post') ResponseResult('error', 'Geçersiz istek');
    if ($write ? !$this->canEdit() : !$this->canSee()) ResponseResult('error', 'Yetkisiz');
    try {
      $action($this->Db());
    } catch (\Throwable $e) {
      log_message('error', 'Yasaklar: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
      ResponseResult('error', 'İşlem tamamlanamadı. Oyun veritabanı bağlantısını ve writable/logs kaydını kontrol edin.');
    }
  }

  private function Db()
  {
    $db = \Config\Database::connect('metin2');
    $db->initialize();
    return $db;
  }

  private function Post(string $key, int $max = 20): string
  {
    $value = $this->request->getPost($key);
    return is_string($value) ? mb_substr(trim($value), 0, $max, 'UTF-8') : '';
  }

  private function Reason(): string
  {
    $reason = $this->Post('sebep', 200);
    if (mb_strlen($reason, 'UTF-8') < 3) ResponseResult('error', 'Ban sebebi yazın veya hazır sebeplerden seçin');
    return $reason;
  }

  private function Duration(): int
  {
    $value = $this->Post('sure');
    if (!ctype_digit($value) || !array_key_exists((int) $value, $this->model::DURATIONS)) {
      ResponseResult('error', 'Süre seçin');
    }
    return (int) $value;
  }

  private function DurationText(): string
  {
    return $this->model::DURATIONS[(int) $this->Post('sure')] ?? '';
  }

  private function Reply(array $res)
  {
    $ok = !empty($res['ok']);
    $msg = (string) ($res['msg'] ?? '');
    unset($res['ok'], $res['msg']);
    ResponseResult($ok ? 'success' : 'error', $msg, $res);
  }

  /** Panel islem kaydi hatasi ban islemini bozmamali */
  private function Log(string $text)
  {
    try {
      LogAdd('Yasaklar ' . $text, 'Yasaklar/Index', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'Yasaklar log: ' . $e->getMessage());
    }
  }
}
