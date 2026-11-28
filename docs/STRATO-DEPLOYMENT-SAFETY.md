# Shiva Computers Website — STRATO Deployment Safety, Rollback & Integration Plan

**Assignment:** `SC-WEB-RELEASE-001` revision 1.1 (planning & local synthetic rehearsal only).  
**Workflow protection:** `.github/workflows/deploy.yml` and `.github/workflows/tests.yml` are **protected** and were **not modified**. No remote writes, pushes, merges, CI triggers, SFTP connections, DNS changes or live STRATO actions were performed.

---

## 1. Workflow Findings (`F06` & `F07` — Protected Files)

### F06 — In-Place SFTP Mirror Risk (`.github/workflows/deploy.yml:72-84`)
- Current workflow runs seven sequential `lftp mirror --reverse --delete` commands (`config`, `data`, `translations`, `vendor`, `shiva-nav`, `src`, `public`) directly against `shivacomputers-live/`.
- **Failure mode:** An interrupted SFTP session (network timeout, STRATO transient drop, or partial upload) leaves mixed release code across directories while serving live HTTP traffic.
- **Preserved safeguards (must keep):** Known STRATO SSH host-key fingerprint check (`SHA256:1gx2w8Rtv3wCgi7Jh8myf/KVd72cRQbow03UP8P095Q`), `StrictHostKeyChecking=yes`, `STRATO_SFTP_PASSWORD` in GitHub Secrets, `concurrency: deploy-production`, and exclusion of `storage/` from mirroring.

### F07 — Incomplete Live Smoke Checks (`.github/workflows/deploy.yml:86-103`)
- Current workflow verifies only 8 HTTP status codes (`/en`, `/nl`, `/en/services`, `/en/remote-support`, `/en/contact`, `/config/app.php`, `/sitemap.xml`, `/robots.txt`).
- It does **not** verify any of the 18 new division routes, `/nl/*` equivalents, `/` or `/help`/`/hulp` redirects, trailing-slash 301s, `/storage/app.key` 404, canonical/hreflang integrity, or security headers.

---

## 2. STRATO Hosting Prerequisites Checklist (`SC-REL-DP01` — Unverified Gate)

Account-specific STRATO Web Power Advance capabilities are **unverified** until the owner supplies live hosting evidence. **Do not deploy until every row below is confirmed:**

| Prerequisite | Requirement | Status |
|---|---|---|
| PHP runtime | PHP `>= 8.2` active on `shivacomputers.nl` | **Unverified (Owner Gate)** |
| Required extensions | `dom`, `mbstring`, `openssl`, `json`, `simplexml`, `xmlwriter`, `filter`, `hash` | **Unverified (Owner Gate)** |
| Document root | Domain mapped strictly to `shivacomputers-live/public/` | **Unverified (Owner Gate)** |
| Private isolation | `/config/app.php`, `/storage/app.key`, `/vendor/autoload.php`, `/src/...` return HTTP 404/403 from public web | **Unverified (Owner Gate)** |
| Rewrite & headers | Apache `mod_rewrite` enabled (`public/.htaccess` active) and `mod_headers` verified | **Unverified (Owner Gate)** |
| HTTPS / TLS | Valid HTTPS certificate and canonical `https://shivacomputers.nl` redirect | **Unverified (Owner Gate)** |
| Storage permissions | `shivacomputers-live/storage/` outside `public/`, writable by PHP, `0700` dir / `0600` files where supported | **Unverified (Owner Gate)** |
| SFTP / SSH shell | Confirm whether STRATO account permits atomic directory rename / symlink switch over SFTP/SSH (determines §3.3 strategy) | **Unverified (Owner Gate)** |
| Mail transport | Confirm PHP `mail()` envelope sender `website@shivacomputers.nl` SPF/DKIM/DMARC alignment on STRATO | **Unverified (Owner Gate)** |

---

## 3. Safe Release, Manifest, Backup, Interruption Recovery & Rollback Design (`SC-REL-DP02`, `DP03`, `DP05`)

