<?php

namespace App\Controllers;
use App\Controllers\BaseController;
use App\Libraries\ControlApi;
use App\Libraries\OyunKomut;

/**
 * Anasayfa / komuta merkezi.
 *
 * Yetki: sunucu islemleri, saglik, syserr, yedek, reload ve ekonomi radari yalnizca tam yetkili
 * yonetici; oyuncu istatistikleri "anasayfaOnlineGorebilsin"; duyuru "duyuruDuzenleyebilsin".
 */
class Anasayfa extends BaseController
{
  public $viewFolder = "";

  /** Sunucu islemlerinde secilebilen hedefler */
  const HEDEFLER = ['db', 'auth', 'ch1', 'ch2', 'ch3', 'ch4', 'ch99', 'all', 'game'];

  public function __construct()
  {
    $this->viewFolder     = "Anasayfa";
    $this->anasayfaModel  = model('Anasayfa_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  public function Index()
  {
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $viewData['yetki'] = [
      'yonetici'   => $this->yonetici(),
      'istatistik' => $this->istatistikYetkisi(),
      'duyuru'     => $this->duyuruYetkisi(),
    ];
    return view("{$this->viewFolder}/Index",$viewData);
  }

  public function OnBellekleriTemizle()
  {
    if (!IsAllowedViewModule('onBellekTemizleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    helper('filesystem');
    delete_files(FCPATH.'writable/cache/',TRUE,TRUE);
    LogAdd(lang('Genel.onBelleklerTemizlendi'),'#',session('user_id'));
    $alert = [
      'type' => "success",
      'text' => lang('Genel.onBelleklerTemizlendi')
    ];
    session()->setFlashdata('alert',$alert);
    return redirect()->to($this->request->getUserAgent()->getReferrer());
  }

  public function KaranlikTema($type="")
  {
    if ($type=="Ac") {
      setcookie("karanlik_tema","acik",time()+YEAR,'/','');
    }else {
      if (get_cookie("karanlik_tema")){
        setcookie("karanlik_tema","kapat",-1,'/','');
      }
    }
    return redirect()->to($this->request->getUserAgent()->getReferrer());
  }

  /* ------------------------------------------------------------------ okuma uclari */

  /** Ozet kartlari: online oyuncu + bot, hesap/karakter, bakim, oran ve etkinlikler */
  public function Ozet()
  {
    if (!$this->istatistikYetkisi()) return $this->hata('Oyuncu istatistiği yetkiniz yok', 403);
    $this->oturumuBirak();
    $out = ['ok' => true, 'hatalar' => []];
    try {
      $db = \Config\Database::connect('metin2');
      $db->initialize();
    } catch (\Throwable $e) {
      return $this->hata('Oyun veritabanına bağlanılamadı');
    }
    foreach ([
      'sayilar' => function () use ($db) { return $this->anasayfaModel->Ozet($db); },
      'bakim'   => function () use ($db) { return $this->anasayfaModel->Bakim($db); },
      'canli'   => function () use ($db) { return $this->anasayfaModel->OranVeEtkinlik($db); },
      'online'  => function () use ($db) { return $this->online($db); },
    ] as $anahtar => $fn) {
      try {
        $out[$anahtar] = $fn();
      } catch (\Throwable $e) {
        log_message('error', 'Anasayfa ' . $anahtar . ': ' . $e->getMessage());
        $out[$anahtar] = null;
        $out['hatalar'][] = $anahtar;
      }
    }
    return $this->response->setJSON($out);
  }

  /** FreeBSD servisleri, saglik, MySQL ve suren is */
  public function Sunucu()
  {
    if (!$this->yonetici()) return $this->hata('Yetki yok', 403);
    $this->oturumuBirak();
    $api = (new ControlApi())->Get('/status', 10);
    $apiOk = !empty($api['ok']) && isset($api['services']);
    $mysql = ['ok' => false];
    try {
      $mysql = $this->anasayfaModel->MysqlDurum(\Config\Database::connect('metin2'));
    } catch (\Throwable $e) {
      log_message('error', 'Anasayfa mysql: ' . $e->getMessage());
    }
    return $this->response->setJSON([
      'ok'      => $apiOk,
      'error'   => $apiOk ? null : ($api['error'] ?? 'Kontrol API yanıt vermedi'),
      'surum'   => $apiOk ? (int) ($api['api_version'] ?? 1) : 0,
      'servis'  => $apiOk ? $api['services'] : [],
      'sistem'  => $apiOk ? ($api['system'] ?? []) : [],
      'olaylar' => $apiOk ? array_slice($api['events'] ?? [], 0, 12) : [],
      'is'      => $api['job'] ?? null,
      'mesgul'  => !empty($api['busy']),
      'bellek'  => $apiOk ? ($api['memory'] ?? null) : null,
      // sunucudaki API bellek korumasini destekliyor mu
      'bellek_destek' => $apiOk && array_key_exists('memory', $api),
      // sunucu saati ile panel saati farki (sn)
      'saat_farki' => isset($api['time']) ? (int) $api['time'] - time() : null,
      'sunucu_saati' => $api['time'] ?? null,
      'mysql'   => $mysql,
    ]);
  }

  public function Syserr()
  {
    if (!$this->yonetici()) return $this->hata('Yetki yok', 403);
    $this->oturumuBirak();
    return $this->response->setJSON((new ControlApi())->Get('/syserr', 15));
  }

  public function Radar()
  {
    if (!$this->yonetici()) return $this->hata('Yetki yok', 403);
    $this->oturumuBirak();
    try {
      $data = $this->anasayfaModel->Radar(\Config\Database::connect('metin2'));
    } catch (\Throwable $e) {
      log_message('error', 'Anasayfa radar: ' . $e->getMessage());
      return $this->hata('Radar sorgusu çalıştırılamadı');
    }
    return $this->response->setJSON(['ok' => true] + $data);
  }

  public function Yedekler()
  {
    if (!$this->yonetici()) return $this->hata('Yetki yok', 403);
    $this->oturumuBirak();
    return $this->response->setJSON((new ControlApi())->Get('/db_backups', 10));
  }

  /* ------------------------------------------------------------------ islem uclari (POST) */

  /** Baslat / durdur / yeniden baslat. Sunucuda arka plan isi olarak calisir. */
  public function Komut()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $action = (string) $this->request->getPost('action');
    $hedefler = array_values(array_unique(array_filter(explode(',', (string) $this->request->getPost('targets')))));
    if (!in_array($action, ['start', 'stop', 'restart'], true)) return $this->hata('Geçersiz işlem', 400);
    if (!$hedefler || array_diff($hedefler, self::HEDEFLER)) return $this->hata('Geçersiz hedef', 400);
    $target = implode(',', $hedefler);
    // yalnizca yonetici onay kutusunu isaretlerse bellek korumasi atlanir
    $zorla = $action !== 'stop' && $this->request->getPost('mem_force') === '1';
    $res = (new ControlApi())->Get('/job_start?action=' . $action . '&target=' . rawurlencode($target)
      . ($zorla ? '&mem_force=1' : ''), 10);
    if (!empty($res['ok'])) $this->kayit('Sunucu ' . $action . ' ' . $target . ($zorla ? ' (bellek korumasi atlandi)' : ''));
    return $this->response->setJSON($res);
  }

  /** Geri sayim duyurulu guvenli reboot / bakim kapatmasi */
  public function GuvenliReboot()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $sure = (string) $this->request->getPost('seconds');
    $mode = (string) $this->request->getPost('mode');
    $bring = (string) $this->request->getPost('bring');
    if (!preg_match('/\A\d{1,3}\z/', $sure) || ((int) $sure !== 0 && ((int) $sure < 10 || (int) $sure > 900))) {
      return $this->hata('Süre 0 veya 10-900 saniye olmalı', 400);
    }
    if (!in_array($mode, ['reboot', 'shutdown'], true) || !in_array($bring, ['running', 'all'], true)) {
      return $this->hata('Geçersiz seçim', 400);
    }
    $query = '/reboot_start?seconds=' . (int) $sure . '&mode=' . $mode . '&bring=' . $bring
      . '&lock=' . ($this->request->getPost('lock') === '1' ? '1' : '0')
      . '&force=' . ($this->request->getPost('force') === '1' ? '1' : '0');
    $res = (new ControlApi())->Get($query, 10);
    if (!empty($res['ok'])) $this->kayit('Guvenli ' . $mode . ' baslatildi (' . (int) $sure . ' sn, ' . $bring . ')');
    return $this->response->setJSON($res);
  }

  public function RebootIptal()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $res = (new ControlApi())->Get('/reboot_cancel', 10);
    if (!empty($res['ok'])) $this->kayit('Guvenli reboot iptal edildi');
    return $this->response->setJSON($res);
  }

  /** "Beklenmedik kapanma" uyarisini kapatir */
  public function CokmeOnay()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $target = (string) $this->request->getPost('target');
    if (!preg_match('/\A(db|auth|ch(?:[1-4]|99)(?:-(?:main|core\d{1,2}))?)\z/', $target)) {
      return $this->hata('Geçersiz hedef', 400);
    }
    return $this->response->setJSON((new ControlApi())->Get('/crash_ack?target=' . rawurlencode($target), 8));
  }

