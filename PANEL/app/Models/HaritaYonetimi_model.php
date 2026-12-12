<?php
namespace App\Models;

/**
 * Harita Yönetimi: tek doğruluk kaynağı oyunun okuduğu regen / stone / boss.txt.
 * Okuma/yazma FreeBSD kontrol API'si üzerinden yapılır (panel_map.py).
 * Harita görselleri assets/img/harita altındadır (writable/harita_araclari/harita_cikar.py üretir).
 */
class HaritaYonetimi_model
{
  public function Liste(): array
  {
    $res = $this->Api('GET', '/map_list');
    if (empty($res['ok'])) return $res;
    $images = $this->Gorseller();
    $names = $this->Adlar();
    foreach ($res['maps'] as &$map) {
      $map['title'] = $names[$map['name']]['ad'] ?? null;
      $map['image'] = $images[$map['name']]['url'] ?? null;
      $map['source'] = !empty($images[$map['name']]['esdeger']) ? $images[$map['name']]['kaynak'] : null;
    }
    unset($map);
    return $res;
  }

  public function Harita(string $name): array
  {
    return $this->Api('GET', '/map_get?map=' . rawurlencode($name));
  }

  public function Ara(string $kind, string $q): array
  {
    return $this->Api('GET', '/map_search?kind=' . rawurlencode($kind) . '&q=' . rawurlencode($q));
  }

  public function Ekle(array $data): array
  {
    return $this->Api('POST', '/map_add', json_encode($data), 20);
  }

  public function Sil(array $data): array
  {
    return $this->Api('POST', '/map_delete', json_encode($data), 20);
  }

  public function Guncelle(array $data): array
  {
    return $this->Api('POST', '/map_update', json_encode($data), 20);
  }

  /** Dikdörtgen alana toplu dağıtım (dry=1 önizleme). */
  public function Toplu(array $data): array
  {
    return $this->Api('POST', '/map_bulk', json_encode($data), 60);
  }

  /** Haritalar arası kopyalama (dry=1 önizleme). */
  public function Kopyala(array $data): array
  {
    return $this->Api('POST', '/map_copy', json_encode($data), 60);
  }

  public function GeriAl(array $data): array
  {
    return $this->Api('POST', '/map_undo', json_encode($data), 20);
  }

  /** Noktaların oyunda yürünebilir olup olmadığı (server_attr). */
  public function Yurunebilir(array $data): array
  {
    return $this->Api('POST', '/map_walk', json_encode($data), 30);
  }

  public function Durum(): array
  {
    $res = $this->Api('GET', '/status');
    if (empty($res['ok'])) return $res;
    $cores = [];
    foreach ($res['services'] ?? [] as $service) {
      if (preg_match('/^ch\d+-/', (string) $service['name'])) {
        $cores[$service['name']] = ['running' => !empty($service['running']), 'pid' => $service['pid'] ?? null];
      }
    }
    return ['ok' => true, 'cores' => (object) $cores];
  }

  /** Yalnızca açık core yeniden başlatılır; sonuç durum sorgusuyla doğrulanır. */
  public function YenidenBaslat(string $core): array
  {
    $before = $this->Durum();
    if (empty($before['ok'])) return $before;
    $old = ((array) $before['cores'])[$core] ?? null;
    if (!$old || !$old['running']) {
      return ['ok' => false, 'error' => "$core açık değil; kapalı core bu sayfadan başlatılmaz"];
    }
    // Kapanış 45 sn'ye kadar sürebilir
    $res = $this->Api('GET', '/restart?target=' . rawurlencode($core), null, 120);
    $after = $this->Durum();
    $new = !empty($after['ok']) ? (((array) $after['cores'])[$core] ?? null) : null;
    if ($new && $new['running'] && $new['pid'] != $old['pid']) {
      return ['ok' => true, 'core' => $core, 'pid' => $new['pid']];
    }
    $error = $res['error'] ?? ($res['start']['results'][0]['output'] ?? 'core yeni süreçle açılmadı');
    return ['ok' => false, 'error' => "$core yeniden başlatılamadı: $error. Sistem Aç / Kapat sayfasından kontrol edin."];
  }

  /** Türkçe harita adları (harita_cikar.py --adlar üretir). */
  private function Adlar(): array
  {
    $file = FCPATH . 'assets/img/harita/adlar.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    return is_array($data) ? $data : [];
  }

  private function Gorseller(): array
  {
    $file = FCPATH . 'assets/img/harita/haritalar.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $out = [];
    foreach (is_array($data) ? $data : [] as $name => $info) {
      $path = FCPATH . 'assets/img/harita/' . basename((string) ($info['dosya'] ?? ''));
      if (is_file($path)) {
        $info['url'] = base_url('assets/img/harita/' . rawurlencode(basename($path))) . '?v=' . filemtime($path);
        $out[$name] = $info;
      }
    }
    return $out;
  }

  private function Api(string $method, string $pathQuery, ?string $body = null, int $timeout = 20): array
  {
    if (!defined('SERVER_CONTROL_URL') || !defined('SERVER_CONTROL_TOKEN')) {
      return ['ok' => false, 'error' => 'Settings.php içinde sunucu kontrol API ayarı yok'];
    }
    $url = parse_url(SERVER_CONTROL_URL);
    $host = $url['host'] ?? '';
    $port = (int) ($url['port'] ?? 19501);
    $fp = @fsockopen($host, $port, $errno, $errstr, 4);
    if (!$fp) {
      return ['ok' => false, 'error' => "Sunucu kontrol API'sine bağlanılamadı ($host:$port)"];
    }
    stream_set_timeout($fp, $timeout);
    $request = "{$method} {$pathQuery} HTTP/1.0\r\n"
      . "Host: {$host}\r\n"
      . 'X-Control-Token: ' . SERVER_CONTROL_TOKEN . "\r\n"
      . "Connection: close\r\n";
    if ($body !== null) {
      $request .= "Content-Type: application/json; charset=utf-8\r\n"
        . 'Content-Length: ' . strlen($body) . "\r\n";
    }
    fwrite($fp, $request . "\r\n" . (string) $body);
    $raw = stream_get_contents($fp, 8 * 1024 * 1024);
    $meta = stream_get_meta_data($fp);
    fclose($fp);
    $pos = is_string($raw) ? strpos($raw, "\r\n\r\n") : false;
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) {
      $error = !empty($meta['timed_out']) ? 'Sunucu zamanında yanıt vermedi' : 'Sunucu kontrol API yanıtı okunamadı';
      return ['ok' => false, 'error' => $error];
    }
    // /status ve /restart yanıtları da "ok" alanı taşır
    if (empty($json['ok'])) {
      if (($json['error'] ?? '') === 'unknown action') {
        $json['error'] = 'Sunucudaki kontrol API eski sürüm (harita uçları yok)';
      }
      $json['ok'] = false;
    }
    return $json;
  }
}