### 3.1 Versioned Release Manifest
Before any approved release upload:
1. Build production artifacts from the exact owner-approved commit (`composer install --no-dev --optimize-autoloader --no-interaction --no-scripts` from locked `composer.lock`).
2. Generate `RELEASE-MANIFEST.sha256` covering every deployable file under `config/`, `data/`, `public/`, `shiva-nav/`, `src/`, `translations/`, and `vendor/` (excluding `storage/`).
3. Record release ID, exact Git commit SHA, Git tree SHA, and timestamp alongside the manifest in an owner-retained release archive outside the public directory.

### 3.2 Pre-Deploy Backup & `storage/` Preservation
1. **Owner-executed pre-deploy backup (before touching live files):** Download a timestamped read-only backup of both:
   - The current live application tree (`shivacomputers-live/{config,data,public,shiva-nav,src,translations,vendor}`), and
   - Private runtime storage (`shivacomputers-live/storage/`, containing `app.key`, `ratelimit.json`, and any `unsent/*.json`).
2. Compute and record `BACKUP-MANIFEST.sha256` locally; never commit `storage/` backups to Git or public archives.
3. Never include `storage/` in any `mirror --delete` command.

### 3.3 Safe Switch / Maintenance Fallback (Future `deploy.yml` Amendment Proposal)
Under a **separate future workflow grant** (outside `SC-WEB-RELEASE-001` scope):
- **Preferred (if STRATO SFTP/SSH permits directory rename or symlink switch):** Upload the full candidate into a sibling staging directory (`shivacomputers-releases/<commit-sha>/`), verify file counts and checksums, link/point `storage/` to persistent `shivacomputers-shared/storage/`, and atomically swap the active pointer/directory name.
- **Fallback (if STRATO only allows in-place directory writes to `shivacomputers-live/`):**
  1. Upload a lightweight static maintenance page (`public/maintenance.html` + temporary `.htaccess` 503 rule with `Retry-After: 300`) first so visitors never hit half-updated PHP code.
  2. Mirror `config`, `data`, `translations`, `vendor`, `shiva-nav`, `src`, and `public` (preserving `storage/`).
  3. Verify remote file inventory against `RELEASE-MANIFEST.sha256`.
  4. Remove the maintenance rule and run the full §4 smoke matrix.

### 3.4 Interruption Recovery Procedure
If an upload fails or times out mid-transfer:
1. **Stop** — do not guess whether live files are consistent.
2. Keep maintenance 503 active (if using in-place fallback) or leave active symlink on the previous release (if using staged switch).
3. Compare remote manifest against baseline vs candidate; if partial/inconsistent, restore the exact pre-deploy backup tree while leaving `storage/` untouched.
4. Re-verify `BACKUP-MANIFEST.sha256` and confirm `storage/` SHA-256 hashes match pre-deploy values.

### 3.5 Rollback Procedure
1. **Immediate server rollback (if live failure occurs):** Switch symlink back to previous release directory OR re-upload verified pre-deploy backup tree over SFTP without touching `storage/`.
2. **Repository rollback (to keep `main` consistent with live):** Under explicit owner approval, push a clean `git revert` commit (or fast-forward to approved previous commit) on `main`, verify tests pass, and confirm the full smoke matrix.
3. Verify restored file hashes match `BACKUP-MANIFEST.sha256` and `storage/` remains intact.

---

## 4. Complete Route & Security Smoke Matrix (`SC-REL-DP04`, `F07`)

Verified locally against the `SC-WEB-RELEASE-001` candidate (`route-smoke-matrix.json`):

- **All 32 canonical sitemap URLs (`16 EN + 16 NL`):** Every URL returned **HTTP 200**, exact `<link rel="canonical">` matching `https://shivacomputers.nl<path>`, reciprocal `hreflang="en"`, `hreflang="nl"`, and `hreflang="x-default"`, and security headers from `SecurityHeadersMiddleware`.
- **12 special & negative route probes:**
  - `GET /` → `302 Location: /en`
  - `GET /help` → `302 Location: /en/remote-support`, `Cache-Control: no-store`
  - `GET /hulp` → `302 Location: /nl/remote-support`, `Cache-Control: no-store`
  - `GET /en/` → `301 Location: /en`
  - `GET /nl/services/` → `301 Location: /nl/services`
  - `GET /en/nonexistent-smoke-route` → `404` (`noindex`, no canonical)
  - `GET /fr/about` → `404` (`noindex`, no canonical)
  - `POST /en/about` → `405`, `Allow: GET, HEAD`
  - `GET /config/app.php` → `404` (private config non-exposed)
  - `GET /storage/app.key` → `404` (private storage non-exposed)
  - `GET /robots.txt` → `200` (contains `Sitemap: https://shivacomputers.nl/sitemap.xml`)
  - `GET /sitemap.xml` → `200` (exact 32 canonical URLs, no redirects or placeholders)
