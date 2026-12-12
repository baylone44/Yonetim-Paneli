<?php
namespace App\Models;

class Anasayfa_model
{
  protected $settingTable = 'settings';

  /** Bu degerin ustundeki karakter yangi radarda isaretlenir (CONFIG YANG_MAX: 1.999.999.999) */
  const YANG_SINIR = 2000000000;

  public function AyarCek($setting_name)
  {
    if (GetFileCache('AyarCek-'.$setting_name)) {
      return GetFileCache('AyarCek-'.$setting_name);
    }else {
      $db   = \Config\Database::connect();
      $data = $db->table($this->settingTable)
      ->where('setting_name',$setting_name)
      ->get()
      ->getRow();
      CreateFileCache('AyarCek-'.$setting_name,$data,86400);
      return $data;
    }
  }

  /* ------------------------------------------------------------------ komuta merkezi */

  /** latin5 baglantidan gelen metin */
  private function Utf($s): string
  {
    return mb_convert_encoding((string) $s, 'UTF-8', 'ISO-8859-9');
  }

  private function Rows($db, string $sql, array $bind = []): array
  {
    $query = $db->query($sql, $bind ?: null);
    if ($query === false) {
      throw new \RuntimeException('Sorgu çalıştırılamadı');
    }
    return $query->getResultArray();
  }

  /** Hesap ve karakter ozet sayilari */
  public function Ozet($db): array
  {
    $a = $this->Rows($db,
      "SELECT COUNT(*) toplam, IFNULL(SUM(status <> 'OK'),0) engelli,"
      . " IFNULL(SUM(create_time >= CURDATE()),0) bugun,"
      . " IFNULL(SUM(create_time >= CURDATE() - INTERVAL 6 DAY),0) hafta FROM account.account")[0];
    $p = $this->Rows($db,
      'SELECT COUNT(*) toplam, IFNULL(SUM(last_play >= CURDATE()),0) bugun_giren FROM player.player')[0];
    $g = $this->Rows($db, 'SELECT COUNT(*) c FROM player.guild')[0];

    $bayrak = [1 => 0, 2 => 0, 3 => 0];
    foreach ($this->Rows($db,
      'SELECT pi.empire e, COUNT(*) c FROM player.player p'
      . ' INNER JOIN player.player_index pi ON pi.id = p.account_id GROUP BY pi.empire') as $r) {
      if (isset($bayrak[(int) $r['e']])) $bayrak[(int) $r['e']] = (int) $r['c'];
    }
    // job irk numarasidir: 0/4 savasci, 1/5 ninja, 2/6 sura, 3/7 saman, 8 lycan
    $sinif = ['Savaşçı' => 0, 'Ninja' => 0, 'Sura' => 0, 'Şaman' => 0, 'Lycan' => 0];
    $adlar = array_keys($sinif);
    foreach ($this->Rows($db, 'SELECT job, COUNT(*) c FROM player.player GROUP BY job') as $r) {
      $job = (int) $r['job'];
      if ($job >= 0 && $job <= 8) $sinif[$adlar[$job === 8 ? 4 : $job % 4]] += (int) $r['c'];
    }

    return [
      'hesap' => (int) $a['toplam'], 'engelli' => (int) $a['engelli'],
      'bugun_hesap' => (int) $a['bugun'], 'hafta_hesap' => (int) $a['hafta'],
      'karakter' => (int) $p['toplam'], 'bugun_giren' => (int) $p['bugun_giren'],
      'lonca' => (int) $g['c'],
      'karakter_bayrak' => ['kirmizi' => $bayrak[1], 'sari' => $bayrak[2], 'mavi' => $bayrak[3]],
      'sinif' => $sinif,
    ];
  }

  public function EtkinBotSayisi($db): int
  {
    try {
      return (int) $this->Rows($db, 'SELECT COUNT(*) c FROM player.panel_bot WHERE enabled = 1')[0]['c'];
    } catch (\Throwable $e) {
      return 0; // bot tablosu olmayan kurulum
    }
  }

  /** Canli bot id'lerinin bayrak dagilimi */
  public function BotBayrak($db, array $ids): array
  {
    $out = ['kirmizi' => 0, 'sari' => 0, 'mavi' => 0];
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return $out;
    $keys = [1 => 'kirmizi', 2 => 'sari', 3 => 'mavi'];
    foreach ($this->Rows($db,
      'SELECT empire e, COUNT(*) c FROM player.panel_bot WHERE id IN (' . implode(',', $ids) . ') GROUP BY empire') as $r) {
      if (isset($keys[(int) $r['e']])) $out[$keys[(int) $r['e']]] = (int) $r['c'];
    }
    return $out;
  }

  public function Bakim($db): array
  {
    $rows = $this->Rows($db, 'SELECT aktif, mesaj, updated_at FROM player.panel_bakim WHERE id = 1');
    if (!$rows) return ['aktif' => false, 'mesaj' => '', 'tarih' => null];
    return [
      'aktif' => (int) $rows[0]['aktif'] === 1,
      'mesaj' => $this->Utf($rows[0]['mesaj']),
      'tarih' => $rows[0]['updated_at'],
    ];
  }

