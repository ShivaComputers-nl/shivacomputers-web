#!/bin/bash
set -euo pipefail
umask 077
t=$(mktemp -d)
trap 'rm -rf -- "$t"' EXIT
export SNAPSHOT="$t/source" BACKUP_MOUNT=/dev/shm
mkdir "$SNAPSHOT"
export EXPECTED_SOURCE
EXPECTED_SOURCE=$(findmnt -no SOURCE -T "$BACKUP_MOUNT")
test "$(findmnt -no FSTYPE -T "$BACKUP_MOUNT" | sort -u)" = tmpfs
export CERTIFICATE=$t/public.pem
echo synthetic > "$SNAPSHOT/fixture"
openssl req -x509 -newkey rsa:2048 -nodes -days 3 -subj /CN=fixture -keyout "$t/private" -out "$CERTIFICATE" 2>/dev/null
export RECIPIENT
RECIPIENT=$(openssl x509 -in "$CERTIFICATE" -noout -fingerprint -sha256|cut -d= -f2)
if RECIPIENT=INVALID sh ops/vps/backup.sh;then exit 2;fi
if EXPECTED_SOURCE=wrong sh ops/vps/backup.sh;then exit 3;fi
sh ops/vps/backup.sh > "$t/result"
d=$(tail -1 "$t/result")
[[ "$d" == /dev/shm/sc-web-* ]] && test -d "$d" || exit 1
cd "$d"
sha256sum -c SHA256SUMS
openssl cms -decrypt -binary -inform DER -in site.cms -recip "$CERTIFICATE" -inkey "$t/private" -out "$t/recovered.tar"
tar -xOf "$t/recovered.tar" ./fixture |cmp - "$SNAPSHOT/fixture"
echo RESTORE_PASS
head -c -20 site.cms > "$t/truncated"
if openssl cms -decrypt -binary -inform DER -in "$t/truncated" -recip "$CERTIFICATE" -inkey "$t/private" -out /dev/null 2>/dev/null;then exit 4;fi
echo TRUNCATED_REJECTED
rm -f site.cms SHA256SUMS "$t/private"
rmdir "$d"
