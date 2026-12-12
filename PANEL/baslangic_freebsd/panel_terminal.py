# -*- coding: utf-8 -*-
"""
Panel -> FreeBSD web terminal servisi (port 19502).

Kontrol API (freebsd_control_api.py / m2control servisi) basladiginda bu modul otomatik olarak
19502 portunda ayri bir HTTP servisi acar; ayri bir kurulum/baslatma gerekmez.
Panel (FreebsdTerminal.php) tarayicidan gelen istekleri bu servise proxy eder.

Uc noktalar (token: X-Term-Token header veya ?token=):
  GET  /health                 -> {"ok":true, ...}
  POST /api/open   {rows,cols} -> {"ok":true,"id":"..."}     (yeni /bin/sh oturumu, PTY)
  POST /api/in?id=  {b64}      -> klavye girdisi
  GET  /api/out?id=            -> {"ok":true,"b64":"...","alive":true}  (birikmis cikti)
  POST /api/resize?id= {rows,cols}
  POST /api/close?id=

Acma/kapama: control.conf icinde TERMINAL=1 (varsayilan) / TERMINAL=0, TERM_PORT, TERM_TOKEN (bos = TOKEN).
Tek basina da calisir:  python3 panel_terminal.py [--token T] [--port 19502]
"""
from __future__ import print_function

import base64
import fcntl
import hmac
import json
import os
import pty
import select
import signal
import struct
import subprocess
import sys
import termios
import threading
import time
import uuid
from http.server import BaseHTTPRequestHandler, HTTPServer
from socketserver import ThreadingMixIn
from urllib.parse import urlparse, parse_qs

DEFAULT_PORT = 19502
MAX_SESSIONS = 6
IDLE_SECONDS = 600           # 10 dk hic yoklanmayan oturum kapatilir (sayfa acikken tarayici 80 ms'de bir yoklar)
ABANDON_SECONDS = 15         # 15 sn yoklanmayan oturum terk edilmis sayilir (sayfa yenilendi/kapandi)
MAX_BUF = 1024 * 1024        # okunmamis cikti ust siniri
MAX_BODY = 256 * 1024
SHELL = "/bin/sh"

_SESS = {}
_LOCK = threading.Lock()
_STATE = {"token": "", "enabled": True, "started": False, "port": DEFAULT_PORT}


class Session(object):
    def __init__(self, pid, fd):
        self.pid = pid
        self.fd = fd
        self.buf = bytearray()
        self.lock = threading.Lock()
        self.alive = True
        self.last = time.time()


def _set_winsize(fd, rows, cols):
    fcntl.ioctl(fd, termios.TIOCSWINSZ, struct.pack("HHHH", rows, cols, 0, 0))


def _reader(sess):
    while sess.alive:
        try:
            r, _, _ = select.select([sess.fd], [], [], 1.0)
            if not r:
                continue
            data = os.read(sess.fd, 8192)
        except (OSError, ValueError):
            break
        if not data:
            break
        with sess.lock:
            sess.buf.extend(data)
            if len(sess.buf) > MAX_BUF:
                del sess.buf[:len(sess.buf) - MAX_BUF]
    sess.alive = False
    try:
        os.waitpid(sess.pid, os.WNOHANG)
    except OSError:
        pass


def _kill(sess):
    sess.alive = False
    try:
        os.kill(sess.pid, signal.SIGHUP)
    except OSError:
        pass
    try:
        os.close(sess.fd)
    except OSError:
        pass
    try:
        os.waitpid(sess.pid, os.WNOHANG)
    except OSError:
        pass


def _janitor():
    while True:
        time.sleep(30)
        now = time.time()
        with _LOCK:
            dead = [k for k, s in _SESS.items() if (not s.alive and now - s.last > 60) or now - s.last > IDLE_SECONDS]
            for k in dead:
                _kill(_SESS.pop(k))


