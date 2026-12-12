# -*- coding: utf-8 -*-
"""
panel_proto.py - Panel Esya Yonetimi <-> oyun sunucusu item_proto eslemesi.

Sunucu TXT_STARTUP=1 oldugu icin /usr/game/db/item_proto.txt ve item_names.txt gercek kaynaktir
(RELOAD p bu dosyalari tekrar okur ve MySQL'e geri yazar). Panel degisiklikleri bu modul ile
txt'ye islenir. Sembol tablolari db/src/ProtoReader.cpp ile birebir aynidir.

  GET  /proto_rows?vnums=1,2,3     txt'deki gercek degerler (specular vb.)
  POST /proto_apply {patches:[{vnum, new, fields:{...}}]}   yedek alir, atomik yazar
"""
from __future__ import print_function

import json
import os
import re
import time

DB_DIR = "/usr/game/db"
PROTO = os.path.join(DB_DIR, "item_proto.txt")
NAMES = os.path.join(DB_DIR, "item_names.txt")
BACKUP_DIR = "/usr/game/panel_backups/esya"
KEEP_BACKUPS = 40
ENC = "cp1254"  # latin5; MySQL locale_name ve item_names.txt bayt duzeni

T = json.loads(r'''{"TYPE": ["ITEM_NONE", "ITEM_WEAPON", "ITEM_ARMOR", "ITEM_USE", "ITEM_AUTOUSE", "ITEM_MATERIAL", "ITEM_SPECIAL", "ITEM_TOOL", "ITEM_LOTTERY", "ITEM_ELK", "ITEM_METIN", "ITEM_CONTAINER", "ITEM_FISH", "ITEM_ROD", "ITEM_RESOURCE", "ITEM_CAMPFIRE", "ITEM_UNIQUE", "ITEM_SKILLBOOK", "ITEM_QUEST", "ITEM_POLYMORPH", "ITEM_TREASURE_BOX", "ITEM_TREASURE_KEY", "ITEM_SKILLFORGET", "ITEM_GIFTBOX", "ITEM_PICK", "ITEM_HAIR", "ITEM_TOTEM", "ITEM_BLEND", "ITEM_COSTUME", "ITEM_DS", "ITEM_SPECIAL_DS", "ITEM_EXTRACT", "ITEM_SECONDARY_COIN", "ITEM_RING", "ITEM_BELT"], "SUB": {"1": ["WEAPON_SWORD", "WEAPON_DAGGER", "WEAPON_BOW", "WEAPON_TWO_HANDED", "WEAPON_BELL", "WEAPON_FAN", "WEAPON_ARROW", "WEAPON_MOUNT_SPEAR", "WEAPON_CLAW", "WEAPON_UNLIMITED_ARROW"], "2": ["ARMOR_BODY", "ARMOR_HEAD", "ARMOR_SHIELD", "ARMOR_WRIST", "ARMOR_FOOTS", "ARMOR_NECK", "ARMOR_EAR", "ARMOR_ELEMENT", "ARMOR_GLOVE", "ARMOR_NUM_TYPES"], "3": ["USE_POTION", "USE_TALISMAN", "USE_TUNING", "USE_MOVE", "USE_TREASURE_BOX", "USE_MONEYBAG", "USE_BAIT", "USE_ABILITY_UP", "USE_AFFECT", "USE_CREATE_STONE", "USE_SPECIAL", "USE_POTION_NODELAY", "USE_CLEAR", "USE_INVISIBILITY", "USE_DETACHMENT", "USE_BUCKET", "USE_POTION_CONTINUE", "USE_CLEAN_SOCKET", "USE_CHANGE_ATTRIBUTE", "USE_ADD_ATTRIBUTE", "USE_ADD_ACCESSORY_SOCKET", "USE_PUT_INTO_ACCESSORY_SOCKET", "USE_ADD_ATTRIBUTE2", "USE_RECIPE", "USE_CHANGE_ATTRIBUTE2", "USE_BIND", "USE_UNBIND", "USE_TIME_CHARGE_PER", "USE_TIME_CHARGE_FIX", "USE_PUT_INTO_BELT_SOCKET", "USE_PUT_INTO_RING_SOCKET", "USE_COSTUME_ENCHANT", "USE_COSTUME_TRANSFORM", "USE_CHANGE_ATTRIBUTE_ELEMENT", "USE_ADD_ATTRIBUTE_ELEMENT", "USE_PET", "USE_CHANGE_ATTRIBUTE_MOUNT", "USE_ADD_ATTRIBUTE_MOUNT"], "4": ["AUTOUSE_POTION", "AUTOUSE_ABILITY_UP", "AUTOUSE_BOMB", "AUTOUSE_GOLD", "AUTOUSE_MONEYBAG", "AUTOUSE_TREASURE_BOX"], "5": ["MATERIAL_LEATHER", "MATERIAL_BLOOD", "MATERIAL_ROOT", "MATERIAL_NEEDLE", "MATERIAL_JEWEL", "MATERIAL_DS_REFINE_NORMAL", "MATERIAL_DS_REFINE_BLESSED", "MATERIAL_DS_REFINE_HOLLY"], "6": ["SPECIAL_MAP", "SPECIAL_KEY", "SPECIAL_DOC", "SPECIAL_SPIRIT"], "7": ["TOOL_FISHING_ROD"], "8": ["LOTTERY_TICKET", "LOTTERY_INSTANT"], "10": ["METIN_NORMAL", "METIN_GOLD"], "12": ["FISH_ALIVE", "FISH_DEAD"], "14": ["RESOURCE_FISHBONE", "RESOURCE_WATERSTONEPIECE", "RESOURCE_WATERSTONE", "RESOURCE_BLOOD_PEARL", "RESOURCE_BLUE_PEARL", "RESOURCE_WHITE_PEARL", "RESOURCE_BUCKET", "RESOURCE_CRYSTAL", "RESOURCE_GEM", "RESOURCE_STONE", "RESOURCE_METIN", "RESOURCE_ORE"], "16": ["UNIQUE_NONE", "UNIQUE_BOOK", "UNIQUE_SPECIAL_RIDE", "UNIQUE_3", "UNIQUE_4", "UNIQUE_5", "UNIQUE_6", "UNIQUE_7", "UNIQUE_8", "UNIQUE_9", "USE_SPECIAL", "UNIQUE_11", "UNIQUE_12", "UNIQUE_13", "UNIQUE_14", "UNIQUE_15", "UNIQUE_16", "UNIQUE_17", "UNIQUE_18", "UNIQUE_19", "UNIQUE_20", "UNIQUE_21", "UNIQUE_22", "UNIQUE_23", "UNIQUE_24", "UNIQUE_25", "UNIQUE_26", "UNIQUE_27", "UNIQUE_28", "UNIQUE_29", "UNIQUE_30", "UNIQUE_31", "UNIQUE_32", "UNIQUE_33", "UNIQUE_34", "USE_PET"], "28": ["COSTUME_BODY", "COSTUME_HAIR", "COSTUME_SASH", "COSTUME_WEAPON", "COSTUME_MOUNT"], "29": ["DS_SLOT1", "DS_SLOT2", "DS_SLOT3", "DS_SLOT4", "DS_SLOT5", "DS_SLOT6"], "30": ["DS_SLOT1", "DS_SLOT2", "DS_SLOT3", "DS_SLOT4", "DS_SLOT5", "DS_SLOT6"], "31": ["EXTRACT_DRAGON_SOUL", "EXTRACT_DRAGON_HEART"]}, "ANTI": ["ANTI_FEMALE", "ANTI_MALE", "ANTI_MUSA", "ANTI_ASSASSIN", "ANTI_SURA", "ANTI_MUDANG", "ANTI_GET", "ANTI_DROP", "ANTI_SELL", "ANTI_EMPIRE_A", "ANTI_EMPIRE_B", "ANTI_EMPIRE_C", "ANTI_SAVE", "ANTI_GIVE", "ANTI_PKDROP", "ANTI_STACK", "ANTI_MYSHOP", "ANTI_SAFEBOX", "ANTI_WOLFMAN", "ANTI_SELL_WITH_METIN"], "FLAG": ["ITEM_TUNABLE", "ITEM_SAVE", "ITEM_STACKABLE", "COUNT_PER_1GOLD", "ITEM_SLOW_QUERY", "ITEM_UNIQUE", "ITEM_MAKECOUNT", "ITEM_IRREMOVABLE", "CONFIRM_WHEN_USE", "QUEST_USE", "QUEST_USE_MULTIPLE", "QUEST_GIVE", "ITEM_QUEST", "LOG", "STACKABLE", "SLOW_QUERY", "REFINEABLE", "IRREMOVABLE", "ITEM_APPLICABLE"], "WEAR": ["WEAR_BODY", "WEAR_HEAD", "WEAR_FOOTS", "WEAR_WRIST", "WEAR_WEAPON", "WEAR_NECK", "WEAR_EAR", "WEAR_SHIELD", "WEAR_UNIQUE", "WEAR_ARROW", "WEAR_HAIR", "WEAR_ELEMENT", "WEAR_GLOVE", "WEAR_ABILITY", "WEAR_COSTUME_BODY", "WEAR_COSTUME_HAIR", "WEAR_COSTUME_SASH", "WEAR_COSTUME_WEAPON", "WEAR_COSTUME_MOUNT", "WEAR_RING1", "WEAR_RING2", "WEAR_BELT"], "LIMIT": ["LIMIT_NONE", "LEVEL", "STR", "DEX", "INT", "CON", "PC_BANG", "REAL_TIME", "REAL_TIME_FIRST_USE", "TIMER_BASED_ON_WEAR"], "APPLY": ["APPLY_NONE", "APPLY_MAX_HP", "APPLY_MAX_SP", "APPLY_CON", "APPLY_INT", "APPLY_STR", "APPLY_DEX", "APPLY_ATT_SPEED", "APPLY_MOV_SPEED", "APPLY_CAST_SPEED", "APPLY_HP_REGEN", "APPLY_SP_REGEN", "APPLY_POISON_PCT", "APPLY_STUN_PCT", "APPLY_SLOW_PCT", "APPLY_CRITICAL_PCT", "APPLY_PENETRATE_PCT", "APPLY_ATTBONUS_HUMAN", "APPLY_ATTBONUS_ANIMAL", "APPLY_ATTBONUS_ORC", "APPLY_ATTBONUS_MILGYO", "APPLY_ATTBONUS_UNDEAD", "APPLY_ATTBONUS_DEVIL", "APPLY_STEAL_HP", "APPLY_STEAL_SP", "APPLY_MANA_BURN_PCT", "APPLY_DAMAGE_SP_RECOVER", "APPLY_BLOCK", "APPLY_DODGE", "APPLY_RESIST_SWORD", "APPLY_RESIST_TWOHAND", "APPLY_RESIST_DAGGER", "APPLY_RESIST_BELL", "APPLY_RESIST_FAN", "APPLY_RESIST_BOW", "APPLY_RESIST_FIRE", "APPLY_RESIST_ELEC", "APPLY_RESIST_MAGIC", "APPLY_RESIST_WIND", "APPLY_REFLECT_MELEE", "APPLY_REFLECT_CURSE", "APPLY_POISON_REDUCE", "APPLY_KILL_SP_RECOVER", "APPLY_EXP_DOUBLE_BONUS", "APPLY_GOLD_DOUBLE_BONUS", "APPLY_ITEM_DROP_BONUS", "APPLY_POTION_BONUS", "APPLY_KILL_HP_RECOVER", "APPLY_IMMUNE_STUN", "APPLY_IMMUNE_SLOW", "APPLY_IMMUNE_FALL", "APPLY_SKILL", "APPLY_BOW_DISTANCE", "APPLY_ATT_GRADE_BONUS", "APPLY_DEF_GRADE_BONUS", "APPLY_MAGIC_ATT_GRADE", "APPLY_MAGIC_DEF_GRADE", "APPLY_CURSE_PCT", "APPLY_MAX_STAMINA", "APPLY_ATTBONUS_WARRIOR", "APPLY_ATTBONUS_ASSASSIN", "APPLY_ATTBONUS_SURA", "APPLY_ATTBONUS_SHAMAN", "APPLY_ATTBONUS_MONSTER", "APPLY_MALL_ATTBONUS", "APPLY_MALL_DEFBONUS", "APPLY_MALL_EXPBONUS", "APPLY_MALL_ITEMBONUS", "APPLY_MALL_GOLDBONUS", "APPLY_MAX_HP_PCT", "APPLY_MAX_SP_PCT", "APPLY_SKILL_DAMAGE_BONUS", "APPLY_NORMAL_HIT_DAMAGE_BONUS", "APPLY_SKILL_DEFEND_BONUS", "APPLY_NORMAL_HIT_DEFEND_BONUS", "APPLY_PC_BANG_EXP_BONUS", "APPLY_PC_BANG_DROP_BONUS", "APPLY_EXTRACT_HP_PCT", "APPLY_RESIST_WARRIOR", "APPLY_RESIST_ASSASSIN", "APPLY_RESIST_SURA", "APPLY_RESIST_SHAMAN", "APPLY_ENERGY", "APPLY_DEF_GRADE", "APPLY_COSTUME_ATTR_BONUS", "APPLY_MAGIC_ATTBONUS_PER", "APPLY_MELEE_MAGIC_ATTBONUS_PER", "APPLY_RESIST_ICE", "APPLY_RESIST_EARTH", "APPLY_RESIST_DARK", "APPLY_ANTI_CRITICAL_PCT", "APPLY_ANTI_PENETRATE_PCT", "APPLY_ATTBONUS_WOLFMAN", "APPLY_RESIST_WOLFMAN", "APPLY_RESIST_CLAW", "APPLY_ANTI_RESIST_MAGIC", "APPLY_ATTBONUS_METIN", "APPLY_RESIST_MONSTER", "APPLY_ATTBONUS_ELECT", "APPLY_ATTBONUS_FIRE", "APPLY_ATTBONUS_ICE", "APPLY_ATTBONUS_WIND", "APPLY_ATTBONUS_EARTH", "APPLY_ATTBONUS_DARK", "APPLY_ANTI_SWORD", "APPLY_ANTI_TWOHAND", "APPLY_ANTI_DAGGER", "APPLY_ANTI_BELL", "APPLY_ANTI_FAN", "APPLY_ANTI_BOW", "APPLY_ANTI_HUMAN", "APPLY_ATT_MONSTER_NEW", "APPLY_ATT_BOSS", "APPLY_ATTBONUS_ELEMENT", "APPLY_PVM_NORM_HIT_BONUS"], "IMMUNE": ["PARA", "CURSE", "STUN", "SLEEP", "SLOW", "POISON", "TERROR"]}''')
SUB = dict((int(k), v) for k, v in T["SUB"].items())