  /** Canli oranlar ve su an acik etkinlikler */
  public function OranVeEtkinlik($db): array
  {
    $ayar = model('GenelAyarlar_model')->ReadFlags($db);
    $oranlar = [];
    foreach (['mob_exp' => 'EXP', 'mob_item' => 'Eşya düşme', 'mob_gold' => 'Yang miktarı', 'mob_gold_pct' => 'Yang şansı'] as $flag => $label) {
      $oranlar[] = [
        'ad' => $label,
        'normal' => $ayar[$flag]['value'],
        'premium' => $ayar[$flag . '_buyer']['value'] ?? null,
      ];
    }

    $etkinlik = [];
    $sistem = model('SistemKontrol_model');
    $degerler = $sistem->ReadValues($db);
    foreach ($sistem->Groups()['etkinlik']['items'] as $flag => $def) {
      // c_e etkinlik degil kalici NPC anahtari
      if ($flag !== 'c_e' && !empty($degerler[$flag])) $etkinlik[] = $def[1];
    }
    $hud = $this->Rows($db, 'SELECT ev_whell, ev_opportunity, ev_battlepass FROM player.panel_reload_flag WHERE id = 1');
    if ($hud) {
      if ((int) $hud[0]['ev_whell']) $etkinlik[] = 'Çark';
      if ((int) $hud[0]['ev_opportunity']) $etkinlik[] = 'Fırsatı Yakala';
      if ((int) $hud[0]['ev_battlepass']) $etkinlik[] = 'Battle Pass';
    }
    try {
      foreach ($this->Rows($db,
        'SELECT title, is_x2 FROM player.panel_event_calendar WHERE status = 1 AND event_year = YEAR(CURDATE())'
        . ' AND event_month = MONTH(CURDATE()) AND event_day = DAYOFMONTH(CURDATE())') as $r) {
        // takvim tablosu utf8mb4; baglanti latin5
        $etkinlik[] = 'Takvim: ' . $this->Utf($r['title']) . ((int) $r['is_x2'] ? ' (x2)' : '');
      }
    } catch (\Throwable $e) {
      log_message('error', 'Anasayfa takvim: ' . $e->getMessage());
    }
    return ['oranlar' => $oranlar, 'etkinlikler' => $etkinlik];
  }

  /** En yuksek yang ve EP sahipleri (ilk 5) */
  public function Radar($db): array
  {
    $gm = [];
    foreach ($this->Rows($db, "SELECT mName FROM common.gmlist WHERE mAuthority <> 'PLAYER'") as $r) {
      $gm[mb_strtolower($this->Utf($r['mName']))] = true;
    }
    $yang = [];
    foreach ($this->Rows($db,
      'SELECT p.name, p.level, a.login, IFNULL(p.gold,0) cepte, IFNULL(p.shop_gold,0) pazarda,'
      . ' IFNULL(p.cheque,0) won, IFNULL(p.gold,0) + IFNULL(p.shop_gold,0) toplam'
      . ' FROM player.player p LEFT JOIN account.account a ON a.id = p.account_id'
      . ' ORDER BY toplam DESC LIMIT 5') as $r) {
      $ad = $this->Utf($r['name']);
      $yang[] = [
        'ad' => $ad, 'hesap' => $this->Utf($r['login']), 'seviye' => (int) $r['level'],
        'cepte' => (string) $r['cepte'], 'pazarda' => (string) $r['pazarda'], 'won' => (int) $r['won'],
        'toplam' => (string) $r['toplam'],
        'gm' => isset($gm[mb_strtolower($ad)]),
        'sinir_ustu' => (float) $r['toplam'] >= self::YANG_SINIR,
      ];
    }
    $ep = [];
    foreach ($this->Rows($db,
      'SELECT a.login, a.cash ep, a.mileage em,'
      . ' (SELECT p.name FROM player.player p WHERE p.account_id = a.id ORDER BY p.level DESC, p.id ASC LIMIT 1) karakter'
      . ' FROM account.account a ORDER BY a.cash DESC LIMIT 5') as $r) {
      $ad = $this->Utf($r['karakter']);
      $ep[] = [
        'ad' => $ad, 'hesap' => $this->Utf($r['login']),
        'ep' => (string) $r['ep'], 'em' => (string) $r['em'],
        'gm' => $ad !== '' && isset($gm[mb_strtolower($ad)]),
      ];
    }
    return ['yang' => $yang, 'ep' => $ep, 'sinir' => self::YANG_SINIR];
  }

  public function MysqlDurum($db): array
  {
    $t = microtime(true);
    $surum = $this->Rows($db, 'SELECT VERSION() v')[0]['v'];
    $gecikme = (int) round((microtime(true) - $t) * 1000);
    $v = [];
    foreach ($this->Rows($db,
      "SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime','Threads_connected','Threads_running','Slow_queries')") as $r) {
      $v[$r['Variable_name']] = (int) $r['Value'];
    }
    $max = $this->Rows($db, "SHOW VARIABLES LIKE 'max_connections'");
    return [
      'ok' => true, 'surum' => $surum, 'gecikme_ms' => $gecikme,
      'uptime' => $v['Uptime'] ?? 0,
      'baglanti' => $v['Threads_connected'] ?? 0,
      'max_baglanti' => (int) ($max[0]['Value'] ?? 0),
      'calisan' => $v['Threads_running'] ?? 0,
      'yavas' => $v['Slow_queries'] ?? 0,
    ];
  }
}
