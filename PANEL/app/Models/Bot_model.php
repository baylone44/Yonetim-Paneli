<?php
namespace App\Models;

/**
 * Bot Oyuncu: tek dogruluk kaynagi player.panel_bot tablosu (genel anahtarlar panel_bot_setting).
 * Oyun core'lari (ENABLE_BOT_PLAYER) bu tablolari acilista ve BOT_SYNC / BOT_RELOAD komutuyla okur.
 * Metin sutunlari latin5 oldugu icin okuma/yazmada donusum yapilir.
 * PLAZAS, ACTIONS ve FEATURES degerleri game/src/BotPlayer.cpp ile ayni olmalidir.
 */
class Bot_model
{
  const MAX_PER_CHANNEL = 50;
  const ACTION_SHOP = 6;

  const ACTIONS = [
    0 => ['label' => 'AFK / Bekle', 'hint' => 'Seçilen noktada durur. Koordinat 0/0 ise köy doğuş noktasında bekler.'],
    1 => ['label' => 'Serbest dolaş', 'hint' => 'Merkez noktanın etrafında yarıçap içinde gezer.'],
    2 => ['label' => 'Slot kes', 'hint' => 'Yarıçap içindeki canavarları keser (boss hariç). Hedef vnum boşsa hepsi.'],
    3 => ['label' => 'Metin kes', 'hint' => 'Taşları yarıçapın %50 + 5 m fazlasına kadar arar ve keser; bir taş bitince sıradakine uzaktan gider. Binekteyse attan inmeden vurur. Koruyucular bota saldırır.'],
    4 => ['label' => 'Maden kaz', 'hint' => 'Elinde kazmayla cevher damarına gider ve kazar. Cevher düşmez.'],
    5 => ['label' => 'Sohbet et', 'hint' => 'Noktasında durup sık sık yakın sohbet ve bağırma yapar.'],
    6 => ['label' => 'Pazar kur', 'hint' => 'Yalnız üç bayrağın 1. köy meydanında pazar tabelasıyla bekler. Meydan dışındaysa kendi bayrağının köy meydanına ışınlanır.'],
    7 => ['label' => 'Balık tut', 'hint' => 'Seçilen noktada (su kenarı) olta atar, balık vurunca çeker. Yalnızca görsel; eşya, EXP ya da kayıt oluşmaz.'],
  ];

  /** Sira C++ s_aiPersona ile ayni */
  const PERSONALITIES = [
    0 => ['label' => 'Dengeli', 'hint' => 'Varsayılan davranış.'],
    1 => ['label' => 'Sakin', 'hint' => 'Daha uzun bekler, az duygu ifadesi kullanır.'],
    2 => ['label' => 'Hareketli', 'hint' => 'Kısa beklemeler, sık yer değiştirir.'],
    3 => ['label' => 'Sosyal', 'hint' => 'Sık duygu ifadesi kullanır, etrafıyla daha çok etkileşir.'],
    4 => ['label' => 'Odaklı', 'hint' => 'Az bekler, neredeyse hiç duygu ifadesi kullanmaz; işine yoğunlaşır.'],
  ];

  const JOBS = [0 => 'Savaşçı', 1 => 'Ninja', 2 => 'Sura', 3 => 'Şaman'];
  const EMPIRES = [1 => 'Shinsoo (Kırmızı)', 2 => 'Chunjo (Sarı)', 3 => 'Jinno (Mavi)'];
  const SLOTS = ['weapon' => 'item_weapon', 'weaponcos' => 'item_wcos', 'armor' => 'item_armor', 'armorcos' => 'item_acos', 'hair' => 'item_hair', 'sash' => 'item_acce'];

  const SKILL_GROUPS = [
    0 => [1 => 'Bedensel', 2 => 'Zihinsel'],
    1 => [1 => 'Yakın (hançer)', 2 => 'Uzak (yay)'],
    2 => [1 => 'Büyülü Silah', 2 => 'Kara Büyü'],
    3 => [1 => 'Ejderha Gücü', 2 => 'İyileştirme'],
  ];
  const SKILL_GRADES = [1 => 'M1', 2 => 'G1', 3 => 'P'];

  /** Derece puani => oyunda gorunen unvan araligi */
  const ALIGNMENTS = [
    ['value' => 20000, 'label' => 'Kahraman'],
    ['value' => 10000, 'label' => 'Soylu'],
    ['value' => 6000, 'label' => 'İyi'],
    ['value' => 2000, 'label' => 'Arkadaşça'],
    ['value' => 0, 'label' => 'Tarafsız'],
    ['value' => -2000, 'label' => 'Agresif'],
    ['value' => -6000, 'label' => 'Hileci'],
    ['value' => -10000, 'label' => 'Kötü niyetli'],
    ['value' => -20000, 'label' => 'Zalim'],
  ];

