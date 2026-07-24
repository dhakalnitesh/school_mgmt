# Billing Module — Concept & Architecture

> **Progress Tracker:** Fee/Billing Split ✅ | Period-Based Billing ✅ | Invoice Print ✅ | FeeDueItem Architecture ✅ | Lazy-Load Fee Data ✅ | RBAC Fully Wired ✅ | Date Filter Fix ✅
> **Billing Architecture:** Now follows per-month fee_due_items model: source of truth for monthly dues, eliminating month-index math.
> **Frontend performance:** Fee data lazy-loaded per-student via Axios (not all at once in Inertia page props).
> **Security:** All routes have Spatie permission middleware; frontend RBAC requires HandleInertiaRequests unblocking.

## Why Split Fee and Billing?

Originally, everything was under one "Fee" module. As the system grew, we realized there are **two distinct concerns**:

| Concern | Fee Module | Billing Module |
|---------|-----------|---------------|
| **What it does** | Defines policy & setup | Records transactions |
| **Who uses it** | Admin, Principal (setup once) | Accountant, Cashier (daily work) |
| **How often** | Rarely changes (per year) | Used multiple times daily |
| **Examples** | Fee Types, Fee Structure, Discounts | Collect Fee, Receipts, Invoices |
| **Future scope** | (stays same) | Payroll, Expenses, Other Income |

---

## The Boundary

```
FEE MODULE (Setup/Policy)              BILLING MODULE (Transactions)
═══════════════════════                 ═══════════════════════════

Fee Types ◄──── defines ────┐
Fee Structure ◄── pricing ──┤
Discounts ◄────── rules ────┤
                            │
Fee Assignments ◄─ creates ─┤ ←─── reads & updates ────►  Collections
                            │                              Collection Items
                            │                              Advances
                            │
                            │                      (future)
                            │                              Payroll
                            │                              Expenses
                            │                              Invoices
```

**Key rule:** Billing can **read** Fee data freely, but can only **write** to Fee data through controlled service methods (like `FeeAssignment::recordPayment()`).

---

## Data Flow: "Collect Fee" End-to-End

This is the most important flow to understand:

```
Step 1: Admin sets up
    FeeType "Tuition" (tax=0%, discountable=yes)
    FeeStructure (Grade 1, Year 2082, amount=10000)
    Discount "Scholarship 50%" (category=scholarship)
    
Step 2: Student is admitted (or Reconcile is run)
    FeeAssignmentService::generateForStudent()
        → Creates FeeAssignment (annual snapshot: original=10000, discount=50%, final=5000)
        → Creates FeeDueItems (one per BS month: amount=416.67 each)
        → These live in the FEE module

Step 3: Cashier collects payment
    CollectionController::store()
        → Calls CollectionService::collect()
            1. Creates Collection (receipt) → BILLING
            2. Creates CollectionItem (linked to fee_due_item_id) → BILLING
            3. Calls FeeDueItem::recordPayment(amount) → updates per-month due
               - FeeDueItem.paid_amount += amount
               - FeeDueItem.status = 'paid' | 'partial'
            4. Updates FeeAssignment.paid_amount (backward compatibility)
            5. Handles overpayment → Advance → BILLING

**The cross-module call at step 3.3 is the most important part** — Billing tells Fee "this month's due was paid" through a dedicated method, not by writing directly to the database. The `fee_due_item` is the source of truth for per-month collections, while `fee_assignment` is retained as an annual audit snapshot.

---

## Models Belonging to Each Module

### Fee Module (app/Models/Fee/)
| Model | Table | Purpose |
|-------|-------|---------|
| `FeeType` | `fee_types` | What fees exist (Tuition, Transport, Exam…) |
| `FeeStructure` | `fee_structures` | How much per grade × year |
| `FeeDiscount` | `fee_discounts` | Discount rules by student category/type |
| `FeeAssignment` | `fee_assignments` | What each student owes (snapshot) |

### Fee Module (app/Models/Fee/)
| Model | Table | Purpose |
|-------|-------|---------|
| `FeeType` | `fee_types` | What fees exist (Tuition, Transport, Exam…) |
| `FeeStructure` | `fee_structures` | How much per grade × year |
| `FeeDiscount` | `fee_discounts` | Discount rules by student category/type |
| `FeeAssignment` | `fee_assignments` | What each student owes (annual snapshot) |
| `FeeDueItem` | `fee_due_items` | Per-month billing rows (source of truth for monthly collections) |

### Billing Module (app/Models/Billing/)
| Model | Table | Purpose |
|-------|-------|---------|
| `Collection` | `fee_collections` | Payment receipt header |
| `CollectionItem` | `fee_collection_items` | Individual payment line items (with billing_year, billing_month, discount_amount) |
| `Advance` | `fee_advances` | Overpayment credit balance |

---

## Controller Responsibilities (Before vs After)

### Before (Fat Controller)
`FeeCollectionController::store()` did everything:
- Validate input (inline)
- Generate receipt number
- Convert AD→BS date
- Create Collection, Items
- Loop → update FeeAssignment paid_amount
- Loop → update FeeAssignment status
- Calculate overpayment → create/update Advance
- Redirect

### After (Thin Controller)
`Billing\CollectionController::store()` does one thing:
- Validate input (via `CollectionStoreRequest`)
- Call `CollectionService::collect()`
- Redirect

**Every line of business logic moved to the service.** The controller only handles HTTP concerns — validation, calling the service, and responding.

---

## Cross-Module Communication

Billing does NOT directly update `fee_due_items` or `fee_assignments` tables. Instead:

```
Billing\Controller           Billing\Service           Fee\Model
     │                           │                        │
     │  collect()                │                        │
     │──────────────────────────►│                        │
     │                           │  create Collection    │
     │                           │  create Items         │
     │                           │                        │
     │                           │  recordPayment()      │
     │                           │──────────────────────►│
     │                           │                        │  FeeDueItem: increment paid_amount
     │                           │                        │  FeeDueItem: recalculate status
     │                           │                        │  FeeAssignment: update paid_amount
     │                           │                        │  (backward compatibility)
     │                           │                        │
     │                           │  handle overpayment   │
     │                           │  (create Advance)     │
     │                           │                        │
     │◄──────────────────────────│                        │
     │  return Collection        │                        │
