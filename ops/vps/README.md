# Website operations • 16 December 2026

## Current repair-only release planning — 21 December 2026

The existing live release is distinct from this offline redesign candidate, and the 16 December migration evidence below is kept intact. Main source base for the review snapshot was `3b199f1538f04a2383c474c163f91f1c09b67057`; develop was last observed as `6c7f972d1a2073429d8374e3c5a5bf535f811121`. Refresh both before integration; use the **exact accepted SHA** and immutable image identity for staging, not a fictional SHA or current production marker.

The previous VPS Dockerfile included `COPY data/ data/`, incompatible with the removed software/portfolio data directory in this candidate; repair the obsolete Dockerfile copy/ignore and local Compose mount inside approved scope, then verify from a clean tracked-files build. Do not keep retired application datasets merely to make a stale build pass. Archived portfolio images retained remotely pending SannaSoft confirmation are separate.

### Staging and release checklist (pending verification)

1. Build on a disposable Linux Docker host with PHP 8.5. Verify locked dependencies, package/image pins, Apache configuration and private runtime storage. Never attach live queue or credentials; file transport and `CONTENT_APPROVED=false` for rehearsal. Retain private localhost binding.
2. Verify exact revision marker, all 18 canonical URLs and special routes in [the repair route contract](../../docs/WEBSITE_SITEMAP.md), English/Dutch language switching, sitemap/robots, retired software 404s, legacy services redirect, help/hulp fallback, 405/404 behavior, private-path denial and relevant security headers. Verify synthetic contact token/validation, rate limits, file persistence and rollback readiness; no outbound test mail.
3. Before production, obtain exact accepted source/evidence, owner decision on content/indexing/privacy, verified SannaSoft mapping/legacy URL transition and independent release authorization. No automatic changes to mail, DNS, live storage, product sites, or PowerWeb rollback. The historical disabled PowerWeb workflow expects the former 32 routes and is not the VPS release mechanism; do not enable or dispatch it.
4. Save the previous image/config identity and backup/restore acceptance, release only in approved window, verify exact marker and same repair routes on apex/www, HTTPS, contact delivery under explicit synthetic live-mail authorization, and rollback if needed. No production success claim until independently observed.

Existing documented Docker rehearsal and host-check instructions below remain historical/operational references. Review them against the exact release environment and do not treat older results or the workflow as approval to deploy.

---

## What was verified

The public apex and www release markers both name shivacomputers-vps-reconcile-01.
The [cutover record](../../docs/STRATO-VPS-MIGRATION-2026-12-16.md) identifies
the original baseline, mail ownership, certificate management and rollback.
The PHP layout and English and Dutch translations in d67e6f8 reproduce the
three patched VPS checkout files after LF to CRLF conversion. The combined
SHA-256 below covers those files only. It does not attest the complete image.

    for f in src/Views/Layouts/main.php translations/en.php translations/nl.php
    do
        sed 's/$/\r/' "$f" | sha256sum | sed "s|  -|  $f|"
    done | sha256sum

Expected 20dc6f86bacf414271ed467e4e3b63adf63eef3fc646e650cd3b65a67b0af9de

One live Dutch submission was accepted and received in the configured mailbox.
It was in Trash at inspection. Establish why before counting inbox placement
as reliable. Do not retry real sends or change mailbox rules automatically.

## Rehearsal only

Production uses a layered Compose build (preview, mail, ready), loopback
127.0.0.1:18082, Caddy, a read-only web container with tmpfs, unless-stopped,
and the persistent contact queue at /var/lib/shiva-contact. The mail adapter
uses authenticated implicit TLS on smtp.strato.de port 465. Keep its credentials
and the private relay configuration outside Git and the build context.

This directory consolidates the build into a candidate for an isolated Docker
host. Use a fresh clone containing only tracked files. From the repository root:

    test -z "$(git status --porcelain)" || exit 1
    export REVISION=$(git rev-parse HEAD)
    docker compose -f ops/vps/compose.yaml config --quiet
    docker compose -f ops/vps/compose.yaml build
    docker compose -f ops/vps/compose.yaml up -d
    curl -fsS http://127.0.0.1:18083/release.txt
    curl -fsS http://127.0.0.1:18083/en
    curl -fsS http://127.0.0.1:18083/nl

The rehearsal uses its own volume and file delivery. Never attach the live
queue to a rehearsal. Confirm the Docker gateway before trusting forwarded
addresses. The Apache example contains the original gateway. The Caddy
example illustrates routing only. Preserve the active Caddy configuration.
Before release, pin base image digests and package versions, test PHP and
Apache, validate the separate read-only relay mount and queue ownership,
and check both languages, private storage denial, request throttling, mail
and rollback on an isolated host. Keep previous images and PowerWeb intact.
No production override or automatic deployment is included.

## Service checks

Run sh ops/vps/check.sh from an independent network with curl, GNU timeout and
OpenSSL. Set EXPECTED_REVISION only after deploying a SHA-only release marker.
The current legacy marker is multi-line. A daily external browser check is
scheduled at 08:00 Europe/Amsterdam. It does not replace host telemetry.
Confirm alerts on a synthetic incident before reliance. Monitor local free
space, memory, queue growth, CPU, service restarts and backup age separately.
An observed certificate replacement and an independent IPv6 test remain open.

## Encrypted recovery rehearsal

Use an immutable export prepared outside the public directory. Include the
contact queue, runtime configuration, a release manifest, and recovery material
under separate access controls. Exclude unrelated applications. Verify the
recipient certificate out of band and keep its private key off the server.
Export SNAPSHOT, BACKUP_MOUNT, EXPECTED_SOURCE (exact findmnt source),
CERTIFICATE (public PEM path), and RECIPIENT (colon-separated SHA-256
fingerprint). Use a dedicated authenticated private mount. Run
sh ops/vps/backup.sh on a trusted host with Bash, GNU tools and OpenSSL 3.
Only archives with a completed checksum file count. No automatic deletion.

On the recovery host, use a fresh private directory and a trusted snapshot:

    umask 077
    sha256sum -c SHA256SUMS || exit 1
    openssl cms -decrypt -binary -inform DER -in site.cms -recip "$CERTIFICATE" \
      -inkey "$PRIVATE_KEY" -out "$RECOVERY/site.tar" || exit 1

Inspect archive paths privately before extraction as an unprivileged user.
Compare restored data to an independently retained manifest. Test a disposable
instance with file delivery, then record recovery time and last recoverable
timestamp. A checksum alone cannot authenticate the source. Never replay queued
mail during a drill. Synthetic round-trip, truncated archive rejection, wrong
mount and wrong fingerprint tests passed. No live data was copied. Destination,
key custody, source export, schedule and off-host restoration are still open.
