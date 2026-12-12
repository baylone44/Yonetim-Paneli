<?php
namespace App\Models;

class Biyolog_model
{
  protected $biyologTable   = 'player.biolog_info';
  protected $settingsTable  = 'player.biolog_settings';
  protected $itemProtoTable = 'player.item_proto';

  const AFFECT_COLLECT = 515;
  const BIO_WAIT_BASE  = 10000;
  const BIO_ALL_DONE   = 112;
  const BIO_DURATION   = 1892160000; // 60 years

  /** Ortak tablolari hazirla (yoksa olustur) */
  public function EnsureTables($db = null)
  {
    if (!$db) {
      $db = \Config\Database::connect('metin2');
    }
    $db->query("CREATE TABLE IF NOT EXISTS player.biolog_info (
      id INT NOT NULL AUTO_INCREMENT,
      mission_order INT NOT NULL DEFAULT 1,
      title VARCHAR(80) NOT NULL DEFAULT '',
      level INT NOT NULL DEFAULT 30,
      item_vnum INT UNSIGNED NOT NULL DEFAULT 0,
      req_count INT NOT NULL DEFAULT 10,
      cool_time INT NOT NULL DEFAULT 0,
      chance INT NOT NULL DEFAULT 100,
      soul_vnum INT UNSIGNED NOT NULL DEFAULT 0,
      soul_drop_chance INT NOT NULL DEFAULT 0,
      reward_item_vnum INT UNSIGNED NOT NULL DEFAULT 0,
      is_selectable TINYINT(1) NOT NULL DEFAULT 0,
      aff_type INT NOT NULL DEFAULT 0,
      aff_value INT NOT NULL DEFAULT 0,
      aff_type2 INT NOT NULL DEFAULT 0,
      aff_value2 INT NOT NULL DEFAULT 0,
      aff_type3 INT NOT NULL DEFAULT 0,
      aff_value3 INT NOT NULL DEFAULT 0,
      aff_type4 INT NOT NULL DEFAULT 0,
      aff_value4 INT NOT NULL DEFAULT 0,
      aff_type5 INT NOT NULL DEFAULT 0,
      aff_value5 INT NOT NULL DEFAULT 0,
      active TINYINT(1) NOT NULL DEFAULT 1,
      PRIMARY KEY (id),
      UNIQUE KEY uq_mission_order (mission_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    $db->query("CREATE TABLE IF NOT EXISTS player.biolog_settings (
      id INT NOT NULL PRIMARY KEY,
      enabled TINYINT(1) NOT NULL DEFAULT 1,
      chance_item_vnum INT UNSIGNED NOT NULL DEFAULT 39023,
      chance_item_alt_vnum INT UNSIGNED NOT NULL DEFAULT 71035,
      chance_bonus_pct INT NOT NULL DEFAULT 100,
      time_reset_item_vnum INT UNSIGNED NOT NULL DEFAULT 96053,
      full_elixir_item_vnum INT UNSIGNED NOT NULL DEFAULT 96054,
      allow_instant_reset TINYINT(1) NOT NULL DEFAULT 1,
      vip_cooldown_reduce_sec INT NOT NULL DEFAULT 900,
      shop_npc INT NOT NULL DEFAULT 20084
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    $row = $db->table($this->settingsTable)->where('id', 1)->get()->getRow();
    if (!$row) {
      $db->table($this->settingsTable)->insert([
        'id' => 1,
        'enabled' => 1,
        'chance_item_vnum' => 39023,
        'chance_item_alt_vnum' => 71035,
        'chance_bonus_pct' => 100,
        'time_reset_item_vnum' => 96053,
        'full_elixir_item_vnum' => 96054,
        'allow_instant_reset' => 1,
        'vip_cooldown_reduce_sec' => 900,
        'shop_npc' => 20084,
      ]);
    }
    return true;
  }

  /** Sunucu common/length.h EApplyTypes ile %100 birebir Turkce bonus listesi */
  public function ApplyTypes(): array
  {
    return [
      0   => 'Yok',
      1   => 'Max HP',
      2   => 'Max SP',
      3   => 'Canlılık (CON)',
      4   => 'Zeka (INT)',
      5   => 'Güç (STR)',
      6   => 'Çeviklik (DEX)',
      7   => 'Saldırı Hızı (%)',
      8   => 'Hareket Hızı (%)',
      9   => 'Büyü Hızı (%)',
      10  => 'HP Üretimi (%)',
      11  => 'SP Üretimi (%)',
      12  => 'Zehirleme Şansı (%)',
      13  => 'Sersemletme Şansı (%)',
      14  => 'Yavaşlatma Şansı (%)',
      15  => 'Kritik Vuruş Şansı (%)',
      16  => 'Delici Vuruş Şansı (%)',
      17  => 'Yarı İnsanlara Karşı Güç (%)',
      18  => 'Hayvanlara Karşı Güç (%)',
      19  => 'Orklara Karşı Güç (%)',
      20  => 'Mistiklere Karşı Güç (%)',
      21  => 'Ölümsüzlere Karşı Güç (%)',
      22  => 'Şeytanlara Karşı Güç (%)',
      23  => 'HP Absorbe (%)',
      24  => 'SP Absorbe (%)',
      25  => 'SP Çalma Şansı (%)',
      26  => 'Hasar Alınca SP Yenileme (%)',
      27  => 'Yakın Dövüş Bloklama (%)',
      28  => 'Oklardan Korunma Şansı (%)',
      29  => 'Kılıç Savunması (%)',
      30  => 'Çiftel Savunması (%)',
      31  => 'Bıçak Savunması (%)',
      32  => 'Çan Savunması (%)',
      33  => 'Yelpaze Savunması (%)',
      34  => 'Ok Savunması (%)',
      35  => 'Ateş Dayanıklılığı (%)',
      36  => 'Şimşek Dayanıklılığı (%)',
      37  => 'Büyü Dayanıklılığı (%)',
      38  => 'Rüzgar Dayanıklılığı (%)',
      39  => 'Yakın Dövüş Yansıtma (%)',
      40  => 'Lanet Yansıtma (%)',
      41  => 'Zehir Direnci (%)',
      42  => 'Öldürünce SP Yenileme (%)',
      43  => 'EXP Bonus Şansı (%)',
      44  => 'Yang Düşme Şansı (%)',
      45  => 'Eşya Düşme Şansı (%)',
      46  => 'İksir Etkisi (%)',
      47  => 'Öldürünce HP Yenileme (%)',
      48  => 'Sersemlemeye Bağışıklık',
      49  => 'Yavaşlamaya Bağışıklık',
      50  => 'Düşmeye Bağışıklık',
      52  => 'Ok Menzili',
      53  => 'Saldırı Değeri',
      54  => 'Savunma Değeri',
      55  => 'Büyü Saldırı Değeri',
      56  => 'Büyü Savunma Değeri',
      58  => 'Max Dayanıklılık',
      59  => 'Savaşçılara Karşı Güç (%)',
      60  => 'Ninjalara Karşı Güç (%)',
      61  => 'Suralara Karşı Güç (%)',
      62  => 'Şamanlara Karşı Güç (%)',
      63  => 'Canavarlara Karşı Güç (%)',
      64  => 'Saldırı Bonusu (%)',
      65  => 'Savunma Bonusu (%)',
      66  => 'EXP Bonusu (%)',
      67  => 'Eşya Düşürme Bonusu (%)',
      68  => 'Yang Bonusu (%)',
      69  => 'Max HP (%)',
      70  => 'Max SP (%)',
      71  => 'Beceri Hasarı (%)',
      72  => 'Ortalama Zarar (%)',
      73  => 'Beceri Hasarına Karşı Koyma (%)',
      74  => 'Ortalama Zarara Direniş (%)',
      78  => 'Savaşçı Savunması (%)',
      79  => 'Ninja Savunması (%)',
      80  => 'Sura Savunması (%)',
      81  => 'Şaman Savunması (%)',
      83  => 'Hasar Azaltma / Savunma (%)',
      85  => 'Büyü Saldırı (%)',
      86  => 'Yakın + Büyü Saldırı (%)',
      87  => 'Buz Direnci (%)',
      88  => 'Toprak Direnci (%)',
      89  => 'Karanlık Direnci (%)',
      90  => 'Kritik Direnci (%)',
      91  => 'Delici Direnci (%)',
      92  => 'Lycanlara Karşı Güç (%)',
      93  => 'Lycan Savunması (%)',
      94  => 'Pençe Savunması (%)',
      95  => 'Büyü Bozma (%)',
      96  => 'Metinlere Karşı Güç (%)',
      97  => 'Canavar Direnci (%)',
      98  => 'Şimşek Gücü (%)',
      99  => 'Ateş Gücü (%)',
      100 => 'Buz Gücü (%)',
      101 => 'Rüzgar Gücü (%)',
      102 => 'Toprak Gücü (%)',
      103 => 'Karanlık Gücü (%)',
      104 => 'Kılıç Kırma (%)',
      105 => 'Çiftel Kırma (%)',
      106 => 'Bıçak Kırma (%)',
      107 => 'Çan Kırma (%)',
      108 => 'Yelpaze Kırma (%)',
      109 => 'Ok Kırma (%)',
      110 => 'Yarı İnsanlara Karşı Direnç (%)',
      111 => 'Canavarlara Karşı Saldırı (%)',
      112 => 'Patronlara Karşı Güç (%)',
      113 => 'Element Gücü (%)',
      114 => 'PvM Ortalama Zarar (%)',
    ];
  }

  /** EApplyTypes -> EPointTypes (cevrimdisi player.affect ekleme icin) */
  public function ApplyToPoint(int $apply): int
  {
    static $map = [
      1 => 6, 2 => 8, 3 => 13, 4 => 15, 5 => 12, 6 => 14,
      7 => 17, 8 => 19, 9 => 21, 10 => 32, 11 => 33,
      12 => 37, 13 => 38, 14 => 39, 15 => 40, 16 => 41,
      17 => 43, 18 => 44, 19 => 45, 20 => 46, 21 => 47, 22 => 48,
      23 => 63, 24 => 64, 27 => 67, 28 => 68,
      29 => 69, 30 => 70, 31 => 71, 32 => 72, 33 => 73, 34 => 74,
      35 => 75, 36 => 76, 37 => 77, 38 => 78, 39 => 79,
      41 => 81, 43 => 83, 44 => 84, 45 => 85,
      53 => 95, 54 => 96, 55 => 97, 56 => 98,
      59 => 54, 60 => 55, 61 => 56, 62 => 57, 63 => 53,
      64 => 93, 65 => 115, 66 => 116, 67 => 117, 68 => 118,
      69 => 119, 70 => 120, 71 => 121, 72 => 122, 73 => 123, 74 => 124,
      78 => 59, 79 => 60, 80 => 61, 81 => 62,
      83 => 16, 110 => 167,
    ];
    return $map[$apply] ?? 0;
  }

  public function ApplyLabel(int $type, int $value): string
  {
    if ($type <= 0 || $value === 0) return '';
    $types = $this->ApplyTypes();
    $name = $types[$type] ?? ('Efsun #' . $type);
    if (strpos($name, '(%)') !== false) {
      $clean = trim(str_replace('(%)', '', $name));
      return $clean . ' +%' . $value;
    }
    return $name . ' +' . $value;
  }

  public function ToUtf8($str): string
  {
    $s = (string)$str;
    if ($s === '') return '';
    if (mb_check_encoding($s, 'UTF-8')) {
      return $s;
    }
    return @mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9') ?: $s;
  }

  public function ToLatin5($str): string
  {
    $s = (string)$str;
    if ($s === '') return '';
    return @mb_convert_encoding($s, 'ISO-8859-9', 'UTF-8') ?: $s;
  }

  // ===================== GOREVLER CRUD =====================

  public function ListMissions($db = null): array
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    $this->EnsureTables($db);
    return $db->table($this->biyologTable)
      ->orderBy('mission_order', 'ASC')
      ->orderBy('id', 'ASC')
      ->get()
      ->getResult();
  }

  public function GetMission(int $id, $db = null)
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    return $db->table($this->biyologTable)->where('id', $id)->get()->getRow();
  }

  public function GetMissionByOrder(int $order, $db = null)
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    return $db->table($this->biyologTable)->where('mission_order', $order)->get()->getRow();
  }

