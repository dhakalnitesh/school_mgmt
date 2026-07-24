# Using Services — Guide for Beginners

## What is a Service Class?

A **Service** is a PHP class that holds **business logic** — the real "thinking" of your application. It sits between the Controller (which handles HTTP requests) and the Model (which talks to the database).

```
Browser → Controller → Service → Model → Database
```

Think of it like a restaurant:
- **Controller** = the waiter who takes your order and brings food
- **Service** = the chef who actually cooks the food
- **Model** = the ingredients in the kitchen

---

## The Problem: Fat Controllers

Before we had services, everything lived in the controller. Look at our `FeeCollectionController::store()`:

```php
// OLD APPROACH (everything in controller)
public function store(Request $request)
{
    // 1. Validate
    $validated = $request->validate([...]);

    DB::transaction(function () {
        // 2. Generate receipt number
        // 3. Convert AD date to BS
        // 4. Create FeeCollection record
        // 5. Loop through items → create FeeCollectionItem
        // 6. Loop again → update FeeAssignment paid_amount
        // 7. Check status → update FeeAssignment.status
        // 8. Check overpayment → create/update FeeAdvance
    });
    
    // 9. Redirect
}
```

**Problems with this approach:**
1. **One method does 9 things** — hard to read, harder to debug
2. **Can't reuse the logic** — what if you want to record a payment from an API? Or an Artisan command? You'd have to copy-paste the whole block
3. **Testing is hard** — you can't test payment recording without sending a full HTTP request
4. **Controller cares about things it shouldn't** — why does a controller need to know how receipt numbers are generated? It should just say "record this payment" and let something else handle the details

---

## The Solution: Service Classes

```php
// NEW APPROACH (controller delegates to service)
public function store(Request $request)
{
    $validated = $request->validate([...]);
    
    // Controller just passes data to service
    $collection = $this->collectionService->collect(
        student: Student::findOrFail($validated['student_id']),
        items: $validated['items'],
        paymentMethod: $validated['payment_method'],
        remarks: $validated['remarks'] ?? null,
    );

    return redirect()->route('billing.collections.receipt', $collection->id)
        ->with('success', 'Payment collected.');
}
```

The controller now does **one thing**: validate input, call service, redirect. The **service** does the real work:

```php
class CollectionService
{
    public function collect(Student $student, array $items, string $paymentMethod, ?string $remarks): Collection
    {
        return DB::transaction(function () use ($student, $items, $paymentMethod, $remarks) {
            $receiptNo = $this->generateReceiptNo();
            $bsDate = $this->convertToBs(now());
            
            $collection = Collection::create([...]);
            
            foreach ($items as $item) {
                $collection->items()->create([...]);
                
                // Cross-module call via controlled method
                FeeAssignment::findOrFail($item['fee_assignment_id'])
                    ->recordPayment($item['amount_paid']);
            }
            
            $this->handleOverpayment($student, $collection, $items, $receiptNo);
            
            return $collection;
        });
    }
}
```

---

## How Services Work in Our System

### We Already Have Two Services

**1. `FeeAssignmentService`** (`app/Services/FeeAssignmentService.php`)
Handles one job: **generating fee assignments for a student**. Called from 4 places:

```
FeeAssignmentController::reconcile()    ──┐
FeeAssignmentController::reconcileAll()    ├──→ FeeAssignmentService::generateForStudent()
StudentController::store()                 │
StudentController::update()             ───┘
```

If that logic were in a controller, all 4 places would have duplicated code. Instead, they all call the same service. The service also creates `fee_due_items` (per-month billing rows).

**2. `CollectionService`** (`app/Services/Billing/CollectionService.php`)
This service handles all billing operations:
- **collect()** → record a payment, create receipt, update fee_due_items + fee_assignments, handle advance/discount
- **cancel()** → cancel a receipt, reverse payments on fee_due_items
- **getPendingFees()** → load what a student owes (queries fee_due_items directly)

**3. `StudentCodeService`** (`app/Services/StudentCodeService.php`)
Generates unique student_code and registration_no on admission.

---

## Service Rules (for our project)

1. **Services never call controllers** — the flow is always Controller → Service → Model
2. **Services return data** — they don't redirect, they don't render views
3. **Services can call other services** — e.g., `CollectionService` can call `FeeAssignmentService`
4. **Services handle transactions** — `DB::transaction()` lives in the service, not the controller
5. **One service class = one responsibility** — `FeeAssignmentService` handles assignment generation, `CollectionService` handles payments

---

## When to Create a Service vs Keep Logic in Controller

| Put it in Controller | Put it in Service |
|---------------------|-------------------|
| Validation rules | Business logic (calculations, status changes) |
| Rendering pages/pagination | Database transactions |
| HTTP redirects | Complex queries you want to reuse |
| Reading input from request | Logic called from multiple places |
| Permission checks | Logic that needs to be tested independently |

---

## The Flow (Visual)

```
User clicks "Collect Payment"
        ↓
Browser sends POST request
        ↓
CollectionController::store()
    ├── Validates input (controller's job)
    ├── Calls CollectionService::collect() (delegates work)
    │       ↓
    │   CollectionService::collect()
    │       ├── Creates Collection record (Model)
    │       ├── Creates CollectionItem records (Model)
    │       ├── Calls FeeAssignment::recordPayment() (cross-module)
    │       │       ↓
    │       │   FeeAssignment checks status → updates paid_amount
    │       ├── Handles overpayment → Advance (Model)
    │       └── Returns Collection object
    └── Redirects to receipt page (controller's job)
```

---

## Why This Matters for Beginners

When you separate concerns:

1. **You can read one file and understand one thing** — instead of a 200-line controller that does everything
2. **You can test services with PHPUnit** — no browser needed, just pass data and check results
3. **You can add features without breaking existing ones** — a new payment method? Add it to the service. A new controller? It can reuse the same service.
4. **You become independent** — you stop asking "where does this logic go?" and start knowing.
