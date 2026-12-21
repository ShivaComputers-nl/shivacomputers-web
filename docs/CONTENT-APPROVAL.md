# Shiva Computers Website — Candidate Bilingual Content & Legal Approval Register

## Current repair-only content register — 21 December 2026

**Candidate content approval: pending final owner review and legal/privacy review where required.** The previous R02 approval inventory below belongs to the former two-division release and cannot establish approval of changed copy. Existing business facts previously confirmed are not silently altered.

| Current page / topic | Review requirement |
|---|---|
| Home, About | Repair and maintenance focus, accurate business identity, direct customer contact, no unsupported staff/guarantee/customer claims. |
| Computer support, repair services | Accurate diagnostic, maintenance, recovery assessment and next-step descriptions; honest service availability. |
| Assist, Recovery | Product pages describe current availability honestly and preserve independent release controls; no download or success claim without verification. |
| Remote support | On-request help, explicit consent/control, validated portal gate and existing fallback. |
| Contact | Accurate EN/NL labels and outcome copy distinguishing accepted delivery, local persistence, uncertain transport and failures. |
| Privacy | Verify actual processing/retention, storage fallback, rights, processor/hosting and mail details before approving revised privacy wording. |
| EN/NL | Formal Dutch where existing convention applies, equivalent navigation/page copy, metadata and language access; review all nine logical pages in each language. |
| Retired software/portfolio | SannaSoft ownership; verify equivalent destination pages and locale map before approving redirect. Archived portfolio images retained in remote branch until verified. |

Never infer legal compliance or product release status from passing tests. Preview/staging remains non-indexable; only approve public indexing together with accepted content/release. Record approver, date, exact candidate SHA and any exceptions separately. The historical OD-01–07 register below is preserved as the earlier candidate's evidence, not as fresh approval of this redesign.

---

**Assignment:** `SC-WEB-RELEASE-001` revision 1.1 / R02 remediation
**Approval status:** **`pending_owner_approval`** (owner policy attestations OD-01 through OD-07 recorded on 28 November 2026; candidate-specific final sign-off on the revised R02 copy, independent legal review, and release authorization remain pending)
**Scope binding:** Applies strictly to the `SC-WEB-RELEASE-001` R02 candidate built atop `develop` `ff90aafe4af6da1db46dcf95e00f4b4504f2df34`.

---

## 1. Configuration Contract (`F05` — `config/app.php`)

- **Legacy indexing toggle (`content_approved`):** Defaults to `true` (overridable via environment variable `CONTENT_APPROVED=false` for non-indexed preview deployments) so existing SEO routing, `robots.txt`, meta robots, and protected `tests/Feature/SeoTest.php` remain intact.
- **Explicit redesign approval contract (`redesign_content_approval`):**
  ```php
  'redesign_content_approval' => [
      'status' => 'pending_owner_approval',
      'approved_commit' => null,
      'register' => 'docs/CONTENT-APPROVAL.md',
  ],
  ```
- **Rule:** `content_approved === true` MUST NEVER be interpreted as owner approval of redesigned copy. Do not set `approved_commit` to an older candidate SHA, an invented SHA, or a self-referential commit hash; bind final candidate sign-off externally to the independently accepted immutable tree/commit and reviewed content digest.

---

## 2. Owner Decision Record (28 November 2026 — `OD-01` through `OD-07`)

Recorded from owner confirmations against prior candidate `2e31db50942afbb44dd82680522702c8705d891a`. **These are owner attestations and policy approvals, not independent verification of legal or technical compliance, and do not authorize integration, deployment, GitHub writes, CI triggers, or hosting changes.**

