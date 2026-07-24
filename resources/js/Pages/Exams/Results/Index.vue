<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  years: Array,
  grades: Array,
  sections: Array,
  schedules: Array,
  students: Array,
  resultsSummary: Array,
  selectedStudentInfo: Object,
  schedule: Object,
  filters: Object,
  pagination: Object,
  gradeBoundaries: Array,
})

const isPassing = (percentage) => {
  if (!props.gradeBoundaries?.length) return percentage >= 32
  const matching = props.gradeBoundaries.find(
    g => percentage >= g.min_percentage && percentage <= g.max_percentage
  )
  return matching ? matching.is_passing : false
}

const gradeBadgeClass = (percentage) => {
  if (!props.gradeBoundaries?.length) {
    if (percentage >= 80) return 'bg-green-100 text-green-700'
    if (percentage >= 60) return 'bg-blue-100 text-blue-700'
    if (percentage >= 32) return 'bg-yellow-100 text-yellow-700'
    return 'bg-red-100 text-red-700'
  }
  const matching = props.gradeBoundaries.find(
    g => percentage >= g.min_percentage && percentage <= g.max_percentage
  )
  if (!matching) return 'bg-red-100 text-red-700'
  return matching.is_passing ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
}

const rowClass = (r) => {
  if (r.has_absent) return 'bg-amber-50/30'
  return isPassing(r.percentage) ? 'bg-green-50/30' : 'bg-red-50/30'
}

const page = usePage()

const serverErrors = ref({})
watch(() => page.props.errors, (val) => {
  if (val && Object.keys(val).length) {
    serverErrors.value = { ...val }
  } else {
    serverErrors.value = {}
  }
}, { immediate: true })

function clearField(field) {
  if (serverErrors.value[field]) {
    delete serverErrors.value[field]
  }
}

const form = reactive({
  academic_year_id: props.filters?.academic_year_id || '',
  grade_id: props.filters?.grade_id || '',
  section_id: props.filters?.section_id || '',
  schedule_id: props.filters?.schedule_id || '',
  per_page: props.filters?.per_page || 50,
})

const filteredGrades = computed(() => {
  if (!form.academic_year_id) return props.grades
  return props.grades.filter(g =>
    g.academic_years?.some(ay => ay.id == form.academic_year_id)
  )
})

const filteredSections = computed(() => {
  if (!form.grade_id) return props.sections
  return props.sections.filter(s =>
    s.grades?.some(g => g.id == form.grade_id)
  )
})

const filteredSchedules = computed(() => {
  if (!form.academic_year_id || !form.grade_id) return []
  return props.schedules.filter(s =>
    s.academic_year_id == form.academic_year_id && s.grade_id == form.grade_id
  )
})

const loadingStudents = ref(false)

async function loadStudents(sectionId) {
  if (!sectionId || !form.academic_year_id || !form.grade_id || !form.schedule_id) {
    localStudents.value = []
    return
  }
  loadingStudents.value = true
  try {
    const res = await axios.get(route('exam.marks.enrollments'), {
      params: { academic_year_id: form.academic_year_id, grade_id: form.grade_id, section_id: sectionId },
    })
    localStudents.value = res.data.enrollments || []
  } catch { localStudents.value = [] }
  finally { loadingStudents.value = false }
}

watch(() => form.section_id, (newVal) => {
  localStudents.value = []
  selectedStudent.value = null
  studentSearch.value = ''
  loadStudents(newVal)
})

watch(() => form.schedule_id, (newVal) => {
  if (form.section_id) {
    selectedStudent.value = null
    studentSearch.value = ''
    loadStudents(form.section_id)
  }
})

function resetFilters() {
  router.get(route('exam.results.index'), {}, { preserveState: false, replace: true })
}

function applyFilters() {
  const params = {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    section_id: form.section_id,
    schedule_id: form.schedule_id,
    per_page: form.per_page,
  }
  if (selectedStudent.value) {
    params.student_id = selectedStudent.value.id
  }
  router.get(route('exam.results.index'), params, { preserveState: false })
}

function goToPage(url) {
  if (!url) return
  router.visit(url, { preserveState: true })
}

function viewStudent(studentId) {
  const params = {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    section_id: form.section_id,
    schedule_id: form.schedule_id,
  }
  if (selectedStudent.value) {
    params.student_id = selectedStudent.value.id
  }
  router.get(route('exam.results.student', [form.schedule_id, studentId]), params)
}

// ── Searchable student dropdown ──
const studentSearch = ref('')
const selectedStudent = ref(null)
const studentDropdownOpen = ref(false)
const studentHighlight = ref(-1)

const localStudents = ref(props.students || [])

watch(() => props.students, (val) => {
  localStudents.value = val || []
}, { immediate: true })

// Restore selected student from server after Apply
watch(() => props.selectedStudentInfo, (val) => {
  if (val) {
    selectedStudent.value = val
    studentSearch.value = val.name
  } else {
    selectedStudent.value = null
    studentSearch.value = ''
  }
}, { immediate: true })

