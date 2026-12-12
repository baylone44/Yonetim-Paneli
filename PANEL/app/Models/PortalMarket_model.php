<?php
namespace App\Models;

/**
 * Oyuncu portali market katmani.
 *
 * Veri (panelde Web Market ekraninda yonetilir; ayni tablolar):
 *   shop_menu : kategoriler (ana: status=0, alt: mainmenu=ana.id & status=1)
 *   items     : tekil urunler (packet_id=0)  | kutu icerigi (packet_id=boxes.id)
 *   boxes     : paketler (indirim>0 ise o fiyat gecerli)
 * Para birimi: account.account.cash (EP). Teslim: player.item, window=MALL (Nesne Market).
 *
 * Guvenlik: fiyat her zaman sunucuda veritabanindan hesaplanir, istemciden fiyat/adet alinmaz.
 * EP tek bir kosullu UPDATE ile dusulur (cash >= tutar), hesap bazli GET_LOCK ile islemler
 * sirayla yurur. player.item MyISAM oldugundan islem geri alinamaz: teslim basarisiz olursa
 * EP elle iade edilir ve stok geri yazilir.
 */
class PortalMarket_model
{
  /** Bakiye sutunu: otonom kesif account.account'ta cash / coins / ep / dragon_coin'den hangisi kullaniliyorsa onu ayarlara yazar. */
  public static function bakiyeSutunu(): string
  {
    static $s = null;
    if ($s === null) {
      $c = \ServerConfig::load();
      $s = preg_match('/^[A-Za-z0-9_]{1,32}$/', (string) ($c['BakiyeSutunu'] ?? '')) ? (string) $c['BakiyeSutunu'] : 'cash';
    }
    return $s;
  }

  const MALL_COLS = 5;
  const MALL_ROWS = 9;

  private $game = null;
  private $shop = null;

  private function Game()
  {
    if ($this->game === null) {
      $this->game = \Config\Database::connect('metin2');
      $this->game->initialize();
    }
    return $this->game;
  }

  private function Shop()
  {
    if ($this->shop === null) {
      $this->shop = \Config\Database::connect('webshop');
      $this->shop->initialize();
    }
    return $this->shop;
  }

  public function Hazir(): bool
  {
    try {
      foreach (['boxes', 'items', 'shop_menu'] as $t) {
        if (!$this->Shop()->tableExists($t)) {
          return false;
        }
      }
      return true;
    } catch (\Throwable $e) {
      return false;
    }
  }

  /* ---------------------------------------------------------------- listeleme */

  /** [['id','name','alt'=>[...]]] */
  public function Kategoriler(): array
  {
    try {
      $rows = $this->Shop()->query('SELECT id, name, mainmenu, status, owner FROM shop_menu ORDER BY owner ASC, id ASC')->getResultArray();
    } catch (\Throwable $e) {
      log_message('error', 'Market kategori: ' . $e->getMessage());
      return [];
    }
    $ana = [];
    foreach ($rows as $r) {
      if ((int) $r['mainmenu'] === 0 && (int) $r['status'] === 0) {
        $ana[(int) $r['id']] = ['id' => (int) $r['id'], 'name' => $r['name'], 'alt' => []];
      }
    }
    foreach ($rows as $r) {
      $ust = (int) $r['mainmenu'];
      if ($ust > 0 && (int) $r['status'] === 1 && isset($ana[$ust])) {
        $ana[$ust]['alt'][] = ['id' => (int) $r['id'], 'name' => $r['name']];
      }
    }
    return array_values($ana);
  }

  public function Kategori(int $id): ?array
  {
    try {
      $r = $this->Shop()->query('SELECT id, name, mainmenu, status FROM shop_menu WHERE id = ?', [$id])->getRowArray();
      return $r ?: null;
    } catch (\Throwable $e) {
      return null;
    }
  }