# alan -> txt kolon indeksi
COL = {
    "type": 2, "subtype": 3, "size": 4, "antiflag": 5, "flag": 6, "wearflag": 7,
    "gold": 9, "shop_buy_price": 10, "refined_vnum": 11, "refine_set": 12, "magic_pct": 13,
    "limittype0": 14, "limitvalue0": 15, "limittype1": 16, "limitvalue1": 17,
    "applytype0": 18, "applyvalue0": 19, "applytype1": 20, "applyvalue1": 21,
    "applytype2": 22, "applyvalue2": 23, "applytype3": 24, "applyvalue3": 25,
    "applytype4": 26, "applyvalue4": 27,
    "value0": 28, "value1": 29, "value2": 30, "value3": 31, "value4": 32, "value5": 33,
    "specular": 34, "socket_pct": 35, "addon_type": 36,
}
INT_FIELDS = set(COL) - set(["type", "subtype", "antiflag", "flag", "wearflag",
                             "limittype0", "limittype1", "applytype0", "applytype1",
                             "applytype2", "applytype3", "applytype4"])
RANGES = {  # makul sinirlar (core tipleri)
    "gold": (0, 2147483647), "shop_buy_price": (0, 2147483647), "refined_vnum": (0, 2147483647),
    "refine_set": (0, 65535), "magic_pct": (0, 100), "specular": (0, 100), "socket_pct": (0, 100),
    "addon_type": (-32768, 32767), "size": (0, 3),
}


