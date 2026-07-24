<script setup>
import { ref, reactive, computed, watch, nextTick, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  academicYears: Array,
  grades: Array,
  teachers: Array,
  subjects: Array,
  sections: Array,
  existingAssignments: Array,
  filters: Object,
})

const page = usePage()
const loading = ref(false)
const saving = ref(false)
const gridLoaded = ref(false)
const validationError = ref('')

const successMessage = ref(page.props.flash?.success)
const errorMessage = ref(page.props.flash?.error)

watch(validationError, (val) => {
  if (val) setTimeout(() => { validationError.value = '' }, 5000)
})

watch(() => page.props.flash?.success, (val) => {
  if (val) successMessage.value = val
  setTimeout(() => successMessage.value = null, 5000)
})
watch(() => page.props.flash?.error, (val) => {
  if (val) errorMessage.value = val
  setTimeout(() => errorMessage.value = null, 5000)
})

/* ── Filters ── */
const filters = reactive({
  academic_year_id: props.filters?.academic_year_id || '',
  grade_id: props.filters?.grade_id || '',
  section_id: props.filters?.section_id || '',
})

/* ── Cascade: Year → Grade → Section (frontend-only, always consistent) ── */
const filteredGrades = computed(() => {
  if (!filters.academic_year_id) return []
  return props.grades.filter(g =>
    g.academic_years?.some(ay => String(ay.id) === String(filters.academic_year_id))
  )
})

const filteredSections = computed(() => {
  if (!filters.grade_id) return []
  const grade = props.grades.find(g => String(g.id) === String(filters.grade_id))
  return grade?.sections || []
})

watch(() => filters.academic_year_id, () => {
  filters.grade_id = ''
  filters.section_id = ''
  gridLoaded.value = false
})

watch(() => filters.grade_id, () => {
  filters.section_id = ''
  gridLoaded.value = false
})

watch(() => filters.section_id, () => {
  gridLoaded.value = false
})

/* ── Rows ── */
const SHIFTS = ['Morning', 'Day', 'Evening']

const emptyRow = () => ({
  id: null,
  subject_id: '',
  staff_id: '',
  shift: '',
  start_time: '',
  end_time: '',
  start_date: '',
  end_date: '',
  credit_hours: '',
  periods_per_week: 1,
})

const rows = ref([emptyRow()])

function addRow() {
  rows.value.push(emptyRow())
  nextTick(() => initDatePickers())
}

function removeRow(index) {
  if (rows.value.length > 1) {
    rows.value.splice(index, 1)
  }
}

/* ── Load grid (backend fetch) ── */
function loadGrid() {
  if (!filters.academic_year_id || !filters.grade_id) return
  loading.value = true
  router.get(route('teacher-subject-assignment.create'), {
    academic_year_id: filters.academic_year_id,
    grade_id: filters.grade_id,
    section_id: filters.section_id,
  }, {
    onSuccess: () => {
      initRowsFromExisting()
    },
    onFinish: () => { loading.value = false },
  })
}

function resetToEmptyRows() {
  rows.value = [emptyRow()]
  gridLoaded.value = true
  nextTick(() => initDatePickers())
}

/* ── Init rows from props (called on Apply success and on initial mount if data exists) ── */
function initRowsFromExisting() {
  if (successMessage.value) {
    resetToEmptyRows()
    return
  }
  if (props.existingAssignments?.length) {
    rows.value = props.existingAssignments.map(a => ({
      id: a.id,
      subject_id: a.subject_id,
      staff_id: a.staff_id || '',
      shift: a.shift || '',
      start_time: a.start_time || '',
      end_time: a.end_time || '',
      start_date: a.start_date || '',
      end_date: a.end_date || '',
      credit_hours: a.credit_hours ?? '',
      periods_per_week: a.periods_per_week ?? 1,
    }))
  } else {
    rows.value = [emptyRow()]
  }
  gridLoaded.value = true
  nextTick(() => initDatePickers())
}

