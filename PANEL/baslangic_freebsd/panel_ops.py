#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Panel Anasayfa (komuta merkezi) islemleri — freebsd_control_api.py ile ayni dizinde durur.

  /job_start?action=start|stop|restart&target=ch2,ch3   arka planda calisan sunucu islemi
              (&mem_force=1 bellek korumasini atlar)
  /reboot_start?seconds=60&mode=reboot|shutdown&bring=running|all&lock=1&force=0
  /reboot_cancel                                        yalniz geri sayim sirasinda
  /syserr                                               core bazinda son syserr ozeti + core dump listesi
  /db_backup          /db_backups                       account + player yedegi
  /crash_ack?target=ch2-main                            "beklenmedik kapanma" uyarisini kapat

Is durumu /status yanitinda "job" alaninda doner.
"""
from __future__ import print_function

import glob
import gzip
import json
import math
import os
import re
import shutil
import socket
import subprocess
import tempfile
import threading
import time

api = None  # freebsd_control_api modulu (init ile verilir)


def init(api_module):
    global api
    api = api_module
    _state_load()


# ================================================================ cokme takibi
# "Acik olmasi beklenen" core'lar. Panelden acilan / calisirken gorulen core eklenir,
# panelden durdurulan cikarilir. Listede olup calismayan core = beklenmedik kapanma.

STATE_LOCK = threading.Lock()
STATE_UP = set()
STATE_PEAK = {}  # core -> gorulen en yuksek RSS (MB); bellek tahmini icin


def _state_file():
    return os.path.join(api.GAME_DIR, "panel_control", "state.json")


def _state_load():
    try:
        with open(_state_file(), "r") as f:
            data = json.load(f)
        STATE_UP.update(str(x) for x in data.get("up", []))
        STATE_PEAK.update((str(k), int(v)) for k, v in data.get("peak", {}).items())
    except Exception:
        pass


def _state_save():
    try:
        tmp = _state_file() + ".tmp"
        with open(tmp, "w") as f:
            json.dump({"up": sorted(STATE_UP), "peak": STATE_PEAK}, f)
        os.replace(tmp, _state_file())
    except Exception:
        pass


def mark(name, up):
    with STATE_LOCK:
        if up == (name in STATE_UP):
            return
        if up:
            STATE_UP.add(name)
        else:
            STATE_UP.discard(name)
        _state_save()


def crashed(name, running):
    """status icin: calisiyorsa beklenenlere ekler; beklenip calismiyorsa True."""
    # islem surerken liste yalniz baslat/durdur motoru tarafindan degistirilir: aksi halde
    # kapanmakta olan core "calisiyor" diye yeniden eklenir ve sonra yanlis uyari verir
    if api.ACTION_LOCK.locked():
        return False
    if running:
        mark(name, True)
        return False
    with STATE_LOCK:
        return name in STATE_UP


# ================================================================ bellek korumasi
# Bellek bitince FreeBSD surecleri (db / mysqld dahil) oldurur. Yeni oyun core'u acmadan once:
#   1) swap doluluk orani sinirin altinda olmali
#   2) (bos RAM + bos swap) - ayrilan pay >= acilacak core'larin tahmini ihtiyaci

MEMORY_DEFAULTS = {"swap_max_pct": 80, "reserve_mb": 300, "core_mb": 350}
CORE_MIN_MB = 150


def memory_config():
    """panel_control/memory.json ile degistirilebilir (yoksa varsayilan)."""
    cfg = dict(MEMORY_DEFAULTS)
    try:
        with open(os.path.join(api.GAME_DIR, "panel_control", "memory.json")) as f:
            for key, value in json.load(f).items():
                if key in cfg and isinstance(value, int) and value >= 0:
                    cfg[key] = value
    except Exception:
        pass
    return cfg


def memory_state():
    """-> {avail_mb, swap_free_mb, swap_pct} ; olculemezse None."""
    def number(name):
        value = api.sysctl(name)
        return int(value) if value.isdigit() else None

    page = number("hw.pagesize")
    free = number("vm.stats.vm.v_free_count")
    if not page or free is None:
        return None
    pages = free + (number("vm.stats.vm.v_inactive_count") or 0)
    # ZFS onbellegi en az boyutuna kadar kuculebilir
    arc = number("kstat.zfs.misc.arcstats.size") or 0
    arc_min = number("kstat.zfs.misc.arcstats.c_min") or 0
    avail = pages * page + max(0, arc - arc_min)
    state = {"avail_mb": int(avail // 1048576), "swap_free_mb": 0, "swap_pct": None}
    code, out = api.run(["/usr/sbin/swapinfo", "-k"], timeout=5)
    if code != 0:
        return None
    rows = [line.split() for line in out.splitlines()[1:] if line.startswith("/dev/")]
    try:
        size = sum(int(r[1]) for r in rows)
        used = sum(int(r[2]) for r in rows)
    except (IndexError, ValueError):
        return None
    if size:
        state["swap_free_mb"] = max(0, size - used) // 1024
        state["swap_pct"] = round(used * 100.0 / size, 1)
    return state


def rss_mb(names):
    """Acik core'larin anlik bellek kullanimi: {core: MB}."""
    pids = {}
    for name in names:
        pid = api.core_pid(name)
        if pid:
            pids[pid] = name
    if not pids:
        return {}
    _, out = api.run(["/bin/ps", "-o", "pid=,rss=", "-p", ",".join(str(p) for p in pids)], timeout=5)
    res = {}
    for line in out.splitlines():
        cols = line.split()
        if len(cols) == 2 and cols[0].isdigit() and cols[1].isdigit() and int(cols[0]) in pids:
            res[pids[int(cols[0])]] = int(cols[1]) // 1024
    return res


