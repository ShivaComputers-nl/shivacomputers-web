# Project State — ShivaComputers-nl/shivacomputers-web

**Last verified:** 21 December 2026 (at `origin/develop` `8376cd7`)

## 1. Branch and verified baseline

| Ref | Verified SHA | Notes |
|---|---|---|
| `origin/develop` | `8376cd74498bdd3dd26fbf4e7b24a25c798c88c7` | PR #25 (`SC-STD-003-INT-001`) merged |
| `origin/main` | `3b199f1538f04a2383c474c163f91f1c09b67057` | PR #23 (`website/remove-bookkeeping-footer`) merged |
| Open PR #24 (Draft) | `e1878162a8cb20e66b2891a4c67767994fcf218d` (`codex/repair-only-integration` → `main`) | Repair-only website integration; CI (PHP 8.2/8.3/8.5) & VPS rehearsal #4 passed; held as Draft pending hosting source-of-truth reconciliation |

## 2. Current implementation and production status

- **Active production hosting (reconciled 21 December 2026):** `shivacomputers.nl` and `www.shivacomputers.nl` are served by the STRATO VPS Docker Caddy stack (`shiva-web`), which currently builds **`sites/main-web` from the monorepo `Shiva721254/shivacomputers`** (revision `07b89f450aaf50fbb38ee067973d6867366b65c3`, PHP 8.2, with `MAIL_TO` environment override), alongside `rescue-site` (live) and Assist (preview).
- **Superseded cutover state (16 December 2026):** The earlier standalone host Caddy / loopback container (`shivacomputers-vps-reconcile-01` / `shivacomputers-vps-bookkeeping-footer-removed`) is inactive; missing `/release.txt` on the active `shiva-web` build is expected because that build does not generate a marker. See [docs/STRATO-VPS-MIGRATION-2026-12-16.md](STRATO-VPS-MIGRATION-2026-12-16.md) and [ops/vps/README.md](../ops/vps/README.md) for historical cutover and rollback context.
- **Retained on STRATO PowerWeb:** Mailbox, forwarding, MX, `boekhouding.shivacomputers.nl`, and the prior PowerWeb release as the rollback target.
- **Deployment status:** No automated deployment occurs on branch pushes or PRs. Merging into `main` in this repository does **not** rebuild or deploy the live VPS `shiva-web` stack.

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

- **VPS deployment source mismatch (primary blocker for PR #24 cutover):** Active VPS `shiva-web` builds monorepo `Shiva721254/shivacomputers` (`sites/main-web`, PHP 8.2) rather than this standalone repo (`ShivaComputers-nl/shivacomputers-web`, rehearsal PHP 8.5). Owner decision and a pinned standalone-source deploy bridge (preserving Caddy, sibling sites, `MAIL_TO`, SHA marker, and rollback) are required before production cutover.
- **VPS backup & monitoring:** Active nightly encrypted local backup timer is enabled (4 archives present; last run 20 Dec 03:30 exit 0), but **no independent off-host copy or restore proof** exists yet, the standalone relay file is excluded, and the legacy health monitor still watches the superseded host Caddy/loopback route.
- **Live mail placement:** One live Dutch contact submission reached the mailbox in Trash; root cause must be confirmed before treating inbox placement as reliable (do not auto-retry live sends).
- **IPv6 & certificate renewal:** Independent external IPv6 verification and an observed Let's Encrypt auto-renewal cycle remain open.
- **Content, legal, and manual QA gates:** Owner/legal privacy review (`G02`) and manual Safari / physical device / NVDA / VoiceOver checks (`G06`) remain open ([docs/RELEASE-READINESS.md](RELEASE-READINESS.md)).
- **Branch alignment:** `develop` (`8376cd7`) does not yet include PR #23 (`main`) or draft PR #24 (`e187816`); reconciling branches requires explicit owner direction.

## 6. Latest verification evidence

See [docs/VERIFICATION.md](VERIFICATION.md) for the full policy and verified run ledger. On 21 December 2026, Draft PR #24 (`e187816`) passed all 6 `Tests` CI jobs (PHP 8.2/8.3/8.5, 231 tests / 1,390 assertions) and isolated Linux VPS rehearsal #4 (all 7 steps).

## 7. Next recommended action

1. Decide the authoritative deployment source for `shivacomputers.nl` (pinned standalone-source deploy bridge in the VPS hosting stack vs. monorepo `sites/main-web`), keeping PR #24 as Draft until decided.
2. Complete off-host backup copy/restore verification and reconcile `develop` with `main` (PR #23) under an explicit owner grant.

## 8. Authorization boundaries

- **Allowed within explicit package grants:** Scoped edits on a dedicated branch targeting `develop`, local read-only inspection, isolated local test execution (`MAIL_TRANSPORT=file`), and opening PRs targeting `develop`.
- **Owner-only / prohibited without separate grant:** Merging into `develop` or `main`, production deployment, `workflow_dispatch`, VPS/PowerWeb/DNS/workflow/credential/dependency changes, paid services, destructive Git commands, and modifications to other repositories.
