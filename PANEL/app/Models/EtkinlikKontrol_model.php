<?php
namespace App\Models;

/**
 * Etkinlik HUD aktif/pasif (Cark / Firsat / Battle Pass).
 * panel_reload_flag uzerinde tutulur; apply_events=1 -> game PulseUpdate SetEventFlag.
 */
class EtkinlikKontrol_model
{
  /** @return list<array{key:string,col:string,label:string,flag:string,cmd:string,route:string,live_now:bool,note:string}> */
  public function Events()
  {
    return [
      [
        'key' => 'whell_event',
        'col' => 'ev_whell',
        'label' => 'Cark (Wheel of Destiny)',
        'short' => 'Cark',
        'flag' => 'whell_event',
        'cmd' => 'whellstatus',
        'route' => 'EtkinlikKontrol/Cark',
        'live_now' => true,
        'note' => '',
      ],
      [
        'key' => 'enable_opportunity',
        'col' => 'ev_opportunity',
        'label' => 'Firsati Yakala',
        'short' => 'Firsati Yakala',
        'flag' => 'enable_opportunity',
        'cmd' => 'OpportunityButton',
        'route' => 'EtkinlikKontrol/Firsat',
        'live_now' => true,
        'note' => '',
      ],
      [
        'key' => 'enable_battlepass',
        'col' => 'ev_battlepass',
        'label' => 'Battle Pass',
        'short' => 'Battle Pass',
        'flag' => 'enable_battlepass',
        'cmd' => 'BattlePassButton',
        'route' => 'EtkinlikKontrol/BattlePass',
        'live_now' => true,
        'note' => '',
      ],
    ];
  }

  public function EventByCol(string $col)
  {
    foreach ($this->Events() as $ev) {
      if ($ev['col'] === $col) return $ev;
    }
    return null;
  }

