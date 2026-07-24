<script setup>
import { useForm } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, nextTick } from 'vue'
import { router } from '@inertiajs/vue3'
import AddressSelect from '@/Components/AddressSelect.vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    student: Object,
    grades: Array,
    sections: Array,
    academicYears: Array,
    provinces: Array,
    districts: Array,
    municipals: Array,
    studentTypes: Array,
    studentCategories: Array,
    studentCode: String,
    registrationNo: String,
})
const step = ref(1)

const steps = [
    { id: 1, label:     'Student Info' },
    { id: 2, label: 'Parent' },
    { id: 3, label: 'Academic' },
    { id: 4, label: 'Prev. School' },
]

const form = useForm({
    name: props.student.name ?? '',
    student_code: props.student.student_code ?? '',
    registration_no: props.student.registration_no ?? '',
    gender: props.student.gender ?? '',
    date_of_birth: props.student.date_of_birth ?? '',
    dob_bs: props.student.dob_bs ?? '',
    emis_id: props.student.emis_id ?? '',
    student_type_id: props.student.student_type_id ?? '',
    student_category_id: props.student.student_category_id ?? '',
    photo: null,
    document: null,
    citizenship_birth_certificate: null,

    province_id: props.student.province_id ?? '',
    district_id: props.student.district_id ?? '',
    municipal_id: props.student.municipal_id ?? '',
    ward: props.student.ward ?? '',
    tole: props.student.tole ?? '',

    same_as_permanent: !props.student.cu_province_id && !props.student.cu_district_id && !props.student.cu_municipal_id,
    cu_province_id: props.student.cu_province_id ?? '',
    cu_district_id: props.student.cu_district_id ?? '',
    cu_municipal_id: props.student.cu_municipal_id ?? '',
    cu_ward: props.student.cu_ward ?? '',
    cu_tole: props.student.cu_tole ?? '',

    username: props.student.user?.name ?? '',
    email: props.student.user?.email ?? '',
    password: '',
    password_confirmation: '',

    father_name: props.student.parent_detail?.father_name ?? '',
    father_number: props.student.parent_detail?.father_number ?? '',
    father_occupation: props.student.parent_detail?.father_occupation ?? '',
    mother_name: props.student.parent_detail?.mother_name ?? '',
    mother_number: props.student.parent_detail?.mother_number ?? '',
    mother_occupation: props.student.parent_detail?.mother_occupation ?? '',
    guardian_name: props.student.parent_detail?.guardian_name ?? '',
    guardian_contact_number: props.student.parent_detail?.guardian_contact_number ?? '',
    parent_email: props.student.parent_detail?.parent_email ?? '',

    academic_year_id: props.student.academic_records?.[0]?.academic_year_id ?? '',
    grade_id: props.student.academic_records?.[0]?.grade_id ?? '',
    section_id: props.student.academic_records?.[0]?.section_id ?? '',
    roll_no: props.student.academic_records?.[0]?.roll_no ?? '',
    admission_date_bs: '',
    admission_date: props.student.academic_records?.[0]?.admission_date ?? '',
    status: props.student.academic_records?.[0]?.status ?? 'active',
    remarks: props.student.academic_records?.[0]?.remarks ?? '',

    has_previous_school: props.student.previous_school ? true : false,
    previous_school: props.student.previous_school?.previous_school ?? '',
    last_class: props.student.previous_school?.last_class ?? '',
    gpa: props.student.previous_school?.gpa ?? '',
    school_address: props.student.previous_school?.school_address ?? '',
    gradesheet: null,
    transfer_certificate: null,
})

/* ─── Nepali Date Picker + BS↔AD auto-convert ────────── */
const dobBsInput = ref(null)

const convertBsToAd = (bsDate, targetField = 'date_of_birth') => {
    if (!bsDate || typeof bsDate !== 'string' || !bsDate.match(/^\d{4}-\d{2}-\d{2}$/)) return
    const [y, m, d] = bsDate.split('-').map(Number)
    if (!window.NepaliFunctions) return
    try {
        const ad = window.NepaliFunctions.BS2AD({ year: y, month: m, day: d })
        if (ad && ad.year && ad.month && ad.day) {
            const mo = String(ad.month).padStart(2, '0')
            const da = String(ad.day).padStart(2, '0')
            form[targetField] = `${ad.year}-${mo}-${da}`
        }
    } catch (e) { /* silent */ }
}

