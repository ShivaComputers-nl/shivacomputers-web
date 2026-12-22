# Verification Policy and Evidence Ledger — ShivaComputers-nl/shivacomputers-web

## 1. Verification policy

- **During routine development:** Run targeted checks (specific PHPUnit test file or filter, `php -l` on modified PHP files) to iterate quickly while conserving resources (`SC-STD-003`).
- **Mandatory pre-PR / handover gates (for application code changes):**
  1. **PHP syntax lint:** `php -l` across modified/all PHP files.
  2. **Full PHPUnit suite:** `vendor/bin/phpunit` (installed strictly from `composer.lock` via `composer install`; never `composer update`).
  3. **`SC-STD-001` AST audit:** Parser-aware method-length and naming check on all changed/new callables (≤ 10 preferred / ≤ 12 existing / ≤ 15 absolute max physical body lines) plus separate untouched legacy debt inventory.
  4. **Local browser & route checks:** Required when UI, layouts, CSS, routes, or translations change.
  5. **Isolation rules:** Always use isolated `STORAGE_PATH` and `MAIL_TRANSPORT=file`. Never send real mail or contact production services during automated tests.
- **Documentation-only changes:** Verify Markdown links, file paths, target branch, git diff cleanliness, and zero changes to application source or workflows. Do **not** claim unexecuted PHPUnit or browser tests passed.

## 2. CI workflows (`.github/workflows/`)

| Workflow | Trigger | Purpose |
|---|---|---|
| `tests.yml` | `push` (all branches except `main`), `pull_request`, `workflow_call` | Runs locked `composer install` and `vendor/bin/phpunit` on PHP `8.2`, `8.3`, and `8.5`. Read-only; no deployment. |
| `deploy.yml` | `workflow_dispatch` only (`main` only) | Legacy manual PowerWeb SFTP upload and smoke check. Do **not** trigger for VPS releases. |
| `vps-rehearsal.yml` | `workflow_dispatch` only | Manual isolated Docker rehearsal (`ops/vps/test-recovery.sh`, `ops/vps/test-health.sh`, disposable web container). |

## 3. Latest verified evidence ledger

| Date / Scope | Verified checks | Explicitly NOT run / Open | Source |
|---|---|---|---|
| **29 Nov 2026** (`SC-WEB-RELEASE-001` R04) | Linux Docker PHP `8.2.36`, `8.3.37`, `8.5.13`: 108 PHP files linted; 246 tests / 1,743 assertions / 0 failures per runtime; POSIX `0700`/`0600`, symlink, FIFO, and lock-inode concurrency probes passed; `nikic/php-parser v5.9.0` AST audit: 0 violations > 15 lines in changed callables (14 legacy callables inventoried); Chrome & Firefox 32-URL checks passed. | Manual Safari, physical mobile/tablet, NVDA, VoiceOver (`G06`); owner/legal privacy review (`G02`). | [docs/RELEASE-READINESS.md](RELEASE-READINESS.md) |
| **16 Dec 2026** (STRATO VPS cutover) | 251 PHP tests passed on reconciled source pre-cutover; apex & `www` HTTPS and `/release.txt` verified; `/en`, `/nl`, `/nl/contact` returned 200; `/help`, `/hulp` redirected; `/config/app.php` returned 404; synthetic backup/restore & wrong-mount/fingerprint rejections passed. | Independent external IPv6 test; observed Let's Encrypt auto-renewal cycle; live mail Trash placement root cause; off-host backup restore drill. | [docs/STRATO-VPS-MIGRATION-2026-12-16.md](STRATO-VPS-MIGRATION-2026-12-16.md), [ops/vps/README.md](../ops/vps/README.md) |
| **21 Dec 2026** (`SC-STD-003-INT-001` docs only) | Documentation-only branch from `develop` (`6c7f972`); git status/diff scope check; Markdown link verification; `AGENTS.md` word-count check. | PHPUnit, PHP lint, AST audit, and browser checks were **not run** locally (no PHP/application files modified; GitHub `Tests` CI runs automatically on PR). | This integration PR |
| **21 Dec 2026** (PR #27, `a4b9f7e`) | [Post-merge CI](https://github.com/ShivaComputers-nl/shivacomputers-web/actions/runs/50809215232): PHP 8.2/8.3/8.5, 231 tests / 1,390 assertions per runtime, all passed. Candidate runtime unchanged from PR #24; both branch histories preserved. | Fresh Docker rehearsal, physical browser/device and manual accessibility acceptance, off-host restore. | [PR #27](https://github.com/ShivaComputers-nl/shivacomputers-web/pull/27) |
