<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class NesneMarket extends BaseController
{
  public $viewFolder = 'NesneMarket';
  private $model = null;

  public function __construct()
  {
    $this->model = model('Nesne_market_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  /* ------------------------------------------------------------------ sayfalar */

  public function Index()
  {
    if (!IsAllowedViewModule('nesneMarketEsyaGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }

    $data = ['items' => [], 'stats' => null, 'stones' => [], 'dbOk' => false];
    try {
      $db = $this->Connect();
      $data['items'] = $this->model->Items($db);
      $data['stats'] = $this->model->Stats($db);
      $data['stones'] = $this->model->Stones($db);
      $data['dbOk'] = true;
    } catch (\Throwable $e) {
      log_message('error', 'NesneMarket: ' . $e->getMessage());
    }

    $viewData = [
      'viewFolder' => $this->viewFolder,
      'boot'       => [
        'items'      => $data['items'],
        'stats'      => $data['stats'],
        'stones'     => $data['stones'],
        'bonuses'    => $this->model->Bonuses(),
        'categories' => $this->model::CATEGORIES,
        'can'        => $this->Permissions(),
      ],
      'dbOk'       => $data['dbOk'],
    ];
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view($this->viewFolder . '/Index', $viewData);
  }

  /** Kategoriler client dosyasinda sabit oldugu icin salt okunur */
  public function Kategori()
  {
    if (!IsAllowedViewModule('nesneMarketKategoriGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $counts = [];
    try {
      foreach ($this->model->Items($this->Connect()) as $item) {
        $key = $item['cat'] . '-' . $item['sub'];
        $counts[$key] = ($counts[$key] ?? 0) + 1;
      }
    } catch (\Throwable $e) {
      log_message('error', 'NesneMarket kategori: ' . $e->getMessage());
    }
    $viewData = [
      'viewFolder' => $this->viewFolder,
      'categories' => $this->model::CATEGORIES,
      'counts'     => $counts,
    ];
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view($this->viewFolder . '/Kategori', $viewData);
  }

  /* ------------------------------------------------------------------ urun islemleri */

  public function Liste()
  {
    $this->Guard('nesneMarketEsyaGorebilsin');
    $this->Run(function ($db) {
      $this->Done('ok', ['items' => $this->model->Items($db), 'stats' => $this->model->Stats($db)]);
    });
  }

  public function EsyaAra()
  {
    $this->Guard('nesneMarketEsyaGorebilsin');
    $this->Run(function ($db) {
      $this->Done('ok', ['rows' => $this->model->SearchProto((string) $this->request->getPost('q'), $db)]);
    });
  }

  public function Kaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'nesneMarketEsyaDuzenleyebilsin' : 'nesneMarketEsyaEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      $check = $this->model->Validate((array) $this->request->getPost(), $db);
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      if ($id > 0) {
        if (!$this->model->Find($id, $db)) {
          ResponseResult('error', 'Ürün bulunamadı');
        }
        $this->model->Update($id, $check['row'], $db);
        $saved = $id;
      } else {
        $saved = $this->model->Insert($check['row'], $db);
      }
      $this->Log('Nesne market urun ' . ($id > 0 ? 'duzenlendi' : 'eklendi') . ': #' . $saved . $this->UrunAdi($saved, $db) . ' vnum ' . $check['row']['itemVnum']);
      $this->Done($id > 0 ? 'Ürün güncellendi' : 'Ürün eklendi', ['id' => $saved]);
    });
  }

  public function Durum()
  {
    $this->Guard('nesneMarketEsyaDuzenleyebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      if (!$this->model->Toggle($id, $db)) {
        ResponseResult('error', 'Ürün bulunamadı');
      }
      $item = $this->model->Find($id, $db);
      $this->Log('Nesne market urun #' . $id . $this->UrunAdi($id, $db) . ($item['status'] ? ' aktif' : ' pasif') . ' yapildi');
      $this->Done($item['status'] ? 'Ürün satışa açıldı' : 'Ürün satıştan kaldırıldı', ['item' => $item]);
    });
  }

  public function Kopyala()
  {
    $this->Guard('nesneMarketEsyaEkleyebilsin');
    $this->Run(function ($db) {
      $source = (int) $this->request->getPost('id');
      $id = $this->model->Duplicate($source, $db);
      $this->Log('Nesne market urun kopyalandi: #' . $source . $this->UrunAdi($source, $db) . ' -> #' . $id);
      $this->Done('Ürün kopyalandı (pasif)', ['id' => $id]);
    });
  }

  public function Sil()
  {
    $this->Guard('nesneMarketEsyaSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      $ad = $this->UrunAdi($id, $db);
      if (!$this->model->Delete($id, $db)) {
        ResponseResult('error', 'Ürün bulunamadı');
      }
      $this->Log('Nesne market urun silindi: #' . $id . $ad);
      $this->Done('Ürün silindi');
    });
  }

  /** Oyun sunucusuna "RELOAD n" gonderir; sunucu tabloyu yeniden okur ve kanallara bildirir */
  public function SunucuyaGonder()
  {
    $this->RequirePost();
    if (!IsAllowedViewModule('nesneMarketEsyaEkleyebilsin') && !IsAllowedViewModule('nesneMarketEsyaDuzenleyebilsin')) {
      ResponseResult('error', 'Yetkisiz');
    }
    if (!defined('p2pStatus') || p2pStatus != 1 || !defined('p2pPorts')) {
      ResponseResult('error', 'P2P ayarı kapalı (app/Config/P2P.php)');
    }
    $sent = [];
    foreach ((array) p2pPorts as $port) {
      // Oyun sunucusu yonetim komutlarina "UNKNOWN" yaniti verir; bos olmayan yanit komutun ulastigini gosterir
      $reply = @SendServer('n', 'RELOAD', $port);
      $text = trim((string) $reply);
      if ($reply !== false && $text !== '' && strpos($text, 'Wrong Connector') === false) {
        $sent[] = $port;
        break; // bir cekirdek yeter, digerlerine oyun sunucusu P2P ile bildirir
      }
    }
    if (!$sent) {
      ResponseResult('error', 'Oyun sunucusuna ulaşılamadı. Sunucunun açık olduğunu ve P2P ayarlarını kontrol edin.');
    }
    $this->Log('Nesne market sunucuya gonderildi (port ' . implode(',', $sent) . ')');
    ResponseResult('success', 'Market listesi oyun sunucusunda yenilendi');
  }

  /* ------------------------------------------------------------------ satis gecmisi */

  public function Satislar()
  {
    $this->RequirePost();
    if (!IsAllowedViewModule('nesneKayitlariGorebilsin')) {
      ResponseResult('error', 'Yetkisiz');
    }
    $this->Run(function ($db) {
      $result = $this->model->Sales(
        $db,
        (string) $this->request->getPost('q'),
        (string) $this->request->getPost('currency'),
        (int) $this->request->getPost('page')
      );
      $result['stats'] = $this->model->Stats($db);
      ResponseResult('success', 'ok', $result);
    });
  }

  /* ------------------------------------------------------------------ EP / EM yukleme (yalnizca yonetici) */

  public function OyuncuAra()
  {
    $this->RequireAdmin();
    $this->Run(function ($db) {
      $q = trim((string) $this->request->getPost('q'));
      if (strlen($q) < 2) {
        ResponseResult('success', 'ok', ['rows' => []]);
      }
      ResponseResult('success', 'ok', ['rows' => $this->model->SearchAccounts($q, $db)]);
    });
  }

  public function Yukle()
  {
    $this->RequireAdmin();
    $this->Run(function ($db) {
      $amount = function (string $key): int {
        $raw = trim((string) $this->request->getPost($key));
        if ($raw === '') {
          return 0;
        }
        if (!preg_match('/^\d{1,9}\z/', $raw) || (int) $raw > $this->model::MAX_PRICE) {
          ResponseResult('error', 'Miktar 0 ile ' . number_format($this->model::MAX_PRICE, 0, ',', '.') . ' arasında olmalı');
        }
        return (int) $raw;
      };
      $ep = $amount('ep');
      $em = $amount('em');
      if ($ep + $em <= 0) {
        ResponseResult('error', 'Yüklenecek miktarı yazın');
      }
      $id = (int) $this->request->getPost('account_id');
      if (!$this->model->AddBalance($id, $ep, $em, $db)) {
        ResponseResult('error', 'Yükleme yapılamadı (hesap yok veya bakiye sınırı aşılıyor)');
      }
      $account = $this->model->Account($id, $db);
      $this->Log('Nesne market yukleme: ' . $account['login'] . ' (#' . $id . ') +' . $ep . ' EP, +' . $em . ' EM');
      ResponseResult('success', $account['login'] . ' hesabına yüklendi', ['account' => $account]);
    });
  }

  /* ------------------------------------------------------------------ ortak */

  private function Permissions(): array
  {
    return [
      'add'    => IsAllowedViewModule('nesneMarketEsyaEkleyebilsin'),
      'edit'   => IsAllowedViewModule('nesneMarketEsyaDuzenleyebilsin'),
      'delete' => IsAllowedViewModule('nesneMarketEsyaSilebilsin'),
      'sales'  => IsAllowedViewModule('nesneKayitlariGorebilsin'),
      'load'   => (bool) session('is_admin'),
    ];
  }

  /** GET ile cagrilirsa CSRF filtresi calismaz; islemler yalnizca POST */
  private function RequirePost()
  {
    if (strtolower($this->request->getMethod()) !== 'post') {
      ResponseResult('error', 'Geçersiz istek');
    }
  }

  private function Guard(string $permission)
  {
    $this->RequirePost();
    if (!IsAllowedViewModule($permission)) {
      ResponseResult('error', 'Yetkisiz');
    }
  }

  private function RequireAdmin()
  {
    $this->RequirePost();
    if (!session('is_admin')) {
      ResponseResult('error', 'EP / EM yükleme yalnızca tam yetkili yöneticiye açıktır');
    }
  }

  private function Connect()
  {
    $db = \Config\Database::connect('metin2');
    $db->initialize();
    return $db;
  }

  private function Run(callable $work)
  {
    try {
      $work($this->Connect());
    } catch (\Throwable $e) {
      log_message('error', 'NesneMarket: ' . $e->getMessage());
      ResponseResult('error', 'İşlem tamamlanamadı. Oyun veritabanını kontrol edin.');
    }
  }

  private function Done(string $message, array $extra = [])
  {
    ResponseResult('success', $message, $extra);
  }

  /** Islem kaydi icin urun adi: " (Ad)" ya da bulunamazsa bos metin */
  private function UrunAdi(int $id, $db): string
  {
    try {
      $row = $this->model->Find($id, $db);
      $ad = trim((string) ($row['name'] ?? ''));
      return $ad !== '' ? ' (' . $ad . ')' : '';
    } catch (\Throwable $e) {
      return '';
    }
  }

  /** Islem kaydi hatasi asil islemi bozmamali */
  private function Log(string $text)
  {
    try {
      LogAdd($text, 'NesneMarket/Index', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'NesneMarket log: ' . $e->getMessage());
    }
  }
}
