<script setup>
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    students: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    academicYears: { type: Array, default: () => [] },
    grades: { type: Array, default: () => [] },
    activeAcademicYearId: { type: Number, default: null },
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
    academic_year_id: props.filters?.academic_year_id || props.activeAcademicYearId || '',
    grade_id: props.filters?.grade_id || '',
    section_id: props.filters?.section_id || '',
    attendance_date_bs: props.filters?.attendance_date_bs || '',
})

const students = ref([...props.students])

const filteredGrades = computed(() => {
    if (!filters.academic_year_id) return []
    return props.grades.filter(g =>
        g.academic_years?.some(ay => ay.id === Number(filters.academic_year_id))
    )
})

const filteredSections = computed(() => {
    if (!filters.grade_id) return []
    const grade = props.grades.find(g => g.id === Number(filters.grade_id))
    return grade?.sections || []
})

watch(
    () => props.students,
    (val) => { students.value = [...val] },
    { deep: true }
)

watch(() => filters.academic_year_id, () => {
    if (filters.grade_id && !filteredGrades.value.some(g => g.id === Number(filters.grade_id))) {
        filters.grade_id = ''
        filters.section_id = ''
    }
})

watch(() => filters.grade_id, () => {
    if (filters.section_id && !filteredSections.value.some(s => s.id === Number(filters.section_id))) {
        filters.section_id = ''
    }
})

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
    academic_year_id: '',
    grade_id: '',
    section_id: '',
    records: [],
})

function loadStudents() {
    if (!filters.academic_year_id || !filters.grade_id || !filters.section_id || !filters.attendance_date_bs) {
        errorMessage.value = 'Please select all filters before loading students.'
        return
    }
    loading.value = true
    errorMessage.value = ''
    successMessage.value = ''

    router.get(route('attendance.students.index'), filters, {
        preserveState: true,
        replace: true,
        onFinish: () => { loading.value = false },
    })
}

function setStudentStatus(studentId, status) {
    const student = students.value.find(s => s.id === studentId)
    if (student && !student.is_leave) {
        student.status = status
    }
}

function saveAttendance() {
    if (!filters.attendance_date_bs) return

    const records = students.value
        .filter(s => s.status !== null)
        .map(s => ({
            student_id: s.id,
            status: s.status,
            remarks: s.remarks || '',
        }))

    if (records.length === 0) {
        errorMessage.value = 'Please mark at least one student before saving.'
        return
    }

    errorMessage.value = ''
    form.attendance_date_bs = filters.attendance_date_bs
    form.academic_year_id = filters.academic_year_id
    form.grade_id = filters.grade_id
    form.section_id = filters.section_id
    form.records = records

    form.post(route('attendance.students.store'), {
        preserveScroll: true,
        onSuccess: () => {
            students.value.forEach(s => {
                if (s.status) s._saved = true
            })
        },
    })
}

const presentCount = computed(() => students.value.filter(s => s.status === 'P').length)
const absentCount = computed(() => students.value.filter(s => s.status === 'A').length)
const lateCount = computed(() => students.value.filter(s => s.status === 'L').length)
const halfDayCount = computed(() => students.value.filter(s => s.status === 'HD').length)
const leaveCount = computed(() => students.value.filter(s => s.status === 'LV').length)
const unmarkedCount = computed(() => students.value.filter(s => s.status === null).length)
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Student Attendance</h1>
                <p class="text-sm text-slate-500">Mark daily attendance for students by class</p>
            </div>

            <!-- FILTER -->
            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                    <!-- Academic Year -->
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
                        <select v-model="filters.academic_year_id" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="">Select Year</option>
                            <option v-for="year in academicYears" :key="year.id" :value="year.id">{{ year.name }}</option>
                        </select>
                    </div>

                    <!-- Grade -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Grade</label>
                        <select v-model="filters.grade_id" class="w-full rounded-lg border px-3 py-2 text-sm" :disabled="!filters.academic_year_id">
                            <option value="">Select Grade</option>
                            <option v-for="grade in filteredGrades" :key="grade.id" :value="grade.id">{{ grade.name }}</option>
                        </select>
                    </div>

                    <!-- Section -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Section</label>
                        <select v-model="filters.section_id" class="w-full rounded-lg border px-3 py-2 text-sm" :disabled="!filters.grade_id">
                            <option value="">Select Section</option>
                            <option v-for="section in filteredSections" :key="section.id" :value="section.id">{{ section.name }}</option>
                        </select>
                    </div>

                    <!-- Date -->
                    <div class="md:col-span-3">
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
                            @click="loadStudents"
                            :disabled="loading"
                            class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            <span v-if="loading">Loading...</span>
                            <span v-else>Load</span>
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
                        <span class="text-amber-600">— {{ pendingLeaves.map(l => l.student_name).join(', ') }}</span>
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
            <div v-if="students.length > 0" class="rounded-xl border bg-white overflow-hidden">

                <!-- SUMMARY BAR -->
                <div class="flex flex-wrap items-center gap-4 border-b bg-slate-50 px-4 py-3 text-sm">
                    <span class="font-medium text-slate-700">Total: {{ students.length }}</span>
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
                                <th class="px-4 py-3 text-left w-20">Roll No</th>
                                <th class="px-4 py-3 text-left">Student Name</th>
                                <th class="px-4 py-3 text-left w-28">Code</th>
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
                                v-for="(student, index) in students"
                                :key="student.id"
                                class="border-t hover:bg-slate-50"
                                :class="{ 'bg-blue-50/50': student.is_leave }"
                            >
                                <td class="px-4 py-3 text-slate-500">{{ index + 1 }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ student.roll_no || '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">
                                    {{ student.name }}
                                    <span v-if="student.is_leave" class="ml-2 inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700">
                                        Leave
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-500 text-xs">{{ student.student_code }}</td>
                                <td
                                    v-for="opt in statusOptions"
                                    :key="opt.value"
                                    class="px-2 py-3 text-center"
                                >
                                    <label
                                        class="mx-auto flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 text-xs font-bold transition-all"
                                        :class="[
                                            student.status === opt.value
                                                ? opt.color
                                                : 'border-gray-200 bg-white text-gray-400 hover:border-gray-300',
                                            student.is_leave ? 'cursor-not-allowed opacity-50' : ''
                                        ]"
                                        :title="student.is_leave ? 'Auto-marked: Approved Leave' : opt.label"
                                    >
                                        <input
                                            type="radio"
                                            :name="'status_' + student.id"
                                            :value="opt.value"
                                            :checked="student.status === opt.value"
                                            :disabled="student.is_leave"
                                            class="sr-only"
                                            @change="setStudentStatus(student.id, opt.value)"
                                        />
                                        {{ opt.label }}
                                    </label>
                                </td>
                                <td class="px-2 py-2">
                                    <input
                                        v-model="student.remarks"
                                        type="text"
                                        placeholder="Optional"
                                        :disabled="student.is_leave"
                                        class="w-full rounded border px-2 py-1 text-xs"
                                    />
                                </td>
                            </tr>

                            <tr v-if="students.length === 0">
                                <td colspan="10" class="py-10 text-center text-slate-500">
                                    No students found for this class.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- SAVE BUTTON -->
                <div class="flex justify-end border-t px-6 py-4">
                    <button
                        @click="saveAttendance"
                        :disabled="form.processing || unmarkedCount === students.length"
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
