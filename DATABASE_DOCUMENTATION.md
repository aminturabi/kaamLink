# DATABASE_DOCUMENTATION.md — KaamLink (کام لنک)

## 1. Design Principles
- **Engine**: MySQL 8.0+ (`utf8mb4` / `utf8mb4_unicode_ci` to properly store English, Urdu, and Pashto scripts).
- **Schema Management**: 100% Laravel Migrations and Seeders.
- **Multilingual Data**: Core catalog entities (`occupation_categories`, `occupations`, `locations`) store `name_en`, `name_ur`, `name_ps` (or JSON/normalized translation columns — explicit `name_en`, `name_ur`, `name_ps` columns are recommended for fast SQL indexing, `LIKE` search, and zero N+1 overhead).
- **PII & Privacy**: Sensitive fields (`phone`, `cnic_number`, verification document paths) are isolated from public query projections and never included in public API/Inertia responses.
- **Financial Immutability**: Bookings snapshot `commission_rate_snapshot`, `service_amount`, `commission_amount`, and `worker_payout_amount` at calculation time so later commission rule changes never alter historical records.

---

## 2. Core Entities & Tables

### 2.1 Identity & Access (Fortify + Spatie Permission)
- **`users`**: `id`, `name`, `email` (unique), `phone` (nullable, unique, private), `password`, `preferred_locale` (`en`|`ur`|`ps`, default `en`), `status` (`active`|`suspended`), `email_verified_at`, `two_factor_secret`, `two_factor_recovery_codes`, `remember_token`, `timestamps`, `softDeletes`.
- **Spatie Tables**: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
  - Roles: `super_admin`, `admin_staff`, `customer`, `worker`.
- **`customer_profiles`**: `id`, `user_id` (unique FK -> `users.id`), `default_location_id` (nullable FK -> `locations.id`), `address_notes` (private, nullable), `preferred_contact_method` (`in_app`|`phone_masked`), `timestamps`, `softDeletes`.

### 2.2 Catalog: Occupations *(Implemented in Phase 2)*
- **`occupation_categories`**: `id`, `slug` (unique), `name_en`, `name_ur`, `name_ps`, `normalized_key` (unique), `description_en`, `description_ur`, `description_ps`, `icon`, `sort_order`, `is_active`, `timestamps`, `softDeletes`. Index: `(is_active, sort_order)`.
- **`occupations`**: `id`, `category_id` (FK -> `occupation_categories.id`, `restrictOnDelete`), `slug` (unique), `name_en`, `name_ur`, `name_ps`, `normalized_key` (unique), `description_en`, `description_ur`, `description_ps`, `is_featured`, `is_active`, `sort_order`, `timestamps`, `softDeletes`. Indexes: `(category_id, is_active, sort_order)`, `(is_featured, is_active)`, `name_en`.
- **`occupation_aliases`**: `id`, `occupation_id` (FK -> `occupations.id`, `cascadeOnDelete`), `alias_name`, `normalized_alias`, `locale` (default `en`), `timestamps`. Unique `(occupation_id, normalized_alias)`; indexes on `normalized_alias`, `alias_name`.

### 2.3 Geography: Locations *(Implemented in Phase 2)*
- **`locations`**: `id`, `parent_id` (nullable self-FK -> `locations.id`, `restrictOnDelete`), `parent_key` (unsignedBigInteger, default `0` for root uniqueness), `type` (`country`|`province`|`division`|`district`|`tehsil`|`city`|`locality`), `slug` (unique), `name_en`, `name_ur`, `name_ps`, `normalized_key`, `sort_order`, `is_active`, `timestamps`, `softDeletes`. Unique `(parent_key, normalized_key)`; indexes: `(parent_id, is_active)`, `(type, is_active)`, `name_en`.

### 2.4 Worker Profiles & Verification *(Core Profile & Pivots Implemented in Phase 2; Verification Docs Planned for Phase 3)*
- **`worker_profiles`**: `id`, `user_id` (unique FK -> `users.id`, `restrictOnDelete`), `display_name`, `headline`, `bio_en`, `bio_ur`, `bio_ps`, `experience_years`, `profile_photo_path`, `verification_status` (`pending_review`|`approved`|`rejected`|`suspended`), `publication_status` (`draft`|`published`|`unpublished`), `availability_status` (`available`|`busy`|`unavailable`), `approved_at`, `approved_by` (nullable FK -> `users.id`, `nullOnDelete`), `average_rating` (decimal 3,2), `total_completed_jobs`, `timestamps`, `softDeletes`. Index: `(verification_status, publication_status, availability_status)`.
  - *Public Directory Rule*: Only workers with `verification_status = 'approved'`, `publication_status = 'published'`, and `users.status = 'active'` appear publicly.
