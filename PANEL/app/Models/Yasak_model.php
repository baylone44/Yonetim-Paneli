<?php
namespace App\Models;

use App\Libraries\OyunKomut;

/**
 * Ban yonetimi. Yalnizca files'in (C++) gercekten okudugu yerlere yazar:
 *  - Hesap : account.account.status / availDt   (auth her giriste kontrol eder)
 *  - Chat  : BLOCK_CHAT komutu -> player.affect bType=223
 *  - HWID  : account.yasaklimac                 (auth her giriste account.mac degerini karsilastirir)
 *  - IP    : account.iptocountry                (db acilisinda okunur, restart gerekir)
 * Gecmis: player.panel_ban_log
 *
 * Sureler HER ZAMAN veritabani saatiyle (NOW()) hesaplanir.
 * Disari donen metinler UTF-8; oyun veritabanina latin5 yazilir.
 */
class Yasak_model
{
  const LOG = 'player.panel_ban_log';
  const AFFECT_BLOCK_CHAT = 223;
  const MUTE_FOREVER = 315360000;   // 10 yil
  const MAX_SECONDS = 315360000;
  const MAX_BULK = 50;
  // CI4 icinde ":" gecen SQL'de "?" isaretlerini islemez; tarihler parametre olarak verilir
  const PERMANENT_DATE = '2099-01-01 00:00:00';
  const OPEN_DATE = '2000-01-01 00:00:00';

  const DURATIONS = [
    3600    => '1 Saat',
    86400   => '24 Saat',
    604800  => '7 Gün',
    2592000 => '30 Gün',
    0       => 'Süresiz',
  ];

  const REASONS = [
    'Hile / üçüncü parti yazılım',
    'Bot kullanımı',
    'Küfür / hakaret',
    'Reklam / spam',
    'Dolandırıcılık',
    'Oyun açığı (bug) suistimali',
    'Yetkili taklidi',
    'Gerçek para ile satış',
  ];

  private $logReady = false;

  /* ==================== genel ==================== */

  private function Q($db, string $sql, array $binds = [])
  {
    $result = $binds ? $db->query($sql, $binds) : $db->query($sql);
    if ($result === false) {
      $err = $db->error();
      throw new \RuntimeException($err['message'] ?? 'Sorgu hatası');
    }
    return $result;
  }

  private function Rows($db, string $sql, array $binds = []): array
  {
    return $this->Q($db, $sql, $binds)->getResultArray();
  }

  private function Row($db, string $sql, array $binds = []): ?array
  {
    $rows = $this->Rows($db, $sql, $binds);
    return $rows[0] ?? null;
  }

  private function Out($value): string
  {
    return $value === null || $value === '' ? '' : (string) mb_convert_encoding((string) $value, 'UTF-8', 'ISO-8859-9');
  }

  private function In(string $value, int $max = 255): string
  {
    return (string) mb_convert_encoding(mb_substr($value, 0, $max, 'UTF-8'), 'ISO-8859-9', 'UTF-8');
  }

  /** Islemi yapan panel kullanicisi */
  public function Gm(): array
  {
    $id = (int) session('user_id');
    $info = GetFileCache('KullaniciBilgileri-' . $id);
    if (!$info) {
      $info = model('Hesap_model')->KullaniciBilgileri($id, \Config\Database::connect());
    }
    return ['id' => $id, 'name' => (string) ($info->user_name ?? ('#' . $id))];
  }

  public function DbClock($db): array
  {
    $row = $this->Row($db, 'SELECT NOW() AS t');
    $dbNow = (string) ($row['t'] ?? '');
    $diff = $dbNow !== '' ? strtotime($dbNow) - time() : 0;
    return ['db' => $dbNow, 'panel' => date('Y-m-d H:i:s'), 'diff' => $diff];
  }

