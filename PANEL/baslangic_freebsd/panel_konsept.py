#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Oyun Yapisi & Akilli Drop Donusturucu: sunucu tarafi dosya yedegi / geri donus / special_item_group filtresi.

freebsd_control_api.py tarafindan import edilir (/usr/game/panel_control/).

Uclar:
  GET  /konsept_yedek?etiket=..     tum CONFIG + mob_drop_item.txt + special_item_group.txt yedegi
  GET  /konsept_liste               yedek listesi
  GET  /konsept_geri?id=..          CONFIG + special_item_group.txt dosyalarini geri yukler (once guvenlik yedegi)
  GET  /konsept_sil?id=..           tek yedegi siler
  POST /konsept_special {"sil":[vnum,..],"dry":0|1}   special_item_group.txt'ten esya satirlarini temiz siler (once yedek)

Yedekler: /usr/game/panel_backups/konsept/<id>/ (CONFIG__<core>, mob_drop_item.txt, special_item_group.txt, meta.json)
Guvenlik: yol disaridan verilemez; id yalniz rakam/alt cizgi; yazim atomiktir; dosya sahibi/izni korunur.
"""
from __future__ import print_function

import json
import os
import re
import shutil
import threading
import time

api = None
LOCK = threading.Lock()
KEEP = 40
ACTIONS = ("konsept_yedek", "konsept_liste", "konsept_geri", "konsept_sil", "konsept_special")
ID_RE = re.compile(r"^[0-9]{8}_[0-9]{6}_[0-9]{3}$")
ENTRY_RE = re.compile(rb"^(\s*)(\d+)(\s+)(\d+)(\s+\d+\s+\d+.*)$")


def init(api_module):
    global api
    api = api_module


def _root():
    return os.path.join(api.GAME_DIR, "panel_backups", "konsept")


def _locale():
    return os.path.join(api.GAME_DIR, "share", "locale", "turkey")


def _txt_files():
    return {"mob_drop_item.txt": os.path.join(_locale(), "mob_drop_item.txt"),
            "special_item_group.txt": os.path.join(_locale(), "special_item_group.txt")}


def _read(path):
    with open(path, "rb") as f:
        return f.read()


def _write_atomic(path, data):
    if os.path.exists(path):
        api.write_atomic(path, data)
        return
    with open(path, "wb") as f:
        f.write(data)


def _prune():
    try:
        ids = sorted(d for d in os.listdir(_root()) if ID_RE.match(d))
    except OSError:
        return
    for old in ids[:-KEEP]:
        shutil.rmtree(os.path.join(_root(), old), ignore_errors=True)


def make_backup(label):
    stamp = "%s_%03d" % (time.strftime("%Y%m%d_%H%M%S"), int(time.time() * 1000) % 1000)
    d = os.path.join(_root(), stamp)
    os.makedirs(d, mode=0o700)
    files = []
    for core, path in api.config_cores():
        name = "CONFIG__" + core.replace("/", "_")
        shutil.copy2(path, os.path.join(d, name))
        files.append({"name": name, "core": core})
    for name, path in _txt_files().items():
        if os.path.isfile(path):
            shutil.copy2(path, os.path.join(d, name))
            files.append({"name": name, "core": ""})
    meta = {"id": stamp, "label": str(label)[:80], "time": int(time.time()), "files": files}
    with open(os.path.join(d, "meta.json"), "w") as f:
        json.dump(meta, f)
    os.chmod(d, 0o700)  # CONFIG icinde sifre var
    _prune()
    return meta


def _meta(i):
    try:
        with open(os.path.join(_root(), i, "meta.json")) as f:
            return json.load(f)
    except Exception:
        return None


def action_liste():
    out = []
    try:
        ids = sorted((d for d in os.listdir(_root()) if ID_RE.match(d)), reverse=True)
    except OSError:
        ids = []
    for i in ids:
        m = _meta(i)
        if m:
            out.append({"id": i, "label": m.get("label", ""), "time": m.get("time", 0), "files": len(m.get("files", []))})
    return {"ok": True, "yedekler": out}


def action_geri(i):
    if not ID_RE.match(i or ""):
        return 400, {"ok": False, "error": "gecersiz yedek kimligi"}
    m = _meta(i)
    if not m:
        return 404, {"ok": False, "error": "yedek bulunamadi"}
    d = os.path.join(_root(), i)
    cores = dict((c, p) for c, p in api.config_cores())
    txt = _txt_files()
    plan = []
    for fi in m.get("files", []):
        src = os.path.join(d, fi["name"])
        if not os.path.isfile(src):
            continue
        if fi["name"].startswith("CONFIG__") and fi.get("core") in cores:
            plan.append((src, cores[fi["core"]]))
        elif fi["name"] == "special_item_group.txt":
            plan.append((src, txt["special_item_group.txt"]))
    if not plan:
        return 400, {"ok": False, "error": "geri yuklenecek dosya yok"}
    guvenlik = make_backup("geri-donus-oncesi (" + i + ")")
    for src, dst in plan:
        _write_atomic(dst, _read(src))
    return 200, {"ok": True, "geri_yuklenen": len(plan), "guvenlik_yedegi": guvenlik["id"]}


def action_sil(i):
    if not ID_RE.match(i or ""):
        return 400, {"ok": False, "error": "gecersiz yedek kimligi"}
    shutil.rmtree(os.path.join(_root(), i), ignore_errors=True)
    return 200, {"ok": True}


def filter_special(data, remove):
    """Bayt-guvenli: 'Group' bloklarindaki '<sira> <vnum> <adet> <sans>' satirlarindan vnum listesindekileri
    siler, kalan satirlari blok icinde yeniden numaralar. Tum satirlari silinecek (bosalacak) grup OLDUGU GIBI
    birakilir (bos grup oyunu cokertebilir). -> (yeni_veri, silinen, etkilenen_grup, korunan_bos_grup)"""
    NL = chr(10).encode("ascii")
    CR = chr(13).encode("ascii")
    lines = data.split(NL)
    starts = [i for i, ln in enumerate(lines) if ln.rstrip(CR).strip().lower().startswith(b"group")]
    if not starts:
        return data, 0, 0, 0
    starts.append(len(lines))
    out = list(lines[:starts[0]])
    removed = touched = kept_empty = 0
    for gi in range(len(starts) - 1):
        blk = lines[starts[gi]:starts[gi + 1]]
        ents = [ENTRY_RE.match(ln.rstrip(CR)) for ln in blk]
        kill = [bool(m) and int(m.group(4)) in remove for m in ents]
        if any(ents) and all(k for k, m in zip(kill, ents) if m):
            kept_empty += 1
            out.extend(blk)
            continue
        if not any(kill):
            out.extend(blk)
            continue
        touched += 1
        idx = 0
        for ln, m, k in zip(blk, ents, kill):
            if k:
                removed += 1
                continue
            if m:
                idx += 1
                cr = CR if ln.endswith(CR) else b""
                ln = m.group(1) + str(idx).encode("ascii") + m.group(3) + m.group(4) + m.group(5) + cr
            out.append(ln)
    return NL.join(out), removed, touched, kept_empty



def action_special(body):
    if not isinstance(body, dict):
        return 400, {"ok": False, "error": "gecersiz govde"}
    try:
        remove = set(int(x) for x in (body.get("sil") or []))
    except (TypeError, ValueError):
        return 400, {"ok": False, "error": "sil listesi gecersiz"}
    if not remove or len(remove) > 20000:
        return 400, {"ok": False, "error": "vnum listesi bos veya cok buyuk"}
    path = _txt_files()["special_item_group.txt"]
    if not os.path.isfile(path):
        return 404, {"ok": False, "error": "special_item_group.txt bulunamadi"}
    new, n, g, ke = filter_special(_read(path), remove)
    if body.get("dry") or n == 0:
        return 200, {"ok": True, "dry": bool(body.get("dry")), "silinecek": n, "grup": g, "korunan_bos_grup": ke}
    make_backup("special_item_group temizligi oncesi")
    _write_atomic(path, new)  # mtime degisir -> oyun cekirdegi canli yeniden okur
    return 200, {"ok": True, "dry": False, "silinen": n, "grup": g, "korunan_bos_grup": ke}


def handle(action, qs, body=None):
    def arg(name):
        return ((qs.get(name) or [""])[0] or "").strip()
    try:
        with LOCK:
            if action == "konsept_liste":
                return 200, action_liste()
            if action == "konsept_yedek":
                return 200, {"ok": True, "yedek": make_backup(arg("etiket") or "elle")}
            if action == "konsept_geri":
                return action_geri(arg("id"))
            if action == "konsept_sil":
                return action_sil(arg("id"))
            if action == "konsept_special":
                return action_special(body)
    except Exception as e:  # noqa
        return 500, {"ok": False, "error": "konsept: %s" % e}
    return 404, {"ok": False, "error": "unknown action"}
