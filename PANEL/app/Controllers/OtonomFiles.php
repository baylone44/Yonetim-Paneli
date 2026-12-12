<?php

namespace App\Controllers;
use App\Controllers\BaseController;

/**
 * Otonom Files Tanima & Uyum Durumu (Ayarlar > Sistem Doktoru sayfasindaki ust kart).
 * VDS'teki files_kesif.py ile konusur (Kontrol API: /kesif, /kesif_yedek, /kesif_geri, /watchdog_* ...).
 * Yalniz tam yetkili yonetici kullanabilir. Tum yanitlar JSON: {success: ...} | {error: ...}.
 */
class OtonomFiles extends BaseController
{
  public function __construct()
  {
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
    if (!class_exists('WizardTools')) { require_once APPPATH . 'Config/WizardTools.php'; }
  }

  private function yetkili(): bool
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  private function hata(string $m, int $kod = 200)
  {
    return $this->response->setStatusCode($kod)->setJSON(['error' => $m]);
  }

  private function api(): \App\Libraries\ControlApi { return new \App\Libraries\ControlApi(); }

  /** API sonucunu {success,veri} / {error} bicimine cevirir. */
  private function apiYanit(array $r, string $basari)
  {
    if (!empty($r['ok'])) { return $this->response->setJSON(['success' => $basari, 'veri' => $r]); }
    $m = (string) ($r['hata'] ?? $r['error'] ?? 'Sunucu yanıt vermedi');
    if (!empty($r['unreachable']) || stripos($m, 'bilinmeyen islem') !== false) {
      $m .= ' — VDS’teki Kontrol API eski sürüm olabilir: Ayarlar → Taşıma sayfasından “VDS ile senkronla” yapın.';
    }
    return $this->hata($m);
  }

  /** Panelin kullandigi kesif ozeti (writable/files_kesif.json) */
  public static function ozet(): array
  {
    $f = WRITEPATH . 'files_kesif.json';
    if (!is_file($f)) { return []; }
    $j = json_decode((string) file_get_contents($f), true);
    return is_array($j) ? $j : [];
  }

  /**
   * Kritik ayar degisikliginden once otomatik VDS yedegi (yalniz ayar dosyalari; ~1 sn). Hata ayar kaydini durdurmaz.
   * @return string yedek kimligi ya da bos
   */
  public static function otoYedek(string $neden): string
  {
    try {
      $r = (new \App\Libraries\ControlApi())->Get('/kesif_yedek?neden=' . rawurlencode(preg_replace('/[^A-Za-z0-9_]/', '', $neden) ?: 'ayar') . '&db=0', 60);
      return !empty($r['ok']) ? (string) ($r['id'] ?? '') : '';
    } catch (\Throwable $e) { return ''; }
  }

  // ------------------------------------------------------------------ Tarama