  public function EnsureLog($db): void
  {
    if ($this->logReady) return;
    $this->Q($db, 'CREATE TABLE IF NOT EXISTS ' . self::LOG . " (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      tur VARCHAR(8) NOT NULL,
      account_id INT UNSIGNED NOT NULL DEFAULT 0,
      login VARCHAR(30) NOT NULL DEFAULT '',
      karakter VARCHAR(24) NOT NULL DEFAULT '',
      hedef VARCHAR(255) NOT NULL DEFAULT '',
      sebep VARCHAR(255) NOT NULL DEFAULT '',
      sure INT UNSIGNED NOT NULL DEFAULT 0,
      bitis DATETIME NULL,
      gm VARCHAR(64) NOT NULL DEFAULT '',
      gm_id INT UNSIGNED NOT NULL DEFAULT 0,
      kaynak VARCHAR(16) NOT NULL DEFAULT 'yasaklar',
      iletim VARCHAR(255) NOT NULL DEFAULT '',
      tarih DATETIME NOT NULL,
      kaldirma_tarihi DATETIME NULL,
      kaldiran VARCHAR(64) NOT NULL DEFAULT '',
      kaldirma_notu VARCHAR(255) NOT NULL DEFAULT '',
      KEY idx_account (account_id),
      KEY idx_hedef (hedef(64)),
      KEY idx_aktif (tur, kaldirma_tarihi),
      KEY idx_tarih (tarih)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");
    $this->logReady = true;
  }

  /** $e: tur, account_id, login, karakter(latin5), hedef, sebep(utf8), sure */
  private function AddLog($db, array $e, array $gm, string $source): int
  {
    $this->EnsureLog($db);
    $seconds = (int) ($e['sure'] ?? 0);
    // chat suresi yalnizca oyundayken azaldigi icin kesin bitis tarihi yok
    $hasEnd = $seconds > 0 && $e['tur'] === 'hesap';
    $this->Q($db,
      'INSERT INTO ' . self::LOG . ' (tur, account_id, login, karakter, hedef, sebep, sure, bitis, gm, gm_id, kaynak, tarih)
       VALUES (?,?,?,?,?,?,?, ' . ($hasEnd ? 'DATE_ADD(NOW(), INTERVAL ' . $seconds . ' SECOND)' : 'NULL') . ', ?,?,?, NOW())',
      [
        $e['tur'], (int) ($e['account_id'] ?? 0), (string) ($e['login'] ?? ''), (string) ($e['karakter'] ?? ''),
        (string) ($e['hedef'] ?? ''), $this->In((string) ($e['sebep'] ?? '')), $seconds,
        $this->In($gm['name'], 64), (int) $gm['id'], $source,
      ]
    );
    return (int) $db->insertID();
  }

  private function SetDelivery($db, array $logIds, string $text): void
  {
    if (!$logIds) return;
    $this->Q($db, 'UPDATE ' . self::LOG . ' SET iletim=? WHERE id IN ?', [$this->In($text), $logIds]);
  }

  /** Acik log kayitlarini kapatir; kapatilan kayit sayisini dondurur */
  private function CloseLogs($db, string $where, array $binds, array $gm, string $note): int
  {
    $this->EnsureLog($db);
    $this->Q($db,
      'UPDATE ' . self::LOG . ' SET kaldirma_tarihi=NOW(), kaldiran=?, kaldirma_notu=?
       WHERE kaldirma_tarihi IS NULL AND ' . $where,
      array_merge([$this->In($gm['name'], 64), $this->In($note)], $binds)
    );
    return (int) $db->affectedRows();
  }

  /** Panel disinda atilmis bir yasak kaldirildiginda da "kim kaldirdi" kaydi kalsin */
  private function LogExternalRemoval($db, array $e, array $gm, string $source, string $note): void
  {
    $e['sebep'] = '(geçmiş kaydı olmayan yasak)';
    $e['sure'] = 0;
    $id = $this->AddLog($db, $e, $gm, $source);
    $this->CloseLogs($db, 'id=?', [$id], $gm, $note);
  }

  /* ==================== hesap yardimcilari ==================== */

  private function AccountSelect(): string
  {
    return 'SELECT id, login, status, availDt, mac, ip, create_time,
      IFNULL(availDt > NOW(), 0) AS sureli,
      IFNULL(TIMESTAMPDIFF(SECOND, NOW(), availDt), 0) AS kalan
      FROM account.account';
  }

  private function State(array $a): array
  {
    if (strtoupper((string) $a['status']) !== 'OK') {
      return ['state' => 'perm', 'remaining' => 0, 'until' => ''];
    }
    if ((int) $a['sureli'] === 1) {
      return ['state' => 'temp', 'remaining' => (int) $a['kalan'], 'until' => (string) $a['availDt']];
    }
    return ['state' => 'ok', 'remaining' => 0, 'until' => ''];
  }

  private function Account($db, int $id): ?array
  {
    return $this->Row($db, $this->AccountSelect() . ' WHERE id=?', [$id]);
  }

  public function IsBanned($db, int $accountId): bool
  {
    $a = $this->Account($db, $accountId);
    return $a ? $this->State($a)['state'] !== 'ok' : false;
  }

  /** @return string[] kucuk harfli GM hesap adlari */
  private function GmLogins($db): array
  {
    $out = [];
    foreach ($this->Rows($db, 'SELECT DISTINCT mAccount FROM common.gmlist') as $r) {
      $out[strtolower((string) $r['mAccount'])] = true;
    }
    return $out;
  }

  public function IsValidHwid(string $mac): bool
  {
    $mac = trim($mac);
    if (strlen($mac) < 4 || strlen($mac) > 255 || preg_match('/[\x00-\x1F\x7F]/', $mac)) return false;
    return !preg_match('/^[0:\-\.\s]+$/', $mac);   // 00:00:00:00:00:00 gibi bos degerler
  }

  private function IsValidIpValue($ip): bool
  {
    return filter_var((string) $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && $ip !== '0.0.0.0';
  }

  private function IpNumber(string $ip): string
  {
    return sprintf('%u', ip2long($ip));
  }

  private function HwidBanSet($db): array
  {
    $set = [];
    foreach ($this->Rows($db, 'SELECT hwid FROM account.yasaklimac') as $r) $set[(string) $r['hwid']] = true;
    return $set;
  }

  /** @return array liste halinde IP yasak araliklari */
  private function IpRanges($db): array
  {
    return $this->Rows($db, 'SELECT IP_FROM, IP_TO, COUNTRY_NAME FROM account.iptocountry LIMIT 1000');
  }

  private function IpIsBanned(string $ip, array $ranges): bool
  {
    if (!$this->IsValidIpValue($ip)) return false;
    $n = (float) $this->IpNumber($ip);
    foreach ($ranges as $r) {
      if ($n >= (float) $r['IP_FROM'] && $n <= (float) $r['IP_TO']) return true;
    }
    return false;
  }

  /** Susturulmus karakterler: [pid => kalan oyun suresi] */
  private function MutedByPid($db, array $pids): array
  {
    if (!$pids) return [];
    $out = [];
    $rows = $this->Rows($db,
      'SELECT dwPID, lDuration FROM player.affect WHERE bType=? AND lDuration>1 AND dwPID IN ?',
      [self::AFFECT_BLOCK_CHAT, array_values($pids)]
    );
    foreach ($rows as $r) $out[(int) $r['dwPID']] = (int) $r['lDuration'];
    return $out;
  }

  private function Characters($db, array $accountIds): array
  {
    if (!$accountIds) return [];
    // name kolonu latin1 gorunur ama icindeki baytlar latin5'tir: ham (BINARY) okunur
    return $this->Rows($db,
      'SELECT id, account_id, CAST(name AS BINARY) AS name, job, level, ip, last_play FROM player.player WHERE account_id IN ? ORDER BY level DESC, id',
      [array_values($accountIds)]
    );
  }

  /** Liste satirlari (arama ve yan hesaplar) */
  private function Summaries($db, array $ids): array
  {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) return [];
    $accounts = $this->Rows($db, $this->AccountSelect() . ' WHERE id IN ?', [$ids]);
    $chars = $this->Characters($db, $ids);
    $muted = $this->MutedByPid($db, array_map('intval', array_column($chars, 'id')));
    $gms = $this->GmLogins($db);
    $hwBans = $this->HwidBanSet($db);

    $byAccount = [];
    foreach ($chars as $c) $byAccount[(int) $c['account_id']][] = $c;

    $out = [];
    foreach ($accounts as $a) {
      $id = (int) $a['id'];
      $names = [];
      $mute = 0;
      foreach ($byAccount[$id] ?? [] as $c) {
        $names[] = ['name' => $this->Out($c['name']), 'level' => (int) $c['level']];
        if (isset($muted[(int) $c['id']])) $mute++;
      }
      $out[$id] = [
        'id' => $id,
        'login' => $this->Out($a['login']),
        'mac' => (string) $a['mac'],
        'hwidBanned' => $a['mac'] !== '' && isset($hwBans[$a['mac']]),
        'gm' => isset($gms[strtolower((string) $a['login'])]),
        'chars' => $names,
        'muted' => $mute,
      ] + $this->State($a);
    }
    // istenen sirayi koru
    $sorted = [];
    foreach ($ids as $id) if (isset($out[$id])) $sorted[] = $out[$id];
    return $sorted;
  }

  /* ==================== arama ==================== */

  public function Search($db, string $q): array
  {
    $q = trim($q);
    if (mb_strlen($q, 'UTF-8') < 2 && !ctype_digit($q)) return ['mode' => 'kısa', 'rows' => []];

    $match = [];   // account_id => eslesme notlari
    $add = function ($id, string $why) use (&$match) {
      $id = (int) $id;
      if ($id > 0) $match[$id][$why] = $why;
    };

    if ($this->IsValidIpValue($q)) {
      $mode = 'IP';
      foreach ($this->AccountsByIp($db, [$q]) as $id => $ips) $add($id, 'IP ' . $q);
    } elseif (preg_match('/^([0-9a-f]{2}[:\-]){5}[0-9a-f]{2}$/i', $q)) {
      $mode = 'HWID';
      foreach ($this->Rows($db, 'SELECT id FROM account.account WHERE mac=? LIMIT 100', [$q]) as $r) $add($r['id'], 'HWID');
    } else {
      $mode = 'ad';
      $raw = $this->In($q, 40);
      $like = '%' . addcslashes($raw, '%_\\') . '%';
      if (ctype_digit($q)) {
        foreach ($this->Rows($db, 'SELECT id FROM account.account WHERE id=?', [(int) $q]) as $r) $add($r['id'], 'Hesap ID');
      }
      // tam eslesmeler once
      // Turkce harfli aramada karsilastirma bayt bazinda yapilir (kolon karakter seti farkli)
      $column = preg_match('/[^\x20-\x7E]/', $raw) ? 'CAST(name AS BINARY)' : 'name';
      $sql = "SELECT account_id, CAST(name AS BINARY) AS name FROM player.player WHERE $column LIKE ? ORDER BY ($column=?) DESC, 2 LIMIT 30";
      foreach ($this->Rows($db, $sql, [$like, $raw]) as $r) {
        $add($r['account_id'], 'Karakter: ' . $this->Out($r['name']));
      }
      try {
        foreach ($this->Rows($db, 'SELECT id FROM account.account WHERE login LIKE ? ORDER BY (login=?) DESC, login LIMIT 30', [$like, $raw]) as $r) {
          $add($r['id'], 'Hesap adı');
        }
      } catch (\Throwable $e) {
        // account tablosunun karakter seti farkli; Turkce harfli aramada hesap adi atlanir
        log_message('error', 'Yasak arama: ' . $e->getMessage());
      }
    }

    $rows = $this->Summaries($db, array_slice(array_keys($match), 0, 40));
    foreach ($rows as &$row) $row['match'] = array_values($match[$row['id']] ?? []);
    unset($row);
    return ['mode' => $mode, 'rows' => $rows];
  }

  /** Verilen IP'leri kullanmis hesaplar: [account_id => [ip, ...]] */
  private function AccountsByIp($db, array $ips): array
  {
    $ips = array_values(array_filter($ips, [$this, 'IsValidIpValue']));
    if (!$ips) return [];
    $out = [];
    $add = function ($aid, $ip) use (&$out) {
      if ((int) $aid > 0) $out[(int) $aid][(string) $ip] = (string) $ip;
    };

    foreach ($this->Rows($db, 'SELECT account_id AS aid, ip FROM player.player WHERE ip IN ? GROUP BY account_id, ip', [$ips]) as $r) {
      $add($r['aid'], $r['ip']);
    }
    // loginlog2.ip: game inet_aton() ile sayi olarak yazar
    $numbers = array_map([$this, 'IpNumber'], $ips);
    foreach ($this->Rows($db, 'SELECT account_id AS aid, INET_NTOA(ip) AS ip FROM log.loginlog2 WHERE ip IN ? GROUP BY account_id, ip', [$numbers]) as $r) {
      $add($r['aid'], $r['ip']);
    }
    // account.ip "ip1, ip2" seklinde liste olabilir
    $where = implode(' OR ', array_fill(0, count($ips), "FIND_IN_SET(?, REPLACE(ip, ' ', ''))"));
    foreach ($this->Rows($db, 'SELECT id, ip FROM account.account WHERE ' . $where, $ips) as $r) {
      foreach (array_intersect($this->SplitIps($r['ip']), $ips) as $ip) $add($r['id'], $ip);
    }
    return $out;
  }

  /** @return string[] metindeki gecerli IPv4 adresleri */
  private function SplitIps($value): array
  {
    return array_values(array_filter(array_map('trim', explode(',', (string) $value)), [$this, 'IsValidIpValue']));
  }

  /** Hesabin kullandigi IP'ler: [ip => [count, last]] */
  private function AccountIps($db, array $account): array
  {
    $id = (int) $account['id'];
    $ips = [];
    $rows = $this->Rows($db,
      'SELECT INET_NTOA(ip) AS ip, COUNT(*) AS c, MAX(login_time) AS t FROM log.loginlog2 WHERE account_id=? GROUP BY ip ORDER BY t DESC LIMIT 30',
      [$id]
    );
    foreach ($rows as $r) {
      if ($this->IsValidIpValue($r['ip'])) $ips[$r['ip']] = ['ip' => $r['ip'], 'count' => (int) $r['c'], 'last' => (string) $r['t']];
    }
    $others = $this->Rows($db, 'SELECT ip, last_play AS t FROM player.player WHERE account_id=?', [$id]);
    foreach ($this->SplitIps($account['ip']) as $ip) $others[] = ['ip' => $ip, 't' => ''];
    foreach ($others as $r) {
      if ($this->IsValidIpValue($r['ip']) && !isset($ips[$r['ip']])) {
        $ips[$r['ip']] = ['ip' => $r['ip'], 'count' => 0, 'last' => (string) $r['t']];
      }
    }
    return $ips;
  }

  public function Detail($db, int $id): ?array
  {
    $a = $this->Account($db, $id);
    if (!$a) return null;
    $summary = $this->Summaries($db, [$id])[0];

    $chars = $this->Characters($db, [$id]);
    $muted = $this->MutedByPid($db, array_map('intval', array_column($chars, 'id')));
    $list = [];
    foreach ($chars as $c) {
      $list[] = [
        'id' => (int) $c['id'],
        'name' => $this->Out($c['name']),
        'level' => (int) $c['level'],
        'job' => (int) $c['job'],
        'ip' => (string) $c['ip'],
        'last' => (string) $c['last_play'],
        'mute' => $muted[(int) $c['id']] ?? 0,
      ];
    }

    $ranges = $this->IpRanges($db);
    $ips = [];
    foreach ($this->AccountIps($db, $a) as $ip) {
      $ip['banned'] = $this->IpIsBanned($ip['ip'], $ranges);
      $ips[] = $ip;
    }

    $this->EnsureLog($db);
    $targets = array_merge(array_column($ips, 'ip'), $a['mac'] !== '' ? [$a['mac']] : []);
    $sql = 'SELECT * FROM ' . self::LOG . ' WHERE account_id=?';
    $binds = [$id];
    if ($targets) {
      $sql .= " OR (tur IN ('hwid','ip') AND hedef IN ?)";
      $binds[] = $targets;
    }
    $history = $this->FormatLogs($db, $this->Rows($db, $sql . ' ORDER BY id DESC LIMIT 50', $binds));

    return $summary + [
      'created' => (string) $a['create_time'],
      'lastIp' => $ips ? $ips[0]['ip'] : '',
      'characters' => $list,
      'ips' => $ips,
      'history' => $history,
    ];
  }

  /** Ayni HWID veya IP'yi kullanan diger hesaplar */
  public function Related($db, int $id): array
  {
    $a = $this->Account($db, $id);
    if (!$a) return [];
    $match = [];
    if ($this->IsValidHwid((string) $a['mac'])) {
      foreach ($this->Rows($db, 'SELECT id FROM account.account WHERE mac=? AND id<>? LIMIT 100', [$a['mac'], $id]) as $r) {
        $match[(int) $r['id']] = ['hwid' => true, 'ips' => []];
      }
    }
    foreach ($this->AccountsByIp($db, array_keys($this->AccountIps($db, $a))) as $other => $ips) {
      if ($other === $id) continue;
      if (!isset($match[$other])) $match[$other] = ['hwid' => false, 'ips' => []];
      $match[$other]['ips'] = array_values($ips);
    }
    // HWID eslesenler once
    uasort($match, function ($x, $y) { return [$y['hwid'], count($y['ips'])] <=> [$x['hwid'], count($x['ips'])]; });

    $rows = $this->Summaries($db, array_slice(array_keys($match), 0, 100));
    foreach ($rows as &$row) {
      $row['sameHwid'] = $match[$row['id']]['hwid'];
      $row['sameIps'] = $match[$row['id']]['ips'];
    }
    unset($row);
    return $rows;
  }

  /* ==================== hesap bani ==================== */

  /**
   * Bir veya birden cok hesabi banlar ve oyundan atar.
   * $skipGm: toplu islemlerde GM hesaplari atlanir.
   */
  public function BanAccounts($db, array $ids, int $seconds, string $reason, array $gm, string $source = 'yasaklar', bool $skipGm = false): array
  {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) return ['ok' => false, 'msg' => 'Hesap seçilmedi'];
    if (count($ids) > self::MAX_BULK) return ['ok' => false, 'msg' => 'Tek seferde en fazla ' . self::MAX_BULK . ' hesap banlanabilir'];
    if ($seconds < 0 || $seconds > self::MAX_SECONDS) return ['ok' => false, 'msg' => 'Geçersiz süre'];
    $this->EnsureLog($db);
    $gms = $skipGm ? $this->GmLogins($db) : [];

    $done = [];
    $logIds = [];
    $skipped = [];
    foreach ($ids as $id) {
      $a = $this->Account($db, $id);
      if (!$a) { $skipped[] = '#' . $id . ' bulunamadı'; continue; }
      $login = (string) $a['login'];
      if ($skipGm && isset($gms[strtolower($login)])) { $skipped[] = $this->Out($login) . ' (GM hesabı)'; continue; }
      if ($seconds > 0 && $this->State($a)['state'] === 'perm') {
        $skipped[] = $this->Out($login) . ' (zaten süresiz banlı; süreli ban için önce kaldırın)';
        continue;
      }

      if ($seconds > 0) {
        $this->Q($db, "UPDATE account.account SET status='OK', availDt=DATE_ADD(NOW(), INTERVAL " . $seconds . ' SECOND) WHERE id=?', [$id]);
      } else {
        $this->Q($db, "UPDATE account.account SET status='BLOCK', availDt=? WHERE id=?", [self::PERMANENT_DATE, $id]);
      }
      $this->CloseLogs($db, "tur='hesap' AND account_id=?", [$id], $gm, 'Yeni ban ile değiştirildi');
      $logIds[] = $this->AddLog($db, ['tur' => 'hesap', 'account_id' => $id, 'login' => $login, 'sebep' => $reason, 'sure' => $seconds], $gm, $source);
      DeleteFileCache('OyuncuDetay-' . $id);
      $done[$id] = $login;
    }

    if (!$done) return ['ok' => false, 'msg' => 'Banlanan hesap yok: ' . implode(', ', $skipped)];

    $dc = (new OyunKomut())->Disconnect(array_values($done));
    $this->SetDelivery($db, $logIds, $dc['msg']);

    $msg = count($done) === 1
      ? $this->Out(reset($done)) . ' banlandı'
      : count($done) . ' hesap banlandı';
    if ($skipped) $msg .= '. Atlanan: ' . implode(', ', $skipped);
    return [
      'ok' => true,
      'msg' => $msg,
      'delivery' => $dc['msg'],
      'deliveryOk' => $dc['ok'],
      'logins' => array_values(array_map([$this, 'Out'], $done)),
    ];
  }

