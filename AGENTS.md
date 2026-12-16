# Shiva Computers — Agent instructions

**16 December 2026 • Production is live on the STRATO VPS.** Read the
[Phase 1 handover](ops/vps/README.md) and [cutover record](docs/STRATO-VPS-MIGRATION-2026-12-16.md)
before changing the site. PowerWeb retains mail, Bookkeeping and rollback hosting.
The live release is based on 5ccd581 plus the verified three-file footer patch.
The reconciliation commit d67e6f8 includes those source changes. This does not
mean a new image has been built or deployed. Keep production releases manual.
Earlier pre-launch and PowerWeb notes below are historical wherever they conflict.
Do not use the PowerWeb workflow to update the VPS.

## Mandatory engineering standard (`SC-STD-001`)

Every new or modified code change in this repository (and sibling Shiva Computers codebases adopting this standard) MUST comply with **`SC-STD-001`**:

- **Method & callable length:** Prefer at most **12 physical body lines**; absolute maximum **15 physical body lines**, excluding blank lines, comment-only lines, and outer signature/braces. Count nested statements, inner braces, and multiline expressions. This applies equally to **methods, functions, tests, closures, and anonymous functions**.
- **Clean decomposition only:** Do NOT compress multiple statements onto one line, hide complexity in opaque call chains, or create meaningless wrappers. Extract meaningful private methods or cohesive services. Prefer guard clauses, shallow nesting (target 2 levels), at most 4 parameters where practical, explicit strict types, and named constants.
- **No arbitrary refactoring of protected paths:** Inventory legacy length/style violations separately rather than editing untouched or protected files. Preserve security-critical ordering, locking, atomicity, and error handling when extracting methods. Any unavoidable exception must be documented and is non-compliant until separately accepted.
- **Language conventions:**
  - **PHP:** PSR-4 autoloading, PSR-12 formatting, `PascalCase` classes, `camelCase` methods/parameters/properties, `UPPER_SNAKE_CASE` class constants; preserve existing `I`-prefixed interface convention (`IMailer`, `IRateLimiter`, etc.).
  - **C#:** `PascalCase` types/methods/properties/constants, `IPascalCase` interfaces, `camelCase` locals/parameters, `_camelCase` private fields where project convention.
  - **Java:** `PascalCase` types, `camelCase` methods/fields, `UPPER_SNAKE_CASE` constants.
  - **TypeScript:** `PascalCase` types, `camelCase` functions/variables, uppercase constants where appropriate.
- **Domain-intent naming:** Names must clearly express domain intent (e.g., `validateContactMessage`, `isSubmissionAllowed`, `pendingContactMessage`, `ContactDeliveryService`). Avoid vague names (`doStuff`, `temp`, `res`, generic `Manager`/`Helper`). Boolean names describe conditions. Do not rename stable routes, external interfaces, or unrelated symbols purely for style.
- **Architecture & verification:** Apply SOLID, DRY, KISS, YAGNI, encapsulation, dependency injection, strong typing, separation of concerns, and existing MVC boundaries without overengineering. Comments explain *why*. Record parser-aware method-length/naming measurement (tool/version, changed inventory, line counts, naming findings, and separate legacy debt list) in handoff evidence without weakening tests or adding unauthorized tooling dependencies.

## Read first

[Specification](SPECIFICATION.md), [business architecture](docs/BUSINESS_ARCHITECTURE.md), [sitemap](docs/WEBSITE_SITEMAP.md), [technical architecture](docs/ARCHITECTURE.md), [release readiness](docs/RELEASE-READINESS.md), [deployment safety](docs/STRATO-DEPLOYMENT-SAFETY.md), [content approval](docs/CONTENT-APPROVAL.md), [shared navigation](shiva-nav/README.md), [handoff](HANDOFF.md), [README](README.md), and current source. Current source describes implemented behavior; approved documents define target. Report conflicts; do not silently reinterpret authorization. Owner controls scope, security, and releases; implementation agent executes only granted scope; independent reviewer evaluates evidence. No self-acceptance or automatic execution. Keep internal tooling completely separate from this repository.

Reference baseline: `develop` `ff90aafe4af6da1db46dcf95e00f4b4504f2df34` (tree `c43585c332dc9be4bccf4528ccb7c68dd3d53034`, 133 tracked blobs); `main` `9e18f6ac194a3e43205b2c243c821d5430cdfba0` (tree `03a9286ccf9ca4937adfec2bd7005f9768fe33c6`, 116 tracked blobs). Pre-redesign historical reference: `develop` `f5eff3cf5fe1d7e5fe50960b99ec5b74b43033e8`. Repository: https://github.com/ShivaComputers-nl/shivacomputers-web (ID 1444462366).

## Workflow and safeguards — future execution only after authorization

Before changes refresh remote HEAD/tree, inspect local status and PRs read-only; stop on drift or dirty workspace, no stash/reset/clean/rebase. Never push or merge to `main`, trigger `workflow_dispatch`, deploy, or modify hosting, DNS, workflows, or other repositories without an explicit owner grant. All unlisted paths are protected. Do not create `CLAUDE.md` or other unlisted files. Future authorized packages use exact M/C/R paths; no dependencies, framework replacement, or operational changes. Use strict types, explicit mappings, escaped views, EN/NL parity, `SC-STD-001`, and isolated test fixtures. Documentation is not release approval.

Historical grants (completed):
- **SC-MASTER-001 (25 November 2026, merged in PR #12):** Bounded local execution of P01 → P03 → P02 → P04(A) → P05 within 46 listed paths.
- **SC-WEB-R02 (25 November 2026, merged to `develop`):** Remote status set to "On request" / "Op aanvraag" and documentation reconciliation.
- **SC-WEB-RELEASE-001 rev 1.1 (28 November 2026, local candidate pending review):** Bounded local remediation within 33 modify-only + 6 create-only paths (`100` protected baseline files untouched, `composer.lock` unchanged).

## Protected behavior and test rules

Respect exact grant allowlists (`SCOPE.json`); all unlisted paths (including `.github/workflows/*`, `composer.lock`, `src/Framework/Request.php`, `src/Middleware/SecurityHeadersMiddleware.php`, `src/Controllers/RemoteSupportController.php`, `public/index.php`, `public/.htaccess`, portfolio assets, Docker files, and other repositories) remain strictly protected. Preserve no-store help shortcuts, origin URL validation, language behavior, output escaping, security headers, fail-closed rate limiting, atomic file persistence, and explicit delivery/token outcomes. No secrets or customer data in screenshots or logs. Use isolated local storage (`STORAGE_PATH`) and file transport (`MAIL_TRANSPORT=file`), never production mail or live remote portal. Install dependencies strictly from committed `composer.lock` (`composer install`); never run `composer update` without separate authorization. Run PHP lint, full PHPUnit, AST `SC-STD-001` audit, and local browser checks. Do not mark unexecuted checks as pass.

## Required evidence and stop conditions

Report exact starting/result SHA/tree, changed files with mode, protected-path verification, tests executed/pass/fail/skip, `SC-STD-001` AST audit + legacy debt list, screenshots, and explicit open gates. Track all 90 identifiers (`SC-AC01–30`, `HOME-01–12`, `SC-REL-*`). Stop on source drift, insufficient scope, security boundary violation, or unsafe operations. Owner controls release; independent reviewer accepts before publication. Merging to `main` deploys to STRATO and requires a separate owner grant.
