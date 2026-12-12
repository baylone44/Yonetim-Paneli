<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * Oyuncu Pazari yonetimi: ilanlar, cekim talepleri, oyuncu bakiyeleri, kayitlar, ayarlar.
 * Oyuncu arayuzu: /oyun/pazar/
 */
class Pazar extends BaseController
{
  public $viewFolder = 'Pazar';
  private $model = null;

  public function __construct()
  {
    $this->model = model('Pazar_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function Can(string $permission): bool
  {
    return (bool) IsAllowedViewModule($permission);
  }

  private function Db()
  {
    $db = \Config\Database::connect('webshop');
    $db->initialize();
    return $db;
  }

  public function Index()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = $this->Db();
    $ready = $this->model->Ready($db);
    $data = ['ready' => $ready, 'dbName' => (string) $db->getDatabase()];
    if ($ready) {
      $data += [
        'stats' => $this->model->Stats($db),
        'listings' => $this->model->Listings($db),
        'sales' => $this->model->Sales($db),
        'chars' => $this->model->Chars($db),
        'report' => $this->model->Report($db),
        'rules' => $this->model->Rules($db),
        'reports' => $this->model->Reports($db),
        'withdrawals' => $this->model->Withdrawals($db),
        'wallets' => $this->model->Wallets($db, mb_substr(trim((string) $this->request->getGet('q')), 0, 40)),
        'logs' => $this->model->Logs($db),
        'settings' => $this->model->Settings($db),
        'defs' => \App\Models\Pazar_model::SETTINGS,
        'q' => trim((string) $this->request->getGet('q')),
        'tab' => preg_match('/^[a-z]+$/', (string) $this->request->getGet('tab')) ? (string) $this->request->getGet('tab') : 'ilanlar',
      ];
    }
    $data['can'] = [
      'edit' => $this->Can('webMarketDuzenleyebilsin'),
      'delete' => $this->Can('webMarketSilebilsin'),
    ];
    return view('Pazar/Index', array_merge(ConstantHeader(), $data));
  }

  private function Post(string $permission)
  {
    if (strtolower($this->request->getMethod()) !== 'post') {
      ResponseResult('error', 'Geçersiz istek');
    }
    if (!$this->Can($permission)) {
      ResponseResult('error', 'Yetkisiz');
    }
  }

  private function Log(string $text)
  {
    try {
      LogAdd($text, 'Pazar/Index', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'Pazar log: ' . $e->getMessage());
    }
  }

  private function AdminName(): string
  {
    return (string) (session('user_name') ?: ('#' . session('user_id')));
  }

  public function AyarKaydet()
  {
    $this->Post('webMarketDuzenleyebilsin');
    $n = $this->model->SaveSettings((array) $this->request->getPost(), $this->Db());
    $this->Log('Oyuncu pazarı ayarları güncellendi');
    ResponseResult('success', $n . ' ayar kaydedildi');
  }

  public function IlanKaldir()
  {
    $this->Post('webMarketSilebilsin');
    $id = (int) $this->request->getPost('id');
    if (!$this->model->Unlist($id, $this->Db())) {
      ResponseResult('error', 'İlan bulunamadı');
    }
    $this->Log('Pazar ilanı yayından kaldırıldı: #' . $id);
    ResponseResult('success', 'İlan yayından kaldırıldı (eşya sahibinin pazar deposuna döndü)');
  }

  public function CekimIsle()
  {
    $this->Post('webMarketDuzenleyebilsin');
    $id = (int) $this->request->getPost('id');
    $status = (int) $this->request->getPost('status') === 1 ? 1 : 2;
    $res = $this->model->ProcessWithdraw($id, $status, (string) $this->request->getPost('note'), $this->AdminName(), $this->Db());
    if (!$res['ok']) {
      ResponseResult('error', $res['msg']);
    }
    $this->Log('Pazar çekim talebi #' . $id . ($status === 1 ? ' ödendi' : ' reddedildi'));
    ResponseResult('success', $res['msg']);
  }

  public function BakiyeDuzelt()
  {
    $this->Post('webMarketDuzenleyebilsin');
    $res = $this->model->AdjustWallet((int) $this->request->getPost('account_id'), (float) str_replace(',', '.', (string) $this->request->getPost('amount')), (string) $this->request->getPost('note'), $this->AdminName(), $this->Db());
    if (!$res['ok']) {
      ResponseResult('error', $res['msg']);
    }
    $this->Log('Pazar bakiyesi düzeltildi: hesap #' . (int) $this->request->getPost('account_id'));
    ResponseResult('success', $res['msg']);
  }

  public function OneCikar()
  {
    $this->Post('webMarketDuzenleyebilsin');
    $days = max(0, (int) $this->request->getPost('days'));
    $res = $this->model->Feature((int) $this->request->getPost('id'), $days, $this->AdminName(), $this->Db());
    if (!$res['ok']) {
      ResponseResult('error', $res['msg']);
    }
    $this->Log('Pazar ilanı öne çıkarma: #' . (int) $this->request->getPost('id') . ' (' . $days . ' gün)');
    ResponseResult('success', $res['msg']);
  }

  public function KarakterIptal()
  {
    $this->Post('webMarketSilebilsin');
    $id = (int) $this->request->getPost('id');
    require_once FCPATH . 'oyun/pazar/charlib.php';
    $res = \PzChar::cancel(0, 'admin', $id, true);
    if (!$res['ok']) {
      ResponseResult('error', $res['msg']);
    }
    $this->Log('Karakter ilanı iptal edildi (karakter satıcıya iade): #' . $id);
    ResponseResult('success', $res['msg']);
  }

  public function KuralKaydet()
  {
    $this->Post('webMarketDuzenleyebilsin');
    $max = trim((string) $this->request->getPost('max'));
    $res = $this->model->RuleSave((int) $this->request->getPost('vnum'), (string) $this->request->getPost('mode'), $max === '' ? null : (float) str_replace(',', '.', $max), (string) $this->request->getPost('note'), (string) $this->request->getPost('unlist') === '1', $this->Db());
    if (!$res['ok']) {
      ResponseResult('error', $res['msg']);
    }
    $this->Log('Pazar eşya kuralı kaydedildi: #' . (int) $this->request->getPost('vnum'));
    ResponseResult('success', $res['msg']);
  }

  public function KuralSil()
  {
    $this->Post('webMarketSilebilsin');
    $vnum = (int) $this->request->getPost('vnum');
    if (!$this->model->RuleDelete($vnum, $this->Db())) {
      ResponseResult('error', 'Kural bulunamadı');
    }
    $this->Log('Pazar eşya kuralı silindi: #' . $vnum);
    ResponseResult('success', 'Kural silindi');
  }

  public function EsyaAra()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return $this->response->setJSON([]);
    }
    try {
      return $this->response->setJSON($this->model->ItemSearch(mb_substr((string) $this->request->getGet('q'), 0, 40)));
    } catch (\Throwable $e) {
      return $this->response->setJSON([]);
    }
  }

  public function TopluKaldir()
  {
    $this->Post('webMarketSilebilsin');
    $ids = array_filter(array_map('intval', explode(',', (string) $this->request->getPost('ids'))));
    $n = $this->model->UnlistMany($ids, $this->Db());
    $this->Log('Pazar toplu ilan kaldırma: ' . $n . ' ilan');
    ResponseResult($n > 0 ? 'success' : 'error', $n > 0 ? $n . ' ilan yayından kaldırıldı' : 'Kaldırılacak ilan bulunamadı');
  }

  public function SaticiKaldir()
  {
    $this->Post('webMarketSilebilsin');
    $login = (string) $this->request->getPost('login');
    $n = $this->model->UnlistSeller($login, $this->Db());
    $this->Log('Pazar satıcı ilanları kaldırıldı: ' . $login . ' (' . $n . ')');
    ResponseResult($n > 0 ? 'success' : 'error', $n > 0 ? $login . ' için ' . $n . ' ilan yayından kaldırıldı' : 'Bu satıcının yayında ilanı yok');
  }

  public function SikayetKapat()
  {
    $this->Post('webMarketDuzenleyebilsin');
    $res = $this->model->ReportClose((int) $this->request->getPost('id'), (string) $this->request->getPost('note'), $this->AdminName(), $this->Db());
    if (!$res['ok']) {
      ResponseResult('error', $res['msg']);
    }
    $this->Log('Pazar bildirimi kapatıldı: #' . (int) $this->request->getPost('id'));
    ResponseResult('success', $res['msg']);
  }

  public function Disari()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $type = (string) $this->request->getGet('tip');
    if (!in_array($type, ['satis', 'hareket', 'cekim'], true)) {
      return redirect()->to(base_url('Pazar/Index'));
    }
    [$head, $rows] = $this->model->Export($type, $this->Db());
    $this->Log('Pazar dışa aktarma: ' . $type);
    $out = "\xEF\xBB\xBF"; // Excel icin UTF-8 BOM
    $line = function (array $cells) {
      return implode(';', array_map(function ($v) {
        $v = (string) $v;
        if ($v !== '' && strpbrk($v[0], '=+-@') !== false && !is_numeric($v)) {
          $v = "'" . $v; // formul enjeksiyonuna karsi
        }
        return '"' . str_replace('"', '""', $v) . '"';
      }, $cells)) . "\r\n";
    };
    $out .= $line($head);
    foreach ($rows as $r) {
      $out .= $line($r);
    }
    return $this->response->setHeader('Content-Type', 'text/csv; charset=utf-8')
      ->setHeader('Content-Disposition', 'attachment; filename="pazar_' . $type . '_' . date('Ymd_His') . '.csv"')
      ->setBody($out);
  }
}