def open_session(rows, cols):
    with _LOCK:
        now = time.time()
        # terk edilmis (yoklanmayan) ve olu oturumlari temizle: sayfa yenilemeleri sinirı doldurmasin
        for k in [k for k, v in _SESS.items() if not v.alive or now - v.last > ABANDON_SECONDS]:
            _kill(_SESS.pop(k))
        # hala doluysa en uzun suredir kullanilmayani kapat
        while len(_SESS) >= MAX_SESSIONS:
            k = min(_SESS, key=lambda x: _SESS[x].last)
            _kill(_SESS.pop(k))
        rows = max(10, min(int(rows or 40), 200))
        cols = max(40, min(int(cols or 120), 400))
        pid, fd = pty.fork()
        if pid == 0:  # cocuk
            try:
                os.environ.update({
                    "TERM": "xterm-256color", "HOME": "/root", "USER": "root", "SHELL": SHELL,
                    "LANG": "en_US.UTF-8",
                    "PS1": r"\u@\h:\w \$ ",      # istem: root@enix:/usr/game # (cd sonrasi klasor guncellenir)
                    "PATH": "/sbin:/bin:/usr/sbin:/usr/bin:/usr/local/sbin:/usr/local/bin:/root/bin",
                })
                try:
                    os.chdir("/usr/game" if os.path.isdir("/usr/game") else "/root")
                except OSError:
                    pass
                os.execv(SHELL, [SHELL, "-E"])   # -E: ok tuslari ile komut gecmisi (emacs duzenleme)
            finally:
                os._exit(127)
        try:
            _set_winsize(fd, rows, cols)
        except OSError:
            pass
        sess = Session(pid, fd)
        sid = uuid.uuid4().hex
        _SESS[sid] = sess
    t = threading.Thread(target=_reader, args=(sess,))
    t.daemon = True
    t.start()
    return {"ok": True, "id": sid}


def _get(sid):
    with _LOCK:
        s = _SESS.get(sid)
    if s:
        s.last = time.time()
    return s


def _sysctl(*names):
    try:
        out = subprocess.check_output(["/sbin/sysctl", "-n"] + list(names), stderr=subprocess.STDOUT, timeout=3)
        return out.decode("utf-8", "replace").split()
    except Exception:
        return []


def stats():
    """CPU (yuk ortalamasi / cekirdek) ve RAM ozeti — Terminal sayfasi ust seridi icin."""
    d = {"ok": True}
    try:
        l1, l5, l15 = os.getloadavg()
        d["load"] = [round(l1, 2), round(l5, 2), round(l15, 2)]
    except Exception:
        l1 = 0.0
    nc = _sysctl("hw.ncpu")
    ncpu = int(nc[0]) if nc and nc[0].isdigit() else 1
    d["ncpu"] = ncpu
    d["cpu_pct"] = int(max(0, min(100, round(l1 / ncpu * 100))))
    v = _sysctl("hw.physmem", "hw.pagesize", "vm.stats.vm.v_free_count", "vm.stats.vm.v_inactive_count")
    if len(v) >= 4 and all(x.isdigit() for x in v):
        phys, ps, free, inact = [int(x) for x in v]
        avail = (free + inact) * ps
        d["mem_total_mb"] = int(phys / 1048576)
        d["mem_used_mb"] = int(max(0, phys - avail) / 1048576)
        d["mem_pct"] = int(max(0, min(100, round((phys - avail) * 100.0 / phys))))
    b = _sysctl("kern.boottime")
    for i, x in enumerate(b):
        if x.startswith("sec") and i + 2 < len(b):
            try:
                d["uptime_s"] = int(time.time()) - int(b[i + 2].strip(","))
            except ValueError:
                pass
            break
    return d


