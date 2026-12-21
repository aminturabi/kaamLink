# PROJECT_PROGRESS.md — KaamLink (کام لنک)

**Current Phase**: Phase 7 — Reviews, Ratings & Complaints
**Overall Status**: Phase 7 Implemented on branch `phase-7-reviews-ratings-complaints` — **Verified: 155/155 tests pass (1086 assertions), TypeScript clean, Vite build clean (Linux VM, 21 Dec 2026, see Verification Results). Not yet merged to `main`.**
**Last Updated**: 2026-12-21

---

## Phase Tracker

| Phase | Title | Status | Notes |
|---|---|---|---|
| Phase 0 | Environment Inspection, Planning & Validation | **Complete** | All 6 planning docs verified; full audit returned 2026-12-19 |
| Phase 1 | Initialization, Branding, i18n/RTL & Auth | **Complete** | `kaamlink_dev` migrated & seeded; Super Admin (`id=1`) verified |
| Phase 2 | Core Database, Locations, Occupations & Admin Management | **Complete** | 5 migrations (Batch 2), 6 models, 4 enums, 3 services, 5 policies, 6 FormRequests, 6 admin controllers, 7 admin React pages. Test count corrected: **12 Phase 2 tests** (20 total incl. Phase 1 + examples) |
| Phase 3 | Worker Registration, Verification & Admin Review | **Implemented — Verified 19 Dec 2026** | Code verified by reading + executed verification in Linux VM (see Verification Results): **35/35 tests pass (213 assertions), `tsc --noEmit` clean, Vite build clean**. Test-isolation fix + B1 category fix applied on this branch. Not yet merged to `main`. |
| Phase 4 | Public Website & Worker Discovery | **Implemented — Verified 20 Dec 2026** | Homepage, worker directory + profile, category/occupation browsing, static pages, all on branch `phase-4-public-website-worker-discovery` (see Phase 4 section below). **61/61 tests pass (541 assertions), TypeScript clean, Vite build clean** in the Linux VM. Not yet merged to `main`. |
| Phase 5 | Service Requests & Bookings | **Implemented — Verified 20 Dec 2026** | Full request/booking lifecycle, server-enforced transitions, admin assign/reassign, privacy-gated DTOs, all on branch `phase-5-service-requests-bookings` (see Phase 5 section below). **105/105 tests pass (799 assertions), TypeScript clean, Vite build clean** in the Linux VM. Not yet merged to `main`. |
| Phase 6 | Communication & Notifications | **Complete — merged to `main` 20 Dec 2026 (PR #4, `257d1b8`)** | Database notifications wired into BookingService, in-app booking messaging, notification centre + bell. **132/132 tests pass (984 assertions)** in the Linux VM. |
| Phase 7 | Reviews, Ratings & Complaints | **Implemented — Verified 21 Dec 2026** | Reviews on completed bookings (1–5 stars, one per booking), worker reply once, admin hide/unhide moderation, complaints with admin triage, all on branch `phase-7-reviews-ratings-complaints` (see Phase 7 section below). **155/155 tests pass (1086 assertions), TypeScript clean, Vite build clean** in the Linux VM. Not yet merged to `main`. |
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

## Phase 5 Completed Deliverables (20 Dec 2026)
Base: `main` head `4ee4005` (Phases 1–4 merged, 61 tests). Work copy `~/workspace/kaamlink-phase5-work/` (plain file copy of the main-head copy; no code executed from a git checkout). Branch: `phase-5-service-requests-bookings`. Do NOT merge to `main` without Amin's approval; do NOT start Phase 6.
- **Migrations (6 new, incremental only; 13 → 19 total)**:
  - `2026_12_20_000001_create_customer_profiles_table` — `customer_profiles` (`user_id` unique FK, `default_location_id` nullable FK, `address_notes`, `preferred_contact_method`).
  - `2026_12_20_000002_create_service_requests_table` — `service_requests` (`request_number` unique, `customer_id`/`occupation_id`/`location_id` FKs, `preferred_worker_profile_id` nullable FK, `title`, `description`, `address_summary` private, `preferred_date`, `preferred_time_slot`, `status` open|assigned|converted|cancelled).
  - `2026_12_20_000003_create_service_request_attachments_table` — `service_request_attachments` (private-disk `file_path`, `original_name`, `mime_type`, `size_kb`, `uploaded_by`).
  - `2026_12_20_000004_create_bookings_table` — `bookings` (`booking_number` unique, `service_request_id` nullable FK, `customer_id`, `worker_profile_id` nullable FK, `occupation_id`/`location_id` FKs, `scheduled_at`, `status` pending|accepted|declined|confirmed|in_progress|completed|cancelled|disputed, `quoted_amount`/`final_amount` nullable, `customer_notes`, `admin_notes`, `completed_at`, `cancelled_at`, `cancellation_reason`).
  - `2026_12_20_000005_create_booking_status_histories_table` — `booking_status_histories` (`booking_id` FK, `from_status`/`to_status`, `changed_by` FK, `note`).
  - `2026_12_20_000006_create_booking_assignments_table` — `booking_assignments` (`booking_id` nullable FK, `service_request_id` FK, `worker_profile_id` FK, `assigned_by` nullable FK, `status` pending|accepted|declined|reassigned, `responded_at`, `notes`).
  - Migration repair note: the first `artisan migrate` run left `booking_assignments` created but unrecorded because `assigned_by` used `nullOnDelete()` on a NOT NULL column (invalid `ON DELETE SET NULL` in MySQL). Fixed by making the column nullable in the migration; the empty just-created dev table was dropped and the migration re-ran clean. No data was involved (dev DB was empty).
- **Enums**: `ServiceRequestStatus`, `BookingStatus` (with `isTerminal()` / `isActive()`), `BookingAssignmentStatus`.
- **Models + factories**: `CustomerProfile`, `ServiceRequest` (with `scopeIncomingForWorker`, `toArrayFor`), `ServiceRequestAttachment`, `Booking` (with `toArrayFor`), `BookingStatusHistory`, `BookingAssignment`; factories for `ServiceRequest`, `Booking`, `CustomerProfile`. Request/booking numbers are generated (`REQ-YYYYMMDD-XXXXXX`, `BKG-YYYYMMDD-XXXXXX`) with a uniqueness retry.
- **BookingService (`App\Services\BookingService`)** — the single choke point for the lifecycle:
  - Transitions (server-enforced, never trust the frontend): pending → accepted/declined/cancelled; accepted → confirmed/cancelled; confirmed → in_progress/cancelled; in_progress → completed/cancelled/disputed; completed → disputed; cancelled/declined terminal; disputed → cancelled (admin review only). Actor rules enforced per step: accept/decline = assigned worker only; confirm = customer/admin; start = worker/admin; complete = worker/customer; dispute = customer/worker; cancel = any participant (+ admin); disputed→cancelled = admin only.
  - `createRequest` (published-worker gate for preferred selection, lazy `CustomerProfile`, attachments stored on the private `local` disk, audit-logged), `cancelRequest` (open/assigned only; cancels an attached pending booking), `acceptRequest` (converts request → accepted booking, request → converted, assignment accepted), `declineRequest` (records declined assignment, request stays open; declining a pending booking returns the request to open), `assignWorker` (admin: creates a pending booking or reassigns a pending one; accepted-or-later bookings cannot be reassigned — cancel first), `transitionBooking` (row lock, history row, `completed_at`/`cancelled_at`, audit log, assignment sync), `resolveDispute` (admin only).
  - One active booking per request: enforced with a `lockForUpdate` on the service request inside a transaction. MySQL has no partial unique index, so this is a service-level guard (see known issues).
  - Matching model (documented): a worker sees incoming requests that are directly selected for them, OR open requests with no preferred worker whose occupation AND location match the worker's active occupations and locations.
- **Policies**: `ServiceRequestPolicy` (owner, admin `bookings.manage`, attached worker, matching worker for open requests), `BookingPolicy` (participants + admin).
- **Controllers + routes** (all ownership/policy-checked):
  - Customer (`auth`): `GET /requests` (dashboard: own requests + bookings), `GET /requests/create`, `POST /requests`, `GET /requests/{id}`, `PATCH /requests/{id}/cancel`, `GET /requests/{id}/attachments/{id}/download`; `GET /bookings`, `GET /bookings/{id}`, `PATCH /bookings/{id}/confirm`, `PATCH /bookings/{id}/confirm-completed`, `PATCH /bookings/{id}/cancel`, `PATCH /bookings/{id}/dispute`.
  - Worker (`auth`, `role:worker`): `GET /worker/requests`, `GET /worker/requests/{id}`, `POST /worker/requests/{id}/accept|decline`; `GET /worker/bookings`, `GET /worker/bookings/{id}`, `PATCH /worker/bookings/{id}/accept|decline|start|complete|cancel|dispute`.
  - Admin (`permission:bookings.manage`): `GET /admin/requests`, `GET /admin/requests/{id}`, `POST /admin/requests/{id}/assign`, `GET /admin/requests/{id}/attachments/{id}/download`; `GET /admin/bookings`, `GET /admin/bookings/{id}`, `POST /admin/bookings/{id}/reassign`, `PATCH /admin/bookings/{id}/cancel`, `PATCH /admin/bookings/{id}/resolve-dispute`.
- **Privacy**: viewer-scoped DTOs (`ServiceRequest::toArrayFor`, `Booking::toArrayFor`). Exact address and phone/email are exposed only to the customer, the assigned worker once a booking is accepted or later, and admin with `contacts.view_private` (every admin private view is audit-logged as `admin.view_private_contact`). Browsing workers see only the area (location name) and occupation — no address, no contact. Attachments live on the private disk and download only for participants/admin (download audit-logged). Public directory verified not to leak the private address or phone (test). Contact-reveal decision (spec item 4 was undecided): phone is revealed between customer and worker only once the booking is accepted or later.
- **Frontend (13 new Inertia pages + `StatusBadge` component + types)**: `Requests/Index` (customer dashboard: requests + bookings), `Requests/Create` (occupation/location/worker selects, date/time slot, up to 3 attachments), `Requests/Show`, `Bookings/Index`, `Bookings/Show` (confirm, confirm-completed, cancel, dispute, history); `Worker/Requests/Index`, `Worker/Requests/Show` (accept/decline), `Worker/Bookings/Index`, `Worker/Bookings/Show` (accept/decline/start/complete/cancel/dispute, history); `Admin/Requests/Index`, `Admin/Requests/Show` (assign, assignments list), `Admin/Bookings/Index`, `Admin/Bookings/Show` (reassign, resolve-dispute, cancel, history, assignments). Nav links added: "My Requests" in `AppLayout` (authed users), Requests + Bookings in `AdminLayout` (bookings.manage).
- **Localization**: 83 new `requests.*` / `bookings.*` / `admin.requests.*` / `admin.bookings.*` / `nav.*` keys in `lang/en.json` (299 keys) and `lang/ur.json` (299 keys, complete); `lang/ps.json` (276 keys) uses the English text as fallback for all 83 new keys — Pashto translations for request/booking strings were not confidently known, listed as a known issue. RTL via existing layouts + logical utilities.
- **Tests added**: `tests/Feature/Phase5/` — `ServiceRequestCreationTest` (8), `ServiceRequestOwnershipTest` (6), `WorkerRequestResponseTest` (7), `BookingLifecycleTest` (10), `AdminBookingManagementTest` (7), `BookingPrivacyTest` (6), plus `CreatesPhase5Data` trait. Total: **105 tests (61 old + 44 new), 799 assertions**.
- **Bug found and fixed by testing (Phase 5)**: `Worker\BookingController::show` eager-loaded `customer:id,name` only, so an accepted booking showed the worker a null customer phone even though the DTO allowed it. Fixed by selecting `phone,email` in the eager load. This was a real app bug, not a test bug.
- **Explicitly NOT built (Phases 6–8)**: no commission, no payments, no reviews, no messaging/notifications centre. Status changes are visible to the other party on their dashboard list only (Phase 6 gap, noted below).

## Verification Results (Phase 5 — executed in the Linux VM, 20 Dec 2026)
- Environment rebuilt in the VM (PHP/MySQL did not persist across the restart): PHP 8.4.29 (sury.org), Composer 2.11.4, MySQL 8.0.46 with throwaway local `kaamlink_dev` + `kaamlink_test`, Node v24.22.1. Test copy: `~/workspace/kaamlink-phase5-work/` (plain file copy of the main-head copy + Phase 5 work; no code executed from a git checkout).
- Baseline before Phase 5 work: `php artisan test` **61 passed (541 assertions)** on main head `4ee4005`.
- `php artisan migrate --force` on `kaamlink_dev`: all 19 migrations Ran (13 old + 6 new). No `migrate:fresh`/`refresh`/`db:wipe` used. (One repair: the empty just-created `booking_assignments` dev table was dropped once after the nullable-`assigned_by` fix — see above.)
- `php artisan test`: **105 passed, 0 failed (799 assertions), ~11s, exit 0** — Phase 1 (6), Phase 2 (12), Phase 3 (15), Phase 4 (26), Phase 5 (44), plus 2 example tests. Tests ran on `kaamlink_test` via `RefreshDatabase`; `kaamlink_dev` has 0 users, 0 requests, 0 bookings afterwards.
- `npm run typecheck` (`tsc --noEmit`): **passed, exit 0** (2 errors found and fixed during the run: `router.patch` payload typed as `Record<string, unknown>` in the two booking Show pages).
- `npm run build` (Vite): **passed, exit 0**, built in ~2s; all 13 new pages present in the build manifest.
- Known issues / limitations (Phase 5):
  - One-active-booking-per-request is a service-level guard (row lock + check in a transaction), not a DB partial unique index — MySQL does not support partial indexes. A direct DB write bypassing `BookingService` could create a second active booking.
  - All 83 new Pashto strings use English fallback text; no confident Pashto translations were available for request/booking strings.
  - Workers browsing incoming requests see attachment file names only; there is no worker attachment-download route (attachments download for customer + admin only). An assigned worker who needs a photo must get it from the customer/admin for now.
  - No notifications: when a booking status changes, the other party only learns about it by opening their dashboard list (Phase 6 gap).
  - `scheduled_at` is derived from `preferred_date` + time slot (morning 09:00, afternoon 14:00, evening 17:00, any 10:00); there is no free-form time picker yet.
  - Pre-existing (not Phase 5): 23 long Pashto strings from Phase 4 still fall back to English; admin workers list still does not link to the detail page; no profile photo upload; approved workers can edit their profile without re-review; `LocationService::update` still wipes `name_ur`/`name_ps` when omitted by an API caller; the VM's PHP/MySQL install may not persist across restarts.

## Phase 6 Completed Deliverables (20 Dec 2026)
Base: `main` head `5f71521` (Phases 1–5 merged, 105 tests). Work copy `~/workspace/kaamlink-phase6-work/` (plain file copy of `~/workspace/kaamlink-phase5-work/`, whose content is the merged main content; no code executed from a git checkout). Branch: `phase-6-communication-notifications`. Do NOT merge to `main` without Amin's approval; do NOT start Phase 7.
- **Numbering note**: `DEVELOPMENT_ROADMAP.md` still lists Phase 5 as "Trust, Notifications, Reports & Security Hardening" and has no Communication & Notifications phase — it is stale relative to the Grand Master Prompt numbering, which this file follows (Phase 5 = Service Requests & Bookings, Phase 6 = Communication & Notifications, Phase 7 = Reviews/Ratings/Complaints, Phase 8 = Commission). The roadmap file was not rewritten in this phase; it needs a numbering pass before Phase 7.
- **Migrations (3 new, incremental only; 19 → 22 total)**:
  - `2026_12_20_000007_create_notifications_table` — Laravel's standard `notifications` table (uuid id, morphs notifiable, data, read_at).
  - `2026_12_20_000008_create_conversations_table` — `conversations` (`booking_id` unique FK, `customer_id` FK, `worker_profile_id` nullable FK).
  - `2026_12_20_000009_create_messages_table` — `messages` (`conversation_id` FK cascade, `sender_id` FK, `body`, `read_at`).
- **Notifications (database channel only — no SMS, no push, no real email provider configured)**:
  - `App\Notifications\KaamLinkNotification` — one generic notification class, `via()` returns `['database']` only. Payloads carry translation keys (`title_key`/`body_key`), safe identifiers (booking/request numbers, status, display names) and a target (booking/request + id) — never phone, email, or address (test asserts the payload contains none of them).
  - `App\Services\NotificationService` — the single place that decides who gets notified. Wired into `BookingService` (the lifecycle choke point) so a status change cannot happen without its notification, inside the same transaction (a rolled-back change leaves no notification behind):
    - Request created → the selected worker, or every published worker whose active occupations AND locations match the request.
    - Worker accepted/declined a request → the customer (`request_accepted` / `request_declined`).
    - Booking status changed → the other participant; when an admin acts, BOTH participants (covers admin cancel and dispute resolution).
    - Admin assigned/reassigned → customer + new worker (`worker_assigned`); on reassign the previous worker is told they were moved off (`worker_reassigned_away`).
    - New message → the other participant (`message_received`).
  - `NotificationController` (`GET /notifications`, `PATCH /notifications/{id}/read`, `POST /notifications/read-all`) — every query is scoped to the logged-in user; marking another user's notification read returns 404. Unread count is shared on every Inertia response (`auth.user.unread_notifications_count`) for the bell.
- **In-app messaging (one conversation per booking)**:
  - Models `Conversation` (`forBooking()` lazy creation, `isParticipant`/`canSend`/`otherParticipant`) and `Message` (viewer-scoped `toArrayFor()` — sender name + role only, never contact data); factories for both.
  - `App\Services\MessagingService` — `sendMessage()` (participants only, blocked on cancelled/declined bookings, 1–2000 chars, notifies the other participant) and `markReadFor()` (viewing marks the other side's messages read; admin views never mark read).
  - `ConversationPolicy` — view = customer / currently assigned worker / admin (moderation); send = participants only, never on cancelled/declined bookings.
  - `ConversationController` — participant view `GET /bookings/{booking}/conversation` (messages oldest-first, 20/page, marks read) and send `POST /bookings/{booking}/messages`; admin moderation `GET /admin/bookings/{booking}/conversation` (read-only, audit-logged as `conversation.moderated_view`, never marks read, cannot send). The participant route returns 403 for an admin who is not a participant, so admin views always go through the audited route. There is no route to a conversation except through a booking id — no open chat, no chat without a booking.
  - Reassignment: `BookingService::assignWorker` updates the conversation's `worker_profile_id` when one exists, so a reassigned-away worker immediately loses access (tested: 403 on view and send).
- **Frontend (2 new pages + `NotificationBell` + types + links)**:
  - `Notifications/Index` — user's notifications, unread count, mark-one-read (marks read then navigates to the booking/request/conversation), mark-all-read; body text is interpolated from stored params and the booking status is translated to the viewer's language.
  - `Bookings/Conversation` — message thread (own messages end-aligned), send form when `can_send`, read-only moderator notice for admins; renders inside `AppLayout` for participants and `AdminLayout` for moderators.
  - `NotificationBell` in `AppLayout` (authed users) and `AdminLayout`, with unread badge (capped at 99), plus a "Notifications" nav link in `AppLayout`.
  - "Messages" card linking to the conversation added to customer `Bookings/Show`, worker `Worker/Bookings/Show`, and admin `Admin/Bookings/Show` (moderation link).
  - Types: `NotificationItem`, `MessageItem`, `ConversationInfo`, `AuthUser.unread_notifications_count`.
- **Localization**: 33 new `notifications.*` / `messages.*` / `nav.notifications` keys in `lang/en.json` (332 keys) and `lang/ur.json` (332 keys, complete); `lang/ps.json` (309 keys) uses the English text as fallback for all 33 new keys — Pashto translations for notification/message strings were not confidently known, listed as a known issue. RTL via existing layouts + logical utilities.
- **Tests added**: `tests/Feature/Phase6/` — `BookingNotificationTest` (10), `MessagingAccessTest` (11), `NotificationCentreTest` (6), plus `CreatesPhase6Data` trait. Total: **132 tests (105 old + 27 new), 984 assertions**.
- **Bug found and fixed by testing (Phase 6)**: `NotificationService::notifyRequestCreated` used `wherePivot('is_active', true)` inside `whereHas`, which generates invalid SQL (`` `pivot` = is_active ``, QueryException). Fixed by referencing the pivot table columns directly (`worker_occupations.is_active`, `worker_locations.is_active`). This was a real app bug, not a test bug.
- **Explicitly NOT built (Phases 7–8)**: no reviews/complaints (Phase 7), no commission/payments (Phase 8), no SMS, no push notifications, no email sending beyond Laravel's existing log mailer in dev (no real mail provider configured). No message attachments (the spec does not require them).

## Verification Results (Phase 6 — executed in the Linux VM, 20 Dec 2026)
- Environment rebuilt in the VM (PHP/MySQL did not persist across the restart): PHP 8.4.28 (sury.org), Composer 2.11.4, MySQL 8.0.46 with throwaway local `kaamlink_dev` + `kaamlink_test`, Node v24.22.1. Test copy: `~/workspace/kaamlink-phase6-work/` (plain file copy of the Phase 5 work copy, which is the merged main content; no code executed from a git checkout).
- Baseline note: the baseline suite was NOT re-run on the untouched copy before Phase 6 code changes in this run (the change work began while the environment was being rebuilt); the standing baseline is the Phase 5 verification on this exact base: **105 passed (799 assertions), 20 Dec 2026**. All 105 old tests pass again in the final run below, so no regression.
- First test run after the changes: **82 passed, 50 failed**. 49 failures were a missing Vite manifest (`public/build` is excluded from the work copy) on every test that renders a full Inertia page — fixed by running `npm install` + `npm run build` in the work copy, which is a verification-environment step, not a code fix. The 50th failure was the real `wherePivot` bug above, fixed in `NotificationService`.
- `php artisan migrate --force` on `kaamlink_dev`: all 22 migrations Ran (19 old + 3 new). No `migrate:fresh`/`refresh`/`db:wipe` used.
- `php artisan test`: **132 passed, 0 failed (984 assertions), ~16s, exit 0** — Phase 1 (6), Phase 2 (12), Phase 3 (15), Phase 4 (26), Phase 5 (44), Phase 6 (27), plus 2 example tests. Tests ran on `kaamlink_test` via `RefreshDatabase`; `kaamlink_dev` has 0 users, 0 requests, 0 bookings, 0 notifications, 0 conversations, 0 messages afterwards.
- `npm run typecheck` (`tsc --noEmit`): **passed, exit 0**.
- `npm run build` (Vite): **passed, exit 0**, built in ~1s; `Notifications/Index` and `Bookings/Conversation` present in the build manifest.
- Known issues / limitations (Phase 6):
  - All 33 new Pashto strings use English fallback text; no confident Pashto translations were available for notification/message strings.
  - A newly assigned worker can see the booking conversation's earlier messages (continuity for the customer, who does not have to repeat information); the messages contain no phone/email/address.
  - `DEVELOPMENT_ROADMAP.md` phase numbering is stale vs the Grand Master Prompt — a mapping note was added to the top of that file in Phase 7 (21 Dec 2026) instead of a rewrite.
  - Pre-existing (not Phase 6): 23 long Pashto strings from Phase 4 still fall back to English; admin workers list still does not link to the detail page; no profile photo upload; approved workers can edit their profile without re-review; `LocationService::update` still wipes `name_ur`/`name_ps` when omitted by an API caller; the VM's PHP/MySQL install may not persist across restarts.

## Phase 7 Completed Deliverables (21 Dec 2026)
Base: `main` head `257d1b8` (Phases 1–6 merged, 132 tests). Work copy `~/workspace/kaamlink-phase7-work/` (plain file copy of the merged main content; no code executed from a git checkout). Branch: `phase-7-reviews-ratings-complaints`. Do NOT merge to `main` without Amin's approval; do NOT start Phase 8.
- **Spec note**: `PROJECT_SPECIFICATION.md` item 14 (ratings/reviews, admin moderation, automatic aggregate update) and item 15 (complaints, admin triage, statuses `open`, `investigating`, `resolved`, `dismissed`) are the spec basis. This phase uses the Grand Master Prompt's complaint statuses `open|under_review|resolved|rejected` (`under_review` = spec's `investigating`, `rejected` = spec's `dismissed`). A worker reply to a review is not in the spec but is in the task's review-table design (`worker_reply`), so it is implemented (one reply, no edit) and noted here.
- **Migrations (2 new, incremental only; 22 → 24 total)**:
  - `2026_12_21_000001_create_reviews_table` — `reviews` (`booking_id` UNIQUE FK, `customer_id`, `worker_profile_id`, `rating`, `comment` nullable, `worker_reply`/`worker_reply_at` nullable, `is_hidden` default false).
  - `2026_12_21_000002_create_complaints_table` — `complaints` (`booking_id`, `filed_by`, `category`, `description`, `status` default `open`, `admin_notes`, `resolved_at`, `resolved_by`).
- **Enums**: `ComplaintStatus` (open|under_review|resolved|rejected, with `isTerminal()`/`isActive()`), `ComplaintCategory` (service_quality|behaviour|no_show|overcharging|safety|other).
- **Models + factories**: `Review` (`toPublicArray()` — reviewer display name only, never phone/email/address; `toAdminArray()` adds the hidden flag), `Complaint` (`toArrayFor()` — admin notes shown to participants only once resolved/rejected); factories for both.
- **ReviewService (`App\Services\ReviewService`)** — single choke point: submit only by the booking's own customer and only after completion; one review per booking (service check + unique DB constraint); rating 1–5; no edit after submission; worker replies once (no edit); admin hide/unhide only (no edit of text/rating, no delete path); every write/ moderation action audit-logged; review submission notifies the worker. `refreshWorkerRating()` recomputes the worker's stored `average_rating` (visible reviews only) and `total_completed_jobs` (count of completed bookings) from real data — this also wires up `total_completed_jobs`, which no earlier phase ever updated (it was always 0).
- **ComplaintService (`App\Services\ComplaintService`)** — single choke point: filing only by a booking participant; one active (open/under_review) complaint per filer per booking; filing never changes the booking status (a disputed booking is the separate Phase 5 state); admin-only transitions open → under_review|resolved|rejected, under_review → resolved|rejected, resolved/rejected terminal; every filing and transition audit-logged; filing notifies all admins with `complaints.manage` plus the other participant, and each transition notifies the filer and the other participant (via `NotificationService`, three new kinds: `review_submitted`, `complaint_filed`, `complaint_updated`).
- **Permissions**: new `reviews.moderate` permission added to `RolesAndPermissionsSeeder` (super_admin gets all permissions; admin_staff list updated too). `complaints.manage` already existed.
- **Controllers/routes**: customer `POST /bookings/{booking}/reviews`; worker `PATCH /worker/reviews/{review}/reply`; participant `GET /complaints`, `GET /complaints/{complaint}`, `POST /bookings/{booking}/complaints`; admin `GET /admin/reviews`, `PATCH /admin/reviews/{review}/hide|unhide` (permission `reviews.moderate`), `GET /admin/complaints`, `GET /admin/complaints/{complaint}`, `PATCH /admin/complaints/{complaint}` (permission `complaints.manage`). Booking show pages (customer, worker, admin) now pass the booking's review and complaints; public worker profile passes paginated visible reviews.
- **Frontend**: public worker profile shows visible reviews with stars and worker replies; customer booking page has the review form (completed bookings only) and complaint form; worker booking page shows the review with a one-time reply form and a complaint form; `Complaints/Index` + `Complaints/Show` (participant); `Admin/Reviews/Index` (filter visible/hidden, hide/unhide); `Admin/Complaints/Index` + `Admin/Complaints/Show` (triage form); "My complaints" link in `AppLayout`, Reviews + Complaints items in `AdminLayout`.
- **Localization**: 50 new `reviews.*` / `complaints.*` / `admin.reviews.*` / `admin.complaints.*` / `notifications.*` keys in `lang/en.json` (382 keys) and `lang/ur.json` (382 keys, complete); `lang/ps.json` has 359 keys — all 50 new keys fall back to English, listed as a known issue.
- **Docs**: `DEVELOPMENT_ROADMAP.md` numbering note added (21 Dec 2026) mapping its stale Phase 3–5 numbers to the Grand Master Prompt numbering instead of rewriting the file.
- **Explicitly NOT built (Phase 8)**: no commission/payments, no SMS/push/real email, no messaging changes beyond reusing Phase 6 notifications.
- **Tests added**: `tests/Feature/Phase7/` — `ReviewTest` (10), `ComplaintTest` (7), `AdminModerationTest` (6), plus `CreatesPhase7Data` trait. Total: 155 tests (132 old + 23 new), 1086 assertions.

## Verification Results (Phase 7 — executed in the Linux VM, 21 Dec 2026)
- Environment: PHP 8.4.28, Composer 2.11.4, MySQL 8.0.46, Node v24.22.1 (all still present from the Phase 6 run; no reinstall needed). Test copy: `~/workspace/kaamlink-phase7-work/`.
- Baseline re-run on the untouched copy before Phase 7 code changes: **132 passed, 0 failed (984 assertions)** — no regression baseline established this time (Phase 6 had skipped this step).
- `php artisan migrate --force` on `kaamlink_dev`: 2 new migrations Ran (22 → 24 total). No `migrate:fresh`/`refresh`/`db:wipe` used.
- First Phase 7 test run: **22 passed, 1 failed**. The failure was a test expectation, not an app bug: `complaint_updated` correctly fires on every transition, so the filer had 2 notifications (under_review + resolved), not 1. Test corrected; no app code changed.
- Final `php artisan test`: **155 passed, 0 failed (1086 assertions), ~20s, exit 0** — Phase 1 (6), Phase 2 (12), Phase 3 (15), Phase 4 (26), Phase 5 (44), Phase 6 (27), Phase 7 (23), plus 2 example tests. Tests ran on `kaamlink_test` via `RefreshDatabase`; `kaamlink_dev` has 0 users, 0 reviews, 0 complaints, 0 bookings afterwards.
- `npm run typecheck` (`tsc --noEmit`): **passed, exit 0**.
- `npm run build` (Vite): **passed, exit 0**, built in 1.87s; `Admin/Reviews/Index`, `Admin/Complaints/Index|Show`, `Complaints/Index` present in the build manifest.
- Known issues / limitations (Phase 7):
  - All 50 new Pashto strings use English fallback text (no confident Pashto translations available for review/complaint strings).
  - No review editing and no review deletion (deliberate: the spec allows moderation only via hiding; hide/unhide is the moderation path).
  - A newly assigned worker can see earlier messages on a booking (pre-existing Phase 6 note, unchanged).
  - Pre-existing (not Phase 7): 23 long Pashto strings from Phase 4 still fall back to English; admin workers list still does not link to the detail page; no profile photo upload; approved workers can edit their profile without re-review; `LocationService::update` still wipes `name_ur`/`name_ps` when omitted by an API caller; the VM's PHP/MySQL install may not persist across restarts.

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
- **Next Recommended Phase**: **Phase 8 — Commission & Financial Settlements** (Grand Master Prompt Phase 8). Do NOT start Phase 8 without Amin's explicit approval. A merge of the `phase-7-reviews-ratings-complaints` branch to `main` is also pending his approval.
