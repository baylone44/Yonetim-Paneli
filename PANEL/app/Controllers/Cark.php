<?php
namespace App\Controllers;
use App\Controllers\BaseController;

class Cark extends BaseController
{
  public $viewFolder = "";
  public $carkModel = "";

  public function __construct()
  {
    $this->viewFolder = "Cark";
    $this->carkModel = model("Cark_model");
    if (!session("user_id")) {
      header("Location: ".base_url("GirisYap"));
      exit;
    }
  }

  private function isAdmin()
  {
    $v = session("is_admin");
    return $v === true || $v === 1 || $v === "1" || $v === "true";
  }

  private function json($ok, $msg, $extra = [])
  {
    return $this->response->setJSON(array_merge(["ok" => (bool) $ok, "msg" => $msg], $extra));
  }

  /** Secilen carkin odul listesi (yeni sayfa) */
  public function Liste()
  {
    if (!IsAllowedViewModule("carkGorebilsin") && !$this->isAdmin()) {
      return $this->json(false, "Yetki yok");
    }
    $db = \Config\Database::connect("metin2");
    $this->carkModel->EnsureSchema($db);
    $type = (int) $this->request->getPostGet("wheel_type");
    $rows = $this->carkModel->Ajax(0, 500, "player.fateroulette.id", "asc", $db, $type);
    $data = [];
    helper("npci");
    foreach ($rows as $r) {
      $data[] = [
        "icon" => npc_item_icon_url((int) $r->vnum),
        "id" => (int) $r->id,
        "vnum" => (int) $r->vnum,
        "name" => mb_convert_encoding(isset($r->locale_name) ? (string) $r->locale_name : "", "UTF-8", "ISO-8859-9"),
        "count" => (int) $r->count,
        "pct" => (int) $r->pct,
      ];
    }
    return $this->json(true, "ok", ["rows" => $data, "csrf" => csrf_hash()]);
  }

  public function Kaydet()
  {
    if (!$this->isAdmin() && !IsAllowedViewModule("carkEkleyebilsin")) {
      return $this->json(false, "Yetkiniz yok");
    }
    $vnum = (int) $this->request->getPost("vnum");
    $count = max(1, min(65535, (int) $this->request->getPost("count")));
    $pct = max(1, min(100, (int) $this->request->getPost("pct")));
    $type = (int) $this->request->getPost("type");
    if (!in_array($type, [0, 19, 29, 39, 49], true)) {
      return $this->json(false, "Geçersiz çark");
    }
    $db = \Config\Database::connect("metin2");
    if ($vnum < 1 || !$this->carkModel->ItemProtoKontrol($vnum, $db)) {
      return $this->json(false, "Bu eşya kodu sunucuda yok. Önce eşyayı listeden seçin.");
    }
    if ($this->carkModel->Ekle(["vnum" => $vnum, "count" => $count, "pct" => $pct, "type" => $type], $db)) {
      LogAdd("Cark ekle type=$type vnum=$vnum", "Cark/Index", session("user_id"));
      return $this->json(true, "Ödül eklendi. Oyuna en geç 3 saniyede yansır.");
    }
    return $this->json(false, "Kayıt eklenemedi");
  }

  public function Guncelle()
  {
    if (!$this->isAdmin() && !IsAllowedViewModule("carkDuzenleyebilsin")) {
      return $this->json(false, "Yetkiniz yok");
    }
    $id = (int) $this->request->getPost("id");
    $count = max(1, min(65535, (int) $this->request->getPost("count")));
    $pct = max(1, min(100, (int) $this->request->getPost("pct")));
    $db = \Config\Database::connect("metin2");
    if (!$this->carkModel->GetById($id, $db)) {
      return $this->json(false, "Kayıt bulunamadı");
    }
    if ($this->carkModel->Guncelle(["count" => $count, "pct" => $pct], $id, $db)) {
      LogAdd("Cark guncelle id=$id", "Cark/Index", session("user_id"));
      return $this->json(true, "Kaydedildi. Oyuna en geç 3 saniyede yansır.");
    }
    return $this->json(false, "Kaydedilemedi");
  }

