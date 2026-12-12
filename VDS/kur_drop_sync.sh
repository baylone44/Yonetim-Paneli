#!/bin/sh
#
# Mob/ortak drop canli senkron servisi (panel_drop_sync) kurulumu (SAF /bin/sh)
#   sh kur_drop_sync.sh [--user MYSQL_KULLANICI --pass MYSQL_SIFRE]
# Panelde "Canavar > Drop" ekle/duzenle/sil -> DB drop_default -> bu servis mob_drop_item.txt dosyasini uretir.
# Ayni klasorde bulunmali: panel_drop_sync.py, sql_drop_to_txt.py, panel_drop_sync.rc
# Kullanici/sifre verilmezse /usr/game/db/conf.txt icindeki SQL_PLAYER satirindan okunur. Tekrar calistirilabilir.
# NOT: mob_drop_item.txt'ye bu betik DOKUNMAZ (paketteki dosya korunur); servis yalniz panel bayrak koyunca yazar.

GAME=/usr/game
DIR=$(cd "$(dirname "$0")" && pwd)
U=""; P=""
while [ $# -gt 0 ]; do
    case "$1" in
        --user) U="$2"; shift 2 ;;
        --pass) P="$2"; shift 2 ;;
        *) echo "Bilinmeyen secenek: $1"; exit 1 ;;
    esac
done
say() { echo "[drop-sync] $*"; }
bad() { echo "HATA: $*"; exit 1; }

[ "$(id -u)" -eq 0 ] || bad "root olarak calistirilmali"
for f in panel_drop_sync.py sql_drop_to_txt.py panel_drop_sync.rc; do
    [ -s "$DIR/$f" ] || bad "$DIR/$f bulunamadi"
done
[ -d "$GAME/share/locale/turkey" ] || bad "$GAME/share/locale/turkey yok (oyun dosyalari kurulu mu?)"

if [ -z "$U" ] || [ -z "$P" ]; then
    L=$(grep -E '^[[:space:]]*SQL_PLAYER' "$GAME/db/conf.txt" 2>/dev/null | head -n 1 | tr -d '"')
    U=$(echo "$L" | awk '{print $5}'); P=$(echo "$L" | awk '{print $6}')
fi
[ -n "$U" ] && [ -n "$P" ] || bad "MySQL kullanicisi/sifresi bulunamadi ($GAME/db/conf.txt SQL_PLAYER satiri)"

PY=$(command -v python3 || command -v python3.11 || command -v python3.9 || command -v python3.10)
if [ -z "$PY" ]; then
    env ASSUME_ALWAYS_YES=yes pkg install -y python3 >/dev/null 2>&1
    PY=$(command -v python3)
fi
[ -n "$PY" ] || bad "python3 bulunamadi ve kurulamadi"
command -v mysql >/dev/null 2>&1 || bad "mysql istemcisi bulunamadi"

mkdir -p "$GAME/panel_sync"
cp "$DIR/panel_drop_sync.py" "$DIR/sql_drop_to_txt.py" "$GAME/panel_sync/" && chmod 755 "$GAME/panel_sync/panel_drop_sync.py" "$GAME/panel_sync/sql_drop_to_txt.py" || bad "dosyalar $GAME/panel_sync altina kopyalanamadi"
( umask 077
  {
    echo "MYSQL_HOST=127.0.0.1"
    echo "MYSQL_USER=$U"
    echo "MYSQL_PASS=$P"
    echo "MYSQL_DB=player"
    echo "DROP_LOCALE_DIR=$GAME/share/locale/turkey"
    echo "DROP_EXPORTER=$GAME/panel_sync/sql_drop_to_txt.py"
    echo "DROP_INTERVAL=2"
    echo "PATH=/sbin:/bin:/usr/sbin:/usr/bin:/usr/local/sbin:/usr/local/bin"
  } > "$GAME/panel_sync/panel_drop_sync.env" )
chmod 600 "$GAME/panel_sync/panel_drop_sync.env"

cp "$DIR/panel_drop_sync.rc" /usr/local/etc/rc.d/panel_drop_sync && chmod 555 /usr/local/etc/rc.d/panel_drop_sync || bad "rc betigi kurulamadi"
sysrc panel_drop_sync_enable=YES >/dev/null
sysrc panel_drop_sync_python="$PY" >/dev/null

# bayrak tablosunu servis olusturur; DB baglantisini once dene (yanlis sifre ise servis sessizce dongude kalir)
MYSQL_PWD="$P" mysql -h 127.0.0.1 -u "$U" player -e "SELECT COUNT(*) FROM drop_default" >/dev/null 2>&1 || bad "MySQL kullanicisi ($U) player.drop_default tablosuna erisemiyor (SQL dokumu yuklendi mi?)"

service panel_drop_sync onestop >/dev/null 2>&1
rm -f /var/run/panel_drop_sync.pid
LOGF=/var/log/panel_drop_sync.log
L0=$(wc -l < "$LOGF" 2>/dev/null | tr -d ' '); L0=${L0:-0}
service panel_drop_sync onestart >/dev/null 2>&1
sleep 6
NEWLOG=$(tail -n +$((L0 + 1)) "$LOGF" 2>/dev/null)
if ! pgrep -f "$GAME/panel_sync/panel_drop_sync.py" >/dev/null 2>&1; then
    echo "HATA: panel_drop_sync baslamadi: $(tail -n 5 /var/log/panel_drop_sync.out "$LOGF" 2>/dev/null | tr '\n' ' ' | cut -c1-400)"
    exit 1
fi
# surec ayakta olsa bile ensure_flag/flag_get hatasi veriyorsa (ornegin mysql bulunamadi) servis ise yaramaz
if echo "$NEWLOG" | grep -qE 'ensure_flag:|flag_get:|FATAL|ERROR'; then
    echo "HATA: panel_drop_sync calisiyor ama hata veriyor: $(echo "$NEWLOG" | tail -n 4 | tr '\n' ' ' | cut -c1-400)"
    exit 1
fi
MYSQL_PWD="$P" mysql -h 127.0.0.1 -u "$U" player -N -e "SELECT reload_drop FROM panel_reload_flag WHERE id=1" >/dev/null 2>&1 || { echo "HATA: panel_reload_flag tablosu olusmadi (servis DB'ye yazamiyor)"; exit 1; }
say "panel_drop_sync calisiyor ve DB bayrak tablosu hazir (python: $PY, kullanici: $U)"
exit 0
