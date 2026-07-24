<script setup>
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    student: Object,
    schedule: Object,
    results: Array,
    overall: Object,
    roll_no: [Number, String],
    section_name: String,
    hasNg: Boolean,
})

function openPrint() {
    window.open(
        route('exam.results.print', [props.schedule.id, props.student.id]) + '?auto_print=1',
        '_blank'
    )
}

function goBack() {
    const searchParams = new URLSearchParams(window.location.search)
    const params = {}
    for (const key of ['academic_year_id', 'grade_id', 'section_id', 'schedule_id', 'student_id']) {
        if (searchParams.has(key)) {
            params[key] = searchParams.get(key)
        }
    }
    router.get(route('exam.results.index'), params)
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Report Card</h1>
                    <p class="text-sm text-slate-500">{{ schedule.exam_type?.name }} - {{ schedule.academic_year?.name }}</p>
                </div>
                <div class="flex gap-2">
                    <button @click="goBack"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-100">
                        ← Back
                    </button>
                    <button @click="openPrint"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                        <i class="fas fa-print mr-1"></i> Print
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-xl border p-6">
                <div class="max-w-4xl mx-auto">
                    <div class="text-center border-b-2 border-gray-800 pb-4 mb-6">
                        <h1 class="text-2xl font-bold">{{ $page.props.school.name }}</h1>
                        <p class="text-sm">{{ $page.props.school.address }}</p>
                        <h2 class="text-xl font-bold mt-2">Report Card</h2>
                        <p class="text-sm">{{ schedule.exam_type.name }} - {{ schedule.academic_year.name }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <p><strong>Name:</strong> {{ student.name }}</p>
                            <p><strong>Grade:</strong> {{ schedule.grade.name }}</p>
                        </div>
                        <div>
                            <p><strong>Roll No:</strong> {{ roll_no ?? '-' }}</p>
                            <p><strong>Section:</strong> {{ section_name ?? '-' }}</p>
                            <p><strong>Exam:</strong> {{ schedule.exam_type.name }}</p>
                        </div>
                    </div>

                    <table class="w-full border-collapse border border-gray-600 text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-gray-600 px-2 py-1">SN</th>
                                <th class="border border-gray-600 px-2 py-1 text-left">Subject</th>
                                <th class="border border-gray-600 px-2 py-1">Theory FM</th>
                                <th class="border border-gray-600 px-2 py-1">Theory OB</th>
                                <th class="border border-gray-600 px-2 py-1">Practical FM</th>
                                <th class="border border-gray-600 px-2 py-1">Practical OB</th>
                                <th class="border border-gray-600 px-2 py-1">Total</th>
                                <th class="border border-gray-600 px-2 py-1">%</th>
                                <th class="border border-gray-600 px-2 py-1">Grade</th>
                                <th class="border border-gray-600 px-2 py-1">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, idx) in results" :key="idx">
                                <td class="border border-gray-600 px-2 py-1 text-center">{{ idx + 1 }}</td>
                                <td class="border border-gray-600 px-2 py-1">{{ row.subject }}</td>
                                <td class="border border-gray-600 px-2 py-1 text-center">{{ row.full_marks_th }}</td>
                                <td class="border border-gray-600 px-2 py-1 text-center">
                                    {{ row.is_absent ? 'AB' : row.obtained_th ?? '-' }}
                                </td>
                                <td class="border border-gray-600 px-2 py-1 text-center">{{ row.full_marks_pr || '-' }}</td>
                                <td class="border border-gray-600 px-2 py-1 text-center">
                                    {{ row.is_absent ? 'AB' : row.obtained_pr ?? '-' }}
                                </td>
                                <td class="border border-gray-600 px-2 py-1 text-center">{{ row.total_obtained }}</td>
                                <td class="border border-gray-600 px-2 py-1 text-center">{{ row.percentage }}%</td>
                                <td class="border border-gray-600 px-2 py-1 text-center">{{ row.grade }}</td>
                                <td class="border border-gray-600 px-2 py-1 text-center"
                                    :class="row.passed ? 'text-green-600' : 'text-red-600'">
                                    {{ row.passed ? 'PASS' : 'FAIL' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="mt-6 text-right">
                        <p><strong>Grand Total:</strong> {{ overall.total_obtained }} / {{ overall.total_full }}</p>
                        <p><strong>Percentage:</strong> {{ overall.percentage }}%</p>
                        <p><strong>Grade:</strong> {{ overall.grade }} (GPA: {{ hasNg ? 'NG' : overall.grade_point }})</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