  /** Sira C++ EBotFeature ile ayni */
  const FEATURES = [
    'damage' => ['col' => 'f_damage', 'label' => 'Hasar alma ve pot', 'short' => 'Hasar',
      'hint' => 'Canavarlar bota vurur; canı %50 altına inince kırmızı pot basar, ölürse dirilir.'],
    'skill' => ['col' => 'f_skill', 'label' => 'Beceri kullanımı', 'short' => 'Skill',
      'hint' => 'Beceri grubu seçili botlar savaşırken saldırı ve destek becerisi kullanır.'],
    'petmount' => ['col' => 'f_petmount', 'label' => 'Pet ve binek', 'short' => 'Pet/Binek',
      'hint' => 'Seçilen binek ve pet görünür. Beceri kullanan bot savaşırken binekten iner.'],
    'chat' => ['col' => 'f_chat', 'label' => 'Sohbet ve akıllı yanıt', 'short' => 'Sohbet',
      'hint' => 'Otomatik sohbet / bağırma, yakındaki oyuncunun selamına 2-3 sn içinde yanıt ve fısıltıya birkaç saniye sonra cevap (bazen cevap vermez).'],
    'shop' => ['col' => 'f_shop', 'label' => 'Pazar kurma', 'short' => 'Pazar',
      'hint' => 'Pazar modundaki botlar köy meydanında tezgah açar. Kapalıyken kayıtlı noktalarında bekler.'],
    'emote' => ['col' => 'f_emote', 'label' => 'Duygu ifadesi', 'short' => 'Duygu',
      'hint' => 'Botlar beklerken rastgele duygu ifadesi (selam, dans vb.) kullanır. Kapalıyken hiç kullanmaz.'],
  ];

  /** Davranis ince ayarlari (panel_bot_setting t_ anahtarlari); sunucu BotPlayer.cpp SBotTune ile ayni */
  const TUNES = [
    't_cleave_max'   => ['label' => 'Alan vuruşunda en çok slot', 'min' => 1, 'max' => 8, 'def' => 8, 'unit' => 'adet', 'hint' => 'Tek vuruşta ana hedef dışında kaç canavar hasar alır.'],
    't_cleave_range' => ['label' => 'Alan vuruşu menzili', 'min' => 150, 'max' => 500, 'def' => 320, 'unit' => 'cm', 'hint' => 'Botun etrafında vuruştan etkilenen mesafe.'],
    't_hit_cap'      => ['label' => 'Tek vuruşta en çok hasar', 'min' => 5, 'max' => 50, 'def' => 20, 'unit' => '% can', 'hint' => 'Canavar çok hızlı ölmesin; düşük değer = daha fazla vuruş.'],
    't_att_speed'    => ['label' => 'Saldırı hızı', 'min' => 100, 'max' => 170, 'def' => 160, 'unit' => '%', 'hint' => 'Kombo animasyon hızı. Gerçek oyuncu ≈ 150-170.'],
    't_search_add'   => ['label' => 'Metin arama payı', 'min' => 0, 'max' => 2000, 'def' => 500, 'unit' => 'cm', 'hint' => 'Yarıçapa eklenen ekstra arama/takip mesafesi.'],
    't_dens_players' => ['label' => 'Yoğunlukta botları azalt: oyuncu eşiği', 'min' => 0, 'max' => 500, 'step' => 1, 'def' => 0, 'unit' => 'oyuncu', 'hint' => 'Bu kanalda bu kadar gerçek oyuncu olunca botların bir kısmı gizlenir, sayı düşünce geri gelir. 0 = kapalı.'],
    't_dens_keep'    => ['label' => 'Yoğunlukta görünür kalacak bot', 'min' => 0, 'max' => 100, 'def' => 50, 'unit' => '% bot', 'hint' => 'Azaltma açıkken botların yüzde kaçı oyunda kalır (kalanlar çıkar).'],
    't_break_hours'  => ['label' => 'Doğal mola (ortalama kaç saatte bir)', 'min' => 0, 'max' => 24, 'step' => 1, 'def' => 0, 'unit' => 'saat', 'hint' => 'Botlar ara sıra 3-15 dk oyundan çıkıp geri girer (gerçek oyuncu gibi). 0 = kapalı.'],
    't_greet_pct'    => ['label' => 'Yakına gelen oyuncuyu adıyla selamlama', 'min' => 0, 'max' => 100, 'step' => 5, 'def' => 25, 'unit' => '% ihtimal', 'hint' => 'Bir oyuncu botun 8 m yakınına gelince bot adıyla selam verebilir (30 dakikada bir). 0 = kapalı. Botun sohbet anahtarı açık olmalı.'],
    't_progress'     => ['label' => 'Zamanla gelişim (seviye atlama)', 'min' => 0, 'max' => 1, 'step' => 1, 'def' => 0, 'unit' => '', 'toggle' => true, 'hint' => 'Açıkken slot ve metin botları zamanla seviye atlar (efektli), seviyesi yetince sıradaki silah/zırhı kuşanır, ara sıra artısını yükseltir. Yeni değerler bot kartına kaydedilir.'],
    't_level_hours'  => ['label' => 'Seviye atlama sıklığı (ortalama)', 'min' => 1, 'max' => 72, 'step' => 1, 'def' => 6, 'unit' => 'saatte bir', 'hint' => 'Bir bot ortalama kaç saatte bir seviye atlar. Botlar aynı anda atlamaz. Zamanla gelişim açıkken geçerlidir.'],
    't_level_max'    => ['label' => 'Botların çıkabileceği en yüksek seviye', 'min' => 2, 'max' => 120, 'step' => 1, 'def' => 99, 'unit' => 'seviye', 'hint' => 'Bu seviyeye gelen bot daha fazla atlamaz. Sunucunun en yüksek seviyesi de aşılmaz.'],
    't_emergency'    => ['label' => 'Acil durdurma', 'min' => 0, 'max' => 1, 'step' => 1, 'def' => 0, 'unit' => '', 'hint' => 'Tüm botları anında oyundan çıkarır.', 'hidden' => true],
    't_pause_pct'    => ['label' => 'Bekleme süresi çarpanı', 'min' => 50, 'max' => 200, 'def' => 100, 'unit' => '%', 'hint' => 'Dolaşırken duraksama sürelerini uzatır/kısaltır.'],
  ];

