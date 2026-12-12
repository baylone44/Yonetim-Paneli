#!/bin/sh
#
# Yeni FreeBSD VDS icin tek komutlu Metin2 panel kontrol API kurulumu.
#
#   cd /root/baslangic_freebsd && sh setup_vds.sh
#
# Secenekler (hepsi istege bagli):
#   --token TOKEN    Guvenlik token'i (verilmezse rastgele uretilir; mevcut kurulum varsa korunur)
#   --ip IP          Sunucunun panelden gorunen IP'si (verilmezse otomatik bulunur)
#   --port PORT      Kontrol API portu (varsayilan 19501)
#   --game-dir DIR   Oyun dizini (varsayilan /usr/game)
#   --allow IP       pf ile 19501 portunu yalniz bu IP'ye ac (panelin IP'si; onerilir)
#   --new-token      Mevcut token'i yenisiyle degistir
#   --tunnel         8080 HTTP tuneli modu (= --port 8080): hosting yalniz 8080'e cikabiliyorsa
#   --pkg PATH       Cevrimdisi python3 .pkg dosyasi VEYA .pkg dosyalarinin bulundugu klasor
#                    (FreeBSD 13 depo kapanmasi: pkg deposuna erisilemezse; STAGE/pkg/ otomatik taranir)
#
# Betik: Python3'u kurar (yalnizca standart kutuphane kullanilir, ek paket gerekmez),
# kontrol API dosyalarini /usr/game/panel_control altina kopyalar, control.conf yazar,
# /usr/local/etc/rc.d/m2control servisini kaydedip baslatir ve calistigini dogrular.
# Tekrar calistirmak guvenlidir (guncelleme yapar, token'i korur).
set -eu

[ "$(id -u)" -eq 0 ] || { echo "HATA: root olarak calistirin"; exit 1; }
[ "$(uname -s)" = "FreeBSD" ] || { echo "HATA: bu betik yalnizca FreeBSD icindir"; exit 1; }

STAGE=$(cd "$(dirname "$0")" && pwd)
PORT=19501
GAME=/usr/game
TOKEN=""
IP=""
ALLOW=""
NEWTOKEN=0
OFFPKG=""

while [ $# -gt 0 ]; do
    case "$1" in
        --token)     TOKEN="$2"; shift 2 ;;
        --ip)        IP="$2"; shift 2 ;;
        --port)      PORT="$2"; shift 2 ;;
        --game-dir)  GAME="$2"; shift 2 ;;
        --allow)     ALLOW="$2"; shift 2 ;;
        --new-token) NEWTOKEN=1; shift ;;
        --tunnel)    PORT=8080; shift ;;
        --pkg)       OFFPKG="$2"; shift 2 ;;
        -h|--help)   sed -n '2,24p' "$0"; exit 0 ;;
        *) echo "Bilinmeyen secenek: $1"; exit 1 ;;
    esac
done

CTL=$GAME/panel_control
CONF=$CTL/control.conf
RC=/usr/local/etc/rc.d/m2control
LOG=/var/log/m2control.log

say() { echo "[kurulum] $*"; }
M2LOG=say
# ---- 19502 terminal servisi + ic guvenlik duvari (pf/ipfw) + acik port bulma kutuphanesi: hicbir kurulum adimini DURDURMAZ ----
# M2LOG: ciktiyi yazan fonksiyonun adi (say / log / echo). PHP sihirbazi bu blogu kur_vds.sh'tan okuyup SSH ile de kullanir.
m2_dinliyor() { sockstat -4l 2>/dev/null | grep -q ":$1 "; }

# Oyun istemcisinin baglandigi portlar (CONFIG: PORT)
m2_oyun_portlari() {
    [ -d "$1" ] || return 0
    find "$1" -maxdepth 3 -type f -name CONFIG ! -path "$1/share/*" 2>/dev/null | while read -r _f; do
        awk -F: '/^[ \t]*PORT[ \t]*:/ {gsub(/[ \t\r]/,"",$2); print $2}' "$_f" 2>/dev/null
    done | grep -E '^[0-9]+$' | sort -un | tr '\n' ' '
}

