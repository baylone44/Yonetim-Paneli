<?php
namespace App\Models;

use CodeIgniter\Model;

class EtkinlikTakvimi_model extends Model
{
  public function EnsureTables($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_event_calendar (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      title VARCHAR(64) NOT NULL DEFAULT '',
      event_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
      event_month TINYINT UNSIGNED NOT NULL DEFAULT 1,
      event_year SMALLINT UNSIGNED NOT NULL DEFAULT 2026,
      icon_key VARCHAR(32) NOT NULL DEFAULT 'chest',
      tag VARCHAR(16) NOT NULL DEFAULT 'EVENT',
      is_x2 TINYINT(1) NOT NULL DEFAULT 0,
      status TINYINT(1) NOT NULL DEFAULT 1,
      note VARCHAR(128) NOT NULL DEFAULT '',
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_ym (event_year, event_month),
      KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS panel_event_calendar_meta (
      id INT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
      export_rev INT UNSIGNED NOT NULL DEFAULT 0,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $row = $db->table('panel_event_calendar_meta')->where('id', 1)->get()->getRow();
    if (!$row) {
      $db->table('panel_event_calendar_meta')->insert(['id' => 1, 'export_rev' => 0]);
    }

    // Oyun ici takvim (player.event_table) alanlari
    $have = [];
    foreach ($db->query('SHOW COLUMNS FROM panel_event_calendar')->getResultArray() as $c) $have[$c['Field']] = true;
    $add = [
      'event_type'   => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'start_at'     => 'DATETIME NULL DEFAULT NULL',
      'end_at'       => 'DATETIME NULL DEFAULT NULL',
      'empire_flag'  => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'channel_flag' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'value0'       => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'value1'       => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'value2'       => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'value3'       => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'game_id'      => 'INT UNSIGNED NOT NULL DEFAULT 0',
    ];
    foreach ($add as $col => $def) {
      if (!isset($have[$col])) $db->query("ALTER TABLE panel_event_calendar ADD COLUMN $col $def");
    }
  }

  /** eventIndex => [etiket, deger yardimi, value alanlari]  (sunucu: tables.h) */
  public function EventTypes(): array
  {
    return [
      2  => ['2x Metin Taşı Drop',  'Şans: value3 (1-250, 125 = %50), Seviye kısıtı: value0 (0 = sınırsız)', ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      3  => ['2x Boss Drop',        'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      4  => ['2x Eşya Drop',        'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      5  => ['EXP Bonusu',          'Bonus yüzdesi: value0',           ['value0' => 'Bonus %']],
      6  => ['Yang Bonusu',         'Bonus yüzdesi: value0',           ['value0' => 'Bonus %']],
      7  => ['Yutnori',             'Şans: value3 (1-250)',            ['value3' => 'Şans (1-250)']],
      8  => ['Ay Işığı',            'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      9  => ['Çorap',               'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      10 => ['Futbol Topu',         'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      11 => ['Çikolata',            'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      12 => ['Altıgen',             'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      13 => ['Abanoz',              'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      14 => ['Patron Çark',         'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      15 => ['Bilet Çark',          'Şans: value3 (1-250), Seviye kısıtı: value0 (0 = sınırsız)',            ['value0' => 'Seviye kısıtı', 'value3' => 'Şans (1-250)']],
      16 => ['Bonus (apply)',       'value0 = apply tipi, value1 = miktar', ['value0' => 'Apply tipi', 'value1' => 'Miktar']],
      17 => ['Bonus Efsun Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      18 => ['Derece Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      19 => ['Balıkçılık Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      20 => ['Oyma Taş Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      21 => ['Evcil Hayvan Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      22 => ['Sertifika Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      23 => ['Evrim & Mutasyon Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      24 => ['Olimpiyat Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      25 => ['Dünya Kupası Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      26 => ['Zindan Bileti Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      27 => ['Okey Kart Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      28 => ['Sevgililer Etkinliği', 'Canavar öldürünce şansla eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum', 'value3' => 'Şans (1-250)']],
      29 => ['Ramazan Etkinliği', 'Canavar öldürünce şansla düşer: Simit (30315). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      30 => ['Paskalya Etkinliği', 'Canavar öldürünce şansla düşer: Paskalya Yumurtası (50160-50179, rastgele). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      31 => ['Noel Etkinliği', 'Canavar öldürünce şansla düşer: Çorap (50010). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      32 => ['Yılbaşı Etkinliği', 'Canavar öldürünce şansla düşer: Ay Işığı Define Sandığı (50011). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      33 => ['Sevgililer Günü Etkinliği', 'Canavar öldürünce şansla düşer: Gül / Çikolata (50024, 50025). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      34 => ['Beyaz Gün Etkinliği', 'Canavar öldürünce şansla düşer: Gül / Şeker (50031, 50032). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      35 => ['Cadılar Bayramı Etkinliği', 'Canavar öldürünce şansla düşer: Kabak (30321). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
      36 => ['Çocuk Günü Etkinliği', 'Canavar öldürünce şansla düşer: Bulmaca Kutusu (50034). Eşya vnum boşsa (0) varsayılan eşya düşer', ['value0' => 'Seviye kısıtı', 'value1' => 'Adet', 'value2' => 'Eşya vnum (0 = varsayılan)', 'value3' => 'Şans (1-250)']],
    ];
  }

  /** Paneldeki kaydi player.event_table ile esitler. Doner: ['ok'=>bool,'msg'=>string,'game_id'=>int] */
  public function SyncToGame(array $row, $db): array
  {
    $gameId = (int)($row['game_id'] ?? 0);
    $id = (int)$row['id'];
    $type = (int)($row['event_type'] ?? 0);
    $active = !empty($row['status']) && $type > 0 && isset($this->EventTypes()[$type]);

    try {
      if (!$active) {
        if ($gameId > 0) {
          $db->query('DELETE FROM player.event_table WHERE id = ?', [$gameId]);
          $db->table('panel_event_calendar')->where('id', $id)->update(['game_id' => 0]);
        }
        return ['ok' => true, 'msg' => 'Oyunda aktif değil', 'game_id' => 0];
      }

      $d = sprintf('%04d-%02d-%02d', (int)$row['event_year'], (int)$row['event_month'], (int)$row['event_day']);
      $start = !empty($row['start_at']) ? date('Y-m-d H:i:s', strtotime($row['start_at'])) : $d.' 00:00:00';
      $end   = !empty($row['end_at'])   ? date('Y-m-d H:i:s', strtotime($row['end_at']))   : $d.' 23:59:59';
      if (strtotime($end) <= strtotime($start)) return ['ok' => false, 'msg' => 'Bitiş, başlangıçtan sonra olmalı', 'game_id' => $gameId];

      $vals = [
        (int)$type, $start, $end,
        max(0, min(3, (int)$row['empire_flag'])), max(0, min(9, (int)$row['channel_flag'])),
        max(0, (int)$row['value0']), max(0, (int)$row['value1']), max(0, (int)$row['value2']), max(0, (int)$row['value3']),
      ];
      if ($gameId > 0 && $db->query('SELECT id FROM player.event_table WHERE id = ?', [$gameId])->getRow()) {
        $db->query('UPDATE player.event_table SET eventIndex=?, startTime=?, endTime=?, empireFlag=?, channelFlag=?, value0=?, value1=?, value2=?, value3=? WHERE id=?', array_merge($vals, [$gameId]));
      } else {
        $db->query('INSERT INTO player.event_table (eventIndex,startTime,endTime,empireFlag,channelFlag,value0,value1,value2,value3) VALUES (?,?,?,?,?,?,?,?,?)', $vals);
        $gameId = (int)$db->insertID();
        $db->table('panel_event_calendar')->where('id', $id)->update(['game_id' => $gameId]);
      }
      return ['ok' => true, 'msg' => 'Oyuna gönderildi (en geç 30 sn içinde yansır)', 'game_id' => $gameId];
    } catch (\Throwable $e) {
      return ['ok' => false, 'msg' => 'Oyun veritabanı hatası: '.$e->getMessage(), 'game_id' => $gameId];
    }
  }

  public function RemoveFromGame(int $panelId, $db): void
  {
    $row = $this->Get($panelId, $db);
    if ($row && (int)$row['game_id'] > 0) {
      try { $db->query('DELETE FROM player.event_table WHERE id = ?', [(int)$row['game_id']]); } catch (\Throwable $e) {}
    }
  }

  public function IconKeys(): array
  {
    return [
      'chest' => 'Sandık',
      'ball' => 'Top / Arena',
      'boss_red' => 'Boss (kırmızı)',
      'boss_green' => 'Boss (yeşil)',
      'cards' => 'Kart / Mini oyun',
      'gift' => 'Hediye',
      'gem_bag' => 'Mücevher torbası',
      'moon' => 'Ay Işığı',
      'exp' => 'EXP',
      'drop' => 'Drop',
    ];
  }

  public function ListMonth(int $year, int $month, $db, bool $onlyActive = false): array
  {
    $this->EnsureTables($db);
    $b = $db->table('panel_event_calendar')
      ->where('event_year', $year)
      ->where('event_month', $month)
      ->orderBy('event_day', 'ASC')
      ->orderBy('id', 'ASC');
    if ($onlyActive) $b->where('status', 1);
    return $b->get()->getResultArray();
  }

  public function ListAll($db): array
  {
    $this->EnsureTables($db);
    return $db->table('panel_event_calendar')
      ->orderBy('event_year', 'DESC')
      ->orderBy('event_month', 'DESC')
      ->orderBy('event_day', 'ASC')
      ->orderBy('id', 'ASC')
      ->get()->getResultArray();
  }

  public function Get(int $id, $db)
  {
    return $db->table('panel_event_calendar')->where('id', $id)->get()->getRowArray();
  }

  /** CI BaseModel::save ile cakismasin diye SaveRow */
  public function SaveRow(array $data, $db, int $id = 0)
  {
    $this->EnsureTables($db);
    $row = [
      'title' => mb_substr(trim((string)($data['title'] ?? '')), 0, 64),
      'event_day' => max(1, min(31, (int)($data['event_day'] ?? 1))),
      'event_month' => max(1, min(12, (int)($data['event_month'] ?? 1))),
      'event_year' => max(2020, min(2100, (int)($data['event_year'] ?? (int)date('Y')))),
      'icon_key' => preg_replace('/[^a-z0-9_]/', '', strtolower((string)($data['icon_key'] ?? 'chest'))) ?: 'chest',
      'tag' => mb_substr(trim((string)($data['tag'] ?? 'EVENT')), 0, 16) ?: 'EVENT',
      'is_x2' => !empty($data['is_x2']) ? 1 : 0,
      'status' => !empty($data['status']) ? 1 : 0,
      'note' => mb_substr(trim((string)($data['note'] ?? '')), 0, 128),
      'event_type' => isset($this->EventTypes()[(int)($data['event_type'] ?? 0)]) ? (int)$data['event_type'] : 0,
      'start_at' => !empty($data['start_at']) && strtotime($data['start_at']) ? date('Y-m-d H:i:s', strtotime($data['start_at'])) : null,
      'end_at' => !empty($data['end_at']) && strtotime($data['end_at']) ? date('Y-m-d H:i:s', strtotime($data['end_at'])) : null,
      'empire_flag' => max(0, min(3, (int)($data['empire_flag'] ?? 0))),
      'channel_flag' => max(0, min(9, (int)($data['channel_flag'] ?? 0))),
      'value0' => max(0, (int)($data['value0'] ?? 0)),
      'value1' => max(0, (int)($data['value1'] ?? 0)),
      'value2' => max(0, (int)($data['value2'] ?? 0)),
      'value3' => max(0, (int)($data['value3'] ?? 0)),
    ];
    if ($id > 0) {
      $db->table('panel_event_calendar')->where('id', $id)->update($row);
      return $id;
    }
    $db->table('panel_event_calendar')->insert($row);
    return (int)$db->insertID();
  }

  /** CI BaseModel::delete ile cakismasin */
  public function DeleteRow(int $id, $db)
  {
    $this->RemoveFromGame($id, $db);
    return $db->table('panel_event_calendar')->where('id', $id)->delete();
  }

  public function BumpExport($db): int
  {
    $this->EnsureTables($db);
    $db->query('UPDATE panel_event_calendar_meta SET export_rev = export_rev + 1 WHERE id = 1');
    $row = $db->table('panel_event_calendar_meta')->where('id', 1)->get()->getRow();
    return (int)($row->export_rev ?? 1);
  }

  /** Client JSON: {year,month,days:{ "3":[{icon,tag,title,x2}], ...}, rev} */
  public function BuildExportPayload($db, ?int $year = null, ?int $month = null): array
  {
    $year = $year ?: (int)date('Y');
    $month = $month ?: (int)date('n');
    $rows = $this->ListMonth($year, $month, $db, true);
    $days = [];
    foreach ($rows as $r) {
      $d = (string)(int)$r['event_day'];
      if (!isset($days[$d])) $days[$d] = [];
      $tag = !empty($r['is_x2']) ? 'x2 EVENT' : (string)$r['tag'];
      $days[$d][] = [
        'icon' => (string)$r['icon_key'],
        'tag' => $tag,
        'title' => (string)$r['title'],
        'x2' => !empty($r['is_x2']) ? 1 : 0,
      ];
    }
    $meta = $db->table('panel_event_calendar_meta')->where('id', 1)->get()->getRow();
    return [
      'rev' => (int)($meta->export_rev ?? 0),
      'year' => $year,
      'month' => $month,
      'days' => $days,
    ];
  }

  public function WriteExportFile(array $payload, string $path): bool
  {
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return $json !== false && file_put_contents($path, $json) !== false;
  }
}