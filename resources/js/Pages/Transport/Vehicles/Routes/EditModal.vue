<script setup>
import { reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    show: Boolean,
    route: Object,
    vehicles: Array,
    assigned_vehicle_ids: {
        type: Array,
        default: () => [],
    },
})

const emit = defineEmits([
    'close',
    'refresh',
])

const errors = usePage().props.errors

const availableVehicles = ref([])

watch(
    [() => props.vehicles, () => props.route, () => props.assigned_vehicle_ids],
    ([vehicles, route]) => {
        const excluded = (props.assigned_vehicle_ids || []).filter(
            id => id !== route?.vehicle_id
        )
        availableVehicles.value = vehicles.filter(v => !excluded.includes(v.id))
    },
    { immediate: true }
)

const form = reactive({
    name: '',
    start_point: '',
    end_point: '',
    remarks: '',
    status: 1,
    vehicle_id: '',
})

/**
 * Populate form when route changes
 */
watch(
    () => props.route,
    (route) => {
        if (!route) return

        form.name = route.name ?? ''
        form.start_point = route.start_point ?? ''
        form.end_point = route.end_point ?? ''
        form.remarks = route.remarks ?? ''
        form.status = route.status ?? 1
        form.vehicle_id = route.vehicle_id ?? ''
    },
    { immediate: true }
)

/**
 * Update Route
 */
const submit = () => {
    router.put(
        route('routes.update', props.route.id),
        form,
        {
            preserveScroll: true,

            onSuccess: () => {
                emit('refresh')
                emit('close')
            },
        }
    )
}
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
    >
        <div
            class="w-full max-w-2xl rounded-xl bg-white p-6 shadow-2xl"
        >
            <!-- HEADER -->
            <div
                class="mb-4 flex items-center justify-between border-b border-gray-200 pb-3"
            >
                <h2
                    class="flex items-center gap-2 text-xl font-bold text-indigo-600"
                >
                    <i class="fas fa-route"></i>
                    Edit Transport Route
                </h2>

                <button
                    @click="$emit('close')"
                    class="text-2xl font-bold text-gray-400 hover:text-red-500"
                >
                    &times;
                </button>
            </div>

            <!-- FORM -->
            <form
                @submit.prevent="submit"
                class="grid grid-cols-1 gap-4 md:grid-cols-2"
            >
                <!-- ROUTE NAME -->
                <div class="md:col-span-2">
                    <label
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Route Name
                    </label>

                    <input
                        v-model="form.name"
                        type="text"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5"
                    />

                    <p
                        v-if="errors.name"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ errors.name }}
                    </p>
                </div>

                <!-- START POINT -->
                <div>
                    <label
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Start Point
                    </label>

                    <input
                        v-model="form.start_point"
                        type="text"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5"
                    />

                    <p
                        v-if="errors.start_point"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ errors.start_point }}
                    </p>
                </div>

                <!-- END POINT -->
                <div>
                    <label
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        End Point
                    </label>

                    <input
                        v-model="form.end_point"
                        type="text"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5"
                    />

                    <p
                        v-if="errors.end_point"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ errors.end_point }}
                    </p>
                </div>

                <!-- VEHICLE -->
                <div>
                    <label
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Vehicle
                    </label>

                    <select
                        v-model="form.vehicle_id"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5"
                    >
                        <option value="">
                            Select Vehicle
                        </option>

                        <option
                            v-for="vehicle in availableVehicles"
                            :key="vehicle.id"
                            :value="vehicle.id"
                        >
                            {{ vehicle.vehicle_number }}
                            -
                            {{ vehicle.vehicle_type }}
                        </option>
                    </select>

                    <p
                        v-if="errors.vehicle_id"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ errors.vehicle_id }}
                    </p>
                </div>

                <!-- STATUS -->
                <div>
                    <label
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Status
                    </label>

                    <select
                        v-model="form.status"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5"
                    >
                        <option :value="1">
                            Active
                        </option>

                        <option :value="0">
                            Inactive
                        </option>
                    </select>

                    <p
                        v-if="errors.status"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ errors.status }}
                    </p>
                </div>

                <!-- REMARKS -->
                <div class="md:col-span-2">
                    <label
                        class="mb-1 block text-sm font-medium text-gray-700"
                    >
                        Remarks
                    </label>

                    <textarea
                        v-model="form.remarks"
                        rows="3"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5"
                    ></textarea>

                    <p
                        v-if="errors.remarks"
                        class="mt-1 text-sm text-red-500"
                    >
                        {{ errors.remarks }}
                    </p>
                </div>

                <!-- ACTIONS -->
                <div
                    class="flex justify-end gap-3 pt-3 md:col-span-2"
                >
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="rounded-lg border border-gray-300 px-5 py-2 text-gray-700 hover:bg-gray-100"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2 text-white hover:bg-indigo-700"
                    >
                        Update Route
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>