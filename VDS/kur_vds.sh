#!/bin/sh
#
# Tek paketli VDS kurulum betigi (SAF /bin/sh - bash GEREKTIRMEZ)
#
#   sh kur_vds.sh --paket /root/mekan2_kurulum/vds_hepsi.tar.gz --ip VDS_IP [--durum /root/mekan2_kurulum]
#   sh kur_vds.sh --game game.tar.gz [--mysql mysql.tar.gz|dump.sql|dump.sql.gz] [--source source.tar.gz|.zip] [--derle]
#                 --ip VDS_IP [--durum DIZIN]       (Evrensel arsiv modu: baska bir filesin arsivleri; Kontrol API dosyalari DIZIN/control altinda)
#
# Panel sihirbazi bu betigi VDS'e yukler ve `nohup` ile arka planda calistirir; ilerleme
#   <durum>/durum.txt   ("YUZDE|mesaj")      canli ilerleme
#   <durum>/kurulum.log (saatli kayit)       "Kurulum Gunlugunu Indir" butonu
#   <durum>/bitti.txt   ("OK|..." / "HATA|..."), <durum>/sonuc.txt (token, MySQL kullanicisi)
# dosyalarina yazilir. Betik tekrar calistirilabilir; mevcut /usr/game ve veritabani silinmez, yedege alinir.
#
# Yaptiklari: pkg bootstrap -> python3 + mariadb1011-server (yoksa) -> 32 bit destek/kutuphaneler ->
# yedek -> /usr/game -> temiz SQL dokumu + GRANT -> CONFIG IP degisimi -> Kontrol API + 8080 tuneli -> oyunu baslat.

PAKET=""
IP=""
D=/root/mekan2_kurulum
ALLOW=""
PANELIP=""
GAMEA=""
MYSQLA=""
SOURCEA=""
DERLE=0
while [ $# -gt 0 ]; do
    case "$1" in
        --paket)  PAKET="$2"; shift 2 ;;
        --ip)     IP="$2"; shift 2 ;;
        --durum)  D="$2"; shift 2 ;;
        --allow)  ALLOW="$2"; shift 2 ;;
        --panel-ip) PANELIP="$2"; shift 2 ;;
        --game)   GAMEA="$2"; shift 2 ;;
        --mysql)  MYSQLA="$2"; shift 2 ;;
        --source) SOURCEA="$2"; shift 2 ;;
        --derle)  DERLE=1; shift ;;
        -h|--help) sed -n '2,16p' "$0"; exit 0 ;;
        *) echo "Bilinmeyen secenek: $1"; exit 1 ;;
    esac
done

GAME=/usr/game
ARSIV=0
[ -n "$GAMEA" ] && ARSIV=1
LOGF="$D/kurulum.log"
mkdir -p "$D" || { echo "HATA: $D olusturulamadi"; exit 1; }
chmod 700 "$D"
rm -f "$D/bitti.txt" "$D/sonuc.txt"
: > "$D/durum.txt"
: > "$D/canli_log.txt"; rm -f "$D/indirme.txt"

now() { date '+%H:%M:%S'; }
# log(): kurulum.log'a yazar; ayni satir canli_log.txt'ye (sihirbazdaki mini konsol) da yazilir ve durum.txt "canli" tutulur
log() {
    echo "[$(now)] $*" >> "$LOGF"
    echo "[$(now)] $*" >> "$D/canli_log.txt" 2>/dev/null
    touch "$D/durum.txt" 2>/dev/null
    _cl=$(wc -l < "$D/canli_log.txt" 2>/dev/null | tr -d ' ')
    if [ "${_cl:-0}" -gt 60 ]; then tail -n 40 "$D/canli_log.txt" > "$D/canli_log.tmp" 2>/dev/null && mv "$D/canli_log.tmp" "$D/canli_log.txt"; fi
}
M2LOG=log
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
pct() {
    echo "$1|$2" > "$D/durum.txt.tmp" && mv "$D/durum.txt.tmp" "$D/durum.txt"
    log "%$1 $2"
}
fail() {
    log "HATA: $*"
    echo "HATA|$*" > "$D/bitti.txt"
    exit 1
}
trap '[ -f "$D/bitti.txt" ] || echo "HATA|Betik beklenmedik sekilde durdu (son kayitlar icin gunlugu indirin)" > "$D/bitti.txt"' EXIT

log "==== VDS kurulumu basladi (IP: ${IP:-?}, paket: ${PAKET:-?}) ===="

# ------------------------------------------------------------------ 1) On kontrol
pct 2 "Sunucu on kontrolu yapiliyor"
[ "$(id -u)" -eq 0 ] || fail "Betik root olarak calistirilmali"
[ "$(uname -s)" = "FreeBSD" ] || fail "Bu betik yalnizca FreeBSD icindir (sunucu: $(uname -s))"
if [ "$ARSIV" = 1 ]; then
    [ -f "$GAMEA" ] || fail "Game arsivi bulunamadi: $GAMEA"
    [ -z "$MYSQLA" ] || [ -f "$MYSQLA" ] || fail "MySQL arsivi bulunamadi: $MYSQLA"
    [ -z "$SOURCEA" ] || [ -f "$SOURCEA" ] || fail "Source arsivi bulunamadi: $SOURCEA"
    [ -s "$D/control/freebsd_control_api.py" ] && [ -s "$D/control/setup_vds.sh" ] || fail "Kontrol API dosyalari ($D/control) yuklenmemis"
else
    [ -f "$PAKET" ] || fail "Paket dosyasi bulunamadi: $PAKET"
fi
case "$IP" in
    [0-9]*.[0-9]*.[0-9]*.[0-9]*) : ;;
    *) fail "Gecerli bir VDS IP adresi verilmedi: $IP" ;;
esac
ARCH=$(uname -m)
REL=$(uname -r)
log "Sistem: FreeBSD $REL $ARCH"
FREE_MB=$(df -k /root | awk 'NR==2{print int($4/1024)}')
[ "${FREE_MB:-0}" -ge 2500 ] || fail "Diskte yeterli bos yer yok (${FREE_MB} MB; en az 2500 MB gerekir)"

# ------------------------------------------------------------------ 2) Paketler (pkg)
# Zaman asimi sarmalayici: pkg yavas indirmede kilitlenmesin (timeout(1) yoksa dogrudan calistirir)
m2_zt() { _zs="$1"; shift; if command -v timeout >/dev/null 2>&1; then timeout "$_zs" "$@"; else "$@"; fi; }
export FETCH_TIMEOUT=30 FETCH_RETRY=3 ASSUME_ALWAYS_YES=yes

# /usr/local/etc/pkg/repos/FreeBSD.conf: dogru depo (pkg.freebsd.org + ABI + quarterly) degilse yedegi alinip yeniden yazilir
m2_pkg_abi() { echo "FreeBSD:$(uname -r | cut -d. -f1):$(uname -p)"; }
m2_pkg_depo_yaz() {
    # $1 = url (ornek: pkg+http://pkg.FreeBSD.org/${ABI}/quarterly)   $2 = mirror_type
    mkdir -p /usr/local/etc/pkg/repos
    cat > /usr/local/etc/pkg/repos/FreeBSD.conf <<M2_REPO
FreeBSD: {
  url: "$1",
  mirror_type: "$2",
  signature_type: "fingerprints",
  fingerprints: "/usr/share/keys/pkg",
  enabled: yes
}
M2_REPO
}
m2_pkg_depo_dogrula() {
    RC=/usr/local/etc/pkg/repos/FreeBSD.conf
    if [ -f "$RC" ]; then
        if grep -iE 'url:' "$RC" 2>/dev/null | grep -qiE 'pkg\.freebsd\.org/(\$\{ABI\}|'"$(m2_pkg_abi)"')/(quarterly|latest)'; then
            log "pkg depo ayari dogru: $RC"; return 0
        fi
        cp -p "$RC" "$RC.bak_$(date +%Y%m%d_%H%M%S)" 2>/dev/null
        log "UYARI: $RC hatali/ozellestirilmis gorunuyor; yedegi alinip varsayilan depo yaziliyor"
    else
        log "pkg depo ayari yok; varsayilan depo yaziliyor"
    fi
    m2_pkg_depo_yaz 'pkg+http://pkg.FreeBSD.org/${ABI}/quarterly' srv
    log "pkg deposu ayarlandi: pkg.FreeBSD.org/$(m2_pkg_abi)/quarterly"
}
m2_pkg_depo_dogrula

pct 6 "Paket yoneticisi (pkg) hazirlaniyor"
if ! pkg -N >/dev/null 2>&1; then
    # bootstrap: her deneme en cok 300 sn; takilirsa sonlandirilir, sonraki denemede yedek depo adresi kullanilir
    for DENEME in 1 2 3; do
        log "pkg bootstrap denemesi $DENEME/3 (en cok 300 sn)"
        m2_zt 300 pkg bootstrap -f >> "$LOGF" 2>&1
        pkg -N >/dev/null 2>&1 && break
        pkill -x pkg >/dev/null 2>&1
        case "$DENEME" in
            1) log "UYARI: pkg bootstrap basarisiz/zaman asimi; http (srv'siz) depo adresiyle yeniden deneniyor"
               m2_pkg_depo_yaz "http://pkg.FreeBSD.org/$(m2_pkg_abi)/quarterly" none ;;
            2) log "UYARI: pkg bootstrap yine basarisiz; PACKAGESITE ile dogrudan deneniyor"
               export PACKAGESITE="http://pkg.FreeBSD.org/$(m2_pkg_abi)/quarterly" ;;
        esac
    done
    unset PACKAGESITE
fi
command -v pkg >/dev/null 2>&1 && pkg -N >/dev/null 2>&1 || fail "pkg kurulamadi: VDS internete cikabiliyor mu? (pkg.freebsd.org). Betik 3 kez denedi (her biri 300 sn zaman asimli)"
# indirme ayarlari (kalici): zaman asimi + yeniden deneme
[ -f /usr/local/etc/pkg.conf ] && grep -q 'FETCH_TIMEOUT' /usr/local/etc/pkg.conf 2>/dev/null || printf 'FETCH_TIMEOUT = 30;\nFETCH_RETRY = 3;\n' >> /usr/local/etc/pkg.conf
PKG_GUNCEL=0
m2_pkg_katalog() {
    [ "$PKG_GUNCEL" = 1 ] && return 0
    m2_zt 300 pkg update -f >> "$LOGF" 2>&1 && PKG_GUNCEL=1
    return 0
}

