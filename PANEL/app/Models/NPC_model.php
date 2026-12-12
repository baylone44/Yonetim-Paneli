<?php
namespace App\Models;
class NPC_model
{
  protected $shopTable      = 'player.shop';
  protected $mobProtoTable  = 'player.mob_proto';
  protected $itemProtoTable = 'player.item_proto';
  protected $shopItemTable  = 'player.shop_item';
  protected $iconTable      = 'item_icon';

  public function Kontrol($vnum,$db)
  {
    return $db->table($this->shopTable)
    ->select($this->mobProtoTable.'.locale_name')
    ->select($this->shopTable.'.*')
    ->join($this->mobProtoTable,$this->mobProtoTable.'.vnum='.$this->shopTable.'.npc_vnum','left')
    ->where($this->shopTable.'.vnum',$vnum)
    ->get()
    ->getRow();
  }

  public function ItemProtoKontrol($vnum)
  {
    // PANEL_SKIP_PROTO_CACHE
    $db = \Config\Database::connect('metin2');
    return $db->table($this->itemProtoTable)->where('vnum',$vnum)->get()->getRow();
  }

  public function MobProtoKontrol($vnum,$db)
  {
    return $db->table($this->mobProtoTable)
    ->where('vnum',$vnum)
    ->get()
    ->getRow();
  }

  public function Ekle($data,$db)
  {
    return $db->table($this->shopTable)->insert($data);
  }

  public function Guncelle($data,$vnum,$db)
  {
    return $db->table($this->shopTable)
    ->where('vnum',$vnum)
    ->update($data);
  }

  public function Sil($vnum,$db)
  {
    return $db->table($this->shopTable)
    ->where('vnum',$vnum)
    ->delete();
  }

  public function ItemIcon($vnum)
  {
    if (GetFileCache('ItemIcon-'.$vnum)) {
      return GetFileCache('ItemIcon-'.$vnum);
    }else {
      $db   = \Config\Database::connect();
      $data = $db->table($this->iconTable)
      ->where('vnum',$vnum)
      ->get()
      ->getRow();
      CreateFileCache('ItemIcon-'.$vnum,$data,86400);
      return $data;
    }
  }

  /**
   * PANEL_SHOP_SCHEMA_SAFE: canli player.shop_item sadece
   * shop_vnum, item_vnum, count, price_type icerebilir (price/extra* yok).
   * Olmayan kolonlari INSERT/UPDATE'e koyma -> "Unknown column" hatasi.
   * Oyundaki NPC fiyati zaten item_proto.gold * adet (game shop.cpp).
   * @return array kucuk harf => gercek ad, ve '__types' => [ad => tip]
   */
  public function ShopItemColumns($db): array
  {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cols = ['__types' => []];
    try {
      foreach ($db->query('SHOW COLUMNS FROM '.$this->shopItemTable)->getResult() as $c) {
        $cols[strtolower($c->Field)] = $c->Field;
        $cols['__types'][strtolower($c->Field)] = strtolower((string)$c->Type);
      }
    } catch (\Throwable $e) {
      log_message('error', 'ShopItemColumns: '.$e->getMessage());
    }
    return $cache = $cols;
  }

  public function ShopItemHas($db, string $col): bool
  {
    $c = $this->ShopItemColumns($db);
    return isset($c[strtolower($col)]) && strtolower($col) !== '__types';
  }

  public function FilterShopItemData(array $data, $db): array
  {
    $cols = $this->ShopItemColumns($db);
    if (count($cols) <= 1) return $data; // kolonlar okunamadi: oldugu gibi birak
    $out = [];
    foreach ($data as $k => $v) {
      $lk = strtolower($k);
      if ($lk === '__types' || !isset($cols[$lk])) continue;
      if ($lk === 'price_type') {
        $type = $cols['__types'][$lk] ?? '';
        if (preg_match('/int|dec|float|double/', $type) && !is_numeric($v)) {
          $v = 0; // 'GOLD' -> 0 (yang)
        }
      }
      $out[$cols[$lk]] = $v;
    }
    return $out;
  }

