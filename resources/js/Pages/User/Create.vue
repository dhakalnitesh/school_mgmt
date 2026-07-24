<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps({
    roles: Array,
})

const form = useForm({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    roles: [],
})

const submitForm = () => {
    form.post(route('users.store'))
}

const toggleRole = (roleId) => {
    const index = form.roles.indexOf(roleId)
    if (index > -1) {
        form.roles.splice(index, 1)
    } else {
        form.roles.push(roleId)
    }
}
const showPassword = ref(false)
const showConfirmPassword = ref(false)
</script>

<template>
    <Head title="Create User" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">Create User</h1>
                    <p class="text-sm text-slate-500">Add a new user account</p>
                </div>
            </div>

            <!-- Form Card -->
            <form @submit.prevent="submitForm" class="rounded-xl border bg-white p-6">
                <div class="space-y-6">
                    <!-- Full Name -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Full Name -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-800">
                                Full Name
                            </label>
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

                        <!-- Email -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-800">
                                Email
                            </label>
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

                                       <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Password -->
                        <div>
    <label class="block text-sm font-semibold text-slate-800">
        Password
    </label>

    <div class="relative mt-2">
        <input
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="Enter password"
            class="block w-full rounded-lg border border-slate-300 px-4 py-2 pr-10 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
            :class="{ 'border-red-500': form.errors.password }"
        />

        <button
            type="button"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
            @click="showPassword = !showPassword"
        >
            <i :class="showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
        </button>
    </div>

    <span v-if="form.errors.password" class="mt-1 text-xs text-red-600">
        {{ form.errors.password }}
    </span>
</div>

                        <!-- Confirm Password -->
                       <div>
    <label class="block text-sm font-semibold text-slate-800">
        Confirm Password
    </label>

    <div class="relative mt-2">
        <input
            v-model="form.password_confirmation"
            :type="showConfirmPassword ? 'text' : 'password'"
            placeholder="Confirm password"
            class="block w-full rounded-lg border border-slate-300 px-4 py-2 pr-10 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
        />

        <button
            type="button"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
            @click="showConfirmPassword = !showConfirmPassword"
        >
            <i :class="showConfirmPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
        </button>
    </div>
</div>
</div>

                    <!-- Roles -->
                    <div>
                        <label class="mb-3 block text-sm font-semibold text-slate-800">Roles</label>
                        <div class="space-y-2">
                            <div v-for="role in props.roles" :key="role.id" class="flex items-center gap-3">
                                <input
                                    :id="'role_' + role.id"
                                    type="checkbox"
                                    :checked="form.roles.includes(role.id)"
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    @change="toggleRole(role.id)"
                                />
                                <label :for="'role_' + role.id" class="text-sm text-slate-700">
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
                            {{ form.processing ? 'Creating...' : 'Create User' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