  public function EnsureSchema($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_reload_flag (
      id TINYINT NOT NULL PRIMARY KEY,
      reload_drop TINYINT NOT NULL DEFAULT 0,
      reload_shop TINYINT NOT NULL DEFAULT 0,
      reload_proto TINYINT NOT NULL DEFAULT 0
    )");
    $db->query("INSERT INTO panel_reload_flag (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
    foreach (['ev_whell', 'ev_opportunity', 'ev_battlepass'] as $col) {
      $c = $db->query("SHOW COLUMNS FROM panel_reload_flag LIKE ".$db->escape($col))->getResult();
      if (!$c) {
        $db->query("ALTER TABLE panel_reload_flag ADD COLUMN `$col` TINYINT(1) NOT NULL DEFAULT 0");
      }
    }
    // apply_events / reload_opportunity / reload_battlepass = generation (unix time); must be INT
    foreach (['apply_events', 'reload_opportunity', 'reload_battlepass'] as $col) {
      $c = $db->query("SHOW COLUMNS FROM panel_reload_flag LIKE ".$db->escape($col))->getResult();
      if (!$c) {
        $db->query("ALTER TABLE panel_reload_flag ADD COLUMN `$col` INT NOT NULL DEFAULT 0");
      } else {
        try {
          $db->query("ALTER TABLE panel_reload_flag MODIFY COLUMN `$col` INT NOT NULL DEFAULT 0");
        } catch (\Throwable $e) {
        }
      }
    }
    $jc = $db->query("SHOW COLUMNS FROM panel_reload_flag LIKE 'battlepass_json'")->getResult();
    if (!$jc) {
      $db->query("ALTER TABLE panel_reload_flag ADD COLUMN battlepass_json MEDIUMTEXT NULL");
    }
  }

  public function FlagReloadBattlepass($db): int
  {
    $this->EnsureSchema($db);
    $gen = time();
    if ($gen < 1) {
      $gen = 1;
    }
    $db->query("UPDATE panel_reload_flag SET reload_battlepass={$gen} WHERE id=1");
    return $gen;
  }

  /** DB flag: tum core'lar ~2sn icinde COpportunity::Initialize (pulse patch). */
  public function FlagReloadOpportunity($db): int
  {
    $this->EnsureSchema($db);
    $gen = time();
    if ($gen < 1) {
      $gen = 1;
    }
    $db->query("UPDATE panel_reload_flag SET reload_opportunity={$gen} WHERE id=1");
    return $gen;
  }

  public function Read($db)
  {
    $this->EnsureSchema($db);
    $row = $db->query("SELECT ev_whell, ev_opportunity, ev_battlepass, apply_events FROM panel_reload_flag WHERE id=1")->getRowArray();
    if (!$row) {
      return ['ev_whell' => 0, 'ev_opportunity' => 0, 'ev_battlepass' => 0, 'apply_events' => 0];
    }
    return [
      'ev_whell' => (int)($row['ev_whell'] ?? 0),
      'ev_opportunity' => (int)($row['ev_opportunity'] ?? 0),
      'ev_battlepass' => (int)($row['ev_battlepass'] ?? 0),
      'apply_events' => (int)($row['apply_events'] ?? 0),
    ];
  }

  /** @param array<string,int> $vals */
  public function Apply($db, array $vals)
  {
    $this->EnsureSchema($db);
    $state = $this->Read($db);
    $w = array_key_exists('ev_whell', $vals) ? (!empty($vals['ev_whell']) ? 1 : 0) : $state['ev_whell'];
    $o = array_key_exists('ev_opportunity', $vals) ? (!empty($vals['ev_opportunity']) ? 1 : 0) : $state['ev_opportunity'];
    $b = array_key_exists('ev_battlepass', $vals) ? (!empty($vals['ev_battlepass']) ? 1 : 0) : $state['ev_battlepass'];
    // apply_events = generation (unix time). Tum core'lar ayni gen'i gorur;
    // game pulse bayragi sifirlamaz (multi-core race olmaz).
    $gen = time();
    if ($gen < 1) {
      $gen = 1;
    }
    $db->query(
      "UPDATE panel_reload_flag SET ev_whell={$w}, ev_opportunity={$o}, ev_battlepass={$b}, apply_events={$gen} WHERE id=1"
    );
    $this->TryWriteQuestFlags($db, [
      'whell_event' => $w,
      'enable_opportunity' => $o,
      'enable_battlepass' => $b,
    ]);
    $sent = $this->TrySendEventAdmin($w, $o, $b);
    $msg = $sent
      ? 'Kaydedildi. Admin EVENT gonderildi (anlik).'
      : 'Kaydedildi. apply_events=' . $gen . ' (tum core\'lar ~2sn icinde uygular).';
    return [
      'ok' => true,
      'msg' => $msg,
      'vals' => ['ev_whell' => $w, 'ev_opportunity' => $o, 'ev_battlepass' => $b, 'apply_events' => $gen],
      'admin_sent' => $sent,
    ];
  }

  /** Best-effort: P2P/admin EVENT flag value (SendServer). */
  private function TrySendEventAdmin(int $w, int $o, int $b): bool
  {
    if (!function_exists('SendServer')) {
      return false;
    }
    if (!defined('p2pStatus') || (int)p2pStatus !== 1) {
      return false;
    }
    if (!defined('p2pPorts') || !is_array(p2pPorts) || !p2pPorts) {
      return false;
    }
    $cmds = [
      'whell_event ' . $w,
      'enable_opportunity ' . $o,
      'enable_battlepass ' . $b,
    ];
    $ok = false;
    foreach (p2pPorts as $port) {
      foreach ($cmds as $cmd) {
        try {
          @SendServer($cmd, 'EVENT', $port);
          $ok = true;
        } catch (\Throwable $e) {
        }
      }
    }
    return $ok;
  }

  // ---- Firsati Yakala icerik (player.opportunity) ----

  public function OppEnsure($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS opportunity (
      id INT NOT NULL PRIMARY KEY,
      price INT NOT NULL DEFAULT 0,
      price2 INT NOT NULL DEFAULT 0,
      vnum1 INT NOT NULL DEFAULT 0,
      count1 INT NOT NULL DEFAULT 0,
      vnum2 INT NOT NULL DEFAULT 0,
      count2 INT NOT NULL DEFAULT 0,
      vnum3 INT NOT NULL DEFAULT 0,
      count3 INT NOT NULL DEFAULT 0,
      start_time DATETIME NOT NULL,
      end_time DATETIME NOT NULL
    )");
    foreach ([
      'enabled' => "TINYINT(1) NOT NULL DEFAULT 1",
      'duration_mode' => "VARCHAR(8) NOT NULL DEFAULT 'hour'",
      'duration_value' => "INT NOT NULL DEFAULT 6",
    ] as $col => $def) {
      $c = $db->query("SHOW COLUMNS FROM opportunity LIKE ".$db->escape($col))->getResult();
      if (!$c) {
        $db->query("ALTER TABLE opportunity ADD COLUMN `$col` $def");
      }
    }
  }

  public function OppList($db)
  {
    $this->OppEnsure($db);
    $rows = $db->query(
      "SELECT id, price, price2, vnum1, count1, vnum2, count2, vnum3, count3,
              DATE_FORMAT(start_time,'%Y-%m-%d %H:%i:%s') AS start_time,
              DATE_FORMAT(end_time,'%Y-%m-%d %H:%i:%s') AS end_time,
              IFNULL(enabled,1) AS enabled,
              IFNULL(duration_mode,'hour') AS duration_mode,
              IFNULL(duration_value,6) AS duration_value,
              TIMESTAMPDIFF(HOUR, start_time, end_time) AS duration_hours,
              (IFNULL(enabled,1)=1 AND start_time <= NOW() AND end_time >= NOW()) AS is_active,
              (IFNULL(enabled,1)=1 AND start_time > NOW()) AS is_pending,
              (IFNULL(enabled,1)=0 OR end_time < NOW()) AS is_off
       FROM opportunity ORDER BY id ASC"
    )->getResultArray();
    foreach ($rows as &$r) {
      $mode = strtolower((string)($r['duration_mode'] ?? 'hour'));
      $val = (int)($r['duration_value'] ?? 0);
      if ($mode !== 'day') {
        $mode = 'hour';
      }
      if ($val < 1) {
        // eski kayitlar: timestamp'ten tahmin
        $h = (int)($r['duration_hours'] ?? 0);
        if ($h >= 24 && $h % 24 === 0) {
          $mode = 'day';
          $val = max(1, min(30, (int)($h / 24)));
        } else {
          $mode = 'hour';
          $val = max(1, min(24, $h > 0 ? $h : 6));
        }
      }
      if ($mode === 'day') {
        $val = max(1, min(30, $val));
      } else {
        $val = max(1, min(24, $val));
      }
      $r['duration_mode'] = $mode;
      $r['duration_value'] = $val;
      $r['duration_label'] = $mode === 'day' ? ($val . ' gun') : ($val . ' saat');
      $r['enabled'] = !empty($r['enabled']) ? 1 : 0;
      for ($i = 1; $i <= 3; $i++) {
        $v = (int)($r['vnum'.$i] ?? 0);
        $r['name'.$i] = $v > 0 ? $this->ItemName($v, $db) : '';
        $r['icon'.$i] = $v > 0 ? $this->ItemIconUrl($v) : '';
      }
    }
    unset($r);
    return $rows ?: [];
  }

  public function OppNextId($db)
  {
    $this->OppEnsure($db);
    $row = $db->query("SELECT IFNULL(MAX(id),0)+1 AS n FROM opportunity")->getRowArray();
    return (int)($row['n'] ?? 1);
  }

  /** @param array<string,mixed> $in */
  public function OppSave($db, array $in)
  {
    $this->OppEnsure($db);
    $id = (int)($in['id'] ?? 0);
    $isNew = !empty($in['is_new']);
    if ($id < 1) {
      return ['ok' => false, 'msg' => 'Gecersiz id'];
    }
    $price = (int)($in['price'] ?? 0);
    $price2 = (int)($in['price2'] ?? 0);
    $vnum1 = (int)($in['vnum1'] ?? 0);
    $count1 = (int)($in['count1'] ?? 0);
    $vnum2 = (int)($in['vnum2'] ?? 0);
    $count2 = (int)($in['count2'] ?? 0);
    $vnum3 = (int)($in['vnum3'] ?? 0);
    $count3 = (int)($in['count3'] ?? 0);
    // Sure: mode=hour (1-24) veya mode=day (1-30). Baslangic = MySQL NOW()
    $mode = strtolower(trim((string)($in['duration_mode'] ?? 'hour')));
    $val = (int)($in['duration_value'] ?? 0);
    $enabled = !empty($in['enabled']) ? 1 : 0;
    if ($mode !== 'hour' && $mode !== 'day') {
      return ['ok' => false, 'msg' => 'Sure tipi: hour veya day'];
    }
    if ($mode === 'hour') {
      if ($val < 1 || $val > 24) {
        return ['ok' => false, 'msg' => 'Saat suresi 1-24 olmali'];
      }
      $intervalSql = "INTERVAL {$val} HOUR";
      $label = "{$val} saat";
    } else {
      if ($val < 1 || $val > 30) {
        return ['ok' => false, 'msg' => 'Gun suresi 1-30 olmali'];
      }
      $intervalSql = "INTERVAL {$val} DAY";
      $label = "{$val} gun";
    }
    $modeEsc = $db->escape($mode);
    if ($enabled) {
      $startSql = 'NOW()';
      $endSql = "DATE_ADD(NOW(), {$intervalSql})";
    } else {
      $startSql = 'NOW()';
      $endSql = 'DATE_SUB(NOW(), INTERVAL 1 SECOND)';
    }

    $exists = $db->query("SELECT id FROM opportunity WHERE id=".(int)$id." LIMIT 1")->getRowArray();
    if ($isNew && $exists) {
      return ['ok' => false, 'msg' => "id={$id} zaten var"];
    }
    if (!$isNew && !$exists) {
      return ['ok' => false, 'msg' => "id={$id} yok"];
    }

    if ($exists) {
      $db->query(
        "UPDATE opportunity SET price={$price}, price2={$price2},
         vnum1={$vnum1}, count1={$count1}, vnum2={$vnum2}, count2={$count2},
         vnum3={$vnum3}, count3={$count3}, start_time={$startSql}, end_time={$endSql},
         enabled={$enabled}, duration_mode={$modeEsc}, duration_value={$val}
         WHERE id={$id}"
      );
      $msg = "Guncellendi id={$id} ({$label}, ".($enabled?'AKTIF':'PASIF').")";
    } else {
      $db->query(
        "INSERT INTO opportunity (id, price, price2, vnum1, count1, vnum2, count2, vnum3, count3, start_time, end_time, enabled, duration_mode, duration_value)
         VALUES ({$id}, {$price}, {$price2}, {$vnum1}, {$count1}, {$vnum2}, {$count2}, {$vnum3}, {$count3}, {$startSql}, {$endSql}, {$enabled}, {$modeEsc}, {$val})"
      );
      $msg = "Eklendi id={$id} ({$label}, ".($enabled?'AKTIF':'PASIF').")";
    }
    $msg .= '. Panelde kayitli — oyuna almak icin Sunucuya Gonder.';
    return ['ok' => true, 'msg' => $msg];
  }

  public function OppDelete($db, int $id)
  {
    $this->OppEnsure($db);
    if ($id < 1) {
      return ['ok' => false, 'msg' => 'Gecersiz id'];
    }
    $db->query("DELETE FROM opportunity WHERE id=".(int)$id);
    $msg = "Silindi id={$id}. Oyuna almak icin Sunucuya Gonder.";
    return ['ok' => true, 'msg' => $msg];
  }

  /** Satir aktif/pasif — oyun tarih penceresine yazar + reload. */
  public function OppSetEnabled($db, int $id, bool $on)
  {
    $this->OppEnsure($db);
    if ($id < 1) {
      return ['ok' => false, 'msg' => 'Gecersiz id'];
    }
    $row = $db->query(
      "SELECT id, IFNULL(duration_mode,'hour') AS duration_mode, IFNULL(duration_value,6) AS duration_value
       FROM opportunity WHERE id=".(int)$id." LIMIT 1"
    )->getRowArray();
    if (!$row) {
      return ['ok' => false, 'msg' => "id={$id} yok"];
    }
    $mode = strtolower((string)$row['duration_mode']) === 'day' ? 'day' : 'hour';
    $val = (int)$row['duration_value'];
    if ($mode === 'day') {
      $val = max(1, min(30, $val > 0 ? $val : 7));
      $intervalSql = "INTERVAL {$val} DAY";
    } else {
      $val = max(1, min(24, $val > 0 ? $val : 6));
      $intervalSql = "INTERVAL {$val} HOUR";
    }
    $en = $on ? 1 : 0;
    if ($on) {
      $db->query(
        "UPDATE opportunity SET enabled=1, start_time=NOW(), end_time=DATE_ADD(NOW(), {$intervalSql}),
         duration_mode=".$db->escape($mode).", duration_value={$val}
         WHERE id=".(int)$id
      );
      $msg = "id={$id} AKTIF ({$val} ".($mode==='day'?'gun':'saat').")";
    } else {
      $db->query(
        "UPDATE opportunity SET enabled=0, end_time=DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id=".(int)$id
      );
      $msg = "id={$id} PASIF";
    }
    $msg .= '. Oyuna almak icin Sunucuya Gonder.';
    return ['ok' => true, 'msg' => $msg, 'enabled' => $en];
  }

  /**
   * 1) DB reload_opportunity gen (pulse patch -> Initialize, P2P gerekmez)
   * 2) Best-effort admin @RELOAD o
   * @return array{ok:bool,msg:string,gen:int,p2p:bool,detail:string}
   */
  public function ReloadOpportunityNow($db): array
  {
    $gen = $this->FlagReloadOpportunity($db);
    $p2p = $this->TryReloadOpportunityP2P();
    $parts = ["DB flag reload_opportunity={$gen}"];
    if ($p2p['ok']) {
      $parts[] = 'P2P @RELOAD o OK (' . $p2p['detail'] . ')';
    } else {
      $parts[] = 'P2P yok/fail: ' . $p2p['detail'] . ' — pulse varsa ~2sn, yoksa GM /reload o';
    }
    return [
      'ok' => true,
      'msg' => implode('. ', $parts),
      'gen' => $gen,
      'p2p' => !empty($p2p['ok']),
      'detail' => $p2p['detail'],
    ];
  }

  /** @return array{ok:bool,detail:string} */
  public function TryReloadOpportunityP2P(): array
  {
    if (!function_exists('SendServer')) {
      return ['ok' => false, 'detail' => 'SendServer yok (Functions_helper)'];
    }
    if (!defined('p2pStatus') || (int)p2pStatus !== 1) {
      return ['ok' => false, 'detail' => 'p2pStatus kapali'];
    }
    if (!defined('p2pPorts') || !is_array(p2pPorts) || !p2pPorts) {
      return ['ok' => false, 'detail' => 'p2pPorts bos'];
    }
    $okPorts = [];
    $errs = [];
    foreach (p2pPorts as $port) {
      $port = (int)$port;
      // Silverius: SendServer($msg, $type, $port) -> "@RELOAD o"
      foreach ([['o', 'RELOAD'], ['O', 'RELOAD']] as $pair) {
        try {
          $ret = SendServer($pair[0], $pair[1], $port);
          if ($ret === false) {
            $errs[] = "port{$port}=false";
            continue;
          }
          $okPorts[] = $port;
          break;
        } catch (\Throwable $e) {
          $errs[] = "port{$port}:" . $e->getMessage();
        }
      }
    }
    if ($okPorts) {
      return ['ok' => true, 'detail' => 'ports ' . implode(',', array_unique($okPorts))];
    }
    return ['ok' => false, 'detail' => $errs ? implode('; ', $errs) : 'gonderilemedi'];
  }

  /** @deprecated use ReloadOpportunityNow */
  public function TryReloadOpportunity(): bool
  {
    $r = $this->TryReloadOpportunityP2P();
    return !empty($r['ok']);
  }

  // ---- Battle Pass: gorev/odul yonetimi artik BattlePass_model (config + oyuncu dosyalari) ----

  /** APPLY_* listesi (Baslangic ile ayni — length.h). */
  public function BpApplyTypes(): array
  {
    return [
      1 => 'Max HP',
      2 => 'Max SP',
      3 => 'Can (CON)',
      4 => 'Zeka (INT)',
      5 => 'Guc (STR)',
      6 => 'Ceviklik (DEX)',
      7 => 'Saldiri hizi',
      8 => 'Hareket hizi',
      9 => 'Buyu hizi',
      10 => 'HP yenileme',
      11 => 'SP yenileme',
      12 => 'Zehirleme sansi',
      13 => 'Sersemletme sansi',
      14 => 'Yavaslatma sansi',
      15 => 'Kritik sansi',
      16 => 'Delici vurus sansi',
      17 => 'Yari insanlara karsi hasar',
      18 => 'Hayvanlara karsi hasar',
      19 => 'Orc\'lara karsi hasar',
      20 => 'Mistiklere karsi hasar',
      21 => 'Olumsuzlere karsi hasar',
      22 => 'Seytanlara karsi hasar',
      23 => 'HP calma',
      24 => 'SP calma',
      25 => 'SP yakma sansi',
      26 => 'Hasar alininca SP yenileme',
      27 => 'Blok',
      28 => 'Kacinma (dodge)',
      29 => 'Kilic savunmasi',
      30 => 'Iki el savunmasi',
      31 => 'Hancer savunmasi',
      32 => 'Can savunmasi',
      33 => 'Yelpaze savunmasi',
      34 => 'Ok savunmasi',
      35 => 'Ates direnci',
      36 => 'Simsek direnci',
      37 => 'Buyu direnci',
      38 => 'Ruzgar direnci',
      39 => 'Yakin dovus yansitma',
      40 => 'Lanet yansitma',
      41 => 'Zehir azaltma',
      42 => 'Oldurunce SP yenileme',
      43 => 'EXP 2x sansi',
      44 => 'Yang 2x sansi',
      45 => 'Esya dusturme sansi',
      46 => 'Ikisir etkisi',
      47 => 'Oldurunce HP yenileme',
      48 => 'Sersemlemeye bagisiklik',
      49 => 'Yavaslamaya bagisiklik',
      50 => 'Dusmeye bagisiklik',
      52 => 'Ok menzili',
      53 => 'Saldiri degeri',
      54 => 'Savunma degeri',
      55 => 'Buyu saldiri degeri',
      56 => 'Buyu savunma degeri',
      57 => 'Lanet sansi',
      58 => 'Max dayaniklilik',
      59 => 'Savasciya karsi hasar',
      60 => 'Ninjaya karsi hasar',
      61 => 'Suraya karsi hasar',
      62 => 'Samana karsi hasar',
      63 => 'Canavarlara karsi hasar',
      64 => 'Saldiri bonusu (mall)',
      65 => 'Savunma bonusu (mall)',
      66 => 'EXP bonusu (mall)',
      67 => 'Esya bonusu (mall)',
      68 => 'Yang bonusu (mall)',
      69 => 'Max HP %',
      70 => 'Max SP %',
      71 => 'Beceri hasari',
      72 => 'Ortalama hasar (normal vurus)',
      73 => 'Beceri savunmasi',
      74 => 'Ortalama savunma (normal vurus)',
      76 => 'PC\'ye karsi hasar',
      77 => 'Boss\'a karsi hasar',
      78 => 'Element (ates)',
      79 => 'Element (buz)',
      80 => 'Element (elektrik)',
      81 => 'Element (ruzgar)',
      82 => 'Element (toprak)',
      83 => 'Element (karanlik)',
      84 => 'Element (isik)',
      85 => 'Resist (insan)',
      87 => 'Resist (ates)',
      90 => 'Resist (ruzgar)',
      91 => 'Resist (toprak)',
      92 => 'Resist (karanlik)',
      93 => 'Resist (isik)',
    ];
  }

  public function MobName(int $vnum, $db): string
  {
    if ($vnum <= 0) {
      return '';
    }
    try {
      $row = $db->table('mob_proto')->select('locale_name')->where('vnum', $vnum)->get()->getRow();
      return $row ? $this->LocName($row->locale_name ?? '') : '';
    } catch (\Throwable $e) {
      return '';
    }
  }

  public function SearchMobProto(string $q, $db, int $limit = 40): array
  {
    $q = trim($q);
    $limit = max(1, min(80, $limit));
    $sql = 'SELECT vnum, locale_name FROM mob_proto WHERE 1=1';
    $binds = [];
    if ($q !== '') {
      if (ctype_digit($q)) {
        $sql .= ' AND (vnum = ? OR locale_name COLLATE latin5_turkish_ci LIKE ?)';
        $binds[] = (int)$q;
        $binds[] = '%'.$q.'%';
      } else {
        $sql .= ' AND locale_name COLLATE latin5_turkish_ci LIKE ?';
        $binds[] = '%'.$q.'%';
      }
    }
    $sql .= ' ORDER BY vnum ASC LIMIT '.$limit;
    try {
      return $db->query($sql, $binds)->getResult();
    } catch (\Throwable $e) {
      try {
        $builder = $db->table('mob_proto')->select('vnum, locale_name');
        if ($q !== '') {
          if (ctype_digit($q)) {
            $builder->groupStart()->where('vnum', (int)$q)->orLike('locale_name', $q)->groupEnd();
          } else {
            $builder->like('locale_name', $q);
          }
        }
        return $builder->orderBy('vnum', 'ASC')->limit($limit)->get()->getResult();
      } catch (\Throwable $e2) {
        return [];
      }
    }
  }

  /** Best-effort: bazi core'lar event flag'i player.quest (dwPID=0) tutar. */
  private function TryWriteQuestFlags($db, array $flags)
  {
    foreach (['quest', 'player.quest'] as $table) {
      try {
        $db->query("SELECT 1 FROM {$table} LIMIT 1");
      } catch (\Throwable $e) {
        continue;
      }
      foreach ($flags as $name => $val) {
        $nameEsc = $db->escape($name);
        $val = (int)$val;
        try {
          $row = $db->query("SELECT lValue FROM {$table} WHERE dwPID=0 AND szName={$nameEsc} LIMIT 1")->getRowArray();
          if ($row) {
            $db->query("UPDATE {$table} SET lValue={$val} WHERE dwPID=0 AND szName={$nameEsc}");
          } else {
            $db->query("INSERT INTO {$table} (dwPID, szName, lValue) VALUES (0, {$nameEsc}, {$val})");
          }
        } catch (\Throwable $e) {
          // ignore schema farklari
        }
      }
      return;
    }
  }

  // ---- item_proto / icon (Baslangic / MobDrop ile ayni) ----

  public function LocName($raw): string
  {
    if ($raw === null || $raw === '') {
      return '';
    }
    $s = (string)$raw;
    $u = @mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9');
    return ($u !== false && $u !== '') ? $u : $s;
  }

  public function ItemName(int $vnum, $db): string
  {
    if ($vnum <= 0) {
      return '';
    }
    try {
      $row = $db->table('item_proto')->select('locale_name')->where('vnum', $vnum)->get()->getRow();
      return $row ? $this->LocName($row->locale_name ?? '') : '';
    } catch (\Throwable $e) {
      return '';
    }
  }

  /** Silverius item_icon (panel DB) -> assets/img/icon/{file} */
  public function ItemIcon(int $vnum)
  {
    if ($vnum <= 0) {
      return null;
    }
    try {
      if (function_exists('GetFileCache')) {
        $cached = GetFileCache('ItemIcon-'.$vnum);
        if ($cached) {
          return $cached;
        }
      }
      $pdb = \Config\Database::connect();
      $row = $pdb->table('item_icon')->where('vnum', $vnum)->get()->getRow();
      if (function_exists('CreateFileCache') && $row) {
        CreateFileCache('ItemIcon-'.$vnum, $row, 86400);
      }
      return $row;
    } catch (\Throwable $e) {
      return null;
    }
  }

  public function ItemIconUrl(int $vnum): string
  {
    if ($vnum <= 0) {
      return '';
    }
    $row = $this->ItemIcon($vnum);
    $icon = '';
    if ($row && !empty($row->icon) && $row->icon !== '-' && $row->icon !== '.png') {
      $icon = ltrim(str_replace('\\', '/', trim((string)$row->icon)), '/');
    }
    $candidates = [];
    if ($icon !== '') {
      $candidates[] = $icon;
      $base = basename($icon);
      if ($base !== '' && $base !== $icon) {
        $candidates[] = $base;
      }
    }
    $candidates[] = $vnum.'.png';
    $candidates[] = sprintf('%05d.png', $vnum);
    $candidates[] = sprintf('%05d_1.png', $vnum);

    $root = rtrim(defined('FCPATH') ? FCPATH : (ROOTPATH.'public'.DIRECTORY_SEPARATOR), '/\\').DIRECTORY_SEPARATOR;
    $iconRoot = $root.'assets'.DIRECTORY_SEPARATOR.'img'.DIRECTORY_SEPARATOR.'icon'.DIRECTORY_SEPARATOR;

    foreach (array_unique($candidates) as $c) {
      $c = str_replace(['../', '..\\'], '', $c);
      $full = $iconRoot.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $c);
      if (is_file($full)) {
        return base_url('assets/img/icon/'.str_replace('\\', '/', $c));
      }
    }
    if ($icon !== '') {
      return base_url('assets/img/icon/'.str_replace('\\', '/', $icon));
    }
    return '';
  }

