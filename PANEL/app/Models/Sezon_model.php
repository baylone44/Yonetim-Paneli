<?php
namespace App\Models;

/**
 * Sezon etkinlikleri (Paskalya / Noel / Cadilar Bayrami / Ramazan).
 *
 * Her etkinlik icin oyun tarafinda su event flag'ler kullanilir (hepsi canli, rebootsuz):
 *   <x>_event      = 1/0   ana anahtar (NPC spawn + quest + drop)
 *   <x>_drop_bp    = 0..10000  ana drop olasiligi (1/10000, yani %1 = 100)
 *   <x>_drop2_bp   = 0..10000  ikinci drop olasiligi (Paskalya metin / Cadilar buyu asasi)
 *   ek bayraklar   : xmas_snow (kar), halloween_active (eski trick_or_treat questleri)
 * Oyun cekirdegi (char_manager.cpp SyncEventNpcs) ana bayrak degisince NPC'leri 1. koylerde
 * (map 1, 21, 41) aninda olusturur / siler.
 */
class Sezon_model
{
  public function Defs(): array
  {
    return [
      'paskalya' => [
        'label' => 'Paskalya Etkinliği',
        'flag' => 'easter_event',
        'drop' => 'easter_drop_bp',
        'drop2' => 'easter_drop2_bp',
        'extra' => [],
        'npc' => 'Paskalya Tavşanı (30129)',
        'drop_label' => 'Canavarlardan Paskalya Yumurtası (%)',
        'drop2_label' => 'Paskalya Metininden Büyülü Yumurta (%)',
        'def_drop' => 3.0,
        'def_drop2' => 30.0,
        'def_start' => 'Paskalya Etkinliği başladı! Köylerdeki Paskalya Tavşanı\'na gidin, yumurta toplayın!',
        'def_end' => 'Paskalya Etkinliği sona erdi. Katılan herkese teşekkürler!',
        'info' => 'Canavarlar 50160-50179 Paskalya Yumurtası, 8041-8050 Paskalya Metinleri 71150 Büyülü Yumurta düşürür. Tavşanda 10 yumurta = 1 Büyülü Yumurta.',
      ],
      'noel' => [
        'label' => 'Noel Etkinliği',
        'flag' => 'xmas_event',
        'drop' => 'xmas_drop_bp',
        'drop2' => '',
        'extra' => ['xmas_snow' => 1],
        'npc' => 'Noel Baba (20031) + Noel Ağacı (20032), kar yağışı (xmas_snow)',
        'drop_label' => 'Bambi taşıyan oyuncuya Çorap (%)',
        'drop2_label' => '',
        'def_drop' => 5.0,
        'def_drop2' => 0.0,
        'def_start' => 'Noel Etkinliği başladı! Noel Baba köylerde, kar yağıyor! Bambi ile çorap toplayın!',
        'def_end' => 'Noel Etkinliği sona erdi. İyi Noeller!',
        'info' => 'Noel Baba\'dan alınan Bambi Mührü (53007) yanındayken canavarlar Çorap (50010) düşürür. 5 Çorap = günde 1 kez Noel Sandığı (71144).',
      ],
      'cadilar' => [
        'label' => 'Cadılar Bayramı Etkinliği',
        'flag' => 'halloween_event',
        'drop' => 'halloween_drop_bp',
        'drop2' => 'halloween_drop2_bp',
        'extra' => ['halloween_active' => 1],
        'npc' => 'Jack Pumpkin (33008)',
        'drop_label' => 'Canavarlardan Cadılar Bayramı Kabağı (%)',
        'drop2_label' => 'Metin ve Boss\'tan Büyü Asası (%)',
        'def_drop' => 3.0,
        'def_drop2' => 20.0,
        'def_start' => 'Cadılar Bayramı başladı! Jack Pumpkin köylerde, kabak ve büyü asası toplayın!',
        'def_end' => 'Cadılar Bayramı Etkinliği sona erdi. Korkulu rüyalar!',
        'info' => 'Canavarlar 30321 Kabak, metin/boss 30322 Büyü Asası düşürür. Jack Pumpkin\'da Kabak + Büyü Asası = Cadılar Bayramı Sandığı (50215).',
      ],
      'ramazan' => [
        'label' => 'Ramazan Etkinliği',
        'flag' => 'ramadan_event',
        'drop' => 'ramadan_drop_bp',
        'drop2' => '',
        'extra' => [],
        'npc' => 'Tarihçi (33002) + Niyetli Vatandaş (33003-33007)',
        'drop_label' => 'Canavarlardan Simit (%)',
        'drop2_label' => '',
        'def_drop' => 5.0,
        'def_drop2' => 0.0,
        'def_start' => 'Ramazan Etkinliği başladı! Tarihçi ve Niyetli Vatandaşlar köylerde. Simit toplayın!',
        'def_end' => 'Ramazan Etkinliği sona erdi. Hayırlı Ramazanlar!',
        'info' => 'Simit (30315): 10 Simit = Tatlı, Bağış Tabağı + 10 Simit = İftar, İftar → Niyetli Vatandaş\'tan Bereket Sandığı. Günde 1 Bereket Meyvesi; etkinlik bitince meyve sayısına göre Siyah At.',
      ],
    ];
  }

