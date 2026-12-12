#!/usr/bin/env python3
"""Panel "Isinlanma Yuzugu" sayfasi icin quest yazici.

freebsd_control_api.py tarafindan import edilir (/usr/game/panel_control/).

Oyun duzeni (tespit):
  Yuzuk esyasi 40001 ("Isinlama yuzugu"), quest: /usr/game/share/locale/turkey/quest/teleport.lua
  (quest tpring: zone()/altmenu() tablolari, 2 adet "when login" seviye korumasi, "when 40001.use").
  quest_list -> teleport.lua zaten listede; ./qc teleport.lua  object/ altina derler;
  oyunda "RELOAD q" object/ klasorunu yeniden okur (reboot gerekmez).

Panel yalnizca teleport.lua icindeki su isaretli blogu yonetir:
    -- PANEL_TRING_BEGIN ... -- PANEL_TRING_END
Ilk yazimda mevcut "when 40001.use begin ... end" blogu (state'in son blogu) bu isaretli blokla
degistirilir; login korumalari ve zone() tablolari DOKUNULMAZ.

Guvenlik:
  * her yazimdan once teleport.lua /root/panel_backups/tring/<zaman>/ altina yedeklenir,
    ilk orijinal ayrica teleport.lua.orijinal olarak saklanir;
  * yeni dosya once gecici bir dizinde qc ile derlenir; basarisizsa canli dosyaya dokunulmaz;
  * canli derleme basarisiz olursa eski dosya geri konur ve yeniden derlenir.

Yurunebilirlik (server_attr): her harita parcasi (sectree 6400 birim, hucre 50 birim) LZO1X ile
sikistirilmistir; ATTR_BLOCK(1)|ATTR_OBJECT(128) olan hucreye isinlanmak istemciyi/oyuncuyu bozar.
tring_walk / tring_walkmany bunu kontrol eder, istenirse en yakin yurunebilir hucreyi onerir.

Uclar (freebsd_control_api.py):
  GET  /tring_walk?map=&x=&y=&snap=1    -> {walkable, snapped}
  POST /tring_walkmany {"points":[...]} -> toplu kontrol
  GET  /tring_get                       -> durum + yedek listesi
  POST /tring_apply   {"content_b64"}   -> blok degistir + derle
  POST /tring_restore {"name"}          -> yedekten geri don + derle
"""
from __future__ import print_function

import base64
import hashlib
import os
import re
import shutil
import subprocess
import tempfile
import threading
import time

QUEST_DIR = "/usr/game/share/locale/turkey/quest"
QUEST_FILE = "teleport.lua"
QUEST_PATH = os.path.join(QUEST_DIR, QUEST_FILE)
QUEST_NAME = "tpring"
QC = os.path.join(QUEST_DIR, "qc")
QC_SUPPORT = ("quest_functions", "questlib.lua", "locale.lua")
BACKUP_DIR = "/root/panel_backups/tring"
ORIGINAL = os.path.join(BACKUP_DIR, "teleport.lua.orijinal")
BACKUP_KEEP = 100
MAX_BLOCK = 256 * 1024
QC_TIMEOUT = 90

BEGIN = b"-- PANEL_TRING_BEGIN"
END = b"-- PANEL_TRING_END"
MARK_RE = re.compile(rb"[ \t]*" + re.escape(BEGIN) + rb".*?" + re.escape(END) + rb"[^\n]*\n?", re.S)
OLD_USE_RE = re.compile(rb"^[ \t]*when[ \t]+40001\.use[ \t]+begin[ \t]*\r?$", re.M)

LOCK = threading.Lock()
BACKUP_RE = re.compile(r"^[0-9]{8}_[0-9]{6}(_[0-9]+)?$")


class TringError(Exception):
    def __init__(self, message, code=400):
        Exception.__init__(self, message)
        self.code = code


def _read(path):
    try:
        with open(path, "rb") as f:
            return f.read()
    except FileNotFoundError:
        return None


