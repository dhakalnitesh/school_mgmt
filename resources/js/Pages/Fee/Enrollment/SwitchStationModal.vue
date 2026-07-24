<script setup>
import { router } from '@inertiajs/vue3'
import { ref, computed, watch, nextTick } from 'vue'

const props = defineProps({
    show: Boolean,
    enrollment: Object,
    routes: Array,
    stations: Array,
    plans: Array,
})
const emit = defineEmits(['close', 'success'])

const routeId = ref('')
const stationId = ref('')
const effectiveFromBs = ref('')
const remarks = ref('')
const processing = ref(false)
const errors = ref({})
const effectiveFromInput = ref(null)

const currentStation = computed(() => {
    return props.enrollment?.transport_assignment?.station || null
})

const filteredStations = computed(() => {
    if (!routeId.value) return []
    return (props.stations || []).filter(s => s.route_id === Number(routeId.value))
})

const selectedStation = computed(() => {
    if (!stationId.value) return null
    return props.stations.find(s => s.id === Number(stationId.value))
})

const resolvedPlan = computed(() => {
    if (!selectedStation.value?.fee_plan_id) return null
    return props.plans.find(p => p.id === Number(selectedStation.value.fee_plan_id))
})

watch(() => props.show, (opened) => {
    if (opened) {
        routeId.value = ''
        stationId.value = ''
        effectiveFromBs.value = ''
        remarks.value = ''
        errors.value = {}
        processing.value = false
        nextTick(() => initDatepicker())
    }
})

watch(routeId, () => {
    stationId.value = ''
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

const submit = () => {
    errors.value = {}
    const effectiveFrom = effectiveFromInput.value?.value || ''

    let hasErrors = false
    if (!routeId.value) {
        errors.value.route_id = 'Please select a route.'
        hasErrors = true
    }
    if (!stationId.value) {
        errors.value.station_id = 'Please select a station.'
        hasErrors = true
    }
    if (!effectiveFrom) {
        errors.value.effective_from_bs = 'Effective from date is required.'
        hasErrors = true
    }
    if (!remarks.value) {
        errors.value.remarks = 'Reason is required.'
        hasErrors = true
    }

    if (hasErrors) {
        processing.value = false
        return
    }

    router.post(route('enrollments.switch-station', props.enrollment.id), {
        station_id: stationId.value,
        effective_from_bs: effectiveFrom,
        remarks: remarks.value,
    }, {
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
            <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">Switch Transport Station</h3>
                    <p class="text-xs text-slate-500" v-if="enrollment">
                        {{ enrollment.fee_service?.name || 'Transport' }}
                    </p>
                </div>
                <button @click="emit('close')" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">✕</button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto p-4 space-y-4">
                <div v-if="currentStation" class="rounded-lg border border-blue-200 bg-blue-50 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Current Station</p>
                    <p class="mt-1 text-sm font-medium text-blue-900">{{ currentStation.name }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Route <span class="text-red-500">*</span>
                        </label>
                        <select v-model="routeId"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">— Select Route —</option>
                            <option v-for="r in routes" :key="r.id" :value="r.id">{{ r.name }}</option>
                        </select>
                        <p v-if="errors.route_id" class="mt-1 text-xs text-red-500">{{ errors.route_id }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                            New Station <span class="text-red-500">*</span>
                        </label>
                        <select v-model="stationId"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">— Select Station —</option>
                            <option v-for="s in filteredStations" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <p v-if="errors.station_id" class="mt-1 text-xs text-red-500">{{ errors.station_id }}</p>
                    </div>
                </div>

                <div v-if="selectedStation" class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Pick-up Time</label>
                        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                            {{ selectedStation.pickup_time || '—' }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Drop Time</label>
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

                <div v-if="stationId && !resolvedPlan"
                    class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    Selected station has no fee plan. Please check Transport Stations setup.
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Effective From (BS) <span class="text-red-500">*</span>
                        </label>
                        <input ref="effectiveFromInput" type="text" placeholder="YYYY-MM-DD" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="errors.effective_from_bs" class="mt-1 text-xs text-red-500">{{ errors.effective_from_bs }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Remarks <span class="text-red-500">*</span>
                        </label>
                        <textarea v-model="remarks" rows="1" placeholder="Reason for switching station..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"></textarea>
                        <p v-if="errors.remarks" class="mt-1 text-xs text-red-500">{{ errors.remarks }}</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">
                <button type="button" @click="emit('close')" :disabled="processing"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm">
                    Cancel
                </button>
                <button type="button" @click="submit" :disabled="processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ processing ? 'Switching...' : 'Switch Station' }}
                </button>
            </div>
        </div>
    </div>
</template>
