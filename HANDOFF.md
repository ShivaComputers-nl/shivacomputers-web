# Shiva Computers — Continuation checkpoint

## Current continuation checkpoint — 21 December 2026

**Repair-only website integration candidate.** Source base `main` `3b199f1538f04a2383c474c163f91f1c09b67057`; GitHub `develop` last observed `6c7f972d1a2073429d8374e3c5a5bf535f811121` (behind main by three commits). The candidate was assembled in an offline snapshot. Refresh branch and tree evidence before integration; do not treat snapshot files as a remote commit. Preserve the existing VPS release, mail on PowerWeb, rollback and protected branch rules.

| Phase | Current checkpoint / exit evidence |
|---|---|
| 1 — Integration | Repair-only source is locally present, documentation reconciliation in this package; integration branch, complete bounded delta, branch synchronization proposal and independent acceptance remain to be verified. No GitHub write follows merely from this record. |
| 2 — Tests | Nine test files reconciled; two obsolete software/portfolio test files retired. Seven security/reliability tests preserved byte-for-byte. Focused local checks passed after source cleanup; official PHPUnit remains pending CI because the offline kit lacks locked development dependencies. Linux runtime verification remains pending. |
| 3 — UI review | Review launcher supports local EN/NL desktop/mobile walkthrough with synthetic enquiry. Browser, accessibility, copy and owner approval remain gates. |
| 4 — Linux staging | PHP 8.5 VPS build and local Compose no longer reference the retired data directory; both Compose syntax checks passed. Docker engine permission prevents local runtime rehearsal. Pin/verify dependencies, use isolated file transport/queue, check 18 canonical URLs and all special/private routes, backup/rollback readiness. A local run is not proof of production. |
| 5 — Release | Pending exact staged candidate acceptance, owner approval and verified deployment window. Retain prior image, DNS, storage, mail, PowerWeb fallback and unrelated services. |

Current business boundary: .nl repair support only, SannaSoft software/portfolio, .org project overview, bookkeeping independent. Keep SannaSoft redirects pending confirmed equivalent EN/NL destinations and retain remote-branch historic portfolio images. Older product-site menus may link to retired portfolio paths; record compatibility dependency, do not change other repositories automatically.

The source-level review is not a fresh production audit, and the 16 December migration evidence is not evidence that the repair-only design has been released. Consult the separate offline review kit, [route contract](docs/WEBSITE_SITEMAP.md), [VPS operations](ops/vps/README.md), and [cutover record](docs/STRATO-VPS-MIGRATION-2026-12-16.md).

Prior checkpoints retained below are historical. The former 32-URL/two-division scope and PowerWeb workflow are superseded for this candidate; the old acceptance documents remain evidence for their exact prior releases only.

---

## Current checkpoint (3 December 2026, SC-WEB-DEPLOY-001)

| Item | State |
|---|---|
| `develop` | R04 redesign integrated; PR #14 (manual-only deploy, PHP 8.2/8.3/8.5 CI), PR #15 (release folders, shared storage, root `.htaccess` deny), and PR #16 (pre-launch docs cleanup) merged; `shared/.htaccess`, upload retry/pipefail, and full 32-route + `shared/storage` smoke hardening added; Draft PR #17 (`develop` → `main`) staged |
| `main` / live | `9e18f6ac194a3e43205b2c243c821d5430cdfba0`, pre-redesign; `Deploy to STRATO` disabled |
| GitHub protection | `production` environment: required reviewer, no admin bypass, `main` only, `STRATO_SFTP_PASSWORD` environment-scoped (rotated 29 Nov). `Protect main` requires the three `phpunit (PHP x.y)` checks |
| STRATO (B1) | PowerWeb Advanced; PHP 8.5; deploy user SFTP-only; BackupControl daily; AVV signed 16-06-2026. Sibling domains moved off the webspace root on 29 Nov; the technical host name is covered by the root `.htaccess` in PR #15 and a support request |
| Release method | [PRODUCTION-RELEASE-RUNBOOK](docs/PRODUCTION-RELEASE-RUNBOOK.md): upload → panel switch → smoke → rollback by switching back |

