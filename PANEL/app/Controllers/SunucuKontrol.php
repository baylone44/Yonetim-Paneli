<?php
namespace App\Controllers;

/**
 * Silverius ACP - Sunucu ac/kapa
 * app/Controllers/SunucuKontrol.php
 */
class SunucuKontrol extends BaseController
{
    private function allowed(): bool
    {
        $uid = session('user_id');
        if ($uid !== null && $uid !== '' && (int) $uid > 0) {
            return true;
        }
        foreach (['id', 'admin_id', 'userid', 'uye_id'] as $k) {
            $v = session($k);
            if ($v !== null && $v !== '' && (int) $v > 0) {
                return true;
            }
        }
        return false;
    }

    private function apiBase(): string
    {
        if (defined('SERVER_CONTROL_URL')) {
            return rtrim(SERVER_CONTROL_URL, '/');
        }
        $host = defined('Metin2Host') ? Metin2Host : '127.0.0.1';
        return 'http://' . $host . ':19501';
    }

    private function token(): string
    {
        return defined('SERVER_CONTROL_TOKEN') ? SERVER_CONTROL_TOKEN : '';
    }

    /**
     * En stabil yol: ham HTTP/1.0 socket (curl "Connection was reset" sorununu asar)
     */
    private function rawGet(string $pathQuery, int $timeout = 8): array
    {
        $base = $this->apiBase();
        $parts = parse_url($base);
        $host = $parts['host'] ?? '127.0.0.1';
        $port = (int) ($parts['port'] ?? 19501);
        $path = $pathQuery;
        if ($path === '' || $path[0] !== '/') {
            $path = '/' . ltrim($path, '/');
        }

        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($host, $port, $errno, $errstr, min(3, $timeout));
        if (!$fp) {
            return ['ok' => false, 'error' => "fsockopen: $errstr ($errno)", 'host' => $host, 'port' => $port];
        }
        stream_set_timeout($fp, $timeout);
        $token = $this->token();
        $req = "GET {$path} HTTP/1.0\r\n"
            . "Host: {$host}\r\n"
            . "X-Control-Token: {$token}\r\n"
            . "Connection: close\r\n"
            . "Accept: application/json\r\n"
            . "\r\n";
        fwrite($fp, $req);
        $raw = '';
        while (!feof($fp)) {
            $chunk = fread($fp, 8192);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $raw .= $chunk;
            if (strlen($raw) > 2_000_000) {
                break;
            }
        }
        fclose($fp);

        $pos = strpos($raw, "\r\n\r\n");
        if ($pos === false) {
            return ['ok' => false, 'error' => 'empty/bad response', 'raw' => substr($raw, 0, 200)];
        }
        $header = substr($raw, 0, $pos);
        $body = substr($raw, $pos + 4);
        $code = 0;
        if (preg_match('/HTTP\/\d\.\d\s+(\d+)/', $header, $m)) {
            $code = (int) $m[1];
        }
        $json = json_decode($body, true);
        if (!is_array($json)) {
            return ['ok' => false, 'error' => 'bad json', 'http' => $code, 'raw' => substr($body, 0, 300)];
        }
        $json['http'] = $code;
        $json['via'] = 'fsockopen';
        return $json;
    }

