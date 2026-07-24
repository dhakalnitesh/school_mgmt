# School Management System — Developer Manual

## 1. Project Overview

A full-featured School Management System built for managing students, staff (teachers/employees), academic setup (grades, sections, subjects, marks), transportation, and finances. The system follows an SPA architecture using Inertia.js with server-side routing handled by Laravel.

**Target users:** School administrators, accountants, teachers, transport managers, clerks.

---

## 2. Tech Stack

| Layer | Technology |
|-------|-----------|
| **Backend** | Laravel 12 (PHP 8.2+) |
| **Frontend** | Vue 3 (Composition API, `<script setup>`) |
| **SPA Bridge** | Inertia.js v2 (`@inertiajs/vue3` + `inertiajs/inertia-laravel`) |
| **CSS** | Tailwind CSS 3 + `@tailwindcss/forms` |
| **Icons** | Font Awesome Free 7 (`@fortawesome/fontawesome-free`) |
| **Date Conversion** | `anuzpandey/laravel-nepali-date` (AD ↔ BS) |
| **JS Routes** | Ziggy (`tightenco/ziggy`) |
| **Auth** | Laravel Breeze (Inertia stack) |
| **RBAC** | Spatie `laravel-permission` v6 (fully wired — every route has `permission:X` middleware) |
| **Build Tool** | Vite 7 + `laravel-vite-plugin` |
| **HTTP Client** | Axios |
| **PDF** | Browser print (A5 @media print CSS) — no PDF library needed |

---

## 3. Directory Structure (Key Paths)

```
├── app/
│   ├── Http/
│   │   ├── Controllers/           # All controllers (see §6)
│   │   │   ├── Auth/              # Breeze auth controllers
│   │   │   ├── Billing/           # Billing controllers (Collections, etc.)
│   │   │   ├── Exam/              # Exam controllers
│   │   │   └── Fee/               # Fee module controllers (see §9)
│   │   ├── Middleware/            # HandleInertiaRequests (flash sharing)
│   │   └── Requests/             # Form request validation classes
│   │       ├── Auth/
│   │       ├── Staff/
│   │       │   ├── ClassTeacher/
│   │       │   └── TeacherSubject/
│   │       ├── Transport/
│   │       └── ProductSetup/
│   ├── Models/
│   │   ├── Exam/                  # Exam models (ExamType, ExamSchedule, etc.)
│   │   ├── Fee/                   # Fee module models (FeeType, FeeStructure, etc.)
│   │   ├── Staff/                 # Staff, StaffDocument
│   │   └── Transportation/        # Transportation, TransportRoute, TransportStation
│   └── Services/                  # Business logic layer
│       ├── Billing/CollectionService.php
│       ├── Exam/ExamResultService.php
│       ├── FeeAssignmentService.php
│       └── StudentCodeService.php
├── bootstrap/
├── config/
├── database/
│   ├── migrations/                # 63 migrations (see §5)
│   ├── factories/
│   └── seeders/
├── resources/
│   ├── views/
│   │   └── app.blade.php          # Root Inertia view (CSS/JS loaded here)
│   ├── js/
│   │   ├── app.js                 # Inertia app bootstrap
│   │   ├── bootstrap.js           # Axios config
│   │   ├── Components/            # Shared Vue components (21 files)
│   │   ├── Composables/           # useSearch, usePermission
│   │   ├── Layouts/               # AuthenticatedLayout, GuestLayout
│   │   └── Pages/                 # Vue page components (50+ files)
│   └── css/
├── routes/
│   ├── web.php                    # All application routes
│   ├── auth.php                   # Auth routes (login, register, password reset)
│   └── console.php
├── storage/
├── tests/
├── composer.json
├── package.json
├── vite.config.js
├── tailwind.config.js
├── postcss.config.js
├── jsconfig.json
├── DeveloperManual.md
├── UserManual.md
├── prompt.md
├── municipality.sql
├── feeModuleDiscussion.md
├── TeacherEmployeeMerge.md
└── TeacherSubjectAssign.md
```

---

## 4. Coding Conventions

### PHP / Laravel
- **Namespace:** Controllers under `App\Http\Controllers`, Models under `App\Models`
- **Model sub-directories:** Group related models: `Staff/`, `Transportation/`, `Fee/`
- **Form requests:** One per action per resource (e.g., `Staff/TeacherStoreRequest`, `Staff/TeacherUpdateRequest`)
- **Nepali dates:** Use accessors/mutators on the model (AD in DB, BS in forms)
- **No date casts** when using Nepali date accessors (casts would override the mutator)
- **Route naming:** Consistent kebab-case (`teacher-subject-assignment.index`)
- **DB transactions** for multi-table writes (see `StaffController::store()`, `FeeAssignmentController::generate()`)

### Vue
- **`<script setup>`** with Composition API — always
- **Layout:** Every page wraps content in `<AuthenticatedLayout>`
- **Inertia calls:** Use `router.get()`, `router.post()`, `router.delete()`, `router.visit()` (not axios for page navigation)
- **Ziggy routes:** Use `route('name.*')` — never hardcode URLs
- **GET filters:** Always use `preserveState: true` + `replace: true`
- **Flash messages:** Watch `page.props.flash?.success/error`, auto-dismiss after 5s
- **Loading overlay:** `absolute inset-0 bg-white/60 flex items-center justify-center z-10`
- **Modal pattern:** Use `transition name="fade"` with overlay backdrop for delete/cancel confirmations
- **Nepali date picker:** Init via `window.$('.nepali-datepicker').nepaliDatePicker({...})` in `onMounted` / `nextTick`

---

## 5. Database Schema Overview (63 User Migrations + Spatie)

The database contains 63 user-defined migration files plus 5 Spatie RBAC migrations organized into the following domain areas:

### Migration Inventory (All 63 Migrations)

| # | Migration File | Purpose | Domain |
|---|---|---|---|
| 1-5 | `0001_01_01_000000` – `000002` | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Laravel Core |
| 6 | `2026_06_01_062730` | `provinces` | Address |
| 7 | `2026_06_01_063118` | `districts` | Address |
| 8 | `2026_06_01_070238` | `municipals` | Address |
| 9 | `2026_06_01_070556` | `grades` | Academic |
| 10 | `2026_06_01_070557` | `academic_years` | Academic |
| 11 | `2026_06_01_070557` | `sections` | Academic |
| 12 | `2026_06_01_070558` | `students` | Student |
| 13 | `2026_06_01_073502` | `subject_types` | Academic |
| 14 | `2026_06_01_073842` | `subjects` | Academic |
| 15 | `2026_06_01_105049` | `grade_subjects` (Pivot) | Academic |
| 16 | `2026_06_01_111604` | `grade_sections` (Pivot) | Academic |
| 17 | `2026_06_03_095830` | `grade_subject_marks` | Academic |
| 18 | `2026_06_04_070435` | `staff` | Staff |
| 19 | `2026_06_04_070517` | `staff_documents` | Staff |
| 20 | `2026_06_04_084556` | `std_parent_details` | Student |
| 21 | `2026_06_04_092214` | `vehicles` | Transport |
| 22 | `2026_06_04_092317` | `transport_routes` | Transport |
| 23 | `2026_06_04_092603` | `transportations` | Transport |
| 24 | `2026_06_05_051213` | `student_academic_records` | Student |
| 25 | `2026_06_05_054712` | `student_previous_school_records` | Student |
| 26 | `2026_06_08_053326` | `transport_stations` | Transport |
| 27 | `2026_06_14_000001` | `add_station_id_to_transportations` (Alter) | Transport |
| 28 | `2026_06_14_100738` | `student_types` | Student |
| 29 | `2026_06_14_100854` | `student_categories` | Student |
| 30 | `2026_06_14_101251` | `add_student_type_and_category_to_students` (Alter) | Student |
| 31 | `2026_06_14_112023` | `academic_year_grade` (Pivot) | Academic |
| 32 | `2026_06_15_063725` | `make_gender_and_dob_nullable_in_students` (Alter) | Student |
| 33 | `2026_06_15_082625` | `assign_teacher_subject` | Staff |
| 34 | `2026_06_15_082629` | `assign_class_teachers` | Staff |
| 35 | `2026_06_16_103219` | `add_citizenship_birth_certificate_to_students` (Alter) | Student |
| 36 | `2026_06_16_103220` | `add_gradesheet_and_tc_to_previous_school` (Alter) | Student |
| 37 | `2026_06_18_000001` | `fee_types` | Fee |
| 38 | `2026_06_18_000002` | `fee_structures` | Fee |
| 39 | `2026_06_18_000003` | `fee_discounts` | Fee |
| 40 | `2026_06_18_000004` | `fee_assignments` | Fee |
| 41 | `2026_06_18_000005` | `fee_collections` | Billing |
| 42 | `2026_06_18_000006` | `fee_collection_items` | Billing |
| 43 | `2026_06_18_000007` | `fee_advances` | Billing |
| 44 | `2026_06_18_000008` | `add_term_frequency_to_fee_types` (Alter) | Fee |
| 45 | `2026_06_19_000001` | `add_tax_and_cancel_fields_to_fee_tables` (Alter) | Fee/Billing |
| 46 | `2026_06_19_072629` | `update_transport_stations_add_pickup_drop_time` (Alter) | Transport |
| 47 | `2026_06_19_080000` | `add_discountable_to_fee_types` (Alter) | Fee |
| 48 | `2026_06_21_092753` | `add_billing_period_fields_to_fee_collections` (Alter) | Billing |
| 49 | `2026_06_21_092844` | `add_billing_detail_fields_to_fee_collection_items` (Alter) | Billing |
| 50 | `2026_06_23_081451` | `add_academic_year_id_to_fee_discounts` (Alter) | Fee |
| 51 | `2026_06_23_090908` | `add_reference_no_to_fee_collections` (Alter) | Billing |
| 52 | `2026_06_23_090909` | `add_tax_amount_to_fee_collections` (Alter) | Billing |
| 53-54 | `2026_06_23_090910` | `add_tax_amount_to_collection_items` + `remove_bill_no_from_collections` (Alter) | Billing |
| 55 | `2026_06_28_000001` | `add_advance_applied_to_fee_collections` (Alter) | Billing |
| 56 | `2026_06_29_000001` | `fee_due_items` | Fee |
| — | `2026_06_29_000002` | `add_billing_year_month_to_collection_items` (Alter) | Billing |
| — | `2026_06_29_103402` | `add_discount_amount_to_fee_due_items_and_collection_items` (Alter) | Fee/Billing |
| 57 | `2026_07_02_102803` | `exam_types` | Exam |
| 58 | `2026_07_02_102846` | `exam_schedules` | Exam |
| 59 | `2026_07_02_103018` | `exam_schedule_subjects` | Exam |
| 60 | `2026_07_02_103058` | `exam_marks` | Exam |
| 61 | `2026_07_02_103141` | `exam_grade_boundaries` | Exam |
| 62 | `2026_07_06_073858` | `add_credit_hours_to_exam_schedule_subjects` (Alter) | Exam |
| 63 | `2026_07_08_064917` | `add_is_passing_to_exam_grade_boundaries` (Alter) | Exam |
| — | Spatie (auto-published) | `permissions`, `roles`, `model_has_roles`, `role_has_permissions`, `model_has_permissions` | RBAC |

### Domain Tables Summary

#### Core Tables
| Table | Purpose | Key Columns |
|-------|---------|-------------|
| `users` | System auth users | id, name, email, password, rememberToken |
| `staff` | Teachers & employees (merged table, type=teaching/non_teaching) | employee_code, name, email, phone, position, department, qualification, salary, status (8 options) |
| `staff_documents` | Document uploads for staff | staff_id, passport_photo, citizenship_front, citizenship_back, certificates, license, contracts |
| `students` | Student records | student_code (unique), registration_no (unique), name, gender, date_of_birth, photo, emis_id, document, email, student_type_id, student_category_id |
| `std_parent_details` | Parent/guardian info | student_id, father_name, mother_name, guardian_name, phone numbers, occupation, address |
| `grades` | Classes (Grade 1-12) | name, code, level (school/college) |
| `sections` | Sections (A, B, C...) | name |
| `grade_sections` | Pivot: grade ↔ section | grade_id, section_id (unique pair) |
| `grade_subjects` | Pivot: grade ↔ subject | grade_id, subject_id, sort_order |
| `academic_years` | Academic year periods | name (unique), start_date, end_date, start_miti, end_miti, is_active |
| `academic_year_grade` | Pivot: year ↔ grade | academic_year_id, grade_id (unique pair) |
| `subjects` | Subject master list | name, code, subject_types_id |
| `subject_types` | Subject category (Theory/Practical) | name, th_fm, th_pm, pr_fm, pr_pm, credit_hours |
| `grade_subject_marks` | Marks config per grade/year | full_marks_th, pass_marks_th, full_marks_pr, pass_marks_pr, credit_hours, consider_pm, grace_marks |
| `student_academic_records` | Student enrollment per year (grade/section/roll_no stored here, NOT on students table) | student_id, academic_year_id, grade_id, section_id, roll_no, admission_date, status |
| `student_previous_school_records` | Transfer/previous school info | previous_school, last_class, gpa, gradesheet, transfer_certificate, tc_number, leaving_date |
| `student_types` | Student type (New, Regular, Transfer) | name, code, is_active |
| `student_categories` | Student category (Scholarship, Teacher Child, Dalit, Janajati) | name, code, is_active |

#### Address Master Tables
| Table | Purpose | Key Columns |
|-------|---------|-------------|
| `provinces` | Nepal province list | id, province_name |
| `districts` | District list per province | id, province_id (FK), name |
| `municipals` | Municipality/rural-municipality list | id, district_id (FK), name |

#### Transportation
| Table | Purpose | Key Columns |
|-------|---------|-------------|
| `vehicles` | Vehicle master with driver/conductor | vehicle_number, vehicle_type, seat_capacity, driver_id (FK→staff), conductor_id (FK→staff), status |
| `transport_routes` | Route definitions | name, start_point, end_point, vehicle_id (FK), status |
| `transport_stations` | Stops along a route with fee | name, route_id (FK), pickup_time, drop_time, fee (monthly), status |
| `transportations` | Student transport assignment | student_id (FK), route_id (FK), station_id (FK), start_date, end_date, start_miti, end_miti, pick_up_time, drop_time, status |

