<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, ref, computed } from 'vue'

const props = defineProps({ show: Boolean, feeTypes: Array, grades: Array, academicYears: Array })
const emit = defineEmits(['close', 'success'])

const duplicateError = ref('')
const rowErrors = ref([])

const filteredGrades = computed(() => {
    if (!form.academic_year_id) return props.grades
    return props.grades.filter(g =>
        g.academic_years?.some(y => y.id == form.academic_year_id)
    )
})

const defaultStructure = () => ({
    fee_type_id: '',
    amount: '',
})

const form = useForm({
    grade_id: '',
    academic_year_id: '',
    structures: [defaultStructure()],
})

watch(() => props.show, (val) => {
    if (val) {
        form.reset()
        form.clearErrors()
        duplicateError.value = ''
        rowErrors.value = []
        form.structures = [defaultStructure()]
        if (props.academicYears?.length) {
            const active = props.academicYears.find(y => y.is_active)
            form.academic_year_id = active?.id || props.academicYears[0].id
        }
        if (filteredGrades.value?.length) {
            form.grade_id = filteredGrades.value[0].id
        }
    }
})

const addRow = () => {
    form.structures.push(defaultStructure())
    rowErrors.value.push([])
}

const removeRow = (index) => {
    if (form.structures.length > 1) {
        form.structures.splice(index, 1)
        rowErrors.value.splice(index, 1)
    }
}

const submit = () => {
    duplicateError.value = ''
    rowErrors.value = []
    form.clearErrors()

    if (!form.grade_id || !form.academic_year_id) return

    let hasError = false
    form.structures.forEach((s, i) => {
        const errs = []
        if (!s.fee_type_id) errs.push('Select a fee type.')
        if (!s.amount && s.amount !== 0) errs.push('Enter the amount.')
        rowErrors.value[i] = errs
        if (errs.length) hasError = true
    })

    if (hasError) return

    const ids = form.structures.map(s => s.fee_type_id).filter(Boolean)
    if (new Set(ids).size !== ids.length) {
        duplicateError.value = 'Duplicate fee types are not allowed.'
        return
    }

    form.post(route('fee.structures.store'), {
        preserveScroll: true,
        onSuccess: () => { form.reset(); emit('success'); emit('close') },
        onError: () => {
            for (const key of Object.keys(form.errors)) {
                const match = key.match(/structures\.(\d+)\.(\w+)/)
                if (match) {
                    const idx = parseInt(match[1])
                    if (!rowErrors.value[idx] || !rowErrors.value[idx].length) {
                        if (!rowErrors.value[idx]) rowErrors.value[idx] = []
                        rowErrors.value[idx].push('Please fix this field.')
                    }
                }
            }
        },
    })
}

const close = () => { if (!form.processing) emit('close') }
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3">
        <div class="w-full max-w-xl overflow-hidden rounded-xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">Create Fee Structure</h3>
                    <p class="text-xs text-slate-500">Set fee amounts for multiple fee types at once</p>
                </div>
                <button @click="close" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">&times;</button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto p-4">
                <!-- Grade + Year -->
                <div class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Academic Year</label>
                        <select v-model="form.academic_year_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Select Year</option>
                            <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                        </select>
                        <p v-if="form.errors.academic_year_id" class="mt-1 text-xs text-red-500">{{ form.errors.academic_year_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Grade / Class</label>
                        <select v-model="form.grade_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Select Grade</option>
                            <option v-for="g in filteredGrades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                        <p v-if="form.errors.grade_id" class="mt-1 text-xs text-red-500">{{ form.errors.grade_id }}</p>
                    </div>
                </div>

                <!-- Duplicate Error -->
                <div v-if="duplicateError" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2">
                    <p class="text-sm font-medium text-red-600">{{ duplicateError }}</p>
                </div>

                <!-- Dynamic Rows -->
                <div v-for="(s, index) in form.structures" :key="index"
                    class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3"
                    :class="rowErrors[index]?.length ? 'border-red-300' : ''">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Fee {{ index + 1 }}</span>
                        <button v-if="form.structures.length > 1" type="button" @click="removeRow(index)"
                            class="rounded-md bg-red-50 px-2 py-1 text-xs text-red-600 hover:bg-red-100">Remove</button>
                    </div>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Fee Type</label>
                            <select v-model="s.fee_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Select Fee Type</option>
                                <option v-for="ft in feeTypes" :key="ft.id" :value="ft.id">{{ ft.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Amount (Rs.)</label>
                            <input v-model="s.amount" type="number" step="0.01" min="0" placeholder="1200"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <p v-if="rowErrors[index]?.length" class="mt-1.5 text-xs text-red-500">
                        <i class="fa-solid fa-circle-exclamation mr-1"></i>
                        {{ rowErrors[index].join(' ') }}
                    </p>
                </div>

                <button type="button" @click="addRow"
                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm font-medium text-indigo-600 hover:bg-indigo-100">
                    + Add Fee Type
                </button>
            </div>

            <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">
                <button type="button" @click="close" :disabled="form.processing"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
                <button type="button" @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ form.processing ? 'Saving...' : 'Save ' + form.structures.length + ' Fee' + (form.structures.length > 1 ? 's' : '') }}
                </button>
            </div>
        </div>
    </div>
</template>
