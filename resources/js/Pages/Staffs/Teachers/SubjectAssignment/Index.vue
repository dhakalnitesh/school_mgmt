<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import EditModal from './EditModal.vue'
import ShowModal from './ShowModal.vue'

const props = defineProps({
  assignments: Object,
  academicYears: Array,
  grades: Array,
  teachers: Array,
  filters: Object,
})

const page = usePage()
const loading = ref(false)
const showEdit = ref(false)
const showShow = ref(false)
const selected = ref(null)
const showItem = ref(null)
const cancelItem = ref(null)
const cancelReason = ref('')
const cancelError = ref('')

const successMessage = ref(page.props.flash?.success)
watch(() => page.props.flash?.success, (val) => {
  if (val) successMessage.value = val
  setTimeout(() => successMessage.value = null, 5000)
})

const filters = reactive({
  search: props.filters?.search || '',
  academic_year_id: props.filters?.academic_year_id || '',
  grade_id: props.filters?.grade_id || '',
  status: props.filters?.status || 'active',
  per_page: props.filters?.per_page || 10,
})

function applyFilters() {
  loading.value = true
  router.get(route('teacher-subject-assignment.index'), filters, {
    preserveState: true,
    replace: true,
    onFinish: () => (loading.value = false),
  })
}

function resetFilters() {
  filters.search = ''
  filters.academic_year_id = ''
  filters.grade_id = ''
  filters.status = 'active'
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

function goToCreate() {
  router.visit(route('teacher-subject-assignment.create'))
}

function openEdit(row) {
  selected.value = row
  showEdit.value = true
}

function openShow(row) {
  showItem.value = row
  showShow.value = true
}

const refreshData = () => {
  router.reload({ only: ['assignments'], preserveScroll: true })
}

function openCancel(row) {
  cancelItem.value = row
  cancelReason.value = ''
  cancelError.value = ''
}

function submitCancel() {
  if (!cancelReason.value.trim()) {
    cancelError.value = 'Cancel reason is required.'
    return
  }
  if (cancelReason.value.trim().length < 5) {
    cancelError.value = 'Please provide a more detailed reason (at least 5 characters).'
    return
  }
  if (!cancelItem.value) return

  router.post(route('teacher-subject-assignment.cancel', cancelItem.value.id), {
    cancel_reason: cancelReason.value,
  }, {
    preserveState: true,
    onSuccess: () => {
      cancelItem.value = null
      cancelReason.value = ''
      cancelError.value = ''
    },
  })
}

const paginationLinks = computed(() => props.assignments?.links || [])
const paginationInfo = computed(() => {
  const { from, to, total } = props.assignments || {}
  if (!total) return ''
  return `Showing ${from} to ${to} of ${total} results`
})
</script>

<template>
  <AuthenticatedLayout>
    <div class="space-y-6 relative">

      <div v-if="loading"
        class="absolute inset-0 bg-white/60 flex items-center justify-center z-10">
        <div class="text-slate-600 text-sm">Loading...</div>
      </div>

      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-800">Teacher Subject Assignments</h1>
        </div>
        <button @click="goToCreate"
          class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
          + Assign New
        </button>
      </div>

      <div class="rounded-xl border bg-white p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

          <div class="md:col-span-3">
            <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
            <input v-model="filters.search" type="text" placeholder="Search teacher, subject, grade..."
              class="w-full rounded-lg border px-3 py-2 text-sm" @keyup.enter="applyFilters" />
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
            <select v-model="filters.academic_year_id"
              class="w-full rounded-lg border px-3 py-2 text-sm">
              <option value="">All</option>
              <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700">Grade</label>
            <select v-model="filters.grade_id"
              class="w-full rounded-lg border px-3 py-2 text-sm">
              <option value="">All</option>
              <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
            <select v-model="filters.status"
              class="w-full rounded-lg border px-3 py-2 text-sm">
              <option value="active">Active</option>
              <option value="inactive">Cancelled</option>
            </select>
          </div>

          <div class="md:col-span-1">
            <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
            <select v-model="filters.per_page"
              class="w-full rounded-lg border px-2 py-2 text-sm">
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </div>

          <div class="md:col-span-2 flex items-end gap-2">
            <button @click="applyFilters"
              class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white">Apply</button>
            <button @click="resetFilters"
              class="w-full rounded-lg border px-3 py-2 text-sm">Reset</button>
          </div>

        </div>
      </div>

      <div v-if="successMessage" class="rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
        {{ successMessage }}
      </div>

      <div class="rounded-xl border bg-white overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-100">
              <tr>
                <th class="px-4 py-3 text-left w-12 text-gray-700">S.N</th>
                <th class="px-4 py-3 text-left text-gray-700">Grade</th>
                <th class="px-4 py-3 text-left text-gray-700">Section</th>
                <th class="px-4 py-3 text-left text-gray-700">Subject</th>
                <th class="px-4 py-3 text-left text-gray-700">Teacher</th>
                <th class="px-4 py-3 text-left text-gray-700">Shift</th>
                <th class="px-4 py-3 text-left text-gray-700">Periods/Week</th>
                <th class="px-4 py-3 text-left text-gray-700">Academic Year</th>
                <th class="px-4 py-3 text-left text-gray-700">Status</th>
                <th class="px-4 py-3 text-right text-gray-700">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(a, index) in assignments.data" :key="a.id"
                class="border-t hover:bg-slate-50">
                <td class="px-4 py-3">
                  {{ ((assignments.current_page - 1) * assignments.per_page) + index + 1 }}
                </td>
                <td class="px-4 py-3 font-medium">{{ a.grade?.name || '-' }}</td>
                <td class="px-4 py-3">{{ a.section?.name || 'All' }}</td>
                <td class="px-4 py-3">{{ a.subject?.name || '-' }}</td>
                <td class="px-4 py-3">{{ a.staff?.name || '-' }}</td>
                <td class="px-4 py-3">
                  <span v-if="a.shift"
                    class="inline-block rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium">
                    {{ a.shift }}
                  </span>
                  <span v-else class="text-slate-400">—</span>
                </td>
                <td class="px-4 py-3">{{ a.periods_per_week ?? '—' }}</td>
                <td class="px-4 py-3">{{ a.academic_year?.name || '-' }}</td>
                <td class="px-4 py-3">
                  <span v-if="a.status === 'active'"
                    class="inline-block rounded-full bg-green-100 text-green-700 px-2.5 py-0.5 text-xs font-medium">
                    Active
                  </span>
                  <span v-else
                    class="inline-block rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-medium">
                    Cancelled
                  </span>
                </td>
                <td class="px-4 py-3 text-right">
                  <div class="flex justify-end gap-2">
                    <button @click="openShow(a)"
                      class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-100"
                      title="View Details">
                      <i class="fa-regular fa-eye"></i>
                    </button>
                    <button v-if="a.status === 'active'" @click="openEdit(a)"
                      class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-100"
                      title="Edit">
                      <i class="fa-regular fa-pen-to-square"></i>
                    </button>
                    <button v-if="a.status === 'active'" @click="openCancel(a)"
                      class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                      title="Cancel Assignment">
                      <i class="fa-solid fa-ban"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="assignments.data.length === 0">
                <td colspan="10" class="py-10 text-center text-slate-500">
                  No data available in table
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex items-center justify-between gap-2 border-t bg-slate-50 px-4 py-3">
          <div v-if="paginationInfo" class="text-sm text-slate-500">{{ paginationInfo }}</div>
          <div class="flex flex-wrap gap-2">
            <button v-for="link in paginationLinks" :key="link.label"
              v-html="link.label"
              @click="goToPage(link.url)"
              class="rounded-md border px-3 py-1 text-sm"
              :class="{
                'bg-indigo-600 text-white border-indigo-600': link.active,
                'opacity-50 cursor-not-allowed': !link.url
              }" />
          </div>
        </div>
      </div>

    </div>

    <!-- Cancel Modal -->
    <transition name="fade">
      <div v-if="cancelItem"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
        @click.self="cancelItem = null">
        <div class="mx-4 w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
          <h3 class="text-lg font-semibold text-slate-800">Cancel Assignment</h3>
          <p class="mt-2 text-sm text-slate-500">
            Cancel <strong>{{ cancelItem.subject?.name }}</strong> assigned to <strong>{{ cancelItem.teacher?.name }}</strong>?
            This will mark it as inactive and preserve the record for history.
          </p>
          <div class="mt-4">
            <label class="mb-1 block text-sm font-medium text-slate-700">
              Cancel Reason <span class="text-red-500">*</span>
            </label>
            <textarea v-model="cancelReason" rows="3"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              placeholder="Why is this being cancelled? (required)"></textarea>
            <p v-if="cancelError" class="mt-1 text-xs text-red-500">{{ cancelError }}</p>
          </div>
          <div class="mt-6 flex justify-end gap-3">
            <button @click="cancelItem = null"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Close</button>
            <button @click="submitCancel"
              class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">
              Cancel Assignment
            </button>
          </div>
        </div>
      </div>
    </transition>

    <ShowModal
      :show="showShow"
      :assignment="showItem"
      @close="showShow = false" />

    <EditModal
      :show="showEdit"
      :assignment="selected"
      :teachers="teachers"
      :sections="selected?.grade_id ? (props.grades.find(g => g.id == selected.grade_id)?.sections || []) : []"
      @close="showEdit = false"
      @success="refreshData" />
  </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
