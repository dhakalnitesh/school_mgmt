<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import axios from 'axios'
import { ref, computed, watch, onMounted, nextTick } from 'vue'

const props = defineProps({
    academicYears: Array,
    grades: Array,
    enrollments: Array,
    academicYearId: [Number, String],
    nextReceiptNo: String,
    currentBsYear: { type: Number, default: 2083 },
    currentBsMonth: { type: Number, default: 1 },
})

const selectedGrade = ref('')
const selectedSection = ref('')
const studentSearch = ref('')
const studentDropdownOpen = ref(false)
const highlightIdx = ref(-1)
const fromMiti = ref('')
const toMiti = ref('')
const form = useForm({
    academic_year_id: props.academicYearId || '',
    grade_id: '',
    section_id: '',
    student_id: '',
    receipt_no: props.nextReceiptNo || '',
    reference_no: '',
    payment_method: 'cash',
    from_miti: '',
    to_miti: '',
    perv_due_amt: 0,
    items: [],
    discount_amount: 0,
    discount_reason: '',
    remarks: '',
})

const BS_MONTHS = ['Baisakh', 'Jestha', 'Ashad', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra']

function computeCurrentBsMonth() {
    const now = new Date()
    const m = now.getMonth() + 1
    const d = now.getDate()
    if ((m === 4 && d >= 13) || m > 4) return m - 3
    if (m === 1 && d < 14) return 10
    if (m === 12 && d >= 16) return 9
    if (m === 11 && d >= 17) return 8
    if (m === 10 && d >= 18) return 7
    if (m === 9 && d >= 17) return 6
    if (m === 8 && d >= 17) return 5
    if (m === 7 && d >= 16) return 4
    if (m === 6 && d >= 15) return 3
    if (m === 5 && d >= 14) return 2
    if (m === 1 && d >= 14) return 11
    if (m === 2 && d >= 13) return 12
    if (m === 3 && d >= 14) return 12
    return 1
}

// Helpers
function parseMiti(miti) {
    if (!miti) return null
    const parts = miti.split('-')
    if (parts.length < 2) return null
    const year = parseInt(parts[0])
    const month = parseInt(parts[1])
    if (isNaN(year) || isNaN(month)) return null
    return { year, month }
}

function isBefore(a, b) {
    return a.year < b.year || (a.year === b.year && a.month < b.month)
}

function isAfter(a, b) {
    return a.year > b.year || (a.year === b.year && a.month > b.month)
}

function isOnOrAfter(a, b) {
    return a.year > b.year || (a.year === b.year && a.month >= b.month)
}

function isOnOrBefore(a, b) {
    return a.year < b.year || (a.year === b.year && a.month <= b.month)
}

function roundToTwo(n) {
    return Math.round(n * 100) / 100
}

function getTaxAmount(total, taxPercent) {
    if (!taxPercent || taxPercent <= 0) return 0
    return roundToTwo(total - (total / (1 + taxPercent / 100)))
}

function getBaseAmount(total, taxPercent) {
    if (!taxPercent || taxPercent <= 0) return total
    return roundToTwo(total / (1 + taxPercent / 100))
}

// Computed
const filteredGrades = computed(() => {
    if (!form.academic_year_id) return props.grades
    return props.grades.filter(g =>
        g.academic_years?.some(y => y.id == form.academic_year_id)
    )
})

const filteredSections = computed(() => {
    if (!selectedGrade.value) return []
    const grade = props.grades.find(g => g.id == selectedGrade.value)
    return grade?.sections || []
})

const filteredStudents = computed(() => {
    let list = props.enrollments
    if (form.academic_year_id) {
        list = list.filter(e => e.academic_year_id == form.academic_year_id)
    }
    if (selectedGrade.value) {
        list = list.filter(e => e.grade_id == selectedGrade.value)
    }
    if (selectedSection.value) {
        list = list.filter(e => e.section_id == selectedSection.value)
    }
    if (studentSearch.value.trim()) {
        const q = studentSearch.value.toLowerCase()
        list = list.filter(e =>
            e.name.toLowerCase().includes(q) ||
            e.student_code?.toLowerCase().includes(q)
        )
    }
    return list
})

const selectedStudent = computed(() => {
    if (!form.student_id) return null
    return props.enrollments.find(e => e.id == form.student_id)
})

const studentDueItems = ref([])
const loadingFees = ref(false)
const studentError = ref('')

const billingPeriodStart = computed(() => parseMiti(fromMiti.value))
const billingPeriodEnd = computed(() => parseMiti(toMiti.value))

const isDateRangeValid = computed(() => {
    if (!fromMiti.value || !toMiti.value) return true
    return toMiti.value >= fromMiti.value
})

const dateRangeError = computed(() => {
    if (!fromMiti.value || !toMiti.value) return ''
    if (!isDateRangeValid.value) return '"To Miti" must be the same as or after "From Miti"'
    return ''
})

const hasBillableItems = computed(() => {
    return studentDueItems.value.some(item => item.status !== 'paid' && item.balance > 0)
})

const prevDueItems = computed(() => {
    if (!billingPeriodStart.value) return []
    return studentDueItems.value.filter(item => {
        const ym = { year: item.billing_year, month: item.billing_month }
        return isBefore(ym, billingPeriodStart.value) && item.status !== 'paid' && item.balance > 0
    })
})

const currentDueItems = computed(() => {
    if (!billingPeriodStart.value || !billingPeriodEnd.value) return []
    return studentDueItems.value.filter(item => {
        const ym = { year: item.billing_year, month: item.billing_month }
        return isOnOrAfter(ym, billingPeriodStart.value) &&
               isOnOrBefore(ym, billingPeriodEnd.value) &&
               item.status !== 'paid' &&
               item.balance > 0
    })
})

const feeRows = ref([])

function buildFeeRows() {
    const rows = []
    let key = 0

    // Previous due rows
    prevDueItems.value.forEach(item => {
        rows.push({
            _key: key++,
            isPrevDue: true,
            fee_due_item_id: item.id,
            fee_assignment_id: item.fee_assignment_id,
            fee_type_id: item.fee_type_id,
            fee_type_name: item.fee_type_name,
            fee_type_code: item.fee_type_code,
            frequency: item.frequency,
            billing_year: item.billing_year,
            billing_month: item.billing_month,
            month_name: item.month_name,
            fee_amount: item.balance,
            amount_paid: item.balance,
            previously_paid: item.paid_amount,
            remaining: item.balance,
            status: item.paid_amount > 0 ? 'partial' : 'due',
            tax_percent: 0,
        })
    })

    // Current period rows
    currentDueItems.value.forEach(item => {
        rows.push({
            _key: key++,
            isPrevDue: false,
            fee_due_item_id: item.id,
            fee_assignment_id: item.fee_assignment_id,
            fee_type_id: item.fee_type_id,
            fee_type_name: item.fee_type_name,
            fee_type_code: item.fee_type_code,
            frequency: item.frequency,
            billing_year: item.billing_year,
            billing_month: item.billing_month,
            month_name: item.month_name,
            fee_amount: item.balance,
            amount_paid: item.balance,
            previously_paid: item.paid_amount,
            remaining: item.balance,
            status: item.status,
            tax_percent: item.tax_percent || 0,
        })
    })

    feeRows.value = rows
}

const visibleFeeRows = computed(() => {
    return feeRows.value.filter(row => row.isPrevDue || row.remaining > 0.01)
})

const currentRows = computed(() => {
    return visibleFeeRows.value.filter(row => !row.isPrevDue)
})

const totalFeeAmt = computed(() => {
    return currentRows.value.reduce((sum, row) => sum + row.fee_amount, 0)
})

const totalPaidAmt = computed(() => {
    return visibleFeeRows.value.reduce((sum, row) => sum + Number(row.amount_paid || 0), 0)
})

const totalPrevDue = computed(() => {
    return visibleFeeRows.value
        .filter(row => row.isPrevDue)
        .reduce((sum, row) => sum + row.fee_amount, 0)
})

const taxableRows = computed(() => {
    return currentRows.value.filter(row => row.tax_percent > 0)
})

const taxRateLabels = computed(() => {
    const rates = [...new Set(taxableRows.value.map(r => r.tax_percent))]
    return rates.sort((a, b) => a - b).map(r => r + '%').join(', ')
})

const totalTaxAmt = computed(() => {
    return taxableRows.value.reduce((sum, row) => {
        const rowTotal = Number(row.amount_paid || row.fee_amount || 0)
        const taxPortion = rowTotal - (rowTotal / (1 + (row.tax_percent / 100)))
        return sum + taxPortion
    }, 0)
})

const totalPreviouslyPaid = computed(() => {
    return currentRows.value.reduce((sum, row) => sum + row.previously_paid, 0)
})

const isDistributing = ref(false)
const PRIORITY = { EXAM:1, ECA: 2, TRANSPORT: 3, MONTHLY_FEE: 4, }

function distributePayment(totalCash) {
    if (feeRows.value.length === 0) return
    isDistributing.value = true

    const sorted = [...feeRows.value].sort((a, b) => {
        if (a.isPrevDue && !b.isPrevDue) return -1
        if (!a.isPrevDue && b.isPrevDue) return 1
        const pa = PRIORITY[a.fee_type_code] ?? 3
        const pb = PRIORITY[b.fee_type_code] ?? 3
        return pa - pb
    })

    feeRows.value.forEach(r => { r.amount_paid = 0 })

    let remaining = Math.max(0, totalCash)
    for (const row of sorted) {
        if (remaining <= 0.005) break
        const maxPayable = Math.max(row.fee_amount, 0)
        if (remaining >= maxPayable) {
            row.amount_paid = roundToTwo(maxPayable)
            remaining = roundToTwo(remaining - maxPayable)
        } else {
            row.amount_paid = roundToTwo(remaining)
            remaining = 0
            break
        }
    }

    isDistributing.value = false
}

function onCashCollectedInput(e) {
    const val = parseFloat(e.target.value)
    distributePayment(isNaN(val) || val < 0 ? 0 : val)
}

const netAmount = computed(() => totalFeeAmt.value + totalPrevDue.value - (form.discount_amount || 0))
const dueAmount = computed(() => Math.max(netAmount.value - totalPaidAmt.value, 0))

const bsMonthsInPeriod = computed(() => {
    if (!billingPeriodStart.value || !billingPeriodEnd.value) return []
    const months = []
    let y = billingPeriodStart.value.year
    let m = billingPeriodStart.value.month
    const end = billingPeriodEnd.value
    while (y < end.year || (y === end.year && m <= end.month)) {
        months.push({ year: y, month: m, name: BS_MONTHS[m - 1] })
        m++
        if (m > 12) { m = 1; y++ }
    }
    return months
})

// Watchers
watch(() => form.academic_year_id, () => {
    selectedGrade.value = ''
    selectedSection.value = ''
    form.section_id = ''
    form.student_id = ''
    studentSearch.value = ''
    studentDropdownOpen.value = false
    fromMiti.value = ''
    toMiti.value = ''
    feeRows.value = []
    studentDueItems.value = []
    studentError.value = ''
    loadingFees.value = false
    nextTick(() => initDatePickers())
})

watch(selectedGrade, (val) => {
    selectedSection.value = ''
    form.section_id = ''
    form.grade_id = val
    form.student_id = ''
    studentSearch.value = ''
    studentDropdownOpen.value = false
    fromMiti.value = ''
    toMiti.value = ''
    feeRows.value = []
    studentDueItems.value = []
    studentError.value = ''
    loadingFees.value = false
    nextTick(() => initDatePickers())
})

watch([fromMiti, toMiti], ([f, t]) => {
    form.from_miti = f
    form.to_miti = t
    if (f && t && isDateRangeValid.value) {
        buildFeeRows()
    }
})

watch(selectedSection, (val) => {
    form.section_id = val
    form.student_id = ''
    studentSearch.value = ''
    studentDropdownOpen.value = false
    feeRows.value = []
    studentDueItems.value = []
    studentError.value = ''
    loadingFees.value = false
})

watch(studentSearch, (val) => {
    highlightIdx.value = -1
    if (val) {
        studentDropdownOpen.value = true
    }
})

function clampPaidInput(row, event) {
    const val = parseFloat(event.target.value)
    const max = row.fee_amount
    if (isNaN(val) || val < 0) {
        row.amount_paid = 0
    } else if (val > max) {
        row.amount_paid = max
    } else {
        row.amount_paid = val
    }
}

watch(() => form.discount_amount, (discount) => {
    const monthlyRows = feeRows.value.filter(r =>
        !r.isPrevDue && r.fee_type_code === 'MONTHLY_FEE'
    )
    const totalMonthly = monthlyRows.reduce((s, r) => s + r.fee_amount, 0)
    if (totalMonthly <= 0) return

    monthlyRows.forEach(r => { r.amount_paid = r.fee_amount })

    if (discount > 0) {
        if (discount > totalMonthly) {
            form.discount_amount = totalMonthly
            return
        }
        let distributed = 0
        monthlyRows.forEach((row, idx) => {
            const share = idx === monthlyRows.length - 1
                ? Math.round((discount - distributed) * 100) / 100
                : Math.round(discount * (row.fee_amount / totalMonthly) * 100) / 100
            distributed = Math.round((distributed + share) * 100) / 100
            row.amount_paid = Math.max(0, Math.round((row.fee_amount - share) * 100) / 100)
        })
    }
})

function resetForm() {
    selectedGrade.value = ''
    selectedSection.value = ''
    studentSearch.value = ''
    fromMiti.value = ''
    toMiti.value = ''
    form.grade_id = ''
    form.section_id = ''
    form.student_id = ''
    form.perv_due_amt = 0
    feeRows.value = []
    studentDueItems.value = []
    studentError.value = ''
    loadingFees.value = false
    studentDropdownOpen.value = false
}

async function pickStudent(s) {
    form.student_id = s.id
    form.grade_id = s.grade_id
    form.section_id = s.section_id
    studentSearch.value = s.name + ' (' + s.student_code + ')'
    studentDropdownOpen.value = false

    loadingFees.value = true
    try {
        const res = await axios.get(
            route('billing.invoices.student-fees', s.id),
            { params: { academic_year_id: form.academic_year_id || props.academicYearId } }
        )
        studentDueItems.value = res.data.due_items
        studentError.value = ''
        if (fromMiti.value && toMiti.value && isDateRangeValid.value) {
            buildFeeRows()
        }
    } catch (err) {
        studentDueItems.value = []
        studentError.value = err.response?.data?.message || 'Failed to load student fees. Please try again.'
    } finally {
        loadingFees.value = false
    }
}

function clearStudent() {
    form.student_id = ''
    form.perv_due_amt = 0
    studentSearch.value = ''
    studentDropdownOpen.value = false
    feeRows.value = []
    studentDueItems.value = []
    studentError.value = ''
    loadingFees.value = false
}

function onSearchFocus() {
    if (!form.student_id) {
        studentDropdownOpen.value = true
    }
}

function onSearchBlur() {
    setTimeout(() => {
        studentDropdownOpen.value = false
    }, 200)
}

function onSearchKeydown(e) {
    const list = filteredStudents.value
    if (!list.length) return

    if (e.key === 'ArrowDown') {
        e.preventDefault()
        highlightIdx.value = Math.min(highlightIdx.value + 1, list.length - 1)
    } else if (e.key === 'ArrowUp') {
        e.preventDefault()
        highlightIdx.value = Math.max(highlightIdx.value - 1, -1)
    } else if (e.key === 'Enter' && highlightIdx.value >= 0) {
        e.preventDefault()
        pickStudent(list[highlightIdx.value])
    } else if (e.key === 'Escape') {
        studentDropdownOpen.value = false
    }
}

function submit() {
    const activeRows = visibleFeeRows.value.filter(row => Number(row.amount_paid) > 0)
    if (!activeRows.length) return
    if (form.discount_amount > totalPaidAmt.value) return
    if (form.discount_amount > 0 && !form.discount_reason.trim()) {
        form.errors.discount_reason = 'Reason is required when discount is applied.'
        return
    }

    form.items = activeRows.map(row => ({
        fee_due_item_id: row.fee_due_item_id,
        fee_assignment_id: row.fee_assignment_id || null,
        billing_year: row.billing_year,
        billing_month: row.billing_month,
        amount_paid: Number(row.amount_paid),
        is_prev_due: row.isPrevDue || false,
    }))

    form.perv_due_amt = totalPrevDue.value
    form.from_miti = fromMiti.value
    form.to_miti = toMiti.value

    form.post(route('billing.invoices.store'), {
        preserveScroll: true,
        onSuccess: () => {
            feeRows.value = []
            form.items = []
            form.discount_amount = 0
            form.discount_reason = ''
            studentDueItems.value = []
        },
        onError: () => {
            window.scrollTo({ top: 0, behavior: 'smooth' })
        },
    })
}

function initDatePickers() {
    if (!window.$ || !$.fn.nepaliDatePicker) return

    const initPicker = (id, ref) => {
        const $el = $(id)
        if (!$el.length) return
        try { $el.nepaliDatePicker('destroy') } catch (e) { }
        $el.nepaliDatePicker({
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 10,
            onSelect(selected) {
                if (!selected) return
                ref.value = selected.value
            },
        })
    }

    initPicker('#from_miti', fromMiti)
    initPicker('#to_miti', toMiti)
}

onMounted(() => {
    setTimeout(initDatePickers, 300)
})
</script>

<template>
    <Head title="Student Billing" />
    <AuthenticatedLayout>
        <div class="mx-auto max-w-5xl">
            <div class="rounded-xl border bg-white shadow-sm">
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h1 class="text-xl font-bold text-slate-800">Student Billing</h1>
                        <p class="text-sm text-slate-500">Create new student invoice</p>
                    </div>
                    <div class="flex gap-2">
                        <button @click="resetForm" type="button"
                            class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                            <i class="fa-solid fa-rotate-left mr-1"></i> Reset All
                        </button>
                        <button @click="router.visit(route('billing.invoices.index'))"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                            <i class="fa-solid fa-list mr-1"></i> View Invoices
                        </button>
                    </div>
                </div>

                <!-- Error Banner -->
                <div v-if="Object.keys(form.errors).length"
                    class="mx-6 mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <i class="fa-solid fa-exclamation-circle mr-1"></i>
                    Please fix the errors highlighted below before submitting.
                    <ul v-if="Object.keys(form.errors).length" class="mt-1 list-inside list-disc text-xs">
                        <li v-for="(msg, field) in form.errors" :key="field">{{ field }}: {{ msg }}</li>
                    </ul>
                </div>

                <!-- Body -->
                <div class="space-y-5 p-6">
                    <!-- Row 1: Invoice Info -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice No <span class="text-red-400">*</span></label>
                            <input :value="form.receipt_no" type="text" readonly
                                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-mono text-slate-600" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Reference No</label>
                            <input v-model="form.reference_no" type="text" placeholder="Optional"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Academic Year <span class="text-red-400">*</span></label>
                            <select v-model="form.academic_year_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— Select Year —</option>
                                <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                            </select>
                        </div>
                    </div>

                    <hr class="border-slate-200" />

                    <!-- Row 2: Grade / Section / Student -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Class <span class="text-red-400">*</span></label>
                            <select v-model="selectedGrade"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— Select Class —</option>
                                <option v-for="g in filteredGrades" :key="g.id" :value="g.id">{{ g.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Section <span class="text-red-400">*</span></label>
                            <select v-model="selectedSection"
                                class="w-full rounded-lg border px-3 py-2 text-sm"
                                :class="form.errors.section_id ? 'border-red-400' : 'border-slate-300'"
                                :disabled="!selectedGrade">
                                <option value="">— Select Section —</option>
                                <option v-for="s in filteredSections" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                            <p v-if="form.errors.section_id" class="mt-1 text-xs text-red-500">{{ form.errors.section_id }}</p>
                        </div>
                        <div class="relative md:col-span-2">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Student <span class="text-red-400">*</span></label>
                            <div v-if="!form.student_id" class="relative">
                                <input v-model="studentSearch" type="text" placeholder="Search by name or code..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    :class="{ 'border-red-400': form.errors.student_id }"
                                    :disabled="!selectedSection"
                                    @focus="onSearchFocus"
                                    @blur="onSearchBlur"
                                    @keydown="onSearchKeydown" />
                                <p v-if="form.errors.student_id" class="mt-1 text-xs text-red-500">{{ form.errors.student_id }}</p>
                                <div v-if="studentDropdownOpen && filteredStudents.length"
                                    class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg max-h-48 overflow-y-auto">
                                    <div v-for="(s, i) in filteredStudents" :key="s.id"
                                        @mousedown.prevent="pickStudent(s)"
                                        :class="['flex items-center gap-3 px-3 py-2.5 cursor-pointer text-sm border-b border-slate-50 last:border-0',
                                            i === highlightIdx ? 'bg-indigo-50 text-indigo-700' : 'hover:bg-slate-50']">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-600">
                                            {{ s.name?.charAt(0) }}
                                        </div>
                                        <div>
                                            <p class="font-medium">{{ s.name }}</p>
                                            <p class="text-xs text-slate-500">{{ s.student_code }} — {{ s.grade_name }} {{ s.section_name }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="studentDropdownOpen && !filteredStudents.length && studentSearch"
                                    class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-400 shadow-lg">
                                    No students found
                                </div>
                            </div>
                            <div v-else class="flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2">
                                <i class="fa-solid fa-check-circle text-indigo-500"></i>
                                <span class="text-sm font-medium text-indigo-700">{{ selectedStudent?.name }}</span>
                                <span class="text-xs text-indigo-400">({{ selectedStudent?.student_code }})</span>
                                <span class="text-xs text-indigo-300">—</span>
                                <span class="text-xs text-indigo-400">{{ selectedStudent?.grade_name }} {{ selectedStudent?.section_name }}</span>
                                <span v-if="loadingFees" class="text-xs text-indigo-400 italic ml-1">
                                    <i class="fa-solid fa-spinner fa-spin"></i> Loading fees...
                                </span>
                                <button @click="clearStudent" class="ml-auto text-indigo-400 hover:text-red-500" title="Change student">
                                    <i class="fa-solid fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-200" />

                    <!-- Row 3: From / To Miti -->
                    <div v-if="selectedGrade">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">From Miti (BS) <span class="text-red-400">*</span></label>
                                <input id="from_miti" v-model="fromMiti" type="text" placeholder="e.g. 2082-01-01"
                                    class="w-full rounded-lg border px-3 py-2 text-sm font-mono"
                                    :class="form.errors.from_miti ? 'border-red-400' : 'border-slate-300'" />
                                <p v-if="form.errors.from_miti" class="mt-1 text-xs text-red-500">{{ form.errors.from_miti }}</p>
                                <p v-if="dateRangeError" class="mt-1 text-xs text-red-500">{{ dateRangeError }}</p>
                            </div>
                            <div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">To Miti (BS) <span class="text-red-400">*</span></label>
                                    <input id="to_miti" v-model="toMiti" type="text" placeholder="e.g. 2082-06-01"
                                        class="w-full rounded-lg border px-3 py-2 text-sm font-mono"
                                        :class="form.errors.to_miti ? 'border-red-400' : 'border-slate-300'" />
                                </div>
                                <p v-if="form.errors.to_miti" class="mt-1 text-xs text-red-500">{{ form.errors.to_miti }}</p>
                                <p v-if="fromMiti && toMiti && bsMonthsInPeriod.length > 1" class="mt-1 text-xs font-medium text-indigo-600">
                                    Billing period: {{ bsMonthsInPeriod.map(m => m.name).join(', ') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Fee Table -->
                    <div v-if="fromMiti && toMiti && isDateRangeValid && hasBillableItems">
                        <hr class="border-slate-200" />
                        <div class="overflow-x-auto pt-4">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50">
                                        <th class="w-10 px-3 py-2.5 text-center text-xs font-semibold uppercase text-slate-500">#</th>
                                        <th class="px-3 py-2.5 text-left text-xs font-semibold uppercase text-slate-500">Particular</th>
                                        <th class="w-16 px-3 py-2.5 text-center text-xs font-semibold uppercase text-slate-500">Tax</th>
                                        <th class="px-3 py-2.5 text-right text-xs font-semibold uppercase text-slate-500">Amount</th>
                                        <th class="px-3 py-2.5 text-right text-xs font-semibold uppercase text-slate-500">Paid Amount</th>
                                        <th class="px-3 py-2.5 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="!visibleFeeRows.length">
                                        <td colspan="6" class="py-8 text-center text-sm text-green-600">
                                            <i class="fa-solid fa-check-circle mr-1"></i> All fees for this period are cleared.
                                        </td>
                                    </tr>
                                    <tr v-for="(row, idx) in visibleFeeRows" :key="row._key"
                                        class="border-b border-slate-100 hover:bg-slate-50">
                                        <td class="px-3 py-2.5 text-center text-slate-400">{{ idx + 1 }}</td>
                                        <td class="px-3 py-2.5 font-medium text-slate-800">
                                            {{ row.fee_type_name }}<span v-if="row.month_name" class="text-indigo-600"> ({{ row.month_name }} {{ row.billing_year }})</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-center min-w-[100px]">
                                            <span v-if="!row.isPrevDue && row.tax_percent > 0"
                                                class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200"
                                                :title="'Base: Rs. ' + getBaseAmount(row.fee_amount, row.tax_percent).toLocaleString() + ' + Tax: Rs. ' + getTaxAmount(row.fee_amount, row.tax_percent).toLocaleString()">
                                                <i class="fa-solid fa-receipt text-[10px]"></i>
                                                {{ row.tax_percent }}% (Rs. {{ getTaxAmount(row.fee_amount, row.tax_percent).toLocaleString() }})
                                            </span>
                                            <span v-else-if="!row.isPrevDue" class="text-xs text-slate-300">—</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-medium text-slate-800">
                                            <template v-if="row.tax_percent > 0 && !row.isPrevDue">
                                                <div class="leading-tight">Rs. {{ Number(row.fee_amount).toLocaleString() }}</div>
                                                <div class="text-xs text-slate-400 leading-tight">(Rs. {{ getBaseAmount(row.fee_amount, row.tax_percent).toLocaleString() }} + {{ row.tax_percent }}% tax)</div>
                                            </template>
                                            <span v-else>Rs. {{ Number(row.fee_amount).toLocaleString() }}</span>
                                            <span v-if="row.status === 'partial' && row.previously_paid > 0" class="ml-1 text-xs text-slate-400">({{ Number(row.previously_paid).toLocaleString() }} paid)</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <input v-if="row.isPrevDue" type="number" :value="row.amount_paid" min="0" step="0.01"
                                                @input="clampPaidInput(row, $event)"
                                                class="w-28 rounded border border-amber-300 px-2 py-1 text-right text-sm font-medium" />
                                            <input v-else-if="row.status !== 'paid'" type="number" :value="row.amount_paid" min="0" step="0.01"
                                                @input="clampPaidInput(row, $event)"
                                                class="w-28 rounded border border-indigo-300 px-2 py-1 text-right text-sm font-medium" />
                                            <span v-else class="text-xs font-medium text-green-600">
                                                Rs. {{ Number(row.amount_paid).toLocaleString() }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <span v-if="row.status === 'paid'"
                                                class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">
                                                ✓ Cleared
                                            </span>
                                            <span v-else-if="row.status === 'due' || row.status === 'partial'"
                                                class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                                Due
                                            </span>
                                            <span v-else
                                                class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                                Pending
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div v-else-if="fromMiti && toMiti && isDateRangeValid && selectedGrade && !hasBillableItems && !studentError" class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-400">
                        No fee items found for this student. Generate fee assignments first.
                    </div>
                    <div v-else-if="fromMiti && toMiti && isDateRangeValid && selectedGrade && studentError" class="rounded-lg border border-red-200 bg-red-50 p-6 text-center text-sm text-red-700">
                        <i class="fa-solid fa-exclamation-circle mr-1"></i> {{ studentError }}
                    </div>

                    <!-- Row 5: Summary + Payment -->
                    <div v-if="fromMiti && toMiti && isDateRangeValid && visibleFeeRows.length">
                        <hr class="border-slate-200" />
                        <div class="flex flex-col gap-4 pt-4 md:flex-row md:items-start md:justify-between">
                            <div class="space-y-1.5 text-sm">
                                <template v-if="totalTaxAmt > 0">
                                    <div class="flex items-center justify-between gap-8 text-xs">
                                        <span class="text-slate-500">Fee Amount (Base)</span>
                                        <span class="text-slate-600">Rs. {{ (totalFeeAmt - totalTaxAmt).toLocaleString() }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-8 text-xs">
                                        <span class="text-slate-500">Tax (+ {{ taxRateLabels }})</span>
                                        <span class="text-green-600">+ Rs. {{ totalTaxAmt.toLocaleString() }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-8">
                                        <span class="text-slate-500">Total Fee Amount</span>
                                        <span class="font-semibold text-slate-800">Rs. {{ totalFeeAmt.toLocaleString() }}</span>
                                    </div>
                                </template>
                                <div v-else class="flex items-center justify-between gap-8">
                                    <span class="text-slate-500">Total Fee Amount</span>
                                    <span class="font-semibold text-slate-800">Rs. {{ totalFeeAmt.toLocaleString() }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-8">
                                    <span class="text-slate-500">Previous Due</span>
                                    <span class="font-semibold text-amber-600">Rs. {{ totalPrevDue.toLocaleString() }}</span>
                                </div>
                                <div v-if="form.discount_amount > 0" class="flex items-center justify-between gap-8">
                                    <span class="text-slate-500">Discount</span>
                                    <span class="font-semibold text-green-600">− Rs. {{ Number(form.discount_amount).toLocaleString() }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-8 border-t border-dashed border-slate-100 pt-1">
                                    <span class="font-medium text-slate-600">Net Amount</span>
                                    <span class="font-semibold text-slate-800">Rs. {{ Math.max(totalFeeAmt + totalPrevDue - (form.discount_amount || 0), 0).toLocaleString() }}</span>
                                </div>
                                <div v-if="totalPreviouslyPaid > 0" class="flex items-center justify-between gap-8">
                                    <span class="text-slate-500">Previously Paid</span>
                                    <span class="font-semibold text-indigo-600">Rs. {{ totalPreviouslyPaid.toLocaleString() }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-8">
                                    <span class="text-slate-500">Cash Collected</span>
                                    <input type="number" :value="totalPaidAmt"
                                        @change="onCashCollectedInput"
                                        min="0" step="0.01"
                                        class="w-36 rounded-lg border-2 border-indigo-400 px-3 py-1.5 text-right text-base font-bold text-green-700 focus:border-indigo-500 focus:outline-none" />
                                </div>
                                <div class="flex items-center justify-between gap-8 border-t border-slate-200 pt-1.5 text-base font-bold"
                                    :class="dueAmount > 0 ? 'text-red-600' : 'text-green-600'">
                                    <span>{{ dueAmount > 0 ? 'Due Amount' : 'Fully Paid' }}</span>
                                    <span v-if="dueAmount > 0">Rs. {{ dueAmount.toLocaleString() }}</span>
                                    <span v-else><i class="fa-solid fa-check-circle mr-1"></i></span>
                                </div>
                            </div>

                            <div class="w-full max-w-xs space-y-3">
                                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-amber-700">
                                        Concession / Discount
                                    </label>
                                    <input v-model.number="form.discount_amount" type="number" min="0" :max="totalPaidAmt" step="0.01" placeholder="0.00"
                                        class="mb-2 w-full rounded-lg border border-amber-300 px-3 py-2 text-sm" />
                                    <p v-if="form.discount_amount > totalPaidAmt" class="text-xs text-red-500">Discount cannot exceed total paid amount (Rs. {{ totalPaidAmt.toLocaleString() }}).</p>
                                    <div v-if="form.discount_amount > 0">
                                        <label class="mb-1 block text-xs font-medium text-amber-700">Reason <span class="text-red-400">*</span></label>
                                        <input v-model="form.discount_reason" type="text" placeholder="e.g. Principal's concession"
                                            class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm" />
                                        <p v-if="form.errors.discount_reason" class="mt-1 text-xs text-red-500">{{ form.errors.discount_reason }}</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Payment Method <span class="text-red-400">*</span></label>
                                    <select v-model="form.payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <option value="cash">Cash</option>
                                        <option value="bank">Bank Transfer</option>
                                        <option value="online">Online Payment</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Remarks</label>
                                    <input v-model="form.remarks" type="text" placeholder="Optional"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                                </div>
                                <button @click="submit" :disabled="form.processing || !isDateRangeValid || (totalPaidAmt <= 0 && totalPrevDue <= 0)"
                                    class="w-full rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                                    <i class="fa-solid fa-file-invoice mr-1"></i>
                                    {{ form.processing ? 'Creating...' : 'Submit Invoice' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