```

The `recordPayment()` method on `FeeDueItem` is the **contract** — Fee says "you can mark payments through this method, but you can't touch my data directly." The `fee_assignment` is also updated via `FeeAssignment::recordPayment()` for backward compatibility, but all per-month logic now targets `fee_due_items`.

---

## Route Structure

```
/fee/types              → Fee\FeeTypeController
/fee/structures         → Fee\FeeStructureController
/fee/discounts          → Fee\FeeDiscountController
/fee/assignments        → Fee\FeeAssignmentController
/fee/assignments/reconcile → Fee\FeeAssignmentController

/billing/collections                → Billing\CollectionController@index
/billing/collections/create         → Billing\CollectionController@create
/billing/collections (POST)         → Billing\CollectionController@store
/billing/collections/{id}/receipt   → Billing\CollectionController@receipt
/billing/collections/{id}/cancel    → Billing\CollectionController@cancel
```

All routes are protected by Spatie permission middleware. See `routes/web.php` for exact mapping — every route has a `->middleware('permission:X')` chain.

The `/fee/` prefix is setup/policy. The `/billing/` prefix is transactions.

### Old → New Route Name Mapping

| Old Name | New Name |
|----------|----------|
| `fee-types.*` | `fee.types.*` |
| `fee-structures.*` | `fee.structures.*` |
| `fee-discounts.*` | `fee.discounts.*` |
| `fee-assignments.*` | `fee.assignments.*` |
| `fee-collections.*` | `billing.collections.*` |

---

## Service Responsibilities

| Service | Module | Methods | Purpose |
|---------|--------|---------|---------|
| `FeeAssignmentService` | Fee | `generateForStudent()` | Create assignments on admission/reconcile |
| `CollectionService` | Billing | `collect()`, `cancel()`, `getPendingFees()` | Record payments, cancel receipts |

### CollectionService Methods in Detail

```php
class CollectionService
{
    // Load pending fee_due_items for a student (replaces old getPreviousDue)
    getPendingFees(Student $student, int $academicYearId): array

