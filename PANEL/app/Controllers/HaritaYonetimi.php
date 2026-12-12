<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/** Harita Yönetimi: haritadaki mob / metin / boss / sabit NPC noktaları (yalnızca admin). */
class HaritaYonetimi extends BaseController
{
  public $viewFolder = 'HaritaYonetimi';
  public $model = null;

  public function __construct()
  {
    $this->model = model('HaritaYonetimi_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function isAdmin(): bool
  {
    return session('is_admin') == true;
  }

  private function json(array $data, int $status = 200)
  {
    return $this->response->setStatusCode($status)->setJSON($data);
  }

  private function denied()
  {
    return $this->json(['ok' => false, 'error' => 'Bu işlem için yetkiniz yok'], 403);
  }

  /** Otomatik rota açık: durum değiştiren işlemler yalnızca POST (CSRF filtresi POST'u korur). */
  private function guardPost()
  {
    if ($this->request->getMethod() !== 'post') {
      return $this->json(['ok' => false, 'error' => 'Geçersiz istek'], 405);
    }
    return $this->isAdmin() ? null : $this->denied();
  }

  public function Index()
  {
    $header = ConstantHeader(); // yetkileri oturuma yükler
    if (!$this->isAdmin()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
    ]));
  }

  public function Liste()
  {
    if (!$this->isAdmin()) return $this->denied();
    return $this->json($this->model->Liste());
  }

  public function Harita()
  {
    if (!$this->isAdmin()) return $this->denied();
    return $this->json($this->model->Harita((string) $this->request->getGet('map')));
  }