# ---- Akilli indirme izleyicisi: pkg indirirken /var/cache/pkg boyutu 25 sn artmazsa islem kesilir, yedek depoyla/onbellekten devam edilir ----
# indirme.txt: "INEN_KB|HIZ_KBS|TOPLAM_KB|KALAN_SN" (sihirbaz canli gosterir)
m2_cache_bayt() { find /var/cache/pkg -type f -exec stat -f %z {} + 2>/dev/null | awk '{s+=$1} END{print s+0}'; }
m2_toplam_kb() {
    # $@ = paketler; "123 MiB to be downloaded" satirindan toplam indirme boyutu (KB). Bulunamazsa 0
    pkg fetch -n -y -d "$@" 2>&1 | awk '/to be downloaded/ { v=$1; u=$2; if (u ~ /^GiB/) v*=1048576; else if (u ~ /^MiB/) v*=1024; else if (u ~ /^B/) v/=1024; printf "%d", v; exit }'
}
m2_izle() {
    # $1 = en fazla durma suresi (sn); kalan = komut. Komut bitince cikis kodu doner; durma suresinde 124 ile keser
    _stall_max="$1"; shift
    _toplam_kb=${M2_TOPLAM_KB:-0}
    m2_zt 1500 "$@" >> "$LOGF" 2>&1 &
    _ipid=$!
    _base=$(m2_cache_bayt); _prev=$_base; _stall=0; _t0=$(date +%s); _tgrow=""; _lastlog=0
    while kill -0 "$_ipid" 2>/dev/null; do
        sleep 5
        _cur=$(m2_cache_bayt); _nowt=$(date +%s)
        if [ "${_cur:-0}" -gt "${_prev:-0}" ]; then
            _stall=0; [ -z "$_tgrow" ] && _tgrow=$_t0
            _done_kb=$(( (_cur - _base) / 1024 )); _el=$(( _nowt - _tgrow )); [ "$_el" -lt 1 ] && _el=1
            _hiz=$(( _done_kb / _el )); _anlik=$(( (_cur - _prev) / 1024 / 5 ))
            _kalan=0
            if [ "$_toplam_kb" -gt "$_done_kb" ] && [ "$_hiz" -gt 0 ]; then _kalan=$(( (_toplam_kb - _done_kb) / _hiz )); fi
            echo "$_done_kb|$_anlik|$_toplam_kb|$_kalan" > "$D/indirme.txt.tmp" && mv "$D/indirme.txt.tmp" "$D/indirme.txt"
            touch "$D/durum.txt"
            if [ $((_nowt - _lastlog)) -ge 15 ]; then
                echo "[$(now)] Indiriliyor: $((_done_kb / 1024)) MB${_toplam_kb:+ / $((_toplam_kb / 1024)) MB} - $_anlik KB/sn" >> "$D/canli_log.txt"; _lastlog=$_nowt
            fi
            _prev=$_cur
        else
            _stall=$((_stall + 5))
            # baglanti/katalog asamasinda henuz veri yok: ilk 25 sn tolerans ek olarak taninir
            _lim=$_stall_max; [ -z "$_tgrow" ] && _lim=$((_stall_max + 20))
            if [ "$_stall" -ge "$_lim" ]; then
                log "UYARI: $_stall sn boyunca veri inmedi; pkg islemi kesiliyor (onbellekten/yedek depodan devam edilecek)"
                pkill -P "$_ipid" >/dev/null 2>&1; kill "$_ipid" >/dev/null 2>&1; sleep 1
                pkill -KILL -x pkg >/dev/null 2>&1; kill -KILL "$_ipid" >/dev/null 2>&1
                wait "$_ipid" 2>/dev/null; rm -f "$D/indirme.txt"; return 124
            fi
        fi
    done
    wait "$_ipid"; _rc=$?; rm -f "$D/indirme.txt"; return $_rc
}
# $@ = paketler: onbellege indirir; takilirsa depo degistirip tekrar dener (en fazla 4 deneme)
pkg_indir() {
    M2_TOPLAM_KB=$(m2_toplam_kb "$@"); M2_TOPLAM_KB=${M2_TOPLAM_KB:-0}
    [ "$M2_TOPLAM_KB" -gt 0 ] && log "Paketler indiriliyor: $((M2_TOPLAM_KB / 1024)) MB ($*)" || log "Paketler indiriliyor: $*"
    for _n in 1 2 3 4; do
        m2_izle 25 pkg fetch -y -d "$@" && return 0
        log "Indirme $_n/4 tamamlanamadi; yedek depo/onbellek ile yeniden deneniyor"
        case "$_n" in
            1) m2_pkg_depo_yaz "http://pkg.FreeBSD.org/$(m2_pkg_abi)/quarterly" none ;;
            2) m2_pkg_depo_yaz "http://pkg0.nyi.FreeBSD.org/$(m2_pkg_abi)/quarterly" none ;;
            3) m2_pkg_depo_yaz "http://pkg0.isc.FreeBSD.org/$(m2_pkg_abi)/quarterly" none ;;
        esac
        PKG_GUNCEL=0; m2_pkg_katalog
    done
    return 1
}
pkg_kur() {
    # $1 = paket adi. Indirilen .pkg dosyalari /var/cache/pkg'de kalir: yeniden denemede tekrar indirilmez
    pkg info -e "$1" >/dev/null 2>&1 && return 0
    pkg_indir "$1" || log "UYARI: $1 indirilemedi; dogrudan kurulum deneniyor"
    log "Kuruluyor: $1"
    m2_zt 1500 pkg install -y "$1" >> "$LOGF" 2>&1 && return 0
    log "pkg install $1 ilk deneme basarisiz; katalog yenilenip onbellekten yeniden deneniyor"
    PKG_GUNCEL=0; m2_pkg_katalog
    pkg_indir "$1"
    m2_zt 1500 pkg install -y "$1" >> "$LOGF" 2>&1
}
# Temel paketler bastan, ardisik ve izleyiciyle indirilir (kopan indirme tekrar denenir, sonra onbellekten hizli kurulur)
pct 8 "Gerekli temel paketler kontrol ediliyor"
[ -n "$(command -v python3)" ] && { [ -x /usr/local/libexec/mysqld ] || [ -x /usr/local/libexec/mariadbd ]; } || m2_pkg_katalog
# Zaten kurulu olanlar (python3, mariadbd/mysqld, mysql istemcisi) icin pkg indirmesi 0 sn'de atlanir; yalniz eksikler indirilir
M2_EKSIK=""
command -v python3 >/dev/null 2>&1 || M2_EKSIK="$M2_EKSIK python3"
if [ ! -x /usr/local/libexec/mysqld ] && [ ! -x /usr/local/libexec/mariadbd ] && ! command -v mariadbd >/dev/null 2>&1 && ! command -v mysqld >/dev/null 2>&1; then
    M2_EKSIK="$M2_EKSIK mariadb1011-server"
fi
command -v mysql >/dev/null 2>&1 || command -v mariadb >/dev/null 2>&1 || M2_EKSIK="$M2_EKSIK mariadb1011-client"
if [ -n "$M2_EKSIK" ]; then
    # shellcheck disable=SC2086
    pkg_indir $M2_EKSIK || log "UYARI: onceden indirme tamamlanamadi; paketler tek tek kurulurken yeniden denenecek"
else
    log "python3 ve MariaDB zaten kurulu: pkg indirme adimi atlandi"
fi

pct 10 "Python 3 kontrol ediliyor"
if ! command -v python3 >/dev/null 2>&1; then
    pct 12 "Python 3 kuruluyor"
    pkg_kur python3 || log "UYARI: python3 pkg ile kurulamadi (Kontrol API asamasinda yeniden denenecek)"
fi

pct 16 "MariaDB sunucusu kontrol ediliyor"
if [ ! -x /usr/local/libexec/mysqld ] && [ ! -x /usr/local/libexec/mariadbd ] && ! command -v mariadbd >/dev/null 2>&1 && ! command -v mysqld >/dev/null 2>&1; then
    pct 18 "mariadb1011-server kuruluyor (birkac dakika surebilir)"
    pkg_kur mariadb1011-server || fail "mariadb1011-server kurulamadi (pkg deposuna erisim yok olabilir). Ayrinti icin gunlugu indirin"
fi
{ [ -x /usr/local/libexec/mysqld ] || [ -x /usr/local/libexec/mariadbd ] || command -v mariadbd >/dev/null 2>&1 || command -v mysqld >/dev/null 2>&1; } || fail "MySQL/MariaDB sunucusu bulunamadi"
command -v mysql >/dev/null 2>&1 || pkg_kur mariadb1011-client >/dev/null 2>&1
command -v mysql >/dev/null 2>&1 || fail "mysql istemcisi bulunamadi"
if [ ! -x /usr/local/libexec/mariadbd ] && ! command -v mariadbd >/dev/null 2>&1; then
    log "UYARI: sunucuda MariaDB yerine eski bir MySQL kurulu; mevcut veri korunsun diye degistirilmedi (yeni kurulumda MariaDB 10.11 kurulur)"
fi

# 32 bit calistirma destegi (amd64'te /usr/lib32 + ld-elf32). i386'da gerekmez.
pct 22 "32 bit oyun kutuphaneleri icin sistem destegi denetleniyor"
if [ "$ARCH" = "amd64" ]; then
    if [ ! -x /libexec/ld-elf32.so.1 ]; then
        pct 23 "lib32 bileseni indiriliyor"
        R=$(echo "$REL" | sed 's/-p[0-9]*$//')
        ( cd /tmp && fetch -q -o lib32.txz "https://download.freebsd.org/releases/amd64/$R/lib32.txz" && tar -xf lib32.txz -C / ) >> "$LOGF" 2>&1
        rm -f /tmp/lib32.txz
        [ -x /libexec/ld-elf32.so.1 ] || fail "32 bit destek (lib32) kurulamadi. FreeBSD kurulumunda lib32 bilesenini secin ya da /usr/lib32 icin lib32.txz dosyasini elle acin"
    fi
    LIBDST=/usr/lib32
    LDC="ldconfig -32 -m"
else
    LIBDST=/usr/lib
    LDC="ldconfig -m"
fi
mkdir -p "$LIBDST"