def need_mb(name, cfg):
    """Core'un tahmini ihtiyaci: daha once gorulen en yuksek kullanim, yoksa varsayilan."""
    peak = STATE_PEAK.get(name)
    return max(CORE_MIN_MB, peak) if peak else cfg["core_mb"]


def record_peaks(current):
    with STATE_LOCK:
        changed = False
        for name, mb in current.items():
            if mb > STATE_PEAK.get(name, 0) + 10:
                STATE_PEAK[name] = mb
                changed = True
        if changed:
            _state_save()


def memory_block(wanted, owed=(), started=()):
    """
    wanted: simdi acilacak core'lar ; owed: ayni islemde sonra geri acilacaklar (yerleri ayrilir)
    started: bu islemde yeni acilan, bellegi henuz tam dolmamis olabilecek core'lar.
    -> engel metni veya None. Bellek olculemiyorsa engellenmez.
    """
    state = memory_state()
    if state is None or not wanted:
        return None
    cfg = memory_config()
    if state["swap_pct"] is not None and state["swap_pct"] >= cfg["swap_max_pct"]:
        return "bellek korumasi: swap %%%d dolu (sinir %%%d). Once acik bir kanali durdurun." % (
            state["swap_pct"], cfg["swap_max_pct"])
    current = rss_mb(started)
    pending = sum(need_mb(n, cfg) for n in owed)
    pending += sum(max(0, need_mb(n, cfg) - current.get(n, 0)) for n in started)
    usable = max(0, state["avail_mb"] + state["swap_free_mb"] - cfg["reserve_mb"] - pending)
    need = sum(need_mb(n, cfg) for n in wanted)
    if need > usable:
        return "bellek korumasi: yaklasik %d MB gerekiyor, kullanilabilir %d MB. Once acik bir kanali durdurun." % (
            need, usable)
    return None


def memory_status():
    """status icin: panelin uyari gosterebilmesi icin olcum, sinirlar ve core basina tahmin."""
    games = [n for n in api.core_table() if n not in ("db", "auth")]
    record_peaks(rss_mb(games))
    state = memory_state()
    if state is None:
        return None
    cfg = memory_config()
    state.update(cfg)
    state["usable_mb"] = max(0, state["avail_mb"] + state["swap_free_mb"] - cfg["reserve_mb"])
    state["need_mb"] = dict((n, need_mb(n, cfg)) for n in games)
    state["swap_full"] = state["swap_pct"] is not None and state["swap_pct"] >= cfg["swap_max_pct"]
    return state


# ================================================================ syserr

SYSERR_TAIL = 128 * 1024
SYSERR_LINE = re.compile(r"^SYSERR: (\w{3}\s+\d+ \d\d:\d\d:\d\d) :: (.*)$")
SYSERR_NOISE = re.compile(r"hupsig|pid_init|pid_deinit")
SYSERR_CRITICAL = re.compile(
    r"(?i)socket_bind|assign requested|address already in use|segmentation|sigsegv|signal 11|core dump|"
    r"fatal|out of memory|bad_alloc|lost connection|server has gone away|can't connect|cannot connect|"
    r"connection refused|access denied|too many connections|assert|crash")


def tail_bytes(path, limit):
    with open(path, "rb") as f:
        f.seek(0, os.SEEK_END)
        size = f.tell()
        f.seek(max(0, size - limit))
        data = f.read()
    if size > limit:
        data = data.split(b"\n", 1)[-1]  # yarim satiri at
    return data


