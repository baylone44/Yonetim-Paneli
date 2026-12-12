<?php
namespace App\Models;

use CodeIgniter\Model;

/**
 * Isinlanma Yuzugu (item 40001, sunucuda teleport.lua / quest tpring).
 *
 * Veri: panel_teleport_ring_* (MySQL, metin2 baglantisi).
 *   cat  = kategori (Koyler, Zindanlar ...)
 *   map  = isinlanma noktasi (harita, koordinat, seviye, yang, gerekli esya)
 *   link = noktanin kategorideki yeri (sira + aktif/pasif)
 * Cikti: BuildQuest() -> teleport.lua icindeki panel blogu (UTF-8; sunucuya latin5 gider).
 * Sunucu: panel_tring.py (FreeBSD kontrol API) yedekler, yazar, qc ile derler;
 *         ardindan panel RELOAD q gonderir.
 */
class IsinlanmaYuzugu_model extends Model
{
  const QUEST_NAME = 'tpring';

  private static $ready = false;

  // ------------------------------------------------------------------ tablolar

  public function EnsureTables($db): void
  {
    if (self::$ready) return;
    $db->query("CREATE TABLE IF NOT EXISTS panel_teleport_ring_settings (
      id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
      item_vnum INT UNSIGNED NOT NULL DEFAULT 40001,
      npc_vnum INT UNSIGNED NOT NULL DEFAULT 9012,
      min_level_global INT UNSIGNED NOT NULL DEFAULT 1,
      sync_token VARCHAR(64) NOT NULL DEFAULT '',
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS panel_teleport_ring_cat (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      title VARCHAR(64) NOT NULL,
      sort_order INT NOT NULL DEFAULT 0,
      aktif TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS panel_teleport_ring_map (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      title VARCHAR(64) NOT NULL,
      min_level INT UNSIGNED NOT NULL DEFAULT 1,
      max_level INT UNSIGNED NOT NULL DEFAULT 99,
      yang INT UNSIGNED NOT NULL DEFAULT 0,
      x1 INT NOT NULL DEFAULT 0, y1 INT NOT NULL DEFAULT 0,
      x2 INT NOT NULL DEFAULT 0, y2 INT NOT NULL DEFAULT 0,
      x3 INT NOT NULL DEFAULT 0, y3 INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->query("CREATE TABLE IF NOT EXISTS panel_teleport_ring_link (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      cat_id INT UNSIGNED NOT NULL,
      map_id INT UNSIGNED NOT NULL,
      sort_order INT NOT NULL DEFAULT 0,
      aktif TINYINT(1) NOT NULL DEFAULT 1,
      UNIQUE KEY uq_cat_map (cat_id, map_id),
      KEY idx_cat (cat_id),
      KEY idx_map (map_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $add = [
      ['panel_teleport_ring_map', 'map_name', "VARCHAR(64) NOT NULL DEFAULT ''"],
      ['panel_teleport_ring_map', 'item_vnum', 'INT UNSIGNED NOT NULL DEFAULT 0'],
      ['panel_teleport_ring_map', 'item_count', 'INT UNSIGNED NOT NULL DEFAULT 1'],
      ['panel_teleport_ring_settings', 'pushed_sha', "VARCHAR(40) NOT NULL DEFAULT ''"],
      ['panel_teleport_ring_settings', 'pushed_at', 'DATETIME NULL DEFAULT NULL'],
    ];
    foreach ($add as [$t, $c, $def]) {
      try {
        if (!$db->fieldExists($c, $t)) $db->query("ALTER TABLE {$t} ADD COLUMN {$c} {$def}");
      } catch (\Throwable $e) { log_message('error', 'IsinlanmaYuzugu ALTER: ' . $e->getMessage()); }
    }

    $row = $db->table('panel_teleport_ring_settings')->where('id', 1)->get()->getRow();
    if (!$row) {
      $db->table('panel_teleport_ring_settings')->insert(['id' => 1, 'item_vnum' => 40001]);
    } elseif (in_array((int)$row->item_vnum, [70058, 76042], true)) {
      // gercek yuzuk: 40001 (teleport.lua, quest tpring)
      $db->table('panel_teleport_ring_settings')->where('id', 1)->update(['item_vnum' => 40001]);
    }

    self::$ready = true;
    if ((int)$db->table('panel_teleport_ring_cat')->countAllResults() === 0
      && (int)$db->table('panel_teleport_ring_map')->countAllResults() === 0) {
      $this->importOriginalData($db);
    }
  }

  /**
   * Sunucudaki gercek menu (teleport.lua zone()/altmenu() tablolari, Aralik 2026).
   * [kategori, harita index, ad, min, max, x, y]  (x/y mutlak pc.warp)
   */
  private function realMenu(): array
  {
    $v = [
      ['Köyler', 1, 'Kırmızı 1.Köy', 1, 130, 469300, 964200],
      ['Köyler', 3, 'Kırmızı 2.Köy', 1, 130, 360800, 877600],
      ['Köyler', 21, 'Sarı 1.Köy', 1, 130, 55700, 157900],
      ['Köyler', 23, 'Sarı 2.Köy', 1, 130, 138500, 234900],
      ['Köyler', 41, 'Mavi 1.Köy', 1, 130, 969600, 278400],
      ['Köyler', 43, 'Mavi 2.Köy', 1, 130, 873100, 242600],
      ['Vadi (25-99)', 64, 'Vadi (25-99)', 25, 99, 1079400, 1089900],
      ['Yongbi Çölü (25-99)', 63, 'Yongbi Çölü (25-99)', 25, 99, 296700, 547300],
      ['Sohan Dağı (40-99)', 61, 'Sohan Dağı (40-99)', 40, 99, 436400, 215600],
      ['Tapınak (40-99)', 65, 'Tapınak (40-99)', 40, 99, 553600, 143600],
      ['Şeytan Kulesi (40-99)', 66, 'Şeytan Kulesi (40-99)', 40, 99, 590500, 110500],
      ['Catacomb (75-99)', 72, 'Catacomb (75-99)', 75, 99, 591100, 99300],
      ['Örümcek Zindanı (30-99)', 104, 'Örümcek Zindanı (30-99)', 30, 99, 59800, 497300],
      ['Doyum Paper (55-99)', 62, 'Doyum Paper (55-99)', 55, 99, 602000, 687400],
      ['Devler Diyarı (60-99)', 70, 'Devler Diyarı (60-99)', 60, 99, 829900, 763300],
      ['Hayalet Orman (60-99)', 67, 'Hayalet Orman (60-99)', 60, 99, 288700, 5700],
      ['Kızıl Orman (65-99)', 68, 'Kızıl Orman (65-99)', 65, 99, 1120100, 70500],
      ['Sürgün Mağarası (75-99)', 72, 'Sürgün Mağarası (75-99)', 75, 99, 1028000, 1144700],
    ];
    return $v;
  }

  private function importOriginalData($db): array
  {
    // eski veriyi sil (yedek tablolar: panel_teleport_ring_*_bak)
    $stamp = date('Ymd_His');
    foreach (['cat', 'map', 'link'] as $t) {
      try { $db->query("CREATE TABLE IF NOT EXISTS panel_teleport_ring_{$t}_bak_{$stamp} AS SELECT * FROM panel_teleport_ring_{$t}"); } catch (\Throwable $e) {}
    }
    foreach (['link', 'map', 'cat'] as $t) {
      try { $db->table("panel_teleport_ring_{$t}")->truncate(); }
      catch (\Throwable $e) { $db->query("DELETE FROM panel_teleport_ring_{$t}"); }
    }
    $cat = $this->MapCatalog();
    $byIndex = [];
    foreach ($cat['maps'] as $m) if ($m['index'] !== null && !isset($byIndex[(int)$m['index']])) $byIndex[(int)$m['index']] = $m['name'];

    $catIds = []; $ci = 1; $n = 0; $si = [];
    foreach ($this->realMenu() as [$catTitle, $mapIndex, $title, $lo, $hi, $x, $y]) {
      if (!isset($catIds[$catTitle])) {
        $db->table('panel_teleport_ring_cat')->insert(['title' => $catTitle, 'sort_order' => $ci * 10, 'aktif' => 1]);
        $catIds[$catTitle] = (int)$db->insertID(); $ci++; $si[$catTitle] = 1;
      }
      $db->table('panel_teleport_ring_map')->insert([
        'title' => $title, 'min_level' => $lo, 'max_level' => $hi, 'yang' => 0,
        'map_name' => '',   // pc.warp koordinatindan otomatik eslesir (giris noktasi baska haritada olabilir)
        'x1' => $x, 'y1' => $y, 'x2' => $x, 'y2' => $y, 'x3' => $x, 'y3' => $y,
      ]);
      $db->table('panel_teleport_ring_link')->insert([
        'cat_id' => $catIds[$catTitle], 'map_id' => (int)$db->insertID(), 'sort_order' => $si[$catTitle]++ * 10, 'aktif' => 1,
      ]);
      $n++;
    }
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => "Sunucudaki mevcut menü yüklendi ($n nokta, " . count($catIds) . ' kategori). Eski veri yedek tablolara alındı.'];
  }

  public function ImportOriginal($db): array
  {
    $this->EnsureTables($db);
    return $this->importOriginalData($db);
  }

  public function touchSettings($db): void
  {
    try { $db->table('panel_teleport_ring_settings')->where('id', 1)->update(['updated_at' => date('Y-m-d H:i:s')]); }
    catch (\Throwable $e) {}
  }

  public function GetSettings($db)
  {
    $this->EnsureTables($db);
    return $db->table('panel_teleport_ring_settings')->where('id', 1)->get()->getRow();
  }

  public function SaveItemVnum(int $vnum, $db): array
  {
    $this->EnsureTables($db);
    if ($vnum < 1) return ['ok' => false, 'msg' => 'Geçersiz eşya kodu'];
    $db->table('panel_teleport_ring_settings')->where('id', 1)->update(['item_vnum' => $vnum]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Yüzük eşya kodu kaydedildi'];
  }

  // ------------------------------------------------------------------ harita katalogu

  /**
   * Harita Yonetimi'nin harita listesi (ad, gorsel, boyut, taban koordinat).
   * Sunucu API'sinden gelir; 10 dk onbellek.
   * @return array{maps:array,error:?string}
   */
  public function MapCatalog(bool $force = false): array
  {
    $file = WRITEPATH . 'cache/tring_maps.json';
    if (!$force && is_file($file) && time() - filemtime($file) < 600) {
      $c = json_decode((string)file_get_contents($file), true);
      if (is_array($c) && $c) return ['maps' => $c, 'error' => null];
    }
    $res = model('HaritaYonetimi_model')->Liste();
    if (empty($res['ok']) || empty($res['maps'])) {
      if (is_file($file)) {
        $c = json_decode((string)file_get_contents($file), true);
        if (is_array($c)) return ['maps' => $c, 'error' => 'Sunucudan güncel harita listesi alınamadı (eski liste gösteriliyor)'];
      }
      return ['maps' => [], 'error' => $res['error'] ?? 'Harita listesi alınamadı'];
    }
    $out = [];
    foreach ($res['maps'] as $m) {
      if (empty($m['name']) || empty($m['size']) || empty($m['base'])) continue;
      $out[] = [
        'name' => (string)$m['name'],
        'index' => $m['index'] ?? null,
        'title' => ($m['title'] ?? null) ?: $m['name'],
        'image' => $m['image'] ?? null,
        'w' => (int)$m['size'][0] * 256,   // oyun koordinati (x100 = cm)
        'h' => (int)$m['size'][1] * 256,
        'bx' => (int)$m['base'][0],
        'by' => (int)$m['base'][1],
      ];
    }
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
    @file_put_contents($file, json_encode($out, JSON_UNESCAPED_UNICODE));
    return ['maps' => $out, 'error' => null];
  }

  /** Mutlak pc.warp koordinatindan harita bul (gorselli + indexli olan tercih edilir). */
  private function detectMap(int $ax, int $ay, array $maps): ?array
  {
    $best = null;
    foreach ($maps as $m) {
      if ($ax < $m['bx'] || $ay < $m['by'] || $ax >= $m['bx'] + $m['w'] * 100 || $ay >= $m['by'] + $m['h'] * 100) continue;
      $score = ($m['image'] ? 2 : 0) + ($m['index'] !== null ? 1 : 0);
      if ($best === null || $score > $best[0] || ($score === $best[0] && ($m['index'] ?? 99999) < ($best[1]['index'] ?? 99999))) {
        $best = [$score, $m];
      }
    }
    return $best ? $best[1] : null;
  }

  /** map_name'i bos olan noktalari koordinattan eslestir (bir kez). */
  private function fillMapNames($db, array $maps): void
  {
    if (!$maps) return;
    $rows = $db->query("SELECT id, x1, y1 FROM panel_teleport_ring_map WHERE map_name = ''")->getResult();
    foreach ($rows as $r) {
      $m = $this->detectMap((int)$r->x1, (int)$r->y1, $maps);
      $db->table('panel_teleport_ring_map')->where('id', $r->id)->update(['map_name' => $m ? $m['name'] : '-']);
    }
  }

  // ------------------------------------------------------------------ okuma

  /** Arayuzun tek kaynagi: kategoriler + noktalar (+ harita/esya bilgisi). */
  public function Snapshot($db): array
  {
    $this->EnsureTables($db);
    $cat = $this->MapCatalog();
    $this->fillMapNames($db, $cat['maps']);
    $byName = [];
    foreach ($cat['maps'] as $m) $byName[$m['name']] = $m;

    $cats = $db->table('panel_teleport_ring_cat')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
    $rows = $db->query("SELECT l.id AS link_id, l.cat_id, l.sort_order, l.aktif, m.id AS map_id, m.title, m.min_level, m.max_level,
        m.yang, m.x1, m.y1, m.map_name, m.item_vnum, m.item_count
      FROM panel_teleport_ring_link l INNER JOIN panel_teleport_ring_map m ON m.id = l.map_id
      ORDER BY l.sort_order ASC, l.id ASC")->getResultArray();

    $set = $this->GetSettings($db);
    $ringVnum = (int)($set->item_vnum ?? 40001);
    $vnums = [$ringVnum];
    foreach ($rows as $r) if ((int)$r['item_vnum'] > 0) $vnums[] = (int)$r['item_vnum'];
    $items = $vnums ? model('Yukseltme_model')->EsyaBilgi(\Config\Database::connect('metin2'), $vnums) : [];

    $points = [];
    foreach ($rows as $r) {
      $m = $byName[$r['map_name']] ?? null;
      $ax = (int)$r['x1']; $ay = (int)$r['y1'];
      $it = (int)$r['item_vnum'] > 0 ? ($items[(int)$r['item_vnum']] ?? ['vnum' => (int)$r['item_vnum'], 'ad' => '', 'ikon' => '']) : null;
      $points[] = [
        'link_id' => (int)$r['link_id'], 'cat_id' => (int)$r['cat_id'], 'map_id' => (int)$r['map_id'],
        'aktif' => (int)$r['aktif'], 'title' => $r['title'],
        'min' => (int)$r['min_level'], 'max' => (int)$r['max_level'], 'yang' => (int)$r['yang'],
        'ax' => $ax, 'ay' => $ay,
        'map_name' => $m ? $m['name'] : '', 'map_title' => $m ? $m['title'] : '', 'map_image' => $m ? $m['image'] : null,
        // oyunda gorunen koordinat (harita tabanina gore)
        'x' => $m ? (int)round(($ax - $m['bx']) / 100) : (int)round($ax / 100),
        'y' => $m ? (int)round(($ay - $m['by']) / 100) : (int)round($ay / 100),
        'item' => $it ? ['vnum' => (int)$it['vnum'], 'ad' => $it['ad'], 'ikon' => $it['ikon'], 'adet' => max(1, (int)$r['item_count'])] : null,
      ];
    }
    $this->attachSafety($points);
    $out = [
      'ring' => $items[$ringVnum] ?? null,
      'cats' => array_map(function ($c) {
        return ['id' => (int)$c['id'], 'title' => $c['title'], 'aktif' => (int)$c['aktif']];
      }, $cats),
      'points' => $points,
      'maps' => $cat['maps'],
      'maps_error' => $cat['error'],
      'item_vnum' => (int)($set->item_vnum ?? 40001),
      'pushed_at' => $set->pushed_at ?? null,
    ];
    $out['dirty'] = $this->QuestSha($db, $out) !== (string)($set->pushed_sha ?? '');
    return $out;
  }

  // ------------------------------------------------------------------ kategori

  public function AddCat(string $title, $db): array
  {
    $title = trim($title);
    if ($title === '') return ['ok' => false, 'msg' => 'Kategori adı zorunlu'];
    $max = (int)($db->query('SELECT MAX(sort_order) m FROM panel_teleport_ring_cat')->getRow()->m ?? 0);
    $db->table('panel_teleport_ring_cat')->insert(['title' => mb_substr($title, 0, 64), 'sort_order' => $max + 10, 'aktif' => 1]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Kategori eklendi', 'id' => (int)$db->insertID()];
  }

  public function RenameCat(int $id, string $title, $db): array
  {
    $title = trim($title);
    if ($title === '') return ['ok' => false, 'msg' => 'İsim zorunlu'];
    $db->table('panel_teleport_ring_cat')->where('id', $id)->update(['title' => mb_substr($title, 0, 64)]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Kategori güncellendi'];
  }

  public function DelCat(int $id, $db): array
  {
    $mapIds = array_column($db->table('panel_teleport_ring_link')->select('map_id')->where('cat_id', $id)->get()->getResultArray(), 'map_id');
    $db->table('panel_teleport_ring_link')->where('cat_id', $id)->delete();
    $this->pruneMaps($db, $mapIds);
    $db->table('panel_teleport_ring_cat')->where('id', $id)->delete();
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Kategori silindi'];
  }

  public function ReorderCats(array $ids, $db): array
  {
    foreach (array_values($ids) as $i => $id) {
      if ((int)$id > 0) $db->table('panel_teleport_ring_cat')->where('id', (int)$id)->update(['sort_order' => ($i + 1) * 10]);
    }
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Kategori sırası kaydedildi'];
  }

  /** Kategoriyi aktif/pasif yapar (noktalarin kendi durumuna dokunmaz). */
  public function CatToggle(int $id, bool $on, $db): array
  {
    $db->table('panel_teleport_ring_cat')->where('id', $id)->update(['aktif' => $on ? 1 : 0]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => $on ? 'Kategori aktif' : 'Kategori pasif (bakımda)'];
  }

  // ------------------------------------------------------------------ nokta

  private function pruneMaps($db, array $mapIds): void
  {
    foreach (array_unique(array_map('intval', $mapIds)) as $mid) {
      if ($mid > 0 && !$db->table('panel_teleport_ring_link')->where('map_id', $mid)->countAllResults()) {
        $db->table('panel_teleport_ring_map')->where('id', $mid)->delete();
      }
    }
  }

  /** Harita adi + oyun ici X/Y -> mutlak pc.warp koordinati. */
  private function toAbs(string $mapName, int $x, int $y, $db): ?array
  {
    $cat = $this->MapCatalog();
    foreach ($cat['maps'] as $m) {
      if ($m['name'] === $mapName) {
        if ($x < 0 || $y < 0 || $x > $m['w'] || $y > $m['h']) return null;
        return [$m['bx'] + $x * 100, $m['by'] + $y * 100];
      }
    }
    return null;
  }

  private function pointFields(array $d, $db): array
  {
    $title = trim((string)($d['title'] ?? ''));
    if ($title === '') return ['err' => 'Nokta adı zorunlu'];
    $mapName = trim((string)($d['map_name'] ?? ''));
    $x = (int)($d['x'] ?? 0); $y = (int)($d['y'] ?? 0);
    $warn = null;
    if ($mapName !== '') {
      $abs = $this->toAbs($mapName, $x, $y, $db);
      if (!$abs) return ['err' => 'Koordinat harita sınırları dışında'];
      [$ax, $ay] = $abs;
      $w = $this->WalkCheck($mapName, $ax, $ay, true);
      if (!empty($w['ok']) && (empty($w['inside']) || empty($w['walkable']))) {
        $hint = '';
        if (!empty($w['snapped'])) {
          $sx = (int)round(($w['snapped']['x'] - $abs[0]) / 100) + $x;
          $sy = (int)round(($w['snapped']['y'] - $abs[1]) / 100) + $y;
          $hint = " En yakın güvenli nokta: X $sx, Y $sy.";
        }
        return ['err' => 'Bu nokta oyunda yürünemeyen bir yere denk geliyor (engel/bina/dağ); oyuncu burada takılır veya oyundan atılabilir.' . $hint];
      }
      if (empty($w['ok'])) $warn = 'Yürünebilirlik kontrolü yapılamadı: ' . ($w['error'] ?? 'sunucuya ulaşılamadı');
    } else {
      // haritasiz: X/Y mutlak/100 (pc.warp)
      $ax = $x * 100; $ay = $y * 100;
      if ($ax <= 0 && $ay <= 0) return ['err' => 'Harita seçin veya koordinat girin'];
    }
    $min = max(1, (int)($d['min_level'] ?? 1));
    $max = max($min, (int)($d['max_level'] ?? 120));
    $iv = max(0, (int)($d['item_vnum'] ?? 0));
    return ['warn' => $warn, 'row' => [
      'title' => mb_substr($title, 0, 64), 'map_name' => $mapName === '' ? '-' : $mapName,
      'min_level' => $min, 'max_level' => min($max, 250),
      'yang' => max(0, min(2000000000, (int)($d['yang'] ?? 0))),
      'item_vnum' => $iv, 'item_count' => $iv > 0 ? max(1, min(200, (int)($d['item_count'] ?? 1))) : 1,
      'x1' => $ax, 'y1' => $ay, 'x2' => $ax, 'y2' => $ay, 'x3' => $ax, 'y3' => $ay,
    ]];
  }

  /** link_id>0 ise duzenler, degilse cat_id kategorisine ekler. */
  public function SavePoint(int $linkId, int $catId, array $d, $db): array
  {
    $this->EnsureTables($db);
    $f = $this->pointFields($d, $db);
    if (isset($f['err'])) return ['ok' => false, 'msg' => $f['err']];
    if ($linkId > 0) {
      $link = $db->table('panel_teleport_ring_link')->where('id', $linkId)->get()->getRow();
      if (!$link) return ['ok' => false, 'msg' => 'Nokta bulunamadı'];
      $db->table('panel_teleport_ring_map')->where('id', $link->map_id)->update($f['row']);
      if ($catId > 0 && $catId !== (int)$link->cat_id) {
        $db->table('panel_teleport_ring_link')->where('id', $linkId)->update(['cat_id' => $catId, 'sort_order' => $this->nextOrder($db, $catId)]);
      }
      $this->touchSettings($db);
      return ['ok' => true, 'msg' => 'Nokta güncellendi', 'warning' => $f['warn']];
    }
    if (!$db->table('panel_teleport_ring_cat')->where('id', $catId)->countAllResults()) return ['ok' => false, 'msg' => 'Kategori seçin'];
    $db->table('panel_teleport_ring_map')->insert($f['row']);
    $mid = (int)$db->insertID();
    $db->table('panel_teleport_ring_link')->insert(['cat_id' => $catId, 'map_id' => $mid, 'sort_order' => $this->nextOrder($db, $catId), 'aktif' => 1]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Nokta eklendi', 'id' => (int)$db->insertID(), 'warning' => $f['warn']];
  }

  private function nextOrder($db, int $catId): int
  {
    return ((int)($db->query('SELECT MAX(sort_order) m FROM panel_teleport_ring_link WHERE cat_id = ?', [$catId])->getRow()->m ?? 0)) + 10;
  }

  public function CopyPoint(int $linkId, $db): array
  {
    $link = $db->table('panel_teleport_ring_link')->where('id', $linkId)->get()->getRow();
    if (!$link) return ['ok' => false, 'msg' => 'Nokta bulunamadı'];
    $map = $db->table('panel_teleport_ring_map')->where('id', $link->map_id)->get()->getRowArray();
    unset($map['id'], $map['created_at']);
    $map['title'] = mb_substr($map['title'], 0, 56) . ' (kopya)';
    $db->table('panel_teleport_ring_map')->insert($map);
    $mid = (int)$db->insertID();
    $db->table('panel_teleport_ring_link')->insert([
      'cat_id' => $link->cat_id, 'map_id' => $mid, 'sort_order' => (int)$link->sort_order + 1, 'aktif' => 0,
    ]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Kopyalandı (pasif olarak eklendi, düzenleyip aktif edin)'];
  }

  public function DelPoint(int $linkId, $db): array
  {
    $link = $db->table('panel_teleport_ring_link')->where('id', $linkId)->get()->getRow();
    if (!$link) return ['ok' => false, 'msg' => 'Nokta bulunamadı'];
    $db->table('panel_teleport_ring_link')->where('id', $linkId)->delete();
    $this->pruneMaps($db, [$link->map_id]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Nokta silindi'];
  }

  public function TogglePoint(int $linkId, bool $on, $db): array
  {
    $this->EnsureTables($db);
    if ($linkId <= 0 || !$db->table('panel_teleport_ring_link')->where('id', $linkId)->countAllResults()) {
      return ['ok' => false, 'msg' => 'Nokta bulunamadı (sayfayı yenileyin)'];
    }
    $db->table('panel_teleport_ring_link')->where('id', $linkId)->update(['aktif' => $on ? 1 : 0]);
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => $on ? 'Nokta aktif' : 'Nokta pasif (bakımda)'];
  }

  /** {kategori_id: [link_id,...]}: noktalari kategoriler arasi tasir ve sirayi yazar. */
  public function OrderPoints(array $orders, $db): array
  {
    foreach ($orders as $catId => $ids) {
      $catId = (int)$catId;
      if ($catId <= 0 || !is_array($ids)) continue;
      foreach (array_values($ids) as $i => $lid) {
        if ((int)$lid > 0) $db->table('panel_teleport_ring_link')->where('id', (int)$lid)->update(['cat_id' => $catId, 'sort_order' => ($i + 1) * 10]);
      }
    }
    $this->touchSettings($db);
    return ['ok' => true, 'msg' => 'Sıra kaydedildi'];
  }

  // ------------------------------------------------------------------ quest uretimi

  private function lua(string $s): string
  {
    $s = str_replace(["\\", '"', "\r", "\n", "\t"], ["\\\\", '\\"', ' ', ' ', ' '], $s);
    return $s;
  }

  private function menuLabel(array $p): string
  {
    $t = $p['title'];
    if (!preg_match('/lv\.?\s*\d/i', $t) && ($p['min'] > 1 || $p['max'] < 120)) {
      $t .= ' (Lv.' . $p['min'] . '~' . $p['max'] . ')';
    }
    if ($p['yang'] > 0) $t .= ' - ' . number_format($p['yang'], 0, ',', '.') . ' Yang';
    return $t;
  }

  /**
   * teleport.lua icindeki panel blogu (UTF-8): panel_git() + "when <vnum>.use".
   * Yalnizca aktif kategori + aktif noktalar. Menu "table.insert" ile kurulur
   * (sunucudaki qc, Latin5 ile uzun select_table({...}) satirini derleyemiyor).
   */
  public function BuildQuest($db, ?array $snap = null): string
  {
    $snap = $snap ?? $this->Snapshot($db);
    $vnum = (int)$snap['item_vnum'];
    $byCat = [];
    foreach ($snap['points'] as $p) if ($p['aktif']) $byCat[$p['cat_id']][] = $p;
    $cats = [];
    foreach ($snap['cats'] as $c) if ($c['aktif'] && !empty($byCat[$c['id']])) $cats[] = $c;

    $T = "\t\t";
    $o = $T . "function panel_git(x, y, minlv, maxlv, yang, ivnum, icount, iname, mname)\n"
       . $T . "\tsay_title(\"Işınlanma Yüzüğü :\")\n" . $T . "\tsay(\"\")\n"
       . $T . "\tif pc.get_level() < minlv or pc.get_level() > maxlv then\n"
       . $T . "\t\tsay(\"Seviyen bu bölgeye giriş için uygun değil.\")\n" . $T . "\t\treturn\n" . $T . "\tend\n"
       . $T . "\tif yang > 0 and pc.get_gold() < yang then\n"
       . $T . "\t\tsay(\"Yeterli Yang yok: \"..yang..\" Yang gerekli.\")\n" . $T . "\t\treturn\n" . $T . "\tend\n"
       . $T . "\tif ivnum > 0 and pc.count_item(ivnum) < icount then\n"
       . $T . "\t\tsay(\"Gerekli eşya yok: \"..iname..\" x\"..icount)\n" . $T . "\t\treturn\n" . $T . "\tend\n"
       . $T . "\tlocal bekle = 1\n"
       . $T . "\twhile ( bekle < 5 ) do\n"
       . $T . "\t\tif pc.can_warp() then\n" . $T . "\t\t\tbekle = bekle + 10\n" . $T . "\t\telse\n"
       . $T . "\t\t\tsay_title(\"Işınlanma Yüzüğü :\")\n" . $T . "\t\t\tsay(\"\")\n"
       . $T . "\t\t\tsay(\"Aktif ekranlar varken, ticaret vs yaptıktan \")\n"
       . $T . "\t\t\tsay(\"10 saniye sonra ışınlanamazsın.\")\n" . $T . "\t\t\twait()\n" . $T . "\t\tend\n" . $T . "\tend\n"
       . $T . "\tif yang > 0 then\n" . $T . "\t\tpc.change_gold(-yang)\n" . $T . "\tend\n"
       . $T . "\tif ivnum > 0 then\n" . $T . "\t\tpc.remove_item(ivnum, icount)\n" . $T . "\tend\n"
       . $T . "\tsay(mname..\" bölgesine ışınlanıyorsun.\")\n" . $T . "\twait()\n"
       . $T . "\tpc.warp(x, y)\n"
       . $T . "end\n\n";

    $o .= $T . "when {$vnum}.use begin\n"
        . $T . "\tsay_title(\"Işınlanma Yüzüğü : \")\n" . $T . "\tsay(\"\")\n";
    if (!$cats) {
      return $o . $T . "\tsay(\"Şu an ışınlanılabilecek bir yer yok.\")\n" . $T . "end\n";
    }
    $o .= $T . "\tlocal tablo = {}\n";
    foreach ($cats as $c) $o .= $T . "\ttable.insert(tablo, \"" . $this->lua($c['title']) . "\")\n";
    $o .= $T . "\ttable.insert(tablo, \"Vazgeç \")\n"
        . $T . "\tlocal s = select_table(tablo)\n";

    $call = function (array $p, string $ind): string {
      $iv = $p['item'] ? (int)$p['item']['vnum'] : 0;
      $ic = $p['item'] ? (int)$p['item']['adet'] : 1;
      $in = $p['item'] ? $this->lua($p['item']['ad'] ?: ('#' . $iv)) : '';
      return sprintf('%stpring.panel_git(%d, %d, %d, %d, %d, %d, %d, "%s", "%s")' . "\n", $ind, $p['ax'], $p['ay'], $p['min'], $p['max'], $p['yang'], $iv, $ic, $in, $this->lua($p['title']));
    };

    foreach ($cats as $ci => $c) {
      $list = $byCat[$c['id']];
      $o .= $T . "\tif s == " . ($ci + 1) . " then\n";
      if (count($list) === 1) {
        $o .= $call($list[0], $T . "\t\t");
      } else {
        $o .= $T . "\t\tlocal alt = {}\n";
        foreach ($list as $p) $o .= $T . "\t\ttable.insert(alt, \"" . $this->lua($this->menuLabel($p)) . "\")\n";
        $o .= $T . "\t\ttable.insert(alt, \"Vazgeç \")\n"
            . $T . "\t\tlocal ss = select_table(alt)\n";
        foreach ($list as $pi => $p) {
          $o .= $T . "\t\tif ss == " . ($pi + 1) . " then\n" . $call($p, $T . "\t\t\t") . $T . "\t\tend\n";
        }
      }
      $o .= $T . "\tend\n";
    }
    return $o . $T . "end\n";
  }

  /** Sunucuya giden bayt dizisi: latin5 (oyunun diger quest dosyalari gibi). */
  public function QuestBytes(string $utf8): string
  {
    $prev = mb_substitute_character();
    mb_substitute_character(0x3F);
    $b = mb_convert_encoding($utf8, 'ISO-8859-9', 'UTF-8');
    mb_substitute_character($prev);
    return $b;
  }

  public function QuestSha($db, ?array $snap = null): string
  {
    return sha1($this->QuestBytes($this->BuildQuest($db, $snap)));
  }

  public function MarkPushed(string $sha, $db): void
  {
    $db->table('panel_teleport_ring_settings')->where('id', 1)->update(['pushed_sha' => $sha, 'pushed_at' => date('Y-m-d H:i:s')]);
  }

  // ------------------------------------------------------------------ sunucu (FreeBSD kontrol API)

  public function ServerCall(string $method, string $path, ?array $body = null, int $timeout = 120): array
  {
    if (!defined('SERVER_CONTROL_URL') || !defined('SERVER_CONTROL_TOKEN')) {
      return ['ok' => false, 'error' => 'Settings.php içinde sunucu kontrol API ayarı yok'];
    }
    $u = parse_url(SERVER_CONTROL_URL);
    $host = $u['host'] ?? ''; $port = (int)($u['port'] ?? 19501);
    $fp = @fsockopen($host, $port, $en, $es, 4);
    if (!$fp) return ['ok' => false, 'error' => "Sunucu kontrol API'sine bağlanılamadı ($host:$port)"];
    stream_set_timeout($fp, $timeout);
    $json = $body === null ? null : json_encode($body);
    $req = "{$method} {$path} HTTP/1.0\r\nHost: {$host}\r\nX-Control-Token: " . SERVER_CONTROL_TOKEN . "\r\nConnection: close\r\n";
    if ($json !== null) $req .= "Content-Type: application/json\r\nContent-Length: " . strlen($json) . "\r\n";
    fwrite($fp, $req . "\r\n" . (string)$json);
    $raw = stream_get_contents($fp, 4 * 1024 * 1024);
    $meta = stream_get_meta_data($fp);
    fclose($fp);
    $pos = is_string($raw) ? strpos($raw, "\r\n\r\n") : false;
    $res = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($res)) return ['ok' => false, 'error' => !empty($meta['timed_out']) ? 'Sunucu zamanında yanıt vermedi' : 'Sunucu yanıtı okunamadı'];
    if (empty($res['ok'])) {
      $res['ok'] = false;
      if (($res['error'] ?? '') === 'unknown action') $res['error'] = 'Sunucudaki kontrol API eski sürüm (panel_tring.py yüklü değil)';
    }
    return $res;
  }

  /** Tek nokta: sunucudaki server_attr'a gore yurunebilir mi? (ax/ay mutlak pc.warp). */
  public function WalkCheck(string $map, int $ax, int $ay, bool $snap = true): array
  {
    return $this->ServerCall('GET', '/tring_walk?map=' . rawurlencode($map) . '&x=' . $ax . '&y=' . $ay . '&snap=' . ($snap ? 1 : 0), null, 20);
  }

  /** Oyun ici X/Y (harita koordinati) icin kontrol; snapped de oyun ici X/Y doner. */
  public function CheckGameCoord(string $map, int $x, int $y, $db): array
  {
    $abs = $this->toAbs($map, $x, $y, $db);
    if (!$abs) return ['ok' => true, 'walkable' => false, 'inside' => false, 'snapped' => null, 'msg' => 'Koordinat harita sınırları dışında'];
    $w = $this->WalkCheck($map, $abs[0], $abs[1], true);
    if (empty($w['ok'])) return ['ok' => false, 'msg' => $w['error'] ?? 'Kontrol yapılamadı'];
    $snap = null;
    if (!empty($w['snapped'])) $snap = ['x' => $x + (int)round(($w['snapped']['x'] - $abs[0]) / 100), 'y' => $y + (int)round(($w['snapped']['y'] - $abs[1]) / 100)];
    return ['ok' => true, 'walkable' => !empty($w['walkable']), 'inside' => !empty($w['inside']), 'snapped' => $snap];
  }

  /** points[]'a 'safe' (true/false/null) ekler. */
  private function attachSafety(array &$points): void
  {
    $req = []; $idx = [];
    foreach ($points as $i => $p) {
      if ($p['map_name'] !== '' && $p['map_name'] !== '-') { $req[] = ['map' => $p['map_name'], 'x' => $p['ax'], 'y' => $p['ay']]; $idx[] = $i; }
      $points[$i]['safe'] = null;
    }
    if (!$req) return;
    $res = $this->ServerCall('POST', '/tring_walkmany', ['points' => $req], 25);
    if (empty($res['ok']) || empty($res['results'])) return;
    foreach ($res['results'] as $k => $r) {
      if (!isset($idx[$k]) || !is_array($r)) continue;
      $w = $r['walkable'] ?? null;
      $points[$idx[$k]]['safe'] = ($w === null) ? null : (bool)($w && !empty($r['inside']));
    }
  }

  public function ServerStatus(): array { return $this->ServerCall('GET', '/tring_get', null, 10); }

  public function ServerApply(string $bytes): array
  {
    return $this->ServerCall('POST', '/tring_apply', ['content_b64' => base64_encode($bytes)], 120);
  }

  public function ServerRestore(string $name): array
  {
    return $this->ServerCall('POST', '/tring_restore', ['name' => $name], 120);
  }
}
