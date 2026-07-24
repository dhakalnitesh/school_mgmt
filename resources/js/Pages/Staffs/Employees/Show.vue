<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    employee: Object,
});

const goBack = () => {
    router.visit(route("employees.index"));
};
</script>

<template>
<AuthenticatedLayout>

<div class="max-w-6xl mx-auto p-6 space-y-6">

    <!-- HEADER -->
    <div class="flex justify-between items-start">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Employee Profile
            </h1>
            <p class="text-sm text-gray-500">
                Detailed information of employee
            </p>
        </div>

        <button
            @click="goBack"
            class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 text-sm"
        >
            ← Back
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- LEFT SIDEBAR -->
        <div class="space-y-6">

            <!-- PROFILE CARD -->
            <div class="bg-white border rounded-xl p-6 text-center">

                <div class="mx-auto w-20 h-20 rounded-full bg-indigo-100 flex items-center justify-center text-xl font-bold text-indigo-700">
                    {{ employee.name?.charAt(0) ?? "E" }}
                </div>

                <h2 class="mt-3 text-lg font-semibold text-gray-900">
                    {{ employee.name }}
                </h2>

                <p class="text-sm text-gray-500">
                    {{ employee.position }}
                </p>

                <div class="mt-3">
                    <span class="inline-flex px-3 py-1 text-xs rounded-full font-medium"
                        :class="{
                            'bg-green-100 text-green-700': employee.status === 'active',
                            'bg-red-100 text-red-700': employee.status === 'inactive',
                            'bg-yellow-100 text-yellow-700': employee.status === 'pending',
                            'bg-gray-100 text-gray-700': !employee.status
                        }"
                    >
                        {{ employee.status }}
                    </span>
                </div>
            </div>

            <!-- QUICK INFO -->
            <div class="bg-white border rounded-xl p-5 space-y-3">

                <div>
                    <p class="text-xs text-gray-500">Employee Code</p>
                    <p class="text-sm font-medium">{{ employee.employee_code || "-" }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Email</p>
                    <p class="text-sm font-medium">{{ employee.email || "-" }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Phone</p>
                    <p class="text-sm font-medium">{{ employee.phone || "-" }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Gender</p>
                    <p class="text-sm font-medium">{{ employee.gender || "-" }}</p>
                </div>

            </div>

        </div>

        <!-- MAIN CONTENT -->
        <div class="lg:col-span-2 space-y-6">

            <!-- PERSONAL -->
            <div class="bg-white border rounded-xl p-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">
                    Personal Information
                </h3>

                <div class="grid md:grid-cols-2 gap-4 text-sm">

                    <div>
                        <p class="text-gray-500">Date of Birth</p>
                        <p class="font-medium">{{ employee.date_of_birth || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Province</p>
                        <p class="font-medium">{{ employee.province?.province_name || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">District</p>
                        <p class="font-medium">{{ employee.district?.name || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Municipality</p>
                        <p class="font-medium">{{ employee.municipal?.name || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Ward</p>
                        <p class="font-medium">{{ employee.ward || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Tole</p>
                        <p class="font-medium">{{ employee.tole || "-" }}</p>
                    </div>

                </div>
            </div>

            <!-- EMPLOYMENT -->
            <div class="bg-white border rounded-xl p-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">
                    Employment Information
                </h3>

                <div class="grid md:grid-cols-2 gap-4 text-sm">

                    <div>
                        <p class="text-gray-500">Position</p>
                        <p class="font-medium">{{ employee.position || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Department</p>
                        <p class="font-medium">{{ employee.department || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Joining Date</p>
                        <p class="font-medium">{{ employee.joining_date || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Employment Type</p>
                        <p class="font-medium">{{ employee.employment_type || "-" }}</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Salary</p>
                        <p class="font-medium">
                            {{ employee.basic_salary ? "Rs. " + employee.basic_salary : "-" }}
                        </p>
                    </div>

                    <div>
                        <p class="text-gray-500">Status</p>
                        <p class="font-medium">{{ employee.status || "-" }}</p>
                    </div>

                </div>
            </div>

            <!-- DOCUMENTS -->
            <div class="bg-white border rounded-xl p-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">
                    Documents
                </h3>

                <div class="grid md:grid-cols-2 gap-4 text-sm">

                    <div>
                        <p class="text-gray-500">Passport Photo</p>
                        <a v-if="employee.passport_photo"
                           :href="employee.passport_photo"
                           target="_blank"
                           class="text-indigo-600 font-medium">
                            View File
                        </a>
                        <p v-else>-</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Citizenship Front</p>
                        <a v-if="employee.citizenship_front_photo"
                           :href="employee.citizenship_front_photo"
                           target="_blank"
                           class="text-indigo-600 font-medium">
                            View File
                        </a>
                        <p v-else>-</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Citizenship Back</p>
                        <a v-if="employee.citizenship_back_photo"
                           :href="employee.citizenship_back_photo"
                           target="_blank"
                           class="text-indigo-600 font-medium">
                            View File
                        </a>
                        <p v-else>-</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Resume / CV</p>
                        <a v-if="employee.resume_cv"
                           :href="employee.resume_cv"
                           target="_blank"
                           class="text-indigo-600 font-medium">
                            View File
                        </a>
                        <p v-else>-</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Driving License</p>
                        <a v-if="employee.driving_license"
                           :href="employee.driving_license"
                           target="_blank"
                           class="text-indigo-600 font-medium">
                            View File
                        </a>
                        <p v-else>-</p>
                    </div>

                    <div>
                        <p class="text-gray-500">Police Certificate</p>
                        <a v-if="employee.police_verification_certificate"
                           :href="employee.police_verification_certificate"
                           target="_blank"
                           class="text-indigo-600 font-medium">
                            View File
                        </a>
                        <p v-else>-</p>
                    </div>

                </div>
            </div>

            <!-- REMARKS -->
            <div class="bg-white border rounded-xl p-6">
                <h3 class="text-sm font-semibold text-gray-700 mb-2">
                    Remarks
                </h3>

                <p class="text-sm text-gray-600">
                    {{ employee.remarks || "No remarks available." }}
                </p>
            </div>

        </div>
    </div>

</div>

</AuthenticatedLayout>
</template>