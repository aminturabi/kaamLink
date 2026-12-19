# PROJECT_PROGRESS.md — KaamLink (کام لنک)

**Current Phase**: Phase 3 — Worker Registration, Verification & Admin Review
**Overall Status**: Phase 3 Implemented on branch `phase-3-worker-onboarding-verification` — Code-verified by reading, tests NOT yet executed anywhere
**Last Updated**: 2026-12-19

---

## Phase Tracker

| Phase | Title | Status | Notes |
|---|---|---|---|
| Phase 0 | Environment Inspection, Planning & Validation | **Complete** | All 6 planning docs verified; full audit returned 2026-12-19 |
| Phase 1 | Initialization, Branding, i18n/RTL & Auth | **Complete** | `kaamlink_dev` migrated & seeded; Super Admin (`id=1`) verified |
| Phase 2 | Core Database, Locations, Occupations & Admin Management | **Complete** | 5 migrations (Batch 2), 6 models, 4 enums, 3 services, 5 policies, 6 FormRequests, 6 admin controllers, 7 admin React pages. Test count corrected: **12 Phase 2 tests** (20 total incl. Phase 1 + examples) |
| Phase 3 | Worker Registration, Verification & Admin Review | **Implemented — Pending Test/Build Verification** | Code verified by reading on 2026-12-19 (see below). Test-isolation fix + B1 category fix applied on this branch. Tests/builds NOT yet executed in the VM (no PHP there) or on Amin's Windows PC. Do NOT merge to `main` until the Windows verification below passes. |
| Phase 4 | Public Website, Worker Discovery, Service Requests & Bookings | Pending | Repo-docs numbering; in the Grand Master Prompt this splits into Phase 4 (public/discovery), Phase 5 (requests/bookings), Phase 6 (comms/notifications). Awaiting explicit approval after Phase 3 verification passes. |
| Phase 5 | Reviews, Complaints, Notifications, Reports & Hardening | Pending | Repo-docs numbering; in the Grand Master Prompt this is Phases 7-11. |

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
- **Phase 3**: **NOT EXECUTED YET — by anyone.** The Linux VM used for this work has no PHP, Composer, or MySQL (`php: command not found`, Node v24.22.1 only), and the work copy has no `vendor/` or `node_modules/`, so no test, typecheck, or build was run here and none was faked. Amin must run the verification below on his Windows PC, in `D:\Projects\LocalServices`, on the `phase-3-worker-onboarding-verification` branch:
  1. Create the test database once (MySQL Workbench or a MySQL client as a user with CREATE DATABASE privilege):
     `CREATE DATABASE kaamlink_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
  2. `C:\tools\php.exe artisan migrate` (applies Batch 3 to `kaamlink_dev` only)
  3. `C:\tools\php.exe artisan test` (expected: 35 tests — 20 Phase 1/2 + 15 Phase 3 — all on `kaamlink_test`, `kaamlink_dev` untouched)
  4. `npm.cmd run typecheck`
  5. `npm.cmd run build`
- Known limitations: new Phase 3 UI strings use English fallbacks via `t(key, fallback)` and still need full Urdu/Pashto keys; the admin workers list does not yet link to the detail page (detail is reachable at `/admin/workers/{id}`); profile photo upload is not included in this phase; approved workers can edit their profile without re-review (see above); `LocationService::update` still wipes `name_ur`/`name_ps` when those keys are omitted by an API caller (the admin UI always sends them).

---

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
- **Next Recommended Phase**: **Phase 4 — Public Website & Worker Discovery** (awaiting explicit approval after Phase 3 local verification passes). Do NOT start Phase 4 before that verification.
