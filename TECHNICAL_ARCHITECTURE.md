# TECHNICAL_ARCHITECTURE.md — KaamLink (کام لنک)

## 1. Environment Inspection & Compatibility Report

### 1.1 Verified Local Environment (Observed)
| Tool / Runtime | Status | Observed Result |
|---|---|---|
| PHP (`C:\tools\php.exe`) | **Verified** | `8.4.28` (NTS Visual C++ 2022 x64; `pdo_mysql` enabled, `pdo_sqlite` not installed) |
| Composer | **Verified** | `2.10.3` (`C:\ProgramData\ComposerSetup\bin\composer.phar`) |
| MySQL (`MySQL84` on `127.0.0.1:3307`) | **Verified** | `8.4.13` (`kaamlink_dev`, authenticated via `.env`) |
| Node.js | **Verified** | `v24.21.0` |
| npm | **Verified (`npm.cmd`)** | `11.19.0` (`npm.ps1` blocked by PowerShell policy; use `npm.cmd`) |
| Git | **Verified** | `2.55.0.windows.5` |

### 1.2 Stack Compatibility Analysis
- **Laravel 13 & PHP 8.3+**: Laravel 13 (released March 2026) requires **PHP 8.3 minimum** (supports 8.3, 8.4, 8.5; drops PHP 8.2). If the local XAMPP installation uses PHP 8.2 or earlier, Laravel 13 will fail to install or run.
- **Inertia.js 3 & React 19**: `@inertiajs/react ^3.0` requires **React 19+** and `inertiajs/inertia-laravel ^3.0` (Laravel 11+, PHP 8.2+). Key v3 changes to follow:
  - Axios is removed by default; use Inertia v3's built-in HTTP client.
  - Use `@inertiajs/vite ^3.0` for Vite integration.
  - Use `Inertia::optional()` instead of `Inertia::lazy()`.
- **Tailwind CSS 4 & shadcn/ui**: Compatible with React 19, TypeScript, and Vite. Supports CSS-first configuration (`@theme`) and logical properties (`ms-*`, `me-*`, `ps-*`, `pe-*`) required for RTL.
- **Laravel Fortify & Spatie Laravel Permission**: Official Laravel packages; compatible with Laravel 13 and PHP 8.3+.

### 1.3 Recommended Environment Action Before Phase 1
Before running Phase 1:
1. Verify `php -v` >= `8.3` and `mysql --version` >= `8.0` in a standard terminal (or add PHP 8.3+ / MySQL 8+ to `PATH`, or install Laravel Herd / PHP 8.3+ if XAMPP is on PHP 8.2).
2. Confirm `composer --version` executes cleanly with PHP 8.3+.

---

## 2. Application Architecture

### 2.1 High-Level Pattern
A modular monolith built on **Laravel 13 + Inertia.js 3 + React 19 + TypeScript**:
- **Implemented Architecture Summary (Phases 1–2)**:
  - **Services**: `AuditLogger` (sensitive-key redaction), `LocationService` (hierarchy validation, cycle detection, duplicate prevention, safe deletion), `OccupationCatalogService` (duplicate normalization, alias sync).
  - **Policies**: `LocationPolicy`, `OccupationCategoryPolicy`, `OccupationPolicy`, `WorkerProfilePolicy` (blocks self-approval), `AuditLogPolicy` (read-only).
  - **Admin Routes (`/admin/*`)**: Protected by Spatie `role_or_permission` & `permission` middleware across `AdminDashboardController`, `LocationController`, `OccupationCategoryController`, `OccupationController`, `WorkerController`, and `AuditLogController`.
  - **Admin UI**: `AdminLayout.tsx` (Deep Navy `#142B45` sidebar, mobile drawer, RTL-aware logical CSS, Radix `DirectionProvider`, flash banners) + Inertia pages under `resources/js/pages/Admin/`.
