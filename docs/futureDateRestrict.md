# Restrict Future Date in Sajan Maharjan's Nepali Datepicker (v5.0.6)

## Problem

The date picker allowed users to select future dates (e.g., Date of Birth in the future), which is logically invalid.

## Solution

Set the `maxDate` option to today's BS date using `NepaliFunctions.BS.GetCurrentDate()`.

### The Key Line

```js
maxDate: NepaliFunctions.BS.GetCurrentDate(),
```

This disables all dates after today — they appear dimmed and cannot be clicked.

---

## Files Changed

### 1. `resources/js/Pages/Students/Create.vue`

**Location:** `initDatePicker` function (around line 306)

**Before:**
```js
$(el).nepaliDatePicker({
    ndpYear: true,
    ndpMonth: true,
    ndpYearCount: 10,
    disableDaysAfter: 0,   // ❌ does nothing when ≤ 0 in v5
    onSelect(selected) {
        if (!selected) return
        form[bsField] = selected.value
        // ...
    },
})
```

**After:**
```js
$(el).nepaliDatePicker({
    ndpYear: true,
    ndpMonth: true,
    ndpYearCount: 10,
    maxDate: NepaliFunctions.BS.GetCurrentDate(),  // ✅ future dates disabled
    onSelect(selected) {
        if (!selected) return
        if (window.NepaliFunctions) {
            try {
                const ad = window.NepaliFunctions.BS2AD({
                    year: selected.year,
                    month: selected.month,
                    day: selected.day
                })
                if (ad && ad.year && ad.month && ad.day) {
                    const mo = String(ad.month).padStart(2, '0')
                    const da = String(ad.day).padStart(2, '0')
                    const adDate = `${ad.year}-${mo}-${da}`
                    if (new Date(adDate) > new Date()) return  // 🛡️ extra safety
                    form[bsField] = selected.value
                    form[adField] = adDate
                }
            } catch (e) { /* silent */ }
        }
    },
})
```

### 2. `resources/js/Pages/Students/Edit.vue`

Same change — `initDatePicker` function.

**Before:**
```js
$(el).nepaliDatePicker({
    ndpYear: true,
    ndpMonth: true,
    ndpYearCount: 10,
    disableDaysAfter: 0,
    // ...
})
```

**After:**
```js
$(el).nepaliDatePicker({
    ndpYear: true,
    ndpMonth: true,
    ndpYearCount: 10,
    maxDate: NepaliFunctions.BS.GetCurrentDate(),
    // ...
})
```

### 3. Step validation (both Create & Edit)

Added a future-date check inside `validateCurrentStep()` so even if the picker fails, the form rejects future dates on continue:

```js
if (form.date_of_birth && new Date(form.date_of_birth) > new Date()) {
    errs.dob_bs = 'Date of birth cannot be in the future.'
}
```

---

## How `maxDate` Works (v5.0.6 source)

In the plugin's `isDisabled()` method:

```js
isDisabled(e) {
    const min = this.options.minDate
    const max = this.options.maxDate
    // ...
    return NepaliFunctions.BS.IsLessThan(e, min)
        || NepaliFunctions.BS.IsGreaterThan(e, max)  // ← future dates caught here
}
```

Setting `maxDate` to today's BS date makes `BS.IsGreaterThan(e, maxDate)` return `true` for any future date, adding the `ndp-disabled` class (dimmed + unclickable).

---

## Important Notes

- **Do NOT use `disableDaysAfter: 0`** — it only works when `> 0` (the condition is `if (this.options.disableDaysAfter > 0)`).
- **`NepaliFunctions.BS.GetCurrentDate()`** returns the current Nepali BS date object `{ year, month, day }`.
- **Version:** This applies to Nepali Datepicker **v5.0.6** (loaded from `https://nepalidatepicker.sajanmaharjan.com.np/v5/...`).
- **OnSelect safety check:** The `if (new Date(adDate) > new Date()) return` guard in `onSelect` is a secondary safety layer in case the picker's native disable fails.