| ID | Owner Attestation / Policy Decision | Candidate Implementation State |
|---|---|---|
| **OD-01** | Retain all five portfolio projects, academic attribution, team sizes, GitHub ownership references, and Garden Group mockup disclosure; owner confirms publication rights. | Applied in §5 (`SC-REL-BC04` owner confirmation supported, pending independent closure). |
| **OD-02** | Existing bilingual identity, equal divisions (blue/green), homepage, formal Dutch `u`, and 32 canonical routes, subject to targeted corrections. | Preserved and reconciled in `translations/en.php` and `translations/nl.php`. |
| **OD-03A** | Business details confirmed: Shiva Computers, established 2019, KVK `74760378`, VAT `NL002498444B35`. | Unchanged in `config/app.php` and translations. |
| **OD-03B** | Public display of `Fagotstraat 74, 1312 LC Almere` confirmed. | Unchanged in `config/app.php`. |
| **OD-03C** | Public display of `Shiva.almere@gmail.com` and `+31 6 28405019` confirmed. Technical sender `website@shivacomputers.nl` remains subject to live mail verification; business email forwarding is partially operational and deferred (untouched). | Unchanged in `config/app.php`. |
| **OD-03D** | Availability Monday–Friday `09:00–17:00` and usual response within two working days confirmed. | Preserved in translations. |
| **OD-03E** | Microsoft AZ-900 certification and ongoing IT studies at Inholland confirmed. | Preserved in translations. |
| **OD-04** | Development services available; computer repair on request; Assist, Recovery, and Rescue OS in development; Remote enquiries only. | Premature operational Remote claims, free-scan promises, and unqualified recovery claims removed in `en.php`/`nl.php`; `remote_support_url` remains `null`. |
| **OD-05** | Truthful bilingual contact outcomes with explicit acceptance-for-delivery heading. | Applied (`EN`: "Thank you. Your message has been accepted for delivery." / `NL`: "Bedankt. Uw bericht is geaccepteerd voor verzending."). |
| **OD-06** | Prepare revised bilingual privacy statement (draft; not final legal acceptance). | Revised in `translations/en.php` and `translations/nl.php` (§6). |
| **OD-07** | Proposed retention policy adopted subject to lawful justification and technical enforcement. | Documented in §6 and `translations/en.php`/`nl.php`; manual operational disposal (no automated deletion claimed). |

### Related Owner Hosting & Modernization Notes (28 November 2026)
- **PHP modernization target:** PHP 8.5 selected by owner in STRATO. Actual production compatibility on STRATO web SAPI and locked PHP 8.2/8.3/8.5 matrix verification remain unverified open gates.
- **Confirmed hosting settings (owner evidence):** Configured `public/` document root, wildcard SSL, HTTPS redirects, available backups, and SFTP/SSH availability. Remaining runtime/deployment capabilities (SSH shell vs SFTP-only, atomic symlink/OPcache semantics, remote hashing, independent maintenance barrier, AVV/DPA, mail auth) remain unverified.
- **Business email forwarding:** Partially operational and deferred; untouched.

---

## 3. Public Page Inventory (16 Logical Pages × 2 Languages = 32 Canonical URLs)

All EN/NL translation keys and array structures match (`TranslationTest`: 0 missing keys, 0 shape mismatches). Final review of the revised R02 copy remains pending:

