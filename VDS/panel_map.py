#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Panel "Harita Yonetimi" sayfasi icin harita spawn dosyalari (regen/stone/boss/npc.txt).

freebsd_control_api.py tarafindan import edilir (/usr/game/panel_control/).
Tek dogruluk kaynagi oyunun okudugu dosyalardir.

Ayristirma game/src/regen.cpp (get_word + read_line) ile aynidir:
  - sozcukler bosluk/tab/satir sonu ile ayrilir; "//" ile baslayan sozcuk
    satirin kalanini yorum yapar
  - kayit: tip x y yaricapX yaricapY z yon sure yuzde adet vnum   (11 sozcuk)
  - tip ilk harftir: m mob, g grup (ga saldirgan), r grup kumesi, s her yer,
    e istisna alani (6 sozcuk). BASKA HARF OYUN CEKIRDEGINI KAPATIR (exit).
  - yon: bakis acisi (yon - 1) * 45 derece; 0 derece haritada guney (+Y),
    90 derece dogu (+X): 1 G, 2 GD, 3 D, 4 KD, 5 K, 6 KB, 7 B, 8 GB; 0 rastgele
  - sure 0 olan kayit oyunda hic dogmaz
  - g satirinin vnum'u group.txt, r satirininki group_group.txt grup numarasidir

Grup dosyalari game/src/text_file_loader.cpp + mob_manager.cpp ile ayni okunur:
  - sozcukler bosluk/tab ile ayrilir, "..." tek sozcuktur, '#' satiri yok saydirir
  - anahtarlar buyuk/kucuk harf ayirmaz; tekrarlanan anahtar ve vnum'da ILKI gecerli
  - group.txt: leader (ad vnum) + 1,2,3... (ad vnum); ilk eksik numarada durulur
  - group_group.txt: 1,2,3... (grup_vnum); her dogusta biri rastgele secilir

