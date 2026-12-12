<?php
namespace App\Libraries;

/**
 * Oyun core'larina "admin page" metin komutu gonderir (game/src/input.cpp).
 *
 *  @<sifre>                      -> baglanti admin moduna gecer (CONFIG: adminpage_ip / adminpage_password)
 *  @DC <login>                   -> hesabi oyundan atar (komutu alan core, DIGER core'lara P2P ile iletir)
 *  @BLOCK_CHAT <karakter> <sn>   -> karakteri susturur (0 = ac). Core, oyuncunun yerini kendisi bulur.
 *
 * Sifre yanlissa core yine "UNKNOWN" doner; bu yuzden admin modu zararsiz bir
 * "BLOCK_CHAT " yoklamasiyla (cevap: "BLOCK_CHAT FAIL") dogrulanir.
 */
class OyunKomut
{
  /** Sunucudaki CONFIG dosyalarina gore her kanalin core1 portu = kanal portu + 6 */
  const CORE1_OFFSET = 6;

  const CONNECT_TIMEOUT = 1.5;
  const REPLY_TIMEOUT = 2.0;

  /** socket => okunup henuz tuketilmemis veri */
  private $buffers = [];

  public function Enabled(): bool
  {
    return defined('p2pStatus') && p2pStatus == 1 && function_exists('fsockopen');
  }

  /** Denenecek tum oyun portlari (auth portu bilerek yok) */
  public function CandidatePorts(): array
  {
    $ports = [];
    if (defined('p2pPorts')) {
      foreach (p2pPorts as $p) $ports[] = (int) $p;
    }
    if (defined('p2pChannel')) {
      foreach (p2pChannel as $p) {
        $ports[] = (int) $p;
        $ports[] = (int) $p + self::CORE1_OFFSET;
      }
    }
    return array_values(array_unique(array_filter($ports)));
  }

  /**
   * Verilen hesaplari tum acik core'lara DC gonderir.
   * @return array{ok:bool,ports:int[],failed:int[],msg:string}
   */
  public function Disconnect(array $logins): array
  {
    $clean = [];
    foreach ($logins as $login) {
      $login = strtolower(trim((string) $login));
      if ($this->IsSafeArg($login) && strlen($login) <= 30) $clean[$login] = $login;
    }
    if (!$clean) return ['ok' => false, 'ports' => [], 'failed' => [], 'msg' => 'Oyundan atılacak hesap yok'];
    if (!$this->Enabled()) return ['ok' => false, 'ports' => [], 'failed' => [], 'msg' => 'P2P ayarı kapalı, oyundan atma gönderilmedi'];

    @set_time_limit(60);
    $open = $this->Open();
    $done = [];
    $failed = [];
    foreach ($open as $port => $socket) {
      $ok = $this->Authorize($socket);
      if ($ok) {
        foreach ($clean as $login) {
          if ($this->Exchange($socket, 'DC ' . $login, ["UNKNOWN\n"]) === null) { $ok = false; break; }
        }
      }
      if ($ok) $done[] = $port; else $failed[] = $port;
      $this->Close($socket);
    }

    if (!$done) {
      $msg = $open
        ? 'Açık portlar admin komutunu kabul etmedi (adminpage_ip / şifre kontrol edin)'
        : 'Hiçbir oyun portuna ulaşılamadı';
    } elseif (count($done) === 1) {
      // komutu alan core kendi oyuncusunu atmaz, yalnizca digerlerine iletir
      $msg = 'DC yalnızca 1 core\'a (' . $done[0] . ') iletildi; o core\'daki oyuncu oyunda kalmış olabilir';
    } else {
      $msg = 'DC ' . count($done) . ' core\'a iletildi';
    }
    if ($done && $failed) $msg .= ' (yanıt vermeyen: ' . implode(', ', $failed) . ')';

    return ['ok' => count($done) > 1, 'ports' => $done, 'failed' => $failed, 'msg' => $msg];
  }