  /**
   * PANEL_MULTI_PRICE: shop_item satirini ekranlar icin normalize et.
   * Girdi alanlari: price_type, proto_gold, count, shop_price (shop_item.price), extra1..3_vnum/count
   * Cikti: price (= satirin TOPLAM yang fiyati), extra1..3 (odeme esyalari, toplam adet),
   *        pay_items [[vnum,count],...], pay_type ('ITEM' | 'GOLD')
   * Oyun kurali (game shop.cpp + PANEL_MULTI_PRICE):
   *  - price_type > 0: tek esya ile; adet = shop_item.price (>0) yoksa gold x adet
   *  - ek esya var   : yang = shop_item.price (0 = yang yok) + ek esyalar
   *  - hicbiri yok   : yang = shop_item.price (>0) yoksa gold x adet
   * (Ad geriye uyumluluk icin MapPriceTypeToExtras kaldi.)
   */
  public function MapPriceTypeToExtras($row)
  {
    $isObj = is_object($row);
    $get = function ($k) use ($row, $isObj) { return $isObj ? ($row->$k ?? null) : ($row[$k] ?? null); };
    $set = function ($k, $v) use (&$row, $isObj) { if ($isObj) $row->$k = $v; else $row[$k] = $v; };
    $pt   = (int)($get('price_type') ?? 0);
    $gold = (int)($get('proto_gold') ?? 0);
    $cnt  = max(1, (int)($get('count') ?? 1));
    $sp   = (int)($get('shop_price') ?? 0);
    $items = [];
    if ($pt > 0) {
      $items[] = [$pt, $sp > 0 ? $sp : $gold * $cnt];
      $yang = 0;
    } else {
      for ($i = 1; $i <= 3; $i++) {
        $v = (int)($get('extra'.$i.'_vnum') ?? 0);
        $c = (int)($get('extra'.$i.'_count') ?? 0);
        if ($v > 0 && $c > 0) $items[] = [$v, $c];
      }
      $yang = $items ? $sp : ($sp > 0 ? $sp : $gold * $cnt);
    }
    $set('price', $yang);
    for ($i = 1; $i <= 3; $i++) {
      $set('extra'.$i.'_vnum', isset($items[$i - 1]) ? $items[$i - 1][0] : 0);
      $set('extra'.$i.'_count', isset($items[$i - 1]) ? $items[$i - 1][1] : 0);
    }
    $set('pay_items', $items);
    $set('pay_type', $items ? 'ITEM' : 'GOLD');
    $set('default_total', $gold * $cnt);
    return $row;
  }

  /** PANEL_MULTI_PRICE: [[vnum,count],...] -> ad + ikon bilgisi */
  public function PaymentItemsInfo(array $items, $db): array
  {
    $out = [];
    foreach ($items as $it) {
      $v = (int)$it[0];
      $name = '';
      try {
        $pr = $db->table($this->itemProtoTable)->select('locale_name')->where('vnum', $v)->get()->getRow();
        if ($pr && $pr->locale_name !== null && $pr->locale_name !== '') {
          $n = (string)$pr->locale_name;
          $name = (function_exists('mb_check_encoding') && mb_check_encoding($n, 'UTF-8')) ? $n : (string)@mb_convert_encoding($n, 'UTF-8', 'ISO-8859-9');
        }
      } catch (\Throwable $e) {}
      $out[] = ['vnum' => $v, 'count' => (int)$it[1], 'name' => $name !== '' ? $name : ('#'.$v), 'icon' => $this->ItemIconUrl($v)];
    }
    return $out;
  }

  /** item_icon tablosu -> assets/img/icon/<icon>; yoksa icon/item/<vnum>.png; o da yoksa '' */
  public function ItemIconUrl(int $vnum): string
  {
    try {
      $ic = $this->ItemIcon($vnum);
      if (!empty($ic) && $ic !== '-' && !empty($ic->icon) && is_file(FCPATH.'assets/img/icon/'.$ic->icon)) {
        return base_url('assets/img/icon/'.$ic->icon);
      }
    } catch (\Throwable $e) {}
    foreach (['item/'.$vnum.'.png', $vnum.'.png', sprintf('item/%05d.png', $vnum)] as $rel) {
      if (is_file(FCPATH.'assets/img/icon/'.$rel)) return base_url('assets/img/icon/'.$rel);
    }
    return '';
  }

