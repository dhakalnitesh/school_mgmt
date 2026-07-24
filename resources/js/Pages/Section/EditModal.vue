<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({
    show: Boolean,
    section: Object,
})

const emit = defineEmits(['close', 'success'])

const form = useForm({
    id: null,
    name: '',
    capacity: '',
})

watch(
    () => props.show,
    (val) => {
        if (val && props.section) {
            form.id = props.section.id
            form.name = props.section.name
            form.capacity = props.section.capacity

            form.clearErrors()
        }
    }
)

const submit = () => {
    form.put(route('sections.update', form.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('success')
            emit('close')
        },
    })
}

const close = () => emit('close')
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">

        <div class="w-full max-w-sm rounded-2xl bg-white shadow-xl">

            <div class="flex items-center justify-between border-b px-4 py-3">
                <h3 class="text-base font-semibold">
                    Edit Section
                </h3>
                <button @click="close" class="text-2xl">×</button>
            </div>

            <div class="space-y-4 p-4">

                <input v-model="form.name" class="w-full rounded-xl border px-3 py-2 text-sm" placeholder="Section Name" />

                <input v-model.number="form.capacity" type="number" min="0" placeholder="Capacity (e.g. 50)"
                    class="w-full rounded-xl border px-3 py-2 text-sm" />

                <p v-if="form.errors.capacity" class="text-xs text-red-500">
                    {{ form.errors.capacity }}
                </p>

            </div>

            <div class="flex justify-end gap-2 border-t px-4 py-3">

                <button @click="close" class="rounded-xl bg-slate-100 px-4 py-2 text-sm">
                    Cancel
                </button>

                <button @click="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm text-white">
                    Update
                </button>

            </div>

        </div>
    </div>
</template>