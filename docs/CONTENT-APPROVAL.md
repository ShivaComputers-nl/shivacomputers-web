# Shiva Computers Website — Candidate Bilingual Content & Legal Approval Register

**Assignment:** `SC-WEB-RELEASE-001` revision 1.1  
**Approval status:** **`pending_owner_approval`** (candidate-specific; owner sign-off required before any publication to `main`)  
**Scope binding:** Applies strictly to the `SC-WEB-RELEASE-001` candidate built atop `develop` `ff90aafe4af6da1db46dcf95e00f4b4504f2df34`.

---

## 1. Configuration Contract (`F05` — `config/app.php`)

- **Legacy indexing toggle (`content_approved`):** Defaults to `true` (overridable via environment variable `CONTENT_APPROVED=false` for non-indexed preview deployments) so existing SEO routing, `robots.txt`, meta robots, and protected `tests/Feature/SeoTest.php` remain intact without accidental de-indexing.
- **Explicit redesign approval contract (`redesign_content_approval`):**
  ```php
  'redesign_content_approval' => [
      'status' => 'pending_owner_approval',
      'approved_commit' => null,
      'register' => 'docs/CONTENT-APPROVAL.md',
  ],
  ```
- **Rule:** `content_approved === true` MUST NEVER be interpreted as owner approval of redesigned copy. Only an explicit owner sign-off referencing the exact accepted commit SHA transitions `redesign_content_approval.status` to approved under a future release grant.

---

## 2. Public Page Inventory (16 Logical Pages × 2 Languages = 32 Canonical URLs)

All EN/NL translation keys and array structures match (`TranslationTest`: 0 missing keys, 0 shape mismatches). Every page below requires owner content confirmation before go-live:

| # | EN Route | NL Route | EN `<title>` | NL `<title>` | Owner Status |
|---|---|---|---|---|---|
| 1 | `/en` | `/nl` | Shiva Computers \| Software development and computer support | Shiva Computers \| Softwareontwikkeling en computerondersteuning | Pending owner approval |
| 2 | `/en/services` | `/nl/services` | Services \| Shiva Computers | Diensten \| Shiva Computers | Pending owner approval |
| 3 | `/en/portfolio` | `/nl/portfolio` | Portfolio \| Shiva Computers | Portfolio \| Shiva Computers | Pending owner approval (see §5 rights) |
| 4 | `/en/about` | `/nl/about` | About \| Shiva Computers | Over \| Shiva Computers | Pending owner approval |
| 5 | `/en/contact` | `/nl/contact` | Contact \| Shiva Computers | Contact \| Shiva Computers | Pending owner approval (updated R04 copy) |
| 6 | `/en/privacy` | `/nl/privacy` | Privacy \| Shiva Computers | Privacy \| Shiva Computers | Pending owner & legal review (§6) |
| 7 | `/en/remote-support` | `/nl/remote-support` | Remote computer help \| Shiva Computers | Computerhulp op afstand \| Shiva Computers | Pending owner approval |
| 8 | `/en/software-development` | `/nl/software-development` | Software Design & Development \| Shiva Computers | Softwareontwerp en -ontwikkeling \| Shiva Computers | Pending owner approval |
| 9 | `/en/software-development/websites` | `/nl/software-development/websites` | Website development \| Shiva Computers | Websiteontwikkeling \| Shiva Computers | Pending owner approval |
| 10 | `/en/software-development/web-applications` | `/nl/software-development/web-applications` | Web applications \| Shiva Computers | Webapplicaties \| Shiva Computers | Pending owner approval |
| 11 | `/en/software-development/custom-software` | `/nl/software-development/custom-software` | Custom software \| Shiva Computers | Software op maat \| Shiva Computers | Pending owner approval |
| 12 | `/en/software-development/automation` | `/nl/software-development/automation` | Automation & integration \| Shiva Computers | Automatisering en integratie \| Shiva Computers | Pending owner approval |
| 13 | `/en/computer-support` | `/nl/computer-support` | Computer Repair & Support \| Shiva Computers | Computerreparatie en ondersteuning \| Shiva Computers | Pending owner approval |
| 14 | `/en/computer-support/assist` | `/nl/computer-support/assist` | Shiva Assist \| Shiva Computers | Shiva Assist \| Shiva Computers | Pending owner approval |
| 15 | `/en/computer-support/recovery` | `/nl/computer-support/recovery` | Shiva Recovery \| Shiva Computers | Shiva Recovery \| Shiva Computers | Pending owner approval |
| 16 | `/en/computer-support/repair-services` | `/nl/computer-support/repair-services` | Computer repair services \| Shiva Computers | Reparatiediensten \| Shiva Computers | Pending owner approval |

