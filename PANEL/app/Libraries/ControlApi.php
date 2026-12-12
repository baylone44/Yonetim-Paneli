<?php
namespace App\Libraries;

/**
 * FreeBSD kontrol API'si (freebsd_control_api.py, port 19501) istemcisi.
 * Token yalnizca X-Control-Token basligiyla gider; tarayiciya hic verilmez.
 */
class ControlApi
{
  public function Get(string $pathQuery, int $timeout = 8): array
  {
    return $this->Request('GET', $pathQuery, null, $timeout);
  }

  /** JSON govdeli POST (ornegin /proto_apply) */
  public function Post(string $pathQuery, array $payload, int $timeout = 30): array
  {
    return $this->Request('POST', $pathQuery, json_encode($payload, JSON_UNESCAPED_UNICODE), $timeout);
  }

  /**
   * Ham baytlari sunucudaki beyaz listeli dosyaya yazar (yedekli, atomik). Elle dosya yukleme gerekmez.
   * @return array ok, path, bytes, backup | error
   */
  public function PutFile(string $name, string $raw): array
  {
    return $this->Post('/file_put', ['name' => $name, 'content_b64' => base64_encode($raw)], 30);
  }

  private function Request(string $method, string $pathQuery, ?string $body, int $timeout): array
  {
    if (!defined('SERVER_CONTROL_URL') || !defined('SERVER_CONTROL_TOKEN')) {
      return ['ok' => false, 'error' => 'Settings.php içinde sunucu kontrol API ayarı yok'];
    }
    $url = parse_url(SERVER_CONTROL_URL);
    $host = $url['host'] ?? '';
    $port = (int) ($url['port'] ?? 19501);
    // SSH yedek tuneli: VDS saglayicisi tum API portlarini engelliyorsa istek SSH (yalniz relay komutu) uzerinden gider
    $cfgT = \ServerConfig::load();
    if (($cfgT['ApiMod'] ?? '') === 'ssh') {
      if (!class_exists('WizardTools')) { require_once APPPATH . 'Config/WizardTools.php'; }
      $json = \WizardTools::sshTunelIstek($host, (int) ($cfgT['SshPort'] ?? 22), $method, $pathQuery, $body, max($timeout, 15));
      if (empty($json['ok']) && !isset($json['services'])) { $json['ok'] = false; $json['error'] = (string) ($json['error'] ?? $json['hata'] ?? 'SSH tüneli yanıt vermedi'); }
      return $json;
    }
    $fp = @fsockopen($host, $port, $errno, $errstr, 3);
    if (!$fp) {
      return ['ok' => false, 'unreachable' => true, 'error' => "Kontrol API'ye bağlanılamadı ($host:$port)"];
    }
    stream_set_timeout($fp, $timeout);
    $head = "{$method} {$pathQuery} HTTP/1.0\r\n"
      . "Host: {$host}\r\n"
      . 'X-Control-Token: ' . SERVER_CONTROL_TOKEN . "\r\n";
    if ($body !== null) {
      $head .= "Content-Type: application/json\r\nContent-Length: " . strlen($body) . "\r\n";
    }
    fwrite($fp, $head . "Connection: close\r\n\r\n" . ($body ?? ''));
    $raw = '';
    while (!feof($fp)) {
      $chunk = fread($fp, 8192);
      if ($chunk === false || $chunk === '') {
        break;
      }
      $raw .= $chunk;
      if (strlen($raw) > 2000000) {
        break;
      }
    }
    fclose($fp);
    $pos = strpos($raw, "\r\n\r\n");
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) {
      return ['ok' => false, 'error' => 'Kontrol API yanıt vermedi (zaman aşımı veya bozuk yanıt)'];
    }
    if (empty($json['ok'])) {
      $error = (string) ($json['error'] ?? 'bilinmeyen hata');
      if ($error === 'unknown action') {
        $json['outdated'] = true;
        $error = 'Sunucudaki kontrol API eski sürüm. Yükleme betiğini çalıştırın.';
      } elseif ($error === 'baska bir islem suruyor') {
        $error = 'Sunucuda başka bir işlem sürüyor.';
      }
      $json['ok'] = false;
      $json['error'] = $error;
    }
    return $json;
  }
}