def handle(method, path, qs, body):
    """(http_kodu, dict) dondurur. Yetkilendirme cagiran tarafta yapilir."""
    if path == "/health":
        with _LOCK:
            n = len([s for s in _SESS.values() if s.alive])
        return 200, {"ok": True, "service": "panel_terminal", "sessions": n, "time": int(time.time())}
    if path == "/stats":
        return 200, stats()
    if not _STATE["enabled"]:
        return 403, {"ok": False, "error": "terminal kapali (control.conf: TERMINAL=1 yapin)"}
    sid = (qs.get("id") or [""])[0]
    if path == "/api/open":
        return 200, open_session(body.get("rows"), body.get("cols"))
    sess = _get(sid)
    if sess is None:
        return 404, {"ok": False, "error": "oturum yok", "alive": False}
    if path == "/api/in":
        try:
            data = base64.b64decode(body.get("b64") or "")
        except Exception:
            return 400, {"ok": False, "error": "b64 gecersiz"}
        if not sess.alive:
            return 200, {"ok": False, "error": "oturum kapali", "alive": False}
        try:
            os.write(sess.fd, data)
        except OSError:
            sess.alive = False
            return 200, {"ok": False, "error": "yazilamadi", "alive": False}
        return 200, {"ok": True}
    if path == "/api/out":
        with sess.lock:
            chunk = bytes(sess.buf)
            del sess.buf[:]
        return 200, {"ok": True, "b64": base64.b64encode(chunk).decode("ascii") if chunk else "", "alive": sess.alive or bool(chunk)}
    if path == "/api/resize":
        try:
            _set_winsize(sess.fd, max(10, int(body.get("rows") or 40)), max(40, int(body.get("cols") or 120)))
        except Exception:
            pass
        return 200, {"ok": True}
    if path == "/api/close":
        with _LOCK:
            _SESS.pop(sid, None)
        _kill(sess)
        return 200, {"ok": True}
    return 404, {"ok": False, "error": "bilinmeyen uc nokta"}


class _Handler(BaseHTTPRequestHandler):
    server_version = "panel_terminal"

    def log_message(self, fmt, *args):
        pass

    def _send(self, code, obj):
        raw = json.dumps(obj).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(raw)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        self.wfile.write(raw)

    def _go(self):
        u = urlparse(self.path)
        qs = parse_qs(u.query)
        tok = (self.headers.get("X-Term-Token") or "").strip() or ((qs.get("token") or [""])[0]).strip()
        exp = (_STATE["token"] or "").strip()
        if not exp or exp == "CHANGE_ME" or not hmac.compare_digest(tok.encode("utf-8"), exp.encode("utf-8")):
            return self._send(401, {"ok": False, "error": "unauthorized"})
        body = {}
        if self.command == "POST":
            n = int(self.headers.get("Content-Length") or 0)
            if n > MAX_BODY:
                return self._send(413, {"ok": False, "error": "istek cok buyuk"})
            if n > 0:
                try:
                    body = json.loads(self.rfile.read(n).decode("utf-8"))
                except ValueError:
                    return self._send(400, {"ok": False, "error": "JSON gecersiz"})
                if not isinstance(body, dict):
                    body = {}
        try:
            code, obj = handle(self.command, u.path, qs, body)
        except Exception as e:
            code, obj = 500, {"ok": False, "error": "exception: %s" % e}
        self._send(code, obj)

    do_GET = _go
    do_POST = _go


class _Server(ThreadingMixIn, HTTPServer):
    daemon_threads = True
    allow_reuse_address = True


def start(token, port=DEFAULT_PORT, enabled=True, bind="0.0.0.0"):
    """Arka plan thread'inde 19502 servisini baslatir (kontrol API main() cagirir)."""
    if _STATE["started"]:
        return True
    _STATE.update({"token": token or "", "enabled": bool(enabled), "port": int(port)})
    try:
        httpd = _Server((bind, int(port)), _Handler)
    except OSError as e:
        sys.stderr.write("panel_terminal: %s:%s acilamadi: %s\n" % (bind, port, e))
        return False
    t = threading.Thread(target=httpd.serve_forever)
    t.daemon = True
    t.start()
    j = threading.Thread(target=_janitor)
    j.daemon = True
    j.start()
    _STATE["started"] = True
    sys.stderr.write("panel_terminal: %s:%s dinleniyor (enabled=%s)\n" % (bind, port, bool(enabled)))
    return True


if __name__ == "__main__":
    tok, prt = "", DEFAULT_PORT
    a = sys.argv[1:]
    while a:
        if a[0] == "--token" and len(a) > 1:
            tok = a[1]; a = a[2:]
        elif a[0] == "--port" and len(a) > 1:
            prt = int(a[1]); a = a[2:]
        else:
            a = a[1:]
    if not tok:
        print("--token gerekli"); sys.exit(1)
    start(tok, prt, True)
    while True:
        time.sleep(3600)