---

## 3. Division Identity, Implementer-Added Labels & Product Availability

### 3.1 Homepage & Division Copy (`SC-REL-BC02`)
- **Equal divisions:** Software Design & Development (blue `#1D4ED8`) and Computer Repair & Support (green `#167D49`), verified equal desktop card dimensions (`544×544 px` at `1440 px`) and single primary CTA per division.
- **EN hero:** “Building software. Solving computer problems.” / “Professional software development and reliable computer support — under one roof.”
- **NL hero (formal `u`):** “Wij ontwikkelen software. Wij lossen computerproblemen op.” / “Professionele softwareontwikkeling en betrouwbare computerondersteuning — onder één dak.”
- **Previously flagged implementer-added labels requiring explicit owner confirmation:**
  - `meta.home.title`, `cta.title`, `support.repair.status` (`On request` / `Op aanvraag`), and `shiva-nav/menu.php` dropdown child descriptions.

### 3.2 Product & Service Availability (`SC-REL-BC03`, `SC-REL-RC03`)
Verified consistent across homepage cards, support overview, product introduction pages, and translation files:

| Offering | EN Status | NL Status | Basis & Gate |
|---|---|---|---|
| **Shiva Assist** | In development | In ontwikkeling | `shiva-assist` (`4614c77`) & `shiva-assist-site` (`8e51a76`) have no GA release gate; no public download claimed. |
| **Shiva Recovery** (incl. **Shiva Rescue OS**) | In development | In ontwikkeling | `shiva-rescue-os` (`e689f07`) & `shiva-rescue-site` (`a7e3142`) remain in development; no guaranteed recovery claimed. |
| **Shiva Remote** | On request | Op aanvraag | Owner R02 decision; `remote_support_url` remains `null` (disabled) until separate portal production gate. |
| **Computer repair services** | On request | Op aanvraag | Direct contact before work begins; no pricing or turnaround guarantee claimed. |
| **Shiva Infrastructure / SDM** | *Not public* | *Not public* | Zero routes, cards, menu entries, or text references (`SC-AC05`, `HOME-11`, `SC-REL-RC04`). |

---

## 4. R04 Contact & Privacy Copy Additions (`translations/en.php`, `translations/nl.php`)

New or refined bilingual strings introduced in `SC-WEB-RELEASE-001` for truthful delivery/fallback outcomes:

| Key | English (`en.php`) | Dutch (`nl.php`) | Status |
|---|---|---|---|
| `contact.sent_text` | Your message has been accepted for delivery. I usually reply within two working days. For something urgent, please call. | Uw bericht is geaccepteerd voor bezorging. Meestal reageer ik binnen twee werkdagen. Bel gerust als het dringend is. | Pending owner approval |
| `contact.stored_title` | Your message has been saved for follow-up. | Uw bericht is opgeslagen voor opvolging. | Pending owner approval |
| `contact.stored_text` | Email delivery is temporarily unavailable, so your message was stored privately for review. For something urgent, please email or call directly. | E-mailbezorging is tijdelijk niet beschikbaar, daarom is uw bericht privé opgeslagen voor behandeling. Mail of bel gerust als het dringend is. | Pending owner approval |
| `contact.error.invalid_token` | The form verification check did not match. Please send your message again. | De formuliercontrole is mislukt. Verstuur uw bericht opnieuw. | Pending owner approval |
| `contact.error.too_fast` | The form was submitted too quickly. Please wait a few seconds and try again. | Het formulier is te snel verstuurd. Wacht enkele seconden en probeer het opnieuw. | Pending owner approval |
| `contact.error.unavailable` | The contact form is temporarily unavailable. Please try again shortly, or email or call instead. | Het contactformulier is tijdelijk niet beschikbaar. Probeer het zo opnieuw, of mail of bel in plaats daarvan. | Pending owner approval |
| `contact.error.uncertain` | We could not confirm whether your message was sent. Please wait before resending, or email or call instead. | We konden niet bevestigen of uw bericht is verstuurd. Wacht even voordat u opnieuw verstuurt, of mail of bel. | Pending owner approval |
| `privacy.sections[3]` | Clarifies that messages are stored temporarily in private server storage outside the public website only if email delivery fails, until handled and disposed of. | Verduidelijkt dat berichten alleen tijdelijk in privé-opslag buiten de publieke website worden bewaard als e-mailbezorging mislukt, totdat ze zijn behandeld en verwijderd. | Pending owner & legal review |

