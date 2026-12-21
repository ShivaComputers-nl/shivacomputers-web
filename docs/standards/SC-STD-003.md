# SC-STD-003 — AI Resource Optimization Standard

**Status:** Approved (Pilot: `ShivaComputers-nl/shivacomputers-web`, Integration `SC-STD-003-INT-001`)  
**Owner:** Shiva Lamichhane  
**Applies to:** AI coding agents (Codex, Claude Code, GitHub Copilot, Antigravity, and compatible assistants)

## 1. Purpose

Establish a token-efficient, implementation-first engineering workflow that reduces unnecessary context consumption, repetitive repository inspection, duplicate documentation, and redundant verification while preserving all mandatory engineering (`SC-STD-001`), security, and release gates.

## 2. Context management

- Read `AGENTS.md`, `docs/PROJECT_STATE.md`, and `docs/NEXT_TASKS.md` first.
- Identify the next authorized task before opening source or secondary documentation.
- Inspect only relevant source files and direct dependencies.
- Load additional documentation only when required by the task (for example, `ops/vps/README.md` and `docs/STRATO-VPS-MIGRATION-2026-12-16.md` before any infrastructure or deployment work).
- Do not automatically scan the entire repository.
- Avoid repeatedly reading unchanged files within the same session.
- Reuse previously verified evidence when the underlying baseline has not changed.

## 3. Repository inspection

Prefer targeted, low-output commands:

- `git status --short`
- `git diff --stat`
- `git diff --name-only`
- `git log -5 --oneline`
- `git diff <last-verified-baseline>`
- `rg` for targeted source searches

Exclude `vendor/`, `node_modules/`, generated files, binaries, build outputs, and irrelevant logs from routine inspection. Never perform destructive Git operations (`reset`, `clean`, `rebase`, `stash`, force-push) without explicit authorization.

## 4. Implementation-first workflow

1. Read current project state (`AGENTS.md`, `docs/PROJECT_STATE.md`, `docs/NEXT_TASKS.md`).
2. Identify the authorized task and exact file scope.
3. Inspect only relevant files.
4. Implement the smallest complete solution complying with `SC-STD-001`.
5. Execute required verification.
6. Resolve relevant failures without weakening security or test coverage.
7. Update project state documentation when within scope.
8. Report concise results.

Avoid redundant planning phases when approved requirements and acceptance criteria are already provided.

## 5. Testing and verification efficiency

- Use targeted verification (single test file or filtered suite) during routine development iteration where permitted by repository policy.
- Preserve all mandatory pre-PR and release checks: PHP lint, full PHPUnit suite, AST `SC-STD-001` method-length/naming verification, and browser checks where required.
- Never weaken mandatory security or production release gates.
- Never claim that unexecuted tests passed; disclose skipped or unrun checks explicitly.

## 6. Documentation hygiene

- Keep routine documentation concise and scannable.
- Maintain one authoritative source for each category of information:
  - Agent instructions: `AGENTS.md` (with thin compatibility pointers in `CLAUDE.md` and `.github/copilot-instructions.md`).
  - Current state: `docs/PROJECT_STATE.md`.
  - Actionable backlog: `docs/NEXT_TASKS.md`.
  - Decision log & historical grants: `docs/DECISIONS.md`.
  - Verification policy & latest evidence: `docs/VERIFICATION.md`.
- Move lengthy historical context out of routinely loaded agent instructions into dedicated records rather than deleting provenance.
- Do not duplicate existing architecture or business specifications; link to them instead.

## 7. Model and resource selection

- Where supported, use lightweight models for routine edits, formatting, and straightforward documentation or test updates.
- Reserve stronger reasoning models for complex architecture, concurrency, security-sensitive logic, and independent reviews.
- Do not default to the most expensive available model.
- When context or rate limits approach, stop cleanly at a verified checkpoint and write a concise handover rather than restarting the task.

## 8. Non-override clause

`SC-STD-003` optimizes workflow efficiency only. It never weakens `SC-STD-001`, protected-path restrictions, security controls, independent review requirements, or manual production release authorization.
