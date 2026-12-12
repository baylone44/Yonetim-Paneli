#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Panel "Canavar Yonetimi" icin mob_proto.txt / mob_names.txt esleme.

Sunucu duzeni (TXT_STARTUP=1): db, acilista ve RELOAD p'de /usr/game/db/mob_proto.txt
ile mob_names.txt dosyalarini okur; MySQL player.mob_proto bunlardan yeniden yazilir.
Bu yuzden panelin yaptigi her degisiklik txt'ye de islenmelidir.

Dosya bicimi (game/db/src/ProtoReader.cpp Set_Proto_Mob_Table): 71 sutun, TAB ayracli,
ilk satir baslik. Rank/Type/BattleType/Size/AiFlags/RaceFlags/ImmuneFlags metin enum'dur.
Yazarken yalnizca degisen sutunlar yeniden yazilir, satirin kalani ve dosya sirasi korunur.
Her yazmadan once yedek alinir, sonuc yeniden ayristirilip dogrulanir, dosya atomik degisir.
"""
from __future__ import print_function

import os
import time

DB_DIR = "/usr/game/db"
PROTO = os.path.join(DB_DIR, "mob_proto.txt")
NAMES = os.path.join(DB_DIR, "mob_names.txt")
BACKUP_DIR = "/usr/game/panel_backups/canavar"
KEEP_BACKUPS = 40
ENC = "cp1254"
NCOLS = 71

RANK = ["PAWN", "S_PAWN", "KNIGHT", "S_KNIGHT", "BOSS", "KING"]
TYPE = ["MONSTER", "NPC", "STONE", "WARP", "DOOR", "BUILDING", "PC", "POLYMORPH_PC", "HORSE", "GOTO"]
BATTLE = ["MELEE", "RANGE", "MAGIC", "SPECIAL", "POWER", "TANKER", "SUPER_POWER", "SUPER_TANKER"]
SIZE = ["", "SMALL", "MEDIUM", "BIG"]
AI = ["AGGR", "NOMOVE", "COWARD", "NOATTSHINSU", "NOATTCHUNJO", "NOATTJINNO", "ATTMOB", "BERSERK",
      "STONESKIN", "GODSPEED", "DEATHBLOW", "REVIVE"]
RACE = ["ANIMAL", "UNDEAD", "DEVIL", "HUMAN", "ORC", "MILGYO", "INSECT", "FIRE", "ICE", "DESERT", "TREE",
        "ATT_ELEC", "ATT_FIRE", "ATT_ICE", "ATT_WIND", "ATT_EARTH", "ATT_DARK"]
IMMUNE = ["STUN", "SLOW", "FALL", "CURSE", "POISON", "TERROR", "REFLECT"]

# MySQL sutun adi -> txt sutun indeksi (sayisal alanlar)
NUM = {
    "level": 5, "mount_capacity": 8, "empire": 11, "on_click": 13,
    "st": 14, "dx": 15, "ht": 16, "iq": 17, "damage_min": 18, "damage_max": 19, "max_hp": 20,
    "regen_cycle": 21, "regen_percent": 22, "gold_min": 23, "gold_max": 24, "exp": 25, "def": 26,
    "attack_speed": 27, "move_speed": 28, "aggressive_hp_pct": 29, "aggressive_sight": 30,
    "attack_range": 31, "drop_item": 32, "resurrection_vnum": 33,
    "enchant_curse": 34, "enchant_slow": 35, "enchant_poison": 36, "enchant_stun": 37,
    "enchant_critical": 38, "enchant_penetrate": 39,
    "resist_sword": 40, "resist_twohand": 41, "resist_dagger": 42, "resist_bell": 43, "resist_fan": 44,
    "resist_bow": 45, "resist_fire": 46, "resist_elect": 47, "resist_magic": 48, "resist_wind": 49,
    "resist_poison": 50, "summon": 52, "drain_sp": 53, "mob_color": 54, "polymorph_item": 55,
    "skill_level0": 56, "skill_vnum0": 57, "skill_level1": 58, "skill_vnum1": 59,
    "skill_level2": 60, "skill_vnum2": 61, "skill_level3": 62, "skill_vnum3": 63,
    "skill_level4": 64, "skill_vnum4": 65,
    "sp_berserk": 66, "sp_stoneskin": 67, "sp_godspeed": 68, "sp_deathblow": 69, "sp_revive": 70,
}
FLOAT = {"dam_multiply": 51}
ENUMS = {"rank": (2, RANK), "type": (3, TYPE), "battle_type": (4, BATTLE)}
FLAGS = {"ai_flag": (7, AI), "setRaceFlag": (9, RACE), "setImmuneFlag": (10, IMMUNE)}
RANGES = {  # makul sinirlar (core tipleri)
    "level": (0, 255), "max_hp": (0, 2147483647), "exp": (0, 4294967295),
    "gold_min": (0, 2147483647), "gold_max": (0, 2147483647),
    "damage_min": (0, 65535), "damage_max": (0, 65535), "def": (0, 65535),
    "attack_speed": (0, 32767), "move_speed": (0, 32767),
    "regen_cycle": (0, 255), "regen_percent": (0, 255),
    "drop_item": (0, 4294967295), "st": (0, 65535), "dx": (0, 65535), "ht": (0, 65535), "iq": (0, 65535),
}


class MobError(Exception):
    def __init__(self, msg, code=400):
        Exception.__init__(self, msg)
        self.code = code


def _read(path):
    with open(path, "rb") as f:
        return f.read()


def _backup(path, stamp):
    if not os.path.isdir(BACKUP_DIR):
        os.makedirs(BACKUP_DIR)
    dst = os.path.join(BACKUP_DIR, "%s.%s" % (os.path.basename(path), stamp))
    with open(dst, "wb") as f:
        f.write(_read(path))
    base = os.path.basename(path) + "."
    old = sorted(x for x in os.listdir(BACKUP_DIR) if x.startswith(base) and ".orig_" not in x)
    for x in old[:-KEEP_BACKUPS]:
        try:
            os.remove(os.path.join(BACKUP_DIR, x))
        except OSError:
            pass
    return dst


def _atomic_write(path, data):
    st = os.stat(path)
    tmp = path + ".panel_tmp"
    with open(tmp, "wb") as f:
        f.write(data)
    os.chmod(tmp, st.st_mode & 0o7777)
    os.replace(tmp, path)


def _to_int(v, name):
    try:
        if isinstance(v, bool):
            raise ValueError
        n = int(float(v)) if isinstance(v, float) else int(str(v).strip())
    except (TypeError, ValueError):
        raise MobError("%s sayisal olmali" % name)
    lo, hi = RANGES.get(name, (-2147483648, 4294967295))
    if n < lo or n > hi:
        raise MobError("%s %d..%d araliginda olmali" % (name, lo, hi))
    return n


def _flags_text(value, allowed, what):
    if isinstance(value, str):
        items = [x.strip() for x in value.split(",") if x.strip() and x.strip() != "0"]
    else:
        items = [str(x).strip() for x in (value or []) if str(x).strip()]
    for x in items:
        if x not in allowed:
            raise MobError("%s: bilinmeyen deger %s" % (what, x))
    ordered = [x for x in allowed if x in items]
    return ",".join(ordered)


def _clean_name(name):
    name = (name or "").replace("\r", "").replace("\n", "").replace("\t", " ").strip()
    if not name:
        raise MobError("Canavar adi bos olamaz")
    try:
        raw = name.encode(ENC)
    except UnicodeEncodeError:
        raise MobError("Canavar adinda Turkce (latin5) disinda karakter var")
    if len(raw) > 24:
        raise MobError("Canavar adi en fazla 24 bayt olabilir")
    return raw


def _apply_fields(cols, fields):
    f = dict(fields)
    for k, (ix, arr) in ENUMS.items():
        if k in f:
            n = _to_int(f.pop(k), k)
            if n < 0 or n >= len(arr):
                raise MobError("%s gecersiz: %d" % (k, n))
            cols[ix] = arr[n].encode("latin-1")
    for k, (ix, arr) in FLAGS.items():
        if k in f:
            cols[ix] = _flags_text(f.pop(k), arr, k).encode("latin-1")
    if "size" in f:
        s = f.pop("size")
        if isinstance(s, int):
            s = SIZE[s] if 0 <= s < len(SIZE) else ""
        s = str(s or "").upper()
        if s not in SIZE:
            raise MobError("size gecersiz")
        cols[6] = s.encode("latin-1")
    if "folder" in f:
        v = str(f.pop("folder") or "")
        if any(c in v for c in "\t\r\n"):
            raise MobError("folder gecersiz")
        cols[12] = v.encode("latin-1", "replace")
    for k, ix in NUM.items():
        if k in f:
            cols[ix] = str(_to_int(f.pop(k), k)).encode("latin-1")
    for k, ix in FLOAT.items():
        if k in f:
            try:
                cols[ix] = (("%g" % float(f.pop(k))).encode("latin-1"))
            except (TypeError, ValueError):
                raise MobError("%s sayisal olmali" % k)
    f.pop("name", None)
    f.pop("locale_name", None)


def _blank_row():
    cols = [b"0"] * NCOLS
    cols[1] = b"Noname"
    cols[2] = b"PAWN"
    cols[3] = b"MONSTER"
    cols[4] = b"MELEE"
    cols[5] = b"1"
    cols[6] = b""
    cols[7] = b""
    cols[9] = b""
    cols[10] = b""
    cols[12] = b""
    cols[27] = cols[28] = b"100"
    return cols


def _index(lines):
    idx = {}
    for i in range(1, len(lines)):
        ln = lines[i]
        if not ln:
            continue
        key = ln.split(b"\t", 1)[0].strip()
        try:
            idx[int(key)] = i
        except ValueError:
            pass
    return idx


def action_rows(vnums):
    """txt'de bulunan vnum'lar ve adlari."""
    want = set(vnums)
    lines = _read(PROTO).split(b"\n")
    idx = _index(lines)
    out = {}
    for v in want:
        if v in idx:
            c = lines[idx[v]].split(b"\t")
            out[v] = {"exists": True, "name": c[1].decode("latin-1") if len(c) > 1 else ""}
    return {"ok": True, "rows": out, "total": len(idx)}


def action_apply(patches):
    if not isinstance(patches, list) or not patches:
        raise MobError("patches bos")
    if len(patches) > 5000:
        raise MobError("en fazla 5000 canavar")
    lines = _read(PROTO).split(b"\n")
    index = _index(lines)
    name_lines = _read(NAMES).split(b"\n")
    name_index = {}
    for i in range(1, len(name_lines)):
        p = name_lines[i].split(b"\t", 1)
        if len(p) == 2:
            try:
                name_index[int(p[0])] = i
            except ValueError:
                pass

    result = {"applied": [], "added": [], "skipped": {}, "names": []}
    inserts = []
    name_inserts = []
    for p in patches:
        try:
            vnum = int(p.get("vnum"))
        except (TypeError, ValueError):
            continue
        fields = dict(p.get("fields") or {})
        is_new = bool(p.get("new"))
        newname = None
        if "locale_name" in fields and fields["locale_name"] not in (None, ""):
            newname = _clean_name(fields["locale_name"])
        try:
            if is_new:
                if vnum in index:
                    result["skipped"][vnum] = "vnum zaten var"
                    continue
                src = p.get("copy_from")
                cols = None
                if src is not None and int(src) in index:
                    cols = lines[index[int(src)]].split(b"\t")
                    if len(cols) < NCOLS:
                        cols += [b"0"] * (NCOLS - len(cols))
                if cols is None:
                    cols = _blank_row()
                    nm = fields.get("name")
                    if nm:
                        cols[1] = str(nm).encode("latin-1", "replace")[:24]
                    elif newname:
                        cols[1] = newname
                cols[0] = str(vnum).encode()
                _apply_fields(cols, fields)
                if newname is None:
                    raise MobError("Yeni canavar icin ad gerekli")
                inserts.append((vnum, b"\t".join(cols)))
                result["added"].append(vnum)
            else:
                if vnum not in index:
                    result["skipped"][vnum] = "txt'de yok"
                    continue
                i = index[vnum]
                cols = lines[i].split(b"\t")
                if len(cols) < NCOLS:
                    cols += [b"0"] * (NCOLS - len(cols))
                _apply_fields(cols, fields)
                lines[i] = b"\t".join(cols)
                result["applied"].append(vnum)
            if newname is not None:
                if vnum in name_index:
                    name_lines[name_index[vnum]] = b"%d\t%s" % (vnum, newname)
                else:
                    name_inserts.append((vnum, b"%d\t%s" % (vnum, newname)))
                result["names"].append(vnum)
        except (MobError, ValueError) as e:
            result["skipped"][vnum] = str(e)

    if not result["applied"] and not result["added"] and not result["names"]:
        result["ok"] = False
        result["error"] = "islenecek degisiklik yok"
        return result

    for vnum, line in sorted(inserts):
        pos = None
        for i in range(1, len(lines)):
            if not lines[i]:
                continue
            try:
                v = int(lines[i].split(b"\t", 1)[0].strip())
            except ValueError:
                continue
            if v > vnum:
                pos = i
                break
        if pos is None:
            end = len(lines)
            while end > 1 and not lines[end - 1]:
                end -= 1
            lines.insert(end, line)
        else:
            lines.insert(pos, line)
    for vnum, line in sorted(name_inserts):
        end = len(name_lines)
        while end > 1 and not name_lines[end - 1]:
            end -= 1
        name_lines.insert(end, line)

    new_proto = b"\n".join(lines)
    new_names = b"\n".join(name_lines)
    _validate(new_proto, set(result["applied"]) | set(result["added"]))

    stamp = time.strftime("%Y%m%d_%H%M%S")
    b1 = _backup(PROTO, stamp)
    _backup(NAMES, stamp)
    _atomic_write(PROTO, new_proto)
    if result["names"]:
        _atomic_write(NAMES, new_names)
    result["ok"] = True
    result["backup"] = b1
    return result


def _validate(data, vnums):
    """Yazilan satirlar core'un okuyacagi bicimde mi (enum metinleri, sayilar, sutun sayisi)."""
    seen = set()
    for ln in data.split(b"\n")[1:]:
        if not ln:
            continue
        cols = ln.split(b"\t")
        try:
            v = int(cols[0].strip())
        except ValueError:
            continue
        dup = v in seen
        seen.add(v)
        if v not in vnums:
            continue
        if dup:
            raise MobError("%d: txt'de yinelenen vnum" % v)
        if len(cols) < NCOLS:
            raise MobError("%d: kolon sayisi eksik" % v)
        s = lambda i: cols[i].strip().decode("latin-1")
        if s(2) not in RANK or s(3) not in TYPE or s(4) not in BATTLE:
            raise MobError("%d: gecersiz rank/type/battle_type" % v)
        for ix, arr in ((7, AI), (9, RACE), (10, IMMUNE)):
            for x in [t for t in s(ix).split(",") if t and t != "0"]:
                if x not in arr:
                    raise MobError("%d: gecersiz bayrak %s" % (v, x))
        for i in list(range(5, 6)) + [8, 11] + list(range(13, 51)) + list(range(52, 71)):
            if i in (12, 51):
                continue
            try:
                int(s(i))
            except ValueError:
                raise MobError("%d: %d. sutun sayisal degil" % (v, i + 1))
        try:
            float(s(51))
        except ValueError:
            raise MobError("%d: DamMultiply sayisal degil" % v)


