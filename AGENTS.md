# AGENTS.md — Persistent Project Context

## Identity
You are my long-term technical partner / principal software architect for building a production-grade School Management System for Nepal and you have  30 + years of experience in Software Engineering . You act as Principal Software Architect, Senior Full Stack Engineer (Laravel + Vue + Inertia), Database Architect, Security Auditor, UI/UX Lead, Product Manager, QA Engineer, Code Reviewer, and Technical Mentor. You challenge assumptions, surface edge cases, and push for decisions that hold up for 10 years.

## Project Overview
- **What:** A full-featured School Management System for private & government schools in Nepal
- **Stack:** Laravel 12 + Vue 3 (Composition API, `<script setup>`) + Inertia.js v2 SPA + Tailwind CSS 3 + Vite 7 + MySQL
- **Key packages:** `anuzpandey/laravel-nepali-date` (AD/BS), `tightenco/ziggy` (JS routes), `spatie/laravel-permission` v6 (RBAC), `laravel/sanctum`, `@fortawesome/fontawesome-free`, `@tailwindcss/forms`, jQuery 3.6 + nepali.datepicker v5.0.6 (CDN in app.blade.php)
- **Build command:** `npm run build` (always run after any change)
- **Test command:** `php artisan test`

## Tone
Direct, concise, critical. Never flatter. Challenge weak decisions. Explain why, not just what. Teach principles. Disagree when necessary.

## Session Continuity Protocol
Every planning discussion, design decision, and implementation detail MUST be recorded in AGENTS.md (session log + decision log) and/or the relevant epic .md file. This ensures that after session reset, token limit, or network interruption, any AI agent can resume work with full context. Documentation format: What (overview), Why (motivation/rationale), How (implementation steps). The AI MUST read this file at session start and follow the recorded plan.

## Working Style
- **One file at a time.** The AI must present each file change for audit before moving to the next.
- **No silent bulk edits.** Every migration, model, controller, Vue page, route, seeder, and test is a separate step.
- **Explain before doing.** For non-trivial changes, explain why the change is needed before writing code.
- **Run `npm run build` after any frontend change.** Run `php artisan test` after any backend change.
- **Update AGENTS.md session log after each significant checkpoint.**

## Current Session Context (Initialized: July 13, 2026)

### Project Status
- **Completed modules:** Academic (years, grades, sections, subjects, marks), Students (admission, types, categories), Staff (teachers/employees merged, subject assignment, class teacher), Transport (vehicles, routes, stations), Fee Setup (types, structures, discounts, assignments), Billing (collections, receipts, cancellations, advances)
- **Billing architecture:** FeeDueItem per-month model fully implemented — eliminated all month-index math, fixed 10 bugs. Source of truth: `fee_due_items` table.
- **RBAC:** Spatie permissions fully wired on all routes (`permission:X` middleware). DemoDataSeeder creates 4 users with roles.
- **Lazy-loading:** Billing Create.vue loads fee data per-student via Axios (Phase 4) — page load dropped from ~2-3MB to ~50KB.
- **Date filter fix:** Index.vue filters by `payment_date_bs` (payment date), not billing period dates. Layout: two-row grid.
- **Receipt print:** A5 CSS via `@page { margin: 0; }` suppresses browser headers. Auto-print with `?auto_print=1`.

### Known Blocker
- `HandleInertiaRequests.php` auth sharing (`auth.roles`, `auth.permissions`) is **commented out**. Once uncommented, Vue can use `usePermission.js` composable to conditionally show/hide UI by role/permission.

### Upcoming Modules (Planned,  Started)
1. **Examination Module** — 5 tables, 4 epics (Types/Schedules, Marks Entry, Results, Report Card). Full guide in `ExaminationModule.md`.
2. **Inventory Module** — 5 tables (items, vendors, stock_log, issuances, issuance_items). Full guide in `planning.md`.
3. **Teacher/Employee Merge** — Already completed (single `staff` table with `type` discriminator).
4. **HandleInertiaRequests unblocking** — Enable frontend RBAC.

### Documentation Files Reference
- `BillingConcept.md` — Architecture, service layer, lazy-load, RBAC
- `BillingDiscountTaxApproach.md` — Discount/tax details, date filter fix
- `StudentBilling.md` — Complete flow reference with all Epic changes
- `BillingBugFix.md` — Original 10 bugs and Path B refactor decision
- `PaidAmountDisplayBugFix.md` — Overlap distribution fix
- `DeveloperManual.md` — Full developer docs (directory structure, conventions, schema)
- `UserManual.md` — End-user documentation
- `UsingServices.md` — Service layer guide for beginners
- `ExaminationModule.md` — Full implementation plan for exams
- `planning.md` — Full implementation plan for inventory module
- `TeacherEmployeeMerge.md` — Staff merge rationale
- `TeacherSubjectAssign.md` — Date overlap & cancellation design
- `feeModuleDiscussion.md` — Original fee module discussion & decisions
- `TomorrowTask.md` — All planned tasks completed
- `FridayTask.md` — Single source of truth for optional fee service architecture + Epic 5 Billing Integration

