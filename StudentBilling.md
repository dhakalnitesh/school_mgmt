# Student Billing — Complete Flow Reference

## 1. Overview

Student Billing handles **period-based fee collection**. Instead of collecting fees monthly (each month's separate receipt), the system allows collecting fees for a **range of months** in a single receipt. For example, a parent can pay tuition for Shrawan, Bhadra, and Asoj (3 months) at once with one receipt.

**Key features:**
- **fee_due_item as source of truth** — each per-month billing row is a dedicated DB record (no month-index math)
- **Per-month fee row expansion** — monthly fees expand into individual BS month rows from `fee_due_items` table
- **Month-level previous due** — each unpaid past month appears as its own editable row via `fee_due_items` with `status=pending`
- **Proportional overlap distribution** — when a previous collection covers N months, its amount_paid is divided by N for overlap checks
- **FeeDueItem as source of truth** — billing uses `fee_due_items` per-month rows (with amount, paid_amount, discount_amount), not `fee_structures.amount` or `fee_assignments.final_amount`; `fee_assignments` retained as annual audit snapshot
- **Fee type filtering** — fully paid one-time/per-term fees are hidden via fee_assignments status
- **Backend-authoritative billing** — amounts computed from `fee_assignments.final_amount × months`, not frontend-provided amounts
- **Discount at billing time** — manual concession distributed proportionally to MONTHLY_FEE items only
- **total_amt based on remaining balance** — each receipt shows what's being transacted now, not original amounts

**Status labels:**
| Label | Meaning |
|-------|---------|
| Pending | Fully unpaid (future month — grey badge) |
| Due: Rs. X | Partially paid or past unpaid month (amber badge) |
| ✓ Cleared | Fully paid (hidden from form) |

**Past vs. Future determination:** The `BillingController@create()` passes `currentBsYear` and `currentBsMonth` to the frontend. Each month row compares its BS year/month against the current date to determine badge color and label.

---

## 2. Architecture Principle: Backend-Authoritative Calculation

The billing system follows the principle that **the backend is the authoritative calculator for fee amounts**.

- **Frontend** handles display and user input (which fees, how much paid, billing period)
- **Backend** validates against `fee_due_items` (the source of truth) for amounts, remaining balances, and overlap

This prevents manipulation — even if a modified frontend sends incorrect amounts, the backend recalculates from the `fee_due_item`'s actual recorded amount and balance.

---

## 3. Complete Call Flow

### 3.1 Enrollment Data Enrichment (BillingController@create)

When the billing form loads, each enrollment record is enriched with:

```php
// Each enrollment in the map (Epic 1 — month-level previous due):
[
    'previous_due'          => float,     // total previous due (sum of all items.amount)
    'previous_due_items'    => array,     // [{fee_type_id, fee_type_name, frequency,
                                          //   fee_assignment_id, year, month, month_name,
                                          //   monthly_rate, paid, amount}, ...]
    'fee_assignments'       => array,     // [{fee_type_id, status, paid_amount, final_amount}, ...]
    'collections'           => array,     // [{from_miti, to_miti, items: [{fee_type_id, amount_paid, fee_amount}]}, ...]
]
```

**Old format (pre-Epic 1):** `previous_due_items` was aggregated per fee type. E.g., if Monthly Fee (Rs. 1000/month) was unpaid for Baisakh, Jestha, Ashad = one item with Rs. 3000.

**New format (Epic 1, month-level):** Each unpaid month is a separate item. E.g., Monthly Fee (Baisakh 2083): Rs. 1000, Monthly Fee (Jestha 2083): Rs. 1000, Monthly Fee (Ashad 2083): Rs. 1000 = 3 separate items.

- `previous_due_items` comes from `CollectionService::getPreviousDue()` — iterates every month of the academic year, checks all collections, returns per-(student, fee_type, bs_year, bs_month) due items
- `fee_assignments` groups all assignments for the student in the active academic year
- `collections` groups all paid (uncancelled) collections with their line items for overlap checks

### 3.2 User Flow Diagram

```
User selects Grade → Section → Student
         │
         ▼
System fetches student's fee_assignments, collections, previous_due_items (month-level) from enrollment data
         │
         ▼
buildFeeRows() runs:
  1. Add previous due rows (month-level — editable, each row = one unpaid month)
  2. For each fee structure for the grade:
     a. Skip if fully paid (one-time/per-term with fee_assignment.status=paid)
     b. If monthly AND months selected → expand into per-month rows
        - Each month independently checked for overlap with existing collections
        - Proportional distribution: collection.amount_paid ÷ countBsMonths(collection period)
        - Skip months already fully covered (remaining <= 0.01)
     c. If non-monthly (or monthly without dates) → single row
         │
         ▼
User selects From Miti and To Miti (BS dates)
         │
         ▼
Auto-watcher triggers buildFeeRows() + recalcFees()
  → bsMonthsInPeriod computed from date range
  → Per-month rows expand/contract as dates change
  → Overlap amounts recalculated proportionally per month
  → Each prev due row shows: [Prev Due] Fee Name (Month Year) — amber badge, editable amount
         │
         ▼
User adjusts paid amounts per row (partial payment allowed for both prev due and current)
         │
         ▼
User clicks "Submit Invoice"
         │
         ▼
Frontend sends:
- fee_assignment_id items (prev due rows with is_prev_due=true)
- fee_structure_id items (current period rows)
Each item includes:
{
  fee_structure_id OR fee_assignment_id,   // prev due uses fee_assignment_id (no fee_structure_id)
  amount_paid,
  is_prev_due: true/false,
  months: 1,                               // for per-month rows; monthsCount overall for single rows
  from_miti: "2082-04-01",                 // per-item date range
  to_miti: "2082-04-32",
  period_label: "Shrawan",                 // BS month name (null for non-monthly)
}
+ perv_due_amt (aggregated from prev due rows)
         │
         ▼
POST /billing/invoices → BillingController@store
  → Validates via BillingStoreRequest (fee_structure_id nullable when fee_assignment_id + is_prev_due)
  → For each item:
    - If is_prev_due → use fee_assignment_id path (updates existing assignment)
    - If regular → use fee_structure_id path (finds assignment by fee_type)
    - Per-fee-type overlap check using per-item from_miti/to_miti
    - Uses fee_assignments.final_amount (not fee_structures.amount) as source of truth
    - billedAmount = final_amount ÷ yearMonths × months
    - Caps amount_paid to remainingDue
  → Calls CollectionService::collect() with fee_due_item_id
    → Loads FeeDueItem by fee_due_item_id
    → billedFeeAmount = max(amount - paid_amount - discount_amount, 0) (remaining balance)
    → Distributes discount to MONTHLY_FEE items proportionally
    → Creates Collection (receipt) + CollectionItems
    → Records payment on FeeDueItem (recordPayment, applyDiscount)
    → Records payment on FeeAssignment (backward compatibility)
    → Handles overpayment → Advance
  → Redirects to print page
```

### 3.3 Frontend Functions (Create.vue)

#### `monthsCount` (computed, line 74)
- **Purpose:** Calculates the number of months between from_miti and to_miti
- **Formula:** `(toYear - fromYear) * 12 + (toMonth - fromMonth) + 1`
- **Minimum:** 1 (never returns 0 or negative)
- **Edge case:** If BS dates span across years (e.g., 2082-11 to 2083-02), the year subtraction handles it correctly.

#### `bsMonthsInPeriod` (computed, line 91)
- **Purpose:** Generates an array of `{year, month, name}` objects for each BS month in the selected range
- **Used by:** `buildFeeRows()` to create per-month expansion rows
- **BS Month names:** Baisakh, Jestha, Ashad, Shrawan, Bhadra, Ashwin, Kartik, Mangsir, Poush, Magh, Falgun, Chaitra

#### `buildFeeRows()` (line 198)
- **Purpose:** Creates fee rows when grade or student is selected, or dates change
- **What it does:**
  1. **Previous due rows (month-level)** — if `student.previous_due_items` exists, adds editable rows at the top with `isPrevDue: true`, amber styling. Each item from `getPreviousDue()` becomes a separate row showing:
     - `[Prev Due] Monthly Fee (Baisakh 2083)` — fee type name + BS month + year
     - Pre-filled `amount_paid` = the month's remaining due
     - Cashier can adjust the amount (partial payment)
     - Each row has `fee_assignment_id` and `is_prev_due: true`
  2. **Fee type filtering** — checks `student.fee_assignments`: if a one-time/per-term fee type has `status=paid` and `paid_amount >= final_amount`, it's skipped entirely.
  3. **Per-month expansion** — for monthly fees with dates, iterates `bsMonthsInPeriod` and creates one row per month. Each month checks proportional overlap against existing collections:
     ```js
     // Use item's own month count, not collection's total months
     const itemMonths = Math.max(1, Math.round(ci.fee_amount / monthly))
     monthPaid += ci.amount_paid / itemMonths
     ```
     This fixed the bug where collections spanning 3 months divided payment by 3 instead of by the item's own span.
     Months already fully paid (remaining <= 0.01) are skipped.
  4. **Non-monthly / monthly without dates** — single row with fee_amount = monthly × monthsCount.

#### `recalcFees()` (line 295)
- **Purpose:** Recalculates all fee amounts when dates change, checking proportional overlap per month
- **Key logic:**
  ```js
  // For each per-month row:
  const previouslyPaid = sum of (collection item amount_paid ÷ collMonths)
  row.remaining = max(row.monthly - previouslyPaid, 0)
  row.status = remaining <= 0 ? 'cleared'
    : previouslyPaid > 0 ? 'partial' : 'pending'
  ```
- **Non-monthly fees** — not recalculated; stay at base amount.

#### `visibleFeeRows` (computed, line 111)
- **Purpose:** Filters fee rows for display
- **Rule:** `row.isPrevDue || row.status !== 'cleared'`
- **Why:** Previous due rows are always shown (even though they have `status: 'cleared'`). Cleared current rows are hidden. When all rows are cleared, a green "All fees are cleared" message shows.

#### `submit()` (line 384)
- **What it sends per item (current period rows):**
  ```js
  {
    fee_structure_id: row.fee_structure_id,
    amount_paid: Number(row.amount_paid),
    months: row.periodMonth ? 1 : monthsCount.value,
    from_miti: row.periodMonth
      ? row.periodMonth.year + '-' + mm + '-01'
      : fromMiti.value,
    to_miti: row.periodMonth
      ? row.periodMonth.year + '-' + mm + '-32'
      : toMiti.value,
    period_label: row.periodMonth ? row.periodMonth.name : null,
  }
  ```
- **What it sends per previous due item (Epic 1):**
  ```js
  {
    fee_assignment_id: row.fee_assignment_id,  // directly references the assignment
    amount_paid: Number(row.amount_paid),
    is_prev_due: true,
    months: 1,                                   // always 1 month per row
    from_miti: from date for that month,
    to_miti: to date for that month,
    period_label: row.month_name,
  }
  ```
  - `form.perv_due_amt = totalPrevDue.value` — total aggregated from prev due rows
  - Previous due rows (`isPrevDue`) ARE included in `activeRows` — sent with `fee_assignment_id` (not `fee_structure_id`)
  - Backend uses different code path: when `is_prev_due=true` and `fee_assignment_id` present, it updates the existing assignment's paid_amount directly without fee_structure lookup
  - Submit button disabled when `totalPaidAmt <= 0 && totalPrevDue <= 0`

### 3.4 Backend Functions

#### `BillingController@store` (line 111)

1. Validates request via `BillingStoreRequest`
   - `fee_due_item_id` → required for each item
   - `discount_amount` → nullable, numeric
   - `discount_reason` → required_if discount_amount > 0
2. Calls `ensureDueItemsExist()` — auto-generates missing `fee_due_items` via `FeeAssignmentService::createDueItems()` if any assignments exist without corresponding due items
3. For each item:
   - Loads `FeeDueItem` directly by `fee_due_item_id`
   - No overlap check needed — fee_due_items are the source of truth
   - No month-index math — the due item has the exact amount for that month
   - `billedFeeAmount = max(amount - paid_amount - discount_amount, 0)` (remaining balance)
   - `amount_paid` is what the user is paying now (can be partial)
4. If no items with `amount_paid > 0` and no previous due, returns error
5. Calls `CollectionService::collect()` with per-item data
6. Passes `pervDueAmt` and optional `discountAmount`/`discountReason`
7. Redirects to print page with `?auto_print=1`

#### `CollectionService::collect()` (line 79)

The core billing engine, rewritten to use `fee_due_items`:

1. **For each item, load FeeDueItem:**
   ```php
   $feeDueItem = FeeDueItem::with('feeType')->find($item['fee_due_item_id']);
   ```
2. **Compute remaining balance (not original amount):**
   ```php
   $billedFeeAmount = max($feeDueItem->amount - $feeDueItem->paid_amount - $feeDueItem->discount_amount, 0);
   ```
3. **Generate particular name:** "Fee Name (Month Year)" format using billing_month label
4. **Accumulate totalAmt, totalTaxAmt** from billedFeeAmounts
5. **Distribute discount** to MONTHLY_FEE items proportionally (last item gets rounding remainder)
6. **Create Collection** (receipt header):
   - `total_amt` = sum of remaining balances (what's being transacted now)
   - `net_amount` = total_amt + pervDueAmt - discountAmount
   - `due_amount` = max(net_amount - totalEffectivePayments, 0)
7. **Create CollectionItems:**
   ```php
   CollectionItem::create([
       'fee_collection_id' => $collection->id,
       'fee_assignment_id' => $feeDueItem->fee_assignment_id,
       'billing_year' => ...,
       'billing_month' => ...,
       'particular_name' => ...,
       'fee_amount' => $billedFeeAmount,        // remaining balance
       'tax_amount' => $itemTaxAmount,
       'amount_paid' => $paidAmount,
       'discount_amount' => $itemDiscount,
       'due_amount' => $billedFeeAmount - $paidAmount - $itemDiscount,
       'due_clear' => $paidAmount + $itemDiscount >= $billedFeeAmount,
       'fee_clear' => $paidAmount + $itemDiscount >= $billedFeeAmount,
   ]);
   ```
8. **Update FeeDueItem:**
   ```php
   $feeDueItem->recordPayment($detail['amount_paid']);
   if ($detail['discount_amount'] > 0) {
       $feeDueItem->applyDiscount($detail['discount_amount']);
   }
   ```
9. **Update FeeAssignment** (backward compatibility)
10. **Handle overpayment/advance**

#### `CollectionService::collect()` (line 79)

The core billing engine. Key steps:

1. **For each item, compute billed amount:**
   ```php
   $baseAmount = $item['base_amount'];  // from fee_structures table
   $isMonthly = $feeType && $feeType->frequency === 'monthly';
   $billedFeeAmount = $isMonthly ? $baseAmount * $itemMonths : $baseAmount;
   ```
2. **Generate particular name:**
   ```php
   if ($isMonthly && $periodLabel) {
       $particularName = $feeType->name . ' (' . $periodLabel . ')';  // "Coaching Fee (Ashad)"
   } else {
       $particularName = $isMonthly
           ? $feeType->name . ' (' . $itemMonths . ' months)'
           : $feeType->name;
   }
   ```
3. **Create Collection** (receipt header) with:
   - `total_amt` = sum of billed amounts
   - `net_amount` = total_amt + perv_due_amt
   - `due_amount` = net_amount - total_paid
   - `perv_due_amt` — tracked on collection for display
4. **Create CollectionItems** — one per item with `particular_name`, `fee_amount`, `amount_paid`
5. **Call `FeeAssignment::recordPayment()`** for each item
6. **Handle overpayment** → if total_paid > net_amount, excess to Advance table

#### `CollectionService::getPreviousDue()` (line 30 — rewritten for Epic 1)
- **Returns:** `{total: float, items: [{fee_type_id, fee_type_name, frequency, fee_assignment_id, year, month, month_name, monthly_rate, paid, amount}]}`
- **How it works (month-level granularity):**
  1. Gets all months in the active academic year (from `start_miti` to `end_miti`) via `getAllBsMonths()`
  2. For each `fee_assignment` with frequency `monthly`:
     - Computes `monthlyRate = final_amount / yearMonths`
     - For each month in the year, checks all non-cancelled collections for this student
     - Uses `periodsOverlap()` to find collections covering this month
     - Distributes `amount_paid` from overlapping collections using the item's own month count
     - Remaining = `monthlyRate - totalPaidForThisMonth`
  3. Returns items where `remaining > 0.01` (floating-point safe comparison)
  4. Items NOT returned for fully paid months (remaining <= 0.01)
  5. Previous due items return `fee_assignment_id` (not `fee_structure_id`) — used directly in billing form

**Old behavior (pre-Epic 1):** Aggregated dues per fee_type_id as a single amount across all months.
**New behavior:** Each unpaid month is an individual item with its own year, month, month_name, and remaining amount.

#### `CollectionService::cancel()` (line 207)
1. Validates receipt isn't already cancelled
2. Updates Collection: `cancelled_at`, `cancellation_reason`, `cancelled_by`, `refund_amount`
3. For each item, calls `FeeAssignment::reversePayment()` which decrements `paid_amount` and recalculates status

#### `Collection::generateBillNo()` (line 70)
- **Format:** `{BS-Year}-{BS-Month}-{Sequential}`
  - Example: `2083-03-001`, `2083-03-042`, `2083-03-1001`
- **How it works:**
  - Converts today's AD date to BS
  - Queries the last bill_no for this year-month with LIKE pattern
  - Parses the sequence number from the last segment (after the last `-`)
  - Increments by 1
  - Pads to minimum 3 digits, but allows more for numbers > 999

---

## 4. Fee Calculation Rules

| Fee Type Frequency | Calculation | Example |
|-------------------|-------------|---------|
| `monthly` | `base_amount × itemMonths` | Tuition 5000 × 1 month = 5000 (per-month row) |
| `yearly` | `base_amount` (no multiplication) | Annual fee 2000 = 2000 |
| `one_time` | `base_amount` (no multiplication) | Admission fee 500 = 500 |
| `term` | `base_amount` (no multiplication) | Exam fee 1000 = 1000 |

**Annual FeeAssignment calculation:**
```php
$annualAmount = $isMonthly ? $monthlyRate * $academicYearMonths : $monthlyRate;
```

---

## 5. Proportional Overlap Distribution

When checking if a previous collection overlaps with a current billing month, the system distributes the collection's `amount_paid` proportionally across the months it covers.

**Example:**
- Previous collection: from_miti=2082-04-01, to_miti=2082-06-32 (3 months: Shrawan, Bhadra, Ashwin)
- Amount paid: Rs. 3000 for Tuition fee
- Collection months: 3
- Proportional contribution per month: `3000 ÷ 3 = 1000`

When billing for Ashwin (month 6) separately:
- Overlap amount applied: Rs. 1000 (only 1/3 of the collection)
- Remaining due for Ashwin: monthlyRate - 1000

**Why proportional?** Prevents double-crediting the full payment against every month in a multi-month range.

**Critical fix — item-level month count (not collection-level):**
The overlap calculation uses the **item's own month count** (derived from `fee_amount ÷ monthlyRate`), not the collection's total month span. This fixes the bug where a collection spanning 3 months would divide `amount_paid` by 3 for every item, even if an individual item only covered 1 month.

```php
// Correct (current):
$itemMonths = max(1, (int) round($oi->fee_amount / max($effectiveMonthlyRate, 1)));
$alreadyPaid += $oi->amount_paid / $itemMonths;

// Wrong (old):
$alreadyPaid += $oi->amount_paid / $collectionMonths;  // always divided by collection span
```

---

## 6. Edge Cases

### 6.1 No Fee Structures for Grade
Shows: "No fee particulars found for this class." Submit button is not shown.

### 6.2 Zero Amount Paid
Submit button disabled when `totalPaidAmt <= 0 && totalPrevDue <= 0`. A receipt must have at least some payment or previous due.

### 6.3 Only Previous Due (No New Charges)
When all current fees are cleared but previous due exists:
- `form.items` = prev due items only (with `fee_assignment_id`, `is_prev_due=true`)
- `form.perv_due_amt = totalPrevDue`
- Backend allows items with only prev due rows (no fee_structure_id items)
- Collection created with prev due amounts only

### 6.4 Overpayment (Advance)
When `totalPaid > net_amount`:
- Excess stored as Advance for the student
- Key: `(student_id, academic_year_id)` — unique per student per year
- Automatically adjusted against future payments

### 6.5 Partial Payment
Per-row amount_paid can be less than the full fee_amount. System tracks:
- `due_clear` — whether this particular item's due is clear
- `fee_clear` — whether this fee assignment is fully paid
- Collection-level `due_amount`, `is_due_clear`, `is_bill_clear`

### 6.6 Invoice Cancellation
- Cannot cancel an already-cancelled invoice
- Reverses all payments via `FeeAssignment::reversePayment()`
- Invoice preserved (not deleted) with CANCELLED watermark
- Refund amount tracks money returned

### 6.7 Fee Type Filtering
One-time and per-term fees are filtered out entirely when the student's `fee_assignment` shows `status=paid` AND `paid_amount >= final_amount`. Monthly fees check individual month coverage via collections.

### 6.8 Fully Paid Months (Hidden)
Months with `remaining <= 0.01` are skipped in `buildFeeRows()`. Cleared rows from `recalcFees()` are hidden by `visibleFeeRows` (unless `isPrevDue`). When all rows are cleared, a green "All fees are cleared" message displays.

### 6.9 Concurrent Bill Number Generation
`generateBillNo()` does NOT use DB locking. Acceptable for current scope. Future improvement: use `DB::raw("... FOR UPDATE")` in a transaction.

### 6.10 BS Date Edge Cases
- `monthsCount` floors to 1 minimum
- Per-item `to_miti` uses `-32` suffix (BS months max 32 days, lexicographically comparable)
- String comparison `YYYY-MM-DD` format is lexicographically valid for BS dates

---

## 7. Database Queries Per Request (store)

| # | Query | Purpose |
|---|-------|---------|
| 1 | `SELECT fee_structures ...` (1 per item) | Look up fee structure amount |
| 2 | `SELECT collection_items ... JOIN collections ...` | Overlap check per fee type |
| 3 | `SELECT fee_assignments ...` then INSERT or use | Find or create fee assignment |
| 4 | `INSERT INTO fee_collections` | Create receipt |
| 5 | `INSERT INTO fee_collection_items` (1 per item) | Create line items |
| 6 | `UPDATE fee_assignments SET paid_amount ...` (1 per item) | Record payment |
| 7 | `SELECT fee_advances ...` then INSERT/UPDATE | Handle overpayment |

All wrapped in a single `DB::transaction()`. If any query fails, everything rolls back.

---

## 8. Key Files Reference

| File | Lines | Role |
|------|-------|------|
| `resources/js/Pages/Billing/StudentBilling/Create.vue` | ~858 | Fee collection form with fee_due_item-based rows, manual discount section, Tax column, advance balance |
 | `resources/js/Pages/Billing/StudentBilling/Index.vue` | ~300 | Invoice list with server-side filters: search, academic_year_id, payment_method, date_from/date_to (payment_date_bs), per_page, show_cancelled. Two-row grid layout. |
| `resources/js/Pages/Billing/StudentBilling/Receipt.vue` | ~352 | Invoice print/receipt page with auto-print, A5 CSS, browser header suppression, Nitesh Dhakal signature |
| `resources/js/Pages/Fee/Assignment/Index.vue` | ~434 | Fee assignment list with detail icon showing month-by-month fee_due_items breakdown |
| `resources/js/Pages/Fee/Discount/CreateModal.vue` | — | Discount create (includes academic year dropdown) |
| `resources/js/Pages/Fee/Discount/EditModal.vue` | — | Discount edit (includes academic year dropdown) |
| `resources/js/Pages/Fee/Discount/Index.vue` | — | Discount list (includes Academic Year column) |
| `app/Http/Controllers/Billing/BillingController.php` | ~310 | HTTP handler: create (enrollment with month-level prev due), store (dual path: fee_assignment_id for prev due, fee_structure_id for current), cancel, print |
| `app/Http/Requests/Billing/BillingStoreRequest.php` | ~46 | Validation: fee_structure_id nullable, discount_amount + mandatory discount_reason, fee_assignment_id + is_prev_due for prev due items |
| `app/Services/Billing/CollectionService.php` | ~260 | Core billing: collect (supports discountAmount), getPreviousDue (month-level via getAllBsMonths + periodsOverlap), cancel, particular naming with period_label |
| `app/Services/FeeAssignmentService.php` | ~182 | Annual obligation computation (two-pass flat discount, academic_year_id filter on discounts, transport fee auto-gen) |
| `app/Services/StudentCodeService.php` | — | Auto-generates student_code and registration_no |
| `app/Http/Controllers/Fee/FeeAssignmentController.php` | — | reconcile with optional student_id; students endpoint for search |
| `app/Models/Billing/Collection.php` | ~133 | Receipt model + receipt_no generation (RCP-YYYYMMDD-XXXX) |
| `app/Models/Billing/CollectionItem.php` | ~50 | Line item model |
| `app/Models/Billing/Advance.php` | ~40 | Overpayment tracking per (student_id, academic_year_id) |
| `app/Models/Fee/FeeAssignment.php` | ~105 | Student fee obligation + recordPayment / reversePayment + balance appended |
| `app/Models/Fee/FeeDiscount.php` | ~44 | Discount model with academicYear() relationship |
| `routes/web.php` | — | Billing routes (billing.invoices.*), GET students endpoint |
| `app/Http/Middleware/HandleInertiaRequests.php` | — | Shares school config (name, address, ward_no, phone, email) and flash messages |
| `database/migrations/2026_06_18_000005` | — | fee_collections table (with discount_amount, cancellation fields, receipt_no) |
| `database/migrations/2026_06_18_000006` | — | fee_collection_items table |
| `database/migrations/2026_06_18_000007` | — | fee_advances table |
| `database/migrations/2026_06_23_081451_add_academic_year_id_to_fee_discounts_table.php` | — | Adds academic_year_id to fee_discounts |

---

## 9. Important BS Date Conventions

- **Format:** `YYYY-MM-DD` (e.g., `2082-04-01`)
- **Month end:** approximated as `-32` (BS months max 32 days; safe for lexicographic string comparison)
- **BS month names:** Baisakh (1), Jestha (2), Ashad (3), Shrawan (4), Bhadra (5), Ashwin (6), Kartik (7), Mangsir (8), Poush (9), Magh (10), Falgun (11), Chaitra (12)
- **AD conversion:** `(new LaravelNepaliDate($bsDate))->toEnglishDate('Y-m-d', 'en')`

**Comparison safety:** BS dates in `YYYY-MM-DD` format are lexicographically comparable as strings. For example `"2082-04-01" <= "2082-04-32"` works correctly in both PHP and JavaScript.

---

## 10. Recent Changes

### 10.1 Epic 2 — Advance Balance Handling

**Date:** June 2026

**Change:** Cashiers can now manually apply student advance (credit) balance against current fees during billing.

**Key changes:**

| File | Change |
|------|--------|
| `BillingController@create()` | Loads Advance records, passes `advance_balance` in enrollment data |
| `BillingController@store()` | Reads `advance_applied`, passes to CollectionService, appends advance note to remarks |
| `BillingStoreRequest` | Added `advance_applied` validation |
| `CollectionService@collect()` | Added `$advanceApplied` parameter; `$cashReceived = $itemTotal - $advanceApplied`; consumes advance balance; fixed overpayment check |
| `Create.vue` | `studentAdvanceBalance` computed, `maxAdvanceApplicable` cap, indigo advance UI box with Max button, summary shows "Advance Applied" line, `advanceApplied` reset on form clear |

**Flow:**
1. Student with advance balance is selected in billing form
2. Indigo "Advance Balance" box shows available credit
3. Cashier enters amount to apply (capped to remaining due)
4. On submit: items are paid in full (fee_assignments updated), collection records actual cash received as `total_paid`, advance balance is reduced
5. Receipt remarks document the advance application

### 10.2 Epic 1 — Month-Level Previous Due Tracking

**Date:** June 2026

**Change:** `getPreviousDue()` rewritten to return per-month granularity. Previous due rows are now editable, individual month rows in the billing form.

**Key changes:**

| File | Change |
|------|--------|
| `CollectionService.php` | Replaced aggregated `getPreviousDue()` with month-level iteration. Added `getAllBsMonths()` and `periodsOverlap()` helpers. |
| `BillingController@store` | Added `fee_assignment_id` handling path for prev due items. When `is_prev_due=true`, updates assignment directly without fee_structure lookup. |
| `BillingStoreRequest` | Made `fee_structure_id` nullable. Added `fee_assignment_id` (integer) and `is_prev_due` (boolean) validation. |
| `Create.vue` | `buildFeeRows()` — prev due items are now editable rows (not readonly). Each gets `fee_assignment_id`, `periodMonth`, `is_prev_due`. |
| | `submit()` — prev due items are included in `activeRows` and sent with `fee_assignment_id` |

**Before:** Previous due was a single aggregated amount per fee type (e.g., "Monthly Fee: Rs. 3000" for 3 unpaid months).

**After:** Each unpaid month is a separate row (e.g., "Monthly Fee (Baisakh 2083): Rs. 1000", "Monthly Fee (Jestha 2083): Rs. 1000") with editable amounts and `fee_assignment_id`.

### 10.2 Phase 1.1 — Fee Assignment as Source of Truth

**Change:** `BillingController@store` reads `fee_assignments.final_amount` instead of `fee_structures.amount`.

**Before:** The controller looked up `fee_structures.amount` and calculated billed amounts directly. This ignored any discount or tax applied during fee assignment generation.

**After:** The controller finds the existing `FeeAssignment` for the student/fee-type/year combination and uses `final_amount / yearMonths` as the effective monthly rate:

```php
$assignment = FeeAssignment::where('student_id', $student->id)
    ->where('fee_type_id', $feeStructure->fee_type_id)
    ->where('academic_year_id', $validated['academic_year_id'])
    ->first();

if (!$assignment) {
    continue; // Skip — no assignment means no obligation
}

$effectiveMonthlyRate = $assignment->final_amount / $yearMonths;
```

**Frontend:** `Create.vue::buildFeeRows()` also uses `fee_assignments.final_amount`:
```js
const effectiveMonthly = hasAssignment
    ? fa.final_amount / props.academicYearMonths
    : rawMonthly
```

**Impact:** Discounts and tax applied during fee assignment generation are now reflected in billing.

### 10.3 Phase 1.1 — Tax Display Per Row

A "Tax" column was added to the fee table in `Create.vue` between the Particular and Amount columns:
- **`✓ X%`** (green badge with checkmark) — shown when `fee_type.tax_percent > 0`
- **`—`** (dash) — shown when tax-exempt

The summary section below the table shows:
- Total amount of taxable items
- Tax subtotal
- Subtotal (excl. tax)
- Previous due
- Total paid
- Due amount

Tax is calculated in the frontend as: `taxPortion = rowAmount - (rowAmount / (1 + taxPercent / 100))` — this extracts the tax component from the fee_amount (which is `fee_assignment.final_amount` inclusive of tax).

### 10.4 Phase 1.3 — Manual Discount at Billing Time

**Change:** A "Concession / Discount" section was added to the billing form, wired through the backend.

**Frontend (`Create.vue`):**
- Amber-colored box with label "Concession / Discount"
- `discount_amount` number input (0.00 default)
- When `discount_amount > 0`, a mandatory `discount_reason` text input appears
- Located in the right sidebar of the summary section, above Payment Method

**Request Validation (`BillingStoreRequest`):**
```php
'discount_amount' => 'nullable|numeric|min:0',
'discount_reason' => 'required_if:discount_amount,>0|string',
```

**Controller (`BillingController@store`):**
- Appends discount note to remarks: `"Discount (Rs. X.XX): reason."`
- Passes `discountAmount` to `CollectionService::collect()`

**Service (`CollectionService::collect()`):**
```php
$netAmount = ($totalAmt + $pervDueAmt) - $discountAmount;
```

**Storage:** `fee_collections.discount_amount` column stores the discount. The reason is embedded in `fee_collections.remarks` (no separate column).

**Reset on success:** The form resets `discount_amount` and `discount_reason` to defaults after successful submission.

### 10.5 Index.vue Cleanup

**Changes to `Billing/StudentBilling/Index.vue`:**
- **"Type" column removed** — was not informative (all invoices show the same type)
- **Search label text** changed from "Search invoice..." to "Search by receipt no..."
- Search queries `receipt_no` and student name only (not other fields)

### 10.6 Option A — Academic Year on Fee Discounts

**Migration:** `2026_06_23_081451_add_academic_year_id_to_fee_discounts_table.php`

Adds nullable `academic_year_id` FK to `fee_discounts`:
- `null` = applies to all academic years (backward compatible)
- Specific year = applies only to that year

**Service filter** (`FeeAssignmentService::generateForStudent()`):
```php
$discounts = FeeDiscount::where('is_active', true)
    ->where(function ($q) use ($academicYearId) {
        $q->where('academic_year_id', $academicYearId)
            ->orWhereNull('academic_year_id');
    })
    ->get();
```

**UI:**
- `CreateModal.vue`: Academic Year dropdown (optional, can leave blank)
- `EditModal.vue`: Academic Year dropdown with pre-selected value
- `Index.vue`: Displays "Academic Year" column (year name or "All Years")

### 10.7 FeeDueItem Architecture (Epic 9 — June 2026)

**Change:** Replaced month-index math with dedicated `fee_due_items` table. This is a fundamental architecture change that eliminates 10 known bugs.

**Key changes:**

| File | Change |
|------|--------|
| `database/migrations/2026_06_29_000001_create_fee_due_items_table.php` | Creates `fee_due_items` table |
| `database/migrations/2026_06_29_000002_add_billing_year_month_to_fee_collection_items_table.php` | Adds `billing_year`, `billing_month` to collection_items |
| `database/migrations/2026_06_29_103402_add_discount_amount_to_fee_due_items_and_collection_items.php` | Adds `discount_amount` to both tables |
| `app/Models/Fee/FeeDueItem.php` | New model with `recordPayment()`, `reversePayment()`, `applyDiscount()`, `reverseDiscount()`, `recalculateStatus()` (uses paid+discount), `getBalanceAttribute()` (clamped to 0) |
| `app/Services/FeeAssignmentService.php` | Added `createDueItems()`, `resolveStudentDiscount()` (specificity priority), tax calculated on discounted amount |
| `app/Services/Billing/CollectionService.php` | `collect()` uses `fee_due_item_id`, remaining balance, distributes discount to MONTHLY_FEE. `getPendingFees()` queries fee_due_items. `cancel()` reverses fee_due_items |
| `app/Http/Controllers/Billing/BillingController.php` | `create()` sends `fee_due_items` with `fee_due_item_id`. `store()` validates `fee_due_item_id`. `ensureDueItemsExist()` helper |
| `BillingStoreRequest` | Added `fee_due_item_id` validation |
| `Create.vue` | Simplified: removed ~300 lines of overlap/allocation math. Builds rows from backend `due_items` |
| `Receipt.vue` | Shows discount line + net amount + due amount |

**Bugs fixed by this change:**

1. Transport invisible in billing form (no FeeStructure record)
2. Mid-year transport overcharged (billed from Baisakh instead of start_miti)
3. Float precision drift from repeated `final_amount / 12`
4. Month-boundary overlap bugs
5. Discount stacking (multiple discounts applied simultaneously)
6. Tax calculated on full amount instead of discounted amount
7. Tax_percent missing from eager load (invisible in UI)
8. Balance going negative when discount > remaining due
9. Collection `total_amt` showing original amount instead of remaining balance
10. No discount allocation tracking per item

**Discount resolution (single best discount):**
- `resolveStudentDiscount()` picks ONE discount per student
- Priority: (category+type) → (category only) → (type only)
- Same-priority ties use higher value
- Never stacked

**Discount distribution at billing:**
- Manual concession (at billing time) allocated to MONTHLY_FEE items only
- Distributed proportionally by fee_amount share
- Last item gets rounding remainder
- Stored on both collection_item and fee_due_item

**Collection total_amt fix:**
- Uses remaining balance (`amount - paid - discount`) not original amount
- Partial payment receipt: `total_amt` = remaining balances being collected (not original full amounts)

### 10.8 Index.vue Date Filter Fix (July 2026)

**Problem:** The date filter columns `from_miti`/`to_miti` filtered by billing period start/end, but users expected payment date. Labels said "From Miti" misleadingly. Apply/Reset buttons were on a separate row from date pickers, making the UI feel disconnected.

**Fix:**
| File | Change |
|------|--------|
| `BillingController.php` | Filter changed from `from_miti`/`to_miti` → `payment_date_bs` column. Params renamed `date_from`/`date_to`. |
| `Index.vue` | `fromMiti`/`toMiti` refs → `dateFrom`/`dateTo`. Layout restructured: Row 1 has Search (4), Academic Year (3), Payment Method (2), Rows (1), Show Cancelled (2). Row 2 has From Date (4), To Date (4), Apply (2), Reset (2). "Show cancelled" checkbox uncommented. |

### 10.9 Receipt.vue Polish (June 2026)

**Change:** Receipt.vue was updated for cleaner print output and consistent typography.

**Key changes:**

| File | Change |
|------|--------|
| `Receipt.vue` | **Print CSS** — moved to non-scoped `<style>` block (scoped styles don't apply in print). `@page { margin: 0; }` suppresses browser print headers (URL, date, title). Font sizes reduced to 7pt base, spacing condensed to fit A5. |
| | **Font weight** — All `<strong>` tags replaced with `<span class="font-medium">`. School name and "Fee Receipt" headings changed from `font-bold` to `font-medium`. |
| | **Parent row removed** — `parentName` computed deleted; student info only shows Name, Class, Student Code, and Period. |
| | **Signature section** — Changed from "Authorized Signature" to "Nitesh Dhakal" (right side). "Received By" on left. Uses `grid grid-cols-2` layout. |
| | **Receipt No fallback** — Received By fallback changed from `'______________'` to `'Nitesh Dhakal'` (then reverted to `'______________'` per user request). |

**Print output:** The A5 print now suppresses browser header/footer automatically via `@page { margin: 0; }` — users no longer need to manually uncheck "Headers and footers" in the print dialog.