  /**
   * Karakterleri susturur / acar. Komut, yanit veren ILK core'a gonderilir.
   * Isimler veritabanindan geldigi gibi (latin5) gonderilmelidir.
   * @return array{ok:bool,port:int,sent:string[],failed:string[],msg:string}
   */
  public function BlockChat(array $names, int $seconds): array
  {
    $names = array_values(array_unique(array_map('strval', $names)));
    $res = ['ok' => false, 'port' => 0, 'sent' => [], 'failed' => $names, 'msg' => ''];
    if (!$names) { $res['msg'] = 'Karakter yok'; return $res; }
    if (!$this->Enabled()) { $res['msg'] = 'P2P ayarı kapalı, sohbet komutu gönderilemez'; return $res; }
    $seconds = max(0, $seconds);

    @set_time_limit(60);
    $open = $this->Open();
    foreach ($open as $port => $socket) {
      if ($res['port'] || !$this->Authorize($socket)) { $this->Close($socket); continue; }
      $res['port'] = $port;
      $sent = [];
      $failed = [];
      foreach ($names as $name) {
        $expect = 'BLOCK_CHAT ' . $name . "\n";
        if ($this->IsSafeArg($name) && $this->Exchange($socket, 'BLOCK_CHAT ' . $name . ' ' . $seconds, [$expect]) !== null) {
          $sent[] = $name;
        } else {
          $failed[] = $name;
        }
      }
      $res['sent'] = $sent;
      $res['failed'] = $failed;
      $this->Close($socket);
    }

    $res['ok'] = !empty($res['sent']);
    if (!$res['port']) {
      $res['msg'] = $open
        ? 'Açık portlar admin komutunu kabul etmedi (adminpage_ip / şifre kontrol edin)'
        : 'Hiçbir oyun portuna ulaşılamadı';
    } else {
      $res['msg'] = count($res['sent']) . ' karakter için komut iletildi (port ' . $res['port'] . ')';
    }
    return $res;
  }

  /**
   * Cevrimici karaktere dogrudan oyun komutu: SETGOLD <isim> <yang> | WARP <isim> <x> <y>
   * (game/src/input.cpp WEBADMIN_PLAYER). Isim veritabanindan geldigi gibi (latin5) gonderilir.
   * Donus: OK | OFFLINE (oyunda degil) | FAIL | UNKNOWN (core eski surum) | NOCONN
   */
  public function PlayerKomut(string $cmd, string $name, array $args): string
  {
    if (!in_array($cmd, ['SETGOLD', 'WARP'], true) || !$this->IsSafeArg($name)) return 'FAIL';
    if (!$this->Enabled()) return 'NOCONN';
    $line = $cmd . ' ' . $name;
    foreach ($args as $a) $line .= ' ' . (int) $a;

    @set_time_limit(60);
    $open = $this->Open();
    $result = 'NOCONN';
    foreach ($open as $port => $socket) {
      if ($result === 'NOCONN' && $this->Authorize($socket)) {
        $reply = $this->Exchange($socket, $line, ["UNKNOWN\n", $cmd . " OK\n", $cmd . " FAIL\n", $cmd . " OFFLINE\n"]);
        if ($reply !== null) {
          if (strpos($reply, $cmd . ' OK') !== false)           $result = 'OK';
          elseif (strpos($reply, $cmd . ' OFFLINE') !== false)  $result = 'OFFLINE';
          elseif (strpos($reply, 'UNKNOWN') !== false)          $result = 'UNKNOWN';
          else                                                  $result = 'FAIL';
        }
      }
      $this->Close($socket);
    }
    return $result;
  }

  /**
   * Karakterin oyundaki gercek durumu (game/src/input.cpp WHERE komutu).
   * Tum core'lar sorulur; karakter hangisindeyse onun x,y bilgisi alinir.
   * durum: LOCAL (konum bilgisi tam) | REMOTE (baska core'da, yalniz kanal+harita) | OFFLINE | UNKNOWN (eski core) | NOCONN
   * @return array{durum:string,kanal:int,harita:int,x:int,y:int}
   */
  public function Konum(string $name): array
  {
    $res = ['durum' => 'NOCONN', 'kanal' => 0, 'harita' => 0, 'x' => 0, 'y' => 0];
    if (!$this->IsSafeArg($name) || !$this->Enabled()) return $res;

    @set_time_limit(60);
    $open = $this->Open();
    $regex = '/(?:WHERE (?:LOCAL (\d+) (-?\d+) (-?\d+) (-?\d+)|REMOTE (\d+) (-?\d+)|OFFLINE|FAIL)|UNKNOWN)\r?\n/';
    foreach ($open as $port => $socket) {
      if ($res['durum'] !== 'LOCAL' && $this->Authorize($socket)) {
        $m = $this->ReadMatch($socket, 'WHERE ' . $name, $regex);
        if ($m !== null) {
          $satir = $m[0];
          if (strpos($satir, 'WHERE LOCAL') === 0) {
            $res = ['durum' => 'LOCAL', 'kanal' => (int)$m[1], 'harita' => (int)$m[2], 'x' => (int)$m[3], 'y' => (int)$m[4]];
          } elseif (strpos($satir, 'WHERE REMOTE') === 0) {
            if ($res['durum'] !== 'REMOTE') $res = ['durum' => 'REMOTE', 'kanal' => (int)$m[5], 'harita' => (int)$m[6], 'x' => 0, 'y' => 0];
          } elseif (strpos($satir, 'WHERE OFFLINE') === 0) {
            if ($res['durum'] === 'NOCONN' || $res['durum'] === 'UNKNOWN') $res['durum'] = 'OFFLINE';
          } elseif (strpos($satir, 'UNKNOWN') === 0) {
            if ($res['durum'] === 'NOCONN') $res['durum'] = 'UNKNOWN';
          }
        }
      }
      $this->Close($socket);
    }
    return $res;
  }

