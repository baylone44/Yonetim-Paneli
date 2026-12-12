<?php
namespace App\Models;
class Oyuncu_model
{
  protected $accountTable     = 'account.account';
  protected $playerTable      = 'player.player';
  protected $marketLogTable   = 'log.itemshop_log';
  protected $itemProtoTable   = 'player.item_proto';
  protected $mapIndexTable    = 'map_index';
  protected $iconTable        = 'item_icon';
  protected $itemTable        = 'player.item';
  protected $attrIDTable      = 'item_attr_id';
  protected $attrTextTable    = 'item_attr_text';
  protected $offlineShopTable = 'player.offline_shop_sales';
  protected $empireTable      = 'player.player_index';
  protected $awardTable       = 'player.item_award';

  public function OyuncuAra($column,$where,$db)
  {
    return $db->table($this->accountTable)
    ->where($column,$where)
    ->get()
    ->getRow();
  }

  public function OyuncuDetay($id)
  {
    if (GetFileCache('OyuncuDetay-'.Permalink($id))) {
      return GetFileCache('OyuncuDetay-'.Permalink($id));
    }else {
      $db   = \Config\Database::connect('metin2');
      $data = $db->table($this->accountTable)
      ->where('id',$id)
      ->get()
      ->getRow();
      CreateFileCache('OyuncuDetay-'.Permalink($id),$data,600);
      return $data;
    }
  }

  public function OyuncuHesaplari($account_id)
  {
    if (GetFileCache('OyuncuHesaplari-'.Permalink($account_id))) {
      return GetFileCache('OyuncuHesaplari-'.Permalink($account_id));
    }else {
      $db   = \Config\Database::connect('metin2');
      $data = $db->table($this->playerTable)
      ->where('account_id',$account_id)
      ->get()
      ->getResult();
      CreateFileCache('OyuncuHesaplari-'.Permalink($account_id),$data,600);
      return $data;
    }
  }

  public function OyuncuKontrol($id,$db)
  {
    return $db->table($this->accountTable)
    ->where('id',$id)
    ->get()
    ->getRow();
  }

  public function Guncelle($data,$id,$db)
  {
    return $db->table($this->accountTable)
    ->where('id',$id)
    ->update($data);
  }

