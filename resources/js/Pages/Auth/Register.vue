<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Create account" />

        <div class="mx-auto w-full max-w-sm">
            <div class="mb-4">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-600">Get started</p>
                <h2 class="mt-1.5 text-xl font-semibold text-slate-900">Create your account</h2>
                <p class="mt-1 text-sm text-slate-600">Register to manage your school's academics, students, fees, and more.</p>
            </div>

            <form class="space-y-3" @submit.prevent="submit">
                <div>
                    <InputLabel for="name" value="Full name" />
                    <TextInput
                        id="name"
                        type="text"
                        class="mt-2 block w-full"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Enter your full name"
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="email" value="Email address" />
                    <TextInput
                        id="email"
                        type="email"
                        class="mt-2 block w-full"
                        v-model="form.email"
                        required
                        autocomplete="username"
                        placeholder="name@example.com"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <InputLabel for="password" value="Password" />

                    <div class="relative mt-2">
                        <TextInput
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            class="block w-full pr-10"
                            v-model="form.password"
                            required
                            autocomplete="new-password"
                            placeholder="Create a strong password"
                        />
                        <button
                            type="button"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            @click="showPassword = !showPassword"
                        >
                            <i :class="showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
                        </button>
                    </div>

                    <InputError class="mt-2" :message="form.errors.password" />
                </div>

                <div>
                    <InputLabel for="password_confirmation" value="Confirm password" />

                    <div class="relative mt-2">
                        <TextInput
                            id="password_confirmation"
                            :type="showConfirmPassword ? 'text' : 'password'"
                            class="block w-full pr-10"
                            v-model="form.password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="Re-enter your password"
                        />
                        <button
                            type="button"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            @click="showConfirmPassword = !showConfirmPassword"
                        >
                            <i :class="showConfirmPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
                        </button>
                    </div>

                    <InputError class="mt-2" :message="form.errors.password_confirmation" />
                </div>

                <PrimaryButton
                    class="w-full justify-center rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-2.5 text-sm font-semibold shadow-lg shadow-indigo-600/20 transition hover:from-indigo-700 hover:to-violet-700"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Create account
                </PrimaryButton>

                <div class="text-center text-sm text-slate-600">
                    Already registered?
                    <Link :href="route('login')" class="ml-1 font-semibold text-indigo-600 hover:text-indigo-700">
                        Sign in instead
                    </Link>
                </div>
            </form>
        </div>
    </GuestLayout>
</template>

