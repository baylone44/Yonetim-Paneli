<?php
/**
 * Panel - 3 Adimli Akilli Kurulum Sihirbazi.   Adres: /install.php  veya  /Kurulum
 *
 * Kullanici yalniz 3 bolumu doldurur: (1) Site veritabani, (2) Oyun sunucusu (VDS IP + SSH root sifresi + paket),
 * (3) Panel yonetici hesabi. "Kurulumu Baslat" ile gerisi otomatiktir:
 *   On kontrol -> yedek -> panel tablolari -> yonetici -> paketi 5 MB'lik parcalarla yukle -> VDS'e parcali aktar
 *   -> VDS'te arka planda (nohup) kur_vds.sh -> canli ilerleme -> 8080 port testi -> ayarlar -> saglik testi -> kilit.
 * Paket (vds_hepsi.tar.gz) secilmezse yalniz mevcut VDS'e Kontrol API + CONFIG IP guncellemesi yapilir.
 * Kurulum bitince writable/install.lock ile kilitlenir. PHP 7.4+ uyumludur.
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '0');
require __DIR__ . '/app/Config/ServerConfig.php';
require __DIR__ . '/app/Config/MigrationTools.php';
require __DIR__ . '/app/Config/WizardTools.php';

session_name('panel_kurulum');
session_start();
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function jout(array $a, int $code = 200) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function clean($v, $max = 255) { return substr(trim((string) $v), 0, $max); }
function iniBytes($x)
{
  $x = trim((string) $x); $n = (float) $x; $u = strtolower(substr($x, -1));
  return (int) ($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)));
}
function fmtMb($b) { return number_format($b / 1048576, $b > 10485760 ? 0 : 1, ',', '.') . ' MB'; }

function css(): string
{
  return '<style>
:root{--bg:#f5f7fb;--card:#fff;--soft:#f1f4f9;--line:#e2e8f0;--txt:#0f172a;--mut:#64748b;--pri:#4f46e5;--pri2:#6366f1;--priSoft:#eef2ff;--ok:#16a34a;--okBg:#ecfdf3;--okLn:#b7ebc9;--bad:#dc2626;--badBg:#fef2f2;--badLn:#fbc9c9;--warn:#b45309;--warnBg:#fffbeb;--warnLn:#f6dd9b;--sh:0 1px 2px rgba(15,23,42,.05),0 8px 24px rgba(15,23,42,.06)}
[data-tema=dark]{--bg:#0a0e17;--card:#121826;--soft:#0e1420;--line:#232d42;--txt:#e7ebf3;--mut:#94a1b8;--pri:#7c8cff;--pri2:#93a0ff;--priSoft:#1a2140;--ok:#4ade80;--okBg:#0f2419;--okLn:#1d5a37;--bad:#f87171;--badBg:#2a1413;--badLn:#6e2a27;--warn:#fbbf24;--warnBg:#271f0c;--warnLn:#6b5316;--sh:0 1px 2px rgba(0,0,0,.4),0 8px 24px rgba(0,0,0,.35)}
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}body{margin:0;background:var(--bg);color:var(--txt);font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
body:before{content:"";position:fixed;inset:0;background:radial-gradient(900px 380px at 15% -8%,rgba(99,102,241,.16),transparent),radial-gradient(700px 340px at 95% 0,rgba(14,165,233,.10),transparent);pointer-events:none}
.wrap{position:relative;max-width:760px;margin:0 auto;padding:34px 16px 90px}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
h1{font-size:28px;letter-spacing:-.02em;margin:0 0 6px}.sub{color:var(--mut);margin:0 0 22px;max-width:60ch}
.tema{background:var(--card);border:1px solid var(--line);color:var(--txt);border-radius:10px;width:40px;height:40px;cursor:pointer;font-size:17px;box-shadow:var(--sh)}
.steps{display:flex;align-items:center;gap:8px;margin:0 0 20px;flex-wrap:wrap}
.stp{display:flex;align-items:center;gap:9px;font-size:13.5px;font-weight:600;color:var(--mut)}
.stp b{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:var(--soft);border:1.5px solid var(--line);font-size:13px;transition:.2s}
.stp.on{color:var(--txt)}.stp.on b{background:var(--pri);border-color:var(--pri);color:#fff}
.stp.done b{background:var(--ok);border-color:var(--ok);color:#fff}
.stl{flex:1;min-width:18px;height:2px;background:var(--line);border-radius:2px}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px 22px;margin-bottom:16px;box-shadow:var(--sh)}
.card h2{font-size:17px;margin:0 0 4px;display:flex;gap:11px;align-items:center;letter-spacing:-.01em}
.card h2 i{font-style:normal;background:var(--pri);color:#fff;border-radius:9px;width:28px;height:28px;display:inline-grid;place-items:center;font-size:14px;flex:none}
.lead{color:var(--mut);font-size:13.5px;margin:0 0 14px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}@media(max-width:600px){.grid{grid-template-columns:1fr}}.full{grid-column:1/-1}
label.l{display:flex;align-items:center;gap:6px;font-size:13px;font-weight:600;margin-bottom:5px}
.tip{display:inline-grid;place-items:center;width:17px;height:17px;border-radius:50%;background:var(--priSoft);color:var(--pri);font-size:11px;font-weight:700;cursor:help;position:relative}
.tip:hover:after,.tip:focus:after{content:attr(data-t);position:absolute;left:22px;top:-6px;width:240px;background:var(--txt);color:var(--bg);padding:8px 10px;border-radius:8px;font-size:12px;font-weight:400;line-height:1.4;z-index:9;box-shadow:var(--sh)}
.hint{display:block;font-size:12px;color:var(--mut);margin-top:4px}.hint b{color:var(--txt);font-weight:600}
input[type=text],input[type=password],input[type=number]{width:100%;background:var(--soft);border:1.5px solid var(--line);color:var(--txt);border-radius:10px;padding:10px 12px;font:inherit;transition:.15s}
input:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px var(--priSoft);background:var(--card)}
.btn{background:var(--pri);color:#fff;border:0;border-radius:12px;padding:15px 20px;font:inherit;font-weight:700;font-size:16px;cursor:pointer;width:100%;transition:.15s;box-shadow:0 6px 18px rgba(79,70,229,.28)}.btn:hover{filter:brightness(1.07)}.btn:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
.btn.sec{background:var(--soft);color:var(--txt);border:1px solid var(--line);font-size:14px;padding:10px 16px;width:auto;box-shadow:none;font-weight:600}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px}
.bd{display:flex;gap:10px;justify-content:space-between;align-items:center;padding:9px 13px;border-radius:11px;font-size:13.5px;border:1px solid var(--line);background:var(--soft)}
.bd small{display:block;color:var(--mut);font-size:12px}.bd .pill{font-weight:700;font-size:12px;padding:3px 10px;border-radius:99px;white-space:nowrap}
.bd.ok{background:var(--okBg);border-color:var(--okLn)}.bd.ok .pill{background:var(--ok);color:#fff}
.bd.bad{background:var(--badBg);border-color:var(--badLn)}.bd.bad .pill{background:var(--bad);color:#fff}
.bd.warn{background:var(--warnBg);border-color:var(--warnLn)}.bd.warn .pill{background:var(--warn);color:#fff}
.badges{display:grid;gap:7px}
details>summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px;font-weight:700;font-size:15.5px}details>summary::-webkit-details-marker{display:none}
details>summary:after{content:"\25BE";margin-left:auto;color:var(--mut);transition:.2s}details[open]>summary:after{transform:rotate(180deg)}
.sum2{font-size:13px;color:var(--pri);cursor:pointer;margin-top:12px;display:inline-block;font-weight:600}
.t{display:flex;gap:10px;padding:9px 13px;border-radius:11px;border:1px solid var(--line);background:var(--soft);font-size:13.5px;animation:in .25s}
.t.ok{border-color:var(--okLn);background:var(--okBg)}.t.bad{border-color:var(--badLn);background:var(--badBg)}.t.warn{border-color:var(--warnLn);background:var(--warnBg)}
@keyframes in{from{opacity:0;transform:translateY(4px)}to{opacity:1}}
.res{margin-top:12px;display:grid;gap:7px}
.pb{display:none;margin-top:18px}.pbh{display:flex;justify-content:space-between;font-size:13px;font-weight:600;margin-bottom:7px}
.bar{height:14px;background:var(--soft);border:1px solid var(--line);border-radius:99px;overflow:hidden}.bar>div{height:100%;width:0;border-radius:99px;background:linear-gradient(90deg,var(--pri),#0ea5e9);transition:width .5s cubic-bezier(.4,0,.2,1);background-size:200% 100%;animation:sh 2.2s linear infinite}
@keyframes sh{to{background-position:-200% 0}}
.cur{font-size:13px;color:var(--mut);margin-top:8px;min-height:20px}
.eta{display:none;margin-top:6px;font-size:13px;color:#0a7}.konsol{display:none;margin:8px 0 0;max-height:160px;overflow:auto;background:#0b1220;color:#b7f5c4;font:12px/1.5 Consolas,monospace;padding:8px 10px;border-radius:8px;white-space:pre-wrap;word-break:break-all}
.msg{padding:12px 14px;border-radius:12px;border:1px solid var(--line);margin-bottom:14px;font-size:14px}.msg.warn{border-color:var(--warnLn);background:var(--warnBg)}.msg.bad{border-color:var(--badLn);background:var(--badBg)}.msg.ok{border-color:var(--okLn);background:var(--okBg)}
code{background:var(--soft);border:1px solid var(--line);padding:1px 6px;border-radius:6px;font-size:12.5px}
.hz{display:none;align-items:center;gap:12px;padding:11px 14px;border-radius:12px;border:1px solid var(--okLn);background:var(--okBg);margin-bottom:12px;font-size:13.5px}.hz.show{display:flex}
.drop{border:2px dashed var(--line);border-radius:14px;padding:16px;text-align:center;background:var(--soft);cursor:pointer;transition:.15s}.drop:hover{border-color:var(--pri);background:var(--priSoft)}.drop b{display:block}.drop span{font-size:12.5px;color:var(--mut)}
.health{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}@media(max-width:600px){.health{grid-template-columns:1fr}}
.hl{border:1px solid var(--line);border-radius:12px;padding:11px 13px;background:var(--soft)}.hl.ok{border-color:var(--okLn);background:var(--okBg)}.hl.warn{border-color:var(--warnLn);background:var(--warnBg)}.hl.bad{border-color:var(--badLn);background:var(--badBg)}.hl b{display:block}.hl span{font-size:12.5px;color:var(--mut)}
.ports{display:grid;gap:6px;margin-top:10px}.prt{display:flex;justify-content:space-between;gap:10px;font-size:13.5px;padding:8px 12px;border-radius:10px;border:1px solid var(--line);background:var(--card)}.prt.k{border-color:var(--badLn)}.prt.a{border-color:var(--okLn)}
.foot{text-align:center;margin-top:20px;font-size:12.5px;color:var(--mut)}
.glk{display:none;margin-top:14px;text-align:center}
.mods{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}@media(max-width:640px){.mods{grid-template-columns:1fr}}
.md{display:flex;flex-direction:column;gap:4px;text-align:left;background:var(--soft);border:2px solid var(--line);border-radius:14px;padding:14px;cursor:pointer;color:var(--txt);font:inherit;transition:.15s}.md:hover{border-color:var(--pri2)}.md.on{border-color:var(--pri);background:var(--priSoft);box-shadow:0 0 0 3px var(--priSoft)}.md b{font-size:14.5px}.md span{font-size:12.5px;color:var(--mut)}.md .mi{font-size:22px;color:inherit}
.dz3{display:grid;gap:10px}.drop.sec{border-style:solid;border-color:var(--ok);background:var(--okBg)}.drop em{font-style:normal;font-size:11px;font-weight:700;padding:1px 7px;border-radius:99px;margin-left:6px;vertical-align:middle}.drop .zr{background:var(--bad);color:#fff}.drop .ist{background:var(--line);color:var(--mut)}
.ck{display:flex;gap:8px;align-items:center;font-size:13.5px;margin-top:12px;cursor:pointer}.ck small{color:var(--mut)}
.row a.btn{display:inline-block;text-decoration:none}.bkart{border-color:var(--okLn)}
</style>';
}
function page(string $title, string $body, int $code = 200)
{
  http_response_code($code);
  echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($title) . '</title>' . css()
     . '<script>(function(){var t=localStorage.getItem("m2tema");if(!t&&window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches)t="dark";if(t)document.documentElement.setAttribute("data-tema",t)})()</script>'
     . '</head><body><div class="wrap">' . $body . '</div></body></html>';
  exit;
}

$root = __DIR__;
$cfgNow = ServerConfig::load();
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }

// ---------------------------------------------------------------- Kurulum gunlugu indirme (kilitten sonra da calisir; yalniz kurulumu yapan oturum)
if (isset($_GET['indir']) && $_GET['indir'] === 'gunluk') {
  if (empty($_SESSION['gunluk_ok']) || !is_file(WizardTools::gunlukYolu())) { http_response_code(404); echo 'Günlük bulunamadı.'; exit; }
  header('Content-Type: text/plain; charset=utf-8');
  header('Content-Disposition: attachment; filename="kurulum_gunlugu_' . date('Ymd_His') . '.txt"');
  readfile(WizardTools::gunlukYolu());
  exit;
}
// Baslangic Karti indirmeleri (yalniz kurulumu tamamlayan oturum): Hazir Oyun Baglanti Paketi (.zip) ve Tum Bilgiler (.txt)
if (isset($_GET['indir']) && in_array($_GET['indir'], ['paket', 'bilgi'], true)) {
  $bk = $_SESSION['baslangic'] ?? null;
  if (!is_array($bk)) { http_response_code(404); echo 'Bu indirme yalnızca kurulumu tamamlayan tarayıcı oturumunda kullanılabilir.'; exit; }
  if ($_GET['indir'] === 'bilgi') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="kurulum_bilgileri_' . date('Ymd_His') . '.txt"');
    echo $bk['txt'] ?? '';
    exit;
  }
  $zp = (string) ($bk['zip'] ?? '');
  if ($zp === '' || !is_file($zp)) { http_response_code(404); echo 'Bağlantı paketi bulunamadı.'; exit; }
  header('Content-Type: application/zip');
  header('Content-Disposition: attachment; filename="Hazir_Oyun_Baglanti_Paketi.zip"');
  header('Content-Length: ' . filesize($zp));
  readfile($zp);
  exit;
}

// Baslangic Kartindaki "Tek Tikla Eski Haline Don": kurulum kilitlendikten sonra da (yalniz kurulumu yapan oturum, 1 saat)
if (($_GET['islem'] ?? '') === 'geri_al_son') {
  $g = $_SESSION['geri'] ?? null;
  if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) { jout(['ok' => false, 'msg' => 'Oturum süresi dolmuş.'], 403); }
  if (!is_array($g) || time() - (int) ($g['t'] ?? 0) > 3600) { jout(['ok' => false, 'msg' => 'Geri dönüş süresi doldu: panelde Ayarlar → Sistem Doktoru → Otonom Files kartındaki yedek listesinden geri dönebilirsiniz.']); }
  @set_time_limit(3700);
  $r = WizardTools::vdsGeriDon((string) $g['ip'], (int) $g['port'], (string) $g['pass'], (string) $g['id'], !empty($_POST['db']));
  WizardTools::gunluk('Rollback (kurulum sonrası, ' . $g['id'] . '): ' . (!empty($r['ok']) ? 'başarılı' : 'başarısız ' . ($r['hata'] ?? '')));
  if (!empty($r['ok'])) { unset($_SESSION['geri']); }
  jout(['ok' => !empty($r['ok']), 'msg' => !empty($r['ok']) ? 'VDS bağlantı öncesi haline döndürüldü (' . (int) ($r['geri_yuklenen_dosya'] ?? 0) . ' dosya' . (!empty($r['db']) ? ', veritabanı dahil' : '') . ').' : 'Geri dönüş başarısız: ' . ($r['hata'] ?? 'bilinmeyen hata')]);
}

// ---------------------------------------------------------------- Kilit
if (MigrationTools::isLocked()) {
  page('Kurulum kilitli', '<h1>🔒 Kurulum tamamlanmış</h1><p class="sub">Bu panel zaten kurulu.</p>
  <div class="card"><p>Yeniden kurmak için panele girip <b>Ayarlar → Taşıma</b> sayfasındaki “Kurulum sihirbazını yeniden aç” düğmesini kullanın.</p>
  <p style="color:var(--mut);font-size:13px">Panele giremiyorsanız sunucudaki <code>writable/install.lock</code> dosyasını silin.</p></div>', 403);
}
if (!is_dir($root . '/writable') || !is_writable($root . '/writable')) {
  page('Kurulum', '<h1>Kurulum hazır değil</h1><div class="msg bad"><code>writable/</code> klasörü yazılabilir değil: dosya yöneticisinden klasör iznini 775 yapıp sayfayı yenileyin.</div>', 500);
}

// ---------------------------------------------------------------- Yardimcilar
function gameConn(array $c, &$err = null)
{
  mysqli_report(MYSQLI_REPORT_OFF);
  $g = mysqli_init();
  $g->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
  if (!@$g->real_connect($c['Metin2Host'], $c['Metin2User'], $c['Metin2Password'], $c['Metin2DbName'], $c['Metin2DbPort'])) { $err = $g->connect_error; return null; }
  $g->set_charset('latin5');
  return $g;
}
function siteUrl(): string
{
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
  return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
}
function worst(array $sts): string
{
  if (in_array('bad', $sts, true)) { return 'bad'; }
  return in_array('warn', $sts, true) ? 'warn' : 'ok';
}
/** Parca boyutu: PHP yukleme limitine gore en fazla 5 MB */
function parcaBoyutu(): int
{
  $u = iniBytes(ini_get('upload_max_filesize')) ?: PHP_INT_MAX; $p = iniBytes(ini_get('post_max_size')) ?: PHP_INT_MAX;
  return (int) max(262144, min(5 * 1048576, min($u, $p) - 262144));
}

