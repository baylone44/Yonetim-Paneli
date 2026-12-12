#!/bin/sh
# Panelden inen tring.lua dosyasini FreeBSD quest yollarina koyar.
# Kullanim: sh FREEBSD_TRING.sh /path/to/tring.lua
# Not: dosya adi tring.lua, quest adi "servis" (quest servis begin)

set -e
SRC="${1:-./tring.lua}"
QROOT="/usr/main/srv1/share/locale/germany/quest"

if [ ! -f "$SRC" ]; then
  echo "Dosya yok: $SRC"
  echo "Ornek: sh FREEBSD_TRING.sh /tmp/tring.lua"
  exit 1
fi

if [ ! -d "$QROOT" ]; then
  echo "Quest root yok: $QROOT"
  exit 1
fi

cp -f "$QROOT/pre_qc/tring.lua" "$QROOT/pre_qc/tring.lua.bak.$(date +%Y%m%d%H%M%S)" 2>/dev/null || true
cp -f "$SRC" "$QROOT/pre_qc/tring.lua"
cp -f "$SRC" "$QROOT/collection/item/tring.lua"
chmod 644 "$QROOT/pre_qc/tring.lua" "$QROOT/collection/item/tring.lua"

echo "Yazildi:"
echo "  $QROOT/pre_qc/tring.lua"
echo "  $QROOT/collection/item/tring.lua"
grep -n "quest servis\|70058\|when .*use" "$QROOT/pre_qc/tring.lua" | head

cd "$QROOT"
if [ -x ./qc ]; then
  ./qc pre_qc/tring.lua || ./qc collection/item/tring.lua || true
elif [ -x ./make.sh ]; then
  ./make.sh || true
else
  echo "qc yok — elle derle"
fi

echo ""
echo "Oyunda: /reload q"
echo "Sonra 70058 yuzugu kullan (quest adi: servis)."
