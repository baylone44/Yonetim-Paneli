<?php
namespace App\Models;

/**
 * Genel Ayarlar: yalnizca oyunun gercekten okudugu ayarlar.
 *
 * Canli ayarlar  : event flag. Yazma core admin soketi "EVENT <bayrak> <deger>" (SistemKontrol_model),
 *                  okuma player.quest (dwPID=0). Tabloyu yalnizca db sunucusu yazar.
 * CONFIG ayarlari: FreeBSD kontrol API config_get / config_set. Core yeniden baslayinca gecerli olur.
 *
 * Eski common.panel_genel_ayar tablosunu oyun hic okumuyordu; artik kullanilmaz (silinmedi).
 */
class GenelAyarlar_model
{
  /** Oran bayraklari: 100 = normal. premium: premium oyuncular icin oyunun ayrica okudugu bayrak. */
  public function RateFlags(): array
  {
    return [
      'mob_exp'      => ['label' => 'Tecrübe (EXP) oranı', 'hint' => 'Canavarlardan kazanılan EXP.', 'premium' => 'mob_exp_buyer'],
      'mob_item'     => ['label' => 'Eşya düşme oranı', 'hint' => 'Canavarlardan eşya düşme şansı.', 'premium' => 'mob_item_buyer'],
      'mob_gold'     => ['label' => 'Yang miktarı', 'hint' => 'Düşen yang miktarı.', 'premium' => 'mob_gold_buyer'],
      'mob_gold_pct' => ['label' => 'Yang düşme şansı', 'hint' => 'Canavarın yang düşürme ihtimali.', 'premium' => 'mob_gold_pct_buyer'],
      'mob_dam'      => ['label' => 'Canavar saldırı gücü', 'hint' => 'Canavarların oyunculara verdiği hasar.', 'premium' => null],
    ];
  }

  /** Oyun kurallari. 'options' varsa secim kutusu, yoksa sayi. */
  public function RuleFlags(): array
  {
    $direct = ['0' => 'Doğrudan oyuncuya', '1' => 'Yere düşsün'];
    return [
      'yang_slot_ground' => ['label' => 'Slot (canavar) yangı', 'group' => 'Yang nereye gitsin', 'options' => $direct, 'min' => 0, 'max' => 1,
        'hint' => 'Normal canavarlardan çıkan yang.'],
      'yang_metin_ground' => ['label' => 'Metin yangı', 'group' => 'Yang nereye gitsin', 'options' => $direct, 'min' => 0, 'max' => 1,
        'hint' => 'Metin taşlarından çıkan yang.'],
      'yang_boss_direct' => ['label' => 'Patron yangı', 'group' => 'Yang nereye gitsin', 'options' => ['0' => 'Yere düşsün', '1' => 'Doğrudan oyuncuya'], 'min' => 0, 'max' => 1,
        'hint' => 'Patronların yang yağmuru.'],
      'metin_gold' => ['label' => 'Metin yang miktarı', 'group' => 'Metin ve yang oranları', 'unit' => '%', 'min' => 0, 'max' => 1000,
        'hint' => 'Genel yang oranına ek olarak yalnızca metinler için. 0 veya 100 = normal.'],
      'metin_item' => ['label' => 'Metin eşya düşme', 'group' => 'Metin ve yang oranları', 'unit' => '%', 'min' => 0, 'max' => 1000,
        'hint' => 'Genel eşya oranına ek olarak yalnızca metinler için. 0 veya 100 = normal.'],
      'gold10_rate' => ['label' => '10 kat yang şansı', 'group' => 'Metin ve yang oranları', 'unit' => '%', 'min' => 0, 'max' => 1000,
        'hint' => 'Yang patlaması ihtimali. 0 veya 100 = normal (yaklaşık %1), 500 = beş kat sık.'],
      'lvdelta_soft' => ['label' => 'Seviye farkı cezasını azalt', 'group' => 'Metin ve yang oranları', 'unit' => '%', 'min' => 0, 'max' => 100,
        'hint' => 'Yang düşme şansı için. 0 = normal, 100 = seviye farkı cezası yok.'],
      'death_loss_cut' => ['label' => 'Ölünce EXP kaybını azalt', 'group' => 'Ceza ve seviye sınırları', 'unit' => '%', 'min' => 0, 'max' => 100,
        'hint' => '0 = normal kayıp, 50 = yarısı, 100 = hiç kaybetmez.'],
      'shout_min_level' => ['label' => 'Bağırmak için en düşük seviye', 'group' => 'Ceza ve seviye sınırları', 'unit' => 'sv', 'min' => 0, 'max' => 120,
        'hint' => '0 = ek sınır yok. Oyunun kendi sınırından düşük değer etkisizdir.'],
      'trade_min_level' => ['label' => 'Ticaret için en düşük seviye', 'group' => 'Ceza ve seviye sınırları', 'unit' => 'sv', 'min' => 0, 'max' => 120,
        'hint' => 'Takas yapan iki oyuncu için de geçerli. 0 = sınır yok.'],
      'shop_min_level' => ['label' => 'Pazar kurmak için en düşük seviye', 'group' => 'Ceza ve seviye sınırları', 'unit' => 'sv', 'min' => 0, 'max' => 120,
        'hint' => 'Normal ve çevrimdışı pazar. 0 = sınır yok.'],
      'guild_withdraw_delay' => [
        'label' => 'Loncadan ayrılma bekleme süresi', 'unit' => 'gün', 'min' => 0, 'max' => 365,
        'hint' => 'Loncadan ayrılan oyuncu bu süre dolmadan lonca kuramaz veya katılamaz. 0 = bekleme yok.',
      ],
      'guild_disband_delay' => [
        'label' => 'Lonca dağıtma bekleme süresi', 'unit' => 'gün', 'min' => 0, 'max' => 365,
        'hint' => 'Loncasını dağıtan oyuncu bu süre dolmadan lonca kuramaz veya katılamaz. 0 = bekleme yok.',
      ],
      'fish_miss_pct' => [
        'label' => 'Balık kaçırma oranı', 'unit' => '%', 'min' => 0, 'max' => 200,
        'hint' => '100 = normal, 50 = yarı yarıya az kaçar, 200 = iki kat. 0 = varsayılan (normal).',
      ],
    ];
  }

