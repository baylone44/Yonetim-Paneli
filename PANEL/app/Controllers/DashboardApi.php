<?php
namespace App\Controllers;

/**
 * Anasayfa istatistik JSON — Anasayfa.php'ye enjekte ETMEDEN ayri controller.
 * Boylece <!-- DEBUG --> HTML parse hatalari olmaz.
 */
class DashboardApi extends BaseController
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

    private function countQ($db, $sql)
    {
        $row = $db->query($sql)->getRow();
        if (!$row) {
            return 0;
        }
        if (isset($row->c)) {
            return (int) $row->c;
        }
        $arr = (array) $row;
        return (int) reset($arr);
    }

    /** Ilk basarili sorguyu dondurur. */
    private function countFirst($db, array $sqls, array &$errors, string $tag): int
    {
        $last = '';
        foreach ($sqls as $sql) {
            try {
                return $this->countQ($db, $sql);
            } catch (\Throwable $e) {
                $last = $e->getMessage();
            }
        }
        if ($last !== '') {
            $errors[] = $tag . ': ' . $last;
        }
        return 0;
    }

    public function Data()
    {
        $out = [
            'ok' => true,
            'accounts_total' => 0,
            'accounts_active' => 0,
            'accounts_banned' => 0,
            'accounts_today' => 0,
            'chars_total' => 0,
            'chars_today_login' => 0,
            'online_60' => 0,
            'online_by_channel' => ['ch1'=>0,'ch2'=>0,'ch3'=>0,'ch4'=>0,'ch99'=>0],
            'bakim' => ['aktif'=>0,'mesaj'=>'','updated_at'=>null],
            'duyuru' => null,
            'guilds_total' => 0,
            'empire' => ['red' => 0, 'yellow' => 0, 'blue' => 0],
            'jobs' => ['warrior' => 0, 'assassin' => 0, 'sura' => 0, 'shaman' => 0, 'wolfman' => 0],
            'db_ok' => false,
            'errors' => [],
        ];

        if (!$this->allowed()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'yetkisiz']);
        }

        try {
            $db = \Config\Database::connect('metin2');
            $out['db_ok'] = true;
        } catch (\Throwable $e) {
            $out['ok'] = false;
            $out['error'] = $e->getMessage();
            $out['errors'][] = $e->getMessage();
            return $this->response->setJSON($out);
        }

        $err = &$out['errors'];
        $out['accounts_total'] = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM account.account',
            'SELECT COUNT(*) AS c FROM account',
        ], $err, 'account');
        $activeOk = $this->countFirst($db, [
            "SELECT COUNT(*) AS c FROM account.account WHERE status='OK'",
            "SELECT COUNT(*) AS c FROM account WHERE status='OK'",
        ], $err, 'active');
        $activeNum = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM account.account WHERE status=1 OR status=\'1\'',
            'SELECT COUNT(*) AS c FROM account WHERE status=1 OR status=\'1\'',
        ], $err, 'active2');
        $out['accounts_active'] = max($activeOk, $activeNum);
        $out['accounts_banned'] = $this->countFirst($db, [
            "SELECT COUNT(*) AS c FROM account.account WHERE status IN ('BLOCK','BLOCKED') OR (availDt IS NOT NULL AND availDt > NOW())",
            "SELECT COUNT(*) AS c FROM account WHERE status IN ('BLOCK','BLOCKED') OR (availDt IS NOT NULL AND availDt > NOW())",
            'SELECT COUNT(*) AS c FROM account.account WHERE status=0',
        ], $err, 'ban');
        if ($out['accounts_active'] === 0 && $out['accounts_total'] > 0 && $out['accounts_banned'] === 0) {
            $out['accounts_active'] = $out['accounts_total'];
        }
        $out['accounts_today'] = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM account.account WHERE DATE(create_time)=CURDATE()',
            'SELECT COUNT(*) AS c FROM account WHERE DATE(create_time)=CURDATE()',
            'SELECT COUNT(*) AS c FROM account.account WHERE DATE(FROM_UNIXTIME(create_time))=CURDATE()',
            'SELECT COUNT(*) AS c FROM account WHERE DATE(FROM_UNIXTIME(create_time))=CURDATE()',
        ], $err, 'today');

        $out['chars_total'] = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM player.player',
            'SELECT COUNT(*) AS c FROM player',
        ], $err, 'player');
        $out['chars_today_login'] = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM player.player WHERE last_play >= CURDATE()',
            'SELECT COUNT(*) AS c FROM player WHERE last_play >= CURDATE()',
        ], $err, 'login');
        $onlineFlag = 0;
        $onlineCol = false;
        foreach (['player.player', 'player'] as $tbl) {
            try {
                $onlineFlag = $this->countQ($db, 'SELECT COUNT(*) AS c FROM ' . $tbl . ' WHERE online=1');
                $onlineCol = true;
                break;
            } catch (\Throwable $e) {
            }
        }
        $onlineRecent = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM player.player WHERE last_play >= (NOW() - INTERVAL 5 MINUTE)',
            'SELECT COUNT(*) AS c FROM player WHERE last_play >= (NOW() - INTERVAL 5 MINUTE)',
        ], $err, 'online');
        $out['online_60'] = ($onlineCol && $onlineFlag > 0) ? $onlineFlag : $onlineRecent;

        
        $byCh = ['ch1'=>0,'ch2'=>0,'ch3'=>0,'ch4'=>0,'ch99'=>0];
        $chSqls = [
            'SELECT channel AS ch, COUNT(*) AS c FROM player.player WHERE online=1 GROUP BY channel',
            'SELECT channel AS ch, COUNT(*) AS c FROM player WHERE online=1 GROUP BY channel',
            'SELECT channel AS ch, COUNT(*) AS c FROM player.player WHERE last_play >= (NOW() - INTERVAL 5 MINUTE) GROUP BY channel',
            'SELECT channel AS ch, COUNT(*) AS c FROM player WHERE last_play >= (NOW() - INTERVAL 5 MINUTE) GROUP BY channel',
        ];
        foreach ($chSqls as $sql) {
            try { $rows = $db->query($sql)->getResult(); } catch (\Throwable $e) { continue; }
            $tmp = ['ch1'=>0,'ch2'=>0,'ch3'=>0,'ch4'=>0,'ch99'=>0]; $sum=0;
            foreach ($rows as $r) {
                $n = (int)($r->ch ?? 0); $c = (int)($r->c ?? 0); $sum += $c;
                if ($n === 99) $tmp['ch99'] = $c; elseif ($n >= 1 && $n <= 4) $tmp['ch'.$n] = $c;
            }
            if ($sum > 0 || $rows) { $byCh = $tmp; break; }
        }
        $out['online_by_channel'] = $byCh;
        try {
            $b = $db->query('SELECT aktif, mesaj, updated_at FROM panel_bakim WHERE id=1 LIMIT 1')->getRow();
            if ($b) $out['bakim'] = ['aktif'=>(int)($b->aktif??0),'mesaj'=>(string)($b->mesaj??''),'updated_at'=>$b->updated_at??null];
        } catch (\Throwable $e) {}
        try {
            $d = $db->query('SELECT id, mesaj, tip, aktif FROM panel_duyuru WHERE aktif=1 ORDER BY id DESC LIMIT 1')->getRow();
            if ($d) $out['duyuru'] = ['id'=>(int)$d->id,'mesaj'=>(string)$d->mesaj,'tip'=>(string)($d->tip??'notice'),'aktif'=>(int)$d->aktif];
        } catch (\Throwable $e) {}
