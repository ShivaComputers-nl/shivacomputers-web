# Shiva Computers Website — Release Readiness & R04 Final Security Closeout Audit

**Assignment:** `SC-WEB-RELEASE-001` revision 1.1 + R02 + R03 + R04 Final Security Closeout & Linux Runtime Verification + Owner Decisions `OD-01`–`OD-07`
**Status:** Local R04 candidate pending independent ChatGPT acceptance and explicit owner release authorization. **Not deployed.** `main` (`9e18f6ac...`) and STRATO production remain unchanged.

---

## 1. Pinned Repository Provenance

| Ref / Artifact | Commit SHA | Tree SHA | Tracked Files |
|---|---|---|---|
| Baseline `develop` (`origin/develop`) | `ff90aafe4af6da1db46dcf95e00f4b4504f2df34` | `c43585c332dc9be4bccf4528ccb7c68dd3d53034` | 133 |
| Production `main` (`origin/main`) | `9e18f6ac194a3e43205b2c243c821d5430cdfba0` | `03a9286ccf9ca4937adfec2bd7005f9768fe33c6` | 116 |
| Merge-base (`develop` / `main`) | `f5eff3cf5fe1d7e5fe50960b99ec5b74b43033e8` | `03a9286ccf9ca4937adfec2bd7005f9768fe33c6` | 116 |
| Superseded R01 candidate | `2e31db50942afbb44dd82680522702c8705d891a` | `72921fbf48169bbc502995b5728e7e0ab92cdd05` | 139 |
| Superseded R02 candidate | `ede51a41ebeb0a081fd343215787e251ed99dff8` | `c63a38d70d120a5fd3fea91f6ddcf9a28a8275d4` | 139 |
| Superseded R03 candidate | `4d92cb045e04fbd7abe95b8bf7232248d86a9060` | `68a5c9f3e8804053af7838a2167d870b3941de67` | 139 |

- `develop` and `main` diverged `4 ahead / 11 behind` prior to this assignment; no merge, rebase, branch mutation, push, PR or CI trigger was executed.
- All work executed inside the original isolated detached worktree; all 100 `SCOPE.json` protected paths remain byte-identical, `composer.lock` is unchanged (28 locked packages), and Shiva DevOps Manager (SDM) is completely separate and unreferenced.

---

## 2. R04 Final Security Closeout & Cumulative Remediation Dispositions

