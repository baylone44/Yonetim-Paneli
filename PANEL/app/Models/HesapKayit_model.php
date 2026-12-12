<?php
namespace App\Models;

/**
 * account.account (FreeBSD game DB) uzerinde hesap acma islemleri.
 *
 * Tablo MyISAM oldugu icin transaction yok; bu yuzden tum dogrulama
 * ilk INSERT'ten once yapilir.
 */
class HesapKayit_model
{
  const MAX_BULK = 50;
  const MAX_COIN = 100000000;
  const MAX_PREMIUM_DAYS = 3650; // UNIX_TIMESTAMP 2038 sinirinin altinda kalir
  const ZERO_DATE = '0000-00-00 00:00:00';

  /** account kolonu => panelde gorunen ad (standart Metin2 auth eslesmesi) */
  const PREMIUMS = [
    'silver_expire'          => 'Tecrübe (EXP)',
    'gold_expire'            => 'Nesne düşürme',
    'money_drop_rate_expire' => 'Yang düşürme',
    'autoloot_expire'        => 'Otomatik toplama',
    'safebox_expire'         => 'Geniş depo',
    'fish_mind_expire'       => 'Balıkçılık',
    'marriage_fast_expire'   => 'Evlilik puanı',
  ];

  public $table = 'account.account';

  private $columnCache = null;

  /** MySQL PASSWORD() = '*' + UPPER(SHA1(SHA1(plain, binary))) */
  public function HashPassword(string $plain): string
  {
    return '*' . strtoupper(sha1(sha1($plain, true)));
  }

  public function RandomSocialId(): string
  {
    return (string) random_int(1000000, 9999999);
  }

  /** Karistirilan karakterler (0/O, 1/l/I) kullanilmaz */
  public function RandomPassword(int $length = 10): string
  {
    $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
    $digits = '23456789';
    $all = $letters . $digits;
    do {
      $out = '';
      for ($i = 0; $i < $length; $i++) {
        $out .= $all[random_int(0, strlen($all) - 1)];
      }
    } while (!preg_match('/[A-Za-z]/', $out) || !preg_match('/\d/', $out));
    return $out;
  }

  public function IsValidLogin(string $login): bool
  {
    return (bool) preg_match('/^[A-Za-z0-9_]{2,30}\z/', $login);
  }

  /** Oyun istemcisi sifreyi ASCII gonderir; Turkce karakter/bosluk giriste tutmaz */
  private function PasswordError(string $pass): ?string
  {
    if (!preg_match('/^[\x21-\x7E]{4,16}\z/', $pass)) {
      return 'Şifre 4-16 karakter olmalı; boşluk ve Türkçe karakter kullanılamaz';
    }
    return null;
  }

  public function LoginExists(string $login, $db): bool
  {
    $row = $db->query(
      'SELECT id FROM ' . $this->table . ' WHERE login = ' . $db->escape($login) . ' LIMIT 1'
    )->getRow();
    return $row !== null;
  }

  /** @return array name => ['type'=>, 'null'=>, 'default'=>, 'extra'=>] */
  private function Columns($db): array
  {
    if ($this->columnCache === null) {
      $out = [];
      foreach ($db->query('SHOW COLUMNS FROM ' . $this->table)->getResultArray() as $r) {
        $out[$r['Field']] = [
          'type'    => strtolower((string) $r['Type']),
          'null'    => $r['Null'] === 'YES',
          'default' => $r['Default'],
          'extra'   => (string) $r['Extra'],
        ];
      }
      $this->columnCache = $out;
    }
    return $this->columnCache;
  }

