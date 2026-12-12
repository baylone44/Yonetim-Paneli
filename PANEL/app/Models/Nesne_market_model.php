<?php
namespace App\Models;

/**
 * Nesne Market - oyun ici market tablolari
 *   player.item_shop_table : urunler (oyun sunucusu acilista ve "RELOAD n" ile okur)
 *   player.log_market      : satis kayitlari (oyun sunucusu yazar)
 * EP = account.account.cash, EM = account.account.mileage
 * itemPrice >= itemMark ise urun EP ile satilir ve itemMark bonus EM'dir; degilse EM ile satilir.
 */
class Nesne_market_model
{
  const MAX_PRICE    = 100000000;
  const MAX_COUNT    = 2000;      // ITEM_MAX_COUNT
  const MAX_DURATION = 315360000; // 10 yil (saniye)
  const MAX_BALANCE  = 2000000000;
  const FLAG_STACKABLE = 4;
  const SALES_PER_PAGE = 25;

  /** Client uiitemshop.py FAKE_CATEGORY_DATA ile AYNI olmali. Degisirse client root pack yeniden hazirlanmali. */
  const CATEGORIES = [
    0  => ['Fırsat', ['Özel Eşyalar']],
    1  => ['Binek', ['Mühür', 'Parşomen', 'Nesne']],
    2  => ['Boost', ['Özel', 'Yüzükler', 'Rüya Ruhu']],
    3  => ['Ekipman', ['Silah', 'Zırh', 'Kask', 'Kalkan', 'Küpe', 'Bilezik', 'Kolye', 'Ayakkabı', 'Kemer', 'Omuz Kuşağı']],
    4  => ['Kostüm', ['Erkek', 'Bayan']],
    5  => ['Saç Sitili', ['Erkek', 'Bayan']],
    6  => ['Silah Fişi', ['Çift-El', 'Kılıç', 'Bıçak', 'Yay', 'Pençe', 'Çan', 'Yelpaze']],
    7  => ['Pet', ['PvP Mührü', 'PvM Mührü', 'Pet Yumurtası', 'Pet Nesnesi', 'Pet Kitabı']],
    8  => ['Buffi', ['Mühür', 'Nesne']],
    9  => ['Nesne', ['Özel', 'Evrim', 'Kostüm', 'Geçiş Bileti', 'Simya']],
    10 => ['Geliştirme', ['Nesne', 'Matkap', 'İnci', 'Yükseltme Eşyası', 'Cevher']],
    11 => ['Beceri', ['Nesne']],
    12 => ['Biyolog', ['Özel', 'Nesne']],
  ];

  private $iconMemo = [];

  /* ------------------------------------------------------------------ yardimcilar */

  private function Utf($value): string
  {
    return (string) mb_convert_encoding((string) $value, 'UTF-8', 'ISO-8859-9');
  }

  private function Latin(string $value): string
  {
    return (string) mb_convert_encoding($value, 'ISO-8859-9', 'UTF-8');
  }

  private function Like(string $value): string
  {
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
  }

  private function Rows($db, string $sql, array $binds = []): array
  {
    $q = $db->query($sql, $binds);
    if (!$q) {
      throw new \RuntimeException('Sorgu calismadi');
    }
    return $q->getResultArray();
  }

  /** assets/img/icon altindaki ikon dosyasi; yoksa bos */
  public function Icon(int $vnum): string
  {
    if ($vnum <= 0) {
      return '';
    }
    if (isset($this->iconMemo[$vnum])) {
      return $this->iconMemo[$vnum];
    }
    static $map = null;
    if ($map === null) {
      $map = [];
      try {
        foreach (\Config\Database::connect()->query('SELECT vnum, icon FROM item_icon')->getResultArray() as $r) {
          $map[(int) $r['vnum']] = ltrim(str_replace('\\', '/', trim((string) $r['icon'])), '/');
        }
      } catch (\Throwable $e) {
        log_message('error', 'NesneMarket ikon: ' . $e->getMessage());
      }
    }
    $candidates = [];
    if (!empty($map[$vnum]) && $map[$vnum] !== '-' && $map[$vnum] !== '.png') {
      $candidates[] = $map[$vnum];
      $candidates[] = basename($map[$vnum]);
    }
    // +0..+9 silahlar ayni ikonu paylasir
    foreach (array_unique([$vnum, $vnum - ($vnum % 10)]) as $v) {
      $candidates[] = sprintf('%05d.png', $v);
      $candidates[] = $v . '.png';
    }
    $root = FCPATH . 'assets/img/icon/';
    $found = '';
    foreach ($candidates as $c) {
      if (strpos($c, '..') === false && is_file($root . $c)) {
        $found = base_url('assets/img/icon/' . $c);
        break;
      }
    }
    return $this->iconMemo[$vnum] = $found;
  }

