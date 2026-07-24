<script setup>
import { nextTick, onMounted, ref, computed, watch } from "vue";
import { useForm, usePage, router } from "@inertiajs/vue3";
import AddressSelect from "@/Components/AddressSelect.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

const props = defineProps({
    provinces: Array,
    districts: Array,
    municipals: Array,
    positions: Array,
    teacher: Object,
});

const storageUrl = "/storage/";

const form = useForm({
    employee_code: props.teacher?.employee_code || "",
    name: props.teacher?.name || "",
    email: props.teacher?.email || "",
    phone: props.teacher?.phone || "",
    date_of_birth: props.teacher?.date_of_birth || "",
    gender: props.teacher?.gender || "",

    position: props.teacher?.position || "",
    license_no: props.teacher?.license_no || "",
    joining_date: props.teacher?.joining_date || "",
    end_date: props.teacher?.end_date || "",
    experience_years: props.teacher?.experience_years || "",
    employment_type: props.teacher?.employment_type || "full_time",
    basic_salary: props.teacher?.basic_salary || "",
    status: props.teacher?.status || "active",
    remarks: props.teacher?.remarks || "",

    province_id: props.teacher?.province_id || "",
    district_id: props.teacher?.district_id || "",
    municipal_id: props.teacher?.municipal_id || "",
    ward: props.teacher?.ward || "",
    tole: props.teacher?.tole || "",

    cu_province_id: props.teacher?.cu_province_id || "",
    cu_district_id: props.teacher?.cu_district_id || "",
    cu_municipal_id: props.teacher?.cu_municipal_id || "",
    cu_ward: props.teacher?.cu_ward || "",
    cu_tole: props.teacher?.cu_tole || "",

    highest_qualification: props.teacher?.highest_qualification || "",
    specialization: props.teacher?.specialization || "",
    university: props.teacher?.university || "",
    passing_year: props.teacher?.passing_year || "",

    passport_photo: null,
    citizenship_front_photo: null,
    citizenship_back_photo: null,
    police_verification_certificate: null,
    character_certificate: null,
    resume_cv: null,
    bank_document: null,
    secondary_marksheet: null,
    higher_secondary_marksheet: null,
    bachelor_certificate: null,
    master_certificate: null,
    teaching_license: null,
    experience_certificate: null,
    removed_docs: [],
});

const step = ref(1);

const steps = [
    { id: 1, label: 'Identity' },
    { id: 2, label: 'Address & Education' },
    { id: 3, label: 'Documents' },
    { id: 4, label: 'Review' },
];

const stepErrors = ref({});

const fieldError = (field) => stepErrors.value[field] || form.errors[field];

const validateStep = () => {
    stepErrors.value = {};
    let valid = true;

    if (step.value === 1) {
        if (!form.name?.trim()) {
            stepErrors.value.name = 'Teacher name is required.';
            valid = false;
        }
        if (!form.employment_type) {
            stepErrors.value.employment_type = 'Employment type is required.';
            valid = false;
        }
        if (!form.status) {
            stepErrors.value.status = 'Status is required.';
            valid = false;
        }
    }

    return valid;
};

const goToStep = (id) => {
    if (id < step.value) {
        stepErrors.value = {};
        step.value = id;
    } else if (id > step.value) {
        if (validateStep()) {
            step.value = id;
        }
    }
};

const nextStep = () => { if (validateStep()) step.value++; };

const prevStep = () => { stepErrors.value = {}; if (step.value > 1) step.value--; };

// ── Documents ──────────────────────────────────────────────────
const hasDoc = (key) => !!props.teacher?.documents?.[key];

const showDoc = ref({
    passport_photo: hasDoc('passport_photo'),
    citizenship_front_photo: hasDoc('citizenship_front_photo'),
    citizenship_back_photo: hasDoc('citizenship_back_photo'),
    police_verification_certificate: hasDoc('police_verification_certificate'),
    character_certificate: hasDoc('character_certificate'),
    resume_cv: hasDoc('resume_cv'),
    bank_document: hasDoc('bank_document'),
    secondary_marksheet: hasDoc('secondary_marksheet'),
    higher_secondary_marksheet: hasDoc('higher_secondary_marksheet'),
    bachelor_certificate: hasDoc('bachelor_certificate'),
    master_certificate: hasDoc('master_certificate'),
    teaching_license: hasDoc('teaching_license'),
    experience_certificate: hasDoc('experience_certificate'),
});

