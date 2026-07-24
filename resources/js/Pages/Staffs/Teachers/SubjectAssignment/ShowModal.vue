<script setup>
import { computed } from 'vue'

const props = defineProps({
  show: Boolean,
  assignment: Object,
})

const emit = defineEmits(['close'])

const close = () => emit('close')

const detailRows = computed(() => {
  const a = props.assignment
  if (!a) return []

  return [
    { label: 'Academic Year', value: a.academic_year?.name || '-' },
    { label: 'Subject', value: a.subject?.name || '-' },
    { label: 'Grade', value: a.grade?.name || '-' },
    { label: 'Section', value: a.section?.name || 'All Sections' },
    { label: 'Teacher', value: a.staff?.name || 'Not assigned' },
    { label: 'Shift', value: a.shift || '—' },
    { label: 'Start Time', value: a.start_time || '—' },
    { label: 'End Time', value: a.end_time || '—' },
    { label: 'Start Date (BS)', value: a.start_date || '—' },
    { label: 'End Date (BS)', value: a.end_date || '—' },
    { label: 'Credit Hours', value: a.credit_hours ?? '—' },
    { label: 'Periods / Week', value: a.periods_per_week ?? '—' },
    { label: 'Status', value: a.status === 'active' ? 'Active' : 'Cancelled', badge: true },
    ...(a.status === 'inactive' ? [
      { label: 'Cancel Reason', value: a.cancel_reason || '—' },
      { label: 'Cancelled At', value: a.cancelled_at || '—' },
    ] : []),
    { label: 'Created At', value: a.created_at || '—' },
    { label: 'Updated At', value: a.updated_at || '—' },
  ]
})
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3"
    @click.self="close">
    <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl">

      <!-- HEADER -->
      <div class="flex items-center justify-between border-b bg-slate-50 px-4 py-3">
        <div>
          <h3 class="text-base font-semibold text-slate-800">
            Assignment Details
          </h3>
          <p class="text-xs text-slate-500">
            {{ assignment?.subject?.name || '' }} — {{ assignment?.grade?.name || '' }}
          </p>
        </div>
        <button @click="close" class="rounded-md p-1 text-slate-400 hover:bg-slate-100">
          ✕
        </button>
      </div>

      <!-- BODY -->
      <div class="max-h-[75vh] overflow-y-auto p-4">
        <table class="w-full text-sm">
          <tbody>
            <tr v-for="(row, i) in detailRows" :key="i"
              class="border-b border-slate-100 last:border-0">
              <td class="py-2.5 pr-4 text-xs font-semibold uppercase tracking-wider text-slate-500 w-2/5 align-top">
                {{ row.label }}
              </td>
              <td class="py-2.5 text-slate-800 align-top">
                <span v-if="row.badge && assignment?.status === 'active'"
                  class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">
                  Active
                </span>
                <span v-else-if="row.badge && assignment?.status === 'inactive'"
                  class="inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">
                  Cancelled
                </span>
                <span v-else>{{ row.value }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- FOOTER -->
      <div class="flex justify-end border-t bg-slate-50 px-4 py-3">
        <button @click="close"
          class="rounded-lg border px-4 py-2 text-sm hover:bg-slate-100">
          Close
        </button>
      </div>

    </div>
  </div>
</template>