  /* ------------------------------------------------------------------ urunler */

  private function ShapeItem(array $r, array $sales): array
  {
    $price = (int) $r['itemPrice'];
    $mark = (int) $r['itemMark'];
    $isEm = $price < $mark;
    $current = $isEm ? $mark : $price;
    $old = (int) $r['itemPriceOld'];
    $id = (int) $r['itemID'];
    $vnum = (int) $r['itemVnum'];

    $sockets = [];
    for ($i = 0; $i < 6; $i++) {
      $sockets[] = (int) $r['socket' . $i];
    }
    $attrs = [];
    for ($i = 0; $i < 7; $i++) {
      $attrs[] = [(int) $r['type' . $i], (int) $r['value' . $i]];
    }
    $flag = (int) ($r['flag'] ?? 0);

    return [
      'id'        => $id,
      'vnum'      => $vnum,
      'name'      => $r['locale_name'] === null ? ('Bilinmeyen eşya ' . $vnum) : $this->Utf($r['locale_name']),
      'missing'   => $r['locale_name'] === null,
      'icon'      => $this->Icon($vnum),
      'stackable' => (bool) ($flag & self::FLAG_STACKABLE),
      'cat'       => (int) $r['categoryID'],
      'sub'       => (int) $r['subCategoryID'],
      'currency'  => $isEm ? 'em' : 'ep',
      'price'     => $current,
      'bonus'     => $isEm ? 0 : $mark,
      'oldPrice'  => $old,
      'discount'  => ($old > $current && $old > 0) ? (int) floor(($old - $current) * 100 / $old) : 0,
      'count'     => (int) $r['itemCount'],
      'duration'  => (int) $r['itemSocketZero'],
      'sockets'   => $sockets,
      'attrs'     => $attrs,
      'status'    => (int) $r['status'],
      'sales'     => $sales[$id] ?? 0,
    ];
  }

  private function SalesByShopId($db): array
  {
    $out = [];
    foreach ($this->Rows($db, 'SELECT shop_id, COUNT(*) AS c FROM player.log_market GROUP BY shop_id') as $r) {
      $out[(int) $r['shop_id']] = (int) $r['c'];
    }
    return $out;
  }

  private function ItemSql(): string
  {
    return 'SELECT s.*, p.locale_name, p.flag FROM player.item_shop_table s'
      . ' LEFT JOIN player.item_proto p ON p.vnum = s.itemVnum';
  }

  public function Items($db): array
  {
    $sales = $this->SalesByShopId($db);
    $out = [];
    foreach ($this->Rows($db, $this->ItemSql() . ' ORDER BY s.categoryID, s.subCategoryID, s.itemID') as $r) {
      $out[] = $this->ShapeItem($r, $sales);
    }
    return $out;
  }

  public function Find(int $id, $db): ?array
  {
    $rows = $this->Rows($db, $this->ItemSql() . ' WHERE s.itemID = ?', [$id]);
    return $rows ? $this->ShapeItem($rows[0], $this->SalesByShopId($db)) : null;
  }

  public function Stats($db): array
  {
    $p = $this->Rows($db, 'SELECT COUNT(*) AS total, IFNULL(SUM(status = 1), 0) AS active,'
      . ' IFNULL(SUM(itemPriceOld > IF(itemPrice < itemMark, itemMark, itemPrice)), 0) AS discounted'
      . ' FROM player.item_shop_table')[0];
    $s = $this->Rows($db, 'SELECT COUNT(*) AS sales, IFNULL(SUM(`count`), 0) AS units,'
      . ' IFNULL(SUM(IF(currency = 0, price, 0)), 0) AS ep, IFNULL(SUM(IF(currency = 1, price, 0)), 0) AS em'
      . ' FROM player.log_market')[0];
    return array_map('intval', array_merge($p, $s));
  }

  /* ------------------------------------------------------------------ item_proto / efsun */

