# Shiva Computers Website — Agent Instructions

## 1. Governance and authorization

- **Repository:** `ShivaComputers-nl/shivacomputers-web` (GitHub ID `1444462366`).
- **Owner:** Shiva Lamichhane controls scope, business direction, security boundaries, and production releases.
- **Role separation:** Implementation agents execute only explicitly granted scope; an independent reviewer evaluates evidence before acceptance. No self-acceptance and no automatic deployment. Keep internal tooling outside this repository.
- **Source vs. target:** Current source code defines implemented behavior; approved documents define target state. Report conflicts explicitly rather than silently reinterpreting authorization.
- **Production notice (16 December 2026):** Production is live on the STRATO VPS (based on `5ccd581` plus the verified three-file footer patch; PowerWeb retains mail, Bookkeeping, and rollback hosting). Do **not** use the legacy PowerWeb `.github/workflows/deploy.yml` workflow to update the VPS.
- **Resolved historical conflicts:**
  - *Multi-agent instruction files:* Earlier instructions prohibited creating `CLAUDE.md` or unlisted files. Owner authorization `SC-STD-003-INT-001` explicitly created `CLAUDE.md`, `.github/copilot-instructions.md`, and the `docs/` state/standard files. Outside an explicit owner grant, all unlisted paths remain protected.
  - *`main` merge vs. deployment:* Earlier instructions stated that merging to `main` deploys to STRATO. In fact, `.github/workflows/deploy.yml` is `workflow_dispatch`-only (manual PowerWeb workflow) and production now runs on the STRATO VPS. Both merging to `main` and any production deployment still require separate explicit owner grants.
  - *Baseline and history:* Stale baseline SHAs and completed grant history (`SC-MASTER-001`, `SC-WEB-R02`, `SC-WEB-RELEASE-001`) have been moved to [docs/DECISIONS.md](docs/DECISIONS.md) and [docs/PROJECT_STATE.md](docs/PROJECT_STATE.md).

## 2. Current project entry point

Read **only** these files first at the start of every task:
1. This file (`AGENTS.md`).
2. [docs/PROJECT_STATE.md](docs/PROJECT_STATE.md) — current branch baseline, production status, architecture, blockers, and boundaries.
3. [docs/NEXT_TASKS.md](docs/NEXT_TASKS.md) — authorized backlog and owner-gated items.

Load additional documentation **only when relevant to your task**:

| Task area | Authoritative reference |
|---|---|
| Resource optimization rules | [docs/standards/SC-STD-003.md](docs/standards/SC-STD-003.md) |
| Testing & verification rules | [docs/VERIFICATION.md](docs/VERIFICATION.md), [docs/RELEASE-READINESS.md](docs/RELEASE-READINESS.md) |
| Decisions & historical grants | [docs/DECISIONS.md](docs/DECISIONS.md), [HANDOFF.md](HANDOFF.md) |
| **Mandatory before infra / deploy / VPS / production-facing changes** | [ops/vps/README.md](ops/vps/README.md), [docs/STRATO-VPS-MIGRATION-2026-12-16.md](docs/STRATO-VPS-MIGRATION-2026-12-16.md) |
| Legacy PowerWeb rollback / runbook | [docs/STRATO-DEPLOYMENT-SAFETY.md](docs/STRATO-DEPLOYMENT-SAFETY.md), [docs/PRODUCTION-RELEASE-RUNBOOK.md](docs/PRODUCTION-RELEASE-RUNBOOK.md) |
| Application architecture & routes | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/WEBSITE_SITEMAP.md](docs/WEBSITE_SITEMAP.md), [SPECIFICATION.md](SPECIFICATION.md) |
| Business direction & copy approval | [docs/BUSINESS_ARCHITECTURE.md](docs/BUSINESS_ARCHITECTURE.md), [docs/CONTENT-APPROVAL.md](docs/CONTENT-APPROVAL.md) |
| Shared navigation (`shiva-nav`) | [shiva-nav/README.md](shiva-nav/README.md) |

## 3. Mandatory engineering standards (`SC-STD-001`)

Every new or modified code change MUST comply with **`SC-STD-001`**:

