# Shiva Computers Website — STRATO Deployment Safety, Rollback & Integration Plan

**Assignment:** `SC-WEB-RELEASE-001` revision 1.1 / R02 remediation (planning & local synthetic rehearsal only; reconciled with `SC-WEB-DEPLOY-001 R01`).
**Workflow protection:** `.github/workflows/deploy.yml` and `.github/workflows/tests.yml` are **protected** and were **not modified**. No remote writes, pushes, merges, CI triggers, SFTP connections, DNS changes or live STRATO actions were performed.

> **Release folders & shared-storage hardening, 3 December 2026 (SC-WEB-DEPLOY-001 Option B, owner-approved).** This replaces the in-place mirror (F06). Account evidence (B1): the deploy user is SFTP-only, BackupControl keeps daily snapshots, and PHP 8.5 is active. So the upload now goes to a new `releases/<commit>/` folder (with idempotent `mkdir -p -f` and `pipefail` verification), and the owner activates it by switching the domain's internal forward in the panel (`action: upload`, then `action: smoke`). Private storage moved to `shared/storage` (`storage_path()`). Root `.htaccess` (403 outside `public/`) is deployed to **both** `releases/<commit>/.htaccess` and `shared/.htaccess` so STRATO's technical host cannot expose either release internals or `shared/storage/`. `action: smoke` verifies `release.txt` on apex and `www`, all 32 canonical EN/NL routes, `/sitemap.xml`, `/robots.txt`, redirects, 404s, security headers, and 403 responses for both `releases/<commit>/` and `shared/storage/`. The procedure is in [PRODUCTION-RELEASE-RUNBOOK.md](PRODUCTION-RELEASE-RUNBOOK.md).

> **Interim update, 29 November 2026 (SC-WEB-DEPLOY-001, owner-authorized PR).** This supersedes the protection note above for the two workflow files.
> - `deploy.yml` is now **manual-only** (`workflow_dispatch`), so pushing or merging to `main` no longer deploys (`DEP-D01`). Its required inputs are `expected_commit_sha`, `release_grant_reference` and `backup_reference`.
> - A `preflight` job fails closed before the tests and before any secret is used. It refuses a non-manual start, a ref other than `main`, a SHA that isn't 40 lowercase hex characters or doesn't equal the run's SHA, and empty grant or backup references.
> - Immediately before upload, the run stops if `main` has moved (`DEP-D08`).
> - `tests.yml` now runs on PHP 8.2, 8.3 and 8.5. The check names become `phpunit (PHP 8.2)`, `phpunit (PHP 8.3)` and `phpunit (PHP 8.5)`, so a required status check must use these names, not `phpunit`.
> - **Still open:** the upload step is the legacy in-place mirror (F06). Staged activation, rollback and the F07 smoke verifier (`DEP-D02`–`D07`, `D09`–`D15`, `DEP-S01`–`S09`) wait for Authorization B3 evidence. Keep the workflow disabled in GitHub until those land, and do not run a release with this interim version except under an explicit owner grant with a verified backup.

---

## 1. Workflow Findings (`F06` & `F07` — Protected Files)

### F06 — In-Place SFTP Mirror Risk (`.github/workflows/deploy.yml:72-84`)
- Current workflow runs seven sequential `lftp mirror --reverse --delete` commands (`config`, `data`, `translations`, `vendor`, `shiva-nav`, `src`, `public`) directly against `shivacomputers-live/`.
- **Failure mode:** An interrupted SFTP session leaves mixed release code across directories while serving live HTTP traffic, lacks verified pre-release backups, lacks rollback, and lacks stale-run activation checks.
- **Preserved safeguards (must keep):** Known STRATO SSH host-key fingerprint check (`SHA256:1gx2w8Rtv3wCgi7Jh8myf/KVd72cRQbow03UP8P095Q`), `StrictHostKeyChecking=yes`, `STRATO_SFTP_PASSWORD` in GitHub Secrets, `concurrency: deploy-production`, and exclusion of `storage/` from mirroring.

### F07 — Incomplete Live Smoke Checks (`.github/workflows/deploy.yml:86-103`)
- Current workflow verifies only 8 HTTP status codes, omitting 18 new division routes, `/nl/*` equivalents, redirects, trailing-slash 301s, asset manifest hashes, private-path probes (`/storage/app.key`, `/vendor/autoload.php`, `/src/...`, `/data/...`, `/translations/...`, `/.git/HEAD`, `/composer.lock`), canonical/hreflang integrity, and security headers.

