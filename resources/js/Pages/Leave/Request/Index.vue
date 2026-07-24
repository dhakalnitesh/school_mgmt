<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    leaveRequests: Object,
    filters: Object,
    leaveTypes: Array,
    staffList: Array,
    studentList: Array,
})

const loading = ref(false)
const rejectItem = ref(null)
const rejectRemarks = ref('')
const rejectProcessing = ref(false)

const filters = reactive({
    search: props.filters?.search || '',
    user_type: props.filters?.user_type || '',
    status: props.filters?.status || '',
    leave_type_id: props.filters?.leave_type_id || '',
    per_page: props.filters?.per_page || 10,
})

function applyFilters() {
    loading.value = true
    router.get(route('leave-requests.index'), filters, {
        preserveState: true,
        replace: true,
        onFinish: () => (loading.value = false),
    })
}

function resetFilters() {
    filters.search = ''
    filters.user_type = ''
    filters.status = ''
    filters.leave_type_id = ''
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
    router.visit(route('leave-requests.create'))
}

function show(row) {
    router.visit(route('leave-requests.show', row.id))
}

function approve(row) {
    if (!confirm('Approve this leave request?')) return
    router.post(route('leave-requests.approve', row.id), {}, {
        preserveScroll: true,
    })
}

function openRejectModal(row) {
    rejectItem.value = row
    rejectRemarks.value = ''
}

function submitReject() {
    if (!rejectRemarks.value || rejectRemarks.value.length < 5) return
    rejectProcessing.value = true
    router.post(route('leave-requests.reject', rejectItem.value.id), {
        reviewer_remarks: rejectRemarks.value,
    }, {
        preserveScroll: true,
        onFinish: () => {
            rejectProcessing.value = false
            rejectItem.value = null
            rejectRemarks.value = ''
        },
    })
}

function cancelRequest(row) {
    if (!confirm('Cancel this leave request?')) return
    router.post(route('leave-requests.cancel', row.id), {}, {
        preserveScroll: true,
    })
}

const paginationLinks = computed(() => props.leaveRequests?.links || [])

const statusColors = {
    pending: 'bg-yellow-50 text-yellow-700',
    approved: 'bg-green-50 text-green-700',
    rejected: 'bg-red-50 text-red-600',
    cancelled: 'bg-gray-100 text-gray-500',
}

function getUserName(request) {
    return request.user_name || '-'
}

function getLeaveTypeName(request) {
    return request.leave_type?.name ?? '-'
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Leave Requests</h1>
                    <p class="text-sm text-slate-500">Manage leave applications</p>
                </div>
                <button
                    @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    + New Leave Request
                </button>
            </div>

            <!-- FILTER -->
            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                    <!-- Search -->
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="Search by name..."
                            class="w-full rounded-lg border px-3 py-2 text-sm"
                        />
                    </div>

                    <!-- User Type -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">User Type</label>
                        <select v-model="filters.user_type" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option value="staff">Staff</option>
                            <option value="student">Student</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                        <select v-model="filters.status" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <!-- Leave Type -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Leave Type</label>
                        <select v-model="filters.leave_type_id" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option v-for="lt in leaveTypes" :key="lt.id" :value="lt.id">
                                {{ lt.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Rows -->
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
                        <select v-model="filters.per_page" class="w-full rounded-lg border px-2 py-2 text-sm">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </div>

                    <!-- Buttons -->
                    <div class="md:col-span-2 flex items-end gap-2">
                        <button @click="applyFilters" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white">
                            Apply
                        </button>
                        <button @click="resetFilters" class="w-full rounded-lg border px-3 py-2 text-sm">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- TABLE -->
            <div class="rounded-xl border bg-white overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">#</th>
                                <th class="px-4 py-3 text-left">Requester</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-left">Leave Type</th>
                                <th class="px-4 py-3 text-left">From</th>
                                <th class="px-4 py-3 text-left">To</th>
                                <th class="px-4 py-3 text-left">Days</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(request, index) in leaveRequests.data"
                                :key="request.id"
                                class="border-t hover:bg-slate-50"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{ ((leaveRequests.current_page - 1) * leaveRequests.per_page) + index + 1 }}
                                </td>
                                <td class="px-4 py-3">
                                    <div>
                                        <p class="font-medium text-slate-800">{{ getUserName(request) }}</p>
                                        <p class="text-xs text-slate-400 capitalize">{{ request.user_type }}</p>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 capitalize">
                                        {{ request.user_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ getLeaveTypeName(request) }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ request.start_date_bs }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ request.end_date_bs }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ request.total_days }}
                                    <span v-if="request.is_half_day" class="text-xs text-slate-400">(HD)</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                        :class="statusColors[request.status]"
                                    >
                                        {{ request.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-1">
                                        <button
                                            @click="show(request)"
                                            class="rounded-lg border border-blue-200 px-2 py-1 text-xs text-blue-600 hover:bg-blue-100"
                                            title="View"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button
                                            v-if="request.status === 'pending'"
                                            @click="approve(request)"
                                            class="rounded-lg border border-green-200 px-2 py-1 text-xs text-green-600 hover:bg-green-100"
                                            title="Approve"
                                        >
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                        <button
                                            v-if="request.status === 'pending'"
                                            @click="openRejectModal(request)"
                                            class="rounded-lg border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-100"
                                            title="Reject"
                                        >
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                        <button
                                            v-if="request.status === 'pending' || request.status === 'approved'"
                                            @click="cancelRequest(request)"
                                            class="rounded-lg border border-gray-300 px-2 py-1 text-xs text-gray-600 hover:bg-gray-100"
                                            title="Cancel"
                                        >
                                            <i class="fa-solid fa-ban"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="leaveRequests.data.length === 0">
                                <td colspan="9" class="py-10 text-center text-slate-500">
                                    No leave requests found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col gap-4 border-t border-gray-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ leaveRequests.from || 0 }}</span>
                        to <span class="font-medium">{{ leaveRequests.to || 0 }}</span>
                        of <span class="font-medium">{{ leaveRequests.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in paginationLinks" :key="link.label">
                            <button
                                v-if="link.url"
                                @click="goToPage(link.url)"
                                v-html="link.label"
                                class="rounded-lg border px-2.5 py-1.5 text-xs transition"
                                :class="link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                            />
                            <span
                                v-else
                                v-html="link.label"
                                class="rounded-lg border border-gray-200 bg-gray-100 px-2.5 py-1.5 text-xs text-gray-400"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- REJECT MODAL -->
        <div v-if="rejectItem" class="fixed inset-0 z-50 flex items-center justify-center">
            <div class="absolute inset-0 bg-black/50" @click="rejectItem = null"></div>
            <div class="relative mx-4 w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-red-600">Reject Leave Request</h3>
                    <button class="text-slate-400 hover:text-slate-600" @click="rejectItem = null">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <div class="space-y-4">
                    <p class="text-sm text-slate-600">
                        Rejecting leave for <span class="font-semibold">{{ rejectItem.user_name }}</span>
                        ({{ rejectItem.start_date_bs }} to {{ rejectItem.end_date_bs }})
                    </p>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Remarks <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            v-model="rejectRemarks"
                            rows="3"
                            placeholder="Reason for rejection..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                            @click="rejectItem = null"
                        >
                            Cancel
                        </button>
                        <button
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:opacity-50"
                            :disabled="rejectProcessing || rejectRemarks.length < 5"
                            @click="submitReject"
                        >
                            {{ rejectProcessing ? 'Rejecting...' : 'Reject' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
