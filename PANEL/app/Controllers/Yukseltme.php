<?php

namespace App\Controllers;
use App\Controllers\BaseController;
use App\Libraries\OyunKomut;
use App\Libraries\EsyaPro;

/**
 * Yukseltme (Refine) Yonetim Merkezi
 * Tablo: player.refine_proto (src_vnum/result_vnum kullanilmaz, hep 0).
 * Baglanti: item_proto.refine_set -> refine_proto.id ; item_proto.refined_vnum -> sonraki esya.
 * Canli yansima: "RELOAD p" tum acik core'lara (SunucuyaGonder).
 */
class Yukseltme extends BaseController
{
  public $viewFolder      = "";
  public $yukseltmeModel  = "";

  const PENDING_KEY = 'yukseltme_bekleyen_degisiklik';

  public function __construct()
  {
    $this->viewFolder     = "Yukseltme";
    $this->yukseltmeModel = model('Yukseltme_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  // ------------------------------------------------------------------ yardimcilar

  protected function js($data, int $code = 200)
  {
    return $this->response->setStatusCode($code)->setJSON($data, true);
  }

  protected function err(string $msg, int $code = 200)
  {
    return $this->js(['ok' => false, 'error' => $msg], $code);
  }

  protected function db()
  {
    return \Config\Database::connect('metin2');
  }

  protected function canView(): bool { return IsAllowedViewModule('yukseltmeGorebilsin'); }
  protected function canAdd(): bool  { return IsAllowedViewModule('yukseltmeEkleyebilsin'); }
  protected function canEdit(): bool { return IsAllowedViewModule('yukseltmeDuzenleyebilsin'); }
  protected function canDel(): bool  { return IsAllowedViewModule('yukseltmeSilebilsin'); }

  protected function pending(): int { return (int) (cache(self::PENDING_KEY) ?: 0); }
  protected function pendingAdd(int $n = 1): void { cache()->save(self::PENDING_KEY, $this->pending() + $n, 31536000); }
  protected function pendingClear(): void { cache()->delete(self::PENDING_KEY); }

  /** POST verisinden yükseltme kuralı alanlarini dogrular. [data, hata] */
  protected function recipeFromPost($db): array
  {
    $req = $this->request;
    $data = [];
    $vn = [];
    for ($i = 0; $i < 5; $i++) {
      $v = (string) $req->getPost('vnum' . $i);
      $c = (string) $req->getPost('count' . $i);
      if ($v === '') { $v = '0'; }
      if ($c === '') { $c = '0'; }
      if (!ctype_digit($v) || (int) $v > 4294967295) { return [null, 'Eşya ' . ($i + 1) . ' VNUM geçersiz']; }
      if (!ctype_digit($c) || (int) $c > 32767) { return [null, 'Eşya ' . ($i + 1) . ' adet 0–32767 olmalı']; }
      $v = (int) $v; $c = (int) $c;
      if ($v === 0) { $c = 0; } elseif ($c === 0) { return [null, 'Eşya ' . ($i + 1) . ' için adet en az 1 olmalı']; }
      $data['vnum' . $i] = $v;
      $data['count' . $i] = $c;
      if ($v > 0) { $vn[] = $v; }
    }
    if ($vn) {
      $var = $this->yukseltmeModel->VarOlanVnumlar($db, $vn);
      foreach ($vn as $v) {
        if (!in_array($v, $var, true)) { return [null, $v . ' VNUM\'lu eşya item_proto\'da yok']; }
      }
    }
    $cost = (string) $req->getPost('cost');
    $prob = (string) $req->getPost('prob');
    if ($cost === '') { $cost = '0'; }
    if (!ctype_digit($cost) || (int) $cost > 2147483647) { return [null, 'Yang ücreti 0–2.147.483.647 olmalı']; }
    if (!ctype_digit($prob) || (int) $prob > 100) { return [null, 'Başarı şansı 0–100 olmalı']; }
    // db, ilk bos malzeme yuvasinda okumayi birakir: dolu yuvalari basa topla
    $dolu = [];
    for ($i = 0; $i < 5; $i++) { if ($data['vnum' . $i] > 0) { $dolu[] = [$data['vnum' . $i], $data['count' . $i]]; } }
    for ($i = 0; $i < 5; $i++) { [$data['vnum' . $i], $data['count' . $i]] = $dolu[$i] ?? [0, 0]; }
    $data['cost'] = (int) $cost;
    $data['prob'] = (int) $prob;
    $data['src_vnum'] = 0;      // bu filesi refine_set/refined_vnum kullanir
    $data['result_vnum'] = 0;
    return [$data, null];
  }

  /** satir -> liste ogesi */
  protected function rowOut($r, array $info): array
  {
    $mats = [];
    for ($i = 0; $i < 5; $i++) {
      $v = (int) $r->{'vnum' . $i}; $c = (int) $r->{'count' . $i};
      if ($v > 0 && $c > 0) {
        $in = $info[$v] ?? ['ad' => '', 'ikon' => '', 'var' => false];
        $mats[] = ['vnum' => $v, 'adet' => $c, 'ad' => $in['ad'], 'ikon' => $in['ikon'], 'var' => $in['var']];
      }
    }
    return ['id' => (int) $r->id, 'mats' => $mats, 'cost' => (int) $r->cost, 'prob' => (int) $r->prob];
  }

  /**
   * Kayittan sonra oyuna uygular: bekleyen esya degisikligi varsa txt'ye yazar, ardindan RELOAD p.
   * (RELOAD p, db'nin item_proto'yu txt'den geri yazmasina yol actigi icin once txt guncellenmeli.)
   * @return array{ok:bool,msg:string}
   */
  protected function uygula($db): array
  {
    if (p2pStatus == 0) { return ['ok' => false, 'msg' => lang('Genel.p2pKapali')]; }
    if (EsyaPro::dirtyCount($db) > 0) {
      $r = EsyaPro::push($db);
      $r = ['ok' => !empty($r['reload']), 'msg' => $r['msg']];
    } else {
      $r = (new OyunKomut())->Reload('p');
      $r = ['ok' => $r['ok'], 'msg' => $r['ok'] ? 'RELOAD p gönderildi.' : 'RELOAD p gönderilemedi: ' . $r['msg']];
    }
    if ($r['ok']) { $this->pendingClear(); }
    return $r;
  }

  /** Kaynak esyayi bu kurala baglar: refine_set = kural, refined_vnum = hedef. hedef=0 bagi kaldirir. */
  public function Bagla()
  {
    if (!$this->canEdit() || !IsAllowedViewModule('esyaDuzenleyebilsin')) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $kural = $this->yukseltmeModel->Kontrol((string) $this->request->getPost('id'), $db);
    if (!$kural) { return $this->err(lang('Yukseltme.cikti.yukseltmeYok')); }
    $kaynak = (int) $this->request->getPost('kaynak');
    $hedef = (int) $this->request->getPost('hedef');
    $cur = $db->query('SELECT vnum, type, refine_set, refined_vnum FROM item_proto WHERE vnum=' . $kaynak)->getRow();
    if (!$cur) { return $this->err('Kaynak eşya item_proto\'da yok.'); }
    if ($hedef > 0) {
      $set = (int) $kural->id;
      $e = EsyaPro::refineError($db, $kaynak, (int) $cur->type, $hedef, $set);
      if ($e) { return $this->err($e); }
    } else {
      if ((int) $cur->refine_set !== (int) $kural->id) { return $this->err('Bu eşya bu kurala bağlı değil.'); }
      $hedef = 0; $set = 0;
    }
    $yeni = ['refined_vnum' => $hedef, 'refine_set' => $set];
    $db->table('item_proto')->where('vnum', $kaynak)->update($yeni);
    EsyaPro::markDirty($db, [$kaynak => $yeni]);
    LogAdd("Yükseltme bağlantısı: eşya $kaynak -> $hedef (kural $set)", 'Yukseltme/Index', session('user_id'));
    $u = $this->uygula($db);
    return $this->js(['ok' => true, 'bekleyen' => $this->pending(),
      'msg' => ($hedef ? "$kaynak → $hedef bağlandı. " : "$kaynak bağlantısı kaldırıldı. ") . $u['msg'] . EsyaPro::refineNote($hedef, $set)]);
  }

  // ------------------------------------------------------------------ sayfa

  public function Index()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData['can'] = [
      'ekle'  => $this->canAdd(),
      'duzenle' => $this->canEdit(),
      'sil'   => $this->canDel(),
      'gonder' => ($this->canAdd() || $this->canEdit()) && p2pStatus == 1,
    ];
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view("{$this->viewFolder}/Index", $viewData);
  }

  /** Liste (sunucu tarafli sayfalama + filtre) */
  public function Liste()
  {
    if (!$this->canView()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $g = $this->request;
    $num = function ($k) use ($g) { $v = trim((string) $g->getGet($k)); return ctype_digit($v) ? $v : ''; };
    $f = [
      'idMin' => $num('idMin'), 'idMax' => $num('idMax'),
      'probMin' => $num('probMin'), 'probMax' => $num('probMax'),
      'q' => mb_substr(trim((string) $g->getGet('q')), 0, 60),
      'mat' => mb_substr(trim((string) $g->getGet('mat')), 0, 60),
      'kul' => in_array($g->getGet('kul'), ['var', 'yok'], true) ? $g->getGet('kul') : '',
    ];
    $sort = (string) $g->getGet('sort');
    $dir = $g->getGet('dir') === 'desc' ? 'desc' : 'asc';
    $len = (int) $g->getGet('len'); if (!in_array($len, [12, 24, 48, 100], true)) { $len = 24; }
    $start = max(0, (int) $g->getGet('start'));
    [$total, $rows] = $this->yukseltmeModel->Liste($db, $f, $sort, $dir, $start, $len);

    $ids = array_map(function ($r) { return (int) $r->id; }, $rows);
    $kul = $this->yukseltmeModel->Kullananlar($db, $ids);
    $vn = [];
    foreach ($rows as $r) { for ($i = 0; $i < 5; $i++) { $vn[] = (int) $r->{'vnum' . $i}; } }
    foreach ($kul as $list) { foreach (array_slice($list, 0, 3) as $k) { $vn[] = $k['vnum']; $vn[] = $k['to']; } }
    $info = $this->yukseltmeModel->EsyaBilgi($db, $vn);

    $out = [];
    foreach ($rows as $r) {
      $o = $this->rowOut($r, $info);
      $list = $kul[(int) $r->id] ?? [];
      $orn = [];
      foreach (array_slice($list, 0, 3) as $k) {
        $a = $info[$k['vnum']] ?? ['ad' => $k['ad'], 'ikon' => ''];
        $b = $k['to'] > 0 ? ($info[$k['to']] ?? ['ad' => '', 'ikon' => '']) : null;
        $orn[] = ['vnum' => $k['vnum'], 'ad' => $a['ad'] ?: $k['ad'], 'ikon' => $a['ikon'], 'to' => $k['to'], 'toAd' => $b ? $b['ad'] : '', 'toIkon' => $b ? $b['ikon'] : ''];
      }
      $o['kullanan'] = ['n' => count($list), 'ornek' => $orn];
      $out[] = $o;
    }
    return $this->js([
      'ok' => true, 'total' => $total, 'veri' => $out,
      'bekleyen' => $this->pending(),
    ]);
  }

  /** Genel istatistik (ust serit) */
  public function Ozet()
  {
    if (!$this->canView()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $r = $db->query('SELECT COUNT(*) n, MIN(id) mn, MAX(id) mx FROM player.refine_proto')->getRow();
    return $this->js(['ok' => true, 'toplam' => (int) $r->n, 'min' => (int) $r->mn, 'max' => (int) $r->mx,
      'yetim' => $this->yukseltmeModel->YetimSayisi($db), 'bekleyen' => $this->pending()]);
  }

  /** Tek yükseltme kuralı + kullanan tum esyalar */
  public function Detay($id = 0)
  {
    if (!$this->canView()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $r = $this->yukseltmeModel->Kontrol($id, $db);
    if (!$r) { return $this->err(lang('Yukseltme.cikti.yukseltmeYok')); }
    $kul = $this->yukseltmeModel->Kullananlar($db, [(int) $r->id])[(int) $r->id] ?? [];
    $vn = [];
    for ($i = 0; $i < 5; $i++) { $vn[] = (int) $r->{'vnum' . $i}; }
    foreach ($kul as $k) { $vn[] = $k['vnum']; $vn[] = $k['to']; }
    $info = $this->yukseltmeModel->EsyaBilgi($db, $vn);
    $o = $this->rowOut($r, $info);
    $slots = [];
    for ($i = 0; $i < 5; $i++) {
      $v = (int) $r->{'vnum' . $i};
      $in = $v > 0 ? ($info[$v] ?? ['ad' => '', 'ikon' => '']) : null;
      $slots[] = ['vnum' => $v, 'adet' => (int) $r->{'count' . $i}, 'ad' => $in['ad'] ?? '', 'ikon' => $in['ikon'] ?? ''];
    }
    $o['slots'] = $slots;
    $users = [];
    foreach (array_slice($kul, 0, 300) as $k) {
      $a = $info[$k['vnum']] ?? ['ad' => $k['ad'], 'ikon' => ''];
      $b = $k['to'] > 0 ? ($info[$k['to']] ?? ['ad' => '', 'ikon' => '']) : null;
      $users[] = ['vnum' => $k['vnum'], 'ad' => $a['ad'] ?: $k['ad'], 'ikon' => $a['ikon'], 'to' => $k['to'], 'toAd' => $b ? $b['ad'] : '', 'toIkon' => $b ? $b['ikon'] : ''];
    }
    $o['kullananlar'] = $users;
    $o['kullananToplam'] = count($kul);
    return $this->js(['ok' => true, 'recete' => $o]);
  }

  /** Eşya arama (secici) */
  public function EsyaAra()
  {
    if (!$this->canView()) { return $this->err(lang('Genel.yetkinYok')); }
    $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 60);
    return $this->js(['ok' => true, 'veri' => $this->yukseltmeModel->EsyaAra($this->db(), $q)]);
  }

  // ------------------------------------------------------------------ yazma islemleri

  public function Ekle()
  {
    if (!$this->canAdd()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    [$data, $e] = $this->recipeFromPost($db);
    if ($e) { return $this->err($e); }
    $idIn = trim((string) $this->request->getPost('id'));
    if ($idIn !== '') {
      if (!ctype_digit($idIn) || (int) $idIn < 1 || (int) $idIn > 2147483647) { return $this->err('ID geçersiz'); }
      if ($this->yukseltmeModel->Kontrol((int) $idIn, $db)) { return $this->err($idIn . ' ID zaten kullanılıyor'); }
      $data['id'] = (int) $idIn;
    } else {
      $data['id'] = $this->yukseltmeModel->SonrakiId($db);
    }
    if (!$this->yukseltmeModel->Ekle($data, $db)) { return $this->err(lang('Genel.bilinmeyenHata')); }
    $this->pendingAdd();
    LogAdd('Yükseltme eklendi: ' . $data['id'], 'Yukseltme/Index', session('user_id'));
    $u = $this->uygula($db);
    return $this->js(['ok' => true, 'id' => $data['id'], 'msg' => lang('Yukseltme.cikti.yukseltmeEklendi') . ' ' . $u['msg'], 'bekleyen' => $this->pending()]);
  }

  public function Duzenle()
  {
    if (!$this->canEdit()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $cur = $this->yukseltmeModel->Kontrol((string) $this->request->getPost('id'), $db);
    if (!$cur) { return $this->err(lang('Yukseltme.cikti.yukseltmeYok')); }
    [$data, $e] = $this->recipeFromPost($db);
    if ($e) { return $this->err($e); }
    // src/result_vnum mevcut degerleri korunur (bu filesi kullanmaz)
    $data['src_vnum'] = (int) $cur->src_vnum;
    $data['result_vnum'] = (int) $cur->result_vnum;
    if (!$this->yukseltmeModel->Guncelle($data, $cur->id, $db)) { return $this->err(lang('Genel.bilinmeyenHata')); }
    $this->pendingAdd();
    LogAdd(lang('Yukseltme.kayit.yukseltmeDuzenlendi', ['id' => $cur->id]), 'Yukseltme/Index', session('user_id'));
    $u = $this->uygula($db);
    return $this->js(['ok' => true, 'msg' => lang('Yukseltme.cikti.yukseltmeDuzenlendi') . ' ' . $u['msg'], 'bekleyen' => $this->pending()]);
  }

  public function Kopyala()
  {
    if (!$this->canAdd()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $src = $this->yukseltmeModel->Kontrol((string) $this->request->getPost('id'), $db);
    if (!$src) { return $this->err(lang('Yukseltme.cikti.yukseltmeYok')); }
    $data = (array) $src;
    $data['id'] = $this->yukseltmeModel->SonrakiId($db);
    if (!$this->yukseltmeModel->Ekle($data, $db)) { return $this->err(lang('Genel.bilinmeyenHata')); }
    $this->pendingAdd();
    LogAdd('Yükseltme kopyalandı: ' . $src->id . ' -> ' . $data['id'], 'Yukseltme/Index', session('user_id'));
    $u = $this->uygula($db);
    return $this->js(['ok' => true, 'id' => $data['id'], 'msg' => $src->id . ' → ' . $data['id'] . ' olarak kopyalandı. ' . $u['msg'], 'bekleyen' => $this->pending()]);
  }

  public function Sil()
  {
    if (!$this->canDel()) { return $this->err(lang('Genel.yetkinYok')); }
    $db = $this->db();
    $cur = $this->yukseltmeModel->Kontrol((string) $this->request->getPost('id'), $db);
    if (!$cur) { return $this->err(lang('Yukseltme.cikti.yukseltmeYok')); }
    $n = $this->yukseltmeModel->KullananSayisi($db, (int) $cur->id);
    if ($n > 0 && $this->request->getPost('force') !== '1') {
      return $this->js(['ok' => false, 'kullanan' => $n, 'error' => $n . ' eşya bu yükseltme kuralını kullanıyor. Silinirse bu eşyalar yükseltilemez.']);
    }
    if (!$this->yukseltmeModel->Sil($cur->id, $db)) { return $this->err(lang('Genel.bilinmeyenHata')); }
    $this->pendingAdd();
    LogAdd(lang('Yukseltme.kayit.yukseltmeSilindi', ['id' => $cur->id]), 'Yukseltme/Index', session('user_id'));
    $u = $this->uygula($db);
    return $this->js(['ok' => true, 'msg' => lang('Yukseltme.cikti.yukseltmeSilindi') . ' ' . $u['msg'], 'bekleyen' => $this->pending()]);
  }

  // ------------------------------------------------------------------ toplu guncelleme

  /** Yeni deger hesabi. mod: yok|yuzde|puan|sabit */
  protected function yeniDeger(int $eski, string $mod, float $deger, int $min, int $max): int
  {
    switch ($mod) {
      case 'yuzde': $n = (int) round($eski * (1 + $deger / 100)); break;
      case 'puan':  $n = (int) round($eski + $deger); break;
      case 'sabit': $n = (int) round($deger); break;
      default:      return $eski;
    }
    return max($min, min($max, $n));
  }

  protected function topluPlan($db): array
  {
    $g = $this->request;
    $num = function ($k) use ($g) { $v = trim((string) $g->getPost($k)); return ctype_digit($v) ? $v : ''; };
    $f = [
      'kapsam' => (string) $g->getPost('kapsam'),
      'idMin' => $num('idMin'), 'idMax' => $num('idMax'),
      'q' => mb_substr(trim((string) $g->getPost('q')), 0, 60),
      'ids' => array_slice(explode(',', (string) $g->getPost('ids')), 0, 5000),
    ];
    $pm = (string) $g->getPost('probMod'); $cm = (string) $g->getPost('costMod');
    $mods = ['yok', 'yuzde', 'puan', 'sabit'];
    if (!in_array($pm, $mods, true)) { $pm = 'yok'; }
    if (!in_array($cm, ['yok', 'yuzde', 'sabit'], true)) { $cm = 'yok'; }
    $pv = (float) str_replace(',', '.', (string) $g->getPost('probVal'));
    $cv = (float) str_replace(',', '.', (string) $g->getPost('costVal'));
    if ($pm === 'yok' && $cm === 'yok') { return [null, 'Şans veya Yang için bir işlem seçin']; }
    $rows = $this->yukseltmeModel->HedefSatirlar($db, $f);
    if (!$rows) { return [null, 'Kapsama uyan yükseltme kuralı bulunamadı']; }
    if (count($rows) > 5000) { return [null, 'En fazla 5000 yükseltme kuralı aynı anda güncellenebilir, aralığı daraltın']; }
    $plan = [];
    foreach ($rows as $r) {
      $np = $this->yeniDeger((int) $r->prob, $pm, $pv, 0, 100);
      $nc = $this->yeniDeger((int) $r->cost, $cm, $cv, 0, 2147483647);
      $plan[] = ['id' => (int) $r->id, 'prob' => (int) $r->prob, 'probYeni' => $np, 'cost' => (int) $r->cost, 'costYeni' => $nc];
    }
    return [$plan, null];
  }

  public function TopluOnizle()
  {
    if (!$this->canEdit()) { return $this->err(lang('Genel.yetkinYok')); }
    [$plan, $e] = $this->topluPlan($this->db());
    if ($e) { return $this->err($e); }
    $degisen = array_values(array_filter($plan, function ($p) { return $p['prob'] !== $p['probYeni'] || $p['cost'] !== $p['costYeni']; }));
    return $this->js(['ok' => true, 'toplam' => count($plan), 'degisen' => count($degisen), 'satirlar' => array_slice($degisen, 0, 400)]);
  }

  public function TopluUygula()
  {
    if (!$this->canEdit()) { return $this->err(lang('Genel.yetkinYok')); }
    @set_time_limit(120);
    $db = $this->db();
    [$plan, $e] = $this->topluPlan($db);
    if ($e) { return $this->err($e); }
    $degisen = array_values(array_filter($plan, function ($p) { return $p['prob'] !== $p['probYeni'] || $p['cost'] !== $p['costYeni']; }));
    if (!$degisen) { return $this->err('Değişecek yükseltme kuralı yok'); }
    $bak = $this->yukseltmeModel->TabloYedegi($db);
    $n = 0;
    foreach ($degisen as $p) {
      $db->query('UPDATE player.refine_proto SET prob = ' . (int) $p['probYeni'] . ', cost = ' . (int) $p['costYeni'] . ' WHERE id = ' . (int) $p['id']);
      $n++;
    }
    $this->pendingAdd($n);
    LogAdd("Yükseltme toplu güncelleme: $n yükseltme kuralı (yedek tablo: $bak)", 'Yukseltme/Index', session('user_id'));
    $u = $this->uygula($db);
    return $this->js(['ok' => true, 'guncellenen' => $n, 'yedek' => $bak, 'bekleyen' => $this->pending(),
      'msg' => $n . ' yükseltme kuralı güncellendi (yedek tablo: ' . $bak . '). ' . $u['msg']]);
  }

  // ------------------------------------------------------------------ sunucuya gonder

  public function SunucuyaGonder()
  {
    if (!$this->canAdd() && !$this->canEdit()) { return $this->err(lang('Genel.yetkinYok')); }
    if (p2pStatus == 0) { return $this->err(lang('Genel.p2pKapali')); }
    $db = $this->db();
    if (EsyaPro::dirtyCount($db) > 0) {
      $p = EsyaPro::push($db);
      if (empty($p['reload'])) { return $this->err($p['msg']); }
    }
    $res = (new OyunKomut())->ReloadEach('p');
    if ($res['ok']) {
      $this->pendingClear();
      LogAdd(lang('Yukseltme.cikti.sunucuyaGonderildi') . ' (RELOAD p: ' . implode(',', $res['done']) . ')', 'Yukseltme/Index', session('user_id'));
    }
    return $this->js(['ok' => $res['ok'], 'msg' => $res['msg'], 'error' => $res['ok'] ? null : $res['msg'],
      'done' => $res['done'], 'failed' => $res['failed'], 'open' => $res['open'], 'bekleyen' => $this->pending()]);
  }
}