- **`worker_occupations`** (pivot): `id`, `worker_profile_id` (FK `cascadeOnDelete`), `occupation_id` (FK `restrictOnDelete`), `years_experience` (nullable), `is_primary` (bool), `is_active` (bool), `timestamps`. Unique `(worker_profile_id, occupation_id)`; index `(occupation_id, is_active)`.
- **`worker_locations`** (pivot): `id`, `worker_profile_id` (FK `cascadeOnDelete`), `location_id` (FK `restrictOnDelete`), `is_primary` (bool), `is_active` (bool), `timestamps`. Unique `(worker_profile_id, location_id)`; index `(location_id, is_active)`.
- **`worker_verification_documents`** *(Planned — Phase 3)*: `id`, `worker_profile_id` (FK), `document_type` (`cnic_front`|`cnic_back`|`selfie`|`certificate`), `file_path` (stored on private disk), `status` (`pending`|`verified`|`rejected`), `reviewed_by` (nullable FK -> `users.id`), `reviewed_at`, `notes`, `timestamps`.

### 2.5 Service Requests, Bookings & Assignments
- **`service_requests`**: `id`, `request_number` (unique), `customer_id` (FK -> `users.id`), `occupation_id` (FK -> `occupations.id`), `location_id` (FK -> `locations.id`), `preferred_worker_profile_id` (nullable FK -> `worker_profiles.id`), `title`, `description`, `address_summary` (private to customer/admin/assigned worker), `preferred_date`, `preferred_time_slot`, `status` (`open`|`assigned`|`converted`|`cancelled`), `timestamps`.
- **`bookings`**: `id`, `booking_number` (unique), `service_request_id` (nullable FK -> `service_requests.id`), `customer_id` (FK -> `users.id`), `worker_profile_id` (nullable FK -> `worker_profiles.id`), `occupation_id` (FK -> `occupations.id`), `location_id` (FK -> `locations.id`), `scheduled_at`, `status` (`pending`|`assigned`|`accepted`|`in_progress`|`completed`|`cancelled`|`disputed`), `quoted_amount` (decimal 12,2 nullable), `final_amount` (decimal 12,2 nullable), `commission_rate_snapshot` (decimal 5,2 nullable), `commission_amount` (decimal 12,2 nullable), `worker_net_amount` (decimal 12,2 nullable), `customer_notes`, `admin_notes`, `completed_at`, `cancelled_at`, `cancellation_reason`, `timestamps`.
- **`booking_assignments`**: `id`, `booking_id` (FK -> `bookings.id`), `worker_profile_id` (FK -> `worker_profiles.id`), `assigned_by` (FK -> `users.id`), `status` (`pending`|`accepted`|`declined`|`reassigned`), `responded_at`, `notes`, `timestamps`.
- **`booking_status_histories`**: `id`, `booking_id` (FK -> `bookings.id`), `from_status`, `to_status`, `changed_by` (FK -> `users.id`), `note`, `created_at`.

### 2.6 Commission Configuration, Payments & Manual Settlements
- **`commission_rules`**: `id`, `scope` (`global`|`category`|`occupation`|`location`), `scope_id` (nullable), `rate_percentage` (decimal 5,2), `is_active` (bool), `effective_from`, `effective_to` (nullable), `created_by` (FK -> `users.id`), `notes`, `timestamps`.
- **`commission_transactions`**: `id`, `booking_id` (unique FK -> `bookings.id`), `worker_profile_id` (FK -> `worker_profiles.id`), `gross_amount` (decimal 12,2), `rate_percentage` (decimal 5,2), `commission_amount` (decimal 12,2), `settled_amount` (decimal 12,2, default `0.00`), `settlement_status` (`pending`|`partial`|`settled`|`waived`), `settled_at` (nullable), `timestamps`.
- **`commission_settlements`**: `id`, `settlement_number` (unique), `commission_transaction_id` (FK -> `commission_transactions.id`), `worker_profile_id` (FK -> `worker_profiles.id`), `amount` (decimal 12,2), `payment_method` (`cash`|`bank_transfer`|`other`, default `cash`), `reference_number` (nullable), `collected_by` (FK -> `users.id`), `settled_at`, `notes` (nullable), `timestamps`. Supports recording manual cash commission settlements (full or partial) with full auditability.
- **`booking_payments`**: `id`, `booking_id` (FK -> `bookings.id`), `amount` (decimal 12,2), `payment_method` (`cash`|`other`, default `cash`), `status` (`recorded`|`verified`|`voided`), `recorded_by` (FK -> `users.id`), `paid_at`, `notes` (nullable), `timestamps`. Records offline/cash service payments without requiring an online payment gateway initially.