def _write_atomic(path, data, mode=0o644):
    tmp = path + ".panel_tmp"
    with open(tmp, "wb") as f:
        f.write(data)
        f.flush()
        os.fsync(f.fileno())
    try:
        os.chmod(tmp, mode)
    except OSError:
        pass
    os.replace(tmp, path)


def _mode(path):
    try:
        return os.stat(path).st_mode & 0o7777
    except OSError:
        return 0o644


def _backup(data):
    os.makedirs(BACKUP_DIR, exist_ok=True)
    if not os.path.exists(ORIGINAL) and data is not None and BEGIN not in data:
        _write_atomic(ORIGINAL, data, 0o600)
    name = time.strftime("%Y%m%d_%H%M%S")
    n = 0
    while os.path.exists(os.path.join(BACKUP_DIR, name)):
        n += 1
        name = "%s_%d" % (time.strftime("%Y%m%d_%H%M%S"), n)
    d = os.path.join(BACKUP_DIR, name)
    os.makedirs(d)
    if data is not None:
        _write_atomic(os.path.join(d, QUEST_FILE), data, 0o600)
    names = sorted(x for x in os.listdir(BACKUP_DIR) if BACKUP_RE.match(x))
    for old in names[:-BACKUP_KEEP]:
        shutil.rmtree(os.path.join(BACKUP_DIR, old), ignore_errors=True)
    return name


def _qc(cwd, expect_object=True):
    """./qc teleport.lua ; (ok, cikti). Basari: rc 0 ve cikti 'QUEST : tpring' icerir."""
    if not os.path.isfile(QC):
        return False, "qc derleyicisi bulunamadi: " + QC
    try:
        p = subprocess.run([QC, QUEST_FILE], cwd=cwd, stdout=subprocess.PIPE,
                           stderr=subprocess.STDOUT, timeout=QC_TIMEOUT)
    except subprocess.TimeoutExpired:
        return False, "qc zaman asimina ugradi"
    out = p.stdout.decode("latin-1", "replace").strip()
    ok = p.returncode == 0 and ("QUEST : " + QUEST_NAME) in out
    if ok and expect_object and not os.path.isdir(os.path.join(cwd, "object", "40001")):
        ok = False
        out += "\n(object/40001 uretilmedi)"
    return ok, out[-1500:]


def _trial_compile(data):
    """Gecici dizinde derle; canli object/ klasorune dokunmaz."""
    tmp = tempfile.mkdtemp(prefix="tring_qc_")
    try:
        for name in ("qc",) + QC_SUPPORT:
            src = os.path.join(QUEST_DIR, name)
            if os.path.exists(src):
                shutil.copy2(src, os.path.join(tmp, name))
        os.makedirs(os.path.join(tmp, "object"))
        with open(os.path.join(tmp, QUEST_FILE), "wb") as f:
            f.write(data)
        # qc'nin kendi kopyasini kullan (yurutme izni korunur)
        os.chmod(os.path.join(tmp, "qc"), 0o755)
        p = subprocess.run([os.path.join(tmp, "qc"), QUEST_FILE], cwd=tmp, stdout=subprocess.PIPE,
                           stderr=subprocess.STDOUT, timeout=QC_TIMEOUT)
        out = p.stdout.decode("latin-1", "replace").strip()
        ok = p.returncode == 0 and ("QUEST : " + QUEST_NAME) in out and os.path.isdir(os.path.join(tmp, "object", "40001"))
        return ok, out[-1500:]
    except subprocess.TimeoutExpired:
        return False, "qc zaman asimina ugradi"
    finally:
        shutil.rmtree(tmp, ignore_errors=True)


