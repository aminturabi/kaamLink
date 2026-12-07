# PROJECT_SPECIFICATION.md — KaamLink (کام لنک)

## 1. Project Identity & Branding
- **Official Website Name**: KaamLink
- **Urdu Brand Name**: کام لنک
- **Tagline**: Pakistan's Trusted Local Services Marketplace
- **Brand Personality**: Professional, modern, reliable, approachable, and built for nationwide expansion across Pakistan without restricting identity to a single occupation or city.
- **Brand Color Palette**:
  - Deep Navy (Primary): `#142B45`
  - Teal (Accent / Action): `#16A6A1`
  - White (Surface): `#FFFFFF`
  - Light Blue (Soft Background / Highlight): `#EAF3F8`
  - Slate Gray (Secondary Text / Borders): `#64748B`
- **Centralized Branding Requirement**: Name, Urdu name, tagline, SVG logo concept, and color tokens must be centralized so they can be updated in one place across navigation, page titles, auth pages, dashboards, emails, and documentation.

---

## 2. Target Platform & Localization
- **Initial Platform**: Responsive website only (desktop, tablet, mobile).
- **Supported Languages**:
  1. English (`en`) — Left-to-Right (`LTR`)
  2. Urdu (`ur`) — Right-to-Left (`RTL`)
  3. Pashto (`ps`) — Right-to-Left (`RTL`)
- **Localization Scope**: Public pages, authentication, worker registration, customer/worker/admin dashboards, validation messages, notifications, and email templates.

---

## 3. User Roles & Access Model
Powered by Laravel Fortify (authentication) and Spatie Laravel Permission (RBAC):
1. **Super Administrator / Owner (`super_admin`)**: Full system control, admin staff management, commission configuration, location/occupation management, financial/operational reports, system settings, and all moderation/verification powers.
2. **Admin Staff (`admin_staff`)**: Operational moderation — worker profile verification/approval, service request/booking assignment, complaint resolution, and catalog/location maintenance (scoped by permissions).
3. **Customer (`customer`)**: Searches workers, submits service requests, creates bookings, tracks booking status, submits ratings/reviews, files complaints, and manages personal profile.
4. **Worker / Service Provider (`worker`)**: Self-registers, completes profile & verification documents, selects occupations and service areas, manages availability, responds to/executes assigned bookings, views earnings/commission breakdown, and tracks ratings.

---

## 4. Business Rules & Configuration
1. **Geographic Coverage**: Initial coverage spans multiple nearby local areas; exact launch locations are **not hardcoded** and will be configured dynamically via Location Management.
2. **Worker Onboarding & Approval**: Workers register themselves, but **all worker profiles require administrator approval before publication** in the public directory.
3. **Commission & Payment Model**:
   - Commission percentage is **undecided** and must **never be hardcoded**.
   - Must be configurable by Super Admin (global default, with optional category/location overrides) and snapshotted onto each booking so historical bookings remain immutable when rates change.
   - **Online payments are not required initially**: service payments are handled offline/in cash between customer and worker, and the platform must support **recording manual cash commission settlements** (including partial/full cash receipts, reference notes, and admin collector tracking).
4. **Phone & PII Privacy**:
   - Worker and customer phone numbers must remain **private by default**.
   - Public directory, search results, and unauthenticated endpoints must never expose phone numbers, CNIC numbers, or exact home addresses.
   - Admin/authorized staff access to private contact info must be permission-gated and auditable.
5. **Occupation Database**:
   - Specification calls for **12 main categories** and **156 listed occupation entries**, preserving the complete list and normalizing duplicate occupations without accidentally deleting distinct occupations.
   - *Status*: The exact 12-category / 156-entry list is not yet available in the workspace (see Missing Requirements). **This does not block Phase 1**; Phase 1 can proceed while the catalogue is finalized for Phase 2 seeding.

---

