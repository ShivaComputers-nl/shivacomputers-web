# GitHub Copilot Instructions — ShivaComputers-nl/shivacomputers-web

Read and follow the repository root `AGENTS.md`, `docs/PROJECT_STATE.md`, `docs/NEXT_TASKS.md`, and `docs/standards/SC-STD-003.md` before making changes.

Because referenced files are not guaranteed to be loaded automatically, enforce these core rules at all times:

- **Authorization & scope:** Modify only files within the owner-authorized scope. Never touch `main`, `.github/workflows/*`, `composer.lock`, VPS/PowerWeb/DNS settings, credentials, or other repositories without an explicit owner grant.
- **Resource efficiency (`SC-STD-003`):** Load only task-relevant files. Use targeted Git and `rg` commands; exclude `vendor/` and generated files. Follow an implementation-first workflow without redundant planning when requirements are already approved.
- **Engineering standard (`SC-STD-001`):** Keep every new or modified method, function, closure, and test at ≤ 10 preferred / ≤ 12 existing / ≤ 15 absolute maximum physical body lines (no one-line compression). Use PHP 8.2+ `declare(strict_types=1)`, PSR-4/PSR-12, `I`-prefixed interfaces, MVC boundaries, escaped output, security headers, fail-closed rate limiting, atomic persistence, and EN/NL translation parity.
- **Verification honesty:** Run targeted tests during iteration and all mandatory checks (PHP lint, full PHPUnit, AST method-length check, browser checks where required) before handover. Never claim an unexecuted test passed.
- **Production safety:** Production runs on the STRATO VPS (manual releases only; do not use the legacy PowerWeb `deploy.yml`). Read `ops/vps/README.md` and `docs/STRATO-VPS-MIGRATION-2026-12-16.md` before any infrastructure or deployment-related task.
