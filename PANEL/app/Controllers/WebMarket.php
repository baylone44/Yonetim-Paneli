<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * Web Market: Urun Kutulari, dinamik Kategoriler, Web Cark ve Yedek.
 * Hira oyuncu sitesinin veritabanina (webshop grubu -> lotusmtc_site) baglanir.
 */
class WebMarket extends BaseController
{
  public $viewFolder = 'WebMarket';
  private $model = null;
  private $activeDbName = '';

  public function __construct()
  {
    $this->model = model('Webmarket_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  /* ------------------------------------------------------------------ sayfalar */

  public function Index()
  {
    return redirect()->to(base_url('WebMarket/Urunler'));
  }

  public function Urunler()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      return $this->NoTables();
    }
    $cat = (int) $this->request->getGet('kat');
    $q = trim((string) $this->request->getGet('q'));
    return $this->Page('Urunler', [
      'products' => $this->model->Products($db, $cat, mb_substr($q, 0, 60)),
      'cats'     => $this->model->ProductCategories($db),
      'kat'      => $cat,
      'q'        => $q,
    ]);
  }

  public function UrunKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      if ($id > 0 && !$this->model->Product($id, $db)) {
        ResponseResult('error', 'Ürün bulunamadı');
      }
      $check = $this->model->ValidateProduct((array) $this->request->getPost(), $db);
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      if ($check['row']['item_name'] === '') {
        $check['row']['item_name'] = $this->ProtoName($check['row']['vnum']);
      }
      $saved = $this->model->SaveProduct($id, $check['row'], $db);
      $this->ClearSiteCache();
      $this->Log('Web market ürün ' . ($id > 0 ? 'düzenlendi' : 'eklendi') . ': ' . $check['row']['item_name'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'Ürün güncellendi' : 'Ürün eklendi', ['id' => $saved]);
    });
  }

  public function UrunSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      $p = $this->model->Product($id, $db);
      if (!$p) {
        ResponseResult('error', 'Ürün bulunamadı');
      }
      $this->model->DeleteProduct($id, $db);
      $this->ClearSiteCache();
      $this->Log('Web market ürün silindi: ' . $p['item_name'] . ' (#' . $id . ')');
      ResponseResult('success', 'Ürün silindi');
    });
  }

  public function Bannerlar()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      return $this->NoTables();
    }
    return $this->Page('Bannerlar', ['banners' => $this->model->Banners($db)]);
  }

  public function BannerKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      if ($id > 0 && !$this->model->Banner($id, $db)) {
        ResponseResult('error', 'Banner bulunamadı');
      }
      $check = $this->model->ValidateBanner((array) $this->request->getPost());
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      $saved = $this->model->SaveBanner($id, $check['row'], $db);
      $this->ClearSiteCache();
      $this->Log('Web market banner ' . ($id > 0 ? 'düzenlendi' : 'eklendi') . ': ' . $check['row']['title'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'Banner güncellendi' : 'Banner eklendi', ['id' => $saved]);
    });
  }

  public function BannerSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      if (!$this->model->Banner($id, $db)) {
        ResponseResult('error', 'Banner bulunamadı');
      }
      $this->model->DeleteBanner($id, $db);
      $this->ClearSiteCache();
      $this->Log('Web market banner silindi: #' . $id);
      ResponseResult('success', 'Banner silindi');
    });
  }

  public function Kutular()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      return $this->NoTables();
    }
    if (!$this->model->HasBoxes($db)) {
      return redirect()->to(base_url('WebMarket/Urunler'));
    }
    return $this->Page('Kutular', ['boxes' => $this->model->Boxes($db)]);
  }

  public function KutuEsyalar($id = 0)
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      return $this->NoTables();
    }
    $box = $this->model->Box((int) $id, $db);
    if (!$box) {
      return redirect()->to(base_url('WebMarket/Kutular'));
    }
    return $this->Page('Esyalar', [
      'kind' => 'kutu', 'box' => $box,
      'items' => $this->model->Items('kutu', (int) $id, $db),
    ]);
  }

  public function Cark()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      return $this->NoTables();
    }
    return $this->Page('Esyalar', [
      'kind' => 'cark', 'box' => null,
      'items' => $this->model->Items('cark', 0, $db),
    ]);
  }

  public function Kategoriler()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      return $this->NoTables();
    }
    return $this->Page('Kategoriler', ['tree' => $this->model->Categories($db)]);
  }

  public function Yedek()
  {
    if (!$this->Can('webMarketYedekAlabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->Panel();
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      return $this->NoTables();
    }
    return $this->Page('Yedek', ['counts' => $this->model->Counts($db)]);
  }

  /* ------------------------------------------------------------------ islemler (POST) */

  public function KutuKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      $check = $this->model->ValidateBox((array) $this->request->getPost());
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      if ($id > 0 && !$this->model->Box($id, $db)) {
        ResponseResult('error', 'Kutu bulunamadı');
      }
      $saved = $this->model->SaveBox($id, $check['row'], $db);
      $this->ClearSiteCache();
      $this->Log('Web market kutu ' . ($id > 0 ? 'düzenlendi' : 'eklendi') . ': ' . $check['row']['name'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'Kutu güncellendi' : 'Kutu oluşturuldu', ['id' => $saved]);
    });
  }

  public function KutuSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      $box = $this->model->Box($id, $db);
      if (!$box) {
        ResponseResult('error', 'Kutu bulunamadı');
      }
      $this->model->DeleteBox($id, $db);
      $this->ClearSiteCache();
      $this->Log('Web market kutu silindi: ' . $box['name'] . ' (#' . $id . ')');
      ResponseResult('success', 'Kutu ve içindeki eşyalar silindi');
    });
  }

  public function EsyaKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      $kind = $this->request->getPost('kind') === 'cark' ? 'cark' : 'kutu';
      $boxId = (int) $this->request->getPost('box_id');
      if ($kind === 'kutu' && !$this->model->Box($boxId, $db)) {
        ResponseResult('error', 'Kutu bulunamadı');
      }
      $check = $this->model->ValidateItem((array) $this->request->getPost(), $kind);
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      if ($check['row']['item_name'] === '') {
        $check['row']['item_name'] = $this->ProtoName($check['row']['vnum']);
      }
      $saved = $this->model->SaveItem($kind, $id, $boxId, $check['row'], $db);
      $this->ClearSiteCache();
      $this->Log('Web market ' . ($kind === 'cark' ? 'çark' : 'kutu') . ' eşyası ' . ($id > 0 ? 'düzenlendi' : 'eklendi')
        . ': vnum ' . $check['row']['vnum'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'Eşya güncellendi' : 'Eşya eklendi', ['id' => $saved]);
    });
  }

  public function EsyaSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $kind = $this->request->getPost('kind') === 'cark' ? 'cark' : 'kutu';
      $id = (int) $this->request->getPost('id');
      $this->model->DeleteItem($kind, $id, $db);
      $this->ClearSiteCache();
      $this->Log('Web market ' . ($kind === 'cark' ? 'çark' : 'kutu') . ' eşyası silindi: #' . $id);
      ResponseResult('success', 'Eşya silindi');
    });
  }

  public function CarkTemizle()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $this->model->ClearWheel($db);
      $this->ClearSiteCache();
      $this->Log('Web market çark eşyalarının tümü silindi');
      ResponseResult('success', 'Çark eşyaları temizlendi');
    });
  }

  public function KategoriKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      if ($id > 0 && !$this->model->Category($id, $db)) {
        ResponseResult('error', 'Kategori bulunamadı');
      }
      $check = $this->model->ValidateCategory((array) $this->request->getPost(), $id, $db);
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      $saved = $this->model->SaveCategory($id, $check['row'], $db);
      $this->ClearSiteCache();
      $this->Log('Web market kategori ' . ($id > 0 ? 'düzenlendi' : 'eklendi') . ': ' . $check['row']['name'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'Kategori güncellendi' : 'Kategori eklendi', ['id' => $saved]);
    });
  }

  public function KategoriSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      $cat = $this->model->Category($id, $db);
      if (!$cat) {
        ResponseResult('error', 'Kategori bulunamadı');
      }
      $this->model->DeleteCategory($id, $db);
      $this->ClearSiteCache();
      $this->Log('Web market kategori silindi: ' . $cat['name'] . ' (#' . $id . ')');
      ResponseResult('success', 'Kategori silindi');
    });
  }

  public function EsyaAra()
  {
    $this->Guard('webMarketGorebilsin');
    try {
      $db = \Config\Database::connect('metin2');
      $db->initialize();
      $rows = model('Nesne_market_model')->SearchProto((string) $this->request->getPost('q'), $db);
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket EsyaAra: ' . $e->getMessage());
      ResponseResult('error', 'Oyun veritabanına ulaşılamadı');
    }
    ResponseResult('success', 'ok', ['rows' => $rows]);
  }

  /** SQL yedegini indirir (POST + CSRF) */
  public function YedekIndir()
  {
    $this->RequirePost();
    if (!$this->Can('webMarketYedekAlabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $sql = $this->model->Dump($this->Panel());
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket yedek: ' . $e->getMessage());
      return redirect()->to(base_url('WebMarket/Yedek'));
    }
    $this->Log('Web market yedeği indirildi');
    return $this->response
      ->setHeader('Content-Type', 'application/sql; charset=utf-8')
      ->setHeader('Content-Disposition', 'attachment; filename="web_market_yedek_' . date('Ymd_His') . '.sql"')
      ->setBody($sql);
  }

  /* ------------------------------------------------------------------ ortak */

  private function NoTables()
  {
    return $this->Page('Hazirlik', []);
  }

  private function Page(string $view, array $data)
  {
    $data['viewFolder'] = $this->viewFolder;
    $data['dbName'] = $this->activeDbName;
    $data['can'] = [
      'add'    => $this->Can('webMarketEkleyebilsin'),
      'edit'   => $this->Can('webMarketDuzenleyebilsin'),
      'delete' => $this->Can('webMarketSilebilsin'),
      'backup' => $this->Can('webMarketYedekAlabilsin'),
    ];
    return view($this->viewFolder . '/' . $view, array_merge(ConstantHeader(), $data));
  }

  private function Can(string $permission): bool
  {
    return (bool) IsAllowedViewModule($permission);
  }

  private function ProtoName(int $vnum): string
  {
    try {
      $db = \Config\Database::connect('metin2');
      $db->initialize();
      $p = model('Nesne_market_model')->Proto($vnum, $db);
      return $p ? mb_substr($p['name'], 0, 150) : '';
    } catch (\Throwable $e) {
      return '';
    }
  }

  private function Panel()
  {
    $db = \Config\Database::connect('webshop');
    $db->initialize();
    $this->activeDbName = (string) $db->getDatabase();
    if (!$this->model->Ready($db)) {
      throw new \RuntimeException('Market tabloları bulunamadı (items, shop_menu, wheel_items) - DB: ' . $this->activeDbName);
    }
    return $db;
  }

  private function ClearSiteCache()
  {
    $cacheDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'oyun' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'cache';
    if (!is_dir($cacheDir)) {
      return;
    }
    $files = @glob($cacheDir . DIRECTORY_SEPARATOR . '*');
    if (!is_array($files)) {
      return;
    }
    foreach ($files as $f) {
      if (is_file($f) && !in_array(basename($f), ['index.html', '.htaccess'], true)) {
        @unlink($f);
      }
    }
  }

  private function RequirePost()
  {
    if (strtolower($this->request->getMethod()) !== 'post') {
      ResponseResult('error', 'Geçersiz istek');
    }
  }

  private function Guard(string $permission)
  {
    $this->RequirePost();
    if (!$this->Can($permission)) {
      ResponseResult('error', 'Yetkisiz');
    }
  }

  private function Run(callable $work)
  {
    try {
      $work($this->Panel());
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket: ' . $e->getMessage());
      ResponseResult('error', 'İşlem tamamlanamadı: ' . $e->getMessage());
    }
  }

  private function Log(string $text)
  {
    try {
      LogAdd($text, 'WebMarket/Kutular', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'WebMarket log: ' . $e->getMessage());
    }
  }
}