class ProtoError(Exception):
    def __init__(self, msg, code=400):
        Exception.__init__(self, msg)
        self.code = code


def _flags_to_text(value, arr, what):
    value = int(value)
    if value < 0 or value >= (1 << len(arr)):
        raise ProtoError("%s degeri gecersiz: %d" % (what, value))
    names = [arr[i] for i in range(len(arr)) if value & (1 << i)]
    return " | ".join(names) if names else "NONE"


def _text_to_flags(text, arr):
    v = 0
    for t in [x.strip() for x in text.split("|")]:
        if t in arr:
            v |= 1 << arr.index(t)
    return v


def _enum_to_text(value, arr, what):
    value = int(value)
    if not 0 <= value < len(arr):
        raise ProtoError("%s degeri gecersiz: %d" % (what, value))
    return arr[value]


def _subtype_text(type_val, sub_val):
    sub_val = int(sub_val)
    if type_val in SUB:
        if not 0 <= sub_val < len(SUB[type_val]):
            raise ProtoError("Alt tur (subtype) bu tur icin gecersiz: %d" % sub_val)
        return SUB[type_val][sub_val]
    if sub_val != 0:
        raise ProtoError("Bu turun alt turu yok (subtype=0 olmali)")
    return "0"


def _to_int(v, name):
    try:
        iv = int(str(v).strip())
    except (TypeError, ValueError):
        raise ProtoError("%s sayi olmali" % name)
    lo, hi = RANGES.get(name, (-2147483648, 2147483647))
    if not lo <= iv <= hi:
        raise ProtoError("%s %d..%d araliginda olmali" % (name, lo, hi))
    return iv


