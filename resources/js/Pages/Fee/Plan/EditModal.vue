<script setup>
import { useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'

const props = defineProps({ show: Boolean, plan: Object })
const emit = defineEmits(['close', 'success'])

const form = useForm({
    amount: '',
    billing_frequency: 'monthly',
})

watch(() => props.show, (opened) => {
    if (opened && props.plan) {
        form.amount = props.plan.amount || ''
        form.billing_frequency = props.plan.billing_frequency || 'monthly'
        form.clearErrors()
    }
})

const submit = () => {
    form.put(route('fee.plans.update', props.plan.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => emit('success'),
    })
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="emit('close')">
        <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b px-6 py-4">
                <h2 class="text-lg font-semibold text-slate-800">Edit Plan</h2>
                <button @click="emit('close')" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <div class="space-y-5 px-6 py-6">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Academic Year</label>
                        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                            {{ plan?.academic_year?.name || '—' }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Grade</label>
                        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                            {{ plan?.grade?.name || '—' }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Amount (Rs.) <span class="text-red-500">*</span></label>
                        <input v-model="form.amount" type="number" step="0.01" min="0"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-red-500">{{ form.errors.amount }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Frequency</label>
                        <select v-model="form.billing_frequency"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="monthly">Monthly</option>
                            <option value="term">Per Term</option>
                            <option value="yearly">Yearly</option>
                            <option value="one_time">One Time</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t px-6 py-4">
                <button @click="emit('close')"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                <button @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50">
                    {{ form.processing ? 'Saving...' : 'Update' }}
                </button>
            </div>
        </div>
    </div>
</template>