# ------------------------------------------------------------------ 3) Paketi ac
PA="$D/paket_ac"
rm -rf "$PA"; mkdir -p "$PA"
MYSQL_TUR=""
MDIR=""
SQLS=""
if [ "$ARSIV" = 1 ]; then
    # ---- 3a) Evrensel arsiv modu: game arsivinin ic yapisi otomatik analiz edilir
    pct 26 "Game arsivi aciliyor ve ic yapisi analiz ediliyor"
    GA="$PA/game"; mkdir -p "$GA"
    tar -xpf "$GAMEA" -C "$GA" >> "$LOGF" 2>&1 || fail "Game arsivi acilamadi (bozuk ya da desteklenmeyen bicim: .tar.gz / .tgz / .tar / .zip olmali)"
    CF=""
    for f in $(find "$GA" -maxdepth 7 -type f -path '*/db/conf.txt' 2>/dev/null | awk '{print length, $0}' | sort -n | cut -d' ' -f2-); do
        grep -q 'SQL_PLAYER' "$f" 2>/dev/null && { CF="$f"; break; }
    done
    [ -n "$CF" ] || fail "Game arsivinde oyun ana dizini bulunamadi (db/conf.txt icinde SQL_PLAYER satiri yok)"
    GR=$(dirname "$(dirname "$CF")")
    REL=${GR#$GA}; REL=${REL#/}
    case "$REL" in
        usr/game|usr/home/*|home/*|usr/local/game|srv/*|game) GAME="/$REL" ;;
        *)
            # yol yoksa: oyunun icindeki mutlak sembolik baglantilardan gercek yolu cikar (or. locale -> /usr/game/share/locale)
            LN=$(find "$GR" -maxdepth 3 -type l 2>/dev/null | head -n 200 | while read -r l; do readlink "$l"; done | sed -n 's#^\(/[A-Za-z0-9_./-]*\)/share/.*#\1#p' | sort | uniq -c | sort -rn | awk 'NR==1{print $2}')
            GAME=${LN:-/usr/game} ;;
    esac
    case "$GAME" in /home/*) GAME="/usr$GAME" ;; esac
    case "$GAME" in
        /|/usr|/usr/home|/root|/etc|/var|/boot|/bin|/sbin|/lib|/usr/local|/usr/bin|/usr/lib) GAME=/usr/game ;;
    esac
    echo "$GAME" | grep -Eq '^/[A-Za-z0-9_./-]+$' || GAME=/usr/game
    log "Game arsivi: oyun kok dizini arsivde '${REL:-.}', sunucuda hedef: $GAME"
    if [ -n "$MYSQLA" ]; then
        pct 30 "MySQL yedeginin bicimi taniniyor"
        case "$MYSQLA" in
            *.sql)    MYSQL_TUR=sql; SQLS="$MYSQLA" ;;
            *.sql.gz) gzip -dc "$MYSQLA" > "$PA/dokum.sql" 2>> "$LOGF" || fail "MySQL .sql.gz dosyasi acilamadi"; MYSQL_TUR=sql; SQLS="$PA/dokum.sql" ;;
            *)
                MA="$PA/mysql"; mkdir -p "$MA"
                tar -xpf "$MYSQLA" -C "$MA" >> "$LOGF" 2>&1 || fail "MySQL arsivi acilamadi (bozuk ya da desteklenmeyen bicim)"
                UD=$(find "$MA" -maxdepth 7 -type f \( -name 'user.frm' -o -name 'user.MYD' -o -name 'global_priv.frm' -o -name 'global_priv.MAD' \) -path '*/mysql/*' 2>/dev/null | head -n 1)
                if [ -n "$UD" ]; then
                    MYSQL_TUR=ham; MDIR=$(dirname "$(dirname "$UD")")
                else
                    PD=$(find "$MA" -maxdepth 7 -type d \( -name player -o -name account \) 2>/dev/null | head -n 1)
                    if [ -n "$PD" ] && ls "$PD" 2>/dev/null | grep -q '\.frm$'; then
                        MYSQL_TUR=hamdb; MDIR=$(dirname "$PD")
                    else
                        SQLS=$(find "$MA" -type f \( -name '*.sql' -o -name '*.sql.gz' \) 2>/dev/null | sort)
                        [ -n "$SQLS" ] && MYSQL_TUR=sql || fail "MySQL arsivinde ne veri klasoru (/var/db/mysql) ne de .sql dokumu bulundu"
                    fi
                fi ;;
        esac
        log "MySQL yedegi bicimi: $MYSQL_TUR ${MDIR:+(veri dizini: ${MDIR#$PA/})}"
    fi
    P="$D"
    log "Arsiv icerigi dogrulandi"
else
pct 26 "Paket aciliyor (vds_hepsi.tar.gz)"
gzip -t "$PAKET" 2>> "$LOGF"
[ $? -le 2 ] || fail "Paket bozuk (gzip testi basarisiz). Yukleme eksik kalmis olabilir; kurulumu bastan baslatin"
tar -xzf "$PAKET" -C "$PA" >> "$LOGF" 2>&1 || fail "Paket acilamadi (disk dolu ya da dosya eksik)"
P="$PA/m2pack"
[ -d "$P/oyun/game" ] || fail "Pakette oyun dizini (m2pack/oyun/game) yok: dogru vds_hepsi.tar.gz dosyasi secilmeli"
[ -s "$P/sql/mekan2_temiz.sql" ] || fail "Pakette SQL dokumu (m2pack/sql/ klasorunde temiz SQL dokumu) yok"
[ -s "$P/control/freebsd_control_api.py" ] || fail "Pakette Kontrol API dosyalari yok"
log "Paket icerigi dogrulandi"
# Pakete gomulu kaynak kod (m2pack/source/source.tar.gz): --source verilmediyse ve "Source Kur & Derle" (--derle) secildiyse otomatik kullanilir
if [ -z "$SOURCEA" ] && [ "$DERLE" = 1 ] && [ -s "$P/source/source.tar.gz" ]; then
    SOURCEA="$P/source/source.tar.gz"; log "Pakete gomulu kaynak kod kullanilacak: m2pack/source/source.tar.gz"
fi
fi

# ------------------------------------------------------------------ 4) Yedek
TS=$(date +%Y%m%d_%H%M%S)
YB=/root/mekan2_yedek_$TS
pct 36 "Mevcut oyun ve veritabani guvenli yedek klasorune aliniyor"
service m2control onestop >> "$LOGF" 2>&1
for pr in game db; do pkill -x "$pr" >/dev/null 2>&1; done
sleep 2
for pr in game db; do pkill -9 -x "$pr" >/dev/null 2>&1; done

if mysqladmin ping >/dev/null 2>&1; then
    NDB=$(mysql -N -e "SHOW DATABASES" 2>/dev/null | grep -v -E '^(information_schema|performance_schema|mysql|sys|test)$' | wc -l | tr -d ' ')
    if [ "${NDB:-0}" -gt 0 ]; then
        mkdir -p "$YB"
        log "Mevcut veritabani yedekleniyor ($NDB veritabani)"
        mysqldump --all-databases --routines --events --single-transaction --hex-blob > "$YB/tum_veritabanlari.sql" 2>> "$LOGF" \
            || log "UYARI: veritabani yedegi tam alinamadi (mysqldump hatasi)"
    fi
fi
if [ -d "$GAME" ] && [ -n "$(ls -A "$GAME" 2>/dev/null)" ]; then
    if [ -f "$D/.oyun_kuruldu" ]; then
        # "Tekrar dene": /usr/game bu betigin onceki (yarim kalan) calismasindan geliyor -> yedeklemeye gerek yok, 563 MB yer harcanmasin
        rm -rf "$GAME" || fail "Onceki yarim kurulumun $GAME dizini silinemedi"
        log "Onceki yarim kurulumdan kalan $GAME temizlendi (tekrar deneme)"
    else
        mkdir -p "$YB"
        mv "$GAME" "$YB/game" || fail "Mevcut $GAME yedege tasinamadi"
        log "Eski oyun dizini tasindi: $YB/game"
    fi
fi

# ------------------------------------------------------------------ 5) Oyun dosyalari
pct 44 "Oyun dosyalari $GAME altina kuruluyor"
mkdir -p "$(dirname "$GAME")"
if [ "$ARSIV" = 1 ]; then
    mv "$GR" "$GAME" || fail "Oyun dosyalari $GAME altina tasinamadi"
else
    mv "$P/oyun/game" "$GAME" || fail "Oyun dosyalari $GAME altina tasinamadi"
fi
chown -R root:wheel "$GAME" 2>/dev/null
echo "$TS" > "$D/.oyun_kuruldu"
find "$GAME" -type d -exec chmod 755 {} + 2>/dev/null
find "$GAME" -type f \( -name db -o -name game -o -name auth -o -name '*.sh' \) -exec chmod 755 {} + 2>/dev/null
for d in auth db game99 channel1 channel2 channel3 channel4 channel1/core1 channel2/core1 channel3/core1 channel4/core1; do
    [ -d "$GAME/$d" ] && mkdir -p "$GAME/$d/log"
done
log "Oyun dizini kuruldu: $(du -sk "$GAME" 2>/dev/null | awk '{printf "%d MB", $1/1024}')"

# ------------------------------------------------------------------ 6) 32 bit kutuphaneler
pct 50 "Oyunun 32 bit kutuphaneleri kuruluyor ($LIBDST + ldconfig)"
mkdir -p /root/mekan2_lib_yedek
NL=0
if [ -d "$P/libs" ]; then
    for f in "$P"/libs/*; do
        [ -f "$f" ] || continue
        b=$(basename "$f")
        if [ -f "$LIBDST/$b" ] && ! cmp -s "$f" "$LIBDST/$b"; then cp -p "$LIBDST/$b" "/root/mekan2_lib_yedek/$b.$TS"; fi
        cp "$f" "$LIBDST/$b" && chmod 755 "$LIBDST/$b" && NL=$((NL+1))
    done
    $LDC "$LIBDST" >> "$LOGF" 2>&1
fi
log "$NL kutuphane kuruldu"
# Otomatik 32 bit kutuphane tamamlama: tum game/db calistirilabilirleri ldd ile taranir, eksikler sirayla
#   1) sistemde / oyun dizininde / eski yedeklerde aranir (yalniz 32 bit ELF kopyalanir)
#   2) i386'da bilinen kutuphaneler pkg ile kurulur   3) ayni kutuphanenin baska surumu varsa soname baglantisi yapilir
OYUN_BIN=$(find "$GAME" -maxdepth 3 -type f \( -name game -o -name db -o -name 'game_*' -o -name 'db_*' \) -perm -u+x ! -name '*.core' ! -name '*.bak*' 2>/dev/null)
eksik_lib() { for b in $OYUN_BIN; do ldd "$b" 2>&1 | awk '/not found/{print $1}'; done | sort -u | tr '\n' ' '; }
lib_ara_kopyala() {
    for l in $(eksik_lib); do
        for c in $(find "$GAME" /usr/local/lib32 /usr/local/lib /usr/local/lib/compat /usr/local/lib/mysql /usr/local/lib/gcc* /usr/lib32 /usr/lib /root/mekan2_lib_yedek /root/mekan2_yedek_* -name "$l" \( -type f -o -type l \) 2>/dev/null | head -n 30); do
            if [ "$ARCH" != "amd64" ] || file -L "$c" 2>/dev/null | grep -q '32-bit'; then
                [ "$c" = "$LIBDST/$l" ] && continue
                cp -L "$c" "$LIBDST/$l" 2>/dev/null && chmod 755 "$LIBDST/$l" && log "Eksik kutuphane tamamlandi: $l <- $c" && break
            fi
        done
    done
    $LDC "$LIBDST" >> "$LOGF" 2>&1
}
MISS=$(eksik_lib)
if [ -n "$(echo $MISS)" ]; then
    pct 52 "Eksik 32 bit kutuphaneler otomatik tamamlaniyor"
    log "ldd taramasi eksik kutuphaneler: $MISS"
    lib_ara_kopyala
    if [ "$ARCH" != "amd64" ] && [ -n "$(echo $(eksik_lib))" ]; then
        for l in $(eksik_lib); do
            case "$l" in
                libIL*|libILU*|libILUT*) p=devil ;; libmysqlclient.so.18*) p=""; log "UYARI: libmysqlclient.so.18 pakette olmali (m2pack/libs); MySQL 5.5 istemcisi MariaDB 10.11 ile cakistigi icin kurulmaz" ;; libmysqlclient.so.20*) p=mysql57-client ;;
                libmysqlclient.so.21*) p=mysql80-client ;; libmariadb*) p=mariadb-connector-c ;; libjpeg*) p=jpeg-turbo ;; libpng*) p=png ;;
                libtiff*) p=tiff ;; libjasper*) p=jasper ;; liblcms*) p=lcms2 ;; libmng*) p=libmng ;; libcryptopp*) p=cryptopp ;;
                libboost*) p=boost-libs ;; libstdc++*|libgcc_s*) p=gcc ;; libpython2.7*) p=python27 ;; liblua*) p=lua51 ;; libz.so*) p="" ;;
                *) p="" ;;
            esac
            [ -n "$p" ] && { pkg_kur "$p" && log "pkg ile kuruldu: $p ($l icin)" || log "UYARI: $p paketi kurulamadi ($l)"; }
        done
        lib_ara_kopyala
    fi
    for l in $(eksik_lib); do
        base=${l%%.so*}
        alt=$(ls "$LIBDST/$base".so.* "$LIBDST/$base".so 2>/dev/null | grep -v "^$LIBDST/$l\$" | head -n 1)
        if [ -n "$alt" ]; then ln -sf "$alt" "$LIBDST/$l" && log "UYARI: $l bulunamadi, $(basename "$alt") ile soname baglantisi yapildi (uyumsuzluk olursa dogru surumu $LIBDST icine koyun)"; fi
    done
    $LDC "$LIBDST" >> "$LOGF" 2>&1
    MISS=$(eksik_lib)
fi
MISS=$(echo $MISS)
if [ -n "$MISS" ]; then log "UYARI: hala eksik kutuphane(ler): $MISS"; else log "Oyun dosyalarinda eksik kutuphane yok (ldd taramasi temiz)"; fi

# ------------------------------------------------------------------ 7) MariaDB ayari ve baslatma
pct 56 "MariaDB ayarlaniyor ve baslatiliyor"
sysrc mysql_enable=YES >/dev/null 2>&1
CD=/usr/local/etc/mysql/conf.d
mkdir -p "$CD" /var/log/mysql
id mysql >/dev/null 2>&1 && chown mysql:mysql /var/log/mysql
# MariaDB 10.11 paketi conf.d/server.cnf ile bind-address=127.0.0.1 getirir. Dosyalar ada gore okunur:
# bizim ayar EN SON okunsun diye adi zz_ ile baslar. db/game ikilileri conf'taki adresi kullanmaz,
# /tmp/mysql.sock'a baglanir (MariaDB varsayilani /var/run/mysql/mysql.sock).
rm -f "$CD/mekan2.cnf"
cat > "$CD/zz_mekan2.cnf" <<'M2_CNF'
[client]
socket=/tmp/mysql.sock

[mysqld]
socket=/tmp/mysql.sock
bind-address=0.0.0.0
skip-name-resolve
sql_mode="NO_ENGINE_SUBSTITUTION"
character-set-server=latin1
collation-server=latin1_swedish_ci
max_connections=600
max_allowed_packet=64M
M2_CNF
[ -f /usr/local/etc/mysql/my.cnf ] || printf '[mysqld]\n' > /usr/local/etc/mysql/my.cnf
grep -q 'includedir' /usr/local/etc/mysql/my.cnf || printf '\n!includedir /usr/local/etc/mysql/conf.d/\n' >> /usr/local/etc/mysql/my.cnf
for f in /usr/local/etc/mysql/my.cnf /usr/local/etc/mysql/conf.d/*.cnf /usr/local/etc/my.cnf /etc/my.cnf; do
    [ -f "$f" ] && sed -i '' -e 's/^[[:space:]]*skip-networking/#skip-networking/' "$f"
done
# MariaDB servis betigi su eski dosyalar dururken baslamayi reddeder: silinmez, yedege tasinir
m2_eski_mycnf() {
    [ -x /usr/local/libexec/mariadbd ] || command -v mariadbd >/dev/null 2>&1 || return 0
    for f in /etc/my.cnf /usr/local/etc/my.cnf /var/db/mysql/my.cnf; do
        [ -f "$f" ] || continue
        mkdir -p "$YB" && mv "$f" "$YB/$(echo "$f" | tr / _)" && log "Eski ayar dosyasi yedege alindi (MariaDB servisi bununla baslamaz): $f"
    done
}
m2_eski_mycnf

mysql_up() { i=0; while [ $i -lt 40 ]; do mysqladmin ping >/dev/null 2>&1 && return 0; sleep 2; i=$((i+1)); done; return 1; }

# Calisan / yarim kalmis tum MariaDB sureclerini durdurur, eski soket dosyasini siler
mysql_stop_all() {
    service mysql-server onestop >> "$LOGF" 2>&1
    i=0; while mysqladmin ping >/dev/null 2>&1 && [ $i -lt 15 ]; do sleep 1; i=$((i+1)); done
    for pr in mysqld_safe mariadbd-safe; do pkill -x "$pr" >/dev/null 2>&1; done
    pkill -TERM -x mariadbd >/dev/null 2>&1; pkill -TERM -x mysqld >/dev/null 2>&1
    sleep 3
    pkill -KILL -x mariadbd >/dev/null 2>&1; pkill -KILL -x mysqld >/dev/null 2>&1
    sleep 1
    rm -f /tmp/mysql.sock /tmp/mysql.sock.lock
}

# /var/db/mysql/*.err dosyasinin son 10 satiri (tek satir) - HATA mesajina eklenir
mysql_err_tail() {
    EF=$(ls -t /var/db/mysql/*.err /var/log/mysql/*.err 2>/dev/null | head -n 1)
    if [ -n "$EF" ]; then
        echo "[$EF son 10 satir] $(tail -n 10 "$EF" 2>/dev/null | tr '\r\n|' '   ' | tr -s ' ' | cut -c1-1200)"
    else
        echo "[/var/db/mysql/*.err dosyasi bulunamadi]"
    fi
}

# Yarim kalan /var/db/mysql'i yedek klasorune ALIR (silmez), temiz sistem tablolarini olusturur
mysql_temiz_kur() {
    mysql_stop_all
    if [ -d /var/db/mysql ] && [ -n "$(ls -A /var/db/mysql 2>/dev/null)" ]; then
        MB="$YB/mysql_yarim_kalan_$(date +%H%M%S)"
        mkdir -p "$YB" && mv /var/db/mysql "$MB" || fail "Eski /var/db/mysql yedek klasorune alinamadi ($YB)"
        log "Eski /var/db/mysql dosyalari yedege alindi: $MB"
    fi
    mkdir -p /var/db/mysql
    chown -R mysql:mysql /var/db/mysql
    chmod 750 /var/db/mysql
    IDB=$(command -v mariadb-install-db || command -v mysql_install_db)
    [ -n "$IDB" ] || fail "mariadb-install-db / mysql_install_db bulunamadi (mariadb1011-server paketi eksik kurulmus olabilir)"
    log "Sistem tablolari olusturuluyor: $IDB --basedir=/usr/local --datadir=/var/db/mysql --user=mysql"
    "$IDB" --basedir=/usr/local --datadir=/var/db/mysql --user=mysql >> "$LOGF" 2>&1
    chown -R mysql:mysql /var/db/mysql
    [ -d /var/db/mysql/mysql ] || fail "MariaDB sistem tablolari olusturulamadi (/var/db/mysql/mysql yok): $(tail -n 10 "$LOGF" | tr '\r\n|' '   ' | tr -s ' ' | cut -c1-900)"
}

# ---- M2 HAM MYSQL KURTARMA KUTUPHANESI BASLA (WizardTools bu blogu okuyup SSH betiklerine ekler) ----
# Gerekir: $D (calisma dizini), $LOGF, log(), mysql_stop_all(), m2_zt(). Ham MySQL 5.5/5.6 veri klasoru MariaDB 10.11'de acilmazsa
# veri KOPYASI gecici sunucuyla acilir (once MariaDB kurtarma seviyeleri, olmazsa eski MySQL 5.7/5.6 ayri dizine kurulur),
# mysqldump ile evrensel .sql dokumu alinir. Orijinal veri hicbir zaman bozulmaz.
HAMK="$D/mysql_ham_kopya"
HAMW=/tmp/m2_mysql_kurtar     # /root (0700) altinda DEGIL: mysql kullanicisi girebilsin (Errcode 13 onlemi)
HAMOUT="$D/ham_kurtarilan.sql"
HAMSOCK=/tmp/m2kurtar.sock
HAMESKI=/tmp/m2_mysql_kurtar_eski

# Ham veri klasorunun el degmemis kopyasini alir (yer yoksa atlar). $1 = kaynak klasor
ham_kopya_al() {
    rm -rf "$HAMK"
    _sz=$(du -sk "$1" 2>/dev/null | awk '{print $1}'); _fr=$(df -k "$D" 2>/dev/null | awk 'NR==2{print $4}')
    if [ -n "$_sz" ] && [ -n "$_fr" ] && [ "$_fr" -gt $((_sz + 1048576)) ]; then
        cp -Rp "$1" "$HAMK" >> "$LOGF" 2>&1 && { log "Ham MySQL verisinin kopyasi alindi (kurtarma icin): $HAMK"; return 0; }
        rm -rf "$HAMK"
    fi
    log "UYARI: ham MySQL kopyasi alinamadi (yer yok); kurtarma dokumu yapilamayabilir"
    return 1
}

# $1=sunucu ikilisi $2=basedir $3=LD_LIBRARY_PATH (bos olabilir) $4=ek sunucu argumani  ->  basarili olursa $HAMOUT uretir
ham_gecici_dokum() {
    _bin="$1"; _base="$2"; _lib="$3"; _ex="$4"
    rm -rf "$HAMW"; mkdir -p "$HAMW" || return 1
    cp -Rp "$HAMK/." "$HAMW/" >> "$LOGF" 2>&1 || return 1
    rm -f "$HAMW"/*.pid "$HAMW"/*.err "$HAMSOCK" "$HAMOUT"
    chown -R mysql:mysql "$HAMW"; chmod -R 777 "$HAMW"
    [ -d "$HAMESKI" ] && { chmod 755 "$HAMESKI" 2>/dev/null; }
    # MariaDB'ye ozgu --aria-log-dir yalniz MariaDB ikilisine verilir (eski MySQL bu secenegi tanimaz)
    _ar=""; "$_bin" --version 2>&1 | grep -qi mariadb && _ar="--aria-log-dir=$HAMW"
    ( [ -n "$_lib" ] && export LD_LIBRARY_PATH="$_lib"
      nohup "$_bin" --no-defaults --user=mysql --basedir="$_base" --datadir="$HAMW" --socket="$HAMSOCK" \
          --pid-file="$HAMW/m2kurtar.pid" --tmpdir="$HAMW" $_ar --skip-networking --skip-grant-tables $_ex >> "$D/ham_sunucu.log" 2>&1 < /dev/null & )
    _i=0; _ok=0
    while [ $_i -lt 45 ]; do
        mysqladmin --no-defaults -S "$HAMSOCK" ping >/dev/null 2>&1 && { _ok=1; break; }
        sleep 2; _i=$((_i+1))
        [ $((_i % 10)) -eq 0 ] && log "Gecici veritabani sunucusunun acilmasi bekleniyor ($((_i * 2)) sn / 90 sn)"
    done
    [ $_ok = 1 ] || log "Gecici sunucu acilamadi: $(tail -n 3 "$D/ham_sunucu.log" 2>/dev/null | tr '\r\n|' '   ' | cut -c1-300)"
    if [ $_ok = 1 ]; then
        _dbl=$(mysql --no-defaults -S "$HAMSOCK" -N -e "SHOW DATABASES" 2>/dev/null | grep -viE '^(mysql|information_schema|performance_schema|sys|test|lost\+found)$' | tr '\n' ' ')
        if [ -n "$_dbl" ]; then
            log "Gecici sunucu acildi ($_ex); dokumu alinan veritabanlari: $_dbl"
            mysqldump --no-defaults -S "$HAMSOCK" --default-character-set=latin1 --force --skip-lock-tables --databases $_dbl > "$HAMOUT" 2>> "$LOGF"
        fi
    fi
    mysqladmin --no-defaults -S "$HAMSOCK" shutdown >/dev/null 2>&1; sleep 3
    pkill -TERM -f "$HAMSOCK" >/dev/null 2>&1; sleep 2; pkill -KILL -f "$HAMSOCK" >/dev/null 2>&1
    rm -rf "$HAMW"; rm -f "$HAMSOCK" "$D/m2kurtar.pid"
    _nc=$(grep -c '^CREATE TABLE' "$HAMOUT" 2>/dev/null)
    if [ "${_nc:-0}" -ge 10 ]; then log "Kurtarma dokumu hazir: $HAMOUT ($_nc tablo)"; return 0; fi
    log "Bu yontemle yeterli tablo dokulemedi (${_nc:-0} tablo)"; rm -f "$HAMOUT"; return 1
}

# Tum yontemleri sirayla dener; basarida 0 doner ve $HAMOUT hazir olur
ham_dokum_kurtar() {
    [ -d "$HAMK" ] || { log "UYARI: ham veri kopyasi yok ($HAMK); dokum kurtarma yapilamaz"; return 1; }
    mysql_stop_all
    _srv=""
    for _c in /usr/local/libexec/mariadbd /usr/local/libexec/mysqld; do [ -x "$_c" ] && { _srv="$_c"; break; }; done
    # 1) Yuklu MariaDB: normal, sonra InnoDB kurtarma seviyeleri 1/4/6 (6 = yalniz okuma, log yok sayilir)
    if [ -n "$_srv" ]; then
        _ki=0
        for _lv in 0 1 4 6; do
            _ki=$((_ki+1))
            log "MariaDB kurtarma seviyesi $_ki/4 deneniyor (innodb_force_recovery=$_lv)..."
            if [ "$_lv" = 0 ]; then _ea=""; else _ea="--innodb-force-recovery=$_lv"; fi
            ham_gecici_dokum "$_srv" /usr/local "" "$_ea" && return 0
        done
    fi
    # 2) Uyumlu eski MySQL (ayri kok dizine kurulur; mevcut MariaDB'ye dokunmaz): once 5.7 (5.5/5.6 verisini dogrudan okur), sonra 5.6
    for _pk in mysql57-server mysql56-server; do
        log "Eski MySQL kurtarma yontemi deneniyor: $_pk ayri dizine kuruluyor (indirme izlenir)..."
        mkdir -p "$HAMESKI"
        m2_zt 1500 env ASSUME_ALWAYS_YES=yes pkg -r "$HAMESKI" -o IGNORE_OSVERSION=yes install -y "$_pk" >> "$LOGF" 2>&1
        _eb="$HAMESKI/usr/local/libexec/mysqld"
        [ -x "$_eb" ] || { log "UYARI: $_pk kurulamadi/bulunamadi (depoda olmayabilir)"; continue; }
        _lp="$HAMESKI/usr/local/lib/mysql:$HAMESKI/usr/local/lib"
        for _lv in 0 1 4; do
            if [ "$_lv" = 0 ]; then _ea=""; else _ea="--innodb-force-recovery=$_lv"; fi
            ham_gecici_dokum "$_eb" "$HAMESKI/usr/local" "$_lp" "--lc-messages-dir=$HAMESKI/usr/local/share/mysql $_ea" && return 0
        done
    done
    return 1
}
# Dokum hazirsa: yarim MariaDB veri dizini YEDEGE alinip temiz sistem tablolariyla yeniden kurulur ve MariaDB baslatilir
# (mysql_temiz_kur ve mysql_up tanimli olmali). Cagiran, sonra MYSQL_TUR=sql, SQLS="$HAMOUT" ile dokumu aktarir.
ham_dokumden_yeniden_kur() {
    ham_dokum_kurtar || return 1
    log "Ham veri .sql dokumune cevrildi; temiz MariaDB kuruluyor ve dokum aktarilacak"
    mysql_temiz_kur
    service mysql-server onestart >> "$LOGF" 2>&1
    mysql_up || return 1
    return 0
}
# ---- M2 HAM MYSQL KURTARMA KUTUPHANESI BITIS ----

# Arsiv modu (ham/hamdb): arsivdeki ESKI sistem klasorleri (mysql/, performance_schema/, sys/), *.err, *.pid, ib_logfile*, ibdata1
# ASLA yeni /var/db/mysql uzerine yazilmaz (MariaDB root yetkisini bozar). Yalniz oyun veritabani klasorleri alinir;
# InnoDB tablolari varsa gecici kurtarma sunucusundan mysqldump ile .sql cikarilip temiz MariaDB'ye aktarilir.
ham_innodb_var_mi() {
    # $1 = ham veri dizini. Oyun veritabani klasorlerinde .ibd ya da .MYD'si olmayan .frm (InnoDB) varsa 0 doner
    for _d in "$1"/*/; do
        _dn=$(basename "$_d")
        case "$_dn" in mysql|performance_schema|information_schema|sys|test|lost+found) continue ;; esac
        ls "$_d" 2>/dev/null | grep -q '\.ibd$' && return 0
        for _f in "$_d"*.frm; do
            [ -f "$_f" ] || continue
            [ -f "${_f%.frm}.MYD" ] || return 0
        done
    done
    return 1
}
# /var/db/mysql icinde calisan MariaDB sistem tablolari (root kullanicisi) yoksa temiz olusturur
mysql_sistem_garanti() {
    if [ ! -d /var/db/mysql/mysql ] || ! ls /var/db/mysql/mysql 2>/dev/null | grep -qE '^(global_priv|user)\.(MAD|MYD|frm|ibd)$'; then
        log "/var/db/mysql icinde root/sistem tablolari yok: mariadb-install-db ile temiz olusturuluyor"
        mysql_temiz_kur
    fi
}
if [ "$MYSQL_TUR" = ham ] || [ "$MYSQL_TUR" = hamdb ]; then
    pct 57 "MySQL oyun veritabanlari yerine konuyor ($MYSQL_TUR; eski sistem klasoru alinmaz)"
    ham_kopya_al "$MDIR"   # el degmemis kopya: gecici kurtarma sunucusu icin (yalniz /tmp altinda kullanilir)
    mysql_stop_all
    mkdir -p "$YB"
    HAM_INNODB_OK=0
    if ham_innodb_var_mi "$MDIR"; then
        log "Arsivde InnoDB tablolari var: gecici kurtarma sunucusundan .sql dokumu cikarilip temiz MariaDB 10.11'e aktarilacak"
        if ham_dokumden_yeniden_kur; then
            MYSQL_TUR=sql; SQLS="$HAMOUT"; HAM_INNODB_OK=1
        else
            log "UYARI: InnoDB dokumu alinamadi; yalniz MyISAM klasorleri dogrudan kopyalanacak"
        fi
    fi
    if [ "$HAM_INNODB_OK" = 0 ]; then
        mysql_sistem_garanti
        mkdir -p /var/db/mysql
        for dbd in "$MDIR"/*/; do
            dn=$(basename "$dbd")
            case "$dn" in mysql|performance_schema|information_schema|sys|test|lost+found) continue ;; esac
            ls "$dbd" 2>/dev/null | grep -qE '\.(frm|MYD|ibd)$' || continue
            [ -d "/var/db/mysql/$dn" ] && mv "/var/db/mysql/$dn" "$YB/mysql_db_$dn"
            cp -Rp "$dbd" "/var/db/mysql/$dn" && log "Veritabani klasoru yerine kondu: $dn"
        done
        MYSQL_TUR=hamdb
    fi
    rm -f /var/db/mysql/*.pid /var/db/mysql/*.err /var/db/mysql/mysql.sock* 2>/dev/null
    chown -R mysql:mysql /var/db/mysql
    chmod 750 /var/db/mysql
fi
# Root sifresi bilinmeyen (baska filesten gelen) veritabaninda: yetki tablolari atlanarak acilir, guncellenir, root soket girisi geri verilir
m2_eski_mycnf
mysql_root_kurtar() {
    log "MySQL root girisi reddedildi: kurtarma modunda (skip-grant-tables) yetkiler yeniden yaziliyor"
    mysql_stop_all
    SB=$(command -v mariadbd-safe || command -v mysqld_safe)
    [ -n "$SB" ] || return 1
    ( nohup "$SB" --skip-grant-tables --skip-networking > /dev/null 2>&1 < /dev/null & )
    mysql_up || return 1
    UPG=$(command -v mariadb-upgrade || command -v mysql_upgrade)
    [ -n "$UPG" ] && "$UPG" --force >> "$LOGF" 2>&1
    RK="$D/root_kurtar.sql"
    ( umask 077
      echo "FLUSH PRIVILEGES;" > "$RK"
      if mysql --version 2>&1 | grep -qi mariadb; then
          echo "ALTER USER 'root'@'localhost' IDENTIFIED VIA unix_socket;" >> "$RK"
      else
          echo "UPDATE mysql.user SET Password='' WHERE User='root' AND Host IN ('localhost','127.0.0.1');" >> "$RK"
      fi
      echo "FLUSH PRIVILEGES;" >> "$RK" )
    mysql < "$RK" >> "$LOGF" 2>&1 || mysql -e "UPDATE mysql.user SET plugin='', authentication_string='', Password='' WHERE User='root' AND Host='localhost'; FLUSH PRIVILEGES;" >> "$LOGF" 2>&1
    rm -f "$RK"
    mysqladmin shutdown >> "$LOGF" 2>&1; sleep 3
    mysql_stop_all
    service mysql-server onestart >> "$LOGF" 2>&1
    mysql_up
}
if mysqladmin ping >/dev/null 2>&1; then
    service mysql-server onerestart >> "$LOGF" 2>&1
else
    service mysql-server onestart >> "$LOGF" 2>&1
fi
HAM_KURTAR=0
if [ "$MYSQL_TUR" = ham ] && ! mysql_up; then
    # yuklenen ham veri klasoru ACILAMADI: veriyi silmeden bir kez kurtarma (innodb_force_recovery=1) ile denenir
    log "Yuklenen MySQL veri klasoruyle sunucu baslamadi. $(mysql_err_tail)"
    mysql_stop_all
    printf '[mysqld]\ninnodb_force_recovery=1\n' > "$CD/zz_m2_kurtarma.cnf"
    service mysql-server onestart >> "$LOGF" 2>&1
    if mysql_up; then
        log "UYARI: veritabani innodb_force_recovery=1 ile acildi; tablolar okunabiliyorsa oyun devam eder, degilse otomatik .sql dokumune cevrilecek"
    else
        log "MariaDB ham MySQL veri klasorunu acamadi: $(mysql_err_tail)"
        mysql_stop_all; rm -f "$CD/zz_m2_kurtarma.cnf"
        HAM_KURTAR=1
    fi
fi
if [ "$HAM_KURTAR" = 1 ]; then
    pct 58 "Eski MySQL veri klasoru .sql dokumune cevriliyor (otomatik kurtarma)"
    if ham_dokumden_yeniden_kur; then
        MYSQL_TUR=sql; SQLS="$HAMOUT"
        log "Otomatik kurtarma basarili: ham MySQL verisi .sql dokumune cevrildi, MariaDB'ye aktarilacak"
    else
        fail "Yuklenen ham MySQL veri klasoru ne MariaDB ile ne de eski MySQL surumleriyle acilip .sql dokumune cevrilemedi (ayrintilar kurulum gunlugunde; arsivdeki ibdata1/ib_logfile dosyalari eksik olabilir). $(mysql_err_tail)"
    fi
fi
if ! mysql_up; then
    log "MariaDB ilk denemede baslamadi. $(mysql_err_tail)"
    log "Yarim kalan veri dizini yedege alinip sistem tablolari temiz olusturuluyor"
    mysql_temiz_kur
    service mysql-server onestart >> "$LOGF" 2>&1
    if ! mysql_up; then
        log "Temiz kurulumdan sonra da baslamadi. $(mysql_err_tail)"
        log "Sade ayar dosyasi (zz_mekan2.cnf) ile son deneme yapiliyor"
        mysql_stop_all
        printf '[client]\nsocket=/tmp/mysql.sock\n\n[mysqld]\nsocket=/tmp/mysql.sock\nbind-address=0.0.0.0\nsql_mode="NO_ENGINE_SUBSTITUTION"\n' > "$CD/zz_mekan2.cnf"
        service mysql-server onestart >> "$LOGF" 2>&1
        mysql_up || fail "MariaDB baslatilamadi. $(mysql_err_tail)"
    fi
fi
if ! mysql -e "SELECT 1" >/dev/null 2>&1; then
    mysql_root_kurtar || log "UYARI: kurtarma modu tamamlanamadi"
    mysql -e "SELECT 1" >/dev/null 2>&1 || fail "MySQL root hesabina girilemiyor (kurtarma modu da basarisiz). $(mysql_err_tail)"
    log "MySQL root erisimi kurtarma moduyla geri kazanildi"
fi
# Eski surumden gelen veri: sistem tablolarini yeni surume uyarla (zararsiz, tekrar calistirilabilir)
if [ "$MYSQL_TUR" = ham ] || [ "$MYSQL_TUR" = hamdb ]; then
    UPG=$(command -v mariadb-upgrade || command -v mysql_upgrade)
    [ -n "$UPG" ] && "$UPG" --force >> "$LOGF" 2>&1 && log "MySQL sistem tablolari yeni surume uyarlandi ($UPG)"
    # Sunucu acildi ama oyun tablolari (ozellikle InnoDB/ibdata1) okunamiyorsa: veri kopyasindan .sql dokumu cikarilip temiz MariaDB'ye aktarilir
    HAM_BOZUK=0
    for _t in $(mysql -N -e "SELECT CONCAT(table_schema,'.',table_name) FROM information_schema.tables WHERE table_schema IN ('account','player','common','log') AND table_type='BASE TABLE'" 2>/dev/null); do
        mysql -N -e "SELECT 1 FROM $_t LIMIT 1" >/dev/null 2>&1 || { HAM_BOZUK=1; log "Okunamayan tablo: $_t"; break; }
    done
    if [ "$HAM_BOZUK" = 1 ]; then
        pct 59 "Tablolar okunamiyor: eski MySQL verisi .sql dokumune cevriliyor (otomatik kurtarma)"
        if ham_dokumden_yeniden_kur; then
            MYSQL_TUR=sql; SQLS="$HAMOUT"
            log "Otomatik kurtarma basarili: .sql dokumu hazir, MariaDB'ye aktarilacak"
        else
            log "UYARI: otomatik dokum kurtarma basarisiz; mevcut (kismen okunabilen) veritabaniyla devam ediliyor"
            service mysql-server onestart >> "$LOGF" 2>&1; mysql_up
        fi
    fi
fi
SOCK=$(mysql -N -e "SELECT @@socket" 2>/dev/null)
if [ -n "$SOCK" ] && [ "$SOCK" != "/tmp/mysql.sock" ] && [ ! -e /tmp/mysql.sock ]; then ln -s "$SOCK" /tmp/mysql.sock; fi
log "MariaDB calisiyor: $(mysql -N -e 'SELECT VERSION()' 2>/dev/null)"

# ------------------------------------------------------------------ 8) Temiz SQL dokumu + kullanici
if [ "$ARSIV" = 1 ]; then
    if [ "$MYSQL_TUR" = sql ]; then
        pct 62 "Veritabani dokumleri aktariliyor (.sql)"
        : > "$D/sql_yukle.log"
        for sf in $SQLS; do
            case "$sf" in *.gz) gzip -dc "$sf" > "$PA/_tek.sql" 2>> "$LOGF"; sf2="$PA/_tek.sql" ;; *) sf2="$sf" ;; esac
            # CREATE DATABASE / USE icermeyen tek veritabani dokumu: veritabani adi dosya adindan (account.sql -> account)
            HEDEFDB=""
            if ! head -c 2000000 "$sf2" | grep -qiE '^(CREATE DATABASE|USE )'; then
                bn=$(basename "$sf" | sed -E 's/\.sql(\.gz)?$//' | tr 'A-Z' 'a-z')
                for d in account player common log hotbackup; do case "$bn" in *"$d"*) HEDEFDB=$d; break ;; esac; done
                [ -n "$HEDEFDB" ] || HEDEFDB=player
                mysql -e "CREATE DATABASE IF NOT EXISTS \`$HEDEFDB\`" >> "$LOGF" 2>&1
            fi
            log "Aktariliyor: $(basename "$sf") ${HEDEFDB:+-> $HEDEFDB}"
            mysql --default-character-set=latin1 $HEDEFDB < "$sf2" >> "$D/sql_yukle.log" 2>&1 \
                || fail "SQL dokumu aktarilamadi ($(basename "$sf")): $(tail -n 3 "$D/sql_yukle.log" | tr '\n' ' ' | cut -c1-300)"
            rm -f "$PA/_tek.sql"
        done
    elif [ -z "$MYSQL_TUR" ]; then
        log "MySQL yedegi yuklenmedi: sunucudaki mevcut veritabani kullaniliyor"
    fi
    NT=$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema IN ('account','player')" 2>/dev/null)
    log "Oyun veritabaninda $NT tablo (account + player)"
    [ "${NT:-0}" -ge 10 ] || fail "Oyun veritabani bulunamadi ya da eksik (account+player: ${NT:-0} tablo). MySQL yedeginizi (mysql.tar.gz veya .sql) de yukleyin"
    for d in account player common log hotbackup; do mysql -e "CREATE DATABASE IF NOT EXISTS \`$d\`" >/dev/null 2>&1; done
else
pct 62 "Temiz veritabani dokumu yukleniyor (account, player, common, log)"
mysql --default-character-set=latin1 < "$P/sql/mekan2_temiz.sql" > "$D/sql_yukle.log" 2>&1 \
    || fail "SQL dokumu yuklenemedi: $(tail -n 3 "$D/sql_yukle.log" | tr '\n' ' ' | cut -c1-300)"
NT=$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema IN ('account','player','common','log')" 2>/dev/null)
log "SQL yuklendi: $NT tablo"
[ "${NT:-0}" -ge 100 ] || fail "SQL dokumu eksik yuklendi (yalniz $NT tablo bulundu)"
fi

pct 70 "Oyun MySQL kullanicisi olusturuluyor (GRANT ALL PRIVILEGES)"
MYU=mt2
if [ -s "$D/mysql_sifre" ]; then
    MYP=$(cat "$D/mysql_sifre")
else
    MYP=$(head -c 400 /dev/urandom | LC_ALL=C tr -dc 'A-Za-z0-9' | head -c 20)
    [ ${#MYP} -ge 16 ] || MYP="M2$(date +%s)Kx$$"
    ( umask 077; echo "$MYP" > "$D/mysql_sifre" )
fi
SQ="$D/kullanici.sql"
( umask 077
  : > "$SQ"
  for H in localhost '%'; do
      echo "CREATE USER IF NOT EXISTS '$MYU'@'$H' IDENTIFIED BY '$MYP';" >> "$SQ"
      if mysql --version 2>&1 | grep -qi mariadb; then
          echo "ALTER USER '$MYU'@'$H' IDENTIFIED BY '$MYP';" >> "$SQ"
      else
          echo "ALTER USER '$MYU'@'$H' IDENTIFIED WITH mysql_native_password BY '$MYP';" >> "$SQ"
      fi
      for DB in account player common log hotbackup; do
          echo "GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$MYU'@'$H';" >> "$SQ"
      done
  done
  echo "FLUSH PRIVILEGES;" >> "$SQ" )
if ! mysql < "$SQ" >> "$LOGF" 2>&1; then
    # eski MySQL (5.x): CREATE USER IF NOT EXISTS / ALTER USER yok -> GRANT ... IDENTIFIED BY
    ( umask 077; : > "$SQ"
      for H in localhost '%'; do
          for DB in account player common log hotbackup; do
              echo "GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$MYU'@'$H' IDENTIFIED BY '$MYP';" >> "$SQ"
          done
      done
      echo "FLUSH PRIVILEGES;" >> "$SQ" )
    mysql < "$SQ" >> "$LOGF" 2>&1 || { rm -f "$SQ"; fail "MySQL kullanicisi yetkilendirilemedi (GRANT hatasi)"; }
fi
rm -f "$SQ"
# root: eski sifreyi bilmeden yeni sifre ata (MariaDB'de unix_socket girisi korunur; hata olursa kurulumu durdurmaz)
RQ="$D/root.sql"
( umask 077; : > "$RQ"
  if mysql --version 2>&1 | grep -qi mariadb; then
      echo "ALTER USER 'root'@'localhost' IDENTIFIED VIA unix_socket OR mysql_native_password USING PASSWORD('$MYP');" >> "$RQ"
  else
      echo "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY '$MYP';" >> "$RQ"
  fi
  echo "FLUSH PRIVILEGES;" >> "$RQ" )
if mysql < "$RQ" >> "$LOGF" 2>&1; then log "MySQL root kullanicisina yeni sifre atandi (yerel soket girisi korundu)"; else log "UYARI: root sifresi atanamadi (onemli degil, oyun kullanicisi hazir)"; fi
rm -f "$RQ"
MYSQL_PWD="$MYP" mysql -u "$MYU" -h 127.0.0.1 -e "SELECT COUNT(*) FROM player.player" >> "$LOGF" 2>&1 \
    || fail "Oyun MySQL kullanicisi ($MYU) TCP uzerinden giris yapamiyor"
MYSQL_PWD="$MYP" mysql -u "$MYU" -e "SELECT 1" >/dev/null 2>&1 || log "UYARI: $MYU yerel soket uzerinden giris yapamadi (/tmp/mysql.sock)"
log "Oyun MySQL kullanicisi hazir: $MYU (localhost ve %)"

# ------------------------------------------------------------------ 9) CONFIG: SQL sifresi + IP
pct 76 "CONFIG dosyalarindaki SQL sifresi ve IP adresleri guncelleniyor"
FL="$D/config_liste.txt"
find "$GAME" -maxdepth 3 -type f -size -300k \( -name CONFIG -o -name conf.txt \) ! -path "$GAME/share/*" ! -path "$GAME/panel_*" > "$FL" 2>/dev/null
NF=$(wc -l < "$FL" | tr -d ' ')
# eski sifre ne olursa olsun, $MYU kullanicisinin gectigi her SQL satirina yeni sifre yazilir
#   CONFIG     : PLAYER_SQL: host KULLANICI SIFRE veritabani
#   db/conf.txt: SQL_PLAYER = "host veritabani KULLANICI SIFRE port"
while read -r f; do
    [ -f "$f" ] || continue
    # arsiv modunda (baska files) kullanici adi farkli olabilir: yerel sunucuya giden TUM SQL satirlari mt2 + yeni sifreye cekilir
    M2U="$MYU" M2P="$MYP" M2A="$ARSIV" M2IP="$IP" awk '
      function yerel(h) { gsub(/"/, "", h); return (h == "localhost" || h == "127.0.0.1" || h == ENVIRON["M2IP"] || h == "0.0.0.0") }
      $1 ~ /_SQL:$/ && ($3 == ENVIRON["M2U"] || (ENVIRON["M2A"] == "1" && yerel($2))) { $3 = ENVIRON["M2U"]; $4 = ENVIRON["M2P"] }
      $1 ~ /^SQL_/ && $2 == "=" && ($5 == ENVIRON["M2U"] || (ENVIRON["M2A"] == "1" && yerel($3))) { $5 = ENVIRON["M2U"]; $6 = ENVIRON["M2P"] }
      { print }' "$f" > "$D/w0" && [ -s "$D/w0" ] && cat "$D/w0" > "$f"
done < "$FL"
rm -f "$D/w0"
# dogrulama: dosyalarda TEK sifre olmali ve o da veritabanindaki sifre olmali, yoksa oyun "yanlis sifre" der
DOSYA_P=$(while read -r f; do tr -d '\r"' < "$f" | awk -v u="$MYU" '$1 ~ /_SQL:$/ && $3 == u {print $4} $1 ~ /^SQL_/ && $5 == u {print $6}'; done < "$FL" | sort -u)
[ "$DOSYA_P" = "$MYP" ] || fail "CONFIG/conf.txt dosyalarindaki $MYU sifresi veritabaniyla ayni degil"
log "SQL sifresi dogrulandi: oyun dosyalari ve veritabani ayni"
# eski IP'leri bul ve yeni VDS IP'siyle degistir (BIND_IP / PUBLIC_IP / PROXY_IP satirlari + bulunan eski adresler)
AW="$D/ip.awk"
cat > "$AW" <<'M2_AWK'
function skip(v) { return (v == "0.0.0.0" || v == "127.0.0.1" || v == "localhost" || v == "::1" || v == NEW) }
{
  if (match($0, /^[ \t]*(BIND_IP|PUBLIC_IP|PROXY_IP)[ \t]*[:=]?[ \t]*/)) {
    pre = substr($0, 1, RLENGTH); rest = substr($0, RLENGTH + 1)
    if (match(rest, /^[^ \t\r]+/)) {
      v = substr(rest, RSTART, RLENGTH); tail = substr(rest, RLENGTH + 1)
      if (!skip(v)) { if (MODE == "list") { print v } else { print pre NEW tail; next } }
    }
  }
  if (MODE != "list") print
}
M2_AWK
OLDS=$(while read -r f; do awk -v MODE=list -v NEW="$IP" -f "$AW" "$f"; done < "$FL" | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | sort -u)
CH=0
while read -r f; do
    awk -v MODE=write -v NEW="$IP" -f "$AW" "$f" > "$D/w1"
    for o in $OLDS; do
        oe=$(echo "$o" | sed 's/\./\\./g')
        sed -E "s/(^|[^0-9A-Za-z.])$oe(\$|[^0-9A-Za-z.])/\1$IP\2/g" "$D/w1" > "$D/w2" && cp "$D/w2" "$D/w1"
    done
    if ! cmp -s "$f" "$D/w1"; then cat "$D/w1" > "$f" && CH=$((CH+1)); fi
