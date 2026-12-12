<?php
namespace App\Models;

use CodeIgniter\Model;

class Baslangic_model extends Model
{
  /** channel1/game99 CONFIG MAX_LEVEL=99; HORSE_MAX_LEVEL=30; CONFIG YANG_MAX */
  const MAX_LEVEL = 99;
  const MAX_HORSE = 30;
  const MAX_YANG = 1999999999;
  const MAX_EP = 100000000;

  /** horse_level => etiket. 1-10 Acemi, 11-20 Zirhli, 21-30 Asker */
  const HORSE_STARTS = [0 => 'Yok', 1 => 'Acemi At', 11 => 'Zırhlı At', 21 => 'Asker At'];
  /** Oyuncunun grubu belli olunca 6 sinif becerisinin acilacagi seviye. SKILL_MAX_LEVEL=40, Sage Master yok */
  const SKILL_GRADES = [0 => 'Normal', 20 => 'Master (M1)', 30 => 'Grand Master (G1)', 40 => 'Perfect Master (P)'];
  const PASSIVE_GRADES = [0 => '0', 20 => 'M1', 30 => 'G1', 40 => 'P (Max)'];
  const PASSIVES = [
    'combo'        => ['name' => 'Kombo', 'vnums' => [122], 'levels' => [0 => '0', 1 => '1', 2 => '2 (Max)']],
    'leadership'   => ['name' => 'Liderlik', 'vnums' => [121], 'levels' => self::PASSIVE_GRADES],
    'mining'       => ['name' => 'Madencilik', 'vnums' => [124], 'levels' => self::PASSIVE_GRADES],
    'polymorph'    => ['name' => 'Dönüşüm', 'vnums' => [129], 'levels' => self::PASSIVE_GRADES],
    'language'     => ['name' => 'Lisan (3 bayrak)', 'vnums' => [126, 127, 128], 'levels' => [0 => '0', 20 => 'M1 (Max)']],
    'horse_summon' => ['name' => 'At Çağırma', 'vnums' => [131], 'levels' => [0 => '0', 10 => '10 (Max)']],
  ];
  /** panel job => skill grubu => [ilk vnum, son vnum] */
  const CLASS_SKILL_RANGES = [
    1 => [1 => [1, 6],     2 => [16, 21]],
    2 => [1 => [31, 36],   2 => [46, 51]],
    3 => [1 => [61, 66],   2 => [76, 81]],
    4 => [1 => [91, 96],   2 => [106, 111]],
    5 => [1 => [170, 175]],
  ];

  /** Yayinlanan (oyunun okudugu) tablolarda tasinan kolonlar */
  const JOB_COLS = 'job, start_level, start_yang, start_gold, horse_level, skill_group, skill_grade';
  const SKILL_COLS = 'id, job, skill_vnum, skill_level';
  const ITEM_COLS = 'id, job, vnum, `count`, auto_equip, socket0, socket1, socket2, attrtype0, attrvalue0, attrtype1, attrvalue1, attrtype2, attrvalue2, attrtype3, attrvalue3, attrtype4, attrvalue4, attrtype5, attrvalue5, attrtype6, attrvalue6, status, note';

  private static $tablesReady = false;

  /** Otomatik kusanilabilen item_proto tipleri: silah, zirh/taki, yuzuk, kemer (item_length.h; oyundaki item.equip ile ayni) */
  const EQUIP_TYPES = [1, 2, 33, 34];
  const COSTUME_TYPE = 28;
  const COSTUME_MOUNT = 4; // binek: otomatik kusanilmaz
  const EQUIP_UYARI = 'Otomatik kuşan yalnızca silah, zırh, takı ve kostümler için kullanılabilir (binek hariç).';

  public static function IsEquipType($type, $subtype): bool
  {
    if ((int)$type === self::COSTUME_TYPE) return (int)$subtype !== self::COSTUME_MOUNT;
    return in_array((int)$type, self::EQUIP_TYPES, true);
  }

