<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({
    show: Boolean,
    vehicle: Object,
    drivers: Array,
    conductors: Array,
})

const emit = defineEmits(['close', 'refresh'])

const form = useForm({
    vehicle_number: '',
    vehicle_type: '',
    seat_capacity: '',
    driver_id: '',
    conductor_id: '',
    status: 'active',
})

watch(
    () => props.show,
    (open) => {
        if (open && props.vehicle) {
            form.vehicle_number = props.vehicle.vehicle_number ?? ''
            form.vehicle_type = props.vehicle.vehicle_type ?? ''
            form.seat_capacity = props.vehicle.seat_capacity ?? ''
            form.driver_id = props.vehicle.driver_id ?? ''
            form.conductor_id = props.vehicle.conductor_id ?? ''
            form.status = props.vehicle.status ?? 'active'

            form.clearErrors()
        }
    }
)

const submit = () => {
    form.put(route('vehicles.update', props.vehicle.id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('refresh')
            emit('close')
        },
    })
}

const close = () => {
    if (!form.processing) emit('close')
}
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >

        <!-- MODAL -->
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- HEADER -->
            <div class="flex items-center justify-between border-b px-5 py-3">
                <h2 class="text-sm font-semibold text-slate-800">
                    Edit Vehicle
                </h2>

                <button
                    @click="close"
                    class="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                >
                    ✕
                </button>
            </div>

            <!-- BODY -->
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">

                <!-- VEHICLE NUMBER -->
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Vehicle Number
                    </label>

                    <input
                        v-model="form.vehicle_number"
                        type="text"
                        placeholder="BA 1 KA 1234"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    />

                    <p
                        v-if="form.errors.vehicle_number"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.vehicle_number }}
                    </p>
                </div>

                <!-- VEHICLE TYPE -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Vehicle Type
                    </label>

                    <select
                        v-model="form.vehicle_type"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500"
                    >
                        <option value="">Select Type</option>
                        <option>Bus</option>
                        <option>Van</option>
                        <option>Micro Bus</option>
                    </select>

                    <p
                        v-if="form.errors.vehicle_type"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.vehicle_type }}
                    </p>
                </div>

                <!-- SEAT CAPACITY -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Seat Capacity
                    </label>

                    <input
                        v-model="form.seat_capacity"
                        type="number"
                        placeholder="40"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500"
                    />

                    <p
                        v-if="form.errors.seat_capacity"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.seat_capacity }}
                    </p>
                </div>

                <!-- DRIVER -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Driver
                    </label>

                    <select
                        v-model="form.driver_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500"
                    >
                        <option value="">Select Driver</option>

                        <option
                            v-for="driver in drivers"
                            :key="driver.id"
                            :value="driver.id"
                        >
                            {{ driver.name }}
                        </option>
                    </select>

                    <p
                        v-if="form.errors.driver_id"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.driver_id }}
                    </p>
                </div>

                <!-- CONDUCTOR -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Conductor
                    </label>

                    <select
                        v-model="form.conductor_id"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500"
                    >
                        <option value="">Select Conductor</option>

                        <option
                            v-for="conductor in conductors"
                            :key="conductor.id"
                            :value="conductor.id"
                        >
                            {{ conductor.name }}
                        </option>
                    </select>

                    <p
                        v-if="form.errors.conductor_id"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.conductor_id }}
                    </p>
                </div>

                <!-- STATUS -->
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Status
                    </label>

                    <select
                        v-model="form.status"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500"
                    >
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="maintenance">Maintenance</option>
                    </select>

                    <p
                        v-if="form.errors.status"
                        class="mt-1 text-xs text-red-500"
                    >
                        {{ form.errors.status }}
                    </p>
                </div>

            </div>

            <!-- FOOTER -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-5 py-3">

                <button
                    type="button"
                    @click="close"
                    :disabled="form.processing"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    @click="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                    {{ form.processing ? 'Updating...' : 'Update Vehicle' }}
                </button>

            </div>

        </div>
    </div>
</template>