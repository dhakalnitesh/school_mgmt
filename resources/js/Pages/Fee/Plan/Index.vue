<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'

import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'

const props = defineProps({
    plans: Object,
    services: Array,
    academicYears: Array,
    grades: Array,
    academicYearGrades: Object,
    filters: Object,
})

const search = ref(props.filters?.search || '')
const serviceFilter = ref(props.filters?.fee_service_id || '')
const academicYearFilter = ref(props.filters?.academic_year_id || '')
const gradeFilter = ref(props.filters?.grade_id || '')
const perPage = ref(props.filters?.per_page || 10)
const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)
const confirming = ref(null)

const applyFilters = () => {
    router.get(route('fee.plans.index'), {
        search: search.value,
        fee_service_id: serviceFilter.value,
        academic_year_id: academicYearFilter.value,
        grade_id: gradeFilter.value,
        per_page: perPage.value,
    }, { preserveState: true, replace: true })
}

const resetFilters = () => {
    search.value = ''
    serviceFilter.value = ''
    academicYearFilter.value = ''
    gradeFilter.value = ''
    perPage.value = 10
    router.get(route('fee.plans.index'), {}, { preserveState: true, replace: true })
}

const openCreate = () => { showCreate.value = true }

const openEdit = (item) => {
    selected.value = item
    showEdit.value = true
}

const confirmToggle = (item) => { confirming.value = item }
const cancelConfirm = () => { confirming.value = null }

let togglingId = null
const executeToggle = () => {
    if (!confirming.value) return
    togglingId = confirming.value.id
    confirming.value = null
    router.patch(route('fee.plans.toggle-active', togglingId), {
        preserveScroll: true,
    })
}

const statusBadge = (plan) => {
    const s = plan.effective_status || 'inactive'
    if (s === 'active') return { class: 'bg-green-50 text-green-700', label: 'Active' }
    if (s === 'upcoming') return { class: 'bg-yellow-50 text-yellow-700', label: 'Upcoming' }
    if (s === 'expired') return { class: 'bg-gray-100 text-gray-500', label: 'Expired' }
    return { class: 'bg-red-50 text-red-600', label: 'Inactive' }
}

const serviceName = (plan) => {
    return plan.fee_service?.name || '—'
}
</script>

<template>
    <Head title="Fee Plans" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Fee Plans</h1>
                    <p class="text-sm text-slate-500">Manage pricing plans per service</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    + New Plan
                </button>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-4">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                <input v-model="search" type="text" placeholder="Search..."
                                    class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500"
                                    @keyup.enter="applyFilters" />
                        </div>
                    </div>
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Service</label>
                        <select v-model="serviceFilter"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All Services</option>
                            <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
                        <select v-model="academicYearFilter"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All Years</option>
                            <option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Grade</label>
                        <select v-model="gradeFilter"
                            class="w-full rounded-lg border border-slate-300 px-1 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">All Grades</option>
                            <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
                        <select v-model="perPage"
                            class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 flex items-end gap-2">
                        <button @click="applyFilters"
                            class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">Search</button>
                        <button @click="resetFilters"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">Reset</button>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">S.N</th>
                                <th class="px-4 py-3 text-left">Service</th>

                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-right">Amount (Rs.)</th>
                                <th class="px-4 py-3 text-left">Frequency</th>
                                <th class="px-4 py-3 text-left">Effective From</th>
                                <th class="px-4 py-3 text-left">Effective To</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in plans.data" :key="item.id" class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500">{{ ((plans.current_page - 1) * plans.per_page) + index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                                        {{ serviceName(item) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ item.academic_year?.name || '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ item.grade?.name || '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono font-medium">{{ Number(item.amount).toFixed(2) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ item.billing_frequency }}</td>
                                <td class="px-4 py-3 font-mono text-sm">{{ item.effective_from_bs }}</td>
                                <td class="px-4 py-3 font-mono text-sm">{{ item.effective_to_bs || '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusBadge(item).class">
                                        {{ statusBadge(item).label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button v-if="item.effective_status !== 'expired' && item.fee_service?.code !== 'TRANSPORT'" @click="openEdit(item)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button v-if="item.effective_status !== 'expired' && item.fee_service?.code !== 'TRANSPORT'" @click="confirmToggle(item)"
                                            class="rounded-lg border px-3 py-1.5 text-sm"
                                            :class="item.is_active ? 'border-red-300 text-red-700 hover:bg-red-100' : 'border-green-300 text-green-700 hover:bg-green-100'"
                                            :title="item.is_active ? 'Deactivate' : 'Activate'">
                                            <i :class="item.is_active ? 'fa-solid fa-ban' : 'fa-solid fa-check'"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!plans.data?.length">
                                <td colspan="10" class="py-10 text-center text-slate-500">No plans found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ plans.from || 0 }}</span> to <span class="font-medium">{{ plans.to || 0 }}</span> of <span class="font-medium">{{ plans.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in plans.links" :key="link.label">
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
        <div v-if="confirming" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="cancelConfirm">
            <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-800">{{ confirming.is_active ? 'Deactivate' : 'Activate' }} Plan</h3>
                <p class="mt-2 text-sm text-slate-500">
                    <template v-if="confirming.is_active">
                        Deactivate <strong>{{ confirming.name }}</strong>? It will be hidden from enrollment options. Existing enrollments using this plan keep their historical pricing.
                    </template>
                    <template v-else>
                        Activate <strong>{{ confirming.name }}</strong>? Other active plans for this service will be deactivated automatically.
                    </template>
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button @click="cancelConfirm" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                    <button @click="executeToggle"
                        class="rounded-lg px-4 py-2 text-sm text-white"
                        :class="confirming.is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'">
                        {{ confirming.is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                </div>
            </div>
        </div>
        </transition>

        <CreateModal :show="showCreate" :services="services" :academicYears="academicYears" :grades="grades" :academicYearGrades="academicYearGrades" @close="showCreate = false" @success="showCreate = false" />
        <EditModal :show="showEdit" :plan="selected" @close="showEdit = false" @success="showEdit = false" />
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
