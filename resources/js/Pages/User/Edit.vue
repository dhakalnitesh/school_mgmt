<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
    user: Object,
    roles: Array,
})

const form = useForm({
    name: props.user.name,
    username: props.user.username,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    roles: props.user.roles?.map(r => r.id) || [],
})

const submitForm = () => {
    form.put(route('users.update', props.user.id))
}

const toggleRole = (roleId) => {
    const index = form.roles.indexOf(roleId)
    if (index > -1) {
        form.roles.splice(index, 1)
    } else {
        form.roles.push(roleId)
    }
}
</script>

<template>
    <Head title="Edit User" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Edit User</h1>
                    <p class="text-sm text-slate-500">Update user information and roles</p>
                </div>
            </div>

            <!-- Form Card -->
            <form @submit.prevent="submitForm" class="rounded-xl border bg-white p-6">
                <div class="space-y-6">

    <!-- Name & Username -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <!-- Full Name -->
        <div>
            <label class="block text-sm font-semibold text-slate-800">Full Name</label>
            <input
                v-model="form.name"
                type="text"
                placeholder="Enter full name"
                class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                :class="{ 'border-red-500': form.errors.name }"
            />
            <span v-if="form.errors.name" class="mt-1 text-xs text-red-600">
                {{ form.errors.name }}
            </span>
        </div>

        <!-- Username -->
         <div>
            <label class="block text-sm font-semibold text-slate-800">Email</label>
            <input
                v-model="form.email"
                type="email"
                placeholder="Enter email"
                class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                :class="{ 'border-red-500': form.errors.email }"
            />
            <span v-if="form.errors.email" class="mt-1 text-xs text-red-600">
                {{ form.errors.email }}
            </span>
        </div>
    </div>

    <!-- Email & Password -->
    <!-- <div class="grid grid-cols-1 gap-6 md:grid-cols-2"> -->
        <!-- Email -->
        <!-- <div>
            <label class="block text-sm font-semibold text-slate-800">Email</label>
            <input
                v-model="form.email"
                type="email"
                placeholder="Enter email"
                class="mt-2 w-full rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                :class="{ 'border-red-500': form.errors.email }"
            />
            <span v-if="form.errors.email" class="mt-1 text-xs text-red-600">
                {{ form.errors.email }}
            </span>
        </div> -->

        <!-- New Password -->

    <!-- </div> -->


    <!-- Roles -->
    <div>
        <label class="mb-3 block text-sm font-semibold text-slate-800">
            Roles
        </label>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            <div
                v-for="role in props.roles"
                :key="role.id"
                class="flex items-center gap-2"
            >
                <input
                    :id="'role_' + role.id"
                    type="checkbox"
                    :checked="form.roles.includes(role.id)"
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    @change="toggleRole(role.id)"
                />
                <label
                    :for="'role_' + role.id"
                    class="text-sm text-slate-700"
                >
                    {{ role.name }}
                </label>
            </div>
        </div>

        <span v-if="form.errors.roles" class="mt-2 text-xs text-red-600">
            {{ form.errors.roles }}
        </span>
    </div>

    <!-- Actions -->
    <div class="flex items-center justify-between border-t pt-6">
        <Link
            :href="route('users.index')"
            class="rounded-lg border border-slate-300 px-6 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
        >
            Cancel
        </Link>

        <button
            type="submit"
            :disabled="form.processing"
            class="rounded-lg bg-indigo-600 px-6 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
        >
            {{ form.processing ? 'Updating...' : 'Update User' }}
        </button>
    </div>

</div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