  /**
   * Bot komutunu acik TUM core'lara gonderir (her core yalniz kendi haritasindaki botu yonetir).
   * Yanitlar: [port => "BOT ..." satiri | "UNKNOWN" (core bot komutunu tanimiyor)]
   * @return array{replies:array<int,string>,error:string}
   */
  public function Bot(string $command): array
  {
    $res = ['replies' => [], 'error' => ''];
    if (!preg_match('/^BOT_(STATUS|RELOAD|REC_STOP|SYNC [1-9]\d{0,9}|REC_START [A-Za-z0-9]{2,24})$/D', $command)) {
      $res['error'] = 'Geçersiz bot komutu';
      return $res;
    }
    if (!$this->Enabled()) {
      $res['error'] = 'P2P ayarı kapalı, bot komutu gönderilemez';
      return $res;
    }

    @set_time_limit(60);
    $open = $this->Open();
    foreach ($open as $port => $socket) {
      if ($this->Authorize($socket)) {
        $line = $this->BotLine($socket, $command);
        if ($line !== null) $res['replies'][$port] = $line;
      }
      $this->Close($socket);
    }

    if (!$res['replies']) {
      $res['error'] = $open
        ? 'Açık portlar admin komutunu kabul etmedi (adminpage_ip / şifre kontrol edin)'
        : 'Hiçbir oyun portuna ulaşılamadı';
    }
    return $res;
  }

  /**
   * Biyolog verilerini acik TUM core'larda rebootsuz anlik yeniler (@BIYOLOG_RELOAD).
   * Her core DB'den biolog_info + biolog_settings okur ve online oyuncularin penceresini gunceller.
   * @return array{ok:bool,done:int[],failed:int[],open:int[],replies:array<int,string>,msg:string}
   */
  public function BiologReload(): array
  {
    $res = ['ok' => false, 'done' => [], 'failed' => [], 'open' => [], 'replies' => [], 'msg' => ''];
    if (!$this->Enabled()) {
      $res['msg'] = 'P2P ayarı kapalı (app/Config/P2P.php)';
      return $res;
    }

    @set_time_limit(60);
    $open = $this->Open();
    $res['open'] = array_keys($open);
    foreach ($open as $port => $socket) {
      if ($this->Authorize($socket)) {
        $line = $this->LineReply($socket, 'BIYOLOG_RELOAD', 'BIYOLOG_RELOAD ');
        if ($line !== null && strpos($line, 'BIYOLOG_RELOAD OK') === 0) {
          $res['done'][] = $port;
          $res['replies'][$port] = $line;
        } else {
          $res['failed'][] = $port;
          if ($line !== null) $res['replies'][$port] = $line;
        }
      } else {
        $res['failed'][] = $port;
      }
      $this->Close($socket);
    }

    $res['ok'] = !empty($res['done']);
    if ($res['ok']) {
      $res['msg'] = 'Biyolog ayarları ' . count($res['done']) . ' oyun sunucusunda anlık olarak güncellendi.';
      if ($res['failed']) {
        $res['msg'] .= ' (Yanıt vermeyen portlar: ' . implode(', ', $res['failed']) . ')';
      }
    } else {
      $res['msg'] = $open
        ? 'Açık sunucu portları komutu kabul etmedi.'
        : 'Hiçbir oyun sunucusuna ulaşılamadı.';
    }
    return $res;
  }