  public function Ensure($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_sezon_etkinlik (
      skey VARCHAR(16) NOT NULL PRIMARY KEY,
      duyuru_baslat VARCHAR(160) NOT NULL DEFAULT '',
      duyuru_bitir VARCHAR(160) NOT NULL DEFAULT '',
      drop_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
      drop2_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
      aktif TINYINT(1) NOT NULL DEFAULT 0,
      started_at DATETIME NULL DEFAULT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach ($this->Defs() as $k => $d) {
      $has = $db->query('SELECT skey FROM panel_sezon_etkinlik WHERE skey = ?', [$k])->getRow();
      if (!$has) {
        $db->query('INSERT INTO panel_sezon_etkinlik (skey, duyuru_baslat, duyuru_bitir, drop_pct, drop2_pct) VALUES (?,?,?,?,?)',
          [$k, $d['def_start'], $d['def_end'], $d['def_drop'], $d['def_drop2']]);
      }
    }
  }

  /** Oyundaki gercek bayrak degerleri (db quest tablosu, dwPID=0) */
  public function LiveFlags($db): array
  {
    $names = [];
    foreach ($this->Defs() as $d) {
      $names[] = $d['flag'];
      if ($d['drop']) $names[] = $d['drop'];
      if ($d['drop2']) $names[] = $d['drop2'];
      foreach (array_keys($d['extra']) as $e) $names[] = $e;
    }
    $out = [];
    foreach (['quest', 'player.quest'] as $table) {
      try {
        $in = implode(',', array_map(function ($n) use ($db) { return $db->escape($n); }, $names));
        foreach ($db->query("SELECT szName, lValue FROM {$table} WHERE dwPID=0 AND szName IN ({$in})")->getResultArray() as $r) {
          $out[$r['szName']] = (int)$r['lValue'];
        }
        return $out;
      } catch (\Throwable $e) {
        continue;
      }
    }
    return $out;
  }

  /** Sayfa icin birlesik satirlar */
  public function Rows($db): array
  {
    $this->Ensure($db);
    $live = $this->LiveFlags($db);
    $rows = [];
    foreach ($this->Defs() as $k => $d) {
      $s = $db->query('SELECT * FROM panel_sezon_etkinlik WHERE skey = ?', [$k])->getRowArray() ?: [];
      $d['key'] = $k;
      $d['aktif'] = (int)($live[$d['flag']] ?? ($s['aktif'] ?? 0)) !== 0;
      $d['duyuru_baslat'] = $s['duyuru_baslat'] ?? $d['def_start'];
      $d['duyuru_bitir'] = $s['duyuru_bitir'] ?? $d['def_end'];
      $d['drop_pct'] = (float)($s['drop_pct'] ?? $d['def_drop']);
      $d['drop2_pct'] = (float)($s['drop2_pct'] ?? $d['def_drop2']);
      $d['started_at'] = $s['started_at'] ?? null;
      $d['live_drop_pct'] = $d['drop'] ? round(($live[$d['drop']] ?? 0) / 100, 2) : 0;
      $d['live_drop2_pct'] = $d['drop2'] ? round(($live[$d['drop2']] ?? 0) / 100, 2) : 0;
      $rows[] = $d;
    }
    return $rows;
  }

  public function Clean(string $s, int $max = 120): string
  {
    $s = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max) : substr($s, 0, $max);
  }

