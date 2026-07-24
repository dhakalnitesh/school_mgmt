<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({ show: Boolean, feeDiscount: Object, studentCategories: Array, studentTypes: Array, academicYears: Array })
const emit = defineEmits(['close', 'success'])

const form = useForm({
    id: null, name: '', type: 'percentage', value: '',
    student_category_id: '', student_type_id: '', academic_year_id: '', is_active: true,
})

watch(() => props.show, (val) => {
    if (val && props.feeDiscount) {
        form.id = props.feeDiscount.id
        form.name = props.feeDiscount.name
        form.type = props.feeDiscount.type
        form.value = props.feeDiscount.value
        form.student_category_id = props.feeDiscount.student_category_id ?? ''
        form.student_type_id = props.feeDiscount.student_type_id ?? ''
        form.academic_year_id = props.feeDiscount.academic_year_id ?? ''
        form.is_active = props.feeDiscount.is_active ?? true
        form.clearErrors()
    }
})

const submit = () => {
    form.put(route('fee.discounts.update', form.id), {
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
                        <h3 class="text-base font-semibold text-slate-800">Edit Fee Discount</h3>
                        <p class="text-xs text-slate-500">Update discount rule details</p>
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

                    <!-- Row 1: Name + Discount Type -->
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Name <span class="text-red-400">*</span></label>
                        <input v-model="form.name"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                        <p v-if="form.errors.name" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Discount Type</label>
                        <div class="relative">
                            <select v-model="form.type"
                                class="w-full appearance-none rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <option value="percentage">Percentage (%)</option>
                                <option value="flat">Flat Amount (Rs.)</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        </div>
                    </div>

                    <!-- Row 2: Value + Status -->
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Value <span class="text-red-400">*</span></label>
                        <div class="relative">
                            <input v-model="form.value" type="number" step="0.01" min="0"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-10 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100"
                                :placeholder="form.type === 'percentage' ? 'e.g. 50' : 'e.g. 5000'" />
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">
                                {{ form.type === 'percentage' ? '%' : 'Rs.' }}
                            </span>
                        </div>
                        <p v-if="form.errors.value" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.value }}
                        </p>
                    </div>
                    <div class="col-span-12 md:col-span-6">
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

                    <!-- Row 3: Category + Type + Academic Year -->
                    <div class="col-span-12 md:col-span-4">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Applies to Category</label>
                        <div class="relative">
                            <select v-model="form.student_category_id"
                                class="w-full appearance-none rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <option value="">All Categories</option>
                                <option v-for="cat in studentCategories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        </div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Applies to Type</label>
                        <div class="relative">
                            <select v-model="form.student_type_id"
                                class="w-full appearance-none rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <option value="">All Types</option>
                                <option v-for="t in studentTypes" :key="t.id" :value="t.id">{{ t.name }}</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        </div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Academic Year</label>
                        <div class="relative">
                            <select v-model="form.academic_year_id"
                                class="w-full appearance-none rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <option value="">All Years</option>
                                <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                            </select>
                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        </div>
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
                    {{ form.processing ? 'Updating...' : 'Update Discount' }}
                </button>
            </div>

        </div>
    </div>
</template>
