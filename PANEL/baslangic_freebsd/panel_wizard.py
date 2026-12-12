# -*- coding: utf-8 -*-
"""Kurulum Sihirbazi V2 icin VDS tarafi uclar (freebsd_control_api.py tarafindan yuklenir).

  GET  /tunnel?port=P          Ham TCP tuneli: HTTP istegi -> 127/HOST_IP:P (hosting yalniz 8080'e cikabilirken
                               panelin oyun portlarina / P2P'ye ulasmasini saglar). Yalniz bilinen core portlari.
  GET  /wz_ports               Calisan kanal / core listesi + dinlenen portlar (sihirbaz otomatik port algilama)
  GET  /wz_info                Sade kurulum: acik kanallar, portlar, adminpage_password, saat — CONFIG'ten CANLI okunur
  GET  /wz_ping                Gecikme olcumu icin hafif yanit (+ sistem ozeti: cpu/ram/disk)
  GET  /wz_pass_set?pass=XXXX  Tum core CONFIG dosyalarina ADMINPAGE_PASSWORD yazar (once yedek).
                               ?dry=1 yalniz hangi dosyalarin degisecegini soyler.
Tum uclar ana API'nin X-Control-Token dogrulamasindan sonra cagrilir.
"""
from __future__ import print_function

import os
import re
import select
import shutil
import socket
import sys
import time

API = None  # init() ile ana modul atanir

WZ_ACTIONS = ("wz_ports", "wz_ping", "wz_pass_set", "wz_info")
BACKUP_DIR = "/root/panel_backups/config"
PASS_RE = re.compile(r"^[A-Za-z0-9_\-]{10,40}$")


def init(api_module):
    global API
    API = api_module


def _known_ports():
    """Tunelin ulasabilecegi portlar: yalniz bu sunucudaki oyun core'larinin ana ve P2P portlari."""
    ports = set()
    try:
        for name in API.core_table():
            for fn in ("core_port", "core_p2p_port"):
                try:
                    p = getattr(API, fn)(name)
                except Exception:
                    p = None
                if p:
                    ports.add(int(p))
    except Exception:
        pass
    return ports


def tunnel(handler, qs):
    """HTTP -> ham TCP tuneli. Basarili olursa baglanti kapanana kadar bloklar."""
    try:
        port = int((qs.get("port") or ["0"])[0])
    except ValueError:
        port = 0
    if port not in _known_ports():
        return handler._json(403, {"ok": False, "error": "port izinli degil"})
    host = getattr(API, "HOST_IP", None) or "127.0.0.1"
    up = None
    for h in (host, "127.0.0.1"):
        try:
            up = socket.create_connection((h, port), 3)
            break
        except Exception:
            up = None
    if up is None:
        return handler._json(502, {"ok": False, "error": "oyun portuna baglanilamadi"})
    cli = handler.connection
    try:
        cli.sendall(b"HTTP/1.0 200 OK\r\nConnection: close\r\n\r\n")
        cli.setblocking(True)
        up.setblocking(True)
        idle = 0
        while idle < 120:
            r, _, _ = select.select([cli, up], [], [], 1.0)
            if not r:
                idle += 1
                continue
            idle = 0
            for s in r:
                data = s.recv(65536)
                if not data:
                    return
                (up if s is cli else cli).sendall(data)
    except Exception:
        pass
    finally:
        try:
            up.close()
        except Exception:
            pass


def _listening_ports():
    out = {}
    try:
        code, txt = API.run(["/usr/bin/sockstat", "-4", "-l"], timeout=8)
        for line in txt.splitlines()[1:]:
            parts = line.split()
            if len(parts) >= 6 and parts[4].upper().startswith("TCP"):
                m = re.search(r":(\d+)$", parts[5])
                if m:
                    out[int(m.group(1))] = parts[1]
    except Exception:
        pass
    return out


def ports():
    st = API.status_all()
    listening = _listening_ports()
    chans = []
    for s in st.get("services", []):
        if re.match(r"^ch\d+$", s.get("name", "")):
            p = s.get("port")
            chans.append({"name": s["name"], "port": p, "running": bool(s.get("running")),
                          "listening": bool(p and int(p) in listening)})
    return {"ok": True, "channels": chans, "open_ports": sorted(p for p in listening if 1024 < p < 65536),
            "time": int(time.time())}


def ping():
    info = {}
    try:
        info = API.system_info()
    except Exception:
        pass
    keep = ("cpu_pct", "ncpu", "ram", "ram_pct", "disk", "disk_pct", "swap_pct", "load", "uptime", "ip")
    return {"ok": True, "t": time.time(), "time": int(time.time()), "system": dict((k, info[k]) for k in keep if k in info)}