---

## 2. STRATO Hosting Prerequisites Checklist (`SC-REL-DP01` — Partially Confirmed, Runtime/Deploy Capabilities Open)

Reconciled with owner hosting evidence (28 November 2026). **Confirmed panel settings do NOT prove unverified runtime or deployment capabilities.**

| Prerequisite | Requirement | Status |
|---|---|---|
| **Document root (H01)** | `shivacomputers.nl` mapped to `public/` only (incl. `www`) | **Owner-confirmed configured**; live private-path isolation still requires authorized verification |
| **SSL & HTTPS (H03)** | Wildcard SSL certificate and HTTP→HTTPS redirects active | **Owner-confirmed configured**; live cert/header/no-loop probe still pending (`F07-X22`) |
| **Backups (H06)** | STRATO backups / BackupControl available | **Owner-confirmed available**; supplements, does not replace, independently encrypted pre-deploy backup & restore rehearsal |
| **SFTP / SSH availability (H05)** | SFTP/SSH access available on package | **Owner-confirmed available**; **SSH shell vs SFTP-only, restricted root, remote hashing, same-filesystem atomic pointer/symlink semantics, and independent barrier capability remain UNVERIFIED** |
| **PHP version & extensions (H02)** | Owner selected **PHP 8.5** in STRATO as modernization target | **PHP 8.5 selected by owner**; **actual web SAPI version, required extensions (`dom`, `mbstring`, `openssl`, `json`, `simplexml`, `xmlwriter`, `filter`, `hash`), and compatibility matrix (PHP 8.2 / 8.3 / 8.5) remain UNVERIFIED** |
| **Private storage isolation (H04)** | Persistent private `storage/` outside all served roots (`0700`/`0600`), no symlink under `public/` | **Unverified on live STRATO (Open Gate)** |
| **Mail transport & forwarding (H07)** | `website@shivacomputers.nl` sender, SPF/DKIM/DMARC, authorized test delivery | **Unverified; business email forwarding partially operational and deferred (untouched)** |
| **AVV / DPA (H08)** | STRATO GDPR processing agreement & processor list | **Unverified (Open Gate)** |
| **GitHub protection (H09)** | Protected production environment, confirmed reviewer controls, branch rules, main-only manual dispatch guard | **Unverified (Open Gate)** |

---

## 3. Safe Release, Activation Options, Backup & Rollback Design (`SC-WEB-DEPLOY-001 R01` Alignment)

*This section aligns with `SC-WEB-DEPLOY-001 R01` (conditional final specification, NOT YET AUTHORIZED): sequential directory renames are NOT atomic, a maintenance barrier inside a mirrored directory is NOT safe, and persistent live storage hashes are NOT expected to remain static across legitimate concurrent writes.*

### 3.1 Immutable Artifact & Pre-Release Backup (`DEP-D02`, `DEP-D04`, `DEP-D09`)
1. Build once from the independently accepted merge-tree and locked `composer.lock` (`composer install --no-dev --optimize-autoloader --no-interaction --no-scripts`). Record commit SHA, tree SHA, artifact digest, and per-file SHA-256 manifest including dotfiles (excluding `.git/`, `tests/`, `storage/`, secrets).
2. Capture separately: (a) current live app inventory (`vendor` + dotfiles) and domain mapping, and (b) consistent private `storage/` snapshot via authorized quiescence/snapshot. Encrypt backups locally with an independently protected key (never in GitHub/public archives), verify digests, and rehearse isolated restore.

### 3.2 Staged Upload & Activation Mechanism (`DEP-D05`–`D08`, `DEP-D14`, `DEP-D15`)
Upload strictly to a unique sibling staging directory (never directly into live), validate remote inventory/hashes/permissions including hidden files, verify staging is inaccessible publicly, and confirm no newer release superseded this run before activation. Choose **one** proven option after account-capability evidence:
- **Option A (preferred):** Single verified atomic active pointer replacement on the same filesystem, with demonstrated Apache/PHP include resolution, OPcache serving the new release, and stable external shared `storage/`.
- **Option B:** Provider document-root switch **only if** consistency is demonstrated or protected by an independently persistent maintenance barrier.
- **Option C:** Verified independent maintenance barrier **outside** the mirrored directory (tested to return `503` + `Retry-After` on all routes and block direct PHP execution) during staged replacement under owner-approved downtime.
- **Stop rule:** If no safe option is proven for the STRATO account, **STOP** — never mirror live without an independent barrier.

