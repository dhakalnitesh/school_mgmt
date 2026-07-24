<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'

import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'

const props = defineProps({
    services: Object,
    filters: Object,
})

const search = ref(props.filters?.search || '')
const perPage = ref(props.filters?.per_page || 10)
const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)

const applyFilters = () => {
    router.get(route('fee.services.index'), {
        search: search.value,
        per_page: perPage.value,
    }, { preserveState: true, replace: true })
}

const resetFilters = () => {
    search.value = ''
    perPage.value = 10
    router.get(route('fee.services.index'), {}, { preserveState: true, replace: true })
}

const confirming = ref(null)
const expandedServiceId = ref(null)

const toggleExpand = (id) => {
    expandedServiceId.value = expandedServiceId.value === id ? null : id
}

const statusBadge = (plan) => {
    const s = plan.effective_status || 'inactive'
    if (s === 'active') return { class: 'bg-green-50 text-green-700', label: 'Active' }
    if (s === 'upcoming') return { class: 'bg-yellow-50 text-yellow-700', label: 'Upcoming' }
    if (s === 'expired') return { class: 'bg-gray-100 text-gray-500', label: 'Expired' }
    return { class: 'bg-red-50 text-red-600', label: 'Inactive' }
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
    router.patch(route('fee.services.toggle-active', togglingId), {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head title="Fee Services" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Fee Services</h1>
                    <p class="text-sm text-slate-500">Manage optional services (Transport, Sports, Tuition, etc.)</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    + New Service
                </button>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-9">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input v-model="search" type="text" placeholder="Search by name..."
                                class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500"
                                @keyup.enter="applyFilters" />
                        </div>
                    </div>
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Rows</label>
                        <select v-model="perPage" @change="applyFilters"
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
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Code</th>
                                <th class="px-4 py-3 text-left">Category</th>
                                <th class="px-4 py-3 text-center">Plans</th>
                                <th class="px-4 py-3 text-left">Description</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="(item, index) in services.data" :key="item.id">
                                <tr class="border-t hover:bg-slate-50">
                                    <td class="px-4 py-3 text-slate-500">{{ ((services.current_page - 1) * services.per_page) + index + 1 }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ item.name }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ item.code }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span v-if="item.category" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                            {{ item.category }}
                                        </span>
                                        <span v-else class="text-slate-400">—</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <button v-if="item.code !== 'TRANSPORT'" @click="toggleExpand(item.id)"
                                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                                            :class="expandedServiceId === item.id ? 'bg-indigo-100 text-indigo-800' : 'bg-blue-50 text-blue-700 hover:bg-blue-100'">
                                            <i class="fa-solid" :class="expandedServiceId === item.id ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                            {{ item.fee_plans?.length || 0 }} plan{{ item.fee_plans?.length === 1 ? '' : 's' }}
                                        </button>
                                        <span v-else
                                            class="inline-flex items-center gap-1 rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-700">
                                            <i class="fa-solid fa-gear"></i>
                                            Managed via Stations
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ item.description || '-' }}</td>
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
                                            <button @click="confirmToggle(item)"
                                                class="rounded-lg border px-3 py-1.5 text-sm"
                                                :class="item.is_active ? 'border-red-300 text-red-700 hover:bg-red-100' : 'border-green-300 text-green-700 hover:bg-green-100'"
                                                :title="item.is_active ? 'Deactivate' : 'Activate'">
                                                <i :class="item.is_active ? 'fa-solid fa-ban' : 'fa-solid fa-check'"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="expandedServiceId === item.id" class="border-t bg-slate-50">
                                    <td colspan="8" class="px-4 py-4">
                                        <div v-if="item.code === 'TRANSPORT'" class="flex items-center gap-2 text-sm text-purple-700">
                                            <i class="fa-solid fa-info-circle"></i>
                                            <span>Transport fee plans are created and managed from the <strong>Transport Stations</strong> page. Pricing is set per station per year.</span>
                                        </div>
                                        <div v-else class="space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Plans</span>
                                                <button @click="router.visit(route('fee.plans.index', { fee_service_id: item.id }))"
                                                    class="text-xs text-indigo-600 hover:text-indigo-800">
                                                    View all <i class="fa-solid fa-arrow-right ml-0.5"></i>
                                                </button>
                                            </div>
                                            <table class="w-full text-xs">
                                                <thead>
                                                    <tr class="border-b text-slate-500">
                                                        <th class="py-1.5 pr-3 text-left font-medium">Academic Year</th>
                                                        <th class="py-1.5 px-3 text-left font-medium">Grade</th>
                                                        <th class="py-1.5 px-3 text-left font-medium">Amount</th>
                                                        <th class="py-1.5 px-3 text-left font-medium">Frequency</th>
                                                        <th class="py-1.5 pl-3 text-left font-medium">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="plan in item.fee_plans" :key="plan.id" class="border-b border-slate-100">
                                                        <td class="py-2 pr-3 text-slate-600">{{ plan.academic_year?.name || '—' }}</td>
                                                        <td class="py-2 px-3 text-slate-600">{{ plan.grade?.name || '—' }}</td>
                                                        <td class="py-2 px-3 text-left font-mono">Rs. {{ Number(plan.amount).toFixed(2) }}</td>
                                                        <td class="py-2 px-3 text-slate-600">{{ plan.billing_frequency }}</td>
                                                        <td class="py-2 pl-3">
                                                            <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                                                :class="statusBadge(plan).class">
                                                                {{ statusBadge(plan).label }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr v-if="!item.fee_plans?.length">
                                                        <td colspan="5" class="py-4 text-center text-slate-400">No plans for this service.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr v-if="!services.data?.length">
                                <td colspan="8" class="py-10 text-center text-slate-500">No services found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-4 border-t px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing <span class="font-medium">{{ services.from || 0 }}</span> to <span class="font-medium">{{ services.to || 0 }}</span> of <span class="font-medium">{{ services.total }}</span> results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in services.links" :key="link.label">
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

        <div v-if="confirming" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="cancelConfirm">
            <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-slate-800">{{ confirming.is_active ? 'Deactivate' : 'Activate' }} Service</h3>
                <p class="mt-2 text-sm text-slate-500">
                    <template v-if="confirming.is_active">
                        Deactivate <strong>{{ confirming.name }}</strong>? It will be hidden from enrollment options. Existing enrollments are unaffected.
                    </template>
                    <template v-else>
                        Activate <strong>{{ confirming.name }}</strong>? It will be available for enrollment again.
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

        <CreateModal :show="showCreate" @close="showCreate = false" @success="showCreate = false" />
        <EditModal :show="showEdit" :service="selected" @close="showEdit = false" @success="showEdit = false" />
    </AuthenticatedLayout>
</template>


