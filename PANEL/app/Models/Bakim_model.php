<?php
namespace App\Models;

/**
 * Bakim Komuta Merkezi modeli.
 * panel_bakim (tek satir, oyun DB) + panel_bakim_whitelist + site (webshop) settings senkronu.
 */
class Bakim_model
{
  private $yon;

  public function __construct()
  {
    $this->yon = model('Yonetim_model');
  }

  public function Utf($v): string { return $this->yon->LocName($v); }
  public function Db(string $s): string { return $this->yon->ToDbStr($s); }

  public function Ensure($db): void
  {
    $this->yon->EnsureTables($db);
    $cols = [
      'sebep'       => "VARCHAR(255) NOT NULL DEFAULT ''",
      'bitis_ts'    => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'ilerleme'    => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
      'plan_ts'     => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'plan_total'  => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'started_ts'  => 'INT UNSIGNED NOT NULL DEFAULT 0',
      'auth_kilit'  => 'TINYINT(1) NOT NULL DEFAULT 0',
      'ilerleme_oto' => 'TINYINT(1) NOT NULL DEFAULT 1',
      'discord_link' => "VARCHAR(255) NOT NULL DEFAULT ''",
      'sosyal_link' => "VARCHAR(255) NOT NULL DEFAULT ''",
    ];
    foreach ($cols as $c => $def) {
      try {
        if (!$db->query('SHOW COLUMNS FROM panel_bakim LIKE ' . $db->escape($c))->getResult()) {
          $db->query("ALTER TABLE panel_bakim ADD COLUMN `$c` $def");
        }
      } catch (\Throwable $e) {}
    }
    try {
      $db->query("CREATE TABLE IF NOT EXISTS panel_bakim_whitelist (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tip VARCHAR(8) NOT NULL,
        deger VARCHAR(64) NOT NULL,
        aciklama VARCHAR(120) NOT NULL DEFAULT '',
        ekleyen VARCHAR(64) NOT NULL DEFAULT '',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_tip_deger (tip, deger)
      ) ENGINE=InnoDB DEFAULT CHARSET=latin5 COLLATE=latin5_turkish_ci");
    } catch (\Throwable $e) {}
  }

  public function Get($db): array
  {
    $this->Ensure($db);
    $r = $db->query('SELECT * FROM panel_bakim WHERE id=1 LIMIT 1')->getRowArray() ?: [];
    $r += ['aktif' => 0, 'mesaj' => '', 'sebep' => '', 'bitis_ts' => 0, 'ilerleme' => 0, 'plan_ts' => 0,
           'plan_total' => 0, 'started_ts' => 0, 'auth_kilit' => 0, 'ilerleme_oto' => 1, 'discord_link' => '', 'sosyal_link' => '', 'admin' => ''];
    foreach (['mesaj', 'sebep', 'discord_link', 'sosyal_link'] as $k) $r[$k] = $this->Utf($r[$k]);
    return $r;
  }

  /** Verilen alanlari kaydeder (yalniz izinli sutunlar). */
  public function Save($db, array $f, string $admin = ''): void
  {
    $this->Ensure($db);
    $allowed = ['aktif', 'mesaj', 'sebep', 'bitis_ts', 'ilerleme', 'plan_ts', 'plan_total', 'started_ts', 'auth_kilit', 'ilerleme_oto', 'discord_link', 'sosyal_link'];
    $set = []; $vals = [];
    foreach ($allowed as $k) {
      if (!array_key_exists($k, $f)) continue;
      $v = $f[$k];
      if (in_array($k, ['mesaj', 'sebep', 'discord_link', 'sosyal_link'], true)) $v = $this->Db((string)$v);
      else $v = (int)$v;
      $set[] = "`$k`=?"; $vals[] = $v;
    }
    if ($admin !== '') { $set[] = '`admin`=?'; $vals[] = $admin; }
    if (!$set) return;
    $db->query('UPDATE panel_bakim SET ' . implode(',', $set) . ' WHERE id=1', $vals);
  }

  /* ---------------- beyaz liste ---------------- */

  public function Whitelist($db): array
  {
    $this->Ensure($db);
    $rows = $db->query('SELECT * FROM panel_bakim_whitelist ORDER BY tip, deger')->getResultArray();
    foreach ($rows as &$r) { $r['aciklama'] = $this->Utf($r['aciklama']); }
    return $rows;
  }

  public function WhitelistAdd($db, string $tip, string $deger, string $not, string $admin): string
  {
    $this->Ensure($db);
    $tip = $tip === 'ip' ? 'ip' : 'hesap';
    $deger = trim($deger);
    if ($tip === 'ip') {
      if (!filter_var($deger, FILTER_VALIDATE_IP)) return 'Geçerli bir IP adresi girin.';
    } else {
      $deger = strtolower($deger);
      if (!preg_match('/^[a-z0-9_\-\.]{2,30}$/', $deger)) return 'Hesap adı 2-30 karakter (harf, rakam, _ - .) olmalı.';
    }
    try {
      $db->query('INSERT INTO panel_bakim_whitelist (tip, deger, aciklama, ekleyen) VALUES (?,?,?,?)
                  ON DUPLICATE KEY UPDATE aciklama=VALUES(aciklama)', [$tip, $deger, $this->Db(mb_substr($not, 0, 100)), $admin]);
    } catch (\Throwable $e) { return 'Kaydedilemedi: ' . $e->getMessage(); }
    return '';
  }

  public function WhitelistDel($db, int $id): void
  {
    $db->query('DELETE FROM panel_bakim_whitelist WHERE id=?', [$id]);
  }

  /** GM hesaplari (common.gmlist) - bakimda her zaman iceri girebilirler. */
  public function GmAccounts($db): array
  {
    try {
      $rows = $db->query('SELECT DISTINCT LOWER(mAccount) a FROM common.gmlist')->getResultArray();
      return array_values(array_filter(array_map(function ($r) { return (string)$r['a']; }, $rows)));
    } catch (\Throwable $e) { return []; }
  }

  /* ---------------- site (Hira vitrin) senkronu ---------------- */

  /** Oyuncu sitesinin settings tablosuna bakim_* anahtarlari yazilir (site/bakim.php ve guard okuyabilir). */
  public function SiteSync(array $s): bool
  {
    try {
      $sdb = \Config\Database::connect('webshop');
      $sdb->initialize();
      // Hira site settings tablosu (anahtar/deger); panelin kendi 'settings' tablosuna asla dokunma
      if (!$sdb->tableExists('settings') || !$sdb->fieldExists('anahtar', 'settings') || !$sdb->fieldExists('deger', 'settings')) return false;
      foreach ($s as $k => $v) {
        $k = 'bakim_' . $k;
        $row = $sdb->query('SELECT anahtar FROM settings WHERE anahtar=? LIMIT 1', [$k])->getRowArray();
        if ($row) $sdb->table('settings')->where('anahtar', $k)->update(['deger' => (string)$v]);
        else $sdb->table('settings')->insert(['anahtar' => $k, 'deger' => (string)$v]);
      }
      return true;
    } catch (\Throwable $e) { return false; }
  }
}