---

## 5. Portfolio Items, Attribution & Rights Gate (`SC-REL-BC04`)

All five projects in `data/projects.php` are clearly labelled as Inholland University of Applied Sciences study projects (not client assignments). **Unresolved third-party, teammate, or screenshot image rights explicitly block public publication of any affected item until owner verification is recorded below.**

| Project | Attribution Label | Repository URL | Image Asset | Rights / Publication Verification |
|---|---|---|---|---|
| **Haarlem Festival** | Study project, team of 4 | `https://github.com/Shiva721254/Haarlem-Festival-Project_2026` | `/assets/img/projects/haarlem-festival.jpg` | **BLOCKED pending owner confirmation** of team attribution, brand/event imagery, and screenshot publication rights. |
| **Chapeau** | Study project, team of 6 | `https://github.com/Rakib730066/Chapeau-ordering-system` | `/assets/img/projects/chapeau.jpg` | **BLOCKED pending owner confirmation** of third-party repo ownership (`Rakib730066`), teammate consent, and screenshot rights. |
| **The Garden Group** | Study project | `https://github.com/Shiva721254/The_Garden_group` | `/assets/img/projects/garden-group.jpg` *(labelled mockup)* | **BLOCKED pending owner confirmation** of mockup screenshot rights and public suitability. |
| **Beatrixpark Almere** | Study project | `https://github.com/Shiva721254/Web_Markup_2025` | `/assets/img/projects/beatrixpark.jpg` | **BLOCKED pending owner confirmation** of park photograph copyright/license inside screenshot. |
| **Bid Shop** | Individual study project | `https://github.com/Shiva721254/Web-Shop-Bidding` | `/assets/img/projects/bid-shop.jpg` | **BLOCKED pending owner confirmation** of product/listing imagery inside screenshot. |

---

## 6. Legal, Business & Privacy Verification Register (`SC-REL-BC05`)

No legal or GDPR/AVG compliance is claimed by this engineering candidate. Owner (and legal advisor if desired) must verify each item prior to go-live:

| Item | Current Value / Statement in Candidate | Verification Required | Owner Sign-Off |
|---|---|---|---|
| Legal entity & KVK | Shiva Computers, KVK `74760378`, est. 2019 | Confirm active registration and public display | `[ ] Pending` |
| VAT number | `NL002498444B35` | Confirm accuracy and public display suitability | `[ ] Pending` |
| Public address | `Fagotstraat 74, 1312 LC Almere` | Confirm suitability for public website display | `[ ] Pending` |
| Contact channels | `Shiva.almere@gmail.com`, `+31 6 28405019`, Mon–Fri 09:00–17:00 | Confirm accuracy and whether business domain email replaces Gmail before launch | `[ ] Pending` |
| Certification & education | Microsoft Azure Fundamentals (AZ-900); IT degree at Inholland | Confirm current accuracy | `[ ] Pending` |
| Hosting & DPA | STRATO hosting disclosure + server IP log notice | Confirm STRATO GDPR Data Processing Agreement (AVV/DPA) is signed | `[ ] Pending` |
| Contact fallback retention | Private `storage/unsent/` until handled & disposed of (proposed 14d/30d max) | Confirm retention window & operational handling procedure | `[ ] Pending` |
| Remote support privacy | Functional session cookie, no screen recording, 2-year session record limit | Confirm alignment with `shiva-remote-portal` before enabling `REMOTE_SUPPORT_URL` | `[ ] Pending` |
| Cookies & tracking | Zero cookies, zero analytics/tracking | Verified in source (`0` scripts except JSON-LD, `0` cookies set); confirm hosting injects none | `[ ] Pending` |
