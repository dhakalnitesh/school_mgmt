<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, ref, nextTick, onMounted } from 'vue'

const props = defineProps({
    show: Boolean,
    academicYear: Object,
})

const emit = defineEmits(['close', 'refresh'])

const form = useForm({
    name: '',
    start_miti: '',
    end_miti: '',
    is_active: false,
    number_of_terms: 4,
})

watch(
    () => props.show,
    async (opened) => {
        if (!opened || !props.academicYear) return;

        form.clearErrors();

        form.name = props.academicYear.name;
        form.start_miti = props.academicYear.start_miti;
        form.end_miti = props.academicYear.end_miti;
        form.is_active = props.academicYear.is_active === 1;
        form.number_of_terms = props.academicYear.number_of_terms ?? 4;

        // console.log('checkbox value:', form.is_active);
        await nextTick();

        if (startMiti.value) {
            startMiti.value.value = props.academicYear.start_miti;
        }

        if (endMiti.value) {
            endMiti.value.value = props.academicYear.end_miti;
        }

        startMitiPicker();
        endMitiPicker();
    }
);

const startMiti = ref(null);
const startMitiPicker = async () => {
    await nextTick();
    // ✅ SAFETY CHECK
    if (!window.$ || !$.fn.nepaliDatePicker) {
        console.error("Nepali DatePicker not loaded");
        return;
    }

    $(startMiti.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,

        onChange: function () {
            const startMiti = this.value;
            console.log(startMiti);
            form.start_miti = startMiti;
        },
    });
};
const endMiti = ref(null);
const endMitiPicker = async () => {
    await nextTick();
    // ✅ SAFETY CHECK
    if (!window.$ || !$.fn.nepaliDatePicker) {
        console.error("Nepali DatePicker not loaded");
        return;
    }

    $(endMiti.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,

        onChange: function () {
            const endMiti = this.value;
            console.log(endMiti);
            form.end_miti = endMiti;
        },
    });
};


const submit = () => {
    form.start_miti = startMiti.value.value;
    form.end_miti = endMiti.value.value;

    form.put(
        route('academicYear.update', props.academicYear.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                emit('refresh');
                emit('close');
            },
        }
    );
};

const close = () => {
    if (!form.processing) {
        emit('close')
    }
}
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">

            <!-- HEADER -->
            <div class="flex items-center justify-between border-b px-5 py-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-800">
                        Edit Academic Year
                    </h3>
                </div>

                <button @click="close" :disabled="form.processing"
                    class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">
                    ✕
                </button>
            </div>

            <!-- BODY -->
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">

                <!-- NAME + NUMBER OF TERMS -->
                <div class="sm:col-span-2">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">
                                Academic Year
                            </label>

                            <input v-model="form.name" type="text" placeholder="2081/2082"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />

                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">
                                {{ form.errors.name }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">
                                No. of Terms
                            </label>

                            <input v-model="form.number_of_terms" type="number" min="1" max="12"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />

                            <p v-if="form.errors.number_of_terms" class="mt-1 text-xs text-red-500">
                                {{ form.errors.number_of_terms }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- START MITI -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        Start Miti (BS)
                    </label>

                    <input ref="startMiti" readonly placeholder="Select Date" type="text"
                        class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />

                    <p v-if="form.errors.start_miti" class="mt-1 text-xs text-red-500">
                        {{ form.errors.start_miti }}
                    </p>
                </div>

                <!-- END MITI -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        End Miti (BS)
                    </label>

                    <input ref="endMiti" readonly placeholder="Select Date" type="text"
                        class="nepali-datepicker w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />

                    <p v-if="form.errors.end_miti" class="mt-1 text-xs text-red-500">
                        {{ form.errors.end_miti }}
                    </p>
                </div>

                <!-- ACTIVE -->
                <div class="sm:col-span-2">
                    <label class="flex items-center gap-3">
                        <input v-model="form.is_active" type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600" />

                        <span class="text-sm text-slate-700">
                            Set as Active Academic Year
                        </span>
                    </label>

                    <p v-if="form.errors.is_active" class="mt-1 text-xs text-red-500">
                        {{ form.errors.is_active }}
                    </p>
                </div>
            </div>

            <!-- FOOTER -->
            <div class="flex justify-end gap-2 border-t bg-slate-50 px-5 py-3">

                <button type="button" @click="close" :disabled="form.processing"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    Cancel
                </button>

                <button type="button" @click="submit" :disabled="form.processing"
                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm text-white disabled:opacity-50">
                    {{ form.processing ? 'Updating...' : 'Update' }}
                </button>

            </div>

        </div>
    </div>
</template>
