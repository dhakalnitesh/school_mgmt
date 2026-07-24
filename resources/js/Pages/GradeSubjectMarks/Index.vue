<script setup>
import { ref, reactive, computed ,watch} from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  marks: Object,
  years: Array,
  grades: Array,
  filters: Object,
})

const filteredGrades = computed(() => {
  if (!filters.academic_year_id) return props.grades
  return props.grades.filter(g =>
    g.academic_years?.some(y => y.id == filters.academic_year_id)
  )
})

const loading = ref(false)

const filters = reactive({
  academic_year_id: props.filters.academic_year_id || '',
  grade_id: props.filters.grade_id || '',
  per_page: props.filters.per_page || 10,
})

function applyFilters() {
  loading.value = true

  router.get(route('marks.index'), filters, {
    preserveState: true,
    replace: true,
    onFinish: () => (loading.value = false),
  })
}

function resetFilters() {
  filters.academic_year_id = ''
  filters.grade_id = ''
  filters.per_page = 10
  applyFilters()
}

watch(() => filters.academic_year_id, () => {
  filters.grade_id = ''
})


/**
 * PAGINATION
 */
function goToPage(url) {
  if (!url) return

  loading.value = true
  router.visit(url, {
    preserveState: true,
    onFinish: () => (loading.value = false),
  })
}

function openCreatePage() {
  router.visit(route('marks.create'))
}

function edit(row) {
  router.visit(route('marks.edit', row.id))
}

/**
 * SAFE DATA HANDLING
 */
const tableData = computed(() => props.marks?.data || [])
const paginationLinks = computed(() => props.marks?.links || [])
const currentPage = computed(() => props.marks?.current_page || 1)
const perPage = computed(() => props.marks?.per_page || filters.per_page)

</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6 relative">

      <!-- LOADING OVERLAY -->
      <div
        v-if="loading"
        class="absolute inset-0 bg-white/60 flex items-center justify-center z-10"
      >
        <div class="text-slate-600 text-sm">Loading...</div>
      </div>

      <!-- HEADER -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">
            Grade Subject Marks
          </h1>
          <p class="text-sm text-slate-500">
            Manage theory & practical marks by subject
          </p>
        </div>

        <button
          @click="openCreatePage"
          class="rounded-lg bg-indigo-600 px-4 py-2 text-white text-sm hover:bg-indigo-700"
        >
          + Assign New Subject
        </button>
      </div>

      <!-- FILTERS -->
      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <div class="md:col-span-5">
            <label class="mb-1 block text-sm font-sm">Academic Year</label>
            <select v-model="filters.academic_year_id" class="w-full rounded-lg border px-3 py-2 text-sm">
              <option value="">All Years</option>
              <option v-for="y in years" :key="y.id" :value="y.id">
                {{ y.name }}
              </option>
            </select>
          </div>

          <div class="md:col-span-4">
            <label class="mb-1 block text-sm font-medium">Grade / Class</label>
            <select v-model="filters.grade_id" class="w-full rounded-lg border px-3 py-2 text-sm">
              <option value="">All Grades</option>
              <option v-for="g in filteredGrades" :key="g.id" :value="g.id">
                {{ g.name }}
              </option>
            </select>
          </div>

          <div class="md:col-span-1">
            <label class="mb-1 block text-sm font-medium">Rows</label>
            <select v-model="filters.per_page" class="w-full rounded-lg border px-2 py-2 text-sm">
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </div>

          <div class="md:col-span-2 flex gap-2 items-end">
            <button
              @click="applyFilters"
              class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700"
            >
              Apply
            </button>

            <button
              @click="resetFilters"
              class="w-full rounded-lg border px-3 py-2 text-sm hover:bg-slate-100"
            >
              Reset
            </button>
          </div>

        </div>
      </div>

      <!-- TABLE -->
      <div class="overflow-hidden rounded-xl border bg-white">

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">

            <thead class="bg-slate-100">
              <tr>
                <th rowspan="2" class="px-4 py-3 text-left">#</th>
                <th rowspan="2" class="px-4 py-3 text-left">Subject</th>
                <th rowspan="2" class="px-4 py-3 text-left">Credit</th>
                <th rowspan="2" class="px-4 py-3 text-left">Type</th>

                <th colspan="2" class="px-4 py-3 text-center border-l">Theory</th>
                <th colspan="2" class="px-4 py-3 text-center border-l">Practical</th>

                <!-- <th rowspan="2" class="px-4 py-3 text-left">Action</th> -->
              </tr>

              <tr class="bg-slate-200 text-xs">
                <th class="px-4 py-2 border-l">FM</th>
                <th class="px-4 py-2">PM</th>
                <th class="px-4 py-2 border-l">FM</th>
                <th class="px-4 py-2">PM</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(row, index) in tableData"
                :key="row.id"
                class="border-t hover:bg-slate-50"
              >
                <td class="px-4 py-3">
                  {{ ((currentPage - 1) * perPage) + index + 1 }}
                </td>

                <td class="px-4 py-3 font-medium">
                  {{ row.subject?.name }}
                </td>

                <td class="px-4 py-3">{{ row.credit_hours }}</td>
                <td class="px-4 py-3">{{ row.subject?.subject_type?.name || '-' }}</td>

                <td class="px-4 py-3 border-l text-center">{{ row.full_marks_th }}</td>
                <td class="px-4 py-3 text-center">{{ row.pass_marks_th }}</td>

                <td class="px-4 py-3 border-l text-center">{{ row.full_marks_pr }}</td>
                <td class="px-4 py-3 text-center">{{ row.pass_marks_pr }}</td>

                <!-- <td class="px-4 py-3">
                  <button
                    @click="edit(row)"
                    class="rounded-lg px-3 py-1 text-sm text-amber-700 hover:bg-amber-100"
                  >
                    Edit
                  </button>
                </td> -->
              </tr>

              <tr v-if="tableData.length === 0">
                <td colspan="9" class="py-10 text-center text-slate-500">
                  No subject marks found for selected criteria.
                </td>
              </tr>
            </tbody>

          </table>
        </div>

        <!-- PAGINATION -->
        <div class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">
          <div class="text-sm text-gray-600">
            Showing
            <span class="font-medium">{{ marks.from || 0 }}</span>
            to
            <span class="font-medium">{{ marks.to || 0 }}</span>
            of
            <span class="font-medium">{{ marks.total }}</span>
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