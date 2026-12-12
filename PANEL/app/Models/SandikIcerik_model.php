<?php
namespace App\Models;

/**
 * Sandik Icerikleri: tek dogruluk kaynagi oyunun okudugu special_item_group.txt.
 * Okuma/yazma FreeBSD kontrol API'si uzerinden yapilir (panel_sig.py).
 * Panel veritabanindan yalnizca esya ikonlari alinir.
 */
class SandikIcerik_model
{
  /** @var array<int,string> */
  private $iconCache = [];

  public function Liste(): array
  {
    return $this->Api('GET', '/sig_list', null, 20);
  }

  public function Icerik(int $vnum): array
  {
    return $this->Api('GET', '/sig_get?vnum=' . $vnum, null, 15);
  }

  public function Ara(string $q): array
  {
    return $this->Api('GET', '/sig_search?q=' . rawurlencode($q), null, 15);
  }

  public function Kaydet(array $payload): array
  {
    // Sunucu core'larin yeniden yuklemesini 12 sn'ye kadar bekler
    return $this->Api('POST', '/sig_save', json_encode($payload), 45);
  }

  private function Api(string $method, string $pathQuery, ?string $body, int $timeout): array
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
    $raw = stream_get_contents($fp, 4 * 1024 * 1024);
    $meta = stream_get_meta_data($fp);
    fclose($fp);
    $pos = is_string($raw) ? strpos($raw, "\r\n\r\n") : false;
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) {
      $error = !empty($meta['timed_out']) ? 'Sunucu zamanında yanıt vermedi' : 'Sunucu kontrol API yanıtı okunamadı';
      return ['ok' => false, 'error' => $error];
    }
    if (empty($json['ok'])) {
      $error = (string) ($json['error'] ?? 'bilinmeyen hata');
      if ($error === 'unknown action') {
        $error = 'Sunucudaki kontrol API eski sürüm (sandık uçları yok)';
      }
      $json['ok'] = false;
      $json['error'] = $error;
    }
    return $json;
  }

  /**
   * vnum listesi icin ikon adresleri (tek sorgu).
   * @param array<int> $vnums
   * @return array<int,string> bulunamayanlar dizide yer almaz
   */
  public function Ikonlar(array $vnums): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums), function ($v) {
      return $v > 0;
    })));
    $missing = array_values(array_diff($vnums, array_keys($this->iconCache)));
    if ($missing) {
      $paths = [];
      try {
        $db = \Config\Database::connect();
        foreach (array_chunk($missing, 500) as $chunk) {
          foreach ($db->table('item_icon')->whereIn('vnum', $chunk)->get()->getResult() as $row) {
            $paths[(int) $row->vnum] = ltrim(str_replace('\\', '/', trim((string) $row->icon)), '/');
          }
        }
      } catch (\Throwable $e) {
        log_message('error', 'SandikIcerik ikon sorgusu: ' . $e->getMessage());
      }
      foreach ($missing as $vnum) {
        $this->iconCache[$vnum] = $this->IkonYolu($vnum, $paths[$vnum] ?? '');
      }
    }
    $out = [];
    foreach ($vnums as $vnum) {
      if ($this->iconCache[$vnum] !== '') {
        $out[$vnum] = $this->iconCache[$vnum];
      }
    }
    return $out;
  }

  private function IkonYolu(int $vnum, string $dbPath): string
  {
    $candidates = [];
    if ($dbPath !== '' && $dbPath !== '-' && $dbPath !== '.png') {
      $candidates[] = $dbPath;
      $candidates[] = basename($dbPath);
    }
    $candidates[] = sprintf('%05d.png', $vnum);
    $candidates[] = $vnum . '.png';
    $candidates[] = sprintf('%05d.png', $vnum - ($vnum % 10)); // +0..+9 esyalar ayni ikon
    foreach (array_unique($candidates) as $file) {
      if (strpos($file, '..') === false && is_file(FCPATH . 'assets/img/icon/' . $file)) {
        return base_url('assets/img/icon/' . implode('/', array_map('rawurlencode', explode('/', $file))));
      }
    }
    return '';
  }
}
