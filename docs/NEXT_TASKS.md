# Next Tasks — ShivaComputers-nl/shivacomputers-web

**Last updated:** 21 December 2026

## 1. Active / awaiting review

1. **Merge `SC-STD-003-INT-001` PR (`docs/sc-std-003-integration` → `develop`):** Owner review and merge of the AI resource optimization documentation integration.
2. **Review draft PR #24 (`codex/repair-only-integration` → `main`):** Review repair-only website integration aligned with the owner-approved business separation (ShivaComputers.nl = repair, maintenance, and support). Confirm target branch strategy (`develop` vs. `main`) and independent review before merge.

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
