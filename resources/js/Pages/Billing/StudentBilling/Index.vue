<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, onMounted, nextTick } from 'vue'

const props = defineProps({
    invoices: Object,
    academicYears: Array,
    filters: Object,
})

const search = ref(props.filters?.search || '')
const academicYearId = ref(props.filters?.academic_year_id || '')
const paymentMethod = ref(props.filters?.payment_method || '')
const fromMiti = ref(props.filters?.from_miti || '')
const toMiti = ref(props.filters?.to_miti || '')
const perPage = ref(props.filters?.per_page || 10)
const showCancelled = ref(props.filters?.show_cancelled === 'true' || props.filters?.show_cancelled === true)

const cancelTarget = ref(null)
const cancelForm = useForm({ cancellation_reason: '', refund_amount: 0 })

const applyFilters = () => {
   
    router.get(route('billing.invoices.index'), {
        search: search.value,
        academic_year_id: academicYearId.value,
        payment_method: paymentMethod.value,
        from_miti: fromMiti.value,
        to_miti: toMiti.value,
        per_page: perPage.value,
        show_cancelled: showCancelled.value ? 'true' : '',
    }, { preserveState: false, replace: true })
}

const resetFilters = () => {
    search.value = ''
    academicYearId.value = ''
    paymentMethod.value = ''
    fromMiti.value = ''
    toMiti.value = ''
    perPage.value = 10
    showCancelled.value = false
    router.get(route('billing.invoices.index'), {}, { preserveState: false, replace: true })
}

const openCancel = (inv) => {
    cancelTarget.value = inv
    cancelForm.reset()
    cancelForm.refund_amount = 0
}

const confirmCancel = () => {
    if (!cancelTarget.value) return
    cancelForm.post(route('billing.invoices.cancel', cancelTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => { cancelTarget.value = null },
    })
}

const methodBadge = (m) => {
    const map = { cash: 'bg-green-50 text-green-700', bank: 'bg-blue-50 text-blue-700', online: 'bg-purple-50 text-purple-700' }
    return map[m] || 'bg-gray-50 text-gray-600'
}

function initDatePickers() {
    if (!window.$ || !$.fn.nepaliDatePicker) return
    $('.nepali-datepicker').each(function () {
        const el = this
        try { $(el).nepaliDatePicker('destroy') } catch (e) { /* ignore */ }
        $(el).nepaliDatePicker({
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 10,
            onSelect(selected) {
                if (!selected) return
                // The datepicker already sets el.value natively before calling onSelect.
                // But Vue's v-model doesn't detect native value changes.
                // We must set the Vue ref directly AND trigger a native event.
                el.value = selected.value
                if (el.dataset.bind === 'fromMiti') {
                    fromMiti.value = selected.value
                } else if (el.dataset.bind === 'toMiti') {
                    toMiti.value = selected.value
                }
                el.dispatchEvent(new Event('input', { bubbles: true }))
            },
        })
    })
}

onMounted(() => {
    nextTick(() => initDatePickers())
})
</script>