#### Fee & Billing (see §9 for full detail)
| Table | Purpose |
|-------|---------|
| `fee_types` | Fee categories (frequency: monthly/yearly/one_time/term, tax_percent, refundable, fineable, discountable flags) |
| `fee_structures` | Amount per fee_type × grade × academic_year |
| `fee_discounts` | Discount rules (percentage/flat) by student category/type, optionally scoped to academic_year |
| `fee_assignments` | Per-student fee obligations (snapshot of original_amount, discount, tax, final_amount, paid_amount, status) |
| `fee_due_items` | Per-month billing rows — single source of truth for monthly due tracking (replaces month-index math) |
| `fee_collections` | Payment receipt headers (supports cancellation with reason + refund_amount, discount_amount for manual concessions) |
| `fee_collection_items` | Payment line items per fee_assignment (includes billing_year, billing_month, discount_amount) |
| `fee_advances` | Advance/credit balance per (student_id, academic_year_id) — overpayment tracking |

#### Staff Assignment Tables
| Table | Purpose |
|-------|---------|
| `assign_teacher_subject` | Subject assignment to teachers (with schedule: start_time, end_time, shift, credit_hours, periods_per_week, cancellable) |
| `assign_class_teachers` | Class teacher assignment per grade-section (cancellable) |

#### Exam Module Tables
| Table | Purpose | Key Columns |
|-------|---------|-------------|
| `exam_types` | Exam categories (First Terminal, Second, Third, Final) | name, code, sort_order, is_active |
| `exam_schedules` | Exam header per (type × grade × year) | exam_type_id, grade_id, academic_year_id, is_published, start_date, end_date |
| `exam_schedule_subjects` | Subject-level exam config (per-schedule) | subject_id, exam_date, full_marks_th/pass_marks_th, full_marks_pr/pass_marks_pr, credit_hours |
| `exam_marks` | Student marks per subject | marks_obtained_th/pr, is_absent, entered_by |
| `exam_grade_boundaries` | Configurable A+...E grade bands | grade_letter, min_percentage, max_percentage, grade_point, is_active, is_passing |

**`is_passing` flag (added July 2026):** Determines whether a grade boundary counts as passing. Uses: UI pass/fail badge colors in Results Index, Teacher's Remarks fallback logic.

---

## 6. Routes (`routes/web.php`)

### Resource Routes
| URI | Controller | Named As | HTTP Verbs |
|-----|-----------|----------|------------|
| `/academicYear` | `AcademicYearController` | `academicYear.*` | GET, POST, PUT, DELETE |
| `/grades` | `GradeController` | `grades.*` | GET, POST, PUT, DELETE |
| `/sections` | `SectionController` | `sections.*` | GET, POST, PUT, DELETE |
| `/subjects` | `SubjectController` | `subjects.*` | GET, POST, PUT, DELETE |
| `/grade/subject/marks` | `GradeSubjectMarkController` | `marks.*` | GET, POST, PUT, DELETE |
| `POST /grade/subject/marks/store-or-update` | `GradeSubjectMarkController::storeOrUpdate` | `marks.storeOrUpdate` | POST |
| `/students` | `StudentController` | `students.*` | GET, POST, PUT, DELETE |
| `/student-types` | `StudentTypeController` | `student-types.*` | GET, POST, PUT, DELETE |
| `/student-categories` | `StudentCategoryController` | `student-categories.*` | GET, POST, PUT, DELETE |
| `/transportations` | `TransportationController` | `transportations.*` | GET, POST, PUT, DELETE |
| `/vehicles` | `VehicleController` | `vehicles.*` | GET, POST, PUT, DELETE |
| `/transportation/routes` | `TransportRouteController` | `transportation/routes.*` | GET, POST, PUT, DELETE |
| `/transportation/stations` | `TransportationStationController` | `transportation/stations.*` | GET, POST, PUT, DELETE |

### Fee Module Routes
| URI | Controller | Named As | Notes |
|-----|-----------|----------|-------|
| `/fee/types` | `Fee\FeeTypeController` | `fee.types.*` | Resource (full CRUD) |
| `/fee/structures` | `Fee\FeeStructureController` | `fee.structures.*` | Resource (except show) |
| `/fee/discounts` | `Fee\FeeDiscountController` | `fee.discounts.*` | Resource (except show) |
| `/fee/assignments` (GET) | `Fee\FeeAssignmentController::index` | `fee.assignments.index` | View due list |
| `/fee/assignments/reconcile` (POST) | `Fee\FeeAssignmentController::reconcile` | `fee.assignments.reconcile` | Generate missing assignments |

### Billing Module Routes
| URI | Controller | Named As | Notes |
|-----|-----------|----------|-------|
| `/billing/invoices` (GET) | `Billing\BillingController::index` | `billing.invoices.index` | Invoice list with server-side filters (search, date_from/date_to, payment_method, per_page, show_cancelled) |
| `/billing/invoices/create` (GET) | `Billing\BillingController::create` | `billing.invoices.create` | New invoice form (lazy-loads fee data per student) |
| `/billing/invoices` (POST) | `Billing\BillingController::store` | `billing.invoices.store` | Save payment |
| `/billing/invoices/{student}/fees` (GET) | `Billing\BillingController::studentFees` | `billing.invoices.student-fees` | Lazy-load fee_due_items for one student (Axios) |
| `/billing/invoices/{collection}/print` (GET) | `Billing\BillingController::print` | `billing.invoices.print` | View/print receipt |
| `/billing/invoices/{collection}/cancel` (POST) | `Billing\BillingController::cancel` | `billing.invoices.cancel` | Cancel receipt |

**Permission middleware:** Every billing route is protected with `->middleware('permission:billing.invoices.*')`. The exact permission string matches the route name. DemoDataSeeder creates roles with granular permissions for each route.

### Staff Routes (custom — same controller, dual URLs)
| URI | Type Filter | Named As |
|-----|-------------|----------|
| `/teachers/*` | `type=teaching` | `teachers.*` |
| `/employees/*` | `type=non_teaching` | `employees.*` |

**Important:** Both route groups point to **the same `StaffController`**. The `resolveType()` method checks the route name (`teachers.*` vs `employees.*`) to determine which type to filter. This avoids duplicating controller logic.

The staff routes follow standard resourceful naming: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`.

### Assignment Routes
| URI | Controller | Named As | Notes |
|-----|-----------|----------|-------|
| `/teacher-subject-assignment` | `TeacherSubjectAssignmentController` | `teacher-subject-assignment.*` | index, create, store, update, cancel |
| `/class-teacher-assignment` | `ClassTeacherAssignmentController` | `class-teacher-assignment.*` | index, create, store, update, cancel |

### Exam Module Routes
| URI | Controller | Named As | Notes |
|-----|-----------|----------|-------|
| `/exams/schedules` | `Exam\ExamScheduleController` | `exam.schedules.*` | index, create, store, edit, update, togglePublish (no destroy route) |
| `/exams/marks` | `Exam\ExamMarkController` | `exam.marks.*` | index (marks entry page), store (upsert marks) |
| `/exams/marks/enrollments` | `Exam\ExamMarkController::enrollments` | `exam.marks.enrollments` | AJAX endpoint for student list per schedule+section |
| `/exams/results` | `Exam\ExamResultController` | `exam.results.*` | index (paginated results), student (show), print |
| `/exams/grade-boundaries` | `Exam\ExamGradeBoundaryController` | `exam.grade-boundaries.*` | index, store, update, destroy (modal CRUD) |

**Important:** Every route has `->middleware('permission:...')`. The `exam.schedules` has no destroy route — schedules are historical and deletion would orphan marks.

### Auth Routes (`routes/auth.php`)
Standard Laravel Breeze auth routes: login, register, password reset, email verification, confirmable password.

---

## 7. Key Architecture Decisions

### 7.1 Single Staff Table (Teacher/Employee Merge)
Teachers and employees share one `staff` table with a `type` enum (`teaching` / `non_teaching`). This avoids table duplication. The controller uses the same code path, filtering by type. Routes are separate for UX (`/teachers` vs `/employees`) but hit the same controller methods.

### 7.2 Nepali Date Handling
- **Storage:** All dates stored in DB as AD (Gregorian) — standard `date` or `string` columns.
- **Display:** Accessors convert AD → BS on read.
- **Input:** Mutators convert BS → AD on write.
- **Gotcha:** Do not add `$casts = ['date' => 'date']` on date fields that already have accessors/mutators — the cast will override the mutator. Use `$casts` only for non-date fields.
- **Validation:** Cannot use Laravel's `after_or_equal` on BS dates. Validate manually where needed.

### 7.3 Address Pattern
Both `students` and `staff` store duplicate address fields for permanent (`province_id`, `district_id`, `municipal_id`, `ward`, `tole`) and current (`cu_*` prefix). This is intentional — a person's permanent and current addresses often differ.

### 7.4 Student Academic Records (Critical)
The `students` table does **NOT** have `grade_id`, `section_id`, or `academic_year_id` columns. These are stored in `student_academic_records` because a student's grade/section changes each year. Never query `Student::where('grade_id', ...)` — always use `StudentAcademicRecord::with('student')->where('grade_id', ...)`.

**Gotcha:** The `Student` model's `$fillable` historically contained `grade_id`, `section_id`, `academic_year_id` — these are dead columns that don't exist in the DB. They have been removed. If you see them in old code, they were silently ignored by Laravel.

### 7.5 Discountable Flag on Fee Types
The `fee_types` table has a `discountable` boolean column. When `discountable = false`, the fee type is **excluded from all discount calculations**. This is important for fees like exam fees or government levies where discounts should never apply.

In `FeeAssignmentService`, the discount loop checks:
```php
if ($structure->feeType->discountable) {
    // apply best discount
}
```
Non-discountable fees always use `discount_percent = 0` and `discount_amount = 0`.

### 7.6 Modal CRUD Pattern (for simple resources)
Resources like StudentType, StudentCategory, Section, Subject, Grade, FeeType, FeeStructure, FeeDiscount, Vehicle, TransportRoute, TransportStation use an **in-page modal CRUD** pattern:
- `Index.vue` — Lists all records, has "Create" button, inline edit/delete actions.
- `CreateModal.vue` — Modal form (opens on "Create").
- `EditModal.vue` — Modal form (opens on edit icon).
- `DeleteModal.vue` — Confirmation dialog for deletes (some resources).
- Delete is sometimes handled via an inline confirmation dialog (no separate file).

### 7.7 Full-Page CRUD Pattern (for complex resources)
Resources like Staff (Teachers/Employees), Students, TeacherSubjectAssignment, ClassTeacherAssignment, and FeeCollection use **full-page** create/edit forms:
- `Index.vue` — Paginated table with filters, search, per-page selector.
- `Create.vue` — Full-page form with sections/tabs.
- `Edit.vue` — Full-page form, pre-populated.
- `Show.vue` — Read-only detail view with all information.

---

## 8. Vue Component Reference

### Layout Components
| Component | Purpose |
|-----------|---------|
| `AuthenticatedLayout.vue` | Main layout: Navbar (fixed top) + Sidebar (fixed left) + Footer + `<slot>` for page content |
| `GuestLayout.vue` | Minimal layout for login/register pages |
| `Guest.vue` | Alternative guest layout |

### UI Components
| Component | Purpose |
|-----------|---------|
| `Sidebar.vue` | Desktop sidebar (collapsible, w-64 ↔ w-16) + mobile drawer with backdrop |
| `SidebarContent.vue` | Navigation menu configuration + rendering, auto-highlights active module |
| `Navbar.vue` | Fixed top bar: sidebar toggle, search, user menu with profile/logout |
| `Footer.vue` | Copyright, responsive mobile nav buttons |
| `Breadcrumb.vue` | Breadcrumb navigation from Inertia page props |
| `DataTable.vue` | Full-featured data table with sorting and search |
| `Table.vue` | Simpler table component |
| `TablePagination.vue` | Inertia-aware pagination links with page info |
| `PerPageSelect.vue` | Dropdown to change items per page (10/25/50/100) |
| `SearchFilter.vue` | Debounced search input with filter dropdowns |
| `Modal.vue` | Reusable modal wrapper with transition animations |
| `TextInput.vue` | Styled text input with icon support |
| `InputError.vue` | Validation error message display |
| `InputLabel.vue` | Styled form label |
| `PrimaryButton.vue` | Indigo primary action button |
| `SecondaryButton.vue` | Outline/gray secondary button |
| `DangerButton.vue` | Red danger/delete button |
| `Checkbox.vue` | Styled checkbox input |
| `AddressSelect.vue` | Province → District → Municipality cascading dropdown (used in student/staff forms) |
| `UserModal.vue` | User profile/edit modal |
| `ApplicationLogo.vue` | School logo component |

### Composables
| Composable | Purpose |
|-----------|---------|
| `useSearch.js` | Local client-side search with debounce, global event emitter pattern |
| `usePermission.js` | `can()`, `canAny()`, `canAll()`, `hasRole()`, `hasAnyRole()` using Spatie permission data from Inertia props | **Note:** Requires `HandleInertiaRequests.php` to share `auth.roles` and `auth.permissions` (currently commented out — see Blockers below) |

### Sidebar Menu Structure
The navigation is defined in `SidebarContent.vue` as a `modules` array with this hierarchy:

```
Menu
├── Dashboard                    → /dashboard
├── Academic                     → expandable
│   ├── Academic Year            → /academicYear
│   ├── Classes                  → /grades
│   ├── Sections                 → /sections
│   ├── Subjects                 → /subjects
│   └── Assign Marks             → /grade/subject/marks
├── Students                     → expandable
│   ├── Admission                → /students
│   ├── Student Types            → /student-types
│   ├── Categories               → /student-categories
│   └── Attendance               → /attendance (placeholder — not implemented yet)
├── Staff                        → expandable (with nested children)
│   ├── Teachers                 → expandable
│   │   ├── All Teachers         → /teachers
│   │   ├── Assign Subject       → /teacher-subject-assignment
│   │   └── Class Teacher        → /class-teacher-assignment
│   └── Employees                → /employees
├── Transport                    → expandable
│   ├── Vehicles                 → /vehicles
│   ├── Routes                   → /transportation/routes
│   └── Station                  → /transportation/stations
├── Fee Setup                    → expandable
│   ├── Fee Types                → /fee/types
│   ├── Fee Structure            → /fee/structures
│   ├── Discounts                → /fee/discounts
│   └── Fee Assignment           → /fee/assignments
├── Billing                      → expandable
│   └── Student Billing          → /billing/invoices
├── Exams                          → expandable
│   ├── Exam Schedule             → /exams/schedules
│   ├── Marks Entry               → /exams/marks
│   ├── Results                   → /exams/results
│   └── Grade Boundaries          → /exams/grade-boundaries
└── Settings                     → expandable
    └── Profile                  → /profile
