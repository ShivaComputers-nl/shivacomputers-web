# Decisions and Historical Grants — ShivaComputers-nl/shivacomputers-web

Concise record of owner-approved architectural, governance, and business decisions, plus completed historical grants moved out of `AGENTS.md` to reduce routine context load.

## 1. Business separation direction (Owner-approved)

| Brand / Concern | Approved responsibility |
|---|---|
| **ShivaComputers.nl** | Computer repair, maintenance, and support |
| **SannaSoft.com** | Software design and development |
| **ShivaComputers.org** | Central project information |
| **Bookkeeping** | Independent application (`boekhouding.shivacomputers.nl`) |
| **Infrastructure** | Separate operational concern |

*Implementation note:* Recorded as approved business direction. Complete source separation is not yet live on `develop` (`6c7f972`); draft PR #24 (`codex/repair-only-integration`) is an in-progress candidate.

## 2. Governance and engineering decisions

| ID / Date | Decision | Reference |
|---|---|---|
| **SC-STD-001** | Mandatory code quality standard: ≤ 10 preferred / ≤ 12 existing / ≤ 15 absolute max physical body lines for methods, functions, closures, and tests; clean decomposition; strict types; domain-intent naming; separate legacy debt inventory. | [AGENTS.md](../AGENTS.md) |
| **SC-STD-003-INT-001** (21 Dec 2026) | Adopted `SC-STD-003` (AI Resource Optimization Standard) as pilot in `shivacomputers-web`. Reconciled `AGENTS.md` to a task-focused reading strategy; added `CLAUDE.md`, `.github/copilot-instructions.md`, and concise `docs/` state files. Explicitly superseded the earlier blanket ban on `CLAUDE.md` while keeping unlisted paths protected for future grants. | [docs/standards/SC-STD-003.md](standards/SC-STD-003.md) |
| **STRATO VPS Cutover** (16 Dec 2026) | Moved `shivacomputers.nl` and `www.shivacomputers.nl` to STRATO VPS (Caddy + Docker Compose PHP 8.5/Apache). PowerWeb retains mail, Bookkeeping, and rollback hosting. Production releases remain manual; do not use legacy PowerWeb `deploy.yml` to update the VPS. | [docs/STRATO-VPS-MIGRATION-2026-12-16.md](STRATO-VPS-MIGRATION-2026-12-16.md), [ops/vps/README.md](../ops/vps/README.md) |
| **Manual-only `deploy.yml`** (Dec 2026) | `.github/workflows/deploy.yml` restricted to `workflow_dispatch` on `main` only (no automatic deploy on push/merge). Reconciled earlier `AGENTS.md` wording that claimed merging to `main` auto-deployed. | [.github/workflows/deploy.yml](../.github/workflows/deploy.yml) |

## 3. Completed historical grants (provenance)

- **SC-MASTER-001 (25 Nov 2026, merged in PR #12):** Bounded execution of P01 → P03 → P02 → P04(A) → P05 across 46 listed paths.
- **SC-WEB-R02 (25 Nov 2026, merged to `develop`):** Remote status set to "On request" / "Op aanvraag" and documentation reconciliation.
- **SC-WEB-RELEASE-001 rev 1.1 / R04 (28–29 Nov 2026, integrated in `develop`):** Final security closeout (`R04-F01` stable lock inode, `R04-F02` symlink/object validation, `R04-F03` 139-file rehearsal) and isolated Linux Docker PHP 8.2/8.3/8.5 matrix. Detailed audit in [docs/RELEASE-READINESS.md](RELEASE-READINESS.md) and [HANDOFF.md](../HANDOFF.md).
- **SC-WEB-DEPLOY-001 (3 Dec 2026, PRs #14–#16):** Manual-only PowerWeb deploy workflow, PHP 8.2/8.3/8.5 CI matrix, release-folder structure, shared storage, and root `.htaccess` denial.
- **VPS Phase 1 & Rehearsal Readiness (16 Dec 2026, PRs #20–#22):** Isolated VPS rehearsal Compose stack, synthetic backup/restore verification, and Apache readiness checks.
- **Bookkeeping Footer Removal (PR #23, merged to `main`):** Removed Bookkeeping link from website footer and updated VPS checks on `main`.