  /**
   * Hesap paketi (durum, EP, EM, premium) dogrulamasi.
   * @return array ['ok'=>true, ...] veya ['ok'=>false, 'error'=>]
   */
  public function ParsePackage(array $data): array
  {
    $status = strtoupper(trim((string) ($data['status'] ?? 'OK')));
    if ($status !== 'OK' && $status !== 'BLOCK') {
      return ['ok' => false, 'error' => 'Durum OK veya BLOCK olmalı'];
    }

    $numbers = [];
    foreach (['cash' => 'EP', 'mileage' => 'Ejderha Markası'] as $key => $label) {
      $raw = trim((string) ($data[$key] ?? ''));
      if ($raw === '') {
        $raw = '0';
      }
      if (!preg_match('/^\d{1,9}\z/', $raw) || (int) $raw > self::MAX_COIN) {
        return ['ok' => false, 'error' => $label . ' 0 ile ' . number_format(self::MAX_COIN, 0, ',', '.') . ' arasında tam sayı olmalı'];
      }
      $numbers[$key] = (int) $raw;
    }

    $rawDays = trim((string) ($data['premium_days'] ?? ''));
    if ($rawDays === '') {
      $rawDays = '0';
    }
    if (!preg_match('/^\d{1,4}\z/', $rawDays) || (int) $rawDays > self::MAX_PREMIUM_DAYS) {
      return ['ok' => false, 'error' => 'Premium süresi 0-' . self::MAX_PREMIUM_DAYS . ' gün olmalı'];
    }
    $days = (int) $rawDays;

    $selected = array_values(array_intersect(
      array_keys(self::PREMIUMS),
      array_map('strval', (array) ($data['premiums'] ?? []))
    ));
    if ($days > 0 && !$selected) {
      return ['ok' => false, 'error' => 'Premium süresi girildi ama premium türü seçilmedi'];
    }
    if ($days === 0 && $selected) {
      return ['ok' => false, 'error' => 'Premium türü seçildi ama süre (gün) girilmedi'];
    }

    return [
      'ok'           => true,
      'status'       => $status,
      'cash'         => $numbers['cash'],
      'mileage'      => $numbers['mileage'],
      'premium_days' => $days,
      'premiums'     => $selected,
    ];
  }

  /** Tek hesap acar. Bos e-posta ve silme kodu otomatik doldurulur. */
  public function Create(array $data, $db): array
  {
    $login = trim((string) ($data['login'] ?? ''));
    $pass = (string) ($data['password'] ?? '');
    $email = trim((string) ($data['email'] ?? ''));
    $social = trim((string) ($data['social_id'] ?? ''));

    if (!$this->IsValidLogin($login)) {
      return ['ok' => false, 'error' => 'Kullanıcı adı 2-30 karakter olmalı (harf, rakam, _)'];
    }
    if ($error = $this->PasswordError($pass)) {
      return ['ok' => false, 'error' => $error];
    }
    if ($email === '') {
      $email = $login . '@local.game';
    } elseif (strlen($email) > 64 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return ['ok' => false, 'error' => 'E-posta geçersiz (en fazla 64 karakter)'];
    }
    if ($social === '') {
      $social = $this->RandomSocialId();
    } elseif (!preg_match('/^\d{7}\z/', $social)) {
      return ['ok' => false, 'error' => 'Karakter silme kodu tam 7 rakam olmalı'];
    }

    $package = $this->ParsePackage($data);
    if (!$package['ok']) {
      return $package;
    }

    try {
      if ($this->LoginExists($login, $db)) {
        return ['ok' => false, 'error' => 'Bu kullanıcı adı zaten kayıtlı'];
      }
      $id = $this->Insert($login, $pass, $email, $social, $package, $db);
    } catch (\Throwable $e) {
      if ((int) $e->getCode() === 1062) {
        return ['ok' => false, 'error' => 'Bu kullanıcı adı zaten kayıtlı'];
      }
      log_message('error', 'HesapKayit insert: ' . $e->getMessage());
      return ['ok' => false, 'error' => 'Veritabanı hatası: ' . $this->ToUtf8($e->getMessage())];
    }

    return [
      'ok'           => true,
      'id'           => $id,
      'login'        => $login,
      'password'     => $pass,
      'social_id'    => $social,
      'email'        => $email,
      'status'       => $package['status'],
      'cash'         => $package['cash'],
      'mileage'      => $package['mileage'],
      'premium_days' => $package['premium_days'],
      'premiums'     => array_values(array_intersect_key(self::PREMIUMS, array_flip($package['premiums']))),
    ];
  }