  /** Filesi Yeniden Tara: kesif + panel ayarlarini (karakter seti, bakiye, HWID, kaynak kod yollari) gunceller */
  public function Tara()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $k = $this->api()->Get('/kesif', 90);
    if (empty($k['ok'])) { return $this->apiYanit($k, ''); }
    $deg = \WizardTools::kesifKaydet($k);
    unset($deg['p2pChannel']);   // kanal listesi P2P ayarlarinda elle yonetilir; tarama ezmez
    $eski = \ServerConfig::load(); $fark = [];
    foreach ($deg as $a => $v) { if (($eski[$a] ?? null) !== $v) { $fark[] = $a; } }
    if ($fark) {
      self::otoYedek('ayar_degisikligi');
      \ServerConfig::update($deg);
    }
    LogAdd('Otonom files taraması yapıldı (' . count($fark) . ' ayar güncellendi)', 'Ayarlar/AiDoktor', session('user_id'));
    return $this->response->setJSON(['success' => 'Tarama tamamlandı (' . round(((int) ($k['sure_ms'] ?? 0)) / 1000, 1) . ' sn)' . ($fark ? ' · güncellenen ayarlar: ' . implode(', ', $fark) : ' · ayarlar zaten uyumlu'), 'yenile' => true]);
  }

  // ------------------------------------------------------------------ Bekci / gece yedegi

  public function Durum()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    return $this->apiYanit($this->api()->Get('/watchdog_durum', 15), 'ok');
  }

  public function Bekci()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $ac = (string) $this->request->getPost('ac') === '1';
    $r = $this->api()->Get($ac ? '/watchdog_ac' : '/watchdog_kapa', 20);
    if (!empty($r['ok'])) { LogAdd('Bekçi (watchdog) ' . ($ac ? 'açıldı' : 'kapatıldı'), 'Ayarlar/AiDoktor', session('user_id')); }
    return $this->apiYanit($r, $ac ? 'Bekçi açıldı: çöken MySQL, Kontrol API ve oyun çekirdekleri dakikada bir kontrol edilip yeniden başlatılır.' : 'Bekçi kapatıldı.');
  }

  public function GeceYedek()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $ac = (string) $this->request->getPost('ac') === '1';
    $r = $this->api()->Get($ac ? '/gece_yedek_ac' : '/gece_yedek_kapa', 20);
    if (!empty($r['ok'])) { LogAdd('Gece yedeği ' . ($ac ? 'açıldı' : 'kapatıldı'), 'Ayarlar/AiDoktor', session('user_id')); }
    return $this->apiYanit($r, $ac ? 'Gece yedeği açıldı: her gece 04:00’te alınır, son 5 yedek saklanır.' : 'Gece yedeği kapatıldı.');
  }

  // ------------------------------------------------------------------ Yedek / geri donus

  public function Yedekler()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    return $this->apiYanit($this->api()->Get('/kesif_yedekler', 20), 'ok');
  }

  public function YedekAl()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    @set_time_limit(1900);
    $db = (string) $this->request->getPost('db') !== '0';
    $r = $this->api()->Get('/kesif_yedek?neden=panel&db=' . ($db ? '1' : '0'), 1800);
    if (!empty($r['ok'])) { LogAdd('VDS yedeği alındı (' . ($r['id'] ?? '') . ')', 'Ayarlar/AiDoktor', session('user_id')); }
    return $this->apiYanit($r, 'Yedek alındı: ' . ($r['id'] ?? '') . ' (' . (int) ($r['dosya_sayisi'] ?? 0) . ' dosya' . (!empty($r['db']) ? ' + veritabanı' : '') . ')');
  }

  public function GeriDon()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    @set_time_limit(3700);
    $id = (string) $this->request->getPost('id');
    if (!preg_match('/^\d{8}_\d{6}_[A-Za-z0-9_]+$/', $id)) { return $this->hata('Geçersiz yedek kimliği'); }
    $db = (string) $this->request->getPost('db') === '1';
    $r = $this->api()->Get('/kesif_geri?id=' . rawurlencode($id) . '&db=' . ($db ? '1' : '0'), 3600);
    if (!empty($r['ok'])) { LogAdd('Tek tıkla eski haline dönüldü (' . $id . ($db ? ', veritabanı dahil' : '') . ')', 'Ayarlar/AiDoktor', session('user_id')); }
    $yb = (array) ($r['yeniden_baslatilan'] ?? []);
    return $this->apiYanit($r, 'Eski haline dönüldü: ' . (int) ($r['geri_yuklenen_dosya'] ?? 0) . ' dosya geri yüklendi' . (!empty($r['db']) ? ', veritabanı geri yüklendi' : '')
      . ($yb ? ' · yeniden başlatılan: ' . implode(', ', $yb) : '') . (!empty($r['once_alinan_yedek']) ? ' · dönüşten önceki hal de yedeklendi (' . $r['once_alinan_yedek'] . ')' : ''));
  }

  public function HwidEkle()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $r = $this->api()->Get('/kesif_hwid', 60);
    if (!empty($r['ok'])) { \ServerConfig::update(['HwidSutunu' => (string) ($r['sutun'] ?? 'mac')]); }
    return $this->apiYanit($r, !empty($r['eklendi']) ? 'account tablosuna HWID (mac) sütunu eklendi.' : 'HWID sütunu zaten var: ' . ($r['sutun'] ?? ''));
  }

  // ------------------------------------------------------------------ Dinamik Duzenleyici: ekstra dosyalar ve tablolar

  public function DosyaOku()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $yol = (string) $this->request->getPost('yol');
    if (!preg_match('#^/[^\0]{1,400}$#', $yol)) { return $this->hata('Geçersiz dosya yolu'); }
    $r = $this->api()->Get('/kesif_dosya_oku?yol=' . rawurlencode($yol), 20);
    if (!empty($r['ok'])) {
      // API baytlari latin-1 kod noktalari olarak tasir: once ham bayta, sonra UTF-8 degilse Turkce (ISO-8859-9) kabul edilip cevrilir
      $ham = mb_convert_encoding((string) $r['icerik'], 'ISO-8859-1', 'UTF-8');
      $utf = mb_check_encoding($ham, 'UTF-8');
      $r['icerik'] = $utf ? $ham : mb_convert_encoding($ham, 'UTF-8', 'ISO-8859-9');
      $r['kodlama'] = $utf ? 'utf8' : 'latin5';
    }
    return $this->apiYanit($r, 'ok');
  }

  public function DosyaYaz()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $yol = (string) $this->request->getPost('yol');
    $icerik = (string) $this->request->getPost('icerik');
    if (!preg_match('#^/[^\0]{1,400}$#', $yol)) { return $this->hata('Geçersiz dosya yolu'); }
    if (strlen($icerik) > 524288) { return $this->hata('İçerik çok büyük (en fazla 512 KB)'); }
    self::otoYedek('dosya_duzenleme');
    // Dosyanin ozgun kodlamasina geri cevir (Turkce karakterler bozulmasin), sonra bayt-saydam tasima icin latin-1 kod noktalarina
    $bayt = (string) $this->request->getPost('kodlama') === 'latin5' ? mb_convert_encoding($icerik, 'ISO-8859-9', 'UTF-8') : $icerik;
    $r = $this->api()->Post('/kesif_dosya_yaz', ['yol' => $yol, 'icerik' => mb_convert_encoding($bayt, 'UTF-8', 'ISO-8859-1')], 30);
    if (!empty($r['ok'])) { LogAdd('Ekstra sistem dosyası düzenlendi: ' . $yol, 'Ayarlar/AiDoktor', session('user_id')); }
    return $this->apiYanit($r, 'Kaydedildi. Eski hali ' . basename((string) ($r['yedek'] ?? '')) . ' olarak saklandı.');
  }

  /** Kesifte bulunan ekstra tablo mu? (yalniz bunlar duzenlenebilir) */
  private function ekstraTablo(string $db, string $t): bool
  {
    foreach ((array) (self::ozet()['ekstra_tablolar'] ?? []) as $x) { if (($x['db'] ?? '') === $db && ($x['tablo'] ?? '') === $t) { return true; } }
    return false;
  }

  private function oyunDb() { return \Config\Database::connect('metin2'); }

  public function TabloOku()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $db = (string) $this->request->getPost('db'); $t = (string) $this->request->getPost('tablo');
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $t) || !$this->ekstraTablo($db, $t)) { return $this->hata('Bu tablo keşfedilen ekstra sistemler listesinde değil'); }
    try {
      $c = $this->oyunDb();
      $kol = $c->query("SHOW COLUMNS FROM `$db`.`$t`")->getResultArray();
      $pk = array_values(array_map(function ($k) { return $k['Field']; }, array_filter($kol, function ($k) { return $k['Key'] === 'PRI'; })));
      $sat = $c->query("SELECT * FROM `$db`.`$t` LIMIT 200")->getResultArray();
      foreach ($sat as &$s) { foreach ($s as &$h) { if (is_string($h) && !mb_check_encoding($h, 'UTF-8')) { $h = mb_convert_encoding($h, 'UTF-8', 'ISO-8859-9'); } } }
      return $this->response->setJSON(['success' => 'ok', 'kolonlar' => array_column($kol, 'Field'), 'pk' => $pk, 'satirlar' => $sat]);
    } catch (\Throwable $e) { return $this->hata('Tablo okunamadı: ' . substr($e->getMessage(), 0, 150)); }
  }

  public function TabloKaydet()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $db = (string) $this->request->getPost('db'); $t = (string) $this->request->getPost('tablo');
    $kol = (string) $this->request->getPost('kolon'); $deger = (string) $this->request->getPost('deger');
    $anahtar = json_decode((string) $this->request->getPost('anahtar'), true);
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $t) || !$this->ekstraTablo($db, $t)) { return $this->hata('Bu tablo keşfedilen ekstra sistemler listesinde değil'); }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $kol) || !is_array($anahtar) || !$anahtar) { return $this->hata('Geçersiz istek'); }
    try {
      $c = $this->oyunDb();
      $kols = array_column($c->query("SHOW COLUMNS FROM `$db`.`$t`")->getResultArray(), 'Key', 'Field');
      if (!isset($kols[$kol])) { return $this->hata('Sütun bulunamadı'); }
      $pk = array_keys(array_filter($kols, function ($k) { return $k === 'PRI'; }));
      if (!$pk || array_diff($pk, array_keys($anahtar)) || array_diff(array_keys($anahtar), $pk)) { return $this->hata('Birincil anahtarı olmayan tablolar burada düzenlenemez'); }
      $w = []; $b = [$deger];
      foreach ($anahtar as $k => $v) { $w[] = "`$k` = ?"; $b[] = $v; }
      $c->query("UPDATE `$db`.`$t` SET `$kol` = ? WHERE " . implode(' AND ', $w) . ' LIMIT 1', $b);
      LogAdd('Ekstra tablo düzenlendi: ' . $db . '.' . $t . '.' . $kol, 'Ayarlar/AiDoktor', session('user_id'));
      return $this->response->setJSON(['success' => 'Kaydedildi (' . $c->affectedRows() . ' satır)']);
    } catch (\Throwable $e) { return $this->hata('Kaydedilemedi: ' . substr($e->getMessage(), 0, 150)); }
  }

  // ------------------------------------------------------------------ Baslangic Karti ciktilari

  public function BaglantiPaketi()
  {
    if (!$this->yetkili()) { return redirect()->to(base_url('YetkisizErisim')); }
    $c = \ServerConfig::load(); $k = self::ozet();
    $kan = array_values(array_filter(array_map('intval', (array) ($k['kanal_portlari'] ?? $c['p2pChannel'] ?? []))));
    $c['SiteUrl'] = rtrim(base_url(), '/');
    $zip = \WizardTools::baglantiPaketi($c, $kan, (int) ($k['auth_port'] ?? 11002) ?: 11002);
    if (!$zip) { return redirect()->back()->with('error', 'Bağlantı paketi oluşturulamadı (PHP zip eklentisi gerekli).'); }
    return $this->response->download($zip, null)->setFileName('Hazir_Oyun_Baglanti_Paketi.zip');
  }

  public function BilgiTxt()
  {
    if (!$this->yetkili()) { return redirect()->to(base_url('YetkisizErisim')); }
    $c = \ServerConfig::load(); $c['SiteUrl'] = rtrim(base_url(), '/');
    $txt = \WizardTools::bilgilerTxt($c, self::ozet(), (string) session('user_name'));
    LogAdd('Tüm kurulum bilgileri .txt olarak indirildi', 'Ayarlar/AiDoktor', session('user_id'));
    return $this->response->download('sunucu_bilgiler_' . date('Ymd_His') . '.txt', $txt);
  }

  public function MenuGizle()
  {
    if (!$this->yetkili()) { return $this->hata('Yetki yok', 403); }
    $ac = (string) $this->request->getPost('ac') === '1';
    \ServerConfig::update(['MenuModulGizle' => $ac ? 1 : 0]);
    return $this->response->setJSON(['success' => $ac ? 'Kurulu olmayan modüller sol menüde gizlenecek.' : 'Tüm modüller menüde gösterilecek.', 'yenile' => true]);
  }
}