  /** Bonuslar sekmesi: grup => aciklama + alanlar. Hepsi "ek yuzde"; 0 = kapali. */
  public function BonusGroups(): array
  {
    $pct = function (string $label) {
      return ['label' => $label, 'unit' => '+%', 'min' => 0, 'max' => 1000];
    };
    return [
      ['title' => 'Yeni oyuncu desteği', 'hint' => 'Belirlenen seviyenin altındaki oyunculara ek EXP.', 'fields' => [
        'newbie_level' => ['label' => 'Bu seviyenin altına', 'unit' => 'sv', 'min' => 0, 'max' => 120],
        'newbie_exp' => $pct('Ek EXP'),
      ]],
      ['title' => 'Geri dönen oyuncu', 'hint' => 'Uzun süre girmeyen oyuncuya girişte süreli bonus. Oyuncunun son görülmesi, bu özellik kurulduktan sonraki ilk çıkışından itibaren sayılır.', 'fields' => [
        'return_days' => ['label' => 'En az kaç gün girmemiş', 'unit' => 'gün', 'min' => 0, 'max' => 365],
        'return_hours' => ['label' => 'Bonus süresi', 'unit' => 'saat', 'min' => 0, 'max' => 720],
        'return_exp' => $pct('Ek EXP'),
        'return_item' => $pct('Ek eşya düşme'),
      ]],
      ['title' => 'Kalabalık bonusu', 'hint' => 'Çevrimiçi oyuncu sayısı eşiğe ulaşınca herkese ek oran.', 'fields' => [
        'crowd_count' => ['label' => 'Çevrimiçi oyuncu eşiği', 'unit' => 'kişi', 'min' => 0, 'max' => 100000],
        'crowd_exp' => $pct('Ek EXP'),
        'crowd_item' => $pct('Ek eşya düşme'),
        'crowd_gold' => $pct('Ek yang'),
      ]],
    ];
  }

  public function BonusFlags(): array
  {
    $out = [];
    foreach ($this->BonusGroups() as $group) {
      $out += $group['fields'];
    }
    return $out;
  }

