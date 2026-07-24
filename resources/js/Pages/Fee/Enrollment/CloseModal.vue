<script setup>
import { router } from '@inertiajs/vue3'
import { ref, computed, watch, nextTick } from 'vue'

const props = defineProps({
    show: Boolean,
    student: Object,
    activeEnrollments: Array,
})
const emit = defineEmits(['close', 'success'])

let rowKeyCounter = 0

const defaultRow = () => ({
    _key: ++rowKeyCounter,
    enrollment_id: '',
    effective_to_bs: '',
    remarks: '',
})

const rows = ref([])
const processing = ref(false)
const errors = ref({})

watch(() => props.show, (opened) => {
    if (opened) {
        rows.value = [defaultRow()]
        errors.value = {}
        processing.value = false
        initDatepickers()
    }
})

const getAvailableEnrollments = (currentId) => {
    const selectedIds = rows.value
        .map(r => r.enrollment_id)
        .filter(id => id && String(id) !== String(currentId))
    return (props.activeEnrollments || []).filter(e => !selectedIds.includes(e.id))
}

const getEnrollment = (row) => {
    if (!row.enrollment_id) return null
    return (props.activeEnrollments || []).find(e => e.id === Number(row.enrollment_id))
}

const addRow = () => {
    rows.value.push(defaultRow())
    initDatepickers()
}

const removeRow = (index) => {
    if (rows.value.length > 1) {
        rows.value.splice(index, 1)
    }
}

const initDatepickers = () => {
    if (!window.$ || !$.fn.nepaliDatePicker) return
    nextTick(() => {
        rows.value.forEach((row) => {
            const $el = $(`#close-to-${row._key}`)
            if (!$el.length) return
            try { $el.nepaliDatePicker('destroy') } catch (e) { }
            $el.nepaliDatePicker({
                ndpYear: true,
                ndpMonth: true,
                ndpYearCount: 10,
                onChange: function () {
                    row.effective_to_bs = $el.val() || ''
                },
            })
        })
    })
}

watch(() => rows.value.length, () => {
    initDatepickers()
})

const enrollmentIds = computed(() => rows.value.map(r => r.enrollment_id))

watch(enrollmentIds, () => {
    initDatepickers()
})

const submit = () => {
    errors.value = {}
    processing.value = true

    // Sync datepicker DOM values — onChange may not fire
    rows.value.forEach((row) => {
        const $el = $(`#close-to-${row._key}`)
        if ($el.length) {
            row.effective_to_bs = $el.val() || ''
        }
    })

    let hasErrors = false
    rows.value.forEach((row, index) => {
        if (!row.enrollment_id) {
            errors.value[`rows.${index}.enrollment_id`] = 'Please select a service.'
            hasErrors = true
        }
        if (!row.effective_to_bs) {
            errors.value[`rows.${index}.effective_to_bs`] = 'Effective to date is required.'
            hasErrors = true
        }
        if (!row.remarks) {
            errors.value[`rows.${index}.remarks`] = 'Reason is required.'
            hasErrors = true
        }
    })

    if (hasErrors) {
        processing.value = false
        return
    }

    const closes = rows.value.map((row) => ({
        id: Number(row.enrollment_id),
        effective_to_bs: row.effective_to_bs,
        remarks: row.remarks,
    }))

    router.post(route('enrollments.batch-close'), { closes }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            emit('success')
        },
        onError: (errs) => {
            errors.value = { ...errors.value, ...errs }
            processing.value = false
        },
        onFinish: () => {
            processing.value = false
        },
    })
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3" @click.self="emit('close')">
        <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl">
            <!-- HEADER -->
            <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">Close Enrollments</h3>
                    <p class="text-xs text-slate-500">
                        {{ student?.name || '' }} ({{ student?.student_code || '' }}) — {{ activeEnrollments.length }} active
                    </p>
                </div>
                <button @click="emit('close')" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">✕</button>
            </div>

            <!-- BODY -->
            <div class="max-h-[70vh] overflow-y-auto p-4">
                <template v-if="activeEnrollments.length > 0">
                    <div v-for="(row, index) in rows" :key="row._key"
                        class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Service {{ index + 1 }}
                            </span>
                            <button v-if="rows.length > 1" type="button" @click="removeRow(index)"
                                class="rounded-md bg-red-50 px-2 py-1 text-[11px] text-red-600 hover:bg-red-100">
                                Remove
                            </button>
                        </div>

                        <div class="mb-3">
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                Service <span class="text-red-500">*</span>
                            </label>
                            <select v-model="row.enrollment_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-indigo-500">
                                <option value="">— Select Service —</option>
                                <option v-for="e in getAvailableEnrollments(row.enrollment_id)" :key="e.id" :value="e.id">
                                    {{ e.fee_service?.name || 'Service' }} — {{ e.fee_plan?.name || 'No Plan' }}
                                </option>
                            </select>
                            <p v-if="errors[`rows.${index}.enrollment_id`]" class="mt-1 text-xs text-red-500">
                                {{ errors[`rows.${index}.enrollment_id`] }}
                            </p>
                        </div>

                        <template v-if="getEnrollment(row)">
                            <div class="mb-3 grid grid-cols-2 gap-3 md:grid-cols-4">
                                <div>
                                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-700">Plan</label>
                                    <p class="text-sm font-medium text-slate-700">{{ getEnrollment(row).fee_plan?.name || '—' }}</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-700">Rate</label>
                                    <p class="text-sm font-medium text-slate-700">Rs. {{ Number(getEnrollment(row).fee_plan?.amount || getEnrollment(row).enrolled_amount).toFixed(2) }}</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-700">Effective From</label>
                                    <p class="text-sm font-medium text-slate-700">{{ getEnrollment(row).effective_from_bs }}</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-700">
                                        Effective To (BS) <span class="text-red-500">*</span>
                                    </label>
                                    <input :id="'close-to-' + row._key" type="text" placeholder="YYYY-MM-DD" autocomplete="off"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-indigo-500" />
                                    <p v-if="errors[`rows.${index}.effective_to_bs`]" class="mt-1 text-xs text-red-500">
                                        {{ errors[`rows.${index}.effective_to_bs`] }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                    Remarks <span class="text-red-500">*</span>
                                </label>
                                <textarea v-model="row.remarks" rows="2" placeholder="Reason for closing..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-indigo-500"></textarea>
                                <p v-if="errors[`rows.${index}.remarks`]" class="mt-1 text-xs text-red-500">
                                    {{ errors[`rows.${index}.remarks`] }}
                                </p>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addRow"
                        class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm font-medium text-indigo-600 hover:bg-indigo-100">
                        + Add Close More
                    </button>
                </template>

                <template v-else>
                    <div class="py-8 text-center">
                        <i class="fa-solid fa-check-circle text-4xl text-green-500 mb-3"></i>
                        <p class="text-lg font-medium text-slate-700">All services closed</p>
                        <p class="text-sm text-slate-500">No active enrollments remaining for this student.</p>
                    </div>
                </template>
            </div>

            <!-- FOOTER -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">
                <button type="button" @click="emit('close')" :disabled="processing"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    Cancel
                </button>
                <button v-if="activeEnrollments.length > 0" type="button" @click="submit"
                    :disabled="processing"
                    class="rounded-lg bg-red-600 px-4 py-1.5 text-sm font-medium text-white disabled:opacity-50">
                    {{ processing ? 'Closing...' : 'Close Services' }}
                </button>
            </div>
        </div>
    </div>
</template>