def parse_syserr(data, max_items=8):
    """Son acilistan (pid_init) bu yana olan satirlar; tekrarlar sayilarak birlestirilir."""
    lines = data.decode("cp1254", "replace").split("\n")
    start = 0
    for i, line in enumerate(lines):
        if "pid_init" in line:
            start = i
    groups = {}
    order = 0
    total = critical = 0
    for line in lines[start:]:
        m = SYSERR_LINE.match(line.rstrip("\r"))
        if not m or SYSERR_NOISE.search(m.group(2)):
            continue
        when, msg = m.group(1), m.group(2).strip()
        if not msg:
            continue
        order += 1
        total += 1
        crit = bool(SYSERR_CRITICAL.search(msg))
        critical += 1 if crit else 0
        key = re.sub(r"\d+", "#", msg)[:160]
        g = groups.setdefault(key, {"count": 0})
        g.update({"time": when, "msg": msg[:240], "critical": crit, "order": order})
        g["count"] += 1
    # once kritikler, sonra en yeniler
    items = sorted(groups.values(), key=lambda g: (not g["critical"], -g["order"]))[:max_items]
    for g in items:
        del g["order"]
    return {"total": total, "critical": critical, "items": items, "has_start": bool(lines and "pid_init" in lines[start])}


def action_syserr():
    out = []
    for name in api.ordered(api.core_table()):
        d = api.core_table()[name]["dir"]
        path = os.path.join(d, "syserr")
        row = {"core": name, "running": bool(api.core_pid(name)), "total": 0, "critical": 0, "items": [],
               "mtime": None, "size": 0, "dumps": []}
        try:
            st = os.stat(path)
            row["mtime"] = int(st.st_mtime)
            row["size"] = st.st_size
            row.update(parse_syserr(tail_bytes(path, SYSERR_TAIL)))
        except OSError:
            row["error"] = "syserr okunamadi"
        for dump in glob.glob(os.path.join(d, "*.core")):
            try:
                st = os.stat(dump)
                row["dumps"].append({"file": os.path.basename(dump), "size": st.st_size, "mtime": int(st.st_mtime)})
            except OSError:
                pass
        out.append(row)
    return {"ok": True, "time": int(time.time()), "cores": out}


SYSERR_ARCHIVE = "/root/panel_backups/syserr"


def action_syserr_clear(target):
    """Secilen core'un (veya hepsinin) syserr dosyasini arsivleyip sifirlar. Arsiv: /root/panel_backups/syserr/"""
    table = api.core_table()
    names = list(table.keys()) if target == "all" else [target]
    if target != "all" and target not in table:
        return 400, {"ok": False, "error": "gecersiz core"}
    os.makedirs(SYSERR_ARCHIVE, mode=0o700, exist_ok=True)
    stamp = time.strftime("%Y%m%d_%H%M%S")
    cleared, errors = [], []
    for name in names:
        path = os.path.join(table[name]["dir"], "syserr")
        try:
            if not os.path.isfile(path) or os.path.getsize(path) == 0:
                continue
            shutil.copy2(path, os.path.join(SYSERR_ARCHIVE, "%s_%s.syserr" % (name, stamp)))
            with open(path, "r+b") as f:   # ayni dosya (inode) korunur; calisan core yazmaya devam eder
                f.truncate(0)
            cleared.append(name)
        except OSError as e:
            errors.append("%s: %s" % (name, e))
    api.add_event("syserr", "Syserr temizlendi: %s" % (", ".join(cleared) or "-"), None)
    return 200, {"ok": not errors, "cleared": cleared, "error": "; ".join(errors), "archive": SYSERR_ARCHIVE}


# ================================================================ oyun ici duyuru (admin page)

def config_value(path, key):
    """CONFIG satiri 'anahtar: deger' (anahtar kucuk harfli olabilir)."""
    key = key.lower()
    try:
        with open(path, "rb") as f:
            for line in f:
                if b":" in line:
                    k, v = line.split(b":", 1)
                    if k.strip().lower().decode("latin-1") == key:
                        return v.strip().decode("latin-1")
    except OSError:
        pass
    return None


def _expect(sock, buf, needle, timeout=2.0):
    deadline = time.time() + timeout
    while needle not in buf:
        left = deadline - time.time()
        if left <= 0:
            return False, buf
        sock.settimeout(left)
        try:
            chunk = sock.recv(2048)
        except OSError:
            return False, buf
        if not chunk:
            return False, buf
        buf += chunk
    return True, buf.split(needle, 1)[1]