  public function IsMapFlag(string $flag): bool
  {
    return (bool) preg_match('/\Amap_(exp|item)_[1-9]\d{0,3}\z/', $flag);
  }

  /** Yazilabilen tum bayraklar: ad => [en az, en cok, kayit yoksa oyundaki deger] */
  public function FlagLimits(): array
  {
    $out = [];
    foreach ($this->RateFlags() as $flag => $def) {
      $out[$flag] = [0, 1000, 100];
      if ($def['premium']) {
        $out[$def['premium']] = [0, 1000, 100];
      }
    }
    foreach ($this->RuleFlags() as $flag => $def) {
      $out[$flag] = [$def['min'], $def['max'], 0];
    }
    foreach ($this->BonusFlags() as $flag => $def) {
      $out[$flag] = [$def['min'], $def['max'], 0];
    }
    // Sureli bonus: ayri formdan yazilir
    foreach (['boost_exp', 'boost_item', 'boost_gold'] as $flag) {
      $out[$flag] = [0, 1000, 0];
    }
    $out['boost_until'] = [0, 2147483647, 0];
    return $out;
  }

  /** CONFIG anahtarlari. Sinirlar freebsd_control_api.py CONFIG_KEYS ile ayni olmali. */
  public function ConfigGroups(): array
  {
    return [
      'seviye' => ['title' => 'Seviye ve PK', 'fields' => [
        'MAX_LEVEL' => ['label' => 'Maksimum karakter seviyesi', 'type' => 'int', 'min' => 1, 'max' => 120, 'default' => '99',
          'hint' => 'En fazla 120. İstemci de bu seviyeyi desteklemeli. Başlangıç sayfasının seviye sınırı ayrıca 99.'],
        'PK_PROTECT_LEVEL' => ['label' => 'PK koruma seviyesi', 'type' => 'int', 'min' => 0, 'max' => 120, 'default' => '15',
          'hint' => 'Bu seviyenin altındaki oyuncular PK korumasındadır.'],
        'mark_min_level' => ['label' => 'Lonca amblemi için lonca seviyesi', 'type' => 'int', 'min' => 0, 'max' => 20, 'default' => '3',
          'hint' => 'Amblem yükleyebilmek için gereken en düşük lonca seviyesi.'],
      ]],
      'kapasite' => ['title' => 'Kapasite', 'fields' => [
        'user_limit' => ['label' => 'Oyuncu sınırı', 'type' => 'int', 'min' => 0, 'max' => 32768, 'default' => '32768',
          'hint' => 'Toplam çevrimiçi oyuncu bu sayıya ulaşınca giriş "dolu" der. 0 = sınır yok.'],
        'CHANNEL_BUSY_MAX' => ['label' => '"Yoğun" durum eşiği', 'type' => 'int', 'min' => 1, 'max' => 100000, 'default' => '650',
          'hint' => 'Oyuncu sayısı bunu aşınca kanal durumu yoğun bildirilir.'],
        'CHANNEL_FULL_MAX' => ['label' => '"Dolu" durum eşiği', 'type' => 'int', 'min' => 1, 'max' => 100000, 'default' => '1200',
          'hint' => 'Oyuncu sayısı bunu aşınca kanal durumu dolu bildirilir. Yoğun eşiğinden büyük olmalı.'],
      ]],
      'oynanis' => ['title' => 'Oynanış', 'fields' => [
        'VIEW_RANGE' => ['label' => 'Görüş mesafesi', 'type' => 'int', 'min' => 3000, 'max' => 50000, 'default' => '20000',
          'hint' => 'Sunucunun oyuncuya karakter ve nesne gönderdiği mesafe. Düşük değer yükü azaltır.'],
        'pc_max_movement_speed' => ['label' => 'Oyuncu en yüksek hareket hızı', 'type' => 'int', 'min' => 100, 'max' => 2000, 'default' => '200',
          'hint' => 'Hareket hızı bonusları bu değerde sınırlanır.'],
        'mob_max_movement_speed' => ['label' => 'Canavar en yüksek hareket hızı', 'type' => 'int', 'min' => 100, 'max' => 2000, 'default' => '250',
          'hint' => 'Canavar hareket hızının üst sınırı.'],
        'empire_whisper' => ['label' => 'İmparatorluklar arası fısıltı', 'type' => 'bool', 'default' => '1',
          'options' => ['1' => 'Kısıtlı (dil yüzüğü gerekir)', '0' => 'Serbest'],
          'hint' => 'Farklı imparatorluktaki oyuncuların özel mesajlaşması.'],
      ]],
      'kisit' => ['title' => 'Kısıtlamalar', 'fields' => [
        'block_char_creation' => ['label' => 'Yeni karakter açma', 'type' => 'bool', 'default' => '0',
          'options' => ['0' => 'Açık', '1' => 'Kapalı'],
          'hint' => 'Kapalıyken oyuncular yeni karakter oluşturamaz.'],
        'CHECK_MULTIHACK' => ['label' => 'Multihack (kombo) denetimi', 'type' => 'bool', 'default' => '1',
          'options' => ['1' => 'Açık', '0' => 'Kapalı'],
          'hint' => 'Saldırı kombosu üzerinden hile denetimi.'],
      ]],
      'market' => ['title' => 'Market', 'fields' => [
        'MALL_URL' => ['label' => 'Nesne Market adresi', 'type' => 'url', 'default' => 'www.metin2.de',
          'hint' => 'http:// yazmadan alan adı ve yol. Oyun adresin sonuna /ishop ekler.'],
      ]],
    ];
  }