  /**
   * Cevrimici oyuncunun biyolog durumunu anlik degistirir (@BIYOLOG_PLAYER <pid> <action> [arg]).
   * @return array{ok:bool,online:bool,port:int,reply:string,msg:string}
   */
  public function BiologPlayer(int $pid, string $action, int $arg = 0): array
  {
    $res = ['ok' => false, 'online' => false, 'port' => 0, 'reply' => '', 'msg' => ''];
    if ($pid <= 0 || !in_array($action, ['reset_time', 'complete', 'complete_all', 'reset_all', 'set_order', 'sync'], true)) {
      $res['msg'] = 'Geçersiz biyolog oyuncu komutu';
      return $res;
    }
    if (!$this->Enabled()) {
      $res['msg'] = 'P2P ayarı kapalı';
      return $res;
    }

    @set_time_limit(60);
    $cmd = 'BIYOLOG_PLAYER ' . $pid . ' ' . $action . ' ' . $arg;
    $open = $this->Open();
    foreach ($open as $port => $socket) {
      if ($this->Authorize($socket)) {
        $line = $this->LineReply($socket, $cmd, 'BIYOLOG_PLAYER ');
        if ($line !== null && strpos($line, 'BIYOLOG_PLAYER OK') === 0) {
          $res['ok'] = true;
          $res['online'] = true;
          $res['port'] = $port;
          $res['reply'] = $line;
          $res['msg'] = 'Çevrimiçi oyuncunun biyolog durumu anlık güncellendi.';
          $this->Close($socket);
          return $res;
        }
      }
      $this->Close($socket);
    }

    $res['ok'] = true;
    $res['online'] = false;
    $res['msg'] = 'Oyuncu çevrimdışı (değişiklik veritabanına kaydedildi).';
    return $res;
  }

  /** Belirli onekle baslayan tek satirlik admin page yanitini okur */
  private function LineReply($socket, string $command, string $prefix): ?string
  {
    $data = '@' . $command . "\n";
    if (@fwrite($socket, $data) === false) return null;

    $key = $this->Key($socket);
    $buffer = $this->buffers[$key] ?? '';
    $deadline = microtime(true) + self::REPLY_TIMEOUT;
    $pattern = '/(' . preg_quote($prefix, '/') . '[^\r\n]*)\r?\n/';
    while (true) {
      if (preg_match($pattern, $buffer, $m)) return trim($m[1]);
      if (strpos($buffer, "UNKNOWN\n") !== false) return 'UNKNOWN';
      $left = $deadline - microtime(true);
      if ($left <= 0) break;
      $chunk = $this->Rd($socket, 4096, $left);
      if ($chunk === null) break;
      $buffer .= $chunk;
    }
    return null;
  }

  /**
   * Battle Pass config + oyuncu ilerlemesini acik TUM core'larda rebootsuz yeniler (@BATTLEPASS_RELOAD).
   * Cekirdek yanit: "BATTLEPASS_RELOAD OK <yenilenen_oyuncu> <gorev_sayisi>".
   * @return array{ok:bool,done:int[],failed:int[],old:int[],open:int[],players:int,msg:string}
   */
  public function BattlePassReload(): array
  {
    $res = ['ok' => false, 'done' => [], 'failed' => [], 'old' => [], 'open' => [], 'players' => 0, 'msg' => ''];
    if (!$this->Enabled()) {
      $res['msg'] = 'P2P ayari kapali; oyuna anlik gonderilemedi (yeni girislerde gecerli olur).';
      return $res;
    }
    @set_time_limit(60);
    $open = $this->Open();
    $res['open'] = array_keys($open);
    foreach ($open as $port => $socket) {
      if ($this->Authorize($socket)) {
        $line = $this->LineReply($socket, 'BATTLEPASS_RELOAD', 'BATTLEPASS_RELOAD ');
        if ($line !== null && preg_match('/^BATTLEPASS_RELOAD OK (\d+)/', $line, $m)) {
          $res['done'][] = $port;
          $res['players'] += (int)$m[1];
        } elseif ($line === 'UNKNOWN') {
          $res['old'][] = $port;
        } else {
          $res['failed'][] = $port;
        }
      } else {
        $res['failed'][] = $port;
      }
      $this->Close($socket);
    }
    $res['ok'] = !empty($res['done']);
    if ($res['ok']) {
      $res['msg'] = 'Oyuna anlik uygulandi: '.count($res['done']).' core, '.$res['players'].' cevrimici oyuncu yenilendi.';
      if ($res['old']) {
        $res['msg'] .= ' ('.count($res['old']).' core eski surum; yeni girislerde gecerli olur)';
      }
    } elseif ($res['old']) {
      $res['msg'] = 'Dosyalar yazildi. Acik core henuz yenileme komutunu bilmiyor; oyuncular bir sonraki giriste yeni ayari gorur.';
    } else {
      $res['msg'] = $open
        ? 'Dosyalar yazildi ancak core yanit vermedi; oyuncular bir sonraki giriste yeni ayari gorur.'
        : 'Dosyalar yazildi ancak hicbir oyun sunucusuna ulasilamadi; oyuncular bir sonraki giriste yeni ayari gorur.';
    }
    return $res;
  }

