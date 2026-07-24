<script setup>
import { reactive, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  routes: Array,
  academicYears: Array,
  show: Boolean,
})

const emit = defineEmits(['close'])

const availableRoutes = ref([...props.routes])

const form = reactive({
  name: '',
  route_id: '',
  academic_year_id: '',
  pickup_time: '',
  drop_time: '',
  fee: '',
  status: 'active',
  remarks: '',
})

const errors = ref({})

watch(() => props.show, (val) => {
  if (val) errors.value = {}
})

const submit = () => {
  router.post(route('stations.store'), form, {
    preserveScroll: true,
    onError: (err) => { errors.value = err },
    onSuccess: () => {
      emit('close')
      form.name = ''
      form.route_id = ''
      form.academic_year_id = ''
      form.pickup_time = ''
      form.drop_time = ''
      form.fee = ''
      form.status = 'active'
      form.remarks = ''
      errors.value = {}
    },
  })
}
</script>

<template>
  <div v-if="show" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 px-4">
    <div class="bg-white w-full max-w-2xl rounded-xl shadow-2xl p-6">

      <!-- HEADER -->
      <div class="flex justify-between items-center mb-4 border-b border-gray-200 pb-3">
        <h2 class="text-xl font-bold text-indigo-600 flex items-center gap-2">
          <i class="fas fa-map-marker-alt"></i>
          Create Station
        </h2>
        <button @click="$emit('close')" title="Close"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
          &times;
        </button>
      </div>

      <p v-if="errors.error" class="text-red-500 text-sm mb-2">{{ errors.error }}</p>

      <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-4">

       
         <!-- ACADEMIC YEAR -->
        <div class="md:col-span-2 flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Academic Year</label>
          <select v-model="form.academic_year_id"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition">
            <option value="">Select Year</option>
            <option v-for="y in props.academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
          </select>
          <p v-if="errors.academic_year_id" class="text-sm text-red-500 mt-1">{{ errors.academic_year_id }}</p>
        </div>

       

         <!-- STATION NAME -->
        <div class="flex flex-col gap-1">
         
           <label class="text-sm font-medium text-gray-700">Station Name</label>
          <input v-model="form.name" type="text" placeholder="e.g. Kalanki Station"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition" />
          <p v-if="errors.name" class="text-sm text-red-500 mt-1">{{ errors.name }}</p>
        </div>

         <!-- ROUTE -->
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Route</label>
          <select v-model="form.route_id"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition">
            <option value="">Select Route</option>
            <option v-for="r in availableRoutes" :key="r.id" :value="r.id">{{ r.name }}</option>
          </select>
          <p v-if="errors.route_id" class="text-sm text-red-500 mt-1">{{ errors.route_id }}</p>
        </div>

        <!-- STATUS -->
        <!-- <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Status</label>
          <select v-model="form.status"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div> -->

        <!-- PICKUP TIME -->
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Pickup Time</label>
          <input v-model="form.pickup_time" type="time"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition" />
          <p v-if="errors.pickup_time" class="text-sm text-red-500 mt-1">{{ errors.pickup_time }}</p>
        </div>

        <!-- DROP TIME -->
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Drop Time</label>
          <input v-model="form.drop_time" type="time"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition" />
          <p v-if="errors.drop_time" class="text-sm text-red-500 mt-1">{{ errors.drop_time }}</p>
        </div>

        <!-- FEE -->
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Fee</label>
          <input v-model="form.fee" type="number" step="0.01" placeholder="0.00"
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition" />
          <p v-if="errors.fee" class="text-sm text-red-500 mt-1">{{ errors.fee }}</p>
        </div>

        <!-- REMARKS -->
        <div class="flex flex-col gap-1">
          <label class="text-sm font-medium text-gray-700">Remarks</label>
          <input v-model="form.remarks" type="text" placeholder="Optional note..."
            class="border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none transition" />
        </div>

        <!-- ACTIONS -->
        <div class="md:col-span-2 flex justify-end gap-3 pt-3">
          <button type="button" @click="$emit('close')"
            class="px-5 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 transition">
            Cancel
          </button>
          <button type="submit"
            class="px-5 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition">
            Save Station
          </button>
        </div>

      </form>
    </div>
  </div>
</template>
