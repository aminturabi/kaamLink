# DEVELOPMENT_ROADMAP.md — KaamLink (کام لنک)

Each phase must be implemented, tested, and verified before proceeding to the next phase.

> **Numbering note (added 21 Dec 2026, Phase 7):** this file's Phase 3–5
> numbering is stale relative to the Grand Master Prompt, which is the
> numbering `PROJECT_PROGRESS.md` and the branches follow. Mapping:
> roadmap Phase 3 = Grand Master Phases 3 + 4; roadmap Phase 4 = Grand
> Master Phases 5 + 8; roadmap Phase 5 = Grand Master Phases 6 + 7 + 9
> + 11. The feature lists below are still accurate; only the phase
> numbers differ. Do not renumber the roadmap without also updating
> `PROJECT_PROGRESS.md` and the branch names.

---

## Phase 0: Environment & Planning *(Current Phase)*
- Inspect workspace and local toolchain (PHP, Composer, Node.js, npm, MySQL, Git).
- Verify compatibility with Laravel 13, PHP 8.3+, React 19, Inertia.js 3, Tailwind CSS 4, MySQL 8.
- Produce `AGENTS.md`, `PROJECT_SPECIFICATION.md`, `DATABASE_DOCUMENTATION.md`, `TECHNICAL_ARCHITECTURE.md`, `DEVELOPMENT_ROADMAP.md`, and `PROJECT_PROGRESS.md`.
- **Gate**: User reviews and approves plan + verifies PHP 8.3+ / MySQL 8+ availability in their Windows terminal. *(Note: The 12-category / 156-entry occupation catalogue is not required to start Phase 1.)*

---

## Phase 1: Project Initialization, Branding, i18n/RTL & Auth Foundation
- Initialize Laravel 13 project with MySQL 8 configuration.
- Install and configure React 19, Inertia.js 3 (`@inertiajs/react`, `@inertiajs/vite`), TypeScript, Tailwind CSS 4, shadcn/ui, Laravel Fortify, and Spatie Laravel Permission.
- Set up centralized KaamLink (`کام لنک`) branding, color tokens (`#142B45`, `#16A6A1`, `#FFFFFF`, `#EAF3F8`, `#64748B`), and `<BrandLogo />` component.
- Implement multilingual infrastructure (`en`, `ur`, `ps`) with `SetLocale` middleware, `dir="rtl"` support, Radix `DirectionProvider`, and language switcher.
- Configure roles (`super_admin`, `admin_staff`, `customer`, `worker`), permissions seeder, and CLI command for creating the initial `super_admin` (no hardcoded credentials).
- **Verification**: Auth flows, role middleware, `en`/`ur`/`ps` RTL switching, `tsc --noEmit`, Vite build, and Phase 1 feature tests pass.

---

## Phase 2: Database Schema, Locations & Occupation Catalog *(Complete)*
- Implemented migrations for `locations`, `occupation_categories`, `occupations`, `occupation_aliases`, `worker_profiles`, `worker_occupations`, `worker_locations`, and `audit_logs` with `restrictOnDelete` / `softDeletes` integrity policies.
- Built Admin Location Management (hierarchical tree, `en`/`ur`/`ps`, flexible levels, duplicate & cycle protection, safe deletion).
- Built Admin Occupation Category & Occupation Management (category details, featured toggle, searchable aliases, duplicate prevention).
- Built Admin Worker Listing Foundation (`display_name`, occupations, locations, verification/publication/availability statuses, no PII leaks) and immutable Audit Logs viewer.
- Verified with 20 passing PHPUnit tests (`154` assertions), `tsc --noEmit` (`0` errors), and `vite build`.
- *Deferred to Phase 3/later*: `customer_profiles`, `worker_verification_documents`, full worker verification workflow, and importing authoritative Pakistani administrative locations & the 12-category / 156-entry occupation catalogue once supplied.

---

## Phase 3: Worker Registration, Verification & Public Directory
- Build Worker Self-Registration flow (profile, occupations, service areas, private verification document upload).
- Build Private Document Storage & Admin Worker Verification workflow (`pending_review` -> `approved` / `rejected` / `suspended` with audit logs).
- Build Public Homepage and Public Worker Directory with filters (category, occupation, location, availability, rating) — strictly showing only `approved` workers and **never** exposing phone numbers or private PII.
- Build Public Worker Profile page (localized, mobile-responsive).
- **Verification**: Privacy/PII leak tests, approval gate tests, directory filter tests, RTL layout check.

---

## Phase 4: Service Requests, Bookings, Assignments, Commissions & Cash Settlements
- Build Customer Service Request submission and Customer Dashboard (`customer_profiles`).
- Build Admin Booking & Worker Assignment workflow (assign/reassign verified workers, `booking_status_histories` tracking).
- Build Worker Dashboard (assigned jobs, accept/decline, status progression `accepted` -> `in_progress` -> `completed`, availability toggle).
- Build Configurable Commission Management & Manual Cash Settlements (`commission_rules` CRUD by `super_admin`, `CommissionCalculatorService` with booking-level rate/amount snapshots, `commission_transactions` ledger, `booking_payments`, and `commission_settlements` for manual cash commission collection).
- **Verification**: End-to-end booking lifecycle tests, commission calculation & snapshot immutability tests, manual cash settlement tests (partial/full), and authorization tests pass.

---

## Phase 5: Trust, Notifications, Reports & Security Hardening
- Build Ratings & Reviews (1–5 stars on completed bookings, automatic worker aggregate rating update, admin moderation).
- Build Complaints module (customer/worker filing, admin investigation & resolution workflow).
- Build Localized Notifications (in-app notification center + email templates in `en`/`ur`/`ps`).
- Build Admin Reports (bookings, worker growth, verification backlog, commission revenue with date filters).
- Final security & privacy audit: rate limiting, Fortify 2FA for admins, private file access audit, mobile & RTL QA across all pages.
- **Verification**: Full automated test suite, TypeScript check, production Vite build, and final readiness report.
