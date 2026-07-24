# Fix Receipt Due Amount — Implementation Plan

## Problem
Receipt shows Due Amount = Rs. 1,100 (remaining on only 4 paid items), but student's true outstanding is Rs. 8,900. Unpaid items are invisible on the receipt.

## Changes

### 1. `app/Http/Controllers/Billing/BillingController.php`

**Add import:**
```php
use Illuminate\Support\Facades\DB;
```

**Replace `print()` method** (lines 306-321):

Old:
```php
public function print(Collection $collection)
{
    $collection->load([
        'student.academicRecords' => fn($q) => $q->with(['grade', 'section']),
        'student.parentDetail',
        'items.feeAssignment.feeType',
        'collectedBy',
        'academicYear',
        'grade',
        'section',
    ]);

    return Inertia::render('Billing/StudentBilling/Receipt', [
        'collection' => $collection,
    ]);
}
```

New:
```php
public function print(Collection $collection)
{
    $collection->load([
        'student.academicRecords' => fn($q) => $q->with(['grade', 'section']),
        'student.parentDetail',
        'items',
        'collectedBy',
        'academicYear',
        'grade',
        'section',
    ]);

    // Build lookup of collection items by composite key for matching
    $collectionItemLookup = [];
    foreach ($collection->items as $item) {
        $key = ($item->fee_assignment_id ?? 'null') . '|' .
               ($item->student_service_enrollment_id ?? 'null') . '|' .
               $item->billing_year . '|' .
               $item->billing_month;
        $collectionItemLookup[$key] = $item;
    }

    // Get ALL fee due items for this student + year
    $allDueItems = FeeDueItem::with('feeType')
        ->where('student_id', $collection->student_id)
        ->where('academic_year_id', $collection->academic_year_id)
        ->get();

    $mergedItems = [];
    $totalFeeAmt = 0;
    $totalPreviouslyPaid = 0;

    foreach ($allDueItems as $dueItem) {
        $balance = round($dueItem->amount - $dueItem->paid_amount - ($dueItem->discount_amount ?? 0), 2);

        $key = ($dueItem->fee_assignment_id ?? 'null') . '|' .
               ($dueItem->student_service_enrollment_id ?? 'null') . '|' .
               $dueItem->billing_year . '|' .
               $dueItem->billing_month;
        $colItem = $collectionItemLookup[$key] ?? null;

        // Skip fully-paid items not paid in this collection
        if ($balance <= 0 && !$colItem) continue;

        $monthName = self::BS_MONTHS[$dueItem->billing_month - 1] ?? '';
        $particularName = $dueItem->feeType?->name . ' (' . $monthName . ' ' . $dueItem->billing_year . ')';

        $paidInThisCollection = $colItem ? (float) $colItem->amount_paid : 0;
        $totalFeeAmt += (float) $dueItem->amount;
        $totalPreviouslyPaid += (float) $dueItem->paid_amount - $paidInThisCollection;

        $mergedItems[] = [
            'particular_name' => $particularName,
            'fee_amount' => (float) $dueItem->amount,
            'amount_paid_this' => $paidInThisCollection,
            'is_paid_in_this_collection' => $colItem ? true : false,
            'balance' => $balance,
            'is_fully_paid' => $balance <= 0,
        ];
    }

    $dueAmount = round($totalFeeAmt - $collection->total_paid - $totalPreviouslyPaid, 2);

    return Inertia::render('Billing/StudentBilling/Receipt', [
        'collection' => $collection,
        'allItems' => $mergedItems,
        'totalFeeAmt' => $totalFeeAmt,
        'totalPreviouslyPaid' => $totalPreviouslyPaid,
        'dueAmountTotal' => max($dueAmount, 0),
    ]);
}
```

### 2. `resources/js/Pages/Billing/StudentBilling/Receipt.vue`

**Update `<script setup>`:**

