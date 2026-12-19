# School ERP (PHP & MySQL)

School Management ERP system built with **PHP**, **MySQL**, **XAMPP**, **Bootstrap**, **HTML/CSS/JS**.

## Key Modules
- Role-based logins (Principal, Accountant, Librarian, Teacher, Staff, Student)
- Admission office & student records
- Fee management with individual fee slip print (`fees.php`)
- Library management with late fine calculation & fine slip print (`library.php`)
- Exam results & student dashboard with DMC print (`student_dashboard.php`)

## Local Setup (XAMPP)
1. Copy project files into `C:\xampp\htdocs\school_erp`.
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create database `school_erp_db`, and import `school_erp_db.sql`.
4. Check database credentials in `db.php`.
5. Open `http://localhost/school_erp/` in your browser.