- **Compatibility Option A retained:** `/en/services` and `/nl/services` remain HTTP 200 and indexed; Option B (301 redirect + `deploy.yml` update) remains deferred to a separate grant.

---

## 5. Local Synthetic Deployment Rehearsal Results (`SC-REL-DP02`, `DP03`, `DP05`)

Executed entirely locally inside a disposable directory (`sc-web-release-001/rehearsal/`) exporting baseline `main` (`9e18f6ac...`, 116 files) and the local `SC-WEB-RELEASE-001` candidate (with synthetic private `storage/app.key`, `storage/ratelimit.json`, and `storage/unsent/2026-11-28-synthetic.json`):

| Rehearsal Step | Observed Result |
|---|---|
| Pre-deploy backup & SHA-256 verification (app + `storage/`) | **PASS** (100% hash match) |
| Simulated interrupted deploy (stopped after 68 files mid-copy) | **PASS** (manifest mismatch immediately detected; `storage/` untouched) |
| Recovery from interrupted deploy back to pre-deploy backup | **PASS** (exact baseline manifest restored; `storage/` byte-identical) |
| Clean synthetic candidate deployment (preserving `storage/`) | **PASS** (100% candidate manifest hash match; `storage/` byte-identical) |
| Full rollback from candidate back to baseline `main` | **PASS** (exact baseline manifest restored; `storage/` byte-identical) |

*Note: Local synthetic simulation proves procedure integrity only; it does NOT verify STRATO live hosting permissions or SFTP behavior.*

---

## 6. Branch Integration Plan (`develop` → `main` — Planning Only, `SC-REL-DP06`)

**No branch mutation, merge, rebase, push, PR or CI trigger was executed.**

### Current Topology
- `origin/main`: `9e18f6ac194a3e43205b2c243c821d5430cdfba0` (tree `03a9286ccf9ca4937adfec2bd7005f9768fe33c6`, 116 files)
- `origin/develop`: `ff90aafe4af6da1db46dcf95e00f4b4504f2df34` (tree `c43585c332dc9be4bccf4528ccb7c68dd3d53034`, 133 files)
- Common ancestor (`merge-base`): `f5eff3cf5fe1d7e5fe50960b99ec5b74b43033e8` (identical tree to `main`, `4 ahead / 11 behind`)

### Proposed Integration Sequence (Only After Independent Acceptance & Explicit Owner Grant)
1. **Stage 1 — Integrate `SC-WEB-RELEASE-001` into `develop` (non-deploying):**
   - Create feature branch `feature/sc-web-release-001` from `develop` (`ff90aafe...`), apply the accepted candidate commit(s), open PR to `develop`, confirm GitHub Actions `Tests` workflow passes on PHP 8.2, and merge to `develop` without touching `main`.
2. **Stage 2 — Close all Owner & Production Gates:**
   - Complete `docs/CONTENT-APPROVAL.md` owner sign-off (copy, portfolio rights, legal/privacy) and record the approved commit in `config/app.php` under a tiny approval commit if desired.
   - Complete manual Safari, physical mobile device, NVDA, and VoiceOver checks.
   - Complete §2 STRATO hosting checklist and take the §3.2 pre-deploy backup.
   - Optionally execute a separate workflow-hardening grant for `deploy.yml` (`F06`/`F07`) *before* deploying the redesign.
3. **Stage 3 — Explicit Production Deployment Grant (`develop` → `main`):**
   - **Warning:** Merging or pushing to `main` automatically triggers `.github/workflows/deploy.yml` to STRATO.
   - Because `main` (`9e18f6ac`) and `merge-base` (`f5eff3cf`) have identical trees (`03a9286c`), a standard non-force merge PR (`develop` → `main`) preserves full Git history without rebasing or rewriting commits, and produces the exact candidate tree.
   - Immediately after deployment, run the full 32-URL + special-routes smoke matrix (§4) and one owner-approved live contact-form delivery test.
