<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'

import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'

const props = defineProps({
    feeStructures: Object,
    feeTypes: Array,
    grades: Array,
    academicYears: Array,
    filters: Object,
    canDelete: Boolean,
})

const search = ref(props.filters?.search || '')
const filterFeeType = ref(props.filters?.fee_type_id || '')
const filterGrade = ref(props.filters?.grade_id || '')
const filterYear = ref(props.filters?.academic_year_id || '')
const perPage = ref(props.filters?.per_page || 10)
const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)
const deleting = ref(null)

const applyFilters = () => {
    router.get(route('fee.structures.index'), {
        search: search.value,
        fee_type_id: filterFeeType.value,
        grade_id: filterGrade.value,
        academic_year_id: filterYear.value,
        per_page: perPage.value,
    }, { preserveState: true, replace: true })
}

const resetFilters = () => {
    search.value = ''
    filterFeeType.value = ''
    filterGrade.value = ''
    filterYear.value = ''
    perPage.value = 10
    router.get(route('fee.structures.index'), {}, { preserveState: true, replace: true })
}

const openCreate = () => { showCreate.value = true }

const openEdit = (item) => {
    selected.value = item
    showEdit.value = true
}

const confirmDelete = (item) => { deleting.value = item }

const cancelDelete = () => { deleting.value = null }

const executeDelete = () => {
    if (!deleting.value) return
    router.delete(route('fee.structures.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null },
    })
}
</script>

<template>
    <Head title="Fee Structure" />
    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Fee Structure</h1>
                    <p class="text-sm text-slate-500">Assign fee amounts per grade and academic year</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">+ New Structure</button>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                    <div class="relative md:col-span-2">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input v-model="search" type="text" placeholder="Search..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500" />
                    </div>
                    <select v-model="filterFeeType" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-3">
                        <option value="">All Fee Types</option>
                        <option v-for="ft in feeTypes" :key="ft.id" :value="ft.id">{{ ft.name }}</option>
                    </select>
                    <select v-model="filterGrade" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
                        <option value="">All Grades</option>
                        <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                    </select>
                    <select v-model="filterYear" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
                        <option value="">All Years</option>
                        <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                    </select>
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
                        <select v-model="perPage" @change="applyFilters"
                            class="w-full rounded-lg border px-2 py-2 text-sm">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>
                    <div class="flex gap-2 md:col-span-2">
                        <button @click="applyFilters"
                            class="flex-1 rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">Apply</button>
                        <button @click="resetFilters"
                            class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Reset</button>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">S.N</th>
                                <th class="px-4 py-3 text-left">Fee Type</th>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in feeStructures.data" :key="item.id" class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500">{{ ((feeStructures.current_page - 1) * feeStructures.per_page) + index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ item.fee_type?.name || '-' }}</td>
                                <td class="px-4 py-3">{{ item.grade?.name || '-' }}</td>
                                <td class="px-4 py-3">{{ item.academic_year?.name || '-' }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-800">Rs. {{ Number(item.amount).toLocaleString() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(item)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button v-if="canDelete" @click="confirmDelete(item)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!feeStructures.data?.length">
                                <td colspan="6" class="py-10 text-center text-slate-500">No fee structures found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ feeStructures.from || 0 }}</span> to <span class="font-medium">{{ feeStructures.to || 0 }}</span> of <span class="font-medium">{{ feeStructures.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in feeStructures.links" :key="link.label">
                            <button v-if="link.url" @click="router.visit(link.url)" v-html="link.label"
                                class="rounded-lg border px-3 py-2 text-sm transition"
                                :class="link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" />
                            <span v-else v-html="link.label"
                                class="rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-400" />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <transition name="fade">
            <div v-if="deleting" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="cancelDelete">
                <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Delete Fee Structure</h3>
                    <p class="mt-2 text-sm text-slate-500">Delete this structure entry? This cannot be undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button @click="cancelDelete" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                        <button @click="executeDelete" class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Delete</button>
                    </div>
                </div>
            </div>
        </transition>

        <CreateModal :show="showCreate" :fee-types="feeTypes" :grades="grades" :academic-years="academicYears"
            @close="showCreate = false" @success="showCreate = false" />
        <EditModal :show="showEdit" :fee-structure="selected"
            @close="showEdit = false" @success="showEdit = false" />
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