  /** Bir kategorideki (ana kategoriyse alt kategoriler dahil) tekil urunler. */
  public function Urunler(int $kategoriId): array
  {
    $kat = $this->Kategori($kategoriId);
    if (!$kat) {
      return [];
    }
    $ids = [$kategoriId];
    if ((int) $kat['mainmenu'] === 0) {
      foreach ($this->Shop()->query('SELECT id FROM shop_menu WHERE mainmenu = ? AND status = 1', [$kategoriId])->getResultArray() as $a) {
        $ids[] = (int) $a['id'];
      }
    }
    $in = implode(',', array_map('intval', $ids));
    $rows = $this->Shop()->query(
      "SELECT id, item_id, vnum, item_name, item_image, coins, unit_price, count_1, count_2, count_3, count_4, count_5,
              discount_1, discount_2, discount_3, discount_4, discount_5, description, item_time, socket0
       FROM items WHERE packet_id = 0 AND durum = 1 AND kategori_id IN ($in) ORDER BY buy_count DESC, id DESC LIMIT 300"
    )->getResultArray();
    foreach ($rows as &$r) {
      $r['secenekler'] = $this->Secenekler($r);
    }
    unset($r);
    return $rows;
  }

  public function Urun(int $itemId): ?array
  {
    $r = $this->Shop()->query('SELECT * FROM items WHERE item_id = ? AND packet_id = 0 AND durum = 1 LIMIT 1', [$itemId])->getRowArray();
    return $r ?: null;
  }

  /** @return array<int,array{no:int,adet:int,indirim:int,fiyat:int}> */
  public function Secenekler(array $urun): array
  {
    $out = [];
    $birim = max(1, (int) ($urun['unit_price'] ?? 1));
    for ($i = 1; $i <= 5; $i++) {
      $n = (int) ($urun['count_' . $i] ?? 0);
      if ($n < 1) {
        continue;
      }
      $ind = max(0, min(100, (int) ($urun['discount_' . $i] ?? 0)));
      $fiyat = (int) floor($n * ((int) $urun['coins'] - ((int) $urun['coins'] * $ind / 100)));
      $out[] = ['no' => $i, 'adet' => $n * $birim, 'paket' => $n, 'indirim' => $ind, 'fiyat' => max(0, $fiyat)];
    }
    return $out;
  }

  public function KutuFiyat(array $kutu): int
  {
    $n = (int) $kutu['normal'];
    $i = (int) $kutu['indirim'];
    return ($i > 0 && $i < $n) ? $i : $n;
  }

  public function Kutular(): array
  {
    try {
      $rows = $this->Shop()->query(
        "SELECT b.*, (SELECT COUNT(*) FROM items i WHERE i.packet_id = b.id) AS icerik_say FROM boxes b
         WHERE (b.finish < '0002-01-01' AND b.stock > 0) OR b.finish >= NOW() ORDER BY b.id DESC LIMIT 200"
      )->getResultArray();
    } catch (\Throwable $e) {
      log_message('error', 'Market kutu: ' . $e->getMessage());
      return [];
    }
    foreach ($rows as &$r) {
      $r['fiyat'] = $this->KutuFiyat($r);
      $r['tarihli'] = (int) substr((string) $r['finish'], 0, 4) > 1;
    }
    unset($r);
    return $rows;
  }

  public function Kutu(int $id): ?array
  {
    $r = $this->Shop()->query('SELECT * FROM boxes WHERE id = ?', [$id])->getRowArray();
    if (!$r) {
      return null;
    }
    $r['fiyat'] = $this->KutuFiyat($r);
    $r['tarihli'] = (int) substr((string) $r['finish'], 0, 4) > 1;
    $r['icerik'] = $this->Shop()->query(
      'SELECT id, vnum, item_name, item_image, unit_price, item_time, socket0 FROM items WHERE packet_id = ? ORDER BY id ASC', [$id]
    )->getResultArray();
    return $r;
  }