  /** @return array<string,array> anahtar => tanim */
  public function ConfigFields(): array
  {
    $out = [];
    foreach ($this->ConfigGroups() as $group) {
      $out += $group['fields'];
    }
    return $out;
  }

  /**
   * @return array<string,array{value:int,saved:bool}> kaydi olmayan bayrak oyundaki varsayilanla doner
   */
  public function ReadFlags($db, array $extra = []): array
  {
    $limits = $this->FlagLimits();
    foreach ($extra as $flag) {
      if ($this->IsMapFlag($flag)) {
        $limits[$flag] = [0, 1000, 0];
      }
    }
    $query = $db->table('quest')
      ->select('szName, lValue')
      ->where('dwPID', 0)
      ->groupStart()
        ->whereIn('szName', array_keys($limits))
        ->orLike('szName', 'map_', 'after')
      ->groupEnd()
      ->get();
    if ($query === false) {
      throw new \RuntimeException('quest tablosu okunamadi');
    }
    $out = [];
    foreach ($limits as $flag => $limit) {
      $out[$flag] = ['value' => $limit[2], 'saved' => false];
    }
    foreach ($query->getResultArray() as $row) {
      if (isset($out[$row['szName']]) || $this->IsMapFlag($row['szName'])) {
        $out[$row['szName']] = ['value' => (int) $row['lValue'], 'saved' => true];
      }
    }
    return $out;
  }

  /**
   * @param mixed $input bayrak => deger
   * @return array{0:array<string,int>,1:string[]} [gecerli degerler, hatalar]
   */
  public function ValidateFlags($input): array
  {
    $limits = $this->FlagLimits();
    $values = [];
    $errors = [];
    if (!is_array($input) || !$input) {
      return [[], ['Degistirilecek ayar yok']];
    }
    foreach ($input as $flag => $raw) {
      if ($this->IsMapFlag((string) $flag)) {
        $limits[$flag] = [0, 1000, 0];
      }
      if (!isset($limits[$flag]) || strpos((string) $flag, 'boost_') === 0) {
        $errors[] = 'Bilinmeyen ayar';
        continue;
      }
      list($min, $max) = $limits[$flag];
      if (!is_string($raw) || !preg_match('/\A\d{1,6}\z/', $raw) || (int) $raw < $min || (int) $raw > $max) {
        $errors[] = $flag . ': ' . $min . '-' . $max . ' arasında tam sayı olmalı';
        continue;
      }
      $values[$flag] = (int) $raw;
    }
    return [$values, $errors];
  }

