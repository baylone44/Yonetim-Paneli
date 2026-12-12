<?php

namespace App\Controllers;
use App\Controllers\BaseController;
use App\Libraries\EsyaPro;
use App\Libraries\ControlApi;

class Esya extends BaseController
{
  public $viewFolder  = "";
  public $esyaModel   = "";

  public function __construct()
  {
    $this->viewFolder = "Esya";
    $this->esyaModel  = model('Esya_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  public function IndexEski()
  {
    if (!IsAllowedViewModule('esyaGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $viewData['efsunlar'] = $this->esyaModel->Efsunlar();
    return view("{$this->viewFolder}/Index",$viewData);
  }

  public function Ajax()
  {
    if (!IsAllowedViewModule('esyaGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $siralama = ['vnum','locale_name','type','subtype'];
    $query    = "SELECT item_proto.vnum, item_proto.locale_name, item_proto.type, item_proto.subtype FROM player.item_proto ";

    if (
      in_array($request->getPost('searchType'),['vnum','locale_name','type','subtype'])
      && in_array($request->getPost('searchWhere'),['=','!=','%'])
      && !empty($request->getPost('itemSearch'))
    ) {
      if ($request->getPost('searchWhere')=="%") {
        $query  .= " WHERE item_proto.".addslashes(addcslashes($request->getPost('searchType'),'%'))." LIKE '%".mb_convert_encoding(addslashes(addcslashes($request->getPost('itemSearch'),'%')), 'ISO-8859-9' ,"UTF-8")."%'";
      }else {
        $query  .= " WHERE item_proto.".addslashes(addcslashes($request->getPost('searchType'),'%'))." ".addslashes(addcslashes($request->getPost('searchWhere'),'%'))." '".mb_convert_encoding(addslashes(addcslashes($request->getPost('itemSearch'),'%')), 'ISO-8859-9' ,"UTF-8")."'";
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

    $yaz  = $this->esyaModel->AjaxAra($query,$db);
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $itemIcon = $this->esyaModel->ItemIcon($value->vnum);
      if (!empty($itemIcon) && $itemIcon!="-") {
        $sub_array[] = '<img src="'.base_url('assets/img/icon/'.$itemIcon->icon).'" title="'.$value->vnum.'"> '.$value->vnum;
      }else {
        $sub_array[] = $value->vnum;
      }
      $sub_array[] = mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      $sub_array[] = $value->type;
      $sub_array[] = $value->subtype;
      if (IsAllowedViewModule('esyaDuzenleyebilsin')) {
        $sub_array[] = '<a class="btn btn-primary pt-1 pb-1 ps-2 pe-2" data-bs-toggle="modal" data-bs-target="#duzenle" href="javascript:void(0)" data-id="'.$value->vnum.'">
        <svg xmlns="http://www.w3.org/2000/svg" class="icon m-0" style="width:25px;height:25px" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 7h-3a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-3" /><path d="M9 15h3l8.5 -8.5a1.5 1.5 0 0 0 -3 -3l-8.5 8.5v3" /><line x1="16" y1="5" x2="19" y2="8" /></svg>
        </a>';
      }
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

  public function DetayEski($id=0)
  {
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
      responseResult('error',lang('Genel.yetkinYok'));
    }
    $request  = \Config\Services::request();
    $db       = \Config\Database::connect('metin2');
    $kontrol  = $this->esyaModel->ItemProtoKontrol($id,$db);
    if (!$kontrol) {
      responseResult('error',lang('Esya.cikti.esyaYok'));
    }else {
      $returnData['vnum']           = $kontrol->vnum;
      $returnData['locale_name']    = mb_convert_encoding($kontrol->locale_name, 'UTF-8' ,"ISO-8859-9");
      $returnData['type']           = $kontrol->type;
      $returnData['subtype']        = $kontrol->subtype;
      $returnData['weight']         = $kontrol->weight;
      $returnData['antiflag']       = $kontrol->antiflag;
      $returnData['wearflag']       = $kontrol->wearflag;
      $returnData['gold']           = $kontrol->gold;
      $returnData['shop_buy_price'] = $kontrol->shop_buy_price;
      $returnData['magic_pct']      = $kontrol->magic_pct;
      $returnData['specular']       = $kontrol->specular;
      $returnData['socket_pct']     = $kontrol->socket_pct;
      $returnData['addon_type']     = $kontrol->addon_type;

      $returnData['refined_vnum']   = $kontrol->refined_vnum;
      $returnData['refine_set']     = $kontrol->refine_set;

      $returnData['limittype0']     = $kontrol->limittype0;
      $returnData['limitvalue0']    = $kontrol->limitvalue0;
      $returnData['limittype1']     = $kontrol->limittype1;
      $returnData['limitvalue1']    = $kontrol->limitvalue1;

      $returnData['applytype0']     = $kontrol->applytype0;
      $returnData['applyvalue0']    = $kontrol->applyvalue0;
      $returnData['applytype1']     = $kontrol->applytype1;
      $returnData['applyvalue1']    = $kontrol->applyvalue1;
      $returnData['applytype2']     = $kontrol->applytype2;
      $returnData['applyvalue2']    = $kontrol->applyvalue2;

      $returnData['value0']         = $kontrol->value0;
      $returnData['value1']         = $kontrol->value1;
      $returnData['value2']         = $kontrol->value2;
      $returnData['value3']         = $kontrol->value3;
      $returnData['value4']         = $kontrol->value4;
      $returnData['value5']         = $kontrol->value5;

      $returnData['socket0']        = $kontrol->socket0;
      $returnData['socket1']        = $kontrol->socket1;
      $returnData['socket2']        = $kontrol->socket2;
      $returnData['socket3']        = $kontrol->socket3;
      $returnData['socket4']        = $kontrol->socket4;
      $returnData['socket5']        = $kontrol->socket5;
      echo json_encode($returnData, JSON_INVALID_UTF8_SUBSTITUTE);
      exit;
    }
  }

  public function DuzenleEski()
  {
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'locale_name' => ['label' => lang('Genel.esya'),  'rules' => "required"],
      'vnum'        => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->esyaModel->ItemProtoKontrol($request->getPost('vnum'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $data = [
          'locale_name'     =>  mb_convert_encoding($request->getPost('locale_name'), 'ISO-8859-9' ,"UTF-8"),
          'type'            =>  $request->getPost('type'),
          'subtype'         =>  $request->getPost('subtype'),
          'weight'          =>  $request->getPost('weight'),
          'antiflag'        =>  $request->getPost('antiflag'),
          'wearflag'        =>  $request->getPost('wearflag'),
          'gold'            =>  $request->getPost('gold'),
          'shop_buy_price'  =>  $request->getPost('shop_buy_price'),
          'magic_pct'       =>  $request->getPost('magic_pct'),
          'specular'        =>  $request->getPost('specular'),
          'socket_pct'      =>  $request->getPost('socket_pct'),
          'addon_type'      =>  $request->getPost('addon_type'),
          'refined_vnum'    =>  $request->getPost('refined_vnum'),
          'refine_set'      =>  $request->getPost('refine_set'),
          'limittype0'      =>  $request->getPost('limittype0'),
          'limitvalue0'     =>  $request->getPost('limitvalue0'),
          'limittype1'      =>  $request->getPost('limittype1'),
          'limitvalue1'     =>  $request->getPost('limitvalue1'),
          'applytype0'      =>  $request->getPost('applytype0'),
          'applyvalue0'     =>  $request->getPost('applyvalue0'),
          'applytype1'      =>  $request->getPost('applytype1'),
          'applyvalue1'     =>  $request->getPost('applyvalue1'),
          'applytype2'      =>  $request->getPost('applytype2'),
          'applyvalue2'     =>  $request->getPost('applyvalue2'),
          'value0'          =>  $request->getPost('value0'),
          'value1'          =>  $request->getPost('value1'),
          'value2'          =>  $request->getPost('value2'),
          'value3'          =>  $request->getPost('value3'),
          'value4'          =>  $request->getPost('value4'),
          'value5'          =>  $request->getPost('value5'),
          'socket0'         =>  $request->getPost('socket0'),
          'socket1'         =>  $request->getPost('socket1'),
          'socket2'         =>  $request->getPost('socket2'),
          'socket3'         =>  $request->getPost('socket3'),
          'socket4'         =>  $request->getPost('socket4'),
          'socket5'         =>  $request->getPost('socket5'),
        ];
        $result = $this->esyaModel->Guncelle($data,$kontrol->vnum,$db);
        if ($result) {
          LogAdd(lang('Esya.kayit.esyaDuzenlendi',['locale_name' => mb_convert_encoding($kontrol->locale_name, 'UTF-8' ,"ISO-8859-9"), 'vnum' => $kontrol->vnum]),'Esya/Index',session('user_id'));
          responseResult('success',lang('Esya.cikti.esyaDuzenlendi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

  public function Droplar($item_vnum = 0)
  {
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $kontrol  = $this->esyaModel->ItemProtoKontrol($item_vnum,$db);
    if (!$kontrol) {
      responseResult('error',lang('Esya.cikti.esyaYok'));
    }
    $siralama = ['mob_vnum','count','prob'];
    $query    = "SELECT drop_default.mob_vnum, drop_default.item_vnum, drop_default.count, drop_default.prob, mob_proto.locale_name FROM player.drop_default ";
    $query    .= "LEFT JOIN player.mob_proto on player.mob_proto.vnum=player.drop_default.mob_vnum ";
    $query    .= " WHERE item_vnum = ".$kontrol->vnum;

    if (
      isset($siralama[$request->getPost('order[0][column]')])
      && in_array($request->getPost('order[0][dir]'),['asc','desc'])
    ) {
      $query  .= " ORDER BY ".$siralama[$request->getPost('order[0][column]')].' '.addslashes(addcslashes($request->getPost('order[0][dir]'),'%'));
    }

    $yaz  = $this->esyaModel->AjaxAra($query,$db);
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->mob_vnum.' - '.mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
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
    $output = array(
      "draw"            =>  intval($_POST["draw"]),
      "recordsFiltered" =>  (count($yaz)==$request->getPost('length')?$request->getPost('start')+$request->getPost('length')+1:0),
      "data"            =>  $data
    );
    echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function DropEkle()
  {
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $request    =  \Config\Services::request();
    $validation =  \Config\Services::validation();
    $validation->setRules([
      'item_vnum' => ['label' => lang('Genel.esya'),  'rules' => "required|integer"],
      'count'     => ['label' => lang('Genel.adet'),  'rules' => "required|integer"],
      'prob'      => ['label' => lang('Genel.fiyat'), 'rules' => "required"],
      'mob_vnum'  => ['rules' => "required"],
    ]);
    if ($validation->withRequest($this->request)->run()){
      $db       = \Config\Database::connect('metin2');
      $kontrol  = $this->esyaModel->ItemProtoKontrol($request->getPost('item_vnum'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $canavarKontrol  = $this->esyaModel->MobProtoKontrol($request->getPost('mob_vnum'),$db);
        if (!$canavarKontrol) {
          responseResult('error',lang('Canavarlar.cikti.canavarYok'));
        }
        $data = [
          'mob_vnum'  =>  $canavarKontrol->vnum,
          'item_vnum' =>  $kontrol->vnum,
          'count'     =>  $request->getPost('count'),
          'prob'      =>  $request->getPost('prob'),
        ];
        $result = $this->esyaModel->DropEkle($data,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropEklendi',['mob' => mb_convert_encoding($canavarKontrol->locale_name, 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding($kontrol->locale_name, 'UTF-8' ,"ISO-8859-9")]),'Esya/Index',session('user_id'));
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
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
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
      $kontrol  = $this->esyaModel->DropKontrol($request->getPost('drop_mob_vnum'),$request->getPost('drop_item_vnum'),$request->getPost('drop_count'),$request->getPost('drop_prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $data = [
          'count' =>  $request->getPost('newCount'),
          'prob'  =>  $request->getPost('newProb'),
        ];

        $mobKontrol   = $this->esyaModel->MobProtoKontrol($kontrol->mob_vnum,$db);
        $esyaKontrol  = $this->esyaModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->esyaModel->DropGuncelle($data,$kontrol->mob_vnum,$kontrol->item_vnum,$kontrol->count,$kontrol->prob,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropGuncellendi',['mob' => mb_convert_encoding((isset($mobKontrol->locale_name)?$mobKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Esya/Index',session('user_id'));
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
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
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
      $kontrol  = $this->esyaModel->DropKontrol($request->getPost('mob_vnum'),$request->getPost('item_vnum'),$request->getPost('count'),$request->getPost('prob'),$db);
      if (!$kontrol) {
        responseResult('error',lang('Esya.cikti.esyaYok'));
      }else {
        $mobKontrol   = $this->esyaModel->MobProtoKontrol($kontrol->mob_vnum,$db);
        $esyaKontrol  = $this->esyaModel->ItemProtoKontrol($kontrol->item_vnum,$db);

        $result = $this->esyaModel->DropSil($kontrol->mob_vnum,$kontrol->item_vnum,$kontrol->count,$kontrol->prob,$db);
        if ($result) {
          LogAdd(lang('Canavar.kayit.dropSilindi',['mob' => mb_convert_encoding((isset($mobKontrol->locale_name)?$mobKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9"), 'item' => mb_convert_encoding((isset($esyaKontrol->locale_name)?$esyaKontrol->locale_name:$kontrol->mob_vnum), 'UTF-8' ,"ISO-8859-9")]),'Esya/Index',session('user_id'));
          responseResult('success',lang('Canavar.cikti.dropSilindi'));
        }else {
          responseResult('error',lang('Genel.bilinmeyenHata'));
        }
      }
    }else {
      responseResult('error',$validation->getErrors());
    }
  }

    public function SunucuyaGonderEski()
  {
    if (!IsAllowedViewModule('esyaDuzenleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    // Tek reload: panel_reload_flag â€” foreach(p2pPorts) spam yok
    $okFlag = false;
    try {
      $m2 = @new \mysqli(Metin2Host, Metin2User, Metin2Password, Metin2DbName, Metin2DbPort);
      if ($m2 && !$m2->connect_errno) {
        $m2->query("CREATE TABLE IF NOT EXISTS panel_reload_flag (
          id TINYINT NOT NULL PRIMARY KEY,
          reload_drop TINYINT(1) NOT NULL DEFAULT 0,
          reload_shop TINYINT(1) NOT NULL DEFAULT 0,
          reload_proto TINYINT(1) NOT NULL DEFAULT 0
        )");
        $m2->query("INSERT INTO panel_reload_flag (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
        $m2->query("UPDATE panel_reload_flag SET reload_proto=1 WHERE id=1");
        $okFlag = true;
        $m2->close();
      }
    } catch (\Throwable $e) {
      $okFlag = false;
    }
    if (!$okFlag && defined('p2pStatus') && p2pStatus == 1 && defined('p2pPorts')) {
      $ports = p2pPorts;
      $one = null;
      if (is_array($ports)) {
        foreach ($ports as $v) { $one = $v; break; }
      }
      if ($one) {
        @SendServer('P', 'RELOAD', $one);
      }
    }
    if (function_exists('LogAdd')) {
      LogAdd(lang('Esya.cikti.sunucuyaGonderildi'), 'Esya/Index', session('user_id'));
    }
    $msg = $okFlag
      ? (lang('Esya.cikti.sunucuyaGonderildi') . ' (tek reload bayragi)')
      : (lang('Esya.cikti.sunucuyaGonderildi') . ' (tek P2P)');
    responseResult('success', $msg);
  }

  public function Ara()
  {
    if (!IsAllowedViewModule('esyaArayabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(),$viewData);
    $viewData['efsunlar'] = $this->esyaModel->Efsunlar();
    return view("{$this->viewFolder}/Ara",$viewData);
  }

  public function AjaxAra()
  {
    if (!IsAllowedViewModule('esyaArayabilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db       = \Config\Database::connect('metin2');
    $request  = \Config\Services::request();
    $siralama = ['item.owner_id','item.id','item.window','item.vnum','item.vnum','item.count'];
    $query    = "SELECT player.name, item.id, item.window, item.vnum, item_proto.locale_name, item.count FROM player.item ";
    $query    .= "LEFT JOIN player.player on player.player.id=player.item.owner_id ";
    $query    .= "LEFT JOIN player.item_proto on player.item_proto.vnum=player.item.vnum ";

    if (is_numeric($request->getPost('vnum')) && $request->getPost('vnum')>0) {
      $query  .= " WHERE item.vnum = ".addslashes(addcslashes($request->getPost('vnum'),'%'));
    }

    if (
      is_numeric($request->getPost('countStart'))
      && is_numeric($request->getPost('countFinish'))
      && $request->getPost('countStart')>=0
      && $request->getPost('countFinish')>=$request->getPost('countStart')
    ) {
      if (!stristr($query,'WHERE')) {
        $query  .= " WHERE ";
      }else {
        $query  .= " AND ";
      }
      $query  .= " item.count >= ".addslashes(addcslashes($request->getPost('countStart'),'%'));
      $query  .= " AND item.count <= ".addslashes(addcslashes($request->getPost('countFinish'),'%'));
    }

    for ($i=0; $i < 6 ; $i++) {
      if (
        is_numeric($request->getPost('socket'.$i))
        && $request->getPost('socket'.$i)>0
      ) {
        if (!stristr($query,'WHERE')) {
          $query  .= " WHERE ";
        }else {
          $query  .= " AND ";
        }
        $query  .= " item.socket".$i." = ".addslashes(addcslashes($request->getPost('socket'.$i),'%'));
      }
    }

    if (
      in_array($request->getPost('window'),['INVENTORY','EQUIPMENT','SAFEBOX','MALL','DRAGON_SOUL_INVENTORY','BELT_INVENTORY','SWITCHBOT','GROUND'])
    ) {
      if (!stristr($query,'WHERE')) {
        $query  .= " WHERE ";
      }else {
        $query  .= " AND ";
      }
      $query  .= " item.window = '".addslashes(addcslashes($request->getPost('window'),'%'))."'";
    }

    for ($i=0; $i < 5 ; $i++) {
      if (
        is_numeric($request->getPost('attrtype'.$i))
        && is_numeric($request->getPost('attrvalue'.$i))
        && in_array($request->getPost('attrequal'.$i),['=','!='])
        && $request->getPost('attrtype'.$i)>=0
      ) {
        if (!stristr($query,'WHERE')) {
          $query  .= " WHERE ";
        }else {
          $query  .= " AND ";
        }
        $query  .= " item.attrtype".$i." ".$request->getPost('attrequal'.$i)." ".addslashes(addcslashes($request->getPost('attrtype'.$i),'%'));
        $query  .= " AND item.attrvalue".$i." ".$request->getPost('attrequal'.$i)." ".addslashes(addcslashes($request->getPost('attrvalue'.$i),'%'));
      }
    }

    if (
      isset($siralama[$request->getPost('order[0][column]')])
      && in_array($request->getPost('order[0][dir]'),['asc','desc'])
    ) {
      $query  .= " ORDER BY ".$siralama[$request->getPost('order[0][column]')].' '.addslashes(addcslashes($request->getPost('order[0][dir]'),'%'));
    }

    if (
      is_numeric($request->getPost('limit'))
      && is_numeric($request->getPost('start'))
      && $request->getPost('limit')>0
      && $request->getPost('start')>=0
    ) {
      $query  .= " LIMIT ".addslashes(addcslashes($request->getPost('limit'),'%')).' OFFSET '.addslashes(addcslashes($request->getPost('start'),'%'));
    }else {
      $query  .= " LIMIT 10";
    }

    $yaz = $this->esyaModel->AjaxAra($query,$db);
    if ($request->getPost('vnum')>0) {
      LogAdd(lang('Esya.kayit.esyaArandi',['vnum' => $request->getPost('vnum')]),'Esya/Ara',session('user_id'));
    }else {
      LogAdd(lang('Esya.kayit.bosEsyaArandi',['vnum' => $request->getPost('vnum')]),'Esya/Ara',session('user_id'));
    }
    $data = [];
    foreach ($yaz as $key => $value) {
      $sub_array = [];
      $sub_array[] = $value->name;
      $sub_array[] = $value->id;
      $sub_array[] = lang('Genel.'.$value->window);
      $sub_array[] = $value->vnum;
      $sub_array[] = mb_convert_encoding($value->locale_name, 'UTF-8' ,"ISO-8859-9");
      $sub_array[] = $value->count;
      $data[] = $sub_array;
    }
    $output = array(
      "draw"            =>  intval($_POST["draw"]),
      "recordsFiltered" =>  (count($yaz)==$request->getPost('limit')?$request->getPost('start')+$request->getPost('limit')+1:0),
      "data"            =>  $data
    );
    echo json_encode($output, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function Esyalar()
  {
    if (
      IsAllowedViewModule('esyaArayabilsin')
      || IsAllowedViewModule('esyaDuzenleyebilsin')
      || IsAllowedViewModule('yukseltmeEkleyebilsin')
      || IsAllowedViewModule('balikcilikEkleyebilsin')
      || IsAllowedViewModule('carkEkleyebilsin')
      || IsAllowedViewModule('biyologEkleyebilsin')
      || IsAllowedViewModule('nesneMarketEsyaEkleyebilsin')
      || IsAllowedViewModule('karakterEsyaGonderebilsin')
    ) {
      $request  = \Config\Services::request();
      $search   = $request->getGet('q');
      if (!$search) {
        $search = "";
      }
      $esyalar = $this->esyaModel->EsyaAra($search);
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


  





  // ====================================================================================
  //  ESYA YONETIM MERKEZI (v2) - liste, duzenle, set gorunumu, kopyala, toplu fiyat,
  //  kirik ikon, bekleyen degisiklikler ve sunucuya (txt + RELOAD p) gonderme
  // ====================================================================================

  protected function epJson($data, int $code = 200)
  {
    return $this->response->setStatusCode($code)->setJSON($data, true);
  }

  protected function epErr(string $msg, int $code = 200)
  {
    return $this->epJson(['ok' => false, 'error' => $msg], $code);
  }

  protected function epCanView(): bool { return IsAllowedViewModule('esyaGorebilsin'); }
  protected function epCanEdit(): bool { return IsAllowedViewModule('esyaDuzenleyebilsin'); }

  protected function epDb()
  {
    return \Config\Database::connect('metin2');
  }

  /** Seviye (limit tipi 1) SQL ifadesi */
  protected function epLvlExpr(): string
  {
    return '(CASE WHEN limittype0=1 THEN limitvalue0 WHEN limittype1=1 THEN limitvalue1 ELSE 0 END)';
  }

  /** Istekteki filtrelerden WHERE (db: latin5 baglanti) */
  protected function epWhere($db, array $src): string
  {
    $w = [];
    $q = trim((string) ($src['q'] ?? ''));
    if ($q !== '') {
      $like = addcslashes(EsyaPro::toDb($q), '%_\\');
      $likeSql = $db->escape('%' . $like . '%');
      $cond = "CONVERT(locale_name USING latin5) COLLATE latin5_turkish_ci LIKE " . $likeSql;
      if (ctype_digit($q)) {
        $cond = "vnum = " . (int) $q . " OR vnum LIKE " . $db->escape($q . '%') . " OR " . $cond;
      }
      $w[] = '(' . $cond . ')';
    }
    $tur = (string) ($src['tur'] ?? '');
    $groups = EsyaPro::filterGroups();
    if ($tur !== '' && isset($groups[$tur])) {
      $w[] = '(' . $groups[$tur][1] . ')';
    } elseif ($tur !== '' && ctype_digit($tur) && isset(EsyaPro::types()[(int) $tur])) {
      $w[] = 'type=' . (int) $tur;
    }
    $lvmin = (string) ($src['lvmin'] ?? '');
    $lvmax = (string) ($src['lvmax'] ?? '');
    if ($lvmin !== '' && ctype_digit($lvmin)) {
      $w[] = $this->epLvlExpr() . ' >= ' . (int) $lvmin;
    }
    if ($lvmax !== '' && ctype_digit($lvmax)) {
      $w[] = $this->epLvlExpr() . ' <= ' . (int) $lvmax;
    }
    if (!empty($src['bekleyen'])) {
      EsyaPro::ensureDirty($db);
      $w[] = 'vnum IN (SELECT vnum FROM panel_item_dirty)';
    }
    return $w ? ' WHERE ' . implode(' AND ', $w) : '';
  }

  public function Index()
  {
    if (!IsAllowedViewModule('esyaGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData = array_merge(ConstantHeader(), $viewData);
    $viewData['efsunlar'] = $this->esyaModel->Efsunlar();
    $viewData['esyaMaps'] = EsyaPro::jsMaps();
    return view("{$this->viewFolder}/Index", $viewData);
  }

  /** Liste (sunucu tarafli sayfalama) */
  public function Liste()
  {
    if (!$this->epCanView()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db  = $this->epDb();
    $req = $this->request->getPost();
    $where = $this->epWhere($db, $req);

    $sorts = ['vnum' => 'vnum', 'ad' => 'locale_name', 'seviye' => 'lvl', 'alis' => 'gold', 'satis' => 'shop_buy_price', 'tur' => 'type'];
    $sort  = $sorts[$req['sort'] ?? 'vnum'] ?? 'vnum';
    $dir   = (($req['dir'] ?? 'asc') === 'desc') ? 'DESC' : 'ASC';
    $start = max(0, (int) ($req['start'] ?? 0));
    $len   = min(200, max(5, (int) ($req['length'] ?? 25)));

    $total = (int) $db->query('SELECT COUNT(*) c FROM item_proto' . $where)->getRow()->c;
    $sql = 'SELECT vnum, locale_name, type, subtype, flag, antiflag, gold, shop_buy_price, refined_vnum, refine_set, '
         . $this->epLvlExpr() . ' AS lvl FROM item_proto' . $where
         . " ORDER BY {$sort} {$dir}, vnum ASC LIMIT {$len} OFFSET {$start}";
    $rows = $db->query($sql)->getResult();

    $vn = []; $refs = [];
    foreach ($rows as $r) {
      $vn[] = (int) $r->vnum;
      if ($r->refined_vnum > 0) { $refs[(int) $r->refined_vnum] = true; }
    }
    $icons = EsyaPro::iconMap(array_merge($vn, array_keys($refs)));
    $refName = [];
    if ($refs) {
      foreach ($db->query('SELECT vnum, locale_name FROM item_proto WHERE vnum IN (' . implode(',', array_keys($refs)) . ')')->getResult() as $x) {
        $refName[(int) $x->vnum] = EsyaPro::fromDb($x->locale_name);
      }
    }
    EsyaPro::ensureDirty($db);
    $dirty = [];
    if ($vn) {
      foreach ($db->query('SELECT vnum FROM panel_item_dirty WHERE vnum IN (' . implode(',', $vn) . ')')->getResult() as $x) {
        $dirty[(int) $x->vnum] = true;
      }
    }
    $data = [];
    foreach ($rows as $r) {
      $v = (int) $r->vnum;
      $rv = (int) $r->refined_vnum;
      $data[] = [
        'vnum'    => $v,
        'ad'      => EsyaPro::fromDb($r->locale_name),
        'tur'     => (int) $r->type,
        'alt'     => (int) $r->subtype,
        'lv'      => (int) $r->lvl,
        'alis'    => (int) $r->gold,
        'satis'   => (int) $r->shop_buy_price,
        'sonraki' => $rv > 0 ? ['vnum' => $rv, 'ad' => $refName[$rv] ?? '?', 'ikon' => $icons[$rv] ?? '', 'var' => isset($refName[$rv])] : null,
        'istif'   => (((int) $r->flag & (4 | 16384)) !== 0),
        'ikon'    => $icons[$v] ?? '',
        'bekliyor' => isset($dirty[$v]),
      ];
    }
    return $this->epJson([
      'ok' => true, 'toplam' => $total, 'veri' => $data,
      'bekleyen' => EsyaPro::dirtyCount($db),
    ]);
  }

  /** Tek eslesen satir + txt'deki gercek degerler */
  protected function epRowFull($db, int $vnum)
  {
    return $db->query('SELECT * FROM item_proto WHERE vnum=' . $vnum . ' LIMIT 1')->getRow();
  }

  public function Detay($id = 0)
  {
    if (!$this->epCanView()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $vnum = (int) $id;
    $r = $this->epRowFull($db, $vnum);
    if (!$r) { return $this->epErr(lang('Esya.cikti.esyaYok')); }
    $out = (array) $r;
    unset($out['name'], $out['immuneflag']);
    $out['locale_name'] = EsyaPro::fromDb($r->locale_name);
    // txt'deki gercek specular (MySQL kopyasi her RELOAD'da sifirlanir)
    $out['specular_known'] = false;
    $api = (new ControlApi())->Get('/proto_rows?vnums=' . $vnum, 4);
    if (!empty($api['ok']) && isset($api['rows'][(string) $vnum])) {
      $out['specular'] = (int) $api['rows'][(string) $vnum]['specular'];
      $out['specular_known'] = true;
    }
    $icons = EsyaPro::iconMap([$vnum]);
    $out['ikon'] = $icons[$vnum] ?? '';
    EsyaPro::ensureDirty($db);
    $d = $db->query('SELECT patch FROM panel_item_dirty WHERE vnum=' . $vnum)->getRow();
    $out['bekliyor'] = (bool) $d;
    $out['ok'] = true;
    return $this->epJson($out);
  }

  /** Gelen alanlari dogrula; [temiz dizi, hata|null] */
  protected function epValidate(array $in, bool $needName = true): array
  {
    $int = function ($k, $lo, $hi) use ($in) {
      if (!array_key_exists($k, $in) || $in[$k] === '' || $in[$k] === null) { return [null, null]; }
      if (!is_numeric($in[$k]) || (string) (int) $in[$k] !== (string) (int) $in[$k]) { return [null, "$k sayı olmalı"]; }
      $v = (int) $in[$k];
      if ($v < $lo || $v > $hi) { return [null, "$k $lo..$hi aralığında olmalı"]; }
      return [$v, null];
    };
    $ranges = [
      'type' => [0, 34], 'subtype' => [0, 60], 'antiflag' => [0, (1 << 20) - 1], 'flag' => [0, (1 << 19) - 1],
      'wearflag' => [0, (1 << 22) - 1], 'gold' => [0, 2147483647], 'shop_buy_price' => [0, 2147483647],
      'refined_vnum' => [0, 2147483647], 'refine_set' => [0, 65535], 'magic_pct' => [0, 100], 'specular' => [0, 100],
      'socket_pct' => [0, 100], 'addon_type' => [-32768, 32767], 'limittype0' => [0, 9], 'limittype1' => [0, 9],
      'applytype0' => [0, 114], 'applytype1' => [0, 114], 'applytype2' => [0, 114], 'weight' => [0, 127],
      'size' => [1, 3],
    ];
    foreach (['limitvalue0','limitvalue1','applyvalue0','applyvalue1','applyvalue2','value0','value1','value2','value3','value4','value5'] as $k) {
      $ranges[$k] = [-2147483648, 2147483647];
    }
    foreach (['socket0','socket1','socket2','socket3','socket4','socket5'] as $k) { $ranges[$k] = [-1, 2147483647]; }
    $clean = [];
    foreach ($ranges as $k => $rg) {
      [$v, $e] = $int($k, $rg[0], $rg[1]);
      if ($e) { return [[], $e]; }
      if ($v !== null) { $clean[$k] = $v; }
    }
    if (isset($clean['type'], $clean['subtype'])) {
      $subs = EsyaPro::subtypes();
      if (isset($subs[$clean['type']])) {
        if ($clean['subtype'] >= count($subs[$clean['type']])) { return [[], 'Bu tür için geçersiz alt tür.']; }
      } elseif ($clean['subtype'] !== 0) {
        return [[], 'Bu türün alt türü yok (0 olmalı).'];
      }
    }
    if (array_key_exists('locale_name', $in)) {
      $name = trim((string) $in['locale_name']);
      if ($needName || $name !== '') {
        $e = EsyaPro::nameError($name);
        if ($e) { return [[], $e]; }
      }
      $clean['locale_name'] = $name;
    }
    return [$clean, null];
  }

  /** DB satirina gore farki (txt'ye yazilacak alanlar) cikarir */
  protected function epDiff($cur, array $new, ?int $specOrig = null): array
  {
    $diff = [];
    foreach (EsyaPro::TXT_FIELDS as $k) {
      if (!array_key_exists($k, $new)) { continue; }
      if ($k === 'specular') {
        if ($specOrig !== null && (int) $new[$k] !== $specOrig) { $diff[$k] = (int) $new[$k]; }
        continue;
      }
      if ((string) $cur->$k !== (string) $new[$k]) { $diff[$k] = (int) $new[$k]; }
    }
    if (isset($diff['type']) && !isset($diff['subtype'])) { $diff['subtype'] = (int) ($new['subtype'] ?? $cur->subtype); }
    if (isset($diff['subtype']) && !isset($diff['type'])) { $diff['type'] = (int) ($new['type'] ?? $cur->type); }
    if (isset($new['locale_name']) && $new['locale_name'] !== EsyaPro::fromDb($cur->locale_name)) {
      $diff['locale_name'] = $new['locale_name'];
    }
    return $diff;
  }

  public function Duzenle()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db   = $this->epDb();
    $post = $this->request->getPost();
    $vnum = (int) ($post['vnum'] ?? 0);
    $cur  = $vnum > 0 ? $this->epRowFull($db, $vnum) : null;
    if (!$cur) { return $this->epErr(lang('Esya.cikti.esyaYok')); }
    [$clean, $err] = $this->epValidate($post, true);
    if ($err) { return $this->epErr($err); }

    $specOrig = (isset($post['specular_orig']) && $post['specular_orig'] !== '') ? (int) $post['specular_orig'] : null;
    $diff = $this->epDiff($cur, $clean, $specOrig);

    $refine = isset($diff['refined_vnum']) || isset($diff['refine_set']);
    $hedef = (int) ($clean['refined_vnum'] ?? $cur->refined_vnum);
    $set   = (int) ($clean['refine_set'] ?? $cur->refine_set);
    if ($refine) {
      $e = EsyaPro::refineError($db, $vnum, (int) ($clean['type'] ?? $cur->type), $hedef, $set);
      if ($e) { return $this->epErr($e); }
    }

    $upd = $clean;
    if (isset($upd['locale_name'])) { $upd['locale_name'] = EsyaPro::toDb($upd['locale_name']); }
    if ($specOrig === null) { unset($upd['specular']); }
    unset($upd['size']);
    $db->table('item_proto')->where('vnum', $vnum)->update($upd);
    if ($diff) { EsyaPro::markDirty($db, [$vnum => $diff]); }
    LogAdd(lang('Esya.kayit.esyaDuzenlendi', ['locale_name' => EsyaPro::fromDb($cur->locale_name), 'vnum' => $vnum]), 'Esya/Index', session('user_id'));
    $msg = $diff ? 'Eşya kaydedildi. Oyuna yansıması için “Sunucuya Gönder”e basın.' : 'Değişiklik yok.';
    if ($refine) {
      // yukseltme baglantisi degisti: txt'ye hemen yaz ve RELOAD p gonder
      $push = EsyaPro::push($db);
      $msg = 'Eşya kaydedildi. ' . $push['msg'] . EsyaPro::refineNote($hedef, $set);
    }
    return $this->epJson(['ok' => true, 'msg' => $msg, 'bekleyen' => EsyaPro::dirtyCount($db)]);
  }

  // ------------------------------------------------------------------ set (+0..+9) gorunumu

  protected function epChain($db, int $vnum): array
  {
    // geriye: bu esyayi refined_vnum ile gosteren zinciri bul
    $start = $vnum;
    for ($i = 0; $i < 60; $i++) {
      $prev = $db->query('SELECT vnum FROM item_proto WHERE refined_vnum=' . $start . ' AND vnum<>' . $start . ' ORDER BY vnum DESC LIMIT 1')->getRow();
      if (!$prev) { break; }
      $start = (int) $prev->vnum;
    }
    $chain = []; $seen = [];
    $cur = $start;
    for ($i = 0; $i < 60 && $cur > 0 && !isset($seen[$cur]); $i++) {
      $r = $db->query('SELECT * FROM item_proto WHERE vnum=' . $cur)->getRow();
      if (!$r) { break; }
      $seen[$cur] = true;
      $chain[] = $r;
      $cur = (int) $r->refined_vnum;
    }
    return $chain;
  }

  public function SetGorunumu($id = 0)
  {
    if (!$this->epCanView()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $chain = $this->epChain($db, (int) $id);
    if (!$chain) { return $this->epErr(lang('Esya.cikti.esyaYok')); }
    $icons = EsyaPro::iconMap(array_map(function ($r) { return (int) $r->vnum; }, $chain));
    EsyaPro::ensureDirty($db);
    $dirty = [];
    foreach ($db->query('SELECT vnum FROM panel_item_dirty WHERE vnum IN (' . implode(',', array_map(function ($r) { return (int) $r->vnum; }, $chain)) . ')')->getResult() as $x) {
      $dirty[(int) $x->vnum] = true;
    }
    $out = [];
    foreach ($chain as $r) {
      $v = (int) $r->vnum;
      $out[] = [
        'vnum' => $v, 'ad' => EsyaPro::fromDb($r->locale_name), 'ikon' => $icons[$v] ?? '', 'bekliyor' => isset($dirty[$v]),
        'tur' => (int) $r->type, 'alt' => (int) $r->subtype,
        'lv' => (int) (($r->limittype0 == 1) ? $r->limitvalue0 : (($r->limittype1 == 1) ? $r->limitvalue1 : 0)),
        'gold' => (int) $r->gold, 'shop_buy_price' => (int) $r->shop_buy_price,
        'refined_vnum' => (int) $r->refined_vnum, 'refine_set' => (int) $r->refine_set, 'magic_pct' => (int) $r->magic_pct,
        'value0' => (int) $r->value0, 'value1' => (int) $r->value1, 'value2' => (int) $r->value2,
        'value3' => (int) $r->value3, 'value4' => (int) $r->value4, 'value5' => (int) $r->value5,
        'applytype0' => (int) $r->applytype0, 'applyvalue0' => (int) $r->applyvalue0,
        'applytype1' => (int) $r->applytype1, 'applyvalue1' => (int) $r->applyvalue1,
        'applytype2' => (int) $r->applytype2, 'applyvalue2' => (int) $r->applyvalue2,
      ];
    }
    return $this->epJson(['ok' => true, 'zincir' => $out, 'secili' => (int) $id]);
  }

  /** Set penceresinden toplu kayit: rows = [{vnum, alan: deger,...}] */
  public function SetKaydet()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $rows = json_decode((string) $this->request->getPost('rows'), true);
    if (!is_array($rows) || !$rows) { return $this->epErr('Kaydedilecek veri yok.'); }
    if (count($rows) > 60) { return $this->epErr('Çok fazla satır.'); }
    $allowed = ['gold','shop_buy_price','refined_vnum','refine_set','magic_pct','limitvalue0','applyvalue0','applyvalue1','applyvalue2',
                'value0','value1','value2','value3','value4','value5'];
    $changes = []; $updates = []; $refine = false; $note = ''; $n = 0;
    foreach ($rows as $row) {
      $vnum = (int) ($row['vnum'] ?? 0);
      $cur = $vnum > 0 ? $this->epRowFull($db, $vnum) : null;
      if (!$cur) { continue; }
      $in = array_intersect_key($row, array_flip($allowed));
      [$clean, $err] = $this->epValidate($in, false);
      if ($err) { return $this->epErr("$vnum: $err"); }
      $diff = $this->epDiff($cur, $clean, null);
      if (!$diff) { continue; }
      if (isset($diff['refined_vnum']) || isset($diff['refine_set'])) {
        $hedef = (int) ($clean['refined_vnum'] ?? $cur->refined_vnum);
        $set   = (int) ($clean['refine_set'] ?? $cur->refine_set);
        $e = EsyaPro::refineError($db, $vnum, (int) $cur->type, $hedef, $set);
        if ($e) { return $this->epErr("$vnum: $e"); }
        $note = $note ?: EsyaPro::refineNote($hedef, $set);
        $refine = true;
      }
      $updates[$vnum] = $clean;
      $changes[$vnum] = $diff; $n++;
    }
    // once tum satirlar dogrulanir, sonra yazilir (yarim kayit kalmasin)
    foreach ($updates as $vnum => $clean) { $db->table('item_proto')->where('vnum', $vnum)->update($clean); }
    EsyaPro::markDirty($db, $changes);
    if ($n) { LogAdd("Esya set toplu duzenleme ($n esya)", 'Esya/Index', session('user_id')); }
    $msg = $n ? "$n eşya güncellendi. Oyuna yansıması için “Sunucuya Gönder”e basın." : 'Değişiklik yok.';
    if ($refine) {
      $push = EsyaPro::push($db);
      $msg = "$n eşya güncellendi. " . $push['msg'] . $note;
    }
    return $this->epJson(['ok' => true, 'msg' => $msg, 'bekleyen' => EsyaPro::dirtyCount($db)]);
  }

  // ------------------------------------------------------------------ kopyala / yeni esya

  /** from'dan baslayarak 'size' kadar ardisik bos vnum blogu */
  protected function epFreeBlock($db, int $from, int $size): int
  {
    $from = max(1, $from);
    $taken = [];
    foreach ($db->query('SELECT vnum FROM item_proto WHERE vnum BETWEEN ' . $from . ' AND ' . ($from + 20000))->getResult() as $r) { $taken[(int) $r->vnum] = true; }
    for ($v = $from; $v < $from + 20000; $v++) {
      $ok = true;
      for ($k = 0; $k < $size; $k++) { if (isset($taken[$v + $k])) { $ok = false; $v += $k; break; } }
      if ($ok) { return $v; }
    }
    return 0;
  }

  protected function epInsertCopy($db, $src, int $newVnum, string $name, ?int $refined = null)
  {
    $row = (array) $src;
    $row['vnum'] = $newVnum;
    $row['name'] = EsyaPro::toDb($name);
    $row['locale_name'] = EsyaPro::toDb($name);
    if ($refined !== null) { $row['refined_vnum'] = $refined; }
    $db->table('item_proto')->insert($row);
    $fields = ['locale_name' => $name, 'size' => (int) ($src->size ?? 1)];
    foreach (EsyaPro::TXT_FIELDS as $k) { $fields[$k] = (int) $row[$k]; }
    return $fields;
  }

  public function Kopyala()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $source = (int) $this->request->getPost('kaynak');
    $newV   = (int) $this->request->getPost('yeni_vnum');
    $name   = trim((string) $this->request->getPost('ad'));
    $e = EsyaPro::nameError($name);
    if ($e) { return $this->epErr($e); }
    $src = $source > 0 ? $this->epRowFull($db, $source) : null;
    if ($source > 0 && !$src) { return $this->epErr('Kaynak eşya bulunamadı.'); }
    if ($newV <= 0) { $newV = $this->epFreeBlock($db, $source > 0 ? $source + 1 : 90000, 1); }
    if ($newV <= 0 || $newV > 2147483000) { return $this->epErr('Geçerli bir vnum bulunamadı.'); }
    if ($this->epRowFull($db, $newV)) { return $this->epErr("$newV vnumu zaten kullanılıyor."); }
    if (!$src) {
      $src = (object) ['vnum' => 0, 'name' => '', 'locale_name' => '', 'type' => 0, 'subtype' => 0, 'weight' => 0, 'size' => 1, 'antiflag' => 0,
        'flag' => 0, 'wearflag' => 0, 'immuneflag' => '', 'gold' => 0, 'shop_buy_price' => 0, 'refined_vnum' => 0, 'refine_set' => 0,
        'refine_set2' => 0, 'magic_pct' => 0, 'limittype0' => 0, 'limitvalue0' => 0, 'limittype1' => 0, 'limitvalue1' => 0,
        'applytype0' => 0, 'applyvalue0' => 0, 'applytype1' => 0, 'applyvalue1' => 0, 'applytype2' => 0, 'applyvalue2' => 0,
        'applytype3' => 0, 'applyvalue3' => 0, 'applytype4' => 0, 'applyvalue4' => 0, 'value0' => 0, 'value1' => 0, 'value2' => 0,
        'value3' => 0, 'value4' => 0, 'value5' => 0, 'socket0' => -1, 'socket1' => -1, 'socket2' => -1, 'socket3' => -1, 'socket4' => -1,
        'socket5' => -1, 'specular' => 0, 'socket_pct' => 0, 'addon_type' => 0];
    }
    $fields = $this->epInsertCopy($db, $src, $newV, $name, 0);
    if ($source > 0) {
      $api = (new ControlApi())->Get('/proto_rows?vnums=' . $source, 4);
      if (!empty($api['ok']) && isset($api['rows'][(string) $source])) { $fields['specular'] = (int) $api['rows'][(string) $source]['specular']; }
    }
    EsyaPro::markDirty($db, [$newV => $fields], true);
    LogAdd("Esya kopyalandi/yeni: $source -> $newV ($name)", 'Esya/Index', session('user_id'));
    return $this->epJson(['ok' => true, 'vnum' => $newV, 'msg' => "$newV vnumlu eşya oluşturuldu. Oyuna yansıması için “Sunucuya Gönder”e basın.", 'bekleyen' => EsyaPro::dirtyCount($db)]);
  }

  /** Bir +0..+N zincirini yeni bir vnum blogu altinda kopyalar */
  public function SetKopyala()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $vnum = (int) $this->request->getPost('vnum');
    $base = (int) $this->request->getPost('yeni_vnum');
    $name = trim((string) $this->request->getPost('ad'));
    $name = preg_replace('/\s*\+\d+$/u', '', $name);
    $e = EsyaPro::nameError($name . '+0');
    if ($e) { return $this->epErr($e); }
    $chain = $this->epChain($db, $vnum);
    if (!$chain) { return $this->epErr(lang('Esya.cikti.esyaYok')); }
    $taban = function ($r) { return preg_replace('/\s*\+\d+$/u', '', EsyaPro::fromDb($r->locale_name)); };
    foreach ($chain as $r) {
      if ((int) $r->vnum === $vnum) {
        $ad = $taban($r);
        $chain = array_values(array_filter($chain, function ($x) use ($taban, $ad) { return $taban($x) === $ad; }));
        break;
      }
    }
    $n = count($chain);
    if ($base <= 0) { $base = $this->epFreeBlock($db, ((int) end($chain)->vnum) + 1, $n); }
    if ($base <= 0) { return $this->epErr('Boş vnum bloğu bulunamadı.'); }
    for ($i = 0; $i < $n; $i++) {
      if ($this->epRowFull($db, $base + $i)) { return $this->epErr(($base + $i) . ' vnumu zaten kullanılıyor.'); }
    }
    $changes = [];
    foreach ($chain as $i => $src) {
      $next = ($i < $n - 1) ? $base + $i + 1 : 0;
      $changes[$base + $i] = $this->epInsertCopy($db, $src, $base + $i, $name . '+' . $i, $next);
    }
    EsyaPro::markDirty($db, $changes, true);
    LogAdd("Esya seti kopyalandi: $vnum -> $base ($name, $n kademe)", 'Esya/Index', session('user_id'));
    return $this->epJson(['ok' => true, 'vnum' => $base, 'msg' => "$n kademeli set $base vnumundan itibaren oluşturuldu. Oyuna yansıması için “Sunucuya Gönder”e basın.", 'bekleyen' => EsyaPro::dirtyCount($db)]);
  }

  public function BosVnum()
  {
    if (!$this->epCanView()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $from = (int) $this->request->getGet('from');
    $size = max(1, min(30, (int) $this->request->getGet('adet') ?: 1));
    return $this->epJson(['ok' => true, 'vnum' => $this->epFreeBlock($db, $from > 0 ? $from : 90000, $size)]);
  }

  // ------------------------------------------------------------------ toplu fiyat

  public function TopluFiyat()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db  = $this->epDb();
    $req = $this->request->getPost();
    $hedef = (string) ($req['hedef'] ?? 'ikisi');
    $islem = (string) ($req['islem'] ?? 'yuzde');
    $deger = (string) ($req['deger'] ?? '');
    $yuvarla = max(1, min(100000, (int) ($req['yuvarla'] ?? 1)));
    $dry = !empty($req['dry']);
    if (!in_array($hedef, ['alis', 'satis', 'ikisi'], true) || !in_array($islem, ['yuzde', 'carp', 'sabit', 'ekle'], true)) {
      return $this->epErr('Geçersiz işlem.');
    }
    if (!is_numeric($deger)) { return $this->epErr('Değer sayı olmalı.'); }
    $deger = (float) $deger;
    $ids = array_values(array_filter(array_map('intval', (array) ($req['ids'] ?? [])), function ($x) { return $x > 0; }));
    $where = $ids ? ' WHERE vnum IN (' . implode(',', $ids) . ')' : $this->epWhere($db, $req);
    if (!$ids && $where === '') { return $this->epErr('Toplu işlem için bir filtre uygulayın veya eşya seçin.'); }
    $rows = $db->query('SELECT vnum, locale_name, gold, shop_buy_price FROM item_proto' . $where . ' ORDER BY vnum LIMIT 5001')->getResult();
    if (count($rows) > 5000) { return $this->epErr('En fazla 5000 eşya güncellenebilir. Filtreyi daraltın.'); }
    $calc = function ($old) use ($islem, $deger, $yuvarla) {
      switch ($islem) {
        case 'yuzde': $v = $old * (1 + $deger / 100); break;
        case 'carp':  $v = $old * $deger; break;
        case 'ekle':  $v = $old + $deger; break;
        default:      $v = $deger;
      }
      $v = (int) (round($v / $yuvarla) * $yuvarla);
      return max(0, min(2147483647, $v));
    };
    $plan = []; $sample = [];
    foreach ($rows as $r) {
      $ch = [];
      if ($hedef !== 'satis') { $n = $calc((int) $r->gold); if ($n !== (int) $r->gold) { $ch['gold'] = $n; } }
      if ($hedef !== 'alis') { $n = $calc((int) $r->shop_buy_price); if ($n !== (int) $r->shop_buy_price) { $ch['shop_buy_price'] = $n; } }
      if ($ch) {
        $plan[(int) $r->vnum] = $ch;
        if (count($sample) < 10) {
          $sample[] = ['vnum' => (int) $r->vnum, 'ad' => EsyaPro::fromDb($r->locale_name),
            'alis' => [(int) $r->gold, $ch['gold'] ?? (int) $r->gold], 'satis' => [(int) $r->shop_buy_price, $ch['shop_buy_price'] ?? (int) $r->shop_buy_price]];
        }
      }
    }
    if ($dry) {
      return $this->epJson(['ok' => true, 'dry' => true, 'secilen' => count($rows), 'degisecek' => count($plan), 'ornek' => $sample]);
    }
    foreach ($plan as $vnum => $ch) { $db->table('item_proto')->where('vnum', $vnum)->update($ch); }
    EsyaPro::markDirty($db, $plan);
    LogAdd('Esya toplu fiyat: ' . count($plan) . " esya ($islem $deger, $hedef)", 'Esya/Index', session('user_id'));
    return $this->epJson(['ok' => true, 'degisen' => count($plan), 'msg' => count($plan) . ' eşyanın fiyatı güncellendi. Oyuna yansıması için “Sunucuya Gönder”e basın.', 'bekleyen' => EsyaPro::dirtyCount($db)]);
  }

  // ------------------------------------------------------------------ kirik ikon

  public function KirikIkon()
  {
    if (!$this->epCanView()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    $fresh = !empty($this->request->getPost('yenile'));
    $cache = GetFileCache('EsyaKirikIkon');
    if ($cache && !$fresh) { return $this->epJson($cache); }
    $panel = \Config\Database::connect();
    $map = [];
    foreach ($panel->query('SELECT vnum, icon FROM item_icon')->getResult() as $r) {
      $map[(int) $r->vnum][] = (string) $r->icon;
    }
    $list = []; $bozuk = 0; $total = 0;
    foreach ($db->query('SELECT vnum, locale_name FROM item_proto ORDER BY vnum')->getResult() as $r) {
      $v = (int) $r->vnum; $total++;
      $sebep = '';
      if (empty($map[$v])) { $sebep = 'İkon kaydı yok'; }
      else {
        $ok = false;
        foreach ($map[$v] as $ic) { if (is_file(FCPATH . 'assets/img/icon/' . ltrim($ic, '/'))) { $ok = true; break; } }
        if (!$ok) { $sebep = 'İkon dosyası yok (' . $map[$v][0] . ')'; }
      }
      if ($sebep !== '') {
        $bozuk++;
        if (count($list) < 1500) { $list[] = ['vnum' => $v, 'ad' => EsyaPro::fromDb($r->locale_name), 'sebep' => $sebep]; }
      }
    }
    $out = ['ok' => true, 'toplam' => $total, 'kirik' => $bozuk, 'liste' => $list, 'zaman' => date('H:i:s')];
    CreateFileCache('EsyaKirikIkon', $out, 600);
    return $this->epJson($out);
  }

  // ------------------------------------------------------------------ bekleyen degisiklikler

  public function Bekleyenler()
  {
    if (!$this->epCanView()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    EsyaPro::ensureDirty($db);
    $out = [];
    foreach ($db->query('SELECT vnum, is_new, patch, updated_at FROM panel_item_dirty ORDER BY vnum LIMIT 500')->getResult() as $r) {
      $p = json_decode($r->patch, true) ?: [];
      $out[] = ['vnum' => (int) $r->vnum, 'yeni' => (bool) $r->is_new, 'alanlar' => array_keys($p), 'zaman' => $r->updated_at];
    }
    return $this->epJson(['ok' => true, 'liste' => $out, 'toplam' => EsyaPro::dirtyCount($db)]);
  }

  public function BekleyenTemizle()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    $db = $this->epDb();
    EsyaPro::ensureDirty($db);
    $ids = array_values(array_filter(array_map('intval', (array) $this->request->getPost('ids')), function ($x) { return $x > 0; }));
    if ($ids) { $db->query('DELETE FROM panel_item_dirty WHERE vnum IN (' . implode(',', $ids) . ')'); }
    else { $db->query('DELETE FROM panel_item_dirty'); }
    return $this->epJson(['ok' => true, 'msg' => 'Bekleyen kayıtlar temizlendi (veritabanı değerleri korunur, sunucuya gönderilmez).', 'bekleyen' => EsyaPro::dirtyCount($db)]);
  }

  // ------------------------------------------------------------------ sunucuya gonder

  public function SunucuyaGonder()
  {
    if (!$this->epCanEdit()) { return $this->epErr(lang('Genel.yetkinYok')); }
    return $this->epJson(EsyaPro::push($this->epDb()));
  }

  /* PANEL_ESYA_ACIKLAMA */
  protected function panelItemDescDb()
  {
    try { $m = @new \mysqli(Metin2Host, Metin2User, Metin2Password, Metin2DbName, Metin2DbPort); }
    catch (\Throwable $e) { return null; }
    if (!$m || $m->connect_errno) return null;
    @$m->set_charset('utf8mb4');
    @$m->query("CREATE TABLE IF NOT EXISTS panel_item_desc (
      vnum INT UNSIGNED NOT NULL PRIMARY KEY,
      name VARCHAR(128) NOT NULL DEFAULT '',
      description TEXT NOT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $m;
  }

  protected function panelItemDescCachePath()
  {
    return WRITEPATH . 'itemdesc.txt';
  }

  protected function panelItemDescImportFile($m, $path)
  {
    if (!is_file($path)) return 0;
    $fh = @fopen($path, 'rb');
    if (!$fh) return 0;
    $stmt = $m->prepare("REPLACE INTO panel_item_desc (vnum, name, description) VALUES (?,?,?)");
    if (!$stmt) { fclose($fh); return 0; }
    $n = 0;
    while (($line = fgets($fh)) !== false) {
      $line = rtrim($line, "\r\n");
      if ($line === '' || (isset($line[0]) && $line[0] === '#')) continue;
      if (function_exists('mb_check_encoding') && !mb_check_encoding($line, 'UTF-8')) {
        $line = @mb_convert_encoding($line, 'UTF-8', 'ISO-8859-9,Windows-1254,CP1254,UTF-8');
      }
      $parts = preg_split("/\t+/", $line, 3);
      if (!$parts || count($parts) < 2) continue;
      $vnum = (int)$parts[0];
      if ($vnum <= 0) continue;
      $name = $parts[1];
      $desc = isset($parts[2]) ? $parts[2] : '';
      $stmt->bind_param('iss', $vnum, $name, $desc);
      if ($stmt->execute()) $n++;
    }
    fclose($fh);
    $stmt->close();
    return $n;
  }

  protected function panelItemDescExport($m)
  {
    $path = WRITEPATH . 'itemdesc_export.txt';
    $res = @$m->query("SELECT vnum, name, description FROM panel_item_desc ORDER BY vnum ASC");
    if (!$res) return;
    $fh = @fopen($path, 'wb');
    if (!$fh) return;
    while ($row = $res->fetch_assoc()) {
      $name = str_replace(["\t", "\r", "\n"], [' ', '', ''], $row['name']);
      $desc = str_replace(["\r\n", "\r", "\n", "\t"], ['\\n', '\\n', '\\n', ' '], $row['description']);
      fwrite($fh, ((int)$row['vnum']) . "\t" . $name . "\t" . $desc . "\n");
    }
    fclose($fh);
  }

  protected function panelItemDescJson($ok, $msg, $extra = [])
  {
    $payload = array_merge(['ok' => (bool)$ok, 'msg' => (string)$msg], $extra);
    if (function_exists('responseResult')) {
      responseResult($ok ? 'success' : 'error', $msg, $payload);
      return;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
  }

  public function AciklamaGet()
  {
    $vnum = (int)($this->request->getGet('vnum') ?? $this->request->getPost('vnum') ?? 0);
    if ($vnum <= 0) { $this->panelItemDescJson(false, 'vnum yok'); return; }
    $m = $this->panelItemDescDb();
    if (!$m) { $this->panelItemDescJson(false, 'DB baglanti hatasi (Metin2Host)'); return; }

    $name = ''; $desc = ''; $found = false;
    if ($st = $m->prepare("SELECT name, description FROM panel_item_desc WHERE vnum=? LIMIT 1")) {
      $st->bind_param('i', $vnum);
      $st->execute();
      $st->bind_result($name, $desc);
      $found = (bool)$st->fetch();
      $st->close();
    }

    if (!$found || $desc === '' || $desc === null) {
      $cache = $this->panelItemDescCachePath();
      if (is_file($cache) && ($fh = @fopen($cache, 'rb'))) {
        while (($line = fgets($fh)) !== false) {
          $line = rtrim($line, "\r\n");
          if ($line === '' || $line[0] === '#') continue;
          if (function_exists('mb_check_encoding') && !mb_check_encoding($line, 'UTF-8')) {
            $line = @mb_convert_encoding($line, 'UTF-8', 'ISO-8859-9,Windows-1254,CP1254,UTF-8');
          }
          $parts = preg_split("/\t+/", $line, 3);
          if (!$parts || (int)$parts[0] !== $vnum) continue;
          $name = $parts[1];
          $desc = isset($parts[2]) ? $parts[2] : '';
          if ($stI = $m->prepare("REPLACE INTO panel_item_desc (vnum, name, description) VALUES (?,?,?)")) {
            $stI->bind_param('iss', $vnum, $name, $desc);
            $stI->execute();
            $stI->close();
          }
          $found = true;
          break;
        }
        fclose($fh);
      }
    }

    if (!$found) {
      $ln = '';
      if ($st2 = $m->prepare("SELECT locale_name FROM item_proto WHERE vnum=? LIMIT 1")) {
        $st2->bind_param('i', $vnum);
        $st2->execute();
        $st2->bind_result($ln);
        if ($st2->fetch()) {
          $name = function_exists('mb_convert_encoding')
            ? @mb_convert_encoding((string)$ln, 'UTF-8', 'ISO-8859-9,UTF-8')
            : (string)$ln;
        }
        $st2->close();
      }
      $desc = '';
    }
    $m->close();
    $this->panelItemDescJson(true, 'ok', [
      'vnum' => $vnum,
      'name' => (string)$name,
      'description' => (string)$desc,
    ]);
  }

  public function AciklamaKaydet()
  {
    if (function_exists('IsAllowedViewModule') && !IsAllowedViewModule('esyaDuzenleyebilsin')) {
      $this->panelItemDescJson(false, 'Yetki yok'); return;
    }
    $vnum = (int)($this->request->getPost('vnum') ?? 0);
    $name = trim((string)($this->request->getPost('name') ?? ''));
    $desc = (string)($this->request->getPost('description') ?? '');
    $descStore = str_replace(["\r\n", "\r", "\n"], ['\\n', '\\n', '\\n'], $desc);
    if ($vnum <= 0) { $this->panelItemDescJson(false, 'vnum yok'); return; }
    if ($name === '') { $this->panelItemDescJson(false, 'Ad bos olamaz'); return; }
    $m = $this->panelItemDescDb();
    if (!$m) { $this->panelItemDescJson(false, 'DB baglanti hatasi'); return; }
    $st = $m->prepare("REPLACE INTO panel_item_desc (vnum, name, description) VALUES (?,?,?)");
    if (!$st) { $m->close(); $this->panelItemDescJson(false, 'prepare fail'); return; }
    $st->bind_param('iss', $vnum, $name, $descStore);
    $ok = $st->execute();
    $err = $st->error;
    $st->close();
    if ($ok) $this->panelItemDescExport($m);
    $m->close();
    if (!$ok) { $this->panelItemDescJson(false, 'Kaydedilemedi: '.$err); return; }
    if (function_exists('LogAdd')) LogAdd('Esya aciklama vnum='.$vnum, 'Esya/AciklamaKaydet', session('user_id'));
    $this->panelItemDescJson(true, 'Aciklama kaydedildi', ['vnum' => $vnum]);
  }

  public function AciklamaCek()
  {
    if (function_exists('IsAllowedViewModule') && !IsAllowedViewModule('esyaDuzenleyebilsin')) {
      $this->panelItemDescJson(false, 'Yetki yok'); return;
    }
    $m = $this->panelItemDescDb();
    if (!$m) { $this->panelItemDescJson(false, 'DB baglanti hatasi'); return; }
    $path = trim((string)($this->request->getPost('path') ?? ''));
    $tried = [];
    $candidates = [];
    if ($path !== '' && is_file($path)) $candidates[] = $path;
    $cache = $this->panelItemDescCachePath();
    if (is_file($cache)) $candidates[] = $cache;
    foreach ([
      'C:/locale/tr/itemdesc.txt',
      'C:/client/locale/tr/itemdesc.txt',
      'C:/Metin2/locale/tr/itemdesc.txt',
      WRITEPATH . 'uploads/itemdesc.txt',
    ] as $p) if (is_file($p)) $candidates[] = $p;

    $imported = 0; $used = '';
    foreach (array_unique($candidates) as $p) {
      $tried[] = $p;
      $imported = $this->panelItemDescImportFile($m, $p);
      if ($imported > 0) { $used = $p; break; }
    }
    if ($imported > 0) $this->panelItemDescExport($m);
    $with = 0;
    $r = @$m->query("SELECT COUNT(*) c FROM panel_item_desc WHERE description<>''");
    if ($r) $with = (int)$r->fetch_assoc()['c'];
    $m->close();
    if ($imported <= 0) {
      $this->panelItemDescJson(false, 'itemdesc.txt bulunamadi', ['tried' => $tried]); return;
    }
    if (function_exists('LogAdd')) LogAdd('Esya aciklama import n='.$imported, 'Esya/AciklamaCek', session('user_id'));
    $this->panelItemDescJson(true, "Oyundan cekildi: $imported satir. Aciklamali: $with", [
      'imported' => $imported, 'with_description' => $with, 'source' => $used,
    ]);
  }
  /* /PANEL_ESYA_ACIKLAMA */

}