  public function Bakiye(int $aid): int
  {
    try {
      return (int) ($this->Game()->query('SELECT `' . self::bakiyeSutunu() . '` AS cash FROM account.account WHERE id = ?', [$aid])->getRow()->cash ?? 0);
    } catch (\Throwable $e) {
      return 0;
    }
  }

  /* ---------------------------------------------------------------- satin alma */

  /** Tekil urun: $secenek 1..5 */
  public function SatinAlUrun(int $aid, int $itemId, int $secenek): array
  {
    $urun = $this->Urun($itemId);
    if (!$urun) {
      return ['ok' => false, 'error' => 'Ürün bulunamadı veya satışta değil.'];
    }
    $sec = null;
    foreach ($this->Secenekler($urun) as $s) {
      if ($s['no'] === $secenek) {
        $sec = $s;
      }
    }
    if (!$sec) {
      return ['ok' => false, 'error' => 'Geçersiz adet seçeneği.'];
    }
    $satir = $urun;
    $satir['unit_price'] = $sec['adet'];       // teslim edilecek toplam adet
    return $this->Isle($aid, $sec['fiyat'], [$satir], function () use ($urun, $sec, $aid) {
      $this->Shop()->query('UPDATE items SET buy_count = buy_count + 1 WHERE id = ?', [(int) $urun['id']]);
    }, null, $urun['item_name'] . ' x' . $sec['adet'], (int) $urun['item_id'], (string) $urun['item_image'], (int) $urun['vnum'], 0);
  }

  public function SatinAlKutu(int $aid, int $kutuId): array
  {
    $kutu = $this->Kutu($kutuId);
    if (!$kutu) {
      return ['ok' => false, 'error' => 'Paket bulunamadı.'];
    }
    if (!$kutu['icerik']) {
      return ['ok' => false, 'error' => 'Bu paketin içeriği henüz tanımlanmamış.'];
    }
    if ($kutu['tarihli']) {
      if (strtotime((string) $kutu['finish']) < time()) {
        return ['ok' => false, 'error' => 'Bu paketin satış süresi dolmuş.'];
      }
    } elseif ((int) $kutu['stock'] < 1) {
      return ['ok' => false, 'error' => 'Bu paket tükendi.'];
    }
    $stokluMu = !$kutu['tarihli'];
    $ad = (string) $kutu['name'];
    $stokAl = function () use ($kutuId, $stokluMu) {
      if (!$stokluMu) {
        return true;
      }
      $this->Shop()->query('UPDATE boxes SET stock = stock - 1 WHERE id = ? AND stock > 0', [$kutuId]);
      return $this->Shop()->affectedRows() === 1;
    };
    $stokIade = function () use ($kutuId, $stokluMu) {
      if ($stokluMu) {
        $this->Shop()->query('UPDATE boxes SET stock = stock + 1 WHERE id = ?', [$kutuId]);
      }
    };
    $satirlar = [];
    foreach ($kutu['icerik'] as $i) {
      $full = $this->Shop()->query('SELECT * FROM items WHERE id = ?', [(int) $i['id']])->getRowArray();
      if ($full) {
        $satirlar[] = $full;
      }
    }
    return $this->Isle($aid, (int) $kutu['fiyat'], $satirlar, null, [$stokAl, $stokIade], $ad, 0, '', 0, 1);
  }

