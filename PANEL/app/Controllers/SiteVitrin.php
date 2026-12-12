<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * Site Vitrin Yonetimi: Hira oyuncu sitesinin ana sayfa bolumlerini
 * (Oyun Tanitimi, Ucretsiz Indir, Oyun Rehberi, Tanitim Videolari,
 * Sosyal Medya, Haberler/Duyurular ve Market Ayarlari) dogrudan yonetir.
 */
class SiteVitrin extends BaseController
{
  public $viewFolder = 'SiteVitrin';
  private $model = null;
  private $activeDbName = '';

  public function __construct()
  {
    $this->model = model('SiteVitrin_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  public function Index()
  {
    if (!$this->Can('webMarketGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    try {
      $db = $this->SiteDb();
    } catch (\Throwable $e) {
      log_message('error', 'SiteVitrin: ' . $e->getMessage());
      return view('WebMarket/Hazirlik', array_merge(ConstantHeader(), [
        'viewFolder' => 'WebMarket',
        'dbName' => $this->activeDbName,
      ]));
    }

    $data = [
      'viewFolder' => $this->viewFolder,
      'dbName'     => $this->activeDbName,
      'settings'   => $this->model->Settings($db),
      'packs'      => $this->model->Packs($db),
      'newsList'   => $this->model->NewsList($db),
      'can'        => [
        'add'    => $this->Can('webMarketEkleyebilsin'),
        'edit'   => $this->Can('webMarketDuzenleyebilsin'),
        'delete' => $this->Can('webMarketSilebilsin'),
      ],
    ];
    return view('SiteVitrin/Index', array_merge(ConstantHeader(), $data));
  }

  public function AyarKaydet()
  {
    $this->Guard('webMarketDuzenleyebilsin');
    $this->Run(function ($db) {
      $post = (array) $this->request->getPost();
      $count = $this->model->SaveSettings($post, $db);
      $this->model->ClearSiteCache();
      $this->Log('Site vitrin ayarları güncellendi (' . $count . ' alan)');
      ResponseResult('success', 'Vitrin ayarları kaydedildi ve site önbelleği yenilendi.');
    });
  }

  public function IndirKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      $check = $this->model->ValidatePack((array) $this->request->getPost());
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      if ($id > 0 && !$this->model->Pack($id, $db)) {
        ResponseResult('error', 'İndirme paketi bulunamadı');
      }
      $saved = $this->model->SavePack($id, $check['row'], $db);
      $this->model->ClearSiteCache();
      $this->Log('Site indirme linki ' . ($id > 0 ? 'güncellendi' : 'eklendi') . ': ' . $check['row']['name'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'İndirme linki güncellendi' : 'İndirme linki eklendi', ['id' => $saved]);
    });
  }

  public function IndirSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      $row = $this->model->Pack($id, $db);
      if (!$row) {
        ResponseResult('error', 'İndirme paketi bulunamadı');
      }
      $this->model->DeletePack($id, $db);
      $this->model->ClearSiteCache();
      $this->Log('Site indirme linki silindi: ' . $row['name'] . ' (#' . $id . ')');
      ResponseResult('success', 'İndirme linki silindi');
    });
  }

  public function HaberKaydet()
  {
    $id = (int) $this->request->getPost('id');
    $this->Guard($id > 0 ? 'webMarketDuzenleyebilsin' : 'webMarketEkleyebilsin');
    $this->Run(function ($db) use ($id) {
      $check = $this->model->ValidateNews((array) $this->request->getPost());
      if (!$check['ok']) {
        ResponseResult('error', $check['error']);
      }
      if ($id > 0 && !$this->model->News($id, $db)) {
        ResponseResult('error', 'Haber/Duyuru bulunamadı');
      }
      $saved = $this->model->SaveNews($id, $check['row'], $db);
      $this->model->ClearSiteCache();
      $this->Log('Site haberi ' . ($id > 0 ? 'güncellendi' : 'eklendi') . ': ' . $check['row']['title'] . ' (#' . $saved . ')');
      ResponseResult('success', $id > 0 ? 'Haber/Duyuru güncellendi' : 'Haber/Duyuru eklendi', ['id' => $saved]);
    });
  }

  public function HaberSil()
  {
    $this->Guard('webMarketSilebilsin');
    $this->Run(function ($db) {
      $id = (int) $this->request->getPost('id');
      $row = $this->model->News($id, $db);
      if (!$row) {
        ResponseResult('error', 'Haber/Duyuru bulunamadı');
      }
      $this->model->DeleteNews($id, $db);
      $this->model->ClearSiteCache();
      $this->Log('Site haberi silindi: ' . $row['title'] . ' (#' . $id . ')');
      ResponseResult('success', 'Haber/Duyuru silindi');
    });
  }

  public function OnbellekTemizle()
  {
    $this->Guard('webMarketDuzenleyebilsin');
    $n = $this->model->ClearSiteCache();
    $this->Log('Oyuncu sitesi önbelleği temizlendi (' . $n . ' dosya)');
    ResponseResult('success', 'Site önbelleği temizlendi (' . $n . ' dosya).');
  }

  /* ---------------------------------------------------------------- ortak */

  private function Can(string $permission): bool
  {
    return (bool) IsAllowedViewModule($permission);
  }

  private function SiteDb()
  {
    $db = \Config\Database::connect('webshop');
    $db->initialize();
    $this->activeDbName = (string) $db->getDatabase();
    if (!$this->model->Ready($db)) {
      throw new \RuntimeException('Site vitrin tabloları bulunamadı (settings, pack, patch) - DB: ' . $this->activeDbName);
    }
    return $db;
  }

  private function Guard(string $permission)
  {
    if (strtolower($this->request->getMethod()) !== 'post') {
      ResponseResult('error', 'Geçersiz istek');
    }
    if (!$this->Can($permission)) {
      ResponseResult('error', 'Yetkisiz');
    }
  }

  private function Run(callable $work)
  {
    try {
      $work($this->SiteDb());
    } catch (\Throwable $e) {
      log_message('error', 'SiteVitrin: ' . $e->getMessage());
      ResponseResult('error', 'İşlem tamamlanamadı: ' . $e->getMessage());
    }
  }

  private function Log(string $text)
  {
    try {
      LogAdd($text, 'SiteVitrin', session('user_id'));
    } catch (\Throwable $e) {
      log_message('error', 'SiteVitrin log: ' . $e->getMessage());
    }
  }
}
