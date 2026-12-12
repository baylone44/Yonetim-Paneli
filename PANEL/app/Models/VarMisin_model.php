<?php
namespace App\Models;

/**
 * Var misin Yok musun? (24 kutulu oyun) - odul ve giris limiti yonetimi.
 * Tablolar: player.deal_prize (slot 1..24, value), player.deal_config (k, v).
 * Oyun sunucusu degerleri her oyun basinda / pencere acilisinda (en fazla 3 sn gecikmeyle) DB'den okur: rebootsuz.
 */
class VarMisin_model
{
  public const DEFAULT_PRIZES = [2,5,7,10,12,15,17,20,22,25,27,32,35,40,45,50,62,75,80,85,90,95,100,125];

  public function EnsureSchema($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS player.deal_prize (slot TINYINT UNSIGNED NOT NULL PRIMARY KEY, value INT UNSIGNED NOT NULL DEFAULT 1) ENGINE=MyISAM DEFAULT CHARSET=latin5");
    $db->query("CREATE TABLE IF NOT EXISTS player.deal_config (k VARCHAR(32) NOT NULL PRIMARY KEY, v INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=MyISAM DEFAULT CHARSET=latin5");
    $rows = $db->query("SELECT COUNT(*) c FROM player.deal_prize")->getRow();
    if ((int)($rows->c ?? 0) === 0) {
      foreach (self::DEFAULT_PRIZES as $i => $v) {
        $db->query("INSERT IGNORE INTO player.deal_prize (slot, value) VALUES (" . ($i + 1) . ", " . (int)$v . ")");
      }
    }
    $db->query("INSERT IGNORE INTO player.deal_config (k, v) VALUES ('min_coin', 50), ('max_coin', 500)");
  }

  /** @return array{prizes:int[],min:int,max:int} */
  public function Get($db): array
  {
    $this->EnsureSchema($db);
    $prizes = self::DEFAULT_PRIZES;
    foreach ($db->query("SELECT slot, value FROM player.deal_prize WHERE slot BETWEEN 1 AND 24")->getResultArray() as $r) {
      $prizes[(int)$r['slot'] - 1] = (int)$r['value'];
    }
    $min = 50; $max = 500;
    foreach ($db->query("SELECT k, v FROM player.deal_config")->getResultArray() as $r) {
      if ($r['k'] === 'min_coin') $min = (int)$r['v'];
      if ($r['k'] === 'max_coin') $max = (int)$r['v'];
    }
    return ['prizes' => $prizes, 'min' => $min, 'max' => $max];
  }

  /**
   * @param int[] $prizes 24 deger
   * @return array{ok:bool,msg:string}
   */
  public function Save($db, array $prizes, int $min, int $max): array
  {
    if (count($prizes) !== 24) {
      return ['ok' => false, 'msg' => '24 kutunun hepsi doldurulmali.'];
    }
    foreach ($prizes as $v) {
      if ($v < 1 || $v > 100000) {
        return ['ok' => false, 'msg' => 'Odul degerleri 1 ile 100000 arasinda olmali.'];
      }
    }
    if ($min < 50 || $min % 50 !== 0 || $max % 50 !== 0 || $max < $min || $max > 5000) {
      return ['ok' => false, 'msg' => 'Giris ucreti 50 ve katlari olmali; en az 50, en fazla 5000; en cok degeri en azdan kucuk olamaz.'];
    }
    $this->EnsureSchema($db);
    foreach ($prizes as $i => $v) {
      $db->query("REPLACE INTO player.deal_prize (slot, value) VALUES (" . ($i + 1) . ", " . (int)$v . ")");
    }
    $db->query("REPLACE INTO player.deal_config (k, v) VALUES ('min_coin', " . (int)$min . "), ('max_coin', " . (int)$max . ")");
    return ['ok' => true, 'msg' => 'Kaydedildi. Oyuna en gec 3 saniye icinde, rebootsuz yansir.'];
  }
}