def _clean_name(name):
    name = (name or "").replace("\r", "").replace("\n", "").replace("\t", " ").strip()
    if not name:
        raise ProtoError("Esya adi bos olamaz")
    try:
        raw = name.encode(ENC)
    except UnicodeEncodeError:
        raise ProtoError("Esya adinda Turkce (latin5) disinda karakter var")
    if len(raw) > 24:
        raise ProtoError("Esya adi en fazla 24 bayt olabilir")
    return raw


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
    old = sorted(x for x in os.listdir(BACKUP_DIR) if x.startswith(base))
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


def _row_vnum(cols):
    key = cols[0].strip()
    if b"~" in key:
        return None
    try:
        return int(key)
    except ValueError:
        return None


def action_rows(vnums):
    """txt'deki satirlarin sayisal degerleri (panelin MySQL kopyasi bazi alanlari kaybeder)."""
    want = set(vnums)
    out = {}
    lines = _read(PROTO).split(b"\n")
    for ln in lines[1:]:
        if not ln:
            continue
        cols = ln.split(b"\t")
        v = _row_vnum(cols)
        if v is None or v not in want or len(cols) < 37:
            continue
        def num(i):
            try:
                return int(cols[i].strip())
            except ValueError:
                return 0
        out[v] = {"specular": num(34), "socket_pct": num(35), "addon_type": num(36)}
    return {"ok": True, "rows": out}


