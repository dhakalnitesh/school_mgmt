# System Overview — School Management System (Nepal)

## Stack
- **Laravel 12** (backend) + **Vue 3** (Composition API, `<script setup>`) + **Inertia.js v2** SPA + **Tailwind CSS 3** + **Vite 7** + **MySQL**
- **Key packages:** `anuzpandey/laravel-nepali-date`, `tightenco/ziggy`, `spatie/laravel-permission` v6, `laravel/sanctum`, `@fortawesome/fontawesome-free`, `@tailwindcss/forms`, jQuery 3.6 + nepali.datepicker v5.0.6 (CDN)

---

## Directory Structure

```
app/
├── Console/Commands/           # Artisan commands (auto-registered in Laravel 12)
│   ├── ProcessLateFees.php
│   ├── SyncExistingGradeSubjectMarks.php
│   └── ReconcileOptionalServiceBilling.php  # (NEW)
├── Exceptions/
├── Http/
│   ├── Controllers/
│   │   ├── Billing/
│   │   │   └── BillingController.php
│   │   ├── Exam/
│   │   │   ├── ExamScheduleController.php
│   │   │   ├── ExamMarkController.php
│   │   │   ├── ExamResultController.php
│   │   │   └── ExamGradeBoundaryController.php
│   │   ├── Fee/
│   │   │   ├── FeeTypeController.php
│   │   │   ├── FeeServiceController.php
│   │   │   ├── FeePlanController.php
│   │   │   ├── FeeStructureController.php
│   │   │   ├── FeeDiscountController.php
│   │   │   ├── FeeAssignmentController.php
│   │   │   └── StudentServiceEnrollmentController.php
│   │   ├── Transportation/
│   │   │   ├── VehicleController.php
│   │   │   └── TransportRouteController.php
│   │   ├── StudentController.php
│   │   ├── StaffController.php
│   │   ├── TransportationStationController.php   # Not in Transportation/ subdir
│   │   ├── GradeController.php
│   │   ├── SectionController.php
│   │   ├── SubjectController.php
│   │   ├── AcademicYearController.php
│   │   └── ...
│   ├── Middleware/
│   ├── Requests/                # Form request validation classes
│   └── ...
├── Models/
│   ├── Fee/
│   │   ├── FeeType.php          # Categories: MONTHLY_FEE, EXAM, ECA, TRANSPORT, etc.
│   │   ├── FeeStructure.php     # Maps FeeType + Grade + AcademicYear → amount
│   │   ├── FeeAssignment.php    # Per-student, per-fee-type aggregator (mandatory fees only)
│   │   ├── FeeDueItem.php       # Source of truth: per-month billing line
│   │   ├── FeeDiscount.php
│   │   ├── FeeService.php       # Optional service catalog (TRANSPORT, BASKETBALL, etc.)
│   │   ├── FeePlan.php          # Pricing plans with effective dating
│   │   └── StudentServiceEnrollment.php  # Student subscription timeline
│   ├── Billing/
│   │   ├── Collection.php       # Receipt/payment header
│   │   └── CollectionItem.php   # Line items per receipt
│   ├── Transportation/
│   │   ├── Transportation.php   # LEGACY — being phased out
│   │   ├── TransportRoute.php
│   │   ├── TransportStation.php
│   │   └── TransportAssignment.php  # Extension: links enrollment to route/station
│   ├── Student.php
│   ├── StudentAcademicRecord.php
│   ├── AcademicYear.php
│   ├── Grade.php
│   └── ...
├── Services/
│   ├── FeeAssignmentService.php           # Generates mandatory FeeDueItems
│   ├── Billing/
│   │   ├── CollectionService.php          # Payment collection & cancellation
│   │   └── OptionalServiceBillingService.php  # (NEW) Generates optional service FeeDueItems
│   └── StudentCodeService.php
└── ...
resources/
└── js/
    └── Pages/
        ├── Students/
        ├── Fee/
        │   ├── Type/
        │   ├── Service/
        │   ├── Plan/
        │   ├── Structure/
        │   ├── Discount/
        │   └── ServiceEnrollment/
        ├── Transport/Vehicles/Stations/
        ├── Billing/
        ├── Exam/
        └── ...
routes/
├── web.php       # Web routes (all SPA routes)
├── console.php   # Artisan command routes (minimal)
└── auth.php
```

---

## Billing Architecture

### Core Concept
`FeeDueItem` is the **source of truth** for what a student owes — one row per student per fee-type per month. Two paths feed into it:

