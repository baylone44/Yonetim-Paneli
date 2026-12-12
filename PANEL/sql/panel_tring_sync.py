#!/usr/bin/env python3
"""Anlik tring.lua sync (Siberdizayn 'yenile' benzeri).

Iki mod:
  1) DB: panel MySQL (panel_teleport_ring_*) okur → tring.lua yazar → ./qc
  2) URL: TRING_PANEL_URL?token=... ceker → tring.lua yazar → ./qc
     (dosya indirmeden; panelde aktif/pasif degisince ~INTERVAL sn)

Ornek (FreeBSD):
  # Windows XAMPP MySQL LAN IP:
  setenv TRING_DB_HOST 203.0.113.10
  setenv TRING_DB_USER root
  setenv TRING_DB_PASS ""
  setenv TRING_DB_NAME player
  python3 panel_tring_sync.py

  # veya panel URL:
  setenv TRING_PANEL_URL "http://203.0.113.10/IsinlanmaYuzugu/QuestRaw?token=TOKEN"
  python3 panel_tring_sync.py
"""
from __future__ import annotations
import os, re, subprocess, time, urllib.request
from pathlib import Path

try:
    import MySQLdb as mysql
except ImportError:
    try:
        import pymysql as mysql  # type: ignore
    except ImportError:
        mysql = None  # type: ignore

QROOT = Path(os.environ.get("TRING_QROOT", "/usr/main/srv1/share/locale/germany/quest"))
HOST = os.environ.get("TRING_DB_HOST", "127.0.0.1")
USER = os.environ.get("TRING_DB_USER", "root")
PASS = os.environ.get("TRING_DB_PASS", "")
NAME = os.environ.get("TRING_DB_NAME", "player")
PORT = int(os.environ.get("TRING_DB_PORT", "3306"))
INTERVAL = int(os.environ.get("TRING_INTERVAL", "4"))
STATE = Path(os.environ.get("TRING_STATE", "/tmp/panel_tring_sync.stamp"))
PANEL_URL = os.environ.get("TRING_PANEL_URL", "").strip()

def lua_str(s: str) -> str:
    tr = str.maketrans({"ş":"s","Ş":"S","ı":"i","İ":"I","ğ":"g","Ğ":"G","ü":"u","Ü":"U","ö":"o","Ö":"O","ç":"c","Ç":"C"})
    s = s.translate(tr).replace("\\","\\\\").replace('"','\\"')
    return re.sub(r"[^\x20-\x7E]", "?", s)

def connect():
    if mysql is None:
        raise RuntimeError("MySQLdb/pymysql yok")
    return mysql.connect(host=HOST, user=USER, passwd=PASS, db=NAME, port=PORT, charset="utf8mb4")

def stamp_db(conn) -> str:
    cur = conn.cursor()
    cur.execute("SELECT UNIX_TIMESTAMP(updated_at) FROM panel_teleport_ring_settings WHERE id=1")
    a = cur.fetchone()
    cur.execute("SELECT COUNT(*),COALESCE(SUM(sort_order),0),COALESCE(SUM(aktif),0) FROM panel_teleport_ring_cat")
    b = cur.fetchone()
    cur.execute("SELECT COUNT(*),COALESCE(SUM(aktif),0),COALESCE(SUM(sort_order),0) FROM panel_teleport_ring_link")
    c = cur.fetchone()
    cur.execute("SELECT COUNT(*),COALESCE(SUM(x1),0) FROM panel_teleport_ring_map")
    d = cur.fetchone()
    return f"{a}|{b}|{c}|{d}"

