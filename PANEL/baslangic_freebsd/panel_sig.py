#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Panel "Sandik Icerikleri" sayfasi icin special_item_group.txt okuma / yazma.

freebsd_control_api.py tarafindan import edilir (/usr/game/panel_control/).
Tek dogruluk kaynagi oyunun okudugu dosyadir; MySQL kullanilmaz.

Ayristirma game/src/text_file_loader.cpp + item_manager_read_tables.cpp ile ayni:
  - satir bosluk/tab ile bolunur, '#' ile baslayan sozcuk satiri tamamen yok saydirir
  - ayni anahtar tekrarlanirsa ILKI gecerlidir
  - esyalar 1,2,3... diye okunur, ilk eksik numarada (en fazla 255) durulur
  - ayni Vnum'lu iki gruptan ILKI gecerlidir

Yazarken yalnizca duzenlenen grubun esya satirlari degisir; dosyanin kalani
bayt bayt korunur. Her yazmadan once yedek alinir, dosya atomik degistirilir.
"""
from __future__ import print_function

import hashlib
import mmap
import os
import re
import subprocess
import threading
import time

SIG_PATH = "/usr/game/share/locale/turkey/special_item_group.txt"
PROTO_PATH = "/usr/game/db/item_proto.txt"
NAMES_PATH = "/usr/game/db/item_names.txt"
BACKUP_DIR = "/root/panel_backups/sandik/auto"
BACKUP_KEEP = 200

# main.cpp icindeki canli yenileme satirlarinin ortak oneki
LIVE_MARK = b"PANEL LIVE SPECIAL"
LIVE_OK = b"PANEL LIVE SPECIAL: reload ok"
LIVE_FAIL = b"PANEL LIVE SPECIAL: reload failed"
LIVE_WAIT_SEC = 12.0

CHEST_TYPES = ("ITEM_GIFTBOX", "ITEM_TREASURE_BOX")
NEVER_CHEST_TYPES = ("ITEM_WEAPON", "ITEM_ARMOR")
EDITABLE_GROUP_TYPES = ("normal", "pct")

MAX_ROWS = 255                  # motor "1".."255" anahtarlarini okur
MAX_ITEM_COUNT = 2000           # common/item_length.h ITEM_MAX_COUNT (__EXTENDED_ITEM_COUNT__)
MAX_SPECIAL_COUNT = 2000000000  # yang / tecrube miktari
MAX_WEIGHT = 1000000
MAX_WEIGHT_SUM = 2000000000     # motor olasiliklari int olarak toplar
MAX_RARE = 1000000
YANG_VNUM = 1

# Esya vnum'u yerine yazilabilen ozel sozcukler (item_manager_read_tables.cpp)
EXP_KO = u"경험치"
SPECIAL_LABELS = {
    u"exp": u"Tecrübe puanı (EXP)",
    EXP_KO: u"Tecrübe puanı (EXP)",
    u"mob": u"Canavar çıkar (adet = canavar no)",
    u"group": u"Canavar grubu çıkar (adet = grup no)",
    u"slow": u"Yavaşlatma etkisi",
    u"drain_hp": u"Can azaltma (%)",
    u"poison": u"Zehirleme",
    u"돈꾸러미": u"Yang",
}
ADDABLE_SPECIALS = (u"exp",)

LOCK = threading.Lock()
_cache = {}


class SigError(Exception):
    def __init__(self, message, code=400):
        Exception.__init__(self, message)
        self.code = code


# ---------------------------------------------------------------- yardimcilar

def decode(raw, enc):
    return raw.decode(enc, "replace")


def to_int(raw, default=0):
    """str_to_number gibi: bastaki rakamlari al."""
    m = re.match(br"^\s*([+-]?\d+)", raw)
    return int(m.group(1)) if m else default


def read_bytes(path):
    with open(path, "rb") as f:
        return f.read()


def cached(path, builder):
    st = os.stat(path)
    key = (st.st_mtime, st.st_size)
    hit = _cache.get(path)
    if hit and hit[0] == key:
        return hit[1]
    value = builder(read_bytes(path))
    _cache[path] = (key, value)
    return value


# ---------------------------------------------------------------- item_proto

def build_proto(data):
    single, ranges = {}, []
    for line in data.split(b"\n")[1:]:
        cols = line.split(b"\t")
        if len(cols) < 3:
            continue
        key = cols[0].strip()
        info = (decode(cols[2].strip(), "ascii"), cols[1])
        if b"~" in key:
            try:
                a, b = [int(x) for x in key.split(b"~", 1)]
            except ValueError:
                continue
            ranges.append((a, b, info))
        elif key.isdigit():
            single[int(key)] = info
    return single, ranges


def build_names(data):
    out = {}
    for line in data.split(b"\n")[1:]:
        cols = line.rstrip(b"\r").split(b"\t")
        if len(cols) > 1 and cols[0].isdigit():
            out[int(cols[0])] = decode(cols[1], "cp1254").strip()
    return out


class Catalog(object):
    def __init__(self):
        self.single, self.ranges = cached(PROTO_PATH, build_proto)
        try:
            self.names = cached(NAMES_PATH, build_names)
        except OSError:
            self.names = {}

    def info(self, vnum):
        hit = self.single.get(vnum)
        if hit:
            return hit
        for a, b, info in self.ranges:
            if a <= vnum <= b:
                return info
        return None

    def exists(self, vnum):
        return self.info(vnum) is not None

    def type_of(self, vnum):
        info = self.info(vnum)
        return info[0] if info else ""

    def name(self, vnum):
        if vnum == YANG_VNUM:
            return u"Yang"
        name = self.names.get(vnum)
        if name:
            return name.strip(u'"')
        # "110000~110099" gibi aralik tanimli esyalar araligin ilk adini kullanir
        if vnum not in self.single:
            for a, b, _ in self.ranges:
                if a <= vnum <= b and self.names.get(a):
                    return self.names[a].strip(u'"')
        info = self.info(vnum)
        if not info:
            return u""
        name = decode(info[1], "cp949")
        return u"İsimsiz eşya" if u"�" in name else name


# ---------------------------------------------------------------- dosya ayristirma

def tokenize(line):
    """file_loader.cpp CMemoryTextFileLoader::SplitLine. Yok sayilan satirda []."""
    line = line.rstrip(b"\r")
    out = []
    pos, n = 0, len(line)
    while pos < n:
        while pos < n and line[pos:pos + 1] in (b" ", b"\t"):
            pos += 1
        if pos >= n:
            break
        ch = line[pos:pos + 1]
        if ch == b"#" and line[pos:pos + 4] != b"#--#":
            return []
        if ch == b'"':
            end = line.find(b'"', pos + 1)
            if end < 0:
                return []
            out.append(line[pos + 1:end])
            pos = end + 1
        else:
            end = pos
            while end < n and line[end:end + 1] not in (b" ", b"\t"):
                end += 1
            out.append(line[pos:end])
            pos = end
    return out


class Group(object):
    def __init__(self, name, start):
        self.name = name
        self.start = start
        self.end = None
        self.keys = {}      # anahtar -> (satir no, degerler)  (ilk gecen)
        self.numbered = []  # rakam anahtarli tum satir numaralari

    def first(self, key):
        hit = self.keys.get(key)
        return hit[1][0] if hit and hit[1] else None

    @property
    def vnum(self):
        raw = self.first(b"vnum")
        return to_int(raw) if raw is not None else None

    @property
    def kind(self):
        raw = (self.first(b"type") or b"").lower()
        if raw in (b"pct", b"quest", b"special", b"attr"):
            return raw.decode("ascii")
        return "normal"

    def effective(self):
        """Motorun gercekten okudugu esya satirlari: [(satir no, degerler)]."""
        out = []
        for k in range(1, MAX_ROWS + 1):
            hit = self.keys.get(str(k).encode("ascii"))
            if hit is None:
                break
            out.append(hit)
        return out

    def ignored_lines(self):
        used = set(i for i, _ in self.effective())
        return [i for i in self.numbered if i not in used]


def parse(data):
    """-> (satirlar, gruplar, hatalar)"""
    lines = data.split(b"\n")
    groups, errors = [], []
    cur = None
    for i, line in enumerate(lines):
        tok = tokenize(line)
        if not tok:
            continue
        key = tok[0].lower()
        if key.startswith(b"{"):
            continue
        if key.startswith(b"}"):
            if cur is None:
                errors.append("satir %d: fazladan '}'" % (i + 1))
            else:
                cur.end = i
                cur = None
            continue
        if key == b"group":
            if len(tok) != 2:
                errors.append("satir %d: grup adi tek sozcuk olmali" % (i + 1))
            if cur is not None:
                errors.append("satir %d: onceki grup kapanmamis" % (i + 1))
            cur = Group(tok[1] if len(tok) > 1 else b"", i)
            groups.append(cur)
            continue
        if cur is None:
            errors.append("satir %d: grup disinda veri" % (i + 1))
            continue
        if len(tok) == 1:
            errors.append("satir %d: anahtarin degeri yok" % (i + 1))
            continue
        if key.isdigit():
            cur.numbered.append(i)
        if key not in cur.keys:
            cur.keys[key] = (i, tok[1:])
    if cur is not None:
        errors.append("son grup kapanmamis")
    return lines, groups, errors


def active_groups(groups):
    """Vnum -> motorun esya sandigi olarak kullandigi (ilk) grup. attr/quest ayri haritada."""
    out = {}
    for g in groups:
        if g.vnum is not None and g.kind not in ("attr", "quest") and g.vnum not in out:
            out[g.vnum] = g
    return out


def block_rev(lines, group):
    if group is None:
        return ""
    return hashlib.sha1(b"\n".join(lines[group.start:group.end + 1])).hexdigest()


# ---------------------------------------------------------------- okuma

def row_from_values(values):
    """Dosyadaki bir esya satiri -> panel satiri."""
    token = decode(values[0], "cp949")
    return {
        "item": token,
        "count": to_int(values[1]) if len(values) > 1 else 0,
        "prob": to_int(values[2]) if len(values) > 2 else 0,
        "rare": to_int(values[3]) if len(values) > 3 else None,
    }


def decorate(row, cat):
    token = row["item"]
    if token.isdigit():
        vnum = int(token)
        row["vnum"] = vnum
        row["name"] = cat.name(vnum)
        row["special"] = vnum == YANG_VNUM
        row["missing"] = not cat.exists(vnum)
    else:
        row["vnum"] = None
        label = SPECIAL_LABELS.get(token.lower())
        row["name"] = label or token
        row["special"] = True
        row["missing"] = label is None
    return row


def is_chest(vnum, cat, group):
    kind = cat.type_of(vnum)
    if not kind or kind in NEVER_CHEST_TYPES:
        return False
    if kind in CHEST_TYPES:
        return True
    return group is not None and group.kind in EDITABLE_GROUP_TYPES


def chest_summary(vnum, cat, group):
    items = group.effective() if group else []
    ignored = len(group.ignored_lines()) if group else 0
    preview = []
    for _, values in items:
        if values[0].isdigit():
            preview.append(int(values[0]))
        if len(preview) == 5:
            break
    return {
        "vnum": vnum,
        "name": cat.name(vnum),
        "item_type": cat.type_of(vnum),
        "group_type": group.kind if group else "",
        "count": len(items),
        "ignored": ignored,
        "preview": preview,
        "editable": group is None or group.kind in EDITABLE_GROUP_TYPES,
    }


def chest_vnums(cat, active):
    found = set(v for v, g in active.items() if is_chest(v, cat, g))
    found.update(v for v, info in cat.single.items() if info[0] in CHEST_TYPES)
    return sorted(found)


def load():
    cat = Catalog()
    data = read_bytes(SIG_PATH)
    lines, groups, errors = parse(data)
    return cat, data, lines, groups, errors


def action_list(core_table):
    cat, data, _, groups, errors = load()
    active = active_groups(groups)
    chests = [chest_summary(v, cat, active.get(v)) for v in chest_vnums(cat, active)]
    listed = set(c["vnum"] for c in chests)
    return {
        "ok": True,
        "chests": chests,
        "file": {
            "path": SIG_PATH,
            "md5": hashlib.md5(data).hexdigest(),
            "mtime": int(os.stat(SIG_PATH).st_mtime),
            "groups": len(groups),
            "hidden_groups": len([g for g in groups if g.vnum not in listed]),
            "errors": errors[:10],
        },
        "engine": engine_state(core_table),
    }


def action_get(vnum):
    cat, _, lines, groups, _ = load()
    group = active_groups(groups).get(vnum)
    if not is_chest(vnum, cat, group):
        raise SigError("%d bir sandik degil" % vnum, 404)
    rows = [decorate(row_from_values(v), cat) for _, v in group.effective()] if group else []
    res = chest_summary(vnum, cat, group)
    res["group_name"] = decode(group.name, "cp949") if group else ""
    return {"ok": True, "chest": res, "rows": rows, "rev": block_rev(lines, group)}


FOLD = {ord(a): b for a, b in zip(u"şŞıİIğĞüÜöÖçÇâÂîÎûÛ", u"ssiiigguuooccaaiiuu")}


def fold(text):
    return text.translate(FOLD).lower()


def action_search(query, limit=40):
    cat = Catalog()
    q = fold(query.strip())
    if not q:
        return {"ok": True, "items": []}
    exact, starts, contains = [], [], []
    if q in (u"exp", u"tecrube"):
        exact.append({"item": u"exp", "vnum": None, "name": SPECIAL_LABELS[u"exp"], "special": True})
    for vnum in sorted(cat.single):
        name = cat.name(vnum)
        folded = fold(name)
        row = None
        if q.isdigit():
            s = str(vnum)
            if s == q:
                row = exact
            elif s.startswith(q):
                row = starts
        if row is None and q in folded:
            row = starts if folded.startswith(q) else contains
        if row is not None:
            row.append({"item": str(vnum), "vnum": vnum, "name": name, "special": vnum == YANG_VNUM})
    # Aralik tanimli esyalar (simya vb.) yalnizca tam vnum ile bulunur
    if q.isdigit() and int(q) not in cat.single and cat.exists(int(q)):
        v = int(q)
        exact.append({"item": str(v), "vnum": v, "name": cat.name(v), "special": False})
    return {"ok": True, "items": (exact + starts + contains)[:limit]}


# ---------------------------------------------------------------- dogrulama ve yazma

def is_int(value):
    return isinstance(value, int) and not isinstance(value, bool)


def same_values(a, b):
    return all(a.get(k) == b.get(k) for k in ("item", "count", "prob", "rare"))


def validate_rows(rows, kind, old_rows, cat):
    """-> temiz satirlar. Dosyada zaten bulunan satirlar degistirilmediyse aynen kabul edilir."""
    if not isinstance(rows, list) or not rows:
        raise SigError("Sandik bos birakilamaz: en az 1 esya olmali (bos grup oyunu cokertir)")
    if len(rows) > MAX_ROWS:
        raise SigError("En fazla %d satir olabilir (motor sonrasini okumaz)" % MAX_ROWS)
    old_tokens = set(r["item"] for r in old_rows)
    unused = list(old_rows)
    out = []
    for n, raw in enumerate(rows, 1):
        where = "%d. satir" % n
        if not isinstance(raw, dict):
            raise SigError("%s gecersiz" % where)
        row = {"item": raw.get("item"), "count": raw.get("count"), "prob": raw.get("prob"),
               "rare": raw.get("rare")}
        token = row["item"]
        if not isinstance(token, type(u"")) or not token or len(token) > 40 or re.search(u"[\\s\"#{}]", token):
            raise SigError("%s: esya kodu gecersiz" % where)
        for key in ("count", "prob"):
            if not is_int(row[key]):
                raise SigError("%s: adet ve sans tam sayi olmali" % where)
        if row["rare"] is not None and not is_int(row["rare"]):
            raise SigError("%s: nadirlik tam sayi olmali" % where)

        if token.isdigit():
            vnum = int(token)
            if str(vnum) != token or not cat.exists(vnum):
                raise SigError("%s: %s numarali esya item_proto'da yok" % (where, token))
            special = vnum == YANG_VNUM
        else:
            if token not in old_tokens and token not in ADDABLE_SPECIALS:
                raise SigError("%s: '%s' eklenemez" % (where, token))
            special = True

        # Motor olasiligi 0 olan satiri atlar; grup bos kalirsa oyun coker.
        if row["prob"] < 1:
            raise SigError("%s: sans en az 1 olmali (cikmasin istiyorsaniz satiri silin)" % where)

        unchanged = None
        for i, old in enumerate(unused):
            if same_values(old, row):
                unchanged = unused.pop(i)
                break
        if unchanged is None:
            top = MAX_SPECIAL_COUNT if special else MAX_ITEM_COUNT
            low = 0 if special and not token.isdigit() else 1
            if not low <= row["count"] <= top:
                raise SigError("%s: adet %d-%d araliginda olmali" % (where, low, top))
            if kind == "pct" and row["prob"] > 100:
                raise SigError("%s: yuzde sandiginda sans 1-100 araliginda olmali" % where)
            if row["prob"] > MAX_WEIGHT:
                raise SigError("%s: sans en fazla %d olabilir" % (where, MAX_WEIGHT))
            if row["rare"] is not None and not 0 <= row["rare"] <= MAX_RARE:
                raise SigError("%s: nadirlik 0-%d araliginda olmali" % (where, MAX_RARE))
        out.append(row)
    if sum(r["prob"] for r in out) > MAX_WEIGHT_SUM:
        raise SigError("Sans toplami cok buyuk")
    return out


def row_line(index, row):
    parts = [str(index).encode("ascii"), row["item"].encode("cp949"),
             str(row["count"]).encode("ascii"), str(row["prob"]).encode("ascii")]
    if row["rare"] is not None:
        parts.append(str(row["rare"]).encode("ascii"))
    return b"\t" + b"\t".join(parts)


def rewrite_group(lines, group, rows):
    """Grubun yeni satirlari. Esya disi satirlar (Vnum, Type, effect, yorum) aynen kalir."""
    effective = group.effective()
    old_index = [i for i, _ in effective]
    ignored = set(group.ignored_lines())
    new_items = []
    for n, row in enumerate(rows, 1):
        line = None
        if n <= len(effective):
            i, values = effective[n - 1]
            if same_values(row_from_values(values), row):
                line = lines[i]
        if line is None:
            line = row_line(n, row)
            if lines[group.start].endswith(b"\r"):
                line += b"\r"
        new_items.append(line)

    block = []
    placed = False
    for i in range(group.start, group.end + 1):
        if i in old_index:
            if not placed:
                block.extend(new_items)
                placed = True
            continue
        if i == group.end and not placed:
            block.extend(new_items)
            placed = True
        if i in ignored:
            # Motor bu satiri zaten okumuyordu; yeniden numaralamada canlanmasin
            block.append(b"#" + lines[i])
        else:
            block.append(lines[i])
    return block


def new_group_block(vnum, kind, rows):
    block = [b"Group\tpanel_" + str(vnum).encode("ascii"), b"{", b"\tVnum\t" + str(vnum).encode("ascii")]
    if kind == "pct":
        block.append(b"\tType\tPct")
    block.extend(row_line(n, r) for n, r in enumerate(rows, 1))
    block.append(b"}")
    return block


def build_new_content(data, vnum, rev, kind, rows, cat):
    """Saf fonksiyon: yeni dosya icerigi. -> (icerik, degisti_mi, satir_sayisi)"""
    lines, groups, errors = parse(data)
    if errors:
        raise SigError("Sunucu dosyasinda bozuk satir var, once duzeltilmeli: " + errors[0], 409)
    group = active_groups(groups).get(vnum)
    if not is_chest(vnum, cat, group):
        raise SigError("%d bir sandik degil" % vnum, 404)
    if group is not None and group.kind not in EDITABLE_GROUP_TYPES:
        raise SigError("Bu grup tipi (%s) panelden duzenlenemez" % group.kind)
    if rev != block_rev(lines, group):
        raise SigError("Bu sandik siz duzenlerken sunucuda degisti. Sayfayi yenileyip tekrar deneyin.", 409)
    if group is not None:
        kind = group.kind
    elif kind not in EDITABLE_GROUP_TYPES:
        raise SigError("Sandik tipi secilmeli")

    old_rows = [row_from_values(v) for _, v in group.effective()] if group else []
    clean = validate_rows(rows, kind, old_rows, cat)

    if group is not None:
        if len(clean) == len(old_rows) and all(same_values(a, b) for a, b in zip(clean, old_rows)):
            return data, False, len(clean)
        new_lines = lines[:group.start] + rewrite_group(lines, group, clean) + lines[group.end + 1:]
        out = b"\n".join(new_lines)
    else:
        out = data
        if out and not out.endswith(b"\n"):
            out += b"\n"
        out += b"\n".join(new_group_block(vnum, kind, clean)) + b"\n"

    verify(data, out, vnum, clean, group is None)
    return out, True, len(clean)


def verify(old, new, vnum, rows, created):
    """Yazmadan once: hedef grup istenen gibi, diger tum gruplar bayt bayt ayni."""
    old_lines, old_groups, _ = parse(old)
    new_lines, new_groups, errors = parse(new)
    if errors:
        raise SigError("Dogrulama basarisiz: " + errors[0], 500)
    if len(new_groups) != len(old_groups) + (1 if created else 0):
        raise SigError("Dogrulama basarisiz: grup sayisi degisti", 500)
    target = active_groups(new_groups).get(vnum)
    if target is None:
        raise SigError("Dogrulama basarisiz: grup bulunamadi", 500)
    got = [row_from_values(v) for _, v in target.effective()]
    if len(got) != len(rows) or not all(same_values(a, b) for a, b in zip(got, rows)):
        raise SigError("Dogrulama basarisiz: satirlar eslesmiyor", 500)
    others_new = [b"\n".join(new_lines[g.start:g.end + 1]) for g in new_groups if g is not target]
    old_target = active_groups(old_groups).get(vnum)
    others_old = [b"\n".join(old_lines[g.start:g.end + 1]) for g in old_groups
                  if old_target is None or g.start != old_target.start]
    if others_new != others_old:
        raise SigError("Dogrulama basarisiz: baska bir grup etkilendi", 500)


def backup(data, vnum):
    os.makedirs(BACKUP_DIR, mode=0o700, exist_ok=True)
    now = time.time()
    name = "%s_%03d_%d.txt" % (time.strftime("%Y%m%d_%H%M%S", time.localtime(now)),
                              int(now * 1000) % 1000, vnum)
    path = os.path.join(BACKUP_DIR, name)
    with open(path, "wb") as f:
        f.write(data)
        f.flush()
        os.fsync(f.fileno())
    old = sorted(n for n in os.listdir(BACKUP_DIR) if n.endswith(".txt"))
    for extra in old[:-BACKUP_KEEP]:
        try:
            os.remove(os.path.join(BACKUP_DIR, extra))
        except OSError:
            pass
    return path


def write_atomic(path, data):
    st = os.stat(path)
    tmp = path + ".panel_tmp"
    with open(tmp, "wb") as f:
        f.write(data)
        f.flush()
        os.fsync(f.fileno())
    os.chmod(tmp, st.st_mode & 0o7777)
    if hasattr(os, "chown"):
        os.chown(tmp, st.st_uid, st.st_gid)
    # Motor degisikligi saniye cozunurluklu mtime ile anlar: her yazimda ileri gitmeli
    stamp = max(int(time.time()), int(st.st_mtime) + 1)
    os.utime(tmp, (stamp, stamp))
    os.replace(tmp, path)


def action_save(payload, core_table):
    if not isinstance(payload, dict):
        raise SigError("Gecersiz istek")
    vnum = payload.get("vnum")
    rev = payload.get("rev")
    if not is_int(vnum) or vnum <= 0 or not isinstance(rev, type(u"")):
        raise SigError("Gecersiz istek")
    if not LOCK.acquire(timeout=20):
        raise SigError("Baska bir kayit suruyor", 409)
    try:
        cat = Catalog()
        data = read_bytes(SIG_PATH)
        content, changed, count = build_new_content(
            data, vnum, rev, payload.get("group_type"), payload.get("rows"), cat)
        if not changed:
            res = {"ok": True, "changed": False, "count": count, "backup": None,
                   "engine": engine_state(core_table)}
        else:
            saved = backup(data, vnum)
            marks = log_marks(core_table)
            write_atomic(SIG_PATH, content)
            res = {"ok": True, "changed": True, "count": count, "backup": saved,
                   "engine": wait_reload(core_table, marks)}
        lines, groups, _ = parse(content)
        res["rev"] = block_rev(lines, active_groups(groups).get(vnum))
        return res
    finally:
        LOCK.release()


# ---------------------------------------------------------------- canli yenileme durumu

def game_cores(core_table):
    """Calisan oyun core'lari (db ve auth sandik dosyasini kullanmaz)."""
    out = []
    for name, info in sorted(core_table.items()):
        if name in ("db", "auth"):
            continue
        try:
            with open(os.path.join(info["dir"], "pid"), "r") as f:
                pid = int(f.read().split()[0])
            os.kill(pid, 0)
        except (OSError, ValueError, IndexError):
            continue
        out.append((name, info, pid))
    return out


