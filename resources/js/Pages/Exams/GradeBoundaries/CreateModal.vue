<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({ show: Boolean })
const emit = defineEmits(['close', 'success'])

const form = useForm({
    grade_letter: '',
    min_percentage: '',
    max_percentage: '',
    grade_point: '',
    is_passing: false,
    is_active: true,
})

watch(() => props.show, (val) => {
    if (val) { form.reset(); form.clearErrors() }
})

const submit = () => {
    form.post(route('exam.grade-boundaries.store'), {
        preserveScroll: true,
        onSuccess: () => { emit('success'); form.reset(); emit('close') },
    })
}

const close = () => emit('close')
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h3 class="text-base font-semibold">Create Grade Boundary</h3>
                <button @click="close" class="text-2xl">&times;</button>
            </div>
            <div class="space-y-4 p-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Grade Letter</label>
                        <input v-model="form.grade_letter" class="w-full rounded-xl border px-3 py-2 text-sm" placeholder="e.g. A+" />
                        <p v-if="form.errors.grade_letter" class="mt-1 text-xs text-red-500">{{ form.errors.grade_letter }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Grade Point</label>
                        <input v-model="form.grade_point" type="number" step="0.01" min="0" max="4" class="w-full rounded-xl border px-3 py-2 text-sm" placeholder="e.g. 4.00" />
                        <p v-if="form.errors.grade_point" class="mt-1 text-xs text-red-500">{{ form.errors.grade_point }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Min Percentage</label>
                        <input v-model="form.min_percentage" type="number" step="0.01" min="0" max="100" class="w-full rounded-xl border px-3 py-2 text-sm" placeholder="e.g. 80" />
                        <p v-if="form.errors.min_percentage" class="mt-1 text-xs text-red-500">{{ form.errors.min_percentage }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Max Percentage</label>
                        <input v-model="form.max_percentage" type="number" step="0.01" min="0" max="100" class="w-full rounded-xl border px-3 py-2 text-sm" placeholder="e.g. 100" />
                        <p v-if="form.errors.max_percentage" class="mt-1 text-xs text-red-500">{{ form.errors.max_percentage }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" v-model="form.is_passing" class="rounded" />
                        Passing Grade
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" v-model="form.is_active" class="rounded" />
                        Active
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3">
                <button @click="close" class="rounded-xl bg-slate-100 px-4 py-2 text-sm">Cancel</button>
                <button @click="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm text-white">Save</button>
            </div>
        </div>
    </div>
</template>