  public function Kaldir()
  {
    if (!$this->isAdmin() && !IsAllowedViewModule("carkSilebilsin")) {
      return $this->json(false, "Yetkiniz yok");
    }
    $id = (int) $this->request->getPost("id");
    $db = \Config\Database::connect("metin2");
    if (!$this->carkModel->GetById($id, $db)) {
      return $this->json(false, "Kayıt bulunamadı");
    }
    if ($this->carkModel->Sil($id, $db)) {
      LogAdd("Cark sil id=$id", "Cark/Index", session("user_id"));
      return $this->json(true, "Ödül silindi.");
    }
    return $this->json(false, "Silinemedi");
  }

  public function Index()
  {
    if (!IsAllowedViewModule("carkGorebilsin") && !$this->isAdmin()) {
      return redirect()->to(base_url("YetkisizErisim"));
    }
    $viewData["viewFolder"] = $this->viewFolder;
    $viewData["wheels"] = [
      ["type" => 49, "name" => "Bronz",   "ticket" => 900013, "color" => "#b9783f"],
      ["type" => 19, "name" => "Gümüş",   "ticket" => 900011, "color" => "#8d99a6"],
      ["type" => 29, "name" => "Altın",   "ticket" => 900012, "color" => "#d9a406"],
      ["type" => 39, "name" => "Zümrüt",  "ticket" => 900010, "color" => "#13a56b"],
      ["type" => 0,  "name" => "Premium", "ticket" => 900009, "color" => "#7a5af8"],
    ];
    $viewData["isAdmin"] = $this->isAdmin();
    $viewData["canAdd"] = $this->isAdmin() || IsAllowedViewModule("carkEkleyebilsin");
    $viewData["canEdit"] = $this->isAdmin() || IsAllowedViewModule("carkDuzenleyebilsin");
    $viewData["canDel"] = $this->isAdmin() || IsAllowedViewModule("carkSilebilsin");
    $viewData["open"] = null;
    try {
      $db = \Config\Database::connect("metin2");
      $st = model("SistemKontrol_model")->State($db);
      $viewData["open"] = isset($st["whell_event"]) ? (bool) $st["whell_event"]["open"] : null;
    } catch (\Throwable $e) {
    }
    $viewData = array_merge(ConstantHeader(), $viewData);
    return view("{$this->viewFolder}/Index", $viewData);
  }

  private function resolveRow($request, $db)
  {
    $id = (int) $request->getPost("id");
    if ($id > 0) {
      $row = $this->carkModel->GetById($id, $db);
      if ($row) {
        return $row;
      }
    }
    $vnum = (int) $request->getPost("vnum");
    if (!$vnum) {
      $vnum = (int) $request->getPost("eskiVnum");
    }
    $count = (int) $request->getPost("count");
    if (!$count) {
      $count = (int) $request->getPost("eskiCount");
    }
    $type = $request->getPost("type");
    if ($type === null || $type === "") {
      $type = $request->getPost("wheel_type");
    }
    if ($vnum > 0) {
      $b = $db->table("player.fateroulette")->where("vnum", $vnum);
      if ($count > 0) {
        $b->where("count", $count);
      }
      if ($type !== null && $type !== "") {
        $b->where("type", (int) $type);
      }
      return $b->get()->getRow();
    }
    return null;
  }

