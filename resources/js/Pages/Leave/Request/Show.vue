<script setup>
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    leaveRequest: Object,
})

const back = () => router.visit(route('leave-requests.index'))

const statusColors = {
    pending: 'bg-yellow-50 text-yellow-700',
    approved: 'bg-green-50 text-green-700',
    rejected: 'bg-red-50 text-red-600',
    cancelled: 'bg-gray-100 text-gray-500',
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Leave Request Details</h1>
                    <p class="text-sm text-slate-500">View leave application</p>
                </div>
                <button
                    @click="back"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    <i class="fa-solid fa-arrow-left mr-1"></i> Back
                </button>
            </div>

            <!-- DETAILS -->
            <div class="rounded-xl border bg-white p-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    <!-- Requester Name -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Requester</label>
                        <p class="text-sm font-semibold text-slate-800">{{ leaveRequest.user_name }}</p>
                    </div>

                    <!-- User Type -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Type</label>
                        <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 capitalize">
                            {{ leaveRequest.user_type }}
                        </span>
                    </div>

                    <!-- Leave Type -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Leave Type</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.leave_type?.name ?? '-' }}</p>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Status</label>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                            :class="statusColors[leaveRequest.status]"
                        >
                            {{ leaveRequest.status }}
                        </span>
                    </div>

                    <!-- From Date -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">From Date (BS)</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.start_date_bs }}</p>
                    </div>

                    <!-- To Date -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">To Date (BS)</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.end_date_bs }}</p>
                    </div>

                    <!-- Total Days -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Total Days</label>
                        <p class="text-sm text-slate-800">
                            {{ leaveRequest.total_days }}
                            <span v-if="leaveRequest.is_half_day" class="text-xs text-slate-400">
                                (Half Day - {{ leaveRequest.half_day_period }})
                            </span>
                        </p>
                    </div>

                    <!-- Is Half Day -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Half Day</label>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="leaveRequest.is_half_day ? 'bg-blue-50 text-blue-700' : 'bg-gray-100 text-gray-500'"
                        >
                            {{ leaveRequest.is_half_day ? 'Yes' : 'No' }}
                        </span>
                    </div>

                    <!-- Reason -->
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-500">Reason</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.reason }}</p>
                    </div>

                    <!-- Reviewer -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Reviewed By</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.reviewer?.name ?? 'Not reviewed yet' }}</p>
                    </div>

                    <!-- Reviewed At -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Reviewed At</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.reviewed_at ?? '-' }}</p>
                    </div>

                    <!-- Reviewer Remarks -->
                    <div v-if="leaveRequest.reviewer_remarks" class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-500">Reviewer Remarks</label>
                        <p class="text-sm text-red-600">{{ leaveRequest.reviewer_remarks }}</p>
                    </div>

                    <!-- Created At -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Created At</label>
                        <p class="text-sm text-slate-800">{{ leaveRequest.created_at }}</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
