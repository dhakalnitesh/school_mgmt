<script setup>
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, onMounted, nextTick } from 'vue'

const props = defineProps({
    holiday: Object,
    academicYears: Array,
})

const form = useForm({
    title: props.holiday.title,
    holiday_type: props.holiday.holiday_type,
    from_date_bs: props.holiday.from_date_bs,
    to_date_bs: props.holiday.to_date_bs,
    description: props.holiday.description || '',
    is_paid: props.holiday.is_paid,
    academic_year_id: props.holiday.academic_year_id,
})

const fromInput = ref(null)
const toInput = ref(null)

const holidayTypes = [
    { value: 'public', label: 'Public Holiday' },
    { value: 'optional', label: 'Optional Holiday' },
    { value: 'school', label: 'School Holiday' },
    { value: 'national', label: 'National Holiday' },
    { value: 'other', label: 'Other' },
]

function initDatePicker(el, bsField, currentValue) {
    if (!window.$ || !$.fn.nepaliDatePicker || !el) return
    try { $(el).nepaliDatePicker('destroy') } catch (e) { /* ignore */ }
    $(el).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        defaultDate: currentValue || undefined,
        onSelect(selected) {
            if (!selected) return
            form[bsField] = selected.value
        },
    })
}

onMounted(async () => {
    await nextTick()
    setTimeout(() => {
        initDatePicker(fromInput.value, 'from_date_bs', props.holiday.from_date_bs)
        initDatePicker(toInput.value, 'to_date_bs', props.holiday.to_date_bs)
    }, 300)
})

const submit = () => {
    form.put(route('holidays.update', props.holiday.id), {
        preserveScroll: true,
    })
}

const cancel = () => router.visit(route('holidays.index'))
</script>

<template>
    <AuthenticatedLayout>

        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Edit Holiday</h1>
                    <p class="text-sm text-slate-500">Update holiday record</p>
                </div>
            </div>

            <!-- FORM -->
            <div class="rounded-xl border bg-white p-6">

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    <!-- Title -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Holiday Title <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="e.g. Dashain Vacation"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.title" class="mt-1 text-xs text-red-500">
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <!-- Holiday Type -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Holiday Type <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.holiday_type"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        >
                            <option
                                v-for="type in holidayTypes"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.holiday_type" class="mt-1 text-xs text-red-500">
                            {{ form.errors.holiday_type }}
                        </p>
                    </div>

                    <!-- Academic Year -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Academic Year <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.academic_year_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        >
                            <option value="">Select Academic Year</option>
                            <option
                                v-for="year in academicYears"
                                :key="year.id"
                                :value="year.id"
                            >
                                {{ year.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.academic_year_id" class="mt-1 text-xs text-red-500">
                            {{ form.errors.academic_year_id }}
                        </p>
                    </div>

                    <!-- From Date BS -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            From Date (BS) <span class="text-red-500">*</span>
                        </label>
                        <input
                            ref="fromInput"
                            readonly
                            type="text"
                            placeholder="Select date"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.from_date_bs" class="mt-1 text-xs text-red-500">
                            {{ form.errors.from_date_bs }}
                        </p>
                    </div>

                    <!-- To Date BS -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            To Date (BS) <span class="text-red-500">*</span>
                        </label>
                        <input
                            ref="toInput"
                            readonly
                            type="text"
                            placeholder="Select date"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.to_date_bs" class="mt-1 text-xs text-red-500">
                            {{ form.errors.to_date_bs }}
                        </p>
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Description
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Optional description..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        ></textarea>
                        <p v-if="form.errors.description" class="mt-1 text-xs text-red-500">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <!-- Is Paid -->
                    <div class="md:col-span-2">
                        <label class="flex items-center gap-3">
                            <input
                                v-model="form.is_paid"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                            />
                            <span class="text-sm text-slate-700">
                                Paid Holiday (staff receives pay)
                            </span>
                        </label>
                    </div>

                </div>

            </div>

            <!-- ACTIONS -->
            <div class="flex justify-end gap-3">
                <button
                    @click="cancel"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    Cancel
                </button>
                <button
                    @click="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                    {{ form.processing ? 'Updating...' : 'Update Holiday' }}
                </button>
            </div>

        </div>

    </AuthenticatedLayout>
</template>
