<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed } from 'vue'

const props = defineProps({
    assignments: Object,
    grades: Array,
    sections: Array,
    academicYears: Array,
    filters: Object,
})

const search = ref(props.filters?.search || '')
const academicYearId = ref(props.filters?.academic_year_id || '')
const gradeId = ref(props.filters?.grade_id || '')
const sectionId = ref(props.filters?.section_id || '')
const perPage = ref(props.filters?.per_page || 10)

const reconciling = ref(false)

// Reconcile modal state
const showModal = ref(false)
const modalAcademicYearId = ref('')
const modalGradeId = ref('')
const modalSectionId = ref('')
const modalStudentSearch = ref('')
const modalStudentId = ref('')
const modalStudentName = ref('')
const modalStudents = ref([])
const modalStudentLoading = ref(false)
const modalStudentDropdownOpen = ref(false)

// Detail modal state
const detailItem = ref(null)
const showDetailModal = ref(false)

const openDetail = (item) => {
    detailItem.value = item
    showDetailModal.value = true
}

const filteredSections = computed(() => {
    if (!modalGradeId.value) return []
    const grade = props.grades.find(g => g.id == modalGradeId.value)
    return grade?.sections || []
})

const fetchStudents = () => {
    if (!modalAcademicYearId.value || !modalGradeId.value) {
        modalStudents.value = []
        return
    }
    modalStudentLoading.value = true
    const params = new URLSearchParams({
        academic_year_id: modalAcademicYearId.value,
        grade_id: modalGradeId.value,
    })
    if (modalSectionId.value) params.append('section_id', modalSectionId.value)
    fetch(`/fee/assignments/students?${params}`)
        .then(r => r.json())
        .then(data => { modalStudents.value = data; modalStudentLoading.value = false })
        .catch(() => { modalStudents.value = []; modalStudentLoading.value = false })
}

const filteredModalStudents = computed(() => {
    if (!modalStudentSearch.value) return modalStudents.value
    const q = modalStudentSearch.value.toLowerCase()
    return modalStudents.value.filter(s =>
        s.name.toLowerCase().includes(q) ||
        (s.student_code || '').toLowerCase().includes(q)
    )
})

const openReconcileModal = () => {
    modalAcademicYearId.value = academicYearId.value || ''
    modalGradeId.value = gradeId.value || ''
    modalSectionId.value = sectionId.value || ''
    modalStudentId.value = ''
    modalStudentSearch.value = ''
    modalStudentName.value = ''
    modalStudents.value = []
    showModal.value = true
}

const submitReconcile = () => {
    if (!modalGradeId.value || !modalAcademicYearId.value) return
    reconciling.value = true
    router.post(route('fee.assignments.reconcile'), {
        academic_year_id: modalAcademicYearId.value,
        grade_id: modalGradeId.value,
        section_id: modalSectionId.value || undefined,
        student_id: modalStudentId.value || undefined,
    }, {
        preserveScroll: true,
        onFinish: () => {
            reconciling.value = false
            showModal.value = false
        },
    })
}

const applyFilters = () => {
    router.get(route('fee.assignments.index'), {
        search: search.value,
        academic_year_id: academicYearId.value,
        grade_id: gradeId.value,
        section_id: sectionId.value,
        per_page: perPage.value,
    }, { preserveState: true, replace: true })
}

const resetFilters = () => {
    search.value = ''
    academicYearId.value = ''
    gradeId.value = ''
    sectionId.value = ''
    perPage.value = 10
    router.get(route('fee.assignments.index'), {}, { preserveState: true, replace: true })
}