  /**
   * Tum kanallara duyuru: komut yanit veren ILK core'a gider, core P2P ile digerlerine dagitir.
   * Metin latin5 (ISO-8859-9) olmali.
   */
  public function Notice(string $text, bool $big = false): array
  {
    $text = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
    if ($text === '') return ['ok' => false, 'port' => 0, 'msg' => 'Mesaj boş'];
    return $this->SendOnce(($big ? 'BIG_NOTICE ' : 'NOTICE ') . $text);
  }

  /**
   * Canli yenileme: "RELOAD <harf>".
   * p / m / n: tek core yeter (db tum core'lara dagitir).
   * q: quest dosyalari her core'da ayri okunur, acik TUM core'lara gonderilir.
   * Not: core her admin komutuna ayni yaniti verir; basari = komut admin modunda teslim edildi.
   */
  public function Reload(string $letter): array
  {
    if (!in_array($letter, ['p', 'm', 'q', 'n', 'a'], true)) {
      return ['ok' => false, 'port' => 0, 'msg' => 'Geçersiz reload türü'];
    }
    if ($letter === 'a') {
      $each = $this->ReloadEach('a');
      return ['ok' => $each['ok'], 'port' => $each['done'][0] ?? 0, 'msg' => $each['msg']];
    }
    if ($letter !== 'q') return $this->SendOnce('RELOAD ' . $letter);

    if (!$this->Enabled()) return ['ok' => false, 'port' => 0, 'msg' => 'P2P ayarı kapalı (app/Config/P2P.php)'];
    @set_time_limit(60);
    $open = $this->Open();
    $done = [];
    $failed = [];
    foreach ($open as $port => $socket) {
      if ($this->Authorize($socket) && $this->Exchange($socket, 'RELOAD q', ["UNKNOWN\n", "\n"]) !== null) $done[] = $port;
      else $failed[] = $port;
      $this->Close($socket);
    }
    $msg = $done
      ? 'RELOAD q ' . count($done) . ' core\'a iletildi (' . implode(', ', $done) . ')'
      : ($open ? 'Açık portlar admin komutunu kabul etmedi' : 'Hiçbir oyun portuna ulaşılamadı');
    if ($done && $failed) $msg .= ' · yanıt vermeyen: ' . implode(', ', $failed);
    return ['ok' => $done && !$failed, 'port' => $done[0] ?? 0, 'msg' => $msg];
  }

  /**
   * Aciik TUM core'lara "RELOAD <harf>" gonderir (yukseltme/refine icin). Port bazli sonuc doner.
   * @return array{ok:bool,done:int[],failed:int[],open:int[],msg:string}
   */
  public function ReloadEach(string $letter): array
  {
    if (!in_array($letter, ['p', 'm', 'q', 'n', 'a'], true)) {
      return ['ok' => false, 'done' => [], 'failed' => [], 'open' => [], 'msg' => 'Geçersiz reload türü'];
    }
    if (!$this->Enabled()) return ['ok' => false, 'done' => [], 'failed' => [], 'open' => [], 'msg' => 'P2P ayarı kapalı (app/Config/P2P.php)'];
    @set_time_limit(60);
    $open = $this->Open();
    $done = [];
    $failed = [];
    foreach ($open as $port => $socket) {
      if ($this->Authorize($socket) && $this->Exchange($socket, 'RELOAD ' . $letter, ["UNKNOWN\n", "\n"]) !== null) $done[] = $port;
      else $failed[] = $port;
      $this->Close($socket);
    }
    $openPorts = array_keys($open);
    $msg = $done
      ? 'RELOAD ' . $letter . ' ' . count($done) . ' core\'a iletildi (' . implode(', ', $done) . ')'
      : ($open ? 'Açık portlar admin komutunu kabul etmedi' : 'Hiçbir oyun portuna ulaşılamadı');
    if ($done && $failed) $msg .= ' · yanıt vermeyen: ' . implode(', ', $failed);
    return ['ok' => (bool) $done, 'done' => $done, 'failed' => $failed, 'open' => $openPorts, 'msg' => $msg];
  }

