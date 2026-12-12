<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\BakimCore;

/**
 * Bakim Komuta Merkezi.
 * Bakim REBOOTSUZ calisir: durum FreeBSD kontrol API'sindeki /usr/game/bakim.flag dosyasina yazilir,
 * oyun core'lari bu dosyayi saniyede bir izler (bkz. baslangic_freebsd/patch_bakim_guard.py).
 */
class Bakim extends BaseController
{
  public $viewFolder = 'Bakim';

  public function __construct()
  {
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  private function canSee(): bool  { return session('is_admin') || IsAllowedViewModule('bakimGorebilsin'); }
  private function canEdit(): bool { return session('is_admin') || IsAllowedViewModule('bakimDuzenleyebilsin'); }
  private function admin(): string { return (string)(session('username') ?: session('user_id')); }

  public function Index()
  {
    if (!$this->canSee()) return redirect()->to(base_url('YetkisizErisim'));
    $core = new BakimCore();
    $state = $core->Sync();
    $viewData = array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'canEdit' => $this->canEdit(),
      'bakim' => $core->model->Get($core->db),
      'state' => $state,
      'whitelist' => $core->model->Whitelist($core->db),
      'gmSayisi' => count($core->model->GmAccounts($core->db)),
      'siteKey' => BakimCore::SiteKey(),
    ]);
    return view($this->viewFolder.'/Index', $viewData);
  }

  /** Canli durum (sayfa 5 sn'de bir sorar) */
  public function Durum()
  {
    if (!$this->canSee()) ResponseResult('error', 'Yetkisiz');
    $core = new BakimCore();
    ResponseResult('success', 'ok', ['state' => $core->Sync()]);
  }

  /** Form alanlarini dogrular ve DB'ye yazar. Hata varsa metin dondurur. */
  private function readFields(BakimCore $core): string
  {
    $r = $this->request;
    $mesaj = trim((string)$r->getPost('mesaj'));
    $sebep = trim((string)$r->getPost('sebep'));
    $bitisRaw = trim((string)$r->getPost('bitis'));
    $bitis = 0;
    if ($bitisRaw !== '') {
      $bitis = (int)strtotime($bitisRaw);
      if ($bitis <= 0) return 'Tahmini bitiş zamanı geçersiz.';
    }
    $ilerleme = max(0, min(100, (int)$r->getPost('ilerleme')));
    $discord = trim((string)$r->getPost('discord'));
    $sosyal = trim((string)$r->getPost('sosyal'));
    foreach ([$discord, $sosyal] as $u) {
      if ($u !== '' && !preg_match('~^https?://[^\s<>"\']+$~i', $u)) return 'Discord/sosyal medya bağlantısı http(s):// ile başlamalı.';
    }
    if (mb_strlen($mesaj) > 200) return 'Bakım mesajı en fazla 200 karakter olabilir.';
    $core->model->Save($core->db, [
      'mesaj' => $mesaj !== '' ? $mesaj : 'Sunucu bakımda.',
      'sebep' => mb_substr($sebep, 0, 250),
      'bitis_ts' => $bitis, 'ilerleme' => $ilerleme,
      'discord_link' => $discord, 'sosyal_link' => $sosyal,
      'auth_kilit' => (int)$r->getPost('auth_kilit') === 1 ? 1 : 0,
      'ilerleme_oto' => (int)$r->getPost('ilerleme_oto') === 1 ? 1 : 0,
    ], $this->admin());
    return '';
  }

  private function run(string $apiPath, array $extra, string $okMsg, string $log, bool $withPayload = true)
  {
    if (!$this->canEdit()) ResponseResult('error', 'Yetkisiz');
    if (strtolower($this->request->getMethod()) !== 'post') ResponseResult('error', 'Geçersiz istek');
    $core = new BakimCore();
    if ($withPayload) {
      $err = $this->readFields($core);
      if ($err !== '') ResponseResult('error', $err);
    }
    $api = $core->Api($apiPath, $extra, $withPayload);
    $state = $core->Sync(!empty($api['ok']) ? $api : null);
    LogAdd($log, 'Bakim', session('user_id'));
    if (empty($api['ok'])) {
      ResponseResult('error', 'Ayarlar kaydedildi ancak oyun sunucusuna iletilemedi: '.($api['error'] ?? 'Kontrol API hatası'), ['state' => $state]);
    }
    ResponseResult('success', $okMsg, ['state' => $state]);
  }

  public function Ayarla() { $this->run('/bakim_ayarla', [], 'Ayarlar kaydedildi ve oyun/siteye iletildi.', 'Bakim ayar'); }
  public function Ac()     { $this->run('/bakim_ac', [], 'Bakım modu AÇILDI (rebootsuz). Yetkisiz oyuncular düşürülüyor.', 'Bakim ON'); }
  public function Kapat()  { $this->run('/bakim_kapat', [], 'Bakım modu KAPATILDI. Giriş serbest.', 'Bakim OFF', false); }
  public function Iptal()  { $this->run('/bakim_iptal', [], 'Planlı bakım iptal edildi.', 'Bakim plan iptal', false); }

  public function Planla()
  {
    $dk = (int)$this->request->getPost('dakika');
    if ($dk < 1 || $dk > 1440) ResponseResult('error', 'Dakika 1 ile 1440 arasında olmalı.');
    $this->run('/bakim_planla', ['dakika' => $dk], $dk.' dakika sonra bakım otomatik başlayacak; her dakika oyuna duyuru geçilir.', 'Bakim planla '.$dk.' dk');
  }

  /* ---------------- beyaz liste ---------------- */

  public function BeyazEkle()
  {
    if (!$this->canEdit()) ResponseResult('error', 'Yetkisiz');
    $core = new BakimCore();
    $err = $core->model->WhitelistAdd($core->db, (string)$this->request->getPost('tip'),
      (string)$this->request->getPost('deger'), (string)$this->request->getPost('aciklama'), $this->admin());
    if ($err !== '') ResponseResult('error', $err);
    $api = $core->Api('/bakim_ayarla');
    LogAdd('Bakim beyaz liste ekle', 'Bakim', session('user_id'));
    ResponseResult('success', 'Beyaz listeye eklendi'.(empty($api['ok']) ? ' (sunucuya iletilemedi: '.($api['error'] ?? '?').')' : '.'));
  }

  public function BeyazSil()
  {
    if (!$this->canEdit()) ResponseResult('error', 'Yetkisiz');
    $core = new BakimCore();
    $core->model->WhitelistDel($core->db, (int)$this->request->getPost('id'));
    $api = $core->Api('/bakim_ayarla');
    LogAdd('Bakim beyaz liste sil', 'Bakim', session('user_id'));
    ResponseResult('success', 'Beyaz listeden çıkarıldı'.(empty($api['ok']) ? ' (sunucuya iletilemedi)' : '.'));
  }

  /* ---------------- eski uyumluluk ---------------- */

  public function Kaydet()
  {
    $_POST['mesaj'] = $_POST['mesaj'] ?? '';
    ((int)$this->request->getPost('aktif') === 1) ? $this->Ac() : $this->Kapat();
  }
}
