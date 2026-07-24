# Fee Module — Discussion & Plan

## Session Context

Based on discussion with the developer on 2026-06-17. The school management system is mostly built (Students, Staff, Academics, Transport, Assignments). The sidebar already has placeholder Finance links (`/fees`, `/invoices`, `/billing`). This document captures the full plan for building the fee module.

---

## Requirements (from stakeholder)

### Fee types needed
- **Tuition Fee** — monthly, grade-wise (grade 1 = 1200/mo, grade 9 = 3000/mo)
- **Transportation Fee** — monthly, linked to `transport_stations.fee`
- **Examination Fee** — per term, grade-wise (grade 1 = 200, grade 3 = 300)
- **Computer Fee** — 100 × 3 months = 300
- **ECA Fees** — Dance 100/mo, Singing 200/month, Football 300/mo
- **Admission Fee** — one-time
- **Annual Fee** — yearly

### Discounts / Concessions
- Fee varies by **student category** (linked to `student_categories` table):
  - Scholarship → e.g., 50% off
  - Teacher Child → e.g., 75% off
  - etc.
- The `student_types` and `student_categories` tables already exist

### Installment tracking
- Parent may pay **partial** (e.g., 5k of 10k)
- Parent may pay **full year in advance** (e.g., 50k lump sum)
- Multiple payments against a single fee item

### Receipt printing
- Use `barryvdh/laravel-dompdf` for PDF receipt generation
- Print to browser or download PDF
- I can also print in A5 size

### Late fee / Due management
- % penalty on overdue amounts
- Grace period before late fee applies
- Cap on max late fee

### Transport fee
- Included in the fee module (not separate)
- Amount from `transport_stations.fee` for student's assigned station

---

## Database Schema (7 new tables)

### `fee_types`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| name | string | Tuition, Transportation, Exam, Computer, Dance, etc. |
| code | string, unique | TUITION, TRANSPORT, EXAM, etc. | nullable|
| description | text, nullable | |
| frequency | enum | `monthly`, `yearly`, `one_time`, `term` |
| is_active | boolean, default true | |
| timestamps | | |


the ECA fee may vary as per the grades but most probably I think transportation fee remain same for all the grades . I think this but what is your view on to this??Give your opinion on this.

### `fee_structures`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| fee_type_id | FK → fee_types | |
| grade_id | FK → grades | |
| academic_year_id | FK → academic_years | |
| term | string, nullable | "Term 1/First terminal", "Term 2/Second terminal","Third terminal", "Annual", or null (for monthly) |
| amount | decimal(10,2) | Amount for this grade |
| timestamps | | |

As we have the fee_types than why do we need: "term" ??
### `fee_concessions`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| name | string | "Scholarship", "Teacher Child","Dalith","Disability" |
| type | enum | `percentage` or `flat/Rs` |
| value | decimal(10,2) | e.g., 50 (for 50%) or 5000 (flat) |
| student_category_id | FK → student_categories | nullable |
| student_type_id | FK → student_types | nullable |
| is_active | boolean, default true | |
| timestamps | | | 

Do we have the alternative name for this :`fee_concessions` table as I am not familar with this table name ??
### `fee_assignments`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| student_id | FK → students | |
| fee_type_id | FK → fee_types | |
| academic_year_id | FK → academic_years | |
| term | string, nullable | |
| original_amount | decimal(10,2) | Before concession |
| concession_percent | decimal(5,2), default 0 | Applied from category |
| concession_amount | decimal(10,2), default 0 | Computed |
| final_amount | decimal(10,2) | After concession |
| paid_amount | decimal(10,2), default 0 | Total paid so far |
| due_date_ad | date, nullable | | 
|due_date_bs |string,nullable || |as I will store at here the nepali date|
| status | enum | `pending`, `partial`, `paid`, `waived`, `overdue` |
| timestamps | | |

### `fee_collections`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| student_id | FK → students | |
| academic_year_id | FK → academic_years | |
| receipt_no | string, unique | Auto: RCP-2026-0001 |
| payment_date_ad | date | |
|payment_date_bs|string|nepali date||
| payment_method | enum | `cash`, `bank`, `online` |
| total_paid | decimal(10,2) | |
| remarks | text, nullable | |
| collected_by | FK → users | Who took the payment |
| timestamps | | |

### `fee_collection_items`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| fee_collection_id | FK → fee_collections | |
| fee_assignment_id | FK → fee_assignments | |
| amount_paid | decimal(10,2) | |
| timestamps | | |

### `settings`
| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| key | string, unique | `school_name`, `receipt_prefix`, `late_fee_percent`, etc. |
| value | text | |
| timestamps | | |