def _merge(current, block):
    """teleport.lua icindeki paneli yonetilen blogu degistir (ilk seferde eski 40001.use blogunu)."""
    if not block.endswith(b"\n"):
        block += b"\n"
    wrapped = BEGIN + b" (panel yonetir - elle degistirmeyin)\n" + block + END + b"\n"
    if BEGIN in current:
        if current.count(BEGIN) != 1 or current.count(END) != 1:
            raise TringError("teleport.lua icinde isaret satirlari bozuk", 409)
        return MARK_RE.sub(lambda m: wrapped, current, count=1)
    m = OLD_USE_RE.search(current)
    if not m:
        raise TringError("teleport.lua icinde 'when 40001.use begin' blogu bulunamadi", 409)
    tail = re.search(rb"\n[ \t]*end[ \t]*\r?\n[ \t]*end[ \t\r\n]*\Z", current[m.end():])
    if not tail:
        raise TringError("teleport.lua sonu beklenen yapida degil (40001.use state'in son blogu olmali)", 409)
    start = m.start()
    cut = m.end() + tail.start()
    return current[:start] + wrapped + current[cut + 1:]


def _lua_check(block):
    if not isinstance(block, (bytes, bytearray)) or not block.strip():
        raise TringError("icerik bos")
    if len(block) > MAX_BLOCK:
        raise TringError("blok cok buyuk")
    if b"\x00" in block:
        raise TringError("gecersiz karakter")
    if BEGIN in block or END in block:
        raise TringError("blok isaret satirlari iceremez")
    if b"when 40001.use begin" not in block:
        raise TringError("blokta 'when 40001.use begin' yok")


def action_get():
    data = _read(QUEST_PATH)
    backups = []
    if os.path.isdir(BACKUP_DIR):
        for name in sorted((x for x in os.listdir(BACKUP_DIR) if BACKUP_RE.match(x)), reverse=True)[:30]:
            f = os.path.join(BACKUP_DIR, name, QUEST_FILE)
            backups.append({"name": name, "has_quest": os.path.isfile(f),
                            "size": os.path.getsize(f) if os.path.isfile(f) else 0})
    return {
        "ok": True,
        "path": QUEST_PATH,
        "exists": data is not None,
        "size": len(data) if data is not None else 0,
        "sha1": hashlib.sha1(data).hexdigest() if data is not None else None,
        "mtime": int(os.path.getmtime(QUEST_PATH)) if data is not None else None,
        "managed": bool(data and BEGIN in data),
        "original_saved": os.path.exists(ORIGINAL),
        "qc": os.path.isfile(QC),
        "backups": backups,
    }


def _deploy_full(new_data):
    """Kilit icinde: deneme derlemesi -> yedek -> yaz -> canli derle -> hata olursa geri al."""
    old = _read(QUEST_PATH)
    if old is None:
        raise TringError("teleport.lua bulunamadi: " + QUEST_PATH, 404)
    ok, out = _trial_compile(new_data)
    if not ok:
        raise TringError("Deneme derlemesi (qc) basarisiz, sunucudaki dosyaya dokunulmadi: " + out, 422)
    backup = _backup(old)
    mode = _mode(QUEST_PATH)
    _write_atomic(QUEST_PATH, new_data, mode)
    ok, out = _qc(QUEST_DIR)
    if ok:
        return {"ok": True, "backup": backup, "qc": out, "size": len(new_data),
                "sha1": hashlib.sha1(new_data).hexdigest()}
    _write_atomic(QUEST_PATH, old, mode)
    _qc(QUEST_DIR)
    raise TringError("Canli derleme (qc) basarisiz, eski dosya geri konuldu: " + out, 422)


def action_apply(payload):
    if not isinstance(payload, dict):
        raise TringError("istek gecersiz")
    try:
        block = base64.b64decode(str(payload.get("content_b64", "")), validate=True)
    except Exception:
        raise TringError("icerik cozulemedi")
    _lua_check(block)
    if not LOCK.acquire(timeout=5):
        raise TringError("baska bir tring islemi suruyor", 409)
    try:
        current = _read(QUEST_PATH)
        if current is None:
            raise TringError("teleport.lua bulunamadi: " + QUEST_PATH, 404)
        return _deploy_full(_merge(current, block))
    finally:
        LOCK.release()


