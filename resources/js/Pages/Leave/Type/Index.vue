<script setup>
import { ref, reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import DeleteModal from './DeleteModal.vue'

const props = defineProps({
    leaveTypes: Object,
    filters: Object,
})

const loading = ref(false)
const deleteItem = ref(null)

const filters = reactive({
    search: props.filters?.search || '',
    applies_to: props.filters?.applies_to || '',
    per_page: props.filters?.per_page || 10,
})

function applyFilters() {
    loading.value = true
    router.get(route('leave-types.index'), filters, {
        preserveState: true,
        replace: true,
        onFinish: () => (loading.value = false),
    })
}

function resetFilters() {
    filters.search = ''
    filters.applies_to = ''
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
    router.visit(route('leave-types.create'))
}

function edit(row) {
    router.visit(route('leave-types.edit', row.id))
}

function openDeleteModal(row) {
    deleteItem.value = row
}

function toggleActive(row) {
    router.patch(route('leave-types.toggle-active', row.id), {}, {
        preserveScroll: true,
    })
}

const paginationLinks = computed(() => props.leaveTypes?.links || [])

const appliesToOptions = [
    { value: '', label: 'All' },
    { value: 'staff', label: 'Staff' },
    { value: 'student', label: 'Student' },
    { value: 'both', label: 'Both' },
]
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Leave Types</h1>
                    <p class="text-sm text-slate-500">Configure types of leave available</p>
                </div>
                <button
                    @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    + Add Leave Type
                </button>
            </div>

            <!-- FILTER -->
            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-5">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="Search leave type..."
                            class="w-full rounded-lg border px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Applies To</label>
                        <select v-model="filters.applies_to" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option v-for="opt in appliesToOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
                        <select v-model="filters.per_page" class="w-full rounded-lg border px-2 py-2 text-sm">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </div>
                    <div class="md:col-span-3 flex items-end gap-2">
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
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Code</th>
                                <th class="px-4 py-3 text-left">Applies To</th>
                                <th class="px-4 py-3 text-left">Days/Year</th>
                                <th class="px-4 py-3 text-left">Paid</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(leaveType, index) in leaveTypes.data"
                                :key="leaveType.id"
                                class="border-t hover:bg-slate-50"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{ ((leaveTypes.current_page - 1) * leaveTypes.per_page) + index + 1 }}
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-800">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="inline-block h-3 w-3 rounded-full"
                                            :style="{ backgroundColor: leaveType.color }"
                                        ></span>
                                        {{ leaveType.name }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-mono font-semibold text-slate-600">
                                        {{ leaveType.code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 capitalize">
                                        {{ leaveType.applies_to }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ leaveType.days_per_year ?? 'Unlimited' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="leaveType.is_paid ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'"
                                    >
                                        {{ leaveType.is_paid ? 'Paid' : 'Unpaid' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <button
                                        @click="toggleActive(leaveType)"
                                        class="rounded-full px-3 py-1 text-xs font-semibold cursor-pointer"
                                        :class="leaveType.is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500'"
                                    >
                                        {{ leaveType.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            @click="edit(leaveType)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-200"
                                            title="Edit"
                                        >
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button
                                            @click="openDeleteModal(leaveType)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                                            title="Delete"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="leaveTypes.data.length === 0">
                                <td colspan="8" class="py-10 text-center text-slate-500">
                                    No leave types found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col gap-4 border-t border-gray-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ leaveTypes.from || 0 }}</span>
                        to <span class="font-medium">{{ leaveTypes.to || 0 }}</span>
                        of <span class="font-medium">{{ leaveTypes.total }}</span> results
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

        <DeleteModal v-if="deleteItem" :item="deleteItem" @close="deleteItem = null" />
    </AuthenticatedLayout>
</template>