  private function ShapeProto(array $r): array
  {
    $vnum = (int) $r['vnum'];
    $realTime = null;
    for ($i = 0; $i < 2; $i++) {
      // 7 = LIMIT_REAL_TIME, 8 = ilk kullanimda baslar, 9 = giyildikce azalir
      if (in_array((int) $r['limittype' . $i], [7, 8, 9], true)) {
        $realTime = (int) $r['limitvalue' . $i];
      }
    }
    return [
      'vnum'      => $vnum,
      'name'      => $this->Utf($r['locale_name']),
      'type'      => (int) $r['type'],
      'stackable' => (bool) ((int) $r['flag'] & self::FLAG_STACKABLE),
      'timeLimit' => $realTime,
      'icon'      => $this->Icon($vnum),
    ];
  }

  private function ProtoColumns(): string
  {
    return 'SELECT vnum, locale_name, type, flag, limittype0, limitvalue0, limittype1, limitvalue1 FROM player.item_proto';
  }

  public function Proto(int $vnum, $db): ?array
  {
    $rows = $this->Rows($db, $this->ProtoColumns() . ' WHERE vnum = ?', [$vnum]);
    return $rows ? $this->ShapeProto($rows[0]) : null;
  }

  public function SearchProto(string $q, $db): array
  {
    $q = trim($q);
    if ($q === '') {
      return [];
    }
    $like = '%' . $this->Like($this->Latin($q)) . '%';
    if (preg_match('/^\d{1,9}\z/', $q)) {
      $sql = $this->ProtoColumns() . ' WHERE vnum = ? OR CAST(vnum AS CHAR) LIKE ? OR CONVERT(locale_name USING latin5) LIKE ?'
        . ' ORDER BY (vnum = ?) DESC, vnum LIMIT 30';
      $binds = [(int) $q, $q . '%', $like, (int) $q];
    } else {
      $sql = $this->ProtoColumns() . ' WHERE CONVERT(locale_name USING latin5) LIKE ? ORDER BY vnum LIMIT 30';
      $binds = [$like];
    }
    return array_map([$this, 'ShapeProto'], $this->Rows($db, $sql, $binds));
  }

  /** Efsun taslari (item_proto type 10 = ITEM_METIN) */
  public function Stones($db): array
  {
    $out = [];
    foreach ($this->Rows($db, 'SELECT vnum, locale_name FROM player.item_proto WHERE type = 10 ORDER BY vnum LIMIT 1000') as $r) {
      $out[] = ['vnum' => (int) $r['vnum'], 'name' => $this->Utf($r['locale_name'])];
    }
    return $out;
  }

  /** Panel veritabanindaki efsun adlari (APPLY numaralari) */
  public function Bonuses(): array
  {
    $out = [];
    try {
      $rows = \Config\Database::connect()->query('SELECT id, name FROM item_attr_id WHERE id > 0 ORDER BY name')->getResultArray();
      foreach ($rows as $r) {
        $out[] = ['id' => (int) $r['id'], 'name' => (string) $r['name']];
      }
    } catch (\Throwable $e) {
      log_message('error', 'NesneMarket efsun listesi: ' . $e->getMessage());
    }
    return $out;
  }

  /* ------------------------------------------------------------------ kaydetme */