  /**
   * Tek baglanti turunda: oyuncu sayilari (USER_COUNT) ve canli botlar (BOT_STATUS).
   * USER_COUNT yanitinda toplam ve bayrak sayilari SUNUCU GENELIDIR, son sayi o core'a aittir.
   * @return array{users:array<int,int[]>,bots:array<int,int[]>}  port => [toplam, k, s, m, yerel] ; port => bot id'leri
   */
  public function Snapshot(bool $withBots = true): array
  {
    $res = ['users' => [], 'bots' => []];
    if (!$this->Enabled()) return $res;
    @set_time_limit(60);
    foreach ($this->Open() as $port => $socket) {
      $m = $this->ReadMatch($socket, 'USER_COUNT', '/(\d+) (\d+) (\d+) (\d+) (\d+)\r?\n/');
      if ($m) {
        $res['users'][$port] = array_map('intval', array_slice($m, 1, 5));
        if ($withBots && $this->Authorize($socket)) {
          $line = $this->BotLine($socket, 'BOT_STATUS');
          if ($line !== null && strpos($line, 'BOT STATUS ') === 0) {
            $ids = [];
            foreach (array_slice(explode(';', $line), 1) as $part) $ids[] = (int) $part;
            $res['bots'][$port] = array_values(array_filter($ids));
          }
        }
      }
      $this->Close($socket);
    }
    return $res;
  }

  /** Admin komutunu kabul eden ilk core'a bir kez gonderir */
  private function SendOnce(string $command): array
  {
    if (!$this->Enabled()) return ['ok' => false, 'port' => 0, 'msg' => 'P2P ayarı kapalı (app/Config/P2P.php)'];
    @set_time_limit(60);
    $open = $this->Open();
    $sent = 0;
    foreach ($open as $port => $socket) {
      if (!$sent && $this->Authorize($socket) && $this->Exchange($socket, $command, ["UNKNOWN\n", "\n"]) !== null) {
        $sent = $port;
      }
      $this->Close($socket);
    }
    if ($sent) return ['ok' => true, 'port' => $sent, 'msg' => 'Komut iletildi (port ' . $sent . ')'];
    return ['ok' => false, 'port' => 0, 'msg' => $open
      ? 'Açık portlar admin komutunu kabul etmedi (adminpage_ip / şifre kontrol edin)'
      : 'Hiçbir oyun portuna ulaşılamadı. Kanallar açık mı?'];
  }

  /** Komutu yazar, desene uyan yanit gelene kadar okur; kalan veriyi tamponda birakir */
  private function ReadMatch($socket, string $command, string $regex): ?array
  {
    $data = '@' . $command . "\n";
    if (@fwrite($socket, $data) === false) return null;

    $key = $this->Key($socket);
    $buffer = $this->buffers[$key] ?? '';
    $deadline = microtime(true) + self::REPLY_TIMEOUT;
    while (true) {
      if (preg_match($regex, $buffer, $m, PREG_OFFSET_CAPTURE)) {
        $this->buffers[$key] = (string) substr($buffer, $m[0][1] + strlen($m[0][0]));
        return array_column($m, 0);
      }
      $left = $deadline - microtime(true);
      if ($left <= 0) break;
      $chunk = $this->Rd($socket, 2048, $left);
      if ($chunk === null) break;
      $buffer .= $chunk;
    }
    return null;
  }

  /** Komutu yazar, "BOT ...\n" satirinin tamamini okur */
  private function BotLine($socket, string $command): ?string
  {
    $data = '@' . $command . "\n";
    if (@fwrite($socket, $data) === false) return null;

    $key = $this->Key($socket);
    $buffer = $this->buffers[$key] ?? '';
    $deadline = microtime(true) + self::REPLY_TIMEOUT;
    while (true) {
      if (preg_match('/(BOT [^\n]*)\n/', $buffer, $m)) return $m[1];
      if (strpos($buffer, "UNKNOWN\n") !== false) return 'UNKNOWN';
      $left = $deadline - microtime(true);
      if ($left <= 0) break;
      $chunk = $this->Rd($socket, 4096, $left);
      if ($chunk === null) break;
      $buffer .= $chunk;
    }
    return null;
  }

  /** Arguman satir sonu / bosluk / tirnak icermemeli (komut enjeksiyonu) */
  private function IsSafeArg(string $arg): bool
  {
    return $arg !== '' && !preg_match('/[\x00-\x20"\x7F]/', $arg);
  }

  /**
   * Akistan en fazla $len bayt okur; zaman asimi / baglanti kapanisinda null.
   * Hostinglerde sockets eklentisi kapali oldugundan yalniz stream fonksiyonlari kullanilir.
   */
  private function Rd($s, int $len, float $left): ?string
  {
    $meta = @stream_get_meta_data($s);
    if (empty($meta['unread_bytes'])) {
      $r = [$s];
      $w = null;
      $e = null;
      $sec = (int) $left;
      if (!@stream_select($r, $w, $e, $sec, (int) (($left - $sec) * 1000000))) return null;
    }
    $c = @fread($s, $len);
    return ($c === false || $c === '') ? null : $c;
  }

