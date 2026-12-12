<?php
namespace App\Libraries;

/**
 * Canavar Yonetim Merkezi yardimcilari: Turkce enum haritalari, bekleyen degisiklik (dirty)
 * tablosu ve alan listeleri. Sunucu tarafi karsiligi: baslangic_freebsd/panel_mob.py
 */
class MobPro
{
  // rank  => [Turkce ad, renk sinifi]
  public static function ranks(): array
  {
    return [
      0 => ['Slot', 'r0'],
      1 => ['Güçlü Slot', 'r1'],
      2 => ['Yarı-Patron', 'r2'],
      3 => ['Lider', 'r3'],
      4 => ['Boss (Patron)', 'r4'],
      5 => ['Kral', 'r5'],
    ];
  }

  public static function types(): array
  {
    return [
      0 => ['Canavar', 't0'], 1 => ['NPC', 't1'], 2 => ['Metin Taşı', 't2'], 3 => ['Geçit (Warp)', 't3'],
      4 => ['Kapı', 't4'], 5 => ['Yapı', 't4'], 6 => ['Oyuncu', 't5'], 7 => ['Dönüşmüş Oyuncu', 't5'],
      8 => ['At', 't6'], 9 => ['Işınlanma (Goto)', 't3'],
    ];
  }

  public static function battleTypes(): array
  {
    return [
      0 => 'Yakın Dövüş (MELEE)', 1 => 'Menzilli (RANGE)', 2 => 'Büyücü (MAGIC)', 3 => 'Özel (SPECIAL)',
      4 => 'Güç (POWER)', 5 => 'Tank (TANKER)', 6 => 'Süper Güç (SUPER_POWER)', 7 => 'Süper Tank (SUPER_TANKER)',
    ];
  }

  public static function sizes(): array
  {
    return ['SMALL' => 'Küçük', 'MEDIUM' => 'Orta', 'BIG' => 'Büyük'];
  }

  /** ai_flag: ad => [baslik, aciklama] */
  public static function aiFlags(): array
  {
    return [
      'AGGR'        => ['Agresif', 'Oyuncuyu görünce kendiliğinden saldırır'],
      'NOMOVE'      => ['Hareket Etmez', 'Olduğu yerde durur'],
      'COWARD'      => ['Korkak', 'Hasar alınca kaçar'],
      'NOATTSHINSU' => ['Shinsoo\'ya saldırmaz', 'Kırmızı krallık oyuncularına saldırmaz'],
      'NOATTCHUNJO' => ['Chunjo\'ya saldırmaz', 'Sarı krallık oyuncularına saldırmaz'],
      'NOATTJINNO'  => ['Jinno\'ya saldırmaz', 'Mavi krallık oyuncularına saldırmaz'],
      'ATTMOB'      => ['Canavarlara saldırır', 'Diğer canavarlarla da savaşır'],
      'BERSERK'     => ['Çılgınlık', 'Canı azalınca öfkelenir (sp_berserk)'],
      'STONESKIN'   => ['Taş Deri', 'Canı azalınca savunması artar (sp_stoneskin)'],
      'GODSPEED'    => ['Tanrı Hızı', 'Canı azalınca hızlanır (sp_godspeed)'],
      'DEATHBLOW'   => ['Ölüm Darbesi', 'Canı azalınca ölümcül vurur (sp_deathblow)'],
      'REVIVE'      => ['Diriliş', 'Ölünce bir kez canlanır (sp_revive)'],
    ];
  }

  public static function raceFlags(): array
  {
    return [
      'ANIMAL' => 'Hayvan', 'UNDEAD' => 'Ölümsüz', 'DEVIL' => 'Şeytan', 'HUMAN' => 'İnsan', 'ORC' => 'Ork',
      'MILGYO' => 'Milgyo', 'INSECT' => 'Böcek', 'FIRE' => 'Ateş', 'ICE' => 'Buz', 'DESERT' => 'Çöl', 'TREE' => 'Ağaç',
      'ATT_ELEC' => 'Yıldırım Saldırısı', 'ATT_FIRE' => 'Ateş Saldırısı', 'ATT_ICE' => 'Buz Saldırısı',
      'ATT_WIND' => 'Rüzgar Saldırısı', 'ATT_EARTH' => 'Toprak Saldırısı', 'ATT_DARK' => 'Karanlık Saldırısı',
    ];
  }

  public static function immuneFlags(): array
  {
    return ['STUN' => 'Sersemletme', 'SLOW' => 'Yavaşlatma', 'FALL' => 'Düşürme', 'CURSE' => 'Lanet', 'POISON' => 'Zehir', 'TERROR' => 'Korku'];
  }

  /** Kategori filtreleri: anahtar => [baslik, SQL kosul] */
  public static function categories(): array
  {
    return [
      'tum'    => ['Tümü', ''],
      'normal' => ['Normal Slotlar', 'type=0 AND rank<=3'],
      'boss'   => ['Bosslar (Patronlar)', 'type=0 AND rank>=4'],
      'metin'  => ['Metin Taşları', 'type=2'],
      'npc'    => ['NPC\'ler', 'type=1'],
    ];
  }

