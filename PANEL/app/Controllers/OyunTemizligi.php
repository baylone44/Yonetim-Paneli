<?php
namespace App\Controllers;

use App\Libraries\Tur2;

/**
 * Oyun Temizligi (Wipe): kanallar kapaliyken hesap/karakter/esya/depo/pazar/lonca/log verisini siler.
 * Her calistirmada once otomatik yedek alinir; onay kutusuna elle "TEMIZLE" yazilmasi gerekir.
 * Yalniz tam yetkili yonetici calistirabilir.
 */
class OyunTemizligi extends Tur2Base
{
  protected $yetkiGor = 'oyunTemizligiGorebilsin';
  protected $yetkiDuz = 'oyunTemizligiGorebilsin';

  private function secili(): array
  {
    $s = $this->request->getPost('secili');
    $s = is_array($s) ? $s : [];
    return array_values(array_intersect(array_keys(Tur2::wipeKategorileri()), array_map('strval', $s)));
  }

  public function Index()
  {
    if (!Tur2::yonetici()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = Tur2::panelDb();
    Tur2::tablolariHazirla($db);
    $yedekler = [];
    foreach (glob(Tur2::yedekKlasoru() . DIRECTORY_SEPARATOR . 'wipe_*.sql') ?: [] as $f) {
      $yedekler[] = ['ad' => basename($f), 'boyut' => filesize($f), 'tarih' => date('d.m.Y H:i', filemtime($f))];
    }
    rsort($yedekler);
    return $this->sayfa('OyunTemizligi', [
      'kategoriler' => Tur2::wipeKategorileri(),
      'korunanlar'  => Tur2::wipeKorunanlar(),
      'yedekler'    => array_slice($yedekler, 0, 8),
      'gecmis'      => $db->query('SELECT * FROM panel_wipe_log ORDER BY id DESC LIMIT 8')->getResult(),
    ]);
  }

  /** POST: secime gore satir sayilari + kanal durumu */
  public function Onizle()
  {
    if (!Tur2::yonetici()) { return $this->hata('Yalnızca yönetici', 403); }
    if ($r = $this->ajaxKapisi()) { return $r; }
    try {
      $plan = Tur2::wipePlani($this->secili(), (bool) $this->request->getPost('gm_koru'));
    } catch (\Throwable $e) {
      return $this->hata('Oyun veritabanına erişilemedi: ' . $e->getMessage(), 500);
    }
    return $this->js(['ok' => true, 'plan' => $plan, 'kanal' => Tur2::kanalDurumu()]);
  }

  /** POST: yalnizca yedek al (okuma islemi, veri silmez) */
  public function Yedek()
  {
    if (!Tur2::yonetici()) { return $this->hata('Yalnızca yönetici', 403); }
    if ($r = $this->ajaxKapisi()) { return $r; }
    $plan = Tur2::wipePlani($this->secili(), (bool) $this->request->getPost('gm_koru'));
    if (!$plan) { return $this->hata('Önce en az bir kategori seçin'); }
    @set_time_limit(300);
    $y = Tur2::yedekAl($plan);
    LogAdd('Oyun Temizliği yedek: ' . basename($y['dosya']) . ' (' . ($y['ok'] ? 'başarılı' : 'başarısız') . ')', 'OyunTemizligi', session('user_id'));
    return $this->js(['ok' => $y['ok'], 'mesaj' => $y['mesaj'], 'dosya' => basename($y['dosya']), 'boyut' => $y['boyut']]);
  }

  /** POST: yedek + temizle. onay === "TEMIZLE" zorunlu */
  public function Calistir()
  {
    if (!Tur2::yonetici()) { return $this->hata('Yalnızca yönetici', 403); }
    if ($r = $this->ajaxKapisi()) { return $r; }
    if ((string) $this->request->getPost('onay') !== 'TEMIZLE') {
      return $this->hata('Onay kutusuna elle TEMIZLE yazmalısınız');
    }
    $gmKoru = (bool) $this->request->getPost('gm_koru');
    $plan = Tur2::wipePlani($this->secili(), $gmKoru);
    if (!$plan) { return $this->hata('Önce en az bir kategori seçin'); }

    $kanal = Tur2::kanalDurumu();
    if ($kanal['durum'] === 'acik') {
      return $this->hata('Kanallar kapalı değil. ' . $kanal['mesaj'] . '. Önce sunucuyu durdurun.', 409);
    }
    if ($kanal['durum'] === 'bilinmiyor' && !$this->request->getPost('kanal_onay')) {
      return $this->hata('Kanal durumu okunamadı (' . $kanal['mesaj'] . '). Kanalların kapalı olduğunu onay kutusuyla doğrulayın.', 409);
    }

    @set_time_limit(600);
    $y = Tur2::yedekAl($plan);
    if (!$y['ok']) {
      return $this->hata('Yedek alınamadığı için temizlik YAPILMADI: ' . $y['mesaj'], 500);
    }
    $s = Tur2::wipeCalistir($plan, $gmKoru);
    $ozet = implode(', ', array_keys($plan)) . ($gmKoru ? ' (gm hesapları korundu)' : '');
    Tur2::panelDb()->table('panel_wipe_log')->insert([
      'tarih' => date('Y-m-d H:i:s'), 'kullanici' => (string) (session('username') ?: session('user_id')),
      'yedek' => basename($y['dosya']), 'ozet' => $ozet . ' | ' . $s['mesaj'],
    ]);
    LogAdd('Oyun Temizliği çalıştırıldı: ' . $ozet . ' | yedek=' . basename($y['dosya']) . ' | ' . $s['mesaj'], 'OyunTemizligi', session('user_id'));
    return $this->js(['ok' => $s['ok'], 'mesaj' => $s['mesaj'] . ' — yedek: ' . basename($y['dosya']), 'sonuc' => $s['sonuc']]);
  }
}