  /**
   * Degisen bayraklari oyuna gonderir ve veritabanindan dogrular.
   *
   * @param array<string,int> $values dogrulanmis degerler
   * @return array{ok:bool,confirmed:bool,msg:string,changed:array}
   */
  public function ApplyFlags($db, array $values): array
  {
    // Once okuma: veritabani erisilemiyorsa canli oyuna komut gonderme.
    $names = array_keys($values);
    $current = $this->ReadFlags($db, $names);
    $changed = [];
    foreach ($values as $flag => $value) {
      if ($current[$flag]['value'] !== $value) {
        $changed[$flag] = ['old' => $current[$flag]['value'], 'new' => $value];
      }
    }
    if (!$changed) {
      return ['ok' => true, 'confirmed' => true, 'msg' => 'Değerler zaten güncel.', 'changed' => []];
    }

    $sender = model('SistemKontrol_model');
    $sent = [];
    foreach ($changed as $flag => $change) {
      $res = $sender->SendEventFlag($flag, $change['new']);
      if (!$res['ok']) {
        $msg = 'Sunucuya gönderilemedi (' . $flag . '): ' . $res['detail'];
        if ($sent) {
          $msg .= '. Önceden gönderilenler: ' . implode(', ', array_keys($sent));
        }
        return ['ok' => false, 'confirmed' => false, 'msg' => $msg, 'changed' => $sent];
      }
      $sent[$flag] = $change;
    }

    // db sunucusu kaydi asenkron yazar; en fazla ~3 sn bekle.
    $pending = $sent;
    for ($i = 0; $i < 12 && $pending; $i++) {
      $now = $this->ReadFlags($db, $names);
      foreach ($pending as $flag => $change) {
        // 0'a donen (varsayilani 0 olan) bayragin satiri olmayabilir
        if ($now[$flag]['value'] === $change['new'] && ($now[$flag]['saved'] || $change['new'] === 0)) {
          unset($pending[$flag]);
        }
      }
      if ($pending) {
        usleep(250000);
      }
    }
    if ($pending) {
      return [
        'ok' => true,
        'confirmed' => false,
        'msg' => 'Komut core tarafından alındı ancak veritabanında doğrulanamadı: ' . implode(', ', array_keys($pending)),
        'changed' => $sent,
      ];
    }
    return ['ok' => true, 'confirmed' => true, 'msg' => count($sent) . ' ayar canlı oyuna uygulandı (doğrulandı).', 'changed' => $sent];
  }

  /** Oyuncu duyurusu (oyun latin5 bekler). */
  public function Announce(string $text): bool
  {
    $latin = @iconv('UTF-8', 'ISO-8859-9//TRANSLIT', $text);
    $res = (new \App\Libraries\OyunKomut())->Notice($latin === false ? $text : $latin);
    return !empty($res['ok']);
  }

  /* ---------- oran profilleri (panel dosyasinda) ---------- */

  private function ProfileFile(): string
  {
    return WRITEPATH . 'genel_ayar_profiller.json';
  }

  /** @return array<string,array<string,int>> ad => bayrak => deger */
  public function Profiles(): array
  {
    $file = $this->ProfileFile();
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
    return is_array($data) ? $data : [];
  }

