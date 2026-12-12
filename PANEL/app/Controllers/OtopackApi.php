<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/**
 * Herkese acik uc noktalar (otopack/patcher okur). Oturum gerektirmez, sadece okuma.
 *   GET Otopack/Durum  -> patch.json
 *   GET Otopack/Indir/<dosya>  -> sayacli indirme (Range destekli)
 */
class OtopackApi extends BaseController
{
  public function Durum()
  {
    $json = model('Otopack_model')->publicStatus();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Access-Control-Allow-Origin: *');
    echo $json;
    exit;
  }

  public function Indir(...$segments)
  {
    $m = model('Otopack_model');
    $rel = implode('/', array_map('rawurldecode', $segments));
    $f = $m->fileForDownload($rel);
    if (!$f) {
      header('HTTP/1.1 404 Not Found');
      header('Content-Type: text/plain; charset=utf-8');
      echo 'Dosya bulunamadi';
      exit;
    }
    [$rel, $path] = $f;
    $size = filesize($path);
    $start = 0;
    $end = $size - 1;
    $partial = false;
    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $mm)) {
      if ($mm[1] !== '') {
        $start = (int) $mm[1];
        if ($mm[2] !== '') {
          $end = min((int) $mm[2], $size - 1);
        }
      } elseif ($mm[2] !== '') {
        $start = max(0, $size - (int) $mm[2]);
      }
      if ($start > $end || $start >= $size) {
        header('HTTP/1.1 416 Range Not Satisfiable');
        header('Content-Range: bytes */' . $size);
        exit;
      }
      $partial = true;
    }
    if ($start === 0) {
      $m->recordDownload($rel);
    }
    while (ob_get_level()) {
      ob_end_clean();
    }
    @set_time_limit(0);
    header($partial ? 'HTTP/1.1 206 Partial Content' : 'HTTP/1.1 200 OK');
    header('Content-Type: application/octet-stream');
    header('Accept-Ranges: bytes');
    header('Content-Disposition: attachment; filename="' . basename($rel) . '"');
    header('Content-Length: ' . ($end - $start + 1));
    if ($partial) {
      header("Content-Range: bytes $start-$end/$size");
    }
    $fh = fopen($path, 'rb');
    fseek($fh, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fh)) {
      $buf = fread($fh, min(1048576, $left));
      if ($buf === false || $buf === '') {
        break;
      }
      echo $buf;
      $left -= strlen($buf);
      flush();
      if (connection_aborted()) {
        break;
      }
    }
    fclose($fh);
    exit;
  }
}