<template>
    <Head title="Student Billing" />
    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Student Billing</h1>
                    <p class="text-sm text-slate-500">Billing records and invoices</p>
                </div>
                <button @click="router.visit(route('billing.invoices.create'))"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    <i class="fa-solid fa-plus mr-1"></i> New Invoice
                </button>
            </div>

            <!-- Filters -->
            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Search</label>
                        <input v-model="search" type="text" placeholder="Receipt No or Student name..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" @keyup.enter="applyFilters" />
                    </div>
                    <div class="lg:col-span-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Academic Year</label>
                        <select v-model="academicYearId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Payment Method</label>
                        <select v-model="paymentMethod" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">All</option>
                            <option value="cash">Cash</option>
                            <option value="bank">Bank</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                    <div class="lg:col-span-1">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Rows</label>
                        <select v-model="perPage" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2 lg:col-span-2">
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                            <input v-model="showCancelled" type="checkbox" class="rounded border-slate-300 text-indigo-600" />
                            <span class="text-slate-600">Show cancelled</span>
                        </label>
                    </div>

                    <div class="lg:col-span-4">
                        <label class="mb-1 block text-xs font-medium text-slate-600">From Miti (BS)</label>
                        <input v-model="fromMiti" type="text" placeholder="e.g. 2082-01-01"
                            data-bind="fromMiti"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div class="lg:col-span-4">
                        <label class="mb-1 block text-xs font-medium text-slate-600">To Miti (BS)</label>
                        <input v-model="toMiti" type="text" placeholder="e.g. 2082-06-01"
                            data-bind="toMiti"
                            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div class="flex items-end gap-2 lg:col-span-2">
                        <button @click="applyFilters"
                            class="flex-1 rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-700">
                            Apply
                        </button>
                        <button @click="resetFilters"
                            class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Receipt No</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Date (BS)</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Student</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Class</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Method</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Total</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Discount</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Paid</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Due</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-slate-500">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-500">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="inv in invoices.data" :key="inv.id" class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-medium text-slate-800">{{ inv.receipt_no }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ inv.payment_date_bs }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ inv.student?.name || '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ inv.grade?.name || '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize" :class="methodBadge(inv.payment_method)">
                                        {{ inv.payment_method }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">Rs. {{ Number(inv.total_amt).toLocaleString() }}</td>
                                <td class="px-4 py-3 text-right text-amber-600">
                                    <span v-if="Number(inv.discount_amount) > 0">- Rs. {{ Number(inv.discount_amount).toLocaleString() }}</span>
                                    <span v-else class="text-slate-300">—</span>
                                </td>
                                <td class="px-4 py-3 text-right text-green-600">Rs. {{ Number(inv.payment_amt).toLocaleString() }}</td>
                                <td class="px-4 py-3 text-right" :class="Number(inv.due_amount) > 0 ? 'font-medium text-red-600' : 'text-slate-500'">
                                    Rs. {{ Number(inv.due_amount).toLocaleString() }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span v-if="inv.cancelled_at"
                                        class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Cancelled</span>
                                    <span v-else-if="Number(inv.due_amount) <= 0"
                                        class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">Paid</span>
                                    <span v-else
                                        class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">Partial</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button @click="router.visit(route('billing.invoices.print', inv.id))"
                                        class="rounded-lg border border-blue-200 px-3 py-1.5 text-sm text-blue-600 hover:bg-blue-50" title="Print Invoice">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                    <button v-if="!inv.cancelled_at" @click="openCancel(inv)"
                                        class="ml-1 rounded-lg border border-red-200 px-3 py-1.5 text-sm text-red-600 hover:bg-red-50" title="Cancel Invoice">
                                        <i class="fa-solid fa-ban"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!invoices.data?.length">
                                <td colspan="11" class="py-12 text-center text-slate-400">No billing records found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="invoices?.last_page > 1" class="flex flex-col gap-4 border-t bg-slate-50 px-4 py-3 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-slate-600">
                        Showing {{ invoices.from ?? 0 }} - {{ invoices.to ?? 0 }} of {{ invoices.total }} results
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="link in invoices.links" :key="link.label">
                            <button v-if="link.url" v-html="link.label" @click="router.visit(link.url)"
                                class="rounded-md border px-3 py-1 text-sm"
                                :class="link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'" />
                            <span v-else v-html="link.label"
                                class="rounded-md border border-slate-200 bg-slate-100 px-3 py-1 text-sm text-slate-400" />
                        </template>
                    </div>
                </div>

                <div v-else-if="invoices?.data?.length" class="border-t px-4 py-3 text-sm text-slate-500">
                    Showing {{ invoices.from ?? 0 }} - {{ invoices.to ?? 0 }} of {{ invoices.total }} results
                </div>
            </div>
        </div>

        <!-- Cancel Modal -->
        <transition name="fade">
            <div v-if="cancelTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3" @click.self="cancelTarget = null">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Cancel Invoice</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        <strong>{{ cancelTarget.receipt_no }}</strong> — Rs. {{ Number(cancelTarget.total_paid).toLocaleString() }}
                    </p>
                    <p class="mt-1 text-xs text-red-500">This will reverse all payments and mark the invoice as cancelled.</p>
                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Reason <span class="text-red-400">*</span></label>
                            <select v-model="cancelForm.cancellation_reason" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Select reason...</option>
                                <option value="Wrong amount">Wrong amount</option>
                                <option value="Duplicate payment">Duplicate payment</option>
                                <option value="Wrong student">Wrong student</option>
                                <option value="Payment method error">Payment method error</option>
                                <option value="Parent request">Parent request</option>
                                <option value="Other">Other</option>
                            </select>
                            <p v-if="cancelForm.errors.cancellation_reason" class="mt-1 text-xs text-red-500">{{ cancelForm.errors.cancellation_reason }}</p>
                        </div>
                        <div v-if="cancelForm.cancellation_reason === 'Other'">
                            <textarea v-model="cancelForm.cancellation_reason" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" rows="2"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Refund Amount</label>
                            <input type="number" v-model="cancelForm.refund_amount" min="0" step="0.01"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button @click="cancelTarget = null" :disabled="cancelForm.processing"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Keep Invoice</button>
                        <button @click="confirmCancel" :disabled="cancelForm.processing"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:opacity-50">
                            {{ cancelForm.processing ? 'Cancelling...' : 'Cancel Invoice' }}
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
