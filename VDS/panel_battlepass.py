#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Panel -> Battle Pass dosya yoneticisi (battlepass_config.txt + battlepass_players/*.txt).

freebsd_control_api.py tarafindan import edilir. Oyun cekirdegi (char_pass.cpp) bu dosyalari okur:
  battlepass_config.txt          FINAL_REWARD / DO_MISSION / REWARDS_AND_NAME / MONTH_SEASON
  battlepass_players/<isim>.txt  her gorev icin  MISSION <sayac> <durum>

Uclar (hepsi token'li):
  GET  /bp_get                   config'i ayristirip JSON doner
  POST /bp_put  {season,final,missions}   dogrular, yedekler, atomik yazar, oyuncu dosyalarini gorev sayisina esitler
  GET  /bp_players               oyuncu ilerlemeleri
  POST /bp_reset {name|"*"}      ilerlemeyi sifirlar (yedekli)
"""
from __future__ import print_function

import json
import os
import re
import shutil
import threading
import time

LOCALE_DIR = "/usr/game/share/locale/turkey"
CONFIG = LOCALE_DIR + "/battlepass_config.txt"
PLAYERS = LOCALE_DIR + "/battlepass_players"
BACKUP_ROOT = "/usr/game/panel_backups/battlepass"
BACKUP_KEEP = 40
MAX_MISSIONS = 60
MAX_LINE = 240          # cekirdek satiri 256 bayt tamponla okur
LOCK = threading.Lock()

# oyunda gercekten tetikleyicisi olan gorev turleri (cekirdek kaynagindan)
TYPES = (1, 2, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14)
NAME_RE = re.compile(r"^[^\s/\\\x00]{1,40}$")


class BpError(Exception):
    def __init__(self, message, code=400):
        Exception.__init__(self, message)
        self.code = code


def _ints(parts, n):
    out = []
    for i in range(n):
        try:
            out.append(int(parts[i]))
        except (IndexError, ValueError):
            out.append(0)
    return out


def parse_config(text):
    cfg = {"season": 0, "final": {"items": []}, "missions": [], "raw_header": []}
    cur = None
    for line in text.splitlines():
        s = line.strip()
        if not s or s.startswith("//") or s.startswith("#"):
            continue
        p = s.split()
        k = p[0]
        if k == "MONTH_SEASON":
            cfg["season"] = _ints(p[1:], 1)[0]
        elif k == "FINAL_REWARD":
            v = _ints(p[1:], 6)
            cfg["final"] = {"items": [{"vnum": v[0], "count": v[1]}, {"vnum": v[2], "count": v[3]}, {"vnum": v[4], "count": v[5]}]}
        elif k == "DO_MISSION":
            v = _ints(p[1:], 3)
            cur = {"type": v[0], "vnum": v[1], "count": v[2], "items": [], "affect": 0, "efsun_type": 0, "efsun_value": 0,
                   "efsun_text": "", "name": ""}
            cfg["missions"].append(cur)
        elif k == "REWARDS_AND_NAME" and cur is not None:
            v = _ints(p[1:], 9)
            cur["items"] = [{"vnum": v[0], "count": v[1]}, {"vnum": v[2], "count": v[3]}, {"vnum": v[4], "count": v[5]}]
            cur["affect"], cur["efsun_type"], cur["efsun_value"] = v[6], v[7], v[8]
            cur["efsun_text"] = p[10] if len(p) > 10 else ""
            cur["name"] = p[11] if len(p) > 11 else ""
    return cfg


def _tok(v, label):
    v = str(v or "").strip()
    v = re.sub(r"\s+", "#", v)
    if not v:
        raise BpError(label + " bos olamaz")
    try:
        v.encode("ascii")
    except UnicodeEncodeError:
        raise BpError(label + " yalnizca ASCII karakter icermeli")
    if len(v) > 60:
        raise BpError(label + " cok uzun (en fazla 60)")
    return v


def _pos(v, label, lo=0, hi=2147483647):
    try:
        n = int(v)
    except (TypeError, ValueError):
        raise BpError(label + " sayi olmali")
    if n < lo or n > hi:
        raise BpError("%s %d..%d araliginda olmali" % (label, lo, hi))
    return n


def build_config(data):
    season = _pos(data.get("season", 0), "Sezon ayi", 0, 11)
    fin = data.get("final") or {}
    fitems = list(fin.get("items") or [])[:3]
    while len(fitems) < 3:
        fitems.append({"vnum": 0, "count": 0})
    fl = []
    for it in fitems:
        v = _pos(it.get("vnum", 0), "Final odul vnum")
        c = _pos(it.get("count", 0), "Final odul adet", 0, 65535)
        fl += [v, c if v else 0]
    missions = data.get("missions") or []
    if not 1 <= len(missions) <= MAX_MISSIONS:
        raise BpError("Gorev sayisi 1..%d olmali" % MAX_MISSIONS)
    out = ["// Panel tarafindan olusturuldu - " + time.strftime("%Y-%m-%d %H:%M:%S"),
           "// TYPE 1 = Esya kullan (vnum)      TYPE 2 = Canavar kes (vnum)   TYPE 5 = Esya uret (cube)",
           "// TYPE 6 = Balik tut               TYPE 7 = Canavara hasar       TYPE 8 = Oyuncuya hasar",
           "// TYPE 9 = Yang topla              TYPE 10 = Esya topla (vnum)   TYPE 11 = Tek vurusta oyuncuya hasar",
           "// TYPE 12 = Oyuncu oldur           TYPE 13 = Bagirma mesaji      TYPE 14 = Biyolog gorevi bitir",
           "",
           "Group Set Season", "{", "\tMONTH_SEASON\t%d" % season, "}", "",
           "Group Final Reward Battle Pass", "{", "\tFINAL_REWARD\t" + "\t".join(str(x) for x in fl), "}", ""]
    for i, m in enumerate(missions, 1):
        t = _pos(m.get("type"), "Gorev %d turu" % i, 1, 99)
        if t not in TYPES:
            raise BpError("Gorev %d: desteklenmeyen tur %d" % (i, t))
        vnum = _pos(m.get("vnum", 0), "Gorev %d hedef vnum" % i)
        cnt = _pos(m.get("count"), "Gorev %d hedef adet" % i, 1)
        if t in (1, 2, 10) and vnum < 1:
            raise BpError("Gorev %d: bu tur icin hedef vnum gerekli" % i)
        items = list(m.get("items") or [])[:3]
        while len(items) < 3:
            items.append({"vnum": 0, "count": 0})
        rl = []
        for it in items:
            v = _pos(it.get("vnum", 0), "Gorev %d odul vnum" % i)
            c = _pos(it.get("count", 0), "Gorev %d odul adet" % i, 0, 65535)
            rl += [v, c if v else 0]
        aff = _pos(m.get("affect", 0), "Gorev %d affect" % i)
        et = _pos(m.get("efsun_type", 0), "Gorev %d efsun tipi" % i, 0, 200)
        ev = _pos(m.get("efsun_value", 0), "Gorev %d efsun degeri" % i, 0)
        if et == 0 or ev == 0:
            et = ev = 0
        if (et or ev) and aff < 1:
            raise BpError("Gorev %d: efsun icin affect no gerekli" % i)
        etext = _tok(m.get("efsun_text") or "Efsun#Yok", "Gorev %d efsun metni" % i)
        name = _tok(m.get("name"), "Gorev %d adi" % i)
        l1 = "\tDO_MISSION\t%d\t%d\t%d" % (t, vnum, cnt)
        l2 = "\tREWARDS_AND_NAME\t%s\t%d\t%d\t%d\t%s\t%s" % ("\t".join(str(x) for x in rl), aff, et, ev, etext, name)
        if len(l2) > MAX_LINE:
            raise BpError("Gorev %d: metinler cok uzun (satir %d bayt)" % (i, len(l2)))
        out += ["Group Mission %d" % i, "{", l1, l2, "}", ""]
    out.append("// ADD HERE NEW MISSIONS")
    return "\r\n".join(out) + "\r\n", len(missions)


def _backup(path, tag):
    if not os.path.isfile(path):
        return None
    d = os.path.join(BACKUP_ROOT, tag)
    os.makedirs(d, mode=0o700, exist_ok=True)
    dst = os.path.join(d, time.strftime("%Y%m%d_%H%M%S"))
    shutil.copy2(path, dst)
    for old in sorted(os.listdir(d))[:-BACKUP_KEEP]:
        try:
            os.remove(os.path.join(d, old))
        except OSError:
            pass
    return dst


def _atomic(path, data):
    tmp = path + ".panel_tmp"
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


def _read_player(path):
    rows = []
    try:
        with open(path, "rb") as f:
            for line in f.read().decode("latin-1").splitlines():
                p = line.split()
                if p and p[0] == "MISSION":
                    v = _ints(p[1:], 2)
                    rows.append([v[0], v[1]])
    except OSError:
        pass
    return rows


def _write_player(path, rows):
    _atomic(path, "".join("MISSION\t%d\t%d\n" % (c, s) for c, s in rows).encode("ascii"))


def sync_players(n):
    """Tum oyuncu dosyalarini n gorevlik uzunluga esitler (eksik 0 ile dolar, fazla kirpilir)."""
    changed = 0
    if not os.path.isdir(PLAYERS):
        return 0
    for fn in os.listdir(PLAYERS):
        if not fn.endswith(".txt"):
            continue
        path = os.path.join(PLAYERS, fn)
        rows = _read_player(path)
        if len(rows) == n:
            continue
        rows = rows[:n] + [[0, 0]] * (n - len(rows))
        _backup(path, "oyuncu_" + fn[:-4])
        _write_player(path, rows)
        changed += 1
    return changed


def action_get():
    try:
        with open(CONFIG, "rb") as f:
            text = f.read().decode("latin-1")
    except OSError:
        raise BpError("battlepass_config.txt okunamadi", 500)
    cfg = parse_config(text)
    cfg["ok"] = True
    cfg["bytes"] = len(text)
    cfg["mtime"] = int(os.path.getmtime(CONFIG))
    return cfg


def action_put(payload):
    if not isinstance(payload, dict):
        raise BpError("gecersiz govde")
    text, n = build_config(payload)
    with LOCK:
        backup = _backup(CONFIG, "config")
        _atomic(CONFIG, text.encode("ascii"))
        synced = sync_players(n)
    return {"ok": True, "missions": n, "bytes": len(text), "backup": backup, "players_synced": synced}


def action_players():
    n = 0
    try:
        n = len(parse_config(open(CONFIG, "rb").read().decode("latin-1"))["missions"])
    except OSError:
        pass
    out = []
    if os.path.isdir(PLAYERS):
        for fn in sorted(os.listdir(PLAYERS)):
            if not fn.endswith(".txt"):
                continue
            path = os.path.join(PLAYERS, fn)
            rows = _read_player(path)
            done = sum(1 for r in rows if r[1] > 0)
            out.append({"name": fn[:-4], "progress": rows, "done": done, "total": len(rows),
                        "final": bool(rows and rows[0][1] >= 2), "mtime": int(os.path.getmtime(path))})
    return {"ok": True, "missions": n, "players": out}


def action_reset(payload):
    name = str((payload or {}).get("name") or "")
    n = len(parse_config(open(CONFIG, "rb").read().decode("latin-1"))["missions"])
    if n < 1:
        raise BpError("config'te gorev yok", 500)
    if name != "*" and not NAME_RE.match(name):
        raise BpError("gecersiz oyuncu adi")
    with LOCK:
        if name == "*":
            targets = [fn[:-4] for fn in os.listdir(PLAYERS) if fn.endswith(".txt")] if os.path.isdir(PLAYERS) else []
        else:
            targets = [name]
        cnt = 0
        for t in targets:
            path = os.path.join(PLAYERS, t + ".txt")
            if name != "*" and not os.path.isfile(path):
                raise BpError("oyuncu dosyasi yok")
            _backup(path, "oyuncu_" + t)
            _write_player(path, [[0, 0]] * n)
            cnt += 1
    return {"ok": True, "reset": cnt, "missions": n}


ACTIONS = ("bp_get", "bp_put", "bp_players", "bp_reset")


def handle(action, payload):
    if action == "bp_get":
        return action_get()
    if action == "bp_put":
        return action_put(payload)
    if action == "bp_players":
        return action_players()
    if action == "bp_reset":
        return action_reset(payload)
    raise BpError("unknown action", 404)
