# School Management System — User Manual

## Welcome

This system helps you manage your school's daily operations — student admissions, staff records, class scheduling, transportation, and fees — all from one place.

This guide is written for **non-technical users**. If you can use a website, you can use this system.

---

## Getting Started

### Logging In

1. Open the system in your web browser (Chrome or Firefox recommended).
2. You will see the **Login** screen.
3. Enter your **Email** and **Password** (provided by the school administration).
4. Click **Log In**.

> If you forget your password, click "Forgot your password?" and follow the email instructions.

### The Dashboard

After logging in, you land on the **Dashboard**. This is your home screen.

- **Sidebar** (left side): The main navigation menu. Click any section to open it.
- **Top Bar**: Shows the school name, your profile picture, and a logout button.
- **Main Area**: This is where your work happens.

> On phones or small screens, the sidebar hides automatically. Tap the hamburger icon (☰) in the top-left to open it.

### Quick Start Guide (First 5 Steps)

If you are setting up the system for the first time, follow these steps in order:

**Step 1: Set Up Academic Structure**
1. Go to **Academic → Academic Year** → create the current school year and mark it active.
2. Go to **Academic → Classes** → create all grade levels (e.g., Nursery to Class 10).
3. Go to **Academic → Sections** → create sections (A, B, C).
4. Go to **Academic → Subjects** → create all subjects (English, Math, Science, etc.).
5. Go to **Academic → Assign Marks** → set pass marks and full marks for each subject per grade.

**Step 2: Set Up Fee Structure**
1. Go to **Fee Setup → Fee Types** → create fee categories (Tuition, Exam Fee, Transport, etc.).
2. Go to **Fee Setup → Fee Structure** → set how much each fee type costs per grade.
3. Go to **Fee Setup → Discounts** → create discount rules (optional).

**Step 3: Add Staff**
1. Go to **Staff → Teachers → All Teachers** → add your teaching staff.
2. Go to **Staff → Employees** → add non-teaching staff.
3. Go to **Staff → Teachers → Assign Subject** → assign teachers to subjects.
4. Go to **Staff → Teachers → Class Teacher** → assign class teachers.

**Step 4: Set Up Transport (if applicable)**
1. Go to **Transport → Vehicles** → add school vehicles.
2. Go to **Transport → Routes** → create bus routes.
3. Go to **Transport → Station** → add stops with monthly fees.

**Step 5: Admit Students**
1. Go to **Students → Admission** → click "+ Add Student".
2. Fill in the student's details, parent info, and academic class.
3. The system automatically creates fee records for each student.
4. Go to **Billing → Student Billing** → start collecting fees.

---

## Modules (Sections of the System)

The menu on the left is organized into sections. Click a section name to expand it and see sub-options.

---

### 1. Academic Setup

This is where you define **what classes exist**, **what subjects are taught**, and **how marks are structured**.

#### Academic Year
- **What it is:** The school year (e.g., "2080/2081").
- **What you can do here:** Add, edit, or activate academic years.
- **How:** Click "+ New Academic Year", fill in the name and dates, save.
- **Tip:** Only one academic year can be active at a time. Set the current year as active.

#### Classes (Grades)
- **What it is:** Grade levels (1, 2, 3... 12) or Montessori/Nursery.
- **What you can do here:** Create classes, assign subjects to each class, and link sections.
- **How:** Click "Classes" → "+ New" → enter name (e.g., "Grade 1", "Nursery").
- **Linking to Academic Year:** After creating classes, you must link them to an academic year using the "Link to Year" option on the Classes page.

#### Sections
- **What it is:** Divisions within a class (Section A, B, C...).
- **What you can do here:** Create sections like A, B, C.
- **How:** Click "Sections" → "+ New Section" → enter name (e.g., "A").

#### Subjects
- **What it is:** Subjects taught (English, Math, Science, etc.).
- **What you can do here:** Add subjects and link them to subject types (Theory, Practical).
- **How:** Click "Subjects" → "+ New Subject" → fill in name and type.

#### Assign Marks
- **What it is:** Define how many marks each subject carries for each grade.
- **What you can do here:** Set full marks, pass marks, practical marks, credit hours per subject per grade and academic year.
- **How:**
  1. Click "Assign Marks".
  2. Select an **Academic Year** and **Grade**.
  3. Click "Proceed" to see the subject list for that grade.
  4. Enter marks for each subject and save.

---

### 2. Students

This section handles everything related to students.

