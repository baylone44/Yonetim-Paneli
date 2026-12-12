<?php
namespace App\Models;
class Cark_model
{
  protected $faterouletteTable = 'player.fateroulette';
  protected $itemProtoTable = 'player.item_proto';

  public function EnsureSchema($db)
  {
    try {
      $db->query("CREATE TABLE IF NOT EXISTS player.fateroulette (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        vnum INT UNSIGNED NOT NULL,
        count INT UNSIGNED NOT NULL DEFAULT 1,
        type INT NOT NULL DEFAULT 0,
        pct INT NOT NULL DEFAULT 10,
        KEY idx_type (type)
      ) ENGINE=MyISAM DEFAULT CHARSET=latin5");
    } catch (\Throwable $e) {}
    foreach (['type'=>'INT NOT NULL DEFAULT 0','pct'=>'INT NOT NULL DEFAULT 10'] as $col=>$def) {
      try {
        $c = $db->query("SHOW COLUMNS FROM player.fateroulette LIKE '".$col."'")->getResult();
        if (!$c) $db->query("ALTER TABLE player.fateroulette ADD COLUMN ".$col." ".$def);
      } catch (\Throwable $e) {}
    }
    try {
      $c = $db->query("SHOW COLUMNS FROM player.fateroulette LIKE 'id'")->getResult();
      if (!$c) $db->query("ALTER TABLE player.fateroulette ADD COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    } catch (\Throwable $e) {}
  }

  public function AjaxAra($search,$start,$length,$orderColumn,$orderType,$db,$type=null)
  {
    $this->EnsureSchema($db);
    $b = $db->table($this->faterouletteTable)
      ->select($this->itemProtoTable.'.locale_name')
      ->select($this->faterouletteTable.'.id,'.$this->faterouletteTable.'.vnum,'.$this->faterouletteTable.'.count,'.$this->faterouletteTable.'.type,'.$this->faterouletteTable.'.pct')
      ->join($this->itemProtoTable,$this->itemProtoTable.".vnum=".$this->faterouletteTable.'.vnum','left')
      ->groupStart()
      ->orLike($this->itemProtoTable.".locale_name",mb_convert_encoding(addslashes(addcslashes($search,'%')), 'ISO-8859-9' ,"UTF-8"))
      ->orLike($this->faterouletteTable.".vnum",$search)
      ->groupEnd();
    if ($type !== null && $type !== '') $b->where($this->faterouletteTable.'.type', (int)$type);
    return $b->orderBy($orderColumn,$orderType)->limit($length,$start)->get()->getResult();
  }

  public function Ajax($start,$length,$orderColumn,$orderType,$db,$type=null)
  {
    $this->EnsureSchema($db);
    $b = $db->table($this->faterouletteTable)
      ->select($this->itemProtoTable.'.locale_name')
      ->select($this->faterouletteTable.'.id,'.$this->faterouletteTable.'.vnum,'.$this->faterouletteTable.'.count,'.$this->faterouletteTable.'.type,'.$this->faterouletteTable.'.pct')
      ->join($this->itemProtoTable,$this->itemProtoTable.".vnum=".$this->faterouletteTable.'.vnum','left');
    if ($type !== null && $type !== '') $b->where($this->faterouletteTable.'.type', (int)$type);
    return $b->orderBy($orderColumn,$orderType)->limit($length,$start)->get()->getResult();
  }

  public function CountByType($db,$type=null)
  {
    $this->EnsureSchema($db);
    $b = $db->table($this->faterouletteTable);
    if ($type !== null && $type !== '') $b->where('type', (int)$type);
    return (int)$b->countAllResults();
  }

  public function ItemProtoKontrol($vnum,$db)
  {
    return $db->table($this->itemProtoTable)->where('vnum',$vnum)->get()->getRow();
  }

  public function GetById($id,$db)
  {
    return $db->table($this->faterouletteTable)
      ->select($this->itemProtoTable.'.locale_name')
      ->select($this->faterouletteTable.'.*')
      ->join($this->itemProtoTable,$this->itemProtoTable.".vnum=".$this->faterouletteTable.'.vnum','left')
      ->where($this->faterouletteTable.'.id', (int)$id)
      ->get()->getRow();
  }

  public function Ekle($data,$db)
  {
    $this->EnsureSchema($db);
    return $db->table($this->faterouletteTable)->insert($data);
  }

  public function Guncelle($data,$id,$db)
  {
    return $db->table($this->faterouletteTable)->where('id', (int)$id)->update($data);
  }

  public function Sil($id,$db)
  {
    return $db->table($this->faterouletteTable)->where('id', (int)$id)->delete();
  }

  public function AllForExport($db)
  {
    $this->EnsureSchema($db);
    return $db->table($this->faterouletteTable)->select('type, vnum, count, pct')->orderBy('type','ASC')->orderBy('id','ASC')->get()->getResult();
  }

  public function BuildWhellTxt($db)
  {
    $rows = $this->AllForExport($db);
    $groups = [];
    foreach ($rows as $r) {
      $t = (int)$r->type;
      $groups[$t][] = [(int)$r->vnum, (int)$r->count, max(1, (int)$r->pct)];
    }
    ksort($groups);
    $lines = ["// exported from player.fateroulette", "// /reload w", ""];
    foreach ($groups as $t => $items) {
      $lines[] = "Group Wheel".$t;
      $lines[] = "{";
      $lines[] = "\ttype\t".$t;
      $i = 1;
      foreach ($items as $it) {
        $lines[] = "\t".$i."\t".$it[0]."\t".$it[1]."\t".$it[2];
        $i++;
      }
      $lines[] = "}";
      $lines[] = "";
    }
    return implode("\n", $lines)."\n";
  }
}
