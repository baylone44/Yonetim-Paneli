<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class Otopack extends BaseController
{
  public $viewFolder = 'Otopack';
  public $model = null;

  public function __construct()
  {
    $this->model = model('Otopack_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function canView()
  {
    return session('is_admin') == true || IsAllowedViewModule('otopackGorebilsin') || IsAllowedViewModule('otopackDuzenleyebilsin');
  }

  private function canEdit()
  {
    return session('is_admin') == true || IsAllowedViewModule('otopackDuzenleyebilsin');
  }

  private function cevap($ok, $msg, array $extra = [])
  {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => $ok ? 'success' : 'error', 'message' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
  }

  private function guard()
  {
    if (!$this->canEdit()) {
      $this->cevap(false, 'Bu islem icin yetkin yok');
    }
  }

  private function log($txt)
  {
    if (function_exists('LogAdd')) {
      LogAdd($txt, 'Otopack/Index', session('user_id'));
    }
  }

  public function Index()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $this->model->cleanTmp();
    $cfg = $this->model->loadConfig();
    $dirOk = $this->model->ensurePackDir($cfg);
    if ($dirOk && ($this->model->hostStale($cfg) || (!empty($cfg['torrent']) && $this->model->patcherStale($cfg)) ||!empty($cfg['torrent']) && $this->model->templateStale($cfg) || !is_file($this->model->packDir($cfg) . DIRECTORY_SEPARATOR . 'patch.json') || (!empty($cfg['torrent']) && (!is_file($this->model->packDir($cfg) . DIRECTORY_SEPARATOR . 'metin2torrent.config.xml') || stripos((string) @file_get_contents($this->model->packDir($cfg) . DIRECTORY_SEPARATOR . 'metin2torrent.config.xml'), 'https://') !== false)))) {
      $this->model->regenerate();
    }
    $viewData = [
      'viewFolder' => $this->viewFolder,
      'cfg' => $cfg,
      'dirOk' => $dirOk,
      'packDir' => $this->model->packDir($cfg),
      'files' => $this->model->listFiles(),
      'totals' => $this->model->totals(),
      'downloadBase' => $this->model->downloadBase($cfg),
      'publicUrl' => $this->model->publicUrl($cfg),
      'crcVersion' => $this->model->crcVersion($cfg['version']),
      'listUrl' => rtrim(base_url(trim(str_replace('\\', '/', $cfg['dir']), '/')), '/') . '/',
      'canEdit' => $this->canEdit(),
      'autoLinks' => $this->model->autoLinks($cfg),
      'istemciVar' => $this->model->istemciExe() !== null,
      'maxUpload' => ini_get('upload_max_filesize'),
      'maxPost' => ini_get('post_max_size'),
    ];
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view($this->viewFolder . '/Index', $viewData);
  }

  /** Bu sitenin adresine ayarli hazir Otopack istemcisi (zip: Otopack.exe + metin2torrent.config.xml) */
  public function Istemci()
  {
    if (!$this->canView()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $exe = $this->model->istemciExe();
    if (!$exe || !class_exists('ZipArchive')) {
      return redirect()->to(base_url('Otopack'))->with('hata', 'Otopack.exe ya da PHP zip eklentisi bulunamadi');
    }
    $this->model->regenerate();
    $cfg = $this->model->loadConfig();
    $xml = $this->model->packDir($cfg) . DIRECTORY_SEPARATOR . 'metin2torrent.config.xml';
    if (!is_file($xml)) {
      return redirect()->to(base_url('Otopack'));
    }
    $tmp = $this->model->dataDir() . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR . 'istemci_' . bin2hex(random_bytes(4)) . '.zip';
    $z = new \ZipArchive();
    if ($z->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
      return redirect()->to(base_url('Otopack'));
    }
    $data = $this->model->clientExeData($cfg);
    if ($data === null) {
      $z->close();
      @unlink($tmp);
      return redirect()->to(base_url('Otopack'))->with('hata', 'Otopack.exe bu site adresine ayarlanamadi (taninmayan istemci)');
    }
    $z->addFromString($cfg['patcher_name'], $data);
    $z->addFile($xml, 'metin2torrent.config.xml');
    $z->addFromString('OKU.txt', "Bu klasordeki dosyalari oyun istemcinizin (client) ana klasorune kopyalayin ve " . $cfg['patcher_name'] . " ile oyunu baslatin.
Yama adresi: " . $this->model->publicUrl($cfg) . "
");
    $z->close();
    $this->log('Otopack istemcisi indirildi');
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="Otopack_Istemci.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
  }

  public function Veri()
  {
    if (!$this->canView()) {
      $this->cevap(false, 'Yetkisiz');
    }
    $this->cevap(true, 'ok', ['files' => $this->model->listFiles(), 'totals' => $this->model->totals(), 'version' => $this->model->loadConfig()['version']]);
  }

  /** Parcali (chunk) yukleme: dosya, yol (klasor), ad, offset, toplam, token, bump */
  public function Yukle()
  {
    $this->guard();
    $req = \Config\Services::request();
    $token = (string) $req->getPost('token');
    $ad = (string) $req->getPost('ad');
    $yol = trim((string) $req->getPost('yol'), "/\\ ");
    $offset = (int) $req->getPost('offset');
    $toplam = (int) $req->getPost('toplam');
    $bump = $req->getPost('bump') === '1';
    if (!preg_match('/^[a-z0-9]{12,32}$/', $token)) {
      $this->cevap(false, 'Gecersiz yukleme anahtari');
    }
    // .eix/.epk dosyalari client'ta pack/ altindadir: klasor bos birakildiysa otomatik pack/
    if ($yol === '' && in_array(strtolower(pathinfo($ad, PATHINFO_EXTENSION)), ['eix', 'epk'], true)) {
      $yol = 'pack';
    }
    $rel = $this->model->cleanRel(($yol !== '' ? $yol . '/' : '') . basename(str_replace('\\', '/', $ad)));
    if ($rel === '') {
      $this->cevap(false, 'Gecersiz dosya adi/klasor veya izin verilmeyen uzanti: ' . $ad);
    }
    $chunk = $req->getFile('dosya');
    if (!$chunk || !$chunk->isValid()) {
      $this->cevap(false, 'Parca alinamadi (sunucu upload limiti: ' . ini_get('upload_max_filesize') . ')');
    }
    $tmp = $this->model->tmpPath($token);
    if ($offset === 0) {
      @unlink($tmp);
    }
    $cur = is_file($tmp) ? filesize($tmp) : 0;
    if ($cur !== $offset) {
      $this->cevap(false, 'Parca sirasi bozuk, tekrar dene');
    }
    $out = fopen($tmp, 'ab');
    $in = fopen($chunk->getTempName(), 'rb');
    if (!$out || !$in || stream_copy_to_stream($in, $out) === false) {
      $this->cevap(false, 'Gecici dosyaya yazilamadi');
    }
    fclose($in);
    fclose($out);
    clearstatcache(true, $tmp);
    if ($toplam <= 0 || filesize($tmp) < $toplam) {
      $this->cevap(true, 'parca', ['partial' => true, 'received' => filesize($tmp)]);
    }
    if (filesize($tmp) !== $toplam) {
      @unlink($tmp);
      $this->cevap(false, 'Boyut uyusmuyor, dosya yeniden yuklenmeli');
    }
    $r = $this->model->addFile($tmp, $rel, $bump);
    if (!$r['ok']) {
      @unlink($tmp);
      $this->cevap(false, $r['msg']);
    }
    $this->log('Otopack dosyasi yayinlandi: ' . $rel . ' (md5 ' . $r['file']['md5'] . ')');
    $this->cevap(true, $r['msg'], ['file' => $r['file'] + ['name' => $rel], 'version' => $r['version']]);
  }

  public function Sil()
  {
    $this->guard();
    $r = $this->model->removeFile((string) \Config\Services::request()->getPost('ad'));
    if ($r['ok']) {
      $this->log('Otopack dosyasi kaldirildi: ' . \Config\Services::request()->getPost('ad'));
    }
    $this->cevap($r['ok'], $r['msg']);
  }

  public function Gecmis()
  {
    if (!$this->canView()) {
      $this->cevap(false, 'Yetkisiz');
    }
    $this->cevap(true, 'ok', ['history' => $this->model->history((string) \Config\Services::request()->getGet('ad'))]);
  }

  public function GeriAl()
  {
    $this->guard();
    $req = \Config\Services::request();
    $r = $this->model->rollback((string) $req->getPost('ad'), (string) $req->getPost('id'));
    if ($r['ok']) {
      $this->log('Otopack geri alindi: ' . $req->getPost('ad') . ' -> ' . $req->getPost('id'));
    }
    $this->cevap($r['ok'], $r['msg']);
  }

  /** Surum, bakim, dizin, sayac, gecmis limiti */
  public function Ayar()
  {
    $this->guard();
    $req = \Config\Services::request();
    $cfg = $this->model->loadConfig();
    $ver = trim((string) $req->getPost('version'));
    if (!$this->model->validVersion($ver)) {
      $this->cevap(false, 'Surum bicimi 1.0.4 gibi olmali');
    }
    $cfg['version'] = ltrim($ver, 'vV');
    $cfg['maintenance'] = $req->getPost('maintenance') === '1';
    $cfg['launcher_lock'] = $req->getPost('launcher_lock') === '1';
    $cfg['maintenance_msg'] = mb_substr(trim(strip_tags((string) $req->getPost('maintenance_msg'))), 0, 300);
    $cfg['count_downloads'] = $req->getPost('count_downloads') === '1';
    $cfg['keep_history'] = max(1, min(50, (int) $req->getPost('keep_history')));
    $dir = trim((string) $req->getPost('dir'));
    $dirChanged = ($dir !== '' && $dir !== $cfg['dir']);
    if ($dirChanged && !$this->model->validDir($dir)) {
      $this->cevap(false, 'Gecersiz dizin. Panel klasorleri (app, system, writable...) kullanilamaz.');
    }
    $this->model->saveConfig($cfg);
    if ($dirChanged) {
      $r = $this->model->setDir($dir);
      if ($r !== true) {
        $this->cevap(false, $r);
      }
    } else {
      $this->model->regenerate();
    }
    $this->log('Otopack ayarlari guncellendi (surum ' . $cfg['version'] . ', bakim ' . ($cfg['maintenance'] ? 'acik' : 'kapali') . ')');
    $this->cevap(true, 'Ayarlar kaydedildi ve listeler yeniden uretildi');
  }

  /** Otopack.exe (Torrent/CRC patcher) ayarlari */
  public function Torrent()
  {
    $this->guard();
    $req = \Config\Services::request();
    $cfg = $this->model->loadConfig();
    $run = trim((string) $req->getPost('run_path'));
    $pn = trim((string) $req->getPost('patcher_name'));
    $url = trim((string) $req->getPost('public_url'));
    $crc = trim((string) $req->getPost('patcher_crc32'));
    if (!preg_match('/^[A-Za-z0-9._\-]{3,60}$/', $run) || !preg_match('/^[A-Za-z0-9._\-]{3,60}$/', $pn)) {
      $this->cevap(false, 'Oyun dosyasi ve patcher adi sadece harf, rakam, nokta, tire icermeli');
    }
    if ($url !== '' && !preg_match('#^https?://[^\s"\'<>]+$#i', $url)) {
      $this->cevap(false, 'Yama adresi http:// ile baslamali');
    }
    if ($crc !== '' && !preg_match('/^(0x)?[0-9a-fA-F]{8}$/', $crc)) {
      $this->cevap(false, 'Patcher CRC32 8 haneli hex olmali (or: 1e58ec55)');
    }
    $cfg['torrent'] = $req->getPost('torrent') === '1';
    $cfg['run_path'] = $run;
    $cfg['patcher_name'] = $pn;
    $cfg['public_url'] = $url;
    $cfg['patcher_crc32'] = $crc;
    $this->model->saveConfig($cfg);
    $ok = $this->model->regenerate();
    $this->log('Otopack patcher ayarlari guncellendi');
    $this->cevap($ok, $ok ? 'Patcher ayarlari kaydedildi, metin2torrent.config.xml ve crclist yeniden uretildi' : 'Kaydedildi ama bazi dosyalar yazilamadi, dizin iznini kontrol et');
  }

  public function Duyuru()
  {
    $this->guard();
    $req = \Config\Services::request();
    $cfg = $this->model->loadConfig();
    $cfg['notes'] = mb_substr(strip_tags((string) $req->getPost('notes')), 0, 4000);
    $labels = (array) $req->getPost('link_label');
    $urls = (array) $req->getPost('link_url');
    $keys = ['play', 'register', 'discord', 'site'];
    $links = [];
    foreach ($keys as $i => $k) {
      $u = trim((string) ($urls[$i] ?? ''));
      if ($u !== '' && !preg_match('#^https?://[^\s"\'<>]+$#i', $u)) {
        $this->cevap(false, 'Link http:// veya https:// ile baslamali: ' . ($labels[$i] ?? $k));
      }
      $links[] = ['key' => $k, 'label' => mb_substr(trim(strip_tags((string) ($labels[$i] ?? $k))), 0, 30) ?: $k, 'url' => $u];
    }
    $cfg['links'] = $links;
    foreach (['site_name', 'site_name2'] as $k) {   // pencerenin sol ustundeki yazi (iki renkli)
      if ($req->getPost($k) !== null) {
        $cfg[$k] = mb_substr(trim(strip_tags((string) $req->getPost($k))), 0, 24);
      }
    }
    $cfg['banner_tag'] = mb_substr(trim(strip_tags((string) $req->getPost('banner_tag'))), 0, 30);
    $cfg['banner_title'] = mb_substr(trim(strip_tags((string) $req->getPost('banner_title'))), 0, 80);
    $cfg['banner_text'] = mb_substr(trim(strip_tags((string) $req->getPost('banner_text'))), 0, 160);
    $news = [];
    foreach (preg_split('/\r\n|\n|\r/', (string) $req->getPost('news')) as $line) {   // KATEGORI|TARIH|Baslik
      $p = array_map('trim', explode('|', strip_tags($line), 3));
      if (count($p) === 3 && $p[2] !== '') {
        $news[] = ['cat' => mb_strtoupper(mb_substr($p[0], 0, 14), 'UTF-8'), 'date' => mb_substr($p[1], 0, 12), 'title' => mb_substr($p[2], 0, 90)];
      }
    }
    $cfg['news'] = array_slice($news, 0, 5);
    // Pencere resimleri: once ikisini de dogrula, sonra kaydet
    $imgs = [];
    foreach (['hero' => 'Banner resmi', 'box' => 'Kucuk kutu resmi'] as $slot => $ad) {
      $f = $req->getFile($slot . '_img');
      if ($f && $f->getError() !== UPLOAD_ERR_NO_FILE) {
        if (!$f->isValid() || $this->model->imageExt($f->getTempName()) === null) {
          $this->cevap(false, $ad . ' JPG, PNG veya GIF olmali ve 3 MB gecmemeli');
        }
        $imgs[$slot] = $f->getTempName();
      } elseif ($req->getPost($slot . '_sil') === '1') {
        $imgs[$slot] = null;
      }
    }
    foreach ($imgs as $slot => $src) {
      if (!$this->model->setImage($cfg, $slot, $src)) {
        $this->cevap(false, 'Resim yayin dizinine yazilamadi');
      }
    }
    $this->model->saveConfig($cfg);
    $this->model->regenerate();
    $this->log('Otopack duyuru/linkler guncellendi');
    $this->cevap(true, 'Duyuru ve linkler kaydedildi');
  }

  public function Yenile()
  {
    $this->guard();
    $n = $this->model->scanUntracked();
    $ok = $this->model->regenerate();
    $this->cevap($ok, $ok ? ('Listeler yeniden uretildi' . ($n ? ", $n yeni dosya eklendi" : '')) : 'Liste dosyalari yazilamadi, dizin iznini kontrol et');
  }
}
