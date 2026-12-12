<?php
namespace App\Models;

/**
 * Site Vitrin Yonetimi - Hira oyuncu sitesinin veritabanindaki (webshop -> lotusmtc_site)
 * settings, pack (indirme linkleri) ve patch (haberler/duyurular) tablolarini yonetir.
 */
class SiteVitrin_model
{
  const TABLES = ['settings', 'pack', 'patch'];

  /** Izin verilen vitrin ayarlari */
  const ALLOWED_KEYS = [
    // Genel & Oyun Tanitimi / Rehber
    'oyun_adi', 'slogan', 'logo', 'tanitim', 'forum',
    'footer_name', 'footer_link', 'register_status',
    'total_online_status', 'online',
    'today_login_status', 'todaylogin',
    'total_account_status', 'totalaccount',
    'total_player_status', 'totalplayer',
    // Tanitim Videolari & Sosyal Medya
    'youtube', 'facebook', 'facebook_status', 'facebook_like_status', 'instagram',
    'discord_status', 'discord_link', 'discord_id',
    'whatsapp_status', 'whatsapp_link',
    'telegram_status', 'telegram_link',
    'tiktok_status', 'tiktok_link',
    // Market & Destek Ayarlari
    'market', 'market_theme', 'shop', 'shop_status',
    'wheel', 'wheelcoins', 'happy_hour', 'happy_hour_discount',
    'shop_recaptcha_status', 'mutual', 'ticket_status',
  ];

  public function Ready($db): bool
  {
    foreach (self::TABLES as $t) {
      if (!$db->tableExists($t)) {
        return false;
      }
    }
    return true;
  }

  /* ---------------------------------------------------------------- settings */

  public function Settings($db): array
  {
    $rows = $db->query('SELECT anahtar, deger FROM settings')->getResultArray();
    $out = [];
    foreach ($rows as $r) {
      if (isset($r['anahtar'])) {
        $out[(string) $r['anahtar']] = (string) ($r['deger'] ?? '');
      }
    }
    return $out;
  }

  public function SaveSettings(array $input, $db): int
  {
    $updated = 0;
    foreach (self::ALLOWED_KEYS as $key) {
      if (!array_key_exists($key, $input)) {
        continue;
      }
      $val = trim((string) $input[$key]);
      if (mb_strlen($val) > 150) {
        $val = mb_substr($val, 0, 150);
      }
      $exists = $db->query('SELECT anahtar FROM settings WHERE anahtar = ? LIMIT 1', [$key])->getRowArray();
      if ($exists) {
        $db->table('settings')->where('anahtar', $key)->update(['deger' => $val]);
      } else {
        $db->table('settings')->insert(['anahtar' => $key, 'deger' => $val]);
      }
      $updated++;
    }
    return $updated;
  }

  /* ---------------------------------------------------------------- pack (Ucretsiz Indir) */

  public function Packs($db): array
  {
    return $db->query('SELECT * FROM pack ORDER BY id DESC')->getResultArray();
  }

  public function Pack(int $id, $db): ?array
  {
    return $db->query('SELECT * FROM pack WHERE id = ?', [$id])->getRowArray() ?: null;
  }

  public function ValidatePack(array $in): array
  {
    $name  = mb_substr(trim(strip_tags((string) ($in['name'] ?? ''))), 0, 150);
    $size  = mb_substr(trim(strip_tags((string) ($in['size'] ?? ''))), 0, 50);
    $url   = mb_substr(trim((string) ($in['url'] ?? '')), 0, 255);
    $image = mb_substr(trim((string) ($in['image'] ?? '')), 0, 255);
    $type  = (int) ($in['type'] ?? 0);

    if ($name === '') {
      return ['ok' => false, 'error' => 'Paket adı zorunludur.'];
    }
    if ($url === '') {
      return ['ok' => false, 'error' => 'İndirme bağlantısı zorunludur.'];
    }
    if ($image === '') {
      $image = 'data/items/00010.png';
    }
    return ['ok' => true, 'row' => [
      'name'  => $name,
      'size'  => $size !== '' ? $size : '-',
      'url'   => $url,
      'image' => $image,
      'type'  => $type,
      'tarih' => date('Y-m-d H:i:s'),
    ]];
  }

  public function SavePack(int $id, array $row, $db): int
  {
    if ($id > 0) {
      $db->table('pack')->where('id', $id)->update($row);
      return $id;
    }
    $db->table('pack')->insert($row);
    return (int) $db->insertID();
  }

  public function DeletePack(int $id, $db)
  {
    $db->table('pack')->where('id', $id)->delete();
  }

  /* ---------------------------------------------------------------- patch (Haberler / Duyurular) */

  public function NewsList($db): array
  {
    return $db->query('SELECT * FROM patch ORDER BY id DESC')->getResultArray();
  }

  public function News(int $id, $db): ?array
  {
    return $db->query('SELECT * FROM patch WHERE id = ?', [$id])->getRowArray() ?: null;
  }

  public function ValidateNews(array $in): array
  {
    $title    = mb_substr(trim(strip_tags((string) ($in['title'] ?? ''))), 0, 255);
    $content2 = mb_substr(trim(strip_tags((string) ($in['content2'] ?? ''))), 0, 255);
    $content  = trim((string) ($in['content'] ?? ''));
    $image    = mb_substr(trim((string) ($in['image'] ?? '')), 0, 255);

    if ($title === '') {
      return ['ok' => false, 'error' => 'Haber/Duyuru başlığı zorunludur.'];
    }
    if ($content2 === '') {
      $content2 = mb_substr(strip_tags($content), 0, 200);
    }
    if ($content === '') {
      $content = $content2;
    }
    if ($image === '') {
      $image = 'app/public/client/hira/assets/images/news-img-1.jpg';
    }
    return ['ok' => true, 'row' => [
      'title'    => $title,
      'content2' => $content2,
      'content'  => $content,
      'image'    => $image,
      'tarih'    => date('Y-m-d H:i:s'),
    ]];
  }

  public function SaveNews(int $id, array $row, $db): int
  {
    if ($id > 0) {
      $db->table('patch')->where('id', $id)->update($row);
      return $id;
    }
    $db->table('patch')->insert($row);
    return (int) $db->insertID();
  }

  public function DeleteNews(int $id, $db)
  {
    $db->table('patch')->where('id', $id)->delete();
  }

  /* ---------------------------------------------------------------- site cache */

  public function ClearSiteCache(): int
  {
    $cleared = 0;
    $cacheDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'oyun' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'cache';
    if (!is_dir($cacheDir)) {
      return 0;
    }
    $files = @glob($cacheDir . DIRECTORY_SEPARATOR . '*');
    if (!is_array($files)) {
      return 0;
    }
    foreach ($files as $f) {
      if (is_file($f) && !in_array(basename($f), ['index.html', '.htaccess'], true)) {
        if (@unlink($f)) {
          $cleared++;
        }
      }
    }
    return $cleared;
  }
}