const filteredStudents = computed(() => {
  let list = localStudents.value || []
  if (studentSearch.value.trim()) {
    const q = studentSearch.value.toLowerCase()
    list = list.filter(e =>
      e.name.toLowerCase().includes(q) ||
      e.student_code?.toLowerCase().includes(q)
    )
  }
  return list
})

function onStudentFocus() {
  if (!selectedStudent.value) studentDropdownOpen.value = true
}

function onStudentBlur() {
  setTimeout(() => { studentDropdownOpen.value = false }, 200)
}

function onStudentKeydown(e) {
  if (!studentDropdownOpen.value) return
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    studentHighlight.value = Math.min(studentHighlight.value + 1, filteredStudents.value.length - 1)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    studentHighlight.value = Math.max(studentHighlight.value - 1, -1)
  } else if (e.key === 'Enter') {
    e.preventDefault()
    if (studentHighlight.value >= 0 && filteredStudents.value[studentHighlight.value]) {
      pickStudent(filteredStudents.value[studentHighlight.value])
    }
  } else if (e.key === 'Escape') {
    studentDropdownOpen.value = false
  }
}

function pickStudent(s) {
  selectedStudent.value = s
  studentSearch.value = s.name
  studentDropdownOpen.value = false
}

function clearStudent() {
  selectedStudent.value = null
  studentSearch.value = ''
  studentDropdownOpen.value = false
  studentHighlight.value = -1
}

const hasResults = computed(() => props.resultsSummary?.length > 0)

