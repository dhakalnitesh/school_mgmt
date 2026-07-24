<script setup>
import { nextTick, onMounted, ref, computed } from "vue";
import { useForm, usePage, router } from "@inertiajs/vue3";
import AddressSelect from "@/Components/AddressSelect.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

const props = defineProps({
    provinces: Array,
    districts: Array,
    municipals: Array,
    positions: Array,
    employee: Object,
});
console.log("The data of employee are:",props.employee);
const storageUrl = "/storage/";
// ========================
// FORM
// ========================
const form = useForm({
    employee_code: props.employee?.employee_code || "",
    name: props.employee?.name || "",
    email: props.employee?.email || "",
    phone: props.employee?.phone || "",
    date_of_birth: props.employee?.date_of_birth || "",
    gender: props.employee?.gender || "",

    position: props.employee?.position || "",
    department: props.employee?.department || "",

    joining_date: props.employee?.start_date || "",
    end_date: props.employee?.end_date || "",
    employment_type: props.employee?.employment_type || "full_time",
    basic_salary: props.employee?.basic_salary || "",
    status: props.employee?.status || "active",
    remarks: props.employee?.remarks || "",

    province_id: props.employee?.province_id || "",
    district_id: props.employee?.district_id || "",
    municipal_id: props.employee?.municipal_id || "",
    ward: props.employee?.ward || "",
    tole: props.employee?.tole || "",

    passport_photo: null,
    citizenship_front_photo: null,
    citizenship_back_photo: null,
    resume_cv: null,
    police_verification_certificate: null,
    driving_license: null,
    bachelor_certificate: null,
    master_certificate: null,
});

// ========================
// POSITION LOGIC
// ========================
const educationPositions = [
    "Accountant",
    "Librarian",
    "IT Support",
    "Lab Assistant",
];

const driverPositions = [
    "Driver",
    "Conductor",
];

const securityPositions = [
    "Security Guard",
    "Cleaner",
    "Hostel Staff",
];

const showEducation = computed(() =>
    educationPositions.includes(form.position)
);

const showDriver = computed(() =>
    driverPositions.includes(form.position)
);

const showSecurity = computed(() =>
    securityPositions.includes(form.position)
);

// ========================
// NEPALI DATE PICKER
// ========================
const dobInput = ref(null);
const joiningInput = ref(null);
const endInput = ref(null);

const initPicker = async () => {
    await nextTick();

    if (!window.$ || !$.fn.nepaliDatePicker) return;

    $(dobInput.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        maxDate: NepaliFunctions.BS.GetCurrentDate(),
        onChange() {
            form.date_of_birth = this.value;
        },
    });

    $(joiningInput.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        onChange() {
            form.joining_date = this.value;
        },
    });

    $(endInput.value).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        onChange() {
            form.end_date = this.value;
        },
    });
};

onMounted(() => {
    setTimeout(initPicker, 300);
});

const message = ref("");
const flashMessage = computed(() => {
    const page = usePage();
    return page.props.flash?.success || page.props.flash?.error || '';
});
const flashType = computed(() => {
    const page = usePage();
    if (page.props.flash?.success) return 'success';
    if (page.props.flash?.error) return 'error';
    return '';
});

const passportPreview = ref(
    props.employee?.documents?.passport_photo
        ? storageUrl + props.employee.documents.passport_photo
        : null
);

const citizenshipFrontPreview = ref(
    props.employee?.documents?.citizenship_front_photo
        ? storageUrl + props.employee.documents.citizenship_front_photo
        : null
);

const citizenshipBackPreview = ref(
    props.employee?.documents?.citizenship_back_photo
        ? storageUrl + props.employee.documents.citizenship_back_photo
        : null
);

const bachelorCertificatePreview = ref(
    props.employee?.documents?.bachelor_certificate
        ? storageUrl + props.employee.documents.bachelor_certificate
        : null
);

const masterCertificatePreview = ref(
    props.employee?.documents?.master_certificate
        ? storageUrl + props.employee.documents.master_certificate
        : null
);

const drivingLicensePreview = ref(
    props.employee?.documents?.driving_license
        ? storageUrl + props.employee.documents.driving_license
        : null
);

