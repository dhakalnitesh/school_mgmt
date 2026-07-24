<template>
    <!-- Mobile Close Button -->
    <button
        v-if="isMobile"
        @click="$emit('close')"
        class="lg:hidden flex size-8 items-center justify-center rounded-lg bg-gray-100 text-gray-600 transition-colors m-4"
    >
        <i class="fas fa-times"></i>
    </button>

    <nav class="flex-1 overflow-y-auto overflow-x-hidden">
        <ul :class="['space-y-1', collapsed && !isMobile ? 'px-2.5 py-4' : 'px-5 py-4']">
            <!-- Divider -->
            <li class="text-xs font-semibold text-gray-400 uppercase px-2 pt-2 pb-1 select-none">Menu</li>

            <!-- Dashboard (direct link) -->
            <li>
                <a
                    href="/dashboard"
                    :class="menuClass('/dashboard')"
                    :title="collapsed ? 'Dashboard' : undefined"
                    @click="onLinkClick"
                >
                    <i class="fas fa-home icon"></i>
                    <span v-if="!collapsed" class="text-sm">Dashboard</span>
                </a>
            </li>

            <!-- Dynamic Modules -->
            <li
                v-for="mod in visibleModules"
                :key="mod.module"
                class="select-none"
            >
                <!-- Parent -->
                <div
                    @click="toggleMenu(mod.module)"
                    :class="menuTitleClass(mod.module)"
                    :title="collapsed ? mod.module : undefined"
                >
                    <div class="flex items-center gap-2.5">
                        <i :class="['fas', mod.icon || 'fa-folder', 'icon']"></i>
                        <span v-if="!collapsed" class="text-sm">{{ mod.module }}</span>
                    </div>

                    <i
                        v-if="!collapsed"
                        :class="activeMenu === mod.module ? 'fas fa-chevron-up' : 'fas fa-chevron-down'"
                        class="text-xs text-gray-500"
                    ></i>
                </div>

                <!-- Submenu: flat items -->
                <transition name="slide">
                    <ul
                        v-if="mod.items && activeMenu === mod.module && !collapsed"
                        class="submenu"
                    >
                        <li
                            v-for="item in mod.items"
                            :key="item.route"
                        >
                            <a
                                :href="item.route"
                                :class="submenuClass(item.route)"
                                @click="onLinkClick"
                            >
                                <i class="fas fa-angle-right submenu-icon"></i>
                                <span>{{ item.name }}</span>
                            </a>
                        </li>
                    </ul>
                </transition>

                <!-- Submenu: nested children -->
                <transition name="slide">
                    <ul
                        v-if="mod.children && activeMenu === mod.module && !collapsed"
                        class="submenu space-y-0.5"
                    >
                        <li v-for="child in mod.children" :key="child.name || child.route">
                            <!-- Direct link child -->
                            <a
                                v-if="child.route"
                                :href="child.route"
                                :class="submenuClass(child.route)"
                                @click="onLinkClick"
                            >
                                <i class="fas fa-angle-right submenu-icon"></i>
                                <span>{{ child.name }}</span>
                            </a>

                            <!-- Expandable child with sub-items -->
                            <template v-if="child.items">
                                <div
                                    @click.stop="toggleChild(child.name)"
                                    :class="childTitleClass(child)"
                                >
                                    <div class="flex items-center gap-2">
                                        <i :class="['fas', child.icon || 'fa-folder', 'submenu-icon']"></i>
                                        <span class="text-sm">{{ child.name }}</span>
                                    </div>
                                    <i
                                        :class="expandedChild === child.name ? 'fas fa-chevron-up' : 'fas fa-chevron-down'"
                                        class="text-xs text-gray-400"
                                    ></i>
                                </div>
                                <transition name="slide">
                                    <ul v-if="expandedChild === child.name" class="submenu-child">
                                        <li v-for="item in child.items" :key="item.route">
                                            <a
                                                :href="item.route"
                                                :class="subChildClass(item.route)"
                                                @click="onLinkClick"
                                            >
                                                <i class="fas fa-angle-right submenu-icon"></i>
                                                <span>{{ item.name }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </transition>
                            </template>
                        </li>
                    </ul>
                </transition>
            </li>
        </ul>
    </nav>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
    collapsed: Boolean,
    isMobile: Boolean,
})