    private function callApi(string $action, string $target = 'all'): array
    {
        $timeout = ($action === 'status') ? 8 : 120;
        $path = '/' . rawurlencode($action)
            . '?target=' . rawurlencode($target)
            . '&token=' . rawurlencode($this->token());

        // 1) ham socket (en guvenilir)
        $res = $this->rawGet($path, $timeout);
        if (!empty($res['ok']) || (isset($res['services']) && is_array($res['services']))) {
            return $res;
        }
        $firstErr = $res['error'] ?? 'unknown';

        // 2) curl yedek
        $url = $this->apiBase() . $path;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_HTTPHEADER => [
                    'X-Control-Token: ' . $this->token(),
                    'Connection: close',
                    'Expect:',
                ],
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_FORBID_REUSE => true,
                CURLOPT_FRESH_CONNECT => true,
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body !== false && $body !== '') {
                $json = json_decode($body, true);
                if (is_array($json)) {
                    $json['http'] = $code;
                    $json['via'] = 'curl';
                    return $json;
                }
            }
            return [
                'ok' => false,
                'error' => 'api unreachable: socket=[' . $firstErr . '] curl=[' . ($err ?: 'empty') . ']',
                'url_host' => parse_url($this->apiBase(), PHP_URL_HOST),
            ];
        }

        return [
            'ok' => false,
            'error' => 'api unreachable: ' . $firstErr,
            'url_host' => parse_url($this->apiBase(), PHP_URL_HOST),
        ];
    }

    /**
     * FreeBSD 203.0.113.146 /usr/game CONFIG portlari (auth, channel1-4, game99, db conf.txt)
     */
    private const SERVICE_PORTS = [
        'ch1'   => 12002,
        'ch2'   => 12102,
        'ch3'   => 12202,
        'ch4'   => 12302,
        'ch99'  => 13099,
        'auth'  => 11002,
        'db'    => 15000,
        'mysql' => 3306,
    ];

    private function gameHost(): string
    {
        return defined('Metin2Host') ? Metin2Host : '127.0.0.1';
    }

    /**
     * Kontrol API'si (19501) yoksa: servisleri dogrudan TCP port kontrolu ile tespit et.
     */
    private function probeServices(): array
    {
        $host = $this->gameHost();
        $services = [];
        foreach (self::SERVICE_PORTS as $name => $port) {
            // 8080 HTTP tuneli (TunnelConnect) once, olmazsa dogrudan TCP
            $up = (new \App\Libraries\OyunKomut())->PortOpen((int) $port, 0.6);
            $services[] = ['name' => $name, 'port' => $port, 'running' => $up, 'pid' => null];
        }
        return $services;
    }

    public function Status()
    {
        if (!$this->allowed()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'yetkisiz']);
        }
        $res = $this->callApi('status');
        if (empty($res['services']) || !is_array($res['services'])) {
            $res = [
                'ok'       => true,
                'via'      => 'port-probe',
                'api_error'=> $res['error'] ?? 'api unreachable',
                'services' => $this->probeServices(),
                'system'   => [
                    'ip'     => $this->gameHost(),
                    'uptime' => 'Kontrol API (19501) kapalı — port kontrolü',
                ],
            ];
        }
        return $this->response->setJSON($res);
    }

    /**
     * open1..open8 / game -> eski API'nin bildigi hedeflere cevir
     * (db, auth, ch1, ch2, ch99, all)
     */
    private function expandPlan(string $action, string $target): array
    {
        $target = strtolower(trim($target));
        $action = strtolower(trim($action));

        // Oyunu kapat
        if ($action === 'stop' && in_array($target, ['game', 'oyun'], true)) {
            return [['action' => 'stop', 'target' => 'all']];
        }

        // N kanal ac: db + auth + ch99 + SADECE ch1..chN (chN+1 ASLA acilmaz)
        if ($action === 'start' && preg_match('/^open(\d+)$/', $target, $m)) {
            $n = max(1, min(8, (int)$m[1]));
            $plan = [
                ['action' => 'start', 'target' => 'db'],
                ['action' => 'start', 'target' => 'auth'],
                ['action' => 'start', 'target' => 'ch99'],
            ];
            for ($i = 1; $i <= $n; $i++) {
                $plan[] = ['action' => 'start', 'target' => 'ch' . $i];
            }
            return $plan;
        }

        // Reboot / all
        if ($action === 'restart' && in_array($target, ['all', 'game'], true)) {
            return [['action' => 'restart', 'target' => 'all']];
        }

        return [['action' => $action, 'target' => $target]];
    }

    public function Action()
    {
        // Sunucuyu acip kapatmak yalnizca tam yetkili yoneticiye acik (Anasayfa ile ayni kural)
        if (!$this->allowed() || !session('is_admin')) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'yetkisiz']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        set_time_limit(300);
        $action = strtolower((string) ($this->request->getPost('action') ?? $this->request->getGet('action') ?? ''));
        $target = strtolower((string) ($this->request->getPost('target') ?? $this->request->getGet('target') ?? 'all'));
        if (!in_array($action, ['start', 'stop', 'restart'], true)) {
            return $this->response->setJSON(['ok' => false, 'error' => 'bad action']);
        }

        $plan = $this->expandPlan($action, $target);
        $steps = [];
        $okEssential = true;
        $failed = [];
        foreach ($plan as $step) {
            $t = $step['target'];
            // ch99 opsiyonel (yoksa open1'i dusurmesin)
            $optional = ($t === 'ch99') || (bool) preg_match('/^ch([3-8])$/', $t);

            $res = $this->callApi($step['action'], $t);
            if (!empty($res['error']) && $res['error'] === 'bad target' && $optional) {
                $steps[] = ['want' => $step, 'skip' => true, 'reason' => 'bad target'];
                usleep(150000);
                continue;
            }

            // "no cores" / missing dir -> optional soft-fail
            $soft = false;
            if ($optional && empty($res['ok'])) {
                $blob = json_encode($res);
                if (is_string($blob) && (strpos($blob, 'no cores') !== false || strpos($blob, 'missing') !== false || strpos($blob, 'no binary') !== false)) {
                    $soft = true;
                }
            }

            $steps[] = ['want' => $step] + $res + ($soft ? ['soft_fail' => true] : []);
            if (empty($res['ok']) && !$soft) {
                $okEssential = false;
                $why = $res['error'] ?? null;
                if (!$why && !empty($res['results'][0]['output'])) {
                    $why = $res['results'][0]['output'];
                }
                if (!$why && !empty($res['output'])) {
                    $why = $res['output'];
                }
                if (!$why) {
                    $why = 'fail';
                }
                if (is_string($why) && strlen($why) > 120) {
                    $why = substr($why, 0, 120);
                }
                $failed[] = $t . ':' . $why;
            }
            usleep(250000);
        }

        // openN: yan etkiyle acilan ust kanallari kapat (sonucu ok'yi bozmaz)
        if ($action === 'start' && preg_match('/^open(\d+)$/', $target, $mOpen)) {
            $nKeep = max(1, min(8, (int) $mOpen[1]));
            for ($i = $nKeep + 1; $i <= 8; $i++) {
                $res = $this->callApi('stop', 'ch' . $i);
                $steps[] = ['want' => ['action' => 'stop', 'target' => 'ch' . $i], 'leak_guard' => true] + $res;
            }
        }

        $out = [
            'ok' => $okEssential,
            'action' => $action,
            'target' => $target,
            'steps' => $steps,
            'failed' => $failed,
            'summary' => $okEssential
                ? ('Tamam (' . $target . ')')
                : ('Eksik adim: ' . implode(', ', $failed)),
        ];
        if (function_exists('LogAdd')) {
            LogAdd('SunucuKontrol ' . $action . ' ' . $target, 'SunucuKontrol', session('user_id'));
        }
        return $this->response->setJSON($out);
    }
}