#### Admission
- **What it is:** Register a new student into the school.
- **What you can do here:** Add new students, view the student list, edit details, or delete records.
- **How to add a student:**
  1. Click **"Admission"** .
  2. Click **"+ Add Student"** .
  3. Fill in the form in sections:
     - **Personal Info:** Name, gender, date of birth (Nepali/BS), photo, email
     - **Address (Permanent):** Province, district, municipality, ward number
     - **Address (Current):** If different from permanent, fill separately
     - **Academic Info:** Class (grade), section, academic year, roll number
     - **Parent Details:** Father's name, mother's name, guardian (if different), phone numbers, occupation
     - **Transport:** (Optional) Assign bus route and station for the student
     - **Previous School:** (Optional) If the student is transferring from another school
     - **Documents:** Upload photo, citizenship or birth certificate
  4. Click **"Save"** — the system auto-generates a **Student Code** and **Registration Number**.
- **Viewing students:** The student list shows a searchable, filterable table. Click any student's name to view their full details.
- **Editing:** Click the edit icon next to a student to update their information.

#### Student Types
- **What it is:** Categorize students by admission type (e.g., "New Admission", "Regular", "Transfer").
- **How:** Click "+ New Type" → enter name and code.

#### Student Categories
- **What it is:** Group students for fee discounts and reporting (e.g., "Scholarship", "Teacher Child", "Dalit", "Janajati").
- **How:** Click "+ New Category" → enter name and set active status.

> **Note:** The **Attendance** option in the sidebar is a placeholder and not yet available.

---

### 3. Staff (Teachers & Employees)

This section manages all school personnel.

#### Teachers

The Teachers section has three sub-options:

**All Teachers**
- **What it is:** A list of all teaching staff.
- **What you can do:** View the list, add new teachers, edit details, or delete.
- **How to add:** Click "All Teachers" → "+ Add Teacher" → fill in:
  - **Personal Info:** Name (Nepali/English), email, phone, gender, date of birth
  - **Address:** Permanent and current (province, district, municipality, ward)
  - **Employment Details:** Employee code, position, department, qualification, salary, joining date
  - **Documents:** Upload passport photo, citizenship (front & back), certificates
- **Status:** Teachers can be marked as Active or Inactive.

**Assign Subject**
- **What it is:** Assign which teacher teaches which subject in which class, section, and academic year.
- **How:**
  1. Click "Assign Subject".
  2. Select an **Academic Year**, **Grade**, and **Section**.
  3. Click "Apply" to load the subjects.
  4. For each subject, select a teacher from the dropdown.
  5. Enter schedule details (if applicable).
  6. Click "Save Assignments".

**Class Teacher**
- **What it is:** Assign which teacher is the class teacher for each class-section combination.
- **How:**
  1. Click "Class Teacher".
  2. Select an **Academic Year**, **Grade**, and **Section**.
  3. Click "Apply".
  4. Select a teacher from the dropdown.
  5. Click "Save".

#### Employees
- **What it is:** Non-teaching staff (accountants, drivers, cleaners, librarians, admin staff, etc.).
- **How to add:** Click "Employees" → "+ Add Employee". Same process as teachers but categorized as non-teaching staff.
- **What's different:** Employees don't appear in subject assignment or class teacher options.

---

### 4. Transport

Manage school vehicles, bus routes, and student transport assignments.

#### Vehicles
- **What it is:** School buses and other vehicles.
- **What you can do:** Add, edit, or delete vehicle records.
- **How:** Click "Vehicles" → "+ New Vehicle" → enter:
  - Vehicle number (e.g., "Ba 1 Kha 1234")
  - Vehicle type (Bus, Van, Microbus)
  - Seat capacity
  - Driver name and conductor name

#### Routes
- **What it is:** Bus routes with start and end points.
- **What you can do:** Add, edit, or delete routes.
- **How:** Click "Routes" → "+ New Route" → name the route (e.g., "Pokhara - Lakeside"), set start/end points, and assign a vehicle.
- **Tip:** Create your vehicles first, then assign them to routes.

#### Stations
- **What it is:** Bus stops along a route. Each station has a monthly fee.
- **What you can do:** Add, edit, or delete stations along each route.
- **How:** Click "Station" → "+ New Station" → select a route, enter:
  - Station name (e.g., "Mahendrapul", "Prithvi Chowk")
  - Arrival time and departure time
  - Pick-up time and drop-off time
  - **Monthly Fee** (this is what students at this station pay)

> **Important:** The monthly fee you set for each station is used to automatically generate transport fee assignments for students. If a station has no fee, students assigned to it won't get a transport fee.

---

### 5. Examination

This module manages the entire exam lifecycle — from creating exam schedules to entering marks and generating printable report cards.

#### How the Exam System Works (Simple Overview)

```
1. Create Exam Schedule (Admin sets up which exams, when, and for which grade)
         ↓
2. Enter Marks (Teachers enter student scores per subject)
         ↓
3. View Results (Class teacher / Admin sees computed grades)
         ↓
4. Print Marksheet (Printable report card with grades, GPA, remarks)
```

