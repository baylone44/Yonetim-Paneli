<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * FreeBSD web terminal — tarayici panel PHP'ye konusur, PHP FreeBSD daemon'a proxy eder.
 * (ws:// dogrudan FreeBSD'ye gitmez; Putty yerine stabil yol)
 */
class FreebsdTerminal extends BaseController
{
  public $viewFolder = 'FreebsdTerminal';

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

  /** Terminal tam yetkili root kabuk verir: yalnizca Super Admin (user_rank 9) kullanabilir. */
  private function canUse(): bool
  {
    return $this->isAdmin() && $this->termEnabled();
  }

  /** writable/server_config.php -> FREEBSD_TERM_ENABLED (1 = acik, varsayilan acik) */
  private function termEnabled(): bool
  {
    return !defined('FREEBSD_TERM_ENABLED') || (bool) FREEBSD_TERM_ENABLED;
  }

  private function termHost(): string
  {
    if (defined('FREEBSD_TERM_HOST') && FREEBSD_TERM_HOST) {
      return (string) FREEBSD_TERM_HOST;
    }
    if (defined('SERVER_CONTROL_URL')) {
      $p = parse_url(SERVER_CONTROL_URL);
      if (!empty($p['host'])) return $p['host'];
    }
    return defined('Metin2Host') ? (string) Metin2Host : '127.0.0.1';
  }

  private function termPort(): int
  {
    if (defined('FREEBSD_TERM_PORT')) return (int) FREEBSD_TERM_PORT;
    return 19502;
  }

  private function termToken(): string
  {
    if (defined('FREEBSD_TERM_TOKEN') && FREEBSD_TERM_TOKEN) {
      return (string) FREEBSD_TERM_TOKEN;
    }
    return defined('SERVER_CONTROL_TOKEN') ? (string) SERVER_CONTROL_TOKEN : '';
  }

  /** FreeBSD daemon'a HTTP istegi (SunucuKontrol ile ayni socket stili) */
  private function daemonRequest(string $method, string $pathQuery, ?string $body = null, int $timeout = 20): array
  {
    $host = $this->termHost();
    $port = $this->termPort();
    $token = $this->termToken();
    $sep = (strpos($pathQuery, '?') === false) ? '?' : '&';
    if (strpos($pathQuery, 'token=') === false) {
      $pathQuery .= $sep . 'token=' . rawurlencode($token);
    }
    if ($pathQuery === '' || $pathQuery[0] !== '/') {
      $pathQuery = '/' . ltrim($pathQuery, '/');
    }

    $errno = 0; $errstr = '';
    $fp = @fsockopen($host, $port, $errno, $errstr, min(5, $timeout));
    if (!$fp) {
      return ['ok' => false, 'error' => "FreeBSD terminal daemon yok: $host:$port ($errstr). sh /usr/main/start_web_terminal.sh", 'host' => $host, 'port' => $port];
    }
    stream_set_timeout($fp, $timeout);
    $payload = $body ?? '';
    $req = strtoupper($method) . " {$pathQuery} HTTP/1.0\r\n"
      . "Host: {$host}\r\n"
      . "X-Term-Token: {$token}\r\n"
      . "Connection: close\r\n"
      . "Accept: application/json\r\n";
    if ($payload !== '') {
      $req .= "Content-Type: application/json\r\n"
        . "Content-Length: " . strlen($payload) . "\r\n";
    }
    $req .= "\r\n" . $payload;
    fwrite($fp, $req);
    $raw = '';
    while (!feof($fp)) {
      $chunk = fread($fp, 8192);
      if ($chunk === false || $chunk === '') break;
      $raw .= $chunk;
      if (strlen($raw) > 2_000_000) break;
    }
    fclose($fp);
    $pos = strpos($raw, "\r\n\r\n");
    if ($pos === false) {
      return ['ok' => false, 'error' => 'empty response', 'raw' => substr($raw, 0, 200)];
    }
    $bodyOut = substr($raw, $pos + 4);
    $json = json_decode($bodyOut, true);
    if (!is_array($json)) {
      return ['ok' => false, 'error' => 'bad json', 'raw' => substr($bodyOut, 0, 300)];
    }
    return $json;
  }

  private function jsonOut(array $data, int $code = 200)
  {
    return $this->response->setStatusCode($code)->setJSON($data);
  }

  public function Index()
  {
    if (!$this->isAdmin()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData = array_merge(function_exists('ConstantHeader') ? ConstantHeader() : [], [
      'viewFolder' => $this->viewFolder,
      'termHost' => $this->termHost(),
      'termPort' => $this->termPort(),
      'termEnabled' => $this->termEnabled(),
      'urlOpen' => base_url('FreebsdTerminal/Open'),
      'urlIn' => base_url('FreebsdTerminal/In'),
      'urlOut' => base_url('FreebsdTerminal/Out'),
      'urlResize' => base_url('FreebsdTerminal/Resize'),
      'urlClose' => base_url('FreebsdTerminal/Close'),
      'urlHealth' => base_url('FreebsdTerminal/Health'),
    ]);
    return view($this->viewFolder . '/Index', $viewData);
  }

  public function Health()
  {
    if (!$this->isAdmin()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    if (!$this->termEnabled()) return $this->jsonOut(['ok' => false, 'error' => 'Terminal kapali: writable/server_config.php icinde FREEBSD_TERM_ENABLED => 1 yapin'], 403);
    $r = $this->daemonRequest('GET', '/health');
    $r['proxy_host'] = $this->termHost();
    $r['proxy_port'] = $this->termPort();
    return $this->jsonOut($r);
  }

  /** CPU / RAM ozeti (ust serit) — 19502 servisinin /stats ucu */
  public function Stats()
  {
    if (!$this->canUse()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    return $this->jsonOut($this->daemonRequest('GET', '/stats', null, 6));
  }

  /** Hizli kisayol: tum acik core'larda quest dosyalarini yeniler (RELOAD q) */
  public function QuestYenile()
  {
    if (!$this->canUse() || $this->request->getMethod() !== 'post') return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $res = (new \App\Libraries\OyunKomut())->Reload('q');
    if (!empty($res['ok']) && function_exists('LogAdd')) LogAdd('Terminal: RELOAD q', 'FreebsdTerminal/Index', session('user_id'));
    return $this->jsonOut(is_array($res) ? $res : ['ok' => false, 'error' => 'yanit yok']);
  }

  /** Hizli kisayol: oyun kanallarini yeniden baslatir (db/auth'a dokunmaz). Sayfada onay penceresi vardir. */
  public function OyunYeniden()
  {
    if (!$this->canUse() || $this->request->getMethod() !== 'post') return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $res = (new \App\Libraries\ControlApi())->Get('/restart?target=game', 120);
    if (!empty($res['ok']) && function_exists('LogAdd')) LogAdd('Terminal: oyun kanallari yeniden baslatildi', 'FreebsdTerminal/Index', session('user_id'));
    return $this->jsonOut(is_array($res) ? $res : ['ok' => false, 'error' => 'yanit yok']);
  }

  public function Open()
  {
    if (!$this->canUse()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $req = service('request');
    $j = $req->getJSON(true);
    if (!is_array($j)) $j = [];
    $rows = (int)($req->getPost('rows') ?: ($j['rows'] ?? 40));
    $cols = (int)($req->getPost('cols') ?: ($j['cols'] ?? 120));
    $body = json_encode(['rows' => max(10, $rows), 'cols' => max(40, $cols)]);
    $r = $this->daemonRequest('POST', '/api/open', $body);
    return $this->jsonOut($r, !empty($r['ok']) ? 200 : 502);
  }

  public function In()
  {
    if (!$this->canUse()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $req = service('request');
    $id = (string)($req->getPost('id') ?: $req->getGet('id') ?: '');
    $b64 = (string)($req->getPost('b64') ?: '');
    if ($b64 === '') {
      $j = $req->getJSON(true);
      if (is_array($j)) {
        $id = $id ?: (string)($j['id'] ?? '');
        $b64 = (string)($j['b64'] ?? '');
      }
    }
    if ($id === '' || $b64 === '') return $this->jsonOut(['ok' => false, 'error' => 'id/b64 yok'], 400);
    $r = $this->daemonRequest('POST', '/api/in?id=' . rawurlencode($id), json_encode(['b64' => $b64]));
    return $this->jsonOut($r, !empty($r['ok']) ? 200 : 502);
  }

  public function Out()
  {
    if (!$this->canUse()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $id = (string)(service('request')->getGet('id') ?: service('request')->getPost('id') ?: '');
    if ($id === '') return $this->jsonOut(['ok' => false, 'error' => 'id yok'], 400);
    $r = $this->daemonRequest('GET', '/api/out?id=' . rawurlencode($id));
    return $this->jsonOut($r, !empty($r['ok']) ? 200 : 502);
  }

  public function Resize()
  {
    if (!$this->canUse()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $req = service('request');
    $j = $req->getJSON(true) ?: [];
    $id = (string)($req->getPost('id') ?: ($j['id'] ?? ''));
    $rows = (int)($req->getPost('rows') ?: ($j['rows'] ?? 40));
    $cols = (int)($req->getPost('cols') ?: ($j['cols'] ?? 120));
    if ($id === '') return $this->jsonOut(['ok' => false, 'error' => 'id yok'], 400);
    $r = $this->daemonRequest(
      'POST',
      '/api/resize?id=' . rawurlencode($id),
      json_encode(['rows' => $rows, 'cols' => $cols])
    );
    return $this->jsonOut($r);
  }

  public function Close()
  {
    if (!$this->canUse()) return $this->jsonOut(['ok' => false, 'error' => 'yetkisiz'], 403);
    $id = (string)(service('request')->getPost('id') ?: service('request')->getGet('id') ?: '');
    if ($id === '') return $this->jsonOut(['ok' => false, 'error' => 'id yok'], 400);
    $r = $this->daemonRequest('POST', '/api/close?id=' . rawurlencode($id), '{}');
    return $this->jsonOut($r);
  }
}