Yazarken yalnizca eklenen/silinen kaydin baytlari degisir; dosyanin kalani
korunur. Her yazmadan once yedek alinir, sonuc yeniden ayristirilip
dogrulanir ve dosya atomik degistirilir. Degisiklik, haritayi calistiran core
yeniden baslatilinca oyuna yansir.
"""
from __future__ import print_function

import hashlib
import json
import os
import random
import re
import threading
import time

LOCALE_DIR = "/usr/game/share/locale/turkey"
MAP_DIR = os.path.join(LOCALE_DIR, "map")
GROUP_PATH = os.path.join(LOCALE_DIR, "group.txt")
GROUP_GROUP_PATH = os.path.join(LOCALE_DIR, "group_group.txt")
PROTO_PATH = "/usr/game/db/mob_proto.txt"
NAMES_PATH = "/usr/game/db/mob_names.txt"
BACKUP_DIR = "/root/panel_backups/map"
BACKUP_KEEP = 500
JOURNAL_PATH = os.path.join(BACKUP_DIR, "journal.jsonl")
JOURNAL_KEEP = 3000
DUP_DISTANCE = 1                # harita birimi: ayni yaratik bu mesafeden yakinsa kayit "ust uste" sayilir
MAX_BULK = 200

FILES = ("regen", "stone", "boss", "npc")
KIND_FILE = {"mob": "regen", "metin": "stone", "boss": "boss", "npc": "npc",
             "group": "regen", "groupset": "regen"}
KIND_LETTER = {"group": "g", "groupset": "r"}   # digerleri "m"

UNIT = 256                      # MapSize birimi basina oyun koordinati
MAX_RADIUS = 500
MAX_COUNT = 100
MAX_SECONDS = 7 * 24 * 3600
MAX_FILE = 2 * 1024 * 1024
SEARCH_LIMIT = 60
# Sabit NPC satiri mevcut npc.txt kayitlariyla ayni bicimde yazilir
NPC_TIME = "1m"
NPC_COUNT = 1

WORD_RE = re.compile(rb"[^ \t\r\n]+")
MAP_RE = re.compile(r"[A-Za-z0-9_]{1,64}")

LOCK = threading.Lock()
_cache = {}


class MapError(Exception):
    def __init__(self, message, code=400):
        Exception.__init__(self, message)
        self.code = code


# ---------------------------------------------------------------- yardimcilar

def read_bytes(path):
    try:
        with open(path, "rb") as f:
            data = f.read(MAX_FILE + 1)
    except FileNotFoundError:
        return None
    if len(data) > MAX_FILE:
        raise MapError("dosya beklenenden buyuk: %s" % path, 500)
    return data


def revision(data):
    return "yok" if data is None else hashlib.sha256(data).hexdigest()[:24]


def cached(path, parser):
    """Dosya degismedikce ayristirilmis sonucu yeniden kullanir."""
    try:
        st = os.stat(path)
    except OSError:
        return parser(b"")
    key = (path, parser.__name__)
    stamp = (st.st_mtime, st.st_size)
    hit = _cache.get(key)
    if hit and hit[0] == stamp:
        return hit[1]
    with open(path, "rb") as f:
        value = parser(f.read())
    _cache[key] = (stamp, value)
    return value


def to_int(word):
    """Oyundaki str_to_number gibi: bastaki sayiyi okur, yoksa 0."""
    m = re.match(rb"\s*([+-]?\d+)", word)
    return int(m.group(1)) if m else 0


def parse_seconds(word):
    """regen.cpp MODE_REGEN_TIME: yalnizca h/m/s ile bitirilen sayilar toplanir."""
    total = current = 0
    for ch in word.decode("latin-1"):
        if ch in "hms":
            total += current * {"h": 3600, "m": 60, "s": 1}[ch]
            current = 0
        elif "0" <= ch <= "9":
            current = current * 10 + int(ch)
    return total


# ---------------------------------------------------------------- spawn dosyasi

def words(data):
    """(sozcuk, baslangic, bitis) uretir; yorumlari atlar."""
    pos, size = 0, len(data)
    while pos < size:
        m = WORD_RE.search(data, pos)
        if not m:
            return
        if m.group().startswith(b"//"):
            eol = data.find(b"\n", m.start())
            if eol < 0:
                return
            pos = eol + 1
            continue
        yield m.group(), m.start(), m.end()
        pos = m.end()


def parse_regen(data):
    """Donus: (kayitlar, sorun). sorun doluysa dosyaya yazilmaz."""
    records, current = [], []
    for item in words(data or b""):
        if not current and item[0][:1] not in (b"m", b"g", b"e", b"r", b"s"):
            line = data.count(b"\n", 0, item[1]) + 1
            return records, "%d. satirda taninmayan kayit tipi: %s" % (line, item[0][:20].decode("latin-1"))
        current.append(item)
        need = 6 if current[0][0][:1] == b"e" else 11
        if len(current) == need:
            records.append({"words": [w[0] for w in current], "start": current[0][1], "end": current[-1][2]})
            current = []
    if current:
        line = data.count(b"\n", 0, current[0][1]) + 1
        return records, "%d. satirdaki son kayit eksik (%d sozcuk)" % (line, len(current))
    return records, None


def signature(records):
    return [tuple(r["words"]) for r in records]


# ---------------------------------------------------------------- mob verisi

def parse_names(data):
    out = {}
    for line in data.decode("cp1254", "replace").splitlines()[1:]:
        cols = line.split("\t")
        if len(cols) >= 2 and cols[0].strip().isdigit():
            out[int(cols[0])] = cols[1].strip()
    return out


def parse_proto(data):
    out = {}
    for line in data.split(b"\n")[1:]:
        cols = line.split(b"\t")
        if len(cols) < 6 or not cols[0].strip().isdigit():
            continue
        out[int(cols[0])] = {
            "rank": cols[2].strip().decode("latin-1").upper(),
            "type": cols[3].strip().decode("latin-1").upper(),
            "level": to_int(cols[5]),
        }
    return out


def split_line(line):
    """CMemoryTextFileLoader::SplitLine: '#' sozcugu veya kapanmayan tirnak satiri atlatir."""
    tokens, pos, size = [], 0, len(line)
    while pos < size:
        if line[pos:pos + 1] in (b" ", b"\t", b"\r"):
            pos += 1
            continue
        if line[pos:pos + 1] == b"#" and line[pos:pos + 4] != b"#--#":
            return []
        if line[pos:pos + 1] == b'"':
            end = line.find(b'"', pos + 1)
            if end < 0:
                return []
            tokens.append(line[pos + 1:end])
            pos = end + 1
            continue
        m = re.compile(rb"[^ \t\r]+").match(line, pos)
        tokens.append(m.group())
        pos = m.end()
    return tokens


def parse_blocks(data):
    """En dis "Group ad { anahtar degerler }" bloklari: [(ad, {anahtar: [degerler]})]."""
    blocks, stack = [], []
    for line in data.split(b"\n"):
        tokens = split_line(line)
        if not tokens or tokens[0].startswith(b"{"):
            continue
        if tokens[0].startswith(b"}"):
            if stack:
                block = stack.pop()
                if not stack:
                    blocks.append(block)
            continue
        key = tokens[0].lower()
        if key == b"group" and len(tokens) >= 2:
            stack.append((tokens[1], {}))
        elif stack and len(tokens) > 1:
            stack[-1][1].setdefault(key, tokens[1:])
    return blocks


def label_text(raw):
    for encoding in ("utf-8", "cp949"):
        try:
            return raw.decode(encoding)
        except UnicodeDecodeError:
            pass
    return raw.decode("cp1254", "replace")


def numbered(values, column):
    """1,2,3... anahtarlarini ilk eksige kadar okur."""
    out = []
    for number in range(1, 256):
        row = values.get(str(number).encode("ascii"))
        if row is None:
            break
        out.append(to_int(row[column]) if len(row) > column else 0)
    return out


def parse_mob_groups(data):
    """group.txt -> {vnum: {name, members: [mob vnum, lider ilk]}}"""
    out = {}
    for name, values in parse_blocks(data):
        vnum, leader = values.get(b"vnum"), values.get(b"leader")
        if not vnum or not leader or len(leader) < 2:
            continue
        number = to_int(vnum[0])
        if number > 0 and number not in out:
            out[number] = {"name": label_text(name), "members": [to_int(leader[1])] + numbered(values, 1)}
    return out


def parse_group_sets(data):
    """group_group.txt -> {vnum: {name, groups: [grup vnum]}}"""
    out = {}
    for name, values in parse_blocks(data):
        vnum = values.get(b"vnum")
        if not vnum:
            continue
        number = to_int(vnum[0])
        if number > 0 and number not in out:
            out[number] = {"name": label_text(name), "groups": [g for g in numbered(values, 0) if g]}
    return out


def counted(items):
    """Ilk gorulme sirasini koruyarak [(deger, kac kez)]."""
    totals = {}
    for item in items:
        totals[item] = totals.get(item, 0) + 1
    return list(totals.items())


def group_view(vnum, proto, names, groups=None):
    groups = cached(GROUP_PATH, parse_mob_groups) if groups is None else groups
    found = groups.get(vnum)
    members = []
    for mob, count in counted(found["members"] if found else []):
        info = mob_info(mob, proto, names)
        members.append({"vnum": mob, "name": info["name"], "level": info["level"], "count": count, "known": mob in proto})
    levels = [m["level"] for m in members if m["level"] is not None]
    return {
        "vnum": vnum,
        "name": found["name"] if found else None,
        "defined": bool(found),
        "usable": bool(members) and all(m["known"] for m in members),
        "total": sum(m["count"] for m in members),
        "level": max(levels) if levels else None,
        "members": members,
        "summary": u", ".join(u"%dx %s" % (m["count"], m["name"]) for m in members) if found else u"tanımsız",
    }


def set_view(vnum, proto, names, sets=None, groups=None):
    sets = cached(GROUP_GROUP_PATH, parse_group_sets) if sets is None else sets
    groups = cached(GROUP_PATH, parse_mob_groups) if groups is None else groups
    found = sets.get(vnum)
    children = []
    for group, times in counted(found["groups"] if found else []):
        view = group_view(group, proto, names, groups)
        view["times"] = times
        children.append(view)
    levels = [c["level"] for c in children if c["level"] is not None]
    total = sum(c["times"] for c in children)
    return {
        "vnum": vnum,
        "name": found["name"] if found else None,
        "defined": bool(found),
        "usable": bool(children) and all(c["usable"] for c in children),
        "total": total,
        "level": max(levels) if levels else None,
        "groups": children,
        "summary": u"%d seçenekten biri rastgele" % total if found else u"tanımsız",
    }


def mob_db():
    proto = cached(PROTO_PATH, parse_proto)
    names = cached(NAMES_PATH, parse_names)
    return proto, names


def mob_info(vnum, proto, names):
    info = proto.get(vnum)
    return {
        "vnum": vnum,
        "name": names.get(vnum) or ("#%d" % vnum),
        "level": info["level"] if info else None,
        "rank": info["rank"] if info else None,
        "type": info["type"] if info else None,
    }


def kind_allows(kind, info):
    if not info:
        return False
    if kind == "metin":
        return info["type"] == "STONE"
    if kind == "npc":
        return info["type"] == "NPC"      # mob_proto type 1
    if info["type"] != "MONSTER":
        return False
    if kind == "boss":
        return info["rank"] in ("BOSS", "KING", "S_KNIGHT")
    return info["rank"] not in ("BOSS", "KING")


def describe(rtype, vnum, proto, names):
    """Haritada gosterilecek ad. Grup uyeleri action_get'in "groups" alaninda verilir."""
    if rtype in ("m", "s"):
        info = mob_info(vnum, proto, names)
        return {"name": info["name"], "level": info["level"], "mob_type": info["type"]}
    if rtype == "e":
        return {"name": u"Doğma yasağı alanı", "level": None, "mob_type": None}
    if rtype == "g":
        view = group_view(vnum, proto, names)
        name = u"Grup #%d: %s" % (vnum, view["summary"])
    else:
        view = set_view(vnum, proto, names)
        name = u"Grup Kümesi #%d: %s" % (vnum, view["summary"])
    return {"name": name, "level": view["level"], "mob_type": None}


