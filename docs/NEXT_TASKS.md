# Next Tasks — ShivaComputers-nl/shivacomputers-web

**Last updated:** 21 December 2026

## 1. Active / awaiting owner decision

1. **Decide VPS deployment source of truth (unblocks Draft PR #24):** Draft PR #24 (`e187816`, `codex/repair-only-integration` → `main`) passed CI (PHP 8.2/8.3/8.5) and isolated VPS rehearsal #4, but the live VPS `shiva-web` stack currently builds monorepo `Shiva721254/shivacomputers` (`sites/main-web`, PHP 8.2). Decide whether to build a pinned standalone-source deploy bridge (preserving Caddy, sibling sites, `MAIL_TO`, SHA marker, and rollback) and whether to retarget PR #24 to `develop` before merge.
2. **Roll out `SC-STD-003` to sibling repositories:** Apply the pilot documentation structure (`AGENTS.md`, `CLAUDE.md`, `.github/copilot-instructions.md`, `docs/` state files) to `Shiva721254/shivacomputers` once authorized.

## 2. Engineering tasks (require explicit owner scope grant before execution)

- **Branch reconciliation:** Reconcile `develop` with `main` (PR #23 Bookkeeping footer removal) under an explicit grant so `develop` and `main` do not drift further.
- **VPS reproducible release packaging:** Pin container base image digests and package versions, verify the isolated rehearsal in `ops/vps/`, and prepare an owner-approved reproducible VPS release candidate (see [ops/vps/README.md](../ops/vps/README.md)).
- **Portfolio heading hierarchy (`A01`):** Fix skipped `<h2>` (`<h1>` → `<h3>`) in `src/Views/Portfolio/index.php` when that protected path is next included in an authorized scope (if portfolio remains in scope after repair-only transition).
- **Optional Antigravity pointer:** If Antigravity is used directly on this repository, add a root `GEMINI.md` (`@AGENTS.md`) under a future authorized documentation change.

## 3. Owner-gated operational and release checks

- **Contact mail inbox placement:** Investigate why the verified live Dutch test submission landed in Trash on the configured mailbox (manual check; do not auto-retry live sends).
- **Independent IPv6 verification:** Run read-only HTTPS checks against `shivacomputers.nl` and `www.shivacomputers.nl` from an independent IPv6-capable network.
- **Certificate renewal observation:** Verify Caddy's automatic Let's Encrypt renewal before 16 March 2027.
- **Encrypted off-host backups:** Finalize backup destination, off-server key custody, schedule, and an off-host restore drill ([ops/vps/README.md](../ops/vps/README.md)).
- **Pre-release legal & accessibility gates:** Complete owner/legal privacy review (`G02`) and manual Safari / physical mobile / NVDA / VoiceOver checks (`G06`).