  public function UnbanAccount($db, int $id, string $note, array $gm, string $source = 'yasaklar'): array
  {
    $a = $this->Account($db, $id);
    if (!$a) return ['ok' => false, 'msg' => 'Hesap bulunamadı'];
    if ($this->State($a)['state'] === 'ok') return ['ok' => false, 'msg' => 'Hesap zaten yasaklı değil'];
    $this->EnsureLog($db);
    $this->Q($db, "UPDATE account.account SET status='OK', availDt=? WHERE id=?", [self::OPEN_DATE, $id]);
    if (!$this->CloseLogs($db, "tur='hesap' AND account_id=?", [$id], $gm, $note)) {
      $this->LogExternalRemoval($db, ['tur' => 'hesap', 'account_id' => $id, 'login' => $a['login']], $gm, $source, $note);
    }
    DeleteFileCache('OyuncuDetay-' . $id);
    return ['ok' => true, 'msg' => $this->Out($a['login']) . ' hesabının banı kaldırıldı'];
  }

  /* ==================== chat bani ==================== */

  /** $pid = 0 ise hesabin tum karakterleri */
  public function Mute($db, int $accountId, int $pid, int $seconds, string $reason, array $gm): array
  {
    $a = $this->Account($db, $accountId);
    if (!$a) return ['ok' => false, 'msg' => 'Hesap bulunamadı'];
    if ($seconds < 0 || $seconds > self::MAX_SECONDS) return ['ok' => false, 'msg' => 'Geçersiz süre'];
    $chars = $this->Characters($db, [$accountId]);
    if ($pid) $chars = array_values(array_filter($chars, function ($c) use ($pid) { return (int) $c['id'] === $pid; }));
    if (!$chars) return ['ok' => false, 'msg' => 'Susturulacak karakter yok'];
    $this->EnsureLog($db);

    $send = (new OyunKomut())->BlockChat(array_column($chars, 'name'), $seconds ?: self::MUTE_FOREVER);
    if (!$send['ok']) return ['ok' => false, 'msg' => 'Sohbet banı uygulanamadı: ' . $send['msg']];

    foreach ($send['sent'] as $name) {
      $this->CloseLogs($db, "tur='chat' AND account_id=? AND karakter=?", [$accountId, $name], $gm, 'Yeni ban ile değiştirildi');
      $id = $this->AddLog($db, ['tur' => 'chat', 'account_id' => $accountId, 'login' => $a['login'], 'karakter' => $name, 'sebep' => $reason, 'sure' => $seconds], $gm, 'yasaklar');
      $this->SetDelivery($db, [$id], 'BLOCK_CHAT port ' . $send['port']);
    }
    $msg = count($send['sent']) . ' karakter susturuldu';
    if ($send['failed']) $msg .= '. Gönderilemeyen: ' . implode(', ', array_map([$this, 'Out'], $send['failed']));
    return ['ok' => true, 'msg' => $msg, 'delivery' => $send['msg'], 'deliveryOk' => !$send['failed']];
  }