  public function Ajax()
  {
    if (!IsAllowedViewModule("carkGorebilsin")) {
      return redirect()->to(base_url("YetkisizErisim"));
    }
    $db = \Config\Database::connect("metin2");
    $this->carkModel->EnsureSchema($db);
    $request = \Config\Services::request();
    $type = $request->getPost("wheel_type");
    if ($type === null || $type === "") {
      $type = $request->getGet("wheel_type");
    }
    $siralama = ["vnum", "count", "pct", "type"];
    $colIdx = (int) $request->getPost("order[0][column]");
    $col = isset($siralama[$colIdx]) ? $siralama[$colIdx] : "vnum";
    $dir = $request->getPost("order[0][dir]");
    if (!$dir) {
      $dir = "asc";
    }
    $start = (int) $request->getPost("start");
    $length = (int) $request->getPost("length");
    if ($length <= 0) {
      $length = 25;
    }
    if ($request->getPost("search[value]")) {
      $yaz = $this->carkModel->AjaxAra($request->getPost("search[value]"), $start, $length, $col, $dir, $db, $type);
    } else {
      $yaz = $this->carkModel->Ajax($start, $length, $col, $dir, $db, $type);
    }
    $data = [];
    foreach ($yaz as $value) {
      $name = mb_convert_encoding(isset($value->locale_name) ? $value->locale_name : "", "UTF-8", "ISO-8859-9");
      $id = (int) (isset($value->id) ? $value->id : 0);
      $vnum = (int) $value->vnum;
      $count = (int) $value->count;
      $pct = (int) (isset($value->pct) ? $value->pct : 10);
      $wtype = (int) (isset($value->type) ? $value->type : 0);
      $sub = [];
      $sub[] = $vnum . " - " . $name;
      $sub[] = $count;
      $sub[] = $pct;
      $sub[] = $wtype;
      if (IsAllowedViewModule("carkDuzenleyebilsin") || IsAllowedViewModule("carkSilebilsin")) {
        $buttons = '<div class="btn-list flex-nowrap" style="white-space:nowrap;">';
        if (IsAllowedViewModule("carkDuzenleyebilsin")) {
          $buttons .= '<a href="javascript:void(0)" class="btn btn-primary carkDuzenle" '
            . 'data-bs-toggle="modal" data-bs-target="#duzenle" '
            . 'data-id="' . $id . '" data-vnum="' . $vnum . '" data-count="' . $count . '" '
            . 'data-pct="' . $pct . '" data-type="' . $wtype . '" '
            . 'data-locale_name="' . htmlspecialchars($name, ENT_QUOTES) . '" '
            . 'style="min-width:88px;padding:8px 12px;font-size:14px;margin-right:6px;">Duzenle</a>';
        }
        if (IsAllowedViewModule("carkSilebilsin")) {
          $buttons .= '<a href="javascript:void(0)" class="btn btn-danger esyaSil carkSil" '
            . 'data-id="' . $id . '" data-vnum="' . $vnum . '" data-count="' . $count . '" '
            . 'data-type="' . $wtype . '" '
            . 'data-header="Sil" data-message="Bu kayit silinecek. Geri alinamaz." '
            . 'data-yes="Evet" data-no="Hayir" '
            . 'style="min-width:70px;padding:8px 12px;font-size:14px;">Sil</a>';
        }
        $buttons .= '</div>';
        $sub[] = $buttons;
      }
      $data[] = $sub;
    }
    echo json_encode([
      "draw" => intval(isset($_POST["draw"]) ? $_POST["draw"] : 0),
      "recordsFiltered" => $this->carkModel->CountByType($db, $type),
      "recordsTotal" => $this->carkModel->CountByType($db, $type),
      "data" => $data,
    ], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  }

  public function Ekle()
  {
    if (!IsAllowedViewModule("carkEkleyebilsin")) {
      return redirect()->to(base_url("YetkisizErisim"));
    }
    $request = \Config\Services::request();
    $vnum = (int) $request->getPost("vnum");
    $count = (int) $request->getPost("count");
    if ($count < 1) {
      $count = 1;
    }
    $pct = (int) $request->getPost("pct");
    if ($pct < 1) {
      $pct = 10;
    }
    if ($pct > 100) {
      $pct = 100;
    }
    $type = $request->getPost("type");
    if ($type === null || $type === "") {
      $type = $request->getPost("wheel_type");
    }
    $type = (int) $type;
    $db = \Config\Database::connect("metin2");
    if (!$this->carkModel->ItemProtoKontrol($vnum, $db)) {
      responseResult("error", "Esya yok");
    }
    if ($this->carkModel->Ekle(["vnum" => $vnum, "count" => $count, "pct" => $pct, "type" => $type], $db)) {
      LogAdd("Cark ekle type=$type vnum=$vnum", "Cark/Index", session("user_id"));
      responseResult("success", "Cark eklendi");
    }
    responseResult("error", "Hata");
  }

  public function Duzenle()
  {
    if (!IsAllowedViewModule("carkDuzenleyebilsin")) {
      return redirect()->to(base_url("YetkisizErisim"));
    }
    $request = \Config\Services::request();
    $db = \Config\Database::connect("metin2");
    $row = $this->resolveRow($request, $db);
    if (!$row) {
      responseResult("error", "Kayit yok");
    }
    $count = (int) $request->getPost("newCount");
    if ($count < 1) {
      $count = (int) $request->getPost("count");
    }
    if ($count < 1) {
      $count = (int) $row->count;
    }
    $pct = (int) $request->getPost("pct");
    if ($pct < 1) {
      $pct = isset($row->pct) ? (int) $row->pct : 10;
    }
    if ($pct > 100) {
      $pct = 100;
    }
    $type = $request->getPost("type");
    if ($type === null || $type === "") {
      $type = isset($row->type) ? $row->type : 0;
    }
    $type = (int) $type;
    $id = (int) $row->id;
    if ($this->carkModel->Guncelle(["count" => $count, "pct" => $pct, "type" => $type], $id, $db)) {
      LogAdd("Cark duzenle id=$id", "Cark/Index", session("user_id"));
      responseResult("success", "Cark duzenlendi");
    }
    responseResult("error", "Hata");
  }

  public function Sil()
  {
    if (!IsAllowedViewModule("carkSilebilsin")) {
      return redirect()->to(base_url("YetkisizErisim"));
    }
    $request = \Config\Services::request();
    $db = \Config\Database::connect("metin2");
    $row = $this->resolveRow($request, $db);
    if (!$row) {
      responseResult("error", "Kayit yok");
    }
    $id = (int) $row->id;
    if ($this->carkModel->Sil($id, $db)) {
      LogAdd("Cark sil id=$id", "Cark/Index", session("user_id"));
      responseResult("success", "Cark silindi");
    }
    responseResult("error", "Hata");
  }

  public function SunucuyaGonder()
  {
    if (!IsAllowedViewModule("carkDuzenleyebilsin")) {
      return redirect()->to(base_url("YetkisizErisim"));
    }
    $db = \Config\Database::connect("metin2");
    $txt = $this->carkModel->BuildWhellTxt($db);
    @file_put_contents(WRITEPATH . "whell_drop_data.txt", $txt);
    @file_put_contents("C:\\xampp\\htdocs\\whell_drop_data_EXPORT.txt", $txt);
    try {
      $m2 = @new \mysqli(Metin2Host, Metin2User, Metin2Password, Metin2DbName, Metin2DbPort);
      if ($m2 && !$m2->connect_errno) {
        $m2->query("CREATE TABLE IF NOT EXISTS panel_reload_flag (id TINYINT PRIMARY KEY, reload_drop TINYINT DEFAULT 0, reload_shop TINYINT DEFAULT 0, reload_proto TINYINT DEFAULT 0, reload_wheel TINYINT DEFAULT 0)");
        @$m2->query("ALTER TABLE panel_reload_flag ADD COLUMN reload_wheel TINYINT NOT NULL DEFAULT 0");
        $m2->query("INSERT INTO panel_reload_flag (id, reload_wheel) VALUES (1,1) ON DUPLICATE KEY UPDATE reload_wheel=1");
        $m2->close();
      }
    } catch (\Throwable $e) {
    }
    LogAdd("Cark TXT export", "Cark/Index", session("user_id"));
    responseResult("success", "TXT hazir: C:\\xampp\\htdocs\\whell_drop_data_EXPORT.txt -> FreeBSD + /reload w");
  }
}