---

#### Exam Schedule

- **What it is:** A table linking an **Exam Type** (First Terminal, Second Terminal, Third Terminal, Final Term) to a **Grade** and **Academic Year**. Defines which subjects are tested, their full marks/pass marks, and exam dates.
- **How to create:**
  1. Go to **Exams → Exam Schedule**.
  2. Click **"+ Create Schedule"** .
  3. Select **Academic Year**, **Grade**, and **Exam Type** — subjects auto-load from the grade's subject configuration.
  4. For each subject, you can set:
     - **Exam Date** — when the subject is tested
     - **Full Marks (Theory / Practical)** — exam-specific (can differ from grade defaults)
     - **Pass Marks (Theory / Practical)**
  5. Click **"Save"** .
- **Publishing:** Once marks are entered and verified, toggle the **Published** switch. Results become visible only after publishing.
- **Editing:** You can edit a schedule freely — but once marks are entered for any student, editing is blocked (shows a lock icon) to protect data integrity.

#### Grade Boundaries

- **What it is:** The grading scale — defines which percentage ranges map to which letter grades (A+, A, B+, B, C+, C, D+, D, E) and their GPA values.
- **How to manage:**
  1. Go to **Exams → Grade Boundaries**.
  2. Click **"+ New Grade"** to add a boundary (grade letter, min percentage, max percentage, grade point, and whether it's passing).
  3. Edit or delete existing boundaries as needed.
  4. The **is_passing** flag determines whether a grade counts as pass or fail in the system.
- **Default boundaries** are pre-seeded when you set up the system.

#### Marks Entry

- **What it is:** The page where teachers enter student marks for each subject in an exam.
- **How to enter marks:**
  1. Go to **Exams → Marks Entry**.
  2. Select **Academic Year**, **Grade**, **Section**, **Subject**, and **Exam Schedule** using the dropdowns.
  3. Click **"Load Students"** — the student list for that section appears.
  4. Enter marks for each student:
     - **Theory Marks** — marks obtained in the theory exam
     - **Practical Marks** — marks obtained in the practical exam (if applicable)
     - **Absent** — check the box if the student was absent (marks are set to null, shows "AB" on report card)
  5. Click **"Save Marks"** . You can save multiple times — previously entered marks are pre-filled.
- **Validation rules:**
  - Marks cannot exceed the full marks for that subject.
  - Marks cannot be negative.
  - Zero marks are valid (means the student scored nothing but was present).
  - Absent overrides any entered marks.

#### Results

- **What it is:** View calculated results — grades, GPA, pass/fail status — for all students in an exam.
- **How to view:**
  1. Go to **Exams → Results**.
  2. Select **Academic Year**, **Grade**, **Section**, and **Exam Schedule**.
  3. Click **"Apply"** — the table shows all students with their computed grades.
  4. Click a student's name to view their full report card.
- **Features:**
  - **Pagination:** Results are paginated (50 per page) for performance with large classes.
  - **Student filter:** Search and select a specific student to see only their results.
  - **Pass/Fail colors:** Green badges for passing, red for failing, based on grade boundaries.
  - **Absent indicator:** Students marked absent show "AB" in the table.

#### Report Card / Marksheet (Print)

- **What it is:** A printable report card showing all subjects, grades, GPA, and teacher remarks.
- **How to print:**
  1. From the Results page, click a student's name.
  2. On the Report Card page, click **"Print Marksheet"** .
  3. The marksheet is pre-formatted for **A5 paper** — just confirm and print.
  4. Or click **"Print Marksheet"** from the Results listing for a quick print.
- **What the marksheet shows:**
  - School header with logo, name, address
  - Student info (name, code, roll no, section, academic year, exam name)
  - Subject table with: S.N., Subject Name, Credit Hours, Theory Grade, Practical Grade, GPA, Remarks
  - **Grade-only display:** Theory and Practical columns show letter grades (not marks). This makes the marksheet clean and professional.
  - **Remarks column:** Shows the final grade letter for passing subjects, "NG" for failing subjects, "AB" for absent.
  - **GPA section:** Shows overall Grade Point Average at the bottom. Displays "NG" if any subject has a failing grade.
  - **Teacher's Remarks:** An automatic motivational comment based on the student's overall grade (e.g., "Outstanding performance!" for A+, "You need to put in more effort..." for failing grades).
  - Signature area for Class Teacher and Principal.

#### NG (Not Gradeable) Logic

- If a student fails **any** component (theory marks below pass threshold OR practical marks below pass threshold), the subject's REMARKS shows **"NG"** instead of the grade letter.
- If **any** subject has NG, the overall GPA displays **"NG"** instead of a numeric value — because a proper GPA cannot be calculated when some subjects are not gradeable.
- This handles the case where a student scores well on practical but fails theory (or vice versa).

---

### 6. Fee Setup & Billing (Finance Module)

This is the most important section for managing money. The system handles everything from setting up fee types to collecting payments and managing receipts. It's split into two menu sections:

- **Fee Setup** — One-time configuration (fee types, pricing, discounts)
- **Billing** — Daily transaction work (creating invoices, printing receipts)

#### How the Fee System Works (Simple Overview)

Think of it as a 4-step pipeline:

```
1. Fee Types (What fees do we charge?)
         ↓
2. Fee Structure (How much per class?)
         ↓
3. Fee Assignment (What does each student owe?) ← Auto-generated!
         ↓
4. Student Billing (Recording payments + receipts)
```

---

#### Fee Types
- **What it is:** Categories of fees the school charges (Tuition, Transport, Exam Fee, Computer Fee, ECA Fees, Admission Fee, Annual Fee).
- **What you can set for each fee type:**
  - **Name & Code:** e.g., "Tuition Fee" with code "TUITION"
  - **Frequency:** Monthly, Yearly, One-Time, or Per Term
  - **Tax %:** If this fee type has tax (e.g., 13% VAT on transport), enter it here. Leave 0 for tax-exempt fees.
  - **Refundable:** Turn this ON if the fee can be refunded (e.g., security deposit). Leave OFF for non-refundable fees (e.g., admission fee).
  - **Fineable:** Turn this ON if late fees can be charged on this fee type (e.g., tuition). Turn OFF for fees that should never have late charges.
  - **Discountable:** Turn this OFF if discounts should never apply (e.g., exam fee, government levy). Most fees should have this ON.
  - **Active/Inactive:** Inactive fee types won't appear in dropdown menus.
- **How:** Click "Fee Types" → "+ New Fee Type" → fill details → Save.

#### Fee Structure
- **What it is:** How much each fee type costs for each grade in a given academic year.
- **How:**
  1. Click "Fee Structure".
  2. Click "+ New Structure".
  3. Select **Academic Year**, **Grade**, and **Fee Type**.
  4. Enter the **Amount**.
  5. Click "Save".
- **Tip:** You can add multiple fee types at once for the same grade and year.

#### Discounts
- **What it is:** Concessions on fees (percentage or flat amount off).
- **How:**
  1. Click "Discounts".
  2. Click "+ New Discount".
  3. Enter a name (e.g., "50% Scholarship", "25% Teacher Child").
  4. Choose type: **Percentage** (e.g., 50%) or **Flat Amount** (e.g., Rs. 1000).
  5. Enter the value.
  6. Link it to a **Student Category** or **Student Type** (who qualifies for this discount).
  7. Set it as Active and Save.
- **Important rule:** A student gets only the **best single discount** they qualify for. Discounts do NOT stack. The system picks by specificity: first tries matching both Category + Type, then Category only, then Type only. If multiple tie at the same level, the higher value wins.

#### Due List (Fee Assignments)
- **What it is:** A complete list of all fees owed by all students. This shows who has paid and who hasn't.
- **What you see:** Student name, fee type, original amount, discount, tax amount, final amount, paid amount, balance, and status.
- **How fees are generated:**
  - **Automatically:** When a new student is admitted, their fees are created automatically based on the fee structure you set up.
  - **Manually:** If you add a new fee type mid-year, click **"Reconcile"** to create missing fee records for existing students.
  - **Transport fees:** Auto-generated when a student is assigned to a transport station with a fee.
- **Status meanings:**
  - **Pending:** No payment yet
  - **Partial:** Some amount paid, but not full
  - **Paid:** Fully paid
  - **Waived:** Fee was waived by admin
  - **Overdue:** Past due date

#### Student Billing (Create Invoice)
- **What it is:** Record a payment from a parent or guardian. This creates an invoice/receipt for a specific billing period.
- **Key concept — Period-based billing:** Instead of collecting fees one month at a time, you can collect for a **range of months** in a single receipt. For example, a parent can pay tuition for Shrawan, Bhadra, and Asoj (3 months) together.
- **How:**  
    1. Click **"Billing → Student Billing"** .  
    2. Click **"New Invoice"** .  
    3. Select **Class**, **Section**, and **Student**.  
    4. Once a student is selected, the system shows their pending fee items:  
       - **Previous Due Months** — Any past months with unpaid fees appear first, each shown as a separate row with the month name and year (e.g., "Monthly Fee (Baisakh 2083)").  
       - **Current Period Months** — The months in the billing period you select.  
    5. Set the **Billing Period**:  
       - Enter **From Miti (BS)** — the start date (e.g., 2083-04-01)  
       - Enter **To Miti (BS)** — the end date (e.g., 2083-06-01)  
       - The system **automatically** calculates the fee amounts based on the number of months.  
       - Monthly fees are multiplied by the number of months in the period.  
    6. Review the previous due rows at the top of the table. Each unpaid month is shown with its remaining amount. You can **adjust the paid amount** for each row — for example, if a parent cannot pay the full previous due at once, enter a partial amount for that month.  
    7. Adjust the **paid amount** for current fee items if needed (partial payment is allowed).  
    8. Select **Payment Method**: Cash, Bank Transfer, or Online Payment.  
    9. Add any **remarks** if needed.  
    10. Click **"Submit Invoice"** .  
    11. A receipt is generated automatically — print it and give it to the parent.  

> **How previous due works:** The system checks every month of the current academic year. For each fee type, it calculates how much was paid and how much is still due per month. Unpaid months appear as editable rows in the billing form. The cashier can choose to collect the full amount or a partial payment — any remaining balance will show up again next time.

> **What happens if the parent overpays?** The excess amount is stored as an **advance balance** for that student. It will be automatically adjusted against future fees.

#### Invoice List (Collections History)
- **What it is:** A complete log of all invoices/payments received.
- **What you can see:** Invoice number, receipt number, student name, date (Nepali/BS), payment method, amount, who collected it.
- **How to use the date filter:**
  - Two fields at the bottom of the filter section: **From Date (BS)** and **To Date (BS)**
  - Click the calendar icon to pick Nepali dates, or type them in (format: YYYY-MM-DD, e.g., 2083-01-01)
  - After setting dates, click **Apply** (the button is right next to the To Date field)
  - Click **Reset** to clear all filters and show all invoices
  - The date filter searches by **payment date** — when the payment was actually received, not the billing period
- **How to view a receipt:** Click the **Print** button next to any invoice to open the full receipt with all details.
- **Show cancelled:** Check the "Show cancelled" box to include cancelled receipts in the list. By default, only active (non-cancelled) receipts are shown.

#### Viewing & Printing a Receipt
- **What it looks like:** The receipt opens in your browser and is formatted for **A5 paper size** (half of a regular A4 page). The print layout automatically suppresses browser headers (URL, date, page title) so only the receipt content prints.
- **What's on the receipt:**
  - School name, address, and contact details at the top (semi-bold lettering)
  - Receipt number, date (BS + AD), student name, class, and student code
  - A table showing each fee item, the billing period, tax, and amount
  - Previous due amounts (if any were included)
  - Advance applied (if any advance was used)
  - Discount/concession (if any was applied)
  - Total paid in Nepali words, payment method, and remarks
  - **CANCELLED** overlay watermark if the receipt was cancelled
  - **Received By** (left) and **Nitesh Dhakal** (right) side by side
- **How to print:**
  1. Once a receipt is generated, it opens automatically with a print dialog.
  2. If you want to re-print later, go to **Billing → Student Billing**, find the invoice, and click the **Print** button.
  3. The receipt is pre-formatted for A5 — just confirm and click **Print**.
- **Auto-print:** When you create a new invoice, the receipt page opens and a print window pops up automatically after a short delay (500ms). If the popup is blocked, your browser usually shows an icon in the address bar — click it to allow popups.

#### Cancelling a Receipt
- **What it is:** If a mistake was made (wrong amount, wrong student, duplicate payment, etc.), you can cancel a receipt.
- **How:**
  1. Open the receipt from Collections History.
  2. Click **"Cancel Receipt"** .
  3. Select a reason: Wrong amount, Duplicate payment, Wrong student, Payment method error, or type your own reason.
  4. Enter the **refund amount** if money was returned to the parent.
  5. Click **"Cancel Receipt"** to confirm.
- **What happens after cancellation:**
  - The receipt is marked as **CANCELLED** (it stays in the system — nothing is deleted).
  - All payments from this receipt are reversed from the student's account.
  - The receipt shows a **CANCELLED** watermark and the reason for cancellation.
  - **This preserves the audit trail** — you can always see what happened and why.

---

## Common Tasks (Step-by-Step)

### How to Enroll a New Student
1. Go to **Students → Admission**.
2. Click **"+ Add Student"** .
3. Fill in the form sections one by one:
   - Personal Info → Address → Academic → Parent → Transport → Previous School → Documents
4. Upload a photo and any required documents.
5. Click **"Save"** .
6. The system will show you the student's code and registration number — note these down.

### How to Set Up a New Academic Year
1. Go to **Academic → Academic Year**.
2. Click **"+ New Academic Year"** .
3. Enter the year name (e.g., "2082/2083"), start date, end date, and set it as active.
4. Go to **Academic → Classes** and link your classes to the new year.
5. Go to **Fee Setup → Fee Structure** and add amounts for the new year.
6. Go to **Fee Setup → Fee Assignment** and click **"Reconcile"** to generate fees for existing students.

### How to Assign a Teacher to a Subject
1. Go to **Staff → Teachers → Assign Subject**.
2. Select the **Academic Year**, **Grade**, and **Section**.
3. Click **"Apply"** .
4. A table appears showing all subjects for that grade.
5. For each subject, select a teacher from the dropdown.
6. Click **"Save Assignments"** .

### How to Set Up Fees for a New Academic Year
1. Go to **Fee Setup → Fee Types** and make sure all fee categories exist (Tuition, Transport, Exam, etc.). Set tax % if applicable.
2. Go to **Fee Setup → Fee Structure** and add amounts for each grade, fee type, and academic year.
3. Go to **Fee Setup → Discounts** and set up any concession rules (optional).
4. Go to **Fee Setup → Fee Assignment** → Click **"Reconcile"** to generate fees for all students.

### How Discounts Work
There are two types of discounts in the system:

1. **System-Calculated Discount** (automatic) — Applied when the student is admitted or when fees are reconciled. Based on the student's **Category** (e.g., Scholarship, Teacher's Child) or **Type** (e.g., Transfer). The system picks the **best single discount** by specificity priority: (Category+Type match) → (Category only) → (Type only). Discounts are NEVER stacked. This discount is reflected in the fee amounts you see on the billing form.