// ---------------------------------------------------------------- AJAX
if (isset($_GET['islem'])) {
  if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) { jout(['ok' => false, 'msg' => 'Oturum süresi dolmuş, sayfayı yenileyin.'], 403); }
  @set_time_limit(300);
  $S =& $_SESSION['kur'];
  if (!is_array($S)) { $S = []; }
  $_SESSION['gunluk_ok'] = true;
  $islem = (string) $_GET['islem'];
  $fail = function ($m, array $ek = []) { WizardTools::gunluk('HATA: ' . $m); jout(array_merge(['ok' => false, 'msg' => $m], $ek)); };
  $okc = function (array $a) use (&$S) {
    if (!empty($a['log'])) {
      if (empty($a['bekle']) || ($S['son_log'] ?? '') !== $a['log']) { WizardTools::gunluk($a['log']); }
      $S['son_log'] = $a['log'];
    }
    foreach ((array) ($a['notes'] ?? []) as $n) { WizardTools::gunluk('NOT: ' . $n); }
    jout(array_merge(['ok' => true], $a));
  };

  // ---- Form alanlari
  // Kopyala-yapistir artiklari (bas/son bosluk, gorunmez karakterler) TUM alanlardan otomatik temizlenir
  $T = function ($k, $max = 255) { return WizardTools::temiz($_POST[$k] ?? '', $max); };
  // Tarayici kapanip acildiysa: sifreler sunucudaki sifreli durum dosyasindan, cerezdeki anahtarla geri alinir
  $anahtar = (string) ($_COOKIE['m2kur_anahtar'] ?? '');
  $dk = $anahtar !== '' ? WizardTools::durumOku($anahtar) : null;
  $gz = $dk['gizli']['form'] ?? [];
  if (!$S && !empty($dk['gizli']['S']) && is_array($dk['gizli']['S'])) { $S = $dk['gizli']['S']; }
  $P = function ($k, $max = 255) use ($T, $gz) { $v = $T($k, $max); return $v !== '' ? $v : (string) ($gz[$k] ?? ''); };
  $c = $cfgNow;
  $c['SqlHost']  = $P('SqlHost') ?: 'localhost';
  $c['SqlPort']  = 3306;
  if (preg_match('/^(.+):(\d{2,5})$/', $c['SqlHost'], $m)) { $c['SqlHost'] = $m[1]; $c['SqlPort'] = (int) $m[2]; }
  $c['SqlTable'] = preg_replace('/[^A-Za-z0-9_]/', '', $P('SqlTable', 64));
  $c['SqlUser']  = $P('SqlUser', 64);
  $c['SqlPassword'] = $P('SqlPassword', 200);
  $c['SiteUrl']  = siteUrl();
  $vdsIp    = $P('VdsIp', 128);
  $sshPort  = (int) ($P('VdsSshPort', 6) ?: 22) ?: 22;
  $sshPass  = $P('VdsSshPass', 200);
  $adminU   = preg_replace('/[^A-Za-z0-9_.\-]/', '', $P('AdminUser', 32));
  $adminP   = $P('AdminPass', 200);
  $mod      = in_array($P('Mod', 10), ['paket', 'arsiv', 'bagla'], true) ? $P('Mod', 10) : 'bagla';
  $paketMod = $mod === 'paket';        // Kart 1: tek paket | Kart 2: kendi arsivlerim | Kart 3: mevcut oyuna bagla
  $arsivMod = $mod === 'arsiv';
  $derle    = $P('Derle', 1) === '1';
  $paketAd  = $T('PaketAd', 200);
  $paketBoy = (int) ($_POST['PaketBoyut'] ?? 0);
  if (!empty($S['cfg'])) { $c = array_merge($c, $S['cfg']); }
  if (!empty($S['siteHost'])) { $c['SqlHost'] = $S['siteHost']; }   // on testte localhost yerine 127.0.0.1 secildiyse
  $vdsIpOk = $vdsIp !== '' && (filter_var($vdsIp, FILTER_VALIDATE_IP) || preg_match('/^[A-Za-z0-9.\-]+$/', $vdsIp));
  $c['SshPort'] = $sshPort;
  $form = ['SqlHost' => $c['SqlHost'], 'SqlTable' => $c['SqlTable'], 'SqlUser' => $c['SqlUser'], 'SqlPassword' => $c['SqlPassword'], 'VdsIp' => $vdsIp,
           'VdsSshPort' => (string) $sshPort, 'VdsSshPass' => $sshPass, 'AdminUser' => $adminU, 'AdminPass' => $adminP, 'Mod' => $mod, 'Derle' => $derle ? '1' : '0'];
  // Kaldigi yerden devam: ilk adimda (yedek) tarayiciya rastgele anahtar cerezi verilir; her basarili adimdan sonra durum sifreli kaydedilir
  if ($islem === 'adim' && ($_POST['adim'] ?? '') === 'yedek') {
    $anahtar = bin2hex(random_bytes(32));
    setcookie('m2kur_anahtar', $anahtar, ['expires' => time() + 172800, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    $dk = null;
  }
  $okc0 = $okc;
  $okc = function (array $a) use ($okc0, &$S, $form, $anahtar, $mod, $dk, $islem) {
    if ($islem === 'adim' && empty($a['bekle']) && $anahtar !== '') {
      $ad = (string) ($_POST['adim'] ?? '');
      $acik = $ad === 'yedek' ? [] : (array) ($dk['acik'] ?? []);
      $acik['mod'] = $mod;
      $acik['tamam'] = array_values(array_unique(array_merge((array) ($acik['tamam'] ?? []), [$ad])));
      $acik['son'] = $ad;
      if (!empty($_POST['Adimlar'])) { $acik['adimlar'] = array_slice(array_filter((array) json_decode((string) $_POST['Adimlar'], true), 'is_string'), 0, 60); }
      if ($ad !== 'bitir') { WizardTools::durumKaydet($acik, ['form' => $form, 'S' => $S], $anahtar); }
    }
    $okc0($a);
  };

  // ---- Parcali yukleme (tarayici -> hosting)
  $tur = in_array($_POST['tur'] ?? 'paket', WizardTools::ARSIV_TURLERI, true) ? (string) ($_POST['tur'] ?? 'paket') : 'paket';
  if ($islem === 'yukle_durum') {
    $pp = WizardTools::arsivParcaYolu($tur);
    clearstatcache(true, $pp);
    $hz = WizardTools::arsivBul($tur);
    jout(['ok' => true, 'part' => is_file($pp) ? (int) filesize($pp) : 0, 'hazir' => $hz ? ['ad' => $hz['ad'], 'size' => $hz['size']] : null]);
  }
  if ($islem === 'yukle_parca') {
    $f = $_FILES['parca'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
      $e = $f['error'] ?? -1;
      jout(['ok' => false, 'msg' => $e === UPLOAD_ERR_INI_SIZE || $e === UPLOAD_ERR_FORM_SIZE ? 'Hosting PHP yükleme limiti parça boyutundan küçük (upload_max_filesize=' . ini_get('upload_max_filesize') . ')' : 'Parça alınamadı (hata ' . $e . ')']);
    }
    jout(WizardTools::arsivParcaYaz($tur, $f['tmp_name'], (int) ($_POST['offset'] ?? 0)));
  }
  if ($islem === 'yukle_bitir') {
    $r = WizardTools::arsivBitir($tur, (int) ($_POST['toplam'] ?? 0), $T('ad', 200) ?: WizardTools::PAKET_ADI);
    if (!empty($r['ok'])) { WizardTools::gunluk(ucfirst($tur) . ' arşivi hosting’e yüklendi: ' . fmtMb($r['size'])); }
    jout($r);
  }

  // ---- AKILLI ON TEST (Dry-Run): hicbir sey kurulmaz; RAM, disk, port ve veritabani yazma yetkisi rozetlerle gosterilir
  if ($islem === 'ontest') {
    $eks = [];
    if ($c['SqlTable'] === '' || $c['SqlUser'] === '') { $eks[] = 'Site veritabanı adı / kullanıcı adı'; }
    if (!$vdsIpOk) { $eks[] = 'VDS IP adresi'; }
    if ($sshPass === '') { $eks[] = 'SSH root şifresi'; }
    if ($eks) { jout(['ok' => false, 'rows' => [['ad' => 'Form bilgileri', 'durum' => 'bad', 'msg' => 'Ön test için şunları doldurun: ' . implode(', ', $eks) . '.']]]); }
    $yk = 0;
    foreach (['PaketBoyut', 'GameBoyut', 'MysqlBoyut', 'SourceBoyut'] as $bk) { $yk += max(0, (int) ($_POST[$bk] ?? 0)); }
    $ot = WizardTools::onTest($c, $vdsIp, $sshPort, $sshPass, $mod, $yk);
    $req = WizardTools::requirements(); $ek = [];
    foreach ($req['checks'] as $ck) { if ($ck['status'] === 'bad') { $ek[] = $ck['label']; } }
    array_unshift($ot['rows'], ['ad' => 'Hosting (PHP ve klasörler)', 'durum' => $ek ? 'bad' : 'ok', 'msg' => $ek ? 'Eksik: ' . implode(', ', $ek) : 'PHP ' . PHP_VERSION . ', eklentiler ve klasör izinleri tamam']);
    if ($ek) { $ot['ok'] = false; }
    $S['siteHost'] = $c['SqlHost'];
    jout(['ok' => $ot['ok'], 'rows' => $ot['rows'], 'site_host' => $c['SqlHost']]);
  }

  // ---- Kart 3: ~5 saniyede otonom files tanima (hicbir sey degistirmez)
  if ($islem === 'tani') {
    if (!$vdsIpOk || $sshPass === '') { jout(['ok' => false, 'msg' => 'Önce VDS IP adresi ve SSH root şifresini girin.']); }
    $k = WizardTools::vdsKesif($vdsIp, $sshPort, $sshPass);
    if (empty($k['ok'])) { jout(['ok' => false, 'msg' => 'Kurulu oyun bulunamadı: ' . ($k['hata'] ?? 'bilinmeyen hata')]); }
    $mods = [];
    foreach ((array) ($k['moduller'] ?? []) as $md) { if (!empty($md['kurulu'])) { $mods[] = $md['ad']; } }
    jout(['ok' => true, 'sure' => round(((int) ($k['sure_ms'] ?? 0)) / 1000, 1), 'satirlar' => [
      ['Oyun dizini', $k['oyun_dizini']], ['Dil (locale)', ($k['locale']['ad'] ?? '?')], ['Proto modu', $k['proto_modu'] ?? ''],
      ['Kanallar', implode(', ', (array) ($k['kanal_portlari'] ?? []))], ['Auth portu', (string) ($k['auth_port'] ?? '')],
      ['Veritabanı', trim(($k['mysql']['tur'] ?? '') . ' ' . ($k['mysql']['surum'] ?? '')) . ' · karakter: ' . ($k['mysql']['panel_charset'] ?? 'latin5')],
      ['Bakiye sütunu', ($k['hesap']['bakiye'] ?? '') ?: 'bulunamadı'], ['HWID sütunu', ($k['hesap']['hwid'] ?? '') ?: 'yok (kurulumda eklenecek)'],
      ['Kaynak kod', ($k['kaynak_kod']['kok'] ?? '') ?: 'yok'], ['Özel modüller', $mods ? implode(', ', $mods) : 'yok'],
      ['Ekstra tablolar', (string) count((array) ($k['ekstra_tablolar'] ?? []))],
    ]]);
  }

  // ---- Kaldigi yerden devam bilgisi (sayfa yeniden acildiginda)
  if ($islem === 'devam') {
    if (!$dk) { jout(['ok' => true, 'var' => false]); }
    $vd = ['pct' => 0, 'msg' => ''];
    jout(['ok' => true, 'var' => true, 'mod' => $dk['acik']['mod'] ?? '', 'tamam' => $dk['acik']['tamam'] ?? [], 'adimlar' => $dk['acik']['adimlar'] ?? [],
          'son' => $dk['acik']['son'] ?? '', 'form' => array_intersect_key($gz, array_flip(['SqlHost', 'SqlTable', 'SqlUser', 'VdsIp', 'VdsSshPort', 'AdminUser', 'Mod', 'Derle'])),
          'guncel' => (int) ($dk['acik']['guncel'] ?? 0), 'yedek' => !empty($dk['gizli']['S']['vds_yedek'])]);
  }
  if ($islem === 'devam_sil') {
    @unlink(WizardTools::durumYolu());
    setcookie('m2kur_anahtar', '', time() - 3600, '/');
    jout(['ok' => true]);
  }

  // ---- Tek Tikla Eski Haline Don (Rollback): mevcut oyuna baglanirken alinan VDS yedegine doner
  if ($islem === 'geri_al') {
    if (!$vdsIpOk || $sshPass === '') { jout(['ok' => false, 'msg' => 'VDS IP ve SSH şifresi gerekli.']); }
    $id = (string) ($S['vds_yedek'] ?? '');
    if ($id === '') { jout(['ok' => false, 'msg' => 'Bu kurulumda VDS yedeği alınmamış.']); }
    $r = WizardTools::vdsGeriDon($vdsIp, $sshPort, $sshPass, $id, !empty($_POST['db']));
    WizardTools::gunluk('Rollback (' . $id . '): ' . (!empty($r['ok']) ? 'başarılı' : 'başarısız ' . ($r['hata'] ?? '')));
    jout(['ok' => !empty($r['ok']), 'msg' => !empty($r['ok']) ? 'Sunucu kurulum öncesi haline döndürüldü (' . (int) ($r['geri_yuklenen_dosya'] ?? 0) . ' dosya). ' . ($r['not'] ?? '') : 'Geri dönüş başarısız: ' . ($r['hata'] ?? 'bilinmeyen hata')]);
  }

  // ---- ON KONTROL: Site DB + VDS SSH dogrulanir; hata varsa kurulum hic baslamaz
  if ($islem === 'onkontrol') {
    $rows = []; $bad = false;
    $add = function ($ad, $st, $msg) use (&$rows, &$bad) { $rows[] = ['ad' => $ad, 'durum' => $st, 'msg' => $msg]; if ($st === 'bad') { $bad = true; } };
    $req = WizardTools::requirements();
    $eksik = [];
    foreach ($req['checks'] as $ck) { if ($ck['status'] === 'bad') { $eksik[] = $ck['label']; } }
    $add('Hosting gereksinimleri', $eksik ? 'bad' : 'ok', $eksik ? 'Eksik: ' . implode(', ', $eksik) . ' — hosting panelinden düzeltip sayfayı yenileyin.' : 'PHP, mysqli, curl, zip ve klasör izinleri tamam');
    // Form alanlari
    $eks = [];
    if ($c['SqlTable'] === '') { $eks[] = 'Veritabanı adı'; }
    if ($c['SqlUser'] === '') { $eks[] = 'Veritabanı kullanıcı adı'; }
    if (!$vdsIpOk) { $eks[] = 'VDS IP adresi'; }
    if ($sshPass === '') { $eks[] = 'SSH root şifresi'; }
    if ($adminU === '') { $eks[] = 'Yönetici kullanıcı adı'; }
    if (strlen($adminP) < 8) { $eks[] = 'Yönetici şifresi (en az 8 karakter)'; }
    if ($eks) { $add('Form bilgileri', 'bad', 'Şunları doldurun: ' . implode(', ', $eks) . '.'); }
    else {
      $add('Form bilgileri', 'ok', 'Tüm zorunlu alanlar dolu');
      // Site veritabani
      $m = WizardTools::siteDbBaglan($c, $dbErr);   // localhost calismazsa otomatik 127.0.0.1
      if (!$m) {
        $add('Site veritabanı', 'bad', WizardTools::friendly((string) $dbErr));
      } else {
        $S['siteHost'] = $c['SqlHost'];
        $has = $m->select_db($c['SqlTable']);
        if (!$has) {
          $dbq = '`' . str_replace('`', '``', $c['SqlTable']) . '`';
          $has = $m->query("CREATE DATABASE IF NOT EXISTS $dbq CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci") && $m->select_db($c['SqlTable']);
        }
        if (!$has) { $add('Site veritabanı', 'bad', 'Bağlantı kuruldu ama “' . $c['SqlTable'] . '” veritabanı yok ve oluşturulamadı: hosting panelinden veritabanını oluşturup kullanıcıya tüm yetkileri verin.'); }
        else {
          $ok = $m->query('CREATE TABLE IF NOT EXISTS `_m2_izin_testi` (i INT)') && $m->query('DROP TABLE `_m2_izin_testi`');
          $add('Site veritabanı', $ok ? 'ok' : 'bad', $ok ? 'Bağlantı ve tablo oluşturma izni tamam (' . $m->server_info . ')' : 'Bağlanıldı ama tablo oluşturma izni yok: kullanıcıya veritabanında tüm yetkileri verin.');
        }
        $m->close();
      }
      // VDS SSH
      $det = WizardTools::detectGameDir($vdsIp, $sshPort, 'root', $sshPass);
      if (!$det['ok']) { $add('VDS bağlantısı (SSH)', 'bad', $det['msg']); }
      else {
        $add('VDS bağlantısı (SSH)', $det['os'] === 'FreeBSD' ? 'ok' : 'bad', $det['os'] === 'FreeBSD' ? 'SSH root girişi başarılı (FreeBSD)' : 'Sunucu FreeBSD görünmüyor (' . ($det['os'] ?: 'bilinmiyor') . '): oyun sunucusu FreeBSD olmalı.');
        if ($det['os'] === 'FreeBSD') {
          if ($paketMod || $arsivMod) {
            $pc = WizardTools::vdsOnKontrolPaket($vdsIp, $sshPort, $sshPass);
            $add('VDS hazırlığı', empty($pc['ok']) ? 'bad' : (!empty($pc['notes']) ? 'warn' : 'ok'), empty($pc['ok']) ? $pc['msg'] : $pc['msg'] . (!empty($pc['notes']) ? ' · ' . implode(' ', $pc['notes']) : ''));
          } else {
            // Kart 3: otonom tanima (~5 sn) — oyun /usr/game disinda da olsa db/conf.txt ile bulunur
            $k = WizardTools::vdsKesif($vdsIp, $sshPort, $sshPass);
            if (empty($k['ok'])) { $add('Oyun dosyaları (otomatik tanıma)', 'bad', 'VDS’te kurulu oyun bulunamadı: ' . ($k['hata'] ?? '') . ' — oyununuz yoksa 1. ya da 2. kartı seçin.'); }
            else {
              $add('Oyun dosyaları (otomatik tanıma)', 'ok', 'Bulundu: ' . $k['oyun_dizini'] . ' · locale ' . ($k['locale']['ad'] ?? '?') . ' · ' . count((array) ($k['kanal_portlari'] ?? [])) . ' kanal · ' . ($k['mysql']['tur'] ?? 'MySQL') . ' ' . ($k['mysql']['surum'] ?? '') . ' — bağlanmadan önce tam yedek alınacak');
              $pc = WizardTools::vdsOnKontrol($vdsIp, $sshPort, $sshPass);
              if (empty($pc['ok'])) { $add('VDS hazırlığı', 'bad', $pc['msg']); }
            }
          }
        }
      }
    }
    // Paket
    $bul = WizardTools::paketBul();
    if ($paketMod) {
      if ($bul && $paketAd === '') { $add('Kurulum paketi', 'ok', 'Hazır paket bulundu (' . $bul['kaynak'] . '): ' . fmtMb($bul['size']) . ' — yüklemeye gerek yok'); }
      elseif ($paketAd !== '') {
        $nameOk = (bool) preg_match('/\.tar\.gz$|\.tgz$/i', $paketAd);
        $add('Kurulum paketi', $nameOk && $paketBoy > 5242880 ? 'ok' : 'bad', $nameOk && $paketBoy > 5242880 ? $paketAd . ' (' . fmtMb($paketBoy) . ') 5 MB’lık parçalarla yüklenecek' : 'Seçilen dosya vds_hepsi.tar.gz paketi gibi görünmüyor (.tar.gz olmalı, çok küçük olmamalı).');
        $free = @disk_free_space($root . '/writable');
        if ($paketBoy > 0 && $free !== false && $free < $paketBoy + 52428800) { $add('Hosting disk alanı', 'bad', 'Hostingte yeterli boş alan yok (' . fmtMb($free) . ' boş, ' . fmtMb($paketBoy) . ' gerekli). Alan açın ya da paketi FTP ile başka bir yolla koyun.'); }
      } else { $add('Kurulum paketi', 'bad', 'Paket seçilmedi.'); }
    } elseif ($arsivMod) {
      $adlar = ['game' => 'Game arşivi', 'mysql' => 'Veritabanı (mysql)', 'source' => 'Source (isteğe bağlı)'];
      foreach ($adlar as $t => $etiket) {
        $hz = WizardTools::arsivBul($t);
        $sec = $T(ucfirst($t) . 'Ad', 200); $boy = (int) ($_POST[ucfirst($t) . 'Boyut'] ?? 0);
        if ($hz && $sec === '') { $add($etiket, 'ok', 'Hostingte hazır: ' . $hz['ad'] . ' (' . fmtMb($hz['size']) . ')'); continue; }
        if ($sec === '') { $add($etiket, $t === 'game' ? 'bad' : ($t === 'mysql' ? 'warn' : 'ok'), $t === 'game' ? 'game.tar.gz seçilmedi (zorunlu).' : ($t === 'mysql' ? 'Seçilmedi: oyun arşivinin içindeki veritabanı (varsa) kullanılacak.' : 'Seçilmedi: kaynak kod kurulmayacak.')); continue; }
        $uz = WizardTools::arsivUzanti($sec);
        $uygun = $uz !== '' && ($t === 'mysql' || !in_array($uz, ['sql', 'sql.gz'], true));
        $add($etiket, $uygun ? 'ok' : 'bad', $uygun ? $sec . ' (' . fmtMb($boy) . ') parçalı yüklenecek' : $sec . ': desteklenmeyen dosya türü (.tar.gz, .tgz, .tar, .zip' . ($t === 'mysql' ? ', .sql, .sql.gz' : '') . ').');
      }
    } else {
      $add('Kurulum türü', 'ok', 'Mevcut oyuna bağlanılacak: oyun dosyalarınız silinmez, yalnızca Kontrol API kurulur ve şifreler eşitlenir.');
    }
    jout(['ok' => !$bad, 'rows' => $rows, 'paket_hazir' => (bool) $bul]);
  }

  if ($islem !== 'adim') { jout(['ok' => false, 'msg' => 'Bilinmeyen işlem.'], 400); }
  $adim = (string) ($_POST['adim'] ?? '');
  $needVds = function () use ($vdsIpOk, $sshPass, $fail) { if (!$vdsIpOk || $sshPass === '') { $fail('VDS IP adresi ve SSH şifresi eksik: sayfayı yenileyip bilgileri yeniden girin.'); } };

  // ---- Kurulum adimlari
  if ($adim === 'yedek') {
    $S = array_intersect_key((array) $S, ['siteHost' => 1]);   // on testte secilen calisan veritabani sunucusu korunur
    @unlink(WizardTools::gunlukYolu());
    WizardTools::gunluk('==== Kurulum başladı (PHP ' . PHP_VERSION . ', mod: ' . (['paket' => 'tek paket', 'arsiv' => 'kendi arşivlerim', 'bagla' => 'mevcut oyuna bağla'][$mod]) . ', VDS: ' . $vdsIp . ') ====');
    $eks = [];
    if ($c['SqlTable'] === '' || $c['SqlUser'] === '') { $eks[] = 'Site veritabanı bilgileri'; }
    if (!$vdsIpOk) { $eks[] = 'VDS IP adresi'; }
    if ($sshPass === '') { $eks[] = 'SSH root şifresi'; }
    if ($adminU === '') { $eks[] = 'Yönetici kullanıcı adı'; }
    if (strlen($adminP) < 8) { $eks[] = 'Yönetici şifresi (en az 8 karakter)'; }
    if ($eks) { $fail('Şu bilgileri doldurun: ' . implode(', ', $eks) . '.'); }
    $b = WizardTools::backup();
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init(); $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 6);
    if (@$m->real_connect($c['SqlHost'], $c['SqlUser'], $c['SqlPassword'], $c['SqlTable'], $c['SqlPort'])) {
      $has = $m->query("SHOW TABLES LIKE 'users'");
      if ($has && $has->num_rows) { WizardTools::backupDb($m, $b['ts']); }
      $m->close();
    }
    $S['ts'] = $b['ts'];
    $okc(['log' => 'Bilgiler doğrulandı, mevcut ayarlar ve (varsa) panel veritabanı yedeklendi']);
  }

  if ($adim === 'panel_db') {
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init(); $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
    if (!@$m->real_connect($c['SqlHost'], $c['SqlUser'], $c['SqlPassword'], null, $c['SqlPort'])) { $fail(WizardTools::friendly($m->connect_error)); }
    if (!$m->select_db($c['SqlTable'])) {
      $dbq = '`' . str_replace('`', '``', $c['SqlTable']) . '`';
      if (!$m->query("CREATE DATABASE IF NOT EXISTS $dbq CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci") || !$m->select_db($c['SqlTable'])) {
        $fail('Hosting veritabanı bulunamadı ve oluşturulamadı: hosting panelinden “' . $c['SqlTable'] . '” veritabanını oluşturup kullanıcıya tüm yetkileri verin.');
      }
    }
    $m->set_charset('utf8mb4');
    $full = $root . '/sql/tasima_metin2_panel.sql';
    $file = is_file($full) ? $full : $root . '/sql/panel_schema.sql';
    $r = MigrationTools::importFile($m, $file);
    if (!$r['ok']) { $fail(WizardTools::friendly($r['error'])); }
    $n = (int) $m->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetch_row()[0];
    $m->close();
    $okc(['log' => 'Panel tabloları kuruldu (' . $n . ' tablo)']);
  }

  if ($adim === 'admin') {
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init(); $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
    if (!@$m->real_connect($c['SqlHost'], $c['SqlUser'], $c['SqlPassword'], $c['SqlTable'], $c['SqlPort'])) { $fail(WizardTools::friendly($m->connect_error)); }
    $m->set_charset('utf8mb4');
    $hash = password_hash($adminP, PASSWORD_BCRYPT); $now = date('Y-m-d H:i:s'); $tok = bin2hex(random_bytes(16));
    $q = $m->prepare('SELECT user_id FROM users WHERE user_name = ? LIMIT 1');
    if (!$q) { $fail('Kullanıcı tablosu okunamadı (panel tabloları kurulmamış olabilir).'); }
    $q->bind_param('s', $adminU); $q->execute(); $q->store_result();
    if ($q->num_rows > 0) {
      $up = $m->prepare("UPDATE users SET user_password = ?, user_rank = '9', user_status = '1', user_token = ? WHERE user_name = ?");
      $up->bind_param('sss', $hash, $tok, $adminU); $up->execute();
      $err = $up->error;
    } else {
      $in = $m->prepare("INSERT INTO users (user_name,user_password,user_rank,user_status,user_role,user_token,user_create_date,user_login_date,user_end_session) VALUES (?,?,'9','1','[]',?,?,?,'0')");
      $in->bind_param('sssss', $adminU, $hash, $tok, $now, $now); $in->execute();
      $err = $in->error;
    }
    if ($err) { $fail('Yönetici hesabı oluşturulamadı: ' . substr($err, 0, 100)); }
    $m->close();
    $okc(['log' => 'Yönetici hesabı “' . $adminU . '” hazırlandı']);
  }

  // ================= PAKETLI MOD: tek paket (vds_hepsi.tar.gz) =================
  if ($adim === 'vds_gonder') {
    $needVds();
    $pk = WizardTools::paketBul();
    if (!$pk) {
      $vp = WizardTools::vdsPaketVarMi($vdsIp, $sshPort, $sshPass);
      if (!empty($vp['var'])) { $okc(['ilerleme' => 1, 'log' => 'Paket VDS’te zaten var (' . fmtMb($vp['size']) . '): yeniden yüklenmiyor, kurulum kaldığı yerden devam edecek']); }
      $fail('Paket hostingte bulunamadı: dosyayı seçip yeniden deneyin ya da FTP ile ' . WizardTools::PAKET_ADI . ' dosyasını kurulum klasörüne koyun.');
    }
    $r = WizardTools::vdsParcaGonder($vdsIp, $sshPort, $sshPass, $pk['path'], 8388608);
    if (empty($r['ok'])) { $fail($r['msg']); }
    if (!$r['bitti']) {
      $okc(['bekle' => true, 'ilerleme' => $r['gonderilen'] / max(1, $r['toplam']), 'log' => 'Paket VDS’e aktarılıyor: ' . fmtMb($r['gonderilen']) . ' / ' . fmtMb($r['toplam'])]);
    }
    $okc(['ilerleme' => 1, 'log' => 'Paket VDS’e aktarıldı (' . fmtMb($r['toplam']) . ')']);
  }

  if ($adim === 'vds_baslat') {
    $needVds();
    if (!filter_var($vdsIp, FILTER_VALIDATE_IP)) { $fail('Tek paket kurulumu için VDS adresi bir IP adresi olmalı (alan adı değil).'); }
    $r = WizardTools::vdsKurBaslat($vdsIp, $sshPort, $sshPass, $vdsIp, WizardTools::panelIp());
    if (empty($r['ok'])) { $fail($r['msg']); }
    $S['vds_t0'] = time(); $S['vds_hata'] = 0;
    $okc(['log' => 'VDS kurulumu arka planda başlatıldı (nohup + durum dosyası)']);
  }

  if ($adim === 'vds_bekle') {
    $needVds();
    $d = WizardTools::vdsDurum($vdsIp, $sshPort, $sshPass);
    if (!$d['ok']) {
      $S['vds_hata'] = (int) ($S['vds_hata'] ?? 0) + 1;
      if ($S['vds_hata'] >= 6) { $fail('VDS’ten durum okunamıyor: ' . $d['msg'] . ' (kurulum VDS’te devam ediyor olabilir; birkaç dakika sonra “Tekrar dene”ye basın).'); }
      $okc(['bekle' => true, 'pct' => (int) ($S['vds_pct'] ?? 0), 'log' => 'VDS’e yeniden bağlanılıyor…']);
    }
    $S['vds_hata'] = 0;
    if ($d['bitti'] === 'HATA') {
      $gl = WizardTools::vdsGunluk($vdsIp, $sshPort, $sshPass);
      if ($gl !== '') { WizardTools::gunluk("---- VDS kurulum.log ----\n" . rtrim($gl) . "\n---- VDS kurulum.log sonu ----"); }
      $fail('VDS kurulumu başarısız: ' . $d['bitti_msg'] . ' — eski oyun/veritabanı verisi /root/mekan2_yedek_… klasöründe güvende. Günlüğü indirip sorunu giderin, sonra “Tekrar dene”ye basın.');
    }
    if ($d['bitti'] === 'OK') { $S['vds_pct'] = 100; $okc(['pct' => 100, 'log' => 'VDS kurulumu tamamlandı']); }
    if ($d['pct'] === 0 && $d['msg'] === '' && time() - (int) ($S['vds_t0'] ?? time()) > 90) { $fail('VDS kurulum betiği 90 saniyedir başlamadı. VDS’te /root/mekan2_kurulum/nohup.out dosyasına bakın.'); }
    if ($d['yas'] > 1200) { $fail('VDS kurulumu 20 dakikadır ilerlemiyor (son adım: ' . $d['msg'] . '). Günlüğü indirip VDS’te /root/mekan2_kurulum/kurulum.log dosyasına bakın.'); }
    $S['vds_pct'] = $d['pct'];
    $okc(['bekle' => true, 'pct' => $d['pct'], 'log' => 'VDS: %' . $d['pct'] . ' · ' . $d['msg'], 'konsol' => $d['canli'] ?? [], 'indirme' => $d['indirme'] ?? null]);
  }

  if ($adim === 'vds_sonuc') {
    $needVds();
    $gl = WizardTools::vdsGunluk($vdsIp, $sshPort, $sshPass);
    $res = WizardTools::vdsSonuc($vdsIp, $sshPort, $sshPass);
    if (empty($res['TOKEN']) || empty($res['MYSQL_USER']) || empty($res['MYSQL_PASS'])) { $fail('VDS kurulumu bitti ama sonuç dosyası okunamadı (token/MySQL bilgisi yok). Günlüğü indirip kurulum.log dosyasına bakın.'); }
    if ($gl !== '') { $gl = str_replace([$res['MYSQL_PASS'], $res['TOKEN']], '***', $gl); WizardTools::gunluk("---- VDS kurulum.log ----\n" . rtrim($gl) . "\n---- VDS kurulum.log sonu ----"); }
    $S['token'] = $res['TOKEN']; $S['myUser'] = $res['MYSQL_USER']; $S['myPass'] = $res['MYSQL_PASS']; $S['gamedir'] = $res['GAMEDIR'] ?? '/usr/game';
    $notes = [];
    if (!empty($res['YEDEK'])) { $notes[] = 'Önceki oyun/veritabanı verisi VDS’te ' . $res['YEDEK'] . ' klasörüne yedeklendi.'; }
    if (!empty(trim($res['EKSIK_LIB'] ?? ''))) { $notes[] = 'Oyun için eksik kütüphane(ler): ' . $res['EKSIK_LIB'] . ' — oyun açılmayabilir; Günlüğü indirin.'; }
    if ((int) ($res['SUREC_DB'] ?? 0) < 1) { $notes[] = 'Oyun veritabanı süreci (db) şu an çalışmıyor görünüyor; panelden “Sunucuyu başlat” ile deneyin.'; }
    if (!empty($res['SRC_DIR'])) { $S['cfg']['SrcDir'] = $res['SRC_DIR']; $S['cfg']['SrcGameDir'] = $res['SRC_GAME'] ?? ''; $S['cfg']['SrcDbDir'] = $res['SRC_DB'] ?? ''; $notes[] = 'Kaynak kod ' . $res['SRC_DIR'] . ' altına yerleştirildi; derleme paketleri kuruldu' . (!empty($res['DERLEME']) ? ' · derleme testi: ' . $res['DERLEME'] : '') . '. Panelde Source/Derleme yolları otomatik ayarlandı.'; }
    if (!empty($res['MYSQL_TUR'])) { $notes[] = 'Algılanan veritabanı biçimi: ' . $res['MYSQL_TUR']; }
    $okc(['log' => 'VDS kurulumu doğrulandı: Kontrol API, MySQL kullanıcısı ve oyun süreçleri (db=' . (int) ($res['SUREC_DB'] ?? 0) . ', game=' . (int) ($res['SUREC_GAME'] ?? 0) . ') hazır', 'notes' => $notes]);
  }

  // ================= KART 2: kendi arsivlerim (game + mysql + istege bagli source) =================
  if ($adim === 'vds_arsiv_gonder') {
    $needVds();
    $S['uzak'] = (array) ($S['uzak'] ?? []);
    foreach (['game', 'mysql', 'source'] as $t) {
      if (!empty($S['uzak'][$t . '_tamam'])) { continue; }
      $ab = WizardTools::arsivBul($t);
      if (!$ab) {
        clearstatcache();
        if (is_file(WizardTools::arsivParcaYolu($t)) && filesize(WizardTools::arsivParcaYolu($t)) > 0) { $fail(ucfirst($t) . ' arşivinin hostinge yüklenmesi yarıda kalmış: aynı dosyayı yeniden seçip “Tekrar dene”ye basın (kaldığı yerden devam eder).'); }
        if ($t === 'game') { $fail('Game arşivi hostingte bulunamadı: game.tar.gz dosyanızı seçip yeniden deneyin.'); }
        $S['uzak'][$t . '_tamam'] = 1; continue;
      }
      $uz = WizardTools::VDS_DIZIN . '/' . $t . '.' . $ab['uzanti'];
      $r = WizardTools::vdsDosyaGonder($vdsIp, $sshPort, $sshPass, $ab['path'], $uz, 8388608);
      if (empty($r['ok'])) { $fail($r['msg']); }
      $ad = ['game' => 'Game', 'mysql' => 'MySQL', 'source' => 'Source'][$t];
      if (!$r['bitti']) { $okc(['bekle' => true, 'ilerleme' => $r['gonderilen'] / max(1, $r['toplam']), 'log' => $ad . ' arşivi VDS’e aktarılıyor: ' . fmtMb($r['gonderilen']) . ' / ' . fmtMb($r['toplam'])]); }
      $S['uzak'][$t] = $uz; $S['uzak'][$t . '_tamam'] = 1;
      $okc(['bekle' => true, 'ilerleme' => 0, 'log' => $ad . ' arşivi VDS’e aktarıldı (' . fmtMb($r['toplam']) . ')']);
    }
    $okc(['ilerleme' => 1, 'log' => 'Tüm arşivler VDS’e aktarıldı (' . implode(', ', array_keys(array_filter(['game' => !empty($S['uzak']['game']), 'mysql' => !empty($S['uzak']['mysql']), 'source' => !empty($S['uzak']['source'])]))) . ')']);
  }

  if ($adim === 'vds_arsiv_baslat') {
    $needVds();
    $u = (array) ($S['uzak'] ?? []);
    $r = WizardTools::vdsArsivKurBaslat($vdsIp, $sshPort, $sshPass, $vdsIp, WizardTools::panelIp(), ['game' => $u['game'] ?? '', 'mysql' => $u['mysql'] ?? '', 'source' => $u['source'] ?? ''], $derle);
    if (empty($r['ok'])) { $fail($r['msg']); }
    $S['vds_t0'] = time(); $S['vds_hata'] = 0;
    $okc(['log' => 'Evrensel kurulum VDS’te arka planda başladı: arşiv yapısı, MySQL türü ve eksik kütüphaneler otomatik algılanacak' . ($derle ? ' · derleme testi açık' : '')]);
  }

  // ================= KART 3 + tum modlar: otonom files tanima =================
  if ($adim === 'vds_kesif') {
    $needVds();
    @set_time_limit(1900);
    $notes = [];
    if ($mod === 'bagla' && empty($S['vds_yedek'])) {
      // Mevcut oyuna dokunmadan ONCE tam yedek: "Tek Tikla Eski Haline Don" bu yedege doner
      $y = WizardTools::vdsYedekAl($vdsIp, $sshPort, $sshPass, 'baglanti_oncesi', true);
      if (!empty($y['id'])) { $S['vds_yedek'] = (string) $y['id']; }
      else { $notes[] = 'Bağlantı öncesi VDS yedeği alınamadı (' . ($y['hata'] ?? 'bilinmeyen') . '): kurulum devam ediyor ama geri dönüş düğmesi kullanılamayacak.'; }
    }
    $k = WizardTools::vdsKesif($vdsIp, $sshPort, $sshPass);
    if (empty($k['ok'])) {
      if ($mod === 'bagla') { $fail('Oyun dosyaları tanınamadı: ' . ($k['hata'] ?? 'bilinmeyen hata') . ' — oyununuz kurulu değilse 1. veya 2. kartı seçin.'); }
      $okc(['log' => 'Files tanıma atlandı: ' . ($k['hata'] ?? ''), 'notes' => $notes]);
    }
    $S['kesif'] = $k;
    $S['gamedir'] = (string) $k['oyun_dizini'];
    $S['cfg'] = array_merge((array) ($S['cfg'] ?? []), WizardTools::kesifKaydet($k));
    $mods = array_keys(array_filter((array) ($k['moduller'] ?? []), function ($m) { return !empty($m['kurulu']); }));
    foreach ((array) ($k['notlar'] ?? []) as $n) { $notes[] = (string) $n; }
    $my = (array) ($k['mysql'] ?? []);
    $log = 'Files otomatik tanındı (' . round(((int) ($k['sure_ms'] ?? 0)) / 1000, 1) . ' sn): ' . $k['oyun_dizini']
         . ' · locale ' . ($k['locale']['ad'] ?? '?') . ' · ' . ($k['proto_modu'] ?? '') . ' · kanallar ' . implode(', ', (array) ($k['kanal_portlari'] ?? [])) . ' · auth ' . ($k['auth_port'] ?? '?')
         . (!empty($my['surum']) ? ' · ' . ($my['tur'] ?? 'MySQL') . ' ' . $my['surum'] . ' (karakter kalkanı: ' . ($my['panel_charset'] ?? 'latin5') . ')' : '')
         . (!empty($k['hesap']['bakiye']) ? ' · bakiye sütunu: ' . $k['hesap']['bakiye'] : '')
         . ($mods ? ' · özel modüller: ' . implode(', ', $mods) : '')
         . (!empty($S['vds_yedek']) ? ' · bağlantı öncesi yedek alındı' : '');
    $okc(['log' => $log, 'notes' => $notes, 'yedek' => $S['vds_yedek'] ?? '']);
  }

  if ($adim === 'vds_sifre') {
    $needVds();
    $yeni = 'M2' . bin2hex(random_bytes(10));
    $user = (string) ($S['kesif']['mysql_kullanici'] ?? '') ?: 'mt2';
    if (in_array(strtolower($user), ['root', 'mysql.sys', 'mariadb.sys'], true)) { $user = 'mt2'; }
    $r = WizardTools::vdsSifreEsitle($vdsIp, $sshPort, $sshPass, $user, $yeni, WizardTools::panelIp());
    if (!empty($r['ok'])) {
      $S['myUser'] = (string) ($r['kullanici'] ?? $user); $S['myPass'] = $yeni;
      $okc(['log' => 'Oyun MySQL şifresi tüm CONFIG dosyalarında, db/conf.txt’de ve yetkilerde (localhost, %, hosting IP) eşitlendi (' . (int) ($r['degisen_dosya'] ?? 0) . ' dosya)',
            'notes' => ['Açık oyun süreçlerinin yeni şifreyi alması için yeniden başlatılmaları gerekir; kurulumun sonunda otomatik kontrol edilir.']]);
    }
    // Yedek yol: eski yontem (root/kurtarma oturumu ile yeni sifre)
    $gd = $S['gamedir'] ?? '/usr/game';
    $o = WizardTools::vdsMysqlSifreYenile($vdsIp, $sshPort, $sshPass, $gd, $S['ts'] ?? date('Ymd_His'));
    if (empty($o['ok'])) { $fail('Oyun MySQL şifresi eşitlenemedi: ' . ($r['hata'] ?? '') . ' / ' . $o['msg']); }
    $S['myUser'] = $o['user']; $S['myPass'] = $o['pass'];
    $u = WizardTools::vdsUzakIzin($vdsIp, $sshPort, $sshPass, $o['user'], $o['pass']);
    WizardTools::vdsAdminIpGuncelle($vdsIp, $sshPort, $sshPass, $gd, $vdsIp, WizardTools::panelIp());
    $okc(['log' => $o['msg'] . ' · ' . $u['msg'], 'notes' => ['Oyun MySQL şifresi değişti: açık oyun süreçlerinin yeni şifreyi alması için yeniden başlatılmaları gerekir.']]);
  }

  // ================= Mevcut VDS (eski API modu adimlari; Kart 3 de kullanir) =================
  if ($adim === 'vds_ip') {
    $needVds();
    $det = WizardTools::detectGameDir($vdsIp, $sshPort, 'root', $sshPass);
    if (!$det['ok']) { $fail($det['msg']); }
    if ($det['dir'] === '') { $fail('VDS’te oyun dizini bulunamadı: paketi (vds_hepsi.tar.gz) seçip kurulumu yeniden başlatın.'); }
    $S['gamedir'] = $det['dir'];
    $r = WizardTools::vdsIpGuncelle($vdsIp, $sshPort, $sshPass, $det['dir'], $vdsIp, $S['ts'] ?? date('Ymd_His'));
    if (empty($r['ok'])) { $fail($r['msg']); }
    $okc(['log' => $r['msg'], 'notes' => $r['changed'] > 0 ? ['Oyun CONFIG dosyaları değişti: yeni IP’nin geçerli olması için oyun süreçlerini (channel/auth/db) yeniden başlatın.'] : []]);
  }

  if ($adim === 'vds_kur') {
    $needVds();
    $gameDir = $S['gamedir'] ?? '/usr/game';
    $r = WizardTools::sshInstall($vdsIp, $sshPort, 'root', $sshPass, ['tunnel' => true, 'game_dir' => $gameDir, 'ip' => $vdsIp]);
    if (empty($r['ok'])) {
      $why = $r['msg'] ?? 'VDS kurulumu başarısız';
      if (!empty($r['manual'])) { $why .= '. Elle kurmak için: ' . WizardTools::manualSshCommand($vdsIp); }
      elseif (!empty($r['log'])) { $why .= ' — ' . substr(str_replace("\n", ' | ', $r['log']), -600); }
      $fail($why);
    }
    $S['token'] = $r['token'];
    $okc(['log' => 'VDS’e Kontrol API, panel_files.py ve 8080 HTTP tüneli kuruldu ve başlatıldı (' . (int) ($r['sent'] ?? 0) . ' dosya gönderildi)']);
  }

  if ($adim === 'vds_db') {
    $needVds();
    $gd = $S['gamedir'] ?? '/usr/game';
    // Eski sifre ISTENMEZ: yeni guclu sifre uretilir, root/kurtarma oturumuyla atanir, CONFIG + db/conf.txt yazilir
    $r = WizardTools::vdsMysqlSifreYenile($vdsIp, $sshPort, $sshPass, $gd, $S['ts'] ?? date('Ymd_His'));
    if (empty($r['ok'])) { $fail($r['msg']); }
    $S['myUser'] = $r['user']; $S['myPass'] = $r['pass'];
    $notes = ['Oyun MySQL şifresi değişti: açık oyun süreçlerinin (db/auth/kanallar) yeni şifreyi alması için VDS’te yeniden başlatılması gerekir.'];
    $u = WizardTools::vdsUzakIzin($vdsIp, $sshPort, $sshPass, $r['user'], $r['pass']);
    $log = $r['msg'] . ' · ' . $u['msg'];
    $pip = WizardTools::panelIp();
    $a = WizardTools::vdsAdminIpGuncelle($vdsIp, $sshPort, $sshPass, $gd, $vdsIp, $pip);
    if (empty($a['ok'])) { $notes[] = 'adminpage_ip güncellenemedi: ' . $a['msg']; } else { $log .= ' · ' . $a['msg']; }
    $okc(['log' => $log, 'notes' => $notes]);
  }

  // ================= Ortak adimlar =================
  if ($adim === 'port_test') {
    // Kontrol API: 8080 -> 8443/8888/2083/2087/9090 -> hicbiri acik degilse SSH yedek tuneli (kurulum durmaz)
    $open8080 = false;
    for ($i = 0; $i < 3; $i++) { if (WizardTools::tcpOpen($vdsIp, 8080, 4)) { $open8080 = true; break; } sleep(2); }
    if ($open8080) { $api = ['ok' => true, 'port' => 8080, 'mod' => 'tcp', 'msg' => '8080 hosting’ten erişilebilir']; }
    elseif ($vdsIpOk && $sshPass !== '') { $api = WizardTools::vdsApiPortBul($vdsIp, $sshPort, $sshPass, $S['gamedir'] ?? '/usr/game', (int) ($S['termPort'] ?? 19502)); }
    else { $api = ['ok' => false, 'msg' => '8080 kapalı ve SSH bilgisi yok']; }
    if (empty($api['ok'])) { $fail('Hosting, VDS’teki Kontrol API’ye ulaşamıyor: ' . $api['msg'] . '. VDS sağlayıcınızın güvenlik duvarında 8080/tcp portunu açın, sonra “Tekrar dene”ye basın.', ['portlar' => WizardTools::portRapor($vdsIp, [])]); }
    $S['apiPort'] = (int) $api['port']; $S['apiMod'] = $api['mod'];
    $open3306 = WizardTools::tcpOpen($vdsIp, 3306, 4);
    if (!$open3306) {
      $fail('Hosting, VDS’in 3306/tcp (oyun veritabanı) portuna ulaşamıyor. VDS sağlayıcınızın güvenlik duvarında (ya da VDS’teki pf/ipfw’de) bu portu hosting IP’sine açın, sonra “Tekrar dene”ye basın.', ['portlar' => WizardTools::portRapor($vdsIp, [])]);
    }
    // FreeBSD Terminal: 19502 dışarıdan kapalıysa alternatif portları (8443, 8888, 2083, 2087, 9090, 9443, 10000) dener ve ilk açık olanı seçer.
    // Hiçbiri açık değilse kurulum DURMAZ: %100 tamamlanır, kullanıcıya açması gereken port bilgi notu olarak gösterilir.
    $tp = ['ok' => false, 'port' => 19502, 'kapali' => true, 'msg' => '', 'notes' => []];
    if ($vdsIpOk && $sshPass !== '') {
      try { $tp = WizardTools::vdsTerminalPortBul($vdsIp, $sshPort, $sshPass, $S['gamedir'] ?? '/usr/game'); }
      catch (\Throwable $x) { $tp['notes'][] = 'Terminal port seçimi atlandı: ' . substr($x->getMessage(), 0, 120); }
    } else {
      if (WizardTools::tcpOpen($vdsIp, 19502, 4)) { $tp['ok'] = true; $tp['kapali'] = false; }
      else { $tp['notes'][] = 'VDS sağlayıcınızın müşteri panelindeki güvenlik duvarından 19502 portuna izin verin (FreeBSD Terminal için).'; }
    }
    $S['termPort'] = (int) ($tp['port'] ?: 19502);
    $S['termKapali'] = !empty($tp['kapali']);
    $notes = (array) $tp['notes'];
    $log = 'Kontrol API: ' . ($S['apiMod'] === 'ssh' ? 'SSH yedek tüneli' : $S['apiPort'] . ' portu') . ($S['apiPort'] !== 8080 ? ' (' . $api['msg'] . ')' : '') . ' · 3306 (MySQL) bağlantısı doğrulandı · ' . ($tp['kapali'] ? 'FreeBSD Terminal ' . $S['termPort'] . ' portunda çalışıyor ama dışarıdan kapalı (bilgi notuna bakın; kurulum devam ediyor)' : 'FreeBSD Terminal portu: ' . $S['termPort'] . ' (hosting’ten erişilebilir)');
    $extra = $tp['kapali'] ? ['portlar' => WizardTools::portRapor($vdsIp, [])] : [];
    $okc(array_merge(['log' => $log, 'notes' => $notes], $extra));
  }

  if ($adim === 'vds_oku') {
    if (empty($S['token']) || empty($S['myUser'])) { $fail('VDS kurulum bilgileri alınamadı; önceki adımlar tekrar çalıştırılmalı.'); }
    $pull = null;
    for ($i = 0; $i < 5; $i++) {
      $pull = WizardTools::pullFromVds($vdsIp, $S['token'], $S['myUser'], $S['myPass'], 3306, 'player', (int) ($S['apiPort'] ?? 0), (string) ($S['apiMod'] ?? 'tcp'), $sshPort);
      if ($pull['ok'] || strpos($pull['err'], 'ulaşılamıyor') === false) { break; }
      sleep(3);
    }
    if (!$pull['ok']) { $fail($pull['err']); }
    $onceki = (array) ($S['cfg'] ?? []);   // vds_kesif / vds_sonuc sonuclari (karakter seti, bakiye, HWID, kaynak kod yollari) korunur
    $S['cfg'] = array_merge($onceki, $pull['cfg']);
    $S['cfg']['GameDir'] = $S['gamedir'] ?? '/usr/game';
    if (!empty($S['kesif']['ok'])) { $S['cfg'] = array_merge($S['cfg'], array_diff_key(WizardTools::kesifKaydet($S['kesif']), ['p2pChannel' => 1])); }
    $S['kanallar'] = $pull['channels']; $S['authPort'] = (int) $pull['auth_port'];
    $notes = $pull['notes'];
    $rap = WizardTools::portRapor($vdsIp, array_merge($pull['channels'], [(int) $pull['auth_port']]));
    $kapali = [];
    foreach ($rap as $p) { if (!$p['acik'] && $p['port'] > 8080) { $kapali[] = $p['port']; } }
    $extra = [];
    if ($kapali) {
      $extra['portlar'] = $rap;
      $notes[] = 'Oyuncuların girebilmesi için VDS güvenlik duvarında şu portlar açık olmalı: ' . implode(', ', $kapali) . ' (panelin çalışmasına engel değil, oyun istemcileri için gerekli; oyun süreçleri henüz açılmamış da olabilir).';
    }
    $log = 'Algılandı → kanallar (portlar): ' . implode(', ', $pull['channels']) . ' · auth: ' . $pull['auth_port'] . ' · oyun dizini: ' . $S['cfg']['GameDir']
         . (isset($pull['cfg']['TimeZone']) && $pull['cfg']['TimeZone'] !== '' ? ' · saat dilimi: ' . $pull['cfg']['TimeZone'] : '');
    $okc(array_merge(['log' => $log, 'notes' => $notes], $extra));
  }

  if ($adim === 'oyun') {
    $g = gameConn($c, $e);
    if (!$g) { $okc(['log' => 'Oyun veritabanı yardımcı tabloları atlandı (bağlanılamadı: ' . WizardTools::friendly((string) $e, 'vds') . ')']); }
    foreach (['/sql/yonetim_install.sql', '/writable/etkinlik_takvim_install.sql'] as $f) { if (is_file($root . $f)) { MigrationTools::importFile($g, $root . $f); } }
    $r = WizardTools::repairSchema($g, $c['Metin2DbName'], true);
    $g->close();
    // Sema eslestirici: account.account'ta HWID sutunu yoksa guvenli ALTER ile 'mac' eklenir (VDS'te files_kesif.py, yedekli)
    $hw = '';
    if ($vdsIpOk && $sshPass !== '' && empty($S['kesif']['hesap']['hwid'])) {
      $h = WizardTools::vdsKesifKomut($vdsIp, $sshPort, $sshPass, 'hwid-ekle', 120);
      if (!empty($h['ok'])) { $S['cfg']['HwidSutunu'] = (string) ($h['sutun'] ?? 'mac'); $hw = !empty($h['eklendi']) ? ' · account tablosuna HWID (mac) sütunu eklendi' : ''; }
      else { $hw = ' · HWID sütunu eklenemedi: ' . substr((string) ($h['hata'] ?? ''), 0, 100); }
    }
    $okc(['log' => 'Oyun veritabanı hazırlandı (Cark, Fırsat, Sezon, sistem anahtarları)' . ($r['fixed'] ? ' — ' . $r['fixed'] . ' uyum düzeltmesi yapıldı' : '') . $hw]);
  }

  if ($adim === 'pazar') {
    // oyun/ (oyuncu sitesi) bu dagitimda yoksa adimi atla
    if (!is_file($root . '/oyun/pazar/lib.php')) { $okc(['log' => 'Oyuncu Pazarı atlandı (oyun/ klasörü bu pakette yok)', 'notes' => []]); }
    // Oyuncu Pazari: site veritabani, oyun config dosyalari, pazar tablolari, oyun ici NPC gorevi
    $notes = [];
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init(); $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
    if (!@$m->real_connect($c['SqlHost'], $c['SqlUser'], $c['SqlPassword'], null, $c['SqlPort'])) { $fail(WizardTools::friendly($m->connect_error)); }
    $m->set_charset('utf8mb4');
    $use = $c['SqlTable'];
    $m->query('CREATE DATABASE IF NOT EXISTS `oyun_site` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    if ($m->select_db('oyun_site')) {
      $use = 'oyun_site';
      $S['cfg']['WebshopDbHost'] = $c['SqlHost']; $S['cfg']['WebshopDbPort'] = (string) $c['SqlPort'];
      $S['cfg']['WebshopDbName'] = 'oyun_site'; $S['cfg']['WebshopDbUser'] = $c['SqlUser']; $S['cfg']['WebshopDbPass'] = $c['SqlPassword'];
    } else {
      $m->select_db($c['SqlTable']);
      $notes[] = 'oyun_site veritabanı oluşturulamadı (hosting yetkisi): oyuncu sitesi tabloları panel veritabanına (' . $c['SqlTable'] . ') kuruldu.';
    }
    $ex = $m->query("SHOW TABLES LIKE 'settings'");
    if ($ex && !$ex->num_rows) {
      $m->query('CREATE TABLE IF NOT EXISTS settings (anahtar VARCHAR(100) NOT NULL PRIMARY KEY, deger TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } elseif ($ex) {
      // settings tablosu zaten var ama panelin şemasında (setting_id/setting_name/setting_content): Pazar/oyun sitesi anahtar+deger sütunlarını bekler.
      // Mevcut veri korunur; eksik sütunlar eklenir ve panel sütunları boş bırakılabilir yapılır (INSERT INTO settings (anahtar, deger) çalışsın).
      $cols = [];
      if ($rc = $m->query('SHOW COLUMNS FROM settings')) { while ($rw = $rc->fetch_assoc()) { $cols[strtolower($rw['Field'])] = $rw; } }
      if ($cols && !isset($cols['anahtar'])) {
        $m->query('ALTER TABLE settings ADD COLUMN anahtar VARCHAR(100) NULL DEFAULT NULL');
        $m->query('ALTER TABLE settings ADD UNIQUE KEY uq_settings_anahtar (anahtar)');
      }
      if ($cols && !isset($cols['deger'])) { $m->query('ALTER TABLE settings ADD COLUMN deger TEXT NULL'); }
      if (isset($cols['setting_name']) && $cols['setting_name']['Default'] === null) { $m->query("ALTER TABLE settings MODIFY setting_name VARCHAR(255) NOT NULL DEFAULT ''"); }
      if (isset($cols['setting_content']) && strtoupper((string) $cols['setting_content']['Null']) === 'NO') { $m->query('ALTER TABLE settings MODIFY setting_content LONGTEXT NULL'); }
      if (isset($cols['setting_id']) && stripos((string) $cols['setting_id']['Extra'], 'auto_increment') === false && stripos((string) $cols['setting_id']['Key'], 'PRI') !== false) { $m->query('ALTER TABLE settings MODIFY setting_id INT NOT NULL AUTO_INCREMENT'); }
      $chk = $m->query("SHOW COLUMNS FROM settings LIKE 'anahtar'");
      if (!$chk || !$chk->num_rows) { $fail('settings tablosuna anahtar/deger sütunları eklenemedi: ' . substr((string) $m->error, 0, 120) . ' — veritabanı kullanıcısına ALTER yetkisi verin.'); }
      $notes[] = 'Var olan settings tablosuna Pazar için anahtar/deger sütunları eklendi (mevcut kayıtlar korundu).';
    }
    $m->close();

    // oyuncu portali (oyun/) pakette yoksa yalniz bu kisim atlanir; veritabani/settings adimi yukarida tamamlandi
    if (!is_file($root . '/oyun/pazar/lib.php')) {
      $notes[] = 'Oyuncu portalı (oyun/ klasörü) pakette olmadığı için Oyuncu Pazarı kurulumu atlandı.';
      $okc(['log' => 'Oyuncu portalı yok: Oyuncu Pazarı adımı atlandı', 'notes' => $notes]);
    }

    // oyun/app/config dosyalarindaki baglanti sabitleri
    $setDef = function (string $file, array $vals) {
      if (!is_file($file) || !is_writable($file)) { return false; }
      $t = (string) file_get_contents($file);
      foreach ($vals as $k => $v) {
        $t = preg_replace_callback('/define\(\s*([\'"])' . preg_quote($k, '/') . '\1\s*,\s*([\'"])(.*?)\2\s*\)/s', function ($mm) use ($k, $v) {
          return "define('" . $k . "', '" . addcslashes((string) $v, "'\\") . "')";
        }, $t);
      }
      return file_put_contents($file, $t) !== false;
    };
    $gv = ['GAME_DB_HOST' => $c['Metin2Host'], 'GAME_DB_USER' => $c['Metin2User'], 'GAME_DB_PASS' => $c['Metin2Password'], 'GAME_DB_PORT' => (string) $c['Metin2DbPort']];
    $okW = $setDef($root . '/oyun/app/config/database.php', $gv + ['URL' => rtrim($c['SiteUrl'], '/') . '/oyun/', 'DB_HOST' => $c['SqlHost'], 'DB_NAME' => $use, 'DB_USER' => $c['SqlUser'], 'DB_PASS' => $c['SqlPassword']]);
    $setDef($root . '/oyun/app/config/gamedatabase.php', $gv);
    if (!$okW) { $fail('oyun/app/config/database.php bulunamadı ya da yazılamıyor: oyun klasörünü yükleyip izinleri 775 yapın.'); }

    // pazar tablolari
    try {
      require_once $root . '/oyun/pazar/lib.php';
      require_once $root . '/oyun/pazar/charlib.php';
      require_once $root . '/oyun/pazar/ext.php';
      \Pz::install(); \Pz::migrate(); \PzChar::install(); \PzX::install();
      try { \Pz::installGame(); } catch (\Throwable $x) { $notes[] = 'Oyun veritabanında player.pz_inbox tablosu kurulamadı (' . substr($x->getMessage(), 0, 90) . '): oyundaki Yaşlı Kadın ile eşya gönderme çalışmaz.'; }
    } catch (\Throwable $x) { $fail('Pazar tabloları kurulamadı: ' . substr($x->getMessage(), 0, 160)); }

    // oyun ici NPC gorevi (Yasli Kadin)
    $qf = $root . '/sql/pazar_npc.quest';
    if (is_file($qf) && $vdsIpOk && $sshPass !== '') {
      $gd = preg_replace('/[^A-Za-z0-9_\/.\-]/', '', (string) ($S['gamedir'] ?? '/usr/game'));
      $sc = "QD=$gd/share/locale/turkey/quest\n[ -d \"\$QD\" ] || QD=\$(ls -d $gd/share/locale/*/quest 2>/dev/null | head -1)\n"
        . "if [ -z \"\$QD\" ] || [ ! -d \"\$QD\" ]; then echo HATA=quest_klasoru_yok; else\ncat > \"\$QD/pazar_npc.quest\" <<'M2_QUEST_EOF'\n" . str_replace("\r", '', (string) file_get_contents($qf)) . "\nM2_QUEST_EOF\n"
        . "grep -q '^pazar_npc.quest' \"\$QD/quest_list\" 2>/dev/null || { [ -n \"\$(tail -c1 \"\$QD/quest_list\" 2>/dev/null)\" ] && echo >> \"\$QD/quest_list\"; echo pazar_npc.quest >> \"\$QD/quest_list\"; }\n"
        // Quest dosyasi DERLENMELI (qc -> object/): yalniz yazmak yetmez, derlenmeyen gorev oyunda calismaz (esya birakinca hicbir sey olmaz)
        . "cd \"\$QD\" && { [ -x ./qc ] || chmod +x ./qc ./qc_x64 2>/dev/null; mkdir -p object; ./qc pazar_npc.quest >/tmp/m2_qc.out 2>&1 || ./qc_x64 pazar_npc.quest >/tmp/m2_qc.out 2>&1; }\n"
        . "if ls object 2>/dev/null | grep -qi pazar_npc; then echo QUEST_DERLENDI; else echo QUEST_DERLENMEDI; tail -n 5 /tmp/m2_qc.out 2>/dev/null; fi\n"
        . "echo QUEST_TAMAM\nfi\n";
      $r = WizardTools::vdsSh($vdsIp, $sshPort, $sshPass, $sc, 40);
      if (!empty($r['ok']) && strpos($r['out'], 'QUEST_DERLENDI') !== false) { $notes[] = 'Yaşlı Kadın görevi (pazar_npc.quest) VDS’e yazıldı ve derlendi: oyunda bir GM’in /reload q komutunu çalıştırması (ya da oyunun yeniden başlatılması) gerekir. NPC 9006 haritada durmalı.'; }
      elseif (!empty($r['ok']) && strpos($r['out'], 'QUEST_TAMAM') !== false) { $notes[] = 'Yaşlı Kadın görevi VDS’e yazıldı ama DERLENEMEDİ: VDS’te quest klasöründe “./qc pazar_npc.quest” çalıştırın, sonra /reload q yapın.'; }
      else { $notes[] = 'Yaşlı Kadın görevi VDS’e yazılamadı: sql/pazar_npc.quest dosyasını elle quest klasörüne koyup quest_list’e ekleyin.'; }
    } else { $notes[] = 'Yaşlı Kadın görevi atlandı (VDS bilgisi yok): sql/pazar_npc.quest dosyasını elle quest klasörüne koyun.'; }
    $okc(['log' => 'Oyuncu Pazarı kuruldu (' . $use . ' veritabanı, oyun config dosyaları, pazar tabloları)', 'notes' => $notes]);
  }

  if ($adim === 'hosting') { $okc(['log' => implode(' · ', WizardTools::hostingPrepare((string) ($c['SiteUrl'] ?? '')))]); }

  if ($adim === 'config') {
    $c['ENVIRONMENT'] = 'production';
    $c['FREEBSD_TERM_ENABLED'] = 1;      // FreeBSD Terminal yetkisi: yeni kurulumlarda otomatik acik
    $c['FREEBSD_TERM_PORT'] = (int) ($S['termPort'] ?? 19502);   // port_test adımının seçtiği açık terminal portu
    if ($c['FREEBSD_TERM_TOKEN'] === '') { $c['FREEBSD_TERM_TOKEN'] = $c['SERVER_CONTROL_TOKEN']; }
    $c['ApiMod'] = ($S['apiMod'] ?? 'tcp') === 'ssh' ? 'ssh' : 'tcp';
    $c['SshPort'] = $sshPort;
    if (!empty($S['apiPort'])) { $c['SERVER_CONTROL_PORT'] = (int) $S['apiPort']; }
    if (!ServerConfig::save($c)) { $fail('Ayar dosyası yazılamadı: writable klasör iznini 775 yapın.'); }
    $chk = ServerConfig::load();
    if ($chk['Metin2Host'] !== $c['Metin2Host'] || $chk['SqlTable'] !== $c['SqlTable']) { $fail('Ayarlar yazıldı ama okunamadı: hosting panelinden OPcache’i sıfırlayıp tekrar deneyin.'); }
    $okc(['log' => 'writable/server_config.php oluşturuldu (kanallar, portlar, saat dilimi, oyun dizini)']);
  }

  if ($adim === 'oyun_baslat') {
    $needVds();
    $r = WizardTools::vdsOyunBaslat($vdsIp, $sshPort, $sshPass, $S['gamedir'] ?? '/usr/game');
    if (empty($r['ok'])) { $fail($r['msg']); }
    $ak = 0; $kapali = []; $yeni = [];
    foreach ($r['surecler'] as $x) { if ($x['aktif']) { $ak++; } else { $kapali[] = $x['ad']; } if ($x['yeni']) { $yeni[] = $x['ad']; } }
    $notes = $kapali ? ['Şu süreçler aktif görünmüyor: ' . implode(', ', $kapali) . ' — VDS’te /usr/game/<klasör>/syserr dosyasına bakın veya panelden “Sunucuyu başlat”ı deneyin.'] : [];
    $okc(['log' => 'Oyun süreçleri kontrol edildi: ' . $ak . '/4 aktif' . ($yeni ? ' (yeni başlatılan: ' . implode(', ', $yeni) . ')' : ' (hepsi zaten açıktı)'), 'surecler' => $r['surecler'], 'notes' => $notes]);
  }

  if ($adim === 'saglik') {
    $kartlar = [];
    try {
      require_once $root . '/app/Libraries/SistemDoktoru.php';
      $dr = new \App\Libraries\SistemDoktoru();
      $harita = ['panel_db' => 'Site veritabanı', 'oyun_db' => 'Oyun veritabanı', 'api' => 'VDS tüneli ve Kontrol API', 'sunucu' => 'Sunucu ve PHP ortamı'];
      foreach ($harita as $b => $ad) {
        $r = $dr->tara($b);
        try { $dr->onbellegeYaz($r); } catch (\Throwable $x) { }
        $sts = array_column($r['items'], 'durum');
        $not = [];
        foreach ($r['items'] as $it) { if (in_array($it['durum'], ['bad', 'warn'], true) && count($not) < 2) { $not[] = $it['mesaj']; } }
        $st = worst($sts);
        $kartlar[] = ['ad' => $ad, 'durum' => $st, 'msg' => $st === 'ok' ? 'Tüm kontroller yeşil' : implode(' ', $not)];
      }
    } catch (\Throwable $x) {
      $kartlar[] = ['ad' => 'AI Sistem Doktoru', 'durum' => 'bad', 'msg' => 'Tarama çalıştırılamadı: ' . substr($x->getMessage(), 0, 100)];
    }
    $op = WizardTools::otopackHealth();
    $kartlar[] = ['ad' => 'Otopack', 'durum' => $op['status'], 'msg' => $op['msg']];
    $okc(['log' => 'Sağlık testi tamamlandı', 'saglik' => $kartlar, 'genel' => worst(array_column($kartlar, 'durum'))]);
  }

  if ($adim === 'bitir') {
    $url = $c['SiteUrl'] . '/';
    // %100: hosting kotasini bosalt (arsiv/parca artiklari, durum dosyasi), writable/.htaccess kalkani, kilit
    @unlink(WizardTools::paketYolu()); @unlink(WizardTools::parcaYolu());
    $temiz = WizardTools::kurulumTemizle();
    foreach ($temiz as $t) { WizardTools::gunluk($t); }
    // Baslangic Karti: Hazir Oyun Baglanti Paketi + tum bilgiler (yalniz bu tarayici oturumuna)
    $kan = array_values(array_filter(array_map('intval', (array) ($S['kanallar'] ?? $c['p2pChannel'] ?? []))));
    $auth = (int) ($S['authPort'] ?? $S['kesif']['auth_port'] ?? 11002) ?: 11002;
    $zip = WizardTools::baglantiPaketi($c, $kan, $auth);
    $txt = WizardTools::bilgilerTxt($c, (array) ($S['kesif'] ?? []), $adminU);
    WizardTools::gunluk('==== Kurulum tamamlandı, panel kilitlendi (writable/install.lock) ====');
    MigrationTools::lock();
    setcookie('m2kur_anahtar', '', time() - 3600, '/');
    $termKapali = !empty($S['termKapali']); $termPort = (int) ($S['termPort'] ?? 19502);
    $yedekId = (string) ($S['vds_yedek'] ?? '');
    $ozet = [
      'Sunucu IP' => $c['Metin2Host'], 'Kanal portları' => implode(', ', $kan), 'Auth portu' => (string) $auth,
      'Oyun dizini' => (string) ($c['GameDir'] ?? ''), 'Kontrol API' => ($c['ApiMod'] ?? '') === 'ssh' ? 'SSH yedek tüneli' : 'Port ' . $c['SERVER_CONTROL_PORT'],
      'Karakter kalkanı' => (string) ($c['GameCharset'] ?? 'latin5'), 'Nesne Market bakiyesi' => (string) ($c['BakiyeSutunu'] ?? 'cash'),
    ];
    $keep = $_SESSION['gunluk_ok'] ?? false;
    $_SESSION = ['csrf' => $_SESSION['csrf'], 'gunluk_ok' => $keep, 'baslangic' => ['zip' => (string) $zip, 'txt' => $txt],
                 'geri' => $yedekId !== '' ? ['id' => $yedekId, 'ip' => $vdsIp, 'port' => $sshPort, 'pass' => $sshPass, 't' => time()] : null];
    $son = !empty($termKapali) ? ['VDS sağlayıcınızın müşteri panelindeki güvenlik duvarından ' . $termPort . '/tcp portuna izin verin (FreeBSD Terminal şu an VDS’te ' . $termPort . ' portunda çalışıyor).'] : [];
    $okc(['log' => 'Kurulum kilitlendi (writable/install.lock) · ' . implode(' · ', $temiz), 'url' => $url, 'notes' => $son,
          'baslangic' => ['ozet' => $ozet, 'zip' => (bool) $zip, 'geri' => $yedekId !== '']]);
  }
  jout(['ok' => false, 'msg' => 'Bilinmeyen adım.'], 400);
}

// ---------------------------------------------------------------- Sayfa
$v = $cfgNow;
$csrf = $_SESSION['csrf'];
$req = WizardTools::requirements();
$bul = WizardTools::paketBul();
$parca = parcaBoyutu();
function f($name, $label, $val, $type, $cls, $hint, $ph = '', $tip = '') {
  return '<div class="' . $cls . '"><label class="l" for="f_' . h($name) . '">' . h($label) . ($tip ? ' <span class="tip" tabindex="0" data-t="' . h($tip) . '">?</span>' : '') . '</label><input id="f_' . h($name) . '" type="' . $type . '" name="' . h($name) . '" value="' . h($val) . '" placeholder="' . h($ph) . '" autocomplete="off">' . ($hint ? '<span class="hint">' . $hint . '</span>' : '') . '</div>';
}
ob_start(); ?>
<div class="top"><div><h1>Sunucu Kurulumu</h1>
<p class="sub">Kurulum türünü seçin, üç kısa bölümü doldurun ve <b>Kurulumu Başlat</b>’a basın. Gerisini sihirbaz kendisi yapar: dosya yükleme, VDS kurulumu, veritabanı, ayarlar ve panel.</p></div>
<button type="button" class="tema" id="tema" title="Koyu / açık görünüm">◐</button></div>

<div id="devam"></div>

<div class="steps" id="stepsbar">
  <div class="stp on" data-s="1"><b>1</b>Site Veritabanı</div><div class="stl"></div>
  <div class="stp" data-s="2"><b>2</b>Oyun Sunucusu</div><div class="stl"></div>
  <div class="stp" data-s="3"><b>3</b>Yönetici</div>
</div>

<div class="card"><details id="reqd"><summary>📋 Gerekli Sistem Gereksinimleri
  <span class="pill" id="reqsum" style="margin-left:6px;font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px;background:<?= $req['blocked'] ? 'var(--bad)' : 'var(--ok)' ?>;color:#fff"><?= $req['blocked'] ? 'Eksik var' : 'Hazır' ?></span></summary>
  <p class="lead" style="margin-top:12px">Sayfa açılırken web hosting’iniz otomatik denetlendi. <b>Eksik</b> yazan madde varsa hosting firmanızdan düzelttirip sayfayı yenileyin.</p>
  <div class="badges">
  <?php foreach ($req['checks'] as $ck): ?><div class="bd <?= h($ck['status']) ?>"><span><?= h($ck['label']) ?> <small><?= h($ck['msg']) ?></small></span><span class="pill"><?= $ck['status'] === 'ok' ? '✔ Hazır' : ($ck['status'] === 'warn' ? '! Uyarı' : '✖ Eksik') ?></span></div><?php endforeach; ?>
  </div>
  <div class="hint" style="margin-top:10px">İstenen: PHP 7.4+ · MySQL 5.7+/MariaDB 10.3+ · <b>mysqli, curl, zip</b> eklentileri · <code>writable/</code> klasörüne yazma izni. Oyun sunucusu için: FreeBSD VDS (önerilen 14.x), en az 4 GB RAM, SSH root erişimi. Panel kontrol portu kapalıysa sihirbaz başka port ya da güvenli SSH tüneli kullanır.</div>
  <?php if ($req['blocked']): ?><div class="msg bad" style="margin:12px 0 0">Kırmızı (<b>Eksik</b>) maddeler düzeltilmeden kurulum başlatılamaz.</div><?php endif; ?>
</details></div>

<form id="kf" onsubmit="return false">
<input type="hidden" name="csrf" value="<?= h($csrf) ?>">
<input type="hidden" name="Mod" id="Mod" value="<?= $bul ? 'paket' : 'paket' ?>">

<div class="card"><h2><i>★</i> Kurulum Türü</h2>
  <p class="lead">Durumunuza uyan kartı seçin. Emin değilseniz <b>Hazır Paket</b> ile sıfırdan kurun.</p>
  <div class="mods">
    <button type="button" class="md on" data-m="paket"><span class="mi">📦</span><b>Hazır Paket ile Kur</b><span>Tek dosya (<?= h(WizardTools::PAKET_ADI) ?>): oyun, temiz veritabanı ve her şey içinde.</span></button>
    <button type="button" class="md" data-m="arsiv"><span class="mi">🗂️</span><b>Kendi Dosyalarımla Kur</b><span>Kendi game ve veritabanı arşivleriniz; isterseniz kaynak kod (Source) da.</span></button>
    <button type="button" class="md" data-m="bagla"><span class="mi">🔗</span><b>Kurulu Oyuna Bağla</b><span>Oyununuz VDS’te zaten çalışıyor: panel otomatik tanıyıp bağlanır.</span></button>
  </div>
</div>

<div class="card" data-sec="1"><h2><i>1</i> Site Veritabanı</h2>
  <p class="lead">Hosting panelinizde (cPanel → MySQL Veritabanları) oluşturduğunuz <b>boş</b> veritabanının bilgileri.</p>
  <div class="grid">
  <?= f('SqlTable', 'Veritabanı adı', $v['SqlTable'] === 'metin2_panel' ? '' : $v['SqlTable'], 'text', '', 'cPanel’de görünen tam ad. Örnek: <b>hesap_panel</b>', '', 'Hosting panelinde oluşturduğunuz veritabanının tam adı (çoğu zaman hesapadi_ön ekiyle başlar).') ?>
  <?= f('SqlUser', 'Kullanıcı adı', $v['SqlUser'] === 'root' ? '' : $v['SqlUser'], 'text', '', 'Veritabanına eklediğiniz kullanıcı. Örnek: <b>hesap_kullanici</b>', '', 'Bu kullanıcıya veritabanında “Tüm yetkiler” verilmiş olmalı.') ?>
  <?= f('SqlPassword', 'Şifre (isteğe bağlı)', '', 'password', 'full', 'Bu kullanıcı için belirlediğiniz şifre. Yerel XAMPP gibi root şifresiz ortamlarda <b>boş bırakabilirsiniz</b>. Başta/sonda kalan boşluklar otomatik temizlenir.') ?>
  </div>
  <details style="margin-top:12px"><summary class="sum2" style="font-size:13px">Gelişmiş</summary>
    <div class="grid" style="margin-top:10px"><?= f('SqlHost', 'Veritabanı sunucusu', $v['SqlHost'] ?: 'localhost', 'text', '', 'Çoğu hostingde <b>localhost</b>. Çalışmazsa otomatik 127.0.0.1 denenir.') ?></div></details>
  <div class="row"><button type="button" class="btn sec" id="tdb">🔌 Bağlantıyı Test Et</button></div>
  <div class="res" id="dbres"></div>
</div>

<div class="card" data-sec="2"><h2><i>2</i> Oyun Sunucusu (FreeBSD VDS)</h2>
  <p class="lead">VDS sağlayıcınızın verdiği bilgiler. Panel bu bilgilerle VDS’e kendisi bağlanır.</p>
  <div class="grid">
  <?= f('VdsIp', 'VDS IP adresi', $v['Metin2Host'] === '127.0.0.1' ? '' : $v['Metin2Host'], 'text', '', 'Sunucunun IP adresi. Örnek: <b>185.20.30.40</b>', '', 'Oyun sunucusunun (VDS) dışarıdan görünen IP adresi. Yerel sanal makinede ağ IP’si (örn. 203.0.113.146).') ?>
  <?= f('VdsSshPass', 'SSH root şifresi', '', 'password', '', 'VDS’e root olarak girerken kullandığınız şifre. Kurulumdan sonra saklanmaz.', '', 'VDS sağlayıcınızın e-postayla gönderdiği root şifresi.') ?>
  </div>

  <div class="mp" data-mp="paket">
    <label class="l" style="margin-top:16px">Kurulum paketi <span class="tip" tabindex="0" data-t="vds_hepsi.tar.gz içinde oyun dosyaları, temiz veritabanı, 32 bit kütüphaneler ve Kontrol API vardır.">?</span></label>
    <div class="hz<?= $bul ? ' show' : '' ?>" id="hazir"><span style="font-size:20px">✅</span><div><b>Hazır Paket Bulundu</b><br><span style="color:var(--mut);font-size:12.5px"><?= $bul ? h(WizardTools::PAKET_ADI) . ' · ' . h(fmtMb($bul['size'])) . ' · ' . h($bul['kaynak']) : '' ?> — tekrar yüklemeye gerek yok.</span></div></div>
    <div class="drop" data-tur="paket"><b>📦 <?= h(WizardTools::PAKET_ADI) ?> dosyasını seçin</b><span>Yaklaşık 400 MB; 5 MB’lık parçalarla yüklenir, kesilirse kaldığı yerden devam eder.</span></div>
  </div>

  <div class="mp" data-mp="arsiv" style="display:none">
    <p class="hint" style="margin:16px 0 10px">Arşivin içinde oyunun nerede olduğu önemli değil: <b>usr/game</b>, <b>home/game</b> ya da başka bir klasör otomatik bulunur. Veritabanı ham MySQL klasörü (<code>/var/db/mysql</code>) ya da <b>.sql / .sql.gz</b> dökümü olabilir.</p>
    <div class="dz3">
      <div class="drop" data-tur="game"><b>🎮 game.tar.gz <em class="zr">zorunlu</em></b><span>Oyun dosyaları (.tar.gz, .tgz, .tar, .zip)</span></div>
      <div class="drop" data-tur="mysql"><b>🗄️ mysql.tar.gz / .sql</b><span>Veritabanı (.tar.gz, .sql, .sql.gz). Boşsa arşivdeki kullanılır.</span></div>
      <div class="drop" data-tur="source"><b>🛠️ source.tar.gz <em class="ist">isteğe bağlı</em></b><span>Kaynak kod: /usr/src altına yerleşir, derleme paketleri kurulur.</span></div>
    </div>
    <label class="ck"><input type="checkbox" name="Derle" value="1" id="Derle"> Source Kur &amp; Derle <small>(kaynak kod yüklenirse gcc/boost/llvm indirilir ve ilk derleme testi yapılır; 10–25 dakika sürebilir. İşaretlenmezse yalnız temel paketler kurulur)</small></label>
  </div>

  <div class="mp" data-mp="bagla" style="display:none">
    <p class="hint" style="margin:16px 0 10px">Oyun dosyalarınız <b>silinmez</b>. Bağlanmadan önce VDS’te tam yedek alınır; sonradan tek tıkla eski haline dönebilirsiniz.</p>
    <div class="row" style="margin-top:0"><button type="button" class="btn sec" id="tani">🔍 Oyunumu Otomatik Tanı (~5 sn)</button></div>
    <div id="tanires"></div>
  </div>

  <details style="margin-top:12px"><summary class="sum2" style="font-size:13px">Gelişmiş</summary>
    <div class="grid" style="margin-top:10px"><?= f('VdsSshPort', 'SSH portu', '22', 'number', '', 'Varsayılan 22.') ?></div></details>
</div>
<input type="file" id="pfile" style="display:none">

<div class="card" data-sec="3"><h2><i>3</i> Panel Yönetici Hesabı</h2>
  <p class="lead">Panele giriş yapacağınız hesabı burada belirleyin.</p>
  <div class="grid">
  <?= f('AdminUser', 'Kullanıcı adı', '', 'text', '', 'Harf ve rakam. Örnek: <b>yonetici</b>') ?>
  <?= f('AdminPass', 'Şifre', '', 'password', '', 'En az 8 karakter. Örnek: <b>Guclu#Sifre2026</b>') ?>
  </div>
</div>

<div id="ontest"></div>
<div id="onk"></div>
<div class="row" style="margin:0 0 12px"><button type="button" class="btn sec" id="dry" style="flex:1">🧪 Akıllı Ön Test (Dry-Run) — hiçbir şey kurmadan dene</button></div>
<button id="bk" class="btn" type="button" <?= $req['blocked'] ? 'disabled title="Önce kırmızı maddeleri düzeltin"' : '' ?>>Kurulumu Başlat</button>
<div class="pb" id="pb"><div class="pbh"><span id="pstep">Hazırlanıyor…</span><span id="ppct">%0</span></div><div class="bar"><div id="prog"></div></div><div class="cur" id="pcur"></div><div class="eta" id="peta"></div><pre class="konsol" id="pkons"></pre></div>
<div class="res" id="res"></div>
<div id="geri"></div>
<div id="ports"></div>
<div id="surec"></div>
<div id="health"></div>
<div id="done"></div>
<div class="glk" id="glk"><a class="btn sec" id="glka" href="install.php?indir=gunluk" style="display:inline-block;text-decoration:none">⬇ Kurulum Günlüğünü İndir</a></div>
</form>
<div class="foot">Şifreler düz metin olarak saklanmaz: yarım kalan kurulum için yalnızca bu tarayıcıdaki anahtarla açılabilen şifreli bir durum dosyası tutulur ve kurulum bitince silinir.</div>

<script>
const $ = s => document.querySelector(s), $$ = s => document.querySelectorAll(s), esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const CSRF = <?= json_encode($csrf) ?>, CHUNK = <?= (int) $parca ?>, HAZIR = <?= $bul ? 'true' : 'false' ?>;
const sleep = ms => new Promise(r => setTimeout(r, ms));
const dosyalar = {paket: null, game: null, mysql: null, source: null};
const TUR_AD = {paket: 'Paket', game: 'Game arşivi', mysql: 'Veritabanı arşivi', source: 'Source arşivi'};
let mod = 'paket', yedekVar = false;

// Tema
$('#tema').onclick = () => { const k = document.documentElement.getAttribute('data-tema') === 'dark' ? 'light' : 'dark'; document.documentElement.setAttribute('data-tema', k); localStorage.setItem('m2tema', k); };

// Kurulum turu kartlari
function modSec(m) {
  mod = m; $('#Mod').value = m;
  $$('.md').forEach(e => e.classList.toggle('on', e.dataset.m === m));
  $$('.mp').forEach(e => e.style.display = e.dataset.mp === m ? '' : 'none');
}
$$('.md').forEach(e => e.onclick = () => { if (!calisiyor) modSec(e.dataset.m); });

// 1-2-3 adim gostergesi
function secDolu(n) {
  const g = nm => (document.querySelector('[name="' + nm + '"]').value || '').trim();
  if (n === 1) return g('SqlTable') && g('SqlUser');   // şifre isteğe bağlı (XAMPP root şifresiz olabilir)
  if (n === 2) return g('VdsIp') && g('VdsSshPass');
  return g('AdminUser') && g('AdminPass').length >= 8;
}
function stepsGuncelle() {
  let aktif = 0;
  $$('.stp').forEach(e => { const n = +e.dataset.s, d = secDolu(n); e.classList.toggle('done', !!d); e.classList.remove('on'); if (!d && !aktif) { aktif = n; e.classList.add('on'); } });
}
$$('#kf input').forEach(i => i.addEventListener('input', stepsGuncelle)); stepsGuncelle();

// Dosya secimi (her drop alani kendi turu icin)
let secTur = 'paket';
const KABUL = {paket: '.gz,.tgz', game: '.gz,.tgz,.tar,.zip', mysql: '.gz,.tgz,.tar,.zip,.sql', source: '.gz,.tgz,.tar,.zip,.bz2,.xz'};
function dropYaz(t) {
  const d = document.querySelector('.drop[data-tur="' + t + '"]'), f = dosyalar[t]; if (!d) return;
  d.classList.toggle('sec', !!f);
  d.querySelector('span').textContent = f ? f.name + ' · ' + (f.size / 1048576).toFixed(0) + ' MB · ' + Math.ceil(f.size / CHUNK) + ' parça (seçimi kaldırmak için yeniden tıklayın)' : d.dataset.ilk;
  if (t === 'paket') $('#hazir').classList.toggle('show', !f && HAZIR);
}
$$('.drop').forEach(d => {
  d.dataset.ilk = d.querySelector('span').textContent;
  d.onclick = () => { const t = d.dataset.tur; if (dosyalar[t]) { dosyalar[t] = null; dropYaz(t); return; } secTur = t; $('#pfile').accept = KABUL[t]; $('#pfile').value = ''; $('#pfile').click(); };
});
$('#pfile').onchange = e => { dosyalar[secTur] = e.target.files[0] || null; dropYaz(secTur); };

const row = (c, m) => '<div class="t ' + c + '"><span>' + m + '</span></div>';
const rozet = r => '<div class="bd ' + esc(r.durum) + '"><span><b>' + esc(r.ad) + '</b><small>' + esc(r.msg) + '</small></span><span class="pill">' + (r.durum === 'ok' ? '✔ Tamam' : r.durum === 'warn' ? '! Bilgi' : '✖ Hata') + '</span></div>';
const fd0 = extra => {
  const fd = new FormData($('#kf')); fd.set('Mod', mod); fd.set('Derle', $('#Derle').checked ? '1' : '0');
  for (const t in dosyalar) { const k = t.charAt(0).toUpperCase() + t.slice(1); fd.set(k + 'Ad', dosyalar[t] ? dosyalar[t].name : ''); fd.set(k + 'Boyut', dosyalar[t] ? dosyalar[t].size : 0); }
  if (ADIMLAR.length) fd.set('Adimlar', JSON.stringify(ADIMLAR.map(a => a.id)));
  for (const k in (extra || {})) fd.set(k, extra[k]); return fd;
};
async function call(islem, extra) {
  try { const r = await fetch('install.php?islem=' + islem, {method:'POST', body: fd0(extra)}); const t = await r.text(); try { return JSON.parse(t); } catch (e) { return {ok:false, msg:'Sunucudan beklenmeyen yanıt (HTTP ' + r.status + '). Hosting hata günlüğüne bakın ya da sayfayı yenileyin.'}; } }
  catch (e) { return {ok:false, msg:'Sunucuya ulaşılamadı, internet bağlantınızı kontrol edip tekrar deneyin.'}; }
}
$('#tdb').onclick = async e => {
  const b = e.target; b.disabled = true; $('#dbres').innerHTML = '';
  const j = await call('onkontrol'); const r = (j.rows || []).filter(x => x.ad === 'Site veritabanı' || x.ad === 'Form bilgileri');
  const db = r.find(x => x.ad === 'Site veritabanı');
  $('#dbres').innerHTML = db ? row(db.durum, (db.durum === 'ok' ? '✓ ' : '✖ ') + esc(db.msg)) : row('bad', '✖ ' + esc((r[0] || {}).msg || j.msg || 'Önce tüm kutuları doldurun.'));
  b.disabled = false;
};
$('#tani').onclick = async e => {
  const b = e.target, old = b.textContent; b.disabled = true; b.textContent = 'Taranıyor…'; $('#tanires').innerHTML = '';
  const j = await call('tani');
  $('#tanires').innerHTML = j.ok ? '<div class="badges" style="margin-top:10px">' + row('ok', '✓ Oyununuz ' + esc(j.sure) + ' saniyede tanındı') + j.satirlar.map(s => '<div class="bd"><span><b>' + esc(s[0]) + '</b></span><span>' + esc(s[1]) + '</span></div>').join('') + '</div>' : row('bad', '✖ ' + esc(j.msg));
  b.disabled = false; b.textContent = old;
};
$('#dry').onclick = async e => {
  const b = e.target, old = b.textContent; b.disabled = true; b.textContent = 'Ön test yapılıyor (yaklaşık 20 sn)…'; $('#ontest').innerHTML = '';
  const j = await call('ontest');
  if (j.site_host) { const sh = $('#f_SqlHost'); if (sh) sh.value = j.site_host; }
  $('#ontest').innerHTML = '<div class="card"><h2>🧪 Akıllı Ön Test</h2><p class="lead">Hiçbir şey kurulmadı; yalnızca hazır olup olmadığınız denendi.</p><div class="badges">' + (j.rows || [{ad:'Ön test', durum:'bad', msg:j.msg || 'çalıştırılamadı'}]).map(rozet).join('') + '</div>' +
    (j.ok ? '<div class="msg ok" style="margin:12px 0 0">Her şey hazır görünüyor: <b>Kurulumu Başlat</b>’a basabilirsiniz.</div>' : '<div class="msg warn" style="margin:12px 0 0">Kırmızı satırları düzeltip ön testi yeniden çalıştırın.</div>') + '</div>';
  b.disabled = false; b.textContent = old;
};

// Ilerleme
let agirlik = {}, toplamAg = 0, tamam = 0;
function pct(ek) { const p = Math.min(100, Math.round((tamam + (ek || 0)) / toplamAg * 100)); $('#prog').style.width = p + '%'; $('#ppct').textContent = '%' + p; }

async function dosyaYukle(tur, A) {
  const f = dosyalar[tur];
  const R = await call('yukle_durum', {tur});
  if (!f) {
    // Tarayici kapanip acildiysa: dosya hostingte tamamsa yeniden secmeye gerek yok
    if (R.hazir && !R.part) return {ok:true, log: TUR_AD[tur] + ' hostingte hazır (' + esc(R.hazir.ad) + ')'};
    return {ok:false, msg: TUR_AD[tur] + ' yüklemesi yarıda kalmış: aynı dosyayı yeniden seçip “Tekrar dene”ye basın; kaldığı yerden devam eder.'};
  }
  let off = Math.min(R.part || 0, f.size);
  while (off < f.size) {
    const end = Math.min(off + CHUNK, f.size); let ok = false, hata = '';
    for (let t = 0; t < 5 && !ok; t++) {
      const fd = new FormData(); fd.set('csrf', CSRF); fd.set('tur', tur); fd.set('offset', off); fd.set('parca', f.slice(off, end), 'parca.bin');
      let j; try { j = await (await fetch('install.php?islem=yukle_parca', {method:'POST', body: fd})).json(); } catch (e) { j = {ok:false, msg:'Ağ kesildi'}; }
      if (j.ok) { ok = true; off = end; }
      else if (j.beklenen !== undefined) { off = j.beklenen; ok = true; }
      else { hata = j.msg || 'bilinmeyen hata'; await sleep(1500 * (t + 1)); }
    }
    if (!ok) return {ok:false, msg: TUR_AD[tur] + ' parçası yüklenemedi: ' + hata + ' — “Tekrar dene”ye basarsanız kaldığı yerden devam eder.'};
    $('#pcur').textContent = TUR_AD[tur] + ' hostinge yükleniyor: ' + (off / 1048576).toFixed(0) + ' / ' + (f.size / 1048576).toFixed(0) + ' MB';
    pct(off / f.size * A.w);
  }
  const j = await call('yukle_bitir', {tur, toplam: f.size, ad: f.name});
  if (j.ok) j.log = TUR_AD[tur] + ' hostinge yüklendi (' + (f.size / 1048576).toFixed(0) + ' MB)';
  return j;
}

function adimlar() {
  const A = [];
  A.push({id:'yedek', ad:'Bilgiler doğrulanıyor, mevcut ayarlar yedekleniyor', w:2});
  A.push({id:'panel_db', ad:'Site veritabanı tabloları kuruluyor', w:4});
  A.push({id:'admin', ad:'Yönetici hesabı hazırlanıyor', w:2});
  if (mod === 'paket') {
    if (dosyalar.paket) A.push({id:'yukle_paket', tur:'paket', ad:'Paket 5 MB’lık parçalarla hostinge yükleniyor', w:22, ozel:true});
    A.push({id:'vds_gonder', ad:'Paket VDS’e aktarılıyor', w:22, dongu:true, rf:'vds_gonder'});
    A.push({id:'vds_baslat', ad:'VDS kurulumu arka planda başlatılıyor', w:1, rf:'vds_gonder'});
    A.push({id:'vds_bekle', ad:'VDS’te kurulum sürüyor (pkg, MariaDB, oyun dosyaları, veritabanı)', w:36, dongu:true, vds:true, rf:'vds_baslat'});
    A.push({id:'vds_sonuc', ad:'VDS kurulum sonucu okunuyor', w:1, rf:'vds_baslat'});
    A.push({id:'vds_kesif', ad:'Kurulan oyun otomatik tanınıyor', w:2});
  } else if (mod === 'arsiv') {
    ['game', 'mysql', 'source'].forEach(t => { if (dosyalar[t]) A.push({id:'yukle_' + t, tur:t, ad: TUR_AD[t] + ' parçalarla hostinge yükleniyor', w: t === 'source' ? 8 : 12, ozel:true}); });
    A.push({id:'vds_arsiv_gonder', ad:'Arşivler VDS’e aktarılıyor', w:20, dongu:true, rf:'vds_arsiv_gonder'});
    A.push({id:'vds_arsiv_baslat', ad:'Evrensel kurulum VDS’te başlatılıyor', w:1, rf:'vds_arsiv_gonder'});
    A.push({id:'vds_bekle', ad:'VDS’te kurulum sürüyor (arşiv yapısı, MySQL, kütüphaneler' + ($('#Derle').checked ? ', derleme testi' : '') + ')', w:36, dongu:true, vds:true, rf:'vds_arsiv_baslat'});
    A.push({id:'vds_sonuc', ad:'VDS kurulum sonucu okunuyor', w:1, rf:'vds_arsiv_baslat'});
    A.push({id:'vds_kesif', ad:'Kurulan oyun otomatik tanınıyor', w:2});
  } else {
    A.push({id:'vds_kesif', ad:'Bağlanmadan önce tam yedek alınıyor ve oyun otomatik tanınıyor', w:10});
    A.push({id:'vds_ip', ad:'Oyun CONFIG dosyalarındaki eski IP’ler yeni VDS IP’siyle değiştiriliyor', w:4});
    A.push({id:'vds_kur', ad:'VDS’e Kontrol API kuruluyor', w:12});
    A.push({id:'vds_sifre', ad:'Oyun MySQL şifresi tüm dosyalarda ve yetkilerde eşitleniyor', w:3});
  }
  A.push({id:'port_test', ad:'Panel kontrol portu seçiliyor (gerekirse yedek port / SSH tüneli) ve 3306 testi', w:4});
  A.push({id:'vds_oku', ad:'VDS’ten kanal, port ve saat dilimi okunuyor', w:3});
  A.push({id:'oyun', ad:'Oyun veritabanı hazırlanıyor (şema uyumu, HWID)', w:2});
  A.push({id:'pazar', ad:'Oyuncu Pazarı kuruluyor (site veritabanı, tablolar, oyun görevi)', w:3});
  A.push({id:'hosting', ad:'Klasör izinleri ve Otopack hazırlanıyor', w:1});
  A.push({id:'config', ad:'Ayarlar kaydediliyor', w:1});
  A.push({id:'oyun_baslat', ad:'Oyun süreçleri başlatılıyor (db, auth, game99, channel1)', w:3});
  A.push({id:'saglik', ad:'Sağlık testi çalışıyor', w:2});
  A.push({id:'bitir', ad:'Temizlik yapılıyor ve kurulum kilitleniyor', w:1});
  return A;
}

let ADIMLAR = [], idx = 0, html = '', calisiyor = false, surecler = null;
function adimYaz(j) {
  html += row('ok', '✓ ' + esc(j.log)); (j.notes || []).forEach(n => html += row('warn', 'ℹ ' + esc(n)));
  $('#res').innerHTML = html;
  if (j.yedek) { yedekVar = true; }
  if (j.portlar) portKart(j.portlar, false);
  if (j.surecler) { surecler = j.surecler; surecKart(j.surecler); }
  if (j.saglik) {
    $('#health').innerHTML = '<div class="card" style="margin-top:14px"><h2>🩺 Kurulum sonrası sağlık testi</h2><div class="health">' + j.saglik.map(k =>
      '<div class="hl ' + esc(k.durum) + '"><b>' + (k.durum === 'ok' ? '🟢' : k.durum === 'warn' ? '🟡' : '🔴') + ' ' + esc(k.ad) + '</b><span>' + esc(k.msg) + '</span></div>').join('') + '</div>' +
      (j.genel === 'ok' ? '<div class="msg ok" style="margin:12px 0 0">Tüm bağlantılar yeşil onay aldı.</div>' : '<div class="msg warn" style="margin:12px 0 0">Bazı kalemler tam yeşil değil. Panele girdikten sonra <b>AI Sistem Doktoru</b> sayfasından ayrıntılı çözüm önerilerini görebilirsiniz.</div>') + '</div>';
  }
}
function surecKart(s) {
  $('#surec').innerHTML = '<div class="card" style="margin-top:14px"><h2>🎮 Oyun süreçleri</h2><p class="lead">Port kontrolüyle canlı doğrulandı.</p><div class="badges">' + s.map(x =>
    '<div class="bd ' + (x.aktif ? 'ok' : 'bad') + '"><span><b>' + esc(x.ad) + '</b><small>port ' + (x.port || '?') + (x.yeni ? ' · şimdi başlatıldı' : '') + '</small></span><span class="pill">' + (x.aktif ? '✔ Aktif' : '✖ Kapalı') + '</span></div>').join('') + '</div></div>';
}
function portKart(p, kritik) {
  $('#ports').innerHTML = '<div class="card" style="margin-top:14px;border-color:' + (kritik ? 'var(--badLn)' : 'var(--warnLn)') + '"><h2>🔌 ' + (kritik ? 'Açılması gereken portlar' : 'Güvenlik duvarı bilgisi') + '</h2>' +
    '<p class="lead">VDS sağlayıcınızın panelinden (Güvenlik Duvarı / Firewall) aşağıdaki portlara <b>TCP gelen bağlantı</b> izni verin. Hosting’in IP adresine ya da herkese açabilirsiniz.</p>' +
    '<div class="ports">' + p.map(x => '<div class="prt ' + (x.acik ? 'a' : 'k') + '"><span><b>' + x.port + '/tcp</b> — ' + esc(x.ad) + '</span><span>' + (x.acik ? '✔ Açık' : '✖ Kapalı / erişilemiyor') + '</span></div>').join('') + '</div></div>';
}
function geriKart(son) {
  if (!yedekVar) { $('#geri').innerHTML = ''; return; }
  $('#geri').innerHTML = '<div class="card" style="margin-top:14px;border-color:var(--warnLn)"><h2>↩️ Tek Tıkla Eski Haline Dön (Rollback)</h2><p class="lead">Bağlanmadan önce VDS’te alınan tam yedeğe döner: oyun ayar dosyaları geri yüklenir, gerekirse oyun süreçleri yeniden başlatılır.</p>' +
    '<label class="ck"><input type="checkbox" id="geridb"> Veritabanını da yedekteki haline döndür <small>(yedekten sonraki oyuncu kayıtları silinir)</small></label>' +
    '<div class="row"><button type="button" class="btn sec" id="geribtn">Tek Tıkla Eski Haline Dön</button></div><div class="res" id="gerires"></div></div>';
  $('#geribtn').onclick = async () => {
    if (!confirm('VDS bağlantı öncesi haline döndürülsün mü?' + ($('#geridb').checked ? ' Veritabanı da geri yüklenecek.' : ''))) return;
    const b = $('#geribtn'); b.disabled = true; b.textContent = 'Geri dönülüyor…';
    const j = await call(son ? 'geri_al_son' : 'geri_al', {db: $('#geridb').checked ? '1' : ''});
    $('#gerires').innerHTML = row(j.ok ? 'ok' : 'bad', (j.ok ? '✓ ' : '✖ ') + esc(j.msg)); b.disabled = false; b.textContent = 'Tek Tıkla Eski Haline Dön';
  };
}
function baslangicKarti(j) {
  const bk = j.baslangic || {}, oz = bk.ozet || {};
  const gerek = ['db', 'auth', 'game99', 'ch1'], s = surecler || [];
  const hepsi = s.length && gerek.every(g => s.some(x => (x.ad || '').toLowerCase() === g && x.aktif));
  $('#done').innerHTML = '<div class="card bkart" style="margin-top:14px"><h2>🎉 Kurulum Tamamlandı — Başlangıç Kartı</h2>' +
    '<p class="lead">' + (hepsi ? 'Veritabanı, Auth, Game99 ve Kanal 1 çalışıyor. Oyununuz oyunculara hazır.' : 'Panel hazır. Bazı oyun süreçleri henüz açık görünmüyor; panelden <b>Sunucuyu Başlat</b> ile açabilirsiniz.') + '</p>' +
    '<div class="badges">' + Object.keys(oz).map(k => '<div class="bd"><span><b>' + esc(k) + '</b></span><span>' + esc(oz[k]) + '</span></div>').join('') + '</div>' +
    '<div class="row">' + (bk.zip ? '<a class="btn sec" href="install.php?indir=paket">⬇ Hazır Oyun Bağlantı Paketi İndir (.zip)</a>' : '') +
    '<a class="btn sec" href="install.php?indir=bilgi">⬇ Tüm Bilgileri .txt Olarak İndir</a></div>' +
    '<div class="row"><a class="btn" style="text-align:center;text-decoration:none" href="' + esc(j.url) + '">Yönetici Paneline Git →</a></div>' +
    '<p class="hint">Bağlantı paketinde istemciniz için <b>serverinfo.py</b>, <b>Otopack.exe</b> ve <b>metin2torrent.config.xml</b> vardır. Bilgi dosyası şifre içerir: güvenli bir yerde saklayın.</p></div>';
  yedekVar = !!bk.geri; geriKart(true); $('#done').after($('#geri'));
}

// Canlı alt işlem günlüğü (mini konsol) + indirme hızı / tahmini kalan süre
function konsolGuncelle(j) {
  const k = $('#pkons'), e = $('#peta'); if (!k || !e) return;
  const sat = j.konsol || [];
  k.style.display = sat.length ? 'block' : 'none'; k.textContent = sat.join('\n'); k.scrollTop = k.scrollHeight;
  const d = j.indirme;
  if (d && d.hiz > 0) {
    const mb = x => (x / 1024).toFixed(1), sn = d.kalan, kalan = sn > 0 ? (sn >= 60 ? Math.floor(sn / 60) + ' dk ' + (sn % 60) + ' sn' : sn + ' sn') : '';
    e.textContent = '⬇ İndiriliyor: ' + mb(d.kb) + (d.toplam ? ' / ' + mb(d.toplam) : '') + ' MB · ' + d.hiz + ' KB/sn' + (kalan ? ' · tahmini kalan: ~' + kalan : '');
    e.style.display = 'block';
  } else { e.textContent = ''; e.style.display = 'none'; }
}

async function calistir() {
  calisiyor = true; const b = $('#bk'); $('#geri').innerHTML = '';
  for (; idx < ADIMLAR.length; idx++) {
    const A = ADIMLAR[idx];
    $('#pstep').textContent = 'Adım ' + (idx + 1) + '/' + ADIMLAR.length + ' · ' + A.ad; $('#pcur').textContent = ''; konsolGuncelle({}); pct(0); b.textContent = A.ad + '…';
    let j;
    if (A.ozel) { j = await dosyaYukle(A.tur, A); }
    else {
      let n = 0;
      do {
        j = await call('adim', {adim: A.id});
        if (j.ok && j.bekle) {
          $('#pcur').textContent = j.log || '';
          konsolGuncelle(j);
          if (A.vds) pct((j.pct || 0) / 100 * A.w); else pct((j.ilerleme || 0) * A.w);
          await sleep(A.vds ? 3500 : 300);
        }
      } while (j.ok && j.bekle && ++n < 3000);
      if (j.ok && j.bekle) j = {ok:false, msg:'İşlem çok uzun sürdü (zaman aşımı).'};
    }
    if (!j.ok) {
      if (j.portlar) portKart(j.portlar, true);
      $('#res').innerHTML = html + row('bad', '✖ ' + esc(j.msg)) + row('warn', 'Sorunu düzeltip “Tekrar dene”ye basın: kurulum kaldığı yerden devam eder. Tarayıcıyı kapatsanız bile bu sayfayı yeniden açınca devam edebilirsiniz.');
      $('#glk').style.display = 'block';
      const gi = ADIMLAR.findIndex(x => x.id === A.rf); if (A.rf && gi >= 0 && gi <= idx) idx = gi;
      tamam = ADIMLAR.slice(0, idx).reduce((s, a) => s + a.w, 0);
      geriKart(false);
      b.disabled = false; b.textContent = 'Tekrar dene'; calisiyor = false; return;
    }
    adimYaz(j); tamam += A.w; pct(0);
    if (A.id === 'bitir') {
      $('#prog').style.width = '100%'; $('#ppct').textContent = '%100'; $('#pstep').textContent = 'Kurulum tamamlandı'; b.style.display = 'none'; $('#dry').style.display = 'none'; $('#glk').style.display = 'block';
      baslangicKarti(j); calisiyor = false; return;
    }
  }
}
function kurulumHazirla() {
  ADIMLAR = adimlar(); toplamAg = ADIMLAR.reduce((s, a) => s + a.w, 0); agirlik = {}; ADIMLAR.forEach(a => agirlik[a.id] = a.w); tamam = 0; idx = 0;
  $('#pb').style.display = 'block'; $('#glk').style.display = 'none';
}

$('#bk').onclick = async () => {
  const b = $('#bk');
  if (calisiyor) return;
  if (ADIMLAR.length && idx > 0) { b.disabled = true; await calistir(); return; }    // Tekrar dene: kaldigi adimdan
  b.disabled = true; $('#onk').innerHTML = ''; $('#ports').innerHTML = ''; $('#surec').innerHTML = ''; $('#done').innerHTML = ''; $('#health').innerHTML = ''; $('#res').innerHTML = ''; html = '';
  b.textContent = 'Ön kontrol yapılıyor…';
  const pk = await call('onkontrol');
  $('#onk').innerHTML = '<div class="card"><h2>🔎 Ön kontrol</h2><div class="badges" style="margin-top:12px">' + (pk.rows || []).map(rozet).join('') + '</div>' +
    (pk.ok ? '' : '<div class="msg bad" style="margin:12px 0 0">Ön kontrolde hata var: kurulum <b>başlatılmadı</b>. Kırmızı satırları düzeltip yeniden deneyin.</div>') + '</div>';
  if (!pk.ok) { b.disabled = false; b.textContent = 'Kurulumu Başlat'; if (!pk.rows) $('#onk').innerHTML = row('bad', '✖ ' + esc(pk.msg || 'Ön kontrol çalıştırılamadı')); return; }
  kurulumHazirla();
  await calistir();
};

// Tarayici kapanip acildiysa: kaldigi yerden devam
(async () => {
  const d = await call('devam');
  if (!d.ok || !d.var) return;
  const f = d.form || {};
  for (const k in f) { const e = document.querySelector('#kf [name="' + k + '"]'); if (e && e.type !== 'hidden' && e.type !== 'checkbox' && f[k]) e.value = f[k]; }
  if (f.Mod) modSec(f.Mod);
  if ($('#Derle')) $('#Derle').checked = f.Derle === '1';
  stepsGuncelle();
  const ne = new Date((d.guncel || 0) * 1000);
  $('#devam').innerHTML = '<div class="card" style="border-color:var(--warnLn)"><h2>⏯️ Yarım kalan kurulum bulundu</h2><p class="lead">Son başarılı adım: <b>' + esc(d.son) + '</b> · ' + ne.toLocaleString('tr-TR') + '. Şifreleriniz yeniden girilmeden, kaldığı yerden devam edebilirsiniz.</p>' +
    '<div class="row"><button type="button" class="btn" id="dvm" style="width:auto">Kaldığı Yerden Devam Et</button><button type="button" class="btn sec" id="dsil">Baştan Başla</button></div></div>';
  $('#dsil').onclick = async () => { await call('devam_sil'); location.reload(); };
  $('#dvm').onclick = async () => {
    $('#devam').innerHTML = ''; yedekVar = !!d.yedek;
    kurulumHazirla();
    const bitmis = new Set(d.tamam || []);
    // tamamlanan adimlari atla; dosya yukleme adimlari hostingte hazirsa kendiliginden gecer
    while (idx < ADIMLAR.length && (bitmis.has(ADIMLAR[idx].id))) { tamam += ADIMLAR[idx].w; html += row('ok', '✓ ' + esc(ADIMLAR[idx].ad) + ' (önceden tamamlandı)'); idx++; }
    $('#res').innerHTML = html; pct(0);
    $('#bk').disabled = true; await calistir();
  };
})();
</script>
<?php page('Sunucu Kurulumu', ob_get_clean());
