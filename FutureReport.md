# Future Report Roadmap

Complete list of all reports a typical Nepal school expects from the system, organized by module.

---

## 1. Student Reports

| Report | Description | Status |
|--------|-------------|--------|
| Student Profile / Database | Complete list with photo, parents, contact, address, blood group | ✅ Exists |
| Admission List | Students admitted in a date range, by grade | ✅ Exists |
| Class-wise Student List | Roll-number-sorted list per grade/section | ⬜ Needs |
| Student Transfer Certificate (TC) | Leaving certificate with full academic history | ⬜ Needs |
| Student ID Cards | Bulk printable ID cards | ⬜ Needs |
| Student Birthday List | Upcoming birthdays | ⬜ Needs |
| Alumni Records | Passed-out students with contact | ⬜ Needs |

## 2. Attendance Reports

| Report | Description | Priority |
|--------|-------------|----------|
| Daily Attendance Register | Per class: who was present/absent today | P0 |
| Monthly Attendance Summary | % per student, per class for the month | P0 |
| Class-wise Attendance % | Which classes have lowest attendance | P0 |
| Low Attendance Report | Students below 75% threshold | P1 |
| Chronic Absenteeism List | Students with 3+ consecutive absences | P1 |
| Staff Attendance Report | Daily/monthly staff attendance | P1 |
| Date-wise Attendance Trend | How attendance varies over days/months | P1 |
| Subject/Period-wise Attendance | Per subject attendance (advanced) | P2 |

## 3. Academic Reports

| Report | Description | Status |
|--------|-------------|--------|
| Academic Calendar | Year plan with holidays, events | ✅ Partially |
| Class/Section List | All sections per grade | ✅ Exists |
| Subject List per Grade | Subjects assigned to each grade | ✅ Exists |
| Student Grade/Section Change | Transfer history | ✅ Exists |

## 4. Examination Reports

| Report | Description | Status |
|--------|-------------|--------|
| Exam Schedule/Routine | Date, time, subject per exam | ✅ Exists |
| Marks Entry Sheets | Blank sheets for teachers to fill marks | ✅ Exists |
| Mark Sheet / Report Card | Per student: subject marks, grade, GPA, rank | ✅ Exists |
| Result Summary by Grade | Pass %, average GPA, rank list | ⬜ Needs |
| Subject-wise Performance | Avg marks per subject across sections | ⬜ Needs |
| Grade Distribution Chart | How many A, B, C, D, E per exam | ⬜ Needs |
| Class Rank List | Top students rank-wise | ⬜ Needs |
| Exam Comparison Report | Compare 1st term vs 2nd term results | ⬜ Needs |

## 5. Fee & Finance Reports

| Report | Description | Status |
|--------|-------------|--------|
| Fee Collection Summary | Daily/monthly/yearly total collected | ✅ Exists |
| Outstanding Dues Report | Who hasn't paid, how much due | ✅ Exists |
| Fee Receipt | Individual payment receipt | ✅ Exists |
| Collection Register | All collections in date range | ✅ Exists |
| Day-wise Collection | Cash flow per day | ⬜ Needs |
| Defaulter List | Students with overdue fees | ⬜ Needs |
| Fee Concession/Scholarship Report | Discounts given, by student | ✅ Partial |
| Transport Fee Report | Collected vs due for transport | ✅ Partial |
| Daily Cash Summary | Cash/Bank/Online breakup per day | ⬜ Needs |
| Month-wise Collection Trend | Visual chart (already on dashboard) | ✅ Exists |

## 6. Staff / HR Reports

| Report | Description | Status |
|--------|-------------|--------|
| Staff List | All teachers/employees | ✅ Exists |
| Staff by Department | Teaching vs non-teaching | ✅ Exists |
| Teacher Subject Assignment | Which teacher teaches which subject/section | ✅ Exists |
| Class Teacher List | Who is class teacher of which section | ✅ Exists |
| Staff Attendance | Daily/monthly | ⬜ Needs |
| Leave Statement | Leave taken, balance remaining | ✅ Partial |
| Payroll / Salary Slip | Monthly salary record | ⬜ Needs |

## 7. Transport Reports

| Report | Description | Status |
|--------|-------------|--------|
| Route List | All routes with stations | ✅ Exists |
| Vehicle List | All vehicles with driver/conductor | ✅ Exists |
| Student Transport List | Which student uses which route/station | ✅ Partial |
| Transport Fee Collection | Collected vs due per route | ✅ Partial |

## 8. Dashboard KPIs

| KPI | Description | Status |
|-----|-------------|--------|
| Today's Attendance % | School-wide attendance for today | ⬜ Missing |
| Monthly Attendance Trend | Line chart of daily attendance % | ⬜ Missing |
| Total Students / Active | Enrollment count | ✅ Exists |
| Staff Count | Teaching / Non-teaching | ✅ Exists |
| Fee Collected | Total collection this month/year | ✅ Exists |
| Outstanding Dues | Total unpaid | ✅ Exists |
| Collection Trend | Monthly bar/line chart | ✅ Exists |
| Grade Distribution | Students per grade (doughnut) | ✅ Exists |
| Payment Method Split | Cash vs Bank vs Online | ✅ Exists |
| Recent Transactions | Latest 10 receipts | ✅ Exists |
| Upcoming Holidays | Next 5 events | ✅ Exists |
| Pending Leaves | Leave requests awaiting approval | ✅ Exists |
| Transport Quick Stats | Vehicles, routes, stations | ✅ Exists |
| Low Attendance Classes | Classes with below-threshold % | ⬜ Missing |
| Exam Schedule Count | Upcoming/pending exams | ✅ Exists |

---

## Recommended Build Order

### Phase 1 (P0 — Launch Blockers)
1. Attendance module — daily student attendance (marking + monthly summary)
2. Dashboard attendance KPIs — today's %, monthly trend, low attendance classes

### Phase 2 (P1 — School Expectations)
3. Class list + ID cards
4. Exam summary reports (pass %, grade distribution)
5. Defaulter list + Day-wise cash summary

### Phase 3 (P2 — Advanced)
6. TC generation, alumni records
7. Staff attendance
8. Payroll
9. Subject/period-wise attendance
