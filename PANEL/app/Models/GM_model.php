<?php
namespace App\Models;

class GM_model
{
  protected $gmTable      = 'common.gmlist';
  protected $hostTable    = 'common.gmhost';
  protected $cmdLogTable  = 'log.command_log';
  protected $accountTable = 'account.account';
  protected $playerTable  = 'player.player';
  protected $metaTable    = 'player.panel_gm_prev_auth';

  public const AUTHORITIES = [
    'IMPLEMENTOR' => 'Tam Yetkili (Tüm komutlar ve sistem yönetimi)',
    'HIGH_WIZARD' => 'Üst GM (Etkinlik, eşya, canavar ve oyuncu yönetimi)',
    'GOD'         => 'GM / Moderatör (Orta düzey oyun yönetimi)',
    'LOW_WIZARD'  => 'Yardımcı GM (Sınırlı destek ve gözlem komutları)',
    'PLAYER'      => 'Askıya Alındı / Normal Oyuncu (GM yetkisi yok)',
  ];

  private ?array $gmColsCache = null;

  public function LocName($raw): string
  {
    if ($raw === null || $raw === '') return '';
    $s = (string)$raw;
    if (function_exists('mb_check_encoding') && mb_check_encoding($s, 'UTF-8')) {
      return $s;
    }
    $u = @mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9');
    return ($u !== false && $u !== '') ? $u : $s;
  }

  public function ToDbStr(string $s): string
  {
    $enc = @mb_convert_encoding($s, 'ISO-8859-9', 'UTF-8');
    return $enc !== false ? $enc : $s;
  }

