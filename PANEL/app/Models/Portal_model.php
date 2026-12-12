<?php
namespace App\Models;

/**
 * Oyuncu portali veri katmani (yalnizca okuma + hesap dogrulama/kayit).
 *
 *  - Site ayarlari ve haberler: webshop veritabani (SiteVitrin ile ayni tablolar: settings, patch)
 *  - Hesap, karakter, lonca: oyun veritabani (account / player)
 * Panelin kendi modellerine dokunmaz; kayit icin HesapKayit_model'i kullanir.
 */
class Portal_model
{
  const CACHE_SECONDS = 60;
  const MAX_FAIL = 6;          // ayni IP + kullanici icin
  const LOCK_SECONDS = 600;

  private $game = null;
  private $shop = null;

  /* ---------------------------------------------------------------- baglantilar */

  public function Game()
  {
    if ($this->game === null) {
      $this->game = \Config\Database::connect('metin2');
      $this->game->initialize();
    }
    return $this->game;
  }

  private function Shop()
  {
    if ($this->shop === null) {
      $this->shop = \Config\Database::connect('webshop');
      $this->shop->initialize();
    }
    return $this->shop;
  }

  /** Oyun veritabani latin5 doner; sayfa UTF-8. */
  public function Utf8($s): string
  {
    $s = (string) $s;
    if ($s === '' || mb_check_encoding($s, 'UTF-8')) {
      return $s;
    }
    return (string) mb_convert_encoding($s, 'UTF-8', 'ISO-8859-9');
  }

  private function Cached(string $key, callable $load)
  {
    try {
      $cache = \Config\Services::cache();
      $hit = $cache->get('portal_' . $key);
      if ($hit !== null) {
        return $hit;
      }
      $value = $load();
      $cache->save('portal_' . $key, $value, self::CACHE_SECONDS);
      return $value;
    } catch (\Throwable $e) {
      log_message('error', 'Portal cache/' . $key . ': ' . $e->getMessage());
      try {
        return $load();
      } catch (\Throwable $e2) {
        log_message('error', 'Portal ' . $key . ': ' . $e2->getMessage());
        return null;
      }
    }
  }

  /* ---------------------------------------------------------------- ayarlar / haberler */

  public function Ayarlar(): array
  {
    $out = $this->Cached('ayar', function () {
      return model('SiteVitrin_model')->Settings($this->Shop());
    });
    $out = is_array($out) ? $out : [];
    $defaults = ['oyun_adi' => 'Metin2', 'slogan' => '', 'logo' => '', 'tanitim' => '#', 'youtube' => '#',
                 'facebook' => '#', 'instagram' => '#', 'forum' => '#', 'register_status' => '1'];
    foreach ($defaults as $k => $v) {
      if (!isset($out[$k]) || $out[$k] === '') {
        $out[$k] = $v;
      }
    }
    return $out;
  }

  public function Haberler(int $limit = 8): array
  {
    $rows = $this->Cached('haber', function () {
      return $this->Shop()->query('SELECT id, title, content2, image, tarih FROM patch ORDER BY id DESC LIMIT 30')->getResultArray();
    });
    return array_slice(is_array($rows) ? $rows : [], 0, $limit);
  }

  public function Haber(int $id): ?array
  {
    try {
      return $this->Shop()->query('SELECT * FROM patch WHERE id = ?', [$id])->getRowArray() ?: null;
    } catch (\Throwable $e) {
      log_message('error', 'Portal haber: ' . $e->getMessage());
      return null;
    }
  }

  /* ---------------------------------------------------------------- istatistik / siralama */

  public function Istatistik(): array
  {
    $s = $this->Cached('istatistik', function () {
      $db = $this->Game();
      return [
        'hesap'   => (int) ($db->query('SELECT COUNT(*) c FROM account.account')->getRow()->c ?? 0),
        'karakter' => (int) ($db->query("SELECT COUNT(*) c FROM player.player WHERE name NOT LIKE '[%'")->getRow()->c ?? 0),
        'lonca'   => (int) ($db->query('SELECT COUNT(*) c FROM player.guild')->getRow()->c ?? 0),
      ];
    });
    return is_array($s) ? $s : ['hesap' => 0, 'karakter' => 0, 'lonca' => 0];
  }

  public function Oyuncular(int $limit = 5, int $offset = 0): array
  {
    $limit = max(1, min(100, $limit));
    $offset = max(0, min(5000, $offset));
    $rows = $this->Cached("oyuncu_{$limit}_{$offset}", function () use ($limit, $offset) {
      $sql = "SELECT p.id, p.name, p.job, p.level, p.playtime, pi.empire, g.name AS guild_name
              FROM player.player p
              LEFT JOIN player.player_index pi ON pi.id = p.account_id
              LEFT JOIN player.guild_member gm ON gm.pid = p.id
              LEFT JOIN player.guild g ON g.id = gm.guild_id
              WHERE p.name NOT LIKE '[%'
              ORDER BY p.level DESC, p.playtime DESC, p.exp DESC
              LIMIT $offset, $limit";
      return $this->Game()->query($sql)->getResultArray();
    });
    $rows = is_array($rows) ? $rows : [];
    foreach ($rows as &$r) {
      $r['name'] = $this->Utf8($r['name']);
      $r['guild_name'] = $this->Utf8($r['guild_name'] ?? '');
    }
    unset($r);
    return $rows;
  }

