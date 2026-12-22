# EduCore SMS — Student Management System

A complete, modern, responsive **Student Management System** built with **PHP 8+, MySQL, HTML5, CSS3, JavaScript, Bootstrap 5, Bootstrap Icons, and Chart.js** — designed as a portfolio-ready **MCA Computer Science** full-stack project.

> **Highlights:** Commercial SaaS UI in Navy Blue / White / Light Grey, strict Role-Based Access Control (Admin, Teacher, Student), real MySQL integration via PDO prepared statements, live Chart.js analytics, CSRF & XSS protection, secure profile photo uploads, and zero-dependency binary PDF & Excel report exports.

---

## Table of Contents

1. [Project Objectives](#project-objectives)
2. [Technology Stack](#technology-stack)
3. [Features & Modules](#features--modules)
4. [Security Architecture](#security-architecture)
5. [Database Design](#database-design)
6. [Software Requirements](#software-requirements)
7. [Installation & XAMPP Setup](#installation--xampp-setup)
8. [Demo Login Credentials](#demo-login-credentials)
9. [Project Structure](#project-structure)
10. [Screenshots](#screenshots)
11. [Future Enhancements](#future-enhancements)

---

## Project Objectives

- Centralize student enrollment, teacher records, courses, subjects, daily attendance, examinations, and academic results into one secure web application.
- Enforce strict separation of duties across **Administrator**, **Teacher**, and **Student** portals.
- Provide actionable dashboards powered by real-time MySQL aggregations and interactive charts.
- Demonstrate clean, modular, beginner-friendly PHP 8+ code suitable for technical interviews and academic evaluation.

---

## Technology Stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript (ES6+) |
| UI Framework | Bootstrap 5.3 + Bootstrap Icons |
| Charts | Chart.js 4.4 |
| Backend | PHP 8+ (Procedural & Modular with PDO) |
| Database | MySQL 5.7+ / 8.0+ / MariaDB (XAMPP) |
| PDF Export | Built-in zero-dependency `SimplePdf` (binary PDF 1.4 generator) |
| Excel Export | UTF-8 Excel (`.xls`) export with formula-injection protection |
| Server | Apache (via XAMPP) |
| Editor | Visual Studio Code |

---

## Features & Modules

### 1. Administrator Module
- **Dashboard:** Live KPIs (students, teachers, courses, subjects, today's attendance), 7-day attendance chart, examination performance chart, recent registrations, exam schedule, and course enrollment breakdown.
- **Student Management:** Auto-generated Student ID (`STU20260001`), full CRUD, profile photo upload with live preview, search by name/ID/email, filter by course/semester/status, pagination, rich individual profile view, printable summary, and POST+CSRF deletion confirmation modal.
- **Teacher Management:** Auto-generated Employee ID (`TCH0001`), full CRUD, department filtering, subject count tracking, and dedicated **Assign Subjects** screen.
- **Course Management:** Program cards with student/subject counts, duration & semester tracking, course detail view with curriculum & roster, and safe deletion guard (prevents deleting courses with enrolled students).
- **Subject Management:** Add/edit/delete subjects, assign to courses, semesters, credits, and faculty.
- **Attendance Management:** Filterable attendance log (date, course, semester, subject), bulk class marking/editing, quick "All Present / All Absent" buttons, individual student breakdown, and eligibility summary report (<75% flagged).
- **Examination Management:** Schedule exams (Internal, Mid-Term, Final, Practical), bulk marks entry with **live JS percentage & grade preview**, automatic server-side grade calculation, ranked result sheets, pass/fail analysis, and Chart.js grade distribution doughnut chart.
- **Reports & Exports:** Dedicated hub for Student, Attendance, Examination, and Course-wise reports exporting to downloadable **PDF** and **Excel**.
- **Notifications:** Broadcast announcements to All users, Students, Teachers, or Admins.

### 2. Teacher Module
- Dedicated dashboard scoped strictly to assigned subjects and classes.
- View assigned courses, subjects, and enrolled student rosters with subject attendance %.
- Mark and edit daily attendance (**permission-checked** via `teacher_subjects` table).
- Enter and update examination marks (**permission-checked** via `teacher_subjects` table).
- Student performance comparison bar chart & ranked list.
- Download class attendance reports as **PDF** or **Excel**.
- Personal profile & password management.

### 3. Student Module
- Dedicated dashboard showing attendance %, overall average score, overall grade, subjects count, subject-wise attendance chart, recent marks, and upcoming exams.
- Automatic low-attendance warning banner if below 75%.
- View personal profile, course & semester details.
- View subject-wise attendance progress bars and detailed date-wise attendance log.
- View exam-wise marks, totals, percentages, grades, 10-point GPA, and PASS/FAIL badges.
- Download personal **Academic Report Card** as **PDF** or **Excel**.
- Self-service **Change Password**.

### 4. Authentication & Shared Features
- Modern split-screen login page with quick-fill demo account chips.
- **Forgot Password** & **Reset Password** token flow backed by the `password_resets` table (displays a local development reset link when SMTP is disabled on XAMPP).
- In-app top-bar **Notifications bell** with unread count badge and "Mark all read" action.
- Global reusable **Delete Confirmation Modal** (always submits via POST with CSRF token).
- Responsive collapsible sidebar and mobile drawer navigation.

---

## Security Architecture

- **Password Hashing:** `password_hash()` (bcrypt) and `password_verify()` — zero plain-text passwords anywhere.
- **Session Security:** `session_regenerate_id(true)` on login, `HttpOnly`, `SameSite=Lax`, and strict mode.
- **SQL Injection Defense:** 100% PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
- **RBAC & Ownership Enforcement:** Every page calls `require_role(...)`; teacher actions verify `teacher_subjects` ownership; student pages scope strictly to `$user['student_pk']`.
- **CSRF Protection:** Timing-safe `hash_equals()` token validation on every POST form and delete action.
- **XSS Prevention:** All dynamic HTML output escaped via `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- **Secure File Uploads:** 2 MB limit, `finfo` MIME verification, `getimagesize()` check, randomized filenames, and `.htaccess` blocking script execution inside `uploads/students/`.
- **Excel Formula Injection Defense:** Neutralizes cells starting with `=`, `+`, `-`, or `@`.

---

## Database Design

Database Name: **`student_management_system`**

Normalized relational tables in `database/database.sql`:

1. `users` — Authentication, roles (`admin`, `teacher`, `student`), account status, timestamps.
2. `courses` — Academic programs, duration, total semesters, department.
3. `teachers` — Faculty profiles linked to `users`.
4. `students` — Student profiles linked to `users` and `courses` (unique `student_id` & `email`).
5. `subjects` — Subjects linked to `courses` and semesters.
6. `teacher_subjects` — Many-to-many assignment table linking teachers and subjects.
7. `attendance` — Daily subject-wise attendance with unique `(student_id, subject_id, attendance_date)`.
8. `exams` — Examinations linked to courses and semesters.
9. `marks` — Student marks, max marks, and calculated letter grades.
10. `notifications` — Role-targeted and user-specific in-app notifications.
11. `password_resets` — Secure hashed tokens for Forgot Password workflow.

---

## Software Requirements

- **XAMPP** (with Apache & MySQL, **PHP 8.0 or higher** recommended)
- Modern web browser (Chrome, Edge, Firefox)
- Visual Studio Code (recommended for editing)
- Active internet connection (for Bootstrap 5, Bootstrap Icons, Chart.js, and Google Fonts CDNs)

---

## Installation & XAMPP Setup

1. **Copy the project folder into XAMPP's `htdocs` directory:**
   ```
   C:\xampp\htdocs\student-management-system\
   ```
   *(The app auto-detects its `BASE_URL`, so any folder name works automatically!)*

2. **Start Apache and MySQL:**
   - Open **XAMPP Control Panel**.
   - Click **Start** next to **Apache** and **MySQL**.

3. **Import the MySQL Database:**
   - Open your browser and visit: `http://localhost/phpmyadmin`
   - Click **Import** in the top navigation bar.
   - Choose the file: `database/database.sql`
   - Click **Import** (or **Go**). This creates `student_management_system`, all tables, foreign keys, indexes, and sample seed data.

4. **Verify Database Configuration (Optional):**
   - Open `config/config.php`. Default XAMPP settings are preconfigured:
     ```php
     define('DB_HOST', '127.0.0.1');
     define('DB_PORT', '3306');
     define('DB_NAME', 'student_management_system');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

5. **Check Upload Folder Permissions:**
   - Ensure `uploads/students/` is writable (writable by default on Windows XAMPP).

6. **Run the Application:**
   - Visit: `http://localhost/student-management-system/`
   - Sign in using any of the demo accounts below!

---

## Demo Login Credentials

All demo passwords are stored in MySQL as **verified bcrypt hashes (`$2y$10$...`)**.

| Role | Email | Password | Notes |
| --- | --- | --- | --- |
| **Administrator** | `admin@educore.edu` | `Admin@123` | Full system access |
| **Teacher** | `ananya.sharma@educore.edu` | `Teacher@123` | Assigned DBMS, Web Tech (MCA), OOP (BCA) |
| **Teacher** | `rajesh.verma@educore.edu` | `Teacher@123` | Assigned DSA, SE (MCA), OS, Testing (BCA) |
| **Student** | `aarav.patel@educore.edu` | `Student@123` | MCA Sem 2 (`STU20250001`) |
| **Student** | `priya.nair@educore.edu` | `Student@123` | MCA Sem 2 (`STU20250002`) |

> Note: Clicking any demo account chip on the login page auto-fills its credentials.

---

## Grading Scale

| Percentage | Grade | Label | Grade Point (10-pt) |
| --- | --- | --- | --- |
| 90% – 100% | `A+` | Outstanding | 10.0 |
| 80% – 89.9% | `A` | Excellent | 9.0 |
| 70% – 79.9% | `B+` | Very Good | 8.0 |
| 60% – 69.9% | `B` | Good | 7.0 |
| 50% – 59.9% | `C` | Average | 6.0 |
| 40% – 49.9% | `D` | Pass | 5.0 |
| Below 40% | `F` | Fail | 0.0 |

---

## Project Structure

```
student-management-system/
├── config/
│   ├── config.php              # App constants, dynamic BASE_URL, session setup
│   └── database.php            # PDO MySQL singleton connection
├── database/
│   └── database.sql            # Complete schema (11 tables) + sample seed data
├── includes/
│   ├── auth.php                # Login/logout, session, RBAC guards
│   ├── functions.php           # CSRF, XSS escaping, uploads, grades, pagination
│   ├── SimplePdf.php           # Zero-dependency binary PDF 1.4 generator
│   ├── header.php              # Topbar, notifications dropdown, profile menu
│   ├── sidebar.php             # Role-aware navy sidebar navigation
│   └── footer.php              # Footer + global POST delete confirmation modal
├── auth/
│   ├── login.php               # Split-screen login with quick-fill demo accounts
│   ├── logout.php              # Secure session destroy
│   ├── forgot_password.php     # Token generation interface
│   └── reset_password.php      # Token-verified password reset
├── admin/
│   ├── dashboard.php           # Admin KPIs & Chart.js analytics
│   ├── profile.php             # Admin profile & password settings
│   ├── students/               # Full student CRUD + photo upload + profile view
│   ├── teachers/               # Full teacher CRUD + subject assignment
│   ├── courses/                # Course CRUD + curriculum & roster view
│   ├── subjects/               # Subject CRUD + course/teacher mapping
│   ├── attendance/             # Log, bulk marking, student view, summary report
│   ├── examinations/           # Exam CRUD, bulk marks entry, ranked results & chart
│   ├── reports/                # Reports hub + PDF & Excel exporters
│   └── notifications/          # Broadcast & manage announcements
├── teacher/
│   ├── dashboard.php           # Faculty KPIs & subject chart
│   ├── profile.php             # Faculty profile & password settings
│   ├── classes.php             # Assigned courses, subjects & rosters
│   ├── attendance/             # Scoped attendance log, mark & PDF/Excel report
│   └── marks/                  # Scoped marks entry & student performance analytics
├── student/
│   ├── dashboard.php           # Student KPIs, attendance chart & recent marks
│   ├── profile.php             # Profile details & change password
│   ├── attendance.php          # Subject-wise breakdown & attendance log
│   ├── results.php             # Exam results, totals, %, grades & GPA
│   ├── report_pdf.php          # Download personal PDF report card
│   └── report_excel.php        # Download personal Excel report
├── notifications/
│   └── mark_read.php           # POST+CSRF mark notification(s) as read
├── assets/
│   ├── css/style.css           # Commercial SaaS Navy Blue design system
│   ├── js/app.js               # Sidebar, modals, live grade preview, validation
│   └── images/default-avatar.svg
├── uploads/
│   └── students/               # Uploaded student photos (protected via .htaccess)
├── index.php                   # Smart role-based entry router
└── README.md
```

---

## Screenshots

Add screenshots of your running application in a `docs/screenshots/` folder after setting up XAMPP:

- `docs/screenshots/login.png` — Split-screen Login Page
- `docs/screenshots/admin-dashboard.png` — Administrator Dashboard with Charts
- `docs/screenshots/students-list.png` — Student Directory with Search & Filters
- `docs/screenshots/exam-results.png` — Examination Results & Grade Distribution
- `docs/screenshots/teacher-dashboard.png` — Teacher Portal & Attendance Marking
- `docs/screenshots/student-dashboard.png` — Student Dashboard & Report Card

---

## Future Enhancements

- Email delivery via **PHPMailer** + SMTP for password resets and attendance alerts.
- Bulk student import from CSV/Excel templates.
- Fee & payment management module with receipt PDF generation.
- Timetable / class scheduling calendar with room allocation.
- REST API endpoints for a companion mobile app.
- Automated audit logging for administrative actions.

---

## License

Developed for educational and portfolio demonstration purposes.