| ID | Severity | Location | Finding | R04 Remediation & Disposition |
|---|---|---|---|---|
| **F01** | High | `src/Services/FileRateLimiter.php` | Rate limiter failed open on I/O, lock, or corruption errors. | **Fixed (R01 + strengthened R02–R04).** Returns explicit `IRateLimiter` constants (`ALLOWED`, `LIMITED`, `UNAVAILABLE` → HTTP `503`). Fails closed on all open, lock, permission, symlink/object-type, read, size, empty-existing-file, JSON, schema, write, flush, sync, and rename errors. |
| **F02 / R02 / R03 / R04-F01..F02** | High | `src/Services/FileRateLimiter.php`, `src/Services/FileMailer.php`, `src/Framework/Storage.php` | Unchecked locks/I/O, destructive writes, permission/retry gaps, lock-file unlinking splitting lock ownership (`R04-F01`), and dangling symlink / unexpected filesystem object handling (`R04-F02`). | **Fixed in R02–R04.** Lock files (`app.key.lock`, `rate-limit.json.lock`) are published atomically from pre-`chmod(0600)` sibling temp files via `@link()` and are **never unlinked** during concurrent initialization or failed permission retries, preserving a single stable synchronization inode. `is_link()` + `lstat()` run **before** absence detection to reject live/dangling symlinks, directories, FIFOs, sockets, and devices; `Storage::path()` blocks path traversal outside the isolated private storage root; `fopen('rb+')`/`fopen('rb')` + `fstat()` verify regular-file type, inode/device identity, and `0600` mode; temp files receive verified `chmod(0600)` **before** writing secrets or customer bytes, followed by verified `fwrite`, `fflush`, `fsync` (where supported), and atomic `rename` for **process-crash consistency** while explicitly disclaiming **system-crash / power-loss durability** (no portable PHP parent-directory `fsync`; STRATO write-cache semantics unverified) and residual PHP `open()` without `O_NOFOLLOW` TOCTOU window mitigated by `lstat`+`fstat` inode/type/mode checks. |
| **F03** | High | `src/Services/ContactFormService.php`, `src/Framework/FormToken.php` | Invalid/tampered/future form tokens returned apparent success. | **Fixed.** Rejects tampered, malformed, future-timestamp, too-fast (<3 s), and expired (>2 h) tokens with explicit HTTP `422` (`INVALID_TOKEN`, `TOO_FAST`, `EXPIRED`) and zero mail delivery; separates deliberate `HONEYPOT` handling. |
| **F04** | High | `src/Services/NativeMailer.php`, `src/Services/FileMailer.php`, `src/Controllers/ContactController.php` | Unverified fallback persistence claim & ambiguous transport exception. | **Fixed.** Explicit `IMailer` outcomes (`ACCEPTED_BY_TRANSPORT`, `STORED_FALLBACK`, `UNCERTAIN`, `FAILED`). Fallback executes before logging and verifies atomic persistence; transport `\Throwable` returns `UNCERTAIN` (`HTTP 503`) without duplicate retry; truthful `?stored=1` warning banner and `OD-05` EN/NL acceptance-for-delivery headings. |
| **F05** | Medium | `config/app.php`, `docs/CONTENT-APPROVAL.md` | `content_approved = true` is not redesign approval. | **Fixed + OD-01..07 reconciled.** `content_approved` defaults `true` (overridable via `CONTENT_APPROVED=false`) for SEO compatibility; `redesign_content_approval` keeps `status => 'pending_owner_approval'` and `approved_commit => null` until external sign-off on an accepted candidate. |
| **F06 / F07** | High / Med | `.github/workflows/deploy.yml` (protected) | In-place SFTP `--delete` mirror and 8-URL smoke check. | **Protected (untouched).** Reconciled with `SC-WEB-DEPLOY-001 R01` in `docs/STRATO-DEPLOYMENT-SAFETY.md` and separate bounded implementation proposal (`10-SC-WEB-DEPLOY-001-PROPOSAL.md` in Evidence archive). |
| **R04-F03** | Medium | Evidence rehearsal & candidate references | Historical 136-file rehearsal skipped `.github/*` and `.gitignore`; stale R02/R03 references remained in docs. | **Fixed in R04.** Rehearsal export script fixed (`.git/` exact prefix) and re-run against the 139-file R04 candidate (`candidateFileCount: 139`, `interruptedDeploySimulatedFilesCopied: 69`); stale candidate references reconciled across R04 docs and evidence. |
| **R02-5 / R02-8** | Medium | Evidence JUnit XML & Candidate ZIP export | `<WORKTREE>` broke XML well-formedness; Windows `git archive` converted LF blobs to CRLF. | **Fixed (preserved in R04).** Sanitized JUnit XMLs (Linux PHP 8.2, 8.3, 8.5 + Windows PHP 8.5) are mechanically validated with `xml.etree.ElementTree.fromstring()`. Candidate archive exports exact raw Git blob bytes (`git show <commit>:<path>`) and asserts `0` byte mismatches across all 139 files. |
| **A01** | Low | `src/Views/Portfolio/index.php` (protected) | `/en/portfolio` and `/nl/portfolio` skip `<h2>` (`<h1>` → `<h3>`). | **Open (protected baseline path).** Disclosed honestly for future scoped amendment. |
| **A02** | Low | `data/projects.php`, `shiva-nav/README.md` | Array indentation & stale P01 banner. | **Fixed.** |

---

## 3. Contact Form Threat Model, Delivery Semantics & Retention (`SC-REL-CS06–07`, `SC-REL-MS01–07`, `OD-07`)