def _build_fields(cols, fields, type_hint):
    """cols (list of bytes) uzerine alanlari isler; degisen alan adlarini dondurur."""
    changed = []
    f = dict(fields)
    type_val = None
    if "type" in f:
        type_val = int(f["type"])
        cols[2] = _enum_to_text(type_val, T["TYPE"], "Tur").encode("latin-1")
        changed.append("type")
    else:
        type_val = type_hint
    if "subtype" in f or "type" in f:
        sub = f.get("subtype", 0)
        cols[3] = _subtype_text(type_val, sub).encode("latin-1")
        changed.append("subtype")
    for k, arr, ix, what in (("antiflag", T["ANTI"], 5, "Antiflag"), ("flag", T["FLAG"], 6, "Flag"),
                             ("wearflag", T["WEAR"], 7, "Wearflag")):
        if k in f:
            cols[ix] = _flags_to_text(f[k], arr, what).encode("latin-1")
            changed.append(k)
    for k, ix in (("limittype0", 14), ("limittype1", 16)):
        if k in f:
            cols[ix] = _enum_to_text(f[k], T["LIMIT"], "Limit tipi").encode("latin-1")
            changed.append(k)
    for n in range(5):
        k = "applytype%d" % n
        if k in f:
            cols[18 + n * 2] = _enum_to_text(f[k], T["APPLY"], "Apply tipi").encode("latin-1")
            changed.append(k)
    for k in INT_FIELDS:
        if k in f:
            cols[COL[k]] = str(_to_int(f[k], k)).encode("latin-1")
            changed.append(k)
    return changed