  /** harita => meydan merkezi (harita ici koordinat) */
  const PLAZAS = [1 => [636, 595], 21 => [632, 630], 41 => [385, 640]];
  const PLAZA_RADIUS = 70;
  const EMPIRE_VILLAGE = [1 => 1, 2 => 21, 3 => 41];

  public function EnsureTables($db)
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_bot (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(24) NOT NULL,
      level INT UNSIGNED NOT NULL DEFAULT 1,
      job TINYINT UNSIGNED NOT NULL DEFAULT 0,
      empire TINYINT UNSIGNED NOT NULL DEFAULT 1,
      map_index INT NOT NULL DEFAULT 1,
      x INT NOT NULL DEFAULT 0,
      y INT NOT NULL DEFAULT 0,
      action TINYINT UNSIGNED NOT NULL DEFAULT 0,
      action_target INT NOT NULL DEFAULT 0,
      channel TINYINT UNSIGNED NOT NULL DEFAULT 1,
      enabled TINYINT(1) NOT NULL DEFAULT 1,
      note VARCHAR(64) NOT NULL DEFAULT '',
      item_weapon INT NOT NULL DEFAULT 0,
      item_armor INT NOT NULL DEFAULT 0,
      item_hair INT NOT NULL DEFAULT 0,
      item_acce INT NOT NULL DEFAULT 0,
      alignment INT NOT NULL DEFAULT 0,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_name (name),
      KEY idx_enabled (enabled)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    $have = [];
    foreach ($db->query('SHOW COLUMNS FROM panel_bot')->getResult() as $c) $have[$c->Field] = true;

    $add = [
      'item_weapon' => 'INT NOT NULL DEFAULT 0',
      'item_armor'  => 'INT NOT NULL DEFAULT 0',
      'item_hair'   => 'INT NOT NULL DEFAULT 0',
      'item_acce'   => 'INT NOT NULL DEFAULT 0',
      'item_wcos'   => 'INT NOT NULL DEFAULT 0',
      'item_acos'   => 'INT NOT NULL DEFAULT 0',
      'alignment'   => 'INT NOT NULL DEFAULT 0',
      'sex'         => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'radius'      => 'INT NOT NULL DEFAULT 30',
      'chat_mode'   => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'chat_sec'    => 'INT NOT NULL DEFAULT 90',
      'personality' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'sched_on'    => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'sched_start' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
      'sched_end'   => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
      'sched_days'  => 'TINYINT UNSIGNED NOT NULL DEFAULT 127',
      'route'       => "VARCHAR(500) NOT NULL DEFAULT ''",
      'flow'        => "VARCHAR(200) NOT NULL DEFAULT ''",
      'grp'         => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'test_until'  => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'acce_glow'   => 'TINYINT(1) NOT NULL DEFAULT 1',
      'max_hp'      => 'INT NOT NULL DEFAULT 5000',
      'skill_group' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'skill_grade' => 'TINYINT UNSIGNED NOT NULL DEFAULT 1',
      'mount_vnum'  => 'INT NOT NULL DEFAULT 0',
      'pet_vnum'    => 'INT NOT NULL DEFAULT 0',
      'guild_tag'   => "VARCHAR(12) NOT NULL DEFAULT ''",
      'shop_title'  => "VARCHAR(32) NOT NULL DEFAULT ''",
    ];
    foreach (self::FEATURES as $f) $add[$f['col']] = 'TINYINT(1) NOT NULL DEFAULT 1';
    foreach ($add as $col => $def) {
      if (!isset($have[$col])) $db->query("ALTER TABLE panel_bot ADD COLUMN {$col} {$def}");
    }

    $db->query("CREATE TABLE IF NOT EXISTS panel_bot_setting (
      skey VARCHAR(32) NOT NULL PRIMARY KEY,
      sval INT NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    if (!$db->query("SHOW TABLES LIKE 'panel\\_bot\\_reply'")->getRow()) {
      $db->query("CREATE TABLE panel_bot_reply (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        triggers VARCHAR(255) NOT NULL,
        replies TEXT NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");
      $db->query('INSERT INTO panel_bot_reply (triggers, replies) VALUES (?, ?)', [
        $this->ToLatin('sa, s.a, sea, slm, selam, selamlar, selamun aleykum, selamin aleykum, selamunaleykum, merhaba, mrb'),
        $this->ToLatin("as\naleyküm selam\naleykümselam\nas hoş geldin\nas kanka"),
      ]);
    }
  }

  /* ---------- akıllı yanıt kuralları ---------- */

  public function Replies($db): array
  {
    $out = [];
    foreach ($db->query('SELECT id, triggers, replies, enabled FROM panel_bot_reply ORDER BY id')->getResult() as $r) {
      $out[] = ['id' => (int) $r->id, 'triggers' => $this->ToUtf8($r->triggers), 'replies' => $this->ToUtf8($r->replies), 'enabled' => (int) $r->enabled];
    }
    return $out;
  }

  /** Kullanıcı metnini temizler: [hata] ya da [null, tetikleyiciler, cevaplar] */
  public function CleanReply(string $triggers, string $replies): array
  {
    $clean = function (array $parts, int $max, string $label) {
      $out = [];
      foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') continue;
        if (preg_match('/[\x00-\x1F\x7F|]/', $part) || $this->ToUtf8($this->ToLatin($part)) !== $part) {
          return [$label . ' içinde oyunda gösterilemeyen karakter var (emoji, | vb.): ' . $part, []];
        }
        if (mb_strlen($part, 'UTF-8') > $max) return [$label . ' en fazla ' . $max . ' karakter olabilir: ' . $part, []];
        $out[$part] = $part;
      }
      if (!$out) return [$label . ' boş olamaz', []];
      if (count($out) > 20) return [$label . ' en fazla 20 tane olabilir', []];
      return [null, array_values($out)];
    };
    [$error, $t] = $clean(explode(',', $triggers), 40, 'Oyuncunun sözü');
    if ($error) return [$error];
    foreach ($t as $word) {
      if (!preg_match('/[\p{L}\p{N}]/u', $word)) return ['Oyuncunun sözü harf veya rakam içermeli: ' . $word];
    }
    [$error, $r] = $clean(preg_split('/\r\n|\r|\n/', $replies), 150, 'Bot cevabı');
    if ($error) return [$error];
    $joined = implode(', ', $t);
    if (mb_strlen($joined, 'UTF-8') > 255) return ['Oyuncu sözleri toplamda 255 karakteri geçemez'];
    return [null, $this->ToLatin($joined), $this->ToLatin(implode("\n", $r))];
  }

  public function SaveReply(int $id, array $data, $db): bool
  {
    if ($id > 0) {
      if (!$db->query('SELECT 1 AS n FROM panel_bot_reply WHERE id = ?', [$id])->getRow()) return false;
      $db->table('panel_bot_reply')->where('id', $id)->update($data);
      return true;
    }
    $db->table('panel_bot_reply')->insert($data);
    return true;
  }

  public function DeleteReply(int $id, $db): void
  {
    $db->table('panel_bot_reply')->where('id', $id)->delete();
  }

  public function ToUtf8($s): string
  {
    return (string) mb_convert_encoding((string) $s, 'UTF-8', 'ISO-8859-9');
  }

  public function ToLatin($s): string
  {
    return (string) mb_convert_encoding((string) $s, 'ISO-8859-9', 'UTF-8');
  }

  /** Genel anahtarlar; kayit yoksa acik */
  public function Settings($db): array
  {
    $out = array_fill_keys(array_keys(self::FEATURES), 1);
    foreach ($db->query('SELECT skey, sval FROM panel_bot_setting')->getResult() as $r) {
      if (isset($out[$r->skey])) $out[$r->skey] = (int) $r->sval ? 1 : 0;
    }
    return $out;
  }

  /** Ince ayar degerleri; kayit yoksa varsayilan */
  public function Tunes($db): array
  {
    $out = [];
    foreach (self::TUNES as $k => $t) $out[$k] = $t['def'];
    foreach ($db->query("SELECT skey, sval FROM panel_bot_setting WHERE skey LIKE 't\_%'")->getResult() as $r) {
      if (isset(self::TUNES[$r->skey])) $out[$r->skey] = $this->ClampTune($r->skey, (int) $r->sval);
    }
    return $out;
  }

  public function ClampTune(string $key, int $v): int
  {
    $t = self::TUNES[$key];
    return max($t['min'], min($t['max'], $v));
  }

  public function SetTune(string $key, int $value, $db): int
  {
    $value = $this->ClampTune($key, $value);
    $db->query('INSERT INTO panel_bot_setting (skey, sval) VALUES (?, ?) ON DUPLICATE KEY UPDATE sval = VALUES(sval)', [$key, $value]);
    return $value;
  }

  public function SetSetting(string $key, int $value, $db): void
  {
    $db->query('INSERT INTO panel_bot_setting (skey, sval) VALUES (?, ?) ON DUPLICATE KEY UPDATE sval = VALUES(sval)',
      [$key, $value ? 1 : 0]);
  }

  public function ListBots($db): array
  {
    $rows = $db->query('SELECT * FROM panel_bot ORDER BY id ASC')->getResultArray();
    $vnums = [];
    $mobs = [];
    foreach ($rows as $r) {
      foreach (self::SLOTS as $col) if ((int) $r[$col] > 0) $vnums[(int) $r[$col]] = true;
      foreach (['mount_vnum', 'pet_vnum'] as $col) if ((int) $r[$col] > 0) $mobs[(int) $r[$col]] = true;
    }
    $items = $this->Items(array_keys($vnums), $db);
    $mobNames = $this->MobNames(array_keys($mobs), $db);

    $out = [];
    foreach ($rows as $r) {
      $bot = ['id' => (int) $r['id'], 'name' => $this->ToUtf8($r['name']), 'items' => []];
      foreach (['level', 'job', 'sex', 'empire', 'map_index', 'x', 'y', 'action', 'action_target', 'radius', 'channel', 'enabled',
        'acce_glow', 'alignment', 'chat_mode', 'chat_sec', 'personality', 'sched_on', 'sched_start', 'sched_end', 'sched_days', 'grp', 'test_until', 'max_hp', 'skill_group', 'skill_grade', 'mount_vnum', 'pet_vnum'] as $col) {
        $bot[$col] = (int) $r[$col];
      }
      foreach (['note', 'guild_tag', 'shop_title'] as $col) $bot[$col] = $this->ToUtf8($r[$col]);
      foreach (['route', 'flow'] as $col) $bot[$col] = (string) ($r[$col] ?? '');
      foreach (self::FEATURES as $f) $bot[$f['col']] = (int) $r[$f['col']];
      $bot['mount_name'] = $mobNames[$bot['mount_vnum']] ?? '';
      $bot['pet_name'] = $mobNames[$bot['pet_vnum']] ?? '';
      foreach (self::SLOTS as $slot => $col) {
        $bot[$col] = (int) $r[$col];
        if (isset($items[$bot[$col]])) $bot['items'][$slot] = $items[$bot[$col]];
      }
      $out[] = $bot;
    }
    return $out;
  }

  public function Get(int $id, $db)
  {
    return $db->query('SELECT * FROM panel_bot WHERE id = ?', [$id])->getRowArray();
  }

  /** vnum => eşya bilgisi */
  public function Items(array $vnums, $db): array
  {
    $vnums = array_values(array_filter(array_map('intval', $vnums)));
    if (!$vnums) return [];
    $in = implode(',', $vnums);
    $rows = $db->query("SELECT vnum, locale_name, type, subtype, antiflag FROM item_proto WHERE vnum IN ({$in})")->getResult();
    $out = [];
    foreach ($rows as $r) $out[(int) $r->vnum] = $this->ItemView($r);
    return $out;
  }

  private function ItemView($r): array
  {
    return [
      'vnum' => (int) $r->vnum,
      'name' => $this->ToUtf8($r->locale_name),
      'icon' => model('Baslangic_model')->ItemIconUrl((int) $r->vnum),
      'type' => (int) $r->type, 'subtype' => (int) $r->subtype, 'antiflag' => (int) $r->antiflag,
    ];
  }

  /** item_proto tip kosulu: silah, zirh/kostum, sac kostumu, kusak */
  private function SlotSql(string $slot): string
  {
    switch ($slot) {
      case 'weapon': return '(type = 1 AND subtype <> 6)';
      case 'weaponcos': return '(type = 28 AND subtype = 3)';
      case 'armor':  return '(type = 2 AND subtype = 0)';
      case 'armorcos': return '(type = 28 AND subtype = 0)';
      case 'hair':   return '(type = 28 AND subtype = 1)';
      case 'sash':   return '(type = 28 AND subtype = 2 AND vnum >= 85000)';
    }
    return '0';
  }

  /** Sinif / cinsiyet kisitlari (ITEM_ANTIFLAG_*): sex 0 erkek, 1 kadin */
  private function AntiMask(int $job, int $sex): int
  {
    return (4 << $job) | ($sex ? 1 : 2);
  }

  public function SearchItems(string $slot, int $job, int $sex, string $q, bool $plus9, $db): array
  {
    $sql = 'SELECT vnum, locale_name, type, subtype, antiflag FROM item_proto WHERE ' . $this->SlotSql($slot)
      . ' AND (antiflag & ' . $this->AntiMask($job, $sex) . ') = 0';
    $binds = [];
    $q = trim($q);
    if ($q !== '') {
      $like = '%' . $this->ToLatin($q) . '%';
      if (ctype_digit($q)) {
        $sql .= ' AND (vnum = ? OR CONVERT(locale_name USING latin5) LIKE ?)';
        $binds = [(int) $q, $like];
      } else {
        $sql .= ' AND CONVERT(locale_name USING latin5) LIKE ?';
        $binds = [$like];
      }
    }
    if ($plus9 && ($slot === 'weapon' || $slot === 'armor')) {
      $sql .= " AND (type = 28 OR CONVERT(locale_name USING latin5) LIKE '%+9')";
    }
    $sql .= ' ORDER BY vnum ASC LIMIT 120';
    $out = [];
    foreach ($db->query($sql, $binds)->getResult() as $r) $out[] = $this->ItemView($r);
    return $out;
  }

  public function ItemAllowed(int $vnum, string $slot, int $job, int $sex, $db): bool
  {
    $cond = $this->SlotSql($slot);
    if ($slot === 'weapon') $cond = '(' . $cond . ' OR ' . $this->SlotSql('weaponcos') . ')'; // eski kayitlar
    if ($slot === 'armor') $cond = '(' . $cond . ' OR ' . $this->SlotSql('armorcos') . ')';
    $row = $db->query('SELECT 1 AS ok FROM item_proto WHERE vnum = ? AND ' . $cond
      . ' AND (antiflag & ' . $this->AntiMask($job, $sex) . ') = 0', [$vnum])->getRow();
    return (bool) $row;
  }

  /**
   * Binek / pet listesi: muhur esyalarinin cagirdigi canavarlar (value0) + bilinen at ve pet araliklari.
   * @return array<int,array{vnum:int,name:string}>
   */
  private function MobCatalog(string $kind, $db): array
  {
    $itemSql = $kind === 'mount' ? '(i.type = 28 AND i.subtype = 4)' : '(i.type = 16 AND i.subtype = 35)';
    $range = $kind === 'mount' ? 'm.vnum BETWEEN 20101 AND 20125' : '(m.vnum BETWEEN 34001 AND 34999 AND m.type = 1)';
    $out = [];
    $rows = $db->query("SELECT m.vnum, i.locale_name FROM item_proto i JOIN mob_proto m ON m.vnum = i.value0
      WHERE {$itemSql}" . ($kind === 'pet' ? ' AND m.type = 1' : '') . ' ORDER BY m.vnum, i.vnum')->getResult();
    foreach ($rows as $r) {
      $v = (int) $r->vnum;
      if (!isset($out[$v])) $out[$v] = ['vnum' => $v, 'name' => $this->ToUtf8($r->locale_name)];
    }
    foreach ($db->query("SELECT m.vnum, m.locale_name FROM mob_proto m WHERE {$range} ORDER BY m.vnum")->getResult() as $r) {
      $v = (int) $r->vnum;
      if (!isset($out[$v])) $out[$v] = ['vnum' => $v, 'name' => $this->ToUtf8($r->locale_name)];
    }
    ksort($out);
    return $out;
  }

  public function SearchMobs(string $kind, string $q, $db): array
  {
    $q = mb_strtolower(trim($q), 'UTF-8');
    $out = [];
    foreach ($this->MobCatalog($kind, $db) as $m) {
      if ($q === '' || strpos((string) $m['vnum'], $q) === 0 || mb_strpos(mb_strtolower($m['name'], 'UTF-8'), $q) !== false) {
        $out[] = $m;
      }
    }
    // listede olmayan ama sunucuda tanimli vnum elle yazilabilir
    if (ctype_digit($q) && $this->MobAllowed((int) $q, $kind, $db) && !in_array((int) $q, array_column($out, 'vnum'), true)) {
      $names = $this->MobNames([(int) $q], $db);
      array_unshift($out, ['vnum' => (int) $q, 'name' => $names[(int) $q] ?? 'vnum ' . $q]);
    }
    return array_slice($out, 0, 150);
  }

  /** Pet yalniz NPC tipinde olabilir (oyun tarafi da ayni kurali uygular) */
  public function MobAllowed(int $vnum, string $kind, $db): bool
  {
    $sql = 'SELECT 1 AS ok FROM mob_proto WHERE vnum = ?' . ($kind === 'pet' ? ' AND type = 1' : '');
    return (bool) $db->query($sql, [$vnum])->getRow();
  }

  /** vnum => gorunen ad (muhur esyasinin adi varsa o) */
  public function MobNames(array $vnums, $db): array
  {
    $vnums = array_values(array_filter(array_map('intval', $vnums)));
    if (!$vnums) return [];
    $in = implode(',', $vnums);
    $out = [];
    foreach ($db->query("SELECT vnum, locale_name FROM mob_proto WHERE vnum IN ({$in})")->getResult() as $r) {
      $out[(int) $r->vnum] = $this->ToUtf8($r->locale_name);
    }
    $rows = $db->query("SELECT value0, locale_name FROM item_proto WHERE value0 IN ({$in})
      AND ((type = 28 AND subtype = 4) OR (type = 16 AND subtype = 35)) ORDER BY vnum DESC")->getResult();
    foreach ($rows as $r) $out[(int) $r->value0] = $this->ToUtf8($r->locale_name);
    return $out;
  }

  public function InPlaza(int $map, int $x, int $y): bool
  {
    if (!isset(self::PLAZAS[$map])) return false;
    [$cx, $cy] = self::PLAZAS[$map];
    return ($x - $cx) ** 2 + ($y - $cy) ** 2 <= self::PLAZA_RADIUS ** 2;
  }

  /** Bayragin 1. koy meydaninda rastgele tezgah noktasi: [harita, x, y] */
  public function PlazaSpot(int $empire): array
  {
    $map = self::EMPIRE_VILLAGE[$empire] ?? 1;
    [$cx, $cy] = self::PLAZAS[$map];
    $angle = deg2rad(random_int(0, 359));
    $r = random_int(6, 30);
    return [$map, $cx + (int) round(sin($angle) * $r), $cy + (int) round(cos($angle) * $r)];
  }

  /** Nick baska bir botta ya da gercek bir karakterde var mi */
  public function NameError(string $latinName, int $id, $db): ?string
  {
    if ($db->query('SELECT 1 AS n FROM panel_bot WHERE name = ? AND id <> ?', [$latinName, $id])->getRow()) {
      return 'Bu nick başka bir botta kullanılıyor';
    }
    if ($db->query('SELECT 1 AS n FROM player WHERE name = ? LIMIT 1', [$latinName])->getRow()) {
      return 'Bu nick gerçek bir oyuncu karakterine ait';
    }
    return null;
  }

  public function EnabledCount(int $channel, int $exceptId, $db): int
  {
    return (int) $db->query('SELECT COUNT(*) AS c FROM panel_bot WHERE enabled = 1 AND channel = ? AND id <> ?',
      [$channel, $exceptId])->getRow()->c;
  }

  public function Save(array $data, int $id, $db): int
  {
    if ($id > 0) {
      $db->table('panel_bot')->where('id', $id)->update($data);
      return $id;
    }
    $db->table('panel_bot')->insert($data);
    return (int) $db->insertID();
  }

  /** Botun tum ayarlarini yeni nickle kopyalar */
  public function Copy(array $source, string $latinName, int $enabled, $db): int
  {
    unset($source['id'], $source['updated_at']);
    $source['name'] = $latinName;
    $source['enabled'] = $enabled;
    // ust uste durmasinlar
    if ((int) $source['x'] || (int) $source['y']) {
      $source['x'] = max(1, (int) $source['x'] + random_int(2, 5) * (random_int(0, 1) ? 1 : -1));
      $source['y'] = max(1, (int) $source['y'] + random_int(2, 5) * (random_int(0, 1) ? 1 : -1));
    }
    $db->table('panel_bot')->insert($source);
    return (int) $db->insertID();
  }

  /** Tum botlari acar (kanal sinirina kadar) ya da kapatir; acik kalan ve atlanan sayisi */
  public function EnableAll(int $enabled, $db): array
  {
    if (!$enabled) {
      $db->query('UPDATE panel_bot SET enabled = 0 WHERE enabled <> 0');
      return ['changed' => $db->affectedRows(), 'skipped' => 0];
    }
    $changed = 0;
    $skipped = 0;
    $count = [];
    foreach ($db->query('SELECT channel, COUNT(*) AS c FROM panel_bot WHERE enabled = 1 GROUP BY channel')->getResult() as $r) {
      $count[(int) $r->channel] = (int) $r->c;
    }
    foreach ($db->query('SELECT id, channel FROM panel_bot WHERE enabled = 0 ORDER BY id')->getResult() as $r) {
      $ch = (int) $r->channel;
      if (($count[$ch] ?? 0) >= self::MAX_PER_CHANNEL) { $skipped++; continue; }
      $db->query('UPDATE panel_bot SET enabled = 1 WHERE id = ?', [(int) $r->id]);
      $count[$ch] = ($count[$ch] ?? 0) + 1;
      $changed++;
    }
    return ['changed' => $changed, 'skipped' => $skipped];
  }

  public function SetActionAll(int $action, $db): int
  {
    $db->query('UPDATE panel_bot SET action = ?, action_target = 0', [$action]);
    return (int) $db->query('SELECT COUNT(*) AS c FROM panel_bot')->getRow()->c;
  }

  public function Delete(int $id, $db): void
  {
    $db->table('panel_bot')->where('id', $id)->delete();
    $this->ShopTable($db);
    $db->table('panel_bot_shopitem')->where('bot_id', $id)->delete();
  }

  /* ---------- pazar esyalari (oyun sunucusu bu tabloyu canli okur) ---------- */

  public function ShopTable($db): void
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_bot_shopitem (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      bot_id INT UNSIGNED NOT NULL,
      pos INT UNSIGNED NOT NULL DEFAULT 0,
      vnum INT UNSIGNED NOT NULL,
      item_count INT UNSIGNED NOT NULL DEFAULT 1,
      price BIGINT UNSIGNED NOT NULL DEFAULT 1,
      stock INT UNSIGNED NOT NULL DEFAULT 1,
      sold INT UNSIGNED NOT NULL DEFAULT 0,
      KEY idx_bot (bot_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
  }

  public function ShopList(int $botId, $db): array
  {
    $rows = $db->query('SELECT s.id, s.vnum, s.item_count, s.price, s.stock, s.sold, p.locale_name
      FROM panel_bot_shopitem s LEFT JOIN item_proto p ON p.vnum = s.vnum
      WHERE s.bot_id = ? ORDER BY s.pos, s.id', [$botId])->getResult();
    $out = [];
    foreach ($rows as $r) {
      $out[] = [
        'id' => (int) $r->id, 'vnum' => (int) $r->vnum, 'count' => (int) $r->item_count,
        'price' => (string) $r->price, 'stock' => (int) $r->stock, 'sold' => (int) $r->sold,
        'name' => $r->locale_name !== null ? $this->ToUtf8($r->locale_name) : ('#' . $r->vnum),
        'icon' => model('Baslangic_model')->ItemIconUrl((int) $r->vnum),
      ];
    }
    return $out;
  }

  /** Gelen satirlari kaydeder: id'li satir guncellenir (satis sayaci korunur), id'siz eklenir, listede olmayan silinir. */
  public function ShopSave(int $botId, array $rows, $db): void
  {
    $keep = [];
    $pos = 0;
    foreach ($rows as $r) {
      $pos++;
      $id = (int) ($r['id'] ?? 0);
      $vals = [(int) $r['vnum'], (int) $r['count'], (string) (int) $r['price'], (int) $r['stock'], $pos];
      if ($id > 0 && $db->query('SELECT 1 AS ok FROM panel_bot_shopitem WHERE id = ? AND bot_id = ?', [$id, $botId])->getRow()) {
        $db->query('UPDATE panel_bot_shopitem SET vnum = ?, item_count = ?, price = ?, stock = ?, pos = ? WHERE id = ?', array_merge($vals, [$id]));
        $keep[] = $id;
      } else {
        $db->query('INSERT INTO panel_bot_shopitem (bot_id, vnum, item_count, price, stock, pos) VALUES (?, ?, ?, ?, ?, ?)', array_merge([$botId], $vals));
        $keep[] = (int) $db->insertID();
      }
    }
    if ($keep) $db->query('DELETE FROM panel_bot_shopitem WHERE bot_id = ? AND id NOT IN (' . implode(',', array_map('intval', $keep)) . ')', [$botId]);
    else $db->query('DELETE FROM panel_bot_shopitem WHERE bot_id = ?', [$botId]);
  }

  public function ShopSearch(string $q, $db): array
  {
    $q = trim($q);
    if ($q === '') return [];
    $like = '%' . $this->ToLatin($q) . '%';
    if (ctype_digit($q)) {
      $rows = $db->query('SELECT vnum, locale_name, type, subtype, antiflag FROM item_proto WHERE vnum = ? OR CONVERT(locale_name USING latin5) LIKE ? ORDER BY vnum LIMIT 60', [(int) $q, $like])->getResult();
    } else {
      $rows = $db->query('SELECT vnum, locale_name, type, subtype, antiflag FROM item_proto WHERE CONVERT(locale_name USING latin5) LIKE ? ORDER BY vnum LIMIT 60', [$like])->getResult();
    }
    $out = [];
    foreach ($rows as $r) $out[] = $this->ItemView($r);
    return $out;
  }

  public function ItemExists(int $vnum, $db): bool
  {
    return (bool) $db->query('SELECT 1 AS ok FROM item_proto WHERE vnum = ?', [$vnum])->getRow();
  }

  /* ---------- sohbet satirlari: sunucudaki bot_player_chat.txt (kontrol API) ---------- */

  public function ChatGet(): array
  {
    return $this->Api('GET', '/botchat_get');
  }

  public function ChatSave(array $payload): array
  {
    return $this->Api('POST', '/botchat_save', json_encode($payload, JSON_UNESCAPED_UNICODE));
  }

  private function Api(string $method, string $path, ?string $body = null): array
  {
    if (!defined('SERVER_CONTROL_URL') || !defined('SERVER_CONTROL_TOKEN')) {
      return ['ok' => false, 'error' => 'Settings.php içinde sunucu kontrol API ayarı yok'];
    }
    $url = parse_url(SERVER_CONTROL_URL);
    $host = $url['host'] ?? '';
    $port = (int) ($url['port'] ?? 19501);
    $fp = @fsockopen($host, $port, $errno, $errstr, 4);
    if (!$fp) return ['ok' => false, 'error' => "Sunucu kontrol API'sine bağlanılamadı ($host:$port)"];
    stream_set_timeout($fp, 15);
    $request = "{$method} {$path} HTTP/1.0\r\nHost: {$host}\r\nX-Control-Token: " . SERVER_CONTROL_TOKEN . "\r\nConnection: close\r\n";
    if ($body !== null) {
      $request .= "Content-Type: application/json; charset=utf-8\r\nContent-Length: " . strlen($body) . "\r\n";
    }
    fwrite($fp, $request . "\r\n" . (string) $body);
    $raw = stream_get_contents($fp, 4 * 1024 * 1024);
    fclose($fp);
    $pos = is_string($raw) ? strpos($raw, "\r\n\r\n") : false;
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) return ['ok' => false, 'error' => 'Sunucu kontrol API yanıtı okunamadı'];
    if (empty($json['ok']) && ($json['error'] ?? '') === 'unknown action') {
      $json['error'] = 'Sunucu kontrol API eski sürümde; sohbet uçları yüklü değil';
    }
    return $json;
  }

  /**
   * Haritalar Harita Yönetimi'nin kullandığı kontrol API'sinden gelir
   * (Türkçe ad, görsel, boyut ve haritayı çalıştıran core'lar).
   */
  public function Maps(): array
  {
    $res = model('HaritaYonetimi_model')->Liste();
    if (empty($res['ok'])) return ['ok' => false, 'error' => $res['error'] ?? 'Harita listesi alınamadı', 'maps' => []];
    $maps = [];
    foreach ($res['maps'] as $m) {
      if (($m['index'] ?? null) === null) continue;
      $maps[] = [
        'index' => (int) $m['index'],
        'title' => $m['title'] ?: $m['name'],
        'width' => (int) $m['width'], 'height' => (int) $m['height'],
        'image' => $m['image'] ?? null,
        'cores' => array_values($m['cores'] ?? []),
      ];
    }
    return ['ok' => true, 'maps' => $maps];
  }
}
