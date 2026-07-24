<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, ref, computed } from 'vue'

import CreateSectionModal from '../Section/CreateModal.vue'

const props = defineProps({
    show: Boolean,
    sections: { type: Array, default: () => [] },
    academicYears: { type: Array, default: () => [] },
})

const emit = defineEmits(['close', 'refresh'])
const sectionModalKey = ref(0)
const showSectionModal = ref(false)

const form = useForm({
    name: '',
    code: '',
    section_ids: [],
    academic_year_ids: [],
})

const localErrors = ref({})

const sectionA = computed(() =>
    props.sections.find(s => s.name === 'A')
)

watch(() => props.show, (opened) => {
    if (opened) {
        form.reset()
        form.clearErrors()
        localErrors.value = {}

        if (sectionA.value) {
            form.section_ids = [sectionA.value.id]
        }
    }
})

const validate = () => {
    const errs = {}

    if (!form.name.trim()) {
        errs.name = 'Grade name is required.'
    }

    if (!form.academic_year_ids.length) {
        errs.academic_year_ids = 'At least one academic year must be selected.'
    }

    localErrors.value = errs
    return Object.keys(errs).length === 0
}

const submit = () => {
    if (!validate()) return

    form.post(route('grades.store'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('refresh')
            form.reset()
            emit('close')
        },
    })
}

const close = () => {
    if (!form.processing) emit('close')
}

const sectionCreated = () => {
    showSectionModal.value = false
    sectionModalKey.value++
    emit('refresh')
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">

        <!-- SMALLER MODAL WIDTH -->
        <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- HEADER -->
            <div class="flex items-center justify-between border-b px-5 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">
                        Create Grade
                    </h3>
                   
                </div>

                <button
                    @click="close"
                    class="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                    :disabled="form.processing"
                >
                    ✕
                </button>
            </div>

            <!-- BODY -->
            <div class="max-h-[65vh] overflow-y-auto p-5 grid grid-cols-1 gap-4 sm:grid-cols-2">

                <!-- NAME -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Grade Name <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.name"
                        type="text"
                        placeholder="Ten"
                        class="w-full rounded-lg border px-3 py-2 text-sm focus:outline-none"
                        :class="localErrors.name || form.errors.name ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-indigo-500'"
                    />
                    <p v-if="localErrors.name" class="mt-1 text-xs text-red-500">{{ localErrors.name }}</p>
                    <p v-else-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                </div>

                <!-- CODE -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Code</label>
                    <input
                        v-model="form.code"
                        type="text"
                        placeholder="GRADE-10"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    />
                    <p v-if="form.errors.code" class="mt-1 text-xs text-red-500">{{ form.errors.code }}</p>
                </div>

                
                <!-- SECTIONS -->
                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label class="text-sm font-medium text-slate-700">Sections</label>
                        <button type="button" @click="showSectionModal = true"
                            class="text-xs text-indigo-600 hover:text-indigo-700">
                            + Add
                        </button>
                    </div>

                    <div class="max-h-32 overflow-y-auto rounded-lg border border-slate-200 p-2">
                        <label
                            v-for="section in sections"
                            :key="section.id"
                            class="flex items-center gap-2 rounded px-2 py-1 hover:bg-slate-50"
                        >
                            <input v-model="form.section_ids" :value="section.id" type="checkbox" />
                            <span class="text-sm">{{ section.name }}</span>
                        </label>

                        <p v-if="!sections.length" class="text-xs text-slate-500">
                            No sections found
                        </p>
                    </div>
                </div>

                <!-- ACADEMIC YEARS -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Academic Years <span class="text-red-500">*</span>
                    </label>
                    <div
                        class="max-h-32 overflow-y-auto rounded-lg border p-2"
                        :class="localErrors.academic_year_ids || form.errors.academic_year_ids ? 'border-red-400' : 'border-slate-200'"
                    >
                        <label
                            v-for="year in academicYears"
                            :key="year.id"
                            class="flex items-center gap-2 rounded px-2 py-1 hover:bg-slate-50"
                        >
                            <input v-model="form.academic_year_ids" :value="year.id" type="checkbox" />
                            <span class="text-sm">{{ year.name }}</span>
                        </label>

                        <p v-if="!academicYears.length" class="text-xs text-slate-500">
                            No academic years found
                        </p>
                    </div>
                    <p v-if="localErrors.academic_year_ids" class="mt-1 text-xs text-red-500">{{ localErrors.academic_year_ids }}</p>
                    <p v-else-if="form.errors.academic_year_ids" class="mt-1 text-xs text-red-500">{{ form.errors.academic_year_ids }}</p>
                </div>

            </div>

            <!-- FOOTER -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-5 py-3">

                <button
                    type="button"
                    @click="close"
                    :disabled="form.processing"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    @click="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm text-white disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save' }}
                </button>

            </div>
        </div>

      <CreateSectionModal
    :key="sectionModalKey"
    :show="showSectionModal"
    @close="showSectionModal = false"
    @success="sectionCreated"
/>
    </div>
</template>