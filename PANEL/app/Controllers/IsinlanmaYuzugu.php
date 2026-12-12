<?php
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\OyunKomut;

/**
 * Isinlanma Yuzugu yonetimi (item 40001, sunucuda teleport.lua / quest tpring).
 * Duzenlemeler panel DB'sine yazilir; "Sunucuya Gonder" quest dosyasini yedekleyip FreeBSD'ye yazar,
 * qc ile derler ve acik tum core'lara RELOAD q yollar (reboot gerekmez).
 */
class IsinlanmaYuzugu extends BaseController
{
  public $viewFolder = 'IsinlanmaYuzugu';
  public $model;

  public function __construct()
  {
    $this->model = model('IsinlanmaYuzugu_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function canSee(): bool  { return session('is_admin') || IsAllowedViewModule('isinlanmaYuzuguGorebilsin'); }
  private function canEdit(): bool { return session('is_admin') || IsAllowedViewModule('isinlanmaYuzuguDuzenleyebilsin'); }
  private function db() { return \Config\Database::connect('metin2'); }

  private function js(array $data, int $status = 200)
  {
    // Onceden uretilmis uyari/HTML ciktisi JSON'u bozmasin
    if (ob_get_level() > 0) { @ob_clean(); }
    $data = $this->utf8ize($data);
    return $this->response->setStatusCode($status)->setJSON($data);
  }

  /** Gecersiz UTF-8 (ornegin latin5 esya adi) JSON'u bozmasin: latin5'ten cevirir. */
  private function utf8ize($v)
  {
    if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = $this->utf8ize($x); return $v; }
    if (is_string($v) && $v !== '' && !mb_check_encoding($v, 'UTF-8')) {
      $c = @mb_convert_encoding($v, 'UTF-8', 'ISO-8859-9');
      return is_string($c) && mb_check_encoding($c, 'UTF-8') ? $c : (string)@iconv('UTF-8', 'UTF-8//IGNORE', $v);
    }
    return $v;
  }

  /** Beklenmeyen hatayi temiz JSON'a cevirir (500 + HTML yerine). */
  private function fail(\Throwable $e, string $ctx = '')
  {
    try { log_message('error', 'IsinlanmaYuzugu ' . $ctx . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); } catch (\Throwable $x) {}
    return $this->js(['ok' => false, 'msg' => 'İşlem sırasında hata: ' . $e->getMessage()]);
  }

  /** Yetki + POST denetimi; sorun varsa yanit doner. */
  private function guard()
  {
    if (!$this->canEdit()) return $this->js(['ok' => false, 'msg' => 'Bu işlem için yetkiniz yok'], 403);
    if ($this->request->getMethod() !== 'post') return $this->js(['ok' => false, 'msg' => 'Geçersiz istek'], 405);
    return null;
  }

  private function post(string $k, $d = '') { return $this->request->getPost($k) ?? $d; }

  /** Islem sonucu + guncel durum (arayuz yeniden cizer). */
  private function done(array $res, string $log = '')
  {
    if (!empty($res['ok']) && $log !== '') {
      try { LogAdd('Işınlanma Yüzüğü: ' . $log, 'IsinlanmaYuzugu/Index', session('user_id')); } catch (\Throwable $e) {}
    }
    // Islem basarili olsa bile durum cizimi (harita/sunucu API'si) patlarsa yanit bozulmasin
    try {
      @set_time_limit(120);
      $res['state'] = $this->model->Snapshot($this->db());
    } catch (\Throwable $e) {
      try { log_message('error', 'IsinlanmaYuzugu Snapshot: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); } catch (\Throwable $x) {}
      $res['warning'] = trim(($res['warning'] ?? '') . ' Liste yenilenemedi, sayfayı yenileyin (' . $e->getMessage() . ')');
    }
    return $this->js($res);
  }

  public function Index()
  {
    $header = ConstantHeader();
    if (!$this->canSee()) return redirect()->to(base_url('YetkisizErisim'));
    $db = $this->db();
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'canEdit' => $this->canEdit(),
      'state' => $this->model->Snapshot($db),
    ]));
  }

  public function Durum()
  {
    if (!$this->canSee()) return $this->js(['ok' => false, 'msg' => 'Yetkisiz'], 403);
    return $this->js(['ok' => true, 'state' => $this->model->Snapshot($this->db()), 'server' => $this->model->ServerStatus()]);
  }