| # | EN Route | NL Route | EN `<title>` | NL `<title>` | Review Status |
|---|---|---|---|---|---|
| 1 | `/en` | `/nl` | Shiva Computers \| Software development and computer support | Shiva Computers \| Softwareontwikkeling en computerondersteuning | OD-02/04 applied; final R02 copy sign-off pending |
| 2 | `/en/services` | `/nl/services` | Services \| Shiva Computers | Diensten \| Shiva Computers | OD-04 applied; final R02 copy sign-off pending |
| 3 | `/en/portfolio` | `/nl/portfolio` | Portfolio \| Shiva Computers | Portfolio \| Shiva Computers | OD-01 confirmed (§5); pending independent closure |
| 4 | `/en/about` | `/nl/about` | About \| Shiva Computers | Over \| Shiva Computers | OD-03A–E confirmed; final R02 sign-off pending |
| 5 | `/en/contact` | `/nl/contact` | Contact \| Shiva Computers | Contact \| Shiva Computers | OD-05 applied; final R02 copy sign-off pending |
| 6 | `/en/privacy` | `/nl/privacy` | Privacy \| Shiva Computers | Privacy \| Shiva Computers | OD-06/07 draft revised; legal review pending |
| 7 | `/en/remote-support` | `/nl/remote-support` | Remote computer help \| Shiva Computers | Computerhulp op afstand \| Shiva Computers | OD-04 enquiries-only applied; final sign-off pending |
| 8 | `/en/software-development` | `/nl/software-development` | Software Design & Development \| Shiva Computers | Softwareontwerp en -ontwikkeling \| Shiva Computers | OD-02/04 confirmed; final R02 sign-off pending |
| 9 | `/en/software-development/websites` | `/nl/software-development/websites` | Website development \| Shiva Computers | Websiteontwikkeling \| Shiva Computers | OD-02 confirmed; final R02 sign-off pending |
| 10 | `/en/software-development/web-applications` | `/nl/software-development/web-applications` | Web applications \| Shiva Computers | Webapplicaties \| Shiva Computers | OD-02 confirmed; final R02 sign-off pending |
| 11 | `/en/software-development/custom-software` | `/nl/software-development/custom-software` | Custom software \| Shiva Computers | Software op maat \| Shiva Computers | OD-02 confirmed; final R02 sign-off pending |
| 12 | `/en/software-development/automation` | `/nl/software-development/automation` | Automation & integration \| Shiva Computers | Automatisering en integratie \| Shiva Computers | OD-02 confirmed; final R02 sign-off pending |
| 13 | `/en/computer-support` | `/nl/computer-support` | Computer Repair & Support \| Shiva Computers | Computerreparatie en ondersteuning \| Shiva Computers | OD-02/04 confirmed; final R02 sign-off pending |
| 14 | `/en/computer-support/assist` | `/nl/computer-support/assist` | Shiva Assist \| Shiva Computers | Shiva Assist \| Shiva Computers | OD-04 confirmed (`In development`) |
| 15 | `/en/computer-support/recovery` | `/nl/computer-support/recovery` | Shiva Recovery \| Shiva Computers | Shiva Recovery \| Shiva Computers | OD-04 confirmed (`In development`) |
| 16 | `/en/computer-support/repair-services` | `/nl/computer-support/repair-services` | Computer repair services \| Shiva Computers | Reparatiediensten \| Shiva Computers | OD-04 confirmed (`On request`) |

---

## 4. R02 / OD-05 Contact & Content Copy Updates (`translations/en.php`, `translations/nl.php`)

| Key | English (`en.php`) | Dutch (`nl.php`) | Status |
|---|---|---|---|
| `contact.sent_title` | Thank you. Your message has been accepted for delivery. | Bedankt. Uw bericht is geaccepteerd voor verzending. | OD-05 applied; final sign-off pending |
| `contact.sent_text` | Clarifies submission to mail transport, not guaranteed inbox receipt; usual reply within 2 working days. | Verduidelijkt acceptatie door transportlaag, geen gegarandeerde ontvangst; reactie meestal binnen 2 werkdagen. | OD-05 applied; final sign-off pending |
| `contact.stored_title` / `text` | Saved privately for follow-up when email delivery fails; email/call if urgent. | Privé opgeslagen voor opvolging bij e-mailstoring; mail/bel bij spoed. | OD-05 preserved |
| `contact.error.*` | Distinct `invalid_token`, `too_fast`, `expired`, `too_many`, `unavailable`, `uncertain`, `failed`. | Onderscheidende foutmeldingen voor alle statussen. | OD-05 preserved |
| `products.assist.text` & `products.rescue.text` | Removed unapproved "free Windows scan" and unqualified recovery guarantee wording. | Niet-goedgekeurde gratis-scan- en garantieclaims verwijderd. | OD-04 applied; final sign-off pending |
| `remote.*` & `products.remote.text` | Enquiries-only; planned portal/workflow/Windows focus clearly marked planned; `remote_support_url` disabled. | Alleen oriëntatie/aanvraag; gepland portaal en werkwijze expliciet als gepland gemarkeerd. | OD-04 applied; final sign-off pending |
| `privacy.sections` | Controller, categories, purposes, legal bases, keyed cryptographic hash (not encryption/anonymous), OD-07 retention, separate future Remote, flagged provider/DPA/transfer items. | Herzien AVG-concept met rechtsgronden, cryptografische hash met sleutel, OD-07 bewaartermijnen en gemarkeerde verificatiepunten. | OD-06/07 draft; legal review pending |