def action_restore(payload):
    name = str((payload or {}).get("name", ""))
    if not BACKUP_RE.match(name):
        raise TringError("yedek adi gecersiz")
    data = _read(os.path.join(BACKUP_DIR, name, QUEST_FILE))
    if data is None:
        raise TringError("bu yedekte dosya yok", 404)
    if not LOCK.acquire(timeout=5):
        raise TringError("baska bir tring islemi suruyor", 409)
    try:
        res = _deploy_full(data)
        res["restored"] = name
        return res
    finally:
        LOCK.release()


# ---------------------------------------------------------------- yurunebilirlik (server_attr)

MAP_DIR = "/usr/game/share/locale/turkey/map"
SECTREE = 6400
CELL = 50
CELLS = SECTREE // CELL          # 128
BLOCK_MASK = 1 | 128             # ATTR_BLOCK | ATTR_OBJECT
SNAP_RADIUS = 40                 # hucre (2000 birim)
MAP_NAME_RE = re.compile(r"^[A-Za-z0-9_]{1,64}$")
_ATTR_CACHE = {}
_ATTR_ORDER = []
_ATTR_MAX = 40


def _lzo1x_decompress(src):
    """Saf Python LZO1X-1 acici (lzokay mantigi)."""
    n = len(src)
    ip = 0
    out = bytearray()
    state = 0
    if src[0] > 17:
        ln = src[0] - 17
        ip = 1
        out += src[ip:ip + ln]
        ip += ln
        state = 4 if ln >= 4 else ln
    while True:
        inst = src[ip]
        ip += 1
        if inst >= 64:
            ln = (inst >> 5) + 1
            d = ((inst >> 2) & 7) + (src[ip] << 3) + 1
            ip += 1
            ns = inst & 3
        elif inst >= 32:
            ln = inst & 31
            if ln == 0:
                ln = 31
                while src[ip] == 0:
                    ln += 255
                    ip += 1
                ln += src[ip]
                ip += 1
            ln += 2
            v = src[ip] | (src[ip + 1] << 8)
            ip += 2
            d = (v >> 2) + 1
            ns = v & 3
        elif inst >= 16:
            ln = inst & 7
            if ln == 0:
                ln = 7
                while src[ip] == 0:
                    ln += 255
                    ip += 1
                ln += src[ip]
                ip += 1
            ln += 2
            v = src[ip] | (src[ip + 1] << 8)
            ip += 2
            d = 16384 + ((inst & 8) << 11) + (v >> 2)
            ns = v & 3
            if d == 16384:
                break
        else:
            if state == 0:
                ln = inst
                if ln == 0:
                    ln = 15
                    while src[ip] == 0:
                        ln += 255
                        ip += 1
                    ln += src[ip]
                    ip += 1
                ln += 3
                out += src[ip:ip + ln]
                ip += ln
                state = 4
                continue
            if state < 4:
                ln = 2
                d = (inst >> 2) + (src[ip] << 2) + 1
            else:
                ln = 3
                d = (inst >> 2) + (src[ip] << 2) + 2049
            ip += 1
            ns = inst & 3
        if d > len(out):
            raise TringError("server_attr bozuk (LZO)", 500)
        start = len(out) - d
        if d >= ln:
            out += out[start:start + ln]
        else:
            for i in range(ln):
                out.append(out[start + i])
        if ns:
            out += src[ip:ip + ns]
            ip += ns
        state = ns
    return bytes(out)


