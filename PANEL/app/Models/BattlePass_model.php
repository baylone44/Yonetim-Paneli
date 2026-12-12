<?php
namespace App\Models;

use App\Libraries\ControlApi;
use App\Libraries\OyunKomut;

/**
 * Battle Pass: oyunun gercek yapisina (char_pass.cpp) birebir uyumlu yonetim.
 *
 * Oyun SQL tablosu KULLANMAZ. Okudugu dosyalar:
 *   share/locale/turkey/battlepass_config.txt          (FINAL_REWARD / DO_MISSION / REWARDS_AND_NAME / MONTH_SEASON)
 *   share/locale/turkey/battlepass_players/<isim>.txt  (MISSION <sayac> <durum> satirlari)
 *
 * Panel verisi panel_bp_* tablolarinda tutulur; "Kaydet ve Oyuna Uygula" ile
 *   1) config dosyasi sunucuya yazilir (yedekli, atomik; ControlApi /bp_put),
 *   2) oyuncu dosyalari gorev sayisina esitlenir,
 *   3) acik tum core'lara @BATTLEPASS_RELOAD gider (rebootsuz).
 */
class BattlePass_model
{
  /** Cekirdekte tetikleyicisi olan gorev turleri: tur => [etiket, hedef vnum cinsi (mob|item|none), adet etiketi] */
  public function Types(): array
  {
    return [
      2  => ['Canavar / Boss / Metin kes', 'mob', 'Kesilecek adet'],
      1  => ['Esya kullan', 'item', 'Kullanma adedi'],
      10 => ['Esya topla (yerden al)', 'item', 'Toplanacak adet'],
      5  => ['Esya uret / donustur (cube)', 'none', 'Uretim adedi'],
      6  => ['Balik tut', 'none', 'Tutulacak balik'],
      7  => ['Canavarlara hasar ver', 'none', 'Toplam hasar'],
      8  => ['Oyunculara hasar ver', 'none', 'Toplam hasar'],
      11 => ['Tek vurusta oyuncuya hasar', 'none', 'Gereken tek vurus hasari'],
      9  => ['Yang topla', 'none', 'Toplanacak yang'],
      12 => ['Oyuncu oldur', 'none', 'Oldurulecek oyuncu'],
      13 => ['Bagirma (shout) mesaji yaz', 'none', 'Mesaj adedi'],
      14 => ['Biyolog gorevini bitir', 'none', 'Bitirilecek gorev'],
    ];
  }