## 5. Core Modules (18 Modules)
1. **Public Homepage**: Branded hero, search by occupation/location, featured categories, trust/verification highlights, language switcher (`en`/`ur`/`ps`).
2. **Worker Directory**: Filterable/searchable public directory of *approved* workers by category, occupation, location, rating, and availability (no private phone numbers exposed).
3. **Worker Registration**: Multi-step or structured self-registration capturing account info, occupations, service areas, bio/experience, and verification documents, entering `pending_review` state.
4. **Worker Dashboard**: Profile & verification status, assigned bookings, availability toggle, earnings/commission summary, reviews, notifications.
5. **Customer Dashboard**: Active/past service requests, bookings, status tracking, reviews, complaints, notifications, profile management.
6. **Private Owner Admin Dashboard**: KPI overview, pending worker approvals, requests/bookings queue, complaints queue, commission & reports access.
7. **Worker Verification**: Admin review workflow (`pending_review` -> `approved` / `rejected` / `suspended`) with document inspection, review notes, and audit trail.
8. **Occupation Management**: CRUD for 12 main categories and normalized occupations (with `en`/`ur`/`ps` translations, slugs, active status, duplicate prevention).
9. **Location Management**: Hierarchical/structured CRUD for provinces/cities/tehsils/local areas (with `en`/`ur`/`ps` names and active launch toggles).
10. **Customer Service Requests**: Customers submit service needs (occupation, area, description, preferred schedule) for matching/assignment.
11. **Booking Management**: Full booking lifecycle (`pending`, `assigned`, `accepted`, `in_progress`, `completed`, `cancelled`, `disputed`) with status history.
12. **Worker Assignments**: Admin/system assignment of verified workers to customer service requests/bookings, with worker accept/decline handling.
13. **Commission Management & Manual Settlements**: Configurable commission rules (percentage-based, effective dates, category/location/global scope), per-booking commission calculation & ledger, and recording manual cash commission settlements collected by authorized administrators.
14. **Ratings and Reviews**: Customers rate completed bookings (1–5 stars + comment); admins can moderate abusive reviews; worker aggregate rating updates automatically.
15. **Complaints**: Customers or workers can file complaints linked to bookings/users; admin triage, status updates (`open`, `investigating`, `resolved`, `dismissed`), and resolution notes.
16. **Notifications**: In-app database notifications (and email where configured) for registration, approval, assignment, booking updates, reviews, and complaints, localized to user's language.
17. **Reports**: Operational & financial reports (bookings by status/area/category, worker growth, verification backlog, commission revenue) with date-range filtering.
18. **Privacy and Security**: RBAC enforcement, Fortify auth (2FA-ready, password rules, rate limiting), private file storage for verification docs, PII masking, audit logs for sensitive admin actions.

---

## 6. Missing Requirements & Clarifications Needed
The following items remain undecided and must be confirmed with the stakeholder before or during the relevant later phases (none block Phase 1):
1. **Occupation List (12 Categories / 156 Entries)**: The actual source list of 12 categories and 156 occupation entries (plus Urdu and Pashto translations, or confirmation to draft translations for admin review) is needed for Phase 2 seeding.
2. **Initial Launch Locations**: Exact cities/tehsils/local areas to seed as active for launch (can be configured dynamically after Phase 2).
3. **Undecided Commission Percentage(s)**: Initial percentage rate(s) to configure in the database before go-live (system will support configurable rates without hardcoding).
4. **Phone Reveal Policy**: Should phone numbers *never* be shown between customer and worker (all coordination via platform/admin), or revealed *only* after a booking is confirmed/accepted?
5. **Worker Verification Requirements**: Which exact documents are mandatory for approval (e.g., CNIC front/back, selfie, trade/police certificate)?
6. **Admin Bootstrap Strategy**: Preferred method for creating the initial `super_admin` account (e.g., interactive `php artisan kaamlink:create-admin` command vs. `.env`-driven non-hardcoded seeder).