done < "$FL"
rm -f "$D/w1" "$D/w2" "$AW" "$FL"
log "$NF CONFIG dosyasi tarandi, $CH dosyada IP degisti (eski IP: ${OLDS:-yok}) -> $IP"

# adminpage_ip: panelin (hosting) IP'si. Ozel agdaki eski adresler (ornegin 203.0.113.107) cikarilir; VDS IP'si ve panel IP'si yazilir
SSHC=${SSH_CLIENT%% *}
case "$SSHC" in [0-9]*.[0-9]*.[0-9]*.[0-9]*) : ;; *) SSHC="" ;; esac
API="$D/adminip.awk"
cat > "$API" <<'M2_AWK2'
function priv(v) { return (v ~ /^10\./ || v ~ /^192\.168\./ || v ~ /^172\.(1[6-9]|2[0-9]|3[01])\./ || v ~ /^127\./) }
function add(v) { if (v != "" && !(v in seen)) { seen[v] = 1; out = (out == "" ? v : out " " v) } }
{
  if (tolower($0) ~ /^[ 	]*adminpage_ip[ 	]*[:=]/) {
    n = split($0, a, /[ 	:=]+/); out = ""; delete seen
    add(VDS); add(PANEL); add(SSHC)
    for (i = 2; i <= n; i++) { if (a[i] ~ /^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$/ && !priv(a[i])) add(a[i]) }
    print "adminpage_ip: " out; next
  }
  print
}
M2_AWK2
NA=0
if [ -n "$PANELIP" ] || [ -n "$SSHC" ]; then
    for f in $(find "$GAME" -maxdepth 3 -type f -name CONFIG ! -path "$GAME/share/*" ! -path "$GAME/panel_*"); do
        grep -qi '^[[:space:]]*adminpage_ip' "$f" || continue
        awk -v VDS="$IP" -v PANEL="$PANELIP" -v SSHC="$SSHC" -f "$API" "$f" > "$D/w3" && [ -s "$D/w3" ] && cat "$D/w3" > "$f" && NA=$((NA+1))
    done
