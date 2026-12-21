# Shiva Computers Website

## Current direction — repair-only website (21 December 2026)

This repair-only integration candidate implements **ShivaComputers.nl as Computer Repair & Support only**. SannaSoft.com owns software development and portfolio content; ShivaComputers.org is the planned public business/project overview. Bookkeeping remains independent. Assist, Recovery and Remote have separate product release gates; the .nl website introduces them and accepts enquiries, not repairs or remote sessions itself.

Source provenance: this offline review snapshot was prepared from GitHub `main` at `3b199f1538f04a2383c474c163f91f1c09b67057`. The 21 December read-only GitHub check also observed `develop` at `6c7f972d1a2073429d8374e3c5a5bf535f811121` (three commits behind main). Recheck both before integration; neither reference is proof of deployment. The existing public release was migrated to STRATO VPS on 16 December, as recorded in [the migration record](docs/STRATO-VPS-MIGRATION-2026-12-16.md). This repair-only candidate has not been declared live.

### Current implementation

- English default (`/` redirects to `/en`); Dutch at `/nl`; locale switch stays on the equivalent page.
- Home, computer support overview, repair/maintenance, Assist, Recovery, remote help, About, Contact and Privacy: nine logical pages per locale, 18 canonical URLs.
- Customer contact uses existing token, rate-limiting, validation and explicit mail/fallback outcomes; preview transports are file-only and use isolated synthetic data.
- The six former software/portfolio paths return 404 in the candidate. `/<lang>/services` redirects to `/<lang>/computer-support`. Do not add permanent SannaSoft redirects or remove archived portfolio images from the remote branch until equivalent SannaSoft destinations and transition have been independently confirmed.
- Native PHP MVC with locked Composer dependencies, FastRoute, strict typing and SC-STD-001 short-callable standard. PHP 8.5 is the VPS target.

### Start and verify the private review

For the separately distributed offline review kit, run its local launcher and focused checks. In a Git checkout, install dependencies from the existing lock (`composer install`, never `composer update`), run lint and `vendor/bin/phpunit`, and use the loopback-only development Compose service for desktop/mobile review. The development preview uses file-only delivery and no indexing.

### Release phases and guardrails

See [HANDOFF.md](HANDOFF.md) for phase status, [SPECIFICATION.md](SPECIFICATION.md) for acceptance targets, [route contract](docs/WEBSITE_SITEMAP.md) for exact expected routes and [VPS operations](ops/vps/README.md) for staging. The old PowerWeb workflow remains disabled and is not the VPS release mechanism. Keep production, existing mail, DNS, product hosts and backups unchanged during local verification. Release only against an accepted exact source and separate production authorization.

The prior architecture, requirements and release documents below remain provenance. The two-division website, 32-URL inventory, legacy PowerWeb deployment and former prelaunch checkpoints do not describe the new candidate; engineering/security safeguards and actual historical results remain binding evidence, not new release approval.

---

**16 December 2026 • Production is live on the STRATO VPS.** Read the
[Phase 1 handover](ops/vps/README.md) and [cutover record](docs/STRATO-VPS-MIGRATION-2026-12-16.md)
before changing the site. PowerWeb retains mail, Bookkeeping and rollback hosting.
The live release is based on 5ccd581 plus the verified three-file footer patch.
The reconciliation commit d67e6f8 includes those source changes. This does not
mean a new image has been built or deployed. Keep production releases manual.
Earlier pre-launch and PowerWeb notes below are historical wherever they conflict.
Do not use the PowerWeb workflow to update the VPS.

## Business direction

Approved target: two equal divisions, Software Design & Development (blue) and Computer Repair & Support (green). Support includes Shiva Assist, Shiva Recovery (including existing Shiva Rescue OS) and Shiva Remote. Private infrastructure and internal tooling are strictly excluded from the public website. Separate product release gates apply. The public website is live. Separate product availability must be verified independently.

## Documentation index

- [Functional specification](SPECIFICATION.md)
- [Technical architecture & SC-STD-001](docs/ARCHITECTURE.md)
- [Business architecture](docs/BUSINESS_ARCHITECTURE.md)
- [Website sitemap](docs/WEBSITE_SITEMAP.md)
- [Release readiness & R03 audit](docs/RELEASE-READINESS.md)
- [STRATO deployment safety & rollback plan](docs/STRATO-DEPLOYMENT-SAFETY.md)
- [Bilingual content & legal approval register](docs/CONTENT-APPROVAL.md)
- [Shared navigation](shiva-nav/README.md)
- [Agent rules & SC-STD-001](AGENTS.md)
- [Continuation checkpoint](HANDOFF.md)
- [Acceptance record](docs/WEBSITE_ACCEPTANCE.md)