def binary_supports(path):
    try:
        st = os.stat(path)
        key = (path, "live")
        stamp = (st.st_mtime, st.st_size)
        hit = _cache.get(key)
        if hit and hit[0] == stamp:
            return hit[1]
        with open(path, "rb") as f:
            view = mmap.mmap(f.fileno(), 0, access=mmap.ACCESS_READ)
            try:
                found = view.find(LIVE_MARK) >= 0
            finally:
                view.close()
        _cache[key] = (stamp, found)
        return found
    except (OSError, ValueError):
        return False


def process_age(pid):
    try:
        out = subprocess.check_output(["/bin/ps", "-o", "etimes=", "-p", str(pid)], timeout=5)
        return int(out.split()[0])
    except Exception:
        return None


def core_support(info, pid):
    """'canli' | 'restart_gerekli' | 'destek_yok'"""
    path = os.path.join(info["dir"], info["bin"])
    if not binary_supports(path):
        return "destek_yok"
    age = process_age(pid)
    # Core, yeni binary kopyalanmadan once baslatildiysa hala eski kodu calistiriyor
    if age is not None and os.stat(path).st_mtime > time.time() - age + 2:
        return "restart_gerekli"
    return "canli"


def engine_state(core_table):
    return [{"core": name, "state": core_support(info, pid)} for name, info, pid in game_cores(core_table)]


