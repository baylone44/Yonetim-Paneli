<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class SandikIcerik extends BaseController
{
  public $viewFolder = 'SandikIcerik';
  public $model = null;

  public function __construct()
  {
    $this->model = model('SandikIcerik_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function canEdit(): bool
  {
    return (bool) IsAllowedViewModule('sandikIcerikDuzenleyebilsin');
  }

  private function canView(): bool
  {
    return $this->canEdit() || IsAllowedViewModule('sandikIcerikGorebilsin');
  }

  private function json(array $data, int $status = 200)
  {
    return $this->response->setStatusCode($status)->setJSON($data);
  }

  private function denied()
  {
    return $this->json(['ok' => false, 'error' => 'Bu işlem için yetkiniz yok'], 403);
  }

  public function Index()
  {
    $header = ConstantHeader(); // yetkileri oturuma yukler
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'canEdit' => $this->canEdit(),
    ]));
  }

  public function Liste()
  {
    if (!$this->canView()) return $this->denied();
    $res = $this->model->Liste();
    if (!empty($res['ok'])) {
      $vnums = [];
      foreach ($res['chests'] as $chest) {
        $vnums[] = $chest['vnum'];
        $vnums = array_merge($vnums, $chest['preview']);
      }
      $res['icons'] = (object) $this->model->Ikonlar($vnums);
    }
    return $this->json($res);
  }

  public function Icerik()
  {
    if (!$this->canView()) return $this->denied();
    $vnum = (int) $this->request->getGet('vnum');
    if ($vnum <= 0) return $this->json(['ok' => false, 'error' => 'Sandık seçilmedi']);
    $res = $this->model->Icerik($vnum);
    if (!empty($res['ok'])) {
      $vnums = array_merge([$vnum], array_column($res['rows'], 'vnum'));
      $res['icons'] = (object) $this->model->Ikonlar($vnums);
    }
    return $this->json($res);
  }

  public function ItemAra()
  {
    if (!$this->canView()) return $this->denied();
    $q = trim((string) $this->request->getGet('q'));
    if ($q === '') return $this->json(['ok' => true, 'items' => [], 'icons' => (object) []]);
    $res = $this->model->Ara(mb_substr($q, 0, 60, 'UTF-8'));
    if (!empty($res['ok'])) {
      $res['icons'] = (object) $this->model->Ikonlar(array_column($res['items'], 'vnum'));
    }
    return $this->json($res);
  }

  /** Secilen sandigi sunucudaki dosyaya yazar; core'lar canli yeniler. */
  public function Kaydet()
  {
    // Otomatik rota acik: durum degistiren islem yalnizca POST (CSRF filtresi POST'u korur)
    if ($this->request->getMethod() !== 'post') {
      return $this->json(['ok' => false, 'error' => 'Geçersiz istek'], 405);
    }
    if (!$this->canEdit()) return $this->denied();

    $vnum = (int) $this->request->getPost('vnum');
    $rows = json_decode((string) $this->request->getPost('rows'), true);
    if ($vnum <= 0 || !is_array($rows)) {
      return $this->json(['ok' => false, 'error' => 'Eksik veri']);
    }
    $clean = [];
    foreach (array_values($rows) as $row) {
      if (!is_array($row)) return $this->json(['ok' => false, 'error' => 'Satır verisi geçersiz']);
      $rare = $row['rare'] ?? null;
      // Tur denetimi sunucuda (panel_sig.py) yapilir; degerler oldugu gibi iletilir
      $clean[] = [
        'item' => (string) ($row['item'] ?? ''),
        'count' => $row['count'] ?? null,
        'prob' => $row['prob'] ?? null,
        'rare' => $rare,
      ];
    }
    $res = $this->model->Kaydet([
      'vnum' => $vnum,
      'rev' => (string) $this->request->getPost('rev'),
      'group_type' => (string) $this->request->getPost('group_type'),
      'rows' => $clean,
    ]);
    if (!empty($res['ok']) && !empty($res['changed'])) {
      LogAdd('Sandık içeriği güncellendi: ' . $vnum . ' (' . (int) $res['count'] . ' satır)',
        'SandikIcerik/Index', session('user_id'));
    }
    return $this->json($res);
  }
}