  public function Ara()
  {
    if (!$this->isAdmin()) return $this->denied();
    $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 60, 'UTF-8');
    return $this->json($this->model->Ara((string) $this->request->getGet('kind'), $q));
  }

  public function Durum()
  {
    if (!$this->isAdmin()) return $this->denied();
    return $this->json($this->model->Durum());
  }

  public function Ekle()
  {
    if ($error = $this->guardPost()) return $error;
    $data = [];
    foreach (['map', 'kind', 'vnum', 'x', 'y', 'rx', 'ry', 'count', 'time_value', 'time_unit', 'dir'] as $field) {
      // Tür ve sınır denetimi sunucuda (panel_map.py) yapılır
      $data[$field] = trim((string) $this->request->getPost($field));
    }
    $res = $this->model->Ekle($data);
    if (!empty($res['ok'])) {
      $res = $this->kaydaGec($res, 'Harita ' . esc($data['map']) . ': ' . esc($res['file']) . '.txt eklendi (' . esc($res['line']) . ')',
        session('user_id'));
    }
    return $this->json($res);
  }

  public function Sil()
  {
    if ($error = $this->guardPost()) return $error;
    $data = [
      'map' => (string) $this->request->getPost('map'),
      'file' => (string) $this->request->getPost('file'),
      'rev' => (string) $this->request->getPost('rev'),
      'no' => (string) $this->request->getPost('no'),
      'raw' => (string) $this->request->getPost('raw'),
    ];
    $res = $this->model->Sil($data);
    if (!empty($res['ok'])) {
      $res = $this->kaydaGec($res, 'Harita ' . esc($data['map']) . ': ' . esc($res['file']) . '.txt silindi (' . esc($res['line']) . ')',
        session('user_id'));
    }
    return $this->json($res);
  }

  /** Kayıt düzenleme / taşıma (yerinde değiştirir). */
  public function Guncelle()
  {
    if ($error = $this->guardPost()) return $error;
    $data = $this->postFields(['map', 'file', 'rev', 'no', 'raw', 'x', 'y', 'rx', 'ry', 'count', 'time_value', 'time_unit', 'dir', 'fixed']);
    $res = $this->model->Guncelle($data);
    if (!empty($res['ok'])) {
      $res = $this->kaydaGec($res, 'Harita ' . esc($data['map']) . ': ' . esc($res['file']) . '.txt güncellendi (' . esc($res['before']) . ' → ' . esc($res['line']) . ')',
        session('user_id'));
    }
    return $this->json($res);
  }

  /** Alana toplu dağıtım; dry=1 yalnızca önizleme (yazmaz). */
  public function Toplu()
  {
    if ($error = $this->guardPost()) return $error;
    $data = $this->postFields(['map', 'kind', 'vnum', 'x1', 'y1', 'x2', 'y2', 'n', 'gap', 'count', 'rx', 'ry', 'fixed',
      'time_value', 'time_unit', 'only_walkable', 'seed', 'dry']);
    $res = $this->model->Toplu($data);
    if (!empty($res['ok']) && empty($res['dry'])) {
      $res = $this->kaydaGec($res, 'Harita ' . esc($data['map']) . ': toplu dağıtım ' . esc($res['name']) . ' x' . (int) $res['placed'] . ' (' . esc($res['file']) . '.txt)',
        session('user_id'));
    }
    return $this->json($res);
  }

  /** Haritalar arası kopyalama; dry=1 yalnızca önizleme. */
  public function Kopyala()
  {
    if ($error = $this->guardPost()) return $error;
    $data = $this->postFields(['src', 'dst', 'x1', 'y1', 'x2', 'y2', 'dx', 'dy', 'only_walkable', 'dry']);
    $data['files'] = array_values(array_filter((array) $this->request->getPost('files'), 'is_string'));
    $res = $this->model->Kopyala($data);
    if (!empty($res['ok']) && empty($res['dry'])) {
      $res = $this->kaydaGec($res, 'Harita ' . esc($data['src']) . ' → ' . esc($data['dst']) . ': ' . (int) $res['total'] . ' kayıt kopyalandı',
        session('user_id'));
    }
    return $this->json($res);
  }

  public function GeriAl()
  {
    if ($error = $this->guardPost()) return $error;
    $data = $this->postFields(['map', 'group']);
    $res = $this->model->GeriAl($data);
    if (!empty($res['ok'])) {
      $res = $this->kaydaGec($res, 'Harita ' . esc($data['map']) . ': son değişiklik geri alındı (' . esc($res['desc']) . ')', session('user_id'));
    }
    return $this->json($res);
  }

  /** Seçili noktaların yürünebilirliği (kayıt yazmaz). */
  public function Yurunebilir()
  {
    if ($error = $this->guardPost()) return $error;
    $points = [];
    foreach ((array) $this->request->getPost('x') as $i => $x) {
      $y = ((array) $this->request->getPost('y'))[$i] ?? null;
      if ($y !== null && count($points) < 200) $points[] = ['x' => (string) $x, 'y' => (string) $y];
    }
    return $this->json($this->model->Yurunebilir([
      'map' => (string) $this->request->getPost('map'),
      'points' => $points,
      'snap' => (string) $this->request->getPost('snap'),
    ]));
  }

  private function postFields(array $fields): array
  {
    $data = [];
    foreach ($fields as $field) {
      $data[$field] = trim((string) $this->request->getPost($field));
    }
    return $data;
  }

  /** Tek bir açık oyun core'unu yeniden başlatır (o core'daki oyuncular düşer). */
  public function YenidenBaslat()
  {
    if ($error = $this->guardPost()) return $error;
    $core = (string) $this->request->getPost('core');
    if (!preg_match('/^ch\d{1,2}-(main|core\d{1,2})$/', $core)) {
      return $this->json(['ok' => false, 'error' => 'Core adı geçersiz']);
    }
    // Uzun istek: diğer sayfalar oturum kilidinde beklemesin
    $res = $this->kaydaGec([], 'Harita Yönetimi: ' . $core . ' yeniden başlatma istendi', session('user_id'));
    session_write_close();
    @set_time_limit(180);
    // İşlem sonucu, işlem kaydı uyarısının üzerine yazılır
    return $this->json(array_merge($res, $this->model->YenidenBaslat($core)));
  }

  /**
   * İşlem kaydı panel veritabanına yazılır; veritabanı yanıt vermezse işlemin
   * sonucu gizlenmez, yanıta uyarı eklenir.
   */
  private function kaydaGec(array $res, string $text, $userId): array
  {
    try {
      $saved = LogAdd($text, 'HaritaYonetimi/Index', $userId);
    } catch (\Throwable $e) {
      log_message('error', 'HaritaYonetimi işlem kaydı: ' . $e->getMessage());
      $saved = false;
    }
    if (!$saved) {
      $res['warning'] = 'İşlem kaydı yazılamadı: panel veritabanı (MySQL) yanıt vermiyor.';
    }
    return $res;
  }
}
