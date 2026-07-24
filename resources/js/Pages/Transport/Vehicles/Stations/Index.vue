<script setup>
import { router, usePage } from '@inertiajs/vue3'
import { ref, watch } from 'vue'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'
import DeleteModal from './DeleteModal.vue'

const props = defineProps({
    stations: Object,
    routes: Array,
    academicYears: Array,
    filters: {
        type: Object,
        default: () => ({})
    }
})

// To display the success message 
const page=usePage()
const successMessage = ref(page.props.flash?.success)
watch(
    () => page.props.flash?.success,
    (value) => {
        successMessage.value = value

        if (value) {
            setTimeout(() => {
                successMessage.value = null
            }, 3000)
        }
    }
)



const createKey = ref(0)
const editKey = ref(0)

const openCreate = () => {
    createKey.value++
    showCreateModal.value = true
}

const closeCreate = () => {
    showCreateModal.value = false
}

const openEdit = (station) => {
    editKey.value++
    selectedStation.value = station
    showEditModal.value = true
}

const closeEdit = () => {
    showEditModal.value = false
}
const search = ref(props.filters?.search || '')
const status = ref(props.filters?.status || '')
const perPage = ref(props.filters?.per_page || 10)

const showCreateModal = ref(false)
const showEditModal = ref(false)

const selectedStation = ref(null)
const deleteItem = ref(null)



const openDeleteModal = (station) => {
    deleteItem.value = station
}

const refreshData = () => {
    router.reload({
        only: ['stations'],
    })
}

const applyFilters = () => {
    router.get(
        route('stations.index'),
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

const resetFilters = () => {
    search.value = ''
    status.value = ''
    perPage.value = 10

    router.get(
        route('stations.index'),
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
                        Stations
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Manage transport route stations
                    </p>
                </div>

                <button
                    @click="openCreate"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700"
                >
                    <i class="fas fa-plus"></i>
                    Add Station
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

                        <input
                            v-model="search"
                            type="text"
                            placeholder="Station Name..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>

                    <!-- Status -->
                    <div class="lg:col-span-3">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Status
                        </label>

                        <select
                            v-model="status"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">
                                All Status
                            </option>

                            <option value="active">
                                Active
                            </option>

                            <option value="inactive">
                                Inactive
                            </option>
                        </select>
                    </div>

                    <!-- Per Page -->
                    <div class="lg:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Rows Per Page
                        </label>

                        <select
                            v-model="perPage"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-end gap-2 lg:col-span-2">
                        <button
                            @click="applyFilters"
                            class="flex-1 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700"
                        >
                            Apply
                        </button>

                        <button
                            @click="resetFilters"
                            class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-200"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </div>
<!-- This is to display success message  -->
 <div
    v-if="successMessage"
    class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-green-700"
>
    {{ successMessage }}
</div>
            <!-- Table -->
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    SN
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Station
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Route
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Academic Year
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Pickup Time
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Drop Time
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Fee
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Fee Plan
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Remarks
                                </th>

                                <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Status
                                </th>

                                <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 bg-white">
                            <tr
                                v-for="(station, index) in stations.data"
                                :key="station.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ ((stations.current_page - 1) * stations.per_page) + index + 1 }}
                                </td>

                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ station.name }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ station.route?.name || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ station.academic_year?.name || station.academicYear?.name || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ station.pickup_time || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ station.drop_time || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    Rs. {{ station.fee || 0 }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ station.fee_plan?.name || station.feePlan?.name || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ station.remarks || '-' }}
                                </td>

                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="{
                                            'bg-green-100 text-green-700': station.status === 'active',
                                            'bg-red-100 text-red-700': station.status === 'inactive'
                                        }"
                                    >
                                        {{ station.status }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button
                                            @click="openEdit(station)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300"
                                        >
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>

                                        <button
                                            @click="openDeleteModal(station)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!stations.data.length">
                                <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                    No stations found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{ stations.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ stations.to || 0 }}</span>
                        of
                        <span class="font-medium">{{ stations.total }}</span>
                        results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in stations.links" :key="link.label">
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

       <CreateModal
    :key="createKey"
    :show="showCreateModal"
    :routes="routes"
    :academic-years="academicYears"
    @close="closeCreate"
/>

<EditModal
    :key="editKey"
    :show="showEditModal"
    :station="selectedStation"
    :routes="routes"
    :academic-years="academicYears"
    @close="closeEdit"
    @refresh="refreshData"
/>

        <DeleteModal
            v-if="deleteItem"
            :item="deleteItem"
            @close="deleteItem = null"
        />
    </AuthenticatedLayout>
</template>