  /** Hizli GM duyurusu (/n veya buyuk /b) */
  public function Duyuru()
  {
    if ($r = $this->postKontrol($this->duyuruYetkisi())) return $r;
    $mesaj = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $this->request->getPost('mesaj')));
    if ($mesaj === '') return $this->hata('Mesaj boş', 400);
    if (mb_strlen($mesaj) > 100) return $this->hata('Mesaj en fazla 100 karakter olmalı', 400);
    $buyuk = $this->request->getPost('buyuk') === '1';
    $res = (new OyunKomut())->Notice(mb_convert_encoding($mesaj, 'ISO-8859-9', 'UTF-8'), $buyuk);
    if ($res['ok']) $this->kayit('GM duyurusu' . ($buyuk ? ' (buyuk)' : '') . ': ' . $mesaj);
    return $this->response->setJSON($res);
  }

  /** Canli yenileme: RELOAD p / m / q / n */
  public function Yenile()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $tur = (string) $this->request->getPost('tur');
    $res = (new OyunKomut())->Reload($tur);
    if ($res['ok']) $this->kayit('RELOAD ' . $tur);
    return $this->response->setJSON($res);
  }

  /** Syserr dosyasini (arsivleyerek) temizler: hedef 'all' veya tek core */
  public function SyserrTemizle()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $target = (string) $this->request->getPost('target');
    if (!preg_match('/\A(all|db|auth|ch(?:[1-4]|99)(?:-(?:main|core\d{1,2}))?)\z/', $target)) {
      return $this->hata('Geçersiz hedef', 400);
    }
    $res = (new ControlApi())->Get('/syserr_clear?target=' . rawurlencode($target), 20);
    if (!empty($res['ok'])) $this->kayit('Syserr temizlendi: ' . $target);
    return $this->response->setJSON($res);
  }

  public function DosyaYedekler()
  {
    if (!$this->yonetici()) return $this->hata('Yetki yok', 403);
    $this->oturumuBirak();
    return $this->response->setJSON((new ControlApi())->Get('/file_backups', 10));
  }

  /** Sunucuda game.tar.gz veya mysql.tar.gz yedegi (arka planda) */
  public function DosyaYedek()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $tur = (string) $this->request->getPost('tur');
    if (!in_array($tur, ['game', 'mysql'], true)) return $this->hata('Geçersiz yedek türü', 400);
    $res = (new ControlApi())->Get('/file_backup?kind=' . $tur, 10);
    if (!empty($res['ok'])) $this->kayit($tur . '.tar.gz sunucu yedegi baslatildi');
    return $this->response->setJSON($res);
  }

  /** account + player veritabani yedegi (sunucuda, arka planda) */
  public function Yedek()
  {
    if ($r = $this->postKontrol($this->yonetici())) return $r;
    $res = (new ControlApi())->Get('/db_backup', 10);
    if (!empty($res['ok'])) $this->kayit('Anlik DB yedegi baslatildi');
    return $this->response->setJSON($res);
  }

  /* ------------------------------------------------------------------ yardimcilar */

  /** Gercek oyuncu sayisi (sunucu geneli) + canli botlar */
  private function online($db): array
  {
    // etkin bot yoksa core'lara her yenilemede admin komutu gonderme
    $snap = (new OyunKomut())->Snapshot($this->anasayfaModel->EtkinBotSayisi($db) > 0);
    $toplam = [0, 0, 0, 0];
    $core = [];
    foreach ($snap['users'] as $port => $u) {
      // toplam ve bayraklar her core'da sunucu genelidir: toplanmaz, en buyugu alinir
      if ($u[0] >= $toplam[0]) $toplam = [$u[0], $u[1], $u[2], $u[3]];
      $core[$port] = ['oyuncu' => $u[4], 'bot' => count($snap['bots'][$port] ?? [])];
    }
    $botlar = [];
    foreach ($snap['bots'] as $ids) $botlar = array_merge($botlar, $ids);
    return [
      'erisim'  => (bool) $snap['users'],
      'toplam'  => $toplam[0],
      'bayrak'  => ['kirmizi' => $toplam[1], 'sari' => $toplam[2], 'mavi' => $toplam[3]],
      'bot'     => count($botlar),
      'bot_bayrak' => $this->anasayfaModel->BotBayrak($db, $botlar),
      'core'    => (object) $core,
    ];
  }

  private function yonetici(): bool
  {
    return (bool) session('is_admin');
  }

  private function istatistikYetkisi(): bool
  {
    return IsAllowedViewModule('anasayfaOnlineGorebilsin');
  }

  private function duyuruYetkisi(): bool
  {
    return IsAllowedViewModule('duyuruDuzenleyebilsin');
  }

  /** Uzun suren istekler diger istekleri oturum kilidinde bekletmesin */
  private function oturumuBirak(): void
  {
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
  }

  private function postKontrol(bool $yetkili)
  {
    if (!$yetkili) return $this->hata('Bu işlem için yetkiniz yok', 403);
    if (strtolower($this->request->getMethod()) !== 'post') return $this->hata('Yalnızca POST', 405);
    return null;
  }

  private function hata(string $mesaj, int $kod = 200)
  {
    return $this->response->setStatusCode($kod)->setJSON(['ok' => false, 'error' => $mesaj, 'msg' => $mesaj]);
  }

  private function kayit(string $metin): void
  {
    LogAdd(mb_substr($metin, 0, 250), 'Anasayfa/Index', session('user_id'));
  }
}
