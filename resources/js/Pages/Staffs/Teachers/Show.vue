<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    teacher: Object,
});

const storageUrl = "/storage/";

const goBack = () => {
    router.visit(route("teachers.index"));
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
                    <h1 class="text-2xl font-bold text-gray-900">Teacher Profile</h1>
                    <p class="text-sm text-gray-500">Detailed information of teacher</p>
                </div>
                <button @click="goBack" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 text-sm">
                    ← Back
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- LEFT SIDEBAR -->
                <div class="space-y-6">
                    <div class="bg-white border rounded-xl p-6 text-center">
                        <div class="mx-auto w-20 h-20 rounded-full bg-indigo-100 flex items-center justify-center text-xl font-bold text-indigo-700">
                            {{ teacher.name?.charAt(0) ?? "T" }}
                        </div>
                        <h2 class="mt-3 text-lg font-semibold text-gray-900">{{ teacher.name }}</h2>
                        <p class="text-sm text-gray-500">{{ teacher.position || 'N/A' }}</p>
                        <div class="mt-3">
                            <span class="inline-flex px-3 py-1 text-xs rounded-full font-medium"
                                :class="{
                                    'bg-green-100 text-green-700': teacher.status === 'active',
                                    'bg-red-100 text-red-700': teacher.status === 'inactive' || teacher.status === 'terminated',
                                    'bg-yellow-100 text-yellow-700': teacher.status === 'pending',
                                }">
                                {{ teacher.status }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-white border rounded-xl p-5 space-y-3">
                        <div>
                            <p class="text-xs text-gray-500">Employee Code</p>
                            <p class="text-sm font-medium">{{ teacher.employee_code || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Email</p>
                            <p class="text-sm font-medium">{{ teacher.email || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Phone</p>
                            <p class="text-sm font-medium">{{ teacher.phone || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Gender</p>
                            <p class="text-sm font-medium capitalize">{{ teacher.gender || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">License No.</p>
                            <p class="text-sm font-medium">{{ teacher.license_no || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Experience</p>
                            <p class="text-sm font-medium">{{ teacher.experience_years ? teacher.experience_years + ' years' : '-' }}</p>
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
                                <p class="text-gray-500">Date of Birth</p>
                                <p class="font-medium">{{ teacher.date_of_birth || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Province</p>
                                <p class="font-medium">{{ teacher.province?.province_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">District</p>
                                <p class="font-medium">{{ teacher.district?.district_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Municipality</p>
                                <p class="font-medium">{{ teacher.municipal?.municipal_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Ward</p>
                                <p class="font-medium">{{ teacher.ward || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Tole</p>
                                <p class="font-medium">{{ teacher.tole || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Current Address -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Current Address</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Province</p>
                                <p class="font-medium">{{ teacher.current_province?.province_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">District</p>
                                <p class="font-medium">{{ teacher.current_district?.district_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Municipality</p>
                                <p class="font-medium">{{ teacher.current_municipal?.municipal_name || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Ward</p>
                                <p class="font-medium">{{ teacher.cu_ward || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Tole</p>
                                <p class="font-medium">{{ teacher.cu_tole || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Employment -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Employment Information</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Position</p>
                                <p class="font-medium">{{ teacher.position || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Employment Type</p>
                                <p class="font-medium capitalize">{{ teacher.employment_type?.replace('_', ' ') || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Joining Date</p>
                                <p class="font-medium">{{ teacher.joining_date || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">End Date</p>
                                <p class="font-medium">{{ teacher.end_date || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Salary</p>
                                <p class="font-medium">{{ teacher.basic_salary ? 'Rs. ' + teacher.basic_salary : '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Status</p>
                                <p class="font-medium capitalize">{{ teacher.status || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Education -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Education</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Highest Qualification</p>
                                <p class="font-medium">{{ teacher.highest_qualification || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Specialization</p>
                                <p class="font-medium">{{ teacher.specialization || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">University</p>
                                <p class="font-medium">{{ teacher.university || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Passing Year</p>
                                <p class="font-medium">{{ teacher.passing_year || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Documents -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4">Documents</h3>
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Passport Photo</p>
                                <a v-if="teacher.documents?.passport_photo" :href="docUrl(teacher.documents.passport_photo)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Citizenship Front</p>
                                <a v-if="teacher.documents?.citizenship_front_photo" :href="docUrl(teacher.documents.citizenship_front_photo)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Citizenship Back</p>
                                <a v-if="teacher.documents?.citizenship_back_photo" :href="docUrl(teacher.documents.citizenship_back_photo)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Police Verification</p>
                                <a v-if="teacher.documents?.police_verification_certificate" :href="docUrl(teacher.documents.police_verification_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Character Certificate</p>
                                <a v-if="teacher.documents?.character_certificate" :href="docUrl(teacher.documents.character_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Resume / CV</p>
                                <a v-if="teacher.documents?.resume_cv" :href="docUrl(teacher.documents.resume_cv)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Bank Document</p>
                                <a v-if="teacher.documents?.bank_document" :href="docUrl(teacher.documents.bank_document)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Secondary Marksheet</p>
                                <a v-if="teacher.documents?.secondary_marksheet" :href="docUrl(teacher.documents.secondary_marksheet)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Higher Secondary Marksheet</p>
                                <a v-if="teacher.documents?.higher_secondary_marksheet" :href="docUrl(teacher.documents.higher_secondary_marksheet)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Bachelor Certificate</p>
                                <a v-if="teacher.documents?.bachelor_certificate" :href="docUrl(teacher.documents.bachelor_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Master Certificate</p>
                                <a v-if="teacher.documents?.master_certificate" :href="docUrl(teacher.documents.master_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Teaching License</p>
                                <a v-if="teacher.documents?.teaching_license" :href="docUrl(teacher.documents.teaching_license)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Experience Certificate</p>
                                <a v-if="teacher.documents?.experience_certificate" :href="docUrl(teacher.documents.experience_certificate)" target="_blank" class="text-indigo-600 font-medium">View File</a>
                                <p v-else>-</p>
                            </div>
                        </div>
                    </div>

                    <!-- Remarks -->
                    <div class="bg-white border rounded-xl p-6">
                        <h3 class="text-sm font-semibold text-gray-700 mb-2">Remarks</h3>
                        <p class="text-sm text-gray-600">{{ teacher.remarks || 'No remarks available.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
