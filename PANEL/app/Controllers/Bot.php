<?php
namespace App\Controllers;

use App\Controllers\BaseController;

/** Bot Oyuncu: kayit panel_bot tablosuna yazilir, ardindan acik core'lara BOT_SYNC gonderilir. */
class Bot extends BaseController
{
  public $viewFolder = 'Bot';
  public $model = null;
  private $db = null;

  public function __construct()
  {
    $this->model = model('Bot_model');
    if (!session('user_id')) {
      header('Location: ' . base_url('GirisYap'));
      exit;
    }
  }

  private function Db()
  {
    if (!$this->db) {
      $this->db = \Config\Database::connect('metin2');
      $this->model->EnsureTables($this->db);
      $this->model->ShopTable($this->db);
    }
    return $this->db;
  }

  private function json(array $data, int $status = 200)
  {
    return $this->response->setStatusCode($status)->setJSON($data);
  }

  private function fail(string $error, int $status = 200)
  {
    return $this->json(['ok' => false, 'error' => $error], $status);
  }

  private function Can(string ...$modules): bool
  {
    foreach ($modules as $m) if (IsAllowedViewModule($m)) return true;
    return false;
  }

  /** Otomatik rota açık: durum değiştiren işlemler yalnızca POST (CSRF filtresi POST'u korur). */
  private function guardPost(string ...$modules)
  {
    if ($this->request->getMethod() !== 'post') return $this->fail('Geçersiz istek', 405);
    return $this->Can(...$modules) ? null : $this->fail('Bu işlem için yetkiniz yok', 403);
  }

  private function Log(string $text): void
  {
    LogAdd($text, 'Bot/Index', session('user_id'));
  }

  public function Index()
  {
    $header = ConstantHeader(); // yetkileri oturuma yükler
    if (!$this->Can('botGorebilsin')) {
      return redirect()->to(base_url('YetkisizErisim'));
    }
    return view($this->viewFolder . '/Index', array_merge($header, [
      'viewFolder' => $this->viewFolder,
      'meta' => [
        'actions' => $this->model::ACTIONS,
        'jobs' => $this->model::JOBS,
        'empires' => $this->model::EMPIRES,
        'features' => $this->model::FEATURES,
        'tunes' => $this->model::TUNES,
        'personalities' => $this->model::PERSONALITIES,
        'skillGroups' => $this->model::SKILL_GROUPS,
        'skillGrades' => $this->model::SKILL_GRADES,
        'alignments' => $this->model::ALIGNMENTS,
        'shopAction' => $this->model::ACTION_SHOP,
        'plazas' => $this->model::PLAZAS,
        'plazaRadius' => $this->model::PLAZA_RADIUS,
        'villages' => $this->model::EMPIRE_VILLAGE,
        'canAdd' => $this->Can('botEkleyebilsin'),
        'canEdit' => $this->Can('botDuzenleyebilsin'),
        'canDelete' => $this->Can('botSilebilsin'),
      ],
    ]));
  }

  /** test_min: 0 kalıcı, 10/30/60 dk, -1 mevcut süreyi koru */
  private function TestUntil(int $id, $db): int
  {
    $min = (int) $this->request->getPost('test_min');
    if ($min < 0 && $id > 0) {
      $cur = $this->model->Get($id, $db);
      return $cur ? (int) ($cur['test_until'] ?? 0) : 0;
    }
    return in_array($min, [10, 30, 60], true) ? time() + $min * 60 : 0;
  }

  private function CleanRoute(string $raw): string
  {
    $out = [];
    foreach (explode(';', $raw) as $p) {
      if (count($out) >= 20) break;
      if (!preg_match('/^(\d{1,6}),(\d{1,6})$/', trim($p), $m)) continue;
      if ((int) $m[1] > 0 && (int) $m[2] > 0) $out[] = (int) $m[1] . ',' . (int) $m[2];
    }
    return implode(';', $out);
  }

  /** "dakika:aksiyon;..." — pazar aksiyonu akışa alınmaz (konum değiştirir) */
  private function CleanFlow(string $raw): string
  {
    $out = [];
    foreach (explode(';', $raw) as $p) {
      if (count($out) >= 8) break;
      if (!preg_match('/^(\d{1,4}):(\d{1,2})$/', trim($p), $m)) continue;
      $min = (int) $m[1]; $act = (int) $m[2];
      if ($min > 1439 || !isset($this->model::ACTIONS[$act]) || $act === $this->model::ACTION_SHOP) continue;
      $out[] = $min . ':' . $act;
    }
    return implode(';', $out);
  }