def _set_adminpass(password, dry):
    changed = []
    stamp = time.strftime("%Y%m%d%H%M%S")
    for rel, path in API.config_cores():
        with open(path, "rb") as f:
            data = f.read()
        lines = data.splitlines(True)
        out, found = [], False
        for ln in lines:
            if API.config_line_key(ln) == "adminpage_password":
                eol = b"\r\n" if ln.endswith(b"\r\n") else b"\n"
                out.append(("ADMINPAGE_PASSWORD: %s" % password).encode("latin-1") + eol)
                found = True
            else:
                out.append(ln)
        if not found:
            if out and not out[-1].endswith(b"\n"):
                out[-1] += b"\n"
            out.append(("ADMINPAGE_PASSWORD: %s\n" % password).encode("latin-1"))
        changed.append(rel)
        if dry:
            continue
        bd = os.path.join(BACKUP_DIR, stamp, rel.replace("/", "_"))
        try:
            os.makedirs(bd)
        except OSError:
            pass
        shutil.copy2(path, os.path.join(bd, "CONFIG"))
        tmp = path + ".wz_tmp"
        with open(tmp, "wb") as f:
            f.write(b"".join(out))
        shutil.copymode(path, tmp)
        os.replace(tmp, path)
    return {"ok": True, "dry": bool(dry), "files": changed, "backup": None if dry else os.path.join(BACKUP_DIR, stamp),
            "note": "Degisiklik icin ilgili core'lar yeniden baslatilmalidir"}


def handle(action, qs):
    """-> (http_kodu, sozluk)"""
    if action == "wz_ports":
        return 200, ports()
    if action == "wz_info":
        return 200, info()
    if action == "wz_ping":
        return 200, ping()
    if action == "wz_pass_set":
        pw = (qs.get("pass") or [""])[0]
        if not PASS_RE.match(pw):
            return 400, {"ok": False, "error": "sifre 10-40 karakter ve yalniz harf/rakam/_/- olmali"}
        dry = ((qs.get("dry") or ["0"])[0]) == "1"
        if not API.ACTION_LOCK.acquire(timeout=5):
            return 409, {"ok": False, "error": "baska bir islem suruyor"}
        try:
            return 200, _set_adminpass(pw, dry)
        finally:
            API.ACTION_LOCK.release()
    return 404, {"ok": False, "error": "unknown action"}


# ---------------------------------------------------------------- Sade kurulum: canli bilgi ucu

def _cfg_value(path, key):
    """CONFIG'ten (buyuk/kucuk harf duyarsiz) son gecerli deger; yoksa None."""
    val = None
    try:
        with open(path, "rb") as f:
            for ln in f.read().splitlines():
                if API.config_line_key(ln) == key.lower():
                    val = ln.split(b":", 1)[1].strip().decode("latin-1")
    except Exception:
        pass
    return val


def info():
    """Panelin ihtiyac duydugu her sey: acik kanallar/portlar, adminpage sifresi, saat. Her cagrida CONFIG'ten canli okunur."""
    # status_all() sistem bilgisi/surec okumada hata verse bile kanallar CONFIG'ten okunabilsin (oyun cokmus olabilir)
    try:
        st = API.status_all()
    except Exception as e:
        sys.stderr.write("wz_info: status_all hatasi: %r\n" % (e,))
        st = {}
    running = dict((s["name"], s) for s in st.get("services", []))
    chans, p2p, passwords = [], [], set()
    auth_port = None
    for name in sorted(API.core_table()):
        if name == "auth":
            auth_port = API.core_port("auth")
    for rel, path in API.config_cores():
        pw = _cfg_value(path, "ADMINPAGE_PASSWORD")
        if pw:
            passwords.add(pw)
        m = re.match(r"^channel(\d+)(?:/core\d+)?$", rel)
        if m:
            cname = "ch" + m.group(1)
            port = None
            try:
                port = int(_cfg_value(path, "PORT") or 0) or None
            except ValueError:
                pass
            pp = None
            try:
                pp = int(_cfg_value(path, "P2P_PORT") or 0) or None
            except ValueError:
                pass
            if pp:
                p2p.append(pp)
            if port:
                if not any(c["name"] == cname for c in chans):
                    chans.append({"name": cname, "port": port, "running": bool(running.get(cname, {}).get("running"))})
    off = int(-time.altzone if time.localtime().tm_isdst > 0 else -time.timezone)
    return {"ok": True, "channels": chans, "p2p_ports": sorted(set(p2p)), "auth_port": auth_port,
            "adminpage_password": sorted(passwords)[0] if len(passwords) == 1 else None,
            "adminpage_password_conflict": len(passwords) > 1, "ip": getattr(API, "HOST_IP", None),
            "time": int(time.time()), "utc_offset": off, "api_version": 3}