```
Mandatory Fees:
  FeeType → FeeStructure → FeeAssignment → FeeDueItem (fee_assignment_id set)

Optional Service Fees:
  FeeService → FeePlan → StudentServiceEnrollment → FeeDueItem (student_service_enrollment_id set)
```

Either `fee_assignment_id` (mandatory) or `student_service_enrollment_id` (optional) is set on a FeeDueItem, never both.

### FeeDueItem Schema
| Field | Type | Purpose |
|---|---|---|
| `student_id` | FK | Student |
| `fee_type_id` | FK | FeeType (always set — backward compat) |
| `academic_year_id` | FK | Year scoping |
| `fee_assignment_id` | FK, nullable | Set for mandatory fees |
| `student_service_enrollment_id` | FK, nullable | Set for optional service fees |
| `billing_year` | int | BS year |
| `billing_month` | int | BS month (1-12) |
| `amount` | decimal | Monthly charge |
| `paid_amount` | decimal | Amount collected |
| `discount_amount` | decimal | Discount applied |
| `status` | enum | pending / partial / paid |

### FeeDueItem Methods (model)
- `recordPayment(float $amount)` — increments `paid_amount`
- `reversePayment(float $amount)` — decrements `paid_amount`
- `applyDiscount(float $amount)` — increments `discount_amount`
- `reverseDiscount(float $amount)` — decrements `discount_amount`
- `getBalanceAttribute()` — returns `max(amount - paid_amount - discount_amount, 0)`
- `scopeMandatory()` — `whereNull('student_service_enrollment_id')`
- `scopeOptional()` — `whereNotNull('student_service_enrollment_id')`

---

## Key Architectural Patterns

### 1. Service Layer
- Business logic lives in service classes under `app/Services/`
- Controllers are thin — they validate requests and delegate to services
- `FeeAssignmentService` is in `app/Services/` (old location)
- `CollectionService` and `OptionalServiceBillingService` are in `app/Services/Billing/`

### 2. FeeAssignmentService::generateForStudent()
```php
public function generateForStudent(Student $student, int $academicYearId, ?int $gradeId = null): int
```
**Flow:**
1. Resolve grade from student's academic record
2. Build BS month array from academic year's `start_miti`/`end_miti` via `getBsMonths()`
3. Load FeeStructures for grade+year
4. Resolve one discount per student (no stacking)
5. For each FeeStructure: create FeeAssignment → `createDueItems()` per month
6. **Legacy transport block** (lines 117-177): creates TRANSPORT FeeAssignment from legacy `Transportation` model
7. Backfill: ensures all existing assignments have FeeDueItems

**Discount system:** One discount per student. Priority: (1) category+type match, (2) category-only, (3) type-only. Higher value wins at same priority. Flat discounts distributed proportionally across discountable fee types.

**Month iteration** (`getBsMonths()`): Parses `start_miti`/`end_miti` (format: `YYYY-MM`) into `[['year' => Y, 'month' => M], ...]` array. Used by both mandatory and optional billing.

### 3. CollectionService::collect()
**Pattern:** Receives items array with `fee_due_item_id` and `amount_paid`. Creates `Collection` → `CollectionItem` records. Updates `FeeDueItem.paid_amount`. For mandatory items, also updates `FeeAssignment.paid_amount` (backward compat).

**Discount distribution:** Only applies to `MONTHLY_FEE` type items (line 146). Optional service items are excluded from discount distribution.

### 4. CollectionService::cancel()
**Pattern:** Looks up `FeeDueItem` by `billing_year` + `billing_month` + guarded OR condition:
```php
$q->where('fee_assignment_id', $item->fee_assignment_id)
  ->orWhere('student_service_enrollment_id', $item->student_service_enrollment_id);
```
Then calls `reversePayment()` and `reverseDiscount()` on FeeDueItem + FeeAssignment.

### 5. DB Transactions
All mutating operations are wrapped in `DB::transaction()` with `try/catch (\Throwable $e)`. Controllers use `return back()->withErrors(['error' => $e->getMessage()])`.

---

## Optional Service Architecture (Epic 5)

### Tables
| Table | Purpose |
|---|---|
| `fee_services` | Service catalog (TRANSPORT, BASKETBALL, TUITION...) |
| `fee_plans` | Pricing variants with effective dating |
| `student_service_enrollments` | Immutable timeline of student subscriptions |
| `transport_assignments` | Extension: route/station/pickup for transport enrollments |
| `transport_stations` | Has `fee_plan_id` FK linking to FeePlan (authoritative price) |

