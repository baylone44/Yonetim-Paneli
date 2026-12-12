<?php
namespace App\Models;

class Yonetim_model
{
  public function EnsureTables($db): void
  {
    $stmts = [
      "CREATE TABLE IF NOT EXISTS panel_ban_ip (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(64) NOT NULL,
        reason VARCHAR(255) NOT NULL DEFAULT '',
        admin VARCHAR(64) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_ip (ip)
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_ban_hwid (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        hwid VARCHAR(128) NOT NULL,
        reason VARCHAR(255) NOT NULL DEFAULT '',
        admin VARCHAR(64) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_hwid (hwid)
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_ban_extra (
        account_id INT UNSIGNED NOT NULL PRIMARY KEY,
        login VARCHAR(64) NOT NULL DEFAULT '',
        chat_ban TINYINT(1) NOT NULL DEFAULT 0,
        chat_ban_until DATETIME NULL,
        trade_ban TINYINT(1) NOT NULL DEFAULT 0,
        trade_ban_until DATETIME NULL,
        reason VARCHAR(255) NOT NULL DEFAULT '',
        admin VARCHAR(64) NOT NULL DEFAULT '',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_char_trash (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        player_id INT UNSIGNED NOT NULL,
        account_id INT UNSIGNED NOT NULL DEFAULT 0,
        name VARCHAR(64) NOT NULL,
        row_json MEDIUMTEXT NOT NULL,
        admin VARCHAR(64) NOT NULL DEFAULT '',
        deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_name (name),
        KEY idx_player (player_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_duyuru (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        baslik VARCHAR(80) NOT NULL DEFAULT '',
        mesaj VARCHAR(255) NOT NULL,
        tip VARCHAR(16) NOT NULL DEFAULT 'notice',
        kanal VARCHAR(16) NOT NULL DEFAULT 'all',
        tekrar_sn INT UNSIGNED NOT NULL DEFAULT 0,
        aktif TINYINT(1) NOT NULL DEFAULT 1,
        send_count INT UNSIGNED NOT NULL DEFAULT 0,
        last_sent_at DATETIME NULL,
        last_status VARCHAR(24) NOT NULL DEFAULT '',
        last_result VARCHAR(180) NOT NULL DEFAULT '',
        admin VARCHAR(64) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_aktif (aktif)
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_duyuru_ayar (
        id INT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
        oto_aktif TINYINT(1) NOT NULL DEFAULT 1,
        last_tick_at DATETIME NULL,
        last_tick_source VARCHAR(32) NOT NULL DEFAULT '',
        updated_by VARCHAR(64) NOT NULL DEFAULT '',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_duyuru_log (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        duyuru_id INT UNSIGNED NOT NULL DEFAULT 0,
        tip VARCHAR(16) NOT NULL DEFAULT 'notice',
        kanal VARCHAR(16) NOT NULL DEFAULT 'all',
        mesaj VARCHAR(255) NOT NULL,
        kaynak VARCHAR(24) NOT NULL DEFAULT 'manuel',
        durum VARCHAR(16) NOT NULL DEFAULT 'ok',
        detay VARCHAR(200) NOT NULL DEFAULT '',
        admin VARCHAR(64) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_created (created_at),
        KEY idx_duyuru (duyuru_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_bakim (
        id INT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
        aktif TINYINT(1) NOT NULL DEFAULT 0,
        mesaj VARCHAR(255) NOT NULL DEFAULT 'Sunucu bakimda',
        admin VARCHAR(64) NOT NULL DEFAULT '',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
      "CREATE TABLE IF NOT EXISTS panel_reload_flag (
        id INT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
        reload_drop TINYINT(1) NOT NULL DEFAULT 0,
        reload_proto TINYINT(1) NOT NULL DEFAULT 0,
        reload_duyuru TINYINT(1) NOT NULL DEFAULT 0,
        reload_bakim TINYINT(1) NOT NULL DEFAULT 0
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci",
    ];
    foreach ($stmts as $q) {
      try { $db->query($q); } catch (\Throwable $e) {}
    }
    try {
      $db->query("INSERT INTO panel_reload_flag (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
      $db->query("INSERT INTO panel_bakim (id, aktif, mesaj) VALUES (1,0,'Sunucu bakimda') ON DUPLICATE KEY UPDATE id=id");
      $db->query("INSERT INTO panel_duyuru_ayar (id, oto_aktif) VALUES (1,1) ON DUPLICATE KEY UPDATE id=id");
    } catch (\Throwable $e) {}
    foreach (['reload_drop','reload_proto','reload_duyuru','reload_bakim'] as $col) {
      try {
        $c = $db->query("SHOW COLUMNS FROM panel_reload_flag LIKE ".$db->escape($col))->getResult();
        if (!$c) $db->query("ALTER TABLE panel_reload_flag ADD COLUMN `$col` TINYINT(1) NOT NULL DEFAULT 0");
      } catch (\Throwable $e) {}
    }
    // eski panel_duyuru kolonlari
    foreach ([
      'baslik' => "VARCHAR(80) NOT NULL DEFAULT ''",
      'tip' => "VARCHAR(16) NOT NULL DEFAULT 'notice'",
      'kanal' => "VARCHAR(16) NOT NULL DEFAULT 'all'",
      'send_count' => "INT UNSIGNED NOT NULL DEFAULT 0",
      'last_sent_at' => "DATETIME NULL",
      'last_status' => "VARCHAR(24) NOT NULL DEFAULT ''",
      'last_result' => "VARCHAR(180) NOT NULL DEFAULT ''",
    ] as $col => $def) {
      try {
        $c = $db->query("SHOW COLUMNS FROM panel_duyuru LIKE ".$db->escape($col))->getResult();
        if (!$c) $db->query("ALTER TABLE panel_duyuru ADD COLUMN `$col` $def");
      } catch (\Throwable $e) {}
    }
    $this->EnsureAccountBanCols($db);
  }

  public function EnsureAccountBanCols($db): void
  {
    $t = $this->AccountTable($db);
    $want = [
      'chatban' => "INT NOT NULL DEFAULT 0",
      'tradeban' => "INT NOT NULL DEFAULT 0",
      'cash_chatban' => null,
    ];
    $cols = $this->TableColumns($t, $db);
    foreach (['chatban','tradeban'] as $c) {
      if (!isset($cols[$c])) {
        try { $db->query("ALTER TABLE $t ADD COLUMN `$c` INT NOT NULL DEFAULT 0"); } catch (\Throwable $e) {}
      }
    }
  }

  public function SetReload($db, string $flag): void
  {
    $this->EnsureTables($db);
    $map = [
      'proto' => 'reload_proto',
      'drop' => 'reload_drop',
      'duyuru' => 'reload_duyuru',
      'bakim' => 'reload_bakim',
    ];
    $col = $map[$flag] ?? 'reload_drop';
    try { $db->query("UPDATE panel_reload_flag SET `$col`=1 WHERE id=1"); } catch (\Throwable $e) {}
  }

  public function AccountTable($db): string
  {
    try { $db->query('SELECT 1 FROM account.account LIMIT 1'); return 'account.account'; }
    catch (\Throwable $e) { return 'account'; }
  }

  public function PlayerTable($db): string
  {
    foreach (['player.player', 'player'] as $t) {
      try { $db->query("SELECT 1 FROM $t LIMIT 1"); return $t; } catch (\Throwable $e) {}
    }
    return 'player';
  }

  public function ProtoTable(string $kind, $db): string
  {
    $base = $kind === 'mob' ? 'mob_proto' : 'item_proto';
    foreach (["player.$base", $base] as $t) {
      try { $db->query("SELECT 1 FROM $t LIMIT 1"); return $t; } catch (\Throwable $e) {}
    }
    return $base;
  }

  public function TableColumns(string $table, $db): array
  {
    try {
      $rows = $db->query('SHOW COLUMNS FROM '.$table)->getResultArray();
      $out = [];
      foreach ($rows as $r) {
        $f = $r['Field'] ?? $r['field'] ?? null;
        if ($f) $out[strtolower($f)] = $f;
      }
      return $out;
    } catch (\Throwable $e) { return []; }
  }

  public function LocName($raw): string
  {
    if ($raw === null || $raw === '') return '';
    $s = (string)$raw;
    $u = @mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9');
    return $u !== false && $u !== '' ? $u : $s;
  }

  public function ToDbStr(string $s): string
  {
    $enc = @mb_convert_encoding($s, 'ISO-8859-9', 'UTF-8');
    return $enc !== false ? $enc : $s;
  }

  /* -------------------- BAN -------------------- */

  public function FindAccount(string $login, $db): ?object
  {
    $t = $this->AccountTable($db);
    try { return $db->query("SELECT * FROM $t WHERE login=? LIMIT 1", [$login])->getRow(); }
    catch (\Throwable $e) { return null; }
  }

  public function PickCol(array $cols, array $candidates): ?string
  {
    foreach ($candidates as $c) {
      if (isset($cols[strtolower($c)])) return $cols[strtolower($c)];
    }
    return null;
  }

  public function AccountConnInfo(object $acc, $db): array
  {
    $t = $this->AccountTable($db);
    $cols = $this->TableColumns($t, $db);
    $arr = (array)$acc;
    $lower = [];
    foreach ($arr as $k => $v) $lower[strtolower($k)] = $v;

    $ipKeys = ['last_ip','lastip','ip','login_ip','cash_ip','web_ip','create_ip','real_ip'];
    $hwKeys = ['hwid','hwid1','machine_id','machineid','computer','disk_serial','hdd_serial','mac','client_hwid'];
    $ip = ''; $hwid = '';
    foreach ($ipKeys as $k) {
      if (!empty($lower[$k]) && (string)$lower[$k] !== '0.0.0.0') { $ip = (string)$lower[$k]; break; }
    }
    foreach ($hwKeys as $k) {
      if (!empty($lower[$k]) && strlen((string)$lower[$k]) >= 4) { $hwid = (string)$lower[$k]; break; }
    }

    // player tablosundan da dene
    $pt = $this->PlayerTable($db);
    $pcols = $this->TableColumns($pt, $db);
    try {
      $prows = $db->query("SELECT * FROM $pt WHERE account_id=? LIMIT 5", [(int)$acc->id])->getResultArray();
      foreach ($prows as $pr) {
        $pl = [];
        foreach ($pr as $k => $v) $pl[strtolower($k)] = $v;
        if ($ip === '') {
          foreach ($ipKeys as $k) {
            if (!empty($pl[$k]) && (string)$pl[$k] !== '0.0.0.0') { $ip = (string)$pl[$k]; break; }
          }
        }
        if ($hwid === '') {
          foreach ($hwKeys as $k) {
            if (!empty($pl[$k]) && strlen((string)$pl[$k]) >= 4) { $hwid = (string)$pl[$k]; break; }
          }
        }
      }
    } catch (\Throwable $e) {}

    // loginlog / log tablolari
    if ($ip === '') {
      foreach (['account.loginlog','loginlog','log.loginlog','account.log'] as $lt) {
        try {
          $lcols = $this->TableColumns($lt, $db);
          $ipCol = $this->PickCol($lcols, ['ip','login_ip','last_ip']);
          $accCol = $this->PickCol($lcols, ['account_id','account','login','id']);
          if (!$ipCol) continue;
          if ($accCol && isset($lcols['account_id'])) {
            $row = $db->query("SELECT `$ipCol` AS ip FROM $lt WHERE account_id=? ORDER BY 1 DESC LIMIT 1", [(int)$acc->id])->getRow();
          } else {
            $row = $db->query("SELECT `$ipCol` AS ip FROM $lt WHERE login=? ORDER BY 1 DESC LIMIT 1", [$acc->login])->getRow();
          }
          if ($row && !empty($row->ip)) { $ip = (string)$row->ip; break; }
        } catch (\Throwable $e) {}
      }
    }

    $chatban = 0; $tradeban = 0;
    foreach (['chatban','chat_ban'] as $k) {
      if (isset($lower[$k]) && (int)$lower[$k] > 0) {
        $v = (int)$lower[$k];
        $chatban = ($v > 100000) ? ($v > time() ? 1 : 0) : (($v === 1) ? 1 : 0);
      }
    }
    foreach (['tradeban','trade_ban'] as $k) {
      if (isset($lower[$k]) && (int)$lower[$k] > 0) {
        $v = (int)$lower[$k];
        $tradeban = ($v > 100000) ? ($v > time() ? 1 : 0) : (($v === 1) ? 1 : 0);
      }
    }

    return [
      'ip' => $ip,
      'hwid' => $hwid,
      'chatban_col' => $chatban,
      'tradeban_col' => $tradeban,
      'ip_cols' => array_values(array_filter(array_map(fn($k)=>isset($cols[$k])?$k:null, $ipKeys))),
      'hw_cols' => array_values(array_filter(array_map(fn($k)=>isset($cols[$k])?$k:null, $hwKeys))),
    ];
  }

  public function SearchAccounts(string $q, $db, int $limit = 40): array
  {
    $t = $this->AccountTable($db);
    $limit = max(1, min(100, $limit));
    $q = trim($q);
    $cols = $this->TableColumns($t, $db);
    $extraSelect = '';
    foreach (['last_ip','lastip','ip','hwid','chatban','tradeban','status','create_time'] as $c) {
      if (isset($cols[$c])) $extraSelect .= ', `'.$cols[$c].'` AS `'.$c.'`';
    }
    try {
      if ($q === '') {
        return $db->query("SELECT id, login, status $extraSelect FROM $t ORDER BY id DESC LIMIT $limit")->getResult();
      }
      if (ctype_digit($q)) {
        return $db->query(
          "SELECT id, login, status $extraSelect FROM $t WHERE id=? OR login LIKE ? ORDER BY id DESC LIMIT $limit",
          [(int)$q, '%'.$q.'%']
        )->getResult();
      }
      $ql = $this->ToDbStr($q);
      return $db->query(
        "SELECT id, login, status $extraSelect FROM $t WHERE login LIKE ? OR login LIKE ? ORDER BY id DESC LIMIT $limit",
        ['%'.$q.'%', '%'.$ql.'%']
      )->getResult();
    } catch (\Throwable $e) {
      try {
        return $db->query("SELECT id, login, status FROM $t WHERE login LIKE ? LIMIT $limit", ['%'.$q.'%'])->getResult();
      } catch (\Throwable $e2) { return []; }
    }
  }

  public function SetAccountBan(string $login, bool $ban, string $reason, string $admin, $db): array
  {
    $acc = $this->FindAccount($login, $db);
    if (!$acc) return ['ok' => false, 'msg' => 'Hesap bulunamadi'];
    $t = $this->AccountTable($db);
    $cols = $this->TableColumns($t, $db);
    $statusCol = $cols['status'] ?? 'status';
    $blocked = $ban ? 'BLOCK' : 'OK';
    try {
      $meta = $db->query("SHOW COLUMNS FROM $t LIKE 'status'")->getRow();
      $type = strtolower((string)($meta->Type ?? $meta->type ?? ''));
      if (str_contains($type, 'int') || str_contains($type, 'tiny')) $blocked = $ban ? 0 : 1;
    } catch (\Throwable $e) {}

    $sets = ["`$statusCol`=".$db->escape($blocked)];
    if (isset($cols['availdt'])) {
      $sets[] = $ban ? "`".$cols['availdt']."`='2099-01-01 00:00:00'" : "`".$cols['availdt']."`='0000-00-00 00:00:00'";
    }
    try { $db->query("UPDATE $t SET ".implode(',', $sets)." WHERE id=".(int)$acc->id); }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>'Ban guncellenemedi: '.$e->getMessage()]; }
    $this->EnsureTables($db);
    try {
      $db->query(
        "INSERT INTO panel_ban_extra (account_id, login, reason, admin) VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE reason=VALUES(reason), admin=VALUES(admin)",
        [(int)$acc->id, $login, $reason, $admin]
      );
    } catch (\Throwable $e) {}
    return ['ok'=>true,'msg'=>$ban?'Hesap banlandi':'Hesap ban kaldirildi','status'=>$blocked];
  }

  public function SetChatTradeBan(string $login, string $kind, bool $on, ?string $until, string $reason, string $admin, $db): array
  {
    $acc = $this->FindAccount($login, $db);
    if (!$acc) return ['ok'=>false,'msg'=>'Hesap bulunamadi'];
    $this->EnsureTables($db);
    $this->EnsureAccountBanCols($db);

    $untilTs = time() + 86400 * 30;
    if ($until) {
      $p = strtotime(str_replace('T', ' ', $until));
      if ($p) $untilTs = $p;
    }
    $untilDt = date('Y-m-d H:i:s', $untilTs);

    $chat = 0; $trade = 0; $chatUntil = null; $tradeUntil = null;
    try {
      $ex = $db->table('panel_ban_extra')->where('account_id', (int)$acc->id)->get()->getRow();
      if ($ex) {
        $chat = (int)$ex->chat_ban; $trade = (int)$ex->trade_ban;
        $chatUntil = $ex->chat_ban_until; $tradeUntil = $ex->trade_ban_until;
      }
    } catch (\Throwable $e) {}
    if ($kind === 'chat') {
      $chat = $on ? 1 : 0;
      $chatUntil = $on ? $untilDt : null;
    } else {
      $trade = $on ? 1 : 0;
      $tradeUntil = $on ? $untilDt : null;
    }
    try {
      $db->query(
        "INSERT INTO panel_ban_extra (account_id, login, chat_ban, chat_ban_until, trade_ban, trade_ban_until, reason, admin)
         VALUES (?,?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE chat_ban=VALUES(chat_ban), chat_ban_until=VALUES(chat_ban_until),
           trade_ban=VALUES(trade_ban), trade_ban_until=VALUES(trade_ban_until), reason=VALUES(reason), admin=VALUES(admin)",
        [(int)$acc->id, $login, $chat, $chatUntil, $trade, $tradeUntil, $reason, $admin]
      );
    } catch (\Throwable $e) {
      return ['ok'=>false,'msg'=>$e->getMessage()];
    }

    // account kolonlarina yaz (INT unix timestamp — cogu TR core bunu okur)
    $t = $this->AccountTable($db);
    $cols = $this->TableColumns($t, $db);
    $written = [];
    $chatNames = ['chatban','chat_ban','chatBan','mute','chat_block'];
    $tradeNames = ['tradeban','trade_ban','tradeBan','exchange_ban','trade_block'];
    $names = $kind === 'chat' ? $chatNames : $tradeNames;
    $val = $on ? $untilTs : 0;
    foreach ($names as $n) {
      $lk = strtolower($n);
      if (!isset($cols[$lk])) continue;
      $real = $cols[$lk];
      // kolon tipi datetime ise
      $isDt = false;
      try {
        $meta = $db->query("SHOW COLUMNS FROM $t LIKE ".$db->escape($real))->getRow();
        $type = strtolower((string)($meta->Type ?? ''));
        $isDt = str_contains($type, 'date') || str_contains($type, 'time');
      } catch (\Throwable $e) {}
      try {
        if ($isDt) {
          $db->query("UPDATE $t SET `$real`=".($on ? $db->escape($untilDt) : 'NULL')." WHERE id=".(int)$acc->id);
        } else {
          $db->query("UPDATE $t SET `$real`=".(int)$val." WHERE id=".(int)$acc->id);
        }
        $written[] = $real;
      } catch (\Throwable $e) {}
    }
    // player tablosuna da yaz
    $pt = $this->PlayerTable($db);
    $pcols = $this->TableColumns($pt, $db);
    foreach ($names as $n) {
      $lk = strtolower($n);
      if (!isset($pcols[$lk])) continue;
      try {
        $db->query("UPDATE $pt SET `".$pcols[$lk]."`=".(int)$val." WHERE account_id=".(int)$acc->id);
        $written[] = 'player.'.$pcols[$lk];
      } catch (\Throwable $e) {}
    }

    $msg = strtoupper($kind).' ban '.($on?'acildi':'kaldirildi');
    if ($written) $msg .= ' (yazildi: '.implode(',', $written).')';
    else $msg .= ' (panel kaydi OK; account.chatban/tradeban olusturuldu — core bu kolonlari okumali)';
    return ['ok'=>true,'msg'=>$msg,'written'=>$written];
  }

  public function ListIpBans($db): array
  {
    $this->EnsureTables($db);
    try { return $db->table('panel_ban_ip')->orderBy('id','DESC')->get()->getResult(); }
    catch (\Throwable $e) { return []; }
  }

  public function ListHwidBans($db): array
  {
    $this->EnsureTables($db);
    try { return $db->table('panel_ban_hwid')->orderBy('id','DESC')->get()->getResult(); }
    catch (\Throwable $e) { return []; }
  }

  public function AddIpBan(string $ip, string $reason, string $admin, $db): array
  {
    $ip = trim($ip);
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) return ['ok'=>false,'msg'=>'Gecersiz IP'];
    $this->EnsureTables($db);
    try {
      $db->query(
        "INSERT INTO panel_ban_ip (ip, reason, admin) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE reason=VALUES(reason), admin=VALUES(admin)",
        [$ip, $reason, $admin]
      );
      // klasik BANIP.txt uyumlu dosya yok; core panel_ban_ip okumali
      return ['ok'=>true,'msg'=>'IP banlandi'];
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  public function DelIpBan(int $id, $db): array
  {
    try { $db->table('panel_ban_ip')->where('id',$id)->delete(); return ['ok'=>true,'msg'=>'Silindi']; }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  public function AddHwidBan(string $hwid, string $reason, string $admin, $db): array
  {
    $hwid = trim($hwid);
    if ($hwid === '' || strlen($hwid) < 4) return ['ok'=>false,'msg'=>'Gecersiz HWID'];
    $this->EnsureTables($db);
    try {
      $db->query(
        "INSERT INTO panel_ban_hwid (hwid, reason, admin) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE reason=VALUES(reason), admin=VALUES(admin)",
        [$hwid, $reason, $admin]
      );
      return ['ok'=>true,'msg'=>'HWID banlandi'];
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  public function DelHwidBan(int $id, $db): array
  {
    try { $db->table('panel_ban_hwid')->where('id',$id)->delete(); return ['ok'=>true,'msg'=>'Silindi']; }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  public function GetExtraBan(int $accountId, $db): ?object
  {
    try { return $db->table('panel_ban_extra')->where('account_id',$accountId)->get()->getRow(); }
    catch (\Throwable $e) { return null; }
  }

  /* -------------------- KARAKTER -------------------- */

  public function SearchPlayers(string $q, $db, int $limit = 40): array
  {
    $pt = $this->PlayerTable($db);
    $limit = max(1, min(100, $limit));
    $q = trim($q);
    try {
      if ($q === '') {
        return $db->query("SELECT id, account_id, name, job, level, gold FROM $pt ORDER BY id DESC LIMIT $limit")->getResult();
      }
      if (ctype_digit($q)) {
        return $db->query(
          "SELECT id, account_id, name, job, level, gold FROM $pt WHERE id=? OR account_id=? OR name LIKE ? ORDER BY id DESC LIMIT $limit",
          [(int)$q,(int)$q,'%'.$q.'%']
        )->getResult();
      }
      $ql = $this->ToDbStr($q);
      return $db->query(
        "SELECT id, account_id, name, job, level, gold FROM $pt WHERE name LIKE ? OR name LIKE ? ORDER BY id DESC LIMIT $limit",
        ['%'.$q.'%','%'.$ql.'%']
      )->getResult();
    } catch (\Throwable $e) {
      try {
        return $db->query("SELECT id, account_id, name, job, level, gold FROM $pt WHERE name LIKE ? LIMIT $limit", ['%'.$q.'%'])->getResult();
      } catch (\Throwable $e2) { return []; }
    }
  }

  public function SoftDeletePlayer(int $playerId, string $admin, $db): array
  {
    $this->EnsureTables($db);
    $pt = $this->PlayerTable($db);
    try { $row = $db->query("SELECT * FROM $pt WHERE id=? LIMIT 1", [$playerId])->getRowArray(); }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>'Karakter okunamadi']; }
    if (!$row) return ['ok'=>false,'msg'=>'Karakter yok'];
    $name = (string)($row['name'] ?? '');
    $accountId = (int)($row['account_id'] ?? 0);
    $json = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    try {
      $db->query(
        'INSERT INTO panel_char_trash (player_id, account_id, name, row_json, admin) VALUES (?,?,?,?,?)',
        [$playerId, $accountId, $name, $json, $admin]
      );
    } catch (\Throwable $e) {
      return ['ok'=>false,'msg'=>'Cop kaydi yazilamadi: '.$e->getMessage()];
    }

    // bagli kayitlari temizle (tamamen oyundan dussun)
    $deleted = ['player'];
    $related = [
      ['player.item', 'owner_id'],
      ['item', 'owner_id'],
      ['player.player_index', 'pid1'],
      ['player_index', 'pid1'],
      ['player.guild_member', 'pid'],
      ['guild_member', 'pid'],
      ['player.affect', 'dwPID'],
      ['affect', 'dwPID'],
      ['player.quest', 'dwPID'],
      ['quest', 'dwPID'],
      ['player.horse_name', 'id'],
      ['horse_name', 'id'],
      ['player.myshop_pricelist', 'owner_id'],
    ];
    foreach ($related as [$table, $col]) {
      try {
        $db->query("SELECT 1 FROM $table LIMIT 1");
        if (str_contains($table, 'player_index')) {
          // pid1..pid4 temizle
          $pcols = $this->TableColumns($table, $db);
          $sets = [];
          foreach (['pid1','pid2','pid3','pid4','player_id1','player_id2','player_id3','player_id4'] as $pc) {
            if (isset($pcols[$pc])) $sets[] = "`".$pcols[$pc]."`=0";
          }
          if ($sets && isset($pcols['id'])) {
            $db->query("UPDATE $table SET ".implode(',', $sets)." WHERE `".$pcols['id']."`=?", [$accountId]);
            // bazi semalarda id=account_id
            $deleted[] = $table.'(index)';
          } elseif ($sets) {
            foreach (['account_id','id'] as $ak) {
              if (!isset($pcols[$ak])) continue;
              try {
                $db->query("UPDATE $table SET ".implode(',', $sets)." WHERE `".$pcols[$ak]."`=?", [$accountId]);
                $deleted[] = $table.'(index)';
                break;
              } catch (\Throwable $e) {}
            }
          }
          // ayrica pid eslesen satirlari sifirla
          foreach (['pid1','pid2','pid3','pid4'] as $pc) {
            if (!isset($pcols[$pc])) continue;
            try { $db->query("UPDATE $table SET `$pc`=0 WHERE `$pc`=?", [$playerId]); } catch (\Throwable $e) {}
          }
        } else {
          $db->query("DELETE FROM $table WHERE `$col`=?", [$playerId]);
          $deleted[] = $table;
        }
      } catch (\Throwable $e) {}
    }

    try { $db->query("DELETE FROM $pt WHERE id=?", [$playerId]); }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>'Silinemedi: '.$e->getMessage()]; }

    return ['ok'=>true,'msg'=>"Karakter tamamen silindi (cop): $name", 'name'=>$name, 'cleaned'=>$deleted];
  }

  public function ListTrash($db, int $limit = 50): array
  {
    $this->EnsureTables($db);
    $limit = max(1, min(200, $limit));
    try {
      return $db->query("SELECT id, player_id, account_id, name, admin, deleted_at FROM panel_char_trash ORDER BY id DESC LIMIT $limit")->getResult();
    } catch (\Throwable $e) { return []; }
  }

  public function RestorePlayer(int $trashId, $db): array
  {
    $this->EnsureTables($db);
    try { $t = $db->query('SELECT * FROM panel_char_trash WHERE id=? LIMIT 1', [$trashId])->getRow(); }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>'Cop kaydi yok']; }
    if (!$t) return ['ok'=>false,'msg'=>'Cop kaydi yok'];
    $data = json_decode((string)$t->row_json, true);
    if (!is_array($data) || empty($data)) return ['ok'=>false,'msg'=>'Snapshot bozuk'];
    $pt = $this->PlayerTable($db);
    try {
      $exists = $db->query("SELECT id FROM $pt WHERE id=? LIMIT 1", [(int)$t->player_id])->getRow();
      if ($exists) return ['ok'=>false,'msg'=>'player.id zaten dolu'];
    } catch (\Throwable $e) {}
    $cols = $this->TableColumns($pt, $db);
    $fields=[]; $vals=[]; $ph=[];
    foreach ($data as $k=>$v) {
      if (!isset($cols[strtolower($k)])) continue;
      $fields[] = '`'.$cols[strtolower($k)].'`';
      $vals[] = $v; $ph[] = '?';
    }
    if (!$fields) return ['ok'=>false,'msg'=>'Hic kolon eslesmedi'];
    try {
      $db->query('INSERT INTO '.$pt.' ('.implode(',',$fields).') VALUES ('.implode(',',$ph).')', $vals);
      $db->query('DELETE FROM panel_char_trash WHERE id=?', [$trashId]);
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>'Geri alma basarisiz: '.$e->getMessage()]; }
    return ['ok'=>true,'msg'=>'Karakter geri alindi: '.$t->name.' (itemler geri gelmez — sadece player satiri)'];
  }

  /* -------------------- MOB DROP (Silverius drop_default) -------------------- */

  public function ListDropTables($db): array
  {
    $cands = [
      'drop_default','player.drop_default',
      'mob_drop_item','player.mob_drop_item',
      'drop_item','mob_item_drop',
      'drop_mob_item_level','player.drop_mob_item_level',
      'drop_mob_item_kill','player.drop_mob_item_kill',
    ];
    $found = [];
    foreach ($cands as $t) {
      try { $db->query("SELECT 1 FROM $t LIMIT 1"); $found[] = $t; } catch (\Throwable $e) {}
    }
    // information_schema fallback
    if (!$found) {
      try {
        $rows = $db->query("SELECT TABLE_SCHEMA, TABLE_NAME FROM information_schema.TABLES
          WHERE TABLE_NAME LIKE '%drop%' AND TABLE_SCHEMA IN ('player','metin2','account') LIMIT 30")->getResult();
        foreach ($rows as $r) $found[] = $r->TABLE_SCHEMA.'.'.$r->TABLE_NAME;
      } catch (\Throwable $e) {}
    }
    return $found;
  }

  /**
   * Mob Drop her zaman drop_default kullanir: FreeBSD panel_drop_sync /
   * sql_drop_to_txt.py sadece bu tabloyu mob_drop_item.txt'ye aktarir.
   * $prefer bilerek yok sayilir (eski arayuz parametresi).
   */
  public function ResolveDropTable($db, ?string $prefer = null): ?string
  {
    foreach (['drop_default', 'player.drop_default'] as $t) {
      try { $db->query("SELECT 1 FROM $t LIMIT 1"); return $t; } catch (\Throwable $e) {}
    }
    return null;
  }

  /** Sans (%) -> 4 ondalik, negatif yok. 0.05, 0.5, 12.3456 gibi. */
  private function NormalizeDropChance(float $chance): float
  {
    if (!is_finite($chance) || $chance < 0) $chance = 0;
    return round($chance, 4);
  }

  public function DropColumns(string $table, $db): array
  {
    $cols = $this->TableColumns($table, $db);
    return [
      'mob' => $cols['mob_vnum'] ?? $cols['mob'] ?? $cols['vnum'] ?? null,
      'item' => $cols['item_vnum'] ?? $cols['item'] ?? $cols['i_vnum'] ?? null,
      'count' => $cols['count'] ?? $cols['item_count'] ?? $cols['cnt'] ?? null,
      'chance' => $cols['prob'] ?? $cols['chance'] ?? $cols['pct'] ?? $cols['percent'] ?? $cols['part_prob'] ?? null,
      'id' => $cols['id'] ?? null,
      'group_id' => $cols['group_id'] ?? null,
    ];
  }

  public function ListDrops(int $mobVnum, $db, ?string $prefer = null): array
  {
    $table = $this->ResolveDropTable($db, $prefer);
    if (!$table) return ['table'=>null,'rows'=>[],'map'=>[],'available'=>$this->ListDropTables($db)];
    $map = $this->DropColumns($table, $db);
    if (!$map['mob'] || !$map['item']) return ['table'=>$table,'rows'=>[],'map'=>$map,'available'=>$this->ListDropTables($db)];
    try {
      $rows = $db->query(
        "SELECT * FROM $table WHERE `{$map['mob']}`=? ORDER BY `{$map['item']}` ASC LIMIT 500",
        [$mobVnum]
      )->getResultArray();
    } catch (\Throwable $e) { $rows = []; }
    return ['table'=>$table,'rows'=>$rows,'map'=>$map,'available'=>$this->ListDropTables($db)];
  }

  public function UpsertDrop(int $mob, int $item, int $count, float $chance, $db, ?string $prefer = null): array
  {
    $table = $this->ResolveDropTable($db, $prefer);
    if (!$table) {
      // Silverius icin drop_default olustur
      try {
        $db->query("CREATE TABLE IF NOT EXISTS drop_default (
          mob_vnum BIGINT UNSIGNED NOT NULL DEFAULT 0,
          item_vnum BIGINT UNSIGNED NOT NULL DEFAULT 0,
          count INT UNSIGNED NOT NULL DEFAULT 0,
          prob DECIMAL(10,4) UNSIGNED NOT NULL DEFAULT 0,
          KEY idx_mob (mob_vnum)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $table = 'drop_default';
      } catch (\Throwable $e) {
        return ['ok'=>false,'msg'=>'Drop tablosu yok (drop_default / mob_drop_item). Silverius icin drop_mysql_tables.sql import et.'];
      }
    }
    $map = $this->DropColumns($table, $db);
    if (!$map['mob'] || !$map['item']) return ['ok'=>false,'msg'=>'Drop kolonlari taninamadi'];
    $count = max(1, $count);
    $chance = $this->NormalizeDropChance($chance);
    try {
      $ex = $db->query(
        "SELECT * FROM $table WHERE `{$map['mob']}`=? AND `{$map['item']}`=? LIMIT 1",
        [$mob, $item]
      )->getRowArray();
      if ($ex) {
        $sets = []; $setVals = [];
        if ($map['count']) { $sets[] = "`{$map['count']}`=?"; $setVals[] = (int)$count; }
        if ($map['chance']) { $sets[] = "`{$map['chance']}`=?"; $setVals[] = $chance; }
        if ($sets) $db->query("UPDATE $table SET ".implode(',', $sets)." WHERE `{$map['mob']}`=? AND `{$map['item']}`=?", array_merge($setVals, [$mob,$item]));
        $this->SetReload($db, 'drop');
        return ['ok'=>true,'msg'=>'Drop guncellendi ('.$table.')'];
      }
      $fields = ["`{$map['mob']}`","`{$map['item']}`"]; $vals = [$mob,$item];
      if ($map['count']) { $fields[]="`{$map['count']}`"; $vals[]=$count; }
      if ($map['chance']) { $fields[]="`{$map['chance']}`"; $vals[]=$chance; }
      $ph = implode(',', array_fill(0, count($vals), '?'));
      $db->query('INSERT INTO '.$table.' ('.implode(',',$fields).') VALUES ('.$ph.')', $vals);
      $this->SetReload($db, 'drop');
      return ['ok'=>true,'msg'=>'Drop eklendi ('.$table.')'];
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  public function DeleteDrop(int $mob, int $item, $db, ?string $prefer = null): array
  {
    $table = $this->ResolveDropTable($db, $prefer);
    if (!$table) return ['ok'=>false,'msg'=>'Drop tablosu yok'];
    $map = $this->DropColumns($table, $db);
    try {
      $db->query("DELETE FROM $table WHERE `{$map['mob']}`=? AND `{$map['item']}`=?", [$mob,$item]);
      $this->SetReload($db, 'drop');
      return ['ok'=>true,'msg'=>'Drop silindi'];
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  /* -------------------- PROTO -------------------- */

  public function ItemEditableCols(): array
  {
    return [
      'locale_name','type','subtype','weight','size','gold','shop_buy_price','shop_sell_price',
      'magic_pct','limittype0','limitvalue0','limittype1','limitvalue1',
      'addon_type0','addon_value0','addon_type1','addon_value1',
      'value0','value1','value2','value3','value4','value5',
      'specular','socket_pct','addon_type2','addon_value2',
    ];
  }

  public function MobEditableCols(): array
  {
    return [
      'locale_name','rank','type','battle_type','level','size',
      'gold_min','gold_max','exp','maxhp','maxsp',
      'regen_cycle','regen_percent','def','attack_speed','move_speed',
      'aggressivelevel','ai_flag','race_flag','immune_flag',
      'sx','sy','sz','dam_multiply','att_grade','def_grade',
    ];
  }

  public function SearchProto(string $kind, string $q, $db, int $limit = 40): array
  {
    $table = $this->ProtoTable($kind, $db);
    $limit = max(1, min(80, $limit));
    $q = trim($q);
    $select = $kind === 'mob'
      ? 'vnum, locale_name, level, rank, exp, maxhp'
      : 'vnum, locale_name, type, subtype, gold';
    $ql = $this->ToDbStr($q);
    try {
      if ($q === '') {
        return $db->query("SELECT $select FROM $table ORDER BY vnum ASC LIMIT $limit")->getResult();
      }
      if (ctype_digit($q)) {
        return $db->query(
          "SELECT $select FROM $table WHERE vnum=? OR locale_name LIKE ? OR locale_name LIKE ? ORDER BY vnum ASC LIMIT $limit",
          [(int)$q, '%'.$q.'%', '%'.$ql.'%']
        )->getResult();
      }
      // UTF-8 ve latin5 varyantlari + CONVERT
      $rows = $db->query(
        "SELECT $select FROM $table
         WHERE locale_name LIKE ?
            OR locale_name LIKE ?
            OR CONVERT(locale_name USING utf8) LIKE ?
            OR CONVERT(locale_name USING latin5) LIKE ?
         ORDER BY vnum ASC LIMIT $limit",
        ['%'.$q.'%', '%'.$ql.'%', '%'.$q.'%', '%'.$ql.'%']
      )->getResult();
      if ($rows) return $rows;
      // son care: HEX icerme yok, basit LIKE
      return $db->query(
        "SELECT $select FROM $table WHERE locale_name LIKE ? ORDER BY vnum ASC LIMIT $limit",
        ['%'.$ql.'%']
      )->getResult();
    } catch (\Throwable $e) {
      try {
        return $db->query(
          "SELECT $select FROM $table WHERE locale_name LIKE ? OR vnum=? LIMIT $limit",
          ['%'.$ql.'%', (int)$q]
        )->getResult();
      } catch (\Throwable $e2) { return []; }
    }
  }

  public function GetProto(string $kind, int $vnum, $db): ?array
  {
    $table = $this->ProtoTable($kind, $db);
    try {
      $row = $db->query("SELECT * FROM $table WHERE vnum=? LIMIT 1", [$vnum])->getRowArray();
      return $row ?: null;
    } catch (\Throwable $e) { return null; }
  }

  public function UpdateProto(string $kind, int $vnum, array $fields, $db): array
  {
    $table = $this->ProtoTable($kind, $db);
    $allow = $kind === 'mob' ? $this->MobEditableCols() : $this->ItemEditableCols();
    $cols = $this->TableColumns($table, $db);
    $sets=[]; $vals=[];
    foreach ($fields as $k=>$v) {
      $lk = strtolower((string)$k);
      if (!in_array($lk, $allow, true)) continue;
      if (!isset($cols[$lk])) continue;
      $real = $cols[$lk];
      if ($lk === 'locale_name') $v = $this->ToDbStr((string)$v);
      $sets[] = "`$real`=?"; $vals[] = $v;
    }
    if (!$sets) return ['ok'=>false,'msg'=>'Duzenlenebilir alan yok'];
    $vals[] = $vnum;
    try {
      $db->query("UPDATE $table SET ".implode(',', $sets)." WHERE vnum=?", $vals);
      $this->SetReload($db, 'proto');
      return ['ok'=>true,'msg'=>'Proto guncellendi'];
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  /* -------------------- DUYURU -------------------- */

  public function NormalizeDuyuruTip(string $tip): string
  {
    $raw = strtolower(trim($tip));
    return in_array($raw, ['big', 'b', 'bignotice', 'big_notice'], true) ? 'big' : 'notice';
  }

  public function NormalizeDuyuruKanal(string $kanal): string
  {
    $raw = strtolower(trim($kanal));
    return in_array($raw, ['all', 'ch1', 'ch2', 'ch3', 'ch4'], true) ? $raw : 'all';
  }

  public function GetDuyuruAyar($db): object
  {
    $this->EnsureTables($db);
    try {
      $row = $db->query('SELECT * FROM panel_duyuru_ayar WHERE id=1 LIMIT 1')->getRow();
      if ($row) return $row;
    } catch (\Throwable $e) {}
    return (object)[
      'id' => 1,
      'oto_aktif' => 1,
      'last_tick_at' => null,
      'last_tick_source' => '',
      'updated_by' => '',
      'updated_at' => null,
    ];
  }

  public function SetDuyuruOtoAktif(bool $on, string $admin, $db): array
  {
    $this->EnsureTables($db);
    try {
      $db->query(
        'INSERT INTO panel_duyuru_ayar (id, oto_aktif, updated_by) VALUES (1,?,?)
         ON DUPLICATE KEY UPDATE oto_aktif=VALUES(oto_aktif), updated_by=VALUES(updated_by)',
        [$on ? 1 : 0, $admin]
      );
      $this->SetReload($db, 'duyuru');
      return ['ok' => true, 'oto_aktif' => $on ? 1 : 0, 'msg' => $on ? 'Oto-Duyuru motoru aktif edildi' : 'Oto-Duyuru motoru duraklatıldı'];
    } catch (\Throwable $e) {
      return ['ok' => false, 'msg' => $e->getMessage()];
    }
  }

  public function TouchDuyuruTick(string $source, $db): void
  {
    $this->EnsureTables($db);
    try {
      $db->query(
        'INSERT INTO panel_duyuru_ayar (id, oto_aktif, last_tick_at, last_tick_source) VALUES (1,1,NOW(),?)
         ON DUPLICATE KEY UPDATE last_tick_at=NOW(), last_tick_source=VALUES(last_tick_source)',
        [substr($source, 0, 32)]
      );
    } catch (\Throwable $e) {}
  }

  public function ListDuyuru($db): array
  {
    $this->EnsureTables($db);
    try { return $db->table('panel_duyuru')->orderBy('id','DESC')->get()->getResult(); }
    catch (\Throwable $e) { return []; }
  }

  public function GetDuyuru(int $id, $db): ?object
  {
    $this->EnsureTables($db);
    try { return $db->table('panel_duyuru')->where('id', $id)->get()->getRow() ?: null; }
    catch (\Throwable $e) { return null; }
  }

  public function AddDuyuru(
    string $mesaj,
    int $tekrar,
    string $admin,
    $db,
    string $tip = 'notice',
    string $kanal = 'all',
    string $baslik = '',
    bool $aktif = true,
    bool $markSent = true
  ): array {
    $mesaj = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $mesaj));
    if ($mesaj === '') return ['ok'=>false,'msg'=>'Mesaj boş olamaz'];
    if (mb_strlen($mesaj) > 250) $mesaj = mb_substr($mesaj, 0, 250);
    $baslik = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $baslik));
    if (mb_strlen($baslik) > 80) $baslik = mb_substr($baslik, 0, 80);

    $tip = $this->NormalizeDuyuruTip($tip);
    $kanal = $this->NormalizeDuyuruKanal($kanal);
    $this->EnsureTables($db);

    $dbMesaj = $this->ToDbStr($mesaj);
    $dbBaslik = $this->ToDbStr($baslik);
    $tekrar = max(0, $tekrar);
    $aktifInt = $aktif ? 1 : 0;
    $newId = 0;

    try {
      if ($markSent) {
        $db->query(
          'INSERT INTO panel_duyuru (baslik, mesaj, tip, kanal, tekrar_sn, aktif, send_count, last_sent_at, last_status, admin)
           VALUES (?,?,?,?,?,?,0,NOW(),?,?)',
          [$dbBaslik, $dbMesaj, $tip, $kanal, $tekrar, $aktifInt, 'pending', $admin]
        );
      } else {
        $db->query(
          'INSERT INTO panel_duyuru (baslik, mesaj, tip, kanal, tekrar_sn, aktif, send_count, last_sent_at, last_status, admin)
           VALUES (?,?,?,?,?,?,0,NULL,?,?)',
          [$dbBaslik, $dbMesaj, $tip, $kanal, $tekrar, $aktifInt, 'ready', $admin]
        );
      }
      $newId = (int)$db->insertID();
    } catch (\Throwable $e) {
      try {
        $db->query(
          'INSERT INTO panel_duyuru (mesaj, tip, tekrar_sn, aktif, admin) VALUES (?,?,?,?,?)',
          [$dbMesaj, $tip, $tekrar, $aktifInt, $admin]
        );
        $newId = (int)$db->insertID();
      } catch (\Throwable $e2) {
        return ['ok'=>false,'msg'=>$e2->getMessage()];
      }
    }
    $this->SetReload($db, 'duyuru');
    return ['ok'=>true,'id'=>$newId,'msg'=>'Duyuru kaydedildi','tip'=>$tip,'kanal'=>$kanal,'tekrar_sn'=>$tekrar];
  }

  public function UpdateDuyuru(int $id, array $data, string $admin, $db): array
  {
    $this->EnsureTables($db);
    if ($id <= 0) return ['ok'=>false,'msg'=>'Geçersiz duyuru ID'];
    $row = $this->GetDuyuru($id, $db);
    if (!$row) return ['ok'=>false,'msg'=>'Duyuru bulunamadı'];

    $mesaj = isset($data['mesaj']) ? trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$data['mesaj'])) : $this->LocName($row->mesaj ?? '');
    if ($mesaj === '') return ['ok'=>false,'msg'=>'Mesaj boş olamaz'];
    if (mb_strlen($mesaj) > 250) $mesaj = mb_substr($mesaj, 0, 250);

    $baslik = array_key_exists('baslik', $data)
      ? trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$data['baslik']))
      : $this->LocName($row->baslik ?? '');
    if (mb_strlen($baslik) > 80) $baslik = mb_substr($baslik, 0, 80);

    $tip = isset($data['tip']) ? $this->NormalizeDuyuruTip((string)$data['tip']) : $this->NormalizeDuyuruTip((string)($row->tip ?? 'notice'));
    $kanal = isset($data['kanal']) ? $this->NormalizeDuyuruKanal((string)$data['kanal']) : $this->NormalizeDuyuruKanal((string)($row->kanal ?? 'all'));
    $tekrar = isset($data['tekrar_sn']) ? max(0, (int)$data['tekrar_sn']) : (int)($row->tekrar_sn ?? 0);
    $aktif = array_key_exists('aktif', $data) ? ((int)$data['aktif'] === 1 ? 1 : 0) : (int)($row->aktif ?? 1);

    try {
      $db->query(
        'UPDATE panel_duyuru SET baslik=?, mesaj=?, tip=?, kanal=?, tekrar_sn=?, aktif=?, admin=? WHERE id=?',
        [$this->ToDbStr($baslik), $this->ToDbStr($mesaj), $tip, $kanal, $tekrar, $aktif, $admin, $id]
      );
      $this->SetReload($db, 'duyuru');
      return ['ok'=>true,'id'=>$id,'msg'=>'Şablon güncellendi','tip'=>$tip,'kanal'=>$kanal,'tekrar_sn'=>$tekrar,'aktif'=>$aktif];
    } catch (\Throwable $e) {
      return ['ok'=>false,'msg'=>$e->getMessage()];
    }
  }

  public function SetDuyuruSchedule(int $id, int $tekrarSn, bool $aktif, $db): array
  {
    $this->EnsureTables($db);
    if ($id <= 0) return ['ok'=>false,'msg'=>'Geçersiz ID'];
    $tekrarSn = max(0, $tekrarSn);
    try {
      $db->query('UPDATE panel_duyuru SET tekrar_sn=?, aktif=? WHERE id=?', [$tekrarSn, $aktif ? 1 : 0, $id]);
      $this->SetReload($db, 'duyuru');
      return ['ok'=>true,'msg'=>'Zamanlama güncellendi','tekrar_sn'=>$tekrarSn,'aktif'=>$aktif?1:0];
    } catch (\Throwable $e) {
      return ['ok'=>false,'msg'=>$e->getMessage()];
    }
  }

  public function TouchDuyuruSent(int $id, $db): void
  {
    try { $db->query('UPDATE panel_duyuru SET last_sent_at=NOW() WHERE id=?', [$id]); }
    catch (\Throwable $e) {}
  }

  public function RecordDuyuruSent(int $id, bool $ok, string $detail, $db, bool $isAuto = false): void
  {
    if ($id <= 0) return;
    $this->EnsureTables($db);
    $status = $ok ? ($isAuto ? 'auto_ok' : 'ok') : 'error';
    $detail = mb_substr(trim($detail), 0, 180);
    $dbDetail = $this->ToDbStr($detail);
    try {
      if ($ok) {
        $db->query(
          'UPDATE panel_duyuru SET last_sent_at=NOW(), send_count=COALESCE(send_count,0)+1, last_status=?, last_result=? WHERE id=?',
          [$status, $dbDetail, $id]
        );
      } else {
        $db->query(
          'UPDATE panel_duyuru SET last_status=?, last_result=? WHERE id=?',
          [$status, $dbDetail, $id]
        );
      }
    } catch (\Throwable $e) {
      if ($ok) $this->TouchDuyuruSent($id, $db);
    }
  }

  public function AddDuyuruLog(
    int $duyuruId,
    string $tip,
    string $kanal,
    string $mesaj,
    string $kaynak,
    bool $ok,
    string $detay,
    string $admin,
    $db
  ): void {
    $this->EnsureTables($db);
    $tip = $this->NormalizeDuyuruTip($tip);
    $kanal = $this->NormalizeDuyuruKanal($kanal);
    $mesaj = mb_substr(trim($mesaj), 0, 250);
    $detay = mb_substr(trim($detay), 0, 200);
    $kaynak = substr(trim($kaynak) ?: 'manuel', 0, 24);
    try {
      $db->query(
        'INSERT INTO panel_duyuru_log (duyuru_id, tip, kanal, mesaj, kaynak, durum, detay, admin) VALUES (?,?,?,?,?,?,?,?)',
        [$duyuruId, $tip, $kanal, $this->ToDbStr($mesaj), $kaynak, $ok ? 'ok' : 'error', $this->ToDbStr($detay), substr($admin, 0, 64)]
      );
      // Tabloyu makul boyutta tut (son 300 kayit)
      $cnt = (int)($db->query('SELECT COUNT(*) AS c FROM panel_duyuru_log')->getRow()->c ?? 0);
      if ($cnt > 350) {
        $cut = $db->query('SELECT id FROM panel_duyuru_log ORDER BY id DESC LIMIT 1 OFFSET 300')->getRow();
        if ($cut && !empty($cut->id)) {
          $db->query('DELETE FROM panel_duyuru_log WHERE id < ?', [(int)$cut->id]);
        }
      }
    } catch (\Throwable $e) {}
  }

  public function ListDuyuruLogs($db, int $limit = 60): array
  {
    $this->EnsureTables($db);
    $limit = max(1, min(200, $limit));
    try {
      return $db->query("SELECT * FROM panel_duyuru_log ORDER BY id DESC LIMIT $limit")->getResult();
    } catch (\Throwable $e) {
      return [];
    }
  }

  /** Tekrarlanacak aktif duyurular (FreeBSD loop / cron / panel poll) */
  public function DueDuyurular($db): array
  {
    $this->EnsureTables($db);
    $ayar = $this->GetDuyuruAyar($db);
    if ((int)($ayar->oto_aktif ?? 1) !== 1) return [];
    try {
      return $db->query(
        "SELECT id, baslik, mesaj, tip, kanal, tekrar_sn, last_sent_at FROM panel_duyuru
         WHERE aktif=1 AND tekrar_sn > 0
           AND (last_sent_at IS NULL OR TIMESTAMPDIFF(SECOND, last_sent_at, NOW()) >= tekrar_sn)
         ORDER BY COALESCE(last_sent_at, '1970-01-01 00:00:00') ASC, id ASC LIMIT 20"
      )->getResult();
    } catch (\Throwable $e) { return []; }
  }

  public function DelDuyuru(int $id, $db): array
  {
    try { $db->table('panel_duyuru')->where('id',$id)->delete(); $this->SetReload($db,'duyuru'); return ['ok'=>true,'msg'=>'Şablon silindi']; }
    catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  public function ToggleDuyuru(int $id, bool $on, $db): array
  {
    try {
      $db->query('UPDATE panel_duyuru SET aktif=? WHERE id=?', [$on?1:0, $id]);
      $this->SetReload($db,'duyuru');
      return ['ok'=>true,'aktif'=>$on?1:0,'msg'=>$on?'Oto-Duyuru aktif edildi':'Oto-Duyuru durduruldu'];
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
  }

  /* -------------------- BAKIM -------------------- */

  public function GetBakim($db): object
  {
    $this->EnsureTables($db);
    try {
      $r = $db->query('SELECT * FROM panel_bakim WHERE id=1 LIMIT 1')->getRow();
      if ($r) return $r;
    } catch (\Throwable $e) {}
    return (object)['id'=>1,'aktif'=>0,'mesaj'=>'Sunucu bakimda','admin'=>'','updated_at'=>null];
  }

  public function SetBakim(bool $on, string $mesaj, string $admin, $db): array
  {
    $this->EnsureTables($db);
    if ($mesaj === '') $mesaj = 'Sunucu bakimda';
    $dbMesaj = $this->ToDbStr($mesaj);
    try {
      $db->query(
        'INSERT INTO panel_bakim (id, aktif, mesaj, admin) VALUES (1,?,?,?)
         ON DUPLICATE KEY UPDATE aktif=VALUES(aktif), mesaj=VALUES(mesaj), admin=VALUES(admin)',
        [$on?1:0, $dbMesaj, $admin]
      );
    } catch (\Throwable $e) { return ['ok'=>false,'msg'=>$e->getMessage()]; }
    $this->SetReload($db, 'bakim');
    return ['ok'=>true,'msg'=>$on ? 'Bakim modu ACILDI' : 'Bakim modu KAPANDI'];
  }
}