  /** @return array ['ok'=>bool, 'error'=>string, 'row'=>array] */
  public function Validate(array $in, $db): array
  {
    $errors = [];
    $int = function (string $key, int $min, int $max, string $label, $default = null) use ($in, &$errors) {
      $raw = isset($in[$key]) && !is_array($in[$key]) ? trim((string) $in[$key]) : '';
      if ($raw === '' && $default !== null) {
        return $default;
      }
      if (!preg_match('/^-?\d{1,10}\z/', $raw) || (int) $raw < $min || (int) $raw > $max) {
        $errors[] = $label . ': ' . $min . ' ile ' . $max . ' arasında tam sayı olmalı';
        return 0;
      }
      return (int) $raw;
    };

    $vnum = $int('vnum', 1, 2147483647, 'Eşya');
    $cat = $int('cat', 0, 255, 'Kategori');
    $sub = $int('sub', 0, 255, 'Alt kategori');
    $price = $int('price', 1, self::MAX_PRICE, 'Fiyat');
    $currency = (string) ($in['currency'] ?? '');
    $bonus = $int('bonus', 0, self::MAX_PRICE, 'Bonus EM', 0);
    $old = $int('oldPrice', 0, self::MAX_PRICE, 'Eski fiyat', 0);
    $count = $int('count', 1, self::MAX_COUNT, 'Adet', 1);
    $duration = $int('duration', 0, self::MAX_DURATION, 'Süre', 0);
    $status = $int('status', 0, 1, 'Durum', 1);

    if (!isset(self::CATEGORIES[$cat]) || !isset(self::CATEGORIES[$cat][1][$sub])) {
      $errors[] = 'Kategori / alt kategori geçersiz';
    }
    if ($currency !== 'ep' && $currency !== 'em') {
      $errors[] = 'Para birimi seçilmeli';
    }
    if ($currency === 'ep' && $bonus > $price) {
      $errors[] = 'Bonus EM, EP fiyatından büyük olamaz (oyun ürünü EM ürünü sayar)';
    }

    $row = [
      'categoryID'     => $cat,
      'subCategoryID'  => $sub,
      'itemVnum'       => $vnum,
      'itemPrice'      => $currency === 'em' ? 0 : $price,
      'itemPriceOld'   => $old,
      'itemCount'      => $count,
      'itemSocketZero' => $duration,
      'itemMark'       => $currency === 'em' ? $price : $bonus,
      'status'         => $status,
    ];

    for ($i = 0; $i < 6; $i++) {
      $row['socket' . $i] = $int('socket' . $i, 0, 2147483647, 'Soket ' . ($i + 1), 0);
    }

    $known = array_column($this->Bonuses(), 'id');
    for ($i = 0; $i < 7; $i++) {
      $type = $int('type' . $i, 0, 255, 'Efsun ' . ($i + 1), 0);
      $value = $int('value' . $i, -32768, 32767, 'Efsun ' . ($i + 1) . ' değeri', 0);
      if ($type > 0 && $known && !in_array($type, $known, true)) {
        $errors[] = 'Efsun ' . ($i + 1) . ': tanımsız efsun';
      }
      $row['type' . $i] = $type;
      $row['value' . $i] = $type > 0 ? $value : 0;
    }

    if (!$errors) {
      $proto = $this->Proto($vnum, $db);
      if (!$proto) {
        $errors[] = 'Bu vnum item_proto tablosunda yok';
      } elseif (!$proto['stackable'] && $count > 1) {
        $errors[] = 'Bu eşya istiflenemez, adet 1 olmalı';
      }
    }

    return $errors ? ['ok' => false, 'error' => implode('<br>', $errors)] : ['ok' => true, 'row' => $row];
  }

  /** itemID otomatik artmadigi icin en buyuk numaranin bir fazlasi alinir */
  public function Insert(array $row, $db): int
  {
    for ($try = 0; $try < 3; $try++) {
      $id = (int) $this->Rows($db, 'SELECT IFNULL(MAX(itemID), 0) + 1 AS n FROM player.item_shop_table')[0]['n'];
      $columns = array_merge(['itemID'], array_keys($row));
      $values = array_merge([$id], array_values($row));
      try {
        $ok = $db->query('INSERT INTO player.item_shop_table (`' . implode('`,`', $columns) . '`) VALUES ('
          . implode(',', array_fill(0, count($values), '?')) . ')', $values);
      } catch (\Throwable $e) {
        log_message('error', 'NesneMarket ekleme: ' . $e->getMessage());
        $ok = false;
      }
      if ($ok) {
        return $id;
      }
    }
    throw new \RuntimeException('Ürün eklenemedi');
  }

  public function Update(int $id, array $row, $db): bool
  {
    $set = [];
    foreach (array_keys($row) as $column) {
      $set[] = '`' . $column . '` = ?';
    }
    $values = array_values($row);
    $values[] = $id;
    return (bool) $db->query('UPDATE player.item_shop_table SET ' . implode(', ', $set) . ' WHERE itemID = ?', $values);
  }

  public function Toggle(int $id, $db): bool
  {
    $db->query('UPDATE player.item_shop_table SET status = IF(status = 1, 0, 1) WHERE itemID = ?', [$id]);
    return $db->affectedRows() === 1;
  }

  /** Kopya pasif olusturulur; duzenlenip aktif edilir */
  public function Duplicate(int $id, $db): int
  {
    $rows = $this->Rows($db, 'SELECT * FROM player.item_shop_table WHERE itemID = ?', [$id]);
    if (!$rows) {
      throw new \RuntimeException('Ürün bulunamadı');
    }
    $row = $rows[0];
    unset($row['itemID']);
    $row['status'] = 0;
    return $this->Insert($row, $db);
  }