2. **Manual Discount / Concession** (at billing time) — If an authorized person (like the principal) approves a special concession, the cashier can enter it when creating the invoice. This discount is **allocated to Monthly Fee items only** (proportionally by amount). A reason is always required so the school has a clear audit trail.

### How to Record a Fee Payment (Create Invoice)
1. Go to **Billing → Student Billing**.
2. Click **"New Invoice"** .
3. Select **Class**, **Section**, and search for the **Student**.
4. Once the student is selected, look at the fee table:
   - **Top rows (amber background):** Previous due months — past months with unpaid fees, shown individually per month (e.g., "Monthly Fee (Baisakh 2083)" has its own row, separate from "Monthly Fee (Jestha 2083)").
   - **Bottom rows:** Current billing period months.
5. Set the **billing period** (From Miti — To Miti) to cover the months being paid for. The system auto-calculates fees for the period. **Transport fees** (if the student has transport assigned) will also appear as monthly rows.
6. Review each **previous due row**. The remaining amount is pre-filled. You can **adjust the paid amount** if the parent is only paying part of the past due. Any remainder will carry forward and appear again next time.
7. The fee amounts include any applicable **discounts** (from student category/type) and **taxes** (from fee type settings).
8. Look at the **Tax column** — items with tax show an amber badge **5% (Rs. 22.50)**. The Amount column shows the total with a **Rs. 472.50 (Rs. 450 + 5% tax)** breakdown. Tax-exempt items show **—**.
9. Adjust the **paid amount** for current fee items if needed (partial payment is allowed).
10. (Optional) If the principal has approved a **concession/discount**, enter the amount in the "Concession / Discount" box on the right. This discount is **applied to the Monthly Fee items** automatically (proportionally by amount). You **must** type a reason (e.g., "Principal's approval for financial hardship"). The reason is stored permanently on the receipt for audit purposes.
11. **Advance Balance** — If the student has an advance balance (credit from past overpayments), a purple "Advance Balance" box appears below the discount section showing the available amount. You can:
    - Enter an amount to apply from the advance balance (this reduces the cash the parent needs to pay today).
    - Click the **"Max"** button to apply the full available advance.
    - The applied amount is deducted from the student's advance balance and shown in the summary as "Advance Applied".