  /** Panel bot işlemlerinin son kayıtları (yalnız kart açılınca istenir) */
  public function Gecmis()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    try {
      $rows = \Config\Database::connect()->table('logs')
        ->select('logs.log_content, logs.log_date, users.user_name')
        ->join('users', 'users.user_id = logs.log_user_id', 'left')
        ->where('logs.log_link', 'Bot/Index')
        ->orderBy('logs.log_id', 'desc')->limit(80)->get()->getResult();
    } catch (\Throwable $e) {
      log_message('error', 'Bot geçmiş: ' . $e->getMessage());
      return $this->fail('Kayıtlar okunamadı');
    }
    $out = [];
    foreach ($rows as $r) $out[] = ['date' => $r->log_date, 'user' => (string) ($r->user_name ?? '?'), 'text' => (string) $r->log_content];
    return $this->json(['ok' => true, 'rows' => $out]);
  }

  /** Tüm botlar, ayarlar ve şablonlar JSON olarak indirilir */
  public function Yedek()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    $db = $this->Db();
    $this->TplTable($db);
    $bots = $db->query('SELECT * FROM panel_bot ORDER BY id ASC')->getResultArray();
    foreach ($bots as &$b) { unset($b['id'], $b['updated_at']); $b['name'] = $this->model->ToUtf8($b['name']);
      foreach (['note', 'guild_tag', 'shop_title'] as $c) if (isset($b[$c])) $b[$c] = $this->model->ToUtf8($b[$c]); }
    unset($b);
    $set = [];
    foreach ($db->query('SELECT skey, sval FROM panel_bot_setting')->getResultArray() as $r) $set[$r['skey']] = (int) $r['sval'];
    $tpl = $db->query('SELECT name, data FROM panel_bot_template ORDER BY id')->getResultArray();
    $payload = json_encode(['format' => 'panel_bot_backup', 'version' => 1, 'date' => date('c'), 'bots' => $bots, 'settings' => $set, 'templates' => $tpl],
      JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    $this->Log('Bot yedeği indirildi (' . count($bots) . ' bot)');
    return $this->response->setHeader('Content-Type', 'application/json; charset=utf-8')
      ->setHeader('Content-Disposition', 'attachment; filename="bot-yedek-' . date('Ymd-His') . '.json"')->setBody($payload);
  }

  /** Yedekten geri yükleme: var olan adlar atlanır, eklenen botlar KAPALI gelir */
  public function YedekYukle()
  {
    if ($r = $this->guardPost('botEkleyebilsin', 'botDuzenleyebilsin')) return $r;
    $file = $this->request->getFile('file');
    if (!$file || !$file->isValid() || $file->getSize() > 4 * 1024 * 1024) return $this->fail('Geçerli bir yedek dosyası seçin (en çok 4 MB)');
    $data = json_decode((string) file_get_contents($file->getTempName()), true);
    if (!is_array($data) || ($data['format'] ?? '') !== 'panel_bot_backup' || !is_array($data['bots'] ?? null)) return $this->fail('Bu dosya bir bot yedeği değil');
    $db = $this->Db();
    $cols = [];
    foreach ($db->query('SHOW COLUMNS FROM panel_bot')->getResult() as $c) if (!in_array($c->Field, ['id', 'updated_at'], true)) $cols[$c->Field] = true;
    $added = 0; $skipped = 0;
    foreach (array_slice($data['bots'], 0, 300) as $bot) {
      if (!is_array($bot)) { $skipped++; continue; }
      $name = trim((string) ($bot['name'] ?? ''));
      if (!preg_match('/^[A-Za-z0-9çğıöşüÇĞİÖŞÜ]{2,24}$/u', $name)) { $skipped++; continue; }
      $latin = $this->model->ToLatin($name);
      if ($this->model->NameError($latin, 0, $db)) { $skipped++; continue; }
      $row = [];
      foreach ($bot as $k => $v) {
        if (!isset($cols[$k]) || $k === 'name') continue;
        $row[$k] = in_array($k, ['note', 'guild_tag', 'shop_title'], true) ? $this->model->ToLatin(mb_substr((string) $v, 0, 64)) : (int) $v;
      }
      $row['name'] = $latin;
      $row['enabled'] = 0;
      try { $db->table('panel_bot')->insert($row); $added++; } catch (\Throwable $e) { $skipped++; }
    }
    $this->Log('Bot yedeği geri yüklendi: ' . $added . ' eklendi, ' . $skipped . ' atlandı');
    return $this->json(['ok' => true, 'message' => $added . ' bot eklendi (kapalı), ' . $skipped . ' atlandı. Açmak için botları panelden açın.']);
  }

  private function TplTable($db): void
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_bot_template (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(40) NOT NULL, data TEXT NOT NULL, UNIQUE KEY uq_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }

  public function SablonListe()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    $db = $this->Db();
    $this->TplTable($db);
    $out = [];
    foreach ($db->query('SELECT id, name, data FROM panel_bot_template ORDER BY name')->getResultArray() as $r) {
      $out[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'data' => json_decode($r['data'], true) ?: new \stdClass()];
    }
    return $this->json(['ok' => true, 'templates' => $out]);
  }

  public function SablonKaydet()
  {
    if ($r = $this->guardPost('botEkleyebilsin')) return $r;
    $name = trim((string) $this->request->getPost('name'));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 40) return $this->fail('Şablon adı 2–40 karakter olmalı');
    $raw = json_decode((string) $this->request->getPost('data'), true);
    if (!is_array($raw)) return $this->fail('Şablon verisi geçersiz');
    $allow = ['level', 'job', 'sex', 'empire', 'action', 'radius', 'action_target', 'chat_mode', 'chat_sec', 'personality', 'sched_on', 'sched_start',
      'sched_end', 'sched_days', 'max_hp', 'skill_group', 'skill_grade', 'mount_vnum', 'pet_vnum', 'alignment', 'acce_glow',
      'item_weapon', 'item_wcos', 'item_armor', 'item_acos', 'item_hair', 'item_acce'];
    foreach ($this->model::FEATURES as $f) $allow[] = $f['col'];
    $data = [];
    foreach ($allow as $k) if (isset($raw[$k])) $data[$k] = (int) $raw[$k];
    foreach (['guild_tag', 'shop_title'] as $k) if (isset($raw[$k])) $data[$k] = mb_substr((string) $raw[$k], 0, 32);
    if (isset($raw['items']) && is_array($raw['items'])) $data['items'] = $raw['items'];
    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    if (strlen($json) > 8000) return $this->fail('Şablon çok büyük');
    $db = $this->Db();
    $this->TplTable($db);
    $db->query('INSERT INTO panel_bot_template (name, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)', [$name, $json]);
    $this->Log('Bot şablonu kaydedildi: ' . $name);
    return $this->json(['ok' => true, 'applied' => true, 'message' => 'Şablon kaydedildi: ' . $name]);
  }

  public function SablonSil()
  {
    if ($r = $this->guardPost('botSilebilsin')) return $r;
    $db = $this->Db();
    $this->TplTable($db);
    $db->query('DELETE FROM panel_bot_template WHERE id = ?', [(int) $this->request->getPost('id')]);
    $this->Log('Bot şablonu silindi id=' . (int) $this->request->getPost('id'));
    return $this->json(['ok' => true, 'applied' => true, 'message' => 'Şablon silindi']);
  }

  /** Son 24 saat / 7 gün istatistikleri (yalnız kart açılınca istenir) */
  public function Istatistik()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    try {
      $db = $this->Db();
      $db->query("CREATE TABLE IF NOT EXISTS panel_bot_stat (bot_id INT UNSIGNED NOT NULL, hour_ts INT UNSIGNED NOT NULL,
        kills INT UNSIGNED NOT NULL DEFAULT 0, deaths INT UNSIGNED NOT NULL DEFAULT 0, strikes INT UNSIGNED NOT NULL DEFAULT 0,
        online_sec INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (bot_id, hour_ts), KEY idx_hour (hour_ts)) ENGINE=InnoDB");
      $nowH = (int) floor(time() / 3600);
      $db->query('DELETE FROM panel_bot_stat WHERE hour_ts < ?', [$nowH - 24 * 14]);
      $names = [];
      foreach ($db->query('SELECT id, name FROM panel_bot')->getResultArray() as $r) $names[(int) $r['id']] = $this->model->ToUtf8($r['name']);
      $rows = [];
      foreach ($db->query('SELECT bot_id, SUM(kills) k, SUM(deaths) d, SUM(strikes) s, SUM(online_sec) o FROM panel_bot_stat WHERE hour_ts > ? GROUP BY bot_id',
        [$nowH - 24])->getResultArray() as $r) {
        $rows[(int) $r['bot_id']] = ['id' => (int) $r['bot_id'], 'name' => $names[(int) $r['bot_id']] ?? ('#' . $r['bot_id']),
          'kills' => (int) $r['k'], 'deaths' => (int) $r['d'], 'strikes' => (int) $r['s'], 'online' => (int) $r['o']];
      }
      $week = [];
      foreach ($db->query('SELECT SUM(kills) k, SUM(deaths) d, SUM(strikes) s, SUM(online_sec) o FROM panel_bot_stat WHERE hour_ts > ?',
        [$nowH - 24 * 7])->getResultArray() as $r) {
        $week = ['kills' => (int) $r['k'], 'deaths' => (int) $r['d'], 'strikes' => (int) $r['s'], 'online' => (int) $r['o']];
      }
      $hours = array_fill(0, 24, 0);
      foreach ($db->query('SELECT hour_ts, SUM(online_sec) o FROM panel_bot_stat WHERE hour_ts > ? GROUP BY hour_ts', [$nowH - 24])->getResultArray() as $r) {
        $idx = 23 - ($nowH - (int) $r['hour_ts']);
        if ($idx >= 0 && $idx < 24) $hours[$idx] = round($r['o'] / 3600, 2);
      }
    } catch (\Throwable $e) {
      log_message('error', 'Bot istatistik: ' . $e->getMessage());
      return $this->fail('İstatistik okunamadı');
    }
    return $this->json(['ok' => true, 'bots' => array_values($rows), 'week' => $week, 'hours' => $hours, 'now_hour' => (int) date('G')]);
  }

  /** Bot listesi + core'lardan canlı durum */
  public function Veri()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    try {
      $bots = $this->model->ListBots($this->Db());
      $settings = $this->model->Settings($this->Db());
      $tunes = $this->model->Tunes($this->Db());
    } catch (\Throwable $e) {
      log_message('error', 'Bot listesi: ' . $e->getMessage());
      return $this->fail('Oyun veritabanı okunamadı');
    }
    return $this->json(['ok' => true, 'bots' => $bots, 'settings' => $settings, 'tunes' => $tunes, 'server' => $this->LiveStatus()]);
  }

  public function Haritalar()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    return $this->json($this->model->Maps());
  }

  public function Esya()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    $slot = (string) $this->request->getGet('slot');
    if (!isset($this->model::SLOTS[$slot])) return $this->fail('Geçersiz yuva');
    $items = $this->model->SearchItems(
      $slot,
      max(0, min(3, (int) $this->request->getGet('job'))),
      (int) $this->request->getGet('sex') ? 1 : 0,
      (string) $this->request->getGet('q'),
      (bool) (int) $this->request->getGet('plus9'),
      $this->Db()
    );
    return $this->json(['ok' => true, 'items' => $items]);
  }

  /** Pazar botunun satılık eşyaları (oyun sunucusu tabloyu canlı okur; sync gerekmez). */
  public function Magaza()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    $id = (int) $this->request->getGet('id');
    $db = $this->Db();
    $this->model->ShopTable($db);
    return $this->json(['ok' => true, 'rows' => $this->model->ShopList($id, $db)]);
  }

  public function MagazaAra()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    return $this->json(['ok' => true, 'items' => $this->model->ShopSearch((string) $this->request->getGet('q'), $this->Db())]);
  }

  public function MagazaKaydet()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    if ($id <= 0 || !$this->model->Get($id, $db)) return $this->fail('Önce botu kaydedin');
    $raw = json_decode((string) $this->request->getPost('rows'), true);
    if (!is_array($raw)) return $this->fail('Satır verisi geçersiz');
    if (count($raw) > 40) return $this->fail('Pazara en çok 40 eşya konabilir');
    $clean = [];
    foreach ($raw as $i => $r) {
      if (!is_array($r)) return $this->fail('Satır verisi geçersiz');
      $vnum = (int) ($r['vnum'] ?? 0);
      $count = (int) ($r['count'] ?? 1);
      $price = (float) ($r['price'] ?? 0);
      $stock = (int) ($r['stock'] ?? 0);
      $n = $i + 1;
      if ($vnum <= 0 || !$this->model->ItemExists($vnum, $db)) return $this->fail("{$n}. satır: eşya bulunamadı");
      if ($count < 1 || $count > 200) return $this->fail("{$n}. satır: adet 1–200 olmalı");
      if ($price < 1 || $price > 2000000000000) return $this->fail("{$n}. satır: fiyat 1 ile 2.000.000.000.000 arasında olmalı");
      if ($stock < 0 || $stock > 99999) return $this->fail("{$n}. satır: stok 0–99999 olmalı");
      $clean[] = ['id' => (int) ($r['id'] ?? 0), 'vnum' => $vnum, 'count' => $count, 'price' => (int) $price, 'stock' => $stock];
    }
    $this->model->ShopSave($id, $clean, $db);
    $this->Log('Bot pazar eşyaları id=' . $id . ' (' . count($clean) . ' satır)');
    return $this->json(['ok' => true, 'rows' => $this->model->ShopList($id, $db), 'message' => 'Pazar eşyaları kaydedildi; oyunda hemen geçerli.']);
  }

  public function Kaydet()
  {
    $id = (int) $this->request->getPost('id');
    if ($r = $this->guardPost($id > 0 ? 'botDuzenleyebilsin' : 'botEkleyebilsin')) return $r;
    $db = $this->Db();
    if ($id > 0 && !$this->model->Get($id, $db)) return $this->fail('Bot bulunamadı');

    $name = trim((string) $this->request->getPost('name'));
    if (!preg_match('/^[A-Za-z0-9çğıöşüÇĞİÖŞÜ]{2,24}$/u', $name)) {
      return $this->fail('Nick 2–24 karakter olmalı; yalnızca harf ve rakam');
    }
    $latin = $this->model->ToLatin($name);
    if ($error = $this->model->NameError($latin, $id, $db)) return $this->fail($error);

    $int = function (string $key, int $min, int $max) {
      return max($min, min($max, (int) $this->request->getPost($key)));
    };
    $data = [
      'name' => $latin,
      'level' => $int('level', 1, 120),
      'job' => $int('job', 0, 3),
      'sex' => $int('sex', 0, 1),
      'empire' => $int('empire', 1, 3),
      'map_index' => $int('map_index', 0, 100000),
      'x' => $int('x', 0, 100000),
      'y' => $int('y', 0, 100000),
      'action' => $int('action', 0, count($this->model::ACTIONS) - 1),
      'action_target' => $int('action_target', 0, 2000000000),
      'radius' => $int('radius', 5, 300),
      'channel' => $int('channel', 1, 99),
      'enabled' => $int('enabled', 0, 1),
      'note' => $this->model->ToLatin(mb_substr(trim((string) $this->request->getPost('note')), 0, 64)),
      'acce_glow' => $int('acce_glow', 0, 1),
      'alignment' => $int('alignment', -20000, 20000),
      'chat_mode' => $int('chat_mode', 0, 3),
      'chat_sec' => $int('chat_sec', 30, 3600),
      'personality' => $int('personality', 0, count($this->model::PERSONALITIES) - 1),
      'grp' => $int('grp', 0, 9),
      'sched_on' => $int('sched_on', 0, 1),
      'test_until' => $this->TestUntil($id, $db),
      'sched_start' => $int('sched_start', 0, 1439),
      'sched_end' => $int('sched_end', 0, 1439),
      'sched_days' => $int('sched_days', 1, 127),
      'route' => $this->CleanRoute((string) $this->request->getPost('route')),
      'flow' => $this->CleanFlow((string) $this->request->getPost('flow')),
      'max_hp' => $int('max_hp', 100, 2000000),
      'skill_group' => $int('skill_group', 0, 2),
      'skill_grade' => $int('skill_grade', 1, 3),
      'mount_vnum' => $int('mount_vnum', 0, 2000000000),
      'pet_vnum' => $int('pet_vnum', 0, 2000000000),
    ];
    foreach ($this->model::FEATURES as $f) $data[$f['col']] = $int($f['col'], 0, 1);

    if ($data['mount_vnum'] && !$this->model->MobAllowed($data['mount_vnum'], 'mount', $db)) {
      return $this->fail("Binek vnum {$data['mount_vnum']} sunucuda tanımlı değil");
    }
    if ($data['pet_vnum'] && !$this->model->MobAllowed($data['pet_vnum'], 'pet', $db)) {
      return $this->fail("Pet vnum {$data['pet_vnum']} tanımlı bir pet (NPC tipi) değil");
    }

    $tag = trim((string) $this->request->getPost('guild_tag'));
    if ($tag !== '' && !preg_match('/^[A-Za-z0-9çğıöşüÇĞİÖŞÜ _\-\.]{1,12}$/u', $tag)) {
      return $this->fail('Lonca etiketi en fazla 12 karakter olmalı (harf, rakam, boşluk, - _ .)');
    }
    $data['guild_tag'] = $this->model->ToLatin($tag);

    $title = trim((string) $this->request->getPost('shop_title'));
    if ($title !== '' && (!preg_match('/^[^\x00-\x1F\x7F|%"\\\\]{1,32}$/u', $title)
        || $this->model->ToUtf8($this->model->ToLatin($title)) !== $title)) {
      return $this->fail('Pazar başlığı en fazla 32 karakter olmalı; | % " \\ ve emoji kullanılamaz');
    }
    $data['shop_title'] = $this->model->ToLatin($title);

    // Pazar kurali: yalniz uc koy meydani; disindaysa kendi bayraginin meydanina tasinir
    $moved = false;
    if ($data['action'] === $this->model::ACTION_SHOP) {
      if ($data['channel'] === 99) $data['channel'] = 1;
      if (!$this->model->InPlaza($data['map_index'], $data['x'], $data['y'])) {
        [$data['map_index'], $data['x'], $data['y']] = $this->model->PlazaSpot($data['empire']);
        $moved = true;
      }
    }
    if ($data['map_index'] <= 0) return $this->fail('Harita seçin');

    $maps = $this->model->Maps();
    if ($maps['ok']) {
      $found = null;
      foreach ($maps['maps'] as $m) if ($m['index'] === $data['map_index']) $found = $m;
      if (!$found) return $this->fail('Seçilen harita sunucuda yok');
      if ($data['x'] >= $found['width'] || $data['y'] >= $found['height']) {
        return $this->fail("Koordinat harita dışında (en çok {$found['width']} × {$found['height']})");
      }
    }

    foreach ($this->model::SLOTS as $slot => $col) {
      $vnum = max(0, (int) $this->request->getPost($col));
      if ($vnum && !$this->model->ItemAllowed($vnum, $slot, $data['job'], $data['sex'], $db)) {
        return $this->fail("Seçilen eşya ({$vnum}) bu sınıf / cinsiyet için uygun değil");
      }
      $data[$col] = $vnum;
    }

    if ($data['enabled'] && $this->model->EnabledCount($data['channel'], $id, $db) >= $this->model::MAX_PER_CHANNEL) {
      return $this->fail('Bu kanalda en fazla ' . $this->model::MAX_PER_CHANNEL . ' aktif bot olabilir');
    }

    try {
      $id = $this->model->Save($data, $id, $db);
    } catch (\Throwable $e) {
      log_message('error', 'Bot kaydet: ' . $e->getMessage());
      return $this->fail('Kayıt veritabanına yazılamadı');
    }
    $this->Log('Bot kaydet id=' . $id . ' ' . $name);
    $result = $this->Apply($id, (bool) $data['enabled']);
    if ($moved) $result['message'] .= '. Pazar yalnız köy meydanında kurulabildiği için bot kendi bayrağının meydanına taşındı';
    return $this->json(['ok' => true, 'id' => $id] + $result);
  }

  /** Tek tıkla mod değiştirme */
  public function Mod()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    $action = (int) $this->request->getPost('action');
    $bot = $this->model->Get($id, $db);
    if (!$bot || !isset($this->model::ACTIONS[$action])) return $this->fail('Geçersiz bot veya mod');
    $this->model->Save(['action' => $action, 'action_target' => 0], $id, $db);
    $this->Log('Bot mod id=' . $id . ' -> ' . $action);
    $result = $this->Apply($id, (bool) $bot['enabled']);
    if ($action === $this->model::ACTION_SHOP) $result['message'] .= $this->ShopNote($bot, $db);
    return $this->json(['ok' => true] + $result);
  }

  /** Aç / kapat */
  public function Durum()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    $enabled = (int) $this->request->getPost('enabled') ? 1 : 0;
    $bot = $this->model->Get($id, $db);
    if (!$bot) return $this->fail('Bot bulunamadı');
    if ($enabled && $this->model->EnabledCount((int) $bot['channel'], $id, $db) >= $this->model::MAX_PER_CHANNEL) {
      return $this->fail('Bu kanalda en fazla ' . $this->model::MAX_PER_CHANNEL . ' aktif bot olabilir');
    }
    $this->model->Save(['enabled' => $enabled], $id, $db);
    $this->Log('Bot ' . ($enabled ? 'ac' : 'kapat') . ' id=' . $id);
    return $this->json(['ok' => true] + $this->Apply($id, (bool) $enabled));
  }

  public function Sil()
  {
    if ($r = $this->guardPost('botSilebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    if (!$this->model->Get($id, $db)) return $this->fail('Bot bulunamadı');
    $this->model->Delete($id, $db);
    $this->Log('Bot sil id=' . $id);
    return $this->json(['ok' => true] + $this->Apply($id, false));
  }

  /** Üst anahtarlar: bir özelliği tüm botlar için açar / kapatır */
  public function Anahtar()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $key = (string) $this->request->getPost('key');
    if (!isset($this->model::FEATURES[$key])) return $this->fail('Geçersiz anahtar');
    $value = (int) $this->request->getPost('value') ? 1 : 0;
    $this->model->SetSetting($key, $value, $db);
    $this->Log('Bot genel anahtar ' . $key . '=' . $value);
    $label = $this->model::FEATURES[$key]['label'] . ($value ? ' açıldı' : ' kapatıldı');
    return $this->json(['ok' => true] + $this->Reload($label));
  }

  /** Davranış ince ayarı (sayısal) */
  public function Ayar()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $key = (string) $this->request->getPost('key');
    if (!isset($this->model::TUNES[$key])) return $this->fail('Geçersiz ayar');
    $v = $this->model->SetTune($key, (int) $this->request->getPost('value'), $this->Db());
    $this->Log('Bot ince ayar ' . $key . '=' . $v);
    return $this->json(['ok' => true, 'value' => $v] + $this->Reload($this->model::TUNES[$key]['label'] . ' = ' . $v));
  }

  /** Bot kartındaki özellik anahtarı */
  public function KartAnahtar()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    $key = (string) $this->request->getPost('key');
    $bot = $this->model->Get($id, $db);
    if (!$bot || !isset($this->model::FEATURES[$key])) return $this->fail('Geçersiz bot veya anahtar');
    $value = (int) $this->request->getPost('value') ? 1 : 0;
    $this->model->Save([$this->model::FEATURES[$key]['col'] => $value], $id, $db);
    $this->Log('Bot anahtar id=' . $id . ' ' . $key . '=' . $value);
    return $this->json(['ok' => true] + $this->Apply($id, (bool) $bot['enabled']));
  }

  /** Botu tüm ayarlarıyla yeni nickle çoğaltır */
  public function Kopyala()
  {
    if ($r = $this->guardPost('botEkleyebilsin')) return $r;
    $db = $this->Db();
    $source = $this->model->Get((int) $this->request->getPost('id'), $db);
    if (!$source) return $this->fail('Kopyalanacak bot bulunamadı');
    $name = trim((string) $this->request->getPost('name'));
    if (!preg_match('/^[A-Za-z0-9çğıöşüÇĞİÖŞÜ]{2,24}$/u', $name)) {
      return $this->fail('Nick 2–24 karakter olmalı; yalnızca harf ve rakam');
    }
    $latin = $this->model->ToLatin($name);
    if ($error = $this->model->NameError($latin, 0, $db)) return $this->fail($error);
    $full = $this->model->EnabledCount((int) $source['channel'], 0, $db) >= $this->model::MAX_PER_CHANNEL;
    $enabled = ((int) $source['enabled'] && !$full) ? 1 : 0;
    try {
      $id = $this->model->Copy($source, $latin, $enabled, $db);
    } catch (\Throwable $e) {
      log_message('error', 'Bot kopyala: ' . $e->getMessage());
      return $this->fail('Kopya veritabanına yazılamadı');
    }
    $this->Log('Bot kopyala id=' . $source['id'] . ' -> ' . $id . ' ' . $name);
    $result = $this->Apply($id, (bool) $enabled);
    if ($full && (int) $source['enabled']) $result['message'] = 'Kopya kapalı oluşturuldu: kanal sınırı dolu';
    return $this->json(['ok' => true, 'id' => $id] + $result);
  }

  /** Toplu işlemler: tümünü aç / kapat / mod değiştir */
  public function Toplu()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $op = (string) $this->request->getPost('op');
    if ($op === 'enable' || $op === 'disable') {
      $res = $this->model->EnableAll($op === 'enable' ? 1 : 0, $db);
      $text = $res['changed'] . ' bot ' . ($op === 'enable' ? 'açıldı' : 'kapatıldı');
      if ($res['skipped']) $text .= ', ' . $res['skipped'] . ' bot kanal sınırı yüzünden kapalı kaldı';
    } elseif ($op === 'mode') {
      $action = (int) $this->request->getPost('action');
      if (!isset($this->model::ACTIONS[$action])) return $this->fail('Geçersiz mod');
      $count = $this->model->SetActionAll($action, $db);
      $text = $count . ' botun modu "' . $this->model::ACTIONS[$action]['label'] . '" yapıldı';
      if ($action === $this->model::ACTION_SHOP) $text .= '; meydan dışındakiler kendi köy meydanında pazar kurar';
    } else {
      return $this->fail('Geçersiz işlem');
    }
    $this->Log('Bot toplu ' . $op . ' ' . $text);
    return $this->json(['ok' => true] + $this->Reload($text));
  }

  /** Binek / pet arama */
  public function Mob()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    $kind = (string) $this->request->getGet('kind');
    if ($kind !== 'mount' && $kind !== 'pet') return $this->fail('Geçersiz tür');
    $q = mb_substr((string) $this->request->getGet('q'), 0, 40);
    return $this->json(['ok' => true, 'mobs' => $this->model->SearchMobs($kind, $q, $this->Db())]);
  }

  /** Sunucudaki sohbet satırları */
  public function Sohbet()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    return $this->json($this->model->ChatGet());
  }

  public function SohbetKaydet()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $op = (string) $this->request->getPost('op');
    if (!in_array($op, ['add', 'edit', 'delete'], true)) return $this->fail('Geçersiz işlem');
    $payload = ['op' => $op, 'rev' => (string) $this->request->getPost('rev'),
      'line' => (int) $this->request->getPost('line'), 'text' => (string) $this->request->getPost('text')];
    $res = $this->model->ChatSave($payload);
    if (empty($res['ok'])) return $this->fail($res['error'] ?? 'Sohbet dosyası yazılamadı');
    $this->Db();
    $this->Log('Bot sohbet ' . $op);
    $applied = $this->Reload(['add' => 'Mesaj eklendi', 'edit' => 'Mesaj güncellendi', 'delete' => 'Mesaj silindi'][$op]);
    return $this->json($res + $applied);
  }

  /** Oyuncunun sözüne verilecek cevap kuralları */
  public function Yanitlar()
  {
    if (!$this->Can('botGorebilsin')) return $this->fail('Yetkisiz', 403);
    return $this->json(['ok' => true, 'rules' => $this->model->Replies($this->Db())]);
  }

  public function YanitKaydet()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    $clean = $this->model->CleanReply((string) $this->request->getPost('triggers'), (string) $this->request->getPost('replies'));
    if ($clean[0] !== null) return $this->fail($clean[0]);
    if ($id <= 0 && count($this->model->Replies($db)) >= 100) return $this->fail('En fazla 100 yanıt kuralı olabilir');
    $data = ['triggers' => $clean[1], 'replies' => $clean[2], 'enabled' => (int) $this->request->getPost('enabled') ? 1 : 0];
    if (!$this->model->SaveReply($id, $data, $db)) return $this->fail('Kural bulunamadı');
    $this->Log('Bot yanit kaydet id=' . $id);
    return $this->json(['ok' => true, 'rules' => $this->model->Replies($db)] + $this->Reload('Yanıt kuralı kaydedildi'));
  }

  public function YanitSil()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $db = $this->Db();
    $id = (int) $this->request->getPost('id');
    $this->model->DeleteReply($id, $db);
    $this->Log('Bot yanit sil id=' . $id);
    return $this->json(['ok' => true, 'rules' => $this->model->Replies($db)] + $this->Reload('Yanıt kuralı silindi'));
  }

  /** Core'lara BOT_RELOAD gönderir (anahtarlar, sohbet satırları ve tüm botlar yeniden okunur) */
  private function Reload(string $done): array
  {
    $res = $this->Command('BOT_RELOAD');
    $ok = 0;
    foreach ($res['replies'] as $line) if (strpos($line, 'BOT RELOAD ') === 0) $ok++;
    if (!$ok) return ['applied' => false, 'message' => $done . '; oyuna uygulanamadı: ' . $this->NoCoreText($res)];
    return ['applied' => true, 'message' => $done . ' (' . $ok . ' core güncellendi)'];
  }

  private function ShopNote(array $bot, $db): string
  {
    if (!$this->model->Settings($db)['shop'] || !(int) $bot['f_shop']) {
      return '. Uyarı: pazar anahtarı kapalı, bot tezgah açmaz';
    }
    return $this->model->InPlaza((int) $bot['map_index'], (int) $bot['x'], (int) $bot['y'])
      ? '' : '. Bot kendi bayrağının köy meydanına ışınlanıp pazar kurar';
  }

  /** Tüm botları veritabanından yeniden yükletir */
  public function Yenile()
  {
    if ($r = $this->guardPost('botDuzenleyebilsin')) return $r;
    $this->Db();
    $res = $this->Command('BOT_RELOAD');
    $ok = [];
    foreach ($res['replies'] as $port => $line) {
      if (strpos($line, 'BOT RELOAD ') === 0) $ok[$port] = (int) substr($line, 11);
    }
    if (!$ok) return $this->fail($this->NoCoreText($res));
    $this->Log('Bot yeniden yukle');
    return $this->json(['ok' => true, 'applied' => true,
      'message' => count($ok) . ' core yeniden yükledi, oyunda ' . array_sum($ok) . ' bot']);
  }

  private function Command(string $command): array
  {
    $komut = new \App\Libraries\OyunKomut();
    return $komut->Bot($command);
  }

  private function NoCoreText(array $res): string
  {
    if ($res['error'] !== '') return $res['error'];
    foreach ($res['replies'] as $line) {
      if ($line === 'UNKNOWN') return 'Açık core bot komutunu tanımıyor (eski game dosyası çalışıyor)';
      if ($line === 'BOT ERROR DB') return 'Core bot tablosunu okuyamadı';
    }
    return 'Core\'lardan yanıt alınamadı';
  }

  /** Kaydı oyuna uygular; sonucu kullanıcıya anlatılacak metne çevirir */
  private function Apply(int $id, bool $wanted): array
  {
    $res = $this->Command('BOT_SYNC ' . $id);
    $states = [];
    foreach ($res['replies'] as $line) {
      if (preg_match('/^BOT SYNC \d+ (.+)$/', $line, $m)) $states[] = $m[1];
    }
    $out = function (bool $applied, string $message) {
      return ['applied' => $applied, 'message' => $message];
    };
    if (!$states) {
      return $out(false, 'Kaydedildi, oyuna uygulanamadı: ' . $this->NoCoreText($res));
    }
    if (array_intersect($states, ['SPAWNED', 'UPDATED'])) return $out(true, 'Bot oyunda güncellendi');
    if (in_array('ERROR NAME', $states, true)) return $out(false, 'Kaydedildi; bu isimde bir oyuncu şu an oyunda');
    if (in_array('ERROR SPAWN', $states, true)) return $out(false, 'Kaydedildi; bot bu noktada doğamadı, koordinatı değiştirin');
    if (in_array('ERROR LIMIT', $states, true)) return $out(false, 'Kaydedildi; core bot sınırı dolu');
    if (!$wanted) return $out(true, 'Bot oyundan çıkarıldı');
    return $out(false, 'Kaydedildi; bu harita ve kanalı çalıştıran açık core yok');
  }

  private function LiveStatus(): array
  {
    $res = $this->Command('BOT_STATUS');
    $live = [];
    $cores = [];
    $perf = [];
    foreach ($res['replies'] as $port => $line) {
      if (strpos($line, 'BOT STATUS ') !== 0) continue;
      $cores[] = $port;
      $parts = explode(';', $line);
      array_shift($parts);
      foreach ($parts as $part) {
        if (strpos($part, 'P,') === 0) {
          $p = array_map('intval', array_slice(explode(',', $part), 1));
          $perf[$port] = ['avg_us' => $p[0] ?? 0, 'max_us' => $p[1] ?? 0, 'interval_ms' => $p[2] ?? 0];
          continue;
        }
        $f = array_map('intval', explode(',', $part));
        if (count($f) < 6) continue;
        $live[$f[0]] = ['port' => $port, 'map' => $f[1], 'x' => $f[2], 'y' => $f[3], 'action' => $f[4], 'state' => $f[5],
          'hp' => $f[6] ?? 0, 'max_hp' => $f[7] ?? 0, 'mount' => $f[8] ?? 0, 'pet' => $f[9] ?? 0];
      }
    }
    return [
      'online' => (bool) $cores,
      'cores' => $cores,
      'live' => (object) $live,
      'perf' => (object) $perf,
      'error' => $cores ? '' : $this->NoCoreText($res),
    ];
  }
}
