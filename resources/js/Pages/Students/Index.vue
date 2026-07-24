<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
const props = defineProps({
  students: Object,
  filters: Object,
  academicYears: Array,
  grades: Array,
})

const loading = ref(false)
const page = usePage()
const successMessage = ref(page.props.flash?.success)

if (successMessage.value) {
  setTimeout(() => successMessage.value = null, 5000)
}

watch(() => page.props.flash?.success, (val) => {
  if (val) successMessage.value = val
  setTimeout(() => successMessage.value = null, 5000)
})

const filters = reactive({
  search: props.filters?.search || '',
  academic_year_id: props.filters?.academic_year_id || '',
  grade_id: props.filters?.grade_id || '',
  per_page: props.filters?.per_page || 10,
})

function applyFilters() {
  loading.value = true

  router.get(route('students.index'), filters, {
    preserveState: true,
    replace: true,
    onFinish: () => (loading.value = false),
  })
}

function resetFilters() {
  filters.search = ''
  filters.academic_year_id = ''
  filters.grade_id = ''
  filters.per_page = 10

  applyFilters()
}

function goToPage(url) {
  if (!url) return

  loading.value = true
  router.visit(url, {
    preserveState: true,
    onFinish: () => (loading.value = false),
  })
}

function openCreate() {
  router.visit(route('students.create'))
}

function show(row) {
  router.visit(route('students.show', row.id))
}

function edit(row) {
  router.visit(route('students.edit', row.id))
}

const paginationLinks = computed(() => props.students?.links || [])

</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6">

      <!-- HEADER -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">
            Students
          </h1>
          <p class="text-sm text-slate-500">
            Manage student records
          </p>
        </div>

        <button
          @click="openCreate"
          class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
        >
          + Add Student
        </button>
      </div>

    

      <!-- FILTERS -->
      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <!-- Search -->
          <div class="md:col-span-5">
            <label class="mb-1 block text-sm font-medium text-slate-700">
              Search
            </label>
            <input
              v-model="filters.search"
              type="text"
              placeholder="Search student..."
              class="w-full rounded-lg border px-3 py-2 text-sm"
            />
          </div>

          <!-- Academic Year -->
          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700">
              Academic Year
            </label>
            <select
              v-model="filters.academic_year_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
            >
              <option value="">All</option>
              <option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name }}
              </option>
            </select>
          </div>

          <!-- Grade -->
          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700">
              Grade
            </label>
            <select
              v-model="filters.grade_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
            >
              <option value="">All</option>
              <option v-for="g in grades" :key="g.id" :value="g.id">
                {{ g.name }}
              </option>
            </select>
          </div>

          <!-- Rows -->
          <div class="md:col-span-1">
            <label class="mb-1 block text-sm font-medium text-slate-700">
              Rows
            </label>
            <select
              v-model="filters.per_page"
              class="w-full rounded-lg border px-2 py-2 text-sm"
            >
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </div>

          <!-- Buttons -->
          <div class="md:col-span-2 flex items-end gap-2">

            <button
              @click="applyFilters"
              class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white"
            >
              Apply
            </button>

            <button
              @click="resetFilters"
              class="w-full rounded-lg border px-3 py-2 text-sm"
            >
              Reset
            </button>

          </div>

        </div>
      </div>
  <!-- SUCCESS MESSAGE -->
      <div v-if="successMessage" class="rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
        {{ successMessage }}
      </div>
      <!-- TABLE -->
      <div class="rounded-xl border bg-white overflow-hidden">

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">

            <thead class="bg-slate-50">
              <tr>
                <th class="px-4 py-3 text-left">#</th>
                <th class="px-4 py-3 text-left">Student</th>
                <th class="px-4 py-3 text-left">Code</th>
                <th class="px-4 py-3 text-left">Gender</th>
                <th class="px-4 py-3 text-left">DOB</th>
                <th class="px-4 py-3 text-left">Grade</th>
                <th class="px-4 py-3 text-left">Section</th>
                <th class="px-4 py-3 text-right">Action</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(student, index) in students.data"
                :key="student.id"
                class="border-t hover:bg-slate-50"
              >
                <td class="px-4 py-3">
                  {{ ((students.current_page - 1) * students.per_page) + index + 1 }}
                </td>

                <td class="px-4 py-3 font-medium">
                  {{ student.name }}
                </td>

                <td class="px-4 py-3">
                  {{ student.student_code }}
                </td>

                <td class="px-4 py-3">
                  {{ student.gender }}
                </td>

                <td class="px-4 py-3">
                  {{ student.date_of_birth }}
                </td>

                <td class="px-4 py-3 text-slate-600">
                  {{ student.academic_records?.[0]?.grade?.name || '-' }}
                </td>
                <td class="px-4 py-3 text-slate-600">
                  {{ student.academic_records?.[0]?.section?.name || '-' }}
                </td>

                <td class="px-4 py-3 text-right">
                  <div class="flex justify-end gap-2">
                    <button
                      @click="show(student)"
                      class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm text-blue-500 hover:bg-blue-100"
                      title="View">
                      <i class="fa-solid fa-eye"></i>
                    </button>
                    <button
                      @click="edit(student)"
                      class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300"
                      title="Edit">
                      <i class="fa-regular fa-pen-to-square"></i>
                    </button>
                  </div>
                </td>

              </tr>

              <tr v-if="students.data.length === 0">
                <td colspan="8" class="py-10 text-center text-slate-500">
                  No students found.
                </td>
              </tr>
            </tbody>

          </table>
        </div>

        <!-- PAGINATION -->
        <div class="flex flex-col gap-4 border-t border-gray-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
          <div class="text-sm text-gray-600">
            Showing
            <span class="font-medium">{{ students.from || 0 }}</span>
            to
            <span class="font-medium">{{ students.to || 0 }}</span>
            of
            <span class="font-medium">{{ students.total }}</span>
            results
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <template v-for="link in paginationLinks" :key="link.label">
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