12. Select **Payment Method**: Cash, Bank Transfer, or Online Payment.
12. Click **"Submit Invoice"** .
13. The receipt opens automatically with a print dialog. Print it and give it to the parent/guardian.

> **Real example:** If you collect fees in Magh for the months of Shrawan, Bhadra, and Asoj (3 months that were unpaid), the billing form will show 3 previous due rows — one for each month. You can collect the full amount or a partial payment. The system tracks each month individually.
>
> **Collecting for a different academic year:** If a student has unpaid fees from a previous year (e.g., 2082), you can switch to that year using the **Academic Year** dropdown at the top of the billing form. The form will reload with that year's fees. A "⚠ Prior Year Due" badge next to the student's name in the search results indicates they have unpaid fees from past years.

> **Can I collect fees for future months too?** Yes! Extend the billing period (To Miti) into future months. The system will calculate the fees for all months in the range. Future months will show as "Pending" with a grey badge, while past unpaid months show as "Due" with an amber badge.
>
> **Important — Date Order:** The **From Miti** date must be on or before the **To Miti** date. For example: From=2083-01-01, To=2083-03-01 (✅ correct). You cannot use reverse order (From=2083-03-01, To=2083-01-01). The system will show an error if dates are in the wrong order.

### How to Check What Fees a Student Owes
1. Go to **Fee Setup → Fee Assignment**.
2. Search for the student by name or code.
3. The list shows all fees, what's paid, what's pending, the tax amount, and the due date.

