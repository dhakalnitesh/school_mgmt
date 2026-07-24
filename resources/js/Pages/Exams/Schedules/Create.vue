<script setup>
import { ref, reactive, computed, watch, onMounted, nextTick } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  subjects: Array,
  examTypes: Array,
  grades: Array,
  years: Array,
  filters: Object,
  schedule: Object,
})

const page = usePage()
const showSuccess = ref(false)
const saving = ref(false)

const isEdit = !!props.schedule

watch(
  () => page.props.flash?.success,
  (message) => {
    if (message) {
      showSuccess.value = true
      setTimeout(() => { showSuccess.value = false }, 5000)
    }
  },
  { immediate: true }
)

// Server-side validation errors (from Inertia redirect back)
const serverErrors = ref({})
watch(() => page.props.errors, (val) => {
  if (val && Object.keys(val).length) {
    serverErrors.value = { ...val }
    setTimeout(() => { serverErrors.value = {} }, 5000)
  } else {
    serverErrors.value = {}
  }
}, { immediate: true })

// Client-side validation errors
const formErrors = reactive({
  academic_year_id: '',
  grade_id: '',
  exam_type_id: '',
  subjects: '',
})
const rowErrors = ref([])

function clearError(field) {
  formErrors[field] = ''
  if (serverErrors.value[field]) {
    delete serverErrors.value[field]
  }
}

function clearRowError(index, field) {
  if (rowErrors.value[index]) {
    rowErrors.value[index][field] = ''
  }
}

function clearSubjectError() {
  clearError('subjects')
}

function clearField(field) {
  clearError(field)
}

function validateForm() {
  let valid = true

  if (!form.academic_year_id) {
    formErrors.academic_year_id = 'Please select an Academic Year.'
    valid = false
  }
  if (!form.grade_id) {
    formErrors.grade_id = 'Please select a Grade.'
    valid = false
  }
  if (!form.exam_type_id) {
    formErrors.exam_type_id = 'Please select an Exam Type.'
    valid = false
  }
  if (!subjectRows.value.length) {
    formErrors.subjects = 'No subjects loaded. Click Apply to load subjects first.'
    valid = false
    return valid
  }

  // Per-row validation: exam_date required
  rowErrors.value = subjectRows.value.map((row, index) => {
    const errs = {}
    if (!row.exam_date) {
      errs.exam_date = `Exam date is required for ${row.subject_name}.`
      valid = false
    }
    if (!row.full_marks_th || row.full_marks_th < 1) {
      errs.full_marks_th = 'Required'
      valid = false
    }
    if (row.pass_marks_th === '' || row.pass_marks_th === null || row.pass_marks_th === undefined) {
      errs.pass_marks_th = 'Required'
      valid = false
    }
    return errs
  })

  return valid
}

const form = reactive({
  academic_year_id: isEdit ? props.schedule.academic_year_id : (props.filters?.academic_year_id || props.years.find(y => y.is_active)?.id || ''),
  grade_id: isEdit ? props.schedule.grade_id : (props.filters?.grade_id || ''),
  exam_type_id: isEdit ? props.schedule.exam_type_id : (props.filters?.exam_type_id || ''),
  start_date: isEdit ? props.schedule.start_date : '',
  end_date: isEdit ? props.schedule.end_date : '',
})

const filteredGrades = computed(() => {
  if (!form.academic_year_id) return []
  return props.grades.filter(g =>
    g.academic_years?.some(ay => ay.id === form.academic_year_id)
  )
})

watch(() => form.academic_year_id, () => {
  if (form.grade_id && !filteredGrades.value.some(g => g.id === form.grade_id)) {
    form.grade_id = ''
  }
})

const subjectRows = ref(
  (props.subjects || []).map(s => ({
    subject_id: s.subject_id,
    subject_name: s.subject_name,
    exam_date: s.exam_date || '',
    full_marks_th: s.full_marks_th || 100,
    pass_marks_th: s.pass_marks_th || 30,
    full_marks_pr: s.full_marks_pr ?? null,
    pass_marks_pr: s.pass_marks_pr ?? null,
    credit_hours: s.credit_hours ?? null,
  }))
)