def _type_of(cols):
    t = cols[2].strip().decode("latin-1")
    return T["TYPE"].index(t) if t in T["TYPE"] else 0


def _blank_row(ncols):
    cols = [b""] * ncols
    cols[3] = b"0"
    cols[5] = cols[6] = cols[7] = b"NONE"
    cols[8] = b""
    for i in (9, 10, 11, 12, 13, 15, 17, 19, 21, 23, 25, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36):
        cols[i] = b"0"
    cols[4] = b"1"
    cols[14] = cols[16] = b"LIMIT_NONE"
    for i in (18, 20, 22, 24, 26):
        cols[i] = b"APPLY_NONE"
    return cols


def action_apply(patches):
    if not isinstance(patches, list) or not patches:
        raise ProtoError("patches bos")
    if len(patches) > 3000:
        raise ProtoError("en fazla 3000 esya")
    raw = _read(PROTO)
    lines = raw.split(b"\n")
    header_cols = lines[0].split(b"\t")
    ncols = max(len(header_cols), 41)
    index = {}   # vnum -> satir indeksi
    ranges = []
    for i in range(1, len(lines)):
        ln = lines[i]
        if not ln:
            continue
        cols = ln.split(b"\t")
        key = cols[0].strip()
        if b"~" in key:
            try:
                a, b = [int(x) for x in key.split(b"~", 1)]
                ranges.append((a, b))
            except ValueError:
                pass
            continue
        try:
            index[int(key)] = i
        except ValueError:
            pass

    names_raw = _read(NAMES)
    name_lines = names_raw.split(b"\n")
    name_index = {}
    for i in range(1, len(name_lines)):
        p = name_lines[i].split(b"\t", 1)
        if len(p) == 2:
            try:
                name_index[int(p[0])] = i
            except ValueError:
                pass

    result = {"applied": [], "added": [], "skipped": {}, "names": []}
    inserts = []  # (vnum, line)
    name_inserts = []
    for p in patches:
        try:
            vnum = int(p.get("vnum"))
        except (TypeError, ValueError):
            continue
        fields = dict(p.get("fields") or {})
        is_new = bool(p.get("new"))
        newname = None
        if "locale_name" in fields:
            newname = _clean_name(fields.pop("locale_name"))
        try:
            if is_new:
                if vnum in index or any(a <= vnum <= b for a, b in ranges):
                    result["skipped"][vnum] = "vnum zaten var"
                    continue
                if newname is None:
                    raise ProtoError("Yeni esya icin ad gerekli")
                cols = _blank_row(ncols)
                cols[0] = str(vnum).encode()
                cols[1] = newname
                _build_fields(cols, fields, 0)
                inserts.append((vnum, b"\t".join(cols)))
                result["added"].append(vnum)
            else:
                if vnum not in index:
                    why = "araliga bagli satir (txt'de ~ ile tanimli)" if any(a <= vnum <= b for a, b in ranges) \
                        else "txt'de yok"
                    result["skipped"][vnum] = why
                    continue
                i = index[vnum]
                cols = lines[i].split(b"\t")
                if len(cols) < 37:
                    cols += [b""] * (ncols - len(cols))
                if fields:
                    _build_fields(cols, fields, _type_of(cols))
                    lines[i] = b"\t".join(cols)
                result["applied"].append(vnum)
            if newname is not None:
                if vnum in name_index:
                    name_lines[name_index[vnum]] = b"%d\t%s" % (vnum, newname)
                else:
                    name_inserts.append((vnum, b"%d\t%s" % (vnum, newname)))
                result["names"].append(vnum)
        except ProtoError as e:
            result["skipped"][vnum] = str(e)

    if not result["applied"] and not result["added"] and not result["names"]:
        result["ok"] = False
        result["error"] = "islenecek degisiklik yok"
        return result

    # yeni satirlari vnum sirasina gore ekle
    for vnum, line in sorted(inserts):
        pos = None
        for i in range(1, len(lines)):
            cols = lines[i].split(b"\t", 1)
            v = _row_vnum(cols) if lines[i] else None
            if v is not None and v > vnum:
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
    # dogrulama: degisen/yeni satirlarin tum sembolleri cozulebilmeli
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
    for ln in data.split(b"\n")[1:]:
        if not ln:
            continue
        cols = ln.split(b"\t")
        v = _row_vnum(cols)
        if v is None or v not in vnums:
            continue
        if len(cols) < 37:
            raise ProtoError("%d: kolon sayisi eksik" % v)
        s = lambda i: cols[i].strip().decode("latin-1")
        if s(2) not in T["TYPE"]:
            raise ProtoError("%d: gecersiz tur" % v)
        t = T["TYPE"].index(s(2))
        if t in SUB and s(3) not in SUB[t]:
            raise ProtoError("%d: gecersiz alt tur" % v)
        if s(14) not in T["LIMIT"] or s(16) not in T["LIMIT"]:
            raise ProtoError("%d: gecersiz limit" % v)
        for i in (18, 20, 22, 24, 26):
            if s(i) not in T["APPLY"]:
                raise ProtoError("%d: gecersiz apply" % v)
        for i in range(9, 14):
            int(s(i))
        for i in list(range(15, 16)) + [17, 19, 21, 23, 25, 27] + list(range(28, 37)):
            int(s(i))


