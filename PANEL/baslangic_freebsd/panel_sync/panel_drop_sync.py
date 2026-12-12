#!/usr/bin/env python3
# -*- coding: utf-8 -*-
from __future__ import print_function
import os, subprocess, sys, time, traceback, shutil

def _load_env(path):
    """KEY=VALUE satirlarini ortama yukler (rc betigi env dosyasini yuklemez; zaten tanimli olan degiskenler korunur)."""
    try:
        with open(path) as f:
            for ln in f:
                ln = ln.strip()
                if not ln or ln.startswith("#") or "=" not in ln:
                    continue
                k, v = ln.split("=", 1)
                os.environ.setdefault(k.strip(), v.strip())
    except (IOError, OSError):
        pass

_load_env(os.environ.get("DROP_ENV_FILE", "/usr/game/panel_sync/panel_drop_sync.env"))
# rc ile acilan servisin PATH'inde /usr/local/bin olmaz: mysql istemcisi orada
os.environ["PATH"] = os.environ.get("PATH", "") + ":/usr/local/bin:/usr/local/sbin:/usr/bin:/bin:/usr/sbin:/sbin"
LOCALE_DIR = os.environ.get("DROP_LOCALE_DIR", "/usr/game/share/locale/turkey")
MOB_TXT = os.environ.get("DROP_MOB_TXT", os.path.join(LOCALE_DIR, "mob_drop_item.txt"))
COMMON_TXT = os.environ.get("DROP_COMMON_TXT", os.path.join(LOCALE_DIR, "common_drop_item.txt"))
EXPORTER = os.environ.get("DROP_EXPORTER", "/usr/game/panel_sync/sql_drop_to_txt.py")
HOST = os.environ.get("MYSQL_HOST", "127.0.0.1")
USER = os.environ.get("MYSQL_USER", "beststudio")
PASS = os.environ.get("MYSQL_PASS", "")
DB = os.environ.get("MYSQL_DB", "player")
INTERVAL = float(os.environ.get("DROP_INTERVAL", "2"))
LOG_PATH = os.environ.get("DROP_SYNC_LOG", "/var/log/panel_drop_sync.log")

def log(msg):
    line = time.strftime("%Y-%m-%d %H:%M:%S") + " " + msg
    print(line, flush=True)
    try:
        open(LOG_PATH, "a").write(line + "\n")
    except Exception:
        pass

def mysql_query(sql):
    cmd = ["mysql", "-h", HOST, "-u", USER, "-p" + PASS, "-N", "-B", DB, "-e", sql]
    p = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    err = (p.stderr or b"").decode("utf-8", "replace")
    if p.returncode != 0:
        clean = "\n".join(ln for ln in err.splitlines() if "Using a password" not in ln and ln.strip())
        if clean: raise RuntimeError(clean or err)
    return (p.stdout or b"").decode("utf-8", "replace")

def ensure_flag():
    try:
        mysql_query("CREATE TABLE IF NOT EXISTS panel_reload_flag (id TINYINT NOT NULL PRIMARY KEY DEFAULT 1, reload_drop TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB")
        mysql_query("INSERT IGNORE INTO panel_reload_flag (id) VALUES (1)")
    except Exception as e:
        log("ensure_flag: %s" % e)

def flag_get():
    try:
        return mysql_query("SELECT reload_drop FROM panel_reload_flag WHERE id=1").strip().split("\n")[0].strip() == "1"
    except Exception as e:
        log("flag_get: %s" % e); return False

def flag_clear():
    try: mysql_query("UPDATE panel_reload_flag SET reload_drop=0 WHERE id=1")
    except Exception as e: log("flag_clear: %s" % e)

def safe_publish(src):
    """Ayni dizin/hardlink ise sadece utime — ASLA rm yapma."""
    if not os.path.isfile(src):
        log("publish skip (yok): %s" % src); return
    dests = [
        "/usr/game/channel1/locale/turkey/" + os.path.basename(src),
        "/usr/game/channel1/core1/locale/turkey/" + os.path.basename(src),
        "/usr/game/game99/locale/turkey/" + os.path.basename(src),
    ]
    os.utime(src, None)
    for dest in dests:
        try:
            ddir = os.path.dirname(dest)
            if not os.path.isdir(ddir):
                continue
            if os.path.exists(dest) and os.path.samefile(src, dest):
                os.utime(dest, None); log("touch same: %s" % dest); continue
            if os.path.samefile(os.path.dirname(src), ddir):
                os.utime(src, None); log("samedir: %s" % ddir); continue
            shutil.copy2(src, dest); os.utime(dest, None); log("copy: %s" % dest)
        except Exception as e:
            log("publish fail %s: %s" % (dest, e))

def export_txt():
    cmd = [sys.executable or "python3", os.path.abspath(EXPORTER),
           "--host", HOST, "--user", USER, "--password", PASS, "--db", DB,
           "--mob-out", MOB_TXT, "--common-out", COMMON_TXT]
    p = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    err = (p.stderr or b"").decode("utf-8", "replace")
    out = (p.stdout or b"").decode("utf-8", "replace")
    if p.returncode != 0:
        raise RuntimeError(err or out or ("export exit %d" % p.returncode))
    safe_publish(MOB_TXT)
    safe_publish(COMMON_TXT)
    return (err or out).strip()

def handle_reload():
    log("PANEL SEND: drop reload — exporting TXT…")
    detail = export_txt()
    for ln in detail.splitlines():
        log("  " + ln)
    flag_clear()
    log("flag cleared reload_drop=0")

def main():
    if not PASS:
        log("FATAL MYSQL_PASS bos"); return 1
    log("panel_drop_sync start (COMMON ON) mob=%s common=%s" % (MOB_TXT, COMMON_TXT))
    ensure_flag()
    while True:
        try:
            if flag_get(): handle_reload()
        except Exception:
            log("ERROR:\n" + traceback.format_exc()); flag_clear()
        time.sleep(INTERVAL)

if __name__ == "__main__":
    try: sys.exit(main() or 0)
    except KeyboardInterrupt: log("stop"); sys.exit(0)
