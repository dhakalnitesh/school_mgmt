<script setup>
import { Head, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed } from 'vue'

import CreateModal from './CreateModal.vue'
import EditModal from './EditModal.vue'

const props = defineProps({ gradeBoundaries: Array })

const showCreate = ref(false)
const showEdit = ref(false)
const selected = ref(null)
const search = ref('')
const deleting = ref(null)

const filtered = computed(() => {
    if (!search.value) return props.gradeBoundaries
    const q = search.value.toLowerCase()
    return props.gradeBoundaries.filter(item =>
        item.grade_letter?.toLowerCase().includes(q)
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
    router.delete(route('exam.grade-boundaries.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => { deleting.value = null },
    })
}
</script>

<template>
    <Head title="Grade Boundaries" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Grade Boundaries</h1>
                    <p class="text-sm text-slate-500">Configure grading scale for exam results</p>
                </div>
                <button @click="openCreate"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                    + New Grade
                </button>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="relative w-full">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input v-model="search" type="text" placeholder="Search by grade letter..."
                        class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500" />
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-right">Min %</th>
                                <th class="px-4 py-3 text-right">Max %</th>
                                <th class="px-4 py-3 text-right">Grade Point</th>
                                <th class="px-4 py-3 text-center">Passing</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in filtered" :key="item.id" class="border-t hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ item.grade_letter }}</td>
                                <td class="px-4 py-3 text-right">{{ item.min_percentage }}%</td>
                                <td class="px-4 py-3 text-right">{{ item.max_percentage }}%</td>
                                <td class="px-4 py-3 text-right font-medium">{{ Number(item.grade_point).toFixed(2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span v-if="item.is_passing" class="rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">Yes</span>
                                    <span v-else class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-600">No</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="item.is_active ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'">
                                        {{ item.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openEdit(item)"
                                            class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-300" title="Edit">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>
                                        <button @click="confirmDelete(item)"
                                            class="rounded-lg border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-100" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filtered.length === 0">
                                <td colspan="7" class="py-10 text-center text-slate-500">No grade boundaries found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <transition name="fade">
            <div v-if="deleting" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="cancelDelete">
                <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Delete Grade Boundary</h3>
                    <p class="mt-2 text-sm text-slate-500">Delete grade <strong>{{ deleting.grade_letter }}</strong>? This cannot be undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button @click="cancelDelete" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</button>
                        <button @click="executeDelete" class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">Delete</button>
                    </div>
                </div>
            </div>
        </transition>

        <CreateModal :show="showCreate" @close="showCreate = false" @success="showCreate = false" />
        <EditModal :show="showEdit" :grade-boundary="selected" @close="showEdit = false" @success="showEdit = false" />
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