  public function AjaxNesneMarketAra($player_pid,$search,$start,$length,$orderColumn,$orderType,$db)
  {
    return $db->table($this->marketLogTable)
    ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->marketLogTable.'.item_vnum','left')
    ->whereIn('player_pid',$player_pid)
    ->groupStart()
    ->orLike($this->marketLogTable.".item_vnum",$search)
    ->orLike($this->marketLogTable.".player_name",$search)
    ->groupEnd()
    ->orderBy($orderColumn,$orderType)
    ->limit($length,$start)
    ->get()
    ->getResult();
  }

  public function AjaxNesneMarket($player_pid,$start,$length,$orderColumn,$orderType,$db)
  {
    return $db->table($this->marketLogTable)
    ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->marketLogTable.'.item_vnum','left')
    ->whereIn('player_pid',$player_pid)
    ->orderBy($orderColumn,$orderType)
    ->limit($length,$start)
    ->get()
    ->getResult();
  }

  public function KarakterAra($column,$where,$db)
  {
    return $db->table($this->playerTable)
    ->where($column,$where)
    ->get()
    ->getRow();
  }

  public function KarakterDetay($id)
  {
    if (GetFileCache('KarakterDetay-'.Permalink($id))) {
      return GetFileCache('KarakterDetay-'.Permalink($id));
    }else {
      $db   = \Config\Database::connect('metin2');
      $data = $db->table($this->playerTable)
      ->where('id',$id)
      ->get()
      ->getRow();
      CreateFileCache('KarakterDetay-'.Permalink($id),$data,600);
      return $data;
    }
  }

  public function MapIndex($id)
  {
    if (GetFileCache('MapIndex-'.Permalink($id))) {
      return GetFileCache('MapIndex-'.Permalink($id));
    }else {
      $db   = \Config\Database::connect();
      $data = $db->table($this->mapIndexTable)
      ->where('id',$id)
      ->get()
      ->getRow();
      CreateFileCache('MapIndex-'.Permalink($id),$data,86400);
      return $data;
    }
  }

  public function KarakterKontrol($id,$db)
  {
    return $db->table($this->playerTable)
    ->select($this->accountTable.'.login')
    ->select($this->playerTable.'.*')
    ->join($this->accountTable,$this->accountTable.'.id='.$this->playerTable.'.account_id','left')
    ->where($this->playerTable.'.id',$id)
    ->get()
    ->getRow();
  }

  public function KarakterGuncelle($data,$id,$db)
  {
    return $db->table($this->playerTable)
    ->where('id',$id)
    ->update($data);
  }

  public function AjaxKarakterNesneMarketAra($player_pid,$search,$start,$length,$orderColumn,$orderType,$db)
  {
    return $db->table($this->marketLogTable)
    ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->marketLogTable.'.item_vnum','left')
    ->where('player_pid',$player_pid)
    ->groupStart()
    ->orLike($this->marketLogTable.".item_vnum",$search)
    ->groupEnd()
    ->orderBy($orderColumn,$orderType)
    ->limit($length,$start)
    ->get()
    ->getResult();
  }

  public function AjaxKarakterNesneMarket($player_pid,$start,$length,$orderColumn,$orderType,$db)
  {
    return $db->table($this->marketLogTable)
    ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->marketLogTable.'.item_vnum','left')
    ->where('player_pid',$player_pid)
    ->orderBy($orderColumn,$orderType)
    ->limit($length,$start)
    ->get()
    ->getResult();
  }

  public function AjaxAra($query,$db)
  {
    header('Content-Type: text/html; charset=latin5');
    return $db->query($query)->getResult();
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

  public function EnvanterEsyalari($id)
  {
    if (GetFileCache('EnvanterEsyalari-'.Permalink($id))) {
      return GetFileCache('EnvanterEsyalari-'.Permalink($id));
    }else {
      $db   = \Config\Database::connect('metin2');
      $data = $db->table($this->itemTable)
      ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->itemTable.'.vnum','left')
      ->where('owner_id',$id)
      ->get()
      ->getResult();
      CreateFileCache('EnvanterEsyalari-'.Permalink($id),$data,600);
      return $data;
    }
  }

  public function EfsunlarID()
  {
    if (GetFileCache('EfsunlarID')) {
      return GetFileCache('EfsunlarID');
    }else {
      $db   = \Config\Database::connect();
      $data = $db->table($this->attrIDTable)
      ->get()
      ->getResult();
      CreateFileCache('EfsunlarID',$data,86400);
      return $data;
    }
  }

  public function EfsunlarText()
  {
    if (GetFileCache('EfsunlarText')) {
      return GetFileCache('EfsunlarText');
    }else {
      $db   = \Config\Database::connect();
      $data = $db->table($this->attrTextTable)
      ->get()
      ->getResult();
      CreateFileCache('EfsunlarText',$data,86400);
      return $data;
    }
  }

  public function DepoVeNesneMarket($id)
  {
    if (GetFileCache('DepoVeNesneMarket-'.Permalink($id))) {
      return GetFileCache('DepoVeNesneMarket-'.Permalink($id));
    }else {
      $db   = \Config\Database::connect('metin2');
      $data = $db->table($this->itemTable)
      ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->itemTable.'.vnum','left')
      ->where('owner_id',$id)
      ->whereIn('window',['SAFEBOX','MALL'])
      ->get()
      ->getResult();
      CreateFileCache('DepoVeNesneMarket-'.Permalink($id),$data,600);
      return $data;
    }
  }

  public function AjaxKarakterPazarAra($buyer_id,$search,$start,$length,$orderColumn,$orderType,$db)
  {
    return $db->table($this->offlineShopTable)
    ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->offlineShopTable.'.item_vnum','left')
    ->where('buyer_id',$buyer_id)
    ->groupStart()
    ->orLike($this->offlineShopTable.".item_vnum",$search)
    ->groupEnd()
    ->orderBy($orderColumn,$orderType)
    ->limit($length,$start)
    ->get()
    ->getResult();
  }

  public function AjaxKarakterPazar($buyer_id,$start,$length,$orderColumn,$orderType,$db)
  {
    return $db->table($this->offlineShopTable)
    ->join($this->itemProtoTable,$this->itemProtoTable.'.vnum='.$this->offlineShopTable.'.item_vnum','left')
    ->where('buyer_id',$buyer_id)
    ->orderBy($orderColumn,$orderType)
    ->limit($length,$start)
    ->get()
    ->getResult();
  }

  public function OyuncuBayrak($id)
  {
    if (GetFileCache('OyuncuBayrak-'.Permalink($id))) {
      return GetFileCache('OyuncuBayrak-'.Permalink($id));
    }else {
      $db   = \Config\Database::connect('metin2');
      $data = $db->table($this->empireTable)
      ->where('id',$id)
      ->get()
      ->getRow();
      CreateFileCache('OyuncuBayrak-'.Permalink($id),$data,600);
      return $data;
    }
  }

  public function BayrakGuncelle($data,$id,$db)
  {
    return $db->table($this->empireTable)
    ->where('id',$id)
    ->update($data);
  }

  public function EsyaEkle($data,$db)
  {
    return $db->table($this->awardTable)->insert($data);
  }

  public function ItemProtoKontrol($vnum,$db)
  {
    return $db->table($this->itemProtoTable)
    ->where('vnum',$vnum)
    ->get()
    ->getRow();
  }

  /* =====================================================================
   *  Oyuncu & Karakter Yonetim Merkezi eklemeleri
   * ===================================================================== */

  /** EP (cash) / EM (mileage) bakiyesini atomik degistirir; yeni bakiyeyi dondurur */
  public function EpEmDegistir($id,$alan,$miktar,$db)
  {
    $alan = $alan==='mileage' ? 'mileage' : 'cash';
    $db->query("UPDATE account.account SET {$alan} = LEAST(2147483647, GREATEST(0, CAST({$alan} AS SIGNED) + ?)) WHERE id = ?",[(int)$miktar,(int)$id]);
    $row = $db->query("SELECT {$alan} AS bakiye FROM account.account WHERE id = ?",[(int)$id])->getRow();
    return $row ? (int)$row->bakiye : null;
  }

  /** Karakter silme kodu (social_id) */
  public function SilmeKoduYaz($id,$kod,$db)
  {
    return $db->query("UPDATE account.account SET social_id = ? WHERE id = ?",[(string)$kod,(int)$id]);
  }

  /** Ayni IP veya HWID (mac) paylasan diger hesaplar */
  public function YanHesaplar($hesap,$db)
  {
    $ips = [];
    $ip  = trim((string)($hesap->ip ?? ''));
    if ($ip!=='' && $ip!=='0' && $ip!=='0.0.0.0') { $ips[$ip] = $ip; }
    foreach ($db->query("SELECT DISTINCT ip FROM player.player WHERE account_id = ?",[(int)$hesap->id])->getResult() as $r) {
      $v = trim((string)$r->ip);
      if ($v!=='' && $v!=='0' && $v!=='0.0.0.0') { $ips[$v] = $v; }
    }
    $mac = trim((string)($hesap->mac ?? ''));
    if (strlen($mac)<4 || preg_match('/^[0:\-\.\s]+$/',$mac)) { $mac = ''; }
    if (!$ips && $mac==='') { return ['hesaplar' => [], 'ips' => [], 'mac' => '']; }

    $kosul = []; $bind = [(int)$hesap->id];
    if ($mac!=='') { $kosul[] = 'a.mac = ?'; $bind[] = $mac; }
    if ($ips) {
      $kosul[] = 'a.ip IN ?';  $bind[] = array_values($ips);
      $kosul[] = 'p.ip IN ?';  $bind[] = array_values($ips);
    }
    $sql = "SELECT a.id,a.login,a.ip,a.mac,a.cash,a.mileage,a.create_time,a.last_play,
            (a.status<>'OK' OR a.availDt>NOW()) AS yasakli,
            GROUP_CONCAT(DISTINCT CAST(p.name AS BINARY) SEPARATOR ', ') AS karakterler,
            MAX(p.last_play) AS son_oyun
            FROM account.account a
            LEFT JOIN player.player p ON p.account_id = a.id
            WHERE a.id <> ? AND (".implode(' OR ',$kosul).")
            GROUP BY a.id ORDER BY a.id DESC LIMIT 200";
    $rows = $db->query($sql,$bind)->getResult();
    foreach ($rows as $r) {
      $neden = [];
      if ($mac!=='' && $r->mac===$mac) { $neden[] = 'HWID'; }
      if ($ips && in_array($r->ip,$ips,true)) { $neden[] = 'IP'; }
      $r->neden = $neden ?: ['IP (karakter)'];
    }
    return ['hesaplar' => $rows, 'ips' => array_values($ips), 'mac' => $mac];
  }

  /** panel_ban_log + account.ban_log birlesik ban gecmisi */
  public function BanGecmisi($accountId,$db)
  {
    $out = [];
    try {
      foreach ($db->query("SELECT tur,sebep,sure,bitis,gm,tarih,kaynak,kaldirma_tarihi,kaldiran,kaldirma_notu FROM player.panel_ban_log WHERE account_id = ? ORDER BY tarih DESC LIMIT 200",[(int)$accountId])->getResult() as $r) {
        $out[] = (object)[
          'tarih'   => $r->tarih, 'tur' => $r->tur, 'sebep' => $r->sebep,
          'sure'    => (int)$r->sure, 'bitis' => $r->bitis, 'gm' => $r->gm,
          'kaynak'  => $r->kaynak, 'kaldirma' => $r->kaldirma_tarihi, 'kaldiran' => $r->kaldiran, 'not' => $r->kaldirma_notu,
        ];
      }
    } catch (\Throwable $e) { log_message('error','BanGecmisi panel_ban_log: '.$e->getMessage()); }
    try {
      foreach ($db->query("SELECT zeitpunkt,grund,typ,admin_id FROM account.ban_log WHERE account_id = ? ORDER BY zeitpunkt DESC LIMIT 100",[(int)$accountId])->getResult() as $r) {
        $out[] = (object)[
          'tarih'   => $r->zeitpunkt, 'tur' => 'eski:'.$r->typ, 'sebep' => $r->grund,
          'sure'    => 0, 'bitis' => null, 'gm' => '#'.$r->admin_id,
          'kaynak'  => 'ban_log', 'kaldirma' => null, 'kaldiran' => '', 'not' => '',
        ];
      }
    } catch (\Throwable $e) { log_message('error','BanGecmisi ban_log: '.$e->getMessage()); }
    usort($out,function($a,$b){ return strcmp((string)$b->tarih,(string)$a->tarih); });
    return $out;
  }

  /** Sekme rozetleri icin kayit sayilari (hesap) */
  public function HesapSayilari($accountId,$pidler,$db)
  {
    $s = ['karakter' => count($pidler), 'depo' => 0, 'market' => 0, 'pazar' => 0, 'ban' => 0, 'yan' => 0];
    $q = function($sql,$bind) use ($db) {
      try { $r = $db->query($sql,$bind)->getRow(); return $r ? (int)$r->c : 0; } catch (\Throwable $e) { return 0; }
    };
    $s['depo']   = $q("SELECT COUNT(*) c FROM player.item WHERE owner_id = ? AND window IN ('SAFEBOX','MALL')",[(int)$accountId]);
    $s['market'] = $q("SELECT COUNT(*) c FROM log.itemshop_log WHERE account_id = ?",[(int)$accountId]);
    if ($pidler) {
      $s['pazar'] = $q("SELECT COUNT(*) c FROM player.offline_shop_sales WHERE buyer_id IN ? OR item_owner IN ?",[array_values($pidler),array_values($pidler)]);
    }
    $s['ban'] = $q("SELECT COUNT(*) c FROM player.panel_ban_log WHERE account_id = ?",[(int)$accountId])
              + $q("SELECT COUNT(*) c FROM account.ban_log WHERE account_id = ?",[(int)$accountId]);
    return $s;
  }

  /** Sekme rozetleri icin kayit sayilari (karakter) */
  public function KarakterSayilari($pid,$accountId,$db)
  {
    $s = ['envanter' => 0, 'depo' => 0, 'market' => 0, 'pazar' => 0, 'ticaret' => 0, 'ban' => 0];
    $q = function($sql,$bind) use ($db) {
      try { $r = $db->query($sql,$bind)->getRow(); return $r ? (int)$r->c : 0; } catch (\Throwable $e) { return 0; }
    };
    $s['envanter'] = $q("SELECT COUNT(*) c FROM player.item WHERE owner_id = ? AND window NOT IN ('SAFEBOX','MALL')",[(int)$pid]);
    $s['depo']     = $q("SELECT COUNT(*) c FROM player.item WHERE owner_id = ? AND window IN ('SAFEBOX','MALL')",[(int)$accountId]);
    $s['market']   = $q("SELECT COUNT(*) c FROM log.itemshop_log WHERE player_pid = ?",[(int)$pid]);
    $s['pazar']    = $q("SELECT COUNT(*) c FROM player.offline_shop_sales WHERE buyer_id = ?",[(int)$pid]);
    $s['ticaret']  = $s['pazar']
                   + $q("SELECT COUNT(*) c FROM player.offline_shop_sales WHERE item_owner = ?",[(int)$pid])
                   + $q("SELECT COUNT(*) c FROM player.log_market WHERE pid = ?",[(int)$pid]);
    $s['ban']      = $q("SELECT COUNT(*) c FROM player.panel_ban_log WHERE account_id = ?",[(int)$accountId])
                   + $q("SELECT COUNT(*) c FROM account.ban_log WHERE account_id = ?",[(int)$accountId]);
    return $s;
  }

  /** Karakterin tum esyalari (item + proto kolonlari AYRI adlarla; socket carpismasi yok) */
  public function EnvanterTam($pid,$db)
  {
    $sql = "SELECT i.id,i.window,i.pos,i.count,i.vnum,
              i.socket0,i.socket1,i.socket2,i.socket3,i.socket4,i.socket5,
              i.attrtype0,i.attrvalue0,i.attrtype1,i.attrvalue1,i.attrtype2,i.attrvalue2,i.attrtype3,i.attrvalue3,
              i.attrtype4,i.attrvalue4,i.attrtype5,i.attrvalue5,i.attrtype6,i.attrvalue6,
              p.locale_name,p.type AS p_type,p.subtype AS p_subtype,p.size AS p_size,p.wearflag AS p_wear,
              p.limittype0 AS p_lt0,p.limitvalue0 AS p_lv0,p.limittype1 AS p_lt1,p.limitvalue1 AS p_lv1,
              p.applytype0 AS p_at0,p.applyvalue0 AS p_av0,p.applytype1 AS p_at1,p.applyvalue1 AS p_av1,
              p.applytype2 AS p_at2,p.applyvalue2 AS p_av2,p.applytype3 AS p_at3,p.applyvalue3 AS p_av3,
              p.value0 AS p_v0,p.value1 AS p_v1,p.value2 AS p_v2,p.value3 AS p_v3,p.value4 AS p_v4,p.value5 AS p_v5
            FROM player.item i
            LEFT JOIN player.item_proto p ON p.vnum = i.vnum
            WHERE i.owner_id = ? AND i.window NOT IN ('SAFEBOX','MALL')
            ORDER BY i.window, i.pos";
    return $db->query($sql,[(int)$pid])->getResult();
  }

  /** Hesap deposu (SAFEBOX/MALL) - EnvanterTam ile ayni alan adlari */
  public function DepoTam($accountId,$db)
  {
    $sql = "SELECT i.id,i.window,i.pos,i.count,i.vnum,
              i.socket0,i.socket1,i.socket2,i.socket3,i.socket4,i.socket5,
              i.attrtype0,i.attrvalue0,i.attrtype1,i.attrvalue1,i.attrtype2,i.attrvalue2,i.attrtype3,i.attrvalue3,
              i.attrtype4,i.attrvalue4,i.attrtype5,i.attrvalue5,i.attrtype6,i.attrvalue6,
              p.locale_name,p.type AS p_type,p.subtype AS p_subtype,p.size AS p_size,p.wearflag AS p_wear,
              p.limittype0 AS p_lt0,p.limitvalue0 AS p_lv0,p.limittype1 AS p_lt1,p.limitvalue1 AS p_lv1,
              p.applytype0 AS p_at0,p.applyvalue0 AS p_av0,p.applytype1 AS p_at1,p.applyvalue1 AS p_av1,
              p.applytype2 AS p_at2,p.applyvalue2 AS p_av2,p.applytype3 AS p_at3,p.applyvalue3 AS p_av3,
              p.value0 AS p_v0,p.value1 AS p_v1,p.value2 AS p_v2,p.value3 AS p_v3,p.value4 AS p_v4,p.value5 AS p_v5
            FROM player.item i
            LEFT JOIN player.item_proto p ON p.vnum = i.vnum
            WHERE i.owner_id = ? AND i.window IN ('SAFEBOX','MALL')
            ORDER BY i.window, i.pos";
    return $db->query($sql,[(int)$accountId])->getResult();
  }

  /** vnum => ikon dosyasi (panel veritabani), tek sorgu */
  public function IkonlarToplu(array $vnums)
  {
    $vnums = array_values(array_unique(array_map('intval',$vnums)));
    if (!$vnums) { return []; }
    $db  = \Config\Database::connect();
    $map = [];
    foreach ($db->table($this->iconTable)->whereIn('vnum',$vnums)->get()->getResult() as $r) {
      $map[(int)$r->vnum] = $r->icon;
    }
    return $map;
  }

  /** vnum => locale_name (ham latin5) */
  public function EsyaAdlari(array $vnums,$db)
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval',$vnums))));
    if (!$vnums) { return []; }
    $map = [];
    foreach ($db->query("SELECT vnum, locale_name FROM player.item_proto WHERE vnum IN ?",[$vnums])->getResult() as $r) {
      $map[(int)$r->vnum] = $r->locale_name;
    }
    return $map;
  }

  /**
   * Isinlama hedefleri: once panel_teleport_ring_dest (aktif), bos ise
   * Isinlanma Yuzugu koy noktalari (yalnizca map_index'i kesin bilinen 6 koy)
   */
  public function IsinlanmaHedefleri($db)
  {
    try {
      $rows = $db->query("SELECT id,title,map_index,x,y FROM player.panel_teleport_ring_dest WHERE aktif=1 ORDER BY sort_order,id")->getResult();
      if ($rows) { return $rows; }
      $koy = ['metin2_map_a1' => 1, 'metin2_map_a3' => 3, 'metin2_map_b1' => 21, 'metin2_map_b3' => 23, 'metin2_map_c1' => 41, 'metin2_map_c3' => 43];
      $out = [];
      foreach ($db->query("SELECT id,title,map_name,x1,y1 FROM player.panel_teleport_ring_map ORDER BY id")->getResult() as $r) {
        if (isset($koy[$r->map_name])) {
          $out[] = (object)['id' => (int)$r->id, 'title' => $r->title, 'map_index' => $koy[$r->map_name], 'x' => (int)$r->x1, 'y' => (int)$r->y1];
        }
      }
      return $out;
    } catch (\Throwable $e) {
      return [];
    }
  }
  /** Ticaret & pazar gecmisi: pazar alim/satim, nesne market, market logu birlesik */
  public function TicaretGecmisi($pidler,$arama,$start,$length,$db)
  {
    $pidler = array_values(array_filter(array_map('intval',(array)$pidler)));
    if (!$pidler) { return ['toplam' => 0, 'rows' => []]; }
    $pid = implode(',',$pidler);
    $union = "
      SELECT FROM_UNIXTIME(s.datetime) AS tarih, 'Pazardan Alım' AS tur, s.item_vnum AS vnum, s.item_count AS adet,
             s.item_price AS fiyat, CAST(IFNULL((SELECT name FROM player.player WHERE id=s.item_owner),'-') AS BINARY) AS karsi
        FROM player.offline_shop_sales s WHERE s.buyer_id IN ({$pid})
      UNION ALL
      SELECT FROM_UNIXTIME(s.datetime), 'Pazarda Satış', s.item_vnum, s.item_count, s.item_price, CAST(s.buyer_name AS BINARY)
        FROM player.offline_shop_sales s WHERE s.item_owner IN ({$pid})
      UNION ALL
      SELECT l.buy_date, 'Nesne Market', l.item_vnum, 1, l.item_price, CAST('' AS BINARY)
        FROM log.itemshop_log l WHERE l.player_pid IN ({$pid})
      UNION ALL
      SELECT m.tarih, 'Market', m.item_kod, m.count, m.price, CAST(m.alan AS BINARY)
        FROM player.log_market m WHERE m.pid IN ({$pid})";
    $where = ''; $bind = [];
    if ($arama!=='') {
      $where  = "WHERE (CAST(u.vnum AS CHAR) LIKE ? OR p.locale_name LIKE ?)";
      $bind[] = '%'.$arama.'%';
      $bind[] = '%'.$arama.'%';
    }
    $base = "FROM ({$union}) u LEFT JOIN player.item_proto p ON p.vnum = u.vnum {$where}";
    $toplam = (int)$db->query("SELECT COUNT(*) c {$base}",$bind)->getRow()->c;
    $rows   = $db->query("SELECT u.tarih,u.tur,u.vnum,u.adet,u.fiyat,u.karsi,p.locale_name {$base} ORDER BY u.tarih DESC LIMIT ".(int)$length." OFFSET ".(int)$start,$bind)->getResult();
    return ['toplam' => $toplam, 'rows' => $rows];
  }

  /** Hesap genelinde nesne market gecmisi icin esya adli satirlar zaten AjaxNesneMarket ile gelir */
}