/* ── On initial mount, init rows if data already present (redirect after save) ── */
onMounted(() => {
  if (successMessage.value) {
    setTimeout(() => { successMessage.value = null }, 5000)
  }
  if (errorMessage.value) {
    setTimeout(() => { errorMessage.value = null }, 5000)
  }
  if (props.subjects?.length) {
    initRowsFromExisting()
  }
})

/* ── Nepali Date Pickers ── */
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

/* ── Submit ── */
function save() {
  validationError.value = ''

  if (!filters.academic_year_id || !filters.grade_id) return

  const seenSubjects = new Set()

  for (let i = 0; i < rows.value.length; i++) {
    const row = rows.value[i]
    if (!row.subject_id) {
      validationError.value = `Row ${i + 1}: Please select a subject.`
      return
    }
    if (seenSubjects.has(row.subject_id)) {
      const subjectName = props.subjects.find(s => String(s.id) === String(row.subject_id))?.name || 'Subject'
      validationError.value = `"${subjectName}" appears in multiple rows. Each subject can only be assigned once per grade and section.`
      return
    }
    seenSubjects.add(row.subject_id)
  }

  saving.value = true
  const assignments = rows.value.map(row => ({
    id: row.id || null,
    subject_id: row.subject_id,
    staff_id: row.staff_id || null,
    shift: row.shift || null,
    start_time: row.start_time || null,
    end_time: row.end_time || null,
    start_date: row.start_date || null,
    end_date: row.end_date || null,
    credit_hours: row.credit_hours || null,
    periods_per_week: row.periods_per_week || 0,
  }))

  router.post(route('teacher-subject-assignment.store'), {
    assignments,
    academic_year_id: filters.academic_year_id,
    grade_id: filters.grade_id,
    section_id: filters.section_id || null,
  }, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => { saving.value = false },
  })
}

function cancel() {
  router.visit(route('teacher-subject-assignment.index'))
}

function applyFilters() {
  loadGrid()
}