function initDatepickers() {
  if (!window.$ || !$.fn.nepaliDatePicker) return

  nextTick(() => {
    subjectRows.value.forEach((row, index) => {
      const selector = `#exam_date_${index}`
      const $el = $(selector)
      if (!$el.length) return
      try { $el.nepaliDatePicker('destroy') } catch (e) { }
      $el.nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpDay: true,
        onChange: function () {
          row.exam_date = $el.val()
        },
      })
      if (row.exam_date) {
        $el.val(row.exam_date)
      }
    })
  })
}

watch(
  () => subjectRows.value.length,
  () => { initDatepickers() },
)

onMounted(() => {
  if (subjectRows.value.length) {
    initDatepickers()
  }
})

function loadSubjects() {
  clearSubjectError()
  rowErrors.value = []
  if (!form.academic_year_id) {
    formErrors.academic_year_id = 'Please select an Academic Year.'
    return
  }
  if (!form.grade_id) {
    formErrors.grade_id = 'Please select a Grade.'
    return
  }
  clearError('academic_year_id')
  clearError('grade_id')

  router.get(route('exam.schedules.create'), {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    exam_type_id: form.exam_type_id,
  }, {
    preserveScroll: true,
    preserveState: false,
    replace: true,
  })
}

function resetForm() {
  Object.keys(formErrors).forEach(k => formErrors[k] = '')
  serverErrors.value = {}
  rowErrors.value = []

  if (isEdit) {
    form.academic_year_id = props.schedule.academic_year_id
    form.grade_id = props.schedule.grade_id
    form.exam_type_id = props.schedule.exam_type_id
    form.start_date = props.schedule.start_date
    form.end_date = props.schedule.end_date
    subjectRows.value = (props.subjects || []).map(s => ({
      subject_id: s.subject_id,
      subject_name: s.subject_name,
      exam_date: s.exam_date || '',
      full_marks_th: s.full_marks_th || 100,
      pass_marks_th: s.pass_marks_th || 30,
      full_marks_pr: s.full_marks_pr ?? null,
      pass_marks_pr: s.pass_marks_pr ?? null,
      credit_hours: s.credit_hours ?? null,
    }))
  } else {
    form.grade_id = ''
    form.exam_type_id = ''
    form.start_date = ''
    form.end_date = ''
    subjectRows.value = []
  }
}

function resetSubjectForm() {
  subjectRows.value.forEach((row, index) => {
    row.exam_date = ''
    const $el = $(`#exam_date_${index}`)
    if ($el.length) {
      $el.val('')
    }

  })
}

