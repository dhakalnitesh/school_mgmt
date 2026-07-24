<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, nextTick, watch, ref } from 'vue'

const props = defineProps({
    show: Boolean,
    services: Array,
    plans: Array,
    routes: Array,
    stations: Array,
    student: Object,
})
const emit = defineEmits(['close', 'success'])

const form = useForm({
    academic_year_id: '',
    fee_service_id: '',
    grade_id: '',
    effective_from_bs: '',
    effective_to_bs: '',
    remarks: '',
    route_id: '',
    station_id: '',
})

const effectiveFromInput = ref(null)
const effectiveToInput = ref(null)

const currentRecord = computed(() => {
    if (!props.student?.academic_records) return null
    return props.student.academic_records.find(r => r.status === 'active') || props.student.academic_records[0]
})

watch(() => props.show, async (opened) => {
    if (!opened) return
    form.reset()
    form.errors = {}
    if (currentRecord.value) {
        form.academic_year_id = currentRecord.value.academic_year_id
        form.grade_id = currentRecord.value.grade_id
    }
    await nextTick()
    initDatepicker()
    initToDatepicker()
})

const initDatepicker = () => {
    if (!window.$ || !$.fn.nepaliDatePicker) return
    const $el = $(effectiveFromInput.value)
    if (!$el.length) return
    try { $el.nepaliDatePicker('destroy') } catch (e) { }
    $el.nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
    })
}

const initToDatepicker = () => {
    if (!window.$ || !$.fn.nepaliDatePicker) return
    const $el = $(effectiveToInput.value)
    if (!$el.length) return
    try { $el.nepaliDatePicker('destroy') } catch (e) { }
    $el.nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
    })
}

const availableServices = computed(() => {
    const yearId = Number(form.academic_year_id)

    const serviceIds = new Set(
        props.plans
            .filter(p => p.academic_year_id === yearId)
            .map(p => p.fee_service_id)
    )

    const hasTransportForYear = props.stations.some(s =>
        Number(s.academic_year_id) === yearId
    )

    return props.services.filter(s => {
        if (s.code === 'TRANSPORT') return hasTransportForYear
        return serviceIds.has(s.id)
    })
})

const selectedService = computed(() => {
    return props.services.find(s => s.id === Number(form.fee_service_id))
})

const isTransport = computed(() => {
    return selectedService.value?.code === 'TRANSPORT'
})

const selectedStation = computed(() => {
    if (!form.station_id) return null
    return props.stations.find(s => s.id === Number(form.station_id))
})

const filteredPlans = computed(() => {
    if (!form.fee_service_id || isTransport.value) return []
    return props.plans.filter(p =>
        p.fee_service_id === Number(form.fee_service_id) &&
        p.academic_year_id === Number(form.academic_year_id) &&
        (!form.grade_id || p.grade_id === Number(form.grade_id) || p.grade_id === null)
    )
})

const resolvedPlan = computed(() => {
    if (isTransport.value) {
        if (!selectedStation.value?.fee_plan_id) return null
        return props.plans.find(p => p.id === Number(selectedStation.value.fee_plan_id))
    }
    if (!form.fee_service_id || !form.academic_year_id || !form.grade_id) return null
    const exact = props.plans.find(p =>
        p.fee_service_id === Number(form.fee_service_id) &&
        p.academic_year_id === Number(form.academic_year_id) &&
        p.grade_id === Number(form.grade_id)
    )
    if (exact) return exact
    return props.plans.find(p =>
        p.fee_service_id === Number(form.fee_service_id) &&
        p.academic_year_id === Number(form.academic_year_id) &&
        p.grade_id === null
    )
})

const filteredStations = computed(() => {
    if (!form.route_id) return []
    return props.stations.filter(s => s.route_id === Number(form.route_id))
})

watch(
  [
    () => form.academic_year_id,
    () => form.fee_service_id,
    () => form.grade_id,
  ],
  () => {
    if (isTransport.value || !form.fee_service_id) return

    const plan = resolvedPlan.value

    if (plan) {
      form.fee_plan_id = plan.id
    } else {
      form.fee_plan_id = ''
    }
  }
)