  public function EnsureMetaTables($db): void
  {
    try {
      $db->query("CREATE TABLE IF NOT EXISTS {$this->metaTable} (
        mID INT UNSIGNED NOT NULL PRIMARY KEY,
        prev_authority VARCHAR(24) NOT NULL DEFAULT 'IMPLEMENTOR',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");
    } catch (\Throwable $e) {}
  }

  /** common.gmlist tablosundaki gercek kolonlari dondurur (eski/yeni sema uyumlulugu) */
  public function GmColumns($db): array
  {
    if ($this->gmColsCache !== null) return $this->gmColsCache;
    $out = [];
    try {
      $rows = $db->query("SHOW COLUMNS FROM {$this->gmTable}")->getResultArray();
      foreach ($rows as $r) {
        $f = $r['Field'] ?? $r['field'] ?? null;
        if ($f) $out[strtolower($f)] = $f;
      }
    } catch (\Throwable $e) {}
    $this->gmColsCache = $out;
    return $out;
  }

  /** Sadece common.gmlist tablosunda gercekten var olan kolonlari filtreler */
  public function FilterGmPayload(array $data, $db): array
  {
    $cols = $this->GmColumns($db);
    if (!$cols) return $data;
    $clean = [];
    foreach ($data as $k => $v) {
      $lk = strtolower((string)$k);
      if (isset($cols[$lk])) {
        $clean[$cols[$lk]] = $v;
      }
    }
    return $clean;
  }

  /* ==================== GERIYE UYUMLU METODLAR ==================== */

  public function AjaxAra($search, $start, $length, $orderColumn, $orderType, $db)
  {
    return $db->table($this->gmTable)
      ->groupStart()
      ->orLike($this->gmTable.'.mAccount', $search)
      ->orLike($this->gmTable.'.mName', $search)
      ->groupEnd()
      ->orderBy($orderColumn, $orderType)
      ->limit($length, $start)
      ->get()
      ->getResult();
  }

  public function Ajax($start, $length, $orderColumn, $orderType, $db)
  {
    return $db->table($this->gmTable)
      ->orderBy($orderColumn, $orderType)
      ->limit($length, $start)
      ->get()
      ->getResult();
  }

  public function OyuncuKontrol($login, $name, $db)
  {
    $loginTrim = trim((string)$login);
    $nameTrim  = trim((string)$name);
    $nameDb    = $this->ToDbStr($nameTrim);
    try {
      return $db->query(
        "SELECT p.id AS player_id, p.account_id, p.name, p.level, p.job, p.ip AS player_ip, p.last_play,
                a.id AS acc_id, a.login, a.status, a.ip AS acc_ip
         FROM {$this->accountTable} a
         INNER JOIN {$this->playerTable} p ON p.account_id = a.id
         WHERE CONVERT(a.login USING utf8) = CONVERT(? USING utf8)
           AND (CONVERT(p.name USING utf8) = CONVERT(? USING utf8) OR p.name = ?)
         LIMIT 1",
        [$loginTrim, $nameTrim, $nameDb]
      )->getRow();
    } catch (\Throwable $e) {
      return null;
    }
  }

  public function Kontrol($mAccount, $mName, $db, int $excludeId = 0)
  {
    $b = $db->table($this->gmTable)
      ->where('mAccount', $mAccount)
      ->where('mName', $mName);
    if ($excludeId > 0) $b->where('mID !=', $excludeId);
    return $b->get()->getRow();
  }

  public function KontrolID($mID, $db)
  {
    return $db->table($this->gmTable)
      ->where('mID', (int)$mID)
      ->get()
      ->getRow();
  }

  public function Ekle($data, $db)
  {
    $payload = $this->FilterGmPayload($data, $db);
    return $db->table($this->gmTable)->insert($payload);
  }

  public function Guncelle($data, $where, $db)
  {
    $payload = $this->FilterGmPayload($data, $db);
    return $db->table($this->gmTable)
      ->where('mID', (int)$where)
      ->update($payload);
  }

  public function Sil($where, $db)
  {
    $id = (int)$where;
    try {
      $this->EnsureMetaTables($db);
      $db->query("DELETE FROM {$this->metaTable} WHERE mID = ?", [$id]);
    } catch (\Throwable $e) {}
    return $db->table($this->gmTable)
      ->where('mID', $id)
      ->delete();
  }

  /* ==================== MODERN GM YONETIMI ==================== */

  public function SavePrevAuthority(int $mID, string $auth, $db): void
  {
    if ($mID <= 0 || $auth === '' || $auth === 'PLAYER') return;
    $this->EnsureMetaTables($db);
    try {
      $db->query(
        "INSERT INTO {$this->metaTable} (mID, prev_authority) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE prev_authority = VALUES(prev_authority)",
        [$mID, $auth]
      );
    } catch (\Throwable $e) {}
  }

  public function GetPrevAuthority(int $mID, $db): string
  {
    $this->EnsureMetaTables($db);
    try {
      $r = $db->query("SELECT prev_authority FROM {$this->metaTable} WHERE mID = ? LIMIT 1", [$mID])->getRow();
      $auth = strtoupper(trim((string)($r->prev_authority ?? '')));
      if (in_array($auth, ['IMPLEMENTOR', 'HIGH_WIZARD', 'GOD', 'LOW_WIZARD'], true)) {
        return $auth;
      }
    } catch (\Throwable $e) {}
    return 'IMPLEMENTOR';
  }

  /**
   * Zenginlestirilmis GM listesi: player.player + account.account + online durumu + son IP
   */
  public function ListGms($db): array
  {
    $this->EnsureMetaTables($db);
    try {
      $rows = $db->query(
        "SELECT g.mID, g.mAccount, g.mName, g.mContactIP, g.mServerIP, g.mAuthority,
                p.id AS player_id, p.level AS player_level, p.job AS player_job,
                p.ip AS player_ip, p.last_play AS player_last_play,
                CASE
                  WHEN p.last_play IS NOT NULL AND YEAR(p.last_play) >= 2000
                  THEN TIMESTAMPDIFF(MINUTE, p.last_play, NOW())
                  ELSE NULL
                END AS mins_ago,
                a.id AS account_id, a.status AS account_status,
                a.ip AS account_ip, a.web_ip AS account_web_ip, a.last_play AS account_last_play,
                pa.prev_authority
         FROM {$this->gmTable} g
         LEFT JOIN {$this->accountTable} a
           ON CONVERT(a.login USING utf8) = CONVERT(g.mAccount USING utf8)
         LEFT JOIN {$this->playerTable} p
           ON CONVERT(p.name USING utf8) = CONVERT(g.mName USING utf8)
           AND (a.id IS NULL OR p.account_id = a.id)
         LEFT JOIN {$this->metaTable} pa ON pa.mID = g.mID
         ORDER BY FIELD(g.mAuthority, 'IMPLEMENTOR', 'HIGH_WIZARD', 'GOD', 'LOW_WIZARD', 'PLAYER'), g.mID ASC"
      )->getResult();
    } catch (\Throwable $e) {
      // Fallback: sadece common.gmlist
      try {
        $rows = $db->query("SELECT * FROM {$this->gmTable} ORDER BY mID ASC")->getResult();
      } catch (\Throwable $e2) {
        return [];
      }
    }

    $out = [];
    foreach ($rows as $r) {
      $minsAgo = isset($r->mins_ago) && $r->mins_ago !== null ? (int)$r->mins_ago : null;
      $isOnline = ($minsAgo !== null && $minsAgo >= 0 && $minsAgo <= 15);

      $ipCandidates = [
        trim((string)($r->player_ip ?? '')),
        trim((string)($r->mContactIP ?? '')),
        trim((string)($r->account_ip ?? '')),
        trim((string)($r->account_web_ip ?? '')),
      ];
      $lastIp = '-';
      foreach ($ipCandidates as $cand) {
        if ($cand !== '' && $cand !== '0' && $cand !== '0.0.0.0') {
          $lastIp = $cand;
          break;
        }
      }

      $lastPlayRaw = (string)($r->player_last_play ?? '');
      if ($lastPlayRaw === '' || strpos($lastPlayRaw, '0000-00-00') === 0) {
        $lastPlayRaw = (string)($r->account_last_play ?? '');
      }
      if (strpos($lastPlayRaw, '0000-00-00') === 0) $lastPlayRaw = '';

      $auth = strtoupper(trim((string)($r->mAuthority ?? 'PLAYER')));
      if (!isset(self::AUTHORITIES[$auth])) $auth = 'PLAYER';

      $out[] = [
        'mID'            => (int)$r->mID,
        'mAccount'       => $this->LocName($r->mAccount ?? ''),
        'mName'          => $this->LocName($r->mName ?? ''),
        'mContactIP'     => trim((string)($r->mContactIP ?? '')),
        'mServerIP'      => trim((string)($r->mServerIP ?? 'ALL')) ?: 'ALL',
        'mAuthority'     => $auth,
        'prev_authority' => (string)($r->prev_authority ?? ''),
        'player_id'      => (int)($r->player_id ?? 0),
        'account_id'     => (int)($r->account_id ?? 0),
        'level'          => isset($r->player_level) && $r->player_level !== null ? (int)$r->player_level : null,
        'job'            => isset($r->player_job) && $r->player_job !== null ? (int)$r->player_job : null,
        'account_status' => (string)($r->account_status ?? ''),
        'last_ip'        => $lastIp,
        'last_play'      => $lastPlayRaw,
        'mins_ago'       => $minsAgo,
        'is_online'      => $isOnline,
        'is_suspended'   => ($auth === 'PLAYER'),
        'char_exists'    => ((int)($r->player_id ?? 0) > 0),
      ];
    }
    return $out;
  }

  /** Karakter adi / hesap adi otomatik arama (Akilli GM Ekle/Duzenle icin) */
  public function SearchPlayers(string $q, $db, int $limit = 15): array
  {
    $q = trim($q);
    $limit = max(1, min(30, $limit));
    $ql = $this->ToDbStr($q);
    try {
      if ($q === '') {
        $rows = $db->query(
          "SELECT p.id AS player_id, p.account_id, p.name, p.level, p.job, p.ip, p.last_play,
                  CASE
                    WHEN p.last_play IS NOT NULL AND YEAR(p.last_play) >= 2000
                    THEN TIMESTAMPDIFF(MINUTE, p.last_play, NOW())
                    ELSE NULL
                  END AS mins_ago,
                  a.login, a.status,
                  g.mID AS gm_id, g.mAuthority AS gm_authority
           FROM {$this->playerTable} p
           INNER JOIN {$this->accountTable} a ON a.id = p.account_id
           LEFT JOIN {$this->gmTable} g
             ON CONVERT(g.mName USING utf8) = CONVERT(p.name USING utf8)
             AND CONVERT(g.mAccount USING utf8) = CONVERT(a.login USING utf8)
           ORDER BY p.last_play DESC, p.level DESC
           LIMIT $limit"
        )->getResult();
      } else {
        $like = '%'.$q.'%';
        $likeL = '%'.$ql.'%';
        $rows = $db->query(
          "SELECT p.id AS player_id, p.account_id, p.name, p.level, p.job, p.ip, p.last_play,
                  CASE
                    WHEN p.last_play IS NOT NULL AND YEAR(p.last_play) >= 2000
                    THEN TIMESTAMPDIFF(MINUTE, p.last_play, NOW())
                    ELSE NULL
                  END AS mins_ago,
                  a.login, a.status,
                  g.mID AS gm_id, g.mAuthority AS gm_authority
           FROM {$this->playerTable} p
           INNER JOIN {$this->accountTable} a ON a.id = p.account_id
           LEFT JOIN {$this->gmTable} g
             ON CONVERT(g.mName USING utf8) = CONVERT(p.name USING utf8)
             AND CONVERT(g.mAccount USING utf8) = CONVERT(a.login USING utf8)
           WHERE CONVERT(p.name USING utf8) LIKE CONVERT(? USING utf8)
              OR CONVERT(p.name USING utf8) LIKE CONVERT(? USING utf8)
              OR CONVERT(a.login USING utf8) LIKE CONVERT(? USING utf8)
           ORDER BY (CONVERT(p.name USING utf8) LIKE CONVERT(? USING utf8)) DESC, p.level DESC, p.last_play DESC
           LIMIT $limit",
          [$like, $likeL, $like, $q.'%']
        )->getResult();
      }
    } catch (\Throwable $e) {
      return [];
    }

    $out = [];
    foreach ($rows as $r) {
      $mins = isset($r->mins_ago) && $r->mins_ago !== null ? (int)$r->mins_ago : null;
      $out[] = [
        'player_id'    => (int)$r->player_id,
        'account_id'   => (int)$r->account_id,
        'name'         => $this->LocName($r->name ?? ''),
        'login'        => $this->LocName($r->login ?? ''),
        'level'        => (int)($r->level ?? 1),
        'job'          => (int)($r->job ?? 0),
        'ip'           => trim((string)($r->ip ?? '')),
        'status'       => (string)($r->status ?? ''),
        'is_online'    => ($mins !== null && $mins >= 0 && $mins <= 15),
        'gm_id'        => (int)($r->gm_id ?? 0),
        'gm_authority' => (string)($r->gm_authority ?? ''),
      ];
    }
    return $out;
  }

  /* ==================== IZINLI GM IP (common.gmhost) ==================== */

  public function ListGmHosts($db): array
  {
    try {
      $rows = $db->query("SELECT mIP FROM {$this->hostTable} ORDER BY mIP ASC")->getResult();
      $out = [];
      foreach ($rows as $r) {
        $ip = trim((string)($r->mIP ?? ''));
        if ($ip !== '') $out[] = ['mIP' => $ip];
      }
      return $out;
    } catch (\Throwable $e) {
      return [];
    }
  }

  public function AddGmHost(string $ip, $db): array
  {
    $ip = trim($ip);
    if ($ip === '' || strlen($ip) > 16) {
      return ['ok' => false, 'msg' => 'Geçersiz IP uzunluğu (en fazla 16 karakter)'];
    }
    // Standart IPv4 veya Metin2 wildcard/prefix (orn: 203.0.113.% veya 203.0.113.)
    $validIp = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    $validWild = preg_match('/^(\d{1,3}\.){1,3}(\d{1,3}|%|\*)?$/', $ip) === 1;
    if (!$validIp && !$validWild) {
      return ['ok' => false, 'msg' => 'Geçerli bir IPv4 adresi girin (örn: 203.0.113.107)'];
    }
    try {
      $exists = $db->query("SELECT mIP FROM {$this->hostTable} WHERE mIP = ? LIMIT 1", [$ip])->getRow();
      if ($exists) {
        return ['ok' => false, 'msg' => 'Bu IP adresi zaten izinli listede mevcut'];
      }
      $db->query("INSERT INTO {$this->hostTable} (mIP) VALUES (?)", [$ip]);
      return ['ok' => true, 'msg' => "IP adresi eklendi: {$ip}"];
    } catch (\Throwable $e) {
      return ['ok' => false, 'msg' => 'Veritabanı hatası: '.$e->getMessage()];
    }
  }

  public function DeleteGmHost(string $ip, $db): array
  {
    $ip = trim($ip);
    if ($ip === '') return ['ok' => false, 'msg' => 'IP belirtilmedi'];
    try {
      $db->query("DELETE FROM {$this->hostTable} WHERE mIP = ?", [$ip]);
      return ['ok' => true, 'msg' => "IP adresi silindi: {$ip}"];
    } catch (\Throwable $e) {
      return ['ok' => false, 'msg' => 'Silinemedi: '.$e->getMessage()];
    }
  }

  /* ==================== GM KOMUT GECMISI (log.command_log) ==================== */

  public function ListCommandLogs(array $filters, $db): array
  {
    $where = [];
    $params = [];

    $user = trim((string)($filters['username'] ?? ''));
    if ($user !== '') {
      $where[] = '(CONVERT(username USING utf8) LIKE CONVERT(? USING utf8) OR username LIKE ?)';
      $params[] = '%'.$user.'%';
      $params[] = '%'.$this->ToDbStr($user).'%';
    }

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
      $where[] = '(CONVERT(command USING utf8) LIKE CONVERT(? USING utf8) OR CONVERT(ip USING utf8) LIKE CONVERT(? USING utf8) OR CONVERT(username USING utf8) LIKE CONVERT(? USING utf8))';
      $params[] = '%'.$q.'%';
      $params[] = '%'.$q.'%';
      $params[] = '%'.$q.'%';
    }

    $cat = strtolower(trim((string)($filters['cat'] ?? '')));
    if ($cat === 'item') {
      $where[] = "(command LIKE 'i %' OR command LIKE 'item %' OR command LIKE 'give %' OR command LIKE 'polyitem %')";
    } elseif ($cat === 'mob') {
      $where[] = "(command LIKE 'm %' OR command LIKE 'mob %' OR command LIKE 'mm %' OR command LIKE 'purge%' OR command LIKE 'weak%')";
    } elseif ($cat === 'ban') {
      $where[] = "(command LIKE 'ban%' OR command LIKE 'block_chat%' OR command LIKE 'chat_block%' OR command LIKE 'dc %' OR command LIKE 'disconnect%')";
    } elseif ($cat === 'notice') {
      $where[] = "(command LIKE 'n %' OR command LIKE 'b %' OR command LIKE 'notice%' OR command LIKE 'big_notice%')";
    } elseif ($cat === 'reload') {
      $where[] = "(command LIKE 'reload%' OR command LIKE 'shutdown%' OR command LIKE 'event%')";
    } elseif ($cat === 'level') {
      $where[] = "(command LIKE 'level%' OR command LIKE 'set %' OR command LIKE 'a %' OR command LIKE 'warp%' OR command LIKE 'transfer%')";
    }

    $dateFrom = trim((string)($filters['date_from'] ?? ''));
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
      $where[] = 'date >= ?';
      $params[] = $dateFrom.' 00:00:00';
    }

