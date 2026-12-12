<?php
namespace App\Controllers;

use App\Libraries\Tur2;

/**
 * 2. tur modulleri icin ortak denetleyici tabani (oturum, yetki, JSON yaniti, CSRF yenileme).
 */
abstract class Tur2Base extends BaseController
{
  /** Goruntuleme yetkisi anahtari (yonetici her zaman gecer) */
  protected $yetkiGor = '';
  /** Duzenleme yetkisi anahtari */
  protected $yetkiDuz = '';

  public function __construct()
  {
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  protected function gorebilir(): bool
  {
    return Tur2::yetki($this->yetkiGor);
  }

  protected function duzenleyebilir(): bool
  {
    return Tur2::yetki($this->yetkiDuz);
  }

  protected function js(array $veri, int $kod = 200)
  {
    $veri['csrf'] = csrf_hash();
    return $this->response->setStatusCode($kod)->setJSON($veri, true);
  }

  protected function hata(string $mesaj, int $kod = 400)
  {
    return $this->js(['ok' => false, 'mesaj' => $mesaj], $kod);
  }

  /** Yetki yoksa yonlendirme / JSON hata dondurur, varsa null */
  protected function sayfaKapisi()
  {
    return $this->gorebilir() ? null : redirect()->to(base_url('YetkisizErisim'));
  }

  protected function ajaxKapisi(bool $duzenleme = false, bool $postZorunlu = true)
  {
    if (!($duzenleme ? $this->duzenleyebilir() : $this->gorebilir())) {
      return $this->hata('Yetkiniz yok', 403);
    }
    if ($postZorunlu && strtolower($this->request->getMethod()) !== 'post') {
      return $this->hata('Yalnızca POST', 405);
    }
    return null;
  }

  protected function sayfa(string $gorunum, array $veri = [])
  {
    Tur2::tablolariHazirla();
    $veri = array_merge(ConstantHeader(), ['viewFolder' => $gorunum], $veri);
    return view($gorunum . '/Index', $veri);
  }

  /**
   * Dosyalari Kontrol API uzerinden sunucuya yazar (yedekli). Elle dosya yukleme gerekmez.
   * @param array<string,string> $dosyalar ad => ham bayt (hedef kodlamada)
   */
  protected function sunucuyaYaz(array $dosyalar, string $modul)
  {
    $api = new \App\Libraries\ControlApi();
    $yazilan = [];
    foreach ($dosyalar as $ad => $ham) {
      @file_put_contents(Tur2::disaAktarKlasoru() . DIRECTORY_SEPARATOR . $ad, $ham);
      $r = $api->PutFile($ad, $ham);
      if (empty($r['ok'])) {
        LogAdd($ad . ' sunucuya yazılamadı: ' . ($r['error'] ?? '?'), $modul, session('user_id'));
        return $this->hata($ad . ': ' . ($r['error'] ?? 'sunucuya yazılamadı') . (empty($r['outdated']) ? '' : ' (sunucudaki kontrol API güncel değil)'), 502);
      }
      $yazilan[] = $ad;
      LogAdd($ad . ' sunucuya yazıldı → ' . ($r['path'] ?? ''), $modul, session('user_id'));
    }
    return $this->js(['ok' => true, 'mesaj' => implode(' + ', $yazilan) . ' sunucuya yazıldı (önceki sürüm yedeklendi). Oyunun okuması için gerekirse kanalları yeniden başlatın.']);
  }

  protected function dosyaIndir(string $ad, string $ham)
  {
    return $this->response
      ->setHeader('Content-Type', 'text/plain; charset=windows-1254')
      ->setHeader('Content-Disposition', 'attachment; filename="' . $ad . '"')
      ->setHeader('Cache-Control', 'no-store')
      ->setBody($ham);
  }
}