fi
rm -f "$API" "$D/w3"
log "adminpage_ip guncellendi ($NA CONFIG): VDS $IP, panel ${PANELIP:-?}, SSH istemcisi ${SSHC:-?}"

# ------------------------------------------------------------------ 9b) Source (kaynak kod) kurulumu ve derleme hazirligi (istege bagli)
SRC_DIR=""; SRC_GAME=""; SRC_DB=""; DERLEME="atlandi"
if [ -n "$SOURCEA" ]; then
    pct 79 "Kaynak kod (source) arsivi aciliyor ve yerlestiriliyor"
    SA="$PA/source"; rm -rf "$SA"; mkdir -p "$SA"
    tar -xpf "$SOURCEA" -C "$SA" >> "$LOGF" 2>&1 || unzip -q -o "$SOURCEA" -d "$SA" >> "$LOGF" 2>&1 || fail "Source arsivi acilamadi (.tar.gz / .tgz / .zip olmali)"
    GS=$(find "$SA" -maxdepth 8 -type d -path '*/game/src' 2>/dev/null | awk '{print length, $0}' | sort -n | head -n 1 | cut -d' ' -f2-)
    if [ -z "$GS" ]; then
        log "UYARI: source arsivinde game/src klasoru bulunamadi; kaynak kod kurulmadi"
    else
        SK=$(dirname "$(dirname "$GS")")
        SREL=${SK#$SA}; SREL=${SREL#/}
        case "$SREL" in
            usr/src|usr/src/*) SRC_DIR="/$SREL" ;;
            *)
                if [ ! -d /usr/src ] || [ -z "$(ls -A /usr/src 2>/dev/null)" ]; then SRC_DIR=/usr/src
                elif [ -d /usr/src/game/src ]; then SRC_DIR=/usr/src
                elif [ -d /usr/src/sys ]; then SRC_DIR=/usr/src/mekan2_src      # FreeBSD sistem kaynagi korunur
                else SRC_DIR="/usr/src/$(basename "$SK" | tr -cd 'A-Za-z0-9_.-')"; [ "$SRC_DIR" = /usr/src/ ] && SRC_DIR=/usr/src/Server
                fi ;;
        esac
        if [ -d "$SRC_DIR" ] && [ -n "$(ls -A "$SRC_DIR" 2>/dev/null)" ]; then
            mkdir -p "$YB"; mv "$SRC_DIR" "$YB/src_eski" && log "Mevcut $SRC_DIR yedege alindi: $YB/src_eski"
        fi
        mkdir -p "$(dirname "$SRC_DIR")"
        mv "$SK" "$SRC_DIR" || fail "Kaynak kod $SRC_DIR altina tasinamadi"
        SRC_GAME="$SRC_DIR/game/src"; [ -d "$SRC_DIR/db/src" ] && SRC_DB="$SRC_DIR/db/src"
        log "Kaynak kod yerlestirildi: $SRC_DIR (game/src${SRC_DB:+, db/src})"
        if [ "$DERLE" = 1 ]; then
            # Agir derleyici paketleri (gcc, boost, llvm) YALNIZ "Source Kur & Derle" secildiyse indirilir
            pct 80 "Derleme paketleri kuruluyor (gmake, gcc, boost, cryptopp, devil, mysql istemcisi)"
            for pk in gmake gcc boost-all cryptopp devil; do
                pkg info -e "$pk" >/dev/null 2>&1 && continue
                pkg_kur "$pk" && log "Derleme paketi kuruldu: $pk" || log "UYARI: derleme paketi kurulamadi: $pk"
            done
            [ -e /usr/local/lib/mysql/libmysqlclient.so ] || pkg_kur mariadb1011-client >/dev/null 2>&1
            command -v llvm-config >/dev/null 2>&1 || command -v clang >/dev/null 2>&1 || pkg_kur llvm >/dev/null 2>&1
        else
            log "Source Kur & Derle secilmedi: agir derleyici paketleri (gcc, boost, llvm) indirilmedi"
        fi
        if [ "$DERLE" = 1 ]; then
            pct 81 "Ilk derleme testi yapiliyor (db/src, en fazla 25 dk)"
            DD="${SRC_DB:-$SRC_GAME}"
            MK=gmake; command -v gmake >/dev/null 2>&1 || MK=make
            NCPU=$(sysctl -n hw.ncpu 2>/dev/null || echo 1)
            if ( cd "$DD" && timeout 1500 $MK -j"$NCPU" ) > "$D/derleme_testi.log" 2>&1; then DERLEME="basarili"; log "Derleme testi BASARILI ($DD)"
            else DERLEME="basarisiz"; log "UYARI: derleme testi basarisiz ($DD): $(tail -n 3 "$D/derleme_testi.log" | tr '\n' ' ' | cut -c1-300)"; fi
        else
            DERLEME="istenmedi"
        fi
    fi
fi

# ------------------------------------------------------------------ 10) Kontrol API + 8080 tuneli
pct 82 "Kontrol API ve 8080 HTTP tuneli kuruluyor"
SETUP="$P/control/setup_vds.sh"
[ -f "$SETUP" ] || fail "Pakette setup_vds.sh yok"
AO="$D/api.out"
if [ -n "$ALLOW" ]; then
    sh "$SETUP" --tunnel --ip "$IP" --game-dir "$GAME" --allow "$ALLOW" > "$AO" 2>&1
else
    sh "$SETUP" --tunnel --ip "$IP" --game-dir "$GAME" > "$AO" 2>&1
fi
sed 's/\(PANEL_RESULT_TOKEN=\).*/\1***/' "$AO" | tail -n 25 >> "$LOGF"
TOK=$(sed -n 's/^PANEL_RESULT_TOKEN=//p' "$AO" | head -n 1)
[ -n "$TOK" ] || fail "Kontrol API kurulamadi: $(tail -n 4 "$AO" | sed 's/token=[^& ]*/token=***/' | tr '\n' ' ' | cut -c1-300)"
rm -f "$AO"
if sockstat -4l 2>/dev/null | grep -q ':8080 '; then log "8080 portu dinleniyor"; else log "UYARI: 8080 portu dinlenmiyor"; fi
# FreeBSD Terminal servisi (19502): kontrol API ile birlikte otomatik acilir (control.conf TERMINAL=1)
TI=0
while [ $TI -lt 10 ]; do
    sockstat -4l 2>/dev/null | grep -q ':19502 ' && break
    TI=$((TI + 1)); sleep 1
done
if ! m2_dinliyor 19502; then
    log "19502 dinlenmiyor: panel_terminal.py dogrudan baslatiliyor"
    m2_term_garanti "$GAME" 19502 || true
fi
if m2_dinliyor 19502; then log "19502 portu dinleniyor (FreeBSD Terminal)"; else log "UYARI: 19502 (FreeBSD Terminal) dinlenmiyor (kurulum devam ediyor; /var/log/panel_terminal.log)"; fi
# Ic guvenlik duvari (pf/ipfw aktifse): 19502, 8080, 3306 ve oyun portlari icin izin kurali
m2_fw_ac 19502 8080 3306 $(m2_oyun_portlari "$GAME") || true

# ------------------------------------------------------------------ 10b) Mob drop canli senkron servisi
# Panel "Canavar > Drop" islemleri DB'ye yazilir; bu servis mob_drop_item.txt dosyasini uretir (yoksa VDS'te drop eklenmez)
if [ -s "$D/kur_drop_sync.sh" ]; then
    pct 86 "Mob drop senkron servisi (panel_drop_sync) kuruluyor"
    DSO=$(sh "$D/kur_drop_sync.sh" --user "$MYU" --pass "$MYP" 2>&1)
    log "drop-sync: $(echo "$DSO" | tr '
' ' ' | cut -c1-300)"
    case "$DSO" in *HATA*) log "UYARI: panel_drop_sync kurulamadi; drop ekleme calismaz. VDS'te: sh $D/kur_drop_sync.sh" ;; esac