  public function Delete(int $id, $db): bool
  {
    $db->query('DELETE FROM player.item_shop_table WHERE itemID = ?', [$id]);
    return $db->affectedRows() === 1;
  }

  /* ------------------------------------------------------------------ satis gecmisi */

  public function Sales($db, string $q, string $currency, int $page): array
  {
    $where = [];
    $binds = [];
    $q = trim($q);
    if ($q !== '') {
      $like = '%' . $this->Like($this->Latin($q)) . '%';
      $part = 'l.alan LIKE ? OR l.item_isim LIKE ? OR a.login LIKE ?';
      array_push($binds, $like, $like, $like);
      if (preg_match('/^\d{1,9}\z/', $q)) {
        $part .= ' OR l.item_kod = ? OR l.account_id = ?';
        array_push($binds, (int) $q, (int) $q);
      }
      $where[] = '(' . $part . ')';
    }
    if ($currency === 'ep' || $currency === 'em') {
      $where[] = 'l.currency = ?';
      $binds[] = $currency === 'em' ? 1 : 0;
    }
    $from = ' FROM player.log_market l LEFT JOIN account.account a ON a.id = l.account_id'
      . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

    $total = (int) $this->Rows($db, 'SELECT COUNT(*) AS c' . $from, $binds)[0]['c'];
    $pages = max(1, (int) ceil($total / self::SALES_PER_PAGE));
    $page = max(1, min($page, $pages));

    $rows = [];
    $sql = 'SELECT l.*, a.login' . $from . ' ORDER BY l.log_no DESC LIMIT ' . self::SALES_PER_PAGE
      . ' OFFSET ' . (($page - 1) * self::SALES_PER_PAGE);
    foreach ($this->Rows($db, $sql, $binds) as $r) {
      $rows[] = [
        'no'        => (int) $r['log_no'],
        'date'      => (string) $r['tarih'],
        'player'    => $this->Utf($r['alan']),
        'login'     => $this->Utf($r['login']),
        'accountId' => (int) $r['account_id'],
        'item'      => $this->Utf($r['item_isim']),
        'vnum'      => (int) $r['item_kod'],
        'icon'      => $this->Icon((int) $r['item_kod']),
        'count'     => (int) $r['count'],
        'shopId'    => (int) $r['shop_id'],
        'price'     => (int) $r['price'],
        'currency'  => (int) $r['currency'] === 1 ? 'em' : 'ep',
      ];
    }
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
  }

  /* ------------------------------------------------------------------ EP / EM yukleme */

  public function SearchAccounts(string $q, $db): array
  {
    $like = $this->Like($this->Latin(trim($q))) . '%';
    $rows = $this->Rows($db,
      'SELECT a.id, a.login, a.cash, a.mileage,'
      . ' (SELECT GROUP_CONCAT(p.name SEPARATOR \', \') FROM player.player p WHERE p.account_id = a.id) AS chars'
      . ' FROM account.account a'
      . ' WHERE a.login LIKE ? OR a.id IN (SELECT account_id FROM player.player WHERE name LIKE ?)'
      . ' ORDER BY a.login LIMIT 10', [$like, $like]);
    $out = [];
    foreach ($rows as $r) {
      $out[] = [
        'id'    => (int) $r['id'],
        'login' => $this->Utf($r['login']),
        'ep'    => (int) $r['cash'],
        'em'    => (int) $r['mileage'],
        'chars' => $this->Utf($r['chars']),
      ];
    }
    return $out;
  }

  public function Account(int $id, $db): ?array
  {
    $rows = $this->Rows($db, 'SELECT id, login, cash, mileage FROM account.account WHERE id = ?', [$id]);
    if (!$rows) {
      return null;
    }
    return [
      'id'    => (int) $rows[0]['id'],
      'login' => $this->Utf($rows[0]['login']),
      'ep'    => (int) $rows[0]['cash'],
      'em'    => (int) $rows[0]['mileage'],
    ];
  }

  public function AddBalance(int $accountId, int $ep, int $em, $db): bool
  {
    $db->query(
      'UPDATE account.account SET cash = cash + ?, mileage = mileage + ?'
      . ' WHERE id = ? AND cash + ? <= ? AND mileage + ? <= ?',
      [$ep, $em, $accountId, $ep, self::MAX_BALANCE, $em, self::MAX_BALANCE]
    );
    return $db->affectedRows() === 1;
  }
}
