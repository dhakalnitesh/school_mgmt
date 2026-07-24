# Fix: StudentController — Add OptionalServiceBilling on Admission

## Root Cause

`StudentController::store()` creates the transport enrollment (`StudentServiceEnrollment` + `TransportAssignment`) at lines 251-273, but never calls `OptionalServiceBillingService::generateForStudent()` to generate FeeDueItems. Only `FeeAssignmentService::generateForStudent()` is called (line 293), which ONLY handles mandatory fee types — transport (and other optional services) are filtered out.

## Changes Required

### File: `app/Http/Controllers/StudentController.php`

#### Change 1 — Add import (after line 28)

```php
use App\Services\Billing\OptionalServiceBillingService;
```

Add between `use App\Services\Billing\CollectionService;` (line 28) and `use App\Services\FeeAssignmentService;` (line 29).

#### Change 2 — Add generateForStudent call in store() (after line 297)

After the `FeeAssignmentService::generateForStudent()` block (lines 292-297), add:

```php
// Auto-create optional service fee due items (transport, ECA, etc.)
$academicYear = AcademicYear::find($data['academic_year_id']);
if ($academicYear) {
    $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);
    app(OptionalServiceBillingService::class)->generateForStudent(
        $student->id, $academicYear->id, $bsMonths
    );
}
```

#### Change 3 — Add getBsMonths() private method (after line 513, before closing `}`)

```php
private function getBsMonths(string $fromMiti, string $toMiti): array
{
    $fromParts = explode('-', $fromMiti);
    $toParts = explode('-', $toMiti);

    $fromYear = (int) ($fromParts[0] ?? 0);
    $fromMonth = (int) ($fromParts[1] ?? 0);
    $toYear = (int) ($toParts[0] ?? 0);
    $toMonth = (int) ($toParts[1] ?? 0);

    $months = [];
    $y = $fromYear;
    $m = $fromMonth;

    while ($y < $toYear || ($y === $toYear && $m <= $toMonth)) {
        $months[] = ['year' => $y, 'month' => $m];
        $m++;
        if ($m > 12) {
            $m = 1;
            $y++;
        }
    }

    return $months;
}
```

## Verification

1. Create a new student with transport assigned
2. Check `fee_due_items` table — transport FeeDueItems should exist for each BS month from `effective_from_bs` onward
3. Open billing page for that student — transport charges should appear
4. Run `php artisan test` — all 205 tests should pass
5. Run `npm run build` — frontend should build cleanly
