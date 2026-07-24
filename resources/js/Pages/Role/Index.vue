<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'

const props = defineProps({
    roles: Object,
    filters: Object,
})

const search = ref(props.filters?.search || '')
const loading = ref(false)
const deleting = ref(null)

const canCreate = true
const canEdit = true
const canDelete = true

function applyFilters() {
    loading.value = true
    router.get(route('roles.index'), {
        search: search.value,
    }, {
        preserveState: true,
        replace: true,
        onFinish: () => (loading.value = false),
    })
}

function resetFilters() {
    search.value = ''
    loading.value = true
    router.get(route('roles.index'), {
        search: '',
    }, {
        preserveState: true,
        replace: true,
        onFinish: () => (loading.value = false),
    })
}

function goToPage(url) {
    if (!url) return
    loading.value = true
    router.visit(url, {
        preserveState: true,
        onFinish: () => (loading.value = false),
    })
}

function confirmDelete(role) {
    deleting.value = role
}

function cancelDelete() {
    deleting.value = null
}

function deleteRole() {
    if (!deleting.value) return
    router.delete(route('roles.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null
        },
    })
}
</script>

<template>
    <Head title="Roles" />

    <AuthenticatedLayout>
        <div class="relative space-y-6">
            <div v-if="loading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/60">
                <div class="rounded-lg border bg-white px-4 py-2 text-sm text-slate-600 shadow-sm">
                    Loading...
                </div>
            </div>

            <!-- Header -->
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Roles</h1>
                    <p class="text-sm text-slate-500">Manage user roles and permissions</p>
                </div>

                <Link
                    v-if="canCreate"
                    :href="route('roles.create')"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    <i class="fa-solid fa-plus text-xs"></i>
                    Add Role
                </Link>
            </div>

            <!-- Filters -->
            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                    <div class="md:col-span-8">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search role name..."
                                class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-indigo-500"
                                @keyup.enter="applyFilters"
                            />
                        </div>
                    </div>

                    <div class="flex items-end gap-2 md:col-span-4">
                        <button
                            type="button"
                            class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                            @click="applyFilters"
                        >
                            Search
                        </button>
                        <button
                            type="button"
                            class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="border-b bg-slate-50 px-4 py-3">
                    <p class="text-sm font-medium text-slate-700">
                        Total Roles: {{ props.roles.total || 0 }}
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">S.N</th>
                                <th class="px-4 py-3 text-left font-semibold">Role Name</th>
                                <th class="px-4 py-3 text-left font-semibold">Permissions</th>
                                <th class="px-4 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="(role, index) in props.roles.data"
                                :key="role.id"
                                class="border-t hover:bg-slate-50"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{ String(index + 1 + ((props.roles.current_page - 1) * props.roles.per_page)) }}
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ role.name }}</td>
                                <td class="px-4 py-3">
                                    <div v-if="role.permissions && role.permissions.length" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="permission in role.permissions"
                                            :key="permission.id"
                                            class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700"
                                        >
                                            {{ permission.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-slate-400">No permissions</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <Link
                                            v-if="canEdit"
                                            :href="route('roles.edit', role.id)"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-100"
                                            title="Edit"
                                        >
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </Link>
                                        <button
                                            v-if="canDelete"
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 text-red-600 hover:bg-red-50"
                                            title="Delete"
                                            @click="confirmDelete(role)"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="props.roles.data.length === 0">
                                <td colspan="4" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center gap-3">
                                        <i class="fa-solid fa-shield text-3xl text-slate-300"></i>
                                        <p class="text-slate-500">No roles found</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="props.roles.links && props.roles.links.length > 1" class="border-t bg-slate-50 px-4 py-3">
                    <nav class="flex items-center justify-center gap-1">
                        <template v-for="link in props.roles.links" :key="link.label">
                            <a
                                v-if="!link.url"
                                class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-500"
                            >
                                {{ link.label }}
                            </a>
                            <button
                                v-else
                                type="button"
                                :class="[
                                    'rounded border px-3 py-1.5 text-sm font-medium transition',
                                    link.active
                                        ? 'border-indigo-600 bg-indigo-600 text-white'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'
                                ]"
                                @click="goToPage(link.url)"
                                v-html="link.label"
                            ></button>
                        </template>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div v-if="deleting" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow-xl">
                <h3 class="mb-2 text-lg font-semibold text-slate-900">Delete Role</h3>
                <p class="mb-6 text-sm text-slate-600">
                    Are you sure you want to delete the role <strong>{{ deleting.name }}</strong>? This action cannot be undone.
                </p>
                <div class="flex gap-3">
                    <button
                        type="button"
                        class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        @click="cancelDelete"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        class="flex-1 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                        @click="deleteRole"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
