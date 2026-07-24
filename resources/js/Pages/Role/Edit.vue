<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    role: Object,
    permissions: Object,
    rolePermissions: Array,
})

const form = useForm({
    name: props.role.name,
    permissions: props.rolePermissions || [],
})

const submitForm = () => {
    form.put(route('roles.update', props.role.id))
}
</script>

<template>
    <Head title="Edit Role" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Edit Role
                    </h1>
                    <p class="text-sm text-slate-500">
                        Update role information and permissions
                    </p>
                </div>
            </div>

            <!-- Form -->
            <form
                @submit.prevent="submitForm"
                class="rounded-xl border bg-white p-6"
            >
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">

                    <!-- Left Side -->
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-800">
                            Role Name
                        </label>

                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Enter role name"
                            class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            :class="{ 'border-red-500': form.errors.name }"
                        />

                        <span
                            v-if="form.errors.name"
                            class="mt-1 block text-xs text-red-600"
                        >
                            {{ form.errors.name }}
                        </span>
                    </div>

                    <!-- Right Side -->
                    <div>
                        <label class="mb-3 block text-sm font-semibold text-slate-800">
                            Permissions
                        </label>

                        <div class="grid grid-cols-3 gap-x-6 gap-y-3">

                            <template
                                v-for="(permissions, category) in props.permissions"
                                :key="category"
                            >
                                <template
                                    v-for="permission in permissions"
                                    :key="permission.id"
                                >
                                    <label
                                        class="flex items-center gap-2 whitespace-nowrap"
                                    >
                                        <input
                                            v-model="form.permissions"
                                            type="checkbox"
                                            :value="permission.id"
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        />

                                        <span class="text-sm text-slate-700">
                                            {{ permission.name }}
                                        </span>
                                    </label>
                                </template>
                            </template>

                        </div>

                        <span
                            v-if="form.errors.permissions"
                            class="mt-2 block text-xs text-red-600"
                        >
                            {{ form.errors.permissions }}
                        </span>
                    </div>

                </div>

                <!-- Buttons -->
                <div class="mt-8 flex justify-between border-t pt-6">
                    <Link
                        :href="route('roles.index')"
                        class="rounded-lg border border-slate-300 px-6 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-indigo-600 px-6 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Updating...' : 'Update Role' }}
                    </button>
                </div>

            </form>

        </div>
    </AuthenticatedLayout>
</template>