  public function ShopItemCount(int $shopVnum, $db): int
  {
    try {
      return (int)$db->table($this->shopItemTable)->where('shop_vnum', $shopVnum)->countAllResults();
    } catch (\Throwable $e) { return 0; }
  }

  public function EsyaEkle($data,$db)
  {
    // PANEL_MODEL_PRICE_FORCE
    // PANEL_MULTI_PRICE: price acikca verildiyse (0 dahil) dokunma; 0 = varsayilan fiyat
    if (!array_key_exists('price', $data)) {
      $vnum = isset($data['item_vnum']) ? (int)$data['item_vnum'] : 0;
      $protoPrice = 0;
      try {
        $cols = array();
        $cr = $db->query('SHOW COLUMNS FROM item_proto');
        if ($cr) { foreach ($cr->getResult() as $c) { $cols[strtolower($c->Field)] = true; } }
        $sel = array();
        if (isset($cols['gold'])) $sel[] = 'gold';
        if (isset($cols['shop_buy_price'])) $sel[] = 'shop_buy_price';
        if (isset($cols['shop_sell_price'])) $sel[] = 'shop_sell_price';
        if ($sel) {
          $row = $db->query('SELECT '.implode(',', $sel).' FROM item_proto WHERE vnum='.$vnum.' LIMIT 1')->getRow();
          if ($row) {
            if (isset($row->shop_buy_price) && (int)$row->shop_buy_price > 0) $protoPrice = (int)$row->shop_buy_price;
            else if (isset($row->gold) && (int)$row->gold > 0) $protoPrice = (int)$row->gold;
            else if (isset($row->shop_sell_price) && (int)$row->shop_sell_price > 0) $protoPrice = (int)$row->shop_sell_price;
          }
        }
      } catch (\Throwable $e) {}
      if ($protoPrice <= 0) {
        try {
          $row = $db->query('SELECT price FROM shop_item WHERE item_vnum='.$vnum.' AND IFNULL(price,0)>0 ORDER BY price DESC LIMIT 1')->getRow();
          if ($row && (int)$row->price > 0) $protoPrice = (int)$row->price;
        } catch (\Throwable $e) {}
      }
      if ($protoPrice <= 0) {
        try {
          $row = $db->query('SELECT price FROM shopex_item WHERE item_vnum='.$vnum.' AND IFNULL(price,0)>0 ORDER BY price DESC LIMIT 1')->getRow();
          if ($row && (int)$row->price > 0) $protoPrice = (int)$row->price;
        } catch (\Throwable $e) {}
      }
      if ($protoPrice <= 0) {
        try {
          $db2 = \Config\Database::connect('metin2');
          $row = $db2->query('SELECT gold FROM player.item_proto WHERE vnum='.$vnum.' LIMIT 1')->getRow();
          if ($row && isset($row->gold) && (int)$row->gold > 0) $protoPrice = (int)$row->gold;
          if ($protoPrice <= 0) {
            $row = $db2->query('SELECT price FROM player.shopex_item WHERE item_vnum='.$vnum.' AND IFNULL(price,0)>0 ORDER BY price DESC LIMIT 1')->getRow();
            if ($row && (int)$row->price > 0) $protoPrice = (int)$row->price;
          }
        } catch (\Throwable $e) {}
      }
      $data['price'] = $protoPrice;
    }
    $data = $this->FilterShopItemData($data, $db);
    $ok = $db->table($this->shopItemTable)->insert($data);
    if ($ok && array_key_exists('price', $data)) {
      $db->table($this->shopItemTable)
        ->where('shop_vnum', $data['shop_vnum'])
        ->where('item_vnum', $data['item_vnum'])
        ->where('count', $data['count'])
        ->set('price', (int)$data['price'])
        ->update();
    }
    return $ok;
  }

  public function EsyaKontrol($shop_vnum,$item_vnum,$count,$db)
  {
    return $db->table($this->shopItemTable)
    ->where('shop_vnum',$shop_vnum)
    ->where('item_vnum',$item_vnum)
    ->where('count',$count)
    ->get()
    ->getRow();
  }

