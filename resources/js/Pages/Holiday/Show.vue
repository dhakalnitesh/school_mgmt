<script setup>
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    holiday: Object,
})

const back = () => router.visit(route('holidays.index'))
const edit = () => router.visit(route('holidays.edit', props.holiday.id))
</script>

<template>
    <AuthenticatedLayout>

        <div class="space-y-6">

            <!-- HEADER -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Holiday Details</h1>
                    <p class="text-sm text-slate-500">View holiday record</p>
                </div>
                <div class="flex gap-2">
                    <button
                        @click="back"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        <i class="fa-solid fa-arrow-left mr-1"></i> Back
                    </button>
                    <button
                        @click="edit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700"
                    >
                        <i class="fa-regular fa-pen-to-square mr-1"></i> Edit
                    </button>
                </div>
            </div>

            <!-- DETAILS -->
            <div class="rounded-xl border bg-white p-6">

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Title</label>
                        <p class="text-sm font-semibold text-slate-800">{{ holiday.title }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Type</label>
                        <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 capitalize">
                            {{ holiday.holiday_type }}
                        </span>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Academic Year</label>
                        <p class="text-sm text-slate-800">{{ holiday.academic_year?.name || '-' }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Total Days</label>
                        <p class="text-sm text-slate-800">{{ holiday.total_days }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">From Date (BS)</label>
                        <p class="text-sm text-slate-800">{{ holiday.from_date_bs }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">To Date (BS)</label>
                        <p class="text-sm text-slate-800">{{ holiday.to_date_bs }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">From Date (AD)</label>
                        <p class="text-sm text-slate-800">{{ holiday.from_date }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">To Date (AD)</label>
                        <p class="text-sm text-slate-800">{{ holiday.to_date }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Paid Holiday</label>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="holiday.is_paid ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'"
                        >
                            {{ holiday.is_paid ? 'Yes' : 'No' }}
                        </span>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-500">Created By</label>
                        <p class="text-sm text-slate-800">{{ holiday.created_by?.name || '-' }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-500">Description</label>
                        <p class="text-sm text-slate-800">{{ holiday.description || '-' }}</p>
                    </div>

                </div>

            </div>

        </div>

    </AuthenticatedLayout>
</template>
