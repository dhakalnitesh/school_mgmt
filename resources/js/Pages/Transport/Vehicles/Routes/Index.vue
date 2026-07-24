<script setup>
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'
import DeleteModal from './DeleteModal.vue'

const props = defineProps({
    routes: Object,
    vehicles: Array,
    assigned_vehicle_ids: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({})
    }
})

const search = ref(props.filters?.search || '')
const status = ref(props.filters?.status || '')
const perPage = ref(props.filters?.per_page || 10)

const showCreateModal = ref(false)
const showEditModal = ref(false)

const selectedRoute = ref(null)
const deleteItem = ref(null)

/* OPEN EDIT */
const openEdit = (item) => {
    selectedRoute.value = item
    showEditModal.value = true
}

/* OPEN DELETE */
const openDeleteModal = (item) => {
    deleteItem.value = item
}

/* REFRESH */
const refreshData = () => {
    router.reload({
        only: ['routes', 'vehicles', 'assigned_vehicle_ids'],
    })
}

/* FILTERS */
const applyFilters = () => {
    router.get(
        route('routes.index'),
        {
            search: search.value,
            status: status.value,
            per_page: perPage.value,
        },
        {
            preserveState: true,
            replace: true,
        }
    )
}

/* RESET */
const resetFilters = () => {
    search.value = ''
    status.value = ''
    perPage.value = 10

    router.get(
        route('transport-routes.index'),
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

            <!-- HEADER -->
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Transport Routes
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Manage routes for vehicles
                    </p>
                </div>

                <button
                    @click="showCreateModal = true"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    <i class="fas fa-plus"></i>
                    Add Route
                </button>
            </div>

            <!-- FILTERS -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-4 gap-4 lg:grid-cols-12">

                    <!-- SEARCH -->
                    <div class="lg:col-span-5">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Search
                        </label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Route name, start, end..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5"
                        />
                    </div>

                    <!-- STATUS -->
                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Status
                        </label>
                        <select
                            v-model="status"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5"
                        >
                            <option value="">All</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <!-- PER PAGE -->
                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Rows Per Page
                        </label>
                        <select
                            v-model="perPage"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <!-- BUTTONS -->
                    <div class="flex items-end gap-2 lg:col-span-3">
                        <button
                            @click="applyFilters"
                            class="flex-1 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700"
                        >
                            Apply Filter
                        </button>

                        <button
                            @click="resetFilters"
                            class="rounded-lg border border-gray-300 px-7 py-2.5 text-sm font-medium hover:bg-gray-200"
                        >
                            Reset
                        </button>
                    </div>

                </div>
            </div>

            <!-- TABLE -->
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">

                        <!-- HEAD -->
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-600">
                                    SN
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-600">
                                    Route Name
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-600">
                                    Start Point
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-600">
                                    End Point
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-600">
                                    Vehicle
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-gray-600">
                                    Status
                                </th>

                                <th class="px-6 py-4 text-right text-xs font-semibold uppercase text-gray-600">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <!-- BODY -->
                        <tbody class="divide-y divide-gray-100 bg-white">

                            <tr v-for="(routeItem, index) in routes.data" :key="routeItem.id" class="hover:bg-gray-50">

                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ ((routes.current_page - 1) * routes.per_page) + index + 1 }}
                                </td>

                                <td class="px-6 py-4 text-gray-900 font-medium">
                                    {{ routeItem.name }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ routeItem.start_point }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ routeItem.end_point }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ routeItem.vehicle?.vehicle_number || '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="routeItem.status
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-red-100 text-red-700'"
                                    >
                                        {{ routeItem.status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">

                                        <button
                                            @click="openEdit(routeItem)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-200"
                                        >
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>

                                        <button
                                            @click="openDeleteModal(routeItem)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </div>
                                </td>

                            </tr>

                            <tr v-if="!routes.data.length">
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    No routes found.
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">

                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{ routes.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ routes.to || 0 }}</span>
                        of
                        <span class="font-medium">{{ routes.total }}</span>
                        results
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in routes.links" :key="link.label">
                            <button v-if="link.url" @click="router.visit(link.url)" v-html="link.label"
                                class="rounded-lg border px-2.5 py-1.5 text-xs"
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

        <!-- MODALS -->
        <CreateModal
            :show="showCreateModal"
            :vehicles="vehicles"
            :assigned_vehicle_ids="assigned_vehicle_ids"
            @close="showCreateModal = false"
            @saved="refreshData"
        />

        <EditModal
            :show="showEditModal"
            :route="selectedRoute"
            :vehicles="vehicles"
            :assigned_vehicle_ids="assigned_vehicle_ids"
            @close="showEditModal = false"
            @refresh="refreshData"
        />

        <DeleteModal
            v-if="deleteItem"
            :item="deleteItem"
            @close="deleteItem = null"
        />

    </AuthenticatedLayout>
</template> 