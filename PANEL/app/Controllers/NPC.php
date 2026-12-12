<?php

namespace App\Controllers;
use App\Controllers\BaseController;

/**
 * NPC Komuta Merkezi
 * - shop / shop_item tabloları MyISAM'dir (transaction YOK). Çok adımlı işlemler önce anlık görüntü
 *   (panel_npc_snapshot) alır; hata olursa otomatik geri yüklenir, kullanıcı da "Geri Al" ile dönebilir.
 * - Oyun çekirdeği (db/ClientManagerBoot.cpp) mağaza satırlarını "ORDER BY shop.vnum, shop_item.item_vnum"
 *   okur: slot sırası item_vnum'a göre sabittir (sürükle-bırak ile serbest slot sırası mümkün değildir).
 */
class NPC extends BaseController
{
  const SLOT_LIMIT = 40;   // SHOP_HOST_ITEM_MAX_NUM
  const MAX_COUNT  = 200;  // oyundaki en büyük yığın

  public $viewFolder  = "";
  public $npcModel    = "";

  public function __construct()
  {
    $this->viewFolder = "NPC";
    $this->npcModel   = model('NPC_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  // ------------------------------------------------------------------ yardımcılar
  /** Panelin standart yanıt biçimi: {type, success|error, ...extra}; sonra çıkar. */
  private function out($type, $msg, array $extra = [])
  {
    if (is_array($msg)) $msg = implode(' | ', array_map('strval', $msg));
    $payload = array_merge(['type' => $type, ($type === 'success' ? 'success' : 'error') => $msg], $extra);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  private function need($perm)
  {
    if (!IsAllowedViewModule($perm)) $this->out('error', 'Bu işlem için yetkiniz yok.');
  }

  private function needAny(array $perms)
  {
    foreach ($perms as $p) if (IsAllowedViewModule($p)) return;
    $this->out('error', 'Bu işlem için yetkiniz yok.');
  }

  private function jsonBody(array $payload)
  {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) $json = '{"ok":false,"error":"json"}';
    return $this->response->setContentType('application/json')->setBody($json);
  }

  /** Kayit/log metinlerinde NPC adi: shop.name '?' olarak bozuksa mob_proto adini, o da yoksa numarayi goster. */
  private function npcAd($npc, $vnumYedek = 0)
  {
    $ad = is_object($npc) ? $this->utf($npc->name ?? '') : '';
    if (trim($ad) === '' || strpos($ad, '?') !== false) {
      // shop.name bozuksa NPC'nin mob_proto'daki gercek adini kullan
      $yerel = is_object($npc) ? trim($this->utf($npc->locale_name ?? '')) : '';
      if ($yerel !== '' && strpos($yerel, '?') === false) return $yerel;
      $v = is_object($npc) ? ($npc->vnum ?? $npc->shop_vnum ?? $vnumYedek) : $vnumYedek;
      return 'NPC #' . (int)$v;
    }
    return $ad;
  }

  private function utf($text)
  {
    $text = (string)$text;
    if ($text === '') return '';
    if (function_exists('mb_check_encoding') && @mb_check_encoding($text, 'UTF-8')) return $text;
    $o = @mb_convert_encoding($text, 'UTF-8', 'ISO-8859-9');
    if (!is_string($o) || $o === '') $o = @iconv('ISO-8859-9', 'UTF-8//IGNORE', $text);
    return is_string($o) ? $o : '';
  }

  private function latin($text)
  {
    return (string)@mb_convert_encoding((string)$text, 'ISO-8859-9', 'UTF-8');
  }

  private function metin2Db()
  {
    return \Config\Database::connect('metin2');
  }

  private function uid()
  {
    return (int)session('user_id');
  }

  /** POST'taki JSON listeden [[item_vnum,count],...] */
  private function postedItems($request)
  {
    $raw = $request->getPost('items');
    $arr = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
    $out = [];
    if (!is_array($arr)) return $out;
    foreach ($arr as $a) {
      if (!is_array($a)) continue;
      $i = (int)($a['i'] ?? 0); $c = (int)($a['c'] ?? 0);
      if ($i > 0 && $c > 0) $out[$i.'|'.$c] = [$i, $c];
      if (count($out) >= 200) break;
    }
    return array_values($out);
  }

  /** İşlemi anlık görüntü + otomatik geri yükleme ile çalıştırır. $fn($db) bir sonuç dizisi döner. */
  private function guarded($db, array $shops, $action, callable $fn)
  {
    $snap = $this->npcModel->Snapshot($db, $shops, $action, $this->uid());
    try {
      return $fn($db);
    } catch (\Throwable $e) {
      try { $this->npcModel->Restore($db, $snap, false); } catch (\Throwable $e2) {}
      $this->npcModel->DropSnapshot($db, $snap);
      log_message('error', 'NPC '.$action.': '.$e->getMessage());
      $this->out('error', 'İşlem başarısız, değişiklikler geri alındı: '.$e->getMessage());
    }
  }

  private function parseCount($v, $def = 1)
  {
    $c = (int)$v;
    if ($c <= 0) $c = $def;
    return $c;
  }

  private function validShopFields($vnum, $name, $npcVnum, $oldVnum = null, $db = null)
  {
    if ((int)$vnum < 0 || (int)$vnum > 2147483647) return 'Mağaza ID geçersiz.';
    if ((int)$npcVnum < 0 || (int)$npcVnum > 32767) return 'NPC ID 0 - 32767 arasında olmalı.';
    if (trim((string)$name) === '') return 'Ad boş olamaz.';
    if (strlen($this->latin($name)) > 32) return 'Ad en fazla 32 karakter olabilir.';
    return null;
  }

  // ------------------------------------------------------------------ sayfa
  public function Index()
  {
    if (!IsAllowedViewModule('npcGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/Index",$viewData);
  }

  // ------------------------------------------------------------------ mağaza (kategori) ekle / düzenle / sil
  public function Ekle()
  {
    $this->need('npcEkleyebilsin');
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'vnum'      => ['label' => 'ID',              'rules' => "required|integer"],
      'name'      => ['label' => lang('Genel.adi'), 'rules' => "required"],
      'npc_vnum'  => ['label' => 'NPC',             'rules' => "required|integer"],
    ]);
    if (!$validation->withRequest($this->request)->run()) $this->out('error', $validation->getErrors());
    $db = $this->metin2Db();
    $vnum = (int)$request->getPost('vnum');
    $npcV = (int)$request->getPost('npc_vnum');
    if ($e = $this->validShopFields($vnum, $request->getPost('name'), $npcV)) $this->out('error', $e);
    if ($this->npcModel->Kontrol($vnum, $db)) $this->out('error', lang('NPC.cikti.zatenEkli'));
    if ($npcV > 0 && !$this->npcModel->MobProtoKontrol($npcV, $db)) $this->out('error', lang('Canavar.cikti.canavarYok'));
    $data = ['vnum' => $vnum, 'name' => $this->latin($request->getPost('name')), 'npc_vnum' => $npcV];
    $this->npcModel->Snapshot($db, [$vnum], 'Kategori eklendi: '.$request->getPost('name'), $this->uid());
    if ($this->npcModel->Ekle($data, $db)) {
      LogAdd(lang('NPC.kayit.npcEklendi',[ 'name' => $request->getPost('name') ]),'NPC/Index',$this->uid());
      $this->out('success', lang('NPC.cikti.npcEklendi'));
    }
    $this->out('error', lang('Genel.bilinmeyenHata'));
  }

  public function Detay($id=0)
  {
    $this->need('npcDuzenleyebilsin');
    $db       = $this->metin2Db();
    $kontrol  = $this->npcModel->Kontrol((int)$id,$db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    $returnData['vnum']             = $kontrol->vnum;
    $returnData['name']             = $this->utf($kontrol->name);
    $returnData['npc_vnum']['vnum'] = $kontrol->npc_vnum;
    $returnData['npc_vnum']['name'] = $this->utf($kontrol->locale_name);
    $returnData['item_count']       = $this->npcModel->ShopItemCount((int)$kontrol->vnum, $db);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($returnData, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  /** A1: ID değişirse shop_item.shop_vnum satırları da taşınır. */
  public function Duzenle()
  {
    $this->need('npcDuzenleyebilsin');
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'newVnum'   => ['label' => 'ID',              'rules' => "required|integer"],
      'name'      => ['label' => lang('Genel.adi'), 'rules' => "required"],
      'npc_vnum'  => ['label' => 'NPC',             'rules' => "required|integer"],
      'vnum'      => ['label' => 'ID',              'rules' => "required|integer"],
    ]);
    if (!$validation->withRequest($this->request)->run()) $this->out('error', $validation->getErrors());
    $db      = $this->metin2Db();
    $kontrol = $this->npcModel->Kontrol((int)$request->getPost('vnum'),$db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    $old  = (int)$kontrol->vnum;
    $new  = (int)$request->getPost('newVnum');
    $npcV = (int)$request->getPost('npc_vnum');
    if ($e = $this->validShopFields($new, $request->getPost('name'), $npcV)) $this->out('error', $e);
    if ($npcV > 0 && !$this->npcModel->MobProtoKontrol($npcV, $db)) $this->out('error', lang('Canavar.cikti.canavarYok'));
    if ($new !== $old && $this->npcModel->Kontrol($new, $db)) $this->out('error', 'Bu mağaza ID zaten kullanımda: '.$new);
    $data = ['vnum' => $new, 'name' => $this->latin($request->getPost('name')), 'npc_vnum' => $npcV];
    $moved = 0;
    $this->guarded($db, [$old, $new], 'Kategori düzenlendi: '.$this->npcAd($kontrol), function ($db) use ($old, $new, $data, &$moved) {
      $this->npcModel->Guncelle($data, $old, $db);
      if ($new !== $old) {
        $moved = $this->npcModel->ShopItemCount($old, $db);
        $db->table('shop_item')->where('shop_vnum', $old)->update(['shop_vnum' => $new]);
        if ($this->npcModel->ShopItemCount($old, $db) > 0) throw new \RuntimeException('Eşya satırları yeni ID\'ye taşınamadı');
      }
      return true;
    });
    LogAdd(lang('NPC.kayit.npcDuzenlendi',[ 'name' => $this->npcAd($kontrol) ]),'NPC/Index',$this->uid());
    $this->out('success', lang('NPC.cikti.npcDuzenlendi').($moved ? ' · '.$moved.' eşya yeni ID\'ye taşındı.' : ''));
  }

  /** A1: kategori silinince eşya satırları da silinir (öksüz kalmaz); geri alınabilir. */
  public function Sil()
  {
    $this->need('npcSilebilsin');
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules(['vnum'  => ['rules' => "required"]]);
    if (!$validation->withRequest($this->request)->run()) $this->out('error', $validation->getErrors());
    $db      = $this->metin2Db();
    $kontrol = $this->npcModel->Kontrol((int)$request->getPost('vnum'),$db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    $vnum = (int)$kontrol->vnum;
    $n = $this->npcModel->ShopItemCount($vnum, $db);
    $this->guarded($db, [$vnum], 'Kategori silindi: '.$this->npcAd($kontrol), function ($db) use ($vnum) {
      $db->table('shop_item')->where('shop_vnum', $vnum)->delete();
      $this->npcModel->Sil($vnum, $db);
      return true;
    });
    LogAdd(lang('NPC.kayit.npcSilindi',[ 'name' => $this->npcAd($kontrol) ]),'NPC/Index',$this->uid());
    $this->out('success', lang('NPC.cikti.npcSilindi').($n ? ' · '.$n.' eşya da silindi.' : ''));
  }

  // ------------------------------------------------------------------ sunucuya gönder
  public function SunucuyaGonder()
  {
    $this->needAny(['npcEkleyebilsin', 'npcDuzenleyebilsin']); // A2: salt-görüntüleme yetkisi sunucuya komut gönderemez
    if (!defined('p2pStatus') || (int)p2pStatus !== 1) {
      $this->out('error', 'Oyun sunucusu bağlantısı kapalı (Ayarlar > P2P).');
    }
    $db = $this->metin2Db();
    $warn = [];

    // Eski akış: bekleyen item_proto.gold fiyatı (yalnızca tablo ve kayıt varsa). Güncel fiyatlar shop_item.price'tadır.
    $pending = [];
    try {
      if ($db->query("SHOW TABLES LIKE 'panel_shop_price_pending'")->getNumRows() > 0) {
        foreach ($db->query("SELECT item_vnum, price FROM panel_shop_price_pending ORDER BY item_vnum")->getResult() as $r) {
          $pending[(int)$r->item_vnum] = (int)$r->price;
        }
      }
    } catch (\Throwable $e) { $warn[] = 'bekleyen fiyat tablosu okunamadı'; }

    if ($pending) {
      $items = [];
      foreach ($pending as $v => $p) $items[] = $v.':'.$p;
      $api = $this->controlApiGet('/proto_gold?items='.rawurlencode(implode(',', $items)), 30);
      if (!isset($api['applied']) && empty($api['unchanged'])) {
        $this->out('error', 'Fiyatlar sunucuya yazılamadı: '.($api['error'] ?? 'yanıt yok').' — mağaza gönderimi yapılmadı, tekrar deneyin.');
      }
      $done = array_merge(array_map('intval', array_keys((array)($api['applied'] ?? []))), array_map('intval', (array)($api['unchanged'] ?? [])));
      foreach ($done as $v) {
        if (!isset($pending[$v])) continue;
        try {
          $db->query("UPDATE item_proto SET gold=? WHERE vnum=?", [$pending[$v], $v]);
          $db->query("DELETE FROM panel_shop_price_pending WHERE item_vnum=? AND price=?", [$v, $pending[$v]]);
        } catch (\Throwable $e) { $warn[] = "SQL $v: ".$e->getMessage(); }
      }
      if (!empty($api['not_found'])) $warn[] = 'item_proto.txt içinde yok: '.implode(',', $api['not_found']);
      if (!empty($api['applied'])) {
        $rp = $this->adminSend('p', 'RELOAD');
        if (!$rp['ok']) $this->out('error', 'Fiyat dosyası yazıldı ama proto yenilenemedi ('.$rp['tried'].'). Tekrar deneyin.');
        usleep(800000);
      }
    }

    // Veri kontrolü uyarıları (göndermeyi engellemez)
    try {
      $over = $this->npcModel->OverLimitShops($db, self::SLOT_LIMIT);
      if ($over) $warn[] = count($over).' kategori '.self::SLOT_LIMIT.' eşya sınırını aşıyor (fazlası oyunda görünmez)';
    } catch (\Throwable $e) {}

    $rm = $this->adminSend('m', 'RELOAD');
    if (!$rm['ok']) {
      $this->out('error', 'Sunucuya ulaşılamadı ('.$rm['tried'].'). Kontrol API tüneli (8080), token ve Ayarlar > P2P kanal portlarını kontrol edin.');
    }
    $this->npcModel->MarkSent($db);
    LogAdd('NPC mağazaları sunucuya gönderildi (port '.$rm['port'].')', 'NPC/Index', $this->uid());
    $this->out('success', 'NPC mağazaları sunucuya gönderildi.'.($warn ? ' · UYARI: '.implode(' | ', $warn) : ''));
  }

  /** Oyun sunucusuna komut: merkezi OyunKomut (8080 HTTP tüneli /tunnel + güncel token), gerekirse doğrudan port. */
  private function adminSend($arg, $type)
  {
    $oyun = new \App\Libraries\OyunKomut();
    $r = ($type === 'RELOAD') ? $oyun->Reload($arg) : ['ok' => false, 'port' => 0, 'msg' => 'Desteklenmeyen komut'];
    return ['ok' => !empty($r['ok']), 'port' => (int)($r['port'] ?? 0), 'tried' => (string)($r['msg'] ?? '')];
  }

  /** FreeBSD kontrol API (SERVER_CONTROL_URL = hosting'de VDS:8080) — token başlığı ile HTTP/1.0 GET. */
  private function controlApiGet($path, $timeout = 20)
  {
    $token = defined('SERVER_CONTROL_TOKEN') ? (string)SERVER_CONTROL_TOKEN : '';
    if ($token === '') return ['ok' => false, 'error' => 'SERVER_CONTROL_TOKEN tanımlı değil (Ayarlar > Sunucu)'];
    $base = defined('SERVER_CONTROL_URL') ? rtrim((string)SERVER_CONTROL_URL, '/') : '';
    $u = parse_url($base);
    if (empty($u['host'])) return ['ok' => false, 'error' => 'SERVER_CONTROL_URL tanımlı değil'];
    $host = $u['host'];
    $port = (int)($u['port'] ?? 80);
    $fp = @fsockopen($host, $port, $errno, $errstr, 4);
    if (!$fp) return ['ok' => false, 'error' => "bağlantı kurulamadı $host:$port ($errstr)"];
    stream_set_timeout($fp, $timeout);
    fwrite($fp, "GET {$path} HTTP/1.0\r\nHost: {$host}\r\nX-Control-Token: {$token}\r\nConnection: close\r\n\r\n");
    $raw = '';
    while (!feof($fp)) {
      $c = fread($fp, 8192);
      if ($c === false || $c === '') break;
      $raw .= $c;
    }
    fclose($fp);
    $p = strpos($raw, "\r\n\r\n");
    $status = (int)substr($raw, 9, 3);
    if ($status === 401 || $status === 403) return ['ok' => false, 'error' => 'token reddedildi (HTTP '.$status.')'];
    $j = json_decode($p === false ? '' : substr($raw, $p + 4), true);
    return is_array($j) ? $j : ['ok' => false, 'error' => 'bozuk yanıt'];
  }

  // ------------------------------------------------------------------ ödeme (yang + ek item) çözümleme
  private function resolvePayment($request, $isEdit, $db)
  {
    $items = [];
    for ($i = 1; $i <= 3; $i++) {
      $v = 0; $c = 0;
      if ($isEdit) {
        $v = (int)($request->getPost('edit_extra'.$i.'_vnum') ?: 0);
        $c = (int)($request->getPost('edit_extra'.$i.'_count') ?: 0);
      }
      if ($v <= 0) {
        $v = (int)($request->getPost('extra'.$i.'_vnum') ?: 0);
        $c = (int)($request->getPost('extra'.$i.'_count') ?: 0);
      }
      if ($v <= 0) continue;
      if ($c <= 0) $c = 1;
      if (!$this->npcModel->ItemProtoKontrol($v)) {
        return ['yang' => 0, 'items' => [], 'error' => 'Ek item item_proto içinde yok: '.$v];
      }
      $items[$v] = ($items[$v] ?? 0) + $c;
    }
    $out = [];
    foreach ($items as $v => $c) $out[] = [(int)$v, (int)min($c, 65535)];
    $yang = (int)($request->getPost('price') ?: $request->getPost('add_price') ?: 0);
    if ($yang < 0 || $yang > 2000000000000) return ['yang' => 0, 'items' => [], 'error' => 'Yang tutarı geçersiz.'];
    return ['yang' => max(0, $yang), 'items' => $out, 'error' => null];
  }

  /**
   *  - Tek ek eşya ve yang yok -> price_type = eşya, price = adet (eski istemci de gösterir)
   *  - Diğer durumlar          -> price_type = 0, price = yang, extra1..3 = eşyalar
   */
  private function paymentFields(array $pay, $db, $defaultTotal = -1)
  {
    $f = ['price_type' => 0, 'price' => (int)$pay['yang']];
    if (!$pay['items'] && $defaultTotal >= 0 && (int)$pay['yang'] === $defaultTotal) $f['price'] = 0;
    for ($i = 1; $i <= 3; $i++) { $f['extra'.$i.'_vnum'] = 0; $f['extra'.$i.'_count'] = 0; }
    $items = $pay['items'];
    if (count($items) === 1 && (int)$pay['yang'] === 0) {
      $f['price_type'] = $items[0][0];
      $f['price'] = $items[0][1];
      return $f;
    }
    foreach (array_values($items) as $k => $it) {
      $f['extra'.($k + 1).'_vnum'] = $it[0];
      $f['extra'.($k + 1).'_count'] = $it[1];
    }
    return $f;
  }

  private function paymentSummary(array $pay)
  {
    $p = [];
    if ($pay['yang'] > 0) $p[] = number_format($pay['yang'], 0, ',', '.').' Yang';
    foreach ($pay['items'] as $it) $p[] = $it[1].'x #'.$it[0];
    return $p ? ' · Ödeme: '.implode(' + ', $p) : '';
  }

  /** A3: yazılan satırı geri okuyup beklenen fiyat/ödeme alanlarıyla karşılaştırır. */
  private function verifyRow($db, $shop, $item, $count, array $expect)
  {
    $row = $this->npcModel->EsyaKontrol($shop, $item, $count, $db);
    if (!$row) return 'Kayıt doğrulanamadı: satır bulunamadı.';
    foreach ($expect as $k => $v) {
      if (!property_exists($row, $k)) continue; // kolon yoksa zaten yazılmamıştır
      if ((int)$row->$k !== (int)$v) return 'Kayıt doğrulanamadı: '.$k.' beklenen '.(int)$v.', veritabanında '.(int)$row->$k.'.';
    }
    return null;
  }

  private function checkCount($count)
  {
    if ($count < 1 || $count > self::MAX_COUNT) return 'Adet 1 - '.self::MAX_COUNT.' arasında olmalı.';
    return null;
  }

  // ------------------------------------------------------------------ eşya ekle / düzenle / sil
  public function EsyaEkle()
  {
    $this->need('npcDuzenleyebilsin');
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'item_vnum' => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'     => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'shop_vnum' => ['rules' => "required"],
    ]);
    if (!$validation->withRequest($this->request)->run()) $this->out('error', $validation->getErrors());
    $db      = $this->metin2Db();
    $kontrol = $this->npcModel->Kontrol((int)$request->getPost('shop_vnum'),$db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    $esya = $this->npcModel->ItemProtoKontrol((int)$request->getPost('item_vnum'));
    if (!$esya) $this->out('error', lang('Esya.cikti.esyaYok'));
    $count = (int)$request->getPost('count');
    if ($e = $this->checkCount($count)) $this->out('error', $e);
    if ($this->npcModel->EsyaKontrol($kontrol->vnum,$esya->vnum,$count,$db)) $this->out('error', lang('NPC.cikti.esyaZatenEkli'));
    if ($this->npcModel->ShopItemCount((int)$kontrol->vnum, $db) >= self::SLOT_LIMIT) {
      $this->out('error', 'Bu kategori dolu (en fazla '.self::SLOT_LIMIT.' eşya). Başka kategori kullanın.');
    }
    $pay = $this->resolvePayment($request, false, $db);
    if (!empty($pay['error'])) $this->out('error', $pay['error']);
    $data = array_merge(
      ['shop_vnum' => (int)$kontrol->vnum, 'item_vnum' => (int)$esya->vnum, 'count' => $count],
      $this->paymentFields($pay, $db, (int)($esya->gold ?? 0) * $count)
    );
    $name = $this->utf($esya->locale_name);
    $err = null;
    $this->guarded($db, [(int)$kontrol->vnum], 'Eşya eklendi: '.$name, function ($db) use ($data, &$err) {
      $this->npcModel->ItemInsert($data, $db);
      $err = $this->verifyRow($db, $data['shop_vnum'], $data['item_vnum'], $data['count'], ['price' => $data['price'], 'price_type' => $data['price_type'],
        'extra1_vnum' => $data['extra1_vnum'], 'extra1_count' => $data['extra1_count'], 'extra2_vnum' => $data['extra2_vnum'], 'extra2_count' => $data['extra2_count'],
        'extra3_vnum' => $data['extra3_vnum'], 'extra3_count' => $data['extra3_count']]);
      if ($err) throw new \RuntimeException($err);
      return true;
    });
    LogAdd(lang('NPC.kayit.esyaEklendi',['name' => $this->npcAd($kontrol), 'item' => $name]),'NPC/Index',$this->uid());
    $this->out('success', lang('NPC.cikti.esyaEklendi').$this->paymentSummary($pay));
  }

  public function EsyaGuncelle()
  {
    $this->need('npcDuzenleyebilsin');
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'edit_item_vnum'  => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'edit_count'      => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'shop_vnum'       => ['rules' => "required"],
    ]);
    if (!$validation->withRequest($this->request)->run()) $this->out('error', $validation->getErrors());
    $db      = $this->metin2Db();
    $kontrol = $this->npcModel->EsyaKontrol((int)$request->getPost('shop_vnum'),(int)$request->getPost('edit_item_vnum'),(int)$request->getPost('edit_count'),$db);
    if (!$kontrol) $this->out('error', lang('Esya.cikti.esyaYok'));
    $pay = $this->resolvePayment($request, true, $db);
    if (!empty($pay['error'])) $this->out('error', $pay['error']);

    $newItem  = (int)($request->getPost('new_item_vnum') ?: $kontrol->item_vnum);
    $newCount = (int)($request->getPost('new_count') ?: $kontrol->count);
    if ($e = $this->checkCount($newCount)) $this->out('error', $e);
    $itemDegisti = $newItem !== (int)$kontrol->item_vnum;
    if (($itemDegisti || $newCount !== (int)$kontrol->count)
        && $this->npcModel->EsyaKontrol($kontrol->shop_vnum, $newItem, $newCount, $db)) {
      $this->out('error', lang('NPC.cikti.esyaZatenEkli'));
    }
    $npcKontrol  = $this->npcModel->Kontrol($kontrol->shop_vnum,$db);
    $esyaKontrol = $this->npcModel->ItemProtoKontrol($newItem);
    if (!$esyaKontrol) $this->out('error', lang('Esya.cikti.esyaYok'));

    $data = ['count' => $newCount];
    if ($itemDegisti) $data['item_vnum'] = $newItem;
    $data = array_merge($data, $this->paymentFields($pay, $db, (int)($esyaKontrol->gold ?? 0) * $newCount));
    $shop = (int)$kontrol->shop_vnum;
    $name = $this->utf($esyaKontrol->locale_name);
    $this->guarded($db, [$shop], 'Eşya düzenlendi: '.$name, function ($db) use ($data, $kontrol, $newItem, $newCount, $shop) {
      $this->npcModel->EsyaGuncelle($data, $kontrol->shop_vnum, $kontrol->item_vnum, $kontrol->count, $db);
      $err = $this->verifyRow($db, $shop, $newItem, $newCount, [
        'price' => $data['price'], 'price_type' => $data['price_type'],
        'extra1_vnum' => $data['extra1_vnum'], 'extra1_count' => $data['extra1_count'], 'extra2_vnum' => $data['extra2_vnum'],
        'extra2_count' => $data['extra2_count'], 'extra3_vnum' => $data['extra3_vnum'], 'extra3_count' => $data['extra3_count']]);
      if ($err) throw new \RuntimeException($err);
      return true;
    });
    LogAdd(lang('NPC.kayit.esyaDuzenlendi',['name' => $this->npcAd($npcKontrol, $kontrol->shop_vnum), 'item' => $name]),'NPC/Index',$this->uid());
    $this->out('success', lang('NPC.cikti.esyaDuzenlendi').$this->paymentSummary($pay));
  }

  public function EsyaSil()
  {
    $this->need('npcDuzenleyebilsin');
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'item_vnum'   => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'       => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'shop_vnum'   => ['rules' => "required"],
    ]);
    if (!$validation->withRequest($this->request)->run()) $this->out('error', $validation->getErrors());
    $db      = $this->metin2Db();
    $kontrol = $this->npcModel->EsyaKontrol((int)$request->getPost('shop_vnum'),(int)$request->getPost('item_vnum'),(int)$request->getPost('count'),$db);
    if (!$kontrol) $this->out('error', lang('Esya.cikti.esyaYok'));
    $npcKontrol  = $this->npcModel->Kontrol($kontrol->shop_vnum,$db);
    $esyaKontrol = $this->npcModel->ItemProtoKontrol((int)$kontrol->item_vnum);
    $name = $this->utf($esyaKontrol->locale_name ?? $kontrol->item_vnum);
    $this->guarded($db, [(int)$kontrol->shop_vnum], 'Eşya silindi: '.$name, function ($db) use ($kontrol) {
      $this->npcModel->EsyaSil($kontrol->shop_vnum,$kontrol->item_vnum,$kontrol->count,$db);
      return true;
    });
    LogAdd(lang('NPC.kayit.esyaSilindi',['name' => $this->npcAd($npcKontrol, $kontrol->shop_vnum), 'item' => $name]),'NPC/Index',$this->uid());
    $this->out('success', lang('NPC.cikti.esyaSilindi'));
  }

