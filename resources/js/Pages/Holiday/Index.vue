<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import DeleteModal from './DeleteModal.vue'

const props = defineProps({
    holidays: Object,
    filters: Object,
    academicYears: Array,
})

const loading = ref(false)
const deleteItem = ref(null)

const page = usePage()

// const successMessage = ref(page.props.flash?.success)

// if (successMessage.value) {
//     setTimeout(() => (successMessage.value = null), 5000)
// }

watch(
    () => page.props.flash?.success,
    (val) => {
        if (val) successMessage.value = val

        setTimeout(() => {
            successMessage.value = null
        }, 5000)
    }
)

const filters = reactive({
    search: props.filters?.search || '',
    academic_year_id: props.filters?.academic_year_id || '',
    per_page: props.filters?.per_page || 10,
})

function applyFilters() {
    loading.value = true

    router.get(route('holidays.index'), filters, {
        preserveState: true,
        replace: true,
        onFinish: () => (loading.value = false),
    })
}

function resetFilters() {
    filters.search = ''
    filters.academic_year_id = ''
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
    router.visit(route('holidays.create'))
}

function show(row) {
    router.visit(route('holidays.show', row.id))
}

function edit(row) {
    router.visit(route('holidays.edit', row.id))
}

function openDeleteModal(row) {
    deleteItem.value = row
}

const paginationLinks = computed(() => props.holidays?.links || [])
</script>

<template>
    <AuthenticatedLayout>

        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">

                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Holidays
                    </h1>

                    <p class="text-sm text-slate-500">
                        Manage holiday records
                    </p>
                </div>

                <button
                    @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    + Add Holiday
                </button>

            </div>

            <!-- FILTER -->
            <div class="rounded-xl border bg-white p-4">

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                    <!-- SEARCH -->
                    <div class="md:col-span-7">

                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Search
                        </label>

                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="Search holiday..."
                            class="w-full rounded-lg border px-3 py-2 text-sm"
                        />

                    </div>

                    <!-- Academic Year -->
                    <div class="md:col-span-2">

                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Academic Year
                        </label>

                        <select
                            v-model="filters.academic_year_id"
                            class="w-full rounded-lg border px-3 py-2 text-sm"
                        >
                            <option value="">
                                All
                            </option>

                            <option
                                v-for="year in academicYears"
                                :key="year.id"
                                :value="year.id"
                            >
                                {{ year.name }}
                            </option>

                        </select>

                    </div>

                    <!-- Rows -->
                    <div class="md:col-span-1">

                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Rows
                        </label>

                        <select
                            v-model="filters.per_page"
                            class="w-full rounded-lg border px-2 py-2 text-sm"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>

                    </div>

                    <!-- BUTTONS -->
                    <div class="md:col-span-2 flex items-end gap-2">

                        <button
                            @click="applyFilters"
                            class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white"
                        >
                            Apply
                        </button>

                        <button
                            @click="resetFilters"
                            class="w-full rounded-lg border px-3 py-2 text-sm"
                        >
                            Reset
                        </button>

                    </div>

                </div>

            </div>

            <!-- SUCCESS MESSAGE -->
            <!-- <div
                v-if="successMessage"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ successMessage }}
            </div> -->

            <!-- TABLE -->
            <div class="rounded-xl border bg-white overflow-hidden">

                <div class="overflow-x-auto">

                    <table class="min-w-full text-sm">

                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">#</th>
                                <th class="px-4 py-3 text-left">Holiday</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-left">From</th>
                                <th class="px-4 py-3 text-left">To</th>
                                <th class="px-4 py-3 text-left">Days</th>
                                <th class="px-4 py-3 text-left">Paid</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr
                                v-for="(holiday, index) in holidays.data"
                                :key="holiday.id"
                                class="border-t hover:bg-slate-50"
                            >

                                <td class="px-4 py-3 text-slate-500">
                                    {{
                                        ((holidays.current_page - 1) *
                                            holidays.per_page) +
                                        index +
                                        1
                                    }}
                                </td>

                                <td class="px-4 py-3 font-medium text-slate-800">
                                    {{ holiday.title }}
                                </td>

                                <td class="px-4 py-3">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 capitalize">
                                        {{ holiday.holiday_type }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-slate-600">
                                    {{ holiday.academic_year?.name || '-' }}
                                </td>

                                <td class="px-4 py-3 text-slate-600">
                                    {{ holiday.from_date_bs }}
                                </td>

                                <td class="px-4 py-3 text-slate-600">
                                    {{ holiday.to_date_bs }}
                                </td>

                                <td class="px-4 py-3 text-slate-600">
                                    {{ holiday.total_days }}
                                </td>

                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-3 py-1 text-xs font-semibold"
                                        :class="holiday.is_paid ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'"
                                    >
                                        {{ holiday.is_paid ? 'Paid' : 'Unpaid' }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-right">

                                    <div class="flex justify-end gap-2">

                                        <button
                                            @click="show(holiday)"
                                            class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm text-blue-600 hover:bg-blue-100"
                                            title="View"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        <button
                                            @click="edit(holiday)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-200"
                                            title="Edit"
                                        >
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>

                                        <button
                                            @click="openDeleteModal(holiday)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                                            title="Delete"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </div>

                                </td>

                            </tr>

                            <tr v-if="holidays.data.length === 0">

                                <td
                                    colspan="9"
                                    class="py-10 text-center text-slate-500"
                                >
                                    No holidays found.
                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->
                <div
                    class="flex flex-col gap-4 border-t border-gray-200 px-6 py-4 md:flex-row md:items-center md:justify-between"
                >

                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">
                            {{ holidays.from || 0 }}
                        </span>
                        to
                        <span class="font-medium">
                            {{ holidays.to || 0 }}
                        </span>
                        of
                        <span class="font-medium">
                            {{ holidays.total }}
                        </span>
                        results
                    </div>

                    <div class="flex flex-wrap items-center gap-2">

                        <template
                            v-for="link in paginationLinks"
                            :key="link.label"
                        >

                            <button
                                v-if="link.url"
                                @click="goToPage(link.url)"
                                v-html="link.label"
                                class="rounded-lg border px-2.5 py-1.5 text-xs transition"
                                :class="
                                    link.active
                                        ? 'border-indigo-600 bg-indigo-600 text-white'
                                        : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                                "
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

        <DeleteModal
            v-if="deleteItem"
            :item="deleteItem"
            @close="deleteItem = null"
        />

    </AuthenticatedLayout>
</template>