def fold(text):
    return text.replace(u"İ", u"i").replace(u"I", u"i").replace(u"ı", u"i").lower()


def search_groups(query, kind, proto, names):
    """Yalnizca eklenebilir (tum uyeleri tanimli) grup / grup kumeleri."""
    groups = cached(GROUP_PATH, parse_mob_groups)
    sets = cached(GROUP_GROUP_PATH, parse_group_sets)
    needle = fold(query).lstrip(u"#")
    found = []
    for vnum in sorted(groups if kind == "group" else sets):
        if kind == "group":
            view = group_view(vnum, proto, names, groups)
            title, detail = u"Grup #%d" % vnum, view["summary"]
            words = [view["name"], detail]
        else:
            view = set_view(vnum, proto, names, sets, groups)
            title = u"Grup Kümesi #%d" % vnum
            detail = u" | ".join(u"#%d: %s" % (c["vnum"], c["summary"]) for c in view["groups"])
            words = [view["name"], detail]
        if not view["usable"]:
            continue
        if needle and not str(vnum).startswith(needle) and not any(needle in fold(w) for w in words):
            continue
        found.append({"vnum": vnum, "name": title, "group_name": view["name"], "level": view["level"],
                      "summary": view["summary"], "detail": detail})
    found.sort(key=lambda i: (str(i["vnum"]) != needle, i["vnum"]))
    return {"ok": True, "items": found[:SEARCH_LIMIT], "total": len(found)}


def action_search(query, kind):
    if kind not in KIND_FILE:
        raise MapError("tur gecersiz")
    proto, names = mob_db()
    query = (query or u"").strip()
    if kind in KIND_LETTER:
        return search_groups(query, kind, proto, names)
    needle = fold(query)
    found = []
    for vnum in sorted(proto):
        if not kind_allows(kind, proto[vnum]):
            continue
        info = mob_info(vnum, proto, names)
        if needle and needle not in fold(info["name"]) and not str(vnum).startswith(needle):
            continue
        found.append(info)
    found.sort(key=lambda i: (str(i["vnum"]) != query, i["level"] or 0, i["vnum"]))
    return {"ok": True, "items": found[:SEARCH_LIMIT], "total": len(found)}


# ---------------------------------------------------------------- haritalar

def read_index():
    out = {}
    for line in (read_bytes(os.path.join(MAP_DIR, "index")) or b"").split(b"\n"):
        cols = line.split()
        if len(cols) >= 2 and cols[0].isdigit():
            out[cols[1].decode("latin-1")] = int(cols[0])
    return out


def read_setting(name):
    data = read_bytes(os.path.join(MAP_DIR, name, "Setting.txt"))
    if data is None:
        return None
    found = {}
    for line in data.split(b"\n"):
        cols = line.split()
        if len(cols) >= 3 and cols[0].lower() in (b"mapsize", b"baseposition"):
            found[cols[0].lower()] = [to_int(cols[1]), to_int(cols[2])]
    size = found.get(b"mapsize")
    if not size or not (0 < size[0] <= 64 and 0 < size[1] <= 64):
        return None
    return {"size": size, "base": found.get(b"baseposition", [0, 0]),
            "width": size[0] * UNIT, "height": size[1] * UNIT}


def map_allow(cores):
    """{harita_indexi: [core adlari]} - her core'un CONFIG MAP_ALLOW satirindan."""
    out = {}
    for core in sorted(cores):
        path = os.path.join(cores[core]["dir"], "CONFIG")
        try:
            data = read_bytes(path) or b""
        except (OSError, MapError):
            continue
        for line in data.split(b"\n"):
            cols = line.replace(b":", b" ", 1).split()
            if cols and cols[0] == b"MAP_ALLOW":
                for value in cols[1:]:
                    if value.isdigit():
                        out.setdefault(int(value), []).append(core)
    return out


def map_path(name):
    if not isinstance(name, str) or not MAP_RE.fullmatch(name):
        raise MapError("harita adi gecersiz")
    setting = read_setting(name)
    if not setting:
        raise MapError("harita bulunamadi", 404)
    return os.path.join(MAP_DIR, name), setting


def action_list(cores):
    index = read_index()
    allow = map_allow(cores)
    maps = []
    for name in sorted(os.listdir(MAP_DIR)):
        if not MAP_RE.fullmatch(name) or not os.path.isdir(os.path.join(MAP_DIR, name)):
            continue
        setting = read_setting(name)
        if not setting:
            continue
        counts = {}
        for kind in FILES:
            data = read_bytes(os.path.join(MAP_DIR, name, kind + ".txt"))
            counts[kind] = None if data is None else len(parse_regen(data)[0])
        number = index.get(name)
        maps.append(dict(setting, name=name, index=number, counts=counts,
                         cores=allow.get(number, []) if number is not None else []))
    maps.sort(key=lambda m: (m["index"] is None, m["index"] or 0, m["name"]))
    return {"ok": True, "maps": maps}


