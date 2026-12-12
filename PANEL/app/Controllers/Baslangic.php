<?php
namespace App\Controllers;

use App\Controllers\BaseController;

class Baslangic extends BaseController
{
  public $viewFolder = "";
  public $baslangicModel = "";

  public function __construct()
  {
    $this->viewFolder = "Baslangic";
    $this->baslangicModel = model('Baslangic_model');
    if (!session('user_id')) {
      header('Location: '.base_url('GirisYap'));
      exit;
    }
  }

  public function Index()
  {
    if (!IsAllowedViewModule('baslangicGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = \Config\Database::connect('metin2');
    $this->baslangicModel->EnsureTables($db);
    $jobs = $this->baslangicModel->JobMeta();
    $jobData = [];
    foreach ($jobs as $jid => $meta) {
      $items = $this->baslangicModel->GetByJob($jid, $db);
      $items = $this->baslangicModel->EnrichItems($items, $db);
      $jobData[$jid] = [
        'meta' => $meta,
        'settings' => ((int)$jid === 0)
          ? (object)['job'=>0,'start_level'=>0,'start_yang'=>0,'start_gold'=>0,'horse_level'=>0,'skill_group'=>0]
          : $this->baslangicModel->GetJobSettings($jid, $db),
        'items' => $items,
        'skills' => $this->baslangicModel->GetSkills($jid, $db),
      ];
      if ((int)$jid > 0) {
        $jobData[$jid]['passives'] = $this->baslangicModel->GetPassives($jid, $db);
      }
    }
    $viewData['viewFolder'] = $this->viewFolder;
    $viewData['jobs'] = $jobs;
    $viewData['jobData'] = $jobData;
    $viewData['applyTypes'] = $this->baslangicModel->ApplyTypes();
    $viewData['skillCatalog'] = $this->baslangicModel->SkillCatalog($db);
    $viewData['publishedAt'] = $this->baslangicModel->PublishedAt($db);
    $viewData['pending'] = $this->baslangicModel->HasPendingChanges($db);
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view("{$this->viewFolder}/Index", $viewData);
  }

  public function ItemAra()
  {
    if (!IsAllowedViewModule('baslangicGorebilsin') && !IsAllowedViewModule('baslangicEkleyebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    $db = \Config\Database::connect('metin2');
    $request = \Config\Services::request();
    $q = (string)$request->getGet('q');
    if ($q === '') $q = (string)$request->getPost('q');
    if ($q === '') $q = (string)$request->getGet('term');
    $stoneOnly = ((string)$request->getGet('stone') === '1')
      || ((string)$request->getPost('stone') === '1');
    $rows = $this->baslangicModel->SearchItemProto($q, $db, 60, $stoneOnly);
    $out = [];
    foreach ($rows as $r) {
      $name = isset($r->locale_name) ? @mb_convert_encoding($r->locale_name, 'UTF-8', 'ISO-8859-9') : '';
      $vnum = (int)$r->vnum;
      $out[] = [
        'id' => $vnum,
        'can_equip' => $this->baslangicModel::IsEquipType($r->type ?? 0, $r->subtype ?? 0),
        'text' => $vnum.($name !== '' ? ' - '.$name : ''),
        'vnum' => $vnum,
        'name' => $name,
        'icon' => $this->baslangicModel->ItemIconUrl($vnum),
      ];
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['results' => $out], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function JobAyarKaydet()
  {
    if (!IsAllowedViewModule('baslangicDuzenleyebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $request = \Config\Services::request();
    $job = (int)$request->getPost('job');
    if ($job < 1 || $job > 5) {
      responseResult('error', 'Genel kartta sadece item ve skill duzenlenir');
    }
    $m = $this->baslangicModel;
    $data = [
      'start_level' => max(1, min($m::MAX_LEVEL, (int)$request->getPost('start_level'))),
      'start_yang'  => max(0, min($m::MAX_YANG, (int)$request->getPost('start_yang'))),
      'start_gold'  => max(0, min($m::MAX_EP, (int)$request->getPost('start_gold'))), // EP -> account.cash
      'horse_level' => max(0, min($m::MAX_HORSE, (int)$request->getPost('horse_level'))),
      'skill_group' => max(0, min($job === 5 ? 1 : 2, (int)$request->getPost('skill_group'))),
    ];
    $db = \Config\Database::connect('metin2');
    $m->EnsureTables($db);

    // Gonderilmeyen alan mevcut degerinde kalir
    $postedGrade = $request->getPost('skill_grade');
    if ($postedGrade !== null) {
      if (!isset($m::SKILL_GRADES[(int)$postedGrade])) {
        responseResult('error', 'Geçersiz beceri başlangıcı');
      }
      $data['skill_grade'] = (int)$postedGrade;
    }
    $passives = $m->GetPassives($job, $db);
    foreach ($m::PASSIVES as $key => $p) {
      $v = $request->getPost('passive_'.$key);
      if ($v === null) continue;
      if (!isset($p['levels'][(int)$v])) {
        responseResult('error', 'Geçersiz değer: '.$p['name']);
      }
      $passives[$key] = (int)$v;
    }

    $db->transStart();
    $m->SaveJobSettings($job, $data, $db);
    $m->SavePassives($job, $passives, $db);
    $db->transComplete();
    if ($db->transStatus() === false) {
      responseResult('error', 'Ayarlar kaydedilemedi');
    }

    $catalog = $m->SkillCatalog($db);
    $skills = [];
    foreach ($m->GetSkills($job, $db) as $s) {
      $skills[] = [
        'id' => (int)$s->id,
        'skill_vnum' => (int)$s->skill_vnum,
        'skill_level' => (int)$s->skill_level,
        'name' => $catalog[(int)$s->skill_vnum]['name'] ?? '?',
      ];
    }
    LogAdd('Baslangic job='.$job.' ayar', 'Baslangic/Index', session('user_id'));
    responseResult('success', 'Ayarlar kaydedildi. Oyuna yansıması için "Sunucuya Gönder"e bas.', array_merge(['job' => $job], $data, [
      'passives' => $m->GetPassives($job, $db),
      'skills' => $skills,
    ]));
  }

  public function Ekle()
  {
    if (!IsAllowedViewModule('baslangicEkleyebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $request = \Config\Services::request();
    $job = (int)$request->getPost('job');
    $vnum = (int)$request->getPost('vnum');
    $count = max(1, min(200, (int)$request->getPost('count')));
    // job=0 = tum siniflar; 1-5 = tek meslek
    if ($job < 0 || $job > 5 || $vnum <= 0) {
      responseResult('error', 'Gecersiz item veya meslek');
    }

    $db = \Config\Database::connect('metin2');
    $this->baslangicModel->EnsureTables($db);
    $ip = $this->baslangicModel->ItemProtoKontrol($vnum, $db);
    if (!$ip) {
      responseResult('error', 'Bu vnum item_proto içinde yok: '.$vnum);
    }

    $canEquip = $this->baslangicModel->CanAutoEquip($vnum, $db);
    if ((int)$request->getPost('auto_equip') && !$canEquip) {
      responseResult('error', $this->baslangicModel::EQUIP_UYARI);
    }

    $row = [
      'job' => $job,
      'vnum' => $vnum,
      'count' => $count,
      'auto_equip' => (int)$request->getPost('auto_equip') ? 1 : 0, // quest: item.equip()
      'status' => 1,
      'note' => '',
      'socket0' => max(0, (int)$request->getPost('socket0')),
      'socket1' => max(0, (int)$request->getPost('socket1')),
      'socket2' => max(0, (int)$request->getPost('socket2')),
    ];
    for ($i = 0; $i <= 6; $i++) {
      $row['attrtype'.$i] = max(0, min(255, (int)$request->getPost('attrtype'.$i)));
      $row['attrvalue'.$i] = max(-32768, min(32767, (int)$request->getPost('attrvalue'.$i)));
    }

    // 1/2 = bos soket; daha buyuk deger yalnizca oyunda tas olan (type 10) bir esya olabilir
    for ($s = 0; $s <= 2; $s++) {
      $sv = $row['socket'.$s];
      if ($sv > 2) {
        $sp = $this->baslangicModel->ItemProtoKontrol($sv, $db);
        if (!$sp || (int)$sp->type !== 10) {
          responseResult('error', 'Bu vnum oyunda taş değil: '.$sv);
        }
      }
    }

    $this->baslangicModel->AddItem($row, $db);
    $insertId = (int)$db->insertID();
    LogAdd('Baslangic item job='.$job.' vnum='.$vnum.' efsun/tas', 'Baslangic/Index', session('user_id'));

    $name = '';
    if (isset($ip->locale_name) && $ip->locale_name !== '') {
      $name = @mb_convert_encoding($ip->locale_name, 'UTF-8', 'ISO-8859-9');
    }
    $itemOut = array_merge($row, [
      'id' => $insertId,
      'can_equip' => $canEquip,
      'name' => $name,
      'icon' => $this->baslangicModel->ItemIconUrl($vnum),
    ]);
    for ($s = 0; $s <= 2; $s++) {
      $sv = (int)$row['socket'.$s];
      $sn = '';
      if ($sv > 0) {
        $sp = $this->baslangicModel->ItemProtoKontrol($sv, $db);
        if ($sp && isset($sp->locale_name) && $sp->locale_name !== '') {
          $sn = @mb_convert_encoding($sp->locale_name, 'UTF-8', 'ISO-8859-9');
        }
      }
      $itemOut['socket'.$s.'_name'] = $sn;
    }
    responseResult('success', 'Item eklendi. Oyuna yansıması için "Sunucuya Gönder"e bas.', ['item' => $itemOut]);
  }

  public function Sil()
  {
    if (!IsAllowedViewModule('baslangicSilebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $request = \Config\Services::request();
    $id = (int)$request->getPost('id');
    $db = \Config\Database::connect('metin2');
    $this->baslangicModel->DeleteItem($id, $db);
    LogAdd('Baslangic item silindi id='.$id, 'Baslangic/Index', session('user_id'));
    responseResult('success', 'Item silindi', ['id' => $id]);
  }

  public function KusanDegistir()
  {
    if (!IsAllowedViewModule('baslangicDuzenleyebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $request = \Config\Services::request();
    $id = (int)$request->getPost('id');
    $auto = (int)$request->getPost('auto_equip') ? 1 : 0;
    $db = \Config\Database::connect('metin2');
    $this->baslangicModel->EnsureTables($db);
    $item = $this->baslangicModel->GetItem($id, $db);
    if (!$item) {
      responseResult('error', 'Kayıt bulunamadı');
    }
    if ($auto && !$this->baslangicModel->CanAutoEquip($item->vnum, $db)) {
      responseResult('error', $this->baslangicModel::EQUIP_UYARI);
    }
    $this->baslangicModel->UpdateItem(['auto_equip' => $auto], $id, $db);
    LogAdd('Baslangic otomatik kusan id='.$id.' => '.$auto, 'Baslangic/Index', session('user_id'));
    responseResult('success', 'Kaydedildi', ['id' => $id, 'auto_equip' => $auto]);
  }

  public function SkillKaydet()
  {
    if (!IsAllowedViewModule('baslangicEkleyebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $request = \Config\Services::request();
    $job = (int)$request->getPost('job');
    $vnum = (int)$request->getPost('skill_vnum');
    $level = max(1, min(40, (int)$request->getPost('skill_level')));
    $db = \Config\Database::connect('metin2');
    $catalog = $this->baslangicModel->SkillCatalog($db);
    if ($job < 0 || $job > 5 || !isset($catalog[$vnum])
      || ($catalog[$vnum]['job'] !== 0 && $catalog[$vnum]['job'] !== $job)) {
      responseResult('error', 'Gecersiz skill veya meslek');
    }
    $id = $this->baslangicModel->SaveSkill($job, $vnum, $level, $db);
    LogAdd('Baslangic skill job='.$job.' vnum='.$vnum.' lv='.$level, 'Baslangic/Index', session('user_id'));
    responseResult('success', 'Beceri kaydedildi. Oyuna yansıması için "Sunucuya Gönder"e bas.', [
      'skill' => ['id' => $id, 'job' => $job, 'skill_vnum' => $vnum, 'skill_level' => $level, 'name' => $catalog[$vnum]['name']],
    ]);
  }

  public function SkillSil()
  {
    if (!IsAllowedViewModule('baslangicSilebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $id = (int)\Config\Services::request()->getPost('id');
    $db = \Config\Database::connect('metin2');
    $this->baslangicModel->DeleteSkill($id, $db);
    LogAdd('Baslangic skill silindi id='.$id, 'Baslangic/Index', session('user_id'));
    responseResult('success', 'Beceri silindi', ['id' => $id]);
  }

  /**
   * Taslagi oyunun okudugu panel_start_live_* tablolarina yayinlar.
   * give_basic_weapon quest'i bu tablolari her yeni karakterin ilk girisinde
   * okur; bu yuzden reboot veya /reload q gerekmez.
   */
  public function SunucuyaGonder()
  {
    if (!IsAllowedViewModule('baslangicDuzenleyebilsin')) {
      responseResult('error', 'Yetkisiz');
    }
    $db = \Config\Database::connect('metin2');
    $this->baslangicModel->EnsureTables($db);
    $errors = $this->baslangicModel->ValidateDraft($db);
    if ($errors) {
      responseResult('error', implode(' | ', $errors));
    }
    if (!$this->baslangicModel->Publish($db)) {
      responseResult('error', 'Yayınlanamadı; sunucudaki eski ayarlar geçerli.');
    }
    LogAdd('Baslangic sunucuya gonderildi', 'Baslangic/SunucuyaGonder', session('user_id'));
    responseResult('success', 'Sunucuya gönderildi. Bundan sonra açılan karakterler yeni ayarları alır (reboot gerekmez).');
  }

  public function SunucuyaIsle()
  {
    return $this->SunucuyaGonder();
  }
}