- **Explicit DTOs / ViewModels / Resource Transformers**: Ensure public endpoints and Inertia props *only* serialize safe fields—never raw Eloquent models containing `phone`, `email`, or verification paths.
- **Centralized Branding**:
  - Backend: `config/branding.php` (name `KaamLink`, Urdu `کام لنک`, tagline, color tokens, email branding).
  - Frontend: `resources/js/config/branding.ts` + Tailwind v4 `@theme` CSS variables (`--color-navy: #142B45`, `--color-teal: #16A6A1`, `--color-ice: #EAF3F8`, `--color-slate-brand: #64748B`).
  - Shared `<BrandLogo />` SVG component with LTR/RTL-safe lockup.

### 2.2 Multilingual & RTL Architecture (`en`, `ur`, `ps`)
- **Supported Locales**: `en` (LTR), `ur` (RTL), `ps` (RTL).
- **Locale Resolution Middleware** (`SetLocale`): Resolves locale from authenticated user's `preferred_locale`, session, or cookie, and sets `app()->setLocale($locale)`.
- **HTML Root Direction**: `app.blade.php` sets `<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['ur', 'ps']) ? 'rtl' : 'ltr' }}">`.
- **Frontend i18n**: Lightweight typed translation dictionary loader (e.g., `resources/lang/{en,ur,ps}/*.json` shared via Inertia or bundled per locale) + `useTranslation()` hook + `dir` context for shadcn/ui Radix primitives (`DirectionProvider`).
- **Fonts**: Clean Latin font (e.g., `Inter` / `Plus Jakarta Sans`) + Nastaliq/Naskh-compatible Urdu/Pashto font stack (e.g., `Noto Nastaliq Urdu` / `Noto Naskh Arabic`) loaded cleanly for `ur` and `ps`.
- **CSS Discipline**: Strict use of Tailwind logical utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start`, `text-end`, `start-*`, `end-*`) instead of `ml-*`/`mr-*`/`left-*`/`right-*`.

### 2.3 Privacy & Security Architecture
1. **Phone Number & PII Protection**:
   - Public worker directory and worker detail pages exclude `phone`, `email`, and exact `address`.
   - `WorkerPublicData` transformer explicitly whitelists public fields (`id`, `display_name`, `bio`, `occupations`, `service_areas`, `experience_years`, `average_rating`, `total_reviews`, `is_available`).
   - Private contact info is accessible only to authorized roles (`super_admin`, `admin_staff` with `view_private_contacts` permission) and logged in `audit_logs`.
2. **Private Verification Document Storage**:
   - CNIC/certificates are stored on a non-public disk (`storage/app/private/verifications`).
   - Served only via signed/authorized admin controller route (`GET /admin/workers/{worker}/documents/{doc}`) after Policy check.
3. **Authentication & RBAC**:
   - Laravel Fortify for login, registration, password reset, email verification, and optional 2FA (especially recommended for `super_admin` and `admin_staff`).
   - Spatie Laravel Permission for role & permission checks enforced via middleware and Laravel Policies.
   - Rate limiting on login, registration, service request submission, and complaint submission.
4. **No Hardcoded Admin Credentials or Commissions**:
   - Admin accounts created via `php artisan kaamlink:create-admin` CLI command (or `.env`-gated bootstrap in non-production).
   - Commission rates read from `commission_rules` table via `CommissionCalculatorService`.
   - Online payment gateways are not required initially; `booking_payments` and `commission_settlements` record offline/cash payments and manual cash commission settlements.

### 2.4 Testing Strategy
- **Backend (Pest / PHPUnit)**:
  - Feature tests for every module: RBAC boundaries, worker approval gate (unapproved workers hidden from public directory), phone number non-exposure assertions on public Inertia props, private verification document authorization, `customer_profiles` & `worker_profiles` isolation, booking state machine transitions, commission snapshot immutability, manual cash commission settlement recording, soft-delete/foreign-key preservation, review & complaint workflows, and `en`/`ur`/`ps` locale/RTL rendering.
  - Unit tests for `CommissionCalculatorService`, `CommissionSettlementService`, occupation duplicate normalization, and state transition guards.
- **Frontend & Build Verification**:
  - `tsc --noEmit` (strict TypeScript typecheck).
  - `npm.cmd run build` (Vite production bundle check).
  - Component/UI verification across mobile (`375px`) and desktop (`1280px+`) viewports in `en` (LTR) and `ur`/`ps` (RTL).
