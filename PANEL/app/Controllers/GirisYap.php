<?php

namespace App\Controllers;
use App\Controllers\BaseController;

class GirisYap extends BaseController
{
  public $viewFolder = "";

  public function __construct()
  {
    $this->viewFolder = "GirisYap";
  }

  public function Index()
  {
    if (session('user_id')) {
      return redirect()->to(base_url('Anasayfa/Index'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData['sunucuOnline'] = true;
    try {
      $db = \Config\Database::connect();
      $viewData['sunucuOnline'] = (bool)$db->query('SELECT 1')->getRow();
    } catch (\Throwable $e) {
      $viewData['sunucuOnline'] = false;
    }
    return view("{$this->viewFolder}/Index",$viewData);
  }

  // Giris denemesini tarih/IP/tarayici bilgisiyle panel log tablosuna yazar
  protected function GirisLogu($mesaj,$kullaniciAdi,$userId = 0)
  {
    $ua = substr(trim((string)$this->request->getUserAgent()),0,180);
    $ip = $this->request->getIPAddress();
    $kullaniciAdi = substr(preg_replace('/[^\p{L}\p{N}_.@-]/u','?',(string)$kullaniciAdi),0,50);
    LogAdd(
      $mesaj.' | Kullanıcı: '.$kullaniciAdi.' | IP: '.$ip.' | Tarayıcı: '.esc($ua).' | Tarih: '.date('d.m.Y H:i:s'),
      '#',
      $userId
    );
  }

  protected function SureYazi($saniye)
  {
    return floor($saniye/60).' dk '.str_pad($saniye%60,2,'0',STR_PAD_LEFT).' sn';
  }

  public function GirisYap()
  {
    if (session('user_id')){
      responseResult('error',lang('GirisYap.cikti.girisYapilmisLutfenSayfayiYenile'));
    }
    $validation =  \Config\Services::validation();
    $request    =  \Config\Services::request();
    $ip         =  $request->getIPAddress();
    $validation->setRules([
      'name'      => ['label' => lang('Genel.kullaniciAdi'),  'rules'=> "required"],
      'password'  => ['label' => lang('Genel.sifre'),         'rules'=> "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $girisYapModel  = model('Giris_yap_model');
      $db             = \Config\Database::connect();
      $name           = $request->getPost('name');

      // Brute-force: IP kilitliyse hic sorgu yapmadan reddet
      $kilit = $girisYapModel->KilitKalanSaniye($ip,$db);
      if ($kilit > 0) {
        responseResult('error',lang('GirisYap.cikti.kilitli',[$this->SureYazi($kilit)]),['locked'=>$kilit]);
      }

      $kontrol        = $girisYapModel->Kontrol($name,$db);
      if ($kontrol){
        if (!password_verify($request->getPost('password'),$kontrol->user_password)) {
          $this->BasarisizYanit($girisYapModel,$db,$ip,$name,$kontrol->user_id);
        }else if($kontrol->user_status=="0") {
          $this->GirisLogu('Başarısız giriş (engelli hesap)',$name,$kontrol->user_id);
          responseResult('error',lang('GirisYap.cikti.hesapBanli'));
        }
        $girisYapModel->DenemeleriTemizle($ip,$db);
        $rememberMeToken = CreateToken('BeniHatirla',$db);
        if ($request->getPost('remember')){
          $data = [
            'user_token'        => $rememberMeToken,
            'user_login_date'   => date('Y-m-d H:i:s'),
            'user_end_session'  => "0",
          ];
          $girisYapModel->Guncelle($data,$kontrol->user_id,$db);
          setcookie(cookieKey,$rememberMeToken,time()+MONTH,'/','');
        }else {
          $data = [
            'user_login_date'  => date('Y-m-d H:i:s'),
            'user_end_session' => "0",
          ];
          $girisYapModel->Guncelle($data,$kontrol->user_id,$db);
        }
        session()->set('user_role',json_decode($kontrol->user_role));
        session()->set('user_id',$kontrol->user_id);
        session()->set('is_admin',($kontrol->user_rank=="9"?true:false));
        $alert = [
          'type' => "success",
          'text' => lang('GirisYap.cikti.girisBasarili')
        ];
        session()->setFlashdata('alert',$alert);
        $this->GirisLogu(lang('GirisYap.kayit.girisBasarili'),$name,$kontrol->user_id);
        responseResult('success',lang('GirisYap.cikti.girisBasarili'));
      }else{
        $this->BasarisizYanit($girisYapModel,$db,$ip,$name,0);
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  protected function BasarisizYanit($girisYapModel,$db,$ip,$name,$userId)
  {
    $kalanHak = 0;
    $kilitlendi = $girisYapModel->BasarisizDenemeEkle($ip,$db,$kalanHak);
    $this->GirisLogu(lang('GirisYap.kayit.bilgilerHatali').($kilitlendi?' IP 10 dakika kilitlendi.':''),$name,$userId);
    if ($kilitlendi) {
      responseResult('error',lang('GirisYap.cikti.kilitli',[$this->SureYazi($girisYapModel::KILIT_SANIYE)]),['locked'=>$girisYapModel::KILIT_SANIYE]);
    }
    responseResult('error',lang('GirisYap.cikti.bilgilerHatali').' '.lang('GirisYap.cikti.kalanHak',[$kalanHak]));
  }

  public function CikisYap()
  {
    if (session('user_id')){
      LogAdd(lang('CikisYap.kayit.cikisYapildi'),'#',session('user_id'));
      session()->removeTempdata('user_role');
      session()->removeTempdata('user_id');
      session()->removeTempdata('is_admin');
      if (get_cookie(cookieKey)){
        setcookie(cookieKey,"",-1,'/','');
      }
      $alert = [
        'type' => "success",
        'text' => lang('CikisYap.cikti.cikisYapildi')
      ];
      session()->setFlashdata('alert',$alert);
      return redirect()->to(base_url('GirisYap'));
    }else {
      return redirect()->to(base_url('GirisYap'));
    }
  }
}
