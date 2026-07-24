<script setup>
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed, onMounted, nextTick } from 'vue'

const props = defineProps({
    leaveTypes: Array,
    staffList: Array,
    studentList: Array,
})

const form = useForm({
    user_type: 'staff',
    user_id: '',
    leave_type_id: '',
    start_date_bs: '',
    end_date_bs: '',
    reason: '',
    is_half_day: false,
    half_day_period: '',
})

const startInput = ref(null)
const endInput = ref(null)

const filteredUsers = computed(() => {
    return form.user_type === 'staff' ? props.staffList : props.studentList
})

const filteredLeaveTypes = computed(() => {
    return props.leaveTypes.filter(lt => {
        return lt.applies_to === 'both' || lt.applies_to === form.user_type
    })
})

function initDatePicker(el, bsField) {
    if (!window.$ || !$.fn.nepaliDatePicker || !el) return
    try { $(el).nepaliDatePicker('destroy') } catch (e) { /* ignore */ }
    $(el).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        onSelect(selected) {
            if (!selected) return
            form[bsField] = selected.value
        },
    })
}

onMounted(async () => {
    await nextTick()
    setTimeout(() => {
        initDatePicker(startInput.value, 'start_date_bs')
        initDatePicker(endInput.value, 'end_date_bs')
    }, 300)
})

const submit = () => {
    form.post(route('leave-requests.store'), {
        preserveScroll: true,
    })
}

const cancel = () => router.visit(route('leave-requests.index'))
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">New Leave Request</h1>
                    <p class="text-sm text-slate-500">Submit a leave application</p>
                </div>
            </div>

            <!-- FORM -->
            <div class="rounded-xl border bg-white p-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    <!-- User Type -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Request For <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.user_type"
                            @change="form.user_id = ''"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        >
                            <option value="staff">Staff</option>
                            <option value="student">Student</option>
                        </select>
                        <p v-if="form.errors.user_type" class="mt-1 text-xs text-red-500">{{ form.errors.user_type }}</p>
                    </div>

                    <!-- User Selection -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            {{ form.user_type === 'staff' ? 'Staff Member' : 'Student' }} <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.user_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        >
                            <option value="">Select {{ form.user_type === 'staff' ? 'staff' : 'student' }}</option>
                            <option v-for="user in filteredUsers" :key="user.id" :value="user.id">
                                {{ user.name }}{{ user.student_code ? ' (' + user.student_code + ')' : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.user_id" class="mt-1 text-xs text-red-500">{{ form.errors.user_id }}</p>
                    </div>

                    <!-- Leave Type -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Leave Type <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.leave_type_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        >
                            <option value="">Select leave type</option>
                            <option v-for="lt in filteredLeaveTypes" :key="lt.id" :value="lt.id">
                                {{ lt.name }}{{ lt.days_per_year ? ' (' + lt.days_per_year + ' days/year)' : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.leave_type_id" class="mt-1 text-xs text-red-500">{{ form.errors.leave_type_id }}</p>
                    </div>

                    <!-- Half Day -->
                    <div class="flex items-center gap-6">
                        <label class="flex items-center gap-3">
                            <input
                                v-model="form.is_half_day"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                            />
                            <span class="text-sm text-slate-700">Half Day</span>
                        </label>
                        <div v-if="form.is_half_day" class="flex gap-4">
                            <label class="flex items-center gap-2">
                                <input v-model="form.half_day_period" type="radio" value="morning" class="text-indigo-600" />
                                <span class="text-sm text-slate-700">Morning</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input v-model="form.half_day_period" type="radio" value="afternoon" class="text-indigo-600" />
                                <span class="text-sm text-slate-700">Afternoon</span>
                            </label>
                        </div>
                    </div>

                    <!-- Start Date BS -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            From Date (BS) <span class="text-red-500">*</span>
                        </label>
                        <input
                            ref="startInput"
                            readonly
                            type="text"
                            placeholder="Select date"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.start_date_bs" class="mt-1 text-xs text-red-500">{{ form.errors.start_date_bs }}</p>
                    </div>

                    <!-- End Date BS -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            To Date (BS) <span class="text-red-500">*</span>
                        </label>
                        <input
                            ref="endInput"
                            readonly
                            type="text"
                            placeholder="Select date"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.end_date_bs" class="mt-1 text-xs text-red-500">{{ form.errors.end_date_bs }}</p>
                    </div>

                    <!-- Reason -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Reason <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            v-model="form.reason"
                            rows="3"
                            placeholder="Reason for leave..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        ></textarea>
                        <p v-if="form.errors.reason" class="mt-1 text-xs text-red-500">{{ form.errors.reason }}</p>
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
                    {{ form.processing ? 'Submitting...' : 'Submit Leave Request' }}
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
