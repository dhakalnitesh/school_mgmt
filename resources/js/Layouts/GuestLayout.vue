<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import ApplicationLogo from '@/Components/ApplicationLogo.vue'

const activeSlide = ref(0)

const guestSlides = [
    {
        eyebrow: 'School Management System',
        titleTop: 'Welcome to',
        titleBottom: 'SchoolHub',
        description: 'Manage admissions, attendance, billing, examinations and reports from one modern dashboard.',
        icon: null,
    },
    {
        eyebrow: 'Student Management',
        titleTop: 'Manage every',
        titleBottom: 'student profile',
        description: 'Keep student records, guardian details, documents, enrollment history and academic information organized.',
        icon: '🎓',
    },
    {
        eyebrow: 'Class & Attendance',
        titleTop: 'Track classes',
        titleBottom: 'and attendance',
        description: 'Handle sections, routines and daily attendance with clear records for teachers and administrators.',
        icon: '📚',
    },
    {
        eyebrow: 'Fee Collection',
        titleTop: 'Collect fees',
        titleBottom: 'without confusion',
        description: 'Create bills, apply discounts, record payments and keep receipts easy to find for every student.',
        icon: '💰',
    },
    {
        eyebrow: 'Reports & Analytics',
        titleTop: 'Understand your',
        titleBottom: 'school data',
        description: 'Review admissions, attendance, billing and exam summaries through simple, useful dashboard insights.',
        icon: '📊',
    },
]

const currentSlide = computed(() => guestSlides[activeSlide.value])

let slideTimer

onMounted(() => {
    slideTimer = setInterval(() => {
        activeSlide.value = (activeSlide.value + 1) % guestSlides.length
    }, 3500)
})

onBeforeUnmount(() => {
    clearInterval(slideTimer)
})
</script>

<template>
    <div
        class="min-h-screen bg-[radial-gradient(circle_at_top_left,_rgba(79,70,229,0.18),_transparent_35%),linear-gradient(135deg,_#eef2ff_0%,_#f8fafc_45%,_#ecfeff_100%)] px-4 py-6">

        <div class="mx-auto flex min-h-[calc(100vh-3rem)] max-w-4xl items-center justify-center">

            <div
                class="overflow-hidden rounded-3xl border border-white/70 bg-white/90 shadow-2xl backdrop-blur-xl">

                <div class="grid lg:grid-cols-[0.85fr_1.15fr]">

                    <!-- ================= LEFT SIDE ================= -->

                    <div
                        class="relative hidden overflow-hidden bg-gradient-to-br from-indigo-700 via-violet-700 to-cyan-600 p-6 text-white lg:flex lg:flex-col">

                        <div
                            class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(255,255,255,0.15),_transparent_35%)]">
                        </div>

                        <div
                            class="absolute -right-12 -top-12 h-28 w-28 rounded-full border-[10px] border-white/20">
                        </div>

                        <div
                            class="absolute -bottom-14 left-12 h-32 w-32 rounded-full bg-white/10 blur-2xl">
                        </div>

                        <transition
                            mode="out-in"
                            enter-active-class="transition duration-500 ease-out"
                            enter-from-class="opacity-0 translate-y-5"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition duration-300 ease-in"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 -translate-y-4">

                            <div
                                :key="currentSlide.eyebrow"
                                class="relative z-10 flex min-h-[360px] flex-col">

                                <Link
                                    :href="route('dashboard')"
                                    class="inline-flex w-fit items-center gap-2 rounded-full bg-white/15 px-3 py-2">

                                    <ApplicationLogo
                                        class="h-7 w-7 fill-current text-white" />

                                    <span
                                        class="text-xs font-bold uppercase tracking-widest">

                                        SchoolHub

                                    </span>

                                </Link>

                                <div
                                    class="flex flex-1 flex-col items-center justify-center text-center">

                                    <div
                                        class="mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-white/15 shadow-2xl shadow-indigo-950/20 ring-1 ring-white/25">

                                        <span
                                            v-if="currentSlide.icon"
                                            class="text-4xl leading-none">

                                            {{ currentSlide.icon }}

                                        </span>

                                        <ApplicationLogo
                                            v-else
                                            class="h-12 w-12 fill-current text-white" />

                                    </div>

                                    <p
                                        class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-100">

                                        {{ currentSlide.eyebrow }}

                                    </p>

                                    <h1
                                        class="mt-3 text-2xl font-bold leading-tight">

                                        {{ currentSlide.titleTop }}
                                        <br>

                                        {{ currentSlide.titleBottom }}

                                    </h1>

                                    <p
                                        class="mt-4 max-w-xs text-sm leading-6 text-indigo-100">

                                        {{ currentSlide.description }}

                                    </p>

                                    <div class="mt-8 flex items-center gap-2">

                                        <button
                                            v-for="(slide, index) in guestSlides"
                                            :key="slide.eyebrow"
                                            type="button"
                                            :aria-label="`Show ${slide.eyebrow}`"
                                            class="h-2 rounded-full transition-all"
                                            :class="activeSlide === index ? 'w-8 bg-white' : 'w-2 bg-white/35'"
                                            @click="activeSlide = index">
                                        </button>

                                    </div>

                                </div>

                            </div>

                        </transition>

                    </div>

                    <!-- ================= RIGHT SIDE ================= -->

                    <div class="w-full p-5 sm:p-6 lg:p-7">

                        <!-- Mobile Logo -->

                        <div
                            class="mb-8 flex items-center justify-between lg:hidden">

                            <Link
                                :href="route('dashboard')"
                                class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-2">

                                <ApplicationLogo
                                    class="h-7 w-7 fill-current text-indigo-600" />

                                <span
                                    class="font-semibold text-indigo-600">

                                    SchoolHub

                                </span>

                            </Link>

                            <span
                                class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">

                                Secure

                            </span>

                        </div>

                        <!-- Login Page -->

                        <slot />

                    </div>

                </div>

            </div>

        </div>

    </div>
</template>
