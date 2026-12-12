# -*- coding: utf-8 -*-
"""Bot Oyuncu sohbet satirlari (bot_player_chat.txt) okuma / duzenleme.

freebsd_control_api.py tarafindan yuklenir. Dosya Windows Turkce (cp1254) tutulur; '#' ile
baslayan ve bos satirlar korunur. Her yazmadan once yedek alinir.
"""
import hashlib
import os
import threading
import time

CHAT_FILE = "/usr/game/share/locale/turkey/bot_player/bot_player_chat.txt"
BACKUP_DIR = "/root/panel_backups/botchat"
BACKUP_KEEP = 50
MAX_TEXT = 200
MAX_LINES = 5000
ENCODING = "cp1254"  # latin5 + akilli tirnaklar; istemci de bu kod sayfasini kullanir
LOCK = threading.Lock()


class ChatError(Exception):
    def __init__(self, message, code=400):
        Exception.__init__(self, message)
        self.code = code


def _read():
    try:
        with open(CHAT_FILE, "rb") as f:
            return f.read()
    except IOError:
        return b""


def _split(data):
    lines = data.split(b"\n")
    if lines and lines[-1] == b"":
        lines.pop()
    return [l.rstrip(b"\r") for l in lines]


def _is_message(line):
    s = line.strip()
    return bool(s) and not s.startswith(b"#")


def _view(data):
    messages = []
    for no, line in enumerate(_split(data)):
        if _is_message(line):
            messages.append({"line": no, "text": line.strip().decode(ENCODING, "replace")})
    return {"ok": True, "rev": hashlib.md5(data).hexdigest(), "messages": messages}


def action_get():
    return _view(_read())


def _encode(text):
    if not isinstance(text, str):
        raise ChatError("metin gecersiz")
    text = text.strip()
    if not text:
        raise ChatError("Mesaj bos olamaz")
    if any(ord(c) < 32 or ord(c) == 127 for c in text):
        raise ChatError("Mesaj satir sonu veya kontrol karakteri iceremez")
    if text.startswith("#"):
        raise ChatError("Mesaj # ile baslayamaz")
    try:
        raw = text.encode(ENCODING)
    except UnicodeError:
        raise ChatError("Oyunda gosterilemeyen karakter var (emoji vb.)")
    if len(raw) > MAX_TEXT:
        raise ChatError("Mesaj en fazla %d karakter olabilir" % MAX_TEXT)
    return raw


def _backup(data):
    os.makedirs(BACKUP_DIR, mode=0o700, exist_ok=True)
    stamp = "%s_%03d" % (time.strftime("%Y%m%d_%H%M%S"), int(time.time() * 1000) % 1000)
    with open(os.path.join(BACKUP_DIR, "bot_player_chat_%s.txt" % stamp), "wb") as f:
        f.write(data)
    old = sorted(n for n in os.listdir(BACKUP_DIR) if n.startswith("bot_player_chat_"))
    for name in old[:-BACKUP_KEEP]:
        os.remove(os.path.join(BACKUP_DIR, name))


def action_save(payload):
    """{rev, op: add|edit|delete, line?, text?}"""
    if not isinstance(payload, dict):
        raise ChatError("istek gecersiz")
    op = payload.get("op")
    if op not in ("add", "edit", "delete"):
        raise ChatError("islem gecersiz")

    with LOCK:
        data = _read()
        if payload.get("rev") != hashlib.md5(data).hexdigest():
            raise ChatError("Dosya bu sirada degismis. Listeyi yenileyip tekrar deneyin.", 409)

        lines = _split(data)
        if op == "add":
            if len(lines) >= MAX_LINES:
                raise ChatError("Satir siniri doldu")
            lines.append(_encode(payload.get("text")))
        else:
            no = payload.get("line")
            if not isinstance(no, int) or not 0 <= no < len(lines) or not _is_message(lines[no]):
                raise ChatError("Satir bulunamadi")
            if op == "edit":
                lines[no] = _encode(payload.get("text"))
            else:
                del lines[no]

        eol = b"\r\n" if b"\r\n" in data else b"\n"
        out = eol.join(lines) + eol if lines else b""

        _backup(data)
        directory = os.path.dirname(CHAT_FILE)
        os.makedirs(directory, exist_ok=True)
        tmp = CHAT_FILE + ".panel_tmp"
        with open(tmp, "wb") as f:
            f.write(out)
            f.flush()
            os.fsync(f.fileno())
        os.chmod(tmp, 0o644)
        os.replace(tmp, CHAT_FILE)
        return _view(out)
