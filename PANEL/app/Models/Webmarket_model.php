<?php
namespace App\Models;

/**
 * Web Market - Hira oyuncu sitesinin tablolarini yonetir (ayni tablolar, ayni sema):
 *   boxes       : urun kutulari (finish = 0001-01-01 ise stok limitli, degilse bitis tarihli)
 *   items       : kutu icerigi (packet_id = boxes.id, unit_price = adet, item_time=1 ise socket0 = sure sn)
 *   wheel_items : cark odulleri (count = adet, item_time=1 ise socket0 = sure sn)
 *   shop_menu   : kategoriler (mainmenu=0 ana, aksi halde alt)
 * Tablolari Hira sitesinin install.sql dosyasi olusturur; panel bunlari OLUSTURMAZ.
 */
class Webmarket_model
{
  const TABLES = ['boxes', 'items', 'shop_menu', 'wheel_items'];
  const NO_DATE = '0001-01-01 00:00:00';

  /** Hira sitesi tablolari mevcut mu */
  public function Ready($db): bool
  {
    foreach (['items', 'shop_menu', 'wheel_items'] as $t) {
      if (!$db->tableExists($t)) {
        return false;
      }
    }
    return true;
  }

  /** Hira (kutu) semasi mevcut mu; zip marketinde kutu tablosu yoktur */
  public function HasBoxes($db): bool
  {
    return $db->tableExists('boxes');
  }

  public function Icon(int $vnum): string
  {
    return 'data/items/' . str_pad((string) $vnum, 5, '0', STR_PAD_LEFT) . '.png';
  }

  /* ---------------------------------------------------------------- kutular */