function saveSchedule() {
  // Sync dates from DOM to reactive data before validation
  // (datepicker owns the DOM value, so read it directly)
  subjectRows.value.forEach((row, index) => {
    const $el = $(`#exam_date_${index}`)
    if ($el.length) {
      row.exam_date = $el.val() || ''
    }
  })

  if (!validateForm()) return

  saving.value = true
  const data = {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    exam_type_id: form.exam_type_id,
    start_date: form.start_date || null,
    end_date: form.end_date || null,
    subjects: subjectRows.value,
  }

  if (isEdit) {
    router.put(route('exam.schedules.update', props.schedule.id), data, {
      preserveState: true,
      preserveScroll: true,
      onFinish: () => { saving.value = false },
    })
  } else {
    router.post(route('exam.schedules.store'), data, {
      preserveState: true,
      preserveScroll: true,
      onFinish: () => { saving.value = false },
    })
  }
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6">

      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">{{ isEdit ? 'Edit Exam Schedule' : 'Create Exam Schedule' }}
          </h1>
          <p class="text-sm text-slate-500">{{ isEdit ? 'Update exam routine subject-wise full marks and dates' : 'Set up exam routine with subject - wise full marks and dates' }}</p>
        </div>
        <button @click="router.visit(route('exam.schedules.index'))"
          class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-300">
          ← Back
        </button>
      </div>

      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <div class="md:col-span-4">
            <label class="block text-sm font-medium mb-1 text-slate-500">Academic Year</label>
            <select v-model="form.academic_year_id" @change="clearField('academic_year_id')"
              class="w-full rounded-lg border px-3 py-2 text-sm" :class="[
                formErrors.academic_year_id || serverErrors.academic_year_id ? 'border-red-400' : 'border-slate-300',
                form.academic_year_id ? 'text-slate-700 font-medium' : 'text-slate-400',
              ]">
              <option value="" class="text-slate-400">Select Academic Year</option>
              <option v-for="year in years" :key="year.id" :value="year.id" class="text-slate-700">{{ year.name }}
              </option>
            </select>
            <p v-if="formErrors.academic_year_id" class="mt-1 text-xs text-red-500">{{ formErrors.academic_year_id }}
            </p>
            <p v-else-if="serverErrors.academic_year_id" class="mt-1 text-xs text-red-500">{{
              serverErrors.academic_year_id }}</p>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Grade / Class</label>
            <select v-model="form.grade_id" @change="clearField('grade_id')"
              class="w-full rounded-lg border px-3 py-2 text-sm" :class="[
                formErrors.grade_id || serverErrors.grade_id ? 'border-red-400' : 'border-slate-300',
                form.grade_id ? 'text-slate-700 font-medium' : 'text-slate-400',
              ]">
              <option value="" class="text-slate-400">Select Grade</option>
              <option v-for="grade in filteredGrades" :key="grade.id" :value="grade.id" class="text-slate-700">{{ grade.name }}
              </option>
            </select>
            <p v-if="formErrors.grade_id" class="mt-1 text-xs text-red-500">{{ formErrors.grade_id }}</p>
            <p v-else-if="serverErrors.grade_id" class="mt-1 text-xs text-red-500">{{ serverErrors.grade_id }}</p>
          </div>

          <div class="md:col-span-3">
            <label class="block text-sm font-medium mb-1 text-slate-500">Exam Type</label>
            <select v-model="form.exam_type_id" @change="clearField('exam_type_id')"
              class="w-full rounded-lg border px-3 py-2 text-sm" :class="[
                formErrors.exam_type_id || serverErrors.exam_type_id ? 'border-red-400' : 'border-slate-300',
                form.exam_type_id ? 'text-slate-700 font-medium' : 'text-slate-400',
              ]">
              <option value="" class="text-slate-400">Select Exam Type</option>
              <option v-for="et in examTypes" :key="et.id" :value="et.id" class="text-slate-700">{{ et.name }}</option>
            </select>
            <p v-if="formErrors.exam_type_id" class="mt-1 text-xs text-red-500">{{ formErrors.exam_type_id }}</p>
            <p v-else-if="serverErrors.exam_type_id" class="mt-1 text-xs text-red-500">{{ serverErrors.exam_type_id }}
            </p>
          </div>

          <div class="md:col-span-2 flex items-end gap-2">
            <button @click="loadSubjects"
              class="rounded-lg bg-indigo-600 px-4 py-2 text-white text-sm hover:bg-indigo-700">
              Apply
            </button>
            <button @click="resetForm"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">
              Reset
            </button>
          </div>

        </div>
      </div>

      <div v-if="subjectRows.length" class="rounded-xl border bg-white overflow-x-auto">

        <transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-2"
          enter-to-class="opacity-100 translate-y-0" leave-active-class="transition duration-300"
          leave-from-class="opacity-100" leave-to-class="opacity-0">
          <div v-if="showSuccess"
            class="rounded-xl border-l-4 border-green-600 bg-green-50 px-4 py-3 text-green-800 shadow-sm">
            <p class="font-medium">{{ page.props.flash.success }}</p>
          </div>
        </transition>

        <!-- Server-side subjects/duplicate errors -->
        <div v-if="serverErrors.subjects || formErrors.subjects" class="px-4 pt-3">
          <p class="text-xs text-red-500">{{ serverErrors.subjects || formErrors.subjects }}</p>
        </div>

        <!-- General server errors for subjects.* arrays -->
        <div v-if="Object.keys(serverErrors).some(k => k.startsWith('subjects.'))" class="px-4 pt-3">
          <p v-for="(msg, field) in serverErrors" :key="field" v-if="field.startsWith('subjects.')"
            class="text-xs text-red-500">{{ msg }}</p>
        </div>

        <table class="min-w-full text-sm">
          <thead class="bg-slate-50">
            <tr>
              <th class="px-4 py-3 text-left">S.N</th>
              <th class="px-4 py-3 text-left">Subject</th>
              <th class="px-2 py-3 text-center">Credit Hour</th>
              <th class="px-4 py-3 text-left">Exam Date</th>
              <th colspan="2" class="px-4 py-3 text-center border-l">Theory</th>
              <th colspan="2" class="px-4 py-3 text-center border-l">Practical</th>
            </tr>
            <tr class="bg-slate-100 text-xs">
              <th></th>
              <th></th>
              <th></th>
              <th></th>
              <th class="px-2 py-2 border-l text-slate-500">FM</th>
              <th class="px-2 py-2 text-slate-500">PM</th>
              <th class="px-2 py-2 border-l text-slate-500">FM</th>
              <th class="px-2 py-2 text-slate-500">PM</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in subjectRows" :key="row.subject_id" class="border-t"
              :class="rowErrors[index] && (rowErrors[index].exam_date || rowErrors[index].full_marks_th || rowErrors[index].pass_marks_th) ? 'bg-red-50' : ''">
              <td class="px-4 py-3">{{ index + 1 }}</td>
              <td class="px-4 py-3 font-medium">{{ row.subject_name }}</td>
              <td class="px-2 py-3 text-center text-xs">{{ row.credit_hours ?? '—' }}</td>
              <td class="px-4 py-2">
                <input :id="`exam_date_${index}`" readonly placeholder="Select Date"
                  class="w-40 border rounded px-2 py-1 text-sm bg-white cursor-pointer placeholder-slate-400"
                  :class="rowErrors[index]?.exam_date || serverErrors[`subjects.${index}.exam_date`] ? 'border-red-400' : ''" />
                <p v-if="rowErrors[index]?.exam_date" class="mt-1 text-xs text-red-500">{{ rowErrors[index].exam_date }}
                </p>
                <p v-else-if="serverErrors[`subjects.${index}.exam_date`]" class="mt-1 text-xs text-red-500">{{
                  serverErrors[`subjects.${index}.exam_date`] }}</p>
              </td>
              <td class="px-2 py-2 border-l">
                <input v-model.number="row.full_marks_th" type="number" min="1"
                  class="w-20 border rounded px-2 py-1 text-sm text-center"
                  :class="rowErrors[index]?.full_marks_th || serverErrors[`subjects.${index}.full_marks_th`] ? 'border-red-400' : ''" />
                <p v-if="rowErrors[index]?.full_marks_th" class="mt-1 text-xs text-red-500">{{
                  rowErrors[index].full_marks_th }}</p>
                <p v-else-if="serverErrors[`subjects.${index}.full_marks_th`]" class="mt-1 text-xs text-red-500">{{
                  serverErrors[`subjects.${index}.full_marks_th`] }}</p>
              </td>
              <td class="px-2 py-2">
                <input v-model.number="row.pass_marks_th" type="number" min="0"
                  class="w-20 border rounded px-2 py-1 text-sm text-center"
                  :class="rowErrors[index]?.pass_marks_th || serverErrors[`subjects.${index}.pass_marks_th`] ? 'border-red-400' : ''" />
                <p v-if="rowErrors[index]?.pass_marks_th" class="mt-1 text-xs text-red-500">{{
                  rowErrors[index].pass_marks_th }}</p>
                <p v-else-if="serverErrors[`subjects.${index}.pass_marks_th`]" class="mt-1 text-xs text-red-500">{{
                  serverErrors[`subjects.${index}.pass_marks_th`] }}</p>
              </td>
              <td class="px-2 py-2 border-l">
                <input v-model.number="row.full_marks_pr" type="number" min="0" placeholder="—"
                  :readonly="row.full_marks_pr === null"
                  class="w-20 border rounded px-2 py-1 text-sm text-center placeholder-slate-300"
                  :class="row.full_marks_pr === null ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : ''" />
              </td>
              <td class="px-2 py-2">
                <input v-model.number="row.pass_marks_pr" type="number" min="0" placeholder="—"
                  :readonly="row.pass_marks_pr === null"
                  class="w-20 border rounded px-2 py-1 text-sm text-center placeholder-slate-300"
                  :class="row.pass_marks_pr === null ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : ''" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="rounded-xl border bg-white py-16 text-center text-slate-500">
        Select Academic Year and Grade then click <span class="font-medium text-indigo-600">Apply</span>.
      </div>

      <div v-if="subjectRows.length" class="flex justify-end gap-3">
        <button @click="resetSubjectForm" class="px-4 py-2 border rounded-lg text-sm text-slate-600 hover:bg-slate-100">
          Reset
        </button>
        <button @click="saveSchedule" :disabled="saving"
          class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 disabled:opacity-50">
          {{ saving ? 'Saving...' : (isEdit ? 'Update Schedule' : 'Save Schedule') }}
        </button>
      </div>

    </div>
  </AuthenticatedLayout>
</template>
