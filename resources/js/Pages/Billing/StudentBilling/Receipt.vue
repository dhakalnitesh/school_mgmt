<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { ref, computed, onMounted } from 'vue'

const props = defineProps({
    collection: Object,
    allItems: { type: Array, default: () => [] },
    totalFeeAmt: { type: Number, default: 0 },
    totalPreviouslyPaid: { type: Number, default: 0 },
    dueAmountTotal: { type: Number, default: 0 },
})

const page = usePage()
const school = page.props.school || {}

const items = computed(() => props.allItems || [])
const totalPaid = computed(() => Number(props.collection?.total_paid || 0))
const totalAmt = computed(() => Number(props.totalFeeAmt || 0))
const pervDueAmt = computed(() => Number(props.totalPreviouslyPaid || 0))
const netAmount = computed(() => Number(props.totalFeeAmt || 0))
const dueAmount = computed(() => Number(props.dueAmountTotal || 0))
const discountAmount = computed(() => Number(props.collection?.discount_amount || 0))

const totalTax = computed(() => 0)

const gradeName = computed(() => {
    return props.collection?.grade?.name || props.collection?.student?.academic_records?.[0]?.grade?.name || '-'
})

const sectionName = computed(() => {
    return props.collection?.section?.name || props.collection?.student?.academic_records?.[0]?.section?.name || ''
})

const numberToWords = (num) => {
    if (!num || num === 0) return 'Zero Rupees Only'
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen']
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety']

    function toWords(n) {
        let str = ''
        if (n >= 100) { str += ones[Math.floor(n / 100)] + ' Hundred '; n %= 100 }
        if (n >= 20) { str += tens[Math.floor(n / 10)] + ' '; n %= 10 }
        if (n > 0) str += ones[n] + ' '
        return str
    }

    let amount = Math.round(num)
    let result = ''
    if (amount >= 10000000) { result += toWords(Math.floor(amount / 10000000)) + 'Crore '; amount %= 10000000 }
    if (amount >= 100000) { result += toWords(Math.floor(amount / 100000)) + 'Lakh '; amount %= 100000 }
    if (amount >= 1000) { result += toWords(Math.floor(amount / 1000)) + 'Thousand '; amount %= 1000 }
    result += toWords(amount)
    return result.trim() + ' Rupees Only'
}

const showCancelModal = ref(false)
const cancelForm = useForm({
    cancellation_reason: '',
    refund_amount: 0,
})

const openCancel = () => {
    cancelForm.reset()
    cancelForm.refund_amount = 0
    showCancelModal.value = true
}

const confirmCancel = () => {
    cancelForm.post(route('billing.invoices.cancel', props.collection.id), {
        preserveScroll: true,
        onSuccess: () => { showCancelModal.value = false },
    })
}

function printInvoice() {
    window.print()
}

onMounted(() => {
    if (window.location.search.includes('auto_print=1')) {
        setTimeout(printInvoice, 500)
    }
})
</script>