```

### Page File Organization (`resources/js/Pages/`)
```
Pages/
├── AcademicYear/                → Index.vue (modal CRUD)
├── Auth/                        → Breeze auth pages (login, register, etc.)
├── Dashboard.vue
├── Billing/
│   └── StudentBilling/          → Index.vue (server-side filters, date range), Create.vue (lazy-load fee data, advance, discount), Receipt.vue (A5 print)
├── Fee/
│   ├── Assignment/              → Index.vue (month-by-month fee_due_items breakdown)
│   ├── Discount/                → Index.vue, CreateModal.vue, EditModal.vue (academic year support)
│   ├── Structure/               → Index.vue, CreateModal.vue, EditModal.vue
│   └── Type/                    → Index.vue, CreateModal.vue, EditModal.vue
├── Grade/                       → Index.vue, CreateModal.vue, EditModal.vue
├── GradeSubjectMarks/           → Index.vue
├── Profile/
├── Section/                     → Index.vue (modal CRUD)
├── Staffs/
│   ├── Employees/               → Index.vue, Create.vue, Edit.vue, Show.vue, DeleteModal.vue
│   └── Teachers/
│       ├── ClassTeacherAssignment/ → Index.vue, Create.vue
│       ├── SubjectAssignment/      → Index.vue, Create.vue
│       ├── Create.vue
│       ├── DeleteModal.vue
│       ├── Edit.vue
│       ├── Index.vue
│       └── Show.vue
├── Students/                    → Index.vue, Create.vue, Edit.vue, Show.vue, DeleteModal.vue
├── StudentCategory/             → Index.vue (modal CRUD)
├── StudentType/                 → Index.vue (modal CRUD)
├── Subject/                     → Index.vue (modal CRUD)
├── Transport/
│   └── Vehicles/
│       ├── Routes/              → Index.vue, CreateModal.vue, EditModal.vue, DeleteModal.vue
│       ├── Stations/            → Index.vue, CreateModal.vue, EditModal.vue, DeleteModal.vue
│       ├── CreateModal.vue
│       ├── DeleteModal.vue
│       ├── EditModal.vue
│       └── Index.vue
├── Exams/
│   ├── GradeBoundaries/       → Index.vue, CreateModal.vue, EditModal.vue
│   ├── Schedules/             → Index.vue (publish toggle, marks_exists flag), Create.vue (cascading grade dropdown), Edit.vue (locked when marks exist)
│   ├── Marks/                 → Index.vue (subject/student/schedule 4-level cascade, step=any on inputs, enrollment check)
│   └── Results/               → Index.vue (paginated, AJAX student loading, grade-boundary pass/fail), Show.vue (report card with NG GPA), Print.vue (A5 CSS, grade-only cells, teacher's remarks)
└── Welcome.vue
```

### Flash Message Pattern
Flash messages are handled globally in `AuthenticatedLayout.vue`:
```vue
import { usePage } from '@inertiajs/vue3'
const page = usePage()
watch(() => page.props.flash, (val) => {
    if (val?.success || val?.error) {
        flash.value = val
        clearTimeout(flashTimer)
        flashTimer = setTimeout(() => { flash.value = null }, 5000)
    }
}, { deep: true, immediate: true })
```
- Success flash: green toast at top-right
- Error flash: red toast at top-right
- Auto-dismiss after 5 seconds
- Manual dismiss via X button

---

## 9. Fee & Billing Module Architecture — Complete Design

### 9.1 Domain Model

The fee system follows a **policy → structure → assignment → collection** pipeline:

```
FeeType (policy)
  └── tax_percent, refundable, fineable, discountable   ← rules for this fee category
       │
       ▼
FeeStructure (pricing)
  └── amount = Rs. X for [fee_type × grade × academic_year]
       │
       ▼
FeeAssignment (student obligation) ← GENERATED in bulk
  └── original_amount    ← from structure
  └── discount_amount    ← from discount rules (best single discount)
  └── tax_amount         ← computed: (original - discount) × (tax_percent / 100)
  └── final_amount       ← original - discount + tax
  └── tax_percent        ← SNAPSHOT copied from fee_type (never changes)
  └── refundable         ← SNAPSHOT copied from fee_type (never changes)
  └── fineable           ← SNAPSHOT copied from fee_type (never changes)
       │
       ▼
Collection (payment receipt) ← BILLING MODULE
  └── items[]            ← links to assignments, records amount_paid
  └── supports CANCELLATION with reason + refund tracking
  └── Period-based: covers a date range (from_miti → to_miti)
      Monthly fees = base_amount × months_in_period
```

### 9.2 Tax Handling — Design Decision

After researching Nepal's VAT laws and international accounting standards:

> **"VAT is calculated on the net selling price — the price after discounts."**
> — Inland Revenue Department, Nepal (VAT Act 2052)

> **"Sales tax applies to the actual amount paid by the customer. Tax authorities treat discounts as reducing the sale price before tax."**
> — Standard tax compliance across jurisdictions (IRS, HMRC, Nepal IRD)

**Why tax is calculated AFTER discount:**
Tax is on the actual transaction value — what the customer truly pays. A discount reduces what the customer pays, so the taxable amount goes down accordingly. Taxing the original amount would mean the school pays tax on money it never collected, which is incorrect both legally and logically.

**Correct formula:**
```
discountable_amount = original_amount - discount_amount    ← actual value being paid
tax_amount          = discountable_amount × (tax_percent / 100)
final_amount        = discountable_amount + tax_amount
```

**Worked example:**
| Item | Value |
|------|-------|
| Original fee | 10,000 |
| Discount (10%) | −1,000 |
| Taxable amount | 9,000 |
| Tax (13%) | 1,170 |
| **Final amount** | **10,170** |

### 9.3 Discountable Flag

The `fee_types.discountable` boolean controls whether a fee type participates in discount calculations:

```php
// In FeeAssignmentService:
if ($structure->feeType->discountable) {
    // Apply best single discount
} else {
    // Skip discount — always 0%
}
```

**Why this exists:** Some fee types (e.g., Exam Fee, Government Tax, Insurance) should never have discounts applied. Rather than making complex exclusion rules, each fee type has a simple `discountable` toggle.

**Default:** `true` (most fees are discountable).

---

### 9.4 Snapshot Pattern (Critical for Audit)

**Why `tax_percent` stored on BOTH `fee_types` AND `fee_assignments`:**

`fee_types.tax_percent` = the current policy (can change freely)
`fee_assignments.tax_percent` = what was actually applied at generation time (never changes)

**Scenario:** The school sets tuition tax to 13% in 2082 and generates assignments. Next year (2083), they change it to 0% (exempt). Without the snapshot:
- All 2082 assignments would appear to have 0% tax if someone looks at the fee type's current value
- The `tax_amount` column would be correct, but anyone reading a report would see the wrong rate
- Auditors would flag the discrepancy

With the snapshot pattern:
- 2082 assignments show `tax_percent = 13` (the rate that was actually applied)
- 2083 assignments show `tax_percent = 0` (the new rate)
- The `fee_types` table can change freely for the next year without affecting historical records

**Same logic applies to `refundable` and `fineable`** — these are snapshots on `fee_assignments`, copied from `fee_type` at generation time.

### 9.5 Discount Logic

Fee discounts use **"best single discount"** — not stacking. If a student qualifies for multiple discounts (e.g., Teacher Child category at 75% AND Scholarship type at 50%), only the single best discount is applied (75% in this example).

```php
// In FeeAssignmentController::generate():
// Discount mode: best_single (not stacked)
// A student gets either a category-based OR type-based discount, whichever is better
```

### 9.6 Receipt Cancellation

Receipts support cancellation (not deletion) for audit trail integrity:

1. Cashier clicks **"Cancel Receipt"** on the receipt page
2. Selects a reason from a predefined list or types a custom reason
3. Optionally enters a refund amount (if money was returned)
4. On confirmation:
   - `fee_collections` updated: `cancelled_at`, `cancellation_reason`, `cancelled_by`, `refund_amount`
   - All `fee_collection_items` reverse their `amount_paid` from `fee_assignments.paid_amount`
   - `fee_assignments.status` recalculated (paid → partial/pending)
5. The receipt is preserved in the system with a "CANCELLED" watermark — nothing is deleted

**Important:** A cancelled receipt's data remains fully visible. The original amounts, items, and payment method are all preserved for audit purposes.

### 9.7 Partial Payment Handling

The FeeCollection Create page allows cashiers to:
- Select individual fee items to collect against
- Enter a **custom amount** per item (can be less than the balance)
- The total updates dynamically based on entered amounts
- Overpayment (total collected > sum of assignment finals) auto-creates/updates `fee_advances`

### 9.8 Month Visibility & Past/Future Status (Epic 1)

**Month display:** Each monthly row shows both month name and year: `(Ashad 2083)` instead of just `(Ashad)`.

**Past vs future status (`currentBsYear`/`currentBsMonth`):**
- The `BillingController::create()` passes the current BS year/month as Inertia props
- `Create.vue:buildFeeRows()` compares each month against the current BS date
- Past month, unpaid → badge shows **Due: Rs. X** (amber)
- Future month, unpaid → badge shows **Pending** (grey)
- Any paid amount → badge shows **Due: Rs. X** regardless of past/future

**Fee table visibility:** The fee table wrapper and summary section only render when `fromMiti && toMiti` are both set. Previously, rows appeared even without dates.

### 9.9 Overlap Check — Paid Amount Display Fix

**Critical accounting bug fix in 3 locations:**

The overlap check divides `amount_paid` by the item's own month count instead of the collection's total month span.

```js
// buildFeeRows() + recalcFees() — Create.vue
const itemMonths = Math.max(1, Math.round(ci.fee_amount / monthly))
monthPaid += ci.amount_paid / itemMonths
```

```php
// BillingController::store()
$itemMonths = max(1, (int) round($oi->fee_amount / max($effectiveMonthlyRate, 1)));
$alreadyPaid += $oi->amount_paid / $itemMonths;
```

**Why this matters:** Previously, a collection spanning 3 months with items each at `amount_paid=2200` was divided by 3 (collection months), yielding `733/mo` instead of `2200/mo`. The fix uses the item's own `fee_amount / monthlyRate` to determine how many months that item covers.

**Duplicate toolbar removed:** Bottom toolbar on Receipt.vue was removed. Single toolbar has Back to Invoices, New Invoice (left), Cancel, Print Invoice (right).

### 9.10 Fee Assignment as Source of Truth in Billing

**Problem:** The original billing flow looked up `fee_structures.amount` directly, ignoring any discount or tax applied during fee assignment generation. A student with 75% scholarship would still be billed the full amount.

**Solution:** `BillingController@store` now reads `fee_assignments.final_amount` (which includes system-calculated discount + tax) instead of `fee_structures.amount`:

```php
// BillingController@store — key change
$assignment = FeeAssignment::where('student_id', $student->id)
    ->where('fee_type_id', $feeStructure->fee_type_id)
    ->where('academic_year_id', $validated['academic_year_id'])
    ->first();

if (!$assignment) {
    continue; // Skip fee types with no assignment
}

$effectiveMonthlyRate = $assignment->final_amount / $yearMonths;
$billedAmount = $isMonthly
    ? round($effectiveMonthlyRate * $monthsForItem, 2)
    : $assignment->final_amount;
```

**Frontend (Create.vue):** The `buildFeeRows()` function also uses `fee_assignments.final_amount`:

```js
const effectiveMonthly = hasAssignment
    ? fa.final_amount / props.academicYearMonths
    : rawMonthly
```

**Key behavior:**
- Fee types with no assignment are **skipped** in billing (enforces that assignments must exist)
- `fee_assignments.final_amount` is the single source of truth — includes any system-applied discount and tax
- The `effectiveMonthlyRate` is `final_amount ÷ yearMonths`, distributed across individual billing months
- Backend ignores frontend-sent amounts for the base calculation (backend-authoritative)

### 9.11 Auto-Print After Submission

After creating an invoice, `BillingController::store()` redirects with `?auto_print=1` query parameter. `Receipt.vue` checks `window.location.search` on mount and auto-calls `window.print()` after a 500ms delay. The A5 print CSS includes:
```css
@page { size: A5; margin: 5mm; }
tr { page-break-inside: avoid; }
```

### 9.12 Date Filter on Index.vue

The billing invoice list supports server-side filtering via Inertia query params:

```
GET /billing/invoices?search=ram&academic_year_id=2&payment_method=cash
    &date_from=2083-01-01&date_to=2083-03-01&per_page=25&show_cancelled=true
```

| Param | Column | Type |
|-------|--------|------|
| search | `receipt_no` LIKE or student name | string |
| academic_year_id | `academic_year_id` | integer FK |
| payment_method | `payment_method` | enum (cash/bank/online) |
| date_from | `payment_date_bs >=` | BS date string |
| date_to | `payment_date_bs <=` | BS date string |
| per_page | pagination limit | integer (1-100) |
| show_cancelled | `cancelled_at` IS NOT NULL filter toggle | boolean |

**Layout:** Two-row responsive grid. Row 1: Search (col-span-4), Academic Year (3), Payment Method (2), Rows (1), Show Cancelled checkbox (2). Row 2: From Date (4), To Date (4), Apply button (2), Reset button (2).

**Fix applied July 2026:** Was filtering by `from_miti`/`to_miti` (billing period), changed to `payment_date_bs` (actual payment date).

### 9.13 Manual Discount at Billing Time

Cashiers can apply a **one-time concession** (manual discount) when creating a receipt. This is separate from the system-calculated discount on fee assignments.

**Validation (`BillingStoreRequest`):**
```php
'discount_amount' => 'nullable|numeric|min:0',
'discount_reason' => 'required_if:discount_amount,>0|string',
```

**Flow:**
1. Cashier enters `discount_amount` (number input) in the amber-colored "Concession / Discount" box
2. When `discount_amount > 0`, a mandatory `discount_reason` text input appears
3. `BillingController@store` appends discount info to the remarks field:
   ```php
   if ($discountAmount > 0 && $discountReason) {
       $discountNote = 'Discount (Rs. ' . number_format($discountAmount, 2) . '): ' . $discountReason . '.';
       $remarks = $remarks ? $discountNote . ' ' . $remarks : $discountNote;
   }
   ```
 4. `CollectionService::collect()` subtracts discount and advance from net amount:
    ```php
    $netAmount = ($totalAmt + $pervDueAmt) - $discountAmount - $advanceApplied;
    ```
5. Stored on `fee_collections.discount_amount` for audit trail

**Why mandatory reason:** Schools give concessions for specific reasons (principal's approval, financial hardship). The reason must be documented for audit.

**User tracking:** The `collected_by` field on the collection records who entered the discount. The reason + amount + cashier forms a complete audit trail.

### 9.14 Academic Year on Fee Discounts

**Migration:** `2026_06_23_081451_add_academic_year_id_to_fee_discounts_table.php`

Adds `academic_year_id` (nullable FK) to `fee_discounts`:
- `null` = applies to all academic years (backward compatible with existing data)
- Specific year = applies only to that year

**Model (`FeeDiscount`):**
```php
protected $fillable = ['name', 'type', 'value', 'student_category_id', 'student_type_id', 'academic_year_id', 'is_active'];

public function academicYear()
{
    return $this->belongsTo(AcademicYear::class);
}
```

**Service filter (`FeeAssignmentService`):**
```php
$discounts = FeeDiscount::where('is_active', true)
    ->where(function ($q) use ($academicYearId) {
        $q->where('academic_year_id', $academicYearId)
            ->orWhereNull('academic_year_id');
    })
    ->get();
```

**UI:**
- `CreateModal.vue` — Academic Year dropdown (optional, can leave blank for "all years")
- `EditModal.vue` — Academic Year dropdown with pre-selected value
- `Index.vue` — Displays "Academic Year" column showing year name or "All Years"

### 9.15 Flat Discount Proportional Distribution

**The bug:** Old code divided a flat discount by each individual fee type's annual amount independently, causing over-discount.

Example: Flat Rs. 5000 with Tuition 60,000 and Library 12,000:
- Old: `discount% = 5000/60000 = 8.33%` for Tuition AND `5000/12000 = 41.67%` for Library
- Total discount applied: `5000 + 5000 = 10,000` (double the intended amount)

**The fix — Two-Pass approach:**

```php
// Pass 1: Sum total annual across all discountable fee types
$totalAnnualAmount = 0;
foreach ($structures as $structure) {
    if ($structure->feeType->discountable) {
        $amount = $structure->amount;
        $totalAnnualAmount += $isMonthly ? $amount * $yearMonths : $amount;
    }
}

// Pass 2: For each flat discount, distribute proportionally
if ($d->type === 'flat') {
    $flatPercent = $totalAnnualAmount > 0
        ? ($d->value / $totalAnnualAmount * 100)    // flat as % of total
        : 0;
    // For each fee type:
    $ratio = $annualAmount / $totalAnnualAmount;    // this type's share
    $proportionalFlat = $d->value * $ratio;         // proportional slice
    $discountAmount = min($proportionalFlat, $annualAmount);
}
```

**Correct example:**
| Fee Type | Annual | Share of Total | Flat Discount |
|----------|--------|---------------|--------------|
| Tuition | 60,000 | 60K/72K = 83.3% | 4165 |
| Library | 12,000 | 12K/72K = 16.7% | 835 |
| **Total** | **72,000** | | **5,000** |

### 9.16 Month-Level Previous Due Tracking (Epic 1)

**Problem:** `getPreviousDue()` originally aggregated dues by fee_type_id, losing which specific months are unpaid. The billing form showed a single "Previous Due: Rs. X" line without month granularity.

**Solution (June 2026):** Rewrote `CollectionService::getPreviousDue()` to return per-(student, fee_type, bs_year, bs_month) due items:

```php
// New return format:
[
    'total' => 3000.00,
    'items' => [
        [
            'fee_type_id' => 1,
            'fee_type_name' => 'Monthly Fee',
            'frequency' => 'monthly',
            'fee_assignment_id' => 5,
            'year' => 2083,
            'month' => 1,
            'month_name' => 'Baisakh',
            'monthly_rate' => 1000.00,
            'paid' => 0,
            'amount' => 1000.00,  // remaining due
        ],
        // ... more items
    ],
]
```

**Algorithm:**
1. Get all months in the active academic year (from `start_miti` to `end_miti`)
2. For each fee_assignment with frequency `monthly`:
   - Compute `monthlyRate = final_amount / yearMonths`
   - For each month in the year, check all non-cancelled collections for this student
   - Use `periodsOverlap()` to find collections covering this month
   - Distribute `amount_paid` from overlapping collections using the item's own month count
   - Remaining = monthlyRate - totalPaidForThisMonth
3. Return items where `remaining > 0.01` (floating-point safe comparison)

**Frontend (`Create.vue`):**
- Previous due items are rendered as individual editable rows (not a single read-only line)
- Each row shows: `[Prev Due] Monthly Fee (Baisakh 2083)` with the remaining amount
- Cashier can adjust the amount to collect per month (partial payment of previous due)
- On submit, prev due items are sent with `fee_assignment_id` directly (not `fee_structure_id`)
- Backend processes these through a new code path in `BillingController::store()`

**Key changes:**
| File | Change |
|------|--------|
| `app/Services/Billing/CollectionService.php` | Rewrote `getPreviousDue()`, added `getAllBsMonths()`, `periodsOverlap()` |
| `app/Http/Controllers/Billing/BillingController.php` | Added `fee_assignment_id` handling in `store()` |
| `app/Http/Requests/Billing/BillingStoreRequest.php` | Made `fee_structure_id` nullable, added `fee_assignment_id` and `is_prev_due` validation |
| `resources/js/Pages/Billing/StudentBilling/Create.vue` | Updated `buildFeeRows()`, `submit()`, `totalPaidAmt` computed, template |

**Edge cases handled:**
- Zero previous due: items array is empty, nothing shown
- Partial payment on previous due months: individual month rows show "Due: Rs. X"
- Multiple fee types each with different monthly rates
- Empty academic year (no active year): returns 0 total, empty items
- **Non-monthly fees (yearly, one_time, term):** These are handled as single due items (not per-month). The code checks `frequency !== 'monthly'` and creates a single item with the full remaining balance, then `continue`s past the month-level loop. Without this, a yearly fee of Rs. 2000 would appear as due in every month (Rs. 24,000 total).

**Helper methods:**
```php
private function getAllBsMonths(string $fromMiti, string $toMiti): array
// Returns all months between from and to as [{year, month}]

private function periodsOverlap(string $from1, string $to1, string $from2, string $to2): bool
// Checks if two BS date ranges overlap
```

### 9.17 FeeAdvance (Overpayment / Credit Balance)

When a payment exceeds the total due:
- `FeeAdvance` record is created or updated with the excess balance
- Keyed on `(student_id, academic_year_id)` — one advance per student per year
- Can be applied to future fees or refunded

**Advance Balance Consumption (Epic 2 — June 2026):**

Cashiers can manually apply advance balance against current fees during billing:

1. **BillingController@create()** — loads `Advance` records for all students and passes `advance_balance` in enrollment data
2. **Frontend (Create.vue)** — shows available advance in an indigo box. Cashier enters amount to apply or clicks "Max" to apply full available balance
3. **Cap logic:** `maxAdvanceApplicable = min(advanceBalance, max(remainingDue, 0))` — advance cannot exceed remaining due after discounts
4. **BillingStoreRequest** — validates `advance_applied` (nullable, numeric, min:0)
5. **CollectionService::collect()** — receives `$advanceApplied` parameter, calculates `$cashReceived = $itemTotal - $advanceApplied`, stores actual cash in `total_paid` and advance consumption via balance reduction
6. **Overpayment check fixed** — now accounts for advance + discount: `$effectiveNet = totalAmt + pervDueAmt - advanceApplied - discountAmount`
7. **Audit trail** — advance consumption is recorded in collection `remarks`: "Advance applied: Rs. X.XX."

**Advance consumption on receipt:** The receipt shows `total_paid` as actual cash collected. The advance portion is documented in the remarks. The student's advance balance is reduced immediately in the same transaction.

### 9.18 Table Schemas

#### `fee_types`
| Column | Type | Default | Notes |
|--------|------|---------|-------|
| id | bigint, PK | | |
| name | string | | e.g., "Tuition Fee" |
| code | string, nullable, unique | | e.g., "TUITION" |
| description | text, nullable | | |
| frequency | enum | monthly | monthly, yearly, one_time, term |
| **tax_percent** | decimal(5,2) | 0 | Tax rate for this fee type (0 = exempt) |
| is_active | boolean | true | |
| **refundable** | boolean | false | Can this fee be refunded? (e.g., deposit = yes) |
| **fineable** | boolean | true | Can late fee be charged? |
| **discountable** | boolean | true | Can discounts be applied? (Exam fees = no) |
| timestamps | | | |

#### `fee_structures`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint, PK | |
| fee_type_id | FK → fee_types | |
| grade_id | FK → grades | |
| academic_year_id | FK → academic_years | |
| amount | decimal(10,2) | Amount for this grade |
| timestamps | | |
| UNIQUE | (fee_type_id, grade_id, academic_year_id) | |

#### `fee_assignments`
| Column | Type | Default | Notes |
|--------|------|---------|-------|
| id | bigint, PK | | |
| student_id | FK → students | | |
| fee_type_id | FK → fee_types | | |
| academic_year_id | FK → academic_years | | |
| original_amount | decimal(10,2) | | Before discount |
| discount_percent | decimal(5,2) | 0 | Best single discount % |
| discount_amount | decimal(10,2) | 0 | Computed discount |
| **tax_percent** | decimal(5,2) | 0 | Snapshot from fee_type |
| **tax_amount** | decimal(10,2) | 0 | `(original - discount) × (tax_percent / 100)` |
| final_amount | decimal(10,2) | | `original - discount + tax` |
| paid_amount | decimal(10,2) | 0 | Total paid so far |
| **refundable** | boolean | false | Snapshot from fee_type |
| **fineable** | boolean | true | Snapshot from fee_type |
| due_date_ad | date, nullable | | |
| due_date_bs | string, nullable | | |
| status | enum | pending | pending, partial, paid, waived, overdue |
| remarks | text, nullable | | |
| waived_by | FK → users, nullable | | |
| waived_at | timestamp, nullable | | |
| timestamps | | | |
| UNIQUE | (student_id, fee_type_id, academic_year_id) | | |

#### `fee_due_items`
| Column | Type | Default | Notes |
|--------|------|---------|-------|
| id | bigint, PK | | |
| student_id | FK → students | | |
| fee_type_id | FK → fee_types | | |
| academic_year_id | FK → academic_years | | |
| fee_assignment_id | FK → fee_assignments, nullable | | Source assignment |
| amount | decimal(10,2) | | Base + discount + tax (total with tax) |
| paid_amount | decimal(10,2) | 0 | Running total paid |
| discount_amount | decimal(10,2) | 0 | Discount allocated at billing time |
| is_waived | boolean | false | Whether this due item has been waived |
| waived_by | FK → users, nullable | | Who waived it |
| waived_at | timestamp, nullable | | When it was waived |
| billing_year | integer | | BS year |
| billing_month | integer | | BS month (1-12) |
| status | enum | pending | pending, partial, paid |
| timestamps | | | |
| UNIQUE | (student_id, fee_type_id, academic_year_id, billing_year, billing_month) | | One row per student/fee-type/month |

**Key behavior:** `totalCredit = paid_amount + discount_amount`. If `>= amount` → status=paid. If `> 0` → status=partial. Balance = `max(amount - paid - discount, 0)` (clamped to 0).

#### `fee_collections`
| Column | Type | Default | Notes |
|--------|------|---------|-------|
| id | bigint, PK | | |
| student_id | FK → students | | |
| academic_year_id | FK → academic_years | | |
| receipt_no | string, unique | | Auto: RCP-YYYYMMDD-XXXX |
| bill_no | string, nullable | | BS-Year-Month-Seq (to be deprecated — use receipt_no as primary) |
| from_date | date, nullable | | Billing period start (AD) |
| from_miti | string, nullable | | Billing period start (BS) |
| to_date | date, nullable | | Billing period end (AD) |
| to_miti | string, nullable | | Billing period end (BS) |
| payment_date_ad | date | | |
| payment_date_bs | string | | |
| payable_amount | decimal(10,2) | | Total before adjustments |
| payment_method | enum | cash | cash, bank, online |
| total_paid | decimal(10,2) | | Amount actually paid |
| total_amt | decimal(10,2) | 0 | Sum of billed amounts (remaining balances being collected) |
| payment_amt | decimal(10,2) | 0 | Payment amount received |
| net_amount | decimal(10,2) | 0 | total_amt + perv_due_amt - discount_amount |
| due_amount | decimal(10,2) | 0 | net_amount - total_paid |
| is_due_clear | boolean | true | Whether all items are paid |
| is_bill_clear | boolean | true | Whether bill is fully cleared |
| perv_due_amt | decimal(10,2) | 0 | Previous due included in this receipt |
| **discount_amount** | decimal(10,2) | 0 | Manual concession at billing time |
| **advance_applied** | decimal(10,2) | 0 | Advance balance consumed (Epic 2) |
| **tax_amount** | decimal(10,2) | 0 | Tax component of billed items |
| remarks | text, nullable | | Includes discount reason appended by controller |
| collected_by | FK → users | | Who collected the payment |
| billing_by | string, nullable | | Legacy field |
| grade_id | FK → grades, nullable | | Grade at time of billing |
| section_id | FK → sections, nullable | | Section at time of billing |
| **cancelled_at** | timestamp, nullable | | When cancelled |
| **cancellation_reason** | text, nullable | | Why cancelled |
| **cancelled_by** | FK → users, nullable | | Who cancelled |
| **refund_amount** | decimal(10,2), nullable | 0 | Amount refunded (if any) |
| timestamps | | | |

#### `fee_collection_items`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint, PK | |
| fee_collection_id | FK → fee_collections | |
| fee_assignment_id | FK → fee_assignments, nullable | |
| billing_year | integer | BS year at billing time |
| billing_month | integer, nullable | BS month at billing time |
| particular_name | string | Display name (e.g., "Monthly Fee (Baisakh 2083)") |
| fee_amount | decimal(10,2) | The remaining balance being collected for this item |
| tax_amount | decimal(10,2) | Tax component of fee_amount |
| amount_paid | decimal(10,2) | What was paid for this item |
| discount_amount | decimal(10,2) | Discount allocated to this item |
| due_amount | decimal(10,2) | fee_amount - amount_paid - discount_amount |
| due_clear | boolean | Whether this item's due is cleared |
| fee_clear | boolean | Whether this item is fully cleared |
| narration | text, nullable | |
| timestamps | | |

#### `fee_advances`
| Column | Type | Notes |
|--------|------|-------|
| id | bigint, PK | |
| student_id | FK → students | |
| academic_year_id | FK → academic_years | |
| balance | decimal(10,2) | Credit balance |
| remarks | text, nullable | |
| timestamps | | |
| UNIQUE | (student_id, academic_year_id) | |

### 9.18 Transport Fee Auto-Generation

Transport fees are calculated automatically when a student is admitted — no separate action needed.

**How it works:**

1. Admin creates a **Fee Type** with `code = 'TRANSPORT'`
2. When a student is **admitted** (or updated with transport changes):
   - Grade-based fee assignments are auto-created via `FeeAssignmentService`
   - The system checks the student's `transportation` record
   - If transport exists with a station that has a fee → a transport fee assignment is created
   - The `transport_stations.fee` is used as `original_amount`
   - No discount is applied to transport fees
   - Tax is calculated using the TRANSPORT fee type's `tax_percent`
   - All snapshot fields (`tax_percent`, `refundable`, `fineable`) are copied from the fee type

**Idempotency:** Re-running reconciliation will not duplicate assignments. The system checks for an existing assignment with the same `(student_id, fee_type_id, academic_year_id)` combination.

**Edge cases handled:**
- No TRANSPORT fee type exists → silently skipped
- Student has no transport → skipped
- Student has transport but no station assigned → skipped
- Station has no fee set → skipped
- Transport changes mid-year → update transport assignment, regenerate (only new/changed records affected)

**No fee_structure needed:** Unlike grade-based fees, transport uses the station fee directly. The `fee_structures` table is not involved.

### 9.20 Receipt Page Architecture

The receipt page is a **print-first standalone Vue component** that renders an A5-sized invoice. It does NOT use `AuthenticatedLayout` — it is self-contained for clean printing without sidebar/navbar interference.

#### Canonical File

`resources/js/Pages/Billing/StudentBilling/Receipt.vue` (~352 lines) — the only receipt file; `Collection/Receipt.vue` was removed in June 2026.

#### Print CSS Configuration

Print styles are in a **non-scoped `<style>` block** (Vue scoped styles don't apply during print). The key difference from screen styles:

```css
@media print {
    @page { size: A5; margin: 0; }
    body { background: white; margin: 0; padding: 0; }
    .no-print { display: none !important; }
    * { font-size: 7pt !important; }
    h1, .text-2xl { font-size: 10pt !important; margin: 0 !important; }
    #invoice {
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        margin: 0;
        padding: 3mm !important;
    }
    .max-w-\[148mm\] { max-width: 100% !important; }
    table { page-break-inside: auto; }
    tr { page-break-inside: avoid; }
}
```

- **`@page { margin: 0; }`** — Suppresses browser print headers (URL, date, page title) by removing the margin area where they render. Works in Chrome/Chromium.
- **A5 page size** (148mm × 210mm) — standard billing receipt format
- **All font sizes reduced** for print (base 7pt, headers 10pt/8.5pt) to fit content on one A5 page
- **Spacing condensed** — padding/margin overrides to minimize page waste
- **Toolbar, cancel modal, transitions** — all wrapped in `.no-print`
- **`#invoice`** — shadowless, borderless, border-radius reset to 0 in print