# ---------------------------------------------------------------- blend.txt (sebnem degerleri)
# game core blend.txt'yi yalnizca ACILISTA okur (RELOAD p yetmez); panel bunu kullaniciya soyler.
BLEND = "/usr/game/share/locale/turkey/blend.txt"
BLEND_LEVELS = 5
# apply_type icin izinli adlar (game/src/constants.cpp c_aApplyTypeNames). Taninmayan ad
# core acilisinda blend.txt'nin TAMAMINI bozar; bu yuzden beyaz liste disi yazilmaz.
BLEND_APPLY_NAMES = frozenset("""
MAX_HP MAX_SP CON INT STR DEX ATTACK_SPEED MOVE_SPEED CAST_SPEED HP_REGEN SP_REGEN POISON_PCT STUN_PCT SLOW
CRITICAL_PCT PENETRATE_PCT ATTBONUS_HUMAN ATTBONUS_ANIMAL ATTBONUS_UNDEAD ATTBONUS_DEVIL STEAL_HP STEAL_SP
MANA_BURN_PCT BLOCK DODGE RESIST_SWORD RESIST_TWOHAND RESIST_DAGGER RESIST_BELL RESIST_FAN RESIST_BOW RESIST_FIRE
RESIST_ELEC RESIST_MAGIC RESIST_WIND REFLECT_MELEE REFLECT_CURSE POISON_REDUCE KILL_SP_RECOVER EXP_DOUBLE_BONUS
GOLD_DOUBLE_BONUS ITEM_DROP_BONUS KILL_HP_RECOVER ADD_BOW_DISTANCE ATT_BONUS DEF_BONUS MAGIC_ATT_GRADE
MAGIC_DEF_GRADE MAX_STAMINA ATT_BONUS_TO_WARRIOR ATT_BONUS_TO_ASSASSIN ATT_BONUS_TO_SURA ATT_BONUS_TO_SHAMAN
ATT_BONUS_TO_MONSTER MALL_ATTBONUS MALL_DEFBONUS MALL_EXPBONUS MALL_ITEMBONUS MALL_GOLDBONUS MAX_HP_PCT MAX_SP_PCT
SKILL_DAMAGE_BONUS NORMAL_HIT_DAMAGE_BONUS SKILL_DEFEND_BONUS NORMAL_HIT_DEFEND_BONUS PCBANG_EXP_BONUS
PCBANG_DROP_BONUS RESIST_WARRIOR RESIST_ASSASSIN RESIST_SURA RESIST_SHAMAN ENERGY COSTUME_ATTR_BONUS
MAGIC_ATTBONUS_PER MELEE_MAGIC_ATTBONUS_PER RESIST_ICE RESIST_EARTH RESIST_DARK RESIST_CRITICAL RESIST_PENETRATE
ATT_BONUS_TO_WOLFMAN RESIST_WOLFMAN RESIST_CLAW ANTI_RESIST_MAGIC ATTBONUS_METIN RESIST_MONSTER ATTBONUS_ELEC
ATTBONUS_FIRE ATTBONUS_ICE ATTBONUS_WIND ATTBONUS_EARTH ATTBONUS_DARK ANTI_SWORD ANTI_TWOHAND ANTI_DAGGER ANTI_BELL
ANTI_FAN ANTI_BOW ANTI_HUMAN ATT_MONSTER_NEW ATT_BOSS ATTBONUS_ELEMENT PVM_NORM_HIT_BONUS
""".split())