const emit = defineEmits(['toggle', 'close'])

const page = usePage()

const currentRoute = computed(() => {
    const url = page.url || (typeof window !== 'undefined' ? window.location.pathname : '/')
    return url.split('?')[0]
})

const onLinkClick = () => {
    if (props.isMobile) emit('close')
}

/* ── Navigation Config ── */
const modules = [
    {
        module: 'Academic',
        icon: 'fa-graduation-cap',
        items: [
            { name: 'Academic Year', icon: 'fa-calendar-days', route: '/academicYear' },
            { name: 'Classes', icon: 'fa-chalkboard', route: '/grades' },
            { name: 'Sections', icon: 'fa-layer-group', route: '/sections' },
            { name: 'Subjects', icon: 'fa-book', route: '/subjects' },
            { name: 'Assign Marks', icon: 'fa-clipboard-list', route: '/grade/subject/marks' },
        ],
    },
    {
        module: 'Students',
        icon: 'fa-user-graduate',
        items: [
            { name: 'Admission', icon: 'fa-user-graduate', route: '/students' },
            { name: 'Student Types', icon: 'fa-tags', route: '/student-types' },
            { name: 'Categories', icon: 'fa-layer-group', route: '/student-categories' },
        ],
    },
    {
        module: 'Staff',
        icon: 'fa-users',
        children: [
            {
                name: 'Teachers',
                icon: 'fa-chalkboard-teacher',
                items: [
                    { name: 'All Teachers', route: '/teachers' },
                    { name: 'Assign Subject', route: '/teacher-subject-assignment' },
                    { name: 'Class Teacher', route: '/class-teacher-assignment' },
                ],
            },
            { name: 'Employees', icon: 'fa-users', route: '/employees' },
        ],
    },
    {
        module: 'Transport',
        icon: 'fa-bus',
        items: [
            { name: 'Vehicles', icon: 'fa-bus', route: '/vehicles' },
            { name: 'Routes', icon: 'fa-route', route: '/transportation/routes' },
            { name: 'Station', icon: 'fa-route', route: '/transportation/stations' },
        ],
    },
    {
        module: 'Fee Setup',
        icon: 'fa-sack-dollar',
        items: [
            { name: 'Fee Types', route: '/fee/types' },
            { name: 'Fee Services', route: '/fee/services' },
            { name: 'Fee Plans', route: '/fee/plans' },
            { name: 'Service Enrollments', route: '/fee/service-enrollments' },
            { name: 'Fee Structure', route: '/fee/structures' },
            { name: 'Discounts', route: '/fee/discounts' },
            { name: 'Fee Assignment', route: '/fee/assignments' },
        ],
    },
    {
        module: 'Billing',
        icon: 'fa-hand-holding-dollar',
        items: [
            { name: 'Student Billing', route: '/billing/invoices' },
        ],
    },
    {
        module: 'Exams',
        icon: 'fa-file-pen',
        items: [
            { name: 'Exam Schedule', icon: 'fa-calendar-alt', route: '/exams/schedules' },
            { name: 'Marks Entry', icon: 'fa-pencil', route: '/exams/marks' },
            { name: 'Results', icon: 'fa-scroll', route: '/exams/results' },
            { name: 'Grade Boundaries', icon: 'fa-chart-simple', route: '/exams/grade-boundaries' },
        ],
    },
    {
        module: 'Attendance and Payroll',
        icon: 'fa-users',
        children: [
            {
                name: 'Holidays',
                icon: 'fa-chalkboard-teacher',
                items: [
                    { name: 'Holiday List', icon: 'fa-calendar', route: '/holidays' },
                ],

            },
            {
                name: 'Leave Management',
                icon: 'fa-chalkboard-teacher',
                items: [
                    { name: 'Leave Types', icon: 'fa-tag', route: '/leave/types' },
                    { name: 'Leave Requests', icon: 'fa-file-lines', route: '/leave/requests' },
                ],
            },
            {
                name: 'Attendance',
                icon: 'fa-chalkboard-teacher',
                items: [
                    { name: 'Student Attendance', icon: 'fa-user-graduate', route: '/attendance/students' },
                    { name: 'Teacher Attendance', icon: 'fa-chalkboard-teacher', route: '/attendance/teachers' },
                ],

            },

        ],
    },
    {
        module: 'Settings',
        icon: 'fa-gear',
        items: [
            // { name: 'Profile', icon: 'fa-user', route: '/profile' },
            { name: 'Roles & Permissions', icon: 'fa-user-shield', route: '/roles' },
            { name: 'Users', icon: 'fa-users', route: '/users' },
        ],
    },
]