  public function Loncalar(int $limit = 5, int $offset = 0): array
  {
    $limit = max(1, min(100, $limit));
    $offset = max(0, min(5000, $offset));
    $rows = $this->Cached("lonca_{$limit}_{$offset}", function () use ($limit, $offset) {
      $sql = "SELECT g.id, g.name, g.level, g.win, g.draw, g.loss, g.ladder_point, p.name AS master_name
              FROM player.guild g
              LEFT JOIN player.player p ON p.id = g.master
              ORDER BY g.ladder_point DESC, g.level DESC
              LIMIT $offset, $limit";
      return $this->Game()->query($sql)->getResultArray();
    });
    $rows = is_array($rows) ? $rows : [];
    foreach ($rows as &$r) {
      $r['name'] = $this->Utf8($r['name']);
      $r['master_name'] = $this->Utf8($r['master_name'] ?? '');
    }
    unset($r);
    return $rows;
  }

  public static function JobName($job): string
  {
    $names = [0 => 'Savaşçı', 1 => 'Ninja', 2 => 'Sura', 3 => 'Şaman'];
    return $names[((int) $job) % 4] ?? '?';
  }

  public static function EmpireName($empire): string
  {
    $names = [1 => 'Shinsoo', 2 => 'Chunjo', 3 => 'Jinno'];
    return $names[(int) $empire] ?? '—';
  }

  /* ---------------------------------------------------------------- hesap */

  /** Basarisiz deneme sayaci: ayni IP + kullanici adi. */
  private function FailKey(string $login, string $ip): string
  {
    return 'portal_fail_' . md5(strtolower($login) . '|' . $ip);
  }

  public function Kilitli(string $login, string $ip): bool
  {
    try {
      return (int) \Config\Services::cache()->get($this->FailKey($login, $ip)) >= self::MAX_FAIL;
    } catch (\Throwable $e) {
      return false;
    }
  }

  private function Hata(string $login, string $ip): void
  {
    try {
      $cache = \Config\Services::cache();
      $key = $this->FailKey($login, $ip);
      $cache->save($key, (int) $cache->get($key) + 1, self::LOCK_SECONDS);
    } catch (\Throwable $e) {
      // sayac yazilamazsa giris yine de reddedilir, yalnizca kilit calismaz
    }
  }

  private function Temizle(string $login, string $ip): void
  {
    try {
      \Config\Services::cache()->delete($this->FailKey($login, $ip));
    } catch (\Throwable $e) {
    }
  }

  /**
   * @return array ['ok'=>bool, 'error'=>string, 'account'=>array]
   */
  public function GirisDene(string $login, string $pass, string $ip): array
  {
    if (!preg_match('/^[A-Za-z0-9_]{2,30}\z/', $login) || $pass === '' || strlen($pass) > 64) {
      return ['ok' => false, 'error' => 'Kullanıcı adı veya şifre hatalı.'];
    }
    if ($this->Kilitli($login, $ip)) {
      return ['ok' => false, 'error' => 'Çok fazla hatalı deneme. 10 dakika sonra tekrar deneyin.'];
    }
    try {
      $row = $this->Game()->query(
        'SELECT id, login, password, status, email FROM account.account WHERE login = ? LIMIT 1', [$login]
      )->getRowArray();
    } catch (\Throwable $e) {
      log_message('error', 'Portal giris: ' . $e->getMessage());
      return ['ok' => false, 'error' => 'Oyun veritabanına şu an ulaşılamıyor. Lütfen sonra tekrar deneyin.'];
    }
    $hash = '*' . strtoupper(sha1(sha1($pass, true)));
    if (!$row || !hash_equals(strtoupper((string) $row['password']), $hash)) {
      $this->Hata($login, $ip);
      return ['ok' => false, 'error' => 'Kullanıcı adı veya şifre hatalı.'];
    }
    $this->Temizle($login, $ip);
    if (strtoupper((string) $row['status']) !== 'OK') {
      return ['ok' => false, 'error' => 'Bu hesap engellenmiş. Destek ile iletişime geçin.'];
    }
    return ['ok' => true, 'account' => $row];
  }

  public function Hesap(int $id): ?array
  {
    try {
      $row = $this->Game()->query(
        'SELECT id, login, email, status, cash, mileage, create_time, last_play FROM account.account WHERE id = ? LIMIT 1', [$id]
      )->getRowArray();
      return $row ?: null;
    } catch (\Throwable $e) {
      log_message('error', 'Portal hesap: ' . $e->getMessage());
      return null;
    }
  }

  public function Karakterler(int $accountId): array
  {
    try {
      $rows = $this->Game()->query(
        'SELECT p.name, p.job, p.level, p.playtime, p.last_play, g.name AS guild_name
         FROM player.player p
         LEFT JOIN player.guild_member gm ON gm.pid = p.id
         LEFT JOIN player.guild g ON g.id = gm.guild_id
         WHERE p.account_id = ? ORDER BY p.level DESC', [$accountId]
      )->getResultArray();
    } catch (\Throwable $e) {
      log_message('error', 'Portal karakterler: ' . $e->getMessage());
      return [];
    }
    foreach ($rows as &$r) {
      $r['name'] = $this->Utf8($r['name']);
      $r['guild_name'] = $this->Utf8($r['guild_name'] ?? '');
    }
    unset($r);
    return $rows;
  }

  /** Yeni hesap: panelin kendi dogrulamali kayit mantigi (paket yok, durum OK). */
  public function Kayit(string $login, string $pass, string $email, string $social): array
  {
    return model('HesapKayit_model')->Create([
      'login' => $login, 'password' => $pass, 'email' => $email, 'social_id' => $social,
      'status' => 'OK', 'cash' => '0', 'mileage' => '0',
    ], $this->Game());
  }

  public function EmailKullanimda(string $email): bool
  {
    try {
      return (bool) $this->Game()->query('SELECT id FROM account.account WHERE email = ? LIMIT 1', [$email])->getRow();
    } catch (\Throwable $e) {
      return false;
    }
  }
}
