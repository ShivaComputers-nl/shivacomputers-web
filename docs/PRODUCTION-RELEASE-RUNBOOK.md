# Production release runbook (STRATO, release folders)

Applies to `shivacomputers.nl` on STRATO PowerWeb Advanced. The owner is the release operator and the rollback operator. Recommended window: Tuesday or Wednesday, 09:00–10:00.

## Layout on STRATO

```
/Shivacomputers/
├── shivacomputers-live/        old in-place site; kept as the first rollback target
├── releases/<commit>/          one folder per release; never changed after upload
│   ├── .htaccess               denies the web everything outside public/ (403)
│   └── public/                 the domain points here; release.txt holds <commit>
└── shared/
    ├── .htaccess               denies the web everything inside shared/ (403)
    └── storage/                form key, rate limits, unsent messages (0700)
```

The app chooses `shared/storage` automatically when it runs from `releases/<commit>/` and that folder exists (`storage_path()` in `src/helpers.php`).

Why this layout: the deploy account `stu12140794` is SFTP-only, so there is no SSH symlink switch. The domain's internal forward in the STRATO panel is the switch. Nothing live is overwritten during an upload.

## Before the release

1. Make sure `main` contains the reviewed commit. Merging needs the passing `phpunit (PHP 8.2)`, `phpunit (PHP 8.3)` and `phpunit (PHP 8.5)` checks.
2. STRATO panel → Back-upbeheer: note the newest snapshot time. That is the `backup_reference`.
3. Enable the `Deploy to STRATO` workflow in GitHub (Actions → Deploy to STRATO → Enable). Disable it again after the release.

## Release

1. GitHub → Actions → Deploy to STRATO → Run workflow on `main` with:
   - `expected_commit_sha`: the full commit of `main`
   - `release_grant_reference`: e.g. `REL-2026-12-01-owner`
   - `backup_reference`: e.g. `BackupControl 2026-12-01 00:02`
   - `action`: `upload`
2. Approve the `production` deployment when GitHub asks.
3. Wait for the run to pass. The summary prints the folder: `/Shivacomputers/releases/<commit>/public`. The live site has not changed yet.
4. **First release only: move storage.** STRATO panel → Webspace → open `Shivacomputers/shivacomputers-live`. Move the contents of `storage` into `Shivacomputers/shared/storage`, which the upload created. Do this right before step 5: contact-form messages sent in between stay in the old folder, so check it once more after the switch.
5. Switch: STRATO panel → Domeinbeheer → `shivacomputers.nl` → Instellingen → Forward instellen → Intern → choose `Shivacomputers/releases/<commit>/public` → Opslaan. Also verify `www.shivacomputers.nl` either forwards to `shivacomputers.nl` or points to the same release folder.
6. Run the workflow again with the same inputs and `action`: `smoke`. It checks:
   - `https://shivacomputers.nl/release.txt` and `https://www.shivacomputers.nl/release.txt` show the new commit;
   - all 32 canonical EN/NL pages, `/sitemap.xml` and `/robots.txt` return 200;
   - `/`, `/help`, `/hulp` return 302, unknown/private apex paths return 404, and required security headers are present;
   - private files under both `releases/<commit>/` and `shared/storage/` return 403 through the technical host name.
7. Open the home page, one page in Dutch and the contact page in a browser. Send no test form unless that check is planned separately.

## Rollback

If the smoke check fails or the site looks wrong:

1. STRATO panel → `shivacomputers.nl` (and `www.shivacomputers.nl` if mapped separately) → Forward instellen → Intern → choose the previous folder, `Shivacomputers/releases/<previous commit>/public`. For the first release, the previous folder is `Shivacomputers/shivacomputers-live/public`.
2. Click Opslaan and reload the site. Storage is shared, so messages and the form key are kept.
3. For the first release only: if you roll back to `shivacomputers-live`, move the storage contents back into `shivacomputers-live/storage`.
4. Record what failed. Fix it with a new pull request; never edit a release folder by hand.

## Housekeeping

- Keep the last three release folders. Delete older ones in the panel.
- After two successful releases, `shivacomputers-live` can be removed.
- Disable the `Deploy to STRATO` workflow again after each release.

## Known limits

- The switch and the storage move are manual panel steps. Each takes about a minute.
- The workflow cannot see the panel. If the switch is forgotten, the smoke check fails on `release.txt`, and nothing breaks.
