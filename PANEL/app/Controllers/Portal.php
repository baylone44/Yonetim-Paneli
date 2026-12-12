<?php
namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Oyuncu portali (Hira temasi). Herkese acik; yonetim paneli oturumundan bagimsizdir
 * (oturum anahtarlari portal_*). Panel controller'larina ve filtrelerine dokunmaz.
 */
class Portal extends Controller
{
  protected $helpers = ['url', 'form'];

  private $model;
  private $ayar = [];

  public function __construct()
  {
    $this->model = model('Portal_model');
  }

  /* ---------------------------------------------------------------- yardimcilar */

  private function Sayfa(string $view, array $data = [], string $title = '')
  {
    $this->ayar = $this->model->Ayarlar();
    $layout = [
      'ayar'     => $this->ayar,
      'baslik'   => $title,
      'giris'    => $this->Giris(),
      'oyuncular' => $this->model->Oyuncular(5),
      'loncalar' => $this->model->Loncalar(5),
      'istatistik' => $this->model->Istatistik(),
      'icerik'   => view('Portal/' . $view, array_merge($data, ['ayar' => $this->ayar])),
    ];
    return view('Portal/layout', $layout);
  }

  /** Oturumdaki portal hesabi (yoksa null). */
  private function Giris(): ?array
  {
    $id = (int) session('portal_aid');
    return $id > 0 ? ['id' => $id, 'login' => (string) session('portal_login')] : null;
  }

  private function Mesaj(string $tur, string $metin): void
  {
    session()->setFlashdata('portal_mesaj', ['tur' => $tur, 'metin' => $metin]);
  }

  private function IstekSinir(string $ad, int $max, int $saniye): bool
  {
    try {
      $cache = \Config\Services::cache();
      $key = 'portal_' . $ad . '_' . md5($this->request->getIPAddress());
      $n = (int) $cache->get($key);
      if ($n >= $max) {
        return false;
      }
      $cache->save($key, $n + 1, $saniye);
    } catch (\Throwable $e) {
      // sayac yoksa sinirsiz birakmak yerine devam; yalnizca hizi sinirlayamayiz
    }
    return true;
  }

  /* ---------------------------------------------------------------- sayfalar */

  public function Index()
  {
    return $this->Sayfa('index', ['haberler' => $this->model->Haberler(6)]);
  }

  public function Haber($id = 0)
  {
    $haber = $this->model->Haber((int) $id);
    if (!$haber) {
      return redirect()->to(base_url('portal'));
    }
    return $this->Sayfa('haber', ['haber' => $haber], (string) ($haber['title'] ?? 'Haber'));
  }

  public function GirisYap()
  {
    if ($this->Giris()) {
      return redirect()->to(base_url('portal/profil'));
    }
    if (strtolower($this->request->getMethod()) === 'post') {
      $login = trim((string) $this->request->getPost('login'));
      $pass = (string) $this->request->getPost('password');
      $res = $this->model->GirisDene($login, $pass, $this->request->getIPAddress());
      if ($res['ok']) {
        session()->regenerate();
        session()->set(['portal_aid' => (int) $res['account']['id'], 'portal_login' => (string) $res['account']['login']]);
        return redirect()->to(base_url('portal/profil'));
      }
      $this->Mesaj('error', $res['error']);
      return redirect()->to(base_url('portal/giris'))->withInput();
    }
    return $this->Sayfa('giris', [], 'Giriş');
  }

  public function Kayit()
  {
    $ayar = $this->model->Ayarlar();
    if ($this->Giris()) {
      return redirect()->to(base_url('portal/profil'));
    }
    $kapali = ($ayar['register_status'] ?? '1') === '0';
    if (strtolower($this->request->getMethod()) === 'post' && !$kapali) {
      return $this->KayitYap();
    }
    return $this->Sayfa('kayit', ['kapali' => $kapali], 'Kayıt Ol');
  }

  private function KayitYap()
  {
    $git = redirect()->to(base_url('portal/kayit'))->withInput();
    // bal tuzagi: gercek kullanicilar bu alani gormez
    if ((string) $this->request->getPost('website') !== '') {
      return redirect()->to(base_url('portal'));
    }
    if (!$this->IstekSinir('kayit', 5, 3600)) {
      $this->Mesaj('error', 'Bu bağlantıdan çok fazla kayıt denendi. Bir saat sonra tekrar deneyin.');
      return $git;
    }
    $login = trim((string) $this->request->getPost('login'));
    $pass = (string) $this->request->getPost('password');
    $pass2 = (string) $this->request->getPost('password2');
    $email = trim((string) $this->request->getPost('email'));
    $social = trim((string) $this->request->getPost('ksk'));

    if ($pass !== $pass2) {
      $this->Mesaj('error', 'Şifreler aynı değil.');
      return $git;
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 64) {
      $this->Mesaj('error', 'Geçerli bir e-posta adresi girin.');
      return $git;
    }
    if (!preg_match('/^\d{7}\z/', $social)) {
      $this->Mesaj('error', 'Karakter silme kodu tam 7 rakam olmalı.');
      return $git;
    }
    if ($this->model->EmailKullanimda($email)) {
      $this->Mesaj('error', 'Bu e-posta adresi başka bir hesapta kayıtlı.');
      return $git;
    }
    $res = $this->model->Kayit($login, $pass, $email, $social);
    if (empty($res['ok'])) {
      $this->Mesaj('error', (string) ($res['error'] ?? 'Kayıt tamamlanamadı.'));
      return $git;
    }
    $this->Mesaj('success', 'Hesabınız oluşturuldu. Şimdi giriş yapabilirsiniz.');
    return redirect()->to(base_url('portal/giris'));
  }