  public function Ensure($db): void
  {
    $db->query("CREATE TABLE IF NOT EXISTS panel_bp_settings (
      id TINYINT NOT NULL PRIMARY KEY,
      season_month TINYINT NOT NULL DEFAULT 0,
      season_name VARCHAR(80) NOT NULL DEFAULT '',
      start_date DATE NULL,
      end_date DATE NULL,
      f1_vnum INT NOT NULL DEFAULT 0, f1_count INT NOT NULL DEFAULT 0,
      f2_vnum INT NOT NULL DEFAULT 0, f2_count INT NOT NULL DEFAULT 0,
      f3_vnum INT NOT NULL DEFAULT 0, f3_count INT NOT NULL DEFAULT 0,
      imported TINYINT NOT NULL DEFAULT 0,
      last_apply INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    $db->query("INSERT INTO panel_bp_settings (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
    $db->query("CREATE TABLE IF NOT EXISTS panel_bp_missions (
      id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
      sort_idx INT NOT NULL DEFAULT 0,
      mtype TINYINT NOT NULL DEFAULT 2,
      target_vnum INT NOT NULL DEFAULT 0,
      target_count BIGINT NOT NULL DEFAULT 1,
      name VARCHAR(120) NOT NULL DEFAULT '',
      i1_vnum INT NOT NULL DEFAULT 0, i1_count INT NOT NULL DEFAULT 0,
      i2_vnum INT NOT NULL DEFAULT 0, i2_count INT NOT NULL DEFAULT 0,
      i3_vnum INT NOT NULL DEFAULT 0, i3_count INT NOT NULL DEFAULT 0,
      affect_id INT NOT NULL DEFAULT 545,
      efsun_type INT NOT NULL DEFAULT 0,
      efsun_value INT NOT NULL DEFAULT 0,
      efsun_text VARCHAR(120) NOT NULL DEFAULT 'Efsun Yok'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
  }

  public function Settings($db): array
  {
    $this->Ensure($db);
    return $db->query("SELECT * FROM panel_bp_settings WHERE id=1")->getRowArray() ?: [];
  }

  /** Metni oyun config'indeki #'li biciminden okunur hale getirir. */
  private function Human(string $s): string
  {
    return trim(str_replace('#', ' ', $s));
  }

  /** Turkce karakterleri ASCII'ye cevirir (oyun config'i ASCII), bosluklari # yapar. */
  public function Tok(string $s): string
  {
    $map = ['ç'=>'c','Ç'=>'C','ğ'=>'g','Ğ'=>'G','ı'=>'i','İ'=>'I','ö'=>'o','Ö'=>'O','ş'=>'s','Ş'=>'S','ü'=>'u','Ü'=>'U'];
    $s = strtr(trim($s), $map);
    $s = preg_replace('/[^\x20-\x7E]/', '', $s);
    return preg_replace('/\s+/', '#', $s);
  }

  /** Sunucudaki gercek config'ten panel tablolarina aktarir (ilk acilis veya "Sunucudan Yeniden Yukle"). */
  public function ImportFromServer($db): array
  {
    $this->Ensure($db);
    $r = (new ControlApi())->Get('/bp_get');
    if (empty($r['ok'])) {
      return ['ok' => false, 'msg' => $r['error'] ?? 'Sunucudan okunamadi'];
    }
    $missions = (array)($r['missions'] ?? []);
    if (!$missions) {
      return ['ok' => false, 'msg' => 'Sunucu config\'inde gorev yok'];
    }
    $db->query("DELETE FROM panel_bp_missions");
    $db->query("ALTER TABLE panel_bp_missions AUTO_INCREMENT = 1");
    foreach ($missions as $i => $m) {
      $it = $m['items'] ?? [];
      $g = function ($k, $f) use ($it) { return (int)($it[$k][$f] ?? 0); };
      $db->query(
        "INSERT INTO panel_bp_missions
         (sort_idx, mtype, target_vnum, target_count, name, i1_vnum, i1_count, i2_vnum, i2_count, i3_vnum, i3_count,
          affect_id, efsun_type, efsun_value, efsun_text)
         VALUES (".(int)$i.", ".(int)$m['type'].", ".(int)$m['vnum'].", ".(int)$m['count'].", ".$db->escape($this->Human((string)$m['name'])).",
          ".$g(0,'vnum').", ".$g(0,'count').", ".$g(1,'vnum').", ".$g(1,'count').", ".$g(2,'vnum').", ".$g(2,'count').",
          ".(int)$m['affect'].", ".(int)$m['efsun_type'].", ".(int)$m['efsun_value'].", ".$db->escape($this->Human((string)$m['efsun_text'])).")"
      );
    }
    $f = $r['final']['items'] ?? [];
    $fv = function ($k, $f2) use ($f) { return (int)($f[$k][$f2] ?? 0); };
    $db->query(
      "UPDATE panel_bp_settings SET season_month=".(int)($r['season'] ?? 0).",
        f1_vnum=".$fv(0,'vnum').", f1_count=".$fv(0,'count').", f2_vnum=".$fv(1,'vnum').", f2_count=".$fv(1,'count').",
        f3_vnum=".$fv(2,'vnum').", f3_count=".$fv(2,'count').", imported=1 WHERE id=1"
    );
    return ['ok' => true, 'msg' => count($missions).' gorev sunucudan alindi', 'count' => count($missions)];
  }

  public function EnsureImported($db): ?string
  {
    $s = $this->Settings($db);
    $n = $db->query("SELECT COUNT(*) AS c FROM panel_bp_missions")->getRowArray();
    if ((int)($s['imported'] ?? 0) === 0 && (int)($n['c'] ?? 0) === 0) {
      $r = $this->ImportFromServer($db);
      return $r['ok'] ? null : (string)$r['msg'];
    }
    return null;
  }

  public function Missions($db): array
  {
    $this->Ensure($db);
    $rows = $db->query("SELECT * FROM panel_bp_missions ORDER BY sort_idx ASC, id ASC")->getResultArray();
    $types = $this->Types();
    $ek = model('EtkinlikKontrol_model');
    $applies = $ek->BpApplyTypes();
    foreach ($rows as &$r) {
      $t = (int)$r['mtype'];
      $r['type_label'] = $types[$t][0] ?? ('Tur '.$t);
      $kind = $types[$t][1] ?? 'none';
      $v = (int)$r['target_vnum'];
      $r['target_name'] = '';
      $r['target_icon'] = '';
      if ($v > 0 && $kind === 'mob') {
        $r['target_name'] = $ek->MobName($v, $db);
      } elseif ($v > 0 && $kind === 'item') {
        $r['target_name'] = $ek->ItemName($v, $db);
        $r['target_icon'] = $ek->ItemIconUrl($v);
      }
      for ($n = 1; $n <= 3; $n++) {
        $iv = (int)$r['i'.$n.'_vnum'];
        $r['i'.$n.'_name'] = $iv > 0 ? $ek->ItemName($iv, $db) : '';
        $r['i'.$n.'_icon'] = $iv > 0 ? $ek->ItemIconUrl($iv) : '';
      }
      $r['efsun_label'] = $applies[(int)$r['efsun_type']] ?? ((int)$r['efsun_type'] > 0 ? 'Apply '.$r['efsun_type'] : '');
    }
    unset($r);
    return $rows;
  }

  public function Final($db): array
  {
    $s = $this->Settings($db);
    $ek = model('EtkinlikKontrol_model');
    $out = [];
    for ($n = 1; $n <= 3; $n++) {
      $v = (int)($s['f'.$n.'_vnum'] ?? 0);
      $out[] = ['vnum' => $v, 'count' => (int)($s['f'.$n.'_count'] ?? 0),
                'name' => $v > 0 ? $ek->ItemName($v, $db) : '', 'icon' => $v > 0 ? $ek->ItemIconUrl($v) : ''];
    }
    return $out;
  }

  public function SaveSettings($db, array $in): array
  {
    $this->Ensure($db);
    $month = (int)($in['season_month'] ?? 0);
    if ($month < 0 || $month > 11) {
      return ['ok' => false, 'msg' => 'Sezon ayi 0-11 olmali (0 = Ocak)'];
    }
    $name = mb_substr(trim((string)($in['season_name'] ?? '')), 0, 80);
    $d = function ($v) use ($db) {
      $v = trim((string)$v);
      return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $db->escape($v) : 'NULL';
    };
    $sets = ["season_month={$month}", 'season_name='.$db->escape($name),
             'start_date='.$d($in['start_date'] ?? ''), 'end_date='.$d($in['end_date'] ?? '')];
    for ($n = 1; $n <= 3; $n++) {
      $v = max(0, (int)($in['f'.$n.'_vnum'] ?? 0));
      $c = $v > 0 ? max(1, min(65535, (int)($in['f'.$n.'_count'] ?? 1))) : 0;
      $sets[] = "f{$n}_vnum={$v}";
      $sets[] = "f{$n}_count={$c}";
    }
    $db->query("UPDATE panel_bp_settings SET ".implode(', ', $sets)." WHERE id=1");
    return ['ok' => true, 'msg' => 'Sezon ve final odulu kaydedildi. Oyuna almak icin "Kaydet ve Oyuna Uygula".'];
  }

  public function SaveMission($db, array $in): array
  {
    $this->Ensure($db);
    $types = $this->Types();
    $id = (int)($in['id'] ?? 0);
    $t = (int)($in['mtype'] ?? 0);
    if (!isset($types[$t])) {
      return ['ok' => false, 'msg' => 'Gecersiz gorev turu'];
    }
    $kind = $types[$t][1];
    $cnt = (int)($in['target_count'] ?? 0);
    if ($cnt < 1) {
      return ['ok' => false, 'msg' => 'Hedef adet 1 veya daha buyuk olmali'];
    }
    $vn = $kind === 'none' ? 0 : (int)($in['target_vnum'] ?? 0);
    if ($kind !== 'none' && $vn < 1) {
      return ['ok' => false, 'msg' => 'Bu gorev turu icin hedef vnum secmelisiniz'];
    }
    $name = $this->Tok((string)($in['name'] ?? ''));
    if ($name === '') {
      return ['ok' => false, 'msg' => 'Gorev aciklamasi gerekli'];
    }
    $etext = $this->Tok((string)($in['efsun_text'] ?? ''));
    $et = max(0, (int)($in['efsun_type'] ?? 0));
    $ev = max(0, (int)($in['efsun_value'] ?? 0));
    if ($et === 0 || $ev === 0) {
      $et = $ev = 0;
      $etext = 'Efsun#Yok';
    } elseif ($etext === '') {
      return ['ok' => false, 'msg' => 'Efsun icin oyunda gorunecek metin gerekli'];
    }
    $aff = max(1, (int)($in['affect_id'] ?? 545));
    $it = [];
    for ($n = 1; $n <= 3; $n++) {
      $v = max(0, (int)($in['i'.$n.'_vnum'] ?? 0));
      $c = $v > 0 ? max(1, min(65535, (int)($in['i'.$n.'_count'] ?? 1))) : 0;
      $it[$n] = [$v, $c];
    }
    if ($it[1][0] < 1 && $it[2][0] < 1 && $it[3][0] < 1 && $et === 0) {
      return ['ok' => false, 'msg' => 'En az bir odul esyasi veya efsun girin'];
    }
    $nm = $db->escape(str_replace('#', ' ', $name));
    $ef = $db->escape(str_replace('#', ' ', $etext));
    if ($id > 0) {
      $db->query(
        "UPDATE panel_bp_missions SET mtype={$t}, target_vnum={$vn}, target_count={$cnt}, name={$nm},
          i1_vnum={$it[1][0]}, i1_count={$it[1][1]}, i2_vnum={$it[2][0]}, i2_count={$it[2][1]}, i3_vnum={$it[3][0]}, i3_count={$it[3][1]},
          affect_id={$aff}, efsun_type={$et}, efsun_value={$ev}, efsun_text={$ef} WHERE id={$id}"
      );
      $msg = "Gorev #{$id} kaydedildi";
    } else {
      $mx = $db->query("SELECT IFNULL(MAX(sort_idx),-1)+1 AS n FROM panel_bp_missions")->getRowArray();
      $sort = (int)($mx['n'] ?? 0);
      $db->query(
        "INSERT INTO panel_bp_missions (sort_idx, mtype, target_vnum, target_count, name, i1_vnum, i1_count, i2_vnum, i2_count, i3_vnum, i3_count,
          affect_id, efsun_type, efsun_value, efsun_text)
         VALUES ({$sort}, {$t}, {$vn}, {$cnt}, {$nm}, {$it[1][0]}, {$it[1][1]}, {$it[2][0]}, {$it[2][1]}, {$it[3][0]}, {$it[3][1]},
          {$aff}, {$et}, {$ev}, {$ef})"
      );
      $msg = 'Yeni gorev eklendi';
    }
    return ['ok' => true, 'msg' => $msg.'. Oyuna almak icin "Kaydet ve Oyuna Uygula".'];
  }

  public function DeleteMission($db, int $id): array
  {
    $this->Ensure($db);
    if ($id < 1) {
      return ['ok' => false, 'msg' => 'Gecersiz gorev'];
    }
    $db->query("DELETE FROM panel_bp_missions WHERE id=".$id);
    $this->Renumber($db);
    return ['ok' => true, 'msg' => "Gorev #{$id} silindi. Siradaki gorevlerin oyuncu ilerlemesi kayar; yeni sezonda sifirlamayi dusunun."];
  }

  public function Move($db, int $id, int $dir): array
  {
    $this->Ensure($db);
    $rows = $db->query("SELECT id FROM panel_bp_missions ORDER BY sort_idx ASC, id ASC")->getResultArray();
    $ids = array_map('intval', array_column($rows, 'id'));
    $pos = array_search($id, $ids, true);
    $to = $pos === false ? false : $pos + ($dir < 0 ? -1 : 1);
    if ($pos === false || $to < 0 || $to >= count($ids)) {
      return ['ok' => false, 'msg' => 'Tasinamaz'];
    }
    [$ids[$pos], $ids[$to]] = [$ids[$to], $ids[$pos]];
    foreach ($ids as $i => $mid) {
      $db->query("UPDATE panel_bp_missions SET sort_idx=".(int)$i." WHERE id=".(int)$mid);
    }
    return ['ok' => true, 'msg' => 'Sira degisti. Oyuncu ilerlemesi gorev sirasina baglidir.'];
  }

  private function Renumber($db): void
  {
    $rows = $db->query("SELECT id FROM panel_bp_missions ORDER BY sort_idx ASC, id ASC")->getResultArray();
    foreach ($rows as $i => $r) {
      $db->query("UPDATE panel_bp_missions SET sort_idx=".(int)$i." WHERE id=".(int)$r['id']);
    }
  }

  /** Panel verisinden sunucu config'i icin JSON govde. */
  public function Payload($db): array
  {
    $s = $this->Settings($db);
    $rows = $db->query("SELECT * FROM panel_bp_missions ORDER BY sort_idx ASC, id ASC")->getResultArray();
    $missions = [];
    foreach ($rows as $r) {
      $missions[] = [
        'type' => (int)$r['mtype'], 'vnum' => (int)$r['target_vnum'], 'count' => (int)$r['target_count'],
        'items' => [
          ['vnum' => (int)$r['i1_vnum'], 'count' => (int)$r['i1_count']],
          ['vnum' => (int)$r['i2_vnum'], 'count' => (int)$r['i2_count']],
          ['vnum' => (int)$r['i3_vnum'], 'count' => (int)$r['i3_count']],
        ],
        'affect' => (int)$r['affect_id'], 'efsun_type' => (int)$r['efsun_type'], 'efsun_value' => (int)$r['efsun_value'],
        'efsun_text' => $this->Tok((string)$r['efsun_text']), 'name' => $this->Tok((string)$r['name']),
      ];
    }
    return [
      'season' => (int)$s['season_month'],
      'final' => ['items' => [
        ['vnum' => (int)$s['f1_vnum'], 'count' => (int)$s['f1_count']],
        ['vnum' => (int)$s['f2_vnum'], 'count' => (int)$s['f2_count']],
        ['vnum' => (int)$s['f3_vnum'], 'count' => (int)$s['f3_count']],
      ]],
      'missions' => $missions,
    ];
  }

  /** Dosyaya yaz + oyuncu dosyalarini esitle + acik core'lari rebootsuz yenile. */
  public function Apply($db): array
  {
    $this->Ensure($db);
    $payload = $this->Payload($db);
    if (!$payload['missions']) {
      return ['ok' => false, 'msg' => 'Hic gorev yok; bos config yazilmaz'];
    }
    $put = (new ControlApi())->Post('/bp_put', $payload, 30);
    if (empty($put['ok'])) {
      return ['ok' => false, 'msg' => 'Sunucu dosyasi yazilamadi: '.($put['error'] ?? 'bilinmeyen hata')];
    }
    $db->query("UPDATE panel_bp_settings SET last_apply=".time()." WHERE id=1");
    $rl = (new OyunKomut())->BattlePassReload();
    $msg = 'Config sunucuya yazildi ('.(int)$put['missions'].' gorev'
      .(!empty($put['players_synced']) ? ', '.(int)$put['players_synced'].' oyuncu dosyasi esitlendi' : '').'). '.$rl['msg'];
    return ['ok' => true, 'msg' => $msg, 'live' => $rl['ok'], 'put' => $put, 'reload' => $rl];
  }

  public function Players($db): array
  {
    $r = (new ControlApi())->Get('/bp_players');
    if (empty($r['ok'])) {
      return ['ok' => false, 'msg' => $r['error'] ?? 'Oyuncu listesi alinamadi', 'players' => []];
    }
    return $r;
  }

  public function Reset($db, string $name): array
  {
    $r = (new ControlApi())->Post('/bp_reset', ['name' => $name], 60);
    if (empty($r['ok'])) {
      return ['ok' => false, 'msg' => $r['error'] ?? 'Sifirlanamadi'];
    }
    $rl = (new OyunKomut())->BattlePassReload();
    return ['ok' => true, 'msg' => (int)$r['reset'].' oyuncunun ilerlemesi sifirlandi. '.$rl['msg'], 'reset' => (int)$r['reset']];
  }
}
