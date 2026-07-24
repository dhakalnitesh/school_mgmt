# Optional Fee Service — Implementation Guide

> **Single source of truth for the generic optional fee service architecture.**
> This document is a complete project blueprint, implementation guide, architecture reference, and continuity document. Every design decision, business rule, edge case, and implementation step is recorded here so that any developer or AI agent can resume work with full context after session reset, token limit, or network interruption.

---

## Table of Contents

1. [Overview](#1-overview)
2. [Current System Analysis](#2-current-system-analysis)
3. [Business Requirements](#3-business-requirements)
4. [Concepts](#4-concepts)
5. [Architecture](#5-architecture)
6. [Epics](#6-epics)
7. [Implementation Plan](#7-implementation-plan)
8. [Database Design](#8-database-design)
9. [Business Logic & Workflows](#9-business-logic--workflows)
10. [Edge Cases](#10-edge-cases)
11. [Future Scalability](#11-future-scalability)
12. [Testing Strategy](#12-testing-strategy)
13. [Implementation Checklist](#13-implementation-checklist)
14. [Decision Log](#14-decision-log)
15. [Open Questions](#15-open-questions)
16. [Future Improvements](#16-future-improvements)

---

## 1. Overview

### What Problem This Solves

The current system treats Transportation as a standalone module with its own tables (`transportations`, `transport_stations`, `transport_routes`, `vehicles`). Transportation charges are **not** integrated into the main billing engine. This creates:

- No automatic inclusion of transport fees in student bills
- Historical inaccuracy when students join/leave transport mid-year (editing the student record overwrites history)
- No audit trail for service changes
- Tight coupling between the transport module and billing code
- No reusable pattern for future optional services (ECA, Sports, Music, Dance, Tuition, Coaching)

### Why This Redesign Is Necessary

The school plans to offer multiple optional services beyond Transportation. Each service would historically require its own enrollment table, its own billing integration, and its own set of controllers/services. This is not scalable.

### Goals

- Create a **generic** optional service enrollment and billing architecture
- All services share the **same** billing engine — zero billing code changes per new service
- Complete **historical accuracy** — enrollments are immutable timeline records
- **Audit trail** — every join, leave, change, and rejoin is recorded
- **High cohesion, low coupling** — service-specific logic lives in extensions, billing is generic
- **Future-proof** — new services require only a DB row + a Vue page, no new backend logic

### Expected Outcomes

- A single `FeeService` catalog where new services are added via DB seed or admin UI
- `FeePlan` with effective dating for price changes
- `StudentServiceEnrollment` as the immutable timeline of a student's service subscriptions
- Billing engine extended to read enrollments generically — no per-service switch statements
- Existing Transportation module operational data (routes, stations, vehicles) preserved untouched

---

## 2. Current System Analysis

### How the Current Implementation Works

**Transportation module structure:**

| Table | Purpose |
|---|---|
| `vehicles` | Vehicle registry (number plate, capacity, driver, conductor) |
| `transport_routes` | Routes assigned to vehicles |
| `transport_stations` | Stops/stations within a route with fee |
| `transportations` | Student-to-transport assignment (student_id, route_id, station_id, start_date, end_date) |

**Billing flow for mandatory fees:**

1. `FeeType` defines fee categories (Monthly, Exam, Annual, etc.)
2. `FeeStructure` maps FeeType + Grade + AcademicYear to an amount
3. `FeeAssignment` creates per-student, per-fee-type record (with discount/tax applied)
4. `FeeDueItem` breaks assignments into per-month lines (source of truth)
5. `Collection` + `CollectionItem` records payments against `FeeDueItem`

**Transport billing gap:**
Transport fees are **not** generated as `FeeDueItem`s. There is no automatic transport billing. The `FeeAssignmentService` has a transport-specific block (approximately lines 117-177) that is commented out or incomplete.

### Existing Limitations

| Limitation | Impact |
|---|---|
| Transport is a standalone module | No integration with billing engine |
| Editing student record updates transport in-place | Overwrites history — no audit trail |
| No generic service model | Each new service requires new tables, new billing code, new controllers |
| Transport-specific code in `FeeAssignmentService` | Tight coupling — changes to transport break billing |
| No `student_service_enrollment_id` on `fee_due_items` | Cannot distinguish mandatory vs optional charges in billing records |

### Why the Current Design Is Not Scalable

If we continue the current pattern, adding 6 new services (ECA, Sports, Music, Dance, Tuition, Coaching) would require:

- 6 new enrollment tables (or columns on students table)
- 6 new billing code integrations in `FeeAssignmentService`
- 6 new controller sets
- 6 new Vue page sets
- 6 new permission checks

This violates **Open/Closed Principle** — the billing engine would need modification for every new service. The new design ensures the billing engine is **closed for modification, open for extension**.

---

## 3. Business Requirements

### Functional Requirements

| ID | Requirement |
|---|---|
| FR-01 | Admin can define optional services (Transport, ECA, Sports, etc.) |
| FR-02 | Each service can have multiple pricing plans (Station A/B/C, Beginner/Advanced) |
| FR-03 | Pricing plans support effective dating for price changes |
| FR-04 | Students can enroll in any optional service at any time |
| FR-05 | Students can leave a service at any time |
| FR-06 | Students can rejoin a service later (creates new enrollment) |
| FR-07 | Students can change plans (e.g., switch stations) |
| FR-08 | Billing engine automatically includes optional service charges in monthly bills |
| FR-09 | Historical bills remain accurate after service changes |
| FR-10 | All service changes are recorded with effective dates (audit trail) |
| FR-11 | FeePlan auto-creates a corresponding FeeType for billing integration |
| FR-12 | Existing transportation operational module (routes, stations, vehicles) continues working |
| FR-13 | Service-specific operational data (pickup times, coach assignments) can be stored in extension tables |

### Non-Functional Requirements

| ID | Requirement |
|---|---|
| NFR-01 | Billing engine must not require code changes for new services |
| NFR-02 | FeeDueItem creation must be idempotent (no duplicate months) |
| NFR-03 | Reporting must be able to distinguish mandatory vs optional revenue |
| NFR-04 | Database constraints must prevent data inconsistencies (at most one active enrollment per service per year) |
| NFR-05 | System must handle audit queries (which services did student X have in month Y) efficiently |

### Business Rules

| Rule | Description |
|---|---|
| BR-01 | A student can have at most **one active** enrollment per service per academic year |
| BR-02 | Enrollments are per academic year. Year-end triggers auto-close on active enrollments |
| BR-03 | FeePlan price changes are handled via effective dating — never update-in-place |
| BR-04 | FeeDueItems are immutable once created. Price changes affect only future months |
| BR-05 | Service join/leave is always a new enrollment record — never update existing |
| BR-06 | `enrolled_amount` on enrollment is a display/fallback value. Billing resolves per-month from FeePlan |
| BR-07 | Each FeeService auto-creates a FeeType with matching code on setup |
| BR-08 | FeePlan deletion is soft (no UI delete button). Soft-delete only |
| BR-09 | Full-month charging for v1. Proration deferred |
| BR-10 | Optional service charges are monthly in `fee_due_items`. FeePlan frequency field is display metadata only |

### Constraints

- Must work within existing `fee_due_items` + `CollectionService` architecture
- Must not break existing mandatory fee billing
- Must not require migration of existing test data (dev phase)
- Must use existing naming conventions (Laravel 12, snake_case tables, etc.)

### Assumptions

- All optional services are billed monthly (no quarterly/yearly for v1)
- Full-month charging is acceptable (no proration)
- Existing transportation operational tables (routes, stations, vehicles) remain untouched
- No data migration needed — we are in development with test data
- Academic year is already captured in the enrollment context

---

## 4. Concepts

### FeeService

A catalog entry representing an optional service the school offers.

**Purpose:** Define what services exist. This is the entry point for adding a new service.

**Examples:** Transportation, Basketball ECA, Dance, Music, Tuition, Coaching

**Relationship to existing FeeType:** Each FeeService auto-creates a corresponding FeeType with `code = fee_service.code`. This bridges the generic service model to the existing billing infrastructure.

### FeePlan

A pricing variant of a FeeService with effective dating.

**Purpose:** Handle multiple pricing options per service and price changes over time.

**Examples:**
- Transportation → Station A (Rs. 500), Station B (Rs. 700), Station C (Rs. 400)
- Basketball → Beginner (Rs. 300), Advanced (Rs. 500)
- Tuition → Evening Batch (Rs. 1000), Weekend Batch (Rs. 800)

**Effective dating pattern:** Never UPDATE a FeePlan amount. When price changes:
1. Set `effective_to` on current row to last month of old price
2. INSERT new row with new amount and `effective_from` = change date

This creates an immutable price timeline. Billing engine resolves the correct amount for each billing month independently.

**Why separate from FeeService?** A service can have multiple pricing plans. If FeePlan were merged into FeeService, each station/level would need its own FeeService record, making the service catalog bloated and losing the logical grouping.

### StudentServiceEnrollment

An immutable record of a student's subscription to an optional service for a specific period.

**Purpose:** Track when a student had which service at what price. This is the timeline.

**Key principle:** Never update. When a student changes plans, leaves, or rejoins — create a new enrollment record. This preserves complete historical accuracy.

**Example timeline for a student:**

| Enrollment | Service | Plan | From | To | Status |
|---|---|---|---|---|---|
| #1 | Transport | Station A | 2082-01 | 2082-04 | closed |
| #2 | Transport | Station B | 2082-05 | null | active |
| #3 | Basketball | Beginner | 2082-06 | 2082-10 | closed |
| #4 | Tuition | Evening Batch | 2082-08 | null | active |

### FeeDueItem (Existing)

The per-month billing line item. Source of truth for what a student owes.

**Existing fields relevant to this design:** `student_id`, `fee_type_id`, `academic_year_id`, `fee_assignment_id` (nullable, for mandatory fees), `billing_year`, `billing_month`, `amount`, `paid_amount`, `status`

**New field:** `student_service_enrollment_id` (nullable) — links optional service charges to their enrollment record.

Either `fee_assignment_id` or `student_service_enrollment_id` is set, never both. This distinguishes mandatory fees from optional service charges.

### FeeType (Existing)

Defines fee categories. Existing FeeTypes: MONTHLY, EXAM, ECA, ANNUAL, INSURANCE.

**New pattern:** Each FeeService auto-creates a FeeType with `code = fee_service.code`. Example: `TRANSPORT`, `BASKETBALL`, `TUITION`.

This keeps `fee_due_items.fee_type_id` always populated (backward compatible) and allows reporting to join through `fee_types` → `fee_services` for service-specific analytics.

### FeeAssignment (Existing)

Per-student, per-fee-type, per-academic-year record with `final_amount` after discount+tax. Used only for **mandatory** fees.

**No change:** Optional services do NOT create FeeAssignments. They flow directly from `student_service_enrollments` → `fee_due_items`.

---

## 5. Architecture

### Module Relationships

```
┌─────────────────────────────────────────────────────────────┐
│                    OPTIONAL SERVICE DOMAIN                    │
│                                                              │
│  ┌──────────────┐     ┌──────────┐     ┌──────────────────┐  │
│  │  FeeService   │────>│ FeePlan  │<────│StudentService    │  │
│  │              │     │          │     │  Enrollment      │  │
│  │ - name       │     │ - amount │     │                  │  │
│  │ - code       │     │ - eff_fr │     │ - enrolled_amt   │  │
│  │ - category   │     │ - eff_to │     │ - eff_from_bs    │  │
│  └──────┬───────┘     └──────────┘     │ - eff_to_bs      │  │
│         │                              │ - status         │  │
│         │                              └────────┬─────────┘  │
│         ▼                                       │            │
│  ┌──────────────┐                               │            │
│  │   FeeType     │   (auto-created)             │            │
│  │  (existing)   │                               │            │
│  └──────────────┘                               │            │
│         │                                       │            │
└─────────┼───────────────────────────────────────┼────────────┘
          │                                       │
          ▼                                       ▼
┌─────────────────────────────────────────────────────────────┐
│                    BILLING ENGINE (existing)                  │
│                                                              │
│  ┌──────────────┐     ┌──────────────────┐                   │
│  │ FeeDueItem    │     │ CollectionService │                   │
│  │ - fee_type_id │     │ (unchanged)      │                   │
│  │ - sse_id (NEW)│     │                  │                   │
│  │ - amount      │────>│ - collect()      │                   │
│  │ - billing_mth │     │ - cancel()       │                   │
│  └──────────────┘     └──────────────────┘                   │
└─────────────────────────────────────────────────────────────┘
```

### Service Extension Pattern

Some services need operational data beyond billing. Example: Transportation needs route/station/pickup-time for bus scheduling.

**Pattern:** Extension table with FK to `student_service_enrollments.id`.

```
student_service_enrollments
  │
  ├── transport_assignments (optional extension)
  │     ├── student_service_enrollment_id (FK)
  │     ├── route_id
  │     ├── station_id
  │     ├── pick_up_time
  │     └── drop_time
  │
  ├── sports_enrollments (future extension)
  │     ├── student_service_enrollment_id (FK)
  │     ├── coach_id
  │     └── court_location
```

The billing engine never reads extension tables. It only reads `fee_plan.amount`. This maintains the generic billing contract.

### Data Flow

#### Enrollment Flow
```
Admin/UI
  │
  ▼
StudentServiceEnrollmentController::store()
  │
  ├── 1. Set status = 'active'
  ├── 2. Auto-close previous active enrollment (same service, same year)
  ├── 3. Store enrolled_amount snapshot from FeePlan.amount
  ├── 4. If Transport: create transport_assignments record
  └── 5. Return success
```

#### Billing Generation Flow
```
FeeAssignmentService (extended)
  │
  ├── 1. Generate FeeDueItems for mandatory fees (existing logic)
  │
  └── 2. Generate FeeDueItems for optional services (new logic)
        │
        ├── Load all active enrollments for billing period
        ├── For each enrollment + each billing month:
        │     ├── Is month within enrollment effective dates?
        │     ├── Resolve FeePlan amount for that specific month
        │     │     (via FeePlan effective dating)
        │     ├── Skip if FeeDueItem already exists (idempotent)
        │     └── Create FeeDueItem with:
        │           ├── fee_type_id (from FeeService→FeeType)
        │           ├── student_service_enrollment_id
        │           ├── amount (resolved per-month)
        │           └── status = 'pending'
        │
        └── Done
```

#### Payment/Collection Flow
```
CollectionService::collect()
  │
  └── Works identically for all FeeDueItems
        ├── Reads fee_due_item by ID
        ├── Updates paid_amount
        ├── Creates CollectionItem
        ├── fee_assignment_id: null for service items → skip backward-compat update
        └── Done — zero changes needed
```

### Design Decisions

| Decision | Choice | Rationale |
|---|---|---|
| FeePlan table | Keep separate from FeeService | A service can have multiple pricing plans. Merging would lose logical grouping. |
| FeeType auto-creation | Each FeeService creates a FeeType | Backward compatibility with CollectionService. Reporting can join services ↔ types. |
| enrolled_amount | Store on Enrollment as fallback | Display convenience. Actual billing resolves per-month from FeePlan effective dating. |
| Extension tables | Allow service-specific operational data | Keep billing generic while supporting service-specific needs (routes, coaches). |
| CollectionService changes | Zero | fee_assignment_id is null for service items → null-guarded skip. Everything else identical. |
| No FeeAssignment for services | Optional services skip FeeAssignment | FeeAssignment is a mandatory fee concept. Services go direct to FeeDueItem. |
| Billing frequency | Always monthly | Every service billed per-month. FeePlan frequency field is display-only metadata. |
| Unique constraint | Partial index `(student_id, service_id, academic_year_id) WHERE status = 'active'` | Prevents duplicate active enrollments at DB level. Application logic also guards. |
| Auto-populate ac. year & grade | Service enrollment modal reads `student.academic_records` to pre-fill `academic_year_id` and `grade_id` | Student is always enrolled in their current academic year/grade — no reason to let admin pick a different year. Removes 2 fields from the modal, reducing cognitive load. Grade dropdown was only used for FeePlan resolution; the student's actual grade is the correct value. Transport doesn't use grade at all. |

---

## 6. Epics

### Epic 1: Database Schema & Models

**Objective:** Create the core tables and Eloquent models for the generic optional service architecture.

**Why it exists:** No code can be written without the database foundation. This epic establishes the source of truth tables.

**Scope:**
- Migration for `fee_services`
- Migration for `fee_plans`
- Migration for `student_service_enrollments`
- Migration to add `student_service_enrollment_id` to `fee_due_items`
- Eloquent models with relationships
- Unit tests for model relationships

**Dependencies:** None (new tables, no existing schema changes)

**Expected outcome:** 3 new tables + 1 column addition, with models that pass relationship tests.

**Acceptance criteria:**
- `fee_services` table with id, name, code, category, is_active, description
- `fee_plans` table with id, service_id, name, amount, billing_frequency, effective_from_bs, effective_to_bs, is_active
- `student_service_enrollments` with id, student_id, academic_year_id, service_id, fee_plan_id, enrolled_amount, effective_from_bs, effective_to_bs, status, remarks
- `fee_due_items` has nullable `student_service_enrollment_id` FK
- Partial unique index on `(student_id, service_id, academic_year_id) WHERE status = 'active'`
- All models have correct fillable, casts, and relationships
- `php artisan test` passes

---

### Epic 2: FeeService CRUD (Admin)

**Objective:** Build admin interface to manage the service catalog.

**Why it exists:** Admin needs to create/edit/activate/deactivate services that the school offers.

**Scope:**
- `FeeServiceController` with index, store, update, destroy
- Routes with `permission:view-fee-service`, `create-fee-service`, `edit-fee-service`, `delete-fee-service`
- Vue pages: Index, CreateModal, EditModal
- On create: auto-create FeeType with matching code
- Permission registration in DemoDataSeeder
- Unit and feature tests

**Dependencies:** Epic 1

**Expected outcome:** Admin can manage services via UI. Creating a service auto-creates the billing FeeType.

**Acceptance criteria:**
- Full CRUD with modals matching existing patterns
- Auto-creation of FeeType when FeeService is created
- Auto-deactivation of FeeType when FeeService is deactivated
- No delete button (soft-delete not applicable — just deactivate)
- Permission middleware on all routes
- Tests verify CRUD + FeeType sync

---

### Epic 3: FeePlan CRUD (Admin)

**Objective:** Build admin interface to manage pricing plans per service.

**Why it exists:** Each service needs pricing variants (station-based, level-based, batch-based). Pricing changes over time need effective dating.

**Scope:**
- `FeePlanController` with index, store, update, destroy, toggleActive
- Routes with `permission:view-fee-plan`, `create-fee-plan`, `edit-fee-plan`, `delete-fee-plan`
- Vue pages: Index (filtered by service), CreateModal, EditModal
- **No delete UI** — plans are deactivated via `is_active = false` + `effective_to_bs`
- Price change workflow: UI shows current effective-dated rows. To change price, admin enters new amount + effective_from. System closes old row (sets effective_to) and creates new row.
- **Toggle activate/deactivate** with confirmation modal. Activating deactivates all other plans for same service.
- **4-color status badges** on the model: `effective_status` accessor returns `active` (green) / `upcoming` (yellow) / `expired` (grey) / `inactive` (red).
- Permission registration
- Tests

**Dependencies:** Epic 2 (FeeService must exist to create plans for)

**Expected outcome:** Admin can manage pricing plans per service with effective dating for price changes.

**Acceptance criteria:**
- CRUD with service filter
- Price change creates new effective-dated row instead of updating
- No delete button anywhere
- Validation: effective_from must be after last row's effective_to
- Tests verify price change creates new row, old row gets effective_to
- ToggleActive flips is_active, deactivates other plans for same service on activate, warns if expired
- 4-color status badges render correctly based on effective_status accessor

---

### Epic 4: Student Service Enrollment (Student Management UI)

**Objective:** Allow admin to enroll/change/end student's optional services.

**Why it exists:** This is the core student-facing feature. Admin assigns services to students with dates.

**Scope:**
- `StudentServiceEnrollmentController` with index (per student), store, update, destroy
- Routes with `permission:view-student-service`, `create-student-service`, `edit-student-service`, `delete-student-service`
- Vue page integrated into Student detail page (tab or section)
- Auto-close previous active enrollment on new enrollment
- Extension: transport_assignments table + CRUD for transport-specific data
- Validation: enrollment dates within academic year, no overlapping active enrollments
- Permission registration
- Tests

**Dependencies:** Epic 1, Epic 3 (FeePlans available), Student module (existing)

**Expected outcome:** Admin can manage a student's service subscriptions with full timeline.

**Acceptance criteria:**
- View student's enrollment timeline (past + present)
- Enroll student in service — auto-closes previous active enrollment
- End enrollment (set effective_to_bs, status = closed)
- Change plan (auto-closes current, creates new)
- Transport-specific fields (route, station, pickup/drop time) shown only for transport enrollments
- Validation prevents overlapping active enrollments
- Tests verify timeline integrity

---

### Epic 5: Billing Integration

**Objective:** Extend the billing engine to generate FeeDueItems for optional services. Bind transport stations to FeePlans for authoritative pricing. Replace legacy admission transport with the new enrollment flow.

**Why it exists:** This is the payoff — optional service charges automatically appear in student bills. Without it, the new service-enrollment system (Epic 4) creates enrollments but nothing gets billed. Also, the legacy `Transportation` record in `FeeAssignmentService` must be replaced with the new generic enrollment model.

**Scope:**
- Add `fee_plan_id` FK to `transport_stations` — station price is defined by linked FeePlan
- Create `OptionalServiceBillingService` to generate FeeDueItems per enrollment per month
- `student_service_enrollment_id` on FeeDueItem links back to enrollment
- Billing generation is idempotent — skips months that already have items
- Resolve FeePlan amount per billing month using effective dating
- Reconcile command: `php artisan billing:reconcile-optional-services` — creates missing due items for active enrollments
- Fix `CollectionService::cancel()` for optional items (store `student_service_enrollment_id` on `fee_collection_items`)
- Rewrite admission `StudentController::store()` to create `StudentServiceEnrollment` + `TransportAssignment` instead of legacy `Transportation`
- Remove legacy transport code block from `FeeAssignmentService`
- Fix dead-code bug in `StudentServiceEnrollmentController::store()` auto-close
- Fix dead link in `Student/Show.vue`
- Tests

**Dependencies:** Epic 1 (schema), Epic 4 (enrollments exist), Transport module (stations, routes)

**Expected outcome:** Optional service charges appear in student bills automatically. CollectionService works unchanged (except cancel fix). Admission creates modern enrollments. One source of truth.

**Acceptance criteria:**
- Each transport station links to a FeePlan via `fee_plan_id`
- Station UI includes FeePlan dropdown (create/edit)
- New enrollment creates FeeDueItems for months covered
- FeeDueItems have correct amount (resolved from FeePlan effective dating)
- Existing FeeDueItems are never updated — only created for missing months
- CollectionService collects optional service items without errors
- CollectionService cancel works for optional service items
- Reconcile command fills gaps
- Admission with `has_transport=true` creates StudentServiceEnrollment + TransportAssignment (no legacy Transportation)
- `FeeAssignmentService` no longer has transport-specific code
- Tests verify: enrollment → due items created, price change → correct per-month amounts, cancel → works, admission integration

---

### Epic 6: Reporting & Audit

**Objective:** Ensure revenue reporting distinguishes mandatory vs optional, and audit queries work.

**Why it exists:** The school needs to know revenue breakdown by service. Auditors need to see historical service subscriptions.

**Scope:**
- Revenue report by FeeService (total collected per service per period)
- Student service history view (complete timeline with billing)
- FeeDueItem query scopes: `mandatory()`, `optional()`
- Tests

**Dependencies:** Epic 5 (billing data exists)

**Expected outcome:** Reports show service-level revenue breakdown. Student timeline is auditable.

**Acceptance criteria:**
- Revenue report by service with collection totals
- Student history shows enrollments + billed amounts per month
- `FeeDueItem::mandatory()` scope returns only non-service items (no student_service_enrollment_id)
- `FeeDueItem::optional()` scope returns only service items (has student_service_enrollment_id)

---

## 7. Implementation Plan

### Epic 1 Tasks

#### Task 1.1: Create `fee_services` migration

**What:** Migration for the service catalog table.

**Why:** Foundation table — every optional service is defined here.

**How:**
```php
Schema::create('fee_services', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('code')->unique();
    $table->string('category')->nullable(); // transport, sports, academics, etc.
    $table->boolean('is_active')->default(true);
    $table->text('description')->nullable();
    $table->timestamps();
});
```

**Expected output:** Migration file `database/migrations/YYYY_MM_DD_HHMMSS_create_fee_services_table.php`

**Validation:** `php artisan migrate` succeeds. `php artisan migrate:rollback` succeeds.

---

#### Task 1.2: Create `fee_plans` migration

**What:** Migration for pricing plans table.

**Why:** Each service can have multiple pricing variants. Effective dating handles price changes.

**How:**
```php
Schema::create('fee_plans', function (Blueprint $table) {
    $table->id();
    $table->foreignId('fee_service_id')->constrained('fee_services')->cascadeOnDelete();
    $table->string('name');
    $table->decimal('amount', 10, 2);
    $table->string('billing_frequency')->default('monthly'); // display/metadata only
    $table->string('effective_from_bs', 7); // CHAR(7): YYYY-MM (BS)
    $table->string('effective_to_bs', 7)->nullable(); // null = currently active
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

**Expected output:** Migration file `database/migrations/YYYY_MM_DD_HHMMSS_create_fee_plans_table.php`

**Validation:** `php artisan migrate` succeeds.

---

#### Task 1.3: Create `student_service_enrollments` migration

**What:** Migration for student enrollment timeline.

**Why:** Core historical record — every join, leave, change creates a new row.

**How:**
```php
Schema::create('student_service_enrollments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained()->cascadeOnDelete();
    $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
    $table->foreignId('fee_service_id')->constrained('fee_services')->cascadeOnDelete();
    $table->foreignId('fee_plan_id')->nullable()->constrained('fee_plans')->nullOnDelete();
    $table->decimal('enrolled_amount', 10, 2)->nullable(); // snapshot at enrollment time
    $table->string('effective_from_bs', 7);
    $table->string('effective_to_bs', 7)->nullable(); // null = still active
    $table->enum('status', ['active', 'closed'])->default('active');
    $table->text('remarks')->nullable();
    $table->timestamps();

    // Partial unique index: at most one active enrollment per student per service per year
    $table->index(['student_id', 'fee_service_id', 'academic_year_id', 'status'], 'idx_sse_active');
});
```

**Expected output:** Migration file `database/migrations/YYYY_MM_DD_HHMMSS_create_student_service_enrollments_table.php`

**Validation:** `php artisan migrate` succeeds.

---

#### Task 1.4: Add `student_service_enrollment_id` to `fee_due_items`

**What:** New nullable FK column on existing table.

**Why:** Links optional service charges to their enrollment. This is the convergence point between new and existing architecture.

**How:**
```php
Schema::table('fee_due_items', function (Blueprint $table) {
    $table->foreignId('student_service_enrollment_id')
        ->nullable()
        ->after('fee_assignment_id')
        ->constrained('student_service_enrollments')
        ->nullOnDelete();
});
```

**Expected output:** Migration file `database/migrations/YYYY_MM_DD_HHMMSS_add_student_service_enrollment_id_to_fee_due_items_table.php`

**Validation:** Migration succeeds. Existing FeeDueItems get null for the new column.

---

#### Task 1.5: Create Eloquent models

**What:** `FeeService`, `FeePlan`, `StudentServiceEnrollment` models.

**Why:** Data access layer following existing patterns.

**How:**

**`app/Models/Fee/FeeService.php`**:
```php
namespace App\Models\Fee;

use Illuminate\Database\Eloquent\Model;

class FeeService extends Model
{
    protected $fillable = [
        'name', 'code', 'category', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function feePlans()
    {
        return $this->hasMany(FeePlan::class);
    }

    public function feeType()
    {
        return $this->hasOne(FeeType::class, 'code', 'code');
    }
}
```

**`app/Models/Fee/FeePlan.php`**:
```php
namespace App\Models\Fee;

use Illuminate\Database\Eloquent\Model;

class FeePlan extends Model
{
    protected $fillable = [
        'fee_service_id', 'name', 'amount', 'billing_frequency',
        'effective_from_bs', 'effective_to_bs', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function feeService()
    {
        return $this->belongsTo(FeeService::class);
    }
}
```

**`app/Models/Fee/StudentServiceEnrollment.php`**:
```php
namespace App\Models\Fee;

use App\Models\AcademicYear;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

class StudentServiceEnrollment extends Model
{
    protected $fillable = [
        'student_id', 'academic_year_id', 'fee_service_id', 'fee_plan_id',
        'enrolled_amount', 'effective_from_bs', 'effective_to_bs',
        'status', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_amount' => 'decimal:2',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function feeService()
    {
        return $this->belongsTo(FeeService::class);
    }

    public function feePlan()
    {
        return $this->belongsTo(FeePlan::class);
    }

    public function feeDueItems()
    {
        return $this->hasMany(FeeDueItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByService($query, $serviceId)
    {
        return $query->where('fee_service_id', $serviceId);
    }
}
```

**Expected output:** 3 new model files.

**Validation:** Tinker tests:
```php
$service = FeeService::create(['name' => 'Test', 'code' => 'TEST']);
$plan = FeePlan::create(['fee_service_id' => $service->id, 'name' => 'Plan A', 'amount' => 500, 'effective_from_bs' => '2082-01']);
$enrollment = StudentServiceEnrollment::create([
    'student_id' => 1, 'academic_year_id' => 1, 'fee_service_id' => $service->id,
    'fee_plan_id' => $plan->id, 'enrolled_amount' => 500,
    'effective_from_bs' => '2082-01', 'status' => 'active',
]);
assert($enrollment->feeService->name === 'Test');
```

---

#### Task 1.6: Add `studentServiceEnrollments` relationship to Student model

**What:** Add `hasMany` relationship on `Student` model.

**Why:** Needed for student detail pages and billing.

**How:**
```php
public function studentServiceEnrollments()
{
    return $this->hasMany(StudentServiceEnrollment::class);
}

public function activeServiceEnrollments()
{
    return $this->hasMany(StudentServiceEnrollment::class)->where('status', 'active');
}
```

**Expected output:** Two new methods in `app/Models/Student.php`.

**Validation:** `$student->studentServiceEnrollments()->count()` returns correct count.

---

### Epic 2 Tasks

#### Task 2.1: Create FeeServiceController

**What:** Controller with index, store, update, destroy.

**Why:** Admin CRUD for service catalog.

**How:** Follow existing controller patterns:
```php
namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeeServiceController extends Controller
{
    public function index(Request $request)
    {
        $services = FeeService::with('feePlans')
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        return Inertia::render('Fee/Service/Index', [
            'services' => $services,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:fee_services,code',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            $service = FeeService::create($validated);

            // Auto-create corresponding FeeType — use updateOrCreate to handle
            // the edge case where a FeeType with this code already exists
            // (e.g., manually created before the FeeService was created)
            FeeType::updateOrCreate(
                ['code' => $service->code],
                [
                    'name' => $service->name,
                    'frequency' => 'monthly',
                    'is_active' => true,
                    'discountable' => false,
                    'tax_percent' => 0,
                    'refundable' => false,
                    'fineable' => false,
                ]
            );
        });

        return back()->with('success', 'Service created successfully.');
    }

    public function update(Request $request, FeeService $feeService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        $feeService->update($validated);

        // Sync FeeType name
        FeeType::where('code', $feeService->code)
            ->update(['name' => $feeService->name]);

        return back()->with('success', 'Service updated successfully.');
    }

    public function destroy(FeeService $feeService)
    {
        // Deactivate — no hard delete
        $feeService->update(['is_active' => false]);

        FeeType::where('code', $feeService->code)
            ->update(['is_active' => false]);

        return back()->with('success', 'Service deactivated successfully.');
    }
}
```

**Expected output:** Controller file.

**Validation:** Create service → FeeType auto-created. Deactivate service → FeeType also deactivated.

---

#### Task 2.2: Define routes

**What:** Route group for fee services.

**Why:** URL endpoints for the CRUD.

**How:**
```php
Route::prefix('fee/services')->name('fee.services.')->group(function () {
    Route::get('/', [FeeServiceController::class, 'index'])
        ->middleware('permission:view-fee-service')->name('index');
    Route::post('/', [FeeServiceController::class, 'store'])
        ->middleware('permission:create-fee-service')->name('store');
    Route::put('/{feeService}', [FeeServiceController::class, 'update'])
        ->middleware('permission:edit-fee-service')->name('update');
    Route::delete('/{feeService}', [FeeServiceController::class, 'destroy'])
        ->middleware('permission:delete-fee-service')->name('destroy');
});
```

**Expected output:** Routes added to `routes/web.php`.

**Validation:** `php artisan route:list | grep fee.services` shows all 4 routes.

---

#### Task 2.3: Register permissions

**What:** Add permissions to DemoDataSeeder.

**Why:** RBAC enforcement.

**How:**
```php
// In the permissions array in DemoDataSeeder
['name' => 'view-fee-service', 'guard_name' => 'web'],
['name' => 'create-fee-service', 'guard_name' => 'web'],
['name' => 'edit-fee-service', 'guard_name' => 'web'],
['name' => 'delete-fee-service', 'guard_name' => 'web'],
```

**Expected output:** Permissions added to seeder.

**Validation:** After `php artisan db:seed --class=DemoDataSeeder`, permissions exist in DB.

---

#### Task 2.4: Create Vue pages

**What:** Index page + CreateModal + EditModal for FeeService.

**Why:** Admin UI.

**How:** Follow existing patterns from `Fee/Type/Index.vue`, `Transport/Vehicles/Index.vue`.

**Directory:** `resources/js/Pages/Fee/Service/`

Files:
- `Index.vue` — Table with name, code, category, is_active badge, actions
- `CreateModal.vue` — Name, code, category, description fields
- `EditModal.vue` — Same fields, pre-filled

**Expected output:** 3 Vue files.

**Validation:** Navigate to `/fee/services` in browser. Create, edit, deactivate service.

---

### Epic 3 Tasks

#### Task 3.1: Create FeePlanController

**What:** Controller with index (filtered by service), store, update, destroy.

**Why:** Admin manages pricing plans per service.

**How:**
```php
namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeePlanController extends Controller
{
    public function index(Request $request, FeeService $feeService = null)
    {
        $query = FeePlan::with('feeService')
            ->when($feeService, fn($q) => $q->where('fee_service_id', $feeService->id))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"));

        return Inertia::render('Fee/Plan/Index', [
            'plans' => $query->latest()->paginate(10)->withQueryString(),
            'services' => FeeService::where('is_active', true)->get(),
            'selectedService' => $feeService?->id,
            'filters' => $request->only(['search', 'per_page']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fee_service_id' => 'required|exists:fee_services,id',
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'effective_from_bs' => 'required|string|max:7',
            'effective_to_bs' => 'nullable|string|max:7',
        ]);

        FeePlan::create($validated);

        return back()->with('success', 'Plan created successfully.');
    }

    public function update(Request $request, FeePlan $feePlan)
    {
        // Price change: close current row, create new row
        if ($request->has('new_amount') && $request->new_amount != $feePlan->amount) {
            DB::transaction(function () use ($request, $feePlan) {
                // Close current plan row
                $feePlan->update([
                    'effective_to_bs' => $request->current_effective_to_bs ?? now()->format('Y-m'),
                    'is_active' => false,
                ]);

                // Create new row with new amount
                FeePlan::create([
                    'fee_service_id' => $feePlan->fee_service_id,
                    'name' => $feePlan->name,
                    'amount' => $request->new_amount,
                    'billing_frequency' => $feePlan->billing_frequency,
                    'effective_from_bs' => $request->new_effective_from_bs,
                    'effective_to_bs' => null,
                    'is_active' => true,
                ]);
            });

            return back()->with('success', 'Price updated successfully.');
        }

        // Non-price update
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'billing_frequency' => 'nullable|string|max:50',
        ]);

        $feePlan->update($validated);

        return back()->with('success', 'Plan updated successfully.');
    }

    public function destroy(FeePlan $feePlan)
    {
        // Deactivate only — no hard delete
        $feePlan->update([
            'is_active' => false,
            'effective_to_bs' => now()->format('Y-m'),
        ]);

        return back()->with('success', 'Plan deactivated successfully.');
    }
}
```

**Expected output:** Controller file.

**Validation:** Price change creates new effective-dated row. Old row has effective_to set.

---

#### Task 3.2: Define routes

**What:** Route group for fee plans.

**Why:** URL endpoints.

**How:**
```php
Route::prefix('fee/plans')->name('fee.plans.')->group(function () {
    Route::get('/', [FeePlanController::class, 'index'])
        ->middleware('permission:view-fee-plan')->name('index');
    Route::get('/{feeService}', [FeePlanController::class, 'index'])
        ->middleware('permission:view-fee-plan')->name('by-service');
    Route::post('/', [FeePlanController::class, 'store'])
        ->middleware('permission:create-fee-plan')->name('store');
    Route::put('/{feePlan}', [FeePlanController::class, 'update'])
        ->middleware('permission:edit-fee-plan')->name('update');
    Route::delete('/{feePlan}', [FeePlanController::class, 'destroy'])
        ->middleware('permission:delete-fee-plan')->name('destroy');
});
```

**Expected output:** Routes added.

**Validation:** `php artisan route:list | grep fee.plans` shows all routes.

---

#### Task 3.3: Register permissions

**What:** Add to seeder.

**How:**
```php
['name' => 'view-fee-plan', 'guard_name' => 'web'],
['name' => 'create-fee-plan', 'guard_name' => 'web'],
['name' => 'edit-fee-plan', 'guard_name' => 'web'],
['name' => 'delete-fee-plan', 'guard_name' => 'web'],
```

---

#### Task 3.4: Create Vue pages

**What:** Index (filtered by service) + modals.

**How:** Index page shows table grouped by service. CreateModal selects service from dropdown. EditModal handles price change as special workflow (show current price, new price field, effective_from).

**Directory:** `resources/js/Pages/Fee/Plan/`

**Expected output:** 3 Vue files.

---

### Epic 4 Tasks

#### Task 4.1: Create `transport_assignments` migration

**What:** Extension table for transport-specific operational data.

**Why:** Transportation needs route/station/pickup-drop times that are not part of the generic enrollment.

**How:**
```php
Schema::create('transport_assignments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_service_enrollment_id')
        ->constrained('student_service_enrollments')
        ->cascadeOnDelete();
    $table->foreignId('route_id')->nullable()->constrained('transport_routes')->nullOnDelete();
    $table->foreignId('station_id')->nullable()->constrained('transport_stations')->nullOnDelete();
    $table->time('pick_up_time')->nullable();
    $table->time('drop_time')->nullable();
    $table->timestamps();
});
```

**Expected output:** Migration file.

**Validation:** Migration succeeds.

---

#### Task 4.2: Create TransportAssignment model

**What:** `App\Models\Transportation\TransportAssignment`

**Why:** Eloquent access to transport operational data.

**How:**
```php
namespace App\Models\Transportation;

use App\Models\Fee\StudentServiceEnrollment;
use Illuminate\Database\Eloquent\Model;

class TransportAssignment extends Model
{
    protected $fillable = [
        'student_service_enrollment_id', 'route_id', 'station_id',
        'pick_up_time', 'drop_time',
    ];

    protected function casts(): array
    {
        return [
            'pick_up_time' => 'datetime:H:i',
            'drop_time' => 'datetime:H:i',
        ];
    }

    public function enrollment()
    {
        return $this->belongsTo(StudentServiceEnrollment::class, 'student_service_enrollment_id');
    }

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    public function station()
    {
        return $this->belongsTo(TransportStation::class, 'station_id');
    }
}
```

**Expected output:** Model file.

**Validation:** `$assignment->enrollment->student_id` works.

---

#### Task 4.3: Create StudentServiceEnrollmentController

**What:** Controller for managing student enrollments.

**Why:** This is the core operational flow — enrolling students in services.

**How:** Store on student detail page context.
```php
namespace App\Http\Controllers\Fee;

use App\Http\Controllers\Controller;
use App\Models\Fee\StudentServiceEnrollment;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeePlan;
use App\Models\Student;
use App\Models\Transportation\TransportAssignment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentServiceEnrollmentController extends Controller
{
    public function index(Student $student)
    {
        $enrollments = StudentServiceEnrollment::with(['feeService', 'feePlan', 'academicYear'])
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        return Inertia::render('Student/ServiceEnrollments', [
            'student' => $student,
            'enrollments' => $enrollments,
            'services' => FeeService::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request, Student $student)
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'fee_service_id' => 'required|exists:fee_services,id',
            'fee_plan_id' => 'required|exists:fee_plans,id',
            'effective_from_bs' => 'required|string|max:7',
            'remarks' => 'nullable|string',
            // Transport-specific fields
            'route_id' => 'nullable|required_if:fee_service_id,{transport_service_id}|exists:transport_routes,id',
            'station_id' => 'nullable|required_if:fee_service_id,{transport_service_id}|exists:transport_stations,id',
            'pick_up_time' => 'nullable',
            'drop_time' => 'nullable',
        ]);

        try {
            DB::transaction(function () use ($validated, $student) {
                // Auto-close previous active enrollment for same service
                StudentServiceEnrollment::where('student_id', $student->id)
                    ->where('fee_service_id', $validated['fee_service_id'])
                    ->where('academic_year_id', $validated['academic_year_id'])
                    ->where('status', 'active')
                    ->update([
                        'status' => 'closed',
                        'effective_to_bs' => $validated['effective_from_bs'],
                    ]);

                // Get enrolled amount from FeePlan
                $plan = FeePlan::findOrFail($validated['fee_plan_id']);
                $validated['enrolled_amount'] = $plan->amount;

                // Create enrollment
                $enrollment = StudentServiceEnrollment::create([
                    'student_id' => $student->id,
                    'academic_year_id' => $validated['academic_year_id'],
                    'fee_service_id' => $validated['fee_service_id'],
                    'fee_plan_id' => $validated['fee_plan_id'],
                    'enrolled_amount' => $validated['enrolled_amount'],
                    'effective_from_bs' => $validated['effective_from_bs'],
                    'effective_to_bs' => null,
                    'status' => 'active',
                    'remarks' => $validated['remarks'] ?? null,
                ]);

                // If Transport, create transport_assignment
                $service = FeeService::find($validated['fee_service_id']);
                if ($service->code === 'TRANSPORT') {
                    TransportAssignment::create([
                        'student_service_enrollment_id' => $enrollment->id,
                        'route_id' => $validated['route_id'] ?? null,
                        'station_id' => $validated['station_id'] ?? null,
                        'pick_up_time' => $validated['pick_up_time'] ?? null,
                        'drop_time' => $validated['drop_time'] ?? null,
                    ]);
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            // Check for duplicate entry on partial unique index
            // (race condition: two users enrolled same student in same service simultaneously)
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'idx_sse_active')) {
                return back()->with('error', 'This student already has an active enrollment for this service.');
            }
            throw $e;
        }

        return back()->with('success', 'Student enrolled in service successfully.');
    }

    public function update(Request $request, StudentServiceEnrollment $enrollment)
    {
        // Only allow ending an enrollment (set effective_to_bs, status=closed)
        $validated = $request->validate([
            'effective_to_bs' => 'required|string|max:7',
        ]);

        $enrollment->update([
            'effective_to_bs' => $validated['effective_to_bs'],
            'status' => 'closed',
        ]);

        return back()->with('success', 'Enrollment ended successfully.');
    }

    public function destroy(StudentServiceEnrollment $enrollment)
    {
        $enrollment->update([
            'status' => 'closed',
            'effective_to_bs' => now()->format('Y-m'),
        ]);

        return back()->with('success', 'Enrollment closed successfully.');
    }
}
```

Note: The `{transport_service_id}` in validation is a placeholder — for actual implementation, either fetch the transport FeeService ID dynamically or check by code.

**Expected output:** Controller file.

**Validation:** Enrolling student auto-closes previous active enrollment. Creating transport enrollment creates transport_assignment row.

---

#### Task 4.4: Define routes

**What:** Routes for student enrollments.

**How:**
```php
Route::prefix('students/{student}/services')->name('students.services.')->group(function () {
    Route::get('/', [StudentServiceEnrollmentController::class, 'index'])
        ->middleware('permission:view-student-service')->name('index');
    Route::post('/', [StudentServiceEnrollmentController::class, 'store'])
        ->middleware('permission:create-student-service')->name('store');
    Route::put('/{enrollment}', [StudentServiceEnrollmentController::class, 'update'])
        ->middleware('permission:edit-student-service')->name('update');
    Route::delete('/{enrollment}', [StudentServiceEnrollmentController::class, 'destroy'])
        ->middleware('permission:delete-student-service')->name('destroy');
});
```

---

#### Task 4.5: Register permissions

**How:**
```php
['name' => 'view-student-service', 'guard_name' => 'web'],
['name' => 'create-student-service', 'guard_name' => 'web'],
['name' => 'edit-student-service', 'guard_name' => 'web'],
['name' => 'delete-student-service', 'guard_name' => 'web'],
```

---

#### Task 4.6: Create Vue page for student enrollment

**What:** Service enrollment section on student detail page, or standalone page.

**How:** Follow existing patterns. Show timeline table. Create modal with service select → plan select (cascading) → transport fields (conditional on TRANSPORT service).

**Directory:** `resources/js/Pages/Student/` or `resources/js/Pages/Fee/ServiceEnrollment/`

**Expected output:** Vue page with enrollment timeline + create modal.

---

### Epic 5 Tasks

#### Task 5.0: Add `fee_plan_id` to `transport_stations` (Migration)

**What:** Add nullable FK column `fee_plan_id` to `transport_stations` table.

**Why:** This is the glue that binds a station to its pricing plan. FeePlan's `amount` becomes the authoritative transport price. The station's existing `fee` column becomes display-only (or gets removed). FeePlan effective dating handles petrol price fluctuations without overwriting billing history.

**How:**
```php
Schema::table('transport_stations', function (Blueprint $table) {
    $table->foreignId('fee_plan_id')
        ->nullable()
        ->after('fee')
        ->constrained('fee_plans')
        ->nullOnDelete();
});
```

**Expected output:** Migration file `database/migrations/YYYY_MM_DD_HHMMSS_add_fee_plan_id_to_transport_stations_table.php`

**Validation:** `php artisan migrate` succeeds. Existing stations get null `fee_plan_id`.

---

#### Task 5.1: Update TransportStation model

**What:** Add `fee_plan_id` to fillable and add `feePlan()` relationship.

**Why:** Eloquent access to the linked FeePlan.

**How:**
```php
// In app/Models/Transportation/TransportStation.php
protected $fillable = [
    'name', 'route_id', 'pickup_time', 'drop_time', 'fee', 'status', 'remarks', 'fee_plan_id',
];

public function feePlan()
{
    return $this->belongsTo(\App\Models\Fee\FeePlan::class);
}
```

**Expected output:** Modified `TransportStation.php`.

**Validation:** `$station->feePlan->amount` returns correct FeePlan amount.

---

#### Task 5.2: Update Station Vue pages for FeePlan dropdown

**What:** Add FeePlan dropdown to Station CreateModal and EditModal. Load active FeePlans for TRANSPORT service.

**Why:** Admin must link each station to a FeePlan during setup. The station defines which plan applies; the plan defines the price.

**How:**
- In `TransportationStationController::index()`, load `feePlans` for TRANSPORT service (`FeePlan::whereHas('feeService', fn($q) => $q->where('code', 'TRANSPORT'))->where('is_active', true)->get()`)
- Pass `feePlans` to Inertia response
- In `CreateModal.vue` and `EditModal.vue`, add a FeePlan dropdown (select from available TRANSPORT plans)
- In `store()`/`update()` validation, add `fee_plan_id => required|exists:fee_plans,id`
- After save, verify station->feePlan relationship works

**Expected output:** Modified controller + Vue modals.

**Validation:** Creating a station with FeePlan shows correct plan. Editing station changes plan.

---

#### Task 5.3: Create `OptionalServiceBillingService`

**What:** Service class that generates FeeDueItems for optional service enrollments.

**Why:** Central billing logic — will be called from FeeAssignmentService or scheduled command.

**How:**
```php
namespace App\Services\Billing;

use App\Models\Fee\FeeDueItem;
use App\Models\Fee\FeePlan;
use App\Models\Fee\FeeService;
use App\Models\Fee\FeeType;
use App\Models\Fee\StudentServiceEnrollment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class OptionalServiceBillingService
{
    /**
     * Generate FeeDueItems for a specific student's active enrollments.
     * Called during student-specific billing generation.
     */
    public function generateForStudent(int $studentId, int $academicYearId, array $bsMonths): int
    {
        $count = 0;

        $enrollments = StudentServiceEnrollment::with('feePlan')
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'active')
            ->get();

        foreach ($enrollments as $enrollment) {
            foreach ($bsMonths as $month) {
                if (!$this->isMonthInRange($month, $enrollment)) {
                    continue;
                }

                if ($this->dueItemExists($studentId, $enrollment, $academicYearId, $month)) {
                    continue;
                }

                $amount = $this->resolveMonthlyAmount($enrollment, $month);

                $feeType = FeeType::where('code', $enrollment->feeService->code)->first();

                FeeDueItem::create([
                    'student_id' => $studentId,
                    'fee_type_id' => $feeType?->id,
                    'academic_year_id' => $academicYearId,
                    'student_service_enrollment_id' => $enrollment->id,
                    'billing_year' => $month['year'],
                    'billing_month' => $month['month'],
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'discount_amount' => 0,
                    'status' => 'pending',
                ]);

                $count++;
            }
        }

        return $count;
    }

    /**
     * Generate FeeDueItems for ALL students with active enrollments.
     * Called from reconcile command.
     */
    public function generateForAll(int $academicYearId, array $bsMonths): int
    {
        $total = 0;

        $enrollments = StudentServiceEnrollment::with('feePlan.feeService')
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'active')
            ->get()
            ->groupBy('student_id');

        foreach ($enrollments as $studentId => $studentEnrollments) {
            foreach ($studentEnrollments as $enrollment) {
                foreach ($bsMonths as $month) {
                    if (!$this->isMonthInRange($month, $enrollment)) {
                        continue;
                    }

                    if ($this->dueItemExists($studentId, $enrollment, $academicYearId, $month)) {
                        continue;
                    }

                    $amount = $this->resolveMonthlyAmount($enrollment, $month);

                    $feeType = FeeType::where('code', $enrollment->feeService->code)->first();

                    FeeDueItem::create([
                        'student_id' => $studentId,
                        'fee_type_id' => $feeType?->id,
                        'academic_year_id' => $academicYearId,
                        'student_service_enrollment_id' => $enrollment->id,
                        'billing_year' => $month['year'],
                        'billing_month' => $month['month'],
                        'amount' => $amount,
                        'paid_amount' => 0,
                        'discount_amount' => 0,
                        'status' => 'pending',
                    ]);

                    $total++;
                }
            }
        }

        return $total;
    }

    private function isMonthInRange(array $month, StudentServiceEnrollment $enrollment): bool
    {
        $monthStr = sprintf('%s-%02d', $month['year'], $month['month']);

        if ($monthStr < $enrollment->effective_from_bs) {
            return false;
        }

        if ($enrollment->effective_to_bs && $monthStr > $enrollment->effective_to_bs) {
            return false;
        }

        return true;
    }

    private function dueItemExists(int $studentId, StudentServiceEnrollment $enrollment, int $academicYearId, array $month): bool
    {
        return FeeDueItem::where('student_id', $studentId)
            ->where('student_service_enrollment_id', $enrollment->id)
            ->where('academic_year_id', $academicYearId)
            ->where('billing_year', $month['year'])
            ->where('billing_month', $month['month'])
            ->exists();
    }

    private function resolveMonthlyAmount(StudentServiceEnrollment $enrollment, array $month): float
    {
        $monthStr = sprintf('%s-%02d', $month['year'], $month['month']);

        // Try to find FeePlan row effective for this specific month
        $plan = FeePlan::where('id', $enrollment->fee_plan_id)
            ->where('effective_from_bs', '<=', $monthStr)
            ->where(function ($q) use ($monthStr) {
                $q->whereNull('effective_to_bs')
                  ->orWhere('effective_to_bs', '>=', $monthStr);
            })
            ->orderBy('effective_from_bs', 'desc')
            ->first();

        // Return plan amount if found, otherwise fallback to enrolled_amount
        return $plan?->amount ?? ($enrollment->enrolled_amount ?? 0);
    }
}
```

**Expected output:** Service file.

**Validation:** Unit test: create enrollment, call generateForStudent, verify FeeDueItems created with correct amounts.

---

#### Task 5.4: Integrate with FeeAssignmentService

**What:** Extend existing `FeeAssignmentService::generateForStudent()` to also call `OptionalServiceBillingService`.

**Why:** One unified billing generation call for each student.

**How:**
```php
// Inside FeeAssignmentService::generateForStudent(), after mandatory fee generation:
app(OptionalServiceBillingService::class)->generateForStudent(
    $student->id,
    $academicYearId,
    $bsMonths
);
```

**Expected output:** Modified `FeeAssignmentService`.

**Validation:** Generate billing for a student with transport enrollment → FeeDueItems created for transport months.

---

#### Task 5.5: Create reconcile command

**What:** `php artisan billing:reconcile-optional-services` — fills missing FeeDueItems.

**Why:** Idempotent catch-up for any months that were missed (new enrollment, price change, system downtime).

**How:**
```php
// app/Console/Commands/ReconcileOptionalServiceBilling.php

namespace App\Console\Commands;

use App\Services\Billing\OptionalServiceBillingService;
use Illuminate\Console\Command;

class ReconcileOptionalServiceBilling extends Command
{
    protected $signature = 'billing:reconcile-optional-services {--academic-year=}';
    protected $description = 'Create missing FeeDueItems for optional service enrollments';

    public function handle(OptionalServiceBillingService $service): int
    {
        $academicYearId = $this->option('academic-year') ?? activeAcademicYear()?->id;

        if (!$academicYearId) {
            $this->error('No academic year specified or active.');
            return 1;
        }

        $bsMonths = $this->getAcademicYearMonths($academicYearId);
        $count = $service->generateForAll($academicYearId, $bsMonths);

        $this->info("Created {$count} FeeDueItems for optional services.");
        return 0;
    }

    private function getAcademicYearMonths(int $academicYearId): array
    {
        // Resolve academic year start/end BS months
        // Return array of ['year' => ..., 'month' => ...]
    }
}
```

**Expected output:** Command file + registration in `Console\Kernel.php`.

**Validation:** Run command → missing months created. Run again → no duplicates (idempotent).

---

#### Task 5.6: Verify CollectionService::collect() compatibility

**What:** Manual test or automated test that collecting optional service FeeDueItems works.

**Why:** This is the critical integration point. `collect()` should work with zero changes.

**How:**
```php
// Test
$dueItem = FeeDueItem::whereNotNull('student_service_enrollment_id')->first();
$this->assertNotNull($dueItem);

$service = app(\App\Services\Billing\CollectionService::class);
$collection = $service->collect($dueItem->student, $dueItem->academic_year_id, [
    [
        'fee_due_item_id' => $dueItem->id,
        'amount_paid' => $dueItem->amount,
    ],
], 'cash');

$this->assertEquals($dueItem->amount, $collection->items()->first()->amount_paid);
```

**Expected output:** Test passes.

**Validation:** Collection created successfully. CollectionItem created. FeeDueItem paid_amount updated.

---

#### Task 5.7: Fix CollectionService::cancel() for optional items

**What:** Update `cancel()` to correctly reverse optional service FeeDueItems, and update `collect()` to store the reference needed for cancel.

**Why:** The current `cancel()` method (line 264-268 of CollectionService.php) looks up FeeDueItem by `fee_assignment_id + billing_year + billing_month`. For optional service items, `fee_assignment_id` is null, making this lookup ambiguous or incorrect. See [confirmed bug](#edge-cases-that-will-surface-during-implementation) analysis.

**How — Step 1: Migration to add column:**

```php
Schema::table('fee_collection_items', function (Blueprint $table) {
    $table->foreignId('student_service_enrollment_id')
        ->nullable()
        ->after('fee_assignment_id')
        ->constrained('student_service_enrollments')
        ->nullOnDelete();
});
```

**How — Step 2: Update `collect()` to store the reference:**

In `CollectionService::collect()`, at line 127-141 where `$detailItems[]` is built, add the `student_service_enrollment_id`:

```php
$detailItems[] = [
    'fee_assignment_id' => $feeDueItem->fee_assignment_id,
    'student_service_enrollment_id' => $feeDueItem->student_service_enrollment_id, // NEW
    'fee_type_id' => $feeDueItem->fee_type_id,
    'billing_year' => $billingYear,
    'billing_month' => $billingMonth,
    'particular_name' => $particularName,
    'fee_amount' => $billedFeeAmount,
    'tax_amount' => $itemTaxAmount,
    'amount_paid' => $paidAmount,
    'discount_amount' => 0,
    'due_amount' => round($billedFeeAmount - $paidAmount, 2),
    'due_clear' => round($paidAmount, 2) >= round($billedFeeAmount, 2),
    'fee_clear' => round($paidAmount, 2) >= round($billedFeeAmount, 2),
    '_fee_due_item_id' => $feeDueItem->id,
];
```

In the `CollectionItem::create()` call (line 211-225), add the new field:

```php
CollectionItem::create([
    'fee_collection_id' => $collection->id,
    'fee_assignment_id' => $detail['fee_assignment_id'],
    'student_service_enrollment_id' => $detail['student_service_enrollment_id'], // NEW
    'billing_year' => $detail['billing_year'],
    'billing_month' => $detail['billing_month'],
    'particular_name' => $detail['particular_name'],
    'fee_amount' => $detail['fee_amount'],
    'tax_amount' => $detail['tax_amount'],
    'amount_paid' => $detail['amount_paid'],
    'discount_amount' => $detail['discount_amount'],
    'due_amount' => $detail['due_amount'],
    'due_clear' => $detail['due_clear'],
    'fee_clear' => $detail['fee_clear'],
]);
```

**How — Step 3: Update `cancel()` to use the stored reference:**

Replace the FeeDueItem lookup (lines 264-268) with a strategy that checks both assignment types:

```php
foreach ($collection->items as $item) {
    // Reverse fee_due_item — find by fee_due_item_id stored on collection item
    // For mandatory fees: fee_assignment_id is set. For optional: student_service_enrollment_id is set.
    $feeDueItem = FeeDueItem::where('billing_year', $item->billing_year)
        ->where('billing_month', $item->billing_month)
        ->where(function ($q) use ($item) {
            $q->where('fee_assignment_id', $item->fee_assignment_id)
              ->orWhere('student_service_enrollment_id', $item->student_service_enrollment_id);
        })
        ->first();

    if ($feeDueItem) {
        $feeDueItem->reversePayment($item->amount_paid);
        if ($item->discount_amount > 0) {
            $feeDueItem->reverseDiscount($item->discount_amount);
        }
    }

    // Reverse fee_assignment for backward compatibility (only for mandatory items)
    if ($item->feeAssignment) {
        $item->feeAssignment->reversePayment($item->amount_paid);
    }
}
```

**Expected output:** Modified CollectionService with cancel fix. Migration for new column.

**Validation:**
- Create mandatory FeeDueItem + collect → cancel → item reversed correctly
- Create optional service FeeDueItem + collect → cancel → item reversed correctly
- Mixed receipt with both mandatory and optional items → cancel reverses all correctly

---

#### Task 5.8: Write billing generation + idempotency + price change + cancel tests

**What:** Tests for `OptionalServiceBillingService`, cancel fix, and full billing flow.

**Why:** Verify correctness of the core billing logic. Ensure existing mandatory billing isn't broken.

**How:**
- `test_optional_service_billing_creates_due_items`: Create enrollment → call generateForStudent → assert FeeDueItems created
- `test_optional_service_billing_is_idempotent`: Call generateForStudent twice → assert no duplicate FeeDueItems
- `test_optional_service_billing_respects_enrollment_dates`: FeeDueItems only for months within effective_from/effective_to range
- `test_optional_service_billing_resolves_price_change`: Create FeePlan price change mid-year → assert old months at old price, new months at new price
- `test_cancel_optional_item`: Collect optional service FeeDueItem → cancel → assert reversal
- `test_cancel_mixed_receipt`: Receipt with both mandatory and optional items → cancel → both reversed correctly  
- `test_assign_transport_fee_on_admission`: Admit student with `has_transport=true` → assert StudentServiceEnrollment created → assert TransportAssignment created → assert FeeDueItems created for transport months

**Expected output:** Test methods in `tests/Feature/...`.

**Validation:** All tests pass. `php artisan test`.

---

#### Task 5.9: Rewrite StudentController::store() for admission transport

**What:** Replace legacy `Transportation::create()` with `StudentServiceEnrollment` + `TransportAssignment` creation.

**Why:** Single source of truth. New enrollments feed into `OptionalServiceBillingService`. Legacy transport code in `FeeAssignmentService` gets removed.

**How:**
```php
// In StudentController::store(), replace the legacy Transportation block:
if (!empty($data['has_transport']) && !empty($data['route_id'])) {
    // Resolve the TRANSPORT FeeService
    $transportService = FeeService::where('code', 'TRANSPORT')->first();
    
    // Get station with linked FeePlan
    $station = TransportStation::with('feePlan')->find($data['station_id']);
    $feePlan = $station?->feePlan;
    
    if ($transportService && $feePlan) {
        DB::transaction(function () use ($student, $academicYearId, $data, $transportService, $feePlan, $station) {
            // Create enrollment
            $enrollment = StudentServiceEnrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'fee_service_id' => $transportService->id,
                'fee_plan_id' => $feePlan->id,
                'enrolled_amount' => $feePlan->amount,
                'effective_from_bs' => $data['admission_date_bs'] ?? now()->format('Y-m'),
                'status' => 'active',
            ]);
            
            // Create TransportAssignment
            TransportAssignment::create([
                'student_service_enrollment_id' => $enrollment->id,
                'route_id' => $data['route_id'],
                'station_id' => $data['station_id'],
                'pick_up_time' => $data['pick_up_time'] ?? $station?->pickup_time,
                'drop_time' => $data['drop_time'] ?? $station?->drop_time,
            ]);
        });
    }
}
```

**Expected output:** Modified `StudentController.php`. Legacy `Transportation` model no longer used in admission.

**Validation:** Admit student with transport → enrollment table has new row → transport_assignments has row.

---

#### Task 5.10: Remove legacy transport code from FeeAssignmentService

**What:** Delete the transport-specific block (approx lines 117-177) from `FeeAssignmentService::generateForStudent()`.

**Why:** The `OptionalServiceBillingService` now handles all optional service billing. The legacy block reads `Transportation` record + `station->fee`, which is the old approach. Keeping it would cause double billing (both legacy and new).

**How:**
- Find the transport block in `FeeAssignmentService::generateForStudent()` — looks for `Transportation` record and creates TRANSPORT FeeType assignment
- Remove the entire block (the `if ($transport) { ... }` section)
- Add call to `OptionalServiceBillingService::generateForStudent()` after mandatory fee generation

**Expected output:** Modified `FeeAssignmentService.php`.

**Validation:** `php artisan test` — existing fee assignment tests still pass. No double billing for transport.

---

#### Task 5.11: Fix dead-code bug in StudentServiceEnrollmentController::store()

**What:** Restructure the store() method so that the auto-close logic is reachable.

**Why:** The current code at lines 96-111 has a `return back()->withErrors(...)` that exits before the auto-close `$activeEnrollment->update(...)` lines execute. Those lines are dead code.

**How:**
- Check if an active enrollment exists for same student+service+year
- If found AND its effective_from < new effective_from → close it (update status, effective_to_bs) THEN create new enrollment
- If found AND its effective_from >= new effective_from → return error "student already has active enrollment"
- If not found → create enrollment normally

**Expected output:** Modified `StudentServiceEnrollmentController.php`.

**Validation:** Creating enrollment for same service when prior enrollment exists → prior gets auto-closed. Test passes.

---

#### Task 5.12: Fix dead link in Student/Show.vue

**What:** Replace `route('students.enrollments.index', student.id)` with navigation to the global enrollment page filtered by student.

**Why:** The nested GET route was removed. Clicking the button throws RouteNotFoundException.

**How:**
```vue
<!-- Replace: -->
<Link :href="route('students.enrollments.index', student.id)">
<!-- With: -->
<Link :href="route('fee.service-enrollments', { search: student.student_code })">
```

**Expected output:** Modified `resources/js/Pages/Students/Show.vue`.

**Validation:** Clicking the enrollment link navigates to global enrollment page with student pre-filtered.

#### Task 6.1: Add query scopes to FeeDueItem

**What:** `mandatory()` and `optional()` scopes.

**Why:** Clean separation for reporting.

**How:**
```php
// In FeeDueItem model
public function scopeMandatory($query)
{
    return $query->whereNull('student_service_enrollment_id');
}

public function scopeOptional($query)
{
    return $query->whereNotNull('student_service_enrollment_id');
}
```

---

#### Task 6.2: Revenue by service report

**What:** Query to show collected amount grouped by FeeService.

**How:**
```php
$revenue = FeeDueItem::optional()
    ->whereHas('studentServiceEnrollment')
    ->join('fee_collection_items', 'fee_due_items.id', '=', 'fee_collection_items.fee_due_item_id')
    ->join('student_service_enrollments', 'fee_due_items.student_service_enrollment_id', '=', 'student_service_enrollments.id')
    ->join('fee_services', 'student_service_enrollments.fee_service_id', '=', 'fee_services.id')
    ->selectRaw('fee_services.name as service, SUM(fee_collection_items.amount_paid) as total')
    ->groupBy('fee_services.name')
    ->get();
```

---

#### Task 6.3: Student service history

**What:** Vue page or section showing complete timeline.

**Why:** Audit trail for student record.

**How:** Use existing `StudentServiceEnrollment` data with `feeDueItems` loaded. Show enrollment periods with monthly charges.

---

## 8. Database Design

### Table: `fee_services`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Primary key |
| name | VARCHAR(255) | NOT NULL | Display name (e.g., "Transportation") |
| code | VARCHAR(50) | UNIQUE, NOT NULL | Machine code (e.g., "TRANSPORT") |
| category | VARCHAR(100) | NULLABLE | Grouping: transport, sports, academics |
| is_active | TINYINT(1) | DEFAULT 1 | Soft disable |
| description | TEXT | NULLABLE | Free text |
| created_at | TIMESTAMP | NULLABLE | Laravel timestamp |
| updated_at | TIMESTAMP | NULLABLE | Laravel timestamp |

**Indexes:** PRIMARY, UNIQUE(`code`)

---

### Table: `fee_plans`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Primary key |
| fee_service_id | BIGINT UNSIGNED | FK → fee_services, NOT NULL | Parent service |
| name | VARCHAR(255) | NOT NULL | Plan name (e.g., "Station A", "Beginner") |
| amount | DECIMAL(10,2) | NOT NULL | Monthly price |
| billing_frequency | VARCHAR(50) | DEFAULT 'monthly' | Display-only metadata |
| effective_from_bs | CHAR(7) | NOT NULL | YYYY-MM (BS), first month this price applies |
| effective_to_bs | CHAR(7) | NULLABLE | YYYY-MM (BS), last month this price applies. NULL = currently active |
| is_active | TINYINT(1) | DEFAULT 1 | Soft disable |
| created_at | TIMESTAMP | NULLABLE | Laravel timestamp |
| updated_at | TIMESTAMP | NULLABLE | Laravel timestamp |

**Indexes:**
- PRIMARY
- INDEX(`fee_service_id`)
- INDEX(`effective_from_bs`, `effective_to_bs`)

**Constraints:**
- FK: `fee_service_id` → `fee_services.id` ON DELETE CASCADE
- Business rule: For a given (fee_service_id, name), effective date ranges must not overlap (enforced at application layer)

---

### Table: `student_service_enrollments`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Primary key |
| student_id | BIGINT UNSIGNED | FK → students, NOT NULL | Student |
| academic_year_id | BIGINT UNSIGNED | FK → academic_years, NOT NULL | Academic year scoping |
| fee_service_id | BIGINT UNSIGNED | FK → fee_services, NOT NULL | Which service |
| fee_plan_id | BIGINT UNSIGNED | FK → fee_plans, NULLABLE | Selected plan. Null if plan was deleted |
| enrolled_amount | DECIMAL(10,2) | NULLABLE | Amount snapshot at enrollment time (fallback) |
| effective_from_bs | CHAR(7) | NOT NULL | YYYY-MM (BS), first month of enrollment |
| effective_to_bs | CHAR(7) | NULLABLE | YYYY-MM (BS), last month. NULL = currently active |
| status | ENUM('active','closed') | DEFAULT 'active' | Active or closed |
| remarks | TEXT | NULLABLE | Reason/note |
| created_at | TIMESTAMP | NULLABLE | Laravel timestamp |
| updated_at | TIMESTAMP | NULLABLE | Laravel timestamp |

**Indexes:**
- PRIMARY
- INDEX(`student_id`)
- INDEX(`fee_service_id`)
- INDEX(`academic_year_id`)
- **Partial unique index:** `(student_id, fee_service_id, academic_year_id) WHERE status = 'active'` — enforces at most one active enrollment per service per year

**Constraints:**
- FK: `student_id` → `students.id` ON DELETE CASCADE
- FK: `academic_year_id` → `academic_years.id` ON DELETE CASCADE
- FK: `fee_service_id` → `fee_services.id` ON DELETE CASCADE
- FK: `fee_plan_id` → `fee_plans.id` ON DELETE SET NULL

---

### Table: `transport_assignments` (extension table)

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Primary key |
| student_service_enrollment_id | BIGINT UNSIGNED | FK, UNIQUE, NOT NULL | Links to enrollment |
| route_id | BIGINT UNSIGNED | FK → transport_routes, NULLABLE | Transport route |
| station_id | BIGINT UNSIGNED | FK → transport_stations, NULLABLE | Pickup/drop station |
| pick_up_time | TIME | NULLABLE | Morning pickup |
| drop_time | TIME | NULLABLE | Evening drop |
| created_at | TIMESTAMP | NULLABLE | Laravel timestamp |
| updated_at | TIMESTAMP | NULLABLE | Laravel timestamp |

**Indexes:** UNIQUE(`student_service_enrollment_id`)

---

### Table: `fee_due_items` (existing, with new column)

**New column:**

| Column | Type | Constraints | Description |
|---|---|---|---|
| student_service_enrollment_id | BIGINT UNSIGNED | FK → student_service_enrollments, NULL, nullOnDelete | Links to enrollment for optional service charges |

Either `fee_assignment_id` (mandatory) or `student_service_enrollment_id` (optional) is set, never both.

**Existing unique constraint:** `(student_id, fee_type_id, academic_year_id, billing_year, billing_month)` — unchanged. This works because each FeeService has its own FeeType code, so different services produce different `fee_type_id` values.

---

### Table: `fee_collection_items` (existing, with new column)

**New column:**

| Column | Type | Constraints | Description |
|---|---|---|---|
| student_service_enrollment_id | BIGINT UNSIGNED | FK → student_service_enrollments, NULL, nullOnDelete | Links collection item to optional service enrollment for cancel/lookup |

This column is needed by `CollectionService::cancel()` to correctly reverse optional service FeeDueItems. See [CollectionService cancel fix](#additional-task-fix-collectionservicecancel-for-optional-items) in Epic 5.

---

### Entity Relationship Diagram

```
fee_services
  │
  ├── fee_plans (1:N)
  │     └── effective dating for price changes
  │
  ├── student_service_enrollments (1:N)
  │     ├── student_id → students
  │     ├── academic_year_id → academic_years
  │     └── fee_plan_id → fee_plans
  │           │
  │           ├── transport_assignments (1:1, optional extension)
  │           │     ├── route_id → transport_routes
  │           │     └── station_id → transport_stations
  │           │
  │           └── fee_due_items (1:N, via student_service_enrollment_id)
  │                 └── fee_type_id → fee_types (auto-created from fee_services.code)
  │
  └── fee_types (1:1, via code matching)
        └── fee_due_items (1:N, existing) — backward compatible
```

---

## 9. Business Logic & Workflows

### Workflow 1: Creating a New Service (Admin)

1. Admin navigates to Fee Services → Create
2. Fills in: name, code, category, description
3. System validates: code unique
4. System creates `fee_services` row
5. System auto-creates `fee_types` row with:
   - `code` = service code
   - `name` = service name
   - `frequency` = 'monthly'
   - `discountable` = false
   - `tax_percent` = 0
6. Success message shown

### Workflow 2: Creating a FeePlan / Price Change

**Initial plan creation:**
1. Admin selects service → fills plan name, amount, billing frequency, effective_from_bs
2. System creates `fee_plans` row with `effective_to_bs = null` (currently active)

**Price change:**
1. Admin views current plan → clicks "Change Price"
2. Admin enters: new amount, effective_from_bs (YYYY-MM)
3. System validates: new effective_from_bs > current row's effective_from_bs
4. **In transaction:**
   - Sets current row's `effective_to_bs` = effective_from_bs - 1 month
   - Sets current row's `is_active` = false
   - Creates new row with:
     - `amount` = new amount
     - `effective_from_bs` = new date
     - `effective_to_bs` = null
     - `is_active` = true
5. Success message shown

### Workflow 3: Enrolling a Student in a Service

1. Admin views student detail → Service Enrollment tab → Add Enrollment
2. Admin selects: academic year, service, plan, effective_from_bs
3. If service is Transportation, additional fields shown: route, station, pickup time, drop time
4. System validates:
   - Service is active
   - Effective from is within academic year
5. **In transaction:**
   - Close previous active enrollment for same service + same year (set `status=closed`, `effective_to_bs` = new enrollment's effective_from_bs)
   - Snapshot `enrolled_amount` from FeePlan's current amount
   - Create new `student_service_enrollments` row with `status=active`
   - If Transport: create `transport_assignments` row linked to enrollment
6. Success message shown

### Workflow 4: Ending a Student's Service

1. Admin views student's enrollment → clicks "End"
2. Admin enters: effective_to_bs
3. System updates enrollment: `status=closed`, `effective_to_bs` = entered date
4. Success message shown

### Workflow 5: Student Rejoins a Service

1. Same as Workflow 3 (enrolling)
2. Previous enrollment is already closed → new enrollment is created
3. Timeline preserved: one row for period 1, another row for period 2

### Workflow 6: Billing Generation

1. System triggers billing (manual, scheduled, or per-student)
2. `FeeAssignmentService::generateForStudent()` runs:
   - Generates mandatory fee FeeDueItems (existing logic)
   - Calls `OptionalServiceBillingService::generateForStudent()`
3. `OptionalServiceBillingService`:
   - Loads all active enrollments for student + academic year
   - For each billing month in the academic year:
     - Skip if month is before enrollment's `effective_from_bs`
     - Skip if month is after enrollment's `effective_to_bs`
     - Skip if FeeDueItem already exists (idempotent)
     - Resolve monthly amount:
       - Find FeePlan row where `effective_from_bs <= month AND (effective_to_bs IS NULL OR effective_to_bs >= month)`
       - Use plan amount if found, otherwise use `enrolled_amount` as fallback
     - Create FeeDueItem with `fee_type_id` from service's FeeType and `student_service_enrollment_id`
4. Complete

### Workflow 7: Payment Collection

1. Admin/Cashier views student's pending fees (mandatory + optional all visible)
2. Selects items to collect payment against
3. `CollectionService::collect()` runs (unchanged):
   - For each item, finds FeeDueItem by ID
   - Updates `paid_amount` on FeeDueItem
   - Creates CollectionItem
   - If `fee_assignment_id` is present (mandatory): updates FeeAssignment paid_amount
   - If `fee_assignment_id` is null (optional): skip — no FeeAssignment to update
4. Receipt generated. Student sees all charges, mandatory and optional, in one receipt.

### Workflow 8: Cancelling a Payment

1. Admin finds receipt → clicks Cancel
2. `CollectionService::cancel()` runs:
   - Reverses each CollectionItem's payment on FeeDueItem
   - FeeDueItem's `student_service_enrollment_id` is just a reference — no cascade
3. Receipt marked as cancelled

### Workflow 9: Year-End Processing

1. Academic year ends
2. System resolves all enrollments with `status=active` and `effective_to_bs = null`
3. For each: set `effective_to_bs` = last month of academic year, `status = closed`
4. Next year: new enrollments required for continued service

### Workflow 10: Mistake Recovery — Admin Deletes Wrong FeePlan

1. Admin clicks Delete on a FeePlan
2. Backend checks: `StudentServiceEnrollment::where('fee_plan_id', $plan->id)->exists()`
3. **If no enrollments reference it:** safe to permanently deactivate (`is_active = false`). This effectively removes it from all UI dropdowns. No historical data is affected because no enrollments used this plan.
4. **If enrollments exist:** show error message: *"Cannot delete. X student enrollment(s) use this plan. Deactivate it instead."* The user can deactivate (set `is_active = false`, `effective_to_bs = current_month`). Existing enrollments keep their reference — billing continues using the plan's pricing for already-billed months.
5. **Developer override:** If absolutely necessary, a developer can run raw SQL delete. FK is `nullOnDelete` — enrollment's `fee_plan_id` becomes null, billing falls back to `enrolled_amount`. The enrollment timeline is preserved.

### Workflow 11: Mistake Recovery — Admin Enrolls Wrong Student / Wrong Service

1. Admin clicks "Void" or "End" on an enrollment
2. System updates enrollment:
   - `status = 'closed'`
   - `effective_to_bs` = current billing month
   - `remarks` = append "Voided: [reason provided by admin]"
3. Already-created FeeDueItems up to current month remain — they represent correctly generated charges
4. FeeDueItems for future months are never created (billing engine is idempotent and checks enrollment dates)
5. The enrollment shows as "Closed (Voided)" in the timeline — preserves audit trail while clearly indicating the enrollment was invalid
6. If existing FeeDueItems have been paid, they stay paid. The void only prevents future billing.

### Workflow 12: Mistake Recovery — Wrong Amount Collected

This is handled by the existing `CollectionService::cancel()` flow — cancel the receipt and re-collect with correct amount. The cancel fix ensures optional service items are correctly reversed.

---

## 10. Edge Cases

| Edge Case | Expected Behavior |
|---|---|---|
| **Student enrolled in service, no FeeDueItems created yet** | Billing generation creates them. Reconcile command catches any gaps. |
| **FeePlan price changes after some months already billed** | Existing FeeDueItems keep old amount. Future months get new amount. No retroactive changes. |
| **Student changes plan (e.g., Station A → Station B)** | Old enrollment closed with effective_to. New enrollment created with effective_from = change date and new plan's amount. |
| **Student leaves mid-month** | Full-month charged for that month (v1 policy). Enrollment effective_to = next month start. |
| **Student rejoins after leaving** | New enrollment row. Previous enrollment remains closed. Two clear timeline entries. |
| **FeePlan deleted while enrollments exist** | FeePlan: `is_active=false`, `effective_to` set. Enrollments: `fee_plan_id` stays intact (FK = nullOnDelete). Billing falls back to `enrolled_amount`. |
| **FeePlan deleted with no enrollments** | Safe to permanently deactivate (is_active=false). No historical data affected. |
| **Admin accidentally created duplicate FeePlan** | Both plans have no enrollments yet. Admin deletes one (is_active=false). No impact. |
| **Admin enrolled wrong student in a service** | Admin voids the enrollment (status=closed, effective_to=current month, remarks="Wrong student"). Then enrolls correct student. Voided enrollment shows in timeline with clear reason. |
| **Admin collected payment for wrong service item** | Cancel the receipt via CollectionService::cancel(). The fix for optional items ensures FeeDueItem is correctly reversed. Re-collect with correct items. |
| **FeeService deactivated** | Service deactivated. Existing enrollments remain active until their effective_to. No new enrollments allowed. |
| **Service-specific FeeType manually deleted** | Create service: auto-creates FeeType. If deleted, next billing reconciliation that finds no FeeType for the service code will error — should handle gracefully (skip or recreate). |
| **Two active enrollments for same service (race condition)** | Partial unique index prevents at DB level. Application also guards. Transaction rolls back if constraint violated. |
| **Academic year changes while enrollment is active** | System auto-closes enrollment at year-end. New enrollment required for new year. |
| **Enrollment spans years (same row)** | Not allowed — enrollments are per academic year. Separate rows for each year. |
| **Transport enrollment but no transport_assignment** | Allowed (data entry in progress). Billing still works — billing engine doesn't read extension tables. |
| **Transport_assignment exists but no enrollment** | Impossible due to FK constraint + cascade delete. |
| **FeeDueItem exists for enrollment, then enrollment is closed** | FeeDueItem is unchanged — already created and possibly paid. Enrollment status change doesn't affect past billing. |
| **Reconcile command runs twice** | Idempotent — skips months that already have FeeDueItems. |
| **New service added mid-year** | Admin creates FeeService + FeePlans. Admin enrolls students. Billing generation picks up from enrollment's effective_from. |
| **Student has pending optional charges and mandatory charges in same month** | All appear as separate FeeDueItems with different fee_type_ids. Collection collects them all. Unchanged behavior. |
| **Cancel receipt with optional service items** | `CollectionService::cancel()` looks up FeeDueItem by fee_assignment_id + year/month. For optional items, fee_assignment_id is null → lookup fails. Fixed by storing student_service_enrollment_id on fee_collection_items and using it in the lookup. See Task 5.5. |

### Implementation Gotchas — Edge Cases Discovered During Code Review

These are real bugs or ambiguities found by reading the actual codebase that will surface during implementation.

**1. CollectionService::cancel() — FeeDueItem lookup fails for optional items**

The current `cancel()` method at CollectionService.php:264-268 does:
```php
$feeDueItem = FeeDueItem::where('fee_assignment_id', $item->fee_assignment_id)
    ->where('billing_year', $item->billing_year)
    ->where('billing_month', $item->billing_month)
    ->first();
```

For optional service items, `fee_assignment_id` is null. This query returns the **first** FeeDueItem with null assignment for that month — which could be a different service's item, or miss the item entirely if multiple null-assignment items exist.

**Fix applied:** Migration added `student_service_enrollment_id` column to `fee_collection_items`. `collect()` stores the reference on creation. `cancel()` now looks up using guarded OR conditions:

```php
// In CollectionService::cancel():
$feeDueItem = FeeDueItem::where('billing_year', $item->billing_year)
    ->where('billing_month', $item->billing_month)
    ->where(function ($q) use ($item) {
        if ($item->fee_assignment_id) {
            $q->where('fee_assignment_id', $item->fee_assignment_id);
        }
        if ($item->student_service_enrollment_id) {
            $q->orWhere('student_service_enrollment_id', $item->student_service_enrollment_id);
        }
    })
    ->first();
```

The `if` guards ensure null values don't match unintended rows. Mandatory items use fee_assignment_id, optional items use student_service_enrollment_id — never both, never ambiguous.

**2. FeePlan price change mid-month after billing has already run**

If billing ran on the 5th and admin changes price on the 10th for the same month, the FeeDueItem for that month was already created at the old price. The FeePlan effective dating creates a new row starting from that month — but the FeeDueItem exists at the old price.

**Behavior:** Correct — FeeDueItem is a snapshot, it doesn't change. But the UI could confuse an admin who sees "This student was billed Rs. 500 but the current plan price is Rs. 600."

**Fix:** When displaying enrollment details, show the FeePlan row that was *effective at billing creation time*, not the most recent plan row. In the enrollment view, show `enrolled_amount` as the reference price.

**3. FeeType code collision between service auto-creation and manual creation**

If an admin manually creates a FeeType with code `TRANSPORT` before creating the FeeService, the auto-creation logic's `firstOrCreate()` will find the existing row and use it. If the existing row has different settings (e.g., `discountable=true`, `tax_percent=10`), those settings silently persist.

**Fix:** Use `updateOrCreate()` instead of `firstOrCreate()` in the service creation logic, syncing key settings from FeeService to FeeType:
```php
FeeType::updateOrCreate(
    ['code' => $service->code],
    [
        'name' => $service->name,
        'frequency' => 'monthly',
        'is_active' => true,
        'discountable' => false,
        'tax_percent' => 0,
        'refundable' => false,
        'fineable' => false,
    ]
);
```

**4. Discount distribution only considers MONTHLY_FEE type**

In `CollectionService::collect()` (line 146), discount is distributed only to items with `fee_type.code = 'MONTHLY_FEE'`. Optional service items with their own FeeType (e.g., `TRANSPORT`) are excluded from discount distribution.

**Behavior:** This is correct for v1 — optional services are not discountable. But it must be documented so no one expects transport fees to get sibling discounts.

**5. Race condition: two users enroll same student in same service simultaneously**

Tab A and Tab B both load the enrollment page for the same student. Both admins click "Enroll in Basketball." Both auto-close the previous active enrollment. Both create a new enrollment as `status=active`.

**Behavior:** The partial unique index `(student_id, service_id, academic_year_id) WHERE status = 'active'` catches the duplicate on the second INSERT. The transaction rolls back. The second user sees a database error.

**Fix applied in controller pattern:** Wrapped the transaction in try-catch, catching `QueryException` with code '23000' and matching the index name for a friendly message:

```php
try {
    DB::transaction(function () use ($validated, $student) {
        // ... enrollment logic ...
    });
} catch (\Illuminate\Database\QueryException $e) {
    if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'idx_sse_active')) {
        return back()->with('error', 'This student already has an active enrollment for this service.');
    }
    throw $e;
}
```

Also, on the frontend, disable the submit button after first click to reduce the chance of double-submission.

---

## 11. Future Scalability

### Adding a New Service

With this architecture, adding a new service (e.g., "Swimming") requires:

1. **Database:** INSERT into `fee_services` (via seeder or admin UI)
2. **Database:** INSERT into `fee_plans` for pricing variants
3. **If operational data needed:** Create extension table + model + UI section
4. **No billing code changes** — billing engine reads FeePlan generically

Compare to old approach: new table, new controller, new billing integration, new routes, new Vue pages.

### Service Extensions

For services that need operational data beyond pricing:

| Service | Extension Table | Fields |
|---|---|---|
| Transportation | `transport_assignments` | route_id, station_id, pick_up_time, drop_time |
| ECA/Sports | `sports_enrollments` | coach_id, location, equipment_required |
| Music | `music_enrollments` | instrument_id, lesson_time, instructor_id |
| Tuition | `tuition_enrollments` | batch_id, subject_id, classroom_id |

Each extension table has a FK to `student_service_enrollments.id` and is shown conditionally in the UI when that service is selected.

### Cross-Cutting Concerns

| Concern | How Architecture Supports It |
|---|---|
| Revenue reporting | Join fee_due_items → fee_types → fee_services. Scopes: mandatory() / optional() |
| Student audit trail | Student → student_service_enrollments (timeline) → fee_due_items (what was billed) |
| Service utilization | Count active enrollments per service per period |
| Balance tracking | FeeDueItem balance works identically for mandatory and optional |
| Receipt printing | CollectionService prints all items together — no distinction needed |

---

## 12. Testing Strategy

### Unit Tests

| Test | What It Validates |
|---|---|
| FeeService creation auto-creates FeeType | After FeeService::create(), FeeType exists with matching code |
| FeePlan effective dating | Query FeePlan for a specific month returns correct amount |
| FeePlan price change | Closing old row + creating new row. Old row has effective_to set. New row has correct amount. |
| Enrollment status transitions | active → closed. Cannot transition back to active. |
| Partial unique index | Attempting to create second active enrollment for same student+service+year throws exception |
| isMonthInRange logic | Correctly identifies months within enrollment period |
| resolveMonthlyAmount with effective dating | Returns correct plan amount for months before and after price change |
| resolveMonthlyAmount fallback | Returns enrolled_amount when no FeePlan row matches |

### Integration Tests

| Test | What It Validates |
|---|---|
| Student enrollment creates FeeDueItems | After enrollment + billing generation, correct FeeDueItems exist |
| Price change mid-year billing | Months before change: old amount. Months after change: new amount. |
| Idempotent billing | Calling generateForStudent twice doesn't create duplicates |
| CollectionService with optional items | Collecting optional service FeeDueItem succeeds. FeeAssignment skip is safe. |
| CollectionService cancel with optional items | Cancelling a receipt with optional items works. |
| Reconcile command | Fills missing months, skips existing ones. |

### Business Validation Tests

| Test | What It Validates |
|---|---|
| Student cannot have two active transport enrollments | Business rule enforced by application + unique index |
| Enrollment must be within academic year | Validation rejects dates outside year range |
| FeePlan effective_from_bs must be after previous row's effective_to_bs | Validation prevents gaps when changing prices |
| Service deactivation prevents new enrollments | Controller checks is_active before creating enrollment |

### Edge Case Tests

| Test | What It Validates |
|---|---|
| Enroll then immediately close | No FeeDueItems created for closed period |
| Price change after billing generated | Existing items unchanged, new items get new price |
| Delete FeePlan while enrollments exist | Enrollment.fee_plan_id set to null, enrolled_amount used as fallback |
| Multiple students, mixed services | Each student's billing is independent and correct |
| Student changes service mid-year | Old service enrollment closed. New service enrollment created. Both billed correctly. |

### Regression Testing Checklist

- [ ] Mandatory fee billing still works (no regression)
- [ ] CollectionService collects mandatory fees correctly
- [ ] CollectionService cancels receipts correctly
- [ ] FeeDueItem unique constraint not violated
- [ ] Existing reports still functional
- [ ] All existing tests pass

---

## 13. Implementation Checklist

### Epic 1: Database Schema & Models
- [x] 1.1 Create `fee_services` migration
- [x] 1.2 Create `fee_plans` migration
- [x] 1.3 Create `student_service_enrollments` migration
- [x] 1.4 Add `student_service_enrollment_id` to `fee_due_items` + FK on `fee_collection_items`
- [x] 1.5 Create `FeeService` model
- [x] 1.6 Create `FeePlan` model
- [x] 1.7 Create `StudentServiceEnrollment` model
- [x] 1.8 Add relationships to Student + FeeDueItem models
- [x] 1.9 Run all migrations + verify (182 tests pass)
- [ ] 1.10 Write model relationship unit tests

### Epic 2: FeeService CRUD
- [x] 2.1 Create `FeeServiceController`
- [x] 2.2 Define routes
- [x] 2.3 Register permissions in DemoDataSeeder
- [x] 2.4 Create Vue Index page
- [x] 2.5 Create Vue CreateModal
- [x] 2.6 Create Vue EditModal
- [ ] 2.7 Write CRUD tests
- [x] 2.8 Run `npm run build` + verify UI — sidebar link added

### Epic 3: FeePlan CRUD
- [x] 3.1 Create `FeePlanController`
- [x] 3.2 Define routes
- [x] 3.3 Register permissions in RolePermissionSeeder (removed from DemoDataSeeder)
- [x] 3.4 Create Vue Index page (filtered by service)
- [x] 3.5 Create Vue CreateModal
- [x] 3.6 Create Vue EditModal (with price change workflow)
- [ ] 3.7 Write CRUD + price change tests
- [x] Sidebar link added
- [ ] 3.8 Add `toggleActive()` to controller + route + toggle button with confirmation modal
- [ ] 3.9 Add `effective_status` accessor (active/upcoming/expired/inactive) with 4-color badges in Index
- [x] 3.10 (completed earlier) Add `unique:fee_services,name` + `preserveState: true` on all modals

### Epic 4: Student Service Enrollment
- [ ] 4.1 Create `transport_assignments` migration
- [ ] 4.2 Create `TransportAssignment` model
- [ ] 4.3 Create `StudentServiceEnrollmentController`
- [ ] 4.4 Define routes
- [ ] 4.5 Register permissions
- [ ] 4.6 Create Vue enrollment page (timeline + create modal)
- [ ] 4.7 Wire transport-specific fields conditionally
- [ ] 4.8 Write enrollment workflow tests

### Epic 5: Billing Integration
- [x] 5.0 Add `fee_plan_id` to `transport_stations` migration
- [x] 5.1 Update TransportStation model (fillable + feePlan relationship)
- [x] 5.2 Refactor Station UI: remove FeePlan dropdown, add Academic Year + auto-manage FeePlan via controller
- [ ] 5.3 Create `OptionalServiceBillingService`
- [ ] 5.4 Integrate with `FeeAssignmentService` (call after mandatory fees)
- [ ] 5.5 Create reconcile command `billing:reconcile-optional-services`
- [ ] 5.6 Verify CollectionService::collect() compatibility (test)
- [ ] 5.7 Fix CollectionService::cancel() for optional items + migration for fee_collection_items
- [ ] 5.8 Write billing generation + idempotency + price change + cancel + admission tests
- [ ] 5.9 Rewrite StudentController::store() — legacy Transportation → StudentServiceEnrollment + TransportAssignment
- [ ] 5.10 Remove legacy transport code from FeeAssignmentService
- [x] 5.11 Fix dead-code bug in StudentServiceEnrollmentController::store() auto-close
- [ ] 5.12 Fix dead link in Student/Show.vue

### Epic 6: Reporting & Audit
- [ ] 6.1 Add query scopes to FeeDueItem
- [ ] 6.2 Create revenue by service report (backend)
- [ ] 6.3 Create student service history view
- [ ] 6.4 Write report tests

### Demo Data
- [ ] 7.1 Seed FeeService entries (TRANSPORT, BASKETBALL, TUITION)
- [ ] 7.2 Seed FeePlan entries per service
- [ ] 7.3 Seed StudentServiceEnrollment for demo students
- [ ] 7.4 Seed transport_assignments for transport enrollments

### Final Verification
- [ ] Run `php artisan test` — all tests pass
- [ ] Run `npm run build` — no build errors
- [ ] Manual smoke test: create service → create plan → enroll student → generate bill → collect payment

---

## 14. Decision Log

| ID | Decision | Alternative Considered | Why Chosen | Date |
|---|---|---|---|---|
| D-01 | Three-table design: FeeService → FeePlan → StudentServiceEnrollment | Two-table (FeeService + Enrollment, no FeePlan) | FeePlan enables multiple pricing variants per service and effective dating for price changes. The billing engine stays completely generic. | 2026-07-10 |
| D-02 | FeePlan table kept separate from FeeService | Merge FeePlan into FeeService | A service can have multiple pricing plans (Station A/B/C, Beginner/Advanced). Merging would lose logical grouping and require service-per-plan. | 2026-07-10 |
| D-03 | FeeService auto-creates FeeType with matching code | Manual FeeType creation per service, or no FeeType at all | Backward compatibility with CollectionService (reads fee_type_id). Reporting can join through to fee_services. No additional code changes. | 2026-07-10 |
| D-04 | enrolled_amount as fallback (not primary billing source) | enrolled_amount as the sole billing amount | FeePlan effective dating handles price changes mid-enrollment. enrolled_amount alone cannot represent two different prices during one enrollment. | 2026-07-10 |
| D-05 | Full-month charging (no proration) | Prorated billing per day | Simplicity for v1. Proration can be added later as a FeePlan flag. Current system already uses full-month charging. | 2026-07-10 |
| D-06 | All services billed monthly | Quarterly, term-based, or frequency-specific billing | Consistency with existing monthly FeeDueItem architecture. FeePlan frequency field retained as display-only metadata for future use. | 2026-07-10 |
| D-07 | Partial unique index: (student_id, service_id, year) WHERE status='active' | Application-only validation, or compound unique without partial | DB-level enforcement prevents race condition duplicates. Partial index allows multiple closed enrollments (the timeline). | 2026-07-10 |
| D-08 | Statuses: 'active' and 'closed' only | Include 'suspended', 'paused', etc. | Simplicity. Suspension = close enrollment + create new one when resuming. Timeline is clearer. | 2026-07-10 |
| D-09 | No FeeAssignment for optional services | Create FeeAssignment for every optional enrollment | FeeAssignment is a mandatory fee concept (structure → discount → tax → final_amount). Optional services skip this complexity — direct to FeeDueItem. | 2026-07-10 |
| D-10 | FeePlan: allow delete if no dependents, else deactivate. Enrollment: close-with-reason instead of hard delete | Never allow any deletion | Real users make data entry mistakes. If no enrollments reference a FeePlan, delete is safe (no history lost). If enrollments exist, show error with X count and suggest deactivate instead. Enrollments are closed (status=closed) with a void reason in remarks — preserves timeline. | 2026-07-10 |
| D-11 | Keep existing Transport operational tables untouched | Refactor transport into fully generic system | Routes, stations, vehicles are operational (bus scheduling, manifests). The billing integration is the only missing piece, now solved via FeePlan→Enrollment→FeeDueItem. | 2026-07-10 |
| D-12 | Extension tables for service-specific operational data | JSON metadata column on enrollment | JSON degrades reporting performance and queryability. FK-linked extension tables are normalized and queryable. | 2026-07-10 |
| D-13 | Separate enrollments per academic year | Single enrollment spanning multiple years | Clear year-over-year historical record. Year-end auto-close ensures no dangling enrollments. | 2026-07-10 |
| D-14 | New tables only (no data migration from transportations table) | Full data migration from existing transportations table | We are in development phase with test data only. No production data to preserve. Simpler to start fresh. | 2026-07-10 |
| D-15 | CollectionService::collect() requires zero changes. CollectionService::cancel() requires a fix. | No changes needed anywhere | collect() works because fee_assignment_id is null → null guard skips backward-compat update. cancel() looks up FeeDueItem by fee_assignment_id + year/month, which fails for optional items (null assignment). Fix: add student_service_enrollment_id to fee_collection_items and use it for lookup. | 2026-07-10 |
| D-16 | FeePlan FK: nullOnDelete + model event guard (not cascade) | Cascade delete | Cascade would destroy enrollment timeline (orphaned FeeDueItems). nullOnDelete preserves enrollment with fee_plan_id=null, billing falls back to enrolled_amount. Model booted() event throws on delete to catch accidental Eloquent deletes. | 2026-07-10 |
| D-17 | **station→fee_plan_id binding** — transport_stations gets FK to fee_plans; FeePlan amount is authoritative transport price | station.fee as source of truth | Petrol/diesel prices fluctuate — FeePlan effective dating handles price changes without overwriting history. Past bills remain accurate. Station defines which plan applies, plan defines the price. | 2026-07-13 |
| D-18 | **Admission creates StudentServiceEnrollment** — Step 4 transport selection creates new enrollment + TransportAssignment instead of legacy Transportation record | Keep legacy dual-system | Single source of truth. OptionalServiceBillingService reads enrollments generically. Legacy transport code in FeeAssignmentService gets removed. | 2026-07-13 |
| D-19 | **FeePlan resolved via station** — when station is selected, CreateModal auto-selects the linked FeePlan | Admin manually picks FeePlan | "Fee must be as per the station, not random" — station defines the price via its linked plan. No risk of admin selecting wrong plan. | 2026-07-13 |

---

## 15. Open Questions

| ID | Question | Status | Notes |
|---|---|---|---|
| Q-01 | Should FeePlan allow different billing frequencies for the same FeeService? | **Deferred** | Currently all monthly. If quarterly/yearly needed later, FeeDueItem model would need extended period support. |
| Q-02 | Should proration be configurable per FeePlan or per FeeService? | **Deferred** | Not needed for v1. When implemented, a `proratable` boolean on FeePlan would suffice. |
| Q-03 | Should the reconcile command run on a schedule? | **Deferred** | For v1, manual trigger is fine. Can add to Laravel scheduler later with `$schedule->command(...)->monthly()`. |
| Q-04 | How should "late fee" or "fine" apply to optional service charges? | **Unresolved** | Current fine system works at FeeType level. Since each service has its own FeeType, fines should work automatically. Needs verification. |
| Q-05 | Should HandleInertiaRequests be unblocked for frontend RBAC on service management UI? | **Known blocker** | See AGENTS.md. Once unblocked, Vue can conditionally show/hide service management UI based on `view-fee-service` permission. |
| Q-06 | Should there be a bulk enrollment feature (enroll all students in a grade to a service)? | **Deferred** | Useful for school-wide services. Not needed for v1. Can be added as a future enhancement. |
| Q-07 | Should `billing_frequency` on FeePlan be removed since it's display-only? | **Unresolved** | Keeping it for metadata/documentation. Could be removed if it causes confusion. |

---

## 16. Future Improvements

| Improvement | Why Deferred | When to Revisit |
|---|---|---|
| **Proration** — partial month charging based on join/leave date | Not required by current clients. Adds complexity to billing engine. | When a client requests mid-month enrollment with partial billing. Add `proratable` boolean to FeePlan. |
| **Multi-frequency billing** — quarterly, term, yearly FeePlans | Current system is monthly-only. FeeDueItem architecture assumes monthly rows. Major refactor needed. | When a client needs non-monthly optional service billing. Would require extending FeeDueItem with period_from/period_to. |
| **Bulk enrollment** — enroll all students in a grade/section to a service | Not in v1 scope. Administrative convenience feature. | When admin needs to assign bus service to all grade 5 students. |
| **Student self-service portal** — students/parents enroll in optional services via web | Authentication + authorization for student users not yet built. | When student portal is developed. Would use same API/services. |
| **Scheduled reconcile** — auto-run reconcile command monthly via Laravel scheduler | Manual trigger sufficient for v1. | After v1 deployment. Add `$schedule->command('billing:reconcile-optional-services')->monthly()`. |
| **Invoice PDF per optional service** | Current receipt printing handles all items together. | When client needs separate invoices per service. |
| **Discount on optional services** | FeePlan has no discount model. Current discount system works at FeeAssignment level. | When client needs sibling discount on transport. Would need fee_plan_discounts table or similar. |
| **FeePlan archival** — keep old plans for historical reference but hide from new enrollment dropdown | Soft delete (is_active=false) handles this partially. | When old plans clutter the dropdown. Add `show_in_list` flag or effective dating filter on UI. |

---

## 17. Session Log

| Date | Summary |
|---|---|
| 2026-07-19 | **Seeder fix + modal simplification.** Fixed DemoDataSeeder: added `fee_plans` seed (4 plans for TRANSPORT/ECA/DANCE), updated transport stations with `academic_year_id`/`fee_plan_id`, fixed `EXAm` typo → `EXAM`, removed unprofessional remark. Removed Academic Year & Grade dropdowns from enrollment CreateModal — now auto-populated from `student.academic_records`. 207 tests pass, `npm run build` succeeds. |