else
    log "UYARI: kur_drop_sync.sh yuklenmemis, mob drop senkron servisi kurulmadi"
fi

# ------------------------------------------------------------------ 11) Oyunu baslat
pct 90 "Oyun kanallari baslatiliyor (db, auth, kanallar)"
start_dir() {
    # run.sh yoksa (baska files duzeni) calistirilabilir dosya (db / game) dogrudan baslatilir
    if [ -f "$GAME/$1/run.sh" ]; then
        ( cd "$GAME/$1" && TERM=${TERM:-xterm} nohup sh run.sh > /dev/null 2>&1 < /dev/null & )
    elif [ -x "$GAME/$1/db" ] && [ "$(basename "$1")" = db ]; then
        ( cd "$GAME/$1" && nohup ./db > /dev/null 2>&1 < /dev/null & )
    elif [ -x "$GAME/$1/game" ]; then
        ( cd "$GAME/$1" && nohup ./game > /dev/null 2>&1 < /dev/null & )
    fi
}
# CONFIG taramasiyla cekirdek dizinleri (sabit channel1/game99 adlarina bagli kalmadan): auth | ch1 | ch99
cfg_dir() {
    find "$GAME" -maxdepth 3 -type f -name CONFIG ! -path "$GAME/share/*" ! -path "$GAME/panel_*" 2>/dev/null | sort | while read -r f; do
        K=$(awk -F: '/^[ \t]*CHANNEL[ \t]*:/{gsub(/[ \t\r]/,"",$2); print $2; exit}' "$f")
        if grep -qi '^[[:space:]]*AUTH_SERVER' "$f"; then [ "$1" = auth ] && dirname "$f"
        elif [ "$1" = ch1 ] && [ "$K" = 1 ]; then dirname "$f"
        elif [ "$1" = ch99 ] && [ "$K" = 99 ]; then dirname "$f"
        fi
    done
}
# Acilan paket klasoru artik gerekmez: disk onbellegini ve yeri bosaltir (bellek baskisini azaltir)
rm -rf "$PA"
# Bellek koruma: FreeBSD bellek bitince oyun core'larini oldurur (failed to reclaim memory). Kullanilabilir bellek (bos+pasif+bos swap) MB
mem_mb() {
    PS=$(sysctl -n hw.pagesize 2>/dev/null); FP=$(sysctl -n vm.stats.vm.v_free_count 2>/dev/null); IP2=$(sysctl -n vm.stats.vm.v_inactive_count 2>/dev/null)
    SW=$(swapinfo -k 2>/dev/null | awk 'NR>1{a+=$4} END{print int(a/1024)}')
    echo $(( (${FP:-0} + ${IP2:-0}) * ${PS:-4096} / 1048576 + ${SW:-0} ))
}
NSKIP=0
start_core() {
    # $1 = dizin; en az 400 MB kullanilabilir bellek olana dek (en fazla 60 sn) bekler, yetmezse BASLATMAZ
    [ -f "$GAME/$1/run.sh" ] || [ -x "$GAME/$1/game" ] || return 0
    w=0; while [ "$(mem_mb)" -lt 400 ] && [ $w -lt 30 ]; do sleep 2; w=$((w+1)); done
    if [ "$(mem_mb)" -lt 400 ]; then
        log "UYARI: bellek yetersiz ($(mem_mb) MB kullanilabilir), $1 BASLATILMADI (panelden sonra baslatin ya da VDS RAM/swap arttirin)"
        NSKIP=$((NSKIP+1)); return 0
    fi
    start_dir "$1"
}
log "Bellek (baslatma oncesi): $(mem_mb) MB kullanilabilir, toplam RAM $(( $(sysctl -n hw.physmem 2>/dev/null || echo 0) / 1048576 )) MB"
start_dir db; sleep 5
for a in $(cfg_dir auth); do start_dir "${a#$GAME/}"; done; sleep 3
# Ilk kurulumda YALNIZ ch1 + game99 acilir (db + auth + 1. kanal cekirdekleri + 99); diger kanallar panelden istenince baslatilir
for c in $(cfg_dir ch1) $(cfg_dir ch99); do
    start_core "${c#$GAME/}"; sleep 4