## Start locally (existing instructions; separate execution authorization required)

Docker installs Composer packages inside the image, so host PHP is not necessary.

```bash
docker compose up --build -d
```

Open http://localhost:8080/en or http://localhost:8080/nl. Stop with `docker compose down`. Rebuild with `--build` after changing composer.json. Port 8080 must be free.

### Create or update composer.lock (separate dependency maintenance only)

```powershell
docker run --rm -v "${PWD}:/app" composer:2 update --no-interaction --no-scripts --ignore-platform-reqs
```

This creates vendor/ (ignored). Commit lock changes only under separate authorization. Do not update dependencies as part of P01.

### Tests (future authorized local execution)

```bash
docker compose exec web vendor/bin/phpunit
```

Without Docker, run `composer install` (committed lock only) and `vendor/bin/phpunit` with a local PHP 8.2+ that has dom, mbstring, simplexml and xmlwriter. Use isolated local storage (`STORAGE_PATH`) and file transport (`MAIL_TRANSPORT=file`); no real mail. P01 itself is documentation only and runs no tests.

## Contact form

`POST /{language}/contact` uses `ContactController` and `ContactFormService` (hardened in `SC-WEB-RELEASE-001`; live STRATO delivery remains unverified until owner release testing). Protections: hidden honeypot field (deliberate bot outcome without delivery), stateless HMAC-SHA256 signed timestamp token (anti-spam, not session-bound CSRF) rejecting tampered/future timestamps, submissions faster than 3 seconds, or tokens older than 2 hours (`HTTP 422`), and a fail-closed, exclusively locked rate limiter allowing at most five messages per visitor/hour (`HTTP 429`; storage/lock/corruption faults fail closed with `HTTP 503`). Visitor IPs are stored only as keyed hashes. Production default `MAIL_TRANSPORT=mail` uses PHP `mail()` on STRATO (`website@shivacomputers.nl` sender, visitor `Reply-To`); development `file` writes atomically to `storage/unsent/`. When `mail()` returns `false`, `NativeMailer` attempts verified atomic fallback persistence (`?stored=1` truthful warning banner) or returns `HTTP 503` if persistence also fails; transport exceptions return `UNCERTAIN` (`HTTP 503`) without duplicate retry. `storage/` sits outside `public/`, holds `app.key`, rate limits and unsent messages, and must be preserved across deployments. Do not disclose key contents or customer messages.

## Implemented pages, products and menu

