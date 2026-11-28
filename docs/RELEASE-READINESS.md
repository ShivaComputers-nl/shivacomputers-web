# Shiva Computers Website — Release Readiness & R03 Audit

**Assignment:** `SC-WEB-RELEASE-001` revision 1.1 (bounded local remediation, verification and release preparation).  
**Status:** Local candidate pending independent ChatGPT review and explicit owner release authorization. **Not deployed.** `main` and STRATO production remain unchanged.

---

## 1. Pinned Repository Provenance

| Ref / Artifact | Commit SHA | Tree SHA | Tracked Files |
|---|---|---|---|
| Baseline `develop` (`origin/develop`) | `ff90aafe4af6da1db46dcf95e00f4b4504f2df34` | `c43585c332dc9be4bccf4528ccb7c68dd3d53034` | 133 |
| Production `main` (`origin/main`) | `9e18f6ac194a3e43205b2c243c821d5430cdfba0` | `03a9286ccf9ca4937adfec2bd7005f9768fe33c6` | 116 |
| Merge-base (`develop` / `main`) | `f5eff3cf5fe1d7e5fe50960b99ec5b74b43033e8` | `03a9286ccf9ca4937adfec2bd7005f9768fe33c6` | 116 |

- `develop` and `main` diverged `4 ahead / 11 behind` prior to this assignment; no merge, rebase, branch mutation, push, PR or CI trigger was executed.
- All work executed in an isolated detached worktree; all 100 `SCOPE.json` protected paths remain byte-identical, `composer.lock` is unchanged (28 locked packages), and Shiva DevOps Manager (SDM) is completely separate and unreferenced.

---

## 2. R03 Audit Findings & Dispositions