function resetFilters() {
  filters.academic_year_id = ''
  filters.grade_id = ''
  filters.section_id = ''
  gridLoaded.value = false
  router.get(route('teacher-subject-assignment.create'), {
    only: ['academicYears', 'grades', 'teachers', 'subjects', 'sections'],
  }, { preserveState: true, replace: true })
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6 relative">

      <!-- LOADING OVERLAY -->
      <div v-if="loading"
        class="absolute inset-0 bg-white/60 flex items-center justify-center z-10">
        <div class="text-slate-600 text-sm">Loading...</div>
      </div>

      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">Assign Subjects to Teachers</h1>
        </div>
        <button @click="cancel"
          class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 text-sm">
          ← Back to List
        </button>
      </div>

    

      <!-- FILTERS -->
      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <div class="md:col-span-4">
            <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
            <select v-model="filters.academic_year_id"
              class="w-full rounded-lg border px-3 py-2 text-sm">
              <option value="">— Select —</option>
              <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
            </select>
          </div>
          <div class="md:col-span-4">
            <label class="mb-1 block text-sm font-medium text-slate-700">Grade / Class</label>
            <select v-model="filters.grade_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
              :disabled="!filters.academic_year_id">
              <option value="">— Select —</option>
              <option v-for="g in filteredGrades" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
          </div>
          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700">Section</label>
            <select v-model="filters.section_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
              :disabled="!filters.grade_id">
              <option value="">All Sections</option>
              <option v-for="s in filteredSections" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
          </div>
          <div class="md:col-span-2 flex gap-2 items-end">
            <button @click="applyFilters"
              class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700"
              :disabled="loading">
              {{ loading ? 'Loading...' : 'Apply' }}
            </button>
            <button @click="resetFilters"
              class="w-full rounded-lg border px-3 py-2 text-sm hover:bg-slate-100">
              Reset
            </button>
          </div>
        </div>
      </div>

        <div v-if="successMessage" class="rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
        {{ successMessage }}
      </div>
      <div v-if="errorMessage" class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
        {{ errorMessage }}
      </div>
      <div v-if="validationError" class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
        {{ validationError }}
      </div>
      <!-- ASSIGNMENT TABLE (only after successful grid load) -->
      <div v-if="gridLoaded && subjects.length" class="rounded-xl border bg-white overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50">
              <tr>
                <th rowspan="2" class="px-3 py-3 text-left w-10">S.N</th>
                <th rowspan="2" class="px-3 py-3 text-left min-w-[200px]">Subject</th>
                <th rowspan="2" class="px-3 py-3 text-left min-w-[200px]">Teacher</th>
                <th colspan="4" class="px-3 py-3 text-center border-x min-w-[580px]">
                  <span>Schedules</span>
                </th>
                <th rowspan="2" class="px-3 py-3 text-left min-w-[140px]">Shift</th>
                <th rowspan="2" class="px-3 py-3 text-left min-w-[120px]">Credit Hrs</th>
                <th rowspan="2" class="px-3 py-3 text-center w-12">✕</th>
              </tr>
              <tr class="bg-slate-200 text-xs">
                <th class="px-3 py-2 border-x min-w-[150px]">Start Date</th>
                <th class="px-3 py-2 min-w-[150px]">End Date</th>
                <th class="px-3 py-2 border-x min-w-[120px]">Start Time</th>
                <th class="px-3 py-2 min-w-[120px]">End Time</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, index) in rows" :key="row.id || index" class="border-t hover:bg-slate-50">
                <td class="px-3 py-2 text-slate-500 text-center">{{ index + 1 }}</td>

                <td class="px-3 py-2">
                  <select v-model="row.subject_id"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
                    <option value="">— Select —</option>
                    <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
                  </select>
                </td>

                <td class="px-3 py-2">
                  <select v-model="row.staff_id"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
                    <option value="">— Not assigned —</option>
                    <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                  </select>
                </td>

                <td class="px-3 py-2">
                  <input v-model="row.start_date"
                    class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                    placeholder="Start Date (BS)" />
                </td>

                <td class="px-3 py-2">
                  <input v-model="row.end_date"
                    class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                    placeholder="End Date (BS)" />
                </td>

                <td class="px-3 py-2">
                  <input type="time" v-model="row.start_time"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm" />
                </td>

                <td class="px-3 py-2">
                  <input type="time" v-model="row.end_time"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm" />
                </td>

                <td class="px-3 py-2">
                  <select v-model="row.shift"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
                    <option value="">—</option>
                    <option v-for="s in SHIFTS" :key="s" :value="s">{{ s }}</option>
                  </select>
                </td>

                <td class="px-3 py-2">
                  <input type="number" step="0.5" min="0" v-model.number="row.credit_hours"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                    placeholder="0" />
                </td>

                <td class="px-3 py-2 text-center">
                  <button v-if="rows.length > 1" type="button" @click="removeRow(index)"
                    class="text-red-400 hover:text-red-600 transition-colors" title="Remove row">
                    <i class="fa-solid fa-times"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex items-center justify-between border-t bg-slate-50 px-4 py-3">
          <button type="button" @click="addRow"
            class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2.5 text-sm font-medium text-indigo-600 hover:bg-indigo-100">
            + Add Row
          </button>
          <button @click="save" :disabled="saving"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
            {{ saving ? 'Saving...' : 'Save Assignments' }}
          </button>
        </div>
      </div>

      <div v-if="gridLoaded && !subjects.length"
        class="rounded-xl border bg-white p-10 text-center text-slate-500">
        No subjects found for this grade. Please assign subjects to the grade first.
      </div>

      <div v-if="!gridLoaded && !loading && filters.academic_year_id && filters.grade_id"
        class="rounded-xl border bg-white p-10 text-center text-slate-500">
        Click <strong>Apply</strong> to load subject assignments for this grade.
      </div>

      <div v-else-if="!gridLoaded && !loading"
        class="rounded-xl border bg-white p-10 text-center text-slate-500">
        Select academic year and grade to configure subject assignments.
      </div>

    </div>
  </AuthenticatedLayout>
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