### How to Cancel a Mistaken Invoice
1. Go to **Billing → Student Billing**.
2. Find the invoice and click the **Print** button to open it.
3. Click **"Cancel Invoice"** .
4. Select the reason for cancellation.
5. Enter the refund amount if money was returned.
6. Click **"Cancel Invoice"** — the receipt is marked CANCELLED and payments are reversed.

### How to Assign Transport to a Student
1. First, set up your **Vehicle**, **Route**, and **Stations** under the Transport section.
2. Make sure each station has a **monthly fee** set.
3. Go to **Students → Admission** and either:
   - Add a new student and fill in the Transport section, or
   - Edit an existing student and update their transport section.
4. Select the **Route** and **Station** for the student.
5. The system will automatically create a transport fee assignment for that student.

---

## Tips & Important Notes

### Searching and Filtering (Using List Pages)

Most pages in the system show a table of records with search and filter options:

- **Search bar:** Found at the top of most list pages. Type a name, student code, phone number, or email to quickly find what you need. The search works as you type — there is no need to press Enter.
- **Column sorting:** Click any column header (like "Name", "Amount", "Status") to sort the list by that column. Click again to reverse the order.
- **Filters:** Use dropdown menus to narrow down results by status (Active/Inactive), type (Teaching/Non-Teaching), grade, section, or academic year.
- **Per Page:** Use the "Show X entries" dropdown (usually at the bottom of the table) to change how many records appear on one page. Options: 10, 25, 50, or 100.
- **Pagination:** If there are more records than the page shows, page numbers appear at the bottom. Click them to navigate.
### General Tips

