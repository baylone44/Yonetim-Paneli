<?php

namespace App\Controllers;
use App\Controllers\BaseController;

class Ayarlar extends BaseController
{
  public $viewFolder  = "";
  public $ayarModel   = "";

  public function __construct()
  {
    $this->viewFolder = "Ayarlar";
    $this->ayarModel = model('Ayar_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  public function LogoYukle()
  {
    if (!IsAllowedViewModule('logoyuGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/LogoYukle",$viewData);
  }

  public function LogoGuncelle()
  {
    if (!IsAllowedViewModule('logoyuGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validated = $this->validate([
      'logo' => [
        'uploaded[logo]',
        'mime_in[logo,image/jpg,image/jpeg,image/gif,image/png]',
        'ext_in[logo,jpg,jpeg,gif,png]',
        'max_size[logo,4096]',
        'is_image[logo]',
      ],
    ]);
    if ($validated) {
      $logo = $this->request->getFile('logo');
      if (file_exists(FCPATH.'assets/img/logo.png')) {
        unlink(FCPATH.'assets/img/logo.png');
      }
      $logo->move(FCPATH,"assets/img/logo.png");
      $response['logo'] = base_url('assets/img/logo.png?'.time());
      LogAdd(lang('Ayarlar.kayit.logoYuklendi'),'Ayarlar/LogoYukle',session('user_id'));
      responseResult('success',lang('Ayarlar.cikti.logoYuklendi'),$response);
    }else {
      responseResult('error',$this->validator->getErrors());
    }
  }

  public function FaviconYukle()
  {
    if (!IsAllowedViewModule('faviconGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/FaviconYukle",$viewData);
  }

  public function FaviconGuncelle()
  {
    if (!IsAllowedViewModule('faviconGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validated = $this->validate([
      'Favicon' => [
        'uploaded[favicon]',
        'mime_in[favicon,image/x-ico,image/x-icon,image/vnd.microsoft.icon]',
        'ext_in[favicon,ico]',
        'max_size[favicon,1024]',
        'is_image[favicon]',
      ],
    ]);
    if ($validated) {
      $logo = $this->request->getFile('favicon');
      if (file_exists(FCPATH.'favicon.ico')) {
        unlink(FCPATH.'favicon.ico');
      }
      $logo->move(FCPATH,"favicon.ico");
      $response['favicon'] = base_url('favicon.ico?'.time());
      LogAdd(lang('Ayarlar.kayit.faviconYuklendi'),'Ayarlar/FaviconYukle',session('user_id'));
      responseResult('success',lang('Ayarlar.cikti.faviconYuklendi'),$response);
    }else {
      responseResult('error',$this->validator->getErrors());
    }
  }

  public function Site()
  {
    if (!IsAllowedViewModule('siteAyarlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $db                       = \Config\Database::connect();
    $viewData['siteAdi']      = $this->ayarModel->AyarCek('siteAdi',$db);
    $viewData['footerYazisi'] = $this->ayarModel->AyarCek('footerYazisi',$db);
    return view("{$this->viewFolder}/Site",$viewData);
  }

  public function SiteGuncelle()
  {
    if (!IsAllowedViewModule('siteAyarlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validation =  \Config\Services::validation();
    $request    =  \Config\Services::request();
    $validation->setRules([
      'siteAdi'               => ['label' => lang('Ayarlar.sayfa.siteAdi'),              'rules'=> "required"],
      'footerYazisi'          => ['label' => lang('Ayarlar.sayfa.footerYazisi'),         'rules'=> "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db      = \Config\Database::connect();
      $kontrol = [
        'siteAdi'       => $this->ayarModel->AyarCek('siteAdi',$db),
        'footerYazisi'  => $this->ayarModel->AyarCek('footerYazisi',$db),
      ];
      foreach ($kontrol as $key => $value) {
        if (!empty($value)) {
          $data = [
            'setting_content' =>  $request->getPost($key)
          ];
          $result = $this->ayarModel->Guncelle($data,$key,$db);
        }else {
          $data = [
            'setting_name'    =>  $key,
            'setting_content' =>  $request->getPost($key)
          ];
          $result = $this->ayarModel->Ekle($data,$db);
        }
      }
      if ($result) {
        DeleteFileCache('AyarCek-siteAdi');
        DeleteFileCache('AyarCek-footerYazisi');
        LogAdd(lang('Ayarlar.kayit.siteAyarlariGuncellendi'),'Ayarlar/Site',session('user_id'));
        responseResult('success',lang('Ayarlar.cikti.siteAyarlariGuncellendi'));
      }else {
        responseResult('error',lang('Genel.bilinmeyenHata'));
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function Javascript()
  {
    if (!IsAllowedViewModule('javascriptKodlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $db                            = \Config\Database::connect();
    $viewData['javascriptKodlari'] = $this->ayarModel->AyarCek('javascriptKodlari',$db);
    return view("{$this->viewFolder}/Javascript",$viewData);
  }

  public function JavascriptGuncelle()
  {
    if (!IsAllowedViewModule('javascriptKodlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validation =  \Config\Services::validation();
    $request    =  \Config\Services::request();
    $validation->setRules([
      'javascriptKodlari' => ['label' => lang('Ayarlar.sayfa.javascriptKodlari'),'rules'=> "trim"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db      = \Config\Database::connect();
      $kontrol = $this->ayarModel->AyarCek('javascriptKodlari',$db);
      if (!empty($kontrol)) {
        $data = [
          'setting_content'  =>  $request->getPost('javascriptKodlari')
        ];
        $result = $this->ayarModel->Guncelle($data,$kontrol->setting_name,$db);
      }else {
        $data = [
          'setting_name'     =>  'javascriptKodlari',
          'setting_content'  =>  $request->getPost('javascriptKodlari')
        ];
        $result = $this->ayarModel->Ekle($data,$db);
      }
      if ($result) {
        DeleteFileCache('AyarCek-javascriptKodlari');
        LogAdd(lang('Ayarlar.kayit.javascriptKodlariGuncellendi'),'Ayarlar/Javascript',session('user_id'));
        responseResult('success',lang('Ayarlar.cikti.javascriptKodlariGuncellendi'));
      }else {
        responseResult('error',lang('Genel.bilinmeyenHata'));
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function P2P()
  {
    if (!IsAllowedViewModule('p2pAyarlariGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/P2P",$viewData);
  }

  public function P2PGuncelle()
  {
    if (!IsAllowedViewModule('p2pAyarlariGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validation =  \Config\Services::validation();
    $request    =  \Config\Services::request();
    $validation->setRules([
      'p2pStatus'     => ['label' => lang('Genel.durum'),                       'rules' => "required|in_list[0,1]"],
      'p2pHost'       => ['label' => 'IP',                                      'rules' => "required"],
      'p2pPassword'   => ['label' => lang('Genel.sifre'),                       'rules' => "required"],
      'p2pPorts'      => ['label' => lang('Ayarlar.sayfa.portlar'),             'rules' => "required"],
      'p2pStatistics' => ['label' => lang('Ayarlar.sayfa.anasayfaIstatistik'),  'rules' => "required|in_list[0,1]"],
      'p2pChannel'    => ['label' => lang('Ayarlar.sayfa.chPortlar'),           'rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $split = function ($v) { return array_values(array_filter(array_map('trim', explode(',', (string)$v)), 'strlen')); };
      \App\Controllers\OtonomFiles::otoYedek('ayar_degisikligi');   // kritik ayar: once VDS ayar yedegi (Tek Tikla Eski Haline Don)
      if (\ServerConfig::update([
        'p2pStatus'     => (int)$request->getPost('p2pStatus'),
        'p2pHost'       => (string)$request->getPost('p2pHost'),
        'p2pPassword'   => (string)$request->getPost('p2pPassword'),
        'p2pPorts'      => $split($request->getPost('p2pPorts')),
        'p2pStatistics' => (int)$request->getPost('p2pStatistics'),
        'p2pChannel'    => $split($request->getPost('p2pChannel')),
      ])){
        LogAdd(lang('Ayarlar.kayit.p2pAyarlariGuncellendi'),'Ayarlar/P2P',session('user_id'));
        responseResult('success',lang('Ayarlar.cikti.p2pAyarlariGuncellendi'));
      }else {
        responseResult('error',lang('Ayarlar.cikti.dosyaYazilabilirDegil'));
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function P2PTestEt()
  {
    if (!IsAllowedViewModule('p2pAyarlariGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $result = SendServer("","USER_COUNT",current(p2pPorts));
    if ($result){
      LogAdd(lang('Ayarlar.cikti.basariylaBaglanildi'),'Ayarlar/P2P',session('user_id'));
      responseResult('success',lang('Ayarlar.cikti.basariylaBaglanildi'));
    }else {
      LogAdd(lang('Ayarlar.cikti.baglanilamadi'),'Ayarlar/P2P',session('user_id'));
      responseResult('error',lang('Ayarlar.cikti.baglanilamadi'));
    }
  }

  // ---- AI Sistem Doktoru ayarlari (yalniz tam yetkili yonetici) ----
  private function aiAdminMi(): bool
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  public function AiDoktor()
  {
    if (!$this->aiAdminMi()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $ai = \App\Libraries\SistemDoktoru::ayarOku();
    $k = $ai['anahtar'];
    $viewData['ai'] = [
      'saglayici' => $ai['saglayici'],
      'model'     => $ai['model'],
      'anahtarVar'=> $k !== '',
      'anahtarMaske' => $k === '' ? '' : (substr($k, 0, 4) . str_repeat('•', 8) . substr($k, -3)),
    ];
    return view("{$this->viewFolder}/AiDoktor",$viewData);
  }

  public function AiDoktorKaydet()
  {
    if (!$this->aiAdminMi()) {
      return $this->response->setStatusCode(403)->setJSON(['error' => 'Yetki yok']);
    }
    $sag   = (string) $this->request->getPost('saglayici');
    $model = trim((string) $this->request->getPost('model'));
    $key   = trim((string) $this->request->getPost('anahtar'));
    $sil   = (string) $this->request->getPost('anahtarSil') === '1';
    if (!in_array($sag, ['yok', 'gemini', 'openai'], true)) {
      return $this->response->setStatusCode(400)->setJSON(['error' => 'Geçersiz sağlayıcı']);
    }
    if ($model !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $model)) {
      return $this->response->setStatusCode(400)->setJSON(['error' => 'Model adı yalnızca harf, rakam, nokta, tire ve alt çizgi içerebilir']);
    }
    if ($key !== '' && !preg_match('/^[A-Za-z0-9._\-]{8,256}$/', $key)) {
      return $this->response->setStatusCode(400)->setJSON(['error' => 'API anahtarı geçersiz karakter içeriyor']);
    }
    $db = \Config\Database::connect();
    $set = function ($ad, $deger) use ($db) {
      if ($this->ayarModel->AyarCek($ad, $db)) {
        $this->ayarModel->Guncelle(['setting_content' => $deger], $ad, $db);
      } else {
        $this->ayarModel->Ekle(['setting_name' => $ad, 'setting_content' => $deger], $db);
      }
    };
    $set('aiSaglayici', $sag);
    $set('aiModel', $model);
    if ($sil) { $set('aiApiKey', ''); }
    elseif ($key !== '') { $set('aiApiKey', $key); }
    LogAdd('AI Sistem Doktoru ayarları güncellendi (sağlayıcı: ' . $sag . ')', 'Ayarlar/AiDoktor', session('user_id'));
    return $this->response->setJSON(['success' => $sag === 'yok' ? 'Kaydedildi. Yalnızca yerleşik kural motoru kullanılacak.' : 'Kaydedildi. Sohbet yanıtları ' . ($sag === 'gemini' ? 'Google Gemini' : 'OpenAI') . ' ile zenginleştirilecek.']);
  }

  public function AiDoktorTest()
  {
    if (!$this->aiAdminMi()) {
      return $this->response->setStatusCode(403)->setJSON(['error' => 'Yetki yok']);
    }
    $ai = \App\Libraries\SistemDoktoru::ayarOku();
    $sag = (string) $this->request->getPost('saglayici');
    $model = trim((string) $this->request->getPost('model'));
    $key = trim((string) $this->request->getPost('anahtar'));
    if (in_array($sag, ['gemini', 'openai'], true)) { $ai['saglayici'] = $sag; }
    if ($model !== '') { $ai['model'] = $model; }
    if ($key !== '') { $ai['anahtar'] = $key; }
    if ($ai['saglayici'] === 'yok' || $ai['anahtar'] === '') {
      return $this->response->setJSON(['error' => 'Önce bir sağlayıcı seçip API anahtarı girin. (Anahtarsız da yerleşik motor çalışır.)']);
    }
    $d = new \App\Libraries\SistemDoktoru(null, $ai);
    $r = $d->aiTest();
    return $this->response->setJSON($r['ok'] ? ['success' => $r['mesaj']] : ['error' => 'Bağlantı kurulamadı: ' . $r['mesaj']]);
  }

  public function Ikon()
  {
    if (!IsAllowedViewModule('ikonAyarlariGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/Ikon",$viewData);
  }

  public function ItemListYukle()
  {
    if (!IsAllowedViewModule('ikonAyarlariGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    // Not: item_list.txt cp1254 olabildigi icin MIME (text/plain) kontrolu yapilmaz, yalnizca uzanti.
    $validated = $this->validate([
      'txt' => [
        'uploaded[txt]',
        'ext_in[txt,txt]',
      ],
    ]);
    if ($validated) {
      $txt   = $this->request->getFile('txt');
      $metin = file_get_contents($txt->getTempName());
      $protoVnums = array_column($this->ayarModel->ItemProtoCek(), 'vnum');
      $sonuc = \App\Libraries\IkonIcerik::coz($metin, FCPATH . 'assets/img/icon/', $protoVnums);
      if ($sonuc['listede'] < 1) {
        return responseResult('error', 'item_list.txt okunamadı: geçerli satır bulunamadı (sütunlar TAB ile ayrılmış olmalı).');
      }
      $db = \Config\Database::connect();
      $yazilan = \App\Libraries\IkonIcerik::yaz($db, $sonuc['kayit']);
      MultiDeleteFileCache('ItemIcon');
      LogAdd(lang('Ayarlar.kayit.itemlistYuklendi'),'Ayarlar/Ikon',session('user_id'));
      $msg = lang('Ayarlar.cikti.itemlistYuklendi') . ' (' . $sonuc['listede'] . ' satır, ' . $yazilan . ' eşya eşlendi';
      if ($sonuc['dosyaYok'] > 0) { $msg .= ', ' . $sonuc['dosyaYok'] . ' ikonun PNG dosyası yok → ikon.zip yükleyin'; }
      responseResult('success', $msg . ')');
    }else {
      responseResult('error',$this->validator->getErrors());
    }
  }

  public function IconZipYukle()
  {
    if (!IsAllowedViewModule('ikonAyarlariGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validated = $this->validate([
      'zip' => [
        'uploaded[zip]',
        'mime_in[zip,application/zip,application/octet-stream,application/x-zip-compressed,multipart/x-zip]',
        'ext_in[zip,zip]',
      ],
    ]);
    if ($validated) {
      $zip      = $this->request->getFile('zip');
      $tempName = $zip->getTempName();
      $unzip = new \App\Libraries\Unzip;
      $unzip->allow(array('png','jpeg','jpg'));
      $result = $unzip->extract($tempName, FCPATH.'assets/img/icon/');
      if ($result) {
        MultiDeleteFileCache('ItemIcon');
        LogAdd(lang('Ayarlar.kayit.iconYuklendi'),'Ayarlar/Ikon',session('user_id'));
        responseResult('success',lang('Ayarlar.cikti.iconYuklendi'));
      }else {
        responseResult('error',lang('Genel.bilinmeyenHata'));
      }
    }else {
      responseResult('error',$this->validator->getErrors());
    }
  }

  public function SMTP()
  {
    if (!IsAllowedViewModule('smtpAyarlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $db                             = \Config\Database::connect();
    $viewData['smtpGonderenIsim']   = $this->ayarModel->AyarCek('smtpGonderenIsim',$db);
    $viewData['smtpHost']           = $this->ayarModel->AyarCek('smtpHost',$db);
    $viewData['smtpEpostaAdresi']   = $this->ayarModel->AyarCek('smtpEpostaAdresi',$db);
    $viewData['smtpEpostaSifresi']  = $this->ayarModel->AyarCek('smtpEpostaSifresi',$db);
    $viewData['smtpPort']           = $this->ayarModel->AyarCek('smtpPort',$db);
    $viewData['smtpGuvenlik']       = $this->ayarModel->AyarCek('smtpGuvenlik',$db);
    return view("{$this->viewFolder}/SMTP",$viewData);
  }

  public function SMTPGuncelle()
  {
    if (!IsAllowedViewModule('smtpAyarlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validation =  \Config\Services::validation();
    $request    =  \Config\Services::request();
    $validation->setRules([
      'smtpGonderenIsim'  => ['label' => lang('Ayarlar.sayfa.smtpGonderenIsim'),  'rules'=> "required"],
      'smtpHost'          => ['label' => "Host",                                  'rules'=> "required"],
      'smtpEpostaAdresi'  => ['label' => lang('Ayarlar.sayfa.smtpEpostaAdresi'),  'rules'=> "required|valid_email"],
      'smtpEpostaSifresi' => ['label' => lang('Ayarlar.sayfa.smtpEpostaSifresi'), 'rules'=> "required"],
      'smtpPort'          => ['label' => "Port",                                  'rules'=> "required|integer"],
      'smtpGuvenlik'      => ['label' => lang('Ayarlar.sayfa.smtpGuvenlik'),      'rules'=> "required|in_list[yok,tls,ssl]"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db      = \Config\Database::connect();
      $kontrol = [
        'smtpGonderenIsim'  => $this->ayarModel->AyarCek('smtpGonderenIsim',$db),
        'smtpHost'          => $this->ayarModel->AyarCek('smtpHost',$db),
        'smtpEpostaAdresi'  => $this->ayarModel->AyarCek('smtpEpostaAdresi',$db),
        'smtpEpostaSifresi' => $this->ayarModel->AyarCek('smtpEpostaSifresi',$db),
        'smtpPort'          => $this->ayarModel->AyarCek('smtpPort',$db),
        'smtpGuvenlik'      => $this->ayarModel->AyarCek('smtpGuvenlik',$db),
      ];
      foreach ($kontrol as $key => $value) {
        if (!empty($value)) {
          $data = [
            'setting_content'  =>  $request->getPost($key)
          ];
          $result = $this->ayarModel->Guncelle($data,$key,$db);
        }else {
          $data = [
            'setting_name'    =>  $key,
            'setting_content' =>  $request->getPost($key)
          ];
          $result = $this->ayarModel->Ekle($data,$db);
        }
      }
      if ($result) {
        LogAdd(lang('Ayarlar.kayit.smtpAyarlariGuncellendi'),'Ayarlar/SMTP',session('user_id'));
        responseResult('success',lang('Ayarlar.cikti.smtpAyarlariGuncellendi'));
      }else {
        responseResult('error',lang('Genel.bilinmeyenHata'));
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function TestEPostaGonder()
  {
    if (!IsAllowedViewModule('smtpAyarlariniGuncelleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $validation =  \Config\Services::validation();
    $request    =  \Config\Services::request();
    $validation->setRules([
      'gonderilecekEPostaAdresi'  => ['label' => lang('Ayarlar.sayfa.gonderilecekEPostaAdresi'),'rules'=> "required|valid_email"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $info=[
        'to' => $request->getPost('gonderilecekEPostaAdresi'),
        'subject' => 'Test E-Posta Gönderimi',
        'message' => "Lorem ipsum dolor sit amet, consectetur adipisicing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum."
      ];
      $response = SendMail($info,true);
      if ($response) {
        LogAdd(lang('Ayarlar.kayit.gondermeIslemiBasarili',["email" => $request->getPost('gonderilecekEPostaAdresi')]),'Ayarlar/SMTP',session('user_id'));
        echo lang('Ayarlar.cikti.gondermeIslemiBasarili');
      }else {
        LogAdd(lang('Ayarlar.kayit.gondermeIslemiBasarisiz',["email" => $request->getPost('gonderilecekEPostaAdresi')]),'Ayarlar/SMTP',session('user_id'));
        echo lang('Ayarlar.cikti.gondermeIslemiBasarisiz');
      }
    }else {
      echo implode($validation->getErrors());
    }
    exit('<br><a href="'.base_url('Ayarlar/SMTP').'">'.lang('Hata.geriDon').'</a>');
  }

  // ------------------------------------------------------------------ Tasima ve Kurulum Modulu

  private function tasimaYetki()
  {
    $v = session('is_admin');
    return $v === true || $v === 1 || $v === '1' || $v === 'true';
  }

  private function tasimaDizin(): string
  {
    $d = WRITEPATH . 'tasima';
    if (!is_dir($d)) { @mkdir($d, 0770, true); }
    return $d;
  }

  public function Tasima()
  {
    if (!$this->tasimaYetki()) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData['kilitli']    = \MigrationTools::isLocked();
    $viewData['cfg']        = \ServerConfig::load();
    $viewData['zipVar']     = class_exists('ZipArchive');
    $viewData['dagitim']    = $this->dagitimDurum();
    $viewData['vdsPaket']   = \WizardTools::paketBul();
    $viewData['yedekler']   = \WizardTools::listBackups();
    $gy = glob($this->guncellemeDizin() . '/once_*.zip') ?: []; rsort($gy);
    $viewData['guncellemeYedekleri'] = array_map('basename', $gy);
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view("{$this->viewFolder}/Tasima", $viewData);
  }

  /** Buyuk dosyayi bellege almadan parca parca gonderir (CI download() tum dosyayi RAM'e okur) */
  private function buyukDosyaAkit(string $yol, string $ad): void
  {
    @set_time_limit(0);
    while (ob_get_level()) { @ob_end_clean(); }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $ad . '"');
    header('Content-Length: ' . filesize($yol));
    header('Cache-Control: no-store');
    $fh = fopen($yol, 'rb');
    while ($fh && !feof($fh) && !connection_aborted()) { echo fread($fh, 1048576); flush(); }
    if ($fh) { fclose($fh); }
    exit;
  }

  /** phpMyAdmin icin hazir SQL: panel_kurulum.sql | oyun_yardimci.sql */
  public function KurulumSql($tur = '')
  {
    if (!$this->tasimaYetki()) { return redirect()->to(base_url('YetkisizErisim')); }
    if ($tur === 'panel' && is_file(\WizardTools::panelSqlPath())) {
      LogAdd('panel_kurulum.sql indirildi', 'Ayarlar/Tasima', session('user_id'));
      return $this->response->download(\WizardTools::panelSqlPath(), null)->setFileName('panel_kurulum.sql');
    }
    if ($tur === 'oyun') {
      LogAdd('oyun_yardimci.sql indirildi', 'Ayarlar/Tasima', session('user_id'));
      $sql = \WizardTools::gameHelperSql(preg_match('/^[A-Za-z0-9_]{1,64}$/', (string) \Metin2DbName) ? \Metin2DbName : 'player');
      return $this->response->download('oyun_yardimci.sql', $sql);
    }
    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
  }

  /** Hazir serverinfo.py (veya serverinfo.py + root paketleme .bat ZIP'i) */
  public function KurulumServerinfo($tur = '')
  {
    if (!$this->tasimaYetki()) { return redirect()->to(base_url('YetkisizErisim')); }
    $cfg = \ServerConfig::load();
    $ports = array_values(array_filter(array_map('intval', (array) $cfg['p2pChannel'])));
    $si = \WizardTools::serverinfoPy($cfg['Metin2Host'], $ports ?: [12002]);
    if ($tur === 'zip' && class_exists('ZipArchive')) {
      $tmp = $this->tasimaDizin() . '/_cp_' . bin2hex(random_bytes(4)) . '.zip';
      $z = new \ZipArchive(); $z->open($tmp, \ZipArchive::CREATE);
      $z->addFromString('serverinfo.py', $si); $z->addFromString('ROOT_PAKETLEME.bat', \WizardTools::rootPackBat()); $z->close();
      $data = file_get_contents($tmp); @unlink($tmp);
      return $this->response->download('client_pack.zip', $data);
    }
    return $this->response->download('serverinfo.py', $si);
  }

  /** Yapilandirmayi parola korumali (AES-256-GCM) .m2profil olarak disa aktar */
  public function ProfilDisa()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    try {
      $icerik = \WizardTools::profileEncrypt(\ServerConfig::load(), (string) $this->request->getPost('parola'));
      LogAdd('Ayar profili (.key) şifreli olarak dışa aktarıldı', 'Ayarlar/Tasima', session('user_id'));
      return $this->response->setJSON(['ok' => true, 'dosya' => 'ayar_profili_' . date('Ymd_His') . '.key', 'icerik' => $icerik]);
    } catch (\Throwable $e) {
      return $this->response->setJSON(['ok' => false, 'msg' => $e->getMessage()]);
    }
  }

  /** Yanlis ayara karsi: yedek noktasindan server_config.php (ve istenirse panel DB) geri yukle */
  public function KurulumGeriAl()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    $r = \WizardTools::rollback((string) $this->request->getPost('ts'), (bool) $this->request->getPost('db'));
    if (!empty($r['ok'])) { LogAdd('Kurulum yapılandırması geri alındı: ' . $this->request->getPost('ts'), 'Ayarlar/Tasima', session('user_id')); }
    return $this->response->setJSON($r);
  }

  /** Mevcut yapilandirmayi simdi yedekle (rollback noktasi) */
  public function KurulumYedekAl()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    $b = \WizardTools::backup();
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = @new \mysqli(\SqlHost, \SqlUser, \SqlPassword, \SqlTable, \SqlPort);
    $db = false;
    if (!$m->connect_errno) { $db = \WizardTools::backupDb($m, $b['ts']); $m->close(); }
    LogAdd('Yapılandırma yedeği alındı: ' . $b['ts'], 'Ayarlar/Tasima', session('user_id'));
    return $this->response->setJSON(['ok' => true, 'ts' => $b['ts'], 'db' => $db]);
  }

  /** Panel <-> VDS uyumsuzlugunu gider: kanallar, portlar, adminpage sifresi ve saat VDS'ten CANLI okunup panel ayarina yazilir */
  public function VdsSenkron()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    $cfg = \ServerConfig::load();
    $pull = \WizardTools::pullFromVds($cfg['Metin2Host'], $cfg['SERVER_CONTROL_TOKEN'], $cfg['Metin2User'], $cfg['Metin2Password'], (int) $cfg['Metin2DbPort'], $cfg['Metin2DbName'], (int) $cfg['SERVER_CONTROL_PORT'], (string) ($cfg['ApiMod'] ?? 'tcp'), (int) ($cfg['SshPort'] ?? 22));
    if (!$pull['ok']) { return $this->response->setJSON(['ok' => false, 'msg' => $pull['err']]); }
    $anahtarlar = ['SERVER_CONTROL_PORT', 'p2pPassword', 'p2pChannel', 'p2pPorts', 'TimeZone', 'DbTimeZone'];
    $degisen = [];
    foreach ($anahtarlar as $k) {
      if (array_key_exists($k, $pull['cfg']) && $pull['cfg'][$k] !== $cfg[$k]) { $degisen[] = $k; }
    }
    $yaz = array_intersect_key($pull['cfg'], array_flip($anahtarlar));
    if ($degisen) {
      \WizardTools::backup();
      if (!\ServerConfig::update($yaz)) { return $this->response->setJSON(['ok' => false, 'msg' => 'Ayar dosyası yazılamadı: writable izni.']); }
    }
    LogAdd('VDS ile senkronlandı' . ($degisen ? ': ' . implode(', ', $degisen) : ' (fark yok)'), 'Ayarlar/Tasima', session('user_id'));
    return $this->response->setJSON(['ok' => true, 'degisen' => $degisen, 'kanallar' => $pull['channels'], 'notlar' => $pull['notes'],
      'msg' => $degisen ? count($degisen) . ' ayar VDS ile eşitlendi' : 'Panel ve VDS zaten uyumlu']);
  }

  public function KurulumuAc()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    $anahtar = \MigrationTools::unlock();
    LogAdd('Kurulum sihirbazı yeniden açıldı', 'Ayarlar/Tasima', session('user_id'));
    return $this->response->setJSON(['ok' => true, 'anahtar' => $anahtar, 'url' => base_url('Kurulum')]);
  }

  public function KurulumuKilitle()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    \MigrationTools::lock();
    LogAdd('Kurulum sihirbazı kilitlendi', 'Ayarlar/Tasima', session('user_id'));
    return $this->response->setJSON(['ok' => true]);
  }
  // ------------------------------------------------------------------ Hazir Dagitim Paketi (tek tikla kurulum ZIP'i)

  const DAGITIM_ZIP = 'Tek_Tikla_Kurulum.zip';

  /** Dagitim paketine ALINMAYACAK yollar (kok'e gore) */
  private function dagitimHaric(string $rel): bool
  {
    $dizinler = ['_yedek', '_yama_panel_src', 'tasarim_ornekleri', 'anka2patch', '.git', '.well-known', 'cgi-bin',
      'writable/backups', 'writable/panel_backups', 'writable/cache', 'writable/session', 'writable/logs', 'writable/debugbar',
      'writable/tasima', 'writable/wizard', 'writable/yedek_wipe', 'writable/client_pack', 'writable/uploads', 'baslangic_freebsd/__pycache__'];
    foreach ($dizinler as $d) {
      if ($rel === $d || strpos($rel, $d . '/') === 0) { return true; }
    }
    // oyuncu sitesi temalari: pakete yalnizca 'hira' girer (diger temalar sunucuda kalir, pakete dahil edilmez)
    if (preg_match('#^oyun/app/public/client/([^/]+)(/|$)#', $rel, $tm) && strtolower($tm[1]) !== 'hira') { return true; }
    foreach (explode('/', $rel) as $seg) {
      if (preg_match('/^(_test_|_yedek|_deneme|yedek$)/i', $seg) || preg_match('/(_yedek_|\.bak|__pycache__)/i', $seg) || $seg === 'Thumbs.db' || $seg === '.DS_Store') { return true; }
    }
    // koke ozgu gecici/yardimci dosyalar ve gizli veriler
    $dosyalar = '#^(Settings\.php\.anka2\.bak|sql\.sql|_phpmods\.php|_phpver\.php|_test_.*|inject_widget\.ps1|patch_canavar_reload_drop\.ps1|whell_drop_data_EXPORT\.txt|site_bakim/deneme_site\.php|writable/server_config\.php|writable/install\.(lock|key)|writable/files_kesif\.json|writable/kesif\.json|sql/tasima_metin2_panel\.sql|KURULUM_NOTLARI\.txt|GEREKLI_SISTEM_GEREKSINIMLERI\.txt)$#i';
    return (bool) preg_match($dosyalar, $rel) || (bool) preg_match('/\.(zip|pyc|tar\.gz|tgz)$/i', $rel);
  }

  private function dagitimGereksinimMetni(): string
  {
    $f = FCPATH . 'GEREKLI_SISTEM_GEREKSINIMLERI.txt';
    if (is_file($f)) { return (string) file_get_contents($f); }
    return "PANEL — GEREKLİ SİSTEM GEREKSİNİMLERİ\r\n\r\nHosting: PHP 7.4+, mysqli, curl, zip, writable/ izni.\r\nVDS: FreeBSD 14.x, SSH root, 8080 ve 3306 portları açık.\r\nKurulum: install.php açılır, 3 bölüm doldurulur, Kurulumu Başlat'a basılır.\r\n";
  }

  /** Dagitim paketinin durumu: yok | guncel | eski */
  private function dagitimDurum(): array
  {
    $yol = $this->tasimaDizin() . '/' . self::DAGITIM_ZIP;
    if (!is_file($yol)) { return ['durum' => 'yok', 'boyut' => 0, 'tarih' => 0]; }
    $zt = filemtime($yol); $en = 0; $root = rtrim(FCPATH, '/\\');
    $izle = [$root . '/GEREKLI_SISTEM_GEREKSINIMLERI.txt', $root . '/install.php', $root . '/app/Config/WizardTools.php', $root . '/app/Config/MigrationTools.php', $root . '/app/Config/ServerConfig.php', $root . '/app/Models/Otopack_model.php', $root . '/app/Controllers/Otopack.php', $root . '/app/Controllers/OtonomFiles.php', $root . '/app/Views/Ayarlar/_otonom_files.php', $root . '/app/Views/Ayarlar/Tasima.php', $root . '/app/Controllers/OtopilotMerkezi.php', $root . '/app/Views/OtopilotMerkezi/Index.php', $root . '/assets/css/otopilot.css', $root . '/app/Views/Static/Menu.php', $root . '/app/Config/Routes.php', $root . '/writable/otopack/istemci/Otopack.exe'];
    foreach (glob($root . '/baslangic_freebsd/*') ?: [] as $x) { $izle[] = $x; }
    foreach ($izle as $x) { if (is_file($x)) { $en = max($en, filemtime($x)); } }
    return ['durum' => $en > $zt ? 'eski' : 'guncel', 'boyut' => filesize($yol), 'tarih' => $zt];
  }

  public function DagitimPaketiOlustur()
  {
    if (!$this->tasimaYetki()) {
      return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']);
    }
    if (!class_exists('ZipArchive')) {
      return $this->response->setJSON(['ok' => false, 'msg' => 'PHP zip eklentisi yüklü değil']);
    }
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');
    ignore_user_abort(true);
    $root   = rtrim(FCPATH, '/\\');
    $tmpSql = $this->tasimaDizin() . '/_sema_' . bin2hex(random_bytes(4)) . '.sql';
    $tmpZip = $this->tasimaDizin() . '/_dagitim_' . bin2hex(random_bytes(4)) . '.zip';
    $hedef  = $this->tasimaDizin() . '/' . self::DAGITIM_ZIP;
    try {
      // 1) Temiz sema: canli panel veritabaninin TUM tablolari (veri yok; yalniz arama/ikon/harita sozlukleri ve ayar iskeleti)
      mysqli_report(MYSQLI_REPORT_OFF);
      $m = new \mysqli(SqlHost, SqlUser, SqlPassword, SqlTable, SqlPort);
      if ($m->connect_errno) { throw new \RuntimeException('Panel veritabanına bağlanılamadı: ' . $m->connect_error); }
      $sema = \MigrationTools::schemaDump($m, $tmpSql,
        ['item_attr_id', 'item_attr_text', 'item_icon', 'map_index', 'ishop_item_extra', 'settings'],
        ['*_yedek_*'], ['siteAdi', 'footerYazisi', 'javascriptKodlari', 'smtpPort', 'smtpGuvenlik', 'aiSaglayici', 'aiModel']);
      $m->close();

      // 2) ZIP
      $zip = new \ZipArchive();
      if ($zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) { throw new \RuntimeException('Zip dosyası oluşturulamadı (writable/tasima yazılabilir mi?)'); }
      $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
      $dosya = 0;
      foreach ($it as $yol => $info) {
        $rel = str_replace('\\', '/', substr($yol, strlen($root) + 1));
        if ($this->dagitimHaric($rel)) { continue; }
        if ($info->isDir()) { continue; }
        if ($rel === 'sql/panel_schema.sql') { continue; }   // taze sema asagida eklenir
        $zip->addFile($yol, $rel); $dosya++;
      }
      foreach (['writable/cache', 'writable/session', 'writable/logs', 'writable/wizard', 'writable/tasima', 'otopack'] as $d) { $zip->addEmptyDir($d); }
      $zip->addFile($tmpSql, 'sql/panel_schema.sql');
      $anahtar = '';
      $gereksinim = $this->dagitimGereksinimMetni();
      $zip->addFromString('GEREKLI_SISTEM_GEREKSINIMLERI.txt', $gereksinim);
      $zip->addFromString('KURULUM_NOTLARI.txt', "PANEL — TEK PAKETLİ KURULUM  (" . date('d.m.Y H:i') . ")\r\n"
        . "====================================================\r\n\r\n"
        . " 1) GEREKLI_SISTEM_GEREKSINIMLERI.txt dosyasını okuyun.\r\n"
        . " 2) Bu ZIP'i sitenizin ana dizinine (public_html) yükleyip \"Extract / Çıkar\" yapın.\r\n"
        . " 3) vds_hepsi.tar.gz paketini (yaklaşık 400 MB) aynı klasöre FTP/cPanel ile koyun — kurulum \"Hazır Paket Bulundu\" diye tanır.\r\n"
        . "    Koymazsanız kurulum ekranından seçersiniz; paket 5 MB'lık parçalarla yüklenir (hosting yükleme limiti sorun olmaz).\r\n"
        . " 4) Tarayıcıdan  http://ALAN-ADINIZ/install.php  adresini açın, kurulum türünü seçin (Hazır Paket / Kendi Dosyalarım / Kurulu Oyuna Bağla) ve 3 bölümü doldurun:\r\n"
        . "      Bölüm 1: Site Veritabanı (ad, kullanıcı, şifre)\r\n"
        . "      Bölüm 2: Oyun Sunucusu (VDS IP, SSH root şifresi; seçilen karta göre paket ya da game/mysql/source arşivleri)\r\n"
        . "      Bölüm 3: Panel Yönetici Hesabı\r\n"
        . "    \"Kurulumu Başlat\"a basın. Sihirbaz ön kontrol yapar, paketi VDS'e aktarır, VDS'te arka planda kurar ve canlı ilerleme gösterir.\r\n"
        . " 5) Kurulum bitince Başlangıç Kartı açılır: Hazır Oyun Bağlantı Paketi (.zip) ve tüm bilgiler (.txt) indirilebilir; ekran otomatik kilitlenir. \"Kurulum Günlüğünü İndir\" ile kaydı saklayabilirsiniz.\r\n\r\n"
        . "NOT: Kurulum ekranı kurulum bitene kadar herkese açıktır; ZIP'i açar açmaz kurulumu yapın.\r\n");
      $zip->close();
      @unlink($tmpSql);
      if (is_file($hedef)) { @unlink($hedef); }
      if (!@rename($tmpZip, $hedef)) { throw new \RuntimeException('Paket kaydedilemedi'); }
      LogAdd('Hazır dağıtım paketi oluşturuldu: ' . self::DAGITIM_ZIP, 'Ayarlar/Tasima', session('user_id'));
      return $this->response->setJSON(['ok' => true, 'dosya' => self::DAGITIM_ZIP, 'boyut' => filesize($hedef), 'adet' => $dosya, 'tablo' => $sema['tables'],
        'anahtar' => $anahtar, 'url' => base_url('Ayarlar/DagitimIndir')]);
    } catch (\Throwable $e) {
      @unlink($tmpSql); @unlink($tmpZip);
      log_message('error', 'Dagitim paketi: ' . $e->getMessage());
      return $this->response->setJSON(['ok' => false, 'msg' => $e->getMessage()]);
    }
  }

  // ------------------------------------------------------------------ Guncelleme ZIP'i (mevcut ayarlar korunarak panel dosyalarini yeniler)

  private function guncellemeDizin(): string
  {
    $d = $this->tasimaDizin() . '/guncelleme';
    if (!is_dir($d)) { @mkdir($d, 0770, true); }
    return $d;
  }

  /** Guncellemede ASLA dokunulmayan yollar: ayarlar, yedekler, yuklenen veriler, otopack icerigi */
  private function guncellemeKorunan(string $rel): bool
  {
    $rel = ltrim($rel, '/');
    if (preg_match('#^(writable|otopack|_yedek|\.git|\.well-known|cgi-bin)(/|$)#i', $rel)) { return true; }
    if (preg_match('#^(\.htaccess|\.user\.ini|php\.ini|robots\.txt|favicon\.ico)$#i', $rel)) { return true; }
    if (preg_match('#^oyun/app/config/(database|gamedatabase)\.php$#i', $rel)) { return true; }   // oyuncu sitesi baglanti ayarlari
    if (preg_match('#^public/(uploads|logo|favicon)(/|$)#i', $rel)) { return true; }
    return false;
  }

  public function GuncellemeParca()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    $part = $this->guncellemeDizin() . '/yukleme.part';
    $off = (int) $this->request->getPost('offset');
    clearstatcache(true, $part);
    $cur = is_file($part) ? (int) filesize($part) : 0;
    if ($off === 0 && $cur > 0) { @unlink($part); $cur = 0; }
    if ($off !== $cur) { return $this->response->setJSON(['ok' => false, 'beklenen' => $cur]); }
    $f = $this->request->getFile('parca');
    if (!$f || !$f->isValid()) { return $this->response->setJSON(['ok' => false, 'msg' => 'Parça alınamadı (hosting yükleme limiti: ' . ini_get('upload_max_filesize') . ')']); }
    $in = fopen($f->getTempName(), 'rb'); $out = fopen($part, 'ab');
    $n = stream_copy_to_stream($in, $out); fclose($in); fclose($out);
    if ($n === false) { return $this->response->setJSON(['ok' => false, 'msg' => 'Parça yazılamadı: disk dolu olabilir']); }
    clearstatcache(true, $part);
    return $this->response->setJSON(['ok' => true, 'boyut' => (int) filesize($part)]);
  }

  /** Yuklenen ZIP'i uygular: once degisecek dosyalarin yedegi alinir, ayarlar ve veriler korunur */
  public function GuncellemeUygula()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    if (!class_exists('ZipArchive')) { return $this->response->setJSON(['ok' => false, 'msg' => 'PHP zip eklentisi yüklü değil']); }
    @set_time_limit(0); @ini_set('memory_limit', '512M'); ignore_user_abort(true);
    $part = $this->guncellemeDizin() . '/yukleme.part';
    $toplam = (int) $this->request->getPost('toplam');
    clearstatcache(true, $part);
    if (!is_file($part) || ($toplam > 0 && filesize($part) !== $toplam)) { return $this->response->setJSON(['ok' => false, 'msg' => 'Yükleme eksik; dosyayı yeniden seçip tekrar deneyin.']); }
    $root = rtrim(str_replace('\\', '/', FCPATH), '/');
    $z = new \ZipArchive();
    if ($z->open($part) !== true) { @unlink($part); return $this->response->setJSON(['ok' => false, 'msg' => 'Dosya geçerli bir ZIP değil']); }
    // Tek ust klasorle paketlenmis ZIP'lerde (ornek: panel/app/...) ust klasor otomatik atlanir
    $onek = null;
    for ($i = 0; $i < $z->numFiles; $i++) {
      $ad = str_replace('\\', '/', (string) $z->getNameIndex($i));
      $ilk = strpos($ad, '/') === false ? '' : substr($ad, 0, strpos($ad, '/') + 1);
      if ($onek === null) { $onek = $ilk; } elseif ($onek !== $ilk) { $onek = ''; break; }
    }
    $onek = (string) $onek;
    if ($onek !== '' && $z->locateName($onek . 'app/Config/ServerConfig.php') === false && $z->locateName($onek . 'index.php') === false) { $onek = ''; }
    // Panel paketi mi? (yanlis ZIP'in siteyi bozmasini engeller)
    $panelMi = $z->locateName($onek . 'app/Config/ServerConfig.php') !== false || $z->locateName($onek . 'app/Controllers/Ayarlar.php') !== false || $z->locateName($onek . 'install.php') !== false;
    if (!$panelMi) { $z->close(); @unlink($part); return $this->response->setJSON(['ok' => false, 'msg' => 'Bu ZIP bir panel paketi gibi görünmüyor (app/ klasörü yok).']); }

    $ts = date('Ymd_His');
    $yedekYol = $this->guncellemeDizin() . '/once_' . $ts . '.zip';
    $yd = new \ZipArchive();
    if ($yd->open($yedekYol, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) { $z->close(); return $this->response->setJSON(['ok' => false, 'msg' => 'Güncelleme öncesi yedek oluşturulamadı']); }
    $yazilacak = []; $atlanan = 0; $yeniDosyalar = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
      $ad = str_replace('\\', '/', (string) $z->getNameIndex($i));
      if ($onek !== '') { if (strpos($ad, $onek) !== 0) { continue; } $ad = substr($ad, strlen($onek)); }
      if ($ad === '' || substr($ad, -1) === '/') { continue; }
      if (strpos($ad, '..') !== false || $ad[0] === '/' || preg_match('#^[A-Za-z]:#', $ad) || strpos($ad, "\0") !== false) { $atlanan++; continue; }
      if ($this->guncellemeKorunan($ad) || preg_match('/\.(bak|bak_\w+)$|_yedek_/i', $ad)) { $atlanan++; continue; }
      $hedef = $root . '/' . $ad;
      if (is_file($hedef)) { $yd->addFile($hedef, $ad); } else { $yeniDosyalar[] = $ad; }
      $yazilacak[$i] = $ad;
    }
    $yd->addFromString('_m2_yeni_dosyalar.json', json_encode($yeniDosyalar, JSON_UNESCAPED_UNICODE));
    $yd->close();
    \WizardTools::backup();   // server_config yedegi (Ayarlar > Rollback listesinde gorunur)

    $yazildi = 0; $hata = [];
    foreach ($yazilacak as $i => $ad) {
      $hedef = $root . '/' . $ad;
      if (!is_dir(dirname($hedef))) { @mkdir(dirname($hedef), 0775, true); }
      $veri = $z->getFromIndex($i);
      if ($veri === false) { $hata[] = $ad; continue; }
      $tmp = $hedef . '.m2yeni';
      if (@file_put_contents($tmp, $veri) === false || !@rename($tmp, $hedef)) { @unlink($tmp); $hata[] = $ad; continue; }
      $yazildi++;
    }
    $z->close();
    @unlink($part);
    if (function_exists('opcache_reset')) { @opcache_reset(); }
    $hepsi = glob($this->guncellemeDizin() . '/once_*.zip') ?: []; rsort($hepsi);
    foreach (array_slice($hepsi, 5) as $eski) { @unlink($eski); }
    LogAdd('Panel güncelleme ZIP’i uygulandı: ' . $yazildi . ' dosya (' . count($hata) . ' hata), yedek ' . basename($yedekYol), 'Ayarlar/Tasima', session('user_id'));
    return $this->response->setJSON(['ok' => !$hata, 'yazildi' => $yazildi, 'atlanan' => $atlanan, 'yedek' => basename($yedekYol),
      'msg' => $hata ? $yazildi . ' dosya güncellendi ama ' . count($hata) . ' dosya yazılamadı (izin): ' . implode(', ', array_slice($hata, 0, 5)) . ' — “Güncellemeyi Geri Al” ile eski hale dönebilirsiniz.'
                     : 'Güncelleme tamamlandı: ' . $yazildi . ' dosya yenilendi, ' . $atlanan . ' korunan dosyaya dokunulmadı (ayarlar, yedekler, otopack).']);
  }

  /** Son guncellemeyi geri alir: yedek ZIP'teki dosyalar geri yazilir, guncellemeyle gelen yeni dosyalar silinir */
  public function GuncellemeGeriAl()
  {
    if (!$this->tasimaYetki()) { return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'msg' => 'Yetkisiz']); }
    $ad = basename((string) $this->request->getPost('yedek'));
    $yol = $this->guncellemeDizin() . '/' . $ad;
    if (!preg_match('/^once_\d{8}_\d{6}\.zip$/', $ad) || !is_file($yol)) { return $this->response->setJSON(['ok' => false, 'msg' => 'Güncelleme yedeği bulunamadı']); }
    @set_time_limit(0);
    $root = rtrim(str_replace('\\', '/', FCPATH), '/');
    $z = new \ZipArchive();
    if ($z->open($yol) !== true) { return $this->response->setJSON(['ok' => false, 'msg' => 'Yedek açılamadı']); }
    $n = 0; $sil = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
      $a = (string) $z->getNameIndex($i);
      if ($a === '_m2_yeni_dosyalar.json') {
        foreach ((array) json_decode((string) $z->getFromIndex($i), true) as $yeni) {
          if (is_string($yeni) && strpos($yeni, '..') === false && !$this->guncellemeKorunan($yeni) && is_file($root . '/' . $yeni) && @unlink($root . '/' . $yeni)) { $sil++; }
        }
        continue;
      }
      if (strpos($a, '..') !== false || $this->guncellemeKorunan($a)) { continue; }
      if (@file_put_contents($root . '/' . $a, $z->getFromIndex($i)) !== false) { $n++; }
    }
    $z->close();
    if (function_exists('opcache_reset')) { @opcache_reset(); }
    LogAdd('Panel güncellemesi geri alındı (' . $ad . ')', 'Ayarlar/Tasima', session('user_id'));
    return $this->response->setJSON(['ok' => true, 'msg' => 'Güncelleme geri alındı: ' . $n . ' dosya eski haline döndü, ' . $sil . ' yeni dosya kaldırıldı.']);
  }

  public function DagitimIndir()
  {
    if (!$this->tasimaYetki()) { return redirect()->to(base_url('YetkisizErisim')); }
    $yol = $this->tasimaDizin() . '/' . self::DAGITIM_ZIP;
    if (!is_file($yol)) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
    LogAdd('Hazır dağıtım paketi indirildi', 'Ayarlar/Tasima', session('user_id'));
    $this->buyukDosyaAkit($yol, self::DAGITIM_ZIP);
  }

  // ------------------------------------------------------------------ Sunucu & Baglanti Kasasi (yonetici sifresiyle 10 dk acilir)
  private function kasaAcik(): bool
  {
    return (int) session('kasa_until') > time();
  }

  public function BaglantiKasasi()
  {
    if (!$this->tasimaYetki()) { return redirect()->to(base_url('YetkisizErisim')); }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData['acik']  = $this->kasaAcik();
    $viewData['kalan'] = $viewData['acik'] ? (int) session('kasa_until') - time() : 0;
    $viewData['hata']  = (string) session()->getFlashdata('kasa_hata');
    $viewData['cfg']   = $viewData['acik'] ? \ServerConfig::load() : [];
    if ($viewData['acik']) { LogAdd('Bağlantı kasası görüntülendi', 'Ayarlar/BaglantiKasasi', session('user_id')); }
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view("{$this->viewFolder}/BaglantiKasasi", $viewData);
  }

  /** Yonetici sifresi dogruysa kasayi 10 dakikalik aciar; 5 yanlis denemede 5 dk beklenir */
  public function BaglantiKasasiAc()
  {
    if (!$this->tasimaYetki()) { return redirect()->to(base_url('YetkisizErisim')); }
    $git = redirect()->to(base_url('Ayarlar/BaglantiKasasi'));
    if ((int) session('kasa_blok') > time()) { return $git->with('kasa_hata', 'Çok fazla yanlış deneme: ' . ceil(((int) session('kasa_blok') - time()) / 60) . ' dakika sonra tekrar deneyin.'); }
    $sifre = (string) $this->request->getPost('kasa_sifre');
    $u = \Config\Database::connect()->table('users')->where('user_id', session('user_id'))->get()->getRow();
    usleep(400000);
    if (!$u || $sifre === '' || !password_verify($sifre, (string) $u->user_password)) {
      $n = (int) session('kasa_deneme') + 1;
      session()->set('kasa_deneme', $n);
      if ($n >= 5) { session()->set(['kasa_blok' => time() + 300, 'kasa_deneme' => 0]); }
      LogAdd('Bağlantı kasası: yanlış şifre denemesi', 'Ayarlar/BaglantiKasasi', session('user_id'));
      return $git->with('kasa_hata', 'Şifre yanlış.');
    }
    session()->set(['kasa_until' => time() + 600, 'kasa_deneme' => 0]);
    LogAdd('Bağlantı kasası açıldı (10 dk)', 'Ayarlar/BaglantiKasasi', session('user_id'));
    return $git;
  }

  public function BaglantiKasasiKapat()
  {
    if (!$this->tasimaYetki()) { return redirect()->to(base_url('YetkisizErisim')); }
    session()->remove('kasa_until');
    return redirect()->to(base_url('Ayarlar/BaglantiKasasi'));
  }
}
