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

const form = useForm({

    name: "",
    email: "",
    phone: "",
    date_of_birth: "",
    gender: "",
    position: "",
    department: "",
    joining_date: "",
    end_date: "",
    employment_type: "full_time",
    basic_salary: "",
    status: "active",
    remarks: "",
    province_id: "",
    district_id: "",
    municipal_id: "",
    ward: "",
    tole: "",
    passport_photo: null,
    citizenship_front_photo: null,
    citizenship_back_photo: null,
    resume_cv: null,
    police_verification_certificate: null,
    driving_license: null,
    bachelor_certificate: null,
    master_certificate: null,
});

// ── Position logic ─────────────────────────────────────────────
const educationPositions = ["Accountant", "Librarian", "IT Support", "Lab Assistant"];
const driverPositions = ["Driver", "Conductor"];
const securityPositions = ["Security Guard", "Cleaner", "Hostel Staff"];

const showEducation = computed(() => educationPositions.includes(form.position));
const showDriver = computed(() => driverPositions.includes(form.position));
const showSecurity = computed(() => securityPositions.includes(form.position));

// ── Nepali Date Picker ─────────────────────────────────────────
const dobInput = ref(null);
const joiningInput = ref(null);
const endInput = ref(null);

const initPicker = async () => {
    await nextTick();
    if (!window.$ || !$.fn.nepaliDatePicker) return;

    $(dobInput.value).nepaliDatePicker({
        ndpYear: true, ndpMonth: true, ndpYearCount: 10,
        maxDate: NepaliFunctions.BS.GetCurrentDate(),
        onChange() { form.date_of_birth = this.value; },
    });

    $(joiningInput.value).nepaliDatePicker({
        ndpYear: true, ndpMonth: true, ndpYearCount: 10,
        onChange() { form.joining_date = this.value; },
    });

    $(endInput.value).nepaliDatePicker({
        ndpYear: true, ndpMonth: true, ndpYearCount: 10,
        onChange() { form.end_date = this.value; },
    });
};

onMounted(() => { setTimeout(initPicker, 300); });

// ── Image Preview ──────────────────────────────────────────────
const passportPreview = ref(null);
const citizenshipFrontPreview = ref(null);
const citizenshipBackPreview = ref(null);
const bachelorCertificatePreview = ref(null);
const masterCertificatePreview = ref(null);
const drivingLicensePreview = ref(null);
const policeVerificationPreview = ref(null);

const passportInput = ref(null);
const citizenshipFrontInput = ref(null);
const citizenshipBackInput = ref(null);
const bachelorCertificateInput = ref(null);
const masterCertificateInput = ref(null);
const drivingLicenseInput = ref(null);
const policeVerificationInput = ref(null);

const onFileChange = (event, field, previewRef) => {
    const file = event.target.files && event.target.files[0];
    if (!file) return;
    form[field] = file;
    const reader = new FileReader();
    reader.onload = (e) => { previewRef.value = e.target.result; };
    reader.onerror = () => { previewRef.value = null; };
    reader.readAsDataURL(file);
};

const removeFile = (field, previewRef, inputRef) => {
    form[field] = null;
    previewRef.value = null;
    if (inputRef && inputRef.value) {
        inputRef.value.value = '';
    }
};

// ── Submit ─────────────────────────────────────────────────────
const submit = () => {
    form.date_of_birth = dobInput.value ? dobInput.value.value : form.date_of_birth;
    form.joining_date  = joiningInput.value ? joiningInput.value.value : form.joining_date;
    form.end_date      = endInput.value ? endInput.value.value : form.end_date;

    form.basic_salary = form.basic_salary === '' ? null : form.basic_salary;

    form.post(route("employees.store"), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess:()=>{
            form.reset();
        },
        onError: () => {
            message.value = "Please correct the errors below.";
            setTimeout(() => { message.value = ""; }, 4000);
        },
    });
};

const cancel = () => router.visit(route("employees.index"));
</script>

