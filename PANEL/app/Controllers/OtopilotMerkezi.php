<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\ControlApi;

/**
 * Otopilot & Hata Merkezi (Sunucu menusu).
 * Cokan kanallari FreeBSD kontrol API'sindeki Otopilot Bekcisi kurtarir (baslangic_freebsd/freebsd_control_api.py:
 * /otopilot_durum, /otopilot_toggle, /otopilot_gecmis_temizle) ve canli syserr okunur/temizlenir (/syserr_oku, /syserr_temizle).
 * Canli oyunu etkiledigi icin yalnizca tam yetkili yonetici (SistemKontrol ile ayni kural).
 */
class OtopilotMerkezi extends BaseController
{
  public $viewFolder = 'OtopilotMerkezi';

  public function __construct()
  {
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function isAdmin(): bool
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  private function json(array $data, int $code = 200)
  {
    return $this->response->setStatusCode($code)->setJSON($data);
  }

  /** Hedef: all | auth | ch1 | ch1-main | ch99-core99 ... (API ayrica dogrular). */
  private function hedef(?string $t): string
  {
    $t = strtolower(trim((string) $t));
    return preg_match('/^[a-z0-9\-]{1,24}$/', $t) ? $t : 'all';
  }

  private function guard(bool $post)
  {
    if (!$this->isAdmin()) {
      return $this->json(['ok' => false, 'error' => 'Yetki yok'], 403);
    }
    if ($post && strtolower($this->request->getMethod()) !== 'post') {
      return $this->json(['ok' => false, 'error' => 'Yalnizca POST'], 405);
    }
    return null;
  }

  public function Index()
  {
    if (!$this->isAdmin()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    return view($this->viewFolder . '/Index', array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
    ]));
  }

  /** Otopilot durumu + kurtarma gecmisi (sayfa 5 sn'de bir sorar). */
  public function Durum()
  {
    if ($r = $this->guard(false)) return $r;
    $api = (new ControlApi())->Get('/otopilot_durum?limit=40', 8);
    if (empty($api['ok'])) {
      return $this->json(['ok' => false, 'error' => (string) ($api['error'] ?? 'Kontrol API yanıt vermedi')]);
    }
    return $this->json($api);
  }

  public function Toggle()
  {
    if ($r = $this->guard(true)) return $r;
    $on = (string) $this->request->getPost('on') === '1' ? '1' : '0';
    $api = (new ControlApi())->Get('/otopilot_toggle?on=' . $on, 10);
    if (!empty($api['ok'])) {
      LogAdd('Otopilot Kurtarici ' . ($on === '1' ? 'ACILDI' : 'KAPATILDI'), 'OtopilotMerkezi', session('user_id'));
    }
    return $this->json(!empty($api['ok']) ? $api : ['ok' => false, 'error' => (string) ($api['error'] ?? 'Kontrol API yanıt vermedi')]);
  }

  public function GecmisTemizle()
  {
    if ($r = $this->guard(true)) return $r;
    $api = (new ControlApi())->Get('/otopilot_gecmis_temizle', 8);
    if (!empty($api['ok'])) {
      LogAdd('Otopilot kurtarma gecmisi temizlendi', 'OtopilotMerkezi', session('user_id'));
    }
    return $this->json($api);
  }

  /** Canli syserr (kanala / cekirdege gore filtrelenebilir; q = metin filtresi). */
  public function Syserr()
  {
    if ($r = $this->guard(false)) return $r;
    $target = $this->hedef($this->request->getGet('target'));
    $lines = max(10, min(500, (int) ($this->request->getGet('lines') ?: 150)));
    $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);
    $path = '/syserr_oku?target=' . rawurlencode($target) . '&lines=' . $lines . ($q !== '' ? '&q=' . rawurlencode($q) : '');
    $api = (new ControlApi())->Get($path, 15);
    return $this->json(!empty($api['ok']) ? $api : ['ok' => false, 'error' => (string) ($api['error'] ?? 'Kontrol API yanıt vermedi')]);
  }

  /** syserr dosyalarini arsivleyip sifirlar (hedef: all = tum syserr). */
  public function SyserrTemizle()
  {
    if ($r = $this->guard(true)) return $r;
    $target = $this->hedef($this->request->getPost('target'));
    $api = (new ControlApi())->Get('/syserr_temizle?target=' . rawurlencode($target), 30);
    if (!empty($api['ok'])) {
      LogAdd('syserr temizlendi: ' . $target . ' (' . implode(',', (array) ($api['cleared'] ?? [])) . ')', 'OtopilotMerkezi', session('user_id'));
    }
    return $this->json(!empty($api['ok']) ? $api : ['ok' => false, 'error' => (string) ($api['error'] ?? 'Temizlenemedi')]);
  }
}
