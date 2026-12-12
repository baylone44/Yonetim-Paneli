<?php
namespace App\Libraries;

/**
 * Bakim Komuta Merkezi cekirdegi: panel DB <-> FreeBSD kontrol API <-> oyuncu sitesi senkronu.
 * Hem yonetim controller'i (Bakim) hem herkese acik BakimApi tarafindan kullanilir.
 */
class BakimCore
{
  public $model;
  public $db;

  public function __construct()
  {
    $this->model = model('Bakim_model');
    $this->db = \Config\Database::connect('metin2');
    $this->model->Ensure($this->db);
  }

  /** Site tarafi (bakim.php / guard) icin ortak anahtar; panelde gosterilir. */
  public static function SiteKey(): string
  {
    return substr(hash('sha256', 'bakim-site|' . (defined('SERVER_CONTROL_TOKEN') ? SERVER_CONTROL_TOKEN : '')), 0, 24);
  }

  public static function B64(array $p): string
  {
    return rtrim(strtr(base64_encode(json_encode($p, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
  }

  /** API'ye gidecek yuk: alanlar + beyaz liste (hesap/IP) + GM hesaplari. */
  public function Payload(): array
  {
    $r = $this->model->Get($this->db);
    $acc = []; $ip = [];
    foreach ($this->model->Whitelist($this->db) as $w) {
      if ($w['tip'] === 'ip') $ip[] = $w['deger']; else $acc[] = $w['deger'];
    }
    $acc = array_values(array_unique(array_merge($acc, $this->model->GmAccounts($this->db))));
    return [
      'mesaj' => $r['mesaj'] !== '' ? $r['mesaj'] : 'Sunucu bakımda.',
      'sebep' => $r['sebep'],
      'bitis' => (int)$r['bitis_ts'],
      'bitis_txt' => $r['bitis_ts'] ? date('H:i', (int)$r['bitis_ts']) : '',
      'ilerleme' => (int)$r['ilerleme'],
      'acc' => $acc,
      'ip' => $ip,
      'auth_kilit' => (int)$r['auth_kilit'],
      'site' => ['discord' => $r['discord_link'], 'sosyal' => $r['sosyal_link']],
    ];
  }

  public function Api(string $path, array $extra = [], bool $withPayload = true): array
  {
    $q = $path . '?';
    foreach ($extra as $k => $v) $q .= rawurlencode($k) . '=' . rawurlencode((string)$v) . '&';
    if ($withPayload) $q .= 'b64=' . self::B64($this->Payload());
    return (new ControlApi())->Get(rtrim($q, '?&'), 20);
  }

  /** API durumunu panel DB'sine ve oyuncu sitesine yansitir. Doner: birlesik durum. */
  public function Sync(?array $api = null): array
  {
    $r = $this->model->Get($this->db);
    if ($api === null) $api = (new ControlApi())->Get('/bakim_durum', 6);
    $ok = !empty($api['ok']) && array_key_exists('aktif', $api);
    if ($ok) {
      $f = [
        'aktif' => (int)$api['aktif'],
        // FreeBSD saati panel saatinden farkli olabilir: mutlak zamani degil kalan sureyi panel saatine cevir
        'plan_ts' => ((int)($api['plan_kalan'] ?? 0) > 0) ? time() + (int)$api['plan_kalan'] : 0,
        'plan_total' => (int)($api['plan_total'] ?? 0),
        'started_ts' => ((int)$api['aktif'] === 1 && (int)($api['started_at'] ?? 0) > 0)
          ? time() - max(0, (int)($api['sunucu_saat'] ?? 0) - (int)$api['started_at']) : 0,
      ];
      $changed = false;
      foreach ($f as $k => $v) {
        if ($k === 'plan_ts' || $k === 'started_ts') { if (($v === 0) !== ((int)$r[$k] === 0) || ($v !== 0 && abs($v - (int)$r[$k]) > 5)) $changed = true; }
        elseif ((int)$r[$k] !== $v) $changed = true;
      }
      if ($changed) { $this->model->Save($this->db, $f); $r = $this->model->Get($this->db); }
    }
    // Ilerleme: otomatikse bakim baslangicindan tahmini bitise dogru sayaca gore akar
    $oto = (int)$r['ilerleme_oto'] === 1;
    $ilerleme = (int)$r['ilerleme'];
    if ($oto && (int)$r['aktif'] === 1 && (int)$r['started_ts'] > 0 && (int)$r['bitis_ts'] > (int)$r['started_ts']) {
      $ilerleme = (int)max(0, min(100, round(100 * (time() - (int)$r['started_ts']) / ((int)$r['bitis_ts'] - (int)$r['started_ts']))));
    }
    $state = [
      'api_ok' => $ok,
      'ilerleme_oto' => $oto ? 1 : 0, 'baslangic' => (int)$r['started_ts'],
      'api_error' => $ok ? '' : (string)($api['error'] ?? 'Kontrol API yanıt vermedi'),
      'aktif' => (int)$r['aktif'],
      'mesaj' => $r['mesaj'], 'sebep' => $r['sebep'],
      'bitis' => (int)$r['bitis_ts'], 'ilerleme' => $ilerleme,
      'plan_ts' => (int)$r['plan_ts'], 'plan_total' => (int)$r['plan_total'], 'started_ts' => (int)$r['started_ts'],
      'plan_kalan' => $ok ? (int)($api['plan_kalan'] ?? 0) : max(0, (int)$r['plan_ts'] - time()),
      'auth_kilit' => (int)$r['auth_kilit'],
      'discord' => $r['discord_link'], 'sosyal' => $r['sosyal_link'],
      'server_time' => time(),
    ];
    $site = [
      'aktif' => $state['aktif'], 'mesaj' => $state['mesaj'], 'sebep' => $state['sebep'],
      'bitis' => $state['bitis'], 'ilerleme' => $state['ilerleme'], 'plan_ts' => $state['plan_ts'],
      'discord' => $state['discord'], 'sosyal' => $state['sosyal'],
      'ilerleme_oto' => $state['ilerleme_oto'], 'baslangic' => $state['baslangic'],
    ];
    $hsite = $site;
    if ($oto && $state['baslangic'] > 0 && $state['bitis'] > 0) unset($hsite['ilerleme']); // sayaca gore aktigi icin her saniye yazma
    $hf = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'bakim_site.hash';
    $h = md5(json_encode($hsite));
    if (@file_get_contents($hf) !== $h && $this->model->SiteSync($site)) @file_put_contents($hf, $h);
    return $state;
  }
}
