<script setup>
import { Head, router } from '@inertiajs/vue3'
import { computed, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
    student: Object,
    schedule: Object,
    results: Array,
    overall: Object,
    roll_no: [Number, String],
    section_name: String,
    hasNg: Boolean,
    gpa: [Number, String],
})

const page = usePage()
const school = page.props.school

const logoUrl = computed(() => {
    if (!school.logo) return null
    return school.logo.startsWith('http') ? school.logo : '/storage/' + school.logo
})

const teacherRemark = computed(() => {
    if (props.hasNg) {
        return 'You need to put in more effort. Stay motivated, practice regularly, and don\'t give up. Improvement is always possible.'
    }
    const grade = props.overall?.grade
    const remarks = {
        'A+': 'Outstanding performance! Keep up the excellent work and continue striving for excellence.',
        'A': 'Excellent work! You have performed very well. Keep it up.',
        'B+': 'Very good performance. Keep up the spirit and aim even higher.',
        'B': 'Good job. Continue working consistently to achieve even better results.',
        'C+': 'Satisfactory performance. With more practice and dedication, you can improve further.',
        'C': 'Fair performance. Work harder and focus on strengthening your understanding of the subjects.',
    }
    return remarks[grade] || 'You need to put in more effort. Stay motivated, practice regularly, and don\'t give up. Improvement is always possible.'
})

function printMarksheet() {
    window.print()
}

onMounted(() => {
    if (window.location.search.includes('auto_print=1')) {
        setTimeout(printMarksheet, 500)
    }
})
</script>