**Open before launch:** owner content and legal review of the privacy page (G02), manual Safari/device/NVDA/VoiceOver checks (G06), a `develop` → `main` merge, and the first release in an owner-chosen window with the one-time storage move.

*The R04 checkpoint below is history.*

**Checkpoint SC-WEB-RELEASE-001 R04 (29 November 2026).** Authorized final security closeout (`R04-F01` stable non-unlinked lock identity, `R04-F02` dangling/live symlink & unexpected filesystem object validation, `R04-F03` 139-file rehearsal reconciliation) and isolated Linux Docker runtime verification across PHP `8.2.36`, `8.3.37`, and `8.5.13` completed atop `develop` (`ff90aafe4af6da1db46dcf95e00f4b4504f2df34`, tree `c43585c332dc9be4bccf4528ccb7c68dd3d53034`), superseding R03 candidate `4d92cb045e04fbd7abe95b8bf7232248d86a9060`. Production `main` (`9e18f6ac194a3e43205b2c243c821d5430cdfba0`) and STRATO remain unchanged. No GitHub writes, pushes, PRs, merges, CI triggers, workflow edits, or STRATO modifications were performed.

## Current checkpoint (`SC-WEB-RELEASE-001` R04 final security closeout & Linux runtime verification)

| Item | State |
|---|---|
| Baseline `develop` | `ff90aafe4af6da1db46dcf95e00f4b4504f2df34` (tree `c43585c332dc9be4bccf4528ccb7c68dd3d53034`, 133 tracked files) |
| Production `main` | `9e18f6ac194a3e43205b2c243c821d5430cdfba0` (tree `03a9286ccf9ca4937adfec2bd7005f9768fe33c6`, 116 tracked files) — unchanged |
| Superseded prior candidates | R01 `2e31db50...` (tree `72921fbf...`); R02 `ede51a41...` (tree `c63a38d7...`); R03 `4d92cb04...` (tree `68a5c9f3...`) |
| Scope compliance | Strictly within original R1.1 `SCOPE.json` (`28/33` modify-only, `6/6` create-only, `100/100` protected baseline files byte-identical, `composer.lock` and `.github/workflows/deploy.yml` untouched) and strict R04 11-path working subset |
| R04 security closeout | `R04-F01` atomic `@link()` lock publishing with zero lock-file unlinking (single stable inode preserved across retries/contention); `R04-F02` `is_link()` + `lstat()` before absence checks + `fstat()` inode/type/mode checks + path traversal guard rejecting live/dangling symlinks, dirs, FIFOs, sockets, and devices; `R04-F03` 139-file rehearsal reconciliation; explicit process-crash vs. power-loss durability and PHP `O_NOFOLLOW` TOCTOU documentation |
| Owner decisions (`OD-01`–`OD-07`) | Preserved intact (all 5 portfolio rights confirmed by owner, confirmed business facts, Remote enquiries-only, exact EN/NL accepted-for-delivery headings, revised privacy/retention draft, PHP 8.5 target & confirmed STRATO settings, email forwarding deferred) |
| Separate `SC-WEB-DEPLOY-001` | Preparation-only proposal preserved in Evidence archive (`10-SC-WEB-DEPLOY-001-PROPOSAL.md`); `deploy.yml` untouched |
| Linux Docker PHP 8.2 / 8.3 / 8.5 | **All 3 runtimes passed** on Debian GNU/Linux 13 (`ext4` Docker volumes, unprivileged `uid=33 www-data`, `--network=none`, pinned digests, locked `composer install` + `check-platform-reqs`, verified cleanup): **246 tests, 1,743 assertions, 0 failures, 0 errors, 0 skipped** per runtime + all native POSIX `0700`/`0600`, FIFO, symlink, stable-lock-inode, and barrier-concurrency probes `true` (`11-LINUX-PHP-82-83-85-RUNTIME-MATRIX.md`). Live STRATO PHP `8.5` web SAPI/hosting checks remain **NOT RUN**. |
| `SC-STD-001` AST audit | `nikic/php-parser v5.9.0`: **0 violations > 15 body lines**, **0 naming findings** across all changed/new callables; 14 untouched legacy callables > 15 lines inventoried separately |
| Browser & route checks | Chrome `158.0.8127.37` (32 URLs, 9 widths `320`–`1440` px + 200% zoom: `0` overflows, `0` contrast failures, 3px focus, native `<details>`, EN↔NL switch) + Firefox `161.0`; 32-URL + 12 special-route smoke matrix and reconciled **139-file** synthetic deploy/interruption/rollback rehearsal green |
| Independent review | **Pending** independent ChatGPT acceptance of R04 `SC-WEB-RELEASE-001-R04-Candidate.zip` and `SC-WEB-RELEASE-001-R04-Evidence.zip` |

