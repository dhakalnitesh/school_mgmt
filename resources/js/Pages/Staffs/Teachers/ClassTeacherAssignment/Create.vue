<script setup>
import { ref, reactive, watch, nextTick } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  academicYears: Array,
  grades: Array,
  teachers: Array,
  sections: Array,
  existingAssignments: Array,
  filters: Object,
})

const page = usePage()
const validationError = ref('')
const saving = ref(false)
const gridLoaded = ref(false)

const serverErrors = ref([])
let serverErrorsTimer
watch(() => page.props.errors, (val) => {
  if (serverErrorsTimer) clearTimeout(serverErrorsTimer)
  if (val && Object.keys(val).length) {
    serverErrors.value = Object.values(val).flat()
    serverErrorsTimer = setTimeout(() => { serverErrors.value = [] }, 5000)
  }
}, { immediate: true })

const successMessage = ref(page.props.flash?.success)
const errorMessage = ref(page.props.flash?.error)
watch(() => page.props.flash?.success, (val) => {
  if (val) successMessage.value = val
  setTimeout(() => successMessage.value = null, 5000)
})
watch(() => page.props.flash?.error, (val) => {
  if (val) errorMessage.value = val
  setTimeout(() => errorMessage.value = null, 5000)
})
watch(validationError, (val) => {
  if (val) setTimeout(() => { validationError.value = '' }, 5000)
})

const filters = reactive({
  academic_year_id: props.filters?.academic_year_id || '',
  grade_id: props.filters?.grade_id || '',
})

const sections = ref([])
const rows = ref([])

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

function loadGrid() {
  if (!filters.academic_year_id || !filters.grade_id) return

  gridLoaded.value = false
  validationError.value = ''

  router.get(route('class-teacher-assignment.create'), {
    academic_year_id: filters.academic_year_id,
    grade_id: filters.grade_id,
  }, {
    preserveState: true,
    replace: true,
    onSuccess: () => {
      nextTick(() => {
        sections.value = page.props.sections || []
        const existing = page.props.existingAssignments || []
        const existingMap = {}
        existing.forEach(e => { existingMap[e.section_id] = e })

        rows.value = sections.value.map(s => ({
          id: existingMap[s.id]?.id || null,
          section_id: s.id,
          section_name: s.name,
          staff_id: existingMap[s.id]?.staff_id || null,
          start_date: existingMap[s.id]?.start_date || '',
          end_date: existingMap[s.id]?.end_date || '',
        }))

        gridLoaded.value = true
        nextTick(() => initDatePickers())
      })
    },
  })
}

function applyFilters() {
  loadGrid()
}

function resetFilters() {
  filters.academic_year_id = ''
  filters.grade_id = ''
  gridLoaded.value = false
  rows.value = []
  sections.value = []
}

function save() {
  validationError.value = ''

  if (!filters.academic_year_id) {
    validationError.value = 'Please select an academic year.'
    return
  }
  if (!filters.grade_id) {
    validationError.value = 'Please select a grade.'
    return
  }

  saving.value = true
  const assignments = rows.value.map(row => ({
    id: row.id || null,
    grade_id: filters.grade_id,
    section_id: row.section_id,
    staff_id: row.staff_id || null,
    start_date: row.start_date || null,
    end_date: row.end_date || null,
  }))

  router.post(route('class-teacher-assignment.store'), {
    assignments,
    academic_year_id: filters.academic_year_id,
  }, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => { saving.value = false },
  })
}

function cancel() {
  router.visit(route('class-teacher-assignment.index'))
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6">

      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">Assign Class Teachers</h1>
          <p class="text-sm text-slate-500">Assign a class teacher to each section</p>
        </div>
        <button @click="cancel"
          class="rounded-lg border px-4 py-2 text-sm hover:bg-slate-100">
          &larr; Back
        </button>
      </div>

      <!-- Filter -->
      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <div class="md:col-span-4">
            <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
            <select v-model="filters.academic_year_id"
              class="w-full rounded-lg border px-3 py-2.5 text-sm">
              <option value="">— Select —</option>
              <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
            </select>
          </div>
          <div class="md:col-span-4">
            <label class="mb-1 block text-sm font-medium text-slate-700">Grade</label>
            <select v-model="filters.grade_id"
              class="w-full rounded-lg border px-3 py-2.5 text-sm">
              <option value="">— Select —</option>
              <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
          </div>
          <div class="md:col-span-2 flex items-end gap-2">
            <button @click="applyFilters"
              class="w-full rounded-lg bg-indigo-600 px-3 py-2.5 text-sm text-white">Apply</button>
            <button @click="resetFilters"
              class="w-full rounded-lg border px-3 py-2.5 text-sm">Reset</button>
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
      <div v-if="serverErrors.length"
        class="rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
        <p v-for="(msg, i) in serverErrors" :key="i">{{ msg }}</p>
      </div>

      <!-- Assignment Grid -->
      <div v-if="gridLoaded" class="rounded-xl border bg-white overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-4 py-3 text-left text-gray-700">S.N</th>
                <th class="px-4 py-3 text-left text-gray-700">Section</th>
                <th class="px-4 py-3 text-left text-gray-700">Class Teacher</th>
                <th class="px-4 py-3 text-left text-gray-700">Start Date (BS)</th>
                <th class="px-4 py-3 text-left text-gray-700">End Date (BS)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, i) in rows" :key="row.section_id"
                class="border-t hover:bg-slate-50">
                <td class="px-4 py-3">{{ i + 1 }}</td>
                <td class="px-4 py-3 font-medium">{{ row.section_name }}</td>
                <td class="px-4 py-3">
                  <select v-model="row.staff_id"
                    class="w-full max-w-xs rounded-lg border px-3 py-2.5 text-sm">
                    <option :value="null">— Not assigned —</option>
                    <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                  </select>
                </td>
                <td class="px-4 py-3">
                  <input v-model="row.start_date"
                    class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                    placeholder="Start Date (BS)" />
                </td>
                <td class="px-4 py-3">
                  <input v-model="row.end_date"
                    class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
                    placeholder="End Date (BS)" />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex justify-end gap-3 border-t bg-slate-50 px-4 py-3">
          <button @click="cancel"
            class="rounded-lg border px-4 py-2 text-sm hover:bg-slate-100">
            Cancel
          </button>
          <button @click="save" :disabled="saving"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
            {{ saving ? 'Saving...' : 'Save Assignments' }}
          </button>
        </div>
      </div>

    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.nepali-datepicker { background: #fff; }
.nepali-datepicker:disabled { background: #f1f5f9; cursor: not-allowed; opacity: 0.6; }
</style>