<template>
    <Head title="Marksheet" />

    <div class="mx-auto max-w-[148mm]">
        <!-- Toolbar -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 no-print">
            <button @click="router.visit(route('exam.results.student', [schedule.id, student.id]))"
                class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to Results
            </button>
            <button @click="printMarksheet"
                class="rounded-lg bg-indigo-600 px-5 py-2 text-sm text-white hover:bg-indigo-700">
                <i class="fa-solid fa-print mr-1"></i> Print Marksheet
            </button>
        </div>

        <!-- Marksheet -->
        <div id="marksheetArea" class="border bg-white shadow-sm" style="padding: 5mm 8mm;">

            <!-- Header with Logo -->
            <div class="flex items-center justify-center border-b-2 border-black pb-4 mb-4">
                <div v-if="logoUrl" class="w-[100px] mr-5 flex-shrink-0">
                    <img :src="logoUrl" alt="School Logo" class="max-w-full h-auto max-h-[100px] object-contain" />
                </div>
                <div class="flex-1 text-center">
                    <h1 class="text-2xl font-bold uppercase tracking-wide m-0">{{ school.name }}</h1>
                    <h2 class="text-lg font-bold my-1">{{ school.address }}</h2>
                    <div class="text-sm my-1 leading-tight">
                        Ward No: {{ school.ward_no || 'W000000001' }}
                        <span v-if="school.phone"> | Phone: {{ school.phone }}</span>
                        <span v-if="school.email"> | Email: {{ school.email }}</span>
                    </div>
                    <h3 class="text-xl font-bold mt-4 uppercase underline tracking-wide">ACADEMIC MARKSHEET</h3>
                </div>
            </div>

            <!-- Student Info -->
            <div class="border border-black mb-4 p-3 text-sm bg-gray-50 rounded">
                <div class="flex justify-between mb-2 last:mb-0">
                    <div class="flex-1 mr-4"><strong>Student Name:</strong> {{ student.name }}</div>
                    <div class="flex-1 mr-4"><strong>Code:</strong> {{ student.student_code }}</div>
                    <div class="flex-1"><strong>Roll No:</strong> {{ roll_no || '-' }}</div>
                </div>
                <div class="flex justify-between">
                    <div class="flex-1 mr-4"><strong>Section:</strong> {{ section_name || '-' }}</div>
                    <div class="flex-1 mr-4"><strong>Academic Year:</strong> {{ schedule.academic_year?.name || '-' }}</div>
                    <div class="flex-1"><strong>Exam:</strong> {{ schedule.exam_type?.name || '-' }}</div>
                </div>
            </div>

            <!-- Marks Table -->
            <table class="w-full border-collapse mb-4 text-sm" style="border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[6%] min-w-[25px]">S.N.</th>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[32%]">SUBJECTS</th>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[8%]">C.H.</th>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[22%]">THEORY</th>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[18%]">PRACTICAL</th>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[8%]">G.P.A.</th>
                        <th class="border border-black p-2 text-center font-bold bg-gray-100 w-[10%]">REMARKS</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, idx) in results" :key="idx">
                        <td class="border border-black p-2 text-center">{{ idx + 1 }}</td>
                        <td class="border border-black p-2 text-left pl-2">{{ row.subject }}</td>
                        <td class="border border-black p-2 text-center">{{ row.credit_hours ?? '-' }}</td>
                        <td class="border border-black p-2 text-center">
                            {{ row.theory_grade }}
                        </td>
                        <td class="border border-black p-2 text-center">
                            <template v-if="row.full_marks_pr">
                                {{ row.practical_grade }}
                            </template>
                            <template v-else>—</template>
                        </td>
                        <td class="border border-black p-2 text-center">{{ Number(row.grade_point) > 0 ? Number(row.grade_point).toFixed(2) : '0.00' }}</td>
                        <td class="border border-black p-2 text-center">{{ row.status_text }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- Notes Section -->
            <div class="border border-black mb-4 p-3 text-xs bg-gray-50 rounded">
                <p class="my-1 leading-normal"><strong>1.</strong> One Credit Hour Equals 32 Clock Hours</p>
                <p class="my-1 leading-normal"><strong>2.</strong> TH: Theory &nbsp;&nbsp; PR: Practical &nbsp;&nbsp; Abs: Absent &nbsp;&nbsp; CH: Credit Hour &nbsp;&nbsp; (—): Not Applicable</p>
            </div>

            <!-- GPA Section -->
            <div class="text-right font-bold text-base pr-2 mb-4">
                GRADE POINT AVERAGE (GPA): {{ hasNg ? 'NG' : (gpa ? Number(gpa).toFixed(2) : '0.00') }}
            </div>

            <!-- Teacher's Remarks -->
            <div class="border border-black mb-4 p-3 text-sm bg-gray-50 rounded">
                <p class="font-bold mb-1">Teacher's Remarks:</p>
                <p class="italic text-xs leading-relaxed">{{ teacherRemark }}</p>
            </div>

            <!-- Signature Area -->
            <div class="flex justify-between items-start mt-8">
                <div class="w-[45%] text-center">
                    <strong>CLASS TEACHER</strong>
                    <div class="border-t border-black w-[250px] inline-block mt-16"></div>
                </div>
                <div class="w-[45%] text-center">
                    <strong>PRINCIPAL</strong>
                    <div class="border-t border-black w-[250px] inline-block mt-16"></div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@media print {
    @page { size: A5; margin: 3mm; }

    .no-print { display: none !important; }
    .max-w-\[148mm\] { max-width: 100% !important; }

    #marksheetArea { padding: 3mm 5mm !important; }

    #marksheetArea .pb-4 { padding-bottom: 2mm !important; }
    #marksheetArea .mb-4 { margin-bottom: 2mm !important; }
    #marksheetArea .p-3 { padding: 2mm !important; }
    #marksheetArea .p-2 { padding: 1.5mm 2mm !important; }
    #marksheetArea .p-1 { padding: 1mm !important; }
    #marksheetArea .my-1 { margin-top: 0.5mm !important; margin-bottom: 0.5mm !important; }
    #marksheetArea .mt-4 { margin-top: 2mm !important; }
    #marksheetArea .mt-12 { margin-top: 6mm !important; }
    #marksheetArea .mt-16 { margin-top: 12mm !important; }
    #marksheetArea .mr-4 { margin-right: 3mm !important; }
    #marksheetArea .mr-5 { margin-right: 4mm !important; }
    #marksheetArea .gap-2 { gap: 2mm !important; }
    #marksheetArea .border-b-2 { border-bottom-width: 0.5pt !important; padding-bottom: 2mm !important; margin-bottom: 2mm !important; }
    #marksheetArea .w-\[250px\] { width: 70mm !important; }
    #marksheetArea .min-w-\[30px\] { min-width: auto !important; }

    #marksheetArea .text-2xl { font-size: 13pt !important; }
    #marksheetArea .text-xl { font-size: 11pt !important; }
    #marksheetArea .text-lg { font-size: 10pt !important; }
    #marksheetArea .text-base { font-size: 9pt !important; }
    #marksheetArea .text-sm { font-size: 8pt !important; }
    #marksheetArea .text-xs { font-size: 7pt !important; }
    #marksheetArea .leading-tight { line-height: 1.1 !important; }

    #marksheetArea table th,
    #marksheetArea table td { font-size: 7.5pt !important; padding: 1.2mm 1.5mm !important; }

    #marksheetArea table { page-break-inside: avoid !important; }
}
</style>