const policeVerificationPreview = ref(
    props.employee?.documents?.police_verification_certificate
        ? storageUrl + props.employee.documents.police_verification_certificate
        : null
);

/**
 * Reads the selected file as a base64 data URL (cross-browser safe)
 * and assigns it to previewRef.value for rendering in <img :src="...">.
 * The actual File object is stored in form[field] for upload.
 */
const onFileChange = (event, field, previewRef) => {
    const file = event.target.files && event.target.files[0];

    if (!file) {
        console.warn('[onFileChange] No file selected');
        return;
    }

    // Store the File object on the form (needed for upload)
    form[field] = file;

    // Use FileReader to generate a base64 data URL — works in ALL browsers
    const reader = new FileReader();

    reader.onload = (e) => {
        // e.target.result is the base64 data URL string, e.g. "data:image/jpeg;base64,..."
        previewRef.value = e.target.result;
    };

    reader.onerror = () => {
        console.error('[onFileChange] FileReader failed for field:', field);
        previewRef.value = null;
    };

    reader.readAsDataURL(file);
};

const removeFile = (field, previewRef, inputRef) => {
    form[field] = null;
    previewRef.value = null; // no revokeObjectURL needed — base64 strings are just GC'd

    // Reset the native file input so the same file can be re-selected
    if (inputRef && inputRef.value) {
        inputRef.value.value = '';
    }
};

// ========================
// SUBMIT
// ========================
const submit = () => {
    form.date_of_birth = dobInput.value ? dobInput.value.value : form.date_of_birth;
    form.joining_date  = joiningInput.value ? joiningInput.value.value : form.joining_date;
    form.end_date      = endInput.value ? endInput.value.value : form.end_date;

    form.basic_salary = form.basic_salary === '' ? null : form.basic_salary;

   form.transform((data) => ({
    ...data,
    _method: 'PUT',
})).post(route("employees.update", props.employee.id), {
    forceFormData: true,
        onError: () => {
            message.value = "Please correct the errors below.";
            setTimeout(() => { message.value = ""; }, 4000);
        },
    });
};
// ========================
// BACK
// ========================
const goBack = () => {
    router.visit(route("employees.index"));
};
</script>

<template>
<AuthenticatedLayout>