const visibleModules = computed(() => modules)

/* ── Active module (auto-open for current route) ── */
const activeMenu = ref(null)
const expandedChild = ref(null)

function isModuleActive(mod) {
    if (mod.items) {
        return mod.items.some(i => currentRoute.value.startsWith(i.route))
    }
    if (mod.children) {
        return mod.children.some(child => {
            if (child.route) return currentRoute.value.startsWith(child.route)
            if (child.items) return child.items.some(i => currentRoute.value.startsWith(i.route))
            return false
        })
    }
    return false
}

function findActiveChild(mod) {
    if (!mod.children) return null
    return mod.children.find(child => {
        if (child.route) return currentRoute.value.startsWith(child.route)
        if (child.items) return child.items.some(i => currentRoute.value.startsWith(i.route))
        return false
    })
}

watch(
    currentRoute,
    () => {
        const match = modules.find(mod => isModuleActive(mod))
        activeMenu.value = match ? match.module : null

        if (match?.children) {
            const activeChild = findActiveChild(match)
            expandedChild.value = activeChild && activeChild.items ? activeChild.name : null
        } else {
            expandedChild.value = null
        }
    },
    { immediate: true }
)

const toggleMenu = (moduleName) => {
    if (props.collapsed && !props.isMobile) {
        emit('toggle')
        setTimeout(() => toggleMenu(moduleName), 250)
        return
    }
    activeMenu.value = activeMenu.value === moduleName ? null : moduleName
}

const toggleChild = (name) => {
    expandedChild.value = expandedChild.value === name ? null : name
}

/* ── CSS Classes ── */
const menuClass = (path) => [
    'menu-link flex items-center gap-2.5 px-2.5 py-2 rounded-lg transition-all duration-200',
    currentRoute.value.startsWith(path) ? 'bg-blue-50 text-blue-600 font-medium' : 'text-gray-700 hover:bg-gray-50',
]

const menuTitleClass = (moduleName) => {
    const mod = modules.find(m => m.module === moduleName)
    const active = mod ? isModuleActive(mod) : false
    return [
        'menu-title flex justify-between items-center px-2.5 py-2 rounded-lg cursor-pointer transition-all duration-200',
        active ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-50',
    ]
}

const submenuClass = (path) => [
    'flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-sm transition-all duration-200',
    currentRoute.value.startsWith(path) ? 'text-blue-600 bg-blue-50 font-medium' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900',
]

const childTitleClass = (child) => [
    'flex justify-between items-center px-2.5 py-1.5 rounded-lg cursor-pointer transition-all duration-200 text-sm',
    isChildActive(child) ? 'text-blue-600 bg-blue-50 font-medium' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900',
]

const subChildClass = (path) => [
    'flex items-center gap-2 px-2.5 py-1 rounded-lg text-sm transition-all duration-200',
    currentRoute.value.startsWith(path) ? 'text-blue-600 bg-blue-50 font-medium' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800',
]

function isChildActive(child) {
    if (!child.items) return false
    return child.items.some(i => currentRoute.value.startsWith(i.route))
}
</script>

<style scoped>
.icon { width: 16px; font-size: 14px; text-align: center; flex-shrink: 0; }
.submenu-icon { width: 12px; font-size: 11px; text-align: center; flex-shrink: 0; }
nav { display: flex; flex-direction: column; height: 100%; }
ul { list-style: none; margin: 0; padding: 0; }
.submenu { margin-left: 1.5rem; margin-top: 0.25rem; margin-bottom: 0.25rem; }
.submenu-child { margin-left: 1.25rem; margin-top: 0.125rem; margin-bottom: 0.125rem; }
.menu-link:hover,
.menu-title:hover { transform: translateX(2px); }
.slide-enter-active,
.slide-leave-active { transition: all 0.25s ease; }
.slide-enter-from,
.slide-leave-to { opacity: 0; transform: translateY(-8px); max-height: 0; }
</style>