<template>
    <AuthenticatedLayout>

        <div class="page-shell">

            <!-- PAGE HEADER -->
            <div class="page-header">
                <div>
                    <nav class="breadcrumb">
                        <a :href="route('employees.index')" class="breadcrumb-link">Employees</a>
                        <svg class="breadcrumb-sep" viewBox="0 0 16 16" fill="none">
                            <path d="M6 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <span class="breadcrumb-current">New Employee</span>
                    </nav>
                    <h1 class="page-title">Employee Management</h1>
                    <p v-if="!message && !flashMessage" class="page-subtitle">Register a new non-teaching staff member.</p>
                    <p v-else-if="flashMessage && flashType === 'success'" class="page-subtitle text-green-700 font-medium">{{ flashMessage }}</p>
                    <p v-else-if="flashMessage && flashType === 'error'" class="page-subtitle text-red-600 font-medium">{{ flashMessage }}</p>
                    <p v-else class="page-subtitle" :class="message.includes('errors') ? 'text-red-600' : 'text-green-700'">{{ message }}</p>
                </div>
                <button @click="cancel" class="btn-ghost">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5M5 12l7-7M5 12l7 7" />
                    </svg>
                    Back to List
                </button>
            </div>

            <!-- SINGLE-COLUMN LAYOUT -->
            <div class="layout-single">
                <main class="form-main">

                    <!-- STEP HEADER (single-step) -->
                    <div class="form-step-header">
                        <h2 class="form-step-title">Employee Details</h2>
                        <p class="page-subtitle">Fill in the details to register a new employee.</p>
                    </div>

                    <form @submit.prevent="submit">
                        <div class="form-body">
                            <div class="form-sections">

                                <!-- Personal Information -->
                                <section class="form-section">
                                    <h3 class="section-title">Personal Information</h3>
                                    <div class="field-grid field-grid-3">

                                        <div class="field-col">
                                            <label class="field-label req">Full Name</label>
                                            <input v-model="form.name" class="field-input"
                                                :class="{ 'field-err-border': form.errors.name }"
                                                placeholder="Ram Tharu" />
                                            <span v-if="form.errors.name" class="field-err">{{ form.errors.name }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Email</label>
                                            <input v-model="form.email" class="field-input" placeholder="ram@gmail.com" />
                                            <span v-if="form.errors.email" class="field-err">{{ form.errors.email }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Phone</label>
                                            <input v-model="form.phone" class="field-input" placeholder="980*******" />
                                            <span v-if="form.errors.phone" class="field-err">{{ form.errors.phone }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Gender</label>
                                            <div class="select-wrap">
                                                <select v-model="form.gender" class="field-input field-select">
                                                    <option value="">Select gender</option>
                                                    <option value="male">Male</option>
                                                    <option value="female">Female</option>
                                                    <option value="other">Other</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                            <span v-if="form.errors.gender" class="field-err">{{ form.errors.gender }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Date of Birth (BS)</label>
                                            <input ref="dobInput" readonly class="field-input  nepali-datepicker"
                                                placeholder="Select Date" />
                                            <span v-if="form.errors.date_of_birth" class="field-err">{{ form.errors.date_of_birth }}</span>
                                        </div>

                                    </div>
                                </section>

                                <!-- Employment -->
                                <section class="form-section">
                                    <h3 class="section-title">Employment</h3>
                                    <div class="field-grid field-grid-3">

                                        <div class="field-col">
                                            <label class="field-label req">Position</label>
                                            
                                            <div class="select-wrap">
                                                <select v-model="form.position" class="field-input field-select">
                                                    <option value="" disabled>Select Type</option>
                                                    <option value="Accountant">Accountant</option>
                                                    <option value="Office Assistant">Office Assistant</option>
                                                    <option value="Driver">Driver</option>
                                                    <option value="Conductor">Conductor</option>
                                                    <option value="Security Guard">Security Guard</option>
                                                    <option value="IT Support">IT Support</option>
                                                    <option value="Sister">Sister</option>
                                                    <option value="Store Keeper">Store Keeper</option>
                                                    <option value="Office Clerk">Office Clerk</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                            <span v-if="form.errors.position" class="field-err">{{ form.errors.position }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Department</label>
                                            <input v-model="form.department" class="field-input" placeholder="Transportation" />
                                            <span v-if="form.errors.department" class="field-err">{{ form.errors.department }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Joining Date (BS)</label>
                                            <input ref="joiningInput" readonly class="field-input  nepali-datepicker"
                                                placeholder="Select Date" />
                                            <span v-if="form.errors.joining_date" class="field-err">{{ form.errors.joining_date }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">End Date (BS)</label>
                                            <input ref="endInput" readonly class="field-input nepali-datepicker"
                                                placeholder="If contract" />
                                            <span v-if="form.errors.end_date" class="field-err">{{ form.errors.end_date }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Employment Type</label>
                                            <div class="select-wrap">
                                                <select v-model="form.employment_type" class="field-input field-select">
                                                    <option value="full_time">Full Time</option>
                                                    <option value="part_time">Part Time</option>
                                                    <option value="contract">Contract</option>
                                                    <option value="temporary">Temporary</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Basic Salary</label>
                                            <input v-model="form.basic_salary" class="field-input" placeholder="18500" />
                                            <span v-if="form.errors.basic_salary" class="field-err">{{ form.errors.basic_salary }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Status</label>
                                            <div class="select-wrap">
                                                <select v-model="form.status" class="field-input field-select">
                                                    <option value="active">Active</option>
                                                    <option value="pending">Pending</option>
                                                    <option value="inactive">Inactive</option>
                                                    <option value="resigned">Resigned</option>
                                                    <option value="terminated">Terminated</option>
                                                    <option value="retired">Retired</option>
                                                    <option value="suspended">Suspended</option>
                                                    <option value="vacation">Vacation</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                        </div>

                                    </div>
                                </section>

                                <!-- Address -->
                                <section class="form-section">
                                    <h3 class="section-title">Address</h3>
                                    <AddressSelect
                                        :provinces="provinces"
                                        :districts="districts"
                                        :municipals="municipals"
                                        :form="form"
                                    />
                                    <div class="field-grid field-grid-3 mt-4">
                                        <div class="field-col">
                                            <label class="field-label">Ward</label>
                                            <input v-model="form.ward" class="field-input" placeholder="Ward number" />
                                        </div>
                                        <div class="field-col">
                                            <label class="field-label">Tole / Street</label>
                                            <input v-model="form.tole" class="field-input" placeholder="Tole or street name" />
                                        </div>
                                        <div class="field-col"></div>
                                    </div>
                                </section>

                                <!-- Documents -->
                                <section class="form-section">
                                    <h3 class="section-title">Documents</h3>
                                    <div class="field-grid field-grid-3">

                                        <div class="field-col">
                                            <label class="field-label">Passport Photo</label>
                                            <input ref="passportInput" type="file" accept="image/*"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'passport_photo', passportPreview)" />
                                            <div v-if="passportPreview" class="relative mt-3 inline-block">
                                                <img :src="passportPreview" alt="Passport Preview" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('passport_photo', passportPreview, passportInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.passport_photo" class="field-err">{{ form.errors.passport_photo }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Citizenship Front</label>
                                            <input ref="citizenshipFrontInput" type="file" accept="image/*"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'citizenship_front_photo', citizenshipFrontPreview)" />
                                            <div v-if="citizenshipFrontPreview" class="relative mt-3 inline-block">
                                                <img :src="citizenshipFrontPreview" alt="Citizenship Front" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('citizenship_front_photo', citizenshipFrontPreview, citizenshipFrontInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.citizenship_front_photo" class="field-err">{{ form.errors.citizenship_front_photo }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Citizenship Back</label>
                                            <input ref="citizenshipBackInput" type="file" accept="image/*"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'citizenship_back_photo', citizenshipBackPreview)" />
                                            <div v-if="citizenshipBackPreview" class="relative mt-3 inline-block">
                                                <img :src="citizenshipBackPreview" alt="Citizenship Back" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('citizenship_back_photo', citizenshipBackPreview, citizenshipBackInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.citizenship_back_photo" class="field-err">{{ form.errors.citizenship_back_photo }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Resume / CV</label>
                                            <input type="file" accept=".pdf,.doc,.docx"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="form.resume_cv = $event.target.files[0] || null" />
                                            <span v-if="form.errors.resume_cv" class="field-err">{{ form.errors.resume_cv }}</span>
                                        </div>

                                    </div>
                                </section>

                                <!-- Position Specific Documents -->
                                <section class="form-section">
                                    <h3 class="section-title">Position Specific Documents</h3>

                                    <div v-if="showEducation" class="field-grid field-grid-3">
                                        <div class="field-col">
                                            <label class="field-label">Bachelor Certificate</label>
                                            <input ref="bachelorCertificateInput" type="file" accept="image/*,.pdf"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'bachelor_certificate', bachelorCertificatePreview)" />
                                            <div v-if="bachelorCertificatePreview" class="relative mt-3 inline-block">
                                                <img :src="bachelorCertificatePreview" alt="Bachelor Certificate" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('bachelor_certificate', bachelorCertificatePreview, bachelorCertificateInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.bachelor_certificate" class="field-err">{{ form.errors.bachelor_certificate }}</span>
                                        </div>

                                        <div class="field-col">
                                            <label class="field-label">Master Certificate</label>
                                            <input ref="masterCertificateInput" type="file" accept="image/*,.pdf"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'master_certificate', masterCertificatePreview)" />
                                            <div v-if="masterCertificatePreview" class="relative mt-3 inline-block">
                                                <img :src="masterCertificatePreview" alt="Master Certificate" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('master_certificate', masterCertificatePreview, masterCertificateInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.master_certificate" class="field-err">{{ form.errors.master_certificate }}</span>
                                        </div>
                                    </div>

                                    <div v-if="showDriver" class="field-grid field-grid-3 mt-4">
                                        <div class="field-col">
                                            <label class="field-label">Driving License</label>
                                            <input ref="drivingLicenseInput" type="file" accept="image/*,.pdf"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'driving_license', drivingLicensePreview)" />
                                            <div v-if="drivingLicensePreview" class="relative mt-3 inline-block">
                                                <img :src="drivingLicensePreview" alt="Driving License" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('driving_license', drivingLicensePreview, drivingLicenseInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.driving_license" class="field-err">{{ form.errors.driving_license }}</span>
                                        </div>
                                    </div>

                                    <div v-if="showSecurity" class="field-grid field-grid-3 mt-4">
                                        <div class="field-col">
                                            <label class="field-label">Police Verification Certificate</label>
                                            <input ref="policeVerificationInput" type="file" accept="image/*,.pdf"
                                                class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                @change="onFileChange($event, 'police_verification_certificate', policeVerificationPreview)" />
                                            <div v-if="policeVerificationPreview" class="relative mt-3 inline-block">
                                                <img :src="policeVerificationPreview" alt="Police Verification" class="h-32 w-32 rounded-lg border object-cover" />
                                                <button type="button"
                                                    @click="removeFile('police_verification_certificate', policeVerificationPreview, policeVerificationInput)"
                                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-600 text-white text-xs">x</button>
                                            </div>
                                            <span v-if="form.errors.police_verification_certificate" class="field-err">{{ form.errors.police_verification_certificate }}</span>
                                        </div>
                                    </div>

                                    <p v-if="!showEducation && !showDriver && !showSecurity" class="text-sm text-gray-400 mt-2">
                                        Select a position above to see required documents.
                                    </p>
                                </section>

                                <!-- Remarks -->
                                <section class="form-section">
                                    <label class="field-label">Remarks</label>
                                    <textarea v-model="form.remarks" class="field-input field-textarea" rows="3"
                                        placeholder="Any additional notes..."></textarea>
                                </section>

                            </div>
                        </div>

                        <!-- FOOTER -->
                        <div class="form-footer">
                            <div></div>
                            <div class="footer-right">
                                <button type="button" @click="cancel" class="btn-ghost-sm">Cancel</button>
                                <button type="submit" :disabled="form.processing" class="btn-save"
                                    :class="{ 'btn-disabled': form.processing }">
                                    <svg v-if="form.processing" class="btn-spinner" viewBox="0 0 24 24" fill="none">
                                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"
                                            stroke-dasharray="30 60" stroke-linecap="round" />
                                    </svg>
                                    <svg v-else viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 10l5 5 7-8" />
                                    </svg>
                                    {{ form.processing ? 'Saving...' : 'Save Employee' }}
                                </button>
                            </div>
                        </div>

                    </form>

                </main>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style scoped>
.page-shell {
    min-height: 100vh;
    background-color: #edf0f3;
    padding: 2rem 1.5rem 4rem;
}

.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 1.75rem;
    max-width: 960px;
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin-bottom: 0.4rem;
}

.breadcrumb-link {
    font-size: 0.8rem;
    color: #64748b;
    text-decoration: none;
}

.breadcrumb-link:hover { color: #3b5bdb; }

.breadcrumb-sep {
    width: 1rem;
    height: 1rem;
    color: #94a3b8;
}

.breadcrumb-current {
    font-size: 0.8rem;
    color: #334155;
    font-weight: 500;
}

.page-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.02em;
    line-height: 1.25;
}

.page-subtitle {
    font-size: 0.85rem;
    color: #64748b;
    margin-top: 0.2rem;
}

.btn-ghost {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 0.45rem;
    border: 1px solid #c8d0db;
    background: #ffffff;
    font-size: 0.8rem;
    font-weight: 500;
    color: #475569;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
    white-space: nowrap;
}

.btn-ghost svg { width: 1rem; height: 1rem; }

.btn-ghost:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #1e293b;
}

.layout-single { max-width: 960px; }

.form-main {
    background: #ffffff;
    border: 1px solid #dde3ec;
    border-radius: 0.875rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
    display: flex;
    flex-direction: column;
    min-height: 400px;
}

.form-step-header {
    padding: 1.25rem 1.75rem 1rem;
    border-bottom: 1px solid #f0f3f7;
}

.form-step-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.01em;
}

.form-body { flex: 1; }

.form-sections {
    padding: 1.5rem 1.75rem;
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.form-section { display: flex; flex-direction: column; }

.section-title {
    font-size: 0.75rem;
    font-weight: 700;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding-bottom: 0.625rem;
    margin-bottom: 1rem;
    border-bottom: 1px solid #e9ecf3;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.field-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    column-gap: 1.25rem;
    row-gap: 1.125rem;
}

.field-grid-3 { grid-template-columns: repeat(3, 1fr); }
.field-col { display: flex; flex-direction: column; }
.mt-2 { margin-top: 0.5rem; }
.mt-4 { margin-top: 1rem; }

.field-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 0.375rem;
    letter-spacing: 0.01em;
}

.field-label.req::after { content: ' *'; color: #ef4444; }

.field-input {
    display: block;
    width: 100%;
    max-width: 22rem;
    padding: 0.575rem 0.8rem;
    font-size: 0.875rem;
    font-weight: 400;
    color: #0f172a;
    background: #fafbfc;
    border: 1.5px solid #b0bac9;
    border-radius: 0.4rem;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
    line-height: 1.45;
}

.field-input::placeholder { color: #8896a7; }

.field-input:hover:not(:disabled):not(.field-readonly) {
    border-color: #7c8fa6;
    background: #ffffff;
}

.field-input:focus {
    border-color: #3b5bdb;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(59, 91, 219, 0.13);
}

.field-textarea { max-width: 100%; resize: none; }

.field-readonly {
    background: #f1f4f8;
    color: #5a6b7e;
    cursor: not-allowed;
    border-color: #cdd4dc;
}

.field-err-border {
    border-color: #e53e3e !important;
    background: #fff8f8;
}

.field-err {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin-top: 0.3rem;
    font-size: 0.73rem;
    color: #c53030;
    font-weight: 500;
    line-height: 1.4;
}

.field-err::before { content: '↑'; font-size: 0.68rem; }

.select-wrap {
    position: relative;
    display: flex;
    align-items: center;
    max-width: 22rem;
}

.field-select {
    width: 100%;
    max-width: none;
    appearance: none;
    padding-right: 2.25rem;
    cursor: pointer;
}

.select-icon {
    position: absolute;
    right: 0.65rem;
    width: 1.1rem;
    height: 1.1rem;
    color: #6b7280;
    pointer-events: none;
}

.form-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.75rem;
    border-top: 1px solid #f0f3f7;
    background: #f8fafc;
    border-radius: 0 0 0.875rem 0.875rem;
}

.footer-right {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.btn-ghost-sm {
    display: inline-flex;
    align-items: center;
    padding: 0.55rem 1rem;
    border-radius: 0.4rem;
    border: 1.5px solid #dde3ec;
    background: transparent;
    font-size: 0.82rem;
    font-weight: 500;
    color: #64748b;
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.btn-ghost-sm:hover { background: #f1f5f9; color: #374151; }

.btn-save {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.575rem 1.35rem;
    border-radius: 0.4rem;
    border: none;
    background: #16a34a;
    font-size: 0.82rem;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    transition: background 0.15s, box-shadow 0.15s;
}

.btn-save svg { width: 1rem; height: 1rem; }

.btn-save:hover {
    background: #15803d;
    box-shadow: 0 2px 8px rgba(22, 163, 74, 0.28);
}

.btn-disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}

.btn-spinner {
    width: 0.875rem;
    height: 0.875rem;
    animation: spin 0.8s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }

@media (max-width: 768px) {
    .page-shell { padding: 1rem 0.75rem 3rem; }
    .page-header { flex-direction: column; gap: 0.75rem; }
    .field-grid-3 { grid-template-columns: 1fr; }
    .form-step-header { padding: 0.75rem 1rem; }
    .form-sections { padding: 1rem; }
    .form-footer { flex-direction: column; gap: 0.75rem; padding: 0.75rem 1rem; }
    .footer-right { width: 100%; justify-content: flex-end; }
}
</style>
