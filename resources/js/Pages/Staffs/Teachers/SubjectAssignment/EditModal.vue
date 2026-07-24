<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, nextTick, onMounted } from 'vue'

const props = defineProps({
    show: Boolean,
    assignment: Object,
    teachers: {
        type: Array,
        default: () => [],
    },
    sections: {
        type: Array,
        default: () => [],
    },
})

const emit = defineEmits(['close', 'success'])

const form = useForm({
    staff_id: '',
    section_id: '',
    shift: '',
    start_time: '',
    end_time: '',
    start_date: '',
    end_date: '',
    credit_hours: '',
    periods_per_week: 1,
})

const SHIFTS = ['Morning', 'Day', 'Evening']

const initDatePickers = async () => {
    await nextTick()
    if (!window.$ || !$.fn.nepaliDatePicker) return

    $('.nepali-datepicker').each(function () {
        try { $(this).nepaliDatePicker('destroy') } catch (e) { /* ignore */ }
    })

    $('.nepali-datepicker').each(function () {
        const $el = $(this)
        $el.nepaliDatePicker({
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 10,
            onSelect(selected) {
                if (!selected) return
                $el.val(selected.value)
                $el[0].dispatchEvent(new Event('input'))
            },
        })
    })
}

watch(() => props.show, (val) => {
    if (val && props.assignment) {
        form.staff_id = props.assignment.staff_id || ''
        form.section_id = props.assignment.section_id || ''
        form.shift = props.assignment.shift || ''
        form.start_time = props.assignment.start_time || ''
        form.end_time = props.assignment.end_time || ''
        form.start_date = props.assignment.start_date || ''
        form.end_date = props.assignment.end_date || ''
        form.credit_hours = props.assignment.credit_hours ?? ''
        form.periods_per_week = props.assignment.periods_per_week ?? 1
        form.clearErrors()
        nextTick(() => initDatePickers())
    }
})

onMounted(() => {
    setTimeout(initDatePickers, 300)
})

const submit = () => {
    form.put(route('teacher-subject-assignment.update', props.assignment.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('success')
            emit('close')
        },
    })
}

const close = () => emit('close')
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3">
        <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl">

            <!-- HEADER -->
            <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">
                        Edit Assignment
                    </h3>
                    <p class="text-xs text-slate-500">
                        {{ assignment?.subject?.name }} — {{ assignment?.grade?.name }}
                    </p>
                </div>
                <button @click="close" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">
                    ✕
                </button>
            </div>

            <!-- BODY -->
            <div class="max-h-[70vh] overflow-y-auto p-4 space-y-4">

                <!-- Teacher -->
                <div>
                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        Teacher
                    </label>
                    <select v-model="form.staff_id"
                        class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
                        <option value="">— Not assigned —</option>
                        <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                    </select>
                    <p v-if="form.errors.staff_id" class="mt-1 text-xs text-red-500">{{ form.errors.staff_id }}</p>
                </div>

                <!-- Section -->
                <div>
                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        Section
                    </label>
                    <select v-model="form.section_id"
                        class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
                        <option value="">All Sections</option>
                        <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <p v-if="form.errors.section_id" class="mt-1 text-xs text-red-500">{{ form.errors.section_id }}</p>
                </div>

                <!-- Shift -->
                <div>
                    <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        Shift
                    </label>
                    <select v-model="form.shift"
                        class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
                        <option value="">—</option>
                        <option v-for="s in SHIFTS" :key="s" :value="s">{{ s }}</option>
                    </select>
                    <p v-if="form.errors.shift" class="mt-1 text-xs text-red-500">{{ form.errors.shift }}</p>
                </div>

                <!-- Start Time / End Time -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Start Time
                        </label>
                        <input type="time" v-model="form.start_time"
                            class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm" />
                        <p v-if="form.errors.start_time" class="mt-1 text-xs text-red-500">{{ form.errors.start_time }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            End Time
                        </label>
                        <input type="time" v-model="form.end_time"
                            class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm" />
                        <p v-if="form.errors.end_time" class="mt-1 text-xs text-red-500">{{ form.errors.end_time }}</p>
                    </div>
                </div>

                <!-- Start Date / End Date (BS) -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Start Date (BS)
                        </label>
                        <input v-model="form.start_date"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                            placeholder="Start Date (BS)" />
                        <p v-if="form.errors.start_date" class="mt-1 text-xs text-red-500">{{ form.errors.start_date }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            End Date (BS)
                        </label>
                        <input v-model="form.end_date"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                            placeholder="End Date (BS)" />
                        <p v-if="form.errors.end_date" class="mt-1 text-xs text-red-500">{{ form.errors.end_date }}</p>
                    </div>
                </div>

                <!-- Credit Hours / Periods per Week -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Credit Hours
                        </label>
                        <input type="number" step="0.5" min="0" v-model.number="form.credit_hours"
                            class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm" />
                        <p v-if="form.errors.credit_hours" class="mt-1 text-xs text-red-500">{{ form.errors.credit_hours }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Periods / Week
                        </label>
                        <input type="number" min="0" max="40" v-model.number="form.periods_per_week"
                            class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm" />
                        <p v-if="form.errors.periods_per_week" class="mt-1 text-xs text-red-500">{{ form.errors.periods_per_week }}</p>
                    </div>
                </div>

                <!-- General error -->
                <div v-if="form.errors.error" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2">
                    <p class="text-sm font-medium text-red-600">{{ form.errors.error }}</p>
                </div>

            </div>

            <!-- FOOTER -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">
                <button type="button" @click="close" :disabled="form.processing"
                    class="rounded-lg border px-4 py-2 text-sm hover:bg-slate-100">
                    Cancel
                </button>
                <button type="button" @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ form.processing ? 'Updating...' : 'Update Assignment' }}
                </button>
            </div>

        </div>
    </div>
</template>
<style scoped>
.nepali-datepicker {
    background: #fff;
}
.nepali-datepicker:disabled {
    background: #f1f5f9;
    cursor: not-allowed;
    opacity: 0.6;
}
</style>
