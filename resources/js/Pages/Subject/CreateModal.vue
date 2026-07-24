<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, ref, computed } from 'vue'

const props = defineProps({
    show: Boolean,

    grades: {
        type: Array,
        default: () => [],
    },

    subjectTypes: {
        type: Array,
        default: () => [],
    },

    academicYears: {
        type: Array,
        default: () => [],
    },

    maxSortOrderByGrade: {
        type: Object,
        default: () => ({}),
    },
})

const filteredGrades = computed(() => {
    if (!form.academic_year_id) return []
    return props.grades.filter(grade =>
        grade.academic_years?.some(ay => ay.id == form.academic_year_id)
    )
})

const emit = defineEmits(['close', 'success'])

const duplicateError = ref('')

const nextSortOrder = () => {
    const dbMax = props.maxSortOrderByGrade[form.grade_id] || 0
    const modalMax = Math.max(0, ...form.subjects.map(s => s.sort_order || 0))
    return Math.max(dbMax, modalMax) + 1
}

const makeSubject = () => ({
    name: '',
    code: '',
    subject_types_id: '',
    sort_order: nextSortOrder(),
})

const form = useForm({
    academic_year_id: '',
    grade_id: '',
    subjects: [makeSubject()],
})

watch(() => form.academic_year_id, () => {
    form.grade_id = ''
})

watch(() => form.grade_id, () => {
    if (form.grade_id) {
        form.subjects = [makeSubject()]
    }
})

watch(
    () => props.show,
    (opened) => {
        if (opened) {
            form.reset()
            form.clearErrors()

            duplicateError.value = ''

            form.subjects = [makeSubject()]

            if (props.academicYears.length) {
                const active = props.academicYears.find(y => y.is_active)
                form.academic_year_id = active?.id || props.academicYears[0].id
            }

            if (props.grades.length) {
                form.grade_id = props.grades[0].id
            }
        }
    }
)

const addSubject = () => {
    form.subjects.push(makeSubject())
}

const removeSubject = (index) => {
    if (form.subjects.length > 1) {
        form.subjects.splice(index, 1)
    }
}

const submit = () => {

    duplicateError.value = ''

    // Trim subject names
    form.subjects.forEach(subject => {
        subject.name = subject.name.trim()
    })

    // Check duplicate names in current modal
    const names = form.subjects
        .map(subject => subject.name.toLowerCase())
        .filter(Boolean)

    if (new Set(names).size !== names.length) {
        duplicateError.value =
            'Duplicate subject names are not allowed. Please remove duplicate subjects.'
        return
    }

    form.post(route('subjects.store'), {
        preserveScroll: true,

        onSuccess: () => {
            emit('success')
            emit('close')
        },

        onError: () => {
            duplicateError.value = Object.values(form.errors).join('. ')
        },
    })
}

const close = () => {
    if (!form.processing) {
        emit('close')
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3">
        <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl">
            <!-- HEADER -->
            <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">
                        Create Subjects
                    </h3>
                    <p class="text-xs text-slate-500">
                        Create multiple subjects at once
                    </p>
                </div>

                <button @click="close" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">
                    ✕
                </button>
            </div>

            <!-- BODY -->
            <div class="max-h-[70vh] overflow-y-auto p-4">

                <!-- Academic Year + Grade -->
                <div class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Academic Year
                        </label>
                        <select v-model="form.academic_year_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            <option value="">Select Academic Year</option>
                            <option v-for="year in academicYears" :key="year.id" :value="year.id">
                                {{ year.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Grade / Class
                        </label>
                        <select v-model="form.grade_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                            :disabled="!form.academic_year_id">
                            <option value="">Select Grade</option>
                            <option v-for="grade in filteredGrades" :key="grade.id" :value="grade.id">
                                {{ grade.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.grade_id" class="mt-1 text-xs text-red-500">
                            {{ form.errors.grade_id }}
                        </p>
                    </div>
                </div>

                <!-- SUBJECTS -->
                <div v-if="duplicateError" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2">
                    <p class="text-sm font-medium text-red-600">
                        {{ duplicateError }}
                    </p>
                </div>

                <div v-for="(subject, index) in form.subjects" :key="index"
                    class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                            Subject {{ index + 1 }}
                        </span>

                        <button v-if="form.subjects.length > 1" type="button" @click="removeSubject(index)"
                            class="rounded-md bg-red-50 px-2 py-1 text-[11px] text-red-600 hover:bg-red-100">
                            Remove
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">

                        <!-- Subject Name -->
                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                Subject Name
                            </label>

                            <input v-model="subject.name" type="text" placeholder="Mathematics"
                                class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />

                            <p v-if="form.errors[`subjects.${index}.name`]" class="mt-1 text-xs text-red-500">
                                {{ form.errors[`subjects.${index}.name`] }}
                            </p>
                        </div>

                        <!-- Subject Type -->
                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                Subject Type
                            </label>

                            <select v-model="subject.subject_types_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                                <option value="">Select Type</option>

                                <option v-for="type in subjectTypes" :key="type.id" :value="type.id">
                                    {{ type.name }}
                                </option>
                            </select>

                            <p v-if="form.errors[`subjects.${index}.subject_types_id`]"
                                class="mt-1 text-xs text-red-500">
                                {{ form.errors[`subjects.${index}.subject_types_id`] }}
                            </p>
                        </div>

                        <!-- Subject Code -->
                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                Subject Code
                            </label>

                            <input v-model="subject.code" type="text" placeholder="MATH-101"
                                class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
                        </div>

                        <!-- ✅ REPLACED: Sort Order (instead of Type Information) -->
                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                Sort Order
                            </label>

                            <input v-model.number="subject.sort_order" type="number" min="1" readonly
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-sm text-slate-600" />

                            <p class="mt-1 text-[10px] text-slate-400">
                                Used for exam/result ordering
                            </p>
                        </div>

                    </div>
                </div>

                <!-- Add Subject -->
                <button type="button" @click="addSubject"
                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm font-medium text-indigo-600 hover:bg-indigo-100">
                    + Add Subject
                </button>
            </div>

            <!-- FOOTER -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">

                <button type="button" @click="close" :disabled="form.processing"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    Cancel
                </button>

                <button type="button" @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-medium text-white disabled:opacity-50">
                    {{
                        form.processing
                            ? 'Saving...'
                            : `Save ${form.subjects.length} Subject${form.subjects.length > 1 ? 's' : ''}`
                    }}
                </button>
            </div>
        </div>
    </div>
</template>