const convertAdToBs = (adDate, targetField = 'admission_date_bs') => {
    if (!adDate || typeof adDate !== 'string' || !adDate.match(/^\d{4}-\d{2}-\d{2}$/)) return
    const [y, m, d] = adDate.split('-').map(Number)
    if (!window.NepaliFunctions?.AD2BS) return
    try {
        const bs = window.NepaliFunctions.AD2BS({ year: y, month: m, day: d })
        if (bs && bs.year && bs.month && bs.day) {
            const mo = String(bs.month).padStart(2, '0')
            const da = String(bs.day).padStart(2, '0')
            form[targetField] = `${bs.year}-${mo}-${da}`
        }
    } catch (e) { /* silent */ }
}

watch(() => form.dob_bs, (val) => {
    if (val && val.match(/^\d{4}-\d{2}-\d{2}$/)) {
        convertBsToAd(val)
    }
})



/* ─── Email auto-generation from name ────────────────── */
watch(() => form.name, (val) => {
    if (!val || val.trim() === '') return
    const base = val.trim().toLowerCase().replace(/[^a-z0-9]/g, '')
    form.email = base + '@gmail.com'
})

/* ─── Academic cascade: year → grade → section ───────── */
const filteredGrades = computed(() => {
    if (!form.academic_year_id) return props.grades
    const year = props.academicYears.find(y => y.id == form.academic_year_id)
    return year?.grade || []
})

const filteredSections = computed(() => {
    if (!form.grade_id) return []
    const grade = filteredGrades.value.find(g => g.id == form.grade_id)
    return grade?.sections || []
})

watch(() => form.academic_year_id, () => {
    form.grade_id = ''
    form.section_id = ''
})

watch(() => form.grade_id, () => {
    form.section_id = ''
})

/* ─── Nepali Date Picker for admission date ──────────── */
const admissionDateInput = ref(null)

watch(() => form.admission_date_bs, (val) => {
    if (!val || typeof val !== 'string' || !val.match(/^\d{4}-\d{2}-\d{2}$/)) return
    const [y, m, d] = val.split('-').map(Number)
    if (!window.NepaliFunctions) return
    try {
        const ad = window.NepaliFunctions.BS2AD({ year: y, month: m, day: d })
        if (ad && ad.year && ad.month && ad.day) {
            const mo = String(ad.month).padStart(2, '0')
            const da = String(ad.day).padStart(2, '0')
            form.admission_date = `${ad.year}-${mo}-${da}`
        }
    } catch (e) { /* silent */ }
})

/* ─── Per-step client validation ─────────────────────── */
const localErrors = ref({})

const fieldLabels = {
    name: 'Full Name',
    username: 'Username',
    gender: 'Gender',
    date_of_birth: 'Date of Birth (AD)',
    dob_bs: 'Date of Birth (BS)',
    password: 'Password',
    password_confirmation: 'Confirm Password',
    academic_year_id: 'Academic Year',
    grade_id: 'Grade / Class',
    section_id: 'Section',
    admission_date_bs: 'Admission Date (BS)',
    admission_date: 'Admission Date (AD)',
    parent_email: 'Parent Email',
    previous_school: 'School Name',
    last_class: 'Last Class Attended',
}

const requiredByStep = {
    1: ['name', 'username', 'dob_bs'],
    2: [],
    3: ['academic_year_id', 'grade_id', 'section_id', 'admission_date_bs'],
    4: [],
}

const validateCurrentStep = () => {
    const errs = {}

    requiredByStep[step.value].forEach(field => {
        if (!form[field] || form[field] === '') {
            errs[field] = `${fieldLabels[field]} is required.`
        }
    })

    if (step.value === 1) {
        if (form.password && form.password.length < 8)
            errs.password = 'Password must be at least 8 characters.'
        if (form.password && form.password !== form.password_confirmation)
            errs.password_confirmation = 'Passwords do not match.'
        if (form.name && /\d/.test(form.name)) {
            errs.name = 'Full Name should not contain numbers.'
        }
        if (form.date_of_birth && new Date(form.date_of_birth) > new Date()) {
            errs.dob_bs = 'Date of birth cannot be in the future.'
        }
    }

    if (step.value === 2 && form.parent_email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.parent_email)) {
        errs.parent_email = 'Please enter a valid email address.'
    }

    if (step.value === 3 && form.admission_date && new Date(form.admission_date) > new Date()) {
        errs.admission_date_bs = 'Admission date cannot be in the future.'
    }

    if (step.value === 4 && form.has_previous_school) {
        if (!form.previous_school) errs.previous_school = `${fieldLabels.previous_school} is required.`
        if (!form.last_class) errs.last_class = `${fieldLabels.last_class} is required.`
    }

    localErrors.value = errs
    return Object.keys(errs).length === 0
}