  public function Pct($v): float
  {
    $f = (float)str_replace(',', '.', (string)$v);
    return max(0.0, min(100.0, round($f, 2)));
  }

  /** Oyun istemcisi icin CP1254 */
  public function Enc(string $utf8): string
  {
    $map = ['—' => '-', '–' => '-', '“' => '"', '”' => '"', '’' => "'", '‘' => "'"];
    $s = strtr($utf8, $map);
    if (function_exists('iconv')) {
      $e = @iconv('UTF-8', 'CP1254//TRANSLIT//IGNORE', $s);
      if ($e !== false && $e !== '') return $e;
    }
    return $s;
  }

  private function DbFlag($db, string $name, int $val)
  {
    foreach (['quest', 'player.quest'] as $table) {
      try {
        $n = $db->escape($name);
        $row = $db->query("SELECT lValue FROM {$table} WHERE dwPID=0 AND szName={$n} LIMIT 1")->getRowArray();
        if ($row) $db->query("UPDATE {$table} SET lValue={$val} WHERE dwPID=0 AND szName={$n}");
        else $db->query("INSERT INTO {$table} (dwPID, szName, lValue) VALUES (0, {$n}, {$val})");
        return true;
      } catch (\Throwable $e) {
        continue;
      }
    }
    return false;
  }

  /** Ayarlari kaydeder (bayrak gondermez) */
  public function SaveSettings($db, string $key, array $in): void
  {
    $this->Ensure($db);
    $d = $this->Defs()[$key];
    $db->query('UPDATE panel_sezon_etkinlik SET duyuru_baslat=?, duyuru_bitir=?, drop_pct=?, drop2_pct=? WHERE skey=?', [
      $this->Clean((string)($in['duyuru_baslat'] ?? $d['def_start']), 120),
      $this->Clean((string)($in['duyuru_bitir'] ?? $d['def_end']), 120),
      $this->Pct($in['drop_pct'] ?? $d['def_drop']),
      $d['drop2'] ? $this->Pct($in['drop2_pct'] ?? $d['def_drop2']) : 0,
      $key,
    ]);
  }

  /**
   * Etkinligi baslatir / bitirir ya da (aktifse) drop oranlarini canli gunceller.
   * @param string $action baslat | bitir | kaydet
   */
  public function Apply($db, string $key, string $action, array $in, bool $announce = true): array
  {
    $defs = $this->Defs();
    if (!isset($defs[$key])) return ['ok' => false, 'msg' => 'Geçersiz etkinlik'];
    $d = $defs[$key];
    $this->SaveSettings($db, $key, $in);
    $row = $db->query('SELECT * FROM panel_sezon_etkinlik WHERE skey = ?', [$key])->getRowArray();

    $live = $this->LiveFlags($db);
    $isOn = (int)($live[$d['flag']] ?? 0) !== 0;
    if ($action === 'kaydet') {
      if (!$isOn) return ['ok' => true, 'msg' => 'Ayarlar kaydedildi (etkinlik kapalı; başlatınca uygulanır).', 'aktif' => false];
      $on = true; // canli drop guncelle
    } else {
      $on = ($action === 'baslat');
    }

    $dropBp = (int)round((float)$row['drop_pct'] * 100);
    $drop2Bp = (int)round((float)$row['drop2_pct'] * 100);

    $sets = [];
    if ($on) {
      $sets[] = [$d['drop'], $dropBp];
      if ($d['drop2']) $sets[] = [$d['drop2'], $drop2Bp];
      foreach ($d['extra'] as $f => $v) $sets[] = [$f, (int)$v];
      if ($action !== 'kaydet') $sets[] = [$d['flag'], 1];   // ana bayrak en sonda: NPC spawn tum ayarlarla
    } else {
      $sets[] = [$d['flag'], 0];                              // ana bayrak ilk: NPC aninda silinir
      $sets[] = [$d['drop'], 0];
      if ($d['drop2']) $sets[] = [$d['drop2'], 0];
      foreach ($d['extra'] as $f => $v) $sets[] = [$f, 0];
    }

    $oyun = new \App\Libraries\OyunKomut();
    $fail = [];
    foreach ($sets as [$f, $v]) {
      $r = $oyun->EventFlag($f, (int)$v);
      $this->DbFlag($db, $f, (int)$v); // kalicilik / yedek
      if (empty($r['ok'])) $fail[] = $f . ': ' . ($r['detail'] ?? 'hata');
    }

    if ($action !== 'kaydet') {
      if ($on) $db->query('UPDATE panel_sezon_etkinlik SET aktif=1, started_at=NOW() WHERE skey=?', [$key]);
      else $db->query('UPDATE panel_sezon_etkinlik SET aktif=0 WHERE skey=?', [$key]);
    }

    $noticeMsg = '';
    if ($announce && $action !== 'kaydet') {
      $text = $on ? (string)$row['duyuru_baslat'] : (string)$row['duyuru_bitir'];
      if (trim($text) !== '') {
        $n = $oyun->Notice($this->Enc($this->Clean($text, 120)), false);
        $noticeMsg = !empty($n['ok']) ? ' Duyuru gönderildi.' : ' (Duyuru gönderilemedi.)';
      }
    }

    if ($fail) {
      return [
        'ok' => false,
        'msg' => 'Oyuna anlık iletilemedi (' . implode('; ', $fail) . '). Ayar veritabanına yazıldı; sunucu yeniden başlayınca uygulanır.' . $noticeMsg,
        'aktif' => $on,
      ];
    }
    $msg = ($action === 'kaydet')
      ? 'Drop oranları canlı güncellendi.'
      : ($on ? $d['label'] . ' başlatıldı: NPC\'ler 1. köylerde belirdi.' : $d['label'] . ' bitirildi: NPC\'ler kaldırıldı.');
    return ['ok' => true, 'msg' => $msg . $noticeMsg, 'aktif' => $on];
  }

