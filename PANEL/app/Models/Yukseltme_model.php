<?php
namespace App\Models;

/**
 * Yukseltme (refine) veri katmani.
 * Gercek baglanti: item_proto.refine_set = refine_proto.id ; item_proto.refined_vnum = bir sonraki (+N+1) esya.
 * refine_proto.src_vnum / result_vnum bu yapida kullanilmaz (hep 0).
 * Tum sorgular 'metin2' baglantisinda (player veritabani, latin5) calisir.
 */
class Yukseltme_model
{
  protected $refineTable = 'player.refine_proto';
  protected $itemTable   = 'player.item_proto';

  public static function toDb(string $s): string   { return mb_convert_encoding($s, 'ISO-8859-9', 'UTF-8'); }
  public static function fromDb($s): string        { return mb_convert_encoding(rtrim((string) $s), 'UTF-8', 'ISO-8859-9'); }

  /** Eski API uyumlulugu */
  public function Kontrol($id, $db)
  {
    return $db->table($this->refineTable)->where('id', (int) $id)->get()->getRow();
  }

  /** "ad / vnum" aramasi icin item_proto WHERE kosulu (tablo takma adi $a) */
  public function ItemKosul($db, string $q, string $a = ''): string
  {
    $p = $a !== '' ? $a . '.' : '';
    $q = trim($q);
    $like = $db->escape('%' . addcslashes(self::toDb($q), '%_\\') . '%');
    $cond = "CONVERT({$p}locale_name USING latin5) COLLATE latin5_turkish_ci LIKE " . $like;
    if (ctype_digit($q)) {
      $cond = "{$p}vnum = " . (int) $q . " OR " . $cond;
    }
    return '(' . $cond . ')';
  }

  /** Ad/vnum ile bulunan eslesen refine_set id'leri */
  public function SetlerEsyaIle($db, string $q, int $limit = 5000): array
  {
    $rows = $db->query('SELECT DISTINCT refine_set FROM ' . $this->itemTable . ' WHERE refine_set > 0 AND ' . $this->ItemKosul($db, $q) . ' LIMIT ' . (int) $limit)->getResult();
    return array_map(function ($r) { return (int) $r->refine_set; }, $rows);
  }

  /** Ad/vnum ile eslesen esya vnum'lari (malzeme aramasi) */
  public function VnumlarAdIle($db, string $q, int $limit = 400): array
  {
    $rows = $db->query('SELECT vnum FROM ' . $this->itemTable . ' WHERE ' . $this->ItemKosul($db, $q) . ' LIMIT ' . (int) $limit)->getResult();
    $out = array_map(function ($r) { return (int) $r->vnum; }, $rows);
    if (ctype_digit(trim($q)) && !in_array((int) $q, $out, true)) { $out[] = (int) $q; }
    return $out;
  }

  /** Liste: filtreler -> [toplam, satirlar] */
  public function Liste($db, array $f, string $sort, string $dir, int $start, int $len): array
  {
    $w = [];
    if ($f['idMin'] !== '') { $w[] = 'r.id >= ' . (int) $f['idMin']; }
    if ($f['idMax'] !== '') { $w[] = 'r.id <= ' . (int) $f['idMax']; }
    if ($f['probMin'] !== '') { $w[] = 'r.prob >= ' . (int) $f['probMin']; }
    if ($f['probMax'] !== '') { $w[] = 'r.prob <= ' . (int) $f['probMax']; }
    if ($f['q'] !== '') {
      $ids = $this->SetlerEsyaIle($db, $f['q']);
      $w[] = $ids ? 'r.id IN (' . implode(',', $ids) . ')' : '1=0';
    }
    if ($f['mat'] !== '') {
      $v = $this->VnumlarAdIle($db, $f['mat']);
      if ($v) {
        $in = implode(',', $v);
        $w[] = '(r.vnum0 IN (' . $in . ') OR r.vnum1 IN (' . $in . ') OR r.vnum2 IN (' . $in . ') OR r.vnum3 IN (' . $in . ') OR r.vnum4 IN (' . $in . '))';
      } else { $w[] = '1=0'; }
    }
    if ($f['kul'] === 'yok') { $w[] = 'NOT EXISTS (SELECT 1 FROM ' . $this->itemTable . ' i WHERE i.refine_set = r.id)'; }
    if ($f['kul'] === 'var') { $w[] = 'EXISTS (SELECT 1 FROM ' . $this->itemTable . ' i WHERE i.refine_set = r.id)'; }
    $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
    $cols = ['id' => 'r.id', 'cost' => 'r.cost', 'prob' => 'r.prob'];
    $order = ($cols[$sort] ?? 'r.id') . ($dir === 'desc' ? ' DESC' : ' ASC') . ', r.id ASC';
    $total = (int) $db->query('SELECT COUNT(*) c FROM ' . $this->refineTable . ' r' . $where)->getRow()->c;
    $rows = $db->query('SELECT r.* FROM ' . $this->refineTable . ' r' . $where . ' ORDER BY ' . $order . ' LIMIT ' . (int) $start . ',' . (int) $len)->getResult();
    return [$total, $rows];
  }

  /** Yetim: item_proto'da kullanilan ama refine_proto'da olmayan set sayisi */
  public function YetimSayisi($db): int
  {
    return (int) $db->query('SELECT COUNT(DISTINCT i.refine_set) c FROM ' . $this->itemTable . ' i LEFT JOIN ' . $this->refineTable . ' r ON r.id = i.refine_set WHERE i.refine_set > 0 AND r.id IS NULL')->getRow()->c;
  }