  /** $pid = 0 ise hesabin susturulmus tum karakterleri */
  public function Unmute($db, int $accountId, int $pid, string $note, array $gm): array
  {
    $a = $this->Account($db, $accountId);
    if (!$a) return ['ok' => false, 'msg' => 'Hesap bulunamadı'];
    $this->EnsureLog($db);
    $chars = $this->Characters($db, [$accountId]);
    $muted = $this->MutedByPid($db, array_map('intval', array_column($chars, 'id')));
    $open = [];
    foreach ($this->Rows($db, 'SELECT karakter FROM ' . self::LOG . " WHERE tur='chat' AND kaldirma_tarihi IS NULL AND account_id=?", [$accountId]) as $r) {
      $open[$r['karakter']] = true;
    }
    $targets = [];
    foreach ($chars as $c) {
      if ($pid ? (int) $c['id'] === $pid : (isset($muted[(int) $c['id']]) || isset($open[$c['name']]))) $targets[] = $c['name'];
    }
    if (!$targets) return ['ok' => false, 'msg' => 'Susturulmuş karakter yok'];

    $send = (new OyunKomut())->BlockChat($targets, 0);
    if (!$send['ok']) return ['ok' => false, 'msg' => 'Sohbet açılamadı: ' . $send['msg']];

    foreach ($send['sent'] as $name) {
      if (!$this->CloseLogs($db, "tur='chat' AND account_id=? AND karakter=?", [$accountId, $name], $gm, $note)) {
        $this->LogExternalRemoval($db, ['tur' => 'chat', 'account_id' => $accountId, 'login' => $a['login'], 'karakter' => $name], $gm, 'yasaklar', $note);
      }
    }
    $msg = count($send['sent']) . ' karakterin sohbeti açıldı';
    if ($send['failed']) $msg .= '. Gönderilemeyen: ' . implode(', ', array_map([$this, 'Out'], $send['failed']));
    return ['ok' => true, 'msg' => $msg, 'delivery' => $send['msg'], 'deliveryOk' => !$send['failed']];
  }