#### Font & Label Conventions

The receipt uses **Tailwind `font-medium`** (weight 500) for all label text instead of `<strong>` tags. All 10 `<strong>` elements were replaced with `<span class="font-medium">`. This ensures consistent, non-heavy label appearance:

- School name header: `font-medium uppercase`
- "Fee Receipt" heading: `font-medium uppercase`
- Labels: `font-medium` (Receipt No, Reference No, Date, Student Name, Class, etc.)

#### Signature Section

The signature area uses a `grid grid-cols-2` layout with **"Received By"** on the left and **"Nitesh Dhakal"** on the right:

```
┌──────────────────────┬──────────────────────┐
│ Received By          │  Nitesh Dhakal       │
│ ______________       │  ______________      │
└──────────────────────┴──────────────────────┘
```

- "Received By" shows the actual collector's name (from `collection.billing_by` or `collection.collected_by.name`), falling back to `______________`
- "Nitesh Dhakal" replaces the old "Authorized Signature" label (permanent default)

#### Student Info

- **Parent row removed** — not needed on receipt; only Student Name, Class, Student Code, and Period are shown
- Period is right-aligned on the same row as Student Code

#### Auto-Print Flow

```
BillingController::store() → redirect with ?auto_print=1
                            → Receipt.vue onMounted()
                            → window.print() after 500ms
```