| ID | Severity | Baseline Location | Finding & Reproduction | Mitigation & Disposition |
|---|---|---|---|---|
| **F01** | High | `src/Services/FileRateLimiter.php:27-57` (baseline) | **Rate limiter failed open.** Unwritable directory, failed `fopen()`, failed `flock()`, or corrupt JSON silently returned `true` (allowed), permitting unlimited contact submissions and mail dispatch during storage faults. | **Fixed in candidate.** `IRateLimiter::attempt()` now returns explicit constants (`ALLOWED`, `LIMITED`, `UNAVAILABLE`). `FileRateLimiter` fails closed with `UNAVAILABLE` (HTTP 503 via `ContactController`), preserving existing state and logging a sanitized reason only. Verified by `FileRateLimiterTest` and `ContactReliabilityTest`. |
| **F02** | High | `src/Services/FileRateLimiter.php`, `src/Services/FileMailer.php`, `src/Framework/Storage.php` (baseline) | **Unchecked lock, I/O and key persistence.** `FileRateLimiter` ignored `flock`, `stream_get_contents`, `ftruncate`, `fwrite` short writes, `fflush`, and oversized/corrupt payloads. `FileMailer` wrote directly via `file_put_contents` without atomic rename or `0600` perms. `Storage::secret()` had a non-locked read-then-write race and accepted malformed keys. | **Fixed in candidate.** `FileRateLimiter` checks open, exclusive lock, size bound (1 MiB), JSON validity, schema, rewind, truncate, full byte write, flush, and `0600` permissions; verified under 8-process parallel PHP concurrency (`SC-REL-RL08`). `FileMailer` writes atomically to a sibling temp file with exact-byte verification, `fflush`, `0600` chmod, `rename`, and temp cleanup. `Storage::secret()` uses locked atomic creation and strict 64-hex validation. |
| **F03** | High | `src/Services/ContactFormService.php:37-45`, `src/Framework/FormToken.php:23-51` (baseline) | **Invalid token produced apparent success; future timestamps accepted.** Submitting a forged/tampered token returned `ContactResult::sent()` (redirecting to `?sent=1`) indistinguishable from delivery. `FormToken::check()` did not reject future timestamps (`$age < 0` fell into `TOO_FAST` or bypassed bounds if minAge=0) and did not guard empty secrets or non-hex signatures. | **Fixed in candidate.** `FormToken` guards empty secret and invalid age bounds, rejects future timestamps as `INVALID`, enforces strict 64-hex HMAC verification, and checks exact min/max boundaries. `ContactFormService` returns explicit `INVALID_TOKEN`, `TOO_FAST`, and `EXPIRED` outcomes (HTTP 422 with clear EN/NL guidance and preserved user input) and separates deliberate `HONEYPOT` handling from genuine errors. |
| **F04** | High | `src/Services/NativeMailer.php:24-47`, `src/Services/FileMailer.php`, `src/Controllers/ContactController.php` (baseline) | **Unverified fallback persistence & false delivered claim.** `NativeMailer` logged `saved to storage/unsent/` before calling `FileMailer::send()` without verifying persistence, returned `true` as if mail succeeded, and did not distinguish transport acceptance, stored fallback, uncertain transport exception, or complete failure. | **Fixed in candidate.** `IMailer::send()` returns explicit outcomes (`ACCEPTED_BY_TRANSPORT`, `STORED_FALLBACK`, `UNCERTAIN`, `FAILED`). `NativeMailer` executes fallback *before* logging, verifies actual fallback status, catches transport `\Throwable` as `UNCERTAIN` without duplicate fallback, and emits sanitized logs with zero PII/body. `ContactController` redirects stored fallbacks to `?stored=1` with a truthful warning banner (`.form-alert--warning`) and maps `UNCERTAIN`/`FAILED` to HTTP 503. |
| **F05** | Medium | `config/app.php:12` (baseline) | **`content_approved = true` is not redesign approval.** The existing boolean controls `robots.txt` / meta robots (asserted by protected `tests/Feature/SeoTest.php`) and must not be misrepresented as owner approval of redesigned copy. | **Fixed in candidate.** `config/app.php` preserves `'content_approved'` defaulting to `true` (overridable via `CONTENT_APPROVED=false` for non-indexed preview) and introduces an explicit `'redesign_content_approval'` contract (`status => 'pending_owner_approval'`, `approved_commit => null`, `register => 'docs/CONTENT-APPROVAL.md'`). |
| **F06** | High | `.github/workflows/deploy.yml:72-84` (protected) | **In-place SFTP mirror with `--delete` risks partial live state.** Seven sequential `lftp mirror --reverse --delete` commands mutate the live directory in place; network drop or failure mid-run leaves mixed code/templates/vendor on STRATO. | **Documented & rehearsed locally (workflow protected).** `.github/workflows/deploy.yml` was not modified. `docs/STRATO-DEPLOYMENT-SAFETY.md` defines versioned manifest verification, pre-deploy backup, interruption recovery, safe maintenance fallback, rollback, and local synthetic rehearsal evidence. |
| **F07** | Medium | `.github/workflows/deploy.yml:86-103` (protected) | **Incomplete post-deploy smoke checks.** Live workflow checks only 8 URLs (`/en`, `/nl`, `/en/services`, `/en/remote-support`, `/en/contact`, `/config/app.php`, `/sitemap.xml`, `/robots.txt`), omitting all 18 new division routes, `/nl/*` equivalents, redirects, canonical/hreflang, and security headers. | **Documented & verified locally (workflow protected).** `docs/STRATO-DEPLOYMENT-SAFETY.md` specifies the complete 32-URL + legacy + redirect + private-path smoke matrix, verified locally in `route-smoke-matrix.json`. |
| **A01** | Low | `src/Views/Portfolio/index.php:10`, `src/Views/Partials/project-card.php` (protected) | **Heading-level skip on portfolio pages.** `/en/portfolio` and `/nl/portfolio` render `<h1>` followed directly by `<h3>` project card titles without an intervening `<h2>`. | **Open (protected baseline path).** Detected by Chrome DOM audit on 2 of 32 pages; left untouched to preserve 100 protected paths. Proposed for a small future accessibility amendment. |
| **A02** | Low | `data/projects.php:76-90`, `shiva-nav/README.md:1-7` | Minor array indentation inconsistency on `Bid Shop` in `data/projects.php` and stale P01 banner in `shiva-nav/README.md` (R02 handoff item #5). | **Fixed in candidate.** Normalized formatting and updated `shiva-nav/README.md` opening status accurately. |

---

## 3. Contact Form Threat Model, Delivery Semantics & Retention

### 3.1 Cross-Origin Anonymous Form Threat Model (`SC-REL-CS07`)
- **Explicit boundary:** `FormToken` is a stateless HMAC-SHA256 signed timestamp anti-spam control, **not** a session-bound CSRF token. The website sets zero cookies and has no authenticated user sessions.
- **Residual risk:** Because protected `src/Framework/Request.php` does not capture `Origin` or `Sec-Fetch-Site` headers, a malicious third-party site that first fetches a fresh token (if CORS/proxy allowed) or induces a cross-origin form POST cannot be blocked by session-bound CSRF validation.
- **Active in-scope controls:**
  - `Content-Security-Policy` includes `form-action 'self'` and `frame-ancestors 'none'` (`SecurityHeadersMiddleware`).
  - Signed timestamp token (`HMAC-SHA256` with private 256-bit `storage/app.key`) enforces minimum 3-second fill time, 2-hour expiry, and rejects future timestamps and tampered signatures (`HTTP 422`).
  - Hidden honeypot field silently drops automated bot submissions (`ContactResult::HONEYPOT`) without mail delivery.
  - Fail-closed keyed-hash rate limiter caps submissions at 5 per visitor per rolling hour.
  - Strict field validation (length, RFC email check, control-character header-injection rejection, array-value rejection at controller boundary) and HTML output escaping.
- **Future optional hardening (outside current protected scope):** Adding `Origin` / `Sec-Fetch-Site` inspection in `src/Framework/Request.php` and `ContactController` under a separate scoped amendment.

### 3.2 Replay, Duplicate & Mail Delivery Semantics (`SC-REL-CS06`, `SC-REL-MS01–05`)
- **No exactly-once guarantee:** Stateless form tokens can be replayed within their 2-hour window up to the 5/hour rate limit. This bounded behavior is intentional for a cookie-free public contact form and is documented accurately without claiming single-use tokens or exactly-once inbox delivery.
- **Explicit delivery states:**
  1. `ACCEPTED_BY_TRANSPORT` (`?sent=1`): PHP `mail()` (or dev primary `FileMailer`) accepted the message for delivery; this confirms transport handoff, not recipient inbox delivery. PRG redirect prevents duplicate submission on browser refresh.
  2. `STORED_FALLBACK` (`?stored=1`): Primary `mail()` returned `false` and atomic `FileMailer` fallback persisted the message to `storage/unsent/`. Visitor receives a truthful warning banner advising direct email/phone for urgent requests.
  3. `UNCERTAIN` (`HTTP 503`): Primary transport threw an exception/error; no automatic fallback or retry is triggered so duplicate delivery is avoided, and the visitor is advised to wait or use email/phone.
  4. `FAILED` (`HTTP 503`): Both primary transport and fallback persistence failed; no false success or storage log is emitted.
  5. `UNAVAILABLE` (`HTTP 503`): Rate limiter storage fault; no mail delivery occurs.

### 3.3 Private Storage Retention, Recovery & Disposal Policy (`SC-REL-MS07`)
- **Location:** `storage/` (`app.key`, `ratelimit.json`, `unsent/*.json`) MUST remain outside `public/` with restrictive permissions (`0600` files, `0700` directory where supported by hosting).
- **Proposed operational policy (owner approval required before go-live):**
  - `storage/unsent/*.json` (fallback customer messages): Check at least once per working day when `NativeMailer` logs a fallback event; transcribe/reply via normal business email; delete the processed JSON file within **14 calendar days** of handling (hard ceiling **30 days** unless legal retention applies).
  - Access restricted strictly to the business owner over verified SFTP/SSH; never commit or attach unsent files to issue trackers, logs or archives.
  - Disposal: remove handled files via SFTP/SSH (`rm`) and confirm absence from temporary local copies; **no production data was accessed or deleted during this local assignment.**
  - `storage/ratelimit.json`: pruned automatically on write; entries older than 1 hour are discarded; contains keyed HMAC-SHA256 digests only, never raw IP addresses.

---

## 4. Five-Repository Read-Only Coordination Summary (`SC-REL-RC01–04`)

All five `ShivaComputers-nl` repositories were inspected read-only (zero writes, zero cross-repo edits, zero SDM mentions across all 5 repositories):

| Repository | Inspected Ref / Commit | Tree SHA | Files | `shiva-nav` Version | Product Status Evidence |
|---|---|---|---|---|---|
| `shivacomputers-web` | `main` `9e18f6ac...` / `develop` `ff90aafe...` | `03a9286c...` / `c43585c3...` | 116 / 133 | `1.0.0` (`main`) / `2.0.0` (`develop`) | Redesign ready for review; not deployed |
| `shiva-assist` | `main` `4614c77d87eafcad44deaeb0b7d07e171e6aade2` | `4273212c...` | 73 | N/A (app repo) | Stage 1 read-only health check in development; rehearsal tags only — **In development** |
| `shiva-assist-site` | `master` `8e51a7633796202eb6f484f3e1a57ad6523eb51f` | `3e8e9daa...` | 69 | `1.0.0` (byte-identical to `main`) | Product site & update API scaffolding; no public GA release gate — **In development** |
| `shiva-rescue-os` | `main` `e689f0769ea4be1e76ecb49226b31e00b455d2ad` | `5871ea38...` | 119 | N/A (OS repo) | Live image & technician tooling in development — **In development** |
| `shiva-rescue-site` | `main` `a7e314217a169b690b913db3a9585d5fbe06773d` | `eae2ad06...` | 33 | `1.0.0` (byte-identical to `main`) | Static bilingual info page; contact/privacy link to main site — **In development** |

- **Shared navigation compatibility:** `shiva-nav 1.0.0` files (`Navigation.php`, `header.php`, `menu.php`, `shiva-nav.css`, `logo.svg`) are byte-identical across `shivacomputers-web` (`main`), `shiva-assist-site` (`master`), and `shiva-rescue-site` (`main`). Under compatibility option A (`/services` HTTP 200), every link emitted by `shiva-nav 1.0.0` on sibling sites continues to resolve cleanly without broken links. Rolling out `shiva-nav 2.0.0` to sibling sites requires separate per-repository grants after confirming canonical source authority (`shivacomputers-web` vs legacy `ShivaComputers_26/shiva-nav`).
- **Isolation verified:** Zero references to Shiva DevOps Manager (SDM) or private infrastructure across all five public repositories.

---

## 5. Verification Summary & `SC-STD-001` Compliance

- **PHPUnit (PHP 8.5.1, locked `phpunit/phpunit 11.5.57`, isolated `STORAGE_PATH`, `MAIL_TRANSPORT=file`):** `234 tests, 1,636 assertions, 0 failures, 0 errors, 0 skipped` (up from 208 baseline tests; includes deterministic open/lock/read/corrupt/write/flush fault injection and 8-process parallel PHP concurrency tests).
- **`SC-STD-001` AST audit (`nikic/php-parser v5.9.0`):** `171` changed/new callables inspected across all modified/created PHP files: **`0` violations > 15 body lines**, **`0` naming findings**, `3` callables in the 13–14 line advisory band (strictly within the 15-line maximum). Legacy unchanged methods exceeding 15 lines (`14` callables) are inventoried separately in the evidence archive without refactoring protected paths.
- **Browser & accessibility checks:** Automated Chrome `158.0.8127.37` audit across all 32 EN/NL URLs and 9 widths (`320`–`1440` CSS px) + 200% zoom (`0` horizontal overflows, `0` WCAG AA contrast failures, `minContrastNormal >= 5.11:1`, visible 3px focus outline, native `<details>` operation without JS, EN↔NL route switch verified) plus Firefox `161.0` headless renders.

---

## 6. Open Release Gates & Owner Decisions Required Before Go-Live

Local verification does **not** authorize publication or production deployment. The following gates remain explicitly **open**:

1. **Independent ChatGPT review & acceptance** of `SC-WEB-RELEASE-001` candidate and evidence archives.
2. **Owner sign-off on bilingual copy, portfolio rights, and legal/privacy text** (`docs/CONTENT-APPROVAL.md`).
3. **Manual assistive technology & device verification (NOT RUN):** Safari (macOS/iOS), real physical mobile/tablet devices, NVDA, and VoiceOver screen-reader checks.
4. **STRATO live hosting verification (NOT RUN):** Actual PHP ≥ 8.2 version and extensions, `public/` document root enforcement, HTTPS/TLS certificate, `storage/` permissions outside web root, pre-deploy backup, and one owner-approved contact-form delivery test.
5. **Explicit owner integration & deployment grant:** Separate authorization to integrate into `develop` / `main` (merging to `main` triggers `.github/workflows/deploy.yml`).
6. **Deferred separate grants:** Option B (`/services` 301 + `deploy.yml` smoke-check update), `deploy.yml` staging/atomic-switch hardening, `shiva-nav 2.0.0` rollout to sibling sites, portfolio `<h2>` heading fix (`A01`), and optional `Origin`/`Sec-Fetch-Site` check in protected `Request.php`.