- **Cross-origin anonymous form (`SC-REL-CS07`):** `FormToken` is a stateless HMAC-SHA256 signed timestamp anti-spam control, **not** session-bound CSRF. Mitigated by `CSP form-action 'self'`, `frame-ancestors 'none'`, signed 3 s–2 h timestamp, honeypot, fail-closed 5/hr keyed-hash rate limiter, strict validation, and zero authenticated session state. Optional `Origin`/`Sec-Fetch-Site` check in protected `src/Framework/Request.php` remains a future amendment option.
- **Delivery outcomes (`SC-REL-MS01–05`, `OD-05`):** Transport acceptance (`?sent=1`, EN: *"Thank you. Your message has been accepted for delivery."* / NL: *"Bedankt. Uw bericht is geaccepteerd voor verzending."*) confirms handoff to the mail transport only, never guaranteed inbox receipt. Stored fallback (`?stored=1`) displays a truthful warning banner; `UNCERTAIN` (`HTTP 503`) avoids duplicate delivery; `FAILED`/`UNAVAILABLE` return `HTTP 503` without false storage logs.
- **Privacy & retention (`OD-06`, `OD-07`):** Rate-limit IP digests are **keyed cryptographic hashes** (neither encryption nor anonymous data) with a 1-hour active window (actual cleanup requires hosting verification). Fallback messages in private `storage/unsent/` are reviewed each working day, manually deleted within 14 calendar days of handling and generally no later than 30 days from receipt (documenting lawful exceptions); unsuccessful enquiries proposed max 90 days after closure; active customer correspondence retained for service and justified follow-up; financial records follow statutory obligations; planned Remote records require separate approval with screen recording disabled by design. No automated deletion is claimed; no real data was accessed or deleted.

---

## 4. Five-Repository Coordination & Standards (`SC-REL-RC01–04`, `SC-STD-001`, `SC-STD-002`)

- All five `ShivaComputers-nl` repos (`shivacomputers-web`, `shiva-assist`, `shiva-assist-site`, `shiva-rescue-os`, `shiva-rescue-site`) were verified read-only (`0` mutations, `0` SDM mentions). `shiva-nav 1.0.0` is byte-identical on `main`, `shiva-assist-site`, and `shiva-rescue-site`; Option A (`/services` 200) preserves every 1.0.0 link.
- **`SC-STD-001`:** Parser-aware AST inspection (`nikic/php-parser v5.9.0`) verifies `0` violations > 15 body lines and `0` naming findings across all changed/new callables, with untouched legacy methods inventoried separately.
- **`SC-STD-002`:** Automation-first working approach applied (reusable verification/export scripts, bulk remediation, consolidated evidence, explicit boundaries) without treating `SC-STD-002` as an authorization expansion.

---

## 5. PHP Runtime Matrix & Open Release Gates

- **Executed in isolated Linux Docker containers (authorized 29 November 2026 — Debian GNU/Linux 13 trixie, pinned image digests, locked `composer install` + `composer check-platform-reqs`, native Linux `ext4` Docker volume, unprivileged `uid=33 (www-data)`, `--network=none` during test execution, `MAIL_TRANSPORT=file`, verified container/volume cleanup):**
  - **PHP `8.2.36`** (`php@sha256:82eed64c...`): `108` PHP files linted cleanly; **246 tests, 1,743 assertions, 0 failures, 0 errors, 0 skipped**; native POSIX `0700`/`0600`, stable lock inode, dangling/live symlink, FIFO, and multi-process barrier contention checks all verified.
  - **PHP `8.3.37`** (`php@sha256:a59cecda...`): `108` PHP files linted cleanly; **246 tests, 1,743 assertions, 0 failures, 0 errors, 0 skipped**; all native POSIX & concurrency checks verified.
  - **PHP `8.5.13`** (`php@sha256:e33c9c49...`): `108` PHP files linted cleanly; **246 tests, 1,743 assertions, 0 failures, 0 errors, 0 skipped**; all native POSIX & concurrency checks verified.
- **Also executed locally on Windows host:** PHP `8.5.1` CLI + locked `phpunit/phpunit 11.5.57` (**246 tests, 1,719 assertions, 0 failures, 0 errors, 0 skipped**; Windows lacks native POSIX `0700`/`0600` mode enforcement, which is verified on native Linux above).
- **Explicitly NOT RUN / Open Gates (not established by local Docker verification):**
  1. Live **STRATO PHP 8.5** web SAPI, hosting extensions, private storage permissions outside public root, SSH/atomic-switch/barrier capability proof, AVV/DPA, and mail SPF/DKIM/DMARC verification (`G05`).
  2. Final revised-copy owner review & independent legal review of bilingual privacy copy (`G02`).
  3. Manual **Safari**, real physical mobile/tablet device, **NVDA**, and **VoiceOver** checks (`G06`).
  4. Independent ChatGPT acceptance of R04 candidate & evidence (`G01`), separate `develop` integration grant (`G03`), separate `SC-WEB-DEPLOY-001` workflow hardening grant (`G04`), and explicit production deployment grant (`G07`–`G09`).