def _blend_parse(lines):
    """satir listesi -> {vnum: {"apply": ad, "apply_value": satir_no, "apply_duration": satir_no}}"""
    out, cur = {}, None
    for i, ln in enumerate(lines):
        if ln.startswith(b"#"):
            continue
        tok = ln.split()
        if not tok:
            continue
        key = tok[0].lower()
        if key == b"section":
            cur = {}
        elif cur is None:
            continue
        elif key == b"item_vnum" and len(tok) > 1 and tok[1].isdigit():
            cur["vnum"] = int(tok[1])
        elif key == b"apply_type" and len(tok) > 1:
            cur["apply"] = tok[1].decode("ascii", "replace")
            cur["apply_line"] = i
        elif key in (b"apply_value", b"apply_duration"):
            cur[key.decode()] = i
        elif key == b"end":
            if "vnum" in cur:
                out.setdefault(cur["vnum"], cur)  # core ilk eslesen bolumu kullanir
            cur = None
    return out


def _blend_nums(line):
    return [int(x) for x in line.split()[1:1 + BLEND_LEVELS] if x.lstrip(b"-").isdigit()]


def action_blend_get():
    if not os.path.isfile(BLEND):
        return {"ok": False, "error": "blend.txt bulunamadi"}
    lines = _read(BLEND).split(b"\n")
    items = []
    for vnum, s in sorted(_blend_parse(lines).items()):
        if "apply_value" not in s or "apply_duration" not in s:
            continue
        items.append({"vnum": vnum, "apply": s.get("apply", ""),
                      "values": _blend_nums(lines[s["apply_value"]]),
                      "durations": _blend_nums(lines[s["apply_duration"]])})
    return {"ok": True, "items": items}


def _blend_list(raw, lo, hi, what):
    if not isinstance(raw, list) or len(raw) != BLEND_LEVELS:
        raise ProtoError("%s: %d kademe gerekli" % (what, BLEND_LEVELS))
    out = []
    for v in raw:
        iv = _to_int(v, what)
        if not lo <= iv <= hi:
            raise ProtoError("%s %d..%d araliginda olmali" % (what, lo, hi))
        out.append(iv)
    return out


def action_blend_apply(rows):
    if not isinstance(rows, list) or not rows or len(rows) > 100:
        raise ProtoError("rows bos veya cok buyuk")
    lines = _read(BLEND).split(b"\n")
    secs = _blend_parse(lines)
    done = []
    for r in rows:
        vnum = _to_int((r or {}).get("vnum"), "vnum")
        s = secs.get(vnum)
        if not s or "apply_value" not in s or "apply_duration" not in s:
            raise ProtoError("blend.txt icinde %d bolumu yok" % vnum)
        apply_name = r.get("apply")
        if apply_name:
            if apply_name not in BLEND_APPLY_NAMES:
                raise ProtoError("gecersiz efsun turu")
            i = s.get("apply_line")
            if i is None:
                raise ProtoError("blend.txt: %d icin apply_type satiri yok" % vnum)
            indent = lines[i][:len(lines[i]) - len(lines[i].lstrip())]
            tail = b"\r" if lines[i].endswith(b"\r") else b""
            lines[i] = indent + b"apply_type\t" + apply_name.encode() + tail
        for key, nums in (("apply_value",_blend_list(r.get("values"), 0, 1000000, "deger")),
                          ("apply_duration", _blend_list(r.get("durations"), 1, 31536000, "sure"))):
            old = lines[s[key]]
            indent = old[:len(old) - len(old.lstrip())]
            tail = b"\r" if old.endswith(b"\r") else b""
            lines[s[key]] = indent + key.encode() + b"".join(b"\t%d" % n for n in nums) + tail
        done.append(vnum)
    stamp = time.strftime("%Y%m%d_%H%M%S")
    backup = _backup(BLEND, stamp)
    _atomic_write(BLEND, b"\n".join(lines))
    return {"ok": True, "applied": done, "backup": backup}
