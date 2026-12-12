#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Panel -> sunucu dosya yazici (elle dosya yukleme yerine).

freebsd_control_api.py tarafindan import edilir (/usr/game/panel_control/).

Uclar:
  GET  /file_status                       -> izinli dosyalar, cozulen yol, var mi, boyut
  POST /file_put {"name","content_b64"}   -> yedekle + atomik yaz

Guvenlik:
  * yalnizca BEYAZ LISTEDEKI dosya adlari yazilabilir (yol/dizin disaridan verilemez);
  * her yazimdan once eski dosya /usr/game/panel_backups/dosya/<ad>/<zaman> altina yedeklenir;
  * yazim atomiktir (gecici dosya + rename); izin/sahip eski dosyadan korunur.

Hedef yol cozumu (ilk eslesen kazanir):
  1) /usr/game/panel_control/files.json  {"fishing.txt": "/tam/yol/fishing.txt", ...}
  2) Dosya zaten su dizinlerden birindeyse orasi (db, locale/turkey, quest)
  3) VARSAYILAN dizin (asagidaki WHITELIST)
"""
from __future__ import print_function

import base64
import json
import os
import shutil
import threading
import time

GAME_DIR = "/usr/game"
DB_DIR = GAME_DIR + "/db"
LOCALE_DIR = GAME_DIR + "/share/locale/turkey"
QUEST_DIR = LOCALE_DIR + "/quest"
OVERRIDE = GAME_DIR + "/panel_control/files.json"
BACKUP_ROOT = GAME_DIR + "/panel_backups/dosya"
BACKUP_KEEP = 30
MAX_BYTES = 2 * 1024 * 1024
LOCK = threading.Lock()

# ad -> varsayilan dizin
WHITELIST = {
    "fishing.txt": LOCALE_DIR,
    "boss_notice.txt": LOCALE_DIR,
    "k_envanter_ek.txt": LOCALE_DIR,
    "gorev_kitaplari.txt": LOCALE_DIR,
    "gorev_kitap_data.lua": QUEST_DIR,
}
SEARCH_DIRS = (DB_DIR, LOCALE_DIR, QUEST_DIR)


class FileError(Exception):
    def __init__(self, message, code=400):
        Exception.__init__(self, message)
        self.code = code


def _overrides():
    try:
        with open(OVERRIDE, "r") as f:
            data = json.load(f)
        return data if isinstance(data, dict) else {}
    except Exception:
        return {}


def resolve(name):
    if name not in WHITELIST:
        raise FileError("izinsiz dosya adi")
    custom = _overrides().get(name)
    if isinstance(custom, str) and custom.startswith("/") and os.path.basename(custom) == name:
        return custom
    for d in SEARCH_DIRS:
        p = os.path.join(d, name)
        if os.path.isfile(p):
            return p
    return os.path.join(WHITELIST[name], name)


def action_status():
    rows = []
    for name in sorted(WHITELIST):
        p = resolve(name)
        ex = os.path.isfile(p)
        rows.append({"name": name, "path": p, "exists": ex,
                     "size": os.path.getsize(p) if ex else 0,
                     "dir_ok": os.path.isdir(os.path.dirname(p))})
    return {"ok": True, "files": rows}


def _backup(path, name):
    if not os.path.isfile(path):
        return None
    d = os.path.join(BACKUP_ROOT, name)
    os.makedirs(d, mode=0o700, exist_ok=True)
    stamp = time.strftime("%Y%m%d_%H%M%S")
    dst = os.path.join(d, stamp)
    shutil.copy2(path, dst)
    keep = sorted(os.listdir(d))
    for old in keep[:-BACKUP_KEEP]:
        try:
            os.remove(os.path.join(d, old))
        except OSError:
            pass
    return dst


def action_put(payload):
    if not isinstance(payload, dict):
        raise FileError("gecersiz govde")
    name = str(payload.get("name") or "")
    path = resolve(name)
    try:
        data = base64.b64decode(str(payload.get("content_b64") or ""), validate=True)
    except Exception:
        raise FileError("content_b64 gecersiz")
    if len(data) > MAX_BYTES:
        raise FileError("dosya cok buyuk", 413)
    d = os.path.dirname(path)
    if not os.path.isdir(d):
        raise FileError("hedef dizin yok: " + d, 500)
    with LOCK:
        backup = _backup(path, name)
        tmp = path + ".panel_tmp"
        try:
            with open(tmp, "wb") as f:
                f.write(data)
                f.flush()
                os.fsync(f.fileno())
            if os.path.isfile(path):
                st = os.stat(path)
                os.chmod(tmp, st.st_mode & 0o7777)
                try:
                    os.chown(tmp, st.st_uid, st.st_gid)
                except OSError:
                    pass
            else:
                os.chmod(tmp, 0o644)
            os.rename(tmp, path)
        finally:
            if os.path.exists(tmp):
                try:
                    os.remove(tmp)
                except OSError:
                    pass
    return {"ok": True, "name": name, "path": path, "bytes": len(data), "backup": backup}