done
[ "$NSKIP" -eq 0 ] || log "UYARI: $NSKIP core bellek yetersizligi nedeniyle baslatilmadi"
sleep 6
NP=$(pgrep -x game 2>/dev/null | wc -l | tr -d ' ')
ND=$(pgrep -x db 2>/dev/null | wc -l | tr -d ' ')
log "Calisan surecler: db=$ND game=$NP (ilk kurulumda yalniz ch1 + game99 baslatilir)"
[ "$ND" -ge 1 ] || log "UYARI: db sureci calismiyor ($GAME/db/syserr dosyasina bakin)"

# ------------------------------------------------------------------ 12) Sonuc
pct 97 "Sonuclar yaziliyor ve gecici dosyalar temizleniyor"
(
  umask 077
  {
    echo "PANEL_RESULT_IP=$IP"
    echo "PANEL_RESULT_PORT=8080"
    echo "PANEL_RESULT_TOKEN=$TOK"
    echo "PANEL_RESULT_MYSQL_USER=$MYU"
    echo "PANEL_RESULT_MYSQL_PASS=$MYP"
    echo "PANEL_RESULT_ADMINPAGE_IP=$PANELIP"
    echo "PANEL_RESULT_GAMEDIR=$GAME"
    echo "PANEL_RESULT_SUREC_DB=$ND"
    echo "PANEL_RESULT_SUREC_GAME=$NP"
    echo "PANEL_RESULT_YEDEK=$([ -d "$YB" ] && echo "$YB")"
    echo "PANEL_RESULT_EKSIK_LIB=$(echo $MISS)"
    echo "PANEL_RESULT_SRC_DIR=$SRC_DIR"
    echo "PANEL_RESULT_SRC_GAME=$SRC_GAME"
    echo "PANEL_RESULT_SRC_DB=$SRC_DB"
    echo "PANEL_RESULT_DERLEME=$DERLEME"
    echo "PANEL_RESULT_MYSQL_TUR=${MYSQL_TUR:-paket}"
  } > "$D/sonuc.txt"
)
rm -rf "$PA"
rm -f "$D/.oyun_kuruldu"
rm -f "$PAKET"
# arsiv modu: yuklenen arsivler kuruldu, diskte yer kaplamasin
[ "$ARSIV" = 1 ] && rm -f "$GAMEA" "$MYSQLA" "$SOURCEA"
log "==== Kurulum tamamlandi ===="
echo "OK|Kurulum tamamlandi" > "$D/bitti.txt"
pct 100 "Kurulum tamamlandi"
exit 0
