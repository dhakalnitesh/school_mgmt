<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch, nextTick, onMounted } from 'vue'

const props = defineProps({
  show: Boolean,
  assignment: Object,
  teachers: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['close', 'success'])

const form = useForm({
  staff_id: '',
  start_date: '',
  end_date: '',
})

const initDatePickers = async () => {
  await nextTick()
  if (!window.$ || !$.fn.nepaliDatePicker) return

  $('.nepali-datepicker').each(function () {
    try { $(this).nepaliDatePicker('destroy') } catch (e) { /* ignore */ }
  })

  $('.nepali-datepicker').each(function () {
    const $el = $(this)
    $el.nepaliDatePicker({
      ndpYear: true,
      ndpMonth: true,
      ndpYearCount: 10,
      onSelect(selected) {
        if (!selected) return
        $el.val(selected.value)
        $el[0].dispatchEvent(new Event('input'))
      },
    })
  })
}

watch(() => props.show, (val) => {
  if (val && props.assignment) {
    form.staff_id = props.assignment.staff_id || ''
    form.start_date = props.assignment.start_date || ''
    form.end_date = props.assignment.end_date || ''
    form.clearErrors()
    nextTick(() => initDatePickers())
  }
})

onMounted(() => {
  setTimeout(initDatePickers, 300)
})

const submit = () => {
  form.put(route('class-teacher-assignment.update', props.assignment.id), {
    preserveScroll: true,
    onSuccess: () => {
      emit('success')
      emit('close')
    },
  })
}

const close = () => emit('close')
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3">
    <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl">

      <!-- HEADER -->
      <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
        <div>
          <h3 class="text-base font-semibold text-slate-800">
            Edit Class Teacher
          </h3>
          <p class="text-xs text-slate-500">
            {{ assignment?.grade?.name }} — {{ assignment?.section?.name }}
          </p>
        </div>
        <button @click="close" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">
          ✕
        </button>
      </div>

      <!-- BODY -->
      <div class="p-4 space-y-4">

        <div>
          <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Class Teacher
          </label>
          <select v-model="form.staff_id"
            class="w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm">
            <option value="">— Not assigned —</option>
            <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
          </select>
          <p v-if="form.errors.staff_id" class="mt-1 text-xs text-red-500">{{ form.errors.staff_id }}</p>
        </div>

        <div>
          <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Start Date (BS)
          </label>
          <input v-model="form.start_date"
            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
            placeholder="Start Date (BS)" />
          <p v-if="form.errors.start_date" class="mt-1 text-xs text-red-500">{{ form.errors.start_date }}</p>
        </div>

        <div>
          <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            End Date (BS)
          </label>
          <input v-model="form.end_date"
            class="nepali-datepicker w-full rounded-lg border border-slate-300 px-2 py-2.5 text-sm"
            placeholder="End Date (BS)" />
          <p v-if="form.errors.end_date" class="mt-1 text-xs text-red-500">{{ form.errors.end_date }}</p>
        </div>

        <div v-if="form.errors.error" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2">
          <p class="text-sm font-medium text-red-600">{{ form.errors.error }}</p>
        </div>

      </div>

      <!-- FOOTER -->
      <div class="flex justify-end gap-2 border-t bg-slate-50 px-4 py-3">
        <button type="button" @click="close" :disabled="form.processing"
          class="rounded-lg border px-4 py-2 text-sm hover:bg-slate-100">
          Cancel
        </button>
        <button type="button" @click="submit" :disabled="form.processing"
          class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
          {{ form.processing ? 'Updating...' : 'Update' }}
        </button>
      </div>

    </div>
  </div>
</template>

<style scoped>
.nepali-datepicker { background: #fff; }
.nepali-datepicker:disabled { background: #f1f5f9; cursor: not-allowed; opacity: 0.6; }
</style>
