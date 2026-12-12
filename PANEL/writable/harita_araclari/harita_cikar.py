#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Harita Yonetimi gorsellerini uretir: client pack'lerindeki minimap.dds karolarini
birlestirip assets/img/harita/<sunucu_haritasi>.png yazar.

Kullanim (Windows, Pillow gerekir):
    python harita_cikar.py                      # tum haritalar
    python harita_cikar.py metin2_map_a1 ...    # yalnizca verilenler
    python harita_cikar.py --adlar              # yalnizca Turkce harita adlari

Turkce adlar assets/img/harita/adlar.json dosyasina yazilir. Oncelik:
  1. client locale_game.txt icindeki MAP_<harita> sabiti
  2. client localeinfo.py MINIMAP_ZONE_NAME_DICT (oyun ici minimap basligi)
  3. panel veritabani map_index tablosu (harita numarasina gore)

- Pack dosyalarina yazilmaz; yalnizca okunur.
- Pack anahtarlari Client Src icindeki EterPack.cpp'den okunur (burada tutulmaz).
- Sunucudaki harita listesi ve boyutlari SSH ile okunur (salt-okunur).
- 1 piksel = 1 oyun koordinati (MapSize birimi basina 256 x 256 karo).
"""
import argparse
import glob
import io
import json
import os
import re
import struct
import subprocess
import sys

from PIL import Image

HERE = os.path.dirname(os.path.abspath(__file__))
HTDOCS = os.path.dirname(os.path.dirname(HERE))
OUT_DIR = os.path.join(HTDOCS, "assets", "img", "harita")
DESKTOP = os.path.join(os.path.expanduser("~"), "Desktop", "Mekan2")
PACK_DIR = os.path.join(DESKTOP, "Client Oyuna Giriş Mekan2", "pack")
KEY_SOURCE = os.path.join(DESKTOP, "Client Src", "source", "EterPack", "EterPack.cpp")
SSH_KEY = os.path.join(os.path.expanduser("~"), ".ssh", "ssh_anahtariniz")
SSH_HOST = "root@203.0.113.146"
MYSQL_EXE = r"C:\xampp\mysql\bin\mysql.exe"
TILE = 256
M32 = 0xFFFFFFFF
FOURCC = b"MCOZ"

# Sunucudaki adi client'takinden farkli olan haritalar (client atlasinfo.txt ile uyumlu)
ALIAS = {
    "metin2_map_monkey_dungeon": "metin2_map_monkeydungeon",
    "metin2_map_monkey_dungeon_11": "metin2_map_monkeydungeon",
    "metin2_map_monkey_dungeon_12": "metin2_map_monkeydungeon",
    "metin2_map_monkey_dungeon_13": "metin2_map_monkeydungeon",
    "metin2_map_monkey_dungeon2": "metin2_map_monkeydungeon_02",
    "metin2_map_monkey_dungeon3": "metin2_map_monkeydungeon_03",
    "metin2_guild_village_01": "metin2_guild_village",
    "metin2_guild_village_02": "metin2_guild_village",
    "metin2_guild_village_03": "metin2_guild_village",
    "metin2_map_devilcatacomb": "metin2_map_devilscatacomb",
    "metin2_map_fielddungeon": "map_b_fielddungeon",
    "map_n_threeway": "map_a2",
}


# ---------------------------------------------------------------- pack okuma

def load_keys():
    with open(KEY_SOURCE, "rb") as fh:
        text = fh.read().decode("latin-1")
    keys = []
    for name in ("s_adwEterPackKey", "s_adwEterPackSecurityKey"):
        body = re.search(name + r"\[\]\s*=\s*\{([^}]*)\}", text).group(1)
        keys.append([int(x) for x in re.findall(r"\d+", body)])
    return keys


def tea_decrypt(data, key):
    out = bytearray()
    for off in range(0, len(data) - len(data) % 8, 8):
        y, z = struct.unpack_from("<II", data, off)
        total = (0x9E3779B9 * 32) & M32
        for _ in range(32):
            z = (z - (((((y << 4) & M32) ^ (y >> 5)) + y) ^ (total + key[(total >> 11) & 3]))) & M32
            total = (total - 0x9E3779B9) & M32
            y = (y - (((((z << 4) & M32) ^ (z >> 5)) + z) ^ (total + key[total & 3]))) & M32
        out += struct.pack("<II", y, z)
    return bytes(out)


def lzo1x(src, size):
    """LZO1X acici (client'in kullandigi bicim)."""
    dst = bytearray()
    ip = 0

    def ext_len(base):
        nonlocal ip
        n = 0
        while src[ip] == 0:
            n += 255
            ip += 1
        n += base + src[ip]
        ip += 1
        return n

    state = 0  # 0: literal yok, 1-3: kisa literal, 4: uzun literal
    if src[ip] > 17:
        n = src[ip] - 17
        ip += 1
        dst.extend(src[ip:ip + n])
        ip += n
        state = n if n < 4 else 4
    while True:
        t = src[ip]
        ip += 1
        if t < 16:
            if state == 0:
                n = (ext_len(15) if t == 0 else t) + 3
                dst.extend(src[ip:ip + n])
                ip += n
                state = 4
                continue
            h = src[ip]
            ip += 1
            if state == 4:
                dist, n = 0x801 + (t >> 2) + (h << 2), 3
            else:
                dist, n = 1 + (t >> 2) + (h << 2), 2
            trail = t & 3
        elif t >= 64:
            h = src[ip]
            ip += 1
            dist = 1 + ((t >> 2) & 7) + (h << 3)
            n = (t >> 5) + 1
            trail = t & 3
        elif t >= 32:
            n = ((t & 31) or ext_len(31)) + 2
            w = src[ip] | (src[ip + 1] << 8)
            ip += 2
            dist = 1 + (w >> 2)
            trail = w & 3
        else:
            n = ((t & 7) or ext_len(7)) + 2
            w = src[ip] | (src[ip + 1] << 8)
            ip += 2
            dist = 0x4000 + ((t & 8) << 11) + (w >> 2)
            trail = w & 3
            if dist == 0x4000:
                break
        pos = len(dst) - dist
        if pos < 0:
            raise ValueError("lzo: geri referans tasti")
        if dist >= n:
            dst.extend(dst[pos:pos + n])
        else:
            for i in range(n):
                dst.append(dst[pos + i])
        state = trail
        dst.extend(src[ip:ip + trail])
        ip += trail
    if len(dst) != size:
        raise ValueError("lzo: boyut uyusmuyor %d != %d" % (len(dst), size))
    return bytes(dst)


def mcoz(buf, key):
    cc, enc, comp, real = struct.unpack_from("<4sIII", buf, 0)
    if cc != FOURCC:
        raise ValueError("MCOZ degil")
    if enc:
        dec = tea_decrypt(buf[16:16 + enc], key)
        if dec[:4] != FOURCC:
            raise ValueError("pack anahtari uyusmuyor")
        return lzo1x(dec[4:4 + comp], real)
    return lzo1x(buf[20:20 + comp], real)


def pack_order():
    """Client'in yukleme sirasi (pack/Index); once yazilan onceliklidir."""
    with open(os.path.join(PACK_DIR, "Index"), encoding="latin-1") as fh:
        listed = [l.strip().lower() for l in fh if l.strip() not in ("", "*", "PACK")]
    files = {os.path.splitext(os.path.basename(p))[0].lower(): os.path.splitext(os.path.basename(p))[0]
             for p in glob.glob(os.path.join(PACK_DIR, "*.eix"))}
    ordered = [files[n] for n in listed if n in files]
    ordered += [files[n] for n in sorted(files) if files[n] not in ordered]
    return ordered


def read_index(pack, key):
    with open(os.path.join(PACK_DIR, pack + ".eix"), "rb") as fh:
        raw = fh.read()
    if raw[:4] == FOURCC:
        raw = mcoz(raw, key)
    magic, _version, count = struct.unpack_from("<4sII", raw, 0)
    if magic != b"EPKD":
        raise ValueError("indeks bicimi taninmadi")
    for i in range(count):
        o = 12 + i * 192
        name = raw[o + 4:o + 165].split(b"\0")[0].decode("cp949", "replace")
        _crc, _real, size, _dcrc, pos = struct.unpack_from("<IiiIi", raw, o + 168)
        if name:
            yield name.replace("\\", "/").lower(), size, pos, raw[o + 188]


def read_entry(entry, seckey):
    pack, size, pos, kind = entry
    with open(os.path.join(PACK_DIR, pack + ".epk"), "rb") as fh:
        fh.seek(pos)
        buf = fh.read(size)
    if kind == 0:
        return buf
    if kind in (1, 2):
        return mcoz(buf, seckey)
    raise ValueError("desteklenmeyen sikistirma turu %d" % kind)


# ---------------------------------------------------------------- sunucu

def server_maps():
    script = r"""cd /usr/game/share/locale/turkey/map || exit 1
for d in */; do d=${d%/}; [ -f "$d/Setting.txt" ] || continue
i=$(tr -d '\r' < index | awk -v d="$d" '$2==d{print $1; exit}')
tr -d '\r' < "$d/Setting.txt" | awk -v d="$d" -v i="${i:--}" 'tolower($1)=="baseposition"{b=$2" "$3} tolower($1)=="mapsize"{m=$2" "$3} END{print d" "b" "m" "i}'; done
"""
    done = subprocess.run(["ssh", "-i", SSH_KEY, "-o", "BatchMode=yes", "-o", "StrictHostKeyChecking=yes",
                           SSH_HOST, "sh -s"], input=script.encode(), capture_output=True, timeout=60, check=True)
    maps = {}
    for line in done.stdout.decode("latin-1").splitlines():
        p = line.split()
        if len(p) == 6 and re.fullmatch(r"[A-Za-z0-9_]+", p[0]):
            maps[p[0]] = {"base": [int(p[1]), int(p[2])], "size": [int(p[3]), int(p[4])],
                          "index": int(p[5]) if p[5].isdigit() else None}
    return maps


# ---------------------------------------------------------------- turkce adlar

def pack_file(wanted, order, key, seckey):
    """Client'in once yukledigi pack'teki dosyayi dondurur."""
    for pack in order:
        for name, size, pos, kind in read_index(pack, key):
            if name == wanted:
                return read_entry((pack, size, pos, kind), seckey)
    raise ValueError("pack icinde yok: " + wanted)


def squash(text):
    return text.replace("_", "").upper()


def plain(text):
    """Turkce karakterleri sadelestirir (karsilastirma icin)."""
    return text.translate(str.maketrans("çğıİöşüÇĞÖŞÜ", "cgiIosuCGOSU")).lower()


# Klasor adi sabit adindan farkli olan haritalar. Panel tablosunda 352 numarasi baska
# bir haritanin adini tasidigi icin ork labirenti client sabitine baglanir.
NAME_ALIAS = {"metin2_map_orclabyrinth": "MAP_ORK"}


def client_names(order, key, seckey):
    """(MAP_ sabitleri, {harita klasoru: sabit adi})"""
    constants = {}
    text = pack_file("locale/tr/locale_game.txt", order, key, seckey).decode("cp1254", "replace")
    for line in text.splitlines():
        cols = line.split("\t")
        if len(cols) >= 2 and cols[0].startswith("MAP_"):
            value = cols[1].strip()
            if value and value not in ("Bilinmeyen Harita", "Harita yok"):
                constants[cols[0].strip()] = value  # sonraki tanim gecerli
    source = pack_file("localeinfo.py", order, key, seckey).decode("latin-1")
    block = re.search(r"MINIMAP_ZONE_NAME_DICT\s*=\s*\{(.*?)\}", source, re.S)
    minimap = {}
    for folder, constant in re.findall(r'"([^"]+)"\s*:\s*(MAP_\w+)', block.group(1) if block else ""):
        minimap[folder.split("/")[-1].lower()] = constant
    return constants, minimap


def panel_names():
    """map_index tablosu {numara: ad}; veritabani kapaliysa bos doner."""
    with open(os.path.join(HTDOCS, "Settings.php"), encoding="utf-8", errors="replace") as fh:
        settings = dict(re.findall(r"define\('(Sql\w+)',\s*'([^']*)'\)", fh.read()))
    env = dict(os.environ, MYSQL_PWD=settings.get("SqlPassword", ""))
    try:
        done = subprocess.run([MYSQL_EXE, "-h", settings["SqlHost"], "-u", settings["SqlUser"], "--default-character-set=utf8mb4",
                               "-N", "-B", "-e", "SELECT id, name FROM map_index", settings["SqlTable"]],
                              capture_output=True, timeout=30, check=True, env=env)
    except (OSError, KeyError, subprocess.SubprocessError) as e:
        print("UYARI: panel veritabani okunamadi, yalnizca client adlari kullanilacak:", e)
        return {}
    rows = (line.split("\t") for line in done.stdout.decode("utf-8", "replace").splitlines())
    return {int(r[0]): r[1].strip() for r in rows if len(r) == 2 and r[1].strip()}


def write_names(maps, order, key, seckey):
    constants, minimap = client_names(order, key, seckey)
    squashed = {squash(k): v for k, v in constants.items()}
    panel = panel_names()
    names, missing = {}, []
    for folder, info in sorted(maps.items()):
        short = re.sub(r"^(metin2_map_|metin2_|map_)", "", folder, flags=re.I)
        found = None
        for candidate in (folder, short):
            if squash("MAP_" + candidate) in squashed:
                found = (squashed[squash("MAP_" + candidate)], "client")
                break
        if not found and minimap.get(folder.lower()) in constants:
            found = (constants[minimap[folder.lower()]], "client")
        if not found and NAME_ALIAS.get(folder) in constants:
            found = (constants[NAME_ALIAS[folder]], "client")
        if not found and info["index"] in panel:
            found = (panel[info["index"]], "panel")
        if found:
            # Bazi sabitler yalnizca Turkce karaktersiz yazilmis ("Yilan"); dogrusu varsa o alinir
            same = [v for v in constants.values() if plain(v) == plain(found[0])]
            found = (max(same + [found[0]], key=lambda v: sum(ord(c) > 127 for c in v)), found[1])
            names[folder] = {"ad": found[0], "kaynak": found[1]}
        else:
            missing.append(folder)
    os.makedirs(OUT_DIR, exist_ok=True)
    with open(os.path.join(OUT_DIR, "adlar.json"), "w", encoding="utf-8") as fh:
        json.dump(names, fh, indent=1, sort_keys=True, ensure_ascii=False)
    sources = [n["kaynak"] for n in names.values()]
    print("adlar: %d client, %d panel, adsiz %d: %s" % (sources.count("client"), sources.count("panel"),
                                                        len(missing), ", ".join(missing) or "-"))


# ---------------------------------------------------------------- uretim

def main():
    ap = argparse.ArgumentParser(description="Harita gorsellerini client pack'lerinden uretir")
    ap.add_argument("harita", nargs="*", help="yalnizca bu haritalar")
    ap.add_argument("--adlar", action="store_true", help="yalnizca Turkce harita adlarini uret")
    args = ap.parse_args()

    key, seckey = load_keys()
    tiles = {}  # client haritasi -> pack -> {"XXXYYY": entry}
    order = pack_order()
    if args.adlar:
        write_names(server_maps(), order, key, seckey)
        return 0
    for pack in order:
        for name, size, pos, kind in read_index(pack, key):
            parts = name.split("/")
            if len(parts) >= 3 and parts[-1] == "minimap.dds" and re.fullmatch(r"\d{6}", parts[-2]):
                tiles.setdefault(parts[-3], {}).setdefault(pack, {})[parts[-2]] = (pack, size, pos, kind)

    maps = server_maps()
    write_names(maps, order, key, seckey)
    os.makedirs(OUT_DIR, exist_ok=True)
    manifest_path = os.path.join(OUT_DIR, "haritalar.json")
    manifest = {}
    if os.path.isfile(manifest_path):
        with open(manifest_path, encoding="utf-8") as fh:
            manifest = json.load(fh)

    missing, failed = [], []
    for name in args.harita or sorted(maps):
        if name not in maps:
            failed.append((name, "sunucuda yok"))
            continue
        w, h = maps[name]["size"]
        wanted = ["%03d%03d" % (x, y) for x in range(w) for y in range(h)]
        source = name.lower() if name.lower() in tiles else ALIAS.get(name)
        chosen = None
        # En cok karoyu veren pack; esitlikte client'in once yukledigi
        for pack in order:
            found = tiles.get(source, {}).get(pack)
            if found:
                have = sum(k in found for k in wanted)
                if have and (chosen is None or have > chosen[0]):
                    chosen = (have, found)
        if chosen is None or chosen[0] < len(wanted):
            missing.append(name)
            continue
        try:
            image = Image.new("RGB", (w * TILE, h * TILE))
            for k in wanted:
                with Image.open(io.BytesIO(read_entry(chosen[1][k], seckey))) as tile:
                    rgb = tile.convert("RGB")
                if rgb.size != (TILE, TILE):
                    rgb = rgb.resize((TILE, TILE))
                image.paste(rgb, (int(k[:3]) * TILE, int(k[3:]) * TILE))
            image.save(os.path.join(OUT_DIR, name + ".png"), optimize=True)
        except Exception as e:  # tek harita bozuksa digerleri devam etsin
            failed.append((name, str(e)))
            continue
        manifest[name] = {"dosya": name + ".png", "kaynak": source, "pack": chosen[1][wanted[0]][0],
                          "esdeger": source != name.lower(), "boyut": [w, h]}
        print("%-40s %dx%d  <- %s" % (name, w * TILE, h * TILE, source), flush=True)

    with open(manifest_path, "w", encoding="utf-8") as fh:
        json.dump(manifest, fh, indent=1, sort_keys=True)
    print("\nuretilen toplam: %d" % len(manifest))
    print("gorsel bulunamayan (%d): %s" % (len(missing), ", ".join(missing) or "-"))
    if failed:
        print("HATA:", failed)
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