def send_notice(text, big=False):
    """Duyuruyu acik ilk oyun core'una yollar; core P2P ile tum kanallara dagitir."""
    text = re.sub(r"[\x00-\x1f\x7f]+", " ", text).strip()
    payload = text.encode("cp1254", "replace")
    errors = []
    for name in api.ordered(api.core_table()):
        if name in ("db", "auth") or not api.core_pid(name):
            continue
        cfg = os.path.join(api.core_table()[name]["dir"], "CONFIG")
        password = config_value(cfg, "adminpage_password")
        host = config_value(cfg, "BIND_IP") or api.HOST_IP
        port = api.core_port(name)
        if not password or not port:
            errors.append("%s: adminpage ayari yok" % name)
            continue
        try:
            sock = socket.create_connection((host, port), 2.0)
        except OSError as e:
            errors.append("%s: %s" % (name, e))
            continue
        try:
            buf = b""
            sock.sendall(b"@" + password.encode("latin-1") + b"\n")
            ok, buf = _expect(sock, buf, b"UNKNOWN\n")
            if ok:  # yanlis sifrede de UNKNOWN doner: admin modu yoklamasi
                sock.sendall(b"@BLOCK_CHAT \n")
                ok, buf = _expect(sock, buf, b"BLOCK_CHAT FAIL\n")
            if not ok:
                errors.append("%s: admin komutu kabul edilmedi (adminpage_ip/sifre)" % name)
                continue
            sock.sendall(b"@NOTICE " + payload + b"\n")
            ok, buf = _expect(sock, buf, b"UNKNOWN\n")
            if ok and big:
                sock.sendall(b"@BIG_NOTICE " + payload + b"\n")
                _expect(sock, buf, b"UNKNOWN\n")
            if ok:
                return True, name
            errors.append("%s: duyuru yaniti yok" % name)
        except OSError as e:
            errors.append("%s: %s" % (name, e))
        finally:
            sock.close()
    return False, "; ".join(errors) or "acik oyun core'u yok"


# ================================================================ arka plan isi

JOB_LOCK = threading.Lock()
JOB = None
JOB_SEQ = 0
NOTICE_MARKS = (600, 300, 180, 120, 60, 30, 15, 10, 5, 4, 3, 2, 1)


def job_active():
    return JOB is not None and JOB["state"] == "running"


def job_snapshot():
    job = JOB
    if job is None:
        return None
    snap = dict((k, v) for k, v in job.items() if not k.startswith("_"))
    snap["log"] = list(job["log"][-60:])
    ends = job.get("_ends_at")
    snap["remaining"] = max(0, int(math.ceil(ends - time.time()))) if ends and job["phase"] == "countdown" else None
    snap["cancellable"] = job["state"] == "running" and job["kind"] == "reboot" and job["phase"] == "countdown"
    return snap


def _log(job, msg, ok=True):
    job["log"].append({"ts": int(time.time()), "msg": msg, "ok": bool(ok)})


def _new_job(kind, title, runner):
    """ACTION_LOCK is boyunca tutulur: eski uclar da ayni anda islem baslatamaz."""
    global JOB, JOB_SEQ
    with JOB_LOCK:
        if job_active() or not api.ACTION_LOCK.acquire(timeout=1):
            return 409, {"ok": False, "error": "baska bir islem suruyor", "job": job_snapshot()}
        JOB_SEQ += 1
        job = {"id": "%d-%d" % (int(time.time()), JOB_SEQ), "kind": kind, "title": title, "state": "running",
               "phase": "working", "started": int(time.time()), "finished": None, "log": [],
               "_cancel": threading.Event(), "_ends_at": None}
        JOB = job

        def run():
            state = "failed"
            try:
                state = runner(job)
            except Exception as e:
                _log(job, "beklenmeyen hata: %s" % e, False)
            finally:
                job["state"] = state
                job["phase"] = "done"
                job["finished"] = int(time.time())
                api.ACTION_LOCK.release()
                api.add_event("is", "%s: %s" % (title, {"done": "tamam", "failed": "HATA",
                                                        "cancelled": "iptal"}.get(state, state)), None)

        threading.Thread(target=run, daemon=True).start()
    return 200, {"ok": True, "job": job_snapshot()}


