<script setup>
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    leaveType: Object,
})

const form = useForm({
    name: props.leaveType.name,
    code: props.leaveType.code,
    applies_to: props.leaveType.applies_to,
    days_per_year: props.leaveType.days_per_year ?? '',
    is_paid: props.leaveType.is_paid,
    is_active: props.leaveType.is_active,
    color: props.leaveType.color,
    description: props.leaveType.description || '',
})

const appliesToOptions = [
    { value: 'staff', label: 'Staff Only' },
    { value: 'student', label: 'Student Only' },
    { value: 'both', label: 'Both Staff & Student' },
]

const colorOptions = [
    { value: '#EF4444', label: 'Red' },
    { value: '#3B82F6', label: 'Blue' },
    { value: '#10B981', label: 'Green' },
    { value: '#F59E0B', label: 'Yellow' },
    { value: '#8B5CF6', label: 'Purple' },
    { value: '#EC4899', label: 'Pink' },
    { value: '#6B7280', label: 'Gray' },
]

const submit = () => {
    form.put(route('leave-types.update', props.leaveType.id), {
        preserveScroll: true,
    })
}

const cancel = () => router.visit(route('leave-types.index'))
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Edit Leave Type</h1>
                    <p class="text-sm text-slate-500">Update leave type settings</p>
                </div>
            </div>

            <!-- FORM -->
            <div class="rounded-xl border bg-white p-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    <!-- Name -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Name <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. Sick Leave"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                    </div>

                    <!-- Code -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Code <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.code"
                            type="text"
                            placeholder="e.g. SICK"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-red-500">{{ form.errors.code }}</p>
                    </div>

                    <!-- Applies To -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Applies To <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.applies_to"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        >
                            <option v-for="opt in appliesToOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.applies_to" class="mt-1 text-xs text-red-500">{{ form.errors.applies_to }}</p>
                    </div>

                    <!-- Days Per Year -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Days Per Year
                        </label>
                        <input
                            v-model="form.days_per_year"
                            type="number"
                            min="1"
                            placeholder="Leave blank for unlimited"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p class="mt-1 text-xs text-slate-400">Leave empty for unlimited days</p>
                        <p v-if="form.errors.days_per_year" class="mt-1 text-xs text-red-500">{{ form.errors.days_per_year }}</p>
                    </div>

                    <!-- Color -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Color <span class="text-red-500">*</span>
                        </label>
                        <div class="flex items-center gap-3">
                            <div class="flex gap-2">
                                <button
                                    v-for="color in colorOptions"
                                    :key="color.value"
                                    type="button"
                                    @click="form.color = color.value"
                                    class="h-8 w-8 rounded-full border-2 transition"
                                    :class="form.color === color.value ? 'border-slate-800 scale-110' : 'border-transparent'"
                                    :style="{ backgroundColor: color.value }"
                                    :title="color.label"
                                ></button>
                            </div>
                        </div>
                        <p v-if="form.errors.color" class="mt-1 text-xs text-red-500">{{ form.errors.color }}</p>
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                        <input
                            v-model="form.description"
                            type="text"
                            placeholder="Optional description..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <p v-if="form.errors.description" class="mt-1 text-xs text-red-500">{{ form.errors.description }}</p>
                    </div>

                    <!-- Is Paid -->
                    <div>
                        <label class="flex items-center gap-3">
                            <input
                                v-model="form.is_paid"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                            />
                            <span class="text-sm text-slate-700">Paid Leave (affects payroll)</span>
                        </label>
                    </div>

                    <!-- Is Active -->
                    <div>
                        <label class="flex items-center gap-3">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                            />
                            <span class="text-sm text-slate-700">Active (available for use)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- ACTIONS -->
            <div class="flex justify-end gap-3">
                <button
                    @click="cancel"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    Cancel
                </button>
                <button
                    @click="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                    {{ form.processing ? 'Updating...' : 'Update Leave Type' }}
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