def entry_view(number, record, data, proto, names):
    w = record["words"]
    rtype = w[0][:1].decode("latin-1")
    entry = {
        "no": number,
        "line": data.count(b"\n", 0, record["start"]) + 1,
        "type": w[0].decode("latin-1"),
        "x": to_int(w[1]), "y": to_int(w[2]),
        "rx": to_int(w[3]), "ry": to_int(w[4]),
        "raw": b" ".join(w).decode("latin-1"),
    }
    if rtype == "e":
        entry.update(dir=None, time="", seconds=None, count=None, vnum=None)
    else:
        entry.update(dir=to_int(w[6]), time=w[7].decode("latin-1"), seconds=parse_seconds(w[7]),
                     count=to_int(w[9]), vnum=to_int(w[10]))
        entry["fixed"] = entry["rx"] == 0 and entry["ry"] == 0
    entry.update(describe(rtype, entry["vnum"] or 0, proto, names))
    return entry


def action_get(name, cores):
    folder, setting = map_path(name)
    proto, names = mob_db()
    files = {}
    for kind in FILES:
        data = read_bytes(os.path.join(folder, kind + ".txt"))
        records, problem = parse_regen(data)
        files[kind] = {
            "exists": data is not None,
            "rev": revision(data),
            "problem": problem,
            "entries": [entry_view(i, r, data, proto, names) for i, r in enumerate(records)],
        }
    number = read_index().get(name)
    # Haritada gecen gruplarin icerigi (her grup bir kez)
    used = {"g": {}, "r": {}}
    for f in files.values():
        for entry in f["entries"]:
            letter = entry["type"][:1]
            if letter in used and entry["vnum"] not in used[letter]:
                view = group_view if letter == "g" else set_view
                used[letter][entry["vnum"]] = view(entry["vnum"], proto, names)
    return {"ok": True, "map": dict(setting, name=name, index=number,
                                    cores=map_allow(cores).get(number, []) if number is not None else []),
            "files": files, "groups": used, "duplicates": find_duplicates(files),
            "history": history_view(name, files)}


# ---------------------------------------------------------------- yazma

def backup(name, kind, data):
    stamp = "%s_%03d" % (time.strftime("%Y%m%d_%H%M%S"), int(time.time() * 1000) % 1000)
    folder = os.path.join(BACKUP_DIR, stamp, name)
    suffix = 1
    while os.path.exists(folder):
        suffix += 1
        folder = os.path.join(BACKUP_DIR, "%s_%d" % (stamp, suffix), name)
    os.makedirs(folder, mode=0o700)
    # dosya henuz yoksa bunu belirten bos bir isaret birakilir
    target = os.path.join(folder, kind + (".txt" if data is not None else ".txt.yoktu"))
    with open(target, "wb") as f:
        f.write(data or b"")
        f.flush()
        os.fsync(f.fileno())
    old = sorted(d for d in os.listdir(BACKUP_DIR) if re.fullmatch(r"\d{8}_\d{6}_\d{3}(_\d+)?", d))
    for stale in old[:-BACKUP_KEEP]:
        remove_tree(os.path.join(BACKUP_DIR, stale))
    return target


def remove_tree(path):
    for root, dirs, files in os.walk(path, topdown=False):
        for f in files:
            os.remove(os.path.join(root, f))
        for d in dirs:
            os.rmdir(os.path.join(root, d))
    os.rmdir(path)


def write_atomic(path, data):
    try:
        st = os.stat(path)
    except FileNotFoundError:
        st = None
    tmp = path + ".panel_tmp"
    try:
        with open(tmp, "wb") as f:
            f.write(data)
            f.flush()
            os.fsync(f.fileno())
        if st is None:
            os.chmod(tmp, 0o644)
        else:
            os.chmod(tmp, st.st_mode & 0o7777)
            if hasattr(os, "chown"):
                os.chown(tmp, st.st_uid, st.st_gid)
        os.replace(tmp, path)
    finally:
        if os.path.exists(tmp):
            os.remove(tmp)


def number_field(payload, key, label, low, high):
    value = payload.get(key)
    if isinstance(value, str) and re.fullmatch(r"\d{1,9}", value.strip()):
        value = int(value)
    if not isinstance(value, int) or isinstance(value, bool) or not low <= value <= high:
        raise MapError("%s %d ile %d arasinda tam sayi olmali" % (label, low, high))
    return value


def load_for_write(folder, kind):
    path = os.path.join(folder, kind + ".txt")
    data = read_bytes(path)
    records, problem = parse_regen(data)
    if problem:
        raise MapError("%s.txt bozuk, panelden yazilmadi: %s" % (kind, problem), 409)
    return path, data, records


def journal_read():
    out = []
    try:
        with open(JOURNAL_PATH, "rb") as f:
            for line in f.read().decode("utf-8", "replace").splitlines():
                try:
                    out.append(json.loads(line))
                except ValueError:
                    pass
    except FileNotFoundError:
        pass
    return out


def journal_add(entry):
    """Her yazma bir gunluk satiri birakir; "Son degisikligi geri al" bunu kullanir."""
    os.makedirs(BACKUP_DIR, mode=0o700, exist_ok=True)
    with open(JOURNAL_PATH, "ab") as f:
        f.write((json.dumps(entry, sort_keys=True) + "\n").encode("utf-8"))
        f.flush()
        os.fsync(f.fileno())
    rows = journal_read()
    if len(rows) > JOURNAL_KEEP:
        keep = rows[-JOURNAL_KEEP:]
        write_atomic(JOURNAL_PATH, "".join(json.dumps(r, sort_keys=True) + "\n" for r in keep).encode("utf-8"))


def new_group():
    return "%s_%04d" % (time.strftime("%Y%m%d_%H%M%S"), random.randint(0, 9999))


def commit(name, kind, path, old, new, expected, group=None, action="", desc=""):
    records, problem = parse_regen(new)
    if problem or signature(records) != expected:
        raise MapError("guvenlik denetimi: yeni icerik dogrulanamadi, dosyaya dokunulmadi", 500)
    saved = backup(name, kind, old)
    if read_bytes(path) != old:
        raise MapError("dosya bu sirada degisti; yenileyip tekrar deneyin", 409)
    write_atomic(path, new)
    journal_add({"group": group or new_group(), "ts": int(time.time()), "map": name, "file": kind,
                 "action": action, "desc": desc, "backup": saved,
                 "before": revision(old), "after": revision(new)})
    return saved


