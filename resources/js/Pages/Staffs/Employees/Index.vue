<script setup>
import { router } from '@inertiajs/vue3'
import { ref ,computed} from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import DeleteModal from './DeleteModal.vue'

const props = defineProps({
    employees: Object,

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
const perPage = ref(props.filters?.per_page || 10)

const canDelete = computed(() => permissions.value?.delete !== false)
const deleteItem = ref(null)

const openDeleteModal = (item) => (deleteItem.value = item)
const applyFilters = () => {
    router.get(
        route('employees.index'),
        {
            search: search.value,
            position: position.value,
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
    perPage.value = 10

    router.get(
        route('employees.index'),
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
                        Employee Management
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Manage school employees
                    </p>
                </div>

                <button @click="router.visit(route('employees.create'))"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700">
                    <i class="fas fa-plus"></i>
                    Add Employee
                </button>
            </div>

            <!-- Filters -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-4 gap-4 lg:grid-cols-12">

                    <!-- Search -->
                    <div class="lg:col-span-5">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Search
                        </label>

                        <input v-model="search" type="text" placeholder="Name, Phone or Email..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <!-- Position -->
                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Position
                        </label>

                        <select v-model="position"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Positions</option>

                            <option v-for="item in positions" :key="item" :value="item">
                                {{ item }}
                            </option>
                        </select>
                    </div>

                    <!-- Per Page -->
                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Rows Per Page
                        </label>

                        <select v-model="perPage"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <!-- Buttons -->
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
                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    SN
                                </th>
                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Name
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Address
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Phone
                                </th>



                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Position
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Status
                                </th>

                                <th
                                    class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 bg-white">
                            <tr v-for="(employee, index) in employees.data" :key="employee.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    {{
                                        ((employees.current_page - 1) * employees.per_page)
                                        + index + 1
                                    }}
                                </td>

                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ employee.name }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{
                                        (
                                            [employee.province?.province_name, employee.district?.district_name]
                                                .filter(Boolean)
                                                .join(' ') +
                                    (employee.municipality?.municipality_name
                                    ? ', ' + employee.municipality.municipality_name
                                    : '')
                                    ) || '-'
                                    }} </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ employee.phone }}
                                </td>



                                <td class="px-6 py-4">
                                    <span
                                        class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
                                        {{ employee.position }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium" :class="{
                                        'bg-green-100 text-green-700': employee.status === 'active',
                                        'bg-red-100 text-red-700': employee.status === 'resigned',
                                        'bg-yellow-100 text-yellow-700': employee.status === 'pending',
                                        'bg-red-100 text-red-500': employee.status === 'suspended'
                                    }">
                                        {{ employee.status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">

                                        <button @click="router.visit(route('employees.show', employee.id))"
                                            class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm text-blue-500 hover:bg-blue-100">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button @click="router.visit(route('employees.edit', employee.id))"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>

                                        <button
                                v-if="canDelete"
                               class="rounded-lg text-red-700 border border-red-300 px-3 py-1.5 text-sm hover:bg-red-100"
                                @click="openDeleteModal(employee)"
                                title="Delete"
                            >

                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!employees.data.length">
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    No employee found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    class="flex flex-col gap-4 border-t border-gray-200 px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{ employees.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ employees.to || 0 }}</span>
                        of
                        <span class="font-medium">{{ employees.total }}</span>
                        results
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in employees.links" :key="link.label">
                            <button v-if="link.url" @click="router.visit(link.url)" v-html="link.label"
                                class="rounded-lg border px-3 py-2 text-sm transition" :class="link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                                    " />

                            <span v-else v-html="link.label"
                                class="rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-400" />
                        </template>
                    </div>
                </div>
            </div>
        </div>
        <DeleteModal v-if="deleteItem" :item="deleteItem" @close="deleteItem = null" />
    </AuthenticatedLayout>
</template>