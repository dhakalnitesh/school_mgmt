<script setup>
import { reactive, ref, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    vehicles: Array,
    assigned_vehicle_ids: {
        type: Array,
        default: () => [],
    },
    show: Boolean,
})

const emit = defineEmits(['close', 'saved'])

const page = usePage()
const errors = computed(() => page.props.errors || {})

const availableVehicles = computed(() =>
    props.vehicles
        ? props.vehicles.filter(v => !props.assigned_vehicle_ids?.includes(v.id))
        : []
)

const form = reactive({
    name: '',
    start_point: '',
    end_point: '',
    remarks: '',
    status: 1,
    vehicle_id: '',
})

const resetForm = () => {
    form.name = ''
    form.start_point = ''
    form.end_point = ''
    form.remarks = ''
    form.status = 1
    form.vehicle_id = ''
}

const submit = () => {
    router.post(route('routes.store'), form, {
        preserveScroll: true,
        onSuccess: () => {
            resetForm()
            emit('saved')
            emit('close')
        },
        onError: () => {
        },
    })
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 px-4">
        <div class="bg-white w-full max-w-2xl rounded-xl shadow-2xl p-6">
            <div class="flex justify-between items-center mb-4 border-b border-gray-200 pb-3">
                <h2 class="text-xl font-bold text-indigo-600 flex items-center gap-2">
                    <i class="fas fa-route"></i>
                    Create Transport Route
                </h2>
                <button
                    @click="$emit('close')"
                    class="text-gray-400 hover:text-red-500 text-2xl font-bold"
                >
                    &times;
                </button>
            </div>

            <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2 flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">
                        Route Name
                    </label>
                    <input
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. Kathmandu - Pokhara Route"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition"
                    />
                    <p v-if="errors.name" class="text-sm text-red-500">
                        {{ errors.name }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">
                        Start Point
                    </label>
                    <input
                        v-model="form.start_point"
                        type="text"
                        placeholder="e.g. Kathmandu"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition"
                    />
                    <p v-if="errors.start_point" class="text-sm text-red-500">
                        {{ errors.start_point }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">
                        End Point
                    </label>
                    <input
                        v-model="form.end_point"
                        type="text"
                        placeholder="e.g. Pokhara"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition"
                    />
                    <p v-if="errors.end_point" class="text-sm text-red-500">
                        {{ errors.end_point }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">
                        Vehicle
                    </label>
                    <select
                        v-model="form.vehicle_id"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition"
                    >
                        <option value="">Select Vehicle</option>
                        <option
                            v-for="v in availableVehicles"
                            :key="v.id"
                            :value="v.id"
                        >
                            {{ v.vehicle_number }} - {{ v.vehicle_type }}
                        </option>
                    </select>
                    <p v-if="errors.vehicle_id" class="text-sm text-red-500">
                        {{ errors.vehicle_id }}
                    </p>
                    <p v-if="errors.error" class="text-sm text-red-500">
                        {{ errors.error }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">
                        Status
                    </label>
                    <select
                        v-model="form.status"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition"
                    >
                        <option :value="1">Active</option>
                        <option :value="0">Inactive</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700">
                        Remarks
                    </label>
                    <textarea
                        v-model="form.remarks"
                        rows="3"
                        placeholder="Optional notes..."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition"
                    ></textarea>
                </div>

                <div class="md:col-span-2 flex justify-end gap-3 pt-3">
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="px-5 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 transition"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition"
                    >
                        Save Route
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>