  // ------------------------------------------------------------------ B4: toplu işlem
  public function Toplu()
  {
    $this->need('npcDuzenleyebilsin');
    $request = \Config\Services::request();
    $shop    = (int)$request->getPost('shop_vnum');
    $action  = (string)$request->getPost('action');
    $value   = (float)str_replace(',', '.', (string)$request->getPost('value'));
    $sel     = $this->postedItems($request);
    $db      = $this->metin2Db();
    $kontrol = $this->npcModel->Kontrol($shop, $db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    if (!$sel) $this->out('error', 'Önce eşya seçin.');
    if ($action === 'delete') $this->need('npcDuzenleyebilsin');
    if (!in_array($action, ['delete', 'yang', 'yuzde', 'adet'], true)) $this->out('error', 'Geçersiz işlem.');
    if ($action === 'yang' && ($value < 0 || $value > 2000000000000)) $this->out('error', 'Yang tutarı geçersiz.');
    if ($action === 'yuzde' && ($value < -99 || $value > 1000)) $this->out('error', 'Yüzde -99 ile 1000 arasında olmalı.');
    if ($action === 'adet' && ($e = $this->checkCount((int)$value))) $this->out('error', $e);

    $rows = [];
    foreach ($sel as $s) {
      $r = $this->npcModel->EsyaKontrol($shop, $s[0], $s[1], $db);
      if ($r) $rows[] = $r;
    }
    if (!$rows) $this->out('error', 'Seçilen eşyalar bulunamadı.');
    $ok = 0; $skip = [];
    $this->guarded($db, [$shop], 'Toplu '.$action.' ('.count($rows).' eşya)', function ($db) use ($rows, $action, $value, $shop, &$ok, &$skip) {
      $taken = []; // adet değişiminde aynı (eşya,adet) çakışmasını önle
      foreach ($rows as $r) {
        $iv = (int)$r->item_vnum; $cn = (int)$r->count;
        if ($action === 'delete') {
          $this->npcModel->EsyaSil($shop, $iv, $cn, $db); $ok++; continue;
        }
        if ($action === 'adet') {
          $nc = (int)$value;
          if ($nc === $cn) { $skip[] = $iv.': adet zaten '.$nc; continue; }
          $key = $iv.'|'.$nc;
          if (isset($taken[$key]) || $this->npcModel->EsyaKontrol($shop, $iv, $nc, $db)) { $skip[] = $iv.': '.$nc.' adetli satır zaten var'; continue; }
          $taken[$key] = true;
          $this->npcModel->EsyaGuncelle(['count' => $nc], $shop, $iv, $cn, $db); $ok++; continue;
        }
        // yang / yüzde: tek-eşya takas (price_type>0) satırlarının "price"ı adettir, dokunma
        if ((int)$r->price_type > 0) { $skip[] = $iv.': eşya karşılıklı satır'; continue; }
        if ($action === 'yang') {
          $new = (int)round($value);
        } else {
          $proto = $this->npcModel->ItemProtoKontrol($iv);
          $base = (int)$r->price > 0 ? (int)$r->price : (int)($proto->gold ?? 0) * max(1, $cn);
          if ($base <= 0) { $skip[] = $iv.': taban fiyat yok'; continue; }
          $new = max(1, (int)round($base * (1 + $value / 100)));
        }
        $this->npcModel->EsyaGuncelle(['price' => $new], $shop, $iv, $cn, $db); $ok++;
      }
      return true;
    });
    $labels = ['delete' => 'silindi', 'yang' => 'fiyatı güncellendi', 'yuzde' => 'fiyatı güncellendi', 'adet' => 'adedi güncellendi'];
    LogAdd('NPC toplu işlem: '.$this->npcAd($kontrol).' · '.$ok.' eşya '.$labels[$action], 'NPC/Index', $this->uid());
    $this->out('success', $ok.' eşya '.$labels[$action].'.'.($skip ? ' Atlanan: '.count($skip).' ('.implode('; ', array_slice($skip, 0, 5)).')' : ''));
  }

  // ------------------------------------------------------------------ B5: kopyala / taşı
  public function Tasi()
  {
    $this->need('npcDuzenleyebilsin');
    $request = \Config\Services::request();
    $from = (int)$request->getPost('from_shop');
    $to   = (int)$request->getPost('to_shop');
    $mode = $request->getPost('mode') === 'move' ? 'move' : 'copy';
    $sel  = $this->postedItems($request);
    $db   = $this->metin2Db();
    if ($from === $to) $this->out('error', 'Kaynak ve hedef kategori aynı.');
    $kf = $this->npcModel->Kontrol($from, $db); $kt = $this->npcModel->Kontrol($to, $db);
    if (!$kf || !$kt) $this->out('error', lang('NPC.cikti.npcYok'));
    $rows = [];
    if ($sel) { foreach ($sel as $s) { $r = $this->npcModel->EsyaKontrol($from, $s[0], $s[1], $db); if ($r) $rows[] = $r; } }
    else { $rows = $db->table('shop_item')->where('shop_vnum', $from)->get()->getResult(); }
    if (!$rows) $this->out('error', 'Aktarılacak eşya yok.');
    $moved = 0; $skip = 0; $full = 0;
    $this->guarded($db, [$from, $to], ($mode === 'move' ? 'Eşyalar taşındı' : 'Eşyalar kopyalandı').' → '.$to, function ($db) use ($rows, $from, $to, $mode, &$moved, &$skip, &$full) {
      $have = $this->npcModel->ShopItemCount($to, $db);
      foreach ($rows as $r) {
        if ($this->npcModel->EsyaKontrol($to, $r->item_vnum, $r->count, $db)) { $skip++; continue; }
        if ($have >= self::SLOT_LIMIT) { $full++; continue; }
        $data = (array)$r; $data['shop_vnum'] = $to;
        $this->npcModel->ItemInsert($data, $db);
        $have++; $moved++;
        if ($mode === 'move') $this->npcModel->EsyaSil($from, $r->item_vnum, $r->count, $db);
      }
      return true;
    });
    LogAdd('NPC '.($mode === 'move' ? 'taşıma' : 'kopyalama').': '.$this->npcAd($kf).' → '.$this->npcAd($kt).' · '.$moved.' eşya', 'NPC/Index', $this->uid());
    $msg = $moved.' eşya '.($mode === 'move' ? 'taşındı' : 'kopyalandı').'.';
    if ($skip) $msg .= ' '.$skip.' eşya hedefte zaten var (atlandı).';
    if ($full) $msg .= ' '.$full.' eşya hedef kategori dolu olduğu için aktarılmadı.';
    $this->out($moved ? 'success' : 'error', $msg);
  }

  public function KategoriKopyala()
  {
    $this->need('npcEkleyebilsin');
    $this->need('npcDuzenleyebilsin');
    $request = \Config\Services::request();
    $from = (int)$request->getPost('from_shop');
    $db   = $this->metin2Db();
    $kf   = $this->npcModel->Kontrol($from, $db);
    if (!$kf) $this->out('error', lang('NPC.cikti.npcYok'));
    $new  = (int)$request->getPost('new_vnum');
    if ($new <= 0) $new = $this->npcModel->NextShopVnum($db);
    $npcV = $request->getPost('npc_vnum') !== null && $request->getPost('npc_vnum') !== '' ? (int)$request->getPost('npc_vnum') : (int)$kf->npc_vnum;
    $name = trim((string)$request->getPost('name')) !== '' ? trim((string)$request->getPost('name')) : $this->utf($kf->name).' (kopya)';
    if ($e = $this->validShopFields($new, $name, $npcV)) $this->out('error', $e);
    if ($this->npcModel->Kontrol($new, $db)) $this->out('error', 'Bu mağaza ID zaten kullanımda: '.$new);
    if ($npcV > 0 && !$this->npcModel->MobProtoKontrol($npcV, $db)) $this->out('error', lang('Canavar.cikti.canavarYok'));
    $n = 0;
    $this->guarded($db, [$new], 'Kategori kopyalandı: '.$name, function ($db) use ($from, $new, $name, $npcV, &$n) {
      $this->npcModel->Ekle(['vnum' => $new, 'name' => $this->latin($name), 'npc_vnum' => $npcV], $db);
      foreach ($db->table('shop_item')->where('shop_vnum', $from)->get()->getResult() as $r) {
        if ($n >= self::SLOT_LIMIT) break;
        $d = (array)$r; $d['shop_vnum'] = $new;
        $this->npcModel->ItemInsert($d, $db); $n++;
      }
      return true;
    });
    LogAdd('NPC kategori kopyalandı: '.$this->npcAd($kf).' → '.$name, 'NPC/Index', $this->uid());
    $this->out('success', 'Kategori kopyalandı (#'.$new.', '.$n.' eşya).', ['shop_vnum' => $new]);
  }

  // ------------------------------------------------------------------ B7: toplu VNUM ekleme
  /** Satır: "vnum [adet [yang]]" (boşluk, virgül, noktalı virgül veya sekme ile). # ile başlayan satırlar yorumdur. */
  private function parseVnumLines($text)
  {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$text) as $ln) {
      $ln = trim($ln);
      if ($ln === '' || $ln[0] === '#') continue;
      $t = preg_split('/[\s,;]+/', $ln, -1, PREG_SPLIT_NO_EMPTY);
      if (!$t) continue;
      $v = (int)$t[0];
      $out[] = ['line' => $ln, 'vnum' => $v, 'count' => isset($t[1]) ? (int)$t[1] : 1, 'yang' => isset($t[2]) ? (int)$t[2] : 0, 'ok' => $v > 0 && ctype_digit($t[0])];
      if (count($out) >= 200) break;
    }
    return $out;
  }

  public function TopluEkle()
  {
    $this->need('npcDuzenleyebilsin');
    $request = \Config\Services::request();
    $shop = (int)$request->getPost('shop_vnum');
    $dry  = (string)$request->getPost('onizleme') === '1';
    $db   = $this->metin2Db();
    $kontrol = $this->npcModel->Kontrol($shop, $db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    $lines = $this->parseVnumLines($request->getPost('lines'));
    if (!$lines) $this->out('error', 'Eklenecek VNUM yok.');
    $have = $this->npcModel->ShopItemCount($shop, $db);
    $info = $this->npcModel->ItemInfoBatch(array_map(function ($l) { return $l['vnum']; }, $lines));
    $res = []; $add = [];
    $seen = [];
    foreach ($lines as $l) {
      $st = 'ok'; $msg = '';
      $v = $l['vnum'];
      if (!$l['ok']) { $st = 'hata'; $msg = 'Geçersiz VNUM'; }
      elseif (!isset($info[$v])) { $st = 'hata'; $msg = 'item_proto içinde yok'; }
      elseif (($e = $this->checkCount($l['count']))) { $st = 'hata'; $msg = $e; }
      elseif ($l['yang'] < 0 || $l['yang'] > 2000000000000) { $st = 'hata'; $msg = 'Yang geçersiz'; }
      elseif (isset($seen[$v.'|'.$l['count']]) || $this->npcModel->EsyaKontrol($shop, $v, $l['count'], $db)) { $st = 'atla'; $msg = 'Zaten ekli'; }
      elseif ($have + count($add) >= self::SLOT_LIMIT) { $st = 'hata'; $msg = 'Kategori dolu ('.self::SLOT_LIMIT.')'; }
      if ($st === 'ok') { $seen[$v.'|'.$l['count']] = 1; $add[] = $l; }
      $res[] = ['line' => $l['line'], 'vnum' => $v, 'count' => $l['count'], 'yang' => $l['yang'], 'status' => $st, 'message' => $msg,
        'name' => $info[$v]['name'] ?? '', 'icon' => $info[$v]['icon'] ?? ''];
    }
    if ($dry) {
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['type' => 'success', 'success' => count($add).' eşya eklenebilir', 'rows' => $res, 'free' => max(0, self::SLOT_LIMIT - $have)], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
      exit;
    }
    if (!$add) $this->out('error', 'Eklenebilir eşya yok.', ['rows' => $res]);
    $this->guarded($db, [$shop], 'Toplu VNUM eklendi ('.count($add).')', function ($db) use ($add, $shop, $info) {
      foreach ($add as $l) {
        $gold = (int)($info[$l['vnum']]['gold'] ?? 0);
        $pay = ['yang' => $l['yang'], 'items' => []];
        $f = $this->paymentFields($pay, $db, $gold * $l['count']);
        $this->npcModel->ItemInsert(array_merge(['shop_vnum' => $shop, 'item_vnum' => $l['vnum'], 'count' => $l['count']], $f), $db);
      }
      return true;
    });
    LogAdd('NPC toplu VNUM ekleme: '.$this->npcAd($kontrol).' · '.count($add).' eşya', 'NPC/Index', $this->uid());
    $this->out('success', count($add).' eşya eklendi.', ['rows' => $res]);
  }

  /** B7: seçici/önizleme için eşya adı + ikon (GET v=1,2,3) */
  public function EsyaBilgi()
  {
    $this->need('npcGorebilsin');
    $raw = (string)service('request')->getGet('v');
    $ids = array_filter(array_map('intval', explode(',', $raw)));
    $ids = array_slice(array_values(array_unique($ids)), 0, 100);
    return $this->jsonBody(['ok' => true, 'items' => (object)$this->npcModel->ItemInfoBatch($ids)]);
  }

  // ------------------------------------------------------------------ B6: şablonlar
  public function SablonListe()
  {
    $this->need('npcGorebilsin');
    $db = $this->metin2Db();
    return $this->jsonBody(['ok' => true, 'templates' => $this->npcModel->TemplateList($db)]);
  }

  public function SablonKaydet()
  {
    $this->need('npcDuzenleyebilsin');
    $request = \Config\Services::request();
    $shop = (int)$request->getPost('shop_vnum');
    $name = trim((string)$request->getPost('name'));
    $db   = $this->metin2Db();
    if (!$this->npcModel->Kontrol($shop, $db)) $this->out('error', lang('NPC.cikti.npcYok'));
    if ($name === '' || mb_strlen($name) > 80) $this->out('error', 'Şablon adı 1-80 karakter olmalı.');
    $rows = $db->table('shop_item')->where('shop_vnum', $shop)->get()->getResultArray();
    if (!$rows) $this->out('error', 'Kategoride eşya yok.');
    foreach ($rows as &$r) unset($r['shop_vnum']);
    $id = $this->npcModel->TemplateSave($db, $name, trim((string)$request->getPost('note')), $rows, $this->uid());
    LogAdd('NPC şablonu kaydedildi: '.$name, 'NPC/Index', $this->uid());
    $this->out('success', 'Şablon kaydedildi ('.count($rows).' eşya).', ['id' => $id]);
  }

  public function SablonUygula()
  {
    $this->need('npcDuzenleyebilsin');
    $request = \Config\Services::request();
    $tid  = (int)$request->getPost('template_id');
    $shop = (int)$request->getPost('shop_vnum');
    $mode = $request->getPost('mode') === 'replace' ? 'replace' : 'append';
    $db   = $this->metin2Db();
    $kontrol = $this->npcModel->Kontrol($shop, $db);
    if (!$kontrol) $this->out('error', lang('NPC.cikti.npcYok'));
    $tpl = $this->npcModel->TemplateGet($db, $tid);
    if (!$tpl) $this->out('error', 'Şablon bulunamadı.');
    $rows = $tpl['rows'];
    if ($mode === 'replace' && count($rows) > self::SLOT_LIMIT) $this->out('error', 'Şablon '.self::SLOT_LIMIT.' eşyayı aşıyor.');
    $added = 0; $skip = 0; $full = 0;
    $this->guarded($db, [$shop], 'Şablon uygulandı: '.$tpl['name'], function ($db) use ($rows, $shop, $mode, &$added, &$skip, &$full) {
      if ($mode === 'replace') $db->table('shop_item')->where('shop_vnum', $shop)->delete();
      $have = $this->npcModel->ShopItemCount($shop, $db);
      foreach ($rows as $r) {
        if ($this->npcModel->EsyaKontrol($shop, $r['item_vnum'], $r['count'], $db)) { $skip++; continue; }
        if ($have >= self::SLOT_LIMIT) { $full++; continue; }
        $r['shop_vnum'] = $shop;
        $this->npcModel->ItemInsert($r, $db); $have++; $added++;
      }
      return true;
    });
    LogAdd('NPC şablon uygulandı: '.$tpl['name'].' → '.$this->npcAd($kontrol), 'NPC/Index', $this->uid());
    $msg = $added.' eşya eklendi.';
    if ($skip) $msg .= ' '.$skip.' eşya zaten vardı.';
    if ($full) $msg .= ' '.$full.' eşya kategori dolu olduğu için eklenmedi.';
    $this->out('success', $msg);
  }

  public function SablonSil()
  {
    $this->need('npcSilebilsin');
    $db = $this->metin2Db();
    $id = (int)\Config\Services::request()->getPost('template_id');
    if (!$this->npcModel->TemplateGet($db, $id)) $this->out('error', 'Şablon bulunamadı.');
    $this->npcModel->TemplateDelete($db, $id);
    $this->out('success', 'Şablon silindi.');
  }

  // ------------------------------------------------------------------ B8: geri al
  public function GeriAl()
  {
    $this->need('npcDuzenleyebilsin');
    $db = $this->metin2Db();
    $last = $this->npcModel->LastUndo($db);
    if (!$last) $this->out('error', 'Geri alınacak değişiklik yok.');
    $this->npcModel->Restore($db, (int)$last->id, true);
    $act = $this->utf($last->action);
    LogAdd('NPC değişikliği geri alındı: '.$act, 'NPC/Index', $this->uid());
    $this->out('success', 'Geri alındı: '.$act, ['shop_vnum' => (int)$last->shop_vnum]);
  }

  // ------------------------------------------------------------------ A4: veri kontrolü
  public function Tara()
  {
    $this->need('npcGorebilsin');
    $db = $this->metin2Db();
    try {
      $r = $this->npcModel->Scan($db, self::SLOT_LIMIT);
    } catch (\Throwable $e) {
      return $this->jsonBody(['ok' => false, 'error' => $e->getMessage()]);
    }
    $r['ok'] = true;
    $r['limit'] = self::SLOT_LIMIT;
    $r['can_fix'] = IsAllowedViewModule('npcSilebilsin');
    $tok = defined('SERVER_CONTROL_TOKEN') ? (string)SERVER_CONTROL_TOKEN : '';
    $r['connection'] = [
      'p2p'   => defined('p2pStatus') && (int)p2pStatus === 1,
      'token' => $tok !== '',
      'url'   => defined('SERVER_CONTROL_URL') && (string)SERVER_CONTROL_URL !== '',
    ];
    return $this->jsonBody($r);
  }

  public function TaraDuzelt()
  {
    $this->need('npcSilebilsin');
    $act = (string)\Config\Services::request()->getPost('action');
    $db  = $this->metin2Db();
    if (!in_array($act, ['orphans', 'bad_items'], true)) $this->out('error', 'Geçersiz işlem.');
    $scan = $this->npcModel->Scan($db, self::SLOT_LIMIT);
    $n = 0;
    if ($act === 'orphans') {
      $shops = array_map(function ($o) { return (int)$o['shop_vnum']; }, $scan['orphans']);
      if (!$shops) $this->out('success', 'Öksüz eşya yok.');
      $this->guarded($db, $shops, 'Öksüz eşyalar silindi', function ($db) use ($shops, &$n) {
        foreach ($shops as $sv) { $n += $this->npcModel->ShopItemCount($sv, $db); $db->table('shop_item')->where('shop_vnum', $sv)->delete(); }
        return true;
      });
    } else {
      $rows = $scan['bad_items'];
      if (!$rows) $this->out('success', 'Geçersiz eşya yok.');
      $shops = array_values(array_unique(array_map(function ($o) { return (int)$o['shop_vnum']; }, $rows)));
      $this->guarded($db, $shops, 'Geçersiz eşyalar silindi', function ($db) use ($rows, &$n) {
        foreach ($rows as $o) { $this->npcModel->EsyaSil($o['shop_vnum'], $o['item_vnum'], $o['count'], $db); $n++; }
        return true;
      });
    }
    LogAdd('NPC veri kontrolü düzeltmesi ('.$act.'): '.$n.' satır silindi', 'NPC/Index', $this->uid());
    $this->out('success', $n.' satır silindi.');
  }

  // ------------------------------------------------------------------ okuma uçları
  public function ItemFiyat($item_vnum = 0)
  {
    $this->need('npcGorebilsin');
    $item_vnum = (int)$item_vnum;
    $gold = 0;
    try {
      $row = $this->npcModel->ItemProtoKontrol($item_vnum);
      if ($row) $gold = (int)($row->gold ?? 0);
    } catch (\Throwable $e) {}
    return $this->jsonBody(['ok' => true, 'vnum' => $item_vnum, 'gold' => $gold, 'price' => $gold, 'src' => $gold > 0 ? 'gold' : 'none']);
  }

  public function ItemIkon($item_vnum = 0)
  {
    $this->need('npcGorebilsin');
    helper('npci');
    $item_vnum = (int)$item_vnum;
    return $this->response->setJSON(array('ok' => true, 'vnum' => $item_vnum, 'url' => npc_item_icon_url($item_vnum)));
  }

  public function Kategoriler()
  {
    $this->need('npcGorebilsin');
    $npc = (int)service('request')->getGet('npc_vnum');
    if ($npc <= 0) return $this->response->setJSON(['ok'=>false,'error'=>'npc_vnum']);
    $db = $this->metin2Db();
    $rows = $db->query("SELECT s.vnum, s.name, COUNT(si.item_vnum) AS c, MIN(si.item_vnum) AS icon_item
      FROM shop s LEFT JOIN shop_item si ON si.shop_vnum = s.vnum WHERE s.npc_vnum = ? GROUP BY s.vnum, s.name ORDER BY s.vnum", [$npc])->getResultArray();
    $out = [];
    foreach ($rows as $s) $out[] = ['shop_vnum' => (int)$s['vnum'], 'name' => $this->utf($s['name']), 'item_count' => (int)$s['c'], 'icon_item' => (int)$s['icon_item']];
    return $this->jsonBody(['ok' => true, 'npc_vnum' => $npc, 'face' => base_url('assets/img/npc/'.$npc.'.png'), 'categories' => $out]);
  }

  /** Kartlar + B9 üst özet + B8 rozet/geri al bilgisi */
  public function NpcKartlar()
  {
    if (!IsAllowedViewModule('npcGorebilsin')) {
      return $this->response->setJSON(['ok' => false, 'error' => 'Yetkin yok']);
    }
    try {
      $db = $this->metin2Db();
      $rows = $db->query(
        "SELECT s.vnum, s.name, s.npc_vnum, COUNT(si.item_vnum) AS item_count, MIN(si.item_vnum) AS icon_item
         FROM shop s LEFT JOIN shop_item si ON si.shop_vnum = s.vnum
         GROUP BY s.vnum, s.name, s.npc_vnum ORDER BY s.npc_vnum ASC, s.vnum ASC"
      )->getResultArray();
      $ids = array();
      foreach ($rows as $s) { $ids[(int)$s['npc_vnum']] = 1; }
      $names = array();
      if ($ids) {
        $list = implode(',', array_map('intval', array_keys($ids)));
        foreach ($db->query("SELECT vnum, locale_name FROM mob_proto WHERE vnum IN ({$list})")->getResultArray() as $m) {
          $names[(int)$m['vnum']] = $this->utf($m['locale_name'] ?? '');
        }
      }
      $groups = array();
      $stats = ['npc' => 0, 'categories' => 0, 'items' => 0, 'empty' => 0, 'full' => 0, 'over' => 0];
      foreach ($rows as $s) {
        $npc = max(0, (int)$s['npc_vnum']);
        if (!isset($groups[$npc])) {
          $shopName = $this->utf($s['name'] ?? '');
          $name = $npc === 0 ? 'NPC bağlı değil' : (isset($names[$npc]) ? $names[$npc] : '');
          if ($name === '' && $shopName !== '') {
            $parts = preg_split('/\s+/', $shopName);
            $name = (is_array($parts) && isset($parts[0]) && $parts[0] !== '') ? $parts[0] : $shopName;
          }
          if ($name === '') $name = 'NPC '.$npc;
          $groups[$npc] = array('npc_vnum' => $npc, 'name' => $name, 'face' => $npc > 0 ? base_url('assets/img/npc/'.$npc.'.png') : '',
            'categories' => array(), 'category_count' => 0, 'item_count' => 0, 'max_fill' => 0);
        }
        $ic = (int)$s['item_count'];
        $groups[$npc]['categories'][] = array('shop_vnum' => (int)$s['vnum'], 'name' => $this->utf($s['name'] ?? ''), 'item_count' => $ic, 'icon_item' => (int)($s['icon_item'] ?? 0));
        $groups[$npc]['category_count']++;
        $groups[$npc]['item_count'] += $ic;
        $groups[$npc]['max_fill'] = max($groups[$npc]['max_fill'], $ic);
        $stats['categories']++; $stats['items'] += $ic;
        if ($ic === 0) $stats['empty']++;
        if ($ic >= self::SLOT_LIMIT) $stats['full']++;
        if ($ic > self::SLOT_LIMIT) $stats['over']++;
      }
      $stats['npc'] = count(array_filter(array_keys($groups)));
      $dirty = 0; $undo = null;
      try {
        $dirty = $this->npcModel->DirtyCount($db);
        $u = $this->npcModel->LastUndo($db);
        if ($u) $undo = ['id' => (int)$u->id, 'action' => $this->utf($u->action), 'shop_vnum' => (int)$u->shop_vnum, 'at' => $u->created_at];
      } catch (\Throwable $e) {}
      return $this->jsonBody(array('ok' => true, 'npcs' => array_values($groups), 'stats' => $stats, 'dirty' => $dirty, 'undo' => $undo, 'limit' => self::SLOT_LIMIT));
    } catch (\Throwable $e) {
      return $this->jsonBody(array('ok' => false, 'error' => $e->getMessage()));
    }
  }

  /** Bir kategorinin eşyaları — slot sırası oyundaki yükleme sırasıdır (item_vnum ASC). */
  public function NpcEsyaListe()
  {
    if (!IsAllowedViewModule('npcGorebilsin')) {
      return $this->response->setJSON(['ok'=>false,'items'=>[],'error'=>'Yetkin yok']);
    }
    try {
      $shop = (int) service('request')->getGet('shop_vnum');
      if ($shop <= 0) return $this->response->setJSON(['ok'=>false,'items'=>[],'error'=>'shop_vnum']);
      $db = $this->metin2Db();
      $rows = $db->query(
        "SELECT si.shop_vnum, si.item_vnum, si.count, si.price AS shop_price, si.price_type,
                si.extra1_vnum, si.extra1_count, si.extra2_vnum, si.extra2_count, si.extra3_vnum, si.extra3_count,
                IFNULL(ip.gold,0) AS proto_gold
         FROM shop_item si LEFT JOIN item_proto ip ON ip.vnum = si.item_vnum
         WHERE si.shop_vnum = ? ORDER BY si.item_vnum ASC, si.count ASC", [$shop]
      )->getResult();
      foreach ($rows as $ri => $rr) $rows[$ri] = $this->npcModel->MapPriceTypeToExtras($rr);
      // tek sorguda ad + ikon
      $vn = [];
      foreach ($rows as $r) {
        $vn[(int)$r->item_vnum] = 1;
        for ($ei = 1; $ei <= 3; $ei++) { $x = (int)($r->{'extra'.$ei.'_vnum'} ?? 0); if ($x > 0) $vn[$x] = 1; }
        foreach ((array)($r->pay_items ?? []) as $p) $vn[(int)$p[0]] = 1;
      }
      $info = $this->npcModel->ItemInfoBatch(array_keys($vn));
      $items = [];
      $slot = 0;
      foreach ($rows as $r) {
        $slot++;
        $iv = (int)$r->item_vnum;
        $extras = [];
        for ($ei = 1; $ei <= 3; $ei++) {
          $x = (int)($r->{'extra'.$ei.'_vnum'} ?? 0); $c = (int)($r->{'extra'.$ei.'_count'} ?? 0);
          if ($x <= 0) continue;
          if ($c <= 0) $c = 1;
          $extras[] = ['slot' => $ei, 'vnum' => $x, 'count' => $c, 'name' => $info[$x]['name'] ?? '', 'icon' => $info[$x]['icon'] ?? ''];
        }
        $payItems = [];
        foreach ((array)($r->pay_items ?? []) as $p) {
          $payItems[] = ['vnum' => (int)$p[0], 'count' => (int)$p[1], 'name' => ($info[(int)$p[0]]['name'] ?? '') !== '' ? $info[(int)$p[0]]['name'] : ('#'.(int)$p[0]), 'icon' => $info[(int)$p[0]]['icon'] ?? ''];
        }
        $items[] = [
          'slot' => $slot, 'shop_vnum' => (int)$r->shop_vnum, 'item_vnum' => $iv, 'count' => (int)$r->count,
          'price' => isset($r->price) ? (int)$r->price : 0, 'name' => $info[$iv]['name'] ?? '', 'icon' => $info[$iv]['icon'] ?? '',
          'extra1_vnum' => (int)($r->extra1_vnum ?? 0), 'extra1_count' => (int)($r->extra1_count ?? 0),
          'extra2_vnum' => (int)($r->extra2_vnum ?? 0), 'extra2_count' => (int)($r->extra2_count ?? 0),
          'extra3_vnum' => (int)($r->extra3_vnum ?? 0), 'extra3_count' => (int)($r->extra3_count ?? 0),
          'extras' => $extras,
          'default_price' => empty($r->pay_items) && (int)($r->shop_price ?? 0) <= 0,
          'pay' => !empty($r->pay_items) ? ['yang' => (int)$r->price, 'items' => $payItems] : null,
        ];
      }
      return $this->jsonBody(['ok' => true, 'shop_vnum' => $shop, 'limit' => self::SLOT_LIMIT, 'items' => $items]);
    } catch (\Throwable $e) {
      return $this->response->setJSON(['ok'=>false,'items'=>[],'error'=>$e->getMessage()]);
    }
  }
}