---

## 5. Portfolio Items, Attribution & Rights Record (`SC-REL-BC04`, `OD-01`)

All five projects in `data/projects.php` retain academic study-project attribution, team sizes, GitHub repository ownership references, and the Garden Group mockup disclosure. **Owner confirmation was received on 28 November 2026 (`OD-01`); independent legal verification is not claimed.**

| Project | Attribution Label | Repository URL | Image Asset | Rights / Publication Verification |
|---|---|---|---|---|
| **Haarlem Festival** | Study project, team of 4 | `https://github.com/Shiva721254/Haarlem-Festival-Project_2026` | `/assets/img/projects/haarlem-festival.jpg` | **CONFIRMED by owner on 28 November 2026 (OD-01)** of team attribution, brand/event imagery, and screenshot publication rights. |
| **Chapeau** | Study project, team of 6 | `https://github.com/Rakib730066/Chapeau-ordering-system` | `/assets/img/projects/chapeau.jpg` | **CONFIRMED by owner on 28 November 2026 (OD-01)** of third-party repo ownership (`Rakib730066`), teammate consent, and screenshot rights. |
| **The Garden Group** | Study project | `https://github.com/Shiva721254/The_Garden_group` | `/assets/img/projects/garden-group.jpg` *(labelled mockup)* | **CONFIRMED by owner on 28 November 2026 (OD-01)** of mockup screenshot rights and public suitability. |
| **Beatrixpark Almere** | Study project | `https://github.com/Shiva721254/Web_Markup_2025` | `/assets/img/projects/beatrixpark.jpg` | **CONFIRMED by owner on 28 November 2026 (OD-01)** of park photograph copyright/license inside screenshot. |
| **Bid Shop** | Individual study project | `https://github.com/Shiva721254/Web-Shop-Bidding` | `/assets/img/projects/bid-shop.jpg` | **CONFIRMED by owner on 28 November 2026 (OD-01)** of product/listing imagery inside screenshot. |

---

## 6. Legal, Privacy & Retention Verification Register (`SC-REL-BC05`, `SC-REL-MS07`, `OD-06`, `OD-07`)

No legal or GDPR/AVG compliance is claimed by this engineering candidate. Owner attestations (`OD-03A`–`E`, `OD-06`, `OD-07`) are distinguished from independent legal or technical verification:

| Item | Current Value / Policy in Candidate | Status |
|---|---|---|
| Legal entity, KVK & VAT (`OD-03A`) | Shiva Computers, est. 2019, KVK `74760378`, VAT `NL002498444B35` | Owner confirmed (`OD-03A`); not independently verified |
| Public address & channels (`OD-03B–D`) | `Fagotstraat 74, 1312 LC Almere`, `Shiva.almere@gmail.com`, `+31 6 28405019`, Mon–Fri `09:00–17:00`, usual reply 2 working days | Owner confirmed (`OD-03B–D`); technical sender `website@shivacomputers.nl` & mail auth unverified |
| Certification & education (`OD-03E`) | Microsoft Azure Fundamentals (AZ-900); ongoing IT studies at Inholland | Owner confirmed (`OD-03E`) |
| Privacy statement draft (`OD-06`) | Revised EN/NL sections covering controller, legal bases, keyed cryptographic hash, separate planned Remote, and rights | Draft prepared; **final owner & legal review pending** |
| Hosting DPA / AVV & provider details | STRATO hosting referenced; DPA/AVV date, log retention, email provider details, and transfer safeguards flagged as unverified | **Unverified (Open Gate)** |
| Fallback retention (`OD-07`) | Review private `storage/unsent/` each working day; delete handled fallback within 14 calendar days and generally no later than 30 days from receipt (document lawful exceptions); manual disposal only | Policy approved (`OD-07`); operational enforcement & verification pending |
| Enquiry, customer & statutory retention (`OD-07`) | Unsuccessful enquiries proposed max 90 days after closure; active customer correspondence retained for service & justified follow-up; financial records follow statutory duties; rate-limit active window 1 hour (actual cleanup requires verification); planned Remote records separately approved; screen recording disabled by design | Policy approved (`OD-07`); legal review & technical verification pending |
