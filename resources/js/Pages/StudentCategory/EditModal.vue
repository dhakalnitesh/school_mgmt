<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({ show: Boolean, studentCategory: Object })
const emit = defineEmits(['close', 'success'])

const form = useForm({ id: null, name: '', code: '', description: '', is_active: true })

watch(() => props.show, (val) => {
    if (val && props.studentCategory) {
        form.id = props.studentCategory.id
        form.name = props.studentCategory.name
        form.code = props.studentCategory.code ?? ''
        form.description = props.studentCategory.description ?? ''
        form.is_active = props.studentCategory.is_active ?? true
        form.clearErrors()
    }
})

const submit = () => {
    form.put(route('student-categories.update', form.id), {
        preserveScroll: true,
        onSuccess: () => { emit('success'); emit('close') },
    })
}

const close = () => emit('close')
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h3 class="text-base font-semibold">Edit Student Category</h3>
                <button @click="close" class="text-2xl">&times;</button>
            </div>
            <div class="space-y-4 p-4">
                <div>
                    <label class="mb-1 block text-sm font-medium">Name</label>
                    <input v-model="form.name" class="w-full rounded-xl border px-3 py-2 text-sm" />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Code</label>
                    <input v-model="form.code" class="w-full rounded-xl border px-3 py-2 text-sm" />
                    <p v-if="form.errors.code" class="mt-1 text-xs text-red-500">{{ form.errors.code }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Description</label>
                    <textarea v-model="form.description" class="w-full rounded-xl border px-3 py-2 text-sm" rows="2"></textarea>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="form.is_active" class="rounded" />
                    Active
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3">
                <button @click="close" class="rounded-xl bg-slate-100 px-4 py-2 text-sm">Cancel</button>
                <button @click="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm text-white">Update</button>
            </div>
        </div>
    </div>
</template>