### FeePlan Effective Dating
- NEVER UPDATE an amount in-place
- Price change: close old row (`effective_to_bs`, `is_active=false`), create new row with new amount + `effective_from_bs`
- Billing resolves the correct FeePlan row per billing month using: `effective_from_bs <= month AND (effective_to_bs IS NULL OR effective_to_bs >= month)`
- Fallback to `enrolled_amount` if no FeePlan row matches

### StudentServiceEnrollment
- Immutable — every join, leave, change creates a new row
- At most one active enrollment per student per service per academic year (enforced by partial unique index)
- Statuses: `active`, `closed` only
- Fields: `student_id`, `academic_year_id`, `fee_service_id`, `fee_plan_id`, `enrolled_amount`, `effective_from_bs`, `effective_to_bs`, `status`, `remarks`, `closed_by`

### Transport Station Pricing
- Station `fee` is the price input in UI
- On station creation, a FeePlan is auto-created with `code = 'TRANSPORT'` and linked via `fee_plan_id`
- Station's FeePlan is the authoritative price source for billing
- `academic_year_id` on station scopes it to a year

---

## Route Patterns (web.php)

All routes use `spatie/laravel-permission` middleware:
```php
Route::prefix('fee/plans')->name('fee.plans.')->group(function () {
    Route::get('/', [FeePlanController::class, 'index'])->middleware('permission:view-fee-plan')->name('index');
    Route::post('/', [FeePlanController::class, 'store'])->middleware('permission:create-fee-plan')->name('store');
    // ...
});
```

### Key Route Groups
| Prefix | Controller | Notes |
|---|---|---|
| `/students` | `StudentController` | CRUD + `{student}/enrollments` (store only) |
| `/enrollments` | `StudentServiceEnrollmentController` | update, destroy, batch-close (flat, no student param) |
| `/fee/service-enrollments` | `StudentServiceEnrollmentController::index` | Global filter-based list |
| `/fee/types` | `FeeTypeController` | CRUD |
| `/fee/services` | `FeeServiceController` | CRUD + toggle-active |
| `/fee/plans` | `FeePlanController` | CRUD + toggle-active |
| `/fee/structures` | `FeeStructureController` | CRUD |
| `/fee/discounts` | `FeeDiscountController` | CRUD |
| `/fee/assignments` | `FeeAssignmentController` | index, reconcile, students |
| `/billing/invoices` | `BillingController` | index, create, store, student-fees, print, cancel |
| `/transportation/stations` | `TransportationStationController` | CRUD |
| `/transportation/routes` | `TransportRouteController` | CRUD |
| `/vehicles` | `VehicleController` | CRUD |

---

## FeeAssignmentService Flat Structure Note

The file is at `app/Services/FeeAssignmentService.php` (NOT in `Billing/` subdirectory). It:
- Has a `generateForStudent()` method that must work with both mandatory fees and optional service fees
- Its legacy transport block (lines 117-177) must eventually be removed when Phase 4 rewrites admission
- `getBsMonths()` and `createDueItems()` are private helpers
- Does NOT use constructor DI — services are resolved via `app()->make()` or `app(...)` inline

---

## Known Blocker
`HandleInertiaRequests.php` auth sharing (`auth.roles`, `auth.permissions`) is **commented out**. Once uncommented, Vue can use `usePermission.js` to show/hide UI by role/permission. Until then, all RBAC is enforced server-side only.

---

## Guard Pattern (Double-Billing Prevention)

During Phase 2, **OptionalServiceBillingService skips TRANSPORT enrollments** because the legacy transport block in FeeAssignmentService (lines 117-177) already handles transport billing via the legacy `Transportation` model. This guard is removed in Phase 4 when the legacy block is deleted and admission creates StudentServiceEnrollments instead.

```php
// In the billing month loop:
if ($enrollment->feeService->code === 'TRANSPORT') {
    continue; // Legacy transport block handles this
}
```

---

## Test Patterns
- Tests live in `tests/Feature/` and `tests/Unit/`
- Run via `php artisan test`
- Current count: 197 tests pass
- Factory/Seeder: `DemoDataSeeder` creates 4 users with roles and permissions
- No specific test framework config beyond default PHPUnit

---

## Build & Deploy
- Frontend build: `npm run build` (always run after any frontend change)
- Backend validation: `php artisan test`
- Commands auto-registered in `app/Console/Commands/` (Laravel 12 — no `Kernel.php`)