  private function Insert(string $login, string $pass, string $email, string $social, array $package, $db): int
  {
    $cols = $this->Columns($db);
    $values = [
      'login'     => $db->escape($login),
      'password'  => $db->escape($this->HashPassword($pass)),
      'social_id' => $db->escape($social),
      'email'     => $db->escape($email),
      'status'    => $db->escape($package['status']),
    ];

    if (isset($cols['create_time'])) {
      $values['create_time'] = 'NOW()';
    }
    if (isset($cols['availDt'])) {
      $values['availDt'] = $db->escape(self::ZERO_DATE);
    }

    // Istenen bir deger kolonu yoksa sessizce atlama, hata ver
    foreach (['cash', 'mileage'] as $key) {
      if (isset($cols[$key])) {
        $values[$key] = (string) (int) $package[$key];
      } elseif ($package[$key] > 0) {
        throw new \RuntimeException('account tablosunda ' . $key . ' kolonu yok');
      }
    }
    foreach (array_keys(self::PREMIUMS) as $key) {
      $wanted = in_array($key, $package['premiums'], true);
      if (!isset($cols[$key])) {
        if ($wanted) {
          throw new \RuntimeException('account tablosunda ' . $key . ' kolonu yok');
        }
        continue;
      }
      $values[$key] = $wanted
        ? 'DATE_ADD(NOW(), INTERVAL ' . (int) $package['premium_days'] . ' DAY)'
        : $db->escape(self::ZERO_DATE);
    }

    // NOT NULL olup varsayilani olmayan kolonlar (ban_*, web_ip vb.)
    foreach ($cols as $name => $meta) {
      if (isset($values[$name]) || $meta['null'] || $meta['default'] !== null
          || strpos($meta['extra'], 'auto_increment') !== false) {
        continue;
      }
      if (preg_match('/^(datetime|timestamp)/', $meta['type'])) {
        $values[$name] = $db->escape(self::ZERO_DATE);
      } elseif (preg_match('/^date/', $meta['type'])) {
        $values[$name] = $db->escape('0000-00-00');
      } elseif (preg_match('/int|decimal|float|double|bit/', $meta['type'])) {
        $values[$name] = '0';
      } else {
        $values[$name] = "''";
      }
    }

    $db->query(
      'INSERT INTO ' . $this->table . ' (`' . implode('`, `', array_keys($values)) . '`) VALUES ('
      . implode(', ', $values) . ')'
    );
    return (int) $db->insertID();
  }

  /**
   * Seri test hesabi: onek + sirali numara (test001, test002 ...).
   * Zaten kayitli olanlar atlanir.
   */
  public function CreateBulk(array $data, $db): array
  {
    $prefix = trim((string) ($data['prefix'] ?? ''));
    $start = trim((string) ($data['start'] ?? '1'));
    $count = trim((string) ($data['count'] ?? ''));
    $digits = (int) ($data['digits'] ?? 3);
    $mode = (string) ($data['password_mode'] ?? 'random');
    $shared = (string) ($data['password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9]{2,24}\z/', $prefix)) {
      return ['ok' => false, 'error' => 'Ön ek 2-24 karakter olmalı (yalnızca harf ve rakam)'];
    }
    if (!preg_match('/^\d{1,5}\z/', $start)) {
      return ['ok' => false, 'error' => 'Başlangıç numarası 0-99999 olmalı'];
    }
    if (!preg_match('/^\d{1,3}\z/', $count) || (int) $count < 1 || (int) $count > self::MAX_BULK) {
      return ['ok' => false, 'error' => 'Adet 1-' . self::MAX_BULK . ' arasında olmalı'];
    }
    if ($digits < 1 || $digits > 5) {
      return ['ok' => false, 'error' => 'Hane sayısı 1-5 olmalı'];
    }
    if ($mode === 'same') {
      if ($error = $this->PasswordError($shared)) {
        return ['ok' => false, 'error' => $error];
      }
    } elseif ($mode !== 'random') {
      return ['ok' => false, 'error' => 'Şifre modu geçersiz'];
    }

    $package = $this->ParsePackage($data);
    if (!$package['ok']) {
      return $package;
    }

    $logins = [];
    for ($i = 0; $i < (int) $count; $i++) {
      $login = $prefix . str_pad((string) ((int) $start + $i), $digits, '0', STR_PAD_LEFT);
      if (!$this->IsValidLogin($login)) {
        return ['ok' => false, 'error' => 'Üretilen ad 30 karakteri aşıyor: ' . $login];
      }
      $logins[] = $login;
    }

    $created = [];
    $skipped = [];
    $error = null;
    foreach ($logins as $login) {
      try {
        if ($this->LoginExists($login, $db)) {
          $skipped[] = $login;
          continue;
        }
      } catch (\Throwable $e) {
        $error = 'Veritabanı hatası: ' . $this->ToUtf8($e->getMessage());
        break;
      }
      $res = $this->Create(array_merge($data, [
        'login'     => $login,
        'password'  => $mode === 'same' ? $shared : $this->RandomPassword(),
        'email'     => '',
        'social_id' => '',
      ]), $db);
      if (!$res['ok']) {
        $error = $login . ': ' . $res['error'];
        break;
      }
      unset($res['ok']);
      $created[] = $res;
    }

    if (!$created) {
      return ['ok' => false, 'error' => $error ?: 'Hiç hesap açılmadı: bu aralıktaki adların tamamı kayıtlı'];
    }
    // Yarida kalsa bile acilan hesaplarin sifreleri kaybolmamali
    return ['ok' => true, 'created' => $created, 'skipped' => $skipped, 'warning' => $error];
  }

