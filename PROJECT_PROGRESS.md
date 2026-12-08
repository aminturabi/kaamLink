# PROJECT_PROGRESS.md — KaamLink (کام لنک)

**Current Phase**: Phase 3 — Worker Registration, Verification & Admin Review
**Overall Status**: Phase 3 Implemented on branch `phase-3-worker-onboarding-verification` — Pending Local Verification by Project Owner
**Last Updated**: 2026-12-08

---

## Phase Tracker

| Phase | Title | Status | Notes |
|---|---|---|---|
| Phase 0 | Environment Inspection, Planning & Validation | **Complete** | All 6 planning docs verified |
| Phase 1 | Initialization, Branding, i18n/RTL & Auth | **Complete** | `kaamlink_dev` migrated & seeded; Super Admin (`id=1`) verified |
| Phase 2 | Core Database, Locations, Occupations & Admin Management | **Complete** | 5 migrations (Batch 2), 6 models, 4 enums, 3 services, 5 policies, 6 FormRequests, 6 admin controllers, 7 admin React pages. Test count corrected: **12 Phase 2 tests** (20 total incl. Phase 1 + examples) |
| Phase 3 | Worker Registration, Verification & Admin Review | **Implemented — Pending Local Verification** | See deliverables below. Tests/builds NOT yet run by Muse (Option B workflow: owner runs them locally) |
| Phase 4 | Public Website, Worker Discovery, Service Requests & Bookings | Pending | — |
| Phase 5 | Reviews, Complaints, Notifications, Reports & Hardening | Pending | — |

---

## Phase 3 Completed Deliverables
- **Migration (Batch 3, incremental only)**:
  - `2026_12_08_000007_create_worker_verification_documents_table` — creates `worker_verification_documents` (private file metadata, review status) and adds `rejection_reason`, `review_notes`, `submitted_at` to `worker_profiles`. No destructive changes.
- **Worker onboarding (self-service)**:
  - Registration can now create a `worker` account (role selection is restricted to `customer`|`worker` server-side; privileged roles are rejected).
  - `Worker/ProfileController` at `/worker/profile`: create/edit profile, select multiple occupations & locations with **single-primary enforcement**, set availability, submit for review.
  - Verification document upload to the **private** `local` disk (`storage/app/private/verifications/...`), validated types (`jpg`, `jpeg`, `png`, `pdf`, max 5 MB) and document types (`cnic_front`, `cnic_back`, `selfie`, `certificate`, `other`). Workers can delete their own non-verified documents.
- **Admin verification workflow**:
  - Worker detail view (`Admin/Workers/Show`) with occupations, locations, documents.
  - `WorkerVerificationService`: approve, reject (reason required), suspend, reactivate (returns to `pending_review`, never auto-approves), publish, unpublish — all transactional and audit-logged; self-review is blocked in both the policy and the service.
  - Document review (verified/rejected + notes + reviewer) and authorized document download; every download is audit-logged. Document file paths are never exposed in any Inertia payload.
- **Factories**: `LocationFactory`, `OccupationCategoryFactory`, `OccupationFactory`, `WorkerProfileFactory` (with `approved()` / `published()` states).
- **Audit fixes carried into Phase 3**:
  - B1: occupation update no longer wipes Urdu/Pashto descriptions when the caller omits them.
  - B2: `WorkerProfile::toPublicArray()` now excludes inactive occupations and locations.
  - D1: duplicate checks for locations, categories, and occupations now include soft-deleted rows, matching the unique indexes (validation error instead of HTTP 500).
- **Tests added (not yet executed by Muse)**: `tests/Feature/Phase3/` — `WorkerApprovalWorkflowTest` (6 tests), `WorkerOnboardingTest` (6 tests), `VerificationDocumentTest` (3 tests).

---

## Verification Results
- **Phase 2 (previous, owner-verified locally)**: 20 passed, 154 assertions; TypeScript passed; Vite build passed.
- **Phase 3**: **NOT RUN by Muse.** Owner to run locally:
  - `C:\tools\php.exe artisan migrate` (applies Batch 3 to `kaamlink_dev`)
  - `C:\tools\php.exe artisan test`
  - `npm.cmd run typecheck`
  - `npm.cmd run build`
- Known limitations: new Phase 3 UI strings use English fallbacks via `t(key, fallback)` and still need full Urdu/Pashto keys; the admin workers list does not yet link to the detail page (detail is reachable at `/admin/workers/{id}`); profile photo upload is not included in this phase.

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
- **Next Recommended Phase**: **Phase 4 — Public Website & Worker Discovery** (awaiting explicit approval after Phase 3 local verification passes).