  /* ==================== HWID ==================== */

  public function BanHwid($db, string $hwid, string $reason, array $gm, int $sourceAccount = 0, bool $gmConfirmed = false): array
  {
    $hwid = trim($hwid);
    if (!$this->IsValidHwid($hwid)) return ['ok' => false, 'msg' => 'Geçersiz HWID'];
    $accounts = $this->Rows($db, 'SELECT id, login, mac FROM account.account WHERE mac=?', [$hwid]);
    // auth strcmp ile birebir karsilastirir: veritabanindaki yazimi kullan
    if ($accounts) $hwid = (string) $accounts[0]['mac'];

    $gms = $this->GmLogins($db);
    $gmHit = [];
    foreach ($accounts as $a) if (isset($gms[strtolower((string) $a['login'])])) $gmHit[] = $this->Out($a['login']);
    if ($gmHit && !$gmConfirmed) {
      return ['ok' => false, 'needConfirm' => true, 'msg' => 'Bu HWID GM hesaplarında da kullanılıyor: ' . implode(', ', $gmHit) . '. Bu hesaplar da oyuna giremez.'];
    }

    $this->EnsureLog($db);
    if ($this->Row($db, 'SELECT hwid FROM account.yasaklimac WHERE hwid=?', [$hwid])) {
      return ['ok' => false, 'msg' => 'Bu HWID zaten yasaklı'];
    }
    $source = $sourceAccount ? $this->Account($db, $sourceAccount) : null;
    $this->Q($db, 'INSERT INTO account.yasaklimac (hwid, pcname) VALUES (?, ?)', [$hwid, $source ? $source['login'] : 'panel']);
    $logId = $this->AddLog($db, [
      'tur' => 'hwid', 'account_id' => $source ? (int) $source['id'] : 0, 'login' => $source ? $source['login'] : '',
      'hedef' => $hwid, 'sebep' => $reason,
    ], $gm, 'yasaklar');

    $msg = 'HWID yasaklandı';
    $delivery = 'Bu HWID ile kayıtlı hesap yok; yasak bir sonraki girişte uygulanır';
    $ok = true;
    if ($accounts) {
      $dc = (new OyunKomut())->Disconnect(array_column($accounts, 'login'));
      $delivery = $dc['msg'];
      $ok = $dc['ok'];
      $msg .= ' (' . count($accounts) . ' hesap etkileniyor)';
    }
    $this->SetDelivery($db, [$logId], $delivery);
    return ['ok' => true, 'msg' => $msg, 'delivery' => $delivery, 'deliveryOk' => $ok];
  }

