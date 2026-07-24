<script setup>
import { router } from '@inertiajs/vue3'
import { ref, watch, onMounted, nextTick } from 'vue'

import CreateModal from './CreateModal.vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import EditModal from './EditModal.vue'
const props = defineProps({
    academicYears: Object,
    filters: Object,
})



onMounted(async () => {
    await nextTick()

    if (!window.$ || !$.fn.nepaliDatePicker) {
        console.error('Nepali DatePicker not loaded')
        return
    }

    $(startDate.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        onChange() {
            startDate.value = this.value
        },
    })

    $(endDate.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        onChange() {
            endDate.value = this.value
        },
    })

})

const showCreateModal = ref(false)

const showEditModal = ref(false)
const selectedAcademicYear = ref(null)
const openEdit = (year) => {
    selectedAcademicYear.value = year
    showEditModal.value = true
}

const search = ref(props.filters.search || '')
const startDate = ref(props.filters.start_date || '')
const endDate = ref(props.filters.end_date || '')
const perPage = ref(props.filters.per_page || 10)

const applyFilters = () => {
    // console.log("The dates are: ", startDateInput.value.value, endDateInput.value.value);
  
    router.get(
        route('academicYear.index'),
        {

            search: search.value,
            start_date: startDate.value.value,
            end_date: endDate.value.value,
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
    startDate.value.value = ''
    endDate.value.value  = ''
    
    perPage.value = 10


    router.get(
        route('academicYear.index'),
        {
            per_page: 10,
        },
        {
            preserveState: true,
            replace: true,
        }
    )
}

const refreshData = () => {
    router.reload({
        only: ['academicYears'],
    })
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Academic Years
                    </h1>

                    <p class="text-sm text-slate-500">
                        Manage academic years
                    </p>
                </div>

                <button @click="showCreateModal = true"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    + Academic Year
                </button>
            </div>

            <!-- FILTERS -->
            <div class="col-span-2 rounded-xl border bg-white p-4">
                <div class="flex flex-wrap items-end gap-4">

                    <!-- Search -->
                    <div class="min-w-[220px] flex-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Search
                        </label>

                        <input v-model="search" type="text" placeholder="Search academic year..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                    </div>

                    <!-- Start Date -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Start Date (in BS)
                        </label>

                        <input ref="startDate" type="text" readonly placeholder="Select date"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                    </div>

                    <!-- End Date -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            End Date(in BS)
                        </label>

                        <input ref="endDate" type="text" readonly placeholder="Select date"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                    </div>

                    <!-- Per Page -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Rows
                        </label>

                        <select v-model="perPage"
                            class="rounded-lg border border-slate-300 px-7 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>

                    <!-- Apply Button -->
                    <div>
                        <button @click="applyFilters" type="button"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Apply
                        </button>
                    </div>

                    <!-- Reset Button -->
                    <div>
                        <button @click="resetFilters" type="button"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Reset
                        </button>
                    </div>

                </div>
            </div>

            <!-- TABLE -->
            <div class="overflow-hidden rounded-xl border bg-white">

                <div class="overflow-x-auto">
                    <table class="min-w-full">

                        <thead class="bg-slate-50">
                            <tr>

                                <th class="px-4 py-3 text-left text-sm font-semibold">
                                    #
                                </th>

                                <th class="px-4 py-3 text-left text-sm font-semibold">
                                    Name
                                </th>

                                <th class="px-4 py-3 text-left text-sm font-semibold">
                                    Start Miti
                                </th>

                                <th class="px-4 py-3 text-left text-sm font-semibold">
                                    End Miti
                                </th>

                                <!-- <th class="px-4 py-3 text-left text-sm font-semibold">
                                Start Date
                            </th>

                            <th class="px-4 py-3 text-left text-sm font-semibold">
                                End Date
                            </th> -->

                                <th class="px-4 py-3 text-left text-sm font-semibold">
                                    Status
                                </th>

                                <th class="px-4 py-3 text-left text-sm font-semibold">
                                    Actions
                                </th>

                            </tr>
                        </thead>

                        <tbody>

                            <tr v-for="(year, index) in academicYears.data" :key="year.id"
                                class="border-t hover:bg-slate-50">

                                <td class="px-4 py-3 text-sm">
                                    {{
                                        ((academicYears.current_page - 1)
                                            * academicYears.per_page)
                                        + index + 1
                                    }}
                                </td>

                                <td class="px-4 py-3 text-sm font-medium">
                                    {{ year.name }}
                                </td>

                                <td class="px-4 py-3 text-sm">
                                    {{ year.start_miti }}
                                </td>

                                <td class="px-4 py-3 text-sm">
                                    {{ year.end_miti }}
                                </td>

                                <!-- <td class="px-4 py-3 text-sm">
                                {{ year.start_date }}
                            </td>

                            <td class="px-4 py-3 text-sm">
                                {{ year.end_date }}
                            </td> -->

                                <td class="px-4 py-3">
                                    <span v-if="year.is_active"
                                        class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>

                                    <span v-else
                                        class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                                        Inactive
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2">

                                        <!-- EDIT -->
                                        <button @click="openEdit(year)"
                                            class="flex items-center gap-1 rounded-xl  px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-200">
                                            <i class="fa-solid fa-pen-to-square"></i>

                                        </button>

                                        <!-- DELETE -->
                                        <!-- <button
                                                @click="deleteGrade(item)"
                                                class="flex items-center gap-1 rounded-xl px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-200"
                                            >
                                                <i class="fa-solid fa-trash"></i>
                                               
                                            </button> -->

                                    </div>
                                </td>

                            </tr>

                            <tr v-if="!academicYears.data.length">
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
                                    No academic years found.
                                </td>
                            </tr>

                        </tbody>

                    </table>
                </div>

                <!-- FOOTER -->
                <div
                    class="flex flex-col gap-4 border-t bg-slate-50 px-4 py-3 md:flex-row md:items-center md:justify-between">

                    <div class="text-sm text-slate-600">
                        Showing
                        {{ academicYears.from ?? 0 }}
                        -
                        {{ academicYears.to ?? 0 }}
                        of
                        {{ academicYears.total }}
                        records
                    </div>

                    <!-- Pagination -->
                    <div class="flex flex-wrap gap-1">

                        <template v-for="link in academicYears.links" :key="link.label">
                            <button v-if="link.url" v-html="link.label" @click="router.visit(link.url)"
                                class="rounded-md border px-3 py-1 text-sm" :class="{
                                    'bg-indigo-600 text-white border-indigo-600':
                                        link.active
                                }" />
                        </template>

                    </div>

                </div>

            </div>

            <!-- CREATE MODAL -->
            <CreateModal :show="showCreateModal" @close="showCreateModal = false" @success="refreshData" />
            <EditModal :show="showEditModal" :academic-year="selectedAcademicYear" @close="showEditModal = false"
                @success="refreshData" />
        </div>
    </AuthenticatedLayout>
</template>