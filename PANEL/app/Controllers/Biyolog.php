<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\OyunKomut;

/**
 * Biyolog Yönetim Merkezi
 * Ortak Kaynak: player.biolog_info + player.biolog_settings (Sunucu CBiologManager ile %100 birebir)
 * Canlı Yenileme: @BIYOLOG_RELOAD / @BIYOLOG_PLAYER açık tüm game core'lara anlık gönderilir.
 */
class Biyolog extends BaseController
{
  public $viewFolder   = "Biyolog";
  public $biyologModel = null;

  public function __construct()
  {
    $this->viewFolder   = "Biyolog";
    $this->biyologModel = model('Biyolog_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  protected function db()
  {
    return \Config\Database::connect('metin2');
  }

  protected function js($data, int $code = 200)
  {
    return $this->response->setStatusCode($code)->setJSON($data);
  }

  protected function formatMission($m, array $itemMap): array
  {
    $iv = (int)$m->item_vnum;
    $sv = (int)$m->soul_vnum;
    $rv = (int)$m->reward_item_vnum;

    $bonuses = [];
    $pairs = [
      [(int)$m->aff_type,  (int)$m->aff_value],
      [(int)$m->aff_type2, (int)$m->aff_value2],
      [(int)$m->aff_type3, (int)$m->aff_value3],
      [(int)$m->aff_type4, (int)$m->aff_value4],
      [(int)$m->aff_type5, (int)$m->aff_value5],
    ];
    foreach ($pairs as $idx => $pair) {
      if ($pair[0] > 0 && $pair[1] !== 0) {
        $bonuses[] = [
          'slot'  => $idx + 1,
          'type'  => $pair[0],
          'value' => $pair[1],
          'label' => $this->biyologModel->ApplyLabel($pair[0], $pair[1]),
        ];
      }
    }

    return [
      'id'               => (int)$m->id,
      'mission_order'    => (int)$m->mission_order,
      'title'            => $this->biyologModel->ToUtf8($m->title),
      'level'            => (int)$m->level,
      'item_vnum'        => $iv,
      'item_name'        => $iv > 0 ? ($itemMap[$iv]['name'] ?? '') : '',
      'item_icon'        => $iv > 0 ? ($itemMap[$iv]['icon'] ?? '') : '',
      'req_count'        => (int)$m->req_count,
      'cool_time'        => (int)$m->cool_time,
      'chance'           => (int)$m->chance,
      'soul_vnum'        => $sv,
      'soul_name'        => $sv > 0 ? ($itemMap[$sv]['name'] ?? '') : '',
      'soul_icon'        => $sv > 0 ? ($itemMap[$sv]['icon'] ?? '') : '',
      'soul_drop_chance' => (int)$m->soul_drop_chance,
      'reward_item_vnum' => $rv,
      'reward_item_name' => $rv > 0 ? ($itemMap[$rv]['name'] ?? '') : '',
      'reward_item_icon' => $rv > 0 ? ($itemMap[$rv]['icon'] ?? '') : '',
      'is_selectable'    => (int)$m->is_selectable === 1,
      'aff_type'         => (int)$m->aff_type,
      'aff_value'        => (int)$m->aff_value,
      'aff_type2'        => (int)$m->aff_type2,
      'aff_value2'       => (int)$m->aff_value2,
      'aff_type3'        => (int)$m->aff_type3,
      'aff_value3'       => (int)$m->aff_value3,
      'aff_type4'        => (int)$m->aff_type4,
      'aff_value4'       => (int)$m->aff_value4,
      'aff_type5'        => (int)$m->aff_type5,
      'aff_value5'       => (int)$m->aff_value5,
      'bonuses'          => $bonuses,
      'active'           => (int)$m->active === 1,
    ];
  }

  public function Index()
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }

    $db = $this->db();
    $this->biyologModel->EnsureTables($db);

    $viewData['viewFolder'] = $this->viewFolder;
    $viewData['applyTypes'] = $this->biyologModel->ApplyTypes();
    $viewData['stats']      = $this->biyologModel->CountBiologStats($db);
    $viewData['can'] = [
      'ekle'    => IsAllowedViewModule('biyologEkleyebilsin'),
      'duzenle' => IsAllowedViewModule('biyologDuzenleyebilsin'),
      'sil'     => IsAllowedViewModule('biyologSilebilsin'),
      'gonder'  => (IsAllowedViewModule('biyologEkleyebilsin') || IsAllowedViewModule('biyologDuzenleyebilsin')),
    ];
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view("{$this->viewFolder}/Index", $viewData);
  }

