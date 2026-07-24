<script setup>
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    teachers: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    dateValidation: { type: Object, default: () => ({}) },
    pendingLeaves: { type: Array, default: () => [] },
})

const page = usePage()
const loading = ref(false)
const successMessage = ref('')
const errorMessage = ref('')

watch(
    () => page.props.flash?.success,
    (val) => {
        if (val) {
            successMessage.value = val
            setTimeout(() => (successMessage.value = ''), 5000)
        }
    }
)

watch(
    () => page.props.flash?.error,
    (val) => {
        if (val) {
            errorMessage.value = val
            setTimeout(() => (errorMessage.value = ''), 5000)
        }
    }
)

const filters = reactive({
    attendance_date_bs: props.filters?.attendance_date_bs || '',
})

const teachers = ref([...props.teachers])

watch(
    () => props.teachers,
    (val) => { teachers.value = [...val] },
    { deep: true }
)

const dateInput = ref(null)

onMounted(async () => {
    await nextTick()
    setTimeout(() => {
        if (!window.$ || !$.fn.nepaliDatePicker) return
        $(dateInput.value).nepaliDatePicker({
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 10,
            onSelect(selected) {
                filters.attendance_date_bs = selected.value
            },
        })
        if (filters.attendance_date_bs) {
            $(dateInput.value).val(filters.attendance_date_bs)
        }
    }, 300)
})

const statusOptions = [
    { value: 'P', label: 'P', color: 'bg-green-100 text-green-700 border-green-300 checked:bg-green-600 checked:border-green-600' },
    { value: 'A', label: 'A', color: 'bg-red-100 text-red-700 border-red-300 checked:bg-red-600 checked:border-red-600' },
    { value: 'L', label: 'L', color: 'bg-yellow-100 text-yellow-700 border-yellow-300 checked:bg-yellow-600 checked:border-yellow-600' },
    { value: 'HD', label: 'HD', color: 'bg-orange-100 text-orange-700 border-orange-300 checked:bg-orange-600 checked:border-orange-600' },
    { value: 'LV', label: 'LV', color: 'bg-blue-100 text-blue-700 border-blue-300 checked:bg-blue-600 checked:border-blue-600' },
]

const form = useForm({
    attendance_date_bs: '',
    records: [],
})

function loadTeachers() {
    if (!filters.attendance_date_bs) {
        errorMessage.value = 'Please select a date first.'
        return
    }
    loading.value = true
    errorMessage.value = ''
    successMessage.value = ''

    router.get(route('attendance.teachers.index'), filters, {
        preserveState: true,
        replace: true,
        onFinish: () => { loading.value = false },
    })
}

function setTeacherStatus(teacherId, status) {
    const teacher = teachers.value.find(t => t.id === teacherId)
    if (teacher && !teacher.is_leave) {
        teacher.status = status
    }
}

function saveAttendance() {
    if (!filters.attendance_date_bs) return

    const records = teachers.value
        .filter(t => t.status !== null)
        .map(t => ({
            staff_id: t.id,
            status: t.status,
            remarks: t.remarks || '',
        }))

    if (records.length === 0) {
        errorMessage.value = 'Please mark at least one teacher before saving.'
        return
    }

    errorMessage.value = ''
    form.attendance_date_bs = filters.attendance_date_bs
    form.records = records

    form.post(route('attendance.teachers.store'), {
        preserveScroll: true,
        onSuccess: () => {
            teachers.value.forEach(t => {
                if (t.status) t._saved = true
            })
        },
    })
}