  /**
   * Hosting yalniz 8080 gibi standart portlara cikabildiginden, oyun portlarina Kontrol API'nin
   * /tunnel ucu uzerinden (HTTP -> ham TCP) baglanir. Basarisizsa dogrudan baglantiya duser.
   * @return resource|null  Tunel acilmis (artik ham oyun baglantisi olan) akis
   */
  private function TunnelConnect(int $port)
  {
    if (!defined('SERVER_CONTROL_URL') || !defined('SERVER_CONTROL_TOKEN') || (string) SERVER_CONTROL_TOKEN === '') return null;
    $u = parse_url((string) SERVER_CONTROL_URL);
    if (empty($u['host'])) return null;
    $s = @fsockopen($u['host'], (int) (isset($u['port']) ? $u['port'] : 80), $en, $es, 3);
    if (!$s) return null;
    stream_set_timeout($s, 3);
    $req = "GET /tunnel?port=" . $port . " HTTP/1.0\r\nX-Control-Token: " . SERVER_CONTROL_TOKEN . "\r\n\r\n";
    if (@fwrite($s, $req) === false) { @fclose($s); return null; }
    $head = '';
    while (substr($head, -4) !== "\r\n\r\n" && strlen($head) < 4096) {
      $b = @fread($s, 1);
      if ($b === false || $b === '') break;
      $head .= $b;
    }
    if (substr($head, -4) !== "\r\n\r\n" || strpos((string) strtok($head, "\r\n"), ' 200 ') === false) { @fclose($s); return null; }
    // Basliktan sonra PHP tamponuna girmis oyun verisi varsa kaybetme
    $meta = @stream_get_meta_data($s);
    $un = (int) (isset($meta['unread_bytes']) ? $meta['unread_bytes'] : 0);
    if ($un > 0) $this->buffers[$this->Key($s)] = (string) fread($s, $un);
    return $s;
  }

  /**
   * TEK MERKEZI BAGLANTI NOKTASI: once Kontrol API HTTP tuneli (/tunnel, hosting -> VDS yalniz 8080),
   * olmazsa dogrudan TCP. Panelin oyun portuna baglanan tum kodu buradan gecmelidir.
   * @return resource|null
   */
  public function Connect(int $port, float $timeout = self::CONNECT_TIMEOUT)
  {
    $t = $this->TunnelConnect($port);
    if ($t !== null) return $t;
    if (!defined('p2pHost') || !function_exists('fsockopen')) return null;
    $s = @fsockopen(p2pHost, $port, $en, $es, $timeout);
    if (!$s) return null;
    stream_set_timeout($s, 2);
    return $s;
  }

  /** Port tunel veya dogrudan baglantiyla ulasilabilir mi? (servis/port yoklamasi) */
  public function PortOpen(int $port, float $timeout = 1.0): bool
  {
    $s = $this->Connect($port, $timeout);
    if ($s === null) return false;
    $this->Close($s);
    return true;
  }

  /**
   * Tek bir porta yetkili admin komutu gonderir; yanit metnini dondurur (baglanti/yetki yoksa null).
   * SendServer() yardimcisi bunu kullanir.
   */
  public function RawPort(int $port, string $type, string $text): ?string
  {
    $socket = $this->Connect($port, 2.0);
    if ($socket === null) return null;
    stream_set_timeout($socket, 2);
    if ($type === 'USER_COUNT') {
      $m = $this->ReadMatch($socket, 'USER_COUNT', '/(\d+) (\d+) (\d+) (\d+) (\d+)\r?\n/');
      $this->Close($socket);
      return $m ? implode(' ', array_slice($m, 1, 5)) . "\n" : null;
    }
    if (!$this->Authorize($socket)) { $this->Close($socket); return null; }
    $cmd = $text === '' ? $type : $type . ' ' . $text;
    $r = $this->Exchange($socket, $cmd, ["UNKNOWN\n", "\n"]);
    $this->Close($socket);
    return $r === null ? null : (string) $r;
  }

  /**
   * Sistem acma/kapama (EVENT <flag> <deger>). Tek core yeter: db bayragi tum core'lara dagitir.
   * @return array{ok:bool,detail:string}
   */
  public function EventFlag(string $flag, int $value): array
  {
    if (!$this->IsSafeArg($flag)) return ['ok' => false, 'detail' => 'gecersiz bayrak'];
    if (!$this->Enabled()) return ['ok' => false, 'detail' => 'P2P ayari kapali'];
    @set_time_limit(60);
    $open = $this->Open();
    if (!$open) return ['ok' => false, 'detail' => 'Hicbir oyun portuna ulasilamadi (tunel/dogrudan)'];
    $sent = 0;
    $errors = [];
    foreach ($open as $port => $socket) {
      if ($sent) { $this->Close($socket); continue; }
      if (!$this->Authorize($socket)) {
        $errors[] = $port . ': admin girisi reddedildi';
      } elseif ($this->Exchange($socket, 'EVENT ' . $flag . ' ' . $value, ['EVENT FLAG CHANGE ' . $flag . "\n"]) === null) {
        $errors[] = $port . ': komut onaylanmadi';
      } else {
        $sent = $port;
      }
      $this->Close($socket);
    }
    return $sent
      ? ['ok' => true, 'detail' => 'port ' . $sent]
      : ['ok' => false, 'detail' => implode(', ', $errors)];
  }