    // Record a payment using fee_due_items:
    //   - Creates Collection receipt
    //   - Creates CollectionItem for each item (with fee_due_item_id, discount_amount,
    //     billing_year, billing_month)
    //   - Uses remaining balance (not original amount) as billedFeeAmount
    //   - Calls FeeDueItem::recordPayment() + FeeDueItem::applyDiscount() for each
    //   - Distributes discount to MONTHLY_FEE items proportionally
    //   - Consumes advance balance (optional)
    //   - Handles overpayment → Advance
    collect(Student, academicYearId, items, totalPaid, discountAmount, fromMiti, toMiti,
            paymentMethod, remarks, collectedBy, ?advanceApplied): Collection

    // Cancel a receipt:
    //   - Marks Collection as cancelled
    //   - Calls FeeDueItem::reversePayment() + reverseDiscount() for each item
    //   - Returns advance balance if refund_amount > 0
    cancel(Collection, reason, ?refundAmount, cancelledBy): void

    // Private helpers:
    generateReceiptNo()        // RCP-YYYYMMDD-XXXX
    handleOverpayment()        // Creates/updates Advance if overpaid
    distributeDiscount()       // Allocates manual discount to MONTHLY_FEE items proportionally
}
```

### FeeAssignmentService Methods in Detail

```php
class FeeAssignmentService
{
    // Generate both fee_assignment (annual snapshot) and fee_due_items (per-month source of truth):
    //   - Looks up fee_structure amounts for the student's grade
    //   - Applies best single discount (percentage or flat, proportional distribution)
    //   - Computes tax on discounted amount
    //   - Creates FeeAssignment with snapshots (tax_percent, refundable, fineable)
    //   - Creates FeeDueItem rows (one per BS month for monthly fees)
    //   - Transport: creates rows only from transport.start_miti onward
    //   - Non-monthly: single row
    generateForStudent(Student $student, int $academicYearId, ?int $gradeId = null): void

    // Create fee_due_items from existing fee_assignments (backfill if missing)
    createDueItems(FeeAssignment $assignment): void

    // Resolve best single discount for a student by specificity priority
    resolveStudentDiscount(Student $student, int $academicYearId): ?FeeDiscount
}
```

---

## Frontend Architecture

### Filter Flow (Index.vue)

All filters are server-side via Inertia `router.get()`:

```
GET /billing/invoices?search=&academic_year_id=&payment_method=
                     &date_from=&date_to=&per_page=&show_cancelled=