  /** Duzenlenebilir sayisal alanlar (DB sutun adi) */
  public static function numFields(): array
  {
    return [
      'level', 'gold_min', 'gold_max', 'exp', 'drop_item', 'max_hp', 'damage_min', 'damage_max', 'st', 'dx', 'ht', 'iq',
      'regen_cycle', 'regen_percent', 'def', 'attack_speed', 'move_speed', 'attack_range',
      'skill_level0', 'skill_vnum0', 'skill_level1', 'skill_vnum1', 'skill_level2', 'skill_vnum2',
      'skill_level3', 'skill_vnum3', 'skill_level4', 'skill_vnum4',
      'enchant_curse', 'enchant_slow', 'enchant_poison', 'enchant_stun', 'enchant_critical', 'enchant_penetrate',
      'resist_sword', 'resist_twohand', 'resist_dagger', 'resist_bell', 'resist_fan', 'resist_bow',
      'resist_fire', 'resist_elect', 'resist_magic', 'resist_wind', 'resist_poison',
    ];
  }

  /** Sunucuya tam satir gonderirken ek alanlar */
  public static function extraFields(): array
  {
    return [
      'mount_capacity', 'empire', 'on_click', 'aggressive_hp_pct', 'aggressive_sight', 'resurrection_vnum',
      'summon', 'drain_sp', 'mob_color', 'polymorph_item', 'sp_berserk', 'sp_stoneskin', 'sp_godspeed', 'sp_deathblow', 'sp_revive',
    ];
  }

  public static function jsMaps(): array
  {
    $out = ['ranks' => [], 'types' => [], 'battle' => self::battleTypes(), 'sizes' => self::sizes(), 'ai' => [], 'race' => self::raceFlags(), 'immune' => self::immuneFlags(), 'cats' => []];
    foreach (self::ranks() as $k => $v) { $out['ranks'][$k] = ['t' => $v[0], 'c' => $v[1]]; }
    foreach (self::types() as $k => $v) { $out['types'][$k] = ['t' => $v[0], 'c' => $v[1]]; }
    foreach (self::aiFlags() as $k => $v) { $out['ai'][$k] = ['t' => $v[0], 'd' => $v[1]]; }
    foreach (self::categories() as $k => $v) { $out['cats'][$k] = $v[0]; }
    return $out;
  }

  // ------------------------------------------------------------------ veritabani yardimcilari

  public static function ensureDirty($db): void
  {
    static $done = false;
    if ($done) {
      return;
    }
    $db->query("CREATE TABLE IF NOT EXISTS panel_mob_dirty (
      vnum INT UNSIGNED NOT NULL PRIMARY KEY,
      is_new TINYINT(1) NOT NULL DEFAULT 0,
      patch MEDIUMTEXT NOT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done = true;
  }

  /** $changes: [vnum => ['alan' => deger]] ; locale_name UTF-8 metin olarak verilir */
  public static function markDirty($db, array $changes, bool $isNew = false): void
  {
    if (!$changes) {
      return;
    }
    self::ensureDirty($db);
    $ids = array_map('intval', array_keys($changes));
    $existing = [];
    foreach ($db->query('SELECT vnum, is_new, patch FROM panel_mob_dirty WHERE vnum IN (' . implode(',', $ids) . ')')->getResult() as $r) {
      $existing[(int) $r->vnum] = ['new' => (int) $r->is_new, 'patch' => json_decode($r->patch, true) ?: []];
    }
    foreach ($changes as $vnum => $fields) {
      $vnum = (int) $vnum;
      $cur = $existing[$vnum]['patch'] ?? [];
      $new = ((int) ($existing[$vnum]['new'] ?? 0) || $isNew) ? 1 : 0;
      $db->query('REPLACE INTO panel_mob_dirty (vnum, is_new, patch) VALUES (?,?,?)', [$vnum, $new, json_encode(array_merge($cur, $fields), JSON_UNESCAPED_UNICODE)]);
    }
  }

  public static function dirtyCount($db): int
  {
    self::ensureDirty($db);
    return (int) $db->query('SELECT COUNT(*) c FROM panel_mob_dirty')->getRow()->c;
  }

  public static function fromDb($s): string
  {
    return mb_convert_encoding(rtrim((string) $s), 'UTF-8', 'ISO-8859-9');
  }

  public static function toDb(string $s): string
  {
    return mb_convert_encoding($s, 'ISO-8859-9', 'UTF-8');
  }

  /** Canavar adi dogrulamasi (24 bayt, latin5) */
  public static function nameError(string $name): ?string
  {
    $name = trim($name);
    if ($name === '') {
      return 'Canavar adı boş olamaz.';
    }
    if (preg_match('/[\t\r\n]/', $name)) {
      return 'Canavar adında sekme veya satır sonu olamaz.';
    }
    $conv = @mb_convert_encoding($name, 'ISO-8859-9', 'UTF-8');
    if ($conv === false || @mb_convert_encoding($conv, 'UTF-8', 'ISO-8859-9') !== $name) {
      return 'Canavar adında desteklenmeyen karakter var (yalnız Türkçe/Latin harfler).';
    }
    if (strlen($conv) > 24) {
      return 'Canavar adı en fazla 24 karakter olabilir.';
    }
    return null;
  }

  /** SET sutunu degerini (virgullu metin) izinli listeye gore temizler */
  public static function cleanSet($value, array $allowed): string
  {
    $items = is_array($value) ? $value : explode(',', (string) $value);
    $out = [];
    foreach ($allowed as $k) {
      if (in_array($k, array_map('trim', $items), true)) {
        $out[] = $k;
      }
    }
    return implode(',', $out);
  }
}