  public function UnbanHwid($db, string $hwid, string $note, array $gm): array
  {
    $this->EnsureLog($db);
    $this->Q($db, 'DELETE FROM account.yasaklimac WHERE hwid=?', [$hwid]);
    if (!$db->affectedRows()) return ['ok' => false, 'msg' => 'HWID yasak listesinde yok'];
    if (!$this->CloseLogs($db, "tur='hwid' AND hedef=?", [$hwid], $gm, $note)) {
      $this->LogExternalRemoval($db, ['tur' => 'hwid', 'hedef' => $hwid], $gm, 'yasaklar', $note);
    }
    return ['ok' => true, 'msg' => 'HWID yasağı kaldırıldı (bir sonraki girişte geçerli)'];
  }

  /* ==================== IP ==================== */

  /** Yonetici / sunucu adresleri banlanamaz */
  private function ProtectedIps(): array
  {
    $ips = ['127.0.0.1'];
    if (defined('p2pHost')) $ips[] = p2pHost;
    $ips[] = (string) service('request')->getIPAddress();
    $ips[] = (string) ($_SERVER['SERVER_ADDR'] ?? '');
    $own = gethostbynamel((string) gethostname());
    if ($own) $ips = array_merge($ips, $own);
    return array_values(array_unique(array_filter($ips)));
  }