  /** $values null ise profil silinir. */
  public function SaveProfile(string $name, ?array $values): bool
  {
    $all = $this->Profiles();
    if ($values === null) {
      unset($all[$name]);
    } else {
      $all[$name] = $values;
    }
    return file_put_contents($this->ProfileFile(), json_encode((object) $all, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
  }

  /** Son canli degisiklikler (panel islem kayitlari). */
  public function History(int $limit = 15): array
  {
    $rows = \Config\Database::connect()->table('logs')
      ->select('logs.log_content, logs.log_date, users.user_name')
      ->join('users', 'users.user_id = logs.log_user_id', 'left')
      ->where('logs.log_link', 'GenelAyarlar/Index')
      ->orderBy('logs.log_id', 'desc')
      ->limit($limit)
      ->get();
    if ($rows === false) {
      return [];
    }
    $out = [];
    foreach ($rows->getResultArray() as $row) {
      preg_match_all('/([a-z0-9_]+) (\d+)>(\d+)/', $row['log_content'], $m, PREG_SET_ORDER);
      $old = [];
      if (strpos($row['log_content'], '(canli)') !== false) {
        foreach ($m as $pair) {
          $old[$pair[1]] = (int) $pair[2];
        }
      }
      $out[] = ['date' => $row['log_date'], 'user' => $row['user_name'], 'text' => $row['log_content'], 'old' => $old];
    }
    return $out;
  }

  /** @return array{ok:bool,error?:string,cores?:string[],values?:array} */
  public function ReadConfig(): array
  {
    $res = $this->ControlApi('/config_get', 8);
    if (!empty($res['ok']) && (!isset($res['cores'], $res['values']) || !is_array($res['values']))) {
      return ['ok' => false, 'error' => 'API yanıtı beklenen biçimde değil'];
    }
    return $res;
  }

  /**
   * @param mixed $input anahtar => deger
   * @return array{0:array<string,string>,1:string[]}
   */
  public function ValidateConfig($input): array
  {
    $fields = $this->ConfigFields();
    $values = [];
    $errors = [];
    if (!is_array($input) || !$input) {
      return [[], ['Degistirilecek ayar yok']];
    }
    foreach ($input as $key => $raw) {
      if (!isset($fields[$key]) || !is_string($raw)) {
        $errors[] = 'Bilinmeyen ayar';
        continue;
      }
      $def = $fields[$key];
      $raw = trim($raw);
      if ($def['type'] === 'url') {
        $raw = preg_replace('#\Ahttps?://#i', '', $raw);
        if (strlen($raw) > 180 || !preg_match('#\A[A-Za-z0-9](?:[A-Za-z0-9.\-]*[A-Za-z0-9])?(?::\d{1,5})?(?:/[A-Za-z0-9._~\-/]*)?\z#', $raw)) {
          $errors[] = $def['label'] . ': geçersiz adres';
          continue;
        }
      } elseif ($def['type'] === 'bool') {
        if ($raw !== '0' && $raw !== '1') {
          $errors[] = $def['label'] . ': geçersiz seçim';
          continue;
        }
      } else {
        if (!preg_match('/\A\d{1,6}\z/', $raw) || (int) $raw < $def['min'] || (int) $raw > $def['max']) {
          $errors[] = $def['label'] . ': ' . $def['min'] . '-' . $def['max'] . ' arasında tam sayı olmalı';
          continue;
        }
        $raw = (string) (int) $raw;
      }
      $values[$key] = $raw;
    }
    return [$values, $errors];
  }

  /** @param array<string,string> $values dogrulanmis degerler */
  public function WriteConfig(array $values): array
  {
    $parts = [];
    foreach ($values as $key => $value) {
      $parts[] = 'set=' . rawurlencode($key . '=' . $value);
    }
    return $this->ControlApi('/config_set?' . implode('&', $parts), 25);
  }

  private function ControlApi(string $pathQuery, int $timeout): array
  {
    if (!defined('SERVER_CONTROL_URL') || !defined('SERVER_CONTROL_TOKEN')) {
      return ['ok' => false, 'error' => 'Settings.php içinde sunucu kontrol API ayarı yok'];
    }
    $url = parse_url(SERVER_CONTROL_URL);
    $host = $url['host'] ?? '';
    $port = (int) ($url['port'] ?? 19501);
    $fp = @fsockopen($host, $port, $errno, $errstr, 3);
    if (!$fp) {
      return ['ok' => false, 'error' => "Kontrol API'ye bağlanılamadı ($host:$port)"];
    }
    stream_set_timeout($fp, $timeout);
    fwrite($fp, "GET {$pathQuery} HTTP/1.0\r\n"
      . "Host: {$host}\r\n"
      . 'X-Control-Token: ' . SERVER_CONTROL_TOKEN . "\r\n"
      . "Connection: close\r\n\r\n");
    $raw = '';
    while (!feof($fp)) {
      $chunk = fread($fp, 8192);
      if ($chunk === false || $chunk === '') {
        break;
      }
      $raw .= $chunk;
      if (strlen($raw) > 500000) {
        break;
      }
    }
    fclose($fp);
    $pos = strpos($raw, "\r\n\r\n");
    $json = $pos === false ? null : json_decode(substr($raw, $pos + 4), true);
    if (!is_array($json)) {
      return ['ok' => false, 'error' => 'Kontrol API yanıt vermedi'];
    }
    if (empty($json['ok'])) {
      $error = (string) ($json['error'] ?? 'bilinmeyen hata');
      if ($error === 'unknown action') {
        $error = 'Sunucudaki kontrol API eski sürüm (config ucu yok)';
      }
      $json['ok'] = false;
      $json['error'] = $error;
    }
    return $json;
  }
}