The `print()` method in the controller loads the collection with:
```php
$collection->load([
    'student.academicRecords' => fn($q) => $q->with(['grade', 'section']),
    'student.parentDetail',
    'items.feeAssignment.feeType',
    'collectedBy',
    'academicYear',
    'grade',
    'section',
]);
```

**School info** comes from shared Inertia props (`usePage().props.school`), populated by `HandleInertiaRequests` middleware from `.env` values.

#### Tax Display on Receipt

The `totalTax` computed reads `item.tax_amount` directly from the database (the value computed by `CollectionService::collect()` at store time). This guarantees consistency with what was actually charged:

```js
const totalTax = computed(() => {
    return items.value.reduce((sum, item) => {
        return sum + Number(item.tax_amount || 0)
    }, 0)
})
```

This avoids recalculation drift between the create form and the receipt display.

#### Template Structure

```
<div class="mx-auto max-w-[148mm]">
  <div class="no-print">        ← toolbar (back, new, cancel, print buttons)
  <div id="invoice">            ← printable content
    <div class="watermark">     ← "CANCELLED" overlay (if cancelled)
    <div class="letterhead">    ← school name (font-medium), address, phone, email
    <div class="receipt-info">  ← receipt no, reference no, dates (AD + BS)
    <div class="student-info">  ← student name, class, code, period
    <table>                     ← fee items + summary rows
    <div class="amount-words">  ← total paid in Nepali words
    <div class="payment-info">  ← payment method, remarks (capitalized)
    <div class="cancellation">  ← cancel details (if cancelled)
    <div class="signature">     ← grid: Received By (left), Nitesh Dhakal (right)
    <div class="footer">        ← "This is a computer-generated receipt."
  </div>
</div>
<transition name="fade">        ← cancel confirmation modal (no-print)
```

#### Cancellation Modal

A confirmation modal with a predefined reason dropdown (Wrong amount, Duplicate payment, Wrong student, Payment method error, Parent request, Other) plus a refund amount field. On confirm, posts to `billing.invoices.cancel` via Inertia.

#### Key Data Fields on Receipt

| Field | Source | Notes |
|-------|--------|-------|
| `school.*` | `usePage().props.school` | From `.env` via middleware |
| `collection.receipt_no` | `fee_collections.receipt_no` | Format: RCP-YYYYMMDD-XXXX |
| `collection.total_paid` | `fee_collections.total_paid` | Actual cash collected |
| `collection.total_amt` | `fee_collections.total_amt` | Sum of billed amounts |
| `collection.perv_due_amt` | `fee_collections.perv_due_amt` | Previous due collected |
| `collection.net_amount` | `fee_collections.net_amount` | total_amt + perv_due - discount - advance_applied |
| `collection.due_amount` | `fee_collections.due_amount` | net_amount - total_paid |
| `collection.discount_amount` | `fee_collections.discount_amount` | Manual concession |
| `collection.advance_applied` | `fee_collections.advance_applied` | Advance balance consumed |
| `item.fee_amount` | `fee_collection_items.fee_amount` | Billed amount per item |
| `item.amount_paid` | `fee_collection_items.amount_paid` | Paid amount per item |
| `item.tax_amount` | `fee_collection_items.tax_amount` | Tax component (backend-computed) |
| `item.fee_assignment.tax_percent` | `fee_assignments.tax_percent` | Snapshot of tax rate |

#### numberToWords Helper

Converts the total paid amount to Nepali number words (supports up to Crore):
```
"One Thousand Two Hundred Thirty Four Rupees Only"
```

### 9.21 Billing Data Integrity Fixes (Epic 7 — June 2026)

**Why these fixes were needed:** Five bugs were discovered that caused incorrect financial calculations:

**E7-T1 — Non-monthly fees under-billed in `CollectionService::collect()`**

The `billedFeeAmount` for non-monthly fees (yearly, one_time, term) was calculated as `$baseAmount` where `$baseAmount = $assignment->final_amount / $yearMonths`. For example, a yearly fee of Rs. 2000 became Rs. 2000/12 = Rs. 167 per receipt.

**Fix:** When `isMonthly = false`, use `$assignment->final_amount` directly:
```php
if ($isMonthly) {
    $billedFeeAmount = $baseAmount * $itemMonths;
} else {
    $billedFeeAmount = $assignment->final_amount;
}
```

**E7-T2 — Non-monthly fees in `getPreviousDue()`**

Previously, all assignments entered the month-level loop. Non-monthly fees had `$monthlyRate = $assignment->final_amount`, causing them to appear as due in every month of the year. A Rs. 2000 exam fee would show as Rs. 2000 × 12 = Rs. 24,000 due.

**Fix:** Non-monthly fees are handled before the month-level loop:
```php
if (!$isMonthly) {
    $remaining = max($assignment->final_amount - $assignment->paid_amount, 0);
    if ($remaining > 0.01) {
        $dueItems[] = [
            // ... single due item with full remaining balance
        ];
        $total += $remaining;
    }
    continue; // Skip month-level iteration
}
```

**E7-T3 — `netAmount` must subtract advance applied**

The receipt's `net_amount` was `totalAmt + pervDueAmt - discountAmount`. It did not account for advance applied, so the receipt showed a higher net amount than the actual cash collected.

**Fix:**
```php
$netAmount = ($totalAmt + $pervDueAmt) - $discountAmount - $advanceApplied;
```

**E7-T4 — `perv_due_amt` hardcoded to 0**

In `Create.vue:submit()`, `form.perv_due_amt = 0` was always sent, so the receipt's previous due line was always zero even when prev_due items were paid.

**Fix:**
```js
form.perv_due_amt = visibleFeeRows.value
    .filter(r => r.isPrevDue)
    .reduce((s, r) => s + Number(r.amount_paid || 0), 0)
```

**E7-T5 — `months` hardcoded to 1 for non-monthly fees**

Every item sent `months: 1`, but for non-monthly fees, the billed amount in `collect()` was `baseAmount * 1 = final_amount / yearMonths` — effectively the same as the non-monthly under-billing bug (E7-T1) but at the frontend level.

**Fix:**
```js
months: row.frequency === 'monthly' ? 1 : monthsCount.value,
```

### 9.22 Billing Validation (Epic 8 — June 2026)

**Why these validations were needed:** The billing form allowed invalid submissions that could corrupt data — reverse chronological dates, student-grade-section mismatches, silent fee item failures, and missing discount reasons.

**E8-T1 — Reverse chronology validation**

Backend: `BillingStoreRequest` adds a custom rule on `to_miti`:
```php
'to_miti' => [
    'required',
    'string',
    function ($attribute, $value, $fail) {
        if ($this->from_miti && $value < $this->from_miti) {
            $fail('"To Miti" must be the same as or after "From Miti". Reverse chronological order is not allowed.');
        }
    },
],
```

BS dates in `YYYY-MM-DD` format are lexicographically comparable, so no date parsing is needed.

Frontend: `Create.vue` adds two computed properties:
- `isDateRangeValid` — returns `toMiti >= fromMiti`
- `dateRangeError` — returns error string when invalid

The submit button is disabled when `!isDateRangeValid`, and a red error message is shown below the button.

**E8-T2 — Student-grade-section enrollment validation**

`BillingStoreRequest` adds a custom rule on `student_id`:
```php
'student_id' => [
    'required',
    'exists:students,id',
    function ($attribute, $value, $fail) {
        $exists = StudentAcademicRecord::where('student_id', $value)
            ->where('academic_year_id', $this->academic_year_id)
            ->where('grade_id', $this->grade_id)
            ->where('section_id', $this->section_id)
            ->exists();
        if (!$exists) {
            $fail('Student is not enrolled in the selected grade/section for this academic year.');
        }
    },
],
```