  public function NextOrder($db = null): int
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    $row = $db->query("SELECT COALESCE(MAX(mission_order), 0) AS mx FROM player.biolog_info")->getRow();
    return ((int)($row->mx ?? 0)) + 1;
  }

  public function CreateMission(array $data, $db = null)
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    $db->table($this->biyologTable)->insert($data);
    return $db->insertID();
  }

  public function UpdateMission(int $id, array $data, $db = null): bool
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    return (bool)$db->table($this->biyologTable)->where('id', $id)->update($data);
  }

  public function DeleteMission(int $id, $db = null): bool
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    return (bool)$db->table($this->biyologTable)->where('id', $id)->delete();
  }

  // ===================== GENEL AYARLAR =====================

  public function GetSettings($db = null)
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    $this->EnsureTables($db);
    return $db->table($this->settingsTable)->where('id', 1)->get()->getRow();
  }

  public function SaveSettings(array $data, $db = null): bool
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    $this->EnsureTables($db);
    return (bool)$db->table($this->settingsTable)->where('id', 1)->update($data);
  }

  // ===================== ESYA / IKON =====================

  public function ItemProtoKontrol($vnum, $db = null)
  {
    $vnum = (int)$vnum;
    if ($vnum <= 0) return null;
    $cacheKey = 'BioItemProto_' . $vnum;
    if (function_exists('GetFileCache')) {
      $c = GetFileCache($cacheKey);
      if ($c) return $c;
    }
    if (!$db) $db = \Config\Database::connect('metin2');
    $data = $db->table($this->itemProtoTable)->select('vnum, locale_name')->where('vnum', $vnum)->get()->getRow();
    if ($data && function_exists('CreateFileCache')) {
      CreateFileCache($cacheKey, $data, 600);
    }
    return $data;
  }

  public function ItemInfoMap(array $vnums, $db = null): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums))));
    if (!$vnums) return [];
    if (!$db) $db = \Config\Database::connect('metin2');
    $rows = $db->table($this->itemProtoTable)
      ->select('vnum, locale_name')
      ->whereIn('vnum', $vnums)
      ->get()
      ->getResult();
    $out = [];
    foreach ($rows as $r) {
      $v = (int)$r->vnum;
      $out[$v] = [
        'vnum' => $v,
        'name' => $this->ToUtf8($r->locale_name),
        'icon' => $this->ItemIconUrl($v),
      ];
    }
    foreach ($vnums as $v) {
      if (!isset($out[$v])) {
        $out[$v] = ['vnum' => $v, 'name' => '', 'icon' => $this->ItemIconUrl($v)];
      }
    }
    return $out;
  }

  public function SearchItems(string $q, int $limit = 30, $db = null): array
  {
    if (!$db) $db = \Config\Database::connect('metin2');
    $q = trim($q);
    $b = $db->table($this->itemProtoTable)->select('vnum, locale_name');
    if ($q !== '') {
      if (ctype_digit($q)) {
        $b->groupStart()->where('vnum', (int)$q)->orLike('vnum', $q)->groupEnd();
      } else {
        $qL5 = $this->ToLatin5($q);
        $b->like('locale_name', $qL5);
      }
    }
    $rows = $b->orderBy('vnum', 'ASC')->limit($limit)->get()->getResult();
    $out = [];
    foreach ($rows as $r) {
      $v = (int)$r->vnum;
      $name = $this->ToUtf8($r->locale_name);
      $out[] = [
        'vnum' => $v,
        'name' => $name,
        'text' => $v . ' - ' . $name,
        'icon' => $this->ItemIconUrl($v),
      ];
    }
    return $out;
  }

  public function ItemIcon($vnum)
  {
    $vnum = (int)$vnum;
    if ($vnum <= 0) return null;
    try {
      if (function_exists('GetFileCache')) {
        $cached = GetFileCache('ItemIcon-' . $vnum);
        if ($cached) return $cached;
      }
      $db = \Config\Database::connect();
      $row = $db->table('item_icon')->where('vnum', $vnum)->get()->getRow();
      if (function_exists('CreateFileCache') && $row) {
        CreateFileCache('ItemIcon-' . $vnum, $row, 86400);
      }
      return $row;
    } catch (\Throwable $e) {
      return null;
    }
  }

  public function ItemIconUrl($vnum): string
  {
    $vnum = (int)$vnum;
    if ($vnum <= 0) return '';
    $row = $this->ItemIcon($vnum);
    $icon = '';
    if ($row && !empty($row->icon) && $row->icon !== '-' && $row->icon !== '.png') {
      $icon = ltrim(str_replace('\\', '/', trim((string)$row->icon)), '/');
    }

    $candidates = [];
    if ($icon !== '') {
      $candidates[] = $icon;
      $base = basename($icon);
      if ($base !== '' && $base !== $icon) $candidates[] = $base;
    }
    $pad = sprintf('%05d', $vnum);
    $candidates[] = $vnum . '.png';
    $candidates[] = $pad . '.png';
    $candidates[] = $pad . '_1.png';
    $candidates[] = 'item/' . $vnum . '.png';
    $candidates[] = 'item/' . $pad . '.png';
    $candidates[] = 'item/' . $pad . '_1.png';
    $candidates[] = 'icon/' . $vnum . '.png';
    $candidates[] = 'icon/' . $pad . '.png';

    $root = rtrim(defined('FCPATH') ? FCPATH : (ROOTPATH . 'public' . DIRECTORY_SEPARATOR), '/\\') . DIRECTORY_SEPARATOR;
    $iconRoot = $root . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'icon' . DIRECTORY_SEPARATOR;

    foreach (array_unique($candidates) as $c) {
      $c = str_replace(['../', '..\\'], '', $c);
      $full = $iconRoot . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $c);
      if (is_file($full)) {
        return base_url('assets/img/icon/' . str_replace('\\', '/', $c));
      }
    }
    if ($icon !== '') {
      return base_url('assets/img/icon/' . str_replace('\\', '/', $icon));
    }
    return base_url('assets/img/icon/item/' . $pad . '.png');
  }

  // ===================== OYUNCU BIYOLOG TAKIBI =====================

  public function LegacyWaitToNextOrder(int $durum): int
  {
    static $map = [
      31 => 2, 41 => 3, 51 => 4, 61 => 5, 71 => 6, 81 => 7,
      86 => 8, 91 => 9, 93 => 10, 100 => 11, 102 => 12,
      105 => 13, 108 => 14, 110 => 15,
    ];
    return $map[$durum] ?? 0;
  }

  public function ListPlayers($db, string $q = '', string $filter = 'all', int $page = 1, int $perPage = 25): array
  {
    $this->EnsureTables($db);
    $page = max(1, $page);
    $perPage = max(5, min(100, $perPage));
    $offset = ($page - 1) * $perPage;

    $where = ["1=1"];
    $params = [];

    if ($q !== '') {
      if (ctype_digit($q)) {
        $where[] = "(p.id = ? OR p.name LIKE ?)";
        $params[] = (int)$q;
        $params[] = '%' . $q . '%';
      } else {
        $where[] = "p.name LIKE ?";
        $params[] = '%' . $this->ToLatin5($q) . '%';
      }
    }

    if ($filter === 'active') {
      $where[] = "COALESCE(qd.lValue, 0) > 0 AND COALESCE(qd.lValue, 0) < 10000 AND COALESCE(qd.lValue, 0) NOT IN (31,41,51,61,71,81,86,91,93,100,102,105,108,110,112)";
    } elseif ($filter === 'done') {
      $where[] = "COALESCE(qd.lValue, 0) = 112";
    } elseif ($filter === 'waiting') {
      $where[] = "(COALESCE(qd.lValue, 0) >= 10000 OR COALESCE(qd.lValue, 0) IN (31,41,51,61,71,81,86,91,93,100,102,105,108,110))";
    } elseif ($filter === 'not_started') {
      $where[] = "COALESCE(qd.lValue, 0) = 0";
    } elseif (strpos($filter, 'order:') === 0) {
      $ord = (int)substr($filter, 6);
      if ($ord > 0) {
        $where[] = "COALESCE(qd.lValue, 0) = ?";
        $params[] = $ord;
      }
    }

    $whereSql = implode(' AND ', $where);

    $baseFrom = "
      FROM player.player p
      LEFT JOIN player.quest qd ON qd.dwPID = p.id AND qd.szName = 'bio' AND qd.szState = 'durum'
      LEFT JOIN player.quest qv ON qv.dwPID = p.id AND qv.szName = 'bio' AND qv.szState = 'verilen'
      LEFT JOIN player.quest qk ON qk.dwPID = p.id AND qk.szName = 'bio' AND qk.szState = 'kalan'
      LEFT JOIN player.quest qr ON qr.dwPID = p.id AND qr.szName = 'bio' AND qr.szState = 'ruhtasi'
      LEFT JOIN player.quest qo ON qo.dwPID = p.id AND qo.szName = 'bio' AND qo.szState = 'odulvakti'
      WHERE {$whereSql}
    ";

    $cntRow = $db->query("SELECT COUNT(*) AS c {$baseFrom}", $params)->getRow();
    $total = (int)($cntRow->c ?? 0);

    $sql = "
      SELECT
        p.id, p.account_id, p.name, p.level, p.job, p.last_play,
        COALESCE(qd.lValue, 0) AS bio_durum,
        COALESCE(qv.lValue, 0) AS bio_verilen,
        COALESCE(qk.lValue, 0) AS bio_kalan,
        COALESCE(qr.lValue, 0) AS bio_ruhtasi,
        COALESCE(qo.lValue, 0) AS bio_odulvakti
      {$baseFrom}
      ORDER BY p.level DESC, p.id DESC
      LIMIT {$perPage} OFFSET {$offset}
    ";

    $rows = $db->query($sql, $params)->getResult();
    return ['total' => $total, 'rows' => $rows, 'page' => $page, 'per_page' => $perPage];
  }

  public function CountBiologStats($db): array
  {
    $this->EnsureTables($db);
    $missions = $this->ListMissions($db);
    $totalMissions = count($missions);
    $activeMissions = 0;
    $selectableCount = 0;
    foreach ($missions as $m) {
      if ((int)$m->active === 1) $activeMissions++;
      if ((int)$m->is_selectable === 1) $selectableCount++;
    }
    $pActive = (int)($db->query("SELECT COUNT(*) AS c FROM player.quest WHERE szName='bio' AND szState='durum' AND lValue > 0 AND lValue <> 112")->getRow()->c ?? 0);
    $pDone   = (int)($db->query("SELECT COUNT(*) AS c FROM player.quest WHERE szName='bio' AND szState='durum' AND lValue = 112")->getRow()->c ?? 0);
    return [
      'total_missions' => $totalMissions,
      'active_missions' => $activeMissions,
      'selectable_count' => $selectableCount,
      'players_active' => $pActive,
      'players_done' => $pDone,
    ];
  }

  public function SetQuestFlagDb($db, int $pid, string $state, int $val): void
  {
    $db->query(
      "INSERT INTO player.quest (dwPID, szName, szState, lValue) VALUES (?, 'bio', ?, ?) ON DUPLICATE KEY UPDATE lValue = VALUES(lValue)",
      [$pid, $state, $val]
    );
  }

  public function ResetPlayerTimeDb($db, int $pid): void
  {
    $this->SetQuestFlagDb($db, $pid, 'kalan', 0);
  }

  public function ResetPlayerAllDb($db, int $pid): void
  {
    $db->query("DELETE FROM player.quest WHERE dwPID = ? AND szName = 'bio'", [$pid]);
    $db->query("DELETE FROM player.affect WHERE dwPID = ? AND bType = ?", [$pid, self::AFFECT_COLLECT]);
  }

  public function SetPlayerOrderDb($db, int $pid, int $order): void
  {
    $this->SetQuestFlagDb($db, $pid, 'durum', $order);
    $this->SetQuestFlagDb($db, $pid, 'verilen', 0);
    $this->SetQuestFlagDb($db, $pid, 'kalan', 0);
    $this->SetQuestFlagDb($db, $pid, 'ruhtasi', 0);
    $this->SetQuestFlagDb($db, $pid, 'odulvakti', 0);
    $this->SetQuestFlagDb($db, $pid, 'sans', 0);
    $this->SetQuestFlagDb($db, $pid, 'sure', 0);
  }

  public function AddCollectAffectDb($db, int $pid, int $applyType, int $applyVal): void
  {
    if ($applyType <= 0 || $applyVal === 0) return;
    $point = $this->ApplyToPoint($applyType);
    if ($point <= 0) return;
    $db->query(
      "REPLACE INTO player.affect (dwPID, bType, bApplyOn, lApplyValue, dwFlag, lDuration, lSPCost) VALUES (?, ?, ?, ?, 0, ?, 0)",
      [$pid, self::AFFECT_COLLECT, $point, $applyVal, self::BIO_DURATION]
    );
  }

  public function CompletePlayerMissionDb($db, int $pid, int $choiceIdx = 1): array
  {
    $p = $db->table('player.player')->select('id, level')->where('id', $pid)->get()->getRow();
    if (!$p) return ['ok' => false, 'msg' => 'Oyuncu bulunamadı'];

    $missions = [];
    foreach ($this->ListMissions($db) as $m) {
      if ((int)$m->active === 1) $missions[(int)$m->mission_order] = $m;
    }
    if (!$missions) return ['ok' => false, 'msg' => 'Aktif biyolog görevi yok'];

    $qRow = $db->query("SELECT lValue FROM player.quest WHERE dwPID = ? AND szName='bio' AND szState='durum' LIMIT 1", [$pid])->getRow();
    $durum = (int)($qRow->lValue ?? 0);

    if ($durum === 0) {
      $cur = reset($missions);
    } elseif ($durum >= self::BIO_WAIT_BASE) {
      $ord = $durum - self::BIO_WAIT_BASE;
      $cur = $missions[$ord] ?? null;
    } elseif ($this->LegacyWaitToNextOrder($durum) > 0) {
      $ord = $this->LegacyWaitToNextOrder($durum);
      $cur = $missions[$ord] ?? null;
    } else {
      $cur = $missions[$durum] ?? null;
    }

    if (!$cur) {
      return ['ok' => false, 'msg' => 'Oyuncunun tamamlanacak aktif görevi yok'];
    }

    // Kalici bonuslari ekle
    if ((int)$cur->is_selectable === 1) {
      $idx = max(1, min(3, $choiceIdx));
      $tCol = $idx === 1 ? 'aff_type' : ('aff_type' . $idx);
      $vCol = $idx === 1 ? 'aff_value' : ('aff_value' . $idx);
      $this->AddCollectAffectDb($db, $pid, (int)$cur->{$tCol}, (int)$cur->{$vCol});
    } else {
      $pairs = [
        [(int)$cur->aff_type,  (int)$cur->aff_value],
        [(int)$cur->aff_type2, (int)$cur->aff_value2],
        [(int)$cur->aff_type3, (int)$cur->aff_value3],
        [(int)$cur->aff_type4, (int)$cur->aff_value4],
        [(int)$cur->aff_type5, (int)$cur->aff_value5],
      ];
      foreach ($pairs as $pair) {
        $this->AddCollectAffectDb($db, $pid, $pair[0], $pair[1]);
      }
    }

    $this->SetQuestFlagDb($db, $pid, (string)$cur->level, 1);
    $this->SetQuestFlagDb($db, $pid, 'last_done', (int)$cur->mission_order);

    // Sonraki aktif gorev
    $next = null;
    foreach ($missions as $ord => $m) {
      if ($ord > (int)$cur->mission_order) {
        $next = $m;
        break;
      }
    }

    if (!$next) {
      $this->SetPlayerOrderDb($db, $pid, self::BIO_ALL_DONE);
    } elseif ((int)$p->level >= (int)$next->level) {
      $this->SetPlayerOrderDb($db, $pid, (int)$next->mission_order);
    } else {
      $this->SetPlayerOrderDb($db, $pid, self::BIO_WAIT_BASE + (int)$next->mission_order);
    }

    return ['ok' => true, 'msg' => 'Görev tamamlandı'];
  }

  public function CompleteAllPlayerMissionsDb($db, int $pid, int $choiceIdx = 1): array
  {
    $db->query("DELETE FROM player.affect WHERE dwPID = ? AND bType = ?", [$pid, self::AFFECT_COLLECT]);
    $missions = $this->ListMissions($db);
    $lastOrder = 0;
    foreach ($missions as $m) {
      if ((int)$m->active !== 1) continue;
      if ((int)$m->is_selectable === 1) {
        $idx = max(1, min(3, $choiceIdx));
        $tCol = $idx === 1 ? 'aff_type' : ('aff_type' . $idx);
        $vCol = $idx === 1 ? 'aff_value' : ('aff_value' . $idx);
        $this->AddCollectAffectDb($db, $pid, (int)$m->{$tCol}, (int)$m->{$vCol});
      } else {
        $pairs = [
          [(int)$m->aff_type,  (int)$m->aff_value],
          [(int)$m->aff_type2, (int)$m->aff_value2],
          [(int)$m->aff_type3, (int)$m->aff_value3],
          [(int)$m->aff_type4, (int)$m->aff_value4],
          [(int)$m->aff_type5, (int)$m->aff_value5],
        ];
        foreach ($pairs as $pair) {
          $this->AddCollectAffectDb($db, $pid, $pair[0], $pair[1]);
        }
      }
      $this->SetQuestFlagDb($db, $pid, (string)$m->level, 1);
      $lastOrder = (int)$m->mission_order;
    }
    $this->SetQuestFlagDb($db, $pid, 'last_done', $lastOrder);
    $this->SetPlayerOrderDb($db, $pid, self::BIO_ALL_DONE);
    return ['ok' => true, 'msg' => 'Tüm biyolog görevleri tamamlandı'];
  }
}