function openPrint(studentId) {
  const url = route('exam.results.print', [form.schedule_id, studentId]) + '?auto_print=1'
  window.open(url, '_blank')
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6">

      <div>
        <h1 class="text-2xl font-bold text-slate-800">Exam Results</h1>
        <p class="text-sm text-slate-500">View student results for published exams</p>
      </div>

      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Academic Year</label>
            <select v-model="form.academic_year_id" @change="clearField('academic_year_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[form.academic_year_id ? 'text-slate-700 font-medium' : 'text-slate-400', serverErrors.academic_year_id ? 'border-red-400' : '']">
              <option value="" class="text-slate-400">Select Year</option>
              <option v-for="y in years" :key="y.id" :value="y.id" class="text-slate-700">{{ y.name }}</option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.academic_year_id" class="mt-1 text-xs text-red-500">{{ serverErrors.academic_year_id }}</p>
            </div>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Grade / Class</label>
            <select v-model="form.grade_id" :disabled="!form.academic_year_id" @change="clearField('grade_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[form.grade_id ? 'text-slate-700 font-medium' : 'text-slate-400', !form.academic_year_id ? 'bg-slate-50' : '', serverErrors.grade_id ? 'border-red-400' : '']">
              <option value="" class="text-slate-400">Select Grade</option>
              <option v-for="g in filteredGrades" :key="g.id" :value="g.id" class="text-slate-700">{{ g.name }}</option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.grade_id" class="mt-1 text-xs text-red-500">{{ serverErrors.grade_id }}</p>
            </div>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Section</label>
            <select v-model="form.section_id" :disabled="!form.grade_id" @change="clearField('section_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[form.section_id ? 'text-slate-700 font-medium' : 'text-slate-400', !form.grade_id ? 'bg-slate-50' : '', serverErrors.section_id ? 'border-red-400' : '']">
              <option value="" class="text-slate-400">Select Section</option>
              <option v-for="s in filteredSections" :key="s.id" :value="s.id" class="text-slate-700">{{ s.name }}</option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.section_id" class="mt-1 text-xs text-red-500">{{ serverErrors.section_id }}</p>
            </div>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Exam Schedule</label>
            <select v-model="form.schedule_id" :disabled="!filteredSchedules.length" @change="clearField('schedule_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[form.schedule_id ? 'text-slate-700 font-medium' : 'text-slate-400', !filteredSchedules.length ? 'bg-slate-50' : '', serverErrors.schedule_id ? 'border-red-400' : '']">
              <option value="" class="text-slate-400">Select Schedule</option>
              <option v-for="s in filteredSchedules" :key="s.id" :value="s.id" class="text-slate-700">
                {{ s.exam_type?.name }} ({{ s.academic_year?.name }})
              </option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.schedule_id" class="mt-1 text-xs text-red-500">{{ serverErrors.schedule_id }}</p>
            </div>
          </div>

          <div class="md:col-span-1">
            <label class="mb-1 block text-sm font-medium text-slate-500">Rows</label>
            <select v-model="form.per_page" class="w-full rounded-lg border px-2 py-2 text-sm text-slate-700">
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </div>

          <div class="md:col-span-4">
            <label class="block text-sm font-medium mb-1 text-slate-500">
              Student <span class="text-xs text-slate-400 font-normal">(optional — filter results)</span>
            </label>
            <div v-if="!selectedStudent" class="relative">
              <input v-model="studentSearch" type="text" placeholder="Search student by name or code..."
                class="w-full rounded-lg border px-3 py-2 text-sm"
                :class="[form.section_id && !loadingStudents ? 'border-slate-300' : 'bg-slate-50 text-slate-400']"
                :disabled="!form.section_id || loadingStudents" @focus="onStudentFocus" @blur="onStudentBlur"
                @keydown="onStudentKeydown" />

              <div v-if="studentDropdownOpen && filteredStudents.length"
                class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg max-h-48 overflow-y-auto">
                <div v-for="(s, i) in filteredStudents" :key="s.id" @mousedown.prevent="pickStudent(s)"
                  :class="['px-3 py-2 cursor-pointer text-sm border-b border-slate-50 last:border-0', i === studentHighlight ? 'bg-indigo-50 text-indigo-700' : 'hover:bg-slate-50']">
                  <p class="font-medium">{{ s.name }}</p>
                  <p class="text-xs text-slate-500">Code: {{ s.student_code }}</p>
                </div>
              </div>

              <div v-if="studentDropdownOpen && !filteredStudents.length && studentSearch"
                class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-lg">
                No students found
              </div>
            </div>

            <div v-else class="flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2">
              <i class="fa-solid fa-user-graduate text-indigo-500"></i>
              <span class="text-sm font-medium text-indigo-700">{{ selectedStudent.name }}</span>
              <span class="text-xs text-indigo-400">({{ selectedStudent.student_code }})</span>
              <button @click="clearStudent" class="ml-auto text-indigo-400 hover:text-red-500" title="Clear student filter">
                <i class="fa-solid fa-times"></i>
              </button>
            </div>
          </div>

          <div class="md:col-span-3 flex gap-2 items-end">
            <button @click="applyFilters"
              class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-white text-sm hover:bg-indigo-700">
              Apply
            </button>
            <button @click="resetFilters"
              class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">
              Reset
            </button>
          </div>

        </div>
      </div>

      <!-- Results Summary Table -->
      <div v-if="hasResults" class="rounded-xl border bg-white overflow-hidden">
        <div class="px-4 py-3 border-b bg-slate-50 flex items-center justify-between">
          <div>
            <h2 class="text-sm font-semibold text-slate-700">
              {{ schedule?.exam_type?.name }} — {{ schedule?.grade?.name }} ({{ schedule?.academic_year?.name }})
            </h2>
            <p class="text-xs text-slate-500">{{ resultsSummary.length }} student{{ resultsSummary.length !== 1 ? 's' : '' }}</p>
          </div>
          <div class="text-xs text-slate-400">
            <span class="rounded-full bg-green-100 px-2 py-0.5 text-green-700 font-medium">Pass</span>
            <span class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-red-700 font-medium">Fail</span>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-100">
              <tr>
                <th class="px-4 py-3 text-left">#</th>
                <th class="px-4 py-3 text-left">Student</th>
                <th class="px-4 py-3 text-left">Code</th>
                <th class="px-4 py-3 text-right">Total Obtained</th>
                <th class="px-4 py-3 text-right">Total Full</th>
                <th class="px-4 py-3 text-right">Percentage</th>
                <th class="px-4 py-3 text-center">Grade</th>
                <th class="px-4 py-3 text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(r, i) in resultsSummary" :key="r.student_id"
                class="border-t hover:bg-slate-50"
                :class="rowClass(r)">
                <td class="px-4 py-3 text-slate-500">{{ i + 1 }}</td>
                <td class="px-4 py-3 font-medium text-slate-800">{{ r.name }}</td>
                <td class="px-4 py-3 text-slate-500">{{ r.student_code }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ r.total_obtained }}</td>
                <td class="px-4 py-3 text-right text-slate-500">{{ r.total_full }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ r.percentage }}%</td>
                <td class="px-4 py-3 text-center">
                  <span v-if="r.has_absent" class="rounded-full px-2.5 py-0.5 text-xs font-semibold bg-amber-100 text-amber-700">
                    AB
                  </span>
                  <span v-else class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    :class="gradeBadgeClass(r.percentage)">
                    {{ r.grade }}
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-2">
                    <button @click="viewStudent(r.student_id)"
                      class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-blue-600 hover:bg-slate-200"
                      title="View full report card">
                      <i class="fas fa-eye mr-1"></i> 
                    </button>
                    <button @click="openPrint(r.student_id)"
                      class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-brown-900 hover:bg-slate-200"
                      title="Print report card">
                      <i class="fas fa-print"></i>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="pagination && pagination.last_page > 1"
          class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">
          <div class="text-sm text-gray-600">
            Showing <span class="font-medium">{{ pagination.from || 0 }}</span>
            to <span class="font-medium">{{ pagination.to || 0 }}</span>
            of <span class="font-medium">{{ pagination.total }}</span> results
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <template v-for="link in pagination.links" :key="link.label">
              <button v-if="link.url" @click="goToPage(link.url)" v-html="link.label"
                class="rounded-lg border px-2.5 py-1.5 text-xs transition"
                :class="link.active
                  ? 'border-indigo-600 bg-indigo-600 text-white'
                  : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" />
              <span v-else v-html="link.label"
                class="rounded-lg border border-gray-200 bg-gray-100 px-2.5 py-1.5 text-xs text-gray-400" />
            </template>
          </div>
        </div>
      </div>

    </div>
  </AuthenticatedLayout>
</template>
