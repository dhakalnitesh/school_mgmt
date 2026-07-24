<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

import { Bar, Doughnut } from 'vue-chartjs'
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
    ArcElement,
} from 'chart.js'

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend, ArcElement)

const props = defineProps({
    stats: { type: Object, required: true },
    auth: { type: Object, default: () => ({ user: null }) },
})

const bsMonths = ['Baisakh', 'Jestha', 'Ashad', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra']

const collectionChartData = computed(() => {
    const trend = props.stats.monthlyCollectionTrend ?? []
    return {
        labels: trend.map(t => `${bsMonths[t.month - 1] ?? ''} ${t.year}`),
        datasets: [{
            label: 'Collection',
            backgroundColor: '#4f46e5',
            borderRadius: 6,
            data: trend.map(t => t.total),
        }],
    }
})

const collectionChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: ctx => 'Rs. ' + Number(ctx.raw).toLocaleString('en-IN'),
            },
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                callback: val => 'Rs. ' + Number(val).toLocaleString('en-IN'),
            },
        },
    },
}

const gradeChartData = computed(() => {
    const dist = props.stats.gradeDistribution ?? []
    const colors = ['#4f46e5', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#6366f1', '#84cc16']
    return {
        labels: dist.map(d => d.grade_name),
        datasets: [{
            data: dist.map(d => d.count),
            backgroundColor: colors.slice(0, dist.length),
            borderWidth: 0,
        }],
    }
})

const gradeChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: { padding: 16, usePointStyle: true },
        },
    },
}

const paymentChartData = computed(() => {
    const dist = props.stats.paymentMethodDistribution ?? []
    const colors = { cash: '#10b981', bank: '#4f46e5', online: '#f59e0b' }
    return {
        labels: dist.map(d => d.method.charAt(0).toUpperCase() + d.method.slice(1)),
        datasets: [{
            data: dist.map(d => d.total),
            backgroundColor: dist.map(d => colors[d.method] || '#6b7280'),
            borderWidth: 0,
        }],
    }
})

const studentPct = computed(() => props.stats.studentAttendance?.percentage ?? 0)
const staffPct = computed(() => props.stats.staffAttendance?.percentage ?? 0)

const paymentChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: { padding: 16, usePointStyle: true },
        },
        tooltip: {
            callbacks: {
                label: ctx => 'Rs. ' + Number(ctx.raw).toLocaleString('en-IN'),
            },
        },
    },
}
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <!-- Attendance Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Student Attendance</p>
                        <p class="mt-1.5 text-2xl font-bold" :class="studentPct >= 90 ? 'text-emerald-600' : studentPct >= 75 ? 'text-amber-600' : 'text-red-600'">
                            {{ studentPct }}%
                        </p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                        <i class="fas fa-user-check text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">
                    <span class="font-medium">{{ stats.studentAttendance.present }}</span> present of <span class="font-medium">{{ stats.studentAttendance.total }}</span>
                    <template v-if="stats.studentAttendance.absent > 0">
                        · <span class="text-red-500 font-medium">{{ stats.studentAttendance.absent }}</span> absent
                    </template>
                </p>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Staff Attendance</p>
                        <p class="mt-1.5 text-2xl font-bold" :class="staffPct >= 90 ? 'text-emerald-600' : staffPct >= 75 ? 'text-amber-600' : 'text-red-600'">
                            {{ staffPct }}%
                        </p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                        <i class="fas fa-chalkboard-user text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">
                    <span class="font-medium">{{ stats.staffAttendance.present }}</span> present of <span class="font-medium">{{ stats.staffAttendance.total }}</span>
                    <template v-if="stats.staffAttendance.absent > 0">
                        · <span class="text-red-500 font-medium">{{ stats.staffAttendance.absent }}</span> absent
                    </template>
                </p>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Late Today</p>
                        <p class="mt-1.5 text-2xl font-bold text-amber-600">{{ stats.studentAttendance.late + stats.staffAttendance.late }}</p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <i class="fas fa-clock text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">
                    <span class="font-medium">{{ stats.studentAttendance.late }}</span> students ·
                    <span class="font-medium">{{ stats.staffAttendance.late }}</span> staff
                </p>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">On Leave Today</p>
                        <p class="mt-1.5 text-2xl font-bold text-blue-600">{{ stats.studentAttendance.leave + stats.staffAttendance.leave }}</p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                        <i class="fas fa-calendar-check text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">
                    <span class="font-medium">{{ stats.studentAttendance.leave }}</span> students ·
                    <span class="font-medium">{{ stats.staffAttendance.leave }}</span> staff
                </p>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Total Students</p>
                        <p class="mt-1.5 text-2xl font-bold text-gray-900">{{ stats.totalStudents }}</p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                        <i class="fas fa-user-graduate text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">
                    <span class="font-medium text-indigo-600">{{ stats.activeStudents }}</span> active this year
                </p>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Total Staff</p>
                        <p class="mt-1.5 text-2xl font-bold text-gray-900">{{ stats.totalStaff }}</p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fas fa-users text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">
                    <span class="font-medium text-emerald-600">{{ stats.teachingStaff }}</span> teaching ·
                    <span class="font-medium text-emerald-600">{{ stats.nonTeachingStaff }}</span> non-teaching
                </p>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Total Collected</p>
                        <p class="mt-1.5 text-2xl font-bold text-gray-900">Rs. {{ Number(stats.totalCollection).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <i class="fas fa-hand-holding-dollar text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">All-time fee collection</p>
            </div>

            <div class="rounded-xl bg-white p-4 shadow-sm border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-400">Outstanding</p>
                        <p class="mt-1.5 text-2xl font-bold text-red-600">Rs. {{ Number(stats.totalOutstanding).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</p>
                    </div>
                    <div class="flex size-10 items-center justify-center rounded-lg bg-red-50 text-red-600">
                        <i class="fas fa-clock text-lg"></i>
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-400">Pending fee dues</p>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid gap-6 lg:grid-cols-3 mb-6">
            <div class="lg:col-span-2 rounded-xl bg-white p-5 shadow-sm border border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-bar text-indigo-500"></i>
                    Monthly Collection Trend
                </h3>
                <div v-if="stats.monthlyCollectionTrend?.length" class="h-64">
                    <Bar :data="collectionChartData" :options="collectionChartOptions" />
                </div>
                <div v-else class="flex h-64 items-center justify-center text-sm text-gray-400">
                    No collection data yet
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 shadow-sm border border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-pie text-emerald-500"></i>
                    Students by Grade
                </h3>
                <div v-if="stats.gradeDistribution?.length" class="h-64">
                    <Doughnut :data="gradeChartData" :options="gradeChartOptions" />
                </div>
                <div v-else class="flex h-64 items-center justify-center text-sm text-gray-400">
                    No grade data yet
                </div>
            </div>
        </div>

        <!-- Bottom Row -->
        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Payment Methods -->
            <div class="rounded-xl bg-white p-5 shadow-sm border border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-credit-card text-amber-500"></i>
                    Payment Methods
                </h3>
                <div v-if="stats.paymentMethodDistribution?.length" class="h-48">
                    <Doughnut :data="paymentChartData" :options="paymentChartOptions" />
                </div>
                <div v-else class="flex h-48 items-center justify-center text-sm text-gray-400">
                    No payments yet
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="rounded-xl bg-white p-5 shadow-sm border border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-receipt text-indigo-500"></i>
                    Recent Transactions
                </h3>
                <div v-if="stats.recentTransactions?.length" class="space-y-3">
                    <div v-for="txn in stats.recentTransactions" :key="txn.receipt_no"
                        class="flex items-center justify-between border-b border-gray-50 pb-2 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ txn.student_name }}</p>
                            <p class="text-xs text-gray-400">{{ txn.receipt_no }} · {{ txn.payment_date_bs }}</p>
                        </div>
                        <span class="text-sm font-semibold text-emerald-600 whitespace-nowrap ml-2">
                            Rs. {{ Number(txn.amount).toLocaleString('en-IN') }}
                        </span>
                    </div>
                </div>
                <div v-else class="flex h-32 items-center justify-center text-sm text-gray-400">
                    No recent transactions
                </div>
                <Link href="/billing/invoices" class="mt-3 inline-block text-xs font-medium text-indigo-600 hover:text-indigo-800">
                    View all billing →
                </Link>
            </div>

            <!-- Quick Stats + Upcoming Events -->
            <div class="space-y-4">
                <div class="rounded-xl bg-white p-5 shadow-sm border border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                        <i class="fas fa-bolt text-yellow-500"></i>
                        Quick Stats
                    </h3>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-gray-50 p-3 text-center">
                            <p class="text-lg font-bold text-gray-800">{{ stats.vehicles }}</p>
                            <p class="text-xs text-gray-500">Vehicles</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-center">
                            <p class="text-lg font-bold text-gray-800">{{ stats.transportRoutes }}</p>
                            <p class="text-xs text-gray-500">Routes</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-center">
                            <p class="text-lg font-bold text-gray-800">{{ stats.transportStations }}</p>
                            <p class="text-xs text-gray-500">Stations</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-center">
                            <p class="text-lg font-bold text-gray-800">{{ stats.examSchedules }}</p>
                            <p class="text-xs text-gray-500">Exams</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-center">
                            <p class="text-lg font-bold text-gray-800">{{ stats.pendingLeaves }}</p>
                            <p class="text-xs text-gray-500">Pending Leaves</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-center">
                            <p class="text-lg font-bold text-gray-800">{{ stats.holidays }}</p>
                            <p class="text-xs text-gray-500">Holidays</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl bg-white p-5 shadow-sm border border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                        <i class="fas fa-calendar-day text-blue-500"></i>
                        Upcoming Events
                    </h3>
                    <div v-if="stats.upcomingEvents?.length" class="space-y-2">
                        <div v-for="ev in stats.upcomingEvents" :key="ev.title + ev.date"
                            class="flex items-center gap-3">
                            <span class="flex size-2 shrink-0 rounded-full"
                                :class="ev.type === 'public' ? 'bg-red-400' : 'bg-amber-400'"></span>
                            <span class="text-sm text-gray-700">{{ ev.title }}</span>
                            <span class="ml-auto text-xs text-gray-400 whitespace-nowrap">{{ ev.date }}</span>
                        </div>
                    </div>
                    <div v-else class="text-sm text-gray-400">
                        No upcoming events
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