Replace:
```js
const props = defineProps({
    collection: Object,
})
```
With:
```js
const props = defineProps({
    collection: Object,
    allItems: { type: Array, default: () => [] },
    totalFeeAmt: { type: Number, default: 0 },
    totalPreviouslyPaid: { type: Number, default: 0 },
    dueAmountTotal: { type: Number, default: 0 },
})
```

Replace:
```js
const items = computed(() => props.collection?.items || [])
const totalPaid = computed(() => Number(props.collection?.total_paid || 0))
const totalAmt = computed(() => Number(props.collection?.total_amt || 0))
const pervDueAmt = computed(() => Number(props.collection?.perv_due_amt || 0))
const netAmount = computed(() => Number(props.collection?.net_amount || 0))
const dueAmount = computed(() => Number(props.collection?.due_amount || 0))
const discountAmount = computed(() => Number(props.collection?.discount_amount || 0))
```
With:
```js
const items = computed(() => props.allItems || [])
const totalPaid = computed(() => Number(props.collection?.total_paid || 0))
const totalAmt = computed(() => Number(props.totalFeeAmt || 0))
const pervDueAmt = computed(() => Number(props.totalPreviouslyPaid || 0))
const netAmount = computed(() => Number(props.totalFeeAmt || 0))
const dueAmount = computed(() => Number(props.dueAmountTotal || 0))
const discountAmount = computed(() => Number(props.collection?.discount_amount || 0))
```

**Update the totalTax computed:**
```js
const totalTax = computed(() => {
    return 0  // No tax display needed for merged items
})
```

**Update items table (template lines 161-237):**

Replace the `<tr>` for fee items (lines 180-193):
```html
<!-- Fee Items -->
<tr v-for="(item, idx) in items" :key="idx">
    <td class="border border-gray-800 p-1.5 text-center">{{ idx + 1 }}</td>
    <td class="border border-gray-800 p-1.5">
        {{ item.particular_name }}
        <span v-if="item.is_fully_paid"
            class="ml-1 inline-flex items-center rounded-full bg-green-100 px-1.5 py-0.5 text-[10px] font-medium text-green-700">Paid</span>
    </td>
    <td class="border border-gray-800 p-1.5 text-right">{{ Number(item.fee_amount).toLocaleString() }}</td>
    <td class="border border-gray-800 p-1.5 text-right">{{ Number(item.amount_paid_this).toLocaleString() }}</td>
</tr>
```

Replace the summary section (lines 203-235):
```html
<!-- Summary Rows -->
<tr class="font-bold border-t-2 border-gray-800 bg-gray-50">
    <td colspan="2" class="border border-gray-800 p-1.5 text-right">Total Bill</td>
    <td class="border border-gray-800 p-1.5 text-right">{{ totalAmt.toLocaleString() }}</td>
    <td class="border border-gray-800 p-1.5 text-right"></td>
</tr>
<tr v-if="totalPreviouslyPaid > 0" class="font-bold">
    <td colspan="2" class="border border-gray-800 p-1.5 text-right">Previously Paid</td>
    <td class="border border-gray-800 p-1.5 text-right"></td>
    <td class="border border-gray-800 p-1.5 text-right">{{ totalPreviouslyPaid.toLocaleString() }}</td>
</tr>
<tr class="font-bold text-green-700 bg-green-50">
    <td colspan="2" class="border border-gray-800 p-1.5 text-right">Total Paid</td>
    <td colspan="2" class="border border-gray-800 p-1.5 text-right">{{ totalPaid.toLocaleString() }}</td>
</tr>
<tr v-if="dueAmount > 0" class="font-bold text-red-700 bg-red-50">
    <td colspan="2" class="border border-gray-800 p-1.5 text-right">Due Amount</td>
    <td colspan="2" class="border border-gray-800 p-1.5 text-right">{{ dueAmount.toLocaleString() }}</td>
</tr>
```

## Files Changed
- `app/Http/Controllers/Billing/BillingController.php`
- `resources/js/Pages/Billing/StudentBilling/Receipt.vue`

## Verification
1. `npm run build`
2. `php artisan test`
3. Manual: Create invoice with partial payment, verify receipt shows all items with correct totals
