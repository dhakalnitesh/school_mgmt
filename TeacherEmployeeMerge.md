# Teacher & Employee Merge

## Status
✅ **Completed** — fully merged into single `staff` table.

## Rationale for Future Implementation
- Single `staff` table eliminates need for UNION queries on cross-cutting concerns (payroll, reports, ID cards)
- One set of migrations, models, controllers, Vue pages instead of two
- Future feature velocity improves (add a field once, not twice)

## Approach
- Single `staff` table with `type` discriminator (`teaching` | `non_teaching`)
- Teacher-only fields (current address, education, license) become nullable on `staff`
- Employee-only field (`department`) becomes nullable on `staff`
- TeacherSubjectAssignment + ClassTeacher FK `teacher_id` → `staff_id`
- Vehicles FK `employee_id` → `staff_id`
- TeacherDocument + EmployeeDocument → `StaffDocument` with `staff_id`
- Keep `/teachers` and `/employees` route URLs for backward compat; controllers scope by `type`
- Use `migrate:fresh` to rebuild schema cleanly

## When to Implement
Before adding payroll, attendance, or any cross-cutting staff module.
