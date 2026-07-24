<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed } from 'vue'

import CreateGradeModal from './CreateModal.vue'
import EditGradeModal from './EditModal.vue'

const props = defineProps({
    grades: Array,
    subjects: Array,
    sections: Array,
    academicYears: Array,
})

const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)
const search = ref('')
const deleting = ref(null)

const filtered = computed(() => {
    if (!search.value) return props.grades
    const q = search.value.toLowerCase()
    return props.grades.filter(item =>
        item.name?.toLowerCase().includes(q) ||
        item.code?.toLowerCase().includes(q)
    )
})

const openCreate = () => { showCreate.value = true }

const openEdit = (item) => {
    selected.value = item
    showEdit.value = true
}

const confirmDelete = (item) => { deleting.value = item }

const cancelDelete = () => { deleting.value = null }

const executeDelete = () => {
    if (!deleting.value) return
    router.delete(route('grades.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null },
    })
}
</script>

<template>
    <Head title="Classes" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Classes</h1>
                    <p class="text-sm text-slate-500">Manage grades and class levels</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    + New Class
                </button>
            </div>

            <!-- Search -->
            <div class="rounded-xl border bg-white p-4">
                <div class="relative w-full">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input v-model="search" type="text" placeholder="Search by name or code..."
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
                                <!-- <th class="px-4 py-3 text-left">Subjects</th> -->
                                <th class="px-4 py-3 text-left">Sections</th>
                                <th class="px-4 py-3 text-left">Academic Years</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in filtered" :key="item.id"
                                class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500">{{ String(index + 1).padStart(2, '0') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ item.name }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ item.code }}</span>
                                </td>
                                <!-- <td class="px-4 py-3 text-slate-600">{{ item.subjects?.length || '-' }}</td> -->
                                <td class="px-4 py-3 text-slate-600">
                                    <template v-if="item.sections?.length">
                                        <span v-for="(s, i) in item.sections" :key="s.id">
                                            {{ s.name }}<em v-if="i < item.sections.length - 1">, </em>
                                        </span>
                                    </template>
                                    <span v-else>-</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    <template v-if="item.academic_years?.length">
                                        <span v-for="(y, i) in item.academic_years" :key="y.id">
                                            {{ y.name }}<em v-if="i < item.academic_years.length - 1">, </em>
                                        </span>
                                    </template>
                                    <span v-else>-</span>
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
                                <td colspan="7" class="py-10 text-center text-slate-500">No classes found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Delete Modal -->
        <transition name="fade">
            <div v-if="deleting" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="cancelDelete">
                <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Delete Class</h3>
                    <p class="mt-2 text-sm text-slate-500">Delete <strong>{{ deleting.name }}</strong>? This cannot be undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button @click="cancelDelete" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                        <button @click="executeDelete" class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Delete</button>
                    </div>
                </div>
            </div>
        </transition>

        <CreateGradeModal :show="showCreate" :subjects="subjects" :sections="sections" :academic-years="academicYears" @close="showCreate = false" />
        <EditGradeModal :show="showEdit" :grade="selected" :subjects="subjects" :sections="sections" :academic-years="academicYears" @close="showEdit = false" />
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
