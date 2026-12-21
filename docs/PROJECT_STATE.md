# Project State — ShivaComputers-nl/shivacomputers-web

**Last verified:** 21 December 2026 (at `origin/develop` `6c7f972`)

## 1. Branch and verified baseline

| Ref | Verified SHA | Notes |
|---|---|---|
| `origin/develop` | `6c7f972d1a2073429d8374e3c5a5bf535f811121` | PR #22 (`codex/rehearsal-readiness-r01`) merged |
| `origin/main` | `3b199f1538f04a2383c474c163f91f1c09b67057` | PR #23 (`website/remove-bookkeeping-footer`) merged |
| Open PR #24 (Draft) | `codex/repair-only-integration` → `main` | Repair-only website integration (review and CI; no deployment) |

## 2. Current implementation and production status

- **Production hosting (verified 16 December 2026):** `shivacomputers.nl` and `www.shivacomputers.nl` are live on the STRATO VPS behind Caddy (automatic Let's Encrypt HTTPS) and Docker Compose (PHP 8.5 + Apache on loopback `127.0.0.1:18082`, read-only container, persistent contact queue `/var/lib/shiva-contact`).
- **Live release marker:** `release=shivacomputers-vps-reconcile-01` (built from `5ccd581` plus a verified three-file footer patch; see [docs/STRATO-VPS-MIGRATION-2026-12-16.md](STRATO-VPS-MIGRATION-2026-12-16.md) and [ops/vps/README.md](../ops/vps/README.md)).
- **Retained on STRATO PowerWeb:** Mailbox, forwarding, MX, `boekhouding.shivacomputers.nl`, and the prior PowerWeb release as the rollback target.
- **Deployment status:** No automated deployment occurs on branch pushes or PRs. Changes merged to `main` (such as PR #23) do **not** automatically rebuild or deploy the VPS image.

## 3. Approved architecture

- **Application stack:** PHP 8.2+ (STRATO/VPS target PHP 8.5), Composer (`composer.lock`), FastRoute layered MVC (`Controller` → `Service` → `Repository`), file-based repositories, strict types, bilingual EN/NL parity (`translations/en.php`, `translations/nl.php`), shared navigation (`shiva-nav`). See [docs/ARCHITECTURE.md](ARCHITECTURE.md).
- **Security model:** Escaped views, security headers (`SecurityHeadersMiddleware`), stateless HMAC-SHA256 `FormToken` + honeypot, fail-closed keyed-hash rate limiting, atomic private storage persistence, explicit `IMailer` outcomes. See [docs/RELEASE-READINESS.md](RELEASE-READINESS.md).
- **Owner-approved business separation direction (recorded; not yet fully implemented in `develop` source):**
  - **ShivaComputers.nl:** Computer repair, maintenance, and support.
  - **SannaSoft.com:** Software design and development.
  - **ShivaComputers.org:** Central project information.
  - **Bookkeeping:** Independent application (`boekhouding.shivacomputers.nl`).
  - **Infrastructure:** Separate operational concern.
  - *Note:* `develop` (`6c7f972`) still reflects the combined multi-division site; draft PR #24 (`codex/repair-only-integration`) is an in-progress candidate for the repair-only website scope and is not yet merged or deployed.

## 4. Outstanding tasks

See [docs/NEXT_TASKS.md](NEXT_TASKS.md) for the prioritized backlog.

## 5. Existing blockers and open gates

- **Live mail placement:** One live Dutch contact submission reached the mailbox in Trash; root cause must be confirmed before treating inbox placement as reliable (do not auto-retry live sends).
- **IPv6 & certificate renewal:** Independent external IPv6 verification and an observed Let's Encrypt auto-renewal cycle (current certs expire 16 March 2027) remain open.
- **VPS backup operations:** Off-host backup destination, key custody, source export schedule, and off-host restore drill remain open ([ops/vps/README.md](../ops/vps/README.md)).
- **Content, legal, and manual QA gates:** Owner/legal privacy review (`G02`) and manual Safari / physical device / NVDA / VoiceOver checks (`G06`) remain open ([docs/RELEASE-READINESS.md](RELEASE-READINESS.md)).
- **Branch alignment:** `develop` (`6c7f972`) does not yet include PR #23 (`main`) or draft PR #24; reconciling branches requires explicit owner direction.

## 6. Latest verification evidence

See [docs/VERIFICATION.md](VERIFICATION.md) for the full policy and verified run ledger. No application source code was modified by `SC-STD-003-INT-001`; no new runtime test execution is claimed for this documentation package.

## 7. Next recommended action

1. Owner review and merge of the `SC-STD-003-INT-001` documentation PR into `develop`.
2. Independent review of draft PR #24 (`codex/repair-only-integration`) once ready, alongside owner decisions on open VPS operational gates in [docs/NEXT_TASKS.md](NEXT_TASKS.md).

## 8. Authorization boundaries

- **Allowed within explicit package grants:** Scoped edits on a dedicated branch targeting `develop`, local read-only inspection, isolated local test execution (`MAIL_TRANSPORT=file`), and opening PRs targeting `develop`.
- **Owner-only / prohibited without separate grant:** Merging into `develop` or `main`, production deployment, `workflow_dispatch`, VPS/PowerWeb/DNS/workflow/credential/dependency changes, paid services, destructive Git commands, and modifications to other repositories.