const presentCount = computed(() => teachers.value.filter(t => t.status === 'P').length)
const absentCount = computed(() => teachers.value.filter(t => t.status === 'A').length)
const lateCount = computed(() => teachers.value.filter(t => t.status === 'L').length)
const halfDayCount = computed(() => teachers.value.filter(t => t.status === 'HD').length)
const leaveCount = computed(() => teachers.value.filter(t => t.status === 'LV').length)
const unmarkedCount = computed(() => teachers.value.filter(t => t.status === null).length)
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Teacher Attendance</h1>
                <p class="text-sm text-slate-500">Mark daily attendance for teaching staff</p>
            </div>

            <!-- FILTER -->
            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                    <!-- Date -->
                    <div class="md:col-span-4">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Date (BS)</label>
                        <input
                            ref="dateInput"
                            readonly
                            type="text"
                            placeholder="Select date"
                            class="nepali-datepicker w-full rounded-lg border px-3 py-2 text-sm"
                        />
                    </div>

                    <!-- Load Button -->
                    <div class="md:col-span-2 flex items-end">
                        <button
                            @click="loadTeachers"
                            :disabled="loading"
                            class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            <span v-if="loading">Loading...</span>
                            <span v-else>Load Teachers</span>
                        </button>
                    </div>

                </div>
            </div>

            <!-- ERROR MESSAGE -->
            <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ errorMessage }}
            </div>

            <!-- DATE VALIDATION MESSAGE -->
            <div v-if="!dateValidation.allowed" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                {{ dateValidation.message }}
            </div>

            <!-- SUCCESS MESSAGE -->
            <div v-if="successMessage" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                <i class="fa-solid fa-check-circle mr-1"></i>
                {{ successMessage }}
            </div>

            <!-- PENDING LEAVES ALERT -->
            <div
                v-if="pendingLeaves.length > 0"
                class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 cursor-pointer hover:bg-amber-100 transition-colors"
                @click="router.get(route('leave-requests.index'))"
            >
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-clock text-amber-500"></i>
                        <span class="font-semibold">{{ pendingLeaves.length }} pending leave request{{ pendingLeaves.length > 1 ? 's' : '' }}</span>
                        <span class="text-amber-600">— {{ pendingLeaves.map(l => l.teacher_name).join(', ') }}</span>
                    </div>
                    <i class="fa-solid fa-arrow-right text-amber-500"></i>
                </div>
            </div>

            <!-- VALIDATION ERRORS -->
            <div v-if="Object.keys(form.errors).length > 0" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc list-inside">
                    <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
                </ul>
            </div>

            <!-- ATTENDANCE TABLE -->
            <div v-if="teachers.length > 0" class="rounded-xl border bg-white overflow-hidden">

                <!-- SUMMARY BAR -->
                <div class="flex flex-wrap items-center gap-4 border-b bg-slate-50 px-4 py-3 text-sm">
                    <span class="font-medium text-slate-700">Total: {{ teachers.length }}</span>
                    <span class="text-green-600">Present: {{ presentCount }}</span>
                    <span class="text-red-600">Absent: {{ absentCount }}</span>
                    <span class="text-yellow-600">Late: {{ lateCount }}</span>
                    <span class="text-orange-600">Half Day: {{ halfDayCount }}</span>
                    <span class="text-blue-600">Leave: {{ leaveCount }}</span>
                    <span v-if="unmarkedCount > 0" class="text-slate-400">Unmarked: {{ unmarkedCount }}</span>
                </div>

                <!-- STATUS LEGEND -->
                <div class="flex flex-wrap items-center gap-3 border-b px-4 py-2 text-xs text-slate-500">
                    <span class="font-medium">Legend:</span>
                    <span><span class="font-semibold text-green-600">P</span> = Present</span>
                    <span><span class="font-semibold text-red-600">A</span> = Absent</span>
                    <span><span class="font-semibold text-yellow-600">L</span> = Late</span>
                    <span><span class="font-semibold text-orange-600">HD</span> = Half Day</span>
                    <span><span class="font-semibold text-blue-600">LV</span> = Leave</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left w-12">#</th>
                                <th class="px-4 py-3 text-left w-28">Employee Code</th>
                                <th class="px-4 py-3 text-left">Teacher Name</th>
                                <th class="px-4 py-3 text-left">Position</th>
                                <th class="px-4 py-3 text-center" colspan="5">Status</th>
                                <th class="px-4 py-3 text-left">Remarks</th>
                            </tr>
                            <tr class="bg-slate-100">
                                <th colspan="4"></th>
                                <th v-for="opt in statusOptions" :key="opt.value" class="px-2 py-1 text-center text-xs font-medium text-slate-500 w-14">
                                    {{ opt.label }}
                                </th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(teacher, index) in teachers"
                                :key="teacher.id"
                                class="border-t hover:bg-slate-50"
                                :class="{ 'bg-blue-50/50': teacher.is_leave }"
                            >
                                <td class="px-4 py-3 text-slate-500">{{ index + 1 }}</td>
                                <td class="px-4 py-3 text-slate-500 text-xs">{{ teacher.employee_code || '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">
                                    {{ teacher.name }}
                                    <span v-if="teacher.is_leave" class="ml-2 inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700">
                                        Leave
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 text-xs">{{ teacher.position || '-' }}</td>
                                <td
                                    v-for="opt in statusOptions"
                                    :key="opt.value"
                                    class="px-2 py-3 text-center"
                                >
                                    <label
                                        class="mx-auto flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 text-xs font-bold transition-all"
                                        :class="[
                                            teacher.status === opt.value
                                                ? opt.color
                                                : 'border-gray-200 bg-white text-gray-400 hover:border-gray-300',
                                            teacher.is_leave ? 'cursor-not-allowed opacity-50' : ''
                                        ]"
                                        :title="teacher.is_leave ? 'Auto-marked: Approved Leave' : opt.label"
                                    >
                                        <input
                                            type="radio"
                                            :name="'status_' + teacher.id"
                                            :value="opt.value"
                                            :checked="teacher.status === opt.value"
                                            :disabled="teacher.is_leave"
                                            class="sr-only"
                                            @change="setTeacherStatus(teacher.id, opt.value)"
                                        />
                                        {{ opt.label }}
                                    </label>
                                </td>
                                <td class="px-2 py-2">
                                    <input
                                        v-model="teacher.remarks"
                                        type="text"
                                        placeholder="Optional"
                                        :disabled="teacher.is_leave"
                                        class="w-full rounded border px-2 py-1 text-xs"
                                    />
                                </td>
                            </tr>

                            <tr v-if="teachers.length === 0">
                                <td colspan="10" class="py-10 text-center text-slate-500">
                                    No active teachers found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- SAVE BUTTON -->
                <div class="flex justify-end border-t px-6 py-4">
                    <button
                        @click="saveAttendance"
                        :disabled="form.processing || unmarkedCount === teachers.length"
                        class="rounded-lg bg-indigo-600 px-6 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                    >
                        <span v-if="form.processing">Saving...</span>
                        <span v-else>Save Attendance</span>
                    </button>
                </div>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