watch(() => form.station_id, () => {
    if (!isTransport.value || !selectedStation.value) return
    const plan = resolvedPlan.value
    if (plan) {
        form.fee_plan_id = plan.id
    } else {
        form.fee_plan_id = ''
    }
})

watch(() => form.fee_service_id, () => {
    form.route_id = ''
    form.station_id = ''
})

const canSubmit = computed(() => {
    if (!form.academic_year_id || !form.fee_service_id) return false
    if (isTransport.value) return !!form.station_id && !!resolvedPlan.value
    return !!resolvedPlan.value
})

const submit = () => {
    
    if (!canSubmit.value) return
    form.effective_from_bs = effectiveFromInput.value?.value || ''
    form.effective_to_bs = effectiveToInput.value?.value || ''
    if (!form.effective_from_bs) {
        form.setError('effective_from_bs', 'Effective from date is required.')
        return
    }
    form.post(route('students.enrollments.store', props.student.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            emit('success');
            form.reset();
        }

    })
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="emit('close')">
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b px-6 py-4">
                <h2 class="text-lg font-semibold text-slate-800">Enroll Student</h2>
                <button @click="emit('close')" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <div class="space-y-4 px-6 py-6">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Service <span class="text-red-500">*</span></label>
                        <select v-model="form.fee_service_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">Select service</option>
                                <option v-for="s in availableServices" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <p v-if="form.errors.fee_service_id" class="mt-1 text-xs text-red-500">{{ form.errors.fee_service_id }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Effective From (BS) <span class="text-red-500">*</span></label>
                        <input ref="effectiveFromInput" type="text" placeholder="YYYY-MM-DD" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="form.errors.effective_from_bs" class="mt-1 text-xs text-red-500">{{ form.errors.effective_from_bs }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Effective To (BS) <span class="text-xs text-slate-400">(optional)</span></label>
                        <input ref="effectiveToInput" type="text" placeholder="YYYY-MM-DD" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="form.errors.effective_to_bs" class="mt-1 text-xs text-red-500">{{ form.errors.effective_to_bs }}</p>
                    </div>
                    <div></div>
                </div>

                <div v-if="!isTransport && resolvedPlan" class="rounded-lg bg-indigo-50 px-4 py-3 text-sm">
                    <span class="font-medium text-indigo-700">
                        Rate: Rs. {{ Number(resolvedPlan.amount).toFixed(2) }}
                        <span v-if="resolvedPlan.billing_frequency"> / {{ resolvedPlan.billing_frequency }}</span>
                    </span>
                </div>

                <div v-if="!isTransport && form.fee_service_id && !resolvedPlan"
                    class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    No fee plan available for this combination. Please check Fee Plans setup.
                </div>

                <template v-if="isTransport">
                    <hr class="border-slate-200" />
                    <h4 class="text-sm font-semibold text-slate-700">Transport Details</h4>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Route</label>
                            <select v-model="form.route_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                                <option value="">Select route</option>
                                <option v-for="r in routes" :key="r.id" :value="r.id">{{ r.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Station <span class="text-red-500">*</span></label>
                            <select v-model="form.station_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                                <option value="">Select station</option>
                                <option v-for="st in filteredStations" :key="st.id" :value="st.id">{{ st.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="selectedStation" class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Pick-up Time</label>
                            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                {{ selectedStation.pickup_time || '—' }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Drop Time</label>
                            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                {{ selectedStation.drop_time || '—' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="resolvedPlan" class="rounded-lg bg-indigo-50 px-4 py-3 text-sm">
                        <span class="font-medium text-indigo-700">
                            Rate: Rs. {{ Number(resolvedPlan.amount).toFixed(2) }}
                            <span v-if="resolvedPlan.billing_frequency"> / {{ resolvedPlan.billing_frequency }}</span>
                        </span>
                    </div>

                    <div v-if="form.station_id && !resolvedPlan"
                        class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">
                        Selected station has no fee plan. Please check Transport Stations setup.
                    </div>
                </template>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Remarks</label>
                    <textarea v-model="form.remarks" rows="2" placeholder="Optional notes..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"></textarea>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t px-6 py-4">
                <button @click="emit('close')"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                <button @click="submit" :disabled="form.processing || !canSubmit"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                    {{ form.processing ? 'Enrolling...' : 'Enroll' }}
                </button>
            </div>
        </div>
    </div>
</template>