- **Data Security:** Never share your login password. Always log out when you leave your desk, especially if others use the same computer.
- **Browser:** Use Google Chrome or Mozilla Firefox for the best experience.
- **Photos/Documents:** Upload clear, readable scans or photos. Accepted formats: JPG, PNG, PDF.
- **Dates:** The system uses Nepali dates (BS/Miti) in forms for convenience, but stores them internally in English dates (AD).
- **Tax on Fees:** If a fee type has tax configured (e.g., 13% VAT on transport), the tax is automatically calculated on the amount **after discounts**. You don't need to calculate it manually. The billing form shows a green **✓ X%** badge next to each taxable fee row.
- **Manual Concessions:** When entering a discount at billing time, always type the reason. The reason is stored permanently on the receipt for audit purposes.
- **Partial Payments:** Parents can pay in installments. The system tracks partial payments and shows the remaining balance.
- **Previous Due by Month:** Any unpaid past months appear individually in the billing form (e.g., "Monthly Fee (Baisakh 2083)"). The cashier can collect full or partial payment for each past month separately.
- **Transport Fees in Billing:** If a student has transport assigned with a station fee, the transport fee appears as a monthly row in the billing form alongside grade-based fees. You can collect transport fees for the selected billing period just like any other fee.
- **Cancelled Receipts:** A cancelled receipt stays in the system forever. It is not deleted. This is important for accounting and audits.
- **Overpayment:** If a parent pays more than the due amount, the extra is stored as an advance balance (credit). This credit appears in the billing form on the next visit.
- **Using Advance:** When a student has an advance balance, the billing form shows it in a purple box. You can apply the advance against current fees to reduce the cash the parent pays. The advance balance is updated immediately.
- **Advance Application is Capped:** You cannot apply more advance than the total due amount. The system automatically calculates the maximum advance you can apply.
- **Fees are not manually created:** Fee records are generated automatically when you admit a student or when you click "Reconcile". You don't need to create fee records one by one.
- **Missing fees are auto-created during billing:** If a student's fee record is missing when you create an invoice, the system will create it automatically and show an Amber warning message. After seeing this warning, run "Reconcile" on the Fee Assignment page to fix records before the next billing session.

---

## Troubleshooting