**Next actions (independent review, owner, and production gates only):**

1. Independent ChatGPT acceptance of R04 `SC-WEB-RELEASE-001` candidate and evidence archives (`G01`).
2. Final owner review of revised bilingual copy + independent legal review of privacy statement & STRATO AVV/DPA (`G02`).
3. Live STRATO PHP `8.5` web SAPI, extensions, private storage permissions, SSH/atomic-switch/barrier capability proof, and mail SPF/DKIM/DMARC verification (`G05`).
4. Separate scoped grant for `SC-WEB-DEPLOY-001` workflow hardening (`F06` staged deployment/rollback + `F07` 32+22 smoke verifier, `G04`) after STRATO capability evidence.
5. Manual checks in unavailable environments (**NOT RUN**): Safari (macOS/iOS), physical mobile/tablet devices, NVDA, and VoiceOver (`G06`).
6. Explicit separate owner grants for `develop` integration (`G03`) and `main` production deployment (`G07`–`G09`, merging to `main` triggers `.github/workflows/deploy.yml`).

---

## Historical checkpoint (SC-WEB-R02, 25 November 2026)

| Item | State |
|---|---|
| `develop` | `4745e8041def8bb130c642e94b6704d5d1472fd1` — SC-MASTER-001 merged via PR #12 |
| `main` / production | `9e18f6ac194a3e43205b2c243c821d5430cdfba0` — unchanged, redesign not deployed |
| Packages | P01, P03, P02, P04(A), P05 complete; each independently accepted (findings recorded in the acceptance record) |
| Implementation scope | 24 modified + 17 created files; all 87 program-protected baseline files verified unchanged |
| Local tests | 208 tests / 1,525 assertions OK (original implementation record) |
| GitHub CI (workflow "Tests") | 45680923313 (push, feature branch, `03c0718`), 45681007312 (pull request, `03c0718`), 45681277051 (push, develop, `4745e80`) — all success |
| Independent review SC-MASTER-001-IR02 | 22 accepted, 8 partial, 0 failed (owner-supplied disposition; the review artifact is not stored in this repository) |
| Release preparation | SC-WEB-R02: Shiva Remote status and `products.remote.tag` set to "On request" / "Op aanvraag"; contact metadata generalized; documentation reconciled |

**Do not repeat completed packages.** Next actions are owner and production gates only:

1. Owner approval of public EN/NL copy and product statuses (including implementer-added labels listed in the acceptance record).
2. Manual Safari/Firefox, phone and screen-reader (NVDA/VoiceOver) checks.
3. STRATO verification: PHP ≥ 8.2, document root `public/`, HTTPS, storage outside web root, backup and rollback rehearsal, one owner-approved contact-form test message.
4. Separate owner grant to merge `develop` into `main` (this triggers the STRATO deployment workflow); post-deploy smoke check.
5. Refresh the `shiva-nav/README.md` opening banner (still the P01 wording) under a later scoped documentation grant; it was outside the R02 path list.
6. Later and separately: option B (`/services` 301 plus `deploy.yml` smoke-check change); shared navigation 2.0.0 for the rescue and assist sites; recovery domain migration.