<div class="max-w-6xl mx-auto p-6 space-y-6">

    <!-- HEADER -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold">Edit Employee</h1>
            <p v-if="!message && !flashMessage" class="text-gray-500 text-sm">Update staff details</p>
            <p v-else-if="flashMessage && flashType === 'success'" class="text-green-700 text-sm font-medium">{{ flashMessage }}</p>
            <p v-else-if="flashMessage && flashType === 'error'" class="text-red-600 text-sm font-medium">{{ flashMessage }}</p>
            <p v-else class="text-sm font-medium" :class="message.includes('errors') ? 'text-red-600' : 'text-green-700'">{{ message }}</p>
        </div>

        <button @click="goBack"
            class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">
            ← Back
        </button>
    </div>

    <form @submit.prevent="submit">
    <div class="card space-y-8">

        <!-- PERSONAL -->
        <div>
            <h2 class="section-title">Personal Information</h2>

            <div class="grid md:grid-cols-3 gap-4">

                <div>
                    <label class="label">Employee Code</label>
                                    <input v-model="form.employee_code" class="input bg-gray-100" readonly />
                    <p v-if="form.errors.employee_code" class="error">{{ form.errors.employee_code }}</p>
                </div>

                <div>
                    <label class="label">Full Name</label>
                    <input v-model="form.name" class="input"/>
                    <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="label">Email</label>
                    <input v-model="form.email" class="input"/>
                    <p v-if="form.errors.email" class="error">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="label">Phone</label>
                    <input v-model="form.phone" class="input"/>
                    <p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p>
                </div>

                <div>
                    <label class="label">Gender</label>
                    <select v-model="form.gender" class="input">
                        <option value="">Select</option>
                        <option>male</option>
                        <option>female</option>
                        <option>other</option>
                    </select>
                </div>

                <div>
                    <label class="label">Date of Birth</label>
                    <input ref="dobInput"  v-model="form.date_of_birth" readonly class="input"/>
                    <p v-if="form.errors.date_of_birth" class="error">{{ form.errors.date_of_birth }}</p>
                </div>

            </div>
        </div>

        <!-- EMPLOYMENT -->
        <div>
            <h2 class="section-title">Employment</h2>

            <div class="grid md:grid-cols-3 gap-4">

                <div>
                    <label class="label">Position</label>
                    <select v-model="form.position" class="input">
                        <option value="">Select Position</option>
                        <option v-for="p in positions" :key="p" :value="p">
                            {{ p }}
                        </option>
                    </select>
                    <p v-if="form.errors.position" class="error">{{ form.errors.position }}</p>
                </div>

                <div>
                    <label class="label">Department</label>
                    <input v-model="form.department" class="input"/>
                </div>

                <div>
                    <label class="label">Joining Date</label>
                    <input ref="joiningInput"  v-model="form.joining_date" readonly class="input"/>
                </div>

                <div>
                    <label class="label">End Date</label>
                    <input ref="endInput"  v-model="form.end_date" readonly class="input"/>
                </div>

                <div>
                    <label class="label">Employment Type</label>
                    <select v-model="form.employment_type" class="input">
                        <option value="full_time">Full Time</option>
                        <option value="part_time">Part Time</option>
                        <option value="contract">Contract</option>
                        <option value="temporary">Temporary</option>
                    </select>
                </div>

                <div>
                    <label class="label">Basic Salary</label>
                    <input v-model="form.basic_salary" class="input"/>
                </div>

            </div>
        </div>

        <!-- ADDRESS -->
        <div>
            <h2 class="section-title">Address</h2>

            <AddressSelect
                :provinces="provinces"
                :districts="districts"
                :municipals="municipals"
                :form="form"
            />

            <div class="grid md:grid-cols-3 gap-4 mt-4">
                <div>
                    <label class="label">Ward</label>
                    <input v-model="form.ward" class="input"/>
                </div>

                <div>
                    <label class="label">Tole</label>
                    <input v-model="form.tole" class="input"/>
                </div>
            </div>
        </div>

         <!-- DOCUMENTS -->
                    <div>
                        <h2 class="section-title">Documents</h2>
                        <div class="grid md:grid-cols-2 gap-6">

                            <!-- Passport Photo -->
                            <div>
                                <label class="label">Passport Photo</label>
                                <input
                                    ref="passportInput"
                                    type="file"
                                    accept="image/*"
                                    class="input"
                                    @change="onFileChange($event, 'passport_photo', passportPreview)"
                                />
                                <div v-if="passportPreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="passportPreview"
                                        alt="Passport Preview"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('passport_photo', passportPreview, passportInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.passport_photo" class="error">{{ form.errors.passport_photo }}</p>
                            </div>

                            <!-- Citizenship Front -->
                            <div>
                                <label class="label">Citizenship Front</label>
                                <input
                                    ref="citizenshipFrontInput"
                                    type="file"
                                    accept="image/*"
                                    class="input"
                                    @change="onFileChange($event, 'citizenship_front_photo', citizenshipFrontPreview)"
                                />
                                <div v-if="citizenshipFrontPreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="citizenshipFrontPreview"
                                        alt="Citizenship Front"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('citizenship_front_photo', citizenshipFrontPreview, citizenshipFrontInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.citizenship_front_photo" class="error">{{ form.errors.citizenship_front_photo }}</p>
                            </div>

                            <!-- Citizenship Back -->
                            <div>
                                <label class="label">Citizenship Back</label>
                                <input
                                    ref="citizenshipBackInput"
                                    type="file"
                                    accept="image/*"
                                    class="input"
                                    @change="onFileChange($event, 'citizenship_back_photo', citizenshipBackPreview)"
                                />
                                <div v-if="citizenshipBackPreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="citizenshipBackPreview"
                                        alt="Citizenship Back"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('citizenship_back_photo', citizenshipBackPreview, citizenshipBackInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.citizenship_back_photo" class="error">{{ form.errors.citizenship_back_photo }}</p>
                            </div>

                            <!-- Resume / CV -->
                            <div>
                                <label class="label">Resume / CV</label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    class="input"
                                    @change="form.resume_cv = $event.target.files[0] || null"
                                />
                                <p v-if="form.errors.resume_cv" class="error">{{ form.errors.resume_cv }}</p>
                            </div>

                        </div>
                    </div>

                    <!-- POSITION SPECIFIC DOCUMENTS -->
                    <div>
                        <h2 class="section-title">Position Specific Documents</h2>

                        <!-- Education Documents -->
                        <div v-if="showEducation" class="grid md:grid-cols-2 gap-6">

                            <div>
                                <label class="label">Bachelor Certificate</label>
                                <input
                                    ref="bachelorCertificateInput"
                                    type="file"
                                    accept="image/*,.pdf"
                                    class="input"
                                    @change="onFileChange($event, 'bachelor_certificate', bachelorCertificatePreview)"
                                />
                                <div v-if="bachelorCertificatePreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="bachelorCertificatePreview"
                                        alt="Bachelor Certificate"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('bachelor_certificate', bachelorCertificatePreview, bachelorCertificateInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.bachelor_certificate" class="error">{{ form.errors.bachelor_certificate }}</p>
                            </div>

                            <div>
                                <label class="label">Master Certificate</label>
                                <input
                                    ref="masterCertificateInput"
                                    type="file"
                                    accept="image/*,.pdf"
                                    class="input"
                                    @change="onFileChange($event, 'master_certificate', masterCertificatePreview)"
                                />
                                <div v-if="masterCertificatePreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="masterCertificatePreview"
                                        alt="Master Certificate"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('master_certificate', masterCertificatePreview, masterCertificateInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.master_certificate" class="error">{{ form.errors.master_certificate }}</p>
                            </div>

                        </div>

                        <!-- Driver Documents -->
                        <div v-if="showDriver" class="grid md:grid-cols-2 gap-6">

                            <div>
                                <label class="label">Driving License</label>
                                <input
                                    ref="drivingLicenseInput"
                                    type="file"
                                    accept="image/*,.pdf"
                                    class="input"
                                    @change="onFileChange($event, 'driving_license', drivingLicensePreview)"
                                />
                                <div v-if="drivingLicensePreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="drivingLicensePreview"
                                        alt="Driving License"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('driving_license', drivingLicensePreview, drivingLicenseInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.driving_license" class="error">{{ form.errors.driving_license }}</p>
                            </div>

                        </div>

                        <!-- Security Documents -->
                        <div v-if="showSecurity" class="grid md:grid-cols-2 gap-6">

                            <div>
                                <label class="label">Police Verification Certificate</label>
                                <input
                                    ref="policeVerificationInput"
                                    type="file"
                                    accept="image/*,.pdf"
                                    class="input"
                                    @change="onFileChange($event, 'police_verification_certificate', policeVerificationPreview)"
                                />
                                <div v-if="policeVerificationPreview" class="relative mt-3 inline-block">
                                    <img
                                        :src="policeVerificationPreview"
                                        alt="Police Verification Certificate"
                                        class="h-32 w-32 rounded-lg border object-cover"
                                    />
                                    <button
                                        type="button"
                                        @click="removeFile('police_verification_certificate', policeVerificationPreview, policeVerificationInput)"
                                        class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs"
                                    >×</button>
                                </div>
                                <p v-if="form.errors.police_verification_certificate" class="error">{{ form.errors.police_verification_certificate }}</p>
                            </div>

                        </div>

                        <!-- Fallback when no position-specific docs -->
                        <p v-if="!showEducation && !showDriver && !showSecurity" class="text-sm text-gray-400">
                            Select a position above to see required documents.
                        </p>

                    </div>


        <!-- SUBMIT -->
        <div class="flex justify-end">
            <button class="bg-indigo-600 text-white px-6 py-2 rounded hover:bg-indigo-700">
                Update Employee
            </button>
        </div>

    </div>
    </form>

</div>

</AuthenticatedLayout>
</template>

<style>
.input {
    @apply w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-indigo-500 focus:border-indigo-500;
}
.label {
    @apply block text-sm font-medium text-gray-700 mb-1;
}
.error {
    @apply text-red-600 text-xs mt-1;
}
.card {
    @apply bg-white border rounded-xl p-6 space-y-6;
}
.section-title {
    @apply font-semibold text-gray-700 mb-3;
}
</style>