  /** JSON: Tum biyolog gorevleri + istatistikler */
  public function Liste()
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Yetkiniz yok'], 403);
    }
    try {
      $db = $this->db();
      $rows = $this->biyologModel->ListMissions($db);
      $vnums = [];
      foreach ($rows as $r) {
        if ((int)$r->item_vnum > 0) $vnums[] = (int)$r->item_vnum;
        if ((int)$r->soul_vnum > 0) $vnums[] = (int)$r->soul_vnum;
        if ((int)$r->reward_item_vnum > 0) $vnums[] = (int)$r->reward_item_vnum;
      }
      $itemMap = $this->biyologModel->ItemInfoMap($vnums, $db);
      $items = [];
      foreach ($rows as $r) {
        $items[] = $this->formatMission($r, $itemMap);
      }
      return $this->js([
        'ok'         => true,
        'missions'   => $items,
        'stats'      => $this->biyologModel->CountBiologStats($db),
        'next_order' => $this->biyologModel->NextOrder($db),
        'csrf_name'  => csrf_token(),
        'csrf_hash'  => csrf_hash(),
      ]);
    } catch (\Throwable $e) {
      return $this->js(['ok' => false, 'error' => $e->getMessage()], 500);
    }
  }

  /** JSON: Tek gorev detayi */
  public function Detay($id = 0)
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Yetkiniz yok'], 403);
    }
    $db = $this->db();
    $m = $this->biyologModel->GetMission((int)$id, $db);
    if (!$m) {
      return $this->js(['ok' => false, 'error' => 'Görev bulunamadı'], 404);
    }
    $itemMap = $this->biyologModel->ItemInfoMap([(int)$m->item_vnum, (int)$m->soul_vnum, (int)$m->reward_item_vnum], $db);
    return $this->js([
      'ok'        => true,
      'mission'   => $this->formatMission($m, $itemMap),
      'csrf_name' => csrf_token(),
      'csrf_hash' => csrf_hash(),
    ]);
  }

  /** POST: Gorev ekle veya duzenle */
  public function Kaydet()
  {
    $req = $this->request;
    $id = (int)$req->getPost('id');

    if ($id > 0) {
      if (!IsAllowedViewModule('biyologDuzenleyebilsin')) {
        return $this->js(['ok' => false, 'error' => 'Düzenleme yetkiniz yok'], 403);
      }
    } else {
      if (!IsAllowedViewModule('biyologEkleyebilsin')) {
        return $this->js(['ok' => false, 'error' => 'Ekleme yetkiniz yok'], 403);
      }
    }

    $db = $this->db();
    $this->biyologModel->EnsureTables($db);

    $title = trim((string)$req->getPost('title'));
    $missionOrder = (int)$req->getPost('mission_order');
    $level = (int)$req->getPost('level');
    $itemVnum = (int)$req->getPost('item_vnum');
    $reqCount = (int)$req->getPost('req_count');
    $coolMode = (string)$req->getPost('cool_mode'); // none | sec | min
    $coolRaw  = (int)$req->getPost('cool_val');
    $coolTime = (int)$req->getPost('cool_time');

    if ($coolMode === 'none') {
      $coolTime = 0;
    } elseif ($coolMode === 'min') {
      $coolTime = max(0, $coolRaw) * 60;
    } elseif ($coolMode === 'sec') {
      $coolTime = max(0, $coolRaw);
    } else {
      $coolTime = max(0, $coolTime);
    }

    $chance = max(0, min(100, (int)$req->getPost('chance')));
    $soulVnum = max(0, (int)$req->getPost('soul_vnum'));
    $soulDrop = $soulVnum > 0 ? max(0, min(100, (int)$req->getPost('soul_drop_chance'))) : 0;
    $rewardVnum = max(0, (int)$req->getPost('reward_item_vnum'));
    $isSelectable = ((int)$req->getPost('is_selectable') === 1) ? 1 : 0;
    $active = ((int)$req->getPost('active') === 0) ? 0 : 1;

    if ($title === '') {
      return $this->js(['ok' => false, 'error' => 'Görev adı boş olamaz', 'csrf_hash' => csrf_hash()]);
    }
    if ($missionOrder <= 0) {
      return $this->js(['ok' => false, 'error' => 'Görev sırası 1 veya büyük olmalıdır', 'csrf_hash' => csrf_hash()]);
    }
    if ($level < 1 || $level > 250) {
      return $this->js(['ok' => false, 'error' => 'Görev seviyesi 1–250 arasında olmalıdır', 'csrf_hash' => csrf_hash()]);
    }
    if ($itemVnum <= 0) {
      return $this->js(['ok' => false, 'error' => 'İstenen nesne seçilmelidir', 'csrf_hash' => csrf_hash()]);
    }
    if (!$this->biyologModel->ItemProtoKontrol($itemVnum, $db)) {
      return $this->js(['ok' => false, 'error' => 'İstenen nesne (VNUM: ' . $itemVnum . ') item_proto tablosunda bulunamadı', 'csrf_hash' => csrf_hash()]);
    }
    if ($soulVnum > 0 && !$this->biyologModel->ItemProtoKontrol($soulVnum, $db)) {
      return $this->js(['ok' => false, 'error' => 'Ruh taşı (VNUM: ' . $soulVnum . ') item_proto tablosunda bulunamadı', 'csrf_hash' => csrf_hash()]);
    }
    if ($rewardVnum > 0 && !$this->biyologModel->ItemProtoKontrol($rewardVnum, $db)) {
      return $this->js(['ok' => false, 'error' => 'Hediye eşya (VNUM: ' . $rewardVnum . ') item_proto tablosunda bulunamadı', 'csrf_hash' => csrf_hash()]);
    }
    if ($reqCount < 1 || $reqCount > 10000) {
      return $this->js(['ok' => false, 'error' => 'İstenen adet 1–10000 arasında olmalıdır', 'csrf_hash' => csrf_hash()]);
    }

    // Sira cakismasi kontrolu
    $dup = $this->biyologModel->GetMissionByOrder($missionOrder, $db);
    if ($dup && (int)$dup->id !== $id) {
      return $this->js(['ok' => false, 'error' => 'Bu görev sırası (' . $missionOrder . ') başka bir görev tarafından kullanılıyor', 'csrf_hash' => csrf_hash()]);
    }

    $data = [
      'mission_order'    => $missionOrder,
      'title'            => $this->biyologModel->ToLatin5($title),
      'level'            => $level,
      'item_vnum'        => $itemVnum,
      'req_count'        => $reqCount,
      'cool_time'        => $coolTime,
      'chance'           => $chance,
      'soul_vnum'        => $soulVnum,
      'soul_drop_chance' => $soulDrop,
      'reward_item_vnum' => $rewardVnum,
      'is_selectable'    => $isSelectable,
      'aff_type'         => (int)$req->getPost('aff_type'),
      'aff_value'        => (int)$req->getPost('aff_value'),
      'aff_type2'        => (int)$req->getPost('aff_type2'),
      'aff_value2'       => (int)$req->getPost('aff_value2'),
      'aff_type3'        => (int)$req->getPost('aff_type3'),
      'aff_value3'       => (int)$req->getPost('aff_value3'),
      'aff_type4'        => (int)$req->getPost('aff_type4'),
      'aff_value4'       => (int)$req->getPost('aff_value4'),
      'aff_type5'        => (int)$req->getPost('aff_type5'),
      'aff_value5'       => (int)$req->getPost('aff_value5'),
      'active'           => $active,
    ];

    try {
      if ($id > 0) {
        $this->biyologModel->UpdateMission($id, $data, $db);
        LogAdd("Biyolog görevi düzenlendi: #{$missionOrder} {$title} (Lv.{$level})", 'Biyolog/Index', session('user_id'));
        $msg = 'Biyolog görevi güncellendi. Değişiklikleri oyuna anlık yansıtmak için "Sunucuya Gönder" butonuna tıklayın.';
      } else {
        $id = $this->biyologModel->CreateMission($data, $db);
        LogAdd("Biyolog görevi eklendi: #{$missionOrder} {$title} (Lv.{$level})", 'Biyolog/Index', session('user_id'));
        $msg = 'Yeni biyolog görevi eklendi. Oyuna anlık yansıtmak için "Sunucuya Gönder" butonuna tıklayın.';
      }
      return $this->js([
        'ok'        => true,
        'id'        => $id,
        'message'   => $msg,
        'csrf_name' => csrf_token(),
        'csrf_hash' => csrf_hash(),
      ]);
    } catch (\Throwable $e) {
      return $this->js(['ok' => false, 'error' => $e->getMessage(), 'csrf_hash' => csrf_hash()], 500);
    }
  }

  /** POST: Gorev sil */
  public function Sil()
  {
    if (!IsAllowedViewModule('biyologSilebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Silme yetkiniz yok'], 403);
    }
    $id = (int)$this->request->getPost('id');
    $db = $this->db();
    $m = $this->biyologModel->GetMission($id, $db);
    if (!$m) {
      return $this->js(['ok' => false, 'error' => 'Görev bulunamadı', 'csrf_hash' => csrf_hash()]);
    }
    $this->biyologModel->DeleteMission($id, $db);
    $title = $this->biyologModel->ToUtf8($m->title);
    LogAdd("Biyolog görevi silindi: #{$m->mission_order} {$title}", 'Biyolog/Index', session('user_id'));
    return $this->js([
      'ok'        => true,
      'message'   => 'Biyolog görevi silindi.',
      'csrf_name' => csrf_token(),
      'csrf_hash' => csrf_hash(),
    ]);
  }

  /** GET: Ozut & Sure Sifirlama ayarlari */
  public function AyarGetir()
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Yetkiniz yok'], 403);
    }
    $db = $this->db();
    $s = $this->biyologModel->GetSettings($db);
    $vnums = [
      (int)($s->chance_item_vnum ?? 39023),
      (int)($s->chance_item_alt_vnum ?? 71035),
      (int)($s->time_reset_item_vnum ?? 96053),
      (int)($s->full_elixir_item_vnum ?? 96054),
    ];
    $itemMap = $this->biyologModel->ItemInfoMap($vnums, $db);

    return $this->js([
      'ok' => true,
      'settings' => [
        'enabled'                 => (int)($s->enabled ?? 1) === 1,
        'chance_item_vnum'        => (int)($s->chance_item_vnum ?? 39023),
        'chance_item_alt_vnum'    => (int)($s->chance_item_alt_vnum ?? 71035),
        'chance_bonus_pct'        => (int)($s->chance_bonus_pct ?? 100),
        'time_reset_item_vnum'    => (int)($s->time_reset_item_vnum ?? 96053),
        'full_elixir_item_vnum'   => (int)($s->full_elixir_item_vnum ?? 96054),
        'allow_instant_reset'     => (int)($s->allow_instant_reset ?? 1) === 1,
        'vip_cooldown_reduce_sec' => (int)($s->vip_cooldown_reduce_sec ?? 900),
        'shop_npc'                => (int)($s->shop_npc ?? 20084),
      ],
      'items'     => $itemMap,
      'csrf_name' => csrf_token(),
      'csrf_hash' => csrf_hash(),
    ]);
  }

  /** POST: Ozut & Sure Sifirlama ayarlarini kaydet */
  public function AyarKaydet()
  {
    if (!IsAllowedViewModule('biyologDuzenleyebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Düzenleme yetkiniz yok'], 403);
    }
    $req = $this->request;
    $db = $this->db();

    $data = [
      'enabled'                 => ((int)$req->getPost('enabled') === 1) ? 1 : 0,
      'chance_item_vnum'        => max(0, (int)$req->getPost('chance_item_vnum')),
      'chance_item_alt_vnum'    => max(0, (int)$req->getPost('chance_item_alt_vnum')),
      'chance_bonus_pct'        => max(0, min(100, (int)$req->getPost('chance_bonus_pct'))),
      'time_reset_item_vnum'    => max(0, (int)$req->getPost('time_reset_item_vnum')),
      'full_elixir_item_vnum'   => max(0, (int)$req->getPost('full_elixir_item_vnum')),
      'allow_instant_reset'     => ((int)$req->getPost('allow_instant_reset') === 1) ? 1 : 0,
      'vip_cooldown_reduce_sec' => max(0, (int)$req->getPost('vip_cooldown_reduce_sec')),
      'shop_npc'                => max(0, (int)$req->getPost('shop_npc') ?: 20084),
    ];

    $this->biyologModel->SaveSettings($data, $db);
    LogAdd('Biyolog özüt ve süre sıfırlama ayarları güncellendi', 'Biyolog/Index', session('user_id'));

    return $this->js([
      'ok'        => true,
      'message'   => 'Özüt ve süre sıfırlama ayarları kaydedildi. Oyuna yansıtmak için "Sunucuya Gönder" butonunu kullanın.',
      'csrf_name' => csrf_token(),
      'csrf_hash' => csrf_hash(),
    ]);
  }

  /** GET: Ikonlu esya arama */
  public function EsyaAra()
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return $this->js(['ok' => false, 'items' => []], 403);
    }
    $q = (string)$this->request->getGet('q');
    $db = $this->db();
    return $this->js([
      'ok'    => true,
      'items' => $this->biyologModel->SearchItems($q, 30, $db),
    ]);
  }

  /** GET: Tek esya ikon/isim */
  public function ItemIcon($vnum = 0)
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return $this->js(['ok' => false], 403);
    }
    $vnum = (int)$vnum;
    $proto = $vnum > 0 ? $this->biyologModel->ItemProtoKontrol($vnum) : null;
    return $this->js([
      'ok'   => true,
      'vnum' => $vnum,
      'name' => $proto ? $this->biyologModel->ToUtf8($proto->locale_name) : '',
      'icon' => $this->biyologModel->ItemIconUrl($vnum),
    ]);
  }

  /** GET: Oyuncu Biyolog Takibi listesi */
  public function Oyuncular()
  {
    if (!IsAllowedViewModule('biyologGorebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Yetkiniz yok'], 403);
    }
    try {
      $db = $this->db();
      $q = trim((string)$this->request->getGet('q'));
      $filter = trim((string)($this->request->getGet('filter') ?: 'all'));
      $page = (int)($this->request->getGet('page') ?: 1);
      $perPage = (int)($this->request->getGet('per_page') ?: 25);

      $missions = [];
      foreach ($this->biyologModel->ListMissions($db) as $m) {
        $missions[(int)$m->mission_order] = [
          'order'         => (int)$m->mission_order,
          'title'         => $this->biyologModel->ToUtf8($m->title),
          'level'         => (int)$m->level,
          'req_count'     => (int)$m->req_count,
          'item_vnum'     => (int)$m->item_vnum,
          'item_icon'     => $this->biyologModel->ItemIconUrl((int)$m->item_vnum),
          'soul_vnum'     => (int)$m->soul_vnum,
          'is_selectable' => (int)$m->is_selectable === 1,
        ];
      }

      $res = $this->biyologModel->ListPlayers($db, $q, $filter, $page, $perPage);
      $now = time();
      $jobs = [
        0 => 'Savaşçı (E)', 1 => 'Ninja (K)', 2 => 'Sura (E)', 3 => 'Şaman (K)',
        4 => 'Savaşçı (K)', 5 => 'Ninja (E)', 6 => 'Sura (K)', 7 => 'Şaman (E)',
        8 => 'Lycan',
      ];

      $list = [];
      foreach ($res['rows'] as $r) {
        $durum = (int)$r->bio_durum;
        $verilen = (int)$r->bio_verilen;
        $kalanTs = (int)$r->bio_kalan;
        $ruhtasi = (int)$r->bio_ruhtasi;
        $odulvakti = (int)$r->bio_odulvakti;
        $remSec = max(0, $kalanTs - $now);

        $statusCode = 'not_started';
        $statusText = 'Başlamadı';
        $missionTitle = '—';
        $missionLevel = 0;
        $reqCount = 0;
        $missionIcon = '';
        $isSelectable = false;

        if ($durum === 112) {
          $statusCode = 'done';
          $statusText = 'Tüm Görevler Bitti';
          $missionTitle = 'Tamamlandı';
        } elseif ($durum >= 10000 || $this->biyologModel->LegacyWaitToNextOrder($durum) > 0) {
          $nextOrd = $durum >= 10000 ? ($durum - 10000) : $this->biyologModel->LegacyWaitToNextOrder($durum);
          $statusCode = 'waiting';
          if (isset($missions[$nextOrd])) {
            $missionTitle = 'Lv.' . $missions[$nextOrd]['level'] . ' ' . $missions[$nextOrd]['title'];
            $missionLevel = $missions[$nextOrd]['level'];
            $missionIcon  = $missions[$nextOrd]['item_icon'];
            $statusText   = 'Seviye Bekliyor (Lv.' . $missionLevel . ')';
          } else {
            $statusText = 'Sonraki Görev Bekliyor';
          }
        } elseif ($durum > 0 && isset($missions[$durum])) {
          $m = $missions[$durum];
          $statusCode   = 'active';
          $missionTitle = 'Lv.' . $m['level'] . ' ' . $m['title'];
          $missionLevel = $m['level'];
          $reqCount     = $m['req_count'];
          $missionIcon  = $m['item_icon'];
          $isSelectable = $m['is_selectable'];
          if ($odulvakti === 1) {
            $statusText = 'Ödül Seçiminde';
          } elseif ($ruhtasi === 1) {
            $statusText = 'Ruh Taşı Aşamasında';
          } else {
            $statusText = 'Devam Ediyor';
          }
        }

        $list[] = [
          'id'            => (int)$r->id,
          'account_id'    => (int)$r->account_id,
          'name'          => $this->biyologModel->ToUtf8($r->name),
          'level'         => (int)$r->level,
          'job'           => $jobs[(int)$r->job] ?? ('Sınıf #' . (int)$r->job),
          'last_play'     => (string)$r->last_play,
          'durum'         => $durum,
          'verilen'       => $verilen,
          'req_count'     => $reqCount,
          'rem_sec'       => $remSec,
          'ruhtasi'       => $ruhtasi === 1,
          'odulvakti'     => $odulvakti === 1,
          'status_code'   => $statusCode,
          'status_text'   => $statusText,
          'mission_title' => $missionTitle,
          'mission_level' => $missionLevel,
          'mission_icon'  => $missionIcon,
          'is_selectable' => $isSelectable,
        ];
      }

      return $this->js([
        'ok'        => true,
        'players'   => $list,
        'total'     => $res['total'],
        'page'      => $res['page'],
        'per_page'  => $res['per_page'],
        'csrf_name' => csrf_token(),
        'csrf_hash' => csrf_hash(),
      ]);
    } catch (\Throwable $e) {
      return $this->js(['ok' => false, 'error' => $e->getMessage()], 500);
    }
  }

  /** POST: Oyuncu biyolog islemi (sure sifirla / gorev tamamla / tumunu tamamla / sifirla / goreve ata) */
  public function OyuncuIslem()
  {
    if (!IsAllowedViewModule('biyologDuzenleyebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Bu işlem için yetkiniz yok'], 403);
    }

    $req = $this->request;
    $pid = (int)$req->getPost('pid');
    $action = trim((string)$req->getPost('action'));
    $arg = (int)$req->getPost('arg');

    if ($pid <= 0 || !in_array($action, ['reset_time', 'complete', 'complete_all', 'reset_all', 'set_order'], true)) {
      return $this->js(['ok' => false, 'error' => 'Geçersiz parametre', 'csrf_hash' => csrf_hash()]);
    }

    $db = $this->db();
    $player = $db->table('player.player')->select('id, name')->where('id', $pid)->get()->getRow();
    if (!$player) {
      return $this->js(['ok' => false, 'error' => 'Oyuncu bulunamadı', 'csrf_hash' => csrf_hash()]);
    }
    $pName = $this->biyologModel->ToUtf8($player->name);

    // Once cevrimici sunucu core'unda anlik uygula
    $live = ['ok' => false, 'online' => false, 'msg' => ''];
    try {
      $komut = new OyunKomut();
      if ($komut->Enabled()) {
        $live = $komut->BiologPlayer($pid, $action, $arg);
      }
    } catch (\Throwable $e) {
      $live = ['ok' => false, 'online' => false, 'msg' => $e->getMessage()];
    }

    // Oyuncu cevrimdisiysa DB'yi dogrudan guncelle
    if (empty($live['online'])) {
      if ($action === 'reset_time') {
        $this->biyologModel->ResetPlayerTimeDb($db, $pid);
      } elseif ($action === 'reset_all') {
        $this->biyologModel->ResetPlayerAllDb($db, $pid);
      } elseif ($action === 'complete') {
        $r = $this->biyologModel->CompletePlayerMissionDb($db, $pid, $arg > 0 ? $arg : 1);
        if (!$r['ok']) {
          return $this->js(['ok' => false, 'error' => $r['msg'], 'csrf_hash' => csrf_hash()]);
        }
      } elseif ($action === 'complete_all') {
        $this->biyologModel->CompleteAllPlayerMissionsDb($db, $pid, $arg > 0 ? $arg : 1);
      } elseif ($action === 'set_order') {
        $m = $this->biyologModel->GetMissionByOrder($arg, $db);
        if (!$m) {
          return $this->js(['ok' => false, 'error' => 'Seçilen görev sırası bulunamadı', 'csrf_hash' => csrf_hash()]);
        }
        $this->biyologModel->SetPlayerOrderDb($db, $pid, $arg);
      }
    }

    $labels = [
      'reset_time'   => 'bekleme süresi sıfırlandı',
      'complete'     => 'mevcut biyolog görevi tamamlandı',
      'complete_all' => 'tüm biyolog görevleri tamamlandı',
      'reset_all'    => 'biyolog ilerlemesi ve kalıcı bonusları sıfırlandı',
      'set_order'    => '#' . $arg . ' numaralı göreve alındı',
    ];
    $actText = $labels[$action] ?? $action;
    $modeText = !empty($live['online']) ? ' (çevrimiçi — anlık uygulandı)' : ' (çevrimdışı — veritabanına işlendi)';

    LogAdd("Oyuncu Biyolog işlemi [{$pName} #{$pid}]: {$actText}{$modeText}", 'Biyolog/Index', session('user_id'));

    return $this->js([
      'ok'        => true,
      'online'    => !empty($live['online']),
      'message'   => "{$pName}: {$actText}{$modeText}.",
      'csrf_name' => csrf_token(),
      'csrf_hash' => csrf_hash(),
    ]);
  }

  /** POST: Rebootsuz anlik sunucu yenileme (@BIYOLOG_RELOAD -> tum core'lar) */
  public function SunucuyaGonder()
  {
    if (!IsAllowedViewModule('biyologDuzenleyebilsin') && !IsAllowedViewModule('biyologEkleyebilsin')) {
      return $this->js(['ok' => false, 'error' => 'Yetkiniz yok'], 403);
    }

    $komut = new OyunKomut();
    $res = $komut->BiologReload();

    if ($res['ok']) {
      LogAdd('Biyolog ayarları sunucuya gönderildi (' . count($res['done']) . ' core)', 'Biyolog/Index', session('user_id'));
    }

    return $this->js([
      'ok'        => $res['ok'],
      'message'   => $res['msg'],
      'done'      => $res['done'],
      'failed'    => $res['failed'],
      'replies'   => $res['replies'],
      'csrf_name' => csrf_token(),
      'csrf_hash' => csrf_hash(),
    ]);
  }
}