Implemented in `develop` (SC-MASTER-001, PR #12):

- Two equal business divisions on the home page: Software Design & Development (blue) and Computer Repair & Support (green), followed by selected projects and the three support products.
- Nine new logical pages in both languages: `/software-development` (+ `/websites`, `/web-applications`, `/custom-software`, `/automation`) and `/computer-support` (+ `/assist`, `/recovery`, `/repair-services`).
- 16 logical pages per language, 32 canonical sitemap URLs under compatibility option A: `/services` stays HTTP 200 and indexed; its 301 to `/software-development` is deferred (option B, separate grant with a `deploy.yml` smoke-check change).
- Shared navigation 2.0.0 (`shiva-nav/`): Home | Software Development | Computer Support | About | Contact | language; desktop menu from 1100px. The rescue and assist sites keep their 1.0.0 copies, which still resolve.
- Product statuses: Shiva Assist and Shiva Recovery (incl. Rescue OS) *In development*; Shiva Remote and repair services *On request*. Product origins are linked only from the local introduction pages and remain validated by `ProductLinks`.
- Unchanged: contact form and its protections, remote support page and `/help` `/hulp` shortcuts, security headers, configuration, framework, dependencies and deployment workflows.

Development overrides for product origins: `RESCUE_SITE_URL=http://localhost:8082`, `ASSIST_SITE_URL=http://localhost:8083`; production accepts only HTTPS origins without path. Increment the `site.css` / `shiva-nav.css` query version in `src/Views/Layouts/main.php` when styles change.

### Baseline routes, products and menu (before SC-MASTER-001, history)

Routes defined in `config/routes.php`. Baseline `/` → `/en`; `/en`, `/nl`; `/<lang>/services`, `/portfolio`, `/about`, `/contact` (GET+POST), `/privacy`, `/remote-support`; `/help`, `/hulp`; `/robots.txt`, `/sitemap.xml`. SEO uses canonical, hreflang and homepage organization JSON-LD; see [sitemap](docs/WEBSITE_SITEMAP.md).

| Baseline card | Link |
|---|---|
| Software & websites | `/<lang>/services` |
| Shiva Rescue OS | `https://rescue.shivacomputers.nl/<lang>` |
| Shiva Assist | `https://assist.shivacomputers.nl/<lang>` |
| Remote help | `/<lang>/remote-support` |

Product enum and ProductLinks drive cards; shiva-nav/menu.php independently drives grouped Home, Software & websites (Services, Portfolio), Computer help (Rescue, Assist, Remote), About, Contact and language. Shared nav uses details/summary and a separate mobile menu below 900px (`max-width: 899px` in shiva-nav.css). Product origins from `product_sites` in config/app.php. Development overrides: `RESCUE_SITE_URL=http://localhost:8082`, `ASSIST_SITE_URL=http://localhost:8083`; only approved HTTPS origin syntax in production, localhost HTTP in development. Increment site.css query version in Layouts/main.php when styles change. No P01 runtime changes.

## Remote support

`/<lang>/remote-support` explains remote help; sessions are in separate documented shiva-remote-portal, target remote.shivacomputers.nl (existing specification refers to *Shiva Remote Support — Architecture & Design v3*). Main website has a contact form but does not host remote sessions.

| Configuration | Information page | /help and /hulp |
|---|---|---|
| remote_support_url null (default) | Call button | EN/NL information page |
| Approved HTTPS portal origin | Enter your code | EN/NL portal |

`REMOTE_SUPPORT_URL` overrides the setting; development example http://localhost:8081. Existing validation requires origin only, rejects credentials/path/query/fragment, allows local HTTP only in development; unsafe portal disables link. Shortcuts use 302 and no-store. No automatic remote connection. Portal must pass production gate before configuration; explicit customer consent/control preserved.

## Historical PowerWeb instructions (rollback reference only)

## Before go-live

Review contact details, project statements/images/rights, content, privacy and availability. Existing content_approved=true does not approve redesigned copy. Keep APP_ENV production (unset default); no previews or sensitive errors. Set content approval only after separate review. Verify PHP >=8.2, rewrite, optional mod_headers, HTTPS, SSH/SFTP, document-root mapping on actual STRATO Web Power Advance plan. Do not assume package features.

## Deployment on STRATO (operational guidance only; separate authorization required)

Build production dependencies only after approval:

```powershell
docker run --rm -v "${PWD}:/app" composer:2 install --no-dev --optimize-autoloader --no-scripts --ignore-platform-reqs
```

Set domain root to public/; src/, config/, data/, translations/, vendor/, storage/ and shared PHP files must remain outside public access. If hosting cannot map public/, stop and obtain safe restructuring approval. Upload over SFTP including vendor, shared shiva-nav folder and assets, preserve public/.htaccess and rewrite. Verify HTTPS and routes before any separately approved HTTPS configuration change. No unfinished legal/contact content.

Legacy workflow description, superseded by manual releases: tests first; install production dependencies, directory 755/file 644; verify STRATO host-key fingerprint; mirror application directories (including shiva-nav) to documented production target, removing obsolete mirrored files; preserve private storage. Smoke checks include /en, /nl, /en/services, /en/remote-support and /en/contact returning 200 and /config/app.php returning 404. Future /services redirect must be compatible with existing smoke behavior or separately reconciled. Compatibility option A (SC-MD03, approved): `/services` stays a canonical 200 page in both languages for this redesign; the 301 to `/software-development` is deferred to a separately authorized option B that must also amend the `/en/services` smoke check in `.github/workflows/deploy.yml` (outside the 46-path scope). The existing secret name `STRATO_SFTP_PASSWORD` is managed in GitHub Actions (Settings → Secrets and variables → Actions); never disclose its value in source or logs. Manual workflow_dispatch also deploys; never trigger without explicit approval. Rollback by separately approved revert/fix on main triggers redeployment; verify backups and rollback beforehand. Non-main pushes and PRs may trigger CI; no push/PR without permission.

## Limitations

Existing project names/repository links were previously documented as checked; descriptions, images, rights and production suitability require review. Current source audit only, no current runtime, CI, mail delivery, accessibility or live deployment verification. Product availability, licensing, project rights, privacy and cross-site shared-navigation authority require review. See HANDOFF for next steps.
