# AGENTS.md — KaamLink Development Guidelines

## Project Overview
- **Project**: KaamLink (`کام لنک`) — Pakistan's Trusted Local Services Marketplace
- **Tagline**: Pakistan's Trusted Local Services Marketplace
- **Workspace**: `d:\Projects\LocalServices`

## Technology Stack
- **Backend**: Laravel 13, PHP 8.3+, MySQL 8, Laravel Fortify, Spatie Laravel Permission
- **Frontend**: React 19, Inertia.js 3 (`@inertiajs/react`, `@inertiajs/vite`), TypeScript, Tailwind CSS 4, shadcn/ui
- **Languages**: English (`en`, LTR), Urdu (`ur`, RTL), Pashto (`ps`, RTL)

## Non-Negotiable Engineering Rules
1. **No Hardcoded Secrets or Credentials**: Never hardcode admin credentials, API keys, or secrets in code, seeders, or docs. Use environment variables or interactive/CLI-safe seeding patterns.
2. **No Hardcoded Commission Percentages**: Commission rates must be stored in database-backed configuration (`commission_settings` / `settings`) and snapshotted onto bookings at creation/completion time.
3. **Privacy by Default**: Customer and worker phone numbers (and sensitive identity/verification documents) must NEVER be exposed in public endpoints, public Inertia shared props, or unauthenticated APIs. Use explicit Laravel Policies, DTOs/Resources, and role-gated access.
4. **No Fake Backend Functionality**: Every UI action, filter, form, notification, and report must be backed by real database queries, validation, authorization, and persistence.
5. **Multilingual & RTL Discipline**: Every user-facing string must be localized in English (`en`), Urdu (`ur`), and Pashto (`ps`). Layouts must use logical CSS properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`) and support `dir="rtl"` for `ur` and `ps`.
6. **Centralized Branding**: Keep brand name (`KaamLink` / `کام لنک`), logo component, tagline, and palette (`#142B45`, `#16A6A1`, `#FFFFFF`, `#EAF3F8`, `#64748B`) centralized in config/theme tokens.
7. **Database & Testing Discipline**:
   - All schema changes via Laravel migrations; all reference/initial data via seeders.
   - Write automated tests (Pest/PHPUnit feature & unit tests) for every module, focusing on authorization, privacy, RTL/locale handling, and booking/commission workflows.
8. **Phase-by-Phase Workflow**: Do not skip phases. Update `PROJECT_PROGRESS.md` as phases and tasks are completed, and verify tests and builds before advancing.
9. **Windows Shell Note**: When running npm in PowerShell where `npm.ps1` is blocked by execution policy, use `npm.cmd`.
