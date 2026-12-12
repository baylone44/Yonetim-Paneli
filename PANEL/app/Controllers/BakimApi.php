<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\BakimCore;

/**
 * Oyuncu sitesi icin HERKESE ACIK bakim durumu (JSON). Oturum gerektirmez.
 *   GET /BakimApi/Durum                      -> durum (beyaz liste/IP'ler asla sizdirilmaz)
 *   GET /BakimApi/Durum?ip=1.2.3.4&key=ANAHTAR -> + izinli (site guard'i ziyaretci IP'sini sorar; key panelde gorunur)
 * Durum en fazla 8 sn'de bir kontrol API'den tazelenir (zamanlayici panel kapaliyken de calisir).
 */
class BakimApi extends BaseController
{
  public function Durum()
  {
    $cache = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'bakim_public.json';
    $state = null;
    if (is_file($cache) && (time() - filemtime($cache)) < 8) {
      $state = json_decode((string)@file_get_contents($cache), true);
    }
    $core = null;
    if (!is_array($state)) {
      try {
        $core = new BakimCore();
        $state = $core->Sync();
        @file_put_contents($cache, json_encode($state), LOCK_EX);
      } catch (\Throwable $e) {
        $state = ['aktif' => 0, 'api_ok' => false];
      }
    }
    $out = [
      'aktif' => (int)($state['aktif'] ?? 0),
      'mesaj' => (string)($state['mesaj'] ?? ''),
      'sebep' => (string)($state['sebep'] ?? ''),
      'bitis' => (int)($state['bitis'] ?? 0),
      'ilerleme' => (int)($state['ilerleme'] ?? 0),
      'ilerleme_oto' => (int)($state['ilerleme_oto'] ?? 0),
      'baslangic' => (int)($state['baslangic'] ?? 0),
      'plan_ts' => (int)($state['plan_ts'] ?? 0),
      'plan_kalan' => (int)($state['plan_kalan'] ?? 0),
      'discord' => (string)($state['discord'] ?? ''),
      'sosyal' => (string)($state['sosyal'] ?? ''),
      'server_time' => time(),
    ];
    $ip = (string)$this->request->getGet('ip');
    $key = (string)$this->request->getGet('key');
    if ($ip !== '' && hash_equals(BakimCore::SiteKey(), $key)) {
      $out['izinli'] = $this->ipAllowed($ip, $core);
    }
    return $this->response
      ->setHeader('Access-Control-Allow-Origin', '*')
      ->setHeader('Cache-Control', 'no-store')
      ->setJSON($out);
  }

  private function ipAllowed(string $ip, ?BakimCore $core): bool
  {
    try {
      $core = $core ?: new BakimCore();
      foreach ($core->model->Whitelist($core->db) as $w) {
        if ($w['tip'] === 'ip' && $w['deger'] === $ip) return true;
      }
    } catch (\Throwable $e) {}
    return false;
  }
}