$out['guilds_total'] = $this->countFirst($db, [
            'SELECT COUNT(*) AS c FROM player.guild',
            'SELECT COUNT(*) AS c FROM guild',
        ], $err, 'guild');

        $empireRows = [];
        foreach ([
            'SELECT pi.empire AS empire, COUNT(*) AS c FROM player.player p INNER JOIN player.player_index pi ON pi.id = p.account_id GROUP BY pi.empire',
            'SELECT empire, COUNT(*) AS c FROM player.player_index GROUP BY empire',
            'SELECT empire, COUNT(*) AS c FROM player_index GROUP BY empire',
            'SELECT empire, COUNT(*) AS c FROM player.player GROUP BY empire',
            'SELECT empire, COUNT(*) AS c FROM player GROUP BY empire',
        ] as $sql) {
            try {
                $tryRows = $db->query($sql)->getResult();
            } catch (\Throwable $e) {
                continue;
            }
            $sum = 0;
            foreach ($tryRows as $r) {
                $sum += (int) $r->c;
            }
            if ($sum > 0) {
                $empireRows = $tryRows;
                break;
            }
        }
        foreach ($empireRows as $r) {
            $e = (int) $r->empire;
            $c = (int) $r->c;
            if ($e === 1) {
                $out['empire']['red'] = $c;
            } elseif ($e === 2) {
                $out['empire']['yellow'] = $c;
            } elseif ($e === 3) {
                $out['empire']['blue'] = $c;
            }
        }

        $jobRows = [];
        foreach ([
            'SELECT job, COUNT(*) AS c FROM player.player GROUP BY job',
            'SELECT job, COUNT(*) AS c FROM player GROUP BY job',
        ] as $sql) {
            try {
                $tryRows = $db->query($sql)->getResult();
            } catch (\Throwable $e) {
                continue;
            }
            if ($tryRows) {
                $jobRows = $tryRows;
                break;
            }
        }
        // player.job is the race id, not a consecutive class pair:
        // 0 warrior M, 1 ninja F, 2 sura M, 3 shaman F,
        // 4 warrior F, 5 ninja M, 6 sura F, 7 shaman M, 8 wolfman
        foreach ($jobRows as $r) {
            $j = (int) $r->job;
            $c = (int) $r->c;
            if ($j === 0 || $j === 4) {
                $out['jobs']['warrior'] += $c;
            } elseif ($j === 1 || $j === 5) {
                $out['jobs']['assassin'] += $c;
            } elseif ($j === 2 || $j === 6) {
                $out['jobs']['sura'] += $c;
            } elseif ($j === 3 || $j === 7) {
                $out['jobs']['shaman'] += $c;
            } elseif ($j === 8) {
                $out['jobs']['wolfman'] += $c;
            }
        }

        return $this->response->setJSON($out);
    }
}
