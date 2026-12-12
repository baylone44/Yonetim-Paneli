<?php

namespace App\Controllers;
use App\Controllers\BaseController;

class Oyuncu extends BaseController
{
  public $viewFolder  = "";
  public $oyuncuModel = "";

  public function __construct()
  {
    $this->viewFolder   = "Oyuncu";
    $this->oyuncuModel  = model('Oyuncu_model');
    helper('Oyuncu');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  public function Ara()
  {
    if (!IsAllowedViewModule('oyuncuArayabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'user_column' => ['rules' => "required|in_list[id,login,mail,name]"],
      'user_search' => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db             = \Config\Database::connect('metin2');
      if ($request->getPost('user_column')=="name") {
        $oyuncuKontrol  = $this->oyuncuModel->KarakterAra($request->getPost('user_column'),$request->getPost('user_search'),$db);
      }else {
        $oyuncuKontrol  = $this->oyuncuModel->OyuncuAra($request->getPost('user_column'),$request->getPost('user_search'),$db);
      }
      if (!$oyuncuKontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }
      if ($request->getPost('user_column')=="name") {
        $response['link'] = base_url('Oyuncu/Karakter/'.$oyuncuKontrol->id);
      }else {
        $response['link'] = base_url('Oyuncu/Detay/'.$oyuncuKontrol->id);
      }
      responseResult('success',true,$response);
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function Detay($id=0)
  {
    if (!IsAllowedViewModule('oyuncuArayabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    DeleteFileCache('OyuncuDetay-'.Permalink($id));
    DeleteFileCache('OyuncuHesaplari-'.Permalink($id));
    $oyuncuKontrol = $this->oyuncuModel->OyuncuDetay($id);
    if (!$oyuncuKontrol) {
      return redirect()->to(base_url('Hata'));
    }else {
      $viewData['oyuncuDetay']  = $oyuncuKontrol;
      $viewData['hesaplar']     = $this->oyuncuModel->OyuncuHesaplari($id);
      $viewData['bayrak']       = $this->oyuncuModel->OyuncuBayrak($id);
      // ban durumu veritabani saatiyle belirlenir (panel saati farkli olabilir)
      try {
        $viewData['hesapYasakli'] = model('Yasak_model')->IsBanned(\Config\Database::connect('metin2'),(int)$oyuncuKontrol->id);
      } catch (\Throwable $e) {
        $viewData['hesapYasakli'] = $oyuncuKontrol->status!="OK" || strtotime($oyuncuKontrol->availDt)>time();
      }
      $db0    = \Config\Database::connect('metin2');
      $hl     = is_array($viewData['hesaplar']) ? $viewData['hesaplar'] : [];
      $pidler = array_map(function($h){ return (int)$h->id; },$hl);
      $viewData['pidler']  = $pidler;
      $viewData['sayilar'] = $this->oyuncuModel->HesapSayilari($oyuncuKontrol->id,$pidler,$db0);
      $yh = $this->oyuncuModel->YanHesaplar($oyuncuKontrol,$db0);
      $viewData['sayilar']['yan'] = count($yh['hesaplar']);
      $sonOyun = $oyuncuKontrol->last_play ?? null;
      foreach ($hl as $h) { if (!empty($h->last_play) && strcmp((string)$h->last_play,(string)$sonOyun)>0) { $sonOyun = $h->last_play; } }
      $viewData['sonOyun']  = $sonOyun;
      // Gercek durum: oyunun WHERE cevabi. Baglanti/eski core yoksa son_giris tahminine dus.
      $cev = []; $gercek = false; $kok = new \App\Libraries\OyunKomut();
      foreach (array_slice($hl,0,12) as $h) {
        $on = null;
        if (p2pStatus==1) { $d = $kok->Konum((string)$h->name); if ($d['durum']==='LOCAL' || $d['durum']==='REMOTE') { $on = true; $gercek = true; } elseif ($d['durum']==='OFFLINE') { $on = false; $gercek = true; } }
        $cev[(int)$h->id] = $on;
      }
      $viewData['cevrimiciKar'] = $cev;
      $viewData['cevrimici'] = $gercek ? in_array(true,$cev,true) : OyuncuCevrimici($sonOyun);
      LogAdd(lang('Oyuncu.kayit.oyuncuDetayGirildi',['login' => $oyuncuKontrol->login]),'Oyuncu/Detay/'.$oyuncuKontrol->id,session('user_id'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/Detay",$viewData);
  }

  public function EPostaDegistir()
  {
    if (!IsAllowedViewModule('oyuncuEpostaDegistirebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'email' => ['label' => lang('Genel.eposta'),  'rules' => "required|valid_email"],
      'id'    => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        if ($kontrol->email==$request->getPost('email')) {
          responseResult('error',lang('Oyuncu.cikti.degisilenVeriAyni'));
        }
        $data = [
          'email' =>  $request->getPost('email'),
        ];
        $result = $this->oyuncuModel->Guncelle($data,$kontrol->id,$db);
        if ($result) {
          DeleteFileCache('OyuncuDetay-'.$kontrol->id);
          LogAdd(lang('Oyuncu.kayit.epostaDegistirildi',['login' => $kontrol->login, 'old_email' => $kontrol->email, 'new_email' => $request->getPost('email')]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          responseResult('success',lang('Oyuncu.cikti.epostaDegistirildi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function TelefonDegistir()
  {
    if (!IsAllowedViewModule('oyuncuTelefonDegistirebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'phone1'  => ['label' => lang('Genel.telefon'),  'rules' => "required|integer"],
      'id'      => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        if ($kontrol->phone1==$request->getPost('phone1')) {
          responseResult('error',lang('Oyuncu.cikti.degisilenVeriAyni'));
        }
        $data = [
          'phone1' =>  $request->getPost('phone1'),
        ];
        $result = $this->oyuncuModel->Guncelle($data,$kontrol->id,$db);
        if ($result) {
          DeleteFileCache('OyuncuDetay-'.$kontrol->id);
          LogAdd(lang('Oyuncu.kayit.telefonDegistirildi',['login' => $kontrol->login, 'old_phone' => $kontrol->phone1, 'new_phone' => $request->getPost('phone1')]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          responseResult('success',lang('Oyuncu.cikti.telefonDegistirildi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function SifreDegistir()
  {
    if (!IsAllowedViewModule('oyuncuTelefonDegistirebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'password'  => ['label' => lang('Genel.sifre'),  'rules' => "required|min_length[5]|max_length[16]"],
      'id'        => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      // Oyun istemcisi bosluk / Turkce karakter / 16 karakterden uzun sifreyle giris yapamaz
      if (!preg_match('/^[\x21-\x7E]+\z/', (string) $request->getPost('password'))) {
        responseResult('error','Şifrede boşluk ve Türkçe karakter kullanılamaz');
      }
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        $data = [
          'password' =>  MysqlPasswordHash($request->getPost('password')),
        ];
        $result = $this->oyuncuModel->Guncelle($data,$kontrol->id,$db);
        if ($result) {
          DeleteFileCache('OyuncuDetay-'.$kontrol->id);
          LogAdd(lang('Oyuncu.kayit.sifreDegistirildi',['login' => $kontrol->login]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          if (p2pStatus==1) {
            @set_time_limit(15);
            foreach (p2pPorts as $key => $value) {
              @SendServer($kontrol->login,"DC",$value);
            }
          }
          responseResult('success',lang('Oyuncu.cikti.sifreDegistirildi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function BayrakDegistir()
  {
    if (!IsAllowedViewModule('oyuncuBayrakDegistirebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'empire'  => ['label' => lang('Oyuncu.sayfa.bayrak'),  'rules' => "required|in_list[1,2,3]"],
      'id'      => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        $data = [
          'empire' =>  $request->getPost('empire'),
        ];
        $result = $this->oyuncuModel->BayrakGuncelle($data,$kontrol->id,$db);
        if ($result) {
          DeleteFileCache('OyuncuBayrak-'.$kontrol->id);
          LogAdd(lang('Oyuncu.kayit.bayrakDegistirildi',['login' => $kontrol->login]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          responseResult('success',lang('Oyuncu.cikti.bayrakDegistirildi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function AjaxNesneMarket($id=0)
  {
    if (!IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db             = \Config\Database::connect('metin2');
    $request        = \Config\Services::request();
    $oyuncuKontrol  = $this->oyuncuModel->OyuncuDetay($id);
    if (!$oyuncuKontrol) {
      return redirect()->to(base_url('Hata'));
    }else {
      $hesaplar = $this->oyuncuModel->OyuncuHesaplari($id);
      $hesapId = [];
      foreach ($hesaplar as $key => $value) {
        $hesapId[] = $value->id;
      }
    }
    if (empty($hesapId)) {
      $yaz = [];
    }
    if (!isset($yaz)) {
      $siralama = ['item_vnum','player_pid','item_price','buy_date'];
      if ($request->getPost('search[value]')) {
        $yaz = $this->oyuncuModel->AjaxNesneMarketAra($hesapId,$request->getPost('search[value]'),$request->getPost('start'),$request->getPost('length'),$siralama[$request->getPost('order[0][column]')],$request->getPost('order[0][dir]'),$db);
      }else{
        $yaz = $this->oyuncuModel->AjaxNesneMarket($hesapId,$request->getPost('start'),$request->getPost('length'),$siralama[$request->getPost('order[0][column]')],$request->getPost('order[0][dir]'),$db);
      }
    }
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      $sub_array[] = $value->player_name;
      $sub_array[] = $value->item_price;
      $sub_array[] = DateDMYHMS($value->buy_date);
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

  public function HesabiBanla()
  {
    if (!IsAllowedViewModule('oyuncuBanlayabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'ban_sure'  => ['label' => lang('Genel.banSuresi'),  'rules' => "required|in_list[3600,10800,18000,25200,86400,259200,432000,604800,1209600,2592000,86313600]"],
      'id'        => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        // 86313600 = formdaki "Sinirsiz" secenegi. Sure veritabani saatiyle hesaplanir.
        $sure   = (int)$request->getPost('ban_sure');
        $sure   = $sure==86313600 ? 0 : $sure;
        $sebep  = mb_substr(trim((string)$request->getPost('ban_sebebi')),0,200,'UTF-8');
        $yasak  = model('Yasak_model');
        try {
          $result = $yasak->BanAccounts($db,[$kontrol->id],$sure,$sebep!==''?$sebep:'(sebep girilmedi)',$yasak->Gm(),'oyuncu');
        } catch (\Throwable $e) {
          log_message('error','Oyuncu ban: '.$e->getMessage());
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
        if ($result['ok']) {
          $yeni = $this->oyuncuModel->OyuncuKontrol($kontrol->id,$db);
          LogAdd(lang('Oyuncu.kayit.oyuncuBanlandi',['login' => $kontrol->login, 'date' => DateDMYHMS($yeni->availDt)]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          $alert = [
            'type' => empty($result['deliveryOk']) ? "warning" : "success",
            'text' => lang('Oyuncu.cikti.oyuncuBanlandi').(empty($result['deliveryOk']) ? ' ('.str_replace(['"',"\\"],['',''],$result['delivery']).')' : '')
          ];
          session()->setFlashdata('alert',$alert);
          responseResult('success',lang('Oyuncu.cikti.oyuncuBanlandi'));
        }else {
          responseResult('error',$result['msg']);
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function HesabiAc()
  {
    if (!IsAllowedViewModule('oyuncuAcabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'id'  => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        $sebep  = mb_substr(trim((string)$request->getPost('acilis_sebebi')),0,200,'UTF-8');
        $yasak  = model('Yasak_model');
        try {
          $result = $yasak->UnbanAccount($db,(int)$kontrol->id,$sebep,$yasak->Gm(),'oyuncu');
        } catch (\Throwable $e) {
          log_message('error','Oyuncu ban kaldirma: '.$e->getMessage());
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
        if ($result['ok']) {
          LogAdd(lang('Oyuncu.kayit.oyuncuAcildi',['login' => $kontrol->login]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          $alert = [
            'type' => "success",
            'text' => lang('Oyuncu.cikti.oyuncuAcildi')
          ];
          session()->setFlashdata('alert',$alert);
          responseResult('success',lang('Oyuncu.cikti.oyuncuAcildi'));
        }else {
          responseResult('error',$result['msg']);
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function EPostaGonder()
  {
    if (!IsAllowedViewModule('oyuncuBanlayabilsin') && !IsAllowedViewModule('oyuncuAcabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'type'  => ['rules' => "required|in_list[ban,ac]"],
      'id'    => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        if ($request->getPost('type')=="ban") {
          $info=[
            'to'      => $kontrol->email,
            'subject' => lang('Oyuncu.sayfa.hesabinizBanlandi'),
            'message' => $request->getPost('ban_sebebi')
          ];
        }else {
          $info=[
            'to'      => $kontrol->email,
            'subject' => lang('Oyuncu.sayfa.hesabinizAcildi'),
            'message' => $request->getPost('acilis_sebebi')
          ];
        }
        $result = SendMail($info);
        if ($result) {
          if ($request->getPost('type')=="ban") {
            LogAdd(lang('Oyuncu.kayit.banEpostaGonderildi',['login' => $kontrol->login]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          }else {
            LogAdd(lang('Oyuncu.kayit.acilisEpostaGonderildi',['login' => $kontrol->login]),'Oyuncu/Detay/'.$kontrol->id,session('user_id'));
          }
          responseResult('success',lang('Oyuncu.cikti.epostaGonderildi'));
        }else {
          responseResult('error',lang('Oyuncu.cikti.epostaGonderilemedi'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function Karakter($id=0)
  {
    if (!IsAllowedViewModule('karakterDetayGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    DeleteFileCache('KarakterDetay-'.Permalink($id));
    $karakterKontrol = $this->oyuncuModel->KarakterDetay($id);
    if (!$karakterKontrol) {
      return redirect()->to(base_url('Hata'));
    }else {
      DeleteFileCache('OyuncuDetay-'.Permalink($karakterKontrol->account_id));
      $viewData['karakterDetay']  = $karakterKontrol;
      $viewData['mapIndex']       = $this->oyuncuModel->MapIndex($karakterKontrol->map_index);
      $db0 = \Config\Database::connect('metin2');
      $viewData['hesap']          = $this->oyuncuModel->OyuncuDetay($karakterKontrol->account_id);
      $viewData['sayilar']        = $this->oyuncuModel->KarakterSayilari($karakterKontrol->id,$karakterKontrol->account_id,$db0);
      $viewData['cevrimici']      = OyuncuCevrimici($karakterKontrol->last_play);
      $viewData['isinHedefleri']  = $this->oyuncuModel->IsinlanmaHedefleri($db0);
      $susturma = $db0->query("SELECT lDuration FROM player.affect WHERE dwPID = ? AND bType = ? AND lDuration > 1",[(int)$karakterKontrol->id,\App\Models\Yasak_model::AFFECT_BLOCK_CHAT])->getRow();
      $viewData['susturma']       = $susturma ? (int)$susturma->lDuration : 0;
      try {
        $viewData['hesapYasakli'] = model('Yasak_model')->IsBanned($db0,(int)$karakterKontrol->account_id);
      } catch (\Throwable $e) { $viewData['hesapYasakli'] = false; }
      LogAdd(lang('Oyuncu.kayit.karakterDetayGirildi',['name' => $karakterKontrol->name]),'Oyuncu/Karakter/'.$karakterKontrol->id,session('user_id'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    return view("{$this->viewFolder}/Karakter",$viewData);
  }

  public function KarakterKurtar()
  {
    if (!IsAllowedViewModule('karakteKurtarabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'id'  => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        if (p2pStatus==1) {
          @set_time_limit(30);
          foreach (p2pPorts as $key => $value) {
            @SendServer($kontrol->login,"DC",$value);
          }
          @usleep(2000000);
        }
        $data = [
          'map_index'       => 1,
          'x'               => 459770,
          'y'               => 953980,
          'exit_x'          => 459770,
          'exit_y'          => 953980,
          'exit_map_index'  => 1,
          'horse_riding'    => 0
        ];
        $result = $this->oyuncuModel->KarakterGuncelle($data,$kontrol->id,$db);
        if (p2pStatus==1) {
          @usleep(1000000);
          $this->oyuncuModel->KarakterGuncelle($data,$kontrol->id,$db);
        }
        if ($result) {
          DeleteFileCache('KarakterDetay-'.$kontrol->id);
          LogAdd(lang('Oyuncu.kayit.karakterKurtarildi',['name' => $kontrol->name]),'Oyuncu/Karakter/'.$kontrol->id,session('user_id'));
          responseResult('success',lang('Oyuncu.cikti.karakterKurtarildi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }
public function KarakterDusur()
  {
    if (!IsAllowedViewModule('karakterOyundanDusursun')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'id'  => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        if (p2pStatus==1) {
            @set_time_limit(15);
            foreach (p2pPorts as $key => $value) {
              @SendServer($kontrol->login,"DC",$value);
            }
          }
        LogAdd(lang('Oyuncu.kayit.karakterDusuruldu',['name' => $kontrol->name]),'Oyuncu/Karakter/'.$kontrol->id,session('user_id'));
        responseResult('success',lang('Oyuncu.cikti.karakterDusuruldu'));
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function AjaxKarakterNesneMarket($id=0)
  {
    if (!IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db               = \Config\Database::connect('metin2');
    $request          = \Config\Services::request();
    $karakterKontrol  = $this->oyuncuModel->KarakterDetay($id);
    if (!$karakterKontrol) {
      return redirect()->to(base_url('Hata'));
    }
    $siralama = ['item_vnum','item_price','buy_date'];
    if ($request->getPost('search[value]')) {
      $yaz = $this->oyuncuModel->AjaxKarakterNesneMarketAra($karakterKontrol->id,$request->getPost('search[value]'),$request->getPost('start'),$request->getPost('length'),$siralama[$request->getPost('order[0][column]')],$request->getPost('order[0][dir]'),$db);
    }else{
      $yaz = $this->oyuncuModel->AjaxKarakterNesneMarket($karakterKontrol->id,$request->getPost('start'),$request->getPost('length'),$siralama[$request->getPost('order[0][column]')],$request->getPost('order[0][dir]'),$db);
    }
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      $sub_array[] = $value->item_price;
      $sub_array[] = DateDMYHMS($value->buy_date);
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

  public function AjaxKarakterPazar($id=0)
  {
    if (!IsAllowedViewModule('oyuncuPazarKayitGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db               = \Config\Database::connect('metin2');
    $request          = \Config\Services::request();
    $karakterKontrol  = $this->oyuncuModel->KarakterDetay($id);
    if (!$karakterKontrol) {
      return redirect()->to(base_url('Hata'));
    }
    $siralama = ['id','item_vnum','item_count','item_price','datetime'];
    if ($request->getPost('search[value]')) {
      $yaz = $this->oyuncuModel->AjaxKarakterPazarAra($karakterKontrol->id,$request->getPost('search[value]'),$request->getPost('start'),$request->getPost('length'),$siralama[$request->getPost('order[0][column]')],$request->getPost('order[0][dir]'),$db);
    }else{
      $yaz = $this->oyuncuModel->AjaxKarakterPazar($karakterKontrol->id,$request->getPost('start'),$request->getPost('length'),$siralama[$request->getPost('order[0][column]')],$request->getPost('order[0][dir]'),$db);
    }
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->id;
      $sub_array[] = $value->item_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      $sub_array[] = $value->item_count;
      $sub_array[] = number_format($value->item_price,'0','.','.');
      $sub_array[] = DateDMYHMS(date('Y-m-d H:i:s',$value->datetime));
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

  public function AjaxKarakterGenel($id=0)
  {
    if (!IsAllowedViewModule('karakterGenelKayitGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db               = \Config\Database::connect('metin2');
    $request          = \Config\Services::request();
    $karakterKontrol  = $this->oyuncuModel->KarakterDetay($id);
    if (!$karakterKontrol) {
      return redirect()->to(base_url('Hata'));
    }
    $siralama = ['how','hint','ip','time'];
    $query    = "SELECT log.how, log.hint, log.ip, log.time FROM log.log ";

    $query  .= " WHERE log.who = ".$karakterKontrol->id;

    if (
      in_array($request->getPost('searchType'),['how','hint','ip'])
      && in_array($request->getPost('searchWhere'),['=','!=','%'])
      && !empty($request->getPost('genelSearch'))
    ) {
      if ($request->getPost('searchWhere')=="%") {
        $query  .= " AND log.".addslashes(addcslashes($request->getPost('searchType'),'%'))." LIKE '%".mb_convert_encoding(addslashes(addcslashes($request->getPost('genelSearch'),'%')), 'ISO-8859-9' ,"UTF-8")."%'";
      }else {
        $query  .= " AND log.".addslashes(addcslashes($request->getPost('searchType'),'%'))." ".addslashes(addcslashes($request->getPost('searchWhere'),'%'))." '".mb_convert_encoding(addslashes(addcslashes($request->getPost('genelSearch'),'%')), 'ISO-8859-9' ,"UTF-8")."'";
      }
      $query .= " COLLATE latin5_turkish_ci";
    }

    if (
      isset($siralama[$request->getPost('order[0][column]')])
      && in_array($request->getPost('order[0][dir]'),['asc','desc'])
    ) {
      $query  .= " ORDER BY ".$siralama[$request->getPost('order[0][column]')].' '.addslashes(addcslashes($request->getPost('order[0][dir]'),'%'));
    }

    if (
      is_numeric($request->getPost('length'))
      && is_numeric($request->getPost('start'))
      && $request->getPost('length')>0
      && $request->getPost('start')>=0
    ) {
      $query  .= " LIMIT ".addslashes(addcslashes($request->getPost('length'),'%')).' OFFSET '.addslashes(addcslashes($request->getPost('start'),'%'));
    }else {
      $query  .= " LIMIT 10";
    }

    $yaz  = $this->oyuncuModel->AjaxAra($query,$db);
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->how;
      $sub_array[] = mb_convert_encoding($value->hint, 'UTF-8' ,"ISO-8859-9");
      $sub_array[] = $value->ip;
      $sub_array[] = DateDMYHMS($value->time);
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

  public function Envanter($id=0)
  {
    if (!IsAllowedViewModule('envanterGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }else {
      $karakterKontrol  = $this->oyuncuModel->KarakterDetay($id);
      if (!$karakterKontrol) {
        return redirect()->to(base_url('Hata'));
      }
      $efsunID    = $this->oyuncuModel->EfsunlarID();
      $efsunText  = $this->oyuncuModel->EfsunlarText();
      $data       = $this->oyuncuModel->EnvanterEsyalari($karakterKontrol->id);
      if ($data) {
        foreach ($data as $key => $value) {
          if ($value->window!="MALL") {
            $itemIcon   = $this->oyuncuModel->ItemIcon($value->vnum);
            $response[] = [
              'id'    => $value->id,
              'count' => $value->count,
              'icon'  => (isset($itemIcon->icon)?$itemIcon->icon:'60001.png'),
              'name'  => mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9"),
              'html'  => ItemDetay($value->vnum,$value,(isset($itemIcon->icon)?$itemIcon->icon:'60001.png'),$efsunID,$efsunText),
            ];
          }
        }
      }else {
        $response = [];
      }
      echo json_encode($response);
      exit;
    }
  }

  public function DepoVeNesneMarket($id=0)
  {
    if (!IsAllowedViewModule('envanterGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }else {
      $karakterKontrol  = $this->oyuncuModel->KarakterDetay($id);
      if (!$karakterKontrol) {
        return redirect()->to(base_url('Hata'));
      }
      $efsunID    = $this->oyuncuModel->EfsunlarID();
      $efsunText  = $this->oyuncuModel->EfsunlarText();
      $data       = $this->oyuncuModel->DepoVeNesneMarket($karakterKontrol->account_id);
      if ($data) {
        foreach ($data as $key => $value) {
          $itemIcon   = $this->oyuncuModel->ItemIcon($value->vnum);
          $response[] = [
            'id'    => $value->id,
            'count' => $value->count,
            'icon'  => (isset($itemIcon->icon)?$itemIcon->icon:'60001.png'),
            'name'  => mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9"),
            'html'  => ItemDetay($value->vnum,$value,(isset($itemIcon->icon)?$itemIcon->icon:'60001.png'),$efsunID,$efsunText),
          ];
        }
      }else {
        $response = [];
      }
      echo json_encode($response);
      exit;
    }
  }

  public function EsyaGonder()
  {
    if (!IsAllowedViewModule('karakterEsyaGonderebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'vnum'  => ['label' => lang('Genel.esya'),          'rules' => "required|integer"],
      'count' => ['label' => lang('Genel.adet'),          'rules' => "required|integer"],
      'mall'  => ['label' => lang('Oyuncu.sayfa.nereye'), 'rules' => "required|in_list[0,1]"],
      'id'    => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Oyuncu.cikti.oyuncuYok'));
      }else {
        $esya = $this->oyuncuModel->ItemProtoKontrol($request->getPost('vnum'),$db);
        if (!$esya) {
          responseResult('error',lang('Oyuncu.cikti.esyaYok'));
        }
        $data = [
          'pid'         => $kontrol->id,
          'login'       => $kontrol->login,
          'vnum'        => $esya->vnum,
          'count'       => $request->getPost('count'),
          'given_time'  => date('Y-m-d H:i:s'),
          'why'         => esc($request->getPost('why')),
          'mall'        => $request->getPost('mall'),
        ];
        $result = $this->oyuncuModel->EsyaEkle($data,$db);
        if ($result) {
          $text = lang('Oyuncu.kayit.esyaGonderildi',['name' => $kontrol->name, 'item' => mb_convert_encoding($esya->locale_name, 'UTF-8' ,"ISO-8859-9"), 'count' => $request->getPost('count')]);
          LogAdd($text,'Oyuncu/Karakter/'.$kontrol->id,session('user_id'));
          responseResult('success',$text);
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }
  /* =====================================================================
   *  Oyuncu & Karakter Yonetim Merkezi
   * ===================================================================== */

  private function json($data)
  {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  /** Karakteri oyundan dusurur (P2P) ve verinin ezilmemesi icin bekler */
  private function oyundanDusur($login, $bekle = true)
  {
    if (p2pStatus==1) {
      @set_time_limit(30);
      foreach (p2pPorts as $value) {
        @SendServer($login,"DC",$value);
      }
      // oyun sunucusunun oturum kaydini RAM'den (db cache) diske yazip bitirmesi icin en az 3 sn
      if ($bekle) { @usleep(3000000); }
    }
  }

  /** Karakter cevrimici olabilir mi? (p2p acik ve son 30 dk icinde oyunda gorulmus) */
  private function karakterCevrimiciMi($kar)
  {
    if (p2pStatus!=1) { return false; }
    // Once oyunun gercek cevabi (WHERE komutu); eski core / baglanti yoksa tahmine dus
    $d = (new \App\Libraries\OyunKomut())->Konum((string)$kar->name);
    if ($d['durum'] === 'LOCAL' || $d['durum'] === 'REMOTE') { return true; }
    // OFFLINE ise de db onbellegi son ~30 dk icinde eski veriyi geri yazabilir
    return OyuncuCevrimici($kar->last_play ?? null, 30);
  }

  /** Karakterin oyundaki canli durumu (detay sayfasi rozeti icin) */
  public function KarakterDurum($id = 0)
  {
    if (!IsAllowedViewModule('karakterDetayGorebilsin')) { $this->json(['error' => 'Yetkiniz yok']); }
    $db  = \Config\Database::connect('metin2');
    $kar = $this->oyuncuModel->KarakterKontrol((int)$id,$db);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    if (p2pStatus!=1) { $this->json(['durum' => 'NOCONN']); }
    $d = (new \App\Libraries\OyunKomut())->Konum((string)$kar->name);
    $harita = '';
    if ($d['durum'] === 'LOCAL' || $d['durum'] === 'REMOTE') {
      $m = $this->oyuncuModel->MapIndex($d['harita']);
      $harita = $m ? (string)($m->name ?? $m->map_name ?? $m->title ?? '') : '';
    }
    $this->json(['durum' => $d['durum'], 'kanal' => $d['kanal'], 'harita' => $d['harita'], 'haritaAd' => $harita, 'x' => $d['x'], 'y' => $d['y']]);
  }

  /** Karakteri, oyundaki bir GM karakterinin bulundugu noktaya ceker (SETGOLD/WARP kanali: WARP) */
  public function KarakterGmYanina()
  {
    if (!IsAllowedViewModule('karakterIsinlayabilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'id' => ['rules' => "required|is_natural_no_zero"],
      'gm' => ['rules' => "required|min_length[2]|max_length[24]"],
    ]);
    if (!$validation->withRequest($this->request)->run()) { $this->json(['error' => $validation->getErrors()]); }
    if (p2pStatus!=1) { $this->json(['error' => 'P2P kapalı; oyun komutu gönderilemez']); }
    $db  = \Config\Database::connect('metin2');
    $kar = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }

    $gmAd = mb_convert_encoding(trim((string)$request->getPost('gm')),'ISO-8859-9','UTF-8');
    $gm   = $db->query("SELECT id,name FROM player.player WHERE name = ? LIMIT 1",[$gmAd])->getRow();
    if (!$gm) { $this->json(['error' => 'GM karakteri bulunamadı (adı tam yazın)']); }
    if ((int)$gm->id === (int)$kar->id) { $this->json(['error' => 'Karakteri kendi yanına çekemezsiniz']); }

    $oyun = new \App\Libraries\OyunKomut();
    $gmKonum = $oyun->Konum((string)$gm->name);
    if ($gmKonum['durum'] === 'UNKNOWN' || $gmKonum['durum'] === 'NOCONN') {
      $this->json(['error' => 'Oyun sunucusuna ulaşılamadı veya yeni oyun komutları yüklü değil']);
    }
    if ($gmKonum['durum'] !== 'LOCAL') {
      $this->json(['error' => $gmKonum['durum'] === 'OFFLINE' ? 'GM karakteri oyunda değil' : 'GM karakterinin konumu alınamadı, tekrar deneyin']);
    }
    $sonuc = $oyun->PlayerKomut('WARP',(string)$kar->name,[$gmKonum['x'],$gmKonum['y']]);
    if ($sonuc === 'OFFLINE') { $this->json(['error' => $kar->name.' oyunda değil; yalnızca oyundaki karakter GM yanına çekilebilir']); }
    if ($sonuc !== 'OK') { $this->json(['error' => 'Işınlama komutu başarısız ('.$sonuc.')']); }
    DeleteFileCache('KarakterDetay-'.$kar->id);
    LogAdd($kar->name.' karakteri GM "'.mb_convert_encoding((string)$gm->name,'UTF-8','ISO-8859-9').'" yanına çekildi ('.$gmKonum['harita'].': '.$gmKonum['x'].','.$gmKonum['y'].')','Oyuncu/Karakter/'.$kar->id,session('user_id'));
    $this->json(['success' => mb_convert_encoding((string)$kar->name,'UTF-8','ISO-8859-9').' karakteri GM yanına çekildi']);
  }

  /**
   * Cevrimiciyse: DC -> en az 3 sn bekle -> UPDATE -> dogrula (oyun sunucusu geri yazarsa tekrar yazar).
   * Cevrimdisiysa: beklemeden dogrudan UPDATE. Degerler okunarak dogrulanirsa true doner.
   */
  private function karakterYaz($data, $id, $db, $login = null, $cevrimici = false, $oyunKomut = null)
  {
    // Oncelik: oyun icinden dogrudan komut (SETGOLD / WARP) - db onbellegini atlar, oyuncu oyundan atilmaz
    if (p2pStatus==1 && $oyunKomut) {
      $sonuc = (new \App\Libraries\OyunKomut())->PlayerKomut($oyunKomut[0], (string)$oyunKomut[1], (array)$oyunKomut[2]);
      if ($sonuc === 'OK') { DeleteFileCache('KarakterDetay-'.$id); return true; }
      // OFFLINE / UNKNOWN (eski core) / NOCONN: DC + bekle + UPDATE yoluna dus
    }
    if ($cevrimici && $login) { $this->oyundanDusur($login); }

    $this->oyuncuModel->KarakterGuncelle($data,$id,$db);
    $denemeler = $cevrimici ? 3 : 1;
    $dogru = false;
    for ($i = 0; $i < $denemeler; $i++) {
      if ($cevrimici) { @usleep(1500000); }
      $k = $this->oyuncuModel->KarakterKontrol($id,$db);
      $dogru = (bool)$k;
      if ($k) {
        foreach ($data as $alan => $deger) {
          if ((string)($k->$alan ?? '') !== (string)$deger) { $dogru = false; break; }
        }
      }
      if (!$dogru) { $this->oyuncuModel->KarakterGuncelle($data,$id,$db); }
    }
    DeleteFileCache('KarakterDetay-'.$id);
    return $dogru;
  }

  public function EnvanterGorunum($id=0)
  {
    if (!IsAllowedViewModule('envanterGorebilsin')) { $this->json(['error' => 'Yetkiniz yok']); }
    $kar = $this->oyuncuModel->KarakterDetay($id);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $db     = \Config\Database::connect('metin2');
    $liste  = OyuncuEsyaListesi($this->oyuncuModel->EnvanterTam($kar->id,$db),$this->oyuncuModel,$db);
    $yuvalar = OyuncuEkipmanYuvalari();
    $ekipman = []; $diger = []; $pencere = []; $celisan = []; $dolu = [];
    foreach ($liste as $e) {
      if ($e['window']==='EQUIPMENT') {
        if (isset($yuvalar[$e['pos']])) {
          // ayni yuvada iki esya: oyun degisikligi henuz veritabanina yazmamistir (db onbellegi ~5 dk gecikir)
          if (isset($ekipman[$yuvalar[$e['pos']]])) { $e['neden'] = 'Aynı ekipman yuvasında ikinci kayıt'; $celisan[] = $e; } else { $ekipman[$yuvalar[$e['pos']]] = $e; }
        } else { $diger[] = $e; }
      } else {
        // izgara penceresi: esya 5 sutunlu izgarada pos'tan baslayarak 'size' satir kaplar
        $hucreler = []; $w = $e['window'];
        $kapla = in_array($w, ['INVENTORY','UPGRADE_INVENTORY','BOOK_INVENTORY','STONE_INVENTORY','CHEST_INVENTORY','ATTR_INVENTORY'], true);
        if ($kapla) { for ($k = 0; $k < (int)$e['size']; $k++) { $hucreler[] = $e['pos'] + 5 * $k; } }
        $cakisti = false;
        foreach ($hucreler as $h) { if (isset($dolu[$w][$h])) { $cakisti = true; break; } }
        if ($cakisti) { $e['neden'] = 'Çantada aynı hücrede başka eşya var'; $celisan[] = $e; }
        else { foreach ($hucreler as $h) { $dolu[$w][$h] = true; } $pencere[$w][] = $e; }
      }
    }
    $this->json(['ekipman' => (object)$ekipman, 'diger' => $diger, 'pencere' => (object)$pencere, 'yang' => (int)$kar->gold, 'celisan' => $celisan]);
  }

  public function DepoGorunum($id=0)
  {
    if (!IsAllowedViewModule('envanterGorebilsin')) { $this->json(['error' => 'Yetkiniz yok']); }
    $kar = $this->oyuncuModel->KarakterDetay($id);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $db    = \Config\Database::connect('metin2');
    $liste = OyuncuEsyaListesi($this->oyuncuModel->DepoTam($kar->account_id,$db),$this->oyuncuModel,$db);
    $pencere = [];
    foreach ($liste as $e) { $pencere[$e['window']][] = $e; }
    $this->json(['pencere' => (object)$pencere]);
  }

  public function EpEmDegistir()
  {
    if (!IsAllowedViewModule('oyuncuEpEmDegistirebilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'id'     => ['rules' => "required|is_natural_no_zero"],
      'tur'    => ['rules' => "required|in_list[ep,em]"],
      'islem'  => ['rules' => "required|in_list[artir,azalt]"],
      'miktar' => ['label' => 'Miktar', 'rules' => "required|is_natural_no_zero|less_than_equal_to[100000000]"],
    ]);
    if (!$validation->withRequest($this->request)->run()) {
      $this->json(['error' => $validation->getErrors()]);
    }
    $db  = \Config\Database::connect('metin2');
    $hes = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
    if (!$hes) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $alan   = $request->getPost('tur')==='em' ? 'mileage' : 'cash';
    $etiket = $alan==='cash' ? 'EP' : 'EM';
    $eski   = (int)$hes->$alan;
    $miktar = (int)$request->getPost('miktar') * ($request->getPost('islem')==='azalt' ? -1 : 1);
    if ($miktar < 0 && $eski + $miktar < 0) {
      $this->json(['error' => 'Bakiye yetersiz: mevcut '.$etiket.' '.number_format($eski,0,',','.')]);
    }
    $yeni = $this->oyuncuModel->EpEmDegistir($hes->id,$alan,$miktar,$db);
    DeleteFileCache('OyuncuDetay-'.$hes->id);
    LogAdd($hes->login.' hesabının '.$etiket.' bakiyesi '.number_format($eski,0,',','.').' → '.number_format((int)$yeni,0,',','.').' ('.($miktar>0?'+':'').$miktar.')','Oyuncu/Detay/'.$hes->id,session('user_id'));
    $this->json(['success' => $etiket.' güncellendi: '.number_format((int)$yeni,0,',','.'), 'yeni' => (int)$yeni, 'tur' => $request->getPost('tur')]);
  }

  public function SilmeKoduUret()
  {
    if (!IsAllowedViewModule('oyuncuSilmeKoduDegistirebilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules(['id' => ['rules' => "required|is_natural_no_zero"]]);
    if (!$validation->withRequest($this->request)->run()) { $this->json(['error' => $validation->getErrors()]); }
    $db  = \Config\Database::connect('metin2');
    $hes = $this->oyuncuModel->OyuncuKontrol($request->getPost('id'),$db);
    if (!$hes) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $kod = (string)random_int(1000000,9999999);
    $this->oyuncuModel->SilmeKoduYaz($hes->id,$kod,$db);
    DeleteFileCache('OyuncuDetay-'.$hes->id);
    LogAdd($hes->login.' hesabı için yeni karakter silme kodu üretildi','Oyuncu/Detay/'.$hes->id,session('user_id'));
    $this->json(['success' => 'Yeni silme kodu üretildi', 'kod' => $kod]);
  }

  public function AjaxYanHesaplar($id=0)
  {
    if (!IsAllowedViewModule('oyuncuArayabilsin')) { $this->json(['error' => 'Yetkiniz yok']); }
    $db  = \Config\Database::connect('metin2');
    $hes = $this->oyuncuModel->OyuncuKontrol((int)$id,$db);
    if (!$hes) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $r = $this->oyuncuModel->YanHesaplar($hes,$db);
    $out = [];
    foreach ($r['hesaplar'] as $h) {
      $out[] = [
        'id' => (int)$h->id, 'login' => $h->login, 'ip' => $h->ip, 'mac' => $h->mac,
        'neden' => $h->neden, 'yasakli' => (bool)$h->yasakli,
        'karakterler' => mb_convert_encoding((string)$h->karakterler,'UTF-8','ISO-8859-9'),
        'son_oyun' => $h->son_oyun ? DateDMYHMS($h->son_oyun) : '-',
        'kayit' => $h->create_time ? DateDMYHMS($h->create_time) : '-',
        'link' => base_url('Oyuncu/Detay/'.$h->id),
      ];
    }
    $this->json(['hesaplar' => $out, 'ips' => $r['ips'], 'mac' => $r['mac']]);
  }

  public function AjaxBanGecmisi($id=0)
  {
    if (!IsAllowedViewModule('oyuncuArayabilsin')) { $this->json(['error' => 'Yetkiniz yok']); }
    $db   = \Config\Database::connect('metin2');
    $rows = $this->oyuncuModel->BanGecmisi((int)$id,$db);
    $out  = [];
    foreach ($rows as $r) {
      $sure = (int)$r->sure;
      $out[] = [
        'tarih'  => $r->tarih ? DateDMYHMS($r->tarih) : '-',
        'tur'    => $r->tur,
        'sebep'  => (string)$r->sebep,
        'sure'   => $sure>0 ? ($sure>=315360000 ? 'Süresiz' : $this->sureYaz($sure)) : ($r->bitis && strpos((string)$r->bitis,'2099')===0 ? 'Süresiz' : '-'),
        'gm'     => (string)$r->gm,
        'kaynak' => (string)$r->kaynak,
        'durum'  => $r->kaldirma ? 'Kaldırıldı: '.DateDMYHMS($r->kaldirma).($r->kaldiran ? ' ('.$r->kaldiran.')' : '') : 'Kayıt',
      ];
    }
    $this->json(['kayitlar' => $out]);
  }

  private function sureYaz($sn)
  {
    if ($sn % 86400 === 0) { return ($sn/86400).' gün'; }
    if ($sn % 3600 === 0)  { return ($sn/3600).' saat'; }
    return ceil($sn/60).' dk';
  }

  /** Ticaret & pazar gecmisi (DataTables). tip=karakter => tek karakter, tip=hesap => hesabin tum karakterleri */
  public function AjaxTicaret($tip='karakter',$id=0)
  {
    if (!IsAllowedViewModule('oyuncuPazarKayitGorebilsin') && !IsAllowedViewModule('oyuncuNesneMarketKayitGorebilsin') && !IsAllowedViewModule('karakterGenelKayitGorebilsin')) {
      $this->json(['draw' => 0, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
    }
    $db = \Config\Database::connect('metin2');
    $request = \Config\Services::request();
    if ($tip==='hesap') {
      $pidler = array_map(function($h){ return (int)$h->id; },(array)$this->oyuncuModel->OyuncuHesaplari((int)$id));
    } else {
      $pidler = [(int)$id];
    }
    $arama = trim((string)($request->getPost('search')['value'] ?? ''));
    $arama = addcslashes(mb_convert_encoding($arama,'ISO-8859-9','UTF-8'),'%_');
    $start  = max(0,(int)$request->getPost('start'));
    $length = (int)$request->getPost('length'); $length = ($length>0 && $length<=200) ? $length : 10;
    $r = $this->oyuncuModel->TicaretGecmisi($pidler,$arama,$start,$length,$db);
    $data = [];
    foreach ($r['rows'] as $v) {
      $data[] = [
        $v->tarih ? DateDMYHMS($v->tarih) : '-',
        $v->tur,
        $v->vnum.' - '.OyuncuH(OyuncuEsyaAdi($v->locale_name,$v->vnum)),
        (int)$v->adet,
        number_format((float)$v->fiyat,0,',','.'),
        OyuncuH(mb_convert_encoding((string)$v->karsi,'UTF-8','ISO-8859-9')),
      ];
    }
    $this->json(['draw' => (int)$request->getPost('draw'), 'recordsTotal' => $r['toplam'], 'recordsFiltered' => $r['toplam'], 'data' => $data]);
  }

  public function KarakterYang()
  {
    if (!IsAllowedViewModule('karakterYangDuzenleyebilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'id'     => ['rules' => "required|is_natural_no_zero"],
      'islem'  => ['rules' => "required|in_list[ayarla,ekle,cikar]"],
      'miktar' => ['label' => 'Yang', 'rules' => "required|is_natural|less_than_equal_to[2000000000]"],
    ]);
    if (!$validation->withRequest($this->request)->run()) { $this->json(['error' => $validation->getErrors()]); }
    $db  = \Config\Database::connect('metin2');
    $kar = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $miktar = (int)$request->getPost('miktar');
    $eski   = (int)$kar->gold;
    switch ($request->getPost('islem')) {
      case 'ayarla': $yeni = $miktar; break;
      case 'ekle':   $yeni = $eski + $miktar; break;
      default:       $yeni = $eski - $miktar;
    }
    if ($yeni < 0) { $this->json(['error' => 'Yang 0\'ın altına düşemez']); }
    if ($yeni > 2000000000) { $this->json(['error' => 'Yang üst sınırı 2.000.000.000']); }
    if (!$this->karakterYaz(['gold' => $yeni],$kar->id,$db,$kar->login,$this->karakterCevrimiciMi($kar),['SETGOLD',$kar->name,[$yeni]])) {
      $this->json(['error' => 'Yang veritabanına yazılamadı veya oyun sunucusu eski değeri geri yazdı; tekrar deneyin']);
    }
    LogAdd($kar->name.' karakterinin yangı '.number_format($eski,0,',','.').' → '.number_format($yeni,0,',','.'),'Oyuncu/Karakter/'.$kar->id,session('user_id'));
    $this->json(['success' => 'Yang güncellendi: '.number_format($yeni,0,',','.'), 'yeni' => $yeni]);
  }

  public function KarakterIsinla()
  {
    if (!IsAllowedViewModule('karakterIsinlayabilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'id'    => ['rules' => "required|is_natural_no_zero"],
      'hedef' => ['rules' => "required|is_natural_no_zero"],
    ]);
    if (!$validation->withRequest($this->request)->run()) { $this->json(['error' => $validation->getErrors()]); }
    $db  = \Config\Database::connect('metin2');
    $kar = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $hedef = null;
    foreach ($this->oyuncuModel->IsinlanmaHedefleri($db) as $h) {
      if ((int)$h->id === (int)$request->getPost('hedef')) { $hedef = $h; break; }
    }
    if (!$hedef) { $this->json(['error' => 'Işınlanma hedefi bulunamadı']); }
    $isinOk = $this->karakterYaz([
      'map_index' => (int)$hedef->map_index, 'x' => (int)$hedef->x, 'y' => (int)$hedef->y,
      'exit_map_index' => (int)$hedef->map_index, 'exit_x' => (int)$hedef->x, 'exit_y' => (int)$hedef->y,
      'horse_riding' => 0,
    ],$kar->id,$db,$kar->login,$this->karakterCevrimiciMi($kar),['WARP',$kar->name,[(int)$hedef->x,(int)$hedef->y]]);
    if (!$isinOk) { $this->json(['error' => 'Konum veritabanına yazılamadı veya oyun sunucusu eski konumu geri yazdı; tekrar deneyin']); }
    $baslik = (string)$hedef->title;
    LogAdd($kar->name.' karakteri "'.$baslik.'" noktasına ışınlandı ('.$hedef->map_index.': '.$hedef->x.','.$hedef->y.')','Oyuncu/Karakter/'.$kar->id,session('user_id'));
    $this->json(['success' => $kar->name.' → '.$baslik.' noktasına ışınlandı']);
  }

  public function KarakterSustur()
  {
    if (!IsAllowedViewModule('oyuncuBanlayabilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules([
      'id'    => ['rules' => "required|is_natural_no_zero"],
      'sure'  => ['rules' => "required|in_list[0,600,1800,3600,10800,86400,259200,604800,2592000]"],
    ]);
    if (!$validation->withRequest($this->request)->run()) { $this->json(['error' => $validation->getErrors()]); }
    $db  = \Config\Database::connect('metin2');
    $kar = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $yasak = model('Yasak_model');
    $sebep = mb_substr(trim((string)$request->getPost('sebep')),0,200,'UTF-8');
    try {
      $r = $yasak->Mute($db,(int)$kar->account_id,(int)$kar->id,(int)$request->getPost('sure'),$sebep!==''?$sebep:'(sebep girilmedi)',$yasak->Gm());
    } catch (\Throwable $e) {
      log_message('error','KarakterSustur: '.$e->getMessage());
      $this->json(['error' => lang('Genel.bilinmeyenHata')]);
    }
    if (!$r['ok']) { $this->json(['error' => $r['msg']]); }
    LogAdd($kar->name.' karakteri susturuldu (chat ban)','Oyuncu/Karakter/'.$kar->id,session('user_id'));
    $this->json(['success' => $r['msg']]);
  }

  public function KarakterSusturAc()
  {
    if (!IsAllowedViewModule('oyuncuAcabilsin')) { $this->json(['error' => 'Bu işlem için yetkiniz yok']); }
    $request    = \Config\Services::request();
    $validation = \Config\Services::validation();
    $validation->setRules(['id' => ['rules' => "required|is_natural_no_zero"]]);
    if (!$validation->withRequest($this->request)->run()) { $this->json(['error' => $validation->getErrors()]); }
    $db  = \Config\Database::connect('metin2');
    $kar = $this->oyuncuModel->KarakterKontrol($request->getPost('id'),$db);
    if (!$kar) { $this->json(['error' => lang('Oyuncu.cikti.oyuncuYok')]); }
    $yasak = model('Yasak_model');
    try {
      $r = $yasak->Unmute($db,(int)$kar->account_id,(int)$kar->id,'Karakter detayından açıldı',$yasak->Gm());
    } catch (\Throwable $e) {
      log_message('error','KarakterSusturAc: '.$e->getMessage());
      $this->json(['error' => lang('Genel.bilinmeyenHata')]);
    }
    if (!$r['ok']) { $this->json(['error' => $r['msg']]); }
    LogAdd($kar->name.' karakterinin susturması kaldırıldı','Oyuncu/Karakter/'.$kar->id,session('user_id'));
    $this->json(['success' => $r['msg']]);
  }
}