  /**
   * Birden cok event flag'i tek baglantida gonderir. $pairs = [[flag, deger], ...]
   * @return array{ok:bool,detail:string,sent:int}
   */
  public function EventFlags(array $pairs): array
  {
    if (!$this->Enabled()) return ['ok' => false, 'detail' => 'P2P ayari kapali', 'sent' => 0];
    @set_time_limit(120);
    $open = $this->Open();
    if (!$open) return ['ok' => false, 'detail' => 'Hicbir oyun portuna ulasilamadi', 'sent' => 0];
    $sent = 0;
    $errors = [];
    $done = false;
    foreach ($open as $port => $socket) {
      if ($done) { $this->Close($socket); continue; }
      if (!$this->Authorize($socket)) {
        $errors[] = $port . ': admin girisi reddedildi';
        $this->Close($socket);
        continue;
      }
      foreach ($pairs as [$flag, $value]) {
        if (!$this->IsSafeArg((string)$flag)) { $errors[] = 'gecersiz bayrak ' . $flag; continue; }
        if ($this->Exchange($socket, 'EVENT ' . $flag . ' ' . (int)$value, ['EVENT FLAG CHANGE ' . $flag . "\n"]) === null) {
          $errors[] = $flag . ': onaylanmadi';
        } else {
          $sent++;
        }
      }
      $done = true;
      $this->Close($socket);
    }
    return ['ok' => $sent === count($pairs), 'detail' => $errors ? implode(', ', $errors) : 'tamam', 'sent' => $sent];
  }

  /** Aday portlara baglanir; acik olanlari [port => akis] dondurur */
  private function Open(): array
  {
    // Once Kontrol API tuneli (hosting -> VDS yalniz 8080 aciksa tek calisan yol)
    $tunnel = [];
    foreach ($this->CandidatePorts() as $port) {
      $t = $this->TunnelConnect((int) $port);
      if ($t !== null) $tunnel[$port] = $t;
    }
    if ($tunnel) { ksort($tunnel); return $tunnel; }

    $open = [];
    foreach ($this->CandidatePorts() as $port) {
      $s = @fsockopen(p2pHost, (int) $port, $en, $es, self::CONNECT_TIMEOUT);
      if ($s) {
        stream_set_timeout($s, 2);
        $open[$port] = $s;
      }
    }
    ksort($open);
    return $open;
  }

  private function Authorize($socket): bool
  {
    if (!defined('p2pPassword')) return false;
    if ($this->Exchange($socket, p2pPassword, ["UNKNOWN\n", 'WEBADMIN']) !== "UNKNOWN\n") return false;
    return $this->Exchange($socket, 'BLOCK_CHAT ', ["BLOCK_CHAT FAIL\n", "UNKNOWN\n"]) === "BLOCK_CHAT FAIL\n";
  }

  /** Komutu yazar, beklenen yanitlardan biri gelirse onu dondurur */
  private function Exchange($socket, string $command, array $needles): ?string
  {
    $data = '@' . $command . "\n";
    if (@fwrite($socket, $data) === false) return null;

    $key = $this->Key($socket);
    $buffer = $this->buffers[$key] ?? '';
    $deadline = microtime(true) + self::REPLY_TIMEOUT;
    while (true) {
      foreach ($needles as $needle) {
        $pos = strpos($buffer, $needle);
        if ($pos !== false) {
          $this->buffers[$key] = (string) substr($buffer, $pos + strlen($needle));
          return $needle;
        }
      }
      $left = $deadline - microtime(true);
      if ($left <= 0) break;
      $chunk = $this->Rd($socket, 2048, $left);
      if ($chunk === null) break;
      $buffer .= $chunk;
    }
    return null;
  }

  private function Close($socket): void
  {
    unset($this->buffers[$this->Key($socket)]);
    @fclose($socket);
  }

  private function Key($socket): string
  {
    return is_object($socket) ? spl_object_hash($socket) : (string) (int) $socket;
  }
}