  public function Cikis()
  {
    if (strtolower($this->request->getMethod()) === 'post') {
      session()->remove(['portal_aid', 'portal_login']);
    }
    return redirect()->to(base_url('portal'));
  }

  public function Profil()
  {
    $kimlik = $this->Giris();
    if (!$kimlik) {
      return redirect()->to(base_url('portal/giris'));
    }
    $hesap = $this->model->Hesap($kimlik['id']);
    if (!$hesap) {
      session()->remove(['portal_aid', 'portal_login']);
      return redirect()->to(base_url('portal/giris'));
    }
    return $this->Sayfa('profil', [
      'hesap'      => $hesap,
      'karakterler' => $this->model->Karakterler($kimlik['id']),
    ], 'Hesabım');
  }

  public function Siralama($tur = 'oyuncu')
  {
    $sayfa = max(1, min(50, (int) $this->request->getGet('s')));
    $adet = 25;
    if ($tur === 'lonca') {
      return $this->Sayfa('siralama_lonca', [
        'satirlar' => $this->model->Loncalar($adet, ($sayfa - 1) * $adet), 'sayfa' => $sayfa, 'adet' => $adet,
      ], 'Lonca Sıralaması');
    }
    return $this->Sayfa('siralama_oyuncu', [
      'satirlar' => $this->model->Oyuncular($adet, ($sayfa - 1) * $adet), 'sayfa' => $sayfa, 'adet' => $adet,
    ], 'Oyuncu Sıralaması');
  }

  /* ---------------------------------------------------------------- market */

  private function Pazar()
  {
    return model('PortalMarket_model');
  }

  public function Market($kat = 0)
  {
    $m = $this->Pazar();
    $kimlik = $this->Giris();
    $kat = (int) $kat;
    $veri = [
      'hazir'      => $m->Hazir(),
      'kategoriler' => $m->Kategoriler(),
      'aktif'      => $kat,
      'urunler'    => [],
      'kutular'    => [],
      'bakiye'     => $kimlik ? $m->Bakiye($kimlik['id']) : null,
      'giris'      => $kimlik,
    ];
    if ($veri['hazir']) {
      if ($kat > 0) {
        $veri['kategori'] = $m->Kategori($kat);
        $veri['urunler'] = $veri['kategori'] ? $m->Urunler($kat) : [];
      } else {
        $veri['kutular'] = $m->Kutular();
      }
    }
    return $this->Sayfa('market', $veri, 'Market');
  }

  public function MarketKutu($id = 0)
  {
    $kutu = $this->Pazar()->Kutu((int) $id);
    if (!$kutu) {
      return redirect()->to(base_url('portal/market'));
    }
    $kimlik = $this->Giris();
    return $this->Sayfa('market_kutu', [
      'kutu' => $kutu, 'giris' => $kimlik, 'bakiye' => $kimlik ? $this->Pazar()->Bakiye($kimlik['id']) : null,
    ], (string) $kutu['name']);
  }

  public function MarketAl()
  {
    $git = redirect()->to($this->request->getServer('HTTP_REFERER') && strpos((string) $this->request->getServer('HTTP_REFERER'), base_url()) === 0
      ? (string) $this->request->getServer('HTTP_REFERER') : base_url('portal/market'));
    $kimlik = $this->Giris();
    if (!$kimlik) {
      $this->Mesaj('error', 'Satın almak için giriş yapmalısınız.');
      return redirect()->to(base_url('portal/giris'));
    }
    if (strtolower($this->request->getMethod()) !== 'post') {
      return redirect()->to(base_url('portal/market'));
    }
    if (!$this->IstekSinir('market_' . $kimlik['id'], 30, 60)) {
      $this->Mesaj('error', 'Çok hızlı işlem yapıyorsunuz, biraz bekleyin.');
      return $git;
    }
    $tur = (string) $this->request->getPost('tur');
    $m = $this->Pazar();
    if ($tur === 'kutu') {
      $res = $m->SatinAlKutu($kimlik['id'], (int) $this->request->getPost('id'));
    } else {
      $res = $m->SatinAlUrun($kimlik['id'], (int) $this->request->getPost('id'), (int) $this->request->getPost('secenek'));
    }
    if (!empty($res['ok'])) {
      $this->Mesaj('success', $res['ad'] . ' satın alındı (' . $res['fiyat'] . ' EP). Eşya, oyundaki Nesne Market deponuza eklendi. Kalan EP: ' . $res['kalan']);
    } else {
      $this->Mesaj('error', (string) ($res['error'] ?? 'Satın alma tamamlanamadı.'));
    }
    return $git;
  }
}