  public function BanIp($db, string $ip, string $reason, array $gm, bool $banAccounts = false, int $accountSeconds = 0, int $sourceAccount = 0, bool $gmConfirmed = false): array
  {
    $ip = trim($ip);
    if (!$this->IsValidIpValue($ip)) return ['ok' => false, 'msg' => 'Geçersiz IPv4 adresi'];
    if (strpos($ip, '127.') === 0 || in_array($ip, $this->ProtectedIps(), true)) {
      return ['ok' => false, 'msg' => $ip . ' sunucu veya yönetici adresi; banlanmasına izin verilmiyor'];
    }

    $related = array_keys($this->AccountsByIp($db, [$ip]));
    $gms = $this->GmLogins($db);
    $gmHit = [];
    $targets = [];
    if ($related) {
      foreach ($this->Rows($db, 'SELECT id, login FROM account.account WHERE id IN ?', [$related]) as $a) {
        if (isset($gms[strtolower((string) $a['login'])])) $gmHit[] = $this->Out($a['login']);
        else $targets[] = (int) $a['id'];
      }
    }
    if ($gmHit && !$gmConfirmed) {
      return ['ok' => false, 'needConfirm' => true, 'msg' => 'Bu IP GM hesaplarında da görülmüş: ' . implode(', ', $gmHit) . '. IP yasağı etkinleşince bu adresten giriş yapılamaz.'];
    }
    if ($banAccounts && count($targets) > self::MAX_BULK) {
      return ['ok' => false, 'msg' => 'Bu IP\'de ' . count($targets) . ' hesap var; toplu hesap banı sınırı ' . self::MAX_BULK];
    }

    $this->EnsureLog($db);
    $number = $this->IpNumber($ip);
    if ($this->Row($db, 'SELECT IP_FROM FROM account.iptocountry WHERE IP_FROM=? AND IP_TO=?', [$number, $number])) {
      return ['ok' => false, 'msg' => 'Bu IP zaten yasak listesinde'];
    }
    $this->Q($db, "INSERT INTO account.iptocountry (IP_FROM, IP_TO, COUNTRY_NAME) VALUES (?, ?, 'PANEL')", [$number, $number]);
    $source = $sourceAccount ? $this->Account($db, $sourceAccount) : null;
    $logId = $this->AddLog($db, [
      'tur' => 'ip', 'account_id' => $source ? (int) $source['id'] : 0, 'login' => $source ? $source['login'] : '',
      'hedef' => $ip, 'sebep' => $reason,
    ], $gm, 'yasaklar');
    $this->SetDelivery($db, [$logId], 'db ve game yeniden başlatılınca etkin');

    $msg = $ip . ' IP yasak listesine eklendi';
    $delivery = 'IP yasağı db ve game yeniden başlatılınca etkinleşir';
    $ok = false;
    if ($banAccounts) {
      if (!$targets) {
        $delivery .= '. Bu IP\'de banlanacak hesap yok';
      } else {
        $res = $this->BanAccounts($db, $targets, $accountSeconds, $reason, $gm, 'yasaklar', true);
        $delivery .= '. ' . $res['msg'] . (isset($res['delivery']) ? ' · ' . $res['delivery'] : '');
        $ok = $res['ok'] && !empty($res['deliveryOk']);
      }
    }
    return ['ok' => true, 'msg' => $msg, 'delivery' => $delivery, 'deliveryOk' => $ok];
  }

  public function UnbanIp($db, string $from, string $to, string $note, array $gm): array
  {
    if (!ctype_digit($from) || !ctype_digit($to)) return ['ok' => false, 'msg' => 'Geçersiz kayıt'];
    $this->EnsureLog($db);
    $this->Q($db, 'DELETE FROM account.iptocountry WHERE IP_FROM=? AND IP_TO=?', [$from, $to]);
    if (!$db->affectedRows()) return ['ok' => false, 'msg' => 'IP yasak listesinde yok'];
    $ip = (string) long2ip((int) $from);
    if (!$this->CloseLogs($db, "tur='ip' AND hedef=?", [$ip], $gm, $note)) {
      $this->LogExternalRemoval($db, ['tur' => 'ip', 'hedef' => $ip], $gm, 'yasaklar', $note);
    }
    return ['ok' => true, 'msg' => $ip . ' kaldırıldı (db ve game yeniden başlatılınca geçerli)'];
  }

  /* ==================== listeler ==================== */

  /** En son acik log kaydi: anahtar => satir */
  private function OpenLogs($db, string $type): array
  {
    $out = [];
    $rows = $this->Rows($db, 'SELECT * FROM ' . self::LOG . ' WHERE tur=? AND kaldirma_tarihi IS NULL ORDER BY id', [$type]);
    foreach ($rows as $r) {
      if ($type === 'hesap') $key = (int) $r['account_id'];
      elseif ($type === 'chat') $key = (int) $r['account_id'] . '|' . $r['karakter'];
      else $key = $r['hedef'];
      $out[$key] = $r;
    }
    return $out;
  }

  private function LogInfo(?array $log): array
  {
    return [
      'reason' => $log ? $this->Out($log['sebep']) : '',
      'gm' => $log ? $this->Out($log['gm']) : '',
      'date' => $log ? (string) $log['tarih'] : '',
    ];
  }

