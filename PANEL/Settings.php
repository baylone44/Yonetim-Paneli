<?php
/**
 * Panel sabitleri. TUM degerler writable/server_config.php dosyasindan okunur
 * (Kurulum sihirbazi / Ayarlar > Tasima ile degistirilir). Bu dosyaya elle deger yazmayin.
 */
require_once __DIR__ . '/app/Config/ServerConfig.php';

if (!ServerConfig::exists() && PHP_SAPI !== 'cli' && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
  // Yapilandirma yok: yeni kurulum -> sihirbaza yonlendir
  header('Location: ' . rtrim(str_replace(chr(92), '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/install.php');
  exit;
}

$__cfg = ServerConfig::load();

define('SiteUrl',              $__cfg['SiteUrl']);
define('SqlHost',              $__cfg['SqlHost']);
define('SqlPort',              (int) $__cfg['SqlPort']);
define('SqlTable',             $__cfg['SqlTable']);
define('SqlUser',              $__cfg['SqlUser']);
define('SqlPassword',          $__cfg['SqlPassword']);
define('Metin2Host',           $__cfg['Metin2Host']);
define('Metin2DbPort',         (int) $__cfg['Metin2DbPort']);
define('Metin2DbName',         $__cfg['Metin2DbName']);
define('Metin2User',           $__cfg['Metin2User']);
define('Metin2Password',       $__cfg['Metin2Password']);
define('SERVER_CONTROL_URL',   ServerConfig::controlUrl($__cfg));
define('SERVER_CONTROL_TOKEN', $__cfg['SERVER_CONTROL_TOKEN']);
define('ENVIRONMENT',          $__cfg['ENVIRONMENT']);
// Saat senkronu (sihirbaz): PHP saat dilimi + MySQL oturum saat dilimi (system/Database/MySQLi/Connection.php okur)
if (!empty($__cfg['TimeZone']) && in_array($__cfg['TimeZone'], timezone_identifiers_list(), true)) { date_default_timezone_set($__cfg['TimeZone']); }
define('DbTimeZone',           preg_match('/^[+-]\d{2}:\d{2}$/', (string) ($__cfg['DbTimeZone'] ?? '')) ? $__cfg['DbTimeZone'] : '');
define('versionKey',           'v1.02');
define('FREEBSD_TERM_HOST',    $__cfg['Metin2Host']);
define('FREEBSD_TERM_TOKEN',   $__cfg['FREEBSD_TERM_TOKEN'] !== '' ? $__cfg['FREEBSD_TERM_TOKEN'] : $__cfg['SERVER_CONTROL_TOKEN']);
define('FREEBSD_TERM_PORT',    (int) $__cfg['FREEBSD_TERM_PORT']);
define('FREEBSD_TERM_ENABLED', !empty($__cfg['FREEBSD_TERM_ENABLED']));