This prevents a user from selecting a student that doesn't belong to the currently selected grade/section/academic_year combination.

**E8-T3 — Auto-generate missing fee assignments**

Previously, `BillingController@store()` silently skipped any fee item that had no `fee_assignment` record:
```php
if (!$assignment) continue;  // Silent failure — no feedback to user
```

Now, when an assignment is missing, the controller calls `FeeAssignmentService::generateForStudent()` to create it on the fly, then retries the lookup:
```php
if (!$assignment) {
    $this->feeAssignmentService->generateForStudent(
        $student,
        $validated['academic_year_id'],
        $validated['grade_id']
    );
    $assignment = FeeAssignment::where('student_id', $student->id)
        ->where('fee_type_id', $feeStructure->fee_type_id)
        ->where('academic_year_id', $validated['academic_year_id'])
        ->first();
    if (!$assignment) continue;
    session()->flash('warning', 'Some fee items did not have assignments and were auto-generated. Please verify before next billing.');
}
```

The Amber warning flash notifies the user that assignments were missing and were auto-generated, so they can verify before next billing.

**Flash warning display:** The `HandleInertiaRequests` middleware now shares `'warning'` alongside `'success'` and `'error'`:
```php
'flash' => [
    'success' => fn () => $request->session()->get('success'),
    'error' => fn () => $request->session()->get('error'),
    'warning' => fn () => $request->session()->get('warning'),
],
```

The `AuthenticatedLayout.vue` renders an Amber-themed flash banner for warnings.

**E8-T4 — Discount reason client-side validation**

`Create.vue:submit()` now validates `discount_reason` before posting:
```js
if (form.discount_amount > 0 && !form.discount_reason.trim()) {
    form.errors.discount_reason = 'Reason is required when discount is applied.'
    return
}
```

This catches the error before the server round trip, providing immediate feedback.

### 9.23 FeeDueItem Architecture (Epic 9 — June 2026)

**Why fee_due_items was needed:** The original billing system relied on month-index math and `FeeAssignment.final_amount / 12` to derive monthly amounts. This caused:
- Transport fees invisible in billing (no FeeStructure record)
- Float precision drift from repeated division
- Mid-year transport enrollment overbilled (charged from Baisakh instead of start month)
- Month-boundary overlap bugs with `periodsOverlap()`
- Difficulty tracking per-month paid/discount amounts

**Solution:** A dedicated `fee_due_items` table that stores one row per (student, fee_type, billing_year, billing_month). This is the **source of truth for what's due each month**, eliminating all month-index math from the billing flow.

#### FeeDueItem Generation (`FeeAssignmentService::createDueItems()`)
Called during:
- Student admission
- Fee reconciliation
- Missing item auto-generation during billing (`BillingController@ensureDueItemsExist()`)

**Algorithm:**
1. For monthly fees: `amount = feeAssignment.final_amount / yearMonths` (one row per month)
2. For non-monthly fees: single row with `amount = feeAssignment.final_amount`, `billing_month = 1`
3. Transport mid-year: only creates rows from `transportation.start_miti` month onward (no pre-start charges)
4. Applies `resolveStudentDiscount()` to determine the single best discount, then distributes that discount across monthly fee rows

#### Single Discount Resolution (`resolveStudentDiscount()`)
Picks exactly ONE discount per student by specificity priority:

```
Priority 1: student_category_id + student_type_id both match  (most specific)
Priority 2: student_category_id only matches
Priority 3: student_type_id only matches
```

Same-priority ties use higher discount value. Discounts NEVER stack.

#### Discount Distribution at Billing Time (`CollectionService::collect()`)
When a manual discount is entered during billing:
1. Looks up `FeeType::where('code', 'MONTHLY_FEE')->first()` for the monthly fee type
2. Filters collection items that match that fee_type_id
3. Distributes discount proportionally based on each monthly item's fee_amount share
4. Last monthly item gets any rounding remainder
5. Updates both `collection_item.discount_amount` and `fee_due_item.discount_amount`

**Why MONTHLY_FEE only:** Discounts at billing time are meant to reduce the monthly tuition obligation. Other fee types (exam, transport, annual) are not discounted at the cashier level.

#### Collection total_amt Fix
`$billedFeeAmount` in `collect()` now uses the **remaining balance** (`max(amount - paid_amount - discount_amount, 0)`) instead of the original `feeDueItem->amount`. This ensures each receipt reflects what's actually being transacted:

- First collection (full payment): `total_amt` = original amount (1980)
- Second collection (clearing due): `total_amt` = remaining balance (380), not original (1980)

#### Balance Clamping
`FeeDueItem::getBalanceAttribute()` uses `max(round(...), 0)` to prevent negative balance display when `paid_amount + discount_amount > amount`.

### 9.24 Transport Fees in Billing Form (Epic 3 — June 2026)

**Why this was needed:** Transport fees are stored as `FeeAssignment` records (created by `FeeAssignmentService::generateForStudent()` using `transport_stations.fee`), but they have no corresponding `FeeStructure` record. The billing form's `buildFeeRows()` only iterated over `feeStructures` (grade-based), so transport was invisible.

**Root cause:** Transport uses a different data path than grade-based fees:
- Grade-based: `FeeStructure` (grade + fee_type + amount) → `FeeAssignment` per student
- Transport: `TransportStation.fee` → `FeeAssignment` per student (no `FeeStructure`)

Since billing only looked at `FeeStructure` records, transport assignments were never rendered.

**E3-T1 — Include non-structure fee assignments in billing form**

**Controller changes** (`BillingController@create`):
1. Added `->with('feeType:id,name,frequency')` to the `$allFeeAssignments` query to include fee type info
2. Extended the enrollment's `fee_assignments` mapping to include `id`, `fee_type_name`, and `frequency`:
```php
$studentFeeAssignments = isset($allFeeAssignments[$rec->student_id])
    ? $allFeeAssignments[$rec->student_id]->map(fn($fa) => [
        'id' => $fa->id,
        'fee_type_id' => $fa->fee_type_id,
        'fee_type_name' => $fa->feeType?->name,
        'frequency' => $fa->feeType?->frequency,
        ...
    ])->values()
    : [];
```

**Frontend changes** (`Create.vue`):
1. Added `hasBillableItems` computed — returns `true` if grade fee items exist OR if the selected student has non-structure fee assignments:
```js
const hasBillableItems = computed(() => {
    if (gradeFeeItems.value.length) return true
    if (!selectedStudent.value) return false
    const gradeIds = new Set(gradeFeeItems.value.map(f => f.fee_type_id))
    return selectedStudent.value.fee_assignments?.some(fa => !gradeIds.has(fa.fee_type_id))
})
```

2. In `buildFeeRows()`, added a third section after grade-based and prev-due rows that processes non-structure fee assignments:
- Collects all `fee_type_id`s that exist in grade fee items
- For each student fee assignment whose `fee_type_id` is NOT in that set, creates monthly rows
- Uses `fa.final_amount / academicYearMonths` as the monthly rate (matching backend calculation)
- Checks collections for overlap to calculate previously paid amounts

3. Updated the template's table visibility from `v-if="fromMiti && toMiti && gradeFeeItems.length"` to `v-if="fromMiti && toMiti && hasBillableItems"` — ensures the fee table shows when only transport fees exist.

4. Updated `submit()` to pass `fee_assignment_id` for transport rows:
```js
form.items = activeRows.map(row => ({
    fee_structure_id: row.fee_structure_id || null,
    fee_assignment_id: row.fee_assignment_id || null,
    ...
}))
```
Previously, `fee_assignment_id` was only sent for `isPrevDue` rows. Now any row with a `fee_assignment_id` (transport) sends it. The store method's `fee_assignment_id` path (lines 151-173) already handles transport correctly with monthly rate calculation.

**E3-T2 — Monthly calculation consistency**

Frontend: `fa.final_amount / props.academicYearMonths`
Backend: `$assignment->final_amount / $yearMonths`

Both use the academic year's month count, ensuring the monthly rate is identical on both sides.

**E3-T3 — Receipt display**

The receipt page (`Receipt.vue`) already displays fee type names via:
```vue
{{ item.fee_assignment?.fee_type?.name || '-' }}
```
Since transport `FeeAssignment` records have `feeType` relationships loaded, transport fee line items render correctly on receipts without any changes.

---

## 10. Services Layer Architecture

The system uses a dedicated service layer to encapsulate complex business logic, keeping controllers thin and models focused on data.

### 10.1 StudentCodeService

**Location:** `app/Services/StudentCodeService.php`

Generates unique identifiers for students:

```php
// Student code format: SCH-{year}-{id}  (e.g., SCH-2082-42)
public function generateStudentCode(): string

// Registration number format: REG-{year}-{id} (e.g., REG-2082-42)
public function generateRegistrationNo(): string
```

**Called from:** `StudentController::store()` before creating the student record.

### 10.2 FeeAssignmentService

**Location:** `app/Services/FeeAssignmentService.php`

Core service for generating and reconciling fee assignments. This is the engine that creates each student's fee obligations.

**Key Methods:**

```php
// Generate assignments for a single student (called on admission)
public function generateForStudent(Student $student, int $academicYearId): void

// Reconcile: create missing assignments for ALL students in a year
public function reconcile(int $academicYearId): array  // returns ['created' => int, 'errors' => []]
```

**Algorithm (`generateForStudent`):**

```
1. Load active fee_structures for the student's grade + academic year
2. For each structure:
   a. Check if assignment already exists (idempotent — skip if exists)
   b. Compute original_amount from structure
   c. If fee_type.discountable → apply best single discount
      - Pass 1: Sum total annual across all discountable fee types
      - Pass 2: Distribute flat discounts proportionally
      - Percentage discounts applied directly
   d. Calculate tax_amount = (original - discount) × (tax_percent / 100)
   e. Snapshot: copy tax_percent, refundable, fineable from fee_type
   f. Save fee_assignment with status = 'pending'
```

**Discount priority (best single discount):**
- Category-based discounts (e.g., "Teacher Child = 75%")
- Type-based discounts (e.g., "Scholarship = 50%")
- Only the highest-value single discount is applied — never stacked

**FeeDueItem generation (after assignments are created):**
- Calls `createDueItems()` which generates per-month `fee_due_items` from each assignment
- Monthly fees: one `fee_due_item` per BS month (12 rows per year per student per fee type)
- Non-monthly fees: single `fee_due_item`
- Transport mid-year: rows start from `transportation.start_miti` month
- Applies discount via `resolveStudentDiscount()` specificity priority

**Transport fee generation:**
- After grade-based fees, checks if student has transport with a station fee
- Creates a fee_assignment using station.fee as original_amount (no discount)
- Fee type used: the one with code = 'TRANSPORT'

### 10.3 CollectionService (Core Billing Engine)

**Location:** `app/Services/Billing/CollectionService.php`

Handles all payment recording, receipt management, overpayment tracking, and reversal logic. This is the most complex service in the system.

**Key Methods:**

```php
// Record a payment (core billing logic)
public function collect(
    Student $student,
    int $academicYearId,
    array $items,          // [{fee_due_item_id, amount_paid}, ...]
    float $totalPaid,
    float $discountAmount,
    ?string $fromMiti,
    ?string $toMiti,
    ?string $paymentMethod,
    ?string $remarks,
    int $collectedBy,
    ?int $advanceApplied = null,  // Epic 2: advance balance to apply
): Collection

// Get pending fee due items for billing form (replaces getPreviousDue)
public function getPendingFees(Student $student, int $academicYearId): array
// Returns fee_due_items with status=pending, each showing amount, paid_amount,
// discount_amount, balance (computed via getBalanceAttribute)

// Cancel a receipt (with reversal)
public function cancel(Collection $collection, string $reason, ?float $refundAmount, int $cancelledBy): void

// Distribute discount to MONTHLY_FEE items proportionally (internal)
private function distributeDiscount(array &$detailItems, float $discountAmount): void
```

**Collection Algorithm (`collect`):**

```
1. For each item, load fee_due_item by fee_due_item_id
2. Compute remaining balance = max(due_item.amount - due_item.paid_amount - due_item.discount_amount, 0)
3. billedFeeAmount = remaining balance (NOT original amount)
4. Accumulate totalAmt, totalTaxAmt from billedFeeAmounts
5. Distribute discount to MONTHLY_FEE items proportionally
6. Create Collection (receipt header):
   - total_amt = sum of remaining balances (what's being transacted now)
   - net_amount = total_amt + pervDueAmt - discountAmount
   - due_amount = net_amount - totalEffectivePayments
7. Create CollectionItem for each item:
   - Links to fee_due_item_id (not just fee_assignment_id)
   - Stores billing_year, billing_month, particular_name, fee_amount, tax_amount,
     amount_paid, discount_amount, due_amount, due_clear, fee_clear
8. Update fee_due_item:
   - feeDueItem->recordPayment(amount_paid)
   - feeDueItem->applyDiscount(discount_amount) if > 0
9. Update fee_assignment (backward compatibility)
10. Handle overpayment → Advance
```

**Cancellation Algorithm (`cancel`):**

```
1. Mark collection as cancelled (cancelled_at, cancelled_by, cancellation_reason, refund_amount)
2. For each collection_item: reverse amount_paid from fee_assignment.paid_amount
3. Recalculate fee_assignment.status (paid → partial/pending)
4. If refund_amount > 0: create FeeAdvance record with negative balance
```

### 10.4 Service Usage Patterns

| Service | When Called | Triggered By |
|---------|------------|-------------|
| `StudentCodeService` | Student admission | `StudentController::store()` |
| `FeeAssignmentService::generateForStudent()` | Student admission, student update | `StudentController::store()`, `StudentController::update()` |
| `FeeAssignmentService::generateForStudent()` | Billing with missing assignment | `BillingController::store()` |
| `FeeAssignmentService::reconcile()` | Manual reconcile action | `FeeAssignmentController::reconcile()` |
| `CollectionService::collect()` | Payment submission | `BillingController::store()` |
| `CollectionService::getPreviousDue()` | Billing form load | `BillingController::create()` |
| `CollectionService::cancel()` | Receipt cancellation | `BillingController::cancel()` |

