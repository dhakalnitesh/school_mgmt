<script setup>
import { useForm } from '@inertiajs/vue3'
import { ref, computed, nextTick, onMounted, watch } from 'vue'

const props = defineProps({ show: Boolean, services: Array, academicYears: Array, grades: Array, academicYearGrades: Object })
const emit = defineEmits(['close', 'success'])

const form = useForm({
    fee_service_id: '',
    academic_year_id: '',
    grade_id: '',
    name: '',
    amount: '',
    billing_frequency: 'monthly',
    effective_from_bs: '',
    effective_to_bs: '',
})

const effectiveFromInput = ref(null)
const effectiveToInput = ref(null)

const filteredGrades = computed(() => {
    if (!form.academic_year_id) return []
    const gradeIds = props.academicYearGrades[form.academic_year_id]
    if (!gradeIds) return []
    return props.grades.filter(g => gradeIds.includes(g.id))
})

watch(() => form.academic_year_id, (yearId) => {
    form.grade_id = ''
    const year = props.academicYears.find(y => y.id === Number(yearId))
    form.effective_from_bs = year ? year.start_miti.substring(0, 7) : ''
    form.effective_to_bs = year ? year.end_miti.substring(0, 7) : ''
})

onMounted(() => {
    watch(() => props.show, async (opened) => {
        if (!opened) return
        await nextTick()

        if (!window.$ || !$.fn.nepaliDatePicker) return

        $(effectiveFromInput.value).nepaliDatePicker({
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 10,
            onChange: function () {
                form.effective_from_bs = this.value ? this.value.substring(0, 7) : ''
            },
        })
        $(effectiveToInput.value).nepaliDatePicker({
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 10,
            onChange: function () {
                form.effective_to_bs = this.value ? this.value.substring(0, 7) : ''
            },
        })
    })
})

const submit = () => {
    form.effective_from_bs = (effectiveFromInput.value?.value || '').substring(0, 7)
    form.effective_to_bs = (effectiveToInput.value?.value || '').substring(0, 7)
    form.post(route('fee.plans.store'), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => emit('success'),
    })
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="emit('close')">
        <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b px-6 py-4">
                <h2 class="text-lg font-semibold text-slate-800">New Fee Plan</h2>
                <button @click="emit('close')" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <div class="space-y-5 px-6 py-6">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Service <span class="text-red-500">*</span></label>
                    <select v-model="form.fee_service_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                        <option value="">Select a service</option>
                        <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <p v-if="form.errors.fee_service_id" class="mt-1 text-xs text-red-500">{{ form.errors.fee_service_id }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year <span class="text-red-500">*</span></label>
                        <select v-model="form.academic_year_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">Select academic year</option>
                            <option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                        </select>
                        <p v-if="form.errors.academic_year_id" class="mt-1 text-xs text-red-500">{{ form.errors.academic_year_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Grade <span class="text-red-500">*</span></label>
                        <select v-model="form.grade_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">Select grade</option>
                            <option v-for="g in filteredGrades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                        <p v-if="form.errors.grade_id" class="mt-1 text-xs text-red-500">{{ form.errors.grade_id }}</p>
                    </div>
                </div>

                <!-- <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Plan Name <span class="text-red-500">*</span></label>
                    <input v-model="form.name" type="text" placeholder="e.g., Station A, Beginner"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                </div> -->

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Amount (Rs.) <span class="text-red-500">*</span></label>
                        <input v-model="form.amount" type="number" step="0.01" min="0" placeholder="500"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-red-500">{{ form.errors.amount }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Frequency</label>
                        <select v-model="form.billing_frequency"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="monthly">Monthly</option>
                            <option value="term">Per Term</option>
                            <option value="yearly">Yearly</option>
                            <option value="one_time">One Time</option>
                        </select>
                    </div>
                </div>

                <!-- <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Effective From (BS) <span class="text-red-500">*</span></label>
                        <input ref="effectiveFromInput" readonly placeholder="Select BS Year-Month"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="form.errors.effective_from_bs" class="mt-1 text-xs text-red-500">{{ form.errors.effective_from_bs }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Effective To (BS)</label>
                        <input ref="effectiveToInput" readonly placeholder="Select BS Year-Month"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="form.errors.effective_to_bs" class="mt-1 text-xs text-red-500">{{ form.errors.effective_to_bs }}</p>
                    </div>
                </div> -->
            </div>

            <div class="flex justify-end gap-3 border-t px-6 py-4">
                <button @click="emit('close')"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                <button @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                    {{ form.processing ? 'Saving...' : 'Save' }}
                </button>
            </div>
        </div>
    </div>
</template>