  // ---- NPC konumlari (oyun ici koordinat; bayrak adi: np_<vnum>_<harita>_<x|y>) ----

  /** 1. koy haritalari: 1 Shinsoo, 21 Chunjo, 41 Jinno */
  public function Villages(): array
  {
    return [1 => 'Shinsoo', 21 => 'Chunjo', 41 => 'Jinno'];
  }

  /** Harita taban koordinatlari (konum alma yardimcisi icin) */
  private function MapBase(int $map): ?array
  {
    $b = [1 => [469300, 964200], 21 => [55700, 157900], 41 => [958300, 255100]];
    return $b[$map] ?? null;
  }

  /** @return array<string,list<array{vnum:int,name:string,def:array<int,array{0:int,1:int}>}>> */
  public function NpcDefs(): array
  {
    $mk = function (int $vnum, string $name, array $x, array $y) {
      return ['vnum' => $vnum, 'name' => $name, 'def' => [1 => [$x[0], $y[0]], 21 => [$x[1], $y[1]], 41 => [$x[2], $y[2]]]];
    };
    return [
      'ramazan' => [
        $mk(33002, 'Tarihçi', [608, 596, 357], [617, 610, 743]),
        $mk(33003, 'Niyetli Vatandaş 1', [619, 564, 344], [701, 613, 723]),
        $mk(33004, 'Niyetli Vatandaş 2', [697, 699, 443], [580, 658, 733]),
        $mk(33005, 'Niyetli Vatandaş 3', [646, 613, 428], [515, 715, 651]),
        $mk(33006, 'Niyetli Vatandaş 4', [554, 635, 303], [550, 539, 587]),
        $mk(33007, 'Niyetli Vatandaş 5', [702, 529, 456], [629, 547, 673]),
      ],
      'paskalya' => [$mk(30129, 'Paskalya Tavşanı', [615, 598, 318], [626, 673, 637])],
      'noel' => [
        $mk(20031, 'Noel Baba', [623, 606, 326], [618, 665, 629]),
        $mk(20032, 'Noel Ağacı', [607, 590, 310], [618, 665, 629]),
      ],
      'cadilar' => [$mk(33008, 'Jack Pumpkin', [628, 611, 331], [623, 670, 634])],
    ];
  }