  public function CanAutoEquip($vnum, $db): bool
  {
    $p = $this->ItemProtoKontrol($vnum, $db);
    return $p && self::IsEquipType($p->type, $p->subtype);
  }

  public function EnsureTables($db)
  {
    if (self::$tablesReady) return;

    $db->query("CREATE TABLE IF NOT EXISTS panel_start_settings (
      id INT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
      start_level INT UNSIGNED NOT NULL DEFAULT 1,
      start_gold BIGINT NOT NULL DEFAULT 0,
      start_yang BIGINT NOT NULL DEFAULT 0,
      give_horse TINYINT(1) NOT NULL DEFAULT 0,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    $db->query("CREATE TABLE IF NOT EXISTS panel_start_job (
      job TINYINT UNSIGNED NOT NULL PRIMARY KEY,
      start_level INT UNSIGNED NOT NULL DEFAULT 1,
      start_yang BIGINT NOT NULL DEFAULT 0,
      start_gold BIGINT NOT NULL DEFAULT 0,
      start_gaya BIGINT NOT NULL DEFAULT 0,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    $db->query("CREATE TABLE IF NOT EXISTS panel_start_item (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      job TINYINT UNSIGNED NOT NULL DEFAULT 0,
      vnum INT UNSIGNED NOT NULL,
      count INT UNSIGNED NOT NULL DEFAULT 1,
      auto_equip TINYINT(1) NOT NULL DEFAULT 0,
      socket0 INT NOT NULL DEFAULT 0,
      socket1 INT NOT NULL DEFAULT 0,
      socket2 INT NOT NULL DEFAULT 0,
      attrtype0 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue0 SMALLINT NOT NULL DEFAULT 0,
      attrtype1 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue1 SMALLINT NOT NULL DEFAULT 0,
      attrtype2 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue2 SMALLINT NOT NULL DEFAULT 0,
      attrtype3 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue3 SMALLINT NOT NULL DEFAULT 0,
      attrtype4 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue4 SMALLINT NOT NULL DEFAULT 0,
      attrtype5 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue5 SMALLINT NOT NULL DEFAULT 0,
      attrtype6 TINYINT UNSIGNED NOT NULL DEFAULT 0,
      attrvalue6 SMALLINT NOT NULL DEFAULT 0,
      status TINYINT(1) NOT NULL DEFAULT 1,
      note VARCHAR(64) NOT NULL DEFAULT '',
      KEY idx_job_status (job, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    // eski tablolara eksik kolonlar
    try {
      $c = $db->query("SHOW COLUMNS FROM panel_start_item LIKE 'auto_equip'")->getResult();
      if (!$c) {
        $db->query("ALTER TABLE panel_start_item ADD COLUMN auto_equip TINYINT(1) NOT NULL DEFAULT 0 AFTER `count`");
      }
    } catch (\Throwable $e) {}
    for ($i = 0; $i <= 6; $i++) {
      try {
        $c = $db->query("SHOW COLUMNS FROM panel_start_item LIKE 'attrtype{$i}'")->getResult();
        if (!$c) {
          $db->query("ALTER TABLE panel_start_item ADD COLUMN attrtype{$i} TINYINT UNSIGNED NOT NULL DEFAULT 0");
          $db->query("ALTER TABLE panel_start_item ADD COLUMN attrvalue{$i} SMALLINT NOT NULL DEFAULT 0");
        }
      } catch (\Throwable $e) {}
    }
    try {
      $c = $db->query("SHOW COLUMNS FROM panel_start_job LIKE 'start_gaya'")->getResult();
      if (!$c) {
        $db->query("ALTER TABLE panel_start_job ADD COLUMN start_gaya BIGINT NOT NULL DEFAULT 0 AFTER start_gold");
      }
    } catch (\Throwable $e) {}
    try {
      $c = $db->query("SHOW COLUMNS FROM panel_start_settings LIKE 'start_gaya'")->getResult();
      if (!$c) {
        $db->query("ALTER TABLE panel_start_settings ADD COLUMN start_gaya BIGINT NOT NULL DEFAULT 0 AFTER start_yang");
      }
    } catch (\Throwable $e) {}

    $row = $db->table('panel_start_settings')->where('id', 1)->get()->getRow();
    if (!$row) {
      $db->table('panel_start_settings')->insert([
        'id' => 1, 'start_level' => 1, 'start_gold' => 0, 'start_yang' => 0, 'give_horse' => 0,
      ]);
    }

    foreach (['horse_level', 'skill_group'] as $col) {
      if (!$db->query("SHOW COLUMNS FROM panel_start_job LIKE '{$col}'")->getResult()) {
        $db->query("ALTER TABLE panel_start_job ADD COLUMN {$col} TINYINT UNSIGNED NOT NULL DEFAULT 0");
      }
    }

    foreach ([1,2,3,4,5] as $j) {
      $jr = $db->table('panel_start_job')->where('job', $j)->get()->getRow();
      if (!$jr) {
        $db->table('panel_start_job')->insert([
          'job' => $j, 'start_level' => 1, 'start_yang' => 0, 'start_gold' => 0, 'start_gaya' => 0,
        ]);
      }
    }

    $db->query("CREATE TABLE IF NOT EXISTS panel_start_skill (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      job TINYINT UNSIGNED NOT NULL DEFAULT 0,
      skill_vnum SMALLINT UNSIGNED NOT NULL,
      skill_level TINYINT UNSIGNED NOT NULL DEFAULT 1,
      UNIQUE KEY uq_job_skill (job, skill_vnum)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    // Oyundaki quest (give_basic_weapon) YALNIZCA bu _live_ tablolarini okur
    foreach (['job', 'item', 'skill'] as $t) {
      $db->query("CREATE TABLE IF NOT EXISTS panel_start_live_{$t} LIKE panel_start_{$t}");
    }
    $db->query("CREATE TABLE IF NOT EXISTS panel_start_live_meta (
      id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
      published_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");

    foreach (['panel_start_job', 'panel_start_live_job'] as $table) {
      if (!$db->query("SHOW COLUMNS FROM {$table} LIKE 'skill_grade'")->getResult()) {
        $db->query("ALTER TABLE {$table} ADD COLUMN skill_grade TINYINT UNSIGNED NOT NULL DEFAULT 0");
      }
    }

    self::$tablesReady = true;
  }

  /** Taslagi tek islemde (transaction) oyunun okudugu tablolara kopyalar */
  public function Publish($db): bool
  {
    $this->EnsureTables($db);
    $db->transStart();
    foreach (['job' => self::JOB_COLS, 'item' => self::ITEM_COLS, 'skill' => self::SKILL_COLS] as $t => $cols) {
      $db->query("DELETE FROM panel_start_live_{$t}");
      $db->query("INSERT INTO panel_start_live_{$t} ({$cols}) SELECT {$cols} FROM panel_start_{$t}");
    }
    $db->query("REPLACE INTO panel_start_live_meta (id, published_at) VALUES (1, NOW())");
    $db->transComplete();
    return $db->transStatus() !== false;
  }

  public function PublishedAt($db): string
  {
    $this->EnsureTables($db);
    $row = $db->table('panel_start_live_meta')->where('id', 1)->get()->getRow();
    return $row ? (string)$row->published_at : '';
  }

  /** Panelde yapilip henuz sunucuya gonderilmemis degisiklik var mi? */
  public function HasPendingChanges($db): bool
  {
    $this->EnsureTables($db);
    if ($this->PublishedAt($db) === '') return true;
    foreach (['job' => self::JOB_COLS, 'item' => self::ITEM_COLS, 'skill' => self::SKILL_COLS] as $t => $cols) {
      $order = $t === 'job' ? 'job' : 'id';
      $a = $db->query("SELECT {$cols} FROM panel_start_{$t} ORDER BY {$order}")->getResultArray();
      $b = $db->query("SELECT {$cols} FROM panel_start_live_{$t} ORDER BY {$order}")->getResultArray();
      if (serialize($a) !== serialize($b)) return true;
    }
    return false;
  }

  /**
   * Skill listesi: vnum => ['name'=>..., 'job'=>0 (herkes) | 1..5, 'group'=>0 | 1 | 2]
   * Pasif skill numaralari game/src/skill.h ile ayni; sinif skill adlari skill_proto'dan.
   */
  public function SkillCatalog($db): array
  {
    $list = [];
    $passive = [
      121 => 'Liderlik', 122 => 'Kombo', 124 => 'Madencilik',
      126 => 'Shinsoo dili', 127 => 'Chunjo dili', 128 => 'Jinno dili',
      129 => 'Dönüşüm (polimorf)', 130 => 'At binme', 131 => 'At çağırma',
      137 => 'At becerisi 137', 138 => 'At becerisi 138',
      139 => 'At becerisi 139', 140 => 'At becerisi 140',
    ];
    foreach ($passive as $v => $n) {
      $list[$v] = ['name' => $n, 'job' => 0, 'group' => 0];
    }
    $rows = $db->query('SELECT dwVnum, szName FROM skill_proto ORDER BY dwVnum')->getResult();
    foreach ($rows as $r) {
      $v = (int)$r->dwVnum;
      foreach (self::CLASS_SKILL_RANGES as $job => $groups) {
        foreach ($groups as $group => $g) {
          if ($v >= $g[0] && $v <= $g[1]) {
            $name = (string)@mb_convert_encoding($r->szName, 'UTF-8', 'ISO-8859-9');
            $list[$v] = ['name' => $name, 'job' => $job, 'group' => $group];
          }
        }
      }
    }
    return $list;
  }

  /** vnum => seviye (yalnizca kayitli satirlar) */
  private function SkillLevels($job, $db): array
  {
    $out = [];
    foreach ($this->GetSkills($job, $db) as $s) {
      $out[(int)$s->skill_vnum] = (int)$s->skill_level;
    }
    return $out;
  }

  /** Yeni karakterin alacagi pasifler: sinif satiri, yoksa ortak (job=0) satir */
  public function GetPassives($job, $db): array
  {
    $shared = $this->SkillLevels(0, $db);
    $own = $this->SkillLevels($job, $db);
    $out = [];
    foreach (self::PASSIVES as $key => $p) {
      $max = 0;
      foreach ($p['vnums'] as $v) $max = max($max, $own[$v] ?? $shared[$v] ?? 0);
      $out[$key] = 0;
      foreach (array_keys($p['levels']) as $lv) {
        if ($lv <= $max) $out[$key] = $lv;
      }
    }
    return $out;
  }

  /** Pasifleri panel_start_skill satirlarina yazar; degismeyen secenege dokunmaz */
  public function SavePassives($job, array $passives, $db)
  {
    $shared = $this->SkillLevels(0, $db);
    $own = $this->SkillLevels($job, $db);
    $current = $this->GetPassives($job, $db);
    foreach (self::PASSIVES as $key => $p) {
      if (!isset($passives[$key])) continue;
      $levels = [];
      foreach ($p['vnums'] as $v) $levels[$own[$v] ?? $shared[$v] ?? 0] = true;
      // 3 dil birbirinden farkliysa secim ayni gorunse de hepsi esitlenir
      if ($passives[$key] === $current[$key] && count($levels) === 1) continue;
      foreach ($p['vnums'] as $v) {
        // Ortak satirla ayniysa sinif satirina gerek yok; 0 da ortak degeri ezmek icin yazilir
        if (($shared[$v] ?? 0) === $passives[$key]) {
          $db->table('panel_start_skill')->where('job', (int)$job)->where('skill_vnum', $v)->delete();
        } else {
          $this->SaveSkill($job, $v, $passives[$key], $db);
        }
      }
    }
  }

  public function GetSkills($job, $db): array
  {
    $this->EnsureTables($db);
    return $db->table('panel_start_skill')->where('job', (int)$job)->orderBy('skill_vnum', 'ASC')->get()->getResult();
  }

  /** Ayni job+skill varsa seviyesi guncellenir */
  public function SaveSkill($job, $vnum, $level, $db): int
  {
    $this->EnsureTables($db);
    $db->query(
      'INSERT INTO panel_start_skill (job, skill_vnum, skill_level) VALUES (?,?,?) ON DUPLICATE KEY UPDATE skill_level = VALUES(skill_level)',
      [(int)$job, (int)$vnum, (int)$level]
    );
    $row = $db->table('panel_start_skill')->where('job', (int)$job)->where('skill_vnum', (int)$vnum)->get()->getRow();
    return (int)($row->id ?? 0);
  }

  public function DeleteSkill($id, $db)
  {
    return $db->table('panel_start_skill')->where('id', (int)$id)->delete();
  }

  /** Panel grup atiyorsa elle eklenen sinif skill'leri o gruptan olmali; hata metinleri doner */
  public function ValidateDraft($db): array
  {
    $errors = [];
    $catalog = $this->SkillCatalog($db);
    $jobs = $this->JobMeta();
    foreach ([1,2,3,4,5] as $j) {
      $group = (int)($this->GetJobSettings($j, $db)->skill_group ?? 0);
      foreach ($this->GetSkills($j, $db) as $s) {
        $c = $catalog[(int)$s->skill_vnum] ?? null;
        if ($group > 0 && $c && $c['job'] === $j && $c['group'] !== $group) {
          $errors[] = $jobs[$j]['tr'].': "'.$c['name'].'" için Genel sekmesinde Skill Grubu '.$c['group'].' seçilmeli';
          break;
        }
      }
    }
    return $errors;
  }

  public function JobMeta()
  {
    return [
      0 => ['tr' => 'Genel başlangıç eşyaları', 'en' => 'ALL CLASSES', 'img' => 'general', 'shared' => true],
      1 => ['tr' => 'Savaşçı', 'en' => 'WARRIOR', 'img' => 'warrior', 'shared' => false],
      2 => ['tr' => 'Ninja',   'en' => 'NINJA',   'img' => 'assassin', 'shared' => false],
      3 => ['tr' => 'Sura',    'en' => 'SURA',    'img' => 'sura', 'shared' => false],
      4 => ['tr' => 'Şaman',   'en' => 'SHAMAN',  'img' => 'shaman', 'shared' => false],
      5 => ['tr' => 'Lycan',   'en' => 'LYCAN',   'img' => 'lycan', 'shared' => false],
    ];
  }

  public function JobNames()
  {
    $o = [];
    foreach ($this->JobMeta() as $k => $v) {
      $o[$k] = $v['tr'];
    }
    return $o;
  }

  /**
   * Metin2 length.h APPLY_* sirasi (standart).
   * Onceki listede 39 = Ortalama hasar YANLISTI → aslinda REFLECT_MELEE.
   * Ortalama hasar = 72 (NORMAL_HIT_DAMAGE_BONUS).
   */
  public function ApplyTypes()
  {
    return [
      0 => 'Yok',
      1 => 'Max HP',
      2 => 'Max SP',
      3 => 'Can (CON)',
      4 => 'Zeka (INT)',
      5 => 'Güç (STR)',
      6 => 'Çeviklik (DEX)',
      7 => 'Saldırı hızı',
      8 => 'Hareket hızı',
      9 => 'Büyü hızı',
      10 => 'HP yenileme',
      11 => 'SP yenileme',
      12 => 'Zehirleme şansı',
      13 => 'Sersemletme şansı',
      14 => 'Yavaşlatma şansı',
      15 => 'Kritik şansı',
      16 => 'Delici vuruş şansı',
      17 => 'Yarı insanlara karşı hasar',
      18 => 'Hayvanlara karşı hasar',
      19 => 'Orc\'lara karşı hasar',
      20 => 'Mistiklere karşı hasar',
      21 => 'Ölümsüzlere karşı hasar',
      22 => 'Şeytanlara karşı hasar',
      23 => 'HP çalma',
      24 => 'SP çalma',
      25 => 'SP yakma şansı',
      26 => 'Hasar alınca SP yenileme',
      27 => 'Blok',
      28 => 'Kaçınma (dodge)',
      29 => 'Kılıç savunması',
      30 => 'İki el savunması',
      31 => 'Hançer savunması',
      32 => 'Çan savunması',
      33 => 'Yelpaze savunması',
      34 => 'Ok savunması',
      35 => 'Ateş direnci',
      36 => 'Şimşek direnci',
      37 => 'Büyü direnci',
      38 => 'Rüzgar direnci',
      39 => 'Yakın dövüş yansıtma',
      40 => 'Lanet yansıtma',
      41 => 'Zehir azaltma',
      42 => 'Öldürünce SP yenileme',
      43 => 'EXP 2x şansı',
      44 => 'Yang 2x şansı',
      45 => 'Eşya düşürme şansı',
      46 => 'İksir etkisi',
      47 => 'Öldürünce HP yenileme',
      48 => 'Sersemlemeye bağışıklık',
      49 => 'Yavaşlamaya bağışıklık',
      50 => 'Düşmeye bağışıklık',
      52 => 'Ok menzili',
      53 => 'Saldırı değeri',
      54 => 'Savunma değeri',
      55 => 'Büyü saldırı değeri',
      56 => 'Büyü savunma değeri',
      57 => 'Lanet şansı',
      58 => 'Max dayanıklılık',
      59 => 'Savaşçıya karşı hasar',
      60 => 'Ninjaya karşı hasar',
      61 => 'Suraya karşı hasar',
      62 => 'Şamana karşı hasar',
      63 => 'Canavarlara karşı hasar',
      64 => 'Saldırı bonusu (mall)',
      65 => 'Savunma bonusu (mall)',
      66 => 'EXP bonusu (mall)',
      67 => 'Eşya bonusu (mall)',
      68 => 'Yang bonusu (mall)',
      69 => 'Max HP %',
      70 => 'Max SP %',
      71 => 'Beceri hasarı',
      72 => 'Ortalama hasar (normal vuruş)',
      73 => 'Beceri savunması',
      74 => 'Ortalama savunma (normal vuruş)',
      76 => 'PC\'ye karşı hasar',
      77 => 'Boss\'a karşı hasar',
      78 => 'Element (ateş)',
      79 => 'Element (buz)',
      80 => 'Element (elektrik)',
      81 => 'Element (rüzgar)',
      82 => 'Element (toprak)',
      83 => 'Element (karanlık)',
      84 => 'Element (ışık)',
      85 => 'Resist (insan)',
      87 => 'Resist (ates)',
      90 => 'Resist (rüzgar)',
      91 => 'Resist (toprak)',
      92 => 'Resist (karanlık)',
      93 => 'Resist (ışık)',
    ];
  }

  public function GetSettings($db)
  {
    $this->EnsureTables($db);
    return $db->table('panel_start_settings')->where('id', 1)->get()->getRow();
  }

  public function GetJobSettings($job, $db)
  {
    $this->EnsureTables($db);
    $row = $db->table('panel_start_job')->where('job', (int)$job)->get()->getRow();
    if (!$row) {
      return (object)['job'=>(int)$job,'start_level'=>1,'start_yang'=>0,'start_gold'=>0,'start_gaya'=>0];
    }
    return $row;
  }

  public function SaveJobSettings($job, $data, $db)
  {
    $this->EnsureTables($db);
    $exists = $db->table('panel_start_job')->where('job', (int)$job)->get()->getRow();
    if ($exists) {
      return $db->table('panel_start_job')->where('job', (int)$job)->update($data);
    }
    $data['job'] = (int)$job;
    return $db->table('panel_start_job')->insert($data);
  }

  public function SaveSettings($data, $db)
  {
    $this->EnsureTables($db);
    return $db->table('panel_start_settings')->where('id', 1)->update($data);
  }

  public function GetByJob($job, $db)
  {
    $this->EnsureTables($db);
    // job=0 = Genel kart (tum siniflara); 1-4 = sadece o meslek
    return $db->table('panel_start_item')
      ->where('job', (int)$job)
      ->orderBy('id', 'ASC')
      ->get()->getResult();
  }

  /** Tek sorguda vnum -> locale_name (Index N+1 timeout onleme) */
  public function MapLocaleNames(array $vnums, $db): array
  {
    $vnums = array_values(array_unique(array_filter(array_map('intval', $vnums))));
    if (!$vnums) return [];
    $map = [];
    try {
      $rows = $db->table('item_proto')
        ->select('vnum, locale_name')
        ->whereIn('vnum', $vnums)
        ->get()->getResult();
      foreach ($rows as $r) {
        $name = '';
        if (isset($r->locale_name) && $r->locale_name !== '') {
          $name = (string)@mb_convert_encoding($r->locale_name, 'UTF-8', 'ISO-8859-9');
        }
        $map[(int)$r->vnum] = $name;
      }
    } catch (\Throwable $e) {}
    return $map;
  }

  /** Liste satirlari icin isim + ikon hazirla */
  public function EnrichItems(array $items, $db): array
  {
    if (!$items) return [];
    $vnums = [];
    foreach ($items as $it) {
      $vnums[] = (int)($it->vnum ?? 0);
      for ($s = 0; $s <= 2; $s++) {
        $sv = (int)($it->{'socket'.$s} ?? 0);
        if ($sv > 0) $vnums[] = $sv;
      }
    }
    $names = $this->MapLocaleNames($vnums, $db);
    $equip = [];
    $ids = array_values(array_unique(array_filter(array_map('intval', $vnums))));
    if ($ids) {
      foreach ($db->table('item_proto')->select('vnum, type, subtype')->whereIn('vnum', $ids)->get()->getResult() as $r) {
        if (self::IsEquipType($r->type, $r->subtype)) $equip[(int)$r->vnum] = true;
      }
    }
    foreach ($items as $it) {
      $v = (int)($it->vnum ?? 0);
      $it->can_equip = isset($equip[$v]);
      $it->name = $names[$v] ?? '';
      $it->icon = $this->ItemIconUrl($v);
      for ($s = 0; $s <= 2; $s++) {
        $sv = (int)($it->{'socket'.$s} ?? 0);
        $it->{'socket'.$s.'_name'} = ($sv > 0) ? ($names[$sv] ?? '') : '';
      }
    }
    return $items;
  }

  public function GetItem($id, $db)
  {
    return $db->table('panel_start_item')->where('id', (int)$id)->get()->getRow();
  }

  public function AddItem($data, $db)
  {
    $this->EnsureTables($db);
    return $db->table('panel_start_item')->insert($data);
  }

  public function UpdateItem($data, $id, $db)
  {
    return $db->table('panel_start_item')->where('id', (int)$id)->update($data);
  }

  public function DeleteItem($id, $db)
  {
    return $db->table('panel_start_item')->where('id', (int)$id)->delete();
  }

  public function ItemProtoKontrol($vnum, $db = null)
  {
    if ($db === null) {
      $db = \Config\Database::connect('metin2');
    }
    try {
      return $db->table('item_proto')->select('vnum, locale_name, type, subtype')->where('vnum', (int)$vnum)->get()->getRow();
    } catch (\Throwable $e) {
      return null;
    }
  }

  /** Silverius item_icon tablosu (panel DB) -> assets/img/icon/{file} */
  public function ItemIcon($vnum)
  {
    $vnum = (int)$vnum;
    if ($vnum <= 0) return null;
    try {
      if (function_exists('GetFileCache')) {
        $cached = GetFileCache('ItemIcon-'.$vnum);
        if ($cached) return $cached;
      }
      $db = \Config\Database::connect();
      $row = $db->table('item_icon')->where('vnum', $vnum)->get()->getRow();
      if (function_exists('CreateFileCache') && $row) {
        CreateFileCache('ItemIcon-'.$vnum, $row, 86400);
      }
      return $row;
    } catch (\Throwable $e) {
      return null;
    }
  }

  public function ItemIconUrl($vnum): string
  {
    $vnum = (int)$vnum;
    $row = $this->ItemIcon($vnum);
    $icon = '';
    if ($row && !empty($row->icon) && $row->icon !== '-' && $row->icon !== '.png') {
      // Esya ile ayni: alt klasor korunur (ornek weapon/dolunay.png)
      $icon = str_replace('\\', '/', trim((string)$row->icon));
      $icon = ltrim($icon, '/');
    }

    $candidates = [];
    if ($icon !== '') {
      $candidates[] = $icon;
      $base = basename($icon);
      if ($base !== '' && $base !== $icon) $candidates[] = $base;
    }
    // item_list yoksa / yanlis eslesmede yaygin yedekler
    $candidates[] = $vnum.'.png';
    $candidates[] = sprintf('%05d.png', $vnum);
    $candidates[] = sprintf('%05d_1.png', $vnum);

    $root = rtrim(defined('FCPATH') ? FCPATH : (ROOTPATH.'public'.DIRECTORY_SEPARATOR), '/\\').DIRECTORY_SEPARATOR;
    $iconRoot = $root.'assets'.DIRECTORY_SEPARATOR.'img'.DIRECTORY_SEPARATOR.'icon'.DIRECTORY_SEPARATOR;

    foreach (array_unique($candidates) as $c) {
      $c = str_replace(['../', '..\\'], '', $c);
      $full = $iconRoot.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $c);
      if (is_file($full)) {
        return base_url('assets/img/icon/'.str_replace('\\', '/', $c));
      }
    }

    // Dosya yoksa yine Esya gibi DB yolunu ver (onerror gizler)
    if ($icon !== '') {
      return base_url('assets/img/icon/'.str_replace('\\', '/', $icon));
    }
    return '';
  }

  public function SearchItemProto($q, $db, $limit = 40, $stoneOnly = false)
  {
    $q = trim((string)$q);
    // Tas listesi kesilmeden tamamen gelir; esya aramasi sinirli
    $limit = $stoneOnly ? 1000 : max(1, min(100, (int)$limit));

    $sql = 'SELECT vnum, locale_name, type, subtype FROM item_proto WHERE 1=1';
    $binds = [];

    if ($stoneOnly) {
      // Yalnizca type 10 = ITEM_METIN (oyunda bonus veren tas)
      $sql .= ' AND type = 10';
    }

    if ($q !== '') {
      // locale_name varbinary + latin5: arama metni ayni kodlamaya cevrilir, buyuk/kucuk harf TR kurallariyla
      $latin = (string)mb_convert_encoding($q, 'ISO-8859-9', 'UTF-8');
      if (ctype_digit($q)) {
        $sql .= ' AND (vnum = ? OR CONVERT(locale_name USING latin5) LIKE ?)';
        $binds[] = (int)$q;
      } else {
        $sql .= ' AND CONVERT(locale_name USING latin5) LIKE ?';
      }
      $binds[] = '%'.$latin.'%';
    }

    $sql .= ' ORDER BY vnum ASC LIMIT '.$limit;

    return $db->query($sql, $binds)->getResult();
  }
}