const personalDocs = [
    { key: 'passport_photo', label: 'Passport Photo', accept: 'image/*', hasPreview: true },
    { key: 'citizenship_front_photo', label: 'Citizenship Front', accept: 'image/*', hasPreview: true },
    { key: 'citizenship_back_photo', label: 'Citizenship Back', accept: 'image/*', hasPreview: true },
    { key: 'police_verification_certificate', label: 'Police Verification', accept: 'image/*,.pdf', hasPreview: false },
    { key: 'character_certificate', label: 'Character Certificate', accept: 'image/*,.pdf', hasPreview: false },
    { key: 'resume_cv', label: 'Resume / CV', accept: '.pdf,.doc,.docx', hasPreview: false },
    { key: 'bank_document', label: 'Bank Document', accept: 'image/*,.pdf', hasPreview: false },
];

const academicDocs = [
    { key: 'secondary_marksheet', label: 'Secondary Marksheet', accept: 'image/*,.pdf', hasPreview: false },
    { key: 'higher_secondary_marksheet', label: 'Higher Secondary Marksheet', accept: 'image/*,.pdf', hasPreview: false },
    { key: 'bachelor_certificate', label: 'Bachelor Certificate', accept: 'image/*,.pdf', hasPreview: true },
    { key: 'master_certificate', label: 'Master Certificate', accept: 'image/*,.pdf', hasPreview: true },
    { key: 'teaching_license', label: 'Teaching License', accept: 'image/*,.pdf', hasPreview: true },
    { key: 'experience_certificate', label: 'Experience Certificate', accept: 'image/*,.pdf', hasPreview: false },
];

const allDocs = [...personalDocs, ...academicDocs];

const previews = ref({});
const inputRefs = ref({});
const replacingDoc = ref({});
const removingDoc = ref({});

allDocs.forEach(doc => {
    replacingDoc.value[doc.key] = false;
    removingDoc.value[doc.key] = false;
    if (hasDoc(doc.key)) {
        previews.value[doc.key] = storageUrl + props.teacher.documents[doc.key];
    }
});

const onFileChange = (event, field) => {
    const file = event.target.files && event.target.files[0];
    if (!file) return;
    form[field] = file;
    replacingDoc.value[field] = false;
    const reader = new FileReader();
    reader.onload = (e) => { previews.value[field] = e.target.result; };
    reader.onerror = () => { previews.value[field] = null; };
    reader.readAsDataURL(file);
};

const replaceDoc = (field) => { replacingDoc.value[field] = true; };

const cancelReplace = (field) => {
    replacingDoc.value[field] = false;
    form[field] = null;
    if (inputRefs.value[field]) {
        inputRefs.value[field].value = '';
    }
};

const removeExistingDoc = (field) => {
    removingDoc.value[field] = true;
    form[field] = null;
    previews.value[field] = null;
    showDoc.value[field] = false;
    if (!form.removed_docs.includes(field)) {
        form.removed_docs.push(field);
    }
};

const onDocToggle = (field) => {
    if (!showDoc.value[field]) {
        if (hasDoc(field) && !form.removed_docs.includes(field)) {
            form.removed_docs.push(field);
        }
        form[field] = null;
        previews.value[field] = null;
        replacingDoc.value[field] = false;
        removingDoc.value[field] = false;
        if (inputRefs.value[field]) {
            inputRefs.value[field].value = '';
        }
    } else if (hasDoc(field)) {
        form.removed_docs = form.removed_docs.filter(d => d !== field);
    }
};

const setInputRef = (el, field) => { if (el) inputRefs.value[field] = el; };

// ── Address copy ───────────────────────────────────────────────
const sameAsPermanent = ref(
    !props.teacher?.cu_province_id &&
    !props.teacher?.cu_district_id &&
    !props.teacher?.cu_municipal_id &&
    !props.teacher?.cu_ward &&
    !props.teacher?.cu_tole
);

watch(sameAsPermanent, (val) => {
    if (val) {
        form.cu_province_id = form.province_id;
        form.cu_district_id = form.district_id;
        form.cu_municipal_id = form.municipal_id;
        form.cu_ward = form.ward;
        form.cu_tole = form.tole;
    }
});

watch(() => form.province_id, (val) => { if (sameAsPermanent.value) form.cu_province_id = val; });
watch(() => form.district_id, (val) => { if (sameAsPermanent.value) form.cu_district_id = val; });
watch(() => form.municipal_id, (val) => { if (sameAsPermanent.value) form.cu_municipal_id = val; });
watch(() => form.ward, (val) => { if (sameAsPermanent.value) form.cu_ward = val; });
watch(() => form.tole, (val) => { if (sameAsPermanent.value) form.cu_tole = val; });

