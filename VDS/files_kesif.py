#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Mekan2 - Sunucu tarafi tam otonom files kesfi, sifre esitleme, yedek / geri donus, bekci (watchdog) ve gece yedegi.

Sabit /usr/game veya channel1 yollarina BAGIMLI DEGILDIR: db/conf.txt ve CONFIG dosyalarini tarayarak
gercek oyun ana dizinini, locale yolunu, tum kanallari/portlari, TXT/SQL proto modunu, MySQL surum ve
karakter setini, account tablosundaki HWID ve bakiye sutunlarini, kurulu ozel modulleri ve standart disi
(ekstra) tablolari bulur.

Komut satiri (VDS'te root):
  python3 files_kesif.py kesif                      -> JSON rapor (ayrica <panel_control>/kesif.json onbellegi)
  python3 files_kesif.py sifre-esitle --pass P [--user U] [--hosting-ip IP] [--kurtarma]
  python3 files_kesif.py yedek [--neden ad] [--db 0|1]
  python3 files_kesif.py yedekler
  python3 files_kesif.py geri-don YEDEK_ID [--db 0|1]
  python3 files_kesif.py dosya-oku YOL | dosya-yaz YOL < icerik
  python3 files_kesif.py watchdog durum|ac|kapa|tick
  python3 files_kesif.py gece-yedek durum|ac|kapa
  python3 files_kesif.py hwid-ekle                  -> account.account'a mac sutunu (yoksa) ekler

Kontrol API modulu olarak (freebsd_control_api.py): ACTIONS + handle(action, qs) -> (http_kodu, dict)
Python 2.7 ve 3.x ile calisir; yalnizca standart kutuphane ve sistemdeki mysql / mysqldump istemcisini kullanir.
"""
from __future__ import print_function

import glob
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tarfile
import time

try:
    from urllib.request import urlopen, Request
except ImportError:  # Python 2
    from urllib2 import urlopen, Request

HERE = os.path.dirname(os.path.abspath(__file__))
YEDEK_KOK = "/root/mekan2_otoyedek"
YEDEK_SAKLA = 5
CRON_WD = "# m2watchdog"
CRON_GY = "# m2geceyedek"
ARAMA_KOKLERI = ["/usr/game", "/usr/home", "/home", "/usr", "/srv", "/opt", "/game", "/root"]
BILINEN_LOCALE = ("turkey", "europe", "english", "german", "germany", "en", "de", "tr", "newcibn", "korea")
DBLER = ("account", "player", "common", "log", "hotbackup")

api = None  # freebsd_control_api modulu (init ile)


def init(api_module):
    global api
    api = api_module


# ====================================================================== yardimcilar

def _run(cmd, girdi=None, timeout=120, env=None):
    """Komut calistirir: (kod, cikti). Python 2/3 uyumlu, zaman asimi korumali."""
    e = os.environ.copy()
    e["PATH"] = e.get("PATH", "") + ":/usr/local/bin:/usr/local/sbin:/usr/bin:/usr/sbin:/bin:/sbin"
    if env:
        e.update(env)
    try:
        p = subprocess.Popen(cmd, stdin=subprocess.PIPE if girdi is not None else None,
                             stdout=subprocess.PIPE, stderr=subprocess.STDOUT, env=e)
    except OSError as x:
        return 127, str(x)
    try:
        if sys.version_info[0] >= 3:
            out, _ = p.communicate(girdi.encode("utf-8") if isinstance(girdi, str) else girdi, timeout=timeout)
        else:
            out, _ = p.communicate(girdi)
    except Exception:
        try:
            p.kill()
        except Exception:
            pass
        return 124, "zaman asimi"
    if isinstance(out, bytes):
        out = out.decode("utf-8", "replace")
    return p.returncode, out or ""


def _oku(yol, limit=2 * 1024 * 1024):
    try:
        with open(yol, "rb") as f:
            b = f.read(limit)
        return b.decode("latin-1")
    except (IOError, OSError):
        return ""


def _yaz_atomik(yol, veri):
    tmp = yol + ".m2tmp"
    with open(tmp, "wb") as f:
        f.write(veri.encode("latin-1") if not isinstance(veri, bytes) else veri)
    try:
        st = os.stat(yol)
        os.chmod(tmp, st.st_mode & 0o7777)
    except OSError:
        pass
    os.rename(tmp, yol)


def _dinlenen_portlar():
    kod, out = _run(["sockstat", "-4l"], timeout=10)
    portlar = set()
    for ln in out.splitlines():
        m = re.search(r":(\d+)\s+\S+:\*\s*$", ln) or re.search(r"\*:(\d+)\s", ln) or re.search(r":(\d+)\s", ln)
        if m:
            try:
                portlar.add(int(m.group(1)))
            except ValueError:
                pass
    return portlar


def _ctl_ayar():
    """control.conf (yoksa freebsd_control_api.py icindeki varsayilanlar): TOKEN, PORT, GAME_DIR."""
    a = {"TOKEN": "", "PORT": "19501", "GAME_DIR": ""}
    src = _oku(os.path.join(HERE, "freebsd_control_api.py"), 200000)
    for k in ("TOKEN", "PORT", "GAME_DIR"):
        m = re.search(r'^%s\s*=\s*"?([^"\n#]+?)"?\s*(#.*)?$' % k, src, re.M)
        if m:
            a[k] = m.group(1).strip()
    for ln in _oku(os.path.join(HERE, "control.conf")).splitlines():
        ln = ln.strip()
        if "=" in ln and not ln.startswith("#"):
            k, v = ln.split("=", 1)
            if k.strip().upper() in a and v.strip():
                a[k.strip().upper()] = v.strip().strip('"').strip("'")
    return a


# ====================================================================== oyun dizini kesfi

def _conf_txt_parse(txt):
    """db/conf.txt: SQL_* = "host db user pass port", BIND_PORT, PROTO ayarlari."""
    r = {"sql": {}, "bind_port": 0, "ayar": {}}
    for ln in txt.splitlines():
        s = ln.strip().replace("\r", "")
        if not s or s.startswith("#") or s.startswith("//"):
            continue
        m = re.match(r'^(SQL_[A-Z]+)\s*=?\s*"([^"]*)"', s)
        if m:
            p = m.group(2).split()
            if len(p) >= 4:
                r["sql"][m.group(1)] = {"host": p[0], "db": p[1], "user": p[2], "pass": p[3],
                                       "port": int(p[4]) if len(p) > 4 and p[4].isdigit() else 0}
            continue
        m = re.match(r"^([A-Z0-9_]+)\s*=\s*(.*)$", s)
        if m:
            r["ayar"][m.group(1)] = m.group(2).strip().strip('"')
            if m.group(1) == "BIND_PORT" and m.group(2).strip().isdigit():
                r["bind_port"] = int(m.group(2).strip())
    return r


def _config_parse(txt):
    r = {"sql": {}}
    for ln in txt.splitlines():
        s = ln.strip().replace("\r", "")
        m = re.match(r"^([A-Za-z0-9_]+)\s*:\s*(.*)$", s)
        if not m:
            continue
        k, v = m.group(1).upper(), m.group(2).strip()
        if k.endswith("_SQL"):
            p = v.split()
            if len(p) >= 4:
                r["sql"][k] = {"host": p[0], "user": p[1], "pass": p[2], "db": p[3]}
        else:
            r.setdefault(k, v)
    return r


def _aday_conf_txt():
    """Diskteki tum <oyun>/db/conf.txt adaylari (SQL_PLAYER satiri olanlar)."""
    bulunan = []
    ctl = _ctl_ayar().get("GAME_DIR") or ""
    ilk = [d for d in [ctl, "/usr/game", "/usr/home/game", "/home/game", "/usr/home/metin2", "/srv/game"] if d]
    for d in ilk:
        f = os.path.join(d, "db", "conf.txt")
        if os.path.isfile(f) and f not in bulunan:
            bulunan.append(f)
    kokler = [k for k in ARAMA_KOKLERI if os.path.isdir(k)]
    if kokler:
        kod, out = _run(["find"] + kokler + ["-maxdepth", "5", "-type", "f", "-name", "conf.txt", "-path", "*/db/conf.txt",
                                             "-not", "-path", "/usr/src/*", "-not", "-path", "*/panel_backups/*"], timeout=60)
        for ln in out.splitlines():
            ln = ln.strip()
            if ln.startswith("/") and ln not in bulunan:
                bulunan.append(ln)
    return [f for f in bulunan if "SQL_PLAYER" in _oku(f, 65536)]


def _db_calisan_cwd():
    """Calisan 'db' surecinin calisma dizini (dogru files'i secmek icin)."""
    kod, out = _run(["pgrep", "-x", "db"], timeout=5)
    for pid in out.split():
        k2, o2 = _run(["procstat", "-f", pid], timeout=5)
        for ln in o2.splitlines():
            c = ln.split()
            if len(c) > 3 and c[2] == "cwd":
                return os.path.realpath(c[-1])
    return ""


def oyun_dizini_bul():
    adaylar = _aday_conf_txt()
    if not adaylar:
        return "", []
    cwd = _db_calisan_cwd()
    puan = []
    for f in adaylar:
        kok = os.path.dirname(os.path.dirname(f))
        p = 0
        if cwd and os.path.realpath(os.path.join(kok, "db")) == cwd:
            p += 100
        if re.search(r"yedek|backup|\.bak|_bak|/old|eski", kok, re.I):
            p -= 50
        p += min(20, len(glob.glob(os.path.join(kok, "*", "CONFIG")) + glob.glob(os.path.join(kok, "*", "*", "CONFIG"))))
        if kok == _ctl_ayar().get("GAME_DIR"):
            p += 10
        puan.append((p, kok))
    puan.sort(key=lambda x: -x[0])
    return puan[0][1], [k for _, k in puan]


def _cekirdekler(kok):
    out = []
    kod, lst = _run(["find", kok, "-maxdepth", "3", "-type", "f", "-name", "CONFIG", "-not", "-path", kok + "/share/*",
                     "-not", "-path", kok + "/panel_*"], timeout=30)
    for f in sorted(x.strip() for x in lst.splitlines() if x.strip()):
        c = _config_parse(_oku(f, 262144))
        d = os.path.dirname(f)
        port = c.get("PORT", "")
        if not port.isdigit():
            continue
        tur = "auth" if c.get("AUTH_SERVER") else ("game99" if c.get("CHANNEL") == "99" else "kanal")
        out.append({"dizin": d, "goreli": os.path.relpath(d, kok), "hostname": c.get("HOSTNAME", ""),
                    "kanal": int(c["CHANNEL"]) if c.get("CHANNEL", "").isdigit() else 0, "port": int(port),
                    "p2p_port": int(c["P2P_PORT"]) if c.get("P2P_PORT", "").isdigit() else 0,
                    "db_port": int(c["DB_PORT"]) if c.get("DB_PORT", "").isdigit() else 0,
                    "tur": tur, "calistirilabilir": os.path.isfile(os.path.join(d, "game")) or os.path.islink(os.path.join(d, "game")),
                    "bind_ip": c.get("BIND_IP", ""), "public_ip": c.get("PUBLIC_IP", ""),
                    "sql_kullanici": sorted(set(v["user"] for v in c["sql"].values()))})
    return out


def _locale_bul(kok, mysql_locale=""):
    adaylar = []
    for d in [os.path.join(kok, "share", "locale"), os.path.join(kok, "locale")]:
        if os.path.isdir(d):
            adaylar.append(os.path.realpath(d))
    for ln in glob.glob(os.path.join(kok, "*", "locale")) + glob.glob(os.path.join(kok, "*", "*", "locale")):
        rp = os.path.realpath(ln)
        if os.path.isdir(rp) and rp not in adaylar:
            adaylar.append(rp)
    for base in adaylar:
        try:
            alt = sorted(x for x in os.listdir(base) if os.path.isdir(os.path.join(base, x)))
        except OSError:
            continue
        sira = ([mysql_locale] if mysql_locale else []) + list(BILINEN_LOCALE) + alt
        for ad in sira:
            p = os.path.join(base, ad)
            if ad and os.path.isdir(p) and (os.path.isdir(os.path.join(p, "quest")) or os.path.isfile(os.path.join(p, "item_proto"))
                                           or os.path.isfile(os.path.join(p, "item_names.txt"))):
                return {"ad": ad, "yol": p, "kok": base, "hepsi": alt}
    return {"ad": "", "yol": "", "kok": adaylar[0] if adaylar else "", "hepsi": []}


# ====================================================================== MySQL

class Sql(object):
    def __init__(self, user, pw, host="127.0.0.1", port=3306):
        self.user, self.pw, self.host, self.port = user, pw, host or "127.0.0.1", int(port or 3306)
        if self.host == "localhost":
            self.host = "127.0.0.1"
        self.hata = ""

    def sorgu(self, q, db=None, timeout=60):
        cmd = ["mysql", "-N", "-B", "--default-character-set=latin1", "-u", self.user, "-h", self.host, "-P", str(self.port)]
        if db:
            cmd.append(db)
        kod, out = _run(cmd + ["-e", q], timeout=timeout, env={"MYSQL_PWD": self.pw})
        if kod != 0:
            self.hata = out.strip()[-300:]
            return None
        return [ln.split("\t") for ln in out.splitlines() if ln != ""]


def _yonetici_sql():
    """Root yetkili mysql komutu: soket (sifresiz) -> /root/.my.cnf. (cmd_listesi | None)"""
    for cmd in (["mysql"], ["mysql", "--defaults-extra-file=/root/.my.cnf"]):
        kod, out = _run(cmd + ["-N", "-e", "SELECT 1"], timeout=15)
        if kod == 0 and out.strip().endswith("1"):
            return cmd
    return None


def mysql_bilgi(sql):
    r = {"surum": "", "tur": "", "ana": "", "karakter_seti": "", "panel_charset": "latin5", "tablo_charset": {}, "erisim": False}
    v = sql.sorgu("SELECT VERSION(), @@character_set_server, @@collation_server")
    if not v:
        r["hata"] = sql.hata
        return r
    r["erisim"] = True
    r["surum"] = v[0][0]
    r["tur"] = "MariaDB" if "mariadb" in v[0][0].lower() else "MySQL"
    m = re.match(r"(\d+)\.(\d+)", v[0][0])
    r["ana"] = "%s.%s" % (m.group(1), m.group(2)) if m else ""
    r["karakter_seti"] = v[0][1]
    t = sql.sorgu("SELECT SUBSTRING_INDEX(TABLE_COLLATION,'_',1) cs, COUNT(*) FROM information_schema.TABLES "
                  "WHERE TABLE_SCHEMA IN ('account','player','common') AND TABLE_COLLATION IS NOT NULL GROUP BY cs") or []
    say = dict((a, int(b)) for a, b in t)
    r["tablo_charset"] = say
    # Turkce karakter kalkani: verinin gercek kodlamasini en iyi temsil eden baglanti karakter seti
    if say.get("utf8mb4", 0) + say.get("utf8", 0) > sum(say.values()) / 2.0:
        r["panel_charset"] = "utf8mb4" if say.get("utf8mb4", 0) >= say.get("utf8", 0) else "utf8"
    else:
        r["panel_charset"] = "latin5"   # latin1/latin5/euckr/big5 tablolarinda oyun istemcisi cp1254 baytlari yazar
    return r


def hesap_sutunlari(sql):
    r = {"hwid": "", "hwid_adaylar": [], "bakiye": "", "bakiye_adaylar": {}, "sutunlar": []}
    c = sql.sorgu("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='account' AND TABLE_NAME='account'")
    if not c:
        return r
    cols = [x[0] for x in c]
    r["sutunlar"] = cols
    low = dict((x.lower(), x) for x in cols)
    for h in ("mac", "hwid", "hdd_serial", "hddserial", "pc_id"):
        if h in low:
            r["hwid_adaylar"].append(low[h])
    r["hwid"] = r["hwid_adaylar"][0] if r["hwid_adaylar"] else ""
    adaylar = [low[b] for b in ("cash", "coins", "ep", "dragon_coin", "dc", "jcoins") if b in low]
    for b in adaylar:
        q = sql.sorgu("SELECT COUNT(*) FROM account.account WHERE `%s` > 0" % b)
        r["bakiye_adaylar"][b] = int(q[0][0]) if q else 0
    if adaylar:
        r["bakiye"] = sorted(adaylar, key=lambda b: (-r["bakiye_adaylar"][b], adaylar.index(b)))[0]
    return r


STANDART = set("""
account.account account.admin account.block_exception account.gametime account.gametimeip account.gametimelog
account.iptocountry account.string account.monarch account.send_notice account.tele_block account.psc_log
player.affect player.banword player.change_empire player.guild player.guild_comment player.guild_grade player.guild_member
player.guild_war player.guild_war_bet player.guild_war_reservation player.highscore player.horse_name player.item
player.item_attr player.item_attr_rare player.item_award player.item_proto player.land player.lotto_list player.marriage
player.messenger_list player.mob_proto player.monarch player.monarch_candidacy player.monarch_election player.myshop_pricelist
player.object player.object_proto player.player player.player_deleted player.player_index player.quest player.refine_proto
player.safebox player.shop player.shop_item player.skill_proto player.sms_pool player.string player.guild_tournement
player.item_proto_shop player.item_shop_table player.card player.event071115_name player.exchange_yang player.dragonsoul_items
player.item_offer player.opportunity player.event_table player.pet_system player.new_petsystem player.account_status
common.gmhost common.gmlist common.locale common.locale_bug common.spam_db
""".split())

# Ozel moduller: kanit (tablo / locale dosyasi) bulunmazsa panelde menuden gizlenir
MODULLER = {
    "bot":        {"ad": "Bot Oyuncu",       "tablo": ["player.panel_bot", "player.bot_player"], "dosya": ["bot_player"], "rota": ["Bot/"]},
    "battlepass": {"ad": "Battle Pass",      "tablo": ["player.panel_bp_settings", "player.battlepass"], "dosya": ["battlepass_config.txt", "battlepass_players"], "rota": ["EtkinlikKontrol/BattlePass"]},
    "pazar":      {"ad": "Legal Pazar",      "tablo": ["player.offlineshop_shops", "player.offline_shop_npc", "player.pz_inbox"], "dosya": [], "rota": ["Pazar/", "Kayitlar/Pazar"]},
    "cark":       {"ad": "Çark",             "tablo": ["player.fateroulette", "player.panel_cark", "player.wheel_of_fortune"], "dosya": ["wheel"], "rota": ["Cark/", "WebMarket/Cark"]},
    "biyolog":    {"ad": "Biyolog",          "tablo": ["player.biolog_info", "player.biolog_settings"], "dosya": ["biolog"], "rota": ["Biyolog/"]},
    "balik":      {"ad": "Balıkçılık",       "tablo": ["player.fishevent_items"], "dosya": ["fishing.txt"], "rota": ["Balikcilik/"]},
    "firsat":     {"ad": "Fırsat / Deal",    "tablo": ["player.deal_config", "player.deal_prize"], "dosya": [], "rota": []},
}


def tablolar(sql):
    t = sql.sorgu("SELECT TABLE_SCHEMA, TABLE_NAME, IFNULL(TABLE_ROWS,0), IFNULL(TABLE_COLLATION,'') FROM information_schema.TABLES "
                  "WHERE TABLE_SCHEMA IN ('account','player','common','log')") or []
    return [{"db": a, "tablo": b, "satir": int(c or 0), "charset": d} for a, b, c, d in t]


def moduller(tbl, loc_yol):
    var = set("%s.%s" % (x["db"], x["tablo"]) for x in tbl)
    r = {}
    for k, m in MODULLER.items():
        kanit = [t for t in m["tablo"] if t in var]
        for d in m["dosya"]:
            if loc_yol and glob.glob(os.path.join(loc_yol, d + "*")):
                kanit.append("locale/" + d)
        r[k] = {"ad": m["ad"], "kurulu": bool(kanit), "kanit": kanit, "rota": m["rota"]}
    return r


def ekstralar(tbl, loc_yol):
    ek_t = []
    for x in tbl:
        ad = "%s.%s" % (x["db"], x["tablo"])
        if x["db"] == "log" or ad in STANDART or x["tablo"].startswith("panel_") or re.search(r"_bak|bak_|_old$|_yedek|backup", x["tablo"]):
            continue
        ek_t.append(x)
    ek_d = []
    std_dosya = re.compile(r"^(item_|mob_|skill|exp|shop|quest|map|blend|cube|special_item_group|refine|group|etc_drop|common_drop|"
                           r"drop_item|mob_drop|dragon_soul|sash|acce|costume|charset|locale|string|BlueDragon|ore_|fishing|"
                           r"(.*)_names\.txt|language|island|levelup)", re.I)
    if loc_yol and os.path.isdir(loc_yol):
        for ad in sorted(os.listdir(loc_yol)):
            p = os.path.join(loc_yol, ad)
            if os.path.isfile(p) and re.search(r"\.(txt|cfg|conf|ini|json|lua)$", ad, re.I) and not std_dosya.match(ad):
                try:
                    if os.path.getsize(p) <= 512 * 1024:
                        ek_d.append({"yol": p, "ad": ad, "boyut": os.path.getsize(p)})
                except OSError:
                    pass
    return ek_t, ek_d


def kesif(onbellek_yaz=True):
    t0 = time.time()
    kok, adaylar = oyun_dizini_bul()
    r = {"ok": False, "zaman": int(time.time()), "oyun_dizini": kok, "aday_dizinler": adaylar, "hostname": socket.gethostname(),
         "os": " ".join(os.uname()[0:3:2]) if hasattr(os, "uname") else "", "notlar": []}
    if not kok:
        r["hata"] = "Sunucuda oyun dizini bulunamadi (db/conf.txt icinde SQL_PLAYER satiri olan klasor yok)"
        return r
    conf = _conf_txt_parse(_oku(os.path.join(kok, "db", "conf.txt")))
    sp = conf["sql"].get("SQL_PLAYER") or {}
    r["db_conf"] = {"bind_port": conf["bind_port"], "sql": dict((k, {"host": v["host"], "db": v["db"], "user": v["user"], "port": v["port"]})
                                                               for k, v in conf["sql"].items())}
    r["mysql_kullanici"] = sp.get("user", "")
    a = conf["ayar"]
    proto_db = a.get("PROTO_FROM_DB", "") in ("1", "YES", "yes", "true")
    txt_dosya = os.path.isfile(os.path.join(kok, "db", "item_proto.txt")) or os.path.isfile(os.path.join(kok, "db", "mob_proto.txt"))
    r["proto_modu"] = "SQL_PROTO" if proto_db and not txt_dosya else ("TXT_PROTO" if txt_dosya or a.get("TXT_STARTUP") == "1" else "SQL_PROTO")
    r["proto_ayrinti"] = {"PROTO_FROM_DB": a.get("PROTO_FROM_DB", ""), "MIRROR2DB": a.get("MIRROR2DB", ""), "TXT_STARTUP": a.get("TXT_STARTUP", ""),
                          "txt_dosyalari": txt_dosya}
    cek = _cekirdekler(kok)
    dinlenen = _dinlenen_portlar()
    for c in cek:
        c["calisiyor"] = c["port"] in dinlenen
    r["cekirdekler"] = cek
    r["kanallar"] = sorted(set(c["kanal"] for c in cek if c["tur"] == "kanal" and c["kanal"]))
    r["kanal_portlari"] = [c["port"] for c in cek if c["tur"] == "kanal" and c["goreli"].count("/") == 0]
    r["auth_port"] = next((c["port"] for c in cek if c["tur"] == "auth"), 0)
    r["db_port"] = conf["bind_port"]
    sql = Sql(sp.get("user", "root"), sp.get("pass", ""), sp.get("host", "127.0.0.1"), sp.get("port") or 3306)
    my = mysql_bilgi(sql)
    if not my["erisim"]:
        sql = Sql(sp.get("user", "root"), sp.get("pass", ""), "localhost", 3306)
        my = mysql_bilgi(sql)
    r["mysql"] = my
    ml = ""
    if my["erisim"]:
        q = sql.sorgu("SELECT mValue FROM common.locale WHERE mKey='LOCALE' LIMIT 1")
        ml = q[0][0].strip() if q else ""
    loc = _locale_bul(kok, ml)
    r["locale"] = loc
    r["locale_mysql"] = ml
    if my["erisim"]:
        tbl = tablolar(sql)
        r["hesap"] = hesap_sutunlari(sql)
        r["moduller"] = moduller(tbl, loc["yol"])
        et, ed = ekstralar(tbl, loc["yol"])
        r["ekstra_tablolar"] = et
        r["ekstra_dosyalar"] = ed
        r["tablo_sayisi"] = len(tbl)
        if not r["hesap"]["hwid"]:
            r["notlar"].append("account.account tablosunda HWID sutunu yok: 'hwid-ekle' ile guvenli sekilde mac sutunu eklenebilir")
    else:
        r["moduller"] = moduller([], loc["yol"])
        r["ekstra_tablolar"], r["ekstra_dosyalar"] = [], ekstralar([], loc["yol"])[1]
        r["notlar"].append("MySQL'e db/conf.txt bilgileriyle baglanilamadi: " + (my.get("hata") or "")[:160])
    q = os.path.join(loc["yol"], "quest") if loc["yol"] else ""
    r["quest_dizini"] = q if q and os.path.isdir(q) else ""
    r["kaynak_kod"] = kaynak_bul()
    r["watchdog"] = watchdog_durum()
    r["gece_yedek"] = gece_yedek_durum()
    r["sure_ms"] = int((time.time() - t0) * 1000)
    r["ok"] = True
    if onbellek_yaz:
        try:
            with open(os.path.join(HERE, "kesif.json"), "w") as f:
                json.dump(r, f)
        except (IOError, OSError):
            pass
    return r


def kaynak_bul():
    """Source (kaynak kod) dizini: game/src ve db/src iceren klasor."""
    for base in ["/usr/src", "/usr/src/Server", "/usr/src/mekan2_src", "/usr/home/src", "/root/src"]:
        for kok in [base] + sorted(glob.glob(os.path.join(base, "*")))[:30]:
            if os.path.isdir(os.path.join(kok, "game", "src")) and os.path.isdir(os.path.join(kok, "db", "src")):
                return {"kok": kok, "game_src": os.path.join(kok, "game", "src"), "db_src": os.path.join(kok, "db", "src"),
                        "gmake": bool(_run(["which", "gmake"], timeout=5)[1].strip())}
    return {}


def core_table_ek(game_dir):
    """Kontrol API icin: standart disi dizin duzenindeki cekirdekleri (ch1/, kanal1/ vb.) API adlariyla dondurur."""
    try:
        with open(os.path.join(HERE, "kesif.json")) as f:
            k = json.load(f)
    except Exception:
        return {}
    if os.path.realpath(k.get("oyun_dizini", "")) != os.path.realpath(game_dir):
        return {}
    t, sayac = {}, {}
    if os.path.isdir(os.path.join(game_dir, "db")):
        t["db"] = {"dir": os.path.join(game_dir, "db"), "bin": "db"}
    for c in k.get("cekirdekler", []):
        if c["tur"] == "auth":
            t.setdefault("auth", {"dir": c["dizin"], "bin": "game"})
        elif c["tur"] == "game99":
            t.setdefault("ch99-core99", {"dir": c["dizin"], "bin": "game"})
        elif c["kanal"]:
            ana = c["goreli"].count("/") == 0
            if ana:
                ad = "ch%d-main" % c["kanal"]
            else:
                sayac[c["kanal"]] = sayac.get(c["kanal"], 0) + 1
                ad = "ch%d-core%d" % (c["kanal"], sayac[c["kanal"]])
            t.setdefault(ad, {"dir": c["dizin"], "bin": "game"})
    return t


# ====================================================================== sifre esitleme

def _sql_satir_guncelle(yol, user_eski, user_yeni, pw):
    """CONFIG (*_SQL: host user pass db) ve conf.txt (SQL_X = "host db user pass port") satirlarini yazar."""
    txt = _oku(yol)
    if not txt:
        return False
    yeni = []
    for ln in txt.split("\n"):
        m = re.match(r'^(\s*[A-Za-z0-9_]+_SQL\s*:\s*)(\S+)\s+(\S+)\s+(\S+)\s+(\S+)(.*)$', ln)
        if m and (not user_eski or m.group(3) in (user_eski, user_yeni)):
            ln = "%s%s %s %s %s%s" % (m.group(1), m.group(2), user_yeni, pw, m.group(5), m.group(6))
        m = re.match(r'^(\s*SQL_[A-Z]+\s*=?\s*")(\S+)\s+(\S+)\s+(\S+)\s+(\S+)(\s*[^"]*)(".*)$', ln)
        if m and (not user_eski or m.group(4) in (user_eski, user_yeni)):
            ln = '%s%s %s %s %s%s%s' % (m.group(1), m.group(2), m.group(3), user_yeni, pw, m.group(6), m.group(7))
        yeni.append(ln)
    y = "\n".join(yeni)
    if y != txt:
        _yaz_atomik(yol, y)
        return True
    return False


def sifre_esitle(pw, user="", hosting_ip="", kurtarma=False):
    if not re.match(r"^[A-Za-z0-9_.@#%+=\-]{6,64}$", pw or ""):
        return {"ok": False, "hata": "Sifre 6-64 karakter olmali; yalniz harf, rakam ve _.@#%+=- kullanilabilir"}
    kok, _ = oyun_dizini_bul()
    if not kok:
        return {"ok": False, "hata": "Oyun dizini bulunamadi"}
    conf = _conf_txt_parse(_oku(os.path.join(kok, "db", "conf.txt")))
    sp = conf["sql"].get("SQL_PLAYER") or {}
    eski_u, eski_p = sp.get("user", ""), sp.get("pass", "")
    user = user or eski_u or "mt2"
    if not re.match(r"^[A-Za-z0-9_]{1,32}$", user):
        return {"ok": False, "hata": "Gecersiz MySQL kullanici adi"}
    if hosting_ip and not re.match(r"^[0-9.]{7,15}$|^[0-9a-fA-F:]{3,45}$", hosting_ip):
        hosting_ip = ""
    yed = yedek_al("sifre_esitleme", db=False)
    # 1) Veritabani: GRANT ALL (localhost, %, hosting IP)
    hostlar = ["localhost", "127.0.0.1", "%"] + ([hosting_ip] if hosting_ip else [])
    yonet = _yonetici_sql()
    sql_metni = []
    v = _run((yonet or ["mysql"]) + ["-N", "-e", "SELECT VERSION()"], timeout=15)[1] if yonet else ""
    yeni_mysql = bool(re.match(r"^(8\.|[1-9]\d\.)", v.strip())) and "mariadb" not in v.lower()
    for h in hostlar:
        if yeni_mysql:   # MySQL 8: IDENTIFIED BY GRANT icinde yok
            sql_metni.append("CREATE USER IF NOT EXISTS '%s'@'%s' IDENTIFIED WITH mysql_native_password BY '%s';" % (user, h, pw))
            sql_metni.append("ALTER USER '%s'@'%s' IDENTIFIED WITH mysql_native_password BY '%s';" % (user, h, pw))
            for d in DBLER:
                sql_metni.append("GRANT ALL PRIVILEGES ON `%s`.* TO '%s'@'%s';" % (d, user, h))
        else:
            for d in DBLER:
                sql_metni.append("GRANT ALL PRIVILEGES ON `%s`.* TO '%s'@'%s' IDENTIFIED BY '%s';" % (d, user, h, pw))
    sql_metni.append("FLUSH PRIVILEGES;")
    yol = ""
    if yonet:
        kod, out = _run(yonet, girdi="\n".join(sql_metni), timeout=60)
        if kod == 0:
            yol = "root"
    if not yol and eski_u and eski_p:
        kod, out = _run(["mysql", "-u", eski_u, "-h", "127.0.0.1"], girdi="\n".join(sql_metni), timeout=60, env={"MYSQL_PWD": eski_p})
        if kod == 0:
            yol = "mevcut-kullanici"
    if not yol and kurtarma:
        kod, out = _mysql_kurtarma("\n".join(sql_metni))
        if kod == 0:
            yol = "kurtarma"
    if not yol:
        return {"ok": False, "yedek": yed.get("id"), "hata": "MySQL yetkileri verilemedi (root soketi ve mevcut kullanici reddedildi). "
                "Kurulum sihirbazi 'kurtarma' moduyla tekrar deneyebilir."}
    # 2) Dosyalar: tum CONFIG + db/conf.txt
    kod, lst = _run(["find", kok, "-maxdepth", "3", "-type", "f", "(", "-name", "CONFIG", "-o", "-name", "conf.txt", ")",
                     "-not", "-path", kok + "/share/*", "-not", "-path", kok + "/panel_*"], timeout=30)
    degisen = []
    for f in [x.strip() for x in lst.splitlines() if x.strip()]:
        if _sql_satir_guncelle(f, eski_u, user, pw):
            degisen.append(f)
    # 3) Dogrulama
    test = Sql(user, pw, "127.0.0.1").sorgu("SELECT COUNT(*) FROM player.player")
    return {"ok": test is not None, "kullanici": user, "yol": yol, "degisen_dosya": len(degisen), "dosyalar": degisen,
            "yedek": yed.get("id"), "hosting_ip": hosting_ip,
            "hata": "" if test is not None else "Yeni sifreyle giris dogrulanamadi: " + Sql(user, pw).hata[:200],
            "not": "Acik oyun sureclerinin yeni sifreyi almasi icin db/auth/kanallari yeniden baslatin."}


def _mysql_kurtarma(sql_metni):
    """MySQL'i --skip-grant-tables ile acip yetkileri yazar, sonra normal baslatir (root sifresi bilinmiyorsa)."""
    _run(["service", "mysql-server", "onestop"], timeout=90)
    for p in ("mysqld_safe", "mariadbd-safe", "mysqld", "mariadbd"):
        _run(["pkill", "-x", p], timeout=10)
    time.sleep(4)
    sb = ""
    for c in ("/usr/local/bin/mariadbd-safe", "/usr/local/bin/mysqld_safe"):
        if os.path.isfile(c):
            sb = c
            break
    if not sb:
        _run(["service", "mysql-server", "onestart"], timeout=90)
        return 1, "mysqld_safe yok"
    subprocess.Popen("nohup %s --skip-grant-tables --skip-networking >/dev/null 2>&1 &" % sb, shell=True)
    for _ in range(30):
        if _run(["mysqladmin", "ping"], timeout=5)[0] == 0:
            break
        time.sleep(2)
    kod, out = _run(["mysql"], girdi="FLUSH PRIVILEGES;\n" + sql_metni, timeout=60)
    _run(["mysqladmin", "shutdown"], timeout=60)
    time.sleep(4)
    for p in ("mysqld_safe", "mariadbd-safe", "mysqld", "mariadbd"):
        _run(["pkill", "-x", p], timeout=10)
    time.sleep(2)
    _run(["service", "mysql-server", "onestart"], timeout=90)
    for _ in range(30):
        if _run(["mysqladmin", "ping"], timeout=5)[0] == 0:
            break
        time.sleep(2)
    return kod, out


def hwid_ekle():
    """account.account'ta HWID sutunu yoksa guvenli ALTER TABLE ile `mac` sutununu ekler."""
    kok, _ = oyun_dizini_bul()
    sp = _conf_txt_parse(_oku(os.path.join(kok, "db", "conf.txt")))["sql"].get("SQL_ACCOUNT") or \
        _conf_txt_parse(_oku(os.path.join(kok, "db", "conf.txt")))["sql"].get("SQL_PLAYER") or {}
    sql = Sql(sp.get("user", ""), sp.get("pass", ""), sp.get("host"), sp.get("port"))
    h = hesap_sutunlari(sql)
    if h["hwid"]:
        return {"ok": True, "eklendi": False, "sutun": h["hwid"]}
    q = sql.sorgu("ALTER TABLE account.account ADD COLUMN `mac` VARCHAR(64) NOT NULL DEFAULT ''")
    if q is None:
        return {"ok": False, "hata": "ALTER TABLE basarisiz: " + sql.hata[:200]}
    return {"ok": True, "eklendi": True, "sutun": "mac"}


# ====================================================================== yedek / geri donus

def _yedek_dosyalari(kok):
    d = []
    kod, lst = _run(["find", kok, "-maxdepth", "3", "-type", "f", "(", "-name", "CONFIG", "-o", "-name", "conf.txt", "-o", "-name", "run.sh",
                     "-o", "-name", "CMD", ")", "-not", "-path", kok + "/share/*"], timeout=30)
    d += [x.strip() for x in lst.splitlines() if x.strip()]
    for ek in ("panel_control/control.conf", "panel_control/state.json"):
        p = os.path.join(kok, ek)
        if os.path.isfile(p):
            d.append(p)
    loc = _locale_bul(kok)
    if loc["yol"]:
        for ad in os.listdir(loc["yol"]):
            p = os.path.join(loc["yol"], ad)
            if os.path.isfile(p) and ad.endswith(".txt") and os.path.getsize(p) < 8 * 1024 * 1024:
                d.append(p)
        q = os.path.join(loc["yol"], "quest")
        if os.path.isdir(q):
            for p in glob.glob(os.path.join(q, "*.quest")) + glob.glob(os.path.join(q, "*.lua")) + [os.path.join(q, "quest_list")]:
                if os.path.isfile(p):
                    d.append(p)
    for f in ("/usr/local/etc/mysql/conf.d/mekan2.cnf", "/etc/rc.conf"):
        if os.path.isfile(f):
            d.append(f)
    return sorted(set(d))


def yedek_al(neden="elle", db=True):
    kok, _ = oyun_dizini_bul()
    neden = re.sub(r"[^A-Za-z0-9_]", "", neden or "elle")[:30] or "elle"
    yid = time.strftime("%Y%m%d_%H%M%S") + "_" + neden
    hedef = os.path.join(YEDEK_KOK, yid)
    try:
        os.makedirs(hedef, 0o700)
    except OSError:
        pass
    sonuc = {"ok": True, "id": yid, "yol": hedef, "dosya_sayisi": 0, "db": False, "boyut": 0}
    if kok:
        dos = _yedek_dosyalari(kok)
        with tarfile.open(os.path.join(hedef, "ayarlar.tar.gz"), "w:gz") as t:
            for f in dos:
                try:
                    t.add(f, arcname=f.lstrip("/"))
                except (IOError, OSError):
                    pass
        sonuc["dosya_sayisi"] = len(dos)
        if db:
            conf = _conf_txt_parse(_oku(os.path.join(kok, "db", "conf.txt")))
            sp = conf["sql"].get("SQL_PLAYER") or {}
            dbs = [d for d in ("account", "player", "common") if Sql(sp.get("user", ""), sp.get("pass", ""), sp.get("host")).sorgu("SELECT 1", db=d) is not None]
            if dbs:
                out = os.path.join(hedef, "veritabani.sql.gz")
                cmd = "mysqldump --single-transaction --quick --hex-blob --default-character-set=latin1 -u %s -h 127.0.0.1 --databases %s | gzip -6 > %s" % (
                    _q(sp.get("user", "")), " ".join(dbs), _q(out))
                kod, o = _run(["sh", "-c", cmd], timeout=1800, env={"MYSQL_PWD": sp.get("pass", "")})
                sonuc["db"] = kod == 0 and os.path.getsize(out) > 1024
                if not sonuc["db"]:
                    sonuc["db_hata"] = o.strip()[-200:]
    with open(os.path.join(hedef, "bilgi.json"), "w") as f:
        json.dump({"id": yid, "neden": neden, "zaman": int(time.time()), "oyun_dizini": kok, "db": sonuc["db"],
                   "dosya_sayisi": sonuc["dosya_sayisi"]}, f)
    sonuc["boyut"] = sum(os.path.getsize(os.path.join(hedef, x)) for x in os.listdir(hedef))
    _yedek_temizle()
    return sonuc


def _q(s):
    return "'" + str(s).replace("'", "'\\''") + "'"


def yedekler():
    out = []
    for d in sorted(glob.glob(os.path.join(YEDEK_KOK, "*")), reverse=True):
        try:
            with open(os.path.join(d, "bilgi.json")) as f:
                b = json.load(f)
            b["boyut"] = sum(os.path.getsize(os.path.join(d, x)) for x in os.listdir(d))
            out.append(b)
        except Exception:
            continue
    return out


def _yedek_temizle():
    """Her neden turu icin son YEDEK_SAKLA yedegi tutar (gece yedekleri dahil)."""
    gruplar = {}
    for d in sorted(glob.glob(os.path.join(YEDEK_KOK, "*_*_*"))):
        neden = os.path.basename(d).split("_", 2)[-1]
        gruplar.setdefault(neden, []).append(d)
    for lst in gruplar.values():
        for d in lst[:-YEDEK_SAKLA]:
            shutil.rmtree(d, ignore_errors=True)


def geri_don(yid, db=False):
    if not re.match(r"^\d{8}_\d{6}_[A-Za-z0-9_]+$", yid or ""):
        return {"ok": False, "hata": "Gecersiz yedek kimligi"}
    d = os.path.join(YEDEK_KOK, yid)
    ar = os.path.join(d, "ayarlar.tar.gz")
    if not os.path.isfile(ar):
        return {"ok": False, "hata": "Yedek bulunamadi: " + yid}
    # Yalniz icerigi FARKLI olan dosyalar yazilir; calisan cekirdeklerin dosyalari degisecekse once guvenli kapatilir
    degisen = []
    with tarfile.open(ar, "r:gz") as t:
        for m in t.getmembers():
            if not m.isfile() or m.name.startswith("/") or ".." in m.name.split("/"):
                continue
            veri = t.extractfile(m).read()
            hedef = "/" + m.name
            try:
                with open(hedef, "rb") as f:
                    if f.read() == veri:
                        continue
            except (IOError, OSError):
                pass
            degisen.append((hedef, veri))
    if not degisen and not db:
        return {"ok": True, "geri_yuklenen_dosya": 0, "once_alinan_yedek": "", "db": False,
                "not": "Dosyalar zaten yedekteki haliyle ayni; hicbir sey degismedi."}
    once = yedek_al("geri_donus_oncesi", db=db)
    kok, _ = oyun_dizini_bul()
    acik = []
    oyun_dosyasi = any(kok and h.startswith(kok.rstrip("/") + "/") for h, _ in degisen) or db
    if oyun_dosyasi:
        try:
            st = _api_get("status", 20)
            acik = [s["name"] for s in st.get("services", []) if s.get("running") and s.get("pid")]
            if acik:
                _api_get("stop?target=all", 600)
        except Exception:
            acik = []
    n = 0
    for hedef, veri in degisen:
        try:
            if not os.path.isdir(os.path.dirname(hedef)):
                os.makedirs(os.path.dirname(hedef))
            _yaz_atomik(hedef, veri)
            n += 1
        except (IOError, OSError):
            pass
    r = {"ok": True, "geri_yuklenen_dosya": n, "once_alinan_yedek": once.get("id"), "db": False, "yeniden_baslatilan": acik}
    sq = os.path.join(d, "veritabani.sql.gz")
    if db and os.path.isfile(sq):
        kok, _ = oyun_dizini_bul()
        sp = _conf_txt_parse(_oku(os.path.join(kok, "db", "conf.txt")))["sql"].get("SQL_PLAYER") or {}
        kod, o = _run(["sh", "-c", "gzip -dc %s | mysql --default-character-set=latin1 -u %s -h 127.0.0.1" % (_q(sq), _q(sp.get("user", "")))],
                      timeout=3600, env={"MYSQL_PWD": sp.get("pass", "")})
        r["db"] = kod == 0
        if kod != 0:
            r["ok"] = False
            r["hata"] = "Veritabani geri yuklenemedi: " + o.strip()[-200:]
    if acik:
        try:
            _api_get("start?target=" + ",".join(acik), 900)
            r["not"] = "Oyun surecleri guvenli kapatildi, eski ayarlar yuklendi ve yeniden baslatildi."
        except Exception as e:
            r["not"] = "Ayarlar geri yuklendi; oyun sureclerini panelden baslatin (%s)." % str(e)[:80]
    else:
        r["not"] = "Ayarlar geri yuklendi. Kapali surecler acildiginda yeni (eski) ayarlarla calisir."
    return r


# ====================================================================== ekstra dosya duzenleyici

def _izinli_dosya(yol):
    try:
        with open(os.path.join(HERE, "kesif.json")) as f:
            k = json.load(f)
    except Exception:
        k = kesif()
    izin = set(x["yol"] for x in k.get("ekstra_dosyalar", []))
    return os.path.realpath(yol) in set(os.path.realpath(x) for x in izin)


def dosya_oku(yol):
    if not _izinli_dosya(yol):
        return {"ok": False, "hata": "Bu dosya kesfedilen ekstra sistemler listesinde degil"}
    return {"ok": True, "yol": yol, "icerik": _oku(yol, 512 * 1024)}


def dosya_yaz(yol, icerik):
    if not _izinli_dosya(yol):
        return {"ok": False, "hata": "Bu dosya kesfedilen ekstra sistemler listesinde degil"}
    if len(icerik) > 512 * 1024:
        return {"ok": False, "hata": "Icerik cok buyuk"}
    yed = yol + ".bak_" + time.strftime("%Y%m%d_%H%M%S")
    try:
        shutil.copy2(yol, yed)
        _yaz_atomik(yol, icerik.replace("\r\n", "\n"))
    except (IOError, OSError) as e:
        return {"ok": False, "hata": str(e)}
    return {"ok": True, "yol": yol, "yedek": yed}


# ====================================================================== bekci (watchdog) ve gece yedegi

def _python():
    return sys.executable or "/usr/local/bin/python3"


def _crontab_oku():
    kod, out = _run(["crontab", "-l"], timeout=10)
    return out if kod == 0 else ""


def _crontab_yaz(metin):
    kod, out = _run(["crontab", "-"], girdi=metin, timeout=10)
    return kod == 0


def _cron_satir(isaret, satir, ac):
    eski = [ln for ln in _crontab_oku().splitlines() if isaret not in ln and ln.strip() != ""]
    if ac:
        eski.append(satir + " " + isaret)
    return _crontab_yaz("\n".join(eski) + "\n")


def watchdog_durum():
    return {"acik": os.path.isfile(os.path.join(HERE, "watchdog.on")) and CRON_WD in _crontab_oku(),
            "son": _oku(os.path.join(HERE, "watchdog.son"), 4096).strip()}


def watchdog_ayarla(ac):
    bayrak = os.path.join(HERE, "watchdog.on")
    if ac:
        open(bayrak, "w").close()
        ok = _cron_satir(CRON_WD, "* * * * * %s %s watchdog tick >/dev/null 2>&1" % (_python(), os.path.join(HERE, "files_kesif.py")), True)
        _cron_satir(CRON_WD + "_boot", "@reboot sleep 40; %s %s watchdog tick >/dev/null 2>&1" % (_python(), os.path.join(HERE, "files_kesif.py")), True)
    else:
        try:
            os.remove(bayrak)
        except OSError:
            pass
        ok = _cron_satir(CRON_WD, "", False)
        _cron_satir(CRON_WD + "_boot", "", False)
    return {"ok": ok, "watchdog": watchdog_durum()}


def _api_get(yol, timeout=60):
    a = _ctl_ayar()
    url = "http://127.0.0.1:%s/%s" % (a["PORT"], yol.lstrip("/"))
    req = Request(url, headers={"X-Control-Token": a["TOKEN"]})
    return json.loads(urlopen(req, timeout=timeout).read().decode("utf-8"))


def watchdog_tick():
    """Her dakika (cron): MySQL / Kontrol API / beklenen oyun cekirdekleri kapaliysa ayaga kaldirir."""
    if not os.path.isfile(os.path.join(HERE, "watchdog.on")):
        return {"ok": True, "atlandi": "kapali"}
    yapilan = []
    a = _ctl_ayar()
    portlar = _dinlenen_portlar()
    if 3306 not in portlar and "mysql_enable" in _oku("/etc/rc.conf"):
        _run(["service", "mysql-server", "onestart"], timeout=120)
        yapilan.append("mysql")
        time.sleep(5)
    if int(a["PORT"] or 19501) not in portlar:
        _run(["service", "m2control", "onerestart"], timeout=60)
        yapilan.append("kontrol_api")
        for _ in range(10):
            time.sleep(2)
            if int(a["PORT"] or 19501) in _dinlenen_portlar():
                break
    kok = a.get("GAME_DIR") or oyun_dizini_bul()[0]
    if os.path.isfile(os.path.join(kok or "/nonexistent", "bakim.kapali")):
        return {"ok": True, "yapilan": yapilan, "atlandi": "bakim"}
    try:
        st = _api_get("status", 20)
        if not st.get("busy") and not (st.get("job") or {}).get("state") == "running":
            coken = [s["name"] for s in st.get("services", []) if s.get("crashed")]
            try:  # Otopilot Kurtarici acikken cokenleri o kurtarir (gecmise yazar); cron bekcisi cift baslatmasin
                with open(os.path.join(HERE, "otopilot.json")) as f:
                    if json.load(f).get("enabled"):
                        if coken:
                            yapilan.append("otopilota_birakildi:" + ",".join(coken))
                        coken = []
            except Exception:
                pass
            # cokme dongusu korumasi: ayni cekirdek 30 dk icinde 3 kez kaldirildiysa birakilir (syserr incelenmeli)
            gecmis_yol = os.path.join(HERE, "watchdog.gecmis.json")
            try:
                with open(gecmis_yol) as f:
                    gecmis = json.load(f)
            except Exception:
                gecmis = {}
            simdi = int(time.time())
            for k in list(gecmis):
                gecmis[k] = [t for t in gecmis[k] if simdi - t < 1800]
            birak = [c for c in coken if len(gecmis.get(c, [])) >= 3]
            coken = [c for c in coken if c not in birak]
            if birak:
                yapilan.append("birakildi(cokme_dongusu):" + ",".join(birak))
            for c in coken:
                gecmis.setdefault(c, []).append(simdi)
            with open(gecmis_yol, "w") as f:
                json.dump(gecmis, f)
            if coken:
                _api_get("start?target=" + ",".join(coken), 300)
                yapilan.append("cekirdek:" + ",".join(coken))
    except Exception as e:
        yapilan.append("api_hata:%s" % str(e)[:60])
    if yapilan:
        with open(os.path.join(HERE, "watchdog.son"), "w") as f:
            f.write("%s %s" % (time.strftime("%Y-%m-%d %H:%M:%S"), " ".join(yapilan)))
    return {"ok": True, "yapilan": yapilan}


def gece_yedek_durum():
    return {"acik": CRON_GY in _crontab_oku(), "saat": "04:00", "sakla": YEDEK_SAKLA}


def gece_yedek_ayarla(ac):
    ok = _cron_satir(CRON_GY, "0 4 * * * %s %s yedek --neden gece >/dev/null 2>&1" % (_python(), os.path.join(HERE, "files_kesif.py")), ac)
    return {"ok": ok, "gece_yedek": gece_yedek_durum()}


# ====================================================================== Kontrol API arayuzu

ACTIONS = ("kesif", "kesif_onbellek", "kesif_sifre", "kesif_yedek", "kesif_yedekler", "kesif_geri", "kesif_hwid",
           "kesif_dosya_oku", "kesif_dosya_yaz", "watchdog_durum", "watchdog_ac", "watchdog_kapa", "gece_yedek_ac", "gece_yedek_kapa")


def handle(action, qs, govde=None):
    g = lambda k, d="": ((qs.get(k) or [d])[0] or d)
    try:
        if action == "kesif":
            return 200, kesif()
        if action == "kesif_onbellek":
            try:
                with open(os.path.join(HERE, "kesif.json")) as f:
                    return 200, json.load(f)
            except Exception:
                return 200, kesif()
        if action == "kesif_sifre":
            return 200, sifre_esitle(g("pass"), g("user"), g("hosting_ip"), g("kurtarma") == "1")
        if action == "kesif_yedek":
            return 200, yedek_al(g("neden", "panel"), g("db", "1") == "1")
        if action == "kesif_yedekler":
            return 200, {"ok": True, "yedekler": yedekler()}
        if action == "kesif_geri":
            return 200, geri_don(g("id"), g("db") == "1")
        if action == "kesif_hwid":
            return 200, hwid_ekle()
        if action == "kesif_dosya_oku":
            return 200, dosya_oku(g("yol"))
        if action == "kesif_dosya_yaz":
            if not govde:
                return 400, {"ok": False, "hata": "POST govdesi (yol, icerik) gerekli"}
            return 200, dosya_yaz(str(govde.get("yol", "")), str(govde.get("icerik", "")))
        if action == "watchdog_durum":
            return 200, {"ok": True, "watchdog": watchdog_durum(), "gece_yedek": gece_yedek_durum()}
        if action in ("watchdog_ac", "watchdog_kapa"):
            return 200, watchdog_ayarla(action == "watchdog_ac")
        if action in ("gece_yedek_ac", "gece_yedek_kapa"):
            return 200, gece_yedek_ayarla(action == "gece_yedek_ac")
    except Exception as e:
        return 500, {"ok": False, "hata": "files_kesif: %s" % e}
    return 404, {"ok": False, "hata": "bilinmeyen islem"}


# ====================================================================== komut satiri

def _arg(ad, var=""):
    if ad in sys.argv:
        i = sys.argv.index(ad)
        if i + 1 < len(sys.argv):
            return sys.argv[i + 1]
    return var


def relay():
    """SSH yedek tuneli (authorized_keys zorunlu komutu): SSH_ORIGINAL_COMMAND = 'GET /yol?q' | 'POST /yol BASE64'.
    Istek YALNIZ yerel Kontrol API'ye aktarilir; baska hicbir komut calistirilamaz."""
    import base64
    oc = (os.environ.get("SSH_ORIGINAL_COMMAND") or "").strip()
    m = re.match(r"^(GET|POST) (/[A-Za-z0-9_/\-]*(?:\?[A-Za-z0-9_=&%.,:+\-]*)?)(?: ([A-Za-z0-9+/=]*))?$", oc)
    if not m:
        print(json.dumps({"ok": False, "error": "relay: gecersiz istek"}))
        return 1
    a = _ctl_ayar()
    url = "http://127.0.0.1:%s%s" % (a["PORT"], m.group(2))
    govde = base64.b64decode(m.group(3)) if m.group(1) == "POST" and m.group(3) else None
    h = {"X-Control-Token": a["TOKEN"]}
    if govde is not None:
        h["Content-Type"] = "application/json"
    try:
        req = Request(url, data=govde, headers=h)
        sys.stdout.write(urlopen(req, timeout=900).read().decode("utf-8", "replace"))
    except Exception as e:
        body = ""
        try:
            body = e.read().decode("utf-8", "replace")  # HTTPError: API'nin JSON hata govdesi
        except Exception:
            pass
        sys.stdout.write(body or json.dumps({"ok": False, "error": "relay: %s" % str(e)[:120]}))
    return 0


def main():
    if len(sys.argv) < 2:
        print(__doc__)
        return 1
    k = sys.argv[1]
    if k == "relay":
        return relay()
    if k == "kesif":
        r = kesif()
    elif k == "sifre-esitle":
        r = sifre_esitle(_arg("--pass"), _arg("--user"), _arg("--hosting-ip"), "--kurtarma" in sys.argv)
    elif k == "yedek":
        r = yedek_al(_arg("--neden", "elle"), _arg("--db", "1") == "1")
    elif k == "yedekler":
        r = {"ok": True, "yedekler": yedekler()}
    elif k == "geri-don":
        r = geri_don(sys.argv[2] if len(sys.argv) > 2 else "", _arg("--db", "0") == "1")
    elif k == "hwid-ekle":
        r = hwid_ekle()
    elif k == "dosya-oku":
        r = dosya_oku(sys.argv[2] if len(sys.argv) > 2 else "")
    elif k == "dosya-yaz":
        r = dosya_yaz(sys.argv[2] if len(sys.argv) > 2 else "", sys.stdin.read())
    elif k == "watchdog":
        a = sys.argv[2] if len(sys.argv) > 2 else "durum"
        r = watchdog_tick() if a == "tick" else (watchdog_ayarla(a == "ac") if a in ("ac", "kapa") else {"ok": True, "watchdog": watchdog_durum()})
    elif k == "gece-yedek":
        a = sys.argv[2] if len(sys.argv) > 2 else "durum"
        r = gece_yedek_ayarla(a == "ac") if a in ("ac", "kapa") else {"ok": True, "gece_yedek": gece_yedek_durum()}
    else:
        print(__doc__)
        return 1
    print(json.dumps(r, ensure_ascii=False, indent=1))
    return 0 if r.get("ok") else 2


if __name__ == "__main__":
    sys.exit(main())