  /** Verilen set id'leri icin kullanan esyalar: set => [ [vnum,ad,refined_vnum], ... ] */
  public function Kullananlar($db, array $setIds, int $perSet = 0): array
  {
    $setIds = array_values(array_unique(array_filter(array_map('intval', $setIds))));
    if (!$setIds) { return []; }
    $rows = $db->query('SELECT vnum, locale_name, refine_set, refined_vnum FROM ' . $this->itemTable . ' WHERE refine_set IN (' . implode(',', $setIds) . ') ORDER BY vnum ASC')->getResult();
    $out = [];
    foreach ($rows as $r) {
      $s = (int) $r->refine_set;
      $out[$s][] = ['vnum' => (int) $r->vnum, 'ad' => self::fromDb($r->locale_name), 'to' => (int) $r->refined_vnum];
    }
    return $out;
  }

  /** vnum -> [ad, ikon] toplu */
  public function EsyaBilgi($db, array $vnums): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums), function ($x) { return $x > 0; })));
    if (!$vnums) { return []; }
    $icons = \App\Libraries\EsyaPro::iconMap($vnums);
    $out = [];
    foreach ($db->query('SELECT vnum, locale_name FROM ' . $this->itemTable . ' WHERE vnum IN (' . implode(',', $vnums) . ')')->getResult() as $r) {
      $out[(int) $r->vnum] = ['vnum' => (int) $r->vnum, 'ad' => self::fromDb($r->locale_name), 'ikon' => $icons[(int) $r->vnum] ?? '', 'var' => true];
    }
    foreach ($vnums as $v) {
      if (!isset($out[$v])) { $out[$v] = ['vnum' => $v, 'ad' => '', 'ikon' => $icons[$v] ?? '', 'var' => false]; }
    }
    return $out;
  }

  public function EsyaAra($db, string $q): array
  {
    $w = trim($q) !== '' ? ' WHERE ' . $this->ItemKosul($db, $q) : '';
    $rows = $db->query('SELECT vnum, locale_name FROM ' . $this->itemTable . $w . ' ORDER BY vnum ASC LIMIT 30')->getResult();
    $icons = \App\Libraries\EsyaPro::iconMap(array_map(function ($r) { return (int) $r->vnum; }, $rows));
    $out = [];
    foreach ($rows as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => self::fromDb($r->locale_name), 'ikon' => $icons[(int) $r->vnum] ?? ''];
    }
    return $out;
  }

  public function VarOlanVnumlar($db, array $vnums): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums))));
    if (!$vnums) { return []; }
    $rows = $db->query('SELECT vnum FROM ' . $this->itemTable . ' WHERE vnum IN (' . implode(',', $vnums) . ')')->getResult();
    return array_map(function ($r) { return (int) $r->vnum; }, $rows);
  }

  public function KullananSayisi($db, int $id): int
  {
    return (int) $db->query('SELECT COUNT(*) c FROM ' . $this->itemTable . ' WHERE refine_set = ' . (int) $id)->getRow()->c;
  }

  public function SonrakiId($db): int
  {
    // cekirdek: koy demircisi yalniz refine_set < 500 kabul eder, once o aralikta bos ID verilir
    $k = (int) $db->query('SELECT COALESCE(MAX(id),0)+1 n FROM ' . $this->refineTable . ' WHERE id < 500')->getRow()->n;
    if ($k < 500) { return $k; }
    return (int) $db->query('SELECT COALESCE(MAX(id),0)+1 n FROM ' . $this->refineTable)->getRow()->n;
  }

  public function Ekle($data, $db)
  {
    return $db->table($this->refineTable)->insert($data);
  }

  public function Guncelle($data, $where, $db)
  {
    return $db->table($this->refineTable)->where('id', (int) $where)->update($data);
  }

  public function Sil($where, $db)
  {
    return $db->table($this->refineTable)->where('id', (int) $where)->delete();
  }

  /** Toplu islem icin hedef satirlar: aralik / esya adi / secili idler */
  public function HedefSatirlar($db, array $f): array
  {
    $w = [];
    if (($f['kapsam'] ?? '') === 'aralik') {
      if ($f['idMin'] !== '') { $w[] = 'id >= ' . (int) $f['idMin']; }
      if ($f['idMax'] !== '') { $w[] = 'id <= ' . (int) $f['idMax']; }
      if (!$w) { return []; }
    } elseif (($f['kapsam'] ?? '') === 'esya') {
      $ids = $this->SetlerEsyaIle($db, (string) $f['q']);
      if (!$ids) { return []; }
      $w[] = 'id IN (' . implode(',', $ids) . ')';
    } elseif (($f['kapsam'] ?? '') === 'secili') {
      $ids = array_values(array_unique(array_filter(array_map('intval', (array) $f['ids']))));
      if (!$ids) { return []; }
      $w[] = 'id IN (' . implode(',', $ids) . ')';
    } else {
      return [];
    }
    return $db->query('SELECT id, cost, prob FROM ' . $this->refineTable . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY id LIMIT 5001')->getResult();
  }

  /** refine_proto tablosunun tablo yedegi (player.refine_proto_bak_YYYYmmddHHiiss) */
  public function TabloYedegi($db): string
  {
    $name = 'refine_proto_bak_' . date('YmdHis');
    $db->query('CREATE TABLE player.`' . $name . '` ENGINE=MyISAM AS SELECT * FROM ' . $this->refineTable);
    // en yeni 15 yedegi tut
    $olds = $db->query("SELECT table_name n FROM information_schema.tables WHERE table_schema='player' AND table_name LIKE 'refine\\_proto\\_bak\\_%' ORDER BY table_name DESC")->getResult();
    foreach (array_slice($olds, 15) as $o) {
      if (preg_match('/\Arefine_proto_bak_\d{14}\z/', $o->n)) { $db->query('DROP TABLE player.`' . $o->n . '`'); }
    }
    return $name;
  }
}
