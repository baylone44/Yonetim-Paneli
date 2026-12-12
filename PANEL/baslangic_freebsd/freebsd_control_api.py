#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Metin2 FreeBSD panel control API (LAN) — /usr/game duzeni.

Port 19501 — TOKEN panel Settings.php SERVER_CONTROL_TOKEN ile ayni olmali.

Sunucu duzeni (/usr/game):
  db/            -> ./db      (pid dosyasi: db/pid)
  auth/          -> ./game
  channelN/      -> ./game    (N = 1..4)
  channelN/core1 -> ./game
  game99/        -> ./game
Her dizinde run.sh / shut.sh (shut = touch .killscript; kill -HUP pid).

Uc noktalar (token: X-Control-Token header veya ?token=):
  GET /status
  GET /start?target=...    GET /stop?target=...    GET /restart?target=...
  GET /bakim?on=1|0        (auth durdur / baslat)
  GET /proto_gold?items=vnum:fiyat,...  (db/item_proto.txt gold = NPC fiyati)
  GET /proto_rows?vnums=..  POST /proto_apply {patches}  (panel Esyalar: item_proto.txt + item_names.txt; once yedek)
  GET /config_get                       (izinli CONFIG anahtarlari, core bazinda)
  GET /config_set?set=ANAHTAR=deger&set=...[&dry=1]  (tum oyun core'lari; once yedek)
  GET /sig_list  /sig_get?vnum=  /sig_search?q=      (sandik listesi / icerik / esya arama)
  POST /sig_save  {vnum, rev, group_type, rows}      (special_item_group.txt; once yedek)
  GET /map_list  /map_get?map=  /map_search?q=&kind=mob|metin|boss|npc|group|groupset   (harita spawn dosyalari)
  POST /map_add {map, kind, vnum, x, y, rx, ry, count, time_value, time_unit | npc: dir}
  POST /map_delete {map, file, rev, no, raw}         (regen/stone/boss/npc.txt; once yedek)
  POST /map_update {map, file, rev, no, raw, x, y, rx, ry, count, time_value, time_unit, dir, fixed}
  POST /map_bulk {map, kind, vnum, x1,y1,x2,y2, n, gap, dry, seed}   POST /map_copy {src, dst, files, x1..y2, dx, dy, dry}
  POST /map_undo {map}   POST /map_walk {map, points, snap}   (v2: geri al, kopyala, toplu, yurunebilirlik)
  GET /botchat_get  POST /botchat_save {rev, op, line, text}  (bot sohbet satirlari; once yedek)
  GET /konsept_yedek /konsept_liste /konsept_geri?id= /konsept_sil?id=  POST /konsept_special  (Oyun Yapisi & Drop Donusturucu; panel_konsept.py)
  GET /file_status  POST /file_put {name, content_b64}   (panel -> sunucu dosya yazici; beyaz liste + yedek; panel_files.py)
  Terminal: ayri servis 19502 (panel_terminal.py; control.conf TERMINAL=1, kontrol API ile birlikte otomatik acilir)
  GET /tunnel?port=P  /wz_ports  /wz_ping  /wz_pass_set?pass=..[&dry=1]   (Kurulum Sihirbazi V2; panel_wizard.py)
  GET /job_start /reboot_start /reboot_cancel /syserr /db_backup /db_backups /crash_ack
                                        (panel Anasayfa komuta merkezi; panel_ops.py)
  GET /otopilot_durum /otopilot_toggle?on=1|0 /otopilot_gecmis_temizle  (Otopilot Kurtarici: cokeni 5 sn icinde yeniden baslatir)
  GET /syserr_oku?target=&lines=&q=  /syserr_temizle?target=   (canli syserr merkezi; temizlemeden once arsivler)
Hedefler: all, game, db, auth, ch1..ch4, ch99, chN-core1, open1..open4, mysql(sadece durum)
  Virgulle birden fazla hedef verilebilir: ch2,ch3,auth
  all  = db + auth + kanallar + game99
  game = kanallar + game99 (db/auth'a dokunmaz)
Bellek korumasi: swap doluyken veya bos bellek yetmiyorsa yeni oyun core'u acilmaz
(db/auth ve yeniden baslatmada zaten acik olanlar haric). Ayar: panel_control/memory.json.
job_start&mem_force=1 korumayi o islem icin atlar.
Veri guvenligi: DB durdurulursa once acik oyun core'lari ve auth kapatilir; bir oyun core'u
kapanmazsa DB kapatilmaz. Oyun core'u baslatilirken DB kapaliysa once DB acilir.
"""
from __future__ import print_function

import json
import os
import re
import signal
import socket
import subprocess
import sys
import threading
import time
from http.server import BaseHTTPRequestHandler, HTTPServer
from socketserver import ThreadingMixIn
from urllib.parse import urlparse, parse_qs

try:  # panel Esya Yonetimi: item_proto.txt / item_names.txt esleme (ayni dizindeki panel_proto.py)
    import panel_proto
except Exception as _proto_error:
    panel_proto = None
    sys.stderr.write("panel_proto yuklenemedi: %s\n" % _proto_error)

try:  # panel Canavar Yonetimi: mob_proto.txt / mob_names.txt esleme (ayni dizindeki panel_mob.py)
    import panel_mob
except Exception as _mob_error:
    panel_mob = None
    sys.stderr.write("panel_mob yuklenemedi: %s\n" % _mob_error)

try:  # panel Sandik Icerikleri sayfasi (ayni dizindeki panel_sig.py)
    import panel_sig
except Exception as _sig_error:  # modul yoksa API'nin kalani calismaya devam eder
    panel_sig = None
    sys.stderr.write("panel_sig yuklenemedi: %s\n" % _sig_error)

try:  # panel Harita Yonetimi sayfasi (ayni dizindeki panel_map.py)
    import panel_map
except Exception as _map_error:  # modul yoksa API'nin kalani calismaya devam eder
    panel_map = None
    sys.stderr.write("panel_map yuklenemedi: %s\n" % _map_error)

try:  # panel Bot Oyuncu sayfasi: sohbet satirlari (ayni dizindeki panel_botchat.py)
    import panel_botchat
except Exception as _chat_error:  # modul yoksa API'nin kalani calismaya devam eder
    panel_botchat = None
    sys.stderr.write("panel_botchat yuklenemedi: %s\n" % _chat_error)

try:  # Kurulum Sihirbazi V2: /tunnel, /wz_ports, /wz_ping, /wz_pass_set (panel_wizard.py)
    import panel_wizard
except Exception as _wz_error:
    panel_wizard = None
    sys.stderr.write("panel_wizard yuklenemedi: %s\n" % _wz_error)

try:  # panel Bakim Komuta Merkezi: rebootsuz bakim modu (panel_bakim.py)
    import panel_bakim
except Exception as _bk_error:
    panel_bakim = None
    sys.stderr.write("panel_bakim yuklenemedi: %s\n" % _bk_error)

try:  # panel Anasayfa: arka plan isleri, guvenli reboot, syserr, yedek (ayni dizindeki panel_ops.py)
    import panel_ops
except Exception as _ops_error:  # modul yoksa API'nin kalani calismaya devam eder
    panel_ops = None
    sys.stderr.write("panel_ops yuklenemedi: %s\n" % _ops_error)

try:  # Otonom files kesfi, sifre esitleme, yedek/geri donus, bekci ve gece yedegi (ayni dizindeki files_kesif.py)
    import files_kesif
except Exception as _fk_error:
    files_kesif = None
    sys.stderr.write("files_kesif yuklenemedi: %s\n" % _fk_error)

try:  # panel Isinlanma Yuzugu sayfasi: quest yazma + qc (ayni dizindeki panel_tring.py)
    import panel_tring
except Exception as _tring_error:  # modul yoksa API'nin kalani calismaya devam eder
    panel_tring = None
    sys.stderr.write("panel_tring yuklenemedi: %s\n" % _tring_error)

try:  # panel -> sunucu dosya yazici: elle dosya yuklemeyi ortadan kaldirir (panel_files.py)
    import panel_files
except Exception as _files_error:
    panel_files = None
    sys.stderr.write("panel_files yuklenemedi: %s\n" % _files_error)

try:  # Battle Pass config + oyuncu ilerleme yoneticisi (panel_battlepass.py)
    import panel_battlepass
except Exception as _bp_error:
    panel_battlepass = None
    sys.stderr.write("panel_battlepass yuklenemedi: %s\n" % _bp_error)

try:  # panel FreeBSD Terminal: 19502 web terminal servisi (ayni dizindeki panel_terminal.py)
    import panel_terminal
except Exception as _term_error:
    panel_terminal = None
    sys.stderr.write("panel_terminal yuklenemedi: %s" % _term_error + chr(10))

try:  # Oyun Yapisi & Akilli Drop Donusturucu: CONFIG/special_item_group yedek + geri donus (panel_konsept.py)
    import panel_konsept
except Exception as _ks_error:
    panel_konsept = None
    sys.stderr.write("panel_konsept yuklenemedi: %s" % _ks_error + chr(10))

FILES_MAX_BODY = 3 * 1024 * 1024
BOTCHAT_MAX_BODY = 4 * 1024
SIG_MAX_BODY = 256 * 1024
MAP_MAX_BODY = 16 * 1024
TRING_MAX_BODY = 1024 * 1024

BIND = "0.0.0.0"
PORT = 19501
DEFAULT_TOKEN = "CHANGE_ME"
TOKEN = "CHANGE_ME"
GAME_DIR = "/usr/game"
TERMINAL_ENABLED = True      # control.conf: TERMINAL=1 (varsayilan acik) / 0
TERM_PORT = 19502            # control.conf: TERM_PORT
TERM_TOKEN = ""              # control.conf: TERM_TOKEN (bos = TOKEN)
HOST_IP = "127.0.0.1"
LD_LIB = "/usr/local/lib/gcc8"


def _load_local_conf():
    """control.conf (bu dosyanin yani; KEY=VALUE) varsa TOKEN/PORT/BIND/HOST_IP/GAME_DIR'i ezer.
    setup_vds.sh yazar; dosya yoksa yukaridaki varsayilanlar gecerlidir."""
    global TOKEN, PORT, BIND, HOST_IP, GAME_DIR, TERMINAL_ENABLED, TERM_PORT, TERM_TOKEN
    path = os.path.join(os.path.dirname(os.path.abspath(__file__)), "control.conf")
    try:
        with open(path, "r") as fh:
            for raw in fh:
                raw = raw.strip()
                if not raw or raw.startswith("#") or "=" not in raw:
                    continue
                key, val = raw.split("=", 1)
                key, val = key.strip().upper(), val.strip().strip('"').strip("'")
                if key == "TOKEN" and val:
                    TOKEN = val
                elif key == "PORT" and val.isdigit():
                    PORT = int(val)
                elif key == "BIND" and val:
                    BIND = val
                elif key == "HOST_IP" and val:
                    HOST_IP = val
                elif key == "GAME_DIR" and val:
                    GAME_DIR = val
                elif key == "TERMINAL":
                    TERMINAL_ENABLED = val.lower() not in ("0", "false", "off", "no", "hayir")
                elif key == "TERM_PORT" and val.isdigit():
                    TERM_PORT = int(val)
                elif key == "TERM_TOKEN" and val:
                    TERM_TOKEN = val
    except IOError:
        pass


_load_local_conf()
MAX_CH = 4

# Kapanirken (SIGHUP) cekirdeklerin kayit yapmasi icin beklenen sure
STOP_WAIT_SEC = 45
# Acilista pid dosyasi + dinlenen port icin beklenen sure
START_WAIT_SEC = 25
# Bellek korumasi: yeni core'un bellegi gorunsun diye sonraki kontrolden once bekleme
MEM_SETTLE_SEC = 4
# Oyun core'lari kapandiktan sonra DB'nin kayitlari alabilmesi icin bekleme
DB_FLUSH_SEC = 6
PROCSTAT = "/usr/bin/procstat"

ACTION_LOCK = threading.Lock()
EVENTS = []
EVENTS_MAX = 25


# ---------------------------------------------------------------- yardimcilar

def add_event(kind, message, target=None):
    EVENTS.append({"ts": int(time.time()), "kind": kind, "message": message, "target": target})
    del EVENTS[:-EVENTS_MAX]


def run(cmd, cwd=None, timeout=30):
    try:
        p = subprocess.Popen(cmd, cwd=cwd, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, shell=False)
        out, _ = p.communicate(timeout=timeout)
        return p.returncode, (out or b"").decode("latin-1", "replace")
    except Exception as e:
        return 1, str(e)


def read_pid(path):
    try:
        with open(path, "r") as f:
            return int(f.read().strip().split()[0])
    except Exception:
        return None


def pid_alive(pid):
    if not pid:
        return False
    try:
        os.kill(pid, 0)
        return True
    except OSError:
        return False


def read_config(path):
    out = {}
    try:
        with open(path, "r", errors="replace") as f:
            for line in f:
                m = re.match(r"^\s*([A-Z0-9_]+)\s*[:=]\s*(\S+)", line)
                if m and m.group(1) not in out:
                    out[m.group(1)] = m.group(2)
    except Exception:
        pass
    return out


# ---------------------------------------------------------------- duzen

def core_table():
    """Ad -> {dir, bin} . Sadece diskte var olanlar."""
    t = {}
    t["db"] = {"dir": os.path.join(GAME_DIR, "db"), "bin": "db"}
    t["auth"] = {"dir": os.path.join(GAME_DIR, "auth"), "bin": "game"}
    for i in range(1, MAX_CH + 1):
        t["ch%d-main" % i] = {"dir": os.path.join(GAME_DIR, "channel%d" % i), "bin": "game"}
        t["ch%d-core1" % i] = {"dir": os.path.join(GAME_DIR, "channel%d" % i, "core1"), "bin": "game"}
    t["ch99-core99"] = {"dir": os.path.join(GAME_DIR, "game99"), "bin": "game"}
    t = dict((k, v) for k, v in t.items() if os.path.isdir(v["dir"]))
    if files_kesif:  # standart disi duzen (ch1/, kanal1/ ...): kesfedilen cekirdekler eksik adlara eklenir
        try:
            for k, v in files_kesif.core_table_ek(GAME_DIR).items():
                if k not in t and os.path.isdir(v["dir"]):
                    t[k] = v
        except Exception:
            pass
    return t


def channel_cores(ch):
    """ch1 -> [ch1-main, ch1-core1] ; ch99 -> [ch99-core99]"""
    tbl = core_table()
    # main once, sonra core1.. (start.sh sirasi)
    return sorted((k for k in tbl if k.startswith(ch + "-")),
                  key=lambda k: (0 if k.endswith("-main") else 1, k))


_PID_VERIFIED = {}  # dizin -> bu dizinde calistigi dogrulanan pid


def pid_belongs(pid, d):
    """Bayat pid dosyasi korumasi: pid baska bir surece gectiyse 'acik' sayma / sinyal yollama."""
    if _PID_VERIFIED.get(d) == pid or not os.path.exists(PROCSTAT):
        return True
    _, out = run([PROCSTAT, "-f", str(pid)], timeout=5)
    for line in out.splitlines():
        cols = line.split()
        if len(cols) > 3 and cols[2] == "cwd":
            if cols[-1] != os.path.realpath(d):
                return False
            _PID_VERIFIED[d] = pid
            return True
    return True  # procstat okuyamadi: pid dosyasina guven


def core_pid(name):
    info = core_table().get(name)
    if not info:
        return None
    pid = read_pid(os.path.join(info["dir"], "pid"))
    if not pid_alive(pid):
        _PID_VERIFIED.pop(info["dir"], None)
        return None
    return pid if pid_belongs(pid, info["dir"]) else None


def listening_ports():
    """sockstat -> {pid: {port, ...}} ; calistirilamazsa None."""
    code, out = run(["/usr/bin/sockstat", "-4", "-l"], timeout=8)
    if code != 0:
        return None
    res = {}
    for line in out.splitlines()[1:]:
        cols = line.split()
        if len(cols) < 6:
            continue
        try:
            res.setdefault(int(cols[2]), set()).add(int(cols[5].rsplit(":", 1)[1]))
        except (IndexError, ValueError):
            continue
    return res


def local_ips():
    code, out = run(["/sbin/ifconfig", "-a"], timeout=5)
    return set(re.findall(r"\binet (\d+\.\d+\.\d+\.\d+)", out)) if code == 0 else set()


def core_port(name):
    info = core_table().get(name)
    if not info:
        return None
    if name == "db":
        cfg = read_config(os.path.join(info["dir"], "conf.txt"))
        p = cfg.get("BIND_PORT")
    else:
        cfg = read_config(os.path.join(info["dir"], "CONFIG"))
        p = cfg.get("PORT")
    try:
        return int(p) if p else None
    except ValueError:
        return None


def core_p2p_port(name):
    info = core_table().get(name)
    if not info or name == "db":
        return None
    p = read_config(os.path.join(info["dir"], "CONFIG")).get("P2P_PORT")
    try:
        return int(p) if p else None
    except ValueError:
        return None


# ---------------------------------------------------------------- sistem

def sysctl(name):
    code, out = run(["/sbin/sysctl", "-n", name], timeout=5)
    return out.strip() if code == 0 else ""


def fmt_bytes(n):
    n = float(n)
    for unit in ("B", "KB", "MB", "GB", "TB"):
        if n < 1024 or unit == "TB":
            return ("%.1f %s" % (n, unit)) if unit in ("GB", "TB") else ("%d %s" % (n, unit))
        n /= 1024.0


def fmt_uptime(sec):
    sec = int(sec)
    d, sec = divmod(sec, 86400)
    h, sec = divmod(sec, 3600)
    m, _ = divmod(sec, 60)
    if d:
        return "%dg %ds %ddk" % (d, h, m)
    return "%ds %ddk" % (h, m)


def system_info():
    info = {"ip": HOST_IP, "hostname": socket.gethostname()}
    try:
        bt = sysctl("kern.boottime")  # { sec = 1700000000, usec = 0 } ...
        m = re.search(r"sec\s*=\s*(\d+)", bt)
        if m:
            info["uptime"] = fmt_uptime(time.time() - int(m.group(1)))
    except Exception:
        pass
    try:
        info["load"] = ["%.2f" % x for x in os.getloadavg()]
    except Exception:
        pass
    try:
        page = int(sysctl("hw.pagesize") or 4096)
        total = int(sysctl("hw.physmem") or 0)
        free_pages = 0
        for k in ("vm.stats.vm.v_free_count", "vm.stats.vm.v_inactive_count", "vm.stats.vm.v_cache_count"):
            v = sysctl(k)
            if v.isdigit():
                free_pages += int(v)
        # ZFS onbellegi (ARC) gerektiginde geri verilir; "kullanilan" sayilmaz
        arc = sysctl("kstat.zfs.misc.arcstats.size")
        arc = int(arc) if arc.isdigit() else 0
        if total:
            used = max(0, total - free_pages * page - arc)
            info["ram"] = "%s / %s (%%%d)" % (fmt_bytes(used), fmt_bytes(total), round(used * 100.0 / total))
            info["ram_pct"] = round(used * 100.0 / total, 1)
            if arc:
                info["arc"] = fmt_bytes(arc)
    except Exception:
        pass
    try:
        info["cpu_pct"] = cpu_percent()
        info["ncpu"] = int(sysctl("hw.ncpu") or 1)
        code, out = run(["/usr/sbin/swapinfo", "-k"], timeout=5)
        rows = [l.split() for l in out.splitlines()[1:] if l.startswith("/dev/")]
        if code == 0 and rows:
            size, used_kb = sum(int(r[1]) for r in rows), sum(int(r[2]) for r in rows)
            if size:
                info["swap_pct"] = round(used_kb * 100.0 / size, 1)
    except Exception:
        pass
    try:
        st = os.statvfs(GAME_DIR)
        total = st.f_blocks * st.f_frsize
        free = st.f_bavail * st.f_frsize
        used = total - st.f_bfree * st.f_frsize
        if total:
            info["disk"] = "%s / %s (bos %s)" % (fmt_bytes(used), fmt_bytes(total), fmt_bytes(free))
            info["disk_pct"] = round(used * 100.0 / max(1, used + free), 1)
    except Exception:
        pass
    return info


_CPU = {"sample": None, "at": 0.0, "pct": None}
_CPU_LOCK = threading.Lock()


def cpu_percent():
    """kern.cp_time (user nice sys intr idle) farkindan toplam CPU kullanimi."""
    def sample():
        return [int(x) for x in sysctl("kern.cp_time").split()]

    with _CPU_LOCK:
        if _CPU["sample"] is not None and time.time() - _CPU["at"] < 1.0:
            return _CPU["pct"]
        if _CPU["sample"] is None or time.time() - _CPU["at"] > 30:
            _CPU["sample"] = sample()
            time.sleep(0.3)
        now = sample()
        delta = [b - a for a, b in zip(_CPU["sample"], now)]
        total = sum(delta)
        if len(delta) == 5 and total > 0:
            _CPU["pct"] = round(100.0 * (total - delta[4]) / total, 1)
        _CPU.update({"sample": now, "at": time.time()})
        return _CPU["pct"]


def online_by_channel():
    """Kanal public portlarina ESTABLISHED baglanti sayisi (sockstat)."""
    code, out = run(["/usr/bin/sockstat", "-4", "-c"], timeout=8)
    if code != 0:
        return None
    port_to_ch = {}
    for name in core_table():
        m = re.match(r"^(ch\d+)-", name)
        if not m:
            continue
        p = core_port(name)
        if p:
            port_to_ch[p] = m.group(1)
    counts = dict((ch, 0) for ch in set(port_to_ch.values()))
    for line in out.splitlines()[1:]:
        cols = line.split()
        if len(cols) < 6:
            continue
        local = cols[5]
        try:
            lport = int(local.rsplit(":", 1)[1])
        except (IndexError, ValueError):
            continue
        ch = port_to_ch.get(lport)
        if ch:
            counts[ch] += 1
    counts["total"] = sum(v for k, v in counts.items() if k != "total" and k != "ch99")
    return counts


def mysql_running():
    code, out = run(["/bin/pgrep", "-f", "mysqld|mariadbd"], timeout=5)
    return code == 0 and bool(out.strip())


# ---------------------------------------------------------------- durum

def status_all():
    tbl = core_table()
    items = []

    def crashed(name, running):
        return panel_ops.crashed(name, running) if panel_ops else False

    for name in ("db", "auth"):
        if name in tbl:
            pid = core_pid(name)
            items.append({"name": name, "pid": pid, "running": bool(pid), "port": core_port(name),
                          "crashed": crashed(name, bool(pid))})

    chans = sorted(set(re.match(r"^(ch\d+)-", k).group(1) for k in tbl if re.match(r"^ch\d+-", k)),
                   key=lambda x: (1 if x == "ch99" else 0, int(x[2:])))
    for ch in chans:
        cores = []
        for c in channel_cores(ch):
            pid = core_pid(c)
            cores.append({"name": c, "pid": pid, "running": bool(pid), "port": core_port(c),
                          "p2p_port": core_p2p_port(c), "crashed": crashed(c, bool(pid))})
        items.extend(cores)
        main = cores[0] if cores else {}
        items.append({
            "name": ch,
            "pid": None,
            "running": any(c["running"] for c in cores),
            "all_running": bool(cores) and all(c["running"] for c in cores),
            "port": main.get("port"),
            "p2p_port": main.get("p2p_port"),
            "cores": [c["name"] for c in cores],
        })

    items.append({"name": "mysql", "pid": None, "running": mysql_running(), "port": 3306})

    res = {"ok": True, "main": GAME_DIR, "services": items, "system": system_info(),
           "events": list(reversed(EVENTS)), "time": int(time.time()), "busy": ACTION_LOCK.locked()}
    if panel_ops:
        res["api_version"] = 2
        res["job"] = panel_ops.job_snapshot()
        res["memory"] = panel_ops.memory_status()
    onl = online_by_channel()
    if onl is not None:
        res["online_by_channel"] = onl
    return res


# ---------------------------------------------------------------- baslat / durdur

def ordered(names):
    """Baslatma sirasi: db, auth, ch1 (main, core1) .. ch99. Kapatma bunun tersidir."""
    def key(n):
        if n == "db":
            return (0, 0, 0)
        if n == "auth":
            return (1, 0, 0)
        m = re.match(r"^ch(\d+)-(main|core(\d+))$", n)
        if m:
            return (2, int(m.group(1)), 0 if m.group(2) == "main" else int(m.group(3)))
        return (3, 0, 0)
    return sorted(set(names), key=key)


def _quiet(msg, ok=True):
    pass


def start_problem(name, info):
    """Baslatmadan once bilinen engeller; sorun yoksa None."""
    d = info["dir"]
    binp = os.path.join(d, info["bin"])
    if not os.path.isfile(binp):
        return "binary yok: %s" % binp
    if name != "db":
        bind_ip = read_config(os.path.join(d, "CONFIG")).get("BIND_IP")
        ips = local_ips()
        if bind_ip and ips and bind_ip != "0.0.0.0" and bind_ip not in ips:
            return "CONFIG BIND_IP %s bu sunucuda tanimli degil (sunucu IP: %s). Duzeltin: %s/CONFIG" % (
                bind_ip, HOST_IP, d)
    wanted = set(p for p in (core_port(name), core_p2p_port(name)) if p)
    for pid, ports in (listening_ports() or {}).items():
        clash = wanted & ports
        if clash:
            return "port %s baska bir surec tarafindan kullaniliyor (pid %s)" % (sorted(clash)[0], pid)
    return None


def new_syserr(path, offset):
    """Bu acilis denemesinde yazilan son hata satirlari."""
    try:
        with open(path, "rb") as f:
            f.seek(0, os.SEEK_END)
            if f.tell() < offset:
                offset = 0
            f.seek(max(offset, f.tell() - 8192))
            text = f.read().decode("latin-1", "replace")
    except OSError:
        return "syserr okunamadi"
    lines = [l.split(" :: ", 1)[-1].strip() for l in text.splitlines() if l.startswith("SYSERR") and "pid_" not in l]
    return " / ".join(lines[-2:])[:300] if lines else "syserr'de yeni hata yok (stdout dosyasina bakin)"


def start_core(name):
    info = core_table().get(name)
    if not info:
        return False, "dizin yok: %s" % name
    pid = core_pid(name)
    if pid:
        return True, "zaten acik pid=%s" % pid
    problem = start_problem(name, info)
    if problem:
        return False, problem
    d = info["dir"]
    syserr = os.path.join(d, "syserr")
    offset = os.path.getsize(syserr) if os.path.isfile(syserr) else 0
    env = dict(os.environ)
    env["LD_LIBRARY_PATH"] = LD_LIB + (":" + env["LD_LIBRARY_PATH"] if env.get("LD_LIBRARY_PATH") else "")
    try:
        with open(os.devnull, "rb") as devnull_in, open(os.path.join(d, "stdout"), "ab") as out:
            proc = subprocess.Popen(["./" + info["bin"]], cwd=d, env=env, stdin=devnull_in, stdout=out,
                                    stderr=subprocess.STDOUT, start_new_session=True, close_fds=True)
    except Exception as e:
        return False, "baslatilamadi: %s" % e
    # Cekirdek kapaninca (durdurma veya cokme) surec hemen toplansin; yoksa zombi kalir ve
    # pid_alive onu acik sanir: durdurma zaman asimina duser, baslatma "zaten acik" der.
    threading.Thread(target=proc.wait, daemon=True).start()
    port = core_port(name)
    deadline = time.time() + START_WAIT_SEC
    while time.time() < deadline:
        time.sleep(0.5)
        pid = core_pid(name)
        if not pid:
            if proc.poll() is not None:
                break
            continue
        ports = listening_ports()
        if ports is None or not port or port in ports.get(pid, ()):
            time.sleep(1.5)  # portu acip hemen cokenleri yakala
            if core_pid(name):
                return True, "acildi pid=%s" % pid
            break
    pid = core_pid(name)
    if pid:
        return True, "acildi pid=%s (port %s henuz dinlenmiyor)" % (pid, port)
    return False, "surec acik kalmadi: %s" % new_syserr(syserr, offset)


def channel_unit(name):
    """ch3-main, ch3-core1 -> ch3 : bellek karari kanal butunu icin verilir."""
    return name.split("-", 1)[0]


def start_cores(names, progress=None, exempt=(), mem_force=False):
    """
    Verilen sirayla baslatir. DB acilamazsa kalanlar denenmez.
    Yeni oyun core'lari bellek korumasindan gecer; exempt (islemden once acik olanlar) gecmez.
    """
    progress = progress or _quiet
    results = []
    db_failed = False
    guard = panel_ops is not None and not mem_force
    decisions = {}  # kanal -> engel metni veya None
    started = []  # bu islemde yeni acilan oyun core'lari
    for index, n in enumerate(names):
        reason = None
        game = n not in ("db", "auth")
        if guard and game and not db_failed and n not in exempt and not core_pid(n):
            unit = channel_unit(n)
            if unit not in decisions:
                wanted = [x for x in names if channel_unit(x) == unit and x not in exempt and not core_pid(x)]
                owed = [x for x in names if x in exempt and not core_pid(x)]
                decisions[unit] = panel_ops.memory_block(wanted, owed, started)
            reason = decisions[unit]
        was_running = bool(core_pid(n))
        if db_failed:
            ok, msg = False, "DB acilamadigi icin atlandi"
        elif reason:
            ok, msg = False, reason
        else:
            progress("%s baslatiliyor..." % n)
            ok, msg = start_core(n)
            if ok and panel_ops:
                panel_ops.mark(n, True)
            if n == "db":
                db_failed = not ok
                if ok and "zaten" not in msg:
                    time.sleep(3)  # run.sh'deki gibi db'ye zaman tani
            if ok and game and not was_running:
                started.append(n)
                if guard and index + 1 < len(names):
                    time.sleep(MEM_SETTLE_SEC)
        progress("%s: %s" % (n, msg), ok)
        results.append({"name": n, "ok": ok, "output": msg})
    return results


def _tier(name):
    return 2 if name == "db" else (1 if name == "auth" else 0)


def stop_cores(names, progress=None):
    """
    Guvenli kapatma: once oyun core'lari (hep birlikte), sonra auth, en son DB.
    shut.sh ile ayni: .killscript + SIGHUP (oyuncu kayitlari icin nazik kapanis).
    """
    progress = progress or _quiet
    results = []
    failed = False
    stopped_any = False

    def done(name, ok, msg):
        progress("%s: %s" % (name, msg), ok)
        results.append({"name": name, "ok": ok, "output": msg})

    for tier in (0, 1, 2):
        group = [n for n in reversed(ordered(names)) if _tier(n) == tier]
        if not group:
            continue
        if tier == 2 and core_pid("db"):
            others = [n for n in core_table() if n != "db" and core_pid(n)]
            if failed or others:
                done("db", False, "veri guvenligi: %s hala acik, DB kapatilmadi" % (", ".join(ordered(others)) or "bir surec"))
                continue
            if stopped_any:
                progress("DB kayitlari alsin diye %d sn bekleniyor" % DB_FLUSH_SEC)
                time.sleep(DB_FLUSH_SEC)
        waiting = {}
        for n in group:
            info = core_table().get(n)
            pid = core_pid(n)
            if panel_ops:
                panel_ops.mark(n, False)
            if not info or not pid:
                done(n, True, "zaten kapali")
                continue
            try:
                with open(os.path.join(info["dir"], ".killscript"), "a"):
                    os.utime(os.path.join(info["dir"], ".killscript"), None)
            except Exception:
                pass
            try:
                os.kill(pid, signal.SIGHUP)
                waiting[n] = pid
                progress("%s kapatiliyor (pid %s)..." % (n, pid))
            except OSError as e:
                failed = True
                done(n, False, "kill: %s" % e)
        deadline = time.time() + STOP_WAIT_SEC
        while waiting and time.time() < deadline:
            time.sleep(0.5)
            for n, pid in list(waiting.items()):
                if not pid_alive(pid):
                    del waiting[n]
                    stopped_any = True
                    done(n, True, "kapandi pid=%s" % pid)
        for n, pid in waiting.items():
            failed = True
            done(n, False, "pid=%s %ds icinde kapanmadi (SIGKILL atilmadi, elle kontrol et)" % (pid, STOP_WAIT_SEC))
    return results


def expand_one(target):
    tbl = core_table()
    chans = ["ch%d" % i for i in range(1, MAX_CH + 1)]
    if target == "all":
        names = ["db", "auth"]
        for ch in chans:
            names += channel_cores(ch)
        names += channel_cores("ch99")
    elif target == "game":
        names = []
        for ch in chans:
            names += channel_cores(ch)
        names += channel_cores("ch99")
    elif target in ("db", "auth"):
        names = [target]
    elif re.match(r"^open\d+$", target):
        n = max(1, min(MAX_CH, int(target[4:])))
        names = ["db", "auth"]
        for i in range(1, n + 1):
            names += channel_cores("ch%d" % i)
        names += channel_cores("ch99")
    elif re.match(r"^ch\d+$", target):
        names = channel_cores(target)
    elif target in tbl:
        names = [target]
    else:
        return None
    return [n for n in names if n in tbl]


def expand(target):
    """Hedefi (virgulle birden fazla olabilir) baslatma sirasinda core listesine cevirir."""
    parts = [p.strip() for p in target.lower().split(",") if p.strip()]
    if not parts:
        return None
    names = []
    for part in parts:
        found = expand_one(part)
        if found is None:
            return None
        names += found
    return ordered(names)


def with_dependents(names):
    """DB kapatilacaksa acik olan her sey de (once) kapatilmali."""
    if "db" not in names:
        return names
    return ordered(list(names) + [n for n in core_table() if core_pid(n)])


def action_start(target, progress=None, mem_force=False):
    names = expand(target)
    if names is None:
        return {"ok": False, "error": "bad target"}
    if not names:
        return {"ok": False, "error": "no cores for %s" % target}
    if "db" not in names and "db" in core_table() and not core_pid("db"):
        names = ["db"] + names
    results = start_cores(names, progress, mem_force=mem_force)
    ok = all(r["ok"] for r in results)
    add_event("start", "Baslat %s %s" % (target, "OK" if ok else "HATA"), target)
    return {"ok": ok, "target": target, "results": results}


def action_stop(target, progress=None):
    names = expand(target)
    if names is None:
        return {"ok": False, "error": "bad target"}
    if not names:
        return {"ok": True, "target": target, "results": [], "note": "no cores"}
    results = stop_cores(with_dependents(names), progress)
    ok = all(r["ok"] for r in results)
    add_event("stop", "Durdur %s %s" % (target, "OK" if ok else "HATA"), target)
    return {"ok": ok, "target": target, "results": results}


def action_restart(target, progress=None, mem_force=False):
    names = expand(target)
    if names is None:
        return {"ok": False, "error": "bad target"}
    if not names:
        return {"ok": False, "error": "no cores for %s" % target}
    # DB yeniden baslatilirken birlikte kapanan core'lar sonra geri acilir
    was_up = [n for n in with_dependents(names) if core_pid(n)]
    st_results = stop_cores(was_up, progress)
    st = {"ok": all(r["ok"] for r in st_results), "target": target, "results": st_results}
    time.sleep(1.5)
    again = ordered(names + was_up)
    if "db" not in again and "db" in core_table() and not core_pid("db"):
        again = ["db"] + again
    # zaten acik olanlar geri acilirken bellek korumasi kanali kapali birakmasin
    sa_results = start_cores(again, progress, exempt=was_up, mem_force=mem_force)
    sa = {"ok": all(r["ok"] for r in sa_results), "target": target, "results": sa_results}
    ok = st["ok"] and sa["ok"]
    add_event("restart", "Yeniden baslat %s %s" % (target, "OK" if ok else "HATA"), target)
    return {"ok": ok, "stop": st, "start": sa}


def action_bakim(on):
    if on:
        r = action_stop("auth")
        add_event("bakim", "Bakim ACIK (auth kapatildi)", "auth")
    else:
        r = action_start("auth")
        add_event("bakim", "Bakim KAPALI (auth acildi)", "auth")
    r["bakim"] = bool(on)
    return r


# ---------------------------------------------------------------- NPC fiyat (item_proto.txt gold)

# DB TXT_STARTUP=1: item_proto txt'den okunur, RELOAD p de txt'yi yeniden okur.
# NPC satis fiyati = item_proto gold (sutun 10, index 9) * adet  (game/src/shop.cpp)
ITEM_PROTO_TXT = os.path.join(GAME_DIR, "db", "item_proto.txt")
GOLD_COL = 9


def parse_price_items(raw):
    """'11:500,19:1200' -> {11: 500, 19: 1200}"""
    out = {}
    for part in (raw or "").split(","):
        part = part.strip()
        if not part:
            continue
        m = re.match(r"^(\d{1,10}):(\d{1,12})$", part)
        if not m:
            raise ValueError("bad item: %s" % part)
        out[int(m.group(1))] = int(m.group(2))
    if not out:
        raise ValueError("items bos")
    if len(out) > 500:
        raise ValueError("cok fazla item")
    return out


def action_proto_gold(items):
    """item_proto.txt icinde verilen vnum'larin gold degerini yazar (atomik)."""
    path = ITEM_PROTO_TXT
    with open(path, "rb") as f:
        data = f.read()
    lines = data.split(b"\n")
    todo = dict(items)
    applied, unchanged, ranged = {}, [], []
    for idx in range(1, len(lines)):
        ln = lines[idx]
        if not ln:
            continue
        cols = ln.split(b"\t")
        key = cols[0].strip()
        if b"~" in key:
            try:
                a, b = [int(x) for x in key.split(b"~", 1)]
            except ValueError:
                continue
            for v in list(todo):
                if a <= v <= b:
                    ranged.append(v)
                    del todo[v]
            continue
        try:
            vnum = int(key)
        except ValueError:
            continue
        if vnum not in todo or len(cols) <= GOLD_COL:
            continue
        new = str(todo.pop(vnum)).encode()
        if cols[GOLD_COL].strip() == new:
            unchanged.append(vnum)
            continue
        old = cols[GOLD_COL].decode("latin-1", "replace")
        cols[GOLD_COL] = new
        lines[idx] = b"\t".join(cols)
        applied[vnum] = {"old": old, "new": int(new)}
    if applied:
        bak_orig = path + ".bak_panel_orig"
        if not os.path.exists(bak_orig):
            with open(bak_orig, "wb") as f:
                f.write(data)
        with open(path + ".bak_panel_last", "wb") as f:
            f.write(data)
        tmp = path + ".panel_tmp"
        with open(tmp, "wb") as f:
            f.write(b"\n".join(lines))
        st = os.stat(path)
        os.chmod(tmp, st.st_mode & 0o7777)
        os.replace(tmp, path)
    add_event("proto", "item_proto gold: %d degisti" % len(applied), None)
    return {
        "ok": not ranged and not todo,
        "applied": applied,
        "unchanged": unchanged,
        "range_rows_skipped": sorted(ranged),
        "not_found": sorted(todo),
    }


# ---------------------------------------------------------------- CONFIG ayarlari (panel Genel Ayarlar)

# Yalnizca asagidaki anahtarlar okunur / yazilir. Hepsi game/src/config.cpp tarafindan
# okunan gercek ayarlardir; sifre / SQL / port satirlarina API uzerinden erisilemez.
# CONFIG yalnizca acilista okunur: degisiklik icin ilgili core yeniden baslatilmalidir.
#   (tur, en_az, en_cok)
CONFIG_KEYS = {
    "MAX_LEVEL": ("int", 1, 120),  # PLAYER_MAX_LEVEL_CONST = 120
    "PK_PROTECT_LEVEL": ("int", 0, 120),
    "mark_min_level": ("int", 0, 20),  # GUILD_MAX_LEVEL = 20
    "user_limit": ("int", 0, 32768),  # 0 = sinirsiz
    "CHANNEL_BUSY_MAX": ("int", 1, 100000),
    "CHANNEL_FULL_MAX": ("int", 1, 100000),
    "VIEW_RANGE": ("int", 3000, 50000),
    "pc_max_movement_speed": ("int", 100, 2000),
    "mob_max_movement_speed": ("int", 100, 2000),
    "empire_whisper": ("bool", 0, 1),
    "block_char_creation": ("bool", 0, 1),
    "CHECK_MULTIHACK": ("bool", 0, 1),
    "MALL_URL": ("url", 1, 180),
}
CONFIG_BACKUP_DIR = "/root/panel_backups/config"
MALL_URL_RE = re.compile(r"^[A-Za-z0-9](?:[A-Za-z0-9.\-]*[A-Za-z0-9])?(?::\d{1,5})?(?:/[A-Za-z0-9._~\-/]*)?$")


def config_cores():
    """CONFIG dosyasi olan oyun core'lari (db ve auth haric): goreli dizin -> dosya yolu."""
    out = []
    for name, info in core_table().items():
        if name in ("db", "auth"):
            continue
        path = os.path.join(info["dir"], "CONFIG")
        if os.path.isfile(path):
            out.append((os.path.relpath(info["dir"], GAME_DIR).replace(os.sep, "/"), path))
    return sorted(out)


def config_line_key(line):
    """libthecore parse_token ile ayni: ':' oncesi, bosluklar atilmis, kucuk harf."""
    if b":" not in line:
        return None
    return b"".join(line.split(b":", 1)[0].split()).lower().decode("latin-1")


def config_values(data):
    """Dosya icerigindeki izinli anahtarlarin degerleri. Ayni anahtar tekrarlanirsa sonuncusu gecerli."""
    wanted = dict((k.lower(), k) for k in CONFIG_KEYS)
    out = dict((k, None) for k in CONFIG_KEYS)
    for line in data.split(b"\n"):
        key = wanted.get(config_line_key(line))
        if key:
            out[key] = line.split(b":", 1)[1].decode("latin-1").strip()
    return out


def action_config_get():
    cores = config_cores()
    values = dict((k, {}) for k in CONFIG_KEYS)
    for core, path in cores:
        with open(path, "rb") as f:
            found = config_values(f.read())
        for k, v in found.items():
            values[k][core] = v
    return {"ok": True, "cores": [c for c, _ in cores], "values": values}


def parse_config_sets(raw):
    """['MAX_LEVEL=120', ...] -> {'MAX_LEVEL': '120'} ; gecersiz girdide ValueError."""
    out = {}
    for item in raw or []:
        if "=" not in item:
            raise ValueError("bicim hatali: %s" % item[:40])
        key, value = item.split("=", 1)
        if key not in CONFIG_KEYS:
            raise ValueError("izinsiz anahtar: %s" % key[:40])
        if key in out:
            raise ValueError("anahtar tekrarli: %s" % key)
        kind, lo, hi = CONFIG_KEYS[key]
        if kind == "url":
            if not (lo <= len(value) <= hi) or not MALL_URL_RE.fullmatch(value):
                raise ValueError("%s gecersiz (http:// olmadan alanadi/yol yazin)" % key)
        else:
            if not re.fullmatch(r"[0-9]{1,10}", value) or not (lo <= int(value) <= hi):
                raise ValueError("%s %d-%d araliginda tam sayi olmali" % (key, lo, hi))
            value = str(int(value))
        out[key] = value
    if not out:
        raise ValueError("degisiklik yok")
    return out


def config_apply(data, sets):
    """Yeni dosya icerigi. Var olan satirin anahtar yazimi korunur, olmayan anahtar sona eklenir."""
    eol = b"\r\n" if b"\r\n" in data else b"\n"
    wanted = dict((k.lower(), k) for k in sets)
    found = set()
    lines = data.split(b"\n")
    for i, line in enumerate(lines):
        key = wanted.get(config_line_key(line))
        if not key:
            continue
        found.add(key)
        if line.split(b":", 1)[1].decode("latin-1").strip() == sets[key]:
            continue
        cr = b"\r" if line.endswith(b"\r") else b""
        # parse_token ':' sonrasindaki tek karakteri atlar: "ANAHTAR: deger" bicimi sart
        lines[i] = line.split(b":", 1)[0] + b": " + sets[key].encode("ascii") + cr
    out = b"\n".join(lines)
    missing = [k for k in sorted(sets) if k not in found]
    if missing:
        if out and not out.endswith(b"\n"):
            out += eol
        for k in missing:
            out += ("%s: %s" % (k, sets[k])).encode("ascii") + eol
    return out


def write_atomic(path, data):
    st = os.stat(path)
    tmp = path + ".panel_tmp"
    with open(tmp, "wb") as f:
        f.write(data)
        f.flush()
        os.fsync(f.fileno())
    os.chmod(tmp, st.st_mode & 0o7777)
    if hasattr(os, "chown"):
        os.chown(tmp, st.st_uid, st.st_gid)
    os.replace(tmp, path)


def action_config_set(sets, dry=False):
    """Verilen anahtarlari tum oyun core'larinin CONFIG dosyasina yazar (once yedekler)."""
    cores = config_cores()
    if not cores:
        return {"ok": False, "error": "CONFIG bulunamadi"}
    plan = []  # (core, path, eski, yeni)
    changed = {}
    for core, path in cores:
        with open(path, "rb") as f:
            old = f.read()
        before = config_values(old)
        diff = [k for k in sets if before[k] != sets[k]]
        if not diff:
            continue
        for k in diff:
            changed.setdefault(k, {})[core] = {"old": before[k], "new": sets[k]}
        plan.append((core, path, old, config_apply(old, dict((k, sets[k]) for k in diff))))

    res = {"ok": True, "dry": bool(dry), "changed": changed, "files": [p[0] for p in plan], "backup": None}
    if dry or not plan:
        return res

    # Once butun yedekler; biri alinamazsa hicbir dosyaya dokunulmaz.
    stamp = "%s_%03d" % (time.strftime("%Y%m%d_%H%M%S"), int(time.time() * 1000) % 1000)
    backup = os.path.join(CONFIG_BACKUP_DIR, stamp)
    for core, path, old, new in plan:
        target = os.path.join(backup, core)
        os.makedirs(target, mode=0o700, exist_ok=True)
        with open(os.path.join(target, "CONFIG"), "wb") as f:
            f.write(old)
    os.chmod(backup, 0o700)  # CONFIG icinde sifre var

    done = []
    try:
        for core, path, old, new in plan:
            write_atomic(path, new)
            done.append((path, old))
    except Exception as e:
        failed = []
        for path, old in done:
            try:
                write_atomic(path, old)
            except Exception:
                failed.append(path)
        msg = "yazilamadi: %s" % e
        if failed:
            msg += " ; geri alinamayan: %s ; yedek: %s" % (", ".join(failed), backup)
        add_event("config", "CONFIG yazma HATA", None)
        return {"ok": False, "error": msg, "backup": backup}

    res["backup"] = backup
    add_event("config", "CONFIG: %s (%d dosya)" % (", ".join(sorted(changed)), len(plan)), None)
    return res


# ---------------------------------------------------------------- HTTP

# ---------------------------------------------------------------- Otopilot Kurtarici + canli syserr merkezi
# Panel "Otopilot & Hata Merkezi": acikken 10 sn'de bir yoneticinin actigi cekirdekleri denetler.
# Panelden "Durdur" yapilmadan kapanan (cokan) cekirdegin syserr son 15 satiri gecmise yazilir ve
# cekirdek 5 sn icinde yeniden baslatilir. Durum: panel_control/otopilot.json
#   GET /otopilot_durum[?limit=N]   GET /otopilot_toggle?on=1|0   GET /otopilot_gecmis_temizle
#   GET /syserr_oku?target=all|ch1|ch1-main|auth..&lines=200&q=metin   GET /syserr_temizle?target=all|ch1|..

OTOPILOT_ACTIONS = ("otopilot_durum", "otopilot_toggle", "otopilot_gecmis_temizle", "syserr_oku", "syserr_temizle")
OTO_INTERVAL = 10          # denetim araligi (sn)
OTO_RESTART_DELAY = 5      # cokme goruldukten sonra yeniden baslatmadan once bekleme (sn)
OTO_MAX_TRIES = 3          # OTO_WINDOW icinde ayni cekirdek icin en fazla bu kadar deneme (cokme dongusu korumasi)
OTO_WINDOW = 600
OTO_HISTORY_MAX = 100
OTO_TAIL_LINES = 15
SYSERR_ARCHIVE_DIR = "/root/panel_backups/syserr"

OTO_LOCK = threading.Lock()
OTO = {"enabled": False, "history": [], "seq": 0, "last_tick": 0, "started": 0}
OTO_SEEN = set()           # bu surecte acik gorulen cekirdekler (yalniz izlenirken cokenler kurtarilir)
OTO_TRIES = {}             # cekirdek -> [deneme zamanlari]
OTO_GAVE_UP = set()
_OTO_THREAD = {"t": None}


def _oto_file():
    return os.path.join(GAME_DIR, "panel_control", "otopilot.json")


def _oto_load():
    try:
        with open(_oto_file(), "r") as f:
            data = json.load(f)
        OTO["enabled"] = bool(data.get("enabled"))
        OTO["history"] = list(data.get("history", []))[-OTO_HISTORY_MAX:]
        OTO["seq"] = int(data.get("seq", len(OTO["history"])))
    except Exception:
        pass


def _oto_save():
    try:
        tmp = _oto_file() + ".tmp"
        with open(tmp, "w") as f:
            json.dump({"enabled": OTO["enabled"], "history": OTO["history"][-OTO_HISTORY_MAX:], "seq": OTO["seq"]},
                      f, ensure_ascii=False)
        os.replace(tmp, _oto_file())
    except Exception:
        pass


def syserr_tail_lines(path, count, limit=262144):
    """syserr dosyasinin son `count` satiri (bos satirlar atlanir); okunamazsa None."""
    try:
        with open(path, "rb") as f:
            f.seek(0, os.SEEK_END)
            size = f.tell()
            f.seek(max(0, size - limit))
            data = f.read()
    except OSError:
        return None
    lines = [l.rstrip("\r") for l in data.decode("cp1254", "replace").split("\n") if l.strip()]
    return lines[-count:]


def _oto_core_syserr(name, count=OTO_TAIL_LINES):
    info = core_table().get(name)
    if not info:
        return []
    return syserr_tail_lines(os.path.join(info["dir"], "syserr"), count) or []


def _oto_event(entry):
    OTO["history"].append(entry)
    del OTO["history"][:-OTO_HISTORY_MAX]
    _oto_save()


def _oto_next_id():
    OTO["seq"] += 1
    return OTO["seq"]


def _oto_busy():
    """Yonetici islemi (baslat/durdur/reboot/is) suruyorsa otopilot karismaz."""
    if ACTION_LOCK.locked():
        return True
    return bool(panel_ops is not None and panel_ops.job_active())


def _oto_watched():
    """Izlenecek cekirdekler: panelden/yonetici tarafindan acik tutulan oyun cekirdekleri (db haric)."""
    if panel_ops is None:
        return []
    with panel_ops.STATE_LOCK:
        expected = set(panel_ops.STATE_UP)
    return [n for n in ordered(core_table()) if n != "db" and n in expected]


def _oto_recover(name, entry):
    """Cokmus cekirdegi bekleme sonrasi yeniden baslatir; sonucu entry'ye isler."""
    time.sleep(OTO_RESTART_DELAY)
    if core_pid(name):
        entry.update({"restart_ts": int(time.time()), "ok": True, "status": "kendiliginden_acildi",
                      "msg": "Beklerken baska bir islem cekirdegi acti"})
        return
    now = time.time()
    tries = [t for t in OTO_TRIES.get(name, []) if now - t < OTO_WINDOW]
    if len(tries) >= OTO_MAX_TRIES:
        OTO_TRIES[name] = tries
        entry.update({"restart_ts": 0, "ok": False, "status": "vazgecildi",
                      "msg": "%d dk icinde %d kez kurtarildi, cokme dongusu: syserr incelenmeli, otomatik acilmayacak" % (
                          OTO_WINDOW // 60, OTO_MAX_TRIES)})
        OTO_GAVE_UP.add(name)
        return
    if "db" in core_table() and not core_pid("db"):
        entry.update({"restart_ts": 0, "ok": False, "status": "basarisiz",
                      "msg": "DB kapali oldugu icin oyun cekirdegi acilamadi (DB elle acilmali)"})
        return
    if not ACTION_LOCK.acquire(timeout=3):
        entry.update({"restart_ts": 0, "ok": False, "status": "ertelendi",
                      "msg": "Baska bir yonetici islemi surdugu icin sonraki denetimde denenecek"})
        OTO_SEEN.add(name)   # bir sonraki turda yeniden "coktu" olarak ele alinsin
        return
    try:
        tries.append(now)
        OTO_TRIES[name] = tries
        res = start_cores([name], None, exempt=(name,))
    finally:
        ACTION_LOCK.release()
    ok = bool(res and res[0]["ok"])
    msg = res[0]["output"] if res else "sonuc yok"
    entry.update({"restart_ts": int(time.time()), "ok": ok,
                  "status": "yeniden_baslatildi" if ok else "basarisiz", "msg": msg})
    if ok:
        OTO_GAVE_UP.discard(name)
    add_event("otopilot", "Otopilot %s: %s" % (name, "yeniden baslatildi" if ok else "baslatilamadi: " + msg[:120]), name)


def _oto_tick():
    OTO["last_tick"] = int(time.time())
    if _oto_busy():
        return
    watched = _oto_watched()
    for n in list(OTO_SEEN):
        if n not in watched:
            OTO_SEEN.discard(n)          # yonetici durdurdu (veya artik izlenmiyor)
    for name in watched:
        if core_pid(name):
            OTO_SEEN.add(name)
            OTO_GAVE_UP.discard(name)     # elle (veya baska yoldan) acildi: "vazgecildi" isareti kalmasin
            continue
        if name not in OTO_SEEN:
            continue                      # bu surecte hic acik gorulmedi: otopilot acilmadan once kapaliydi
        OTO_SEEN.discard(name)
        if _oto_busy():
            return
        entry = {"id": _oto_next_id(), "core": name, "kanal": channel_unit(name), "crash_ts": int(time.time()),
                 "restart_ts": 0, "ok": None, "status": "kurtariliyor", "msg": "",
                 "syserr": _oto_core_syserr(name)}
        with OTO_LOCK:
            _oto_event(entry)
        add_event("otopilot", "Otopilot: %s coktu, %d sn icinde yeniden baslatilacak" % (name, OTO_RESTART_DELAY), name)
        try:
            _oto_recover(name, entry)
        except Exception as e:
            entry.update({"ok": False, "status": "basarisiz", "msg": "otopilot hatasi: %s" % e})
        with OTO_LOCK:
            _oto_save()


def _oto_loop():
    # API acilirken cekirdeklerin durumu otursun diye kisa bekleme
    time.sleep(OTO_INTERVAL)
    while True:
        try:
            if OTO["enabled"]:
                _oto_tick()
        except Exception as e:
            sys.stderr.write("otopilot hata: %s\n" % e)
        time.sleep(OTO_INTERVAL)


def otopilot_start():
    _oto_load()
    OTO["started"] = int(time.time())
    t = threading.Thread(target=_oto_loop, name="otopilot", daemon=True)
    t.start()
    _OTO_THREAD["t"] = t


def otopilot_durum(limit=30):
    watched = _oto_watched()
    now = time.time()
    rows = []
    for n in ordered(core_table()):
        if n == "db":
            continue
        rows.append({"name": n, "kanal": channel_unit(n), "running": bool(core_pid(n)), "watched": n in watched,
                     "gave_up": n in OTO_GAVE_UP,
                     "tries": len([t for t in OTO_TRIES.get(n, []) if now - t < OTO_WINDOW])})
    hist = list(OTO["history"])
    return {"ok": True, "enabled": OTO["enabled"], "alive": bool(_OTO_THREAD["t"] and _OTO_THREAD["t"].is_alive()),
            "interval": OTO_INTERVAL, "delay": OTO_RESTART_DELAY, "max_tries": OTO_MAX_TRIES,
            "window_min": OTO_WINDOW // 60, "last_tick": OTO["last_tick"], "now": int(now),
            "busy": _oto_busy(), "cores": rows, "channels": sorted(set(r["kanal"] for r in rows)),
            "total": len(hist), "recovered": len([h for h in hist if h.get("ok")]),
            "failed": len([h for h in hist if h.get("ok") is False]),
            "history": list(reversed(hist))[:limit]}


# -- syserr cozumleyici: bilinen hata kaliplari -> Turkce aciklama + oneri
SYSERR_HINTS = (
    (re.compile(r"(?i)address already in use|socket_bind|bind.*fail"),
     "Port baska bir surec tarafindan kullaniliyor.", "Eski core hala acik olabilir; panelden kanali durdurup tekrar baslatin veya sockstat -l ile portu kullanani bulun."),
    (re.compile(r"(?i)assign requested address|bind_ip"),
     "CONFIG BIND_IP bu sunucuda tanimli degil.", "Kanal dizinindeki CONFIG dosyasinda BIND_IP degerini sunucu IP'si (veya 0.0.0.0) yapin."),
    (re.compile(r"(?i)can't connect to mysql|server has gone away|lost connection|too many connections|mysql.*(error|fail)"),
     "MySQL/DB baglanti sorunu.", "mysql-server ve db sureci acik mi, sifre ve kullanici dogru mu kontrol edin; gerekirse db'yi yeniden baslatin."),
    (re.compile(r"(?i)access denied"),
     "Veritabani kullanici/sifre reddedildi.", "Panel > Ayarlar > Tasima'dan sifre esitlemeyi calistirin; db/conf.txt ve CONFIG sifrelerini kontrol edin."),
    (re.compile(r"(?i)connection refused|connect.*db|cannot connect|can't connect"),
     "DB veya auth sureci yanit vermiyor.", "Once db, sonra auth ve kanallar acilmali; db'nin dinledigi portu kontrol edin."),
    (re.compile(r"(?i)segmentation|sigsegv|signal 11|core dump|bus error|sigbus"),
     "Cekirdek bellek hatasiyla coktu (segfault).", "Cokmeden hemen onceki satirlara ve *.core dosyasina bakin; son yaptiginiz quest/proto/binary degisikligini geri alin."),
    (re.compile(r"(?i)out of memory|bad_alloc|cannot allocate|swap"),
     "Bellek yetersiz.", "Bos RAM/swap azalmis; kanal sayisini azaltin veya sunucu RAM'ini artirin."),
    (re.compile(r"(?i)quest.*(error|fail|syntax)|lua|\.quest|\.qc"),
     "Quest dosyasinda hata.", "Hatali .quest dosyasini duzeltip quest derlemesini (qc) yeniden calistirin."),
    (re.compile(r"(?i)cannot open|no such file|can't open|file not found|failed to load|load.*fail"),
     "Gerekli dosya bulunamadi veya yuklenemedi.", "Belirtilen dosya yolunu, izinleri ve proto/locale dosyalarini kontrol edin."),
    (re.compile(r"(?i)proto|item_proto|mob_proto|locale"),
     "Proto/locale dosyasi uyumsuzlugu.", "item_proto/mob_proto sutun sayisi ve db ile game'in ayni proto'yu kullandigini dogrulayin."),
    (re.compile(r"(?i)hupsig|pid_init|pid_deinit"),
     "Normal kapanma/acilis kaydi.", "Islem gerekmez."),
    (re.compile(r"(?i)assert|fatal|crash"),
     "Kritik bir kosul ihlali.", "Satirdan once/sonra gelen kayitlarla birlikte inceleyin; tekrarliyorsa son degisikligi geri alin."),
)


def syserr_cozum(msg):
    for rx, aciklama, oneri in SYSERR_HINTS:
        if rx.search(msg):
            return {"aciklama": aciklama, "oneri": oneri}
    return None


def _syserr_severity(msg):
    if panel_ops and panel_ops.SYSERR_CRITICAL.search(msg):
        return "crit"
    if re.search(r"(?i)error|fail|cannot|invalid|warn|not found|missing", msg):
        return "warn"
    return "info"


def syserr_oku(target, count, query):
    names = expand(target) if target else expand("all")
    if names is None:
        return 400, {"ok": False, "error": "gecersiz hedef"}
    count = max(10, min(500, count))
    q = (query or "").lower()
    cores = []
    sums = {"crit": 0, "warn": 0, "info": 0}
    for name in names:
        info = core_table().get(name)
        if not info:
            continue
        path = os.path.join(info["dir"], "syserr")
        lines = syserr_tail_lines(path, count * 4 if q else count)
        row = {"core": name, "kanal": channel_unit(name), "running": bool(core_pid(name)),
               "size": 0, "mtime": 0, "lines": [], "ozet": []}
        try:
            st = os.stat(path)
            row["size"], row["mtime"] = st.st_size, int(st.st_mtime)
        except OSError:
            row["error"] = "syserr yok/okunamadi"
        groups = {}
        for ln in (lines or []):
            m = re.match(r"^SYSERR: (\w{3}\s+\d+ \d\d:\d\d:\d\d)(?:\.\d+)? :: (.*)$", ln)
            when, msg = (m.group(1), m.group(2).strip()) if m else ("", ln.strip())
            if q and q not in ln.lower():
                continue
            sev = _syserr_severity(msg)
            row["lines"].append({"t": when, "msg": msg[:400], "sev": sev})
            key = re.sub(r"\d+", "#", msg)[:140]
            g = groups.setdefault(key, {"count": 0, "msg": msg[:240], "sev": sev, "time": when,
                                        "cozum": syserr_cozum(msg)})
            g["count"] += 1
            g["time"] = when
            sums[sev] += 1
        row["lines"] = row["lines"][-count:]
        row["ozet"] = sorted(groups.values(), key=lambda g: ({"crit": 0, "warn": 1, "info": 2}[g["sev"]], -g["count"]))[:12]
        cores.append(row)
    return 200, {"ok": True, "time": int(time.time()), "target": target or "all", "count": count,
                 "toplam": sums, "cores": cores}


def syserr_temizle(target):
    """Secilen cekirdek(ler)in syserr dosyasini arsivleyip sifirlar (inode korunur, calisan core yazmaya devam eder)."""
    names = expand(target or "all")
    if names is None:
        return 400, {"ok": False, "error": "gecersiz hedef"}
    import shutil
    try:
        os.makedirs(SYSERR_ARCHIVE_DIR, mode=0o700, exist_ok=True)
    except OSError as e:
        return 500, {"ok": False, "error": "arsiv dizini olusturulamadi: %s" % e}
    stamp = time.strftime("%Y%m%d_%H%M%S")
    cleared, errors = [], []
    for name in names:
        info = core_table().get(name)
        if not info:
            continue
        path = os.path.join(info["dir"], "syserr")
        try:
            if not os.path.isfile(path) or os.path.getsize(path) == 0:
                continue
            shutil.copy2(path, os.path.join(SYSERR_ARCHIVE_DIR, "%s_%s.syserr" % (name, stamp)))
            with open(path, "r+b") as f:
                f.truncate(0)
            cleared.append(name)
        except OSError as e:
            errors.append("%s: %s" % (name, e))
    add_event("syserr", "Syserr temizlendi (%s): %s" % (target or "all", ", ".join(cleared) or "-"), None)
    return 200, {"ok": not errors, "cleared": cleared, "error": "; ".join(errors), "archive": SYSERR_ARCHIVE_DIR}


def otopilot_handle(action, qs):
    g = lambda k, d="": ((qs.get(k) or [d])[0] or d)
    if action == "otopilot_durum":
        try:
            lim = max(1, min(100, int(g("limit", "30"))))
        except ValueError:
            lim = 30
        return 200, otopilot_durum(lim)
    if action == "otopilot_toggle":
        on = g("on")
        new = (not OTO["enabled"]) if on == "" else on.lower() in ("1", "true", "on", "evet")
        with OTO_LOCK:
            OTO["enabled"] = new
            if new:
                OTO_SEEN.clear()
                OTO_TRIES.clear()
                OTO_GAVE_UP.clear()
            _oto_save()
        add_event("otopilot", "Otopilot Kurtarici %s" % ("ACILDI" if new else "KAPATILDI"), None)
        return 200, otopilot_durum(10)
    if action == "otopilot_gecmis_temizle":
        with OTO_LOCK:
            OTO["history"] = []
            _oto_save()
        return 200, {"ok": True}
    if action == "syserr_oku":
        try:
            n = int(g("lines", "200"))
        except ValueError:
            n = 200
        return syserr_oku(g("target", "all").lower(), n, g("q")[:80])
    if action == "syserr_temizle":
        if not ACTION_LOCK.acquire(timeout=5):
            return 409, {"ok": False, "error": "baska bir islem suruyor"}
        try:
            return syserr_temizle(g("target", "all").lower())
        finally:
            ACTION_LOCK.release()
    return 404, {"ok": False, "error": "unknown action"}


class Handler(BaseHTTPRequestHandler):
    protocol_version = "HTTP/1.0"

    def _json(self, code, obj):
        body = json.dumps(obj, ensure_ascii=False).encode("utf-8")
        try:
            self.send_response(code)
            self.send_header("Content-Type", "application/json; charset=utf-8")
            self.send_header("Access-Control-Allow-Origin", "*")
            self.send_header("Access-Control-Allow-Headers", "X-Control-Token, Content-Type")
            self.send_header("Content-Length", str(len(body)))
            self.send_header("Connection", "close")
            self.end_headers()
            self.wfile.write(body)
        except (BrokenPipeError, ConnectionResetError):
            pass  # istemci beklemekten vazgecti; islem yine de tamamlandi

    def _proto(self, action, qs):
        """Esya txt esleme: proto_rows (GET), proto_apply (POST JSON)."""
        if panel_proto is None:
            return self._json(500, {"ok": False, "error": "panel_proto.py sunucuda yuklu degil"})
        try:
            if action == "blend_get":
                return self._json(200, panel_proto.action_blend_get())
            if action == "proto_rows":
                raw = (qs.get("vnums") or [""])[0]
                if not re.fullmatch(r"[0-9]{1,10}(,[0-9]{1,10}){0,499}", raw):
                    return self._json(400, {"ok": False, "error": "vnums gecersiz"})
                return self._json(200, panel_proto.action_rows([int(x) for x in raw.split(",")]))
            if self.command != "POST":
                return self._json(405, {"ok": False, "error": "POST gerekli"})
            length = int(self.headers.get("Content-Length") or 0)
            if not 0 < length <= 2 * 1024 * 1024:
                return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
            try:
                payload = json.loads(self.rfile.read(length).decode("utf-8"))
            except ValueError:
                return self._json(400, {"ok": False, "error": "JSON gecersiz"})
            if not ACTION_LOCK.acquire(timeout=5):
                return self._json(409, {"ok": False, "error": "baska bir islem suruyor"})
            try:
                if action == "blend_apply":
                    res = panel_proto.action_blend_apply(payload.get("rows"))
                else:
                    res = panel_proto.action_apply(payload.get("patches"))
            finally:
                ACTION_LOCK.release()
            if res.get("ok") and action == "blend_apply":
                add_event("proto", "blend.txt: %d sebnem guncellendi" % len(res.get("applied", [])), None)
            elif res.get("ok"):
                add_event("proto", "item_proto.txt: %d guncelleme, %d yeni esya" % (
                    len(res.get("applied", [])), len(res.get("added", []))), None)
            return self._json(200, res)
        except panel_proto.ProtoError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _mob(self, action, qs):
        """Canavar txt esleme: mob_rows / mob_spawns (GET), mob_apply (POST JSON)."""
        if panel_mob is None:
            return self._json(500, {"ok": False, "error": "panel_mob.py sunucuda yuklu degil"})
        try:
            if action == "mob_rows":
                raw = (qs.get("vnums") or [""])[0]
                if not re.fullmatch(r"[0-9]{1,10}(,[0-9]{1,10}){0,1999}", raw):
                    return self._json(400, {"ok": False, "error": "vnums gecersiz"})
                return self._json(200, panel_mob.action_rows([int(x) for x in raw.split(",")]))
            if action == "mob_spawns":
                raw = (qs.get("vnum") or [""])[0]
                if not re.fullmatch(r"[0-9]{1,10}", raw):
                    return self._json(400, {"ok": False, "error": "vnum gecersiz"})
                if panel_map is None:
                    return self._json(500, {"ok": False, "error": "panel_map.py sunucuda yuklu degil"})
                return self._json(200, panel_mob.action_spawns(int(raw), panel_map))
            if self.command != "POST":
                return self._json(405, {"ok": False, "error": "POST gerekli"})
            length = int(self.headers.get("Content-Length") or 0)
            if not 0 < length <= 4 * 1024 * 1024:
                return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
            try:
                payload = json.loads(self.rfile.read(length).decode("utf-8"))
            except ValueError:
                return self._json(400, {"ok": False, "error": "JSON gecersiz"})
            if not ACTION_LOCK.acquire(timeout=5):
                return self._json(409, {"ok": False, "error": "baska bir islem suruyor"})
            try:
                res = panel_mob.action_apply(payload.get("patches"))
            finally:
                ACTION_LOCK.release()
            if res.get("ok"):
                add_event("mob", "mob_proto.txt: %d guncelleme, %d yeni canavar" % (
                    len(res.get("applied", [])), len(res.get("added", []))), None)
            return self._json(200, res)
        except panel_mob.MobError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _sig(self, action, qs):
        """Sandik uclari: sig_list, sig_get, sig_search (GET) ve sig_save (POST JSON)."""
        if panel_sig is None:
            return self._json(500, {"ok": False, "error": "panel_sig.py sunucuda yuklu degil"})

        def arg(name):
            return (qs.get(name) or [""])[0]

        try:
            if action == "sig_list":
                return self._json(200, panel_sig.action_list(core_table()))
            if action == "sig_get":
                if not re.fullmatch(r"[0-9]{1,10}", arg("vnum")):
                    return self._json(400, {"ok": False, "error": "vnum gecersiz"})
                return self._json(200, panel_sig.action_get(int(arg("vnum"))))
            if action == "sig_search":
                return self._json(200, panel_sig.action_search(arg("q")[:60]))
            if action == "sig_save":
                if self.command != "POST":
                    return self._json(405, {"ok": False, "error": "POST gerekli"})
                length = int(self.headers.get("Content-Length") or 0)
                if not 0 < length <= SIG_MAX_BODY:
                    return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                try:
                    payload = json.loads(self.rfile.read(length).decode("utf-8"))
                except ValueError:
                    return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                res = panel_sig.action_save(payload, core_table())
                if res.get("changed"):
                    add_event("sandik", "Sandik %s kaydedildi" % payload.get("vnum"), None)
                return self._json(200, res)
            return self._json(404, {"ok": False, "error": "unknown action"})
        except panel_sig.SigError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _map(self, action, qs):
        """Harita uclari: map_list, map_get, map_search (GET) ve map_add, map_delete (POST JSON)."""
        if panel_map is None:
            return self._json(500, {"ok": False, "error": "panel_map.py sunucuda yuklu degil"})

        def arg(name):
            return (qs.get(name) or [""])[0]

        try:
            if action == "map_list":
                return self._json(200, panel_map.action_list(core_table()))
            if action == "map_get":
                return self._json(200, panel_map.action_get(arg("map"), core_table()))
            if action == "map_search":
                return self._json(200, panel_map.action_search(arg("q")[:60], arg("kind")))
            if action in ("map_add", "map_delete", "map_update", "map_bulk", "map_copy", "map_undo", "map_walk"):
                if self.command != "POST":
                    return self._json(405, {"ok": False, "error": "POST gerekli"})
                length = int(self.headers.get("Content-Length") or 0)
                if not 0 < length <= MAP_MAX_BODY:
                    return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                try:
                    payload = json.loads(self.rfile.read(length).decode("utf-8"))
                except ValueError:
                    return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                if action == "map_add":
                    res = panel_map.action_add(payload)
                    add_event("harita", "Harita %s: %s.txt kayit eklendi" % (payload["map"], res["file"]), None)
                elif action == "map_delete":
                    res = panel_map.action_delete(payload)
                    add_event("harita", "Harita %s: %s.txt kayit silindi" % (payload["map"], res["file"]), None)
                elif action == "map_update":
                    res = panel_map.action_update(payload)
                    add_event("harita", "Harita %s: %s.txt kayit duzenlendi" % (payload["map"], res["file"]), None)
                elif action == "map_bulk":
                    res = panel_map.action_bulk(payload)
                    if res.get("ok") and not res.get("dry"):
                        add_event("harita", "Harita %s: %s.txt toplu dagitim (%d nokta)" % (payload["map"], res["file"], res["placed"]), None)
                elif action == "map_copy":
                    res = panel_map.action_copy(payload)
                    if res.get("ok") and not res.get("dry"):
                        add_event("harita", "Harita %s -> %s: %d kayit kopyalandi" % (payload["src"], payload["dst"], res["total"]), None)
                elif action == "map_undo":
                    res = panel_map.action_undo(payload)
                    add_event("harita", "Harita %s: son degisiklik geri alindi" % payload["map"], None)
                else:
                    res = panel_map.action_walk(payload)
                return self._json(200, res)
            return self._json(404, {"ok": False, "error": "unknown action"})
        except panel_map.MapError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _tring(self, action):
        """Isinlanma Yuzugu: tring_get (GET), tring_apply / tring_restore (POST JSON)."""
        if panel_tring is None:
            return self._json(500, {"ok": False, "error": "panel_tring.py sunucuda yuklu degil"})
        try:
            if action == "tring_get":
                return self._json(200, panel_tring.action_get())
            if action == "tring_walk":
                walk_qs = parse_qs(urlparse(self.path).query)

                def arg(n):
                    return (walk_qs.get(n) or [""])[0]
                return self._json(200, panel_tring.action_walk(arg("map"), int(arg("x") or 0), int(arg("y") or 0), arg("snap") != "0"))
            if action in ("tring_apply", "tring_restore", "tring_walkmany"):
                if self.command != "POST":
                    return self._json(405, {"ok": False, "error": "POST gerekli"})
                length = int(self.headers.get("Content-Length") or 0)
                if not 0 < length <= TRING_MAX_BODY:
                    return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                try:
                    payload = json.loads(self.rfile.read(length).decode("utf-8"))
                except ValueError:
                    return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                if action == "tring_walkmany":
                    return self._json(200, panel_tring.action_walkmany(payload))
                if action == "tring_apply":
                    res = panel_tring.action_apply(payload)
                    add_event("tring", "Isinlanma yuzugu quest yazildi + derlendi (yedek %s)" % res.get("backup"), None)
                else:
                    res = panel_tring.action_restore(payload)
                    add_event("tring", "Isinlanma yuzugu yedekten donuldu: %s" % res.get("restored"), None)
                return self._json(200, res)
            return self._json(404, {"ok": False, "error": "unknown action"})
        except panel_tring.TringError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _botchat(self, action):
        """Bot sohbet satirlari: botchat_get (GET) ve botchat_save (POST JSON)."""
        if panel_botchat is None:
            return self._json(500, {"ok": False, "error": "panel_botchat.py sunucuda yuklu degil"})
        try:
            if action == "botchat_get":
                return self._json(200, panel_botchat.action_get())
            if action == "botchat_save":
                if self.command != "POST":
                    return self._json(405, {"ok": False, "error": "POST gerekli"})
                length = int(self.headers.get("Content-Length") or 0)
                if not 0 < length <= BOTCHAT_MAX_BODY:
                    return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                try:
                    payload = json.loads(self.rfile.read(length).decode("utf-8"))
                except ValueError:
                    return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                res = panel_botchat.action_save(payload)
                add_event("botchat", "Bot sohbet satiri: %s" % payload.get("op"), None)
                return self._json(200, res)
            return self._json(404, {"ok": False, "error": "unknown action"})
        except panel_botchat.ChatError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _files(self, action):
        """Dosya yazici: file_status (GET), file_put (POST JSON, beyaz liste + yedek)."""
        if panel_files is None:
            return self._json(500, {"ok": False, "error": "panel_files.py sunucuda yuklu degil"})
        try:
            if action == "file_status":
                return self._json(200, panel_files.action_status())
            if action == "file_put":
                if self.command != "POST":
                    return self._json(405, {"ok": False, "error": "POST gerekli"})
                length = int(self.headers.get("Content-Length") or 0)
                if not 0 < length <= FILES_MAX_BODY:
                    return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                try:
                    payload = json.loads(self.rfile.read(length).decode("utf-8"))
                except ValueError:
                    return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                res = panel_files.action_put(payload)
                add_event("dosya", "%s yazildi (%d bayt)" % (res["name"], res["bytes"]), None)
                return self._json(200, res)
            return self._json(404, {"ok": False, "error": "unknown action"})
        except panel_files.FileError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _bp(self, action):
        """Battle Pass: bp_get / bp_put / bp_players / bp_reset (panel_battlepass.py)."""
        if panel_battlepass is None or action not in panel_battlepass.ACTIONS:
            return self._json(404, {"ok": False, "error": "unknown action"})
        try:
            payload = {}
            if self.command == "POST":
                length = int(self.headers.get("Content-Length") or 0)
                if not 0 <= length <= 1048576:
                    return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                if length:
                    try:
                        payload = json.loads(self.rfile.read(length).decode("utf-8"))
                    except ValueError:
                        return self._json(400, {"ok": False, "error": "JSON gecersiz"})
            elif action in ("bp_put", "bp_reset"):
                return self._json(405, {"ok": False, "error": "POST gerekli"})
            res = panel_battlepass.handle(action, payload)
            if action in ("bp_put", "bp_reset"):
                add_event("battlepass", "%s: %s" % (action, json.dumps(dict((k, v) for k, v in res.items() if k != "backup"))), None)
            return self._json(200, res)
        except panel_battlepass.BpError as e:
            return self._json(e.code, {"ok": False, "error": str(e)})

    def _locked(self, fn):
        """Sunucu islemi suruyorsa (or. geri sayimli reboot) beklemeden 409 doner."""
        if not ACTION_LOCK.acquire(timeout=5):
            return self._json(409, {"ok": False, "error": "baska bir islem suruyor"})
        try:
            return self._json(200, fn())
        finally:
            ACTION_LOCK.release()

    def _auth(self, qs):
        tok = (self.headers.get("X-Control-Token") or "").strip()
        if not tok:
            tok = ((qs.get("token") or [""])[0] or "").strip()
        expected = (TOKEN or "").strip()
        if not expected or expected == DEFAULT_TOKEN:
            return False
        return tok == expected

    def log_message(self, fmt, *args):
        sys.stderr.write("%s %s - %s\n" % (time.strftime("%Y-%m-%d %H:%M:%S"), self.address_string(), fmt % args))

    def do_OPTIONS(self):
        self.send_response(204)
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
        self.send_header("Access-Control-Allow-Headers", "X-Control-Token, Content-Type")
        self.end_headers()

    def do_GET(self):
        self._handle()

    def do_POST(self):
        self._handle()

    def _handle(self):
        u = urlparse(self.path)
        qs = parse_qs(u.query)
        if not self._auth(qs):
            return self._json(401, {"ok": False, "error": "unauthorized"})
        parts = [p for p in u.path.split("/") if p]
        action = (parts[0] if parts else "status").lower()
        target = ((qs.get("target") or ["all"])[0] or "all").lower()

        try:
            if action in ("status", "overview"):
                return self._json(200, status_all())
            if action in OTOPILOT_ACTIONS:
                return self._json(*otopilot_handle(action, qs))
            if action == "bakim":
                on = ((qs.get("on") or ["0"])[0]) in ("1", "true", "on")
                return self._locked(lambda: action_bakim(on))
            if action == "proto_gold":
                try:
                    items = parse_price_items((qs.get("items") or [""])[0])
                except ValueError as e:
                    return self._json(400, {"ok": False, "error": str(e)})
                return self._locked(lambda: action_proto_gold(items))
            if action in ("proto_rows", "proto_apply", "blend_get", "blend_apply"):
                return self._proto(action, qs)
            if action in ("mob_rows", "mob_apply", "mob_spawns"):
                return self._mob(action, qs)
            if panel_wizard and action == "tunnel":
                return panel_wizard.tunnel(self, qs)
            if panel_wizard and action in panel_wizard.WZ_ACTIONS:
                return self._json(*panel_wizard.handle(action, qs))
            if panel_bakim and action in panel_bakim.ACTIONS:
                return self._json(*panel_bakim.handle(action, qs))
            if panel_ops and action in panel_ops.ACTIONS:
                return self._json(*panel_ops.handle(action, qs))
            if action.startswith("sig_"):
                return self._sig(action, qs)
            if action.startswith("map_"):
                return self._map(action, qs)
            if action.startswith("tring_"):
                return self._tring(action)
            if action.startswith("botchat_"):
                return self._botchat(action)
            if action in ("file_status", "file_put"):
                return self._files(action)
            if action.startswith("bp_"):
                return self._bp(action)
            if files_kesif and action in files_kesif.ACTIONS:
                govde = None
                if self.command == "POST":
                    length = int(self.headers.get("Content-Length") or 0)
                    if not 0 < length <= FILES_MAX_BODY:
                        return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                    try:
                        govde = json.loads(self.rfile.read(length).decode("utf-8"))
                    except ValueError:
                        return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                if action in ("kesif_sifre", "kesif_geri", "kesif_dosya_yaz"):
                    add_event("kesif", "Otonom files islemi: %s" % action, None)
                return self._json(*files_kesif.handle(action, qs, govde))
            if panel_konsept and action in panel_konsept.ACTIONS:
                govde = None
                if self.command == "POST":
                    length = int(self.headers.get("Content-Length") or 0)
                    if not 0 < length <= FILES_MAX_BODY:
                        return self._json(400, {"ok": False, "error": "istek boyutu gecersiz"})
                    try:
                        govde = json.loads(self.rfile.read(length).decode("utf-8"))
                    except ValueError:
                        return self._json(400, {"ok": False, "error": "JSON gecersiz"})
                if action != "konsept_liste":
                    add_event("konsept", "Oyun konsepti islemi: %s" % action, None)
                return self._json(*panel_konsept.handle(action, qs, govde))
            if action == "config_get":
                return self._json(200, action_config_get())
            if action == "config_set":
                try:
                    sets = parse_config_sets(qs.get("set"))
                except ValueError as e:
                    return self._json(400, {"ok": False, "error": str(e)})
                dry = ((qs.get("dry") or ["0"])[0]) == "1"
                if not ACTION_LOCK.acquire(timeout=5):
                    return self._json(409, {"ok": False, "error": "baska bir islem suruyor"})
                try:
                    return self._json(200, action_config_set(sets, dry))
                finally:
                    ACTION_LOCK.release()
            if action not in ("start", "stop", "restart"):
                return self._json(404, {"ok": False, "error": "unknown action"})
            if target == "mysql":
                return self._json(200, {"ok": False, "error": "mysql API ile yonetilmez"})
            if expand(target) is None:
                return self._json(400, {"ok": False, "error": "bad target"})
            if not ACTION_LOCK.acquire(timeout=1):
                return self._json(409, {"ok": False, "error": "baska bir islem suruyor"})
            try:
                if action == "start":
                    return self._json(200, action_start(target))
                if action == "stop":
                    return self._json(200, action_stop(target))
                return self._json(200, action_restart(target))
            finally:
                ACTION_LOCK.release()
        except Exception as e:
            return self._json(500, {"ok": False, "error": "exception: %s" % e})


class ThreadedServer(ThreadingMixIn, HTTPServer):
    daemon_threads = True
    allow_reuse_address = True


def main():
    if TOKEN == DEFAULT_TOKEN:
        print("WARNING: change TOKEN before production", file=sys.stderr)
    httpd = ThreadedServer((BIND, PORT), Handler)
    if panel_wizard:
        panel_wizard.init(sys.modules[__name__])
    if panel_ops:
        panel_ops.init(sys.modules[__name__])
        if panel_bakim:
            panel_bakim.init(sys.modules[__name__], panel_ops)
    if files_kesif:
        files_kesif.init(sys.modules[__name__])
    if panel_konsept:
        panel_konsept.init(sys.modules[__name__])
    if panel_terminal:
        panel_terminal.start(TERM_TOKEN or TOKEN, TERM_PORT, TERMINAL_ENABLED, BIND)
    otopilot_start()
    add_event("api", "Kontrol API basladi")
    print("Metin2 control API on %s:%s (game dir %s)" % (BIND, PORT, GAME_DIR), flush=True)
    httpd.serve_forever()


if __name__ == "__main__":
    main()