const clearError = (field) => {
    if (localErrors.value[field]) {
        const copy = { ...localErrors.value }
        delete copy[field]
        localErrors.value = copy
    }
}

const errors = computed(() => ({ ...localErrors.value, ...form.errors }))

/* ─── Navigation ─────────────────────────────────────── */
const nextStep = () => {
    if (validateCurrentStep() && step.value < 4) step.value++
}

const prevStep = () => {
    if (step.value > 1) { localErrors.value = {}; step.value-- }
}

const goToStep = (id) => {
    if (id < step.value) { localErrors.value = {}; step.value = id }
}

/* ─── Submit ─────────────────────────────────────────── */
const submit = () => {
    if (!validateCurrentStep()) return

   form.transform((data) => ({
    ...data,
    _method: 'PUT',
})).post(route('students.update', props.student.id), {
        preserveScroll: true,
    })
}

const cancel = () => router.visit(route('students.index'))

/* ─── Init Nepali Date Pickers ─────────────────────────── */
const initDatePicker = (el, bsField, adField) => {
    if (!window.$ || !$.fn.nepaliDatePicker || !el) return
    try { $(el).nepaliDatePicker('destroy') } catch (e) { /* ignore if no instance */ }
    $(el).nepaliDatePicker({
        ndpYear: true,
        ndpMonth: true,
        ndpYearCount: 10,
        maxDate: NepaliFunctions.BS.GetCurrentDate(),
        onSelect(selected) {
            if (!selected) return
            if (window.NepaliFunctions) {
                try {
                    const ad = window.NepaliFunctions.BS2AD({ year: selected.year, month: selected.month, day: selected.day })
                    if (ad && ad.year && ad.month && ad.day) {
                        const mo = String(ad.month).padStart(2, '0')
                        const da = String(ad.day).padStart(2, '0')
                        const adDate = `${ad.year}-${mo}-${da}`
                        if (new Date(adDate) > new Date()) return
                        form[bsField] = selected.value
                        form[adField] = adDate
                    }
                } catch (e) { /* silent */ }
            }
        },
    })
}

const initDatePickers = async () => {
    await nextTick()
    if (!window.$ || !$.fn.nepaliDatePicker) return
    initDatePicker(dobBsInput.value, 'dob_bs', 'date_of_birth')
    initDatePicker(admissionDateInput.value, 'admission_date_bs', 'admission_date')
    /* ─── Pre-fill admission_date_bs from existing AD date ─ */
    if (form.admission_date && !form.admission_date_bs) {
        convertAdToBs(form.admission_date)
    }
}

onMounted(() => setTimeout(initDatePickers, 300))

watch(step, () => setTimeout(initDatePickers, 100))
</script>

