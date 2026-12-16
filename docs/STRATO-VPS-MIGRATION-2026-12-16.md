# ShivaComputers.nl: PowerWeb to VPS migration

**Status:** Live on the STRATO VPS. Cutover verified on 16 December 2026 (CET). Automatic HTTPS certificate management enabled and verified the same morning.

> This is a handover, not permission to deploy or change production. Verify the current state before acting. The hosting configuration was applied on the server; it was not pushed to GitHub during this migration.

## What moved and what stayed

| Component | State after cutover |
| --- | --- |
| `shivacomputers.nl` and `www.shivacomputers.nl` | Public website runs on the STRATO VPS. Apex A and AAAA point to the VPS; the existing `www` CNAME still points to the apex. |
| Domain registration and DNS hosting | Remain with STRATO in the existing hosting arrangement. This was a change to the website address records, not a domain transfer. |
| Mailbox, forwarding and MX | Remain on STRATO PowerWeb, unchanged. The website sends contact enquiries through authenticated STRATO SMTP over TLS. |
| `boekhouding.shivacomputers.nl` | Still on PowerWeb. Its login link is present in both website languages. The application and its data were not moved. |
| PowerWeb website release | Retained as the rollback target. Do not remove it or cancel PowerWeb while retained services depend on it. |
| Other websites and services | No changes to SannaSoft, the `.org` project hub, Assist/Rescue/Remote infrastructure, or existing VPS services. |

## Production layout

- **Edge:** Caddy serves the two public hostnames on HTTP/HTTPS, redirects HTTP to HTTPS, and starts on boot. Caddy manages the public Let's Encrypt certificates and renews them automatically. Both newly managed certificates were verified from outside the VPS. The first pair expires on 16 March 2027; automatic renewal is configured, but a future renewal cycle was not observed on cutover day.
- **Application:** PHP 8.5 with Apache in a separate Docker Compose project behind Caddy. The backend is bound to loopback, not a public port. The production container is configured to restart automatically. Keep the existing private services and port allocations separate.
- **Contact:** PHP mail uses an authenticated SMTP relay. Private fallback storage persists separately from the container and is not served by the website. Check failed-delivery storage without printing customer data. A file in that storage is not proof of delivery.
- **Secrets:** TLS keys and mailbox credentials stay outside the Git repository and container image. Do not commit credentials, private configuration, mail contents, or production storage.

## Source and release identity

- Repository: [ShivaComputers-nl/shivacomputers-web](https://github.com/ShivaComputers-nl/shivacomputers-web).
- Tested source baseline: [`5ccd5810d9207457709d1a2fce65b6a7fe19dae0`](https://github.com/ShivaComputers-nl/shivacomputers-web/commit/5ccd5810d9207457709d1a2fce65b6a7fe19dae0).
- The deployed source is that baseline **plus a local three-file patch**, not the baseline commit alone. The patch restores the Bookkeeping login in `src/Views/Layouts/main.php`, `translations/en.php`, and `translations/nl.php`.
- Patch SHA-256: `a775a4a7eb84dc8517a2085eee363adb803d8231ccc4a4f665f399d878c6e058`.
- Release marker: `release=shivacomputers-vps-reconcile-01` at `/release.txt` on both public hostnames. The marker records the declared source baseline and patch hash; it is not a full-image integrity proof.
- The exact Git commit of the old PowerWeb release was not established. Treat the retained PowerWeb deployment, not a guessed Git revision, as the rollback baseline.
- **This report alone does not make the deployed release reproducible from Git.** Review and commit the exact patch and sanitized deployment definitions separately. Do not turn on deployment merely by adding this report.

## Verification at cutover

| Check | Result |
| --- | --- |
| Public names and HTTPS | Both names returned the VPS release marker and trusted HTTPS; HTTP redirected to HTTPS. |
| Application | `/en`, `/nl`, and `/nl/contact` returned 200. `/help` and `/hulp` redirected to the correct language of the support page. `/config/app.php` returned 404. |
| Contact delivery | One approved test submitted through the private VPS preview reached the intended Gmail inbox. No second email was sent. |
| DNS and retained dependencies | Public A/AAAA and `www` CNAME matched the plan. MX was unchanged. The Bookkeeping endpoint returned HTTPS 200. |
| Address-family coverage | Independent external IPv4 was verified. IPv6 DNS and the HTTPS listener were verified, including on the VPS IPv6 address; independent external IPv6 was not completed from the available test networks. |
| Source regression | 251 PHP tests passed on the reconciled source before the cutover. |

Read-only smoke checks for the next maintainer:

```sh
for host in shivacomputers.nl www.shivacomputers.nl; do
  curl -fsS "https://$host/release.txt"
  curl -fsSI "https://$host/nl/contact"
done
dig +short shivacomputers.nl A
dig +short shivacomputers.nl AAAA
dig +short www.shivacomputers.nl CNAME
dig +short shivacomputers.nl MX
```

Compare against the intended release for that day. Submit live form tests only when authorized; use synthetic data and verify the inbox.

## Rollback and next steps

1. If the VPS fails and cannot be restored quickly, use STRATO DNS management for the **apex only** and restore the A and AAAA entries to their prior **STRATO default IP address** options. Do not use the global DNS reset. Leave the existing `www` CNAME, mail records, and domain registration alone.
2. Keep the VPS and any queued enquiries intact while DNS caches expire. Verify both public names serve the prior PowerWeb release and check mail and Bookkeeping without moving either service.
3. For the next release, review the exact patch and sanitized hosting definitions, pin the approved build, check bilingual pages and contact delivery privately, then deploy only with owner authorization. Independently test IPv6 when a suitable connection is available.
4. Before cancelling any paid STRATO SSL add-on, identify every hostname it covers and confirm replacement HTTPS for each. The new VPS certificates cover only the apex and `www`; this migration did not cancel any product.