  /** Son hesaplar; $search doluysa kullanici adi / e-posta icinde arar */
  public function Recent(int $limit, $db, string $search = ''): array
  {
    $limit = max(1, min(100, $limit));
    $where = '';
    if ($search !== '') {
      $like = "'%" . $db->escapeLikeString(substr($search, 0, 64)) . "%' ESCAPE '!'";
      $where = ' WHERE login LIKE ' . $like . ' OR email LIKE ' . $like;
    }
    $premium = [];
    foreach (array_keys(self::PREMIUMS) as $col) {
      $premium[] = 'IFNULL(' . $col . " > NOW(), 0)";
    }

    try {
      $rows = $db->query(
        'SELECT id, login, email, social_id, status, create_time, cash, mileage,'
        . ' (' . implode(' + ', $premium) . ') AS premium_count,'
        . ' IFNULL(availDt > NOW(), 0) AS banned'
        . ' FROM ' . $this->table . $where . ' ORDER BY id DESC LIMIT ' . $limit
      )->getResultArray();
    } catch (\Throwable $e) {
      log_message('error', 'HesapKayit liste: ' . $e->getMessage());
      return ['ok' => false, 'rows' => []];
    }

    $out = [];
    foreach ($rows as $r) {
      $out[] = [
        'id'          => (int) $r['id'],
        'login'       => $this->ToUtf8((string) $r['login']),
        'email'       => $this->ToUtf8((string) $r['email']),
        'social_id'   => $this->ToUtf8((string) $r['social_id']),
        'status'      => $this->ToUtf8((string) $r['status']),
        'active'      => ($this->IsActiveStatus($r['status']) && !(int) $r['banned']) ? 1 : 0,
        'banned'      => (int) $r['banned'],
        'cash'        => (int) $r['cash'],
        'mileage'     => (int) $r['mileage'],
        'premium'     => (int) $r['premium_count'],
        'create_time' => (string) $r['create_time'],
      ];
    }
    return ['ok' => true, 'rows' => $out];
  }

  public function Stats($db): ?array
  {
    try {
      $r = $db->query(
        'SELECT COUNT(*) AS total,'
        . " SUM(status = 'OK' AND IFNULL(availDt > NOW(), 0) = 0) AS active,"
        . " SUM(status <> 'OK' OR IFNULL(availDt > NOW(), 0) = 1) AS blocked,"
        . ' SUM(create_time >= CURDATE()) AS today'
        . ' FROM ' . $this->table
      )->getRowArray();
      return array_map('intval', $r);
    } catch (\Throwable $e) {
      log_message('error', 'HesapKayit istatistik: ' . $e->getMessage());
      return null;
    }
  }

  /** DB baglantisi latin5; json_encode icin UTF-8'e cevir */
  private function ToUtf8(string $s): string
  {
    return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9');
  }

  public function IsActiveStatus($status): bool
  {
    return strtoupper(trim((string) $status)) === 'OK';
  }

  /** Panelden yanlis yazilmis status=1 hesaplarini OK yap */
  public function RepairStatuses($db): array
  {
    try {
      $db->query('UPDATE ' . $this->table . " SET status = 'OK' WHERE status IN ('1', 'true', 'yes')");
      return ['ok' => true, 'fixed' => $db->affectedRows()];
    } catch (\Throwable $e) {
      log_message('error', 'HesapKayit durum duzeltme: ' . $e->getMessage());
      return ['ok' => false, 'error' => $this->ToUtf8($e->getMessage()), 'fixed' => 0];
    }
  }
}