# panel_terminal.py'yi ($2 portunda, varsayilan 19502) dogrudan baslatir ve dinledigini dogrular
m2_term_garanti() {
    _TP="${2:-19502}"
    m2_dinliyor "$_TP" && return 0
    _CD="${1:-/usr/game}/panel_control"
    [ -f "$_CD/panel_terminal.py" ] || return 1
    _PY=$(command -v python3 2>/dev/null || true)
    [ -n "$_PY" ] || return 1
    _TK=$(awk -F= '/^TERM_TOKEN=/ {print $2}' "$_CD/control.conf" 2>/dev/null | head -n 1)
    [ -n "$_TK" ] || _TK=$(awk -F= '/^TOKEN=/ {print $2}' "$_CD/control.conf" 2>/dev/null | head -n 1)
    [ -n "$_TK" ] || return 1
    ( cd "$_CD" && nohup "$_PY" panel_terminal.py --token "$_TK" --port "$_TP" >> /var/log/panel_terminal.log 2>&1 < /dev/null & echo $! > /var/run/m2_panel_terminal.pid )
    _i=0
    while [ $_i -lt 12 ]; do
        m2_dinliyor "$_TP" && return 0
        _i=$((_i + 1)); sleep 1
    done
    return 1
}

# Terminal servisinin portunu control.conf'a yazar, servisi o portta yeniden baslatir ($1=oyun dizini, $2=port)
m2_term_port_ayarla() {
    _CF="${1:-/usr/game}/panel_control/control.conf"
    _NP="$2"
    [ -f "$_CF" ] || return 1
    if grep -q '^TERM_PORT=' "$_CF"; then sed -i '' "s/^TERM_PORT=.*/TERM_PORT=$_NP/" "$_CF"; else echo "TERM_PORT=$_NP" >> "$_CF"; fi
    if [ -f /var/run/m2_panel_terminal.pid ]; then kill "$(cat /var/run/m2_panel_terminal.pid)" 2>/dev/null || true; rm -f /var/run/m2_panel_terminal.pid; fi
    service m2control restart >/dev/null 2>&1 || service m2control start >/dev/null 2>&1 || true
    _i=0
    while [ $_i -lt 15 ]; do
        m2_dinliyor "$_NP" && return 0
        _i=$((_i + 1)); sleep 1
    done
    m2_term_garanti "${1:-/usr/game}" "$_NP"
}

