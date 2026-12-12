<?php

namespace App\Controllers;
use App\Controllers\BaseController;
use App\Libraries\ControlApi;
use App\Libraries\MobPro;
use App\Libraries\EsyaPro;

class Canavar extends BaseController
{
  public $viewFolder    = "";
  public $canavarModel  = "";

  public function __construct()
  {
    $this->viewFolder   = "Canavar";
    $this->canavarModel = model('Canavar_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  // ====================================================================================
  //  CANAVAR YONETIM MERKEZI (v2): liste, duzenle, kopyala, toplu dengeleme ve
  //  sunucuya gonder (mob_proto.txt + mob_names.txt yedekli yazim, RELOAD p).
  //  TXT_STARTUP=1: oyun txt'den okur, bu yuzden her degisiklik txt'ye de islenir.
  // ====================================================================================

  protected function mpJson($data, int $code = 200)
  {
    return $this->response->setStatusCode($code)->setJSON($data, true);
  }

  protected function mpErr(string $msg, int $code = 200)
  {
    return $this->mpJson(['ok' => false, 'error' => $msg], $code);
  }

  protected function mpCanView(): bool { return IsAllowedViewModule('canavarGorebilsin'); }
  protected function mpCanEdit(): bool { return IsAllowedViewModule('canavarDuzenleyebilsin'); }

  protected function mpDb()
  {
    return \Config\Database::connect('metin2');
  }

  /** WHERE (kategori, ad/vnum, seviye, rank, bekleyen) */
  protected function mpWhere($db, array $src): string
  {
    $w = [];
    $q = trim((string) ($src['q'] ?? ''));
    if ($q !== '') {
      $like = addcslashes(MobPro::toDb($q), '%_\\');
      $likeSql = $db->escape('%' . $like . '%');
      $cond = "CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE " . $likeSql;
      if (ctype_digit($q)) {
        $cond = "vnum = " . (int) $q . " OR vnum LIKE " . $db->escape($q . '%') . " OR " . $cond;
      }
      $w[] = '(' . $cond . ')';
    }
    $cats = MobPro::categories();
    $kat = (string) ($src['kat'] ?? 'tum');
    if (isset($cats[$kat]) && $cats[$kat][1] !== '') {
      $w[] = '(' . $cats[$kat][1] . ')';
    }
    foreach (['rank', 'type'] as $k) {
      $v = (string) ($src[$k] ?? '');
      if ($v !== '' && ctype_digit($v)) {
        $w[] = $k . '=' . (int) $v;
      }
    }
    $lvmin = (string) ($src['lvmin'] ?? '');
    $lvmax = (string) ($src['lvmax'] ?? '');
    if ($lvmin !== '' && ctype_digit($lvmin)) { $w[] = 'level >= ' . (int) $lvmin; }
    if ($lvmax !== '' && ctype_digit($lvmax)) { $w[] = 'level <= ' . (int) $lvmax; }
    if (!empty($src['bekleyen'])) {
      MobPro::ensureDirty($db);
      $w[] = 'vnum IN (SELECT vnum FROM panel_mob_dirty)';
    }
    return $w ? ' WHERE ' . implode(' AND ', $w) : '';
  }

  public function Index()
  {
    if (!$this->mpCanView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $viewData['mobMaps'] = MobPro::jsMaps();
    return view("{$this->viewFolder}/Index",$viewData);
  }

  /** item vnum -> ['ad'=>, 'ikon'=>] toplu */
  protected function mpItems($db, array $vnums): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums), function ($x) { return $x > 0; })));
    if (!$vnums) { return []; }
    $icons = EsyaPro::iconMap($vnums);
    $out = [];
    foreach ($db->query('SELECT vnum, locale_name FROM item_proto WHERE vnum IN (' . implode(',', $vnums) . ')')->getResult() as $r) {
      $out[(int) $r->vnum] = ['vnum' => (int) $r->vnum, 'ad' => MobPro::fromDb($r->locale_name), 'ikon' => $icons[(int) $r->vnum] ?? '', 'var' => true];
    }
    foreach ($vnums as $v) {
      if (!isset($out[$v])) { $out[$v] = ['vnum' => $v, 'ad' => '', 'ikon' => $icons[$v] ?? '', 'var' => false]; }
    }
    return $out;
  }

  /** Liste (sunucu tarafli sayfalama) */
  public function Liste()
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db  = $this->mpDb();
    $req = $this->request->getPost();
    $where = $this->mpWhere($db, $req);

    $sorts = ['vnum' => 'vnum', 'ad' => 'locale_name', 'seviye' => 'level', 'hp' => 'max_hp', 'exp' => 'exp', 'yang' => 'gold_max', 'rank' => 'rank', 'tur' => 'type'];
    $sort  = $sorts[$req['sort'] ?? 'vnum'] ?? 'vnum';
    $dir   = (($req['dir'] ?? 'asc') === 'desc') ? 'DESC' : 'ASC';
    $start = max(0, (int) ($req['start'] ?? 0));
    $len   = min(200, max(5, (int) ($req['length'] ?? 25)));

    $total = (int) $db->query('SELECT COUNT(*) c FROM mob_proto' . $where)->getRow()->c;
    $rows = $db->query('SELECT vnum, locale_name, rank, type, level, max_hp, gold_min, gold_max, exp, drop_item FROM mob_proto' . $where
      . " ORDER BY {$sort} {$dir}, vnum ASC LIMIT {$len} OFFSET {$start}")->getResult();

    $vn = []; $drops = [];
    foreach ($rows as $r) { $vn[] = (int) $r->vnum; $drops[] = (int) $r->drop_item; }
    $items = $this->mpItems($db, $drops);
    MobPro::ensureDirty($db);
    $dirty = [];
    if ($vn) {
      foreach ($db->query('SELECT vnum FROM panel_mob_dirty WHERE vnum IN (' . implode(',', $vn) . ')')->getResult() as $x) { $dirty[(int) $x->vnum] = true; }
    }
    // txt'de olmayan (yalniz veritabaninda duran) satirlar
    $inTxt = null;
    if ($vn) {
      $api = (new ControlApi())->Get('/mob_rows?vnums=' . implode(',', $vn), 4);
      if (!empty($api['ok'])) { $inTxt = $api['rows'] ?? []; }
    }
    $data = [];
    foreach ($rows as $r) {
      $v = (int) $r->vnum; $di = (int) $r->drop_item;
      $data[] = [
        'vnum' => $v, 'ad' => MobPro::fromDb($r->locale_name),
        'rank' => (int) $r->rank, 'tur' => (int) $r->type, 'lv' => (int) $r->level, 'hp' => (int) $r->max_hp,
        'gmin' => (int) $r->gold_min, 'gmax' => (int) $r->gold_max, 'exp' => (int) $r->exp,
        'drop' => $di > 0 ? ($items[$di] ?? ['vnum' => $di, 'ad' => '', 'ikon' => '', 'var' => false]) : null,
        'bekliyor' => isset($dirty[$v]),
        'txtYok' => ($inTxt !== null && !isset($inTxt[(string) $v]) && !isset($inTxt[$v])),
      ];
    }
    return $this->mpJson(['ok' => true, 'toplam' => $total, 'veri' => $data, 'bekleyen' => MobPro::dirtyCount($db)]);
  }

  protected function mpRow($db, int $vnum)
  {
    return $db->query('SELECT * FROM mob_proto WHERE vnum=' . $vnum . ' LIMIT 1')->getRow();
  }

  public function Detay($id = 0)
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $vnum = (int) $id;
    $r = $this->mpRow($db, $vnum);
    if (!$r) { return $this->mpErr(lang('Canavar.cikti.canavarYok')); }
    $out = [];
    foreach (array_merge(['vnum', 'rank', 'type', 'battle_type'], MobPro::numFields(), MobPro::extraFields(), ['dam_multiply']) as $k) {
      $out[$k] = isset($r->$k) ? $r->$k + 0 : 0;
    }
    $out['locale_name']   = MobPro::fromDb($r->locale_name);
    $out['size']          = (string) $r->size;
    $out['folder']        = (string) $r->folder;
    $out['ai_flag']       = ($r->ai_flag === null || $r->ai_flag === '') ? [] : explode(',', $r->ai_flag);
    $out['setRaceFlag']   = $r->setRaceFlag === '' ? [] : explode(',', $r->setRaceFlag);
    $out['setImmuneFlag'] = $r->setImmuneFlag === '' ? [] : explode(',', $r->setImmuneFlag);
    $di = (int) $r->drop_item;
    $it = $di > 0 ? $this->mpItems($db, [$di]) : [];
    $out['drop_item_info'] = $di > 0 ? ($it[$di] ?? null) : null;
    MobPro::ensureDirty($db);
    $out['bekliyor'] = (bool) $db->query('SELECT 1 FROM panel_mob_dirty WHERE vnum=' . $vnum)->getRow();
    $api = (new ControlApi())->Get('/mob_rows?vnums=' . $vnum, 4);
    $out['txtYok'] = !empty($api['ok']) ? !isset($api['rows'][(string) $vnum]) : null;
    return $this->mpJson(['ok' => true, 'mob' => $out]);
  }

  /** Canavar arama (kopyalama kaynagi secici): vnum/ad */
  public function CanavarAra()
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $q = trim((string) $this->request->getGet('q'));
    $w = $this->mpWhere($db, ['q' => $q]);
    $rows = $db->query('SELECT vnum, locale_name, level FROM mob_proto' . $w . ' ORDER BY vnum ASC LIMIT 30')->getResult();
    $out = [];
    foreach ($rows as $r) { $out[] = ['vnum' => (int) $r->vnum, 'ad' => MobPro::fromDb($r->locale_name) . ' (Lv ' . (int) $r->level . ')', 'ikon' => '']; }
    return $this->mpJson(['ok' => true, 'veri' => $out]);
  }

  /** Canavarin dogdugu haritalar (regen/boss/stone/npc + group taramasi) */
  public function Spawns($id = 0)
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $vnum = (int) $id;
    if ($vnum <= 0) { return $this->mpErr('Geçersiz vnum.'); }
    $api = (new ControlApi())->Get('/mob_spawns?vnum=' . $vnum, 25);
    if (empty($api['ok'])) { return $this->mpErr($api['error'] ?? 'Harita taraması yapılamadı.'); }
    return $this->mpJson(['ok' => true, 'spawns' => $api['spawns'] ?? [], 'groups' => $api['groups'] ?? [], 'sets' => $api['sets'] ?? []]);
  }

  /** Esya arama (drop item secici): vnum/ad, ikonlu */
  public function EsyaAra()
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $q = trim((string) $this->request->getGet('q'));
    $w = '';
    if ($q !== '') {
      $like = $db->escape('%' . addcslashes(MobPro::toDb($q), '%_\\') . '%');
      $cond = "CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE " . $like;
      if (ctype_digit($q)) { $cond = "vnum = " . (int) $q . " OR vnum LIKE " . $db->escape($q . '%') . " OR " . $cond; }
      $w = ' WHERE ' . $cond;
    }
    $rows = $db->query('SELECT vnum, locale_name FROM item_proto' . $w . ' ORDER BY vnum ASC LIMIT 30')->getResult();
    $icons = EsyaPro::iconMap(array_map(function ($r) { return (int) $r->vnum; }, $rows));
    $out = [];
    foreach ($rows as $r) {
      $out[] = ['vnum' => (int) $r->vnum, 'ad' => MobPro::fromDb($r->locale_name), 'ikon' => $icons[(int) $r->vnum] ?? ''];
    }
    return $this->mpJson(['ok' => true, 'veri' => $out]);
  }

  // ------------------------------------------------------------------ dogrulama / kayit

  protected function mpLimits(): array
  {
    return [
      'level' => [0, 255], 'gold_min' => [0, 2147483647], 'gold_max' => [0, 2147483647], 'exp' => [0, 4294967295],
      'drop_item' => [0, 4294967295], 'max_hp' => [0, 2147483647], 'damage_min' => [0, 65535], 'damage_max' => [0, 65535],
      'st' => [0, 65535], 'dx' => [0, 65535], 'ht' => [0, 65535], 'iq' => [0, 65535], 'regen_cycle' => [0, 255], 'regen_percent' => [0, 255],
      'def' => [0, 65535], 'attack_speed' => [0, 32767], 'move_speed' => [0, 32767], 'attack_range' => [0, 65535],
      'enchant_curse' => [0, 255], 'enchant_slow' => [0, 255], 'enchant_poison' => [0, 255], 'enchant_stun' => [0, 255],
      'enchant_critical' => [0, 255], 'enchant_penetrate' => [0, 255],
    ];
  }

  /** POST alanlarini dogrulayip DB degerleri dizisi dondurur: [alan => deger] veya hata metni */
  protected function mpValidate(array $in, bool $needName = true)
  {
    $out = [];
    if (array_key_exists('locale_name', $in) || $needName) {
      $name = trim((string) ($in['locale_name'] ?? ''));
      $e = MobPro::nameError($name);
      if ($e) { return $e; }
      $out['locale_name'] = $name;
    }
    foreach (['rank' => count(MobPro::ranks()), 'type' => count(MobPro::types()), 'battle_type' => count(MobPro::battleTypes())] as $k => $n) {
      if (!array_key_exists($k, $in)) { continue; }
      $v = (string) $in[$k];
      if (!preg_match('/^\d+$/', $v) || (int) $v >= $n) { return "$k geçersiz."; }
      $out[$k] = (int) $v;
    }
    if (isset($in['size']) && (string) $in['size'] !== '') {
      if (!isset(MobPro::sizes()[(string) $in['size']])) { return 'Boyut geçersiz.'; }
      $out['size'] = (string) $in['size'];
    }
    $lim = $this->mpLimits();
    foreach (MobPro::numFields() as $k) {
      if (!array_key_exists($k, $in)) { continue; }
      $v = trim((string) $in[$k]);
      if ($v === '') { $v = '0'; }
      if (!preg_match('/^-?\d+$/', $v)) { return "$k sayısal olmalı."; }
      $n = (int) $v;
      [$lo, $hi] = $lim[$k] ?? (strpos($k, 'resist_') === 0 ? [-128, 127] : [0, 4294967295]);
      if ($n < $lo || $n > $hi) { return "$k $lo ile $hi arasında olmalı."; }
      $out[$k] = $n;
    }
    if (isset($out['gold_min'], $out['gold_max']) && $out['gold_min'] > $out['gold_max']) { return 'Min Yang, Max Yang değerinden büyük olamaz.'; }
    if (isset($out['damage_min'], $out['damage_max']) && $out['damage_min'] > $out['damage_max']) { return 'Min hasar, Max hasardan büyük olamaz.'; }
    foreach (['ai_flag' => array_keys(MobPro::aiFlags()), 'setRaceFlag' => array_keys(MobPro::raceFlags()), 'setImmuneFlag' => array_keys(MobPro::immuneFlags())] as $k => $allowed) {
      if (array_key_exists($k, $in)) { $out[$k] = MobPro::cleanSet($in[$k], $allowed); }
    }
    return $out;
  }

  /** Mevcut satirla farkli alanlar (DB'ye yazilacak + txt'ye gidecek) */
  protected function mpDiff($cur, array $new): array
  {
    $diff = [];
    foreach ($new as $k => $v) {
      if ($k === 'locale_name') {
        if (MobPro::fromDb($cur->locale_name) !== $v) { $diff[$k] = $v; }
        continue;
      }
      $c = $cur->$k ?? null;
      if (in_array($k, ['ai_flag', 'setRaceFlag', 'setImmuneFlag', 'size'], true)) { $c = (string) $c; }
      elseif ($c === null) { $c = 0; }
      if ((string) $c !== (string) $v) { $diff[$k] = $v; }
    }
    return $diff;
  }

  /** Farki DB'ye yazar (latin5 ad ile) */
  protected function mpWriteDb($db, int $vnum, array $diff): bool
  {
    $set = $diff;
    if (isset($set['locale_name'])) { $set['locale_name'] = MobPro::toDb($set['locale_name']); }
    if (isset($set['ai_flag']) && $set['ai_flag'] === '') { $set['ai_flag'] = null; }
    if (!$set) { return true; }
    return (bool) $db->table('mob_proto')->where('vnum', $vnum)->update($set);
  }

  public function Duzenle()
  {
    if (!$this->mpCanEdit()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $vnum = (int) $this->request->getPost('vnum');
    $cur = $this->mpRow($db, $vnum);
    if (!$cur) { return $this->mpErr(lang('Canavar.cikti.canavarYok')); }
    $in = $this->request->getPost();
    foreach (['ai_flag', 'setRaceFlag', 'setImmuneFlag'] as $k) { if (!isset($in[$k])) { $in[$k] = []; } }
    $v = $this->mpValidate($in, true);
    if (is_string($v)) { return $this->mpErr($v); }
    $diff = $this->mpDiff($cur, $v);
    if (!$diff) { return $this->mpJson(['ok' => true, 'msg' => 'Değişiklik yok.', 'bekleyen' => MobPro::dirtyCount($db)]); }
    if (!$this->mpWriteDb($db, $vnum, $diff)) { return $this->mpErr(lang('Genel.bilinmeyenHata')); }
    MobPro::markDirty($db, [$vnum => $diff]);
    LogAdd(lang('Canavar.kayit.canavarDuzenlendi', ['locale_name' => MobPro::fromDb($cur->locale_name), 'vnum' => $vnum]), 'Canavar/Index', session('user_id'));
    return $this->mpJson(['ok' => true, 'msg' => lang('Canavar.cikti.canavarDuzenlendi') . ' Oyuna yansıması için “Sunucuya Gönder”e basın.', 'bekleyen' => MobPro::dirtyCount($db), 'degisen' => array_keys($diff)]);
  }

  // ------------------------------------------------------------------ kopyala

  protected function mpFreeVnum($db, int $from): int
  {
    $from = max(1, $from);
    $rows = $db->query('SELECT vnum FROM mob_proto WHERE vnum >= ' . $from . ' ORDER BY vnum ASC LIMIT 20000')->getResult();
    $expect = $from;
    foreach ($rows as $r) {
      $v = (int) $r->vnum;
      if ($v > $expect) { break; }
      if ($v === $expect) { $expect++; }
    }
    return $expect;
  }

  public function BosVnum()
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $from = (int) $this->request->getGet('from');
    return $this->mpJson(['ok' => true, 'vnum' => $this->mpFreeVnum($this->mpDb(), $from > 0 ? $from : 20000)]);
  }

  public function Kopyala()
  {
    if (!$this->mpCanEdit()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $source = (int) $this->request->getPost('kaynak');
    $newV   = (int) $this->request->getPost('yeni_vnum');
    $name   = trim((string) $this->request->getPost('ad'));
    $e = MobPro::nameError($name);
    if ($e) { return $this->mpErr($e); }
    $src = $this->mpRow($db, $source);
    if (!$src) { return $this->mpErr('Kaynak canavar bulunamadı.'); }
    if ($newV <= 0) { $newV = $this->mpFreeVnum($db, $source + 1); }
    if ($newV <= 0 || $newV > 2147483000) { return $this->mpErr('Geçerli bir vnum bulunamadı.'); }
    if ($this->mpRow($db, $newV)) { return $this->mpErr("$newV vnumu zaten kullanılıyor."); }
    $row = (array) $src;
    $row['vnum'] = $newV;
    $row['locale_name'] = MobPro::toDb($name);
    if (!$db->table('mob_proto')->insert($row)) { return $this->mpErr(lang('Genel.bilinmeyenHata')); }
    MobPro::markDirty($db, [$newV => ['locale_name' => $name, '_copy_from' => $source]], true);
    LogAdd("Canavar kopyalandi: $source -> $newV ($name)", 'Canavar/Index', session('user_id'));
    return $this->mpJson(['ok' => true, 'vnum' => $newV, 'msg' => "$newV vnumlu canavar oluşturuldu. Oyuna yansıması için “Sunucuya Gönder”e basın.", 'bekleyen' => MobPro::dirtyCount($db)]);
  }

  // ------------------------------------------------------------------ toplu dengeleme

  /** Hedef satirlar: secili vnum'lar veya filtre */
  protected function mpBulkRows($db, array $req): array
  {
    $ids = array_values(array_filter(array_map('intval', (array) ($req['ids'] ?? [])), function ($x) { return $x > 0; }));
    $where = $ids ? ' WHERE vnum IN (' . implode(',', array_slice($ids, 0, 5000)) . ')' : $this->mpWhere($db, $req);
    return $db->query('SELECT vnum, locale_name, level, max_hp, damage_min, damage_max, exp, gold_min, gold_max FROM mob_proto' . $where . ' ORDER BY vnum ASC LIMIT 5001')->getResult();
  }

  protected function mpBulkCalc(array $req): array
  {
    $pct = [];
    foreach (['hp', 'hasar', 'exp', 'yang'] as $k) {
      $v = str_replace(',', '.', trim((string) ($req['p_' . $k] ?? '')));
      $pct[$k] = ($v !== '' && is_numeric($v)) ? max(-99.0, min(10000.0, (float) $v)) : null;
    }
    return $pct;
  }

  protected function mpBulkNew($r, array $pct): array
  {
    $ch = [];
    $mul = function ($cur, $p, $min, $max) { return (int) max($min, min($max, round($cur * (1 + $p / 100)))); };
    if ($pct['hp'] !== null)   { $ch['max_hp'] = $mul((int) $r->max_hp, $pct['hp'], 1, 2147483647); }
    if ($pct['hasar'] !== null) {
      $ch['damage_min'] = $mul((int) $r->damage_min, $pct['hasar'], 0, 65535);
      $ch['damage_max'] = $mul((int) $r->damage_max, $pct['hasar'], 0, 65535);
    }
    if ($pct['exp'] !== null)  { $ch['exp'] = $mul((int) $r->exp, $pct['exp'], 0, 4294967295); }
    if ($pct['yang'] !== null) {
      $ch['gold_min'] = $mul((int) $r->gold_min, $pct['yang'], 0, 2147483647);
      $ch['gold_max'] = $mul((int) $r->gold_max, $pct['yang'], 0, 2147483647);
    }
    return $ch;
  }

  public function TopluOnizle()
  {
    if (!$this->mpCanEdit()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $req = $this->request->getPost();
    $pct = $this->mpBulkCalc($req);
    if (!array_filter($pct, function ($x) { return $x !== null; })) { return $this->mpErr('En az bir yüzde değeri girin (HP, Hasar, EXP veya Yang).'); }
    $rows = $this->mpBulkRows($db, $req);
    if (count($rows) > 5000) { return $this->mpErr('En fazla 5000 canavar aynı anda güncellenebilir. Filtreyi daraltın.'); }
    $out = []; $changed = 0;
    foreach ($rows as $r) {
      $new = $this->mpBulkNew($r, $pct);
      $diff = [];
      foreach ($new as $k => $v) { if ((int) $r->$k !== $v) { $diff[$k] = [(int) $r->$k, $v]; } }
      if ($diff) { $changed++; }
      if (count($out) < 60) {
        $out[] = ['vnum' => (int) $r->vnum, 'ad' => MobPro::fromDb($r->locale_name), 'lv' => (int) $r->level, 'fark' => $diff];
      }
    }
    return $this->mpJson(['ok' => true, 'toplam' => count($rows), 'degisen' => $changed, 'ornek' => $out]);
  }

  public function TopluUygula()
  {
    if (!$this->mpCanEdit()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    $req = $this->request->getPost();
    $pct = $this->mpBulkCalc($req);
    if (!array_filter($pct, function ($x) { return $x !== null; })) { return $this->mpErr('En az bir yüzde değeri girin.'); }
    $rows = $this->mpBulkRows($db, $req);
    if (!$rows) { return $this->mpErr('Filtreye uyan canavar yok.'); }
    if (count($rows) > 5000) { return $this->mpErr('En fazla 5000 canavar aynı anda güncellenebilir. Filtreyi daraltın.'); }
    // geri alma icin once yedek tablo
    $bak = 'panel_bak_canavar_toplu_' . date('Ymd_His');
    $ids = array_map(function ($r) { return (int) $r->vnum; }, $rows);
    $db->query("CREATE TABLE `$bak` AS SELECT * FROM mob_proto WHERE vnum IN (" . implode(',', $ids) . ')');
    $changes = []; $n = 0;
    foreach ($rows as $r) {
      $new = $this->mpBulkNew($r, $pct);
      $diff = [];
      foreach ($new as $k => $v) { if ((int) $r->$k !== $v) { $diff[$k] = $v; } }
      if (!$diff) { continue; }
      $db->table('mob_proto')->where('vnum', (int) $r->vnum)->update($diff);
      $changes[(int) $r->vnum] = $diff;
      $n++;
    }
    foreach (array_chunk($changes, 500, true) as $chunk) { MobPro::markDirty($db, $chunk); }
    LogAdd("Canavar toplu dengeleme: $n canavar (yedek tablo: $bak)", 'Canavar/Index', session('user_id'));
    return $this->mpJson(['ok' => true, 'guncellenen' => $n, 'yedek' => $bak, 'bekleyen' => MobPro::dirtyCount($db),
      'msg' => "$n canavar güncellendi. Oyuna yansıması için “Sunucuya Gönder”e basın. (Yedek tablo: $bak)"]);
  }

  // ------------------------------------------------------------------ bekleyenler

  public function Bekleyenler()
  {
    if (!$this->mpCanView()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    MobPro::ensureDirty($db);
    $rows = $db->query('SELECT d.vnum, d.is_new, d.patch, m.locale_name FROM panel_mob_dirty d LEFT JOIN mob_proto m ON m.vnum=d.vnum ORDER BY d.updated_at DESC LIMIT 300')->getResult();
    $out = [];
    foreach ($rows as $r) {
      $p = json_decode($r->patch, true) ?: [];
      unset($p['_copy_from']);
      $out[] = ['vnum' => (int) $r->vnum, 'yeni' => (bool) $r->is_new, 'ad' => MobPro::fromDb($r->locale_name), 'alanlar' => array_keys($p)];
    }
    return $this->mpJson(['ok' => true, 'veri' => $out, 'toplam' => MobPro::dirtyCount($db)]);
  }

  public function BekleyenTemizle()
  {
    if (!$this->mpCanEdit()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    $db = $this->mpDb();
    MobPro::ensureDirty($db);
    $ids = array_values(array_filter(array_map('intval', (array) $this->request->getPost('ids')), function ($x) { return $x > 0; }));
    if ($ids) { $db->query('DELETE FROM panel_mob_dirty WHERE vnum IN (' . implode(',', $ids) . ')'); }
    else { $db->query('DELETE FROM panel_mob_dirty'); }
    return $this->mpJson(['ok' => true, 'msg' => 'Bekleyen kayıtlar temizlendi (veritabanı değerleri korunur, sunucuya gönderilmez).', 'bekleyen' => MobPro::dirtyCount($db)]);
  }

  // ------------------------------------------------------------------ sunucuya gonder

  /** DB satirindan txt'ye yazilacak tam alan kumesi */
  protected function mpFullFields($r): array
  {
    $f = ['locale_name' => MobPro::fromDb($r->locale_name), 'name' => (string) $r->name, 'rank' => (int) $r->rank, 'type' => (int) $r->type,
      'battle_type' => (int) $r->battle_type, 'size' => (string) $r->size, 'folder' => (string) $r->folder,
      'ai_flag' => (string) $r->ai_flag, 'setRaceFlag' => (string) $r->setRaceFlag, 'setImmuneFlag' => (string) $r->setImmuneFlag,
      'dam_multiply' => (float) ($r->dam_multiply ?? 0)];
    foreach (array_merge(MobPro::numFields(), MobPro::extraFields()) as $k) { $f[$k] = (int) ($r->$k ?? 0); }
    return $f;
  }

  public function SunucuyaGonder()
  {
    if (!$this->mpCanEdit()) { return $this->mpErr(lang('Genel.yetkinYok')); }
    @set_time_limit(90);
    $db = $this->mpDb();
    MobPro::ensureDirty($db);
    $dirty = $db->query('SELECT vnum, is_new, patch FROM panel_mob_dirty ORDER BY vnum LIMIT 5000')->getResult();
    $api = new ControlApi();
    $patches = [];
    if ($dirty) {
      $ids = array_map(function ($d) { return (int) $d->vnum; }, $dirty);
      $probe = $api->Get('/mob_rows?vnums=' . implode(',', $ids), 15);
      if (empty($probe['ok'])) { return $this->mpErr('Sunucuya ulaşılamadı: ' . ($probe['error'] ?? 'bilinmeyen hata')); }
      $exists = $probe['rows'] ?? [];
      foreach ($dirty as $d) {
        $vnum = (int) $d->vnum;
        $fields = json_decode($d->patch, true) ?: [];
        $copyFrom = $fields['_copy_from'] ?? null;
        unset($fields['_copy_from']);
        $inTxt = isset($exists[(string) $vnum]);
        $row = $this->mpRow($db, $vnum);
        if (!$row) { continue; }
        if ($inTxt) {
          if (!$fields) { continue; }
          $patches[] = ['vnum' => $vnum, 'new' => false, 'fields' => $fields];
        } else {
          // txt'de yok: veritabani satirindan tam kayit olarak ekle
          $p = ['vnum' => $vnum, 'new' => true, 'fields' => $this->mpFullFields($row)];
          if ($copyFrom && isset($exists[(string) $copyFrom])) { $p['copy_from'] = (int) $copyFrom; }
          $patches[] = $p;
        }
      }
    }
    $res = null;
    if ($patches) {
      $res = $api->Post('/mob_apply', ['patches' => $patches], 60);
      if (empty($res['ok'])) { return $this->mpErr('Sunucu dosyalarına yazılamadı: ' . ($res['error'] ?? 'bilinmeyen hata')); }
    }
    $done = array_merge($res['applied'] ?? [], $res['added'] ?? []);
    $skipped = $res['skipped'] ?? [];
    if ($done) { $db->query('DELETE FROM panel_mob_dirty WHERE vnum IN (' . implode(',', array_map('intval', $done)) . ')'); }

    // Drop tablolari (drop_default) -> mob_drop_item.txt: FreeBSD panel_drop_sync bayragi
    $this->canavarModel->DropReloadIsaretle($db);
    // RELOAD p: db txt'yi yeniden okur ve core'lara dagitir (tek kez)
    $reloaded = false; $port = null;
    if (defined('p2pStatus') && p2pStatus == 1 && defined('p2pPorts')) {
      foreach (p2pPorts as $pp) {
        $r = SendServer('P', 'RELOAD', $pp);
        if ($r !== false) { $reloaded = true; $port = $pp; break; }
      }
    }
    LogAdd('Canavar sunucuya gonderildi: ' . count($done) . ' canavar, reload=' . ($reloaded ? 'ok' : 'yok'), 'Canavar/Index', session('user_id'));
    $msg = $patches ? (count($done) . ' canavar mob_proto.txt / mob_names.txt dosyalarına işlendi (yedek alındı)') : 'Bekleyen değişiklik yok';
    $msg .= $reloaded ? '; sunucuya RELOAD p gönderildi (port ' . $port . ').' : '; RELOAD gönderilemedi (P2P kapalı veya sunucuya ulaşılamadı).';
    if ($skipped) { $msg .= ' Atlanan: ' . count($skipped) . ' canavar (' . implode('; ', array_map(function ($k, $v) { return "$k: $v"; }, array_keys($skipped), $skipped)) . ').'; }
    return $this->mpJson([
      'ok' => $reloaded || !$patches, 'msg' => $msg, 'reload' => $reloaded, 'atlanan' => $skipped,
      'bekleyen' => MobPro::dirtyCount($db), 'yedek' => $res['backup'] ?? null,
    ]);
  }

  public function Droplar($mob_vnum = 0)
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $kontrol  = $this->canavarModel->MobProtoKontrol($mob_vnum,$db);
    if (!$kontrol) {
      responseResult('error',lang('Canavar.cikti.canavarYok'));
    }
    $siralama = ['item_vnum','count','prob'];
    $query    = "SELECT drop_default.mob_vnum, drop_default.item_vnum, drop_default.count, drop_default.prob, item_proto.locale_name FROM player.drop_default ";
    $query    .= "LEFT JOIN player.item_proto on player.item_proto.vnum=player.drop_default.item_vnum ";
    $query    .= " WHERE drop_default.mob_vnum = ".$kontrol->vnum;
    if (
      isset($siralama[$request->getPost('order[0][column]')])
      && in_array($request->getPost('order[0][dir]'),['asc','desc'])
    ) {
      $query  .= " ORDER BY ".$siralama[$request->getPost('order[0][column]')].' '.addslashes(addcslashes($request->getPost('order[0][dir]'),'%'));
    }
    $yaz  = $this->canavarModel->AjaxAra($query,$db);
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $itemIcon = $this->canavarModel->ItemIcon($value->item_vnum);
      if (!empty($itemIcon) && $itemIcon!="-") {
        $sub_array[] = '<img src="'.base_url('assets/img/icon/'.$itemIcon->icon).'" title="'.$value->item_vnum.'"> '.$value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      }else {
        $sub_array[] = $value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      }
      $sub_array[] = $value->count;
      $sub_array[] = $value->prob;
      $buttons  =  '<a class="btn btn-primary pt-1 pb-1 ps-2 pe-2" data-bs-toggle="modal" data-bs-target="#dropDuzenle" href="javascript:void(0)" data-locale_name="'.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9").'" data-mob_vnum="'.$value->mob_vnum.'" data-item_vnum="'.$value->item_vnum.'" data-count="'.$value->count.'" data-prob="'.$value->prob.'">
      <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 7h-3a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-3" /><path d="M9 15h3l8.5 -8.5a1.5 1.5 0 0 0 -3 -3l-8.5 8.5v3" /><line x1="16" y1="5" x2="19" y2="8" /></svg>
      </a>';
      $buttons .=  '<a class="btn btn-danger pt-1 pb-1 ps-2 pe-2 ms-2 dropSil" href="javascript:void(0)" data-mob_vnum="'.$value->mob_vnum.'" data-item_vnum="'.$value->item_vnum.'" data-count="'.$value->count.'" data-prob="'.$value->prob.'">
      <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="4" y1="7" x2="20" y2="7" /><line x1="10" y1="11" x2="10" y2="17" /><line x1="14" y1="11" x2="14" y2="17" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
      </a>';
      $sub_array[] = $buttons;
      $data[] = $sub_array;
    }

    $rank = isset($kontrol->rank) ? intval($kontrol->rank) : 0;
    $level = isset($kontrol->level) ? intval($kontrol->level) : 1;
    $commonSql = "SELECT drop_common.item_vnum, drop_common.prob, item_proto.locale_name FROM player.drop_common ";
    $commonSql .= "LEFT JOIN player.item_proto ON player.item_proto.vnum=player.drop_common.item_vnum ";
    $commonSql .= "WHERE drop_common.rank=".$rank." AND drop_common.level_start<=".$level." AND drop_common.level_end>=".$level;
    $commonYaz = $db->query($commonSql)->getResult();
    foreach ($commonYaz as $cval) {
      $sub_array = [];
      $itemIcon = $this->canavarModel->ItemIcon($cval->item_vnum);
      $cname = mb_convert_encoding($cval->locale_name, 'UTF-8', 'ISO-8859-9');
      $label = $cval->item_vnum.' - '.$cname.' [common]';
      if (!empty($itemIcon) && $itemIcon!="-") {
        $sub_array[] = '<img src="'.base_url('assets/img/icon/'.$itemIcon->icon).'" title="'.$cval->item_vnum.'"> '.$label;
      } else {
        $sub_array[] = $label;
      }
      $sub_array[] = 1;
      $sub_array[] = $cval->prob;
      $sub_array[] = '<span class="badge bg-secondary">common</span>';
      $data[] = $sub_array;
    }
    $dtStart = intval($request->getPost('start'));
    if ($dtStart < 0) { $dtStart = 0; }
    $dtLength = intval($request->getPost('length'));
    if ($dtLength <= 0) { $dtLength = 10; }
    $cnt = count($yaz);
    $filtered = ($cnt == $dtLength) ? ($dtStart + $dtLength + 1) : ($dtStart + $cnt);
    $draw = 0;
    if (isset($_POST['draw'])) { $draw = intval($_POST['draw']); }
    $output = array(
      "draw"            =>  $draw,
      "recordsTotal"    =>  $filtered,
      "recordsFiltered" =>  $filtered,
      "data"            =>  $data
    );
    echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function DropEkle()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'item_vnum' => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'     => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'prob'      => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
      'vnum'      => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->MobProtoKontrol($request->getPost('vnum'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Canavar.cikti.canavarYok'));
      }else {
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($request->getPost('item_vnum'),$db);
        if (!$esyaKontrol) {
          responseResult('error',lang('Esya.cikti.esyaYok'));
        }
        $data = [
          'mob_vnum'  =>  $kontrol->vnum,
          'item_vnum' =>  $esyaKontrol->vnum,
          'count'     =>  $request->getPost('count'),
          'prob'      =>  $request->getPost('prob'),
        ];
        $result = $this->canavarModel->DropEkle($data,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropEklendi',['mob' => mb_convert_encoding($kontrol->locale_name, 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding($esyaKontrol->locale_name, 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropEklendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropGuncelle()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'drop_item_vnum'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'drop_count'      => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'drop_prob'       => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
      'drop_mob_vnum'   => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->DropKontrol($request->getPost('drop_mob_vnum'),$request->getPost('drop_item_vnum'),$request->getPost('drop_count'),$request->getPost('drop_prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $data = [
          'count' =>  $request->getPost('newCount'),
          'prob'  =>  $request->getPost('newProb'),
        ];

        $mobKontrol   = $this->canavarModel->MobProtoKontrol($kontrol->mob_vnum,$db);
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->canavarModel->DropGuncelle($data,$kontrol->mob_vnum,$kontrol->item_vnum,$kontrol->count,$kontrol->prob,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropGuncellendi',['mob' => mb_convert_encoding((isset($mobKontrol->locale_name)?$mobKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropGuncellendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropSil()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'mob_vnum'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'item_vnum' => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'     => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'prob'      => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->DropKontrol($request->getPost('mob_vnum'),$request->getPost('item_vnum'),$request->getPost('count'),$request->getPost('prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $mobKontrol   = $this->canavarModel->MobProtoKontrol($kontrol->mob_vnum,$db);
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->canavarModel->DropSil($kontrol->mob_vnum,$kontrol->item_vnum,$kontrol->count,$kontrol->prob,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropSilindi',['mob' => mb_convert_encoding((isset($mobKontrol->locale_name)?$mobKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropSilindi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropLevel($mob_vnum = 0)
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $kontrol  = $this->canavarModel->MobProtoKontrol($mob_vnum,$db);
    if (!$kontrol) {
      responseResult('error',lang('Canavar.cikti.canavarYok'));
    }
    $siralama = ['drop_mob_item_level.group_id','drop_mob_group_level.level_start','drop_mob_group_level.level_end','item_vnum','count','prob'];
    $query    = "SELECT drop_mob_item_level.group_id, drop_mob_group_level.level_start, drop_mob_group_level.level_end, drop_mob_item_level.item_vnum, drop_mob_item_level.count, drop_mob_item_level.prob, item_proto.locale_name FROM player.drop_mob_item_level ";
    $query    .= "LEFT JOIN player.drop_mob_group_level on player.drop_mob_group_level.group_id=player.drop_mob_item_level.group_id ";
    $query    .= "LEFT JOIN player.item_proto on player.item_proto.vnum=player.drop_mob_item_level.item_vnum ";
    $query    .= " WHERE drop_mob_group_level.mob_vnum = ".$kontrol->vnum;

    if (
      isset($siralama[$request->getPost('order[0][column]')])
      && in_array($request->getPost('order[0][dir]'),['asc','desc'])
    ) {
      $query  .= " ORDER BY ".$siralama[$request->getPost('order[0][column]')].' '.addslashes(addcslashes($request->getPost('order[0][dir]'),'%'));
    }

    $yaz  = $this->canavarModel->AjaxAra($query,$db);
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->group_id;
      $sub_array[] = $value->level_start;
      $sub_array[] = $value->level_end;
      $itemIcon = $this->canavarModel->ItemIcon($value->item_vnum);
      if (!empty($itemIcon) && $itemIcon!="-") {
        $sub_array[] = '<img src="'.base_url('assets/img/icon/'.$itemIcon->icon).'" title="'.$value->item_vnum.'"> '.$value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      }else {
        $sub_array[] = $value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      }
      $sub_array[] = $value->count;
      $sub_array[] = $value->prob;
      $buttons  =  '<a class="btn btn-primary pt-1 pb-1 ps-2 pe-2" data-bs-toggle="modal" data-bs-target="#dropLevelDuzenle" href="javascript:void(0)" data-level_start="'.$value->level_start.'" data-level_end="'.$value->level_end.'" data-locale_name="'.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9").'" data-group_id="'.$value->group_id.'" data-item_vnum="'.$value->item_vnum.'" data-count="'.$value->count.'" data-prob="'.$value->prob.'">
      <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 7h-3a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-3" /><path d="M9 15h3l8.5 -8.5a1.5 1.5 0 0 0 -3 -3l-8.5 8.5v3" /><line x1="16" y1="5" x2="19" y2="8" /></svg>
      </a>';
      $buttons .=  '<a class="btn btn-danger pt-1 pb-1 ps-2 pe-2 ms-2 dropLevelSil" href="javascript:void(0)" data-group_id="'.$value->group_id.'" data-item_vnum="'.$value->item_vnum.'" data-count="'.$value->count.'" data-prob="'.$value->prob.'">
      <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="4" y1="7" x2="20" y2="7" /><line x1="10" y1="11" x2="10" y2="17" /><line x1="14" y1="11" x2="14" y2="17" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
      </a>';
      $sub_array[] = $buttons;
      $data[] = $sub_array;
    }
    $output = array(
      "draw"            =>  intval($_POST["draw"]),
      "recordsFiltered" =>  (count($yaz)==$request->getPost('length')?$request->getPost('start')+$request->getPost('length')+1:0),
      "data"            =>  $data
    );
    echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function DropLevelEkle()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'level_group_id'  => ['label' => lang('Canavar.sayfa.group_id'),        'rules' => "required|integer"],
      'level_start'     => ['label' => lang('Canavar.sayfa.levelBaslangic'),  'rules' => "required|integer"],
      'level_end'       => ['label' => lang('Canavar.sayfa.levelBitis'),      'rules' => "required|integer"],
      'level_item_vnum' => ['label' => lang('Genel.esya'),                    'rules' => "required|integer"],
      'level_count'     => ['label' => lang('Genel.adet'),                    'rules' => "required|integer"],
      'level_prob'      => ['label' => lang('Genel.fiyat'),                   'rules' => "required"],
      'vnum'            => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db           = \Config\Database::connect('metin2');
      $grupGenelKontrol  = $this->canavarModel->DropLevelGrupGenelKontrol($request->getPost('level_group_id'),$request->getPost('vnum'),$db);
      if ($grupGenelKontrol) {
        responseResult('error',lang('Canavar.cikti.grupIDKullaniliyor'));
      }
      $grupKontrol  = $this->canavarModel->DropLevelGrupKontrol($request->getPost('level_group_id'),$request->getPost('vnum'),$request->getPost('level_start'),$request->getPost('level_end'),$db);
      $kontrol      = $this->canavarModel->MobProtoKontrol($request->getPost('vnum'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Canavar.cikti.canavarYok'));
      }else {
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($request->getPost('level_item_vnum'),$db);
        if (!$esyaKontrol) {
          responseResult('error',lang('Esya.cikti.esyaYok'));
        }
        if (!$grupKontrol) {
          $data = [
            'group_id'    =>  $request->getPost('level_group_id'),
            'mob_vnum'    =>  $kontrol->vnum,
            'level_start' =>  $request->getPost('level_start'),
            'level_end'   =>  $request->getPost('level_end'),
          ];
          $result = $this->canavarModel->DropLevelGrupEkle($data,$db);
          if (!$result) {
            responseResult('error',lang('Genel.bilinmeyenHata'));
          }
        }
        $data = [
          'group_id'  =>  $request->getPost('level_group_id'),
          'item_vnum' =>  $esyaKontrol->vnum,
          'count'     =>  $request->getPost('level_count'),
          'prob'      =>  $request->getPost('level_prob'),
        ];
        $result = $this->canavarModel->DropLevelEkle($data,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropEklendi',['mob' => mb_convert_encoding($kontrol->locale_name, 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding($esyaKontrol->locale_name, 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropEklendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropLevelGuncelle()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'drop_level_item_vnum'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'drop_level_count'      => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'drop_level_prob'       => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
      'drop_level_group_id'   => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->DropLevelKontrol($request->getPost('drop_level_group_id'),$request->getPost('drop_level_item_vnum'),$request->getPost('drop_level_count'),$request->getPost('drop_level_prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $data = [
          'count' =>  $request->getPost('levelNewCount'),
          'prob'  =>  $request->getPost('levelNewProb'),
        ];

        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->canavarModel->DropLevelGuncelle($data,$kontrol->group_id,$kontrol->item_vnum,$kontrol->count,$kontrol->prob,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropLevelGuncellendi',['group_id' => $kontrol->group_id, 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropGuncellendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropLevelSil()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'group_id'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'item_vnum' => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'     => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'prob'      => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->DropLevelKontrol($request->getPost('group_id'),$request->getPost('item_vnum'),$request->getPost('count'),$request->getPost('prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->canavarModel->DropLevelSil($kontrol->group_id,$kontrol->item_vnum,$kontrol->count,$kontrol->prob,$db);
        if ($result) {
          $dropLevelEsyalar  = $this->canavarModel->DropLevelEsyalar($request->getPost('group_id'),$db);
          if ($dropLevelEsyalar==0) {
            $this->canavarModel->DropLevelGrupSil($kontrol->group_id,$kontrol->mob_vnum,$kontrol->level_start,$kontrol->level_end,$db);
          }
          LogAdd(lang('Canavar.kayit.dropLevelSilindi',['group_id' => $kontrol->group_id, 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropSilindi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropKill($mob_vnum = 0)
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $kontrol  = $this->canavarModel->MobProtoKontrol($mob_vnum,$db);
    if (!$kontrol) {
      responseResult('error',lang('Canavar.cikti.canavarYok'));
    }
    $siralama = ['drop_mob_item_kill.group_id','drop_mob_group_kill.kill_per_drop','item_vnum','count','part_prob'];
    $query    = "SELECT drop_mob_item_kill.group_id, drop_mob_group_kill.kill_per_drop, drop_mob_item_kill.item_vnum, drop_mob_item_kill.count, drop_mob_item_kill.part_prob, item_proto.locale_name FROM player.drop_mob_item_kill ";
    $query    .= "LEFT JOIN player.drop_mob_group_kill on player.drop_mob_group_kill.group_id=player.drop_mob_item_kill.group_id ";
    $query    .= "LEFT JOIN player.item_proto on player.item_proto.vnum=player.drop_mob_item_kill.item_vnum ";
    $query    .= " WHERE drop_mob_group_kill.mob_vnum = ".$kontrol->vnum;

    if (
      isset($siralama[$request->getPost('order[0][column]')])
      && in_array($request->getPost('order[0][dir]'),['asc','desc'])
    ) {
      $query  .= " ORDER BY ".$siralama[$request->getPost('order[0][column]')].' '.addslashes(addcslashes($request->getPost('order[0][dir]'),'%'));
    }

    $yaz  = $this->canavarModel->AjaxAra($query,$db);
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->group_id;
      $sub_array[] = $value->kill_per_drop;
      $itemIcon = $this->canavarModel->ItemIcon($value->item_vnum);
      if (!empty($itemIcon) && $itemIcon!="-") {
        $sub_array[] = '<img src="'.base_url('assets/img/icon/'.$itemIcon->icon).'" title="'.$value->item_vnum.'"> '.$value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      }else {
        $sub_array[] = $value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      }
      $sub_array[] = $value->count;
      $sub_array[] = $value->part_prob;
      $buttons  =  '<a class="btn btn-primary pt-1 pb-1 ps-2 pe-2" data-bs-toggle="modal" data-bs-target="#dropKillDuzenle" href="javascript:void(0)" data-kill_per_drop="'.$value->kill_per_drop.'" data-locale_name="'.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9").'" data-group_id="'.$value->group_id.'" data-item_vnum="'.$value->item_vnum.'" data-count="'.$value->count.'" data-part_prob="'.$value->part_prob.'">
      <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 7h-3a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-3" /><path d="M9 15h3l8.5 -8.5a1.5 1.5 0 0 0 -3 -3l-8.5 8.5v3" /><line x1="16" y1="5" x2="19" y2="8" /></svg>
      </a>';
      $buttons .=  '<a class="btn btn-danger pt-1 pb-1 ps-2 pe-2 ms-2 dropKillSil" href="javascript:void(0)" data-group_id="'.$value->group_id.'" data-item_vnum="'.$value->item_vnum.'" data-count="'.$value->count.'" data-part_prob="'.$value->part_prob.'">
      <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="4" y1="7" x2="20" y2="7" /><line x1="10" y1="11" x2="10" y2="17" /><line x1="14" y1="11" x2="14" y2="17" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
      </a>';
      $sub_array[] = $buttons;
      $data[] = $sub_array;
    }
    $output = array(
      "draw"            =>  intval($_POST["draw"]),
      "recordsFiltered" =>  (count($yaz)==$request->getPost('length')?$request->getPost('start')+$request->getPost('length')+1:0),
      "data"            =>  $data
    );
    echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function DropKillEkle()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'kill_group_id'       => ['label' => lang('Canavar.sayfa.group_id'),        'rules' => "required|integer"],
      'kill_kill_per_drop'  => ['label' => lang('Canavar.sayfa.killSayisi'),      'rules' => "required|integer"],
      'kill_item_vnum'      => ['label' => lang('Genel.esya'),                    'rules' => "required|integer"],
      'kill_count'          => ['label' => lang('Genel.adet'),                    'rules' => "required|integer"],
      'kill_part_prob'      => ['label' => lang('Genel.sans'),                    'rules' => "required"],
      'vnum'                => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db           = \Config\Database::connect('metin2');
      $grupGenelKontrol  = $this->canavarModel->DropKillGrupGenelKontrol($request->getPost('kill_group_id'),$request->getPost('vnum'),$db);
      if ($grupGenelKontrol) {
        responseResult('error',lang('Canavar.cikti.grupIDKullaniliyor'));
      }
      $grupKontrol  = $this->canavarModel->DropKillGrupKontrol($request->getPost('kill_group_id'),$request->getPost('vnum'),$request->getPost('kill_kill_per_drop'),$db);
      $kontrol      = $this->canavarModel->MobProtoKontrol($request->getPost('vnum'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Canavar.cikti.canavarYok'));
      }else {
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($request->getPost('kill_item_vnum'),$db);
        if (!$esyaKontrol) {
          responseResult('error',lang('Esya.cikti.esyaYok'));
        }
        if (!$grupKontrol) {
          $data = [
            'group_id'      =>  $request->getPost('kill_group_id'),
            'mob_vnum'      =>  $kontrol->vnum,
            'kill_per_drop' =>  $request->getPost('kill_kill_per_drop'),
          ];
          $result = $this->canavarModel->DropKillGrupEkle($data,$db);
          if (!$result) {
            responseResult('error',lang('Genel.bilinmeyenHata'));
          }
        }
        $data = [
          'group_id'  =>  $request->getPost('kill_group_id'),
          'item_vnum' =>  $esyaKontrol->vnum,
          'count'     =>  $request->getPost('kill_count'),
          'part_prob' =>  $request->getPost('kill_part_prob'),
        ];
        $result = $this->canavarModel->DropKillEkle($data,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropEklendi',['mob' => mb_convert_encoding($kontrol->locale_name, 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding($esyaKontrol->locale_name, 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropEklendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropKillGuncelle()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'drop_kill_item_vnum'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'drop_kill_count'      => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'drop_kill_part_prob'  => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
      'drop_kill_group_id'   => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->DropKillKontrol($request->getPost('drop_kill_group_id'),$request->getPost('drop_kill_item_vnum'),$request->getPost('drop_kill_count'),$request->getPost('drop_kill_part_prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $data = [
          'count'     =>  $request->getPost('killNewCount'),
          'part_prob' =>  $request->getPost('killNewPartProb'),
        ];

        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->canavarModel->DropKillGuncelle($data,$kontrol->group_id,$kontrol->item_vnum,$kontrol->count,$kontrol->part_prob,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropKillGuncellendi',['group_id' => $kontrol->group_id, 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropGuncellendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function DropKillSil()
  {
    if (!IsAllowedViewModule('canavarDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'group_id'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'item_vnum' => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'     => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'part_prob' => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->canavarModel->DropKillKontrol($request->getPost('group_id'),$request->getPost('item_vnum'),$request->getPost('count'),$request->getPost('part_prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $esyaKontrol  = $this->canavarModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->canavarModel->DropKillSil($kontrol->group_id,$kontrol->item_vnum,$kontrol->count,$kontrol->part_prob,$db);
        if ($result) {
          $dropKillEsyalar  = $this->canavarModel->DropKillEsyalar($request->getPost('group_id'),$db);
          if ($dropKillEsyalar==0) {
            $this->canavarModel->DropKillGrupSil($kontrol->group_id,$kontrol->mob_vnum,$kontrol->kill_per_drop,$db);
          }
          LogAdd(lang('Canavar.kayit.dropKillSilindi',['group_id' => $kontrol->group_id, 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Canavar/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropSilindi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function Canavarlar()
  {
    if (
      IsAllowedViewModule('esyaDuzenleyebilsin')
      || IsAllowedViewModule('npcEkleyebilsin')
    ) {
      $request  = \Config\Services::request();
      $search   = $request->getGet('q');
      if (!$search) {
        $search = "";
      }
      $esyalar = $this->canavarModel->CanavarAra($search);
      $data[] = [
        'id'    => "",
        'text'  => " - ",
      ];
      foreach ($esyalar as $key => $value) {
        $data[] = [
          'id'    => $value->vnum,
          'text'  => $value->vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9")
        ];
      }
      echo json_encode($data);
      exit;
    }
  }
}