---

## Controllers (5)

| Controller | Key Methods | Pattern |
|---|---|---|
| `Fee\FeeTypeController` | index, store, update, destroy | Modal CRUD, inline validation |
| `Fee\FeeStructureController` | index, store, update, destroy | Modal CRUD, per-grade assignment |
| `Fee\FeeConcessionController` | index, store, update, destroy | Modal CRUD, linked to categories |
| `Fee\FeeAssignmentController` | index, generate | List with filters + bulk generation |
| `Fee\FeeCollectionController` | index, create, store, receipt, invoice | Full-page create, PDF receipt |

---

## Routes (12)

```php
Route::resource('/fee-types', FeeTypeController::class);
// why at here we do ->except(['show']). What is the logic behind this??
Route::resource('/fee-structures', FeeStructureController::class)->except(['show']);
Route::resource('/fee-concessions', FeeConcessionController::class)->except(['show']);

Route::get('/fee-assignments', [FeeAssignmentController::class, 'index'])->name('fee-assignments.index');
Route::post('/fee-assignments/generate', [FeeAssignmentController::class, 'generate'])->name('fee-assignments.generate');

Route::get('/fee-collections', [FeeCollectionController::class, 'index'])->name('fee-collections.index');
Route::get('/fee-collections/create', [FeeCollectionController::class, 'create'])->name('fee-collections.create');
Route::post('/fee-collections', [FeeCollectionController::class, 'store'])->name('fee-collections.store');
Route::get('/fee-collections/{feeCollection}/receipt', [FeeCollectionController::class, 'receipt'])->name('fee-collections.receipt');

Route::get('/invoices/{student}', [FeeCollectionController::class, 'invoice'])->name('invoices.show');
```

---

## Vue Pages (~12)

| Path | Type | Purpose |
|---|---|---|
| `FeeType/Index.vue` | List + modals | Manage fee types |
| `FeeType/CreateModal.vue` | Modal | Create fee type |
| `FeeType/EditModal.vue` | Modal | Edit fee type |
| `FeeStructure/Index.vue` | List + modals | Assign amounts per grade |
| `FeeStructure/CreateModal.vue` | Modal | Add fee to grade |
| `FeeStructure/EditModal.vue` | Modal | Edit structure row |
| `FeeConcession/Index.vue` | List + modals | Discount rules |
| `FeeConcession/CreateModal.vue` | Modal | Create concession |
| `FeeConcession/EditModal.vue` | Modal | Edit concession |
| `FeeAssignment/Index.vue` | Full-page | Due list, filter by grade/section, student ledger |
| `FeeCollection/Index.vue` | Full-page | Collection history |
| `FeeCollection/Create.vue` | Full-page | Select student → select fee items → enter payment → print receipt |

---

## Sidebar Update

Replace existing Finance placeholder:

```js
{
    module: 'Finance',
    icon: 'fa-sack-dollar',
    items: [
        { name: 'Fee Types',       icon: 'fa-coins',                route: '/fee-types' },
        { name: 'Fee Structure',   icon: 'fa-layer-group',          route: '/fee-structures' },
        { name: 'Concessions',     icon: 'fa-percent',              route: '/fee-concessions' },
        { name: 'Due List',        icon: 'fa-exclamation-triangle', route: '/fee-assignments' },
        { name: 'Collect Fee',     icon: 'fa-hand-holding-dollar',  route: '/fee-collections/create' },
        { name: 'Collections',     icon: 'fa-receipt',              route: '/fee-collections' },
        { name: 'Invoices',        icon: 'fa-file-invoice',         route: '/invoices' },
    ],
},
```

---

## Permissions

Add to `RolePermissionSeeder`:

```php
$feeModels = ['fee-type', 'fee-structure', 'fee-concession', 'fee-assignment', 'fee-collection'];
$feeActions = ['create', 'index', 'edit', 'destroy', 'show', 'print'];

foreach ($feeActions as $action) {
    foreach ($feeModels as $model) {
        Permission::firstOrCreate(['name' => $action.'-'.$model]);
    }
}
```

Then `$superadmin->givePermissionTo(Permission::all())` covers it.

---

## Fee Generation Workflow

1. **Setup**: Create fee types → assign amounts per grade (fee_structures) → configure concessions
2. **Bulk generate**: Select grade + academic year → fees auto-generated for all students
   - Concessions auto-applied from student's category
   - Transport fee auto-added if student has a transport route + station
3. **Daily collect**: Cashier opens Collect Fee → searches student by name/code → sees pending fees
   - Selects which fee items to pay → enters amount → submits payment
   - Receipt PDF generated/A5/A4- size print
