<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'

import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'

const props = defineProps({
    feeDiscounts: Object,
    studentCategories: Array,
    studentTypes: Array,
    academicYears: Array,
    filters: Object,
})

const search = ref(props.filters?.search || '')
const perPage = ref(props.filters?.per_page || 10)
const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)
const deleting = ref(null)

const applyFilters = () => {
    router.get(route('fee.discounts.index'), {
        search: search.value,
        per_page: perPage.value,
    }, { preserveState: true, replace: true })
}

const resetFilters = () => {
    search.value = ''
    perPage.value = 10
    router.get(route('fee.discounts.index'), {}, { preserveState: true, replace: true })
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
    router.delete(route('fee.discounts.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null },
    })
}

const appliedTo = (item) => {
    const parts = []
    if (item.student_category) parts.push(item.student_category.name)
    if (item.student_type) parts.push(item.student_type.name)
    return parts.length ? parts.join(', ') : 'All Students'
}
</script>

<template>
    <Head title="Fee Discounts" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Fee Discounts</h1>
                    <p class="text-sm text-slate-500">Manage concessions and discount rules</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    + New Discount
                </button>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="flex flex-col gap-3 md:flex-row md:items-end">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input v-model="search" type="text" placeholder="Search by name..."
                            class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500"
                            @keyup.enter="applyFilters" />
                    </div>
                    <div class="flex gap-2">
                        <button @click="applyFilters"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Search</button>
                        <button @click="resetFilters"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Reset</button>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">S.N</th>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-right">Value</th>
                                <th class="px-4 py-3 text-left">Applies To</th>
                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in feeDiscounts.data" :key="item.id" class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500">{{ ((feeDiscounts.current_page - 1) * feeDiscounts.per_page) + index + 1 }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ item.name }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-medium" :class="item.type === 'percentage' ? 'bg-purple-50 text-purple-700' : 'bg-amber-50 text-amber-700'">
                                        {{ item.type === 'percentage' ? 'Percentage' : 'Flat' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium">
                                    {{ item.type === 'percentage' ? item.value + '%' : 'Rs. ' + Number(item.value).toLocaleString() }}
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ appliedTo(item) }}</td>
                                <td class="px-4 py-3">
                                    <span v-if="item.academic_year" class="text-xs text-slate-600">{{ item.academic_year.name }}</span>
                                    <span v-else class="text-xs text-slate-400 italic">All Years</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="item.is_active ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'">
                                        {{ item.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(item)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button @click="confirmDelete(item)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!feeDiscounts.data?.length">
                                <td colspan="8" class="py-10 text-center text-slate-500">No discounts found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="feeDiscounts?.last_page > 1" class="flex flex-col gap-4 border-t px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ feeDiscounts.from || 0 }}</span> to <span class="font-medium">{{ feeDiscounts.to || 0 }}</span> of <span class="font-medium">{{ feeDiscounts.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in feeDiscounts.links" :key="link.label">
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
                    <h3 class="text-lg font-semibold text-slate-800">Delete Discount</h3>
                    <p class="mt-2 text-sm text-slate-500">Delete <strong>{{ deleting.name }}</strong>? This cannot be undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button @click="cancelDelete" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                        <button @click="executeDelete" class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Delete</button>
                    </div>
                </div>
            </div>
        </transition>

        <CreateModal :show="showCreate" :student-categories="studentCategories" :student-types="studentTypes" :academic-years="academicYears"
            @close="showCreate = false" @success="showCreate = false" />
        <EditModal :show="showEdit" :fee-discount="selected" :student-categories="studentCategories" :student-types="studentTypes" :academic-years="academicYears"
            @close="showEdit = false" @success="showEdit = false" />
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