  public function Boxes($db): array
  {
    $rows = $db->query("SELECT b.*, (SELECT COUNT(*) FROM items i WHERE i.packet_id = b.id) AS item_count
      FROM boxes b ORDER BY b.id DESC")->getResultArray();
    foreach ($rows as &$r) {
      $r['has_date'] = !empty($r['finish']) && strtotime($r['finish']) > 0 && (int) substr($r['finish'], 0, 4) > 1;
    }
    return $rows;
  }

  public function Box(int $id, $db): ?array
  {
    $r = $db->query('SELECT * FROM boxes WHERE id = ?', [$id])->getRowArray();
    if ($r) {
      $r['has_date'] = (int) substr((string) $r['finish'], 0, 4) > 1;
    }
    return $r ?: null;
  }

  public function ValidateBox(array $in): array
  {
    $name = trim(strip_tags((string) ($in['name'] ?? '')));
    $normal = (int) ($in['normal'] ?? 0);
    $indirim = (int) ($in['indirim'] ?? 0);
    $desc = trim(strip_tags((string) ($in['description'] ?? '')));
    $type = ($in['limit_type'] ?? 'stock') === 'date' ? 'date' : 'stock';
    if ($name === '' || mb_strlen($name) > 225) {
      return ['ok' => false, 'error' => 'Kutu adı zorunludur (en fazla 225 karakter).'];
    }
    if ($normal < 1 || $normal > 100000000) {
      return ['ok' => false, 'error' => 'Normal fiyat 1 ile 100.000.000 arasında olmalıdır.'];
    }
    if ($indirim < 0 || $indirim > $normal) {
      return ['ok' => false, 'error' => 'İndirimli fiyat 0 ile normal fiyat arasında olmalıdır.'];
    }
    if ($type === 'stock') {
      $stock = max(1, (int) ($in['stock'] ?? 1));
      $finish = self::NO_DATE;
    } else {
      $stock = 0;
      $ts = strtotime((string) ($in['finish'] ?? ''));
      if (!$ts || $ts < strtotime(date('Y-m-d'))) {
        return ['ok' => false, 'error' => 'Bitiş tarihi geçerli olmalı ve bugünden küçük olamaz.'];
      }
      $finish = date('Y-m-d 23:59:59', $ts);
    }
    return ['ok' => true, 'row' => [
      'name' => $name, 'normal' => $normal, 'indirim' => $indirim,
      'description' => $desc, 'stock' => $stock, 'finish' => $finish,
    ]];
  }

  public function SaveBox(int $id, array $row, $db): int
  {
    if ($id > 0) {
      $db->table('boxes')->where('id', $id)->update($row);
      return $id;
    }
    $db->table('boxes')->insert($row);
    return (int) $db->insertID();
  }

  public function DeleteBox(int $id, $db)
  {
    $db->table('items')->where('packet_id', $id)->delete();
    $db->table('boxes')->where('id', $id)->delete();
  }

  /* ---------------------------------------------------------------- esyalar (kutu + cark ortak) */

  public function ItemTable(string $kind): string
  {
    return $kind === 'cark' ? 'wheel_items' : 'items';
  }

  /** Satiri forma uygun hale getirir: count (adet) ve time (saniye) */
  private function ShapeItem(string $kind, array $r): array
  {
    $r['count'] = (int) ($kind === 'cark' ? $r['count'] : $r['unit_price']);
    $r['time'] = (int) $r['item_time'] === 1 ? (int) $r['socket0'] : 0;
    return $r;
  }

  public function Items(string $kind, int $boxId, $db): array
  {
    if ($kind === 'cark') {
      $rows = $db->query('SELECT * FROM wheel_items ORDER BY id DESC')->getResultArray();
    } else {
      $rows = $db->query('SELECT * FROM items WHERE packet_id = ? ORDER BY id DESC', [$boxId])->getResultArray();
    }
    return array_map(function ($r) use ($kind) { return $this->ShapeItem($kind, $r); }, $rows);
  }

  public function ValidateItem(array $in, string $kind = 'kutu'): array
  {
    $row = [];
    $vnum = (int) ($in['vnum'] ?? 0);
    if ($vnum < 1 || $vnum > 999999999) {
      return ['ok' => false, 'error' => 'Geçerli bir eşya vnum değeri girin.'];
    }
    $row['vnum'] = $vnum;
    $row['item_name'] = mb_substr(trim(strip_tags((string) ($in['item_name'] ?? ''))), 0, 150);
    $image = trim(strip_tags((string) ($in['item_image'] ?? '')));
    $row['item_image'] = $image !== '' ? mb_substr($image, 0, 150) : $this->Icon($vnum);
    $count = (int) ($in['count'] ?? 1);
    if ($count < 1 || $count > 2000) {
      return ['ok' => false, 'error' => 'Adet 1 ile 2000 arasında olmalıdır.'];
    }
    $time = (int) ($in['time'] ?? 0);
    if ($time < 0 || $time > 315360000) {
      return ['ok' => false, 'error' => 'Süre 0 ile 315360000 saniye arasında olmalıdır.'];
    }
    $desc = mb_substr(trim(strip_tags((string) ($in['description'] ?? ''))), 0, 2000);
    $sockets = [];
    for ($i = 0; $i < 6; $i++) {
      $sockets[$i] = max(0, min(2147483647, (int) ($in['socket' . $i] ?? 0)));
    }
    // Hira sitesi: sureli esyada socket0 sure (sn) tutar
    if ($time > 0) {
      $row['item_time'] = 1;
      $sockets[0] = $time;
    } else {
      $row['item_time'] = 0;
    }
    for ($i = 0; $i < 7; $i++) {
      $row['attrtype' . $i] = max(0, min(255, (int) ($in['attrtype' . $i] ?? 0)));
      $row['attrvalue' . $i] = max(-32768, min(32767, (int) ($in['attrvalue' . $i] ?? 0)));
    }
    for ($i = 0; $i < 6; $i++) {
      $row['socket' . $i] = $sockets[$i];
    }
    $row['description'] = $desc;
    if ($kind === 'cark') {
      $row['count'] = $count;
      $row['information'] = $desc;
    } else {
      $row['unit_price'] = $count;
    }
    return ['ok' => true, 'row' => $row];
  }

  public function SaveItem(string $kind, int $id, int $boxId, array $row, $db): int
  {
    $table = $this->ItemTable($kind);
    if ($id > 0) {
      $db->table($table)->where('id', $id)->update($row);
      return $id;
    }
    if ($kind !== 'cark') {
      $row['packet_id'] = $boxId;
      $row['item_id'] = mt_rand(100000000, 999999999);
      $row['tarih'] = date('Y-m-d H:i:s');
      // kutu icin vnum bazli proto bilgisi panelde yoksa varsayilanlar kalir
    }
    $db->table($table)->insert($row);
    return (int) $db->insertID();
  }

  public function DeleteItem(string $kind, int $id, $db)
  {
    $q = $db->table($this->ItemTable($kind))->where('id', $id);
    if ($kind !== 'cark') {
      $q->where('packet_id >', 0);
    }
    $q->delete();
  }

  public function ClearWheel($db)
  {
    $db->query('DELETE FROM wheel_items');
  }

  /* ---------------------------------------------------------------- kategoriler */

  public function Categories($db): array
  {
    $rows = $db->query('SELECT * FROM shop_menu ORDER BY mainmenu ASC, owner ASC, id ASC')->getResultArray();
    $tree = [];
    foreach ($rows as $r) {
      if ((int) $r['mainmenu'] === 0) {
        $r['children'] = [];
        $tree[(int) $r['id']] = $r;
      }
    }
    foreach ($rows as $r) {
      if ((int) $r['mainmenu'] !== 0 && isset($tree[(int) $r['mainmenu']])) {
        $tree[(int) $r['mainmenu']]['children'][] = $r;
      }
    }
    return array_values($tree);
  }

  public function Category(int $id, $db): ?array
  {
    return $db->query('SELECT * FROM shop_menu WHERE id = ?', [$id])->getRowArray() ?: null;
  }

  public function ValidateCategory(array $in, int $id, $db): array
  {
    $name = trim(strip_tags((string) ($in['name'] ?? '')));
    if ($name === '' || mb_strlen($name) > 150) {
      return ['ok' => false, 'error' => 'Kategori adı zorunludur (en fazla 150 karakter).'];
    }
    $main = (int) ($in['mainmenu'] ?? 0);
    if ($main > 0) {
      $parent = $this->Category($main, $db);
      if (!$parent || (int) $parent['mainmenu'] !== 0 || $main === $id) {
        return ['ok' => false, 'error' => 'Geçersiz üst kategori.'];
      }
      if ($id > 0 && (int) $db->query('SELECT COUNT(*) c FROM shop_menu WHERE mainmenu = ?', [$id])->getRow()->c > 0) {
        return ['ok' => false, 'error' => 'Alt kategorisi olan kategori başka bir kategorinin altına taşınamaz.'];
      }
    }
    $owner = (int) ($in['owner'] ?? 0);
    if ($owner <= 0) {
      $owner = (int) $db->query('SELECT COALESCE(MAX(owner),-1)+1 n FROM shop_menu WHERE mainmenu = ?', [$main])->getRow()->n;
    }
    if ($main === 0) {
      $icon = mb_substr(trim(strip_tags((string) ($in['icon'] ?? ''))), 0, 150);
      $row = ['name' => $name, 'mainmenu' => 0, 'status' => 0, 'alone' => empty($in['alone']) ? 0 : 1,
        'icon' => $icon, 'icon_type' => $icon === '' ? 0 : 1, 'owner' => $owner];
    } else {
      $row = ['name' => $name, 'mainmenu' => $main, 'status' => 1, 'alone' => 1, 'who' => $main, 'icon' => '',
        'icon_type' => 0, 'owner' => $owner];
    }
    return ['ok' => true, 'row' => $row];
  }

  public function SaveCategory(int $id, array $row, $db): int
  {
    if ($id > 0) {
      $db->table('shop_menu')->where('id', $id)->update($row);
      return $id;
    }
    $db->table('shop_menu')->insert($row);
    $new = (int) $db->insertID();
    if ((int) $row['mainmenu'] === 0) {
      $db->table('shop_menu')->where('id', $new)->update(['who' => $new]);
    }
    return $new;
  }

  public function DeleteCategory(int $id, $db)
  {
    $db->table('shop_menu')->where('mainmenu', $id)->delete();
    $db->table('shop_menu')->where('id', $id)->delete();
  }

  /* ---------------------------------------------------------------- yedek */

  public function Dump($db): string
  {
    $out = "-- Web Market yedegi " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\n\n";
    // Hira sitesinde `items` baska kayitlar da icerebilir; yedek yalnizca bu modullerin tablolarini kapsar
    foreach (self::TABLES as $t) {
      if (!$db->tableExists($t)) {
        continue;
      }
      $create = $db->query("SHOW CREATE TABLE `$t`")->getRowArray();
      $out .= "DROP TABLE IF EXISTS `$t`;\n" . array_values($create)[1] . ";\n\n";
      $rows = $db->query("SELECT * FROM `$t`")->getResultArray();
      foreach (array_chunk($rows, 100) as $chunk) {
        $cols = '`' . implode('`,`', array_keys($chunk[0])) . '`';
        $vals = [];
        foreach ($chunk as $r) {
          $vals[] = '(' . implode(',', array_map(function ($v) use ($db) { return $v === null ? 'NULL' : $db->escape($v); }, $r)) . ')';
        }
        $out .= "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $vals) . ";\n";
      }
      $out .= "\n";
    }
    return $out;
  }

  public function Counts($db): array
  {
    $c = [];
    foreach (self::TABLES as $t) {
      if (!$db->tableExists($t)) {
        continue;
      }
      $c[$t] = (int) $db->query("SELECT COUNT(*) n FROM `$t`")->getRow()->n;
    }
    return $c;
  }

  /* ---------------------------------------------------------------- urunler (zip market: items) */

  /** Alt kategoriler (urun eklenebilen): [id => "Ana > Alt"] */
  public function ProductCategories($db): array
  {
    $rows = $db->query('SELECT id, name, mainmenu FROM shop_menu ORDER BY mainmenu ASC, owner ASC, id ASC')->getResultArray();
    $main = [];
    foreach ($rows as $r) {
      if ((int) $r['mainmenu'] === 0) {
        $main[(int) $r['id']] = $r['name'];
      }
    }
    $out = [];
    foreach ($rows as $r) {
      if ((int) $r['mainmenu'] !== 0) {
        $out[(int) $r['id']] = ($main[(int) $r['mainmenu']] ?? '?') . ' › ' . $r['name'];
      }
    }
    return $out;
  }

  public function Products($db, int $cat = 0, string $q = '', int $limit = 300): array
  {
    $where = ['1=1'];
    $bind = [];
    if ($cat > 0) {
      $where[] = 'kategori_id = ?';
      $bind[] = $cat;
    }
    if ($q !== '') {
      $where[] = '(item_name LIKE ? OR vnum = ?)';
      $bind[] = '%' . $q . '%';
      $bind[] = (int) $q;
    }
    $limit = max(1, min(1000, $limit));
    return $db->query('SELECT * FROM items WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT ' . $limit, $bind)->getResultArray();
  }

  public function Product(int $id, $db): ?array
  {
    return $db->query('SELECT * FROM items WHERE id = ?', [$id])->getRowArray() ?: null;
  }

  public function ValidateProduct(array $in, $db): array
  {
    $vnum = (int) ($in['vnum'] ?? 0);
    if ($vnum < 1 || $vnum > 999999999) {
      return ['ok' => false, 'error' => 'Geçerli bir eşya vnum değeri girin.'];
    }
    $name = mb_substr(trim(strip_tags((string) ($in['item_name'] ?? ''))), 0, 250);
    $coins = (int) ($in['coins'] ?? 0);
    if ($coins < 0 || $coins > 100000000) {
      return ['ok' => false, 'error' => 'Fiyat 0 ile 100.000.000 arasında olmalıdır.'];
    }
    $unit = (int) ($in['unit_price'] ?? 1);
    if ($unit < 1 || $unit > 2000) {
      return ['ok' => false, 'error' => 'Paket adedi 1 ile 2000 arasında olmalıdır.'];
    }
    $kat = (int) ($in['kategori_id'] ?? 0);
    if (!isset($this->ProductCategories($db)[$kat])) {
      return ['ok' => false, 'error' => 'Lütfen bir alt kategori seçin.'];
    }
    $durum = (string) ($in['durum'] ?? '1');
    if (!in_array($durum, ['0', '1', '3'], true)) {
      $durum = '1';
    }
    $multi = max(1, min(5, (int) ($in['multi_count'] ?? 1)));
    $row = [
      'vnum' => $vnum, 'item_name' => $name, 'coins' => $coins, 'unit_price' => $unit, 'kategori_id' => $kat,
      'durum' => $durum, 'multi_count' => (string) $multi,
      'discount_status' => empty($in['discount_status']) ? 0 : 1,
      'popularite' => empty($in['popularite']) ? '0' : '1',
    ];
    $image = trim(strip_tags((string) ($in['item_image'] ?? '')));
    $row['item_image'] = $image !== '' ? mb_substr($image, 0, 250) : 'data/items/' . str_pad((string) $vnum, 5, '0', STR_PAD_LEFT) . '.png';
    for ($i = 1; $i <= 5; $i++) {
      $c = (int) ($in['count_' . $i] ?? 0);
      if ($i === 1 && $c < 1) {
        $c = 1;
      }
      if ($c < 0 || $c > 2000) {
        return ['ok' => false, 'error' => 'Adet seçenekleri 0 ile 2000 arasında olmalıdır.'];
      }
      $row['count_' . $i] = $i <= $multi ? $c : 0;
      $row['discount_' . $i] = max(0, min(100, (int) ($in['discount_' . $i] ?? 0)));
    }
    for ($i = 2; $i <= $multi; $i++) {
      if ($row['count_' . $i] < 1) {
        return ['ok' => false, 'error' => 'Seçenek ' . $i . ' için adet girin veya seçenek sayısını azaltın.'];
      }
    }
    $time = (int) ($in['time'] ?? 0);
    if ($time < 0 || $time > 315360000) {
      return ['ok' => false, 'error' => 'Süre 0 ile 315360000 saniye arasında olmalıdır.'];
    }
    $row['item_time'] = $time > 0 ? '1' : '0';
    for ($i = 0; $i < 6; $i++) {
      $row['socket' . $i] = max(0, min(2147483647, (int) ($in['socket' . $i] ?? 0)));
    }
    if ($time > 0) {
      $row['socket0'] = $time;
    }
    for ($i = 0; $i < 7; $i++) {
      $row['attrtype' . $i] = max(0, min(255, (int) ($in['attrtype' . $i] ?? 0)));
      $row['attrvalue' . $i] = max(-32768, min(32767, (int) ($in['attrvalue' . $i] ?? 0)));
    }
    $row['description'] = mb_substr(trim(strip_tags((string) ($in['description'] ?? ''))), 0, 2000);
    return ['ok' => true, 'row' => $row];
  }

  public function SaveProduct(int $id, array $row, $db): int
  {
    if ($id > 0) {
      $db->table('items')->where('id', $id)->update($row);
      return $id;
    }
    do {
      $itemId = mt_rand(100000000, 999999999);
    } while ($db->query('SELECT 1 FROM items WHERE item_id = ? LIMIT 1', [$itemId])->getRow());
    $row['item_id'] = $itemId;
    $row['tarih'] = date('Y-m-d H:i:s');
    $row['information'] = '';
    $row['faq_status'] = '0';
    $row['wear_flag'] = '';
    $db->table('items')->insert($row);
    return (int) $db->insertID();
  }

  public function DeleteProduct(int $id, $db)
  {
    $db->table('items')->where('id', $id)->delete();
  }

  /* ---------------------------------------------------------------- bannerlar (banner: type 0 = ana slider, 1 = alt banner) */

  public function Banners($db): array
  {
    if (!$db->tableExists('banner')) {
      return [];
    }
    return $db->query('SELECT * FROM banner ORDER BY type ASC, id DESC')->getResultArray();
  }

  public function Banner(int $id, $db): ?array
  {
    return $db->query('SELECT * FROM banner WHERE id = ?', [$id])->getRowArray() ?: null;
  }

  public function ValidateBanner(array $in): array
  {
    $title = mb_substr(trim(strip_tags((string) ($in['title'] ?? ''))), 0, 150);
    $content = mb_substr(trim(strip_tags((string) ($in['content'] ?? ''))), 0, 250);
    $image = mb_substr(trim(strip_tags((string) ($in['image'] ?? ''))), 0, 250);
    if ($title === '' || $image === '') {
      return ['ok' => false, 'error' => 'Başlık ve görsel adresi zorunludur.'];
    }
    if (!preg_match('#^(https?://|//|[A-Za-z0-9_./-]+$)#', $image) || strpos($image, '..') !== false) {
      return ['ok' => false, 'error' => 'Görsel adresi geçersiz (http adresi veya site içi yol girin).'];
    }
    return ['ok' => true, 'row' => ['title' => $title, 'content' => $content, 'image' => $image, 'type' => ((string) ($in['type'] ?? '0')) === '1' ? '1' : '0']];
  }

  public function SaveBanner(int $id, array $row, $db): int
  {
    if ($id > 0) {
      $db->table('banner')->where('id', $id)->update($row);
      return $id;
    }
    $db->table('banner')->insert($row);
    return (int) $db->insertID();
  }

  public function DeleteBanner(int $id, $db)
  {
    $db->table('banner')->where('id', $id)->delete();
  }
}
