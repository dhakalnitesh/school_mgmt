<template>
    <div class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50" @click="$emit('close')"></div>
        <div class="relative mx-4 w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-bold text-red-600">Delete Leave Type</h3>
                <button class="text-slate-400 hover:text-slate-600" @click="$emit('close')">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="space-y-3 text-center">
                <div class="text-4xl text-red-500">
                    <i class="fa-solid fa-circle-exclamation"></i>
                </div>
                <h3 class="text-base font-semibold text-slate-800">
                    Are you sure you want to delete
                    <span class="text-red-600">{{ item.name }}</span>?
                </h3>
                <p class="text-sm text-slate-500">
                    This action cannot be undone. Existing leave requests using this type will retain their records.
                </p>
                <div class="flex justify-center gap-3 pt-2">
                    <button
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                        @click="$emit('close')"
                    >
                        Cancel
                    </button>
                    <button
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:opacity-50"
                        :disabled="processing"
                        @click="submit"
                    >
                        {{ processing ? 'Deleting...' : 'Delete' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps({
    item: { type: Object, required: true },
})

const emit = defineEmits(['close'])
const processing = ref(false)

const submit = () => {
    processing.value = true
    router.delete(route('leave-types.destroy', props.item.id), {
        preserveScroll: true,
        onFinish: () => { processing.value = false },
        onSuccess: () => { emit('close') },
    })
}
</script>