4. **Late fee**: Artisan command `fees:process-late-fee` runs daily, marks overdue items. 

I think the command is not required as the knowledge that I have upto know is we don't assign fine for late payment in the schools as this payment late must be happens as per the common understanding. But for some case we may charge the fee . I think it depends upon the situation. 

---

## Installment / Advance Payment Handling

**Partial payment flow:**
1. `fee_assignment` created: `final_amount=10000, paid_amount=0, status=pending`
2. Cashier records collection: `total_paid=5000`
3. `fee_collection_item` created: `amount_paid=5000`
4. `fee_assignment` updated: `paid_amount=5000, status=partial`
5. Later another collection → `paid_amount=10000, status=paid`

At here in the partial payment or any payment I need the history as at which data how much is paid or money is collected . I need the proper history so that I can track my financial activities. Or day to day transaction record is crucial for my company.

**Advance payment flow:**
1. All fee_assignments for the year generated (total = 50000)
2. Cashier records collection: `total_paid=50000`
3. `fee_collection_items` auto-distributed across all assignments
4. All assignments → `paid`

**Overpayment:** Remaining balance could be stored in a future `fee_credits` table, or a `balance` column on students.

---

## Late Fee Logic

```php
// Planned config (settings table):
late_fee_percent    => 2       // 2% per month
grace_days          => 15      // No penalty within 15 days of due_date
max_cap             => 500     // Max late fee per assignment

// Artisan command: fees:process-late-fee
// Schedule: daily
// Finds fee_assignments where due_date < now() AND status = pending
// If overdue_days > grace_days:
//   late = min(final_amount * late_fee_percent/100 * months_overdue, max_cap)
//   Update final_amount += late
//   Set status = overdue
```

this is great idea. But the things is that the parents may share their condition and problem and based on that the BOD or the member may decide that their fine is not required as that can be recorded as discount. What is your view on this ? Am I making any sense or just I have my queries only? Criticize me and give me a feedback or make me clear about my thinking and approach. 

---

## Open Questions (to resolve before implementation)

1. **Term/Exam structure** — Should `fee_structures` include a `term` column for per-term amounts, or should each term be a separate fee type?
2. **Credit balance** — Include `fee_credits` table for advance overpayments, or keep simple with just balance tracking?
3. **Bulk generation** — Generate ALL fee_structures for a grade at once, or let admin select specific types?
4. **Late fee command** — Scheduled artisan command (automatic) or on-demand only?


Answers:
1. I think the terminal fee/examination fee is same like first term:300, second term:400, but it vary as per the grades. 
2. I think it is good approach to keep the fee_credits table or fee_advance table as this table name is common and easily identify as why this table is created and when to use this and if we maintain like this than it will be more future scalable one. 
3. If applicable let's create now bulk generation and if I we need the specific types than later we will upgrade to it as per the requirements.
4. It must be automatically as per my knowledge but I have the constraints: this is great idea. But the things is that the parents may share their condition and problem and based on that the BOD or the member may decide that their fine is not required as that can be recorded as discount. What is your view on this ? Am I making any sense or just I have my queries only? Criticize me and give me a feedback or make me clear about my thinking and approach. 
---

## Implementation Order