  /** Kayitli (oyundaki) konumlar: [vnum][map] => [x,y] (0 = varsayilan) */
  public function NpcLive($db): array
  {
    $out = [];
    foreach (['quest', 'player.quest'] as $table) {
      try {
        foreach ($db->query("SELECT szName, lValue FROM {$table} WHERE dwPID=0 AND szName LIKE 'np\\_%'")->getResultArray() as $r) {
          if (preg_match('/^np_(\d+)_(\d+)_([xy])$/', $r['szName'], $m)) {
            $out[(int)$m[1]][(int)$m[2]][$m[3] === 'x' ? 0 : 1] = (int)$r['lValue'];
          }
        }
        return $out;
      } catch (\Throwable $e) {
        continue;
      }
    }
    return $out;
  }

  /** Sayfa icin: etkinlik anahtari => NPC listesi (guncel x,y ile) */
  public function NpcRows($db): array
  {
    $live = $this->NpcLive($db);
    $res = [];
    foreach ($this->NpcDefs() as $key => $list) {
      foreach ($list as $n) {
        $pos = [];
        foreach ($n['def'] as $map => $d) {
          $x = $live[$n['vnum']][$map][0] ?? 0;
          $y = $live[$n['vnum']][$map][1] ?? 0;
          $pos[$map] = ['x' => $x > 0 ? $x : $d[0], 'y' => $y > 0 ? $y : $d[1], 'def' => ($x <= 0 || $y <= 0)];
        }
        $n['pos'] = $pos;
        $res[$key][] = $n;
      }
    }
    return $res;
  }

  /**
   * NPC konumlarini kaydeder ve oyuna uygular.
   * @param array $posIn [vnum][map] => ['x'=>..,'y'=>..]   (bos/0 = varsayilana don)
   */
  public function NpcSave($db, string $key, array $posIn, bool $reset = false): array
  {
    $defs = $this->NpcDefs();
    if (!isset($defs[$key])) return ['ok' => false, 'msg' => 'Geçersiz etkinlik'];
    $pairs = [];
    foreach ($defs[$key] as $n) {
      foreach (array_keys($n['def']) as $map) {
        $x = $reset ? 0 : (int)($posIn[$n['vnum']][$map]['x'] ?? 0);
        $y = $reset ? 0 : (int)($posIn[$n['vnum']][$map]['y'] ?? 0);
        if (!$reset && ($x < 1 || $x > 1500 || $y < 1 || $y > 1500)) {
          return ['ok' => false, 'msg' => $n['name'] . ' / ' . ($this->Villages()[$map] ?? $map) . ': koordinat 1-1500 arasında olmalı'];
        }
        $pairs[] = ['np_' . $n['vnum'] . '_' . $map . '_x', $x];
        $pairs[] = ['np_' . $n['vnum'] . '_' . $map . '_y', $y];
      }
    }
    $pairs[] = ['np_apply', (time() % 2000000000)];
    foreach ($pairs as [$f, $v]) $this->DbFlag($db, $f, (int)$v);
    $r = (new \App\Libraries\OyunKomut())->EventFlags($pairs);
    if (!$r['ok']) {
      return ['ok' => false, 'msg' => 'Oyuna anlık iletilemedi (' . $r['detail'] . '). Konumlar veritabanına yazıldı; sunucu yeniden başlayınca uygulanır.'];
    }
    return ['ok' => true, 'msg' => $reset ? 'Varsayılan konumlara dönüldü; NPC\'ler taşındı.' : 'Konumlar kaydedildi; açık etkinlikteki NPC\'ler yeni yerine taşındı.'];
  }

  /** Karakterin bulundugu koyde oyun ici koordinati: [ok,map,x,y] */
  public function CharPos($db, string $name): array
  {
    $name = trim($name);
    if ($name === '') return ['ok' => false, 'msg' => 'Karakter adı gir'];
    $row = $db->query('SELECT map_index, x, y FROM player.player WHERE name = ? LIMIT 1', [$name])->getRowArray();
    if (!$row) return ['ok' => false, 'msg' => 'Karakter bulunamadı'];
    $map = (int)$row['map_index'];
    $base = $this->MapBase($map);
    if (!$base) return ['ok' => false, 'msg' => 'Karakter 1. köylerin (1/21/41) dışında (harita ' . $map . ')'];
    return [
      'ok' => true, 'map' => $map,
      'x' => (int)round(((int)$row['x'] - $base[0]) / 100),
      'y' => (int)round(((int)$row['y'] - $base[1]) / 100),
    ];
  }
}
