<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  years: Array,
  grades: Array,
  sections: Array,
  schedules: Array,
  schedule: Object,
  scheduleSubjects: Array,
  enrollments: Array,
  studentMarks: Array,
  selectedStudentInfo: Object,
  filters: Object,
})

const page = usePage()
const saving = ref(false)
const showSuccess = ref(false)

watch(
  () => page.props.flash?.success,
  (msg) => {
    if (msg) { showSuccess.value = true; setTimeout(() => { showSuccess.value = false }, 5000) }
  },
  { immediate: true }
)

// Server-side validation errors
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

// ── Form ──
const form = reactive({
  academic_year_id: props.filters?.academic_year_id || '',
  grade_id: props.filters?.grade_id || '',
  section_id: props.filters?.section_id || '',
  schedule_id: props.filters?.schedule_id || '',
})

// ── Student searchable dropdown ──
const studentSearch = ref('')
const selectedStudent = ref(null)
const studentDropdownOpen = ref(false)
const studentHighlight = ref(-1)
const loadingEnrollments = ref(false)

const localEnrollments = ref(props.enrollments || [])

const filteredStudents = computed(() => {
  let list = localEnrollments.value || []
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
  const list = filteredStudents.value
  if (!list.length) return
  if (e.key === 'ArrowDown') { e.preventDefault(); studentHighlight.value = Math.min(studentHighlight.value + 1, list.length - 1) }
  else if (e.key === 'ArrowUp') { e.preventDefault(); studentHighlight.value = Math.max(studentHighlight.value - 1, -1) }
  else if (e.key === 'Enter' && studentHighlight.value >= 0) { e.preventDefault(); pickStudent(list[studentHighlight.value]) }
  else if (e.key === 'Escape') { studentDropdownOpen.value = false }
}
watch(studentSearch, () => { studentHighlight.value = -1; if (studentSearch.value) studentDropdownOpen.value = true })

function pickStudent(s) {
  selectedStudent.value = s
  studentSearch.value = s.name + ' (' + s.student_code + ')'
  studentDropdownOpen.value = false
  clearField('student_id')
}
function clearStudent() {
  selectedStudent.value = null
  studentSearch.value = ''
  studentDropdownOpen.value = false
}

// ── Subject searchable dropdown ──
const subjectSearch = ref('')
const selectedSubject = ref(null)
const subjectDropdownOpen = ref(false)
const subjectHighlight = ref(-1)
const loadingSubjects = ref(false)

const localSubjects = ref(props.scheduleSubjects || [])

const filteredSubjects = computed(() => {
  let list = localSubjects.value || []
  if (subjectSearch.value.trim()) {
    const q = subjectSearch.value.toLowerCase()
    list = list.filter(s => s.subject_name?.toLowerCase().includes(q))
  }
  return list
})

function onSubjectFocus() {
  if (!selectedSubject.value && localSubjects.value.length) subjectDropdownOpen.value = true
}
function onSubjectBlur() {
  setTimeout(() => { subjectDropdownOpen.value = false }, 200)
}
function onSubjectKeydown(e) {
  const list = filteredSubjects.value
  if (!list.length) return
  if (e.key === 'ArrowDown') { e.preventDefault(); subjectHighlight.value = Math.min(subjectHighlight.value + 1, list.length - 1) }
  else if (e.key === 'ArrowUp') { e.preventDefault(); subjectHighlight.value = Math.max(subjectHighlight.value - 1, -1) }
  else if (e.key === 'Enter' && subjectHighlight.value >= 0) { e.preventDefault(); pickSubject(list[subjectHighlight.value]) }
  else if (e.key === 'Escape') { subjectDropdownOpen.value = false }
}
watch(subjectSearch, () => { subjectHighlight.value = -1; if (subjectSearch.value) subjectDropdownOpen.value = true })

function pickSubject(s) {
  selectedSubject.value = s
  subjectSearch.value = s.subject_name
  subjectDropdownOpen.value = false
}
function clearSubject() {
  selectedSubject.value = null
  subjectSearch.value = ''
  subjectDropdownOpen.value = false
}

// ── Computed: cascading filter options ──
const availableGrades = computed(() => {
  if (!form.academic_year_id) return []
  return props.grades.filter(g =>
    g.academic_years?.some(ay => ay.id == form.academic_year_id)
  )
})

const availableSections = computed(() => {
  if (!form.grade_id) return []
  return props.sections.filter(s =>
    s.grades?.some(g => g.id == form.grade_id)
  )
})

const availableSchedules = computed(() => {
  let list = props.schedules
  if (form.academic_year_id) list = list.filter(s => s.academic_year_id == form.academic_year_id)
  if (form.grade_id) list = list.filter(s => s.grade_id == form.grade_id)
  return list
})

const selectedScheduleInfo = computed(() =>
  props.schedules.find(s => s.id == form.schedule_id)
)

// ── Marks data ──
const marksData = ref([])

// ── Watchers: cascading resets + data loading ──
watch(() => form.academic_year_id, (newVal, oldVal) => {
  if (newVal == oldVal) return
  form.grade_id = ''
  form.section_id = ''
  form.schedule_id = ''
  clearStudent()
  clearSubject()
  marksData.value = []
  marksErrors.value = []
})

watch(() => form.grade_id, (newVal, oldVal) => {
  if (newVal == oldVal) return
  form.section_id = ''
  form.schedule_id = ''
  clearStudent()
  clearSubject()
  marksData.value = []
  marksErrors.value = []
})

watch(() => form.section_id, async (newVal, oldVal) => {
  if (newVal == oldVal) return
  clearStudent()
  marksData.value = []
  marksErrors.value = []
  if (!newVal || !form.academic_year_id || !form.grade_id) return
  loadingEnrollments.value = true
  try {
    const res = await axios.get(route('exam.marks.enrollments'), {
      params: { academic_year_id: form.academic_year_id, grade_id: form.grade_id, section_id: newVal },
    })
    localEnrollments.value = res.data.enrollments || []
  } catch { localEnrollments.value = [] }
  finally { loadingEnrollments.value = false }
})

watch(() => form.schedule_id, async (newVal, oldVal) => {
  if (newVal == oldVal) return
  clearSubject()
  if (!newVal) { localSubjects.value = []; return }
  loadingSubjects.value = true
  try {
    const res = await axios.get(route('exam.marks.subjects', { schedule: newVal }))
    localSubjects.value = res.data.subjects || []
  } catch { localSubjects.value = [] }
  finally { loadingSubjects.value = false }
})

// ── On mount: restore student + marks from page reload (after Apply or Save) ──
onMounted(() => {
  if (props.selectedStudentInfo) {
    selectedStudent.value = props.selectedStudentInfo
    studentSearch.value = props.selectedStudentInfo.name + ' (' + props.selectedStudentInfo.student_code + ')'
    marksData.value = props.studentMarks || []
  }
  if (props.enrollments.length) {
    localEnrollments.value = props.enrollments
  }
  if (props.scheduleSubjects.length) {
    localSubjects.value = props.scheduleSubjects
  }
})

const marksErrors = ref([])
function validateMarks() {
  let valid = true
  marksErrors.value = marksData.value.map(() => ({
    marks_obtained_th: '',
    marks_obtained_pr: '',
  }))
  marksData.value.forEach((row, i) => {

    if (row.is_absent) return
    if (row.marks_obtained_th !== null && row.marks_obtained_th !== '') {
      const th = Number(row.marks_obtained_th)
      if (th > row.full_marks_th) {
        marksErrors.value[i].marks_obtained_th = `Cannot exceed ${row.full_marks_th}`
        valid = false
      }
    }

    if (row.full_marks_pr && row.marks_obtained_pr !== null && row.marks_obtained_pr !== '') {
      const pr = Number(row.marks_obtained_pr)
      if (pr > row.full_marks_pr) {
        marksErrors.value[i].marks_obtained_pr = `Cannot exceed ${row.full_marks_pr}`
        valid = false
      }
    }
  })

  return valid
}

// ── Apply ──
function applyFilters() {
  router.get(route('exam.marks.index'), {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    section_id: form.section_id,
    student_id: selectedStudent.value?.id || '',
    schedule_id: form.schedule_id,
    subject_id: selectedSubject.value?.subject_id || '',
  }, {
    preserveScroll: true,
    preserveState: false,
    replace: true,
  })
}

// ── Reset ──
function resetFilters() {
  form.academic_year_id = ''
  form.grade_id = ''
  form.section_id = ''
  form.schedule_id = ''
  clearStudent()
  clearSubject()
  localEnrollments.value = []
  localSubjects.value = []
  marksData.value = []
  marksErrors.value = []
  router.get(route('exam.marks.index'), {}, {
    preserveScroll: true,
    preserveState: false,
    replace: true,
  })
}

// ── Save marks ──
function saveMarks() {
  if (!selectedStudent.value) return
  if (!validateMarks()) return
  saving.value = true
  router.post(route('exam.marks.store'), {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    section_id: form.section_id,
    exam_schedule_id: form.schedule_id,
    student_id: selectedStudent.value.id,
    marks: marksData.value,
  }, {
    preserveScroll: true,
    onFinish: () => { saving.value = false },
  })
}

// ── Reset only marks/remarks (client-side, no reload) ──
function resetMarksForm() {
  marksData.value.forEach(row => {
    row.marks_obtained_th = null
    row.marks_obtained_pr = null
    row.is_absent = false
    row.remarks = ''
  })
  marksErrors.value = []
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6 relative">

      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">Marks Entry</h1>
          <p class="text-sm text-slate-500">Select academic year, grade, section and student to enter marks</p>
        </div>
      </div>

      <!-- ── Filters ── -->
      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Academic Year</label>
            <select v-model="form.academic_year_id" @change="clearField('academic_year_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[
                form.academic_year_id ? 'text-slate-700 font-medium' : 'text-slate-400',
                serverErrors.academic_year_id ? 'border-red-400' : ''
              ]">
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
              :class="[
                form.grade_id ? 'text-slate-700 font-medium' : 'text-slate-400',
                serverErrors.grade_id ? 'border-red-400' : ''
              ]">
              <option value="" class="text-slate-400">Select Grade</option>
              <option v-for="g in availableGrades" :key="g.id" :value="g.id" class="text-slate-700">{{ g.name }}
              </option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.grade_id" class="mt-1 text-xs text-red-500">{{ serverErrors.grade_id }}</p>
            </div>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Section</label>
            <select v-model="form.section_id" :disabled="!form.grade_id" @change="clearField('section_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[
                form.section_id ? 'text-slate-700 font-medium' : 'text-slate-400',
                serverErrors.section_id ? 'border-red-400' : ''
              ]">
              <option value="" class="text-slate-400">Select Section</option>
              <option v-for="sec in availableSections" :key="sec.id" :value="sec.id" class="text-slate-700">{{ sec.name
                }}</option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.section_id" class="mt-1 text-xs text-red-500">{{ serverErrors.section_id }}</p>
            </div>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Exam Schedule</label>
            <select v-model="form.schedule_id" :disabled="!form.grade_id" @change="clearField('schedule_id')"
              class="w-full border rounded-lg px-3 py-2 text-sm"
              :class="[
                form.schedule_id ? 'text-slate-700 font-medium' : 'text-slate-400',
                serverErrors.schedule_id ? 'border-red-400' : ''
              ]">
              <option value="" class="text-slate-400">Select Schedule</option>
              <option v-for="s in availableSchedules" :key="s.id" :value="s.id" class="text-slate-700">
                {{ s.exam_type?.name }} ({{ s.academic_year?.name }})
              </option>
            </select>
            <div class="h-5 overflow-hidden">
              <p v-if="serverErrors.schedule_id" class="mt-1 text-xs text-red-500">{{ serverErrors.schedule_id }}</p>
            </div>
          </div>

        </div>

        <hr class="my-4 border-slate-200" />

        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end mb-3">

          <div class="md:col-span-5">
            <label class="block text-sm font-medium mb-1 text-slate-500">Student</label>
            <div v-if="!selectedStudent" class="relative">
              <input v-model="studentSearch" type="text" placeholder="Search by name or code..."
                class="w-full rounded-lg border px-3 py-2 text-sm"
                :class="[form.section_id ? 'border-slate-300' : 'bg-slate-50 text-slate-400', loadingEnrollments ? 'bg-slate-50' : '']"
                :disabled="!form.section_id || loadingEnrollments" @focus="onStudentFocus" @blur="onStudentBlur"
                @keydown="onStudentKeydown" />

              <div v-if="studentDropdownOpen && filteredStudents.length"
                class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg max-h-48 overflow-y-auto">
                <div v-for="(s, i) in filteredStudents" :key="s.id" @mousedown.prevent="pickStudent(s)" :class="['flex items-center gap-3 px-3 py-2.5 cursor-pointer text-sm border-b border-slate-50 last:border-0',
                  i === studentHighlight ? 'bg-indigo-50 text-indigo-700' : 'hover:bg-slate-50']">
                  <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-600">
                    {{ s.name?.charAt(0) }}
                  </div>
                  <div>
                    <p class="font-medium">{{ s.name }}</p>
                    <p class="text-xs text-slate-500">{{ s.student_code }} — Roll {{ s.roll_no }}</p>
                  </div>
                </div>
              </div>

              <div v-if="studentDropdownOpen && !filteredStudents.length && studentSearch"
                class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-lg">
                No students found
              </div>
            </div>

            <div v-else class="flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2">
              <i class="fa-solid fa-check-circle text-indigo-500"></i>
              <span class="text-sm font-medium text-indigo-700">{{ selectedStudent.name }}</span>
              <span class="text-xs text-indigo-400">({{ selectedStudent.student_code }})</span>
              <button @click="clearStudent" class="ml-auto text-indigo-400 hover:text-red-500" title="Change student">
                <i class="fa-solid fa-times"></i>
              </button>
            </div>
            <p v-if="serverErrors.student_id" class="mt-1 text-xs text-red-500">{{ serverErrors.student_id }}</p>
          </div>

          <div class="md:col-span-4">
            <label class="block text-sm font-medium mb-1 text-slate-500">
              Subject <span class="text-xs text-slate-400 font-normal">(optional — loads all if empty)</span>
            </label>
            <div v-if="!selectedSubject" class="relative">
              <input v-model="subjectSearch" type="text" placeholder="Search subject..."
                class="w-full rounded-lg border px-3 py-2 text-sm"
                :class="[form.schedule_id ? 'border-slate-300' : 'bg-slate-50 text-slate-400', loadingSubjects ? 'bg-slate-50' : '']"
                :disabled="!form.schedule_id || loadingSubjects" @focus="onSubjectFocus" @blur="onSubjectBlur"
                @keydown="onSubjectKeydown" />

              <div v-if="subjectDropdownOpen && filteredSubjects.length"
                class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg max-h-48 overflow-y-auto">
                <div v-for="(s, i) in filteredSubjects" :key="s.subject_id" @mousedown.prevent="pickSubject(s)" :class="['px-3 py-2 cursor-pointer text-sm border-b border-slate-50 last:border-0',
                  i === subjectHighlight ? 'bg-indigo-50 text-indigo-700' : 'hover:bg-slate-50']">
                  <p class="font-medium">{{ s.subject_name }}</p>
                  <p class="text-xs text-slate-500">FM: {{ s.full_marks_th }}{{ s.full_marks_pr ? ' / PR: ' +
                    s.full_marks_pr : '' }}</p>
                </div>
              </div>

              <div v-if="subjectDropdownOpen && !filteredSubjects.length && subjectSearch"
                class="absolute z-10 mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-500 shadow-lg">
                No subjects found
              </div>
            </div>

            <div v-else class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
              <i class="fa-solid fa-filter text-amber-500"></i>
              <span class="text-sm font-medium text-amber-700">{{ selectedSubject.subject_name }}</span>
              <span class="text-xs text-amber-500">only</span>
              <button @click="clearSubject" class="ml-auto text-amber-400 hover:text-red-500"
                title="Clear subject filter">
                <i class="fa-solid fa-times"></i>
              </button>
            </div>
          </div>

          <div class="md:col-span-3 flex gap-2">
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

      <!-- ── Marks Table ── -->
      <div v-if="marksData.length" class="rounded-xl border bg-white overflow-x-auto">

        <transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-2"
          enter-to-class="opacity-100 translate-y-0" leave-active-class="transition duration-300"
          leave-from-class="opacity-100" leave-to-class="opacity-0">
          <div v-if="showSuccess"
            class="rounded-xl border-l-4 border-green-600 bg-green-50 px-4 py-3 text-green-800 shadow-sm">
            <p class="font-medium">{{ page.props.flash.success }}</p>
          </div>
        </transition>

        <div class="border-b bg-slate-50 px-4 py-2 text-sm text-slate-600 flex items-center gap-2 flex-wrap">
          <span class="font-medium text-slate-800">{{ selectedScheduleInfo?.exam_type?.name }}</span> —
          {{ selectedScheduleInfo?.grade?.name }} —
          <span class="font-medium">{{ selectedStudent?.name }}</span>
          <span v-if="selectedSubject"
            class="ml-2 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">
            <i class="fa-solid fa-filter"></i> {{ selectedSubject.subject_name }} only
          </span>
        </div>

        <table class="min-w-full text-sm">
          <thead class="bg-slate-100">
            <tr>
              <th class="px-3 py-3 text-left w-10">SN</th>
              <th class="px-3 py-3 text-left">Subject</th>
              <th class="px-3 py-3 text-center">Theory FM / PM</th>
              <th class="px-3 py-3 text-center">Theory Marks</th>
              <th v-if="marksData.some(m => m.full_marks_pr)" class="px-3 py-3 text-center">Practical FM / PM</th>
              <th v-if="marksData.some(m => m.full_marks_pr)" class="px-3 py-3 text-center">Practical Marks</th>
              <th class="px-3 py-3 text-center w-16">Absent</th>
              <th class="px-3 py-3 text-left w-48">Remarks</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in marksData" :key="row.subject_id" class="border-t hover:bg-slate-50">
              <td class="px-3 py-2.5">{{ index + 1 }}</td>
              <td class="px-3 py-2.5 font-medium">{{ row.subject_name }}</td>
              <td class="px-3 py-2.5 text-center text-xs text-slate-900">
                {{ row.full_marks_th }} / {{ row.pass_marks_th }}
              </td>
              <td class="px-2 py-2.5 text-center">
                <input v-model.number="row.marks_obtained_th" type="number" min="0" step="any" :max="row.full_marks_th"
                  :disabled="row.is_absent" class="w-20 border rounded px-2 py-1 text-sm text-center" :class="[
                    row.is_absent ? 'bg-slate-100' : '',
                    marksErrors[index]?.marks_obtained_th ? 'border-red-400' : ''
                  ]" />
                <p v-if="marksErrors[index]?.marks_obtained_th" class="mt-1 text-xs text-red-500">{{
                  marksErrors[index].marks_obtained_th }}</p>
              </td>


              <td v-if="marksData.some(m => m.full_marks_pr)" class="px-2 py-2.5 text-center text-xs text-slate-900">
                {{ row.full_marks_pr ?? '—' }} / {{ row.pass_marks_pr ?? '—' }}
              </td>
              <td v-if="marksData.some(m => m.full_marks_pr)" class="px-2 py-2.5 text-center">
                <input v-model.number="row.marks_obtained_pr" type="number" min="0" step="any" :max="row.full_marks_pr"
                  :disabled="row.is_absent" :readonly="row.full_marks_pr === null"
                  class="w-20 border rounded px-2 py-1 text-sm text-center"
                  :class="[
                    row.is_absent ? 'bg-slate-100' : '',
                    row.full_marks_pr === null ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : '',
                    marksErrors[index]?.marks_obtained_pr ? 'border-red-400' : ''
                  ]" />
                <p v-if="marksErrors[index]?.marks_obtained_pr" class="mt-1 text-xs text-red-500">{{
                  marksErrors[index].marks_obtained_pr }}</p>
              </td>
              <td class="px-3 py-2.5 text-center">
                <input type="checkbox" v-model="row.is_absent"
                  class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
              </td>
              <td class="px-3 py-2.5">
                <input v-model="row.remarks" type="text" placeholder="—"
                  class="w-full border rounded px-2 py-1 text-sm placeholder-slate-300" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else-if="selectedStudent && marksData.length === 0 && !showSuccess"
        class="rounded-xl border bg-white py-16 text-center text-slate-500">
        <p v-if="selectedSubject">No marks found for <strong>{{ selectedSubject.subject_name }}</strong>.</p>
        <p v-else>No subjects loaded for this schedule. Click <span class="font-medium text-indigo-600">Apply</span> to
          load marks.</p>
      </div>

      <div v-if="marksData.length" class="flex justify-end gap-3">
        <button @click="resetMarksForm" class="px-4 py-2 border rounded-lg text-sm text-slate-600 hover:bg-slate-100">
          Reset
        </button>
        <button @click="saveMarks" :disabled="saving"
          class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 disabled:opacity-50">
          <span v-if="saving"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...</span>
          <span v-else><i class="fa-solid fa-save mr-1"></i> Save All Marks</span>
        </button>
      </div>

    </div>
  </AuthenticatedLayout>
</template>