Historical P01 sections below are kept unchanged as provenance.

## Provenance and authority

Reference: `develop` `f5eff3cf5fe1d7e5fe50960b99ec5b74b43033e8`; `main` `9e18f6ac194a3e43205b2c243c821d5430cdfba0`; both tree `03a9286ccf9ca4937adfec2bd7005f9768fe33c6` (116 tracked blobs), refreshed 25 November 2026. Repository: https://github.com/ShivaComputers-nl/shivacomputers-web (ID 1444462366).

SC-D01–08 / SC-R01–04 approved. On 25 November 2026 the owner approved SC-MASTER-001 revision 1.0, SC-MD01–08 and compatibility option A, and authorized the bounded local program P01-R01/P01 → P03 → P02 → P04(A) → P05 in an isolated detached workspace. No GitHub write, branch, commit, CI or deployment is authorized; no commit or candidate Git tree exists. Parent future scope 29 baseline M + 17 C = 46 unique paths. The exact parent package inventory is in [architecture](docs/ARCHITECTURE.md).

## Read first

[README](README.md), [specification](SPECIFICATION.md), [business architecture](docs/BUSINESS_ARCHITECTURE.md), [sitemap](docs/WEBSITE_SITEMAP.md), [technical architecture](docs/ARCHITECTURE.md), [shared navigation](shiva-nav/README.md), [agent instructions](AGENTS.md). Current source prevails for current behavior. Refresh refs and inspect local work before future execution.

## Current source versus target (history, superseded by Current checkpoint)

*Superseded: P01–P05 are complete and merged; see Current checkpoint above.*


Existing PHP 8.2+/Composer/FastRoute layered MVC, seven pages per language, four cards, grouped menu, file repositories, contact validation/mail fallback, private storage, SEO, tests and CI/deployment workflow. New target: equal development and support divisions, local product introductions, Recovery family/Rescue compatibility, shared nav retention, independent product releases and no public infrastructure. Stable English slugs under EN/NL. Source does not yet implement target. No runtime tests, current CI or live checks performed.

## Package sequence and next assignment (history, superseded by Current checkpoint)

*Superseded: do not execute the P03 assignment below; it was completed in PR #12.*


P01 documentation → independent review → P03 route foundation → P02 homepage → P04(A) shared nav (keeps /services 200) → P05 final acceptance → separate publication and production approval. Each package proceeds only after independent acceptance of the previous one. Implementation status is recorded in `docs/WEBSITE_ACCEPTANCE.md` (P05). P03 assignment: refresh baseline, verify exact paths, Page/DI and fixed routes, preserve seven current pages and /services 200, add nine logical routes in both languages, exact transitional sitemap and tests, preserve old cards/menu and security. Report necessary scope changes before editing. No automatic execution.

## Outstanding limitations and stop conditions

No live domain, STRATO hosting, current CI, legal compliance or other product repository audit established. Shared navigation authority across existing copies unresolved. Product availability, legal copy, licensing, release, actual visual evidence pending. The original 46-path inventory is mechanically verified at the reference tree; revised package repetitions are planning proposals and require execution-baseline verification. No application, GitHub, hosting or DNS changes made. This local checkpoint is not a published GitHub record.

Prior Assist issue publication returned 403; website write permissions not tested here. Full organization inventory and shared navigation authority unresolved; no renames or DNS migration. Product status, licensing, privacy, accessibility and deployment verification pending. Main push or workflow_dispatch can deploy STRATO; PR/non-main pushes can trigger CI. Stop on source drift, local conflicts, scope/security changes or unsafe operations; separate approval for publication and production. No fabricated commit, CI run or issue number. P01 acceptance remains pending independent review; attached evidence is candidate self-check, not independent acceptance.