---

## 11. Model Architecture

### 11.1 Model Namespace Map

| Model Class | File Location | Table |
|-------------|---------------|-------|
| `App\Models\User` | `app/Models/User.php` | `users` |
| `App\Models\Student` | `app/Models/Student.php` | `students` |
| `App\Models\StudentType` | `app/Models/StudentType.php` | `student_types` |
| `App\Models\StudentCategory` | `app/Models/StudentCategory.php` | `student_categories` |
| `App\Models\StudentAcademicRecord` | `app/Models/StudentAcademicRecord.php` | `student_academic_records` |
| `App\Models\StudentPreviousSchoolRecord` | `app/Models/StudentPreviousSchoolRecord.php` | `student_previous_school_records` |
| `App\Models\StdParentDetail` | `app/Models/StdParentDetail.php` | `std_parent_details` |
| `App\Models\Grade` | `app/Models/Grade.php` | `grades` |
| `App\Models\Section` | `app/Models/Section.php` | `sections` |
| `App\Models\GradeSection` | `app/Models/GradeSection.php` | `grade_sections` |
| `App\Models\GradeSubject` | `app/Models/GradeSubject.php` | `grade_subjects` |
| `App\Models\Subject` | `app/Models/Subject.php` | `subjects` |
| `App\Models\SubjectType` | `app/Models/SubjectType.php` | `subject_types` |
| `App\Models\GradeSubjectMark` | `app/Models/GradeSubjectMark.php` | `grade_subject_marks` |
| `App\Models\AcademicYear` | `app/Models/AcademicYear.php` | `academic_years` |
| `App\Models\Province` | `app/Models/Province.php` | `provinces` |
| `App\Models\District` | `app/Models/District.php` | `districts` |
| `App\Models\Municipal` | `app/Models/Municipal.php` | `municipals` |
| `App\Models\Staff\Staff` | `app/Models/Staff/Staff.php` | `staff` |
| `App\Models\Staff\StaffDocument` | `app/Models/Staff/StaffDocument.php` | `staff_documents` |
| `App\Models\Staff\AssignTeacherSubject` | `app/Models/Staff/AssignTeacherSubject.php` | `assign_teacher_subject` |
| `App\Models\Staff\AssignClassTeacher` | `app/Models/Staff/AssignClassTeacher.php` | `assign_class_teachers` |
| `App\Models\Transportation\Vehicle` | `app/Models/Transportation/Vehicle.php` | `vehicles` |
| `App\Models\Transportation\TransportRoute` | `app/Models/Transportation/TransportRoute.php` | `transport_routes` |
| `App\Models\Transportation\TransportStation` | `app/Models/Transportation/TransportStation.php` | `transport_stations` |
| `App\Models\Transportation\Transportation` | `app/Models/Transportation/Transportation.php` | `transportations` |
| `App\Models\Fee\FeeType` | `app/Models/Fee/FeeType.php` | `fee_types` |
| `App\Models\Fee\FeeStructure` | `app/Models/Fee/FeeStructure.php` | `fee_structures` |
| `App\Models\Fee\FeeDiscount` | `app/Models/Fee/FeeDiscount.php` | `fee_discounts` |
| `App\Models\Fee\FeeAssignment` | `app/Models/Fee/FeeAssignment.php` | `fee_assignments` |
| `App\Models\Fee\FeeDueItem` | `app/Models/Fee/FeeDueItem.php` | `fee_due_items` |
| `App\Models\Billing\Collection` | `app/Models/Billing/Collection.php` | `fee_collections` |
| `App\Models\Billing\CollectionItem` | `app/Models/Billing/CollectionItem.php` | `fee_collection_items` |
| `App\Models\Billing\Advance` | `app/Models/Billing/Advance.php` | `fee_advances` |
| `App\Models\Exam\ExamType` | `app/Models/Exam/ExamType.php` | `exam_types` |
| `App\Models\Exam\ExamSchedule` | `app/Models/Exam/ExamSchedule.php` | `exam_schedules` |
| `App\Models\Exam\ExamScheduleSubject` | `app/Models/Exam/ExamScheduleSubject.php` | `exam_schedule_subjects` |
| `App\Models\Exam\ExamMark` | `app/Models/Exam/ExamMark.php` | `exam_marks` |
| `App\Models\Exam\ExamGradeBoundary` | `app/Models/Exam/ExamGradeBoundary.php` | `exam_grade_boundaries` |

### 11.2 Key Model Relationships

**Student** — Central entity in the system:
- `belongsTo(User)` — Each student has one login account
- `belongsTo(Province, District, Municipal)` — Permanent address (3 FKs)
- `belongsTo(Province, District, Municipal)` — Current address (cu_ prefix, 3 FKs)
- `belongsTo(StudentType, StudentCategory)` — Classification
- `hasMany(StudentAcademicRecord)` — Grade/section/roll_no per academic year
- `hasOne(StdParentDetail)` — Parent/guardian information
- `hasOne(Transportation)` — Transport assignment
- `hasOne(StudentPreviousSchoolRecord)` — Previous school info
- `hasMany(FeeAssignment)` — Fee obligations
- `hasMany(Collection)` — Payment receipts

**Staff** — Dual-purpose (teacher/employee):
- `belongsTo(Province, District, Municipal)` — Permanent address (3 FKs)
- `belongsTo(Province, District, Municipal)` — Current address (cu_ prefix, 3 FKs)
- `hasOne(StaffDocument)` — Document uploads
- `hasMany(AssignTeacherSubject)` — Subject assignments (teaching only)
- `hasMany(AssignClassTeacher)` — Class teacher assignments (teaching only)
- `hasMany(Vehicle, 'driver_id')` — Vehicles they drive
- `hasMany(Vehicle, 'conductor_id')` — Vehicles they conduct
- `scopeTeaching()` / `scopeNonTeaching()` — Filter by type

**FeeAssignment** — Source of truth for annual obligation (kept as audit reference):
- `belongsTo(Student, FeeType, AcademicYear)`
- `belongsTo(User, 'waived_by')` — Who waived this fee
- `hasMany(CollectionItem)` — Payment records against this assignment
- `hasMany(FeeDueItem)` — Per-month billing rows
- `appends(['balance'])` — Computed: `final_amount - paid_amount`

**FeeDueItem** — Per-month billing row (source of truth for monthly collections):
- `belongsTo(Student, FeeType, FeeAssignment, AcademicYear)`
- `recordPayment(float $amount)` — Increments `paid_amount`, recalculates status
- `reversePayment(float $amount)` — Decrements `paid_amount`, recalculates status
- `applyDiscount(float $amount)` — Increments `discount_amount`, recalculates status
- `reverseDiscount(float $amount)` — Decrements `discount_amount`, recalculates status
- `recalculateStatus()` — Sets status to pending/partial/paid based on `paid_amount + discount_amount >= amount`
- `getBalanceAttribute()` — Computed: `max(amount - paid_amount - discount_amount, 0)` (clamped to 0)

**ExamSchedule** — Central entity in exam module:
- `belongsTo(ExamType, Grade, AcademicYear)`
- `hasMany(ExamScheduleSubject)` — Subjects in this exam
- `hasManyThrough(ExamMark, ExamScheduleSubject)` — All marks for this schedule (used in results calculation)
- `scopePublished()` — Only published schedules appear in results

### 11.3 Important Model Conventions

- **Staff namespace:** `App\Models\Staff\Staff` — always import as `use App\Models\Staff\Staff;`
- **No `$casts` on Nepali date fields:** Accessors/mutators handle AD↔BS conversion; casts would override them
- **Soft deletes:** Not used on most tables. Hard deletion with `destroy()` in controllers. Cancellation preferred over deletion for financial records.
- **Pivot models:** `GradeSection`, `GradeSubject`, `AcademicYearGrade` are dedicated pivot models (not just `belongsToMany`), allowing future extensibility.

---

## 12. Controller Architecture

### 12.1 Controller Patterns

The system uses two CRUD patterns:

**A. Modal CRUD** (simple resources):
Used for: StudentType, StudentCategory, Section, Subject, Grade, AcademicYear, FeeType, FeeStructure, FeeDiscount, Vehicle, TransportRoute, TransportStation

- `index()` — Returns Inertia response listing all records
- `store()` — Validates via FormRequest, creates record
- `update()` — Validates, updates record
- `destroy()` — Deletes record
- Controllers are short (30-80 lines each)

**B. Full-Page CRUD** (complex resources):
Used for: Student, Staff (Teachers/Employees), TeacherSubjectAssignment, ClassTeacherAssignment, Billing

- `index()` — Paginated with filters, search, per-page
- `create()` — Full-page form
- `store()` — Multi-table transaction
- `show()` — Read-only detail view
- `edit()` — Pre-populated edit form
- `update()` — Multi-table transaction
- `destroy()` — With confirmation modal

### 12.2 StaffController (Dual-Type Pattern)

**Location:** `app/Http/Controllers/StaffController.php`

One controller serves both `/teachers` and `/employees` routes. The type is resolved dynamically:

```php
protected function resolveType(): string
{
    // Checks route name: 'teachers.*' → 'teaching', 'employees.*' → 'non_teaching'
    return request()->route()->named('teachers.*') ? 'teaching' : 'non_teaching';
}
```

- `index()` — Paginates staff by resolved type with search/filter
- `create()` — Returns `Staffs/{type}/Create` Vue page
- `store()` — DB::transaction(): creates Staff + User + assigns role
- `show()` — Shows full detail with documents
- `edit()` — Pre-populated edit form
- `update()` — DB::transaction() for multi-table updates

### 12.3 BillingController

**Location:** `app/Http/Controllers/Billing/BillingController.php`

| Method | Route | Purpose |
|--------|-------|---------|
| `index()` | `GET /billing/invoices` | Paginated list of collections with filters (date range, student, payment method, status) |
| `create()` | `GET /billing/invoices/create` | Billing form: loads student's fee_assignments, previous due, academic year months, BS current date info |
| `store()` | `POST /billing/invoices` | Validates → calls CollectionService::collect() → redirects to receipt with auto_print |
| `print()` | `GET /billing/invoices/{id}/print` | Renders receipt page with collection items for printing |
| `cancel()` | `POST /billing/invoices/{id}/cancel` | Validates reason → calls CollectionService::cancel() |

**Data shared to `Create.vue` via Inertia:**
```php
return Inertia::render('Billing/StudentBilling/Create', [
    'grades' => Grade::with('sections')->get(),
    'students' => $students,                    // Filtered by grade/section
    'academicYear' => $academicYear,
    'academicYearMonths' => $yearMonths,
    'currentBsYear' => $currentBsYear,          // For past/future month display
    'currentBsMonth' => $currentBsMonth,
    'feeAssignments' => $feeAssignments,        // Student's fee obligations
    'previousDue' => $previousDue,              // Month-level due items
    'feeTypes' => FeeType::all(),
]);
```

---

## 13. Frontend Architecture (Vue 3 + Inertia)

### 13.1 Inertia App Bootstrap

**File:** `resources/js/app.js`

```js
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import route from 'ziggy-js'
import { ZiggyVue } from 'ziggy-js'

createInertiaApp({
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue, Ziggy)
            .mount(el)
    },
})
```

**Key**: Page components are auto-resolved from the `Pages/` folder. A page at `Pages/Billing/StudentBilling/Create.vue` is referenced as `Billing/StudentBilling/Create` in Inertia responses.

### 13.2 Shared Middleware Data

**File:** `app/Http/Middleware/HandleInertiaRequests.php`

```php
public function share(Request $request): array
{
    return [
        ...parent::share($request),
        'appName' => config('app.name'),
        'school' => [
            'name' => env('SCHOOL_NAME'),
            'address' => env('SCHOOL_ADDRESS'),
            'ward_no' => env('SCHOOL_WARD_NO'),
            'phone' => env('SCHOOL_PHONE'),
            'email' => env('SCHOOL_EMAIL'),
        ],
        'flash' => [
            'success' => session('success'),
            'error' => session('error'),
        ],
        // Spatie RBAC (commented out — not yet active):
        // 'auth' => [
        //     'user' => $request->user(),
        //     'permissions' => $request->user()?->getAllPermissions()?->pluck('name'),
        //     'roles' => $request->user()?->getRoles()?->pluck('name'),
        // ],
    ];
}
```

Available in all Vue pages via `usePage().props.school`, `usePage().props.flash`, etc.

### 13.3 Composables

**`useSearch.js`** (`resources/js/Composables/useSearch.js`):
- Provides `search`, `setSearch()`, `filteredItems` with debounced filtering
- Uses a global event emitter pattern for cross-component search

**`usePermission.js`** (`resources/js/Composables/usePermission.js`):
- Methods: `can()`, `canAny()`, `canAll()`, `hasRole()`, `hasAnyRole()`
- Reads from `usePage().props.auth.permissions` and `auth.roles`
- Currently non-functional until RBAC sharing is enabled in middleware

### 13.4 DataTable Component

**File:** `resources/js/Components/DataTable.vue` (429 lines)

The most complex shared component. Features:
- Server-side pagination (Inertia link-based)
- Column sorting (click header to toggle asc/desc)
- Search with debounce
- Per-page selector (10/25/50/100)
- Slot-based template customization
- Empty state when no records match

### 13.5 Inertia Best Practices (Vue Side)

```vue
<script setup>
import { router } from '@inertiajs/vue3'
import { usePage } from '@inertiajs/vue3'

// GET with filter preservation
router.get(route('students.index'), { search: 'ram' }, {
    preserveState: true,
    replace: true,
})

// POST form submit
router.post(route('billing.invoices.store'), formData, {
    onSuccess: () => { /* flash will auto-show */ },
    onError: (errors) => { /* form errors */ },
})

// DELETE
router.delete(route('students.destroy', student.id), {
    onSuccess: () => flashMessage('Student deleted'),
})

// Flash messages (auto-handled in AuthenticatedLayout.vue)
const page = usePage()
watch(() => page.props.flash, (val) => {
    // Auto-dismisses after 5s
}, { deep: true })
</script>
```