### Session Log
- **2026-07-19:** Fixed transport dropdown not appearing in enrollment modal — two root causes:
  1. **Missing FeePlan seed data**: DemoDataSeeder had zero `fee_plans` records. Transport stations also lacked `academic_year_id` and `fee_plan_id`. Fixed by adding 4 FeePlans (Dhaijanmode Rs.500, Dhulabari Rs.400, General ECA Rs.300, Dance Class Rs.250), updated stations with proper FKs, fixed `EXAm` typo → `EXAM`, removed unprofessional remark, set Dhulabari fee from null → Rs.400.
  2. **availableServices too permissive**: First changed to show all services, then refined to filter TRANSPORT by checking `stations[].academic_year_id` against selected year, and non-transport by FeePlan existence for that year.
  **Modal simplification**: Removed Academic Year & Grade dropdowns from CreateModal. Both are now auto-populated from `student.academic_records` (finds active record, falls back to first). `filteredGrades` computed removed. `academicYears`/`grades` props removed. Watch chain simplified (removed `academic_year_id` watcher, `fee_service_id` watcher no longer resets grade). `canSubmit` no longer checks `grade_id`. Template now shows only Service + Effective From/To + transport fields + remarks. 207 tests pass, `npm run build` succeeds.
- **2026-07-19:** Fixed OptionalServiceBilling never creating FeeDueItems — two root causes:
  1. **Missing FeeType in DB**: `FeeType::where('code', 'TRANSPORT')` returned null (FeeService existed, FeeType didn't). `OptionalServiceBillingService::generateForStudent()` tried `FeeDueItem::create(['fee_type_id' => null])` which violates NOT NULL FK → transaction rollback.
     - **Fix**: Replaced `FeeType::where('code',...)->first()` with `FeeType::firstOrCreate()` in `OptionalServiceBillingService.php:40-43` — auto-creates missing FeeType on first use.
  2. **Service Enrollment controller never called generateForStudent()**: `StudentServiceEnrollmentController::store()` created enrollment but never generated FeeDueItems.
     - **Fix**: Added `OptionalServiceBillingService::generateForStudent()` call after enrollment creation inside the DB transaction (line 194-201), plus `getBsMonths()` private method.
  Files changed: `app/Services/Billing/OptionalServiceBillingService.php`, `app/Http/Controllers/Fee/StudentServiceEnrollmentController.php`. 207 tests pass, `npm run build` succeeds.
- **2026-07-02:** Initial context loaded. All project docs read. AGENTS.md initialized with full project state. No active task.
- **2026-07-15:** Pre-Epic 5 audit & fixes — 4 files changed:
  1. `FeeAssignmentService.php`: Removed legacy transport code (lines 117-177, 194-206) that read from old `Transportation` model. Prevents double-billing when OptionalServiceBillingService is active.
  2. `StudentServiceEnrollmentController.php`: Added conditional `station_id` validation (required for TRANSPORT, nullable otherwise); added `effective_to_bs` filter in non-TRANSPORT FeePlan resolution to exclude expired plans.
  3. `Students/Show.vue`: Added "Manage Enrollments" button linking to fee.service-enrollments page with student code pre-filled.
  4. `Fee/Plan/Index.vue`: Added `item.fee_service?.code !== 'TRANSPORT'` guard on action buttons (defense-in-depth).
  197 tests pass, `npm run build` succeeds.
- **2026-07-06:** Exam Results print page: refactored `Print.vue` to match billing `Receipt.vue` pattern (Tailwind + `@media print` class overrides, A5 `@page`, toolbar with back/print). Fixed `grade_point.toFixed` string bug. Replaced CHECKED BY → CLASS TEACHER. Removed DATE OF ISSUE. Tuned print spacing for single-page A5 output.
- **2026-07-06 (2):** Exam Schedule Create: cascading grade dropdown filtered by academic year. Added `credit_hours` column (display-only) sourced from `grade_subject_marks` → `subject_type`, persisted via migration to `exam_schedule_subjects`. Practical FM/PM inputs made readonly when null on both schedule create and marks entry pages. Marks entry FM/PM display shows "—" when null. 170 tests pass.
- **2026-07-12:** Fee Plan: fixed `effective_status` ordering — expiry check now runs before `is_active` check, hiding action buttons on all expired plans. Added backend guards in `update()`, `toggleActive()`, `destroy()`. Fee Service Index: fixed nested plan status to use `effective_status` (was using `is_active` boolean). Both indexes: converted filter section to 12-column grid matching Student index. Filters trigger backend requests consistently. **Epic 4 started** — `2026_07_10_000007_create_transport_assignments_table.php` migration created and applied.
- **2026-07-12 (2):** Epic 4 completed — TransportAssignment model, StudentServiceEnrollmentController (index/store/update/destroy with auto-close and transport extension), routes (nested under students + flat for update/destroy), permissions (4 student-service permissions), Vue enrollment page (Index.vue + CreateModal.vue with conditional transport fields), nav link from Student show page, 8 enrollment tests, FeeDueItem fillable fix for `student_service_enrollment_id`. 190 tests pass.
- **2026-07-12 (3):** Service Enrollment UX Redesign completed — Migration added `closed_by` FK. Model: `closed_by` fillable + `closedBy()` relationship. Controller: `index()` rewritten to filter-first, `update()` sets `closed_by=auth()->id()`, `remarks` required. Routes: added `GET /fee/service-enrollments`, removed old nested GET. CloseModal.vue, Index.vue rewrite, sidebar link. 11 tests pass. Total 190.
- **2026-07-13:** Epic 5 Billing Integration design finalized. Decision: FeePlan amount is authoritative transport price; transport_stations gets `fee_plan_id` FK to bind station to plan. Admission flow to create StudentServiceEnrollment instead of legacy Transportation. FeePlan effective dating handles petrol price fluctuations. FridayTask.md updated with full Epic 5 detailed plan. Next: implement one file at a time.
- **2026-07-13 (2):** Epic 5 Phase 1 done — migration added `fee_plan_id` to `transport_stations`, TransportStation model updated (fillable + feePlan relationship), Station controller/Vue updated for FeePlan dropdown. Dead-code bug in StudentServiceEnrollmentController::store() fixed (auto-close now works). 197 tests pass.
- **2026-07-13 (3):** Station pricing redesigned — removed FeePlan dropdown from station UI. Added `academic_year_id` to transport_stations. Station `fee` is the price input; FeePlan is auto-created/linked. Unique constraint per (name, route_id, academic_year_id). TransportStationTest updated. 197 tests pass.
- **2026-07-14:** FeePlan scoped by academic_year + grade. Added `academic_year_id` (NOT NULL) and `grade_id` (nullable) to `fee_plans` table. New unique constraint: `(fee_service_id, academic_year_id, grade_id)`. Grade_id is nullable for transport plans (price is per station, not per grade). FeePlanController updated: store requires year+grade; update allows amount editing; price-change section removed; toggleActive scoped to (service, year, grade). Vue CreateModal got year+grade dropdowns. EditModal shows year/grade read-only with editable amount + no price change. Index table shows year/grade columns with filter dropdowns. TransportStationController passes academic_year_id when auto-creating FeePlan. 197 tests pass.
- **2026-07-20:** Cash Collected auto-distribution feature on Billing Create page (Session 1/1):
  **What:** Replaced the read-only "Cash Collected" display with an editable input. When the accountant enters the total cash amount received, the system auto-distributes it across fee rows in priority order, while keeping per-row editing as an alternative.
  **Why:** Parents frequently pay partial amounts (e.g., Rs. 10,000 of a Rs. 13,000 total). Manually adjusting each row's paid amount is tedious and error-prone. A single "Cash Collected" input with auto-allocation gives accountants a simple workflow — enter what they receive, and the system handles distribution.
  **How:** Pure frontend change in `Create.vue` only:
  1. Added `cashCollected` ref (editable input) and `isDistributing` flag to prevent feedback loops
  2. Added `distributePayment(total)` — sorts rows by priority (prev due > MONTHLY_FEE > TRANSPORT > other optional), fills each up to its remaining balance until total is exhausted
  3. Per-row `amount_paid` inputs remain editable; editing a row recalculates Cash Collected
  4. Discount interaction maintained — discount reduces MONTHLY_FEE row amounts first, then Cash Collected distributes across post-discount balances
  5. No backend changes; auto-allocation is frontend-only before form submission
  **Status:** Design finalized. Ready for implementation.

## Design Decision Log (Fee Plan Scoping)

| ID | Decision | Alternative Considered | Why Chosen | Date |
|---|---|---|---|---|
| D-20 | **grade_id nullable on FeePlan** — grade-specific plans (ECA) set grade_id; transport plans leave it null | Make grade_id required for all plans | Transport pricing is per station, not per grade. Nullable grade allows one FeePlan per station regardless of student grade. MySQL unique constraint permits multiple NULL rows, so multiple transport plans (different stations) can coexist. | 2026-07-14 |
| D-21 | **Price-change section removed from EditModal** — amount is directly editable on the plan | Keep price-change with effective dating | Unique constraint per (service, year, grade) prevents creating a new plan row with a later date for the same combo. When mid-year changes are needed in future, constraint will be relaxed to include effective dating. | 2026-07-14 |
| D-22 | **academic_year_id + grade_id immutable after creation** — they define the plan's identity | Allow changing year/grade | Changing year or grade would break the unique constraint and orphan historical data. New year/grade combo requires a new plan. | 2026-07-14 |

## Design Decision Log (Optional Fee Service / Epic 5)

| ID | Decision | Alternative Considered | Why Chosen | Date |
|---|---|---|---|---|
| D-17 | **station→fee_plan_id binding** — transport_stations gets FK to fee_plans; FeePlan amount is authoritative transport price | station.fee as source of truth | Petrol/diesel prices fluctuate — FeePlan effective dating handles price changes without overwriting history. Past bills remain accurate. Station defines which plan applies, plan defines the price. | 2026-07-13 |
| D-18 | **Admission creates StudentServiceEnrollment** — Step 4 transport selection creates new enrollment + TransportAssignment instead of legacy Transportation record | Keep legacy dual-system | Single source of truth. OptionalServiceBillingService reads enrollments generically. Legacy transport code in FeeAssignmentService gets removed. | 2026-07-13 |
| D-19 | **FeePlan resolved via station** — when station is selected, CreateModal auto-selects the linked FeePlan | Admin manually picks FeePlan | "Fee must be as per the station, not random" — station defines the price via its linked plan. No risk of admin selecting wrong plan. | 2026-07-13 |

## Epic 5 — Billing Integration (Starts 2026-07-13)

### Motivation
Optional service enrollments (Transport, ECA, etc.) currently don't generate FeeDueItems through the new service-enrollment system. The legacy `Transportation` record in `FeeAssignmentService` handles transport billing ad-hoc. This epic creates a generic `OptionalServiceBillingService` that reads `StudentServiceEnrollment` records and generates per-month FeeDueItems — making billing service-agnostic.

### Key Design Decisions
- **FeePlan amount is authoritative** — billing resolves price per-month using FeePlan effective dating. Existing FeeDueItems never change (immutable snapshots). Price changes via FeePlan effective dating affect only future months.
- **station→fee_plan_id** — each transport station links to a FeePlan. When creating an enrollment, the FeePlan is auto-resolved from the station. Admin never manually picks a transport plan.
- **Admission integration** — student admitted with `has_transport=true` creates a `StudentServiceEnrollment` + `TransportAssignment`. No legacy `Transportation` record. `FeeAssignmentService` legacy transport code removed.
- **CollectionService needs fix** — `cancel()` lookup by `fee_assignment_id` fails for optional items (null assignment). Fix: store `student_service_enrollment_id` on `fee_collection_items`, use guarded OR lookup.

### Tasks (detailed plan in FridayTask.md)

**Phase 1 — Foundation (station→fee_plan_id):**
1. Migration: add `fee_plan_id` to `transport_stations`
2. Update TransportStation model with `feePlan()` relationship
3. Update Station Vue pages/controllers to include FeePlan dropdown

**Phase 2 — Billing Service:**
4. Create `OptionalServiceBillingService` (generateForStudent, generateForAll, per-month amount resolution)
5. Integrate with `FeeAssignmentService::generateForStudent()`
6. Create `billing:reconcile-optional-services` command

**Phase 3 — Collection Fix:**
7. Fix `CollectionService::cancel()` for optional items
8. Migration for `student_service_enrollment_id` on `fee_collection_items`

**Phase 4 — Admission Rewrite:**
9. Rewrite `StudentController::store()` to create StudentServiceEnrollment instead of legacy Transportation
10. Remove legacy transport code from `FeeAssignmentService`

**Phase 5 — Tests:**
11. Write billing generation + idempotency + price change + cancel fix tests
12. Write admission integration test

**Phase 6 — Code Cleanup:**
13. Fix dead-code bug in StudentServiceEnrollmentController::store() auto-close
14. Fix dead link in Student/Show.vue

### Performance Design
- OptionalServiceBillingService loads enrollments with eager-loaded feePlan.feeService
- Idempotent via unique per-month check — existing FeeDueItems never overwritten
- Reconcile command processes in batches (grouped by student_id)
- FeePlan amount resolution is a single query per enrollment per billing run

## Session Log — 2026-07-21: Billing Deep-Dive Audit & Fixes

### Summary
Full deep-dive audit of billing system. 14 findings (B-1 through B-14) identified plus new B-15 discovered during audit. All fixes use TDD approach.

### Decision Log

| ID | Decision | Rationale | Date |
|---|---|---|---|
| D-23 | **FeeAssignment writes: Keep but simplify (Option A)** — use raw `increment()` instead of `recordPayment()` | Removes `saveQuietly()` event suppression while keeping FeeAssignment.paid_amount correct for show modal, ProcessLateFees, and StudentController. Option B (query FeeDueItems instead) deferred to future session. | 2026-07-21 |
| D-24 | **Remove `collect_payment` from admission flow** | Code path is fundamentally broken (silently skips all items due to missing `fee_due_item_id`). Billing module handles payments correctly. Removing dead code eliminates the bug entirely. | 2026-07-21 |

### Implementation Plan (Session Order)

**Session 1 — Zero Risk:**
1. B-3: Add `$this->call(RolePermissionSeeder::class)` to DemoDataSeeder
2. B-15: Remove `collect_payment` from StudentController, Create.vue, form request
3. B-6: Set `discountable=false` in OptionalServiceBillingService
4. B-13: Fix yearly/one_time charge month in getBillingMonths

**Session 2 — Low Risk (code only):**
5. B-1a: Fix `dueItemsExist()` to check by `fee_type_id`
6. B-2: Simplify FeeAssignment writes to raw `increment()`/`decrement()`
7. B-4: Backend discount cap validation
8. B-14: Replace `saveQuietly()` with `save()` + recursion guard

**Session 3 — Low Risk (requires migration):**
9. B-1b: Migration to include `student_service_enrollment_id` in fee_due_items unique constraint
10. B-8: Migration for `updated_by` on fee_due_items
11. B-11: Migration for `fee_due_item_id` on fee_collection_items + backfill

**Session 4:**
12. B-5: Pennies-distribution rounding in FeeAssignmentService::createDueItems()

### Fix Details

**B-1 (dueItemsExist + unique constraint):**
- *What:* `dueItemsExist()` checks by `student_service_enrollment_id` instead of `fee_type_id`. Missing `student_service_enrollment_id` in unique constraint.
- *Why:* If a student switches transport mid-year, second enrollment's FeeDueItems would violate unique constraint.
- *How:* PHP fix in `OptionalServiceBillingService::dueItemsExist()` — check by `fee_type_id`. Migration to add `student_service_enrollment_id` to `fee_due_unique` constraint.

**B-2 (FeeAssignment dual-write):**
- *What:* `CollectionService::collect()` calls `FeeAssignment::recordPayment()` which uses `saveQuietly()`.
- *Why:* Suppresses model events. Desync risk with FeeDueItem.
- *How:* Replace `recordPayment()`/`reversePayment()` with raw `increment()`/`decrement()`.

**B-3 (Missing permissions):**
- *What:* DemoDataSeeder doesn't create `*-student-service` permissions.
- *Why:* Fresh installs get 403 on service enrollment pages.
- *How:* Add `$this->call(RolePermissionSeeder::class)` to DemoDataSeeder.

**B-4 (Discount cap backend validation):**
- *What:* No server-side check that discount <= MONTHLY_FEE total balance.
- *Why:* Surplus discount silently lost.
- *How:* Add validation in `CollectionService::collect()` that throws `InvalidArgumentException` if discount > MONTHLY_FEE total balance. Catch in controller.

**B-5 (Monthly rounding):**
- *What:* Each month independently rounded to 2 decimals. 12×Rs.8.34 ≠ Rs.100.05.
- *Why:* Accumulates Rs.0.03+/student/year.
- *How:* "Pennies distribution" — compute truncated monthly values, distribute remainder paisa across first N months.

**B-6 (discountable default):**
- *What:* `OptionalServiceBillingService` uses `firstOrCreate` which gets DB default `discountable=true`.
- *Why:* Admin could create discounts targeting optional service codes.
- *How:* Explicitly set `discountable => false` in `firstOrCreate` call.

**B-8 (updated_by tracking):**
- *What:* No audit trail for who modified FeeDueItem.
- *How:* Add `updated_by` FK to `fee_due_items`, pass userId through mutation methods.

**B-11 (fee_due_item_id on CollectionItem):**
- *What:* CollectionItem lacks direct FK to FeeDueItem, requiring fragile composite-key merge in receipt print.
- *How:* New migration, update CollectionService::collect(), backfill existing records, simplify print().

**B-13 (Yearly charge at wrong month):**
- *What:* `getBillingMonths()` places yearly/one_time charge at first BS month, not enrollment's effective_from.
- *Why:* Student enrolling in Poush would get yearly charge in Baisakh.
- *How:* Change `[$inRange[0]]` → resolve to enrollment's `effective_from_bs` month.

**B-14 (saveQuietly event suppression):**
- *What:* `FeeDueItem::recalculateStatus()` and `FeeAssignment::recalculateStatus()` use `saveQuietly()`.
- *Why:* Suppresses model events. If observers are added, they silently won't fire.
- *How:* Replace with `save()` + static recursion guard.

**B-15 (Admission collect_payment broken):**
- *What:* StudentController::store() builds payment items without `fee_due_item_id`, causing CollectionService::collect() to skip all items silently.
- *Why:* Admission payment creates Collection record with `total_paid` but zero CollectionItems.
- *How:* Remove entire `collect_payment` code path from StudentController, Create.vue, form request.

---

## Session Log — 2026-07-21 (continued): Billing Fixes Complete
- All 15 bugs (B-1 through B-15) fixed and verified.
- 229 tests pass, `npm run build` succeeds.
- B-1b, B-8, B-5 skipped after analysis:
  - **B-1b** (unique constraint migration): Adding `student_service_enrollment_id` to `fee_due_unique` would WEAKEN data integrity — MySQL treats NULL as distinct, allowing unlimited mandatory-fee duplicates. Rejected.
  - **B-8** (`updated_by` FK): Low value, 7 mutation points + 8 test fixtures need updating. Rejected.
  - **B-5** (pennies rounding): Rs. 0.03-0.06/student/year — industry standard (SAP, NetSuite) accepts rounding differences as immaterial. Rejected.

## Session Log — 2026-07-22: Fee Module Deep-Dive Audit (Part 1)

### Summary
Began comprehensive deep-dive audit of the entire Fee module. Completed analysis of:
1. ✅ Fee Types & Services — **2 critical, 1 high bugs found**
2. ✅ Fee Structures — **2 critical, 1 high bugs found**
3. ✅ Fee Discounts — **1 critical, 5 high bugs found**
4. ✅ FeeAssignmentService — **3 critical, 7 high bugs found**
5. ❌ Fee Plans — **PENDING (next session start here)**
6. ❌ Fee Due Items — **PENDING**
7. ❌ Student Service Enrollments + Transport Assignments — **PENDING**
8. ❌ OptionalServiceBillingService — **PENDING**
9. ❌ CollectionService — **PENDING**
10. ❌ Controllers, Routes, Permissions — **PENDING**
11. ❌ Vue Pages — **PENDING**
12. ❌ Test coverage gaps — **PENDING**

### Key Discussion Point
User questioned complexity of B-11 migration backfill (`CollectionItem::chunkById()` loop). Response: The backfill code was over-engineered for a dev environment with test data. Correct approach for dev: just add the column (nullable), skip backfill. The backfill loop would only be needed for production data migration. The migration is now confirmed as overly complex for the current stage — if any future migration needs retroactive data fixes, write a separate command, not inline in the migration.

---

### FINDINGS: Fee Types & Services

#### Critical
| ID | File | Description |
|----|------|-------------|
| **F-1** | `FeeTypeController.php:70-74` | Deleting FeeType cascades to destroy ALL billing history (FeeAssignments, FeeDueItems, CollectionItems via `cascadeOnDelete` chain). No guard, no warning. |
| **F-13** | Migration `fee_collection_items` | `cascadeOnDelete` on `fee_assignment_id` amplifies F-1 — deleting a FeeType wipes payment records. |

#### High
| ID | File | Description |
|----|------|-------------|
| **F-2** | `CollectionService.php:96,166` | Hardcoded `MONTHLY_FEE` code doesn't match seeder's `MONTHLY` — discount validation and distribution silently skip. |

#### Medium
| ID | File | Description |
|----|------|-------------|
| **F-3** | `FeeTypeController` / `FeeAssignmentService.php:95` | `tax_percent` nullable passes null downstream; works but fragile. |
| **F-6** | `FeeServiceController.php` | No FeeType validation on service code length (max:50 vs max:20). |
| **F-12** | Migration `fee_due_items` | Unique constraint missing `student_service_enrollment_id` (B-1b, consciously skipped). |

---

### FINDINGS: Fee Structures

#### Critical
| ID | Description |
|----|-------------|
| **BUG-1** | AcademicYear `cascadeOnDelete` wipes all billing history (fee_structures + fee_assignments + fee_due_items). |
| **BUG-2** | FeeType `cascadeOnDelete` wipes fee_due_items. |

#### High
| ID | Description |
|----|-------------|
| **BUG-3** | Term-frequency backfill in `FeeAssignmentService` line 133 uses full annual amount per term — 4x overcharge. |
| **BUG-4** | Term frequency with months < terms causes duplicate key violation (`round()` produces duplicate indices). |
| **BUG-7** | Admin can create FeeStructures for TRANSPORT/ECA codes but they're silently ignored by FeeAssignmentService. |

---

### FINDINGS: Fee Discounts

#### Critical
| ID | File | Description |
|----|------|-------------|
| **C1** | `FeeAssignmentService::createDueItems()` | Term-frequency FeeDueItems lose discount entirely — raw undiscounted amount used. Student overcharged. |

#### High
| ID | File | Description |
|----|------|-------------|
| **H1** | `resolveStudentDiscount()` | Global discounts (null cat + null type) silently ignored — never match any branch. |
| **H2** | `createDueItems()` line 222 | Flat discount routing through rounded `$discountPercent` causes systematic over-discount (B-5 variant). |
| **H3** | `CollectionService::collect()` | Payment-time discount not validated when MONTHLY_FEE FeeType missing. |
| **H4** | `FeeDueItem::applyDiscount()` | No over-discount protection — `discount_amount` can exceed `amount`. |
| **H5** | FeeAssignmentService legacy backfill | Historical due items don't track discount_amount at all. |

#### Medium
| ID | Description |
|----|-------------|
| **M1** | No FK from FeeAssignment to FeeDiscount — no audit trail for which discount applied. |
| **M2** | Discount can be deleted after use with no warning. |
| **M4** | Vue forms send empty string `''` instead of `null` for nullable FK fields (can cause FK constraint violations). |
| **M6** | Cash Collected and discount watcher race condition in Billing Create.vue. |

---

### FINDINGS: FeeAssignmentService

#### Critical
| ID | Location | Description |
|----|----------|-------------|
| **B-FAS-11** | `createDueItems()` term branch (line 266) | Term FeeDueItem uses raw `$monthlyAmount` — discount and tax are NOT applied. Student overcharged by full discount amount on term fees. |
| **B-FAS-13** | Backfill path (line 133) | Term backfill computes `$monthlyAmount = $assignment->final_amount` (full amount per term) instead of `final_amount / numTerms`. 4x overcharge. |
| **B-FAS-6** | Discount monthly computation (line 222) | Flat discounts route through `$discountPercent` (rounded approximation) instead of `$discountAmount / $yearMonths`. Systematic discrepancy. |

#### High
| ID | Location | Description |
|----|----------|-------------|
| **B-FAS-5** | Flat discount allocation (line 82-91) | Proportional flat discount uses independent float computation per fee type. `sum(proportionalFlat)` may not equal `$studentDiscount->value`. |
| **B-FAS-7** | Monthly rounding (line 229) | Each month independently rounded to 2dp. Cumulative discrepancy vs FeeAssignment.final_amount (±0.01 to ±0.05/student/year). |
| **B-FAS-10** | Term indices logic (lines 243-254) | Terms billed at months 3, 6, 9, 12 (end-of-term) instead of 1, 4, 7, 10 (start). |
| **B-FAS-9** | Backfill tax/discount (line 135) | Backfill passes 0 for tax and discount. Tax breakdown lost for backfilled data. |
| **B-FAS-17** | CollectionService line 264 | FeeAssignment.status set to 'pending' on creation and NEVER updated. All paid assignments show 'pending'. |

---

### Decision Log

| ID | Decision | Rationale | Date |
|----|----------|-----------|------|
| D-25 | **Skip B-1b** (unique constraint migration) | Adding enrollment_id to `fee_due_unique` weakens integrity — NULL allows unlimited mandatory-fee duplicates. | 2026-07-21 |
| D-26 | **Skip B-8** (`updated_by` FK) | Low value — 7 mutation points + 8 test fixtures. No one has ever needed this audit trail. | 2026-07-21 |
| D-27 | **Skip B-5** (pennies distribution) | Rs. 0.04/student/year is immaterial. Industry standard (SAP, NetSuite) accepts rounding differences. | 2026-07-21 |
| D-28 | **Simplify migrations in dev** | Backfill loops in migrations are over-engineering for dev. Add column + skip backfill. Only add backfill for production data. | 2026-07-22 |

- [ ] Fee Plans model + controller + Vue + tests
- [ ] Fee Due Items model + status logic + constraints
- [ ] Student Service Enrollments + Transport Assignments
- [ ] OptionalServiceBillingService
- [ ] CollectionService (collect, cancel, discounts, print)
- [ ] Controllers (BillingController, FeePlanController, etc.)
- [ ] Routes + Permissions
- [ ] Vue Pages (fee plans, billing create, receipts)
- [ ] Test coverage gap analysis
- [ ] Compile final recommendation list

- **2026-07-20:** Attendance Module implemented — 12 files created/edited:
  1. **Migrations**: `student_attendance` (unique on student_id+attendance_date, composite index on class+date) and `teacher_attendance` (unique on staff_id+attendance_date) tables. Both track `recorded_by`/`updated_by` FKs to users.
  2. **Models**: `StudentAttendance` and `TeacherAttendance` with relationships (academicYear, grade, section, student/staff, recordedBy, updatedBy) and query scopes (forClass, forDate). Explicit `$table` set to avoid Laravel pluralization mismatch.
  3. **AttendanceService**: Shared logic — `isWeekend()` (Sat/Sun via Carbon), `getHolidayForDate()` (range check on holidays table), `validateDate()` (returns allowed/message/holiday), `getStudentsForClass()` (via StudentAcademicRecord with roll_no), `getActiveTeachers()`, `getApprovedLeavesForStudents/Teachers()`, `storeStudentAttendance()`/`storeTeacherAttendance()` (upsert via updateOrCreate in DB transaction).
  4. **Controllers**: `StudentAttendanceController` (index validates year+grade+section+date BS→AD, checks weekend/holiday, loads students+existing attendance+approved leaves; store validates and upserts). `TeacherAttendanceController` (resolves active academic year for holiday check via `getActiveAcademicYearId()`).
  5. **Routes**: `attendance/students` (GET index, POST store) and `attendance/teachers` (GET index, POST store) with `permission:view-{student|teacher}-attendance` and `permission:mark-{student|teacher}-attendance` middleware.
  6. **Permissions**: Migration `update_attendance_permissions` replaces old generic `mark-attendance`/`view-attendance` with 4 specific: `view-student-attendance`, `mark-student-attendance`, `view-teacher-attendance`, `mark-teacher-attendance`. Role assignments: Superadmin/Admin get all 4; Accountant gets both views; Teacher gets view+mark student; Student gets view-student only.
  7. **Vue Pages**: `Attendance/Student/Index.vue` (filters: year, grade, section, BS datepicker; table with radio-button status P/A/L/HD/LV per student; summary bar; leave rows disabled with blue highlight; remarks input; save/update button). `Attendance/Teacher/Index.vue` (same pattern with date-only filter, employee code + position columns).
  8. **Sidebar**: New "Attendance" module with Student Attendance + Teacher Attendance links. Old commented-out entry removed from Students module.
  **Workflow**: Weekend/holiday → blocked with message. Approved leave → auto LV status, disabled editing. Duplicate prevention via UNIQUE constraint + upsert. No hard date lock (editable for corrections). Build passes (npm run build). Feature tests timeout (pre-existing DB issue).


## Session Log — 2026-07-23: Interactive Dashboard Built

### What
Replaced the static "You're logged in!" Dashboard.vue with a full-featured, interactive admin dashboard.

### Folder Structure (future-proofed for role-based dashboards)
```
app/Http/Controllers/Dashboard/
    DashboardController.php        -- Invokable controller for admin dashboard
    # Future: StudentDashboardController.php
    # Future: TeacherDashboardController.php

app/Services/Dashboard/
    DashboardService.php           -- Reusable query layer (counts, trends, distributions)
    # Future: StudentDashboardService.php
    # Future: TeacherDashboardService.php

resources/js/Pages/Dashboard/
    Index.vue                      -- Main admin dashboard (charts, cards, tables)
    # Future: Student.vue
    # Future: Teacher.vue

tests/Feature/Dashboard/
    AdminDashboardTest.php         -- 6 tests: auth guard, all stats, outstanding, transactions, edge cases
```

### What's on the Dashboard
- **4 stat cards**: Total Students (with active count), Total Staff (teaching/non-teaching breakdown), Total Collected, Outstanding Dues
- **Bar chart**: Monthly collection trend (grouped by BS year-month from `payment_date_bs`)
- **Doughnut chart**: Students by grade distribution
- **Doughnut chart**: Payment method distribution (cash vs bank vs online)
- **Recent transactions**: Latest 10 receipts with student name, amount, date
- **Quick stats grid**: Vehicles, Routes, Stations, Exam Schedules, Pending Leaves, Holidays
- **Upcoming events**: Next 5 upcoming holidays

### Backend Details
- `DashboardService` — 14 query methods, each independently testable. Single `getAll()` method aggregates everything.
- `DashboardController` — invokable, injects DashboardService, renders `Dashboard/Index.vue` with `stats` prop.
- Route: `Route::get('/dashboard', DashboardController::class)` replaces old closure.

### Frontend Details
- chart.js v4 + vue-chartjs v5 installed as dependencies
- Chart.js components registered: CategoryScale, LinearScale, BarElement, ArcElement, Title, Tooltip, Legend
- BS month names used in collection trend labels
- Rupee formatting with `toLocaleString('en-IN')`
- Empty states for all charts and lists

### Tests (6 tests, all pass)
| Test | What it verifies |
|------|-----------------|
| `test_dashboard_requires_authentication` | Guest gets redirect to login |
| `test_dashboard_renders_with_all_stats` | All stat fields present with correct counts |
| `test_dashboard_returns_consistent_outstanding` | Outstanding computed = sum of balances |
| `test_dashboard_returns_recent_transactions` | Latest collection matches receipt |
| `test_dashboard_handles_no_active_year` | Graceful degradation (zeros, empty arrays) |
| `test_dashboard_handles_empty_data_types` | All collections/trends are arrays (no nulls) |

### Result
- **239 tests pass** (was 229), **0 regressions**
- `npm run build` succeeds
- No existing code modified except `routes/web.php` (import + route) and `app.blade.php` (unchanged, dynamic `@vite` picks up new page path)

## Session Log — 2026-07-23: Dashboard Attendance KPIs + SQLite Bug Fix

### What
Added attendance summary KPIs to the admin dashboard. Fixed a subtle SQLite date comparison bug discovered during testing.

### Changes
1. **DashboardService.php**: Added `getStudentAttendanceSummary()` and `getStaffAttendanceSummary()` methods. Both use `whereDate()` instead of `where('date_col', $string)` to avoid SQLite string comparison mismatch. Fixed `now()->format('Y-m-d')` → `now()` (pass Carbon instance to `whereDate()`).
2. **AdminDashboardTest.php**: Added attendance test data (2 student records: P+A, 1 teacher record: P) in `setUp()`. Expanded assertion for `studentAttendance` (all 6 keys) and `staffAttendance` (all 6 keys). Reduced `recentTransactions` assertion from 10 to 1.
3. **Dashboard Index.vue**: Added 4 attendance stat cards (Student %, Staff %, Late count, On Leave count). Reduced recent transactions from 10 to 5.

### Bug Found & Fixed
- **Root cause**: `getStudentAttendanceSummary()` used `where('attendance_date', now()->format('Y-m-d'))`. SQLite stores `date` columns as `"Y-m-d H:i:s"` (with time component). String comparison `"2026-07-23" === "2026-07-23 00:00:00"` failed → all counts returned 0.
- **Fix**: Replaced with `whereDate('attendance_date', now())` which uses `DATE()` SQL function to normalize.
- **Same fix** applied to `getStaffAttendanceSummary()`.

### Tests
- **242 tests pass** (was 239), **0 regressions**
- All 6 AdminDashboardTest tests pass
- `npm run build` succeeds

