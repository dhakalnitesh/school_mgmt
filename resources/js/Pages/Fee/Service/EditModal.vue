<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({ show: Boolean, service: Object })
const emit = defineEmits(['close', 'success'])

const form = useForm({
    name: '',
    code: '',
    category: '',
    description: '',
})

watch(() => props.show, (opened) => {
    if (opened && props.service) {
        form.name = props.service.name
        form.code = props.service.code
        form.category = props.service.category || ''
        form.description = props.service.description || ''
        form.clearErrors()
    }
})

const submit = () => {
    form.put(route('fee.services.update', props.service.id), {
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
                <h2 class="text-lg font-semibold text-slate-800">Edit Service</h2>
                <button @click="emit('close')" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <div class="space-y-5 px-6 py-6">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Name <span class="text-red-500">*</span></label>
                    <input v-model="form.name" type="text"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500" />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Code <span class="text-red-500">*</span></label>
                        <input v-model="form.code" type="text"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 uppercase" />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-red-500">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Category</label>
                        <select v-model="form.category"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500">
                            <option value="">Select category</option>
                            <option value="transport">Transport</option>
                            <option value="sports">Sports</option>
                            <option value="academics">Academics</option>
                            <option value="extra">Extra-curricular</option>
                            <option value="library">Library</option>
                            <option value="laboratory">Laboratory</option>
                            <option value="other">Other</option>
                        </select>
                        <p v-if="form.errors.category" class="mt-1 text-xs text-red-500">{{ form.errors.category }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                    <textarea v-model="form.description" rows="3"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"></textarea>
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