def build_db(conn) -> str:
    cur = conn.cursor()
    cur.execute("SELECT item_vnum FROM panel_teleport_ring_settings WHERE id=1")
    row = cur.fetchone(); vnum = int(row[0] if row else 70058)
    cur.execute("SELECT id,title FROM panel_teleport_ring_cat WHERE aktif=1 ORDER BY sort_order,id")
    cats = cur.fetchall()
    cur.execute("""
      SELECT l.cat_id, m.title, m.x1, m.y1, m.min_level
      FROM panel_teleport_ring_link l
      JOIN panel_teleport_ring_map m ON m.id=l.map_id
      WHERE l.aktif=1 ORDER BY l.cat_id, l.sort_order, l.id
    """)
    by = {}
    for r in cur.fetchall():
        by.setdefault(int(r[0]), []).append(r)

    labels, body, ci = [], [], 1
    for cid, title in cats:
        lst = by.get(int(cid), [])
        if not lst:
            continue
        labels.append(f'"{lua_str(title)}"')
        if len(lst) == 1:
            _, dtitle, x1, y1, min_lv = lst[0]
            chunk = [f"\t\t\tif s == {ci} then"]
            if int(min_lv) > 1:
                chunk.append(f'\t\t\t\tif pc.get_level() < {int(min_lv)} then syschat("Seviyen yetersiz.") return end')
            chunk.append(f"\t\t\t\tpc.warp({int(x1)},{int(y1)})")
            chunk.append("\t\t\tend")
            body.append("\n".join(chunk))
            ci += 1
            continue

        subL, warps = [], []
        for d in lst:
            _, dtitle, x1, y1, min_lv = d
            subL.append(f'"{lua_str(dtitle)}"')
            warps.extend([int(x1), int(y1)])
        vazgec = len(subL) + 1
        subL.append('"Vazgec "')
        chunk = [
            f"\t\t\tif s == {ci} then",
            f"\t\t\t\tlocal ss = select({','.join(subL)})",
            f"\t\t\t\tlocal warps = {{ {','.join(str(w) for w in warps)} }}",
            f"\t\t\t\tif ss == {vazgec} then",
            "\t\t\t\t\treturn",
            "\t\t\t\tend",
        ]
        si = 1
        for d in lst:
            _, dtitle, x1, y1, min_lv = d
            min_lv = int(min_lv)
            if min_lv >= 50 and si == 2 and "Orumcek" in lua_str(dtitle):
                chunk += [
                    f"\t\t\t\tif ss == {si} then",
                    f"\t\t\t\t\tif pc.get_level() < {min_lv} then",
                    f'\t\t\t\t\t\tsyschat("Seviyen {min_lv} olmadan bu haritaya giris yapamazsin.")',
                    "\t\t\t\t\t\treturn",
                    "\t\t\t\t\tend",
                    "\t\t\t\tend",
                ]
            si += 1
        chunk.append("\t\t\t\tpc.warp(warps[2*ss-1],warps[2*ss])")
        chunk.append("\t\t\tend")
        body.append("\n".join(chunk))
        ci += 1

    labels.append('"Vazgec "')
    sel = ",".join(labels)
    if len(labels) <= 1:
        return (
            "quest servis begin\n\tstate start begin\n"
            f"\t\twhen {vnum}.use begin\n"
            '\t\t\tsay_title("Isinlanma Yuzugu: ")\n'
            '\t\t\tsay_reward("Hic kategori tanimli degil.")\n'
            "\t\tend\n\tend\nend\n"
        )

    out = [
        "quest servis begin", "\tstate start begin",
        "\t\tfunction TeleportIsAvailable()",
        "\t\t\tlocal maps = { 5, 7, 25, 27, 28, 45, 47, 79, 81, 112, 113, 206, 211, 212, 213, 351, 352 }",
        "\t\t\tfor i = 1, table.getn(maps) do",
        "\t\t\t\tif pc.get_map_index() == maps[i] then", "\t\t\t\t\treturn true",
        "\t\t\t\tend", "\t\t\tend",
        "\t\t\tif pc.in_dungeon() == true then", "\t\t\t\treturn true", "\t\t\tend",
        "\t\t\treturn true", "\t\tend", "\t\t",
        f"\t\twhen {vnum}.use begin",
        "\t\t\tif not servis.TeleportIsAvailable() then",
        '\t\t\t\tsay_title("Isinlanma Yuzugu: ")', '\t\t\t\tsay("")',
        '\t\t\t\tsay_reward("Bu haritada bir noktaya isinlanamazsin.")',
        "\t\t\t\treturn", "\t\t\tend",
        "\t\t\tsay_size(350,350)",
        '\t\t\tsay_title("Isinlanma Yuzugu: ")', '\t\t\tsay("")',
        '\t\t\tsay_reward("Nereye isinlanmak istiyorsun ?")',
        f"\t\t\tlocal s = select({sel})",
    ]
    out.extend(body)
    out += ["\t\tend", "\tend", "end", ""]
    return "\n".join(out)

def fetch_url() -> tuple[str, str]:
    req = urllib.request.Request(PANEL_URL, headers={"User-Agent": "panel_tring_sync"})
    with urllib.request.urlopen(req, timeout=20) as r:
        text = r.read().decode("utf-8", errors="replace")
        stamp = r.headers.get("X-Tring-Updated") or str(hash(text))
        return stamp, text

def write_and_qc(text: str) -> None:
    for rel in ("pre_qc/tring.lua", "collection/item/tring.lua"):
        p = QROOT / rel
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(text, encoding="utf-8")
    qc = QROOT / "qc"
    if qc.exists() and os.access(qc, os.X_OK):
        subprocess.run([str(qc), "pre_qc/tring.lua"], cwd=str(QROOT), check=False)
    print("tring synced (quest servis)", flush=True)

def once() -> bool:
    if PANEL_URL:
        stamp, text = fetch_url()
        old = STATE.read_text().strip() if STATE.exists() else ""
        if stamp == old:
            return False
        if "quest servis" not in text and "when " not in text:
            raise RuntimeError("panel URL gecersiz cevap")
        write_and_qc(text)
        STATE.write_text(stamp)
        return True

    conn = connect()
    try:
        s = stamp_db(conn)
        old = STATE.read_text().strip() if STATE.exists() else ""
        if s == old:
            return False
        write_and_qc(build_db(conn))
        STATE.write_text(s)
        return True
    finally:
        conn.close()

def main():
    loop = os.environ.get("TRING_LOOP", "1") == "1"
    mode = "URL" if PANEL_URL else "DB"
    print(f"panel_tring_sync start mode={mode} interval={INTERVAL}", flush=True)
    while True:
        try:
            if once():
                print("ok", flush=True)
        except Exception as e:
            print("ERR", e, flush=True)
        if not loop:
            break
        time.sleep(INTERVAL)

if __name__ == "__main__":
    main()