const bsMonths = ['Baisakh', 'Jestha', 'Ashad', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra']
</script>

<template>
    <Head title="Fee Assignment" />
    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Fee Assignment</h1>
                    <p class="text-sm text-slate-500">Annual fee calculation snapshot per student</p>
                </div>
                <button @click="openReconcileModal"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    <i class="fa-solid fa-arrows-rotate mr-1"></i>
                    Reconcile
                </button>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Search</label>
                        <input v-model="search" type="text" placeholder="Student name or code..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @keyup.enter="applyFilters" />
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Academic Year</label>
                        <select v-model="academicYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Grade</label>
                        <select v-model="gradeId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Section</label>
                        <select v-model="sectionId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div class="lg:col-span-1">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Rows</label>
                        <select :value="perPage" @change="perPage = Number($event.target.value); applyFilters()" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2 lg:col-span-2">
                        <button @click="applyFilters" class="flex-1 rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">Apply</button>
                        <button @click="resetFilters" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Reset</button>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">S.N</th>
                                <th class="px-4 py-3 text-left">Student</th>
                                <th class="px-4 py-3 text-left">Code</th>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-left">Fee Type</th>
                                <th class="px-4 py-3 text-right">Original</th>
                                <th class="px-4 py-3 text-right">Discount</th>
                                <th class="px-4 py-3 text-right">Tax</th>
                                <th class="px-4 py-3 text-right">Final</th>
                                <th class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in assignments.data" :key="item.id" class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500">{{ ((assignments.current_page - 1) * assignments.per_page) + index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ item.student?.name || '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ item.student?.student_code || '-' }}</td>
                                <td class="px-4 py-3">{{ item.student?.academic_records?.[0]?.grade?.name || '-' }}</td>
                                <td class="px-4 py-3">{{ item.fee_type?.name || '-' }}</td>
                                <td class="px-4 py-3 text-right">Rs. {{ Number(item.original_amount).toLocaleString() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <span v-if="item.discount_percent > 0" class="text-green-600">{{ item.discount_percent }}%</span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span v-if="item.tax_amount > 0" class="text-orange-600">Rs. {{ Number(item.tax_amount).toLocaleString() }}</span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium">Rs. {{ Number(item.final_amount).toLocaleString() }}</td>
                                <td class="px-4 py-3 text-center">
                                    <button @click="openDetail(item)"
                                        class="rounded-lg p-2 text-indigo-600 hover:bg-indigo-50 transition-colors"
                                        title="View fee details">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!assignments.data?.length">
                                <td colspan="10" class="py-12 text-center text-slate-500">
                                    <p class="text-base font-medium">No fee assignments found.</p>
                                    <p class="mt-1 text-sm">Fee assignments are created automatically on student admission. Use "Reconcile" to fill any gaps.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="assignments?.last_page > 1" class="flex flex-col gap-4 border-t px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ assignments.from || 0 }}</span> to <span class="font-medium">{{ assignments.to || 0 }}</span> of <span class="font-medium">{{ assignments.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in assignments.links" :key="link.label">
                            <button v-if="link.url" @click="router.visit(link.url)" v-html="link.label"
                                class="rounded-lg border px-3 py-2 text-sm transition"
                                :class="link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" />
                            <span v-else v-html="link.label"
                                class="rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-400" />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reconcile Modal -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="showModal = false">
                <div class="w-full max-w-lg rounded-xl bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b px-6 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">Reconcile Fee Assignments</h2>
                        <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                    <div class="space-y-4 p-6">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Academic Year <span class="text-red-400">*</span></label>
                            <select v-model="modalAcademicYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— Select Year —</option>
                                <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Grade <span class="text-red-400">*</span></label>
                            <select v-model="modalGradeId" @change="modalSectionId = ''; modalStudents = []; modalStudentId = ''; modalStudentName = ''; modalStudentSearch = ''" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— Select Grade —</option>
                                <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Section</label>
                            <select v-model="modalSectionId" @change="modalStudents = []; modalStudentId = ''; modalStudentName = ''; modalStudentSearch = ''" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" :disabled="!modalGradeId">
                                <option value="">— All Sections —</option>
                                <option v-for="s in filteredSections" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Student (optional)</label>
                            <div class="relative">
                                <input v-model="modalStudentSearch" type="text" placeholder="Search student..."
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    @focus="fetchStudents(); modalStudentDropdownOpen = true"
                                    @blur="setTimeout(() => modalStudentDropdownOpen = false, 200)"
                                    @input="modalStudentId = ''; modalStudentName = ''" />
                                <button v-if="modalStudentId" @click="modalStudentId = ''; modalStudentName = ''; modalStudentSearch = ''" type="button"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500">
                                    <i class="fa-solid fa-times"></i>
                                </button>
                                <div v-if="modalStudentDropdownOpen && filteredModalStudents.length"
                                    class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg max-h-48 overflow-y-auto">
                                    <div v-for="s in filteredModalStudents" :key="s.id"
                                        @mousedown.prevent="modalStudentId = s.id; modalStudentName = s.name; modalStudentSearch = s.name + ' (' + s.student_code + ')'; modalStudentDropdownOpen = false"
                                        class="flex items-center gap-3 px-3 py-2 cursor-pointer text-sm hover:bg-indigo-50">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-600">
                                            {{ s.name?.charAt(0) }}
                                        </div>
                                        <div>
                                            <p class="font-medium">{{ s.name }}</p>
                                            <p class="text-xs text-slate-500">{{ s.student_code }}</p>
                                        </div>
                                    </div>
                                </div>
                                <p v-if="modalStudentId" class="mt-1 text-xs text-indigo-600">
                                    <i class="fa-solid fa-check-circle mr-1"></i> Selected: {{ modalStudentName }}
                                </p>
                            </div>
                            <p class="mt-1 text-xs text-slate-400">Leave empty to reconcile all students in the selected grade.</p>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-amber-50 px-4 py-3 text-xs text-amber-700">
                            <i class="fa-solid fa-info-circle"></i>
                            <span>This will create fee assignments for any fee types that are missing for the selected students.</span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t px-6 py-4">
                        <button @click="showModal = false" type="button"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                            Cancel
                        </button>
                        <button @click="submitReconcile" :disabled="reconciling || !modalAcademicYearId || !modalGradeId"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i>
                            {{ reconciling ? 'Generating...' : 'Generate Assignments' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Detail Modal -->
        <Teleport to="body">
            <div v-if="showDetailModal && detailItem" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="showDetailModal = false">
                <div class="w-full max-w-2xl rounded-xl bg-white shadow-xl max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b px-6 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">Fee Detail</h2>
                        <button @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                    <div class="p-6 space-y-6">
                        <!-- Student Info -->
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="text-slate-500">Student:</span>
                                <p class="font-medium text-slate-800">{{ detailItem.student?.name }}</p>
                            </div>
                            <div>
                                <span class="text-slate-500">Code:</span>
                                <p class="font-medium text-slate-800">{{ detailItem.student?.student_code }}</p>
                            </div>
                            <div>
                                <span class="text-slate-500">Grade / Section:</span>
                                <p class="font-medium text-slate-800">{{ detailItem.student?.academic_records?.[0]?.grade?.name }} {{ detailItem.student?.academic_records?.[0]?.section?.name }}</p>
                            </div>
                            <div>
                                <span class="text-slate-500">Fee Type:</span>
                                <p class="font-medium text-slate-800">{{ detailItem.fee_type?.name }}</p>
                            </div>
                        </div>

                        <!-- Fee Calculation Breakdown -->
                        <div class="rounded-lg border bg-slate-50 p-4">
                            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">Fee Calculation</h3>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-slate-600">Original Amount</span>
                                    <span class="font-medium">Rs. {{ Number(detailItem.original_amount).toLocaleString() }}</span>
                                </div>
                                <div v-if="detailItem.discount_percent > 0" class="flex justify-between text-green-700">
                                    <span>Discount ({{ detailItem.discount_percent }}%)</span>
                                    <span class="font-medium">- Rs. {{ Number(detailItem.discount_amount).toLocaleString() }}</span>
                                </div>
                                <div v-if="detailItem.tax_percent > 0" class="flex justify-between text-orange-700">
                                    <span>Tax ({{ detailItem.tax_percent }}%)</span>
                                    <span class="font-medium">+ Rs. {{ Number(detailItem.tax_amount).toLocaleString() }}</span>
                                </div>
                                <hr class="border-slate-300" />
                                <div class="flex justify-between text-base font-bold text-slate-800">
                                    <span>Annual Final Amount</span>
                                    <span>Rs. {{ Number(detailItem.final_amount).toLocaleString() }}</span>
                                </div>
                                <div class="flex justify-between text-xs text-slate-500">
                                    <span>Refundable</span>
                                    <span>{{ detailItem.refundable ? 'Yes' : 'No' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Month-by-Month Breakdown -->
                        <div v-if="detailItem.due_items?.length" class="rounded-lg border p-4">
                            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">Monthly Breakdown ({{ detailItem.due_items.length }} months)</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b text-left text-xs text-slate-500">
                                            <th class="pb-2 font-medium">Month</th>
                                            <th class="pb-2 text-right font-medium">Amount</th>
                                            <th class="pb-2 text-right font-medium">Paid</th>
                                            <th class="pb-2 text-right font-medium">Discount</th>
                                            <th class="pb-2 text-right font-medium">Balance</th>
                                            <th class="pb-2 text-center font-medium">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="di in detailItem.due_items" :key="di.id" class="border-b last:border-0">
                                            <td class="py-2 text-slate-800">{{ bsMonths[di.billing_month - 1] || '?' }} {{ di.billing_year }}</td>
                                            <td class="py-2 text-right">Rs. {{ Number(di.amount).toLocaleString() }}</td>
                                            <td class="py-2 text-right text-green-700">Rs. {{ Number(di.paid_amount).toLocaleString() }}</td>
                                            <td class="py-2 text-right text-amber-700">Rs. {{ Number(di.discount_amount || 0).toLocaleString() }}</td>
                                            <td class="py-2 text-right font-medium" :class="(di.amount - di.paid_amount - (di.discount_amount || 0)) > 0 ? 'text-red-600' : 'text-green-600'">
                                                Rs. {{ Math.max(0, Number(di.amount) - Number(di.paid_amount) - Number(di.discount_amount || 0)).toLocaleString() }}
                                            </td>
                                            <td class="py-2 text-center">
                                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                                    :class="{
                                                        'bg-green-100 text-green-700': di.status === 'paid',
                                                        'bg-yellow-100 text-yellow-700': di.status === 'pending',
                                                        'bg-blue-100 text-blue-700': di.status === 'partial',
                                                        'bg-gray-100 text-gray-600': di.status === 'waived'
                                                    }">
                                                    {{ di.status }}
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <p v-else class="text-sm text-slate-400">No monthly breakdown available.</p>
                    </div>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>
