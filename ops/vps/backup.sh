#!/bin/sh
# Snapshot an immutable, isolated export into an existing private off-host mount.
set -eu
umask 077
source_dir=$(realpath -e "${SNAPSHOT:?immutable export required}")
destination=$(realpath -e "${BACKUP_MOUNT:?private mount required}")
mountpoint -q "$destination"
test "$(findmnt -no SOURCE -T "$destination")" = "${EXPECTED_SOURCE:?mount identity required}"
test "$source_dir" != /
test -d "$source_dir"
case "$destination/" in "$source_dir/"*) exit 1 ;; esac
certificate=$(realpath -e "${CERTIFICATE:?public recipient certificate required}")
fingerprint=$(openssl x509 -in "$certificate" -noout -fingerprint -sha256)
test "${fingerprint#*=}" = "${RECIPIENT:?verified SHA256 certificate fingerprint required}"
openssl x509 -in "$certificate" -noout -checkend 86400
test -n "$(find "$source_dir" -type f -print -quit)"
work=$(mktemp -d "$destination/sc-web-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXXXX")
# An incomplete archive never receives a completion marker.
bash -o pipefail -c 'tar -C "$1" -cf - . | openssl cms -encrypt -binary -stream -aes-256-gcm -outform DER -out "$3" "$2"' \
    backup "$source_dir" "$certificate" "$work/site.cms"
cd "$work"
sha256sum site.cms > SHA256SUMS.partial
mv SHA256SUMS.partial SHA256SUMS
printf '%s\n' "$work"
