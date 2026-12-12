#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Panel Bakim Komuta Merkezi - kontrol API modulu (freebsd_control_api.py ile ayni dizinde durur).

Bakim REBOOTSUZ calisir: oyun core'lari /usr/game/bakim.flag dosyasini saniyede bir izler
(bkz. patch_bakim_guard.py). Dosyada ACTIVE 1 varsa:
  * auth ve LoginByKey/CharacterSelect: beyaz listede olmayan hesap/IP girisi engellenir
  * oyundaki GM olmayan / beyaz listede olmayan oyuncular duyuruyla dusurulur

  GET /bakim_durum                       canli durum (+ geri sayim)
  GET /bakim_ayarla?b64=<json>           alanlari/beyaz listeyi kaydet (durum degismez)
  GET /bakim_ac?b64=<json>               bakimi hemen ac
  GET /bakim_planla?dakika=10&b64=<json> N dakika sonra otomatik ac (her dakika duyuru)
  GET /bakim_iptal                       planli bakimi iptal et
  GET /bakim_kapat                       bakimi bitir

b64 = base64(JSON): mesaj, sebep, bitis (unix sn), bitis_txt, ilerleme (0-100),
                    acc [hesap...], ip [ip...], auth_kilit (0/1), site {discord,...}
Kalici durum: /usr/game/panel_control/bakim_state.json
"""
from __future__ import print_function

import base64
import json
import math
import os
import re
import threading
import time

api = None
ops = None
LOCK = threading.RLock()
CANCEL = threading.Event()
ACTIONS = ("bakim_durum", "bakim_ayarla", "bakim_ac", "bakim_planla", "bakim_iptal", "bakim_kapat")

FLAG_FILE = "/usr/game/bakim.flag"
DEFAULT = {
    "aktif": 0, "mesaj": "Sunucu bakimda.", "sebep": "", "bitis": 0, "bitis_txt": "", "ilerleme": 0,
    "acc": [], "ip": [], "auth_kilit": 0, "site": {},
    "plan_at": 0, "plan_total": 0, "started_at": 0, "updated": 0,
}
STATE = dict(DEFAULT)
MARKS = (1800, 1200, 900, 600, 300, 180, 120, 60, 30, 10, 5, 4, 3, 2, 1)


def _file():
    return os.path.join(api.GAME_DIR, "panel_control", "bakim_state.json")


def _save():
    STATE["updated"] = int(time.time())
    tmp = _file() + ".tmp"
    with open(tmp, "w") as f:
        json.dump(STATE, f, ensure_ascii=False)
    os.replace(tmp, _file())


def _load():
    try:
        with open(_file(), "r") as f:
            STATE.update(json.load(f))
    except Exception:
        pass


def _clean_line(s, limit=200):
    s = re.sub(r"[\x00-\x1f\x7f]+", " ", str(s or "")).strip()
    return s[:limit]


def _write_flag():
    """Bayrak dosyasini atomik yaz (inode degisir -> oyun core'u hemen fark eder)."""
    lines = ["ACTIVE %d" % (1 if STATE["aktif"] else 0), "MSG " + _clean_line(STATE["mesaj"])]
    for a in STATE["acc"]:
        a = re.sub(r"[^A-Za-z0-9_\-\.]", "", str(a))
        if a:
            lines.append("ACC " + a.lower())
    for ip in STATE["ip"]:
        ip = re.sub(r"[^0-9a-fA-F\.:]", "", str(ip))
        if ip:
            lines.append("IP " + ip)
    data = ("\n".join(lines) + "\n").encode("cp1254", "replace")
    tmp = FLAG_FILE + ".tmp"
    with open(tmp, "wb") as f:
        f.write(data)
    os.chmod(tmp, 0o644)
    os.replace(tmp, FLAG_FILE)


def _apply_fields(p):
    """b64 JSON'dan alanlari STATE'e al (gecersiz alanlar yok sayilir)."""
    if not isinstance(p, dict):
        return
    if "mesaj" in p:
        STATE["mesaj"] = _clean_line(p["mesaj"]) or "Sunucu bakimda."
    if "sebep" in p:
        STATE["sebep"] = _clean_line(p["sebep"], 250)
    if "bitis" in p:
        try:
            STATE["bitis"] = max(0, int(p["bitis"]))
        except (TypeError, ValueError):
            pass
    if "bitis_txt" in p:
        STATE["bitis_txt"] = _clean_line(p["bitis_txt"], 40)
    if "ilerleme" in p:
        try:
            STATE["ilerleme"] = max(0, min(100, int(p["ilerleme"])))
        except (TypeError, ValueError):
            pass
    if "acc" in p and isinstance(p["acc"], list):
        STATE["acc"] = sorted(set(re.sub(r"[^A-Za-z0-9_\-\.]", "", str(x)).lower() for x in p["acc"]) - {""})[:500]
    if "ip" in p and isinstance(p["ip"], list):
        STATE["ip"] = sorted(set(re.sub(r"[^0-9a-fA-F\.:]", "", str(x)) for x in p["ip"]) - {""})[:500]
    if "auth_kilit" in p:
        STATE["auth_kilit"] = 1 if p["auth_kilit"] in (1, "1", True) else 0
    if "site" in p and isinstance(p["site"], dict):
        STATE["site"] = dict((str(k)[:40], _clean_line(v, 200)) for k, v in list(p["site"].items())[:20])


def _b64(qs):
    raw = (qs.get("b64") or [""])[0]
    if not raw:
        return {}
    try:
        return json.loads(base64.urlsafe_b64decode(raw.encode("ascii") + b"=" * (-len(raw) % 4)).decode("utf-8"))
    except Exception:
        raise ValueError("b64 JSON gecersiz")


def _notice(text, big=False):
    if ops is None:
        return False, "panel_ops yok"
    try:
        return ops.send_notice(text, big=big)
    except Exception as e:  # duyuru hatasi bakimi engellemesin
        return False, str(e)


def _activate(reason="manuel"):
    with LOCK:
        STATE["aktif"] = 1
        STATE["plan_at"] = 0
        STATE["started_at"] = int(time.time())
        _write_flag()
        _save()
    txt = "Sunucu bakıma alındı."
    if STATE["sebep"]:
        txt += " Sebep: %s." % STATE["sebep"]
    if STATE["bitis_txt"]:
        txt += " Tahmini bitiş: %s." % STATE["bitis_txt"]
    _notice(txt, big=True)
    api.add_event("bakim", "Bakim ACIK (%s, rebootsuz)" % reason, None)
    if STATE["auth_kilit"]:
        api.action_stop("auth")


def _deactivate():
    with LOCK:
        was_lock = STATE["auth_kilit"]
        STATE["aktif"] = 0
        STATE["plan_at"] = 0
        STATE["ilerleme"] = 0
        _write_flag()
        _save()
    if was_lock:
        api.action_start("auth")
    _notice("Bakım tamamlandı, iyi oyunlar!", big=True)
    api.add_event("bakim", "Bakim KAPALI", None)


def _fmt(sec):
    if sec >= 60 and sec % 60 == 0:
        return "%d dakika" % (sec // 60)
    return "%d saniye" % sec


def _scheduler():
    sent = set()
    last_plan = 0
    while True:
        time.sleep(0.5)
        try:
            with LOCK:
                plan = STATE["plan_at"]
            if not plan:
                sent.clear()
                last_plan = 0
                continue
            if plan != last_plan:
                sent.clear()
                last_plan = plan
            left = int(math.ceil(plan - time.time()))
            if left <= 0:
                _activate("zamanlayici")
                continue
            # dakikada bir + son saniyelerde duyuru
            due = [m for m in MARKS if m >= left and m not in sent and (m % 60 == 0 or m < 60)]
            if left > 1800 and left % 60 == 0 and left not in sent:
                due = [left]
            if due:
                m = min(due)
                for x in due:
                    sent.add(x)
                _notice("Sunucu %s sonra bakıma alınacak!" % _fmt(left if left > 1800 else m),
                        big=(m in (60, 10) or len(sent) == len(due)))
        except Exception as e:  # zamanlayici asla olmesin
            try:
                api.add_event("bakim", "Zamanlayici hatasi: %s" % e, None)
            except Exception:
                pass


def snapshot():
    with LOCK:
        s = dict(STATE)
    now = int(time.time())
    s["plan_kalan"] = max(0, int(s["plan_at"] - now)) if s["plan_at"] else 0
    s["sunucu_saat"] = now
    s["modul"] = "panel_bakim/1"
    s["bayrak_dosyasi"] = os.path.isfile(FLAG_FILE)
    return s


def init(api_module, ops_module):
    global api, ops
    api, ops = api_module, ops_module
    _load()
    try:
        _write_flag()  # yeniden baslatmada bayragi durumla esitle
    except Exception:
        pass
    t = threading.Thread(target=_scheduler, name="bakim-zamanlayici")
    t.daemon = True
    t.start()


def handle(action, qs):
    def arg(name, default=""):
        return (qs.get(name) or [default])[0]

    try:
        if action == "bakim_durum":
            return 200, dict(snapshot(), ok=True)
        data = _b64(qs)
        if action == "bakim_ayarla":
            with LOCK:
                _apply_fields(data)
                _write_flag()
                _save()
            return 200, dict(snapshot(), ok=True)
        if action == "bakim_ac":
            with LOCK:
                _apply_fields(data)
            _activate("manuel")
            return 200, dict(snapshot(), ok=True)
        if action == "bakim_planla":
            if not re.fullmatch(r"[0-9]{1,4}", arg("dakika", "10")):
                return 400, {"ok": False, "error": "dakika gecersiz"}
            dk = int(arg("dakika", "10"))
            if not 1 <= dk <= 1440:
                return 400, {"ok": False, "error": "dakika 1-1440 olmali"}
            with LOCK:
                _apply_fields(data)
                STATE["plan_at"] = int(time.time()) + dk * 60
                STATE["plan_total"] = dk * 60
                _save()
            m = "Sunucu %s sonra bakıma alınacak!" % _fmt(dk * 60)
            _notice(m, big=True)
            api.add_event("bakim", "Bakim planlandi: %d dk sonra" % dk, None)
            return 200, dict(snapshot(), ok=True)
        if action == "bakim_iptal":
            with LOCK:
                if not STATE["plan_at"]:
                    return 409, {"ok": False, "error": "iptal edilecek planli bakim yok"}
                STATE["plan_at"] = 0
                _save()
            _notice("Planlanan bakım iptal edildi.", big=True)
            api.add_event("bakim", "Planli bakim iptal edildi", None)
            return 200, dict(snapshot(), ok=True)
        if action == "bakim_kapat":
            _deactivate()
            return 200, dict(snapshot(), ok=True)
    except ValueError as e:
        return 400, {"ok": False, "error": str(e)}
    return 404, {"ok": False, "error": "unknown action"}