  public function EsyaGuncelle($data,$shop_vnum,$item_vnum,$count,$db)
  {
    $data = $this->FilterShopItemData($data, $db);
    if (!$data) return true; // sadece fiyat degisti: fiyat item_proto.gold'a kuyruklanir
    return $db->table($this->shopItemTable)
    ->where('shop_vnum',$shop_vnum)
    ->where('item_vnum',$item_vnum)
    ->where('count',$count)
    ->update($data);
  }

  public function EsyaSil($shop_vnum,$item_vnum,$count,$db)
  {
    return $db->table($this->shopItemTable)
    ->where('shop_vnum',$shop_vnum)
    ->where('item_vnum',$item_vnum)
    ->where('count',$count)
    ->delete();
  }

  // ================================================================ NPC KOMUTA MERKEZI
  // shop / shop_item MyISAM'dir (transaction yok) -> anlik goruntu + geri yukleme ile guvence.

  private function Lat($s)
  {
    return (string)@mb_convert_encoding((string)$s, 'ISO-8859-9', 'UTF-8');
  }

  private function Utf8($t)
  {
    $t = (string)$t;
    if ($t === '') return '';
    if (function_exists('mb_check_encoding') && @mb_check_encoding($t, 'UTF-8')) return $t;
    $o = @mb_convert_encoding($t, 'UTF-8', 'ISO-8859-9');
    return is_string($o) ? $o : '';
  }