- **Method & callable length:** Preferred target **10** physical body lines; existing preferred threshold **12**; absolute maximum **15** physical body lines (excluding blank lines, comment-only lines, and outer signature/braces; counting nested statements, inner braces, and multiline expressions). Applies equally to **methods, functions, closures, anonymous functions, and tests**.
- **Clean decomposition:** Never compress multiple statements onto one line, hide complexity in opaque call chains, or add meaningless wrappers. Extract meaningful private methods or cohesive services. Prefer guard clauses, shallow nesting (target ≤ 2 levels), ≤ 4 parameters where practical, explicit strict types, and named constants.
- **Design principles:** Apply SOLID, DRY, SRP, KISS, YAGNI, separation of concerns, dependency injection, strong typing, secure by design, least privilege, and existing MVC boundaries without overengineering. Comments explain *why*.
- **Protected & legacy code:** Do not arbitrarily refactor untouched or protected files. Inventory legacy length/style violations separately. Preserve security-critical ordering, locking, atomicity, and error handling during extraction. Unavoidable exceptions must be documented and remain non-compliant until separately accepted by the owner.
- **Language conventions:**
  - **PHP:** `declare(strict_types=1)`, PSR-4 autoloading, PSR-12 formatting, `PascalCase` classes, `camelCase` methods/parameters/properties, `UPPER_SNAKE_CASE` class constants, `I`-prefixed interfaces (`IMailer`, `IRateLimiter`), EN/NL parity (`translations/en.php` and `translations/nl.php`).
  - **C# / Java / TypeScript (shared Shiva Computers standard):** `PascalCase` types, `IPascalCase` C# interfaces, `camelCase` methods/fields/locals (C# `_camelCase` private fields), `UPPER_SNAKE_CASE` constants.
- **Domain-intent naming:** Use clear domain names (`validateContactMessage`, `isSubmissionAllowed`, `ContactDeliveryService`). Avoid vague names (`doStuff`, `temp`, `res`, generic `Manager`/`Helper`). Boolean names describe conditions. Do not rename stable routes or external interfaces purely for style.

## 4. Resource optimization (`SC-STD-003`)

Follow [docs/standards/SC-STD-003.md](docs/standards/SC-STD-003.md) to minimize token and tool waste:

- Inspect only relevant source files and dependencies; never scan the entire repository automatically.
- Avoid re-reading unchanged files; reuse verified evidence when still applicable.
- Prefer targeted inspection commands (`git status --short`, `git diff --stat`, `git diff --name-only`, `git log -5 --oneline`, `rg`). Exclude `vendor/`, generated files, binaries, build outputs, and irrelevant logs.
- Use lightweight models for routine edits and stronger reasoning for complex or security-sensitive tasks. When resource limits approach, save a safe checkpoint and concise handover instead of restarting.

## 5. Implementation workflow

Follow an implementation-first workflow (skip redundant planning phases when approved requirements already exist):

1. Read `AGENTS.md`, `docs/PROJECT_STATE.md`, and `docs/NEXT_TASKS.md`.
2. Confirm the authorized task, target branch, and exact file scope (`SCOPE.json` or M/C/R allowlist where provided).
3. Inspect only the relevant files and dependencies.
4. Implement the smallest complete, `SC-STD-001`-compliant solution.
5. Run required verification (targeted checks during iteration; full mandatory gates before PR/handover).
6. Resolve relevant failures without weakening security or tests.
7. Update project state documentation if within authorized scope.
8. Report concise results.

## 6. Security and verification

- **Protected paths & behaviors:** Respect grant allowlists. Unless explicitly authorized, keep `.github/workflows/*`, `composer.lock`, `src/Framework/Request.php`, `src/Middleware/SecurityHeadersMiddleware.php`, `src/Controllers/RemoteSupportController.php`, `public/index.php`, `public/.htaccess`, portfolio assets, Docker files, and other repositories untouched. Preserve no-store help shortcuts, origin URL validation, language behavior, output escaping, security headers, fail-closed rate limiting, atomic file persistence, and explicit delivery/token outcomes.
- **Isolated test environment:** Use isolated local storage (`STORAGE_PATH`) and file transport (`MAIL_TRANSPORT=file`). Never send live mail, hit production portals, or put secrets/customer data in logs or screenshots. Install dependencies strictly from `composer.lock` (`composer install`); never run `composer update` without authorization.
- **Verification gates:** See [docs/VERIFICATION.md](docs/VERIFICATION.md). Use targeted verification during routine development where permitted, but preserve all mandatory checks (PHP lint, full PHPUnit, AST `SC-STD-001` method-length/naming check, and browser checks where required). Never claim unexecuted tests passed.

## 7. Git and release restrictions

- Before modifying anything, refresh remote refs and inspect local status, branch, workflows, and open PRs read-only. Stop on unsafe drift, conflicting work, or a dirty workspace.
- **Prohibited without explicit owner grant:** destructive Git operations (`stash`, `reset`, `clean`, `rebase`, force-push), pushing or merging to `main`, triggering `workflow_dispatch`, production deployment, VPS/PowerWeb/DNS/workflow/credential/dependency changes, paid services, or modifying other repositories.
- Documentation changes never constitute release approval.

## 8. Reporting and handover

Return a concise report containing: starting and result commit SHA, modified/created files, protected-path verification, verification executed (pass/fail/skip) and unexecuted checks disclosed honestly, `SC-STD-001` AST audit and separate legacy debt list (for code changes), open gates/blockers, and next recommended action. Track required acceptance identifiers (`SC-AC*`, `HOME-*`, `SC-REL-*`, or package `AC-*`) when applicable. Stop immediately on source drift, insufficient scope, security boundary violations, or unsafe operations.
