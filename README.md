# School Management System

A full-featured School Management System built for private and government schools in Nepal.

## Tech Stack

- **Backend:** Laravel 12 (PHP 8.2+)
- **Frontend:** Vue 3 (Composition API, `<script setup>`) + Inertia.js v2 SPA
- **CSS:** Tailwind CSS 3 + `@tailwindcss/forms`
- **Icons:** Font Awesome Free 7
- **Date Conversion:** `anuzpandey/laravel-nepali-date` (AD ↔ BS)
- **JS Routes:** Ziggy (`tightenco/ziggy`)
- **Auth:** Laravel Breeze (Inertia stack)
- **RBAC:** Spatie `laravel-permission` v6 (fully wired on all routes)
- **Build:** Vite 7 + `laravel-vite-plugin`

## Quick Start

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## Build Command

```bash
npm run build
```

## Test Command

```bash
php artisan test
```

## Modules

- Student Management (Admission, Types, Categories)
- Staff Management (Teachers & Employees, merged)
- Academic Setup (Years, Grades, Sections, Subjects, Marks)
- Examination (Schedules, Marks Entry, Results, Report Card, Grade Boundaries)
- Transportation (Vehicles, Routes, Stations)
- Fee Management (Types, Structures, Discounts, Assignments)
- Billing (Collections, Receipts, Advances, Per-month Due Items)

## Architecture

See `DeveloperManual.md` for full developer documentation, `ExaminationModule.md` for exam architecture, and `BillingConcept.md` for billing design.

## Database Migrations

**63 user migrations** + Spatie RBAC migrations (5 tables). All tables documented in `DeveloperManual.md`.