1. Migration: `fee_types`, `fee_structures`, `fee_concessions`, `settings`
2. Migration: `fee_assignments`, `fee_collections`, `fee_collection_items`
3. Models: all 7 models
4. Controllers + Routes: FeeType, FeeStructure, FeeConcession
5. Vue Pages: FeeType, FeeStructure, FeeConcession (modal CRUD)
6. Controller + Routes: FeeAssignment (list + generate)
7. Vue Pages: FeeAssignment (due list)
8. Controller + Routes: FeeCollection (create, store, receipt, invoice)
9. Vue Pages: FeeCollection (create full-page + index)
10. Sidebar update + Permission seeder (You said permission seeder but I have not use the RBAC as I have never done the RBAC system and used the spatie before.But I am really interested to learn the spatie for authorization which is necessary for the system. So for the spatie RBAC and permission sedder section let's create a seperate file SpatieRBACGuide.md and make the manual or the work flow or the process and steps which is required for make the system RBAC as I have already mentioned that I am a beginner to the spatie permission and never used it in any of the ystem creation.)
11. `composer require barryvdh/laravel-dompdf` + receipt PDF blade view
12. Late fee artisan command

---

## Notes

- All new controllers live under `app/Http/Controllers/Fee/`
- All new models live under `app/Models/Fee/`
- Vue pages follow existing modal CRUD pattern (see `StudentCategory/` for reference)
- Flash messages are already shared via `HandleInertiaRequests.php`
- Form requests use `authorize() = true` (permission gates can be added later)
- The project uses Tailwind CSS, indigo-600 primary color, rounded-xl/border patterns

---

## What Was Actually Built (Post-Discussion)

After this discussion, the fee and billing modules were implemented with these key decisions differing from the original plan:

### Changes from Original Plan

| Original Plan | What Was Built | Reason |
|--------------|----------------|--------|
| `fee_collections` with individual fee items | **`fee_due_items`** per-month table + simplified collections | Month-index math caused 10+ bugs; explicit per-month rows solve all of them |
| `fee_concessions` table | **`fee_discounts`** table (renamed for familiarity) | User preferred "discount" terminology |
| `term` column on `fee_structures` | **Removed** | Each exam/term has its own `fee_type` instead |
| `fee_credits` table | **`fee_advances`** (named in discussion) | Built as planned |
| `barryvdh/laravel-dompdf` for PDF | **Browser print** (A5 @media print CSS) | Simpler, no dependency, works immediately |
| `settings` table for late fee config | **Not built** | Late fee deferred — schools handle via manual discount instead |
| Late fee artisan command | **Not built** | Same reason — manual concession approach preferred |
| RBAC with Spatie roles/permissions | **Fully wired on all routes** — `permission:X` middleware on every route group. DemoDataSeeder creates 4 users (admin/teacher/accountant/student) with roles & permissions. Test helper `authUser()` creates on-the-fly permissions. | All routes protected; frontend `HandleInertiaRequests` auth sharing still commented out — once uncommented, Vue components can conditionally show/hide buttons by role/permission |
| `FeeCollectionController` (single controller) | **Split into Fee/ + Billing/ namespace** | Better separation of setup vs transactions |
| Billing Create page (all data in Inertia props) | **Lazy-loaded per-student via Axios** (Phase 4) | Performance fix: initial page load dropped from ~2-3MB to ~50KB for 600 students |
| Date filter on Index.vue (`from_miti`/`to_miti`) | **Filter changed to `payment_date_bs` column** with `date_from`/`date_to` params | Was filtering by billing period start instead of payment date — now fixed. Apply/Reset buttons moved next to date pickers |

### Completed After This Documentation

| Feature | Date | Status |
|---------|------|--------|
| FeeDueItem architecture (Path B refactor) | June 2026 | ✅ 10 bugs eliminated |
| Lazy-load fee data per student (Phase 4) | July 2026 | ✅ Page load 2-3MB → 50KB |
| RBAC fully wired on all routes | July 2026 | ✅ Permission middleware + DemoDataSeeder |
| Date filter fix (Index.vue) | July 2026 | ✅ Uses `payment_date_bs`, layout restructured |
| HandleInertiaRequests auth sharing | **Blocked** | ⏳ Commented out — frontend cannot see `$page.props.auth.permissions` |

### Architecture Summary (What Actually Runs)

The billing system now follows this core pipeline:

```
FeeType → FeeStructure → FeeAssignment (annual snapshot)
                                       ↓
                              FeeDueItem (per-month rows)
                                       ↓
                              Collection (receipt)
                                       ↓
                              FeeDueItem::recordPayment()
                              FeeDueItem::applyDiscount()
```

**Key architectural differences from the original plan:**

1. **Per-month billing rows** (`fee_due_items`) eliminate all month-index math. Each (student × fee_type × BS year × BS month) has exactly one row in the database.

2. **Single discount rule** — `resolveStudentDiscount()` picks exactly one discount per student by specificity priority. Never stacked.

3. **Discount at billing time** — Manual concession is distributed proportionally to `MONTHLY_FEE` items only (by fee type code, not ID).

4. **Collection total_amt** — Uses remaining balance (not original amount) so each receipt shows what's actually being transacted.

5. **Tax on discounted amount** — Tax is always calculated after discount: `tax = (amount_after_discount) × tax_rate`. This follows Nepal IRD rules.

6. **Balance clamped to 0** — `max(amount - paid - discount, 0)` prevents negative balances.

7. **Transport fee transparency** — Transport appears as monthly rows in billing (no special case needed — just another FeeDueItem).

8. **Mid-year transport start** — FeeDueItems created only from `transportation.start_miti` onward (no pre-start charges).

9. **Cancellation with reversal** — Cancellation reverses both `paid_amount` and `discount_amount` on FeeDueItem.

10. **Frontend simplified** — Create.vue reduced by ~300 lines. The backend sends pre-calculated due_items; frontend just displays and collects user input.