// ── Address name lookup ────────────────────────────────────────
const getProvinceName = (id) => {
    if (!id) return '-';
    const p = props.provinces.find(p => p.id == id);
    return p ? p.province_name : id;
};
const getDistrictName = (id) => {
    if (!id) return '-';
    const d = props.districts.find(d => d.id == id);
    return d ? d.district_name : id;
};
const getMunicipalName = (id) => {
    if (!id) return '-';
    const m = props.municipals.find(m => m.id == id);
    return m ? m.municipal_name : id;
};

const selectedDocs = computed(() => {
    return [...personalDocs, ...academicDocs].filter(d => showDoc.value[d.key]);
});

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

// ── Submit ─────────────────────────────────────────────────────
const submit = () => {
    form.date_of_birth = dobInput.value ? dobInput.value.value : form.date_of_birth;
    form.joining_date = joiningInput.value ? joiningInput.value.value : form.joining_date;
    form.end_date = endInput.value ? endInput.value.value : form.end_date;

    form.experience_years = form.experience_years === '' ? null : form.experience_years;
    form.passing_year = form.passing_year === '' ? null : form.passing_year;
    form.basic_salary = form.basic_salary === '' ? null : form.basic_salary;

    form.transform((data) => ({
        ...data,
        _method: 'PUT',
    })).post(route("teachers.update", props.teacher.id), {
        forceFormData: true,
        onError: () => {
            message.value = "Please correct the errors below.";
            setTimeout(() => { message.value = ""; }, 4000);
        },
    });
};

const cancel = () => router.visit(route("teachers.index"));
</script>

