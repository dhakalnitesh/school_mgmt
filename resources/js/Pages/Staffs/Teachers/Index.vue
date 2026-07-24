<script setup>
import { router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import DeleteModal from './DeleteModal.vue'

const props = defineProps({
    teachers: Object,
    positions: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({})
    },
    can: { type: Object, default: () => ({}) },
})

const permissions = computed(() => {
    const c = props.can && Object.keys(props.can).length ? props.can : null
    const a = props.abilities && Object.keys(props.abilities).length ? props.abilities : null
    return c ?? a ?? { create: true, edit: true, delete: true }
})

const search = ref(props.filters?.search || '')
const position = ref(props.filters?.position || '')
const status = ref(props.filters?.status || '')
const employmentType = ref(props.filters?.employment_type || '')
const perPage = ref(props.filters?.per_page || 10)

const canDelete = computed(() => permissions.value?.delete !== false)
const deleteItem = ref(null)

const openDeleteModal = (item) => (deleteItem.value = item)

const stats = computed(() => {
    const all = props.teachers?.data || []
    return {
        total: props.teachers?.total || 0,
        active: all.filter(t => t.status === 'active').length,
        contract: all.filter(t => t.employment_type === 'contract' || t.employment_type === 'temporary').length,
        fullTime: all.filter(t => t.employment_type === 'full_time').length,
    }
})

const applyFilters = () => {
    router.get(
        route('teachers.index'),
        {
            search: search.value,
            position: position.value,
            status: status.value,
            employment_type: employmentType.value,
            per_page: perPage.value,
        },
        {
            preserveState: true,
            replace: true,
        }
    )
}

const resetFilters = () => {
    search.value = ''
    position.value = ''
    status.value = ''
    employmentType.value = ''
    perPage.value = 10

    router.get(
        route('teachers.index'),
        {},
        {
            preserveState: true,
            replace: true,
        }
    )
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Teacher Management
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Manage teaching staff
                    </p>
                </div>

                <button @click="router.visit(route('teachers.create'))"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700">
                    <i class="fas fa-plus"></i>
                    Add Teacher
                </button>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Teachers</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ stats.total }}</p>
                </div>
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-green-600">Active</p>
                    <p class="mt-1 text-2xl font-bold text-green-700">{{ stats.active }}</p>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-blue-600">Full Time</p>
                    <p class="mt-1 text-2xl font-bold text-blue-700">{{ stats.fullTime }}</p>
                </div>
                <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-yellow-600">Contract/Temp</p>
                    <p class="mt-1 text-2xl font-bold text-yellow-700">{{ stats.contract }}</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-3">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Search</label>
                        <input v-model="search" type="text" placeholder="Name, Phone, Email or Code..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Position</label>
                        <select v-model="position"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Positions</option>
                            <option v-for="item in positions" :key="item" :value="item">{{ item }}</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Status</label>
                        <select v-model="status"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="inactive">Inactive</option>
                            <option value="resigned">Resigned</option>
                            <option value="terminated">Terminated</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">Employment Type</label>
                        <select v-model="employmentType"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Types</option>
                            <option value="full_time">Full Time</option>
                            <option value="part_time">Part Time</option>
                            <option value="contract">Contract</option>
                            <option value="temporary">Temporary</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2 lg:col-span-3">
                        <button @click="applyFilters"
                            class="flex-1 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                            Apply Filter
                        </button>
                        <button @click="resetFilters"
                            class="rounded-lg border border-gray-300 px-7 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-200">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">SN</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Teacher</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Code</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Phone</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Position</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Type</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Status</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            <tr v-for="(teacher, index) in teachers.data" :key="teacher.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    {{ ((teachers.current_page - 1) * teachers.per_page) + index + 1 }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">
                                            {{ teacher.name?.charAt(0) || 'T' }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900">{{ teacher.name }}</p>
                                            <p class="text-xs text-gray-500">{{ teacher.email || '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ teacher.employee_code || '-' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ teacher.phone || '-' }}</td>
                                <td class="px-6 py-4">
                                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
                                        {{ teacher.position || 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600 capitalize">{{ teacher.employment_type?.replace('_', ' ') }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium"
                                        :class="{
                                            'bg-green-100 text-green-700': teacher.status === 'active',
                                            'bg-red-100 text-red-700': teacher.status === 'resigned' || teacher.status === 'terminated',
                                            'bg-yellow-100 text-yellow-700': teacher.status === 'pending',
                                            'bg-red-100 text-red-500': teacher.status === 'suspended',
                                            'bg-gray-100 text-gray-600': teacher.status === 'inactive' || teacher.status === 'retired',
                                        }">
                                        {{ teacher.status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button @click="router.visit(route('teachers.show', teacher.id))"
                                            class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm text-blue-500 hover:bg-blue-100">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button @click="router.visit(route('teachers.edit', teacher.id))"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button v-if="canDelete"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                                            @click="openDeleteModal(teacher)">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!teachers.data.length">
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    No teachers found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{ teachers.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ teachers.to || 0 }}</span>
                        of
                        <span class="font-medium">{{ teachers.total }}</span>
                        results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in teachers.links" :key="link.label">
                            <button v-if="link.url" @click="router.visit(link.url)" v-html="link.label"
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
        <DeleteModal v-if="deleteItem" :item="deleteItem" @close="deleteItem = null" />
    </AuthenticatedLayout>
</template>