### 13.6 Nepali Datepicker (jQuery)

**File:** `resources/views/app.blade.php`

```html
<!-- Loaded via CDN in the root Blade view: -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/nepali-datepicker@latest/dist/nepali.datepicker.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/nepali-datepicker@latest/dist/nepali.datepicker.min.css">
```

**Usage in Vue components:**
```js
import { onMounted, nextTick } from 'vue'

onMounted(() => {
    nextTick(() => {
        window.$('.nepali-datepicker').nepaliDatePicker({
            dateFormat: 'YYYY-MM-DD',
            ndpYear: true,
            ndpMonth: true,
        })
    })
})
```

**Important:** Do not remove the jQuery CDN until the datepicker is replaced with a Vue-native solution.

---

## 14. Seeders & Data Population

| Seeder | Purpose | Called From |
|--------|---------|-------------|
| `DatabaseSeeder` | Orchestrates all seeders | `php artisan db:seed` |
| `ProvinceSeeder` | Seeds Nepal's 7 provinces | `DatabaseSeeder` |
| `DistrictSeeder` | Seeds all 77 districts with province FKs | `DatabaseSeeder` |
| `MunicipalSeeder` | Seeds all municipalities/rural-municipalities | `DatabaseSeeder` |
| `SubjectTypesSeeder` | Seeds 6 subject types (Major, Minor, Optional ± practical) with marks | `DatabaseSeeder` |
| `RolePermissionSeeder` | Roles: Superadmin, Admin, Employee, Technician. **Commented out** in DatabaseSeeder | Not active |
| `UserFactory` | Factory for creating test users | `php artisan tinker` / tests |

**First-time setup command:**
```bash
php artisan migrate:fresh --seed
```

**Important:** The `municipality.sql` file in the project root contains the raw Nepal address data that was used to build the seeders.

---

## 15. Common Pitfalls

1. ~~**Password in `Student` fillable** — Removed. `password` was removed from `Student::$fillable`. Passwords are set only through the `User` model with explicit `Hash::make()`.~~ ✅ Fixed

2. **Student model relationships** — The `Student` model previously had `grade()` and `section()` relationships pointing to `grade_id`/`section_id` columns that don't exist on the `students` table (grade/section are on `student_academic_records`). These were removed. Always use `student.academicRecords` to access grade/section data.

3. **jQuery dependency** — The Nepali datepicker requires jQuery (loaded via CDN in `app.blade.php`). Do not remove the jQuery CDN script until the datepicker is replaced.

4. **Nepali date validation** — Do not use `after_or_equal` or `before` date validation rules on fields with BS dates. These rules compare against the stored AD value, which is invisible to the user entering BS dates. Instead, use custom closure-based validation that compares BS date strings lexicographically (e.g., the reverse chronology check in `BillingStoreRequest`).

5. **Build command** — Always run `npm run build` after any frontend change. The dev server (`npm run dev`) is for development only.

6. **FeeAssignment auto-creation** — Fee assignments are created automatically on student admission (via `FeeAssignmentService`). They are **not** manually generated. If a new fee type is added mid-year, use the **Reconcile** button on the Fee Assignment page to create missing assignments for existing students.

7. **Historical data integrity** — Never modify a `fee_assignment` after it's created except through payments or cancellations. The snapshot pattern means `tax_percent`, `refundable`, and `fineable` on assignments are immutable records of what was applied at generation time.

8. **Transport Fee Type setup required** — For transport fee auto-generation to work, an admin must create a Fee Type with `code = 'TRANSPORT'`. If this fee type doesn't exist, transport fees are silently skipped during generation. The fee type's `tax_percent`, `refundable`, and `fineable` settings are applied to all transport fee assignments.

9. **Transport station fee is required** — Auto-generation uses `transport_stations.fee` as the `original_amount`. If a station has no fee set (`NULL`), students assigned to that station will not receive a transport fee assignment.

10. **Sidebar Attendance link** — The sidebar has an "Attendance" link under Students (`/attendance`), but there is **no Attendance page or controller implemented yet**. Clicking it will return a 404. This is a placeholder for future development.

11. **Staff model location** — The `Staff` and `StaffDocument` models are under `App\Models\Staff\` namespace. When importing, use `use App\Models\Staff\Staff;` not `use App\Models\Staff;`.

12. **Transport page nesting** — All transport pages (Vehicles, Routes, Stations) are physically nested under `resources/js/Pages/Transport/Vehicles/`:
    - `Transport/Vehicles/Index.vue` → vehicles
    - `Transport/Vehicles/Routes/Index.vue` → routes
    - `Transport/Vehicles/Stations/Index.vue` → stations
    This is a decision based on shared vehicle context, but the routes are independent in the router.

13. **DB transaction usage** — `StaffController::store()` and `FeeAssignmentController::generate()` use `DB::transaction()` for multi-table writes. Any new multi-table operation should follow this pattern to prevent partial saves.

14. **Font Awesome version** — The project uses `@fortawesome/fontawesome-free` v7 (npm package), not the older v6 CDN. Use the `fa-` prefix classes (not `fas-`/`far-`/`fal-`). Verify icon names on [Font Awesome 7 docs](https://fontawesome.com/search).

15. **Billing auto-generates missing fee_assignments** — `BillingController@store()` now auto-generates fee assignments via `FeeAssignmentService::generateForStudent()` when a fee item has no assignment, instead of silently skipping. An Amber warning flash is shown to alert the user. To manually verify or fix assignments before billing, see `/fee/assignments` → Reconcile.

16. **Fee assignments as source of truth** — The billing form and controller use `fee_assignments.final_amount` (not `fee_structures.amount`). This means discounts and tax applied at assignment generation time are reflected in billing. If amounts look wrong, check the fee assignment record, not the fee structure.

17. **Manual discount reason is mandatory** — When `discount_amount > 0`, the `discount_reason` field is required by `BillingStoreRequest`. The reason is appended to the collection's `remarks` for audit trail. There is no separate `discount_reason` column in the DB — the text is embedded in `remarks`.

18. **Flat discount proportional distribution** — Flat discounts are distributed proportionally across all discountable fee types based on each type's share of the total annual amount. The logic is in `FeeAssignmentService::generateForStudent()` Pass 1 (sum total) + Pass 2 (distribute). If flat discounts seem wrong, verify the total annual amount calculation.

19. **academic_year_id on fee_discounts** — `null` means "applies to all years." The service filter uses `WHERE academic_year_id = ? OR academic_year_id IS NULL`. A discount with `academic_year_id = null` will match any year. A discount set to a specific year will only match that year.

20. **Transport fees in billing form** — Transport fees now appear as monthly rows in the billing form alongside grade-based fees. They are identified as non-structure fee assignments (FeeType code = 'TRANSPORT') and rendered using the same monthly-period pattern. The `BillingController@store()` `fee_assignment_id` path handles them correctly.

---

## 16. Permissions & RBAC

Spatie `laravel-permission` is installed but not fully integrated. The `HandleInertiaRequests` middleware currently does NOT share auth data (commented out). The `usePermission` composable exists and will work once auth sharing is enabled.

**Planned role structure:**
- Super Admin — full access
- Principal / Admin — operational management
- Accountant — fee module, invoices
- Teacher — own subject assignments, attendance
- Clerk — student admission, basic data entry
- Student — view own invoices, attendance

---

## 17. Testing

- PHPUnit tests in `tests/`
- No frontend test framework configured yet
- Run: `php artisan test` (backend) or specific test file

---

## 18. Build & Deploy

```bash
# Development setup (first time)
composer install
npm install
cp .env.example .env            # configure database credentials
php artisan key:generate
php artisan migrate
npm run dev                     # vite dev server (hot reload)
php artisan serve               # laravel dev server (another terminal)

# Development (daily work)
composer run dev                # runs serve + queue + logs + vite concurrently

# Run tests
php artisan test

# Production build
npm run build
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 19. Quick Reference — Route Names

| Name | URL | Method | Page Component |
|------|-----|--------|---------------|
| `dashboard` | `/dashboard` | GET | `Dashboard.vue` |
| `academicYear.*` | `/academicYear` | GET/POST/PUT/DELETE | `AcademicYear/Index.vue` |
| `grades.*` | `/grades` | GET/POST/PUT/DELETE | `Grade/*.vue` |
| `sections.*` | `/sections` | GET/POST/PUT/DELETE | `Section/Index.vue` |
| `subjects.*` | `/subjects` | GET/POST/PUT/DELETE | `Subject/Index.vue` |
| `marks.*` | `/grade/subject/marks` | GET/POST | `GradeSubjectMarks/Index.vue` |
| `marks.storeOrUpdate` | `POST /grade/subject/marks/store-or-update` | POST | — (action) |
| `students.*` | `/students` | GET/POST/PUT/DELETE | `Students/*.vue` |
| `student-types.*` | `/student-types` | GET/POST/PUT/DELETE | `StudentType/Index.vue` |
| `student-categories.*` | `/student-categories` | GET/POST/PUT/DELETE | `StudentCategory/Index.vue` |
| `teachers.*` | `/teachers` | GET/POST/PUT/DELETE | `Staffs/Teachers/*.vue` |
| `employees.*` | `/employees` | GET/POST/PUT/DELETE | `Staffs/Employees/*.vue` |
| `teacher-subject-assignment.*` | `/teacher-subject-assignment` | GET/POST/PUT | `Staffs/Teachers/SubjectAssignment/*.vue` |
| `class-teacher-assignment.*` | `/class-teacher-assignment` | GET/POST/PUT | `Staffs/Teachers/ClassTeacherAssignment/*.vue` |
| `vehicles.*` | `/vehicles` | GET/POST/PUT/DELETE | `Transport/Vehicles/*.vue` |
| `transportation/routes.*` | `/transportation/routes` | GET/POST/PUT/DELETE | `Transport/Vehicles/Routes/*.vue` |
| `transportation/stations.*` | `/transportation/stations` | GET/POST/PUT/DELETE | `Transport/Vehicles/Stations/*.vue` |
| `fee.types.*` | `/fee/types` | GET/POST/PUT/DELETE | `Fee/Type/*.vue` |
| `fee.structures.*` | `/fee/structures` | GET/POST/PUT/DELETE | `Fee/Structure/*.vue` |
| `fee.discounts.*` | `/fee/discounts` | GET/POST/PUT/DELETE | `Fee/Discount/*.vue` |
| `fee.assignments.index` | `/fee/assignments` | GET | `Fee/Assignment/Index.vue` |
| `fee.assignments.reconcile` | `POST /fee/assignments/reconcile` | POST | — (action) |
| `billing.invoices.index` | `/billing/invoices` | GET | `Billing/StudentBilling/Index.vue` |
| `billing.invoices.create` | `/billing/invoices/create` | GET | `Billing/StudentBilling/Create.vue` |
| `billing.invoices.store` | `POST /billing/invoices` | POST | — (action) |
| `billing.invoices.print` | `/billing/invoices/{id}/print` | GET | `Billing/StudentBilling/Receipt.vue` |
| `billing.invoices.cancel` | `POST /billing/invoices/{id}/cancel` | POST | — (action) |
| `exam.schedules.*` | `/exams/schedules` | GET/POST | `Exams/Schedules/*.vue` |
| `exam.marks.*` | `/exams/marks` | GET/POST | `Exams/Marks/Index.vue` |
| `exam.marks.enrollments` | `GET /exams/marks/enrollments` | GET | — (AJAX action) |
| `exam.results.*` | `/exams/results` | GET | `Exams/Results/*.vue` |
| `exam.grade-boundaries.*` | `/exams/grade-boundaries` | GET/POST/DELETE | `Exams/GradeBoundaries/*.vue` |
| `profile.edit` | `/profile` | GET | `Profile/Edit.vue` |
| `profile.update` | `PATCH /profile` | PATCH | — (action) |
| `profile.destroy` | `DELETE /profile` | DELETE | — (action) |

---

## 20. Key Files Reference

| File | Lines | Purpose |
|------|-------|---------|
| `routes/web.php` | 111 | All app routes |
| `app/Http/Controllers/StaffController.php` | 305 | Dual-purpose teacher/employee controller |
| `app/Http/Controllers/Fee/FeeAssignmentController.php` | — | Fee generation + reconciliation |
| `app/Http/Controllers/Fee/FeeDiscountController.php` | — | CRUD for discounts (includes academic year) |
| `app/Http/Controllers/Billing/BillingController.php` | ~390 | Invoice create/store/cancel/print (uses fee_assignment as SOURCE) |
| `app/Services/FeeAssignmentService.php` | 182 | Core fee assignment generation (two-pass flat discount, academic year filter) |
| `app/Services/Billing/CollectionService.php` | 260 | Payment recording, cancellation, period-based calculation (supports discount_amount) |
| `app/Http/Requests/Billing/BillingStoreRequest.php` | ~82 | Validation: reverse chronology, enrollment, discount_amount + mandatory discount_reason |
| `database/migrations/2026_06_23_081451_add_academic_year_id_to_fee_discounts_table.php` | — | Adds academic_year_id to fee_discounts |
| `resources/js/Pages/Fee/Discount/CreateModal.vue` | — | Discount create modal with academic year dropdown |
| `resources/js/Pages/Fee/Discount/EditModal.vue` | — | Discount edit modal with academic year dropdown |
| `resources/js/Pages/Fee/Discount/Index.vue` | — | Discount list with Academic Year column |
| `app/Services/StudentCodeService.php` | — | Auto-generates student codes |
| `resources/js/Components/SidebarContent.vue` | 329 | Navigation menu structure |
| `resources/js/Layouts/AuthenticatedLayout.vue` | 169 | Main app layout + flash messages |
| `resources/views/app.blade.php` | — | Root HTML + CDN assets |
| `config/permission.php` | — | Spatie RBAC config |