# Bos porta gecici (en fazla 45 sn) dinleyici acar: hosting'ten dis erisim testi icin. Port doluysa 1 doner.
m2_probe_basla() {
    m2_dinliyor "$1" && return 1
    _PY=$(command -v python3 2>/dev/null || true)
    [ -n "$_PY" ] || return 2
    ( nohup "$_PY" -c "import socket,time
s=socket.socket(); s.setsockopt(socket.SOL_SOCKET,socket.SO_REUSEADDR,1); s.bind(('0.0.0.0',$1)); s.listen(16); s.settimeout(1)
t=time.time()+45
while time.time()<t:
    try:
        c,a=s.accept(); c.close()
    except Exception:
        pass" > /dev/null 2>&1 < /dev/null & echo $! > "/var/run/m2_probe_$1.pid" )
    _i=0
    while [ $_i -lt 6 ]; do
        m2_dinliyor "$1" && return 0
        _i=$((_i + 1)); sleep 1
    done
    return 3
}
m2_probe_durdur() {
    if [ -f "/var/run/m2_probe_$1.pid" ]; then kill "$(cat "/var/run/m2_probe_$1.pid")" 2>/dev/null || true; rm -f "/var/run/m2_probe_$1.pid"; fi
    return 0
}

# pf / ipfw aktifse verilen TCP portlari icin izin kurali ekler ve kurallari yeniden yukler (eski m2control-ports kurali degistirilir)
m2_fw_ac() {
    _PL=$(echo "$@" | tr ' ' '\n' | grep -E '^[0-9]+$' | sort -un | tr '\n' ' ')
    [ -n "$_PL" ] || return 0
    _PC=$(echo $_PL | sed 's/ /, /g')
    _DONE=0
    # --- pf
    if command -v pfctl >/dev/null 2>&1 && [ -f /etc/pf.conf ] && pfctl -s info 2>/dev/null | grep -q "Status: Enabled"; then
        _RULE="pass in quick proto tcp to any port { $_PC } # m2control-ports"
        if grep -qF "$_RULE" /etc/pf.conf; then
            $M2LOG "pf: portlar zaten izinli ($_PC)"; _DONE=1
        else
            cp -p /etc/pf.conf "/etc/pf.conf.bak_m2_$(date +%Y%m%d%H%M%S)" 2>/dev/null || true
            # kural, ilk 'block' kuralindan ONCE konur (pf'te quick ilk eslesen kazanir); block yoksa sona eklenir
            awk -v R="$_RULE" '/# m2control-ports/ {next} !d && /^[ \t]*block/ {print R; d=1} {print} END {if (!d) print R}' /etc/pf.conf > /etc/pf.conf.m2new
            if pfctl -nf /etc/pf.conf.m2new >/dev/null 2>&1; then
                cat /etc/pf.conf.m2new > /etc/pf.conf
                if pfctl -f /etc/pf.conf >/dev/null 2>&1; then $M2LOG "pf: izin kurali eklendi ve yuklendi ($_PC)"; _DONE=1; else $M2LOG "UYARI: pf yeniden yuklenemedi (pfctl -f /etc/pf.conf)"; fi
            else
                $M2LOG "UYARI: pf kurali dogrulanamadi, /etc/pf.conf degistirilmedi"
            fi
            rm -f /etc/pf.conf.m2new
        fi
    fi
    # --- ipfw (kural no 00110 yalniz bize aittir: once silinir, sonra guncel liste eklenir)
    if command -v ipfw >/dev/null 2>&1 && ipfw -q list >/dev/null 2>&1 && [ "$(sysctl -n net.inet.ip.fw.enable 2>/dev/null)" = "1" ]; then
        ipfw -q delete 00110 >/dev/null 2>&1 || true
        for _p in $_PL; do ipfw -q add 00110 allow tcp from any to me "$_p" in >/dev/null 2>&1 || true; done
        _FS=$(sysrc -n firewall_script 2>/dev/null || true)
        if [ -n "$_FS" ] && [ -f "$_FS" ] && [ -w "$_FS" ]; then
            sed -i '' '/# m2control-ports/d' "$_FS" 2>/dev/null || true
            for _p in $_PL; do echo "ipfw -q add 00110 allow tcp from any to me $_p in # m2control-ports" >> "$_FS"; done
        fi
        $M2LOG "ipfw: izin kurallari eklendi ($_PC)"; _DONE=1
    fi
    [ $_DONE -eq 1 ] || $M2LOG "Ic guvenlik duvari (pf/ipfw) aktif degil; ek kural gerekmedi"
    return 0
}
# ---- /guvenlik duvari ve port kutuphanesi ----

[ -s "$STAGE/freebsd_control_api.py" ] || { echo "HATA: $STAGE/freebsd_control_api.py bulunamadi"; exit 1; }
[ -s "$STAGE/m2control.rc" ] || { echo "HATA: $STAGE/m2control.rc bulunamadi"; exit 1; }

# 1) Python
# Cevrimdisi kurulum: .pkg dosyalari (python3 + bagimliliklari: libffi, readline, sqlite3, mpdecimal, gettext-runtime...)
offline_install() {
    LIST=""
    for src in "$OFFPKG" "$STAGE/pkg" "$STAGE"; do
        [ -n "$src" ] || continue
        if [ -f "$src" ]; then LIST="$LIST $src"
        elif [ -d "$src" ]; then for f in "$src"/*.pkg "$src"/*.txz; do [ -f "$f" ] && LIST="$LIST $f"; done
        fi
    done
    [ -n "$LIST" ] || return 1
    say "Cevrimdisi paketler kuruluyor:$LIST"
    # bagimlilik sirasi bilinmediginden 3 tur dene
    for round in 1 2 3; do
        for f in $LIST; do pkg add -f "$f" >/dev/null 2>&1 || true; done
    done
    command -v python3 >/dev/null 2>&1
}
# pkg deposu varsayilan adresten alinamiyorsa depo onbellegini temizleyip latest/quarterly + alternatif aynalari dener;
# olmazsa her denemenin hatasini ve tani bilgisini basar
pkg_python() {
    pkg install -y python3 && return 0
    ABI=$(pkg config ABI 2>/dev/null || echo "")
    ERRS=""
    mkdir -p /usr/local/etc/pkg/repos /var/db/pkg/repos
    for M in pkg.freebsd.org pkg0.nyi.freebsd.org pkgmir.geo.freebsd.org pkg0.ams.freebsd.org pkg0.fra.freebsd.org; do
      for BR in latest quarterly; do
        say "pkg deposu deneniyor: $M ($BR)"
        printf 'FreeBSD: {\n  url: "http://%s/${ABI}/%s",\n  mirror_type: "none",\n  enabled: yes\n}\n' "$M" "$BR" > /usr/local/etc/pkg/repos/FreeBSD.conf
        rm -rf /var/db/pkg/repos/FreeBSD; pkg clean -ay >/dev/null 2>&1
        E=$(pkg update -f 2>&1 | grep -iE "fail|error|unable" | head -1 | cut -c1-110)
        if [ -z "$E" ] && pkg install -y python3; then return 0; fi
        ERRS="$ERRS | $M/$BR: ${E:-kurulum hatasi}"
      done
    done
    rm -f /usr/local/etc/pkg/repos/FreeBSD.conf
    echo "TANI: $(uname -srm) ABI=$ABI disk: $(df -h / /var /tmp 2>/dev/null | awk 'NR>1{printf "%s=%s ", $6, $5}') limit-f=$(ulimit -f)"
    echo "TANI-HATALAR:$ERRS"
    DL=$(fetch -o /tmp/m2_test.bin "http://pkg.FreeBSD.org/$ABI/latest/Latest/pkg.pkg" 2>&1 | tail -1 | cut -c1-120)
    echo "TANI-FETCH: ${DL:-tamam} boyut=$(ls -l /tmp/m2_test.bin 2>/dev/null | awk '{print $5}')"; rm -f /tmp/m2_test.bin
    return 1
}
PY=$(command -v python3 2>/dev/null || true)
if [ -z "$PY" ]; then
    if offline_install; then
        say "Python3 cevrimdisi paketten kuruldu"
    else
        say "Python3 kuruluyor (pkg deposu)..."
        env ASSUME_ALWAYS_YES=yes pkg bootstrap -f >/dev/null 2>&1 || true
        pkg_python || { echo "HATA: python3 kurulamadi. FreeBSD 13 ve eski surumlerin pkg depolari kapatildi (404): VDS'i FreeBSD 14.x ile kurun veya python3 ve bagimlilik .pkg dosyalarini $STAGE/pkg/ icine koyup tekrar calistirin (veya --pkg KLASOR)"; exit 1; }
    fi
    PY=$(command -v python3)
fi
# Gercek (symlink olmayan) yolu: rc betigi icin
PY=$(readlink -f "$PY" 2>/dev/null || echo "$PY")
say "Python: $PY ($($PY -V 2>&1))"
$PY -c "import json,socket,subprocess,threading,http.server,mmap,gzip" \
    || { echo "HATA: Python standart kutuphanesi eksik (python3 paketini yeniden kurun)"; exit 1; }

# 2) Sunucu IP'si
if [ -z "$IP" ]; then
    IF=$(route -n get default 2>/dev/null | awk '/interface:/ {print $2}')
    [ -n "$IF" ] && IP=$(ifconfig "$IF" 2>/dev/null | awk '/inet / && $2 !~ /^127\./ {print $2; exit}')
fi
[ -n "$IP" ] || { echo "HATA: IP bulunamadi, --ip ile verin"; exit 1; }
ifconfig | grep -q "inet $IP " || echo "UYARI: $IP bu makinede tanimli gorunmuyor (NAT arkasinda olabilir)"

# 3) Token (mevcutsa koru)
if [ -z "$TOKEN" ] && [ "$NEWTOKEN" -eq 0 ] && [ -f "$CONF" ]; then
    TOKEN=$(awk -F= '/^TOKEN=/ {print $2}' "$CONF")
fi
if [ -z "$TOKEN" ]; then
    TOKEN=$(head -c 256 /dev/urandom | od -An -tx1 | tr -d ' \n' | cut -c1-40)
    say "Yeni guvenlik token'i uretildi"
fi
case "$TOKEN" in CHANGE_ME|"") echo "HATA: gecersiz token"; exit 1 ;; esac

# 4) Dosyalar
[ -d "$GAME" ] || { say "UYARI: $GAME yok; olusturuluyor (oyun dosyalarini sonra yukleyin)"; mkdir -p "$GAME"; }
mkdir -p "$CTL"
[ -f "$CTL/freebsd_control_api.py" ] && cp -p "$CTL/freebsd_control_api.py" "$CTL/freebsd_control_api.py.bak_$(date +%Y%m%d%H%M%S)"
install -m 750 -o root -g wheel "$STAGE/freebsd_control_api.py" "$CTL/freebsd_control_api.py"
for f in "$STAGE"/panel_*.py "$STAGE"/files_kesif.py; do
    [ -f "$f" ] && install -m 640 -o root -g wheel "$f" "$CTL/$(basename "$f")"
done
$PY -m py_compile "$CTL"/*.py || { echo "HATA: Python dosyalari derlenemedi"; exit 1; }
rm -rf "$CTL/__pycache__"
say "Kontrol API dosyalari: $CTL"

TP=19502
if [ -f "$CONF" ]; then _T=$(awk -F= '/^TERM_PORT=/ {print $2}' "$CONF" | head -n 1); case "$_T" in ""|*[!0-9]*) ;; *) TP=$_T ;; esac; fi
umask 077
cat > "$CONF" <<EOF
# setup_vds.sh tarafindan yazildi. Degistirirseniz: service m2control restart
TOKEN=$TOKEN
PORT=$PORT
HOST_IP=$IP
BIND=0.0.0.0
GAME_DIR=$GAME
# FreeBSD Terminal (panel_terminal.py, port 19502): kontrol API ile birlikte otomatik acilir
TERMINAL=1
TERM_PORT=$TP
EOF
chmod 600 "$CONF"
umask 022

# 5) rc.d servisi (/usr/local/etc/rc.d/m2control)
install -m 555 -o root -g wheel "$STAGE/m2control.rc" "$RC"
sed -i '' -e "s#^: \${m2control_python:=.*#: \${m2control_python:=\"$PY\"}#" \
          -e "s#^: \${m2control_script:=.*#: \${m2control_script:=\"$CTL/freebsd_control_api.py\"}#" "$RC"
sysrc m2control_enable=YES >/dev/null
say "Servis kaydedildi: $RC (m2control_enable=YES)"

# 6) (opsiyonel) pf: API portunu yalniz panele ac
if [ -n "$ALLOW" ]; then
    if [ -f /etc/pf.conf ]; then
        grep -q "m2control-api" /etc/pf.conf || cat >> /etc/pf.conf <<EOF

# m2control-api: kontrol API yalniz panel IP'sine acik
pass in quick proto tcp from $ALLOW to any port { $PORT, 19502 } # m2control-api
EOF
        say "pf kurali eklendi (yalniz $ALLOW). pf'i etkinlestirmek icin: sysrc pf_enable=YES; service pf restart"
        say "UYARI: pf'te baska kurallariniz varsa 'block' kurallarindan ONCE geldigini kontrol edin"
    else
        say "UYARI: /etc/pf.conf yok; guvenlik duvarini elle ayarlayin ($ALLOW -> $PORT)"
    fi
else
    say "Oneri: API'yi yalniz panel IP'sine acmak icin --allow PANEL_IP ile tekrar calistirin"
    # --allow yoksa: pf aktifse terminal portu (19502) icin izin ekle (pf kapaliysa zaten engel yoktur)
    if [ -f /etc/pf.conf ] && pfctl -s info 2>/dev/null | grep -q "Status: Enabled"; then
        if ! grep -q "m2control-term" /etc/pf.conf; then
            printf '
# m2control-term: panel FreeBSD Terminal servisi
pass in quick proto tcp to any port 19502 # m2control-term
' >> /etc/pf.conf
            pfctl -f /etc/pf.conf >/dev/null 2>&1 && say "pf: 19502 (terminal) izni eklendi" || say "UYARI: pf yeniden yuklenemedi; 19502'yi elle acin"
        fi
    fi
fi

# 6b) Ic guvenlik duvari (pf/ipfw aktifse): terminal, 8080, 3306 ve oyun portlari icin izin kurali (hata kurulumu durdurmaz)
m2_fw_ac "$TP" 8080 3306 "$PORT" $(m2_oyun_portlari "$GAME") || true

# 7) Baslat ve dogrula
service m2control restart >/dev/null 2>&1 || service m2control start
OK=0; i=0
while [ $i -lt 20 ]; do
    if fetch -qo - -T 5 "http://127.0.0.1:$PORT/status?token=$TOKEN" 2>/dev/null | grep -q '"ok"'; then OK=1; break; fi
    i=$((i + 1)); sleep 1
done
if [ $OK -ne 1 ]; then
    echo "HATA: Kontrol API yanit vermedi. Son log satirlari:"
    tail -n 25 "$LOG" 2>/dev/null | sed 's/token=[^& ]*/token=***/'
    exit 1
fi
say "Kontrol API calisiyor ve token dogrulandi"
# FreeBSD Terminal servisi (19502): kontrol API ile birlikte acilir; dogrula
TOK_OK=0; i=0
while [ $i -lt 10 ]; do
    if fetch -qo - -T 5 "http://127.0.0.1:$TP/health?token=$TOKEN" 2>/dev/null | grep -q '"ok"'; then TOK_OK=1; break; fi
    i=$((i + 1)); sleep 1
done
if [ $TOK_OK -ne 1 ]; then
    # terminal portu dinlemiyorsa panel_terminal.py'yi dogrudan baslat ve dinledigini dogrula
    if m2_term_garanti "$GAME" "$TP"; then TOK_OK=1; say "panel_terminal.py dogrudan baslatildi, $TP dinleniyor"; fi
fi
if [ $TOK_OK -eq 1 ]; then say "FreeBSD Terminal servisi ($TP) calisiyor"; else say "UYARI: Terminal servisi ($TP) baslatilamadi (kurulum devam eder); log: /var/log/panel_terminal.log, $LOG"; fi
echo "PANEL_RESULT_TERMINAL_PORT=$TP"

# Otonom files kesfi + bekci (watchdog, her dakika) + gece 04:00 yedegi (son 5 yedek saklanir). Hicbiri kurulumu durdurmaz.
if [ -f "$CTL/files_kesif.py" ]; then
    "$PY" "$CTL/files_kesif.py" kesif > /dev/null 2>&1 && say "Files kesfi tamam ($CTL/kesif.json)" || say "UYARI: files kesfi calismadi"
    if [ "${M2_WATCHDOG:-1}" = 1 ]; then "$PY" "$CTL/files_kesif.py" watchdog ac > /dev/null 2>&1 && say "Bekci (watchdog) acildi: dakikada bir kontrol"; fi
    "$PY" "$CTL/files_kesif.py" gece-yedek ac > /dev/null 2>&1 && say "Gece yedegi acildi: her gece 04:00, son 5 yedek /root/mekan2_otoyedek"
fi

cat <<EOF

=====================================================================
 KURULUM TAMAM
---------------------------------------------------------------------
 Panel kurulum sihirbazina / Ayarlar'a su degerleri girin:
   FreeBSD IP adresi   : $IP
   Kontrol API portu   : $PORT
   Kontrol API token   : $TOKEN
 (token ayrica $CONF dosyasinda; yalniz root okuyabilir)

 Servis: service m2control status|restart|stop   Log: $LOG
 Oyun MySQL'ine panelden erisim icin MySQL kullanicisina panel IP'si
 izni vermeyi unutmayin (GRANT ... TO 'kullanici'@'PANEL_IP').
=====================================================================
EOF
# Panel sihirbazi (SSH ile tek tik kurulum) bu satirlari okur:
echo "PANEL_RESULT_IP=$IP"
echo "PANEL_RESULT_PORT=$PORT"
echo "PANEL_RESULT_TOKEN=$TOKEN"
