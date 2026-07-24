<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'

const props = defineProps({
    users: Object,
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

    router.get(route('users.index'), {
        search: search.value,
    }, {
        preserveState: true,
        replace: true,
        onFinish: () => (loading.value = false),
    })
}

function resetFilters() {
    search.value = ''
    applyFilters()
}

function goToPage(url) {
    if (!url) return

    loading.value = true
    router.visit(url, {
        preserveState: true,
        onFinish: () => (loading.value = false),
    })
}

function confirmDelete(user) {
    deleting.value = user
}

function cancelDelete() {
    deleting.value = null
}

function deleteUser() {
    if (!deleting.value) return

    router.delete(route('users.destroy', deleting.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleting.value = null
        },
    })
}
</script>

<template>
    <Head title="Users" />

    <AuthenticatedLayout>
        <div class="relative space-y-6">
            <div v-if="loading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/60">
                <div class="rounded-lg border bg-white px-4 py-2 text-sm text-slate-600 shadow-sm">
                    Loading...
                </div>
            </div>

            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Users</h1>
                    <p class="text-sm text-slate-500">Manage login accounts and assigned roles</p>
                </div>

                <Link
                    v-if="canCreate"
                    :href="route('users.create')"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    <i class="fa-solid fa-plus text-xs"></i>
                    Add User
                </Link>
            </div>

            <div class="rounded-xl border bg-white p-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                    <div class="md:col-span-8">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Search</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search name, username, or email..."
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

            <div class="overflow-hidden rounded-xl border bg-white">
                <div class="border-b bg-slate-50 px-4 py-3">
                    <p class="text-sm font-medium text-slate-700">
                        Total Users: {{ props.users.total || 0 }}
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">S.N</th>
                                <th class="px-4 py-3 text-left font-semibold">User</th>
                                <th class="px-4 py-3 text-left font-semibold">Email</th>
                                <th class="px-4 py-3 text-left font-semibold">Roles</th>
                                <th class="px-4 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="(user, index) in props.users.data"
                                :key="user.id"
                                class="border-t hover:bg-slate-50"
                            >
                                <td class="px-4 py-3 text-slate-500">
                                    {{ String(index + 1 + ((props.users.current_page - 1) * props.users.per_page))}}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <!-- <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-semibold text-indigo-700">
                                            {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                                        </div> -->
                                        <div>
                                            <div class="font-medium text-slate-800">{{ user.name }}</div>
                                            <!-- <div class="text-xs text-slate-400">ID: {{ user.id }}</div> -->
                                        </div>
                                    </div>
                                </td>
                                <!-- <td class="px-4 py-3 text-slate-700">{{ user.username }}</td> -->
                                <td class="px-4 py-3 text-slate-600">{{ user.email }}</td>
                                <td class="px-4 py-3">
                                    <div v-if="user.roles && user.roles.length" class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="role in user.roles"
                                            :key="role.id"
                                            class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700"
                                        >
                                            {{ role.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-slate-400">No role</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <Link
                                            v-if="canEdit"
                                            :href="route('users.edit', user.id)"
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
                                            @click="confirmDelete(user)"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="props.users.data.length === 0">
                                <td colspan="6" class="px-4 py-12 text-center text-slate-500">
                                    No users found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="props.users.links && props.users.links.length > 0" class="border-t px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-slate-500">
                            Showing {{ props.users.from || 0 }} to {{ props.users.to || 0 }} of {{ props.users.total || 0 }}
                        </p>

                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="link in props.users.links"
                                :key="link.label"
                                type="button"
                                class="min-w-9 rounded-lg border px-3 py-1.5 text-sm"
                                :class="[
                                    link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 text-slate-600 hover:bg-slate-50',
                                    !link.url ? 'cursor-not-allowed opacity-50' : ''
                                ]"
                                :disabled="!link.url"
                                @click="goToPage(link.url)"
                                v-html="link.label"
                            ></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <transition name="fade">
            <div
                v-if="deleting"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
                @click.self="cancelDelete"
            >
                <div class="mx-4 w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-semibold text-slate-800">Delete User</h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Delete <strong>{{ deleting.name }}</strong>? This action cannot be undone.
                    </p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                            @click="cancelDelete"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                            @click="deleteUser"
                        >
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