  public function SearchItemProto(string $q, $db, int $limit = 40): array
  {
    $q = trim($q);
    $limit = max(1, min(80, $limit));
    $sql = 'SELECT vnum, locale_name FROM item_proto WHERE 1=1';
    $binds = [];
    if ($q !== '') {
      if (ctype_digit($q)) {
        $sql .= ' AND (vnum = ? OR locale_name COLLATE latin5_turkish_ci LIKE ?)';
        $binds[] = (int)$q;
        $binds[] = '%'.$q.'%';
      } else {
        $sql .= ' AND locale_name COLLATE latin5_turkish_ci LIKE ?';
        $binds[] = '%'.$q.'%';
      }
    }
    $sql .= ' ORDER BY vnum ASC LIMIT '.$limit;
    try {
      return $db->query($sql, $binds)->getResult();
    } catch (\Throwable $e) {
      try {
        $builder = $db->table('item_proto')->select('vnum, locale_name');
        if ($q !== '') {
          if (ctype_digit($q)) {
            $builder->groupStart()->where('vnum', (int)$q)->orLike('locale_name', $q)->groupEnd();
          } else {
            $builder->like('locale_name', $q);
          }
        }
        return $builder->orderBy('vnum', 'ASC')->limit($limit)->get()->getResult();
      } catch (\Throwable $e2) {
        return [];
      }
    }
  }
}
