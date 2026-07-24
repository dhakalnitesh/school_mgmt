<script setup>
import { ref, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

import CreateModal from './CreateModal.vue'
import CloseModal from './CloseModal.vue'
import SwitchStationModal from './SwitchStationModal.vue'

const props = defineProps({
    students: Object,
    services: Array,
    plans: Array,
    routes: Array,
    stations: Array,
    academicYears: Array,
    grades: Array,
    filters: Object,
})

const page = usePage()
const successMessage = ref(page.props.flash?.success)
setTimeout(() => successMessage.value = null, 5000)

const search = ref(props.filters?.search || '')
const academicYearId = ref(props.filters?.academic_year_id || '')
const gradeId = ref(props.filters?.grade_id || '')
const sectionId = ref(props.filters?.section_id || '')
const serviceId = ref(props.filters?.fee_service_id || '')
const perPage = ref(props.filters?.per_page || 10)
const loading = ref(false)
const expandedId = ref(null)

const selectedStudent = ref(null)
const showCreate = ref(false)
const showClose = ref(false)
const switchEnrollment = ref(null)
const showSwitch = ref(false)

const filteredGrades = computed(() => {
    if (!academicYearId.value) return props.grades
    return props.grades.filter(g =>
        g.academic_years?.some(ay => ay.id === Number(academicYearId.value))
    )
})

const filteredSections = computed(() => {
    if (!gradeId.value) return []
    const grade = props.grades.find(g => g.id === Number(gradeId.value))
    return grade?.sections || []
})

watch(academicYearId, () => {
    if (gradeId.value && !filteredGrades.value.some(g => g.id === Number(gradeId.value))) {
        gradeId.value = ''
        sectionId.value = ''
    }
})

watch(gradeId, () => {
    if (sectionId.value && !filteredSections.value.some(s => s.id === Number(sectionId.value))) {
        sectionId.value = ''
    }
})

const paginationLinks = computed(() => props.students?.links || [])

const applyFilters = () => {
    loading.value = true
    router.get(route('fee.service-enrollments'), {
        search: search.value,
        academic_year_id: academicYearId.value,
        grade_id: gradeId.value,
        section_id: sectionId.value,
        fee_service_id: serviceId.value,
        per_page: perPage.value,
    }, { preserveState: true, replace: true, onFinish: () => { loading.value = false } })
}

const resetFilters = () => {
    search.value = ''
    academicYearId.value = ''
    gradeId.value = ''
    sectionId.value = ''
    serviceId.value = ''
    perPage.value = 10
    applyFilters()
}

const goToPage = (url) => {
    if (!url) return
    loading.value = true
    router.visit(url, { preserveState: true, onFinish: () => { loading.value = false } })
}
// console.log(props.students.student_service_enrollments );
const activeEnrollments = (student) => {
    return (student.student_service_enrollments || []).filter(e => e.status === 'active')
}

const toggleExpand = (studentId) => {
    expandedId.value = expandedId.value === studentId ? null : studentId
}

const openEnroll = (student) => {
    selectedStudent.value = student
    showCreate.value = true
}

const openClose = (student) => {
    selectedStudent.value = student
    showClose.value = true
}

const openSwitch = (enrollment) => {
    switchEnrollment.value = enrollment
    showSwitch.value = true
}

const statusBadge = (status) => {
    if (status === 'active') return { class: 'bg-green-50 text-green-700 ring-green-600/20', label: 'Active' }
    return { class: 'bg-gray-50 text-gray-600 ring-gray-500/10', label: 'Closed' }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Service Enrollments</h1>
                    <p class="text-sm text-slate-500">Manage optional service enrollments for all students</p>
                </div>
            </div>

            <div v-if="successMessage"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ successMessage }}
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <input v-model="search" type="text" placeholder="Student name or code..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                            @keyup.enter="applyFilters" />
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
                        <select v-model="academicYearId"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All</option>
                            <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Grade</label>
                        <select v-model="gradeId"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All</option>
                            <option v-for="g in filteredGrades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Section</label>
                        <select v-model="sectionId"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All</option>
                            <option v-for="s in filteredSections" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Service</label>
                        <select v-model="serviceId"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All</option>
                            <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>

                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
                        <select v-model="perPage"
                            class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm outline-none focus:border-indigo-500">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2 md:col-span-2">
                        <button @click="applyFilters"
                            class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">Apply</button>
                        <button @click="resetFilters"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Reset</button>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">S.N</th>
                                <th class="px-4 py-3 text-left">Student Name</th>
                                <th class="px-4 py-3 text-left">Code</th>
                                <th class="px-4 py-3 text-left">Roll</th>
                                <th class="px-4 py-3 text-left">Services Summary</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="(student, index) in students.data" :key="student.id">
                                <tr class="border-t hover:bg-slate-50">
                                    <td class="px-4 py-3 text-slate-500">
                                        {{ ((students.current_page - 1) * students.per_page) + index + 1 }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ student.name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ student.student_code }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ student.academic_records?.[0]?.roll_no ||
                                        '—' }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1.5">
                                            <template v-if="(student.student_service_enrollments || []).length > 0">
                                                <span v-for="e in student.student_service_enrollments" :key="e.id"
                                                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                                                    :class="statusBadge(e.status).class">
                                                    {{ e.fee_service?.name || '—' }}
                                                </span>
                                            </template>
                                            <span v-else class="text-xs text-slate-400">—</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-1.5">
                                            <button @click="openEnroll(student)"
                                                class="rounded-lg border border-indigo-300 px-2.5 py-1.5 text-xs text-indigo-700 hover:bg-indigo-100"
                                                title="Enroll">
                                                <i class="fa-solid fa-plus"></i>
                                            </button>
                                            <button v-if="activeEnrollments(student).length > 0"
                                                @click="openClose(student)"
                                                class="rounded-lg border border-red-300 px-2.5 py-1.5 text-xs text-red-700 hover:bg-red-100"
                                                title="Close">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                            <button @click="toggleExpand(student.id)"
                                                class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-600 hover:bg-slate-100"
                                                :title="expandedId === student.id ? 'Collapse' : 'View all'">
                                                <i class="fa-solid"
                                                    :class="expandedId === student.id ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="expandedId === student.id" class="bg-slate-50">
                                    <td colspan="6" class="px-4 py-4">
                                        <div class="space-y-2">
                                            <p class="text-xs font-semibold uppercase text-slate-500">Enrollment
                                                Timeline</p>
                                                    <table class="w-full text-xs">
                                                        <thead>
                                                            <tr class="border-b text-left text-slate-500">
                                                                <th class="px-3 py-1.5 font-medium">#</th>
                                                                <th class="px-3 py-1.5 font-medium">Service</th>
                                                                <th class="px-3 py-1.5 font-medium">Plan</th>
                                                                <th class="px-3 py-1.5 font-medium">Rate</th>

                                                                <th class="px-3 py-1.5 font-medium">Period (BS)</th>
                                                                <th class="px-3 py-1.5 font-medium">Status</th>
                                                                <th class="px-3 py-1.5 font-medium">Closed By</th>
                                                                <th class="px-3 py-1.5 font-medium text-right">Actions</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr v-for="(e, ei) in (student.student_service_enrollments || [])"
                                                                :key="e.id" class="border-b border-dashed last:border-0">
                                                                <td class="px-3 py-1.5 text-slate-500">{{ ei + 1 }}</td>
                                                                <td class="px-3 py-1.5 font-medium text-slate-700">{{
                                                                    e.fee_service?.name || '—' }}</td>
                                                                <td class="px-3 py-1.5 text-slate-600">{{ e.fee_plan?.name ||
                                                                    '—' }}</td>
                                                                       <td class="px-3 py-1.5 text-slate-600">{{ e.fee_plan?.amount ||
                                                                    '—' }}</td>
                                                                <td class="px-3 py-1.5 font-mono text-slate-600">
{{ e.effective_from_bs }} → {{ e.effective_to_bs ||
                                                                     '—' }}
                                                                </td>
                                                                <td class="px-3 py-1.5">
                                                                    <span
                                                                        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                                                        :class="statusBadge(e.status).class">
                                                                        {{ statusBadge(e.status).label }}
                                                                    </span>
                                                                </td>
                                                                <td class="px-3 py-1.5 text-slate-600">{{ e.closed_by?.name ||
                                                                    '—' }}</td>
                                                                <td class="px-3 py-1.5 text-right">
                                                                    <button v-if="e.fee_service?.code === 'TRANSPORT' && e.status === 'active'"
                                                                        @click="openSwitch(e)"
                                                                        class="rounded border border-indigo-300 px-2 py-1 text-[11px] text-indigo-700 hover:bg-indigo-100">
                                                                        <i class="fa-solid fa-arrows-rotate mr-0.5"></i>
                                                                        Switch
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                            <tr v-if="!(student.student_service_enrollments || []).length">
                                                                <td colspan="8" class="px-3 py-4 text-center text-slate-400">No
                                                                    enrollments</td>
                                                            </tr>
                                                        </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr v-if="!students.data?.length">
                                <td colspan="6" class="py-10 text-center text-slate-500">No students found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    class="flex flex-col gap-4 border-t border-gray-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ students.from || 0 }}</span>
                        to <span class="font-medium">{{ students.to || 0 }}</span>
                        of <span class="font-medium">{{ students.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in paginationLinks" :key="link.label">
                            <button v-if="link.url" @click="goToPage(link.url)" v-html="link.label"
                                class="rounded-lg border px-2.5 py-1.5 text-xs transition"
                                :class="link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" />
                            <span v-else v-html="link.label"
                                class="rounded-lg border border-gray-200 bg-gray-100 px-2.5 py-1.5 text-xs text-gray-400" />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <CreateModal :show="showCreate" :services="services" :plans="plans" :routes="routes" :stations="stations"
            :academic-years="academicYears" :grades="grades" :student="selectedStudent" @close="showCreate = false"
            @success="showCreate = false" />

        <CloseModal :show="showClose" :student="selectedStudent ?? {}"
            :active-enrollments="selectedStudent ? activeEnrollments(selectedStudent) : []"
            @close="showClose = false" @success="showClose = false" />

        <SwitchStationModal :show="showSwitch" :enrollment="switchEnrollment" :routes="routes" :stations="stations" :plans="plans"
            @close="showSwitch = false" @success="showSwitch = false" />
    </AuthenticatedLayout>
</template>
