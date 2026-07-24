<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, ref, computed } from 'vue'

const props = defineProps({
    show: Boolean,
    subject: Object,
    grades: { type: Array, default: () => [] },
    academicYears: { type: Array, default: () => [] },
})

const emit = defineEmits(['close', 'success'])

const gradeSearch = ref('')
const showAllGrades = ref(false)
const localErrors = ref({})

const form = useForm({
    id: null,
    name: '',
    code: '',
    grade_ids: [],
})

watch(() => form.grade_ids, () => {
    if (form.grade_ids.length > 0) localErrors.value.grade_ids = null
}, { deep: true })

watch(() => props.show, (val) => {
    if (val && props.subject) {
        form.id = props.subject.id
        form.name = props.subject.name
        form.code = props.subject.code
        form.grade_ids = (props.subject.grades || []).map(g => g.id)
        form.clearErrors()
        localErrors.value = {}
        gradeSearch.value = ''
    }
})

const filteredGrades = computed(() => {
    let list = props.grades
    if (gradeSearch.value) {
        const q = gradeSearch.value.toLowerCase()
        list = list.filter(g =>
            g.name?.toLowerCase().includes(q) ||
            g.code?.toLowerCase().includes(q)
        )
    }
    if (!showAllGrades.value && props.subject) {
        const assigned = new Set(form.grade_ids)
        const hasAssigned = list.some(g => assigned.has(g.id))
        const hasUnassigned = list.some(g => !assigned.has(g.id))
        if (hasAssigned && hasUnassigned) {
            const shown = new Set(form.grade_ids)
            list = list.filter(g => shown.has(g.id))
        }
    }
    return list
})

const selectedCount = computed(() => form.grade_ids.length)
const totalCount = computed(() => props.grades.length)

function toggleGrade(gradeId) {
    const idx = form.grade_ids.indexOf(gradeId)
    if (idx === -1) {
        form.grade_ids.push(gradeId)
    } else {
        form.grade_ids.splice(idx, 1)
    }
}

function selectAll() {
    form.grade_ids = props.grades.map(g => g.id)
}

function deselectAll() {
    form.grade_ids = []
}

const submit = () => {
    if (form.grade_ids.length === 0) {
        localErrors.value.grade_ids = 'At least one grade must be selected.'
        return
    }
    form.put(route('subjects.update', form.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('success')
            emit('close')
        },
    })
}

const close = () => {
    if (!form.processing) emit('close')
}
</script>

<template>
    <div v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-3"
        @click.self="close">
        <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-800">Edit Subject</h3>
                        <p class="text-xs text-slate-500">Update subject details and grade assignments</p>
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

                    <!-- Name -->
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Name <span class="text-red-400">*</span>
                        </label>
                        <input v-model="form.name"
                            class="w-full rounded-lg border px-3 py-2 text-sm transition focus:outline-none"
                            :class="form.errors.name ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100'" />
                        <p v-if="form.errors.name" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Code -->
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Code</label>
                        <input v-model="form.code"
                            class="w-full rounded-lg border px-3 py-2 text-sm transition focus:outline-none"
                            :class="form.errors.code ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100'" />
                        <p v-if="form.errors.code" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.code }}
                        </p>
                    </div>

                    <!-- Grade Assignments -->
                    <div class="col-span-12">
                        <div class="mb-2 flex items-center justify-between">
                            <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Assign to Grades / Classes <span class="text-red-400">*</span>
                            </label>
                            <span class="text-xs font-medium"
                                :class="selectedCount > 0 ? 'text-indigo-600' : 'text-slate-400'">
                                {{ selectedCount }} of {{ totalCount }} selected
                            </span>
                        </div>

                        <!-- Toolbar -->
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <div class="relative flex-1">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                                <input v-model="gradeSearch" type="text" placeholder="Search grades..."
                                    class="w-full rounded-lg border border-slate-300 py-1.5 pl-8 pr-3 text-xs outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100" />
                            </div>
                            <button type="button" @click="selectAll"
                                class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                                Select All
                            </button>
                            <button type="button" @click="deselectAll"
                                class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                                Clear
                            </button>
                            <button type="button" @click="showAllGrades = !showAllGrades"
                                class="rounded-md border px-2.5 py-1.5 text-xs font-medium transition"
                                :class="showAllGrades
                                    ? 'border-indigo-300 bg-indigo-50 text-indigo-600'
                                    : 'border-slate-300 text-slate-600 hover:bg-slate-50'">
                                <i class="fa-solid" :class="showAllGrades ? 'fa-eye' : 'fa-eye-slash'"></i>
                                {{ showAllGrades ? 'All' : 'Assigned' }}
                            </button>
                        </div>

                        <!-- Grade List -->
                        <div class="max-h-52 overflow-y-auto rounded-xl border"
                            :class="localErrors.grade_ids || form.errors.grade_ids ? 'border-red-400' : 'border-slate-200'">
                            <div v-if="filteredGrades.length === 0"
                                class="flex flex-col items-center py-8 text-slate-400">
                                <i class="fa-solid fa-graduation-cap text-2xl mb-2"></i>
                                <p class="text-xs">No grades match your search</p>
                            </div>
                            <label v-for="grade in filteredGrades" :key="grade.id"
                                class="flex cursor-pointer items-center gap-3 border-b border-slate-100 px-3 py-2.5 transition last:border-0 hover:bg-slate-50"
                                :class="form.grade_ids.includes(grade.id) ? 'bg-indigo-50/60' : ''">
                                <input type="checkbox"
                                    :checked="form.grade_ids.includes(grade.id)"
                                    @change="toggleGrade(grade.id)"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <div class="flex flex-1 items-center gap-2">
                                    <span class="text-sm font-medium text-slate-800">
                                        {{ grade.name }}
                                    </span>
                                    <span v-if="grade.code"
                                        class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                        {{ grade.code }}
                                    </span>
                                </div>
                                <div v-if="form.grade_ids.includes(grade.id)"
                                    class="flex items-center gap-1 text-[10px] font-medium text-indigo-600">
                                    <i class="fa-solid fa-check-circle"></i>
                                    <span class="hidden sm:inline">Assigned</span>
                                </div>
                            </label>
                        </div>

                        <p v-if="localErrors.grade_ids" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ localErrors.grade_ids }}
                        </p>
                        <p v-else-if="form.errors.grade_ids" class="mt-1 flex items-center gap-1 text-xs font-medium text-red-500">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ form.errors.grade_ids }}
                        </p>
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
                    {{ form.processing ? 'Updating...' : 'Update Subject' }}
                </button>
            </div>

        </div>
    </div>
</template>
