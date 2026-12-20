# PROJECT_PROGRESS.md — KaamLink (کام لنک)

**Current Phase**: Phase 4 — Public Website & Worker Discovery
**Overall Status**: Phase 4 Implemented on branch `phase-4-public-website-worker-discovery` — **Verified: 61/61 tests pass (541 assertions), TypeScript clean, Vite build clean (Linux VM, 20 Dec 2026, see Verification Results). Not yet merged to `main`.**
**Last Updated**: 2026-12-20

---

## Phase Tracker

| Phase | Title | Status | Notes |
|---|---|---|---|
| Phase 0 | Environment Inspection, Planning & Validation | **Complete** | All 6 planning docs verified; full audit returned 2026-12-19 |
| Phase 1 | Initialization, Branding, i18n/RTL & Auth | **Complete** | `kaamlink_dev` migrated & seeded; Super Admin (`id=1`) verified |
| Phase 2 | Core Database, Locations, Occupations & Admin Management | **Complete** | 5 migrations (Batch 2), 6 models, 4 enums, 3 services, 5 policies, 6 FormRequests, 6 admin controllers, 7 admin React pages. Test count corrected: **12 Phase 2 tests** (20 total incl. Phase 1 + examples) |
| Phase 3 | Worker Registration, Verification & Admin Review | **Implemented — Verified 19 Dec 2026** | Code verified by reading + executed verification in Linux VM (see Verification Results): **35/35 tests pass (213 assertions), `tsc --noEmit` clean, Vite build clean**. Test-isolation fix + B1 category fix applied on this branch. Not yet merged to `main`. |
| Phase 4 | Public Website & Worker Discovery | **Implemented — Verified 20 Dec 2026** | Homepage, worker directory + profile, category/occupation browsing, static pages, all on branch `phase-4-public-website-worker-discovery` (see Phase 4 section below). **61/61 tests pass (541 assertions), TypeScript clean, Vite build clean** in the Linux VM. Not yet merged to `main`. |
| Phase 5 | Service Requests & Bookings | Pending | Grand Master Prompt Phase 5. Awaiting explicit approval after Phase 4. |
| Phase 6 | Communication & Notifications | Pending | Grand Master Prompt Phase 6. |
| Phase 7 | Reviews, Ratings & Complaints | Pending | Grand Master Prompt Phase 7. |
| Phase 8 | Commission & Financial Settlements | Pending | Grand Master Prompt Phase 8. |
| Phase 9 | Complete Admin Dashboard | Pending | Grand Master Prompt Phase 9. |
| Phase 10 | Localization & Responsive UX | Pending | Grand Master Prompt Phase 10. |
| Phase 11 | Security & Quality Assurance | Pending | Grand Master Prompt Phase 11. |
| Phase 12 | Production Deployment | Pending | Grand Master Prompt Phase 12. |
| Phase 13 | Future Enhancements (incl. Flutter apps) | Pending | Grand Master Prompt Phase 13. |

---

## Phase 3 Completed Deliverables
- **Migration (Batch 3, incremental only)**:
  - `2026_12_08_000007_create_worker_verification_documents_table` — creates `worker_verification_documents` (private file metadata, review status) and adds `rejection_reason`, `review_notes`, `submitted_at` to `worker_profiles`. No destructive changes.
- **Worker onboarding (self-service)**:
  - Registration can now create a `worker` account (role selection is restricted to `customer`|`worker` server-side in `CreateNewUser`; privileged roles are rejected with a validation error; Register page offers only Customer/Worker).
  - `Worker/ProfileController` at `/worker/profile`: create/edit profile, select multiple occupations & locations with **single-primary enforcement**, set availability, submit for review.
  - Verification document upload to the **private** `local` disk (`storage/app/private/verifications/...`), validated types (`jpg`, `jpeg`, `png`, `pdf`, max 5 MB) and document types (`cnic_front`, `cnic_back`, `selfie`, `certificate`, `other`). Workers can delete their own non-verified documents.
- **Admin verification workflow**:
  - Worker detail view (`Admin/Workers/Show`) with occupations, locations, documents.
  - `WorkerVerificationService`: approve, reject (reason required), suspend, reactivate (returns to `pending_review`, never auto-approves), publish (approved only), unpublish — all transactional and audit-logged; self-review is blocked in both the policy and the service.
  - Document review (verified/rejected + notes + reviewer) and authorized document download; every download is audit-logged. Document file paths are never exposed in any Inertia payload (`toAdminArray()` omits `file_path`; `toPublicArray()` omits documents, phone, email entirely).
