<?php
/**
 * Oyun item_shop_table  ->  Silverius itemshop_category + itemshop_item
 *
 * Kurulum:
 *   C:\xampp\htdocs\app\Helpers\nesne_market_import_from_game.php
 *
 * NesneMarket.php icine ekle:
 *
 *   public function OyundanCek()
 *   {
 *     if (!IsAllowedViewModule('nesneMarketEsyaEkleyebilsin')) {
 *       return redirect()->to(base_url('YetkisizErisim'));
 *     }
 *     require_once APPPATH . 'Helpers/nesne_market_import_from_game.php';
 *     $r = nesne_market_import_from_game();
 *     if (!empty($r['ok'])) {
 *       responseResult('success', 'Oyundan cekildi: '.$r['items'].' item, '.$r['cats'].' kategori');
 *     }
 *     responseResult('error', $r['error'] ?? 'import fail');
 *   }
 *
 * Routes gerekmez (CI autoRoute). Tarayici:
 *   http://localhost/NesneMarket/OyundanCek
 * veya esya sayfasina buton.
 */

function nesne_market_import_db()
{
    $host = defined('Metin2Host') ? Metin2Host : '127.0.0.1';
    $user = defined('Metin2User') ? Metin2User : '';
    $pass = defined('Metin2Password') ? Metin2Password : '';
    $mysqli = @new mysqli($host, $user, $pass, defined('Metin2DbName') ? Metin2DbName : 'player', defined('Metin2DbPort') ? Metin2DbPort : 3306);
    if ($mysqli->connect_errno) {
        return null;
    }
    $mysqli->set_charset('latin5');
    // cat_id=0 insert icin (oyun kategori 0)
    $mysqli->query("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_AUTO_VALUE_ON_ZERO')");
    return $mysqli;
}

function nesne_market_import_from_game(): array
{
    $db = nesne_market_import_db();
    if (!$db) {
        return ['ok' => false, 'error' => 'db connect'];
    }

    // 1) kategoriler: distinct categoryID (+ subCategoryID ana alt)
    $cats = [];
    $q = $db->query("SELECT DISTINCT categoryID FROM item_shop_table ORDER BY categoryID");
    if (!$q) {
        $e = $db->error;
        $db->close();
        return ['ok' => false, 'error' => $e];
    }
    while ($r = $q->fetch_assoc()) {
        $cats[] = (int) $r['categoryID'];
    }

    $catCount = 0;
    foreach ($cats as $cid) {
        // Silverius ust kategori = 255; oyun categoryID'lerini ana kategori yap
        $name = 'Kategori ' . $cid;
        // cat_id'yi oyun categoryID ile ayni tut (panel select / sync uyumu)
        $stmt = $db->prepare(
            "INSERT INTO itemshop_category (cat_id, cat_main_id, cat_name)
             VALUES (?, 255, ?)
             ON DUPLICATE KEY UPDATE cat_name=VALUES(cat_name), cat_main_id=255"
        );
        $stmt->bind_param('is', $cid, $name);
        $stmt->execute();
        $stmt->close();
        $catCount++;
    }

    // 2) itemler
    $items = $db->query("SELECT * FROM item_shop_table");
    if (!$items) {
        $e = $db->error;
        $db->close();
        return ['ok' => false, 'error' => $e];
    }

    $itemCount = 0;
    while ($row = $items->fetch_assoc()) {
        $id    = (int) $row['itemID'];
        $cat   = (int) $row['categoryID'];
        $vnum  = (int) $row['itemVnum'];
        $price = (int) $row['itemPrice'];
        $count = (int) $row['itemCount'];
        $sock0 = (int) $row['itemSocketZero'];
        if ($count <= 0) {
            $count = 1;
        }
        $name = 'Item ' . $vnum;

        // item_proto'dan isim (varsa)
        $pn = $db->query("SELECT locale_name FROM item_proto WHERE vnum={$vnum} LIMIT 1");
        if ($pn && ($pr = $pn->fetch_assoc()) && !empty($pr['locale_name'])) {
            $name = $pr['locale_name'];
        }

        // Kolon seti: vnum/price/count (bizim duzeltilmis sema)
        $sql = "INSERT INTO itemshop_item
            (id, category_id, vnum, item_name, price, count, time_type, price_type,
             socket0, socket1, socket2, socket3,
             attrtype0, attrvalue0, attrtype1, attrvalue1, attrtype2, attrvalue2,
             attrtype3, attrvalue3, attrtype4, attrvalue4, attrtype5, attrvalue5,
             attrtype6, attrvalue6, status, sell_count)
          VALUES (?,?,?,?,?,?,0,0,?,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,1,0)
          ON DUPLICATE KEY UPDATE
            category_id=VALUES(category_id),
            vnum=VALUES(vnum),
            item_name=VALUES(item_name),
            price=VALUES(price),
            count=VALUES(count),
            socket0=VALUES(socket0),
            status=1";

        $stmt = $db->prepare($sql);
        if (!$stmt) {
            // sell_count yoksa dusuk kolon seti dene
            $sql2 = "INSERT INTO itemshop_item
                (id, category_id, vnum, item_name, price, count, time_type, price_type,
                 socket0, socket1, socket2, socket3, status)
              VALUES (?,?,?,?,?,?,0,0,?,0,0,0,1)
              ON DUPLICATE KEY UPDATE
                category_id=VALUES(category_id), vnum=VALUES(vnum),
                item_name=VALUES(item_name), price=VALUES(price),
                count=VALUES(count), socket0=VALUES(socket0), status=1";
            $stmt = $db->prepare($sql2);
            if (!$stmt) {
                $db->close();
                return ['ok' => false, 'error' => 'prepare: ' . $db->error];
            }
            $stmt->bind_param('iiisiii', $id, $cat, $vnum, $name, $price, $count, $sock0);
        } else {
            $stmt->bind_param('iiisiii', $id, $cat, $vnum, $name, $price, $count, $sock0);
        }
        $stmt->execute();
        $stmt->close();
        $itemCount++;
    }

    $db->close();
    return ['ok' => true, 'cats' => $catCount, 'items' => $itemCount];
}