### 2.7 Trust, Feedback, Notifications & Auditing
- **`reviews`**: `id`, `booking_id` (unique FK -> `bookings.id`), `customer_id` (FK -> `users.id`), `worker_profile_id` (FK -> `worker_profiles.id`), `rating` (tinyint 1–5), `comment`, `is_visible` (bool, default true), `moderated_by` (nullable FK -> `users.id`), `timestamps`.
- **`complaints`**: `id`, `complaint_number` (unique), `booking_id` (nullable FK -> `bookings.id`), `complainant_id` (FK -> `users.id`), `against_user_id` (nullable FK -> `users.id`), `subject`, `description`, `status` (`open`|`investigating`|`resolved`|`dismissed`), `resolution_notes`, `assigned_to` (nullable FK -> `users.id`), `resolved_at`, `timestamps`.
- **`notifications`**: Standard Laravel `notifications` table (`uuid id`, `type`, `notifiable_type`, `notifiable_id`, `data` JSON, `read_at`, `timestamps`).
- **`audit_logs`** *(Implemented in Phase 2)*: `id`, `actor_id` (nullable FK -> `users.id`, `nullOnDelete`), `action`, `entity_type`, `entity_id`, `before_changes` (JSON), `after_changes` (JSON), `metadata` (JSON), `created_at`. Immutable at model and policy level; sensitive fields automatically redacted by `AuditLogger`.

---

## 3. Key Relationships Summary
- `User` 1:1 `CustomerProfile` (for `customer` role)
- `User` 1:1 `WorkerProfile` (for `worker` role)
- `OccupationCategory` 1:N `Occupation`
- `Occupation` 1:N `OccupationAlias` (preserves original/duplicate 156-entry titles mapped to canonical normalized occupations)
- `WorkerProfile` M:N `Occupation` (via `worker_occupations`, supporting multiple skills/occupations)
- `WorkerProfile` M:N `Location` (via `worker_locations`, supporting multiple service areas)
- `WorkerProfile` 1:N `WorkerVerificationDocument`
- `User` (Customer) 1:N `ServiceRequest` 1:1 `Booking`
- `Booking` 1:N `BookingAssignment` (supports reassignment history)
- `Booking` 1:N `BookingStatusHistory`
- `Booking` 1:N `BookingPayment` (offline/cash payment records)
- `Booking` 1:1 `CommissionTransaction` 1:N `CommissionSettlement` (manual cash commission settlements)
- `Booking` 1:1 `Review`
- `Booking` 1:N `Complaint`

---

## 4. Constraints, Indexing, Deletion Policies & Historical Preservation

### 4.1 Unique Constraints
- `users.email`, `users.phone`
- `customer_profiles.user_id`, `worker_profiles.user_id`
- `occupation_categories.slug`, `occupations.slug`, `occupations.normalized_key`
- `locations.slug`
- `worker_occupations(worker_profile_id, occupation_id)`
- `worker_locations(worker_profile_id, location_id)`
- `service_requests.request_number`, `bookings.booking_number`, `complaints.complaint_number`, `commission_settlements.settlement_number`
- `commission_transactions.booking_id`, `reviews.booking_id`

### 4.2 Key Indexes
- `worker_profiles(verification_status, is_available)` — fast public directory filtering.
- `locations(parent_id, is_active)` — fast hierarchical area lookup.
- `occupations(category_id, is_active)` — fast catalog filtering.
- `bookings(status, scheduled_at)`, `bookings(customer_id, status)`, `bookings(worker_profile_id, status)` — dashboard & queue queries.
- `commission_rules(scope, scope_id, is_active, effective_from, effective_to)` — fast active rule resolution.
- `commission_transactions(worker_profile_id, settlement_status)` — settlement backlog queries.
- `audit_logs(entity_type, entity_id)` and `audit_logs(actor_id, created_at)` — compliance & security lookups.

### 4.3 Foreign Key Deletion Policies & Historical Preservation
- **Soft Deletes (`deleted_at`)**: Enabled on `users`, `customer_profiles`, and `worker_profiles` so deactivating or removing an account never breaks historical bookings, reviews, complaints, or financial records.
- **Restrict on Delete (`restrictOnDelete` / `NO ACTION`)**: Enforced on `bookings`, `booking_assignments`, `booking_status_histories`, `booking_payments`, `commission_transactions`, `commission_settlements`, `reviews`, `complaints`, and `audit_logs` referencing `users`, `worker_profiles`, `occupations`, or `locations`. Catalog items (`occupations`, `locations`) are deactivated (`is_active = false`) rather than hard-deleted once referenced.
- **Immutable Financial & Audit Records**: `bookings` snapshot `commission_rate_snapshot`, `commission_amount`, and `worker_net_amount`; `commission_transactions`, `commission_settlements`, `booking_status_histories`, and `audit_logs` are append-only/immutable for historical integrity.