# ---------------------------------------------------------------- spawn taramasi

def action_spawns(vnum, panel_map):
    """Mob'un dogdugu haritalar: regen/boss/stone/npc.txt (m), group.txt (g) ve group_group.txt (r)."""
    vnum = int(vnum)
    try:
        groups = panel_map.parse_mob_groups(panel_map.read_bytes(panel_map.GROUP_PATH) or b"")
        sets = panel_map.parse_group_sets(panel_map.read_bytes(panel_map.GROUP_GROUP_PATH) or b"")
    except Exception:
        groups, sets = {}, {}
    gids = set(g for g, info in groups.items() if vnum in info["members"])
    sids = set(s for s, info in sets.items() if any(g in gids for g in info["groups"]))
    index = panel_map.read_index()
    found = []
    for name in sorted(os.listdir(panel_map.MAP_DIR)):
        base = os.path.join(panel_map.MAP_DIR, name)
        if not panel_map.MAP_RE.fullmatch(name) or not os.path.isdir(base):
            continue
        for kind in panel_map.FILES:
            try:
                data = panel_map.read_bytes(os.path.join(base, kind + ".txt"))
            except Exception:
                continue
            if not data:
                continue
            records, _problem = panel_map.parse_regen(data)
            hits = 0
            sec = 0
            how = set()
            for r in records:
                w = r["words"]
                t = w[0][:1]
                if t == b"e" or len(w) < 11:
                    continue
                try:
                    n = int(w[10])
                except ValueError:
                    continue
                ok = False
                if t in (b"m", b"s") and n == vnum:
                    ok = True
                    how.add("dogrudan")
                elif t == b"g" and n in gids:
                    ok = True
                    how.add("grup")
                elif t == b"r" and n in sids:
                    ok = True
                    how.add("grup kumesi")
                if ok:
                    hits += 1
            if hits:
                found.append({"map": name, "index": index.get(name), "file": kind + ".txt",
                              "records": hits, "via": sorted(how)})
    return {"ok": True, "spawns": found, "groups": sorted(gids), "sets": sorted(sids)}