def log_marks(core_table):
    marks = {}
    for name, info, _ in game_cores(core_table):
        for log in ("syslog", "syserr"):
            path = os.path.join(info["dir"], log)
            try:
                marks[path] = os.path.getsize(path)
            except OSError:
                marks[path] = 0
    return marks


def log_tail(path, offset):
    try:
        size = os.path.getsize(path)
        if size < offset:  # log dondurulmus
            offset = 0
        with open(path, "rb") as f:
            f.seek(max(offset, size - 8 * 1024 * 1024))
            return f.read()
    except OSError:
        return b""


def wait_reload(core_table, marks):
    """Her core'un logunda yenileme sonucunu bekler."""
    cores = game_cores(core_table)
    state = dict((name, core_support(info, pid)) for name, info, pid in cores)
    waiting = dict((name, info) for name, info, _ in cores if state[name] == "canli")
    deadline = time.time() + LIVE_WAIT_SEC
    while waiting and time.time() < deadline:
        time.sleep(0.5)
        for name, info in list(waiting.items()):
            new = b"".join(log_tail(os.path.join(info["dir"], log), marks.get(os.path.join(info["dir"], log), 0))
                           for log in ("syslog", "syserr"))
            if LIVE_FAIL in new:
                state[name] = "hata"
            elif LIVE_OK in new:
                state[name] = "yuklendi"
            else:
                continue
            del waiting[name]
    for name in waiting:
        state[name] = "yanit_yok"
    return [{"core": name, "state": state[name]} for name, _, _ in cores]