  /**
   * Ortak akis: kilit -> bakiye/depo kontrolu -> EP dus -> teslim -> log.
   * $satirlar: items satirlari; teslim adedi satir['unit_price'].
   */
  private function Isle(int $aid, int $fiyat, array $satirlar, ?callable $basarili, $stok, string $ad, int $logItemId, string $logImage, int $logVnum, int $tur): array
  {
    $db = $this->Game();
    $kilit = 'portal_market_' . $aid;
    $got = $db->query('SELECT GET_LOCK(?, 8) AS l', [$kilit])->getRow();
    if (!$got || (int) $got->l !== 1) {
      return ['ok' => false, 'error' => 'İşlem sırası dolu, birkaç saniye sonra tekrar deneyin.'];
    }
    $dusuldu = false;
    $stokAlindi = false;
    try {
      $hesap = $db->query('SELECT id, login, `' . self::bakiyeSutunu() . '` AS cash, mileage, status FROM account.account WHERE id = ?', [$aid])->getRowArray();
      if (!$hesap || strtoupper((string) $hesap['status']) !== 'OK') {
        return ['ok' => false, 'error' => 'Hesap kullanılamıyor.'];
      }
      if ($fiyat < 0) {
        return ['ok' => false, 'error' => 'Geçersiz fiyat.'];
      }
      if ((int) $hesap['cash'] < $fiyat) {
        return ['ok' => false, 'error' => 'Yetersiz EP. Gerekli: ' . $fiyat . ', bakiyeniz: ' . (int) $hesap['cash'] . '.'];
      }
      // depoda yer ayir (once planla, sonra yaz)
      $konumlar = $this->YerPlanla($aid, $satirlar);
      if ($konumlar === null) {
        return ['ok' => false, 'error' => 'Nesne Market deponuzda yeterli boş yer yok.'];
      }
      if (is_array($stok) && !$stok[0]()) {
        return ['ok' => false, 'error' => 'Bu paket tükendi.'];
      }
      $stokAlindi = is_array($stok);
      if ($fiyat > 0) {
        $db->query('UPDATE account.account SET `' . self::bakiyeSutunu() . '` = `' . self::bakiyeSutunu() . '` - ? WHERE id = ? AND `' . self::bakiyeSutunu() . '` >= ?', [$fiyat, $aid, $fiyat]);
        if ($db->affectedRows() !== 1) {
          if ($stokAlindi) {
            $stok[1]();
          }
          return ['ok' => false, 'error' => 'Yetersiz EP.'];
        }
        $dusuldu = true;
      }
      $yazilan = [];
      try {
        foreach ($satirlar as $k => $s) {
          $yazilan[] = $this->Teslim($aid, $s, $konumlar[$k]);
        }
      } catch (\Throwable $e) {
        log_message('error', 'Market teslim: ' . $e->getMessage());
        foreach ($yazilan as $id) {
          $db->query('DELETE FROM player.item WHERE id = ? AND owner_id = ? AND window = ?', [$id, $aid, 'MALL']);
        }
        if ($dusuldu) {
          $db->query('UPDATE account.account SET `' . self::bakiyeSutunu() . '` = `' . self::bakiyeSutunu() . '` + ? WHERE id = ?', [$fiyat, $aid]);
        }
        if ($stokAlindi) {
          $stok[1]();
        }
        return ['ok' => false, 'error' => 'Teslimat sırasında hata oluştu, EP iade edildi.'];
      }
      if ($fiyat > 0) {
        $ayar = model('Portal_model')->Ayarlar();
        if (($ayar['cash_to_mileage_reward'] ?? '0') === '1') {
          $db->query('UPDATE account.account SET mileage = mileage + ? WHERE id = ?', [$fiyat, $aid]);
        }
      }
      if ($basarili) {
        try {
          $basarili();
        } catch (\Throwable $e) {
        }
      }
      $this->Kayit($aid, (string) $hesap['login'], $logItemId, $logImage, $logVnum, $ad, $fiyat, count($satirlar), $tur);
      return ['ok' => true, 'ad' => $ad, 'fiyat' => $fiyat, 'kalan' => (int) $hesap['cash'] - $fiyat];
    } finally {
      $db->query('SELECT RELEASE_LOCK(?)', [$kilit]);
    }
  }

  private function Kayit(int $aid, string $login, int $itemId, string $image, int $vnum, string $ad, int $fiyat, int $adet, int $tur): void
  {
    try {
      $this->Shop()->query(
        'INSERT INTO items_log (account_id, account_name, item_id, item_image, vnum, item_name, coins, adet, tarih, tur) VALUES (?,?,?,?,?,?,?,?,NOW(),?)',
        [$aid, $login, $itemId, $image, $vnum, mb_substr($ad, 0, 250), $fiyat, $adet, $tur]
      );
    } catch (\Throwable $e) {
      log_message('error', 'Market log: ' . $e->getMessage());
    }
  }

