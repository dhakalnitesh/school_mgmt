<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({ show: Boolean, feeType: Object, existingNames: { type: Array, default: () => [] } })
const emit = defineEmits(['close', 'success'])

const form = useForm({ id: null, name: '', code: '', description: '', frequency: 'monthly', tax_percent: 0, is_active: true, refundable: false, fineable: true, discountable: true })

watch(() => props.show, (val) => {
    if (val && props.feeType) {
        form.id = props.feeType.id
        form.name = props.feeType.name
        form.code = props.feeType.code ?? ''
        form.description = props.feeType.description ?? ''
        form.frequency = props.feeType.frequency
        form.tax_percent = props.feeType.tax_percent ?? 0
        form.is_active = props.feeType.is_active ?? true
        form.refundable = props.feeType.refundable ?? false
        form.fineable = props.feeType.fineable ?? true
        form.discountable = props.feeType.discountable ?? true
        form.clearErrors()
    }
})

const submit = () => {
    const dup = props.existingNames.some(
        n => n.toLowerCase() === form.name.trim().toLowerCase() && props.feeType?.name?.toLowerCase() !== n.toLowerCase()
    )
    if (dup) {
        form.errors.name = 'A fee type with this name already exists.'
        return
    }
    form.put(route('fee.types.update', form.id), {
        preserveScroll: true,
        onSuccess: () => { form.reset(); emit('success'); emit('close') },
    })
}

const close = () => { if (!form.processing) emit('close') }
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-3">
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">Edit Fee Type</h3>
                        <p class="text-xs text-slate-500">Update fee category details</p>
                    </div>
                </div>
                <button @click="close" title="Close"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                    &times;
                </button>
            </div>

            <!-- Body -->
            <div class="px-6 py-5">
                <div class="grid grid-cols-12 gap-x-5 gap-y-4">

                    <!-- Row 1: Name + Code -->
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Name <span class="text-red-400">*</span></label>
                        <input v-model="form.name"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                        <p v-if="form.errors.name" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Code</label>
                        <input v-model="form.code"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                        <p v-if="form.errors.code" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.code }}
                        </p>
                    </div>

                    <!-- Row 2: Frequency + Tax % -->
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Frequency <span class="text-red-400">*</span></label>
                        <div class="relative">
                            <select v-model="form.frequency"
                                class="w-full appearance-none rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                                <option value="one_time">One Time</option>
                                <option value="term">Per Term</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        </div>
                        <p v-if="form.errors.frequency" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.frequency }}
                        </p>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Tax %</label>
                        <div class="relative">
                            <input v-model="form.tax_percent" type="number" min="0" max="100" step="0.01"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-7 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">%</span>
                        </div>
                    </div>

                    <!-- Row 3: Status + Refundable + Fineable + Discountable -->
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <div class="flex gap-2">
                            <button type="button" @click="form.is_active = true"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="form.is_active ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="form.is_active" class="fa-solid fa-check mr-1"></i> Active
                            </button>
                            <button type="button" @click="form.is_active = false"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="!form.is_active ? 'bg-rose-50 text-rose-600 ring-1 ring-rose-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="!form.is_active" class="fa-solid fa-check mr-1"></i> Inactive
                            </button>
                        </div>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Refundable</label>
                        <div class="flex gap-2">
                            <button type="button" @click="form.refundable = true"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="form.refundable ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="form.refundable" class="fa-solid fa-check mr-1"></i> Yes
                            </button>
                            <button type="button" @click="form.refundable = false"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="!form.refundable ? 'bg-slate-200 text-slate-600 ring-1 ring-slate-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="!form.refundable" class="fa-solid fa-check mr-1"></i> No
                            </button>
                        </div>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Fineable</label>
                        <div class="flex gap-2">
                            <button type="button" @click="form.fineable = true"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="form.fineable ? 'bg-orange-50 text-orange-700 ring-1 ring-orange-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="form.fineable" class="fa-solid fa-check mr-1"></i> Yes
                            </button>
                            <button type="button" @click="form.fineable = false"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="!form.fineable ? 'bg-slate-200 text-slate-600 ring-1 ring-slate-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="!form.fineable" class="fa-solid fa-check mr-1"></i> No
                            </button>
                        </div>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Discountable</label>
                        <div class="flex gap-2">
                            <button type="button" @click="form.discountable = true"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="form.discountable ? 'bg-green-50 text-green-700 ring-1 ring-green-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="form.discountable" class="fa-solid fa-check mr-1"></i> Yes
                            </button>
                            <button type="button" @click="form.discountable = false"
                                class="flex-1 rounded-md py-1.5 text-xs font-medium transition"
                                :class="!form.discountable ? 'bg-slate-200 text-slate-600 ring-1 ring-slate-300' : 'bg-slate-100 text-slate-400 hover:bg-slate-200'">
                                <i v-if="!form.discountable" class="fa-solid fa-check mr-1"></i> No
                            </button>
                        </div>
                    </div>

                    <!-- Row 5: Description -->
                    <div class="col-span-12">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Description</label>
                        <textarea v-model="form.description"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100"
                            rows="1" placeholder="Optional description"></textarea>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50/80 px-6 py-4">
                <button @click="close" :disabled="form.processing"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                    Cancel
                </button>
                <button @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:opacity-50">
                    <i class="fa-solid fa-check mr-1.5"></i>
                    {{ form.processing ? 'Updating...' : 'Update Fee Type' }}
                </button>
            </div>

        </div>
    </div>
</template>