def start_action_job(action, target, mem_force=False):
    if action not in ("start", "stop", "restart"):
        return 400, {"ok": False, "error": "bad action"}
    if api.expand(target) is None:
        return 400, {"ok": False, "error": "bad target"}
    fn = {"start": api.action_start, "stop": api.action_stop, "restart": api.action_restart}[action]
    label = {"start": "Baslat", "stop": "Durdur", "restart": "Yeniden baslat"}[action]

    options = {"mem_force": True} if mem_force and action != "stop" else {}

    def runner(job):
        if options:
            _log(job, "UYARI: bellek korumasi bu islem icin atlandi", False)
        res = fn(target, progress=lambda msg, ok=True: _log(job, msg, ok), **options)
        if res.get("error"):
            _log(job, res["error"], False)
        return "done" if res.get("ok") else "failed"

    return _new_job(action, "%s: %s" % (label, target), runner)


def _fmt_left(sec):
    if sec >= 60 and sec % 60 == 0:
        return "%d dakika" % (sec // 60)
    return "%d saniye" % sec


def start_reboot_job(seconds, mode, bring, lock_login, force):
    if mode not in ("reboot", "shutdown") or bring not in ("running", "all"):
        return 400, {"ok": False, "error": "gecersiz parametre"}
    if not (seconds == 0 or 10 <= seconds <= 900):
        return 400, {"ok": False, "error": "sure 0 veya 10-900 saniye olmali"}
    running = [n for n in api.ordered(api.core_table()) if api.core_pid(n)]
    if not running and (mode == "shutdown" or bring == "running"):
        return 200, {"ok": False, "error": "acik surec yok; 'tumunu ac' secenegiyle veya Baslat ile acin"}
    verb = "yeniden baslatilacak" if mode == "reboot" else "kapatilacak"
    verb_tr = "yeniden başlatılacak" if mode == "reboot" else "bakıma alınacak"
    title = "Güvenli %s" % ("reboot" if mode == "reboot" else "kapatma")

    def runner(job):
        say = lambda msg, ok=True: _log(job, msg, ok)
        games = [n for n in running if n not in ("db", "auth")]
        auth_locked = False

        if games and seconds > 0:
            job["phase"] = "countdown"
            job["_ends_at"] = time.time() + seconds
            marks = [seconds] + [m for m in NOTICE_MARKS if m < seconds]
            sent_any = False
            while True:
                left = int(math.ceil(job["_ends_at"] - time.time()))
                if left <= 0:
                    break
                due = [m for m in marks if m >= left]
                if due:
                    marks = [m for m in marks if m < left]
                    point = min(due)
                    ok, info = send_notice("Sunucu %s sonra %s!" % (_fmt_left(point), verb_tr),
                                           big=(not sent_any or point in (60, 10)))
                    say("Duyuru (%s kala): %s" % (_fmt_left(point), "gonderildi" if ok else info), ok)
                    if not ok and not sent_any and not force:
                        say("Oyuncular uyarilamadigi icin hicbir sey kapatilmadi.", False)
                        return "failed"
                    sent_any = True
                if lock_login and not auth_locked and left <= 60 and "auth" in running:
                    auth_locked = True
                    say("Yeni girisler kilitleniyor (auth kapatiliyor)")
                    api.stop_cores(["auth"], say)
                if job["_cancel"].wait(0.5):
                    break
            with JOB_LOCK:  # iptal ile kapatma asamasina gecis cakismasin
                cancelled = job["_cancel"].is_set()
                if not cancelled:
                    job["phase"] = "stopping"
            if cancelled:
                job["phase"] = "cancelling"
                send_notice("Planlanan bakım iptal edildi.", big=True)
                say("Geri sayim iptal edildi")
                if auth_locked:
                    res = api.action_start("auth", progress=say)
                    if not res.get("ok"):
                        return "failed"
                return "cancelled"
            send_notice("Sunucu şimdi %s." % verb_tr, big=True)
            time.sleep(2)

        job["phase"] = "stopping"
        say("Surecler guvenli sirayla kapatiliyor (kanallar > auth > DB)")
        stop = api.stop_cores([n for n in api.ordered(api.core_table()) if api.core_pid(n)], say)
        stop_ok = all(r["ok"] for r in stop)
        if mode == "shutdown":
            return "done" if stop_ok else "failed"
        if not stop_ok:
            say("Bazi surecler kapanmadi; kapananlar geri aciliyor. Kapanmayanlari elle kontrol edin.", False)

        job["phase"] = "starting"
        time.sleep(3)
        wanted = set(running) if bring == "running" else set(api.core_table())
        # auth en son: kanallar hazir olmadan oyuncu girisi olmasin
        names = api.ordered(wanted)
        if "auth" in names:
            names.remove("auth")
            names.append("auth")
        # reboot oncesi acik olanlar kosulsuz geri acilir; fazladan acilacaklar bellek korumasina tabi
        res = api.start_cores(names, say, exempt=running)
        start_ok = all(r["ok"] for r in res)
        if stop_ok and start_ok:
            say("%s tamamlandi" % title)
            return "done"
        return "failed"

    return _new_job("reboot", "%s (%s)" % (title, _fmt_left(seconds) if seconds else "hemen"), runner)


def cancel_reboot():
    with JOB_LOCK:
        if not job_active() or JOB["kind"] != "reboot" or JOB["phase"] != "countdown":
            return 409, {"ok": False, "error": "iptal edilebilecek geri sayim yok"}
        JOB["_cancel"].set()
    return 200, {"ok": True}


# ================================================================ veritabani yedegi

BACKUP_DIR = "/root/panel_backups/db"
BACKUP_DBS = ("account", "player")
MYSQLDUMP = "/usr/local/bin/mysqldump"
BACKUP_MIN_FREE = 500 * 1024 * 1024
BACKUP_LOCK = threading.Lock()
BACKUP_STATE = {"running": False, "message": "", "ok": None, "finished": None}


def _credentials(dbname):
    """
    Denenecek MySQL girisleri:
      1) panel_control/backup.cnf (varsa; [client] user= password=)
      2) db/conf.txt SQL_* satirlari: "host veritabani kullanici sifre [port]"
      3) sifresiz (root soket / ~/.my.cnf)
    """
    out = []
    cnf = os.path.join(api.GAME_DIR, "panel_control", "backup.cnf")
    if os.path.isfile(cnf):
        out.append(("backup.cnf", cnf, None))
    found = []
    try:
        with open(os.path.join(api.GAME_DIR, "db", "conf.txt"), "rb") as f:
            for raw in f:
                m = re.match(r'^\s*(SQL_[A-Z]+)\s*[=:]\s*"?([^"\r\n]*)"?', raw.decode("latin-1"))
                if not m:
                    continue
                parts = m.group(2).split()
                if len(parts) >= 4:
                    found.append((parts[1] != dbname, m.group(1), parts[0], parts[2], parts[3]))
    except OSError:
        pass
    seen = set()
    for _, key, host, user, password in sorted(found, key=lambda x: x[0]):
        if (host, user, password) in seen:
            continue
        seen.add((host, user, password))
        out.append((key, None, (host, user, password)))
    out.append(("sifresiz", None, None))
    return out


def _dump(dbname, target):
    errors = []
    for label, cnf, login in _credentials(dbname):
        tmp_cnf = None
        try:
            args = [MYSQLDUMP]
            if login:
                host, user, password = login
                fd, tmp_cnf = tempfile.mkstemp(prefix="panel_dump_", suffix=".cnf")  # 0600
                esc = lambda s: s.replace("\\", "\\\\").replace('"', '\\"')
                with os.fdopen(fd, "w", encoding="latin-1") as f:
                    f.write('[client]\nhost="%s"\nuser="%s"\npassword="%s"\n' % (esc(host), esc(user), esc(password)))
                args.append("--defaults-extra-file=" + tmp_cnf)  # ilk parametre olmali
            elif cnf:
                args.append("--defaults-extra-file=" + cnf)
            for extra in (["--routines", "--triggers"], []):
                ok, err = _run_dump(args + ["--default-character-set=binary", "--hex-blob", "--opt"] + extra
                                    + ["--databases", dbname], target)
                if ok:
                    return True, ""
                if "mysql.proc" not in err and "TRIGGER" not in err.upper():
                    break
            errors.append("%s: %s" % (label, err))
        finally:
            if tmp_cnf:
                try:
                    os.unlink(tmp_cnf)
                except OSError:
                    pass
    return False, " | ".join(errors)[:600]


def _run_dump(args, target):
    part = target + ".part"
    last = b""
    try:
        with tempfile.TemporaryFile() as errf:
            proc = subprocess.Popen(args, stdout=subprocess.PIPE, stderr=errf, stdin=subprocess.DEVNULL)
            with open(part, "wb") as raw, gzip.GzipFile(fileobj=raw, mode="wb") as out:
                os.chmod(part, 0o600)
                while True:
                    chunk = proc.stdout.read(65536)
                    if not chunk:
                        break
                    out.write(chunk)
                    last = (last + chunk)[-200:]
            code = proc.wait(timeout=60)
            errf.seek(0)
            err = errf.read()[-300:].decode("latin-1", "replace").strip()
        # mysqldump basariyla bitince son satira "Dump completed" yazar
        if code != 0 or b"Dump completed" not in last:
            os.unlink(part)
            return False, err or "yedek yarim kaldi (kod %s)" % code
        os.replace(part, target)
        return True, ""
    except Exception as e:
        if os.path.exists(part):
            os.unlink(part)
        return False, str(e)


def _backup_run():
    ok = False
    message = ""
    try:
        os.makedirs(BACKUP_DIR, mode=0o700, exist_ok=True)
        st = os.statvfs(BACKUP_DIR)
        if st.f_bavail * st.f_frsize < BACKUP_MIN_FREE:
            raise RuntimeError("diskte 500 MB'tan az bos yer var")
        folder = os.path.join(BACKUP_DIR, time.strftime("%Y%m%d_%H%M%S"))
        os.makedirs(folder, mode=0o700)
        files, errors = [], []
        for dbname in BACKUP_DBS:
            BACKUP_STATE["message"] = "%s yedekleniyor..." % dbname
            target = os.path.join(folder, dbname + ".sql.gz")
            done, err = _dump(dbname, target)
            if done:
                files.append({"db": dbname, "size": os.path.getsize(target)})
            else:
                errors.append("%s: %s" % (dbname, err))
        ok = not errors
        message = "Yedek alindi: %s" % folder if ok else "Yedek HATA: %s" % " ; ".join(errors)
        with open(os.path.join(folder, "meta.json"), "w") as f:
            json.dump({"ok": ok, "time": int(time.time()), "files": files, "error": " ; ".join(errors)}, f)
    except Exception as e:
        message = "Yedek HATA: %s" % e
    finally:
        BACKUP_STATE.update({"running": False, "ok": ok, "message": message[:700], "finished": int(time.time())})
        api.add_event("yedek", message[:200], None)
        BACKUP_LOCK.release()


def start_backup():
    if not BACKUP_LOCK.acquire(blocking=False):
        return 409, {"ok": False, "error": "yedek zaten aliniyor"}
    BACKUP_STATE.update({"running": True, "ok": None, "message": "basliyor...", "finished": None})
    threading.Thread(target=_backup_run, daemon=True).start()
    return 200, {"ok": True, "state": dict(BACKUP_STATE)}


def list_backups(limit=10):
    rows = []
    folders = sorted(glob.glob(os.path.join(BACKUP_DIR, "*")), reverse=True)
    for folder in folders:
        try:
            with open(os.path.join(folder, "meta.json")) as f:
                meta = json.load(f)
        except Exception:
            continue
        meta["folder"] = folder
        rows.append(meta)
    last_ok = next((r for r in rows if r.get("ok")), None)
    return {"ok": True, "time": int(time.time()), "state": dict(BACKUP_STATE), "count": len(rows),
            "last_ok": last_ok, "items": rows[:limit], "dir": BACKUP_DIR}



# ================================================================ game / mysql dosya yedegi (tar.gz)

FILE_BACKUP_DIR = "/root/panel_backups/dosya"
FILE_BACKUP_KEEP = 3            # her tur icin en fazla N yedek tutulur (disk dolmasin)
FILE_KINDS = {
    # tur: (kaynak dizin, arsiv adi, tar --exclude desenleri)
    "game": ("/usr/game", "game.tar.gz",
             ["*.core", "*.core.*", "game/panel_backups", "game/channel*/log/*", "game/auth/log/*", "game/db/log/*"]),
    "mysql": ("/var/db/mysql", "mysql.tar.gz", ["*.err", "*.pid", "*.sock", "*.core"]),
}
FILE_LOCK = threading.Lock()
FILE_STATE = {"running": False, "kind": "", "message": "", "ok": None, "finished": None}


def _file_backup_run(kind):
    src, name, excludes = FILE_KINDS[kind]
    ok = False
    message = ""
    folder = ""
    try:
        os.makedirs(FILE_BACKUP_DIR, mode=0o700, exist_ok=True)
        need = 0
        try:
            out = subprocess.run(["du", "-sk", src], stdout=subprocess.PIPE, timeout=120).stdout.split()
            need = int(out[0]) * 1024
        except Exception:
            pass
        st = os.statvfs(FILE_BACKUP_DIR)
        if st.f_bavail * st.f_frsize < max(BACKUP_MIN_FREE, need // 2):
            raise RuntimeError("diskte yeterli bos yer yok")
        folder = os.path.join(FILE_BACKUP_DIR, "%s_%s" % (kind, time.strftime("%Y%m%d_%H%M%S")))
        os.makedirs(folder, mode=0o700)
        target = os.path.join(folder, name)
        parent, base = os.path.split(src.rstrip("/"))
        cmd = ["/usr/bin/tar", "-czf", target + ".part"]
        for ex in excludes:
            cmd += ["--exclude", ex]
        cmd += ["-C", parent, base]
        FILE_STATE["message"] = "%s sikistiriliyor..." % name
        with tempfile.TemporaryFile() as errf:
            code = subprocess.call(cmd, stdout=subprocess.DEVNULL, stderr=errf, stdin=subprocess.DEVNULL)
            errf.seek(0)
            err = errf.read()[-300:].decode("latin-1", "replace").strip()
        # tar, calisirken degisen dosyalar icin 1 doner; arsiv yine de kullanilabilir
        if code not in (0, 1) or not os.path.isfile(target + ".part"):
            raise RuntimeError(err or "tar basarisiz (kod %s)" % code)
        os.replace(target + ".part", target)
        os.chmod(target, 0o600)
        size = os.path.getsize(target)
        ok = True
        message = "%s hazir: %s (%d MB)" % (name, target, size // 1048576)
        with open(os.path.join(folder, "meta.json"), "w") as f:
            json.dump({"ok": True, "kind": kind, "time": int(time.time()), "file": name, "size": size}, f)
        # eski yedekleri buda (yalniz bu panelin kendi klasorleri)
        old = sorted(glob.glob(os.path.join(FILE_BACKUP_DIR, kind + "_*")), reverse=True)[FILE_BACKUP_KEEP:]
        for d in old:
            shutil.rmtree(d, ignore_errors=True)
    except Exception as e:
        message = "%s yedegi HATA: %s" % (name, e)
        if folder and os.path.isdir(folder):
            shutil.rmtree(folder, ignore_errors=True)
    finally:
        FILE_STATE.update({"running": False, "kind": kind, "ok": ok, "message": message[:700], "finished": int(time.time())})
        api.add_event("yedek", message[:200], None)
        FILE_LOCK.release()


def start_file_backup(kind):
    if kind not in FILE_KINDS:
        return 400, {"ok": False, "error": "gecersiz tur"}
    if not FILE_LOCK.acquire(blocking=False):
        return 409, {"ok": False, "error": "baska bir dosya yedegi aliniyor"}
    FILE_STATE.update({"running": True, "kind": kind, "ok": None, "message": "basliyor...", "finished": None})
    threading.Thread(target=_file_backup_run, args=(kind,), daemon=True).start()
    return 200, {"ok": True, "state": dict(FILE_STATE)}


def list_file_backups(limit=6):
    rows = []
    for folder in sorted(glob.glob(os.path.join(FILE_BACKUP_DIR, "*")), reverse=True):
        try:
            with open(os.path.join(folder, "meta.json")) as f:
                meta = json.load(f)
        except Exception:
            continue
        meta["folder"] = folder
        rows.append(meta)
    return {"state": dict(FILE_STATE), "items": rows[:limit], "dir": FILE_BACKUP_DIR}


# ================================================================ HTTP

ACTIONS = ("job_start", "reboot_start", "reboot_cancel", "syserr", "db_backup", "db_backups", "crash_ack", "file_backup", "file_backups", "syserr_clear")


def handle(action, qs):
    """-> (http_kodu, sozluk)"""
    def arg(name, default=""):
        return (qs.get(name) or [default])[0]

    if action == "syserr":
        return 200, action_syserr()
    if action == "syserr_clear":
        return action_syserr_clear(arg("target").lower())
    if action == "db_backups":
        return 200, list_backups()
    if action == "db_backup":
        return start_backup()
    if action == "file_backup":
        return start_file_backup(arg("kind"))
    if action == "file_backups":
        return 200, dict(list_file_backups(), ok=True)
    if action == "job_start":
        return start_action_job(arg("action"), arg("target").lower(), arg("mem_force") == "1")
    if action == "reboot_cancel":
        return cancel_reboot()
    if action == "reboot_start":
        if not re.fullmatch(r"[0-9]{1,4}", arg("seconds", "60")):
            return 400, {"ok": False, "error": "sure gecersiz"}
        return start_reboot_job(int(arg("seconds", "60")), arg("mode", "reboot"), arg("bring", "running"),
                                arg("lock", "1") == "1", arg("force", "0") == "1")
    if action == "crash_ack":
        names = api.expand(arg("target").lower())
        if names is None:
            return 400, {"ok": False, "error": "bad target"}
        for n in names:
            if not api.core_pid(n):
                mark(n, False)
        return 200, {"ok": True}
    return 404, {"ok": False, "error": "unknown action"}