- **Factories**: `LocationFactory`, `OccupationCategoryFactory`, `OccupationFactory`, `WorkerProfileFactory` (with `approved()` / `published()` states).
- **Audit fixes carried into Phase 3**:
  - B1: occupation update no longer wipes Urdu/Pashto descriptions when the caller omits them (verified in code; the admin occupations form sends only `description_en`).
  - B1 (19 Dec 2026, this work): the same wipe existed in `updateCategory` — fixed the same way, descriptions are now preserved when the key is absent.
  - B2: `WorkerProfile::toPublicArray()` now excludes inactive occupations and locations.
  - D1: duplicate checks for locations, categories, and occupations now include soft-deleted rows (`withTrashed`), matching the unique indexes (validation error instead of HTTP 500) — verified in `LocationService` and `OccupationCatalogService` (create/update + slug checks).
- **Tests added**: `tests/Feature/Phase3/` — `WorkerApprovalWorkflowTest` (6 tests), `WorkerOnboardingTest` (6 tests), `VerificationDocumentTest` (3 tests).

---

## Phase 3 Code Verification (19 Dec 2026, read-only, no execution)
Verified by reading the branch code against Grand Master Prompt Part 6.5, Part 9 Phase 3, and Part 10 rules 1-2, 7-9:
- Registration role restriction: PASS (`CreateNewUser` allows only `customer`|`worker`; test covers both a worker grant and a `super_admin` rejection).
- Single-primary occupation/location: PASS (controller sync + request validation that primary must be among selected; tests cover both).
- Document validation + private storage: PASS (`mimes:jpg,jpeg,png,pdf`, max 5 MB, `local` disk = `storage/app/private`; no public symlink to it; download route gated by `reviewDocuments` policy + ownership check + audit log).
- Approve/reject/suspend/reactivate/publish: PASS (service is transactional, audit-logged, reactivate returns to `pending_review`, publish requires Approved, unapproved publish is blocked in the model `saving` hook as well as the service).
- Self-review blocked: PASS (policy `approve`/`reject`/`suspend`/`publish`/`reviewDocuments` all require `workers.verify` AND actor != profile owner; service `assertNotSelf` throws; test covers it).
- Privacy: PASS (`User` hides phone/password/2FA secret; shared Inertia props contain only the logged-in user's own id/name/email/roles; admin worker payloads contain no phone and no file paths; `contacts.view_private` permission exists in the seeder but no route uses it to expose phone — phone is never included).
- Resubmission: PARTIAL — a worker can re-submit after rejection (reason cleared, `submitted_at` set) and can re-upload documents, but there is no verification-history page and an approved/published worker can edit profile fields without the profile returning to review. Left as a known issue, not a Phase 3 blocker.

## Test-Isolation Fix (19 Dec 2026, this work)
- Problem: `phpunit.xml` set no test database and all DB tests used `DatabaseTransactions` against whatever database was configured (`kaamlink_dev`) and assumed roles/permissions were already seeded there. Tests were not self-contained and could touch dev data.
- Fix: `phpunit.xml` now sets `DB_CONNECTION=mysql`, `DB_DATABASE=kaamlink_test` (a separate MySQL database on the same server Amin already uses; sqlite was NOT chosen because his Windows PHP has `pdo_mysql` enabled but `pdo_sqlite` is not installed, per `TECHNICAL_ARCHITECTURE.md`). `tests/TestCase.php` now uses `RefreshDatabase` and seeds `RolesAndPermissionsSeeder` in `setUp()`. `DatabaseTransactions` was removed from all 7 DB test files (Phase 2: AuditLog, LocationManagement, OccupationCatalog, WorkerProfileFoundation; Phase 3: WorkerOnboarding, WorkerApprovalWorkflow, VerificationDocument).
- Amin must create the test database once before running tests (see Verification below). `RefreshDatabase` migrates `kaamlink_test` fresh; it never touches `kaamlink_dev`.

---

## Verification Results
- **Phase 2 (previous, owner-verified locally)**: 20 passed, 154 assertions; TypeScript passed; Vite build passed.
- **Phase 3 — EXECUTED AND PASSED in the Linux VM, 19 Dec 2026 (Amin did not need to test on his PC).** Environment built from scratch in the VM: PHP 8.4.29 (Ondrej sury.org repo; Ubuntu 24.04 apt only has PHP 8.3, and the committed `composer.lock` needs PHP >= 8.4.1), MySQL 8.0.46 with throwaway local `kaamlink_dev` + `kaamlink_test` databases, Composer 2.11.4, Node v24.22.1. Test copy: `~/workspace/kaamlink-phase3-test/` (plain file copy of this branch, no code changes made).
  - `php artisan migrate --force` on `kaamlink_dev`: all 13 migrations Ran, including Batch 3 `2026_12_08_000007_create_worker_verification_documents_table`. No `migrate:fresh`/`refresh`/`db:wipe` used.
  - `php artisan test`: **35 passed, 0 failed (213 assertions), 4.15s, exit 0** — Phase 1 (6), Phase 2 (12), Phase 3 (15: WorkerOnboarding 6, WorkerApprovalWorkflow 6, VerificationDocument 3), plus 2 example tests. Tests ran on `kaamlink_test` via `RefreshDatabase` as designed; `kaamlink_dev` has 0 users afterwards, confirming the test-isolation fix works.
  - `npm run typecheck` (`tsc --noEmit`): **passed, exit 0**.
  - `npm run build` (Vite v8.4.1): **passed, exit 0**, 2813 modules transformed, built in 1.60s.
  - No code fixes were needed — zero changes to the branch code. Nothing new to push; branch head remains `7fc561ad`.
- **New finding (not a blocker for Phase 3, needs a decision):** the committed `composer.lock` requires PHP >= 8.4.1 (locked symfony 8.2), while `composer.json` says `"php": "^8.3"`. On any PHP 8.3 machine `composer install` fails with 17 platform problems. Amin's Windows PC has PHP 8.4.28, so it works there, but the project's stated "PHP 8.3+" is misleading. Recommend either bumping `composer.json` to `^8.4` or documenting PHP 8.4 as required. Not changed in this work — awaiting Amin's call.
- Amin's Windows PC verification is now optional, not required: the same steps (`artisan migrate`, `artisan test`, `npm run typecheck`, `npm run build`) have already passed in the VM. If he still wants to run them locally, create `kaamlink_test` once first (`CREATE DATABASE kaamlink_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`), then run them on the `phase-3-worker-onboarding-verification` branch.
- Known limitations: new Phase 3 UI strings use English fallbacks via `t(key, fallback)` and still need full Urdu/Pashto keys; the admin workers list does not yet link to the detail page (detail is reachable at `/admin/workers/{id}`); profile photo upload is not included in this phase; approved workers can edit their profile without re-review (see above); `LocationService::update` still wipes `name_ur`/`name_ps` when those keys are omitted by an API caller (the admin UI always sends them).

---

## Phase 4 Completed Deliverables (20 Dec 2026)
- **No new migrations.** Phase 4 uses the existing Phase 1–3 schema only.
- **Public homepage (`GET /`, `HomeController`)**: hero with worker/service search (keyword + occupation + city), real DB stats (published workers, categories, occupations, locations — no fake numbers), popular categories and occupations ordered by real published-worker counts, featured verified workers (approved + published, best rated first), popular service locations, How KaamLink Works, Why Choose KaamLink, worker CTA. Empty states when nothing is published yet.
- **Worker directory (`GET /workers`, `Public\WorkersController@index`)**: search by worker name, headline, bio, occupation name, occupation alias, or category name; filters for location (province/district/city/locality, including sub-areas), category, occupation, availability, minimum rating, minimum experience, verified status; sort by rating/experience/newest; pagination (12/page). Only approved + published workers with active user accounts, projected through `WorkerProfile::toPublicArray()` — never phone, email, address, or documents.
- **Worker public profile (`GET /workers/{id}`)**: display name, headline, bio, occupations, service areas, experience, rating, completed jobs, availability, verification badge, related workers sharing an occupation. Unapproved, unpublished, rejected, suspended, or suspended-account workers return 404.
- **Category browsing (`GET /categories`, `GET /categories/{slug}`)** and **occupation browsing (`GET /occupations/{slug}`)**: active categories/occupations only, workers listed under the same published-only privacy gate; unknown or inactive slugs return 404.
- **Static pages**: About, Contact, Privacy Policy, Terms — localized headings; Contact invents no phone/email (directs visitors to register and use their dashboard).
- **Shared search service**: `App\Services\WorkerDirectoryService` — one published-only query base used by homepage, directory, category, and occupation pages, with location-descendant expansion and validated filters.
- **Localization**: 79 new `public.*` / `nav.*` keys in `lang/en.json` (216 keys) and `lang/ur.json` (216 keys, complete); `lang/ps.json` has 193 keys — short Pashto labels translated, 23 long paragraphs (How-it-works descriptions, About/Privacy/Terms bodies) fall back to English via `t(key, fallback)` and are listed as a known issue. RTL works via existing `AppLayout`/`DirectionProvider` + logical Tailwind utilities.
- **PHP version fix**: `composer.json` `php` bumped `^8.3` → `^8.4` (the committed `composer.lock` already required >= 8.4.1); `composer update --lock` run — only the content-hash, the php constraint, and plugin-api-version changed, no package versions. `composer validate` now passes. Amin's PC has PHP 8.4.28, so this does not break him. `AGENTS.md` stack line updated to PHP 8.4+.
- **Bug found and fixed by testing (Phase 4)**: the directory service's constrained eager load (`occupations:id,name_en,...`) omitted `is_active`, so `toPublicArray()` filtered out every occupation and location (null is falsy). Fixed by selecting `is_active` in the eager load. This was a real app bug, not a test bug.
- **Tests added**: `tests/Feature/Phase4/` — `PublicHomepageTest` (4), `WorkerDirectoryTest` (7), `WorkerProfilePageTest` (5), `CategoryOccupationBrowsingTest` (5), `StaticPagesTest` (5 incl. data provider), plus `CreatesPublishedWorkers` trait. Total: 61 tests (35 old + 26 new), 541 assertions.

## Verification Results (Phase 4 — executed in the Linux VM, 20 Dec 2026)
- Environment rebuilt in the VM (PHP/MySQL did not persist across the restart): PHP 8.4.29 (sury.org), Composer 2.11-dev, MySQL 8.0.46 with throwaway local `kaamlink_dev` + `kaamlink_test`, Node v24.22.1. Test copy: `~/workspace/kaamlink-phase4-work/` (plain file copy of the Phase 3 branch + Phase 4 work; no code executed from a git checkout).
- `php artisan migrate --force` on `kaamlink_dev`: all 13 migrations Ran (no new migrations in Phase 4). No `migrate:fresh`/`refresh`/`db:wipe` used.
- `php artisan test`: **61 passed, 0 failed (541 assertions), ~6s, exit 0** — Phase 1 (6), Phase 2 (12), Phase 3 (15), Phase 4 (26), plus 2 example tests. Tests ran on `kaamlink_test` via `RefreshDatabase`; `kaamlink_dev` has 0 users afterwards.
- `npm run typecheck` (`tsc --noEmit`): **passed, exit 0**.
- `npm run build` (Vite): **passed, exit 0**, built in ~2s.
- Failures found and fixed during this run (all in the work copy, none in production data): (1) test-helper hardcoded phone collided with the users unique phone constraint — fixed with unique generated phones; (2) the `is_active` eager-load bug above — fixed in `WorkerDirectoryService`.
- Known limitations: 23 long Pashto strings fall back to English; admin workers list still does not link to the detail page (pre-existing); no profile photo upload (pre-existing); approved workers can edit their profile without re-review (pre-existing); `LocationService::update` still wipes `name_ur`/`name_ps` when omitted by an API caller (pre-existing); the VM's PHP/MySQL install may not persist across restarts — the authoritative record is this report plus the test run above.

## Commands to Run the Application
- **Backend**: `C:\tools\php.exe artisan serve`
- **Frontend (Dev)**: `npm.cmd run dev`
- **Frontend (Production Build)**: `npm.cmd run build`
- **TypeScript Check**: `npm.cmd run typecheck`
- **Tests**: `C:\tools\php.exe artisan test`

---

## Remaining Missing Datasets & Next Recommended Phase
- **Authoritative Seed Datasets (Not Fabricated)**:
  - Verified Pakistani administrative locations dataset for launch areas.
  - Original 12-category / 156-entry occupation catalogue (ready to import/normalize without code changes via `OccupationCatalogService` & `occupation_aliases`).
- **Next Recommended Phase**: **Phase 5 — Service Requests & Bookings** (Grand Master Prompt Phase 5). Do NOT start Phase 5 without Amin's explicit approval. A merge of the Phase 3 branch to `main`, and then of the Phase 4 branch, is also still pending his approval — Phase 4 was built on top of the Phase 3 branch, so merge Phase 3 first, then Phase 4.
