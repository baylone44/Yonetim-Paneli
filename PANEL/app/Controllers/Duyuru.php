<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\ControlApi;

class Duyuru extends BaseController
{
  public $viewFolder = 'Duyuru';
  public $model;

  /** Desteklenen standart oto-duyuru araliklari (saniye => etiket) */
  public const INTERVALS = [
    0     => 'Kapalı (Sadece Şablon)',
    900   => '15 Dakika',
    1800  => '30 Dakika',
    3600  => '1 Saat',
    21600 => '6 Saat',
  ];

  public function __construct()
  {
    $this->model = model('Yonetim_model');
    $method = strtolower((string)service('router')->methodName());
    if ($method !== 'crontick' && !session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  private function canSee(): bool
  {
    return session('is_admin') || IsAllowedViewModule('duyuruGorebilsin');
  }

  private function canEdit(): bool
  {
    return session('is_admin') || IsAllowedViewModule('duyuruDuzenleyebilsin');
  }

  private function adminName(): string
  {
    $u = session('username');
    if ($u) return (string)$u;
    $id = session('user_id');
    return $id ? ('admin#'.$id) : 'system';
  }

  private function readConst(string $name, $default = null)
  {
    return defined($name) ? constant($name) : $default;
  }

  /**
   * Kanal -> oyun portu haritasi (app/Config/P2P.php).
   * p2pChannel sirasi: [0=>CH1, 1=>CH2, 2=>CH3, 3=>CH4].
   */
  private function channelPortsMap(): array
  {
    $defaults = [
      'ch1' => 12002,
      'ch2' => 12102,
      'ch3' => 12202,
      'ch4' => 12302,
    ];
    $map = $defaults;
    $p2pCh = $this->readConst('p2pChannel', null);
    if (is_array($p2pCh)) {
      $vals = array_values($p2pCh);
      foreach (['ch1', 'ch2', 'ch3', 'ch4'] as $idx => $ch) {
        if (isset($vals[$idx]) && (int)$vals[$idx] > 0) {
          $map[$ch] = (int)$vals[$idx];
        }
      }
    }
    return $map;
  }

  /**
   * Adminpage portlari = oyunun ISTEMCI portlari (input.cpp CInputHandshake):
   *   13099 = game99, 12002 = channel1 — once denenir.
   * P2P_PORT'lar (13100, 12012) @NOTICE'i sessizce yok sayar.
   */
  private function noticePorts(string $kanal = 'all'): array
  {
    $kanal = $this->model->NormalizeDuyuruKanal($kanal);
    $chMap = $this->channelPortsMap();
    if ($kanal !== 'all' && isset($chMap[$kanal])) {
      $p = (int)$chMap[$kanal];
      // Ana kanal portu + core1 yedek portu (+6)
      return array_values(array_unique(array_filter([$p, $p + 6])));
    }

    $ports = [$chMap['ch1'] ?? 12002];
    $p2pPortsVal = $this->readConst('p2pPorts', null);
    if (is_array($p2pPortsVal)) {
      foreach ($p2pPortsVal as $p) $ports[] = (int)$p;
    }
    $p2pChVal = $this->readConst('p2pChannel', null);
    if (is_array($p2pChVal)) {
      foreach ($p2pChVal as $p) $ports[] = (int)$p;
    }
    return array_values(array_unique(array_filter($ports)));
  }

  /**
   * Oyun istemcisi CP1254 / ISO-8859-9 karakter kodlamasi kullanir.
   * Turkce karakterler bozulmadan, desteklenmeyen sus sembolleri temiz esdegerine donusturulur.
   */
  private function encodeForGame(string $utf8): string
  {
    $map = [
      '★' => '*',
      '☆' => '*',
      '✦' => '*',
      '⚡' => '!',
      '🔥' => '!',
      '⚔' => '*',
      '👑' => '*',
      '🎁' => '*',
      '📢' => '!',
      '➜' => '>',
      '→' => '>',
      '←' => '<',
      '—' => '-',
      '–' => '-',
      '“' => '"',
      '”' => '"',
      '’' => "'",
      '‘' => "'",
    ];
    $clean = strtr($utf8, $map);
    $clean = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $clean));
    if (function_exists('iconv')) {
      $enc = @iconv('UTF-8', 'CP1254//TRANSLIT//IGNORE', $clean);
      if ($enc !== false && $enc !== '') return $enc;
    }
    if (function_exists('mb_convert_encoding')) {
      $enc = @mb_convert_encoding($clean, 'ISO-8859-9', 'UTF-8');
      if ($enc !== false && $enc !== '') return $enc;
    }
    return $clean;
  }