### 3.3 Rollback & Storage Preservation (`DEP-D10`–`D12`)
- **Rollback triggers:** Uncertain activation, private-path exposure, TLS failure, any mandatory F07 smoke failure, persistent contact failure, wrong release, or missing file.
- **Application-only rollback:** Reactivate the previous verified application release while **preserving shared live `storage/`** (never overwrite newer legitimate fallback messages or rate-limit state with a stale backup snapshot). If rollback fails, maintain the independent 503 barrier and escalate.
- **Git reconciliation:** Reconcile `main` separately via an authorized revert PR after assessing auto-deploy behavior (no force push or direct reset).

---

## 4. Complete Route & Security Smoke Matrix (`SC-REL-DP04`, `F07`)

Local candidate verification (`raw/route-smoke-matrix.json`) covers all **32 canonical URLs** (`16 EN + 16 NL`: HTTP 200, exact canonical, reciprocal `en`/`nl`/`x-default` hreflang, security headers) and special/private probes (`/`, `/help`, `/hulp`, trailing slashes, 404s, 405, `/robots.txt`, `/sitemap.xml`, `/config/app.php` 404, `/storage/app.key` 404).
For live production (`SC-WEB-DEPLOY-001`), `F07-SMOKE.md` expands the contract to **32 canonical + 22 special probes** (`CANONICAL-32.csv` + `SPECIAL-PROBES.csv`, including `/vendor/autoload.php`, `/src/Framework/Storage.php`, `/data/projects.php`, `/translations/en.php`, `/.git/HEAD`, `/composer.lock`, asset digest checks, and HTTP→HTTPS `F07-X22`), using TLS verification, bounded timeouts/response sizes, status-only logging for private paths, and no unauthorized POST.

---

## 5. Local Synthetic Deployment Rehearsal (`SC-REL-DP02`, `DP03`, `DP05`)

Executed locally in a disposable directory (`sc-web-release-001/rehearsal/`) using baseline `main` (`9e18f6ac...`) and the local R02 candidate with synthetic private `storage/`:
- Pre-deploy backup & SHA-256 verification: **PASS**
- Simulated mid-transfer interruption detection & recovery to exact baseline with `storage/` intact: **PASS**
- Clean candidate staging/deploy & full rollback to baseline `main` with `storage/` preserved: **PASS**

*Local rehearsal validates procedure mechanics only; live STRATO switch semantics remain unverified.*

---

## 6. Separate `SC-WEB-DEPLOY-001` Bounded Proposal (NOT AUTHORIZED)

Per `Owner-Reference/Deployment-Planning/SCOPE.json` (`status: conditional; not authorized`), deployment workflow hardening is a **separate future assignment** bound to the independently accepted R02 successor:
- **Modify-only (2):** `.github/workflows/deploy.yml`, `docs/STRATO-DEPLOYMENT-SAFETY.md`
- **Create-only (3):** `scripts/verify-production-smoke.py`, `scripts/production-smoke-contract.json`, `docs/PRODUCTION-RELEASE-RUNBOOK.md`
- **Excluded / protected:** `.github/workflows/tests.yml`, all PHP application source/config/storage, sibling repositories, and internal tooling.
- Full ready-to-review implementation proposal (`F06` workflow amendment + `F07` 32+22 smoke verifier contract + `DEP-D01..G04` readiness map) is delivered in `SC-WEB-RELEASE-001-Evidence.zip` (`10-SC-WEB-DEPLOY-001-PROPOSAL.md`). **No `deploy.yml` edit or `SC-WEB-DEPLOY-001` implementation was executed.**

---

## 7. Non-Mutating Branch Integration Plan (`develop` → `main`, `SC-REL-DP06`)

1. **Stage 1 (after R02 independent acceptance & explicit grant):** Integrate accepted R02 candidate into `develop` (non-deploying); verify GitHub Actions `Tests` workflow passes on PHP 8.2 plus separately authorized PHP 8.3/8.5 compatibility verification.
2. **Stage 2 (separate grants):** Close G02 (final revised-copy & legal review), G04 (`SC-WEB-DEPLOY-001` workflow hardening after STRATO capability evidence), G05 (encrypted backup/restore rehearsal & GitHub environment protection), and G06 (manual Safari/mobile/NVDA/VoiceOver checks).
3. **Stage 3 (explicit production grant G07):** Merge `develop` → `main` without rebasing or rewriting history (`main` and `merge-base` share identical tree `03a9286c`), execute authorized F07 32+22 smoke checks and one separately approved live contact-form receipt test (G08).