  public function Active($db): array
  {
    $this->EnsureLog($db);

    $accounts = [];
    $logs = $this->OpenLogs($db, 'hesap');
    $rows = $this->Rows($db, $this->AccountSelect() . " WHERE status<>'OK' OR availDt>NOW() ORDER BY id DESC LIMIT 500");
    foreach ($rows as $a) {
      $accounts[] = ['id' => (int) $a['id'], 'login' => $this->Out($a['login']), 'status' => (string) $a['status']]
        + $this->State($a) + $this->LogInfo($logs[(int) $a['id']] ?? null);
    }

    $chat = [];
    $logs = $this->OpenLogs($db, 'chat');
    $rows = $this->Rows($db,
      'SELECT p.id, CAST(p.name AS BINARY) AS name, p.account_id, f.lDuration FROM player.affect f
       INNER JOIN player.player p ON p.id=f.dwPID
       WHERE f.bType=? AND f.lDuration>1 ORDER BY f.lDuration DESC LIMIT 500',
      [self::AFFECT_BLOCK_CHAT]
    );
    foreach ($rows as $r) {
      $chat[] = [
        'accountId' => (int) $r['account_id'], 'pid' => (int) $r['id'], 'name' => $this->Out($r['name']),
        'remaining' => (int) $r['lDuration'],
      ] + $this->LogInfo($logs[(int) $r['account_id'] . '|' . $r['name']] ?? null);
    }

    $hwid = [];
    $logs = $this->OpenLogs($db, 'hwid');
    foreach ($this->Rows($db, 'SELECT hwid, pcname FROM account.yasaklimac LIMIT 500') as $r) {
      $users = $this->Rows($db, 'SELECT login FROM account.account WHERE mac=? LIMIT 10', [$r['hwid']]);
      $hwid[] = [
        'hwid' => (string) $r['hwid'], 'note' => $this->Out($r['pcname']),
        'accounts' => array_map(function ($u) { return $this->Out($u['login']); }, $users),
      ] + $this->LogInfo($logs[$r['hwid']] ?? null);
    }

    $ip = [];
    $logs = $this->OpenLogs($db, 'ip');
    foreach ($this->IpRanges($db) as $r) {
      $from = (string) long2ip((int) $r['IP_FROM']);
      $to = (string) long2ip((int) $r['IP_TO']);
      $ip[] = [
        'from' => (string) $r['IP_FROM'], 'to' => (string) $r['IP_TO'],
        'label' => $from === $to ? $from : $from . ' – ' . $to,
        'note' => $this->Out($r['COUNTRY_NAME']),
      ] + $this->LogInfo($logs[$from] ?? null);
    }

    return ['accounts' => $accounts, 'chat' => $chat, 'hwid' => $hwid, 'ip' => $ip];
  }

  public function Stats($db): array
  {
    $a = $this->Row($db, "SELECT SUM(status<>'OK') AS perm, SUM(status='OK' AND IFNULL(availDt>NOW(),0)=1) AS temp FROM account.account");
    $c = $this->Row($db, 'SELECT COUNT(*) AS c FROM player.affect WHERE bType=? AND lDuration>1', [self::AFFECT_BLOCK_CHAT]);
    $h = $this->Row($db, 'SELECT COUNT(*) AS c FROM account.yasaklimac');
    $i = $this->Row($db, 'SELECT COUNT(*) AS c FROM account.iptocountry');
    return [
      'perm' => (int) ($a['perm'] ?? 0),
      'temp' => (int) ($a['temp'] ?? 0),
      'chat' => (int) ($c['c'] ?? 0),
      'hwid' => (int) ($h['c'] ?? 0),
      'ip' => (int) ($i['c'] ?? 0),
    ];
  }

  public function History($db, string $type = '', string $q = '', int $limit = 200): array
  {
    $this->EnsureLog($db);
    $where = [];
    $binds = [];
    if (in_array($type, ['hesap', 'chat', 'hwid', 'ip'], true)) {
      $where[] = 'tur=?';
      $binds[] = $type;
    }
    $q = trim($q);
    if ($q !== '') {
      $like = '%' . addcslashes($this->In($q, 60), '%_\\') . '%';
      $where[] = '(login LIKE ? OR karakter LIKE ? OR hedef LIKE ? OR gm LIKE ? OR sebep LIKE ?)';
      array_push($binds, $like, $like, $like, $like, $like);
    }
    $sql = 'SELECT * FROM ' . self::LOG . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
      . ' ORDER BY id DESC LIMIT ' . max(1, min(500, $limit));
    return $this->FormatLogs($db, $this->Rows($db, $sql, $binds));
  }

  private function FormatLogs($db, array $rows): array
  {
    if (!$rows) return [];
    $now = (string) $this->Row($db, 'SELECT NOW() AS t')['t'];

    // chat kaydi hala etkin mi: affect tablosuna bak
    $chatAccounts = [];
    foreach ($rows as $r) if ($r['tur'] === 'chat' && $r['kaldirma_tarihi'] === null) $chatAccounts[(int) $r['account_id']] = true;
    $mutedNames = [];
    if ($chatAccounts) {
      $chars = $this->Characters($db, array_keys($chatAccounts));
      $muted = $this->MutedByPid($db, array_map('intval', array_column($chars, 'id')));
      foreach ($chars as $c) if (isset($muted[(int) $c['id']])) $mutedNames[(int) $c['account_id'] . '|' . $c['name']] = true;
    }

    $out = [];
    foreach ($rows as $r) {
      if ($r['kaldirma_tarihi'] !== null) {
        $state = 'removed';
      } elseif ($r['tur'] === 'hesap' && $r['bitis'] !== null && $r['bitis'] <= $now) {
        $state = 'expired';
      } elseif ($r['tur'] === 'chat' && !isset($mutedNames[(int) $r['account_id'] . '|' . $r['karakter']])) {
        $state = 'expired';
      } else {
        $state = 'active';
      }
      $out[] = [
        'id' => (int) $r['id'],
        'type' => (string) $r['tur'],
        'accountId' => (int) $r['account_id'],
        'login' => $this->Out($r['login']),
        'character' => $this->Out($r['karakter']),
        'target' => (string) $r['hedef'],
        'reason' => $this->Out($r['sebep']),
        'seconds' => (int) $r['sure'],
        'until' => (string) $r['bitis'],
        'gm' => $this->Out($r['gm']),
        'source' => (string) $r['kaynak'],
        'delivery' => $this->Out($r['iletim']),
        'date' => (string) $r['tarih'],
        'removedAt' => (string) $r['kaldirma_tarihi'],
        'removedBy' => $this->Out($r['kaldiran']),
        'removeNote' => $this->Out($r['kaldirma_notu']),
        'state' => $state,
      ];
    }
    return $out;
  }
}
