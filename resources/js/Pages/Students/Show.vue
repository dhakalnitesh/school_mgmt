<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    student: Object,
});

const storageUrl = "/storage/";

const goBack = () => {
    router.visit(route("students.index"));
};

const docUrl = (path) => {
    if (!path) return null;
    return path.startsWith('http') ? path : storageUrl + path;
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="max-w-6xl mx-auto p-6 space-y-6">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Student Profile</h1>
                    <p class="text-sm text-gray-500">Detailed information of student</p>
                </div>
                <div class="flex gap-2">
                    <button @click="router.visit(route('fee.service-enrollments', {search: student.student_code}))"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm">
                        Manage Enrollments
                    </button>
                    <button @click="goBack" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 text-sm">
                        ← Back
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- LEFT SIDEBAR -->
                <div class="space-y-6">
                    <div class="bg-white border rounded-xl p-6 text-center">
                        <div class="mx-auto w-20 h-20 rounded-full bg-indigo-100 flex items-center justify-center text-xl font-bold text-indigo-700">
                            {{ student.name?.charAt(0) ?? "S" }}
                        </div>
                        <h2 class="mt-3 text-lg font-semibold text-gray-900">{{ student.name }}</h2>
                        <p class="text-sm text-gray-500">{{ student.student_type?.name || 'N/A' }}</p>
                        <div class="mt-3">
                            <span class="inline-flex px-3 py-1 text-xs rounded-full font-medium"
                                :class="{
                                    'bg-green-100 text-green-700': (student.academic_records?.[0]?.status || 'active') === 'active',
                                    'bg-red-100 text-red-700': ['inactive', 'transferred', 'dropped'].includes(student.academic_records?.[0]?.status),
                                    'bg-yellow-100 text-yellow-700': student.academic_records?.[0]?.status === 'promoted',
                                }">
                                {{ student.academic_records?.[0]?.status || 'active' }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-white border rounded-xl p-5 space-y-3">
                        <div>
                            <p class="text-xs text-gray-500">Student Code</p>
                            <p class="text-sm font-medium">{{ student.student_code || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Registration No.</p>
                            <p class="text-sm font-medium">{{ student.registration_no || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">EMIS ID</p>
                            <p class="text-sm font-medium">{{ student.emis_id || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Gender</p>
                            <p class="text-sm font-medium capitalize">{{ student.gender || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Student Type</p>
                            <p class="text-sm font-medium">{{ student.student_type?.name || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Category</p>
                            <p class="text-sm font-medium">{{ student.student_category?.name || '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- MAIN CONTENT -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Personal -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Personal Information</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Full Name</p>
                                <p class="font-medium">{{ student.name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Date of Birth (AD)</p>
                                <p class="font-medium">{{ student.date_of_birth || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Date of Birth (BS)</p>
                                <p class="font-medium">{{ student.dob_bs || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Gender</p>
                                <p class="font-medium capitalize">{{ student.gender || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Address -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Permanent Address</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Province</p>
                                <p class="font-medium">{{ student.province?.province_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">District</p>
                                <p class="font-medium">{{ student.district?.district_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Municipality</p>
                                <p class="font-medium">{{ student.municipal?.municipal_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Ward</p>
                                <p class="font-medium">{{ student.ward || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Tole</p>
                                <p class="font-medium">{{ student.tole || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Current Address -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Current Address</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Province</p>
                                <p class="font-medium">{{ student.current_province?.province_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">District</p>
                                <p class="font-medium">{{ student.current_district?.district_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Municipality</p>
                                <p class="font-medium">{{ student.current_municipal?.municipal_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Ward</p>
                                <p class="font-medium">{{ student.cu_ward || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Tole</p>
                                <p class="font-medium">{{ student.cu_tole || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Academic Records -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Academic Information</h3>
                        <div v-if="student.academic_records?.length" class="space-y-3">
                            <div v-for="(record, idx) in student.academic_records" :key="record.id"
                                class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="grid md:grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p class="text-gray-500">Academic Year</p>
                                        <p class="font-medium">{{ record.academic_year?.name || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Grade</p>
                                        <p class="font-medium">{{ record.grade?.name || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Section</p>
                                        <p class="font-medium">{{ record.section?.name || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Roll No.</p>
                                        <p class="font-medium">{{ record.roll_no || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Admission Date</p>
                                        <p class="font-medium">{{ record.admission_date || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Status</p>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="{
                                                'bg-green-100 text-green-700': record.status === 'active',
                                                'bg-yellow-100 text-yellow-700': record.status === 'promoted',
                                                'bg-red-100 text-red-700': record.status === 'transferred' || record.status === 'dropped',
                                                'bg-gray-100 text-gray-600': record.status === 'inactive',
                                            }">
                                            {{ record.status }}
                                        </span>
                                    </div>
                                    <div v-if="record.remarks" class="md:col-span-2">
                                        <p class="text-gray-500">Remarks</p>
                                        <p class="font-medium">{{ record.remarks }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-sm text-gray-500">No academic records found.</p>
                    </div>

                    <!-- Parent Details -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Parent / Guardian Details</h3>
                        <div v-if="student.parent_detail" class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Father's Name</p>
                                <p class="font-medium">{{ student.parent_detail.father_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Father's Phone</p>
                                <p class="font-medium">{{ student.parent_detail.father_number || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Father's Occupation</p>
                                <p class="font-medium">{{ student.parent_detail.father_occupation || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Mother's Name</p>
                                <p class="font-medium">{{ student.parent_detail.mother_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Mother's Phone</p>
                                <p class="font-medium">{{ student.parent_detail.mother_number || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Mother's Occupation</p>
                                <p class="font-medium">{{ student.parent_detail.mother_occupation || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Guardian's Name</p>
                                <p class="font-medium">{{ student.parent_detail.guardian_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Guardian's Phone</p>
                                <p class="font-medium">{{ student.parent_detail.guardian_contact_number || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Parent Email</p>
                                <p class="font-medium">{{ student.parent_detail.parent_email || '-' }}</p>
                            </div>
                        </div>
                        <p v-else class="text-sm text-gray-500">No parent details available.</p>
                    </div>

                    <!-- Transport (from Service Enrollments) -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Transport Details</h3>
                        <div v-if="student.student_service_enrollments?.length" class="space-y-3">
                            <div v-for="enrollment in student.student_service_enrollments" :key="enrollment.id"
                                class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                <div class="grid md:grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p class="text-gray-500">Route</p>
                                        <p class="font-medium">{{ enrollment.transport_assignment?.route?.name || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Station</p>
                                        <p class="font-medium">{{ enrollment.transport_assignment?.station?.name || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Pick-Up Time</p>
                                        <p class="font-medium">{{ enrollment.transport_assignment?.pick_up_time || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Drop Time</p>
                                        <p class="font-medium">{{ enrollment.transport_assignment?.drop_time || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Effective From (BS)</p>
                                        <p class="font-medium">{{ enrollment.effective_from_bs || '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Effective To (BS)</p>
                                        <p class="font-medium">{{ enrollment.effective_to_bs || '—' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-500">Status</p>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="{
                                                'bg-green-100 text-green-700': enrollment.status === 'active',
                                                'bg-red-100 text-red-700': enrollment.status === 'closed',
                                            }">
                                            {{ enrollment.status }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-sm text-gray-500">Transport not assigned.</p>
                    </div>

                    <!-- Previous School -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Previous School Record</h3>
                        <div v-if="student.previous_school" class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">School Name</p>
                                <p class="font-medium">{{ student.previous_school.previous_school || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Last Class</p>
                                <p class="font-medium">{{ student.previous_school.last_class || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">GPA</p>
                                <p class="font-medium">{{ student.previous_school.gpa || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">School Address</p>
                                <p class="font-medium">{{ student.previous_school.school_address || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Gradesheet</p>
                                <a v-if="student.previous_school.gradesheet" :href="docUrl(student.previous_school.gradesheet)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Transfer Certificate</p>
                                <a v-if="student.previous_school.transfer_certificate" :href="docUrl(student.previous_school.transfer_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                        </div>
                        <p v-else class="text-sm text-gray-500">No previous school record.</p>
                    </div>

                    <!-- Documents -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Documents</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Photo</p>
                                <a v-if="student.photo" :href="docUrl(student.photo)" target="_blank" class="text-indigo-600 font-medium">View Photo</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Document</p>
                                <a v-if="student.document" :href="docUrl(student.document)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Citizenship / Birth Certificate</p>
                                <a v-if="student.citizenship_birth_certificate" :href="docUrl(student.citizenship_birth_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
