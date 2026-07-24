<script setup>
import { ref, reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Modal from '@/Components/Modal.vue'

const props = defineProps({
  schedules: Object,
  examTypes: Array,
  grades: Array,
  years: Array,
  filters: Object,
})

const loading = ref(false)
const showConfirmModal = ref(false)
const confirmTarget = ref(null)
const confirmAction = ref('publish')

const filters = reactive({
  academic_year_id: props.filters.academic_year_id || '',
  grade_id: props.filters.grade_id || '',
  exam_type_id: props.filters.exam_type_id || '',
  per_page: props.filters.per_page || 10,
})

function applyFilters() {
  loading.value = true
  router.get(route('exam.schedules.index'), filters, {
    preserveState: true,
    replace: true,
    onFinish: () => (loading.value = false),
  })
}

function resetFilters() {
  filters.academic_year_id = ''
  filters.grade_id = ''
  filters.exam_type_id = ''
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

function openCreatePage() {
  router.visit(route('exam.schedules.create'))
}

const tableData = computed(() => props.schedules?.data || [])
const paginationLinks = computed(() => props.schedules?.links || [])
const currentPage = computed(() => props.schedules?.current_page || 1)
const perPage = computed(() => props.schedules?.per_page || filters.per_page)

function openConfirmPublish(row) {
  confirmTarget.value = row
  confirmAction.value = 'publish'
  showConfirmModal.value = true
}

function openConfirmDraft(row) {
  confirmTarget.value = row
  confirmAction.value = 'draft'
  showConfirmModal.value = true
}

function executeToggle() {
  if (confirmTarget.value) {
    router.post(route('exam.schedules.toggle-publish', confirmTarget.value.id))
  }
  showConfirmModal.value = false
  confirmTarget.value = null
}
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6 relative">

      <div v-if="loading" class="absolute inset-0 bg-white/60 flex items-center justify-center z-10">
        <div class="text-slate-600 text-sm">Loading...</div>
      </div>

      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">Exam Schedules</h1>
          <p class="text-sm text-slate-500">Manage exam schedules per grade and exam type</p>
        </div>
        <button @click="openCreatePage"
          class="rounded-lg bg-indigo-600 px-4 py-2 text-white text-sm hover:bg-indigo-700">
          + Create Schedule
        </button>
      </div>

      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <div class="md:col-span-3">
            <label class="mb-1 block text-sm font-medium text-slate-500">Academic Year</label>
            <select v-model="filters.academic_year_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
              :class="filters.academic_year_id ? 'text-slate-700 font-medium' : 'text-slate-400'">
              <option value="" class="text-slate-400">Select Academic Year</option>
              <option v-for="y in years" :key="y.id" :value="y.id" class="text-slate-700">{{ y.name }}</option>
            </select>
          </div>

          <div class="md:col-span-3">
            <label class="mb-1 block text-sm font-medium text-slate-500">Grade / Class</label>
            <select v-model="filters.grade_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
              :class="filters.grade_id ? 'text-slate-700 font-medium' : 'text-slate-400'">
              <option value="" class="text-slate-400">Select Grade</option>
              <option v-for="g in grades" :key="g.id" :value="g.id" class="text-slate-700">{{ g.name }}</option>
            </select>
          </div>

          <div class="md:col-span-3">
            <label class="mb-1 block text-sm font-medium text-slate-500">Exam Type</label>
            <select v-model="filters.exam_type_id"
              class="w-full rounded-lg border px-3 py-2 text-sm"
              :class="filters.exam_type_id ? 'text-slate-700 font-medium' : 'text-slate-400'">
              <option value="" class="text-slate-400">Select Exam Type</option>
              <option v-for="et in examTypes" :key="et.id" :value="et.id" class="text-slate-700">{{ et.name }}</option>
            </select>
          </div>

          <div class="md:col-span-1">
            <label class="mb-1 block text-sm font-medium text-slate-500">Rows</label>
            <select v-model="filters.per_page" class="w-full rounded-lg border px-2 py-2 text-sm text-slate-700">
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </div>

          <div class="md:col-span-2 flex gap-2 items-end">
            <button @click="applyFilters"
              class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">
              Apply
            </button>
            <button @click="resetFilters"
              class="w-full rounded-lg border px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">
              Reset
            </button>
          </div>

        </div>
      </div>

      <div class="overflow-hidden rounded-xl border bg-white">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-100">
              <tr>
                <th class="px-4 py-3 text-left">#</th>
                <th class="px-4 py-3 text-left">Exam Type</th>
                <th class="px-4 py-3 text-left">Grade</th>
                <th class="px-4 py-3 text-left">Academic Year</th>
                <th class="px-4 py-3 text-left">Start Date</th>
                <th class="px-4 py-3 text-left">End Date</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, index) in tableData" :key="row.id"
                class="border-t hover:bg-slate-50">
                <td class="px-4 py-3">{{ ((currentPage - 1) * perPage) + index + 1 }}</td>
                <td class="px-4 py-3 font-medium">{{ row.exam_type?.name }}</td>
                <td class="px-4 py-3">{{ row.grade?.name }}</td>
                <td class="px-4 py-3">{{ row.academic_year?.name }}</td>
                <td class="px-4 py-3">{{ row.start_date }}</td>
                <td class="px-4 py-3">{{ row.end_date }}</td>
                <td class="px-4 py-3 text-center">
                  <span v-if="row.is_published"
                    class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">
                    <i class="fas fa-check-circle"></i> Published
                  </span>
                  <span v-else
                    class="inline-flex items-center gap-1.5 rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-700">
                    <i class="fas fa-pen"></i> Draft
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-1">
                    <button v-if="!row.is_published"
                      @click="openConfirmPublish(row)"
                      class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs text-green-600 hover:bg-slate-200"
                      title="Publish">
                      <i class="fas fa-check-circle"></i>
                    </button>
                    <button v-if="row.is_published && !row.marks_exists"
                      @click="openConfirmDraft(row)"
                      class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs text-slate-600 hover:bg-slate-200"
                      title="Mark as draft">
                      <i class="fas fa-pen"></i>
                    </button>
                    <button v-if="!row.marks_exists"
                      @click="router.visit(route('exam.schedules.edit', row.id))"
                      class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs text-slate-600 hover:bg-slate-100"
                      title="Edit schedule">
                      <i class="fas fa-edit"></i>
                    </button>
                    <span v-else
                      class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs text-slate-400 cursor-not-allowed"
                      title="Cannot edit — marks have already been entered">
                      <i class="fas fa-lock"></i>
                    </span>
                  </div>
                </td>
              </tr>
              <tr v-if="tableData.length === 0">
                <td colspan="8" class="py-10 text-center text-slate-500">No exam schedules found.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">
          <div class="text-sm text-gray-600">
            Showing <span class="font-medium">{{ schedules.from || 0 }}</span>
            to <span class="font-medium">{{ schedules.to || 0 }}</span>
            of <span class="font-medium">{{ schedules.total }}</span> results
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

    <Modal :show="showConfirmModal" @close="showConfirmModal = false">
      <div class="sm:flex sm:items-start">
        <div class="mx-auto flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-amber-100 sm:mx-0 sm:h-10 sm:w-10">
          <i class="fas fa-exclamation-triangle text-amber-600"></i>
        </div>
        <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
          <h3 class="text-base font-semibold leading-6 text-slate-900">
            {{ confirmAction === 'publish' ? 'Publish Schedule' : 'Mark as Draft' }}
          </h3>
          <div class="mt-2">
            <p class="text-sm text-slate-500">
              Do you really want to mark this schedule as
              <strong>{{ confirmAction === 'publish' ? 'published' : 'draft' }}</strong>?
            </p>
          </div>
        </div>
      </div>
      <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse sm:gap-3">
        <button @click="executeToggle"
          class="inline-flex w-full justify-center rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm sm:w-auto"
          :class="confirmAction === 'publish' ? 'bg-indigo-600 hover:bg-indigo-500' : 'bg-amber-500 hover:bg-amber-400'">
          {{ confirmAction === 'publish' ? 'Publish' : 'Draft' }}
        </button>
        <button @click="showConfirmModal = false"
          class="mt-3 inline-flex w-full justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 sm:mt-0 sm:w-auto">
          Cancel
        </button>
      </div>
    </Modal>
  </AuthenticatedLayout>
</template>