<template>
    <Head title="Invoice" />

        <div class="mx-auto max-w-[148mm]">
            <!-- Toolbar -->
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 no-print">
                <div class="flex gap-2">
                    <button @click="router.visit(route('billing.invoices.index'))"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Back to Invoices
                    </button>
                    <button @click="router.visit(route('billing.invoices.create'))"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
                        <i class="fa-solid fa-plus mr-1"></i> New Invoice
                    </button>
                </div>
                <div class="flex gap-2">
                    <button v-if="!collection.cancelled_at" @click="openCancel"
                        class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-700 hover:bg-red-50">
                        <i class="fa-solid fa-ban mr-1"></i> Cancel
                    </button>
                    <button @click="printInvoice"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white hover:bg-indigo-700">
                        <i class="fa-solid fa-print mr-1"></i> Print Invoice
                    </button>
                </div>
            </div>

            <!-- Invoice -->
            <div class="relative border bg-white shadow-sm" id="invoice" style="padding: 8mm 10mm;">
                <!-- Watermark -->
                <div v-if="collection.cancelled_at"
                    class="absolute inset-0 z-10 flex items-center justify-center pointer-events-none">
                    <span class="rotate-[-30deg] text-8xl font-black tracking-widest text-red-500/15">CANCELLED</span>
                </div>

                <!-- School Letterhead -->
                <div class="text-center border-b-2 border-gray-800 pb-4 mb-4">
                    <h1 class="text-2xl font-medium uppercase tracking-wide">{{ school.name || 'School Name' }}</h1>
                    <p class="text-sm font-semibold">{{ school.address || '' }}{{ school.ward_no ? ', Ward No: ' + school.ward_no : '' }}</p>
                    <p class="text-xs text-gray-600">
                        Phone: {{ school.phone || '' }}<template v-if="school.phone && school.email"> | </template>Email: {{ school.email || '' }}
                    </p>
                    <h2 class="mt-3 text-lg font-medium uppercase tracking-wider border-t border-gray-300 pt-2">Fee Receipt</h2>
                </div>

                <!-- Receipt Info Row -->
                <div class="mb-4 flex justify-between text-sm border-b border-gray-200 pb-3">
                    <div>
                        <p><span class="font-medium">Receipt No:</span> {{ collection.receipt_no || '-' }}</p>
                        <p><span class="font-medium">Reference No:</span> {{ collection.reference_no || '-' }}</p>
                    </div>
                    <div class="text-right">
                        <p><span class="font-medium">Date (BS):</span> {{ collection.payment_date_bs }}</p>
                        <p><span class="font-medium">Date (AD):</span> {{ collection.payment_date_ad ? new Date(collection.payment_date_ad).toLocaleString('en-IN', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-' }}</p>
                    </div>
                </div>

                <!-- Student Info -->
                <div class="mb-4 text-sm">
                    <table class="w-full">
                        <tbody>

                        <tr>
                            <td class="py-0.5"><span class="font-medium">Student Name:</span> {{ collection.student?.name || '-' }}</td>
                            <td class="py-0.5 text-right"><span class="font-medium">Class:</span> {{ gradeName }} {{ sectionName }}</td>
                        </tr>
                        <tr v-if="collection.student?.student_code">
                            <td class="py-0.5"><span class="font-medium">Student Code:</span> {{ collection.student?.student_code }}</td>
                            <td class="py-0.5 text-right" v-if="collection.from_miti"><span class="font-medium">Period:</span> BS {{ collection.from_miti }} — {{ collection.to_miti }}</td>
                            <td v-else></td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Items Table -->
                <table class="w-full border-2 border-gray-800 text-sm" style="border-collapse: collapse;">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border border-gray-800 p-1.5 text-center font-bold" style="width: 8%;">S.No.</th>
                            <th class="border border-gray-800 p-1.5 text-left font-bold" style="width: 55%;">Particulars</th>
                            <th class="border border-gray-800 p-1.5 text-right font-bold" style="width: 18%;">Amount (Rs.)</th>
                            <th class="border border-gray-800 p-1.5 text-right font-bold" style="width: 19%;">Paid (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Fee Items -->
                        <tr v-for="(item, idx) in items" :key="idx">
                            <td class="border border-gray-800 p-1.5 text-center">{{ idx + 1 }}</td>
                            <td class="border border-gray-800 p-1.5">
                                {{ item.particular_name }}
                                <span v-if="item.amount_paid_this > 0"
                                    class="ml-1 inline-flex items-center rounded-full bg-green-100 px-1.5 py-0.5 text-[10px] font-medium text-green-700">Paid</span>
                            </td>
                            <td class="border border-gray-800 p-1.5 text-right">{{ Number(item.fee_amount).toLocaleString() }}</td>
                            <td class="border border-gray-800 p-1.5 text-right">{{ Number(item.amount_paid_this).toLocaleString() }}</td>
                        </tr>

                        <!-- Empty rows for spacing -->
                        <tr v-for="n in Math.max(0, 5 - items.length)" :key="'empty-' + n">
                            <td class="border border-gray-800 p-1.5">&nbsp;</td>
                            <td class="border border-gray-800 p-1.5"></td>
                            <td class="border border-gray-800 p-1.5"></td>
                            <td class="border border-gray-800 p-1.5"></td>
                        </tr>

                        <!-- Summary Rows -->
                        <tr class="font-bold border-t-2 border-gray-800 bg-gray-50">
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">Total Outstanding</td>
                            <td class="border border-gray-800 p-1.5 text-right">{{ totalAmt.toLocaleString() }}</td>
                            <td class="border border-gray-800 p-1.5 text-right"></td>
                        </tr>
                        <tr v-if="pervDueAmt > 0" class="font-bold text-indigo-700 bg-indigo-50">
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">Previously Paid</td>
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">{{ pervDueAmt.toLocaleString() }}</td>
                        </tr>
                        <tr v-if="discountAmount > 0" class="font-bold text-amber-700 bg-amber-50">
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">Discount</td>
                            <td class="border border-gray-800 p-1.5 text-right">-{{ discountAmount.toLocaleString() }}</td>
                            <td class="border border-gray-800 p-1.5 text-right"></td>
                        </tr>
                        <tr class="font-bold text-green-700 bg-green-50">
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">Total Paid (This Receipt)</td>
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">{{ totalPaid.toLocaleString() }}</td>
                        </tr>
                        <tr v-if="dueAmount > 0" class="font-bold text-red-700 bg-red-50">
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">Due Amount</td>
                            <td colspan="2" class="border border-gray-800 p-1.5 text-right">{{ dueAmount.toLocaleString() }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Amount in Words -->
                <div class="mt-3 text-sm italic border-b border-gray-300 pb-2">
                    <p><span class="font-medium">Amount in Words:</span> {{ numberToWords(totalPaid) }}</p>
                </div>

                <!-- Payment Method -->
                <div class="mt-2 text-sm">
                    <p><span class="font-medium">Payment Method:</span> <span class="capitalize">{{ collection.payment_method }}</span></p>
                    <p v-if="collection.remarks"><span class="font-medium">Remarks:</span> {{ collection.remarks }}</p>
                </div>

                <!-- Cancellation Info -->
                <div v-if="collection.cancelled_at" class="mt-4 border border-red-200 bg-red-50 p-3 text-sm">
                    <p class="font-semibold text-red-700"><i class="fa-solid fa-ban mr-1"></i> This invoice has been cancelled</p>
                    <p class="mt-0.5 text-red-600">Reason: {{ collection.cancellation_reason }}</p>
                    <p v-if="collection.refund_amount > 0" class="text-red-600">Refund Amount: Rs. {{ Number(collection.refund_amount).toLocaleString() }}</p>
                    <p class="mt-0.5 text-xs text-red-400">Cancelled by {{ collection.cancelled_by?.name || 'N/A' }} on {{ collection.cancelled_at }}</p>
                </div>

                <!-- Signature Section -->
                <div class="mt-8 grid grid-cols-2 gap-4 text-sm">
                    <div class="text-left">
                        <p class="font-medium">Received By</p>
                        <p class="mt-1 text-xs text-gray-500">{{ collection.billing_by || collection.collected_by?.name || '______________' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-medium">Nitesh Dhakal</p>
                        <p class="mt-1 text-xs text-gray-500">______________</p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="mt-4 border-t border-gray-300 pt-2 text-center text-xs text-gray-500">
                    <p><em>This is a computer-generated receipt.</em></p>
                </div>
            </div>

        </div>

        <!-- Cancel Modal -->
        <transition name="fade">
            <div v-if="showCancelModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3" @click.self="showCancelModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Cancel Invoice</h3>
                    <p class="mt-1 text-sm text-slate-500">This will reverse all payments and mark the invoice as cancelled.</p>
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
                        <button @click="showCancelModal = false" :disabled="cancelForm.processing"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Keep Invoice</button>
                        <button @click="confirmCancel" :disabled="cancelForm.processing"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:opacity-50">
                            {{ cancelForm.processing ? 'Cancelling...' : 'Cancel Invoice' }}
                        </button>
                    </div>
                </div>
            </div>
        </transition>
</template>

 <style scoped>
@media print {
    @page { size: A5; margin: 3mm; }

    .no-print { display: none !important; }
    
    #invoice .pb-4 { padding-bottom: 1mm !important; }
    #invoice .mb-4 { margin-bottom: 1mm !important; }
    #invoice .pb-3 { padding-bottom: 0.8mm !important; }
    #invoice .pb-2 { padding-bottom: 0.5mm !important; }
    #invoice .mt-3 { margin-top: 0.5mm !important; }
    #invoice .mt-2 { margin-top: 0.5mm !important; }
    #invoice .mt-8 { margin-top: 2mm !important; }
    #invoice .mt-4 { margin-top: 1.5mm !important; }
    #invoice .pt-2 { padding-top: 0.5mm !important; }
    #invoice .p-1\.5 { padding: 0.4mm 0.8mm !important; }
    #invoice .py-0\.5 { padding-top: 0.3mm !important; padding-bottom: 0.3mm !important; }
    #invoice .border-2 { border-width: 0.5pt !important; }
    #invoice .border-t-2 { border-top-width: 0.5pt !important; }
    #invoice .border-b-2 { border-bottom-width: 0.5pt !important; padding-bottom: 1mm !important; margin-bottom: 1mm !important; }
    #invoice .gap-4 { gap: 1mm !important; }
    #invoice .inline-flex { font-size: 5.5pt !important; padding: 0 0.5mm !important; }
    .max-w-\[148mm\] { max-width: 100% !important; }
}
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style> 
