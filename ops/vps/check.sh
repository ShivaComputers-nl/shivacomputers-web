#!/bin/sh
# Read-only external checks. Exit nonzero on any failure.
set -eu
fetch() {
    curl --proto '=https' -fsS --connect-timeout 5 --max-time 20 "$1"
}
for host in shivacomputers.nl www.shivacomputers.nl; do
    origin=https://$host
    marker=$(fetch "$origin/release.txt")
    test -n "$marker"
    if [ "$host" = shivacomputers.nl ]; then
        baseline=$marker
    fi
    test "$marker" = "$baseline"
    if [ -n "${EXPECTED_REVISION:-}" ]; then
        test "$marker" = "$EXPECTED_REVISION"
    fi
    for language in en nl; do
        page=$(fetch "$origin/$language")
        printf '%s' "$page" | grep -Fq 'href="https://boekhouding.shivacomputers.nl"'
        contact=$(fetch "$origin/$language/contact")
        printf '%s' "$contact" | grep -iq '<form'
    done
    timeout 15 openssl s_client -connect "$host:443" -servername "$host" \
        -verify_hostname "$host" -verify_return_error </dev/null 2>/dev/null |
        openssl x509 -noout -checkend 1814400
    echo "$host passed"
done