  private function resolveTip($r): string
  {
    $raw = (string)($r->getPost('tip') ?? $r->getGet('tip') ?? $r->getVar('tip') ?? 'notice');
    return $this->model->NormalizeDuyuruTip($raw);
  }

  private function resolveKanal($r): string
  {
    $raw = (string)($r->getPost('kanal') ?? $r->getGet('kanal') ?? $r->getVar('kanal') ?? 'all');
    return $this->model->NormalizeDuyuruKanal($raw);
  }

  private function channelLabel(string $kanal): string
  {
    $k = $this->model->NormalizeDuyuruKanal($kanal);
    return $k === 'all' ? 'Tüm Kanallar' : strtoupper($k);
  }

  /**
   * Oyunda:
   *   /n  -> NOTICE      (kucuk bildirim)
   *   /b  -> BIG_NOTICE  (ustten inen buyuk kutu) [ENABLE_FULL_NOTICE]
   * Buyuk icin NOTICE'a ASLA dusme.
   */
  /* PANEL_DUYURU_ALLPORTS */
  /* PANEL_DUYURU_ONCE */
  private function sendInGameNotice(string $mesaj, string $tip = 'notice', string $kanal = 'all'): array
  {
    $mesaj = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $mesaj));
    if ($mesaj === '') return ['ok'=>false,'error'=>'Mesaj boş olamaz'];
    if (function_exists('mb_substr')) $mesaj = mb_substr($mesaj, 0, 120);
    else $mesaj = substr($mesaj, 0, 120);

    $tip = $this->model->NormalizeDuyuruTip($tip);
    $kanal = $this->model->NormalizeDuyuruKanal($kanal);

    if (!function_exists('SendServer')) return ['ok'=>false,'error'=>'SendServer yardımcı fonksiyonu bulunamadı'];
    if ((int)$this->readConst('p2pStatus', 0) !== 1) return ['ok'=>false,'error'=>'P2P bağlantısı kapalı (app/Config/P2P.php)'];

    $host = (string)$this->readConst('p2pHost', '?');
    $payload = $this->encodeForGame($mesaj);
    if (trim($payload) === '') return ['ok'=>false,'error'=>'Mesaj oyun karakter setine dönüştürülemedi'];

    // big = sadece BIG_NOTICE (NOTICE'a asla dusme)
    $types = ($tip === 'big') ? ['BIG_NOTICE'] : ['NOTICE'];
    $ports = $this->noticePorts($kanal);
    $tried = [];
    $lastErr = '';

    foreach ($ports as $port) {
      foreach ($types as $type) {
        try {
          $ret = SendServer($payload, $type, $port);
          $tried[] = "$port/$type";
          if ($ret !== false && trim((string)$ret) !== '') {
            return [
              'ok' => true,
              'port' => $port,
              'ports_ok' => [$port],
              'type' => $type,
              'tip' => $tip,
              'kanal' => $kanal,
              'kanal_label' => $this->channelLabel($kanal),
              'cmd' => ($tip === 'big' ? '/b' : '/n'),
              'host' => $host,
              'ret' => $type.'@'.$port.' ('.$this->channelLabel($kanal).')',
            ];
          }
          $lastErr = "$port/$type yanıt yok";
        } catch (\Throwable $e) {
          $tried[] = "$port/$type";
          $lastErr = $e->getMessage();
        }
      }
    }

    $label = $tip === 'big' ? 'Büyük (/b BIG_NOTICE)' : 'Küçük (/n NOTICE)';
    return [
      'ok' => false,
      'error' => $label.' ['.$this->channelLabel($kanal).'] gönderilemedi: '.implode(', ', $tried).' — '.$lastErr,
      'tried' => $tried,
      'tip' => $tip,
      'kanal' => $kanal,
    ];
  }
  /* /PANEL_DUYURU_ONCE */
  /* /PANEL_DUYURU_ALLPORTS */

  /** Frontend icin zenginlestirilmis sablon satirlari */
  private function formatRows(array $rows, bool $otoMaster): array
  {
    $now = time();
    $out = [];
    foreach ($rows as $r) {
      $tip = $this->model->NormalizeDuyuruTip((string)($r->tip ?? 'notice'));
      $kanal = $this->model->NormalizeDuyuruKanal((string)($r->kanal ?? 'all'));
      $tekrar = (int)($r->tekrar_sn ?? 0);
      $aktif = (int)($r->aktif ?? 1) === 1;
      $lastSent = $r->last_sent_at ?? null;
      $nextIn = null;
      if ($otoMaster && $aktif && $tekrar > 0) {
        if (!$lastSent) {
          $nextIn = 0;
        } else {
          $ts = strtotime((string)$lastSent);
          $nextIn = $ts ? max(0, ($ts + $tekrar) - $now) : 0;
        }
      }
      $out[] = [
        'id' => (int)$r->id,
        'baslik' => $this->model->LocName($r->baslik ?? ''),
        'mesaj' => $this->model->LocName($r->mesaj ?? ''),
        'tip' => $tip,
        'kanal' => $kanal,
        'kanal_label' => $this->channelLabel($kanal),
        'tekrar_sn' => $tekrar,
        'tekrar_label' => $this->formatInterval($tekrar),
        'aktif' => $aktif ? 1 : 0,
        'send_count' => (int)($r->send_count ?? 0),
        'last_sent_at' => $lastSent ?: '',
        'last_sent_ago' => $lastSent ? $this->shortAgo((string)$lastSent) : 'Hiç gönderilmedi',
        'last_status' => (string)($r->last_status ?? ''),
        'last_result' => $this->model->LocName($r->last_result ?? ''),
        'admin' => (string)($r->admin ?? ''),
        'created_at' => (string)($r->created_at ?? ''),
        'next_in_sec' => $nextIn,
      ];
    }
    return $out;
  }

  private function formatLogs(array $logs): array
  {
    $out = [];
    foreach ($logs as $l) {
      $tip = $this->model->NormalizeDuyuruTip((string)($l->tip ?? 'notice'));
      $kanal = $this->model->NormalizeDuyuruKanal((string)($l->kanal ?? 'all'));
      $out[] = [
        'id' => (int)$l->id,
        'duyuru_id' => (int)($l->duyuru_id ?? 0),
        'tip' => $tip,
        'kanal' => $kanal,
        'kanal_label' => $this->channelLabel($kanal),
        'mesaj' => $this->model->LocName($l->mesaj ?? ''),
        'kaynak' => (string)($l->kaynak ?? 'manuel'),
        'durum' => (string)($l->durum ?? 'ok'),
        'detay' => $this->model->LocName($l->detay ?? ''),
        'admin' => (string)($l->admin ?? ''),
        'created_at' => (string)($l->created_at ?? ''),
        'ago' => !empty($l->created_at) ? $this->shortAgo((string)$l->created_at) : '',
      ];
    }
    return $out;
  }

  private function formatInterval(int $sec): string
  {
    if ($sec <= 0) return 'Kapalı';
    if (isset(self::INTERVALS[$sec])) return self::INTERVALS[$sec];
    if ($sec % 3600 === 0) return ($sec / 3600).' Saat';
    if ($sec % 60 === 0) return ($sec / 60).' Dakika';
    return $sec.' Saniye';
  }

  private function shortAgo(string $dt): string
  {
    $ts = strtotime($dt);
    if (!$ts) return $dt;
    $diff = time() - $ts;
    if ($diff < 0) $diff = 0;
    if ($diff < 60) return $diff <= 5 ? 'Az önce' : $diff.' sn önce';
    if ($diff < 3600) return floor($diff / 60).' dk önce';
    if ($diff < 86400) return floor($diff / 3600).' sa önce';
    return floor($diff / 86400).' gün önce';
  }

  private function buildStatePayload($db): array
  {
    $ayar = $this->model->GetDuyuruAyar($db);
    $otoMaster = (int)($ayar->oto_aktif ?? 1) === 1;
    $rows = $this->formatRows($this->model->ListDuyuru($db), $otoMaster);
    $logs = $this->formatLogs($this->model->ListDuyuruLogs($db, 60));

    $activeAuto = 0;
    $totalSent = 0;
    $nextDueSec = null;
    foreach ($rows as $row) {
      $totalSent += (int)$row['send_count'];
      if ($row['aktif'] && $row['tekrar_sn'] > 0) {
        $activeAuto++;
        if ($row['next_in_sec'] !== null) {
          if ($nextDueSec === null || $row['next_in_sec'] < $nextDueSec) {
            $nextDueSec = $row['next_in_sec'];
          }
        }
      }
    }

    return [
      'ok' => true,
      'server_time' => time(),
      'ayar' => [
        'oto_aktif' => $otoMaster ? 1 : 0,
        'last_tick_at' => (string)($ayar->last_tick_at ?? ''),
        'last_tick_ago' => !empty($ayar->last_tick_at) ? $this->shortAgo((string)$ayar->last_tick_at) : 'Henüz çalışmadı',
        'last_tick_source' => (string)($ayar->last_tick_source ?? ''),
      ],
      'stats' => [
        'total_templates' => count($rows),
        'active_auto' => $activeAuto,
        'total_sent' => $totalSent,
        'next_due_sec' => $nextDueSec,
      ],
      'rows' => $rows,
      'logs' => $logs,
    ];
  }

  /** Vadesi gelmis oto-duyurulari calistiran ortak motor */
  private function runAutoTick($db, string $source, string $actor, int $forceId = 0): array
  {
    $this->model->EnsureTables($db);
    $this->model->TouchDuyuruTick($source, $db);

    $ayar = $this->model->GetDuyuruAyar($db);
    $otoMaster = (int)($ayar->oto_aktif ?? 1) === 1;

    if ($forceId > 0) {
      $one = $this->model->GetDuyuru($forceId, $db);
      $due = $one ? [$one] : [];
    } else {
      if (!$otoMaster) {
        return ['ok' => true, 'skipped' => 'oto_kapali', 'checked' => 0, 'sent' => [], 'failed' => []];
      }
      $due = $this->model->DueDuyurular($db);
    }

    $sent = [];
    $failed = [];
    foreach ($due as $item) {
      $id = (int)$item->id;
      $mesaj = $this->model->LocName($item->mesaj ?? '');
      $tip = $this->model->NormalizeDuyuruTip((string)($item->tip ?? 'notice'));
      $kanal = $this->model->NormalizeDuyuruKanal((string)($item->kanal ?? 'all'));

      $res = $this->sendInGameNotice($mesaj, $tip, $kanal);
      $detail = $res['ok'] ? ($res['ret'] ?? ($res['type'].'@'.$res['port'])) : ($res['error'] ?? 'P2P hatası');

      $this->model->RecordDuyuruSent($id, !empty($res['ok']), $detail, $db, true);
      $this->model->AddDuyuruLog($id, $tip, $kanal, $mesaj, $source, !empty($res['ok']), $detail, $actor, $db);

      if (!empty($res['ok'])) {
        $sent[] = ['id' => $id, 'tip' => $tip, 'kanal' => $kanal, 'mesaj' => $mesaj, 'ret' => $detail];
      } else {
        $failed[] = ['id' => $id, 'tip' => $tip, 'kanal' => $kanal, 'error' => $detail];
      }
    }

    return [
      'ok' => true,
      'source' => $source,
      'oto_aktif' => $otoMaster ? 1 : 0,
      'checked' => count($due),
      'sent' => $sent,
      'failed' => $failed,
    ];
  }

  public function Index()
  {
    if (!$this->canSee()) return redirect()->to(base_url('YetkisizErisim'));
    $db = \Config\Database::connect('metin2');
    $this->model->EnsureTables($db);
    $p2pOk = function_exists('SendServer') && (int)$this->readConst('p2pStatus', 0) === 1;
    $state = $this->buildStatePayload($db);

    $viewData = array_merge(ConstantHeader(), [
      'viewFolder' => $this->viewFolder,
      'canEdit' => $this->canEdit(),
      'p2pOk' => $p2pOk,
      'p2pHost' => (string)$this->readConst('p2pHost', '-'),
      'p2pPortsList' => $this->noticePorts('all'),
      'channelMap' => $this->channelPortsMap(),
      'intervals' => self::INTERVALS,
      'initialState' => $state,
      'cronUrl' => base_url('Duyuru/CronTick'),
      'hasControlToken' => (string)$this->readConst('SERVER_CONTROL_TOKEN', '') !== '',
    ]);
    return view($this->viewFolder.'/Index', $viewData);
  }

  public function Veri()
  {
    if (!$this->canSee()) return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Yetkisiz']);
    $db = \Config\Database::connect('metin2');
    return $this->response->setJSON($this->buildStatePayload($db));
  }

  /** Sunucu Kontrol API veya TCP yoklama ile CH1..CH4 + CH99 canli durumu */
  public function KanalDurum()
  {
    if (!$this->canSee()) return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Yetkisiz']);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

    $chMap = $this->channelPortsMap();
    $channels = [];
    $source = 'tcp';

    // Once FreeBSD ControlApi dene
    $api = (new ControlApi())->Get('/status', 4);
    if (!empty($api['ok']) && !empty($api['services']) && is_array($api['services'])) {
      $source = 'control_api';
      $svcMap = [];
      foreach ($api['services'] as $svc) {
        $name = strtolower((string)($svc['name'] ?? ''));
        if ($name !== '') $svcMap[$name] = $svc;
      }
      foreach (['ch1', 'ch2', 'ch3', 'ch4'] as $ch) {
        $running = false;
        if (isset($svcMap[$ch])) {
          $running = !empty($svcMap[$ch]['running']) || (string)($svcMap[$ch]['state'] ?? '') === 'up';
        } else {
          foreach ($svcMap as $sn => $sv) {
            if (strpos($sn, $ch.'-') === 0 && !empty($sv['running'])) {
              $running = true;
              break;
            }
          }
        }
        $channels[$ch] = [
          'label' => strtoupper($ch),
          'port' => $chMap[$ch] ?? 0,
          'online' => $running,
        ];
      }
    } else {
      // ControlApi ulasilamiyorsa hizli TCP port kontrolu
      $host = (string)$this->readConst('p2pHost', '');
      foreach (['ch1', 'ch2', 'ch3', 'ch4'] as $ch) {
        $port = (int)($chMap[$ch] ?? 0);
        $online = false;
        if ($host !== '' && $port > 0) {
          $online = (new \App\Libraries\OyunKomut())->PortOpen($port, 0.5);
        }
        $channels[$ch] = [
          'label' => strtoupper($ch),
          'port' => $port,
          'online' => $online,
        ];
      }
    }

    return $this->response->setJSON([
      'ok' => true,
      'source' => $source,
      'channels' => $channels,
    ]);
  }

  public function Ekle()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $r = service('request');
    $db = \Config\Database::connect('metin2');
    $admin = $this->adminName();

    $baslik = trim((string)$r->getPost('baslik'));
    $mesaj = trim((string)$r->getPost('mesaj'));
    $tip = $this->resolveTip($r);
    $kanal = $this->resolveKanal($r);
    $tekrarSn = max(0, (int)($r->getPost('tekrar_sn') ?? 0));
    $aktif = $r->getPost('aktif') === null ? true : ((int)$r->getPost('aktif') === 1);
    $gonderParam = $r->getPost('gonder');
    $gonder = $gonderParam === null ? true : ((int)$gonderParam === 1);

    $res = $this->model->AddDuyuru($mesaj, $tekrarSn, $admin, $db, $tip, $kanal, $baslik, $aktif, $gonder);
    if (!$res['ok']) responseResult('error', $res['msg']);

    $newId = (int)($res['id'] ?? 0);
    $tip = $res['tip'] ?? $tip;
    $kanal = $res['kanal'] ?? $kanal;

    if (!$gonder) {
      LogAdd('Duyuru şablonu kaydedildi (#'.$newId.' '.$tip.'/'.$kanal.')', 'Duyuru', session('user_id'));
      responseResult('success', 'Duyuru şablonu kaydedildi', [
        'id' => $newId,
        'tip' => $tip,
        'kanal' => $kanal,
        'state' => $this->buildStatePayload($db),
      ]);
    }

    $ingame = $this->sendInGameNotice($mesaj, $tip, $kanal);
    $detail = $ingame['ok'] ? ($ingame['ret'] ?? ($ingame['type'].'@'.$ingame['port'])) : ($ingame['error'] ?? 'P2P');
    $this->model->RecordDuyuruSent($newId, !empty($ingame['ok']), $detail, $db, false);
    $this->model->AddDuyuruLog($newId, $tip, $kanal, $mesaj, 'kaydet+gonder', !empty($ingame['ok']), $detail, $admin, $db);
    LogAdd('Duyuru ekle+gönder tip='.$tip.' kanal='.$kanal, 'Duyuru', session('user_id'));

    $state = $this->buildStatePayload($db);
    if (!$ingame['ok']) {
      responseResult('error', 'Şablon kaydedildi fakat oyuna iletilemedi: '.$detail, [
        'id' => $newId,
        'p2p' => $ingame,
        'tip' => $tip,
        'kanal' => $kanal,
        'state' => $state,
      ]);
    }

    $label = $tip === 'big' ? 'Büyük duyuru (/b)' : 'Küçük duyuru (/n)';
    responseResult('success', $label.' kaydedildi ve yayınlandı ('.$detail.')', [
      'id' => $newId,
      'p2p' => $ingame,
      'tip' => $tip,
      'kanal' => $kanal,
      'state' => $state,
    ]);
  }

  public function Guncelle()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $r = service('request');
    $db = \Config\Database::connect('metin2');
    $id = (int)$r->getPost('id');

    $data = [
      'baslik' => (string)($r->getPost('baslik') ?? ''),
      'mesaj' => (string)($r->getPost('mesaj') ?? ''),
      'tip' => $this->resolveTip($r),
      'kanal' => $this->resolveKanal($r),
      'tekrar_sn' => max(0, (int)($r->getPost('tekrar_sn') ?? 0)),
      'aktif' => (int)($r->getPost('aktif') ?? 1) === 1 ? 1 : 0,
    ];

    $res = $this->model->UpdateDuyuru($id, $data, $this->adminName(), $db);
    if (!$res['ok']) responseResult('error', $res['msg']);
    LogAdd('Duyuru şablonu güncellendi (#'.$id.')', 'Duyuru', session('user_id'));
    responseResult('success', $res['msg'], ['state' => $this->buildStatePayload($db)]);
  }

  public function AnlikGonder()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $r = service('request');
    $db = \Config\Database::connect('metin2');
    $admin = $this->adminName();

    $duyuruId = (int)($r->getPost('id') ?? 0);
    $mesaj = trim((string)$r->getPost('mesaj'));
    $tip = $this->resolveTip($r);
    $kanal = $this->resolveKanal($r);

    // ID verilip mesaj bos gonderildiyse kayitli sablondan oku
    if ($duyuruId > 0 && $mesaj === '') {
      $row = $this->model->GetDuyuru($duyuruId, $db);
      if (!$row) responseResult('error', 'Şablon bulunamadı');
      $mesaj = $this->model->LocName($row->mesaj ?? '');
      $tip = $this->model->NormalizeDuyuruTip((string)($row->tip ?? $tip));
      $kanal = $this->model->NormalizeDuyuruKanal((string)($row->kanal ?? $kanal));
    }

    $ingame = $this->sendInGameNotice($mesaj, $tip, $kanal);
    $detail = $ingame['ok'] ? ($ingame['ret'] ?? ($ingame['type'].'@'.$ingame['port'])) : ($ingame['error'] ?? 'Gönderilemedi');

    if ($duyuruId > 0) {
      $this->model->RecordDuyuruSent($duyuruId, !empty($ingame['ok']), $detail, $db, false);
    }
    $this->model->AddDuyuruLog($duyuruId, $tip, $kanal, $mesaj, $duyuruId > 0 ? 'sablon' : 'anlik', !empty($ingame['ok']), $detail, $admin, $db);
    LogAdd('Anlık duyuru tip='.$tip.' kanal='.$kanal.': '.mb_substr($mesaj, 0, 80), 'Duyuru', session('user_id'));

    $state = $this->buildStatePayload($db);
    if (!$ingame['ok']) {
      responseResult('error', $detail, ['p2p' => $ingame, 'tip' => $tip, 'kanal' => $kanal, 'state' => $state]);
    }

    $label = $tip === 'big' ? 'Büyük duyuru (/b)' : 'Küçük duyuru (/n)';
    responseResult('success', $label.' yayınlandı ('.$detail.')', [
      'p2p' => $ingame,
      'tip' => $tip,
      'kanal' => $kanal,
      'state' => $state,
    ]);
  }

  public function Sil()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $db = \Config\Database::connect('metin2');
    $id = (int)service('request')->getPost('id');
    $res = $this->model->DelDuyuru($id, $db);
    if ($res['ok']) LogAdd('Duyuru şablonu silindi (#'.$id.')', 'Duyuru', session('user_id'));
    responseResult($res['ok'] ? 'success' : 'error', $res['msg'], ['state' => $this->buildStatePayload($db)]);
  }

  public function Toggle()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $r = service('request');
    $db = \Config\Database::connect('metin2');
    $id = (int)$r->getPost('id');
    $on = (int)$r->getPost('on') === 1;
    $tekrarPost = $r->getPost('tekrar_sn');

    if ($tekrarPost !== null && $tekrarPost !== '') {
      $res = $this->model->SetDuyuruSchedule($id, max(0, (int)$tekrarPost), $on, $db);
    } else {
      $res = $this->model->ToggleDuyuru($id, $on, $db);
    }

    if ($res['ok']) LogAdd('Oto-Duyuru #'.$id.' '.($on ? 'AÇIK' : 'KAPALI'), 'Duyuru', session('user_id'));
    responseResult($res['ok'] ? 'success' : 'error', $res['msg'], ['state' => $this->buildStatePayload($db)]);
  }

  public function OtoMaster()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $r = service('request');
    $db = \Config\Database::connect('metin2');
    $on = (int)$r->getPost('on') === 1;
    $res = $this->model->SetDuyuruOtoAktif($on, $this->adminName(), $db);
    if ($res['ok']) LogAdd('Oto-Duyuru motoru '.($on ? 'AÇILDI' : 'DURAKLATILDI'), 'Duyuru', session('user_id'));
    responseResult($res['ok'] ? 'success' : 'error', $res['msg'], ['state' => $this->buildStatePayload($db)]);
  }

  /** Panel acikken periyodik veya manuel zamanlayici kontrolu */
  public function Tick()
  {
    if (!$this->canEdit()) return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Yetkisiz']);
    $r = service('request');
    $db = \Config\Database::connect('metin2');
    $forceId = (int)($r->getPost('force_id') ?? 0);
    $source = $forceId > 0 ? 'oto_manuel' : 'panel_oto';
    $res = $this->runAutoTick($db, $source, $this->adminName(), $forceId);
    $res['state'] = $this->buildStatePayload($db);
    return $this->response->setJSON($res);
  }

  /**
   * Harici Cron / Windows Gorev Zamanlayici / FreeBSD Kontrol API uyumlu uc nokta.
   * Token: X-Control-Token header veya ?token= (Settings.php SERVER_CONTROL_TOKEN ile ayni)
   */
  public function CronTick()
  {
    $expected = (string)$this->readConst('SERVER_CONTROL_TOKEN', '');
    if ($expected === '') {
      return $this->response->setStatusCode(503)->setJSON(['ok' => false, 'error' => 'SERVER_CONTROL_TOKEN tanımlı değil']);
    }
    $r = service('request');
    $given = trim((string)(
      $r->getHeaderLine('X-Control-Token')
      ?: ($_SERVER['HTTP_X_CONTROL_TOKEN'] ?? '')
      ?: $r->getGet('token')
      ?: $r->getPost('token')
      ?: ''
    ));
    if ($given === '' || !hash_equals($expected, $given)) {
      return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'error' => 'Geçersiz token']);
    }

    $db = \Config\Database::connect('metin2');
    $res = $this->runAutoTick($db, 'cron', 'cron');
    return $this->response->setJSON($res);
  }

  public function LogTemizle()
  {
    if (!$this->canEdit()) responseResult('error', 'Yetkisiz işlem');
    $db = \Config\Database::connect('metin2');
    $this->model->EnsureTables($db);
    try {
      $db->query('TRUNCATE TABLE panel_duyuru_log');
      LogAdd('Duyuru gönderim geçmişi temizlendi', 'Duyuru', session('user_id'));
      responseResult('success', 'Gönderim geçmişi temizlendi', ['state' => $this->buildStatePayload($db)]);
    } catch (\Throwable $e) {
      responseResult('error', $e->getMessage());
    }
  }
}