```

- **search** — matches `receipt_no` or student name
- **academic_year_id** — filter by academic year
- **payment_method** — cash/bank/online
- **date_from / date_to** — filter by `payment_date_bs` (Nepali) column
- **per_page** — rows per page (10/25/50/100, capped at 100)
- **show_cancelled** — include cancelled receipts

Layout: Two-row grid. Row 1 has Search, Academic Year, Payment Method, Rows, Show Cancelled checkbox. Row 2 has From Date, To Date, Apply, Reset buttons grouped together.

### Lazy-Loaded Fee Data (Create.vue — Phase 4)

FeeDueItems are NOT sent as Inertia props on page load. Instead:

1. `BillingController@create()` sends only lightweight enrollment data (name, code, grade, section)
2. When cashier selects a student, Create.vue fires `axios.get(route('billing.invoices.student-fees', studentId))`
3. `BillingController@studentFees()` ensures due items exist for that ONE student, returns JSON `{ due_items: [...] }`
4. Fee rows render from the lazy-loaded data

This reduced the initial page response from ~2-3MB to ~50KB for a 600-student school.

## Future Scope

The Billing module is designed to grow:

```
Billing/
├── Collection/       ← Current (built)
├── Invoice/          ← Future: Generate formal invoices for sponsors/vendors
├── Payroll/          ← Future: Staff salary billing
└── Expense/          ← Future: School operational expenses
```

Each new domain gets:
- `app/Models/Billing/Payroll.php`
- `app/Http/Controllers/Billing/PayrollController.php`
- `resources/js/Pages/Billing/Payroll/`
- A new sub-item in the Billing sidebar menu

---

## Key Principles to Remember

1. **Fee = Setup, Billing = Transactions** — if it's about defining what to charge, it goes in Fee. If it's about recording money moving, it goes in Billing.
2. **Cross-module writes go through methods** — Billing never does `FeeAssignment::where(...)->update([...])` directly. It calls `$assignment->recordPayment()`.
3. **Controllers are thin, Services are fat** — controllers validate and redirect, services do the work.
4. **One transaction per operation** — collections and cancellations are wrapped in `DB::transaction()` so if anything fails, everything rolls back.

---

## Three-Table Architecture: Why All Three Tables Exist

This is a common point of confusion: if `fee_due_items` records every fee due, why do we also need `fee_collections` and `fee_collection_items`?

The answer: **they serve three distinct layers of the billing system.**

```
fee_due_items        = LEDGER / JOURNAL      (what is owed — mutable, stateful)
fee_collections      = RECEIPT / TRANSACTION (a specific payment event — append-only)
fee_collection_items = RECEIPT LINE ITEMS    (the breakdown of that event — append-only)
```

### Ledger vs. Event Log

**`fee_due_items` is a mutable ledger.** It tracks the *current* state of each obligation: `paid_amount` and `discount_amount` are running totals. If a student pays Rs. 500 today and Rs. 500 next week for the same due item, the ledger shows only `paid_amount = 1000`. It cannot tell you which receipt contributed which Rs. 500 — the per-transaction breakdown is lost.

**`fee_collections` is an append-only event log.** Each row records one payment transaction: receipt number, date, method, who collected it, and rollup totals. The row is never mutated except for a cancellation flag.

**`fee_collection_items` is the per-line breakdown of each event.** It preserves exactly which fee periods were covered by that receipt, how much was allocated to each, what discount was applied per line, and the `particular_name` snapshot (so renaming a fee type later won't change historical receipts).

### Data Unique to `fee_collections` (not in `fee_due_items`)

| Field | Why the ledger can't store it |
|-------|-------------------------------|
| `receipt_no` | Unique transaction identifier — no such concept in a per-month ledger |
| `payment_method` | cash / bank / online — receipt-level metadata |
| `collected_by` / `billing_by` | Who performed the transaction — audit trail |
| `from_miti` / `to_miti` | User-entered billing period range for this receipt |
| `advance_applied` | Advance balance consumed in this receipt |
| `perv_due_amt` | Previous due amount included |
| `reference_no` | Bank transaction reference, cheque number |
| `cancelled_at` / `cancellation_reason` / `refund_amount` | Cancellation audit trail |
| `payment_amt` | Actual cash collected (`total_paid - advance_applied`) |

### Data Unique to `fee_collection_items` (not in `fee_due_items`)

| Field | Why |
|-------|-----|
| `particular_name` | Snapshot of fee type name + month at time of receipt (survives renames) |
| `narration` | Free-text line-item notes |
| Per-receipt breakdown | When a single due item is split across two receipts, only `fee_collection_items` preserves which receipt paid what portion |

### What Would Break Without `fee_collections` / `fee_collection_items`

| Feature | Would it work? |
|---------|---------------|
| Printable receipt with receipt number | **No** — no receipt_no, no payment method, no collector info |
| Billing history / invoice listing | **No** — no transaction log to list |
| Invoice cancellation | **No** — no `cancelled_at` to set |
| Payment method tracking | **No** — `fee_due_items` has no payment method |
| Split payment per-receipt breakdown | **No** — ledger only stores aggregate paid_amount |
| Advance applied tracking | **No** — `fee_due_items` has no `advance_applied` |
| Who collected what (audit) | **No** — `fee_due_items` has no `collected_by` |
| Outstanding balance (what student owes) | **Yes** — `fee_due_items` handles this |
| FeeDueItem balance tracking | **Yes** — `fee_due_items` is the ledger |

### Accounting Analogy

This follows standard double-entry accounting:

| Table | Accounting Equivalent | Behavior |
|-------|----------------------|----------|
| `fee_due_items` | **General ledger** (asset/liability tracking) | Mutable — balances change as payments come in |
| `fee_collections` | **Journal entry header** (transaction record) | Append-only — each receipt is a new row |
| `fee_collection_items` | **Journal entry lines** (debit/credit breakdown) | Append-only — details of what was paid |

Removing `fee_collections` would be like a school saying "we track what students owe, but we don't keep receipts or a payment log." The data is not redundant — it's a necessary separation of concerns between the current-state ledger and the historical transaction record.


Includes tables showing data unique to each table and what would break if you removed them. The analogy: general ledger vs. journal entry header vs. journal entry lines â a standard accounting pattern.