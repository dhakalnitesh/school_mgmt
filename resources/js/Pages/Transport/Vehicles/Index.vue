<script setup>
import { router, usePage } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'
import DeleteModal from './DeleteModal.vue'
const props = defineProps({
    vehicles: Object,
    drivers: Array,
    conductors: Array,
    filters: {
        type: Object,
        default: () => ({})
    }
})

// console.log(props.drivers)
// console.log(props.conductors)

// This is to show the success message for short period of time
const page = usePage()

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

const vehicleModalKey = ref(0)
const search = ref(props.filters?.search || '')
const vehicleType = ref(props.filters?.vehicle_type || '')
const perPage = ref(props.filters?.per_page || 10)

const showCreateModal = ref(false)
const showEditModal = ref(false)
const deleteItem = ref(null)
const openDeleteModal = (item) => (deleteItem.value = item)
const openEdit = (item) => {
    selectedVehicle.value = item
    showEditModal.value = true
}
const selectedVehicle = ref(null)

const refreshData = () => {
    router.reload({
        only: ['vehicles'],
    })
}

const applyFilters = () => {
    router.get(
        route('vehicles.index'),
        {
            search: search.value,
            vehicle_type: vehicleType.value,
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
    vehicleType.value = ''
    perPage.value = 10

    router.get(
        route('vehicles.index'),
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
                        Vehicles
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Manage transport vehicles
                    </p>
                </div>

                <button @click="showCreateModal = true"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700">
                    <i class="fas fa-plus"></i>
                    Add Vehicle
                </button>
            </div>

            <!-- Filters -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-4 gap-4 lg:grid-cols-12">
                    <!-- Search -->
                    <div class="lg:col-span-4">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Search
                        </label>

                        <input v-model="search" type="text" placeholder="Vehicle No, Driver, Conductor..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>



                    <!-- Vehicle Type -->
                    <div class="lg:col-span-3">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Vehicle Type
                        </label>

                        <select v-model="vehicleType"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">
                                All Types
                            </option>
                            <option value="Bus">
                                Bus
                            </option>
                            <option value="Van">
                                Van
                            </option>
                            <option value="Micro Bus">
                                Micro Bus
                            </option>
                            <option value="Car">
                                Car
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

            <!-- Success message Display -->
            <div v-if="successMessage" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-green-700">
                {{ successMessage }}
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
                                    Vehicle Number
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Driver
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Conductor
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Seat
                                </th>

                                <th
                                    class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Type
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
                            <tr v-for="(vehicle, index) in vehicles.data" :key="vehicle.id" class="hover:bg-gray-50">

                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ ((vehicles.current_page - 1) * vehicles.per_page) + index + 1 }}
                                </td>

                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ vehicle.vehicle_number }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ vehicle.driver?.name || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ vehicle.conductor?.name || '-' }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ vehicle.seat_capacity }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    {{ vehicle.vehicle_type }}
                                </td>

                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="{
                                        'bg-green-100 text-green-700': vehicle.status === 'active',
                                        'bg-red-100 text-red-700': vehicle.status === 'inactive',
                                        'bg-yellow-100 text-yellow-700': vehicle.status === 'maintenance'
                                    }">
                                        {{ vehicle.status }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(vehicle)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>

                                        <button
                                            class="rounded-lg text-red-700 border border-red-300 px-3 py-1.5 text-sm hover:bg-red-100"
                                            @click="openDeleteModal(vehicle)" title="Delete">

                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="!vehicles.data.length">
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    No vehicles found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="flex flex-col gap-4 border-t border-gray-200 px-4 py-3 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{ vehicles.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ vehicles.to || 0 }}</span>
                        of
                        <span class="font-medium">{{ vehicles.total }}</span>
                        results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in vehicles.links" :key="link.label">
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
        <CreateModal :key="vehicleModalKey" :show="showCreateModal" :drivers="props.drivers"
            :conductors="props.conductors" @close="showCreateModal = false" />

        <EditModal :show="showEditModal" :vehicle="selectedVehicle" :drivers="props.drivers"
            :conductors="props.conductors" @close="showEditModal = false" @refresh="refreshData" />

        <DeleteModal v-if="deleteItem" :item="deleteItem" @close="deleteItem = null" />

    </AuthenticatedLayout>
</template>