<template>
    <AuthenticatedLayout>

        <div class="page-shell">

            <!-- PAGE HEADER -->
            <div class="page-header">
                <div>
                    <nav class="breadcrumb">
                        <a :href="route('students.index')" class="breadcrumb-link">Students</a>
                        <svg class="breadcrumb-sep" viewBox="0 0 16 16" fill="none">
                            <path d="M6 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <span class="breadcrumb-current">Update Student Details</span>
                    </nav>
                    <h1 class="page-title">Edit Student</h1>
                    <p class="page-subtitle">Complete all steps to register a new student.</p>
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
                        <!-- thin fill bar underneath -->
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

                        <!-- Server Error -->
                        <div v-if="errors.error" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                            <p class="text-sm font-medium text-red-700">{{ errors.error }}</p>
                        </div>

                        <!-- ══════ STEP 1 ══════ -->
                        <div v-if="step === 1" class="form-sections">

                            <section class="form-section">
                                <h3 class="section-title">Basic Information</h3>
                                <div class="field-grid field-grid-3">

                                    <div class="field-col">
                                        <label class="field-label">Student Code</label>
                                        <input v-model="form.student_code" readonly class="field-input field-readonly" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Registration No</label>
                                        <input v-model="form.registration_no" @input="clearError('registration_no')"
                                            class="field-input" :class="{ 'field-err-border': errors.registration_no }"
                                            placeholder="e.g. REG-2024-001" />
                                        <span v-if="errors.registration_no" class="field-err">{{ errors.registration_no }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">EMIS ID</label>
                                        <input v-model="form.emis_id" class="field-input" placeholder="EMIS identifier" />
                                        <span v-if="errors.emis_id" class="field-err">{{ errors.emis_id }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Full Name</label>
                                        <input v-model="form.name" @input="clearError('name')" class="field-input"
                                            :class="{ 'field-err-border': errors.name }"
                                            placeholder="Enter student's full name" />
                                        <span v-if="errors.name" class="field-err">{{ errors.name }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Gender</label>
                                        <div class="select-wrap">
                                            <select v-model="form.gender" @change="clearError('gender')"
                                                class="field-input field-select" :class="{ 'field-err-border': errors.gender }">
                                                <option value="">Select gender</option>
                                                <option value="male">Male</option>
                                                <option value="female">Female</option>
                                                <option value="other">Other</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <span v-if="errors.gender" class="field-err">{{ errors.gender }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Date of Birth (BS)</label>
                                        <input ref="dobBsInput" v-model="form.dob_bs" class="field-input nepali-datepicker"
                                            :class="{ 'field-err-border': errors.dob_bs }" placeholder="e.g. 2078-01-15" />
                                        <span v-if="errors.dob_bs" class="field-err">{{ errors.dob_bs }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Date of Birth (AD)</label>
                                        <input type="date" v-model="form.date_of_birth" class="field-input field-readonly" readonly />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Student Type</label>
                                        <div class="select-wrap">
                                            <select v-model="form.student_type_id" class="field-input field-select">
                                                <option value="">— Select type —</option>
                                                <option v-for="t in studentTypes" :key="t.id" :value="t.id">{{ t.name }}</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Category</label>
                                        <div class="select-wrap">
                                            <select v-model="form.student_category_id" class="field-input field-select">
                                                <option value="">— Select category —</option>
                                                <option v-for="c in studentCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Photo</label>
                                        <div v-if="props.student.photo" class="mb-1">
                                            <a :href="`/storage/${props.student.photo}`" target="_blank" class="text-sm text-indigo-600 underline">View current photo</a>
                                        </div>
                                        <input type="file" @input="form.photo = $event.target.files[0]" class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700" accept="image/*" />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Document</label>
                                        <div v-if="props.student.document" class="mb-1">
                                            <a :href="`/storage/${props.student.document}`" target="_blank" class="text-sm text-indigo-600 underline">View current file</a>
                                        </div>
                                        <input type="file" @input="form.document = $event.target.files[0]" class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700" />
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Citizenship / Birth Certificate</label>
                                        <div v-if="props.student.citizenship_birth_certificate" class="mb-1">
                                            <a :href="`/storage/${props.student.citizenship_birth_certificate}`" target="_blank" class="text-sm text-indigo-600 underline">View current file</a>
                                        </div>
                                        <input type="file" @input="form.citizenship_birth_certificate = $event.target.files[0]" class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700" accept=".pdf,.jpg,.jpeg,.png" />
                                    </div>

                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Permanent Address</h3>
                                <AddressSelect :provinces="provinces" :districts="districts" :municipals="municipals"
                                    :form="form" province-field="province_id" district-field="district_id"
                                    municipal-field="municipal_id" />
                                <div class="field-grid field-grid-3 mt-4">
                                    <div class="field-col">
                                        <label class="field-label">Ward No.</label>
                                        <input v-model="form.ward" class="field-input" placeholder="Ward number" />
                                        <span v-if="errors.ward" class="field-err">{{ errors.ward }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Tole / Street</label>
                                        <input v-model="form.tole" class="field-input"
                                            placeholder="Tole or street name" />
                                        <span v-if="errors.tole" class="field-err">{{ errors.tole }}</span>
                                    </div>
                                    <div class="field-col"></div>
                                </div>
                            </section>

                            <section class="form-section">
                                <label class="checkbox-row">
                                    <input type="checkbox" v-model="form.same_as_permanent" class="checkbox-input" />
                                    <span class="checkbox-label">Current address same as permanent address</span>
                                </label>
                                <div v-if="!form.same_as_permanent" class="mt-5">
                                    <h3 class="section-title">Current Address</h3>
                                    <AddressSelect :provinces="provinces" :districts="districts"
                                        :municipals="municipals" :form="form" province-field="cu_province_id"
                                        district-field="cu_district_id" municipal-field="cu_municipal_id" />
                                    <div class="field-grid field-grid-3 mt-4">
                                        <div class="field-col">
                                            <label class="field-label">Ward No.</label>
                                            <input v-model="form.cu_ward" class="field-input"
                                                placeholder="Ward number" />
                                        </div>
                                        <div class="field-col">
                                            <label class="field-label">Tole / Street</label>
                                            <input v-model="form.cu_tole" class="field-input"
                                                placeholder="Tole or street name" />
                                        </div>
                                        <div class="field-col"></div>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Login Credentials</h3>
                                <div class="field-grid field-grid-3">
                                    <div class="field-col">
                                        <label class="field-label">Username</label>
                                        <input v-model="form.username" class="field-input"
                                            placeholder="Auto-generated from code" />
                                        <span v-if="errors.username" class="field-err">{{ errors.username }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Email</label>
                                        <input type="email" v-model="form.email" class="field-input"
                                            placeholder="student@school.edu" />
                                        <span v-if="errors.email" class="field-err">{{ errors.email }}</span>
                                    </div>
                                    <div class="field-col"></div>
                                </div>
                            </section>

                        </div>

                        <!-- ══════ STEP 2 ══════ -->
                        <div v-if="step === 2" class="form-sections">

                            <section class="form-section">
                                <h3 class="section-title">Father's Details</h3>
                                <div class="field-grid">
                                    <div class="field-col">
                                        <label class="field-label">Full Name</label>
                                        <input v-model="form.father_name" class="field-input"
                                            :class="{ 'field-err-border': errors.father_name }"
                                            placeholder="Father's full name" />
                                        <span v-if="errors.father_name" class="field-err">{{ errors.father_name
                                            }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Contact Number</label>
                                        <input v-model="form.father_number" class="field-input"
                                            :class="{ 'field-err-border': errors.father_number }"
                                            placeholder="98XXXXXXXX" />
                                        <span v-if="errors.father_number" class="field-err">{{ errors.father_number
                                            }}</span>
                                    </div>
                                    <div class="field-col field-full">
                                        <label class="field-label">Occupation</label>
                                        <input v-model="form.father_occupation" class="field-input"
                                            placeholder="e.g. Business, Service, Farming" />
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Mother's Details</h3>
                                <div class="field-grid">
                                    <div class="field-col">
                                        <label class="field-label">Full Name</label>
                                        <input v-model="form.mother_name" class="field-input"
                                            :class="{ 'field-err-border': errors.mother_name }"
                                            placeholder="Mother's full name" />
                                        <span v-if="errors.mother_name" class="field-err">{{ errors.mother_name
                                            }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Contact Number</label>
                                        <input v-model="form.mother_number" class="field-input"
                                            :class="{ 'field-err-border': errors.mother_number }"
                                            placeholder="98XXXXXXXX" />
                                        <span v-if="errors.mother_number" class="field-err">{{ errors.mother_number
                                            }}</span>
                                    </div>
                                    <div class="field-col field-full">
                                        <label class="field-label">Occupation</label>
                                        <input v-model="form.mother_occupation" class="field-input"
                                            placeholder="e.g. Business, Service, Homemaker" />
                                    </div>
                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">
                                    Guardian's Details
                                    <span class="section-note">if different from parents</span>
                                </h3>
                                <div class="field-grid">
                                    <div class="field-col">
                                        <label class="field-label">Full Name</label>
                                        <input v-model="form.guardian_name" class="field-input"
                                            placeholder="Guardian's full name" />
                                        <span v-if="errors.guardian_name" class="field-err">{{ errors.guardian_name
                                            }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Contact Number</label>
                                        <input v-model="form.guardian_contact_number" class="field-input"
                                            placeholder="98XXXXXXXX" />
                                        <span v-if="errors.guardian_contact_number" class="field-err">{{
                                            errors.guardian_contact_number
                                            }}</span>
                                    </div>
                                    <div class="field-col field-full">
                                        <label class="field-label">Parent / Guardian Email</label>
                                        <input type="email" v-model="form.parent_email" class="field-input"
                                            placeholder="parent@example.com" />
                                        <span v-if="errors.parent_email" class="field-err">{{ errors.parent_email
                                            }}</span>
                                    </div>
                                </div>
                            </section>

                        </div>

                        <!-- ══════ STEP 3 ══════ -->
                        <div v-if="step === 3" class="form-sections">

                            <section class="form-section">
                                <h3 class="section-title">Class Assignment</h3>
                                <div class="field-grid field-grid-3">

                                    <div class="field-col">
                                        <label class="field-label req">Academic Year</label>
                                        <div class="select-wrap">
                                            <select v-model="form.academic_year_id"
                                                @change="clearError('academic_year_id')"
                                                class="field-input field-select"
                                                :class="{ 'field-err-border': errors.academic_year_id }">
                                                <option value="">— Select Year —</option>
                                                <option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <span v-if="errors.academic_year_id" class="field-err">{{ errors.academic_year_id }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Grade / Class</label>
                                        <div class="select-wrap">
                                            <select v-model="form.grade_id" @change="clearError('grade_id')"
                                                class="field-input field-select"
                                                :disabled="!form.academic_year_id"
                                                :class="{ 'field-err-border': errors.grade_id }">
                                                <option value="">— Select Grade —</option>
                                                <option v-for="g in filteredGrades" :key="g.id" :value="g.id">{{ g.name }}</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <span v-if="errors.grade_id" class="field-err">{{ errors.grade_id }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Section</label>
                                        <div class="select-wrap">
                                            <select v-model="form.section_id" @change="clearError('section_id')"
                                                class="field-input field-select"
                                                :disabled="!form.grade_id"
                                                :class="{ 'field-err-border': errors.section_id }">
                                                <option value="">— Select Section —</option>
                                                <option v-for="s in filteredSections" :key="s.id" :value="s.id">{{ s.name }}</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                        <span v-if="errors.section_id" class="field-err">{{ errors.section_id }}</span>
                                    </div>

                                </div>
                            </section>

                            <section class="form-section">
                                <h3 class="section-title">Admission Details</h3>
                                <div class="field-grid field-grid-3">

                                    <div class="field-col">
                                        <label class="field-label">Roll Number</label>
                                        <input v-model="form.roll_no" class="field-input" placeholder="e.g. 12" />
                                        <span v-if="errors.roll_no" class="field-err">{{ errors.roll_no }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label req">Admission Date (BS)</label>
                                        <input ref="admissionDateInput" v-model="form.admission_date_bs"
                                            class="field-input nepali-datepicker"
                                            :class="{ 'field-err-border': errors.admission_date_bs }"
                                            placeholder="e.g. 2081-04-15" />
                                        <span v-if="errors.admission_date_bs" class="field-err">{{ errors.admission_date_bs }}</span>
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Admission Date (AD)</label>
                                        <input type="date" v-model="form.admission_date" class="field-input field-readonly" readonly />
                                    </div>

                                    <div class="field-col">
                                        <label class="field-label">Status</label>
                                        <div class="select-wrap">
                                            <select v-model="form.status" class="field-input field-select">
                                                <option value="active">Active</option>
                                                <option value="inactive">Inactive</option>
                                                <option value="suspended">Suspended</option>
                                                <option value="transferred">Transferred</option>
                                            </select>
                                            <svg class="select-icon" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5l5 5 5-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </div>

                                    <div class="field-col"></div>

                                    <div class="field-col"></div>

                                    <div class="field-col field-full">
                                        <label class="field-label">Remarks</label>
                                        <textarea v-model="form.remarks" class="field-input field-textarea" rows="3"
                                            placeholder="Any additional notes about this admission..."></textarea>
                                    </div>

                                </div>
                            </section>

                        </div>

                        <!-- ══════ STEP 4 ══════ -->
                        <div v-if="step === 4" class="form-sections">
                            <section class="form-section">
                                <div class="toggle-field">
                                    <div>
                                        <p class="toggle-title">Previous School Record</p>
                                        <p class="toggle-desc">Enable if student transferred from another institution
                                        </p>
                                    </div>
                                    <button type="button" class="toggle-btn"
                                        :class="form.has_previous_school ? 'toggle-on' : 'toggle-off'"
                                        @click="form.has_previous_school = !form.has_previous_school"
                                        :aria-checked="form.has_previous_school" role="switch">
                                        <span class="toggle-thumb"
                                            :class="form.has_previous_school ? 'thumb-on' : 'thumb-off'"></span>
                                    </button>
                                </div>

                                <div v-if="form.has_previous_school" class="field-grid mt-5">
                                    <div class="field-col">
                                        <label class="field-label req">School Name</label>
                                        <input v-model="form.previous_school" @input="clearError('previous_school')"
                                            class="field-input" :class="{ 'field-err-border': errors.previous_school }"
                                            placeholder="Previous school's full name" />
                                        <span v-if="errors.previous_school" class="field-err">{{ errors.previous_school
                                            }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label req">Last Class Attended</label>
                                        <input v-model="form.last_class" @input="clearError('last_class')"
                                            class="field-input" :class="{ 'field-err-border': errors.last_class }"
                                            placeholder="e.g. Class 8" />
                                        <span v-if="errors.last_class" class="field-err">{{ errors.last_class }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">GPA / Grade</label>
                                        <input v-model="form.gpa" class="field-input" placeholder="e.g. 3.6 or A+" />
                                        <span v-if="errors.gpa" class="field-err">{{ errors.gpa }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">School Address</label>
                                        <input v-model="form.school_address" class="field-input"
                                            placeholder="City or full address" />
                                        <span v-if="errors.school_address" class="field-err">{{ errors.school_address
                                            }}</span>
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Gradesheet</label>
                                        <div v-if="props.student.previous_school?.gradesheet" class="mb-1">
                                            <a :href="`/storage/${props.student.previous_school.gradesheet}`" target="_blank" class="text-sm text-indigo-600 underline">View current file</a>
                                        </div>
                                        <input type="file" @input="form.gradesheet = $event.target.files[0]" class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700" accept=".pdf,.jpg,.jpeg,.png" />
                                    </div>
                                    <div class="field-col">
                                        <label class="field-label">Transfer Certificate</label>
                                        <div v-if="props.student.previous_school?.transfer_certificate" class="mb-1">
                                            <a :href="`/storage/${props.student.previous_school.transfer_certificate}`" target="_blank" class="text-sm text-indigo-600 underline">View current file</a>
                                        </div>
                                        <input type="file" @input="form.transfer_certificate = $event.target.files[0]" class="field-input file:mr-3 file:rounded file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-sm file:text-indigo-700" accept=".pdf,.jpg,.jpeg,.png" />
                                    </div>
                                </div>

                                <div v-else class="empty-state">
                                    <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.25">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 14l9-5-9-5-9 5 9 5zm0 0v7m-7-3.5l7 3.5 7-3.5" />
                                    </svg>
                                    <p class="empty-text">No previous school record.</p>
                                    <p class="empty-sub">Enable the toggle above to enter transfer details.</p>
                                </div>
                            </section>

                            <div class="submit-notice">
                                <svg viewBox="0 0 20 20" fill="currentColor" class="submit-notice-icon">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                                        clip-rule="evenodd" />
                                </svg>
                                <div>
                                    <p class="submit-notice-title">Ready to submit</p>
                                    <p class="submit-notice-body">Review all information before saving. You can click
                                        any completed step in
                                        the sidebar to go back and edit.</p>
                                </div>
                            </div>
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
{{ form.processing ? 'Updating...' : 'Update Student' }}                            </button>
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

/* ════════════════════════════════════════
   LAYOUT
════════════════════════════════════════ */
.layout-single {
    max-width: 960px;
}

/* ════════════════════════════════════════
   SIDEBAR
════════════════════════════════════════ */


/* ════════════════════════════════════════
   FORM PANEL
════════════════════════════════════════ */
.form-main {
    background: #ffffff;
    border: 1px solid #dde3ec;
    border-radius: 0.875rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
    display: flex;
    flex-direction: column;
    min-height: 620px;
}

/* ════════════════════════════════════════
   TOP PROGRESS BAR
════════════════════════════════════════ */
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

.ps-completed {
    cursor: pointer;
}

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

.ps-completed .ps-dot svg {
    width: 0.85rem;
    height: 0.85rem;
}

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

.ps-active .ps-label {
    color: #3b5bdb;
}

.ps-completed .ps-label {
    color: #475569;
}

.ps-pending .ps-label {
    color: #94a3b8;
}

.ps-connector {
    flex: 1;
    padding: 0 0.375rem;
    padding-bottom: 1.2rem;
    /* offset for label height */
}

.ps-connector-line {
    height: 2px;
    border-radius: 2px;
    transition: background 0.3s;
}

.ps-line-done {
    background: #3b5bdb;
}

.ps-line-pending {
    background: #e2e8f0;
}

/* thin fill bar — absolute progress indicator */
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

/* ════════════════════════════════════════
   FORM STEP HEADER
════════════════════════════════════════ */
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

/* ════════════════════════════════════════
   FORM BODY
════════════════════════════════════════ */
.form-body {
    flex: 1;
}

.form-sections {
    padding: 1.5rem 1.75rem;
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.form-section {
    display: flex;
    flex-direction: column;
}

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

.section-note {
    font-size: 0.72rem;
    font-weight: 400;
    color: #94a3b8;
    text-transform: none;
    letter-spacing: 0;
}

/* ════════════════════════════════════════
   FIELD GRID
════════════════════════════════════════ */
.field-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    column-gap: 1.25rem;
    row-gap: 1.125rem;
}

.field-grid-3 {
    grid-template-columns: repeat(3, 1fr);
}

.field-col {
    display: flex;
    flex-direction: column;
}

.field-full {
    grid-column: 1 / -1;
}

.mt-4 {
    margin-top: 1rem;
}

.mt-5 {
    margin-top: 1.25rem;
}

/* ════════════════════════════════════════
   LABELS
════════════════════════════════════════ */
.field-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 0.375rem;
    letter-spacing: 0.01em;
}

.field-label.req::after {
    content: ' *';
    color: #ef4444;
}

/* ════════════════════════════════════════
   INPUTS  (higher opacity / contrast)
════════════════════════════════════════ */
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

.field-input::placeholder {
    color: #8896a7;
}

.field-input:hover:not(:disabled):not(.field-readonly) {
    border-color: #7c8fa6;
    background: #ffffff;
}

.field-input:focus {
    border-color: #3b5bdb;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(59, 91, 219, 0.13);
}

.field-textarea {
    max-width: 100%;
    resize: none;
}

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

.field-err-border:focus {
    box-shadow: 0 0 0 3px rgba(229, 62, 62, 0.12) !important;
}

/* ════════════════════════════════════════
   ERROR TEXT
════════════════════════════════════════ */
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

.field-err::before {
    content: '↑';
    font-size: 0.68rem;
}

/* ════════════════════════════════════════
   SELECT
════════════════════════════════════════ */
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

/* ════════════════════════════════════════
   CHECKBOX
════════════════════════════════════════ */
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

/* ════════════════════════════════════════
   TOGGLE
════════════════════════════════════════ */
.toggle-field {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.125rem;
    border: 1.5px solid #dde3ec;
    border-radius: 0.625rem;
    background: #f8fafc;
}

.toggle-title {
    font-size: 0.875rem;
    font-weight: 600;
    color: #1e293b;
}

.toggle-desc {
    font-size: 0.78rem;
    color: #64748b;
    margin-top: 0.15rem;
}

.toggle-btn {
    position: relative;
    width: 2.75rem;
    height: 1.5rem;
    border-radius: 9999px;
    border: none;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 0.2s;
    padding: 0;
}

.toggle-on {
    background: #3b5bdb;
}

.toggle-off {
    background: #c8d0db;
}

.toggle-thumb {
    position: absolute;
    top: 3px;
    width: 1.125rem;
    height: 1.125rem;
    background: #ffffff;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.22);
    transition: left 0.2s;
}

.thumb-on {
    left: calc(100% - 1.125rem - 3px);
}

.thumb-off {
    left: 3px;
}

/* ════════════════════════════════════════
   EMPTY STATE
════════════════════════════════════════ */
.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem 1rem;
    text-align: center;
}

.empty-icon {
    width: 2.5rem;
    height: 2.5rem;
    color: #c8d0db;
    margin-bottom: 0.75rem;
}

.empty-text {
    font-size: 0.875rem;
    font-weight: 500;
    color: #64748b;
}

.empty-sub {
    font-size: 0.78rem;
    color: #94a3b8;
    margin-top: 0.25rem;
}

/* ════════════════════════════════════════
   SUBMIT NOTICE
════════════════════════════════════════ */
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

/* ════════════════════════════════════════
   FOOTER
════════════════════════════════════════ */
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

.btn-secondary svg {
    width: 1rem;
    height: 1rem;
}

.btn-secondary:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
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

.btn-ghost-sm:hover {
    background: #f1f5f9;
    color: #374151;
}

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

.btn-primary svg {
    width: 1rem;
    height: 1rem;
}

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

.btn-save svg {
    width: 1rem;
    height: 1rem;
}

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

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
</style>