    $dateTo = trim((string)($filters['date_to'] ?? ''));
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
      $where[] = 'date <= ?';
      $params[] = $dateTo.' 23:59:59';
    }

    $sqlWhere = $where ? ('WHERE '.implode(' AND ', $where)) : '';
    $limit = max(10, min(250, (int)($filters['limit'] ?? 100)));
    $offset = max(0, (int)($filters['offset'] ?? 0));

    $total = 0;
    $rows = [];
    $gmNames = [];
    $tableOk = true;

    try {
      $cntRow = $db->query("SELECT COUNT(*) AS c FROM {$this->cmdLogTable} {$sqlWhere}", $params)->getRow();
      $total = (int)($cntRow->c ?? 0);

      $rows = $db->query(
        "SELECT userid, server, ip, port, username, command, date
         FROM {$this->cmdLogTable}
         {$sqlWhere}
         ORDER BY date DESC
         LIMIT {$limit} OFFSET {$offset}",
        $params
      )->getResult();

      $uRows = $db->query("SELECT DISTINCT username FROM {$this->cmdLogTable} WHERE username != '' ORDER BY username ASC LIMIT 100")->getResult();
      foreach ($uRows as $u) {
        $n = $this->LocName($u->username ?? '');
        if ($n !== '') $gmNames[] = $n;
      }
    } catch (\Throwable $e) {
      $tableOk = false;
    }

    $items = [];
    foreach ($rows as $r) {
      $cmd = $this->LocName($r->command ?? '');
      $items[] = [
        'userid'   => (int)($r->userid ?? 0),
        'server'   => (int)($r->server ?? 0),
        'ip'       => trim((string)($r->ip ?? '')),
        'port'     => (int)($r->port ?? 0),
        'username' => $this->LocName($r->username ?? ''),
        'command'  => $cmd,
        'category' => $this->classifyCommand($cmd),
        'date'     => (string)($r->date ?? ''),
      ];
    }

    return [
      'ok'        => $tableOk,
      'total'     => $total,
      'limit'     => $limit,
      'offset'    => $offset,
      'items'     => $items,
      'gm_names'  => $gmNames,
    ];
  }

  private function classifyCommand(string $cmd): string
  {
    $c = strtolower(ltrim(trim($cmd), '/'));
    $first = explode(' ', $c)[0] ?? '';
    if (in_array($first, ['i', 'item', 'give', 'polyitem'], true)) return 'item';
    if (in_array($first, ['m', 'mob', 'mm', 'purge', 'weak'], true)) return 'mob';
    if (in_array($first, ['ban', 'dc', 'disconnect', 'block_chat', 'chat_block', 'kill'], true)) return 'ban';
    if (in_array($first, ['n', 'b', 'notice', 'big_notice'], true)) return 'notice';
    if (in_array($first, ['reload', 'shutdown', 'event', 'e'], true)) return 'reload';
    if (in_array($first, ['level', 'set', 'a', 'warp', 'goto', 'transfer', 't'], true)) return 'level';
    return 'other';
  }

  /* ==================== OZET ISTATISTIKLER ==================== */

  public function GetStats(array $gms, array $hosts, $db): array
  {
    $totalGm = count($gms);
    $onlineGm = 0;
    $implGm = 0;
    $suspendedGm = 0;
    foreach ($gms as $g) {
      if (!empty($g['is_online'])) $onlineGm++;
      if (($g['mAuthority'] ?? '') === 'IMPLEMENTOR') $implGm++;
      if (($g['mAuthority'] ?? '') === 'PLAYER') $suspendedGm++;
    }

    $todayCmd = 0;
    try {
      $row = $db->query("SELECT COUNT(*) AS c FROM {$this->cmdLogTable} WHERE date >= CURDATE()")->getRow();
      $todayCmd = (int)($row->c ?? 0);
    } catch (\Throwable $e) {}

    return [
      'total_gm'       => $totalGm,
      'active_gm'      => $totalGm - $suspendedGm,
      'suspended_gm'   => $suspendedGm,
      'online_gm'      => $onlineGm,
      'implementor_gm' => $implGm,
      'gmhost_count'   => count($hosts),
      'today_commands' => $todayCmd,
    ];
  }
}
