<script setup>
import { ref, reactive, watch, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  subjects: Array,
  years: Array,
  grades: Array,
  filters: Object,
})

// This is to show the success  message after updating
const page = usePage()

const showSuccess = ref(false)

watch(
  () => page.props.flash?.success,
  (message) => {
    if (message) {
      showSuccess.value = true

      setTimeout(() => {
        showSuccess.value = false
      }, 5000)
    }
  },
  { immediate: true }
)

// console.log("the subject data are: ",props.subjects);
const form = reactive({
  academic_year_id:
    props.filters?.academic_year_id ||
    props.years.find(y => y.is_active)?.id ||
    '',

  grade_id:
    props.filters?.grade_id || '',
})

const filteredGrades = computed(() => {
  if (!form.academic_year_id) return props.grades
  return props.grades.filter(g =>
    g.academic_years?.some(y => y.id == form.academic_year_id)
  )
})

watch(() => form.academic_year_id, () => {
  form.grade_id = ''
})


const subjectRows = ref(
  (props.subjects || []).map(subject => ({
    subject_id: subject.id,
    subject: subject,

    credit_hour: subject.credit_hour ?? 0,

    theory_fm: subject.theory_fm ?? 0,
    theory_pm: subject.theory_pm ?? 0,

    practical_fm: subject.practical_fm ?? 0,
    practical_pm: subject.practical_pm ?? 0,
  }))
)


function applyFilters() {

  if (!form.grade_id) {
    alert('Please select grade.')
    return
  }

  router.get(
    route('marks.create'),
    {
      academic_year_id: form.academic_year_id,
      grade_id: form.grade_id,
    },
    {
      preserveScroll: true,
      preserveState: false,
      replace: true,
    }
  )
}

function resetFilters() {

  form.grade_id = ''

  subjectRows.value = []
}

function saveAssignments() {
  router.post(route('marks.storeOrUpdate'), {
    academic_year_id: form.academic_year_id,
    grade_id: form.grade_id,
    subjects: subjectRows.value,
  })
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6">

      <!-- HEADER -->
      <div class="flex items-center justify-between">

        <!-- LEFT SIDE -->
        <div>
          <h1 class="text-2xl font-bold text-slate-800">
            Assign Subjects to Grade
          </h1>
          <p class="text-sm text-slate-500">
            Configure credit hours and marks for each subject
          </p>
        </div>

        <!-- RIGHT SIDE (BACK BUTTON) -->
        <button @click="router.visit(route('marks.index'))"
          class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-300">
          ← Back
        </button>

      </div>

      <!-- TOP FILTER -->
      <div class="rounded-xl border bg-white p-4">

        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <!-- YEAR -->

          <div class="md:col-span-5">
            <label class="block text-sm font-medium mb-1 text-slate-500">
              Academic Year
            </label>

            <select v-model="form.academic_year_id" class="w-full border rounded-lg px-3 py-2" :class="form.academic_year_id ? 'text-slate-700 font-medium' : 'text-slate-400'">
              <option v-for="year in years" :key="year.id" :value="year.id" class="text-slate-700">
                {{ year.name }}
              </option>
            </select>
          </div>

          <!-- GRADE -->

          <div class="md:col-span-4">
            <label class="block text-sm font-medium mb-1 text-slate-500">
              Grade / Class
            </label>

            <select v-model="form.grade_id" class="w-full border rounded-lg px-3 py-2" :class="form.grade_id ? 'text-slate-700 font-medium' : 'text-slate-400'">
              <option value="" class="text-slate-400">
                Select Grade
              </option>

              <option v-for="grade in filteredGrades" :key="grade.id" :value="grade.id" class="text-slate-700">
                {{ grade.name }}
              </option>
            </select>
          </div>

          <!-- BUTTONS -->

          <div class="md:col-span-3 flex items-end gap-2">

            <button @click="applyFilters"
              class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
              Apply
            </button>

            <button @click="resetFilters"
              class="flex-1 rounded-lg border border-slate-300 px-4 py-2 hover:bg-slate-100">
              Reset
            </button>

          </div>

        </div>

      </div>

      <!-- TABLE -->
      <div v-if="subjectRows.length" class="rounded-xl border bg-white overflow-x-auto">

        <!-- Success message show for 5 second -->
        <transition enter-active-class="transition duration-300" enter-from-class="opacity-0 -translate-y-2"
          enter-to-class="opacity-100 translate-y-0" leave-active-class="transition duration-300"
          leave-from-class="opacity-100" leave-to-class="opacity-0">
          <div v-if="showSuccess"
            class="rounded-xl border-l-4 border-green-600 bg-green-50 px-4 py-3 text-green-800 shadow-sm">
            <p class="font-medium">
              {{ page.props.flash.success }}
            </p>
          </div>
        </transition>


        <table class="min-w-full text-sm">

          <!-- HEADER -->
          <thead class="bg-slate-50">
            <tr>
              <th class="px-4 py-3 text-left">S.N</th>
              <th class="px-4 py-3 text-left">Subject</th>
              <th class="px-4 py-3 text-left">Credit</th>

              <th colspan="2" class="px-4 py-3 text-center border-l">
                Theory
              </th>

              <th colspan="2" class="px-4 py-3 text-center border-l">
                Practical
              </th>
            </tr>

            <tr class="bg-slate-100 text-xs">
              <th></th>
              <th></th>
              <th></th>

              <th class="px-2 py-2 border-l">FM</th>
              <th class="px-2 py-2">PM</th>

              <th class="px-2 py-2 border-l">FM</th>
              <th class="px-2 py-2">PM</th>
            </tr>
          </thead>

          <!-- BODY -->
          <tbody>
            <tr v-for="(row, index) in subjectRows" :key="row.subject_id" class="border-t">
              <td class="px-4 py-3">
                {{ index + 1 }}
              </td>

              <td class="px-4 py-3 font-medium">
                {{ row.subject.name }}
              </td>

              <!-- CREDIT -->
              <td class="px-4 py-2">
                <input v-model="row.credit_hour" type="number" class="w-20 border rounded px-2 py-1" />
              </td>

              <!-- THEORY -->
              <td class="px-2 py-2 border-l">
                <input v-model="row.theory_fm" type="number" class="w-20 border rounded px-2 py-1" />
              </td>

              <td class="px-2 py-2">
                <input v-model="row.theory_pm" type="number" class="w-20 border rounded px-2 py-1" />
              </td>

              <!-- PRACTICAL -->
              <td class="px-2 py-2 border-l">
                <input v-model="row.practical_fm" type="number" class="w-20 border rounded px-2 py-1" />
              </td>

              <td class="px-2 py-2">
                <input v-model="row.practical_pm" type="number" class="w-20 border rounded px-2 py-1" />
              </td>

            </tr>
          </tbody>

        </table>

      </div>
      <div v-else class="rounded-xl border bg-white py-16 text-center text-slate-500">
        Select Academic Year and Grade then click Apply.
      </div>

      <!-- ACTIONS -->
      <div class="flex justify-end gap-3">

        <button @click="resetFilters" class="px-4 py-2 border rounded-lg text-sm">
          Reset
        </button>

        <button @click="saveAssignments" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm">
          Save Assignments
        </button>

      </div>

    </div>
  </AuthenticatedLayout>
</template>