def action_add(payload):
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    kind_name = payload.get("kind")
    if kind_name not in KIND_FILE:
        raise MapError("tur gecersiz")
    with LOCK:
        folder, setting = map_path(payload.get("map"))
        vnum = number_field(payload, "vnum", "vnum", 1, 4294967295)
        proto, names = mob_db()
        if kind_name in KIND_LETTER:
            view = (group_view if kind_name == "group" else set_view)(vnum, proto, names)
            source = "group.txt" if kind_name == "group" else "group_group.txt"
            if not view["defined"]:
                raise MapError("%d numarali grup %s dosyasinda yok" % (vnum, source))
            if not view["usable"]:
                raise MapError("%d numarali grupta tanimsiz uye var; oyunda dogmaz" % vnum)
            title = u"%s #%d (%s)" % (u"Grup" if kind_name == "group" else u"Grup Kümesi", vnum, view["summary"])
        elif not kind_allows(kind_name, proto.get(vnum)):
            raise MapError("vnum %d mob_proto'da bu ture uygun degil" % vnum)
        else:
            title = mob_info(vnum, proto, names)["name"]
        x = number_field(payload, "x", "X", 1, setting["width"] - 1)
        y = number_field(payload, "y", "Y", 1, setting["height"] - 1)
        if kind_name == "npc":
            # Sabit NPC: tek nokta, tek adet; kullanici yalnizca bakis yonunu secer
            rx = ry = 0
            direction = number_field(payload, "dir", "bakis yonu", 1, 8)
            count, respawn = NPC_COUNT, NPC_TIME
        else:
            if truthy(payload.get("fixed")):
                rx = ry = 0           # sabit konum: yaricap yok, tam isaretlenen noktada dogar
            else:
                rx = number_field(payload, "rx", "X yaricapi", 0, MAX_RADIUS)
                ry = number_field(payload, "ry", "Y yaricapi", 0, MAX_RADIUS)
            count = number_field(payload, "count", "adet", 1, MAX_COUNT)
            unit = payload.get("time_unit")
            if unit not in ("s", "m"):
                raise MapError("sure birimi saniye veya dakika olmali")
            limit = MAX_SECONDS if unit == "s" else MAX_SECONDS // 60
            respawn = "%d%s" % (number_field(payload, "time_value", "sure", 1, limit), unit)
            direction = 0

        kind = KIND_FILE[kind_name]
        path, data, records = load_for_write(folder, kind)
        fields = [KIND_LETTER.get(kind_name, "m"), x, y, rx, ry, 0, direction, respawn, 100, count, vnum]
        line = "\t".join(str(f) for f in fields).encode("ascii")
        body = data or b""
        eol = b"\r\n" if b"\r\n" in body or not body else b"\n"
        new = body + (eol if body and not body.endswith(b"\n") else b"") + line + eol
        expected = signature(records) + [tuple(line.split())]
        near = nearby(records, x, y, vnum, line.split()[0][:1].decode("latin-1"))
        saved = commit(payload["map"], kind, path, data, new, expected,
                       action="add", desc=u"%s eklendi (%d, %d)" % (title, x, y))
    res = {"ok": True, "file": kind, "fixed": rx == 0 and ry == 0, "line": line.decode("ascii").replace("\t", " "),
            "name": title, "rev": revision(new), "backup": saved}
    if near:
        res["warning"] = u"Yakında aynı yaratık için %d kayıt zaten var (en yakını %d birim uzakta)." % (len(near), min(near))
    return res


def remove_record(data, record):
    """Kayit satirda tek basinaysa satiri, degilse yalnizca kaydin baytlarini cikarir."""
    start, end = record["start"], record["end"]
    line_start = data.rfind(b"\n", 0, start) + 1
    eol = data.find(b"\n", end)
    line_end = len(data) if eol < 0 else eol + 1
    if not data[line_start:start].strip() and not data[end:line_end].strip():
        return data[:line_start] + data[line_end:]
    return data[:start] + data[end:]


def action_delete(payload):
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    kind = payload.get("file")
    if kind not in FILES:
        raise MapError("dosya gecersiz")
    with LOCK:
        folder, _setting = map_path(payload.get("map"))
        path, data, records = load_for_write(folder, kind)
        if data is None:
            raise MapError("dosya yok", 404)
        if payload.get("rev") != revision(data):
            raise MapError("dosya siz bakarken degisti; harita yenilendi, tekrar secin", 409)
        number = number_field(payload, "no", "kayit no", 0, 1000000)
        if number >= len(records):
            raise MapError("kayit bulunamadi", 404)
        record = records[number]
        raw = b" ".join(record["words"]).decode("latin-1")
        if payload.get("raw") != raw:
            raise MapError("kayit eslesmedi; haritayi yenileyin", 409)
        new = remove_record(data, record)
        expected = signature(records)
        del expected[number]
        saved = commit(payload["map"], kind, path, data, new, expected,
                       action="delete", desc=u"Kayıt silindi: %s" % raw)
    return {"ok": True, "file": kind, "line": raw, "rev": revision(new), "backup": saved}


# ---------------------------------------------------------------- yardimcilar (v2)

def truthy(value):
    return value is True or value in (1, "1", "true", "on", "evet")


def opt_number(payload, key, label, low, high, default):
    if payload.get(key) in (None, ""):
        return default
    return number_field(payload, key, label, low, high)


def nearby(records, x, y, vnum, letter):
    """Ayni dosyada ayni tur + vnum kayitlarindan DUP_DISTANCE icindekilerin uzakliklari."""
    out = []
    for r in records:
        w = r["words"]
        if len(w) != 11 or w[0][:1].decode("latin-1") != letter or to_int(w[10]) != vnum:
            continue
        d = max(abs(to_int(w[1]) - x), abs(to_int(w[2]) - y))
        if d <= DUP_DISTANCE:
            out.append(d)
    return out


