<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed } from 'vue'

import CreateSubjectModal from './CreateModal.vue'
import EditSubjectModal from './EditModal.vue'

const props = defineProps({
    subjects: Object,
    grades: Array,
    subjectTypes: Array,
    academicYears: Array,
})

const academicYearsForSubject = (item) => {
    if (!item.grades?.length) return '-'
    const names = new Set()
    item.grades.forEach(g => {
        ;(g.academic_years || []).forEach(y => names.add(y.name))
    })
    return [...names].join(', ')
}

const search = ref('')
const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)
const deleting = ref(null)

const filtered = computed(() => {
    const data = props.subjects?.data || []
    if (!search.value) return data
    const q = search.value.toLowerCase()
    return data.filter(item =>
        item.name?.toLowerCase().includes(q) ||
        item.code?.toLowerCase().includes(q) ||
        item.subject_type?.name?.toLowerCase().includes(q)
    )
})

const openCreate = () => { showCreate.value = true }

const openEdit = (item) => {
    selected.value = item
    showEdit.value = true
}

const refreshData = () => {
    router.reload({ only: ['subjects'], preserveScroll: true })
}

const confirmDelete = (item) => { deleting.value = item }

const cancelDelete = () => { deleting.value = null }

const executeDelete = () => {
    if (!deleting.value) return
    router.delete(route('subjects.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null },
    })
}

const goToPage = (url) => {
    if (!url) return
    router.visit(url, { preserveScroll: true, only: ['subjects'] })
}
</script>

<template>
    <Head title="Subjects" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Subjects</h1>
                    <p class="text-sm text-slate-500">Manage school subjects and course offerings</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    + New Subject
                </button>
            </div>

            <!-- Search -->
            <div class="rounded-xl border bg-white p-4">
                <div class="relative w-full">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input v-model="search" type="text" placeholder="Search by name, code or type..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500" />
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">S.N</th>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Code</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-left">Academic Year</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in filtered" :key="item.id"
                                class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500">{{ String(((subjects?.current_page || 1) - 1) * (subjects?.per_page || 10) + index + 1).padStart(2, '0') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ item.name }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-sm text-sm">{{ item.code }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span v-if="item.subject_type"
                                        class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        {{ item.subject_type.name }}
                                    </span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    <template v-if="item.grades?.length">
                                        <span v-for="(g, i) in item.grades" :key="g.id">
                                            {{ g.name }}<em v-if="i < item.grades.length - 1">, </em>
                                        </span>
                                    </template>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ academicYearsForSubject(item) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(item)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300"
                                            title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button @click="confirmDelete(item)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100"
                                            title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filtered.length === 0">
                                <td colspan="7" class="py-10 text-center text-slate-500">No subjects found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="subjects?.last_page > 1"
                    class="flex flex-col gap-4 border-t px-6 py-4 md:flex-row md:items-center md:justify-between">
                    <div class="text-sm text-gray-600">
                        Showing
                        <span class="font-medium">{{ subjects.from || 0 }}</span>
                        to
                        <span class="font-medium">{{ subjects.to || 0 }}</span>
                        of
                        <span class="font-medium">{{ subjects.total }}</span>
                        results
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-for="link in subjects.links" :key="link.label">
                            <button v-if="link.url" @click="goToPage(link.url)" v-html="link.label"
                                class="rounded-lg border px-3 py-2 text-sm transition" :class="link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                                    " />
                            <span v-else v-html="link.label"
                                class="rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-400" />
                        </template>
                    </div>
                </div>

            </div>

        </div>

        <!-- Delete Modal -->
        <transition name="fade">
            <div v-if="deleting" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="cancelDelete">
                <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Delete Subject</h3>
                    <p class="mt-2 text-sm text-slate-500">Delete <strong>{{ deleting.name }}</strong>? This cannot be undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button @click="cancelDelete" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                        <button @click="executeDelete" class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Delete</button>
                    </div>
                </div>
            </div>
        </transition>

        <CreateSubjectModal :show="showCreate" :grades="grades" :subject-types="subjectTypes" :academic-years="academicYears"
            @close="showCreate = false" @success="refreshData" />
        <EditSubjectModal :show="showEdit" :subject="selected" :grades="grades" :subject-types="subjectTypes" :academic-years="academicYears"
            @close="showEdit = false" @success="refreshData" />
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
