<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({ show: Boolean, feeStructure: Object })
const emit = defineEmits(['close', 'success'])

const form = useForm({ id: null, amount: '' })

watch(() => props.show, (val) => {
    if (val && props.feeStructure) {
        form.id = props.feeStructure.id
        form.amount = props.feeStructure.amount
        form.clearErrors()
    }
})

const submit = () => {
    form.put(route('fee.structures.update', form.id), {
        preserveScroll: true,
        onSuccess: () => { form.reset(); emit('success'); emit('close') },
    })
}

const close = () => emit('close')
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
                <h3 class="text-base font-semibold text-slate-800">Edit Fee Structure</h3>
                <button @click="close" class="text-xl text-slate-500 hover:text-slate-700">&times;</button>
            </div>
            <div class="space-y-4 p-4">
                <div v-if="props.feeStructure">
                    <p class="mb-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                        <strong>{{ props.feeStructure.fee_type?.name }}</strong>
                        — {{ props.feeStructure.grade?.name }} / {{ props.feeStructure.academic_year?.name }}
                    </p>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Amount (Rs.)</label>
                    <input v-model="form.amount" type="number" step="0.01" min="0"
                        class="w-full rounded-xl border px-3 py-2 text-sm" />
                    <p v-if="form.errors.amount" class="mt-1 text-xs text-red-500">{{ form.errors.amount }}</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">
                <button @click="close" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Cancel</button>
                <button @click="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Update</button>
            </div>
        </div>
    </div>
</template>