  /* ---------------------------------------------------------------- depo (MALL 5x9) */

  private function Boyut(int $vnum): int
  {
    try {
      $r = $this->Game()->query('SELECT size FROM player.item_proto WHERE vnum = ? LIMIT 1', [$vnum])->getRow();
      return max(1, min(3, (int) ($r->size ?? 1)));
    } catch (\Throwable $e) {
      return 1;
    }
  }

  /** Her satir icin bos konum listesi; sigmiyorsa null. */
  private function YerPlanla(int $aid, array $satirlar): ?array
  {
    $dolu = [];
    $rows = $this->Game()->query(
      "SELECT i.pos, COALESCE(p.size, 1) AS size FROM player.item i LEFT JOIN player.item_proto p ON p.vnum = i.vnum
       WHERE i.owner_id = ? AND i.window = 'MALL'", [$aid]
    )->getResultArray();
    foreach ($rows as $r) {
      $boy = max(1, min(3, (int) $r['size']));
      for ($k = 0; $k < $boy; $k++) {
        $dolu[(int) $r['pos'] + $k * self::MALL_COLS] = true;
      }
    }
    $out = [];
    foreach ($satirlar as $s) {
      $boy = $this->Boyut((int) $s['vnum']);
      $bulundu = null;
      for ($pos = 0; $pos < self::MALL_COLS * self::MALL_ROWS && $bulundu === null; $pos++) {
        if (intdiv($pos, self::MALL_COLS) + $boy > self::MALL_ROWS) {
          break;
        }
        $bos = true;
        for ($k = 0; $k < $boy; $k++) {
          if (isset($dolu[$pos + $k * self::MALL_COLS])) {
            $bos = false;
            break;
          }
        }
        if ($bos) {
          $bulundu = $pos;
        }
      }
      if ($bulundu === null) {
        return null;
      }
      for ($k = 0; $k < $boy; $k++) {
        $dolu[$bulundu + $k * self::MALL_COLS] = true;
      }
      $out[] = $bulundu;
    }
    return $out;
  }

  /** player.item satiri ekler (id AUTO_INCREMENT). Eklenen id doner. */
  private function Teslim(int $aid, array $s, int $pos): int
  {
    $adet = max(1, (int) $s['unit_price']);
    $sock = [];
    for ($i = 0; $i < 6; $i++) {
      $sock[$i] = (int) ($s['socket' . $i] ?? 0);
    }
    $simdi = time();
    $zaman = (int) ($s['item_time'] ?? 0);
    if ($zaman === 1) {
      $sock[0] += $simdi;
    } elseif ($zaman === 2) {
      $sock[0] += $simdi;
      $sock[1] += $simdi;
      $sock[2] += $simdi;
    }
    $cols = ['owner_id', 'window', 'pos', 'count', 'vnum'];
    $vals = [$aid, 'MALL', $pos, $adet, (int) $s['vnum']];
    for ($i = 0; $i < 6; $i++) {
      $cols[] = 'socket' . $i;
      $vals[] = $sock[$i];
    }
    for ($i = 0; $i < 7; $i++) {
      $cols[] = 'attrtype' . $i;
      $vals[] = (int) ($s['attrtype' . $i] ?? 0);
      $cols[] = 'attrvalue' . $i;
      $vals[] = (int) ($s['attrvalue' . $i] ?? 0);
    }
    $ph = implode(',', array_fill(0, count($cols), '?'));
    $this->Game()->query('INSERT INTO player.item (' . implode(',', $cols) . ') VALUES (' . $ph . ')', $vals);
    $id = (int) $this->Game()->insertID();
    if ($id < 1) {
      throw new \RuntimeException('item id alinamadi');
    }
    return $id;
  }
}