def _map_attr(name):
    """{'w','h','bx','by','trees':{(tx,ty): bytes(16384) 1=engelli}} - son 6 harita onbellekte."""
    if not isinstance(name, str) or not MAP_NAME_RE.match(name):
        raise TringError("harita adi gecersiz")
    if name in _ATTR_CACHE:
        return _ATTR_CACHE[name]
    base = os.path.join(MAP_DIR, name)
    setting = _read(os.path.join(base, "Setting.txt"))
    attr = _read(os.path.join(base, "server_attr"))
    if setting is None or attr is None:
        raise TringError("harita bulunamadi: " + name, 404)
    vals = {}
    for line in setting.split(b"\n"):
        cols = line.split()
        if len(cols) >= 3 and cols[0].lower() in (b"mapsize", b"baseposition"):
            vals[cols[0].lower()] = (int(cols[1]), int(cols[2]))
    if b"mapsize" not in vals or b"baseposition" not in vals:
        raise TringError("Setting.txt okunamadi", 500)
    import struct
    w, h = struct.unpack("<ii", attr[:8])
    if not (0 < w <= 64 and 0 < h <= 64):
        raise TringError("server_attr basligi gecersiz", 500)
    bx, by = vals[b"baseposition"]
    # parca konumlari (sikistirilmis veri atlanir); cozme istenen parca icin tembel yapilir
    index = {}
    ip = 8
    for ty in range(h):
        for tx in range(w):
            size = struct.unpack("<I", attr[ip:ip + 4])[0]
            index[(tx, ty)] = (ip + 4, size)
            ip += 4 + size
    info = {"w": w, "h": h, "bx": bx, "by": by, "attr": attr, "index": index, "trees": {}}
    _ATTR_CACHE[name] = info
    _ATTR_ORDER.append(name)
    while len(_ATTR_ORDER) > _ATTR_MAX:
        _ATTR_CACHE.pop(_ATTR_ORDER.pop(0), None)
    return info


def _tree(info, key):
    tree = info["trees"].get(key)
    if tree is None:
        loc = info["index"].get(key)
        if loc is None:
            return None
        raw = _lzo1x_decompress(info["attr"][loc[0]:loc[0] + loc[1]])
        if len(raw) != 4 * CELLS * CELLS:
            raise TringError("server_attr parca boyutu hatali", 500)
        # DWORD (LE) alt bayt: ATTR_BLOCK=1, ATTR_OBJECT=128 -> ilk bayt yeterli
        tree = bytes(1 if (b & BLOCK_MASK) else 0 for b in raw[0::4])
        info["trees"][key] = tree
    return tree


def _blocked(info, ax, ay):
    """True=engelli, False=yurunebilir, None=harita disi."""
    lx, ly = ax - info["bx"], ay - info["by"]
    if lx < 0 or ly < 0:
        return None
    tx, ty = lx // SECTREE, ly // SECTREE
    tree = _tree(info, (tx, ty))
    if tree is None:
        return None
    cx, cy = (lx % SECTREE) // CELL, (ly % SECTREE) // CELL
    return bool(tree[cy * CELLS + cx])


def action_walk(name, ax, ay, snap=True):
    info = _map_attr(name)
    ax, ay = int(ax), int(ay)
    b = _blocked(info, ax, ay)
    res = {"ok": True, "map": name, "x": ax, "y": ay, "walkable": b is False, "inside": b is not None, "snapped": None}
    if b is False or not snap:
        return res
    best = None
    for r in range(1, SNAP_RADIUS + 1):
        for dy in range(-r, r + 1):
            for dx in range(-r, r + 1):
                if max(abs(dx), abs(dy)) != r:
                    continue
                nx, ny = ax + dx * CELL, ay + dy * CELL
                if _blocked(info, nx, ny) is False:
                    d = dx * dx + dy * dy
                    if best is None or d < best[0]:
                        best = (d, nx, ny)
        if best:
            break
    if best:
        # hucre ortasina al
        res["snapped"] = {"x": best[1], "y": best[2], "cells": int(round(best[0] ** 0.5))}
    return res


def action_walkmany(payload):
    pts = (payload or {}).get("points")
    if not isinstance(pts, list) or len(pts) > 200:
        raise TringError("points gecersiz")
    out = []
    for p in pts:
        try:
            r = action_walk(str(p.get("map", "")), int(p["x"]), int(p["y"]), snap=False)
            out.append({"walkable": r["walkable"], "inside": r["inside"]})
        except (TringError, KeyError, ValueError, TypeError):
            out.append({"walkable": None, "inside": None})
    return {"ok": True, "results": out}