  public function HaritaYenile()
  {
    if ($g = $this->guard()) return $g;
    $this->model->MapCatalog(true);
    return $this->done(['ok' => true, 'msg' => 'Harita listesi yenilendi']);
  }

  // ---- kategori
  public function CatEkle()
  {
    if ($g = $this->guard()) return $g;
    $t = (string)$this->post('title');
    return $this->done($this->model->AddCat($t, $this->db()), 'kategori eklendi: ' . $t);
  }

  public function CatRename()
  {
    if ($g = $this->guard()) return $g;
    return $this->done($this->model->RenameCat((int)$this->post('id'), (string)$this->post('title'), $this->db()), 'kategori yeniden adlandırıldı');
  }

  public function CatSil()
  {
    if ($g = $this->guard()) return $g;
    return $this->done($this->model->DelCat((int)$this->post('id'), $this->db()), 'kategori silindi #' . (int)$this->post('id'));
  }

  public function CatReorder()
  {
    if ($g = $this->guard()) return $g;
    $ids = array_map('intval', (array)($this->request->getPost('ids') ?? []));
    return $this->done($this->model->ReorderCats($ids, $this->db()));
  }

  public function CatToggle()
  {
    if ($g = $this->guard()) return $g;
    $on = (int)$this->post('on') === 1;
    return $this->done($this->model->CatToggle((int)$this->post('id'), $on, $this->db()), 'kategori ' . ($on ? 'aktif' : 'pasif') . ' #' . (int)$this->post('id'));
  }

  // ---- nokta
  public function NoktaKaydet()
  {
    if ($g = $this->guard()) return $g;
    $r = $this->request;
    $d = [];
    foreach (['title', 'map_name', 'x', 'y', 'min_level', 'max_level', 'yang', 'item_vnum', 'item_count'] as $k) $d[$k] = $r->getPost($k);
    $res = $this->model->SavePoint((int)$r->getPost('link_id'), (int)$r->getPost('cat_id'), $d, $this->db());
    return $this->done($res, 'nokta kaydedildi: ' . (string)$d['title']);
  }

  public function NoktaKopyala()
  {
    if ($g = $this->guard()) return $g;
    return $this->done($this->model->CopyPoint((int)$this->post('link_id'), $this->db()), 'nokta kopyalandı #' . (int)$this->post('link_id'));
  }

  public function NoktaSil()
  {
    if ($g = $this->guard()) return $g;
    return $this->done($this->model->DelPoint((int)$this->post('link_id'), $this->db()), 'nokta silindi #' . (int)$this->post('link_id'));
  }

  public function NoktaToggle()
  {
    if ($g = $this->guard()) return $g;
    try {
      $on = (int)$this->post('on') === 1;
      $res = $this->model->TogglePoint((int)$this->post('link_id'), $on, $this->db());
      return $this->done($res, 'nokta ' . ($on ? 'aktif' : 'pasif') . ' #' . (int)$this->post('link_id'));
    } catch (\Throwable $e) {
      return $this->fail($e, 'NoktaToggle');
    }
  }

  public function NoktaSirala()
  {
    if ($g = $this->guard()) return $g;
    $o = json_decode((string)$this->post('orders', '{}'), true);
    return $this->done($this->model->OrderPoints(is_array($o) ? $o : [], $this->db()));
  }

  public function SeedClassic()
  {
    if ($g = $this->guard()) return $g;
    return $this->done($this->model->ImportOriginal($this->db()), 'sunucudaki mevcut menü yüklendi');
  }

  public function AyarKaydet()
  {
    if ($g = $this->guard()) return $g;
    return $this->done($this->model->SaveItemVnum((int)$this->post('item_vnum'), $this->db()), 'yüzük eşya kodu değişti');
  }

  /** Haritada secilen nokta yurunebilir mi? (GET map_name, x, y = oyun ici koordinat) */
  public function NoktaKontrol()
  {
    if (!$this->canSee()) return $this->js(['ok' => false, 'msg' => 'Yetkisiz'], 403);
    $r = $this->request;
    $map = preg_replace('/[^A-Za-z0-9_]/', '', (string)$r->getGet('map_name'));
    if ($map === '') return $this->js(['ok' => false, 'msg' => 'Harita seçilmedi']);
    return $this->js($this->model->CheckGameCoord($map, (int)$r->getGet('x'), (int)$r->getGet('y'), $this->db()));
  }