<template>
    <AuthenticatedLayout>

        <div class="page-shell">

            <!-- PAGE HEADER -->
            <div class="page-header">
                <div>
                    <nav class="breadcrumb">
                        <a :href="route('teachers.index')" class="breadcrumb-link">Teachers</a>
                        <svg class="breadcrumb-sep" viewBox="0 0 16 16" fill="none">
                            <path d="M6 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <span class="breadcrumb-current">Edit Teacher</span>
                    </nav>
                    <h1 class="page-title">Edit Teacher</h1>
                    <p v-if="!message && !flashMessage" class="page-subtitle">Update teaching staff details.</p>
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

                <!-- Form Panel -->
                <main class="form-main">

                    <!-- ══ TOP PROGRESS BAR ══ -->
                    <div class="progress-bar-wrap">
                        <div class="progress-steps">
                            <template v-for="(s, i) in steps" :key="s.id">
                                <div class="progress-step" :class="{
                                    'ps-active': s.id === step,
                                    'ps-completed': s.id < step,
                                    'ps-pending': s.id > step,
                                }" @click="goToStep(s.id)">
                                    <div class="ps-dot">
                                        <svg v-if="s.id < step" viewBox="0 0 16 16" fill="none">
                                            <path d="M3.5 8l3.5 3.5 5.5-6.5" stroke="currentColor" stroke-width="1.75"
                                                stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <span v-else>{{ s.id }}</span>
                                    </div>
                                    <span class="ps-label">{{ s.label }}</span>
                                </div>
                                <div v-if="i < steps.length - 1" class="ps-connector">
                                    <div class="ps-connector-line"
                                        :class="s.id < step ? 'ps-line-done' : 'ps-line-pending'"></div>
                                </div>
                            </template>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill"
                                :style="{ width: ((step - 1) / (steps.length - 1) * 100) + '%' }"></div>
                        </div>
                    </div>

                    <!-- STEP HEADER -->
                    <div class="form-step-header">
                        <span class="form-step-badge">Step {{ step }} of {{ steps.length }}</span>
                        <h2 class="form-step-title">{{ steps[step - 1].label }}</h2>
                    </div>

                    <!-- FORM BODY -->
                    <div class="form-body">

                        <!-- ══════ STEP 1 ══════ -->
                        <div v-if="step === 1" class="form-sections">

                            <section class="form-section">
                                <h3 class="section-title">Personal Information</h3>
                                <div class="field-grid field-grid-3">

                                    <div class="field-col">
                                        <label class="field-label">Employee Code</label>
                                        <input v-model="form.employee_code" class="field-input field-readonly" readonly />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Full Name</label>
                                        <input v-model="form.name" @input="stepErrors.name = null"
                                            class="field-input" :class="{ 'field-err-border': fieldError('name') }"
                                            placeholder="Full name" />
                                        <span v-if="fieldError('name')" class="field-err">{{ fieldError('name') }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Email</label>
                                        <input v-model="form.email" class="field-input" placeholder="ram@gmail.com" />
                                        <span v-if="fieldError('email')" class="field-err">{{ fieldError('email') }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Phone</label>
                                        <input v-model="form.phone" class="field-input" placeholder="980*******" />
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
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Date of Birth (BS)</label>
                                        <input ref="dobInput" v-model="form.date_of_birth" readonly class="field-input field-readonly nepali-datepicker" />
                                        <span v-if="fieldError('date_of_birth')" class="field-err">{{ fieldError('date_of_birth') }}</span>
                                    </div>

                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Employment</h3>
                                <div class="field-grid field-grid-3">

                                    <div class="field-col">
                                        <label class="field-label">Position</label>
                                        <div class="select-wrap">
                                            <select v-model="form.position" class="field-input field-select">
                                                <option value="">Select Position</option>
                                                <option v-for="p in positions" :key="p" :value="p">{{ p }}</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">License No.</label>
                                        <input v-model="form.license_no" class="field-input" placeholder="Teaching License #" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Joining Date (BS)</label>
                                        <input ref="joiningInput" v-model="form.joining_date" readonly class="field-input field-readonly nepali-datepicker" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">End Date (BS)</label>
                                        <input ref="endInput" v-model="form.end_date" readonly class="field-input field-readonly nepali-datepicker" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Experience (years)</label>
                                        <input v-model="form.experience_years" type="number" min="0" class="field-input" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Employment Type</label>
                                        <div class="select-wrap">
                                            <select v-model="form.employment_type"
                                                class="field-input field-select"
                                                :class="{ 'field-err-border': fieldError('employment_type') }">
                                                <option value="full_time">Full Time</option>
                                                <option value="part_time">Part Time</option>
                                                <option value="contract">Contract</option>
                                                <option value="temporary">Temporary</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <span v-if="fieldError('employment_type')" class="field-err">{{ fieldError('employment_type') }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Basic Salary</label>
                                        <input v-model="form.basic_salary" class="field-input" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Status</label>
                                        <div class="select-wrap">
                                            <select v-model="form.status"
                                                class="field-input field-select"
                                                :class="{ 'field-err-border': fieldError('status') }">
                                                <option value="active">Active</option>
                                                <option value="pending">Pending</option>
                                                <option value="inactive">Inactive</option>
                                                <option value="resigned">Resigned</option>
                                                <option value="terminated">Terminated</option>
                                                <option value="suspended">Suspended</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <span v-if="fieldError('status')" class="field-err">{{ fieldError('status') }}</span>
                                    </div>

                                </div>
                            </section>

                        </div>

                        <!-- ══════ STEP 2 ══════ -->
                        <div v-if="step === 2" class="form-sections">

                            <section class="form-section">
                                <h3 class="section-title">Permanent Address</h3>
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

                            <section class="form-section">
                                <label class="checkbox-row">
                                    <input type="checkbox" v-model="sameAsPermanent" class="checkbox-input" />
                                    <span class="checkbox-label">Current address same as permanent address</span>
                                </label>
                                <div v-if="!sameAsPermanent" class="mt-5">
                                    <h3 class="section-title">Current Address</h3>
                                    <div class="field-grid field-grid-3">
                                        <div class="field-col">
                                            <label class="field-label">Province</label>
                                            <div class="select-wrap">
                                                <select v-model="form.cu_province_id" class="field-input field-select">
                                                    <option value="">Select Province</option>
                                                    <option v-for="p in provinces" :key="p.id" :value="p.id">{{ p.province_name }}</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="field-col">
                                            <label class="field-label">District</label>
                                            <div class="select-wrap">
                                                <select v-model="form.cu_district_id" class="field-input field-select">
                                                    <option value="">Select District</option>
                                                    <option v-for="d in districts.filter(d => d.province_id == form.cu_province_id)" :key="d.id" :value="d.id">{{ d.district_name }}</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="field-col">
                                            <label class="field-label">Municipality</label>
                                            <div class="select-wrap">
                                                <select v-model="form.cu_municipal_id" class="field-input field-select">
                                                    <option value="">Select Municipality</option>
                                                    <option v-for="m in municipals.filter(m => m.district_id == form.cu_district_id)" :key="m.id" :value="m.id">{{ m.municipal_name }}</option>
                                                </select>
                                                <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                    <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="field-grid field-grid-3 mt-4">
                                        <div class="field-col">
                                            <label class="field-label">Ward</label>
                                            <input v-model="form.cu_ward" class="field-input" placeholder="Ward number" />
                                        </div>
                                        <div class="field-col">
                                            <label class="field-label">Tole / Street</label>
                                            <input v-model="form.cu_tole" class="field-input" placeholder="Tole or street name" />
                                        </div>
                                        <div class="field-col"></div>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Education</h3>
                                <div class="field-grid field-grid-3">

                                    <div class="field-col">
                                        <label class="field-label">Highest Qualification</label>
                                        <div class="select-wrap">
                                            <select v-model="form.highest_qualification" class="field-input field-select">
                                                <option value="">Select</option>
                                                <option value="Bachelor">Bachelor</option>
                                                <option value="Master">Master</option>
                                                <option value="MPhil">MPhil</option>
                                                <option value="PhD">PhD</option>
                                                <option value="Diploma">Diploma</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Specialization</label>
                                        <input v-model="form.specialization" class="field-input" placeholder="e.g. Mathematics" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">University</label>
                                        <input v-model="form.university" class="field-input" placeholder="e.g. TU" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Passing Year</label>
                                        <input v-model="form.passing_year" type="number" min="1950" max="2100" class="field-input" placeholder="e.g. 2078" />
                                    </div>

                                </div>
                            </section>

                        </div>

                        <!-- ══════ STEP 3 ══════ -->
                        <div v-if="step === 3" class="form-sections">

                            <section class="form-section">
                                <h3 class="section-title">Personal Documents</h3>
                                <p class="text-sm text-gray-400 mb-4">Check the documents you want to manage</p>
                                <div class="field-grid field-grid-3">
                                    <div v-for="doc in personalDocs" :key="doc.key" class="field-col">
                                        <label class="checkbox-row">
                                            <input type="checkbox" v-model="showDoc[doc.key]" @change="onDocToggle(doc.key)" class="checkbox-input" />
                                            <span class="checkbox-label">{{ doc.label }}</span>
                                        </label>
                                        <div v-if="showDoc[doc.key]" class="mt-2">
                                            <div v-if="hasDoc(doc.key) && !replacingDoc[doc.key] && !removingDoc[doc.key] && !form[doc.key]"
                                                class="flex items-center gap-3 text-sm">
                                                <span class="text-green-600 font-medium">File exists</span>
                                                <button type="button" @click="replaceDoc(doc.key)"
                                                    class="text-indigo-600 hover:text-indigo-800 underline text-xs">Replace</button>
                                                <button type="button" @click="removeExistingDoc(doc.key)"
                                                    class="text-red-600 hover:text-red-800 underline text-xs">Remove</button>
                                            </div>
                                            <div v-if="!hasDoc(doc.key) || replacingDoc[doc.key] || form[doc.key]">
                                                <input :ref="(el) => setInputRef(el, doc.key)" type="file" :accept="doc.accept"
                                                    class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                    @change="onFileChange($event, doc.key)" />
                                                <button v-if="replacingDoc[doc.key]" type="button" @click="cancelReplace(doc.key)"
                                                    class="text-xs text-gray-500 hover:text-gray-700 underline mt-1">Cancel</button>
                                            </div>
                                            <div v-if="previews[doc.key] && !removingDoc[doc.key]" class="relative mt-3 inline-block">
                                                <template v-if="doc.hasPreview">
                                                    <img :src="previews[doc.key]" class="h-32 w-32 rounded-lg border object-cover" />
                                                </template>
                                                <template v-else>
                                                    <div class="h-16 w-16 rounded border bg-gray-100 flex items-center justify-center text-gray-400 text-xs">File</div>
                                                </template>
                                            </div>
                                            <span v-if="fieldError(doc.key)" class="field-err">{{ fieldError(doc.key) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Academic Documents</h3>
                                <p class="text-sm text-gray-400 mb-4">Check the documents you want to manage</p>
                                <div class="field-grid field-grid-3">
                                    <div v-for="doc in academicDocs" :key="doc.key" class="field-col">
                                        <label class="checkbox-row">
                                            <input type="checkbox" v-model="showDoc[doc.key]" @change="onDocToggle(doc.key)" class="checkbox-input" />
                                            <span class="checkbox-label">{{ doc.label }}</span>
                                        </label>
                                        <div v-if="showDoc[doc.key]" class="mt-2">
                                            <div v-if="hasDoc(doc.key) && !replacingDoc[doc.key] && !removingDoc[doc.key] && !form[doc.key]"
                                                class="flex items-center gap-3 text-sm">
                                                <span class="text-green-600 font-medium">File exists</span>
                                                <button type="button" @click="replaceDoc(doc.key)"
                                                    class="text-indigo-600 hover:text-indigo-800 underline text-xs">Replace</button>
                                                <button type="button" @click="removeExistingDoc(doc.key)"
                                                    class="text-red-600 hover:text-red-800 underline text-xs">Remove</button>
                                            </div>
                                            <div v-if="!hasDoc(doc.key) || replacingDoc[doc.key] || form[doc.key]">
                                                <input :ref="(el) => setInputRef(el, doc.key)" type="file" :accept="doc.accept"
                                                    class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700"
                                                    @change="onFileChange($event, doc.key)" />
                                                <button v-if="replacingDoc[doc.key]" type="button" @click="cancelReplace(doc.key)"
                                                    class="text-xs text-gray-500 hover:text-gray-700 underline mt-1">Cancel</button>
                                            </div>
                                            <div v-if="previews[doc.key] && !removingDoc[doc.key]" class="relative mt-3 inline-block">
                                                <template v-if="doc.hasPreview">
                                                    <img :src="previews[doc.key]" class="h-32 w-32 rounded-lg border object-cover" />
                                                </template>
                                                <template v-else>
                                                    <div class="h-16 w-16 rounded border bg-gray-100 flex items-center justify-center text-gray-400 text-xs">File</div>
                                                </template>
                                            </div>
                                            <span v-if="fieldError(doc.key)" class="field-err">{{ fieldError(doc.key) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </section>

                        </div>

                        <!-- ══════ STEP 4 ══════ -->
                        <div v-if="step === 4" class="form-sections">

                            <section class="form-section">
                                <div class="field-grid field-grid-2">
                                    <div class="field-col">
                                        <h3 class="section-title">Personal</h3>
                                        <dl class="space-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Code</dt>
                                                <dd class="font-medium">{{ form.employee_code || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Name</dt>
                                                <dd class="font-medium">{{ form.name || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Email</dt>
                                                <dd class="font-medium">{{ form.email || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Phone</dt>
                                                <dd class="font-medium">{{ form.phone || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Gender</dt>
                                                <dd class="font-medium capitalize">{{ form.gender || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">DOB</dt>
                                                <dd class="font-medium">{{ form.date_of_birth || '-' }}</dd>
                                            </div>
                                        </dl>
                                    </div>

                                    <div class="field-col">
                                        <h3 class="section-title">Employment</h3>
                                        <dl class="space-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Position</dt>
                                                <dd class="font-medium">{{ form.position || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">License</dt>
                                                <dd class="font-medium">{{ form.license_no || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Joining</dt>
                                                <dd class="font-medium">{{ form.joining_date || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">End Date</dt>
                                                <dd class="font-medium">{{ form.end_date || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Experience</dt>
                                                <dd class="font-medium">{{ form.experience_years ? form.experience_years + ' yrs' : '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Type</dt>
                                                <dd class="font-medium capitalize">{{ form.employment_type?.replace('_', ' ') || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Salary</dt>
                                                <dd class="font-medium">{{ form.basic_salary ? 'Rs. ' + form.basic_salary : '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Status</dt>
                                                <dd class="font-medium capitalize">{{ form.status || '-' }}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <div class="field-grid field-grid-2">
                                    <div class="field-col">
                                        <h3 class="section-title">Permanent Address</h3>
                                        <dl class="space-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Province</dt>
                                                <dd class="font-medium">{{ getProvinceName(form.province_id) }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">District</dt>
                                                <dd class="font-medium">{{ getDistrictName(form.district_id) }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Municipality</dt>
                                                <dd class="font-medium">{{ getMunicipalName(form.municipal_id) }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Ward / Tole</dt>
                                                <dd class="font-medium">{{ form.ward && form.tole ? form.ward + ', ' + form.tole : (form.ward || form.tole || '-') }}</dd>
                                            </div>
                                        </dl>
                                    </div>

                                    <div class="field-col">
                                        <h3 class="section-title">Current Address</h3>
                                        <dl class="space-y-2 text-sm">
                                            <template v-if="sameAsPermanent">
                                                <dd class="text-gray-500 italic text-xs">Same as permanent address</dd>
                                            </template>
                                            <template v-else>
                                                <div class="flex justify-between">
                                                    <dt class="text-gray-500">Province</dt>
                                                    <dd class="font-medium">{{ getProvinceName(form.cu_province_id) }}</dd>
                                                </div>
                                                <div class="flex justify-between">
                                                    <dt class="text-gray-500">District</dt>
                                                    <dd class="font-medium">{{ getDistrictName(form.cu_district_id) }}</dd>
                                                </div>
                                                <div class="flex justify-between">
                                                    <dt class="text-gray-500">Municipality</dt>
                                                    <dd class="font-medium">{{ getMunicipalName(form.cu_municipal_id) }}</dd>
                                                </div>
                                                <div class="flex justify-between">
                                                    <dt class="text-gray-500">Ward / Tole</dt>
                                                    <dd class="font-medium">{{ form.cu_ward && form.cu_tole ? form.cu_ward + ', ' + form.cu_tole : (form.cu_ward || form.cu_tole || '-') }}</dd>
                                                </div>
                                            </template>
                                        </dl>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <div class="field-grid field-grid-2">
                                    <div class="field-col">
                                        <h3 class="section-title">Education</h3>
                                        <dl class="space-y-2 text-sm">
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Qualification</dt>
                                                <dd class="font-medium">{{ form.highest_qualification || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Specialization</dt>
                                                <dd class="font-medium">{{ form.specialization || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">University</dt>
                                                <dd class="font-medium">{{ form.university || '-' }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-gray-500">Passing Year</dt>
                                                <dd class="font-medium">{{ form.passing_year || '-' }}</dd>
                                            </div>
                                        </dl>
                                    </div>

                                    <div class="field-col">
                                        <h3 class="section-title">Documents</h3>
                                        <div v-if="selectedDocs.length === 0" class="text-sm text-gray-400 italic">No documents selected</div>
                                        <div v-else class="grid grid-cols-2 gap-3">
                                            <div v-for="doc in selectedDocs" :key="doc.key" class="text-sm">
                                                <p class="text-xs text-gray-500 mb-1">{{ doc.label }}</p>
                                                <img v-if="previews[doc.key]" :src="previews[doc.key]" class="h-16 w-16 rounded border object-cover" />
                                                <div v-else class="h-16 w-16 rounded border bg-gray-100 flex items-center justify-center text-gray-400 text-xs">File</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <div class="submit-notice">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="submit-notice-icon">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                                        clip-rule="evenodd" />
                                </svg>
                                <div>
                                    <p class="submit-notice-title">Ready to update</p>
                                    <p class="submit-notice-body">Review all information before saving. You can click any completed step in the progress bar to go back and edit.</p>
                                </div>
                            </div>

                            <section class="form-section">
                                <label class="field-label">Remarks</label>
                                <textarea v-model="form.remarks" class="field-input field-textarea" rows="3"
                                    placeholder="Any additional notes..."></textarea>
                            </section>

                        </div>

                    </div><!-- /.form-body -->

                    <!-- FOOTER -->
                    <div class="form-footer">
                        <button type="button" @click="prevStep" :disabled="step === 1" class="btn-secondary"
                            :class="{ 'btn-disabled': step === 1 }">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12.5 5l-5 5 5 5" />
                            </svg>
                            Back
                        </button>

                        <div class="footer-right">
                            <button type="button" @click="cancel" class="btn-ghost-sm">Cancel</button>

                            <button v-if="step < 4" type="button" @click="nextStep" class="btn-primary">
                                Continue
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M7.5 5l5 5-5 5" />
                                </svg>
                            </button>

                            <button v-else type="button" @click="submit" :disabled="form.processing" class="btn-save"
                                :class="{ 'btn-disabled': form.processing }">
                                <svg v-if="form.processing" class="btn-spinner" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"
                                        stroke-dasharray="30 60" stroke-linecap="round" />
                                </svg>
                                <svg v-else viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 10l5 5 7-8" />
                                </svg>
                                {{ form.processing ? 'Saving...' : 'Update Teacher' }}
                            </button>
                        </div>
                    </div>

                </main><!-- /.form-main -->

            </div><!-- /.layout -->
        </div><!-- /.page-shell -->

    </AuthenticatedLayout>
</template>

<style scoped>
/* ════════════════════════════════════════
   PAGE
════════════════════════════════════════ */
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

.breadcrumb-link:hover {
    color: #3b5bdb;
}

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

.btn-ghost svg {
    width: 1rem;
    height: 1rem;
}

.btn-ghost:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #1e293b;
}

.layout-single {
    max-width: 960px;
}

.form-main {
    background: #ffffff;
    border: 1px solid #dde3ec;
    border-radius: 0.875rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
    display: flex;
    flex-direction: column;
    min-height: 620px;
}

.progress-bar-wrap {
    padding: 1.375rem 1.75rem 0;
    border-bottom: 1px solid #f0f3f7;
    padding-bottom: 1.25rem;
}

.progress-steps {
    display: flex;
    align-items: center;
    margin-bottom: 0.875rem;
}

.progress-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.35rem;
    cursor: default;
    flex-shrink: 0;
}

.ps-completed { cursor: pointer; }

.ps-dot {
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    font-weight: 700;
    transition: all 0.2s;
    border: 2px solid transparent;
}

.ps-active .ps-dot {
    background: #3b5bdb;
    color: #ffffff;
    border-color: #3b5bdb;
    box-shadow: 0 0 0 4px rgba(59, 91, 219, 0.15);
}

.ps-completed .ps-dot {
    background: #eef2ff;
    border-color: #3b5bdb;
    color: #3b5bdb;
}

.ps-completed .ps-dot svg { width: 0.85rem; height: 0.85rem; }

.ps-pending .ps-dot {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #94a3b8;
}

.ps-label {
    font-size: 0.68rem;
    font-weight: 600;
    white-space: nowrap;
}

.ps-active .ps-label { color: #3b5bdb; }
.ps-completed .ps-label { color: #475569; }
.ps-pending .ps-label { color: #94a3b8; }

.ps-connector {
    flex: 1;
    padding: 0 0.375rem;
    padding-bottom: 1.2rem;
}

.ps-connector-line {
    height: 2px;
    border-radius: 2px;
    transition: background 0.3s;
}

.ps-line-done { background: #3b5bdb; }
.ps-line-pending { background: #e2e8f0; }

.progress-track {
    height: 3px;
    background: #e9ecf3;
    border-radius: 9999px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #3b5bdb, #748ffc);
    border-radius: 9999px;
    transition: width 0.4s ease;
}

.form-step-header {
    padding: 1.25rem 1.75rem 1rem;
    border-bottom: 1px solid #f0f3f7;
}

.form-step-badge {
    display: inline-block;
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #3b5bdb;
    background: #eef2ff;
    padding: 0.2rem 0.625rem;
    border-radius: 9999px;
    margin-bottom: 0.45rem;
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
.mt-4 { margin-top: 1rem; }
.mt-5 { margin-top: 1.25rem; }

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

.field-err-border:focus { box-shadow: 0 0 0 3px rgba(229, 62, 62, 0.12) !important; }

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

.checkbox-row {
    display: inline-flex;
    align-items: center;
    gap: 0.625rem;
    cursor: pointer;
    user-select: none;
}

.checkbox-input {
    width: 1rem;
    height: 1rem;
    accent-color: #3b5bdb;
    cursor: pointer;
}

.checkbox-label {
    font-size: 0.85rem;
    font-weight: 500;
    color: #374151;
}

.submit-notice {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem 1.125rem;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 0.625rem;
}

.submit-notice-icon {
    width: 1.25rem;
    height: 1.25rem;
    color: #16a34a;
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.submit-notice-title {
    font-size: 0.85rem;
    font-weight: 600;
    color: #15803d;
}

.submit-notice-body {
    font-size: 0.78rem;
    color: #166534;
    margin-top: 0.15rem;
    line-height: 1.5;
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

.btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.55rem 1.1rem;
    border-radius: 0.4rem;
    border: 1.5px solid #c8d0db;
    background: #ffffff;
    font-size: 0.82rem;
    font-weight: 500;
    color: #374151;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
}

.btn-secondary svg { width: 1rem; height: 1rem; }

.btn-secondary:hover { background: #f1f5f9; border-color: #94a3b8; }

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

.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.575rem 1.25rem;
    border-radius: 0.4rem;
    border: none;
    background: #3b5bdb;
    font-size: 0.82rem;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    transition: background 0.15s, box-shadow 0.15s;
}

.btn-primary svg { width: 1rem; height: 1rem; }

.btn-primary:hover {
    background: #3451c7;
    box-shadow: 0 2px 8px rgba(59, 91, 219, 0.3);
}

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
    .progress-bar-wrap { padding: 1rem 1rem 0; padding-bottom: 0.75rem; }
    .form-step-header { padding: 0.75rem 1rem; }
    .form-sections { padding: 1rem; }
    .form-footer { flex-direction: column; gap: 0.75rem; padding: 0.75rem 1rem; }
    .footer-right { width: 100%; justify-content: flex-end; }
}
</style>
