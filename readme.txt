# DriveOps — Car Rental Management System

A full-stack, role-based **Car Rental Management System** built with **PHP**, **MySQL**, **Tailwind CSS**, and **Chart.js**, designed with a conceptual ER model and normalized to **3NF**.

## Live Deployment & Database
- **Live Demo:** http://ewucarrental.kesug.com
- **Database Host:** `sql111.infinityfree.com`
- **Database Name:** `if0_43560674_car_rental_db` (8 normalized tables)

## Demo Credentials
- **Admin Dashboard:** Username `ADMIN305` | Password `305CAR`
- **Customer Portal (Driving Licence):** `DL-982341` (Sarah Jenkins) or `DL-774120` (David Chen)

## Key Features
- **Role-Based Access:** Separate workflows for Customers (registration, live rental cost estimation, booking, and payments) and Admin (fleet management, status updates, payment/damage/refund ledger, and revenue analytics).
- **3NF Relational Schema:** `CUSTOMER`, `CUSTOMER_CONTACTNO`, `VEHICLE`, `EMPLOYEE`, `EMPLOYEE_CONTACTNO`, `RESERVATION`, `RENT`, and `RENT_PAYDATE`.
- **Automated Billing:** Calculates rental duration and total fare dynamically from pickup and return dates.

## Repository Contents
- `index.php` — Complete web application (Customer Portal, Admin Dashboard & Auth Gateway)
- `car_rental_db_final.sql` — 3NF DDL schema and populated sample dataset
- `Car_Rental_Project_Report_Live.docx` — Full project documentation report
- `Car_Rental_Presentation_Live.pptx` — Presentation slides with ER & 3NF diagrams