  public function EsyaAra()
  {
    if (!$this->canSee()) return $this->js(['ok' => false], 403);
    $q = mb_substr(trim((string)$this->request->getGet('q')), 0, 40);
    return $this->js(['ok' => true, 'veri' => model('Yukseltme_model')->EsyaAra($this->db(), $q)]);
  }

  // ---- sunucu

  /**
   * Quest'i sunucuya yazar: yedek -> yaz -> qc -> (hata olursa eskisine don) -> RELOAD q.
   */
  public function SunucuyaGonder()
  {
    if ($g = $this->guard()) return $g;
    $db = $this->db();
    $quest = $this->model->BuildQuest($db);
    $bytes = $this->model->QuestBytes($quest);
    $res = $this->model->ServerApply($bytes);
    if (empty($res['ok'])) {
      return $this->done(['ok' => false, 'msg' => $res['error'] ?? 'Sunucuya yazılamadı', 'stage' => 'apply']);
    }
    $this->model->MarkPushed(sha1($bytes), $db);

    $reload = ['ok' => false, 'done' => [], 'failed' => [], 'msg' => 'P2P ayarı kapalı: RELOAD q gönderilemedi'];
    if (defined('p2pStatus') ? p2pStatus != 0 : true) {
      try { $reload = (new OyunKomut())->ReloadEach('q'); }
      catch (\Throwable $e) { $reload['msg'] = $e->getMessage(); }
    }
    try {
      LogAdd('Işınlanma Yüzüğü sunucuya gönderildi (yedek ' . ($res['backup'] ?? '-') . '; RELOAD q: ' . implode(',', $reload['done'] ?? []) . ')',
        'IsinlanmaYuzugu/Index', session('user_id'));
    } catch (\Throwable $e) {}

    $msg = 'Quest yazıldı ve derlendi (yedek: ' . ($res['backup'] ?? '-') . '). ' . ($reload['msg'] ?? '');
    return $this->done([
      'ok' => true, 'msg' => $msg, 'reload_ok' => !empty($reload['ok']),
      'warning' => empty($reload['ok']) ? 'Quest yazıldı ama RELOAD q tüm core\'lara iletilemedi: ' . ($reload['msg'] ?? '') : null,
      'backup' => $res['backup'] ?? null, 'qc' => $res['qc'] ?? '',
    ]);
  }

  public function SunucuDurum()
  {
    if (!$this->canSee()) return $this->js(['ok' => false, 'msg' => 'Yetkisiz'], 403);
    return $this->js($this->model->ServerStatus());
  }

  /** Sunucudaki bir yedege geri doner (derler + RELOAD q). */
  public function YedegeDon()
  {
    if ($g = $this->guard()) return $g;
    $name = (string)$this->post('name');
    $res = $this->model->ServerRestore($name);
    if (empty($res['ok'])) return $this->js(['ok' => false, 'msg' => $res['error'] ?? 'Geri dönülemedi']);
    $reload = ['ok' => false, 'msg' => ''];
    try { $reload = (new OyunKomut())->ReloadEach('q'); } catch (\Throwable $e) { $reload['msg'] = $e->getMessage(); }
    try { LogAdd('Işınlanma Yüzüğü yedeğe dönüldü: ' . $name, 'IsinlanmaYuzugu/Index', session('user_id')); } catch (\Throwable $e) {}
    return $this->js(['ok' => true, 'msg' => 'Yedeğe dönüldü: ' . $name . ' · ' . ($reload['msg'] ?? ''),
      'warning' => !empty($reload['ok']) ? null : 'RELOAD q iletilemedi. Panel verisi bu yedekle aynı olmayabilir.',
      'server' => $this->model->ServerStatus()]);
  }

  public function QuestOnizleme()
  {
    if (!$this->canSee()) return $this->js(['ok' => false], 403);
    return $this->js(['ok' => true, 'quest' => $this->model->BuildQuest($this->db())]);
  }

  public function QuestIndir()
  {
    if (!$this->canEdit()) return redirect()->to(base_url('YetkisizErisim'));
    $bytes = $this->model->QuestBytes($this->model->BuildQuest($this->db()));
    return $this->response
      ->setHeader('Content-Type', 'text/plain; charset=iso-8859-9')
      ->setHeader('Content-Disposition', 'attachment; filename="teleport_panel_blok.lua"')
      ->setBody($bytes);
  }
}