  public function EnsureTables($db)
  {
    static $done = false;
    if ($done) return;
    $db->query("CREATE TABLE IF NOT EXISTS panel_npc_snapshot (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      shop_vnum INT NOT NULL DEFAULT 0,
      action VARCHAR(120) NOT NULL DEFAULT '',
      user_id INT NOT NULL DEFAULT 0,
      data LONGTEXT NOT NULL,
      sent TINYINT NOT NULL DEFAULT 0,
      undone TINYINT NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY k_undone (undone, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5");
    $db->query("CREATE TABLE IF NOT EXISTS panel_npc_template (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(80) NOT NULL,
      note VARCHAR(255) NOT NULL DEFAULT '',
      item_count INT NOT NULL DEFAULT 0,
      data LONGTEXT NOT NULL,
      created_by INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5");
    $done = true;
  }

  /** Verilen mağazaların (shop + shop_item) mevcut halini kaydeder; snapshot id döner. */
  public function Snapshot($db, array $shops, $action, $userId)
  {
    $this->EnsureTables($db);
    $shops = array_values(array_unique(array_map('intval', $shops)));
    $data = ['scope' => $shops, 'shops' => [], 'items' => []];
    foreach ($shops as $sv) {
      $s = $db->table($this->shopTable === 'player.shop' ? 'shop' : $this->shopTable)->where('vnum', $sv)->get()->getRowArray();
      if ($s) { $s['name'] = $this->Utf8($s['name']); $data['shops'][] = $s; }
      foreach ($db->table('shop_item')->where('shop_vnum', $sv)->get()->getResultArray() as $r) $data['items'][] = $r;
    }
    $db->table('panel_npc_snapshot')->insert([
      'shop_vnum' => $shops ? $shops[0] : 0,
      'action'    => substr($this->Lat($action), 0, 120),
      'user_id'   => (int)$userId,
      'data'      => json_encode($data),
    ]);
    $id = (int)$db->insertID();
    try { $db->query("DELETE FROM panel_npc_snapshot WHERE created_at < (NOW() - INTERVAL 30 DAY) OR id < ?", [max(0, $id - 300)]); } catch (\Throwable $e) {}
    return $id;
  }

  public function DropSnapshot($db, $id)
  {
    try { $db->table('panel_npc_snapshot')->where('id', (int)$id)->delete(); } catch (\Throwable $e) {}
  }

  /** Anlik goruntuyu geri yukler. $user=true ise kullanici geri almasidir (isaretlenir, degisiklik sayilir). */
  public function Restore($db, $id, $user = true)
  {
    $row = $db->table('panel_npc_snapshot')->where('id', (int)$id)->get()->getRow();
    if (!$row) throw new \RuntimeException('Anlık görüntü bulunamadı');
    $d = json_decode($row->data, true);
    if (!is_array($d) || empty($d['scope'])) throw new \RuntimeException('Anlık görüntü bozuk');
    $scope = array_map('intval', $d['scope']);
    $db->table('shop_item')->whereIn('shop_vnum', $scope)->delete();
    $db->table('shop')->whereIn('vnum', $scope)->delete();
    foreach ($d['shops'] as $s) {
      $s['name'] = $this->Lat($s['name']);
      $db->table('shop')->insert($s);
    }
    foreach (array_chunk($d['items'], 50) as $chunk) {
      if ($chunk) $db->table('shop_item')->insertBatch($chunk);
    }
    if ($user) {
      $db->table('panel_npc_snapshot')->where('id', (int)$id)->update(['undone' => 1]);
      // geri alma da "gonderilmemis degisiklik" sayilir
      $db->table('panel_npc_snapshot')->insert([
        'shop_vnum' => (int)$row->shop_vnum, 'action' => 'Geri alma', 'user_id' => (int)$row->user_id,
        'data' => '{}', 'undone' => 1, 'sent' => 0,
      ]);
    }
  }

  public function DirtyCount($db)
  {
    $this->EnsureTables($db);
    $r = $db->query("SELECT COUNT(*) c FROM panel_npc_snapshot WHERE sent = 0")->getRow();
    return $r ? (int)$r->c : 0;
  }

  public function MarkSent($db)
  {
    $this->EnsureTables($db);
    $db->query("UPDATE panel_npc_snapshot SET sent = 1 WHERE sent = 0");
  }

  public function LastUndo($db)
  {
    $this->EnsureTables($db);
    return $db->query("SELECT id, shop_vnum, action, created_at FROM panel_npc_snapshot WHERE undone = 0 ORDER BY id DESC LIMIT 1")->getRow();
  }

  public function OverLimitShops($db, $limit)
  {
    return $db->query("SELECT shop_vnum, COUNT(*) c FROM shop_item GROUP BY shop_vnum HAVING c > ?", [(int)$limit])->getResultArray();
  }

  public function NextShopVnum($db)
  {
    $r = $db->query("SELECT MAX(vnum) m FROM shop")->getRow();
    return $r ? ((int)$r->m + 1) : 1;
  }

  /** Dogrudan satir ekleme (yalnizca gercek kolonlar). */
  public function ItemInsert(array $data, $db)
  {
    $data = $this->FilterShopItemData($data, $db);
    $ok = $db->table($this->shopItemTable)->insert($data);
    if (!$ok) throw new \RuntimeException('Satır eklenemedi');
    return true;
  }

  /** @return array vnum => ['name','icon','gold'] */
  public function ItemInfoBatch(array $vnums)
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums))));
    $out = [];
    if (!$vnums) return $out;
    helper('npci');
    $db = \Config\Database::connect('metin2');
    $rows = $db->query('SELECT vnum, locale_name, gold FROM item_proto WHERE vnum IN ('.implode(',', $vnums).')')->getResult();
    foreach ($rows as $r) {
      $v = (int)$r->vnum;
      $icon = '';
      try { $icon = (string)npc_item_icon_url($v); } catch (\Throwable $e) {}
      $out[$v] = ['name' => $this->Utf8($r->locale_name), 'icon' => $icon, 'gold' => (int)$r->gold];
    }
    return $out;
  }

  // ---- sablonlar
  public function TemplateList($db)
  {
    $this->EnsureTables($db);
    $out = [];
    foreach ($db->query("SELECT id, name, note, item_count, created_at FROM panel_npc_template ORDER BY id DESC")->getResultArray() as $r) {
      $out[] = ['id' => (int)$r['id'], 'name' => $this->Utf8($r['name']), 'note' => $this->Utf8($r['note']), 'item_count' => (int)$r['item_count'], 'created_at' => $r['created_at']];
    }
    return $out;
  }

  public function TemplateSave($db, $name, $note, array $rows, $userId)
  {
    $this->EnsureTables($db);
    $db->table('panel_npc_template')->insert([
      'name' => substr($this->Lat($name), 0, 80), 'note' => substr($this->Lat($note), 0, 255),
      'item_count' => count($rows), 'data' => json_encode($rows), 'created_by' => (int)$userId,
    ]);
    return (int)$db->insertID();
  }

  public function TemplateGet($db, $id)
  {
    $this->EnsureTables($db);
    $r = $db->table('panel_npc_template')->where('id', (int)$id)->get()->getRowArray();
    if (!$r) return null;
    $rows = json_decode($r['data'], true);
    return ['id' => (int)$r['id'], 'name' => $this->Utf8($r['name']), 'rows' => is_array($rows) ? $rows : []];
  }

  public function TemplateDelete($db, $id)
  {
    $db->table('panel_npc_template')->where('id', (int)$id)->delete();
  }

  // ---- A4: veri kontrolu
  public function Scan($db, $limit)
  {
    $r = ['orphans' => [], 'bad_items' => [], 'bad_extras' => [], 'bad_npc' => [], 'over' => [], 'empty' => []];
    $r['orphans'] = $db->query("SELECT si.shop_vnum, COUNT(*) AS n FROM shop_item si LEFT JOIN shop s ON s.vnum = si.shop_vnum
      WHERE s.vnum IS NULL GROUP BY si.shop_vnum ORDER BY si.shop_vnum")->getResultArray();
    $r['bad_items'] = $db->query("SELECT si.shop_vnum, si.item_vnum, si.count FROM shop_item si LEFT JOIN item_proto i ON i.vnum = si.item_vnum
      WHERE i.vnum IS NULL ORDER BY si.shop_vnum LIMIT 200")->getResultArray();
    $r['bad_extras'] = $db->query("SELECT si.shop_vnum, si.item_vnum, si.count,
        IF(si.price_type >= 100 AND pt.vnum IS NULL, si.price_type, 0) AS bad_pay,
        IF(si.extra1_vnum > 0 AND e1.vnum IS NULL, si.extra1_vnum, 0) AS bad1,
        IF(si.extra2_vnum > 0 AND e2.vnum IS NULL, si.extra2_vnum, 0) AS bad2,
        IF(si.extra3_vnum > 0 AND e3.vnum IS NULL, si.extra3_vnum, 0) AS bad3
      FROM shop_item si
      LEFT JOIN item_proto pt ON pt.vnum = si.price_type
      LEFT JOIN item_proto e1 ON e1.vnum = si.extra1_vnum
      LEFT JOIN item_proto e2 ON e2.vnum = si.extra2_vnum
      LEFT JOIN item_proto e3 ON e3.vnum = si.extra3_vnum
      HAVING bad_pay > 0 OR bad1 > 0 OR bad2 > 0 OR bad3 > 0 LIMIT 200")->getResultArray();
    foreach ($db->query("SELECT s.vnum, s.name, s.npc_vnum FROM shop s LEFT JOIN mob_proto m ON m.vnum = s.npc_vnum
      WHERE s.npc_vnum > 0 AND m.vnum IS NULL ORDER BY s.vnum")->getResultArray() as $x) {
      $r['bad_npc'][] = ['shop_vnum' => (int)$x['vnum'], 'name' => $this->Utf8($x['name']), 'npc_vnum' => (int)$x['npc_vnum']];
    }
    foreach ($db->query("SELECT s.vnum, s.name, COUNT(si.item_vnum) c FROM shop s LEFT JOIN shop_item si ON si.shop_vnum = s.vnum
      GROUP BY s.vnum, s.name HAVING c > ? ORDER BY c DESC", [(int)$limit])->getResultArray() as $x) {
      $r['over'][] = ['shop_vnum' => (int)$x['vnum'], 'name' => $this->Utf8($x['name']), 'count' => (int)$x['c']];
    }
    foreach ($db->query("SELECT s.vnum, s.name FROM shop s LEFT JOIN shop_item si ON si.shop_vnum = s.vnum
      GROUP BY s.vnum, s.name HAVING COUNT(si.item_vnum) = 0 ORDER BY s.vnum")->getResultArray() as $x) {
      $r['empty'][] = ['shop_vnum' => (int)$x['vnum'], 'name' => $this->Utf8($x['name'])];
    }
    return $r;
  }
}