| Problem | Likely Cause | Solution |
|---------|-------------|----------|
| Can't log in | Wrong email or password | Click "Forgot password" or ask admin for a new password |
| Page is blank | Session expired | Log out and log in again |
| Can't save a form | Missing required fields | Look for red error messages near the fields |
| Photo not uploading | File too large or wrong format | Use JPG or PNG under 2MB |
| Student not found in search | Typo in name or code | Try searching by partial name or check the code |
| Fee not generating | No fee structure set for this grade/year | Go to Fee Structure and add amounts first |
| Wrong amount on receipt | Human error during entry | Go to Billing → Student Billing, open the invoice, and Cancel it. Then create a new correct invoice. |
| Parent overpaid | They paid more than the due amount | The excess is stored as an advance balance. It will be adjusted against future fees automatically. |
| Transport fee not showing | No TRANSPORT fee type created | Go to Fee Types and create a fee type with code "TRANSPORT" |
| Can't see a student's fees | Student not in the selected grade/year | Check the student's academic record — they must be enrolled in the selected academic year |
| "Reconcile" did nothing | All fees already exist for those students | That's normal — reconcile only creates missing records, it doesn't duplicate |
| Print popup doesn't appear | Browser blocked the popup | Look in your browser's address bar for a popup blocker icon. Click it and allow popups for this site. |
| Receipt shows wrong student name | Wrong student selected in billing | Cancel the receipt and create a new invoice for the correct student |
| "From Miti must be before To Miti" error | Start date is later than end date | Make sure the From date comes chronologically before the To date |
| Student shows "No fee particulars" despite having fees | Different academic year selected | Check the Academic Year dropdown — switch to the correct year |
| List page is slow | Many records loaded at once | Use the search bar or filters to narrow down results |
| Sidebar menu not showing on phone | Screen too narrow | Tap the hamburger icon (☰) at the top-left to open the sidebar |
| Student admitted but no fees created | Fee structures not set up for their grade | Go to Fee Structure → add fees for the student's grade and year → then go to Fee Assignment and click Reconcile |
| Discount not applied in billing | Fee type marked as non-discountable | Check the Fee Type settings — some fee types (like Exam Fee) may have "Discountable" turned off |
| Previous due showing wrong amount | A receipt may have been cancelled recently | Cancelled receipts reverse their payments. Check the Collection History for recent cancellations. The previous due will be recalculated correctly on the next billing form load. |
| Amber warning: "Some fee items did not have assignments" | Student's fee records are incomplete | The system auto-created the missing records during billing. Go to Fee Assignment → Reconcile to fix permanent records for next time. |

---

## Glossary

| Term | Meaning |
|------|---------|
| **Academic Year** | The school year (e.g., 2080/2081 BS) |
| **Grade / Class** | The year level (Grade 1, Grade 2, etc.) |
| **Section** | A division within a grade (A, B, C) |
| **Roll No** | Unique number assigned to a student within a grade-section |
| **BS / Miti** | Nepali calendar (Bikram Sambat) |
| **AD** | English/Gregorian calendar |
| **Receipt** | A payment confirmation document |
| **Reconcile** | The process of creating missing fee records for existing students |
| **Advance** | Extra money paid by a parent that will be used for future fees |
| **Fee Assignment** | A record of what a student owes for a specific fee type (includes original amount, discount, tax, and final amount) |
| **Fee Collection** | A record of payment received (receipt) |
| **Discount** | A reduction in the fee amount. Two types: automatic (based on student category/type) and manual (cashier enters at billing time) |
| **Concession** | Another term for manual discount — a committee-approved fee reduction |
| **Taxable Item** | A fee row marked with **✓ X%** in the Tax column — this fee type has a tax applied |
| **Receipt No** | The primary invoice number (format: RCP-YYYYMMDD-XXXX) |
| **Reference No** | An optional user-entered reference number (e.g., a check number or bank reference) |
| **EMIS ID** | Education Management Information System ID (government) |
| **Prior Year Due** | Unpaid fees from a previous academic year. Shown as a badge in the student search dropdown |
| **Billing Period** | The date range (From Miti — To Miti) covered by a single receipt |
| **NG / Not Gradeable** | A subject where the student failed one or more components (theory/practical below pass marks). Shows "NG" in REMARKS. |
| **Exam Schedule** | The plan linking an exam type to a grade, with subject dates and marks |
| **Grade Boundary** | The mapping between percentage ranges and letter grades (A+, A, B+, etc.) |
| **Marksheet / Report Card** | A printable document showing a student's exam results |
| **Credit Hour (CH)** | The weight of a subject. Used in GPA calculations. |
| **GPA / Grade Point Average** | The average of all subject grade points. Shows "NG" if any subject has an NG. |

---

## Getting Help

- **For account issues:** Contact the school administrator.
- **For system errors:** Note what you were doing when the error occurred and tell the IT team.
- **Feature requests:** Discuss with the principal or administrator — they will coordinate with the development team.

---

*Document version 6.0 — Last updated July 2026*