def find_duplicates(files):
    """Ust uste binen kayitlar: ayni vnum <= DUP_DISTANCE, farkli vnum ise ayni koordinat (boss/metin/npc)."""
    items = []
    for kind, f in files.items():
        for e in f["entries"]:
            if e.get("vnum"):
                items.append((kind, e))
    cell = max(1, DUP_DISTANCE)
    grid = {}
    for item in items:
        grid.setdefault((item[1]["x"] // cell, item[1]["y"] // cell), []).append(item)
    found, seen = [], set()
    for (gx, gy), bucket in grid.items():
        near = []
        for dx in (-1, 0, 1):
            for dy in (-1, 0, 1):
                near.extend(grid.get((gx + dx, gy + dy), []))
        for a in bucket:
            for b in near:
                ka, kb = (a[0], a[1]["no"]), (b[0], b[1]["no"])
                if ka >= kb or (ka, kb) in seen:
                    continue
                d = max(abs(a[1]["x"] - b[1]["x"]), abs(a[1]["y"] - b[1]["y"]))
                same = a[1]["vnum"] == b[1]["vnum"] and a[1]["type"][:1] == b[1]["type"][:1]
                if (same and d <= DUP_DISTANCE) or (not same and d == 0 and a[0] == "boss" and b[0] == "boss"):
                    seen.add((ka, kb))
                    found.append({"a": {"file": a[0], "no": a[1]["no"], "name": a[1]["name"], "x": a[1]["x"], "y": a[1]["y"]},
                                  "b": {"file": b[0], "no": b[1]["no"], "name": b[1]["name"], "x": b[1]["x"], "y": b[1]["y"]},
                                  "distance": d, "same": same})
    found.sort(key=lambda i: (i["distance"], i["a"]["file"], i["a"]["no"]))
    return found[:200]


def build_line(letter, x, y, rx, ry, z, direction, respawn, percent, count, vnum):
    fields = [letter, x, y, rx, ry, z, direction, respawn, percent, count, vnum]
    return "\t".join(str(f) for f in fields).encode("ascii")


def append_lines(body, lines):
    eol = b"\r\n" if b"\r\n" in body or not body else b"\n"
    out = body + (eol if body and not body.endswith(b"\n") else b"")
    for line in lines:
        out += line + eol
    return out


def walk_points(name, setting, points, snap=False):
    """[(x, y)] harita koordinatlari -> [{walkable, inside, snapped}] ; panel_tring yoksa None."""
    try:
        import panel_tring
    except Exception:
        return None
    out = []
    for x, y in points:
        ax, ay = setting["base"][0] + x * 100, setting["base"][1] + y * 100
        try:
            r = panel_tring.action_walk(name, ax, ay, snap)
        except Exception:
            out.append({"walkable": None, "inside": None, "snapped": None})
            continue
        snapped = None
        if r.get("snapped"):
            snapped = {"x": int(round((r["snapped"]["x"] - setting["base"][0]) / 100.0)),
                       "y": int(round((r["snapped"]["y"] - setting["base"][1]) / 100.0))}
        out.append({"walkable": r.get("walkable"), "inside": r.get("inside"), "snapped": snapped})
    return out


def action_walk(payload):
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    _folder, setting = map_path(payload.get("map"))
    raw = payload.get("points")
    if not isinstance(raw, list) or not 0 < len(raw) <= 200:
        raise MapError("noktalar gecersiz")
    pts = [(number_field(p, "x", "X", 0, setting["width"]), number_field(p, "y", "Y", 0, setting["height"])) for p in raw]
    res = walk_points(payload["map"], setting, pts, truthy(payload.get("snap")))
    if res is None:
        return {"ok": False, "error": "yurunebilirlik denetimi sunucuda yuklu degil (panel_tring.py)"}
    return {"ok": True, "results": res}


def check_target(kind_name, vnum):
    proto, names = mob_db()
    if kind_name in KIND_LETTER:
        view = (group_view if kind_name == "group" else set_view)(vnum, proto, names)
        if not view["defined"] or not view["usable"]:
            raise MapError("%d numarali grup oyunda kullanilamaz" % vnum)
        return u"%s #%d" % (u"Grup" if kind_name == "group" else u"Grup Kümesi", vnum)
    if not kind_allows(kind_name, proto.get(vnum)):
        raise MapError("vnum %d mob_proto'da bu ture uygun degil" % vnum)
    return mob_info(vnum, proto, names)["name"]


def respawn_from(payload):
    unit = payload.get("time_unit")
    if unit not in ("s", "m"):
        raise MapError("sure birimi saniye veya dakika olmali")
    limit = MAX_SECONDS if unit == "s" else MAX_SECONDS // 60
    return "%d%s" % (number_field(payload, "time_value", "sure", 1, limit), unit)


# ---------------------------------------------------------------- duzenle / tasi

def action_update(payload):
    """Mevcut kaydi yerinde degistirir (x, y, yaricap, adet, sure, yon, sabit konum)."""
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    kind = payload.get("file")
    if kind not in FILES:
        raise MapError("dosya gecersiz")
    with LOCK:
        folder, setting = map_path(payload.get("map"))
        path, data, records = load_for_write(folder, kind)
        if data is None:
            raise MapError("dosya yok", 404)
        if payload.get("rev") != revision(data):
            raise MapError("dosya siz bakarken degisti; harita yenilendi, tekrar secin", 409)
        number = number_field(payload, "no", "kayit no", 0, 1000000)
        if number >= len(records):
            raise MapError("kayit bulunamadi", 404)
        record = records[number]
        w = list(record["words"])
        raw = b" ".join(w).decode("latin-1")
        if payload.get("raw") != raw:
            raise MapError("kayit eslesmedi; haritayi yenileyin", 409)
        if w[0][:1] == b"e":
            raise MapError("doga yasagi alani panelden duzenlenmez")
        x = opt_number(payload, "x", "X", 1, setting["width"] - 1, to_int(w[1]))
        y = opt_number(payload, "y", "Y", 1, setting["height"] - 1, to_int(w[2]))
        if kind == "npc":
            rx = ry = 0
            count, respawn = to_int(w[9]), w[7].decode("latin-1")
            direction = opt_number(payload, "dir", "bakis yonu", 1, 8, to_int(w[6]))
        else:
            if truthy(payload.get("fixed")):
                rx = ry = 0
            else:
                rx = opt_number(payload, "rx", "X yaricapi", 0, MAX_RADIUS, to_int(w[3]))
                ry = opt_number(payload, "ry", "Y yaricapi", 0, MAX_RADIUS, to_int(w[4]))
            count = opt_number(payload, "count", "adet", 1, MAX_COUNT, to_int(w[9]))
            respawn = respawn_from(payload) if payload.get("time_value") not in (None, "") else w[7].decode("latin-1")
            direction = opt_number(payload, "dir", "bakis yonu", 0, 8, to_int(w[6]))
        line = build_line(w[0].decode("latin-1"), x, y, rx, ry, to_int(w[5]), direction, respawn,
                          to_int(w[8]), count, to_int(w[10]))
        new = data[:record["start"]] + line + data[record["end"]:]
        expected = signature(records)
        expected[number] = tuple(line.split())
        moved = (x, y) != (to_int(w[1]), to_int(w[2]))
        saved = commit(payload["map"], kind, path, data, new, expected, action="update",
                       desc=u"Kayıt %s (%s)" % (u"taşındı" if moved else u"düzenlendi", line.decode("ascii").replace("\t", " ")))
        warning = None
        if nearby([r for i, r in enumerate(records) if i != number], x, y, to_int(w[10]), w[0][:1].decode("latin-1")):
            warning = u"Yeni konumun yakınında aynı yaratık için başka kayıt var."
    res = {"ok": True, "file": kind, "line": line.decode("ascii").replace("\t", " "), "before": raw,
           "rev": revision(new), "backup": saved, "fixed": rx == 0 and ry == 0}
    if warning:
        res["warning"] = warning
    return res


# ---------------------------------------------------------------- toplu dagitim

def action_bulk(payload):
    """Dikdortgen alana rastgele N nokta: onizleme (dry) veya tek yazmayla ekleme."""
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    kind_name = payload.get("kind")
    if kind_name not in KIND_FILE or kind_name == "npc":
        raise MapError("toplu dagitim bu tur icin kullanilamaz")
    dry = truthy(payload.get("dry"))
    with LOCK:
        folder, setting = map_path(payload.get("map"))
        vnum = number_field(payload, "vnum", "vnum", 1, 4294967295)
        title = check_target(kind_name, vnum)
        x1 = number_field(payload, "x1", "X1", 1, setting["width"] - 1)
        x2 = number_field(payload, "x2", "X2", 1, setting["width"] - 1)
        y1 = number_field(payload, "y1", "Y1", 1, setting["height"] - 1)
        y2 = number_field(payload, "y2", "Y2", 1, setting["height"] - 1)
        x1, x2, y1, y2 = min(x1, x2), max(x1, x2), min(y1, y2), max(y1, y2)
        total = number_field(payload, "n", "nokta sayisi", 1, MAX_BULK)
        gap = opt_number(payload, "gap", "asgari aralik", 0, 1000, 5)
        count = opt_number(payload, "count", "adet", 1, MAX_COUNT, 1)
        if truthy(payload.get("fixed")):
            rx = ry = 0
        else:
            rx = opt_number(payload, "rx", "X yaricapi", 0, MAX_RADIUS, 5)
            ry = opt_number(payload, "ry", "Y yaricapi", 0, MAX_RADIUS, 5)
        respawn = respawn_from(payload)
        only_walk = payload.get("only_walkable") is None or truthy(payload.get("only_walkable"))
        seed = opt_number(payload, "seed", "tohum", 0, 2 ** 31 - 1, random.randint(0, 2 ** 31 - 1))
        rng = random.Random(seed)
        kind = KIND_FILE[kind_name]
        path, data, records = load_for_write(folder, kind)
        taken = [(to_int(r["words"][1]), to_int(r["words"][2])) for r in records
                 if len(r["words"]) == 11 and to_int(r["words"][10]) == vnum]
        points, rejected = [], {"engel": 0, "aralik": 0}
        walk_ok = True
        for _ in range(total * 60):
            if len(points) >= total:
                break
            px, py = rng.randint(x1, x2), rng.randint(y1, y2)
            if any(max(abs(px - ox), abs(py - oy)) < max(gap, 1) for ox, oy in points + taken):
                rejected["aralik"] += 1
                continue
            if only_walk:
                res = walk_points(payload["map"], setting, [(px, py)])
                if res is None:
                    raise MapError("yurunebilirlik denetimi sunucuda yok; 'yalnizca yurunebilir' secenegini kapatin")
                if res[0]["walkable"] is not True:
                    rejected["engel"] += 1
                    continue
            points.append((px, py))
        letter = KIND_LETTER.get(kind_name, "m")
        lines = [build_line(letter, px, py, rx, ry, 0, 0, respawn, 100, count, vnum) for px, py in points]
        out = {"ok": True, "dry": dry, "file": kind, "name": title, "seed": seed, "requested": total,
               "placed": len(points), "rejected": rejected, "walk_checked": only_walk and walk_ok,
               "points": [{"x": px, "y": py} for px, py in points]}
        if dry or not points:
            if not points:
                out["ok"] = False
                out["error"] = "Alanda uygun nokta bulunamadi (engel veya aralik kurali)"
            return out
        new = append_lines(data or b"", lines)
        expected = signature(records) + [tuple(l.split()) for l in lines]
        out["backup"] = commit(payload["map"], kind, path, data, new, expected, action="bulk",
                               desc=u"Toplu dağıtım: %s x%d" % (title, len(points)))
        out["rev"] = revision(new)
    return out


# ---------------------------------------------------------------- haritalar arasi kopyalama

def action_copy(payload):
    """Kaynak haritadaki kayitlari (tum harita veya dikdortgen bolge) hedef haritaya kopyalar."""
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    dry = truthy(payload.get("dry"))
    kinds = payload.get("files")
    if not isinstance(kinds, list) or not kinds or any(k not in FILES for k in kinds):
        raise MapError("dosya secimi gecersiz")
    with LOCK:
        src_folder, src_set = map_path(payload.get("src"))
        dst_folder, dst_set = map_path(payload.get("dst"))
        dx = opt_number(payload, "dx", "kaydirma X", -20000, 20000, 0) if str(payload.get("dx", "")).lstrip("-").isdigit() else 0
        dy = opt_number(payload, "dy", "kaydirma Y", -20000, 20000, 0) if str(payload.get("dy", "")).lstrip("-").isdigit() else 0
        if payload["src"] == payload["dst"] and dx == 0 and dy == 0:
            raise MapError("ayni haritaya kopyalamak icin kaydirma verin")
        rect = None
        if payload.get("x1") not in (None, ""):
            a = [number_field(payload, k, k.upper(), 0, 100000) for k in ("x1", "y1", "x2", "y2")]
            rect = (min(a[0], a[2]), min(a[1], a[3]), max(a[0], a[2]), max(a[1], a[3]))
        only_walk = truthy(payload.get("only_walkable"))
        group = new_group()
        plan, report = [], {}
        for kind in kinds:
            src_path, src_data, src_records = load_for_write(src_folder, kind)
            dst_path, dst_data, dst_records = load_for_write(dst_folder, kind)
            existing = set(signature(dst_records))
            lines, stat = [], {"kopyalanan": 0, "alan_disi": 0, "harita_disi": 0, "engel": 0, "zaten_var": 0}
            for r in src_records:
                w = list(r["words"])
                x, y = to_int(w[1]), to_int(w[2])
                if rect and not (rect[0] <= x <= rect[2] and rect[1] <= y <= rect[3]):
                    stat["alan_disi"] += 1
                    continue
                nx, ny = x + dx, y + dy
                if not (1 <= nx < dst_set["width"] and 1 <= ny < dst_set["height"]):
                    stat["harita_disi"] += 1
                    continue
                if only_walk:
                    res = walk_points(payload["dst"], dst_set, [(nx, ny)])
                    if res is None:
                        raise MapError("yurunebilirlik denetimi sunucuda yok; secenegi kapatin")
                    if res[0]["walkable"] is not True:
                        stat["engel"] += 1
                        continue
                w[1], w[2] = str(nx).encode("ascii"), str(ny).encode("ascii")
                if tuple(w) in existing:
                    stat["zaten_var"] += 1
                    continue
                existing.add(tuple(w))
                lines.append(b"\t".join(w))
                stat["kopyalanan"] += 1
            report[kind] = stat
            if lines:
                plan.append((kind, dst_path, dst_data, dst_records, lines))
        total = sum(s["kopyalanan"] for s in report.values())
        out = {"ok": True, "dry": dry, "report": report, "total": total}
        if dry:
            return out
        if not total:
            out["ok"] = False
            out["error"] = "Kopyalanacak kayit yok"
            return out
        for kind, dst_path, dst_data, dst_records, lines in plan:
            new = append_lines(dst_data or b"", lines)
            expected = signature(dst_records) + [tuple(l.split()) for l in lines]
            commit(payload["dst"], kind, dst_path, dst_data, new, expected, group=group, action="copy",
                   desc=u"%s haritasından %d kayıt kopyalandı (%s.txt)" % (payload["src"], len(lines), kind))
    return out


# ---------------------------------------------------------------- geri al

def group_rows(name):
    """Haritaya ait gunluk, gruplanmis: [{group, ts, action, desc, entries[], undone}] eskiden yeniye."""
    rows = journal_read()
    undone = set(r.get("undo_of") for r in rows if r.get("action") == "undo")
    groups, order = {}, []
    for r in rows:
        if r.get("map") != name or r.get("action") == "undo":
            continue
        g = groups.get(r["group"])
        if g is None:
            g = groups[r["group"]] = {"group": r["group"], "ts": r["ts"], "action": r["action"],
                                      "descs": [], "entries": [], "undone": r["group"] in undone}
            order.append(r["group"])
        g["entries"].append(r)
        g["descs"].append(r.get("desc", ""))
    return [groups[k] for k in order]


def history_view(name, files):
    groups = group_rows(name)
    last = None
    for g in reversed(groups):
        if not g["undone"]:
            last = g
            break
    can, reason = False, ""
    if last:
        can = all(files[e["file"]]["rev"] == e["after"] for e in last["entries"])
        if not can:
            reason = u"Bu değişiklikten sonra dosya yeniden değişti; geri alınamaz."
    recent = [{"group": g["group"], "ts": g["ts"], "action": g["action"], "desc": u"; ".join(g["descs"])[:300],
               "undone": g["undone"]} for g in groups[-12:]]
    return {"last": ({"group": last["group"], "ts": last["ts"], "action": last["action"],
                      "desc": u"; ".join(last["descs"])[:300]} if last else None),
            "can_undo": can, "reason": reason, "recent": recent[::-1]}


def action_undo(payload):
    """Haritadaki son (geri alinmamis) degisiklik grubunu yedekten geri yukler."""
    if not isinstance(payload, dict):
        raise MapError("veri gecersiz")
    name = payload.get("map")
    with LOCK:
        folder, _setting = map_path(name)
        groups = [g for g in group_rows(name) if not g["undone"]]
        if not groups:
            raise MapError("geri alinacak degisiklik yok", 404)
        target = groups[-1]
        if payload.get("group") and payload["group"] != target["group"]:
            raise MapError("daha yeni bir degisiklik var; liste yenilendi", 409)
        plan = []
        for e in reversed(target["entries"]):
            path = os.path.join(folder, e["file"] + ".txt")
            current = read_bytes(path)
            if revision(current) != e["after"]:
                raise MapError("bu degisiklikten sonra %s.txt yeniden degisti; geri alinamaz" % e["file"], 409)
            real = os.path.realpath(e["backup"])
            if not real.startswith(os.path.realpath(BACKUP_DIR) + os.sep):
                raise MapError("yedek yolu gecersiz", 500)
            if e["backup"].endswith(".yoktu"):
                restored = None
            else:
                restored = read_bytes(e["backup"])
                if restored is None or revision(restored) != e["before"]:
                    raise MapError("yedek dosyasi bulunamadi veya bozulmus", 500)
            plan.append((e, path, current, restored))
        for e, path, current, restored in plan:
            saved = backup(name, e["file"], current)
            if restored is None:
                if os.path.exists(path):
                    os.remove(path)
            else:
                write_atomic(path, restored)
            journal_add({"group": new_group(), "ts": int(time.time()), "map": name, "file": e["file"],
                         "action": "undo", "undo_of": target["group"], "desc": u"Geri alındı: " + e.get("desc", ""),
                         "backup": saved, "before": e["after"], "after": e["before"]})
    return {"ok": True, "group": target["group"], "files": sorted(set(e["file"] for e in target["entries"])),
            "desc": u"; ".join(target["descs"])[:300]}
